<?php
/**
 * Riquadri della bacheca per redattori e amministratori (oc:9264): «Cerca nei contenuti» e «Ultime attività», al posto di
 * «Attività» di WordPress, che mostra solo le news.
 *
 * Le query sono scritte qui e non passano da WP_Query: WPML toglie dai suoi risultati la lingua che non è quella del pannello,
 * e la ricerca del sito (inc/search.php) ha regole sue, che non vanno cambiate.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_CONTENT_SEARCH_BOX    = 'forestas_content_search';
const FORESTAS_CONTENT_ACTIVITY_BOX  = 'forestas_content_activity';
const FORESTAS_DASHBOARD_CAPABILITY  = 'edit_others_pages';
const FORESTAS_DASHBOARD_NONCE       = 'forestas_dashboard';
const FORESTAS_DASHBOARD_STATUSES    = [ 'publish', 'future', 'draft', 'pending', 'private' ];
const FORESTAS_DASHBOARD_STEP        = 10;
const FORESTAS_DASHBOARD_MAX         = 50;
const FORESTAS_DASHBOARD_MIN_LETTERS = 2;
const FORESTAS_DASHBOARD_MAX_WORDS   = 12;
const FORESTAS_DASHBOARD_MAX_TEXT    = 200;
const FORESTAS_DASHBOARD_SCHEDULED   = 5;

/** Tipi già online prima di oc:9264 la cui data dice quando sono usciti: gli altri hanno quella dell'import. */
const FORESTAS_DASHBOARD_DATED_TYPES = [ 'post', 'da_sapere' ];

/** Valori fissi del codice come elenco SQL. */
function forestas_dashboard_sql_list( array $values ): string {
	return "'" . implode( "','", array_map( 'esc_sql', $values ) ) . "'";
}

/**
 * Testo come lo si confronta: minuscole, senza accenti, apostrofi e trattini di un tipo solo, senza virgolette. Chi copia un
 * titolo dal sito copia i segni tipografici, chi lo scrive usa quelli della tastiera. Alcuni li mette WordPress quando mostra
 * il titolo (`wptexturize`): «...» diventa «…», «10x20» diventa «10×20».
 */
function forestas_dashboard_normalize( string $text ): string {
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = str_replace( [ '’', '‘', '`', '´', 'ʼ', '′' ], "'", $text );
	$text = str_replace( [ '…', '×' ], [ '...', 'x' ], $text );
	$text = str_replace( [ '–', '—', '‐', '‑', '−' ], '-', $text );
	$text = str_replace( [ '"', '“', '”', '„', '«', '»', '″', "\u{00AD}" ], [ ' ', ' ', ' ', ' ', ' ', ' ', ' ', '' ], $text );
	return trim( (string) preg_replace( '/[\s\x{00A0}\x{200B}]+/u', ' ', mb_strtolower( remove_accents( $text ) ) ) );
}

/**
 * Testo che si legge in un contenuto, senza tag né shortcode. Si tolgono solo gli shortcode che esistono: nei testi ci sono
 * frasi vere fra parentesi quadre, come «[Ultimo aggiornamento: ottobre 2023]».
 */
function forestas_dashboard_plain_text( string $html ): string {
	$codes = implode( '|', array_map( 'preg_quote', array_keys( $GLOBALS['shortcode_tags'] ) ) );
	$text  = (string) preg_replace( "#\\[/?(?:{$codes})(?:[\\s/][^\\]]*)?\\]#", ' ', $html );
	// Uno spazio dopo ogni blocco: la fine di un paragrafo e l'inizio del successivo non diventano una parola
	$text = (string) preg_replace( '#</?(?:p|div|li|ul|ol|h[1-6]|t[dhr]|table|blockquote|figure|figcaption|section)\b[^>]*>|<(?:br|hr|img)\b[^>]*>#i', ' $0', $text );
	return forestas_dashboard_normalize( wp_strip_all_tags( $text ) );
}

/** @return list<string> Parole da cercare. */
function forestas_dashboard_words( string $text ): array {
	return array_slice( preg_split( '/ /', forestas_dashboard_normalize( $text ), -1, PREG_SPLIT_NO_EMPTY ) ?: [], 0, FORESTAS_DASHBOARD_MAX_WORDS );
}

/**
 * Contenuti con tutte le parole di $text: prima quelli che le hanno nel titolo, poi gli altri, dal più recente.
 *
 * Si legge il testo di tutti i contenuti e le parole si cercano in quello che si vede sul sito. Un filtro nel database
 * perderebbe una parola con un tag in mezzo o scritta con le entità HTML: con 300 contenuti costa 25 ms in più (30/12/2026).
 *
 * @return list<int>
 */
function forestas_dashboard_search_ids( string $text ): array {
	global $wpdb;
	$words = forestas_dashboard_words( $text );
	if ( ! $words ) {
		return [];
	}
	$types    = forestas_dashboard_sql_list( FORESTAS_REVISION_TYPES );
	$statuses = forestas_dashboard_sql_list( FORESTAS_DASHBOARD_STATUSES );
	$rows     = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, p.post_title, p.post_excerpt, p.post_content, h.meta_value AS heading, a.meta_value AS accordion
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} h ON h.post_id = p.ID AND h.meta_key = %s
			LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = %s
			WHERE p.post_type IN ({$types}) AND p.post_status IN ({$statuses})
			ORDER BY p.post_modified DESC, p.ID DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- costanti del codice
			FORESTAS_META_SLIDE_HEADING,
			FORESTAS_ACCORDION_SEARCH
		)
	);
	$has_all  = fn( string $haystack ): bool => ! array_filter( $words, fn( string $word ): bool => ! str_contains( $haystack, $word ) );
	$in_title = [];
	$in_text  = [];
	foreach ( $rows as $row ) {
		$title = forestas_dashboard_normalize( $row->post_title . ' ' . $row->heading );
		if ( $has_all( $title ) ) {
			$in_title[] = (int) $row->ID;
		} elseif ( $has_all( $title . ' ' . forestas_dashboard_plain_text( $row->post_excerpt . ' <p>' . $row->post_content ) . ' ' . forestas_dashboard_normalize( (string) $row->accordion ) ) ) {
			$in_text[] = (int) $row->ID;
		}
	}
	return array_values( array_unique( array_merge( $in_title, $in_text ) ) );
}

/**
 * Ultimi contenuti modificati, compresi quelli nel cestino. Non quelli mai salvati: WordPress li crea vuoti quando si preme
 * «Aggiungi», e li sposta nel cestino se si cancella l'account di chi li ha aperti.
 *
 * @return list<int>
 */
function forestas_dashboard_modified_ids( int $limit ): array {
	global $wpdb;
	$types    = forestas_dashboard_sql_list( FORESTAS_REVISION_TYPES );
	$statuses = forestas_dashboard_sql_list( [ ...FORESTAS_DASHBOARD_STATUSES, 'trash' ] );
	return array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- costanti del codice
				"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$types}) AND post_status IN ({$statuses})
				AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = ID AND meta_key = '_wp_trash_meta_status' AND meta_value = 'auto-draft')
				ORDER BY post_modified DESC, ID DESC LIMIT %d",
				$limit
			)
		)
	);
}

/**
 * Ultimi contenuti andati online. Per quelli che lo erano già prima di oc:9264 vale la data che hanno, e solo per
 * FORESTAS_DASHBOARD_DATED_TYPES.
 *
 * @return list<int>
 */
function forestas_dashboard_published_ids( int $limit ): array {
	global $wpdb;
	$types = forestas_dashboard_sql_list( FORESTAS_REVISION_TYPES );
	$dated = forestas_dashboard_sql_list( FORESTAS_DASHBOARD_DATED_TYPES );
	if ( ! forestas_activity_install() ) {
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$dated}) AND post_status = 'publish' ORDER BY post_date DESC, ID DESC LIMIT %d", $limit ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- costanti del codice
	}
	return array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN %i a ON a.post_id = p.ID
				WHERE p.post_type IN ({$types}) AND p.post_status = 'publish' AND (a.published_at IS NOT NULL OR p.post_type IN ({$dated}))
				ORDER BY COALESCE(a.published_at, p.post_date) DESC, p.ID DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- costanti del codice
				forestas_activity_table(),
				$limit
			)
		)
	);
}

/** @return list<int> Prossimi contenuti programmati, dal più vicino. */
function forestas_dashboard_scheduled_ids(): array {
	global $wpdb;
	$types = forestas_dashboard_sql_list( FORESTAS_REVISION_TYPES );
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$types}) AND post_status = 'future' ORDER BY post_date ASC, ID ASC LIMIT %d", FORESTAS_DASHBOARD_SCHEDULED ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- costanti del codice
}

/** Data del database, nel fuso del sito, come si legge. A mezzanotte esatta è una data importata, senza un'ora vera. */
function forestas_dashboard_date( string $local ): string {
	$date = date_create_immutable_from_format( 'Y-m-d H:i:s', $local, wp_timezone() );
	if ( ! $date ) {
		return '';
	}
	$format = '00:00:00' === $date->format( 'H:i:s' ) ? forestas_framing_text( 'j F Y', 'F j, Y' ) : forestas_framing_text( 'j F Y, H:i', 'F j, Y, H:i' );
	return (string) wp_date( $format, $date->getTimestamp() );
}

function forestas_dashboard_type_label( string $type ): string {
	$labels = [
		'post'      => forestas_framing_text( 'News', 'News' ),
		'page'      => forestas_framing_text( 'Pagina', 'Page' ),
		'evento'    => forestas_framing_text( 'Evento', 'Event' ),
		'da_sapere' => forestas_framing_text( 'Da sapere', 'Good to know' ),
		'slide'     => forestas_framing_text( 'Slide', 'Slide' ),
	];
	return $labels[ $type ] ?? $type;
}

/** Stato di un contenuto che non è online; vuoto se lo è. */
function forestas_dashboard_status_label( WP_Post $post ): string {
	switch ( $post->post_status ) {
		case 'draft':
			return forestas_framing_text( 'Bozza', 'Draft' );
		case 'pending':
			return forestas_framing_text( 'In attesa di revisione', 'Pending review' );
		case 'private':
			return forestas_framing_text( 'Privato', 'Private' );
		case 'future':
			/* translators: %s data */
			return sprintf( forestas_framing_text( 'Programmato per il %s', 'Scheduled for %s' ), forestas_dashboard_date( $post->post_date ) );
		case 'trash':
			return forestas_framing_text( 'Nel cestino', 'In the trash' );
	}
	return '';
}

/**
 * Pagina sul sito di un contenuto online, vuota se non ce l'ha. Si chiede nella lingua del contenuto: in un'altra WPML dà
 * l'indirizzo della traduzione, cioè della pagina sbagliata.
 */
function forestas_dashboard_public_link( WP_Post $post, string $language ): string {
	return is_post_publicly_viewable( $post ) ? (string) forestas_slide_in_language( $language, fn() => get_permalink( $post ) ) : '';
}

/**
 * Schermata di WPML che traduce un contenuto; da lì si torna alla bacheca, con la ricerca di $back. WPML metterebbe
 * l'indirizzo della richiesta, che qui è admin-ajax.php.
 *
 * @param array<string, string|int> $back Parametri dell'indirizzo della bacheca.
 */
function forestas_dashboard_translation_link( int $post_id, string $language, array $back ): string {
	$link = forestas_translation_link( $post_id, $language );
	parse_str( (string) wp_parse_url( $link, PHP_URL_QUERY ), $query );
	if ( ! isset( $query['return_url'] ) ) {
		return $link;
	}
	// I parametri di WPML restano: con «referer» riconosce chi torna dal suo editor
	parse_str( (string) wp_parse_url( $query['return_url'], PHP_URL_QUERY ), $arguments );
	unset( $arguments['forestas_search'], $arguments['forestas_shown'], $arguments['action'] );
	return add_query_arg( 'return_url', rawurlencode( admin_url( 'index.php?' . http_build_query( $arguments + $back ) ) ), $link );
}

/**
 * Una riga della bacheca. $list è `search`, `modified`, `published` o `scheduled`.
 *
 * Il titolo di una traduzione porta al sito e non alla modifica: aprire la schermata di WPML segna la traduzione «in corso»
 * anche senza salvare. La Home inglese è una pagina come le altre, i suoi testi si scrivono in WordPress.
 *
 * @param array<string, string|int> $back Parametri con cui tornare alla ricerca da WPML.
 */
function forestas_dashboard_row( WP_Post $post, string $list, array $back = [] ): string {
	$details        = apply_filters( 'wpml_element_language_details', null, [ 'element_id' => $post->ID, 'element_type' => $post->post_type ] );
	$language       = (string) ( $details->language_code ?? '' );
	$is_default     = '' === $language || apply_filters( 'wpml_default_language', null ) === $language;
	$is_translation = ! empty( $details->source_language_code ) && ! forestas_home_is_home_page( $post->ID );
	$is_trashed     = 'trash' === $post->post_status;
	$page           = forestas_dashboard_public_link( $post, $language );
	$title          = trim( wp_strip_all_tags( $post->post_title ) );

	// Gli screen reader leggono i titoli nella lingua del contenuto, con il pannello in italiano o in inglese. La nota no: non si
	// sa in che lingua è scritta
	$in_language = fn( string $content_text ): string => sprintf( '<span%s>%s</span>', '' === $language ? '' : ' lang="' . esc_attr( substr( $language, 0, 2 ) ) . '"', esc_html( $content_text ) );

	$link    = $is_translation ? $page : (string) get_edit_post_link( $post->ID, 'raw' );
	$purpose = $is_translation ? forestas_framing_text( '(apre la pagina sul sito)', '(opens the page on the site)' ) : forestas_framing_text( '(modifica)', '(edit)' );
	if ( $is_trashed ) {
		$purpose = forestas_framing_text( '(apre il cestino)', '(opens the trash)' );
		$link    = add_query_arg( array_filter( [ 'post_status' => 'trash', 'post_type' => $post->post_type, 'lang' => $language ] ), admin_url( 'edit.php' ) );
	}
	$name = '' === $title ? esc_html( forestas_framing_text( '(senza titolo)', '(no title)' ) ) : $in_language( $title );
	$html = '<strong class="forestas-content-row__title">' . ( '' === $link ? $name : '<a href="' . esc_url( $link ) . '">' . $name . '<span class="screen-reader-text"> ' . esc_html( $purpose ) . '</span></a>' ) . '</strong>';
	foreach ( array_filter( [ $is_default ? '' : forestas_framing_text( 'Inglese', 'English' ), forestas_dashboard_status_label( $post ) ] ) as $label ) {
		$html .= ' <span class="forestas-content-row__label">' . esc_html( $label ) . '</span>';
	}

	$heading = 'slide' === $post->post_type ? trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, FORESTAS_META_SLIDE_HEADING, true ) ) ) : '';
	if ( '' !== $heading && forestas_dashboard_normalize( $heading ) !== forestas_dashboard_normalize( $title ) ) {
		/* translators: %s titolo della slide */
		$html .= '<span class="forestas-content-row__line">' . sprintf( esc_html( forestas_framing_text( 'Sul sito: «%s»', 'On the site: “%s”' ) ), $in_language( $heading ) ) . '</span>';
	}

	$facts = [ forestas_dashboard_type_label( $post->post_type ) ];
	if ( 'published' === $list ) {
		$row = forestas_activity_row( $post->ID );
		/* translators: %s data */
		$facts[] = sprintf( forestas_framing_text( 'Online dal %s', 'Online since %s' ), forestas_dashboard_date( $row->published_at ?? $post->post_date ) );
	} elseif ( 'scheduled' !== $list ) {
		$user_id = 'modified' === $list ? forestas_activity_editor( $post ) : 0;
		/* translators: %s data */
		$fact    = sprintf( $is_trashed ? forestas_framing_text( 'Tolto il %s', 'Removed on %s' ) : forestas_framing_text( 'Modificato il %s', 'Changed on %s' ), forestas_dashboard_date( $post->post_modified ) );
		$facts[] = $user_id ? $fact . ' ' . forestas_framing_text( 'da', 'by' ) . ' ' . get_userdata( $user_id )->display_name : $fact;
	}
	$html .= '<span class="forestas-content-row__line">' . esc_html( implode( ' · ', $facts ) ) . '</span>';

	$note = 'modified' === $list ? forestas_activity_note( $post ) : '';
	if ( '' !== $note ) {
		$html .= '<span class="forestas-content-row__note"><span class="screen-reader-text">' . esc_html( forestas_framing_text( 'Nota:', 'Note:' ) ) . ' </span>' . nl2br( esc_html( $note ) ) . '</span>';
	}

	$actions = [];
	if ( '' !== $page ) {
		$actions[ $page ] = forestas_framing_text( 'Vedi sul sito', 'View on site' );
	}
	$translation = $is_translation && ! $is_trashed ? forestas_dashboard_translation_link( $post->ID, $language, $back ) : '';
	if ( '' !== $translation ) {
		$actions[ $translation ] = forestas_framing_text( 'Modifica traduzione', 'Edit translation' );
	}
	foreach ( $actions as $url => $label ) {
		// Il titolo dopo il testo distingue fra loro i link uguali per chi usa uno screen reader
		$html .= '<a class="forestas-content-row__action" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '<span class="screen-reader-text">: ' . $name . '</span></a>';
	}
	return '<li class="forestas-content-row">' . $html . '</li>';
}

/** @param list<int> $ids */
function forestas_dashboard_rows( array $ids, string $list, array $back = [] ): string {
	_prime_post_caches( $ids, false );
	$rows = array_map( fn( WP_Post $post ): string => forestas_dashboard_row( $post, $list, $back ), array_filter( array_map( 'get_post', $ids ) ) );
	// Senza role="list" Safari non legge come elenco un elenco senza pallini
	return $rows ? '<ul class="forestas-content-rows" role="list">' . implode( '', $rows ) . '</ul>' : '';
}

/**
 * Le prime $shown righe di un elenco, con «Mostra altri» o, arrivati a FORESTAS_DASHBOARD_MAX, cosa fare per trovare le
 * altre. Sempre tutte dalla prima: se nel frattempo un collega salva, nessuna riga si ripete o si perde.
 *
 * @param string $list `search`, `modified` o `published`.
 * @return array{html: string, message: string}
 */
function forestas_dashboard_list( string $list, int $shown, string $text = '' ): array {
	$shown   = (int) min( FORESTAS_DASHBOARD_MAX, max( 1, ceil( $shown / FORESTAS_DASHBOARD_STEP ) ) * FORESTAS_DASHBOARD_STEP );
	$html    = '';
	$message = '';
	$back    = [];
	if ( 'search' === $list ) {
		if ( preg_match_all( '/[\p{L}\p{N}]/u', forestas_dashboard_normalize( $text ) ) < FORESTAS_DASHBOARD_MIN_LETTERS ) {
			$message = forestas_framing_text( 'Scrivi almeno due lettere', 'Type at least two letters' );
			return compact( 'html', 'message' );
		}
		$ids     = forestas_dashboard_search_ids( $text );
		$total   = count( $ids );
		$back    = [ 'forestas_search' => $text, 'forestas_shown' => $shown ];
		$message = 0 === $total
			? forestas_framing_text( 'Nessun contenuto con queste parole', 'No content with these words' )
			/* translators: %d numero */
			: sprintf( 1 === $total ? forestas_framing_text( '%d contenuto trovato', '%d item found' ) : forestas_framing_text( '%d contenuti trovati', '%d items found' ), $total );
	} else {
		// Una riga in più del limite basta a sapere che ce ne sono altre
		$ids   = 'published' === $list ? forestas_dashboard_published_ids( FORESTAS_DASHBOARD_MAX + 1 ) : forestas_dashboard_modified_ids( FORESTAS_DASHBOARD_MAX + 1 );
		$total = count( $ids );
	}

	$scheduled = 'published' === $list ? forestas_dashboard_rows( forestas_dashboard_scheduled_ids(), 'scheduled' ) : '';
	if ( '' !== $scheduled ) {
		$html .= '<h3>' . esc_html( forestas_framing_text( 'In programma', 'Scheduled' ) ) . '</h3>' . $scheduled . '<h3>' . esc_html( forestas_framing_text( 'Online', 'Online' ) ) . '</h3>';
	}
	$html .= forestas_dashboard_rows( array_slice( $ids, 0, $shown ), $list, $back );
	if ( $total > $shown && $shown < FORESTAS_DASHBOARD_MAX ) {
		// Nella bacheca ci sono fino a tre pulsanti uguali: chi usa uno screen reader li distingue dal testo che segue
		$what  = [
			'search'    => forestas_framing_text( 'contenuti trovati', 'items found' ),
			'modified'  => forestas_framing_text( 'contenuti modificati', 'changed items' ),
			'published' => forestas_framing_text( 'contenuti pubblicati', 'published items' ),
		][ $list ];
		$html .= sprintf( '<button type="button" class="button hide-if-no-js" data-shown="%d">%s<span class="screen-reader-text"> %s</span></button>', $shown + FORESTAS_DASHBOARD_STEP, esc_html( forestas_framing_text( 'Mostra altri', 'Show more' ) ), esc_html( $what ) );
	} elseif ( $total > $shown ) {
		$html .= '<p class="description">' . esc_html(
			'search' === $list
				/* translators: %d numero */
				? sprintf( forestas_framing_text( 'Sono i primi %d: aggiungi una parola per trovare gli altri', 'These are the first %d: add a word to find the others' ), FORESTAS_DASHBOARD_MAX )
				: forestas_framing_text( 'Per i contenuti più vecchi usa la ricerca', 'Use the search for older content' )
		) . '</p>';
	}
	return compact( 'html', 'message' );
}

/**
 * Risposta alla richiesta del JavaScript: l'elenco, o il codice HTTP dell'errore.
 *
 * @param array<string, mixed> $request Valori di `$_POST`, con le barre di WordPress.
 * @return array{html: string, message: string}|int
 */
function forestas_dashboard_respond( array $request ): array|int {
	if ( ! current_user_can( FORESTAS_DASHBOARD_CAPABILITY ) || ! is_string( $request['nonce'] ?? null ) || ! wp_verify_nonce( $request['nonce'], FORESTAS_DASHBOARD_NONCE ) ) {
		return 403;
	}
	$text = $request['text'] ?? '';
	if ( ! in_array( $request['list'] ?? '', [ 'search', 'modified', 'published' ], true ) || ! is_string( $text ) ) {
		return 400;
	}
	return forestas_dashboard_list( $request['list'], absint( $request['shown'] ?? 0 ), forestas_dashboard_search_text( $text ) );
}
add_action(
	'wp_ajax_forestas_dashboard_list',
	function () {
		$response = forestas_dashboard_respond( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- lo verifica forestas_dashboard_respond()
		is_int( $response ) ? wp_send_json_error( null, $response ) : wp_send_json_success( $response );
	}
);

/** Testo cercato come arriva da una richiesta: senza barre, su una riga, corto. Le parole restano come sono scritte. */
function forestas_dashboard_search_text( string $text ): string {
	return mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', wp_check_invalid_utf8( wp_unslash( $text ) ) ) ), 0, FORESTAS_DASHBOARD_MAX_TEXT );
}

/**
 * «Cerca nei contenuti». La parola sta nell'indirizzo della bacheca: chi apre un risultato e torna indietro la ritrova, con i
 * risultati. Senza JavaScript il modulo ricarica la pagina.
 */
function forestas_content_search_html(): string {
	$text   = is_string( $_GET['forestas_search'] ?? null ) ? forestas_dashboard_search_text( $_GET['forestas_search'] ) : ''; // phpcs:ignore WordPress.Security -- sola lettura; il testo si pulisce qui e si stampa con l'escape
	$result = '' === $text ? [ 'html' => '', 'message' => '' ] : forestas_dashboard_list( 'search', absint( $_GET['forestas_shown'] ?? 0 ), $text ); // phpcs:ignore WordPress.Security.NonceVerification -- sola lettura
	return sprintf(
		'<form class="forestas-content-search" role="search" method="get" action="%1$s"><label for="forestas-content-search-text">%2$s</label><span class="forestas-content-search__field"><input type="search" id="forestas-content-search-text" name="forestas_search" value="%3$s" maxlength="%4$d" autocomplete="off" aria-describedby="forestas-content-search-help"><button type="submit" class="button button-primary">%5$s</button></span><p class="description" id="forestas-content-search-help">%6$s</p></form><div data-list="search"><p role="status">%7$s</p><div data-rows>%8$s</div></div>',
		esc_url( admin_url( 'index.php' ) ),
		esc_html( forestas_framing_text( 'Parole del titolo o del testo', 'Words from the title or the text' ) ),
		esc_attr( $text ),
		FORESTAS_DASHBOARD_MAX_TEXT,
		esc_html( forestas_framing_text( 'Cerca', 'Search' ) ),
		esc_html( forestas_framing_text( 'News, eventi, «Da sapere», pagine e slide, in italiano e in inglese, anche in bozza.', 'News, events, “Good to know”, pages and slides, in Italian and in English, drafts included.' ) ),
		esc_html( $result['message'] ),
		$result['html']
	);
}

/**
 * «Come leggere questi elenchi»: cosa vuol dire ogni parte di una riga di forestas_dashboard_row(). Una scritta nuova nelle righe
 * si spiega anche qui: tests/dashboard-content.php confronta l'aiuto con le scritte e i link di righe vere.
 */
function forestas_dashboard_help_html(): string {
	$label = fn( string ...$texts ): string => implode( ' ', array_map( fn( string $text ): string => '<span class="forestas-content-row__label">' . esc_html( $text ) . '</span>', $texts ) );
	$items = [
		[
			esc_html( forestas_framing_text( 'Ultime modifiche', 'Latest changes' ) ),
			forestas_framing_text( 'Tutto ciò che è stato salvato, anche le bozze e il cestino. In cima c\'è l\'ultimo salvato.', 'Everything that was saved, drafts and trash included. The last one saved is at the top.' ),
		],
		[
			esc_html( forestas_framing_text( 'Ultimi pubblicati', 'Latest published' ) ),
			forestas_framing_text( 'Solo ciò che è online: in cima c\'è l\'ultimo uscito. Se c\'è qualcosa di programmato, sta prima, sotto «In programma». Pagine, eventi e slide che erano già online prima di questo elenco non ci sono, perché non si sa quando sono usciti.', 'Only what is online: the last one published is at the top. Scheduled items, if any, come first, under “Scheduled”. Pages, events and slides that were already online before this list existed are not here, because we do not know when they were published.' ),
		],
		[
			esc_html( forestas_framing_text( 'Il titolo', 'The title' ) ),
			forestas_framing_text( 'Apre la modifica. Nelle righe con la scritta «Inglese» apre invece la pagina sul sito, se ce n\'è una.', 'Opens the editor. In rows labelled “English” it opens the page on the site instead, if there is one.' ),
		],
		[
			$label( forestas_framing_text( 'Inglese', 'English' ) ),
			forestas_framing_text( 'È la versione inglese: per cambiarla premi «Modifica traduzione». Solo la Home inglese si cambia dal titolo, come quella italiana. Senza questa scritta è la versione italiana.', 'It is the English version: to change it, press “Edit translation”. Only the English Home is edited from its title, like the Italian one. Without this label it is the Italian version.' ),
		],
		[
			$label( forestas_framing_text( 'Bozza', 'Draft' ), forestas_framing_text( 'In attesa di revisione', 'Pending review' ), forestas_framing_text( 'Programmato per il…', 'Scheduled for…' ), forestas_framing_text( 'Privato', 'Private' ) ),
			forestas_framing_text( 'I visitatori non lo vedono. Senza una di queste scritte, e senza «Nel cestino», è online.', 'Visitors cannot see it. If it has none of these labels and is not “In the trash”, it is online.' ),
		],
		[
			$label( forestas_framing_text( 'Nel cestino', 'In the trash' ) ),
			forestas_framing_text( 'È stato tolto: «Tolto il…» dice quando. Il titolo apre il cestino, da dove si può ripristinare.', 'It was removed: “Removed on…” tells you when. The title opens the trash, where you can restore it.' ),
		],
		[
			esc_html( forestas_framing_text( 'Vedi sul sito', 'View on site' ) ),
			forestas_framing_text( 'Apre la pagina che vedono i visitatori. Manca se il contenuto non è online, e nelle slide, che non hanno una pagina loro.', 'Opens the page visitors see. It is missing when the item is not online, and for slides, which have no page of their own.' ),
		],
		[
			esc_html( forestas_framing_text( 'Modificato il… da…', 'Changed on… by…' ) ),
			forestas_framing_text( 'Quando è stato salvato l\'ultima volta e da chi. Il nome si legge solo in «Ultime modifiche», e manca quando non è certo.', 'When it was last saved and by whom. The name appears only in “Latest changes”, and is missing when it is not certain.' ),
		],
		[
			esc_html( forestas_framing_text( 'Online dal…', 'Online since…' ) ),
			forestas_framing_text( 'Il giorno in cui è uscito sul sito. Per le traduzioni che erano già online prima di questo elenco è di solito quello della versione italiana.', 'The day it was published on the site. For translations that were already online before this list existed, it is usually the day of the Italian version.' ),
		],
		[
			esc_html( forestas_framing_text( 'La nota, con la riga grigia a sinistra', 'The note, with the grey line on the left' ) ),
			forestas_framing_text( 'L\'ha scritta chi ha salvato, per dire cosa ha cambiato. Si legge solo in «Ultime modifiche»: se manca, nell\'ultimo salvataggio non è stata scritta.', 'Written by whoever saved, to say what they changed. It appears only in “Latest changes”: if it is missing, none was written in the last save.' ),
		],
		[
			esc_html( forestas_framing_text( 'Sul sito: «…»', 'On the site: “…”' ) ),
			forestas_framing_text( 'È il titolo della slide che leggono i visitatori, quando è diverso da quello del pannello.', 'It is the slide title visitors read, when it differs from the one in the admin area.' ),
		],
	];
	$html = '';
	foreach ( $items as [ $term, $description ] ) {
		$html .= '<dt>' . $term . '</dt><dd>' . esc_html( $description ) . '</dd>';
	}
	return '<details class="forestas-content-help"><summary>' . esc_html( forestas_framing_text( 'Come leggere questi elenchi', 'How to read these lists' ) ) . '</summary><dl>' . $html . '</dl><p>' . esc_html( forestas_framing_text( 'Le righe di «Cerca nei contenuti» si leggono allo stesso modo.', 'Rows in “Search content” read the same way.' ) ) . '</p></details>';
}

/** «Ultime attività»: due schede, la seconda si carica quando la si apre (assets/js/dashboard-content.js). */
function forestas_content_activity_html(): string {
	$tabs   = [
		'modified'  => forestas_framing_text( 'Ultime modifiche', 'Latest changes' ),
		'published' => forestas_framing_text( 'Ultimi pubblicati', 'Latest published' ),
	];
	$names  = '';
	$panels = '';
	foreach ( $tabs as $list => $label ) {
		$is_open = 'modified' === $list;
		$names  .= sprintf( '<button type="button" class="button" role="tab" id="forestas-tab-%1$s" aria-controls="forestas-panel-%1$s" aria-selected="%2$s"%3$s>%4$s</button>', $list, $is_open ? 'true' : 'false', $is_open ? '' : ' tabindex="-1"', esc_html( $label ) );
		$panels .= sprintf( '<div role="tabpanel" id="forestas-panel-%1$s" aria-labelledby="forestas-tab-%1$s" data-list="%1$s"%2$s><p role="status"></p><div data-rows>%3$s</div></div>', $list, $is_open ? '' : ' hidden', $is_open ? forestas_dashboard_list( $list, FORESTAS_DASHBOARD_STEP )['html'] : '' );
	}
	return '<div class="forestas-content-activity">' . forestas_dashboard_help_html() . '<div class="forestas-dashboard-choices hide-if-no-js" role="tablist" aria-label="' . esc_attr( forestas_framing_text( 'Ultime attività', 'Latest activity' ) ) . '">' . $names . '</div>' . $panels . '</div>';
}

// Priorità 9: la ricerca si registra prima di «Statistiche del sito» (inc/site-stats-admin.php, 10) e sta sopra
add_action(
	'wp_dashboard_setup',
	function () {
		remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
		if ( ! current_user_can( FORESTAS_DASHBOARD_CAPABILITY ) ) {
			return;
		}
		// Priorità «high»: WordPress la stampa prima dei riquadri che l'utente ha già riordinato
		wp_add_dashboard_widget( FORESTAS_CONTENT_SEARCH_BOX, forestas_framing_text( 'Cerca nei contenuti', 'Search content' ), fn() => print forestas_content_search_html(), null, null, 'normal', 'high' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escape nella funzione
		wp_add_dashboard_widget( FORESTAS_CONTENT_ACTIVITY_BOX, forestas_framing_text( 'Ultime attività', 'Latest activity' ), fn() => print forestas_content_activity_html(), null, null, 'side', 'high' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escape nella funzione
	},
	9
);

add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		if ( 'index.php' !== $hook || ! current_user_can( FORESTAS_DASHBOARD_CAPABILITY ) ) {
			return;
		}
		wp_register_style( 'forestas-dashboard-choices', get_stylesheet_directory_uri() . '/assets/css/dashboard-choices.css', [], forestas_versione() );
		wp_enqueue_style( 'forestas-dashboard-content', get_stylesheet_directory_uri() . '/assets/css/dashboard-content.css', [ 'forestas-dashboard-choices' ], forestas_versione() );
		wp_enqueue_script( 'forestas-dashboard-content', get_stylesheet_directory_uri() . '/assets/js/dashboard-content.js', [], forestas_versione(), true );
		wp_add_inline_script(
			'forestas-dashboard-content',
			'window.forestasDashboard = ' . wp_json_encode(
				[
					'url'     => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( FORESTAS_DASHBOARD_NONCE ),
					'step'    => FORESTAS_DASHBOARD_STEP,
					'loading' => forestas_framing_text( 'Carico…', 'Loading…' ),
					'expired' => forestas_framing_text( 'La sessione è scaduta: ricarica la pagina, ed entra di nuovo se serve.', 'Your session has expired: reload the page, and log in again if needed.' ),
					'offline' => forestas_framing_text( 'Il sito non risponde: controlla la connessione e riprova.', 'The site is not responding: check your connection and try again.' ),
					'failed'  => forestas_framing_text( 'Qualcosa non ha funzionato: riprova fra poco.', 'Something went wrong: try again in a moment.' ),
				]
			) . ';',
			'before'
		);
	}
);

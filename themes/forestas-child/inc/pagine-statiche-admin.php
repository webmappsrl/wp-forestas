<?php
/**
 * Riquadro «Allegati e galleria» nell'editor delle pagine (oc:8758) e «Allegati, collegamenti e galleria»
 * in quello delle news (oc:8759): gli stessi campi personalizzati (wpf_allegati, wpf_galleria, per le
 * news anche wpf_collegamenti e wpf_in_evidenza) che leggono i template e che scrive la sincronizzazione
 * da Drupal. Sono l'equivalente dei campi della pagina e della news di Drupal, che la redazione gestisce
 * dalla libreria media e dal form, nello stesso ordine del form della news di Drupal (allegati,
 * collegamenti, galleria); «In evidenza» sta in un riquadro a parte, in cima alla colonna laterale,
 * perché decide se la news compare nella pagina News. Il sottotitolo della testata è il Riassunto nativo; per le
 * news data, immagine principale, tipologia (sottocategoria di News) e tag sono i campi nativi del post.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_RIQUADRO_NONCE = 'forestas_riquadro_pagina';

add_action(
	'add_meta_boxes_page',
	function ( WP_Post $post ) {
		// Un allegato messo in una pagina che si compone da sola non uscirebbe sul sito (oc:9212)
		if ( ! forestas_page_is_automatic( $post->ID ) ) {
			add_meta_box( 'forestas-riquadro-pagina', 'Allegati e galleria', 'forestas_riquadro_pagina', 'page', 'normal', 'high' );
		}
		if ( forestas_page_look_fields( $post->ID ) ) {
			add_meta_box( 'forestas-aspetto', 'Colore e testata', 'forestas_riquadro_aspetto', 'page', 'side' );
		}
	}
);

/*
 * Riquadro laterale «Colore e testata» delle pagine (oc:8760): i campi «Colore tematico» e «Layout» del form
 * della pagina di Drupal, per una pagina creata in WordPress. Il colore (_wpf_colore, vocabolario
 * colore_content_type di Drupal) dà il colore della barretta di una pagina fuori dal menu principale; la
 * testata è quella con l'immagine o il solo titolo (_wpf_testata, il layout «Pagina con solo titolo
 * centrato»). Sono nel form del riquadro principale e si salvano con forestas_riquadro_salva.
 */
const FORESTAS_COLORI_TEMATICI = [
	''               => 'Nessuno',
	'is-pathway'     => 'Sentieri',
	'is-poi'         => 'Punti di interesse - da vedere',
	'is-itineraries' => 'Itinerari',
	'is-news'        => 'News',
	'is-sapere'      => 'Da sapere',
	'is-event'       => 'Eventi',
];

function forestas_riquadro_aspetto( WP_Post $post ): void {
	// Il nonce del salvataggio sta nel riquadro principale, che nelle pagine che si compongono da sole non c'è
	if ( forestas_page_is_automatic( $post->ID ) ) {
		wp_nonce_field( FORESTAS_RIQUADRO_NONCE, FORESTAS_RIQUADRO_NONCE );
	}
	$campi = forestas_page_look_fields( $post->ID );
	if ( in_array( FORESTAS_META_COLORE, $campi, true ) ) {
		$colore = (string) get_post_meta( $post->ID, FORESTAS_META_COLORE, true );
		$voci   = '';
		foreach ( FORESTAS_COLORI_TEMATICI as $valore => $nome ) {
			$voci .= sprintf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $valore ), selected( $colore, $valore, false ), esc_html( $nome ) );
		}
		printf(
			'<p><label for="forestas-colore"><strong>Colore tematico</strong></label><br><select id="forestas-colore" name="forestas_colore" style="width:100%%">%1$s</select></p><p class="description">Colore della barretta della testata.</p>',
			$voci // phpcs:ignore WordPress.Security.EscapeOutput -- escapato qui sopra
		);
	}
	if ( in_array( FORESTAS_META_TESTATA, $campi, true ) ) {
		printf(
			'<p><label for="forestas-testata"><strong>Testata</strong></label><br><select id="forestas-testata" name="forestas_testata" style="width:100%%"><option value="">Con immagine</option><option value="titolo"%1$s>Solo titolo centrato</option></select></p>',
			selected( get_post_meta( $post->ID, FORESTAS_META_TESTATA, true ), 'titolo', false )
		);
	}
}
add_action(
	'add_meta_boxes_post',
	function () {
		add_meta_box( 'forestas-riquadro-pagina', 'Allegati, collegamenti e galleria', 'forestas_riquadro_pagina', 'post', 'normal', 'high' );
		// «In evidenza» decide se la news compare nella pagina News: sta da solo in cima alla colonna
		// laterale, sopra «Pubblica», perché la redazione lo veda prima di pubblicare
		add_meta_box( 'forestas-in-evidenza', 'In evidenza', 'forestas_riquadro_in_evidenza', 'post', 'side', 'high' );
	}
);
// Eventi e «da sapere» (oc:8760): gli stessi campi del form di Drupal, più date e luogo dell'evento
add_action(
	'add_meta_boxes_evento',
	function () {
		add_meta_box( 'forestas-evento', 'Date e luogo', 'forestas_riquadro_evento', 'evento', 'normal', 'high' );
		add_meta_box( 'forestas-riquadro-pagina', 'Allegati, collegamenti e galleria', 'forestas_riquadro_pagina', 'evento', 'normal', 'high' );
		// Niente «In evidenza», che c'è nel form di Drupal: nessuna pagina del sito la legge per gli eventi (oc:9212)
	}
);
add_action(
	'add_meta_boxes_da_sapere',
	function () {
		add_meta_box( 'forestas-riquadro-pagina', 'Allegati e galleria', 'forestas_riquadro_pagina', 'da_sapere', 'normal', 'high' );
		add_meta_box( 'forestas-in-evidenza', 'In evidenza', 'forestas_riquadro_in_evidenza', 'da_sapere', 'side', 'high' );
	}
);

/*
 * Il riquadro «Riassunto» (il sottotitolo della testata) è nascosto di default da WordPress: sulle pagine
 * si mostra, se no la redazione non lo trova. Vale per chi non ha cambiato le «Impostazioni schermata».
 */
add_filter(
	'default_hidden_meta_boxes',
	function ( array $nascosti, WP_Screen $schermata ): array {
		return in_array( $schermata->post_type, [ 'page', ...FORESTAS_TIPI_IMPORTATI ], true ) ? array_values( array_diff( $nascosti, [ 'postexcerpt' ] ) ) : $nascosti;
	},
	10,
	2
);

/*
 * Vero finché la sincronizzazione da Drupal scrive davvero: DRUPAL_SYNC arriva dal .env di wp-forestas
 * nell'ambiente del container, e Apache lo vede (verificato con getenv). Lo stesso controllo è in
 * docker/scripts/config/pagine.php.
 */
function forestas_sincronizzazione_accesa(): bool {
	return getenv( 'DRUPAL_SYNC' ) === 'on';
}

/*
 * Immagini delle pagine e dei contenuti sincronizzati, news, eventi e «da sapere» (in evidenza, galleria e
 * allegati che sono immagini), e delle tipologie dei «da sapere»:
 * quelle che la sincronizzazione riallinea.
 */
function forestas_immagini_sincronizzate(): array {
	static $ids = null;
	if ( $ids === null ) {
		$ids = [];
		$pagine = array_merge(
			get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_PAGINA, 'suppress_filters' => true ] ),
			get_posts( [ 'post_type' => FORESTAS_TIPI_IMPORTATI, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_NID, 'suppress_filters' => true ] )
		);
		update_meta_cache( 'post', $pagine ); // i meta di tutte in una query, non tre per contenuto
		foreach ( $pagine as $pagina ) {
			$ids[] = (int) get_post_thumbnail_id( $pagina );
			array_push( $ids, ...forestas_meta_ids( $pagina, FORESTAS_META_GALLERIA ), ...forestas_meta_ids( $pagina, FORESTAS_META_ALLEGATI ) );
		}
		// Le immagini delle tipologie dei «da sapere», che la sincronizzazione riscrive allo stesso modo (oc:8760)
		$tipologie = get_terms( [ 'taxonomy' => 'tipologia_da_sapere', 'hide_empty' => false, 'fields' => 'ids' ] );
		foreach ( is_array( $tipologie ) ? $tipologie : [] as $tipologia ) {
			$ids[] = (int) get_term_meta( $tipologia, FORESTAS_TERM_META_IMMAGINE, true );
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
	}
	return $ids;
}

/** Una voce dell'elenco del riquadro: miniatura o icona, nome, pulsante per toglierla. */
function forestas_riquadro_voce( int $id, string $nome_campo ): string {
	$anteprima = wp_attachment_is_image( $id )
		? wp_get_attachment_image( $id, 'thumbnail' )
		: '<span class="dashicons dashicons-media-document" aria-hidden="true"></span>';
	return sprintf(
		'<li class="forestas-riquadro-voce" data-id="%1$d"><span class="forestas-riquadro-trascina dashicons dashicons-menu" aria-hidden="true"></span>%2$s<span class="forestas-riquadro-nome">%3$s</span><input type="hidden" name="%4$s[]" value="%1$d"><button type="button" class="button-link forestas-riquadro-togli">%5$s</button></li>',
		$id,
		$anteprima,
		esc_html( get_the_title( $id ) ?: basename( (string) get_attached_file( $id ) ) ),
		esc_attr( $nome_campo ),
		'Togli'
	);
}

/*
 * Una riga dei collegamenti di una news: indirizzo e testo, come il widget «link» del form di Drupal
 * (testo facoltativo: senza, il sito mostra l'indirizzo). Campo di testo e non «url»: i collegamenti
 * verso il sito stesso sono percorsi relativi (/news/x/, come li scrive l'import), che un campo «url»
 * rifiuterebbe bloccando il salvataggio della news.
 */
function forestas_riquadro_collegamento( string $url, string $titolo ): string {
	return sprintf(
		'<li class="forestas-riquadro-voce forestas-riquadro-collegamento"><span class="forestas-riquadro-trascina dashicons dashicons-menu" aria-hidden="true"></span>'
		. '<label>URL <input type="text" name="%1$s[url][]" value="%2$s" class="regular-text" placeholder="https://… o /news/…"></label>'
		. '<label>Testo del collegamento <input type="text" name="%1$s[titolo][]" value="%3$s" class="regular-text"></label>'
		. '<button type="button" class="button-link forestas-riquadro-togli">Togli</button></li>',
		esc_attr( FORESTAS_META_COLLEGAMENTI ),
		esc_attr( $url ),
		esc_attr( $titolo )
	);
}

/** Finché la sincronizzazione è accesa: le modifiche a un contenuto che arriva da Drupal si perdono al giro dopo. */
function forestas_drupal_notice( WP_Post $post ): void {
	$tipo      = $post->post_type;
	$da_drupal = '' !== get_post_meta( $post->ID, 'page' === $tipo ? FORESTAS_META_PAGINA : FORESTAS_META_NID, true );
	if ( ! $da_drupal || ! forestas_sincronizzazione_accesa() ) {
		return;
	}
	$aspetto = 'page' === $tipo ? forestas_page_look_fields( $post->ID ) : [];
	$campi   = array_keys( array_filter( [ 'titolo' => true, 'riassunto' => current_user_can( 'manage_options' ) || forestas_page_shows_excerpt( $post->ID ), 'immagine' => true, 'colore' => in_array( FORESTAS_META_COLORE, $aspetto, true ), 'testata' => in_array( FORESTAS_META_TESTATA, $aspetto, true ) ] ) );
	$ultimo  = array_pop( $campi );
	$avvisi  = [
		'post'      => 'Questa news è ancora collegata al vecchio sito: testo, riassunto, data, immagine, categorie, tag, allegati, collegamenti, galleria e «In evidenza» vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.',
		'evento'    => 'Questo evento è ancora collegato al vecchio sito: testo, riassunto, date, luogo, immagine, tag, allegati, collegamenti e galleria vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.',
		'da_sapere' => 'Questo contenuto è ancora collegato al vecchio sito: testo, riassunto, immagine, categorie, tag, allegati e galleria vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.',
		'page'      => forestas_page_is_automatic( $post->ID )
			? sprintf( 'Questa pagina è ancora collegata al vecchio sito: %s vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.', implode( ', ', $campi ) . ' e ' . $ultimo )
			: 'Questa pagina è ancora collegata al vecchio sito: testo, riassunto, allegati, galleria, colore e testata vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.',
	];
	printf( '<p class="notice notice-warning inline forestas-riquadro-avviso">%s</p>', esc_html( $avvisi[ $tipo ] ?? $avvisi['page'] ) );
}
// Le pagine che si compongono da sole non hanno il riquadro degli allegati, dove sta l'avviso delle altre
add_action(
	'edit_form_after_title',
	function ( WP_Post $post ) {
		if ( forestas_page_is_automatic( $post->ID ) ) {
			forestas_drupal_notice( $post );
		}
	}
);

function forestas_riquadro_pagina( WP_Post $post ): void {
	wp_nonce_field( FORESTAS_RIQUADRO_NONCE, FORESTAS_RIQUADRO_NONCE );
	$tipo = $post->post_type;
	forestas_drupal_notice( $post );
	// Nell'ordine del form di Drupal: allegati, collegamenti (news ed eventi), galleria. «In evidenza» ha un
	// riquadro suo nella colonna laterale (forestas_riquadro_in_evidenza)
	forestas_riquadro_media( $post, FORESTAS_META_ALLEGATI, 'Allegati', 'Aggiungi dalla libreria media', '', 'Documenti mostrati sotto il testo, con formato e dimensione; si aprono in una nuova finestra. Si riordinano trascinandoli.' );
	if ( in_array( $tipo, [ 'post', 'evento' ], true ) ) {
		forestas_riquadro_collegamenti( $post );
	}
	forestas_riquadro_media( $post, FORESTAS_META_GALLERIA, 'Galleria', 'Aggiungi immagini', 'image', 'Immagini mostrate in griglia sotto il testo. Si riordinano trascinandole.' );
}

/*
 * Riquadro laterale «In evidenza» di news e «da sapere». Il nonce è quello del riquadro principale, che c'è sempre
 * (anche nascosto dalle «Impostazioni schermata» resta nel form): il salvataggio è forestas_riquadro_salva.
 */
function forestas_riquadro_in_evidenza( WP_Post $post ): void {
	[ $etichetta, $aiuto ] = match ( $post->post_type ) {
		// Qui la spunta cambia l'ordine, non decide se il contenuto si vede (oc:9214)
		'da_sapere' => [ 'Mostra per primo', 'Questo contenuto viene prima degli altri nella pagina Da sapere e in quella della sua categoria. Fra quelli in evidenza viene prima il più recente.' ],
		default     => [ 'Mostra nella pagina News', 'La pagina News mostra solo le 4 news in evidenza più recenti: senza questa spunta la news si vede solo in «Tutte le news» (e, se è un\'attività, in «Attività e comunicazioni»). Con la spunta un\'attività va anche in cima alla sua pagina.' ],
	};
	printf(
		'<p><input type="hidden" name="%1$s_presente" value="1"><label class="forestas-in-evidenza"><input type="checkbox" name="%1$s" value="1"%2$s> %3$s</label></p><p class="description">%4$s</p>',
		esc_attr( FORESTAS_META_IN_EVIDENZA ),
		checked( get_post_meta( $post->ID, FORESTAS_META_IN_EVIDENZA, true ), '1', false ),
		$etichetta,
		$aiuto // phpcs:ignore WordPress.Security.EscapeOutput -- testi fissi, qui sopra
	);
}

/*
 * Date e luogo di un evento (oc:8760), negli stessi meta dell'import: data di inizio (obbligatoria per
 * pubblicare, forestas_evento_data_obbligatoria), data di fine facoltativa, luogo nelle parti del modulo
 * address di Drupal. Il nonce è quello del riquadro principale.
 */
function forestas_riquadro_evento( WP_Post $post ): void {
	$luogo = (array) get_post_meta( $post->ID, FORESTAS_META_EVENTO_LUOGO, true );
	$campo = fn( string $nome, string $etichetta, string $valore, string $tipo = 'text', string $extra = '' ) => sprintf(
		'<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="%3$s" id="%1$s" name="%1$s" value="%4$s" class="widefat"%5$s></p>',
		esc_attr( $nome ),
		esc_html( $etichetta ),
		esc_attr( $tipo ),
		esc_attr( $valore ),
		$extra
	);
	echo '<input type="hidden" name="forestas_evento_presente" value="1">';
	echo $campo( 'forestas_evento_inizio', 'Data di inizio (obbligatoria)', (string) get_post_meta( $post->ID, FORESTAS_META_EVENTO_INIZIO, true ), 'date' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapato in $campo
	echo $campo( 'forestas_evento_fine', 'Data di fine (solo se l\'evento dura più giorni)', (string) get_post_meta( $post->ID, FORESTAS_META_EVENTO_FINE, true ), 'date' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p><strong>Luogo</strong></p>';
	foreach ( FORESTAS_CAMPI_LUOGO as $parte => $etichetta ) {
		echo $campo( "forestas_luogo_{$parte}", $etichetta, (string) ( $luogo[ $parte ] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

// Parti del luogo di un evento, nell'ordine in cui si mostrano (le chiavi del modulo address di Drupal)
const FORESTAS_CAMPI_LUOGO = [
	'organization'        => 'Nome del luogo',
	'address_line1'       => 'Indirizzo',
	'address_line2'       => 'Seconda riga',
	'postal_code'         => 'CAP',
	'locality'            => 'Località',
	'administrative_area' => 'Provincia',
];

/*
 * Un evento senza data di inizio, o con date sbagliate, non si pubblica: resta in bozza con un avviso. Senza la data non
 * comparirebbe al suo posto negli elenchi, ordinati per data di inizio (oc:8760). Un evento già online non sparisce per una data
 * scritta male: resta con quelle di prima, che forestas_riquadro_salva() non tocca (oc:9212).
 */
add_filter(
	'wp_insert_post_data',
	function ( array $dati, array $inviati ): array {
		if ( $dati['post_type'] !== 'evento' || ! in_array( $dati['post_status'], [ 'publish', 'future' ], true ) ) {
			return $dati;
		}
		$id     = (int) ( $inviati['ID'] ?? 0 );
		$prima  = array_map( fn( string $meta ): string => $id ? (string) get_post_meta( $id, $meta, true ) : '', [ FORESTAS_META_EVENTO_INIZIO, FORESTAS_META_EVENTO_FINE ] );
		$online = $id && in_array( get_post_status( $id ), [ 'publish', 'future' ], true );
		if ( ! empty( $inviati['forestas_evento_presente'] ) ) {
			$date = array_map( fn( string $campo ): string => trim( sanitize_text_field( (string) ( $inviati[ $campo ] ?? '' ) ) ), [ 'forestas_evento_inizio', 'forestas_evento_fine' ] );
		} elseif ( is_admin() && $id && ( wp_doing_ajax() || isset( $_REQUEST['bulk_edit'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- la verifica la fa WordPress prima del salvataggio
			// Modifica rapida e di massa dell'elenco, che non mandano il riquadro: valgono le date già salvate.
			// Non l'import, che crea il post prima di scriverne i meta (e gira da WP-CLI, fuori dall'admin)
			$date = $prima;
		} else {
			return $dati;
		}
		$errore = forestas_event_dates_error( ...$date );
		if ( $errore === '' ) {
			if ( ! $online && max( $date ) < wp_date( 'Y-m-d' ) ) {
				forestas_editor_warn( $id, forestas_testo( 'L\'evento è online ma la sua data è già passata: se non è voluto, controlla l\'anno.', 'The event is online but its date is in the past: if this is not intended, check the year.' ) );
			}
			return $dati;
		}
		if ( $online && forestas_event_dates_error( ...$prima ) === '' ) {
			forestas_editor_warn( $id, $errore . ' ' . forestas_testo( 'L\'evento è ancora online e restano le date di prima.', 'The event is still online and the previous dates were kept.' ) );
			return $dati;
		}
		$dati['post_status'] = 'draft';
		forestas_editor_warn( $id, $errore . ' ' . forestas_testo( 'L\'evento è stato salvato come bozza.', 'The event was saved as a draft.' ) );
		return $dati;
	},
	10,
	2
);

/* Un elenco di media del riquadro (allegati o galleria), dalla libreria media (assets/js/riquadro-pagina.js). */
function forestas_riquadro_media( WP_Post $post, string $campo, string $titolo, string $pulsante, string $tipo, string $aiuto ): void {
	$voci = implode( '', array_map( fn( $id ) => forestas_riquadro_voce( $id, $campo ), forestas_meta_ids( $post->ID, $campo ) ) );
	printf(
		'<div class="forestas-riquadro-elenco" data-campo="%1$s" data-tipo="%2$s"><p><strong>%3$s</strong></p><ul>%4$s</ul><input type="hidden" name="%1$s_presente" value="1"><button type="button" class="button forestas-riquadro-aggiungi">%5$s</button> <span class="description">%6$s</span></div>',
		esc_attr( $campo ),
		esc_attr( $tipo ),
		esc_html( $titolo ),
		$voci,
		esc_html( $pulsante ),
		esc_html( $aiuto )
	);
}

/* Collegamenti di una news: righe di indirizzo e testo, con «Aggiungi un collegamento» (assets/js/riquadro-pagina.js). */
function forestas_riquadro_collegamenti( WP_Post $post ): void {
	$righe = '';
	foreach ( (array) get_post_meta( $post->ID, FORESTAS_META_COLLEGAMENTI, true ) as $c ) {
		if ( is_array( $c ) && ! empty( $c['url'] ) ) {
			$righe .= forestas_riquadro_collegamento( (string) $c['url'], (string) ( $c['titolo'] ?? '' ) );
		}
	}
	printf(
		'<div class="forestas-riquadro-elenco forestas-riquadro-collegamenti"><p><strong>Collegamenti</strong></p><ul>%1$s</ul><template>%2$s</template><input type="hidden" name="%3$s_presente" value="1"><button type="button" class="button forestas-riquadro-aggiungi-collegamento">Aggiungi un collegamento</button> <span class="description">Link a un altro sito o a una pagina di questo sito, mostrati sotto gli allegati; si aprono in una nuova finestra. Il testo è facoltativo: senza, si mostra l\'indirizzo. Si riordinano trascinandoli.</span></div>',
		$righe,
		forestas_riquadro_collegamento( '', '' ),
		esc_attr( FORESTAS_META_COLLEGAMENTI )
	);
}

/**
 * Collegamenti scritti nel riquadro. Una riga senza un indirizzo che si apre non si salva, con un avviso che dice quale; una già
 * salvata resta com'è, anche se oggi non passerebbe il controllo (oc:9212).
 *
 * @param array<string, mixed> $written `url` e `titolo`: gli stessi indici.
 * @return list<array{titolo: string, url: string}>
 */
function forestas_links_from_box( int $id, array $written ): array {
	$saved = array_column( array_filter( (array) get_post_meta( $id, FORESTAS_META_COLLEGAMENTI, true ), 'is_array' ), 'url' );
	$links = [];
	foreach ( (array) ( $written['url'] ?? [] ) as $i => $address ) {
		$address = trim( (string) $address );
		$title   = sanitize_text_field( (string) ( $written['titolo'][ $i ] ?? '' ) );
		$url     = in_array( $address, $saved, true ) ? $address : forestas_clean_link( $address );
		if ( null === $url ) {
			forestas_editor_warn( $id, sprintf( forestas_testo( 'Il collegamento «%1$s» non è stato salvato: l\'indirizzo «%2$s» %3$s.', 'The link “%1$s” was not saved: the address “%2$s” %3$s.' ), '' !== $title ? $title : $address, $address, forestas_link_problem( $address ) ) );
		} elseif ( '' !== $url ) {
			$links[] = [ 'titolo' => $title, 'url' => $url ];
		} elseif ( '' !== $title ) {
			forestas_editor_warn( $id, sprintf( forestas_testo( 'Il collegamento «%s» non è stato salvato: manca l\'indirizzo.', 'The link “%s” was not saved: the address is missing.' ), $title ) );
		}
	}
	return $links;
}

/* Salvataggio del riquadro, per pagine e news. */
function forestas_riquadro_salva( int $id ): void {
	if ( ! isset( $_POST[ FORESTAS_RIQUADRO_NONCE ] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_RIQUADRO_NONCE ] ) ), FORESTAS_RIQUADRO_NONCE )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| ! forestas_is_submitted_post( $id )
		|| ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( [ FORESTAS_META_ALLEGATI, FORESTAS_META_GALLERIA ] as $campo ) {
		if ( empty( $_POST[ "{$campo}_presente" ] ) ) {
			continue; // riquadro non inviato (per esempio salvataggio rapido): il campo non si tocca
		}
		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST[ $campo ] ?? [] ) ), fn( $a ) => get_post_type( $a ) === 'attachment' ) ) );
		if ( $campo === FORESTAS_META_GALLERIA ) {
			// Nella galleria un documento non si vedrebbe (oc:9212)
			foreach ( $ids as $i => $file ) {
				if ( ! wp_attachment_is_image( $file ) ) {
					unset( $ids[ $i ] );
					forestas_editor_warn( $id, sprintf( forestas_testo( '«%s» non è una foto: nella galleria non si vedrebbe, quindi non è stato aggiunto. Mettilo negli allegati.', '“%s” is not a photo: it would not be shown in the gallery, so it was not added. Put it in the attachments.' ), wp_basename( (string) get_attached_file( $file ) ) ) );
				}
			}
			$ids = array_values( $ids );
		}
		$ids ? update_post_meta( $id, $campo, $ids ) : delete_post_meta( $id, $campo );
	}
	$tipo = get_post_type( $id );
	// Il riquadro mostra solo i campi che contano in quella pagina: uno non inviato resta com'è
	if ( $tipo === 'page' && isset( $_POST['forestas_colore'] ) ) {
		$colore = sanitize_key( wp_unslash( (string) $_POST['forestas_colore'] ) );
		$colore !== '' && isset( FORESTAS_COLORI_TEMATICI[ $colore ] ) ? update_post_meta( $id, FORESTAS_META_COLORE, $colore ) : delete_post_meta( $id, FORESTAS_META_COLORE );
	}
	if ( $tipo === 'page' && isset( $_POST['forestas_testata'] ) ) {
		$_POST['forestas_testata'] === 'titolo' ? update_post_meta( $id, FORESTAS_META_TESTATA, 'titolo' ) : delete_post_meta( $id, FORESTAS_META_TESTATA );
	}
	if ( $tipo === 'evento' && ! empty( $_POST['forestas_evento_presente'] ) ) {
		$date = array_map( fn( string $campo ): string => trim( sanitize_text_field( wp_unslash( (string) ( $_POST[ $campo ] ?? '' ) ) ) ), [ FORESTAS_META_EVENTO_INIZIO => 'forestas_evento_inizio', FORESTAS_META_EVENTO_FINE => 'forestas_evento_fine' ] );
		// Online con date sbagliate: restano quelle di prima, e l'avviso l'ha già dato wp_insert_post_data
		if ( forestas_event_dates_error( ...array_values( $date ) ) === '' || ! in_array( get_post_status( $id ), [ 'publish', 'future' ], true ) ) {
			foreach ( $date as $meta => $data ) {
				preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data ) ? update_post_meta( $id, $meta, $data ) : delete_post_meta( $id, $meta );
			}
		}
		$luogo = array_filter( array_map( fn( $parte ) => sanitize_text_field( wp_unslash( (string) ( $_POST[ "forestas_luogo_{$parte}" ] ?? '' ) ) ), array_combine( array_keys( FORESTAS_CAMPI_LUOGO ), array_keys( FORESTAS_CAMPI_LUOGO ) ) ) );
		// Il paese non è fra i campi: gli eventi sono in Sardegna, come tutti gli 8 luoghi di Drupal (IT)
		$luogo ? update_post_meta( $id, FORESTAS_META_EVENTO_LUOGO, $luogo + [ 'country_code' => 'IT' ] ) : delete_post_meta( $id, FORESTAS_META_EVENTO_LUOGO );
	}
	if ( ! empty( $_POST[ FORESTAS_META_COLLEGAMENTI . '_presente' ] ) && in_array( $tipo, [ 'post', 'evento' ], true ) ) {
		$collegamenti = forestas_links_from_box( $id, (array) wp_unslash( $_POST[ FORESTAS_META_COLLEGAMENTI ] ?? [] ) );
		$collegamenti ? update_post_meta( $id, FORESTAS_META_COLLEGAMENTI, $collegamenti ) : delete_post_meta( $id, FORESTAS_META_COLLEGAMENTI );
	}
	if ( ! empty( $_POST[ FORESTAS_META_IN_EVIDENZA . '_presente' ] ) && in_array( $tipo, FORESTAS_TIPI_IMPORTATI, true ) ) {
		empty( $_POST[ FORESTAS_META_IN_EVIDENZA ] ) ? delete_post_meta( $id, FORESTAS_META_IN_EVIDENZA ) : update_post_meta( $id, FORESTAS_META_IN_EVIDENZA, '1' );
	}
}
add_action( 'save_post_page', 'forestas_riquadro_salva' );
add_action( 'save_post_post', 'forestas_riquadro_salva' );
add_action( 'save_post_evento', 'forestas_riquadro_salva' );
add_action( 'save_post_da_sapere', 'forestas_riquadro_salva' );

add_action(
	'admin_enqueue_scripts',
	function ( string $pagina ) {
		if ( ! in_array( $pagina, [ 'post.php', 'post-new.php' ], true ) || ! in_array( get_current_screen()->post_type, [ 'page', ...FORESTAS_TIPI_IMPORTATI ], true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'forestas-riquadro-pagina', get_stylesheet_directory_uri() . '/assets/js/riquadro-pagina.js', [ 'jquery', 'jquery-ui-sortable' ], forestas_versione(), true );
		wp_add_inline_style(
			'common',
			'.forestas-riquadro-avviso{padding:8px 12px}.forestas-riquadro-elenco ul{margin:0 0 8px}.forestas-riquadro-voce{display:flex;align-items:center;gap:10px;padding:6px 8px;border:1px solid #dcdcde;background:#fff;margin-bottom:4px}'
			. '.forestas-riquadro-voce img{width:40px;height:40px;object-fit:cover}.forestas-riquadro-nome{flex:1}.forestas-riquadro-trascina{cursor:move;color:#8c8f94}'
			. '.forestas-riquadro-collegamento label{display:flex;flex-direction:column;gap:2px;flex:1}.forestas-riquadro-collegamento input{width:100%}'
		);
	}
);

/*
 * Campi «Autore» e «Credits» nella scheda di un'immagine della libreria media, come i campi omonimi dei
 * media di Drupal: la testata li mostra dietro il pulsante «Credits foto» (oc:8758). Su un'immagine che
 * una pagina o una news sincronizzata usa ancora e con la sincronizzazione accesa, un avviso dice che
 * testo alternativo, autore e credits si riallineano a Drupal a ogni giro (wpf_media_allinea, solo per i
 * file delle pagine del perimetro e delle news).
 */
const FORESTAS_CAMPI_CREDITS = [
	FORESTAS_META_AUTORE  => 'Autore',
	FORESTAS_META_CREDITS => 'Credits',
];

/** Avviso sotto i Credits di una foto che la sincronizzazione riallinea a Drupal; vuoto per le altre. */
function forestas_photo_credits_help( int $id ): string {
	return forestas_sincronizzazione_accesa() && in_array( $id, forestas_immagini_sincronizzate(), true )
		? 'Immagine del vecchio sito: testo alternativo, autore e credits vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.'
		: '';
}

/** Salva Autore e Credits di una foto, con le barre di WordPress. Un campo che non c'è resta com'è, uno vuoto si toglie. */
function forestas_photo_save_credits( int $id, array $values ): void {
	foreach ( array_keys( FORESTAS_CAMPI_CREDITS ) as $key ) {
		if ( ! array_key_exists( $key, $values ) ) {
			continue;
		}
		$value = sanitize_text_field( $values[ $key ] );
		$value !== '' ? update_post_meta( $id, $key, $value ) : delete_post_meta( $id, $key );
	}
}

// Solo nella pagina della foto: nella finestra dei media i due campi li aggiunge inc/photo-details-admin.php (oc:9215)
add_filter(
	'attachment_fields_to_edit',
	function ( array $campi, WP_Post $allegato ): array {
		if ( ! wp_attachment_is_image( $allegato->ID ) ) {
			return $campi;
		}
		foreach ( FORESTAS_CAMPI_CREDITS as $chiave => $etichetta ) {
			$campi[ $chiave ] = [
				'label'         => $etichetta,
				'input'         => 'text',
				'value'         => (string) get_post_meta( $allegato->ID, $chiave, true ),
				'show_in_modal' => false,
			];
		}
		$campi[ FORESTAS_META_CREDITS ]['helps'] = forestas_photo_credits_help( $allegato->ID );
		return $campi;
	},
	10,
	2
);

add_filter(
	'attachment_fields_to_save',
	function ( array $allegato, array $valori ): array {
		forestas_photo_save_credits( (int) $allegato['ID'], $valori );
		return $allegato;
	},
	10,
	2
);

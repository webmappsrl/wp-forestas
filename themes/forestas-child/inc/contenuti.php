<?php
/**
 * Eventi e «da sapere» (oc:8760): i due tipi di contenuto, come su Drupal i tipi «Evento» e «Da Sapere».
 * Li scrive bin/wordpress-config.sh pagine (docker/scripts/config/import-lib.php) e la redazione li crea
 * dal pannello; qui ci sono la registrazione e gli indirizzi, che sono quelli di Drupal: /evento/<slug>/ e
 * /da-sapere/<slug>/ (pathauto: «[node:content-type]/[node:title]» e «da-sapere/[node:title]»).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Tipi di contenuto con un nodo Drupal d'origine: news (post), eventi, «da sapere». Li usano il redirect dei
// vecchi indirizzi, il riquadro dell'editor e le card
const FORESTAS_TIPI_IMPORTATI = [ 'post', 'evento', 'da_sapere' ];

// Sezione di ogni tipo: dà il colore (--forestas-sezione in style.css) alla testata e al corpo del dettaglio
const FORESTAS_TYPE_SECTIONS = [ 'post' => 'news', 'evento' => 'eventi', 'da_sapere' => 'da-sapere' ];

// Indirizzo di «Tutti i Da sapere», uguale in italiano e in inglese (/en/…) come gli altri elenchi
const FORESTAS_DA_SAPERE_ARCHIVE_SLUG = 'tutti-i-da-sapere';

add_action(
	'init',
	function () {
		$comuni = [
			'public'       => true,
			'has_archive'  => false, // gli elenchi sono pagine di config/pagine.json (/eventi, /da-sapere), tranne «Tutti i Da sapere»
			'show_in_rest' => true,
			'supports'     => [ 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ],
		];
		register_post_type(
			'evento',
			$comuni + [
				'labels'    => [
					'name'          => forestas_testo( 'Eventi', 'Events' ),
					'singular_name' => forestas_testo( 'Evento', 'Event' ),
					'add_new_item'  => forestas_testo( 'Aggiungi evento', 'Add event' ),
					'edit_item'     => forestas_testo( 'Modifica evento', 'Edit event' ),
				],
				'menu_icon' => 'dashicons-calendar-alt',
				'rewrite'   => [ 'slug' => 'evento' ],
				'taxonomies' => [ 'post_tag' ],
			]
		);
		register_post_type(
			'da_sapere',
			[
				'labels'    => [
					'name'          => forestas_testo( 'Da sapere', 'Good to know' ),
					'singular_name' => forestas_testo( 'Da sapere', 'Good to know' ),
					'add_new_item'  => forestas_testo( 'Aggiungi «da sapere»', 'Add "good to know"' ),
					'edit_item'     => forestas_testo( 'Modifica «da sapere»', 'Edit "good to know"' ),
				],
				'menu_icon' => 'dashicons-info-outline',
				'rewrite'   => [ 'slug' => 'da-sapere' ],
				// «Tutti i Da sapere» (oc:9214): un archivio e non una pagina di config/pagine.json, che in produzione non viene
				// creata. La mostra archive-da_sapere.php
				'has_archive' => FORESTAS_DA_SAPERE_ARCHIVE_SLUG,
				'taxonomies' => [ 'post_tag', 'tipologia_da_sapere' ],
			] + $comuni
		);
		// La tassonomia è registrata in inc/news.php, prima che il tipo esistesse
		register_taxonomy_for_object_type( 'tipologia_da_sapere', 'da_sapere' );
	},
	11
);

/**
 * Toglie i titoli senza testo né immagini: con la barra colorata (oc:9214) si vedrebbero come righe vuote, e lo screen
 * reader li annuncia. Arrivano dall'editor, che ne lascia quando si cancella un titolo, e dai testi di Drupal nei dettagli di
 * percorsi, punti di interesse ed enti (forestas_dettaglio_ricco()).
 */
function forestas_drop_empty_headings( string $html ): string {
	return (string) ( preg_replace( '#<h([1-6])\b[^>]*>(?:\s|\x{00A0}|&nbsp;|&\#160;|<br\s*/?>|</?(?:strong|em|b|i|u|span)\b[^>]*>)*</h\1>#iu', '', $html ) ?? $html );
}

/**
 * Corpo della pagina di una news, un evento o un «da sapere», sotto la testata: $prima (tag delle news, Dove
 * e Quando degli eventi), testo, accordion (sopra o sotto il testo), allegati, collegamenti, galleria. Un «da sapere» non ha collegamenti. Se il contenuto
 * è protetto da password, al posto di tutto c'è il modulo di WordPress.
 */
function forestas_corpo_contenuto( int $id, string $prima = '', string $classe = '' ): string {
	// La sezione dà il colore alla barra dei titoli del testo e a categoria e tag (oc:9214)
	$classe = trim( 'forestas-sezione-' . ( FORESTAS_TYPE_SECTIONS[ get_post_type( $id ) ] ?? 'base' ) . ' ' . $classe );
	return '<div class="forestas-pagina-testo forestas-corpo-contenuto' . ( $classe !== '' ? ' ' . esc_attr( $classe ) : '' ) . '"' . forestas_attributo_lingua( $id ) . '>'
		. ( post_password_required( $id ) ? get_the_password_form( $id ) : $prima . forestas_accordion_html( $id, 'before' ) . forestas_drop_empty_headings( forestas_testo_importato( $id ) ) . forestas_accordion_html( $id, 'after' ) . forestas_allegati( $id ) . forestas_collegamenti( $id ) . forestas_galleria( $id ) ) . '</div>';
}

/**
 * Testo di un link tagliato a FORESTAS_COLLEGAMENTO_MAX caratteri con «…», come il formatter «link» di Drupal
 * (trim_length: 80): collegamenti di news ed eventi, pagina web degli enti.
 */
function forestas_trim_link_text( string $text ): string {
	return mb_strlen( $text ) > FORESTAS_COLLEGAMENTO_MAX ? mb_substr( $text, 0, FORESTAS_COLLEGAMENTO_MAX - 1 ) . '…' : $text;
}

/** Avviso per lo screen reader, nella lingua della pagina, dentro un link che si apre in una nuova finestra. */
function forestas_new_window_note(): string {
	return '<span class="screen-reader-text"> ' . esc_html( forestas_testo( '(si apre in una nuova finestra)', '(opens in a new window)' ) ) . '</span>';
}

/**
 * Link dei «Collegamenti» di news, eventi, enti, percorsi e POI: freccia davanti e, a differenza di Drupal, sempre in una
 * nuova finestra, anche verso una pagina del sito; lo screen reader lo annuncia nella lingua della pagina (oc:9163).
 *
 * @param string $attributes Attributi del testo già escapati, per esempio ` lang="it"`.
 */
function forestas_arrow_link( string $url, string $text, string $attributes = '' ): string {
	return '<a class="forestas-link-freccia" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><i class="fas fa-arrow-right" aria-hidden="true"></i>'
		. '<span' . $attributes . '>' . esc_html( $text ) . '</span>' . forestas_new_window_note() . '</a>';
}

/*
 * «Collegamenti» come nel tema Drupal (field--field-collegamenti): titolo sase-h5, «Links» tradotto da
 * Drupal in «Collegamenti» (locales_target), poi i link con la freccia davanti nel colore della sezione
 * (sase-link sase-link--icon-right: la classe dice «right», ma l'icona viene prima del testo). Il testo
 * oltre gli 80 caratteri si taglia con «…», come il formatter «link» di Drupal (trim_length: 80).
 */
function forestas_collegamenti( int $id ): string {
	$voci = '';
	foreach ( (array) get_post_meta( $id, FORESTAS_META_COLLEGAMENTI, true ) as $c ) {
		if ( empty( $c['url'] ) ) {
			continue;
		}
		// Senza testo si mostra l'indirizzo, come il formatter «link» di Drupal (e come dice il riquadro)
		$testo = trim( (string) ( $c['titolo'] ?? '' ) ) !== '' ? (string) $c['titolo'] : (string) $c['url'];
		$testo = forestas_trim_link_text( $testo );
		$voci .= '<li>' . forestas_arrow_link( (string) $c['url'], $testo ) . '</li>';
	}
	return $voci === '' ? '' : '<section class="forestas-collegamenti"><h2 class="forestas-collegamenti-titolo">' . esc_html( forestas_testo( 'Collegamenti', 'Links' ) ) . '</h2><ul>' . $voci . '</ul></section>';
}

/*
 * Card unica del Canvas (tavola 9, «Una card sola, con varianti»), con i dati delle anteprime di Drupal:
 * - «evidenza» (node--news--teaser-in-evidenza): foto a tutta card con la sfumatura, etichetta «In evidenza»;
 * - «compatta» (le altre accanto a quella in evidenza): foto a lato;
 * - «testo» (node--news--teaser-senza-immagine): filetto in alto;
 * - «immagine» (le pagine d'elenco): foto in alto.
 * - «evento» (oc:8760): foto in alto con la data del Canvas sopra (.uc-date, «30 GIU»), etichetta «Evento»,
 *   sotto il titolo la data per intero o l'intervallo.
 * L'etichetta «In evidenza» sulla foto è solo delle news: nel Canvas la prima card di Da sapere non ce l'ha.
 * L'etichetta è la tipologia nelle card in evidenza (Canvas) e i tag nelle altre, come le anteprime di
 * Drupal nelle schede e nelle pagine d'elenco; per un «da sapere» è sempre la sua tipologia
 * (node--da-sapere--teaser: field_tipo_da_sapere), e la card non ha data.
 * Tutta la card è cliccabile, con il link sul titolo.
 *
 * @param string|null $tag  Etichetta al posto di quella del tipo (HTML già escapato); null = quella del tipo. La usa la
 *                          home, che mescola tipi diversi (oc:9005).
 * @param string|null $meta Riga sotto il titolo al posto della data (HTML già escapato); null = la data del tipo.
 */
function forestas_card( int $id, string $variante, int $livello = 3, ?string $tag = null, ?string $meta = null ): string {
	// «lista» (node--da-sapere--anteprima-lista, la scheda FAQ): solo il titolo con «›», come nel wireframe
	if ( $variante === 'lista' ) {
		return sprintf(
			'<article class="forestas-card forestas-card--lista"><h%3$d class="forestas-card__titolo"%4$s><a href="%1$s">%2$s<span aria-hidden="true">›</span></a></h%3$d></article>',
			esc_url( get_permalink( $id ) ),
			esc_html( get_the_title( $id ) ),
			$livello,
			forestas_attributo_lingua( $id )
		);
	}
	$tipo     = get_post_type( $id );
	// Con la parte da tenere scelta dalla redazione (oc:9215); la classe è quella di get_the_post_thumbnail()
	$misura   = $variante === 'evidenza' ? 'large' : 'medium_large';
	$immagine = $variante === 'testo' ? '' : forestas_framed_image( (int) get_post_thumbnail_id( $id ), 'card', $misura, [ 'loading' => 'lazy', 'alt' => '', 'class' => "attachment-$misura size-$misura wp-post-image" ] );
	// L'etichetta è un testo dell'interfaccia («Evento») o i nomi di termini, già escapati: questi, in inglese,
	// possono essere italiani (ripiego di WPML) e hanno allora lang="it" (forestas_nomi_termini)
	if ( $tipo === 'evento' ) {
		$etichetta = esc_html( forestas_testo( 'Evento', 'Event' ) ); // come nel Canvas (uc--evento): il tipo, non i tag
	} elseif ( $tipo === 'da_sapere' ) {
		// Tutte le tipologie, separate da uno spazio come in field--node--field-tipo-da-sapere--teaser
		$etichetta = forestas_nomi_termini( forestas_da_sapere_tipologie( $id ), ' ' );
	} elseif ( ! in_array( $variante, [ 'evidenza', 'compatta' ], true ) ) {
		$etichetta = forestas_nomi_termini( get_the_tags( $id ) ?: [], ', ' );
	} else {
		$etichetta = forestas_nomi_termini( forestas_news_categories( $id ), ', ' );
	}
	$data   = match ( $tipo ) {
		'post'   => forestas_news_data( $id ),
		'evento' => forestas_evento_quando( $id ),
		default  => '',
	};
	$etichetta = $tag ?? $etichetta;
	$data      = $meta ?? $data;
	$classi = 'forestas-card forestas-card--' . ( [ 'evento' => 'evento', 'da_sapere' => 'da-sapere' ][ $tipo ] ?? 'news' ) . ' forestas-card--' . $variante . ( $immagine === '' && $tipo !== 'evento' ? ' forestas-card--senza-immagine' : '' );
	// Un evento senza immagine ha il riquadro vuoto con la data, come il thumb-placeholder di node--evento--teaser
	$media  = $immagine !== '' || $tipo === 'evento'
		? '<div class="forestas-card__media' . ( $immagine === '' ? ' forestas-card__media--segnaposto' : '' ) . '">' . $immagine . ( $variante === 'evidenza' && $tipo === 'post' ? '<span class="forestas-card__flag">' . esc_html( forestas_testo( 'In evidenza', 'Highlighted' ) ) . '</span>' : '' ) . ( $tipo === 'evento' ? forestas_evento_data( $id ) : '' ) . '</div>'
		: '';
	return sprintf(
		'<article class="%1$s">%2$s<div class="forestas-card__testo">%3$s<h%7$d class="forestas-card__titolo"%8$s><a href="%4$s">%5$s</a></h%7$d>%6$s</div></article>',
		esc_attr( $classi ),
		$media,
		$etichetta !== '' ? '<span class="forestas-card__tag">' . $etichetta . '</span>' : '',
		esc_url( get_permalink( $id ) ),
		esc_html( get_the_title( $id ) ),
		$data !== '' ? '<p class="forestas-card__data">' . $data . '</p>' : '',
		$livello,
		forestas_attributo_lingua( $id )
	);
}

/**
 * Mese minuscolo nelle date italiane di tutto il sito (oc:9005): WordPress in italiano scrive
 * «23 Settembre 2026», la tavola del wireframe e l'italiano «23 settembre 2026». Tutte le date passano da wp_date()
 * (anche date_i18n() e get_the_date()); le altre lingue restano come sono. Nel pannello vale la lingua di chi lo usa
 * (determine_locale()), non quella del sito: in inglese «December» resta con la maiuscola (oc:9264).
 */
function forestas_lowercase_months( $date ) {
	global $wp_locale;
	if ( ! is_string( $date ) || ! $wp_locale || ! str_starts_with( determine_locale(), 'it' ) ) {
		return $date;
	}
	$months = array_values( array_unique( array_filter( array_merge( array_values( (array) $wp_locale->month ), array_values( (array) ( $wp_locale->month_genitive ?? [] ) ) ) ) ) );
	return str_replace( $months, array_map( 'mb_strtolower', $months ), $date );
}
add_filter( 'wp_date', 'forestas_lowercase_months' );
add_filter( 'date_i18n', 'forestas_lowercase_months' );

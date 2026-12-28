<?php
/**
 * Accordion dei contenuti (oc:9197): gruppi di voci con titolo e testo, che la redazione scrive nel riquadro «Accordion»
 * (inc/accordion-admin.php) di news, eventi, «Da sapere» e pagine di testo. Qui ci sono i dati, la stampa, la traduzione
 * e la ricerca. Il comportamento a fisarmonica è quello comune del sito (assets/js/accordion.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// I testi stanno separati dalla disposizione: WPML lega ogni testo tradotto al suo percorso di chiavi, e con le voci dentro i
// gruppi spostarne una farebbe perdere la traduzione. I codici nascono con la voce o il gruppo e non cambiano più; quello
// della voce è anche il suo indirizzo (#voce-…). Niente trattini né chiavi numeriche, per WPML
const FORESTAS_ACCORDION_ITEMS  = 'wpf_accordion_items';  // [ 'v1a2b3c4d' => [ 'title' => …, 'text' => … ] ]
const FORESTAS_ACCORDION_TITLES = 'wpf_accordion_titles'; // [ 'g1a2b3c4d' => titolo del gruppo ], solo quelli scritti
// [ 'g1a2b3c4d' => [ 'position' => 'before' (sopra la descrizione) o '', 'items' => [ codici delle voci ] ] ], solo nell'originale
const FORESTAS_ACCORDION_LAYOUT = 'wpf_accordion_layout';

/** Gruppo delle voci che nessuna disposizione elenca, quando non ce n'è un altro: una voce non si perde mai. */
const FORESTAS_ACCORDION_DEFAULT_GROUP = 'g00000000';

/** Tipi di contenuto con gli accordion; delle pagine, solo quelle di forestas_accordion_supports(). */
const FORESTAS_ACCORDION_TYPES = [ 'post', 'evento', 'da_sapere', 'page' ];

const FORESTAS_ACCORDION_ID_PATTERN       = '/^v[0-9a-f]{8}$/D';
const FORESTAS_ACCORDION_GROUP_ID_PATTERN = '/^g[0-9a-f]{8}$/D';

add_action(
	'init',
	function () {
		foreach ( FORESTAS_ACCORDION_TYPES as $type ) {
			$common = [ 'single' => true, 'revisions_enabled' => true ];
			register_post_meta( $type, FORESTAS_ACCORDION_ITEMS, $common + [ 'type' => 'array', 'sanitize_callback' => 'forestas_accordion_sanitize_items' ] );
			register_post_meta( $type, FORESTAS_ACCORDION_TITLES, $common + [ 'type' => 'array', 'sanitize_callback' => 'forestas_accordion_sanitize_titles' ] );
			register_post_meta( $type, FORESTAS_ACCORDION_LAYOUT, $common + [ 'type' => 'array', 'sanitize_callback' => 'forestas_accordion_sanitize_layout' ] );
		}
	},
	12 // dopo la registrazione dei tipi (inc/contenuti.php)
);

/** @param mixed $title */
function forestas_accordion_sanitize_title( $title ): string {
	return is_scalar( $title ) ? sanitize_text_field( (string) $title ) : '';
}

/**
 * Titoli dei gruppi, senza quelli vuoti.
 *
 * @param mixed $titles
 * @return array<string, string>
 */
function forestas_accordion_sanitize_titles( $titles ): array {
	$titles = array_filter( is_array( $titles ) ? $titles : [], fn( $id ): bool => 1 === preg_match( FORESTAS_ACCORDION_GROUP_ID_PATTERN, (string) $id ), ARRAY_FILTER_USE_KEY );
	return array_filter( array_map( 'forestas_accordion_sanitize_title', $titles ), fn( string $title ): bool => '' !== $title );
}

/**
 * Disposizione con i soli codici validi, ogni voce una volta sola.
 *
 * @param mixed $layout
 * @return array<string, array{position: string, items: list<string>}>
 */
function forestas_accordion_sanitize_layout( $layout ): array {
	$clean = [];
	$used  = [];
	foreach ( is_array( $layout ) ? $layout : [] as $id => $group ) {
		if ( ! preg_match( FORESTAS_ACCORDION_GROUP_ID_PATTERN, (string) $id ) || ! is_array( $group ) ) {
			continue;
		}
		$items        = array_filter( (array) ( $group['items'] ?? [] ), fn( $item ): bool => is_string( $item ) && 1 === preg_match( FORESTAS_ACCORDION_ID_PATTERN, $item ) );
		$items        = array_values( array_diff( array_unique( $items ), $used ) );
		$used         = array_merge( $used, $items );
		$clean[ $id ] = [ 'position' => 'before' === ( $group['position'] ?? '' ) ? 'before' : '', 'items' => $items ];
	}
	return $clean;
}

/**
 * Testo di una voce con la sola formattazione dell'editor ridotto: paragrafi, grassetto, corsivo, elenchi e link. Di ciò
 * che si incolla da Word o dal vecchio sito resta il testo; script, stili e commenti spariscono con il loro contenuto.
 */
function forestas_accordion_sanitize_text( string $text ): string {
	$text = (string) preg_replace( [ '#<(script|style)\b[^>]*>.*?</\1\s*>#is', '/<!--.*?-->/s' ], '', $text );
	// I blocchi tolti separano ancora le parole: un paragrafo nuovo, o uno spazio fra le celle di una tabella
	$text = (string) preg_replace( [ '#</(h[1-6]|div|section|article|blockquote|table|tr|pre|figure)\s*>#i', '#</t[dh]\s*>#i' ], [ "\n\n", ' ' ], $text );
	// Un solo tipo di a capo: il browser manda \r\n, e la differenza segnerebbe la traduzione da aggiornare
	$text = (string) preg_replace( [ '/\r\n?/', '/\n{3,}/' ], [ "\n", "\n\n" ], $text );
	$link = [ 'href' => true, 'target' => true, 'rel' => true ];
	return trim( wp_kses( $text, array_fill_keys( [ 'p', 'br', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li' ], [] ) + [ 'a' => $link ] ) );
}

/** Vero se nel testo c'è qualcosa da leggere: tag e spazi non contano. */
function forestas_accordion_has_text( string $text ): bool {
	return '' !== (string) preg_replace( '/[\s\x{00A0}]+/u', '', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Voci ripulite, nel loro ordine: senza quelle vuote, con le incomplete (la redazione le finisce dopo). Un codice non
 * valido è sostituito.
 *
 * @param mixed $items
 * @return array<string, array{title: string, text: string}>
 */
function forestas_accordion_sanitize_items( $items ): array {
	$clean = [];
	foreach ( is_array( $items ) ? $items : [] as $id => $item ) {
		$title = forestas_accordion_sanitize_title( $item['title'] ?? '' );
		$text  = is_scalar( $item['text'] ?? '' ) ? forestas_accordion_sanitize_text( (string) ( $item['text'] ?? '' ) ) : '';
		$text  = forestas_accordion_has_text( $text ) ? $text : '';
		if ( '' === $title && '' === $text ) {
			continue;
		}
		$id           = preg_match( FORESTAS_ACCORDION_ID_PATTERN, (string) $id ) ? (string) $id : 'v' . bin2hex( random_bytes( 4 ) );
		$clean[ $id ] = [ 'title' => $title, 'text' => $text ];
	}
	return $clean;
}

/**
 * Meta in anteprima. _wp_preview_meta_filter() di WordPress restituisce il valore della copia automatica così com'è, ma
 * get_metadata_raw() di un elenco prende il primo elemento: senza questo involucro l'anteprima esce senza accordion.
 *
 * @param mixed $value
 * @param mixed $post_id
 * @param mixed $key
 * @param mixed $single
 * @return mixed
 */
function forestas_accordion_wrap_preview( $value, $post_id, $key, $single ) {
	return $single && is_array( $value ) && ! array_key_exists( 0, $value ) && in_array( $key, [ FORESTAS_ACCORDION_ITEMS, FORESTAS_ACCORDION_TITLES, FORESTAS_ACCORDION_LAYOUT ], true ) ? [ $value ] : $value;
}
add_filter( 'get_post_metadata', 'forestas_accordion_wrap_preview', 11, 4 );

/**
 * Id del contenuto da cui è tradotto $post_id, o $post_id se non è una traduzione. Dalla tabella di WPML e non dal filtro
 * `wpml_original_element_id`, che a un visitatore non dà un originale in bozza: la traduzione passerebbe per originale.
 */
function forestas_accordion_original_id( int $post_id ): int {
	$details = apply_filters( 'wpml_element_language_details', null, [ 'element_id' => $post_id, 'element_type' => get_post_type( $post_id ) ] );
	if ( ! is_object( $details ) || empty( $details->source_language_code ) || ! class_exists( 'SitePress' ) ) {
		return $post_id;
	}
	$original = (int) SitePress::get_original_element_id_by_trid( (int) $details->trid );
	return $original && get_post( $original ) ? $original : $post_id;
}

function forestas_accordion_is_translation( int $post_id ): bool {
	return forestas_accordion_original_id( $post_id ) !== $post_id;
}

/**
 * Gruppi con le loro voci, anche vuoti o incompleti, da come sono salvati o inviati: li usano riquadro, salvataggio,
 * revisioni e sito. Una voce che nessun gruppo elenca va nell'ultimo.
 *
 * @param mixed $items
 * @param mixed $titles
 * @param mixed $layout
 * @return array<string, array{title: string, position: string, items: array<string, array{title: string, text: string}>}>
 */
function forestas_accordion_build( $items, $titles, $layout ): array {
	$items  = forestas_accordion_sanitize_items( $items );
	$titles = forestas_accordion_sanitize_titles( $titles );
	$groups = [];
	foreach ( forestas_accordion_sanitize_layout( $layout ) as $id => $group ) {
		$own           = array_intersect( $group['items'], array_keys( $items ) );
		$groups[ $id ] = [
			'title'    => $titles[ $id ] ?? '',
			'position' => $group['position'],
			'items'    => array_replace( array_fill_keys( $own, [] ), array_intersect_key( $items, array_flip( $own ) ) ),
		];
		$items         = array_diff_key( $items, array_flip( $own ) );
	}
	if ( $items ) {
		$last             = array_key_last( $groups ) ?? FORESTAS_ACCORDION_DEFAULT_GROUP;
		$groups[ $last ] ??= [ 'title' => $titles[ $last ] ?? '', 'position' => '', 'items' => [] ];
		$groups[ $last ]['items'] += $items;
	}
	return $groups;
}

/** Gruppi di un contenuto come sono salvati, con forestas_accordion_build(). */
function forestas_accordion_saved_groups( int $post_id ): array {
	return forestas_accordion_build( ...array_map( fn( string $key ) => get_post_meta( $post_id, $key, true ), [ FORESTAS_ACCORDION_ITEMS, FORESTAS_ACCORDION_TITLES, FORESTAS_ACCORDION_LAYOUT ] ) );
}

/**
 * Gruppi che escono sul sito: solo quelli con voci complete, e solo quelle. In una traduzione gruppi, ordine, voci e
 * posizioni si leggono dall'originale e i testi dalla traduzione (R16): spostare o togliere in italiano vale subito anche
 * lì, una voce non ancora tradotta non esce e un gruppo con il titolo non tradotto esce senza titolo. I dati si
 * ripuliscono anche qui: l'anteprima legge la copia automatica, che WordPress scrive senza passare da sanitize_callback.
 *
 * @return array<string, array{title: string, position: string, items: array<string, array{title: string, text: string}>}>
 */
function forestas_accordion_get( int $post_id ): array {
	$complete = fn( array $items ): array => array_filter( $items, fn( array $item ): bool => '' !== $item['title'] && '' !== $item['text'] );
	$original = forestas_accordion_original_id( $post_id );
	$groups   = forestas_accordion_saved_groups( $original );
	if ( $original !== $post_id ) {
		$texts  = $complete( forestas_accordion_sanitize_items( get_post_meta( $post_id, FORESTAS_ACCORDION_ITEMS, true ) ) );
		$titles = forestas_accordion_sanitize_titles( get_post_meta( $post_id, FORESTAS_ACCORDION_TITLES, true ) );
	}
	foreach ( $groups as $id => $group ) {
		$items = $complete( $group['items'] );
		if ( $original !== $post_id ) {
			$items = array_intersect_key( $items, $texts );
			$items = array_replace( $items, array_intersect_key( $texts, $items ) );
			// Tolto nell'originale, il titolo sparisce anche nella traduzione
			$groups[ $id ]['title'] = '' === $group['title'] ? '' : ( $titles[ $id ] ?? '' );
		}
		$groups[ $id ]['items'] = $items;
	}
	return array_filter( $groups, fn( array $group ): bool => (bool) $group['items'] );
}

/**
 * Vero se il contenuto può avere gli accordion: news, eventi, «Da sapere» e le pagine che si mostrano con il template
 * «Pagina di testo», scelto o dato da inc/page-template.php. Le altre pagine sono composte in automatico.
 */
function forestas_accordion_supports( WP_Post $post ): bool {
	if ( 'page' !== $post->post_type ) {
		return in_array( $post->post_type, FORESTAS_ACCORDION_TYPES, true );
	}
	$template = (string) get_post_meta( $post->ID, 'us_content_id', true );
	return ( '' === $template || ( '0' !== $template && (int) $template === forestas_text_template_id() ) ) && ! forestas_is_home_page( $post->ID );
}

/**
 * Gruppi di un contenuto che vanno nella posizione indicata: «before» o «after» la descrizione.
 * L'ancora è un elemento vuoto un po' sopra la voce (accordion.css): lo script di Impreza porta l'ancora al bordo della
 * finestra senza guardare scroll-margin, e il titolo finirebbe sotto l'header.
 * Il titolo del gruppo è un h2 e le voci h3; senza titolo del gruppo le voci sono h2, così la gerarchia non salta.
 */
function forestas_accordion_html( int $post_id, string $position ): string {
	$post = get_post( $post_id );
	if ( ! $post || ! forestas_accordion_supports( $post ) ) {
		return '';
	}
	$html = '';
	foreach ( forestas_accordion_get( $post_id ) as $group ) {
		if ( ( 'before' === $position ) !== ( 'before' === $group['position'] ) ) {
			continue;
		}
		$tag   = '' === $group['title'] ? 'h2' : 'h3';
		$html .= '<div class="forestas-accordion">' . ( '' === $group['title'] ? '' : '<h2 class="forestas-accordion__heading">' . esc_html( $group['title'] ) . '</h2>' );
		foreach ( $group['items'] as $id => $item ) {
			$html .= sprintf(
				'<div class="forestas-accordion__item" data-forestas-accordion="closed"><span class="forestas-accordion__anchor" id="voce-%1$s"></span><%2$s class="forestas-accordion__title" data-accordion-title data-accordion-button="forestas-accordion__btn">%3$s</%2$s><div class="forestas-accordion__panel" id="voce-%1$s-testo" data-accordion-panel>%4$s</div></div>',
				$id,
				$tag,
				esc_html( $item['title'] ),
				forestas_scroll_tables( wpautop( $item['text'] ) )
			);
		}
		$html .= '</div>';
	}
	if ( '' === $html ) {
		return '';
	}
	forestas_enqueue_accordion();
	// Il template passa ancora per gli shortcode, che nelle voci non si eseguono (R21). «[» in esadecimale: do_shortcode()
	// riporta a «[» la forma decimale &#91;
	return str_replace( '[', '&#x5B;', $html );
}

/**
 * CSS e JS della fisarmonica comune, nelle pagine che ne hanno una. Anche a pagina iniziata: il CSS esce allora in fondo,
 * prima che i pannelli servano allo script.
 */
function forestas_enqueue_accordion(): void {
	$base = get_stylesheet_directory_uri() . '/assets/';
	wp_enqueue_style( 'forestas-accordion', $base . 'css/accordion.css', [], forestas_versione() );
	wp_enqueue_script( 'forestas-accordion', $base . 'js/accordion.js', [], forestas_versione(), [ 'in_footer' => true, 'strategy' => 'defer' ] );
}

// Prima di wp_head, perché lo script contro il salto esca nella testata
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular( FORESTAS_ACCORDION_TYPES ) && forestas_accordion_get( (int) get_queried_object_id() ) ) {
			forestas_enqueue_accordion();
		}
	}
);

/**
 * Segna <html> con `forestas-js` prima del primo disegno, così le voci chiuse nascono chiuse (accordion.css). Se
 * accordion.js non è partito quando la pagina ha finito di caricarsi, la classe si toglie e il testo torna visibile.
 */
function forestas_accordion_head_script(): void {
	if ( wp_style_is( 'forestas-accordion', 'enqueued' ) ) {
		echo "<script>document.documentElement.classList.add('forestas-js');addEventListener('load',function(){window.forestasAccordionReady||document.documentElement.classList.remove('forestas-js')});</script>\n";
	}
}
add_action( 'wp_head', 'forestas_accordion_head_script', 9 );

/**
 * Impronta con cui WPML decide se una traduzione è da aggiornare. L'ordine non conta: si legge sempre dall'originale
 * (R16), come la disposizione, che WPML non traduce. I campi vuoti si tolgono: con le loro virgole cambierebbero
 * l'impronta di ogni contenuto già tradotto, che al primo salvataggio risulterebbe da aggiornare senza esserlo.
 *
 * @param array<string, scalar> $values
 * @param mixed                 $post_id
 * @return array<string, scalar>
 */
function forestas_accordion_post_signature( $values, $post_id ) {
	$fields = [
		FORESTAS_ACCORDION_ITEMS  => forestas_accordion_sanitize_items( get_post_meta( (int) $post_id, FORESTAS_ACCORDION_ITEMS, true ) ),
		FORESTAS_ACCORDION_TITLES => forestas_accordion_sanitize_titles( get_post_meta( (int) $post_id, FORESTAS_ACCORDION_TITLES, true ) ),
	];
	foreach ( $fields as $key => $value ) {
		if ( ! $value ) {
			unset( $values[ $key ] );
		} elseif ( isset( $values[ $key ] ) ) {
			ksort( $value );
			$values[ $key ] = (string) wp_json_encode( $value );
		}
	}
	return $values;
}
add_filter( 'wpml_custom_field_values_for_post_signature', 'forestas_accordion_post_signature', 10, 2 );

/**
 * Dopo che WPML ha salvato una traduzione tiene solo voci e titoli dei gruppi che erano nel lavoro. Quelli aggiunti
 * all'italiano mentre si traduceva WPML li riempie con il testo italiano (preserve_numerics()), che uscirebbe nella pagina
 * inglese: escono invece quando sono tradotti (R16).
 *
 * @param mixed $post_id
 * @param mixed $fields
 * @param mixed $job
 */
function forestas_accordion_after_translation( $post_id, $fields, $job ): void {
	if ( ! $post_id || ! is_object( $job ) || ! is_iterable( $job->elements ?? null ) ) {
		return;
	}
	$in_job = [ FORESTAS_ACCORDION_ITEMS => [], FORESTAS_ACCORDION_TITLES => [] ];
	foreach ( $job->elements as $element ) {
		if ( preg_match( '/^field-(' . FORESTAS_ACCORDION_ITEMS . '|' . FORESTAS_ACCORDION_TITLES . ')-\d+-([vg][0-9a-f]{8})(?:-|$)/', (string) $element->field_type, $match ) ) {
			$in_job[ $match[1] ][ $match[2] ] = true;
		}
	}
	foreach ( $in_job as $key => $ids ) {
		$value = get_post_meta( (int) $post_id, $key, true );
		$kept  = is_array( $value ) ? array_intersect_key( $value, $ids ) : $value;
		if ( $kept !== $value ) {
			$kept ? update_post_meta( (int) $post_id, $key, wp_slash( $kept ) ) : delete_post_meta( (int) $post_id, $key );
		}
	}
}
add_action( 'wpml_pro_translation_completed', 'forestas_accordion_after_translation', 10, 3 );

/**
 * Testo degli accordion come si legge sul sito, senza markup né nomi dei campi, per la ricerca (R12). È un meta derivato:
 * cercare dentro `wpf_accordion_items` troverebbe anche «title», «strong» e le voci incomplete.
 */
const FORESTAS_ACCORDION_SEARCH = '_wpf_accordion_search';

/** Riscrive il testo di ricerca di un contenuto e delle sue traduzioni, che ne seguono ordine e voci. */
function forestas_accordion_refresh_search( int $post_id ): void {
	$type         = 'post_' . get_post_type( $post_id );
	$trid         = apply_filters( 'wpml_element_trid', null, $post_id, $type );
	$translations = $trid ? (array) apply_filters( 'wpml_get_element_translations', [], $trid, $type ) : [];
	foreach ( array_unique( [ $post_id, ...array_map( 'intval', array_column( $translations, 'element_id' ) ) ] ) as $id ) {
		$groups = $id && get_post( $id ) ? forestas_accordion_get( $id ) : [];
		if ( ! $groups ) {
			delete_post_meta( $id, FORESTAS_ACCORDION_SEARCH );
			continue;
		}
		$parts = [];
		foreach ( $groups as $group ) {
			$parts[] = $group['title'];
			foreach ( $group['items'] as $item ) {
				// Uno spazio alla fine di ogni blocco: due voci di un elenco non diventano una parola sola
				array_push( $parts, $item['title'], (string) preg_replace( '#</(p|li|ul|ol)>|<br\s*/?>#i', ' $0', $item['text'] ) );
			}
		}
		$text = html_entity_decode( wp_strip_all_tags( implode( "\n", $parts ) ), ENT_QUOTES, 'UTF-8' );
		update_post_meta( $id, FORESTAS_ACCORDION_SEARCH, wp_slash( $text ) );
	}
}

/**
 * @param mixed $meta_id
 * @param mixed $post_id
 * @param mixed $key
 */
function forestas_accordion_meta_changed( $meta_id, $post_id, $key ): void {
	// Non le revisioni, che hanno gli stessi meta
	if ( in_array( $key, [ FORESTAS_ACCORDION_ITEMS, FORESTAS_ACCORDION_TITLES, FORESTAS_ACCORDION_LAYOUT ], true ) && in_array( get_post_type( (int) $post_id ), FORESTAS_ACCORDION_TYPES, true ) ) {
		forestas_accordion_refresh_search( (int) $post_id );
	}
}
foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $forestas_hook ) {
	add_action( $forestas_hook, 'forestas_accordion_meta_changed', 10, 3 );
}
unset( $forestas_hook );

/**
 * Condizione della ricerca del sito (filtro `posts_search`, solo in forestas_search_query()): quella di
 * WP_Query::parse_search(), dove ogni parola si cerca anche nel testo degli accordion. Così le parole possono essere
 * divise fra la descrizione e le voci. In un contenuto con la password le voci non contano: né per trovarlo né per
 * escluderlo, altrimenti la ricerca rivelerebbe cosa contengono (R13).
 */
function forestas_accordion_posts_search( string $search, WP_Query $query ): string {
	global $wpdb;
	$terms = (array) $query->get( 'search_terms' );
	if ( '' === $search || ! $terms ) {
		return $search;
	}
	/** This filter is documented in wp-includes/class-wp-query.php */
	$prefix  = (string) apply_filters( 'wp_query_search_exclusion_prefix', '-' );
	$clauses = [];
	foreach ( $terms as $term ) {
		$excluded = '' !== $prefix && str_starts_with( $term, $prefix );
		$like     = '%' . $wpdb->esc_like( $excluded ? substr( $term, strlen( $prefix ) ) : $term ) . '%';
		$match    = $wpdb->prepare(
			"( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR ( {$wpdb->posts}.post_password = '' AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} accordion WHERE accordion.post_id = {$wpdb->posts}.ID AND accordion.meta_key = %s AND accordion.meta_value LIKE %s ) ) )",
			$like,
			$like,
			$like,
			FORESTAS_ACCORDION_SEARCH,
			$like
		);
		$clauses[] = $excluded ? "NOT {$match}" : $match;
	}
	return ' AND (' . implode( ' AND ', $clauses ) . ') ' . ( is_user_logged_in() ? '' : " AND ( {$wpdb->posts}.post_password = '' ) " );
}

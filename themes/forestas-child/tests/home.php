<?php
/**
 * Test (oc:9005): home del sito. Testi del riquadro «Contenuti della home» (un campo vuoto dà il testo della tavola
 * nella lingua, uno scritto vince), riquadro solo sulla front page e sulla sua traduzione, shortcode [forestas_home]
 * che non va in errore con il plugin vecchio.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/home.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette meta e lingua com'erano.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

foreach ( [ 'forestas_home_defaults', 'forestas_home_text', 'forestas_home_option', 'forestas_home_is_home_page', 'forestas_home_render', 'forestas_home_slider_html', 'forestas_home_slides', 'forestas_home_notices_html', 'forestas_home_search_html', 'forestas_network_group', 'forestas_home_activity_cards', 'forestas_home_map_banner_html', 'forestas_home_latest_ids' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$front = (int) get_option( 'page_on_front' );
$meta  = FORESTAS_HOME_META_PREFIX . 'search_label';
$saved = get_post_meta( $front, $meta, true );
$restore = function () use ( $front, $meta, $saved ) {
	do_action( 'wpml_switch_language', 'it' );
	'' === $saved ? delete_post_meta( $front, $meta ) : update_post_meta( $front, $meta, $saved );
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Testi predefiniti: quelli della tavola, in tutte e due le lingue, per ogni chiave
foreach ( forestas_home_defaults() as $key => $texts ) {
	$check( '' !== ( $texts['it'] ?? '' ) && '' !== ( $texts['en'] ?? '' ), "testo predefinito {$key} in italiano e in inglese" );
}
do_action( 'wpml_switch_language', 'it' );
delete_post_meta( $front, $meta );
$check( 'Cerca un percorso' === forestas_home_text( 'search_label' ), 'campo vuoto: testo della tavola in italiano (' . forestas_home_text( 'search_label' ) . ')' );
update_post_meta( $front, $meta, 'Trova il tuo sentiero' );
$check( 'Trova il tuo sentiero' === forestas_home_text( 'search_label' ), 'campo scritto dalla redazione' );
update_post_meta( $front, $meta, '   ' );
$check( 'Cerca un percorso' === forestas_home_text( 'search_label' ), 'campo di soli spazi: testo della tavola' );
do_action( 'wpml_switch_language', 'en-us' );
$en_front = (int) apply_filters( 'wpml_object_id', $front, 'page', false, 'en-us' );
if ( ! $en_front || $en_front === $front ) {
	$check( 'Search for a route' === forestas_home_text( 'search_label' ), 'senza Home inglese: testo inglese della tavola' );
}
do_action( 'wpml_switch_language', 'it' );

// Riquadro solo sulla front page e sulla sua traduzione
$check( forestas_home_is_home_page( $front ), 'la front page ha il riquadro' );
$other = (int) ( get_posts( [ 'post_type' => 'page', 'numberposts' => 1, 'exclude' => [ $front ], 'fields' => 'ids', 'suppress_filters' => false ] )[0] ?? 0 );
$check( $other > 0 && ! forestas_home_is_home_page( $other ), 'un\'altra pagina non ha il riquadro' );

// Opzioni senza testo predefinito
$check( '' === forestas_home_option( 'area_overlay' ) || is_string( forestas_home_option( 'area_overlay' ) ), 'overlay delle aree come stringa' );

// Versione del plugin: le sezioni della home vogliono la 0.8.0, il resto del child resta con la 0.6.0
$check( function_exists( 'forestas_home_plugin_ready' ) && forestas_home_plugin_ready( '0.8.0' ) && ! forestas_home_plugin_ready( '0.7.0' ) && forestas_plugin_ready( '0.7.0' ), 'home dalla 0.8.0, il resto del child dalla 0.6.0' );

// Lo shortcode non va in errore, e mette le sezioni nell'ordine della tavola
$html = do_shortcode( '[forestas_home]' );
$check( false !== strpos( $html, 'forestas-home' ), 'shortcode della home' );

// Slider ([R4]): 0 slide → niente; 1 → ferma, senza pausa né numeri; più slide → pausa e link di salto
if ( function_exists( 'forestas_home_slider_html' ) && function_exists( 'forestas_home_slides' ) ) {
	$slide = fn( string $heading, string $section = 'trails', ?string $link = 'https://site.test/x/' ): array => [
		'heading'   => $heading,
		'text'      => '<p>Testo</p>',
		'image'     => 'https://site.test/img.jpg',
		'link_url'  => $link,
		'link_text' => 'Scopri',
		'section'   => $section,
	];
	$check( '' === forestas_home_slider_html( [] ), 'nessuna slide: nessuno slider' );
	$single = forestas_home_slider_html( [ $slide( 'Una' ) ] );
	$check( false !== strpos( $single, 'is-single' ) && false === strpos( $single, 'sase-slick-pause' ), 'una slide: ferma, senza pausa' );
	$many = forestas_home_slider_html( [ $slide( 'Le <alte> vie' ), $slide( 'Itinerari', 'itineraries', null ) ] );
	$check( 2 === substr_count( $many, 'sase-hero--slide' ) && false !== strpos( $many, 'sase-slick-pause' ), 'due slide con il pulsante pausa' );
	$check( false !== strpos( $many, 'sase-skip-to-next-section-link' ) && false !== strpos( $many, 'Salta lo slider' ), 'link per saltare lo slider' );
	$check( false !== strpos( $many, 'is-section-pathway' ) && false !== strpos( $many, 'is-section-itineraries' ), 'colore della categoria dalla sezione' );
	$check( false !== strpos( $many, 'Le &lt;alte&gt; vie' ), 'titolo come testo' );
	$check( 1 === substr_count( $many, 'class="sase-btn ' ), 'pulsante solo dove c\'è il link' );
	$check( false !== strpos( $many, 'aria-live="off"' ), 'nessun annuncio a ogni cambio di slide' );

	// Slide della redazione: nascosta se non spuntata, ordine per «Ordine»
	$hidden  = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'publish', 'post_title' => 'Prova nascosta 9005', 'menu_order' => -100 ] );
	$visible = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'publish', 'post_title' => 'Prova visibile 9005', 'menu_order' => -99 ] );
	foreach ( [ $hidden => '0', $visible => '1' ] as $id => $flag ) {
		update_post_meta( $id, FORESTAS_META_SLIDE_HEADING, 'Prova 9005 ' . $flag );
		update_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, $flag );
		do_action( 'wpml_set_element_language_details', [ 'element_id' => $id, 'element_type' => 'post_slide', 'trid' => false, 'language_code' => 'it' ] );
	}
	$slides = forestas_home_slides( 'it' );
	wp_delete_post( $hidden, true );
	wp_delete_post( $visible, true );
	$headings = array_column( $slides, 'heading' );
	$check( 'Prova 9005 1' === ( $headings[0] ?? null ) && ! in_array( 'Prova 9005 0', $headings, true ), 'slide non spuntata esclusa, ordine per «Ordine»: ' . wp_json_encode( $headings ) );
}

// Avvisi ([R5]) e ricerca ([R6])
if ( function_exists( 'forestas_home_notices_html' ) && function_exists( 'forestas_home_search_html' ) ) {
	$saved_notices = get_transient( FORESTAS_NOTICES_TRANSIENT );
	set_transient( FORESTAS_NOTICES_TRANSIENT, [ 'ok' => true, 'items' => [] ], 60 );
	$check( '' === forestas_home_notices_html(), 'nessun avviso: nessuna fascia' );
	set_transient(
		FORESTAS_NOTICES_TRANSIENT,
		[
			'ok'    => true,
			'items' => [
				[ 'track_id' => 1, 'ref' => 'G-502', 'name' => [ 'it' => 'Mejlogu' ], 'message' => [ 'it' => 'Interrotto' ], 'published_at' => '2026-04-30' ],
				[ 'track_id' => 2, 'ref' => 'T 521', 'name' => [ 'it' => 'Is <Muralleddas>' ], 'message' => [ 'it' => 'Non percorribile' ], 'published_at' => null ],
			],
		],
		60
	);
	$notices = forestas_home_notices_html();
	false === $saved_notices ? delete_transient( FORESTAS_NOTICES_TRANSIENT ) : set_transient( FORESTAS_NOTICES_TRANSIENT, $saved_notices, 60 );
	$check( 2 === substr_count( $notices, 'forestas-home-notices__item' ) && false !== strpos( $notices, '1 di 2' ), 'due avvisi con il contatore: ' . substr( $notices, 0, 200 ) );
	$check( false !== strpos( $notices, 'forestas-home-notices__pause' ) && false !== strpos( $notices, '/avvisi/' ), 'pausa e link a tutti gli avvisi' );
	$check( false !== strpos( $notices, 'Is &lt;Muralleddas&gt;' ), 'nome dell\'avviso come testo' );
	$search = forestas_home_search_html();
	$check( false !== strpos( $search, 'role="search"' ) && false !== strpos( $search, 'name="q"' ), 'modulo di ricerca con il parametro della ricerca unica' );
	$check( 1 === preg_match( '/<label for="([^"]+)"[^>]*>.*Cerca un percorso.*<input[^>]+id="\\1"/s', $search ), 'etichetta legata al campo' );
}

// Stato della rete ([R7]): un colore per percorso, nel primo che soddisfa (rosso, verde, giallo)
if ( function_exists( 'forestas_network_group' ) ) {
	$term  = fn( string $family, string $id ): array => [ $family => [ [ 'identifier' => $id ] ] ];
	$cases = [
		'red'    => array_merge( $term( 'walkability-status', 'walkability-status-not-walkable' ), $term( 'validation-status', 'validation-status-validated' ) ),
		'green'  => array_merge( $term( 'walkability-status', 'walkability-status-walkable' ), $term( 'validation-status', 'validation-status-validated' ) ),
		'yellow' => $term( 'validation-status', 'validation-status-pre-registration' ),
		''       => $term( 'validation-status', 'validation-status-unverified' ),
	];
	foreach ( $cases as $expected => $terms ) {
		$got = forestas_network_group( [ 'terms' => $terms ] );
		$check( ( '' === $expected ? null : $expected ) === $got, "semaforo {$expected}: " . wp_json_encode( $got ) );
	}
	$network = forestas_home_network_html();
	$counts  = wmwp_tracks_counts();
	$check( null === $counts || ( false !== strpos( $network, 'Non percorribili' ) && false !== strpos( $network, 'Percorribili o validati' ) && false !== strpos( $network, 'Dati del catasto al' ) ), 'stato della rete con le tre etichette e la data' );
	$check( null === $counts || isset( $counts['groups']['forestas_network'] ), 'conteggi con la regola del semaforo' );
}

// Catasto per attività e catalogo ([R10])
if ( function_exists( 'forestas_home_activity_cards' ) && null !== wmwp_tracks_counts() ) {
	$activities = forestas_home_activity_cards( 'it' );
	$ids        = array_column( $activities, 'id' );
	$check( count( $activities ) > 0 && ! array_intersect( [ 'trail', 'itinerary', 'walk' ], $ids ), 'attività senza i tipi di percorso: ' . wp_json_encode( $ids ) );
	$check( ! array_filter( $activities, fn( array $c ): bool => $c['count'] < 1 || false === strpos( $c['url'], 'activity=' ) || ! is_float( $c['km'] ) || $c['km'] < 0 ), 'ogni attività con percorsi, link filtrato e km dalla copia' );
	$check( ! defined( 'FORESTAS_HOME_FAKE_KM' ), 'nessun valore finto dei km nel codice' );
	$itineraries = forestas_home_itinerary_cards( 'it' );
	$last        = end( $itineraries );
	$check( count( $itineraries ) > 1 && false !== strpos( (string) ( $last['url'] ?? '' ), '/cammini/' ), 'catalogo con i cammini in fondo: ' . wp_json_encode( array_column( $itineraries, 'id' ) ) );
	$check( false !== strpos( (string) ( $itineraries[0]['url'] ?? '' ), 'itinerary-type=' ), 'tipo di itinerario con il link filtrato' );
}

// Catasto e catalogo come il wireframe ([R10]): testata con la foto e le frecce, card unica con il segnaposto al posto
// della foto della tipologia (lo shard non ce l'ha), etichetta, icona, numero con la parola nascosta e km
if ( function_exists( 'forestas_home_cards_band' ) ) {
	$card = [ 'id' => 'mtb', 'name' => 'Mountain Bike', 'name_lang' => null, 'icon' => '', 'count' => 165, 'km' => 818.94, 'url' => 'https://site.test/sentieri/?activity=mtb' ];
	$band = forestas_home_cards_band( 'trails', [ $card, array_merge( $card, [ 'count' => 1, 'name' => 'Uno', 'km' => 0.0 ] ) ] );
	$check( 1 === preg_match( '/class="forestas-home-cc__head" style="background-image:url\([^)]*home-trails-head\.jpg/', $band ), 'testata del catasto con la foto predefinita' );
	$check( false !== strpos( $band, 'class="forestas-home-cc__nav"' ), 'frecce nella testata' );
	$check( 2 === substr_count( $band, 'class="forestas-card forestas-card--sentiero forestas-card--taxonomy"' ), 'card unica dei sentieri' );
	$check( false !== strpos( $band, 'class="forestas-card__media forestas-card__media--segnaposto"' ), 'segnaposto al posto della foto della tipologia' );
	$check( false !== strpos( $band, '<span class="forestas-card__tag">Sentieri</span>' ), 'etichetta Sentieri' );
	$check( 1 === preg_match( '/<h3 class="forestas-card__titolo"><a href="https:\/\/site\.test\/sentieri\/\?activity=mtb">Mountain Bike<\/a>/', $band ), 'titolo con il link filtrato' );
	$check( false !== strpos( $band, '<b>165</b><span class="sase-accessible-hidden-text"> sentieri</span>' ) && false !== strpos( $band, '<b>1</b><span class="sase-accessible-hidden-text"> sentiero</span>' ), 'numero con la parola nascosta' );
	$check( false !== strpos( $band, '<b>' . number_format_i18n( 818.94, 1 ) . '</b> <small>km</small>' ), 'km della copia a destra, con un decimale' );
	$check( 1 === substr_count( $band, '<small>km</small>' ), 'senza km (somma 0) la card mostra solo il numero di percorsi' );
	$it = forestas_home_cards_band( 'itineraries', [ $card ] );
	$check( false !== strpos( $it, 'forestas-card--itinerario' ) && false !== strpos( $it, '<span class="forestas-card__tag">Itinerari</span>' ) && false !== strpos( $it, 'home-itineraries-head.jpg' ), 'card e testata del catalogo' );
	// Foto della testata scelta nel riquadro della Home italiana
	$attachment = get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( $attachment ) {
		$head_meta  = FORESTAS_HOME_META_PREFIX . 'trails_image';
		$saved_head = get_post_meta( $front, $head_meta, true );
		forestas_home_save_fields( $front, [ 'trails_image' => (string) $attachment[0] ] );
		$chosen = forestas_home_cards_band( 'trails', [ $card ] );
		$stored = get_post_meta( $front, $head_meta, true );
		'' === $saved_head ? delete_post_meta( $front, $head_meta ) : update_post_meta( $front, $head_meta, $saved_head );
		$check( (string) $attachment[0] === $stored && false !== strpos( $chosen, (string) wp_get_attachment_image_url( $attachment[0], 'full' ) ), 'foto della testata scelta nel riquadro' );
	}
	// Sfondi del wireframe: catasto celeste, catalogo bianco
	$home = forestas_home_render();
	$check( false === strpos( $home, 'forestas-home__section--trails' ) || ( false !== strpos( $home, 'forestas-home__section--trails forestas-home__section--bg-light' ) && false !== strpos( $home, 'forestas-home__section--itineraries forestas-home__section--bg-white' ) ), 'catasto su celeste e catalogo su bianco' );
}

// Aree e mappa interattiva ([R8], [R9])
if ( function_exists( 'forestas_home_map_banner_html' ) ) {
	$banner = forestas_home_map_banner_html();
	$check( false !== strpos( $banner, '/mappa-interattiva/' ) && false !== strpos( $banner, 'Apri la mappa interattiva' ) && false !== strpos( $banner, '<img' ), 'sezione della mappa con immagine e pulsante' );
	$config = apply_filters( 'wmwp_area_map_config', [] );
	$check( 5 === count( $config['bands'] ?? [] ) && 'am-c0' === ( $config['bands'][0]['class'] ?? '' ), 'cinque fasce della tavola' );
	$link = is_callable( $config['link'] ?? null ) ? ( $config['link'] )( 12, 'it' ) : '';
	$check( false !== strpos( (string) $link, 'layer=12' ), 'link dell\'area alla ricerca con il layer: ' . $link );
}

// Punti di interesse e ultimi contenuti ([R11], [R12])
if ( function_exists( 'forestas_home_latest_ids' ) ) {
	$selections = apply_filters( 'wmwp_poi_selections', [] );
	$check( 'forestas.promote' === ( $selections['forestas_home']['filter'] ?? '' ) && 'fallback' === ( $selections['forestas_home']['image'] ?? '' ), 'selezione dei POI come Drupal con il ripiego' );
	$latest = forestas_home_latest_ids();
	$types  = array_map( 'get_post_type', $latest );
	$check( 4 === count( $latest ) && in_array( 'evento', $types, true ) && in_array( 'post', $types, true ) && in_array( 'da_sapere', $types, true ), 'quattro contenuti con un evento, una news e un da sapere: ' . wp_json_encode( $types ) );
	$check( 'evento' !== ( $types[3] ?? '' ), 'la quarta card non è un evento' );
	$check( $latest === forestas_home_latest_ids(), 'ordine stabile fra due chiamate' );
}

// Correzioni della review finale
if ( function_exists( 'forestas_home_notices_html' ) ) {
	// Avvisi: nome solo italiano sulla home inglese con lang="it"; un nome non array non manda in errore la home
	$saved_notices = get_transient( FORESTAS_NOTICES_TRANSIENT );
	set_transient(
		FORESTAS_NOTICES_TRANSIENT,
		[
			'ok'    => true,
			'items' => [
				[ 'track_id' => 1, 'ref' => 'G-502', 'name' => [ 'it' => 'Solo italiano' ], 'message' => [ 'it' => 'x' ], 'published_at' => null ],
				[ 'track_id' => 2, 'ref' => 'T 1', 'name' => 'Nome come stringa', 'message' => null, 'published_at' => null ],
			],
		],
		60
	);
	do_action( 'wpml_switch_language', 'en-us' );
	$en_notices = forestas_home_notices_html();
	do_action( 'wpml_switch_language', 'it' );
	false === $saved_notices ? delete_transient( FORESTAS_NOTICES_TRANSIENT ) : set_transient( FORESTAS_NOTICES_TRANSIENT, $saved_notices, 60 );
	$check( 1 === preg_match( '/lang="it"[^>]*>[^<]*Solo italiano/', $en_notices ), 'avviso con il nome solo italiano: lang="it" sulla home inglese' );
	$check( false !== strpos( $en_notices, 'Nome come stringa' ), 'avviso con il nome come stringa: nessun errore' );
	$check( false === strpos( $en_notices, 'data-label-play' ) && false !== strpos( $en_notices, 'aria-pressed="false"' ), 'pausa degli avvisi con un\'etichetta sola e aria-pressed' );
}
if ( function_exists( 'forestas_home_search_html' ) ) {
	// [R6]: «area territoriale», «difficoltà» e «attività» portano alla ricerca unica
	$search = forestas_home_search_html();
	$url    = forestas_search_url();
	$check( '' !== $url && 3 === substr_count( $search, 'href="' . esc_url( $url ) ) && false === strpos( $search, 'href="#' ), 'i tre link portano alla ricerca unica' );
}
// Overlay e immagine della mappa: si scelgono una volta, nella Home italiana, e valgono anche per l'inglese
$overlay_meta = FORESTAS_HOME_META_PREFIX . 'area_overlay';
$saved_overlay = get_post_meta( $front, $overlay_meta, true );
update_post_meta( $front, $overlay_meta, 'http://shard.test/fc/2.geojson' );
do_action( 'wpml_switch_language', 'en-us' );
$en_overlay = forestas_home_option( 'area_overlay' );
do_action( 'wpml_switch_language', 'it' );
'' === $saved_overlay ? delete_post_meta( $front, $overlay_meta ) : update_post_meta( $front, $overlay_meta, $saved_overlay );
$check( 'http://shard.test/fc/2.geojson' === $en_overlay, 'overlay della Home italiana anche sulla home inglese: ' . $en_overlay );
// Il riquadro salva solo un overlay dell'app: un indirizzo qualsiasi inviato dal modulo non entra
$saved_meta = get_post_meta( $front );
forestas_home_save_fields( $front, [ 'area_overlay' => 'https://altro.test/aree.geojson' ] );
$rejected = get_post_meta( $front, $overlay_meta, true );
$known    = function_exists( 'wmwp_app_overlays' ) ? (string) ( wmwp_app_overlays( 'it' )[0]['url'] ?? '' ) : '';
if ( '' !== $known ) {
	forestas_home_save_fields( $front, [ 'area_overlay' => $known ] );
	$check( $known === get_post_meta( $front, $overlay_meta, true ), 'overlay dell\'app salvato' );
}
foreach ( array_keys( forestas_home_defaults() ) + [ 'x' => 'map_image', 'y' => 'area_overlay' ] as $key ) {
	$meta = FORESTAS_HOME_META_PREFIX . $key;
	isset( $saved_meta[ $meta ][0] ) ? update_post_meta( $front, $meta, maybe_unserialize( $saved_meta[ $meta ][0] ) ) : delete_post_meta( $front, $meta );
}
$check( '' === $rejected, 'overlay fuori dall\'app non salvato: ' . $rejected );
// Punti di interesse sulla home inglese: nessun link vuoto
if ( function_exists( 'forestas_home_poi_html' ) ) {
	do_action( 'wpml_switch_language', 'en-us' );
	$en_poi = forestas_home_poi_html();
	do_action( 'wpml_switch_language', 'it' );
	$check( '' === $en_poi || ( false === strpos( $en_poi, 'href=""' ) && false !== strpos( $en_poi, 'href="http' ) ), 'POI della home inglese con l\'indirizzo del dettaglio' );
}

$restore();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

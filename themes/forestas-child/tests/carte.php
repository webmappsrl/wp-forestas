<?php
/**
 * Test (oc:9120): pagine delle carte. Il tema impone la riga «pagina Carte ↔ overlay della mappa della home» al plugin,
 * `[forestas_areas]` mostra la sezione «Aree territoriali» della home, la griglia dell'area ha le faccette della ricerca
 * (12 per pagina, nessun layer fisso) e la breadcrumb della pagina di un'area passa dalla pagina «Carte».
 * Fixture: i dati di prova delle pagine delle aree del plugin (config.json con due overlay, copia delle tracce).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/carte.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette option e meta com'erano e cancella le pagine create.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nelle option vere del sito, quindi su dev e UAT non partono.
// WMWP_LOCAL_TESTS=1 lo imposta solo `compose.local.yml` di wp-forestas
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

// forestas_pagina_per_chiave() tiene i risultati in una cache statica, che il plugin riempie già su `init` chiedendo le
// righe delle aree: una pagina «carte» creata qui non la vedrebbe. Senza la pagina il test la crea, si rilancia in un
// processo nuovo (che la trova all'avvio) e la cancella alla fine.
$maps_page = get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 'meta_key' => FORESTAS_META_PAGINA, 'meta_value' => 'carte', 'fields' => 'ids', 'suppress_filters' => false ] );
$maps_page = (int) ( $maps_page[0] ?? 0 );
if ( ! $maps_page ) {
	$created = (int) wp_insert_post(
		[
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Territori di prova',
			'post_name'   => 'test-carte-tema-' . strtolower( wp_generate_password( 6, false ) ),
			'meta_input'  => [ FORESTAS_META_PAGINA => 'carte' ],
		]
	);
	if ( ! $created ) {
		echo "FAIL: pagina «carte» di prova non creata\n";
		exit( 1 );
	}
	$run = WP_CLI::runcommand(
		'eval-file ' . escapeshellarg( get_stylesheet_directory() . '/tests/carte.php' ) . ' --allow-root',
		[
			'launch'     => true,
			'exit_error' => false,
			'return'     => 'all',
		]
	);
	wp_delete_post( $created, true );
	echo $run->stdout . ( '' !== $run->stdout ? "\n" : '' );
	exit( (int) $run->return_code );
}

$fx = require WMWP_PATH . 'tests/php/area-pages-fixture.php';
// Solo la riga del tema: quella dei dati di prova del plugin no. La fixture toglie i filter del tema (i test del plugin
// non li vogliono): si rimettono, se la fixture lo permette
$fx['set_rows']( [] );
if ( isset( $fx['theme_rows'] ) ) {
	$fx['theme_rows']();
}
$home      = forestas_home_main_id();
$meta_key  = FORESTAS_HOME_META_PREFIX . 'area_overlay';
$had_meta  = $home && metadata_exists( 'post', $home, $meta_key );
$old_meta  = $home ? get_post_meta( $home, $meta_key, true ) : '';
$restore   = function () use ( $fx, $home, $meta_key, $had_meta, $old_meta ) {
	if ( $home ) {
		$had_meta ? update_post_meta( $home, $meta_key, $old_meta ) : delete_post_meta( $home, $meta_key );
	}
	$fx['restore']();
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Riga: pagina «carte» e overlay della mappa della home
$check( null === forestas_areas_row( 0, 'https://x/2.geojson' ) && null === forestas_areas_row( 5, '' ), 'riga senza pagina o senza overlay: null' );
if ( $home ) {
	delete_post_meta( $home, $meta_key );
}
$check( $fx['url'] === forestas_areas_overlay_url(), 'senza scelta nella Home: il primo overlay con aree (' . forestas_areas_overlay_url() . ')' );
$check( [ [ 'page' => $maps_page, 'overlay' => $fx['url'] ] ] === apply_filters( 'wmwp_area_page_rows', [] ), 'riga imposta: pagina carte e overlay della home' );
if ( $home ) {
	update_post_meta( $home, $meta_key, $fx['other'] );
	$rows = apply_filters( 'wmwp_area_page_rows', [] );
	$check( $fx['other'] === ( $rows[0]['overlay'] ?? '' ), 'overlay scelto nella Home: la riga lo segue' );
	delete_post_meta( $home, $meta_key );
}
$check( [ [ 'page' => $maps_page, 'overlay' => $fx['url'] ] ] === array_map( fn( array $row ) => [ 'page' => $row['page'], 'overlay' => $row['overlay'] ], wmwp_area_page_rows() ), 'il plugin usa la riga del tema' );

// Griglia dell'area: faccette della ricerca, 12 per pagina, nessun layer fisso
$grid = wmwp_grid_config( WMWP_AREA_GRID_ID );
$keys = array_column( (array) ( $grid['facets'] ?? [] ), 'key' );
$check( is_array( $grid ) && 12 === ( $grid['per_page'] ?? 0 ) && ! array_key_exists( 'layer', $grid ), "griglia dell'area: 12 per pagina, senza layer" );
$check( in_array( 'type', $keys, true ) && in_array( true, array_column( (array) ( $grid['facets'] ?? [] ), 'from_overlays' ), true ), "griglia dell'area: «Tipo di percorso» e aree degli overlay" );
$check( '%s percorsi' === ( $grid['nouns']['other'] ?? '' ) && 'Cerca un percorso' === ( $grid['search_label'] ?? '' ), 'griglia dell\'area: nomi del conteggio e campo cerca dei percorsi' );
$trails = wmwp_grid_config( 'sentieri' );
$check( 12 === ( $trails['per_page'] ?? 0 ) && array_key_exists( 'layer', (array) $trails ) && ! in_array( 'type', array_column( (array) ( $trails['facets'] ?? [] ), 'key' ), true ), 'griglia dei sentieri: 12 per pagina, layer fisso e senza «Tipo di percorso»' );

// Breadcrumb della pagina di un'area
$crumb = forestas_dettaglio_percorso( 'area', 'Sarcidano' );
$check( false !== strpos( $crumb, esc_url( get_permalink( $maps_page ) ) ) && false !== strpos( $crumb, esc_html( get_the_title( $maps_page ) ) ) && false !== strpos( $crumb, '<span aria-current="page">Sarcidano</span>' ), 'breadcrumb: Home › Carte › area' );

// Pagina di un'area: testata piccola, descrizione, griglia dei percorsi o messaggio (chiavi di wmwp_area_current())
$area = [
	'type'             => 'area',
	'id'               => 11,
	'lang'             => 'it',
	'path'             => '',
	'url'              => '',
	'urls'             => [],
	'name'             => 'Sarcidano',
	'name_lang'        => null,
	'description'      => 'Altopiani calcarei e boschi di leccio.',
	'description_lang' => null,
	'photo'            => [ 'url' => 'https://shard.test/a.jpg', 'large' => 'https://shard.test/a-1440.jpg', 'thumbnail' => 'https://shard.test/a-400.jpg' ],
	'count'            => 13,
	'page'             => $maps_page,
	'page_url'         => (string) get_permalink( $maps_page ),
	'overlay'          => $fx['url'],
	'overlay_label'    => 'Aree geografiche',
];
$hero = forestas_area_hero_html( $area );
$check( 1 === preg_match( '#<img [^>]*src="https://shard\.test/a\.jpg"[^>]*>#', $hero, $img ) && false !== strpos( $img[0], 'alt=""' ) && false === strpos( $img[0], 'width=' ) && false === strpos( $hero, 'a-1440.jpg' ), 'testata: foto originale decorativa, non la 1440×500' );
$check( 1 === preg_match( '#<h1 class="forestas-testata-titolo">Sarcidano</h1>#', $hero ), 'testata: h1 col nome' );
// Il filo ha il colore delle pagine senza sezione: /carte e le sue aree su Drupal non stanno sotto Sentieri
$maps_page_en = (int) apply_filters( 'wpml_object_id', $maps_page, 'page', false, 'en-us' );
$check( 'base' === forestas_sezione_pagina( $maps_page ) && ( ! $maps_page_en || 'base' === forestas_sezione_pagina( $maps_page_en ) ), 'pagina Carte (IT e EN): colore delle pagine senza sezione' );
$check( false !== strpos( $hero, 'forestas-sezione-base' ), "testata dell'area: colore delle pagine senza sezione" );
// oc:9190: didascalia come alt (non quella che è solo il nome di un file), autore e crediti nel pulsante del plugin
$credited = forestas_area_hero_html( array_merge( $area, [ 'photo' => array_merge( (array) $area['photo'], [ 'caption' => 'Il Sarcidano <b>da</b> Laconi', 'author' => 'Autore & co', 'credits' => null ] ) ] ) );
$check( 1 === preg_match( '#<img [^>]*alt="Il Sarcidano da Laconi"#', $credited ), 'testata: alt dalla didascalia, senza tag' );
$check( 1 === preg_match( '#<img [^>]*alt="Il Sarcidano da Laconi" loading#', $credited ), 'testata: didascalia nella lingua della pagina, senza lang' );
$other_lang = forestas_area_hero_html( array_merge( $area, [ 'photo' => array_merge( (array) $area['photo'], [ 'caption' => 'The Sarcidano', 'caption_lang' => 'en' ] ) ] ) );
$check( 1 === preg_match( '#<img [^>]*alt="The Sarcidano" lang="en" loading#', $other_lang ), 'testata: didascalia in un\'altra lingua con lang' );
$no_alt_lang = forestas_area_hero_html( array_merge( $area, [ 'photo' => array_merge( (array) $area['photo'], [ 'caption' => 'IMG_20230412.jpg', 'caption_lang' => 'en' ] ) ] ) );
$check( 1 === preg_match( '#<img [^>]*alt="" loading#', $no_alt_lang ), 'testata: alt vuoto, niente lang' );
$check( 1 === preg_match( '#<img [^>]*>\s*<div class="wmwp-credits is-hidden">#', $credited ) && false !== strpos( $credited, 'Autore &amp; co' ) && false !== strpos( $credited, 'id="wmwp-credits-area-11"' ), 'testata: «Credits foto» del plugin dopo la foto, con l\'autore' );
$check( 1 === preg_match( '#data-wmwp-credits="credits" hidden>#', $credited ), 'testata: crediti vuoti nascosti' );
$file_name = forestas_area_hero_html( array_merge( $area, [ 'photo' => array_merge( (array) $area['photo'], [ 'caption' => 'IMG_20230412.jpg' ] ) ] ) );
$check( 1 === preg_match( '#<img [^>]*alt=""#', $file_name ), 'testata: didascalia che è il nome di un file, alt vuoto' );
$check( false === strpos( $hero, 'wmwp-credits' ), 'testata senza autore né crediti: niente pulsante' );
$bare = forestas_area_hero_html( array_merge( $area, [ 'photo' => null ] ) );
$check( false !== strpos( $bare, 'forestas-testata-senza-immagine' ) && false === strpos( $bare, '<img' ), 'testata senza foto: niente immagine' );
// La lingua inglese di WPML è en-us, come in tests/dettaglio.php
do_action( 'wpml_switch_language', 'en-us' );
$english = forestas_area_body_html( array_merge( $area, [ 'description_lang' => 'it', 'count' => 0 ] ) );
$english_hero = forestas_area_hero_html( $area );
do_action( 'wpml_switch_language', 'it' );
$check( false !== strpos( $english, '<p lang="it">Altopiani calcarei e boschi di leccio.</p>' ) && false === strpos( $english_hero, ' lang=' ), 'pagina inglese: descrizione italiana con lang, nome senza' );
$check( false !== strpos( $english, 'There are no routes in this area yet.' ), 'pagina inglese: messaggio in inglese' );
// oc:9257: la descrizione formattata del plugin (0.16.1), con i titoli da h2 sotto il nome dell'area e senza titoli vuoti
$rich_area = array_merge( $area, [ 'count' => 0, 'description_html' => '<h4>Storia</h4><h4></h4><p>Monte <strong>Arci</strong></p><p></p><ul><li>uno</li></ul>' ] );
$rich      = forestas_area_body_html( $rich_area );
$check( false !== strpos( $rich, '<div class="forestas-area__description forestas-pagina-testo"><h2>Storia</h2><p>Monte <strong>Arci</strong></p><p></p><ul><li>uno</li></ul></div>' ), 'descrizione formattata: titoli da h2, niente titoli vuoti, righe vuote dell\'editor tenute: ' . substr( $rich, 0, 300 ) );
$check( 1 === substr_count( $rich, '<h2' ) && false === strpos( $rich, 'Altopiani calcarei' ), 'descrizione formattata: un solo titolo, e il testo semplice non si ripete' );
do_action( 'wpml_switch_language', 'en-us' );
$rich_en = forestas_area_body_html( array_merge( $rich_area, [ 'description_lang' => 'it' ] ) );
do_action( 'wpml_switch_language', 'it' );
$check( false !== strpos( $rich_en, '<div class="forestas-area__description forestas-pagina-testo" lang="it"><h2>Storia</h2>' ), 'pagina inglese: descrizione formattata italiana con lang' );
$none = forestas_area_body_html( array_merge( $area, [ 'count' => 0, 'description' => '', 'description_html' => '' ] ) );
$check( false === strpos( $none, 'forestas-area__description' ), 'area senza descrizione: nessun blocco vuoto' );
$table = '<table><tbody><tr><td>Percorso</td></tr></tbody></table>';
$check( false !== strpos( forestas_area_body_html( array_merge( $area, [ 'count' => 0, 'description_html' => $table ] ) ), forestas_scroll_tables( $table ) ) && false !== strpos( forestas_scroll_tables( $table ), 'class="forestas-tabella"' ), 'descrizione con una tabella: nel riquadro che scorre, come nelle pagine' );
$no_words = forestas_area_body_html( array_merge( $area, [ 'count' => 0, 'description' => '', 'description_html' => '<h2><strong> </strong></h2>' ] ) );
$check( false === strpos( $no_words, 'forestas-area__description' ), 'descrizione con il solo titolo vuoto: nessun blocco vuoto' );
$old = forestas_area_body_html( array_merge( $area, [ 'count' => 0, 'description' => 'Boschi & <b>rocce</b>' ] ) );
$check( false !== strpos( $old, '<div class="forestas-area__description"><p>Boschi &amp; &lt;b&gt;rocce&lt;/b&gt;</p></div>' ), 'plugin più vecchio, senza description_html: testo semplice come prima' );
$empty = forestas_area_body_html( array_merge( $area, [ 'count' => 0 ] ) );
$check( false !== strpos( $empty, esc_html( "In quest'area non ci sono ancora percorsi." ) ) && false !== strpos( $empty, 'href="' . esc_url( $area['page_url'] ) . '"' ) && false === strpos( $empty, 'data-wmwp="search"' ), '0 percorsi: messaggio e link alle aree, nessuna griglia' );
$grid_copy = [];
for ( $i = 1; $i <= 13; $i++ ) {
	$grid_copy[] = [ 'id' => 300 + $i, 'name' => [ 'it' => 'Percorso ' . $i ], 'ref' => 'A ' . $i, 'feature_image' => '', 'distance' => 5.0, 'duration_forward' => 60.0, 'ascent' => 0.0, 'layers' => [ 11 ], 'terms' => [], 'taxonomyActivities' => [], 'taxonomyWheres' => [], 'taxonomyIcons' => [] ];
}
update_option( WMWP_TRACKS_COPY_OPTION, $grid_copy, false );
wmwp_grid_rendered( false );
$full = forestas_area_body_html( $area );
wmwp_grid_rendered( false );
$check( false !== strpos( $full, 'data-wmwp="search"' ) && 12 === substr_count( substr( $full, 0, (int) strpos( $full, '<template' ) ), 'data-wmwp="link"' ) && false === strpos( $full, "non ci sono ancora percorsi" ), 'area con percorsi: griglia del plugin con 12 card' );
$check( false !== strpos( $full, 'forestas-search-link' ) && false === strpos( $empty, 'forestas-search-link' ), 'testo con il link alla ricerca (oc:9211): con i percorsi sì, con 0 percorsi no' );

$restore();
restore_exception_handler();

// Sezione «Aree territoriali» della home, con i dati veri del sito (la mappa dei dati di prova è vuota)
// con la stessa fascia (contenitore, sfondo) e lo stesso stile: la home la scrive dentro .forestas-home__section, e
// home.css si carica anche sulla pagina Carte
$areas_html = do_shortcode( '[forestas_areas]' );
$check( shortcode_exists( 'forestas_areas' ) && '' !== forestas_home_areas_html() && false !== strpos( $areas_html, forestas_home_areas_html() ), '[forestas_areas] contiene la sezione della home' );
$section = preg_match( '#^<div class="forestas-home">(.*)</div>$#s', $areas_html, $inner ) ? $inner[1] : '';
$check( '' !== $section && false !== strpos( $section, 'forestas-home__section--areas' ) && false !== strpos( forestas_home_render(), $section ), '[forestas_areas] è la fascia delle aree della home, con lo stesso sfondo' );
$enqueued = function ( int $page_id ): bool {
	wp_dequeue_style( 'forestas-home' );
	$GLOBALS['wp_query']     = new WP_Query( [ 'page_id' => $page_id ] );
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
	do_action( 'wp_enqueue_scripts' );
	return wp_style_is( 'forestas-home', 'enqueued' );
};
$check( $enqueued( $maps_page ), 'pagina Carte: home.css caricato' );
$check( '' === forestas_azioni( $maps_page ), 'pagina Carte senza «Condividi», come /carte di Drupal' );
$other_page = (int) ( get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 'exclude' => [ $maps_page, (int) get_option( 'page_on_front' ) ], 'fields' => 'ids', 'suppress_filters' => false ] )[0] ?? 0 );
$check( $other_page > 0 && ! $enqueued( $other_page ), 'altra pagina: home.css non caricato' );
wp_dequeue_style( 'forestas-home' );
wp_reset_query();

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

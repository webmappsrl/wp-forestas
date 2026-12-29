<?php
/**
 * Test (oc:9214): «Tutti i Da sapere», l'archivio del tipo con la griglia di «Tutte le news»: indirizzi nelle due lingue, ordine
 * per data, filtri «Categoria» e «Tag», 404 oltre l'ultima pagina anche con un filtro acceso. Le pagine si chiedono al sito
 * locale (127.0.0.1 nel container).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/da-sapere-archive.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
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

if ( ! function_exists( 'forestas_da_sapere_archive_grid' ) ) {
	echo "FAIL: forestas_da_sapere_archive_grid non esiste\n";
	exit( 1 );
}

// Le regole degli indirizzi di questa versione del child, come dopo la prima visita
forestas_regole_aggiorna();

// 1. Indirizzi
$path = fn( $url ): string => (string) wp_parse_url( (string) $url, PHP_URL_PATH );
$check( '/tutti-i-da-sapere/' === $path( get_post_type_archive_link( 'da_sapere' ) ), 'indirizzo italiano: ' . $path( get_post_type_archive_link( 'da_sapere' ) ) );
do_action( 'wpml_switch_language', 'en-us' );
$check( '/en/tutti-i-da-sapere/' === $path( get_post_type_archive_link( 'da_sapere' ) ), 'indirizzo inglese: ' . $path( get_post_type_archive_link( 'da_sapere' ) ) );
do_action( 'wpml_switch_language', 'it' );

// 2. Griglia: tutti i «da sapere», dal più recente, 12 per pagina, i due filtri
$grid  = forestas_da_sapere_archive_grid();
$query = forestas_griglia_query( $grid );
$dates = wp_list_pluck( $query->posts, 'post_date' );
$desc  = $dates;
rsort( $desc );
$total = count( get_posts( [ 'post_type' => 'da_sapere', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => false ] ) );
$check( 12 === count( $query->posts ) && $desc === $dates, 'griglia: 12 contenuti, dal più recente' );
$check( $total > 12 && $total === $query->found_posts, "griglia: tutti i «da sapere» ({$query->found_posts} su {$total})" );
$check( [ 'tipologia' => 'Categoria', 'tag' => 'Tag' ] === array_combine( array_column( $grid['filtri'], 'campo' ), array_map( fn( $f ) => $f['titolo']['it'], $grid['filtri'] ) ), 'filtri: Categoria e Tag' );

// 3. Le pagine servite dal sito
$get = function ( string $url ): array {
	$response = wp_remote_get( 'http://127.0.0.1' . $url, [ 'timeout' => 30, 'redirection' => 0, 'headers' => [ 'Host' => (string) wp_parse_url( home_url(), PHP_URL_HOST ) . ':' . (int) wp_parse_url( home_url(), PHP_URL_PORT ) ] ] );
	return [ (int) wp_remote_retrieve_response_code( $response ), (string) wp_remote_retrieve_body( $response ), (string) wp_remote_retrieve_header( $response, 'location' ) ];
};
$cards = fn( string $html ): int => preg_match_all( '/<article[^>]*class="[^"]*forestas-card|<div[^>]*class="forestas-card[ "]/', $html );
[ $status, $html ] = $get( '/tutti-i-da-sapere/' );
$check( 200 === $status && 12 === $cards( $html ), "prima pagina: 200 con 12 card ({$status}, {$cards( $html )})" );
$check( 1 === preg_match( '#<h1[^>]*>\s*Tutti i Da sapere\s*</h1>#', $html ) && 1 === preg_match( '#<title>Tutti i Da sapere#', $html ), 'titolo della pagina' );
[ $status, $html ] = $get( '/en/tutti-i-da-sapere/' );
$check( 200 === $status && 1 === preg_match( '#<h1[^>]*>\s*All good to know\s*</h1>#', $html ), "pagina inglese: 200 con il suo titolo ({$status})" );
// Il filtro «Tag» con il nome nuovo e con quello di prima di oc:9239, che è anche una query var di WordPress
foreach ( [ 'tags', 'tag' ] as $param ) {
	[ $status, $html ] = $get( "/tutti-i-da-sapere/?{$param}=non-esiste-9214" );
	$check( 200 === $status && 12 === $cards( $html ), "?{$param}= che non esiste: non filtra ({$status}, {$cards( $html )})" );
}
$check( 404 === $get( '/tutti-i-da-sapere/page/99/' )[0], 'pagina 99: 404' );

// 3c. Nel pannello si chiamano come quelle delle news
$labels = get_taxonomy( 'tipologia_da_sapere' )->labels;
$check( 'Categorie' === $labels->menu_name && ! preg_grep( '/tipologi/i', array_filter( (array) $labels, 'is_string' ) ), 'pannello: «Categorie», mai «Tipologie»' );

// 3b. Ci si arriva dalla pagina «Da sapere», accanto al pulsante della scheda; le altre schede hanno solo il loro
$buttons = fn( string $html ): array => preg_match( '#<p class="forestas-scheda-pulsante">(.*?)</p>#s', $html, $m ) && preg_match_all( '#href="([^"]+)">([^<]+)</a>#', $m[1], $l ) ? array_combine( array_map( $path, $l[1] ), $l[2] ) : [];
foreach ( [ '/da-sapere/' => [ '/tutti-i-da-sapere/', 'Tutti i Da sapere' ], '/en/da-sapere/' => [ '/en/tutti-i-da-sapere/', 'All good to know' ] ] as $url => [ $link, $text ] ) {
	$found = $buttons( $get( $url )[1] );
	$check( 2 === count( $found ) && $text === ( $found[ $link ] ?? '' ), "{$url}: due pulsanti, uno verso l'elenco completo " . wp_json_encode( $found, JSON_UNESCAPED_UNICODE ) );
}
$found = $buttons( $get( '/da-sapere/faq/' )[1] );
$check( 1 === count( $found ) && ! isset( $found['/tutti-i-da-sapere/'] ), 'scheda FAQ: solo il suo pulsante ' . wp_json_encode( $found, JSON_UNESCAPED_UNICODE ) );
$check( [ '/tutte-le-news/' ] === array_keys( $buttons( $get( '/news/' )[1] ) ), 'pagina News: solo «Tutte le news»' );

// 3a. Dopo un rilascio le regole degli indirizzi sono ancora quelle vecchie finché nessuno apre il pannello: la prima
// visita alla pagina le rigenera e la ripete, senza un 404
wp_cache_flush();
$rules     = get_option( 'rewrite_rules' );
$signature = get_option( FORESTAS_OPZIONE_REGOLE );
try {
	update_option( 'rewrite_rules', array_filter( (array) $rules, fn( $rule ) => ! str_starts_with( $rule, 'tutti-i-da-sapere' ), ARRAY_FILTER_USE_KEY ) );
	$old_rules = get_option( 'rewrite_rules' );
	foreach ( [ '/en/tutti-i-da-sapere/?tags=sentieri', '/tutti-i-da-sapere/?tag=sentieri' ] as $url ) {
		wp_cache_flush();
		update_option( 'rewrite_rules', $old_rules );
		update_option( FORESTAS_OPZIONE_REGOLE, [ 'versione' => FORESTAS_REGOLE_VERSIONE - 1, 'schede' => [] ], false );
		[ $status, , $location ] = $get( $url );
		$check( 302 === $status && str_ends_with( $location, $url ) && 1 === substr_count( $location, '/tutti-i-da-sapere/' ) && substr_count( $location, '/en/' ) === substr_count( $url, '/en/' ), "regole vecchie: la prima visita le rigenera e ripete la stessa pagina, col filtro ({$url} → {$status} {$location})" );
	}
	$check( 200 === $get( '/tutti-i-da-sapere/?tags=sentieri' )[0], 'regole rigenerate: 200' );
	$check( 404 === $get( '/indirizzo-che-non-esiste-9214/' )[0], 'regole aggiornate: un indirizzo che non esiste resta 404' );
} finally {
	wp_cache_flush(); // le ha riscritte il sito, in un altro processo: qui la copia in memoria è vecchia
	update_option( 'rewrite_rules', $rules );
	update_option( FORESTAS_OPZIONE_REGOLE, $signature, false );
}

// 4. Con un filtro acceso contano le pagine della lista filtrata
$single = array_values( array_filter( get_terms( [ 'taxonomy' => 'post_tag' ] ), fn( $t ) => 1 === ( new WP_Query( [ 'post_type' => 'da_sapere', 'post_status' => 'publish', 'tag_id' => $t->term_id, 'fields' => 'ids' ] ) )->found_posts ) );
if ( $single ) {
	foreach ( [ 'tags', 'tag' ] as $param ) {
		$filter            = "?{$param}={$single[0]->slug}";
		[ $status, $html ] = $get( '/tutti-i-da-sapere/' . $filter );
		$check( 200 === $status && 1 === $cards( $html ) && false !== strpos( $html, 'forestas-filtri-attivi' ), "{$filter}, tag con un contenuto: una card e il filtro acceso ({$status}, {$cards( $html )})" );
		$check( 404 === $get( '/tutti-i-da-sapere/page/2/' . $filter )[0], "{$filter}, pagina 2: 404" );
	}
} else {
	$check( false, 'nessun tag con un solo «da sapere» per la prova' );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

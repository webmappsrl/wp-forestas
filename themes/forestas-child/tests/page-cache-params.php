<?php
/**
 * Test (oc:9252): il child dichiara alla cache delle pagine di wp-package tutti i parametri che legge dall'indirizzo, e solo
 * quelli (inc/page-cache.php). Un filtro nuovo non dichiarato fa fallire il test: senza dichiararlo le sue pagine non
 * passerebbero dalla cache.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/page-cache-params.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128), come gli altri test
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}
if ( ! function_exists( 'forestas_page_cache_config' ) ) {
	echo "FAIL: forestas_page_cache_config non esiste\n";
	exit( 1 );
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};
$empty  = [ 'list' => [], 'text' => [], 'ignore' => [], 'ignored_options' => [], 'tracked_transients' => [] ];
$config = forestas_page_cache_config( $empty );

// Filtri ritirati da tutto il sito; quelli ritirati da alcune pagine le altre li leggono ancora
$gone = array_keys( array_filter( FORESTAS_PAGE_CACHE_RETIRED_PARAMS, fn( array $pages ): bool => [] === $pages ) );

// Filtri delle liste, testo cercato, ordine degli avvisi
$check( [] === array_diff( [ ...array_values( FORESTAS_FILTER_PARAMS ), ...array_keys( FORESTAS_FILTER_PARAMS ) ], $config['list'], $gone ), 'filtri delle liste, con il nome nuovo e con quello vecchio' );
$check( in_array( FORESTAS_LIST_SEARCH_PARAM, $config['text'], true ), 'testo cercato' );
$check( in_array( FORESTAS_NOTICES_ORDER, $config['text'], true ), 'ordine degli avvisi' );
$check( [] === array_intersect( $config['list'], $config['text'] ), 'nessun parametro in due elenchi' );
$check( [] === array_intersect( $gone, [ ...$config['list'], ...$config['text'] ] ), 'filtri tolti' );
$check( $gone === $config['ignore'], 'i filtri tolti si ignorano' );
$check( [] === array_diff( [ FORESTAS_NOTICES_COPY, FORESTAS_ENTES_STATE_OPTION ], $config['ignored_options'] ), 'impostazioni di servizio' );
$check( [ FORESTAS_NOTICES_TRANSIENT ] === $config['tracked_transients'], 'avvisi in memoria' );

// Ciò che ha già dichiarato il plugin, o un altro plugin, resta
$kept = forestas_page_cache_config( [ 'list' => [ 'a' ], 'text' => [ 'b' ], 'ignore' => [ 'c' ], 'ignored_options' => [ 'd' ], 'tracked_transients' => [ 'e' ], 'max_bytes' => 5 ] );
$check( in_array( 'a', $kept['list'], true ) && in_array( 'b', $kept['text'], true ) && in_array( 'c', $kept['ignore'], true ) && in_array( 'd', $kept['ignored_options'], true ) && in_array( 'e', $kept['tracked_transients'], true ) && 5 === $kept['max_bytes'], 'la configurazione di altri resta' );

// Faccette delle griglie: elenchi, o testi per i cursori (un intervallo con i decimali non si riordina)
$grids     = [ ...array_keys( FORESTAS_LISTING_PAGES ), WMWP_AREA_GRID_ID ];
$by_grid   = [];
$is_slider = false;
foreach ( $grids as $grid ) {
	foreach ( wmwp_grid_tracks_facets( (array) wmwp_grid_config( $grid ), 'it' ) as $facet ) {
		$slider    = 'slider' === ( $facet['type'] ?? '' );
		$is_slider = $is_slider || $slider;
		$param     = (string) ( $facet['param'] ?? $facet['key'] );
		$by_grid[] = $param;
		$check( in_array( $param, $config[ $slider ? 'text' : 'list' ], true ), "faccetta {$param} della griglia {$grid}" );
	}
}
$check( $is_slider && in_array( FORESTAS_LISTING_ITINERARY_FAMILY, $by_grid, true ), 'le griglie hanno almeno un cursore e la tipologia degli itinerari' );

// Una faccetta aggiunta a una griglia compare da sola
$add = fn( $value, string $id ) => 'sentieri' === $id ? [ 'facets' => [ ...$value['facets'], [ 'key' => 'zz_list' ], [ 'key' => 'zz_range', 'type' => 'slider' ] ] ] + $value : $value;
add_filter( 'wmwp_grid_config', $add, 99, 2 );
$more = forestas_page_cache_config( $empty );
remove_filter( 'wmwp_grid_config', $add, 99 );
$check( in_array( 'zz_list', $more['list'], true ) && in_array( 'zz_range', $more['text'], true ), 'una faccetta nuova si dichiara da sola' );

// Il plugin usa la dichiarazione, e un intervallo resta com'è scritto
$full = wmwp_page_cache_config();
$check( [] === array_diff( [ ...$config['list'], ...$config['text'] ], [ ...$full['list'], ...$full['text'] ] ), 'il plugin riceve i parametri del child' );
$slider  = array_values( array_intersect( $by_grid, $full['text'] ) )[0] ?? 'manca';
$request = fn( string $query ): array => wmwp_page_cache_request( [ 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => $full['hosts'][0], 'REQUEST_URI' => '/tutte-le-news/' . $query ], [], $full );
$check( '5,5-10' === ( $request( "?{$slider}=5,5-10" )['get'][ $slider ] ?? '' ), 'un intervallo con i decimali non cambia' );
$check( isset( $request( '?entity-types=b,a&layer=2' )['key'] ) && $request( '?entity-types=b,a&layer=2' )['key'] === $request( '?layer=2&entity-types=a,b' )['key'], 'stessi filtri in un altro ordine: stessa pagina' );

// Filtri ritirati: da tutto il sito, o solo dalle pagine indicate, in tutte le lingue
$retired = forestas_page_cache_config( $empty, [ 'entity-types' => [], 'tags' => [ 'tutte-le-news' ] ] );
$check( [ 'entity-types' ] === $retired['ignore'] && ! in_array( 'entity-types', $retired['list'], true ) && in_array( 'tags', $retired['list'], true ), 'filtro ritirato da tutto il sito, e filtro ritirato da una pagina' );
$paths = $retired['ignore_on']['tags'] ?? [];
$check( in_array( '/tutte-le-news/', $paths, true ) && count( array_unique( $paths ) ) === count( (array) apply_filters( 'wpml_active_languages', [ 'it' => [] ] ) ), 'la pagina delle news in ogni lingua: ' . wp_json_encode( $paths ) );
$retired += $full;
$old      = fn( string $uri ): string => wmwp_page_cache_request( [ 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => $full['hosts'][0], 'REQUEST_URI' => $uri ], [], $retired )['key'] ?? 'manca';
foreach ( $paths as $path ) {
	$check( $old( "{$path}?tags=a" ) === $old( $path ), "{$path}: i vecchi indirizzi con il filtro hanno una pagina sola" );
}
$check( $old( '/eventi/?tags=a' ) !== $old( '/eventi/' ), 'gli eventi continuano a leggere il loro filtro' );
$archives = forestas_page_cache_paths( [ 'da_sapere' ] );
$check( in_array( '/tutti-i-da-sapere/', $archives, true ) && count( $paths ) === count( $archives ), 'l\'elenco di tutti i «da sapere» in ogni lingua: ' . wp_json_encode( $archives ) );
// Pagine pronte senza aspettare una visita: home, news e sentieri in ogni lingua, e il plugin non ne lascia fuori nessuna
$languages = count( (array) apply_filters( 'wpml_active_languages', [ 'it' => [] ] ) );
$prepared  = $config['prepare'] ?? [];
$check( ( 1 + count( FORESTAS_PAGE_CACHE_PREPARED ) ) * $languages === count( $prepared ) && [] === array_diff( [ '/', '/tutte-le-news/', '/sentieri/' ], $prepared ), 'pagine pronte in anticipo: ' . wp_json_encode( $prepared ) );
$check( [] === array_diff( $prepared, $full['prepare'] ), 'il plugin le prepara tutte: ' . wp_json_encode( $full['prepare'] ) );
foreach ( $prepared as $path ) {
	$status = shell_exec( 'curl -s -o /dev/null -m 20 -w "%{http_code}" -H ' . escapeshellarg( 'Host: ' . preg_replace( '#^https?://#', '', home_url() ) ) . ' ' . escapeshellarg( "http://127.0.0.1{$path}" ) );
	$check( '200' === $status, "{$path}, pronta in anticipo, risponde {$status}" );
}
$check( [] === forestas_page_cache_paths( [ 'post' ] ), 'la home, in ogni lingua, non si può indicare: varrebbe per tutto il sito' );
$check( [] === forestas_page_cache_config( $empty, [ 'tags' => [ 'pagina-che-non-c-e' ] ] )['ignore_on'], 'pagina che non c\'è: il filtro resta' );

/*
 * Lettura del codice: ogni parametro che il child legge dall'indirizzo è dichiarato, è di una pagina di amministrazione o si
 * lascia al calcolo per un motivo scritto qui.
 */
// File che lavorano solo nel pannello, dove la cache non c'è
$admin = [ 'accordion-admin', 'dashboard-content', 'editor-checks', 'media-usage', 'pagine-statiche-admin', 'photo-details-admin', 'site-pages', 'site-terms', 'slide-order', 'term-names-admin', 'translation-filter' ];
// Parametri non dichiarati: la pagina si calcola sempre
$computed = [
	'nojs'                => 'ricerca senza JavaScript: indirizzo di servizio',
	'f'                   => 'ricerca del vecchio sito: porta a un altro indirizzo',
	'search_api_fulltext' => 'ricerca del vecchio sito: porta a un altro indirizzo',
];
// $_GET passato intero a una funzione: i parametri che legge vanno controllati a mano. pagine-statiche: track e poi della mappa
// interattiva, un valore per ogni scheda del sito, si lasciano al calcolo; layer lo dichiara il plugin. search: la ricerca del
// vecchio sito (due volte) e i parametri della ricerca del plugin
$whole    = [ 'pagine-statiche' => 1, 'search' => 2 ];
$variable = [ '$param' => array_values( FORESTAS_FILTER_PARAMS ), '$field' => array_keys( FORESTAS_FILTER_PARAMS ) ];
$theme    = get_stylesheet_directory();
$read     = [];
$found    = [];
$files    = [ ...glob( "{$theme}/*.php" ), ...glob( "{$theme}/inc/*.php" ), ...glob( "{$theme}/templates/*.php" ), ...glob( "{$theme}/wp-package/*.php" ) ];
$check( count( $files ) > 50, 'file del child trovati' );
foreach ( $files as $file ) {
	$name = basename( $file, '.php' );
	if ( in_array( $name, $admin, true ) ) {
		continue;
	}
	// Senza commenti: contano solo le letture vere
	$code = implode( '', array_map( fn( $token ) => is_array( $token ) ? ( in_array( $token[0], [ T_COMMENT, T_DOC_COMMENT ], true ) ? '' : $token[1] ) : $token, token_get_all( (string) file_get_contents( $file ) ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$check( ! preg_match( '/\bINPUT_GET\b|\bfilter_input/', $code ), "{$name}: i parametri si leggono da \$_GET" );
	preg_match_all( '/\$_(?:GET|REQUEST)\b\s*(?:\[\s*([^\]]+?)\s*\])?/', $code, $matches );
	foreach ( $matches[1] as $key ) {
		if ( '' === $key ) {
			$found[ $name ] = ( $found[ $name ] ?? 0 ) + 1;
			continue;
		}
		$is_text = (bool) preg_match( '/^[\'"]([^\'"$]+)[\'"]$/', $key, $text );
		$params  = $is_text ? [ $text[1] ] : ( $variable[ $key ] ?? ( defined( $key ) ? [ constant( $key ) ] : null ) );
		$check( null !== $params, "{$name}: \$_GET[ {$key} ] non riconosciuto dal test" );
		foreach ( (array) $params as $param ) {
			$read[] = $param;
			$check( isset( $computed[ $param ] ) || in_array( $param, [ ...$config['list'], ...$config['text'] ], true ), "{$name} legge {$param}, che non è dichiarato in inc/page-cache.php" );
		}
	}
}
// Un nome ritirato vale per tutto il sito: se una pagina lo legge ancora, il suo filtro smette di funzionare
$retired = array_intersect( $gone, $read );
$check( [] === $retired, 'filtri ritirati che il codice legge ancora dall\'indirizzo: ' . implode( ', ', $retired ) );
ksort( $found );
$check( $whole === $found, '$_GET passato intero a una funzione: ' . wp_json_encode( $found ) );
$check( [] === array_diff( array_keys( $computed ), $read ), 'parametri lasciati al calcolo che nessuno legge: ' . implode( ', ', array_diff( array_keys( $computed ), $read ) ) );
$unused = array_diff( [ ...$config['list'], ...$config['text'] ], $read, $by_grid, array_merge( ...array_values( wmwp_page_cache_facet_params( array_merge( ...array_map( fn( string $grid ): array => wmwp_grid_tracks_facets( (array) wmwp_grid_config( $grid ), 'it' ), $grids ) ) ) ) ) );
$check( [] === $unused, 'parametri dichiarati che nessuno legge: ' . implode( ', ', $unused ) );

// Senza le funzioni di wp-package, o con una sua versione senza cache, il file si carica e non fa niente. In un altro processo
// di PHP: qui le funzioni ci sono già
$code = 'error_reporting( E_ALL ); ini_set( "display_errors", "1" ); define( "ABSPATH", "/" ); function add_filter() {}
	const FORESTAS_FILTER_PARAMS = [ "tag" => "tags" ]; const FORESTAS_LIST_SEARCH_PARAM = "q"; const FORESTAS_NOTICES_ORDER = "ordine";
	const FORESTAS_NOTICES_COPY = "x"; const FORESTAS_ENTES_STATE_OPTION = "y"; const FORESTAS_NOTICES_TRANSIENT = "z"; const FORESTAS_LISTING_PAGES = [ "sentieri" => "sentiero" ];
	require ' . var_export( "{$theme}/inc/page-cache.php", true ) . '; echo json_encode( forestas_page_cache_config( [] )["list"] );';
$check( wp_json_encode( array_values( array_diff( [ 'tags', 'tag' ], $config['ignore'] ) ) ) === trim( (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $code ) . ' 2>&1' ) ), 'senza wp-package il file si carica' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

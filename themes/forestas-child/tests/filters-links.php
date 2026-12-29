<?php
/**
 * Test (oc:9239): negli elenchi con i filtri nessun indirizzo porta a un'altra combinazione di filtri, altrimenti i bot tornano a
 * provarle tutte. Senza filtri nell'HTML non c'è nessun indirizzo con un filtro, nemmeno in un attributo o in uno script; con una
 * voce scelta quelli che restano (numeri di pagina, altra lingua) hanno gli stessi filtri della pagina. Le pagine si chiedono al
 * sito locale (127.0.0.1 nel container).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/filters-links.php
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

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

$get = function ( string $url ): string {
	$response = wp_remote_get( 'http://127.0.0.1' . $url, [ 'timeout' => 30, 'redirection' => 0, 'headers' => [ 'Host' => (string) wp_parse_url( home_url(), PHP_URL_HOST ) . ':' . (int) wp_parse_url( home_url(), PHP_URL_PORT ) ] ] );
	return 200 === (int) wp_remote_retrieve_response_code( $response ) ? (string) wp_remote_retrieve_body( $response ) : '';
};

// Gli indirizzi con un filtro, con il nome nuovo o con quello vecchio, comunque siano scritti «?» e «&» (entità, JSON, percentuale)
$names    = [ ...array_keys( FORESTAS_FILTER_PARAMS ), ...array_values( FORESTAS_FILTER_PARAMS ) ];
$filtered = function ( string $html ) use ( $names ): array {
	$text = rawurldecode( str_replace( [ '\u0026', '\/' ], [ '&', '/' ], html_entity_decode( $html, ENT_QUOTES | ENT_HTML5 ) ) );
	preg_match_all( '#[^\s"\'<>]*[?&](?:' . implode( '|', $names ) . ')(?:\[[^\]]*\])?=[^\s"\'<>]*#i', $text, $found );
	return array_values( array_unique( $found[0] ) );
};
$check( [ '/a/?tags=x', '/a/?q=1&tag=x', 'https://s.test/?u=/a/?anno[]=2026' ] === $filtered( '<a href="/a/?tags=x"><i data-x="/a/?q=1&#038;tag=x"><a href="https://s.test/?u=%2Fa%2F%3Fanno%5B%5D%3D2026"><a href="/a/?q=tags">' ), 'premessa: gli indirizzi con un filtro si trovano comunque siano scritti' );

$seen = [];
foreach ( [ '', '/en' ] as $lang ) {
	foreach ( [ '/tutte-le-news/', '/eventi/', '/attivita-e-comunicazioni/', '/tutti-i-da-sapere/', '/enti/' ] as $path ) {
		$list = $lang . $path;
		$html = $get( $list );
		$check( 1 === preg_match( '/ data-param="([^"]+)" data-value="([^"]+)"/', $html, $first ), "{$list}: le voci dei filtri sono bottoni con nome e valore" );
		$found = $filtered( $html );
		$check( [] === $found, "{$list}: nessun indirizzo con un filtro, trovati " . count( $found ) . ', per esempio ' . ( $found[0] ?? '' ) );
		if ( ! $first ) {
			continue;
		}
		$chosen = [ $first[1] => $first[2] ];
		$html   = $get( add_query_arg( $chosen, $list ) );
		$check( str_contains( $html, 'forestas-filtri__scelta' ), "{$list}: la voce " . wp_json_encode( $chosen ) . ' si accende' );
		foreach ( $filtered( $html ) as $url ) {
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
			$seen[] = $url;
			$check( $chosen === array_intersect_key( $args, array_flip( $names ) ), "{$list}, voce " . wp_json_encode( $chosen ) . ": indirizzo con altri filtri: {$url}" );
		}
	}
}
$check( [] !== preg_grep( '#/page/2/#', $seen ) && [] !== preg_grep( '#/en/enti/\?#', $seen ), 'fra gli indirizzi provati ci sono i numeri di pagina e l\'altra lingua' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

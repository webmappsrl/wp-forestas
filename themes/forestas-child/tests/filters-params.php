<?php
/**
 * Test (oc:9239): i nomi dei filtri nell'indirizzo (FORESTAS_FILTER_PARAMS) e i valori che se ne leggono
 * (forestas_filter_requested(), inc/griglie.php). Il nome di prima, quello del campo, vale solo con un valore.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/filters-params.php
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

if ( ! defined( 'FORESTAS_FILTER_PARAMS' ) || ! function_exists( 'forestas_filter_requested' ) ) {
	echo "FAIL: FORESTAS_FILTER_PARAMS o forestas_filter_requested non esiste\n";
	exit( 1 );
}

$check( [ 'tipologia' => 'categories', 'tag' => 'tags', 'anno' => 'years', 'argomento' => 'entity-types' ] === FORESTAS_FILTER_PARAMS, 'i quattro nomi' );
$check( [] === array_diff( [ ...FORESTAS_FILTER_FIELDS, FORESTAS_ENTES_TYPE_FIELD ], array_keys( FORESTAS_FILTER_PARAMS ) ), 'ogni filtro degli elenchi ha il suo nome' );
$before = $_GET;
foreach ( FORESTAS_FILTER_PARAMS as $field => $param ) {
	foreach ( [
		[ [ $param => 'a,b' ], [ 'a', 'b' ], 'nome nuovo, due valori' ],
		[ [ $field => 'a' ], [ 'a' ], 'nome vecchio, un valore: vale' ],
		[ [ $field => 'a,b' ], [], 'nome vecchio, due valori: non filtra' ],
		[ [ $param => 'b', $field => 'a' ], [ 'b' ], 'tutti e due: vince il nuovo' ],
		[ [ $param => [ 'a' ] ], [], 'un elenco al posto di un testo: non filtra' ],
		[ [], [], 'nessun filtro' ],
	] as [ $get, $expected, $what ] ) {
		$_GET = $get;
		$check( $expected === forestas_filter_requested( $field ), "{$field}: {$what}" );
	}
}
$_GET = $before;

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

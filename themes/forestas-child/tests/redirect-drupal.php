<?php
/**
 * Test (oc:9018): indirizzi vecchi di Drupal dei dettagli. Il child dà al plugin (filtro `wmwp_detail_legacy_paths`)
 * il percorso di `forestas.url` di percorsi e POI in italiano, e in inglese quello di `forestas.url_en` senza `en/` o, se
 * manca, lo stesso dell'italiano (oc:9105); solo indirizzi di sardegnasentieri.it e solo `<base>/<slug>` (anche
 * `node/<nid>`). Il plugin li mette nello storico e li porta con un 301 alla pagina nuova.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/redirect-drupal.php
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

$paths = fn( string $type, array $props ) => apply_filters( 'wmwp_detail_legacy_paths', [], $type, $props );

// 1. Percorso con l'alias codificato: italiano e inglese, stesso percorso
$track = $paths( 'track', [ 'forestas' => [ 'url' => 'https://www.sardegnasentieri.it/sentieri/s%E2%80%99araighinos-t-511b' ] ] );
$check( [ [ 'lang' => 'it', 'path' => 'sentieri/s%E2%80%99araighinos-t-511b' ], [ 'lang' => 'en', 'path' => 'sentieri/s%E2%80%99araighinos-t-511b' ] ] === $track, 'percorso: italiano e inglese (' . wp_json_encode( $track ) . ')' );

// 2. POI di pois.geojson e nodo senza alias
$check( 'da-vedere/nuraghe-losa' === ( $paths( 'poi', [ 'forestas' => [ 'url' => 'https://www.sardegnasentieri.it/da-vedere/nuraghe-losa' ] ] )[0]['path'] ?? '' ), 'POI da /da-vedere/' );
$check( 'node/4811' === ( $paths( 'track', [ 'forestas' => [ 'url' => 'https://www.sardegnasentieri.it/node/4811' ] ] )[0]['path'] ?? '' ), 'nodo senza alias: node/<nid>' );

// 3. Niente indirizzi: url vuoto, di un altro sito, non `<base>/<slug>`
$check( [] === $paths( 'track', [] ), 'senza forestas.url: niente' );
$check( [] === $paths( 'track', [ 'forestas' => [ 'url' => '' ] ] ), 'url vuoto: niente' );
$check( [] === $paths( 'track', [ 'forestas' => [ 'url' => 'https://www.altro-sito.example/sentieri/x' ] ] ), 'altro sito: niente' );
$check( [] === $paths( 'track', [ 'forestas' => [ 'url' => 'https://www.sardegnasentieri.it/' ] ] ), 'home: niente' );
$check( [] === $paths( 'track', [ 'forestas' => [ 'url' => 'https://www.sardegnasentieri.it/a/b/c' ] ] ), 'tre segmenti: niente' );

// 4. Alias inglese diverso dall'italiano (oc:9105): l'inglese dal percorso di `forestas.url_en`, senza `en/` (nodi
// 1209 e 1345 della copia Drupal, il secondo con la base diversa)
$poi = $paths(
	'poi',
	[
		'forestas' => [
			'url'    => 'https://www.sardegnasentieri.it/da-vedere/caserma-giuanne-stuppa-partenza-si-z09',
			'url_en' => 'https://www.sardegnasentieri.it/en/da-vedere/giuanne-stuppa-forest-ranger-station-start-si-z09',
		],
	]
);
$check( [ [ 'lang' => 'it', 'path' => 'da-vedere/caserma-giuanne-stuppa-partenza-si-z09' ], [ 'lang' => 'en', 'path' => 'da-vedere/giuanne-stuppa-forest-ranger-station-start-si-z09' ] ] === $poi, 'alias inglese diverso: inglese da url_en (' . wp_json_encode( $poi ) . ')' );
$poi = $paths(
	'poi',
	[
		'forestas' => [
			'url'    => 'https://www.sardegnasentieri.it/poi/sa-tilimba',
			'url_en' => 'https://www.sardegnasentieri.it/en/da-vedere/sa-tilimba',
		],
	]
);
$check( [ [ 'lang' => 'it', 'path' => 'poi/sa-tilimba' ], [ 'lang' => 'en', 'path' => 'da-vedere/sa-tilimba' ] ] === $poi, 'alias inglese con un\'altra base (' . wp_json_encode( $poi ) . ')' );

// 5. url_en che non si usa (di un altro sito, senza `en/`, non `en/<base>/<slug>`): l'inglese resta il percorso italiano
$italian_url = 'https://www.sardegnasentieri.it/da-vedere/nuraghe-losa';
foreach ( [ 'https://www.altro-sito.example/en/da-vedere/x', 'https://www.sardegnasentieri.it/da-vedere/x', 'https://www.sardegnasentieri.it/en/a/b/c', '' ] as $url_en ) {
	$poi = $paths( 'poi', [ 'forestas' => [ 'url' => $italian_url, 'url_en' => $url_en ] ] );
	$check( [ [ 'lang' => 'it', 'path' => 'da-vedere/nuraghe-losa' ], [ 'lang' => 'en', 'path' => 'da-vedere/nuraghe-losa' ] ] === $poi, 'url_en «' . $url_en . '» scartato: inglese uguale all\'italiano (' . wp_json_encode( $poi ) . ')' );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

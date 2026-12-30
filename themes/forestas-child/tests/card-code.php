<?php
/**
 * Test (oc:9262): la card dei risultati (wp-package/card.php) mostra il codice del percorso accanto al tipo, in «Tutti» e
 * negli elenchi; chi non ha un codice (punti di interesse, contenuti, cammini) ha la card di prima.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/card-code.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Non scrive niente.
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

// Testo di un elemento della card, null se non c'è
$text = function ( string $html, string $class ): ?string {
	return preg_match( '#<span class="[^"]*\b' . preg_quote( $class, '#' ) . '\b[^"]*"[^>]*>([^<]*)</span>#u', $html, $match ) ? html_entity_decode( $match[1] ) : null;
};
$item = fn( array $more ): array => $more + [
	'id'        => 1,
	'title'     => "Sant'Anna Casa del Parco",
	'url'       => 'https://example.org/sentiero/sant-anna/',
	'typeKey'   => 'route-type-trail',
	'typeLabel' => 'Sentiero',
	'meta'      => [ 'Lodè', '11,9 km' ],
];

$trail = wmwp_grid_card_html( $item( [ 'code' => 'G-100' ] ), 'it' );
$check( 'Sentiero' === $text( $trail, 'forestas-card__tag' ), 'sentiero: il tipo resta' );
$check( 'G-100' === $text( $trail, 'forestas-card__code' ), 'sentiero: codice sulla card' );
$check( strpos( $trail, 'G-100' ) < strpos( $trail, 'forestas-card__titolo' ), 'sentiero: codice prima del titolo' );

$poi = wmwp_grid_card_html( $item( [ 'typeKey' => 'poi', 'typeLabel' => 'Punto di interesse' ] ), 'it' );
$check( 'Punto di interesse' === $text( $poi, 'forestas-card__tag' ), 'punto di interesse: il tipo resta' );
$check( false === strpos( $poi, 'forestas-card__code' ), 'punto di interesse: nessun posto vuoto per il codice' );

$untyped = wmwp_grid_card_html( $item( [ 'code' => 'B-700', 'typeKey' => '', 'typeLabel' => '' ] ), 'it' );
$check( null === $text( $untyped, 'forestas-card__tag' ) && 'B-700' === $text( $untyped, 'forestas-card__code' ), 'percorso senza tipo: solo il codice' );

// Vuoto davvero: style.css nasconde la riga solo se non ha elementi, altrimenti resta uno spazio sopra il titolo
$bare = wmwp_grid_card_html( $item( [ 'typeKey' => '', 'typeLabel' => '' ] ), 'it' );
$check( 1 === preg_match( '#<span class="forestas-card__head">\s*</span>#', $bare ), 'senza tipo e senza codice: riga vuota, senza elementi' );

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

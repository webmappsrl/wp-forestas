<?php
/**
 * Test (oc:9214): i titoli dentro il testo di news, eventi e «da sapere» hanno la barra nel colore della sezione, che viene
 * dalla classe del corpo; un titolo vuoto non si stampa, perché la barra lo renderebbe visibile.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/content-headings.php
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

if ( ! function_exists( 'forestas_drop_empty_headings' ) ) {
	echo "FAIL: forestas_drop_empty_headings non esiste\n";
	exit( 1 );
}

// 1. Titoli vuoti: via; tutto il resto resta uguale
foreach ( [ '<h2></h2>', '<h3>&nbsp;</h3>', "<h3>\u{00A0} </h3>", '<h4><strong> </strong></h4>', '<h2><br></h2>', '<h2 style="text-align:center"><em>&nbsp;<br /></em></h2>', "<h6>\n&#160;</h6>" ] as $empty ) {
	$check( '<p>a</p><p>b</p>' === forestas_drop_empty_headings( "<p>a</p>{$empty}<p>b</p>" ), 'titolo vuoto tolto: ' . $empty );
}
foreach ( [ '<h2>Testo</h2>', '<h3><img src="a.jpg" alt="x"></h3>', '<p>&nbsp;</p>', '<h2>&nbsp;</h2 >x</h2>', '<h2><strong>Due</strong> parole</h2>', '<h2>0</h2>', '<h2></h2><h3>Dopo</h3>' ] as $kept ) {
	$expected = '<h2></h2><h3>Dopo</h3>' === $kept ? '<h3>Dopo</h3>' : $kept;
	$check( $expected === forestas_drop_empty_headings( $kept ), 'resta: ' . $kept . ' → ' . forestas_drop_empty_headings( $kept ) );
}
$check( '' === forestas_drop_empty_headings( '' ), 'testo vuoto' );

// 2. Classe della sezione sul corpo, e nessun titolo vuoto in nessun contenuto pubblicato
foreach ( [ 'post' => 'news', 'evento' => 'eventi', 'da_sapere' => 'da-sapere' ] as $type => $section ) {
	foreach ( get_posts( [ 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ] ) as $i => $p ) {
		$html = forestas_corpo_contenuto( $p->ID );
		if ( 0 === $i ) {
			$check( 1 === preg_match( '/^<div class="[^"]*\bforestas-corpo-contenuto\b[^"]*\bforestas-sezione-' . $section . '[ "]/', $html ), "{$type}: classe della sezione" );
		}
		$check( 0 === preg_match( '#<h([1-6])>(\s|&nbsp;|\x{00A0})*</h\1>#u', $html ), "{$type} {$p->ID}: nessun titolo vuoto" );
	}
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

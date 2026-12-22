<?php
/**
 * Test (oc:9197): la sincronizzazione da Drupal non tocca gli accordion. Un contenuto importato, con gli accordion scritti
 * in WordPress, passa da wpf_contenuto_scrivi() come in un giro vero: testo e meta di Drupal cambiano, gli accordion no.
 * Non serve la copia Drupal.
 * Si lancia con: docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/accordion-import.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Scrive solo un contenuto di prova, che cancella.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nel database, quindi su dev e UAT non partono.
// WMWP_LOCAL_TESTS=1 lo imposta solo `compose.local.yml` di wp-forestas
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/import-tipi.php';

$failures  = [];
$accordion = [
	FORESTAS_ACCORDION_ITEMS  => [ 'v0000000a' => [ 'title' => 'Domanda', 'text' => 'Risposta <strong>uno</strong>' ] ],
	FORESTAS_ACCORDION_TITLES => [ 'g0000000a' => 'Domande frequenti' ],
	FORESTAS_ACCORDION_LAYOUT => [ 'g0000000a' => [ 'position' => 'before', 'items' => [ 'v0000000a' ] ] ],
];
$post_id   = wp_insert_post( [ 'post_type' => 'da_sapere', 'post_status' => 'publish', 'post_title' => 'Prova accordion import', 'post_content' => 'Vecchio', 'meta_input' => $accordion + [ WPF_META_NID => '999197', WPF_META_LANGCODE => 'it' ] ] );
try {
	$result = wpf_contenuto_scrivi(
		[
			'tipo'     => 'da_sapere',
			'cosa'     => 'contenuto',
			'post'     => get_post( $post_id ),
			'lingua'   => 'it',
			'slug'     => 'prova-accordion-import',
			'parent'   => 0,
			'id_it'    => null,
			'voluti'   => [ 'post_title' => 'Prova accordion import', 'post_content' => 'Nuovo testo di Drupal', 'post_status' => 'publish' ],
			'meta'     => [ WPF_META_NID => '999197', '_wpf_testo_drupal' => md5( 'Nuovo testo di Drupal' ) ],
			'media'    => [],
			'template' => 0,
		],
		false
	);
	if ( 'aggiornata' !== $result['esito'] || 'Nuovo testo di Drupal' !== get_post_field( 'post_content', $post_id ) ) {
		$failures[] = 'il giro doveva aggiornare il testo: ' . $result['esito'];
	}
	foreach ( $accordion as $key => $value ) {
		if ( $value !== get_post_meta( $post_id, $key, true ) ) {
			$failures[] = "{$key} cambiato dalla sincronizzazione";
		}
	}
	if ( array_intersect( array_keys( $accordion ), $result['campi'] ) ) {
		$failures[] = 'gli accordion risultano fra le differenze con Drupal';
	}
} finally {
	wp_delete_post( $post_id, true );
}

echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

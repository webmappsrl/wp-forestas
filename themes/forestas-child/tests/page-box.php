<?php
/**
 * Test (oc:9152): avvisi sul vecchio sito nel riquadro «Allegati e galleria» di pagine e news importate da Drupal. Con la
 * sincronizzazione accesa (`DRUPAL_SYNC=on`) il riquadro avvisa che le modifiche si perdono; spenta, come in produzione,
 * non dice niente del vecchio sito, nemmeno se il testo è ancora quello importato. Il riquadro «Evento in evidenza» non
 * cita mai il vecchio sito.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/page-box.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella i contenuti di prova.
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

$content = '<p>Testo importato di prova 9152</p>';
$ids     = [];
foreach ( [ 'page' => FORESTAS_META_PAGINA, 'post' => FORESTAS_META_NID ] as $post_type => $origin_meta ) {
	$ids[ $post_type ] = wp_insert_post(
		[
			'post_type'    => $post_type,
			'post_status'  => 'draft',
			'post_title'   => 'Prova 9152',
			'post_content' => $content,
		]
	);
	update_post_meta( $ids[ $post_type ], $origin_meta, 'page' === $post_type ? 'prova-9152' : 999999152 );
	update_post_meta( $ids[ $post_type ], FORESTAS_META_TESTO_DRUPAL, md5( $content ) );
}
$sync    = getenv( 'DRUPAL_SYNC' );
$cleanup = function () use ( $ids, $sync ) {
	putenv( false === $sync ? 'DRUPAL_SYNC' : 'DRUPAL_SYNC=' . $sync );
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: ' . $e->getMessage() . "\n";
		exit( 1 );
	}
);

$box = function ( int $id ): string {
	ob_start();
	forestas_riquadro_pagina( get_post( $id ) );
	return (string) ob_get_clean();
};
foreach ( $ids as $post_type => $id ) {
	putenv( 'DRUPAL_SYNC=on' );
	$check( false !== strpos( $box( $id ), 'ancora collegata al vecchio sito' ), "{$post_type}: sincronizzazione accesa, avviso che le modifiche si perdono" );
	putenv( 'DRUPAL_SYNC=off' );
	$html = $box( $id );
	$check( false === strpos( $html, 'vecchio sito' ) && false !== strpos( $html, 'Allegati' ), "{$post_type}: sincronizzazione spenta, nessun avviso sul vecchio sito" );
}

$event = new WP_Post( (object) [ 'ID' => 0, 'post_type' => 'evento' ] );
ob_start();
forestas_riquadro_in_evidenza( $event );
$html = (string) ob_get_clean();
$check( false !== strpos( $html, 'Segna l\'evento come in evidenza.' ) && false === strpos( $html, 'vecchio sito' ), 'evento: spunta «in evidenza» senza il vecchio sito' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

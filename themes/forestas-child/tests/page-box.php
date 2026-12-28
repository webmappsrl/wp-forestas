<?php
/**
 * Test (oc:9152): avvisi sul vecchio sito nel riquadro «Allegati e galleria» di pagine e news importate da Drupal. Con la
 * sincronizzazione accesa (`DRUPAL_SYNC=on`) il riquadro avvisa che le modifiche si perdono; spenta, come in produzione,
 * non dice niente del vecchio sito, nemmeno se il testo è ancora quello importato. Nella Home
 * «Allegati e galleria» e «Colore e testata» non ci sono, perché il sito non li mostrerebbe (oc:9212).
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
$cleanup = function () use ( &$ids, $sync ) {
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

// Home (oc:9212): in tutte e due le lingue niente riquadri che sul sito non cambiano niente
require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen( 'page' );
$boxes = function ( int $id ): array {
	$GLOBALS['wp_meta_boxes'] = [];
	do_action( 'add_meta_boxes_page', get_post( $id ) );
	return array_filter( [ 'forestas-riquadro-pagina', 'forestas-aspetto' ], fn( string $box ): bool => '' !== forestas_meta_box_title( 'page', $box ) );
};
$home = (int) get_option( 'page_on_front' );
foreach ( [ 'italiana' => $home, 'inglese' => (int) apply_filters( 'wpml_object_id', $home, 'page', false, 'en-us' ) ] as $name => $id ) {
	$check( $id && [] === $boxes( $id ), "Home {$name}: niente «Allegati e galleria» e «Colore e testata»" );
}
$check( 2 === count( $boxes( $ids['page'] ) ), 'le altre pagine: «Allegati e galleria» resta' );
ob_start();
forestas_riquadro_aspetto( get_post( $ids['page'] ) );
$check( false === strpos( (string) ob_get_clean(), FORESTAS_RIQUADRO_NONCE ), 'le altre pagine: il controllo del salvataggio c\'è una volta sola' );

// Le pagine che si compongono da sole non hanno quel riquadro: l'avviso sta sotto il titolo, e nomina i campi che hanno
$after_title = function ( int $id ): string {
	ob_start();
	do_action( 'edit_form_after_title', get_post( $id ) );
	return (string) ob_get_clean();
};
$map = (int) ( get_posts( [ 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_PAGINA, 'meta_value' => 'mappa-interattiva' ] )[0] ?? 0 );
$check( $map > 0, 'premessa: c\'è la pagina Mappa' );
putenv( 'DRUPAL_SYNC=on' );
$html = $after_title( $map );
$check( str_contains( $html, 'ancora collegata al vecchio sito' ) && str_contains( $html, 'titolo, riassunto e immagine vengono' ), 'mappa: sincronizzazione accesa, avviso sotto il titolo con i soli campi che ha' );
$list = (int) ( get_posts( [ 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_PAGINA, 'meta_value' => 'sentieri' ] )[0] ?? 0 );
$check( str_contains( $after_title( $list ), 'titolo, riassunto, immagine e testata vengono' ), 'Sentieri: l\'avviso nomina la testata, non il colore' );
$check( ! str_contains( $after_title( $ids['page'] ), 'vecchio sito' ) && ! str_contains( $after_title( $home ), 'vecchio sito' ), 'pagina di testo e Home: l\'avviso non si ripete' );
$event = wp_insert_post( [ 'post_type' => 'evento', 'post_status' => 'draft', 'post_title' => 'Prova riquadro oc9212' ] );
$ids['evento'] = $event;
update_post_meta( $event, FORESTAS_META_NID, 999999212 );
$html = $box( $event );
$check( str_contains( $html, 'ancora collegato al vecchio sito' ) && ! str_contains( $html, 'In evidenza' ), 'evento: l\'avviso non nomina un campo che non c\'è' );
putenv( 'DRUPAL_SYNC=off' );
$check( ! str_contains( $after_title( $map ), 'vecchio sito' ), 'mappa: sincronizzazione spenta, nessun avviso' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

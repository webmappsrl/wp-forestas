<?php
/**
 * Test (oc:9214): «In evidenza» sui «da sapere». Chi ha la spunta viene per primo nella scheda e nella pagina della tipologia,
 * il più recente davanti; senza spunte l'ordine è quello di prima, e «Tutti i Da sapere» resta per data. Il riquadro salva la
 * spunta e non tocca il resto.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/da-sapere-featured.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette tutto com'era.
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

$type  = forestas_termine_drupal( 'tipologia_da_sapere:4705', 'tipologia_da_sapere' );
$grid  = forestas_page_grids( forestas_pagina_per_chiave( 'da-sapere-norme-di-comportamento' ) )[0] ?? [];
$tab   = fn(): array => wp_list_pluck( forestas_griglia_query( [ 'quanti' => -1 ] + $grid )->posts, 'ID' );
$page  = function () use ( $type ): array { // la pagina della tipologia, con le regole della sua query principale
	global $wp_the_query, $wp_query;
	$before       = [ $wp_the_query, $wp_query ];
	$wp_the_query = $wp_query = new WP_Query();
	$limit        = fn( $q ) => $q->is_main_query() ? $q->set( 'posts_per_page', -1 ) : null;
	add_action( 'pre_get_posts', $limit, 99 );
	$ids = wp_list_pluck( $wp_query->query( [ 'tipologia_da_sapere' => $type->slug ] ), 'ID' );
	remove_action( 'pre_get_posts', $limit, 99 );
	[ $wp_the_query, $wp_query ] = $before;
	return $ids;
};
// L'ordine di prima di oc:9214, calcolato qui e non dal codice da provare
$sorted = function ( array $ids, bool $sticky ): array {
	$posts = array_map( 'get_post', $ids );
	usort( $posts, fn( $a, $b ) => [ $sticky ? $b->menu_order : 0, $b->post_date, $a->ID ] <=> [ $sticky ? $a->menu_order : 0, $a->post_date, $b->ID ] );
	return wp_list_pluck( $posts, 'ID' );
};
$all    = get_posts( [ 'post_type' => 'da_sapere', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => false, 'tax_query' => [ [ 'taxonomy' => 'tipologia_da_sapere', 'terms' => $type->term_id ] ] ] );
$oldest = $sorted( $all, false )[ count( $all ) - 1 ];
$second = $sorted( $all, false )[ count( $all ) - 2 ];
$marked = get_posts( [ 'post_type' => 'da_sapere', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_IN_EVIDENZA ] );
$user   = 0;
$post   = $_POST;
$check( count( $all ) > 12, 'almeno 13 norme di comportamento per la prova' );

try {
	array_map( fn( $id ) => delete_post_meta( $id, FORESTAS_META_IN_EVIDENZA ), $marked );

	// 1. Senza spunte: l'ordine di prima, nessun contenuto perso
	$check( $sorted( $all, false ) === $tab(), 'scheda senza spunte: per data, tutti' );
	$check( $sorted( $all, true ) === $page(), 'pagina della tipologia senza spunte: «Sempre in cima» e poi per data, tutti' );
	$archive = fn(): array => wp_list_pluck( forestas_griglia_query( [ 'quanti' => -1 ] + forestas_da_sapere_archive_grid() )->posts, 'ID' );
	$before  = $archive();

	// 2. Il più vecchio in evidenza: primo in tutte e due, anche davanti a un «Sempre in cima»
	update_post_meta( $oldest, FORESTAS_META_IN_EVIDENZA, '1' );
	$check( $oldest === $tab()[0] && count( $all ) === count( $tab() ), 'scheda: il contenuto in evidenza è il primo' );
	$check( $oldest === $page()[0] && count( $all ) === count( $page() ), 'pagina della tipologia: il contenuto in evidenza è il primo' );
	$check( $sorted( array_values( array_diff( $all, [ $oldest ] ) ), true ) === array_slice( $page(), 1 ), 'pagina della tipologia: gli altri nell\'ordine di prima' );

	// 3. Due in evidenza: prima il più recente. «Tutti i Da sapere» non cambia
	update_post_meta( $second, FORESTAS_META_IN_EVIDENZA, '1' );
	$check( [ $second, $oldest ] === array_slice( $tab(), 0, 2 ), 'scheda: fra due in evidenza prima il più recente' );
	$check( [ $second, $oldest ] === array_slice( $page(), 0, 2 ), 'pagina della tipologia: fra due in evidenza prima il più recente, non il «Sempre in cima»' );
	$check( $before === $archive(), '«Tutti i Da sapere»: resta per data' );

	// 4. Riquadro e salvataggio da editor
	require_once ABSPATH . 'wp-admin/includes/admin.php';
	do_action( 'add_meta_boxes_da_sapere', get_post( $oldest ) );
	$check( isset( $GLOBALS['wp_meta_boxes']['da_sapere']['side']['high']['forestas-in-evidenza'] ), 'riquadro «In evidenza» nella colonna laterale' );
	ob_start();
	forestas_riquadro_in_evidenza( get_post( $oldest ) );
	$box = (string) ob_get_clean();
	$check( false !== strpos( $box, 'Mostra per primo' ) && false !== strpos( $box, 'nella pagina Da sapere e in quella della sua categoria' ), 'riquadro: dice dove si vede l\'effetto' );
	$user = wp_insert_user( [ 'user_login' => 'prova-9214', 'user_pass' => wp_generate_password(), 'role' => 'editor' ] );
	wp_set_current_user( $user );
	$save = function ( array $fields ) use ( $oldest ) {
		$_POST = [ 'post_ID' => (string) $oldest, FORESTAS_RIQUADRO_NONCE => wp_create_nonce( FORESTAS_RIQUADRO_NONCE ) ] + $fields;
		forestas_riquadro_salva( $oldest );
	};
	$save( [ FORESTAS_META_IN_EVIDENZA . '_presente' => '1' ] );
	$check( '' === get_post_meta( $oldest, FORESTAS_META_IN_EVIDENZA, true ), 'salvataggio: spunta tolta' );
	$save( [ FORESTAS_META_IN_EVIDENZA . '_presente' => '1', FORESTAS_META_IN_EVIDENZA => '1', FORESTAS_META_COLLEGAMENTI . '_presente' => '1', FORESTAS_META_COLLEGAMENTI => [ 'titolo' => [ 'A' ], 'url' => [ 'https://example.test/' ] ] ] );
	$check( '1' === get_post_meta( $oldest, FORESTAS_META_IN_EVIDENZA, true ), 'salvataggio: spunta messa' );
	$check( ! metadata_exists( 'post', $oldest, FORESTAS_META_COLLEGAMENTI ), 'salvataggio: un «da sapere» non ha collegamenti' );
	$save( [] );
	$check( '1' === get_post_meta( $oldest, FORESTAS_META_IN_EVIDENZA, true ), 'riquadro non inviato (Modifica rapida): la spunta resta' );
} finally {
	$_POST = $post;
	wp_set_current_user( 0 );
	if ( $user ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $user );
	}
	array_map( fn( $id ) => delete_post_meta( $id, FORESTAS_META_IN_EVIDENZA ), [ $oldest, $second ] );
	array_map( fn( $id ) => update_post_meta( $id, FORESTAS_META_IN_EVIDENZA, '1' ), $marked );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

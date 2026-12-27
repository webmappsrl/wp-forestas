<?php
/**
 * Test (oc:9212): le categorie che reggono il sito per un redattore. Una news pubblicata sta sempre in News; le categorie lette
 * dalle pagine non si cancellano e «News» non cambia indirizzo. Su contenuti e categorie di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/site-terms.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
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

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};
$post_ids = [];
$cleanup  = function () use ( &$post_ids ) {
	$_POST = [];
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	$post_ids = [];
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);


require_once ABSPATH . 'wp-admin/includes/admin.php';
$editor = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$admin  = (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
do_action( 'wpml_switch_language', 'it' );
$news    = (int) get_option( 'default_category' );
$english = (int) apply_filters( 'wpml_object_id', $news, 'category', false, 'en-us' );
$term    = get_term( $news );
$before  = [ $news => $term, $english => get_term( $english ) ]; // WPML può portare le modifiche sull'altra lingua
$check( 'news' === $term->slug && $english && $english !== $news, 'premessa: News è la categoria predefinita e c\'è in inglese' );
$other = wp_insert_term( 'Prova fuori da News 9212', 'category' )['term_id'];
$child = wp_insert_term( 'Prova dentro News 9212', 'category', [ 'parent' => $news ] )['term_id'];
$used  = forestas_termine_drupal( 'tipologia_news:4734', 'category' );
$guide = forestas_termine_drupal( 'tipologia_da_sapere:4709', 'tipologia_da_sapere' );

try {
	wp_set_current_user( $editor );
	$insert = function ( string $status, array $categories ) use ( &$post_ids ): int {
		$id         = wp_insert_post( [ 'post_type' => 'post', 'post_status' => $status, 'post_title' => 'Prova 9212', 'post_content' => 'TESTO', 'post_category' => $categories ] );
		$post_ids[] = $id;
		return $id;
	};
	$categories = function ( int $id ): array {
		$ids = array_map( 'intval', wp_get_post_categories( $id ) );
		sort( $ids );
		return $ids;
	};
	$sorted = function ( int ...$ids ): array {
		sort( $ids );
		return $ids;
	};
	$check( $sorted( $news, $other ) === $categories( $insert( 'publish', [ $other ] ) ), 'news pubblicata fuori da News: ci torna, e tiene l\'altra categoria' );
	// Solo in una sottocategoria uscirebbe dal sito il giorno in cui quella si sposta o si cancella
	$check( $sorted( $news, $child ) === $categories( $insert( 'publish', [ $child ] ) ), 'news in una sottocategoria: riceve anche News' );
	$check( [ $news ] === $categories( $insert( 'publish', [ $news ] ) ), 'news in News: resta com\'è' );
	$draft = $insert( 'draft', [ $other ] );
	$check( [ $other ] === $categories( $draft ), 'bozza: resta com\'è' );
	wp_publish_post( $draft );
	$check( $sorted( $news, $other ) === $categories( $draft ), 'bozza pubblicata: entra in News' );
	wp_set_current_user( $admin );
	$check( [ $other ] === $categories( $insert( 'publish', [ $other ] ) ), 'amministratore: sceglie lui' );

	// Categorie lette dalle pagine
	$check( $used && $guide, 'premessa: ci sono le categorie lette dalle pagine' );
	foreach ( [ 'News' => $news, 'News inglese' => $english, 'Attività/comunicazione' => $used->term_id, 'Come organizzare l\'escursione' => $guide->term_id ] as $name => $id ) {
		$check( ! user_can( $editor, 'delete_term', $id ), "{$name}: un redattore non la cancella" );
		$check( user_can( $editor, 'edit_term', $id ), "{$name}: un redattore la modifica" );
	}
	$check( user_can( $editor, 'delete_term', $other ) && user_can( $editor, 'delete_term', $child ), 'le altre categorie si cancellano come prima' );
	$check( user_can( $admin, 'delete_term', $used->term_id ), 'amministratore: può cancellarle' );

	// L'indirizzo di News
	wp_set_current_user( $editor );
	wp_update_term( $news, 'category', [ 'slug' => 'altro-9212', 'parent' => $other ] );
	clean_term_cache( $news, 'category' );
	$check( 'news' === get_term( $news )->slug && 0 === get_term( $news )->parent, 'News, redattore: indirizzo e posto restano' );
	wp_update_term( $child, 'category', [ 'slug' => 'altro-9212' ] );
	$check( 'altro-9212' === get_term( $child )->slug, 'le altre categorie cambiano indirizzo' );
} finally {
	global $wpdb;
	foreach ( $before as $id => $old ) {
		$wpdb->update( $wpdb->terms, [ 'slug' => $old->slug, 'name' => $old->name ], [ 'term_id' => $id ] );
		$wpdb->update( $wpdb->term_taxonomy, [ 'parent' => $old->parent ], [ 'term_id' => $id ] );
	}
	wp_set_current_user( $admin );
	wp_delete_term( $child, 'category' );
	wp_delete_term( $other, 'category' );
	clean_term_cache( array_keys( $before ), 'category' );
}

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

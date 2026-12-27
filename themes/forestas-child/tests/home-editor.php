<?php
/**
 * Test (oc:9212): sulla Home un redattore non vede l'editor con lo shortcode, non lo può cambiare in nessun modo e non può
 * cestinare la pagina; l'amministratore lavora come prima. Usa le due Home vere e le rimette com'erano.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/home-editor.php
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
global $wpdb;
$editor = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$admin  = (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$home   = forestas_home_main_id();
$homes  = [ 'Home italiana' => $home, 'Home inglese' => (int) apply_filters( 'wpml_object_id', $home, 'page', false, 'en-us' ) ];
$check( $home && $homes['Home inglese'] && $home !== $homes['Home inglese'], 'premessa: la Home c\'è nelle due lingue' );
$other      = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Prova non Home', 'post_content' => 'TESTO' ] );
$post_ids[] = $other;

// Stato di prima delle due Home: contenuto, meta e revisioni, da rimettere
$before = [];
foreach ( $homes as $id ) {
	$before[ $id ] = [
		'post'      => $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A ),
		'title'     => get_post_meta( $id, '_forestas_home_map_title', true ),
		'revisions' => array_keys( wp_get_post_revisions( $id ) ),
		// Stato della traduzione, che WPML ricalcola a ogni salvataggio
		'status'    => $wpdb->get_row( $wpdb->prepare( "SELECT s.* FROM {$wpdb->prefix}icl_translation_status s JOIN {$wpdb->prefix}icl_translations t ON t.translation_id = s.translation_id WHERE t.element_id = %d AND t.element_type = 'post_page'", $id ), ARRAY_A ),
	];
}
$restore = function () use ( $before, $wpdb ) {
	foreach ( $before as $id => $old ) {
		$wpdb->update( $wpdb->posts, $old['post'], [ 'ID' => $id ] );
		$old['status'] && $wpdb->replace( "{$wpdb->prefix}icl_translation_status", $old['status'] );
		'' === $old['title'] ? delete_post_meta( $id, '_forestas_home_map_title' ) : update_post_meta( $id, '_forestas_home_map_title', wp_slash( $old['title'] ) );
		clean_post_cache( $id );
		foreach ( array_diff( array_keys( wp_get_post_revisions( $id ) ), $old['revisions'] ) as $revision ) {
			wp_delete_post_revision( $revision );
		}
	}
};
// Apre la schermata di modifica: [ editor presente, testo stampato dopo il titolo ]
$open = function ( int $id ): array {
	$_GET = [ 'post' => (string) $id, 'action' => 'edit' ];
	forestas_site_page_screen();
	$_GET = [];
	ob_start();
	do_action( 'edit_form_after_title', get_post( $id ) );
	$html = (string) ob_get_clean();
	$has  = post_type_supports( 'page', 'editor' );
	add_post_type_support( 'page', 'editor' );
	remove_action( 'edit_form_after_title', 'forestas_site_page_notice' );
	return [ $has, $html ];
};
// Stato, password e data: ciò che decide se la Home si vede
$shown  = fn( int $id ): array => $wpdb->get_row( $wpdb->prepare( "SELECT post_status, post_password, post_date FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A );
$future = [ 'post_status' => 'future', 'post_date' => '2099-01-01 10:00:00', 'post_date_gmt' => '2099-01-01 09:00:00', 'edit_date' => true ];
$hides  = [ 'in bozza' => [ 'post_status' => 'draft' ], 'privata' => [ 'post_status' => 'private' ], 'in attesa' => [ 'post_status' => 'pending' ], 'con password' => [ 'post_password' => 'prova' ], 'programmata' => $future ];
$content = fn( int $id ): string => (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id ) );

try {
	wp_set_current_user( $editor );
	foreach ( $homes as $name => $id ) {
		[ $has, $html ] = $open( $id );
		$check( ! $has && str_contains( $html, 'I testi della home si cambiano nel riquadro qui sotto' ), "{$name}, redattore: niente editor, c'è la frase" );
		$check( 1 === preg_match( '#<textarea[^>]*id="content"[^>]*name="content"[^>]*hidden[^>]*>(.*?)</textarea>#s', $html, $found ) && $before[ $id ]['post']['post_content'] === html_entity_decode( $found[1], ENT_QUOTES, 'UTF-8' ), "{$name}, redattore: il contenuto parte lo stesso, nascosto" );
		foreach ( [ 'vuoto' => [ 'post_content' => '' ], 'cambiato' => [ 'post_content' => 'ALTRO' ], 'assente' => [] ] as $what => $fields ) {
			wp_update_post( [ 'ID' => $id ] + $fields );
			$check( $before[ $id ]['post']['post_content'] === $content( $id ), "{$name}, redattore: salvataggio con contenuto {$what}" );
		}
	}
	// Una Home pubblicata resta visibile a tutti
	foreach ( $homes as $name => $id ) {
		$public = array_intersect_key( $before[ $id ]['post'], $shown( $id ) );
		foreach ( $hides as $what => $fields ) {
			wp_update_post( [ 'ID' => $id ] + $fields );
			$check( 'publish' === $public['post_status'] && $public == $shown( $id ), "{$name}, redattore: non la mette {$what}" ); // phpcs:ignore Universal.Operators.StrictComparisons -- stesse chiavi, in un altro ordine
		}
		$open( $id );
		$check( false !== has_action( 'admin_head', 'forestas_site_page_hide_status' ), "{$name}, redattore: i comandi per nasconderla non si vedono" );
		remove_action( 'admin_head', 'forestas_site_page_hide_status' );
	}
	// Se l'ha tolta un amministratore, un redattore può solo rimetterla: programmandola o dandole una password WPML porterebbe
	// data e password anche sull'altra lingua, che è ancora pubblicata
	$wpdb->update( $wpdb->posts, [ 'post_status' => 'draft' ], [ 'ID' => $home ] );
	clean_post_cache( $home );
	$english = $shown( $homes['Home inglese'] );
	foreach ( [ 'programmata' => $future, 'con password' => [ 'post_password' => 'prova' ], 'privata' => [ 'post_status' => 'private' ] ] as $what => $fields ) {
		wp_update_post( [ 'ID' => $home ] + $fields );
		$check( 'draft' === $shown( $home )['post_status'] && '' === $shown( $home )['post_password'], "Home in bozza, redattore: non la mette {$what}" );
		$check( $english === $shown( $homes['Home inglese'] ), "Home in bozza, redattore: {$what}, la Home inglese non cambia" );
	}
	wp_update_post( [ 'ID' => $home, 'post_status' => 'publish' ] );
	$check( 'publish' === $shown( $home )['post_status'], 'Home in bozza, redattore: la ripubblica' );

	// Ripristino: tornano i testi della home, lo shortcode resta
	wp_set_current_user( 0 );
	$wpdb->update( $wpdb->posts, [ 'post_content' => 'VECCHIO CONTENUTO' ], [ 'ID' => $home ] );
	clean_post_cache( $home );
	update_post_meta( $home, '_forestas_home_map_title', 'Titolo vecchio' );
	$old_revision = _wp_put_post_revision( $home );
	forestas_revision_in_progress( $home, 0 ); // fine della richiesta che l'ha creata
	$wpdb->update( $wpdb->posts, [ 'post_content' => $before[ $home ]['post']['post_content'] ], [ 'ID' => $home ] );
	clean_post_cache( $home );
	update_post_meta( $home, '_forestas_home_map_title', 'Titolo nuovo' );
	wp_set_current_user( $editor );
	wp_restore_post_revision( $old_revision );
	$check( $before[ $home ]['post']['post_content'] === $content( $home ), 'redattore, ripristino: lo shortcode resta' );
	$check( 'Titolo vecchio' === get_post_meta( $home, '_forestas_home_map_title', true ), 'redattore, ripristino: tornano i testi della home' );

	foreach ( [ 'it', 'en-us', 'all' ] as $lang ) {
		do_action( 'wpml_switch_language', $lang );
		foreach ( $homes as $name => $id ) {
			$check( ! user_can( $editor, 'delete_post', $id ) && ! user_can( $editor, 'delete_page', $id ), "{$name}, pannello «{$lang}»: un redattore non la cestina" );
			$check( user_can( $editor, 'edit_post', $id ), "{$name}, pannello «{$lang}»: un redattore la modifica" );
		}
		$check( user_can( $editor, 'delete_post', $other ), "un'altra pagina, pannello «{$lang}»: si cestina come prima" );
	}
	do_action( 'wpml_switch_language', 'it' );

	[ $has, $html ] = $open( $other );
	$check( $has && ! str_contains( $html, 'I testi della home' ), 'un\'altra pagina: editor come prima' );
	wp_update_post( [ 'ID' => $other, 'post_content' => 'CAMBIATO' ] );
	$check( 'CAMBIATO' === $content( $other ), 'un\'altra pagina: il testo si cambia' );
	wp_update_post( [ 'ID' => $other, 'post_status' => 'draft' ] );
	$check( 'draft' === $shown( $other )['post_status'], 'un\'altra pagina: si mette in bozza come prima' );

	wp_set_current_user( $admin );
	foreach ( $homes as $name => $id ) {
		[ $has, $html ] = $open( $id );
		$check( $has && ! str_contains( $html, 'I testi della home' ) && ! has_action( 'admin_head', 'forestas_site_page_hide_status' ), "{$name}, amministratore: editor e comandi come prima" );
		wp_update_post( [ 'ID' => $id, 'post_content' => 'PROVA AMMINISTRATORE' ] );
		$check( 'PROVA AMMINISTRATORE' === $content( $id ), "{$name}, amministratore: contenuto modificabile" );
		wp_update_post( [ 'ID' => $id, 'post_status' => 'draft' ] );
		$check( 'draft' === $shown( $id )['post_status'], "{$name}, amministratore: può metterla in bozza" );
	}
	// Script da riga di comando, senza utente
	wp_set_current_user( 0 );
	wp_update_post( [ 'ID' => $home, 'post_content' => 'DA SCRIPT' ] );
	$check( 'DA SCRIPT' === $content( $home ), 'gli script senza utente scrivono come prima' );
} finally {
	wp_set_current_user( 0 );
	$restore();
}
foreach ( $before as $id => $old ) {
	$check( $old['post'] === $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A ), "il test rimette la Home {$id} com'era" );
}

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

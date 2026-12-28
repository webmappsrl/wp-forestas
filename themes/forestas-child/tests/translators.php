<?php
/**
 * Test (oc:9212): ogni redattore può tradurre in WPML senza che un amministratore lo imposti, e chi cambia ruolo non può
 * più. Su utenti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/translators.php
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
$user_ids = [];
$create   = function ( string $role ) use ( &$user_ids ): WP_User {
	$id = wp_insert_user( [ 'user_login' => 'test-oc9212-' . $role . '-' . getmypid() . '-' . count( $user_ids ), 'user_pass' => wp_generate_password( 24 ), 'role' => $role ] );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$user_ids[] = $id;
	return new WP_User( $id );
};
$state = fn( int $id ): array => [ ( new WP_User( $id ) )->has_cap( 'translate' ), get_user_meta( $id, $wpdb->prefix . 'language_pairs', true ) ];
$pairs = [ 'it' => [ 'en-us' => 1 ], 'en-us' => [ 'it' => 1 ] ];
$writes = 0;
add_filter(
	'update_user_metadata',
	function ( $value ) use ( &$writes ) {
		++$writes;
		return $value;
	}
);

try {
	$editor = $create( 'editor' );
	$check( [ false, '' ] === $state( $editor->ID ), 'premessa: un redattore nuovo non può tradurre' );
	forestas_ensure_translator( $editor );
	$check( $editor->has_cap( 'translate' ), 'redattore nuovo: può tradurre già in questa pagina' );
	$check( true === $state( $editor->ID )[0] && $pairs == $state( $editor->ID )[1], 'redattore nuovo: capacità e coppie di lingue' ); // phpcs:ignore Universal.Operators.StrictComparisons -- l'ordine delle lingue non conta
	$writes = 0;
	forestas_ensure_translator( $editor );
	$check( 0 === $writes, 'seconda volta: nessuna scrittura' );
	wpml_tm_load_status_display_filter(); // registra i filtri di WPML sui traduttori
	$check( true === apply_filters( 'wpml_is_translator', false, $editor->ID, [ 'lang_from' => 'it', 'lang_to' => 'en-us' ] ), 'per WPML è un traduttore dall\'italiano all\'inglese' );

	// Tolto dai traduttori nelle pagine di WPML: conta il ruolo
	$editor->remove_cap( 'translate' );
	forestas_ensure_translator( $editor );
	$check( true === $state( $editor->ID )[0], 'capacità tolta a mano: torna' );
	delete_user_meta( $editor->ID, $wpdb->prefix . 'language_pairs' );
	forestas_ensure_translator( $editor );
	$check( $pairs == $state( $editor->ID )[1], 'coppie tolte a mano: tornano' ); // phpcs:ignore Universal.Operators.StrictComparisons

	$editor->set_role( 'author' );
	$check( [ false, '' ] === $state( $editor->ID ), 'redattore che diventa autore: non può più' );
	forestas_ensure_translator( new WP_User( $editor->ID ) );
	$check( [ false, '' ] === $state( $editor->ID ), 'autore: non cambia niente' );
	$editor->set_role( 'editor' );
	forestas_ensure_translator( new WP_User( $editor->ID ) );
	$check( true === $state( $editor->ID )[0], 'chi torna redattore può di nuovo' );

	$admin = get_users( [ 'role' => 'administrator', 'number' => 1 ] )[0];
	$old   = $state( $admin->ID );
	forestas_ensure_translator( $admin );
	$check( $old === $state( $admin->ID ), 'amministratore: non cambia niente' );

	// WPML spento
	$off = $create( 'editor' );
	add_filter( 'wpml_active_languages', '__return_empty_array', 999 );
	$writes = 0;
	forestas_ensure_translator( $off );
	remove_filter( 'wpml_active_languages', '__return_empty_array', 999 );
	$check( 0 === $writes && [ false, '' ] === $state( $off->ID ), 'WPML spento: nessuna scrittura' );
} finally {
	foreach ( $user_ids as $id ) {
		wp_delete_user( $id );
	}
}

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

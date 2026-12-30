<?php
/**
 * Test (oc:9264): il repo è pubblico, quindi chi ha modificato un contenuto e quando non devono finire in config/. Un redattore
 * salva la Home dal pannello, poi si lancia l'export vero: i file devono essere uguali a prima e senza nessun dato suo. La
 * prova al contrario mette apposta il suo nome utente in un campo della Home: il test deve accorgersene.
 * Si lancia con: wp eval-file /usr/local/lib/wp-forestas/tests/activity-export.php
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
if ( ! function_exists( 'forestas_activity_editor' ) ) {
	echo "FAIL: manca inc/content-activity.php\n";
	exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';

global $wpdb;
$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

const FORESTAS_TEST_EXPORT_FIELD = '_forestas_test_9264';

$home     = (int) get_option( 'page_on_front' );
$before   = $wpdb->get_row( $wpdb->prepare( "SELECT post_modified, post_modified_gmt FROM {$wpdb->posts} WHERE ID = %d", $home ), ARRAY_A );
$activity = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE post_id = %d', forestas_activity_table(), $home ), ARRAY_A );
$versions = array_keys( wp_get_post_revisions( $home ) );
$login    = 'prova9264redattrice';
$user_id  = wp_insert_user( [ 'user_login' => $login, 'user_pass' => wp_generate_password(), 'user_email' => 'indirizzo9264@example.test', 'display_name' => 'Nome Cognome 9264', 'role' => 'editor' ] );
$dir      = sys_get_temp_dir() . '/forestas-test-9264';

$cleanup = function () use ( $wpdb, $home, $before, $activity, $versions, $user_id, $dir ) {
	delete_post_meta( $home, FORESTAS_TEST_EXPORT_FIELD );
	foreach ( array_diff( array_keys( wp_get_post_revisions( $home ) ), $versions ) as $revision_id ) {
		wp_delete_post_revision( $revision_id );
	}
	$wpdb->update( $wpdb->posts, $before, [ 'ID' => $home ] );
	$wpdb->delete( forestas_activity_table(), [ 'post_id' => $home ] );
	if ( $activity ) {
		$wpdb->insert( forestas_activity_table(), $activity );
	}
	clean_post_cache( $home );
	is_int( $user_id ) && wp_delete_user( $user_id );
	array_map( 'unlink', glob( "{$dir}/*.json" ) ?: [] );
	is_dir( $dir ) && rmdir( $dir );
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Il contenuto dei file che l'export scriverebbe nel repo. In sola lettura non assegna chiavi: i file sono gli stessi
$export = function () use ( $dir ): array {
	putenv( "WPF_EXPORT_DIR={$dir}" );
	putenv( 'WPF_SOLA_LETTURA=1' );
	$result = WP_CLI::runcommand( 'eval-file ' . escapeshellarg( dirname( __DIR__ ) . '/export.php' ), [ 'launch' => true, 'return' => 'all', 'exit_error' => false ] );
	putenv( 'WPF_EXPORT_DIR' );
	putenv( 'WPF_SOLA_LETTURA' );
	if ( 0 !== $result->return_code ) {
		throw new RuntimeException( 'export non riuscito: ' . substr( $result->stderr, -300 ) );
	}
	$files = [];
	foreach ( glob( "{$dir}/*.json" ) as $file ) {
		$files[ basename( $file ) ] = (string) file_get_contents( $file );
	}
	return $files;
};
$personal = [ $login, 'indirizzo9264', 'Nome Cognome 9264', 'forestas_content_activity' ];
$leaks    = fn( array $files ): array => array_values( array_filter( $personal, fn( string $value ): bool => str_contains( implode( "\n", $files ), $value ) ) );

$clean = $export();
$check( isset( $clean['post.json'] ) && str_contains( $clean['post.json'], '"_wp_page_template"' ), 'premessa: l\'export contiene i campi delle pagine' );

add_filter( 'forestas_activity_is_script', '__return_false' );
wp_set_current_user( $user_id );
$_POST = [ 'post_ID' => (string) $home, 'forestas_revision_note' => 'Nota 9264', FORESTAS_REVISION_NOTE_NONCE => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ) ];
wp_update_post( [ 'ID' => $home ] );
$_POST = [];
$check( $user_id === forestas_activity_editor( get_post( $home ) ), 'premessa: la Home risulta modificata dal redattore' );

$after = $export();
$check( [] === $leaks( $after ), 'nessun dato del redattore nei file: ' . implode( ', ', $leaks( $after ) ) );
$check( ! str_contains( implode( "\n", $after ), 'Nota 9264' ), 'nessuna nota nei file' );
$check( $clean === $after, 'i file sono uguali a prima del salvataggio' );

update_post_meta( $home, FORESTAS_TEST_EXPORT_FIELD, $login );
$check( [ $login ] === $leaks( $export() ), 'prova al contrario: un dato messo in un campo della Home si trova' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

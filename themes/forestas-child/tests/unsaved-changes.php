<?php
/**
 * Test (oc:9212): l'avviso «modifiche non salvate» c'è in ogni schermata del pannello con un «Salva», nella lingua di chi scrive,
 * e gli accordion usano quello. Il confronto dei campi si prova con tests/js/unsaved-changes.test.cjs. Non scrive niente.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/unsaved-changes.php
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
set_exception_handler(
	function ( Throwable $e ) {
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

require_once ABSPATH . 'wp-admin/includes/admin.php';
$editor = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
wp_set_current_user( $editor );
$handle = 'forestas-unsaved-changes';

// Gli indirizzi delle due pagine nostre li decide WordPress dal menu: si leggono da lì
do_action( 'admin_menu', '' );
$footer = (string) get_plugin_page_hookname( FORESTAS_FOOTER_PAGE, '' );
$counts = (string) get_plugin_page_hookname( FORESTAS_TAB_COUNTS_PAGE, 'edit.php?post_type=da_sapere' );
$check( has_action( $footer ) && has_action( $counts ), 'pagine del pannello: ' . $footer . ', ' . $counts );

// 1. Dove c'è un modulo da salvare, e non negli elenchi, che salvano da soli
$loads = function ( string $hook ) use ( $handle ): bool {
	wp_dequeue_script( $handle );
	wp_deregister_script( $handle );
	set_current_screen( $hook );
	do_action( 'admin_enqueue_scripts', $hook );
	return wp_script_is( $handle );
};
foreach ( [ 'post.php', 'post-new.php', 'term.php', $footer, $counts ] as $hook ) {
	$check( $loads( $hook ), 'avviso assente in ' . $hook );
}
foreach ( [ 'edit.php', 'edit-tags.php', 'index.php', 'upload.php' ] as $hook ) {
	$check( ! $loads( $hook ), 'avviso di troppo in ' . $hook );
}

// 2. I moduli delle nostre pagine hanno la classe che lo script cerca
$script = (string) file_get_contents( get_stylesheet_directory() . '/assets/js/unsaved-changes.js' );
$check( str_contains( $script, 'form.' . FORESTAS_PANEL_FORM_CLASS ), 'lo script cerca un\'altra classe' );
foreach ( [ 'footer' => 'forestas_footer_page', 'schede' => 'forestas_tab_counts_page' ] as $name => $page ) {
	ob_start();
	$page();
	$check( 1 === preg_match( '#<form [^>]*class="[^"]*\b' . preg_quote( FORESTAS_PANEL_FORM_CLASS, '#' ) . '\b#', (string) ob_get_clean() ), $name . ': modulo senza la classe' );
}

// 3. Testi nella lingua del contenuto aperto, come gli altri testi del child
foreach ( [ 'it' => [ 'Modifiche non ancora salvate', 'se apri adesso la traduzione, si perdono' ], 'en-us' => [ 'Changes not saved yet', 'if you open the translation now, they are lost' ] ] as $language => $expected ) {
	do_action( 'wpml_switch_language', $language );
	$loads( 'post.php' );
	$texts = implode( '', array_filter( (array) wp_scripts()->get_data( $handle, 'before' ) ) );
	do_action( 'wpml_switch_language', null );
	foreach ( $expected as $text ) {
		$check( str_contains( $texts, $text ), $language . ': manca «' . $text . '»' );
	}
}

// 4. Un avviso solo: gli accordion partono dopo e non ne hanno uno loro
$post = get_posts( [ 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1 ] )[0];
$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
$loads( 'post.php' );
$accordion = wp_scripts()->registered['forestas-accordion-admin'] ?? null;
$check( $accordion && in_array( $handle, $accordion->deps, true ), 'accordion: lo script dell\'avviso non parte prima' );
$check( ! str_contains( (string) file_get_contents( get_stylesheet_directory() . '/assets/js/accordion-admin.js' ), 'beforeunload' ), 'accordion: un secondo avviso' );

echo $failures ? 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

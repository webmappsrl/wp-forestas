<?php
/**
 * Test (oc:9152): i comandi tolti a tutti dall'editor, per un editor e per un amministratore. «Citazione» non è né nella
 * scheda «Visuale» né in «Codice»; gli altri tasti, «more» («Leggi tutto») compreso, restano uguali e nello stesso
 * ordine, e il menu dei formati, «Titolo 1» compreso, è quello di WordPress. La spunta di WordPress «in evidenza nella
 * pagina iniziale» è nascosta nelle schermate che la stampano, e «Link personalizzato» di Impreza nei dettagli di un
 * media. Legge le impostazioni che wp_editor() prepara davvero,
 * con i filtri di tema e plugin, e le confronta con le stesse senza i filtri del child.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-buttons.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Non scrive nel database: gli utenti sono solo in memoria.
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

foreach ( [ 'forestas_remove_editor_buttons', 'forestas_remove_quicktags', 'forestas_hide_sticky_option' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

require_once ABSPATH . WPINC . '/class-wp-editor.php';
// Da WP-CLI non c'è un browser: senza, WordPress non prepara la scheda «Visuale»
add_filter( 'user_can_richedit', '__return_true' );

// Tasti delle due schede e formati come li riceve il browser: [ 'visual' => [...], 'text' => [...], 'formats' => [...] ]
$buttons = function (): array {
	static $n = 0;
	$id       = 'prova9152' . ++$n;
	ob_start();
	wp_editor( '', $id );
	ob_end_clean();
	$settings = [];
	foreach ( [ 'mce_settings', 'qt_settings' ] as $name ) {
		$property = new ReflectionProperty( '_WP_Editors', $name );
		$property->setAccessible( true );
		$settings[ $name ] = $property->getValue()[ $id ] ?? [];
	}
	return [
		'visual' => explode( ',', (string) ( $settings['mce_settings']['toolbar1'] ?? '' ) ),
		'text'   => explode( ',', (string) ( $settings['qt_settings']['buttons'] ?? '' ) ),
		'formats' => array_filter( explode( ';', (string) ( $settings['mce_settings']['block_formats'] ?? '' ) ) ),
	];
};

$previous_user = wp_get_current_user();
foreach ( [ 'editor', 'administrator' ] as $role ) {
	$user          = new WP_User();
	$user->ID      = PHP_INT_MAX;
	$user->caps    = [ $role => true ];
	$user->roles   = [ $role ];
	$user->allcaps = get_role( $role )->capabilities;
	$GLOBALS['current_user'] = $user;

	$now = $buttons();
	remove_filter( 'mce_buttons', 'forestas_remove_editor_buttons', 100 );
	remove_filter( 'quicktags_settings', 'forestas_remove_quicktags', 100 );
	$core = $buttons();
	add_filter( 'mce_buttons', 'forestas_remove_editor_buttons', 100 );
	add_filter( 'quicktags_settings', 'forestas_remove_quicktags', 100 );

	$check( in_array( 'blockquote', $core['visual'], true ) && in_array( 'block', $core['text'], true ), "{$role}: senza i filtri del child WordPress mette «Citazione»" );
	$check( ! in_array( 'blockquote', $now['visual'], true ), "{$role}: niente «Citazione» nella scheda Visuale" );
	$check( ! in_array( 'block', $now['text'], true ), "{$role}: niente «Citazione» nella scheda Codice" );
	$check( in_array( 'wp_more', $now['visual'], true ) && in_array( 'more', $now['text'], true ), "{$role}: «more» resta nelle due schede" );
	$check( array_values( array_diff( $core['visual'], [ 'blockquote' ] ) ) === $now['visual'], "{$role}: altri tasti della scheda Visuale invariati" );
	$check( array_values( array_diff( $core['text'], [ 'block' ] ) ) === $now['text'], "{$role}: altri tasti della scheda Codice invariati" );
	// Nessun elenco imposto: vale quello di TinyMCE, con «Titolo 1»
	$check( [] === $now['formats'], "{$role}: menu dei formati di WordPress, con «Titolo 1»" );
}
$GLOBALS['current_user'] = $previous_user;

// Spunta di WordPress: il CSS sta nelle tre schermate che la stampano, e il campo resta nel modulo
foreach ( [ 'post.php', 'post-new.php', 'edit.php' ] as $screen ) {
	$check( false !== has_action( "admin_head-{$screen}", 'forestas_hide_sticky_option' ), "spunta «in evidenza nella pagina iniziale» nascosta in {$screen}" );
}

// «Link personalizzato» di Impreza nei dettagli di un media: nascosto ovunque si apra la libreria, le opzioni della
// galleria che Impreza stampa con la stessa funzione restano
ob_start();
do_action( 'print_media_templates' );
$templates = (string) ob_get_clean();
$check( str_contains( $templates, 'class="setting" data-setting="us_attachment_link"' ), 'Impreza mette il campo «Link personalizzato» nei dettagli di un media' );
$check( str_contains( $templates, '.setting[data-setting="us_attachment_link"] { display: none !important; }' ), 'dettagli di un media: «Link personalizzato» nascosto' );
$check( str_contains( $templates, 'tmpl-us-custom-gallery-setting' ), 'opzioni della galleria invariate' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

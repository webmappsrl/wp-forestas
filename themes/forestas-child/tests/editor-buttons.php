<?php
/**
 * Test (oc:9152, oc:9212): i comandi tolti a tutti dall'editor, per un editor e per un amministratore. «Citazione», «Leggi
 * tutto», «Linea orizzontale» e «Colore testo» non sono né nella scheda «Visuale» né in «Codice»; «Incolla come testo» è
 * nella prima riga; gli altri tasti restano uguali e nello stesso ordine; il menu dei formati non ha «Titolo 1» e
 * «Preformattato». La spunta di WordPress «in evidenza nella pagina iniziale» è nascosta nelle schermate che la stampano,
 * e «Link personalizzato» di Impreza nei dettagli di un media. Legge le impostazioni che wp_editor() prepara davvero, con
 * i filtri di tema e plugin, e le confronta con le stesse senza i filtri del child.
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

foreach ( [ 'forestas_remove_editor_buttons', 'forestas_remove_editor_buttons_row2', 'forestas_editor_formats', 'forestas_remove_quicktags', 'forestas_hide_sticky_option' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

require_once ABSPATH . WPINC . '/class-wp-editor.php';
// Da WP-CLI non c'è un browser: senza, WordPress non prepara la scheda «Visuale»
add_filter( 'user_can_richedit', '__return_true' );

// Tasti delle due righe di «Visuale», di «Codice» e formati come li riceve il browser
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
		'visual'  => explode( ',', (string) ( $settings['mce_settings']['toolbar1'] ?? '' ) ),
		'visual2' => explode( ',', (string) ( $settings['mce_settings']['toolbar2'] ?? '' ) ),
		'text'    => explode( ',', (string) ( $settings['qt_settings']['buttons'] ?? '' ) ),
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

	$now     = $buttons();
	$filters = [
		[ 'mce_buttons', 'forestas_remove_editor_buttons' ],
		[ 'mce_buttons_2', 'forestas_remove_editor_buttons_row2' ],
		[ 'tiny_mce_before_init', 'forestas_editor_formats' ],
		[ 'quicktags_settings', 'forestas_remove_quicktags' ],
	];
	foreach ( $filters as [ $hook, $function ] ) {
		$check( remove_filter( $hook, $function, 100 ), "{$role}: {$function} è su {$hook}" );
	}
	$core = $buttons();
	foreach ( $filters as [ $hook, $function ] ) {
		add_filter( $hook, $function, 100 );
	}

	$removed_visual  = [ 'blockquote', 'wp_more' ];
	$removed_visual2 = [ 'hr', 'forecolor', 'pastetext' ];
	$removed_text    = [ 'block', 'more' ];
	$check( ! array_diff( $removed_visual, $core['visual'] ) && ! array_diff( $removed_visual2, $core['visual2'] ) && ! array_diff( $removed_text, $core['text'] ), "{$role}: senza i filtri del child WordPress mette i tasti tolti" );
	foreach ( [ 'blockquote', 'wp_more', 'hr', 'forecolor' ] as $button ) {
		$check( ! in_array( $button, [ ...$now['visual'], ...$now['visual2'] ], true ), "{$role}: niente {$button} nella scheda Visuale" );
	}
	$check( ! array_intersect( $removed_text, $now['text'] ), "{$role}: niente «Citazione» e «Leggi tutto» nella scheda Codice" );
	// «Incolla come testo» una volta sola, nella riga sempre visibile, dopo il link: il testo guida lo nomina
	$check( [ 'pastetext' ] === array_values( array_intersect( [ ...$now['visual'], ...$now['visual2'] ], [ 'pastetext' ] ) ), "{$role}: «Incolla come testo» una volta sola" );
	$check( 'pastetext' === ( $now['visual'][ (int) array_search( 'link', $now['visual'], true ) + 1 ] ?? '' ), "{$role}: «Incolla come testo» nella prima riga, dopo il link" );
	$check( array_values( array_diff( $core['visual'], $removed_visual ) ) === array_values( array_diff( $now['visual'], [ 'pastetext' ] ) ), "{$role}: altri tasti della prima riga invariati" );
	$check( array_values( array_diff( $core['visual2'], $removed_visual2 ) ) === $now['visual2'], "{$role}: altri tasti della seconda riga invariati" );
	$check( array_values( array_diff( $core['text'], $removed_text ) ) === $now['text'], "{$role}: altri tasti della scheda Codice invariati" );
	$check( [ 'Paragraph=p', 'Heading 2=h2', 'Heading 3=h3', 'Heading 4=h4', 'Heading 5=h5', 'Heading 6=h6' ] === array_values( $now['formats'] ), "{$role}: formati senza «Titolo 1» e «Preformattato»" );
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

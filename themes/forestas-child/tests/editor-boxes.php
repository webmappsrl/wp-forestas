<?php
/**
 * Test (oc:9152): riquadri dell'editor di articoli e pagine nascosti a chi non amministra il sito.
 * - a un editor mancano Formato (solo articoli), Layout pagina e Impostazioni aggiuntive di Impreza, Discussione,
 *   Commenti, Trackback (solo articoli), Campi personalizzati e Slug, in qualunque colonna siano registrati;
 * - restano pubblicazione, WPML, categorie e tag, immagine, riassunto, revisioni, SEO di Impreza, attributi della
 *   pagina, Autore e i riquadri del child;
 * - eventi, «da sapere» e slide: mancano Slug e Layout pagina (non nelle slide); i Tag dei «da sapere» ci sono (oc:9214);
 * - a un editor manca il menu «Strumenti»; la voce «Tag» di «Da sapere» e il suo campo in «Modifica rapida» ci sono;
 * - un amministratore li vede tutti;
 * - la funzione si aggancia ad `add_meta_boxes` dopo Impreza (priorità 10).
 * I riquadri si registrano qui con gli stessi id, come fanno WordPress, Impreza e WPML nella schermata di modifica.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-boxes.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella l'utente editor di prova.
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

if ( ! function_exists( 'forestas_hide_editor_boxes' ) ) {
	echo "FAIL: forestas_hide_editor_boxes non esiste\n";
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/admin.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

// Colonna in cui li registrano WordPress e Impreza; la funzione deve toglierli da qualunque colonna
$hidden = [
	'post' => [ 'formatdiv' => 'side', 'us_page_settings' => 'side', 'us_portfolio_settings' => 'normal', 'commentstatusdiv' => 'normal', 'commentsdiv' => 'normal', 'trackbacksdiv' => 'normal', 'postcustom' => 'normal', 'slugdiv' => 'normal' ],
	'page' => [ 'us_page_settings' => 'side', 'us_portfolio_settings' => 'normal', 'commentstatusdiv' => 'normal', 'commentsdiv' => 'normal', 'postcustom' => 'normal', 'slugdiv' => 'advanced' ],
	'evento' => [ 'us_page_settings' => 'side', 'slugdiv' => 'normal' ],
	'da_sapere' => [ 'us_page_settings' => 'side', 'slugdiv' => 'normal' ],
	'slide' => [ 'slugdiv' => 'normal' ],
];
$kept   = [
	'post' => [ 'submitdiv', 'icl_div', 'categorydiv', 'tagsdiv-post_tag', 'postimagediv', 'postexcerpt', 'revisionsdiv', 'authordiv', 'us_seo_settings', 'forestas-in-evidenza', 'forestas-riquadro-pagina' ],
	'page' => [ 'submitdiv', 'icl_div', 'pageparentdiv', 'postimagediv', 'postexcerpt', 'revisionsdiv', 'authordiv', 'us_seo_settings', 'forestas-riquadro-pagina', 'forestas-aspetto' ],
	'evento' => [ 'submitdiv', 'icl_div', 'tagsdiv-post_tag', 'postimagediv', 'postexcerpt', 'us_seo_settings', 'forestas-evento', 'forestas-in-evidenza', 'forestas-riquadro-pagina' ],
	'da_sapere' => [ 'submitdiv', 'icl_div', 'tipologia_da_saperediv', 'tagsdiv-post_tag', 'postimagediv', 'postexcerpt', 'us_seo_settings', 'forestas-in-evidenza', 'forestas-riquadro-pagina' ],
	'slide' => [ 'submitdiv', 'icl_div', 'pageparentdiv', 'postimagediv' ],
];
// Riquadri della schermata di modifica di $post_type registrati come nel pannello, poi gli hook di add_meta_boxes
$screen_boxes = function ( string $post_type ) use ( $hidden, $kept ): array {
	$GLOBALS['wp_meta_boxes'] = [];
	set_current_screen( $post_type );
	$register = function () use ( $post_type, $hidden, $kept ) {
		foreach ( ( $hidden[ $post_type ] ?? [] ) + array_fill_keys( $kept[ $post_type ], 'side' ) as $id => $context ) {
			add_meta_box( $id, $id, '__return_null', null, $context );
		}
	};
	add_action( 'add_meta_boxes', $register, 10 );
	do_action( 'add_meta_boxes', $post_type, new WP_Post( (object) [ 'ID' => 0, 'post_type' => $post_type ] ) );
	remove_action( 'add_meta_boxes', $register, 10 );
	$present = [];
	foreach ( (array) ( $GLOBALS['wp_meta_boxes'][ $post_type ] ?? [] ) as $priorities ) {
		foreach ( $priorities as $boxes ) {
			foreach ( $boxes as $id => $box ) {
				if ( false !== $box ) {
					$present[ $id ] = true;
				}
			}
		}
	}
	return array_keys( $present );
};

$previous_user = get_current_user_id();
$editor_id     = 0;
$cleanup       = function () use ( &$editor_id, $previous_user ) {
	wp_set_current_user( $previous_user );
	if ( $editor_id ) {
		wp_delete_user( $editor_id );
		$editor_id = 0;
	}
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

try {
	$editor_id = wp_insert_user(
		[
			'user_login' => 'test-oc9152-editor-' . getmypid(),
			'user_pass'  => wp_generate_password( 24 ),
			'role'       => 'editor',
		]
	);
	$check( is_int( $editor_id ) && $editor_id > 0, 'utente editor di prova creato' );

	// Editor: i riquadri dell'elenco spariscono, gli altri restano
	wp_set_current_user( (int) $editor_id );
	foreach ( array_keys( $hidden ) as $post_type ) {
		$present = $screen_boxes( $post_type );
		$check( [] === array_values( array_intersect( array_keys( $hidden[ $post_type ] ), $present ) ), "editor, {$post_type}: riquadri nascosti (" . implode( ', ', array_intersect( array_keys( $hidden[ $post_type ] ), $present ) ) . ')' );
		$check( [] === array_values( array_diff( $kept[ $post_type ], $present ) ), "editor, {$post_type}: riquadri che restano (" . implode( ', ', array_diff( $kept[ $post_type ], $present ) ) . ')' );
	}
	$check( false === has_action( 'add_meta_boxes', 'forestas_hide_editor_boxes' ) ? false : has_action( 'add_meta_boxes', 'forestas_hide_editor_boxes' ) > 10, 'agganciata ad add_meta_boxes dopo Impreza' );

	// Menu come li registra WordPress; «Tag» resta per eventi e «da sapere»
	$menus = function (): array {
		$GLOBALS['menu']    = [ 75 => [ 'Strumenti', 'edit_posts', 'tools.php' ], 10 => [ 'Media', 'upload_files', 'upload.php' ] ];
		$GLOBALS['submenu'] = [];
		foreach ( [ 'da_sapere', 'evento' ] as $type ) {
			$GLOBALS['submenu'][ "edit.php?post_type={$type}" ] = [ 15 => [ 'Tag', 'manage_categories', "edit-tags.php?taxonomy=post_tag&amp;post_type={$type}" ] ];
		}
		forestas_hide_editor_menus();
		return [ 'top' => array_column( $GLOBALS['menu'], 2 ), 'da_sapere' => count( $GLOBALS['submenu']['edit.php?post_type=da_sapere'] ), 'evento' => count( $GLOBALS['submenu']['edit.php?post_type=evento'] ) ];
	};
	$quick_edit = fn( string $type ): bool => (bool) apply_filters( 'quick_edit_show_taxonomy', true, 'post_tag', $type );
	$check( false !== has_action( 'admin_menu', 'forestas_hide_editor_menus' ), 'menu: funzione agganciata ad admin_menu' );
	$check( [ 'top' => [ 'upload.php' ], 'da_sapere' => 1, 'evento' => 1 ] === $menus(), 'editor: niente «Strumenti» nel menu, «Tag» di «Da sapere» c\'è' );
	$check( $quick_edit( 'da_sapere' ) && $quick_edit( 'evento' ) && $quick_edit( 'post' ), 'editor: «Tag» in «Modifica rapida» di tutti e tre' );

	// Amministratore: vede tutto
	$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
	wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
	foreach ( array_keys( $hidden ) as $post_type ) {
		$present = $screen_boxes( $post_type );
		$check( [] === array_values( array_diff( array_merge( array_keys( $hidden[ $post_type ] ), $kept[ $post_type ] ), $present ) ), "amministratore, {$post_type}: tutti i riquadri" );
	}
	$check( [ 'top' => [ 'tools.php', 'upload.php' ], 'da_sapere' => 1, 'evento' => 1 ] === $menus(), 'amministratore: menu invariato' );
	$check( $quick_edit( 'da_sapere' ), 'amministratore: «Tag» in «Modifica rapida»' );
} finally {
	$cleanup();
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

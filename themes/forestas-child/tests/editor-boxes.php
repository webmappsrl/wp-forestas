<?php
/**
 * Test (oc:9152): riquadri dell'editor di articoli e pagine nascosti a chi non amministra il sito.
 * - a un editor mancano Formato (solo articoli), Layout pagina e Impostazioni aggiuntive di Impreza, Discussione,
 *   Commenti, Trackback (solo articoli), Campi personalizzati, Slug e Autore (oc:9212), in qualunque colonna siano registrati;
 * - restano pubblicazione, WPML, categorie e tag, immagine, riassunto, revisioni, SEO di Impreza, attributi della
 *   pagina e i riquadri del child;
 * - eventi, «da sapere» e slide: mancano Slug e Layout pagina (non nelle slide); i Tag dei «da sapere» ci sono (oc:9214);
 * - a un editor manca il menu «Strumenti»; la voce «Tag» di «Da sapere» e il suo campo in «Modifica rapida» ci sono;
 * - nelle pagine «Riassunto» c'è solo dove il sito lo mostra; «Immagine in evidenza» sempre, serve ai link condivisi (oc:9212);
 * - «Priorità di traduzione» non è in «Modifica rapida» (oc:9212);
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
	'post' => [ 'authordiv' => 'normal', 'formatdiv' => 'side', 'us_page_settings' => 'side', 'us_portfolio_settings' => 'normal', 'commentstatusdiv' => 'normal', 'commentsdiv' => 'normal', 'trackbacksdiv' => 'normal', 'postcustom' => 'normal', 'slugdiv' => 'normal' ],
	'page' => [ 'us_page_settings' => 'side', 'us_portfolio_settings' => 'normal', 'commentstatusdiv' => 'normal', 'commentsdiv' => 'normal', 'postcustom' => 'normal', 'slugdiv' => 'advanced', 'authordiv' => 'normal' ],
	'evento' => [ 'us_page_settings' => 'side', 'slugdiv' => 'normal' ],
	'da_sapere' => [ 'us_page_settings' => 'side', 'slugdiv' => 'normal' ],
	'slide' => [ 'slugdiv' => 'normal' ],
];
$kept   = [
	'post' => [ 'submitdiv', 'icl_div', 'categorydiv', 'tagsdiv-post_tag', 'postimagediv', 'postexcerpt', 'revisionsdiv', 'us_seo_settings', 'forestas-in-evidenza', 'forestas-riquadro-pagina' ],
	'page' => [ 'submitdiv', 'icl_div', 'pageparentdiv', 'postimagediv', 'postexcerpt', 'revisionsdiv', 'us_seo_settings', 'forestas-riquadro-pagina', 'forestas-aspetto' ],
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
	do_action( 'add_meta_boxes', $post_type, new WP_Post( (object) [ 'ID' => 0, 'post_type' => $post_type, 'post_status' => 'auto-draft' ] ) );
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

$page_box_ids  = [ 'postimagediv', 'postexcerpt' ];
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

	$check( ! apply_filters( 'quick_edit_show_taxonomy', true, 'translation_priority', 'post' ), 'editor: niente «Priorità di traduzione» in «Modifica rapida»' );

	// Pagine vere: il riassunto solo dove si vede, la foto sempre (è quella dei link condivisi). La Home non ha testata e non è fra i risultati della ricerca, «Mappa
	// interattiva» è solo fra i risultati, «Tutte le news» ha il solo titolo ma la testata si può cambiare
	$page_boxes = function ( ?int $page_id ) use ( $page_box_ids ): string {
		$GLOBALS['wp_meta_boxes'] = [];
		set_current_screen( 'page' );
		$post     = $page_id ? get_post( $page_id ) : new WP_Post( (object) [ 'ID' => 0, 'post_type' => 'page', 'post_status' => 'auto-draft' ] );
		$register = fn() => array_map( fn( $id ) => add_meta_box( $id, $id, '__return_null', 'page', 'postimagediv' === $id ? 'side' : 'normal' ), $page_box_ids );
		add_action( 'add_meta_boxes', $register, 10 );
		do_action( 'add_meta_boxes', 'page', $post );
		remove_action( 'add_meta_boxes', $register, 10 );
		$boxes = array_filter( array_merge( ...array_values( $GLOBALS['wp_meta_boxes']['page']['side'] ?? [ [] ] ), ...array_values( $GLOBALS['wp_meta_boxes']['page']['normal'] ?? [ [] ] ) ) );
		return implode( ' ', array_intersect( $page_box_ids, array_keys( $boxes ) ) );
	};
	$expected   = [ 'home' => 'postimagediv', 'mappa-interattiva' => 'postimagediv postexcerpt', 'cerca-nel-sito' => 'postimagediv', 'tutte-le-news' => 'postimagediv postexcerpt', 'cammini' => 'postimagediv postexcerpt', 'contatti' => 'postimagediv postexcerpt' ];
	foreach ( $expected as $path => $boxes ) {
		$page = get_page_by_path( $path );
		$check( $page && $boxes === $page_boxes( $page->ID ), "editor, pagina «{$path}»: riassunto dove si vede, foto sempre (" . ( $page ? $page_boxes( $page->ID ) : 'pagina assente' ) . ')' );
	}
	$check( 'postimagediv postexcerpt' === $page_boxes( null ), 'editor, pagina nuova: foto e riassunto ci sono' );

	// Con «Solo titolo» il riassunto sparisce mentre si sceglie, tranne dove lo mostra anche la ricerca
	$hidden_css = function ( string $post_type, string $path = '' ): string {
		set_current_screen( $post_type );
		$GLOBALS['post'] = $path ? get_page_by_path( $path ) : null;
		ob_start();
		forestas_hide_unseen_fields();
		$GLOBALS['post'] = null;
		return (string) ob_get_clean();
	};
	$title_only = $hidden_css( 'page', 'tutte-le-news' );
	$check( str_contains( $title_only, 'option[value="titolo"]:checked) #postexcerpt' ) && ! str_contains( $title_only, '#postimagediv' ), 'pagina solo titolo fuori dalla ricerca: il riassunto segue la testata, la foto resta' );
	$check( ! str_contains( $hidden_css( 'page', 'news' ), 'option[value="titolo"]:checked' ), 'pagina solo titolo nella ricerca: il riassunto resta' );
	// Campi che sul sito non cambiano niente: autore, formato, ordine delle pagine, password delle slide
	foreach ( [ 'post', 'page', 'evento', 'da_sapere', 'slide' ] as $post_type ) {
		$css = $hidden_css( $post_type );
		$check( str_contains( $css, 'post_author' ) && str_contains( $css, 'post_format' ), "editor, {$post_type}: niente autore e formato in «Modifica rapida» e di massa" );
		$check( ( 'page' === $post_type ) === str_contains( $css, 'menu_order' ), "editor, {$post_type}: «Ordinamento» nascosto solo nelle pagine" );
		$check( ( 'slide' === $post_type ) === str_contains( $css, 'visibility-radio-password' ), "editor, {$post_type}: password nascosta solo nelle slide" );
	}

	// Amministratore: vede tutto
	$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
	wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
	foreach ( array_keys( $hidden ) as $post_type ) {
		$present = $screen_boxes( $post_type );
		$check( [] === array_values( array_diff( array_merge( array_keys( $hidden[ $post_type ] ), $kept[ $post_type ] ), $present ) ), "amministratore, {$post_type}: tutti i riquadri" );
	}
	$check( [ 'top' => [ 'tools.php', 'upload.php' ], 'da_sapere' => 1, 'evento' => 1 ] === $menus(), 'amministratore: menu invariato' );
	$check( $quick_edit( 'da_sapere' ), 'amministratore: «Tag» in «Modifica rapida»' );
	$check( '' === $hidden_css( 'page', 'tutte-le-news' ), 'amministratore: vede tutti i campi' );
	$check( 'postimagediv postexcerpt' === $page_boxes( (int) get_option( 'page_on_front' ) ), 'amministratore: foto e riassunto anche nella Home' );
} finally {
	$cleanup();
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

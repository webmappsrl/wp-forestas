<?php
/**
 * Test (oc:9212): le pagine del sito per un redattore. Menu, footer, elenchi e moduli non si tolgono dal sito e non cambiano
 * indirizzo; il modulo non si perde; dove il testo non si vede non c'è l'editor. Le pagine nuove restano libere. Su pagine di
 * prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/site-pages.php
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
do_action( 'wpml_switch_language', 'it' );

$template = fn( string $shortcode ): int => (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'us_content_template' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID LIMIT 1", '%' . $wpdb->esc_like( $shortcode ) . '%' ) );
$text     = forestas_text_template_id();
$list     = $template( '[forestas_elenco' );
$map      = $template( '[forestas_mappa' );
$check( $text && $list && $map, 'premessa: ci sono i template di testo, elenco e mappa' );

$form = '[wmwp_form id="segnalazione"]';
$page = function ( string $key, int $template_id, string $content = '<p>TESTO</p>' ) use ( &$post_ids ): int {
	$id         = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Prova pagina 9212', 'post_name' => 'prova-pagina-9212', 'post_content' => $content ] );
	$post_ids[] = $id;
	update_post_meta( $id, 'us_content_id', $template_id );
	'' !== $key && update_post_meta( $id, FORESTAS_META_PAGINA, $key );
	return $id;
};
$row     = fn( int $id ): array => $wpdb->get_row( $wpdb->prepare( "SELECT post_status, post_password, post_name, post_parent, post_date FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A );
$content = fn( int $id ): string => (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id ) );
$pages   = [
	'elenco' => $page( 'prova-elenco', $list, '' ),
	'mappa'  => $page( 'prova-mappa', $map, '' ),
	'testo'  => $page( 'prova-testo', $text ),
	'modulo' => $page( 'prova-modulo', $text, "<p>PRIMA</p>\n\n{$form}" ),
	'nuova'  => $page( '', $text ),
	'nuova-mappa' => $page( '', $map, '' ),
];
$parent  = $pages['nuova'];
$changes = [
	'in bozza'        => [ 'post_status' => 'draft' ],
	'privata'         => [ 'post_status' => 'private' ],
	'in attesa'       => [ 'post_status' => 'pending' ],
	'con password'    => [ 'post_password' => 'prova' ],
	'programmata'     => [ 'post_status' => 'future', 'post_date' => '2099-01-01 10:00:00', 'post_date_gmt' => '2099-01-01 09:00:00', 'edit_date' => true ],
	'altro indirizzo' => [ 'post_name' => 'altro-indirizzo-9212' ],
	'altra madre'     => [ 'post_parent' => $parent ],
];

// Quali sono
foreach ( $pages as $name => $id ) {
	$check( ! str_starts_with( $name, 'nuova' ) === forestas_is_site_page( $id ), "{$name}: è una pagina del sito solo se ha la chiave" );
	$check( in_array( $name, [ 'elenco', 'mappa', 'nuova-mappa' ], true ) === forestas_page_is_automatic( $id ), "{$name}: si compone da sola solo senza testo nel template" );
}
$check( forestas_is_site_page( forestas_home_main_id() ) && forestas_page_is_automatic( forestas_home_main_id() ), 'la Home è una pagina del sito e si compone da sola' );
$check( ! forestas_is_site_page( 0 ) && ! forestas_page_is_automatic( 0 ), 'pagina che non esiste' );

// Redattore: non toglie una pagina dal sito e non ne cambia l'indirizzo
wp_set_current_user( $editor );
foreach ( $pages as $name => $id ) {
	$is_site = ! str_starts_with( $name, 'nuova' );
	$check( $is_site !== user_can( $editor, 'delete_post', $id ) && $is_site !== user_can( $editor, 'delete_page', $id ), "{$name}, redattore: cestino" );
	$check( user_can( $editor, 'edit_post', $id ), "{$name}, redattore: la modifica" );
	if ( ! $is_site ) {
		continue;
	}
	$before = $row( $id );
	foreach ( $changes as $what => $fields ) {
		wp_update_post( [ 'ID' => $id ] + $fields );
		$check( $before === $row( $id ), "{$name}, redattore: non diventa «{$what}»" );
	}
	wp_update_post( [ 'ID' => $id, 'post_title' => 'Titolo nuovo', 'post_excerpt' => 'Riassunto nuovo' ] );
	$check( 'Titolo nuovo' === get_post( $id )->post_title && 'Riassunto nuovo' === get_post( $id )->post_excerpt, "{$name}, redattore: titolo e riassunto si cambiano" );
}
wp_update_post( [ 'ID' => $pages['testo'], 'post_content' => '<p>NUOVO</p>' ] );
$check( '<p>NUOVO</p>' === $content( $pages['testo'] ), 'testo, redattore: il testo si cambia' );
$own = $page( '', $text );
wp_update_post( [ 'ID' => $own, 'post_status' => 'draft', 'post_name' => 'mia-9212', 'post_parent' => $parent ] );
$check( [ 'draft', 'mia-9212', (string) $parent ] === [ $row( $own )['post_status'], $row( $own )['post_name'], $row( $own )['post_parent'] ], 'pagina nuova, redattore: stato, indirizzo e madre liberi' );

// Il modulo resta: tolto torna in fondo, storpiato torna com'era, spostato resta dov'è
$id = $pages['modulo'];
foreach ( [
	'tolto'         => [ '<p>SOLO TESTO</p>', "<p>SOLO TESTO</p>\n\n{$form}" ],
	'vuoto'         => [ '', $form ],
	'cambiato'      => [ '<p>A</p> [wmwp_form id="altro"] <p>B</p>', "<p>A</p>  <p>B</p>\n\n{$form}" ],
	'senza la fine' => [ "<p>A</p>\n[wmwp_form id=\"segnalazione\"", "<p>A</p>\n\n{$form}" ],
	'spostato'      => [ "{$form}\n\n<p>DOPO</p>", "{$form}\n\n<p>DOPO</p>" ],
] as $what => [ $written, $expected ] ) {
	wp_update_post( [ 'ID' => $id, 'post_content' => $written ] );
	$check( $expected === $content( $id ), "modulo {$what}, redattore: " . wp_json_encode( $content( $id ) ) );
}
wp_update_post( [ 'ID' => $own, 'post_content' => $form ] );
wp_update_post( [ 'ID' => $own, 'post_content' => 'SENZA' ] );
$check( 'SENZA' === $content( $own ), 'pagina nuova, redattore: un suo modulo si toglie' );

// Schermata di modifica: editor, frase, comandi, indirizzo, riquadri
$open = function ( int $id ): array {
	$_GET = [ 'post' => (string) $id, 'action' => 'edit' ];
	forestas_site_page_screen();
	$_GET   = [];
	$post   = get_post( $id );
	$screen = WP_Screen::get( 'page' );
	set_current_screen( $screen );
	$GLOBALS['wp_meta_boxes'] = [];
	add_meta_box( 'pageparentdiv', 'Attributi', '__return_null', 'page', 'side' );
	add_meta_box( 'postexcerpt', 'Riassunto', '__return_null', 'page', 'normal' );
	ob_start();
	do_action( 'edit_form_after_title', $post );
	$html = (string) ob_get_clean();
	do_action( 'add_meta_boxes', 'page', $post );
	do_action( 'add_meta_boxes_page', $post );
	$boxes = [];
	array_walk_recursive( $GLOBALS['wp_meta_boxes'], function ( $value, $key ) use ( &$boxes ) {
		'id' === $key && $boxes[] = $value;
	} );
	ob_start();
	do_action( 'admin_head' );
	$css  = (string) ob_get_clean();
	$slug = (string) apply_filters( 'get_sample_permalink_html', '<strong>Permalink:</strong> <a>x</a> <span id="edit-slug-buttons"><button type="button" class="edit-slug">Modifica</button></span>', $id, null, null, $post );
	$out  = [ 'editor' => post_type_supports( 'page', 'editor' ), 'html' => $html, 'boxes' => $boxes, 'status' => ! str_contains( $css, '.edit-post-status' ), 'slug' => str_contains( $slug, 'edit-slug' ) ];
	add_post_type_support( 'page', 'editor' );
	remove_action( 'edit_form_after_title', 'forestas_site_page_notice' );
	remove_action( 'admin_head', 'forestas_site_page_hide_status' );
	return $out;
};
// Le pagine vere del menu principale, in ogni lingua: niente testo, allegati, galleria; il riassunto solo dove si legge
$menu_pages = [ 'sentieri' => true, 'itinerari' => true, 'cammini' => true, 'da-vedere' => true, 'da-sapere' => true, 'news' => false, 'mappa-interattiva' => false ];
foreach ( $menu_pages as $key => $has_excerpt ) {
	$ids = get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true, 'meta_key' => FORESTAS_META_PAGINA, 'meta_value' => $key ] );
	$check( 2 === count( $ids ), "menu, {$key}: italiano e inglese (" . implode( ', ', $ids ) . ')' );
	foreach ( $ids as $menu_id ) {
		$seen = $open( $menu_id );
		$check( ! $seen['editor'] && ! array_intersect( [ 'forestas-riquadro-pagina', 'forestas-accordion' ], $seen['boxes'] ), "menu, {$key} ({$menu_id}), redattore: niente testo, allegati, galleria e accordion" );
		$check( $has_excerpt === forestas_page_shows_excerpt( $menu_id ), "menu, {$key} ({$menu_id}): il riassunto si legge solo con la testata con immagine" );
		$check( $has_excerpt === (bool) preg_match( '/riassunto|excerpt/', $seen['html'] ), "menu, {$key} ({$menu_id}), redattore: le frasi in alto parlano del riassunto solo dove c'è" );
	}
}
$expected = [
	// editor, comandi di stato, indirizzo, attributi, colore e testata, allegati, frase
	'elenco' => [ false, false, false, false, true, false, 'si compone da solo' ],
	'mappa'  => [ false, false, false, false, false, false, 'si compone da solo' ],
	'testo'  => [ true, false, false, false, true, true, '' ],
	'modulo' => [ true, false, false, false, true, true, '[wmwp_form id=&quot;segnalazione&quot;]' ],
	'nuova'  => [ true, true, true, true, true, true, '' ],
	// Creata da un amministratore con il template della mappa: libera, ma il testo non uscirebbe sul sito
	'nuova-mappa' => [ false, true, true, true, false, false, 'si compone da solo' ],
];
$view = fn( array $s ): array => [ $s['editor'], $s['status'], $s['slug'], in_array( 'pageparentdiv', $s['boxes'], true ), in_array( 'forestas-aspetto', $s['boxes'], true ), in_array( 'forestas-riquadro-pagina', $s['boxes'], true ) ];
foreach ( $expected as $name => $want ) {
	$phrase = array_pop( $want );
	$seen   = $open( $pages[ $name ] );
	$check( $want === $view( $seen ), "{$name}, redattore: schermata " . wp_json_encode( $view( $seen ) ) );
	$check( '' === $phrase ? ! str_contains( $seen['html'], 'notice-info' ) : str_contains( $seen['html'], $phrase ), "{$name}, redattore: frase" );
	$check( $seen['editor'] || str_contains( $seen['html'], '<textarea id="content" name="content" hidden>' ), "{$name}, redattore: senza editor il testo parte lo stesso" );
}

// Elenco delle pagine: niente modifica rapida e niente spunta per le azioni di gruppo
$actions = fn( int $id ): array => array_keys( apply_filters( 'page_row_actions', [ 'edit' => 'x', 'inline hide-if-no-js' => 'x', 'view' => 'x' ], get_post( $id ) ) );
$checkbox = fn( int $id ): bool => (bool) apply_filters( 'wp_list_table_show_post_checkbox', true, get_post( $id ) );
$check( ! in_array( 'inline hide-if-no-js', $actions( $pages['testo'] ), true ) && in_array( 'edit', $actions( $pages['testo'] ), true ) && ! $checkbox( $pages['testo'] ), 'elenco, redattore: pagina del sito senza modifica rapida e di gruppo' );
$check( in_array( 'inline hide-if-no-js', $actions( $pages['nuova'] ), true ) && $checkbox( $pages['nuova'] ), 'elenco, redattore: pagina nuova come prima' );

// Amministratore: tutto come prima
wp_set_current_user( $admin );
$check( user_can( $admin, 'delete_post', $pages['testo'] ) && in_array( 'inline hide-if-no-js', $actions( $pages['testo'] ), true ) && $checkbox( $pages['testo'] ), 'amministratore: cestino, modifica rapida e di gruppo' );
$seen = $open( $pages['elenco'] );
$check( [ true, true, true, true, true, false ] === $view( $seen ) && ! str_contains( $seen['html'], 'si compone da solo' ), 'amministratore: schermata, senza allegati che non si vedrebbero' );
wp_update_post( [ 'ID' => $pages['modulo'], 'post_content' => 'SENZA', 'post_status' => 'draft', 'post_name' => 'altro-9212' ] );
$check( 'SENZA' === $content( $pages['modulo'] ) && 'draft' === $row( $pages['modulo'] )['post_status'] && 'altro-9212' === $row( $pages['modulo'] )['post_name'], 'amministratore: può togliere modulo e pagina' );
wp_set_current_user( 0 );
wp_update_post( [ 'ID' => $pages['testo'], 'post_status' => 'draft' ] );
$check( 'draft' === $row( $pages['testo'] )['post_status'], 'script senza utente: scrive come prima' );

// «Colore e testata»: solo i campi che contano, e si salvano solo quelli inviati
$box = function ( int $id ): string {
	ob_start();
	forestas_riquadro_aspetto( get_post( $id ) );
	return (string) ob_get_clean();
};
$html = $box( $pages['elenco'] );
$check( str_contains( $html, 'name="forestas_colore"' ) && str_contains( $html, 'name="forestas_testata"' ) && str_contains( $html, FORESTAS_RIQUADRO_NONCE ), 'elenco: colore, testata e nonce' );
update_post_meta( $pages['elenco'], FORESTAS_META_PAGINA, 'sentieri' );
update_post_meta( $pages['elenco'], FORESTAS_META_COLORE, 'is-news' );
$html = $box( $pages['elenco'] );
$check( ! str_contains( $html, 'name="forestas_colore"' ) && str_contains( $html, 'name="forestas_testata"' ), 'pagina di una sezione del menu: il colore è quello del menu, non si sceglie' );
wp_set_current_user( $editor );
$_POST = [ 'post_ID' => $pages['elenco'], FORESTAS_RIQUADRO_NONCE => wp_create_nonce( FORESTAS_RIQUADRO_NONCE ), 'forestas_testata' => 'titolo' ];
forestas_riquadro_salva( $pages['elenco'] );
$_POST = [];
$check( 'titolo' === get_post_meta( $pages['elenco'], FORESTAS_META_TESTATA, true ) && 'is-news' === get_post_meta( $pages['elenco'], FORESTAS_META_COLORE, true ), 'salvataggio: un campo non inviato resta com\'era' );

// Versioni: solo i campi della schermata
$fields = fn( int $id ): array => array_keys( forestas_revision_fields( $id ) );
$check( ! array_intersect( [ FORESTAS_META_ALLEGATI, FORESTAS_META_GALLERIA ], $fields( $pages['mappa'] ) ) && ! array_intersect( [ FORESTAS_META_COLORE, FORESTAS_META_TESTATA ], $fields( $pages['mappa'] ) ), 'versioni della mappa: niente allegati, galleria, colore e testata' );
$check( [] === array_diff( [ FORESTAS_META_ALLEGATI, FORESTAS_META_GALLERIA, FORESTAS_META_COLORE, FORESTAS_META_TESTATA ], $fields( $pages['nuova'] ) ), 'versioni di una pagina di testo: ci sono tutti' );
$check( ! array_intersect( [ FORESTAS_META_ALLEGATI, FORESTAS_META_GALLERIA, FORESTAS_META_COLORE, FORESTAS_META_TESTATA ], $fields( forestas_home_main_id() ) ), 'versioni della Home: niente allegati, galleria, colore e testata' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

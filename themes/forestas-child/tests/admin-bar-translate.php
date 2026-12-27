<?php
/**
 * Test (oc:9212): sul sito inglese la barra in alto ha «Traduci in inglese» al posto di «Modifica»; sulla Home inglese e sul
 * sito italiano solo «Modifica». Su contenuti e utenti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/admin-bar-translate.php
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


require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
$admin    = (int) get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0];
$user_ids = [];
foreach ( [ 'editor', 'author' ] as $role ) {
	$user_ids[ $role ] = wp_insert_user( [ 'user_login' => "test-oc9212-bar-{$role}-" . getmypid(), 'user_pass' => wp_generate_password( 24 ), 'role' => $role ] );
}
$create = function ( string $title, int $author ) use ( &$post_ids ): int {
	$id = wp_insert_post( [ 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => 'TESTO', 'post_author' => $author ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
// Barra di una pagina del sito nella lingua data; null se il nodo non c'è. WPML aggiunge il suo tasto prima di noi
$bar = function ( ?object $object, string $lang, int $user_id, bool $no_link = false ): array {
	wp_set_current_user( $user_id );
	forestas_ensure_translator( wp_get_current_user() );
	do_action( 'wpml_switch_language', $lang );
	$query                    = new WP_Query();
	$query->queried_object    = $object;
	$query->queried_object_id = $object ? (int) ( $object->ID ?? $object->term_id ) : 0;
	$old                      = $GLOBALS['wp_the_query'];
	$GLOBALS['wp_the_query']  = $query;
	$bar                      = new WP_Admin_Bar();
	wp_admin_bar_edit_menu( $bar );
	if ( $object instanceof WP_Post ) {
		$bar->add_node( [ 'id' => 'translate', 'title' => 'Edit Translation', 'href' => 'https://example.org/wpml' ] );
	}
	// Dopo «Modifica», il cui indirizzo passa dallo stesso filtro di WPML
	$no_link && add_filter( 'wpml_link_to_translation', '__return_empty_string', PHP_INT_MAX );
	forestas_translate_admin_bar( $bar );
	remove_filter( 'wpml_link_to_translation', '__return_empty_string', PHP_INT_MAX );
	$GLOBALS['wp_the_query'] = $old;
	$check_lang              = apply_filters( 'wpml_current_language', null );
	do_action( 'wpml_switch_language', 'it' );
	return [ $bar->get_node( 'edit' ), $bar->get_node( 'translate' ), $check_lang ];
};

try {
	$plain      = $create( 'Barra non tradotta', $user_ids['author'] );
	$translated = $create( 'Barra tradotta', $admin );
	$english    = $create( 'Barra inglese', $admin );
	$trid       = apply_filters( 'wpml_element_trid', null, $translated, 'post_post' );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $english, 'element_type' => 'post_post', 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
	$home    = forestas_home_main_id();
	$home_en = (int) apply_filters( 'wpml_object_id', $home, 'page', false, 'en-us' );
	$check( $home && $home_en && $home !== $home_en, 'premessa: la Home c\'è nelle due lingue' );

	// Il tasto è nella lingua del pannello di chi legge, anche se la pagina è in inglese; «predefinita» è quella del sito
	foreach ( [ 'it_IT' => [ 'Traduci in inglese', 'it' ], '' => [ 'Traduci in inglese', 'it' ], 'en_US' => [ 'Translate into English', 'en' ] ] as $locale => [ $label, $lang ] ) {
		update_user_meta( $user_ids['editor'], 'locale', $locale );
		$translate = $bar( get_post( $plain ), 'en-us', $user_ids['editor'] )[1];
		$check( $translate && str_contains( $translate->title, "<span class=\"ab-label\" lang=\"{$lang}\">{$label}</span>" ), "lingua del profilo «{$locale}»: il tasto dice «{$label}», non «" . wp_strip_all_tags( $translate->title ?? '' ) . '»' );
	}
	update_user_meta( $user_ids['editor'], 'locale', '' );

	foreach ( [ 'redattore' => $user_ids['editor'], 'amministratore' => $admin ] as $who => $user_id ) {
		foreach ( [ 'non tradotto' => $plain, 'tradotto' => $english ] as $what => $id ) {
			[ $edit, $translate, $lang ] = $bar( get_post( $id ), 'en-us', $user_id );
			$check( ! $edit, "{$who}, {$what}: niente «Modifica»" );
			$check( $translate && str_contains( $translate->title, 'ab-label' ) && ! str_contains( $translate->title, 'Edit Translation' ), "{$who}, {$what}: c'è il nostro tasto" );
			$check( $translate && str_starts_with( $translate->href, admin_url() ) && str_contains( $translate->href, 'lang=it' ), "{$who}, {$what}: porta al pannello in italiano, non a «" . ( $translate->href ?? '' ) . '»' );
			$check( 'en-us' === $lang, "{$who}, {$what}: la pagina resta in inglese" );
		}
		[ $edit, $translate ] = $bar( get_post( $home_en ), 'en-us', $user_id );
		$check( $edit && ! $translate, "{$who}, Home inglese: resta «Modifica»" );
		[ $edit, $translate ] = $bar( get_post( $translated ), 'it', $user_id );
		$check( $edit && ! $translate, "{$who}, sito italiano: solo «Modifica», l'originale non è una traduzione" );
		[ $edit, $translate ] = $bar( get_post( $home ), 'it', $user_id );
		$check( $edit && ! $translate, "{$who}, Home italiana: solo «Modifica»" );
		$term                 = get_terms( [ 'taxonomy' => 'category', 'number' => 1, 'hide_empty' => false ] )[0];
		[ $edit, $translate ] = $bar( $term, 'en-us', $user_id );
		$check( $edit && ! $translate, "{$who}, pagina di categoria: barra com'era" );
		[ $edit, $translate ] = $bar( null, 'en-us', $user_id );
		$check( ! $edit && ! $translate, "{$who}, elenco: barra com'era" );
	}

	[ $edit, $translate ] = $bar( get_post( $plain ), 'en-us', $user_ids['author'] );
	$check( ! $edit && ! $translate, 'chi non può tradurre: nessuno dei due' );

	[ $edit, $translate ] = $bar( get_post( $plain ), 'en-us', $user_ids['editor'], true );
	$check( $edit && $translate && 'https://example.org/wpml' === $translate->href, 'WPML senza link: barra com\'era' );
} finally {
	wp_set_current_user( 0 );
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $user_ids as $id ) {
		wp_delete_user( (int) $id, $admin );
	}
}

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

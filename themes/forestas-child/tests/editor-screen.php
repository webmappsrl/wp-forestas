<?php
/**
 * Test (oc:9212): ciò che un redattore non vede nel pannello. Riquadro «Lingua» di WPML ridotto a lingua e traduzioni, niente
 * avvisi per chi amministra, niente campi SEO che tolgono una pagina da Google. Della Home WPML non traduce niente: le matite
 * aprono la Home dell'altra lingua. Non scrive niente.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-screen.php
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
$editor = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$admin  = (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
do_action( 'wpml_switch_language', 'it' );
$home    = forestas_home_main_id();
$english = (int) apply_filters( 'wpml_object_id', $home, 'page', false, 'en-us' );
$page    = (int) ( get_posts( [ 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_PAGINA, 'meta_value' => 'contatti' ] )[0] ?? 0 );
$page    = (int) apply_filters( 'wpml_object_id', $page, 'page', true, 'it' ); // le due lingue hanno la stessa data: a volte usciva l'inglese (oc:9264)
$check( $home && $english && $page, 'premessa: ci sono le due Home e la pagina Contatti' );

$native = fn( int $id ): bool => WPML_TM_Post_Edit_TM_Editor_Mode::uses_native_editor( $id );
$link   = fn( int $id, string $lang ): string => html_entity_decode( (string) apply_filters( 'wpml_get_link_to_edit_translation', '', $id, $lang ) );
$head   = function ( int $id ): string {
	$GLOBALS['post'] = $id ? get_post( $id ) : null;
	ob_start();
	forestas_editor_hidden_parts();
	unset( $GLOBALS['post'] );
	return (string) ob_get_clean();
};
$label = function ( int $id ): string {
	ob_start();
	do_action( 'icl_post_languages_options_before', $id );
	return (string) ob_get_clean();
};

// Contenuto nuovo: WPML chiama solo l'aggancio finale, e la lingua è quella del pannello. Prima degli altri controlli, che
// chiamano quello iniziale
$new_label = function ( string $language ): string {
	do_action( 'wpml_switch_language', $language );
	ob_start();
	do_action( 'icl_post_languages_options_after' );
	do_action( 'wpml_switch_language', 'it' );
	return (string) ob_get_clean();
};
wp_set_current_user( $editor );
foreach ( [ 'it' => 'Italiano', 'en-us' => 'Inglese', 'all' => 'Italiano' ] as $language => $name ) {
	$check( str_contains( str_replace( 'English', 'Inglese', $new_label( $language ) ), $name ), "contenuto nuovo, pannello «{$language}»: la riga dice {$name}" );
}

foreach ( [ 'redattore' => $editor, 'amministratore' => $admin ] as $role => $user ) {
	wp_set_current_user( $user );
	$check( $native( $home ) && $native( $english ) && ! $native( $page ), "{$role}: solo la Home si traduce fuori da WPML" );
}
wp_set_current_user( $editor );
wpml_tm_load_status_display_filter();
$check( str_contains( $link( $home, 'en-us' ), "post.php" ) && str_contains( $link( $home, 'en-us' ), "post={$english}" ), 'Home: la matita dell\'inglese apre la Home inglese, ' . $link( $home, 'en-us' ) );
$check( ! str_contains( $link( $page, 'en-us' ), 'post.php' ), 'Contatti: la matita apre la traduzione di WPML, ' . $link( $page, 'en-us' ) );

$check( 1 === preg_match( '/#icl_div\s*[,{]/', $head( $home ) ) && 1 === preg_match( '/#icl_div\s*[,{]/', $head( $english ) ), 'Home, redattore: niente riquadro «Lingua»' );
$check( 0 === preg_match( '/#icl_div\s*[,{]/', $head( $page ) ) && str_contains( $head( $page ), '#icl_div .inside > :not(' ), 'altra pagina, redattore: del riquadro restano lingua e traduzioni' );
$check( str_contains( $head( 0 ), '.update-nag' ) && str_contains( $head( 0 ), '.cya11y-review-notice-wrap' ), 'fuori dai contenuti, redattore: niente avvisi per chi amministra' );
$check( str_contains( $head( 0 ), '.wpml-site-key-notice-container' ), 'redattore: niente richiesta della chiave di WPML' );
$check( str_contains( $head( 0 ), 'taxonomy-term-help-notices' ), 'redattore: niente avviso di WPML sulle categorie, che apre una pagina per amministratori' );
$check( str_contains( $head( $page ), '[data-name="us_meta_robots"]' ) && str_contains( $head( $page ), '[data-name="us_meta_itemtype"]' ) && ! str_contains( $head( $page ), 'us_meta_title' ), 'redattore: dei campi SEO restano titolo e descrizione' );
// «Traduzione in corso - attendi prima di modificare» non esce mai (tests/accordion-wpml.php lo prova con WPML); gli altri suoi avvisi restano
$check( (bool) get_user_option( 'wpml_dismiss_post_edit_original_te_notice' ) && false === get_option( 'wpml_dismiss_post_edit_te_notice' ), 'spento solo l\'avviso di traduzione in corso' );
$check( '' === $new_label( 'it' ) || ! did_action( 'icl_post_languages_options_before' ), 'contenuto salvato: la riga c\'è una volta sola' );
$check( str_contains( $label( $page ), 'Italiano' ) && str_contains( $label( $page ), 'class="forestas-language"' ), 'redattore: la lingua si legge, non si sceglie' );
// Scritte di Impreza che nessuna traduzione copre
$impreza = function ( string $locale ): array {
	switch_to_locale( $locale );
	$texts = [ __( 'Leave blank to use the default.', 'us' ), __( 'Add new category' ) ]; // phpcs:ignore WordPress.WP.I18n -- testi di Impreza
	restore_previous_locale();
	return $texts;
};
$check( [ 'Lascia vuoto per usare quello predefinito.', 'Aggiungi una categoria' ] === $impreza( 'it_IT' ), 'pannello italiano: niente scritte inglesi di Impreza' );
$check( [ 'Leave blank to use the default.', 'Add new category' ] === $impreza( 'en_US' ), 'pannello inglese: le scritte di Impreza restano le sue' );
// «Tutte le lingue» nella barra: WPML non dice né italiano né inglese, vale la lingua del profilo
$in_panel = function ( string $language, string $locale ): string {
	$as_locale = fn(): string => $locale;
	add_filter( 'locale', $as_locale, 999 );
	add_filter( 'get_user_metadata', $meta = fn( $value, $id, $key ) => 'locale' === $key ? [ $locale ] : $value, 10, 3 );
	do_action( 'wpml_switch_language', $language );
	$text = forestas_testo( 'italiano', 'inglese' );
	do_action( 'wpml_switch_language', 'it' );
	remove_filter( 'get_user_metadata', $meta );
	remove_filter( 'locale', $as_locale, 999 );
	return $text;
};
set_current_screen( 'post' );
$check( 'italiano' === $in_panel( 'all', 'it_IT' ) && 'inglese' === $in_panel( 'all', 'en_US' ), 'pannello, «Tutte le lingue»: testi nella lingua del profilo' );
$check( 'italiano' === $in_panel( 'it', 'it_IT' ) && 'inglese' === $in_panel( 'en-us', 'it_IT' ), 'pannello, una lingua sola: come prima' );
unset( $GLOBALS['current_screen'] );
$check( 'inglese' === $in_panel( 'all', 'it_IT' ), 'fuori dal pannello: come prima' );

wp_set_current_user( $admin );
$check( '' === $head( $home ) && '' === $head( $page ) && '' === $label( $page ), 'amministratore: tutto come prima' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

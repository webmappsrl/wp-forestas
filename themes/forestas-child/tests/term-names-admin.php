<?php
/**
 * Test (oc:9214): un tag, una categoria o una tipologia si crea dal pannello solo con il nome italiano e quello inglese, e
 * nasce già tradotto in WPML; dentro un contenuto si usano solo i termini che esistono. Import, sincronizzazione e WPML creano
 * termini come prima. Cancella i termini e l'utente di prova.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/term-names-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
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

if ( ! function_exists( 'forestas_term_creation_error' ) ) {
	echo "FAIL: forestas_term_creation_error non esiste\n";
	exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';

global $wpdb;
$state   = [ $_POST, $_REQUEST, $_GET ];
$user    = 0;
$created = [];
$lang_of = fn( int $term_id, string $taxonomy ): string => (string) apply_filters( 'wpml_element_language_code', null, [ 'element_id' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE term_id = %d", $term_id ) ), 'element_type' => $taxonomy ] );
$english = fn( int $term_id, string $taxonomy ): int => (int) apply_filters( 'wpml_object_id', $term_id, $taxonomy, false, 'en-us' );
$name    = fn( int $term_id ): string => (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->terms} WHERE term_id = %d", $term_id ) );
$parent  = fn( int $term_id ): int => (int) $wpdb->get_var( $wpdb->prepare( "SELECT parent FROM {$wpdb->term_taxonomy} WHERE term_id = %d", $term_id ) );
$count   = fn( string $term ): int => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->terms} WHERE name = %s", $term ) );
// L'invio del modulo «Aggiungi» della pagina di una tassonomia, come fa wp_ajax_add_tag()
$submit = function ( string $taxonomy, string $italian, ?string $typed_english, array $more = [] ) use ( &$created, $english ) {
	$_POST    = [ 'action' => 'add-tag', 'taxonomy' => $taxonomy, 'tag-name' => $italian ] + ( null === $typed_english ? [] : [ FORESTAS_TERM_ENGLISH_FIELD => $typed_english ] ) + $more;
	$_REQUEST = $_POST;
	$result   = wp_insert_term( $italian, $taxonomy, $_POST );
	$_POST    = $_REQUEST = [];
	if ( ! is_wp_error( $result ) ) {
		array_push( $created, [ $result['term_id'], $taxonomy ], [ $english( $result['term_id'], $taxonomy ), $taxonomy ] );
	}
	return $result;
};

try {
	$user = wp_insert_user( [ 'user_login' => 'prova-9214-termini', 'user_pass' => wp_generate_password(), 'role' => 'editor' ] );
	wp_set_current_user( $user );
	forestas_guard_term_creation(); // la registra admin_init, che qui non parte

	// 1. Senza inglese non si crea
	foreach ( [ null, '', '   ' ] as $typed ) {
		$result = $submit( 'post_tag', 'prova9214 frana', $typed );
		$check( is_wp_error( $result ) && 'Scrivi anche il nome in inglese.' === $result->get_error_message() && 'empty_term_name' === $result->get_error_code() && 0 === $count( 'prova9214 frana' ), 'senza nome inglese (' . wp_json_encode( $typed ) . '): non si crea' );
	}

	// 2. Con i due nomi nascono due termini collegati, nelle tre tassonomie
	foreach ( FORESTAS_TRANSLATED_TAXONOMIES as $taxonomy ) {
		$result = $submit( $taxonomy, "prova9214 frana {$taxonomy}", "prova9214 landslide {$taxonomy}" );
		$id     = is_wp_error( $result ) ? 0 : $result['term_id'];
		$check( $id > 0 && 'it' === $lang_of( $id, $taxonomy ), "{$taxonomy}: termine italiano" . ( is_wp_error( $result ) ? ': ' . $result->get_error_message() : '' ) );
		$check( $id > 0 && $english( $id, $taxonomy ) !== 0 && $english( $id, $taxonomy ) !== $id && "prova9214 landslide {$taxonomy}" === $name( $english( $id, $taxonomy ) ) && 'en-us' === $lang_of( $english( $id, $taxonomy ), $taxonomy ), "{$taxonomy}: traduzione inglese collegata" );
	}

	// 3. Lo stesso nome nelle due lingue («trekking»)
	$result = $submit( 'post_tag', 'prova9214 trekking', 'prova9214 trekking' );
	$id     = is_wp_error( $result ) ? 0 : $result['term_id'];
	$check( $id > 0 && $english( $id, 'post_tag' ) > 0 && $english( $id, 'post_tag' ) !== $id && 2 === $count( 'prova9214 trekking' ), 'stesso nome nelle due lingue: due termini collegati' );

	// 4. Un nome inglese già usato: errore che lo nomina, niente termine italiano da solo
	$result = $submit( 'post_tag', 'prova9214 smottamento', 'prova9214 landslide post_tag' );
	$check( is_wp_error( $result ) && false !== strpos( $result->get_error_message(), 'prova9214 landslide post_tag' ) && 0 === $count( 'prova9214 smottamento' ), 'nome inglese già usato: errore' );

	// 5. Se la traduzione non riesce, non resta il termine italiano
	$fail = fn( $term, $taxonomy ) => 'prova9214 rotto' === $term ? new WP_Error( 'prova', 'prova' ) : $term;
	add_filter( 'pre_insert_term', $fail, 99, 2 );
	$submit( 'post_tag', 'prova9214 a meta', 'prova9214 rotto' );
	remove_filter( 'pre_insert_term', $fail, 99 );
	$check( 0 === $count( 'prova9214 a meta' ), 'traduzione non riuscita: nessun termine a metà' );

	// 6. Una categoria nuova nasce sotto «News», anche se il genitore non arriva
	$news = (int) get_term_by( 'slug', FORESTAS_NEWS_CATEGORIA, 'category' )->term_id;
	$id   = (int) ( array_values( array_filter( $created, fn( $c ) => 'category' === $c[1] ) )[0][0] ?? 0 );
	$check( $id > 0 && $news === $parent( $id ), 'categoria senza genitore scelto: sotto «News»' );
	$check( ! $english( $news, 'category' ) || $parent( $english( $id, 'category' ) ) === $english( $news, 'category' ), 'categoria inglese: sotto «News» inglese' );
	$args = apply_filters( 'taxonomy_parent_dropdown_args', [ 'selected' => 0, 'show_option_none' => 'Nessuno' ], 'category', 'new' );
	$check( $news === (int) $args['selected'] && ! $args['show_option_none'], 'modulo: «News» già scelto e niente «Nessuno»' );
	$args = apply_filters( 'taxonomy_parent_dropdown_args', [ 'selected' => 3, 'show_option_none' => 'Nessuno' ], 'category', 'edit' );
	$check( 3 === $args['selected'] && 'Nessuno' === $args['show_option_none'], 'modifica di una categoria: come prima' );

	// 6b. Traducendo una news WPML crea la categoria inglese senza genitore: va nel suo gruppo, e WPML non avvisa più (oc:9212)
	global $wpdb, $sitepress;
	$id        = (int) wp_insert_term( 'prova9214 dal giornale', 'category', [ 'parent' => $news ] )['term_id'];
	$created[] = [ $id, 'category' ];
	$trid      = (int) apply_filters( 'wpml_element_trid', null, get_term( $id )->term_taxonomy_id, 'tax_category' );
	$made      = ( new WPML_Update_Term_Action( $wpdb, $sitepress, [ 'term' => 'prova9214 from the paper', 'taxonomy' => 'category', 'lang_code' => 'en-us', 'trid' => $trid ] ) )->execute();
	$created[] = [ (int) $made['term_id'], 'category' ];
	$check( $english( $id, 'category' ) === (int) $made['term_id'] && $parent( (int) $made['term_id'] ) === $english( $news, 'category' ), 'categoria tradotta da WPML: sotto «News» inglese' );
	$check( [] === wpml_get_hierarchy_sync_helper( 'term' )->get_unsynced_elements( 'category', 'it' ), 'nessuna categoria fuori dal suo gruppo' );

	// 6c. Rinominando un termine, un nome che ha già un altro si rifiuta: nel contenuto e nei filtri sarebbero due voci uguali (oc:9212)
	$one = (int) wp_insert_term( 'prova9214 Sentiero uno', 'post_tag' )['term_id'];
	$two = (int) wp_insert_term( 'prova9214 Sentiero due', 'post_tag' )['term_id'];
	array_push( $created, [ $one, 'post_tag' ], [ $two, 'post_tag' ] );
	$check( null !== forestas_term_rename_error( $two, 'post_tag', ' prova9214 sentiero UNO ' ), 'rinominare come un altro tag: errore' );
	$check( str_contains( (string) forestas_term_rename_error( $two, 'post_tag', 'prova9214 Sentiero uno' ), 'prova9214 Sentiero uno' ), 'l\'errore dice quale nome' );
	$check( null === forestas_term_rename_error( $two, 'post_tag', 'prova9214 Sentiero due' ) && null === forestas_term_rename_error( $two, 'post_tag', 'prova9214 Sentiero tre' ), 'lo stesso nome di prima o uno nuovo: va bene' );
	$check( null === forestas_term_rename_error( $news, 'category', 'News' ), 'News: si salva, anche se la «News» doppia ha lo stesso nome' );
	$check( null === forestas_term_rename_error( $english( $id, 'category' ), 'category', 'prova9214 dal giornale' ), 'uguale al nome nell\'altra lingua: va bene' );
	$check( null === forestas_term_rename_error( $two, 'post_tag', '' ), 'nome vuoto: lo dice già WordPress' );

	// 7. «Aggiungi nuova categoria» dentro un contenuto: rifiutata
	$_POST  = $_REQUEST = [ 'action' => 'add-category', 'newcategory' => 'prova9214 al volo' ];
	$result = wp_insert_term( 'prova9214 al volo', 'category', [ 'parent' => $news ] );
	$_POST  = $_REQUEST = [];
	$check( is_wp_error( $result ), 'categoria creata da un contenuto: rifiutata' );

	// 8. La traduzione di un termine fatta dal modulo di WPML, l'import e WP-CLI non chiedono l'inglese
	$result = wp_insert_term( 'prova9214 import', 'post_tag' );
	$check( ! is_wp_error( $result ), 'fuori dal modulo: come prima' );
	is_wp_error( $result ) || $created[] = [ $result['term_id'], 'post_tag' ];
	// Dal link «aggiungi traduzione» WPML disabilita il campo dell'originale (icl_translation_of), che quindi non si invia:
	// arriva solo icl_trid. Dal pannello inglese l'originale si sceglie, e icl_trid è vuoto
	foreach ( [ 'dal link' => [ 'icl_trid' => '5' ], 'scegliendo l\'originale' => [ 'icl_trid' => '', 'icl_translation_of' => '5' ] ] as $how => $fields ) {
		$_POST = $_REQUEST = [ 'action' => 'add-tag', 'taxonomy' => 'post_tag', 'icl_tax_post_tag_language' => 'en-us' ] + $fields;
		$check( 'prova9214 traduzione' === apply_filters( 'pre_insert_term', 'prova9214 traduzione', 'post_tag', [] ), "traduzione dal modulo di WPML, {$how}: non bloccata" );
	}
	$_POST = $_REQUEST = [ 'action' => 'add-tag', 'taxonomy' => 'post_tag', 'icl_tax_post_tag_language' => 'en-us', 'icl_trid' => '', 'icl_translation_of' => 'none' ];
	$check( is_wp_error( apply_filters( 'pre_insert_term', 'prova9214 traduzione', 'post_tag', [] ) ), 'termine nuovo in inglese, senza originale: rifiutato' );
	$_POST  = $_REQUEST = [];

	// 9. Dentro un contenuto: restano i termini che esistono, anche dopo uno sconosciuto
	$known = get_terms( [ 'taxonomy' => 'post_tag', 'number' => 2, 'orderby' => 'count', 'order' => 'DESC', 'fields' => 'names' ] );
	$check( [ 'known' => $known, 'unknown' => [ 'prova9214 ignoto' ] ] === forestas_known_terms( " {$known[0]}, prova9214 ignoto ,{$known[1]}, ", 'post_tag' ), 'nomi: solo quelli che esistono, nell\'ordine' );
	$check( [ 'known' => [], 'unknown' => [] ] === forestas_known_terms( '', 'post_tag' ), 'nessun nome' );
	// Un nome con le virgole («GPS, GPX, GIS e cartografia» fra le tipologie) passa come slug: WordPress divide la stringa di nuovo
	$comma   = wp_insert_term( 'prova9214 GPS, GPX, l\'altro', 'tipologia_da_sapere', [ 'slug' => 'prova9214-virgole' ] );
	$created[] = [ is_wp_error( $comma ) ? 0 : $comma['term_id'], 'tipologia_da_sapere' ];
	$check( ! is_wp_error( $comma ), 'nome con le virgole: termine di prova creato' );
	foreach ( [ 'prova9214 GPS, GPX, l\'altro', 'prova9214 GPS,GPX,l\'altro' ] as $name ) {
		$check( [ 'known' => [ 'prova9214-virgole' ], 'unknown' => [ 'prova9214 ignoto' ] ] === forestas_known_terms( wp_slash( $name ) . ',prova9214 ignoto', 'tipologia_da_sapere' ), "nome con le virgole: {$name} esiste " . wp_json_encode( forestas_known_terms( wp_slash( $name ), 'tipologia_da_sapere' ) ) );
	}
	$check( [ 'known' => [], 'unknown' => [ 'GPX' ] ] === forestas_known_terms( 'GPX', 'tipologia_da_sapere' ), 'nome con le virgole: un pezzo solo non esiste' );
	$_POST = $_REQUEST = [ 'post_type' => 'post', 'tax_input' => [ 'post_tag' => "{$known[0]},prova9214 ignoto,{$known[1]}", 'category' => [ '0', (string) $news ] ] ];
	forestas_filter_submitted_terms();
	$check( "{$known[0]},{$known[1]}" === $_POST['tax_input']['post_tag'] && [ '0', (string) $news ] === $_POST['tax_input']['category'], 'invio di un contenuto: tolto solo il tag sconosciuto' );
	$check( "{$known[0]},{$known[1]}" === $_REQUEST['tax_input']['post_tag'], 'modifica di gruppo: anche in $_REQUEST' );
	ob_start();
	forestas_unknown_terms_notice();
	$notice = (string) ob_get_clean();
	$check( false !== strpos( $notice, 'prova9214 ignoto' ) && false !== strpos( $notice, 'edit-tags.php?taxonomy=post_tag' ), 'avviso con il nome e il link alla pagina Tag: ' . wp_strip_all_tags( $notice ) );
	ob_start();
	forestas_unknown_terms_notice();
	$check( '' === (string) ob_get_clean(), 'avviso: una volta sola' );

	// 9b. «Modifica rapida» risponde senza ricaricare la pagina: si ferma prima di salvare e lo dice accanto ai campi
	$_POST = $_REQUEST = [ 'action' => 'inline-save', 'post_type' => 'post', 'tax_input' => [ 'post_tag' => "{$known[0]},prova9214 ignoto" ] ];
	$stop  = fn() => function ( $message ) {
		throw new RuntimeException( (string) $message );
	};
	add_filter( 'wp_doing_ajax', '__return_true' );
	add_filter( 'wp_die_ajax_handler', $stop );
	try {
		forestas_filter_submitted_terms();
		$said = '';
	} catch ( RuntimeException $e ) {
		$said = $e->getMessage();
	}
	remove_filter( 'wp_doing_ajax', '__return_true' );
	remove_filter( 'wp_die_ajax_handler', $stop );
	$_POST = $_REQUEST = [];
	$check( false !== strpos( $said, 'prova9214 ignoto' ) && false !== strpos( $said, 'edit-tags.php?taxonomy=post_tag' ), 'modifica rapida: si ferma con il nome e il link alla pagina Tag: ' . wp_strip_all_tags( $said ) );
	ob_start();
	forestas_unknown_terms_notice();
	$check( '' === (string) ob_get_clean(), 'modifica rapida: nessun avviso doppio nella pagina dopo' );

	// 10. Il campo nel modulo
	ob_start();
	do_action( 'post_tag_add_form_fields', 'post_tag' );
	$form = (string) ob_get_clean();
	$check( 1 === preg_match( '/form-required/', $form ) && 1 === preg_match( '/<label for="' . FORESTAS_TERM_ENGLISH_FIELD . '">Nome in inglese/', $form ) && false !== strpos( $form, 'aria-required="true"' ), 'modulo: campo «Nome in inglese» obbligatorio' );
	$_GET = [ 'trid' => '12', 'lang' => 'en-us', 'source_lang' => 'it' ];
	ob_start();
	do_action( 'post_tag_add_form_fields', 'post_tag' );
	$check( false === strpos( (string) ob_get_clean(), FORESTAS_TERM_ENGLISH_FIELD ), 'modulo di una traduzione WPML: niente campo in più' );
	$_GET = [];
	do_action( 'wpml_switch_language', 'en-us' );
	ob_start();
	do_action( 'post_tag_add_form_fields', 'post_tag' );
	$form = (string) ob_get_clean();
	$check( false === strpos( $form, '<input' ) && false !== strpos( $form, 'lang=it' ), 'pannello in inglese: invito a passare all\'italiano' );
	$result = $submit( 'post_tag', 'prova9214 solo inglese', 'prova9214 only english' );
	$check( is_wp_error( $result ), 'pannello in inglese: non si crea un termine senza italiano' );
	// 11. Pannello su «Tutte le lingue»: la categoria nuova va sotto la «News» italiana, non sotto quella inglese
	do_action( 'wpml_switch_language', 'all' );
	$args = apply_filters( 'taxonomy_parent_dropdown_args', [ 'selected' => 0 ], 'category', 'new' );
	$check( 'it' === $lang_of( (int) $args['selected'], 'category' ) && 0 === $parent( (int) $args['selected'] ), "tutte le lingue: genitore News italiana ({$args['selected']})" );
	do_action( 'wpml_switch_language', 'it' );

	// 12. Un invio senza accesso (admin-ajax.php) non lascia nulla nel database
	wp_set_current_user( 0 );
	$_POST = $_REQUEST = [ 'tax_input' => [ 'post_tag' => 'prova9214 anonimo' ] ];
	forestas_filter_submitted_terms();
	$_POST = $_REQUEST = [];
	$check( false === get_transient( 'forestas_unknown_terms_0' ), 'senza accesso: nessun avviso salvato' );
	delete_transient( 'forestas_unknown_terms_0' );
	wp_set_current_user( $user );
} finally {
	do_action( 'wpml_switch_language', 'it' );
	[ $_POST, $_REQUEST, $_GET ] = $state;
	remove_filter( 'pre_insert_term', 'forestas_term_names_guard', 10 );
	foreach ( $created as [ $id, $taxonomy ] ) {
		$id && wp_delete_term( $id, $taxonomy );
	}
	foreach ( $wpdb->get_results( "SELECT t.term_id, tt.taxonomy FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt USING ( term_id ) WHERE t.name LIKE 'prova9214 %'" ) as $left ) {
		wp_delete_term( (int) $left->term_id, $left->taxonomy );
	}
	wp_set_current_user( 0 );
	$user && wp_delete_user( $user );
}
$check( 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->terms} WHERE name LIKE 'prova9214 %'" ), 'nessun termine di prova rimasto' );

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

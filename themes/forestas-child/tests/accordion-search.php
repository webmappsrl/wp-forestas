<?php
/**
 * Test (oc:9197): la ricerca del sito trova le voci degli accordion che escono sul sito, nella loro lingua, anche con le
 * parole divise fra descrizione e voci; non trova markup, voci incomplete o contenuti protetti da password.
 * Su contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/accordion-search.php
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
$create = function ( string $type, array $fields = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova accordion', 'post_content' => 'DESCRIZIONE' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
$translate = function ( int $original, int $translation, string $type ): void {
	$trid = apply_filters( 'wpml_element_trid', null, $original, "post_{$type}" );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $translation, 'element_type' => "post_{$type}", 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
};

$search = function ( string $text, string $lang = 'it' ): array {
	$request = new WP_REST_Request( 'GET', '/forestas/v1/search' );
	$request->set_query_params( [ 'q' => $text, 'lang' => $lang, 'per_page' => 50 ] );
	$response = rest_do_request( $request );
	do_action( 'wpml_switch_language', 'it' );
	return array_column( (array) ( $response->get_data()['items'] ?? [] ), 'id' );
};
$a    = 'v0000000a';
$b    = 'v0000000b';
$c    = 'v0000000c';
$post = $create( 'post', [ 'post_content' => 'Descrizione con quarzite9197' ] );
update_post_meta(
	$post,
	FORESTAS_ACCORDION_ITEMS,
	[
		$a => [ 'title' => 'Domanda zafferano9197', 'text' => '<ul><li>mirto9197</li><li>ginepro9197</li></ul> e <strong>lenti</strong>schio9197' ],
		$b => [ 'title' => 'Solo titolo incompleta9197', 'text' => '' ],
		$c => [ 'title' => 'Altra', 'text' => 'corbezzolo9197 & leccio9197' ],
	]
);
update_post_meta( $post, FORESTAS_ACCORDION_TITLES, [ 'g0000000a' => 'Gruppo tamerice9197', 'g0000000b' => 'Vuoto olivastro9197' ] );
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ 'g0000000b' => [ 'position' => '', 'items' => [ $b ] ], 'g0000000a' => [ 'position' => 'before', 'items' => [ $a, $c ] ] ] );
$found = fn( string $text, string $lang = 'it' ): bool => in_array( $post, $search( $text, $lang ), true );

$check( $found( 'zafferano9197' ) && $found( 'mirto9197' ) && $found( 'tamerice9197' ), 'titolo della voce, testo e titolo del gruppo' );
$check( $found( 'lentischio9197' ), 'parola in parte in grassetto' );
$check( $found( 'quarzite9197 corbezzolo9197' ) && $found( 'zafferano9197 quarzite9197 mirto9197' ), 'parole divise fra descrizione e voci' );
$check( ! $found( 'mirto9197ginepro9197' ), 'voci di un elenco non attaccate' );
$check( ! $found( 'quarzite9197 assente9197' ), 'tutte le parole devono esserci' );
$check( ! $found( 'quarzite9197 -corbezzolo9197' ) && $found( 'quarzite9197 -assente9197' ), 'parola esclusa con il meno' );
foreach ( [ 'title', 'text', 'strong', 'v0000000a', 'a:3' ] as $noise ) {
	$check( ! $found( "quarzite9197 {$noise}" ), "«{$noise}» non è testo" );
}
$check( ! $found( 'incompleta9197' ) && ! $found( 'olivastro9197' ), 'voce incompleta e titolo di un gruppo che non esce non trovati' );
$check( ! in_array( $post, array_map( 'intval', ( new WP_Query( [ 's' => 'zafferano9197', 'fields' => 'ids', 'post_type' => 'post' ] ) )->posts ), true ), 'le altre ricerche di WordPress non cambiano' );

// Inglese: le sue voci, e quelle tolte in italiano spariscono anche dalla ricerca
$en = $create( 'post', [ 'post_content' => 'English' ] );
$translate( $post, $en, 'post' );
update_post_meta( $en, FORESTAS_ACCORDION_ITEMS, [ $a => [ 'title' => 'Saffron9197', 'text' => 'Myrtle9197' ] ] );
$check( in_array( $en, $search( 'saffron9197', 'en' ), true ) && ! in_array( $en, $search( 'zafferano9197', 'en' ), true ), 'inglese: voci inglesi' );
update_post_meta( $post, FORESTAS_ACCORDION_ITEMS, [ $c => [ 'title' => 'Altra', 'text' => 'corbezzolo9197' ] ] );
$check( ! $found( 'zafferano9197' ) && $found( 'corbezzolo9197' ) && ! in_array( $en, $search( 'saffron9197', 'en' ), true ), 'voce tolta: non si trova più in nessuna lingua' );

// Password: non si rivela che le voci contengono la parola, nemmeno a chi è entrato nel pannello
wp_update_post( [ 'ID' => $post, 'post_password' => 'segreta' ] );
$check( ! $found( 'corbezzolo9197' ), 'password: non trovato da un visitatore' );
wp_set_current_user( (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );
$check( ! $found( 'corbezzolo9197' ) && $found( 'quarzite9197' ) && $found( 'quarzite9197 -corbezzolo9197' ), 'password: nemmeno da un utente del pannello' );
wp_set_current_user( 0 );

$orphans = $post;
$cleanup();
$check( 0 === (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->postmeta} WHERE post_id = %d", $orphans ) ), 'contenuto cancellato: nessun meta rimasto' );
echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

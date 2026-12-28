<?php
/**
 * Test (oc:9212): filtro «Traduzione inglese» negli elenchi del pannello. Ogni contenuto italiano sta in una sola delle
 * tre voci; il filtro si combina con ricerca e mese, e non c'è quando il pannello non è in italiano. Su contenuti di prova
 * che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/translation-filter.php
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
wp_set_current_user( (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );
do_action( 'wpml_switch_language', 'it' );
global $wpdb;

$insert = function ( string $type, string $status ) use ( &$post_ids ): int {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => $status, 'post_title' => 'Filtroinglese9212', 'post_content' => 'TESTO', 'post_date' => '2020-02-10 10:00:00', 'post_date_gmt' => '2020-02-10 09:00:00' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
$statuses = []; // righe di stato da togliere a fine test
$pair     = function ( string $type, string $it_status, string $en_status, ?array $wpml = null ) use ( $insert, &$statuses, $wpdb ): int {
	$it   = $insert( $type, $it_status );
	$en   = $insert( $type, $en_status );
	$trid = apply_filters( 'wpml_element_trid', null, $it, "post_{$type}" );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $en, 'element_type' => "post_{$type}", 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
	if ( $wpml ) {
		$translation = (int) $wpdb->get_var( $wpdb->prepare( "SELECT translation_id FROM {$wpdb->prefix}icl_translations WHERE element_id = %d AND element_type = %s", $en, "post_{$type}" ) );
		$wpdb->replace( "{$wpdb->prefix}icl_translation_status", [ 'translation_id' => $translation, 'status' => $wpml[0], 'needs_update' => $wpml[1], 'translator_id' => 0, 'md5' => '', 'translation_service' => 'local', 'translation_package' => '' ] );
		$statuses[] = $translation;
	}
	return $it;
};
$find = fn( string $type, string $value, array $args = [] ): array => array_map( 'intval', ( new WP_Query( $args + [ 'post_type' => $type, 'post_status' => [ 'publish', 'future', 'draft', 'pending', 'private' ], 'posts_per_page' => -1, 'fields' => 'ids', 'forestas_english' => $value ] ) )->posts );

try {
	foreach ( FORESTAS_TRANSLATION_FILTER_TYPES as $type ) {
		$cases = [
			'without'  => [
				'senza traduzione'                       => $insert( $type, 'publish' ),
				'bozza senza traduzione'                 => $insert( $type, 'draft' ),
				'inglese nel cestino'                    => $pair( $type, 'draft', 'trash', [ 10, 0 ] ),
				'inglese in bozza, italiano online'      => $pair( $type, 'publish', 'draft', [ 10, 0 ] ),
			],
			'with'     => [
				'inglese in bozza, italiano in bozza'    => $pair( $type, 'draft', 'draft', [ 10, 0 ] ),
				'tradotto con WPML'                      => $pair( $type, 'publish', 'publish', [ 10, 0 ] ),
				'tradotto fuori da WPML, senza stato'    => $pair( $type, 'publish', 'publish' ),
			],
			'outdated' => [
				'italiano cambiato dopo'                 => $pair( $type, 'publish', 'publish', [ 10, 1 ] ),
				'traduzione iniziata e non finita'       => $pair( $type, 'publish', 'publish', [ 2, 0 ] ),
			],
		];
		$found = array_combine( array_keys( $cases ), array_map( fn( $value ) => $find( $type, $value ), array_keys( $cases ) ) );
		foreach ( $cases as $value => $list ) {
			foreach ( $list as $name => $id ) {
				foreach ( $found as $other => $ids ) {
					$check( in_array( $id, $ids, true ) === ( $other === $value ), "{$type}, {$name}: sta in «{$value}», controllo di «{$other}»" );
				}
			}
		}
		$all = $find( $type, '' );
		$sum = array_merge( ...array_values( $found ) );
		$check( count( $sum ) === count( array_unique( $sum ) ) && count( $sum ) === count( $all ), "{$type}: le tre voci insieme sono tutto l'elenco (" . count( $sum ) . ' su ' . count( $all ) . ')' );
	}
	$all = $find( 'post', '' );
	$check( $all === $find( 'post', 'altro' ), 'valore sconosciuto: elenco intero' );
	$own = $find( 'post', 'without', [ 's' => 'Filtroinglese9212' ] );
	$check( 4 === count( $own ), 'con la ricerca: intersezione' );
	$check( 4 === count( $find( 'post', 'without', [ 'm' => '202002' ] ) ), 'con il mese: intersezione' );
	$term = wp_insert_term( 'Filtroinglese9212', 'category' );
	wp_set_post_terms( $own[0], [ $term['term_id'] ], 'category' );
	$check( [ $own[0] ] === $find( 'post', 'without', [ 'cat' => $term['term_id'] ] ) && [] === $find( 'post', 'with', [ 'cat' => $term['term_id'] ] ), 'con la categoria: intersezione' );
	wp_delete_term( $term['term_id'], 'category' );

	// Tendina
	$select = function ( string $type, string $value ): string {
		$_GET = '' === $value ? [] : [ 'forestas_english' => $value ];
		ob_start();
		forestas_translation_filter_select( $type );
		$_GET = [];
		return (string) ob_get_clean();
	};
	$html = $select( 'post', 'outdated' );
	$check( 1 === preg_match( '#<label class="screen-reader-text" for="forestas-english">Traduzione inglese</label>#', $html ), 'etichetta della tendina' );
	$check( 1 === preg_match( '#<option value="">Traduzione inglese: tutte</option>#', $html ), 'prima voce' );
	$check( 1 === substr_count( $html, "selected='selected'" ) && 1 === preg_match( '#<option value="outdated"[^>]*selected[^>]*>Inglese da aggiornare</option>#', $html ), 'la voce scelta resta selezionata' );
	$check( str_contains( $html, '>Con inglese<' ) && str_contains( $html, '>Senza inglese<' ), 'le altre voci' );
	$check( '' !== $select( 'slide', '' ) && '' === $select( 'attachment', '' ), 'la tendina c\'è anche sulle slide, non sui media' );
	$check( forestas_translation_filter_ready( $wpdb->prefix ) && ! forestas_translation_filter_ready( 'non_esiste_' ), 'senza le tabelle di WPML il filtro non c\'è' );
	foreach ( [ 'en-us', 'all' ] as $lang ) {
		do_action( 'wpml_switch_language', $lang );
		$check( '' === $select( 'post', '' ), "pannello in «{$lang}»: niente tendina" );
		$check( count( $find( 'post', '' ) ) === count( $find( 'post', 'without' ) ), "pannello in «{$lang}»: niente filtro" );
	}
	do_action( 'wpml_switch_language', 'it' );

	// Il valore arriva dall'indirizzo solo nella query principale dell'elenco
	$GLOBALS['pagenow'] = 'edit.php';
	set_current_screen( 'edit-post' );
	$_GET  = [ 'forestas_english' => 'without' ];
	$query = new WP_Query();
	$query->query = []; // WPML la legge
	$query->set( 'post_type', 'post' );
	$old                     = $GLOBALS['wp_the_query'];
	$GLOBALS['wp_the_query'] = $query;
	do_action_ref_array( 'pre_get_posts', [ &$query ] );
	$other = new WP_Query();
	$other->query = [];
	$other->set( 'post_type', 'post' );
	do_action_ref_array( 'pre_get_posts', [ &$other ] );
	$GLOBALS['wp_the_query'] = $old;
	$_GET                    = [];
	$check( 'without' === $query->get( 'forestas_english' ) && '' === $other->get( 'forestas_english' ), 'il filtro vale solo per l\'elenco' );
} finally {
	foreach ( $statuses as $translation ) {
		$wpdb->delete( "{$wpdb->prefix}icl_translation_status", [ 'translation_id' => $translation ] );
	}
}

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

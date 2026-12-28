<?php
/**
 * Test (oc:9201, R11): ordine delle slide dalla lista della dashboard. Lo spostamento di una o più righe tiene al loro
 * posto le slide che la lista non mostra (altre pagine, filtri), rinumera l'ordine delle slide italiane da 1 (da lì una
 * slide nuova, con 0, va in cima) e lo copia sulle traduzioni; la posizione nella home conta solo le slide pubblicate e mostrate nello slider; si ordina solo nella
 * lista italiana e con il permesso di modificare ogni slide.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/slide-order.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella le slide di prova e rimette l'ordine delle slide vere.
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

foreach ( [ 'forestas_slide_reorder', 'forestas_slide_save_order', 'forestas_slide_home_positions', 'forestas_slide_ids_in_order', 'forestas_slide_apply_order' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

// Spostamento puro: le righe mostrate tornano nei loro posti, nell'ordine nuovo; le altre restano dove sono
$check( [ 1, 4, 2, 3, 5 ] === forestas_slide_reorder( [ 1, 2, 3, 4, 5 ], [ 4, 2, 3 ] ), 'righe mostrate riordinate, le altre ferme' );
$check( null === forestas_slide_reorder( [ 1, 2, 3 ], [ 2, 9 ] ), 'riga che non è fra le slide: rifiutato' );
$check( null === forestas_slide_reorder( [ 1, 2, 3 ], [ 2, 2 ] ), 'riga ripetuta: rifiutato' );
$check( null === forestas_slide_reorder( [ 1, 2, 3 ], [] ), 'nessuna riga: rifiutato' );

// Ordine di tutte le slide, da rimettere alla fine
$all_slides = get_posts( [ 'post_type' => 'slide', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ] );
$saved      = [];
foreach ( $all_slides as $slide_id ) {
	$saved[ (int) $slide_id ] = (int) get_post_field( 'menu_order', $slide_id );
}
$created    = [];
$saved_user = get_current_user_id();
$cleanup    = function () use ( &$created, $saved, $saved_user ) {
	global $wpdb;
	foreach ( $created as $created_id ) {
		wp_delete_post( $created_id, true );
	}
	foreach ( $saved as $slide_id => $order ) {
		$wpdb->update( $wpdb->posts, [ 'menu_order' => $order ], [ 'ID' => $slide_id ], [ '%d' ], [ '%d' ] );
		clean_post_cache( $slide_id );
	}
	wp_set_current_user( $saved_user );
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

$slide = function ( string $title, string $status, string $visible, int $order, string $lang = 'it', ?int $original = null ) use ( &$created ) {
	$id = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => $status, 'post_title' => $title, 'menu_order' => $order ] );
	update_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, $visible );
	update_post_meta( $id, '_thumbnail_id', 1 ); // senza foto la home non la mostra (oc:9212)
	$trid = $original ? apply_filters( 'wpml_element_trid', null, $original, 'post_slide' ) : false;
	do_action(
		'wpml_set_element_language_details',
		[
			'element_id'           => $id,
			'element_type'         => 'post_slide',
			'trid'                 => $trid,
			'language_code'        => $lang,
			'source_language_code' => $original ? 'it' : null,
		]
	);
	$created[] = $id;
	return $id;
};
$a       = $slide( 'Ordine A 9201', 'publish', '1', 1000 );
$b       = $slide( 'Ordine B 9201', 'publish', '1', 1001 );
$c       = $slide( 'Ordine C 9201', 'publish', '1', 1002 );
$hidden  = $slide( 'Ordine nascosta 9201', 'publish', '0', 1003 );
$draft   = $slide( 'Ordine bozza 9201', 'draft', '1', 1004 );
$a_en    = $slide( 'Order A 9201', 'publish', '1', 1000, 'en-us', $a );
$italian = forestas_slide_ids_in_order( 'it' );
$check( array_slice( $italian, -5 ) === [ $a, $b, $c, $hidden, $draft ] && ! in_array( $a_en, $italian, true ), 'slide italiane in ordine di home, bozze comprese, senza le inglesi' );

// Salvataggio: numeri da 1 nell'ordine dato, copiati sulla traduzione
forestas_slide_save_order( [ $c, $a, $b ] );
$check(
	1 === (int) get_post_field( 'menu_order', $c ) && 2 === (int) get_post_field( 'menu_order', $a ) && 3 === (int) get_post_field( 'menu_order', $b ),
	'ordine salvato da 1'
);
$check( 2 === (int) get_post_field( 'menu_order', $a_en ), 'la traduzione inglese prende lo stesso numero' );

// Posizione nella home: solo pubblicate e mostrate, nell'ordine della home
$positions = forestas_slide_home_positions( 'it' );
$check(
	isset( $positions[ $c ], $positions[ $a ], $positions[ $b ] ) && $positions[ $c ] < $positions[ $a ] && $positions[ $a ] < $positions[ $b ],
	'posizioni nella home nello stesso ordine'
);
$check( ! isset( $positions[ $hidden ] ) && ! isset( $positions[ $draft ] ), 'nessuna posizione per una slide nascosta o in bozza' );

// Richiesta dalla lista: permessi e lingua
wp_set_current_user( 0 );
$check( is_wp_error( forestas_slide_apply_order( [ $b, $a ] ) ), 'senza permesso di modifica: rifiutato' );
$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
$check( is_wp_error( forestas_slide_apply_order( [ $a_en, $a ] ) ), 'slide inglese nella richiesta: rifiutato' );
$result = forestas_slide_apply_order( [ $b, $c ] );
$after  = forestas_slide_ids_in_order( 'it' );
$check(
	is_array( $result ) && array_search( $b, $after, true ) < array_search( $a, $after, true ) && array_search( $a, $after, true ) < array_search( $c, $after, true )
		&& range( 1, count( $after ) ) === array_map( fn( $id ) => (int) get_post_field( 'menu_order', $id ), $after ),
	'richiesta dalla lista con B e C scambiate: B, A, C, tutte rinumerate da 1'
);
$check(
	is_array( $result ) && $result[ $b ]['position'] > 0 && $result[ $b ]['position'] < $result[ $c ]['position'] && 0 === $result[ $draft ]['position']
		&& (int) get_post_field( 'menu_order', $b ) === $result[ $b ]['order'],
	'la risposta porta numero e posizione nella home, 0 per la bozza'
);
$check( '' !== forestas_slide_position_label( $draft, 0, 3 ) && '2 di 5' === forestas_slide_in_language( 'it', fn() => forestas_slide_position_label( $b, 2, 5 ) ), 'testo della posizione: «2 di 5», o il motivo se non è nella home' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

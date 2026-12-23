<?php
/**
 * Test (oc:9214): pagina «Schede» sotto «Da sapere»: quante voci mostrano «Norme di comportamento» e «FAQ», da 1 a 50, uguali
 * in italiano e in inglese; 6 finché nessuno le cambia. Un valore non valido lascia quello di prima.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/tab-counts-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette tutto com'era.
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

if ( ! function_exists( 'forestas_tab_count' ) ) {
	echo "FAIL: forestas_tab_count non esiste\n";
	exit( 1 );
}

$rules  = 'da-sapere-norme-di-comportamento';
$faq    = 'da-sapere-faq';
$option = get_option( FORESTAS_TAB_COUNTS_OPTION, null );
$post   = $_POST;
$users  = [];
$count  = fn( string $key ): int => (int) ( forestas_page_grids( forestas_pagina_per_chiave( $key ) )[0]['quanti'] ?? 0 );

try {
	delete_option( FORESTAS_TAB_COUNTS_OPTION );

	// 1. Senza scelte: 6 e 6; «Come organizzare l'escursione» 4
	$check( 6 === $count( $rules ) && 6 === $count( $faq ), 'senza scelte: 6 voci' );
	$check( 4 === $count( 'da-sapere' ), '«Come organizzare l\'escursione»: 4' );

	// 2. Un numero salvato vale nelle due lingue e solo per la sua scheda
	$check( [] === forestas_tab_counts_save( [ $rules => '6', $faq => ' 10 ' ] ), '10 si salva' );
	$check( 6 === $count( $rules ) && 10 === $count( $faq ), 'FAQ: 10 voci, norme ancora 6' );
	do_action( 'wpml_switch_language', 'en-us' );
	$check( 10 === $count( $faq ), 'FAQ in inglese: 10 voci' );
	do_action( 'wpml_switch_language', 'it' );

	// 3. Valori non validi: errore sul campo, resta il numero di prima, l'altro campo si salva
	foreach ( [ '0', '51', '-3', 'abc', '', '7.5' ] as $typed ) {
		$errors = forestas_tab_counts_save( [ $rules => '8', $faq => $typed ] );
		$check( [ $faq ] === array_keys( $errors ) && 10 === $count( $faq ) && 8 === $count( $rules ), "«{$typed}»: errore, resta 10" );
	}
	$check( [] === forestas_tab_counts_save( [ $rules => '1', $faq => '50' ] ) && 1 === $count( $rules ) && 50 === $count( $faq ), '1 e 50 sono validi' );

	// 4. Le schede che non si scelgono restano come sono
	update_option( FORESTAS_TAB_COUNTS_OPTION, [ 'da-sapere' => 20, $faq => 999 ] );
	$check( 4 === $count( 'da-sapere' ) && 6 === $count( $faq ), 'option con una chiave estranea o un numero fuori misura: valori predefiniti' );

	// 5. Permessi e nonce
	$submit = function ( string $role, ?string $nonce ) use ( &$users, $faq, $rules ): ?array {
		$users[] = $id = wp_insert_user( [ 'user_login' => 'prova-9214-' . $role . count( $users ), 'user_pass' => wp_generate_password(), 'role' => $role ] );
		wp_set_current_user( $id );
		$_POST = [ 'forestas_tab_counts' => [ $rules => '6', $faq => '12' ] ] + ( null === $nonce ? [ FORESTAS_TAB_COUNTS_NONCE => wp_create_nonce( FORESTAS_TAB_COUNTS_NONCE ) ] : ( '' === $nonce ? [] : [ FORESTAS_TAB_COUNTS_NONCE => $nonce ] ) );
		return forestas_tab_counts_handle_submit();
	};
	delete_option( FORESTAS_TAB_COUNTS_OPTION );
	$check( null === $submit( 'author', null ) && 6 === $count( $faq ), 'un autore non salva' );
	$check( null === $submit( 'editor', '' ) && null === $submit( 'editor', 'falso' ) && 6 === $count( $faq ), 'senza nonce valido non si salva' );
	$check( [] === $submit( 'editor', null ) && 12 === $count( $faq ), 'un editor salva' );

	// 6. La pagina: due campi con etichetta, limiti e aiuto collegato
	$_POST = [];
	ob_start();
	forestas_tab_counts_page();
	$html = (string) ob_get_clean();
	$check( 2 === preg_match_all( '/<input type="number"[^>]* min="1" max="50"[^>]* aria-describedby="[^"]+"/', $html ) && false !== strpos( $html, 'value="12"' ), 'pagina: due campi numerici da 1 a 50 con il valore salvato' );
	$check( 1 === preg_match( '#<label for="forestas-tab-count-da-sapere-faq">FAQ</label>#', $html ), 'pagina: etichetta del campo' );
} finally {
	$_POST = $post;
	wp_set_current_user( 0 );
	null === $option ? delete_option( FORESTAS_TAB_COUNTS_OPTION ) : update_option( FORESTAS_TAB_COUNTS_OPTION, $option );
	require_once ABSPATH . 'wp-admin/includes/user.php';
	array_map( 'wp_delete_user', $users );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

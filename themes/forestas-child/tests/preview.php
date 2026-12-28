<?php
/**
 * Test (oc:9212): «Anteprima» di un contenuto già pubblicato. Chi l'ha chiesta vede titolo, testo e riassunto appena scritti;
 * un visitatore non li vede mai, e con l'indirizzo dell'anteprima riceve un errore. Le pagine si chiedono al sito, su
 * contenuti di prova che cancella. Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/preview.php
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
$session  = [];
$cleanup  = function () use ( &$post_ids, &$session ) {
	$_POST = [];
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	$post_ids = [];
	if ( $session ) {
		$session[0]->destroy( $session[1] );
		$session = [];
	}
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

require_once ABSPATH . 'wp-admin/includes/admin.php';
$editors = get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] );
$user_id = (int) ( $editors[0] ?? 0 );
wp_set_current_user( $user_id );
// Una sessione breve del redattore, come dal browser: il codice dell'anteprima vale solo per lei
$manager  = WP_Session_Tokens::get_instance( $user_id );
$expires  = time() + 300;
$token    = $manager->create( $expires );
$session  = [ $manager, $token ];
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user_id, $expires, 'logged_in', $token );

$get = function ( string $url, bool $signed_in ): array {
	$parts    = wp_parse_url( $url );
	$headers  = [ 'Host' => $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) ] + ( $signed_in ? [ 'Cookie' => LOGGED_IN_COOKIE . '=' . rawurlencode( $_COOKIE[ LOGGED_IN_COOKIE ] ) ] : [] );
	$response = wp_remote_get( 'http://127.0.0.1' . $parts['path'] . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' ), [ 'timeout' => 30, 'redirection' => 0, 'headers' => $headers ] );
	return [ (int) wp_remote_retrieve_response_code( $response ), html_entity_decode( (string) wp_remote_retrieve_body( $response ), ENT_QUOTES, 'UTF-8' ) ];
};
$heading = fn( string $html ): string => preg_match( '#<h1[^>]*>(.*?)</h1>#s', $html, $match ) ? trim( wp_strip_all_tags( $match[1] ) ) : '';

foreach ( [ 'post', 'page', 'evento', 'da_sapere' ] as $type ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => "Prova anteprima {$type}", 'post_content' => '<p>TESTO PUBBLICATO</p>', 'post_excerpt' => 'RIASSUNTO PUBBLICATO' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	if ( 'evento' === $type ) {
		update_post_meta( $id, FORESTAS_META_EVENTO_INIZIO, '2027-05-10' );
	}
	wp_create_post_autosave( [ 'post_ID' => $id, 'post_type' => $type, 'post_title' => "Prova anteprima {$type} nuova", 'post_content' => '<p>TESTO NUOVO</p>', 'post_excerpt' => 'RIASSUNTO NUOVO' ] );
	$url = get_preview_post_link( $id, [ 'preview_id' => $id, 'preview_nonce' => wp_create_nonce( 'post_preview_' . $id ) ] );

	[ $status, $html ] = $get( $url, true );
	$check( 200 === $status && str_contains( $html, 'TESTO NUOVO' ) && ! str_contains( $html, 'TESTO PUBBLICATO' ), "{$type}, anteprima: il testo appena scritto ({$status})" );
	$check( "Prova anteprima {$type} nuova" === $heading( $html ), "{$type}, anteprima: il titolo appena scritto, non «{$heading( $html )}»" );
	$check( str_contains( $html, 'RIASSUNTO NUOVO' ) && ! str_contains( $html, 'RIASSUNTO PUBBLICATO' ), "{$type}, anteprima: il riassunto appena scritto" );

	// Con il codice di un altro WordPress risponde 403; senza codice dà la pagina normale, o ci porta con un 301
	$cases = [
		'pagina normale, redattore'          => [ get_permalink( $id ), true, 200 ],
		'pagina normale, visitatore'         => [ get_permalink( $id ), false, 200 ],
		'indirizzo anteprima, visitatore'    => [ $url, false, 403 ],
		'anteprima senza codice, visitatore' => [ add_query_arg( 'preview', 'true', get_permalink( $id ) ), false, 'page' === $type ? 200 : 301 ],
	];
	foreach ( $cases as $case => [ $address, $signed_in, $expected ] ) {
		[ $status, $html ] = $get( $address, $signed_in );
		$check( ! str_contains( $html, 'TESTO NUOVO' ) && ! str_contains( $html, "Prova anteprima {$type} nuova" ) && ! str_contains( $html, 'RIASSUNTO NUOVO' ), "{$type}, {$case}: niente di non pubblicato ({$status})" );
		$check( $expected === $status && ( 200 === $expected ) === str_contains( $html, 'TESTO PUBBLICATO' ), "{$type}, {$case}: risposta {$status}, attesa {$expected}, con il testo pubblicato solo se 200" );
	}
}

// Pagina inglese: come le italiane, e il titolo nuovo anche nella scheda del browser
$tab     = fn( string $html ): string => preg_match( '#<title>(.*?)</title>#s', $html, $match ) ? $match[1] : '';
$preview = function ( int $id, string $title ) use ( $get ): string {
	wp_create_post_autosave( [ 'post_ID' => $id, 'post_type' => 'page', 'post_title' => $title, 'post_content' => '<p>TESTO NUOVO</p>', 'post_excerpt' => '' ] );
	return $get( (string) get_preview_post_link( $id, [ 'preview_id' => $id, 'preview_nonce' => wp_create_nonce( 'post_preview_' . $id ) ] ), true )[1];
};
$pages = [];
foreach ( [ 'it' => '', 'en-us' => '', 'password' => 'prova' ] as $case => $password ) {
	$pages[ $case ] = (int) wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => "Prova anteprima {$case}", 'post_content' => '<p>TESTO PUBBLICATO</p>', 'post_password' => $password ] );
	$post_ids[]     = $pages[ $case ];
}
do_action( 'wpml_set_element_language_details', [ 'element_id' => $pages['en-us'], 'element_type' => 'post_page', 'trid' => apply_filters( 'wpml_element_trid', null, $pages['it'], 'post_page' ), 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
foreach ( [ 'it', 'en-us' ] as $case ) {
	do_action( 'wpml_switch_language', $case ); // l'indirizzo dell'anteprima segue la lingua del pannello
	$html = $preview( $pages[ $case ], "Prova anteprima {$case} nuova" );
	$check( str_contains( $html, 'TESTO NUOVO' ) && "Prova anteprima {$case} nuova" === $heading( $html ), "pagina {$case}: titolo e testo appena scritti" );
	$check( str_starts_with( $tab( $html ), "Prova anteprima {$case} nuova" ), "pagina {$case}: titolo nuovo nella scheda del browser, non «{$tab( $html )}»" );
}
do_action( 'wpml_switch_language', 'it' );
$title = $heading( $preview( $pages['password'], 'Prova anteprima password nuova' ) );
$check( str_ends_with( $title, ': Prova anteprima password nuova' ), "pagina con password: titolo appena scritto, non «{$title}»" );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

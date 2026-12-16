<?php
/**
 * Test (oc:9152): una pagina senza un template scelto si mostra con «Pagina di testo», quindi con titolo e testata.
 * - pagina nuova, in italiano e nella traduzione inglese: h1, riassunto, testo e allegati nella pagina pubblica;
 * - un template scelto resta, anche «Mostra il contenuto così com'è» (0); la Home non ne prende uno;
 * - una pagina il cui template non esiste più prende «Pagina di testo»;
 * - news, eventi e «da sapere» tengono quello delle Theme Options; header e footer non cambiano.
 * Le pagine pubbliche si scaricano dal server web del container. Cancella i contenuti di prova.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/page-template.php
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

$template = fn( int $id, string $area = 'content' ) => us_get_page_area_id( $area, [ 'page_type' => 'post', 'post_type' => get_post_type( $id ), 'post_ID' => $id ] );
$create   = function ( string $title, array $fields = [] ) use ( &$post_ids ): int {
	$id         = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => sanitize_title( $title ), 'post_content' => 'Testo della pagina di prova.', 'post_excerpt' => 'Sottotitolo di prova.' ] + $fields );
	$post_ids[] = $id;
	return $id;
};
// HTML della pagina pubblica, chiesto al server web del container con l'host del sito
$html = function ( string $url ): string {
	$response = wp_remote_get( 'http://127.0.0.1' . wp_parse_url( $url, PHP_URL_PATH ), [ 'headers' => [ 'Host' => wp_parse_url( home_url(), PHP_URL_HOST ) . ':' . wp_parse_url( home_url(), PHP_URL_PORT ) ], 'timeout' => 60, 'redirection' => 0 ] );
	return 200 === wp_remote_retrieve_response_code( $response ) ? wp_remote_retrieve_body( $response ) : '';
};
// Codice WPML dell'inglese: non è «en» su tutti i siti
$english_code = (string) ( current( array_filter( array_keys( (array) apply_filters( 'wpml_active_languages', null, [ 'skip_missing' => 0 ] ) ), fn( $code ) => str_starts_with( (string) $code, 'en' ) ) ) ?: '' );
$titles       = fn( string $page ): array => preg_match_all( '/<h1[^>]*>(.*?)<\/h1>/s', $page, $m ) ? array_map( 'trim', $m[1] ) : [];

try {
	$text_template = (int) ( get_posts( [ 'post_type' => 'us_content_template', 'meta_key' => '_wp_forestas_chiave', 'meta_value' => 'template-pagina-testo', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ] )[0] ?? 0 );
	$check( $text_template > 0, 'nel sito c\'è il template «Pagina di testo»' );

	// Pagina nuova: nessun campo di Impreza, come quella di chi non vede «Layout pagina»
	$attachment = (int) ( get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'application/pdf', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0 );
	$new        = $create( 'Test oc9152 pagina nuova' );
	update_post_meta( $new, FORESTAS_META_ALLEGATI, [ $attachment ] );
	$check( $text_template === (int) $template( $new ), 'pagina nuova: template «Pagina di testo»' );
	$page = $html( get_permalink( $new ) );
	$check( [ 'Test oc9152 pagina nuova' ] === $titles( $page ), 'pagina nuova: un solo h1 con il titolo' );
	$check( str_contains( $page, 'class="forestas-testata ' ), 'pagina nuova: testata' );
	$check( str_contains( $page, 'Sottotitolo di prova.</p>' ), 'pagina nuova: riassunto nella testata' );
	$check( 1 === substr_count( $page, 'Testo della pagina di prova.' ), 'pagina nuova: testo una volta sola' );
	$check( ! $attachment || str_contains( $page, 'forestas-allegat' ), 'pagina nuova: allegati' );

	// Traduzione inglese, collegata come la collega WPML
	$english = $create( 'Test oc9152 new page' );
	$trid    = apply_filters( 'wpml_element_trid', null, $new, 'post_page' );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $english, 'element_type' => 'post_page', 'trid' => $trid, 'language_code' => $english_code, 'source_language_code' => 'it' ] );
	clean_post_cache( $english );
	$check( $text_template === (int) $template( $english ), 'traduzione: template «Pagina di testo»' );
	do_action( 'wpml_switch_language', $english_code );
	$url = get_permalink( $english );
	do_action( 'wpml_switch_language', apply_filters( 'wpml_default_language', null ) );
	$page = $html( $url );
	$check( str_contains( (string) $url, '/en/' ) && [ 'Test oc9152 new page' ] === $titles( $page ), 'traduzione: un solo h1 con il titolo' );

	// Ogni template scelto resta
	foreach ( get_posts( [ 'post_type' => 'us_content_template', 'numberposts' => -1, 'fields' => 'ids' ] ) as $chosen ) {
		update_post_meta( $new, 'us_content_id', $chosen );
		$check( $chosen === (int) $template( $new ), "template scelto: resta {$chosen}" );
	}
	update_post_meta( $new, 'us_content_id', '0' );
	$check( '0' === (string) $template( $new ), 'template scelto: resta «Mostra il contenuto così com\'è»' );
	update_post_meta( $new, 'us_content_id', PHP_INT_MAX );
	$check( $text_template === (int) $template( $new ), 'template che non esiste più: «Pagina di testo»' );

	// Home: composta con Impreza, senza template
	$home = (int) get_option( 'page_on_front' );
	$check( ! $template( $home ), 'Home: nessun template' );
	$home_en = (int) apply_filters( 'wpml_object_id', $home, 'page', false, $english_code );
	$check( $home_en > 0 && $home_en !== $home && ! $template( $home_en ), 'Home in inglese: nessun template' );
	foreach ( [ home_url( '/' ), apply_filters( 'wpml_permalink', home_url( '/' ), $english_code ) ] as $url ) {
		$page = $html( $url );
		$check( '' !== $page && ! str_contains( $page, 'forestas-pagina-testo' ), "Home: non diventa una pagina di testo ({$url})" );
	}

	// Gli altri tipi e le altre aree non cambiano
	foreach ( [ 'post', 'evento', 'da_sapere' ] as $post_type ) {
		$id       = wp_insert_post( [ 'post_type' => $post_type, 'post_status' => 'draft', 'post_title' => 'Test oc9152' ] );
		$post_ids[] = $id;
		$check( (string) us_get_option( "content_{$post_type}_id" ) === (string) $template( $id ), "{$post_type}: template delle Theme Options" );
	}
	delete_post_meta( $new, 'us_content_id' );
	foreach ( [ 'header', 'footer' ] as $area ) {
		$check( (string) us_get_option( "{$area}_id" ) === (string) $template( $new, $area ), "pagina nuova: {$area} delle Theme Options" );
	}
} finally {
	$cleanup();
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

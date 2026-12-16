<?php
/**
 * Test (oc:9152): un contenuto «Protetto da password» non mostra niente a chi non ha la password. Per news, eventi,
 * «da sapere» e pagine (con «Pagina di testo» e senza template scelto) la pagina pubblica ha titolo e modulo della
 * password, ma non riassunto, testo, tag, luogo, allegati, collegamenti e galleria; con la password giusta ci sono.
 * Le pagine si scaricano dal server web del container. Cancella i contenuti di prova.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/password.php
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

require_once ABSPATH . WPINC . '/class-phpass.php';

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

// HTML pubblico, senza password o con il cookie che lascia il modulo (wp-login.php?action=postpass)
$html = function ( int $id, string $password = '' ): string {
	$headers = [ 'Host' => wp_parse_url( home_url(), PHP_URL_HOST ) . ':' . wp_parse_url( home_url(), PHP_URL_PORT ) ];
	if ( '' !== $password ) {
		$headers['Cookie'] = 'wp-postpass_' . COOKIEHASH . '=' . rawurlencode( ( new PasswordHash( 8, true ) )->HashPassword( $password ) );
	}
	$response = wp_remote_get( 'http://127.0.0.1' . wp_parse_url( get_permalink( $id ), PHP_URL_PATH ), [ 'headers' => $headers, 'timeout' => 60, 'redirection' => 0 ] );
	return 200 === wp_remote_retrieve_response_code( $response ) ? wp_remote_retrieve_body( $response ) : '';
};

try {
	$file     = (int) ( get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'application/pdf', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0 );
	$image    = (int) ( get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0 );
	$template = (int) ( get_posts( [ 'post_type' => 'us_content_template', 'meta_key' => '_wp_forestas_chiave', 'meta_value' => 'template-pagina-testo', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0 );
	$check( $file > 0 && $image > 0 && $template > 0, 'allegato, immagine e template di prova presenti' );

	foreach ( [ 'post' => 'post', 'evento' => 'evento', 'da_sapere' => 'da_sapere', 'pagina di testo' => 'page', 'pagina senza template' => 'page' ] as $case => $post_type ) {
		$id         = wp_insert_post( [ 'post_type' => $post_type, 'post_status' => 'publish', 'post_title' => "Prova protetta {$case}", 'post_content' => 'Testo riservato.', 'post_excerpt' => 'Riassunto riservato.', 'post_password' => 'prova-9152', 'tags_input' => 'page' === $post_type ? [] : [ 'tag-riservato-9152' ] ] );
		$post_ids[] = $id;
		update_post_meta( $id, FORESTAS_META_ALLEGATI, [ $file ] );
		update_post_meta( $id, FORESTAS_META_GALLERIA, [ $image ] );
		update_post_meta( $id, FORESTAS_META_COLLEGAMENTI, [ [ 'url' => 'https://example.test/riservato', 'titolo' => 'Collegamento riservato' ] ] );
		update_post_meta( $id, FORESTAS_META_EVENTO_LUOGO, [ 'locality' => 'Luogo riservato' ] );
		if ( 'pagina di testo' === $case ) {
			update_post_meta( $id, 'us_content_id', $template );
		}

		$secrets = array_filter(
			[
				'riassunto' => 'Riassunto riservato.',
				'testo'     => 'Testo riservato.',
				'allegati'  => 'class="forestas-file"',
				'galleria'  => 'class="forestas-galleria"',
				'collegamenti' => 'page' === $post_type ? '' : 'Collegamento riservato',
				'tag'       => 'post' === $post_type ? 'tag-riservato-9152' : '',
				'luogo'     => 'evento' === $post_type ? 'Luogo riservato' : '',
			]
		);
		$closed = $html( $id );
		$open   = $html( $id, 'prova-9152' );
		$leaks  = array_keys( array_filter( $secrets, fn( string $text ): bool => str_contains( $closed, $text ) ) );
		$missed = array_keys( array_filter( $secrets, fn( string $text ): bool => ! str_contains( $open, $text ) ) );
		$check( [] === $leaks, "{$case}: senza password non si vede niente (" . implode( ', ', $leaks ) . ')' );
		$check( 1 === substr_count( $closed, 'class="post-password-form"' ), "{$case}: un solo modulo della password" );
		$check( str_contains( $closed, "Prova protetta {$case}</h1>" ), "{$case}: il titolo resta" );
		$check( [] === $missed && ! str_contains( $open, 'post-password-form' ), "{$case}: con la password si vede tutto (" . implode( ', ', $missed ) . ')' );
	}
} finally {
	$cleanup();
	$tag = get_term_by( 'name', 'tag-riservato-9152', 'post_tag' );
	if ( $tag ) {
		wp_delete_term( $tag->term_id, 'post_tag' );
	}
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

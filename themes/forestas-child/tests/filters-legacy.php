<?php
/**
 * Test (oc:9239): gli indirizzi dei filtri di prima di oc:9239 con più valori, che i bot hanno in memoria, danno 410 con una pagina
 * leggera di Apache, senza avviare WordPress (docker/configs/php/vhost.conf); quelli con un valore solo si aprono ancora. Dopo una
 * modifica a quel file va ricostruita l'immagine: scripts/wordpress-up.sh di forestas. Le pagine si chiedono al sito locale
 * (127.0.0.1 nel container).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/filters-legacy.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128), come gli altri test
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

$get = function ( string $url ): array {
	$response = wp_remote_get( 'http://127.0.0.1' . $url, [ 'timeout' => 30, 'redirection' => 0, 'headers' => [ 'Host' => (string) wp_parse_url( home_url(), PHP_URL_HOST ) . ':' . (int) wp_parse_url( home_url(), PHP_URL_PORT ) ] ] );
	return [ (int) wp_remote_retrieve_response_code( $response ), (string) wp_remote_retrieve_body( $response ) ];
};

$gone = [ '/tutte-le-news/?tag=a,b', '/tutte-le-news/?tag=a%2Cb', '/tutte-le-news/page/3/?tipologia=a&anno=2026', '/tutti-i-da-sapere/?q=x&tipologia=a&tag=b', '/enti/?argomento=comune,gal', '/en/eventi/?tag=a,b' ];
$open = [ '/tutte-le-news/?tag=a', '/tutte-le-news/?anno=&tipologia=news', '/tutte-le-news/?q=a,b&tag=a', '/tutte-le-news/?tags=a,b&years=2026', '/enti/?entity-types=comune,gal', '/cerca-nel-sito/?q=parco&entity-type=comune,gal' ];
foreach ( $gone as $url ) {
	[ $status, $body ] = $get( $url );
	$text              = str_starts_with( $url, '/en/' ) ? [ '<html lang="en">', 'This address is no longer valid' ] : [ '<html lang="it">', 'Questo indirizzo non è più valido' ];
	$check( 410 === $status, "{$url}: 410 ({$status})" );
	$check( strlen( $body ) < 3072 && ! str_contains( $body, 'wp-content' ), "{$url}: pagina leggera, senza WordPress (" . strlen( $body ) . ' byte)' );
	$check( str_contains( $body, $text[0] ) && str_contains( $body, $text[1] ) && str_contains( $body, '<a href="./">' ), "{$url}: testo nella sua lingua e link all'elenco" );
}
foreach ( $open as $url ) {
	[ $status, $body ] = $get( $url );
	$check( 200 === $status && str_contains( $body, 'wp-content' ), "{$url}: si apre ({$status})" );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

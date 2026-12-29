<?php
/**
 * Test (oc:9212): la regola di Apache in docker/configs/php/wp-hardening.conf. Un file PHP finito nelle cartelle che
 * WordPress scrive risponde 403 e non si esegue, anche con un .htaccess che prova a riaccendere PHP; le copie della cache
 * delle pagine non si leggono dal web (oc:9252); foto, home e accesso al pannello rispondono come prima. Richieste vere ad
 * Apache, dentro il container.
 * Si lancia con: docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/wp-hardening.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Scrive solo file di prova, che cancella.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono file, quindi su dev e UAT non partono.
// WMWP_LOCAL_TESTS=1 lo imposta solo `compose.local.yml` di wp-forestas
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}

$failures = [];
$check    = function ( bool $ok, string $name ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $name;
	}
};
$get = function ( string $path ): array {
	$response = wp_remote_get( 'http://127.0.0.1' . $path, [ 'headers' => [ 'Host' => wp_parse_url( home_url(), PHP_URL_HOST ) . ':' . wp_parse_url( home_url(), PHP_URL_PORT ) ], 'timeout' => 30, 'redirection' => 0 ] );
	return is_wp_error( $response ) ? [ 0, $response->get_error_message() ] : [ (int) wp_remote_retrieve_response_code( $response ), (string) wp_remote_retrieve_body( $response ) ];
};

$name = 'prova-oc9212-' . getmypid();
$code = '<?php echo 40 + 2, "eseguito";';
$dir  = WP_CONTENT_DIR . "/uploads/{$name}";
$made = [];
$put  = function ( string $file, string $content ) use ( &$made ) {
	if ( false === file_put_contents( $file, $content ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- file di prova
		throw new RuntimeException( "non scritto: {$file}" );
	}
	chmod( $file, 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$made[] = $file;
};
try {
	wp_mkdir_p( $dir );
	$denied = [
		'php in uploads'        => "uploads/{$name}/a.php",
		'PHP in uploads'        => "uploads/{$name}/b.PHP",
		'phtml in uploads'      => "uploads/{$name}/c.phtml",
		'php in languages'      => "languages/{$name}.php",
		'php in wp-content'     => "{$name}.php",
	];
	foreach ( $denied as $file ) {
		$put( WP_CONTENT_DIR . "/{$file}", $code );
	}
	$put( "{$dir}/foto.jpg", 'immagine' );
	$rounds = [
		'senza .htaccess' => '',
		'con .htaccess'   => "Require all granted\nphp_flag engine on\n<FilesMatch \"\\.(php|PHP|phtml|jpg)$\">\nSetHandler application/x-httpd-php\n</FilesMatch>\n",
	];
	foreach ( $rounds as $round => $htaccess ) {
		'' !== $htaccess && $put( "{$dir}/.htaccess", $htaccess );
		foreach ( $denied as $what => $file ) {
			[ $status, $body ] = $get( "/wp-content/{$file}" );
			$check( 403 === $status && ! str_contains( $body, '42eseguito' ), "{$what}, {$round}: 403, non {$status}" );
		}
	}
	unlink( "{$dir}/.htaccess" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	// Copie delle pagine: nessun file di wp-content/cache si legge, nemmeno se il suo .htaccess lo permette
	$is_new = array_filter( [ WP_CONTENT_DIR . '/cache', WP_CONTENT_DIR . '/cache/wp-package-pages' ], fn( string $path ): bool => ! is_dir( $path ) );
	$cache  = WP_CONTENT_DIR . "/cache/wp-package-pages/{$name}";
	wp_mkdir_p( $cache );
	$put( "{$cache}/.htaccess", "Require all granted\n" );
	foreach ( [ 'a.html', 'b.json', 'c' ] as $file ) {
		$put( "{$cache}/{$file}", 'copia' );
		$status = $get( "/wp-content/cache/wp-package-pages/{$name}/{$file}" )[0];
		$check( 403 === $status, "{$file} nella cartella delle copie: 403, non {$status}" );
	}
	$check( 403 === $get( '/wp-content/cache/' )[0], 'la cartella della cache non si apre' );
	foreach ( [ "/wp-content/uploads/{$name}/foto.jpg" => 'una foto', '/wp-content/themes/forestas-child/style.css' => 'un foglio di stile', '/' => 'la home', '/wp-login.php' => 'la pagina di accesso' ] as $path => $what ) {
		$check( 200 === $get( $path )[0], "{$what} si apre" );
	}
	$check( 301 === $get( '/xmlrpc.php' )[0], 'xmlrpc.php porta alla home' );
} finally {
	foreach ( $made as $file ) {
		is_file( $file ) && unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	foreach ( array_merge( [ $dir, $cache ?? '' ], array_reverse( $is_new ?? [] ) ) as $path ) {
		is_dir( $path ) && rmdir( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}
$check( ! is_dir( $dir ) && ! is_dir( $cache ?? '' ), 'il test non lascia file' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

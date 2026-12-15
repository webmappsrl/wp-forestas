<?php
/**
 * Test (oc:9152): i campi di codice personalizzato delle Theme Options di Impreza (`custom_html_head`, `custom_html_body`,
 * `custom_html`) restano di ogni sito, come la verifica di Google Search Console che sta solo in produzione:
 * - `WPF_IMPREZA_SITE_ONLY` li elenca, e `config/impreza.json` del repo non li ha;
 * - apply in prova con un `impreza.json` vecchio che li ha ancora, vuoti: nessuna differenza su quei campi;
 * - lo stesso apply con la conferma: il valore del sito resta;
 * - export (sola lettura, in una cartella temporanea): `impreza.json` senza i tre campi anche se il sito li ha;
 * - ritratto: l'impronta delle Theme Options non cambia se cambia solo il codice personalizzato, che ha una riga per
 *   campo (impronta md5 del valore, o «vuoto»): un reset che lo perde si vede nel confronto.
 * Rimette le Theme Options com'erano, anche dopo un errore, e cancella la cartella di prova.
 * Si lancia con: docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/custom-html.php
 * (docker/scripts/config/ è montato in /usr/local/lib/wp-forestas). Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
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

require_once dirname( __DIR__ ) . '/comune.php';
require_once dirname( __DIR__ ) . '/opzioni.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

$fields  = [ 'custom_html', 'custom_html_body', 'custom_html_head' ];
$option  = wpf_nome_theme_options();
$before  = get_option( $option );
$dir     = sys_get_temp_dir() . '/wpf-custom-html-' . getmypid();
$restore = function () use ( $option, $before, $dir ) {
	update_option( $option, $before );
	if ( is_dir( $dir ) ) {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $f ) {
			$f->isDir() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
		}
		rmdir( $dir );
	}
};
// Un errore fatale chiude il processo prima del finally: le Theme Options si rimettono anche da qui
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);
// Uno script di configurazione in un processo a parte, come lo lancia bin/wordpress-config.sh
$run = function ( string $script, array $env = [] ): array {
	$vars = '';
	foreach ( $env as $name => $value ) {
		$vars .= $name . '=' . escapeshellarg( $value ) . ' ';
	}
	exec( $vars . 'wp --allow-root --path=' . escapeshellarg( ABSPATH ) . ' --user=' . escapeshellarg( (string) getenv( 'WP_ADMIN_USER' ) )
		. ' eval-file ' . escapeshellarg( dirname( __DIR__ ) . '/' . $script ) . ' 2>&1', $output, $code );
	return [ $code, $output ];
};
$set_head = function ( string $value ) use ( $option ) {
	$options                     = (array) get_option( $option, [] );
	$options['custom_html_head'] = $value;
	update_option( $option, $options );
};

try {
	// 1. L'elenco e il file del repo
	$check( defined( 'WPF_IMPREZA_SITE_ONLY' ) && $fields === array_values( array_intersect( $fields, (array) WPF_IMPREZA_SITE_ONLY ) ), 'WPF_IMPREZA_SITE_ONLY elenca i tre campi' );
	$repo = json_decode( (string) file_get_contents( WPF_DIR_CONFIG . '/impreza.json' ), true );
	$check( is_array( $repo ) && [] === array_intersect( $fields, array_keys( $repo ) ), 'config/impreza.json senza il codice personalizzato' );

	// 2. Apply con un impreza.json vecchio, che ha i tre campi vuoti: in prova nessuna differenza, con la conferma il
	// valore del sito resta
	$probe = '<meta name="test-oc9152" content="1">';
	$set_head( $probe );
	$old_json = array_merge( (array) get_option( $option, [] ), array_fill_keys( $fields, '' ) );
	$labels   = [];
	$diff     = function ( string $label ) use ( &$labels ) {
		$labels[] = $label;
	};
	$resolve  = fn( $value ) => null;
	wpf_impreza_applica( $old_json, true, $diff, $resolve );
	$check( [] === array_intersect( $labels, array_map( fn( $f ) => "impreza: {$f}", $fields ) ), 'apply in prova: nessuna differenza sul codice personalizzato' );
	wpf_impreza_applica( $old_json, false, $diff, $resolve );
	$check( $probe === ( ( (array) get_option( $option, [] ) )['custom_html_head'] ?? null ), 'apply: il codice personalizzato del sito resta' );

	// 3. Export in sola lettura, in una cartella di prova
	[ $code, $output ] = $run( 'export.php', [ 'WPF_EXPORT_DIR' => "{$dir}/export", 'WPF_SOLA_LETTURA' => '1' ] );
	$exported          = json_decode( (string) @file_get_contents( "{$dir}/export/impreza.json" ), true );
	$check( 0 === $code && is_array( $exported ) && count( $exported ) > 10, 'export: impreza.json scritto (' . implode( ' | ', array_slice( $output, -3 ) ) . ')' );
	$check( is_array( $exported ) && [] === array_intersect( $fields, array_keys( $exported ) ), 'export: impreza.json senza il codice personalizzato' );

	// 4. Ritratto: l'impronta delle Theme Options non vede il codice personalizzato, che ha righe sue (un reset che lo
	// perde si vede nel confronto)
	$portrait = function () use ( $run ): array {
		[ , $output ] = $run( 'ritratto.php' );
		$lines = [];
		foreach ( $output as $line ) {
			if ( preg_match( '/^(impreza theme options \(impronta\)|impreza custom_html(_head|_body)?): /', $line, $m ) ) {
				$lines[ $m[1] ] = $line;
			}
		}
		return $lines;
	};
	$first = $portrait();
	$set_head( '<meta name="test-oc9152" content="2">' );
	$second = $portrait();
	$fp     = 'impreza theme options (impronta)';
	$check( isset( $first[ $fp ] ) && ( $first[ $fp ] ?? '' ) === ( $second[ $fp ] ?? null ), 'ritratto: impronta uguale con il codice personalizzato cambiato' );
	$check( 3 === count( array_intersect_key( $second, array_flip( array_map( fn( $f ) => "impreza {$f}", $fields ) ) ) ), 'ritratto: una riga per ogni campo del codice personalizzato' );
	$check( isset( $first['impreza custom_html_head'] ) && $first['impreza custom_html_head'] !== ( $second['impreza custom_html_head'] ?? null ), 'ritratto: la riga di custom_html_head cambia con il valore' );
	$check( false === strpos( implode( "\n", $second ), 'test-oc9152' ), 'ritratto: il codice personalizzato non si stampa per intero' );
	$set_head( '' );
	$check( 'impreza custom_html_head: vuoto' === ( $portrait()['impreza custom_html_head'] ?? null ), 'ritratto: campo vuoto scritto «vuoto»' );
} finally {
	$restore();
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

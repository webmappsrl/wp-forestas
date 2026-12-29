<?php
/**
 * Test (oc:9252): gli avvisi con la cache delle pagine di wp-package (inc/notices.php). Una pagina che li mostra dichiara da
 * quali avvisi nasce; appena il controllo della cache vede un cambio, gli avvisi si rileggono senza aspettare i 60 secondi del
 * transient. Le risposte dello shard sono finte e lo stato dei controlli sta in una cartella di prova.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/page-cache-notices.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nelle option vere del sito, quindi su dev e UAT non partono
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}
foreach ( [ 'forestas_notices_url', 'wmwp_page_cache_source_state' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

define( 'WMWP_PAGE_CACHE_DIR', '/dev/shm/forestas-page-cache-' . getmypid() );
wp_mkdir_p( WMWP_PAGE_CACHE_DIR );
$url   = forestas_notices_url();
$copy  = get_option( FORESTAS_NOTICES_COPY, null );

// Shard finto. WordPress annuncia ogni risposta vera con http_api_debug, da cui la cache raccoglie le fonti
$answer = [ 200, '' ];
$asked  = 0;
$http   = function ( $pre, $args, $asked_url ) use ( &$answer, &$asked, $url ) {
	if ( $url !== $asked_url ) {
		return $pre;
	}
	++$asked;
	$response = [ 'headers' => [], 'body' => $answer[1], 'response' => [ 'code' => $answer[0], 'message' => '' ], 'cookies' => [], 'filename' => null ];
	do_action( 'http_api_debug', $response, 'response', 'Requests', $args + [ 'blocking' => true, 'method' => 'GET' ], $asked_url );
	return $response;
};
$notice = fn( int $id, string $text ): array => [ 'track_id' => $id, 'ref' => "T {$id}", 'name' => [ 'it' => "Sentiero {$id}" ], 'message' => [ 'it' => $text ], 'published_at' => '2026-11-17T11:34:00+00:00' ];
$body   = fn( array $items ): string => (string) wp_json_encode( [ 'data' => $items, 'generated_at' => gmdate( 'c' ) . wp_rand() ] );
// Una visita: la pagina si calcola, gli avvisi si leggono due volte come fa il tema
$visit = function () use ( &$asked ): array {
	$GLOBALS['wmwp_page_cache']['page']    = true;
	$GLOBALS['wmwp_page_cache']['sources'] = [];
	$GLOBALS['wmwp_page_cache']['answers'] = [];
	$GLOBALS['wmwp_page_cache']['skip']    = '';
	$before = $asked;
	forestas_notices();
	$notices = forestas_notices();
	return $notices + [ 'asked' => $asked - $before, 'sources' => $GLOBALS['wmwp_page_cache']['sources'], 'skip' => $GLOBALS['wmwp_page_cache']['skip'] ];
};
// Il controllo della cache ha visto questi avvisi nello shard
$seen = fn( array $items ) => wmwp_page_cache_state( $url, [ 'tried' => time(), 'ok' => time(), 'print' => wmwp_page_cache_data_print( $items ) ] );
$one  = [ $notice( 1, 'Strada chiusa' ) ];
$two  = [ $notice( 1, 'Strada riaperta' ), $notice( 2, 'Frana' ) ];

try {
	wmwp_page_cache_write( WMWP_PAGE_CACHE_DIR . '/conf.json', (string) wp_json_encode( [ 'shard_hosts' => [ wp_parse_url( $url, PHP_URL_HOST ) ] ] ) );
	wmwp_page_cache_conf( true );
	wmwp_page_cache_watch();
	add_filter( 'pre_http_request', $http, 1, 3 );
	delete_transient( FORESTAS_NOTICES_TRANSIENT );
	delete_option( FORESTAS_NOTICES_COPY );
	$check( str_ends_with( $url, '/api/v1/avvisi' ), 'indirizzo degli avvisi' );

	// La fonte è la stessa, letta adesso dallo shard o tenuta in memoria
	$answer = [ 200, $body( $one ) ];
	$first  = $visit();
	$check( 1 === $first['asked'] && $one === $first['items'] && [ $url ] === array_keys( $first['sources'] ) && '' === $first['skip'], 'prima visita: avvisi letti e fonte dichiarata' );
	$again = $visit();
	$check( 0 === $again['asked'] && $first['sources'] === $again['sources'], 'avvisi in memoria: stessa fonte, nessuna richiesta' );
	$check( $first['sources'][ $url ]['print'] === wmwp_page_cache_data_print( $again['items'] ), 'la fonte è degli avvisi mostrati' );

	// Un avviso cambia in Nova: il controllo lo vede, gli avvisi in memoria non valgono più
	$answer = [ 200, $body( $two ) ];
	$seen( $two );
	$changed = $visit();
	$check( 1 === $changed['asked'] && $two === $changed['items'], 'avviso cambiato: si rilegge subito, una volta' );
	$check( $changed['sources'][ $url ]['print'] === wmwp_page_cache_source_state( $url ), 'dopo il cambio la pagina vale' );

	// Lo shard ridà gli avvisi di prima (per esempio una sua copia): una richiesta sola, non una per visita
	$GLOBALS['wmwp_page_cache']['page'] = false;
	$seen( $one );
	$before = $asked;
	forestas_notices();
	forestas_notices();
	forestas_notices();
	$check( 1 === $asked - $before, 'impronta diversa e stessi avvisi: una richiesta sola, non ' . ( $asked - $before ) );

	// Shard fermo con una copia: gli avvisi restano e la pagina si salva
	$seen( $two );
	$answer = [ 500, 'errore' ];
	delete_transient( FORESTAS_NOTICES_TRANSIENT );
	$visit();
	$down = $visit();
	$check( true === $down['ok'] && $two === $down['items'] && 0 === $down['asked'], 'shard fermo: la copia' );
	$check( '' === $down['skip'] && wmwp_page_cache_data_print( $two ) === ( $down['sources'][ $url ]['print'] ?? '' ), 'shard fermo con la copia: fonte dichiarata' );

	// Lo shard dice che gli avvisi non ci sono (404) ma il sito ne ha la copia: la pagina vale finché lo dice
	$answer = [ 404, 'manca' ];
	wmwp_page_cache_state( $url, [ 'tried' => time(), 'ok' => time(), 'print' => 'status-404' ] );
	delete_transient( FORESTAS_NOTICES_TRANSIENT );
	$visit();
	$gone = $visit();
	$check( $two === $gone['items'] && '' === $gone['skip'] && 'status-404' === ( $gone['sources'][ $url ]['print'] ?? '' ), 'avvisi tolti dallo shard, con la copia: la pagina resta valida' );
	$check( 0 === $gone['asked'], 'avvisi tolti dallo shard: non una richiesta per visita' );

	// Nessun avviso: la fascia della home sparisce, non resta l'ultimo
	$answer = [ 200, $body( [] ) ];
	$check( '' !== forestas_home_notices_html(), 'home con gli avvisi' );
	$seen( [] );
	$none = $visit();
	$check( true === $none['ok'] && [] === $none['items'] && $none['sources'][ $url ]['print'] !== $changed['sources'][ $url ]['print'], 'da un avviso a nessuno: cambia l\'impronta' );
	$check( '' === forestas_home_notices_html(), 'da un avviso a nessuno: la home non lo mostra più' );

	// Shard fermo senza copia: la pagina con l'errore non si salva, nemmeno quando l'errore viene dalla memoria
	delete_transient( FORESTAS_NOTICES_TRANSIENT );
	delete_option( FORESTAS_NOTICES_COPY );
	$answer = [ 500, 'errore' ];
	$check( false === $visit()['ok'], 'shard fermo senza copia: errore' );
	$error = $visit();
	$check( 0 === $error['asked'] && '' !== $error['skip'] && [] === $error['sources'], 'shard fermo senza copia: la pagina non si salva' );

	// A cache spenta conta solo il transient, come prima
	wmwp_page_cache_unwatch();
	$answer = [ 200, $body( $one ) ];
	delete_transient( FORESTAS_NOTICES_TRANSIENT );
	forestas_notices();
	$answer = [ 200, $body( $two ) ];
	$before = $asked;
	$check( $one === forestas_notices()['items'] && $before === $asked && ! isset( $GLOBALS['wmwp_page_cache'] ), 'cache spenta: 60 secondi come prima' );
} finally {
	remove_filter( 'pre_http_request', $http, 1 );
	wmwp_page_cache_unwatch();
	delete_transient( FORESTAS_NOTICES_TRANSIENT );
	delete_option( FORESTAS_NOTICES_COPY );
	if ( null !== $copy ) {
		update_option( FORESTAS_NOTICES_COPY, $copy, false );
	}
	array_map( 'unlink', glob( WMWP_PAGE_CACHE_DIR . '/{*,*/*}', GLOB_BRACE ) ? array_filter( glob( WMWP_PAGE_CACHE_DIR . '/{*,*/*}', GLOB_BRACE ), 'is_file' ) : [] );
	array_map( 'rmdir', array_filter( [ ...glob( WMWP_PAGE_CACHE_DIR . '/*' ), WMWP_PAGE_CACHE_DIR ], 'is_dir' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}
$check( ! is_dir( WMWP_PAGE_CACHE_DIR ), 'il test non lascia file' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

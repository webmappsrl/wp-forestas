<?php
/**
 * Test (oc:9076): gli enti nel pannello «Aggiornamento dei dati dello shard» del plugin (wmwp_data_sources): voce con
 * l'evento del rinnovo, predefinito 1 minuto (oc:9135), intervalli ammessi, ultima copia buona dallo stato dei rinnovi; «Aggiorna
 * ora» con un altro rinnovo in corso dà «già in corso»; con il pannello il child non pianifica l'evento (lo fa il
 * plugin); la soglia del rinnovo fatto da una pagina segue l'intervallo; la mappa route-type → layer della ricerca resta
 * in cache almeno due giri della copia delle tracce (oc:9128: il config.json non ha più un intervallo, lo rinnova la
 * pagina) e si rinnova quando il plugin lancia `wmwp_data_config_refreshed`.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/data-sources.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette opzioni ed eventi com'erano, anche dopo un errore.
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
if ( ! function_exists( 'wmwp_data_sources' ) ) {
	echo "FAIL: il plugin non ha il pannello di aggiornamento (wmwp_data_sources)\n";
	exit( 1 );
}
foreach ( [ 'forestas_entes_data_refresh', 'forestas_entes_interval', 'forestas_entes_stale_after', 'forestas_search_layers_ttl' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}
$saved_intervals = get_option( WMWP_DATA_INTERVALS_OPTION, null );
$saved_state     = get_option( FORESTAS_ENTES_STATE_OPTION, null );
$saved_cron      = _get_cron_array();
$restore         = function () use ( $saved_intervals, $saved_state, $saved_cron ) {
	null === $saved_intervals ? delete_option( WMWP_DATA_INTERVALS_OPTION ) : update_option( WMWP_DATA_INTERVALS_OPTION, $saved_intervals, false );
	null === $saved_state ? delete_option( FORESTAS_ENTES_STATE_OPTION ) : update_option( FORESTAS_ENTES_STATE_OPTION, $saved_state, false );
	_set_cron_array( is_array( $saved_cron ) ? $saved_cron : [] );
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// 1. Voce degli enti nel pannello
delete_option( WMWP_DATA_INTERVALS_OPTION );
$source = wmwp_data_sources()['forestas-entes'] ?? null;
$check( is_array( $source ) && FORESTAS_ENTES_REFRESH_HOOK === $source['hook'] && FORESTAS_ENTES_INTERVAL === $source['default'], 'enti nel pannello con il loro evento e 1 minuto' );
$check( is_array( $source ) && [ 60, 300, 900, 1800, 3600, 7200, 21600, 43200, 86400 ] === $source['intervals'], 'enti: da 1 minuto a 24 ore' );
update_option( FORESTAS_ENTES_STATE_OPTION, array_merge( (array) $saved_state, [ 'fetched_at' => '2026-12-01T10:00:00+00:00' ] ), false );
$check( is_array( $source ) && strtotime( '2026-12-01T10:00:00+00:00' ) === call_user_func( $source['last'] ), 'ultima copia buona dallo stato dei rinnovi' );
$check( 60 === forestas_entes_interval() && FORESTAS_ENTES_STALE_AFTER === forestas_entes_stale_after(), 'predefiniti: 1 minuto, soglia di un\'ora' );
update_option( WMWP_DATA_INTERVALS_OPTION, [ 'forestas-entes' => 21600 ], false );
$check( 21600 === forestas_entes_interval() && 43200 === forestas_entes_stale_after(), 'intervallo di 6 ore: la pagina rinnova da sé solo dopo due giri' );
// Il valore della configurazione rimasto da una 0.11.0 non conta più (oc:9128)
update_option( WMWP_DATA_INTERVALS_OPTION, [ 'config' => 43200 ], false );
$check( 2 * HOUR_IN_SECONDS === forestas_search_layers_ttl(), 'layer della ricerca: l\'intervallo della configurazione non conta più' );
update_option( WMWP_DATA_INTERVALS_OPTION, [ 'tracks' => 43200 ], false );
$check( 86400 === forestas_search_layers_ttl(), 'layer della ricerca in cache per due giri della copia delle tracce' );
update_option( WMWP_DATA_INTERVALS_OPTION, [], false );
$check( 2 * HOUR_IN_SECONDS === forestas_search_layers_ttl(), 'layer della ricerca: almeno 2 ore' );

// 2. «Aggiorna ora» con un altro rinnovo in corso
$lock = forestas_entes_lock();
$check( null !== $lock, 'lucchetto preso per la prova' );
$result = forestas_entes_data_refresh();
if ( null !== $lock ) {
	forestas_entes_unlock( $lock );
}
$check( 'busy' === ( $result['status'] ?? '' ), 'rinnovo già in corso: ' . wp_json_encode( $result ) );

// 3. Con il pannello l'evento lo pianifica il plugin, non il child
wp_clear_scheduled_hook( FORESTAS_ENTES_REFRESH_HOOK );
forestas_entes_schedule();
$check( false === wp_next_scheduled( FORESTAS_ENTES_REFRESH_HOOK ), 'il child non pianifica con il pannello' );
wmwp_data_schedule();
$check( 'wmwp_every_60' === wp_get_schedule( FORESTAS_ENTES_REFRESH_HOOK ), 'il plugin pianifica gli enti ogni minuto' );

// 4. La mappa dei layer si rinnova quando il plugin lancia la fine del rinnovo della configurazione (oc:9128: dalla
// pagina che riceve il config.json nuovo)
$check( false !== has_action( 'wmwp_data_config_refreshed', 'forestas_search_layers_refresh' ) && false === has_action( 'wmwp_app_config_refresh', 'forestas_search_layers_refresh' ), 'layer della ricerca agganciati solo alla fine del rinnovo della configurazione' );

$restore();
if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

<?php
/**
 * Test (oc:9076): scale di accatastamento e percorribilità nel registro del child. Valore-indicatore dall'identifier
 * (come la scheda PDF dello shard, oc:9074), totali 6 e 5, numero davanti al nome tolto, fasce della delibera, legenda
 * con i nomi dello shard dalla copia dei sentieri e il ripiego del child per gli stati che nessun sentiero ha.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/statuses.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette copia e conteggi del plugin com'erano, anche dopo un errore.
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

foreach ( [ 'forestas_status_scales', 'forestas_status_value', 'forestas_status_scale_total', 'forestas_status_strip_value', 'forestas_status_band', 'forestas_status_shard_name', 'forestas_status_legend_entries', 'forestas_status_legend' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

// Copia e conteggi veri rimessi com'erano alla fine, anche se il test si interrompe (stesso schema di search-facets.php)
$saved = [];
foreach ( [ WMWP_TRACKS_COPY_OPTION, WMWP_TRACKS_COUNTS_OPTION ] as $option ) {
	$saved[ $option ] = get_option( $option, null );
}
$restore = function () use ( $saved ) {
	foreach ( $saved as $option => $value ) {
		null === $value ? delete_option( $option ) : update_option( $option, $value, false );
	}
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Scale e valore-indicatore
$check( [ 'validation-status', 'walkability-status' ] === forestas_status_scales(), 'due scale' );
$check( 2 === forestas_status_value( 'validation-status', 'validation-status-2' ), 'valore 2' );
$check( 0 === forestas_status_value( 'walkability-status', 'walkability-status-0' ), 'lo 0 è un valore' );
$check( null === forestas_status_value( 'walkability-status', 'walkability-status-9' ), 'fuori scala' );
$check( null === forestas_status_value( 'validation-status', 'validation-status-x' ), 'suffisso non numerico' );
$check( null === forestas_status_value( 'validation-status', null ), 'senza stato' );
$check( null === forestas_status_value( 'inclusivity-difficulty', 'inclusivity-difficulty-AE' ), 'non è una scala' );
$check( 6 === forestas_status_scale_total( 'validation-status' ) && 5 === forestas_status_scale_total( 'walkability-status' ), 'totali 6 e 5' );
$check( 0 === forestas_status_scale_total( 'inclusivity-difficulty' ), 'accessibilità: non è una scala' );

// Numero davanti al nome, nella forma dello shard (`ConfigureTaxonomyTermsCommand::numbered()`)
$check( 'In fase di accreditamento — primo accatastamento' === forestas_status_strip_value( '1 — In fase di accreditamento — primo accatastamento' ), 'toglie solo il numero davanti' );
$check( 'Validato' === forestas_status_strip_value( 'Validato' ), 'nome senza numero invariato' );
$check( '2024 lavori' === forestas_status_strip_value( '2024 lavori' ), 'un numero senza trattino resta' );

// Fasce della delibera
$check( [ 'red', 'red', 'yellow', 'yellow', 'green', 'green', 'green' ] === array_map( 'forestas_status_band', range( 0, 6 ) ), 'fasce della delibera' );

// Registro
$families = wmwp_status_families();
$check( 'validation-status-0' === ( $families['validation-status']['absent'] ?? '' ) && 7 === count( $families['validation-status']['states'] ?? [] ), 'accatastamento: 7 stati, assenza sullo 0' );
$check( array_key_exists( 'absent', $families['walkability-status'] ?? [] ) && null === $families['walkability-status']['absent'] && 6 === count( $families['walkability-status']['states'] ?? [] ), 'percorribilità: 6 stati, nessuna assenza' );
$check( 3 === count( $families['inclusivity-difficulty']['states'] ?? [] ), 'accessibilità invariata nel registro' );

// Legenda: copia di prova con lo stato 2 dell'accatastamento; gli altri dal ripiego del child
update_option( WMWP_TRACKS_COPY_OPTION, [ [ 'terms' => [ 'validation-status' => [ [ 'identifier' => 'validation-status-2', 'name' => [ 'it' => '2 — Nome dallo shard' ] ] ] ] ] ], false );
$check(
	[
		'text' => '2 — Nome dallo shard',
		'lang' => null,
	] === forestas_status_shard_name( 'validation-status', 'validation-status-2' ),
	'nome intero dello shard'
);
$check( null === forestas_status_shard_name( 'validation-status', 'validation-status-6' ), 'stato senza sentieri: nessun nome dello shard' );
$legend = forestas_status_legend_entries( 'validation-status' );
$check( range( 0, 6 ) === array_keys( $legend ), 'legenda da 0 a 6' );
$check( 'Nome dallo shard' === ( $legend[2]['text'] ?? '' ), 'nome dallo shard, senza numero' );
$check( 'Tracciato completo e gestito' === ( $legend[6]['text'] ?? '' ) && null === $legend[6]['lang'], 'stato senza sentieri: nome del child' );
$check( range( 0, 5 ) === array_keys( forestas_status_legend_entries( 'walkability-status' ) ), 'legenda della percorribilità da 0 a 5' );
$check( 'Non percorribile' === ( forestas_status_legend( 'walkability-status' )[0] ?? '' ), 'percorribilità 0 dal ripiego' );
$check( [ 1 => 'AT', 2 => 'AE', 3 => 'AEE' ] === forestas_status_legend( 'inclusivity-difficulty' ), 'legenda dell\'accessibilità invariata' );
$check( [] === forestas_status_legend( 'nessuna-famiglia' ), 'famiglia sconosciuta: legenda vuota' );

$restore();

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

<?php
/**
 * Test (oc:9152): le due parti della configurazione di WPML da cui dipende il lavoro della redazione sulle traduzioni.
 * - campi: `applica` fa rileggere a WPML il wpml-config.xml del tema child. WPML da solo lo rilegge solo da alcune pagine
 *   della bacheca dell'amministratore: fino ad allora una slide tradotta nascerebbe senza titolo, pulsante e «mostra nello
 *   slider», e un evento senza data, luogo e allegati. La prova mostra la differenza senza scrivere, la conferma la toglie;
 * - eliminazione: per ogni tipo e tassonomia della redazione WPML chiede cosa fare della traduzione (`ask`). Un tipo che
 *   manca dall'elenco va nel cestino senza domanda e la traduzione resta online.
 * Si lancia con: docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/wpml-editorial.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cambia il modo di un campo di WPML e lo rimette com'era.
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

require_once dirname( __DIR__ ) . '/wpml.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

if ( ! function_exists( 'wpf_wpml_fields' ) ) {
	echo "FAIL: wpf_wpml_fields non esiste\n";
	exit( 1 );
}

$setting = wpml_load_core_tm()->settings_factory()->post_meta_setting( '_forestas_slide_heading' );
$run     = function ( bool $dry_run ) use ( &$ok ): array {
	$rows = [];
	$ok   = wpf_wpml_fields(
		$dry_run,
		function ( string $name ) use ( &$rows ) {
			$rows[] = $name;
		}
	);
	return $rows;
};

try {
	$setting->set_to_nothing();
	wpml_load_core_tm()->save_settings();
	$check( WPML_IGNORE_CUSTOM_FIELD === $setting->status(), 'il campo di prova parte non traducibile' );
	$check( str_contains( implode( ' ', $run( true ) ), '_forestas_slide_heading' ), 'la prova mostra il campo diverso' );
	$check( WPML_IGNORE_CUSTOM_FIELD === $setting->status(), 'la prova non scrive' );
	$check( str_contains( implode( ' ', $run( false ) ), '_forestas_slide_heading' ) && $ok, 'la conferma mostra il campo e riesce' );
	$check( WPML_TRANSLATE_CUSTOM_FIELD === $setting->status(), 'dopo la conferma il campo si traduce' );
	$check( [] === $run( true ) && $ok, 'dopo la conferma nessuna differenza' );
	// Un evento tradotto dalla redazione ha data, luogo e allegati dell'italiano; dei collegamenti si traduce il testo
	$factory = wpml_load_core_tm()->settings_factory();
	foreach ( [ 'wpf_evento_inizio', 'wpf_evento_fine', 'wpf_evento_luogo', 'wpf_in_evidenza', 'wpf_allegati', 'wpf_galleria', '_wpf_colore', '_wpf_testata', '_thumbnail_id', 'wpf_autore', 'wpf_credits' ] as $name ) {
		$check( WPML_COPY_CUSTOM_FIELD === (int) $factory->post_meta_setting( $name )->status(), "{$name}: copiato nella traduzione" );
	}
	$check( WPML_TRANSLATE_CUSTOM_FIELD === (int) $factory->post_meta_setting( 'wpf_collegamenti' )->status(), 'wpf_collegamenti: da tradurre' );
} finally {
	if ( WPML_TRANSLATE_CUSTOM_FIELD !== $setting->status() ) {
		$setting->set_to_translatable();
		wpml_load_core_tm()->save_settings();
	}
}

$config = json_decode( (string) file_get_contents( '/opt/wp-forestas/config/wpml.json' ), true );
foreach ( [ 'post_post', 'post_page', 'post_evento', 'post_da_sapere', 'post_slide', 'tax_category', 'tax_post_tag', 'tax_tipologia_da_sapere' ] as $key ) {
	$check( 'ask' === ( $config['impostazioni']['content_deletion']['originals'][ $key ] ?? null ), "{$key}: all'eliminazione WPML chiede cosa fare della traduzione" );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

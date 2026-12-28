<?php
/**
 * Test (oc:9197): accordion e WPML, con le sue funzioni vere: lavoro di traduzione creato, compilato e salvato. Ogni
 * traduzione resta legata alla sua voce (R16), l'ordine non segna «da aggiornare», l'italiano non arriva in inglese.
 * Su contenuti di prova che cancella, con i loro lavori. Non passa dal servizio di traduzione esterno di WPML.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/accordion-wpml.php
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
$cleanup  = function () use ( &$post_ids ) {
	global $wpdb;
	// I lavori di traduzione restano nelle tabelle di WPML anche quando il contenuto si cancella
	foreach ( $post_ids as $id ) {
		$wpdb->delete( "{$wpdb->prefix}icl_translation_batches", [ 'batch_name' => 'Test oc:9197' ] );
		$trid = (int) apply_filters( 'wpml_element_trid', null, $id, 'post_post' );
		foreach ( $trid ? $wpdb->get_col( $wpdb->prepare( "SELECT s.rid FROM {$wpdb->prefix}icl_translation_status s JOIN {$wpdb->prefix}icl_translations t ON t.translation_id = s.translation_id WHERE t.trid = %d", $trid ) ) : [] as $rid ) {
			$wpdb->query( $wpdb->prepare( "DELETE e FROM {$wpdb->prefix}icl_translate e JOIN {$wpdb->prefix}icl_translate_job j ON j.job_id = e.job_id WHERE j.rid = %d", $rid ) );
			$wpdb->delete( "{$wpdb->prefix}icl_translate_job", [ 'rid' => $rid ] );
			$wpdb->delete( "{$wpdb->prefix}icl_translation_status", [ 'rid' => $rid ] );
		}
	}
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
$create = function ( string $type, array $fields = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova accordion', 'post_content' => 'DESCRIZIONE' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};

wp_set_current_user( (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );
$tm      = wpml_load_core_tm();
$helper  = new WPML_TM_Action_Helper();
$md5     = fn( int $id ): string => $helper->post_md5( get_post( $id ) );
$setting = fn( string $key ): int => (int) $tm->settings_factory()->post_meta_setting( $key )->status();
$check( WPML_TRANSLATE_CUSTOM_FIELD === $setting( FORESTAS_ACCORDION_ITEMS ) && WPML_TRANSLATE_CUSTOM_FIELD === $setting( FORESTAS_ACCORDION_TITLES ) && WPML_IGNORE_CUSTOM_FIELD === $setting( FORESTAS_ACCORDION_LAYOUT ), 'campi letti da WPML (altrimenti: bin/wordpress-config.sh applica --conferma)' );

$a    = 'v0000000a';
$b    = 'v0000000b';
$c    = 'v0000000c';
$d    = 'v0000000d';
$item = fn( string $name ): array => [ 'title' => "{$name} it", 'text' => "Testo {$name}" ];
$set  = function ( int $id, array $items ): void {
	update_post_meta( $id, FORESTAS_ACCORDION_ITEMS, $items );
	wp_update_post( [ 'ID' => $id ] );
};

/** Apre un lavoro verso l'inglese, come «Traduci» nella colonna delle lingue. */
$open_job = function ( int $id ) use ( $tm ): int {
	$element = new WPML_TM_Translation_Batch_Element( $id, 'post', 'it', [ 'en-us' => TranslationManagement::TRANSLATE_ELEMENT_ACTION ] );
	$jobs    = $tm->send_jobs( new WPML_TM_Translation_Batch( [ $element ], 'Test oc:9197', [ 'en-us' => get_current_user_id() ] ), 'post' );
	return (int) end( $jobs );
};
/** Compila il lavoro («it» diventa «en») e lo salva come completato. Restituisce l'id della traduzione. */
$complete_job = function ( int $job_id, int $id ): int {
	$job    = wpml_tm_load_job_factory()->get_translation_job( $job_id, true );
	$fields = [];
	foreach ( $job->elements as $element ) {
		if ( $element->field_translate ) {
			$text                           = 'base64' === $element->field_format ? base64_decode( $element->field_data ) : $element->field_data;
			$fields[ $element->field_type ] = [ 'tid' => $element->tid, 'data' => strtr( $text, [ ' it' => ' en', 'Testo' => 'Text', 'Domande' => 'Questions' ] ), 'format' => $element->field_format, 'finished' => 1 ];
		}
	}
	wpml_tm_save_data( [ 'job_id' => $job_id, 'complete' => 1, 'fields' => $fields ], false );
	return (int) apply_filters( 'wpml_object_id', $id, 'post', false, 'en-us' );
};
$titles = fn( int $id ): array => array_column( array_merge( [], ...array_column( forestas_accordion_get( $id ), 'items' ) ), 'title' );
$g      = 'g0000000a';
$h      = 'g0000000b';

// Contenuto senza accordion: i campi nuovi non cambiano l'impronta, quindi le traduzioni già fatte non risultano da aggiornare
$plain = $create( 'post' );
$keys  = fn( int $id ): array => array_keys( apply_filters( 'wpml_custom_field_values_for_post_signature', [ FORESTAS_ACCORDION_ITEMS => '', FORESTAS_ACCORDION_TITLES => '', 'altro' => '' ], $id ) );
$check( [ 'altro' ] === $keys( $plain ), 'senza accordion l\'impronta resta quella di prima' );

// Traduzione di A, B, C
$post = $create( 'post' );
update_post_meta( $post, FORESTAS_ACCORDION_TITLES, [ $g => 'Domande it' ] );
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ $g => [ 'position' => 'before', 'items' => [] ] ] );
$set( $post, [ $a => $item( 'A' ), $b => $item( 'B' ), $c => $item( 'C' ) ] );
$job = $open_job( $post );
$check( $job > 0, 'lavoro di traduzione creato' );
$en = $complete_job( $job, $post );
if ( $en ) {
	$post_ids[] = $en;
}
$check( $en > 0 && $en !== $post && [ 'A en', 'B en', 'C en' ] === $titles( $en ), 'voci tradotte: ' . implode( ', ', $en ? $titles( $en ) : [] ) );
$check( 'Questions en' === forestas_accordion_get( $en )[ $g ]['title'] && 'before' === forestas_accordion_get( $en )[ $g ]['position'], 'titolo del gruppo tradotto, posizione dell\'originale' );

// Riordino: stessa impronta, stesso ordine in inglese
$before = $md5( $post );
$set( $post, [ $c => $item( 'C' ), $a => $item( 'A' ), $b => $item( 'B' ) ] );
$check( $before === $md5( $post ), 'il riordino da solo non segna la traduzione da aggiornare' );
$check( [ 'C en', 'A en', 'B en' ] === $titles( $en ), 'il riordino vale subito in inglese' );

// Voce spostata in un altro gruppo e gruppi scambiati: stessa impronta, stessa traduzione
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ $h => [ 'position' => '', 'items' => [ $b ] ], $g => [ 'position' => 'before', 'items' => [ $c, $a ] ] ] );
wp_update_post( [ 'ID' => $post ] );
$check( $before === $md5( $post ), 'spostare fra gruppi non segna la traduzione da aggiornare' );
$check( [ 'B en', 'C en', 'A en' ] === $titles( $en ) && [ $b ] === array_keys( forestas_accordion_get( $en )[ $h ]['items'] ), 'la voce spostata tiene la sua traduzione' );

// Lavoro aperto prima delle modifiche: D aggiunta e B tolta mentre si traduce
$job = $open_job( $post );
// Traduzione aperta e non consegnata (oc:9212): chi apre l'italiano non trova «attendi prima di modificare»
$notices = function ( int $id ): string {
	$_GET['post'] = (string) $id;
	ob_start();
	( new WPML_TM_Post_Edit_Notices_Factory() )->create()->display_notices();
	unset( $_GET['post'] );
	return trim( (string) ob_get_clean() );
};
$switch = 'get_user_option_wpml_dismiss_post_edit_original_te_notice';
global $wp_filter;
$ours = $wp_filter[ $switch ] ?? null;
unset( $wp_filter[ $switch ] );
$check( '' !== $notices( $post ), 'traduzione aperta: WPML avviserebbe di attendere' );
if ( $ours ) {
	$wp_filter[ $switch ] = $ours; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- rimesso com'era
}
$check( '' === $notices( $post ), 'traduzione aperta: niente avviso di attendere sull\'italiano' );
$set( $post, [ $d => $item( 'D' ), $c => $item( 'C' ), $a => $item( 'A' ) ] );
update_post_meta( $post, FORESTAS_ACCORDION_TITLES, [ $g => 'Domande it', $h => 'Emergenze it' ] );
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ $h => [ 'position' => '', 'items' => [ $d, $c ] ], $g => [ 'position' => 'before', 'items' => [ $a ] ] ] );
$check( $before !== $md5( $post ), 'una voce nuova segna la traduzione da aggiornare' );
$complete_job( $job, $post );
$check( [ 'C en', 'A en' ] === $titles( $en ), 'lavoro vecchio: niente italiano, la voce tolta non torna: ' . implode( ', ', $titles( $en ) ) );
$check( ! str_contains( (string) wp_json_encode( get_post_meta( $en, FORESTAS_ACCORDION_ITEMS, true ) ), ' it"' ), 'nessun testo italiano salvato in inglese' );

$check( '' === forestas_accordion_get( $en )[ $h ]['title'] && 'Questions en' === forestas_accordion_get( $en )[ $g ]['title'], 'titolo di gruppo aggiunto dopo: non esce in italiano' );

// Tradotta anche D: esce al suo posto
$complete_job( $open_job( $post ), $post );
$check( [ 'D en', 'C en', 'A en' ] === $titles( $en ), 'voce nuova tradotta, al suo posto: ' . implode( ', ', $titles( $en ) ) );
$check( 'Emergenze en' === forestas_accordion_get( $en )[ $h ]['title'], 'e poi esce tradotto' );
$check( [ $d, $c, $a ] === array_keys( (array) get_post_meta( $post, FORESTAS_ACCORDION_ITEMS, true ) ), 'l\'italiano non cambia' );

$cleanup();
echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

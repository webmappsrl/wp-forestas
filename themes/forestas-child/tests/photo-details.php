<?php
/**
 * Test dei campi nei dettagli di una foto (inc/photo-details-admin.php, oc:9215): Autore e Credits nella finestra dei media,
 * chi li può salvare, la categoria media che resta.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/photo-details.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Foto, documento, categoria e utente di prova si cancellano alla fine.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nei dati veri del sito, quindi su dev e UAT non partono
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

if ( ! function_exists( 'forestas_photo_save_changes' ) ) {
	echo "FAIL: forestas_photo_save_changes() non trovata\n";
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/admin.php';
$files   = [];
$term    = 0;
$users   = [];
$cleanup = function () use ( &$files, &$term, &$users ) {
	global $wpdb;
	// WPML crea da solo una copia di ogni allegato, sullo stesso file: si tolgono tutte
	foreach ( $files as $file ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}
	$term && wp_delete_term( $term, 'us_media_category' );
	array_map( 'wp_delete_user', $users );
	$files = [];
	$term  = 0;
	$users = [];
};
register_shutdown_function( $cleanup );
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

$attach = function ( string $name, string $mime, string $bits ) use ( &$files ): int {
	$file    = wp_upload_bits( $name, null, $bits );
	$id      = wp_insert_attachment( [ 'post_mime_type' => $mime, 'post_title' => $name, 'post_status' => 'inherit' ], $file['file'], 0, true );
	$files[] = (string) get_post_meta( $id, '_wp_attached_file', true );
	return $id;
};
foreach ( [ 'editor', 'subscriber' ] as $role ) {
	$users[ $role ] = wp_insert_user( [ 'user_login' => "prova-9215-$role", 'user_pass' => wp_generate_password(), 'role' => $role ] );
}
wp_set_current_user( $users['editor'] );
$gif   = base64_decode( 'R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==' );
$photo = $attach( 'prova-9215-dettagli.gif', 'image/gif', $gif );
$pdf   = $attach( 'prova-9215-dettagli.pdf', 'application/pdf', "%PDF-1.4\n%%EOF" );
$term  = (int) wp_insert_term( 'Prova 9215', 'us_media_category' )['term_id'];
wp_set_object_terms( $photo, $term, 'us_media_category' );

// Come arriva la richiesta dalla finestra dei media, con le barre che WordPress aggiunge a ogni valore
$save  = function ( int $id, array $changes, ?string $nonce = null ) {
	$_REQUEST = wp_slash( [ 'id' => (string) $id, 'nonce' => $nonce ?? wp_create_nonce( "update-post_$id" ), 'changes' => $changes ] );
	forestas_photo_save_changes();
	$_REQUEST = [];
};
$saved = fn( int $id ): array => [ get_post_meta( $id, FORESTAS_META_AUTORE, true ), get_post_meta( $id, FORESTAS_META_CREDITS, true ) ];

$save( $photo, [ FORESTAS_META_AUTORE => 'L\'autore "di prova"', FORESTAS_META_CREDITS => 'Credits <b>di</b> prova' ] );
$check( [ 'L\'autore "di prova"', 'Credits di prova' ] === $saved( $photo ), 'autore e credits salvati: ' . wp_json_encode( $saved( $photo ) ) );
$check( [ $term ] === wp_get_object_terms( $photo, 'us_media_category', [ 'fields' => 'ids' ] ), 'la categoria media resta' );
$data = wp_prepare_attachment_for_js( $photo );
$check( 'L\'autore "di prova"' === ( $data[ FORESTAS_META_AUTORE ] ?? null ) && 'Credits di prova' === ( $data[ FORESTAS_META_CREDITS ] ?? null ), 'valori per la finestra dei media' );
$check( ! isset( wp_prepare_attachment_for_js( $pdf )[ FORESTAS_META_AUTORE ] ), 'nessun autore su un PDF' );

$save( $photo, [ FORESTAS_META_AUTORE => '' ] );
$check( [ '', 'Credits di prova' ] === $saved( $photo ), 'autore svuotato, credits come prima' );
$save( $photo, [ 'title' => 'Altro' ] );
$check( [ '', 'Credits di prova' ] === $saved( $photo ), 'cambiando il titolo i credits restano' );
$save( $photo, [ FORESTAS_META_CREDITS => 'No' ], 'sbagliato' );
$check( [ '', 'Credits di prova' ] === $saved( $photo ), 'nonce sbagliato: niente' );
$save( $pdf, [ FORESTAS_META_AUTORE => 'No' ] );
$check( [ '', '' ] === $saved( $pdf ), 'PDF: niente' );
wp_set_current_user( $users['subscriber'] );
$save( $photo, [ FORESTAS_META_CREDITS => 'No' ] );
$check( [ '', 'Credits di prova' ] === $saved( $photo ), 'chi non può modificare la foto: niente' );
wp_set_current_user( $users['editor'] );

// Un campo solo per ogni dato: nella finestra dei media quello dello script, nella pagina della foto quello di WordPress
$check( ! str_contains( get_compat_media_markup( $photo, [ 'in_modal' => true ] )['item'], FORESTAS_META_AUTORE ), 'finestra dei media: autore non doppio' );
$page = get_compat_media_markup( $photo )['item'];
$check( str_contains( $page, "attachments[$photo][" . FORESTAS_META_AUTORE . ']' ) && str_contains( $page, "attachments[$photo][" . FORESTAS_META_CREDITS . ']' ), 'pagina della foto: autore e credits' );
apply_filters( 'attachment_fields_to_save', [ 'ID' => $photo ], [ FORESTAS_META_AUTORE => 'Dalla pagina' ] );
$check( [ 'Dalla pagina', 'Credits di prova' ] === $saved( $photo ), 'pagina della foto: autore salvato' );

wp_set_current_user( 0 );

echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

<?php
/**
 * Test del pannello della parte da tenere (inc/image-framing-admin.php, oc:9215): dove una foto è usata, chi può leggere e
 * salvare la scelta, il pulsante nei dettagli della foto.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/image-framing-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Foto, contenuti, tipologia e utente di prova si cancellano alla fine.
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

if ( ! function_exists( 'forestas_framing_usage' ) ) {
	echo "FAIL: forestas_framing_usage() non trovata\n";
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/admin.php';
$front     = forestas_home_main_id();
$band_meta = FORESTAS_HOME_META_PREFIX . 'map_image';
$band      = get_post_meta( $front, $band_meta, true );
$posts     = [];
$files     = [];
$term      = 0;
$user      = 0;
$cleanup   = function () use ( &$posts, &$files, &$term, &$user, $front, $band_meta, $band ) {
	global $wpdb;
	'' === $band ? delete_post_meta( $front, $band_meta ) : update_post_meta( $front, $band_meta, $band );
	foreach ( $posts as $id ) {
		wp_delete_post( $id, true );
	}
	// WPML crea da solo una copia di ogni allegato, sullo stesso file: si tolgono tutte
	foreach ( $files as $file ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}
	$term && wp_delete_term( $term, 'tipologia_da_sapere' );
	$user && wp_delete_user( $user );
	$posts = [];
	$files = [];
	$term  = 0;
	$user  = 0;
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
	if ( 'image/jpeg' === $mime ) {
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
	}
	return $id;
};
$canvas = imagecreatetruecolor( 1200, 800 );
ob_start();
imagejpeg( $canvas );
$jpeg  = (string) ob_get_clean();
$photo = function ( string $name ) use ( $attach, $jpeg ): int {
	return $attach( "prova-9215-admin-$name.jpg", 'image/jpeg', $jpeg );
};
$create = function ( string $type, array $meta, string $status = 'publish' ) use ( &$posts ): int {
	$id      = wp_insert_post( [ 'post_type' => $type, 'post_status' => $status, 'post_title' => 'Prova 9215', 'post_content' => 'Testo', 'meta_input' => $meta ] + ( 'future' === $status ? [ 'post_date' => '2099-01-01 10:00:00' ] : [] ) );
	$posts[] = $id;
	return $id;
};
$translate = function ( int $original, int $translation, string $type ): void {
	$trid = apply_filters( 'wpml_element_trid', null, $original, "post_{$type}" );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $translation, 'element_type' => "post_{$type}", 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
};
$usage = fn( int $places, string ...$formats ): array => [ 'places' => $places, 'formats' => $formats ];

// Uso: una news con la traduzione, che usa la copia inglese della foto, e la galleria di una pagina in bozza
$news    = $photo( 'news' );
$trid    = apply_filters( 'wpml_element_trid', null, $news, 'post_attachment' );
$en_copy = (int) ( ( (array) apply_filters( 'wpml_get_element_translations', [], $trid, 'post_attachment' ) )['en-us']->element_id ?? 0 );
$check( $en_copy && $en_copy !== $news, 'WPML deve aver creato la copia inglese della foto' );
$check( $usage( 0 ) === forestas_framing_usage( $news ), 'foto non usata: attesi 0 posti e nessun formato' );
$it = $create( 'post', [ '_thumbnail_id' => $news ] );
$en = $create( 'post', [ '_thumbnail_id' => $en_copy ] );
$translate( $it, $en, 'post' );
$check( $usage( 1, 'card', 'hero' ) === forestas_framing_usage( $news ), 'news e traduzione contano come una' );
$draft = $create( 'page', [ FORESTAS_META_GALLERIA => [ $news ], FORESTAS_META_TESTATA => 'titolo' ], 'draft' );
$both  = $usage( 2, 'card', 'hero', 'gallery' );
$check( $both === forestas_framing_usage( $news ) && $both === forestas_framing_usage( $en_copy ), 'news più galleria di una pagina in bozza: attesi 2 posti, anche dalla copia inglese' );
update_post_meta( $it, FORESTAS_META_GALLERIA, [ (string) $news ] );
$check( $both === forestas_framing_usage( $news ), 'la stessa foto in evidenza e in galleria di un contenuto conta una volta' );

// Uso: ogni tipo di posto, ognuno con la sua foto
$other = $photo( 'altri' );
$slide = $create( 'slide', [ '_thumbnail_id' => $other ] );
$check( $usage( 1, 'slide' ) === forestas_framing_usage( $other ), 'slide' );
wp_trash_post( $slide );
$check( $usage( 0 ) === forestas_framing_usage( $other ), 'una slide nel cestino non conta' );
$create( 'page', [ '_thumbnail_id' => $other, FORESTAS_META_TESTATA => 'titolo' ] );
$check( ! in_array( 'hero', forestas_framing_usage( $other )['formats'], true ), 'pagina con il solo titolo: nessuna testata' );
update_post_meta( $front, $band_meta, $other );
$check( in_array( 'band', forestas_framing_usage( $other )['formats'], true ), 'riquadro della home' );

$third = $photo( 'tipologia' );
$term  = (int) ( wp_insert_term( 'Prova 9215', 'tipologia_da_sapere' )['term_id'] ?? 0 );
update_term_meta( $term, FORESTAS_TERM_META_IMMAGINE, (string) $third );
$check( $usage( 1, 'hero' ) === forestas_framing_usage( $third ), 'tipologia dei «Da sapere»' );
$create( 'evento', [ '_thumbnail_id' => $third ], 'future' );
$check( $usage( 2, 'card', 'hero' ) === forestas_framing_usage( $third ), 'evento programmato' );
$revision = (int) _wp_put_post_revision( $it );
$posts[]  = $revision;
add_metadata( 'post', $revision, '_thumbnail_id', $third );
$check( 2 === forestas_framing_usage( $third )['places'], 'una revisione non conta' );
// Un id dentro un altro (12 in 312) non è lo stesso
$create( 'post', [ FORESTAS_META_GALLERIA => [ (int) ( '9' . $third ) ] ] );
$check( 2 === forestas_framing_usage( $third )['places'], 'un id che ne contiene un altro non conta' );

// Uso: una pagina conta solo dove la foto si vede davvero. La card c'è se la pagina esce nella ricerca (non le pagine di
// struttura, `_wpf_pagina` senza `_drupal_nid`); la testata se il template la stampa
$template = function ( string $slug ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'us_content_template' AND post_name = %s", $slug ) );
};
$structure = [ '_wpf_pagina' => 'prova-9215' ];
foreach ( [
	'pagina scritta dalla redazione'              => [ [], [ 1, 'card', 'hero' ] ],
	'pagina mostrata così com\'è, senza template' => [ [ 'us_content_id' => '0' ], [ 1, 'card' ] ],
	'pagina di struttura con la testata'          => [ $structure + [ 'us_content_id' => $template( 'pagina-scheda' ) ], [ 1, 'hero' ] ],
	'pagina di struttura venuta da Drupal'        => [ $structure + [ '_drupal_nid' => '999215', 'us_content_id' => $template( 'pagina-scheda' ) ], [ 1, 'card', 'hero' ] ],
	'pagina della ricerca'                        => [ $structure + [ 'us_content_id' => $template( 'pagina-ricerca' ) ], [ 0 ] ],
] as $what => [ $meta, $expected ] ) {
	$page = $create( 'page', [ '_thumbnail_id' => $fourth ??= $photo( 'pagine' ) ] + $meta );
	$found = forestas_framing_usage( $fourth );
	$check( $usage( ...$expected ) === $found, "$what: " . wp_json_encode( $found ) );
	wp_delete_post( $page, true );
}

// Rotta
$request = function ( string $method, int $id, ?array $framing = null ): WP_REST_Response {
	$request = new WP_REST_Request( $method, "/forestas/v1/image-framing/$id" );
	if ( null !== $framing ) {
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( (string) wp_json_encode( [ 'framing' => $framing ] ) );
	}
	return rest_do_request( $request );
};
$choice = [ 'common' => [ 'x' => 30, 'y' => 10, 'zoom' => 1.5 ], 'formats' => [ 'slide' => [ 'x' => 50, 'y' => 0, 'zoom' => 1 ] ] ];
$user   = (int) wp_insert_user( [ 'user_login' => 'prova-9215', 'user_pass' => wp_generate_password(), 'user_email' => 'prova-9215@example.test', 'role' => 'author' ] );
foreach ( [ 'anonimo' => [ 0, 401 ], 'autore che non può modificare la foto' => [ $user, 403 ] ] as $who => [ $id, $status ] ) {
	wp_set_current_user( $id );
	$check( $status === $request( 'GET', $news )->get_status() && $status === $request( 'POST', $news, $choice )->get_status(), "$who: atteso $status in lettura e in scrittura" );
	$check( [] === get_post_meta( $news, FORESTAS_META_FRAMING ), "$who: la scelta non deve cambiare" );
}
$editors = get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] );
wp_set_current_user( (int) ( $editors[0] ?? 0 ) );
$response = $request( 'GET', $en_copy );
$data     = json_decode( (string) wp_json_encode( $response->get_data() ), true );
$check( 200 === $response->get_status() && [ 'src' => wp_get_attachment_image_url( $en_copy, 'full' ), 'width' => 1200, 'height' => 800 ] === ( $data['image'] ?? null ), 'editor: indirizzo e misure della foto' );
$check( [ 'common' => [ 'x' => 50, 'y' => 50, 'zoom' => 1 ], 'formats' => [] ] === ( $data['framing'] ?? null ) && $both === ( $data['usage'] ?? null ), 'editor: scelta al centro e uso' );
$check( str_contains( (string) wp_json_encode( $response->get_data() ), '"formats":{}' ), 'senza correzioni `formats` è un oggetto, non un elenco' );
$response = $request( 'POST', $en_copy, $choice );
$check( 200 === $response->get_status() && $choice == forestas_framing_get( $news ) && [] === get_post_meta( $en_copy, FORESTAS_META_FRAMING ), 'editor: salvata dalla copia inglese, sta sull\'originale' );
$wrong = $choice;
$wrong['common']['zoom'] = 9;
$check( 400 === $request( 'POST', $news, $wrong )->get_status() && 400 === $request( 'POST', $news )->get_status() && $choice == forestas_framing_get( $news ), 'scelta non valida o mancante: 400, resta quella di prima' );
$pdf = $attach( 'prova-9215-admin.pdf', 'application/pdf', "%PDF-1.4\n%%EOF" );
$check( 404 === $request( 'GET', $pdf )->get_status() && 404 === $request( 'POST', $pdf, $choice )->get_status(), 'PDF: 404' );

// Pulsante nei dettagli della foto: lo disegna lo script, dove WordPress gli dice che la foto lo ha
$button = fn( int $id ): bool => ! empty( wp_prepare_attachment_for_js( $id )['forestasFraming'] );
$check( $button( $news ) && $button( $en_copy ), 'editor: pulsante sulla foto e sulla copia inglese' );
$check( ! $button( $pdf ), 'nessun pulsante su un PDF' );
wp_set_current_user( $user );
$check( ! $button( $news ), 'nessun pulsante a chi non può modificare la foto' );
wp_set_current_user( 0 );

echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

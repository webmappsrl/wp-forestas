<?php
/**
 * Test (oc:9215): formati delle foto del sito e parte da tenere. La scelta si salva sulla foto originale, vale per la copia
 * inglese, e senza una scelta la foto esce identica a wp_get_attachment_image().
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/image-framing.php
 * Con --skip-plugins=wp-package (il sito fra child nuovo e plugin vecchio) controlla solo che le foto escano senza stile.
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Crea due foto di prova e le cancella.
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

if ( ! function_exists( 'forestas_framing' ) || ! function_exists( 'forestas_framed_image' ) ) {
	echo "FAIL: funzioni della parte da tenere non trovate\n";
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
$created = [];
$files   = [];
$cleanup = function () use ( &$created, &$files ) {
	// WPML crea da solo una copia di ogni allegato, sullo stesso file: si tolgono tutte
	global $wpdb;
	foreach ( $files as $file ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}
	$created = [];
	$files   = [];
};
register_shutdown_function( $cleanup );
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

$make_image = function ( string $name ) use ( &$created, &$files ): int {
	$canvas = imagecreatetruecolor( 2000, 1300 );
	ob_start();
	imagejpeg( $canvas );
	$file      = wp_upload_bits( $name, null, (string) ob_get_clean() );
	$id        = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => $name, 'post_status' => 'inherit' ], $file['file'], 0, true );
	$created[] = $id;
	$files[]   = (string) get_post_meta( $id, '_wp_attached_file', true );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
	return $id;
};

$original = $make_image( 'prova-9215-it.jpg' );
$attrs    = [ 'loading' => 'lazy', 'alt' => '', 'class' => 'prova' ];

// 1. Senza una scelta: identica a prima, in ogni misura
$check( null === forestas_framing( $original, 'card' ), 'senza scelta: atteso null' );
foreach ( [ 'medium', 'large', 'full' ] as $size ) {
	$check( wp_get_attachment_image( $original, $size, false, $attrs ) === forestas_framed_image( $original, 'card', $size, $attrs ), "senza scelta: immagine $size diversa da wp_get_attachment_image()" );
}

// Senza il plugin nuovo la regola CSS non c'è: la foto resta al centro, senza errori
if ( ! function_exists( 'wmwp_image_framing_style' ) ) {
	forestas_framing_save( $original, [ 'common' => [ 'x' => 30, 'y' => 10, 'zoom' => 1.5 ], 'formats' => [] ] );
	$check( wp_get_attachment_image( $original, 'full', false, $attrs ) === forestas_framed_image( $original, 'card', 'full', $attrs ), 'senza plugin: immagine diversa' );
	echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS (senza plugin)\n";
	exit( $failures ? 1 : 0 );
}

// 2. Scelta comune e correzione di un formato
$common = [ 'x' => 30.0, 'y' => 10.0, 'zoom' => 1.0 ];
$slide  = [ 'x' => 50.0, 'y' => 0.0, 'zoom' => 1.5 ];
forestas_framing_save( $original, [ 'common' => $common, 'formats' => [ 'slide' => $slide ] ] );
$check( $common == forestas_framing( $original, 'card' ), 'card: attesa la scelta comune' );
$check( $slide == forestas_framing( $original, 'slide' ), 'slide: attesa la sua correzione' );
$card_html  = forestas_framed_image( $original, 'card', 'large', $attrs );
$slide_html = forestas_framed_image( $original, 'slide', 'full', $attrs );
$check( str_contains( $card_html, 'style="object-position:30% 10%;transform-origin:30% 10%"' ) && str_contains( $card_html, 'srcset=' ), 'card: ' . $card_html );
$check( str_contains( $slide_html, 'scale:1.5' ), 'slide: ' . $slide_html );

// 3. Ingrandita: il file intero, senza srcset, che il browser sceglierebbe sulla misura del riquadro
$full  = (string) wp_get_attachment_image_url( $original, 'full' );
$check( ! str_contains( $slide_html, 'srcset=' ) && ! str_contains( $slide_html, 'sizes=' ) && str_contains( $slide_html, 'src="' . $full . '"' ), 'ingrandita: atteso il file intero senza srcset' );
forestas_framing_save( $original, [ 'common' => $slide, 'formats' => [] ] );
$check( str_contains( forestas_framed_image( $original, 'gallery', 'medium', $attrs ), 'src="' . $full . '"' ), 'galleria ingrandita: atteso il file intero' );
$check( str_contains( forestas_framed_image( $original, 'card', 'large', $attrs ), 'src="' . $full . '"' ), 'card ingrandita: atteso il file intero' );
$check( str_contains( wp_get_attachment_image( $original, 'full' ), 'srcset=' ), 'il srcset manca anche alle altre foto della pagina' );

// 4. Copia inglese: stessa scelta, salvata sull'originale, e resta dopo un salvataggio dell'italiano
$copy = $make_image( 'prova-9215-en.jpg' );
$trid = apply_filters( 'wpml_element_trid', null, $original, 'post_attachment' );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $copy, 'element_type' => 'post_attachment', 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
$check( $original === forestas_framing_original_id( $copy ) && $original === forestas_framing_original_id( $original ), 'originale della copia inglese: ' . forestas_framing_original_id( $copy ) );
forestas_framing_save( $copy, [ 'common' => $common, 'formats' => [ 'hero' => $slide ] ] );
$check( forestas_framing_get( $original ) == forestas_framing_get( $copy ) && $slide == forestas_framing( $original, 'hero' ), 'scelta dalla copia inglese: non si legge dall\'originale' );
$check( '' === get_post_meta( $copy, FORESTAS_META_FRAMING, true ), 'il dato non deve stare sulla copia inglese' );
wp_update_post( [ 'ID' => $original, 'post_title' => 'prova-9215-it salvata' ] );
$check( $slide == forestas_framing( $copy, 'hero' ) && '' === get_post_meta( $copy, FORESTAS_META_FRAMING, true ), 'dopo un salvataggio dell\'italiano la scelta non è più quella' );

// 5. Niente da salvare: il meta si toglie; una correzione uguale alla scelta comune resta, per non muoversi con lei
$center = [ 'x' => 50.0, 'y' => 50.0, 'zoom' => 1.0 ];
forestas_framing_save( $original, [ 'common' => $center, 'formats' => [] ] );
$check( ! metadata_exists( 'post', $original, FORESTAS_META_FRAMING ) && null === forestas_framing( $original, 'hero' ), 'al centro senza correzioni: il meta deve sparire' );
forestas_framing_save( $original, [ 'common' => $common, 'formats' => [ 'card' => $common ] ] );
$check( isset( forestas_framing_get( $original )['formats']['card'] ), 'correzione uguale alla comune: va tenuta' );
// Un formato riportato al centro mentre la scelta comune è un'altra
forestas_framing_save( $original, [ 'common' => $common, 'formats' => [ 'card' => $center ] ] );
$check( ! str_contains( forestas_framed_image( $original, 'card', 'large', $attrs ), 'style=' ) && $center == forestas_framing( $original, 'card' ), 'formato corretto al centro: deve restare al centro' );

// 6. Valori non validi
$bad = [
	'x 101'       => [ 'common' => [ 'x' => 101, 'y' => 0, 'zoom' => 1 ] ],
	'zoom 5'      => [ 'common' => [ 'x' => 1, 'y' => 0, 'zoom' => 5 ] ],
	'zoom 0'      => [ 'common' => [ 'x' => 1, 'y' => 0, 'zoom' => 0 ] ],
	'senza y'     => [ 'common' => [ 'x' => 1, 'zoom' => 1 ] ],
	'testo'       => [ 'common' => [ 'x' => 'a', 'y' => 0, 'zoom' => 1 ] ],
	'stringa'     => 'x',
	'null'        => null,
	'senza common' => [ 'formats' => [] ],
	'formato'     => [ 'common' => $common, 'formats' => [ 'inventato' => $common ] ],
	'formats'     => [ 'common' => $common, 'formats' => 'x' ],
	'correzione'  => [ 'common' => $common, 'formats' => [ 'card' => [ 'x' => -1, 'y' => 0, 'zoom' => 1 ] ] ],
];
foreach ( $bad as $name => $value ) {
	$check( null === forestas_framing_sanitize( $value ), "valore non valido accettato: $name" );
}
$check( [ 'common' => [ 'x' => 33.3, 'y' => 66.7, 'zoom' => 1.3 ], 'formats' => [] ] == forestas_framing_sanitize( [ 'common' => [ 'x' => 33.333, 'y' => 66.666, 'zoom' => 1.25001 ] ] ), 'arrotondamento: ' . wp_json_encode( forestas_framing_sanitize( [ 'common' => [ 'x' => 33.333, 'y' => 66.666, 'zoom' => 1.25001 ] ] ) ) );

// 7. Formati: cinque, con almeno una forma, e zone coperte dentro il riquadro
$formats = forestas_framing_formats();
$check( [ 'card', 'hero', 'slide', 'band', 'gallery' ] === array_keys( $formats ), 'formati: ' . implode( ', ', array_keys( $formats ) ) );
foreach ( $formats as $key => $format ) {
	$check( '' !== $format['label'] && [] !== $format['shapes'], "formato $key senza nome o senza forme" );
	foreach ( $format['shapes'] as $shape ) {
		$check( $shape['width'] > 0 && $shape['height'] > 0 && '' !== $shape['label'], "formato $key: forma non valida" );
		foreach ( $shape['covers'] as [ $left, $top, $width, $height ] ) {
			$check( $left >= 0 && $top >= 0 && $left + $width <= 100 && $top + $height <= 100, "formato $key: zona coperta fuori dal riquadro" );
		}
	}
}

// 8. Foto cancellata ma ancora indicata in una slide o in un riquadro
$gone = array_shift( $created );
wp_delete_attachment( $gone, true );
$check( '' === forestas_framed_image( $gone, 'slide', 'full', $attrs ) && '' === forestas_framed_image( 0, 'slide', 'full', $attrs ), 'foto cancellata: attesa una stringa vuota' );

echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

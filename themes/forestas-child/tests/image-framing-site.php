<?php
/**
 * Test (oc:9215): la parte da tenere scelta per una foto arriva in ogni punto del sito che la taglia (card, testata, slide,
 * riquadri della home, galleria, ricerca), e le foto dello shard non la prendono.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/image-framing-site.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Usa una foto e una news di prova, che cancella, e rimette i campi della home.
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

if ( ! function_exists( 'forestas_framing_save' ) || ! function_exists( 'forestas_home_band_image' ) ) {
	echo "FAIL: funzioni della parte da tenere non trovate\n";
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
$front      = forestas_home_main_id();
$home_meta  = [];
foreach ( [ 'map_image', 'trails_image' ] as $key ) {
	$home_meta[ $key ] = get_post_meta( $front, FORESTAS_HOME_META_PREFIX . $key, true );
}
$image   = 0;
$post_id = 0;
$cleanup = function () use ( &$image, &$post_id, $front, $home_meta ) {
	foreach ( $home_meta as $key => $value ) {
		'' === $value ? delete_post_meta( $front, FORESTAS_HOME_META_PREFIX . $key ) : update_post_meta( $front, FORESTAS_HOME_META_PREFIX . $key, $value );
	}
	$post_id && wp_delete_post( $post_id, true );
	// WPML crea da solo una copia di ogni allegato, sullo stesso file: si tolgono tutte
	$file = $image ? get_post_meta( $image, '_wp_attached_file', true ) : '';
	foreach ( $file ? $GLOBALS['wpdb']->get_col( $GLOBALS['wpdb']->prepare( "SELECT post_id FROM {$GLOBALS['wpdb']->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) : [] as $id ) {
		wp_delete_attachment( (int) $id, true );
	}
	$post_id = 0;
	$image   = 0;
};
register_shutdown_function( $cleanup );
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

$canvas = imagecreatetruecolor( 2000, 1300 );
ob_start();
imagejpeg( $canvas );
$file  = wp_upload_bits( 'prova-9215-sito.jpg', null, (string) ob_get_clean() );
$image = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => 'prova-9215-sito', 'post_status' => 'inherit' ], $file['file'], 0, true );
wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $file['file'] ) );
$post_id = wp_insert_post( [ 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Prova 9215', 'post_content' => 'Testo', 'meta_input' => [ '_thumbnail_id' => $image, FORESTAS_META_GALLERIA => [ $image ] ] ] );
update_post_meta( $front, FORESTAS_HOME_META_PREFIX . 'map_image', $image );
update_post_meta( $front, FORESTAS_HOME_META_PREFIX . 'trails_image', $image );

// Un punto diverso per formato: così si vede se un posto usa il formato sbagliato
$formats = [];
foreach ( array_keys( forestas_framing_formats() ) as $i => $format ) {
	$formats[ $format ] = [ 'x' => 10 + $i, 'y' => 0, 'zoom' => 1 ];
}
$style = fn( string $format ): string => 'object-position:' . $formats[ $format ]['x'] . '% 0%;transform-origin:' . $formats[ $format ]['x'] . '% 0%';
$card  = [ 'id' => 'mtb', 'name' => 'Mountain Bike', 'name_lang' => null, 'icon' => '', 'count' => 2, 'km' => 1.0, 'url' => 'https://site.test/', 'image' => 'https://example.test/mtb.jpg' ];

$render = function () use ( $post_id, $image, $card ): array {
	global $post;
	$post = get_post( $post_id );
	setup_postdata( $post );
	$header = do_shortcode( '[forestas_testata]' );
	wp_reset_postdata();
	return [
		'card in evidenza' => [ 'card', forestas_card( $post_id, 'evidenza' ) ],
		'card compatta'    => [ 'card', forestas_card( $post_id, 'compatta' ) ],
		'testata'          => [ 'hero', $header ],
		'slide'            => [ 'slide', forestas_home_slider_html( [ [ 'heading' => 'Prova', 'text' => '', 'section' => '', 'image_id' => $image, 'link_url' => '', 'link_text' => '' ] ] ) ],
		'mappa'            => [ 'band', forestas_home_map_banner_html() ],
		'catasto'          => [ 'band', forestas_home_cards_band( 'trails', [ $card ] ) ],
		'galleria'         => [ 'gallery', forestas_galleria( $post_id ) ],
	];
};

foreach ( $render() as $place => [ $format, $html ] ) {
	$check( str_contains( $html, 'prova-9215-sito' ), "$place: la foto di prova non c'è" );
	$check( ! str_contains( $html, 'object-position' ), "$place: senza scelta non deve avere uno stile" );
}
$check( ! array_key_exists( 'framing', (array) forestas_search_card( $post_id, 'news', 'News' )['image'] ), 'ricerca: senza scelta il campo framing non deve esserci' );

forestas_framing_save( $image, [ 'common' => [ 'x' => 99, 'y' => 99, 'zoom' => 1 ], 'formats' => $formats ] );
foreach ( $render() as $place => [ $format, $html ] ) {
	$check( 1 === substr_count( $html, 'object-position' ) && str_contains( $html, 'style="' . $style( $format ) . '"' ), "$place: atteso lo stile del formato $format una volta sola" );
}
$check( str_contains( forestas_card( $post_id, 'evidenza' ), 'wp-post-image' ), 'la card deve tenere la classe wp-post-image' );
$check( ! str_contains( forestas_home_cards_band( 'trails', [ $card ] ), 'mtb.jpg" style' ), 'la foto dello shard nella card non deve avere uno stile' );
$check( [ 'x' => 10.0, 'y' => 0.0, 'zoom' => 1.0 ] == ( forestas_search_card( $post_id, 'news', 'News' )['image']['framing'] ?? null ), 'ricerca: framing del formato card' );

// Ingrandita, la ricerca prende un file abbastanza grande (il plugin non mette srcset)
forestas_framing_save( $image, [ 'common' => [ 'x' => 10, 'y' => 0, 'zoom' => 2 ], 'formats' => [] ] );
$check( wp_get_attachment_image_url( $image, 'full' ) === forestas_search_card( $post_id, 'news', 'News' )['image']['src'], 'ricerca ingrandita: atteso il file intero' );

// Ingrandita, ogni foto usa il file intero: è quello su cui la finestra calcola l'avviso «sgranata»
$full = (string) wp_get_attachment_image_url( $image, 'full' );
foreach ( $render() as $place => [ $format, $html ] ) {
	$check( 1 === preg_match( '/<img[^>]*src="' . preg_quote( $full, '/' ) . '"[^>]*scale:2/', $html ) || 1 === preg_match( '/<img[^>]*scale:2[^>]*src="' . preg_quote( $full, '/' ) . '"/', $html ), "$place ingrandita: atteso il file intero" );
}

// Una foto ingrandita esce dal riquadro, che deve tagliarla con `clip`: con il solo `hidden` il riquadro scorre dentro quando il
// browser porta la foto in vista (VoiceOver, scrollIntoView) e il punto scelto si sposta
$css = '';
foreach ( [ 'style.css', 'assets/css/home.css', 'assets/css/home-slider.css' ] as $file ) {
	$css .= preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( get_stylesheet_directory() . '/' . $file ) );
}
foreach ( [ '.forestas-card__media', '.forestas-testata', '.forestas-galleria a', '.forestas-home-map__image', '.forestas-home-cc__photo', '.forestas-home .sase-hero--slide .sase-hero__image' ] as $box ) {
	$check( 1 === preg_match( '/(?:^|\})\s*' . preg_quote( $box, '/' ) . '\s*\{[^}]*overflow:\s*clip/', $css ), "$box: atteso overflow: clip" );
}

echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

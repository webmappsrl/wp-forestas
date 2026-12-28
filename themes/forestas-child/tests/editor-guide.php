<?php
/**
 * Test (oc:9212): testo guida sotto l'editor. C'è su news, eventi e «Da sapere» italiani, con il nome del riquadro che
 * quel contenuto ha davvero; non c'è su pagine, slide e traduzioni inglesi. Su contenuti di prova che cancella.
 * Sotto foto e riassunto c'è scritto dove si vedono.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-guide.php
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

require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/meta-boxes.php';
wp_set_current_user( (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );

$create = function ( string $type ) use ( &$post_ids ): WP_Post {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'draft', 'post_title' => 'Prova testo guida' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return get_post( $id );
};
// Quello che la schermata di modifica stampa sotto l'editor, con i riquadri già registrati come in edit-form-advanced.php
$screen = function ( WP_Post $post ): string {
	$GLOBALS['wp_meta_boxes'] = [];
	set_current_screen( $post->post_type );
	do_action( 'add_meta_boxes', $post->post_type, $post );
	do_action( "add_meta_boxes_{$post->post_type}", $post );
	ob_start();
	do_action( 'edit_form_after_editor', $post );
	return (string) ob_get_clean();
};

$boxes = [
	'post'      => '«Allegati, collegamenti e galleria»',
	'evento'    => '«Allegati, collegamenti e galleria»',
	'da_sapere' => '«Allegati e galleria»',
];
foreach ( $boxes as $type => $box ) {
	$html = $screen( $create( $type ) );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	foreach ( [
		'Come scrivere il testo',
		'Il titolo c\'è già in cima alla pagina: qui parti da «Titolo 2», e usa «Titolo 3» per le parti più piccole.',
		'Se incolli da Word o da un sito, usa «Incolla come testo», così non porti dietro caratteri e colori.',
		'Nei link scrivi dove portano, per esempio «Scarica il regolamento», non «clicca qui».',
		"Domande e risposte vanno nel riquadro «Accordion»; file e foto nel riquadro {$box}, qui sotto.",
		'Qui si scrive solo in italiano: l\'inglese si aggiunge dalla traduzione di WPML.',
	] as $line ) {
		$check( str_contains( $text, $line ), "{$type}: «{$line}»" );
	}
	$check( 5 === substr_count( $html, '<li>' ), "{$type}: cinque voci" );
}

foreach ( [ 'page', 'slide' ] as $type ) {
	$check( ! str_contains( $screen( $create( $type ) ), 'Come scrivere il testo' ), "{$type}: niente testo guida" );
}

// Sotto «Immagine in evidenza» e «Riassunto» c'è scritto dove si vedono, tipo per tipo
$help = fn( WP_Post $post, string $field ): string => html_entity_decode( wp_strip_all_tags( forestas_field_place_help( $post, $field ) ), ENT_QUOTES, 'UTF-8' );
foreach ( array_keys( $boxes ) as $type ) {
	$post = $create( $type );
	$check( 'Si vede in cima alla pagina, nelle card e quando si condivide il link.' === $help( $post, 'image' ), "{$type}: dove si vede la foto" );
	$check( 'Si legge sotto il titolo e nei risultati della ricerca.' === $help( $post, 'excerpt' ), "{$type}: dove si legge il riassunto" );
}
$pages = [
	'contatti'          => [
		'Si vede in cima alla pagina, nei risultati della ricerca e quando si condivide il link.Con «Solo titolo centrato» nella pagina non si vede: esce nei risultati della ricerca e quando si condivide il link.',
		'Si legge sotto il titolo e nei risultati della ricerca.Con «Solo titolo centrato» nella pagina non si legge: esce nei risultati della ricerca.',
		'due righe: vale quella della testata scelta',
	],
	'mappa-interattiva' => [ 'Nella pagina non si vede: esce nei risultati della ricerca e quando si condivide il link.', 'Nella pagina non si legge: esce nei risultati della ricerca.', 'senza testata' ],
	'cammini'           => [ 'Si vede in cima alla pagina e quando si condivide il link.Con «Solo titolo centrato» nella pagina non si vede: esce quando si condivide il link.', 'Si legge sotto il titolo.', 'fuori dalla ricerca' ],
	'home'              => [ 'Nella pagina non si vede: esce quando si condivide il link.', '', 'solo per i link condivisi' ],
];
foreach ( $pages as $path => [ $image, $excerpt, $why ] ) {
	$page = get_page_by_path( $path );
	$check( $image === $help( $page, 'image' ), "pagina «{$path}», foto, {$why}: " . $help( $page, 'image' ) );
	$check( $excerpt === $help( $page, 'excerpt' ), "pagina «{$path}», riassunto, {$why}: " . $help( $page, 'excerpt' ) );
}
$check( '' === $help( $create( 'slide' ), 'image' ), 'slide: ha già il suo aiuto' );
$box = _wp_post_thumbnail_html( null, $create( 'post' ) );
$check( str_contains( $box, 'Si vede in cima alla pagina, nelle card e quando si condivide il link.' ) && str_contains( $box, 'aria-describedby="forestas-place-image"' ), 'foto: l\'aiuto è nel riquadro e lo legge anche uno screen reader' );
$GLOBALS['post'] = $create( 'post' );
do_action( 'load-post.php' );
ob_start();
post_excerpt_meta_box( $GLOBALS['post'] );
$box = (string) ob_get_clean();
$check( str_contains( $box, 'Si legge sotto il titolo' ) && ! str_contains( $box, 'wordpress.org' ), 'riassunto: l\'aiuto sostituisce quello generico di WordPress' );
unset( $GLOBALS['post'] );

// Traduzione inglese aperta nell'editor normale: direbbe di scrivere in italiano
$original    = $create( 'post' );
$translation = $create( 'post' );
$trid        = apply_filters( 'wpml_element_trid', null, $original->ID, 'post_post' );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $translation->ID, 'element_type' => 'post_post', 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
$check( ! str_contains( $screen( $translation ), 'Come scrivere il testo' ), 'traduzione inglese: niente testo guida' );
$check( str_contains( $screen( $original ), 'Come scrivere il testo' ), 'il suo originale: testo guida' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

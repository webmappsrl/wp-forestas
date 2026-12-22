<?php
/**
 * Test (oc:9197): accordion dei contenuti. Formattazione ammessa nel testo delle voci, voci complete, traduzione con
 * l'ordine e le voci dell'originale, tipi e pagine che li hanno, stampa sopra e sotto la descrizione, password.
 * Su contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/accordion.php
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
$create = function ( string $type, array $fields = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova accordion', 'post_content' => 'DESCRIZIONE' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
$translate = function ( int $original, int $translation, string $type ): void {
	$trid = apply_filters( 'wpml_element_trid', null, $original, "post_{$type}" );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $translation, 'element_type' => "post_{$type}", 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
};

$a = 'v0000000a';
$b = 'v0000000b';
$c = 'v0000000c';
$g = 'g0000000a';
$h = 'g0000000b';
// Voci di tutti i gruppi, una dopo l'altra
$items_of = fn( int $id ): array => array_merge( [], ...array_column( forestas_accordion_get( $id ), 'items' ) );

// Testo: solo la formattazione dell'editor ridotto (R21)
$dirty = '<h2>Titolo</h2>dopo <strong>forte</strong> <em>corsivo</em> <a href="https://example.org/x" onclick="x()">link</a><img src="x.png"><iframe src="https://example.org"></iframe><script>alert(1)</script><style>p{}</style><table><tr><td>uno</td><td>due</td></tr></table><ul><li>voce</li></ul>[gallery]';
$clean = forestas_accordion_sanitize_text( $dirty );
$check( 0 === preg_match( '/<(h2|img|iframe|script|style|table|td)\b|onclick|alert\(1\)|p\{\}/', $clean ), "testo: tag vietati tolti ({$clean})" );
$check( str_contains( $clean, '<strong>forte</strong> <em>corsivo</em> <a href="https://example.org/x">link</a>' ) && str_contains( $clean, '<ul><li>voce</li></ul>' ), 'testo: formattazione ammessa' );
$check( 1 === preg_match( '/Titolo\s+dopo/', $clean ) && 1 === preg_match( '/uno\s+due/', $clean ), 'testo: le parole dei blocchi tolti restano staccate' );
$check( $clean === forestas_accordion_sanitize_text( $clean ), 'testo: ripulirlo di nuovo non lo cambia' );
$check( "Uno\n\ndue" === forestas_accordion_sanitize_text( "<h2>Uno</h2>\r\n\r\ndue" ) && "Uno\n\ndue" === forestas_accordion_sanitize_text( str_replace( "\n", "\r\n", "Uno\n\ndue" ) ), 'testo: a capo del browser uguali a quelli salvati' );
$check( ! str_contains( forestas_accordion_sanitize_text( '<a href="javascript:alert(1)">x</a>' ), 'javascript' ), 'testo: indirizzi pericolosi tolti' );

// Voci complete e dati salvati
$post = $create( 'post' );
update_post_meta(
	$post,
	FORESTAS_ACCORDION_ITEMS,
	[
		$c => [ 'title' => 'C <b>it</b>', 'text' => "Primo\n\nSecondo [gallery]" ],
		$a => [ 'title' => 'A it', 'text' => 'Testo A' ],
		'v00000001' => [ 'title' => 'Solo titolo', 'text' => '<p>&nbsp;</p>' ],
		'v00000002' => [ 'title' => ' ', 'text' => 'Solo testo' ],
		$b => [ 'title' => 'B it', 'text' => 'Testo B' ],
	]
);
$data = forestas_accordion_get( $post )[ FORESTAS_ACCORDION_DEFAULT_GROUP ];
$check( [ $c, $a, $b ] === array_keys( $data['items'] ), 'voci: solo quelle complete, nel loro ordine' );
$check( 'C it' === $data['items'][ $c ]['title'], 'voci: titolo senza tag' );
$check( 5 === count( get_post_meta( $post, FORESTAS_ACCORDION_ITEMS, true ) ), 'voci: quelle incomplete restano salvate' );
$check( '' === $data['title'] && '' === $data['position'], 'senza titolo del gruppo, sotto la descrizione' );
$empty = $create( 'post' );
$check( [] === forestas_accordion_get( $empty ), 'contenuto senza accordion' );

// Traduzione: ordine e voci dell'originale, testi suoi (R16)
$en = $create( 'post' );
$translate( $post, $en, 'post' );
update_post_meta( $en, FORESTAS_ACCORDION_ITEMS, [ $a => [ 'title' => 'A en', 'text' => 'Text A' ], 'v0000000d' => [ 'title' => 'Tolta', 'text' => 'Removed' ], $c => [ 'title' => 'C en', 'text' => 'Text C' ] ] );
$check( [ $c => 'C en', $a => 'A en' ] === array_map( fn( $i ) => $i['title'], $items_of( $en ) ), 'traduzione: ordine italiano, senza la voce tolta né quella non tradotta' );
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ $g => [ 'position' => 'before', 'items' => [ $c, $a, $b ] ] ] );
$check( 'before' === forestas_accordion_get( $en )[ $g ]['position'], 'traduzione: posizione dell\'originale' );

wp_update_post( [ 'ID' => $post, 'post_status' => 'draft' ] );
$check( [ $c, $a ] === array_keys( $items_of( $en ) ), 'traduzione: ordine italiano anche con l\'originale in bozza, per un visitatore' );
wp_update_post( [ 'ID' => $post, 'post_status' => 'publish' ] );

// Contenuto che esiste solo in inglese
$only_en = $create( 'post' );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $only_en, 'element_type' => 'post_post', 'trid' => false, 'language_code' => 'en-us', 'source_language_code' => null ] );
update_post_meta( $only_en, FORESTAS_ACCORDION_ITEMS, [ $a => [ 'title' => 'Alone', 'text' => 'Text' ] ] );
$check( [ $a ] === array_keys( $items_of( $only_en ) ) && ! forestas_accordion_is_translation( $only_en ), 'solo inglese: le sue voci' );
$check( forestas_accordion_is_translation( $en ) && ! forestas_accordion_is_translation( $post ), 'traduzione riconosciuta' );

// Tipi e pagine che li hanno (R1)
$page = $create( 'page' );
$check( forestas_accordion_supports( get_post( $page ) ), 'pagina nuova: sì' );
update_post_meta( $page, 'us_content_id', (string) forestas_text_template_id() );
$check( forestas_accordion_supports( get_post( $page ) ), 'pagina di testo: sì' );
$other_template = (int) ( get_posts( [ 'post_type' => 'us_content_template', 'numberposts' => 1, 'fields' => 'ids', 'exclude' => [ forestas_text_template_id() ] ] )[0] ?? 0 );
update_post_meta( $page, 'us_content_id', (string) $other_template );
$check( $other_template > 0 && ! forestas_accordion_supports( get_post( $page ) ), 'pagina con un altro template: no' );
$check( ! forestas_accordion_supports( get_post( (int) get_option( 'page_on_front' ) ) ), 'Home: no' );
foreach ( [ 'evento', 'da_sapere' ] as $type ) {
	$check( forestas_accordion_supports( get_post( $create( $type ) ) ), "{$type}: sì" );
}
$check( ! forestas_accordion_supports( get_post( $create( 'slide' ) ) ), 'slide: no' );

// Stampa (R7, R8, R13): `$post` ha la posizione «sopra»
$body = forestas_corpo_contenuto( $post );
$check( strpos( $body, 'Testo A' ) < strpos( $body, 'DESCRIZIONE' ) && 1 === substr_count( $body, 'Testo A' ), 'sopra la descrizione, una volta sola' );
$check( 3 === substr_count( $body, 'data-forestas-accordion="closed"' ) && ! str_contains( $body, ' hidden' ), 'voci chiuse solo dallo script' );
$check( 1 === preg_match( '#id="voce-v0000000a"></span><h2 class="forestas-accordion__title"[^>]*>A it</h2>#', $body ), 'senza titolo del gruppo: voci h2, con la loro ancora' );
$check( ! str_contains( do_shortcode( $body ), 'Secondo <' ) && str_contains( do_shortcode( $body ), 'Secondo &#x5B;gallery]' ), 'gli shortcode non partono nemmeno ripassando il testo' );
$check( str_contains( $body, '<p>Primo</p>' ) && str_contains( $body, 'Secondo &#x5B;gallery]' ), 'testo: paragrafi della redazione, shortcode non eseguiti' );
update_post_meta( $post, FORESTAS_ACCORDION_TITLES, [ $g => 'Domande & risposte' ] );
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ $g => [ 'position' => '', 'items' => [ $c, $a, $b ] ] ] );
$body = forestas_corpo_contenuto( $post );
$check( strpos( $body, 'Testo A' ) > strpos( $body, 'DESCRIZIONE' ), 'sotto la descrizione' );
$check( 1 === preg_match( '#<h2 class="forestas-accordion__heading"[^>]*>Domande &amp; risposte</h2>#', $body ) && 3 === substr_count( $body, '<h3 class="forestas-accordion__title"' ), 'con il titolo del gruppo: h2, voci h3' );
// Più gruppi (R4, R7, R8)
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, [ $h => [ 'position' => 'after', 'items' => [ $b, 'v00000001' ] ], 'g0000000c' => [ 'position' => '', 'items' => [ 'v00000002' ] ], $g => [ 'position' => 'before', 'items' => [ $a, $b, 'v0000dead' ] ] ] );
$groups = forestas_accordion_get( $post );
$check( [ $h, $g ] === array_keys( $groups ), 'gruppi: ordine del riquadro, senza quello che non ha voci complete' );
$check( [ $b ] === array_keys( $groups[ $h ]['items'] ) && [ $a, $c ] === array_keys( $groups[ $g ]['items'] ), 'voce ripetuta una volta sola, voce senza gruppo nell\'ultimo' );
$body = forestas_corpo_contenuto( $post );
$check( strpos( $body, 'Testo A' ) < strpos( $body, 'DESCRIZIONE' ) && strpos( $body, 'DESCRIZIONE' ) < strpos( $body, 'Testo B' ), 'un gruppo sopra e uno sotto' );
$check( 1 === preg_match( '#<h3 [^>]*>A it</h3>#', $body ) && 1 === preg_match( '#<h2 class="forestas-accordion__title"[^>]*>B it</h2>#', $body ), 'livelli dei titoli per gruppo' );
$check( '' === forestas_accordion_get( $en )[ $g ]['title'], 'traduzione: titolo del gruppo non tradotto, gruppo senza titolo' );
update_post_meta( $en, FORESTAS_ACCORDION_TITLES, [ $g => 'Questions' ] );
$check( 'Questions' === forestas_accordion_get( $en )[ $g ]['title'] && [ $a, $c ] === array_keys( forestas_accordion_get( $en )[ $g ]['items'] ), 'traduzione: titolo e voci del suo gruppo' );
update_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, 'rotto' );
$check( [ $c, $a, $b ] === array_keys( $items_of( $post ) ), 'disposizione non valida: nessuna voce persa' );

update_post_meta( $empty, FORESTAS_ACCORDION_TITLES, [ $g => 'Titolo solo' ] );
update_post_meta( $empty, FORESTAS_ACCORDION_LAYOUT, [ $g => [ 'position' => '', 'items' => [] ] ] );
$check( ! str_contains( forestas_corpo_contenuto( $empty ), 'forestas-accordion' ) && ! str_contains( forestas_corpo_contenuto( $empty ), 'Titolo solo' ), 'senza voci non esce nulla' );
wp_update_post( [ 'ID' => $post, 'post_password' => 'segreta' ] );
$check( ! str_contains( forestas_corpo_contenuto( $post ), 'Testo A' ) && ! str_contains( forestas_corpo_contenuto( $post ), 'Domande' ), 'password: niente voci' );

// Pagina di testo: lo shortcode del template
update_post_meta( $page, 'us_content_id', (string) forestas_text_template_id() );
update_post_meta( $page, FORESTAS_ACCORDION_ITEMS, [ $a => [ 'title' => 'A pagina', 'text' => 'Testo pagina' ] ] );
$GLOBALS['post'] = get_post( $page );
setup_postdata( $GLOBALS['post'] );
$html = do_shortcode( '[forestas_pagina_testo]' );
wp_reset_postdata();
$check( strpos( $html, 'Testo pagina' ) > strpos( $html, 'DESCRIZIONE' ), 'pagina di testo: sotto la descrizione' );

$cleanup();
echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

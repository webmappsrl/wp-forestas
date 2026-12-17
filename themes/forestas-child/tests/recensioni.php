<?php
/**
 * Test (oc:9179): recensioni nella scheda del sentiero. Testata con stelle, media e numero, sezione «Opinioni e
 * recensioni» con valutazione generale, dettagli, «Scrivi una recensione» ed elenco; i casi senza recensioni, con lo
 * shard che non risponde, senza form, fuori dai sentieri e con un `wp-package` senza le recensioni.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/recensioni.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella pagina e copie di prova, rimette config, chiavi e lingua.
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
foreach ( [ 'forestas_reviews_state', 'forestas_rating_text', 'forestas_stars_html', 'forestas_reviews_hero_html', 'forestas_reviews_section_html', 'forestas_review_item_html' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$track = 990101;
$empty = 990102;
$down  = 990103;
$saved = [];
foreach ( [ WMWP_APP_CONFIG_OPTION, WMWP_OPTION_RECAPTCHA_SITE_KEY, WMWP_OPTION_RECAPTCHA_SECRET, WMWP_OPTION_FORMS_TOKEN ] as $name ) {
	$saved[ $name ] = get_option( $name, null );
}
// La pagina vera con la stessa chiave si mette da parte durante il test
$existing = get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_wpf_pagina', 'meta_value' => 'recensioni', 'fields' => 'ids', 'numberposts' => -1, 'suppress_filters' => true ] );
foreach ( $existing as $id ) {
	update_post_meta( $id, '_wpf_pagina', 'recensioni-test-9179' );
}
$pages   = [];
$restore = function () use ( &$pages, $existing, $saved, $track, $empty, $down ) {
	foreach ( $pages as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $existing as $id ) {
		update_post_meta( $id, '_wpf_pagina', 'recensioni' );
	}
	foreach ( $saved as $name => $value ) {
		null === $value ? delete_option( $name ) : update_option( $name, $value, false );
	}
	foreach ( [ $track, $empty, $down ] as $id ) {
		delete_option( 'wmwp_reviews_' . $id );
	}
	do_action( 'wpml_switch_language', 'it' );
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: eccezione: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

do_action( 'wpml_switch_language', 'it' );
$pages[] = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Valuta test 9179', 'post_name' => 'valuta-test-9179' ] );
update_post_meta( $pages[0], '_wpf_pagina', 'recensioni' );
update_option( WMWP_OPTION_RECAPTCHA_SITE_KEY, 'chiave-del-sito', false );
update_option( WMWP_OPTION_RECAPTCHA_SECRET, 'segreto', false );
update_option( WMWP_OPTION_FORMS_TOKEN, 'token', false );
$use_form = function ( bool $present ) use ( $saved ) {
	$copy                                 = is_array( $saved[ WMWP_APP_CONFIG_OPTION ] ) ? $saved[ WMWP_APP_CONFIG_OPTION ] : [];
	$config                               = is_array( $copy['config'] ?? null ) ? $copy['config'] : [];
	$config['OPTIONS']['reports_enabled'] = true;
	$config['APP']['report_form']         = $present ? [
		[
			'id'     => 'recensione',
			'label'  => [ 'it' => 'Valuta la tua esperienza' ],
			'fields' => [
				[ 'name' => 'sentiero', 'type' => 'reportable', 'model' => 'ec_track', 'required' => true, 'label' => [ 'it' => 'Sentiero' ] ],
				[ 'name' => 'overall', 'type' => 'rating', 'required' => true, 'label' => [ 'it' => 'Valutazione generale', 'en' => 'General rating' ] ],
				[ 'name' => 'text', 'type' => 'textarea', 'label' => [ 'it' => 'La tua recensione' ] ],
			],
		],
	] : [];
	update_option( WMWP_APP_CONFIG_OPTION, array_merge( $copy, [ 'url' => wmwp_app_config_url(), 'config' => $config ] ), false );
};

// Recensioni come le dà il plugin: nella copia buona, letta da wmwp_reviews() senza richieste
$label   = fn( string $it, string $en ): array => [ 'it' => $it, 'en' => $en ];
$ratings = function ( ?float $overall, int $count ) use ( $label ): array {
	return [
		'overall'        => [ 'label' => $label( 'Valutazione generale', 'General rating' ), 'max' => 5, 'average' => $overall, 'count' => $count ],
		'easy_to_follow' => [ 'label' => $label( 'Facile da seguire', 'Easy to follow' ), 'max' => 5, 'average' => 3.5, 'count' => 2 ],
		'dangers'        => [ 'label' => $label( 'Pericoli da considerare', 'Dangers to consider' ), 'max' => 3, 'average' => null, 'count' => 0 ],
	];
};
$review  = fn( array $values = [] ): array => array_merge( [ 'date' => '2026-12-10T09:12:00+01:00', 'author' => 'Nome di prova', 'ratings' => [ 'overall' => 5 ], 'text' => 'Bel sentiero', 'lang' => 'it' ], $values );
$data    = fn( int $count, array $votes, array $items ): array => [ 'count' => $count, 'main' => 'overall', 'ratings' => $votes, 'items' => $items ];
$store   = function ( int $id, ?array $reviews ) {
	update_option( 'wmwp_reviews_' . $id, [ 'at' => time(), 'url' => wmwp_shard_reviews_url( (int) get_option( WMWP_OPTION_APP_ID, 0 ), $id ), 'data' => $reviews ], false );
};
$detail_of = fn( int $id, string $route_type = 'route-type-trail' ): array => [ 'type' => 'track', 'id' => $id, 'feature' => [ 'properties' => [ 'taxonomies' => [ 'route-type' => [ [ 'identifier' => $route_type ] ] ] ] ] ];
$hero_of = fn( ?array $reviews, string $url = 'https://example.test/valuta/?f=1' ): string => forestas_reviews_hero_html( [ 'show' => true, 'reviews' => $reviews, 'form_url' => $url ] );
$text_of = fn( string $html ): string => trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $html ) ), ENT_QUOTES ) ) );

// 1. Quando si vedono
$use_form( true );
$store( $track, $data( 1, $ratings( 4.0, 1 ), [ $review() ] ) );
$store( $empty, $data( 0, $ratings( null, 0 ), [] ) );
$store( $down, null );
$state = forestas_reviews_state( $detail_of( $track ) );
$check( true === $state['show'] && 1 === ( $state['reviews']['count'] ?? null ) && false !== strpos( $state['form_url'], 'valuta-test-9179' ) && false !== strpos( $state['form_url'], '=' . $track ), 'sentiero con recensioni: stato con recensioni e indirizzo del form con il sentiero (' . wp_json_encode( $state['form_url'] ) . ')' );
$check( true === forestas_reviews_state( $detail_of( $empty ) )['show'], 'nessuna recensione e form disponibile: si vede' );
$state = forestas_reviews_state( $detail_of( $down ) );
$check( true === $state['show'] && null === $state['reviews'], 'shard che non risponde e form disponibile: si vede, senza recensioni' );
foreach ( [ 'route-type-itinerary', 'route-type-walk' ] as $route_type ) {
	$state = forestas_reviews_state( $detail_of( $track, $route_type ) );
	$check( [ 'show' => false, 'reviews' => null, 'form_url' => '' ] === $state && '' === forestas_reviews_hero_html( $state ) && '' === forestas_reviews_section_html( $state ), $route_type . ': niente' );
}
$check( false === forestas_reviews_state( [ 'type' => 'poi', 'id' => $track, 'feature' => [ 'properties' => [] ] ] )['show'], 'punto di interesse: niente' );
$old = fn() => false;
add_filter( 'forestas_form_plugin_ready', $old );
$check( false === forestas_reviews_state( $detail_of( $track ) )['show'], 'wp-package senza le recensioni: niente, nessun errore' );
remove_filter( 'forestas_form_plugin_ready', $old );
$use_form( false );
$check( false === forestas_reviews_state( $detail_of( $empty ) )['show'] && false === forestas_reviews_state( $detail_of( $down ) )['show'], 'senza form e senza recensioni: niente' );
$state = forestas_reviews_state( $detail_of( $track ) );
$check( true === $state['show'] && '' === $state['form_url'], 'senza form ma con recensioni: si vedono, senza «Scrivi una recensione»' );
$check( '' === forestas_reviews_hero_html( [ 'show' => false, 'reviews' => null, 'form_url' => '' ] ) && '' === forestas_reviews_section_html( [ 'show' => false, 'reviews' => null, 'form_url' => '' ] ), 'stato spento: niente markup' );

// 2. Voto scritto e stelle
$check( '4,2 su 5' === forestas_rating_text( 4.23, 5 ) && '4 su 5' === forestas_rating_text( 4.0, 5 ) && '2,7 su 3' === forestas_rating_text( 2.66, 3 ), 'voto scritto in italiano' );
$stars = forestas_stars_html( 4.23, 5 );
$check( 4 === substr_count( $stars, 'wm-star is-on' ) && 5 === substr_count( $stars, 'wm-star' ) - substr_count( $stars, 'wm-stars' ) && false !== strpos( $stars, 'aria-hidden="true"' ), 'stelle: quattro piene su cinque, nascoste allo screen reader' );
$check( 5 === substr_count( forestas_stars_html( 4.96, 5 ), 'is-on' ) && '5 su 5' === forestas_rating_text( 4.96, 5 ), 'stelle e testo dallo stesso valore arrotondato' );

// 3. Testata
$hero = $hero_of( $data( 38, $ratings( 4.23, 30 ), [ $review() ] ) );
$check( false !== strpos( $hero, 'href="#opinioni"' ) && false !== strpos( $text_of( $hero ), '4,2 su 5' ) && false !== strpos( $text_of( $hero ), '38 recensioni' ) && 4 === substr_count( $hero, 'is-on' ), 'testata: stelle, media e numero, con link alla sezione (' . $text_of( $hero ) . ')' );
$check( 1 === preg_match( '/\b1 recensione\b/u', $text_of( $hero_of( $data( 1, $ratings( 5.0, 1 ), [ $review() ] ) ) ) ), 'testata: «1 recensione»' );
$hero = $hero_of( $data( 2, $ratings( null, 0 ), [ $review() ] ) );
$check( '2 recensioni' === $text_of( $hero ) && false === strpos( $hero, 'wm-star' ), 'testata: nessuna valutazione generale, solo il numero' );
$hero = $hero_of( $data( 0, $ratings( null, 0 ), [] ) );
$check( 'Ancora nessuna recensione per questo sentiero' === $text_of( $hero ) && false === strpos( $hero, 'wm-star' ), 'testata: nessuna recensione' );
$check( '' === $hero_of( null ), 'testata: shard che non risponde, niente' );

// 4. Sezione
$url     = 'https://example.test/valuta/?f=1&g=2';
$section = fn( ?array $reviews, string $form_url = 'https://example.test/valuta/?f=1&g=2' ): string => forestas_reviews_section_html( [ 'show' => true, 'reviews' => $reviews, 'form_url' => $form_url ] );
$html    = $section( $data( 12, $ratings( 4.23, 9 ), array_fill( 0, 12, $review() ) ) );
$text    = $text_of( $html );
$check( 1 === preg_match( '#<section class="wm-sec[^"]*" id="opinioni" aria-labelledby="wm-opinioni">\s*<h2 class="wm-sec__h" id="wm-opinioni">Opinioni e recensioni</h2>#', $html ), 'sezione #opinioni con il titolo' );
$check( false !== strpos( $text, 'Valutazione generale' ) && false !== strpos( $text, '4,2 su 5' ) && false !== strpos( $text, 'Basato su 9 opinioni' ), 'valutazione generale: media e quante opinioni la danno, non quante recensioni' );
$check( false !== strpos( $text, 'Dettagli della valutazione' ) && 1 === preg_match( '/Facile da seguire 3,5 su 5/u', $text ) && 1 === preg_match( '/Pericoli da considerare Ancora nessuna valutazione/u', $text ), 'dettagli: etichette dello schema, voto senza risposte detto a parole (' . $text . ')' );
$check( false !== strpos( $text, 'Sei già stato qui?' ) && 1 === preg_match( '#<a class="forestas-pulsante" href="https://example\.test/valuta/\?f=1&\#038;g=2" rel="nofollow">Scrivi una recensione</a>#', $html ), '«Scrivi una recensione» con rel="nofollow"' );
$check( false !== strpos( $html, 'data-wm-limite="5"' ) && false !== strpos( $html, 'Mostra tutte (12)' ) && 12 === substr_count( $html, 'class="wm-review__h" tabindex="-1"' ), '12 recensioni: cinque visibili, «Mostra tutte (12)», titoli che prendono il focus' );
$html = $section( $data( 73, $ratings( 4.0, 60 ), array_fill( 0, 50, $review() ) ) );
$check( false !== strpos( $html, 'Mostra tutte (50)' ) && false !== strpos( $text_of( $html ), 'Le 50 recensioni più recenti su 73' ), 'oltre 50: il pulsante dice quante ne apre e una riga dice quante sono in tutto' );
$html = $section( $data( 5, $ratings( 4.0, 5 ), array_fill( 0, 5, $review() ) ) );
$check( false === strpos( $html, 'Mostra tutte' ) && false === strpos( $html, 'più recenti' ), 'cinque recensioni: nessun pulsante' );
$html = $section( $data( 1, $ratings( 5.0, 1 ), [ $review() ] ) );
$check( false !== strpos( $text_of( $html ), 'Basato su 1 opinione' ) && false === strpos( $text_of( $html ), '1 opinioni' ), '«Basato su 1 opinione»' );
$html = $section( $data( 2, $ratings( null, 0 ), [ $review( [ 'ratings' => [] ] ) ] ) );
$check( 1 === preg_match( '/Valutazione generale Ancora nessuna valutazione/u', $text_of( $html ) ) && false === strpos( $html, 'Basato su' ), 'nessuna valutazione generale: detto a parole, non 0' );
$html = $section( $data( 12, $ratings( 4.0, 9 ), [ $review() ] ), '' );
$check( '' !== $html && false === strpos( $html, 'Sei già stato qui?' ) && false === strpos( $html, 'Scrivi una recensione' ), 'form non disponibile: senza il riquadro' );
$html = $section( $data( 0, $ratings( null, 0 ), [] ) );
$check( false !== strpos( $text_of( $html ), 'Non ci sono ancora recensioni per questo sentiero' ) && false !== strpos( $html, 'Scrivi una recensione' ) && false === strpos( $html, 'Dettagli della valutazione' ) && false === strpos( $html, '<ul' ) && strpos( $html, 'Non ci sono ancora' ) < strpos( $html, 'Sei già stato qui?' ), 'nessuna recensione: testo e poi riquadro' );
$html = $section( null );
$check( false !== strpos( $html, 'Scrivi una recensione' ) && false === strpos( $html, 'Non ci sono ancora' ) && false === strpos( $html, 'Valutazione generale' ), 'shard che non risponde: solo il riquadro' );
$check( '' === $section( null, '' ), 'shard che non risponde e senza form: niente' );
$html = $section( [ 'ratings' => [] ] + $data( 1, [], [ $review() ] ) );
$check( false !== strpos( $html, 'Bel sentiero' ) && false === strpos( $html, 'Dettagli della valutazione' ), 'senza voti nello schema: resta l\'elenco' );

// 5. Una recensione
$item = forestas_review_item_html( $review( [ 'text' => "Prima riga\nSeconda riga" ] ), 'overall', 5 );
$check( 1 === preg_match( '#<time datetime="2026-12-10">10 dicembre 2026</time>#', $item ) && false !== strpos( $text_of( $item ), 'Nome di prova' ) && false !== strpos( $text_of( $item ), '5 su 5' ) && 5 === substr_count( $item, 'is-on' ) && 1 === preg_match( '#Prima riga<br />\s*Seconda riga#', $item ), 'nome, data, stelle leggibili e testo con gli a capo (' . $item . ')' );
$item = forestas_review_item_html( $review( [ 'text' => '<script>alert(1)</script> & co', 'author' => '<b>x</b>"' ] ), 'overall', 5 );
$check( false === strpos( $item, '<script' ) && false === strpos( $item, '<b>' ) && false !== strpos( $item, '&lt;script&gt;alert(1)&lt;/script&gt; &amp; co' ), 'HTML scritto in una recensione: testo' );
$item = forestas_review_item_html( $review( [ 'author' => '' ] ), 'overall', 5 );
$check( 1 === preg_match( '#<p class="wm-review__h" tabindex="-1"><time#', $item ), 'senza nome: la data' );
$item = forestas_review_item_html( $review( [ 'author' => '', 'date' => '', 'ratings' => [], 'text' => 'Solo testo' ] ), 'overall', 5 );
$check( '' !== $text_of( (string) preg_replace( '#^.*?(<p class="wm-review__h".*?</p>).*$#s', '$1', $item ) ) && false === strpos( $item, '<time' ) && false === strpos( $item, 'wm-star' ) && false === strpos( $item, '1970' ), 'senza nome, data e voto: la voce resta corretta, senza 1970' );
$check( false === strpos( forestas_review_item_html( $review( [ 'text' => '' ] ), 'overall', 5 ), 'wm-review__text' ), 'senza testo: nessun paragrafo vuoto' );
$check( false === strpos( forestas_review_item_html( $review(), 'overall', 5 ), ' lang=' ), 'stessa lingua della pagina: nessun lang' );
// Scala del voto dallo schema, come in testata e nel riepilogo
$ten  = [ 'overall' => [ 'label' => $label( 'Valutazione generale', 'General rating' ), 'max' => 10, 'average' => 8.0, 'count' => 1 ] ];
$html = $section( $data( 1, $ten, [ $review( [ 'ratings' => [ 'overall' => 8 ] ] ) ] ) );
$item = (string) strstr( $html, '<article' );
$check( false !== strpos( $text_of( $item ), '8 su 10' ) && 8 === substr_count( $item, 'is-on' ) && 10 === preg_match_all( '/class="wm-star[ "]/', $item ), 'voto di una recensione con la scala dello schema (' . $text_of( $item ) . ')' );

// 6. In inglese
do_action( 'wpml_switch_language', 'en-us' );
$en_data = $data( 38, $ratings( 4.23, 9 ), [ $review() ] );
$check( false !== strpos( $text_of( $hero_of( $en_data ) ), '4.2 out of 5' ) && false !== strpos( $text_of( $hero_of( $en_data ) ), '38 reviews' ) && false !== strpos( $text_of( $hero_of( $data( 1, $ratings( 5.0, 1 ), [ $review() ] ) ) ), '1 review' ), 'testata in inglese' );
$en = $text_of( $section( $en_data ) );
foreach ( [ 'Opinions and reviews', 'General rating', 'Based on 9 opinions', 'Rating details', 'Easy to follow', 'No ratings yet', 'Have you been here before?', 'Write a review' ] as $expected ) {
	$check( false !== strpos( $en, $expected ), 'sezione in inglese: ' . $expected );
}
$only_it = $section( $data( 2, [
	'overall' => [ 'label' => [ 'it' => 'Valutazione generale' ], 'max' => 5, 'average' => 4.0, 'count' => 2 ],
	'dangers' => [ 'label' => [ 'it' => 'Pericoli & ostacoli' ], 'max' => 5, 'average' => 3.0, 'count' => 1 ],
], [ $review() ] ) );
$check( false !== strpos( $only_it, '<h3><span lang="it">Valutazione generale</span></h3>' ) && false !== strpos( $only_it, '<span lang="it">Pericoli &amp; ostacoli</span>' ), 'etichetta di un voto solo italiana nella pagina inglese: lang="it"' );
$check( 2 === substr_count( $section( $en_data ), ' role="list"' ), 'dettagli e recensioni annunciati come elenchi anche da Safari, che senza list-style toglie il ruolo (1.3.1)' );
$check( false !== strpos( $section( $en_data ), '<div class="wm-review__text" lang="it">' ), 'testo italiano nella pagina inglese: lang="it"' );
$check( false === strpos( forestas_review_item_html( $review( [ 'lang' => null ] ), 'overall', 5 ), ' lang=' ), 'lingua non mandata: nessun lang inventato' );
$check( 'No reviews for this path yet' === $text_of( $hero_of( $data( 0, $ratings( null, 0 ), [] ) ) ) && false !== strpos( $section( $data( 0, $ratings( null, 0 ), [] ) ), 'No reviews yet for this path' ), 'nessuna recensione in inglese' );
do_action( 'wpml_switch_language', 'it' );

// 7. Nel template della scheda: testata e sezione, e niente negli altri tipi
$page = function ( int $id, string $route_type ) use ( $detail_of ): string {
	$GLOBALS['wmwp_detail'] = array_merge( $detail_of( $id, $route_type ), [ 'name' => 'Prova', 'lang' => 'it' ] );
	$blocked                = fn() => new WP_Error( 'test', 'shard bloccato nel test' );
	add_filter( 'pre_http_request', $blocked, 1 );
	ob_start();
	try {
		include get_stylesheet_directory() . '/wp-package/track.php';
	} finally {
		$html = (string) ob_get_clean();
		remove_filter( 'pre_http_request', $blocked, 1 );
		unset( $GLOBALS['wmwp_detail'] );
	}
	return $html;
};
$use_form( true );
$html   = $page( $track, 'route-type-trail' );
$header = (string) preg_replace( '#^.*?(<header class="wm-hero.*?</header>).*$#s', '$1', $html );
$check( false !== strpos( $header, 'href="#opinioni"' ) && false !== strpos( $header, '1 recensione' ), 'scheda: riepilogo nella testata' );
$check( 1 === substr_count( $html, 'id="opinioni"' ) && strpos( $html, 'id="opinioni"' ) > strpos( $html, 'id="wm-dati"' ) && strpos( $html, 'id="opinioni"' ) < strpos( $html, '<aside class="wm-aside">' ), 'scheda: sezione in fondo alla colonna, prima della mappa' );
$check( false === strpos( $page( $track, 'route-type-itinerary' ), 'opinioni' ), 'itinerario: né riepilogo né sezione' );
$check( 1 === preg_match( '#>Mostra tutti \(9\)<#', forestas_dettaglio_mostra_tutti( 'x', 9 ) ), '«Mostra tutti» degli altri elenchi com\'era' );

$restore();

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

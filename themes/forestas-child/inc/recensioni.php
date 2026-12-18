<?php
/**
 * Recensioni nella scheda del sentiero (oc:9179): stelle, media e numero nella testata, e in fondo la sezione «Opinioni e
 * recensioni» con la valutazione generale, i dettagli, «Scrivi una recensione» e l'elenco, come sul vecchio sito Drupal.
 *
 * I dati vengono dallo shard con wmwp_reviews() del plugin `wp-package`; si scrivono dalla pagina «Valuta la tua
 * esperienza» (form-pages.php) e si vedono dopo l'approvazione sullo shard. Ogni testo di una recensione è testo semplice
 * scritto da chiunque: si stampa sempre con l'escape.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Id del form delle recensioni nello schema dello shard. */
const FORESTAS_REVIEW_FORM_ID = 'recensione';
/** Recensioni visibili prima di «Mostra tutte (N)», come la prima pagina dell'elenco di Drupal. */
const FORESTAS_REVIEWS_VISIBLE = 5;

/**
 * Cosa mostrare delle recensioni per un percorso, una volta sola per la testata e per la sezione.
 *
 * - `show` falso: la scheda resta com'è senza questa funzione. Succede fuori dai sentieri, con un `wp-package` che non ha
 *   ancora le recensioni, e senza il form quando il sentiero non ne ha.
 * - `reviews` null: non disponibili, lo shard non risponde e non c'è una copia; con `count` 0 non ce n'è nessuna.
 * - `form_url` '': non si può scrivere una recensione (form non disponibile, o pagina che manca).
 *
 * @param array<string, mixed> $detail Dettaglio del percorso (`$GLOBALS['wmwp_detail']`).
 * @return array{show:bool, reviews:array<string, mixed>|null, form_url:string}
 */
function forestas_reviews_state( array $detail ): array {
	$id = (int) ( $detail['id'] ?? 0 );
	if ( $id <= 0 || ! function_exists( 'wmwp_reviews' ) || ! apply_filters( 'forestas_form_plugin_ready', true ) || 'sentiero' !== forestas_dettaglio_tipo( $detail ) ) {
		return [ 'show' => false, 'reviews' => null, 'form_url' => '' ];
	}
	$form_url = forestas_form_track_url( FORESTAS_REVIEW_FORM_ID, $detail );
	$reviews  = wmwp_reviews( $id, FORESTAS_REVIEW_FORM_ID );
	return [
		'show'     => '' !== $form_url || ( $reviews['count'] ?? 0 ) > 0,
		'reviews'  => $reviews,
		'form_url' => $form_url,
	];
}

/** Voto scritto, con al più un decimale e il separatore della lingua: «4,2 su 5», «4 su 5», «4.2 out of 5». */
function forestas_rating_text( float $value, int $max ): string {
	$number = (string) round( $value, 1 );
	if ( 'it' === forestas_dettaglio_lingua() ) {
		$number = str_replace( '.', ',', $number );
	}
	return $number . ' ' . forestas_testo( 'su', 'out of' ) . ' ' . $max;
}

/**
 * Stelle di un voto, piene per la parte intera come su Drupal. Sono decorative: il voto si legge nel testo accanto, che
 * viene dallo stesso valore arrotondato (con 4,96 il testo dice 5, e le stelle piene sono cinque).
 */
function forestas_stars_html( float $value, int $max ): string {
	$full = (int) floor( round( $value, 1 ) );
	$html = '';
	for ( $i = 1; $i <= $max; $i++ ) {
		$html .= '<i class="wm-star' . ( $i <= $full ? ' is-on' : '' ) . '"></i>';
	}
	return '<span class="wm-stars" aria-hidden="true">' . $html . '</span>';
}

/**
 * Riepilogo nella testata: stelle, media della valutazione generale e numero di recensioni, con il link alla sezione.
 * Il numero conta tutte le recensioni, anche quelle senza valutazione generale.
 *
 * @param array{show:bool, reviews:array<string, mixed>|null, form_url:string} $state Da forestas_reviews_state().
 */
function forestas_reviews_hero_html( array $state ): string {
	$reviews = $state['reviews'];
	if ( ! $state['show'] || null === $reviews ) {
		return '';
	}
	if ( $reviews['count'] < 1 ) {
		return '<p class="wm-hero__rev">' . esc_html( forestas_testo( 'Ancora nessuna recensione per questo sentiero', 'No reviews for this path yet' ) ) . '</p>';
	}
	$main  = $reviews['ratings'][ $reviews['main'] ] ?? null;
	$html  = isset( $main['average'] ) ? forestas_stars_html( $main['average'], $main['max'] ) . ' <span class="wm-hero__voto">' . esc_html( forestas_rating_text( $main['average'], $main['max'] ) ) . '</span>' . forestas_separatore_html() : '';
	$html .= '<span class="wm-hero__num">' . esc_html( number_format_i18n( $reviews['count'] ) . ' ' . ( 1 === $reviews['count'] ? forestas_testo( 'recensione', 'review' ) : forestas_testo( 'recensioni', 'reviews' ) ) ) . '</span>';
	return '<p class="wm-hero__rev"><a href="#reviews">' . $html . '</a></p>';
}

/**
 * Sezione «Opinioni e recensioni», ultima della colonna, all'ancora `#reviews`: in inglese come gli indirizzi della
 * ricerca. A sinistra valutazione generale, dettagli e «Scrivi una recensione», a destra l'elenco, come su Drupal.
 *
 * @param array{show:bool, reviews:array<string, mixed>|null, form_url:string} $state Da forestas_reviews_state().
 */
function forestas_reviews_section_html( array $state ): string {
	$reviews = $state['reviews'];
	if ( ! $state['show'] || ( null === $reviews && '' === $state['form_url'] ) ) {
		return '';
	}
	$count   = (int) ( $reviews['count'] ?? 0 );
	$summary = '';
	if ( $count > 0 ) {
		$ratings = $reviews['ratings'];
		$main    = $ratings[ $reviews['main'] ] ?? null;
		unset( $ratings[ $reviews['main'] ] );
		$summary = forestas_reviews_main_html( $main ) . forestas_reviews_details_html( $ratings );
	}
	// Nessuna recensione: prima il testo che lo dice e poi l'invito, anche sul telefono
	if ( null !== $reviews && 0 === $count ) {
		$summary = '<p class="wm-reviews__empty">' . esc_html( forestas_testo( 'Non ci sono ancora recensioni per questo sentiero', 'No reviews yet for this path' ) ) . '</p>';
	}
	if ( '' !== $state['form_url'] ) {
		$summary .= sprintf(
			'<div class="wm-reviews__cta"><h3>%1$s</h3><p><a class="forestas-pulsante" href="%2$s" rel="nofollow">%3$s</a></p></div>',
			esc_html( forestas_testo( 'Sei già stato qui?', 'Have you been here before?' ) ),
			esc_url( $state['form_url'] ),
			esc_html( forestas_testo( 'Scrivi una recensione', 'Write a review' ) )
		);
	}
	$list = $count > 0 ? forestas_reviews_list_html( $reviews ) : '';
	return '<section class="wm-sec wm-reviews" id="reviews" aria-labelledby="wm-opinioni"><h2 class="wm-sec__h" id="wm-opinioni">' . esc_html( forestas_testo( 'Opinioni e recensioni', 'Opinions and reviews' ) ) . '</h2>'
		. '<div class="wm-reviews__grid">'
		. ( '' !== $summary ? '<div class="wm-reviews__sum">' . $summary . '</div>' : '' )
		. ( '' !== $list ? '<div class="wm-reviews__list">' . $list . '</div>' : '' )
		. '</div></section>';
}

/** Un voto che nessuno ha ancora dato, detto a parole invece che con uno zero. */
function forestas_reviews_no_rating_html(): string {
	return '<span class="wm-reviews__none">' . esc_html( forestas_testo( 'Ancora nessuna valutazione', 'No ratings yet' ) ) . '</span>';
}

/**
 * Valutazione generale: media grande, stelle e quante recensioni la danno.
 *
 * @param array{label:mixed, max:int, average:float|null, count:int}|null $rating Voto principale di wmwp_reviews().
 */
function forestas_reviews_main_html( ?array $rating ): string {
	if ( null === $rating ) {
		return '';
	}
	$html = '<div class="wm-reviews__main"><h3>' . wmwp_form_label_html( $rating['label'], forestas_dettaglio_lingua() ) . '</h3>';
	if ( null === $rating['average'] ) {
		return $html . '<p>' . forestas_reviews_no_rating_html() . '</p></div>';
	}
	$based = 1 === $rating['count'] ? forestas_testo( 'Basato su %s opinione', 'Based on %s opinion' ) : forestas_testo( 'Basato su %s opinioni', 'Based on %s opinions' );
	return $html
		. '<p class="wm-reviews__avg">' . preg_replace( '/^\\S+/', '<b>$0</b>', esc_html( forestas_rating_text( $rating['average'], $rating['max'] ) ) ) . '</p>'
		. forestas_stars_html( $rating['average'], $rating['max'] )
		. '<p class="wm-reviews__based">' . esc_html( sprintf( $based, number_format_i18n( $rating['count'] ) ) ) . '</p></div>';
}

/**
 * Dettagli della valutazione: la media di ogni altro voto, con una barra decorativa come su Drupal.
 *
 * @param array<string, array{label:mixed, max:int, average:float|null, count:int}> $ratings Voti senza quello principale.
 */
function forestas_reviews_details_html( array $ratings ): string {
	$rows = '';
	foreach ( $ratings as $rating ) {
		$value = null === $rating['average']
			? forestas_reviews_no_rating_html()
			: '<span class="wm-reviews__bar" style="--wm-bar:' . esc_attr( (string) round( 100 * $rating['average'] / $rating['max'] ) ) . '%" aria-hidden="true"></span><span class="wm-reviews__val">' . esc_html( forestas_rating_text( $rating['average'], $rating['max'] ) ) . '</span>';
		$rows .= '<li><span class="wm-reviews__lab">' . wmwp_form_label_html( $rating['label'], forestas_dettaglio_lingua() ) . '</span> ' . $value . '</li>';
	}
	return '' === $rows ? '' : '<div class="wm-reviews__det"><h3>' . esc_html( forestas_testo( 'Dettagli della valutazione', 'Rating details' ) ) . '</h3><ul role="list">' . $rows . '</ul></div>';
}

/**
 * Elenco delle recensioni, dalla più recente: le prime 5 e «Mostra tutte (N)». Il plugin ne dà al massimo 50: quando sono
 * di più lo dice una riga, e il pulsante dice quante ne apre davvero.
 *
 * @param array<string, mixed> $reviews Da wmwp_reviews().
 */
function forestas_reviews_list_html( array $reviews ): string {
	$items = $reviews['items'];
	$shown = count( $items );
	if ( 0 === $shown ) {
		return '';
	}
	$html = '<h3 class="screen-reader-text">' . esc_html( forestas_testo( 'Recensioni', 'Reviews' ) ) . '</h3>';
	if ( $reviews['count'] > $shown ) {
		$html .= '<p class="wm-reviews__more">' . esc_html( sprintf( forestas_testo( 'Le %1$s recensioni più recenti su %2$s', 'The %1$s most recent reviews out of %2$s' ), number_format_i18n( $shown ), number_format_i18n( $reviews['count'] ) ) ) . '</p>';
	}
	$html .= '<ul class="wm-reviews__items" role="list" id="wm-recensioni" data-wm-limite="' . FORESTAS_REVIEWS_VISIBLE . '">';
	foreach ( $items as $review ) {
		$html .= '<li>' . forestas_review_item_html( $review, $reviews['main'], $reviews['ratings'][ $reviews['main'] ]['max'] ?? 5 ) . '</li>';
	}
	return $html . '</ul>' . forestas_dettaglio_mostra_tutti( 'wm-recensioni', $shown, FORESTAS_REVIEWS_VISIBLE, forestas_testo( 'Mostra tutte (%d)', 'Show all (%d)' ) );
}

/**
 * Una recensione: nome e data, stelle della valutazione generale, testo; ogni parte c'è solo se il dato c'è. La riga del
 * nome prende il focus da script (`tabindex="-1"`): ce lo porta «Mostra tutte» sulla prima recensione nuova.
 *
 * @param array{date:string, author:string, ratings:array<string, int>, text:string, lang:string|null} $review
 * @param string $main Nome del voto principale.
 * @param int    $max  Voto massimo, dallo schema.
 */
function forestas_review_item_html( array $review, string $main, int $max ): string {
	$date  = '' !== $review['date'] ? forestas_detail_time_html( $review['date'] ) : '';
	$title = ( '' !== $review['author'] ? '<strong>' . esc_html( $review['author'] ) . '</strong> ' : '' ) . $date;
	$html  = '<p class="wm-review__h" tabindex="-1">' . ( '' !== $title ? $title : esc_html( forestas_testo( 'Recensione', 'Review' ) ) ) . '</p>';
	if ( isset( $review['ratings'][ $main ] ) ) {
		$stars = $review['ratings'][ $main ];
		$html .= '<p class="wm-review__voto">' . forestas_stars_html( $stars, $max ) . '<span class="screen-reader-text">' . esc_html( forestas_rating_text( $stars, $max ) ) . '</span></p>';
	}
	if ( '' !== $review['text'] ) {
		$html .= '<div class="wm-review__text"' . forestas_dettaglio_lang( $review['lang'] ) . '><p>' . nl2br( esc_html( $review['text'] ) ) . '</p></div>';
	}
	return '<article class="wm-review">' . $html . '</article>';
}

<?php
/**
 * Pagine con un form dello shard: Segnalazioni (oc:9135) e «Valuta la tua esperienza» (oc:9179).
 *
 * Il form lo disegna e lo invia il plugin `wp-package` (shortcode `[wmwp_form id="…"]`, dallo schema nel `config.json`
 * dello shard). Qui c'è ciò che le due pagine hanno in comune e che è di Sardegna Sentieri: il vecchio indirizzo del form
 * di Drupal che porta alla pagina, l'indirizzo del form con il sentiero già scelto per i link del dettaglio, la riga «*
 * campo obbligatorio» e lo stile. Le pagine si creano a mano (docs/howto/pagina-segnalazioni.md e pagina-recensioni.md),
 * con la loro chiave `_wpf_pagina` in italiano e in inglese.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Form con una pagina: per id del form nello schema dello shard, la chiave `_wpf_pagina` della pagina e l'indirizzo del
 * vecchio form di Drupal, senza il prefisso della lingua.
 */
const FORESTAS_FORM_PAGES = [
	'segnalazione' => [
		'page'     => 'segnalazioni',
		'old_path' => 'form/segnalazione',
	],
	'recensione'   => [
		'page'     => 'recensioni',
		'old_path' => 'form/valutazione-sentiero',
	],
];

/**
 * Indirizzo della pagina di un form per un vecchio indirizzo di Drupal, nella lingua di quell'indirizzo; null per ogni
 * altro percorso o se la pagina non c'è (il 404 resta). Solo il percorso: il parametro `nome_del_sentiero` di Drupal
 * porta un nid, che non è l'id dello shard e sceglierebbe un altro sentiero.
 *
 * @param string $request Percorso della richiesta. Con WPML `$wp->request` arriva senza prefisso e con la lingua già
 *                        attiva; con il prefisso `en/` vale l'inglese (codice di WPML `en-us`, forestas_entes_wpml_code()).
 */
function forestas_form_old_path_target( string $request ): ?string {
	$path    = trim( strtolower( rawurldecode( $request ) ), '/' );
	$current = (string) apply_filters( 'wpml_current_language', '' );
	$lang    = $current;
	if ( 0 === strpos( $path, 'en/' ) ) {
		$path = substr( $path, 3 );
		$lang = forestas_entes_wpml_code( 'en' );
	}
	$page = array_column( FORESTAS_FORM_PAGES, 'page', 'old_path' )[ $path ] ?? null;
	if ( null === $page ) {
		return null;
	}
	if ( $lang !== $current ) {
		do_action( 'wpml_switch_language', $lang );
	}
	$url = forestas_page_url( $page );
	if ( $lang !== $current ) {
		do_action( 'wpml_switch_language', $current );
	}
	return '' !== $url ? $url : null;
}

/**
 * Vecchio form di Drupal → pagina del form (301). Prima del redirect delle pagine (inc/pagine-statiche.php, priorità 9),
 * come quello della ricerca (inc/search.php).
 */
function forestas_form_old_path_redirect(): void {
	global $wp;
	if ( ! is_404() ) {
		return;
	}
	$target = forestas_form_old_path_target( (string) $wp->request );
	if ( null !== $target ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'forestas_form_old_path_redirect', 8 );

/**
 * Indirizzo della pagina di un form, nella lingua corrente, con il sentiero del dettaglio già scelto: nel form si vede
 * come testo e non si cambia.
 *
 * '' per itinerari, cammini e punti di interesse, senza la pagina, con il form non disponibile e con un `wp-package`
 * che non ha ancora il form: fra il `git pull` del child e il riavvio del container con il plugin nuovo il dettaglio
 * resta com'era. Il filtro `forestas_form_plugin_ready` può solo spegnere i link (lo usa il test per quel caso).
 *
 * @param array<string, mixed> $detail Dettaglio del percorso (`$GLOBALS['wmwp_detail']`).
 */
function forestas_form_track_url( string $form_id, array $detail ): string {
	$ready = function_exists( 'wmwp_form_available' ) && function_exists( 'wmwp_form_prefill_url' );
	if ( ! $ready || ! apply_filters( 'forestas_form_plugin_ready', true ) || ! isset( FORESTAS_FORM_PAGES[ $form_id ] ) ) {
		return '';
	}
	$id = (int) ( $detail['id'] ?? 0 );
	if ( $id <= 0 || 'sentiero' !== forestas_dettaglio_tipo( $detail ) || ! wmwp_form_available( $form_id ) ) {
		return '';
	}
	$page = forestas_page_url( FORESTAS_FORM_PAGES[ $form_id ]['page'] );
	return '' !== $page ? wmwp_form_prefill_url( $page, $form_id, $id ) : '';
}

/**
 * Riga «* campo obbligatorio» prima del pulsante (specifica dei moduli del wireframe, oc:8783). L'asterisco sulle
 * etichette lo mette il CSS nel segno che il plugin lascia vuoto (`.wmwp-form-required`). La riga è tutta nascosta allo
 * screen reader: spiega solo l'asterisco, che non sente; «obbligatorio» lo sente su ogni campo (`aria-required`).
 */
function forestas_form_required_note( string $html, string $form_id ): string {
	if ( ! isset( FORESTAS_FORM_PAGES[ $form_id ] ) ) {
		return $html;
	}
	return $html . '<p class="forestas-form-legend" aria-hidden="true"><span>*</span> ' . esc_html( forestas_testo( 'campo obbligatorio', 'required field' ) ) . '</p>';
}
add_filter( 'wmwp_form_before_submit', 'forestas_form_required_note', 10, 2 );

/** La pagina mostrata ora è quella di uno dei form, in una delle due lingue. */
function forestas_form_is_page(): bool {
	if ( ! is_page() ) {
		return false;
	}
	foreach ( FORESTAS_FORM_PAGES as $form ) {
		$page = forestas_pagina_per_chiave( $form['page'] );
		if ( $page > 0 && get_queried_object_id() === $page ) {
			return true;
		}
	}
	return false;
}

/** Stile dei form sulle sole pagine che ne hanno uno, dopo quello del plugin (`wmwp-forms`). */
function forestas_form_enqueue(): void {
	if ( forestas_form_is_page() ) {
		wp_enqueue_style( 'forestas-form-pages', get_stylesheet_directory_uri() . '/assets/css/form-pages.css', [ 'wmwp-forms' ], forestas_versione() );
	}
}
add_action( 'wp_enqueue_scripts', 'forestas_form_enqueue', 20 );

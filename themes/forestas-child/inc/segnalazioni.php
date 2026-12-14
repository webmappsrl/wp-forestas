<?php
/**
 * Pagina Segnalazioni (oc:9135).
 *
 * Il form lo disegna e lo invia il plugin `wp-package` (shortcode `[wmwp_report_form id="segnalazione"]`, dallo schema
 * `APP.report_form` del `config.json` dello shard); il child aggiunge solo ciò che è di Sardegna Sentieri: il vecchio
 * indirizzo del form di Drupal che porta alla pagina, il link «Segnala» nel dettaglio dei sentieri e lo stile della
 * pagina. La pagina si crea a mano (docs/howto/pagina-segnalazioni.md), con `_wpf_pagina = segnalazioni` in italiano e
 * in inglese.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_REPORT_FORM_ID  = 'segnalazione';      // id del form nello schema APP.report_form dello shard
const FORESTAS_REPORT_PAGE_KEY = 'segnalazioni';      // chiave `_wpf_pagina` della pagina, nelle due lingue
const FORESTAS_REPORT_OLD_PATH = 'form/segnalazione'; // indirizzo del form di Drupal, senza prefisso della lingua

/**
 * Indirizzo della pagina Segnalazioni per un vecchio indirizzo del form di Drupal, nella lingua di quell'indirizzo;
 * null per ogni altro percorso o se la pagina non c'è (il 404 resta). Solo il percorso: il parametro
 * `nome_del_sentiero` di Drupal porta un nid, che non è l'id dello shard e sceglierebbe un altro sentiero.
 *
 * @param string $request Percorso della richiesta. Con WPML `$wp->request` arriva senza prefisso e con la lingua già
 *                        attiva; con il prefisso `en/` vale l'inglese (codice di WPML `en-us`, forestas_entes_wpml_code()).
 */
function forestas_report_old_path_target( string $request ): ?string {
	$path    = trim( strtolower( rawurldecode( $request ) ), '/' );
	$current = (string) apply_filters( 'wpml_current_language', '' );
	$lang    = $current;
	if ( 0 === strpos( $path, 'en/' ) ) {
		$path = substr( $path, 3 );
		$lang = forestas_entes_wpml_code( 'en' );
	}
	if ( FORESTAS_REPORT_OLD_PATH !== $path ) {
		return null;
	}
	if ( $lang !== $current ) {
		do_action( 'wpml_switch_language', $lang );
	}
	$url = forestas_page_url( FORESTAS_REPORT_PAGE_KEY );
	if ( $lang !== $current ) {
		do_action( 'wpml_switch_language', $current );
	}
	return '' !== $url ? $url : null;
}

/**
 * Vecchio form di Drupal → pagina Segnalazioni (301). Prima del redirect delle pagine (inc/pagine-statiche.php,
 * priorità 9), come quello della ricerca (inc/search.php).
 */
function forestas_report_old_path_redirect(): void {
	global $wp;
	if ( ! is_404() ) {
		return;
	}
	$target = forestas_report_old_path_target( (string) $wp->request );
	if ( null !== $target ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'forestas_report_old_path_redirect', 8 );

/**
 * «Segnala» nella riga di azioni del dettaglio di un sentiero: porta alla pagina Segnalazioni della lingua con il
 * sentiero già scelto nel form. `rel="nofollow"`, perché i motori di ricerca non seguano un indirizzo del form per ogni
 * sentiero; il nome accessibile «Segnala un problema» contiene il testo visibile (2.4.4, 2.5.3).
 *
 * '' per itinerari, cammini e punti di interesse, senza la pagina, con il form non disponibile e con un `wp-package`
 * che non ha ancora il form: fra il `git pull` del child e il riavvio del container con il plugin nuovo il dettaglio
 * resta com'era. Il filtro `forestas_report_plugin_ready` può solo spegnere il link (lo usa il test per quel caso).
 *
 * @param array<string, mixed> $detail Dettaglio del percorso (`$GLOBALS['wmwp_detail']`).
 */
function forestas_report_link_html( array $detail ): string {
	$ready = function_exists( 'wmwp_reports_available' ) && function_exists( 'wmwp_report_prefill_url' );
	if ( ! $ready || ! apply_filters( 'forestas_report_plugin_ready', true ) ) {
		return '';
	}
	$id = (int) ( $detail['id'] ?? 0 );
	if ( $id <= 0 || 'sentiero' !== forestas_dettaglio_tipo( $detail ) || ! wmwp_reports_available( FORESTAS_REPORT_FORM_ID ) ) {
		return '';
	}
	$page = forestas_page_url( FORESTAS_REPORT_PAGE_KEY );
	if ( '' === $page ) {
		return '';
	}
	return sprintf(
		'<a class="forestas-pulsante" href="%1$s" rel="nofollow" aria-label="%2$s">%3$s</a>',
		esc_url( wmwp_report_prefill_url( $page, FORESTAS_REPORT_FORM_ID, $id ) ),
		esc_attr( forestas_testo( 'Segnala un problema', 'Report a problem' ) ),
		esc_html( forestas_testo( 'Segnala', 'Report' ) )
	);
}

/**
 * Form del plugin con la convenzione del wireframe (specifica dei moduli, oc:8783): asterisco sulle etichette dei campi
 * obbligatori, nascosto allo screen reader che sente già «obbligatorio» da `aria-required`, e riga «* campo
 * obbligatorio» prima del pulsante. Solo il form delle segnalazioni; il testo «non disponibili» resta com'è.
 */
function forestas_report_form_markup( string $html, string $form_id ): string {
	if ( FORESTAS_REPORT_FORM_ID !== $form_id || false === strpos( $html, '<p class="wmwp-report-actions">' ) ) {
		return $html;
	}
	$html = (string) preg_replace_callback(
		'#<label for="(wmwp-report-[A-Za-z0-9_-]+)">(.*?)</label>#s',
		function ( array $m ) use ( $html ): string {
			$required = 1 === preg_match( '#<(?:input|select|textarea)\b[^>]*\bid="' . preg_quote( $m[1], '#' ) . '"[^>]*\srequired[\s>]#', $html );
			return $required ? '<label for="' . $m[1] . '">' . $m[2] . ' <span class="forestas-report-required" aria-hidden="true">*</span></label>' : $m[0];
		},
		$html
	);
	// Tutta nascosta allo screen reader: spiega solo l'asterisco, che non sente; «obbligatorio» lo sente su ogni campo
	$legend = '<p class="forestas-report-legend" aria-hidden="true"><span>*</span> ' . esc_html( forestas_testo( 'campo obbligatorio', 'required field' ) ) . '</p>';
	return str_replace( '<p class="wmwp-report-actions">', $legend . '<p class="wmwp-report-actions">', $html );
}
add_filter( 'wmwp_report_form_html', 'forestas_report_form_markup', 10, 2 );

/**
 * Finché la pagina Segnalazioni non c'è, la voce del menu di servizio (config/menu.json) è un link fisso a
 * `/segnalazioni/` o `/en/reports/` che darebbe un 404 in ogni pagina: si toglie. Serve perché il menu lo applica anche
 * il cron `allinea`, magari prima che la pagina sia creata (docs/howto/pagina-segnalazioni.md). Con la pagina il menu
 * resta com'è.
 *
 * @param array<int, object> $items Voci del menu (wp_nav_menu_objects).
 * @return array<int, object>
 */
function forestas_report_menu_items( array $items ): array {
	if ( '' !== forestas_page_url( FORESTAS_REPORT_PAGE_KEY ) ) {
		return $items;
	}
	return array_filter(
		$items,
		function ( $item ): bool {
			$path = trim( (string) wp_parse_url( (string) ( $item->url ?? '' ), PHP_URL_PATH ), '/' );
			return ! ( 'custom' === ( $item->type ?? '' ) && in_array( $path, [ 'segnalazioni', 'en/reports' ], true ) );
		}
	);
}
add_filter( 'wp_nav_menu_objects', 'forestas_report_menu_items' );

/** La pagina Segnalazioni (`_wpf_pagina = segnalazioni`) è quella mostrata ora, in una delle due lingue. */
function forestas_report_is_page(): bool {
	$page = forestas_pagina_per_chiave( FORESTAS_REPORT_PAGE_KEY );
	return $page > 0 && is_page() && get_queried_object_id() === $page;
}

/** Stile del form sulla sola pagina Segnalazioni, dopo quello del plugin (`wmwp-reports`). */
function forestas_report_enqueue(): void {
	if ( forestas_report_is_page() ) {
		wp_enqueue_style( 'forestas-segnalazioni', get_stylesheet_directory_uri() . '/assets/css/segnalazioni.css', [ 'wmwp-reports' ], forestas_versione() );
	}
}
add_action( 'wp_enqueue_scripts', 'forestas_report_enqueue', 20 );

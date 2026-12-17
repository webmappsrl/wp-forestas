<?php
/**
 * Segnalazioni (oc:9135): ciò che è solo di questo form. «Segnala» nel dettaglio dei sentieri e la voce del menu finché la
 * pagina non c'è. Il vecchio indirizzo di Drupal, lo stile e il resto sono uguali per tutti i form (inc/form-pages.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_REPORT_FORM_ID = 'segnalazione'; // id del form nello schema dello shard, una voce di FORESTAS_FORM_PAGES

/**
 * «Segnala» nella riga di azioni del dettaglio di un sentiero: porta alla pagina Segnalazioni della lingua con il
 * sentiero già scelto nel form. `rel="nofollow"`, perché i motori di ricerca non seguano un indirizzo del form per ogni
 * sentiero; il nome accessibile «Segnala un problema» contiene il testo visibile (2.4.4, 2.5.3). '' quando il form non è
 * raggiungibile (forestas_form_track_url()).
 *
 * @param array<string, mixed> $detail Dettaglio del percorso (`$GLOBALS['wmwp_detail']`).
 */
function forestas_report_link_html( array $detail ): string {
	$url = forestas_form_track_url( FORESTAS_REPORT_FORM_ID, $detail );
	if ( '' === $url ) {
		return '';
	}
	return sprintf(
		'<a class="forestas-pulsante" href="%1$s" rel="nofollow" aria-label="%2$s">%3$s</a>',
		esc_url( $url ),
		esc_attr( forestas_testo( 'Segnala un problema', 'Report a problem' ) ),
		esc_html( forestas_testo( 'Segnala', 'Report' ) )
	);
}

/**
 * Senza la pagina Segnalazioni pubblicata la voce del menu di servizio (config/menu.json) darebbe un 404 in ogni pagina: si
 * toglie. La voce è un link fisso a `/segnalazioni/` o `/en/reports/` quando il menu è applicato, anche dal cron
 * `allinea`, prima di creare la pagina (docs/howto/pagina-segnalazioni.md); è un link alla pagina quando la pagina c'era ed
 * è tornata in bozza (docs/howto/pagina-recensioni.md, «Tornare indietro»). Con la pagina pubblicata il menu resta com'è.
 *
 * @param array<int, object> $items Voci del menu (wp_nav_menu_objects).
 * @return array<int, object>
 */
function forestas_report_menu_items( array $items ): array {
	$key = FORESTAS_FORM_PAGES[ FORESTAS_REPORT_FORM_ID ]['page'];
	if ( '' !== forestas_page_url( $key ) ) {
		return $items;
	}
	return array_filter(
		$items,
		function ( $item ) use ( $key ): bool {
			if ( 'post_type' === ( $item->type ?? '' ) ) {
				return $key !== get_post_meta( (int) ( $item->object_id ?? 0 ), FORESTAS_META_PAGINA, true );
			}
			$path = trim( (string) wp_parse_url( (string) ( $item->url ?? '' ), PHP_URL_PATH ), '/' );
			return ! ( 'custom' === ( $item->type ?? '' ) && in_array( $path, [ 'segnalazioni', 'en/reports' ], true ) );
		}
	);
}
add_filter( 'wp_nav_menu_objects', 'forestas_report_menu_items' );

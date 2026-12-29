<?php
/**
 * Pagine delle carte (oc:9120). La pagina «Carte» (`_wpf_pagina = carte`, config/pagine.json) è la pagina base delle
 * aree dell'overlay della mappa della home: il tema impone al plugin la riga «pagina ↔ overlay» (filter
 * `wmwp_area_page_rows`), così ogni area ha l'indirizzo `/carte/<nome dell'area>/` e card ed elenco della mappa ci
 * portano. Nella pagina «Carte» lo shortcode `[forestas_areas]` mostra la sezione «Aree territoriali» della home; la
 * pagina di un'area (template `wp-package/area.php`) ha la griglia dei percorsi dell'area con i filtri della ricerca.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Overlay della mappa delle aree della home: quello scelto nel riquadro «Contenuti della home», se no il primo overlay
 * con aree del config.json (lo stesso che la mappa mostra senza scelta); '' senza dati.
 */
function forestas_areas_overlay_url(): string {
	$url = forestas_home_option( 'area_overlay' );
	if ( '' !== $url || ! function_exists( 'wmwp_app_overlays' ) ) {
		return $url;
	}
	foreach ( wmwp_app_overlays( wmwp_current_lang() ) as $overlay ) {
		if ( ! empty( $overlay['areas'] ) ) {
			return (string) $overlay['url'];
		}
	}
	return '';
}

/**
 * Riga «pagina base ↔ overlay» per il plugin, null se manca la pagina o l'overlay.
 *
 * @return array{page: int, overlay: string}|null
 */
function forestas_areas_row( int $page, string $overlay ): ?array {
	return $page > 0 && '' !== $overlay ? [ 'page' => $page, 'overlay' => $overlay ] : null;
}

/**
 * Filter `wmwp_area_page_rows`: la riga della pagina «Carte» con l'overlay della mappa della home.
 *
 * @param list<array{page: int, overlay: string}> $rows Righe imposte da altri.
 * @return list<array{page: int, overlay: string}>
 */
function forestas_areas_page_rows( array $rows ): array {
	$row = forestas_areas_row( forestas_pagina_per_chiave( 'carte' ), forestas_areas_overlay_url() );
	if ( null !== $row ) {
		$rows[] = $row;
	}
	return $rows;
}
add_filter( 'wmwp_area_page_rows', 'forestas_areas_page_rows' );

/*
 * [forestas_areas]: la sezione «Aree territoriali» della home, nella pagina «Carte», con la sua fascia e lo sfondo che ha
 * nella home (`light`: le fasce si alternano, e le aree sono la seconda). Come nella home, niente sezione con un plugin
 * più vecchio della soglia delle sezioni del plugin.
 */
function forestas_areas_html(): string {
	$inner = forestas_home_plugin_ready() ? forestas_home_areas_html() : '';
	return '' === $inner ? '' : '<div class="forestas-home">' . forestas_home_section_html( 'areas', 'light', $inner ) . '</div>';
}
add_shortcode( 'forestas_areas', 'forestas_areas_html' );

/** La pagina «Carte» è quella mostrata ora. */
function forestas_areas_is_maps_page(): bool {
	$page = forestas_pagina_per_chiave( 'carte' );
	return $page > 0 && is_page() && get_queried_object_id() === $page;
}

// Lo stile della home anche nella pagina «Carte», che ne mostra la sezione delle aree (lo slider e i suoi script no)
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( forestas_areas_is_maps_page() ) {
			wp_enqueue_style( 'forestas-home', get_stylesheet_directory_uri() . '/assets/css/home.css', [], forestas_versione() );
		}
	},
	20
);

/**
 * Griglia dei percorsi della pagina di un'area (id `WMWP_AREA_GRID_ID` del plugin): i filtri della ricerca, compreso
 * «Tipo di percorso» (l'area ha percorsi di ogni tipo; la faccetta del suo overlay la toglie il plugin), 12 card per
 * pagina come su Drupal. Senza `layer`: lo mette il plugin dall'area.
 *
 * @return array<string, mixed>
 */
function forestas_listing_area_config(): array {
	return [
		'type'         => 'tracks',
		'facets'       => forestas_search_track_facets(),
		'per_page'     => FORESTAS_ITEMS_PER_PAGE,
		// Selettore «Elenco | Mappa» della ricerca, come nelle pagine d'elenco (oc:9211)
		'map'          => true,
		'nouns'        => [
			'one'   => forestas_testo( '%s percorso', '%s route' ),
			'other' => forestas_testo( '%s percorsi', '%s routes' ),
		],
		'search_label' => forestas_testo( 'Cerca un percorso', 'Search for a route' ),
		'placeholder'  => forestas_listing_search_texts( 'sentiero' )['placeholder'],
	];
}

/** ` lang="…"` per un testo che è in un'altra lingua rispetto alla pagina (ripiego), '' altrimenti. */
function forestas_area_lang_attr( ?string $lang ): string {
	return null !== $lang && '' !== $lang && forestas_dettaglio_lingua() !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '';
}

/**
 * Testata della pagina di un'area: come `/carte/<area>` di Drupal (`sase-hero--sm`), la testata delle pagine statiche
 * (foto, sfumatura, filo e titolo centrato) nell'altezza piccola. La foto è l'originale caricato in Nova, non la
 * conversione 1440×500, che su telefono e schermi retina si allarga e sgrana (scelta del dev, oc:9190). Il testo
 * alternativo è la didascalia scritta in Nova (vuoto se non c'è o se è solo il nome di un file: il nome dell'area è nel
 * titolo), con la sua lingua se non è quella della pagina, e autore e crediti stanno nel pulsante «Credits foto» del
 * plugin, come nelle pagine statiche (oc:9190).
 *
 * @param array<string, mixed> $area wmwp_area_current().
 */
function forestas_area_hero_html( array $area ): string {
	$photo   = is_array( $area['photo'] ?? null ) ? $area['photo'] : [];
	$original = (string) ( $photo['url'] ?? '' );
	$alt     = forestas_foto_alt( (string) ( $photo['caption'] ?? '' ) );
	// La didascalia in un'altra lingua (il campo unico di Nova, in italiano, sulla pagina inglese) porta la sua lingua:
	// lo screen reader la legge con la voce giusta (WCAG 3.1.2)
	// Senza width e height: le misure dell'originale non sono nel config.json, e la foto riempie la testata dal CSS
	$image   = '' !== $original ? sprintf( '<img class="forestas-testata-sfondo" src="%1$s" alt="%2$s"%3$s loading="eager" fetchpriority="high" decoding="async">', esc_url( $original ), esc_attr( $alt ), '' !== $alt ? forestas_area_lang_attr( $photo['caption_lang'] ?? null ) : '' ) : '';
	$credits = '' !== $image ? wmwp_photo_credits_html( $photo['author'] ?? null, $photo['credits'] ?? null, 'area-' . (int) $area['id'] ) : '';
	return sprintf(
		'<div class="forestas-testata forestas-testata--small forestas-sezione-%1$s%2$s">%3$s%4$s<div class="forestas-testata-testo"><span class="forestas-testata-filo" aria-hidden="true"></span><h1 class="forestas-testata-titolo"%5$s>%6$s</h1></div></div>',
		esc_attr( forestas_sezione_pagina( (int) $area['page'] ) ),
		'' === $image ? ' forestas-testata-senza-immagine' : '',
		$image,
		$credits,
		forestas_area_lang_attr( $area['name_lang'] ?? null ),
		esc_html( (string) $area['name'] )
	);
}

/**
 * Corpo della pagina di un'area: la descrizione in una colonna stretta, come Drupal, poi la griglia dei percorsi
 * dell'area con i filtri e il link alla ricerca (oc:9211); con 0 percorsi, al posto della griglia un messaggio e il link
 * alla pagina con tutte le aree.
 *
 * @param array<string, mixed> $area wmwp_area_current().
 */
function forestas_area_body_html( array $area ): string {
	$html = '';
	// oc:9257: la descrizione con la formattazione dell'editor del catasto, già pulita dal plugin (da 0.16.1). I titoli
	// partono da h2, sotto il nome dell'area; lo stile è quello comune dei testi scritti con un editor
	$rich = trim( forestas_drop_empty_headings( (string) ( $area['description_html'] ?? '' ) ) );
	if ( '' !== $rich ) {
		$html .= sprintf( '<div class="forestas-area__description forestas-pagina-testo"%1$s>%2$s</div>', forestas_area_lang_attr( $area['description_lang'] ?? null ), forestas_scroll_tables( forestas_dettaglio_titoli( $rich, 2 ) ) );
	} elseif ( '' !== (string) $area['description'] ) {
		$html .= sprintf( '<div class="forestas-area__description"><p%1$s>%2$s</p></div>', forestas_area_lang_attr( $area['description_lang'] ?? null ), esc_html( (string) $area['description'] ) );
	}
	if ( 0 === $area['count'] ) {
		$html .= sprintf(
			'<div class="forestas-area__empty"><p>%1$s</p><p><a class="forestas-pulsante" href="%2$s">%3$s</a></p></div>',
			esc_html( forestas_testo( "In quest'area non ci sono ancora percorsi.", 'There are no routes in this area yet.' ) ),
			esc_url( (string) $area['page_url'] ),
			esc_html( forestas_testo( 'Vedi tutte le aree', 'See all areas' ) )
		);
	} else {
		$html .= '<div class="forestas-area__routes">' . forestas_listing_with_search_link( do_shortcode( '[wmwp_tracks_grid id="' . esc_attr( WMWP_AREA_GRID_ID ) . '" area="' . (int) $area['id'] . '"]' ) ) . '</div>';
	}
	return '<div class="forestas-area">' . $html . '</div>';
}

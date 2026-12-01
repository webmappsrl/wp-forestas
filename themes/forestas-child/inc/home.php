<?php
/**
 * Home del sito (oc:9005): la tav. 1 del wireframe di oc:8783, con lo shortcode [forestas_home] nella pagina Home
 * italiana e inglese (config/post.json). Sezioni in quest'ordine: avvisi, slider, ricerca, stato della rete, aree
 * territoriali, mappa interattiva, catasto per attività, catalogo, punti di interesse, ultimi contenuti. Ogni sezione è
 * una funzione che restituisce il suo HTML, o '' se non ha niente da mostrare: allora non c'è.
 *
 * Testi e immagini propri della home li modifica la redazione nel riquadro «Contenuti della home» della pagina Home
 * (inc/home-admin.php), in meta `_forestas_home_<chiave>`: nascono in WordPress, quindi export, apply e
 * sincronizzazione non li toccano (WPF_META_ESCLUSI_POST). Un campo vuoto mostra il testo della tavola.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_HOME_META_PREFIX = '_forestas_home_';

/**
 * Sezioni della home in ordine, con la funzione che le disegna e lo sfondo: `none` per avvisi e slider (in apertura),
 * poi bianco e celeste alternati fra le sezioni presenti. `plugin`: la sezione usa i dati del plugin, e con un plugin
 * più vecchio di FORESTAS_WMWP_MIN_VERSION non c'è.
 */
const FORESTAS_HOME_SECTIONS = [
	'notices'     => [ 'function' => 'forestas_home_notices_html', 'background' => 'none', 'plugin' => false ],
	'slider'      => [ 'function' => 'forestas_home_slider_section', 'background' => 'none', 'plugin' => false ],
	'search'      => [ 'function' => 'forestas_home_search_html', 'background' => 'alternate', 'plugin' => false ],
	'network'     => [ 'function' => 'forestas_home_network_html', 'background' => 'previous', 'plugin' => true ],
	'areas'       => [ 'function' => 'forestas_home_areas_html', 'background' => 'alternate', 'plugin' => true ],
	'map'         => [ 'function' => 'forestas_home_map_banner_html', 'background' => 'alternate', 'plugin' => false ],
	'trails'      => [ 'function' => 'forestas_home_trails_html', 'background' => 'alternate', 'plugin' => true ],
	'itineraries' => [ 'function' => 'forestas_home_itineraries_html', 'background' => 'alternate', 'plugin' => true ],
	'poi'         => [ 'function' => 'forestas_home_poi_html', 'background' => 'alternate', 'plugin' => true ],
	'latest'      => [ 'function' => 'forestas_home_latest_html', 'background' => 'alternate', 'plugin' => false ],
];

/**
 * Testi predefiniti della home: quelli della tav. 1 e, per le fasce del catasto e del catalogo, quelli della home di
 * sardegnasentieri.it in italiano e in inglese.
 *
 * @return array<string, array{it: string, en: string}>
 */
function forestas_home_defaults(): array {
	return [
		'notices_all'        => [ 'it' => 'Leggi tutti gli avvisi', 'en' => 'Read all notices' ],
		'search_label'       => [ 'it' => 'Cerca un percorso', 'en' => 'Search for a route' ],
		'search_placeholder' => [ 'it' => 'Dove vuoi andare?', 'en' => 'Where do you want to go?' ],
		'search_button'      => [ 'it' => 'Cerca', 'en' => 'Search' ],
		'areas_title'        => [ 'it' => 'Aree territoriali', 'en' => 'Territorial areas' ],
		'map_title'          => [ 'it' => 'Mappa interattiva', 'en' => 'Interactive map' ],
		'map_box_title'      => [ 'it' => 'Tutta la rete sulla mappa interattiva', 'en' => 'The whole network on the interactive map' ],
		'map_box_text'       => [ 'it' => 'Tutti i tracciati del catasto in un\'unica mappa: sentieri, itinerari e cammini, filtrabili come nella ricerca.', 'en' => 'All the routes of the register on one map: trails, itineraries and walks, with the same filters as the search.' ],
		'map_button'         => [ 'it' => 'Apri la mappa interattiva', 'en' => 'Open the interactive map' ],
		'trails_title'       => [ 'it' => 'Qui trovi il Catasto Regionale dei SENTIERI della Sardegna!', 'en' => 'Here you can find the official regional catalogue of Sardinia’s trail' ],
		'trails_text'        => [ 'it' => 'Scopri nella sezione "sentieri" i percorsi inseriti nella Rete (ciclo-)Escursionistica ed ippoviaria della Sardegna (RES) con i dati su validazione, difficoltà, lunghezza, durata e punti di interesse…', 'en' => 'Inside the "paths" section you can find the list and catalogue of the paths included in the Official Network of Cycle(MTB)-Trekking and Horse trails of Sardinia (RES) classified by validation, difficulty, length, duration...' ],
		'itineraries_title'  => [ 'it' => 'Qui trovi il Catalogo degli ITINERARI tematici, delle DESTINAZIONI e dei CAMMINI', 'en' => 'Here you can find a catalogue of thematic ITINERARIES, DESTINATIONS and touristic routes' ],
		'itineraries_text'   => [ 'it' => 'Scopri nella sezione "itinerari" i percorsi e le proposte di visita dei territori, dei borghi o delle città - distinti per tipologia e per tematismo (religioso, minerario, transumanze...)', 'en' => 'Discover in the "routes" section the itineraries and the proposals for visiting lands, villages or cities - divided by type and theme (religious, mining, transhumance...)' ],
		'poi_title'          => [ 'it' => 'Punti di interesse', 'en' => 'Points of interest' ],
		'poi_button'         => [ 'it' => 'Scopri tutti i punti di interesse', 'en' => 'Discover all points of interest' ],
		'latest_title'       => [ 'it' => 'Ultimi contenuti in evidenza', 'en' => 'Latest highlights' ],
		'latest_news'        => [ 'it' => 'Tutte le news', 'en' => 'All news' ],
		'latest_know'        => [ 'it' => 'Tutti i Da sapere', 'en' => 'All "Good to know"' ],
		'latest_events'      => [ 'it' => 'Tutti gli eventi', 'en' => 'All events' ],
	];
}

/** Codice WPML della lingua corrente («it», «en-us»), «it» senza WPML: il plugin lo usa per gli indirizzi. */
function forestas_home_wpml_lang(): string {
	return (string) ( apply_filters( 'wpml_current_language', null ) ?: 'it' );
}

/** Lingua della pagina: «it» o «en». */
function forestas_home_lang(): string {
	return 'it' === forestas_home_wpml_lang() ? 'it' : 'en';
}

/**
 * La Home nella lingua predefinita (italiana), 0 senza pagina iniziale: le scelte che valgono per tutte le lingue
 * stanno lì.
 */
function forestas_home_main_id(): int {
	$front = (int) get_option( 'page_on_front' );
	return $front ? (int) apply_filters( 'wpml_object_id', $front, 'page', true, (string) apply_filters( 'wpml_default_language', 'it' ) ) : 0;
}

/**
 * La pagina Home nella lingua corrente di WPML (codice di WPML, per esempio «en-us»), 0 se in quella lingua non c'è:
 * senza la Home inglese, la home inglese mostra i testi predefiniti inglesi, non quelli scritti dalla redazione in
 * italiano.
 */
function forestas_home_page_id(): int {
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front ) {
		return 0;
	}
	$id = apply_filters( 'wpml_object_id', $front, 'page', false, apply_filters( 'wpml_current_language', null ) );
	return null === $id ? ( has_filter( 'wpml_object_id' ) ? 0 : $front ) : (int) $id;
}

/**
 * Testo della home nella lingua della pagina: quello scritto nel riquadro della Home di quella lingua, o quello della
 * tavola se il campo è vuoto o se in quella lingua la Home non c'è. Un testo scritto nella Home italiana non esce sulla
 * home inglese.
 */
function forestas_home_text( string $key ): string {
	$page  = forestas_home_page_id();
	$value = $page ? trim( (string) get_post_meta( $page, FORESTAS_HOME_META_PREFIX . $key, true ) ) : '';
	return '' !== $value ? $value : (string) ( forestas_home_defaults()[ $key ][ forestas_home_lang() ] ?? '' );
}

/**
 * Scelta del riquadro che vale per tutte le lingue (immagini di forestas_home_image_fields(), `area_overlay`, ordine
 * delle card, POI in evidenza, ultimi contenuti), '' se non c'è: si fa una volta nella Home originale (italiana).
 */
function forestas_home_option( string $key ): string {
	$id = forestas_home_main_id();
	return $id ? (string) get_post_meta( $id, FORESTAS_HOME_META_PREFIX . $key, true ) : '';
}

/** Vero per la pagina Home e per la sua traduzione: le sole con il riquadro «Contenuti della home». */
function forestas_home_is_home_page( int $post_id ): bool {
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front || ! $post_id ) {
		return false;
	}
	$original = (int) apply_filters( 'wpml_object_id', $post_id, 'page', true, (string) apply_filters( 'wpml_default_language', 'it' ) );
	return $post_id === $front || $original === forestas_home_main_id();
}

/** Versione di wp-package da cui la home usa conteggi, POI scelti e mappa delle aree (oc:9005). */
const FORESTAS_HOME_WMWP_MIN_VERSION = '0.8.0';

/**
 * Il plugin ha le funzioni della home? Con un wp-package più vecchio (per esempio GitHub che non risponde al riavvio)
 * le sezioni che le usano non compaiono e la home non va in errore; il resto del child resta su
 * FORESTAS_WMWP_MIN_VERSION e continua a funzionare.
 *
 * @param string|null $version Versione da controllare; null = quella del plugin attivo.
 */
function forestas_home_plugin_ready( ?string $version = null ): bool {
	$version = $version ?? ( defined( 'WMWP_VERSION' ) ? (string) WMWP_VERSION : '' );
	return '' !== $version && version_compare( $version, FORESTAS_HOME_WMWP_MIN_VERSION, '>=' );
}

/** La home: le sezioni presenti, nell'ordine, con lo sfondo alternato. */
function forestas_home_render(): string {
	$ready = forestas_home_plugin_ready();
	$html  = '';
	$turn  = 0;
	$last  = null;
	foreach ( FORESTAS_HOME_SECTIONS as $name => $section ) {
		if ( ( $section['plugin'] && ! $ready ) || ! function_exists( $section['function'] ) ) {
			continue;
		}
		$inner = (string) call_user_func( $section['function'] );
		if ( '' === $inner ) {
			continue;
		}
		$background = 'none';
		if ( 'alternate' === $section['background'] ) {
			$background = 0 === $turn % 2 ? 'white' : 'light';
			$last       = $background;
			++$turn;
		} elseif ( 'previous' === $section['background'] ) {
			// Stesso fondo della sezione prima (il semaforo sta sotto la ricerca, come nella tavola)
			$background = $last ?? 'white';
		}
		$html .= sprintf( '<div id="forestas-home-%1$s" class="forestas-home__section forestas-home__section--%1$s forestas-home__section--bg-%2$s">%3$s</div>', esc_attr( $name ), esc_attr( $background ), $inner );
	}
	// Titolo della pagina per lo screen reader, nascosto alla vista come su Drupal («Home»): chi naviga per titoli trova
	// l'h1 della pagina, e le sezioni sono h2 sotto di lui
	$page  = forestas_home_page_id() ?: (int) get_option( 'page_on_front' );
	$title = '<h1 class="sase-accessible-hidden-text">' . esc_html( get_the_title( $page ) ) . '</h1>';
	return '<div class="forestas-home">' . $title . $html . '</div>';
}
add_shortcode( 'forestas_home', 'forestas_home_render' );

/**
 * Slide dello slider in una lingua (oc:9005): pubblicate, con «mostra nello slider», per «Ordine» e poi per data di
 * inserimento; solo quelle della lingua, quindi sulla home inglese solo le slide tradotte, come Drupal.
 *
 * @return list<array{heading: string, text: string, image_id: int, image: ?string, link_url: string, link_text: string, section: string}>
 */
function forestas_home_slides( string $lang ): array {
	$wpml  = 'it' === $lang ? 'it' : ( 'it' !== forestas_home_wpml_lang() ? forestas_home_wpml_lang() : 'en-us' );
	$posts = get_posts(
		[
			'post_type'        => 'slide',
			'post_status'      => 'publish',
			'numberposts'      => -1,
			'orderby'          => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
			'meta_key'         => FORESTAS_META_SLIDE_VISIBLE,
			'meta_value'       => '1',
			'suppress_filters' => false,
			'lang'             => $wpml,
		]
	);
	return array_map(
		fn( WP_Post $post ): array => [
			'heading'   => (string) get_post_meta( $post->ID, FORESTAS_META_SLIDE_HEADING, true ) ?: get_the_title( $post ),
			'text'      => (string) apply_filters( 'the_content', $post->post_content ),
			'image_id'  => (int) get_post_thumbnail_id( $post ),
			'image'     => null,
			'link_url'  => (string) get_post_meta( $post->ID, FORESTAS_META_SLIDE_LINK_URL, true ),
			'link_text' => (string) get_post_meta( $post->ID, FORESTAS_META_SLIDE_LINK_TEXT, true ),
			'section'   => (string) get_post_meta( $post->ID, FORESTAS_META_SLIDE_SECTION, true ),
		],
		$posts
	);
}

/**
 * Slider della home, con il markup della vista slider_homepage di Drupal (classi sase-hero, sase-slider--main,
 * sase-slick-pause), così lo stile è quello del tema Drupal (assets/css/home-slider.css). Con una slide sola niente
 * pausa né numeri; senza slide ''.
 *
 * @param list<array> $slides Da forestas_home_slides() (o con `image` per un indirizzo invece di `image_id`).
 */
function forestas_home_slider_html( array $slides ): string {
	if ( ! $slides ) {
		return '';
	}
	$lang   = forestas_home_lang();
	$single = 1 === count( $slides );
	$html   = '';
	foreach ( array_values( $slides ) as $i => $slide ) {
		$section  = (string) ( $slide['section'] ?? '' );
		$category = '';
		if ( isset( FORESTAS_SLIDE_SECTIONS[ $section ] ) ) {
			$category = sprintf(
				'<div class="sase-hero__category sase-hero__category-text-decorated %1$s"><div>%2$s</div></div>',
				esc_attr( FORESTAS_SLIDE_SECTIONS[ $section ][2] ),
				esc_html( FORESTAS_SLIDE_SECTIONS[ $section ][ 'it' === $lang ? 0 : 1 ] )
			);
		}
		$attrs = [
			'alt'           => '',
			'loading'       => 0 === $i ? 'eager' : 'lazy',
			'fetchpriority' => 0 === $i ? 'high' : 'auto',
		];
		if ( ! empty( $slide['image_id'] ) ) {
			$image = wp_get_attachment_image( (int) $slide['image_id'], 'full', false, $attrs );
		} elseif ( ! empty( $slide['image'] ) ) {
			$image = sprintf( '<img src="%1$s" alt="" loading="%2$s">', esc_url( $slide['image'] ), esc_attr( $attrs['loading'] ) );
		} else {
			$image = '';
		}
		$button = '' !== (string) ( $slide['link_url'] ?? '' )
			? sprintf( '<a class="forestas-pulsante" href="%1$s">%2$s</a>', esc_url( $slide['link_url'] ), esc_html( (string) ( $slide['link_text'] ?? '' ) ?: forestas_testo( 'Scopri', 'Discover' ) ) )
			: '';
		$html .= sprintf(
			'<div class="slick__slide"><article class="sase-slide sase-hero sase-hero--slide%1$s"><div class="sase-hero__content"><div class="sase-container sase-hero__text"><h3 class="sase-hero__title%2$s">%3$s<span class="sase-hero__title-value">%4$s</span></h3><div class="sase-hero__subtitle">%5$s</div>%6$s</div></div>%7$s</article></div>',
			'' !== $image ? ' sase-hero--has-image-background' : '',
			'' !== $category ? ' sase-hero__title-has-category' : '',
			$category,
			esc_html( (string) $slide['heading'] ),
			wp_kses_post( (string) ( $slide['text'] ?? '' ) ),
			$button,
			'' !== $image ? '<div class="sase-hero__image">' . $image . '</div>' : ''
		);
	}
	$pause = $single ? '' : sprintf(
		'<button type="button" aria-controls="forestas-home-slider-track" class="sase-slick-pause"><span class="sase-slick-pause__pause"><i aria-hidden="true" class="fas fa-pause"></i><span class="sase-slick-pause__text sase-accessible-hidden-text">%1$s</span></span><span class="sase-slick-pause__play"><i aria-hidden="true" class="fas fa-play"></i><span class="sase-slick-pause__text sase-accessible-hidden-text">%2$s</span></span></button>',
		esc_html( forestas_testo( 'Metti in pausa lo slider', 'Pause the slider' ) ),
		esc_html( forestas_testo( 'Riprendi lo scorrimento dello slider', 'Resume the slider' ) )
	);
	return sprintf(
		'<div class="sase-block sase-homepage-slider-section"><h2 class="sase-accessible-hidden-text">%1$s</h2><a href="#forestas-home-after-slider" class="sase-accessible-hidden-text-focusable sase-skip-to-next-section-link">%2$s</a>%3$s<div class="sase-slider sase-slider--main%4$s"><div id="forestas-home-slider-track" class="slick__slider" data-forestas-slider data-label-dot="%6$s" aria-live="off">%5$s</div></div><span id="forestas-home-after-slider" tabindex="-1"></span></div>',
		esc_html( forestas_testo( 'Contenuti in evidenza', 'Highlights' ) ),
		esc_html( forestas_testo( 'Salta lo slider dei contenuti in evidenza e vai alla sezione successiva', 'Skip the highlights slider and go to the next section' ) ),
		$pause,
		$single ? ' is-single' : '',
		$html,
		/* translators: %1$d numero della slide, %2$d totale */
		esc_attr( forestas_testo( 'Slide %1$d di %2$d', 'Slide %1$d of %2$d' ) )
	);
}

/** Sezione dello slider: le slide della lingua della pagina. */
function forestas_home_slider_section(): string {
	return forestas_home_slider_html( forestas_home_slides( forestas_home_lang() ) );
}

/**
 * Fascia degli avvisi (oc:9005): gli avvisi della pagina /avvisi (forestas_notices(), api/v1/avvisi dello shard), dal
 * più recente. Uno alla volta; con più avvisi ruotano ogni 5 secondi con il pulsante pausa/riprendi e il contatore
 * (assets/js/home-notices.js). Ogni avviso porta al dettaglio del suo percorso. Senza avvisi la fascia non c'è.
 */
function forestas_home_notices_html(): string {
	$notices = forestas_notices();
	$items   = forestas_notices_sorted( (array) ( $notices['items'] ?? [] ) );
	if ( ! $items ) {
		return '';
	}
	$wpml  = forestas_home_wpml_lang();
	$total = count( $items );
	$list  = '';
	foreach ( array_values( $items ) as $i => $item ) {
		// Nome nella lingua con il ripiego e il suo lang, come la pagina /avvisi (forestas_notices_item_html())
		$id    = (int) ( $item['track_id'] ?? 0 );
		$name  = forestas_dettaglio_testo_lingua( $item['name'] ?? null );
		$ref   = trim( (string) ( $item['ref'] ?? '' ) );
		// «sigla · nome», come la pagina /avvisi (forestas_notices_item_html()), con lo stesso separatore
		$label = ( '' !== $ref ? esc_html( $ref ) . forestas_separatore_html() : '' ) . esc_html( trim( $name['testo'] ) );
		$url   = $id > 0 && function_exists( 'wmwp_detail_url' ) ? wmwp_detail_url( 'track', $id, $wpml ) : '';
		$date  = is_string( $item['published_at'] ?? null ) && '' !== $item['published_at'] ? wp_date( 'j F', (int) strtotime( $item['published_at'] ) ) : '';
		$list .= sprintf(
			'<li class="forestas-home-notices__item"%1$s><%2$s class="forestas-home-notices__link"%3$s%4$s>%5$s</%2$s>%6$s</li>',
			0 === $i ? '' : ' hidden',
			'' !== $url ? 'a' : 'span',
			'' !== $url ? ' href="' . esc_url( $url ) . '"' : '',
			forestas_dettaglio_lang( $name['lingua'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributo con esc_attr
			$label, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sigla e nome con esc_html, separatore del child
			'' !== $date ? ' <span class="forestas-home-notices__date">' . esc_html( $date ) . '</span>' : ''
		);
	}
	// Un'etichetta sola con aria-pressed, come nella tavola: «premuto» vuol dire fermo
	$controls = $total > 1 ? sprintf(
		'<button type="button" class="forestas-home-notices__pause" aria-pressed="false" aria-label="%1$s"><i class="fas fa-pause" aria-hidden="true"></i></button><span class="forestas-home-notices__counter" data-of="%2$s">%3$s</span>',
		esc_attr( forestas_testo( 'Ferma lo scorrimento degli avvisi', 'Stop the notices' ) ),
		esc_attr( forestas_testo( 'di', 'of' ) ),
		esc_html( sprintf( '1 %s %d', forestas_testo( 'di', 'of' ), $total ) )
	) : '';
	return sprintf(
		'<div class="forestas-home-notices" role="region" aria-label="%1$s"><div class="forestas-home-notices__inner"><span class="forestas-home-notices__tag"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> %2$s</span><ul class="forestas-home-notices__list" aria-live="off">%3$s</ul>%4$s<a class="forestas-home-notices__all" href="%5$s">%6$s</a></div></div>',
		esc_attr( forestas_testo( 'Avvisi sui sentieri', 'Trail notices' ) ),
		esc_html( forestas_testo( 'Avviso', 'Notice' ) ),
		$list,
		$controls,
		esc_url( (string) apply_filters( 'wpml_permalink', home_url( '/avvisi/' ), $wpml ) ),
		esc_html( forestas_home_text( 'notices_all' ) )
	);
}

/**
 * Ricerca (oc:9005): un vero campo di ricerca con l'etichetta «Cerca un percorso», che apre la ricerca unica con il
 * testo (parametro `q`, inc/search.php). Solo il campo: niente «oppure sfoglia per …» sotto (Rubens, 30/11), i filtri
 * di area, difficoltà e attività stanno nella ricerca unica.
 */
function forestas_home_search_html(): string {
	$action = forestas_search_url();
	if ( '' === $action ) {
		return '';
	}
	return sprintf(
		'<div class="forestas-home-search sase-container"><form role="search" method="get" action="%1$s" class="forestas-home-search__form"><label for="forestas-home-search-q" class="forestas-home-search__label">%2$s</label><div class="forestas-home-search__field"><input type="search" id="forestas-home-search-q" name="q" placeholder="%3$s" autocomplete="off"><button type="submit" class="forestas-home-search__button">%4$s</button></div></form></div>',
		esc_url( $action ),
		esc_html( forestas_home_text( 'search_label' ) ),
		esc_attr( forestas_home_text( 'search_placeholder' ) ),
		esc_html( forestas_home_text( 'search_button' ) )
	);
}

/** Titolo di una sezione della home come nella tavola: filetto sopra, titolo centrato. */
function forestas_home_title( string $text, string $class = '' ): string {
	return sprintf( '<div class="forestas-home-title %1$s"><h2 class="forestas-home-title__text">%2$s</h2></div>', esc_attr( $class ), esc_html( $text ) );
}

/** Nome di un termine nella lingua, con quella di ripiego. @return array{text: string, lang: ?string} */
function forestas_home_term_name( array $names, string $lang ): array {
	// Ripiego di wmwp_text() del plugin (lingua, italiano, la prima che c'è); `lang` solo se il testo è in un'altra lingua
	$text = wmwp_text( $names, $lang );
	return [ 'text' => $text['text'], 'lang' => null !== $text['lang'] && $text['lang'] !== $lang ? $text['lang'] : null ];
}

/** Regola del semaforo nei conteggi del plugin: il nome è cambiato con le fasce (oc:9076), così il plugin ricalcola i
 * conteggi alla prima lettura invece di tenere quelli della regola vecchia fino alla copia successiva. */
const FORESTAS_NETWORK_RULE = 'forestas_walkability_bands';

/**
 * Gruppo del semaforo dello stato della rete per un percorso (oc:9005): la fascia della delibera del suo stato di
 * percorribilità, rosso per 0 e 1, giallo per 2 e 3, verde da 4 (oc:9076; Giuseppe, scrum del 01/12). Senza
 * percorribilità, o con uno stato fuori scala, nessun gruppo: i 16 itinerari e i 3 cammini del dev senza stato restano
 * fuori, e il totale è la somma dei tre gruppi. Il plugin la applica a ogni percorso della copia (filter
 * `wmwp_tracks_count_rules`), una volta sola.
 */
function forestas_network_group( array $track ): ?string {
	$family = forestas_walkability_family();
	$term   = ( (array) ( $track['terms'][ $family ] ?? [] ) )[0] ?? null;
	$value  = forestas_status_value( $family, is_array( $term ) ? (string) ( $term['identifier'] ?? '' ) : ( is_scalar( $term ) ? (string) $term : null ) );
	return null === $value ? null : forestas_status_band( $value );
}
add_filter( 'wmwp_tracks_count_rules', fn( array $rules ): array => $rules + [ FORESTAS_NETWORK_RULE => 'forestas_network_group' ] );

/**
 * Conteggi del plugin, con la regola del semaforo: se sono stati scritti prima che il child la dichiarasse, il plugin
 * li ricalcola da solo alla prima lettura (wmwp_tracks_counts()).
 */
function forestas_home_counts(): ?array {
	return function_exists( 'wmwp_tracks_counts' ) ? wmwp_tracks_counts() : null;
}

/** Stato della rete (oc:9005): totale e tre numeri a semaforo con l'etichetta scritta; il totale è la somma dei tre (oc:9076). */
function forestas_home_network_html(): string {
	$counts = forestas_home_counts();
	if ( null === $counts ) {
		return '';
	}
	$groups = (array) ( $counts['groups'][ FORESTAS_NETWORK_RULE ] ?? [] );
	// Le scritte usano le parole dei nomi degli stati che contano (oc:9076)
	$items = [
		[ 'green', forestas_testo( 'Percorribili', 'Walkable' ) ],
		[ 'yellow', forestas_testo( 'In verifica o in manutenzione', 'Being checked or under maintenance' ) ],
		[ 'red', forestas_testo( 'Non percorribili o non verificati', 'Not walkable or not verified' ) ],
	];
	$html = sprintf(
		'<li class="forestas-home-network__item forestas-home-network__item--total"><b>%1$s</b> <span>%2$s</span></li>',
		esc_html( number_format_i18n( (int) array_sum( array_map( 'intval', $groups ) ) ) ),
		esc_html( forestas_testo( 'percorsi a catasto', 'routes in the register' ) )
	);
	foreach ( $items as [ $group, $label ] ) {
		$html .= sprintf(
			'<li class="forestas-home-network__item forestas-home-network__item--%1$s"><b>%2$s</b> <span><span class="forestas-home-network__dot" aria-hidden="true"></span>%3$s</span></li>',
			esc_attr( $group ),
			esc_html( number_format_i18n( (int) ( $groups[ $group ] ?? 0 ) ) ),
			esc_html( $label )
		);
	}
	// Niente data sotto i numeri: quella del plugin (`accepted_at`) è l'ultima copia di WordPress, non un aggiornamento del
	// catasto, e lo shard non pubblica quando i dati cambiano (Rubens, 30/11)
	return sprintf(
		'<div class="forestas-home-network sase-container"><h2 class="sase-accessible-hidden-text">%1$s</h2><ul class="forestas-home-network__list">%2$s</ul></div>',
		esc_html( forestas_testo( 'Stato della rete', 'Network status' ) ),
		$html
	);
}

/**
 * Ordine delle card del catasto e del catalogo come nella tav. 1 del wireframe (Rubens, 27/11: «deve essere come il
 * wireframe»): identifier dello shard delle tipologie che la tavola nomina, nel suo ordine. Ripiego dichiarato: lo shard
 * non ha un ordine per le attività, e quello dei tipi di itinerario (`sort_order`) è un altro (notes.md di oc:9005,
 * Follow-up). Nomi della tavola → identifier: Sentieri lunghi = trekking, Camminate giornaliere = hiking, Sentieri per
 * tutti = accessible-trails, Passeggiate e Nordic Walk = nordic-walking, Sentieri didattici = educational-trails
 * (Dorsali e Alte vie della tavola sono trekking e hiking anche nello shard); Cammini di Sardegna = la card dei cammini.
 * Una tipologia che qui non c'è va dopo, nell'ordine dello shard.
 */
const FORESTAS_HOME_CARD_ORDER = [
	'trails'      => [ 'trekking', 'hiking', 'accessible-trails', 'mtb', 'horse', 'nordic-walking', 'educational-trails' ],
	'itineraries' => [ 'itinerary-type-transhumance', 'itinerary-type-long-distance', 'itinerary-type-mtb', 'itinerary-type-thematic', 'route-type-walk', 'itinerary-type-spiritual', 'itinerary-type-orienteering', 'itinerary-type-urban' ],
];

/**
 * Ordine delle card di un carosello (`trails`, `itineraries`): prima quelle a cui la redazione ha dato un numero nel
 * riquadro «Contenuti della home» della Home italiana (vale per tutte le lingue), per numero; poi quelle di
 * FORESTAS_HOME_CARD_ORDER, l'ordine della tavola. Una card in nessuno dei due elenchi va in fondo.
 *
 * @return list<string> Identifier in ordine.
 */
function forestas_home_card_order( string $carousel ): array {
	$home  = forestas_home_main_id();
	$saved = $home ? get_post_meta( $home, FORESTAS_HOME_META_PREFIX . 'card_order', true ) : [];
	$saved = is_array( $saved ) && is_array( $saved[ $carousel ] ?? null ) ? $saved[ $carousel ] : [];
	asort( $saved, SORT_NUMERIC );
	return array_values( array_unique( array_merge( array_map( 'strval', array_keys( $saved ) ), FORESTAS_HOME_CARD_ORDER[ $carousel ] ?? [] ) ) );
}

/**
 * Card in un ordine (FORESTAS_HOME_CARD_ORDER): quelle nell'elenco nel suo ordine, le altre dopo, nell'ordine dato.
 *
 * @param list<array{id: string}> $cards Card.
 * @param list<string>            $order Identifier in ordine.
 * @return list<array{id: string}>
 */
function forestas_home_sort_cards( array $cards, array $order ): array {
	$rank = array_flip( $order );
	$keys = array_keys( $cards );
	usort( $keys, fn( int $a, int $b ): int => [ $rank[ $cards[ $a ]['id'] ] ?? PHP_INT_MAX, $a ] <=> [ $rank[ $cards[ $b ]['id'] ] ?? PHP_INT_MAX, $b ] );
	return array_map( fn( int $k ): array => $cards[ $k ], $keys );
}

/**
 * Card del catasto per attività (oc:9005): le attività della faccetta della pagina Sentieri (MAP.filters del config.json),
 * nell'ordine del config.json, tolte quelle che sono un tipo di percorso (c'è il route-type con lo stesso nome:
 * «Sentiero», «Itinerario», «Cammini»), con almeno un percorso. Nome e icona dallo shard, numero dai conteggi.
 *
 * @return list<array{id: string, name: string, name_lang: ?string, icon: string, count: int, km: float, route_type: string, url: string}>
 */
function forestas_home_activity_cards( string $lang ): array {
	$counts = forestas_home_counts();
	if ( null === $counts || ! function_exists( 'wmwp_app_filter_facet' ) ) {
		return [];
	}
	$facet = null;
	foreach ( forestas_search_track_facets() as $candidate ) {
		if ( 'activity' === ( $candidate['key'] ?? '' ) ) {
			$facet = wmwp_app_filter_facet( $candidate, $lang );
		}
	}
	$route_types = (array) ( $counts['terms']['route-type'] ?? [] );
	$base        = forestas_page_url( 'sentieri' );
	$cards       = [];
	foreach ( (array) ( $facet['order'] ?? [] ) as $id ) {
		// Solo i sentieri: la card porta alla pagina Sentieri, che mostra solo quelli
		$count = (int) ( $counts['by_kind']['route-type-trail']['activities'][ $id ] ?? 0 );
		if ( $count < 1 || isset( $route_types[ 'route-type-' . $id ] ) ) {
			continue;
		}
		$cards[] = [
			'id'        => (string) $id,
			'name'      => (string) ( $facet['labels'][ $id ] ?? $id ),
			'name_lang' => $facet['lang_labels'][ $id ] ?? null,
			'icon'      => (string) ( $counts['icons'][ $id ] ?? '' ),
			'count'     => $count,
			'km'        => (float) ( $counts['by_kind']['route-type-trail']['distances']['activities'][ $id ] ?? 0 ),
			'route_type' => 'route-type-trail',
			'url'       => '' !== $base ? add_query_arg( 'activity', rawurlencode( (string) $id ), $base ) : '',
		];
	}
	return forestas_home_sort_cards( $cards, forestas_home_card_order( 'trails' ) );
}

/**
 * Card del catalogo (oc:9005): i tipi di itinerario presenti nella copia (famiglia itinerary-type), per numero di
 * percorsi, più i cammini (route-type-walk) in fondo, con la pagina Cammini.
 *
 * @return list<array{id: string, name: string, name_lang: ?string, icon: string, count: int, km: float, route_type: string, url: string}>
 */
function forestas_home_itinerary_cards( string $lang ): array {
	$counts = forestas_home_counts();
	if ( null === $counts ) {
		return [];
	}
	// Il numero conta i percorsi che la pagina della card mostra: gli itinerari di quel tipo, nella pagina Itinerari (un
	// cammino con un tipo di itinerario sta nella card dei cammini); un tipo con soli cammini porta ai suoi cammini,
	// nella pagina Cammini filtrata, con colore ed etichetta dei cammini (Itinerari dello Spirito: Sant'Efisio)
	$itinerary_types = array_filter( (array) ( $counts['by_kind']['route-type-itinerary']['terms']['itinerary-type'] ?? [] ) );
	$walk_types      = array_filter( (array) ( $counts['by_kind']['route-type-walk']['terms']['itinerary-type'] ?? [] ) );
	$cards           = [];
	foreach ( array_keys( $itinerary_types + $walk_types ) as $id ) {
		$kind    = isset( $itinerary_types[ $id ] ) ? 'route-type-itinerary' : 'route-type-walk';
		$base    = forestas_page_url( 'route-type-itinerary' === $kind ? 'itinerari' : 'cammini' );
		$name    = forestas_home_term_name( (array) ( $counts['names']['itinerary-type'][ $id ] ?? [] ), $lang );
		$cards[] = [
			'id'        => (string) $id,
			'name'      => '' !== $name['text'] ? $name['text'] : (string) $id,
			'name_lang' => $name['lang'],
			'icon'      => (string) ( $counts['icons'][ $id ] ?? '' ),
			'count'     => (int) ( 'route-type-itinerary' === $kind ? $itinerary_types[ $id ] : $walk_types[ $id ] ),
			'km'        => (float) ( $counts['by_kind'][ $kind ]['distances']['terms']['itinerary-type'][ $id ] ?? 0 ),
			'route_type' => $kind,
			'url'       => '' !== $base ? add_query_arg( 'itinerary-type', rawurlencode( (string) $id ), $base ) : '',
		];
	}
	$walks = (int) ( $counts['terms']['route-type']['route-type-walk'] ?? 0 );
	if ( $walks > 0 ) {
		// Nome: il titolo del layer con più cammini nel filtro «Tipo di percorso» (oggi «Cammini di Sardegna», come la
		// tavola), dal config.json; senza quel layer, il nome del tipo di percorso
		$name  = forestas_home_term_name( (array) ( $counts['names']['route-type']['route-type-walk'] ?? [] ), $lang );
		$layer = function_exists( 'forestas_search_layer_for_route_type' ) ? forestas_search_layer_for_route_type( 'route-type-walk', false ) : null;
		foreach ( null !== $layer ? (array) ( wmwp_app_config()['MAP']['layers'] ?? [] ) : [] as $config_layer ) {
			if ( is_array( $config_layer ) && (int) ( $config_layer['id'] ?? 0 ) === $layer ) {
				$title = forestas_home_term_name( (array) ( $config_layer['title'] ?? $config_layer['name'] ?? [] ), $lang );
				$name  = '' !== $title['text'] ? $title : $name;
			}
		}
		$cards[] = [
			'id'        => 'route-type-walk',
			'name'      => '' !== $name['text'] ? $name['text'] : forestas_testo( 'Cammini', 'Walks' ),
			'name_lang' => $name['lang'],
			'icon'      => (string) ( $counts['icons']['walk'] ?? '' ),
			'count'     => $walks,
			'km'        => (float) ( $counts['distances']['terms']['route-type']['route-type-walk'] ?? 0 ),
			'route_type' => 'route-type-walk',
			'url'       => forestas_page_url( 'cammini' ),
		];
	}
	return forestas_home_sort_cards( $cards, forestas_home_card_order( 'itineraries' ) );
}

/**
 * Foto di una testata della home: l'allegato scelto nel riquadro «Contenuti della home» (Home italiana), altrimenti
 * quella del tema.
 *
 * @param string $key  Chiave del riquadro (`trails_image`, `itineraries_image`).
 * @param string $file Foto del tema in assets/img/.
 */
function forestas_home_image_url( string $key, string $file ): string {
	$image = (int) forestas_home_option( $key );
	$url   = $image ? (string) wp_get_attachment_image_url( $image, 'full' ) : '';
	return '' !== $url ? $url : get_stylesheet_directory_uri() . '/assets/img/' . $file . '?ver=' . forestas_versione();
}

/**
 * Catasto per attività o catalogo, come nella tav. 1 del wireframe (oc:8783, `.cat-blk.cc`): testata con la foto di
 * Drupal sotto un velo scuro, titolo, testo e frecce tonde in basso a sinistra; sotto, sovrapposto alla testata, il
 * carosello delle card. Le card sono la card unica del child (`.forestas-card`) con colore ed etichetta del loro tipo di
 * percorso (nome dallo shard, come le liste), l'icona
 * dell'attività dallo shard, il numero di percorsi con la parola nascosta ma letta e i km. Le tipologie nello shard non
 * hanno una foto: al suo posto il segnaposto delle card (notes.md, Follow-up). I km sono la somma delle lunghezze nella
 * copia (conteggi del plugin): finché lo shard non le dà, la riga mostra solo il numero di percorsi.
 *
 * @param string                                                                                                         $kind  `trails` o `itineraries`.
 * @param list<array{id: string, name: string, name_lang: ?string, icon: string, count: int, km: float, route_type: string, url: string}> $cards Card.
 */
function forestas_home_cards_band( string $kind, array $cards ): string {
	if ( ! $cards ) {
		return '';
	}
	$trails = 'trails' === $kind;
	$noun   = $trails ? [ forestas_testo( 'sentiero', 'trail' ), forestas_testo( 'sentieri', 'trails' ) ] : [ forestas_testo( 'percorso', 'route' ), forestas_testo( 'percorsi', 'routes' ) ];
	$pin    = '<svg class="forestas-home-cc__pin" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 22s7-7 7-12a7 7 0 1 0-14 0c0 5 7 12 7 12z"/><circle cx="12" cy="10" r="2.6" fill="#FFFFFF"/></svg>';
	$items  = '';
	// Colore ed etichetta del tipo di percorso di ogni card, come le card delle liste: classe del child per il colore
	// (forestas-card--sentiero, --itinerario, --cammino) e nome del tipo dallo shard (route-type della copia)
	$classes = [ 'route-type-trail' => 'sentiero', 'route-type-itinerary' => 'itinerario', 'route-type-walk' => 'cammino' ];
	$types   = (array) ( forestas_home_counts()['names']['route-type'] ?? [] );
	foreach ( $cards as $card ) {
		$route  = (string) ( $card['route_type'] ?? ( $trails ? 'route-type-trail' : 'route-type-itinerary' ) );
		$label  = forestas_home_term_name( (array) ( $types[ $route ] ?? [] ), forestas_home_lang() );
		$icon   = '' !== $card['icon'] && function_exists( 'wmwp_icon_svg' ) ? wmwp_icon_svg( $card['icon'] ) : '';
		$items .= sprintf(
			'<div class="forestas-home-cc__item"><article class="forestas-card forestas-card--%1$s forestas-card--taxonomy"><div class="forestas-card__media forestas-card__media--segnaposto"></div><div class="forestas-card__testo">%2$s<h3 class="forestas-card__titolo"><a href="%3$s"%4$s>%5$s</a>%6$s</h3><ul class="forestas-home-cc__meta"><li>%7$s<b>%8$s</b><span class="sase-accessible-hidden-text">&nbsp;%9$s</span></li>%10$s</ul></div></article></div>',
			$classes[ $route ] ?? 'altro',
			'' !== $label['text'] ? '<span class="forestas-card__tag"' . ( null !== $label['lang'] ? ' lang="' . esc_attr( $label['lang'] ) . '"' : '' ) . '>' . esc_html( $label['text'] ) . '</span>' : '',
			esc_url( $card['url'] ),
			null !== $card['name_lang'] ? ' lang="' . esc_attr( $card['name_lang'] ) . '"' : '',
			esc_html( $card['name'] ),
			'' !== $icon ? '<span class="forestas-home-cc__icon" aria-hidden="true">' . $icon . '</span>' : '', // SVG del set dello shard, dal plugin
			$pin,
			esc_html( number_format_i18n( $card['count'] ) ),
			esc_html( 1 === $card['count'] ? $noun[0] : $noun[1] ),
			// Km dalla copia delle tracce (somma di `distance`); senza lunghezze la card mostra solo il numero di percorsi
			$card['km'] > 0 ? '<li><b>' . esc_html( number_format_i18n( $card['km'], 1 ) ) . '</b> <small>km</small></li>' : ''
		);
	}
	$image = $trails ? forestas_home_image_url( 'trails_image', 'home-trails-head.jpg' ) : forestas_home_image_url( 'itineraries_image', 'home-itineraries-head.jpg' );
	return sprintf(
		'<div class="forestas-home-cc forestas-home-cc--%1$s sase-container"><div class="forestas-home-cc__head" style="background-image:url(%2$s)"><h2 class="forestas-home-cc__title">%3$s</h2><p class="forestas-home-cc__text">%4$s</p><a class="sase-accessible-hidden-text-focusable sase-skip-to-next-section-link" href="#forestas-home-after-%1$s">%5$s</a><div class="forestas-home-cc__nav"></div></div><div class="forestas-home-cc__track" data-forestas-carousel data-label-prev="%7$s" data-label-next="%8$s">%6$s</div></div><span id="forestas-home-after-%1$s" tabindex="-1"></span>',
		esc_attr( $kind ),
		esc_url( $image ),
		esc_html( forestas_home_text( $kind . '_title' ) ),
		esc_html( forestas_home_text( $kind . '_text' ) ),
		esc_html( $trails ? forestas_testo( 'Salta lo slider dei sentieri e vai alla sezione successiva', 'Skip the trails slider and go to the next section' ) : forestas_testo( 'Salta lo slider degli itinerari e vai alla sezione successiva', 'Skip the itineraries slider and go to the next section' ) ),
		$items,
		esc_attr( forestas_testo( 'Card precedenti', 'Previous cards' ) ),
		esc_attr( forestas_testo( 'Card successive', 'Next cards' ) )
	);
}

/** Sezione del catasto per attività. */
function forestas_home_trails_html(): string {
	return forestas_home_cards_band( 'trails', forestas_home_activity_cards( forestas_home_lang() ) );
}

/** Sezione del catalogo di itinerari e cammini. */
function forestas_home_itineraries_html(): string {
	return forestas_home_cards_band( 'itineraries', forestas_home_itinerary_cards( forestas_home_lang() ) );
}

/**
 * Fasce e link della mappa delle aree (filter `wmwp_area_map_config` del plugin): le cinque fasce della tavola
 * (classi am-c0…am-c4, colori in assets/css/home.css) e i percorsi di un'area nella mappa interattiva con il suo
 * layer aperto (`?layer=`, forestas_mappa_url()).
 */
add_filter(
	'wmwp_area_map_config',
	function ( $config ): array {
		// I percorsi di un'area si aprono nella mappa interattiva, con il layer dell'area aperto (Rubens, 30/11)
		$map = forestas_page_url( 'mappa-interattiva' );
		return [
			'bands' => [
				[ 'min' => 0, 'max' => 0, 'class' => 'am-c0', 'label' => forestas_testo( 'nessun percorso', 'no routes' ) ],
				[ 'min' => 1, 'max' => 10, 'class' => 'am-c1', 'label' => '1–10' ],
				[ 'min' => 11, 'max' => 30, 'class' => 'am-c2', 'label' => '11–30' ],
				[ 'min' => 31, 'max' => 60, 'class' => 'am-c3', 'label' => '31–60' ],
				[ 'min' => 61, 'max' => null, 'class' => 'am-c4', 'label' => forestas_testo( 'oltre 60', 'over 60' ) ],
			],
			'link'         => fn( int $layer, string $lang ): ?string => '' !== $map ? add_query_arg( 'layer', $layer, $map ) : null,
			// Card ed elenco come la tavola (`.am-cat`, `.am-v-sx`, `.am-lh`)
			'card_tag'     => forestas_testo( 'Area territoriale', 'Territorial area' ),
			'count_detail' => fn( int $layer, ?int $count, string $lang ): string => forestas_home_area_count_detail( $layer, $count ),
			'list_help'    => forestas_testo( 'Numero di percorsi per area (sentieri del catasto e itinerari). Ogni area apre i suoi percorsi nella mappa interattiva.', 'Number of routes per area (register trails and itineraries). Each area opens its routes in the interactive map.' ),
		];
	}
);

/**
 * « · di cui N sentieri del catasto» dopo il numero di percorsi di un'area, come la card della tavola: i sentieri
 * (route-type-trail) del layer dai conteggi del plugin. '' se nessuno o se sono tutti i percorsi dell'area.
 *
 * @param array<string, mixed>|null $counts Conteggi del plugin; null = quelli della copia.
 */
function forestas_home_area_count_detail( int $layer, ?int $count, ?array $counts = null ): string {
	$counts = $counts ?? forestas_home_counts();
	$trails = (int) ( $counts['layer_terms'][ $layer ]['route-type']['route-type-trail'] ?? 0 );
	if ( $trails < 1 || $trails === $count ) {
		return '';
	}
	/* Numero dei sentieri dell'area */
	return sprintf( 1 === $trails ? forestas_testo( ' · di cui %s sentiero del catasto', ' · including %s register trail' ) : forestas_testo( ' · di cui %s sentieri del catasto', ' · including %s register trails' ), number_format_i18n( $trails ) );
}

/** Aree territoriali (oc:9005): la mappa delle aree del plugin sull'overlay scelto nella pagina Home. */
function forestas_home_areas_html(): string {
	if ( ! function_exists( 'wmwp_area_map' ) ) {
		return '';
	}
	$map = wmwp_area_map(
		array_filter(
			[
				'overlay' => forestas_home_option( 'area_overlay' ),
				'id'      => 'forestas-home-area-map',
				'heading' => 3,
			]
		)
	);
	return '' === $map ? '' : '<div class="forestas-home-areas sase-container">' . forestas_home_title( forestas_home_text( 'areas_title' ) ) . $map . '</div>';
}

/**
 * Mappa interattiva (oc:9005), come la tav. 1 (`.map-ban.mb-a`): anteprima della rete dentro il contenitore e, sopra,
 * la card a destra con il pulsante verso la pagina.
 */
function forestas_home_map_banner_html(): string {
	$url   = forestas_page_url( 'mappa-interattiva' );
	$image = (int) forestas_home_option( 'map_image' );
	// Immagine della libreria con le sue misure (srcset); senza, il ripiego di forestas_home_image_url()
	$img = $image ? wp_get_attachment_image( $image, 'full', false, [ 'alt' => '', 'loading' => 'lazy', 'class' => 'forestas-home-map__image' ] ) : '';
	if ( '' === $img ) {
		$img = sprintf( '<img class="forestas-home-map__image" src="%s" alt="" loading="lazy" width="1920" height="728">', esc_url( forestas_home_image_url( 'map_image', 'home-map-preview.jpg' ) ) );
	}
	return sprintf(
		'<div class="forestas-home-map sase-container">%1$s<div class="forestas-home-map__stage">%2$s<div class="forestas-home-map__card"><h3 class="forestas-home-map__title">%3$s</h3><p class="forestas-home-map__text">%4$s</p>%5$s</div></div></div>',
		forestas_home_title( forestas_home_text( 'map_title' ), 'forestas-home-title--map' ),
		$img,
		esc_html( forestas_home_text( 'map_box_title' ) ),
		esc_html( forestas_home_text( 'map_box_text' ) ),
		'' !== $url ? '<a class="forestas-pulsante" href="' . esc_url( $url ) . '">' . esc_html( forestas_home_text( 'map_button' ) ) . '</a>' : ''
	);
}

/** Quanti POI mostra la home, e quanti se ne possono scegliere nel riquadro. */
const FORESTAS_HOME_POI_LIMIT = 5;

/**
 * POI in evidenza scelti dalla redazione nel riquadro «Contenuti della home» della Home italiana (vale per tutte le
 * lingue), nell'ordine della home: id dello shard, salvati come «42,41,43».
 *
 * @return list<int>
 */
function forestas_home_poi_ids(): array {
	return array_values( array_filter( array_map( 'intval', explode( ',', forestas_home_option( 'poi_ids' ) ) ), fn( int $id ): bool => $id > 0 ) );
}

// Punti di interesse della home: prima quelli scelti dalla redazione nel riquadro, nell'ordine dato (Rubens, 30/11);
// i posti vuoti come Drupal (vista da_vedere_anteprima), i POI «Promosso alla pagina iniziale» dal più recente per
// data di creazione su Drupal, e senza la spunta nello shard i più recenti con immagine (plugin)
add_filter( 'wmwp_poi_copy_extra_fields', fn( array $fields ): array => array_values( array_unique( array_merge( $fields, [ 'forestas.created_at', 'forestas.promote' ] ) ) ) );
add_filter(
	'wmwp_poi_selections',
	fn( array $selections ): array => $selections + [
		'forestas_home' => [
			'pinned' => forestas_home_poi_ids(),
			'filter' => 'forestas.promote',
			'order'  => 'forestas.created_at',
			'limit'  => FORESTAS_HOME_POI_LIMIT,
			'image'  => 'fallback',
		],
	]
);

/** Punti di interesse (oc:9005): il primo a foto piena, gli altri quattro nella card del sito. */
function forestas_home_poi_html(): string {
	if ( ! function_exists( 'wmwp_poi_selection' ) ) {
		return '';
	}
	// Codice WPML della lingua («en-us»): il plugin lo usa per l'indirizzo del dettaglio
	$lang = forestas_home_wpml_lang();
	// Selezioni scritte prima che il child dichiarasse la sua: il plugin le ricalcola da solo alla prima lettura
	$pois = wmwp_poi_selection( 'forestas_home', $lang );
	if ( ! $pois ) {
		return '';
	}
	// Come la tavola (`.ucg--poi`): card unica, la prima in evidenza (foto piena, estratto), le altre con foto, etichetta
	// (la categoria del POI) e titolo; sotto, il pulsante verso la pagina dei punti di interesse
	$items = '';
	foreach ( array_values( $pois ) as $i => $poi ) {
		$featured  = 0 === $i;
		$type      = (string) ( $poi['type'] ?? '' );
		// Un POI scelto senza traduzione ha nome ed estratto in italiano: lo dice `lang` (name_lang del plugin)
		$text_lang = null !== ( $poi['name_lang'] ?? null ) ? ' lang="' . esc_attr( $poi['name_lang'] ) . '"' : '';
		$items    .= sprintf(
			'<li class="forestas-home-poi__item%1$s"><article class="forestas-card forestas-card--poi%2$s"><div class="forestas-card__media%3$s">%4$s</div><div class="forestas-card__testo">%5$s<h3 class="forestas-card__titolo"%9$s><a href="%6$s">%7$s</a></h3>%8$s</div></article></li>',
			$featured ? ' forestas-home-poi__item--featured' : '',
			$featured ? ' forestas-card--evidenza' : '',
			! empty( $poi['image'] ) ? '' : ' forestas-card__media--segnaposto',
			! empty( $poi['image'] ) ? '<img src="' . esc_url( $poi['image'] ) . '" alt="" loading="lazy">' : '',
			'' !== $type ? '<span class="forestas-card__tag"' . ( null !== ( $poi['type_lang'] ?? null ) ? ' lang="' . esc_attr( $poi['type_lang'] ) . '"' : '' ) . '>' . esc_html( $type ) . '</span>' : '',
			esc_url( $poi['url'] ),
			esc_html( $poi['name'] ),
			$featured && '' !== $poi['excerpt'] ? '<p class="forestas-card__estratto"' . $text_lang . '>' . esc_html( $poi['excerpt'] ) . '</p>' : '',
			$text_lang
		);
	}
	$page   = forestas_page_url( 'da-vedere' );
	$button = '' !== $page ? '<p class="forestas-home-poi__more"><a class="forestas-pulsante" href="' . esc_url( $page ) . '">' . esc_html( forestas_home_text( 'poi_button' ) ) . '</a></p>' : '';
	return '<div class="forestas-home-poi sase-container">' . forestas_home_title( forestas_home_text( 'poi_title' ), 'forestas-home-title--poi' ) . '<ul class="forestas-home-poi__list">' . $items . '</ul>' . $button . '</div>';
}

/**
 * Card di un ultimo contenuto con l'etichetta della tavola (`.uc-tag` della tav. 1): in home i tipi sono mescolati, e
 * l'etichetta dice il tipo. News: «News · tipologia»; «da sapere»: «Da sapere», con le tipologie al posto della data;
 * evento: «Evento», come la card del sito.
 */
function forestas_home_latest_card( int $id ): string {
	$type = get_post_type( $id );
	if ( 'evento' === $type ) {
		return forestas_card( $id, 'evento', 3 );
	}
	if ( 'da_sapere' === $type ) {
		return forestas_card( $id, 'immagine', 3, esc_html( forestas_testo( 'Da sapere', 'Good to know' ) ), forestas_nomi_termini( forestas_da_sapere_tipologie( $id ), ', ' ) );
	}
	$category = forestas_nomi_termini( array_filter( [ forestas_news_tipologia( $id ) ] ), '' );
	return forestas_card( $id, 'immagine', 3, esc_html( forestas_testo( 'News', 'News' ) ) . ( '' !== $category ? ' · ' . $category : '' ) );
}

/**
 * I contenuti più recenti di un tipo, come negli elenchi del sito (forestas_griglia_query()): le news solo nella
 * categoria News, gli eventi per data di inizio con forestas_ordine_eventi (un evento senza data resta e va in fondo),
 * news e «da sapere» per data di pubblicazione; a parità, l'id più alto. Escluse le id date.
 *
 * @param list<int> $exclude Id da escludere.
 * @return list<int>
 */
function forestas_home_latest_of( string $type, array $exclude, int $how_many = 1 ): array {
	$args = [
		'post_type'        => $type,
		'post_status'      => 'publish',
		'numberposts'      => $how_many,
		'fields'           => 'ids',
		'post__not_in'     => $exclude,
		'suppress_filters' => false,
		'orderby'          => [ 'date' => 'DESC', 'ID' => 'DESC' ],
	];
	if ( 'post' === $type ) {
		$args['category_name'] = FORESTAS_NEWS_CATEGORIA;
	} elseif ( 'evento' === $type ) {
		$args['forestas_ordine_eventi'] = true;
	}
	return array_map( 'intval', get_posts( $args ) );
}

/**
 * I più recenti per data di pubblicazione fra le id date, a parità l'id più alto.
 *
 * @param list<int> $ids Id candidati.
 * @return list<int>
 */
function forestas_home_newest_first( array $ids, int $how_many ): array {
	usort( $ids, fn( int $a, int $b ): int => [ get_post_field( 'post_date', $b ), $b ] <=> [ get_post_field( 'post_date', $a ), $a ] );
	return array_slice( $ids, 0, $how_many );
}

/**
 * Ultimi contenuti (oc:9005): l'evento con la data di inizio più recente (futuri compresi, come l'elenco degli eventi),
 * la news e il «da sapere» più recenti, e il più recente fra news e «da sapere» rimasti. Un evento non concorre alla
 * quarta card: la sua data è quando accade, non quando è stato pubblicato. Con la scelta «I quattro più recenti» del
 * riquadro della home, invece, i quattro pubblicati per ultimi fra i tre tipi. News ed eventi come negli elenchi
 * (forestas_home_latest_of()).
 *
 * @return list<int>
 */
function forestas_home_latest_ids(): array {
	// Scelta della redazione nel riquadro della Home italiana (vale per tutte le lingue): i quattro pubblicati per ultimi
	// fra news, «da sapere» ed eventi, ognuno con la sua data di pubblicazione
	if ( 'latest' === forestas_home_option( 'latest_mode' ) ) {
		// Qui anche gli eventi per data di pubblicazione: la scelta è «pubblicati per ultimi»
		$events = array_map( 'intval', get_posts( [ 'post_type' => 'evento', 'post_status' => 'publish', 'numberposts' => 4, 'fields' => 'ids', 'suppress_filters' => false, 'orderby' => [ 'date' => 'DESC', 'ID' => 'DESC' ] ] ) );
		return forestas_home_newest_first( array_merge( forestas_home_latest_of( 'post', [], 4 ), forestas_home_latest_of( 'da_sapere', [], 4 ), $events ), 4 );
	}
	$event = forestas_home_latest_of( 'evento', [] )[0] ?? 0;
	$news  = forestas_home_latest_of( 'post', [] )[0] ?? 0;
	$know  = forestas_home_latest_of( 'da_sapere', [] )[0] ?? 0;
	$ids   = array_values( array_filter( [ $news, $know, $event ] ) );
	$extra = forestas_home_newest_first( array_merge( forestas_home_latest_of( 'post', $ids ?: [ 0 ] ), forestas_home_latest_of( 'da_sapere', $ids ?: [ 0 ] ) ), 1 )[0] ?? 0;
	return array_values( array_filter( [ $news, $know, $event, $extra ] ) );
}

/** Ultimi contenuti in evidenza: quattro card e i tre link alle sezioni. */
function forestas_home_latest_html(): string {
	$ids = forestas_home_latest_ids();
	if ( ! $ids ) {
		return '';
	}
	$cards = '';
	foreach ( $ids as $id ) {
		$cards .= '<li class="forestas-home-latest__item">' . forestas_home_latest_card( $id ) . '</li>';
	}
	// Tre pulsanti secondari, come la tavola (`.ev-links`)
	$links = '';
	foreach ( [ [ 'news', 'latest_news' ], [ 'da-sapere', 'latest_know' ], [ 'eventi', 'latest_events' ] ] as [ $page, $key ] ) {
		$url = forestas_page_url( $page );
		if ( '' !== $url ) {
			$links .= '<a class="forestas-pulsante" href="' . esc_url( $url ) . '">' . esc_html( forestas_home_text( $key ) ) . '</a>';
		}
	}
	return '<div class="forestas-home-latest sase-container">' . forestas_home_title( forestas_home_text( 'latest_title' ), 'forestas-home-title--latest' ) . '<ul class="forestas-home-latest__list">' . $cards . '</ul>' . ( '' !== $links ? '<p class="forestas-home-latest__links">' . $links . '</p>' : '' ) . '</div>';
}

/** Stile e script della home, solo sulla front page: Slick del child (come la galleria), poi gli stili della home. */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_front_page() ) {
			return;
		}
		$base     = get_stylesheet_directory_uri() . '/assets/';
		$version = forestas_versione();
		wp_enqueue_style( 'slick', $base . 'vendor/slick/slick.css', [], '1.8.1' );
		wp_enqueue_style( 'forestas-home-slider', $base . 'css/home-slider.css', [ 'slick' ], $version );
		wp_enqueue_style( 'forestas-home', $base . 'css/home.css', [ 'forestas-home-slider' ], $version );
		wp_enqueue_script( 'slick', $base . 'vendor/slick/slick.min.js', [ 'jquery' ], '1.8.1', true );
		wp_enqueue_script( 'forestas-home-slider', $base . 'js/home-slider.js', [ 'slick' ], $version, true );
		wp_enqueue_script( 'forestas-home-notices', $base . 'js/home-notices.js', [], $version, true );
		wp_enqueue_script( 'forestas-home-carousels', $base . 'js/home-carousels.js', [ 'slick' ], $version, true );
	},
	20
);

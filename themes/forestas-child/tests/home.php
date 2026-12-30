<?php
/**
 * Test (oc:9005): home del sito. Testi del riquadro «Contenuti della home» (un campo vuoto dà il testo della tavola
 * nella lingua, uno scritto vince), riquadro solo sulla front page e sulla sua traduzione, shortcode [forestas_home]
 * che non va in errore con il plugin vecchio.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/home.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette meta e lingua com'erano.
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

foreach ( [ 'forestas_home_defaults', 'forestas_home_text', 'forestas_home_option', 'forestas_home_is_home_page', 'forestas_home_render', 'forestas_home_slider_html', 'forestas_home_slides', 'forestas_home_notices_html', 'forestas_home_search_html', 'forestas_network_group', 'forestas_home_activity_cards', 'forestas_home_map_banner_html', 'forestas_home_latest_ids' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$front = (int) get_option( 'page_on_front' );
$meta  = FORESTAS_HOME_META_PREFIX . 'search_label';
// Tutti i campi della home com'erano prima del test: ogni salvataggio di prova cancella quelli che non nomina (oc:9213)
$home_fields = fn(): array => array_filter( get_post_meta( $front ), fn( string $key ): bool => str_starts_with( $key, FORESTAS_HOME_META_PREFIX ), ARRAY_FILTER_USE_KEY );
$home_before = $home_fields();
register_shutdown_function(
	function () use ( $front, $home_fields, $home_before ) {
		foreach ( array_keys( $home_fields() + $home_before ) as $key ) {
			isset( $home_before[ $key ][0] ) ? update_post_meta( $front, $key, wp_slash( maybe_unserialize( $home_before[ $key ][0] ) ) ) : delete_post_meta( $front, $key );
		}
	}
);
$saved = get_post_meta( $front, $meta, true );
// Copia del config.json: i test dei caroselli (oc:9091) la cambiano con una HOME di prova
$saved_app_config = get_option( WMWP_APP_CONFIG_OPTION, null );
$restore          = function () use ( $front, $meta, $saved, $saved_app_config ) {
	do_action( 'wpml_switch_language', 'it' );
	'' === $saved ? delete_post_meta( $front, $meta ) : update_post_meta( $front, $meta, $saved );
	null === $saved_app_config ? delete_option( WMWP_APP_CONFIG_OPTION ) : update_option( WMWP_APP_CONFIG_OPTION, $saved_app_config, false );
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Testi predefiniti: quelli della tavola, in tutte e due le lingue, per ogni chiave
foreach ( forestas_home_defaults() as $key => $texts ) {
	$check( '' !== ( $texts['it'] ?? '' ) && '' !== ( $texts['en'] ?? '' ), "testo predefinito {$key} in italiano e in inglese" );
}
do_action( 'wpml_switch_language', 'it' );
delete_post_meta( $front, $meta );
$check( 'Cerca un percorso' === forestas_home_text( 'search_label' ), 'campo vuoto: testo della tavola in italiano (' . forestas_home_text( 'search_label' ) . ')' );
update_post_meta( $front, $meta, 'Trova il tuo sentiero' );
$check( 'Trova il tuo sentiero' === forestas_home_text( 'search_label' ), 'campo scritto dalla redazione' );
update_post_meta( $front, $meta, '   ' );
$check( 'Cerca un percorso' === forestas_home_text( 'search_label' ), 'campo di soli spazi: testo della tavola' );
do_action( 'wpml_switch_language', 'en-us' );
$en_front = (int) apply_filters( 'wpml_object_id', $front, 'page', false, 'en-us' );
if ( ! $en_front || $en_front === $front ) {
	$check( 'Search for a route' === forestas_home_text( 'search_label' ), 'senza Home inglese: testo inglese della tavola' );
} else {
	// Con la Home inglese i testi vengono da lei (review oc:9005, B1): un testo scritto solo nella Home italiana non
	// esce su /en/, e uno scritto nella Home inglese sì
	$saved_en = get_post_meta( $en_front, $meta, true );
	$saved_it = get_post_meta( $front, $meta, true );
	update_post_meta( $front, $meta, 'Trova il tuo sentiero' );
	delete_post_meta( $en_front, $meta );
	$en_empty = forestas_home_text( 'search_label' );
	update_post_meta( $en_front, $meta, 'Find your trail' );
	$en_written = forestas_home_text( 'search_label' );
	do_action( 'wpml_switch_language', 'it' );
	$it_written = forestas_home_text( 'search_label' );
	do_action( 'wpml_switch_language', 'en-us' );
	'' === $saved_en ? delete_post_meta( $en_front, $meta ) : update_post_meta( $en_front, $meta, $saved_en );
	update_post_meta( $front, $meta, $saved_it );
	$check( 'Search for a route' === $en_empty, 'testo italiano scritto, inglese vuoto: su /en/ il predefinito inglese (' . $en_empty . ')' );
	$check( 'Find your trail' === $en_written && 'Trova il tuo sentiero' === $it_written, 'testo della Home inglese su /en/, della Home italiana su /: ' . $en_written . ' / ' . $it_written );
}
do_action( 'wpml_switch_language', 'it' );

// Indirizzo di una pagina per chiave: una query per chiave e lingua, non una per chiamata (review oc:9005, C5)
if ( function_exists( 'forestas_page_url' ) ) {
	$first_url = forestas_page_url( 'news' );
	$queries   = $GLOBALS['wpdb']->num_queries;
	$again     = forestas_page_url( 'news' );
	$check( $first_url === $again && $queries === $GLOBALS['wpdb']->num_queries && forestas_search_url() === forestas_page_url( FORESTAS_SEARCH_PAGE_KEY ), 'indirizzo della pagina per chiave dalla cache, uguale per home e ricerca' );
	do_action( 'wpml_switch_language', 'en-us' );
	$en_url = forestas_page_url( 'news' );
	do_action( 'wpml_switch_language', 'it' );
	$check( '' === $first_url || $en_url !== $first_url, 'cache per lingua: ' . $en_url );
} else {
	$check( false, 'forestas_page_url() manca' );
}

// Titolo della pagina per lo screen reader, come Drupal: un <h1> nascosto alla vista con il titolo della pagina Home
// (Drupal: «Home», classe che nasconde il testo). Senza, chi naviga per titoli non trova il titolo della pagina
if ( function_exists( 'forestas_home_render' ) ) {
	$rendered = forestas_home_render();
	$check( 1 === substr_count( $rendered, '<h1' ) && 1 === preg_match( '#<h1 class="sase-accessible-hidden-text">' . preg_quote( esc_html( get_the_title( $front ) ), '#' ) . '</h1>#', $rendered ), 'un solo h1, nascosto alla vista, con il titolo della Home: ' . substr( $rendered, 0, 120 ) );
}

// Numero e parola delle card separati da uno spazio che non si comprime: la riga è un flex, e con uno spazio normale
// VoiceOver unisce le due parti e legge «140sentieri» (prova con VoiceOver in Safari del 30/11)
if ( function_exists( 'forestas_home_render' ) ) {
	$cards_html = forestas_home_render();
	$check( 0 === preg_match( '#<span class="sase-accessible-hidden-text"> #', $cards_html ) && 0 === preg_match( '#</b><span class="sase-accessible-hidden-text">[^&]#', $cards_html ), 'spazio fra numero e parola che non si comprime' );
}

// Riquadro solo sulla front page e sulla sua traduzione
$check( forestas_home_is_home_page( $front ), 'la front page ha il riquadro' );
$other = (int) ( get_posts( [ 'post_type' => 'page', 'numberposts' => 1, 'exclude' => [ $front ], 'fields' => 'ids', 'suppress_filters' => false ] )[0] ?? 0 );
$check( $other > 0 && ! forestas_home_is_home_page( $other ), 'un\'altra pagina non ha il riquadro' );

// Opzioni senza testo predefinito
$check( '' === forestas_home_option( 'area_overlay' ) || is_string( forestas_home_option( 'area_overlay' ) ), 'overlay delle aree come stringa' );

// Versione del plugin: le sezioni della home vogliono la 0.8.0, il resto del child resta con la 0.6.0
$check( function_exists( 'forestas_home_plugin_ready' ) && forestas_home_plugin_ready( '0.8.0' ) && ! forestas_home_plugin_ready( '0.7.0' ) && forestas_plugin_ready( '0.7.0' ), 'home dalla 0.8.0, il resto del child dalla 0.6.0' );

// Lo shortcode non va in errore, e mette le sezioni nell'ordine della tavola
$html = do_shortcode( '[forestas_home]' );
$check( false !== strpos( $html, 'forestas-home' ), 'shortcode della home' );

// Slider ([R4]): 0 slide → niente; 1 → ferma, senza pausa né numeri; più slide → pausa e link di salto
if ( function_exists( 'forestas_home_slider_html' ) && function_exists( 'forestas_home_slides' ) ) {
	$slide = fn( string $heading, string $section = 'trails', ?string $link = 'https://site.test/x/' ): array => [
		'heading'   => $heading,
		'text'      => '<p>Testo</p>',
		'image'     => 'https://site.test/img.jpg',
		'link_url'  => $link,
		'link_text' => 'Scopri',
		'section'   => $section,
	];
	$check( '' === forestas_home_slider_html( [] ), 'nessuna slide: nessuno slider' );
	$single = forestas_home_slider_html( [ $slide( 'Una' ) ] );
	$check( false !== strpos( $single, 'is-single' ) && false === strpos( $single, 'sase-slick-pause' ), 'una slide: ferma, senza pausa' );
	$many = forestas_home_slider_html( [ $slide( 'Le <alte> vie' ), $slide( 'Itinerari', 'itineraries', null ) ] );
	$check( 2 === substr_count( $many, 'sase-hero--slide' ) && false !== strpos( $many, 'sase-slick-pause' ), 'due slide con il pulsante pausa' );
	$check( false !== strpos( $many, 'sase-skip-to-next-section-link' ) && false !== strpos( $many, 'Salta lo slider' ), 'link per saltare lo slider' );
	$check( false !== strpos( $many, 'is-section-pathway' ) && false !== strpos( $many, 'is-section-itineraries' ), 'colore della categoria dalla sezione' );
	$check( false !== strpos( $many, 'Le &lt;alte&gt; vie' ), 'titolo come testo' );
	$check( 1 === substr_count( $many, 'class="forestas-pulsante"' ), 'pulsante solo dove c\'è il link' );
	// Pulsante chiaro come nel wireframe (a.act.sase-btn-inv della tav. 1): fondo bianco, non il nero trasparente di Drupal
	// Pulsante secondario unico del sito (.forestas-pulsante, style.css), come gli altri della home e dei dettagli
	$check( false !== strpos( $many, 'class="forestas-pulsante"' ) && false === strpos( $many, 'sase-btn' ), 'pulsante della slide: il pulsante secondario del sito' );
	$check( false !== strpos( $many, 'aria-live="off"' ), 'nessun annuncio a ogni cambio di slide' );

	// Testo della slide al massimo a 150 caratteri, tagliato sull'ultima parola intera con «…» (oc:9201, R2)
	$check( function_exists( 'forestas_home_slide_excerpt' ) && function_exists( 'forestas_home_slide_text_length' ), 'funzioni del taglio del testo della slide' );
	if ( function_exists( 'forestas_home_slide_excerpt' ) && function_exists( 'forestas_home_slide_text_length' ) ) {
		$check( '<p>Testo</p>' === forestas_home_slide_excerpt( '<p>Testo</p>' ), 'testo corto: intero e uguale' );
		$exact = '<p>' . str_repeat( 'abcd ', 29 ) . 'abcd</p>'; // 149 caratteri
		$check( $exact === forestas_home_slide_excerpt( $exact ), 'testo di 149 caratteri: intero' );
		$check( 1 === forestas_home_slide_text_length( '<p>&amp;</p>' ) && 3 === forestas_home_slide_text_length( "<p>a&nbsp;\n b</p>" ), 'un\'entità conta un carattere, spazi uniti' );
		$check( 3 === forestas_home_slide_text_length( '<p>a</p><p>b</p>' ), 'due paragrafi: separati da uno spazio' );
		// La slide «Le alte vie della Sardegna» di Drupal (555 caratteri): esce come nel prototipo provato il 21/12
		$alte_vie = '<p>Pur senza cime particolarmente elevate, la Sardegna offre all\'escursionista suggestivi itinerari <em><strong>oltre quota 1000 metri</strong></em>: si tratta di sentieri impegnativi, lungo crinali impervi e attraverso le aree più selvagge dell\'Isola. Dove il panorama può cambiare drasticamente sui due versanti di una montagna.&nbsp;L\'orografia, la geologia e lo storico <em>isolamento</em> rendono queste vette ricche di <em><strong>wilderness</strong></em>: con un po’ di fortuna potrai osservare mufloni e rapaci, scoprire lungo il percorso i ruderi di antichi villaggi, vecchi ovili e punti panoramici sorprendenti...</p>';
		$cut      = forestas_home_slide_excerpt( $alte_vie );
		$check( '<p>Pur senza cime particolarmente elevate, la Sardegna offre all\'escursionista suggestivi itinerari <em><strong>oltre quota 1000 metri</strong></em>: si tratta di sentieri…</p>' === $cut, 'slide delle alte vie come nel prototipo: ' . $cut );
		// Taglio dentro il grassetto: tag chiusi, «…» dentro, nessuna parola spezzata
		$bold     = '<p>' . str_repeat( 'parola ', 18 ) . '<strong>' . str_repeat( 'grassetto ', 10 ) . '</strong> fine.</p>';
		$cut_bold = forestas_home_slide_excerpt( $bold );
		$visible  = forestas_home_slide_text_length( $cut_bold );
		$check( $visible <= 151 && '…</strong></p>' === substr( $cut_bold, -strlen( '…</strong></p>' ) ) && substr_count( $cut_bold, '<strong>' ) === substr_count( $cut_bold, '</strong>' ), 'taglio nel grassetto: ' . $cut_bold );
		$check( 1 === preg_match( '/ grassetto…</u', $cut_bold ), 'taglio sull\'ultima parola intera: ' . $cut_bold );
		// Testo lungo con un link e un&amp;: il link resta, l'entità resta un'entità
		$link     = '<p>Rischi &amp; ' . str_repeat( 'sentiero ', 20 ) . '<a href="https://site.test/x/" target="_blank">vedi la pagina</a></p>';
		$cut_link = forestas_home_slide_excerpt( $link );
		$check( 0 === strpos( $cut_link, '<p>Rischi &amp; sentiero' ) && forestas_home_slide_text_length( $cut_link ) <= 151, 'entità nel testo tagliato: ' . $cut_link );
		$long_slide = $slide( 'Lunga' );
		$long_slide['text'] = $alte_vie;
		$check( false !== strpos( forestas_home_slider_html( [ $long_slide ] ), '<div class="sase-hero__subtitle"><p>Pur senza cime particolarmente elevate, la Sardegna offre all\'escursionista suggestivi itinerari <em><strong>oltre quota 1000 metri</strong></em>: si tratta di sentieri…</p></div>' ), 'lo slider stampa il testo tagliato' );
	}

	// Titolo della slide su una riga su desktop e al massimo due su telefono: FORESTAS_SLIDE_TITLE_MAX caratteri, tagliato
	// sull'ultima parola intera con «…» (oc:9201)
	$check( function_exists( 'forestas_home_slide_title' ) && defined( 'FORESTAS_SLIDE_TITLE_MAX' ) && 45 === FORESTAS_SLIDE_TITLE_MAX, 'funzione del taglio del titolo, 45 caratteri' );
	if ( function_exists( 'forestas_home_slide_title' ) && defined( 'FORESTAS_SLIDE_TITLE_MAX' ) ) {
		$check( 'Le alte vie della Sardegna' === forestas_home_slide_title( 'Le alte vie della Sardegna' ), 'titolo corto: intero' );
		$check( 'Tutto sulla RES: le risposte alla domande più…' === forestas_home_slide_title( 'Tutto sulla RES: le risposte alla domande più frequenti (FAQ)' ), 'titolo lungo tagliato sull\'ultima parola' );
		$check( 'All you need to know about Sardinian Trail…' === forestas_home_slide_title( 'All you need to know about Sardinian Trail Network (RES)' ), 'titolo inglese tagliato' );
		$check( 'L’alta via' === forestas_home_slide_title( 'L&#8217;alta via' ) && 1 === mb_strlen( forestas_home_slide_title( '&amp;' ) ), 'entità del titolo: un carattere' );
		$check( 'Monte, valle e costa…' === forestas_home_slide_title( 'Monte, valle e costa, poi altro', 21 ), 'punteggiatura prima di «…» tolta' );
		$long_title            = $slide( 'Tutto sulla RES: le risposte alla domande più frequenti (FAQ)' );
		$long_title['heading'] = 'Tutto sulla RES: le risposte alla domande più frequenti (FAQ)';
		$check( false !== strpos( forestas_home_slider_html( [ $long_title ] ), '<span class="sase-hero__title-value">Tutto sulla RES: le risposte alla domande più…</span>' ), 'lo slider stampa il titolo tagliato' );
	}

	// Slide della redazione: nascosta se non spuntata, ordine per «Ordine»
	$hidden  = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'publish', 'post_title' => 'Prova nascosta 9005', 'menu_order' => -100 ] );
	$visible = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'publish', 'post_title' => 'Prova visibile 9005', 'menu_order' => -99 ] );
	foreach ( [ $hidden => '0', $visible => '1' ] as $id => $flag ) {
		update_post_meta( $id, FORESTAS_META_SLIDE_HEADING, 'Prova 9005 ' . $flag );
		update_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, $flag );
		update_post_meta( $id, '_thumbnail_id', 1 ); // senza foto la home non la mostra (oc:9212)
		do_action( 'wpml_set_element_language_details', [ 'element_id' => $id, 'element_type' => 'post_slide', 'trid' => false, 'language_code' => 'it' ] );
	}
	$slides = forestas_home_slides( 'it' );
	wp_delete_post( $hidden, true );
	wp_delete_post( $visible, true );
	$headings = array_column( $slides, 'heading' );
	$check( 'Prova 9005 1' === ( $headings[0] ?? null ) && ! in_array( 'Prova 9005 0', $headings, true ), 'slide non spuntata esclusa, ordine per «Ordine»: ' . wp_json_encode( $headings ) );
}

// Avvisi ([R5]) e ricerca ([R6])
if ( function_exists( 'forestas_home_notices_html' ) && function_exists( 'forestas_home_search_html' ) ) {
	$saved_notices = get_transient( FORESTAS_NOTICES_TRANSIENT );
	set_transient( FORESTAS_NOTICES_TRANSIENT, [ 'ok' => true, 'items' => [] ], 60 );
	$check( '' === forestas_home_notices_html(), 'nessun avviso: nessuna fascia' );
	set_transient(
		FORESTAS_NOTICES_TRANSIENT,
		[
			'ok'    => true,
			'items' => [
				[ 'track_id' => 1, 'ref' => 'G-502', 'name' => [ 'it' => 'Mejlogu' ], 'message' => [ 'it' => 'Interrotto' ], 'published_at' => '2026-04-30' ],
				[ 'track_id' => 2, 'ref' => 'T 521', 'name' => [ 'it' => 'Is <Muralleddas>' ], 'message' => [ 'it' => 'Non percorribile' ], 'published_at' => null ],
			],
		],
		60
	);
	$notices = forestas_home_notices_html();
	false === $saved_notices ? delete_transient( FORESTAS_NOTICES_TRANSIENT ) : set_transient( FORESTAS_NOTICES_TRANSIENT, $saved_notices, 60 );
	$check( 2 === substr_count( $notices, 'forestas-home-notices__item' ) && false !== strpos( $notices, '1 di 2' ), 'due avvisi con il contatore: ' . substr( $notices, 0, 200 ) );
	$check( false !== strpos( $notices, 'forestas-home-notices__pause' ) && false !== strpos( $notices, '/avvisi/' ), 'pausa e link a tutti gli avvisi' );
	$check( false !== strpos( $notices, 'Is &lt;Muralleddas&gt;' ), 'nome dell\'avviso come testo' );
	// Sigla e nome come la pagina /avvisi: «G-502 · Mejlogu» (review interna di oc:9005, C12)
	$check( false !== strpos( $notices, 'G-502' . forestas_separatore_html() . 'Mejlogu' ) && false === strpos( $notices, 'Mejlogu (G-502)' ), 'avviso con «sigla · nome» come /avvisi' );
	$search = forestas_home_search_html();
	$check( false !== strpos( $search, 'role="search"' ) && false !== strpos( $search, 'name="q"' ), 'modulo di ricerca con il parametro della ricerca unica' );
	$check( 1 === preg_match( '/<label for="([^"]+)"[^>]*>.*Cerca un percorso.*<input[^>]+id="\\1"/s', $search ), 'etichetta legata al campo' );
}

// Stato della rete: un colore per percorso, per fascia di percorribilità della delibera (oc:9076): rosso 0–1, giallo
// 2–3, verde 4–5; senza percorribilità (o fuori scala) in nessun gruppo, anche se ha un accatastamento
if ( function_exists( 'forestas_network_group' ) ) {
	$term  = fn( string $family, string $id ): array => [ $family => [ [ 'identifier' => $id ] ] ];
	$cases = [
		[ 'red', $term( 'walkability-status', 'walkability-status-0' ) ],
		[ 'red', $term( 'walkability-status', 'walkability-status-1' ) ],
		[ 'yellow', $term( 'walkability-status', 'walkability-status-2' ) ],
		[ 'yellow', $term( 'walkability-status', 'walkability-status-3' ) ],
		[ 'green', array_merge( $term( 'walkability-status', 'walkability-status-5' ), $term( 'validation-status', 'validation-status-0' ) ) ],
		[ null, $term( 'validation-status', 'validation-status-6' ) ],
		[ null, $term( 'walkability-status', 'walkability-status-9' ) ],
	];
	foreach ( $cases as [ $expected, $terms ] ) {
		$got = forestas_network_group( [ 'terms' => $terms ] );
		$check( $expected === $got, 'semaforo ' . wp_json_encode( $terms ) . ': ' . wp_json_encode( $got ) );
	}
	$network = forestas_home_network_html();
	$counts  = wmwp_tracks_counts();
	// Niente riga «Dati del catasto al»: la data era quella dell'ultima copia di WordPress, non di un aggiornamento del
	// catasto, e lo shard non pubblica quando i dati cambiano (Rubens, 30/11: «togli quella stringa»)
	$check( null === $counts || ( false !== strpos( $network, '>Percorribili</span>' ) && false !== strpos( $network, 'In verifica o in manutenzione' ) && false !== strpos( $network, 'Non percorribili o non verificati' ) && false === strpos( $network, 'Dati del catasto' ) && false === strpos( $network, 'forestas-home-network__date' ) ), 'stato della rete con le tre scritte nuove, senza la data' );
	// Regola con il nome nuovo: il plugin ricalcola i conteggi alla prima lettura (oc:9076)
	$check( null === $counts || isset( $counts['groups']['forestas_walkability_bands'] ), 'conteggi con la regola nuova' );
	$check( null === $counts || false !== strpos( $network, '<b>' . number_format_i18n( array_sum( (array) ( $counts['groups']['forestas_walkability_bands'] ?? [] ) ) ) . '&nbsp;</b> <span>percorsi a catasto' ), 'totale = somma dei tre colori, staccato dalla scritta per lo screen reader' );
	// Come la tavola (`.band .st`): il pallino sta nell'etichetta, non accanto al numero
	$check( null === $counts || false !== strpos( $network, '<span><span class="forestas-home-network__dot" aria-hidden="true"></span>Non percorribili o non verificati</span>' ), 'pallino nell\'etichetta del semaforo' );
}

// Catasto e catalogo dai box horizontal_scroll della HOME (oc:9091): quali card, in che ordine, con che nome e che
// immagine lo dice il box, come nelle app; etichetta, icona, numero, km e link si calcolano come prima. La copia del
// config.json è quella vera con una HOME di prova, rimessa com'era dal $restore
if ( function_exists( 'wmwp_app_home_scroll' ) && null !== wmwp_tracks_counts() && null !== wmwp_app_config() ) {
	$counts    = wmwp_tracks_counts();
	$by_kind   = (array) ( $counts['by_kind'] ?? [] );
	$itin_ids  = array_map( 'strval', array_keys( array_filter( (array) ( $by_kind['route-type-itinerary']['terms']['itinerary-type'] ?? [] ) ) ) );
	$walk_only = array_values( array_diff( array_map( 'strval', array_keys( array_filter( (array) ( $by_kind['route-type-walk']['terms']['itinerary-type'] ?? [] ) ) ) ), $itin_ids ) );
	$box_items = array_merge( array_reverse( $itin_ids ), array_slice( $walk_only, 0, 1 ) );
	// Il ripiego sul nome del filtro si prova con un'attività che il filtro della copia ha davvero (la copia locale può
	// averne una sola)
	$in_filter = 'horse';
	foreach ( (array) ( $saved_app_config['config']['MAP']['filters']['activities']['options'] ?? [] ) as $option ) {
		$option_id = (string) ( $option['identifier'] ?? '' );
		if ( ! in_array( $option_id, [ '', 'mtb', 'no-tracks-activity' ], true ) ) {
			$in_filter = $option_id;
			break;
		}
	}
	$test_home = [
		[
			'box_type'  => 'horizontal_scroll',
			'item_type' => 'activities',
			'items'     => [
				[ 'res' => 'mtb', 'title' => [ 'it' => 'Bici di prova', 'en' => 'Test bike' ], 'image_url' => 'https://example.test/mtb.jpg' ],
				[ 'res' => $in_filter, 'title' => [ 'it' => '' ], 'image_url' => '' ],
				[ 'res' => 'no-tracks-activity', 'title' => [ 'it' => 'Senza percorsi' ], 'image_url' => '' ],
			],
		],
		[
			'box_type'  => 'horizontal_scroll',
			'item_type' => 'itinerary-type',
			'items'     => array_map( fn( string $id ): array => [ 'res' => $id, 'title' => [ 'it' => 'Tipo ' . $id ], 'image_url' => '' ], $box_items ),
		],
	];
	// Icona della card = icona del termine nel filtro del config.json con il nome dell'`item_type` del box, come nell'app:
	// il box non ne ha una, e le tracce dello shard possono averla vuota (dev, 02/12: 5 attività su 7). Un termine senza
	// icona nel filtro prende quella delle tracce, come prima. Il filtro `itinerary-type` lo shard oggi non lo scrive: il
	// catalogo mostra le icone quando ci sarà
	$test_options = [ [ 'identifier' => 'mtb', 'icon_name' => 'txn-test-mtb' ] ];
	foreach ( (array) ( $saved_app_config['config']['MAP']['filters']['activities']['options'] ?? [] ) as $option ) {
		if ( is_array( $option ) && 'mtb' !== ( $option['identifier'] ?? '' ) ) {
			$test_options[] = $in_filter === ( $option['identifier'] ?? '' ) ? array_diff_key( $option, [ 'icon_name' => true ] ) : $option;
		}
	}
	$with_home = function ( array $home ) use ( $saved_app_config, $test_options ) {
		$config         = (array) ( $saved_app_config['config'] ?? [] );
		$config['HOME'] = $home;
		if ( isset( $config['MAP']['filters']['activities'] ) ) {
			$config['MAP']['filters']['activities']['options'] = $test_options;
		}
		if ( isset( $home[1]['items'][0]['res'] ) ) {
			$config['MAP']['filters']['itinerary-type'] = [ 'type' => 'select', 'options' => [ [ 'identifier' => $home[1]['items'][0]['res'], 'icon_name' => 'txn-test-itinerary' ] ] ];
		}
		update_option( WMWP_APP_CONFIG_OPTION, array_merge( (array) $saved_app_config, [ 'config' => $config ] ), false );
	};
	$with_home( $test_home );

	$activities = forestas_home_activity_cards( 'it' );
	$by_id      = array_column( $activities, null, 'id' );
	$check( [ 'mtb', $in_filter, 'no-tracks-activity' ] === array_column( $activities, 'id' ), 'card del catasto: tutti gli elementi del box, nel suo ordine: ' . wp_json_encode( array_column( $activities, 'id' ) ) );
	$mtb = $by_id['mtb'] ?? [];
	$check(
		'Bici di prova' === ( $mtb['name'] ?? '' ) && array_key_exists( 'name_lang', $mtb ) && null === $mtb['name_lang'] && 'https://example.test/mtb.jpg' === ( $mtb['image'] ?? '' )
		&& (int) ( $by_kind['route-type-trail']['activities']['mtb'] ?? 0 ) === ( $mtb['count'] ?? -1 ) && 'route-type-trail' === ( $mtb['route_type'] ?? '' )
		&& false !== strpos( (string) ( $mtb['url'] ?? '' ), 'activity=mtb' ),
		'nome e immagine dal box, il resto come prima: ' . wp_json_encode( $mtb )
	);
	$check( 'txn-test-mtb' === ( $mtb['icon'] ?? null ), 'icona dal termine del filtro Attività del config.json: ' . wp_json_encode( $mtb['icon'] ?? null ) );
	$check( 'Test bike' === ( forestas_home_activity_cards( 'en' )[0]['name'] ?? '' ), 'titolo nella lingua della pagina' );
	$horse = $by_id[ $in_filter ] ?? [];
	$check( '' !== ( $horse['name'] ?? '' ) && $in_filter !== $horse['name'] && '' === ( $horse['image'] ?? 'x' ), 'titolo vuoto: il nome del filtro: ' . wp_json_encode( $horse ) );
	$check( (string) ( $counts['icons'][ $in_filter ] ?? '' ) === ( $horse['icon'] ?? null ), 'termine senza icona nel filtro: l\'icona delle tracce: ' . wp_json_encode( $horse['icon'] ?? null ) );
	$none = $by_id['no-tracks-activity'] ?? [];
	$check( 0 === ( $none['count'] ?? -1 ) && 0.0 === ( $none['km'] ?? -1.0 ), 'anche senza percorsi: ' . wp_json_encode( $none ) );
	$check( ! defined( 'FORESTAS_HOME_FAKE_KM' ), 'nessun valore finto dei km nel codice' );

	$itineraries = forestas_home_itinerary_cards( 'it' );
	$check( 'txn-test-itinerary' === ( $itineraries[0]['icon'] ?? null ), 'icona del catalogo dal filtro itinerary-type del config.json, quando c\'è: ' . wp_json_encode( $itineraries[0]['icon'] ?? null ) );
	$check( $box_items === array_column( $itineraries, 'id' ) && ! in_array( 'route-type-walk', array_column( $itineraries, 'id' ), true ), 'catalogo dal box, senza la card dei cammini: ' . wp_json_encode( array_column( $itineraries, 'id' ) ) );
	foreach ( $itineraries as $card ) {
		$walk  = in_array( $card['id'], $walk_only, true );
		$kind  = $walk ? 'route-type-walk' : 'route-type-itinerary';
		$check(
			$kind === $card['route_type'] && false !== strpos( $card['url'], $walk ? '/cammini/' : '/itinerari/' ) && false !== strpos( $card['url'], 'itinerary-type=' . $card['id'] )
			&& (int) ( $by_kind[ $kind ]['terms']['itinerary-type'][ $card['id'] ] ?? 0 ) === $card['count'] && 'Tipo ' . $card['id'] === $card['name'],
			'numero e link come prima: ' . wp_json_encode( $card )
		);
	}

	// Il package scrive nel box il nome italiano anche come inglese quando il termine non ha l'inglese: sulla pagina
	// inglese quel nome resta italiano e porta lang="it", come prima con il nome del termine (WCAG 3.1.2)
	$copied = forestas_home_card_name( [ 'it' => 'Vie della Transumanza', 'en' => 'Vie della Transumanza' ], 'en', [ 'text' => 'Vie della Transumanza', 'lang' => 'it' ], 'itinerary-type-transhumance' );
	$check( [ 'text' => 'Vie della Transumanza', 'lang' => 'it' ] === $copied, 'nome italiano copiato come inglese: lang="it": ' . wp_json_encode( $copied ) );
	$same = forestas_home_card_name( [ 'it' => 'Mountain Bike', 'en' => 'Mountain Bike' ], 'en', [ 'text' => 'Mountain Bike', 'lang' => null ], 'mtb' );
	$check( [ 'text' => 'Mountain Bike', 'lang' => null ] === $same, 'nome uguale nelle due lingue con il termine tradotto: niente lang: ' . wp_json_encode( $same ) );
	$own = forestas_home_card_name( [ 'it' => 'Bici di prova', 'en' => 'Test bike' ], 'en', [ 'text' => 'Bici di prova', 'lang' => 'it' ], 'mtb' );
	$check( [ 'text' => 'Test bike', 'lang' => null ] === $own, 'titolo inglese vero: niente lang: ' . wp_json_encode( $own ) );
	$untranslated = '';
	foreach ( $box_items as $id ) {
		$term_names = (array) ( $counts['names']['itinerary-type'][ $id ] ?? [] );
		if ( '' !== (string) ( $term_names['it'] ?? '' ) && '' === (string) ( $term_names['en'] ?? '' ) ) {
			$untranslated = $id;
			break;
		}
	}
	if ( '' !== $untranslated ) {
		$it_name = (string) $counts['names']['itinerary-type'][ $untranslated ]['it'];
		$with_home( [ $test_home[0], [ 'box_type' => 'horizontal_scroll', 'item_type' => 'itinerary-type', 'items' => [ [ 'res' => $untranslated, 'title' => [ 'it' => $it_name, 'en' => $it_name ], 'image_url' => '' ] ] ] ] );
		$en_card = forestas_home_itinerary_cards( 'en' )[0] ?? [];
		$check( $it_name === ( $en_card['name'] ?? '' ) && 'it' === ( $en_card['name_lang'] ?? null ), 'catalogo in inglese, termine senza inglese: lang="it": ' . wp_json_encode( $en_card ) );
		$with_home( $test_home );
	}

	// Le due sezioni nella posizione di oggi (dopo la mappa, prima dei POI) con la testata di oggi
	$home     = forestas_home_render();
	$position = fn( string $name ): int => (int) strpos( $home, 'forestas-home__section--' . $name );
	$check( $position( 'map' ) < $position( 'trails' ) && $position( 'trails' ) < $position( 'itineraries' ) && ( false === strpos( $home, 'forestas-home__section--poi' ) || $position( 'itineraries' ) < $position( 'poi' ) ), 'sezioni nella posizione di oggi' );
	$check( false !== strpos( $home, esc_html( forestas_home_text( 'trails_title' ) ) ) && false !== strpos( $home, esc_html( forestas_home_text( 'itineraries_title' ) ) ), 'testate di oggi' );

	// Senza il box la sezione non c'è, testata compresa
	$with_home( [ $test_home[0] ] );
	$home = forestas_home_render();
	$check( '' === forestas_home_itineraries_html() && false === strpos( $home, 'forestas-home__section--itineraries' ) && false !== strpos( $home, 'forestas-home__section--trails' ), 'senza box la sezione non c\'è' );
	$with_home( [] );
	$home = forestas_home_render();
	$check( false === strpos( $home, 'forestas-home__section--trails' ) && false === strpos( $home, 'forestas-home__section--itineraries' ), 'senza box nessuna delle due sezioni' );
	$with_home( $test_home );

	$check( ! defined( 'FORESTAS_HOME_CARD_ORDER' ) && ! function_exists( 'forestas_home_card_order' ) && ! function_exists( 'forestas_home_sort_cards' ), 'nessun ordine delle card nel codice' );
}

// Catasto e catalogo come il wireframe ([R10]): testata con la foto e le frecce, card unica con l'immagine del box sopra
// il segnaposto (oc:9091), etichetta, icona, numero con la parola nascosta e km
if ( function_exists( 'forestas_home_cards_band' ) ) {
	$card = [ 'id' => 'mtb', 'name' => 'Mountain Bike', 'name_lang' => null, 'icon' => '', 'count' => 165, 'km' => 818.94, 'url' => 'https://site.test/sentieri/?activity=mtb', 'image' => 'https://example.test/mtb.jpg' ];
	$band = forestas_home_cards_band( 'trails', [ $card, array_merge( $card, [ 'count' => 1, 'name' => 'Uno', 'km' => 0.0, 'image' => '' ] ) ] );
	// Immagine e non sfondo (oc:9215): uno sfondo non si può ingrandire sulla parte scelta dalla redazione
	$check( 1 === preg_match( '#class="forestas-home-cc__head"><div class="forestas-home-cc__photo"><img src="[^"]*home-trails-head\.jpg[^"]*" alt="" loading="lazy"></div>#', $band ), 'testata del catasto con la foto predefinita' );
	$check( false !== strpos( $band, 'class="forestas-home-cc__nav"' ), 'frecce nella testata' );
	$check( 2 === substr_count( $band, 'class="forestas-card forestas-card--sentiero forestas-card--taxonomy"' ), 'card unica dei sentieri' );
	$check( 1 === substr_count( $band, '<div class="forestas-card__media forestas-card__media--segnaposto"><img src="https://example.test/mtb.jpg" alt="" loading="lazy" decoding="async"></div>' ) && 1 === substr_count( $band, '<div class="forestas-card__media forestas-card__media--segnaposto"></div>' ), 'immagine del box sopra il segnaposto, senza testo per lo screen reader' );
	// Un'immagine che non si carica: con misure fisse e alt="" Chrome disegna l'icona dell'immagine rotta sopra il
	// segnaposto, quindi lo script dei caroselli la toglie (oc:9091). Il comportamento si prova nel browser (plan, Task 3)
	$carousels_js = (string) file_get_contents( get_stylesheet_directory() . '/assets/js/home-carousels.js' );
	$check( false !== strpos( $carousels_js, "addEventListener( 'error'" ) && false !== strpos( $carousels_js, '.decode()' ), 'lo script dei caroselli toglie l\'immagine che non si carica' );
	// Le icone del set dello shard occupano parti diverse del loro riquadro 1024×1024 (lo stivale tutta la larghezza,
	// l'escursionista due terzi): lo script stringe il viewBox sul disegno, così riempiono tutte il riquadro della card.
	// Il comportamento si prova nel browser
	$check( false !== strpos( $carousels_js, '.forestas-home-cc__icon svg' ) && false !== strpos( $carousels_js, 'getBBox()' ) && false !== strpos( $carousels_js, "setAttribute( 'viewBox'" ), 'lo script dei caroselli adatta il viewBox delle icone al disegno' );
	// Icona come la tavola (`.cc-ic`): cerchio pieno nel colore del tipo di percorso, disegno bianco al centro, grande
	// metà del cerchio. Il comportamento si prova nel browser
	$home_css = (string) file_get_contents( get_stylesheet_directory() . '/assets/css/home.css' );
	$icon_css = preg_match( '/\.forestas-home-cc__icon \{([^}]*)\}/', $home_css, $icon_rule ) ? $icon_rule[1] : '';
	$icon_size = preg_match( '/\bwidth: ([\d.]+)rem/', $icon_css, $size ) ? (float) $size[1] : 0;
	$icon_pad  = preg_match( '/\bpadding: ([\d.]+)rem/', $icon_css, $pad ) ? (float) $pad[1] : 0;
	$check( false !== strpos( $icon_css, 'border-radius: 50%' ) && false !== strpos( $icon_css, 'background: var(--c)' ) && false !== strpos( $icon_css, 'color: #FFFFFF' ) && $icon_size > 0 && abs( $icon_pad * 4 - $icon_size ) < 0.001, 'icona in un cerchio del colore della card, disegno grande metà del cerchio, come la tavola: ' . trim( $icon_css ) );
	// Icona sull'angolo della foto, non accanto al nome, e una card e mezza sotto i 400 px: i nomi lunghi stanno interi
	// a ogni larghezza (scelta del dev, 10/12, oc:9120). Il comportamento si prova nel browser, da 320 a 1440 px
	$check( false !== strpos( $icon_css, 'position: absolute' ) && false !== strpos( $icon_css, 'box-shadow: 0 0 0 3px #FFFFFF' ), 'icona sulla foto, con l\'anello bianco' );
	$check( false === strpos( $home_css, 'hyphens: auto' ), 'nomi delle card senza sillabazione automatica' );
	$check( false !== strpos( $carousels_js, '{ breakpoint: 400, settings: { slidesToShow: 1 } }' ) && 1 === preg_match( '/@media \(max-width: 399px\) \{\s*\.forestas-home-cc__track \.slick-list \{ padding-right: 28%; \}/', $home_css ), 'sotto i 400 px una card e un pezzo della successiva' );
	$check( 1 === preg_match( '#<span class="forestas-card__tag">[^<]+</span>#', $band ), 'etichetta del tipo di percorso' );
	$check( 1 === preg_match( '/<h3 class="forestas-card__titolo"><a href="https:\/\/site\.test\/sentieri\/\?activity=mtb">Mountain Bike<\/a>/', $band ), 'titolo con il link filtrato' );
	$check( false !== strpos( $band, '<b>165</b><span class="sase-accessible-hidden-text">&nbsp;sentieri</span>' ) && false !== strpos( $band, '<b>1</b><span class="sase-accessible-hidden-text">&nbsp;sentiero</span>' ), 'numero con la parola nascosta' );
	$check( false !== strpos( $band, '<b>' . number_format_i18n( 818.94, 1 ) . '</b> <small>km</small>' ), 'km della copia a destra, con un decimale' );
	$check( 1 === substr_count( $band, '<small>km</small>' ), 'senza km (somma 0) la card mostra solo il numero di percorsi' );
	$it = forestas_home_cards_band( 'itineraries', [ $card ] );
	$check( false !== strpos( $it, 'home-itineraries-head.jpg' ), 'testata del catalogo' );
	// Ogni card col colore e il nome del suo tipo di percorso, dallo shard, come le liste del sito
	$walk = forestas_home_cards_band( 'itineraries', [ array_merge( $card, [ 'route_type' => 'route-type-walk' ] ), array_merge( $card, [ 'route_type' => 'route-type-itinerary' ] ) ] );
	$names = (array) ( forestas_home_counts()['names']['route-type'] ?? [] );
	$check( false !== strpos( $walk, 'forestas-card forestas-card--cammino' ) && false !== strpos( $walk, 'forestas-card forestas-card--itinerario' ), 'colore del tipo di percorso: cammino e itinerario' );
	$check( [] === $names || ( false !== strpos( $walk, '<span class="forestas-card__tag">' . esc_html( $names['route-type-walk']['it'] ?? '' ) . '</span>' ) && false !== strpos( $walk, '<span class="forestas-card__tag">' . esc_html( $names['route-type-itinerary']['it'] ?? '' ) . '</span>' ) ), 'etichetta col nome del tipo di percorso dello shard' );
	// Foto della testata scelta nel riquadro della Home italiana
	$attachment = get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( $attachment ) {
		$head_meta  = FORESTAS_HOME_META_PREFIX . 'trails_image';
		$saved_head = get_post_meta( $front, $head_meta, true );
		forestas_home_save_fields( $front, [ 'trails_image' => (string) $attachment[0] ] );
		$chosen = forestas_home_cards_band( 'trails', [ $card ] );
		$stored = get_post_meta( $front, $head_meta, true );
		'' === $saved_head ? delete_post_meta( $front, $head_meta ) : update_post_meta( $front, $head_meta, $saved_head );
		$check( (string) $attachment[0] === $stored && false !== strpos( $chosen, (string) wp_get_attachment_image_url( $attachment[0], 'full' ) ), 'foto della testata scelta nel riquadro' );
	}
	// Sfondi del wireframe: catasto celeste, catalogo bianco
	$home = forestas_home_render();
	$check( false === strpos( $home, 'forestas-home__section--trails' ) || ( false !== strpos( $home, 'forestas-home__section--trails forestas-home__section--bg-light' ) && false !== strpos( $home, 'forestas-home__section--itineraries forestas-home__section--bg-white' ) ), 'catasto su celeste e catalogo su bianco' );
}

// Aree come la tavola: etichetta della card, «di cui N sentieri del catasto» (nascosto se 0 o se sono tutti i percorsi),
// aiuto dell'elenco; sfondi: semaforo bianco come la ricerca, aree celesti, mappa interattiva bianca
$area_config = apply_filters( 'wmwp_area_map_config', [] );
$check( 'Area territoriale' === ( $area_config['card_tag'] ?? null ), 'etichetta della card delle aree' );
$check( '' !== (string) ( $area_config['list_help'] ?? '' ), 'aiuto dell\'elenco delle aree' );
if ( function_exists( 'forestas_home_area_count_detail' ) ) {
	$fake = [ 'layer_terms' => [ 240 => [ 'route-type' => [ 'route-type-trail' => 87 ] ], 241 => [ 'route-type' => [ 'route-type-trail' => 3 ] ] ] ];
	$check( ' · di cui 87 sentieri del catasto' === forestas_home_area_count_detail( 240, 105, $fake ), 'di cui 87 sentieri del catasto: ' . forestas_home_area_count_detail( 240, 105, $fake ) );
	$check( '' === forestas_home_area_count_detail( 241, 3, $fake ) && '' === forestas_home_area_count_detail( 242, 5, $fake ), 'niente riga se sono tutti sentieri o nessuno' );
} else {
	$check( false, 'forestas_home_area_count_detail esiste' );
}
$home_bg = forestas_home_render();
if ( false !== strpos( $home_bg, 'forestas-home__section--areas' ) ) {
	$check( false !== strpos( $home_bg, 'forestas-home__section--network forestas-home__section--bg-white' ) && false !== strpos( $home_bg, 'forestas-home__section--areas forestas-home__section--bg-light' ) && false !== strpos( $home_bg, 'forestas-home__section--map forestas-home__section--bg-white' ), 'sfondi: semaforo bianco, aree celesti, mappa bianca' );
}

// Punti di interesse come la tavola (`.ucg--poi`): card unica, la prima in evidenza con l'estratto, le altre con
// etichetta e titolo; categoria del POI come etichetta; pulsante «Scopri tutti i punti di interesse»
if ( function_exists( 'forestas_home_poi_html' ) ) {
	$poi_html = forestas_home_poi_html();
	if ( '' !== $poi_html ) {
		$check( 1 === substr_count( $poi_html, 'forestas-card forestas-card--poi forestas-card--evidenza' ) && 5 === substr_count( $poi_html, 'class="forestas-card forestas-card--poi' ), 'cinque card unica, la prima in evidenza' );
		$check( 5 === substr_count( $poi_html, 'class="forestas-card__tag"' ), 'categoria del POI come etichetta di ogni card' );
		$check( 1 === substr_count( $poi_html, 'forestas-card__estratto' ), 'estratto solo nella card in evidenza' );
		$check( 1 === preg_match( '#<a class="forestas-pulsante" href="[^"]*/punti-di-interesse/">Scopri tutti i punti di interesse</a>#', $poi_html ), 'pulsante verso tutti i punti di interesse' );
	}
}

// Ultimi contenuti: la redazione sceglie nel riquadro della Home italiana fra una card per tipo (predefinita) e i quattro
// pubblicati per ultimi fra news, «da sapere» ed eventi; un valore sconosciuto non cambia la scelta
if ( function_exists( 'forestas_home_latest_ids' ) ) {
	$mode_meta  = FORESTAS_HOME_META_PREFIX . 'latest_mode';
	$saved_mode = get_post_meta( $front, $mode_meta, true );
	delete_post_meta( $front, $mode_meta );
	$by_type = forestas_home_latest_ids();
	forestas_home_save_fields( $front, [ 'latest_mode' => 'latest' ] );
	$newest   = forestas_home_latest_ids();
	$expected = get_posts( [ 'post_type' => [ 'post', 'da_sapere', 'evento' ], 'post_status' => 'publish', 'numberposts' => 4, 'fields' => 'ids', 'suppress_filters' => false, 'orderby' => [ 'date' => 'DESC', 'ID' => 'DESC' ] ] );
	forestas_home_save_fields( $front, [ 'latest_mode' => 'inventata' ] );
	$still = get_post_meta( $front, $mode_meta, true );
	ob_start();
	forestas_home_box( get_post( $front ) );
	$mode_box = (string) ob_get_clean();
	forestas_home_save_fields( $front, [ 'latest_mode' => 'by_type' ] );
	$back = forestas_home_latest_ids();
	'' === $saved_mode ? delete_post_meta( $front, $mode_meta ) : update_post_meta( $front, $mode_meta, $saved_mode );
	$check( array_map( 'intval', $expected ) === $newest, 'i quattro pubblicati per ultimi: ' . wp_json_encode( [ $newest, $expected ] ) );
	$check( 'latest' === $still, 'un valore sconosciuto non cambia la scelta' );
	$check( $by_type === $back, 'una card per tipo, la scelta predefinita' );
	$check( false !== strpos( $mode_box, 'name="forestas_home[latest_mode]"' ), 'tendina della scelta nel riquadro' );
	// Scelta automatica dell'overlay con il nome di quello che mostra oggi
	$first_overlay = function_exists( 'wmwp_app_overlays' ) ? ( wmwp_app_overlays( 'it' )[0]['label'] ?? '' ) : '';
	$check( '' === $first_overlay || false !== strpos( $mode_box, esc_html( 'Automatica: il primo dell\'app (oggi «' . $first_overlay . '»)' ) ), 'scelta automatica dell\'overlay con il nome di oggi' );
}

// Riquadro «Contenuti della home» raggruppato per sezione, nell'ordine della home: ogni campo una volta sola, nel gruppo
// della sua sezione
ob_start();
forestas_home_box( get_post( $front ) );
$grouped = (string) ob_get_clean();
preg_match_all( '#<legend[^>]*>(?:<strong>)?([^<]+)#', $grouped, $legends );
$check( [ 'Avvisi', 'Slider', 'Ricerca', 'Aree territoriali', 'Mappa interattiva', 'Catasto per attività', 'Catalogo di itinerari e cammini', 'Punti di interesse', 'Ultimi contenuti in evidenza' ] === array_slice( array_map( 'trim', $legends[1] ), 0, 9 ), 'gruppi nell\'ordine della home: ' . wp_json_encode( $legends[1] ) );
foreach ( array_keys( forestas_home_defaults() ) as $key ) {
	$check( 1 === substr_count( $grouped, 'name="forestas_home[' . $key . ']"' ), 'campo ' . $key . ' una volta sola' );
}
$in_group = function ( string $needle, string $legend ) use ( $grouped ): bool {
	$start = strpos( $grouped, '>' . $legend );
	$end   = false === $start ? false : strpos( $grouped, '</fieldset>', $start );
	$at    = strpos( $grouped, $needle );
	return false !== $start && false !== $at && $at > $start && $at < $end;
};
$check( $in_group( 'name="forestas_home[area_overlay]"', 'Aree territoriali' ) && $in_group( 'name="forestas_home[map_image]"', 'Mappa interattiva' ) && $in_group( 'name="forestas_home[trails_image]"', 'Catasto per attività' ) && $in_group( 'name="forestas_home[itineraries_image]"', 'Catalogo di itinerari e cammini' ) && $in_group( 'name="forestas_home[latest_mode]"', 'Ultimi contenuti in evidenza' ), 'foto, overlay e scelta nel gruppo della loro sezione' );
// L'ordine delle card si decide in Nova, nel box della home dell'app (oc:9091): nel riquadro non c'è più, e il salvataggio
// lo ignora
$check( false === strpos( $grouped, 'card_order' ) && false === strpos( $grouped, 'data-card-order' ), 'niente ordine delle card nel riquadro' );
$check( ! file_exists( get_stylesheet_directory() . '/assets/js/home-admin-order.js' ), 'script dell\'ordine tolto' );
$order_before = get_post_meta( $front, FORESTAS_HOME_META_PREFIX . 'card_order', true );
forestas_home_save_fields( $front, [ 'card_order' => [ 'trails' => [ 'mtb' => '1' ] ] ] );
$check( $order_before === get_post_meta( $front, FORESTAS_HOME_META_PREFIX . 'card_order', true ), 'il salvataggio ignora l\'ordine' );
$check( $in_group( 'post_type=slide', 'Slider' ), 'slider: rimando alle slide della home' );
// Campi immagine (oc:9213): anteprima e pulsanti al posto dell'id, misura minima nel testo guida
$check( false === strpos( $grouped, 'id della libreria media' ) && false === strpos( $grouped, 'rete del tema' ), 'niente id né testo guida vecchio nei campi immagine' );
$image_box = function ( string $key, int $image ): string {
	ob_start();
	forestas_home_image_field( $key, $image, 'Sezione di prova' );
	return (string) ob_get_clean();
};
$removed = fn( string $html ): bool => 1 === preg_match( '/data-image-act="remove" hidden/', $html );
foreach ( [ 'map_image' => '1300 × 450', 'trails_image' => '1300 × 400', 'itineraries_image' => '1300 × 400' ] as $key => $size ) {
	$file = forestas_home_image_fields()[ $key ]['default'];
	// 999999999: un allegato cancellato dalla libreria
	foreach ( [ 0, 999999999 ] as $missing ) {
		$html = $image_box( $key, $missing );
		$check( false !== strpos( $html, 'type="hidden" id="forestas-home-' . str_replace( '_', '-', $key ) . '" name="forestas_home[' . $key . ']" value=""' ) && 1 === preg_match( '#<img src="[^"]*/assets/img/' . preg_quote( $file, '#' ) . '#', $html ) && false !== strpos( $html, '>Immagine predefinita</p>' ) && $removed( $html ), $key . ': senza foto l\'anteprima è quella predefinita' );
	}
	$check( file_exists( get_stylesheet_directory() . '/assets/img/' . $file ) && false !== strpos( $html, $size . ' pixel' ), $key . ': misura minima nel testo guida' );
	$check( 2 === substr_count( $html, '(Sezione di prova)</span></button>' ), $key . ': i pulsanti dicono la sezione' );
}
$any_image = (int) ( get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0 );
if ( $any_image ) {
	$html       = $image_box( 'map_image', $any_image );
	$image_meta = FORESTAS_HOME_META_PREFIX . 'map_image';
	$before     = get_post_meta( $front, $image_meta, true );
	$check( false !== strpos( $html, 'value="' . $any_image . '"' ) && false !== strpos( $html, esc_url( (string) wp_get_attachment_image_url( $any_image, 'medium' ) ) ) && ! $removed( $html ), 'foto scelta: la sua anteprima e «Togli immagine»' );
	forestas_home_save_fields( $front, [ 'map_image' => (string) $any_image ] );
	$chosen_url = forestas_home_band_image( 'map_image', 'home-map-preview.jpg' );
	forestas_home_save_fields( $front, [ 'map_image' => '' ] );
	$check( false === strpos( $chosen_url, 'home-map-preview.jpg' ) && '' === get_post_meta( $front, $image_meta, true ) && false !== strpos( forestas_home_band_image( 'map_image', 'home-map-preview.jpg' ), 'home-map-preview.jpg' ), 'tolta la foto, la home torna a quella predefinita' );
	'' !== $before && update_post_meta( $front, $image_meta, $before );
}
$en_home = (int) apply_filters( 'wpml_object_id', $front, 'page', false, 'en-us' );
if ( $en_home ) {
	ob_start();
	forestas_home_box( get_post( $en_home ) );
	$en_box = (string) ob_get_clean();
	$check( false === strpos( $en_box, 'name="forestas_home[map_image]"' ) && false === strpos( $en_box, 'name="forestas_home[area_overlay]"' ) && 1 === substr_count( $en_box, 'name="forestas_home[map_title]"' ), 'home inglese: testi sì, scelte comuni solo nella Home italiana' );
	// Rimando dall'italiana all'inglese (oc:9213)
	$check( str_contains( $grouped, '>Modifica traduzione della Home in inglese</a>' ), 'il link alla Home inglese dice cosa fa' );
	$check( 1 === substr_count( $grouped, 'post.php?post=' . $en_home . '&#038;action=edit' ) && false === strpos( $en_box, 'post.php?post=' ), 'la Home italiana rimanda alla Home inglese' );
}

// Ultimi contenuti come la tavola (`.ev-links`): tre pulsanti secondari, non link di testo
if ( function_exists( 'forestas_home_latest_html' ) ) {
	$latest_html = forestas_home_latest_html();
	if ( '' !== $latest_html ) {
		$check( 3 === substr_count( $latest_html, 'class="forestas-pulsante"' ) && false === strpos( $latest_html, 'forestas-home-latest__link"' ), 'tre pulsanti in fondo agli ultimi contenuti' );
		// Etichette della tavola: «News · tipologia», «Da sapere» con la tipologia al posto della data, «Evento»
		foreach ( forestas_home_latest_ids() as $latest_id ) {
			$type = get_post_type( $latest_id );
			$one  = forestas_home_latest_card( $latest_id );
			if ( 'post' === $type ) {
				$check( 1 === preg_match( '#<span class="forestas-card__tag">News( · [^<]+)?</span>#', $one ), 'etichetta della news: ' . $one );
			} elseif ( 'da_sapere' === $type ) {
				$check( false !== strpos( $one, '<span class="forestas-card__tag">Da sapere</span>' ) && false === strpos( $one, '<time' ), 'etichetta del «da sapere» e tipologia al posto della data' );
			} elseif ( 'evento' === $type ) {
				$check( false !== strpos( $one, '<span class="forestas-card__tag">Evento</span>' ), 'etichetta dell\'evento' );
			}
		}
	}
}

// Mese minuscolo nelle date italiane, in tutto il sito (come la tavola: «19 ottobre 2026»); l'inglese resta maiuscolo
$day = (int) strtotime( '2026-09-23 12:00:00' );
$check( '23 settembre 2026' === wp_date( 'j F Y', $day ) && '23 settembre 2026' === date_i18n( 'j F Y', $day ), 'mese minuscolo in italiano: ' . wp_date( 'j F Y', $day ) );
do_action( 'wpml_switch_language', 'en-us' );
switch_to_locale( get_locale() );
$en_day = wp_date( 'j F Y', $day );
restore_previous_locale();
do_action( 'wpml_switch_language', 'it' );
$check( '23 September 2026' === $en_day, 'mese maiuscolo in inglese: ' . $en_day );

// Aree e mappa interattiva ([R8], [R9])
if ( function_exists( 'forestas_home_map_banner_html' ) ) {
	$banner = forestas_home_map_banner_html();
	// Come la tavola (`.map-ban.mb-a`): immagine e card dentro il contenitore, card a destra, pulsante secondario, filetto
	// arancione nel titolo
	$check( 0 === strpos( $banner, '<div class="forestas-home-map sase-container">' ), 'mappa interattiva dentro il contenitore' );
	$check( false !== strpos( $banner, 'forestas-home-title--map' ), 'titolo con il filetto della mappa interattiva' );
	$check( 1 === preg_match( '#<div class="forestas-home-map__stage"><div class="forestas-home-map__image"><img[^>]*></div><div class="forestas-home-map__card">#', $banner ), 'card sopra l\'immagine, nello stesso riquadro' );
	$check( false !== strpos( $banner, '<a class="forestas-pulsante" href=' ), 'pulsante della mappa interattiva: il pulsante secondario del sito' );
	$check( false !== strpos( $banner, '/mappa-interattiva/' ) && false !== strpos( $banner, 'Apri la mappa interattiva' ) && false !== strpos( $banner, '<img' ), 'sezione della mappa con immagine e pulsante' );
	$config = apply_filters( 'wmwp_area_map_config', [] );
	$check( 5 === count( $config['bands'] ?? [] ) && 'am-c0' === ( $config['bands'][0]['class'] ?? '' ), 'cinque fasce della tavola' );
	$link = is_callable( $config['link'] ?? null ) ? ( $config['link'] )( 12, 'it' ) : '';
	$check( false !== strpos( (string) $link, '/mappa-interattiva/?layer=12' ), 'link dell\'area alla mappa interattiva con il layer aperto: ' . $link );
}

// Punti di interesse e ultimi contenuti ([R11], [R12])
if ( function_exists( 'forestas_home_latest_ids' ) ) {
	$selections = apply_filters( 'wmwp_poi_selections', [] );
	$check( 'forestas.promote' === ( $selections['forestas_home']['filter'] ?? '' ) && 'fallback' === ( $selections['forestas_home']['image'] ?? '' ), 'selezione dei POI come Drupal con il ripiego' );
	// La regola predefinita (una card per tipo), qualunque sia la scelta salvata nella Home, che si rimette com'era
	$latest_meta = FORESTAS_HOME_META_PREFIX . 'latest_mode';
	$kept_mode   = get_post_meta( $front, $latest_meta, true );
	delete_post_meta( $front, $latest_meta );
	$latest = forestas_home_latest_ids();
	$types  = array_map( 'get_post_type', $latest );
	$stable = $latest === forestas_home_latest_ids();
	'' === $kept_mode ? delete_post_meta( $front, $latest_meta ) : update_post_meta( $front, $latest_meta, $kept_mode );
	$check( 4 === count( $latest ) && in_array( 'evento', $types, true ) && in_array( 'post', $types, true ) && in_array( 'da_sapere', $types, true ), 'quattro contenuti con un evento, una news e un da sapere: ' . wp_json_encode( $types ) );
	$check( 'evento' !== ( $types[3] ?? '' ), 'la quarta card non è un evento' );
	$check( $stable, 'ordine stabile fra due chiamate' );
	// Come gli elenchi (griglie.php): un post fuori dalla categoria News non è una news, in tutte e due le modalità
	// (review oc:9005, C1). Post di prova più recente di tutti, cancellato dopo
	$other_cat = wp_insert_term( 'Prova ultimi contenuti', 'category' );
	$other_cat = is_wp_error( $other_cat ) ? (int) ( $other_cat->error_data['term_exists'] ?? 0 ) : (int) $other_cat['term_id'];
	$outside   = wp_insert_post( [ 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Fuori dalle news', 'post_date' => current_time( 'mysql' ), 'post_category' => [ $other_cat ] ] );
	delete_post_meta( $front, $latest_meta );
	$by_type_ids = forestas_home_latest_ids();
	update_post_meta( $front, $latest_meta, 'latest' );
	$newest_ids = forestas_home_latest_ids();
	'' === $kept_mode ? delete_post_meta( $front, $latest_meta ) : update_post_meta( $front, $latest_meta, $kept_mode );
	$outside_status = get_post_status( $outside );
	wp_delete_post( $outside, true );
	wp_delete_term( $other_cat, 'category' );
	$check( 'publish' === $outside_status, 'post di prova pubblicato: ' . $outside_status );
	$check( $outside && ! in_array( $outside, $by_type_ids, true ) && ! in_array( $outside, $newest_ids, true ) && 4 === count( $newest_ids ), 'post fuori dalla categoria News escluso dagli ultimi contenuti: ' . wp_json_encode( [ $outside, $by_type_ids, $newest_ids ] ) );
}

// Correzioni della review finale
if ( function_exists( 'forestas_home_notices_html' ) ) {
	// Avvisi: nome solo italiano sulla home inglese con lang="it"; un nome non array non manda in errore la home
	$saved_notices = get_transient( FORESTAS_NOTICES_TRANSIENT );
	set_transient(
		FORESTAS_NOTICES_TRANSIENT,
		[
			'ok'    => true,
			'items' => [
				[ 'track_id' => 1, 'ref' => 'G-502', 'name' => [ 'it' => 'Solo italiano' ], 'message' => [ 'it' => 'x' ], 'published_at' => null ],
				[ 'track_id' => 2, 'ref' => 'T 1', 'name' => 'Nome come stringa', 'message' => null, 'published_at' => null ],
			],
		],
		60
	);
	do_action( 'wpml_switch_language', 'en-us' );
	$en_notices = forestas_home_notices_html();
	do_action( 'wpml_switch_language', 'it' );
	false === $saved_notices ? delete_transient( FORESTAS_NOTICES_TRANSIENT ) : set_transient( FORESTAS_NOTICES_TRANSIENT, $saved_notices, 60 );
	$check( false !== strpos( $en_notices, 'lang="it">G-502' . forestas_separatore_html() . 'Solo italiano' ), 'avviso con il nome solo italiano: lang="it" sulla home inglese' );
	$check( false !== strpos( $en_notices, 'Nome come stringa' ), 'avviso con il nome come stringa: nessun errore' );
	$check( false === strpos( $en_notices, 'data-label-play' ) && false !== strpos( $en_notices, 'aria-pressed="false"' ), 'pausa degli avvisi con un\'etichetta sola e aria-pressed' );
}
if ( function_exists( 'forestas_home_search_html' ) ) {
	// [R6]: solo il campo di ricerca verso la ricerca unica, senza «oppure sfoglia per …» (Rubens, 30/11)
	$search = forestas_home_search_html();
	$url    = forestas_search_url();
	$check( '' !== $url && false !== strpos( $search, 'action="' . esc_url( $url ) . '"' ) && false === strpos( $search, '<a ' ), 'solo il campo di ricerca, nessun link «sfoglia per»' );
	$check( false === strpos( $search, 'forestas-home-search__browse' ) && ! array_key_exists( 'search_browse', forestas_home_defaults() ), 'niente testo «oppure sfoglia per» né la sua chiave nel riquadro' );
	$check( false === strpos( $search, 'forestas-home-search__hint' ) && ! array_key_exists( 'search_hint', forestas_home_defaults() ) && 1 === preg_match( '/<label[^>]*>Cerca un percorso<\/label>/', $search ), 'etichetta senza «sentieri, itinerari, cammini, aree e comuni» né la sua chiave nel riquadro' );
	// Due landmark «ricerca» nella home (quella dell'header e questa): questa ha il nome della sua etichetta (oc:9120)
	$check( 1 === preg_match( '/<form role="search"[^>]*aria-labelledby="forestas-home-search-label"/', $search ) && 1 === preg_match( '/<label[^>]*id="forestas-home-search-label"/', $search ), 'modulo di ricerca della home con un nome' );
}
// Overlay e immagine della mappa: si scelgono una volta, nella Home italiana, e valgono anche per l'inglese
$overlay_meta = FORESTAS_HOME_META_PREFIX . 'area_overlay';
$saved_overlay = get_post_meta( $front, $overlay_meta, true );
update_post_meta( $front, $overlay_meta, 'http://shard.test/fc/2.geojson' );
do_action( 'wpml_switch_language', 'en-us' );
$en_overlay = forestas_home_option( 'area_overlay' );
do_action( 'wpml_switch_language', 'it' );
'' === $saved_overlay ? delete_post_meta( $front, $overlay_meta ) : update_post_meta( $front, $overlay_meta, $saved_overlay );
$check( 'http://shard.test/fc/2.geojson' === $en_overlay, 'overlay della Home italiana anche sulla home inglese: ' . $en_overlay );
// Il riquadro salva solo un overlay dell'app: un indirizzo qualsiasi inviato dal modulo non entra
$saved_meta = get_post_meta( $front );
forestas_home_save_fields( $front, [ 'area_overlay' => 'https://altro.test/aree.geojson' ] );
$rejected = get_post_meta( $front, $overlay_meta, true );
$known    = function_exists( 'wmwp_app_overlays' ) ? (string) ( wmwp_app_overlays( 'it' )[0]['url'] ?? '' ) : '';
if ( '' !== $known ) {
	forestas_home_save_fields( $front, [ 'area_overlay' => $known ] );
	$check( $known === get_post_meta( $front, $overlay_meta, true ), 'overlay dell\'app salvato' );
	// Senza il campo nel modulo (Home inglese) la scelta resta (review oc:9005, C2)
	forestas_home_save_fields( $front, [ 'latest_mode' => 'by_type' ] );
	$check( $known === get_post_meta( $front, $overlay_meta, true ), 'senza il campo dell\'overlay la scelta resta' );
}
foreach ( array_keys( forestas_home_defaults() ) + [ 'x' => 'map_image', 'y' => 'area_overlay' ] as $key ) {
	$meta = FORESTAS_HOME_META_PREFIX . $key;
	isset( $saved_meta[ $meta ][0] ) ? update_post_meta( $front, $meta, maybe_unserialize( $saved_meta[ $meta ][0] ) ) : delete_post_meta( $front, $meta );
}
$check( '' === $rejected, 'overlay fuori dall\'app non salvato: ' . $rejected );
// Punti di interesse sulla home inglese: nessun link vuoto
if ( function_exists( 'forestas_home_poi_html' ) ) {
	do_action( 'wpml_switch_language', 'en-us' );
	$en_poi = forestas_home_poi_html();
	do_action( 'wpml_switch_language', 'it' );
	$check( '' === $en_poi || ( false === strpos( $en_poi, 'href=""' ) && false !== strpos( $en_poi, 'href="http' ) ), 'POI della home inglese con l\'indirizzo del dettaglio' );
}

// POI in evidenza scelti dalla redazione (Rubens, 30/11): fino a 5 nel riquadro della Home italiana, in testa nell'ordine
// dato; i posti vuoti alla regola automatica. Si salvano solo id di POI della copia, senza doppioni
$poi_copy = function_exists( 'wmwp_poi_selection' ) ? get_option( WMWP_POI_SEARCH_OPTION, null ) : null;
if ( is_array( $poi_copy ) && count( $poi_copy ) >= 7 ) {
	$pick_meta  = FORESTAS_HOME_META_PREFIX . 'poi_ids';
	$saved_pick = get_post_meta( $front, $pick_meta, true );
	$copy_ids   = array_map( 'intval', array_column( $poi_copy, 'id' ) );
	$only_it    = null;
	foreach ( $poi_copy as $poi ) {
		if ( ! isset( $poi['name']['en'] ) && isset( $poi['name']['it'] ) ) {
			$only_it = (int) $poi['id'];
			break;
		}
	}
	$chosen = array_slice( array_values( array_diff( $copy_ids, [ (int) $only_it ] ) ), 0, 6 );
	$shown  = fn( string $lang ): array => array_map( fn( array $poi ): int => (int) $poi['id'], (array) wmwp_poi_selection( 'forestas_home', $lang ) );
	delete_post_meta( $front, $pick_meta );
	wmwp_poi_selections_refresh();
	$rule_ids = $shown( 'it' );
	forestas_home_save_fields( $front, [ 'poi_pick' => '1', 'poi_ids' => [ $chosen[2], 'x', $chosen[2], 999999999, $chosen[0], $chosen[1], $chosen[3], $chosen[4], $chosen[5] ] ] );
	$stored = (string) get_post_meta( $front, $pick_meta, true );
	$check( implode( ',', [ $chosen[2], $chosen[0], $chosen[1], $chosen[3], $chosen[4] ] ) === $stored, 'POI scelti salvati: solo id della copia, senza doppioni, al massimo 5: ' . $stored );
	$check( [ $chosen[2], $chosen[0], $chosen[1], $chosen[3], $chosen[4] ] === $shown( 'it' ), 'home con i POI scelti, nell\'ordine dato: ' . wp_json_encode( $shown( 'it' ) ) );
	$featured_li = (string) strstr( (string) strstr( forestas_home_poi_html(), 'forestas-home-poi__item--featured' ), '</li>', true );
	$check( false !== strpos( $featured_li, esc_url( wmwp_detail_url( 'poi', $chosen[2], 'it' ) ) . '"' ), 'il primo scelto è la card grande' );
	forestas_home_save_fields( $front, [ 'latest_mode' => 'by_type' ] );
	$check( $stored === (string) get_post_meta( $front, $pick_meta, true ), 'senza il campo (Home inglese) la scelta resta' );
	// Senza la copia dei POI (plugin appena installato) il salvataggio non tocca la scelta (review oc:9005, C3)
	$no_copy = fn() => null;
	add_filter( 'pre_option_' . WMWP_POI_SEARCH_OPTION, $no_copy );
	forestas_home_save_fields( $front, [ 'poi_pick' => '1', 'poi_ids' => [ $chosen[0] ] ] );
	remove_filter( 'pre_option_' . WMWP_POI_SEARCH_OPTION, $no_copy );
	$check( $stored === (string) get_post_meta( $front, $pick_meta, true ), 'senza copia dei POI la scelta resta: ' . get_post_meta( $front, $pick_meta, true ) );
	ob_start();
	forestas_home_box( get_post( $front ) );
	$pick_box = (string) ob_get_clean();
	$pick_at  = strpos( $pick_box, 'name="forestas_home[poi_pick]"' );
	$poi_leg  = strpos( $pick_box, '>Punti di interesse' );
	$check( false !== $pick_at && false !== $poi_leg && $pick_at > $poi_leg && $pick_at < strpos( $pick_box, '</fieldset>', $poi_leg ) && 5 === substr_count( $pick_box, 'name="forestas_home[poi_ids][]"' ) && false !== strpos( $pick_box, 'value="' . $chosen[2] . '"' ), 'campo dei POI in evidenza nel gruppo «Punti di interesse», con i 5 scelti' );
	$check( 1 === preg_match( '/<label for="forestas-home-poi-q">[^<]+<\/label>/', $pick_box ) && false !== strpos( $pick_box, 'role="status"' ), 'ricerca dei POI con etichetta e messaggio di stato' );
	if ( null !== $only_it ) {
		forestas_home_save_fields( $front, [ 'poi_pick' => '1', 'poi_ids' => [ $only_it ] ] );
		do_action( 'wpml_switch_language', 'en-us' );
		$en_pick = forestas_home_poi_html();
		$en_ids  = $shown( 'en' );
		do_action( 'wpml_switch_language', 'it' );
		$check( $only_it === ( $en_ids[0] ?? null ) && 1 === preg_match( '/forestas-card__titolo" lang="it"/', $en_pick ), 'scelto senza inglese: primo anche sulla home inglese, nome italiano con lang="it"' );
	}
	forestas_home_save_fields( $front, [ 'poi_pick' => '1' ] );
	$check( '' === get_post_meta( $front, $pick_meta, true ) && $rule_ids === $shown( 'it' ), 'nessuna scelta: di nuovo la regola automatica: ' . wp_json_encode( $shown( 'it' ) ) );
	'' === $saved_pick ? delete_post_meta( $front, $pick_meta ) : update_post_meta( $front, $pick_meta, $saved_pick );
	wmwp_poi_selections_refresh();
}

$restore();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

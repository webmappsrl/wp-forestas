<?php
/**
 * Child theme di Impreza per Sardegna Sentieri (Forestas), oc:8717.
 *
 * Lo style.css di questo child lo carica UpSolution Core da sé: qui va solo il PHP che serve davvero.
 * Il file è codice del repo wp-forestas: si modifica nel repo, non dal pannello.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Testo nella lingua corrente di WPML, per le stringhe del child che si vedono o che lo screen reader
 * legge (oc:8757). Il child non ha file di traduzione: le lingue del sito sono due, italiano e inglese.
 * Nel pannello con «Tutte le lingue» WPML non ne ha una: vale quella del profilo di chi legge (oc:9212).
 */
function forestas_testo( string $italiano, string $inglese ): string {
	$language = apply_filters( 'wpml_current_language', 'it' );
	if ( 'all' === $language && is_admin() ) {
		$language = substr( get_user_locale(), 0, 2 );
	}
	return 'it' === $language ? $italiano : $inglese;
}

/*
 * URL di un file del child con la Version del child come «?ver=», così un file sostituito non resta
 * nella cache dei browser (oc:8757).
 */
function forestas_asset_url( string $percorso ): string {
	return add_query_arg( 'ver', forestas_versione(), get_stylesheet_directory_uri() . '/' . $percorso );
}

/*
 * Version del child (intestazione di style.css): da alzare a ogni modifica di CSS, JS o immagini.
 */
function forestas_versione(): string {
	return (string) wp_get_theme()->get( 'Version' );
}

/*
 * <img> di un file del child (assets/img), con dimensioni esplicite e testo alternativo (oc:8757). Le
 * immagini stanno nel child e non negli uploads, che non sono versionati: su un sito ricreato da zero
 * ci sono comunque.
 */
function forestas_immagine( string $file, int $larghezza, int $altezza, string $alt, string $attributi = '' ): string {
	return sprintf(
		'<img src="%s" alt="%s" width="%d" height="%d"%s>',
		esc_url( forestas_asset_url( 'assets/img/' . $file ) ),
		esc_attr( $alt ),
		$larghezza,
		$altezza,
		$attributi
	);
}

/*
 * Logo del sito, usato da header e footer di Impreza (oc:8757). Il file sta nel child e non negli
 * uploads, che non sono versionati: su un sito ricreato da zero il logo c'è comunque. Il link porta
 * alla home nella lingua corrente di WPML.
 */
add_shortcode(
	'forestas_logo',
	function () {
		return sprintf(
			'<a class="forestas-logo" href="%s">%s</a>',
			esc_url( apply_filters( 'wpml_home_url', home_url( '/' ) ) ),
			forestas_immagine( 'logo.png', 1442, 120, 'Sardegna Sentieri' )
		);
	}
);

/*
 * Anno corrente per il copyright del footer (oc:8757): scritto a mano invecchierebbe a ogni capodanno,
 * in due lingue.
 */
add_shortcode(
	'forestas_anno',
	function () {
		return wp_date( 'Y' );
	}
);

/*
 * Selettore di lingua dell'header, «IT EN» in linea come sul sito attuale (oc:8757). Il dropdown di
 * Impreza mostra solo bandiere o nomi lunghi: qui si leggono le lingue da WPML e si stampa il codice
 * breve, con la lingua corrente evidenziata.
 */
add_shortcode(
	'forestas_lingue',
	function () {
		$lingue = apply_filters( 'wpml_active_languages', null, [ 'skip_missing' => 0 ] );
		if ( empty( $lingue ) ) {
			return '';
		}

		$voci = [];
		foreach ( $lingue as $lingua ) {
			$codice = strtoupper( substr( $lingua['code'], 0, 2 ) );
			$voci[] = $lingua['active']
				? sprintf( '<b lang="%s">%s</b>', esc_attr( $lingua['code'] ), esc_html( $codice ) )
				: sprintf( '<a href="%s" hreflang="%s" lang="%s">%s</a>', esc_url( $lingua['url'] ), esc_attr( $lingua['code'] ), esc_attr( $lingua['code'] ), esc_html( $codice ) );
		}

		return '<nav class="forestas-lingue" aria-label="' . esc_attr( forestas_testo( 'Lingua', 'Language' ) ) . '">' . implode( '', $voci ) . '</nav>';
	}
);

/*
 * Voce aggiunta in coda al menu principale per il pannello mobile, nascosta su desktop (oc:8757).
 */
function forestas_voce_pannello( string $classe, string $contenuto ): string {
	return '<li class="menu-item forestas-solo-mobile ' . esc_attr( $classe ) . '">' . $contenuto . '</li>';
}

/*
 * Riga dei link di servizio per il pannello del menu mobile: le voci di «servizio-menu» nella lingua
 * corrente (oc:8757), con target, rel, title e classi impostati nel menu (la classe dà l'icona a Open
 * Data). Il menu di servizio è piatto: le sottovoci, se un giorno ci fossero, compaiono in fila con le
 * altre.
 */
function forestas_pannello_servizio(): string {
	$originale = wp_get_nav_menu_object( 'servizio-menu' );
	$servizio  = $originale ? wp_get_nav_menu_object( apply_filters( 'wpml_object_id', $originale->term_id, 'nav_menu', true ) ) : null;
	if ( ! $servizio ) {
		return '';
	}

	$link = '';
	foreach ( wp_get_nav_menu_items( $servizio ) ?: [] as $voce ) {
		// Valori grezzi nella mappa, escape al momento della stampa
		$attributi = array_filter(
			[
				'href'   => $voce->url,
				'target' => $voce->target,
				'rel'    => $voce->xfn,
				'title'  => $voce->attr_title,
				'class'  => trim( implode( ' ', (array) $voce->classes ) ),
			]
		);
		$html = '';
		foreach ( $attributi as $nome => $valore ) {
			$html .= sprintf( ' %s="%s"', $nome, 'href' === $nome ? esc_url( $valore ) : esc_attr( $valore ) );
		}
		$link .= sprintf( '<a%s>%s</a>', $html, esc_html( $voce->title ) );
	}

	return forestas_voce_pannello( 'forestas-pannello-servizio', $link );
}

/*
 * Pannello del menu su tablet e mobile, come sul sito attuale (oc:8757): dopo le voci principali, la
 * riga dei link di servizio e la riga «Seguici su» con i social. Sono voci aggiunte in coda al menu
 * principale (in ogni lingua), nascoste su desktop dalla classe «forestas-solo-mobile». Solo nell'elemento
 * «menu» di Impreza (walker US_Walker_Nav_Menu): un widget o un «menu aggiuntivo» che mostra
 * «main-menu» non le riceve.
 */
add_filter(
	'wp_nav_menu_items',
	function ( $voci, $args ) {
		if ( ! class_exists( 'US_Walker_Nav_Menu' ) || ! ( $args->walker instanceof US_Walker_Nav_Menu ) ) {
			return $voci;
		}
		$principale = wp_get_nav_menu_object( 'main-menu' );
		$questo     = $args->menu instanceof WP_Term ? $args->menu : wp_get_nav_menu_object( $args->menu );
		if ( ! $principale || ! $questo ) {
			return $voci;
		}
		// Tutti e due nella lingua predefinita: con i filtri di WPML attivi (UAT) anche «main-menu» cercato
		// per slug arriva già nella lingua della pagina, e il confronto diretto fallirebbe in inglese
		$predefinita = apply_filters( 'wpml_default_language', null );
		$originale   = fn( WP_Term $menu ): int => (int) apply_filters( 'wpml_object_id', $menu->term_id, 'nav_menu', true, $predefinita );
		if ( $originale( $questo ) !== $originale( $principale ) ) {
			return $voci;
		}

		return $voci . forestas_pannello_servizio() . forestas_pannello_social();
	},
	10,
	2
);

/*
 * Link «Vai al contenuto» come primo elemento della pagina (oc:8757): con la tastiera evita di
 * attraversare i circa 25 link dell'header (WCAG 2.4.1, Linee guida AgID). È visibile solo quando
 * riceve il focus; «page-content» è l'id del <main> di Impreza. Perché non l'opzione nativa di Impreza:
 * vedi il commento in style.css.
 */
add_action(
	'wp_body_open',
	function () {
		printf( '<a class="forestas-salta" href="#page-content">%s</a>', esc_html( forestas_testo( 'Vai al contenuto', 'Skip to content' ) ) );
	}
);

/*
 * Campo di ricerca dell'header (oc:9266): Impreza non dichiara `autocomplete`. «off» come nel campo della home: si cerca un
 * luogo, non un dato personale da far compilare al browser (WCAG 1.3.5).
 */
add_filter(
	'get_search_form',
	fn( $form ) => preg_replace( '/<input(?=[^>]*\sname="s")(?![^>]*\sautocomplete=)/', '<input autocomplete="off"', (string) $form ) ?? $form
);

/*
 * CSS e JS del child (oc:8717, oc:8757). UpSolution Core carica lo style.css del child («theme-style»)
 * con la versione di Impreza: l'URL cambierebbe solo aggiornando il padre e i browser terrebbero il CSS
 * vecchio, quindi qui prende la Version del child. Priorità massima perché lo stile è registrato da
 * UpSolution Core sullo stesso hook.
 *
 * menu-mobile.js e header-compatto.js: cosa fanno è nel loro commento di testa. La scritta «menu» viene
 * dall'Header Builder; quella a menu aperto («chiudi» / «close») arriva da qui, con wp_localize_script.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$stile = wp_styles()->query( 'theme-style', 'registered' );
		if ( $stile && is_child_theme() ) {
			$stile->ver = forestas_versione();
		}

		wp_enqueue_script(
			'forestas-menu-mobile',
			get_stylesheet_directory_uri() . '/assets/js/menu-mobile.js',
			[],
			forestas_versione(),
			[ 'in_footer' => true, 'strategy' => 'defer' ]
		);
		wp_localize_script( 'forestas-menu-mobile', 'forestasMenu', [ 'chiudi' => forestas_testo( 'chiudi', 'close' ) ] );

		wp_enqueue_script(
			'forestas-header-compatto',
			get_stylesheet_directory_uri() . '/assets/js/header-compatto.js',
			[],
			forestas_versione(),
			[ 'in_footer' => true, 'strategy' => 'defer' ]
		);
	},
	PHP_INT_MAX
);

/*
 * Titolo della scheda come sul sito attuale (html.html.twig del tema Drupal: «Pagina | Sardegna Sentieri»).
 * Il nome del sito è blogname in config/sito.json; il separatore non è un'opzione di WordPress (oc:8758).
 */
add_filter( 'document_title_separator', fn() => '|' );

// Loghi del footer, social del sito e la loro pagina nel pannello (oc:9213)
require_once __DIR__ . '/inc/footer.php';
require_once __DIR__ . '/inc/footer-admin.php';

// Parte da tenere delle foto della libreria in ogni formato (oc:9215)
require_once __DIR__ . '/inc/image-framing.php';
require_once __DIR__ . '/inc/image-framing-admin.php';
require_once __DIR__ . '/inc/photo-details-admin.php';

// Statistiche delle visite nella bacheca (oc:9232), dopo image-framing.php di cui usa i testi nella lingua dell'utente
require_once __DIR__ . '/inc/site-stats-admin.php';

/*
 * Pagine statiche sincronizzate da Drupal: testata, allegati, galleria e mappa dei loro template (oc:8758).
 */
require_once __DIR__ . '/inc/preview.php'; // oc:9212: «Anteprima» dei contenuti pubblicati
require_once __DIR__ . '/inc/pagine-statiche.php';
require_once __DIR__ . '/inc/pagine-statiche-admin.php';
require_once __DIR__ . '/inc/page-template.php';
require_once __DIR__ . '/inc/news.php';
require_once __DIR__ . '/inc/contenuti.php';
require_once __DIR__ . '/inc/accordion.php';
require_once __DIR__ . '/inc/accordion-admin.php';
require_once __DIR__ . '/inc/slide-admin.php';
require_once __DIR__ . '/inc/slide-order.php';
require_once __DIR__ . '/inc/griglie.php';
require_once __DIR__ . '/inc/tab-counts-admin.php';
require_once __DIR__ . '/inc/eventi.php';
require_once __DIR__ . '/inc/da-sapere.php';
require_once __DIR__ . '/inc/term-links.php';
require_once __DIR__ . '/inc/term-names-admin.php';
require_once __DIR__ . '/inc/search.php';
require_once __DIR__ . '/inc/dettaglio.php';
require_once __DIR__ . '/inc/redirect-drupal.php';
require_once __DIR__ . '/inc/entes.php';
require_once __DIR__ . '/inc/statuses.php';
require_once __DIR__ . '/inc/notices.php';
require_once __DIR__ . '/inc/listings.php';
require_once __DIR__ . '/inc/home.php';
require_once __DIR__ . '/inc/home-admin.php';
require_once __DIR__ . '/inc/site-pages.php'; // oc:9212: ciò che un redattore non può togliere dal sito
require_once __DIR__ . '/inc/site-terms.php';
require_once __DIR__ . '/inc/editor-checks.php'; // oc:9212: errori umani di chi scrive

// Foto e documenti in uso: un redattore legge dove sono usati e non li cancella (oc:9212)
require_once __DIR__ . '/inc/media-usage.php';
// Versioni con tutti i dati (oc:9212)
require_once __DIR__ . '/inc/revision-data.php';
require_once __DIR__ . '/inc/revision-notes.php';
require_once __DIR__ . '/inc/revision-screen.php';
require_once __DIR__ . '/inc/content-activity.php'; // oc:9264: dopo revision-data.php e revision-notes.php
// Inglese: cosa manca negli elenchi del pannello, chi può tradurre (oc:9212)
require_once __DIR__ . '/inc/translation-filter.php';
require_once __DIR__ . '/inc/translators.php';
require_once __DIR__ . '/inc/admin-bar-translate.php';
require_once __DIR__ . '/inc/dashboard-content.php'; // oc:9264: dopo content-activity.php e admin-bar-translate.php
require_once __DIR__ . '/inc/editor-screen.php';
require_once __DIR__ . '/inc/unsaved-changes.php'; // oc:9212: niente si perde uscendo senza salvare
require_once __DIR__ . '/inc/editor-boxes.php';
require_once __DIR__ . '/inc/editor-buttons.php';
require_once __DIR__ . '/inc/editor-guide.php';
require_once __DIR__ . '/inc/comments.php';
require_once __DIR__ . '/inc/carte.php';
require_once __DIR__ . '/inc/entes-grid.php'; // oc:9263: dopo entes.php, listings.php e carte.php
require_once __DIR__ . '/inc/page-cache.php';

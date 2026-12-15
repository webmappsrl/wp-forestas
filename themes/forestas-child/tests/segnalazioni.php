<?php
/**
 * Test (oc:9135): pagina Segnalazioni. Il vecchio form di Drupal (`/form/segnalazione`, `/en/form/segnalazione`) porta
 * alla pagina della stessa lingua senza i parametri; «Segnala» nel dettaglio dei soli sentieri, con il sentiero già
 * scelto, e mai senza form, senza pagina o con un `wp-package` senza le funzioni del form. Asterisco dei campi
 * obbligatori e riga «* campo obbligatorio» nel form, stile accodato solo sulla pagina.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/segnalazioni.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella le pagine di prova, rimette config, chiavi e lingua.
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

// Dettaglio di prova di un percorso del tipo dato (route-type dello shard)
$detail_of = function ( string $route_type, int $id = 4321 ): array {
	return [ 'type' => 'track', 'id' => $id, 'feature' => [ 'properties' => [ 'taxonomies' => [ 'route-type' => [ [ 'identifier' => $route_type ] ] ] ] ] ];
};

// Voci di menu di prova: le due della pagina Segnalazioni come link scritti in config/menu.json, e un'altra
$menu_items = [ (object) [ 'type' => 'custom', 'url' => '/segnalazioni/' ], (object) [ 'type' => 'custom', 'url' => 'https://example.test/en/reports/' ], (object) [ 'type' => 'custom', 'url' => '/contatti/' ] ];

// Processo a parte del punto 1 (senza la pagina): stampa le due risposte e finisce qui
if ( 'no-page' === ( $args[0] ?? '' ) ) {
	echo var_export( forestas_report_old_path_target( 'form/segnalazione' ), true ), '|', var_export( forestas_report_old_path_target( 'en/form/segnalazione' ), true ), '|', var_export( forestas_report_link_html( $detail_of( 'route-type-trail' ) ), true ), '|', count( forestas_report_menu_items( $menu_items ) );
	return;
}

foreach ( [ 'forestas_report_old_path_target', 'forestas_report_link_html', 'forestas_report_form_markup', 'forestas_report_is_page', 'forestas_report_enqueue' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

// Una pagina vera con la stessa chiave (creata da docs/howto/pagina-segnalazioni.md) si mette da parte durante il test
$existing = get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_wpf_pagina', 'meta_value' => 'segnalazioni', 'fields' => 'ids', 'numberposts' => -1, 'suppress_filters' => true ] );
foreach ( $existing as $id ) {
	update_post_meta( $id, '_wpf_pagina', 'segnalazioni-test-9135' );
}
// Config dello shard con il form `segnalazione` e chiavi del sito: si rimettono com'erano alla fine
$saved_options = [];
foreach ( [ WMWP_APP_CONFIG_OPTION, WMWP_OPTION_RECAPTCHA_SITE_KEY, WMWP_OPTION_RECAPTCHA_SECRET, WMWP_OPTION_REPORTS_TOKEN ] as $name ) {
	$saved_options[ $name ] = get_option( $name, null );
}
$pages   = [];
$restore = function () use ( &$pages, $existing, $saved_options ) {
	foreach ( $pages as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $existing as $id ) {
		update_post_meta( $id, '_wpf_pagina', 'segnalazioni' );
	}
	foreach ( $saved_options as $name => $value ) {
		null === $value ? delete_option( $name ) : update_option( $name, $value, false );
	}
	do_action( 'wpml_switch_language', 'it' );
};
$use_form = function ( bool $enabled ) use ( $saved_options ) {
	$copy                                 = is_array( $saved_options[ WMWP_APP_CONFIG_OPTION ] ) ? $saved_options[ WMWP_APP_CONFIG_OPTION ] : [];
	$config                               = is_array( $copy['config'] ?? null ) ? $copy['config'] : [];
	$config['OPTIONS']['reports_enabled'] = $enabled;
	$config['APP']['report_form']         = [
		[
			'id'     => 'segnalazione',
			'label'  => [ 'it' => 'Segnala un problema' ],
			'fields' => [
				[ 'name' => 'sentiero', 'type' => 'reportable', 'model' => 'ec_track', 'label' => [ 'it' => 'Sentiero' ] ],
				[ 'name' => 'messaggio', 'type' => 'textarea', 'required' => true, 'label' => [ 'it' => 'Descrizione' ] ],
			],
		],
	];
	update_option( WMWP_APP_CONFIG_OPTION, array_merge( $copy, [ 'url' => wmwp_app_config_url(), 'config' => $config ] ), false );
};
$use_form( true );
update_option( WMWP_OPTION_RECAPTCHA_SITE_KEY, 'chiave-del-sito-9135', false );
update_option( WMWP_OPTION_RECAPTCHA_SECRET, 'segreto-9135', false );
update_option( WMWP_OPTION_REPORTS_TOKEN, 'token-9135', false );
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: eccezione: ' . $e->getMessage() . "\n";
		exit( 1 );
	}
);

try {
	// 0. Costanti dell'interfaccia
	$check( defined( 'FORESTAS_REPORT_FORM_ID' ) && 'segnalazione' === FORESTAS_REPORT_FORM_ID, 'FORESTAS_REPORT_FORM_ID = segnalazione' );
	$check( defined( 'FORESTAS_REPORT_PAGE_KEY' ) && 'segnalazioni' === FORESTAS_REPORT_PAGE_KEY, 'FORESTAS_REPORT_PAGE_KEY = segnalazioni' );

	// 1. Senza la pagina: nessun redirect, il 404 resta. In un processo a parte, perché forestas_page_url() tiene gli
	// indirizzi per tutta la richiesta e qui sotto la pagina si crea
	$alone = shell_exec( 'wp --allow-root --path=' . escapeshellarg( ABSPATH ) . ' eval-file ' . escapeshellarg( __FILE__ ) . ' no-page 2>/dev/null' );
	$check( "NULL|NULL|''|1" === trim( (string) $alone ), 'senza la pagina → nessun redirect, nessun «Segnala», e il menu senza la voce della pagina, che porterebbe a un 404 (' . trim( (string) $alone ) . ')' );

	// 2. Pagina italiana e traduzione inglese collegate in WPML, con la chiave della pagina. La lingua inglese di WPML è
	// en-us, come in tests/carte.php
	$en_code = forestas_entes_wpml_code( 'en' );
	$check( 'en-us' === $en_code, 'codice di WPML dell\'inglese: en-us (' . $en_code . ')' );
	do_action( 'wpml_switch_language', 'it' );
	$it      = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Segnalazioni test 9135', 'post_name' => 'segnalazioni-test-9135' ] );
	$pages[] = $it;
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $it, 'element_type' => 'post_page', 'trid' => false, 'language_code' => 'it' ] );
	$trid    = apply_filters( 'wpml_element_trid', null, $it, 'post_page' );
	do_action( 'wpml_switch_language', $en_code );
	$en      = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Reports test 9135', 'post_name' => 'reports-test-9135' ] );
	$pages[] = $en;
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $en, 'element_type' => 'post_page', 'trid' => $trid, 'language_code' => $en_code, 'source_language_code' => 'it' ] );
	foreach ( [ $it, $en ] as $id ) {
		update_post_meta( $id, '_wpf_pagina', 'segnalazioni' );
	}
	do_action( 'wpml_switch_language', 'it' );
	$url_it = (string) get_permalink( $it );
	do_action( 'wpml_switch_language', $en_code );
	$url_en = (string) get_permalink( $en );
	do_action( 'wpml_switch_language', 'it' );
	$check( '' !== $url_it && $url_it !== $url_en, 'pagine di prova con due indirizzi (' . $url_it . ' | ' . $url_en . ')' );
	$check( 3 === count( forestas_report_menu_items( $menu_items ) ), 'con la pagina: la voce di menu resta' );
	$check( false !== has_filter( 'wp_nav_menu_objects', 'forestas_report_menu_items' ), 'agganciato a wp_nav_menu_objects' );

	// 3. Percorsi del vecchio form: la pagina nella lingua del percorso
	$check( $url_it === forestas_report_old_path_target( 'form/segnalazione' ), 'form/segnalazione → pagina italiana (' . var_export( forestas_report_old_path_target( 'form/segnalazione' ), true ) . ')' );
	$check( $url_it === forestas_report_old_path_target( '/Form/Segnalazione/' ), 'maiuscole e barre → pagina italiana' );
	$check( $url_en === forestas_report_old_path_target( 'en/form/segnalazione' ), 'en/form/segnalazione → pagina inglese (' . var_export( forestas_report_old_path_target( 'en/form/segnalazione' ), true ) . ')' );
	$check( 'it' === apply_filters( 'wpml_current_language', '' ), 'la lingua corrente torna quella di prima' );
	// Con WPML `$wp->request` non ha il prefisso: a /en/form/segnalazione arriva «form/segnalazione» con l'inglese attivo
	do_action( 'wpml_switch_language', $en_code );
	$check( $url_en === forestas_report_old_path_target( 'form/segnalazione' ), 'form/segnalazione con l\'inglese attivo → pagina inglese' );
	do_action( 'wpml_switch_language', 'it' );

	// 4. Altri percorsi: null
	foreach ( [ 'form/altro', 'form', 'segnalazione', 'form/segnalazione/123', 'de/form/segnalazione' ] as $path ) {
		$check( null === forestas_report_old_path_target( $path ), $path . ' → null' );
	}

	// 5. Solo il percorso: il nid di Drupal di ?nome_del_sentiero non arriva nella destinazione
	$target = (string) forestas_report_old_path_target( 'form/segnalazione' );
	$check( false === strpos( $target, '?' ) && false === strpos( $target, 'nome_del_sentiero' ), 'destinazione senza parametri (' . $target . ')' );

	// 6. Redirect agganciato prima di quello delle pagine statiche (priorità 9)
	$check( 8 === has_action( 'template_redirect', 'forestas_report_old_path_redirect' ), 'redirect su template_redirect a priorità 8' );

	// 7. «Segnala» nel dettaglio di un sentiero: pagina della lingua con il sentiero già scelto, nofollow, testo visibile
	// contenuto nel nome accessibile (2.5.3)
	$link = forestas_report_link_html( $detail_of( 'route-type-trail' ) );
	$href = esc_url( add_query_arg( 'sentiero', 4321, $url_it ) );
	$check( 1 === preg_match( '#^<a class="forestas-pulsante" href="([^"]+)" rel="nofollow" aria-label="Segnala un problema">Segnala</a>$#', $link, $m ) && $href === $m[1], 'sentiero → «Segnala» verso la pagina con il sentiero (' . $link . ')' );
	do_action( 'wpml_switch_language', $en_code );
	$link_en = forestas_report_link_html( $detail_of( 'route-type-trail' ) );
	do_action( 'wpml_switch_language', 'it' );
	$check( false !== strpos( $link_en, 'href="' . esc_url( add_query_arg( 'sentiero', 4321, $url_en ) ) . '"' ) && false !== strpos( $link_en, 'aria-label="Report a problem">Report</a>' ), 'in inglese «Report», pagina inglese (' . $link_en . ')' );

	// 8. Itinerari, cammini, punti di interesse e percorsi senza tipo: niente «Segnala»
	foreach ( [ 'route-type-itinerary', 'route-type-walk', '' ] as $route_type ) {
		$check( '' === forestas_report_link_html( $detail_of( $route_type ) ), 'niente «Segnala» per «' . $route_type . '»' );
	}
	$check( '' === forestas_report_link_html( [ 'type' => 'poi', 'id' => 4321 ] ), 'niente «Segnala» per un punto di interesse' );
	$check( '' === forestas_report_link_html( $detail_of( 'route-type-trail', 0 ) ), 'niente «Segnala» senza id' );

	// 9. Form non disponibile (reports_enabled spento) o wp-package senza le funzioni del form: niente «Segnala»
	$use_form( false );
	$check( '' === forestas_report_link_html( $detail_of( 'route-type-trail' ) ), 'form spento → niente «Segnala»' );
	$use_form( true );
	$without_plugin = fn() => false;
	add_filter( 'forestas_report_plugin_ready', $without_plugin );
	$check( '' === forestas_report_link_html( $detail_of( 'route-type-trail' ) ), 'wp-package senza il form → niente «Segnala»' );
	remove_filter( 'forestas_report_plugin_ready', $without_plugin );
	$check( '' !== forestas_report_link_html( $detail_of( 'route-type-trail' ) ), 'tolto il filtro, «Segnala» torna' );

	// 10. Form del plugin: asterisco nascosto allo screen reader sulle etichette dei campi obbligatori (lo dice già
	// aria-required), riga «* campo obbligatorio» prima del pulsante, tutta nascosta allo screen reader (spiega solo
	// l'asterisco che non sente: con il solo asterisco nascosto leggerebbe «campo obbligatorio» da solo); gli altri form
	// e il testo «non disponibili» restano
	$hooked = remove_filter( 'wmwp_report_form_html', 'forestas_report_form_markup' );
	$form   = wmwp_report_form_html( 'segnalazione' );
	if ( $hooked ) {
		add_filter( 'wmwp_report_form_html', 'forestas_report_form_markup', 10, 2 );
	}
	$marked = forestas_report_form_markup( $form, 'segnalazione' );
	$star   = '<span class="forestas-report-required" aria-hidden="true">*</span>';
	$check( false !== strpos( $marked, '<label for="wmwp-report-messaggio">Descrizione ' . $star . '</label>' ), 'asterisco sulla descrizione obbligatoria' );
	$check( 1 === substr_count( $marked, $star ), 'un asterisco solo, sul campo obbligatorio (' . substr_count( $marked, $star ) . ')' );
	$check( false !== strpos( $marked, '<label for="wmwp-report-sentiero">Sentiero <span class="wmwp-report-optional">' ), 'campo facoltativo senza asterisco' );
	$legend = '<p class="forestas-report-legend" aria-hidden="true"><span>*</span> campo obbligatorio</p>';
	$check( false !== strpos( $marked, $legend . '<p class="wmwp-report-actions">' ), 'riga «* campo obbligatorio» prima del pulsante' );
	$check( 1 === substr_count( $marked, 'forestas-report-legend' ), 'una riga sola' );
	$check( $form === forestas_report_form_markup( $form, 'altro-form' ), 'un altro form resta com\'è' );
	$unavailable = '<p class="wmwp-report-unavailable">x</p>';
	$check( $unavailable === forestas_report_form_markup( $unavailable, 'segnalazione' ), 'testo «non disponibili» com\'è' );
	$check( false !== has_filter( 'wmwp_report_form_html', 'forestas_report_form_markup' ), 'agganciato a wmwp_report_form_html' );
	$check( false !== strpos( wmwp_report_form_html( 'segnalazione' ), 'forestas-report-legend' ), 'il form del plugin esce con la riga' );
	do_action( 'wpml_switch_language', $en_code );
	$marked_en = forestas_report_form_markup( $form, 'segnalazione' );
	do_action( 'wpml_switch_language', 'it' );
	$check( false !== strpos( $marked_en, '<p class="forestas-report-legend" aria-hidden="true"><span>*</span> required field</p>' ), 'in inglese «* required field»' );

	// 11. Stile: solo sulla pagina Segnalazioni, dopo quello del plugin
	global $wp_query, $wp_the_query;
	$saved_query = $wp_query;
	$wp_query    = new WP_Query( [ 'page_id' => $it ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$check( forestas_report_is_page(), 'pagina Segnalazioni riconosciuta' );
	forestas_report_enqueue();
	$style = wp_styles()->registered['forestas-segnalazioni'] ?? null;
	$check( wp_style_is( 'forestas-segnalazioni', 'enqueued' ) && null !== $style && in_array( 'wmwp-reports', $style->deps, true ) && false !== strpos( (string) $style->src, '/assets/css/segnalazioni.css' ), 'stile accodato sulla pagina, dopo wmwp-reports' );
	wp_dequeue_style( 'forestas-segnalazioni' );
	$wp_query     = new WP_Query( [ 'page_id' => (int) get_option( 'page_on_front' ) ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$check( ! forestas_report_is_page(), 'un\'altra pagina non è quella delle segnalazioni' );
	forestas_report_enqueue();
	$check( ! wp_style_is( 'forestas-segnalazioni', 'enqueued' ), 'stile non accodato altrove' );
	$wp_query     = $saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$css = (string) file_get_contents( get_stylesheet_directory() . '/assets/css/segnalazioni.css' );
	foreach ( [ '#B70827', '#1A1A1A', '#E8F3EC', '#767676', 'var(--sase-focus)' ] as $value ) {
		$check( false !== stripos( $css, $value ), 'CSS con ' . $value );
	}
	// Blocco di dichiarazioni che segue un selettore esatto (l'ultimo di un elenco), vuoto se il selettore manca
	$css_rule = static function ( string $selector ) use ( $css ): string {
		$start = strpos( $css, $selector . ' {' );
		return false === $start ? '' : (string) substr( $css, $start, (int) strpos( $css, '}', $start ) - $start );
	};
	// «Invia» è un pulsante principale del wireframe; Impreza dà a [type="submit"] il suo stile con specificità 0,3,0 e
	// colore !important, quindi il selettore del child è 0,3,1 e il colore ha !important
	$submit = $css_rule( '.l-main .wmwp-report-form button.wmwp-report-submit' );
	$check( false !== strpos( $submit, 'background-color: var(--sase-arancio);' ) && false !== strpos( $submit, 'color: #333333 !important;' ), 'invio: principale, #333 su #F59F1A' );
	$hover = $css_rule( '.l-main .wmwp-report-form button.wmwp-report-submit:focus' );
	$check( false !== strpos( $hover, 'background-color: var(--sase-arancio-hover);' ) && false !== strpos( $hover, 'color: #FFFFFF !important;' ), 'invio: passaggio bianco su #D63D00' );
	$active = $css_rule( '.l-main .wmwp-report-form button.wmwp-report-submit:active' );
	$check( false !== strpos( $active, 'background-color: var(--sase-arancio-scuro);' ) && false !== strpos( $active, 'color: #FFFFFF !important;' ), 'invio: premuto bianco su #CA4D1C' );
	// Impreza disegna la casella #F5F5F5 senza bordo, 1,09:1 sul bianco (1.4.11)
	$checkbox = $css_rule( '.l-main .wmwp-report-form input[type="checkbox"]' );
	$check( false !== strpos( $checkbox, 'border: 1px solid #767676;' ) && false !== strpos( $checkbox, 'background-color: #FFFFFF;' ), 'casella con bordo #767676 sul bianco' );
	$check( false !== strpos( $css_rule( '.l-main .forestas-pagina-testo > * + .wmwp-report' ), 'margin-top:' ), 'spazio fra il testo della pagina e il form' );
	// Il bordo rosso dei campi non validi vince sul bordo dei campi `input[type="…"]` (0,3,1): selettore 0,4,0
	$invalid = $css_rule( '.l-main .wmwp-report-form .wmwp-report-field [aria-invalid="true"]' );
	$check( false !== strpos( $invalid, 'border-color: #B70827;' ) && false !== strpos( $invalid, 'border-width: 2px;' ), 'campi non validi: bordo 2px #B70827 anche su testo, email e file' );
	// Il badge di reCAPTCHA (bottom 14px, alto 60px) finiva sotto il «torna su» di Impreza (15px + 50px): sale sopra
	$badge = $css_rule( '.grecaptcha-badge' );
	$check( false !== strpos( $badge, 'bottom: 90px !important;' ), 'badge di reCAPTCHA sopra il «torna su»' );
} finally {
	$restore();
}

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

<?php
/**
 * Test (oc:9135, oc:9179): pagine Segnalazioni e «Valuta la tua esperienza». I vecchi form di Drupal
 * (`/form/segnalazione`, `/form/valutazione-sentiero`, anche con `/en/`) portano alla pagina della stessa lingua senza i
 * parametri; indirizzo del form con il sentiero già scelto solo dal dettaglio dei sentieri, e mai senza form, senza pagina
 * o con un `wp-package` senza le funzioni del form; «Segnala». Riga «* campo obbligatorio» nel form, stile accodato solo
 * sulle due pagine.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/form-pages.php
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
	echo var_export( forestas_form_old_path_target( 'form/segnalazione' ), true ), '|', var_export( forestas_form_old_path_target( 'en/form/valutazione-sentiero' ), true ), '|', var_export( forestas_report_link_html( $detail_of( 'route-type-trail' ) ), true ), '|', var_export( forestas_form_track_url( 'recensione', $detail_of( 'route-type-trail' ) ), true ), '|', count( forestas_report_menu_items( array_merge( $menu_items, array_map( fn( $id ) => (object) [ 'type' => 'post_type', 'object_id' => $id, 'url' => '/una-pagina/' ], array_slice( $args, 1 ) ) ) ) );
	return;
}

foreach ( [ 'forestas_form_old_path_target', 'forestas_form_track_url', 'forestas_form_required_note', 'forestas_form_is_page', 'forestas_form_enqueue', 'forestas_report_link_html', 'forestas_report_menu_items' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

// Le pagine vere con le stesse chiavi (docs/howto/pagina-segnalazioni.md e pagina-recensioni.md) si mettono da parte
// durante il test
$existing = [];
foreach ( [ 'segnalazioni', 'recensioni' ] as $key ) {
	foreach ( get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_wpf_pagina', 'meta_value' => $key, 'fields' => 'ids', 'numberposts' => -1, 'suppress_filters' => true ] ) as $id ) {
		$existing[ $id ] = $key;
		update_post_meta( $id, '_wpf_pagina', $key . '-test-9179' );
	}
}
// Config dello shard con il form `segnalazione` e chiavi del sito: si rimettono com'erano alla fine
$saved_options = [];
foreach ( [ WMWP_APP_CONFIG_OPTION, WMWP_OPTION_RECAPTCHA_SITE_KEY, WMWP_OPTION_RECAPTCHA_SECRET, WMWP_OPTION_FORMS_TOKEN ] as $name ) {
	$saved_options[ $name ] = get_option( $name, null );
}
$pages   = [];
$restore = function () use ( &$pages, $existing, $saved_options ) {
	foreach ( $pages as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $existing as $id => $key ) {
		update_post_meta( $id, '_wpf_pagina', $key );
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
		[
			'id'     => 'recensione',
			'label'  => [ 'it' => 'Valuta la tua esperienza' ],
			'fields' => [
				[ 'name' => 'percorso', 'type' => 'reportable', 'model' => 'ec_track', 'required' => true, 'label' => [ 'it' => 'Sentiero' ] ],
				[ 'name' => 'text', 'type' => 'textarea', 'label' => [ 'it' => 'La tua recensione' ] ],
			],
		],
	];
	update_option( WMWP_APP_CONFIG_OPTION, array_merge( $copy, [ 'url' => wmwp_app_config_url(), 'config' => $config ] ), false );
};
$use_form( true );
update_option( WMWP_OPTION_RECAPTCHA_SITE_KEY, 'chiave-del-sito-9135', false );
update_option( WMWP_OPTION_RECAPTCHA_SECRET, 'segreto-9135', false );
update_option( WMWP_OPTION_FORMS_TOKEN, 'token-9135', false );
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
	$check( [ 'segnalazione', 'recensione' ] === array_keys( FORESTAS_FORM_PAGES ), 'due form, con la loro pagina e il vecchio indirizzo' );

	// 1. Senza la pagina: nessun redirect, il 404 resta. In un processo a parte, perché forestas_page_url() tiene gli
	// indirizzi per tutta la richiesta e qui sotto la pagina si crea
	// La pagina in bozza (per togliere il form senza cancellarla): la voce del menu la apre per id e darebbe un 404. Una
	// voce verso un'altra pagina resta
	$draft   = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Segnalazioni bozza 9179' ] );
	$other   = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Altra pagina 9179' ] );
	$pages[] = $draft;
	$pages[] = $other;
	update_post_meta( $draft, '_wpf_pagina', 'segnalazioni' );
	$alone = shell_exec( 'wp --allow-root --path=' . escapeshellarg( ABSPATH ) . ' eval-file ' . escapeshellarg( __FILE__ ) . ' no-page ' . $draft . ' ' . $other . ' 2>/dev/null' );
	delete_post_meta( $draft, '_wpf_pagina' );
	$check( "NULL|NULL|''|''|2" === trim( (string) $alone ), 'senza le pagine → nessun redirect, nessun «Segnala», nessun indirizzo del form, e il menu senza la voce della pagina, che porterebbe a un 404 (' . trim( (string) $alone ) . ')' );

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
	// La pagina delle recensioni, anch'essa con la traduzione
	do_action( 'wpml_switch_language', 'it' );
	$review  = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Valuta test 9179', 'post_name' => 'valuta-test-9179' ] );
	$pages[] = $review;
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $review, 'element_type' => 'post_page', 'trid' => false, 'language_code' => 'it' ] );
	$review_trid = apply_filters( 'wpml_element_trid', null, $review, 'post_page' );
	do_action( 'wpml_switch_language', $en_code );
	$review_en = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Rate test 9179', 'post_name' => 'rate-test-9179' ] );
	$pages[]   = $review_en;
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $review_en, 'element_type' => 'post_page', 'trid' => $review_trid, 'language_code' => $en_code, 'source_language_code' => 'it' ] );
	$review_url_en = (string) get_permalink( $review_en );
	foreach ( [ $review, $review_en ] as $id ) {
		update_post_meta( $id, '_wpf_pagina', 'recensioni' );
	}
	do_action( 'wpml_switch_language', 'it' );
	$review_url = (string) get_permalink( $review );
	$url_it = (string) get_permalink( $it );
	do_action( 'wpml_switch_language', $en_code );
	$url_en = (string) get_permalink( $en );
	do_action( 'wpml_switch_language', 'it' );
	$check( '' !== $url_it && $url_it !== $url_en, 'pagine di prova con due indirizzi (' . $url_it . ' | ' . $url_en . ')' );
	$check( 3 === count( forestas_report_menu_items( $menu_items ) ), 'con la pagina: la voce di menu resta' );
	$check( false !== has_filter( 'wp_nav_menu_objects', 'forestas_report_menu_items' ), 'agganciato a wp_nav_menu_objects' );

	// 3. Percorsi del vecchio form: la pagina nella lingua del percorso
	$check( $url_it === forestas_form_old_path_target( 'form/segnalazione' ), 'form/segnalazione → pagina italiana (' . var_export( forestas_form_old_path_target( 'form/segnalazione' ), true ) . ')' );
	$check( $url_it === forestas_form_old_path_target( '/Form/Segnalazione/' ), 'maiuscole e barre → pagina italiana' );
	$check( $url_en === forestas_form_old_path_target( 'en/form/segnalazione' ), 'en/form/segnalazione → pagina inglese (' . var_export( forestas_form_old_path_target( 'en/form/segnalazione' ), true ) . ')' );
	$check( 'it' === apply_filters( 'wpml_current_language', '' ), 'la lingua corrente torna quella di prima' );
	// Con WPML `$wp->request` non ha il prefisso: a /en/form/segnalazione arriva «form/segnalazione» con l'inglese attivo
	do_action( 'wpml_switch_language', $en_code );
	$check( $url_en === forestas_form_old_path_target( 'form/segnalazione' ), 'form/segnalazione con l\'inglese attivo → pagina inglese' );
	do_action( 'wpml_switch_language', 'it' );

	$check( $review_url === forestas_form_old_path_target( 'form/valutazione-sentiero' ) && $review_url_en === forestas_form_old_path_target( 'en/form/valutazione-sentiero' ), 'form/valutazione-sentiero → pagina delle recensioni, nelle due lingue' );

	// 4. Altri percorsi: null. Su Drupal l'indirizzo è con il trattino: con il trattino basso era un 404 anche lì
	foreach ( [ 'form/altro', 'form', 'segnalazione', 'form/segnalazione/123', 'de/form/segnalazione', 'form/valutazione_sentiero' ] as $path ) {
		$check( null === forestas_form_old_path_target( $path ), $path . ' → null' );
	}

	// 5. Solo il percorso: il nid di Drupal di ?nome_del_sentiero non arriva nella destinazione
	$target = (string) forestas_form_old_path_target( 'form/segnalazione' );
	$check( false === strpos( $target, '?' ) && false === strpos( $target, 'nome_del_sentiero' ), 'destinazione senza parametri (' . $target . ')' );

	// 6. Redirect agganciato prima di quello delle pagine statiche (priorità 9)
	$check( 8 === has_action( 'template_redirect', 'forestas_form_old_path_redirect' ), 'redirect su template_redirect a priorità 8' );

	// 7. «Segnala» nel dettaglio di un sentiero: pagina della lingua con il sentiero già scelto, nofollow, testo visibile
	// contenuto nel nome accessibile (2.5.3)
	$link = forestas_report_link_html( $detail_of( 'route-type-trail' ) );
	$href = esc_url( add_query_arg( 'sentiero', 4321, $url_it ) );
	$check( 1 === preg_match( '#^<a class="forestas-pulsante" href="([^"]+)" rel="nofollow" aria-label="Segnala un problema">Segnala</a>$#', $link, $m ) && $href === $m[1], 'sentiero → «Segnala» verso la pagina con il sentiero (' . $link . ')' );
	do_action( 'wpml_switch_language', $en_code );
	$link_en = forestas_report_link_html( $detail_of( 'route-type-trail' ) );
	do_action( 'wpml_switch_language', 'it' );
	$check( false !== strpos( $link_en, 'href="' . esc_url( add_query_arg( 'sentiero', 4321, $url_en ) ) . '"' ) && false !== strpos( $link_en, 'aria-label="Report a problem">Report</a>' ), 'in inglese «Report», pagina inglese (' . $link_en . ')' );

	// Indirizzo del form delle recensioni con il sentiero: il nome del parametro è quello del campo nello schema
	$check( add_query_arg( 'percorso', 4321, $review_url ) === forestas_form_track_url( 'recensione', $detail_of( 'route-type-trail' ) ), 'indirizzo delle recensioni con il sentiero (' . forestas_form_track_url( 'recensione', $detail_of( 'route-type-trail' ) ) . ')' );
	$check( '' === forestas_form_track_url( 'recensione', $detail_of( 'route-type-itinerary' ) ) && '' === forestas_form_track_url( 'recensione', [ 'type' => 'poi', 'id' => 4321 ] ) && '' === forestas_form_track_url( 'altro', $detail_of( 'route-type-trail' ) ), 'niente indirizzo del form fuori dai sentieri o per un form senza pagina' );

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
	add_filter( 'forestas_form_plugin_ready', $without_plugin );
	$check( '' === forestas_report_link_html( $detail_of( 'route-type-trail' ) ), 'wp-package senza il form → niente «Segnala»' );
	remove_filter( 'forestas_form_plugin_ready', $without_plugin );
	$check( '' !== forestas_report_link_html( $detail_of( 'route-type-trail' ) ), 'tolto il filtro, «Segnala» torna' );

	// 10. Form del plugin: il segno degli obbligatori lo mette il plugin, vuoto, e lo riempie il CSS; il child aggiunge la
	// riga «* campo obbligatorio» prima del pulsante, tutta nascosta allo screen reader (spiega solo l'asterisco, che non
	// sente: «obbligatorio» lo sente su ogni campo), e non riscrive il markup
	$legend = '<p class="forestas-form-legend" aria-hidden="true"><span>*</span> campo obbligatorio</p>';
	foreach ( array_keys( FORESTAS_FORM_PAGES ) as $form_id ) {
		$html = wmwp_form_html( $form_id );
		$check( false !== strpos( $html, $legend . '<p class="wmwp-form-actions">' ) && 1 === substr_count( $html, 'forestas-form-legend' ), $form_id . ': una riga «* campo obbligatorio», prima del pulsante' );
		$check( 1 === substr_count( $html, '<span class="wmwp-form-required"' ), $form_id . ': segno sul campo obbligatorio' );
	}
	$check( '' === forestas_form_required_note( '', 'altro-form' ), 'un altro form resta com\'è' );
	$check( ! has_filter( 'wmwp_form_html' ), 'nessuna funzione riscrive il markup del form' );
	do_action( 'wpml_switch_language', $en_code );
	$note_en = forestas_form_required_note( '', 'recensione' );
	do_action( 'wpml_switch_language', 'it' );
	$check( false !== strpos( $note_en, '<span>*</span> required field</p>' ), 'in inglese «* required field»' );

	// 11. Stile: solo sulle due pagine dei form, dopo quello del plugin
	global $wp_query, $wp_the_query;
	$saved_query = $wp_query;
	$wp_query    = new WP_Query( [ 'page_id' => $it ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$check( forestas_form_is_page(), 'pagina Segnalazioni riconosciuta' );
	forestas_form_enqueue();
	$style = wp_styles()->registered['forestas-form-pages'] ?? null;
	$check( wp_style_is( 'forestas-form-pages', 'enqueued' ) && null !== $style && in_array( 'wmwp-forms', $style->deps, true ) && false !== strpos( (string) $style->src, '/assets/css/form-pages.css' ), 'stile accodato sulla pagina, dopo wmwp-forms' );
	wp_dequeue_style( 'forestas-form-pages' );
	$wp_query     = new WP_Query( [ 'page_id' => $review ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$check( forestas_form_is_page(), 'pagina delle recensioni riconosciuta' );
	$wp_query     = new WP_Query( [ 'page_id' => (int) get_option( 'page_on_front' ) ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$check( ! forestas_form_is_page(), 'un\'altra pagina non è quella di un form' );
	forestas_form_enqueue();
	$check( ! wp_style_is( 'forestas-form-pages', 'enqueued' ), 'stile non accodato altrove' );
	$wp_query     = $saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$wp_the_query = $saved_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	$css = (string) file_get_contents( get_stylesheet_directory() . '/assets/css/form-pages.css' );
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
	$submit = $css_rule( '.l-main .wmwp-form-body button.wmwp-form-submit' );
	$check( false !== strpos( $submit, 'background-color: var(--sase-arancio);' ) && false !== strpos( $submit, 'color: #333333 !important;' ), 'invio: principale, #333 su #F59F1A' );
	$hover = $css_rule( '.l-main .wmwp-form-body button.wmwp-form-submit:focus' );
	$check( false !== strpos( $hover, 'background-color: var(--sase-arancio-hover);' ) && false !== strpos( $hover, 'color: #FFFFFF !important;' ), 'invio: passaggio bianco su #D63D00' );
	$active = $css_rule( '.l-main .wmwp-form-body button.wmwp-form-submit:active' );
	$check( false !== strpos( $active, 'background-color: var(--sase-arancio-scuro);' ) && false !== strpos( $active, 'color: #FFFFFF !important;' ), 'invio: premuto bianco su #CA4D1C' );
	// Impreza disegna la casella #F5F5F5 senza bordo, 1,09:1 sul bianco (1.4.11)
	$checkbox = $css_rule( '.l-main .wmwp-form-body input[type="checkbox"]' );
	$check( false !== strpos( $checkbox, 'border: 1px solid #767676;' ) && false !== strpos( $checkbox, 'background-color: #FFFFFF;' ), 'casella con bordo #767676 sul bianco' );
	// Impreza dà ai segnaposto opacity .5: #4D4D4D diventava #A6A6A6, 2,4:1 (1.4.3)
	$placeholder = $css_rule( '.l-main .wmwp-form-body ::placeholder' );
	$check( false !== strpos( $placeholder, 'opacity: 1;' ) && false !== strpos( $placeholder, 'color: var(--sase-testo-chiaro);' ), 'segnaposto leggibile: #595959 senza trasparenza' );
	$check( false !== strpos( $css_rule( '.l-main .wmwp-form-required::after' ), 'content: " *";' ), 'asterisco degli obbligatori dal CSS' );
	$check( false !== strpos( $css_rule( '.l-main .forestas-pagina-testo > * + .wmwp-form' ), 'margin-top:' ), 'spazio fra il testo della pagina e il form' );
	// Il bordo rosso dei campi non validi vince sul bordo dei campi `input[type="…"]` (0,3,1): selettore 0,4,0
	$invalid = $css_rule( '.l-main .wmwp-form-body .wmwp-form-field [aria-invalid="true"]' );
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

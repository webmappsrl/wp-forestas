<?php
/**
 * Costanti e funzioni condivise da export, apply e ritratto della configurazione (oc:8717): segreti,
 * segnaposti dell'URL, chiavi stabili dei post, Theme Options di Impreza, .htaccess e blocco
 * dell'apply. Quelle che servono anche a init-wordpress.sh stanno in costanti.php; quelle dei menu in
 * menu.php, quelle di WPML in wpml.php.
 *
 * Nei file di config/ tre segnaposti sostituiscono ciò che cambia da un sito all'altro:
 * - @url_sito       l'indirizzo del sito (@url_sito_json nella forma con le barre protette,
 *                   @url_sito_urlenc in quella codificata per gli URL);
 * - @segreto        un valore tolto perché segreto (il repo è pubblico);
 * - @chiave:<nome>  un post esportato, al posto del suo id;
 * - @file:<percorso> un file di config/ (oggi `media/icona-sito.png`), al posto dell'id dell'allegato che l'apply ne
 *                   crea (allegati.php, oc:9000).
 */

require_once __DIR__ . '/costanti.php';

const WPF_SEGNAPOSTO_URL = '@url_sito';
const WPF_SEGRETO        = '@segreto';
const WPF_RIFERIMENTO    = '@chiave:';
const WPF_FILE           = '@file:';
// Allegato creato dall'apply da un file di config/: percorso del file e impronta md5 (oc:9000)
const WPF_META_FILE      = '_wp_forestas_file';
const WPF_META_IMPRONTA  = '_wp_forestas_md5';
const WPF_META_CHIAVE    = '_wp_forestas_chiave';
// Chiave del perimetro di una pagina sincronizzata da Drupal (oc:8758): esporta e applica la saltano,
// la scrive solo il comando pagine
const WPF_META_PAGINA    = '_wpf_pagina';

// Impostazioni del sito versionate in sito.json (export) e mostrate nel ritratto. Il fuso orario lo
// metteva solo il pacchetto della lingua italiana all'installazione: le date delle news (oc:8759)
// dipendono da lui, e un sito ricreato senza quel pacchetto partirebbe in UTC
const WPF_OPZIONI_SITO = [ 'blogname', 'blogdescription', 'permalink_structure', 'show_on_front', 'page_on_front', 'page_for_posts', 'timezone_string', 'site_icon' ];
// Opzioni di sito.json che contengono l'id di un allegato con il file in config/ («@file:…», allegati.php): l'icona del
// sito, come la favicon di Drupal (oc:9000)
const WPF_OPZIONI_SITO_FILE = [ 'site_icon' ];
// Opzioni di sito.json che contengono l'id di una pagina
const WPF_OPZIONI_SITO_PAGINA = [ 'page_on_front', 'page_for_posts' ];

// Lunghezza massima di un valore nelle righe delle differenze dell'apply
const WPF_DIFF_LARGHEZZA = 70;
// Giri massimi del download dei Google Fonts in locale: Impreza scarica a lotti, uno per giro
const WPF_GFONTS_GIRI = 20;

// Tipi di post costruiti con il builder di Impreza: sono configurazione, non contenuti
const WPF_TIPI_BUILDER = [ 'us_header', 'us_page_block', 'us_content_template', 'us_grid_layout' ];

// Theme Options di Impreza che non sono configurazione: la modalità manutenzione (la accende la licenza
// di sviluppo, su UAT sempre, o il pannello: versionata accenderebbe la manutenzione anche su un sito di
// produzione nuovo) e i campi che descrivono un'operazione o un controllo in corso (ottimizzazione degli
// asset, backup, informazioni su icone e immagini)
// Theme Options di Impreza che sono una copia di un'opzione di WordPress versionata altrove: `site_icon` (Impreza la
// legge da WordPress e, quando salva, la riscrive lì; sta in sito.json). Non si esportano e non si applicano (oc:9000)
const WPF_IMPREZA_COPIE = [ 'site_icon' ];
const WPF_IMPREZA_STATO = [ 'maintenance_mode', 'optimize_assets_start', 'optimize_assets_end', 'of_backup', 'used_icons_info', 'img_size_info' ];
// Theme Options di Impreza con il codice personalizzato nell'<head> e nel body (scheda Custom Code): è di ogni sito, come
// la verifica di Google Search Console o le statistiche della produzione. Non si esporta e non si applica: un apply
// lascia il valore del sito anche da un impreza.json vecchio che li ha ancora; il ritratto ne mostra l'impronta su righe
// sue. Il Custom CSS della stessa scheda (`custom_css`) invece è configurazione e resta in impreza.json (oc:9152)
const WPF_IMPREZA_SITE_ONLY = [ 'custom_html_head', 'custom_html_body', 'custom_html' ];

// Opzioni di Impreza con l'id di una pagina che il nome non rivela (vedi wpf_opzione_riferimento)
const WPF_IMPREZA_PAGINE = [ 'page_404', 'search_page' ];

// Metadati dei post che i plugin ricavano da sé a ogni salvataggio: UpSolution Core dal contenuto
// (us_save_post: stili degli elementi, filtri, schema FAQ; meta-tags.php: immagine Open Graph dalla
// prima <img> del contenuto; list.php: blocchi riutilizzabili usati e paginazione degli archivi), WPML
// Media dagli allegati usati (id che cambiano da un sito all'altro).
// Non si esportano e non si applicano: li ricalcola il salvataggio del post fatto dall'apply, tranne
// _us_page_block_ids e _us_posts_per_archive_page, che us-core aggancia a «post_updated» (solo per
// page, us_page_block e us_content_template) e quindi non nascono su un post appena creato dall'apply.
// Li ricalcola tutti e due la prima lettura in front-end, ma solo della pagina di ricerca, della pagina
// degli articoli e del template d'archivio (us_list_set_posts_per_archive_page in
// us-core/functions/list.php).
const WPF_META_CALCOLATI = [ '_us_jsoncss_data', '_us_faceted_filter_items', '_us_schema_markup_faq', 'us_og_image', '_us_page_block_ids', '_us_posts_per_archive_page', 'copied_media_ids', 'referenced_media_ids' ];

// Metadati dei post che non si esportano: modifica in corso e slug vecchi di WordPress, collegamenti di
// WPML (le traduzioni si esportano a parte), contenuti della home scritti dalla redazione nel riquadro della pagina
// Home (oc:9005: nascono in WordPress, quindi nessun export o apply li tocca). «_wp_page_template», il modello della
// pagina, invece resta.
const WPF_META_ESCLUSI_POST = '/^(_edit_|_wp_old|_wpml|_icl_|_forestas_home_)/';
// Tipi importati da Drupal senza una pagina pubblica (le slide della home, oc:9005): non sono il bersaglio dei link
// verso il loro nodo, che resterebbero verso un post che non si apre
const WPF_TYPES_WITHOUT_PAGE = [ 'slide' ];
// Metadati dei post con l'id di un allegato della Libreria media: non si esportano, l'export avvisa
const WPF_META_ALLEGATI = [ '_thumbnail_id' ];

// Attributi del builder che contengono id di allegati della Libreria media («image="12"», «images="3,4"»)
const WPF_ATTRIBUTI_ALLEGATO = '/\b(image|images|img|ids|bg_image|logo|icon_image)="\d/';

// Valori che hanno la forma di una chiave anche se il nome non lo dice: un export che li trova si ferma
// (il repo è pubblico). Nome del tipo di chiave => espressione.
const WPF_FORME_SEGRETE = [
	'chiave Google'  => '/AIza[0-9A-Za-z_\-]{35}/',
	'chiave Stripe'  => '/\b(sk|rk)_live_[0-9A-Za-z]{16,}/',
	'chiave privata' => '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
	'token GitHub'   => '/\bgh[pousr]_[0-9A-Za-z]{30,}/',
	'chiave AWS'     => '/\bAKIA[0-9A-Z]{16}\b/',
	'token Slack'    => '/\bxox[abposr]-[0-9A-Za-z-]{10,}/',
];

// Nomi che sembrano segreti ma sono impostazioni
const WPF_NON_SEGRETI = [ 'sync_password' ];

/**
 * Vero se il nome di un'opzione indica un segreto. Il nome si spezza in parole (separate da «_», «-»
 * o da una maiuscola: «privateKey» → private, key) e si cercano quelle dei segreti, così
 * «gmaps_api_key» e «consumerSecret» sono segreti e «h_keyboard_accessibility» no. «api» da sola non
 * basta («apiUrl», «header_api» sono impostazioni). In più le forme attaccate comuni («apikey»,
 * «licensekey»).
 */
function wpf_valore_segreto( string $nome ): bool {
	if ( in_array( $nome, WPF_NON_SEGRETI, true ) ) {
		return false;
	}
	$parole = strtolower( preg_replace( '/(?<=[a-z0-9])(?=[A-Z])|-/', '_', $nome ) );
	return (bool) preg_match( '/(^|_)(key|keys|secret|secrets|token|tokens|password|passwd|pwd|pass|credentials)(_|$)/', $parole )
		|| (bool) preg_match( '/apikey|licen[cs]ekey|secretkey|accesstoken|privatekey|passphrase/i', $nome );
}

/**
 * Sostituisce con @segreto i valori segreti, a qualsiasi profondità, e ne raccoglie i nomi. Un segreto
 * con un elenco come valore si toglie per intero. Restano i valori che non dicono nulla (vuoto, null,
 * vero/falso, elenco vuoto): toglierli farebbe solo comparire differenze inutili.
 */
function wpf_togli_segreti( array $dati, array &$tolti, string $percorso = '' ): array {
	foreach ( $dati as $nome => $valore ) {
		$qui     = $percorso === '' ? (string) $nome : $percorso . '.' . $nome;
		$segreto = is_string( $nome ) && wpf_valore_segreto( $nome );
		if ( $segreto && ! in_array( $valore, [ '', null, [] ], true ) && ! is_bool( $valore ) ) {
			$dati[ $nome ] = WPF_SEGRETO;
			$tolti[]       = $qui;
		} elseif ( is_array( $valore ) ) {
			$dati[ $nome ] = wpf_togli_segreti( $valore, $tolti, $qui );
		}
	}
	return $dati;
}

/** Rimette, a qualsiasi profondità, il valore del sito al posto di ogni @segreto. */
function wpf_ripristina_segreti( $dati, $sul_sito ) {
	if ( $dati === WPF_SEGRETO ) {
		return $sul_sito;
	}
	if ( ! is_array( $dati ) ) {
		return $dati;
	}
	foreach ( $dati as $nome => $valore ) {
		$dati[ $nome ] = wpf_ripristina_segreti( $valore, is_array( $sul_sito ) ? ( $sul_sito[ $nome ] ?? null ) : null );
	}
	return $dati;
}

/**
 * L'indirizzo del sito compare in tre forme: normale, con le barre protette dentro il JSON che il
 * builder di Impreza salva nel contenuto, e codificata dentro un parametro di un link
 * («http%3A%2F%2F…», per esempio nei pulsanti di condivisione). Ognuna ha il suo segnaposto,
 * altrimenti l'apply non saprebbe quale rimettere. La forma normale va per ultima: è contenuta nella
 * protetta.
 */
function wpf_forme_url(): array {
	$url = untrailingslashit( home_url() );
	return [ str_replace( '/', '\/', $url ), rawurlencode( $url ), $url ];
}

/** Segnaposti nello stesso ordine di wpf_forme_url(): i più lunghi prima, «@url_sito» è il loro prefisso. */
function wpf_segnaposti_url(): array {
	return [ WPF_SEGNAPOSTO_URL . '_json', WPF_SEGNAPOSTO_URL . '_urlenc', WPF_SEGNAPOSTO_URL ];
}

function wpf_url_in_segnaposto( $dati ) {
	return wpf_sostituisci( $dati, wpf_forme_url(), wpf_segnaposti_url() );
}

function wpf_segnaposto_in_url( $dati ) {
	return wpf_sostituisci( $dati, wpf_segnaposti_url(), wpf_forme_url() );
}

function wpf_sostituisci( $dati, array $da, array $a ) {
	if ( is_array( $dati ) ) {
		return array_map( fn( $v ) => wpf_sostituisci( $v, $da, $a ), $dati );
	}
	return is_string( $dati ) ? str_replace( $da, $a, $dati ) : $dati;
}

/**
 * Il post con la chiave stabile indicata, in qualsiasi stato tranne il cestino. Si interrogano i
 * metadati senza filtrare per tipo di post: se il plugin che registra un tipo (per esempio UpSolution
 * Core per us_header) è spento, il post esiste lo stesso e non va ricreato. Con più post con la stessa
 * chiave vale il più vecchio.
 */
function wpf_post_per_chiave( string $chiave ): ?WP_Post {
	global $wpdb;
	$id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
			 WHERE m.meta_key = %s AND m.meta_value = %s AND p.post_status NOT IN ('trash', 'auto-draft')
			 ORDER BY p.ID LIMIT 1",
			WPF_META_CHIAVE,
			$chiave
		)
	);
	return $id ? get_post( (int) $id ) : null;
}

/**
 * Versioni del codice da cui dipende il formato di config/: registrate dall'export (versioni.json) e
 * confrontate dall'apply, perché opzioni esportate da un Impreza o un WPML di versione diversa possono
 * avere uno schema diverso.
 */
function wpf_versioni(): array {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$versioni = [ 'Impreza' => wpf_versione_tema( 'Impreza' ) ];
	foreach ( get_plugins() as $file => $dati ) {
		if ( in_array( dirname( $file ), array_merge( [ 'us-core' ], wpf_plugin_commerciali() ), true ) ) {
			$versioni[ dirname( $file ) ] = $dati['Version'];
		}
	}
	ksort( $versioni );
	return $versioni;
}

/** Versione di un tema installato, o null se non c'è. */
function wpf_versione_tema( string $tema ): ?string {
	$t = wp_get_theme( $tema );
	return $t->exists() ? $t->get( 'Version' ) : null;
}

/** Ordina un elenco di post o menu esportati mettendo gli originali prima delle traduzioni. */
function wpf_originali_prima( array $elenco ): array {
	usort( $elenco, fn( $a, $b ) => (int) ! empty( $a['originale'] ) <=> (int) ! empty( $b['originale'] ) );
	return $elenco;
}

/** Vero se il sito risponde su questa macchina (vedi wpf_indirizzo_locale). */
function wpf_sito_locale(): bool {
	return wpf_indirizzo_locale( home_url() );
}

/**
 * Vero per le opzioni di Impreza che contengono l'id di un post: header, footer, contenuto, sidebar e
 * titlebar per tipo di pagina («header_id», «footer_post_id»…) e le pagine («maintenance_page»…).
 * Un id di un servizio esterno («facebook_app_id») non è un riferimento e resta com'è.
 */
function wpf_opzione_riferimento( string $nome, $valore ): bool {
	return ( preg_match( '/^(header|footer|content|sidebar|titlebar)_(.+_)?id$|_page$/', $nome ) || in_array( $nome, WPF_IMPREZA_PAGINE, true ) )
		&& is_scalar( $valore ) && ctype_digit( (string) $valore ) && (int) $valore > 0;
}

/**
 * Theme Options di Impreza di tipo «upload» (icona del sito, immagini di sfondo, segnaposto…), lette
 * dalla definizione delle Theme Options della versione installata invece che da un elenco a mano.
 */
function wpf_campi_upload(): array {
	static $campi = null;
	if ( $campi === null ) {
		$campi = [];
		foreach ( function_exists( 'us_config' ) ? (array) us_config( 'theme-options' ) : [] as $sezione ) {
			foreach ( (array) ( $sezione['fields'] ?? [] ) as $nome => $campo ) {
				if ( ( $campo['type'] ?? '' ) === 'upload' ) {
					$campi[] = $nome;
				}
			}
		}
	}
	return $campi;
}

/**
 * Vero per le Theme Options che contengono uno o più allegati della Libreria media: non stanno in
 * config/, quindi l'id di un sito non vale su un altro. Impreza salva «12», «12|full» o «12,13».
 */
function wpf_opzione_allegato( string $nome, $valore ): bool {
	return in_array( $nome, wpf_campi_upload(), true ) && is_scalar( $valore )
		&& preg_match( '/^\d+(\|[\w-]+)?(,\d+(\|[\w-]+)?)*$/', (string) $valore ) && (int) $valore > 0;
}

/**
 * Scrive in .htaccess le regole dei permalink, come fa il pannello salvandoli. Da WP-CLI WordPress
 * non sa che mod_rewrite c'è (got_mod_rewrite() legge i moduli di Apache) e non scriverebbe nulla:
 * l'immagine lo abilita (a2enmod rewrite), quindi lo si dichiara. Tocca solo la sezione
 * «# BEGIN WordPress … # END WordPress»: le altre regole del file restano.
 */
function wpf_scrivi_htaccess(): bool {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	add_filter( 'got_rewrite', '__return_true' );
	// Struttura dei permalink riletta: appena cambiata dall'apply, $wp_rewrite ha ancora quella vecchia
	global $wp_rewrite;
	$wp_rewrite->init();
	flush_rewrite_rules( false );
	return (bool) save_mod_rewrite_rules();
}

/**
 * Blocco contro due esecuzioni contemporanee dello stesso comando. È una riga di wp_options ($opzione)
 * inserita con INSERT IGNORE: il database la accetta una volta sola, quindi solo la prima esecuzione la
 * ottiene (add_option non basta: scrive con ON DUPLICATE KEY UPDATE e si fida della cache). Un blocco più
 * vecchio di $scadenza secondi viene da un'esecuzione interrotta e si toglie; a fine esecuzione si toglie
 * da sé.
 */
function wpf_blocca( string $opzione, int $scadenza ): bool {
	global $wpdb;
	wpf_sblocca( $opzione, time() - $scadenza );
	$preso = $wpdb->query(
		$wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
			$opzione,
			(string) time()
		)
	);
	if ( $preso !== 1 ) {
		return false;
	}
	register_shutdown_function( 'wpf_sblocca', $opzione );
	return true;
}

/** Toglie il blocco $opzione (vedi wpf_blocca); con $prima_di solo uno preso prima di quell'istante. */
function wpf_sblocca( string $opzione, ?int $prima_di = null ): void {
	global $wpdb;
	if ( $prima_di === null ) {
		$wpdb->delete( $wpdb->options, [ 'option_name' => $opzione ] );
	} else {
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
				$opzione,
				$prima_di
			)
		);
	}
	wp_cache_delete( $opzione, 'options' );
}

/**
 * Impedisce due apply nello stesso momento (wpf_blocca). L'init toglie all'avvio del container i blocchi
 * presi prima dell'avvio (vedi wpf_sblocca_apply), perché un apply gira dentro il container e muore con lui.
 */
function wpf_blocca_apply(): bool {
	return wpf_blocca( WPF_OPZIONE_APPLY_IN_CORSO, WPF_APPLY_SCADENZA );
}

/**
 * Toglie il blocco dell'apply. Con $prima_di toglie solo un blocco preso prima di quell'istante: l'init
 * passa l'ora del proprio avvio, così non toglie il blocco di un apply lanciato dall'host mentre l'init sta
 * ancora girando.
 */
function wpf_sblocca_apply( ?int $prima_di = null ): void {
	wpf_sblocca( WPF_OPZIONE_APPLY_IN_CORSO, $prima_di );
}

/*
 * Impedisce due sincronizzazioni delle pagine da Drupal insieme (un lancio a mano e un cron), che
 * creerebbero pagine e allegati doppi (oc:8758). Come per l'apply, l'init toglie all'avvio i blocchi presi
 * prima dell'avvio: anche la sincronizzazione gira dentro il container.
 */
function wpf_blocca_pagine(): bool {
	return wpf_blocca( WPF_OPZIONE_PAGINE_IN_CORSO, WPF_PAGINE_SCADENZA );
}

/** Toglie il blocco delle pagine; con $prima_di solo uno preso prima di quell'istante (come per l'apply). */
function wpf_sblocca_pagine( ?int $prima_di = null ): void {
	wpf_sblocca( WPF_OPZIONE_PAGINE_IN_CORSO, $prima_di );
}

/** Ordina le chiavi degli array associativi, per file con differenze stabili fra un export e l'altro. */
function wpf_ordina( $dati ) {
	if ( ! is_array( $dati ) ) {
		return $dati;
	}
	$dati = array_map( 'wpf_ordina', $dati );
	if ( array_keys( $dati ) !== range( 0, count( $dati ) - 1 ) ) {
		ksort( $dati );
	}
	return $dati;
}

function wpf_json( $dati ): string {
	return json_encode( wpf_ordina( $dati ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
}

/** Vero se due valori sono diversi nella forma dei file di config/ (chiavi ordinate, stesso JSON). */
function wpf_diverso( $a, $b ): bool {
	return wpf_json( $a ) !== wpf_json( $b );
}

/** Nome dell'opzione con le Theme Options di Impreza («usof_options_Impreza»). */
function wpf_nome_theme_options(): string {
	return 'usof_options_' . ( defined( 'US_THEMENAME' ) ? US_THEMENAME : 'Impreza' );
}

<?php
/**
 * Cache delle pagine (oc:9252). La fa il plugin wp-package, che si accende e si spegne dalle sue impostazioni; il child dichiara
 * ciò che il plugin non può sapere: i parametri che legge dall'indirizzo, le impostazioni di servizio, i dati dello shard che
 * tiene in memoria e le pagine da tenere pronte.
 *
 * Con un parametro che nessuno dichiara la pagina si calcola a ogni visita: un filtro nuovo va aggiunto qui, e
 * tests/page-cache-params.php fallisce se manca. Guida: docs/howto/cache-delle-pagine.md.
 *
 * @package forestas-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filtri che le pagine non leggono più dall'indirizzo, per esempio i nomi di prima di oc:9239 quando si toglieranno: i vecchi
 * indirizzi che li hanno ancora ricevono la stessa pagina di quello senza, invece di calcolarne una per ogni combinazione.
 *
 * Nome del filtro => chiavi delle pagine che non lo leggono più (forestas_page_cache_paths()), in tutte le lingue; nessuna chiave vuol dire
 * tutto il sito. News ed eventi hanno gli stessi `tags` e `years`: se cambiano solo le news, `'tags' => [ 'tutte-le-news' ]`. I link
 * che portano a quella pagina con il filtro nell'indirizzo (inc/term-links.php) vanno cambiati insieme.
 *
 * @var array<string, list<string>>
 */
const FORESTAS_PAGE_CACHE_RETIRED_PARAMS = [];

// Pagine tenute pronte senza aspettare una visita, oltre alla home e in tutte le lingue: chiavi di forestas_page_cache_paths().
// Poche: il plugin ne prende 10 in tutto, home comprese, e ognuna si ricalcola dopo ogni svuotamento
const FORESTAS_PAGE_CACHE_PREPARED = [ 'tutte-le-news', 'sentieri' ];

/** @return list<string> Codici delle lingue del sito, o uno vuoto senza WPML. */
function forestas_page_cache_languages(): array {
	return array_map( 'strval', array_keys( (array) apply_filters( 'wpml_active_languages', [] ) ) ) ?: [ '' ];
}

/** Percorso di un indirizzo del sito in una lingua. */
function forestas_page_cache_path( string $url, ?string $lang ): string {
	return trailingslashit( (string) wp_parse_url( (string) apply_filters( 'wpml_permalink', $url, $lang ), PHP_URL_PATH ) );
}

/** @return list<string> Percorsi della home in tutte le lingue. */
function forestas_page_cache_homes(): array {
	return array_map( fn( string $lang ): string => forestas_page_cache_path( home_url( '/' ), $lang ), forestas_page_cache_languages() );
}

/**
 * Percorsi di alcune pagine in tutte le lingue, senza la home: con il suo percorso comincia tutto il sito.
 *
 * @param list<string> $keys Chiavi delle pagine, o tipi di contenuto con un archivio (`da_sapere` per «Tutti i Da sapere»).
 * @return list<string>
 */
function forestas_page_cache_paths( array $keys ): array {
	$ids   = get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_PAGINA, 'meta_value' => $keys, 'meta_compare' => 'IN', 'suppress_filters' => true ] ); // phpcs:ignore WordPress.Arrays, WordPress.DB.SlowDBQuery, WordPressVIPMinimum.Performance.WPQueryParams
	// Un permalink ha il prefisso della lingua corrente, non quello della pagina
	$lang  = fn( int $id ) => apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $id, 'element_type' => 'page' ] ); // phpcs:ignore WordPress.Arrays
	$paths = array_map( fn( int $id ): string => forestas_page_cache_path( (string) get_permalink( $id ), $lang( $id ) ), $ids );
	foreach ( array_filter( $keys, 'post_type_exists' ) as $type ) {
		foreach ( forestas_page_cache_languages() as $code ) {
			$paths[] = forestas_page_cache_path( (string) get_post_type_archive_link( $type ), $code );
		}
	}
	return array_values( array_diff( array_unique( $paths ), forestas_page_cache_homes(), [ '/' ] ) );
}

/**
 * Aggiunge alla configurazione della cache ciò che usa il child.
 *
 * @param array<string, mixed> $config Configurazione del plugin: `list` i parametri con un elenco di valori, dove l'ordine non
 *                                     conta, `text` quelli con un testo.
 * @param array<string, list<string>> $retired Filtri ritirati.
 * @return array<string, mixed>
 */
function forestas_page_cache_config( array $config, array $retired = FORESTAS_PAGE_CACHE_RETIRED_PARAMS ): array {
	$config += array_fill_keys( [ 'list', 'text', 'ignore', 'ignore_on', 'ignored_options', 'tracked_transients', 'prepare' ], [] );
	$gone    = array_keys( array_filter( $retired, fn( array $keys ): bool => [] === $keys ) );
	$list    = [ ...$config['list'], ...array_values( FORESTAS_FILTER_PARAMS ), ...array_keys( FORESTAS_FILTER_PARAMS ) ]; // Nomi di oggi e di prima di oc:9239
	$text    = [ ...$config['text'], FORESTAS_LIST_SEARCH_PARAM, FORESTAS_NOTICES_ORDER ];
	if ( function_exists( 'wmwp_page_cache_facet_params' ) ) {
		// Griglie delle pagine d'elenco e delle pagine delle aree: i filtri vengono dal config.json dello shard
		foreach ( [ ...array_keys( FORESTAS_LISTING_PAGES ), WMWP_AREA_GRID_ID ] as $grid ) {
			$params = wmwp_page_cache_facet_params( wmwp_grid_tracks_facets( (array) wmwp_grid_config( $grid ), 'it' ) );
			$list   = [ ...$list, ...$params['list'] ];
			$text   = [ ...$text, ...$params['text'] ];
		}
	}
	$config['text']   = array_values( array_diff( array_unique( $text ), $gone ) );
	$config['list']   = array_values( array_diff( array_unique( $list ), $config['text'], $gone ) );
	$config['ignore'] = [ ...$config['ignore'], ...$gone ];
	foreach ( array_filter( $retired ) as $name => $keys ) {
		$config['ignore_on'][ $name ] = forestas_page_cache_paths( $keys );
	}
	$config['ignore_on'] = array_filter( $config['ignore_on'] );
	// Si riscrivono a ogni rinnovo senza cambiare le pagine: la copia degli avvisi conta con la sua fonte, gli enti con la loro copia
	$config['ignored_options']    = [ ...$config['ignored_options'], FORESTAS_NOTICES_COPY, FORESTAS_ENTES_STATE_OPTION ];
	$config['tracked_transients'] = [ ...$config['tracked_transients'], FORESTAS_NOTICES_TRANSIENT ];
	if ( defined( 'WMWP_PAGE_CACHE_PREPARE_MAX' ) ) {
		$config['prepare'] = array_values( array_unique( [ ...$config['prepare'], ...forestas_page_cache_homes(), ...forestas_page_cache_paths( FORESTAS_PAGE_CACHE_PREPARED ) ] ) );
	}
	return $config;
}
add_filter( 'wmwp_page_cache_config', fn( array $config ): array => forestas_page_cache_config( $config ) );

<?php
/**
 * Vecchi indirizzi di Drupal dei dettagli (oc:9018): quando il sito prenderà www.sardegnasentieri.it, un link vecchio a
 * un percorso o a un POI con l'alias di Drupal (`/sentieri/…`, `/sentiero/…`, `/itinerario/…`, `/da-vedere/…`, `/poi/…`)
 * porta con un 301 alla pagina nuova dello stesso elemento. Gli indirizzi `/node/<nid>` non sono coperti: lo shard dà solo
 * l'alias (`forestas.url`), e Drupal non li mostra nelle sue pagine.
 *
 * Il child dà al plugin l'indirizzo Drupal di ogni elemento (filtro `wmwp_detail_legacy_paths`): il percorso di
 * `properties.forestas.url`, che l'import scrive dall'alias italiano più recente del nodo. Per la pagina inglese di
 * Drupal (`/en/<alias inglese>`) il percorso di `properties.forestas.url_en` senza `en/`, che lo shard pubblica da
 * oc:9105: l'alias inglese è diverso dall'italiano in 287 POI su 955 e in 150 percorsi su 776 (copia Drupal di UAT,
 * 09/12). Senza `url_en` (nodo senza alias inglese, o shard di prima) la pagina inglese prende lo stesso percorso
 * dell'italiano. Il plugin mette gli indirizzi nello storico prima che servano (POI da pois.geojson a ogni giro, percorsi
 * dal dettaglio letto una volta sola, `wmwp_detail_legacy_done`), con la chiave stabile dell'elemento (il nid,
 * forestas_dettaglio_nid()), e da lì non si cancellano. Un percorso già passato non si rilegge: una modifica di questo
 * filtro, o un dato nuovo dello shard, gli arriva solo cancellando quell'opzione (knowledge 9018).
 *
 * @package forestas-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Host del sito Drupal di cui si portano gli indirizzi vecchi. */
const FORESTAS_DRUPAL_HOSTS = [ 'www.sardegnasentieri.it', 'sardegnasentieri.it' ];

/**
 * Percorso `<base>/<slug>` di un indirizzo di sardegnasentieri.it, senza barre ai lati; con `$prefix` (`en`) il
 * percorso deve cominciare con `<prefix>/`, che si toglie. Stringa vuota per un altro sito o un'altra forma.
 *
 * @param mixed  $url    Indirizzo completo.
 * @param string $prefix Prefisso di lingua di Drupal da togliere, o ''.
 */
function forestas_drupal_path( $url, string $prefix = '' ): string {
	$url  = is_string( $url ) ? trim( $url ) : '';
	$host = '' !== $url ? strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) : '';
	if ( ! in_array( $host, FORESTAS_DRUPAL_HOSTS, true ) ) {
		return '';
	}
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	if ( '' !== $prefix ) {
		if ( 0 !== strpos( $path, $prefix . '/' ) ) {
			return '';
		}
		$path = substr( $path, strlen( $prefix ) + 1 );
	}
	return '' !== $path && 1 === substr_count( $path, '/' ) ? $path : '';
}

/**
 * Indirizzi vecchi di un elemento per il plugin: in italiano il percorso di `forestas.url`, in inglese quello di
 * `forestas.url_en` senza `en/` o, se manca, lo stesso dell'italiano; solo per sardegnasentieri.it e solo nella forma
 * `<base>/<slug>`.
 *
 * @param list<array{lang: string, path: string}> $paths Indirizzi già dati.
 * @param string                                  $type  `track` o `poi`.
 * @param array<string, mixed>                    $props Proprietà dell'elemento.
 * @return list<array{lang: string, path: string}>
 */
function forestas_detail_legacy_paths( array $paths, string $type, array $props ): array {
	$forestas = is_array( $props['forestas'] ?? null ) ? $props['forestas'] : [];
	$path     = forestas_drupal_path( $forestas['url'] ?? '' );
	if ( '' === $path ) {
		return $paths;
	}
	$english = forestas_drupal_path( $forestas['url_en'] ?? '', 'en' );
	$paths[] = [
		'lang' => 'it',
		'path' => $path,
	];
	$paths[] = [
		'lang' => 'en',
		'path' => '' !== $english ? $english : $path,
	];
	return $paths;
}
add_filter( 'wmwp_detail_legacy_paths', 'forestas_detail_legacy_paths', 10, 3 );

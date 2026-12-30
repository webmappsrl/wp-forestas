<?php
/**
 * «Sentieri gestiti» di un ente con la griglia di wp-package (oc:9263): campo «Cerca un percorso», numero dei percorsi,
 * «Elenco | Mappa» e pagine, come nelle pagine delle aree ma senza filtri.
 *
 * Il plugin non conosce gli enti: riceve da qui l'elenco delle tracce (`track_ids` del filter `wmwp_grid_config`) e
 * l'aggancio per togliere risultati a una ricerca (filter `wmwp_grid_text_ids`). La griglia di un ente si chiama
 * `ente-<slug>`: la rotta `wmwp/v1/tracks` ricava i sentieri dal nome, un visitatore non può sceglierli.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Nome della griglia di un ente: questo prefisso e il suo slug. */
const FORESTAS_ENTES_GRID_PREFIX = 'ente-';

/**
 * Configurazione della griglia di un ente (filter `wmwp_grid_config`): quella delle pagine delle aree, senza filtri e con
 * i sentieri di forestas_entes_managed_tracks(), gli stessi che la pagina mostra. L'ente si cerca solo nella copia già
 * scaricata, e l'indice dei dettagli non si ricostruisce: la rotta della griglia è pubblica e parte mentre si scrive, non
 * deve aspettare lo shard (oc:8990).
 *
 * @param array<string, mixed>|null $config Configurazione di altri.
 * @return array<string, mixed>|null
 */
function forestas_entes_grid_config( $config, string $id ) {
	$slug = str_starts_with( $id, FORESTAS_ENTES_GRID_PREFIX ) ? substr( $id, strlen( FORESTAS_ENTES_GRID_PREFIX ) ) : '';
	if ( '' === $slug ) {
		return $config;
	}
	foreach ( forestas_entes_cached() as $ente ) {
		if ( $slug === forestas_entes_slug( $ente ) ) {
			$index = function_exists( 'wmwp_detail_index_stored' ) ? wmwp_detail_index_stored() : null;
			return array_merge(
				forestas_listing_area_config(),
				[
					'facets'    => [],
					'track_ids' => array_column( forestas_entes_managed_rows( $ente, (array) $index ), 'id' ),
					'ente_name' => $ente['name'] ?? '',
				]
			);
		}
	}
	return $config;
}
add_filter( 'wmwp_grid_config', 'forestas_entes_grid_config', 10, 2 );

/**
 * Parole di un testo da confrontare con il nome di un ente: minuscole e senza accenti, di almeno tre lettere («di» non
 * dice nulla). Una parola con i punti vale anche unita: «Fo.Re.S.T.A.S.» è «forestas».
 *
 * @return list<string>
 */
function forestas_entes_name_words( string $text ): array {
	$words = [];
	foreach ( (array) preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $token ) {
		$parts = explode( ' ', wmwp_grid_normalize( (string) $token ) );
		$words = array_merge( $words, [ implode( '', $parts ) ], $parts );
	}
	return array_values( array_unique( array_filter( $words, fn( string $word ) => strlen( $word ) >= 3 ) ) );
}

/**
 * Una parola cercata è fra le parole date, almeno come inizio? Con apostrofo, trattino o punti vale unita («santelena») o
 * con tutte le sue parti («sant» ed «elena»): nei nomi si trovano scritte in tutti e due i modi.
 *
 * @param list<string> $words Parole di forestas_entes_name_words().
 */
function forestas_entes_has_word( string $word, array $words ): bool {
	$starts = fn( string $start ): bool => (bool) array_filter( $words, fn( string $other ) => str_starts_with( $other, $start ) );
	$clean  = wmwp_grid_normalize( $word );
	$joined = str_replace( ' ', '', $clean );
	$parts  = array_filter( explode( ' ', $clean ), fn( string $part ) => strlen( $part ) >= 3 );
	return ( '' !== $joined && $starts( $joined ) ) || ( $parts && ! array_filter( $parts, fn( string $part ) => ! $starts( $part ) ) );
}

/**
 * Regola sul nome dell'ente (filter `wmwp_grid_text_ids`), solo nella griglia di un ente. Lo shard cerca anche nel nome
 * del gestore (oc:9228): qui il gestore è lo stesso per tutti, e cercando il suo nome uscirebbero tutti i sentieri. Una
 * parola del nome dell'ente deve quindi stare nel nome, nel codice o in un luogo del sentiero.
 *
 * Lo shard vuole tutte le parole cercate, quindi la regola non deve cancellare ciò che trova un'altra parola:
 * - una parola dell'ente che nessun suo sentiero ha non conta: «comune di stintino» vale «stintino»;
 * - se le parole dell'ente non lasciano niente, decide l'altra parola: «sentiero F-401» nello Sportello del sentiero.
 * Senza un'altra parola resta zero: «comune» da sola non trova niente.
 *
 * @param list<int>                  $text_ids Id trovati dallo shard.
 * @param string                     $raw      Testo cercato.
 * @param array<string, mixed>       $config   Configurazione della griglia.
 * @param list<array<string, mixed>> $tracks   Tracce della griglia.
 * @return list<int>
 */
function forestas_entes_grid_text_ids( $text_ids, string $raw, array $config, array $tracks ) {
	if ( empty( $config['ente_name'] ) ) {
		return $text_ids;
	}
	$texts = fn( $value ): string => implode( ' ', array_filter( (array) $value, 'is_string' ) );
	// Le parole corte («di») non dicono nulla; un numero sì, anche corto: può essere un codice
	$searched = array_filter(
		(array) preg_split( '/\s+/u', $raw, -1, PREG_SPLIT_NO_EMPTY ),
		fn( $word ) => strlen( str_replace( ' ', '', wmwp_grid_normalize( (string) $word ) ) ) >= 3 || preg_match( '/\d/', (string) $word )
	);
	$name  = forestas_entes_name_words( $texts( $config['ente_name'] ) );
	$named = array_filter( $searched, fn( string $word ) => forestas_entes_has_word( $word, $name ) );
	if ( ! $named ) {
		return $text_ids;
	}
	$words = [];
	foreach ( $tracks as $track ) {
		$words[ (int) $track['id'] ] = forestas_entes_name_words( implode( ' ', [ $texts( $track['name'] ?? '' ), $texts( $track['ref'] ?? '' ), $texts( $track['taxonomyWheres'] ?? [] ) ] ) );
	}
	$kept = null;
	foreach ( $named as $word ) {
		$with_word = array_keys( array_filter( $words, fn( array $list ) => forestas_entes_has_word( $word, $list ) ) );
		if ( $with_word ) {
			$kept = null === $kept ? $with_word : array_intersect( $kept, $with_word );
		}
	}
	$narrowed = array_values( array_intersect( array_map( 'intval', $text_ids ), $kept ?? [] ) );
	return ! $narrowed && count( $searched ) > count( $named ) ? $text_ids : $narrowed;
}
add_filter( 'wmwp_grid_text_ids', 'forestas_entes_grid_text_ids', 10, 4 );

/**
 * Sezione «Sentieri gestiti» della pagina di un ente: la griglia, con il link alla ricerca sotto. Se la griglia non è
 * disponibile restano le card con «Mostra tutti (N)» di oc:8990, mai un messaggio: il plugin senza `track_ids` (per
 * qualche minuto durante un rilascio, o se torna indietro da solo), la copia delle tracce che manca, o nessun sentiero
 * dell'ente ancora nella copia. Se ne manca solo qualcuno esce la griglia, senza quelli fino al rinnovo della copia.
 *
 * @param list<array<string, mixed>> $cards Card di forestas_entes_managed_tracks().
 */
function forestas_entes_grid( string $slug, array $cards ): string {
	$copy = function_exists( 'wmwp_tracks_copy' ) ? wmwp_tracks_copy() : null;
	$html = '';
	// Senza la copia la griglia si chiede lo stesso: è lei che ne programma la ricostruzione
	if ( null === $copy || array_intersect( array_column( $cards, 'id' ), array_column( $copy, 'id' ) ) ) {
		$html = shortcode_exists( 'wmwp_tracks_grid' ) ? do_shortcode( '[wmwp_tracks_grid id="' . esc_attr( FORESTAS_ENTES_GRID_PREFIX . $slug ) . '"]' ) : '';
	}
	return str_contains( $html, 'data-wmwp="search"' ) ? forestas_listing_with_search_link( $html ) : forestas_dettaglio_griglia( $cards, 'percorso', 'forestas-ente-sentieri' );
}

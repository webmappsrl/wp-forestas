<?php
/**
 * Riscrittura dei link interni dei testi importati da Drupal (oc:8758). Un link al sito Drupal diventa
 * il link relativo al contenuto WordPress che porta lo stesso nodo nella stessa lingua (_drupal_nid e
 * _drupal_langcode, di qualunque tipo di post). Se quel contenuto non c'è ancora (per esempio un «da
 * sapere», importato da un altro ticket), il link resta verso Drupal ed è «in attesa»: una
 * sincronizzazione successiva lo sistema da sola. Un link a una pagina di Drupal che non è un contenuto
 * (un modulo, un file) resta verso Drupal e non si sistema da solo: va rifatto quando quella pagina
 * esisterà in WordPress, se un redirect non lo copre. I form /form/segnalazione (nelle pagine App) e
 * /form/valutazione-sentiero restano verso Drupal senza una regola qui: dal cambio di dominio il link arriva
 * a WordPress, che lo porta con un 301 alla pagina Segnalazioni o «Valuta la tua esperienza» (oc:9135,
 * oc:9179, inc/form-pages.php del child), e fino ad allora apre il form di Drupal, che funziona. Lo stesso vale per un vecchio indirizzo di un nodo che su
 * Drupal funziona solo grazie a un redirect (tabella redirect, che non si legge): oggi nei testi non ce
 * ne sono.
 */

require_once __DIR__ . '/drupal.php';

// Indirizzo del sito Drupal, per costruire i link di Drupal che la copia salva senza (collegamenti
// «internal:/…», news-lib.php): devono corrispondere a WPF_LINK_DRUPAL per essere riscritti
const WPF_SITO_DRUPAL = 'https://www.sardegnasentieri.it';

// Prefisso degli indirizzi inglesi in WordPress (WPML, lingua nella cartella)
const WPF_PREFISSO_INGLESE = '/en/';

// Link al sito Drupal, con o senza www e index.php/: gruppo 1 il percorso, gruppo 2 query e ancora
const WPF_LINK_DRUPAL = '~https?://(?:www\.)?sardegnasentieri\.it(?:/index\.php)?(/[^"\'\s?#]*)?([?#][^"\'\s]*)?~i';

/**
 * Riscrive i link nel valore degli href di $html.
 *
 * @param array    $alias da wpf_drupal_alias(): '/percorso' => [ 'nid', 'lingua' ]
 * @param callable $trova fn( int $nid, string $lingua ): ?string, il link relativo del contenuto
 *                        WordPress (anche di una pagina che la sincronizzazione sta per creare)
 * @return array [ 'html' => string, 'riscritti' => string[], 'in_attesa' => string[], 'non_contenuti' => string[] ]
 */
function wpf_link_riscrivi( string $html, array $alias, callable $trova, string $lingua = 'it' ): array {
	$riscritti     = [];
	$in_attesa     = [];
	$non_contenuti = [];
	$html          = preg_replace_callback(
		'#(href\s*=\s*)(["\'])(.*?)\2#is',
		function ( $m ) use ( $alias, $trova, $lingua, &$riscritti, &$in_attesa, &$non_contenuti ) {
			$url = html_entity_decode( $m[3] );
			if ( ! preg_match( WPF_LINK_DRUPAL, $url, $p ) || $p[0] !== trim( $url ) ) {
				return $m[0];
			}
			$nuovo = wpf_link_destinazione( rawurldecode( $p[1] ?? '' ), $alias, $trova, $lingua );
			if ( $nuovo === false ) {
				$non_contenuti[] = $url;
				return $m[0];
			}
			if ( $nuovo === null ) {
				$in_attesa[] = $url;
				return $m[0];
			}
			$nuovo      .= $p[2] ?? '';
			$riscritti[] = "{$url} → {$nuovo}";
			return $m[1] . $m[2] . esc_attr( $nuovo ) . $m[2];
		},
		$html
	);
	return [ 'html' => $html, 'riscritti' => $riscritti, 'in_attesa' => $in_attesa, 'non_contenuti' => $non_contenuti ];
}

/**
 * Link relativo WordPress per un percorso di Drupal: null se il contenuto non c'è ancora, false se il
 * percorso non è un contenuto di Drupal. La home senza lingua, in una pagina inglese, è quella inglese.
 *
 * @return string|null|false
 */
function wpf_link_destinazione( string $percorso, array $alias, callable $trova, string $lingua = 'it' ) {
	$percorso = '/' . trim( $percorso, '/' );
	if ( $percorso === '/' || $percorso === '/en' ) {
		// «/en» qui è il percorso di Drupal, il risultato è l'indirizzo WordPress
		return $percorso === '/en' || $lingua === 'en' ? WPF_PREFISSO_INGLESE : '/';
	}
	$nodo = wpf_link_nodo( $percorso, $alias );
	if ( ! $nodo ) {
		return wpf_link_term_route( $percorso, $trova, $lingua );
	}
	return $trova( $nodo['nid'], $nodo['lingua'] );
}

/**
 * Pagine di Drupal fatte da una view con il tid della tipologia nel percorso (oc:9005): percorso → pagina del sito che
 * ne fa le veci (chiave di config/pagine.json) e parametro del suo filtro. Il valore del filtro è l'identifier che lo
 * shard dà al termine, dal campo `field_geohub_identifier` di Drupal: lo stesso che legge l'import dello shard, così
 * nel codice non c'è nessuna corrispondenza fra tid e attività.
 */
const WPF_LINK_TERM_ROUTES = [
	'sentieri-per-attivita' => [ 'page' => 'sentieri', 'param' => 'activity' ],
];

/**
 * Link relativo del sito per la pagina di una tipologia di Drupal: una view di WPF_LINK_TERM_ROUTES («/sentieri-per-
 * attivita/4825» → «/sentieri/?activity=hiking») o «/taxonomy/term/<tid>» di una tipologia dei «da sapere» (la pagina
 * del termine, che ha quel percorso fra i vecchi indirizzi). null se la pagina del sito non c'è ancora, false se il
 * percorso non è la pagina di una tipologia o il termine non ha un corrispondente.
 *
 * @param callable      $trova      come in wpf_link_destinazione(): il link della pagina del sito dal suo nid
 * @param callable|null $identifier fn( int $tid ): ?string, l'identifier del termine; null = dalla copia Drupal
 * @return string|null|false
 */
function wpf_link_term_route( string $percorso, callable $trova, string $lingua = 'it', ?callable $identifier = null ) {
	if ( preg_match( '#^(?:/en)?/taxonomy/term/(\d+)$#', $percorso, $t ) ) {
		return wpf_link_da_sapere_term( (int) $t[1], $lingua ) ?? false;
	}
	if ( ! preg_match( '#^(?:/en)?/([a-z-]+)/(\d+)$#', $percorso, $m ) || ! isset( WPF_LINK_TERM_ROUTES[ $m[1] ] ) ) {
		return false;
	}
	$route = WPF_LINK_TERM_ROUTES[ $m[1] ];
	$value = ( $identifier ?? 'wpf_link_drupal_term_identifier' )( (int) $m[2] );
	$nid   = wpf_link_page_nid( $route['page'] );
	if ( null === $value || '' === $value || null === $nid ) {
		return false;
	}
	$page = $trova( $nid, $lingua );
	return is_string( $page ) ? add_query_arg( $route['param'], rawurlencode( $value ), $page ) : $page;
}

/** Nid di Drupal di una pagina di config/pagine.json, dalla sua chiave; null se non c'è. */
function wpf_link_page_nid( string $key ): ?int {
	static $nids = null;
	if ( null === $nids ) {
		$cfg  = json_decode( (string) @file_get_contents( WPF_DIR_CONFIG . '/pagine.json' ), true );
		$nids = array_column( (array) ( $cfg['pagine'] ?? [] ), 'nid', 'chiave' );
	}
	return isset( $nids[ $key ] ) ? (int) $nids[ $key ] : null;
}

/**
 * Identifier che lo shard dà ai termini di Drupal (`field_geohub_identifier`), per tid. pagine.php li legge con la sua
 * connessione nella fase di lettura, dentro il controllo degli errori della copia: nella fase di scrittura non si apre
 * nessuna connessione (copia in ricarica = sincronizzazione ferma prima di scrivere). Senza lettura preventiva (un test)
 * si apre una connessione qui.
 *
 * @return array<int, string>
 */
function wpf_link_drupal_term_identifiers( ?mysqli $db = null ): array {
	static $identifiers = null;
	if ( null !== $db || null === $identifiers ) {
		$rows        = wpf_drupal_righe( $db ?? wpf_drupal_connessione(), 'SELECT entity_id, field_geohub_identifier_value AS identifier FROM taxonomy_term__field_geohub_identifier WHERE deleted = 0' );
		$identifiers = array_column( $rows, 'identifier', 'entity_id' );
	}
	return $identifiers;
}

/** Identifier che lo shard dà a un termine di Drupal (`field_geohub_identifier`), dalla copia Drupal; null se non c'è. */
function wpf_link_drupal_term_identifier( int $tid ): ?string {
	$value = wpf_link_drupal_term_identifiers()[ $tid ] ?? null;
	return null !== $value && '' !== trim( (string) $value ) ? trim( (string) $value ) : null;
}

/**
 * Link relativo della pagina di una tipologia dei «da sapere» che ha «taxonomy/term/<tid>» fra i vecchi indirizzi
 * (WPF_META_ALIAS_DRUPAL), nella lingua del testo; null se non c'è. Il termine tradotto se c'è, altrimenti l'originale,
 * che il sito mostra anche sotto /en/; da WP-CLI WPML non mette il prefisso della lingua, e lo si aggiunge qui.
 */
function wpf_link_da_sapere_term( int $tid, string $lingua ): ?string {
	$terms = get_terms( [ 'taxonomy' => 'tipologia_da_sapere', 'hide_empty' => false, 'number' => 1, 'meta_query' => [ [ 'key' => WPF_META_ALIAS_DRUPAL, 'value' => '"taxonomy/term/' . $tid . '"', 'compare' => 'LIKE' ] ] ] );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	$id   = (int) apply_filters( 'wpml_object_id', $terms[0]->term_id, 'tipologia_da_sapere', true, WPF_LINGUE_WPML[ $lingua ] ?? $lingua );
	$link = get_term_link( $id, 'tipologia_da_sapere' );
	if ( ! is_string( $link ) ) {
		return null;
	}
	$link = wp_make_link_relative( $link );
	return 'it' === $lingua || str_starts_with( $link, WPF_PREFISSO_INGLESE ) ? $link : rtrim( WPF_PREFISSO_INGLESE, '/' ) . $link;
}

/**
 * Il nodo Drupal di un percorso, [ 'nid', 'lingua' ], o null se il percorso non è un contenuto. Un alias
 * «und» vale per tutte le lingue: «/en/<alias>» è la versione inglese dello stesso nodo. Come Drupal,
 * che cerca l'alias nel database con un confronto che ignora accenti e maiuscole, un link a
 * «/da-sapere/cosè-…» trova l'alias «/da-sapere/cose-…».
 */
function wpf_link_nodo( string $percorso, array $alias ): ?array {
	if ( preg_match( '#^(?:/(en))?/node/(\d+)$#', $percorso, $n ) ) {
		return [ 'nid' => (int) $n[2], 'lingua' => $n[1] ?: 'it' ];
	}
	// L'elenco ha anche le forme normalizzate degli alias (wpf_drupal_alias)
	$trova = fn( string $p ) => $alias[ $p ] ?? $alias[ wpf_drupal_normalizza_alias( $p ) ] ?? null;
	if ( $nodo = $trova( $percorso ) ) {
		return $nodo;
	}
	// «/en/» di Drupal (lingua nel percorso), non quello di WordPress
	if ( str_starts_with( $percorso, '/en/' ) && ( $nodo = $trova( substr( $percorso, 3 ) ) ) ) {
		return [ 'nid' => $nodo['nid'], 'lingua' => 'en' ];
	}
	return null;
}


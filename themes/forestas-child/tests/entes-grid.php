<?php
/**
 * Test (oc:9263): griglia dei «Sentieri gestiti» di un ente. Configurazione per `ente-<slug>` (solo le tracce con ruolo
 * `gestore`, senza filtri, con la mappa) dalla copia degli enti e senza mai chiamare lo shard; regola sul nome dell'ente
 * nel testo cercato, solo nelle griglie degli enti; card di oc:8990 se la griglia non è disponibile.
 * Copie degli enti e delle tracce, indice dei dettagli, ricerca dello shard e giri di WP-Cron sono finti: nessuna option
 * scritta.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/entes-grid.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128), come gli altri test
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
foreach ( [ 'forestas_entes_grid_config', 'forestas_entes_name_words', 'forestas_entes_has_word', 'forestas_entes_grid_text_ids', 'forestas_entes_grid', 'wmwp_grid_config_tracks' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

// Tracce: id, nome italiano, codice, luoghi. La 5 non ha una pagina di dettaglio, la 6 è di un altro ente
$rows  = [
	1 => [ 'Anello della Pineta', 'A 101', [ 'Sassari', 'Alghero' ] ],
	2 => [ 'Area pic-nic Forestas - Laguna', 'A 102', [ 'Oristano' ] ],
	3 => [ 'Bosco del Comune', 'A 103', [ 'Forestello' ] ],
	4 => [ 'Cala Bianca', 'FORESTAS 4', [ 'Nuoro' ] ],
	5 => [ 'Senza pagina', 'A 105', [ 'Nuoro' ] ],
	6 => [ 'Sentiero di un altro ente', 'A 106', [ 'Nuoro', 'Prova' ] ],
];
$copy  = [];
$urls  = [];
$items = [];
foreach ( $rows as $id => $row ) {
	$copy[]       = [
		'id'                 => $id,
		'name'               => [ 'it' => $row[0], 'en' => 2 === $id ? 'Forestas picnic area' : '' ],
		'ref'                => $row[1],
		'feature_image'      => '',
		'distance'           => 4.5,
		'duration_forward'   => 90.0,
		'ascent'             => 0.0,
		'layers'             => [ 11 ],
		'terms'              => [],
		'taxonomyActivities' => [],
		'taxonomyWheres'     => $row[2],
		'taxonomyIcons'      => [],
	];
	$items[ $id ] = [ 'names' => [ 'it' => $row[0] ], 'source' => null ];
	if ( 5 !== $id ) {
		$urls[ $id ] = [ 'it' => 'sentiero/prova-' . $id, 'en-us' => 'trail/test-' . $id ];
	}
}
$track  = fn( int $id, array $roles ) => [ 'id' => $id, 'ref' => $rows[ $id ][1], 'name' => [ 'it' => $rows[ $id ][0] ], 'roles' => $roles, 'created_at' => '2024-01-0' . $id . ' 10:00:00' ];
$agency = [
	'id'     => 9001,
	'slug'   => 'agenzia-di-prova',
	'name'   => [ 'it' => 'Agenzia Fo.Re.S.T.A.S. di Prova', 'en' => 'Forest Agency' ],
	'tracks' => [ $track( 1, [ 'gestore' ] ), $track( 2, [ 'gestore', 'manutentore' ] ), $track( 3, [ 'gestore' ] ), $track( 4, [ 'gestore' ] ), $track( 5, [ 'gestore' ] ), $track( 6, [ 'manutentore' ] ) ],
];
$plain  = [ 'id' => 9002, 'slug' => 'comune-di-prova', 'name' => [ 'it' => 'Comune di Prova' ], 'tracks' => [ $track( 6, [ 'gestore' ] ) ] ];

$entes_copy  = [ 'data' => [ $agency, $plain ] ];
$tracks_copy = $copy;
$http        = [];
$found       = [ 1, 2, 3, 4, 6 ];
add_filter( 'pre_option_' . FORESTAS_ENTES_OPTION, function () use ( &$entes_copy ) { return $entes_copy; } );
add_filter( 'pre_option_' . WMWP_TRACKS_COPY_OPTION, function () use ( &$tracks_copy ) { return $tracks_copy; } );
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) use ( &$http, &$found ) {
		$http[] = (string) $url;
		if ( false === strpos( (string) $url, 'query=' ) ) {
			return new WP_Error( 'test_entes_grid', 'richiesta HTTP bloccata dal test' );
		}
		$hits = array_map( fn( $id ) => [ '_source' => [ 'id' => $id ] ], $found );
		return [ 'headers' => [], 'body' => wp_json_encode( [ 'hits' => [ 'hits' => $hits ] ] ), 'response' => [ 'code' => 200, 'message' => 'OK' ], 'cookies' => [], 'filename' => null ];
	},
	10,
	3
);
add_filter( 'pre_schedule_event', '__return_true' );
$GLOBALS['wmwp_detail_index_memo'] = [ 'config' => wmwp_detail_base_signature(), 'langs' => [ 'it', 'en-us' ], 'paths' => [], 'urls' => [ 'track' => $urls ], 'items' => [ 'track' => $items ], 'counts' => [ 'track' => 6 ], 'count' => 6 ];
forestas_entes_copy( true );
wmwp_tracks_copy( true );

$route = function ( array $params ): WP_REST_Response {
	$request = new WP_REST_Request( 'GET', '/wmwp/v1/tracks' );
	$request->set_query_params( $params + [ 'lang' => 'it' ] );
	return rest_do_request( $request );
};
$ids   = fn( array $params ) => array_column( (array) ( $route( $params + [ 'map' => '1' ] )->get_data()['items'] ?? [] ), 'id' );

// 1. Configurazione: solo i sentieri gestiti che la pagina mostra, mappa accesa, nessun filtro
$config = wmwp_grid_config( 'ente-agenzia-di-prova' );
$check( is_array( $config ) && [ 1, 2, 3, 4 ] === ( function ( $list ) { sort( $list ); return $list; } )( (array) ( $config['track_ids'] ?? [] ) ), 'configurazione: solo i sentieri gestiti con una pagina' );
$check( [] === ( $config['facets'] ?? null ) && true === ( $config['map'] ?? null ) && FORESTAS_ITEMS_PER_PAGE === ( $config['per_page'] ?? null ), 'configurazione: nessun filtro, mappa accesa, 12 per pagina' );
$check( forestas_listing_area_config()['search_label'] === ( $config['search_label'] ?? null ) && forestas_listing_area_config()['nouns'] === ( $config['nouns'] ?? null ), 'configurazione: campo e nomi delle pagine delle aree' );
$check( [ 1, 2, 3, 4 ] === $ids( [ 'grid' => 'ente-agenzia-di-prova' ] ), 'rotta: i sentieri dell\'ente, nell\'ordine della copia' );
$check( [ 6 ] === $ids( [ 'grid' => 'ente-comune-di-prova' ] ), 'rotta: un altro ente ha i suoi' );
$english = array_column( (array) ( $route( [ 'grid' => 'ente-agenzia-di-prova', 'map' => '1', 'lang' => 'en' ] )->get_data()['items'] ?? [] ), 'url', 'id' );
$check( str_contains( (string) ( $english[1] ?? '' ), '/en/trail/test-1/' ), 'rotta in inglese: la card porta alla pagina inglese (' . ( $english[1] ?? '' ) . ')' );
$check( 404 === $route( [ 'grid' => 'ente-che-non-c-e' ] )->get_status() && 404 === $route( [ 'grid' => 'ente-' ] )->get_status(), 'rotta: ente sconosciuto o senza slug, 404' );
$other = [ 'type' => 'tracks' ];
$check( $other === forestas_entes_grid_config( $other, 'un-altra-griglia' ), 'configurazione: le altre griglie restano come sono' );

// 2. Parole del nome: minuscole, senza accenti, almeno tre lettere, con i punti anche unite
$check( [] === array_diff( [ 'agenzia', 'forestas', 'prova' ], forestas_entes_name_words( 'Agenzia Fo.Re.S.T.A.S. di Prova' ) ), 'parole del nome: «Fo.Re.S.T.A.S.» vale «forestas»' );
$check( ! in_array( 'di', forestas_entes_name_words( 'Agenzia Fo.Re.S.T.A.S. di Prova' ), true ) && [] === forestas_entes_name_words( ' di, e ' ), 'parole del nome: quelle corte non contano' );

// 3. Testo cercato: una parola del nome dell'ente vale solo se è nel nome, nel codice o in un luogo del sentiero
$search = fn( string $text, string $grid = 'ente-agenzia-di-prova' ) => ( function ( $list ) { sort( $list ); return $list; } )( $ids( [ 'grid' => $grid, 'q' => $text ] ) );
$check( [ 2, 4 ] === $search( 'forestas' ), 'cerco «forestas»: nel nome (2) e nel codice (4), non perché l\'ente li gestisce: ' . implode( ',', $search( 'forestas' ) ) );
$check( [ 2, 4 ] === $search( 'Fo.Re.S.T.A.S.' ), 'cerco «Fo.Re.S.T.A.S.»: come «forestas»' );
$check( [ 2, 3, 4 ] === $search( 'fores' ), 'cerco l\'inizio «fores»: anche il luogo «Forestello» (3)' );
$check( [] === $search( 'agenzia' ), 'cerco «agenzia»: solo nel nome dell\'ente, nessun sentiero' );
$check( [ 2, 4 ] === $search( 'laguna forestas' ) && [ 2, 4 ] === $search( 'sentiero forestas' ), 'cerco anche una parola che non è dell\'ente: quella dell\'ente restringe ancora' );
$check( [ 1, 2, 3, 4 ] === $search( 'agenzia A-101' ) && [ 1, 2, 3, 4 ] === $search( 'agenzia 40' ), 'una parola dell\'ente che non sta in nessun sentiero, con un codice o un numero: i risultati dello shard come sono' );
$found = [ 1, 6 ];
$check( [ 1 ] === $search( 'forestas pineta' ), 'se la parola dell\'ente non lascia niente, decide l\'altra' );
// Testi mai cercati sopra: il plugin tiene in memoria gli id di un testo
$check( [] === $search( 'foresta' ) && [] === $search( 'foresta di' ), 'senza un\'altra parola resta zero' );
$found = [ 1, 2, 3, 4, 6 ];
$check( [ 2, 4 ] === $search( 'agenzia di forestas' ), 'cerco solo parole dell\'ente: quella che non sta in nessun sentiero («agenzia») non conta' );
$check( [] === $search( 'agenzia prova' ), 'cerco solo parole dell\'ente che non stanno in nessun sentiero: nessuno' );
$check( [ 1, 2, 3, 4 ] === $search( 'pineta' ), 'cerco una parola che non è dell\'ente: i risultati dello shard come sono' );
$check( [ 1, 2, 3, 4 ] === $search( 'di' ), 'cerco una parola corta: i risultati dello shard come sono' );
$check( [] === $search( 'comune', 'ente-comune-di-prova' ), 'un altro ente: vale il suo nome' );
$check( [ 6 ] === $search( 'comune di prova', 'ente-comune-di-prova' ), 'cerco il nome intero di un Comune: i sentieri che stanno lì' );
// Una parola con apostrofo, trattino o punti vale unita, oppure con tutte le sue parti
$one = fn( string $ente, string $text, string $name ) => [ 1 ] === forestas_entes_grid_text_ids( [ 1 ], $text, [ 'ente_name' => [ 'it' => $ente ] ], [ [ 'id' => 1, 'name' => [ 'it' => $name ] ] ] );
$check( $one( 'Parco Molentargius-Le Saline', 'Molentargius-Le Saline', 'Molentargius - Le Saline, anello' ), 'trattino: «Molentargius-Le» è «Molentargius - Le»' );
$check( $one( 'Comune di Sant\'Elena', 'sant\'elena', 'Torre Sant\' Elena' ) && $one( 'Comune di Sant\'Elena', 'santelena', 'Torre Sant\'Elena' ), 'apostrofo: con lo spazio o senza' );
$check( ! $one( 'Comune di Sant\'Elena', 'sant\'elena', 'Torre di Elena' ) && ! $one( 'Agenzia Fo.Re.S.T.A.S.', 'Fo.Re.S.T.A.S.', 'Anello della Foresta' ), 'non basta una parte sola' );
$all_ids = [ 1, 2, 3, 4, 6 ];
$check( $all_ids === forestas_entes_grid_text_ids( $all_ids, 'forestas', [ 'type' => 'tracks', 'layer' => 11 ], $copy ), 'fuori dalle pagine degli enti la regola non vale' );

// 4. Mai una richiesta degli enti allo shard da una griglia, nemmeno senza la copia
// Con un token e senza attese: qui la pagina di un ente chiamerebbe lo shard
putenv( 'WP_API_TOKEN=token-di-prova' );
$never_checked = fn() => [];
add_filter( 'pre_option_' . FORESTAS_ENTES_STATE_OPTION, $never_checked );
add_filter( 'transient_' . FORESTAS_ENTES_RETRY, '__return_false' );
$http       = [];
$entes_copy = 'nessuna copia';
forestas_entes_copy( true );
$check( 404 === $route( [ 'grid' => 'ente-agenzia-di-prova' ] )->get_status() && [] === $http, 'senza la copia degli enti: 404 e nessuna richiesta (' . implode( ', ', $http ) . ')' );
$entes_copy = [ 'data' => [ $agency, $plain ] ];
forestas_entes_copy( true );
$check( true === forestas_entes_overdue() && [ 1, 2, 3, 4 ] === $ids( [ 'grid' => 'ente-agenzia-di-prova' ] ) && [] === $http, 'copia degli enti da rinnovare: i sentieri della copia e nessuna richiesta (' . implode( ', ', $http ) . ')' );
remove_filter( 'pre_option_' . FORESTAS_ENTES_STATE_OPTION, $never_checked );
remove_filter( 'transient_' . FORESTAS_ENTES_RETRY, '__return_false' );
putenv( 'WP_API_TOKEN' );

// 4b. Indice dei dettagli scaduto: la griglia usa l'ultimo buono e non lo ricostruisce, che vorrebbe dire aspettare lo shard
$index      = $GLOBALS['wmwp_detail_index_memo'];
$last_index = fn() => $index;
$GLOBALS['wmwp_detail_index_memo'] = null;
add_filter( 'pre_option_' . WMWP_DETAIL_INDEX_LAST, $last_index );
add_filter( 'pre_option_' . WMWP_DETAIL_REBUILT_AT, '__return_zero' );
add_filter( 'transient_' . WMWP_DETAIL_INDEX_LOCK, '__return_false' );
$http = [];
$check( [ 1, 2, 3, 4 ] === $ids( [ 'grid' => 'ente-agenzia-di-prova' ] ) && [] === $http, 'indice dei dettagli scaduto: i sentieri dell\'ultimo indice e nessuna richiesta (' . implode( ', ', $http ) . ')' );
remove_filter( 'pre_option_' . WMWP_DETAIL_INDEX_LAST, $last_index );
remove_filter( 'pre_option_' . WMWP_DETAIL_REBUILT_AT, '__return_zero' );
remove_filter( 'transient_' . WMWP_DETAIL_INDEX_LOCK, '__return_false' );
$GLOBALS['wmwp_detail_index_memo'] = $index;

// 5. Sezione della pagina: griglia con il link alla ricerca; card di oc:8990 se la griglia non c'è
$cards = forestas_entes_managed_tracks( $agency );
wmwp_grid_rendered( false );
$html = forestas_entes_grid( 'agenzia-di-prova', $cards );
$check( str_contains( $html, 'data-wmwp="search"' ) && ! str_contains( $html, 'id="forestas-ente-sentieri"' ), 'pagina: la griglia' );
$check( '' === forestas_search_url() || str_contains( $html, 'forestas-search-link' ), 'pagina: «Vai alla ricerca» sotto la griglia' );
$is_fallback = fn( string $output ) => str_contains( $output, 'id="forestas-ente-sentieri"' ) && 4 === substr_count( $output, 'forestas-card__titolo' ) && ! str_contains( $output, 'data-wmwp="search"' ) && ! str_contains( $output, 'wmwp-grid__message' ) && ! str_contains( $output, 'forestas-search-link' );
// Il plugin senza `track_ids` (durante un rilascio) risponde con il suo messaggio: qui lo stesso, senza elenco né layer
$old_plugin = function ( $config ) {
	unset( $config['track_ids'] );
	return $config;
};
add_filter( 'wmwp_grid_config', $old_plugin, 99 );
wmwp_grid_rendered( false );
$check( $is_fallback( forestas_entes_grid( 'agenzia-di-prova', $cards ) ), 'pagina con il plugin vecchio: le card di prima, nessun messaggio' );
remove_filter( 'wmwp_grid_config', $old_plugin, 99 );
$tracks_copy = [ $copy[5] ];
wmwp_tracks_copy( true );
wmwp_grid_rendered( false );
$check( $is_fallback( forestas_entes_grid( 'agenzia-di-prova', $cards ) ), 'pagina con sentieri non ancora nella copia: le card di prima, non «0 percorsi»' );

$tracks_copy = null;
wmwp_tracks_copy( true );
wmwp_grid_rendered( false );
$check( $is_fallback( forestas_entes_grid( 'agenzia-di-prova', $cards ) ), 'pagina senza la copia delle tracce: le card di prima' );

unset( $GLOBALS['wmwp_detail_index_memo'] );
if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

<?php
/**
 * Test (oc:8969): dati del dettaglio di percorsi e POI letti dal JSON dello shard in un solo punto (inc/dettaglio.php).
 * Una traccia completa e una vuota (dettaglio di ripiego o traccia nuova): tipo, colori, enti nel formato nuovo
 * (`organizations`) e in quello vecchio (`entities`, senza nome), tabelle con il trattino per i dati assenti, correlati,
 * testi nella lingua con ripiego sull'italiano. Nessun avviso PHP.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/dettaglio.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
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
set_error_handler(
	function ( $errno, $message, $file, $line ) use ( &$failures ) {
		$failures[] = "avviso PHP: {$message} ({$file}:{$line})";
		return true;
	}
);

if ( ! function_exists( 'forestas_dettaglio_tipo' ) ) {
	echo "FAIL: forestas_dettaglio_tipo non esiste\n";
	exit( 1 );
}

$completa = [
	'type'    => 'track',
	'id'      => 520,
	'lang'    => 'it',
	'feature' => [
		'properties' => [
			'ref'           => 'B 532A',
			'from'          => 'Dispensa Su Carcinargiu',
			'to'            => 'Paule Mundugia',
			'roundtrip'     => false,
			'taxonomies'    => [
				'route-type'        => [ [ 'identifier' => 'route-type-walk', 'name' => [ 'it' => 'Cammino', 'en' => 'Walk' ] ] ],
				'validation-status' => [ [ 'identifier' => 'validation-status-4', 'name' => [ 'it' => '4 — Iter di accatastamento completato (inserito nel catasto regionale)' ] ] ],
			],
			'forestas'      => [
				'registry_code' => 'Z-NU-B-532A',
				'survey_date'   => '2009-08-12',
				'roadbook'      => [ 'it' => [ '<p>Primo tratto</p>', '<p>Secondo tratto</p>' ], 'en' => [ '<p>First</p>' ] ],
				'inclusivity'   => [ 'score' => 90, 'class' => 'A1' ],
				'organizations' => [
					'surveyor' => [ [ 'id' => 3, 'name' => [ 'it' => 'Forestas Lanusei' ], 'slug' => 'forestas-lanusei' ] ],
					'manager'  => [ [ 'id' => 31, 'name' => [ 'it' => 'Comune di Talana' ], 'slug' => 'comune-di-talana' ] ],
				],
				'nearby_tracks' => [
					[ 'id' => 260, 'ref' => null, 'name' => [ 'it' => 'Ogliastra' ], 'route_type' => [ 'identifier' => 'route-type-itinerary', 'name' => [ 'it' => 'Itinerario' ] ], 'feature_image' => [ 'thumbnail' => 'http://x/t.jpg' ], 'distance' => 12.4, 'duration_forward' => 300 ],
					[ 'id' => 261, 'name' => [ 'it' => 'Senza foto' ] ],
				],
			],
			'related_pois'  => [
				[ 'properties' => [ 'id' => 9, 'name' => [ 'it' => 'Nuraghe' ], 'feature_image' => [ 'thumbnail' => 'http://x/n.jpg' ], 'taxonomy' => [ 'poi_type' => [ 'name' => [ 'it' => 'Nuraghi' ] ] ] ] ],
			],
		],
	],
];
$vuota    = [
	'type'    => 'track',
	'id'      => 7,
	'lang'    => 'it',
	'feature' => [ 'properties' => [ 'id' => 7, 'name' => [ 'it' => 'Nuova' ] ] ],
];
$poi      = [
	'type'    => 'poi',
	'id'      => 9,
	'lang'    => 'it',
	'feature' => [ 'properties' => [ 'id' => 9 ] ],
];

// Config.json di UAT del 24/11 (fixture del plugin): nomi delle scale e layer non dipendono dalla copia del sito (oc:9018)
// Option e transient veri rimessi com'erano alla fine, anche se il test si interrompe con un errore (review interna di
// oc:9018: un'interruzione lasciava la fixture di UAT al posto della copia del sito). Un errore fatale di WordPress
// chiude il processo prima delle funzioni di shutdown: per questo il gestore delle eccezioni
$salvati = [];
// I conteggi dopo la copia: rimettere la copia li ricalcola senza la data di accettazione (oc:9005), poi si rimettono loro
foreach ( [ WMWP_APP_CONFIG_OPTION, WMWP_TRACKS_COPY_OPTION, WMWP_TRACKS_COUNTS_OPTION ] as $nome ) {
	$salvati[ $nome ] = get_option( $nome, null );
}
$transient_salvati = [];
foreach ( [ FORESTAS_SEARCH_LAYERS_TRANSIENT, FORESTAS_SEARCH_LAYERS_FAILED ] as $nome ) {
	$transient_salvati[ $nome ] = get_transient( $nome );
}
$ripristina_config = function () use ( $salvati, $transient_salvati ) {
	foreach ( $salvati as $nome => $valore ) {
		null === $valore ? delete_option( $nome ) : update_option( $nome, $valore, false );
	}
	foreach ( $transient_salvati as $nome => $valore ) {
		false === $valore ? delete_transient( $nome ) : set_transient( $nome, $valore, HOUR_IN_SECONDS );
	}
};
set_exception_handler(
	function ( Throwable $e ) use ( $ripristina_config ) {
		$ripristina_config();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);
update_option( WMWP_APP_CONFIG_OPTION, [ 'url' => wmwp_app_config_url(), 'config' => json_decode( (string) file_get_contents( WMWP_PATH . 'tests/fixtures/config-uat.json' ), true ) ], false );
// Senza la copia delle tracce del plugin (oc:9003): qui si prova la corrispondenza route-type → layer scaricata
delete_option( WMWP_TRACKS_COPY_OPTION );
delete_transient( FORESTAS_SEARCH_LAYERS_TRANSIENT );

// 1. Tipo e colori
$check( 'cammino' === forestas_dettaglio_tipo( $completa ), 'tipo dal route-type' );
// oc:9018: senza route-type, o con un route-type che il child non conosce, il tipo è «altro», mai «sentiero»
$check( 'altro' === forestas_dettaglio_tipo( $vuota ), 'senza route-type → altro' );
$check( 'altro' === forestas_route_type_kind( 'route-type-ippovia' ), 'route-type nuovo → altro' );
// Nome del tipo: quello dello shard; senza nome, il nome del tipo del child, mai vuoto (review interna: lo screen reader
// leggeva «, »)
$check( 'Ippovia' === forestas_dettaglio_nome_tipo( [ 'taxonomies' => [ 'route-type' => [ [ 'identifier' => 'route-type-ippovia', 'name' => [ 'it' => 'Ippovia' ] ] ] ] ], 'altro' ), 'nome del tipo dallo shard' );
$check( 'Percorso' === forestas_dettaglio_nome_tipo( [], 'altro' ) && 'Cammino' === forestas_dettaglio_nome_tipo( [ 'taxonomies' => [ 'route-type' => [ [ 'identifier' => 'route-type-walk' ] ] ] ], 'cammino' ), 'nome del tipo senza nome dello shard' );
$check( [ 'colore' => '#1A1A1A', 'fascia' => '#F2F2F2' ] === forestas_dettaglio_colori( 'altro' ), 'tipo sconosciuto: colore neutro del testo' );
$check( 'Il percorso in breve' === forestas_dettaglio_titolo_breve( 'altro' ), 'tipo sconosciuto: «Il percorso in breve»' );
$check( false === strpos( forestas_dettaglio_percorso( 'altro', 'X' ), '›</span><a' ), 'tipo sconosciuto: breadcrumb senza pagina d\'elenco' );
$check( 'poi' === forestas_dettaglio_tipo( $poi ), 'POI' );
$check( [ 'colore' => '#1A416F', 'fascia' => '#E8ECF1' ] === forestas_dettaglio_colori( 'cammino' ), 'colori del cammino' );
$check( '#B7127F' === forestas_dettaglio_colori( 'poi' )['colore'], 'colore del POI' );

// 1b. Nome del cammino nella testata: il layer di tipologia (`layer_name`, oc:8959), solo per i cammini
$check( [ 'testo' => 'Cammini di Sardegna', 'lingua' => 'it' ] === forestas_dettaglio_nome_cammino( [ 'layer_name' => [ 'it' => 'Cammini di Sardegna', 'en' => ' ' ] ], 'cammino', 'en' ), 'nome del cammino, con la lingua del ripiego' );
$check( '' === forestas_dettaglio_nome_cammino( [ 'layer_name' => [ 'it' => 'Sentieri' ] ], 'sentiero', 'it' )['testo'], 'sentiero: il layer è solo il nome del tipo' );
$check( '' === forestas_dettaglio_nome_cammino( [], 'cammino', 'it' )['testo'], 'cammino senza layer_name' );

// 1c. Chiave stabile dei dettagli per il plugin (filtro wmwp_detail_source): il nid di Drupal, che non cambia con il
// reset notturno degli id dello shard
$check( '137' === forestas_dettaglio_nid( '', 'poi', [ 'forestas' => [ 'sardegnasentieri_id' => '137' ] ] ), 'nid dal forestas del dettaglio' );
$check( '4076' === forestas_dettaglio_nid( '', 'track', [ 'sardegnasentieri_id' => 4076 ] ), 'nid piatto dell\'indice Elasticsearch' );
$check( '5646' === forestas_dettaglio_nid( '5646', 'poi', [ 'out_source_feature_id' => '5646' ] ), 'pois.geojson prima del reimport: resta out_source_feature_id' );
$check( '' === forestas_dettaglio_nid( '', 'track', [ 'forestas' => [ 'sardegnasentieri_id' => null ] ] ), 'traccia che non viene da Drupal' );
$check( false !== has_filter( 'wmwp_detail_source', 'forestas_dettaglio_nid' ), 'filtro wmwp_detail_source agganciato' );

// 2. Testi nella lingua con ripiego; le liste di blocchi si uniscono
$check( "<p>Primo tratto</p>\n<p>Secondo tratto</p>" === forestas_dettaglio_testo( $completa['feature']['properties']['forestas']['roadbook'], 'it' ), 'roadbook italiano' );
$check( '<p>First</p>' === forestas_dettaglio_testo( $completa['feature']['properties']['forestas']['roadbook'], 'en' ), 'roadbook inglese' );
$check( 'Solo' === forestas_dettaglio_testo( [ 'it' => 'Solo', 'en' => ' ' ], 'en' ), 'inglese vuoto → italiano' );
$check( '' === forestas_dettaglio_testo( null, 'it' ), 'niente → stringa vuota' );

// 2b. Blocchi Dettaglio (`config_detail`, oc:8959): le righe dei blocchi `info` in un solo elenco, come le mostra la
// webapp; titolo e testo nella lingua con ripiego sull'italiano; righe senza testo e altri tipi di blocco si saltano
$blocchi_p = [
	'config_detail' => [
		[
			'box_type' => 'info',
			'items'    => [
				[ 'title' => [ 'it' => 'Tappa 1', 'en' => 'Stage 1' ], 'content' => [ 'it' => '<p>Lasciata Nuxis</p>', 'en' => '<p>Leaving Nuxis</p>' ] ],
				[ 'title' => [ 'it' => 'Tappa 2' ], 'content' => [ 'it' => '<p>Ritornati sulla strada</p>' ] ],
				[ 'title' => [ 'it' => 'Vuota' ], 'content' => [ 'it' => ' ' ] ],
			],
		],
		[ 'box_type' => 'graph', 'items' => [ [ 'title' => [ 'it' => 'No' ], 'content' => [ 'it' => '<p>No</p>' ] ] ] ],
		[ 'box_type' => 'info', 'items' => [ [ 'title' => [ 'it' => 'Da sapere' ], 'content' => [ 'it' => '<p>Acqua</p>' ] ] ] ],
	],
];
$check(
	[
		[ 'titolo' => 'Tappa 1', 'lingua' => 'it', 'testo' => '<p>Lasciata Nuxis</p>' ],
		[ 'titolo' => 'Tappa 2', 'lingua' => 'it', 'testo' => '<p>Ritornati sulla strada</p>' ],
		[ 'titolo' => 'Da sapere', 'lingua' => 'it', 'testo' => '<p>Acqua</p>' ],
	] === forestas_dettaglio_blocchi( $blocchi_p, 'it' ),
	'blocchi info in un solo elenco, righe vuote e altri tipi saltati'
);
$inglese = forestas_dettaglio_blocchi( $blocchi_p, 'en' );
$check( 'Stage 1' === ( $inglese[0]['titolo'] ?? '' ) && '<p>Leaving Nuxis</p>' === ( $inglese[0]['testo'] ?? '' ), 'blocchi in inglese' );
$check( 'Tappa 2' === ( $inglese[1]['titolo'] ?? '' ) && 'it' === ( $inglese[1]['lingua'] ?? '' ) && '<div lang="it"><p>Ritornati sulla strada</p></div>' === ( $inglese[1]['testo'] ?? '' ), 'riga senza inglese → italiano, marcato lang="it"' );
$check( [] === forestas_dettaglio_blocchi( [], 'it' ) && [] === forestas_dettaglio_blocchi( [ 'config_detail' => 'x' ], 'it' ), 'senza config_detail, nessun blocco' );

// 2c. Accessibilità dei testi ricchi: titoli rinumerati sotto quello del blocco (h4 in giù, senza salti, WCAG 1.3.1)
// e lingua vera sul testo che ripiega su un'altra lingua (WCAG 3.1.2)
$ricco = forestas_dettaglio_ricco( [ 'it' => '<h4>Uno</h4><p>a</p><h3 class="x">Due</h3><h5>Tre</h5><h4>Quattro</h4><h6>Cinque</h6>' ], 'it' );
$check( '<h4>Uno</h4><p>a</p><h4 class="x">Due</h4><h5>Tre</h5><h5>Quattro</h5><h6>Cinque</h6>' === $ricco, 'titoli rinumerati da h4, senza salti: ' . $ricco );
$check( '<h4>Solo</h4>' === forestas_dettaglio_ricco( [ 'it' => '<h1>Solo</h1>' ], 'it' ), 'un h1 nel testo diventa h4' );
$check( '<div lang="it"><p>Ciao</p></div>' === forestas_dettaglio_ricco( [ 'it' => '<p>Ciao</p>' ], 'en' ), 'testo italiano su pagina inglese: lang="it"' );
$check( '<p>Hello</p>' === forestas_dettaglio_ricco( [ 'it' => '<p>Ciao</p>', 'en' => '<p>Hello</p>' ], 'en' ), 'testo nella lingua della pagina: senza lang' );
$check( '' === forestas_dettaglio_ricco( null, 'it' ), 'niente testo, stringa vuota' );
$check( [ 'testo' => 'Ciao', 'lingua' => 'it' ] === forestas_dettaglio_testo_lingua( [ 'it' => 'Ciao' ], 'en' ), 'lingua usata dal ripiego' );

// 3. Enti: formato nuovo, in ordine gestore, manutentore, rilevatore…
$enti = forestas_dettaglio_enti( $completa['feature']['properties'] );
$check( 2 === count( $enti ), 'due enti' );
$check( 'gestore' === ( $enti[0]['ruolo'] ?? '' ) && 'Comune di Talana' === ( $enti[0]['nome'] ?? '' ), 'il gestore per primo, con il nome' );
$check( 'forestas-lanusei' === ( $enti[1]['slug'] ?? '' ), 'slug dell\'ente' );
$check( '' !== ( $enti[0]['etichetta'] ?? '' ), 'etichetta del ruolo' );
// Formato vecchio: solo id e ruoli, il nome manca
$vecchio = forestas_dettaglio_enti( [ 'forestas' => [ 'entities' => [ [ 'id' => 3, 'roles' => [ 'rilevatore', 'gestore' ] ] ] ] ] );
$check( 2 === count( $vecchio ) && null === $vecchio[0]['nome'] && 'gestore' === $vecchio[0]['ruolo'], 'formato vecchio: ruoli senza nome' );
$check( [] === forestas_dettaglio_enti( $vuota['feature']['properties'] ), 'nessun ente' );

// 3b. Link agli enti (oc:8990): url dagli slug della copia degli enti (opzione piccola degli slug), senza chiamare lo
// shard e senza leggere la copia
$opt_enti    = 'forestas_entes_copy';
$opt_slug    = 'forestas_entes_slugs';
$copia_prima = get_option( $opt_enti, null );
$slug_prima  = get_option( $opt_slug, null );
$ripristina  = function () use ( $opt_enti, $opt_slug, $copia_prima, $slug_prima ) {
	delete_option( $opt_enti );
	if ( null !== $copia_prima ) {
		update_option( $opt_enti, $copia_prima, false );
	}
	// Dopo la copia, che riscrive l'opzione degli slug
	delete_option( $opt_slug );
	if ( null !== $slug_prima ) {
		update_option( $opt_slug, $slug_prima, false );
	}
};
register_shutdown_function( $ripristina );
$chiamate_shard = 0;
$blocca_shard   = function ( $pre ) use ( &$chiamate_shard ) {
	++$chiamate_shard;
	return new WP_Error( 'test', 'nessuna richiesta attesa' );
};
add_filter( 'pre_http_request', $blocca_shard );
try {
	delete_option( $opt_enti );
	$senza = forestas_dettaglio_enti( $completa['feature']['properties'] );
	$check( null === $senza[0]['url'] && null === $senza[1]['url'], 'senza copia: url null' );
	$html_senza = forestas_dettaglio_gruppo( 'x', 'Enti', array_map( fn( $e ) => [ $e['etichetta'], $e['nome'], false, null, null, $e['url'] ], $senza ), true );
	$check( false === strpos( $html_senza, '<a ' ) && false !== strpos( $html_senza, 'Comune di Talana' ), 'senza copia: nessun link, il nome resta' );

	update_option( $opt_enti, [ 'generated_at' => gmdate( 'c' ), 'fetched_at' => time(), 'data' => [ [ 'id' => 3, 'slug' => 'forestas-lanusei' ] ] ], false );
	$con = forestas_dettaglio_enti( $completa['feature']['properties'] );
	$check( null === $con[0]['url'], 'slug non nella copia: url null' );
	$check( is_string( $con[1]['url'] ) && false !== strpos( $con[1]['url'], '/enti/forestas-lanusei/' ), 'slug nella copia: url dell\'ente' );
	$html_con = forestas_dettaglio_gruppo( 'x', 'Enti', array_map( fn( $e ) => [ $e['etichetta'], $e['nome'], false, null, null, $e['url'] ], $con ), true );
	$check( 1 === substr_count( $html_con, '<a ' ) && false !== strpos( $html_con, 'href="' . esc_url( $con[1]['url'] ) . '">Forestas Lanusei</a>' ), 'gruppo Enti: il nome con url è un link, l\'altro no' );
	$html_lang = forestas_dettaglio_gruppo( 'x', 'T', [ [ 'E', 'A&B', false, null, 'en', 'http://x/?a=1&b=2' ] ], true );
	$check( false !== strpos( $html_lang, 'lang="en"' ) && false !== strpos( $html_lang, '>A&amp;B</a>' ) && false !== strpos( $html_lang, 'href="http://x/?a=1&#038;b=2"' ), 'link: lang e escape mantenuti' );
	$html_sp = forestas_dettaglio_gruppo( 'x', 'T', [ [ 'E', '–', true, null, null, 'http://x/' ] ], true );
	$check( false !== strpos( $html_sp, 'wm-segnaposto' ), 'link: segnaposto mantenuto' );
	$check( 0 === $chiamate_shard, 'nessuna richiesta allo shard' );

	// Con l'opzione degli slug il dettaglio non legge la copia (circa 1 MB); uno slug con spazi nel JSON della traccia
	// vale come lo slug pulito, come in forestas_entes_slug()
	$letture_copia = 0;
	$conta_copia   = function ( $valore ) use ( &$letture_copia ) {
		++$letture_copia;
		return $valore;
	};
	forestas_entes_copy( true ); // una richiesta nuova
	add_filter( 'option_' . $opt_enti, $conta_copia );
	$con_spazi = $completa['feature']['properties'];
	foreach ( $con_spazi['forestas']['organizations'] ?? [] as $chiave => $lista ) {
		foreach ( (array) $lista as $i => $org ) {
			if ( 'forestas-lanusei' === ( $org['slug'] ?? null ) ) {
				$con_spazi['forestas']['organizations'][ $chiave ][ $i ]['slug'] = ' forestas-lanusei ';
			}
		}
	}
	$spazi = forestas_dettaglio_enti( $con_spazi );
	remove_filter( 'option_' . $opt_enti, $conta_copia );
	$check( is_string( $spazi[1]['url'] ?? null ) && 'forestas-lanusei' === ( $spazi[1]['slug'] ?? null ), 'slug con spazi: pulito e con il link' );
	$check( 0 === $letture_copia, 'link agli enti senza leggere la copia (' . $letture_copia . ' letture)' );
	// Copia cancellata: l'opzione degli slug sparisce con lei, e i link con lei
	delete_option( $opt_enti );
	$check( null === forestas_dettaglio_enti( $completa['feature']['properties'] )[1]['url'], 'copia cancellata: nessun link' );
} finally {
	remove_filter( 'pre_http_request', $blocca_shard );
	$ripristina();
}
$check( $copia_prima === get_option( $opt_enti, null ) && $slug_prima === get_option( $opt_slug, null ), 'copia e opzione degli slug degli enti rimesse com\'erano' );

// 4. Indicatori
$ind = forestas_dettaglio_indicatori( $completa['feature']['properties'] );
$check( 'validation-status-4' === ( $ind['validazione']['chiave'] ?? '' ), 'validazione dal termine' );
// Riga compatta in alto: il nome intero dello shard, numero compreso (oc:9076)
$check( '4 — Iter di accatastamento completato (inserito nel catasto regionale)' === ( $ind['validazione']['etichetta'] ?? '' ), 'riga compatta: nome intero dello shard' );
// Tacche per valore-indicatore, come la scheda PDF dello shard (oc:9076): il livello è il numero dello stato, il totale
// il valore più alto della scala; il nome sotto le tacche senza il numero davanti
$check( [ 4, 6 ] === [ $ind['validazione_tacche']['livello'] ?? null, $ind['validazione_tacche']['totale'] ?? null ], 'accatastamento 4 su 6' );
$check( 'Iter di accatastamento completato (inserito nel catasto regionale)' === ( $ind['validazione_tacche']['etichetta'] ?? '' ), 'tacche: nome senza numero' );
$walk = function ( string $suffix, string $name = 'x' ): array {
	return [ 'taxonomies' => [ 'walkability-status' => [ [ 'identifier' => 'walkability-status-' . $suffix, 'name' => [ 'it' => $name ] ] ] ] ];
};
$per = forestas_dettaglio_indicatori( $walk( '3' ) )['percorribilita'];
$check( 3 === $per['level'] && 5 === $per['total'] && false === $per['absent'], 'percorribilità 3 su 5' );
$per = forestas_dettaglio_indicatori( $walk( '0', '0 — Non percorribile' ) )['percorribilita'];
$check( [ 0, 5, 'Non percorribile', false ] === [ $per['level'], $per['total'], $per['name'], $per['absent'] ], 'percorribilità 0 su 5, nome senza numero, non assente' );
$check( [ 0, 'red' ] === [ $per['value'], $per['band'] ], 'percorribilità: valore e fascia calcolati negli indicatori' );
$per = forestas_dettaglio_indicatori( $walk( '9' ) )['percorribilita'];
$check( 0 === $per['level'] && 5 === $per['total'] && null === $per['value'] && null === $per['band'], 'percorribilità fuori scala: nessuna tacca, nessun valore' );
$per = forestas_dettaglio_indicatori( [] )['percorribilita'];
$check( 0 === $per['level'] && 5 === $per['total'] && true === $per['absent'] && null === $per['value'], 'senza percorribilità: assente, 0 su 5, nessun valore' );
$val = function ( string $suffix ): array {
	return forestas_dettaglio_indicatori( [ 'taxonomies' => [ 'validation-status' => [ [ 'identifier' => 'validation-status-' . $suffix, 'name' => [ 'it' => 'x' ] ] ] ] ] )['validazione_tacche'];
};
$check( [ 6, 6 ] === [ $val( '6' )['livello'], $val( '6' )['totale'] ], 'accatastamento 6 su 6' );
// oc:9018: il nome dello stato è quello dello shard
$check( 0 === $val( '0' )['livello'] && 6 === $val( '0' )['totale'] && 'x' === $val( '0' )['etichetta'], 'accatastamento 0 su 6, con il nome dello shard' );
$senza_val = forestas_dettaglio_indicatori( [] )['validazione_tacche'];
$check( 0 === $senza_val['livello'] && 6 === $senza_val['totale'] && 'Non ancora catalogato' === $senza_val['etichetta'], 'senza accatastamento: Non ancora catalogato 0 su 6' );
$aee = forestas_dettaglio_indicatori( [ 'taxonomies' => [ 'inclusivity-difficulty' => [ [ 'identifier' => 'inclusivity-difficulty-AEE', 'name' => [ 'it' => 'AEE' ] ] ] ] ] )['accessibilita'];
$check( 3 === $aee['livello'] && 3 === $aee['totale'], 'AEE 3 su 3' );
// Accessibilità = grado AT · AE · AEE (inclusivity-difficulty) e tipologie di disabilità (wireframe Tavola 3, nota 10)
$acc_p = [
	'taxonomies' => [
		// Sigle maiuscole, come nello shard (oc:9018: scritte minuscole nel registro le tacche restavano spente)
		'inclusivity-difficulty'   => [ [ 'identifier' => 'inclusivity-difficulty-AE', 'name' => [ 'it' => 'AE' ] ] ],
		'inclusivity-disabilities' => [ [ 'identifier' => 'inclusivity-disabilities-sensory' ], [ 'identifier' => 'inclusivity-disabilities-physical' ] ],
	],
];
$acc   = forestas_dettaglio_indicatori( $acc_p )['accessibilita'];
$check( 'AE' === ( $acc['grado'] ?? '' ) && 2 === ( $acc['livello'] ?? 0 ) && 'Accessibile Escursionistico' === ( $acc['nome'] ?? '' ), 'grado AE, livello 2 su 3, con il nome' );
$check( [ 'motoria' => true, 'sensoriale' => true, 'cognitiva' => false ] === ( $acc['disabilita'] ?? [] ), 'tipologie di disabilità accese e spente' );
// Icone dal set dello shard: il nome da `icon_name` del termine; per le tipologie spente, che nel JSON non ci sono, il
// nome delle icone di Forestas nel set (txn-disability-*)
$acc_p['taxonomies']['inclusivity-disabilities'][0]['icon_name'] = 'txn-occhio-nuovo';
$icone = forestas_dettaglio_accessibilita( $acc_p )['icone'] ?? [];
$check( [ 'motoria' => 'txn-disability-motor', 'sensoriale' => 'txn-occhio-nuovo', 'cognitiva' => 'txn-disability-cognitive' ] === $icone, 'icone: icon_name del termine, altrimenti quelle di Forestas' );
$senza = forestas_dettaglio_indicatori( [] )['accessibilita'];
$check( null === $senza['grado'] && 0 === $senza['livello'] && [ 'motoria' => false, 'sensoriale' => false, 'cognitiva' => false ] === $senza['disabilita'], 'non classificato: tre gradi spenti, icone spente' );

// «Sentiero per tutti»: classe, tacche della classe, due testi e tre punteggi riproporzionati su sei tacche (nota 11)
$spt = forestas_dettaglio_inclusivita( [ 'forestas' => [ 'inclusivity' => [ 'physical' => 41, 'aids' => 13, 'digital' => 11, 'score' => 65, 'class' => 'A2', 'independent_use' => 'Fondo stabile', 'assistance' => 'Joelette' ] ] ] );
$check( 'A2' === ( $spt['classe'] ?? '' ) && 5 === ( $spt['tacche'] ?? 0 ) && 'Turistico-accessibile' === ( $spt['nome'] ?? '' ), 'classe A2: cinque tacche e nome' );
$check( 'Fondo stabile' === ( $spt['autonomia'] ?? '' ) && 'Joelette' === ( $spt['assistenza'] ?? '' ), 'due testi del redattore' );
$check( [ 4, 3, 3 ] === array_column( $spt['punteggi'] ?? [], 'tacche' ), 'fisica 41, ausili 13, digitale 11 → 4, 3, 3 tacche (esempi del wireframe)' );
$estremi = forestas_dettaglio_inclusivita( [ 'forestas' => [ 'inclusivity' => [ 'physical' => 55, 'aids' => 1, 'digital' => 22, 'class' => 'A1' ] ] ] );
$check( [ 6, 0, 6 ] === array_column( $estremi['punteggi'] ?? [], 'tacche' ) && 6 === ( $estremi['tacche'] ?? 0 ), 'al minimo nessuna tacca, al massimo sei; A1 sei tacche' );
$check( null === forestas_dettaglio_inclusivita( [ 'forestas' => [ 'inclusivity' => [ 'physical' => 30 ] ] ] ) && null === forestas_dettaglio_inclusivita( [] ), 'senza classe il blocco non c\'è' );
$ind = forestas_dettaglio_indicatori( $vuota['feature']['properties'] );
$check( null === $ind['validazione'] && null === $ind['accessibilita']['grado'], 'indicatori vuoti' );

// 5. Tabelle: i valori assenti sono il trattino
$tabelle = forestas_dettaglio_tabelle( $vuota['feature']['properties'], 'sentiero' );
$check( 3 === count( $tabelle ), 'sentiero: tre tabelle' );
$valori = [];
foreach ( $tabelle as $tabella ) {
	foreach ( $tabella['righe'] as $riga ) {
		$valori[] = $riga[1];
	}
}
$check( [] !== $valori && [ '—' ] === array_values( array_unique( $valori ) ), 'traccia vuota: tutti trattini' );
// Gruppi come le tavole: sentiero Percorso, Misure, Catasto (Tavola 3); itinerario Percorso e Misure (Tavola 4);
// cammino Misure e Stato (Tavola 5). In Misure il grado di difficoltà, con l'attività davanti
$titoli  = fn( array $t ) => array_column( $t, 'titolo' );
$riga    = function ( array $t, string $gruppo, string $etichetta ) {
	foreach ( $t as $tabella ) {
		if ( $gruppo === $tabella['titolo'] ) {
			foreach ( $tabella['righe'] as $r ) {
				if ( $etichetta === $r[0] ) {
					return $r;
				}
			}
		}
	}
	return null;
};
$check( [ 'Percorso', 'Misure', 'Catasto' ] === $titoli( forestas_dettaglio_tabelle( [], 'sentiero' ) ), 'sentiero: Percorso, Misure, Catasto' );
$check( [ 'Percorso', 'Misure' ] === $titoli( forestas_dettaglio_tabelle( [], 'itinerario' ) ), 'itinerario: Percorso e Misure' );
$tabelle = forestas_dettaglio_tabelle( $completa['feature']['properties'], 'cammino' );
$check( [ 'Misure', 'Stato' ] === $titoli( $tabelle ), 'cammino: Misure e Stato' );
$check( '4 — Iter di accatastamento completato (inserito nel catasto regionale)' === ( $riga( $tabelle, 'Stato', 'Stato di validazione' )[1] ?? null ), 'cammino: stato di validazione in Stato, nome intero dello shard' );
$diff_p  = [ 'taxonomies' => [ 'hiking-difficulty' => [ [ 'name' => [ 'it' => 'E' ] ] ], 'inclusivity-difficulty' => [ [ 'name' => [ 'it' => 'AT' ] ] ] ] ];
// oc:9018: il nome della scala da LABELS.taxonomies del config.json
$check( 'Difficoltà escursionistica: E' === ( $riga( forestas_dettaglio_tabelle( $diff_p, 'sentiero' ), 'Misure', 'Grado di difficoltà' )[1] ?? null ), 'grado di difficoltà in Misure, con la scala, senza il grado di accessibilità' );
$check( [ [ 'scala' => 'Difficoltà ippovia', 'scala_lingua' => null, 'grado' => 'Facile', 'grado_lingua' => 'it' ] ] === forestas_dettaglio_difficolta( [ 'taxonomies' => [ 'horse-difficulty' => [ [ 'name' => [ 'it' => 'Facile' ] ] ] ] ] ), 'scala del config.json con il suo nome' );
// Sulla pagina inglese il nome della scala, solo italiano, porta la sua lingua (WCAG 3.1.2, review finale)
$scala_en = ( function () { do_action( 'wpml_switch_language', 'en-us' ); $d = forestas_dettaglio_difficolta( [ 'taxonomies' => [ 'horse-difficulty' => [ [ 'name' => [ 'it' => 'Facile', 'en' => 'Easy' ] ] ] ] ] ); do_action( 'wpml_switch_language', 'it' ); return $d; } )();
$check( 'Difficoltà ippovia' === ( $scala_en[0]['scala'] ?? '' ) && 'it' === ( $scala_en[0]['scala_lingua'] ?? null ), 'pagina inglese: nome della scala con lang it' );
// Review interna (B3, B2): nella tabella Misure della pagina inglese la riga del grado marca con `lang` le parti italiane,
// e la validazione con il solo italiano porta la sua lingua (WCAG 3.1.2)
$tabelle_en = ( function () use ( $diff_p ) {
	do_action( 'wpml_switch_language', 'en-us' );
	$p                                    = $diff_p;
	$p['taxonomies']['validation-status'] = [ [ 'identifier' => 'validation-status-4', 'name' => [ 'it' => 'Validato' ] ] ];
	$t                                    = forestas_dettaglio_tabelle( $p, 'sentiero' );
	do_action( 'wpml_switch_language', 'it' );
	return $t;
} )();
$grado_en = $riga( $tabelle_en, 'Measures', 'Difficulty level' );
$check( '<span lang="it">Difficoltà escursionistica</span>: <span lang="it">E</span>' === ( $grado_en['html'] ?? null ), 'pagina inglese: grado di difficoltà con lang sulle parti italiane' );
$check( 'Difficoltà escursionistica: E' === ( $riga( forestas_dettaglio_tabelle( $diff_p, 'sentiero' ), 'Misure', 'Grado di difficoltà' )['html'] ?? null ), 'pagina italiana: grado di difficoltà senza lang' );
$validazione_en = $riga( $tabelle_en, 'Trail register', 'Validation status' );
$check( 'Validato' === ( $validazione_en[1] ?? null ) && 'it' === ( $validazione_en[4] ?? null ), 'pagina inglese: validazione con lang it' );
$check( false !== strpos( forestas_dettaglio_gruppo( 'g', 'Measures', [ $grado_en ], true ), '<td><span lang="it">Difficoltà escursionistica</span>: <span lang="it">E</span>' ), 'il gruppo stampa il valore HTML della riga' );
// Riga compatta: dal 01/12 mostra la percorribilità (oc:9076), con la lingua del suo nome
$check( false !== strpos( (string) file_get_contents( get_stylesheet_directory() . '/wp-package/track.php' ), "forestas_detail_lang_text( (string) \$stick_walkability['name'], \$stick_walkability['name_lang'] ?? null )" ), 'riga compatta: percorribilità con la sua lingua' );
// Anche il riquadro delle tacche della validazione (review interna, secondo giro): etichetta con la sua lingua, e il
// template la stampa con forestas_detail_lang_text()
$tacche_en = ( function () {
	do_action( 'wpml_switch_language', 'en-us' );
	$i = forestas_dettaglio_indicatori( [ 'taxonomies' => [ 'validation-status' => [ [ 'identifier' => 'validation-status-4', 'name' => [ 'it' => '4 — Validato' ] ] ] ] ] );
	do_action( 'wpml_switch_language', 'it' );
	return $i['validazione_tacche'];
} )();
$check( 'Validato' === ( $tacche_en['etichetta'] ?? '' ) && 'it' === ( $tacche_en['lingua'] ?? null ), 'tacche della validazione: lingua del nome sulla pagina inglese' );
$check( false !== strpos( (string) file_get_contents( get_stylesheet_directory() . '/wp-package/track.php' ), "forestas_detail_lang_text( (string) \$val['etichetta'], \$val['lingua'] )" ), 'tacche della validazione: stampate con la lingua' );
$check( false !== strpos( (string) file_get_contents( get_stylesheet_directory() . '/wp-package/track.php' ), "forestas_testo( 'Scala', 'Scale' )" ), 'intestazione della colonna: la scala, non l\'attività' );
// Il grado di accessibilità (AT · AE · AEE) sta nell'indicatore Accessibilità, non fra le difficoltà (review 13/11)
$check( [] === forestas_dettaglio_difficolta( [ 'taxonomies' => [ 'inclusivity-difficulty' => [ [ 'name' => [ 'it' => 'AT' ] ] ] ] ] ), 'accessibilità non è una difficoltà' );
// Regola unica delle scale di difficoltà, per la ricerca e per il dettaglio (review interna, cleanup)
$check( forestas_famiglia_difficolta( 'hiking-difficulty' ) && ! forestas_famiglia_difficolta( 'inclusivity-difficulty' ) && ! forestas_famiglia_difficolta( 'difficulty-hiking' ), 'scale di difficoltà: suffisso, accessibilità esclusa' );
// Il codice tra parentesi in coda al nome si toglie anche scritto in un altro modo (review 13/11: «(B 401)» e «B-401»)
$check( 'Oliena - Monte Corrasi' === forestas_dettaglio_nome( 'Oliena - Monte Corrasi (B 401)', 'B-401' ), 'nome: codice tra parentesi tolto anche con un altro separatore' );
$check( 'Anello (C 12)' === forestas_dettaglio_nome( 'Anello (C 12)', 'B 532A' ), 'nome: un altro codice tra parentesi resta' );
// Titoli vuoti dei testi ricchi (`<h4>&nbsp;</h4>` dei testi di Drupal) scartati
$ricco = forestas_dettaglio_ricco( '<p>Testo</p><h4>&nbsp;</h4><h3> </h3><h4><strong> </strong></h4><h2>Vero</h2>', 'it' );
$check( 1 === substr_count( $ricco, '</h' ) && false !== strpos( $ricco, 'Vero' ), 'testo ricco: titoli vuoti scartati (' . $ricco . ')' );
$check( '—' === ( $riga( forestas_dettaglio_tabelle( [], 'itinerario' ), 'Misure', 'Grado di difficoltà' )[1] ?? null ), 'senza difficoltà: trattino' );

// «Maggiori info» accanto al grado di difficoltà e alla validazione, come su Drupal: il «da sapere» dei gradi (nodo
// 1102) e le Note legali (nodo 87), che spiegano i livelli 0-6. Solo se la pagina c'è
$link_diff = forestas_dettaglio_pagina_drupal( '1102' );
$link_val  = forestas_dettaglio_pagina_drupal( '87' );
$check( '' === forestas_dettaglio_pagina_drupal( '999999999' ), 'nodo che non c\'è: niente link' );
$r = $riga( forestas_dettaglio_tabelle( [], 'sentiero' ), 'Misure', 'Grado di difficoltà' );
$check( ( '' === $link_diff && ! isset( $r[3] ) ) || ( $link_diff === ( $r[3]['url'] ?? '' ) && 'sui gradi di difficoltà' === ( $r[3]['nascosto'] ?? '' ) ), 'link ai gradi di difficoltà' );
$r = $riga( forestas_dettaglio_tabelle( [], 'sentiero' ), 'Catasto', 'Stato di validazione' );
$check( ( '' === $link_val && ! isset( $r[3] ) ) || ( $link_val === ( $r[3]['url'] ?? '' ) && 'sui livelli di validazione' === ( $r[3]['nascosto'] ?? '' ) ), 'link ai livelli di validazione' );
$gr = forestas_dettaglio_gruppo( 'g', 'Misure', [ [ 'Grado di difficoltà', 'E', false, [ 'url' => 'http://x/gradi/', 'nascosto' => 'sui gradi di difficoltà' ] ] ], true );
$check( false !== strpos( $gr, '<td>E <a class="wm-dt__mi" href="http://x/gradi/">Maggiori info<span class="screen-reader-text"> sui gradi di difficoltà</span></a></td>' ), 'link «Maggiori info» nella riga, con il testo nascosto per lo screen reader' );

// 6. Correlati
$correlati = forestas_dettaglio_correlati( $completa['feature']['properties'] );
$check( 2 === count( $correlati['percorsi'] ) && 1 === count( $correlati['poi'] ), 'correlati: 2 percorsi e 1 POI' );
$check( 'Ogliastra' === $correlati['percorsi'][0]['nome'] && 'http://x/t.jpg' === $correlati['percorsi'][0]['immagine'], 'card del percorso' );
$check( null === $correlati['percorsi'][1]['immagine'] && null === $correlati['percorsi'][1]['lunghezza'], 'card senza foto né lunghezza' );
$check( 'Nuraghe' === $correlati['poi'][0]['nome'] && 'Nuraghi' === $correlati['poi'][0]['tipo'], 'card del POI' );
$check( [ 'poi' => [], 'percorsi' => [] ] === forestas_dettaglio_correlati( $vuota['feature']['properties'] ), 'nessun correlato' );

// 7. Condividi su una pagina senza post: URL e titolo dati, non quelli di un post
$html = forestas_condividi( [ 'url' => 'http://example.test/sentiero/salita/', 'titolo' => 'Salita' ] );
$check( false !== strpos( $html, rawurlencode( 'http://example.test/sentiero/salita/' ) ), 'condividi con l\'URL del dettaglio' );
$check( false !== strpos( $html, 'Salita' ), 'condividi con il titolo del dettaglio' );

// 8. Luoghi: aree geografiche, comuni e provincia dalla tassonomia where
$luoghi = forestas_dettaglio_luoghi( [ 'taxonomies' => [ 'where' => [
	[ 'identifier' => '80', 'name' => [ 'it' => 'Area B (Centro-EST)' ] ],
	[ 'identifier' => '748', 'name' => [ 'en' => 'ZNUB5' ] ],
	[ 'identifier' => 'R1', 'name' => [ 'en' => 'Sardegna' ], 'admin_level' => 4 ],
	[ 'identifier' => 'R2', 'name' => [ 'it' => 'Ogliastra' ], 'admin_level' => 6 ],
	[ 'identifier' => 'R3', 'name' => [ 'en' => 'Talana' ], 'admin_level' => 8 ],
] ] ] );
$check( [ 'Area B (Centro-EST)' ] === $luoghi['aree'], 'aree geografiche' );
$check( [ 'Talana' ] === $luoghi['comuni'] && 'Ogliastra' === $luoghi['provincia'], 'comuni e provincia' );
$check( [ 'aree' => [], 'comuni' => [], 'provincia' => null ] === forestas_dettaglio_luoghi( [] ), 'luoghi vuoti' );
// Nello shard alcuni nomi inglesi sono l'identifier (R19621461): si usa un'altra lingua
$luoghi = forestas_dettaglio_luoghi( [ 'taxonomies' => [ 'where' => [ [ 'identifier' => 'R2', 'name' => [ 'en' => 'R2', 'it' => 'Ogliastra' ], 'admin_level' => 6 ] ] ] ] );
$check( 'Ogliastra' === ( function () { do_action( 'wpml_switch_language', 'en-us' ); $l = forestas_dettaglio_luoghi( [ 'taxonomies' => [ 'where' => [ [ 'identifier' => 'R2', 'name' => [ 'en' => 'R2', 'it' => 'Ogliastra' ], 'admin_level' => 6 ] ] ] ] ); do_action( 'wpml_switch_language', 'it' ); return $l['provincia']; } )(), 'nome uguale all\'identifier scartato' );

// 9. Difficoltà per attività e avvertenze
$p = [ 'taxonomies' => [
	'hiking-difficulty' => [ [ 'identifier' => 'x', 'name' => [ 'it' => 'EE' ] ] ],
	'mtb-difficulty'    => [ [ 'identifier' => 'y', 'name' => [ 'it' => 'MC' ] ] ],
	'warnings'          => [ [ 'identifier' => 'w', 'name' => [ 'it' => 'Cinghiali', 'en' => 'wild boars' ] ] ],
] ];
$diff = forestas_dettaglio_difficolta( $p );
$check( 2 === count( $diff ) && 'EE' === $diff[0]['grado'], 'difficoltà per attività' );
$check( [ 'Cinghiali' ] === forestas_dettaglio_avvertenze( $p ), 'avvertenze' );
$check( [] === forestas_dettaglio_difficolta( [] ) && [] === forestas_dettaglio_avvertenze( [] ), 'niente difficoltà né avvertenze' );
// Termini con l'icona dal plugin (oc:9237): nomi con la maiuscola anche quando nello shard sono minuscoli
do_action( 'wpml_switch_language', 'en-us' );
$check( [ 'Wild boars' ] === array_column( forestas_detail_terms( $p, 'warnings' ), 'name' ), 'avvertenze inglesi con la maiuscola' );
do_action( 'wpml_switch_language', 'it' );
$check( [] === forestas_detail_terms( $p, 'activity' ), 'nessuna attività' );
$check( 'Équitation' === forestas_capitalize( 'équitation' ) && '' === forestas_capitalize( '' ), 'maiuscola iniziale con un accento' );

// 10. Livello dell'accatastamento per valore-indicatore (oc:9076): gli identifier vecchi e fuori scala valgono 0
$check( 2 === $val( '2' )['livello'], 'accatastamento 2' );
$check( 0 === $val( 'validated' )['livello'] && 6 === $val( 'validated' )['totale'], 'identifier vecchio = 0 su 6' );
$check( 0 === forestas_dettaglio_indicatori( [ 'taxonomies' => [ 'validation-status' => [ [ 'identifier' => 'sconosciuto' ] ] ] ] )['validazione_tacche']['livello'], 'sconosciuto = 0' );

// 11. Galleria: immagine grande, miniatura, didascalia, autore, credits
$gal = forestas_dettaglio_galleria( [ 'image_gallery' => [ [ 'url' => 'http://x/a.jpg', 'thumbnail' => 'http://x/a-t.jpg', 'caption' => 'A', 'author' => null, 'credits' => 'C' ], [ 'caption' => 'senza url' ] ] ] );
$check( 1 === count( $gal ) && 'http://x/a-t.jpg' === $gal[0]['miniatura'] && 'C' === $gal[0]['credits'] && '' === $gal[0]['autore'], 'galleria' );

// 12. Nome senza il codice tra parentesi quando c'è già la bandierina
$check( 'Anello di Munduge' === forestas_dettaglio_nome( 'Anello di Munduge (B 532A)', 'B 532A' ), 'codice tolto dal nome' );
$check( 'Salita (vecchia)' === forestas_dettaglio_nome( 'Salita (vecchia)', 'B 1' ), 'parentesi diverse dal codice restano' );
$check( 'Nome' === forestas_dettaglio_nome( 'Nome', '' ), 'senza codice il nome resta' );

// 13. Punto di interesse: chiavi vecchie del forestas dei POI e luoghi da taxonomy_where
$poi_p = [
	'taxonomy'       => [ 'poi_type' => [ 'name' => [ 'it' => 'Nuraghi' ] ] ],
	'taxonomy_where' => [
		'82'     => [ 'it' => 'Area C (Sud-EST )', 'en' => 'Area C (Sud-EST )' ],
		'R39986' => [ 'en' => 'Goni', '_admin_level' => 8 ],
		'R276'   => [ 'en' => 'Cagliari', '_admin_level' => 6 ],
	],
	'forestas'       => [ 'come_arrivare' => [ 'it' => '<p>Dalla SS 125</p>' ], 'allegati' => [ 'https://x/guida%20pantaleo.pdf' ], 'video' => [ 'https://youtu.be/a' ] ],
];
$dati = forestas_dettaglio_poi( $poi_p );
$check( 'Nuraghi' === $dati['tipologia'], 'tipologia del POI' );
$check( '<p>Dalla SS 125</p>' === $dati['come_arrivare'], 'come arrivare' );
$check( [ [ 'url' => 'https://x/guida%20pantaleo.pdf', 'title' => 'guida pantaleo.pdf' ] ] === $dati['allegati'], 'allegati come elenco di URL' );
$check( 1 === count( $dati['video'] ), 'video' );
$check( [ 'Goni' ] === $dati['luoghi']['comuni'] && 'Cagliari' === $dati['luoghi']['provincia'] && [ 'Area C (Sud-EST )' ] === $dati['luoghi']['aree'], 'luoghi del POI' );
$vuoto = forestas_dettaglio_poi( [] );
$check( null === $vuoto['tipologia'] && '' === $vuoto['come_arrivare'] && [] === $vuoto['allegati'], 'POI vuoto' );
// Quota e area sosta attrezzata (Rubens, 19/11; Tavola 7): la quota dal DEM dello shard (`properties.ele` di
// UpdateEcPoiDemJob), l'area sosta dal tipo `equipped-rest-area`, con il nome del termine nella lingua della pagina
$check( null === $vuoto['quota'] && false === $vuoto['area_sosta'], 'POI vuoto: niente quota né area sosta' );
$sosta = forestas_dettaglio_poi( [
	'ele'        => 1293.4,
	// Come Perda Liana: l'area sosta è il primo tipo
	'taxonomies' => [ 'poi-type' => [
		[ 'identifier' => 'equipped-rest-area', 'name' => [ 'it' => 'Area sosta attrezzata' ] ],
		[ 'identifier' => 'nature', 'name' => [ 'it' => 'Meraviglie della Geologia e del Paesaggio' ] ],
	] ],
] );
$check( 1293 === $sosta['quota'], 'quota arrotondata al metro: ' . wp_json_encode( $sosta['quota'] ) );
$check( true === $sosta['area_sosta'], 'area sosta dal tipo del POI' );
$check( 'Meraviglie della Geologia e del Paesaggio' === $sosta['tipologia'], 'tipologia: il primo tipo che non è l\'area sosta (Tavola 7), non «Area sosta attrezzata»' );
$solo_sosta = forestas_dettaglio_poi( [ 'taxonomies' => [ 'poi-type' => [ [ 'identifier' => 'equipped-rest-area', 'name' => [ 'it' => 'Area sosta attrezzata' ] ] ] ] ] );
$check( 'Area sosta attrezzata' === $solo_sosta['tipologia'] && true === $solo_sosta['area_sosta'], 'con il solo tipo area sosta la tipologia resta quella' );
$check( null === forestas_dettaglio_poi( [ 'ele' => 'x' ] )['quota'] && 0 === forestas_dettaglio_poi( [ 'ele' => 0 ] )['quota'], 'quota non numerica: niente; 0 (sul mare): 0' );
$check( '1.293 m' === forestas_dettaglio_quota( 1293 ), 'quota scritta con il separatore delle migliaia: ' . forestas_dettaglio_quota( 1293 ) );

// 14. Titolo «in breve» con l'articolo giusto per tipo
$check( 'Il sentiero in breve' === forestas_dettaglio_titolo_breve( 'sentiero' ), 'il sentiero' );
$check( "L'itinerario in breve" === forestas_dettaglio_titolo_breve( 'itinerario' ), "l'itinerario" );
$check( 'Il cammino in breve' === forestas_dettaglio_titolo_breve( 'cammino' ), 'il cammino' );

// 15. «Credits foto» della testata anche con i dati dello shard (feature_image.author e credits)
$html = forestas_credits_immagine( [ 'autore' => 'ales&ales', 'credits' => 'Sardegna Turismo', 'chiave' => 'd185' ] );
$check( false !== strpos( $html, 'ales&amp;ales' ) && false !== strpos( $html, 'Sardegna Turismo' ) && false !== strpos( $html, 'wmwp-credits-d185' ), 'credits dai dati dello shard' );
$check( '' === forestas_credits_immagine( [ 'autore' => '', 'credits' => null, 'chiave' => 'x' ] ), 'senza autore né credits niente pulsante' );
// oc:9190: il pulsante è quello unico del plugin, con le sue classi, e il child non ha più il suo script
$check( 0 === strpos( $html, '<div class="wmwp-credits is-hidden">' ) && false !== strpos( $html, 'class="wmwp-credits__button"' ) && wp_script_is( 'wmwp-photo-credits', 'enqueued' ), 'pulsante del plugin' );
$check( ! wp_script_is( 'forestas-credits', 'registered' ) && ! file_exists( get_stylesheet_directory() . '/assets/js/credits-foto.js' ), 'niente script dei credits nel child' );

// 16. Dettaglio del POI nel formato nuovo dello shard (oc:8959): directions, percorsi vicini con la distanza dal POI
$nuovo = forestas_dettaglio_poi( [ 'forestas' => [
	'directions'          => [ 'it' => '<p>Da Santadi</p>' ],
	'nearby_tracks'       => [ [ 'id' => 334, 'name' => [ 'it' => 'Pixinamanna' ], 'distance_from_poi' => 49.1 ], [ 'id' => 335, 'name' => [ 'it' => 'Lontano' ], 'distance_from_poi' => 1530 ] ],
	'nearby_tracks_count' => 11,
] ] );
$check( '<p>Da Santadi</p>' === $nuovo['come_arrivare'], 'come arrivare da directions' );
$check( 2 === count( $nuovo['percorsi'] ) && 11 === $nuovo['percorsi_totale'], 'percorsi vicini e totale' );
$check( 'a 49 m' === $nuovo['percorsi'][0]['distanza'] && 'a 1,5 km' === $nuovo['percorsi'][1]['distanza'], 'distanza dal POI in m e km' );
$check( false !== strpos( forestas_dettaglio_card( $nuovo['percorsi'][0], 'percorso' ), 'a 49 m' ), 'la card mostra la distanza' );
// Card unica del sito (forestas-card, la .uc del wireframe), come quelle dei post e della ricerca: filetto nel colore del
// menu del tipo (percorso: sentiero, itinerario, cammino; POI: punti di interesse), titolo h3 con il link
$card = forestas_dettaglio_card( [ 'id' => 1, 'nome' => 'Monte', 'tipo' => 'Itinerario', 'tipo_id' => 'route-type-itinerary', 'immagine' => 'http://x/t.jpg', 'lunghezza' => '12,4 km', 'url' => 'http://x/itinerario/monte/' ], 'percorso' );
$check( false !== strpos( $card, '<li class="forestas-card forestas-card--immagine forestas-card--itinerario">' ), 'card del percorso con la classe del suo tipo: ' . $card );
$check( false !== strpos( $card, '<span class="forestas-card__tag">Itinerario</span>' ) && false !== strpos( $card, '<h3 class="forestas-card__titolo"><a href="http://x/itinerario/monte/">Monte</a></h3>' ) && false !== strpos( $card, '<p class="forestas-card__data">12,4 km</p>' ), 'etichetta, titolo con link e dati come la card dei post' );
$check( false !== strpos( $card, '<div class="forestas-card__media"><img src="http://x/t.jpg" alt="" loading="lazy" decoding="async"></div>' ), 'foto in alto' );
$poi_card = forestas_dettaglio_card( [ 'id' => 2, 'nome' => 'Nuraghe', 'tipo' => 'Nuraghi', 'url' => null ], 'poi' );
$check( false !== strpos( $poi_card, 'forestas-card--poi' ) && false !== strpos( $poi_card, 'forestas-card__media forestas-card__media--segnaposto' ) && false !== strpos( $poi_card, '<h3 class="forestas-card__titolo">Nuraghe</h3>' ), 'POI senza foto né link: segnaposto e titolo senza link' );
$check( false !== strpos( forestas_dettaglio_card( [ 'id' => 4, 'nome' => 'Biancone' ], 'poi' ), '<span class="forestas-card__tag">Punto di interesse</span>' ), 'POI senza tipologia: etichetta «Punto di interesse»' );
$check( false !== strpos( forestas_dettaglio_card( [ 'id' => 3, 'nome' => 'X', 'tipo_id' => null ], 'percorso' ), 'forestas-card--altro' ), 'percorso senza tipo: colore neutro (oc:9018)' );
$check( [] === forestas_dettaglio_poi( [] )['percorsi'] && 0 === forestas_dettaglio_poi( [] )['percorsi_totale'], 'POI senza percorsi vicini' );
// POI correlati del POI (Rubens, 19/11): `forestas.related_pois` dello shard (id, nome, foto), card come i POI
// correlati della traccia, con l'indirizzo del dettaglio dal plugin; senza id fuori
$correlati_poi = forestas_dettaglio_poi( [ 'forestas' => [ 'related_pois' => [
	[ 'id' => 149, 'name' => [ 'it' => 'Punto di arrivo T-113', 'en' => 'End point T-113' ], 'feature_image' => [ 'thumbnail' => 'https://x/t.jpg' ], 'addr_complete' => 'Perda Liana' ],
	[ 'id' => 0, 'name' => [ 'it' => 'Senza id' ] ],
] ] ] )['poi_correlati'];
$check( 1 === count( $correlati_poi ) && 149 === $correlati_poi[0]['id'] && 'Punto di arrivo T-113' === $correlati_poi[0]['nome'] && 'https://x/t.jpg' === $correlati_poi[0]['immagine'] && null === $correlati_poi[0]['tipo'], 'POI correlati del POI: ' . wp_json_encode( $correlati_poi ) );
$check( [] === forestas_dettaglio_poi( [] )['poi_correlati'], 'POI senza POI correlati' );
// Un'etichetta sola per i percorsi collegati, nel POI come nella traccia (Rubens, 19/11)
$poi_template = (string) file_get_contents( get_stylesheet_directory() . '/wp-package/poi.php' );
$check( false !== strpos( $poi_template, "forestas_testo( 'Percorsi correlati', 'Related routes' )" ) && false === strpos( $poi_template, "'Percorsi vicini'" ), 'POI: «Percorsi correlati» come nella traccia' );
$check( false !== strpos( (string) file_get_contents( get_stylesheet_directory() . '/wp-package/poi.php' ), "forestas_dettaglio_griglia( \$dati['poi_correlati'], 'poi'" ), 'il template del POI mostra i POI correlati' );

// Mappa del dettaglio (Tavola 3 e Tavola 7 del wireframe): tracce, punti e legenda dal JSON
$p_mappa = [
	'ref'          => 'C 104 A',
	'related_pois' => [
		[ 'geometry' => [ 'type' => 'Point', 'coordinates' => [ 9.52, 39.87 ] ], 'properties' => [ 'id' => 401, 'name' => [ 'it' => 'Tavolo' ] ] ],
		[ 'geometry' => [ 'type' => 'Point', 'coordinates' => [ 9.53, 39.88 ] ], 'properties' => [ 'id' => 402, 'name' => [ 'it' => 'Incrocio' ] ] ],
		[ 'geometry' => null, 'properties' => [ 'id' => 403, 'name' => [ 'it' => 'Senza punto' ] ] ],
		[ 'geometry' => [ 'type' => 'Point', 'coordinates' => [ 9.54, 39.89 ] ], 'properties' => [ 'id' => 404, 'name' => [ 'it' => 'Panoramico' ] ] ],
		[ 'geometry' => [ 'type' => 'Point', 'coordinates' => [ 9.55, 39.9 ] ], 'properties' => [ 'id' => 405, 'name' => [ 'it' => 'Quarto' ] ] ],
	],
	'forestas'     => [
		'nearby_tracks' => [
			[ 'id' => 265, 'ref' => 'C 104', 'name' => [ 'it' => 'Monte' ], 'route_type' => [ 'identifier' => 'route-type-trail' ] ],
			[ 'id' => 318, 'ref' => null, 'name' => [ 'it' => 'Bosco' ], 'route_type' => [ 'identifier' => 'route-type-trail' ] ],
		],
	],
];
$mappa = forestas_dettaglio_mappa( $p_mappa, 'sentiero', 344 );
$check( [ 265, 318, 344 ] === array_column( $mappa['tracks'], 'id' ), 'mappa del sentiero: prima i collegati, poi la traccia della scheda' );
$check( true === ( $mappa['tracks'][0]['context'] ?? false ) && [ 7, 5 ] === ( $mappa['tracks'][0]['dash'] ?? [] ) && '#5B7A99' === ( $mappa['tracks'][0]['color'] ?? '' ), 'collegati tratteggiati e di sfondo' );
$check( '#DE1B0D' === ( $mappa['tracks'][2]['color'] ?? '' ) && 4 === ( $mappa['tracks'][2]['width'] ?? 0 ) && empty( $mappa['tracks'][2]['context'] ), 'traccia della scheda nel colore del sentiero' );
$check( [ '1', '2', '3' ] === array_column( $mappa['points'], 'number' ) && [ 9.54, 39.89 ] === ( $mappa['points'][2]['coordinates'] ?? null ), 'i primi tre POI con la posizione, numerati' );
$check( '#B7127F' === ( $mappa['points'][0]['color'] ?? '' ) && 'Tavolo' === ( $mappa['points'][0]['tooltip'] ?? '' ), 'POI magenta con il nome' );
$check(
	[
		[ 'tipo' => 'linea', 'colore' => '#DE1B0D', 'testo' => 'C 104 A · sentiero della scheda' ],
		[ 'tipo' => 'partenza', 'colore' => '#1F8F35', 'testo' => 'Partenza' ],
		[ 'tipo' => 'arrivo', 'colore' => '#1A1A1A', 'testo' => 'Arrivo' ],
		[ 'tipo' => 'tratteggio', 'colore' => '#5B7A99', 'testo' => 'Percorsi correlati: C 104, Bosco' ],
		[ 'tipo' => 'punto', 'colore' => '#B7127F', 'testo' => 'Tavolo', 'numero' => '1' ],
		[ 'tipo' => 'punto', 'colore' => '#B7127F', 'testo' => 'Incrocio', 'numero' => '2' ],
		[ 'tipo' => 'punto', 'colore' => '#B7127F', 'testo' => 'Panoramico', 'numero' => '3' ],
	] === $mappa['legenda'],
	'legenda del sentiero come la tavola'
);
// Partenza e arrivo sulla traccia della scheda (cerchio verde e bandiera a scacchi, come la mappa di GeoHub di Drupal)
$check( [ 'start' => 'Partenza', 'end' => 'Arrivo' ] === ( $mappa['tracks'][2]['ends'] ?? null ) && ! isset( $mappa['tracks'][0]['ends'] ), 'partenza e arrivo solo sulla traccia della scheda' );
$anello = forestas_dettaglio_mappa( [ 'ref' => null ], 'sentiero', 9, [ 'type' => 'LineString', 'coordinates' => [ [ 9, 40 ], [ 9.01, 40.01 ], [ 9.0002, 40.0002 ] ] ] );
$check( [ 'partenza' ] === array_values( array_intersect( array_column( $anello['legenda'], 'tipo' ), [ 'partenza', 'arrivo' ] ) ), 'anello: in legenda solo la partenza' );
$lineare = forestas_dettaglio_mappa( [ 'ref' => null ], 'sentiero', 9, [ 'type' => 'MultiLineString', 'coordinates' => [ [ [ 9, 40 ], [ 9.01, 40.01 ] ], [ [ 9.02, 40.02 ], [ 9.05, 40.05 ] ] ] ] );
$check( [ 'partenza', 'arrivo' ] === array_values( array_intersect( array_column( $lineare['legenda'], 'tipo' ), [ 'partenza', 'arrivo' ] ) ), 'percorso lineare: partenza e arrivo' );
$cammino = forestas_dettaglio_mappa( [ 'ref' => null ], 'cammino', 9 );
$check( [ 9 ] === array_column( $cammino['tracks'], 'id' ) && [] === $cammino['points'] && '#1A416F' === ( $cammino['tracks'][0]['color'] ?? '' ), 'cammino senza collegati né POI' );
$check( [ [ 'tipo' => 'linea', 'colore' => '#1A416F', 'testo' => 'Cammino della scheda' ], [ 'tipo' => 'partenza', 'colore' => '#1F8F35', 'testo' => 'Partenza' ], [ 'tipo' => 'arrivo', 'colore' => '#1A1A1A', 'testo' => 'Arrivo' ] ] === $cammino['legenda'], 'legenda senza codice' );

$poi_mappa = forestas_dettaglio_mappa(
	[
		'name'     => [ 'it' => 'Perda Liana' ],
		'forestas' => [
			'nearby_tracks' => [
				[ 'id' => 74, 'ref' => null, 'name' => [ 'it' => 'Itinerario' ], 'route_type' => [ 'identifier' => 'route-type-itinerary', 'name' => [ 'it' => 'Itinerario' ] ] ],
				[ 'id' => 183, 'ref' => 'C 1', 'name' => [ 'it' => 'Sentiero' ], 'route_type' => [ 'identifier' => 'route-type-trail', 'name' => [ 'it' => 'Sentiero' ] ] ],
			],
		],
	],
	'poi',
	1,
	[ 'type' => 'Point', 'coordinates' => [ 9.4, 39.9 ] ]
);
$check( [ 74, 183 ] === array_column( $poi_mappa['tracks'], 'id' ) && '#58810B' === ( $poi_mappa['tracks'][0]['color'] ?? '' ) && '#DE1B0D' === ( $poi_mappa['tracks'][1]['color'] ?? '' ), 'POI: percorsi vicini nel colore del loro tipo' );
$check( 1 === count( $poi_mappa['points'] ) && '#1A1A1A' === ( $poi_mappa['points'][0]['color'] ?? '' ) && ! isset( $poi_mappa['points'][0]['number'] ), 'POI: il punto nero, senza numero' );
// oc:9018: legenda con i nomi dei tipi dello shard, un colore per voce (senza la corrispondenza tipo → layer in cache,
// il colore del tipo)
$check( [ [ 'tipo' => 'linea', 'colore' => '#58810B', 'testo' => 'Itinerario' ], [ 'tipo' => 'linea', 'colore' => '#DE1B0D', 'testo' => 'Sentiero' ] ] === $poi_mappa['legenda'], 'POI: legenda dei tipi presenti con i nomi dello shard' );
// Due tipi con lo stesso colore: una voce sola che li nomina tutti e due, invece di perderne uno (review interna)
set_transient( FORESTAS_SEARCH_LAYERS_TRANSIENT, [ 'route-type-trail' => 11, 'route-type-ippovia' => 11 ], HOUR_IN_SECONDS );
$stesso_colore = forestas_dettaglio_mappa(
	[ 'forestas' => [ 'nearby_tracks' => [
		[ 'id' => 1, 'route_type' => [ 'identifier' => 'route-type-trail', 'name' => [ 'it' => 'Sentiero' ] ] ],
		[ 'id' => 2, 'route_type' => [ 'identifier' => 'route-type-ippovia', 'name' => [ 'it' => 'Ippovia' ] ] ],
		[ 'id' => 3, 'route_type' => [ 'identifier' => 'route-type-trail', 'name' => [ 'it' => 'Sentiero' ] ] ],
	] ] ],
	'poi',
	1,
	null
);
delete_transient( FORESTAS_SEARCH_LAYERS_TRANSIENT );
$check( 1 === count( $stesso_colore['legenda'] ) && 'Sentiero, Ippovia' === ( $stesso_colore['legenda'][0]['testo'] ?? '' ), 'POI: due tipi dello stesso colore in una voce sola' );
// Con la corrispondenza tipo → layer in cache, il colore del layer dell'app (UAT: Itinerari #608d0d)
set_transient( FORESTAS_SEARCH_LAYERS_TRANSIENT, [ 'route-type-itinerary' => 10, 'route-type-trail' => 11 ], HOUR_IN_SECONDS );
$col_mappa = forestas_dettaglio_mappa( [ 'forestas' => [ 'nearby_tracks' => [ [ 'id' => 74, 'route_type' => [ 'identifier' => 'route-type-itinerary', 'name' => [ 'it' => 'Itinerario' ] ] ] ] ] ], 'poi', 1, null );
$check( '#608d0d' === ( $col_mappa['tracks'][0]['color'] ?? '' ), 'POI: percorso vicino nel colore del layer dell\'app' );
delete_transient( FORESTAS_SEARCH_LAYERS_TRANSIENT );
// Traccia della scheda: colore dal suo primo layer colorato (oc:9018)
$main = forestas_dettaglio_mappa( [ 'layers' => [ 3, 10 ] ], 'itinerario', 9, null );
$check( '#608d0d' === ( end( $main['tracks'] )['color'] ?? '' ), 'traccia della scheda nel colore del suo layer' );
// Anello dallo shard (oc:9018): roundtrip vince sulla distanza
$lontani = [ 'type' => 'LineString', 'coordinates' => [ [ 9, 40 ], [ 9.01, 40.01 ], [ 9.003, 40 ] ] ];
$check( true === forestas_dettaglio_anello( $lontani, true ) && false === forestas_dettaglio_anello( $lontani ), 'anello: roundtrip dello shard, senza la regola dei 50 m' );
$vicini = [ 'type' => 'LineString', 'coordinates' => [ [ 9, 40 ], [ 9.01, 40.01 ], [ 9.0001, 40 ] ] ];
$check( false === forestas_dettaglio_anello( $vicini, false ) && true === forestas_dettaglio_anello( $vicini ), 'non anello per lo shard anche se la fine è vicina' );
// Area sosta attrezzata anche con il prefisso del config.json (oc:9018)
$check( true === ( forestas_dettaglio_poi( [ 'taxonomies' => [ 'poi-type' => [ [ 'identifier' => 'poi_type_equipped-rest-area', 'name' => [ 'it' => 'Area sosta attrezzata' ] ] ] ] ] )['area_sosta'] ?? null ), 'area sosta con il prefisso poi_type_' );
// Un ruolo nuovo compare con il valore grezzo (oc:9018)
$nuovi = forestas_dettaglio_enti( [ 'forestas' => [ 'organizations' => [ 'nuovo-ruolo' => [ [ 'id' => 5, 'name' => [ 'it' => 'Ente X' ] ] ] ] ] ] );
$check( 'nuovo-ruolo' === ( $nuovi[0]['etichetta'] ?? '' ) && 'Ente X' === ( $nuovi[0]['nome'] ?? '' ), 'ruolo nuovo con il valore grezzo' );

// Mappa interattiva con il focus (oc:8969): il pulsante del dettaglio porta a /mappa-interattiva/?track=<id> o ?poi=<id>,
// e la pagina mette nell'iframe la webapp dello shard con l'elemento a fuoco (wmwp_webapp_url() del plugin)
$html_mappa = forestas_dettaglio_mappa_html( [ 'tracks' => [ [ 'id' => 344 ] ], 'points' => [], 'legenda' => [] ], 'Mappa', 300, 'track', 344 );
$check( (bool) preg_match( '#href="[^"]*mappa-interattiva/\?track=344"#', $html_mappa ), 'pulsante con ?track=<id>' );
$html_poi = forestas_dettaglio_mappa_html( [ 'tracks' => [], 'points' => [ [ 'coordinates' => [ 9, 40 ] ] ], 'legenda' => [] ], 'Mappa', 300, 'poi', 7 );
$check( (bool) preg_match( '#href="[^"]*mappa-interattiva/\?poi=7"#', $html_poi ), 'pulsante con ?poi=<id>' );
$check( wmwp_webapp_url( 'track', 312 ) === forestas_mappa_url( [ 'track' => '312' ] ), 'pagina della mappa con ?track: webapp con il focus' );
$check( wmwp_webapp_url( 'poi', 7 ) === forestas_mappa_url( [ 'poi' => '7' ] ), 'pagina della mappa con ?poi' );
$check( wmwp_webapp_url( 'layer', 17 ) === forestas_mappa_url( [ 'layer' => '17' ] ), 'pagina della mappa con ?layer: webapp con il layer aperto' );
$check( wmwp_webapp_url() . '#/map' === forestas_mappa_url( [ 'track' => 'x' ] ) && wmwp_webapp_url() . '#/map' === forestas_mappa_url( [] ), 'senza parametri validi: la mappa intera (#/map, come l\'iframe di Drupal)' );
$check( wmwp_webapp_url() . '#/map' === forestas_mappa_url( [ 'track' => '99999999999999999999' ] ), 'id più lungo di 10 cifre: niente focus' );

restore_error_handler();
// Gruppi dei dati (Percorso, Misure, Enti…): titolo h3 che accordion.js trasforma in pulsante, tabella con il nome dal
// titolo; senza JavaScript tutto aperto. Lo stato iniziale sta in data-forestas-accordion
$gr = forestas_dettaglio_gruppo( 'wm-gr-0', 'Percorso & tappe', [ [ 'Partenza', 'Bivio <A>' ], [ 'Gestore', 'Dato non ancora disponibile', true ] ], false );
$check( false !== strpos( $gr, '<h3 class="wm-gr__h" id="wm-gr-0" data-accordion-title data-accordion-button="wm-gr__btn">Percorso &amp; tappe</h3>' ), 'titolo h3 del gruppo con l\'id' );
$check( false !== strpos( $gr, 'data-forestas-accordion="closed"' ) && false !== strpos( forestas_dettaglio_gruppo( 'x', 'Enti', [ [ 'a', 'b' ] ], true ), 'data-forestas-accordion="open"' ), 'stato iniziale chiuso o aperto' );
$check( false !== strpos( $gr, '<div class="wm-gr__p" id="wm-gr-0-p" data-accordion-panel>' ) && false === strpos( $gr, ' hidden' ), 'pannello aperto senza JavaScript' );
$check( false !== strpos( $gr, '<table class="wm-dt" aria-labelledby="wm-gr-0">' ) && false === strpos( $gr, '<caption' ), 'tabella con il nome dal titolo, senza didascalia ripetuta' );
$check( false !== strpos( $gr, '<th scope="row">Partenza</th><td>Bivio &lt;A&gt;</td>' ), 'righe con i valori escapati' );
$check( false !== strpos( $gr, '<td class="wm-segnaposto">Dato non ancora disponibile</td>' ), 'segnaposto' );
$check( '' === forestas_dettaglio_gruppo( 'y', 'Vuoto', [], false ), 'gruppo senza righe: niente' );

// Allegati e video in una funzione sola per tracce e POI (review 13/11): titolo, o nome del file decodificato; video
// con il loro titolo, o «Video N»; chiavi nuove (`attachments`, `videos`) e vecchie dei POI (`allegati`, `video`)
$al = forestas_dettaglio_allegati( [ 'attachments' => [ [ 'url' => 'http://x/Roadbook%20A.pdf', 'title' => null ], [ 'url' => '' ] ], 'videos' => [ [ 'url' => 'http://v/1', 'title' => 'Il sentiero' ], [ 'url' => 'http://v/2' ] ] ] );
$check( [ [ 'url' => 'http://x/Roadbook%20A.pdf', 'title' => 'Roadbook A.pdf' ] ] === $al['allegati'], 'allegati: senza titolo il nome del file decodificato' );
$check( 'Il sentiero' === ( $al['video'][0]['title'] ?? null ) && array_key_exists( 'title', $al['video'][1] ?? [] ) && null === $al['video'][1]['title'], 'video con il loro titolo' );
$vecchi = forestas_dettaglio_allegati( [ 'allegati' => [ 'http://x/a.pdf' ], 'video' => [ 'http://v/3' ] ] );
$check( 'a.pdf' === ( $vecchi['allegati'][0]['title'] ?? '' ) && 'http://v/3' === ( $vecchi['video'][0]['url'] ?? '' ), 'chiavi vecchie dei POI' );
$html_al = forestas_dettaglio_allegati_html( $al );
$check( false !== strpos( $html_al, '>Il sentiero<' ) && false !== strpos( $html_al, 'Video 2' ) && false !== strpos( $html_al, '>Roadbook A.pdf' ), 'HTML degli allegati e dei video' );
// oc:9163: allegati in una nuova finestra annunciata, come i video. Senza `download`, che farebbe scaricare il file
$check( 3 === substr_count( $html_al, ' target="_blank" rel="noopener"' ) && 3 === substr_count( $html_al, '<span class="screen-reader-text"> (si apre in una nuova finestra)</span></a>' ) && false === strpos( $html_al, ' download' ), 'allegati e video in una nuova finestra: ' . $html_al );
// Lo stesso negli allegati di news, eventi, «da sapere» e pagine (campo `wpf_allegati`, qui finto, con un file della libreria)
$library_file = (int) ( get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'application/pdf', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ] )[0] ?? 0 );
$fake_files   = fn( $value, $post_id, $key ) => 999999903 === (int) $post_id && FORESTAS_META_ALLEGATI === $key ? [ [ $library_file ] ] : $value;
add_filter( 'get_post_metadata', $fake_files, 10, 3 );
$post_files = forestas_allegati( 999999903 );
remove_filter( 'get_post_metadata', $fake_files, 10 );
$check( $library_file > 0, 'nella libreria media serve almeno un PDF per provare gli allegati di news e pagine: lancia prima `bin/wordpress-config.sh pagine --conferma`' );
$check( 0 === $library_file || 1 === substr_count( $post_files, ' target="_blank" rel="noopener"' ) && 1 === substr_count( $post_files, '(si apre in una nuova finestra)' ) && false === strpos( $post_files, ' download' ), 'news, eventi, «da sapere» e pagine: allegati in una nuova finestra: ' . $post_files );
$check( '' === forestas_dettaglio_allegati_html( [ 'allegati' => [], 'video' => [] ] ), 'senza allegati né video: niente' );

// oc:9163: collegamenti di percorsi e POI da `related_url` (etichetta → indirizzo), con la stessa lettura degli enti
$links = forestas_related_links( [ 'Wikipedia (italiano)' => 'http://it.wikipedia.org/wiki/Cala_Luna', 'Cattivo' => 'javascript:alert(1)', 'Vuoto' => ' ', 'Annidato' => [ 'x' ], '' => 'https://example.org/a' ] );
$check(
	[
		[ 'url' => 'http://it.wikipedia.org/wiki/Cala_Luna', 'title' => 'Wikipedia (italiano)' ],
		[ 'url' => 'https://example.org/a', 'title' => 'https://example.org/a' ],
	] === $links,
	'collegamenti: in ordine, senza le voci da scartare: ' . wp_json_encode( $links )
);
$check( [] === forestas_related_links( null ) && [] === forestas_related_links( 'https://example.org' ) && [] === forestas_related_links( 7 ) && [] === forestas_related_links( [] ), 'collegamenti: un valore che non è un elenco non dà link' );
$check(
	[
		[ 'url' => 'https://example.org/a', 'title' => 'https://example.org/a' ],
		[ 'url' => 'https://example.org/b', 'title' => 'https://example.org/b' ],
	] === forestas_related_links( [ 'https://example.org/a', 'https://example.org/b' ] ),
	'collegamenti: una lista semplice di indirizzi vale con l\'indirizzo come testo'
);
// Come negli enti e nella vista `full` di Drupal; il taglio a FORESTAS_COLLEGAMENTO_MAX è solo di news ed eventi
$long_label = str_repeat( 'Percorsi di accesso ', 8 ) . 'fine';
$check( false !== strpos( forestas_detail_links_html( forestas_related_links( [ $long_label => 'https://example.org/a' ] ) ), '>' . $long_label . '</span>' ), 'collegamenti: un\'etichetta oltre gli 80 caratteri esce intera' );
$html_links = forestas_detail_links_html( $links );
$check( 2 === substr_count( $html_links, '<li>' ) && 2 === substr_count( $html_links, 'class="forestas-link-freccia"' ) && 2 === substr_count( $html_links, ' target="_blank" rel="noopener"' ) && 2 === substr_count( $html_links, '<span class="screen-reader-text"> (si apre in una nuova finestra)</span></a>' ), 'collegamenti: un link per voce, con la freccia, in una nuova finestra annunciata' );
$check( false !== strpos( $html_links, 'href="http://it.wikipedia.org/wiki/Cala_Luna"' ) && false === strpos( $html_links, ' lang=' ), 'collegamenti: indirizzo dello shard, pagina italiana senza lang' );
$check( '' === forestas_detail_links_html( [] ), 'collegamenti: senza link niente elenco' );
$hostile = forestas_detail_links_html( forestas_related_links( [ '<b>"Uno"</b>' => 'www.sito.it' ] ) );
$check( false === strpos( $hostile, '<b>' ) && false !== strpos( $hostile, '&lt;b&gt;' ) && false !== strpos( $hostile, '://www.sito.it"' ), 'collegamenti: etichetta come testo, indirizzo senza protocollo completato' );
// Il campo del catasto ha una lingua sola: nella pagina inglese l'etichetta porta la sua (WCAG 3.1.2), l'indirizzo no
do_action( 'wpml_switch_language', 'en-us' );
$links_en = forestas_detail_links_html( $links );
do_action( 'wpml_switch_language', 'it' );
$check( 1 === substr_count( $links_en, ' lang="it"' ) && false !== strpos( $links_en, '<span lang="it">Wikipedia (italiano)</span>' ), 'collegamenti: etichetta italiana marcata nella pagina inglese' );
$check( 2 === substr_count( $links_en, '<span class="screen-reader-text"> (opens in a new window)</span></a>' ), 'collegamenti: nuova finestra annunciata in inglese, fuori dal testo italiano' );
// oc:9256: nella pagina di un percorso non si mostra il link alla pagina stessa («Scheda completa», oc:9240), riconosciuto
// dall'indirizzo e non dal testo. Nel dubbio il link resta
$own_link    = fn( int $id, string $title = 'Scheda completa' ): array => [ 'url' => "https://www.example.org/?wmwp_detail=track&wmwp_id={$id}", 'title' => $title ];
$other_links = array_map(
	fn( string $url ): array => [ 'url' => $url, 'title' => $url ],
	[
		'https://www.example.org/?wmwp_detail=track&wmwp_id=3260',
		'https://www.example.org/?wmwp_detail=track&wmwp_id=327',
		'https://www.example.org/?wmwp_detail=track&wmwp_id=326abc',
		'https://www.example.org/?wmwp_detail=poi&wmwp_id=326',
		'https://www.example.org/news/prova',
		'https://example.org/?id=326',
		'https://example.org/?wmwp_id=326',
		'https://example.org/?wmwp_detail=track&wmwp_id[]=326',
		'https://example.org/#?wmwp_detail=track&wmwp_id=326',
		'http:///?wmwp_detail',
		'www.sito.it',
	]
);
$check( [] === forestas_links_without_self( [ $own_link( 326 ) ], 326 ), 'link alla pagina stessa: tolto' );
$check( [] === forestas_links_without_self( [ $own_link( 326, 'Altro testo' ) ], 326 ), 'link alla pagina stessa: tolto con qualunque etichetta' );
$check( $other_links === forestas_links_without_self( array_merge( [ $own_link( 326 ) ], $other_links ), 326 ), 'link alla pagina stessa: gli altri restano, in ordine' );
// Stesso link nei «Collegamenti» di news ed eventi (campo `wpf_collegamenti`, qui finto): nuova finestra, testo a 80 caratteri
$fake_links = fn( $value, $post_id, $key ) => 999999903 === (int) $post_id && FORESTAS_META_COLLEGAMENTI === $key ? [ [ [ 'titolo' => 'Comune', 'url' => 'https://example.org/comune' ], [ 'titolo' => $long_label, 'url' => home_url( '/news/' ) ] ] ] : $value;
add_filter( 'get_post_metadata', $fake_links, 10, 3 );
$news_links = forestas_collegamenti( 999999903 );
remove_filter( 'get_post_metadata', $fake_links, 10 );
$check( 2 === substr_count( $news_links, ' target="_blank" rel="noopener"' ) && 2 === substr_count( $news_links, '(si apre in una nuova finestra)' ) && false !== strpos( $news_links, '…</span>' ), 'news ed eventi: collegamenti in una nuova finestra, anche quelli interni, con il testo ancora tagliato: ' . $news_links );

// oc:9105: il formato dall'estensione dell'indirizzo, in maiuscolo, come file-link del tema Drupal; il titolo
// dell'allegato è il testo del link di Drupal e non ha più l'estensione
$formats = array_map(
	'forestas_detail_file_format',
	[ 'http://localhost:9000/wmfe/forestas/1/media/97397/Carta_Sentieri_Bolotana_2021_IGM_1.pdf', 'http://x/Tracce_20sentieri_20Bolotana_1.kml', 'http://x/Roadbook%20A.PDF', 'http://x/a.gpx?v=2', 'http://x/senza-estensione', 'http://x/', '' ]
);
$check( [ 'PDF', 'KML', 'PDF', 'GPX', '', '', '' ] === $formats, 'formato del file dall\'estensione (' . wp_json_encode( $formats ) . ')' );
$html_al = forestas_dettaglio_allegati_html( forestas_dettaglio_allegati( [ 'attachments' => [ [ 'url' => 'http://x/Carta_IGM_1.pdf', 'title' => 'Carta Sentieri Bolotana 2021' ], [ 'url' => 'http://x/senza-estensione', 'title' => 'Senza formato' ] ], 'videos' => [ [ 'url' => 'http://v/1.mp4', 'title' => 'Il sentiero' ] ] ] ) );
$check( 1 === substr_count( $html_al, 'PDF' ) && false !== strpos( $html_al, 'Carta Sentieri Bolotana 2021' ), 'allegato con il formato nel link (' . $html_al . ')' );
$check( false === strpos( $html_al, 'MP4' ), 'video senza formato' );

// oc:9000: fascia della percorribilità — per ogni stato della scala presente, anche lo 0 e l'1 come nella scheda PDF
// (oc:9076), con la classe del valore per il colore; data solo se c'è, nota. I dati vengono da wmwp_walkability() del
// plugin, con il registro vero del child (6 stati)
// La fascia legge `percorribilita` degli indicatori (valore e fascia calcolati lì una volta, oc:9076)
$stato_per = function ( string $suffix, array $walkability = [], string $name = '3 — Parzialmente percorribile / in manutenzione' ): array {
	return forestas_dettaglio_indicatori(
		[
			// oc:9018: il nome viene dal termine dello shard (il registro non ha più i nomi)
			'taxonomies'  => [ 'walkability-status' => [ [ 'identifier' => 'walkability-status-' . $suffix, 'name' => [ 'it' => $name ] ] ] ],
			'walkability' => $walkability,
		]
	)['percorribilita'];
};
$fascia = forestas_detail_walkability_html( $stato_per( '3', [ 'description' => [ 'it' => 'zone di fango' ], 'last_update' => '2026-11-17T09:06:46+01:00', 'user' => 7 ] ) );
$check( false !== strpos( $fascia, 'wm-state--3' ) && false !== strpos( $fascia, '>Parzialmente percorribile / in manutenzione' ) && false === strpos( $fascia, '3 —' ), 'fascia: classe del valore, nome senza numero' );
$check( false !== strpos( forestas_detail_walkability_html( $stato_per( '0', [], '0 — Non percorribile' ) ), 'wm-state--0' ), 'fascia anche sullo 0' );
$check( false !== strpos( forestas_detail_walkability_html( $stato_per( '1', [], '1 — Non verificato' ) ), 'wm-state--1' ), 'fascia anche sull\'1' );
$check( false !== strpos( $fascia, 'stato aggiornato il' ) && false !== strpos( $fascia, '<time datetime="2026-11-17' ), 'fascia: data' );
$check( false !== strpos( $fascia, 'Nota: zone di fango' ), 'fascia: nota' );
$check( false === strpos( $fascia, 'Inserito da' ), 'fascia: niente «Inserito da»' );
$senza_data = forestas_detail_walkability_html( $stato_per( '4', [ 'last_update' => '2026-11-17T09:06:46+01:00', 'user' => null ] ) );
$check( '' !== $senza_data && false === strpos( $senza_data, 'aggiornato' ) && false === strpos( $senza_data, 'Nota' ), 'fascia senza data né nota' );
$check( '' === forestas_detail_walkability_html( forestas_dettaglio_indicatori( [] )['percorribilita'] ), 'nessuna fascia senza percorribilità' );
$check( '' === forestas_detail_walkability_html( $stato_per( 'closed' ) ), 'nessuna fascia per uno stato che il registro non conosce' );

// oc:9000: fascia «Avviso» dal dato vero, con la lingua del testo di ripiego
$avviso = forestas_detail_notice_html( [ 'message' => 'Frana al km 3', 'lang' => 'it', 'updated_at' => '2026-11-17T11:34:00+00:00' ] );
$check( false !== strpos( $avviso, 'wm-avviso' ) && false !== strpos( $avviso, 'Frana al km 3' ) && false !== strpos( $avviso, '<time datetime="2026-11-17' ), 'avviso: testo e data' );
$check( false === strpos( $avviso, 'wm-segnaposto' ), 'avviso: niente segnaposto' );
$check( '' === forestas_detail_notice_html( null ), 'nessun avviso, nessuna fascia' );

// oc:9000: nel dettaglio non ci sono segnalazioni né recensioni (primo rilascio senza); l'avviso vale anche per gli
// itinerari, che non hanno la fascia della percorribilità. Il template si genera davvero, con lo shard bloccato
$template = (string) file_get_contents( get_stylesheet_directory() . '/wp-package/track.php' );
$check( false === strpos( $template, "'Segnala'" ) && false === strpos( $template, "'Recensioni: '" ) && false === strpos( $template, 'Opinioni e recensioni' ), 'template senza segnalazioni né recensioni' );
$genera = function ( string $route_type, ?array $walkability_term = [ 'identifier' => 'walkability-status-0', 'name' => [ 'it' => '0 — Non percorribile' ] ], array $extra = [], array $taxonomies = [] ): string {
	$GLOBALS['wmwp_detail'] = [
		'type'    => 'track',
		'id'      => 999999901,
		'name'    => 'Prova',
		'lang'    => 'it',
		'feature' => [
			'type'       => 'Feature',
			'geometry'   => null,
			'properties' => [
				'id'                        => 999999901,
				'name'                      => [ 'it' => 'Prova' ],
				'not_accessible'            => true,
				'not_accessible_message'    => [ 'it' => 'Frana al km 3' ],
				'not_accessible_updated_at' => '2026-11-17T11:34:00+00:00',
				'taxonomies'                => [
					'route-type'         => [ [ 'identifier' => $route_type, 'name' => [ 'it' => 'x' ] ] ],
					'walkability-status' => null === $walkability_term ? [] : [ $walkability_term ],
				] + $taxonomies,
			] + $extra,
		],
	];
	$blocca = fn() => new WP_Error( 'test', 'shard bloccato nel test' );
	add_filter( 'pre_http_request', $blocca, 1 );
	ob_start();
	try {
		include get_stylesheet_directory() . '/wp-package/track.php';
	} finally {
		$html = (string) ob_get_clean();
		remove_filter( 'pre_http_request', $blocca, 1 );
		unset( $GLOBALS['wmwp_detail'] );
	}
	return $html;
};
$itinerario = $genera( 'route-type-itinerary' );
$check( false !== strpos( $itinerario, 'class="wm-avviso"' ) && false !== strpos( $itinerario, 'Frana al km 3' ), 'itinerario: fascia «Avviso»' );
$check( false === strpos( $itinerario, 'wm-state--' ), 'itinerario: niente fascia della percorribilità' );
$sentiero = $genera( 'route-type-trail' );
$check( false !== strpos( $sentiero, 'class="wm-avviso"' ) && false !== strpos( $sentiero, 'wm-state--0' ), 'sentiero: avviso e fascia della percorribilità' );
// Tacche per valore-indicatore (oc:9076): riga «0 su 5 · nome», legenda da 0 a 5 con tutti gli stati; senza
// percorribilità solo «Dato non ancora disponibile»
$check( false !== strpos( $sentiero, '0 su 5' ) && false !== strpos( $sentiero, 'Percorribilità, da 0 a 5' ) && false !== strpos( $sentiero, 'Validazione catastale, da 0 a 6' ), 'sentiero: riga e titoli delle legende per valore' );
$check( 1 === preg_match( '#<li><b>5</b> Tracciato controllato</li>#', $sentiero ), 'legenda: lo stato 5 col nome del child (nessun sentiero lo ha nella copia)' );
// Roadbook (oc:9197): fisarmonica comune, prima tappa aperta. Il markup non ha pulsanti né `hidden`: li mette accordion.js,
// e senza JavaScript si leggono tutte le tappe
$stages   = array_map( fn( int $n ): array => [ 'title' => [ 'it' => "Tappa {$n}" ], 'content' => [ 'it' => "<p>Testo {$n}</p>" ] ], [ 1, 2 ] );
$roadbook = $genera( 'route-type-trail', null, [ 'config_detail' => [ [ 'box_type' => 'info', 'items' => $stages ] ] ] );
$check( 1 === preg_match( '#<div class="wm-rb__i" data-forestas-accordion="open">\s*<h3 class="wm-rb__h" data-accordion-title data-accordion-button="wm-rb__btn">Tappa 1</h3>\s*<div class="wm-rb__p" id="wm-rb-0" data-accordion-panel><p>Testo 1</p></div>#', $roadbook ), 'roadbook: prima tappa aperta' );
$check( 1 === preg_match( '#<div class="wm-rb__i" data-forestas-accordion="closed">\s*<h3[^>]*>Tappa 2</h3>\s*<div class="wm-rb__p" id="wm-rb-1" data-accordion-panel><p>Testo 2</p></div>#', $roadbook ), 'roadbook: seconda tappa chiusa solo dallo script' );
// Barra in alto: la percorribilità con il quadratino del colore della fascia, come la tavola del sentiero del wireframe
// (#s2, `.ss-st`), non più l'accatastamento (Rubens, 01/12, oc:9076)
$check( 1 === preg_match( '#<span class="wm-stick__st"><i class="wm-stick__sq wm-stick__sq--red" aria-hidden="true"></i>Non percorribile</span>#', $sentiero ), 'barra in alto: percorribilità col quadratino rosso, nome senza numero' );
$no_walkability = $genera( 'route-type-trail', null );
$check( false === strpos( $no_walkability, 'wm-stick__st' ), 'barra in alto: nessuno stato senza percorribilità' );
$check( false !== strpos( $no_walkability, 'Dato non ancora disponibile' ) && false === strpos( $no_walkability, 'su 5' ) && false === strpos( $no_walkability, 'wm-state--' ), 'senza percorribilità: nessun conteggio, nessuna fascia' );
// Attività e avvertenze con l'icona (oc:9237): tabella delle difficoltà, attività, avvertenze; ogni parte c'è solo se ha dati.
// Lo shard è bloccato, quindi il set delle icone non risponde: restano lo spazio vuoto e il nome
$with_terms = function ( array $families ) use ( $genera ): string {
	return $genera( 'route-type-trail', null, [], $families );
};
$activity     = [ 'activity' => [ [ 'identifier' => 'hiking', 'name' => [ 'it' => 'Escursionismo', 'en' => 'Hiking' ], 'icon_name' => 'txn-test-9237' ] ] ];
$difficulty   = [ 'hiking-difficulty' => [ [ 'identifier' => 'x', 'name' => [ 'it' => 'EE' ] ] ] ];
$warnings     = [ 'warnings' => [ [ 'identifier' => 'ticks', 'name' => [ 'it' => 'Zecche', 'en' => 'watch out for ticks' ] ] ] ];
$all          = $with_terms( $activity + $difficulty + $warnings );
$positions    = array_map( fn( string $part ) => strpos( $all, $part ), [ 'id="wm-attivita"', 'class="wm-diff"', 'id="wm-terms-activity"', 'id="wm-terms-warnings"' ] );
$sorted       = $positions;
sort( $sorted );
$check( ! in_array( false, $positions, true ) && $sorted === $positions, 'tabella, attività e avvertenze in quest\'ordine (' . wp_json_encode( $positions ) . ')' );
$check( false !== strpos( $all, '<h3 class="wm-terms__h" id="wm-terms-warnings">Avvertenze e pericoli</h3><ul class="wmwp-terms wm-terms wm-terms--warnings" role="list" aria-labelledby="wm-terms-warnings">' ), 'titolo ed elenco delle avvertenze' );
$check( false !== strpos( $all, '<h3 class="wm-terms__h" id="wm-terms-activity">Attività</h3><ul class="wmwp-terms wm-terms wm-terms--activity" role="list" aria-labelledby="wm-terms-activity"><li class="wmwp-terms__item"><span class="wmwp-terms__icon" aria-hidden="true"></span><span class="wmwp-terms__name">Escursionismo</span></li></ul>' ), 'attività: spazio dell\'icona vuoto se il set non risponde' );
$check( false === strpos( $all, 'Avvertenze:' ), 'niente frase con le virgole' );
$check( false !== strpos( $all, '<caption class="screen-reader-text">Difficoltà per attività</caption>' ), 'tabella delle difficoltà con un nome' );
$only_activity = $with_terms( $activity );
$check( false !== strpos( $only_activity, 'id="wm-terms-activity"' ) && false === strpos( $only_activity, 'class="wm-diff"' ) && false === strpos( $only_activity, 'wm-terms-warnings' ), 'solo attività: niente tabella né avvertenze' );
$only_warnings = $with_terms( $warnings );
$check( false !== strpos( $only_warnings, 'id="wm-terms-warnings"' ) && false === strpos( $only_warnings, 'wm-terms-activity' ), 'solo avvertenze: niente titolo delle attività' );
$check( false === strpos( $sentiero, 'wm-attivita' ), 'niente dei tre: nessuna sezione' );
do_action( 'wpml_switch_language', 'en-us' );
$all_en = $with_terms( $activity + $difficulty + $warnings );
do_action( 'wpml_switch_language', 'it' );
$check( false !== strpos( $all_en, '>Warnings and dangers</h3>' ) && false !== strpos( $all_en, '>Activities</h3>' ) && false !== strpos( $all_en, '>Difficulty by activity</caption>' ), 'titoli in inglese' );
$check( false !== strpos( $all_en, '<span class="wmwp-terms__name">Watch out for ticks</span>' ), 'avvertenza inglese con la maiuscola' );
// Pagina inglese: un nome della legenda in un'altra lingua è marcato con lang (WCAG 3.1.2)
update_option( WMWP_TRACKS_COPY_OPTION, [ [ 'terms' => [ 'validation-status' => [ [ 'identifier' => 'validation-status-2', 'name' => [ 'it' => '2 — In fase di controllo' ] ] ] ] ] ], false );
do_action( 'wpml_switch_language', 'en-us' );
$trail_en = $genera( 'route-type-trail' );
do_action( 'wpml_switch_language', 'it' );
$check( 1 === preg_match( '#<li><b>2</b> <span lang="it">In fase di controllo</span></li>#', $trail_en ), 'legenda inglese: nome italiano dello shard marcato' );
$check( 1 === preg_match( '#<li><b>6</b> Complete and managed trail</li>#', $trail_en ), 'legenda inglese: ripiego del child in inglese' );
$check( false === strpos( $sentiero, '>Segnala<' ) && false === strpos( $sentiero, 'Opinioni e recensioni' ), 'sentiero: niente segnalazioni né recensioni' );
// Breadcrumb del dettaglio (Rubens, 19/11): Home › pagina d'elenco del tipo › nome, come nelle altre pagine del sito
// La voce di mezzo ha il nome della voce del menu principale («Punti di interesse»), non il titolo della pagina, che
// per i POI è ancora «Da vedere» (Rubens, 19/11)
$elenco = function ( string $chiave, string $nome ): string {
	$id = forestas_pagina_per_chiave( $chiave );
	return $id ? '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $nome ) . '</a><span aria-hidden="true">›</span>' : 'pagina ' . $chiave . ' assente';
};
// Ogni briciola di pane del child ha il nome «Percorso di navigazione» / «Breadcrumb»: «Briciole di pane», la traduzione di
// Drupal, VoiceOver la legge alla lettera (14/12, oc:9135)
$percorsi = [];
foreach ( array_merge( glob( get_stylesheet_directory() . '/*.php' ), glob( get_stylesheet_directory() . '/inc/*.php' ), glob( get_stylesheet_directory() . '/templates/*.php' ) ) as $file ) {
	$source = (string) file_get_contents( $file );
	if ( false !== strpos( $source, 'forestas-percorso' ) && false !== strpos( $source, 'aria-label' ) ) {
		$percorsi[ basename( $file ) ] = false === strpos( $source, 'Briciole di pane' ) && false !== strpos( $source, "forestas_testo( 'Percorso di navigazione', 'Breadcrumb' )" );
	}
}
$check( count( $percorsi ) >= 4 && ! in_array( false, $percorsi, true ), 'briciole di pane: nome «Percorso di navigazione» in ogni template (' . wp_json_encode( $percorsi ) . ')' );
$check( false !== strpos( $sentiero, '<nav class="forestas-percorso" aria-label="Percorso di navigazione"><a href="' ) && false !== strpos( $sentiero, $elenco( 'sentieri', 'Sentieri' ) . '<span><span aria-current="page">Prova</span> <span class="forestas-edit-link">' ), 'sentiero: breadcrumb Home › Sentieri › nome' );
$check( false !== strpos( $itinerario, $elenco( 'itinerari', 'Itinerari' ) . '<span><span aria-current="page">Prova</span> <span class="forestas-edit-link">' ), 'itinerario: breadcrumb Home › Itinerari › nome' );
$check( strpos( $sentiero, 'class="forestas-percorso"' ) < strpos( $sentiero, 'class="forestas-azioni wm-actions"' ) && strpos( $sentiero, '</header>' ) < strpos( $sentiero, 'class="forestas-percorso"' ), 'sentiero: breadcrumb fra la testata e i pulsanti' );
$check( false !== strpos( forestas_dettaglio_percorso( 'poi', 'Sos Nibberos' ), $elenco( 'da-vedere', 'Punti di interesse' ) . '<span aria-current="page">Sos Nibberos</span>' ), 'POI: breadcrumb Home › Punti di interesse › nome' );
$check( false !== strpos( forestas_dettaglio_percorso( 'cammino', 'Tappa 1' ), $elenco( 'cammini', 'Cammini' ) ), 'cammino: breadcrumb con Cammini' );
$check( false !== strpos( (string) file_get_contents( get_stylesheet_directory() . '/wp-package/poi.php' ), 'forestas_dettaglio_percorso(' ), 'POI: il template stampa la breadcrumb' );
$check( 'Punti di interesse' === forestas_voce_menu_principale( forestas_pagina_per_chiave( 'da-vedere' ) ) && '' === forestas_voce_menu_principale( 0 ), 'nome della voce del menu principale, in maiuscolo solo la prima lettera' );
// «Stampa» (oc:9018, stampa di oc:8982): solo con `OPTIONS.ec_pdf_enabled` acceso nel config.json, link alla scheda
// dello shard nella lingua della pagina, `rel="nofollow"` (la rotta accoda la generazione), nuova finestra annunciata
$check( false === strpos( $sentiero, '>Stampa' ) && false === strpos( $itinerario, '>Stampa' ), 'traccia: niente «Stampa» con la stampa spenta (config.json di UAT)' );
$genera_poi = function ( array $extra = [] ): string {
	$GLOBALS['wmwp_detail'] = [
		'type'    => 'poi',
		'id'      => 999999902,
		'name'    => 'Punto',
		'lang'    => 'it',
		'url'     => '',
		'feature' => [
			'type'       => 'Feature',
			'geometry'   => [ 'type' => 'Point', 'coordinates' => [ 9.1, 40.1 ] ],
			'properties' => [ 'id' => 999999902, 'name' => [ 'it' => 'Punto' ] ] + $extra,
		],
	];
	$blocca = fn() => new WP_Error( 'test', 'shard bloccato nel test' );
	add_filter( 'pre_http_request', $blocca, 1 );
	ob_start();
	try {
		include get_stylesheet_directory() . '/wp-package/poi.php';
	} finally {
		$html = (string) ob_get_clean();
		remove_filter( 'pre_http_request', $blocca, 1 );
		unset( $GLOBALS['wmwp_detail'] );
	}
	return $html;
};
$check( false === strpos( $genera_poi(), '>Stampa' ), 'POI: niente «Stampa» con la stampa spenta' );
// oc:9163: sezione «Collegamenti» sotto «Allegati», nella traccia prima dei dati e nel POI in fondo; senza link nessuna
// sezione. Il titolo dà il nome alla regione
$related       = [ 'related_url' => [ 'Wikipedia' => 'https://it.wikipedia.org/wiki/Prova', 'Gestore' => 'https://example.org/gestore' ], 'forestas' => [ 'attachments' => [ [ 'url' => 'http://x/a.pdf', 'title' => 'Carta' ] ] ] ];
$links_section = '#<section class="wm-sec" aria-labelledby="wm-collegamenti">\s*<h2 class="wm-sec__h" id="wm-collegamenti">%s</h2>\s*<ul class="wm-links" role="list">.*Wikipedia.*Gestore.*</ul>\s*</section>#s';
$track_links   = $genera( 'route-type-trail', null, $related );
$check( 1 === preg_match( sprintf( $links_section, 'Collegamenti' ), $track_links ), 'traccia: sezione «Collegamenti» con i link in ordine' );
$check( false !== strpos( $track_links, 'id="wm-allegati"' ) && strpos( $track_links, 'id="wm-allegati"' ) < strpos( $track_links, 'id="wm-collegamenti"' ) && strpos( $track_links, 'id="wm-collegamenti"' ) < strpos( $track_links, 'id="wm-dati"' ), 'traccia: «Collegamenti» fra «Allegati» e i dati' );
$check( 1 === preg_match( sprintf( $links_section, 'Collegamenti' ), $genera( 'route-type-itinerary', null, [ 'related_url' => $related['related_url'] ] ) ), 'traccia senza allegati: «Collegamenti» c\'è lo stesso' );
$poi_links = $genera_poi( $related );
$check( 1 === preg_match( sprintf( $links_section, 'Collegamenti' ), $poi_links ), 'POI: sezione «Collegamenti» con i link in ordine' );
$check( false !== strpos( $poi_links, 'id="wm-allegati"' ) && strpos( $poi_links, 'id="wm-allegati"' ) < strpos( $poi_links, 'id="wm-collegamenti"' ), 'POI: «Collegamenti» dopo «Allegati»' );
foreach ( [ [], [ 'related_url' => [] ], [ 'related_url' => 'https://example.org' ], [ 'related_url' => [ 'Cattivo' => 'javascript:alert(1)' ] ] ] as $without ) {
	$check( false === strpos( $genera( 'route-type-trail', null, $without ) . $genera_poi( $without ), 'wm-collegamenti' ), 'senza link da mostrare: nessuna sezione «Collegamenti» ' . wp_json_encode( $without ) );
}
do_action( 'wpml_switch_language', 'en-us' );
$track_links_en = $genera( 'route-type-trail', null, $related );
$poi_links_en   = $genera_poi( $related );
do_action( 'wpml_switch_language', 'it' );
$check( 1 === preg_match( sprintf( $links_section, 'Links' ), $track_links_en ) && 1 === preg_match( sprintf( $links_section, 'Links' ), $poi_links_en ), 'pagina inglese: sezione «Links» in traccia e POI' );
// oc:9256: la voce dello shard che porta alla pagina stessa; il percorso di prova ha id 999999901, il POI 999999902
$self_url    = 'https://www.example.org/?wmwp_detail=track&wmwp_id=';
$only_self   = [ 'related_url' => [ 'Scheda completa' => $self_url . '999999901' ] ];
$self_first  = [ 'related_url' => $only_self['related_url'] + $related['related_url'] ];
$self_titles = [ 'it' => 'Collegamenti', 'en-us' => 'Links' ];
foreach ( $self_titles as $wpml => $section_title ) {
	do_action( 'wpml_switch_language', $wpml );
	$self_pages = array_map( fn( string $route_type ): string => $genera( $route_type, null, $only_self ), [ 'route-type-trail', 'route-type-itinerary', 'route-type-walk' ] );
	$self_mixed = $genera( 'route-type-trail', null, $self_first );
	do_action( 'wpml_switch_language', 'it' );
	$check( false === strpos( implode( '', $self_pages ), 'wm-collegamenti' ), "solo il link a sé stessa: nessuna sezione ({$wpml})" );
	$check( 1 === preg_match( sprintf( $links_section, $section_title ), $self_mixed ) && false === strpos( $self_mixed, 'Scheda completa' ) && false === strpos( $self_mixed, 'wmwp_id=999999901' ), "il link a sé stessa sparisce, gli altri restano in ordine ({$wpml})" );
}
$check( false !== strpos( $genera_poi( [ 'related_url' => [ 'Percorso' => $self_url . '999999902' ] ] ), 'wmwp_id=999999902' ), 'POI: un percorso con lo stesso numero resta' );
$stampa_config                          = get_option( WMWP_APP_CONFIG_OPTION );
$stampa_config['config']['OPTIONS']     = [ 'ec_pdf_enabled' => true ];
$stampa_config['config']['LANGUAGES']   = [ 'default' => 'it', 'available' => [ 'en', 'it' ] ];
update_option( WMWP_APP_CONFIG_OPTION, $stampa_config, false );
$origine   = wmwp_configured_api_urls()['origin'];
$pulsante  = function ( string $href ): string {
	return '<a class="forestas-pulsante" href="' . esc_url( $href ) . '" target="_blank" rel="nofollow noopener">Stampa<span class="screen-reader-text"> (si apre in una nuova finestra)</span></a>';
};
$sentiero_stampa = $genera( 'route-type-trail' );
$check( false !== strpos( $sentiero_stampa, $pulsante( $origine . '/print/ec-track/999999901?lang=it' ) ), 'traccia: «Stampa» verso la scheda dello shard' );
$check( strpos( $sentiero_stampa, '>Stampa' ) < strpos( $sentiero_stampa, 'forestas-condividi' ), 'traccia: «Stampa» prima di «Condividi»' );
$check( false !== strpos( $genera_poi(), $pulsante( $origine . '/print/ec-poi/999999902?lang=it' ) ), 'POI: «Stampa» verso la scheda dello shard' );
// Un helper solo per i due template, che regge un plugin senza wmwp_detail_print_url() (review interna, B1)
foreach ( [ 'track', 'poi' ] as $t ) {
	$sorgente = (string) file_get_contents( get_stylesheet_directory() . "/wp-package/{$t}.php" );
	$check( false !== strpos( $sorgente, 'forestas_dettaglio_stampa( $detail )' ) && false === strpos( $sorgente, 'wmwp_detail_print_url(' ), "{$t}: «Stampa» dall'helper del child" );
}
// «[modifica]» (oc:9152): nella breadcrumb dopo il nome, come su Wikipedia, verso il form di Nova dello shard configurato,
// per tutti i visitatori; `rel="nofollow"` come «Stampa» (i crawler non lo seguono), nuova finestra annunciata
if ( ! function_exists( 'forestas_detail_edit_link' ) ) {
	$check( false, 'forestas_detail_edit_link non esiste' );
} else {
	$edit_link = function ( string $href, string $label = 'modifica', string $new_window_note = ' (si apre in una nuova finestra)' ): string {
		return '<span class="forestas-edit-link"><span aria-hidden="true">[</span><a href="' . esc_url( $href ) . '" target="_blank" rel="nofollow noopener">' . $label
			. '<span class="screen-reader-text">' . $new_window_note . '</span></a><span aria-hidden="true">]</span></span>';
	};
	$check( false !== strpos( $sentiero_stampa, $edit_link( $origine . '/nova/resources/ec-tracks/999999901/edit' ) ), 'traccia: «[modifica]» verso il form di Nova' );
	$check( false !== strpos( $sentiero_stampa, '<span aria-current="page">Prova</span> ' . $edit_link( $origine . '/nova/resources/ec-tracks/999999901/edit' ) . '</span></nav>' ), 'traccia: «[modifica]» nella breadcrumb, dopo il nome' );
	$check( 1 === preg_match( '#<span aria-current="page">[^<]+</span> ' . preg_quote( $edit_link( $origine . '/nova/resources/ec-pois/999999902/edit' ), '#' ) . '</span></nav>#', $genera_poi() ), 'POI: «[modifica]» nella breadcrumb, dopo il nome' );
	$check( 1 === substr_count( $sentiero_stampa, '/nova/resources/' ) && 1 === substr_count( $genera_poi(), '/nova/resources/' ), 'un solo link verso Nova: niente «Modifica» nella riga dei tasti' );
	$check( false === strpos( forestas_dettaglio_percorso( 'area', 'Area F' ), 'forestas-edit-link' ) && false !== strpos( forestas_dettaglio_percorso( 'area', 'Area F' ), '<span aria-current="page">Area F</span></nav>' ), 'area: breadcrumb senza «[modifica]»' );
	$check( false !== strpos( $genera( 'route-type-itinerary' ), $edit_link( $origine . '/nova/resources/ec-tracks/999999901/edit' ) ), 'itinerario: «[modifica]»' );
	$check( false !== strpos( $genera( 'route-type-walk' ), $edit_link( $origine . '/nova/resources/ec-tracks/999999901/edit' ) ), 'cammino: «[modifica]»' );
	$check( false !== strpos( $genera_poi(), $edit_link( $origine . '/nova/resources/ec-pois/999999902/edit' ) ), 'POI: «[modifica]» verso il form di Nova' );
	$check( false !== strpos( $sentiero, '>modifica<' ), 'traccia: «[modifica]» anche con la stampa spenta' );
	// Senza origin, senza id o con un tipo sconosciuto: niente link
	$no_origin = fn( $urls ) => [ 'origin' => '' ] + $urls;
	add_filter( 'wmwp_api_urls', $no_origin );
	$check( '' === forestas_detail_edit_link( [ 'type' => 'track', 'id' => 5 ] ), 'senza shard: niente «[modifica]»' );
	$check( false === strpos( $genera_poi(), '>modifica<' ), 'POI senza shard: niente «[modifica]»' );
	$check( false === strpos( $genera( 'route-type-trail' ), '>modifica<' ), 'traccia senza shard: niente «[modifica]»' );
	remove_filter( 'wmwp_api_urls', $no_origin );
	$check( '' === forestas_detail_edit_link( [ 'type' => 'track', 'id' => 0 ] ) && '' === forestas_detail_edit_link( [ 'type' => 'poi' ] ), 'senza id: niente «[modifica]»' );
	$check( '' === forestas_detail_edit_link( [ 'type' => 'area', 'id' => 5 ] ), 'tipo sconosciuto: niente «[modifica]»' );
	// In inglese
	$english = fn() => 'en';
	add_filter( 'wpml_current_language', $english );
	$check( $edit_link( $origine . '/nova/resources/ec-pois/7/edit', 'edit', ' (opens in a new window)' ) === forestas_detail_edit_link( [ 'type' => 'poi', 'id' => 7 ] ), 'POI in inglese: «[edit]»' );
	remove_filter( 'wpml_current_language', $english );
	// Un helper solo per i due template
	foreach ( [ 'track', 'poi' ] as $t ) {
		$check( 1 === substr_count( (string) file_get_contents( get_stylesheet_directory() . "/wp-package/{$t}.php" ), 'forestas_detail_edit_link( $detail )' ), "{$t}: «[modifica]» dall'helper del child" );
	}
}
update_option( WMWP_APP_CONFIG_OPTION, [ 'url' => wmwp_app_config_url(), 'config' => json_decode( (string) file_get_contents( WMWP_PATH . 'tests/fixtures/config-uat.json' ), true ) ], false );

// oc:9000: controllo unico della versione del plugin (la legenda delle tacche sta in tests/statuses.php, oc:9076)
$check( forestas_plugin_ready() && forestas_plugin_ready( '0.6.0' ) && forestas_plugin_ready( '0.10.0' ), 'plugin dalla 0.6.0: pronto (oc:9018)' );
$check( ! forestas_plugin_ready( '0.5.0' ) && ! forestas_plugin_ready( '' ), 'plugin più vecchio: il child degrada' );

// oc:9000: il tipo delle tracce viene da `route-type`, famiglia di forestas indicata al plugin
// Testo alternativo delle foto (oc:9120): la didascalia dello shard che è solo il nome del file non si legge allo
// screen reader; nella testata la foto diventa decorativa, nella galleria il link prende «Foto N di M»
$check( '' === forestas_foto_alt( 'IMG_20230618_105138' ) && '' === forestas_foto_alt( 'DSC_9009' ) && '' === forestas_foto_alt( 'sentiero.jpg' ), 'alt: nomi di file scartati' );
$check( 'Nuraghe Losa' === forestas_foto_alt( 'Nuraghe Losa' ) && 'Monte Linas 1236' === forestas_foto_alt( ' Monte Linas 1236 ' ), 'alt: didascalie vere tenute' );
$foto = fn( string $caption, string $n ) => [ 'url' => "http://x/$n.jpg", 'sizes' => [ '1440x500' => "http://x/$n-1440.jpg", '400x200' => "http://x/$n-400.jpg" ], 'caption' => [ 'it' => $caption ] ];
$con_foto = $genera( 'route-type-trail', null, [ 'feature_image' => $foto( 'IMG_20230618_105138', 'a' ), 'image_gallery' => [ $foto( 'IMG_20230618_105138', 'a' ), $foto( 'Vista dal Monte Linas', 'b' ) ] ] );
$check( 1 === preg_match( '#<img class="wm-hero__img" src="http://x/a-1440\.jpg" alt=""#', $con_foto ), 'testata: nome del file come didascalia, foto decorativa' );
$check( false !== strpos( $con_foto, 'src="http://x/a-400.jpg" alt="Foto 1 di 2"' ) && false !== strpos( $con_foto, 'src="http://x/b-400.jpg" alt="Vista dal Monte Linas"' ), 'galleria: «Foto N di M» al posto del nome del file, didascalia vera tenuta' );
// Galleria allo screen reader (VoiceOver, 14/12, oc:9135). Nella didascalia nascosta Safari scarta lo spazio fra i due <em>
// (anche con white-space: nowrap o &nbsp;) e legge autore ed ente come una parola sola: lo spazio sta dentro <em class="auth">, solo se l'autore
// c'è (la lightbox mette «Foto di:» con .auth:not(:empty)); fra i due <em> niente, come prima, per non allargare lo stacco
// della lightbox. Una didascalia che è il nome del file resta (la lightbox la mostra, come deciso con oc:9120) ma nascosta
// allo screen reader, come per il testo alternativo.
$check( 'Autore Prova ' === forestas_gallery_author( ' Autore Prova ' ) && '' === forestas_gallery_author( '' ) && '' === forestas_gallery_author( '  ' ), 'galleria: autore con lo spazio in fondo, vuoto se manca' );
$con_autore = $genera( 'route-type-trail', null, [ 'image_gallery' => [ $foto( 'Vista dal Monte Linas', 'b' ) + [ 'author' => 'Autore Prova', 'credits' => 'Ente Prova' ], $foto( 'Vista dal Monte Linas', 'c' ) + [ 'credits' => 'Solo Ente' ] ] ] );
$check( false !== strpos( $con_autore, '<em class="auth">Autore Prova </em><em class="cred">Ente Prova</em>' ) && false !== strpos( $con_autore, '<em class="auth"></em><em class="cred">Solo Ente</em>' ), 'galleria: spazio dentro l\'autore, autore vuoto senza spazio' );
$check( false !== strpos( $con_foto, '<p aria-hidden="true">IMG_20230618_105138</p>' ) && false !== strpos( $con_foto, '<p>Vista dal Monte Linas</p>' ), 'galleria: nome del file nella didascalia nascosto allo screen reader, didascalia vera letta' );
$gallerie = [];
foreach ( [ 'wp-package/track.php', 'wp-package/poi.php', 'templates/ente-detail.php', 'inc/pagine-statiche.php' ] as $file ) {
	$source            = (string) file_get_contents( get_stylesheet_directory() . '/' . $file );
	$gallerie[ $file ] = 1 === substr_count( $source, 'forestas_gallery_author(' ) && 0 === substr_count( $source, '</em> <em class="cred">' )
		&& ( 'inc/pagine-statiche.php' === $file || 1 === substr_count( $source, '<div class="visually-hidden"><p<?php echo \'\' === forestas_foto_alt(' ) );
}
$check( ! in_array( false, $gallerie, true ), 'gallerie: autore con lo spazio dentro, nomi di file nascosti allo screen reader (' . wp_json_encode( $gallerie ) . ')' );
// Il «▾» dei pulsanti che aprono tappe e gruppi è scritto dal CSS: senza il testo alternativo vuoto ("▾" / "") VoiceOver lo
// legge nel nome del pulsante («Tappa 1 ▾»); la prima dichiarazione resta per i browser che non lo capiscono
$css_dettaglio = (string) file_get_contents( get_stylesheet_directory() . '/assets/css/dettaglio.css' );
$check( 0 === preg_match( '/content:\s*"▾"\s*;(?!\s*content:\s*"▾"\s*\/\s*""\s*;)/u', $css_dettaglio ) && 2 === substr_count( $css_dettaglio, 'content: "▾" / "";' ), 'dettaglio.css: ▾ dei pulsanti senza nome per lo screen reader' );
// Lo spazio dentro <em class="auth"> resta solo con la didascalia nascosta su una riga: larga 1px e senza white-space: nowrap,
// ogni parola va a capo e Safari perde lo spazio in fondo all'autore (prova con VoiceOver del 14/12)
$style_css = (string) file_get_contents( get_stylesheet_directory() . '/style.css' );
$check( 1 === preg_match( '/\.forestas-galleria \.visually-hidden \{[^}]*white-space: nowrap;/', $style_css ) && 1 === preg_match( '/\.wm-gal \.visually-hidden \{[^}]*white-space: nowrap;/', $css_dettaglio ), 'gallerie: didascalia nascosta su una riga sola (white-space: nowrap)' );
$ente_template = (string) file_get_contents( get_stylesheet_directory() . '/templates/ente-detail.php' );
$check( 1 === preg_match( '/class="forestas-testata-sfondo".*?alt="<\?php echo esc_attr\( forestas_foto_alt\(/', $ente_template ), 'ente: foto della testata decorativa se la didascalia è il nome del file' );
$check( 1 === substr_count( $ente_template, 'forestas_galleria_alt(' ), 'ente: galleria con «Foto N di M» quando la didascalia manca o è il nome del file' );
$poi_template = (string) file_get_contents( get_stylesheet_directory() . '/wp-package/poi.php' );
// forestas_foto_alt() due volte: foto della testata e didascalia nascosta della galleria (oc:9135)
$check( 2 === substr_count( $poi_template, 'forestas_foto_alt(' ) && 1 === substr_count( $poi_template, 'forestas_galleria_alt(' ), 'POI: testata e galleria con lo stesso testo alternativo' );

$check( 'route-type' === wmwp_track_kind_taxonomy(), 'famiglia del tipo indicata al plugin' );

// Dettaglio della traccia dal file v1 (scrum del 19/11, oc:8997): il plugin legge tracks/v1/<id>.json
$check( 'v1' === apply_filters( 'wmwp_track_json_version', '' ), 'versione del file della traccia: v1' );

$ripristina_config();

// Campi senza dato nascosti e «Area riservata» del footer (anteprima del 03/12): nel CSS del child, non nel CSS aggiuntivo
$check( 1 === preg_match( '/table\.wm-dt\[aria-labelledby="wm-gr-2"\] > tbody > tr:last-child,[^{]*section\[aria-labelledby="wm-sintesi"\] table\.wm-dt > tbody > tr:nth-child\(2\),[^{]*tr:nth-child\(3\) \{\s*display: none;/', $style_css ), 'righe senza dato nascoste: accatastamento, gestore, iscrizione al registro' );
$check( 1 === preg_match( '/\.forestas-legali \.menu > li:has\(> a\[href\*="login\.regione\.sardegna\.it"\]\) \{\s*display: none;/', $style_css ), '«Area riservata» nascosta nel footer' );

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

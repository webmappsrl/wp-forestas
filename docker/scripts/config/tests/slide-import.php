<?php
/**
 * Test (oc:9005): slide della home da Drupal. Il controllo della copia non blocca un set di slide sostituito per intero
 * (lavoro normale della redazione) e blocca solo una copia senza nessuna slide da mostrare mentre WordPress ne ha. Dalla
 * copia Drupal: 4 slide italiane e 2 inglesi; la 1078 con titolo visualizzato, testo, immagine, ordine e «mostra nello
 * slider»; il pulsante come campo link `[ testo, uri ]`, che il giro riscrive verso le pagine del sito. Le slide non
 * sono bersagli dei link delle altre pagine: non hanno una pagina pubblica.
 * Serve la copia Drupal raggiungibile (in locale il tunnel di docs/howto/copia-database-drupal.md del repo forestas).
 * Si lancia con: docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/slide-import.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Scrive solo una slide di prova, che cancella.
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

require_once dirname( __DIR__ ) . '/import-tipi.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

foreach ( [ 'wpf_slide_type', 'wpf_drupal_slide' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$tipo = wpf_slide_type();
$check( in_array( 'slide', array_column( wpf_import_tipi(), 'post_type' ), true ), 'le slide nel giro dei tipi importati' );
$check( false === ( $tipo['linkable'] ?? true ), 'le slide non sono bersagli dei link' );

// Una slide non è il bersaglio di un link verso il suo nodo Drupal: non ha una pagina
$probe = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'publish', 'post_title' => 'Slide di prova 9005' ] );
update_post_meta( $probe, WPF_META_NID, '999905' );
update_post_meta( $probe, WPF_META_LANGCODE, 'it' );
$found = wpf_contenuto_per_nodo( 999905, 'it' );
wp_delete_post( $probe, true );
$check( 0 === $found, 'una slide non è il bersaglio dei link verso il suo nodo: ' . $found );

// Controllo della copia: un set sostituito per intero passa, una copia senza slide da mostrare si blocca
$post      = fn( string $status ): WP_Post => new WP_Post( (object) [ 'ID' => 1, 'post_status' => $status ] );
$existing = [
	1076 => [ 'it' => $post( 'publish' ) ],
	1078 => [ 'it' => $post( 'publish' ) ],
	1101 => [ 'it' => $post( 'publish' ) ],
	1325 => [ 'it' => $post( 'publish' ) ],
];
$replaced     = [
	9001 => [ 'it' => [ 'status' => true ] ],
	9002 => [ 'it' => [ 'status' => true ] ],
];
$check( null === wpf_import_controlla( $tipo, $replaced, $existing, false )['errore'], 'set di slide sostituito per intero: nessun blocco' );
$empty_copy = wpf_import_controlla( $tipo, [ 1078 => [ 'it' => [ 'status' => false ] ] ], $existing, false );
$check( null !== $empty_copy['errore'] && false !== strpos( (string) $empty_copy['errore'], 'nessuna slide' ), 'copia senza slide da mostrare: blocco (' . $empty_copy['errore'] . ')' );
$check( null === wpf_import_controlla( $tipo, [], [], false )['errore'], 'nessuna slide né in WordPress né nella copia: nessun blocco' );
$hidden = wpf_import_controlla( $tipo, [ 1078 => [ 'it' => [ 'status' => true, 'visible' => false ] ] ], $existing, false );
$check( null !== $hidden['errore'], 'copia con slide pubblicate ma nessuna da mostrare: blocco' );

// Dalla copia Drupal
try {
	$db = wpf_drupal_connessione();
} catch ( Throwable $e ) {
	echo 'FAIL: copia Drupal non raggiungibile: ' . $e->getMessage() . "\n";
	exit( 1 );
}
$it = [];
$en = [];
foreach ( array_keys( wpf_drupal_bundle_elenco( $db, 'slide_homepage' ) ) as $nid ) {
	$d = wpf_drupal_slide( $db, (int) $nid, 'it' );
	if ( $d ) {
		$it[ $nid ] = $d;
	}
	$e = wpf_drupal_slide( $db, (int) $nid, 'en' );
	if ( $e ) {
		$en[ $nid ] = $e;
	}
}
$check( 4 === count( $it ) && 2 === count( $en ), 'slide italiane e inglesi: ' . count( $it ) . ' e ' . count( $en ) );
$alte = $it[1078] ?? [];
$check( 'Le alte vie della Sardegna' === ( $alte['heading'] ?? null ), 'titolo visualizzato della 1078: ' . wp_json_encode( $alte['heading'] ?? null ) );
$check( true === ( $alte['visible'] ?? null ) && is_int( $alte['order'] ?? null ), 'mostra nello slider e ordine della 1078' );
$check( ! empty( $alte['immagine'] ), 'immagine di sfondo della 1078' );
$check( 'Sentieri' === ( $alte['category'] ?? null ), 'categoria della 1078: ' . wp_json_encode( $alte['category'] ?? null ) );
$button_uri = (string) ( $alte['collegamenti'][0][1] ?? '' );
$check( 1 === count( $alte['collegamenti'] ?? [] ) && ( str_starts_with( $button_uri, 'internal:' ) || str_starts_with( $button_uri, 'entity:' ) ), 'pulsante come campo link: ' . wp_json_encode( $alte['collegamenti'] ?? null ) );
$check( 'The high trails in Sardinia' === ( $en[1078]['heading'] ?? null ), 'titolo visualizzato inglese della 1078' );

// Pulsanti verso le pagine delle tipologie di Drupal: /sentieri-per-attivita/<tid> va alla pagina Sentieri del sito con il
// filtro dell'attività (identifier dal campo geohub_identifier del termine, quello che legge l'import dello shard);
// /taxonomy/term/<tid> di una tipologia dei «da sapere» va alla pagina della tipologia, nella lingua del testo
$sentieri_nid = (int) ( array_column( json_decode( (string) file_get_contents( WPF_DIR_CONFIG . '/pagine.json' ), true )['pagine'], 'nid', 'chiave' )['sentieri'] ?? 0 );
$find         = fn( int $nid, string $lang ) => $sentieri_nid === $nid ? ( 'en' === $lang ? '/en/sentieri/' : '/sentieri/' ) : null;
$check( function_exists( 'wpf_link_term_route' ), 'wpf_link_term_route esiste' );
if ( function_exists( 'wpf_link_term_route' ) ) {
	$check( '/sentieri/?activity=hiking' === wpf_link_term_route( '/sentieri-per-attivita/4825', $find, 'it', fn( int $tid ) => 4825 === $tid ? 'hiking' : null ), 'tipologia dei sentieri con l\'identifier dato' );
	$check( false === wpf_link_term_route( '/sentieri-per-attivita/1', $find, 'it', fn( int $tid ) => null ), 'tipologia senza identifier: resta verso Drupal' );
	$check( false === wpf_link_term_route( '/chi-siamo', $find, 'it', fn( int $tid ) => 'x' ), 'percorso che non è una tipologia' );
}
$rewritten = wpf_import_collegamenti( [ [ 'Scopri le alte vie', 'internal:/sentieri-per-attivita/4825' ] ], [], $find, 'it' );
$check( '/sentieri/?activity=hiking' === ( $rewritten['collegamenti'][0]['url'] ?? null ), 'pulsante della 1078 verso i sentieri delle alte vie (copia Drupal): ' . wp_json_encode( $rewritten['collegamenti'][0]['url'] ?? null ) );
$rewritten_en = wpf_import_collegamenti( [ [ 'Discover', 'internal:/sentieri-per-attivita/4825' ] ], [], $find, 'en' );
$check( '/en/sentieri/?activity=hiking' === ( $rewritten_en['collegamenti'][0]['url'] ?? null ), 'pulsante inglese della 1078: ' . wp_json_encode( $rewritten_en['collegamenti'][0]['url'] ?? null ) );
$faq = get_terms( [ 'taxonomy' => 'tipologia_da_sapere', 'hide_empty' => false, 'number' => 1, 'meta_query' => [ [ 'key' => FORESTAS_META_ALIAS_DRUPAL, 'value' => '"taxonomy/term/4710"', 'compare' => 'LIKE' ] ] ] );
if ( $faq && ! is_wp_error( $faq ) ) {
	$faq_it = wpf_import_collegamenti( [ [ 'F.A.Q.', 'internal:/taxonomy/term/4710' ] ], [], $find, 'it' );
	$faq_en = wpf_import_collegamenti( [ [ 'F.A.Q.', 'internal:/taxonomy/term/4710' ] ], [], $find, 'en' );
	$check( '/tipologia-da-sapere-argomenti/f-a-q/' === ( $faq_it['collegamenti'][0]['url'] ?? null ), 'pulsante della 1325 verso la tipologia F.A.Q.: ' . wp_json_encode( $faq_it['collegamenti'][0]['url'] ?? null ) );
	$check( str_starts_with( (string) ( $faq_en['collegamenti'][0]['url'] ?? '' ), '/en/' ), 'pulsante inglese della 1325 nella pagina inglese: ' . wp_json_encode( $faq_en['collegamenti'][0]['url'] ?? null ) );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

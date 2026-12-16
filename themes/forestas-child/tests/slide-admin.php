<?php
/**
 * Test (oc:9005): tipo «slide» e suo riquadro nell'editor. Il tipo non ha pagine pubbliche, si gestisce dalla dashboard
 * con titolo, testo, immagine in evidenza e ordine; il riquadro salva titolo visualizzato, link (indirizzo e testo),
 * sezione (una di FORESTAS_SLIDE_SECTIONS, altrimenti vuota) e «mostra nello slider»; un indirizzo non http(s) non si
 * salva. Una slide importata da Drupal (`_drupal_nid`) mostra l'avviso che le modifiche si perdono alla sincronizzazione,
 * e solo se la sincronizzazione è accesa (`DRUPAL_SYNC=on`): in produzione è spenta (oc:9152).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/slide-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella la slide di prova.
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

foreach ( [ 'forestas_slide_save_fields', 'forestas_slide_notice_html' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$type = get_post_type_object( 'slide' );
$check( null !== $type && ! $type->public && $type->show_ui && $type->show_in_rest, 'tipo slide senza pagine pubbliche, nella dashboard' );
$check( post_type_supports( 'slide', 'thumbnail' ) && post_type_supports( 'slide', 'page-attributes' ) && post_type_supports( 'slide', 'editor' ), 'immagine in evidenza, ordine e testo' );

$id      = wp_insert_post(
	[
		'post_type'   => 'slide',
		'post_status' => 'publish',
		'post_title'  => 'Slide di prova 9005',
	]
);
$sync    = getenv( 'DRUPAL_SYNC' );
$cleanup = function () use ( $id, $sync ) {
	putenv( false === $sync ? 'DRUPAL_SYNC' : 'DRUPAL_SYNC=' . $sync );
	wp_delete_post( $id, true );
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

forestas_slide_save_fields(
	$id,
	[
		'heading'   => '  Le alte vie della Sardegna ',
		'link_url'  => 'javascript:alert(1)',
		'link_text' => 'Scopri le alte vie',
		'section'   => 'inventata',
		'visible'   => '1',
	]
);
$check( 'Le alte vie della Sardegna' === get_post_meta( $id, FORESTAS_META_SLIDE_HEADING, true ), 'titolo visualizzato ripulito' );
$check( '' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ), 'indirizzo javascript: non salvato' );
$check( 'Scopri le alte vie' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_TEXT, true ), 'testo del link' );
$check( '' === get_post_meta( $id, FORESTAS_META_SLIDE_SECTION, true ), 'sezione fuori elenco → vuota' );
$check( '1' === get_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, true ), 'mostra nello slider' );

forestas_slide_save_fields(
	$id,
	[
		'heading'   => 'Itinerari',
		'link_url'  => 'https://www.sardegnasentieri.it/itinerari',
		'link_text' => 'Vai alla sezione itinerari',
		'section'   => 'itineraries',
	]
);
$check( 'https://www.sardegnasentieri.it/itinerari' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ), 'indirizzo https salvato' );
$check( 'itineraries' === get_post_meta( $id, FORESTAS_META_SLIDE_SECTION, true ), 'sezione dell\'elenco salvata' );
$check( '0' === get_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, true ), 'casella non spuntata → non mostrata' );

// Link interno relativo: si salva, e il campo non blocca l'invio del modulo (type="url" rifiuta un percorso)
forestas_slide_save_fields( $id, [ 'heading' => 'x', 'link_url' => '/itinerari/', 'section' => 'itineraries', 'visible' => '1' ] );
$check( '/itinerari/' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ), 'link relativo salvato: ' . get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ) );
ob_start();
forestas_slide_box( get_post( $id ) );
$box = (string) ob_get_clean();
$check( false === strpos( $box, 'type="url"' ) && false !== strpos( $box, 'inputmode="url"' ), 'campo dell\'indirizzo che accetta un percorso relativo' );

putenv( 'DRUPAL_SYNC=on' );
$check( '' === forestas_slide_notice_html( $id ), 'nessun avviso per una slide nata in WordPress' );
update_post_meta( $id, FORESTAS_META_NID, 1078 );
$notice = forestas_slide_notice_html( $id );
$check( false !== strpos( $notice, 'Drupal' ) && false !== strpos( $notice, 'notice' ), 'avviso per una slide importata da Drupal: ' . $notice );
putenv( 'DRUPAL_SYNC=off' );
$check( '' === forestas_slide_notice_html( $id ), 'sincronizzazione spenta: nessun avviso per una slide importata' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

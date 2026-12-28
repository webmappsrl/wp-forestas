<?php
/**
 * Test (oc:9212): nota della revisione. Sta sulla versione creata da quel salvataggio, con data e autore; le ultime cinque
 * si leggono sotto la casella, che è sempre vuota; non finisce sul sito, sulla traduzione, nell'anteprima. Su contenuti di
 * prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/revision-notes.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nel database, quindi su dev e UAT non partono.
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
$post_ids = [];
$cleanup  = function () use ( &$post_ids ) {
	$_POST = [];
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	$post_ids = [];
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);


require_once ABSPATH . 'wp-admin/includes/admin.php';
$editor = get_users( [ 'role' => 'editor', 'number' => 1 ] )[0] ?? null;
$admin  = get_users( [ 'role' => 'administrator', 'number' => 1 ] )[0] ?? null;
wp_set_current_user( (int) ( $editor->ID ?? 0 ) );

$create = function ( string $type, array $fields = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova nota', 'post_content' => 'TESTO' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
// Invio della schermata di modifica con la nota; $changes sono i campi del contenuto
$submit = function ( int $id, string $note, array $changes = [], array $extra = [] ): void {
	$_POST = $extra + [
		'post_ID'                          => (string) $id,
		'forestas_revision_note'           => wp_slash( $note ),
		FORESTAS_REVISION_NOTE_NONCE       => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ),
	];
	wp_update_post( wp_slash( [ 'ID' => $id ] + $changes ) );
	$_POST = [];
};
$versions = fn( int $id ): array => array_values( array_filter( wp_get_post_revisions( $id ), fn( $r ) => ! wp_is_post_autosave( $r ) ) );
$texts    = fn( int $id, int $limit = 5 ): array => array_column( forestas_revision_notes( $id, $limit ), 'note' );
$box      = function ( int $id ): string {
	ob_start();
	forestas_revision_note_box( get_post( $id ) );
	return (string) ob_get_clean();
};

$news = $create( 'post' );
$check( str_contains( $box( $news ), 'Nessuna nota, per ora.' ), 'senza note il riquadro lo dice' );
$submit( $news, 'Prima nota', [ 'post_content' => 'TESTO 1' ] );
$check( [ 'Prima nota' ] === $texts( $news ), 'la nota si legge dopo il salvataggio' );
$check( 'Prima nota' === get_metadata( 'post', $versions( $news )[0]->ID, FORESTAS_META_REVISION_NOTE, true ), 'la nota sta sulla versione' );
$check( ! metadata_exists( 'post', $news, FORESTAS_META_REVISION_NOTE ), 'la nota non sta sul contenuto' );
$check( ! metadata_exists( 'post', $versions( $news )[1]->ID, FORESTAS_META_REVISION_NOTE ), 'lo stato di partenza non prende la nota' );

$count = count( $versions( $news ) );
$submit( $news, 'Solo nota' );
$check( $count + 1 === count( $versions( $news ) ) && [ 'Solo nota', 'Prima nota' ] === $texts( $news ), 'una nota da sola crea una versione' );
$submit( $news, 'Solo nota' );
$check( $count + 1 === count( $versions( $news ) ), 'lo stesso invio due volte lascia una nota sola' );
$submit( $news, "  \n " );
$check( $count + 1 === count( $versions( $news ) ), 'una nota vuota non crea versioni' );
$submit( $news, 'Solo nota', [ 'post_content' => 'TESTO 2' ] );
$check( [ 'Solo nota', 'Solo nota', 'Prima nota' ] === $texts( $news ), 'la stessa nota con un\'altra modifica si salva' );

foreach ( [ 'Quarta', 'Quinta', 'Sesta' ] as $note ) {
	$submit( $news, $note );
}
$check( [ 'Sesta', 'Quinta', 'Quarta', 'Solo nota', 'Solo nota' ] === $texts( $news ), 'le ultime cinque, dalla più recente' );
$first = forestas_revision_notes( $news )[0] ?? [];
$check( $editor->display_name === ( $first['author'] ?? '' ) && abs( time() - (int) ( $first['time'] ?? 0 ) ) < 120, 'ogni nota ha autore e data' );
$html = $box( $news );
$check( str_contains( $html, 'Sesta' ) && ! str_contains( $html, 'Prima nota' ) && str_contains( $html, 'revision.php?revision=' ), 'il riquadro mostra le ultime cinque e il link a tutte' );
$check( 1 === preg_match( '#<textarea[^>]*name="forestas_revision_note"[^>]*></textarea>#', $html ), 'la casella è vuota' );
$check( 1 === preg_match( '#<label for="([^"]+)">#', $html, $label ) && 'forestas-revision-note' !== $label[1] && 1 === preg_match( '#<textarea[^>]*id="' . $label[1] . '"#', $html ), 'l\'etichetta porta alla casella, non al riquadro che ha un altro id' );
$check( str_contains( $html, 'aria-describedby="forestas-revision-note-help"' ) && str_contains( $html, 'id="forestas-revision-note-help"' ), 'aiuto collegato alla casella' );

$before = $texts( $news, 50 );
wp_restore_post_revision( $versions( $news )[ count( $versions( $news ) ) - 1 ]->ID );
$check( 'TESTO' === get_post( $news )->post_content && $before === $texts( $news, 50 ), 'ripristinare non cancella e non aggiunge note' );

// Testo pericoloso e testo lungo
$html_note = $create( 'da_sapere' );
$submit( $html_note, '<script>alert(1)</script> Ho tolto <b>due</b> righe & altro' );
$check( ! str_contains( $box( $html_note ), '<script>' ) && ! str_contains( $box( $html_note ), '<b>due' ), 'il codice nella nota non esce come codice' );
$submit( $html_note, str_repeat( 'à', 600 ) );
$check( 500 === mb_strlen( $texts( $html_note )[0] ), 'al massimo 500 caratteri' );
$quote = "L'orario è \"cambiato\" \\ ora";
$submit( $html_note, $quote );
$check( $quote === $texts( $html_note )[0], 'apostrofi, virgolette e barre restano' );

// Senza nonce, senza permesso
$_POST = [ 'post_ID' => (string) $news, 'forestas_revision_note' => 'Senza nonce' ];
wp_update_post( [ 'ID' => $news ] );
$_POST = [];
$check( ! in_array( 'Senza nonce', $texts( $news ), true ), 'senza nonce niente nota' );

// Anteprima: su una bozza propria WordPress salva davvero, ma la nota resta nella casella e si salva dopo
$draft = $create( 'evento', [ 'post_status' => 'draft' ] );
$submit( $draft, 'In anteprima', [ 'post_content' => 'TESTO 1' ], [ 'wp-preview' => 'dopreview' ] );
$check( [] === $texts( $draft ), 'anteprima: niente nota' );
$submit( $draft, 'In anteprima', [] );
$check( [ 'In anteprima' ] === $texts( $draft ), 'il salvataggio dopo l\'anteprima la salva una volta' );
$_POST    = [ 'post_ID' => (string) $draft, 'forestas_revision_note' => 'Automatica', FORESTAS_REVISION_NOTE_NONCE => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ) ];
$autosave = _wp_put_post_revision( get_post( $draft, ARRAY_A ), true );
$_POST    = [];
$check( is_int( $autosave ) && ! metadata_exists( 'post', $autosave, FORESTAS_META_REVISION_NOTE ), 'un salvataggio automatico non ha la nota' );

// Traduzione salvata nello stesso invio, come fa WPML pubblicando l'originale
$it   = $create( 'post' );
$en   = $create( 'post' );
$trid = apply_filters( 'wpml_element_trid', null, $it, 'post_post' );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $en, 'element_type' => 'post_post', 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
$publish = function ( int $id ) use ( $it, $en, &$publish ) {
	if ( $id === $it ) {
		remove_action( 'save_post', $publish );
		wp_update_post( [ 'ID' => $en, 'post_content' => 'TEXT' ] );
	}
};
add_action( 'save_post', $publish );
$submit( $it, 'Nota italiana', [ 'post_content' => 'TESTO 1' ] );
$check( [ 'Nota italiana' ] === $texts( $it ) && [] === $texts( $en ), 'la nota dell\'italiano non finisce sull\'inglese' );

// Riquadro su tutti e cinque i tipi, per redattore e amministratore
foreach ( [ $editor->ID, $admin->ID ] as $user_id ) {
	wp_set_current_user( $user_id );
	foreach ( FORESTAS_REVISION_TYPES as $type ) {
		$GLOBALS['wp_meta_boxes'] = [];
		do_action( 'add_meta_boxes', $type, get_post( $news ) );
		do_action( "add_meta_boxes_{$type}", get_post( $news ) );
		$check( isset( $GLOBALS['wp_meta_boxes'][ $type ]['side']['high']['forestas-revision-note'] ), "{$type}: riquadro della nota nella colonna laterale" );
	}
}

// Mai fuori dal pannello
$secret = 'notariservata9212';
$slide  = $create( 'slide' );
$submit( $news, $secret, [ 'post_content' => 'TESTO 3' ] );
$submit( $slide, $secret, [ 'post_content' => 'TESTO 3' ] );
$check( in_array( $secret, $texts( $news ), true ) && in_array( $secret, $texts( $slide ), true ), 'premessa: la nota c\'è' );
wp_set_current_user( 0 );
$public = [
	'pagina'  => wp_remote_retrieve_body( wp_remote_get( 'http://127.0.0.1' . wp_parse_url( get_permalink( $news ), PHP_URL_PATH ), [ 'headers' => [ 'Host' => 'localhost:8090' ], 'timeout' => 30 ] ) ),
	'ricerca' => wp_json_encode( ( new WP_Query( [ 's' => $secret, 'post_type' => 'any' ] ) )->posts ),
	'REST'    => wp_json_encode( [ rest_do_request( new WP_REST_Request( 'GET', "/wp/v2/posts/{$news}" ) )->get_data(), rest_do_request( new WP_REST_Request( 'GET', "/wp/v2/slide/{$slide}" ) )->get_data() ] ),
];
foreach ( $public as $where => $body ) {
	$check( '' !== (string) $body && ! str_contains( (string) $body, $secret ), "la nota non esce: {$where}" );
}
$check( str_contains( $public['pagina'], 'Prova nota' ), 'premessa: la pagina pubblica risponde' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

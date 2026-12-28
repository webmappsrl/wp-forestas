<?php
/**
 * Test (oc:9212): versioni complete. Ogni revisione conserva anche i dati fuori dal testo (foto, date, luogo, allegati,
 * galleria, collegamenti, campi di slide e home), «Ripristina» li riporta indietro, una versione vecchia senza dati non
 * svuota niente, e prima della prima modifica si conserva lo stato di partenza. Su contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/revision-data.php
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
$editors = get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] );
$admins  = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
wp_set_current_user( (int) ( $editors[0] ?? 0 ) );

$create = function ( string $type, array $fields = [], array $meta = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova versioni', 'post_content' => 'TESTO A' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, wp_slash( $value ) );
	}
	return $id;
};
$translate = function ( int $original, int $translation, string $type ): void {
	$trid = apply_filters( 'wpml_element_trid', null, $original, "post_{$type}" );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $translation, 'element_type' => "post_{$type}", 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
};
// Salva come la schermata di modifica: i dati si scrivono su save_post, dopo il testo e prima della versione
$save = function ( int $id, array $fields = [], array $meta = [] ): void {
	$write = function ( int $saved ) use ( $id, $meta ) {
		foreach ( $saved === $id ? $meta : [] as $key => $value ) {
			null === $value ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, wp_slash( $value ) );
		}
	};
	add_action( 'save_post', $write );
	wp_update_post( wp_slash( [ 'ID' => $id ] + $fields ) );
	remove_action( 'save_post', $write );
};
// Versioni di un contenuto, dalla più recente, senza i salvataggi automatici
$versions = fn( int $id ): array => array_values( array_filter( wp_get_post_revisions( $id ), fn( $r ) => ! wp_is_post_autosave( $r ) ) );
$images   = get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'numberposts' => 3, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => true ] );
if ( count( $images ) < 3 ) {
	throw new RuntimeException( 'servono tre immagini nella libreria locale' );
}

// I campi dichiarati e wpml-config.xml dicono la stessa cosa: su una traduzione solo quelli da tradurre
$config = simplexml_load_file( get_stylesheet_directory() . '/wpml-config.xml' );
$action = [];
foreach ( $config->{'custom-fields'}->{'custom-field'} as $field ) {
	$action[ (string) $field ] = (string) $field['action'];
}
$check( 'ignore' === ( $action[ FORESTAS_META_REVISION_DATA ] ?? '' ), 'wpml-config.xml ignora i dati della versione' );
foreach ( FORESTAS_REVISION_TYPES as $type ) {
	$it = $create( $type );
	$en = $create( $type );
	$translate( $it, $en, $type );
	$all = array_keys( forestas_revision_fields( $it ) );
	$own = array_keys( forestas_revision_fields( $en ) );
	$check( in_array( '_thumbnail_id', $all, true ), "{$type}: immagine in evidenza fra i dati" );
	$check( $own === array_values( array_filter( $all, fn( $key ) => 'translate' === ( $action[ $key ] ?? '' ) ) ), "{$type}: su una traduzione solo i campi da tradurre" );
	$check( ! array_diff( $all, array_keys( $action ) ), "{$type}: ogni campo è in wpml-config.xml" );
}

// Una versione nuova per un dato cambiato, nessuna se non cambia niente
$place = [ 'organization' => 'Centro visite', 'locality' => 'Nuoro', 'country_code' => 'IT' ];
$event = $create( 'evento', [], [ 'wpf_evento_inizio' => '2027-05-10', 'wpf_evento_luogo' => $place ] );
$save( $event, [ 'post_content' => 'TESTO B' ] );
$check( 2 === count( $versions( $event ) ), 'prima modifica: stato di partenza e versione nuova' );
$save( $event );
$check( 2 === count( $versions( $event ) ), 'salvare senza cambiare niente non crea versioni' );
$save( $event, [], [ 'wpf_evento_inizio' => '2027-05-17', 'wpf_galleria' => [ $images[0], $images[1] ], '_thumbnail_id' => $images[2] ] );
$check( 3 === count( $versions( $event ) ), 'cambiare solo la data crea una versione' );

// Stato di partenza: testo, dati e autore di prima
[ $third, $second, $first ] = $versions( $event ) + [ null, null, null ];
$data = $first ? forestas_revision_data( $first->ID ) : null;
$check( $first && 'TESTO A' === $first->post_content && '2027-05-10' === ( $data['fields']['wpf_evento_inizio'] ?? '' ) && true === ( $data['baseline'] ?? null ), 'lo stato di partenza ha testo e dati di prima' );
$check( $second && false === ( forestas_revision_data( $second->ID )['baseline'] ?? null ), 'la versione di un salvataggio non è lo stato di partenza' );

// Ripristino
wp_restore_post_revision( $first->ID );
$check( 'TESTO A' === get_post( $event )->post_content, 'ripristino: testo' );
$check( '2027-05-10' === get_post_meta( $event, 'wpf_evento_inizio', true ), 'ripristino: data' );
$check( $place === get_post_meta( $event, 'wpf_evento_luogo', true ), 'ripristino: luogo' );
$check( '' === get_post_meta( $event, 'wpf_galleria', true ) && '' === get_post_meta( $event, '_thumbnail_id', true ), 'ripristino: galleria e immagine aggiunte dopo non ci sono più' );
$last = $versions( $event )[0];
$check( 'TESTO A' === $last->post_content && '2027-05-10' === ( forestas_revision_data( $last->ID )['fields']['wpf_evento_inizio'] ?? '' ), 'ripristino: l\'ultima versione ha i dati ripristinati' );
$check( 4 === count( $versions( $event ) ), 'ripristino: una versione in più, non due' );
wp_restore_post_revision( $third->ID );
$check( '2027-05-17' === get_post_meta( $event, 'wpf_evento_inizio', true ) && [ $images[0], $images[1] ] === get_post_meta( $event, 'wpf_galleria', true ) && $images[2] === (int) get_post_meta( $event, '_thumbnail_id', true ), 'si può tornare anche avanti, con data, galleria e immagine' );

// Stesso testo, dati diversi: il ripristino crea comunque la sua versione
$same = $create( 'evento', [], [ 'wpf_evento_inizio' => '2027-05-10' ] );
$save( $same, [], [ 'wpf_evento_inizio' => '2027-05-17' ] );
$check( 2 === count( $versions( $same ) ), 'stesso testo: stato di partenza e versione nuova' );
wp_restore_post_revision( $versions( $same )[1]->ID );
$check( 3 === count( $versions( $same ) ) && '2027-05-17' === ( forestas_revision_data( $versions( $same )[1]->ID )['fields']['wpf_evento_inizio'] ?? '' ), 'stesso testo: il ripristino aggiunge una versione e non riscrive quella di prima' );

// Versione salvata prima di oc:9212: senza dati
delete_metadata( 'post', $first->ID, FORESTAS_META_REVISION_DATA );
$check( null === forestas_revision_data( $first->ID ), 'versione vecchia: nessun dato' );
wp_restore_post_revision( $first->ID );
$check( 'TESTO A' === get_post( $event )->post_content && '2027-05-17' === get_post_meta( $event, 'wpf_evento_inizio', true ) && [ $images[0], $images[1] ] === get_post_meta( $event, 'wpf_galleria', true ), 'versione vecchia: cambia il testo, i dati restano quelli di adesso' );

// Ultima versione vecchia ma uguale al contenuto: riceve i dati, non se ne crea un'altra di partenza
$old = $create( 'post', [], [ 'wpf_allegati' => [ $images[0] ] ] );
_wp_put_post_revision( $old );
delete_metadata( 'post', $versions( $old )[0]->ID, FORESTAS_META_REVISION_DATA );
$save( $old, [ 'post_content' => 'TESTO B' ] );
$check( 2 === count( $versions( $old ) ) && [ $images[0] ] === ( forestas_revision_data( $versions( $old )[1]->ID )['fields']['wpf_allegati'] ?? null ), 'versione vecchia uguale al contenuto: riceve i dati' );

// L'autore dello stato di partenza è quello del contenuto, non chi salva
$author = $create( 'post', [ 'post_author' => (int) $admins[0] ] );
$save( $author, [ 'post_content' => 'TESTO B' ] );
[ $new, $base ] = $versions( $author ) + [ null, null ];
$check( $base && (int) $base->post_author === (int) $admins[0] && (int) $new->post_author === get_current_user_id(), 'stato di partenza: autore del contenuto; versione nuova: chi salva' );

// «Modifica rapida» e modifica di gruppo non inviano i dati: la versione nuova li conserva
$save( $event, [ 'post_title' => 'Titolo cambiato' ] );
$quick = forestas_revision_data( $versions( $event )[0]->ID )['fields'] ?? [];
$check( '2027-05-17' === ( $quick['wpf_evento_inizio'] ?? '' ) && [ $images[0], $images[1] ] === ( $quick['wpf_galleria'] ?? null ), 'modifica rapida: la versione conserva data e galleria' );

// Foto cancellata dalla libreria
$gone    = wp_insert_attachment( [ 'post_date' => '2020-01-01 00:00:00', 'post_title' => 'Prova cancellata versioni', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ] );
// WPML ne crea la copia inglese: anche quella si cancella a fine test
array_push( $post_ids, ...get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Prova cancellata versioni', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ] ) );
$gallery = $create( 'da_sapere', [], [ 'wpf_galleria' => [ $images[0], $gone, $images[1] ], '_thumbnail_id' => $gone ] );
$save( $gallery, [ 'post_content' => 'TESTO B' ], [ 'wpf_galleria' => null ] );
wp_delete_attachment( $gone, true );
wp_restore_post_revision( $versions( $gallery )[1]->ID );
$check( [ $images[0], $images[1] ] === get_post_meta( $gallery, 'wpf_galleria', true ) && '' === get_post_meta( $gallery, '_thumbnail_id', true ), 'foto cancellata: tornano le altre' );

// La foto della versione non c'è più, ma il contenuto ne ha un'altra: resta quella
$gone  = wp_insert_attachment( [ 'post_date' => '2020-01-01 00:00:00', 'post_title' => 'Prova cancellata versioni', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ] );
array_push( $post_ids, ...get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Prova cancellata versioni', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ] ) );
$photo = $create( 'post', [], [ '_thumbnail_id' => $gone, 'wpf_galleria' => [ $gone ] ] );
$save( $photo, [ 'post_content' => 'TESTO B' ], [ '_thumbnail_id' => $images[0], 'wpf_galleria' => [ $images[1] ] ] );
wp_delete_attachment( $gone, true );
wp_restore_post_revision( $versions( $photo )[1]->ID );
$check( 'TESTO A' === get_post( $photo )->post_content && $images[0] === (int) get_post_meta( $photo, '_thumbnail_id', true ) && [ $images[1] ] === get_post_meta( $photo, 'wpf_galleria', true ), 'foto cancellata: resta quella di adesso' );

// Testo e accordion cambiati insieme: il ripristino non lascia versioni miste
$voice = fn( string $title ): array => [
	FORESTAS_ACCORDION_ITEMS  => [ 'v0000000a' => [ 'title' => $title, 'text' => 'Testo' ] ],
	FORESTAS_ACCORDION_TITLES => [ 'g0000000a' => 'Gruppo' ],
	FORESTAS_ACCORDION_LAYOUT => [ 'g0000000a' => [ 'position' => 'after', 'items' => [ 'v0000000a' ] ] ],
];
$faq   = $create( 'post', [], $voice( 'Vecchio' ) );
$save( $faq, [ 'post_content' => 'TESTO B' ], $voice( 'Nuovo' ) );
wp_restore_post_revision( $versions( $faq )[1]->ID );
$all  = $versions( $faq );
$last = $all[0];
$check( 3 === count( $all ), 'testo e accordion: una versione in più, non ' . ( count( $all ) - 2 ) );
$check( 'TESTO A' === $last->post_content && 'Vecchio' === ( get_metadata( 'post', $last->ID, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ) && 'Vecchio' === ( get_post_meta( $faq, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'testo e accordion: la versione nuova è quella ripristinata' );
$check( false === ( forestas_revision_data( $last->ID )['baseline'] ?? null ), 'testo e accordion: il ripristino non è uno stato di partenza' );

// Dati scritti dopo il testo, come la sincronizzazione da Drupal e la traduzione di WPML: la versione li prende
$sync = $create( 'evento', [], [ 'wpf_evento_inizio' => '2027-05-10' ] + $voice( 'Vecchio' ) );
wp_update_post( [ 'ID' => $sync, 'post_content' => 'TESTO B' ] );
update_post_meta( $sync, 'wpf_evento_inizio', '2027-06-20' );
update_post_meta( $sync, FORESTAS_ACCORDION_ITEMS, $voice( 'Nuovo' )[ FORESTAS_ACCORDION_ITEMS ] );
[ $new, $base ] = $versions( $sync ) + [ null, null ];
$check( '2027-06-20' === ( forestas_revision_data( $new->ID )['fields']['wpf_evento_inizio'] ?? '' ) && 'Nuovo' === ( get_metadata( 'post', $new->ID, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'dati scritti dopo il testo: stanno nella versione nuova' );
$check( '2027-05-10' === ( forestas_revision_data( $base->ID )['fields']['wpf_evento_inizio'] ?? '' ), 'dati scritti dopo il testo: lo stato di partenza non cambia' );
$save( $sync, [ 'post_content' => 'TESTO C' ] );
$check( 3 === count( $versions( $sync ) ), 'dati scritti dopo il testo: la modifica dopo non aggiunge uno stato di partenza' );

// Campo che le versioni di oggi non conoscono ancora: ripristinandone una resta com'è
$future = $create( 'evento', [], [ 'wpf_evento_inizio' => '2027-05-10' ] );
$save( $future, [ 'post_content' => 'TESTO B' ], [ 'wpf_evento_fine' => '2027-05-12' ] );
$first = $versions( $future )[1];
$data  = forestas_revision_data( $first->ID );
unset( $data['fields']['wpf_evento_fine'] );
update_metadata( 'post', $first->ID, FORESTAS_META_REVISION_DATA, $data );
wp_restore_post_revision( $first->ID );
$check( 'TESTO A' === get_post( $future )->post_content && '2027-05-12' === get_post_meta( $future, 'wpf_evento_fine', true ), 'campo che la versione non conosce: resta quello di adesso' );

// Una slide nascosta resta nascosta: «0» è un valore, non un campo vuoto
$hidden = $create( 'slide', [], [ '_forestas_slide_heading' => 'Titolo', '_forestas_slide_visible' => '0' ] );
$save( $hidden, [ 'post_content' => 'TESTO B' ], [ '_forestas_slide_visible' => '1' ] );
$check( '0' === ( forestas_revision_data( $versions( $hidden )[1]->ID )['fields']['_forestas_slide_visible'] ?? null ), 'slide nascosta: la versione lo conserva' );
wp_restore_post_revision( $versions( $hidden )[1]->ID );
$check( '0' === get_post_meta( $hidden, '_forestas_slide_visible', true ), 'slide nascosta: resta nascosta dopo il ripristino' );

// Slide nuova: scritto il titolo WordPress la salva da sé come bozza, senza testo e senza i campi del riquadro. Tornando a
// quella versione, una slide pubblicata tiene quello senza cui non si pubblica e la scelta di adesso
$first = $create( 'slide', [ 'post_status' => 'draft', 'post_content' => '' ] );
$save( $first, [ 'post_status' => 'publish', 'post_content' => 'TESTO B' ], [ '_forestas_slide_heading' => 'Titolo', '_forestas_slide_visible' => '1' ] );
wp_restore_post_revision( $versions( $first )[1]->ID );
$check( 'TESTO B' === get_post( $first )->post_content && 'Titolo' === get_post_meta( $first, '_forestas_slide_heading', true ), 'slide pubblicata: non resta senza testo né titolo' );
$check( '1' === get_post_meta( $first, '_forestas_slide_visible', true ), 'slide pubblicata: resta nella home' );
$idle = $create( 'slide', [ 'post_status' => 'draft', 'post_content' => '' ] );
$save( $idle, [ 'post_content' => 'TESTO B' ], [ '_forestas_slide_heading' => 'Titolo', '_forestas_slide_visible' => '0' ] );
wp_restore_post_revision( $versions( $idle )[1]->ID );
$check( '' === get_post( $idle )->post_content && '' === get_post_meta( $idle, '_forestas_slide_heading', true ) && '0' === get_post_meta( $idle, '_forestas_slide_visible', true ), 'slide in bozza: tornano testo e titolo vuoti, la scelta mai fatta resta quella di adesso' );

// Evento: due date che insieme non si pubblicano restano quelle di adesso, tutte e due
$wrong = $create( 'evento', [ 'post_status' => 'draft' ], [ 'wpf_evento_inizio' => '2027-05-10', 'wpf_evento_fine' => '2027-05-01' ] );
$save( $wrong, [ 'post_status' => 'publish', 'post_content' => 'TESTO B' ], [ 'wpf_evento_inizio' => '2027-06-01', 'wpf_evento_fine' => '2027-06-05' ] );
wp_restore_post_revision( $versions( $wrong )[1]->ID );
$check( 'TESTO A' === get_post( $wrong )->post_content && [ '2027-06-01', '2027-06-05' ] === [ get_post_meta( $wrong, 'wpf_evento_inizio', true ), get_post_meta( $wrong, 'wpf_evento_fine', true ) ], 'evento pubblicato: la fine non torna prima dell\'inizio' );

// Versione di prima di oc:9212 e senza accordion: non si sa se allora c'era, resta quello di adesso
$plain = $create( 'post' );
$save( $plain, [ 'post_content' => 'TESTO B' ], $voice( 'Nuovo' ) );
delete_metadata( 'post', $versions( $plain )[1]->ID, FORESTAS_META_REVISION_DATA );
wp_restore_post_revision( $versions( $plain )[1]->ID );
$check( 'TESTO A' === get_post( $plain )->post_content && 'Nuovo' === ( get_post_meta( $plain, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'versione vecchia senza accordion: resta quello di adesso' );
$check( 'Nuovo' === ( get_metadata( 'post', $versions( $plain )[0]->ID, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'versione vecchia senza accordion: la versione nuova ce l\'ha' );
// Versione di prima di oc:9212 con lo stesso testo e un altro accordion: anche questo ripristino ha la sua versione
$same = $create( 'post', [], $voice( 'Vecchio' ) );
$save( $same, [], $voice( 'Nuovo' ) );
delete_metadata( 'post', $versions( $same )[1]->ID, FORESTAS_META_REVISION_DATA );
wp_restore_post_revision( $versions( $same )[1]->ID );
$check( 3 === count( $versions( $same ) ) && 'Vecchio' === ( get_metadata( 'post', $versions( $same )[0]->ID, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'versione vecchia con un altro accordion: il ripristino ha la sua versione' );
$known = $create( 'post' );
$save( $known, [ 'post_content' => 'TESTO B' ], $voice( 'Nuovo' ) );
wp_restore_post_revision( $versions( $known )[1]->ID );
$check( '' === get_post_meta( $known, FORESTAS_ACCORDION_ITEMS, true ), 'versione con i dati e senza accordion: l\'accordion si toglie' );

// Traduzione di WPML che cambia solo l'accordion: il testo è uguale, WordPress non ne farebbe una versione
$english = $create( 'post', [], $voice( 'Old' ) );
$save( $english, [ 'post_content' => 'TESTO B' ] );
wp_update_post( [ 'ID' => $english ] );
update_post_meta( $english, FORESTAS_ACCORDION_ITEMS, $voice( 'New' )[ FORESTAS_ACCORDION_ITEMS ] );
$check( 10 === has_action( 'wpml_pro_translation_completed', 'forestas_revision_after_translation' ), 'traduzione completata: agganciata a WPML' );
function_exists( 'forestas_revision_after_translation' ) && forestas_revision_after_translation( $english );
$all = $versions( $english );
$check( 3 === count( $all ) && 'New' === ( get_metadata( 'post', $all[0]->ID, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'traduzione del solo accordion: ha la sua versione' );
$save( $english, [ 'post_content' => 'TESTO C' ] );
$check( 4 === count( $versions( $english ) ) && ! array_filter( array_slice( $versions( $english ), 0, 3 ), fn( $v ) => forestas_revision_data( $v->ID )['baseline'] ), 'traduzione del solo accordion: nessuno stato di partenza inventato' );

// Salvato e cancellato nella stessa richiesta: i dati della versione se ne vanno con lei
$gone_post = $create( 'evento', [], [ 'wpf_evento_inizio' => '2027-05-10' ] + $voice( 'Vecchio' ) );
$save( $gone_post, [ 'post_content' => 'TESTO B' ] );
$gone_ids = implode( ',', array_map( fn( $v ) => (int) $v->ID, $versions( $gone_post ) ) );
wp_delete_post( $gone_post, true );
$check( '0' === $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->postmeta} WHERE post_id IN ($gone_ids)" ), 'cancellato: nessun dato orfano' );

// Un evento pubblicato non resta senza data di inizio, una slide senza titolo visualizzato
$draft = $create( 'evento', [ 'post_status' => 'draft' ] );
$save( $draft, [ 'post_status' => 'publish', 'post_content' => 'TESTO B' ], [ 'wpf_evento_inizio' => '2027-06-01' ] );
wp_restore_post_revision( $versions( $draft )[1]->ID );
$check( 'TESTO A' === get_post( $draft )->post_content && '2027-06-01' === get_post_meta( $draft, 'wpf_evento_inizio', true ), 'evento pubblicato: una versione senza data lascia quella di adesso' );

// Lingue
$it = $create( 'evento', [], [ 'wpf_evento_inizio' => '2027-05-10', 'wpf_collegamenti' => [ [ 'titolo' => 'Uno', 'url' => '/news/uno/' ] ] ] );
$en = $create( 'evento', [ 'post_content' => 'TEXT A' ], [ 'wpf_evento_inizio' => '2027-05-10', 'wpf_collegamenti' => [ [ 'titolo' => 'One', 'url' => '/news/uno/' ] ] ] );
$translate( $it, $en, 'evento' );
$save( $en, [ 'post_content' => 'TEXT B' ], [ 'wpf_collegamenti' => [ [ 'titolo' => 'Two', 'url' => '/news/due/' ] ] ] );
$save( $it, [ 'post_content' => 'TESTO B' ], [ 'wpf_evento_inizio' => '2027-05-17' ] );
$check( '2027-05-17' === get_post_meta( $en, 'wpf_evento_inizio', true ), 'premessa: WPML copia la data sull\'inglese' );
wp_restore_post_revision( $versions( $en )[1]->ID );
$check( 'TEXT A' === get_post( $en )->post_content && 'One' === ( get_post_meta( $en, 'wpf_collegamenti', true )[0]['titolo'] ?? '' ), 'ripristino dell\'inglese: tornano i suoi testi' );
$check( '2027-05-17' === get_post_meta( $en, 'wpf_evento_inizio', true ) && '2027-05-17' === get_post_meta( $it, 'wpf_evento_inizio', true ), 'ripristino dell\'inglese: la data non cambia' );
wp_restore_post_revision( $versions( $it )[1]->ID );
$check( '2027-05-10' === get_post_meta( $it, 'wpf_evento_inizio', true ) && '2027-05-10' === get_post_meta( $en, 'wpf_evento_inizio', true ), 'ripristino dell\'italiano: la data cambia anche sull\'inglese' );
$check( 'TEXT A' === get_post( $en )->post_content && 'One' === ( get_post_meta( $en, 'wpf_collegamenti', true )[0]['titolo'] ?? '' ), 'ripristino dell\'italiano: i testi inglesi restano' );

// Salvataggio automatico
$autosave = wp_create_post_autosave( [ 'post_ID' => $event, 'post_type' => 'evento', 'post_title' => 'Auto', 'content' => 'AUTO', 'post_content' => 'AUTO', 'excerpt' => '' ] );
$check( is_int( $autosave ) && null === forestas_revision_data( $autosave ), 'un salvataggio automatico non ha i dati' );

// Anteprima e poi «Aggiorna»: la copia con lo stesso testo se ne va, una con testo diverso o ripristinata no
$editor_id = get_current_user_id();
wp_set_current_user( (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );
$news    = $create( 'post', [] );
$preview = fn( string $text ): int => (int) wp_create_post_autosave( [ 'post_ID' => $news, 'post_type' => 'post', 'post_title' => get_post( $news )->post_title, 'post_content' => $text, 'post_excerpt' => '' ] );
$update  = function ( string $text, bool $is_form = true ) use ( $news ): void {
	$_POST = $is_form ? [ 'action' => 'editpost', 'post_ID' => (string) $news ] : [];
	wp_update_post( [ 'ID' => $news, 'post_content' => $text ] );
	$_POST = [];
};
$copy = $preview( 'TESTO NUOVO' );
// Il riquadro Accordion mai compilato manda un gruppo vuoto
update_metadata( 'post', $copy, FORESTAS_ACCORDION_TITLES, [ 'g00000000' => '' ] );
update_metadata( 'post', $copy, FORESTAS_ACCORDION_LAYOUT, [ 'g00000000' => [ 'position' => '' ] ] );
$update( 'TESTO NUOVO' );
$check( null === get_post( $copy ) && 'TESTO NUOVO' === $versions( $news )[0]->post_content, 'dopo «Aggiorna»: la copia uguale se ne va, il testo resta nella versione' );
$copy = $preview( 'TESTO DELL\'ANTEPRIMA' );
$update( 'TESTO FINALE' );
$check( get_post( $copy ) instanceof WP_Post, 'dopo «Aggiorna»: la copia con un altro testo resta' );
update_metadata( 'post', $copy, FORESTAS_ACCORDION_ITEMS, [ 'v0000000a' => [ 'title' => 'Voce', 'text' => 'Testo' ] ] );
wp_restore_post_revision( $copy );
$check( get_post( $copy ) instanceof WP_Post && 'TESTO DELL\'ANTEPRIMA' === get_post( $news )->post_content && 'Voce' === ( get_post_meta( $news, FORESTAS_ACCORDION_ITEMS, true )['v0000000a']['title'] ?? '' ), 'ripristinando una copia automatica tornano testo e Accordion' );
$update( 'TESTO DELL\'ANTEPRIMA' );
$check( null === get_post( $copy ), 'dopo «Aggiorna»: la copia uguale anche nell\'Accordion se ne va' );
wp_set_current_user( $editor_id );

// Su una bozza propria il salvataggio automatico scrive nel contenuto, senza creare versioni
$own = $create( 'post', [ 'post_status' => 'draft' ] );
$save( $own, [ 'post_content' => 'TESTO B' ] );
$old = $create( 'post', [ 'post_status' => 'draft' ] );
define( 'DOING_AUTOSAVE', true ); // da qui in poi: è l'ultima prova che salva
foreach ( [ 'AUTO 1', 'AUTO 2', 'AUTO 3' ] as $text ) {
	wp_update_post( [ 'ID' => $own, 'post_content' => $text ] );
	wp_update_post( [ 'ID' => $old, 'post_content' => $text ] );
}
$check( 2 === count( $versions( $own ) ), 'bozza: i salvataggi automatici non creano versioni, non ' . count( $versions( $own ) ) );
$check( 1 === count( $versions( $old ) ) && 'TESTO A' === $versions( $old )[0]->post_content, 'bozza senza versioni: il primo salvataggio automatico conserva il testo di partenza, una volta sola' );

// Campi della home: tutti quelli del riquadro, con la sezione nel nome
$home = forestas_home_main_id();
if ( $home ) {
	$fields = forestas_revision_fields( $home );
	$keys   = [ ...array_keys( forestas_home_defaults() ), ...array_keys( forestas_home_image_fields() ), 'latest_mode', 'poi_ids', 'area_overlay' ];
	$check( ! array_diff( array_map( fn( $key ) => FORESTAS_HOME_META_PREFIX . $key, $keys ), array_keys( $fields ) ), 'Home: ogni campo del riquadro' );
	$check( count( $fields ) === count( array_unique( $fields ) ), 'Home: nessun nome ripetuto' );
}

$dated = new WP_Post( (object) [ 'ID' => 0, 'post_type' => 'evento', 'post_status' => 'publish' ] );
$check( [ FORESTAS_META_EVENTO_INIZIO, FORESTAS_META_EVENTO_FINE ] === forestas_revision_untouched_fields( $dated, [ FORESTAS_META_EVENTO_INIZIO => '0026-12-28' ] ), 'evento online: una versione con l\'anno sbagliato non riporta le date' );
$check( [] === forestas_revision_untouched_fields( $dated, [ FORESTAS_META_EVENTO_INIZIO => '2026-12-28' ] ), 'evento online: una versione con le date giuste le riporta' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

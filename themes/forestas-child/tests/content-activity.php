<?php
/**
 * Test (oc:9264): chi ha fatto l'ultima modifica di un contenuto, la nota di quel salvataggio e quando è andato online. Il nome
 * c'è solo quando è certo: mai per uno script, per il cron o per un utente che non c'è più. Su contenuti e utenti di prova che
 * cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/content-activity.php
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
$user_ids = [];
// La tabella vera si mette da parte per la prova che la crea, e torna al suo posto anche se il test si ferma a metà
$set_aside     = forestas_activity_table() . '_test9264';
$restore_table = function () use ( $set_aside ) {
	global $wpdb;
	if ( $set_aside === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $set_aside ) ) ) ) {
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', forestas_activity_table() ) );
		$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $set_aside, forestas_activity_table() ) );
		update_option( FORESTAS_ACTIVITY_DB_OPTION, FORESTAS_ACTIVITY_DB_VERSION );
	}
};
$restore_table();
$cleanup = function () use ( &$post_ids, &$user_ids, $restore_table ) {
	$_POST = [];
	$restore_table();
	$GLOBALS['wpdb']->delete( forestas_activity_table(), [ 'post_id' => PHP_INT_MAX ] ); // riga di prova della tabella messa da parte
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $user_ids as $id ) {
		wp_delete_user( $id );
	}
	$post_ids = [];
	$user_ids = [];
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

require_once ABSPATH . 'wp-admin/includes/admin.php';

if ( ! function_exists( 'forestas_activity_editor' ) ) {
	echo "FAIL: manca inc/content-activity.php\n";
	exit( 1 );
}

$create_user = function ( string $login, string $role ) use ( &$user_ids ): int {
	$id = wp_insert_user( [ 'user_login' => $login, 'user_pass' => wp_generate_password(), 'user_email' => "{$login}@example.test", 'display_name' => $login, 'role' => $role ] );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$user_ids[] = $id;
	return $id;
};
$anna  = $create_user( 'prova9264anna', 'editor' );
$bruno = $create_user( 'prova9264bruno', 'editor' );
$admin = $create_user( 'prova9264admin', 'administrator' );

// Orologio del test: ogni salvataggio cade in un minuto diverso, senza aspettare
$clock = strtotime( '2026-06-01 09:00:00' );
add_filter(
	'wp_insert_post_data',
	function ( array $data ) use ( &$clock ): array {
		$data['post_modified']     = gmdate( 'Y-m-d H:i:s', $clock );
		$data['post_modified_gmt'] = gmdate( 'Y-m-d H:i:s', $clock - 7200 );
		return $data;
	}
);
$panel = function ( bool $on ): void { // vero: come dal pannello; falso: come uno script di WP-CLI
	remove_filter( 'forestas_activity_is_script', '__return_false' );
	if ( $on ) {
		add_filter( 'forestas_activity_is_script', '__return_false' );
	}
};
$create = function ( string $type, array $fields = [] ) use ( &$post_ids, &$clock ): int {
	$clock += 60;
	$id     = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova attività', 'post_content' => 'TESTO' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
$save = function ( int $user_id, int $id, string $text, string $note = '' ) use ( &$clock ): void {
	$clock += 60;
	wp_set_current_user( $user_id );
	$_POST = [
		'post_ID'                    => (string) $id,
		'forestas_revision_note'     => wp_slash( $note ),
		FORESTAS_REVISION_NOTE_NONCE => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ),
	];
	wp_update_post( [ 'ID' => $id, 'post_content' => $text ] );
	update_post_meta( $id, '_edit_last', $user_id ); // come fa la schermata di modifica
	$_POST = [];
};
$editor = fn( int $id ): int => forestas_activity_editor( get_post( $id ) );
$note   = fn( int $id ): string => forestas_activity_note( get_post( $id ) );
$row    = fn( int $id ) => $GLOBALS['wpdb']->get_row( $GLOBALS['wpdb']->prepare( 'SELECT * FROM %i WHERE post_id = %d', forestas_activity_table(), $id ) );

// Tabella
$check( forestas_activity_install(), 'la tabella c\'è' );
$check( ! has_action( 'init', 'forestas_activity_install' ) && has_action( 'admin_init', 'forestas_activity_install' ), 'la tabella non si controlla a ogni visita del sito' );
$count = fn(): ?string => $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM %i', forestas_activity_table() ) );
forestas_activity_store( PHP_INT_MAX, [ 'user_id' => 1 ] );
$before = $count();
$GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'RENAME TABLE %i TO %i', forestas_activity_table(), $set_aside ) );
delete_option( FORESTAS_ACTIVITY_DB_OPTION );
$check( forestas_activity_install() && '0' === $count(), 'senza la tabella, la crea' );
$restore_table();
$check( $before === $count(), 'la tabella vera è tornata, con le sue righe' );

// Chi è uno script: WP-CLI sì, il cron no, nemmeno lanciato da WP-CLI
$check( forestas_activity_is_script(), 'WP-CLI è uno script' );
add_filter( 'wp_doing_cron', '__return_true' );
$check( ! forestas_activity_is_script(), 'il cron non è uno script' );
remove_filter( 'wp_doing_cron', '__return_true' );

// Chi ha modificato
$panel( true );
wp_set_current_user( $anna );
foreach ( FORESTAS_REVISION_TYPES as $type ) {
	$check( $anna === $editor( $create( $type ) ), "{$type}: chi crea è chi ha modificato" );
}
$news = $create( 'post' );
$save( $anna, $news, 'TESTO 1' );
$check( $anna === $editor( $news ), 'il redattore che ha salvato' );
$save( $bruno, $news, 'TESTO 2' );
$check( $bruno === $editor( $news ), 'fra due redattori, l\'ultimo' );
$save( $admin, $news, 'TESTO 3' );
$check( $admin === $editor( $news ), 'un amministratore che salva dal pannello ha il suo nome' );
$save( $anna, $news, 'TESTO 4' );
$panel( false );
$save( $admin, $news, 'TESTO 5' );
$check( 0 === $editor( $news ), 'dopo uno script nessun nome, né di chi c\'era prima né dell\'utente dello script' );
$panel( true );
add_filter( 'wp_doing_cron', '__return_true' );
$save( $anna, $news, 'TESTO 6' );
$check( 0 === $editor( $news ), 'dopo il cron nessun nome' );
remove_filter( 'wp_doing_cron', '__return_true' );
$save( 0, $news, 'TESTO 7' );
$check( 0 === $editor( $news ), 'senza utente nessun nome' );
$save( $bruno, $news, 'TESTO 8' );
$clock += 60;
wp_trash_post( $news );
$check( $bruno === $editor( $news ), 'nel cestino: chi l\'ha tolto' );

// Contenuti di prima, senza una riga nella tabella
$panel( false );
$old = $create( 'page' );
$save( $anna, $old, 'TESTO 1' );
$check( null === $row( $old ), 'premessa: nessuna riga per un contenuto salvato prima' );
$check( $anna === $editor( $old ), 'di prima: versione e ultimo redattore d\'accordo' );
update_post_meta( $old, '_edit_last', $bruno );
$check( 0 === $editor( $old ), 'di prima: se non sono d\'accordo nessun nome' );
$save( $admin, $old, 'TESTO 2' );
$check( 0 === $editor( $old ), 'di prima: un amministratore può essere uno script' );
$save( $anna, $old, 'TESTO 3' );
$clock += 60;
wp_set_current_user( $anna );
wp_update_post( [ 'ID' => $old ] ); // stesso testo: data nuova, nessuna versione
$check( 0 === $editor( $old ), 'di prima: con una modifica dopo l\'ultima versione nessun nome' );

// Utente cancellato
$panel( true );
$gone = $create_user( 'prova9264gone', 'editor' );
$left = $create( 'evento' );
$save( $gone, $left, 'TESTO 1' );
$check( $gone === $editor( $left ), 'premessa: il nome c\'era' );
wp_delete_user( $gone, $anna );
$check( 0 === $editor( $left ), 'un utente cancellato non ha più nome' );

// Nota: solo quella dell'ultimo salvataggio
$noted = $create( 'da_sapere' );
$check( '' === $note( $noted ), 'senza note niente nota' );
$save( $anna, $noted, 'TESTO 1', 'Corretto l\'orario' );
$check( 'Corretto l\'orario' === $note( $noted ), 'la nota dell\'ultimo salvataggio' );
$save( $anna, $noted, 'TESTO 1', 'Corretto l\'orario' );
$check( 'Corretto l\'orario' === $note( $noted ), '«Aggiorna» premuto due volte: la nota resta' );
$save( $bruno, $noted, 'TESTO 2' );
$check( '' === $note( $noted ), 'un salvataggio senza nota dopo: la nota vecchia non si vede' );
$save( $anna, $noted, 'TESTO 3', 'Nota di Anna' );
$save( $anna, $noted, 'TESTO 3' );
$check( '' === $note( $noted ), 'salvato di nuovo senza nota e senza modifiche: niente nota' );
$panel( false );
$save( $anna, $noted, 'TESTO 4', 'Nota di prima' );
$GLOBALS['wpdb']->delete( forestas_activity_table(), [ 'post_id' => $noted ] );
$check( 'Nota di prima' === $note( $noted ), 'di prima: nota della versione con la stessa data' );
$save( $anna, $noted, 'TESTO 5' );
$check( '' === $note( $noted ), 'di prima: nota di una versione vecchia, niente' );

// Quando va online
$panel( true );
wp_set_current_user( $anna );
$near  = fn( ?string $date ): bool => null !== $date && abs( strtotime( $date ) - strtotime( current_time( 'mysql' ) ) ) < 60;
$draft = $create( 'slide', [ 'post_status' => 'draft', 'post_date' => '2026-01-10 10:00:00' ] );
$check( null === ( $row( $draft )->published_at ?? null ), 'una bozza non è andata online' );
wp_update_post( [ 'ID' => $draft, 'post_status' => 'publish', 'post_date' => '2026-01-10 10:00:00' ] );
$check( $near( $row( $draft )->published_at ), 'pubblicata: vale adesso, non la data che ha' );
$GLOBALS['wpdb']->update( forestas_activity_table(), [ 'published_at' => '2026-02-01 08:00:00' ], [ 'post_id' => $draft ] );
$save( $bruno, $draft, 'TESTO 1' );
$check( '2026-02-01 08:00:00' === $row( $draft )->published_at && $bruno === $editor( $draft ), 'una modifica dopo non cambia quando è andata online' );
wp_update_post( [ 'ID' => $draft, 'post_status' => 'draft' ] );
wp_update_post( [ 'ID' => $draft, 'post_status' => 'publish' ] );
$check( $near( $row( $draft )->published_at ), 'tolta e rimessa: vale l\'ultima volta' );
$panel( false );
$imported = $create( 'post' );
$check( null === $row( $imported ), 'un import non segna niente' );
$future = $create( 'evento', [ 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + 3600 ) ] );
wp_set_current_user( 0 );
add_filter( 'wp_doing_cron', '__return_true' );
wp_publish_post( $future );
remove_filter( 'wp_doing_cron', '__return_true' );
$check( 'publish' === get_post_status( $future ) && $near( $row( $future )->published_at ?? null ), 'un programmato pubblicato dal cron ha la sua data' );

// Traduzione: ha una data sua anche se WPML le copia quella dell'italiano
$panel( true );
wp_set_current_user( $anna );
$it = $create( 'post', [ 'post_date' => '2026-03-01 10:00:00' ] );
$en = $create( 'post', [ 'post_status' => 'draft', 'post_date' => '2026-03-01 10:00:00' ] );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $en, 'element_type' => 'post_post', 'trid' => apply_filters( 'wpml_element_trid', null, $it, 'post_post' ), 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
$GLOBALS['wpdb']->update( forestas_activity_table(), [ 'published_at' => '2026-03-01 10:00:00' ], [ 'post_id' => $it ] );
wp_update_post( [ 'ID' => $en, 'post_status' => 'publish' ] );
$check( $near( $row( $en )->published_at ?? null ) && '2026-03-01 10:00:00' === $row( $it )->published_at, 'l\'inglese pubblicato oggi ha la data di oggi, l\'italiano la sua' );

// Privati tutti e due, si pubblica l'italiano: WPML allinea l'inglese scrivendo nel database, senza avvisare WordPress
foreach ( [ $it, $en ] as $id ) {
	wp_update_post( [ 'ID' => $id, 'post_status' => 'private' ] );
	$GLOBALS['wpdb']->update( forestas_activity_table(), [ 'published_at' => '2026-03-01 10:00:00' ], [ 'post_id' => $id ] );
}
wp_update_post( [ 'ID' => $it, 'post_status' => 'publish' ] );
$check( 'publish' === $GLOBALS['wpdb']->get_var( "SELECT post_status FROM {$GLOBALS['wpdb']->posts} WHERE ID = {$en}" ), 'premessa: WPML ha pubblicato anche l\'inglese' );
$check( $near( $row( $it )->published_at ) && $near( $row( $en )->published_at ), 'pubblicato l\'italiano privato, anche l\'inglese è andato online adesso' );
$GLOBALS['wpdb']->update( forestas_activity_table(), [ 'published_at' => '2026-03-01 10:00:00' ], [ 'post_id' => $en ] );
wp_update_post( [ 'ID' => $it, 'post_status' => 'draft' ] );
wp_update_post( [ 'ID' => $it, 'post_status' => 'publish' ] );
$check( '2026-03-01 10:00:00' === $row( $en )->published_at, 'un inglese già online tiene la sua data' );

// Niente sul contenuto, niente righe dimenticate
$check( ! preg_grep( '/activity|published_at|modified_by/i', array_keys( get_post_meta( $draft ) ) ), 'nessun campo nuovo sul contenuto' );
$check( null === $row( (int) wp_save_post_revision( $draft ) ), 'le versioni non hanno una riga' );
wp_delete_post( $draft, true );
$check( null === $row( $draft ), 'cancellato il contenuto, la riga va via' );

// «Anteprima» di una propria bozza: WordPress la salva davvero, con quello che c'è nel modulo
$previewed = $create( 'post', [ 'post_status' => 'draft', 'post_author' => $anna ] );
$save( $anna, $previewed, 'TESTO MIO', 'Nota prima dell\'anteprima' );
$_POST = [
	'post_ID'                       => $previewed,
	'post_type'                     => 'post',
	'post_title'                    => 'Bozza',
	'content'                       => 'TESTO IN ANTEPRIMA',
	'wp-preview'                    => 'dopreview',
	'forestas_revision_note'        => 'Nota non ancora salvata',
	FORESTAS_REVISION_NOTE_NONCE    => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ),
];
post_preview();
clean_post_cache( $previewed );
$check( 'TESTO IN ANTEPRIMA' === get_post( $previewed )->post_content, 'premessa: l\'anteprima ha riscritto la bozza' );
$check( $anna === $editor( $previewed ) && 'Nota prima dell\'anteprima' === $note( $previewed ), 'l\'anteprima non toglie la nota' );
$_POST = [];

// Salvataggio automatico di una propria bozza: riscrive il contenuto, ma il redattore non ha salvato. Per ultimo, perché
// WordPress definisce DOING_AUTOSAVE e da qui in poi ogni salvataggio è automatico
$own       = $create( 'post', [ 'post_status' => 'draft', 'post_author' => $anna ] );
$own_stale = $create( 'post', [ 'post_status' => 'draft', 'post_author' => $anna ] );
$own_other = $create( 'post', [ 'post_status' => 'draft', 'post_author' => $anna ] );
foreach ( [ $own => $anna, $own_stale => $anna, $own_other => $bruno ] as $id => $user_id ) {
	$save( $user_id, $id, 'TESTO MIO', 'Nota della bozza' );
	$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_modified' => '2026-03-01 10:00:00' ], [ 'ID' => $id ] );
	clean_post_cache( $id );
}
foreach ( [ $own, $own_other ] as $id ) {
	$GLOBALS['wpdb']->update( forestas_activity_table(), [ 'modified_at' => '2026-03-01 10:00:00' ], [ 'post_id' => $id ] );
}
$check( 'Nota della bozza' === $note( $own ) && 'Nota della bozza' === $note( $own_other ) && $bruno === $editor( $own_other ) && '' === $note( $own_stale ), 'premessa: una bozza con la nota, una scritta poi da uno script' );
$_POST = [];
wp_set_current_user( $anna );
foreach ( [ $own, $own_stale, $own_other ] as $id ) {
	$saved = wp_autosave( [ 'post_id' => $id, 'post_type' => 'post', 'post_title' => 'Bozza', 'content' => 'TESTO AUTOMATICO', '_wpnonce' => wp_create_nonce( 'update-post_' . $id ) ] );
	clean_post_cache( $id );
	$check( $id === $saved && 'TESTO AUTOMATICO' === get_post( $id )->post_content && '2026-03-01 10:00:00' !== get_post( $id )->post_modified, 'premessa: il salvataggio automatico ha riscritto la bozza' );
	$check( $anna === $editor( $id ), 'salvataggio automatico: il nome è di chi scrive' );
}
$check( 'Nota della bozza' === $note( $own ), 'il salvataggio automatico non toglie la nota' );
$check( '' === $note( $own_other ), 'il salvataggio automatico non mette il nome di uno accanto alla nota di un altro' );
$check( '' === $note( $own_stale ), 'il salvataggio automatico non riporta una nota che non valeva più' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

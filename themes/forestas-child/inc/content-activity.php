<?php
/**
 * Chi ha fatto l'ultima modifica di un contenuto e quando il contenuto è andato online (oc:9264), per la bacheca.
 *
 * WordPress non basta: `_edit_last` resta al redattore di prima anche se poi il contenuto lo cambia uno script, gli script
 * girano con l'utente di un amministratore (bin/wordpress-config.sh) e la data di pubblicazione di una traduzione è quella
 * dell'italiano, che WPML copia. A ogni salvataggio si scrivono quindi insieme chi e quando: il nome vale solo finché la data
 * del contenuto è ancora quella.
 *
 * I dati stanno in una tabella e non nei campi del contenuto perché l'export copia quei campi in config/, in un repo pubblico
 * (docker/scripts/config/tests/activity-export.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_ACTIVITY_DB_OPTION  = 'forestas_activity_db_version';
const FORESTAS_ACTIVITY_DB_VERSION = '1';

function forestas_activity_table(): string {
	return $GLOBALS['wpdb']->prefix . 'forestas_content_activity';
}

/**
 * Crea la tabella se non c'è; falso se non ci riesce, e allora la bacheca mostra le sole date.
 *
 * Colonne: `user_id` e `modified_at`, chi ha salvato e la data che il contenuto ha preso; `note_revision_id`, la versione con la
 * nota scritta in quel salvataggio; `published_at`, l'ultima volta che è andato online. Le date sono nel fuso del sito, come
 * `post_modified` e `post_date`.
 */
function forestas_activity_install(): bool {
	global $wpdb;
	if ( FORESTAS_ACTIVITY_DB_VERSION === get_option( FORESTAS_ACTIVITY_DB_OPTION ) ) {
		return true;
	}
	$created = $wpdb->query(
		$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- il charset lo dà WordPress
			'CREATE TABLE IF NOT EXISTS %i (
				post_id bigint(20) unsigned NOT NULL,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				modified_at datetime DEFAULT NULL,
				note_revision_id bigint(20) unsigned NOT NULL DEFAULT 0,
				published_at datetime DEFAULT NULL,
				PRIMARY KEY (post_id)
			) ' . $wpdb->get_charset_collate(),
			forestas_activity_table()
		)
	);
	return false !== $created && update_option( FORESTAS_ACTIVITY_DB_OPTION, FORESTAS_ACTIVITY_DB_VERSION );
}
// Non su `init`: se il database non lascia creare la tabella, il tentativo si ripeterebbe a ogni visita del sito
add_action( 'admin_init', 'forestas_activity_install' );

/**
 * Vero per uno script di WP-CLI: import, sincronizzazione, configurazione. Il cron non lo è nemmeno se lo lancia WP-CLI:
 * pubblica i contenuti programmati da un redattore.
 */
function forestas_activity_is_script(): bool {
	return (bool) apply_filters( 'forestas_activity_is_script', defined( 'WP_CLI' ) && WP_CLI && ! wp_doing_cron() );
}

/** Scrive i valori di $data nella riga del contenuto, creandola se non c'è. */
function forestas_activity_store( int $post_id, array $data ): void {
	global $wpdb;
	if ( ! forestas_activity_install() ) {
		return;
	}
	$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (post_id) VALUES (%d)', forestas_activity_table(), $post_id ) );
	$wpdb->update( forestas_activity_table(), $data, [ 'post_id' => $post_id ] );
}

/** Riga della tabella; null se il contenuto non è passato di qui. */
function forestas_activity_row( int $post_id ): ?object {
	global $wpdb;
	return forestas_activity_install() ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE post_id = %d', forestas_activity_table(), $post_id ) ) : null;
}

/**
 * Ultima versione di un contenuto, senza i salvataggi automatici. Una query invece di forestas_revision_last(), che carica
 * tutte le versioni con il loro testo: la bacheca la chiede per ogni riga.
 */
function forestas_activity_last_revision( int $post_id ): ?object {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_date, post_author FROM {$wpdb->posts} WHERE post_parent = %d AND post_type = 'revision' AND post_name NOT LIKE %s ORDER BY post_date DESC, ID DESC LIMIT 1", $post_id, '%-autosave-%' ) );
}

/**
 * Segna chi ha salvato. La data si rilegge dal database: è quella con cui la si confronterà.
 *
 * WordPress salva la bozza di chi la sta scrivendo anche da solo e con «Anteprima»: il redattore non ha salvato, quindi resta la
 * nota del salvataggio prima, se era suo e valeva ancora.
 */
function forestas_activity_record_edit( int $post_id, WP_Post $saved, bool $update, ?WP_Post $before ): void {
	global $wpdb;
	$user_id = get_current_user_id();
	if ( ! $user_id || wp_doing_cron() || forestas_activity_is_script() ) {
		return;
	}
	$post = $wpdb->get_row( $wpdb->prepare( "SELECT post_type, post_status, post_modified FROM {$wpdb->posts} WHERE ID = %d", $post_id ) );
	if ( ! $post || 'auto-draft' === $post->post_status || ! in_array( $post->post_type, FORESTAS_REVISION_TYPES, true ) ) {
		return;
	}
	$data      = [ 'user_id' => $user_id, 'modified_at' => $post->post_modified ];
	$automatic = forestas_is_preview_save() || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE );
	$row       = $automatic ? forestas_activity_row( $post_id ) : null;
	if ( ! $row || ! $before || (int) $row->user_id !== $user_id || $row->modified_at !== $before->post_modified ) {
		// Lo stesso invio ripetuto («Aggiorna» premuto due volte) non crea un'altra versione: la nota è su quella di prima
		$note                     = forestas_revision_submitted_note( $post_id );
		$revision                 = '' === $note ? null : forestas_activity_last_revision( $post_id );
		$data['note_revision_id'] = $revision && forestas_revision_note( (int) $revision->ID ) === $note ? (int) $revision->ID : 0;
	}
	forestas_activity_store( $post_id, $data );
}
// Dopo la versione, che WordPress crea sullo stesso hook con priorità 9
add_action( 'wp_after_insert_post', 'forestas_activity_record_edit', 100, 4 );

/** Segna quando un contenuto va online: dal pannello, con la traduzione di WPML o dal cron, che pubblica i programmati. */
function forestas_activity_record_publish( string $new, string $old, WP_Post $post ): void {
	if ( 'publish' === $new && 'publish' !== $old && in_array( $post->post_type, FORESTAS_REVISION_TYPES, true ) && ! forestas_activity_is_script() ) {
		forestas_activity_store( $post->ID, [ 'published_at' => current_time( 'mysql' ) ] );
		if ( 'private' === $old ) {
			forestas_activity_follow_translations( $post );
		}
	}
}
add_action( 'transition_post_status', 'forestas_activity_record_publish', 10, 3 );

/**
 * Con un contenuto privato che va online WPML pubblica anche le sue traduzioni private, ma scrive nel database senza avvisare
 * WordPress. Si ricordano qui, e a salvataggio finito si segnano quelle andate online.
 */
function forestas_activity_follow_translations( WP_Post $post ): void {
	$type         = 'post_' . $post->post_type;
	$translations = (array) apply_filters( 'wpml_get_element_translations', [], apply_filters( 'wpml_element_trid', null, $post->ID, $type ), $type );
	$private      = array_filter( array_map( 'intval', array_column( $translations, 'element_id' ) ), fn( int $id ): bool => 'private' === get_post_status( $id ) );
	$record       = function ( int $post_id ) use ( $post, $private, &$record ): void {
		global $wpdb;
		if ( $post_id !== $post->ID ) {
			return;
		}
		remove_action( 'wp_after_insert_post', $record, 100 );
		foreach ( $private as $id ) {
			if ( 'publish' === $wpdb->get_var( $wpdb->prepare( "SELECT post_status FROM {$wpdb->posts} WHERE ID = %d", $id ) ) ) {
				forestas_activity_store( $id, [ 'published_at' => current_time( 'mysql' ) ] );
			}
		}
	};
	if ( $private ) {
		add_action( 'wp_after_insert_post', $record, 100 );
	}
}

add_action(
	'deleted_post',
	function ( $post_id, WP_Post $post ) {
		if ( in_array( $post->post_type, FORESTAS_REVISION_TYPES, true ) && forestas_activity_install() ) {
			$GLOBALS['wpdb']->delete( forestas_activity_table(), [ 'post_id' => (int) $post_id ] );
		}
	},
	10,
	2
);

/**
 * Utente che ha fatto l'ultima modifica, 0 se non è certo.
 *
 * Per un contenuto salvato prima di oc:9264 vale l'autore dell'ultima versione, se ha la data del contenuto e WordPress indica
 * lo stesso utente; non se è un amministratore, perché con quell'utente girano anche gli script.
 */
function forestas_activity_editor( WP_Post $post ): int {
	$row = forestas_activity_row( $post->ID );
	if ( $row && null !== $row->modified_at ) {
		$user_id = $row->modified_at === $post->post_modified ? (int) $row->user_id : 0;
	} else {
		$revision = forestas_activity_last_revision( $post->ID );
		$user_id  = $revision && $revision->post_date === $post->post_modified ? (int) $revision->post_author : 0;
		if ( $user_id !== (int) get_post_meta( $post->ID, '_edit_last', true ) || user_can( $user_id, 'manage_options' ) ) {
			$user_id = 0;
		}
	}
	return $user_id && get_userdata( $user_id ) ? $user_id : 0;
}

/** Nota della revisione scritta nell'ultimo salvataggio, vuota se quel salvataggio non ne ha una. */
function forestas_activity_note( WP_Post $post ): string {
	$row = forestas_activity_row( $post->ID );
	if ( $row && $row->modified_at === $post->post_modified ) {
		return $row->note_revision_id ? forestas_revision_note( (int) $row->note_revision_id ) : '';
	}
	$revision = forestas_activity_last_revision( $post->ID );
	return $revision && $revision->post_date === $post->post_modified ? forestas_revision_note( (int) $revision->ID ) : '';
}

<?php
/**
 * Nota della revisione (oc:9212, richiesta della redazione del cliente): a ogni salvataggio si può scrivere cosa si è
 * cambiato, per chi aprirà il contenuto dopo. Come su Drupal la casella è sempre vuota e la nota resta attaccata alla
 * versione di quel salvataggio; in più le ultime si leggono subito sotto, senza andare nelle revisioni.
 *
 * Sta in un meta della revisione, mai in uno del contenuto: così sito, ricerca e API non la vedono, e WPML non la copia
 * sulla traduzione.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_META_REVISION_NOTE  = '_forestas_revision_note';
const FORESTAS_REVISION_NOTE_NONCE = 'forestas_revision_note_nonce';
const FORESTAS_REVISION_NOTE_MAX   = 500;

/**
 * Nota inviata con il salvataggio in corso di $post_id, vuota se non c'è. L'anteprima non conta: su una bozza propria
 * WordPress salva davvero, ma la nota è ancora nella casella e si salverebbe due volte.
 */
function forestas_revision_submitted_note( int $post_id ): string {
	if ( ! isset( $_POST['forestas_revision_note'], $_POST[ FORESTAS_REVISION_NOTE_NONCE ] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_REVISION_NOTE_NONCE ] ) ), FORESTAS_REVISION_NOTE_NONCE )
		|| 'dopreview' === ( $_POST['wp-preview'] ?? '' )
		|| ! forestas_is_submitted_post( $post_id )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
		return '';
	}
	return mb_substr( trim( sanitize_textarea_field( wp_unslash( (string) $_POST['forestas_revision_note'] ) ) ), 0, FORESTAS_REVISION_NOTE_MAX );
}

function forestas_revision_note( int $revision_id ): string {
	return (string) get_metadata( 'post', $revision_id, FORESTAS_META_REVISION_NOTE, true );
}

/**
 * Ultime note di un contenuto, dalla più recente.
 *
 * @return list<array{time: int, author: string, note: string}>
 */
function forestas_revision_notes( int $post_id, int $limit = 5 ): array {
	return array_map(
		fn( WP_Post $revision ): array => [
			'time'   => (int) get_post_timestamp( $revision ),
			'author' => (string) get_the_author_meta( 'display_name', (int) $revision->post_author ),
			'note'   => forestas_revision_note( $revision->ID ),
		],
		array_values( wp_get_post_revisions( $post_id, [ 'meta_key' => FORESTAS_META_REVISION_NOTE, 'posts_per_page' => $limit ] ) ) // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- solo le revisioni di un contenuto
	);
}

// La nota va sulla versione del salvataggio, non sullo stato di prima che forestas_revision_ensure_baseline() crea prima
add_action(
	'_wp_put_post_revision',
	function ( $revision_id, $post_id ) {
		if ( ! is_int( $revision_id ) || wp_is_post_autosave( $revision_id ) || doing_action( 'pre_post_update' ) || ! forestas_revision_enabled( get_post( (int) $post_id ) ) ) {
			return;
		}
		$note = forestas_revision_submitted_note( (int) $post_id );
		if ( '' !== $note ) {
			update_metadata( 'post', $revision_id, FORESTAS_META_REVISION_NOTE, wp_slash( $note ) );
		}
	},
	10,
	2
);

/**
 * Una nota basta a creare una versione, anche se nel contenuto non è cambiato altro. Lo stesso invio ripetuto («Aggiorna»
 * premuto due volte, o la pagina ricaricata) non ne crea un'altra uguale.
 */
add_filter(
	'wp_save_post_revision_post_has_changed',
	function ( $changed, WP_Post $last, WP_Post $post ) {
		if ( $changed || ! forestas_revision_enabled( $post ) ) {
			return $changed;
		}
		$note = forestas_revision_submitted_note( $post->ID );
		return '' !== $note && ( forestas_revision_note( $last->ID ) !== $note || (int) $last->post_author !== get_current_user_id() );
	},
	20,
	3
);

/** Riquadro laterale: casella vuota, ultime note e link a tutte le revisioni. */
function forestas_revision_note_box( WP_Post $post ): void {
	wp_nonce_field( FORESTAS_REVISION_NOTE_NONCE, FORESTAS_REVISION_NOTE_NONCE );
	printf(
		'<p><label for="forestas-revision-note-text">%1$s</label><textarea class="widefat" rows="3" id="forestas-revision-note-text" name="forestas_revision_note" maxlength="%2$d" autocomplete="off" aria-describedby="forestas-revision-note-help"></textarea></p><p class="description" id="forestas-revision-note-help">%3$s</p>',
		esc_html( forestas_testo( 'Cosa hai cambiato (facoltativo)', 'What you changed (optional)' ) ),
		(int) FORESTAS_REVISION_NOTE_MAX,
		esc_html( forestas_testo( 'La legge chi apre questo contenuto dopo di te. Non si vede sul sito.', 'Whoever opens this content after you will read it. It is not shown on the site.' ) )
	);
	$notes = forestas_revision_notes( $post->ID );
	echo '<p style="margin-bottom:4px"><strong>' . esc_html( forestas_testo( 'Ultime note', 'Latest notes' ) ) . '</strong></p>';
	if ( ! $notes ) {
		echo '<p style="margin-top:0">' . esc_html( forestas_testo( 'Nessuna nota, per ora.', 'No notes yet.' ) ) . '</p>';
	} else {
		echo '<ul style="margin-top:0">';
		foreach ( $notes as $note ) {
			printf(
				'<li style="margin-bottom:8px;overflow-wrap:anywhere"><span class="description">%1$s · %2$s</span><br>%3$s</li>',
				esc_html( wp_date( forestas_testo( 'j F Y, H:i', 'F j, Y, H:i' ), $note['time'] ) ),
				esc_html( $note['author'] ),
				nl2br( esc_html( $note['note'] ) )
			);
		}
		echo '</ul>';
	}
	$last = forestas_revision_last( $post->ID );
	if ( $last ) {
		echo '<p><a href="' . esc_url( admin_url( 'revision.php?revision=' . $last->ID ) ) . '">' . esc_html( forestas_testo( 'Tutte le revisioni', 'All revisions' ) ) . '</a></p>';
	}
}

// Dopo «In evidenza» (priorità 10), che sta in cima alla colonna, e sopra «Pubblica»: si scrive prima di salvare
foreach ( FORESTAS_REVISION_TYPES as $forestas_type ) {
	add_action(
		"add_meta_boxes_{$forestas_type}",
		function () use ( $forestas_type ) {
			add_meta_box( 'forestas-revision-note', forestas_testo( 'Nota della revisione', 'Revision note' ), 'forestas_revision_note_box', $forestas_type, 'side', 'high' );
		},
		20
	);
}
unset( $forestas_type );

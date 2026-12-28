<?php
/**
 * Ogni redattore può tradurre (oc:9212). Per WPML un traduttore è un utente con la capacità `translate` e le coppie di
 * lingue, che un amministratore imposta a mano uno per uno: un redattore nuovo non avrebbe «Traduci in inglese» e non
 * saprebbe perché. Qui li riceve da sé chi ha il ruolo Editor, alla prima pagina che apre. Si scrivono come li scrive
 * WPML e non con la sua azione `wpml_edit_translator`, che c'è solo in alcune schermate del pannello.
 *
 * Conta solo il ruolo: togliere un redattore dai traduttori nelle pagine di WPML non ha effetto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_TRANSLATOR_ROLE = 'editor';

/** Coppie fra tutte le lingue del sito, come le conserva WPML: [ 'it' => [ 'en-us' => 1 ], 'en-us' => [ 'it' => 1 ] ]; vuoto senza WPML. */
function forestas_translator_pairs(): array {
	$languages = array_keys( (array) apply_filters( 'wpml_active_languages', null ) );
	$pairs     = [];
	foreach ( $languages as $from ) {
		$pairs[ $from ] = array_fill_keys( array_diff( $languages, [ $from ] ), 1 );
	}
	return array_filter( $pairs );
}

function forestas_ensure_translator( WP_User $user ): void {
	global $wpdb;
	$key       = $wpdb->prefix . 'language_pairs';
	$can       = ! empty( $user->caps['translate'] );
	$has_pairs = (bool) get_user_meta( $user->ID, $key, true );
	if ( ( $can && $has_pairs ) || ! in_array( FORESTAS_TRANSLATOR_ROLE, $user->roles, true ) ) {
		return;
	}
	$pairs = forestas_translator_pairs();
	if ( ! $pairs ) {
		return;
	}
	if ( ! $has_pairs ) {
		update_user_meta( $user->ID, $key, $pairs );
	}
	if ( ! $can ) {
		$user->add_cap( 'translate' );
	}
}

// Prima di WPML, che su `init` prepara i menu di chi può tradurre
add_action(
	'init',
	function () {
		if ( is_user_logged_in() ) {
			forestas_ensure_translator( wp_get_current_user() );
		}
	},
	0
);

/**
 * Chi non è più redattore non può più tradurre. La capacità la toglie già WPML, le coppie no. Un amministratore può
 * sempre: lo decide WPML.
 *
 * @param string[] $old_roles
 */
function forestas_remove_translator( int $user_id, string $role, array $old_roles ): void {
	if ( FORESTAS_TRANSLATOR_ROLE === $role || 'administrator' === $role || ! in_array( FORESTAS_TRANSLATOR_ROLE, $old_roles, true ) ) {
		return;
	}
	global $wpdb;
	( new WP_User( $user_id ) )->remove_cap( 'translate' );
	delete_user_meta( $user_id, $wpdb->prefix . 'language_pairs' );
}
add_action( 'set_user_role', 'forestas_remove_translator', 10, 3 );

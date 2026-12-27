<?php
/**
 * «Traduci in inglese» nella barra in alto del sito inglese (oc:9212). Lì «Modifica» apre l'italiano se la traduzione non
 * c'è, e l'inglese fuori dalla schermata di WPML se c'è: in tutti e due i casi non è dove si traduce. Al suo posto un solo
 * tasto che apre la traduzione di WPML, da iniziare o già fatta.
 *
 * Sulla Home inglese resta «Modifica»: i suoi testi si scrivono nel riquadro della pagina (inc/home-admin.php).
 *
 * Su un contenuto scritto in italiano «Modifica traduzione» di WPML si toglie: non c'è niente da tradurre lì, e sulla Home
 * porta a una pagina non trovata, perché WPML aggiunge l'indirizzo del pannello a un link che lo ha già.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Indirizzo della schermata di WPML che traduce un contenuto in $language, vuoto se WPML non lo dà.
 *
 * Si chiede con la lingua predefinita come corrente: dal sito inglese WPML non dà il link a un redattore, e il pannello si
 * aprirebbe in inglese.
 */
function forestas_translation_link( int $post_id, string $language ): string {
	$type = get_post_type( $post_id );
	$trid = $type ? (int) apply_filters( 'wpml_element_trid', null, $post_id, "post_{$type}" ) : 0;
	if ( ! $trid || ! function_exists( 'wpml_tm_load_status_display_filter' ) ) {
		return '';
	}
	$default  = (string) apply_filters( 'wpml_default_language', null );
	$original = (int) apply_filters( 'wpml_object_id', $post_id, $type, true, $default );
	wpml_tm_load_status_display_filter(); // fuori dal pannello WPML registra il suo filtro solo così
	$link = (string) forestas_slide_in_language( $default, fn() => apply_filters( 'wpml_link_to_translation', '', $original, $language, $trid ) );
	return '' === $link || preg_match( '#^https?://#', $link ) ? $link : admin_url( $link );
}

/**
 * Se il pannello dell'utente corrente è in italiano. Non si usa forestas_testo(), che sul sito inglese dà sempre l'inglese,
 * né get_user_locale(), che lì lo dà a chi nel profilo ha la lingua predefinita del sito.
 */
function forestas_panel_is_italian(): bool {
	$locale = (string) wp_get_current_user()->locale;
	return str_starts_with( '' === $locale ? (string) apply_filters( 'wpml_default_language', 'it' ) : $locale, 'it' );
}

function forestas_translate_admin_bar( WP_Admin_Bar $bar ): void {
	$language = (string) apply_filters( 'wpml_current_language', null );
	$object   = $GLOBALS['wp_the_query']->get_queried_object();
	if ( is_admin() || ! $object instanceof WP_Post || '' === $language ) {
		return;
	}
	$is_original = (int) apply_filters( 'wpml_original_element_id', null, $object->ID, "post_{$object->post_type}" ) === $object->ID;
	$is_default  = apply_filters( 'wpml_default_language', null ) === $language;
	if ( forestas_home_is_home_page( $object->ID ) || ( $is_default && $is_original ) ) {
		$bar->remove_node( 'translate' );
		return;
	}
	if ( $is_default ) {
		return;
	}
	if ( ! current_user_can( 'translate' ) && ! current_user_can( 'manage_translations' ) ) {
		$bar->remove_node( 'edit' );
		$bar->remove_node( 'translate' );
		return;
	}
	$link = forestas_translation_link( $object->ID, $language );
	if ( '' === $link ) {
		return;
	}
	$bar->remove_node( 'edit' );
	// La lingua dichiarata serve agli screen reader: la pagina intorno è in inglese
	$label = forestas_panel_is_italian() ? '<span class="ab-label" lang="it">Traduci in inglese</span>' : '<span class="ab-label" lang="en">Translate into English</span>';
	// Stesso id del tasto di WPML, che così si sostituisce: WPML ci lega l'avviso «qualcuno sta già traducendo»
	$bar->add_node(
		[
			'id'    => 'translate',
			'title' => '<span class="ab-icon" aria-hidden="true"></span>' . $label,
			'href'  => $link,
		]
	);
}
add_action( 'admin_bar_menu', 'forestas_translate_admin_bar', 999 );

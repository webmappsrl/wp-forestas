<?php
/**
 * Testo guida sotto l'editor di news, eventi e «Da sapere» (oc:9212, richiesta della redazione del cliente): cinque
 * consigli per chi scrive poco e non conosce WordPress. Non sulle traduzioni, che si scrivono in WPML: lì direbbe di
 * scrivere in italiano nella pagina inglese. Per questo il testo è solo in italiano.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_EDITOR_GUIDE_TYPES = [ 'post', 'evento', 'da_sapere' ];

/** Titolo di un riquadro come lo registra la schermata aperta, o vuoto se non c'è. */
function forestas_meta_box_title( string $post_type, string $id ): string {
	foreach ( $GLOBALS['wp_meta_boxes'][ $post_type ] ?? [] as $priorities ) {
		foreach ( $priorities as $boxes ) {
			if ( ! empty( $boxes[ $id ]['title'] ) ) {
				return wp_strip_all_tags( (string) $boxes[ $id ]['title'] );
			}
		}
	}
	return '';
}

function forestas_editor_guide( WP_Post $post ): void {
	if ( ! in_array( $post->post_type, FORESTAS_EDITOR_GUIDE_TYPES, true ) || forestas_accordion_is_translation( $post->ID ) ) {
		return;
	}
	$lines = [
		'Il titolo c\'è già in cima alla pagina: qui parti da «Titolo 2», e usa «Titolo 3» per le parti più piccole.',
		'Se incolli da Word o da un sito, usa «Incolla come testo», così non porti dietro caratteri e colori.',
		'Nei link scrivi dove portano, per esempio «Scarica il regolamento», non «clicca qui».',
		sprintf(
			'Domande e risposte vanno nel riquadro «Accordion»; file e foto nel riquadro «%s», qui sotto.',
			forestas_meta_box_title( $post->post_type, 'forestas-riquadro-pagina' )
		),
		'Qui si scrive solo in italiano: l\'inglese si aggiunge dalla traduzione di WPML.',
	];
	echo '<div class="forestas-editor-guide" style="margin:12px 0 20px"><p style="margin:0 0 4px"><strong>Come scrivere il testo</strong></p><ul style="margin:0;padding-left:20px;list-style:disc">';
	foreach ( $lines as $line ) {
		echo '<li>' . esc_html( $line ) . '</li>';
	}
	echo '</ul></div>';
}
add_action( 'edit_form_after_editor', 'forestas_editor_guide' );

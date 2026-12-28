<?php
/**
 * Avviso «modifiche non salvate» nel pannello (oc:9212, assets/js/unsaved-changes.js): nell'editor di ogni contenuto e di una
 * foto, nella pagina di un tag o di una categoria, in «Footer e social» e in «Quante voci per scheda». WordPress avvisa solo
 * per titolo, testo e riassunto: una foto scelta e non salvata si perdeva aprendo la traduzione.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Classe dei moduli delle nostre pagine del pannello: lo script li trova da qui. */
const FORESTAS_PANEL_FORM_CLASS = 'forestas-panel-form';

add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		$is_own_page = str_ends_with( $hook, '_page_' . FORESTAS_FOOTER_PAGE ) || str_ends_with( $hook, '_page_' . FORESTAS_TAB_COUNTS_PAGE );
		if ( ! $is_own_page && ! in_array( $hook, [ 'post.php', 'post-new.php', 'term.php' ], true ) ) {
			return;
		}
		wp_enqueue_script( 'forestas-unsaved-changes', get_stylesheet_directory_uri() . '/assets/js/unsaved-changes.js', [ 'jquery' ], forestas_versione(), true );
		$texts = [
			'line'      => forestas_testo( 'Modifiche non ancora salvate', 'Changes not saved yet' ),
			'translate' => forestas_testo( 'Hai modifiche non ancora salvate: se apri adesso la traduzione, si perdono. Vuoi aprirla lo stesso?', 'You have changes that are not saved yet: if you open the translation now, they are lost. Open it anyway?' ),
		];
		wp_add_inline_script( 'forestas-unsaved-changes', 'window.forestasUnsavedTexts = ' . wp_json_encode( $texts ) . ';', 'before' );
		// Vuota resta nella pagina senza spazio, come nel contatore della slide (inc/slide-admin.php), per gli screen reader
		wp_add_inline_style( 'common', '.forestas-unsaved{margin:0 0 10px;padding-left:8px;border-left:4px solid #dba617;font-weight:600}.forestas-unsaved:empty{margin:0;padding:0;border:0}' );
	}
);

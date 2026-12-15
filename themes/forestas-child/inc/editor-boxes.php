<?php
/**
 * Riquadri dell'editor di articoli e pagine nascosti a chi non amministra il sito (oc:9152, richiesta della redazione
 * del cliente alla call del 15/12). Restano quelli che la redazione usa; spariscono quelli che rompono il template o
 * non servono:
 * - «Formato» (solo articoli): il tema dichiara i formati video, galleria, audio e link, ma il template della news
 *   funziona solo con Standard;
 * - «Layout pagina» e «Impostazioni aggiuntive» di Impreza: header e template della pagina rompono il layout; i campi
 *   delle schede (`us_tile_*`) servono solo alle griglie di Impreza, che il sito non usa;
 * - «Discussione», «Commenti» e «Trackback» (solo articoli): il sito non mostra commenti;
 * - «Campi personalizzati»: modifica a mano i metadati che leggono template e sincronizzazione;
 * - «Slug»: doppione del permalink sotto il titolo.
 * Il Riassunto resta: è il sottotitolo della testata e il testo dei risultati della ricerca. L'amministratore li vede
 * tutti. Tolti con `remove_meta_box()`, spariscono anche da «Impostazioni schermata».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_EDITOR_HIDDEN_BOXES = [
	'post' => [ 'formatdiv', 'us_page_settings', 'us_portfolio_settings', 'commentstatusdiv', 'commentsdiv', 'trackbacksdiv', 'postcustom', 'slugdiv' ],
	'page' => [ 'us_page_settings', 'us_portfolio_settings', 'commentstatusdiv', 'commentsdiv', 'postcustom', 'slugdiv' ],
];

/**
 * Toglie i riquadri di FORESTAS_EDITOR_HIDDEN_BOXES dalla schermata di modifica di $post_type, in qualunque colonna
 * siano registrati, a chi non ha `manage_options`.
 */
function forestas_hide_editor_boxes( string $post_type ): void {
	if ( current_user_can( 'manage_options' ) || empty( FORESTAS_EDITOR_HIDDEN_BOXES[ $post_type ] ) ) {
		return;
	}
	foreach ( FORESTAS_EDITOR_HIDDEN_BOXES[ $post_type ] as $id ) {
		foreach ( [ 'normal', 'side', 'advanced' ] as $context ) {
			remove_meta_box( $id, $post_type, $context );
		}
	}
}
// Dopo Impreza, che registra i suoi riquadri su `add_meta_boxes` con la priorità predefinita (10)
add_action( 'add_meta_boxes', 'forestas_hide_editor_boxes', 100 );

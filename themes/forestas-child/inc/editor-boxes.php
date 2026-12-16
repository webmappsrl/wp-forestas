<?php
/**
 * Riquadri dell'editor nascosti a chi non amministra il sito (oc:9152, richiesta della redazione del cliente alla call
 * del 15/12). Restano quelli che la redazione usa; spariscono quelli che rompono il template o non servono:
 * - «Formato» (solo articoli): il tema dichiara i formati video, galleria, audio e link, ma il template della news
 *   funziona solo con Standard;
 * - «Layout pagina» e «Impostazioni aggiuntive» di Impreza: header e template della pagina rompono il layout; i campi
 *   delle schede (`us_tile_*`) servono solo alle griglie di Impreza, che il sito non usa;
 * - «Discussione», «Commenti» e «Trackback» (solo articoli): il sito non mostra commenti;
 * - «Campi personalizzati»: modifica a mano i metadati che leggono template e sincronizzazione;
 * - «Slug»: doppione del permalink sotto il titolo;
 * - «Tag» (solo «da sapere»): la pagina non li mostra e gli elenchi filtrano per tipologia. Spariscono anche la voce del
 *   menu e il campo di «Modifica rapida»; i tag già assegnati restano.
 * Il Riassunto resta: è il sottotitolo della testata e il testo dei risultati della ricerca. L'amministratore li vede
 * tutti. Tolti con `remove_meta_box()`, spariscono anche da «Impostazioni schermata».
 *
 * Un riquadro tolto non invia più i suoi campi, e chi salva non deve perderli: i riquadri di Impreza nascosti non si
 * salvano (forestas_limit_impreza_box_saves) e il permalink ha ancora il suo campo (forestas_print_slug_field). Un
 * riquadro aggiunto all'elenco va provato anche al salvataggio, da redattore.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_EDITOR_HIDDEN_BOXES = [
	'post'      => [ 'formatdiv', 'us_page_settings', 'us_portfolio_settings', 'commentstatusdiv', 'commentsdiv', 'trackbacksdiv', 'postcustom', 'slugdiv' ],
	'page'      => [ 'us_page_settings', 'us_portfolio_settings', 'commentstatusdiv', 'commentsdiv', 'postcustom', 'slugdiv' ],
	'evento'    => [ 'us_page_settings', 'slugdiv' ],
	'da_sapere' => [ 'us_page_settings', 'slugdiv', 'tagsdiv-post_tag' ],
	'slide'     => [ 'slugdiv' ],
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

/**
 * Vero se $post_id è il contenuto aperto nell'editor, cioè quello a cui appartengono i campi inviati. Gli hook
 * `save_post_*` partono anche per altri contenuti nello stesso invio: quando si pubblica un originale, WPML pubblica
 * anche la traduzione, e chi legge `$_POST` senza questo controllo scrive i campi italiani sull'inglese.
 */
function forestas_is_submitted_post( int $post_id ): bool {
	return $post_id > 0 && absint( $_POST['post_ID'] ?? 0 ) === $post_id; // phpcs:ignore WordPress.Security.NonceVerification -- confronto di un id; il nonce lo verifica chi salva
}

/**
 * Salvataggio dei riquadri di Impreza, che da solo fa due danni:
 * - cancella i campi che il modulo non invia: con «Layout pagina» nascosto la pagina perderebbe il template
 *   (`us_content_id`), quindi titolo e testata. A chi non vede un riquadro si toglie il suo salvataggio;
 * - scrive i campi inviati su ogni contenuto salvato nello stesso invio, quindi anche sulla traduzione: si salva solo il
 *   contenuto aperto, per tutti, amministratore compreso.
 */
function forestas_limit_impreza_box_saves(): void {
	$is_admin = current_user_can( 'manage_options' );
	foreach ( FORESTAS_EDITOR_HIDDEN_BOXES as $post_type => $ids ) {
		$hook = "save_post_{$post_type}";
		foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks ?? [] as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$box = is_array( $callback['function'] ) ? $callback['function'][0] : null;
				if ( ! $box instanceof US_Meta_Box ) {
					continue;
				}
				remove_action( $hook, $callback['function'], $priority );
				if ( $is_admin || ! in_array( $box->meta_box['id'], $ids, true ) ) {
					add_action( $hook, fn( int $post_id ) => forestas_is_submitted_post( $post_id ) && $box->save_meta_boxes( $post_id ), $priority );
				}
			}
		}
	}
}
// Dopo Impreza, che crea i suoi riquadri sugli stessi hook con la priorità predefinita (10)
add_action( 'load-post.php', 'forestas_limit_impreza_box_saves', 100 );
add_action( 'load-post-new.php', 'forestas_limit_impreza_box_saves', 100 );

/**
 * Il permalink cambiato sotto il titolo si salva con il campo `post_name`, che WordPress stampa solo nel riquadro
 * «Slug»: a chi non lo vede il campo serve lo stesso, nascosto, altrimenti l'indirizzo nuovo si perde senza avvisi.
 */
function forestas_print_slug_field( WP_Post $post ): void {
	if ( current_user_can( 'manage_options' ) || ! in_array( 'slugdiv', FORESTAS_EDITOR_HIDDEN_BOXES[ $post->post_type ] ?? [], true ) ) {
		return;
	}
	/** This filter is documented in wp-admin/includes/meta-boxes.php */
	$slug = apply_filters( 'editable_slug', $post->post_name, $post );
	echo '<input type="hidden" name="post_name" id="post_name" value="' . esc_attr( $slug ) . '">';
}
add_action( 'edit_form_after_title', 'forestas_print_slug_field' );

/**
 * Menu della bacheca per chi non amministra il sito: niente «Tag» sotto «Da sapere» e niente «Strumenti», che per loro
 * non ha sottovoci.
 */
function forestas_hide_editor_menus(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	remove_submenu_page( 'edit.php?post_type=da_sapere', 'edit-tags.php?taxonomy=post_tag&amp;post_type=da_sapere' );
	remove_menu_page( 'tools.php' );
}
add_action( 'admin_menu', 'forestas_hide_editor_menus', 999 );

/** Niente «Tag» in «Modifica rapida» e nella modifica di gruppo dei «da sapere»: il campo non inviato non li cambia. */
function forestas_hide_quick_edit_tags( bool $show, string $taxonomy, string $post_type ): bool {
	return 'post_tag' === $taxonomy && 'da_sapere' === $post_type && ! current_user_can( 'manage_options' ) ? false : $show;
}
add_filter( 'quick_edit_show_taxonomy', 'forestas_hide_quick_edit_tags', 10, 3 );

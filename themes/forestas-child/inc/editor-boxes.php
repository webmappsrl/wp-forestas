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
 * - «Autore» (oc:9212): il sito non lo mostra.
 * I «Tag» dei «da sapere» si vedono di nuovo da oc:9214: la pagina li mostra e portano all'elenco filtrato.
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
	'post'      => [ 'authordiv', 'formatdiv', 'us_page_settings', 'us_portfolio_settings', 'commentstatusdiv', 'commentsdiv', 'trackbacksdiv', 'postcustom', 'slugdiv' ],
	'page'      => [ 'authordiv', 'us_page_settings', 'us_portfolio_settings', 'commentstatusdiv', 'commentsdiv', 'postcustom', 'slugdiv' ],
	'evento'    => [ 'us_page_settings', 'slugdiv' ],
	'da_sapere' => [ 'us_page_settings', 'slugdiv' ],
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

/** Vero se foto e riassunto della pagina si vedono nei risultati della ricerca. Una pagina nuova ci entrerà. */
function forestas_page_is_in_search( WP_Post $page ): bool {
	return 'auto-draft' === $page->post_status || forestas_search_includes_page( $page->ID );
}

/**
 * «Riassunto» di una pagina: solo se il sito ha un posto dove mostrarlo, la testata o la ricerca. Impreza lo usa anche come descrizione per
 * Google, ma per quella c'è «Descrizione» in «Meta tags SEO». «Immagine in evidenza» resta: è la sola foto dei link condivisi.
 */
function forestas_hide_unseen_page_boxes( WP_Post $page ): void {
	if ( current_user_can( 'manage_options' ) || forestas_page_has_header( $page->ID ) || forestas_page_is_in_search( $page ) ) {
		return;
	}
	remove_meta_box( 'postexcerpt', 'page', 'normal' );
}
add_action( 'add_meta_boxes', fn( $post_type, $post ) => 'page' === $post_type && $post instanceof WP_Post && forestas_hide_unseen_page_boxes( $post ), 100, 2 );

/**
 * Campi che si compilano senza effetto sul sito: autore e formato in «Modifica rapida» e di massa, l'ordine di una pagina,
 * la password di una slide (nella Home si vede lo stesso), il riassunto di una pagina con «Solo titolo». Nascosti con il
 * CSS e non tolti: il valore deve restare nel modulo, senza `post_author` WordPress mette come autore chi salva.
 */
function forestas_hide_unseen_fields(): void {
	$screen = get_current_screen();
	if ( current_user_can( 'manage_options' ) || ! $screen ) {
		return;
	}
	$hidden = [ '.inline-edit-row label:has([name="post_author"])', '.inline-edit-row label:has([name="post_format"])' ];
	$post   = $GLOBALS['post'] ?? null;
	if ( 'page' === $screen->post_type ) {
		array_push( $hidden, '.menu-order-label-wrapper', '#menu_order', '.inline-edit-row label:has([name="menu_order"])' );
		if ( $post instanceof WP_Post && ! forestas_page_is_in_search( $post ) ) {
			$hidden[] = 'body:has(#forestas-testata option[value="titolo"]:checked) #postexcerpt';
		}
	} elseif ( 'slide' === $screen->post_type ) {
		$password = '#visibility-radio-password';
		array_push( $hidden, $password, "{$password} + label", "{$password} + label + br", '.inline-edit-row label:has([name="post_password"])', '.inline-edit-row .inline-edit-or' );
	}
	echo '<style>' . implode( ', ', $hidden ) . ' { display: none !important; }</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- selettori fissi
}
foreach ( [ 'post.php', 'post-new.php', 'edit.php' ] as $forestas_screen ) {
	add_action( "admin_head-{$forestas_screen}", 'forestas_hide_unseen_fields' );
}
unset( $forestas_screen );

// «Priorità di traduzione» di WPML: serve a chi assegna le traduzioni a un servizio, sul sito non cambia niente
add_filter( 'quick_edit_show_taxonomy', fn( $show, $taxonomy ) => 'translation_priority' === $taxonomy && ! current_user_can( 'manage_options' ) ? false : $show, 10, 2 );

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

/** Menu della bacheca per chi non amministra il sito: niente «Strumenti», che per loro non ha sottovoci. */
function forestas_hide_editor_menus(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	remove_menu_page( 'tools.php' );
}
add_action( 'admin_menu', 'forestas_hide_editor_menus', 999 );

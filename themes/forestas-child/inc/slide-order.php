<?php
/**
 * Ordine delle slide dalla lista della dashboard (oc:9201, R11). La lista «Slide della home» si mostra nell'ordine della
 * home, con la colonna «Posizione nella home», e la redazione sposta le slide trascinando la riga dalla maniglia o con i
 * pulsanti «Sposta su» e «Sposta giù» (assets/js/slide-order.js, i pulsanti servono a chi usa la tastiera o un
 * telefono): l'ordine si salva subito. Le slide si numerano 1, 2, 3…, così dopo il primo riordino una slide nuova, che
 * ha 0, va in cima (le slide importate da Drupal partono da 0, e a parità di numero viene prima la più vecchia).
 *
 * Si ordina solo nella lista della lingua predefinita, ordinata per posizione: le traduzioni prendono lo stesso numero,
 * come fa WPML quando si salva l'originale (`sync_page_ordering`). Le slide che arrivano da Drupal riprendono l'ordine
 * di Drupal alla sincronizzazione successiva, dove è accesa, come gli altri campi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_SLIDE_ORDER_ACTION = 'forestas_slide_order';
const FORESTAS_SLIDE_ORDER_COLUMN = 'forestas_position';

/**
 * Lingua predefinita di WPML: quella in cui si ordinano le slide.
 */
function forestas_slide_default_language(): string {
	$lang = apply_filters( 'wpml_default_language', null );
	return is_string( $lang ) && '' !== $lang ? $lang : 'it';
}

/**
 * Slide di una lingua nell'ordine della home (numero d'ordine, poi la prima creata): tutte quelle fuori dal cestino,
 * bozze comprese, perché anche una bozza ha il suo posto quando la si pubblica.
 *
 * @return list<int>
 */
function forestas_slide_ids_in_order( string $lang ): array {
	$ids = get_posts(
		[
			'post_type'        => 'slide',
			'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private' ],
			'numberposts'      => -1,
			'orderby'          => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
			'fields'           => 'ids',
			'suppress_filters' => false,
			'lang'             => $lang,
		]
	);
	return array_map( 'intval', $ids );
}

/**
 * Ordine di tutte le slide dopo lo spostamento delle righe della lista: le righe ($shown, nell'ordine nuovo) tornano
 * nei posti che occupavano fra tutte le slide ($all), e le slide che la lista non mostra (un'altra pagina, un filtro)
 * restano dove sono. Null se le righe sono vuote, ripetute o non tutte fra le slide: la lista non corrisponde più.
 *
 * @param list<int> $all   Tutte le slide, nell'ordine di adesso.
 * @param list<int> $shown Le righe della lista, nell'ordine nuovo.
 * @return list<int>|null
 */
function forestas_slide_reorder( array $all, array $shown ): ?array {
	$shown = array_values( $shown );
	if ( ! $shown || count( array_unique( $shown ) ) !== count( $shown ) || array_diff( $shown, $all ) ) {
		return null;
	}
	$slots = array_keys( array_intersect( $all, $shown ) );
	foreach ( $slots as $index => $slot ) {
		$all[ $slot ] = $shown[ $index ];
	}
	return array_values( $all );
}

/**
 * Scrive l'ordine 1, 2, 3… sulle slide nell'ordine dato e sulle loro traduzioni. Scrive solo il numero, direttamente
 * nella tabella dei post: un salvataggio completo rifarebbe i controlli del riquadro sui campi obbligatori, una
 * revisione e la data di modifica di ogni slide.
 *
 * @param list<int> $ids
 */
function forestas_slide_save_order( array $ids ): void {
	global $wpdb;
	foreach ( array_values( $ids ) as $index => $id ) {
		$trid         = apply_filters( 'wpml_element_trid', null, $id, 'post_slide' );
		$translations = $trid ? (array) apply_filters( 'wpml_get_element_translations', null, $trid, 'post_slide' ) : [];
		$targets      = array_unique( array_merge( [ (int) $id ], array_map( fn( $translation ) => (int) $translation->element_id, array_values( $translations ) ) ) );
		foreach ( $targets as $target ) {
			if ( (int) get_post_field( 'menu_order', $target ) === $index + 1 ) {
				continue;
			}
			$wpdb->update( $wpdb->posts, [ 'menu_order' => $index + 1 ], [ 'ID' => $target ], [ '%d' ], [ '%d' ] );
			clean_post_cache( $target );
		}
	}
}

/**
 * Posizione nella home (1, 2, 3…) delle slide che la home mostra in una lingua: pubblicate e con «Mostra nello slider
 * della home» e una foto, come forestas_home_slide_posts(). Le altre non ci sono.
 *
 * @return array<int, int>
 */
function forestas_slide_home_positions( string $lang ): array {
	$ids = array_map( fn( WP_Post $post ) => $post->ID, forestas_home_slide_posts( $lang ) );
	return $ids ? array_combine( $ids, range( 1, count( $ids ) ) ) : [];
}

/**
 * Applica lo spostamento chiesto dalla lista: $shown sono le righe, nell'ordine nuovo, fra le slide della lingua
 * predefinita. Serve il permesso di modificare ogni slide, perché il numero cambia a tutte.
 *
 * @param list<int> $shown
 * @return array<int, array{order: int, position: int}>|WP_Error Numero d'ordine e posizione nella home (0 se non c'è)
 *                                                               di ogni slide della lingua predefinita.
 */
function forestas_slide_apply_order( array $shown ) {
	$lang = forestas_slide_default_language();
	$all  = forestas_slide_ids_in_order( $lang );
	foreach ( $all as $id ) {
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'forestas_slide_order_forbidden', forestas_testo( 'Non hai il permesso di modificare tutte le slide, quindi non puoi cambiarne l\'ordine.', 'You are not allowed to edit every slide, so you cannot change their order.' ) );
		}
	}
	$order = forestas_slide_reorder( $all, array_map( 'intval', $shown ) );
	if ( null === $order ) {
		return new WP_Error( 'forestas_slide_order_stale', forestas_testo( 'La lista non corrisponde più alle slide salvate: ricarica la pagina e riprova.', 'The list no longer matches the saved slides: reload the page and try again.' ) );
	}
	forestas_slide_save_order( $order );
	$positions = forestas_slide_home_positions( $lang );
	$result    = [];
	foreach ( $order as $index => $id ) {
		$result[ $id ] = [
			'order'    => $index + 1,
			'position' => $positions[ $id ] ?? 0,
		];
	}
	return $result;
}

/**
 * Testo della colonna «Posizione nella home»: «2 di 5», o perché la slide non è nella home.
 */
function forestas_slide_position_label( int $post_id, int $position, int $total ): string {
	if ( $position > 0 ) {
		/* translators: %1$d posizione, %2$d slide nella home */
		return sprintf( forestas_testo( '%1$d di %2$d', '%1$d of %2$d' ), $position, $total );
	}
	switch ( get_post_status( $post_id ) ) {
		case 'publish':
			if ( '1' === get_post_meta( $post_id, FORESTAS_META_SLIDE_VISIBLE, true ) && ! get_post_thumbnail_id( $post_id ) ) {
				return forestas_testo( 'Nessuna: manca la foto', 'None: the photo is missing' );
			}
			return forestas_testo( 'Nessuna: «Mostra nello slider della home» è spento', 'None: "Show in the home slider" is off' );
		case 'future':
			return forestas_testo( 'Nessuna: è programmata', 'None: it is scheduled' );
		case 'pending':
			return forestas_testo( 'Nessuna: è in attesa di revisione', 'None: it is pending review' );
		case 'private':
			return forestas_testo( 'Nessuna: è privata', 'None: it is private' );
		case 'trash':
			return forestas_testo( 'Nessuna: è nel cestino', 'None: it is in the trash' );
	}
	return forestas_testo( 'Nessuna: è in bozza', 'None: it is a draft' );
}

/**
 * Lingua della lista delle slide: quella scelta nella barra in alto, o la predefinita con «Tutte le lingue».
 */
function forestas_slide_list_language(): string {
	$lang = apply_filters( 'wpml_current_language', null );
	return is_string( $lang ) && '' !== $lang && 'all' !== $lang ? $lang : forestas_slide_default_language();
}

/**
 * Se nella lista delle slide si può cambiare l'ordine: «on»; «language» in una lista che non è nella lingua
 * predefinita; «sorted» con la lista ordinata per un'altra colonna; «off» nel cestino o senza il permesso di
 * modificare le slide degli altri.
 */
function forestas_slide_order_state(): string {
	$args = forestas_slide_list_args();
	$type = get_post_type_object( 'slide' );
	if ( ! $type || 'trash' === ( $args['post_status'] ?? '' ) || ! current_user_can( $type->cap->edit_others_posts ) || ! current_user_can( $type->cap->edit_published_posts ) ) {
		return 'off';
	}
	if ( forestas_slide_default_language() !== apply_filters( 'wpml_current_language', null ) ) {
		return 'language';
	}
	$orderby = sanitize_key( $args['orderby'] ?? 'menu_order' );
	$order   = strtolower( sanitize_key( $args['order'] ?? 'asc' ) );
	return 'menu_order' === $orderby && 'asc' === $order ? 'on' : 'sorted';
}

/**
 * Parametri della lista delle slide: quelli dell'indirizzo, o, nella riga che la «Modifica rapida» ridisegna con una
 * chiamata ajax, quelli della lista da cui parte la chiamata.
 *
 * @return array<string, string>
 */
function forestas_slide_list_args(): array {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura dei parametri della lista
	$args = wp_unslash( $_GET );
	if ( wp_doing_ajax() ) {
		$args = [];
		wp_parse_str( (string) wp_parse_url( (string) wp_get_referer(), PHP_URL_QUERY ), $args );
	}
	return array_map( fn( $value ) => is_string( $value ) ? $value : '', $args );
}

/**
 * Se la pagina è la lista delle slide.
 */
function forestas_slide_is_list_screen(): bool {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'edit-slide' === $screen->id;
}

// La lista delle slide parte nell'ordine della home, non per data. Con la lista filtrata per stato WordPress ordinerebbe
// per data di modifica: conta solo una colonna scelta da chi la guarda (parametro orderby)
add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		global $pagenow;
		if ( ! is_admin() || ! $query->is_main_query() || 'edit.php' !== $pagenow || 'slide' !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lettura dei parametri della lista
		$orderby = sanitize_key( wp_unslash( $_GET['orderby'] ?? 'menu_order' ) );
		$order   = 'desc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ?? 'asc' ) ) ) ? 'DESC' : 'ASC';
		// phpcs:enable
		if ( 'menu_order' === $orderby ) {
			$query->set( 'orderby', [ 'menu_order' => $order, 'ID' => $order ] );
		}
	}
);

add_filter(
	'manage_slide_posts_columns',
	function ( array $columns ): array {
		$label  = forestas_slide_in_language( forestas_slide_list_language(), fn() => forestas_testo( 'Posizione nella home', 'Home position' ) );
		$result = [];
		foreach ( $columns as $key => $name ) {
			$result[ $key ] = $name;
			if ( 'title' === $key ) {
				$result[ FORESTAS_SLIDE_ORDER_COLUMN ] = $label;
			}
		}
		return $result;
	}
);

// La colonna della posizione è quella dell'ordine di partenza della lista, al posto della data
add_filter(
	'manage_edit-slide_sortable_columns',
	function ( array $columns ): array {
		$texts = forestas_slide_in_language( forestas_slide_list_language(), fn() => [ forestas_testo( 'Posizione nella home', 'Home position' ), forestas_testo( 'Tabella ordinata per posizione nella home.', 'Table ordered by home position.' ) ] );
		$columns[ FORESTAS_SLIDE_ORDER_COLUMN ] = [ 'menu_order', false, $texts[0], $texts[1], 'asc' ];
		if ( isset( $columns['date'] ) && is_array( $columns['date'] ) ) {
			$columns['date'] = array_slice( $columns['date'], 0, 4 );
		}
		return $columns;
	}
);

add_action(
	'manage_slide_posts_custom_column',
	function ( string $column, int $post_id ) {
		if ( FORESTAS_SLIDE_ORDER_COLUMN !== $column ) {
			return;
		}
		// Le posizioni si leggono una volta per lingua: la colonna le chiede a ogni riga
		static $cache = [];
		$post_lang = apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $post_id, 'element_type' => 'post_slide' ] );
		$post_lang = is_string( $post_lang ) && '' !== $post_lang ? $post_lang : forestas_slide_default_language();
		$cache[ $post_lang ] ??= forestas_slide_home_positions( $post_lang );
		$positions = $cache[ $post_lang ];
		$enabled   = 'on' === forestas_slide_order_state();
		forestas_slide_in_language(
			forestas_slide_list_language(),
			function () use ( $post_id, $positions, $enabled ) {
				echo '<div class="forestas-slide-order">';
				if ( $enabled ) {
					printf( '<span class="forestas-slide-order__handle dashicons dashicons-menu" aria-hidden="true" title="%s"></span>', esc_attr( forestas_testo( 'Trascina per spostare la slide', 'Drag to move the slide' ) ) );
				}
				printf( '<span class="forestas-slide-order__position">%s</span>', esc_html( forestas_slide_position_label( $post_id, $positions[ $post_id ] ?? 0, count( $positions ) ) ) );
				if ( $enabled ) {
					$title = _draft_or_post_title( $post_id );
					printf(
						'<span class="forestas-slide-order__buttons"><button type="button" class="button button-small" data-forestas-move="up">%1$s<span class="screen-reader-text">: %3$s</span></button> <button type="button" class="button button-small" data-forestas-move="down">%2$s<span class="screen-reader-text">: %3$s</span></button></span>',
						esc_html( forestas_testo( 'Sposta su', 'Move up' ) ),
						esc_html( forestas_testo( 'Sposta giù', 'Move down' ) ),
						esc_html( $title )
					);
				}
				echo '</div>';
			}
		);
	},
	10,
	2
);

// Sopra la lista: come si spostano le slide, o perché qui non si può
add_action(
	'admin_notices',
	function () {
		if ( ! forestas_slide_is_list_screen() ) {
			return;
		}
		$state = forestas_slide_order_state();
		$html  = forestas_slide_in_language(
			forestas_slide_list_language(),
			function () use ( $state ) {
				if ( 'on' === $state ) {
					$text = esc_html( forestas_testo( 'Le slide sono nell\'ordine della home. Per spostarne una trascina la riga dalla maniglia, o usa «Sposta su» e «Sposta giù»: l\'ordine si salva subito. Le slide inglesi prendono l\'ordine da quelle italiane.', 'The slides are in the order of the home page. To move one, drag its row by the handle, or use "Move up" and "Move down": the order is saved at once. The English slides take the order from the Italian ones.' ) );
					if ( forestas_sincronizzazione_accesa() && forestas_slide_order_has_synced() ) {
						$text .= ' ' . esc_html( forestas_testo( 'Le slide che arrivano da Drupal riprendono l\'ordine di Drupal alla sincronizzazione successiva.', 'Slides that come from Drupal go back to the Drupal order at the next synchronisation.' ) );
					}
					return $text;
				}
				if ( 'language' === $state ) {
					return sprintf(
						/* translators: %s link alla lista nella lingua predefinita */
						esc_html( forestas_testo( 'L\'ordine delle slide si cambia nella %s: le slide inglesi lo prendono da lì.', 'The order of the slides is changed in the %s: the English slides take it from there.' ) ),
						'<a href="' . esc_url( add_query_arg( [ 'post_type' => 'slide', 'lang' => forestas_slide_default_language() ], admin_url( 'edit.php' ) ) ) . '">' . esc_html( forestas_testo( 'lista delle slide italiane', 'list of Italian slides' ) ) . '</a>'
					);
				}
				if ( 'sorted' === $state ) {
					return sprintf(
						/* translators: %s link alla lista nell'ordine della home */
						esc_html( forestas_testo( 'Per spostare le slide, %s.', 'To move the slides, %s.' ) ),
						'<a href="' . esc_url( remove_query_arg( [ 'orderby', 'order' ] ) ) . '">' . esc_html( forestas_testo( 'mostra la lista nell\'ordine della home', 'show the list in the order of the home page' ) ) . '</a>'
					);
				}
				return '';
			}
		);
		if ( '' !== $html ) {
			echo '<div class="notice notice-info"><p>' . $html . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pezzi passati da esc_html ed esc_url
		}
	}
);

/**
 * Se fra le slide della lingua predefinita ce n'è una arrivata da Drupal.
 */
function forestas_slide_order_has_synced(): bool {
	return (bool) get_posts(
		[
			'post_type'        => 'slide',
			'post_status'      => 'any',
			'numberposts'      => 1,
			'fields'           => 'ids',
			'meta_key'         => FORESTAS_META_NID,
			'suppress_filters' => false,
			'lang'             => forestas_slide_default_language(),
		]
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		if ( 'edit.php' !== $hook || ! forestas_slide_is_list_screen() || 'on' !== forestas_slide_order_state() ) {
			return;
		}
		wp_enqueue_script( 'forestas-slide-order', get_stylesheet_directory_uri() . '/assets/js/slide-order.js', [ 'jquery', 'jquery-ui-sortable', 'wp-a11y' ], forestas_versione(), true );
		$data = forestas_slide_in_language(
			forestas_slide_list_language(),
			fn() => [
				'action' => FORESTAS_SLIDE_ORDER_ACTION,
				'nonce'  => wp_create_nonce( FORESTAS_SLIDE_ORDER_ACTION ),
				'texts'  => [
					/* translators: %1$s titolo della slide, %2$d posizione nella lista, %3$d righe della lista */
					'saved'   => forestas_testo( 'Ordine salvato: «%1$s» è %2$d di %3$d nella lista.', 'Order saved: "%1$s" is %2$d of %3$d in the list.' ),
					/* translators: %s motivo */
					'failed'  => forestas_testo( 'L\'ordine non è stato salvato e la lista è tornata com\'era. %s', 'The order was not saved and the list is back as it was. %s' ),
					'error'   => forestas_testo( 'Errore di collegamento: riprova.', 'Connection error: try again.' ),
					'editing' => forestas_testo( 'Chiudi la «Modifica rapida» per spostare le slide.', 'Close "Quick Edit" to move the slides.' ),
					'expired' => forestas_testo( 'La pagina è aperta da troppo tempo: ricaricala e riprova.', 'This page has been open for too long: reload it and try again.' ),
				],
			]
		);
		wp_add_inline_script( 'forestas-slide-order', 'window.forestasSlideOrder = ' . wp_json_encode( $data ) . ';', 'before' );
		// Maniglia e pulsanti: il grigio del pannello (#50575e) fa 7:1 sul bianco; il segnaposto della riga trascinata ha
		// il bordo tratteggiato dei menu di WordPress
		wp_add_inline_style( 'common', '.column-forestas_position{width:18em}.forestas-slide-order{display:flex;flex-wrap:wrap;align-items:center;gap:.5em}.forestas-slide-order__handle{cursor:move;color:#50575e}.forestas-slide-order__buttons{display:flex;gap:.25em}.forestas-slide-order [aria-disabled="true"],.forestas-slide-order--locked .forestas-slide-order__handle{opacity:.5;cursor:default}.forestas-slide-order-placeholder td{border:1px dashed #a7aaad;height:3em}.ui-sortable-helper{background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.2)}' );
	}
);

// Salvataggio dalla lista: le righe nell'ordine nuovo; risponde con numero d'ordine e testo della posizione di ogni slide
add_action(
	'wp_ajax_' . FORESTAS_SLIDE_ORDER_ACTION,
	function () {
		check_ajax_referer( FORESTAS_SLIDE_ORDER_ACTION );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : [];
		forestas_slide_in_language(
			forestas_slide_default_language(),
			function () use ( $ids ) {
				$result = forestas_slide_apply_order( $ids );
				if ( is_wp_error( $result ) ) {
					wp_send_json_error( [ 'message' => $result->get_error_message() ], 'forestas_slide_order_forbidden' === $result->get_error_code() ? 403 : 409 );
				}
				$total = count( array_filter( array_column( $result, 'position' ) ) );
				$rows  = [];
				foreach ( $result as $id => $row ) {
					$rows[ $id ] = [
						'order' => $row['order'],
						'label' => forestas_slide_position_label( $id, $row['position'], $total ),
					];
				}
				wp_send_json_success( [ 'rows' => $rows ] );
			}
		);
	}
);

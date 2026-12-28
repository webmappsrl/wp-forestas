<?php
/**
 * Riquadro «Accordion» nell'editor di news, eventi, «Da sapere» e pagine di testo (oc:9197): gruppi di voci con titolo e testo,
 * che si aggiungono, si tolgono e si riordinano (assets/js/accordion-admin.js). I campi del modulo hanno il nome e la forma dei
 * meta: è da lì che WordPress riempie l'anteprima (wp_autosave_post_revisioned_meta_fields()).
 * In una traduzione il riquadro è in sola lettura: i testi si traducono con WPML, ordine e voci sono quelli italiani.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_ACCORDION_NONCE = 'forestas_accordion';

add_action(
	'add_meta_boxes',
	function ( string $post_type, $post ) {
		if ( $post instanceof WP_Post && forestas_accordion_supports( $post ) ) {
			add_meta_box( 'forestas-accordion', 'Accordion', 'forestas_accordion_box', $post_type, 'normal', 'high' );
		}
	},
	10,
	2
);

/** Aiuti del riquadro, per campo: li leggono la redazione sotto il campo e lo screen reader con aria-describedby. */
function forestas_accordion_help( string $field ): string {
	return match ( $field ) {
		'intro'    => forestas_testo(
			'Domande e risposte, o altri testi lunghi divisi in voci: sul sito si vedono i titoli, e chi legge apre le voci che gli interessano. Una voce esce quando ha sia il titolo sia il testo.',
			'Questions and answers, or other long texts split into items: the site shows the titles, and readers open the items they want. An item is published once it has both a title and a text.'
		),
		'excerpt'  => forestas_testo(
			'Se il testo della pagina è vuoto, compila il Riassunto: si legge sotto il titolo ed è la descrizione per Google.',
			'If the page text is empty, fill in the Excerpt: it is shown under the title and is the description for Google.'
		),
		'translate' => forestas_testo(
			'Per l\'inglese: salva, poi traduci con WPML come il resto del contenuto. Se sposti o togli una voce o un gruppo, in inglese succede lo stesso. Una voce nuova esce in inglese quando è tradotta.',
			'For the other language: save, then translate with WPML like the rest of the content. Moving or removing an item or a group does the same in the translation. A new item appears there once it is translated.'
		),
		'sync'     => forestas_testo(
			'L\'aggiornamento automatico dal vecchio sito non tocca gli accordion: quello che scrivi qui resta.',
			'The automatic update from the old site does not touch accordions: what you write here stays.'
		),
		'groups'   => forestas_testo(
			'Un gruppo basta quasi sempre. Aggiungine altri per dividere le voci per tema, ad esempio «Prima di partire» e «Sul sentiero», o per averne alcune sopra e altre sotto la descrizione. Una voce passa da un gruppo all\'altro trascinandola o con le frecce.',
			'One group is almost always enough. Add more to split the items by topic, for example "Before you go" and "On the trail", or to have some above and some below the description. Drag an item, or use its arrows, to move it to another group.'
		),
		'title'    => forestas_testo(
			'Facoltativo: il titolo sopra le voci di questo gruppo. Esempio: «Domande frequenti».',
			'Optional: the heading above the items in this group. Example: "Frequently asked questions".'
		),
		'position' => forestas_testo(
			'Sotto: chi legge trova prima la descrizione e poi le voci. Sopra: le voci sono la prima cosa della pagina, e la descrizione le segue.',
			'Below: readers find the description first, then the items. Above: the items come first on the page, followed by the description.'
		),
		'item_title' => forestas_testo(
			'Titolo della voce: breve e chiaro anche da solo, perché è l\'unica cosa che si vede a voce chiusa. Esempio: «Posso portare il cane?».',
			'Item title: short, and clear on its own, because it is all readers see while the item is closed. Example: "Can I bring my dog?".'
		),
		'item_text' => forestas_testo(
			'Testo della voce: grassetto, corsivo, elenchi e link. Foto e documenti vanno nei riquadri Galleria e Allegati: qui non escono, come titoli e tabelle incollati, di cui resta solo il testo.',
			'Item text: bold, italics, lists and links. Photos and documents go in the Gallery and Attachments boxes: here they are removed, and pasted headings and tables keep only their text.'
		),
		default    => '',
	};
}

/** Riga di aiuto con l'id che i campi citano in aria-describedby; $suffix distingue quelle ripetute in ogni gruppo. */
function forestas_accordion_help_html( string $field, string $suffix = '' ): string {
	return sprintf( '<p class="description" id="forestas-accordion-%1$s-help%2$s">%3$s</p>', esc_attr( $field ), esc_attr( '' === $suffix ? '' : "-{$suffix}" ), esc_html( forestas_accordion_help( $field ) ) );
}

/** Indirizzo diretto di una voce (R20), vuoto se il contenuto non è ancora sul sito. */
function forestas_accordion_item_url( WP_Post $post, string $id ): string {
	return 'publish' === $post->post_status ? get_permalink( $post ) . '#voce-' . $id : '';
}

/** Pulsante con icona; il nome dell'oggetto a cui si riferisce lo scrive lo script in `.forestas-accordion-name`. */
function forestas_accordion_button_html( string $class, string $icon, string $label, string $extra = '' ): string {
	return sprintf(
		'<button type="button" class="button %1$s"%4$s><span class="dashicons dashicons-%2$s" aria-hidden="true"></span><span class="screen-reader-text">%3$s <span class="forestas-accordion-name"></span></span></button>',
		$class,
		$icon,
		esc_html( $label ),
		$extra . ' title="' . esc_attr( $label ) . '"'
	);
}

/**
 * Una voce del riquadro, chiusa. Il testo sta in una textarea semplice: l'editor lo crea lo script quando la voce si apre.
 * Con id «__id__» è il modello delle voci nuove.
 *
 * @param array{title: string, text: string} $item
 */
function forestas_accordion_item_html( string $id, array $item, string $url, string $group_id ): string {
	$name       = FORESTAS_ACCORDION_ITEMS . "[{$id}]";
	$incomplete = '' === $item['title'] || '' === $item['text'];
	return '<li class="forestas-accordion-item' . ( $incomplete ? ' is-incomplete' : '' ) . '" data-id="' . esc_attr( $id ) . '">'
		. '<div class="forestas-accordion-item__head"><span class="forestas-accordion-item__handle dashicons dashicons-menu" aria-hidden="true"></span>'
		. sprintf(
			'<button type="button" class="forestas-accordion-item__toggle" aria-expanded="false" aria-controls="forestas-accordion-%1$s"><span class="forestas-accordion-item__label">%2$s</span><span class="forestas-accordion-item__warning">%3$s</span></button>',
			esc_attr( $id ),
			esc_html( '' !== $item['title'] ? $item['title'] : forestas_testo( '(senza titolo)', '(no title)' ) ),
			esc_html( forestas_testo( 'Incompleta: non esce sul sito', 'Incomplete: not on the site' ) )
		)
		. forestas_accordion_button_html( 'forestas-accordion-item__up', 'arrow-up-alt2', forestas_testo( 'Sposta su', 'Move up' ) )
		. forestas_accordion_button_html( 'forestas-accordion-item__down', 'arrow-down-alt2', forestas_testo( 'Sposta giù', 'Move down' ) )
		. ( '' === $url ? '' : forestas_accordion_button_html( 'forestas-accordion-item__copy', 'admin-links', forestas_testo( 'Copia link', 'Copy link' ), ' data-url="' . esc_url( $url ) . '"' ) )
		. forestas_accordion_button_html( 'forestas-accordion-item__remove', 'trash', forestas_testo( 'Togli', 'Remove' ) )
		// Il gruppo della voce: lo script cambia il nome del campo quando la voce passa a un altro
		. sprintf( '<input type="hidden" class="forestas-accordion-item__group" name="%s[%s][items][]" value="%s">', esc_attr( FORESTAS_ACCORDION_LAYOUT ), esc_attr( $group_id ), esc_attr( $id ) )
		. '</div>'
		. sprintf(
			'<div class="forestas-accordion-item__body" id="forestas-accordion-%1$s" hidden><p><label for="forestas-accordion-%1$s-title"><strong>%2$s</strong></label><br><input type="text" class="widefat forestas-accordion-item__title" id="forestas-accordion-%1$s-title" name="%3$s[title]" value="%4$s" aria-describedby="forestas-accordion-item_title-help"></p>'
			. '<label for="forestas_accordion_%1$s_text"><strong>%5$s</strong></label><textarea class="widefat forestas-accordion-item__text" id="forestas_accordion_%1$s_text" name="%3$s[text]" rows="8" aria-describedby="forestas-accordion-item_text-help">%6$s</textarea></div>',
			esc_attr( $id ),
			esc_html( forestas_testo( 'Titolo della voce', 'Item title' ) ),
			esc_attr( $name ),
			esc_attr( $item['title'] ),
			esc_html( forestas_testo( 'Testo della voce', 'Item text' ) ),
			esc_textarea( $item['text'] )
		)
		. '</li>';
}

/**
 * Un gruppo del riquadro, con le sue voci. Con id «__gid__» è il modello dei gruppi nuovi.
 *
 * @param array{title: string, position: string, items: array<string, array{title: string, text: string}>} $group
 */
function forestas_accordion_group_html( string $id, array $group, WP_Post $post ): string {
	$items = '';
	foreach ( $group['items'] as $item_id => $item ) {
		$items .= forestas_accordion_item_html( $item_id, $item, forestas_accordion_item_url( $post, $item_id ), $id );
	}
	$key = esc_attr( $id );
	return '<section class="forestas-accordion-group" data-id="' . $key . '" aria-labelledby="forestas-accordion-heading-' . $key . '"><div class="forestas-accordion-group__head"><h3 id="forestas-accordion-heading-' . $key . '"></h3>'
		. forestas_accordion_button_html( 'forestas-accordion-group__up', 'arrow-up-alt2', forestas_testo( 'Sposta su il gruppo', 'Move group up' ) )
		. forestas_accordion_button_html( 'forestas-accordion-group__down', 'arrow-down-alt2', forestas_testo( 'Sposta giù il gruppo', 'Move group down' ) )
		. forestas_accordion_button_html( 'forestas-accordion-group__remove', 'trash', forestas_testo( 'Togli il gruppo', 'Remove group' ) )
		. '</div>'
		// Fuori dalla testata, che con un gruppo solo non si vede
		. '<p class="forestas-accordion-group__warning">' . esc_html( forestas_testo( 'Gruppo senza voci complete: non esce sul sito', 'Group with no complete items: not on the site' ) ) . '</p>'
		. sprintf(
			'<p><label for="forestas-accordion-title-%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat forestas-accordion-group__title" id="forestas-accordion-title-%1$s" name="%3$s[%1$s]" value="%4$s" aria-describedby="forestas-accordion-title-help-%1$s"></p>%5$s',
			$key,
			esc_html( forestas_testo( 'Titolo del gruppo', 'Group title' ) ),
			esc_attr( FORESTAS_ACCORDION_TITLES ),
			esc_attr( $group['title'] ),
			forestas_accordion_help_html( 'title', $id )
		)
		. sprintf(
			'<p><label for="forestas-accordion-position-%1$s"><strong>%2$s</strong></label><br><select id="forestas-accordion-position-%1$s" name="%3$s[%1$s][position]" aria-describedby="forestas-accordion-position-help-%1$s"><option value="">%4$s</option><option value="before"%5$s>%6$s</option></select></p>%7$s',
			$key,
			esc_html( forestas_testo( 'Posizione', 'Position' ) ),
			esc_attr( FORESTAS_ACCORDION_LAYOUT ),
			esc_html( forestas_testo( 'Sotto la descrizione', 'Below the description' ) ),
			selected( $group['position'], 'before', false ),
			esc_html( forestas_testo( 'Sopra la descrizione', 'Above the description' ) ),
			forestas_accordion_help_html( 'position', $id )
		)
		. '<ul class="forestas-accordion-items">' . $items . '</ul><p><button type="button" class="button button-secondary forestas-accordion-add">'
		. esc_html( forestas_testo( 'Aggiungi voce', 'Add item' ) ) . '<span class="screen-reader-text"> <span class="forestas-accordion-name"></span></span></button></p></section>';
}

/**
 * Contenuto da cui è tradotto quello aperto nell'editor, o il suo stesso id. Una traduzione nuova aperta dal selettore di
 * lingua è ancora una bozza non collegata: di cosa è traduzione lo dice l'indirizzo. Senza, il riquadro sarebbe
 * modificabile e al salvataggio, quando WPML l'ha collegata, le voci scritte andrebbero perse.
 */
function forestas_accordion_box_original( WP_Post $post ): int {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- sola lettura, per scegliere cosa mostrare
	if ( 'auto-draft' === $post->post_status && ! empty( $_GET['trid'] ) && ! empty( $_GET['source_lang'] ) && class_exists( 'SitePress' ) ) {
		$original = (int) SitePress::get_original_element_id_by_trid( absint( $_GET['trid'] ) );
		// phpcs:enable
		if ( $original && get_post( $original ) ) {
			return $original;
		}
	}
	return forestas_accordion_original_id( $post->ID );
}

/** Riquadro di una traduzione: i gruppi dell'originale nel suo ordine, con i testi tradotti o l'avviso che mancano. */
function forestas_accordion_readonly_html( WP_Post $post, int $original ): string {
	$items    = forestas_accordion_sanitize_items( get_post_meta( $post->ID, FORESTAS_ACCORDION_ITEMS, true ) );
	$titles   = forestas_accordion_sanitize_titles( get_post_meta( $post->ID, FORESTAS_ACCORDION_TITLES, true ) );
	$language = sanitize_key( wp_unslash( $_GET['lang'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura
	if ( 'auto-draft' !== $post->post_status || '' === $language ) {
		$language = (string) apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $post->ID, 'element_type' => 'post_' . $post->post_type ] );
	}
	$link    = (string) apply_filters( 'wpml_get_link_to_edit_translation', '', $original, $language );
	$missing = fn( string $text ): string => '<em>' . esc_html( forestas_testo( 'Da tradurre:', 'To be translated:' ) . ' ' . $text ) . '</em>';
	$html    = '';
	foreach ( forestas_accordion_get( $original ) as $id => $group ) {
		if ( '' !== $group['title'] ) {
			$html .= '<p><strong>' . ( isset( $titles[ $id ] ) ? esc_html( $titles[ $id ] ) : $missing( $group['title'] ) ) . '</strong></p>';
		}
		$html .= '<ol class="forestas-accordion-readonly">';
		foreach ( $group['items'] as $item_id => $item ) {
			$own   = $items[ $item_id ] ?? [ 'title' => '', 'text' => '' ];
			$html .= '<li>' . ( '' !== $own['title'] && '' !== $own['text'] ? '<details><summary>' . esc_html( $own['title'] ) . '</summary>' . wpautop( $own['text'] ) . '</details>' : $missing( $item['title'] ) ) . '</li>';
		}
		$html .= '</ol>';
	}
	return '<p>' . esc_html( forestas_testo( 'Questo contenuto è una traduzione: gli accordion si traducono con WPML, mentre gruppi, ordine e voci si cambiano nell\'originale.', 'This content is a translation: accordions are translated with WPML, while their groups, order and items are changed in the original.' ) ) . '</p>'
		. ( '' === $html ? '<p>' . esc_html( forestas_testo( 'L\'originale non ha accordion.', 'The original has no accordions.' ) ) . '</p>' : $html )
		. ( '' === $link ? '' : '<p><a class="button" href="' . esc_url( $link ) . '">' . esc_html( forestas_testo( 'Traduci con WPML', 'Translate with WPML' ) ) . '</a></p>' );
}

function forestas_accordion_box( WP_Post $post ): void {
	$original = forestas_accordion_box_original( $post );
	if ( $original !== $post->ID ) {
		echo forestas_accordion_readonly_html( $post, $original ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
		return;
	}
	$empty_group = [ 'title' => '', 'position' => '', 'items' => [] ];
	$groups      = '';
	foreach ( forestas_accordion_saved_groups( $post->ID ) ?: [ FORESTAS_ACCORDION_DEFAULT_GROUP => $empty_group ] as $id => $group ) {
		$groups .= forestas_accordion_group_html( $id, $group, $post );
	}
	$synced = forestas_sincronizzazione_accesa() && ( get_post_meta( $post->ID, FORESTAS_META_PAGINA, true ) || get_post_meta( $post->ID, FORESTAS_META_NID, true ) );
	$texts  = [
		'untitled'      => forestas_testo( '(senza titolo)', '(no title)' ),
		'group'         => forestas_testo( 'Gruppo %s', 'Group %s' ),
		'confirm'       => forestas_testo( 'Togliere questa voce con il suo testo?', 'Remove this item and its text?' ),
		'confirm_group' => forestas_testo( 'Togliere questo gruppo con tutte le sue voci?', 'Remove this group and all its items?' ),
		'added'         => forestas_testo( 'Voce aggiunta', 'Item added' ),
		'group_added'   => forestas_testo( 'Gruppo aggiunto', 'Group added' ),
		'removed'       => forestas_testo( 'Voce tolta', 'Item removed' ),
		'group_removed' => forestas_testo( 'Gruppo tolto', 'Group removed' ),
		/* translators: 1: posizione, 2: numero di voci, 3: nome del gruppo */
		'moved'         => forestas_testo( 'Voce spostata: posizione %1$s di %2$s, %3$s', 'Item moved: position %1$s of %2$s, %3$s' ),
		/* translators: 1: posizione, 2: numero di gruppi */
		'group_moved'   => forestas_testo( 'Gruppo spostato: posizione %1$s di %2$s', 'Group moved: position %1$s of %2$s' ),
		'copied'        => forestas_testo( 'Link copiato', 'Link copied' ),
		'copy_this'     => forestas_testo( 'Copia questo link:', 'Copy this link:' ),
	];
	wp_nonce_field( FORESTAS_ACCORDION_NONCE, FORESTAS_ACCORDION_NONCE );
	printf( '<div class="forestas-accordion-box" data-texts="%s">', esc_attr( (string) wp_json_encode( $texts ) ) );
	foreach ( [ 'intro', 'item_title', 'item_text', 'excerpt', 'translate', ...( $synced ? [ 'sync' ] : [] ) ] as $field ) {
		$help = forestas_accordion_help_html( $field );
		// Con «Solo titolo centrato» una pagina non ha il Riassunto: la riga sparisce con il campo (CSS di editor-guide.php)
		echo 'excerpt' === $field ? '<div class="forestas-place-page">' . $help . '</div>' : $help; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
	}
	// Il campo vuoto prima delle voci fa arrivare il meta anche quando sono state tolte tutte: senza, l'anteprima
	// mostrerebbe ancora quelle di prima. Con almeno una voce PHP lo sostituisce con l'elenco
	printf(
		'<input type="hidden" name="%1$s" value=""><div class="forestas-accordion-groups">%2$s</div><template data-model="item">%3$s</template><template data-model="group">%4$s</template><p><button type="button" class="button button-secondary forestas-accordion-add-group" aria-describedby="forestas-accordion-groups-help">%5$s</button></p>%6$s</div><input type="hidden" name="wpf_accordion_sent" value="1">',
		esc_attr( FORESTAS_ACCORDION_ITEMS ),
		$groups, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapato in forestas_accordion_group_html()
		forestas_accordion_item_html( '__id__', [ 'title' => '', 'text' => '' ], '', '__gid__' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- come sopra
		forestas_accordion_group_html( '__gid__', $empty_group, $post ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- come sopra
		esc_html( forestas_testo( 'Aggiungi gruppo', 'Add group' ) ),
		forestas_accordion_help_html( 'groups' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
	);
}

/**
 * Salva il riquadro del contenuto aperto nell'editor. `wpf_accordion_sent` è l'ultimo campo del modulo: se manca, il modulo
 * è arrivato a metà (limiti di PHP) e non si tocca nulla. Su una traduzione non si scrive mai (R14).
 */
function forestas_accordion_save( int $post_id ): void {
	if ( ! isset( $_POST[ FORESTAS_ACCORDION_NONCE ] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_ACCORDION_NONCE ] ) ), FORESTAS_ACCORDION_NONCE )
		|| empty( $_POST['wpf_accordion_sent'] )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| ! forestas_is_submitted_post( $post_id )
		|| ! current_user_can( 'edit_post', $post_id )
		|| forestas_accordion_is_translation( $post_id ) ) {
		return;
	}
	$sent = fn( string $key ) => wp_unslash( $_POST[ $key ] ?? [] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce sopra, valori ripuliti da forestas_accordion_build()
	// Un gruppo senza titolo e senza voci non si salva
	$groups = array_filter( forestas_accordion_build( $sent( FORESTAS_ACCORDION_ITEMS ), $sent( FORESTAS_ACCORDION_TITLES ), $sent( FORESTAS_ACCORDION_LAYOUT ) ), fn( array $group ): bool => '' !== $group['title'] || $group['items'] );
	$values = [
		FORESTAS_ACCORDION_ITEMS  => array_merge( [], ...array_column( $groups, 'items' ) ),
		FORESTAS_ACCORDION_TITLES => array_filter( array_map( fn( array $group ): string => $group['title'], $groups ), fn( string $title ): bool => '' !== $title ),
		FORESTAS_ACCORDION_LAYOUT => array_map( fn( array $group ): array => [ 'position' => $group['position'], 'items' => array_keys( $group['items'] ) ], $groups ),
	];
	foreach ( $values as $key => $value ) {
		$value ? update_post_meta( $post_id, $key, wp_slash( $value ) ) : delete_post_meta( $post_id, $key );
	}
}
foreach ( FORESTAS_ACCORDION_TYPES as $forestas_type ) {
	add_action( "save_post_{$forestas_type}", 'forestas_accordion_save' );
}
unset( $forestas_type );

/**
 * Gli script per gli editor delle voci, che nascono nel browser. wp_enqueue_editor() mette lo stile dei tasti nella testata,
 * dove poi TinyMCE aggiunge il suo: l'ultimo vince, e i tasti accesi di ogni editor della schermata restano bianchi su
 * bianco. Fuori dalla testata lo stampa wp_editor() accanto al primo editor, o il fondo della pagina se non ce n'è uno.
 */
function forestas_accordion_load_editor(): void {
	wp_enqueue_editor();
	wp_dequeue_style( 'editor-buttons' );
	add_action( 'admin_footer', fn() => wp_print_styles( 'editor-buttons' ) );
}

add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		$post = get_post();
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || ! $post || ! forestas_accordion_supports( $post ) ) {
			return;
		}
		$base = get_stylesheet_directory_uri() . '/assets/';
		forestas_accordion_load_editor();
		wp_enqueue_style( 'forestas-accordion-admin', $base . 'css/accordion-admin.css', [], forestas_versione() );
		wp_enqueue_script( 'forestas-accordion-admin', $base . 'js/accordion-admin.js', [ 'jquery', 'jquery-ui-sortable', 'wp-a11y', 'forestas-unsaved-changes' ], forestas_versione(), true );
	}
);

/**
 * Prima di un'anteprima toglie la copia automatica precedente dello stesso utente, che l'invio sta per riscrivere: se ne
 * trova una e titolo, testo e riassunto non sono cambiati, wp_create_post_autosave() la cancella e non ne crea un'altra, e
 * la seconda anteprima mostrerebbe gli accordion pubblicati al posto di quelli appena scritti.
 */
function forestas_accordion_reset_preview(): void {
	$post_id = absint( $_POST['post_ID'] ?? 0 );
	if ( ! $post_id || 'dopreview' !== ( $_POST['wp-preview'] ?? '' ) || empty( $_POST['wpf_accordion_sent'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'update-post_' . $post_id )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$autosave = wp_get_post_autosave( $post_id, get_current_user_id() );
	if ( $autosave ) {
		wp_delete_post_revision( $autosave->ID );
	}
}
add_action( 'load-post.php', 'forestas_accordion_reset_preview' );

/**
 * WordPress riusa la stessa copia automatica anche dopo un salvataggio, ma il salvataggio automatico periodico non invia il
 * riquadro: la copia terrebbe gli accordion di allora e ripristinarla cancellerebbe quelli salvati dopo. Se la copia è più
 * vecchia del contenuto li riprende da lì; se è più recente può avere voci viste solo in anteprima, e resta com'è.
 *
 * @param array<string, mixed> $autosave
 */
function forestas_accordion_refresh_autosave( array $autosave, bool $is_update = false ): void {
	$sent = $_POST['data']['wp_autosave'] ?? $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- controllato da WordPress prima di questo hook; si guarda solo se il campo c'è
	$copy = get_post( $autosave['ID'] );
	$post = $copy ? get_post( $copy->post_parent ) : null;
	if ( ! $is_update || isset( $sent[ FORESTAS_ACCORDION_ITEMS ] ) || ! $post || ! forestas_accordion_supports( $post ) || $copy->post_modified_gmt > $post->post_modified_gmt ) {
		return;
	}
	foreach ( [ FORESTAS_ACCORDION_ITEMS, FORESTAS_ACCORDION_TITLES, FORESTAS_ACCORDION_LAYOUT ] as $key ) {
		// Le funzioni *_post_meta() scriverebbero sul contenuto invece che sulla copia
		$value = get_metadata( 'post', $post->ID, $key, true );
		delete_metadata( 'post', $copy->ID, $key );
		if ( $value ) {
			add_metadata( 'post', $copy->ID, $key, wp_slash( $value ) );
		}
	}
}
add_action( 'wp_creating_autosave', 'forestas_accordion_refresh_autosave', 10, 2 );

/** Accordion di una revisione come testo, una voce dopo l'altra, per il confronto fra revisioni. */
function forestas_accordion_revision_text( WP_Post $revision ): string {
	// get_metadata() e non get_post_meta(): legge la revisione così com'è, senza i filtri dell'anteprima
	$groups = forestas_accordion_build( ...array_map( fn( string $key ) => get_metadata( 'post', $revision->ID, $key, true ), [ FORESTAS_ACCORDION_ITEMS, FORESTAS_ACCORDION_TITLES, FORESTAS_ACCORDION_LAYOUT ] ) );
	$lines  = [];
	foreach ( $groups as $group ) {
		// Il riquadro mai compilato manda un gruppo vuoto, che la copia dell'anteprima conserva: non è un contenuto
		if ( '' === $group['title'] && ! $group['items'] ) {
			continue;
		}
		$lines[] = forestas_testo( 'Gruppo:', 'Group:' ) . ' ' . ( '' === $group['title'] ? forestas_testo( '(senza titolo)', '(no title)' ) : $group['title'] )
			. ( 'before' === $group['position'] ? ', ' . forestas_testo( 'sopra la descrizione', 'above the description' ) : ', ' . forestas_testo( 'sotto la descrizione', 'below the description' ) );
		foreach ( $group['items'] as $item ) {
			$lines[] = '■ ' . $item['title'] . "\n" . $item['text'];
		}
	}
	return implode( "\n\n", $lines );
}

/**
 * Riga «Accordion» nella schermata delle revisioni. Non con `_wp_post_revision_fields`, che si aspetta un testo per ogni
 * meta: le voci sono un elenco.
 *
 * @param array<int, array{id: string, name: string, diff: string}> $fields
 * @param WP_Post|false $from
 * @param WP_Post       $to
 */
function forestas_accordion_revision_diff( array $fields, $from, $to ): array {
	$diff = wp_text_diff( $from instanceof WP_Post ? forestas_accordion_revision_text( $from ) : '', forestas_accordion_revision_text( $to ), [ 'show_split_view' => true ] );
	if ( $diff ) {
		$fields[] = [ 'id' => 'forestas_accordion', 'name' => 'Accordion', 'diff' => $diff ];
	}
	return $fields;
}
add_filter( 'wp_get_revision_ui_diff', 'forestas_accordion_revision_diff', 10, 3 );

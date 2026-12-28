<?php
/**
 * Testo guida sotto l'editor di news, eventi e «Da sapere» (oc:9212, richiesta della redazione del cliente): cinque
 * consigli per chi scrive poco e non conosce WordPress. Non sulle traduzioni, che si scrivono in WPML: lì direbbe di
 * scrivere in italiano nella pagina inglese. Per questo il testo è solo in italiano.
 *
 * Più giù, sotto foto e riassunto, dove si vedono sul sito.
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

/** Vero se la pagina, con la sua foto, esce nei risultati della ricerca. Una pagina nuova ci entrerà. */
function forestas_page_is_in_search( WP_Post $page ): bool {
	return 'auto-draft' === $page->post_status || forestas_search_includes_page( $page->ID );
}

/**
 * Dove si vede la foto (`image`) o il riassunto (`excerpt`) di un contenuto: chi li compila e non li trova nella pagina
 * pensa a un guasto. In una pagina dipende dalla testata scelta: ci sono le due righe, e il CSS mostra quella giusta.
 * La foto è anche l'anteprima dei link condivisi (`og:image` di Impreza), pure dove nella pagina non c'è. Il riassunto si legge
 * solo sotto il titolo: la card della ricerca non lo mostra, e chi non amministra il sito altrove non ha il campo.
 */
function forestas_field_place_help( WP_Post $post, string $field ): string {
	$is_image = 'image' === $field;
	if ( 'page' !== $post->post_type ) {
		if ( ! in_array( $post->post_type, FORESTAS_EDITOR_GUIDE_TYPES, true ) ) {
			return '';
		}
		return esc_html(
			$is_image
				? forestas_testo( 'Si vede in cima alla pagina, nelle card e quando si condivide il link.', 'Shown at the top of the page, in the cards and when the link is shared.' )
				: forestas_testo( 'Si legge sotto il titolo.', 'Shown under the title.' )
		);
	}
	if ( $is_image ) {
		$and       = forestas_testo( ' e ', ' and ' );
		$elsewhere = array_filter( [ forestas_page_is_in_search( $post ) ? forestas_testo( 'nei risultati della ricerca', 'in the search results' ) : '', forestas_testo( 'quando si condivide il link', 'when the link is shared' ) ] );
		$places    = [ forestas_testo( 'Si vede in cima alla pagina', 'Shown at the top of the page' ), ...array_values( $elsewhere ) ];
		$last      = array_pop( $places );
		$shown     = implode( ', ', $places ) . $and . $last . '.';
		$not_shown = sprintf( forestas_testo( 'nella pagina non si vede: esce %s.', 'it is not shown in the page, but %s.' ), implode( $and, $elsewhere ) );
	} else {
		$shown     = forestas_testo( 'Si legge sotto il titolo.', 'Shown under the title.' );
		$not_shown = forestas_testo( 'nella pagina non si legge.', 'it is not shown in the page.' );
	}
	if ( ! forestas_page_has_header( $post->ID ) ) {
		return esc_html( ucfirst( $not_shown ) );
	}
	return sprintf(
		'<span class="forestas-place-page">%1$s</span><span class="forestas-place-title-only">%2$s</span>',
		esc_html( $shown ),
		esc_html( forestas_testo( 'Con «Solo titolo centrato» ', 'With "Solo titolo centrato" ' ) . $not_shown )
	);
}

function forestas_image_place_help( string $content, $post_id ): string {
	$post = get_post( (int) $post_id );
	$help = $post ? forestas_field_place_help( $post, 'image' ) : '';
	if ( '' === $help ) {
		return $content;
	}
	// Con l'immagine già scelta il link ha la descrizione di WordPress («Fai clic sull'immagine…»), che resta prima
	$content = preg_match( '/id="set-post-thumbnail"[^>]*aria-describedby="/', $content )
		? (string) preg_replace( '/(id="set-post-thumbnail"[^>]*aria-describedby="[^"]*)"/', '$1 forestas-place-image"', $content, 1 )
		: (string) preg_replace( '/id="set-post-thumbnail"/', 'id="set-post-thumbnail" aria-describedby="forestas-place-image"', $content, 1 );
	return $content . '<p id="forestas-place-image" class="howto">' . $help . '</p>';
}
add_filter( 'admin_post_thumbnail_html', 'forestas_image_place_help', 10, 2 );

/** Al posto della spiegazione generica di WordPress sul riassunto, che parla di «tema» e rimanda alla sua documentazione. */
function forestas_excerpt_place_help( string $translation, string $text ): string {
	$post = str_starts_with( $text, 'Excerpts are optional hand-crafted summaries' ) ? get_post() : null;
	$help = $post ? forestas_field_place_help( $post, 'excerpt' ) : '';
	return '' !== $help ? str_replace( '%', '%%', $help ) : $translation;
}
foreach ( [ 'post.php', 'post-new.php' ] as $forestas_screen ) {
	add_action( "load-{$forestas_screen}", fn() => add_filter( 'gettext_default', 'forestas_excerpt_place_help', 10, 2 ) );
	add_action(
		"admin_head-{$forestas_screen}",
		function () {
			$title_only = 'body:has(#forestas-testata option[value="titolo"]:checked)';
			echo "<style>.forestas-place-title-only, {$title_only} .forestas-place-page { display: none; } {$title_only} .forestas-place-title-only { display: inline; }</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- selettori fissi
		}
	);
}
unset( $forestas_screen );

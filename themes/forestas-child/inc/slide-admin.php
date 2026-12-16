<?php
/**
 * Slide dello slider della home (oc:9005): il tipo di contenuto «slide», come su Drupal il tipo «Slide homepage», e il
 * suo riquadro nell'editor. Le slide le importa da Drupal `bin/wordpress-config.sh pagine` (slide-lib.php) finché il
 * sito attuale è acceso, e la redazione le crea, modifica ed elimina dalla dashboard: titolo, testo, immagine in
 * evidenza (lo sfondo), ordine, e nel riquadro titolo visualizzato, link, sezione (il colore della categoria) e
 * «mostra nello slider». Non hanno una pagina propria.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_META_SLIDE_HEADING   = '_forestas_slide_heading';   // titolo visualizzato
const FORESTAS_META_SLIDE_LINK_URL  = '_forestas_slide_link_url';  // indirizzo del pulsante
const FORESTAS_META_SLIDE_LINK_TEXT = '_forestas_slide_link_text'; // testo del pulsante
const FORESTAS_META_SLIDE_SECTION   = '_forestas_slide_section';   // sezione della categoria (colore del filetto)
const FORESTAS_META_SLIDE_VISIBLE   = '_forestas_slide_visible';   // «1»: mostra nello slider
const FORESTAS_SLIDE_NONCE          = 'forestas_slide_nonce';

/** Sezioni del sito per la categoria di una slide: chiave → nome per lingua. Il colore lo dà il CSS della home. */
// Nome italiano, nome inglese e classe del filetto colorato nello slider della home (come la categoria di Drupal): una
// mappa sola per il riquadro della slide e per la home. Le chiavi sono anche in WPF_SLIDE_SECTIONS degli script
const FORESTAS_SLIDE_SECTIONS = [
	'trails'      => [ 'Sentieri', 'Trails', 'is-section-pathway' ],
	'itineraries' => [ 'Itinerari', 'Itineraries', 'is-section-itineraries' ],
	'walks'       => [ 'Cammini', 'Walks', 'is-section-walks' ],
	'poi'         => [ 'Punti di interesse', 'Points of interest', 'is-section-poi' ],
	'know'        => [ 'Da sapere', 'Good to know', 'is-section-sapere' ],
	'news'        => [ 'News', 'News', 'is-section-news' ],
	'events'      => [ 'Eventi', 'Events', 'is-section-events' ],
];

add_action(
	'init',
	function () {
		register_post_type(
			'slide',
			[
				'labels'              => [
					'name'          => forestas_testo( 'Slide della home', 'Home slides' ),
					'singular_name' => forestas_testo( 'Slide', 'Slide' ),
					'add_new_item'  => forestas_testo( 'Aggiungi slide', 'Add slide' ),
					'edit_item'     => forestas_testo( 'Modifica slide', 'Edit slide' ),
				],
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'menu_icon'           => 'dashicons-images-alt2',
				'supports'            => [ 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ],
			]
		);
	},
	11
);

/**
 * Salva i campi del riquadro di una slide, ripuliti: indirizzo solo http(s), sezione solo fra FORESTAS_SLIDE_SECTIONS,
 * «mostra nello slider» «1» o «0».
 *
 * @param array<string, mixed> $input Valori del modulo: heading, link_url, link_text, section, visible.
 */
function forestas_slide_save_fields( int $post_id, array $input ): void {
	$url     = esc_url_raw( trim( (string) ( $input['link_url'] ?? '' ) ), [ 'http', 'https' ] );
	$section = sanitize_key( (string) ( $input['section'] ?? '' ) );
	update_post_meta( $post_id, FORESTAS_META_SLIDE_HEADING, sanitize_text_field( (string) ( $input['heading'] ?? '' ) ) );
	update_post_meta( $post_id, FORESTAS_META_SLIDE_LINK_URL, $url );
	update_post_meta( $post_id, FORESTAS_META_SLIDE_LINK_TEXT, sanitize_text_field( (string) ( $input['link_text'] ?? '' ) ) );
	update_post_meta( $post_id, FORESTAS_META_SLIDE_SECTION, isset( FORESTAS_SLIDE_SECTIONS[ $section ] ) ? $section : '' );
	update_post_meta( $post_id, FORESTAS_META_SLIDE_VISIBLE, empty( $input['visible'] ) ? '0' : '1' );
}

/** Avviso per una slide importata da Drupal: finché la sincronizzazione è accesa, le modifiche qui si perdono. */
function forestas_slide_notice_html( int $post_id ): string {
	if ( ! forestas_sincronizzazione_accesa() || '' === (string) get_post_meta( $post_id, FORESTAS_META_NID, true ) ) {
		return '';
	}
	return '<div class="notice notice-warning inline"><p>' . esc_html(
		forestas_testo(
			'Questa slide arriva da Drupal: le modifiche fatte qui si perdono alla sincronizzazione successiva. Per cambiarla, modificala su Drupal finché il sito attuale è acceso.',
			'This slide comes from Drupal: changes made here are lost at the next synchronisation. To change it, edit it on Drupal while the current site is online.'
		)
	) . '</p></div>';
}

add_action(
	'add_meta_boxes_slide',
	function () {
		add_meta_box( 'forestas-slide', forestas_testo( 'Slide', 'Slide' ), 'forestas_slide_box', 'slide', 'normal', 'high' );
	}
);

/** Riquadro della slide nell'editor. */
function forestas_slide_box( WP_Post $post ): void {
	$value = fn( string $key ): string => (string) get_post_meta( $post->ID, $key, true );
	$lang  = 'it' === apply_filters( 'wpml_current_language', 'it' ) ? 0 : 1;
	wp_nonce_field( FORESTAS_SLIDE_NONCE, FORESTAS_SLIDE_NONCE );
	echo forestas_slide_notice_html( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML costruito con esc_html
	$field = function ( string $name, string $label, string $current, string $type = 'text', string $help = '' ) {
		printf(
			'<p><label for="forestas-slide-%1$s"><strong>%2$s</strong></label><br><input type="text"%3$s class="widefat" id="forestas-slide-%1$s" name="forestas_slide[%1$s]" value="%4$s" maxlength="200">%5$s</p>',
			esc_attr( $name ),
			esc_html( $label ),
			// Un indirizzo può essere relativo (/itinerari/): type="url" lo rifiuterebbe e bloccherebbe il salvataggio
			'url' === $type ? ' inputmode="url"' : '',
			esc_attr( $current ),
			'' !== $help ? '<span class="description">' . esc_html( $help ) . '</span>' : ''
		);
	};
	$field( 'heading', forestas_testo( 'Titolo visualizzato', 'Displayed title' ), $value( FORESTAS_META_SLIDE_HEADING ), 'text', forestas_testo( 'Il titolo grande della slide; il titolo del post resta per la dashboard.', 'The large title of the slide; the post title is for the dashboard.' ) );
	$field( 'link_url', forestas_testo( 'Indirizzo del pulsante', 'Button address' ), $value( FORESTAS_META_SLIDE_LINK_URL ), 'url' );
	$field( 'link_text', forestas_testo( 'Testo del pulsante', 'Button text' ), $value( FORESTAS_META_SLIDE_LINK_TEXT ) );
	echo '<p><label for="forestas-slide-section"><strong>' . esc_html( forestas_testo( 'Categoria', 'Category' ) ) . '</strong></label><br><select id="forestas-slide-section" name="forestas_slide[section]"><option value="">' . esc_html( forestas_testo( 'Nessuna', 'None' ) ) . '</option>';
	foreach ( FORESTAS_SLIDE_SECTIONS as $key => $names ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $value( FORESTAS_META_SLIDE_SECTION ), $key, false ), esc_html( $names[ $lang ] ) );
	}
	echo '</select></p>';
	printf(
		'<p><label><input type="checkbox" name="forestas_slide[visible]" value="1"%1$s> %2$s</label></p>',
		checked( '0' !== $value( FORESTAS_META_SLIDE_VISIBLE ), true, false ),
		esc_html( forestas_testo( 'Mostra nello slider della home', 'Show in the home slider' ) )
	);
	echo '<p class="description">' . esc_html( forestas_testo( 'Immagine di sfondo: «Immagine in evidenza». Ordine: «Attributi» → «Ordine».', 'Background image: "Featured image". Order: "Attributes" → "Order".' ) ) . '</p>';
}

add_action(
	'save_post_slide',
	function ( int $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST[ FORESTAS_SLIDE_NONCE ], $_POST['forestas_slide'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_SLIDE_NONCE ] ) ), FORESTAS_SLIDE_NONCE )
			|| ! forestas_is_submitted_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		forestas_slide_save_fields( $post_id, (array) wp_unslash( $_POST['forestas_slide'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ripuliti in forestas_slide_save_fields()
	}
);

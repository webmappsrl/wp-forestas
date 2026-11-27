<?php
/**
 * Riquadro «Contenuti della home» (oc:9005): nella schermata di modifica della pagina Home e della sua traduzione, i
 * testi e le immagini propri della home, uno per chiave di forestas_home_defaults(), più l'immagine di anteprima della
 * mappa interattiva e l'overlay delle aree. Un campo vuoto mostra il testo della tavola (scritto accanto al campo).
 * L'inglese si modifica aprendo la Home inglese, come ogni pagina tradotta con WPML.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_HOME_NONCE = 'forestas_home_nonce';

/** Lunghezza massima dei campi: i titoli in una riga, i testi delle fasce in poche righe. */
const FORESTAS_HOME_MAX_LENGTH = [
	'map_box_text'     => 300,
	'trails_text'      => 300,
	'itineraries_text' => 300,
];

add_action(
	'add_meta_boxes_page',
	function ( WP_Post $post ) {
		if ( forestas_home_is_home_page( $post->ID ) ) {
			add_meta_box( 'forestas-home', forestas_testo( 'Contenuti della home', 'Home contents' ), 'forestas_home_box', 'page', 'normal', 'high' );
		}
	}
);

/** Lingua della pagina in modifica: i testi predefiniti accanto ai campi sono quelli di quella lingua. */
function forestas_home_post_lang( int $post_id ): string {
	$details = apply_filters( 'wpml_post_language_details', null, $post_id );
	return is_array( $details ) && 'en' === substr( (string) ( $details['language_code'] ?? '' ), 0, 2 ) ? 'en' : 'it';
}

/** Il riquadro: un campo per testo, l'immagine di anteprima della mappa, l'overlay delle aree. */
function forestas_home_box( WP_Post $post ): void {
	$lang  = forestas_home_post_lang( $post->ID );
	$value = fn( string $key ): string => (string) get_post_meta( $post->ID, FORESTAS_HOME_META_PREFIX . $key, true );
	wp_nonce_field( FORESTAS_HOME_NONCE, FORESTAS_HOME_NONCE );
	echo '<p class="description">' . esc_html( forestas_testo( 'Un campo vuoto mostra il testo predefinito, scritto sotto il campo.', 'An empty field shows the default text, written below the field.' ) ) . '</p>';
	foreach ( forestas_home_defaults() as $key => $texts ) {
		$max     = FORESTAS_HOME_MAX_LENGTH[ $key ] ?? 120;
		$id      = 'forestas-home-' . $key;
		$default = $texts[ $lang ];
		echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( forestas_home_field_label( $key ) ) . '</strong></label><br>';
		if ( $max > 120 ) {
			printf( '<textarea class="widefat" rows="3" id="%1$s" name="forestas_home[%2$s]" maxlength="%3$d">%4$s</textarea>', esc_attr( $id ), esc_attr( $key ), (int) $max, esc_textarea( $value( $key ) ) );
		} else {
			printf( '<input type="text" class="widefat" id="%1$s" name="forestas_home[%2$s]" maxlength="%3$d" value="%4$s">', esc_attr( $id ), esc_attr( $key ), (int) $max, esc_attr( $value( $key ) ) );
		}
		echo '<span class="description">' . esc_html( forestas_testo( 'Predefinito: ', 'Default: ' ) . $default ) . '</span></p>';
	}
	// Immagini: un allegato della libreria media, vuoto = quella del tema
	foreach ( forestas_home_image_fields() as $key => [ $label, $help ] ) {
		$image = (int) $value( $key );
		$id    = 'forestas-home-' . str_replace( '_', '-', $key );
		echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $label ) . '</strong></label><br>';
		printf( '<input type="number" min="0" id="%1$s" name="forestas_home[%2$s]" value="%3$s"> ', esc_attr( $id ), esc_attr( $key ), $image ? (int) $image : '' );
		echo '<button type="button" class="button" data-forestas-media="' . esc_attr( $id ) . '">' . esc_html( forestas_testo( 'Scegli dalla libreria', 'Choose from the library' ) ) . '</button>';
		if ( $image ) {
			echo '<br>' . wp_get_attachment_image( $image, 'medium' );
		}
		echo '<br><span class="description">' . esc_html( $help ) . '</span></p>';
	}
	// Overlay delle aree: dal config.json dello shard, per indirizzo (cambia fra ambienti, sul sito è stabile)
	$overlays = function_exists( 'wmwp_app_overlays' ) ? wmwp_app_overlays( $lang ) : [];
	echo '<p><label for="forestas-home-area-overlay"><strong>' . esc_html( forestas_testo( 'Aree della mappa', 'Map areas' ) ) . '</strong></label><br><select id="forestas-home-area-overlay" name="forestas_home[area_overlay]"><option value="">' . esc_html( forestas_testo( 'Il primo overlay con aree', 'The first overlay with areas' ) ) . '</option>';
	foreach ( $overlays as $overlay ) {
		if ( isset( $overlay['url'] ) ) {
			printf( '<option value="%1$s"%2$s>%3$s (%4$d)</option>', esc_attr( $overlay['url'] ), selected( $value( 'area_overlay' ), $overlay['url'], false ), esc_html( $overlay['label'] ), count( $overlay['areas'] ) );
		}
	}
	echo '</select></p>';
}

/**
 * Immagini del riquadro: chiave → etichetta e aiuto. Valgono per tutte le lingue (forestas_home_option()).
 *
 * @return array<string, array{0: string, 1: string}>
 */
function forestas_home_image_fields(): array {
	return [
		'map_image'         => [ forestas_testo( 'Immagine di anteprima della mappa interattiva (id della libreria media)', 'Interactive map preview image (media library id)' ), forestas_testo( 'Vuoto: l\'anteprima della rete del tema.', 'Empty: the network preview of the theme.' ) ],
		'trails_image'      => [ forestas_testo( 'Foto della fascia del catasto (id della libreria media)', 'Trail register band photo (media library id)' ), forestas_testo( 'Vuoto: la foto del sito attuale.', 'Empty: the photo of the current site.' ) ],
		'itineraries_image' => [ forestas_testo( 'Foto della fascia del catalogo (id della libreria media)', 'Itinerary catalogue band photo (media library id)' ), forestas_testo( 'Vuoto: la foto del sito attuale.', 'Empty: the photo of the current site.' ) ],
	];
}

/** Etichetta di un campo del riquadro. */
function forestas_home_field_label( string $key ): string {
	$labels = [
		'notices_all'        => [ 'Avvisi: link a tutti gli avvisi', 'Notices: link to all notices' ],
		'search_label'       => [ 'Ricerca: etichetta del campo', 'Search: field label' ],
		'search_hint'        => [ 'Ricerca: cosa si cerca', 'Search: what can be searched' ],
		'search_placeholder' => [ 'Ricerca: esempio nel campo', 'Search: placeholder' ],
		'search_button'      => [ 'Ricerca: pulsante', 'Search: button' ],
		'search_browse'      => [ 'Ricerca: testo prima dei link', 'Search: text before the links' ],
		'areas_title'        => [ 'Aree territoriali: titolo', 'Territorial areas: title' ],
		'map_title'          => [ 'Mappa interattiva: titolo della sezione', 'Interactive map: section title' ],
		'map_box_title'      => [ 'Mappa interattiva: titolo del riquadro', 'Interactive map: box title' ],
		'map_box_text'       => [ 'Mappa interattiva: testo del riquadro', 'Interactive map: box text' ],
		'map_button'         => [ 'Mappa interattiva: pulsante', 'Interactive map: button' ],
		'trails_title'       => [ 'Catasto per attività: titolo della fascia', 'Trails by activity: band title' ],
		'trails_text'        => [ 'Catasto per attività: testo della fascia', 'Trails by activity: band text' ],
		'itineraries_title'  => [ 'Catalogo: titolo della fascia', 'Catalogue: band title' ],
		'itineraries_text'   => [ 'Catalogo: testo della fascia', 'Catalogue: band text' ],
		'poi_title'          => [ 'Punti di interesse: titolo', 'Points of interest: title' ],
		'latest_title'       => [ 'Ultimi contenuti: titolo', 'Latest contents: title' ],
		'latest_news'        => [ 'Ultimi contenuti: link alle news', 'Latest contents: link to news' ],
		'latest_know'        => [ 'Ultimi contenuti: link ai «da sapere»', 'Latest contents: link to "good to know"' ],
		'latest_events'      => [ 'Ultimi contenuti: link agli eventi', 'Latest contents: link to events' ],
	];
	return isset( $labels[ $key ] ) ? forestas_testo( $labels[ $key ][0], $labels[ $key ][1] ) : $key;
}

/**
 * Salva i campi del riquadro: testi ripuliti e tagliati alla lunghezza massima, un campo vuoto toglie il meta (vale il
 * testo della tavola), immagine come id di un allegato, overlay come indirizzo.
 *
 * @param array<string, mixed> $input Valori del modulo.
 */
function forestas_home_save_fields( int $post_id, array $input ): void {
	foreach ( array_keys( forestas_home_defaults() ) as $key ) {
		$max   = FORESTAS_HOME_MAX_LENGTH[ $key ] ?? 120;
		$value = $max > 120 ? sanitize_textarea_field( (string) ( $input[ $key ] ?? '' ) ) : sanitize_text_field( (string) ( $input[ $key ] ?? '' ) );
		$value = mb_substr( trim( $value ), 0, $max );
		'' === $value ? delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . $key ) : update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . $key, $value );
	}
	foreach ( array_keys( forestas_home_image_fields() ) as $key ) {
		$image = absint( $input[ $key ] ?? 0 );
		$image && wp_attachment_is_image( $image ) ? update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . $key, (string) $image ) : delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . $key );
	}
	// Solo un overlay dell'app (le scelte della tendina): un indirizzo qualsiasi resta fuori
	$overlay = esc_url_raw( (string) ( $input['area_overlay'] ?? '' ), [ 'http', 'https' ] );
	$known   = function_exists( 'wmwp_app_overlays' ) ? array_column( wmwp_app_overlays( 'it' ), 'url' ) : [];
	$overlay = in_array( $overlay, $known, true ) ? $overlay : '';
	'' === $overlay ?delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'area_overlay' ) : update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'area_overlay', $overlay );
}

add_action(
	'save_post_page',
	function ( int $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST[ FORESTAS_HOME_NONCE ], $_POST['forestas_home'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_HOME_NONCE ] ) ), FORESTAS_HOME_NONCE )
			|| ! current_user_can( 'edit_post', $post_id ) || ! forestas_home_is_home_page( $post_id ) ) {
			return;
		}
		forestas_home_save_fields( $post_id, (array) wp_unslash( $_POST['forestas_home'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ripuliti in forestas_home_save_fields()
	}
);

// Scelta dell'immagine dalla libreria media: il pulsante apre wp.media e scrive l'id nel campo
add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		global $post;
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || ! $post instanceof WP_Post || ! forestas_home_is_home_page( $post->ID ) ) {
			return;
		}
		wp_enqueue_media();
		wp_add_inline_script(
			'media-editor',
			"document.addEventListener('click',function(e){var b=e.target.closest('[data-forestas-media]');if(!b){return;}e.preventDefault();var f=document.getElementById(b.getAttribute('data-forestas-media'));var frame=wp.media({library:{type:'image'},multiple:false});frame.on('select',function(){f.value=frame.state().get('selection').first().id;});frame.open();});"
		);
	}
);

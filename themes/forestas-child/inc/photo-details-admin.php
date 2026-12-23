<?php
/**
 * Campi nei dettagli di una foto della libreria dei media (oc:9215), nell'ordine: taglio sul sito, titolo, autore, credits, testo
 * alternativo, URL del file. Didascalia e descrizione non si mostrano: il sito non le usa. L'ordine lo dà
 * assets/js/photo-details.js, perché WordPress non ha un filtro per cambiarlo.
 *
 * Nella finestra dei media Autore e Credits si salvano come il titolo, con `save-attachment`. Con il salvataggio dei campi di
 * `attachment_fields_to_edit` Impreza toglierebbe la categoria media alla foto (us_save_attachment_compat()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'wp_prepare_attachment_for_js',
	function ( array $response, WP_Post $photo ): array {
		if ( ! wp_attachment_is_image( $photo->ID ) ) {
			return $response;
		}
		foreach ( array_keys( FORESTAS_CAMPI_CREDITS ) as $key ) {
			$response[ $key ] = (string) get_post_meta( $photo->ID, $key, true );
		}
		$response['forestasCreditsHelp'] = forestas_photo_credits_help( $photo->ID );
		return $response;
	},
	10,
	2
);

/** Salva Autore e Credits cambiati nella finestra dei media. La risposta, anche di errore, la dà poi WordPress. */
function forestas_photo_save_changes(): void {
	$id = absint( $_REQUEST['id'] ?? 0 );
	if ( wp_attachment_is_image( $id ) && check_ajax_referer( "update-post_$id", 'nonce', false ) && current_user_can( 'edit_post', $id ) ) {
		forestas_photo_save_credits( $id, (array) ( $_REQUEST['changes'] ?? [] ) );
	}
}
add_action( 'wp_ajax_save-attachment', 'forestas_photo_save_changes', 0 );

/** Vero nella pagina di una foto (Media → Modifica). */
function forestas_is_photo_screen(): bool {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'post' === $screen->base && 'attachment' === $screen->post_type;
}

/** Script e stile dei campi: con la finestra dei media e nella pagina di una foto, che non la carica. */
function forestas_photo_details_enqueue(): void {
	if ( ! is_admin() || wp_script_is( 'forestas-photo-details' ) ) {
		return;
	}
	$photo = forestas_is_photo_screen() ? (int) get_the_ID() : 0;
	$data  = [
		'photo'      => $photo && forestas_framing_has_button( $photo ) ? $photo : 0,
		'credits'    => FORESTAS_CAMPI_CREDITS,
		'crop'       => forestas_framing_text( 'Taglio sul sito', 'Crop on the site' ),
		'cropButton' => forestas_framing_text( 'Scegli la parte da vedere', 'Choose the part to show' ),
	];
	wp_enqueue_style( 'forestas-photo-details', get_stylesheet_directory_uri() . '/assets/css/photo-details.css', [], forestas_versione() );
	wp_enqueue_script( 'forestas-photo-details', get_stylesheet_directory_uri() . '/assets/js/photo-details.js', doing_action( 'wp_enqueue_media' ) ? [ 'media-views' ] : [], forestas_versione(), true );
	wp_add_inline_script( 'forestas-photo-details', 'window.forestasPhotoDetails = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'wp_enqueue_media', 'forestas_photo_details_enqueue' );
add_action( 'admin_enqueue_scripts', fn() => forestas_is_photo_screen() && forestas_photo_details_enqueue() );

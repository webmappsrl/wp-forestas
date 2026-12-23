<?php
/**
 * Pannello della parte da tenere (oc:9215): il pulsante «Scegli la parte da vedere» nei dettagli di una foto, la finestra che
 * apre (assets/js/image-framing.js) e la rotta con cui legge e salva la scelta. Le regole e i formati stanno in
 * inc/image-framing.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Stati in cui un contenuto conta come posto in cui la foto è usata: anche bozze e programmati, non cestino e revisioni. */
const FORESTAS_FRAMING_USAGE_STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

/** Vero se l'utente può scegliere la parte da tenere: serve il permesso sulla foto e sul suo originale, dove sta la scelta. */
function forestas_framing_can_edit( int $id ): bool {
	return current_user_can( 'edit_post', $id ) && current_user_can( 'edit_post', forestas_framing_original_id( $id ) );
}

/** La foto con tutte le sue copie per lingua: un contenuto inglese può usare la copia inglese. */
function forestas_framing_copies( int $id ): array {
	$trid   = apply_filters( 'wpml_element_trid', null, $id, 'post_attachment' );
	$copies = $trid ? (array) apply_filters( 'wpml_get_element_translations', [], $trid, 'post_attachment' ) : [];
	return array_values( array_unique( [ $id, ...array_map( 'intval', array_column( $copies, 'element_id' ) ) ] ) );
}

/**
 * Dove una foto è usata, fra i posti in cui il sito la taglia: news, eventi, «Da sapere», pagine e slide, tipologie dei «Da
 * sapere» e riquadri della home. Un contenuto e la sua traduzione contano come uno.
 *
 * Si legge con `$wpdb`: le funzioni di WordPress passano dal filtro di WPML e vedono solo la lingua corrente.
 *
 * @return array{places: int, formats: list<string>} I formati nell'ordine di forestas_framing_formats().
 */
function forestas_framing_usage( int $id ): array {
	global $wpdb;
	$ids      = forestas_framing_copies( $id );
	$in       = implode( ',', $ids );
	$language = (string) apply_filters( 'wpml_default_language', 'it' );
	$original = fn( int $element, string $type ): int => (int) apply_filters( 'wpml_object_id', $element, $type, true, $language );
	$places   = [];
	$formats  = [];

	$types    = [ ...array_keys( FORESTAS_TYPE_SECTIONS ), 'page', 'slide' ];
	$quoted   = fn( array $values ): string => "'" . implode( "','", array_map( 'esc_sql', $values ) ) . "'";
	$contents = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, p.post_type, m.meta_key FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
			WHERE p.post_type IN ({$quoted( $types )}) AND p.post_status IN ({$quoted( FORESTAS_FRAMING_USAGE_STATUSES )})
			AND ( ( m.meta_key = '_thumbnail_id' AND m.meta_value IN ({$in}) ) OR ( m.meta_key = %s AND m.meta_value REGEXP %s ) )", // phpcs:ignore WordPress.DB.PreparedSQL -- numeri e costanti
			FORESTAS_META_GALLERIA,
			'[:"](' . implode( '|', $ids ) . ')[;"]'
		)
	);
	foreach ( $contents as $content ) {
		$content_id = (int) $content->ID;
		if ( FORESTAS_META_GALLERIA === $content->meta_key ) {
			// L'espressione regolare può prendere la chiave di un elemento invece dell'id
			if ( ! array_intersect( $ids, forestas_meta_ids( $content_id, FORESTAS_META_GALLERIA ) ) ) {
				continue;
			}
			$formats['gallery'] = true;
		} elseif ( 'slide' === $content->post_type ) {
			$formats['slide'] = true;
		} else {
			// News, eventi e «Da sapere» hanno sempre card e testata; una pagina ha la card solo nei risultati della ricerca, e
			// la testata solo se il suo template la stampa. Quella di solo titolo non ha la foto
			$is_page = 'page' === $content->post_type;
			$shown   = array_filter(
				[
					'card' => ! $is_page || forestas_search_includes_page( $content_id ),
					'hero' => 'titolo' !== get_post_meta( $content_id, FORESTAS_META_TESTATA, true ) && ( ! $is_page || forestas_page_has_header( $content_id ) ),
				]
			);
			if ( ! $shown ) {
				continue;
			}
			$formats += $shown;
		}
		$places[ 'post-' . $original( $content_id, $content->post_type ) ] = true;
	}

	$terms = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT m.term_id, t.taxonomy FROM {$wpdb->termmeta} m JOIN {$wpdb->term_taxonomy} t ON t.term_id = m.term_id WHERE m.meta_key = %s AND m.meta_value IN ({$in})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- numeri
			FORESTAS_TERM_META_IMMAGINE
		)
	);
	foreach ( $terms as $term ) {
		$formats['hero'] = true;
		$places[ 'term-' . $original( (int) $term->term_id, $term->taxonomy ) ] = true;
	}

	foreach ( array_keys( forestas_home_image_fields() ) as $key ) {
		if ( in_array( (int) forestas_home_option( $key ), $ids, true ) ) {
			$formats['band']          = true;
			$places[ 'home-' . $key ] = true;
		}
	}
	return [
		'places'  => count( $places ),
		'formats' => array_values( array_intersect( array_keys( forestas_framing_formats() ), array_keys( $formats ) ) ),
	];
}

/** Quello che serve alla finestra: la foto intera con le sue misure, la scelta salvata e dove la foto è usata. */
function forestas_framing_response( int $id ): WP_REST_Response {
	[ $src, $width, $height ] = wp_get_attachment_image_src( $id, 'full' );
	$framing                  = forestas_framing_get( $id );
	$framing['formats']       = (object) $framing['formats']; // vuoto, in JSON sarebbe un elenco
	return new WP_REST_Response(
		[
			'image'   => compact( 'src', 'width', 'height' ),
			'framing' => $framing,
			'usage'   => forestas_framing_usage( $id ),
		]
	);
}

add_action(
	'rest_api_init',
	function () {
		$handle = function ( WP_REST_Request $request ): WP_REST_Response|WP_Error {
			$id = (int) $request['id'];
			if ( ! wp_attachment_is_image( $id ) || ! wp_get_attachment_image_src( $id, 'full' ) ) {
				return new WP_Error( 'forestas_not_an_image', forestas_framing_text( 'Non è una foto della libreria.', 'This is not a photo of the library.' ), [ 'status' => 404 ] );
			}
			if ( 'POST' === $request->get_method() ) {
				$framing = forestas_framing_sanitize( $request['framing'] );
				if ( null === $framing ) {
					return new WP_Error( 'forestas_invalid_framing', forestas_framing_text( 'La parte da vedere non è valida.', 'The part to show is not valid.' ), [ 'status' => 400 ] );
				}
				forestas_framing_save( $id, $framing );
			}
			return forestas_framing_response( $id );
		};
		register_rest_route(
			'forestas/v1',
			'/image-framing/(?P<id>\d+)',
			[
				'methods'             => 'GET, POST',
				'callback'            => $handle,
				'permission_callback' => fn( WP_REST_Request $request ): bool => forestas_framing_can_edit( (int) $request['id'] ),
			]
		);
	}
);

/** Vero se nei dettagli di un allegato c'è il pulsante «Scegli la parte da vedere». */
function forestas_framing_has_button( int $id ): bool {
	return wp_attachment_is_image( $id ) && forestas_framing_can_edit( $id );
}

// Il pulsante lo disegna assets/js/photo-details.js, come primo campo della foto
add_filter(
	'wp_prepare_attachment_for_js',
	function ( array $response, WP_Post $photo ): array {
		if ( forestas_framing_has_button( $photo->ID ) ) {
			$response['forestasFraming'] = true;
		}
		return $response;
	},
	10,
	2
);

/** Script e stile della finestra, con i formati e i testi. Si caricano dove si aprono i dettagli di una foto. */
function forestas_framing_enqueue(): void {
	if ( ! is_admin() || wp_script_is( 'forestas-image-framing' ) ) {
		return;
	}
	$formats = [];
	foreach ( forestas_framing_formats() as $key => $format ) {
		$formats[] = compact( 'key' ) + $format;
	}
	$data = [
		'formats' => $formats,
		'locale'  => str_replace( '_', '-', get_user_locale() ),
		'texts'   => [
			'title'      => forestas_framing_text( 'Scegli la parte da vedere', 'Choose the part to show' ),
			/* translators: %s numero di posti */
			'usedMany'   => forestas_framing_text( 'Questa foto è usata in %s posti: la scelta vale per tutti.', 'This photo is used in %s places: the choice applies to all of them.' ),
			'usedOnce'   => forestas_framing_text( 'Questa foto è usata in un posto.', 'This photo is used in one place.' ),
			'unused'     => forestas_framing_text( 'Questa foto non è ancora usata: la scelta varrà quando la userai.', 'This photo is not used yet: the choice will apply when you use it.' ),
			'hint'       => forestas_framing_text( 'Clicca sulla parte importante della foto, o trascina il punto. Puoi usare anche i cursori.', 'Click on the important part of the photo, or drag the point. You can also use the sliders.' ),
			'horizontal' => forestas_framing_text( 'Orizzontale', 'Horizontal' ),
			'vertical'   => forestas_framing_text( 'Verticale', 'Vertical' ),
			'zoom'       => forestas_framing_text( 'Ingrandimento', 'Zoom' ),
			/* translators: %s numero */
			'fromLeft'   => forestas_framing_text( '%s% da sinistra', '%s% from the left' ),
			'fromTop'    => forestas_framing_text( '%s% dall\'alto', '%s% from the top' ),
			'noZoom'     => forestas_framing_text( 'nessuno', 'none' ),
			'times'      => forestas_framing_text( '%s volte', '%s times' ),
			'formats'    => forestas_framing_text( 'Dove cambiare la foto', 'Where to change the photo' ),
			'all'        => forestas_framing_text( 'Tutti i formati', 'All formats' ),
			/* translators: %s nome del formato */
			'only'       => forestas_framing_text( 'Solo: %s', 'Only: %s' ),
			'used'       => forestas_framing_text( 'In uso', 'In use' ),
			'changed'    => forestas_framing_text( 'Corretto a parte', 'Changed on its own' ),
			'reset'      => forestas_framing_text( 'Torna alla scelta comune', 'Back to the common choice' ),
			/* translators: %s nomi dei formati */
			'blurred'    => forestas_framing_text( 'Ingrandita così, la foto si può vedere sgranata in: %s.', 'With this zoom the photo may look blurred in: %s.' ),
			'cancel'     => forestas_framing_text( 'Annulla', 'Cancel' ),
			'save'       => forestas_framing_text( 'Salva', 'Save' ),
			'saving'     => forestas_framing_text( 'Salvataggio…', 'Saving…' ),
			'saved'      => forestas_framing_text( 'Scelta salvata.', 'Choice saved.' ),
			'question'   => forestas_framing_text( 'Chiudere senza salvare?', 'Close without saving?' ),
			'stay'       => forestas_framing_text( 'Continua a modificare', 'Keep editing' ),
			'discard'    => forestas_framing_text( 'Chiudi senza salvare', 'Close without saving' ),
			'loadFailed' => forestas_framing_text( 'Non riesco ad aprire la foto: riprova.', 'The photo could not be opened: try again.' ),
			'saveFailed' => forestas_framing_text( 'La scelta non è stata salvata. È ancora qui: riprova.', 'The choice was not saved. It is still here: try again.' ),
			'expired'    => forestas_framing_text( 'La scelta non è stata salvata: l\'accesso è scaduto. Accedi di nuovo in un\'altra scheda, poi torna qui e salva.', 'The choice was not saved: your session has expired. Log in again in another tab, then come back here and save.' ),
		],
	];
	wp_enqueue_style( 'forestas-image-framing', get_stylesheet_directory_uri() . '/assets/css/image-framing.css', [], forestas_versione() );
	wp_enqueue_script( 'forestas-image-framing-geometry', get_stylesheet_directory_uri() . '/assets/js/image-framing-geometry.js', [], forestas_versione(), true );
	wp_enqueue_script( 'forestas-image-framing', get_stylesheet_directory_uri() . '/assets/js/image-framing.js', [ 'forestas-image-framing-geometry', 'wp-api-fetch', 'wp-a11y' ], forestas_versione(), true );
	wp_add_inline_script( 'forestas-image-framing', 'window.forestasImageFraming = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'wp_enqueue_media', 'forestas_framing_enqueue' );
add_action( 'admin_enqueue_scripts', fn() => forestas_is_photo_screen() && forestas_framing_enqueue() );

<?php
/**
 * «Anteprima» di un contenuto già pubblicato (oc:9212): titolo, testo e riassunto appena scritti, non quelli pubblicati.
 * WordPress li mette solo nel contenuto della richiesta; le funzioni del child, che partono dall'id, rileggevano quello
 * salvato. Allegati, galleria, collegamenti e date non sono nella copia che WordPress fa per l'anteprima: restano quelli
 * salvati. L'Accordion ha già la sua (inc/accordion-admin.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Un contenuto come va mostrato: nella sua anteprima quello della richiesta, che WordPress prepara solo per chi l'ha
 * chiesta (codice nell'indirizzo legato alla sua sessione), altrimenti quello salvato. È il primo della query principale:
 * get_queried_object() di una pagina è letto prima che WordPress ci metta l'anteprima.
 */
function forestas_shown_post( int $id ): ?WP_Post {
	$query = $GLOBALS['wp_the_query'] ?? null;
	$post  = $query instanceof WP_Query && $query->is_preview() ? ( $query->posts[0] ?? null ) : null;
	return $post instanceof WP_Post && $post->ID === $id ? $post : get_post( $id );
}

// Di una pagina WordPress ha già letto il contenuto della richiesta, quello pubblicato: titolo della scheda e dei social
add_filter(
	'the_preview',
	function ( $post, $query ) {
		if ( $post instanceof WP_Post && $query instanceof WP_Query && $query->queried_object instanceof WP_Post && $query->queried_object->ID === $post->ID ) {
			$query->queried_object = $post;
		}
		return $post;
	},
	20,
	2
);

// Il titolo, ovunque si legga dall'id: testata, percorso di navigazione, condivisione. Prima di wptexturize (priorità 10).
// WordPress può averci messo davanti «Protetto: » o «Privato: », che resta
add_filter(
	'the_title',
	function ( $title, $id = 0 ) {
		$shown = $id ? forestas_shown_post( (int) $id ) : null;
		$saved = $id ? get_post( (int) $id ) : null;
		if ( ! $shown || ! $saved || $shown->post_title === $saved->post_title || ! str_ends_with( (string) $title, $saved->post_title ) ) {
			return $title;
		}
		return substr( (string) $title, 0, strlen( (string) $title ) - strlen( $saved->post_title ) ) . $shown->post_title;
	},
	5,
	2
);

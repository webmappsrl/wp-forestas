<?php
/**
 * Foto e documenti in uso (oc:9212). Dalla libreria dei media un file si cancella per sempre, senza cestino: una news resterebbe
 * senza foto, un allegato darebbe «Pagina non trovata». Un redattore non cancella un file che il sito usa: legge dove è usato, lo
 * toglie da lì e poi lo cancella. Un amministratore lo può cancellare, e legge anche lui dove è usato.
 *
 * WPML fa una copia di ogni file per lingua, sullo stesso file del disco: qui si confronta il percorso del file, così le copie
 * contano come una e si riconoscono anche i link scritti nei testi, comprese le misure ridotte (`foto-300x200.jpg`).
 *
 * `us_og_image` non si guarda: è l'immagine per i social, che Impreza ricava da sola dalla pagina a ogni salvataggio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Percorso di un file sotto `uploads`, uguale per l'originale e per le misure che WordPress ne ricava. */
function forestas_media_path( string $file ): string {
	return (string) preg_replace( '/(?:-\d+x\d+|-scaled|-rotated|-e\d{10,})+(?=\.[a-z0-9]+$)/i', '', rawurldecode( $file ) );
}

/**
 * Percorsi e id dei file scritti in un testo: link e immagini, gallerie di WordPress ed elenchi di audio e video. Di un'immagine può
 * esserci solo la classe `wp-image-…`, di un link alla pagina del file solo `wp-att-…`.
 *
 * @return array{paths: list<string>, ids: list<int>}
 */
function forestas_media_in_text( string $text ): array {
	preg_match_all( '#/uploads/([^"\'\s<>?\#\\\\]+)#', $text, $links );
	preg_match_all( '/\bwp-(?:image|att)-(\d+)/', $text, $elements );
	preg_match_all( '/\[(?:gallery|playlist)\b[^\]]*\bids=["\']?([\d,\s]+)/', $text, $galleries );
	return [
		'paths' => array_map( 'forestas_media_path', $links[1] ),
		'ids'   => array_map( 'intval', [ ...$elements[1], ...explode( ',', implode( ',', $galleries[1] ) ) ] ),
	];
}

/**
 * Tutti i file che il sito usa, con i posti in cui sono: bozze e programmati compresi, cestino e versioni vecchie no. Si legge una
 * volta per richiesta, perché la libreria chiede il permesso di cancellare per ogni file che mostra.
 *
 * Con `$wpdb`: le funzioni di WordPress passano dal filtro di WPML e vedono solo la lingua corrente.
 *
 * @param bool $refresh Rilegge anche se la richiesta l'ha già fatto (test).
 * @return array<string, array<string, true>> Percorso del file => posti: `post-12`, `term-3`, `site-icon`.
 */
function forestas_media_usage_map( bool $refresh = false ): array {
	static $map = null;
	if ( null !== $map && ! $refresh ) {
		return $map;
	}
	global $wpdb;
	$files = array_map( 'forestas_media_path', array_column( (array) $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file'", ARRAY_A ), 'meta_value', 'post_id' ) );
	$map   = [];
	$add   = function ( string $place, array $ids, array $paths = [] ) use ( &$map, $files ): void {
		foreach ( [ ...$paths, ...array_map( fn( $id ): string => $files[ (int) $id ] ?? '', $ids ) ] as $path ) {
			if ( '' !== $path ) {
				$map[ $path ][ $place ] = true;
			}
		}
	};
	$from_text = function ( string $place, string $text ) use ( $add ): void {
		[ 'paths' => $paths, 'ids' => $ids ] = forestas_media_in_text( $text );
		$add( $place, $ids, $paths );
	};
	$statuses = "'" . implode( "','", FORESTAS_FRAMING_USAGE_STATUSES ) . "'";
	$contents = "p.post_type NOT IN ('attachment', 'revision') AND p.post_status IN ({$statuses})";
	$lists    = [ FORESTAS_META_GALLERIA, FORESTAS_META_ALLEGATI ];
	$texts    = [ FORESTAS_META_COLLEGAMENTI, FORESTAS_ACCORDION_ITEMS ];
	$home     = array_map( fn( string $key ): string => FORESTAS_HOME_META_PREFIX . $key, array_keys( forestas_home_image_fields() ) );
	$keys     = "'" . implode( "','", [ '_thumbnail_id', ...$lists, ...$texts, ...$home ] ) . "'";
	// phpcs:disable WordPress.DB.PreparedSQL -- solo costanti
	foreach ( (array) $wpdb->get_results( "SELECT p.ID, m.meta_key, m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE {$contents} AND m.meta_key IN ({$keys}) AND m.meta_value <> ''" ) as $row ) {
		if ( in_array( $row->meta_key, $texts, true ) ) {
			$from_text( "post-{$row->ID}", $row->meta_value );
		} else {
			$add( "post-{$row->ID}", array_filter( (array) maybe_unserialize( $row->meta_value ), 'is_numeric' ) );
		}
	}
	foreach ( (array) $wpdb->get_results( "SELECT p.ID, p.post_content FROM {$wpdb->posts} p WHERE {$contents} AND ( p.post_content LIKE '%/uploads/%' OR p.post_content LIKE '%wp-image-%' OR p.post_content LIKE '%wp-att-%' OR p.post_content LIKE '%[gallery%' OR p.post_content LIKE '%[playlist%' )" ) as $row ) {
		$from_text( "post-{$row->ID}", $row->post_content );
	}
	// phpcs:enable
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT term_id, meta_value FROM {$wpdb->termmeta} WHERE meta_key = %s", FORESTAS_TERM_META_IMMAGINE ) ) as $row ) {
		$add( "term-{$row->term_id}", [ $row->meta_value ] );
	}
	$add( 'site-icon', [ get_option( 'site_icon' ) ] );
	return $map;
}

/** @return list<string> I posti di un file, come in forestas_media_usage_map(). */
function forestas_media_places( int $id ): array {
	$path = forestas_media_path( (string) get_post_meta( $id, '_wp_attached_file', true ) );
	return array_keys( '' === $path ? [] : ( forestas_media_usage_map()[ $path ] ?? [] ) );
}

/**
 * Dove il sito usa un file, con nome e link. Un contenuto e la sua traduzione sono un posto solo, quello italiano.
 *
 * @return list<array{label: string, url: string}>
 */
function forestas_media_usage( int $id ): array {
	global $wpdb;
	$found = forestas_media_places( $id );
	$types = [
		'post'      => 'News',
		'evento'    => forestas_testo( 'Evento', 'Event' ),
		'da_sapere' => forestas_testo( 'Da sapere', 'Need to know' ),
		'page'      => forestas_testo( 'Pagina', 'Page' ),
		'slide'     => 'Slide',
	];
	$places = [];
	foreach ( $found as $place ) {
		if ( 'site-icon' === $place ) {
			$places[] = [ 'label' => forestas_testo( 'Icona del sito', 'Site icon' ), 'url' => '' ];
			continue;
		}
		[ $kind, $element ] = explode( '-', $place );
		$element            = (int) $element;
		$term               = 'term' === $kind ? $wpdb->get_row( $wpdb->prepare( "SELECT t.name, x.taxonomy FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} x ON x.term_id = t.term_id WHERE t.term_id = %d", $element ) ) : null;
		$type               = 'term' === $kind ? (string) ( $term->taxonomy ?? '' ) : (string) get_post_type( $element );
		$original           = (int) apply_filters( 'wpml_object_id', $element, $type, true, apply_filters( 'wpml_default_language', 'it' ) );
		if ( $original !== $element && in_array( "{$kind}-{$original}", $found, true ) ) {
			continue;
		}
		if ( 'term' === $kind ) {
			$places[] = [ 'label' => sprintf( '%s «%s»', forestas_testo( 'Categoria', 'Category' ), $term->name ?? $element ), 'url' => (string) get_edit_term_link( $element, $type ) ];
		} else {
			$name     = $types[ $type ] ?? ( get_post_type_object( $type )->labels->singular_name ?? $type );
			$places[] = [ 'label' => sprintf( '%s «%s»', $name, get_post_field( 'post_title', $element, 'raw' ) ), 'url' => (string) get_edit_post_link( $element, 'raw' ) ];
		}
	}
	return $places;
}

/** Vero se l'utente corrente non può cancellare il file perché il sito lo usa. */
function forestas_media_is_locked( int $id ): bool {
	return ! current_user_can( 'manage_options' ) && [] !== forestas_media_places( $id );
}

function forestas_media_protect( array $caps, string $cap, int $user_id, array $args ): array {
	if ( 'delete_post' !== $cap || ! isset( $args[0] ) ) {
		return $caps;
	}
	$id = (int) ( $args[0] instanceof WP_Post ? $args[0]->ID : $args[0] );
	return 'attachment' === get_post_type( $id ) && ! user_can( $user_id, 'manage_options' ) && forestas_media_places( $id ) ? [ 'do_not_allow' ] : $caps;
}
add_filter( 'map_meta_cap', 'forestas_media_protect', 10, 4 );

/** Elenco dei posti, al massimo cinque. Un posto senza link è uno che l'utente non può modificare. */
function forestas_media_places_html( array $places ): string {
	$html = '';
	$note = current_user_can( 'manage_options' ) ? '' : ' ' . forestas_testo( '(serve un amministratore)', '(needs an administrator)' );
	foreach ( array_slice( $places, 0, 5 ) as $place ) {
		$html .= '<li>' . ( '' === $place['url'] ? esc_html( $place['label'] . $note ) : sprintf( '<a href="%s">%s</a>', esc_url( $place['url'] ), esc_html( $place['label'] ) ) ) . '</li>';
	}
	$more = count( $places ) - 5;
	/* translators: %d quanti altri posti */
	return '<ul class="forestas-media-usage">' . $html . ( $more > 0 ? '<li>' . esc_html( sprintf( forestas_testo( 'e in altri %d', 'and %d more' ), $more ) ) . '</li>' : '' ) . '</ul>';
}

// Nei dettagli del file, nella finestra dei media e nella sua pagina. È solo testo: senza campi non parte il salvataggio che
// toglierebbe la categoria media (inc/photo-details-admin.php)
add_filter(
	'attachment_fields_to_edit',
	function ( array $fields, WP_Post $file ): array {
		$places = forestas_media_usage( $file->ID );
		if ( $places ) {
			$can_free                 = forestas_media_is_locked( $file->ID ) && array_filter( array_column( $places, 'url' ) );
			$help                     = $can_free ? '<p>' . esc_html( forestas_testo( 'Per cancellare questo file, prima toglilo da qui.', 'To delete this file, first remove it from here.' ) ) . '</p>' : '';
			$fields['forestas_usage'] = [
				'label' => forestas_testo( 'Usato in', 'Used in' ),
				'input' => 'html',
				'html'  => forestas_media_places_html( $places ) . $help,
			];
		}
		return $fields;
	},
	20,
	2
);

// Nell'elenco, al posto di «Elimina definitivamente»
add_filter(
	'media_row_actions',
	function ( array $actions, WP_Post $file ): array {
		if ( forestas_media_is_locked( $file->ID ) ) {
			$actions['forestas_usage'] = '<span>' . esc_html( forestas_testo( 'In uso: non si cancella', 'In use: cannot be deleted' ) ) . '</span>';
		}
		return $actions;
	},
	10,
	2
);

/** Cancellazione di gruppo dall'elenco: WordPress si fermerebbe a metà con «non hai i permessi». Qui prima di cominciare, e dice quali. */
function forestas_media_bulk_check(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- sola lettura; il nonce lo verifica WordPress prima di cancellare
	$is_delete = in_array( 'delete', [ $_REQUEST['action'] ?? '', $_REQUEST['action2'] ?? '' ], true );
	$locked    = array_filter( $is_delete ? array_map( 'absint', (array) ( $_REQUEST['media'] ?? [] ) ) : [], 'forestas_media_is_locked' );
	// phpcs:enable
	if ( ! $locked ) {
		return;
	}
	$html = '<p>' . esc_html( forestas_testo( 'Non è stato cancellato niente: il sito usa questi file. Prima toglili da dove sono usati.', 'Nothing was deleted: the site uses these files. First remove them from where they are used.' ) ) . '</p>';
	foreach ( $locked as $id ) {
		$html .= '<p><strong>' . esc_html( get_the_title( $id ) ) . '</strong></p>' . forestas_media_places_html( forestas_media_usage( $id ) );
	}
	wp_die( $html, esc_html( forestas_testo( 'File in uso', 'Files in use' ) ), [ 'response' => 403, 'back_link' => true ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapato qui sopra
}
add_action( 'load-upload.php', 'forestas_media_bulk_check' );

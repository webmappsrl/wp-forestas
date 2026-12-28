<?php
/**
 * Versioni complete (oc:9212): WordPress conserva a ogni salvataggio titolo, testo e riassunto, e l'Accordion lo aggiunge
 * inc/accordion.php. Qui si conservano anche i dati degli altri riquadri (foto, date, luogo, allegati, galleria,
 * collegamenti, campi delle slide e della home), e «Ripristina» li riporta indietro insieme al testo.
 *
 * Stanno in un solo meta della revisione e non in campi con `revisions_enabled`, perché con quelli WordPress:
 * - ripristinando una versione che non ha il campo, cioè tutte quelle salvate prima, lo cancella dal contenuto;
 * - nell'anteprima legge il campo dalla copia automatica, che non ce l'ha: evento senza data, pagina senza galleria.
 *
 * WordPress conserva lo stato dopo ogni modifica, non quello di prima: un contenuto senza versioni perderebbe il testo di
 * partenza alla prima modifica. Lo conserva forestas_revision_ensure_baseline().
 *
 * Un campo nuovo dei riquadri va aggiunto a forestas_revision_fields(), altrimenti «Ripristina» non lo riporta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_REVISION_TYPES = [ 'post', 'page', 'evento', 'da_sapere', 'slide' ];

/** Meta della revisione: [ 'fields' => [ campo => valore ], 'baseline' => vero per lo stato prima di una modifica ]. */
const FORESTAS_META_REVISION_DATA = '_forestas_revision_data';

/** Campi che una traduzione ha suoi: gli altri li copia WPML dall'italiano (`action="copy"` in wpml-config.xml). */
const FORESTAS_REVISION_TRANSLATED_FIELDS = [ FORESTAS_META_COLLEGAMENTI, FORESTAS_META_SLIDE_HEADING, FORESTAS_META_SLIDE_LINK_URL, FORESTAS_META_SLIDE_LINK_TEXT ];

/** Campi con id di allegati. */
const FORESTAS_REVISION_MEDIA_FIELDS = [
	'_thumbnail_id',
	FORESTAS_META_ALLEGATI,
	FORESTAS_META_GALLERIA,
	FORESTAS_HOME_META_PREFIX . 'map_image',
	FORESTAS_HOME_META_PREFIX . 'trails_image',
	FORESTAS_HOME_META_PREFIX . 'itineraries_image',
];

/** Meta dell'Accordion, che WordPress conserva e ripristina da sé (`revisions_enabled` in inc/accordion.php). */
const FORESTAS_REVISION_ACCORDION = [ FORESTAS_ACCORDION_ITEMS, FORESTAS_ACCORDION_TITLES, FORESTAS_ACCORDION_LAYOUT ];

/**
 * Campi conservati di un contenuto, con il nome che hanno nella schermata di modifica.
 *
 * @return array<string, string>
 */
function forestas_revision_fields( int $post_id ): array {
	$type   = (string) get_post_type( $post_id );
	$fields = [ '_thumbnail_id' => forestas_testo( 'Immagine in evidenza', 'Featured image' ) ];
	$media  = [
		FORESTAS_META_ALLEGATI => forestas_testo( 'Allegati', 'Attachments' ),
		FORESTAS_META_GALLERIA => forestas_testo( 'Galleria', 'Gallery' ),
	];
	switch ( $type ) {
		case 'post':
		case 'evento':
		case 'da_sapere':
			$fields += $media;
			if ( 'da_sapere' !== $type ) {
				$fields[ FORESTAS_META_COLLEGAMENTI ] = forestas_testo( 'Collegamenti', 'Links' );
			}
			if ( 'evento' !== $type ) {
				$fields[ FORESTAS_META_IN_EVIDENZA ] = forestas_testo( 'In evidenza', 'Highlighted' );
			} else {
				$fields[ FORESTAS_META_EVENTO_INIZIO ] = forestas_testo( 'Data di inizio', 'Start date' );
				$fields[ FORESTAS_META_EVENTO_FINE ]   = forestas_testo( 'Data di fine', 'End date' );
				$fields[ FORESTAS_META_EVENTO_LUOGO ]  = forestas_testo( 'Luogo', 'Place' );
			}
			break;
		case 'page':
			$look    = [
				FORESTAS_META_COLORE  => forestas_testo( 'Colore tematico', 'Theme colour' ),
				FORESTAS_META_TESTATA => forestas_testo( 'Testata', 'Header' ),
			];
			$fields += ( forestas_page_is_automatic( $post_id ) ? [] : $media ) + array_intersect_key( $look, array_flip( forestas_page_look_fields( $post_id ) ) );
			break;
		case 'slide':
			$fields[ FORESTAS_META_SLIDE_HEADING ]   = forestas_testo( 'Titolo visualizzato', 'Displayed title' );
			$fields[ FORESTAS_META_SLIDE_LINK_URL ]  = forestas_testo( 'Indirizzo del pulsante', 'Button address' );
			$fields[ FORESTAS_META_SLIDE_LINK_TEXT ] = forestas_testo( 'Testo del pulsante', 'Button text' );
			$fields[ FORESTAS_META_SLIDE_SECTION ]   = forestas_testo( 'Categoria', 'Category' );
			$fields[ FORESTAS_META_SLIDE_VISIBLE ]   = forestas_testo( 'Mostra nello slider della home', 'Show in the home slider' );
			break;
	}
	$is_translation = forestas_accordion_is_translation( $post_id );
	if ( $is_translation ) {
		$fields = array_intersect_key( $fields, array_flip( FORESTAS_REVISION_TRANSLATED_FIELDS ) );
	}
	return 'page' === $type && forestas_home_is_home_page( $post_id ) ? $fields + forestas_home_revision_fields( ! $is_translation ) : $fields;
}

/**
 * Valori di adesso dei campi conservati, '' per un campo vuoto o che manca. Ci sono tutti: un campo che non c'è in una
 * versione è uno aggiunto dopo, e il ripristino non lo tocca. «0» è un valore: è la slide tolta dalla home.
 *
 * @return array<string, mixed>
 */
function forestas_revision_read( int $post_id ): array {
	$values = [];
	foreach ( array_keys( forestas_revision_fields( $post_id ) ) as $key ) {
		$value          = get_metadata( 'post', $post_id, $key, true );
		$values[ $key ] = in_array( $value, [ null, false, [] ], true ) ? '' : $value;
	}
	return $values;
}

/**
 * Dati conservati in una revisione, o null se è stata salvata prima di oc:9212 o è una copia automatica.
 *
 * @return array{fields: array<string, mixed>, baseline: bool}|null
 */
function forestas_revision_data( int $revision_id ): ?array {
	$data = get_metadata( 'post', $revision_id, FORESTAS_META_REVISION_DATA, true );
	return is_array( $data ) && is_array( $data['fields'] ?? null ) ? [ 'fields' => $data['fields'], 'baseline' => ! empty( $data['baseline'] ) ] : null;
}

/** Scrive in una revisione i dati che il contenuto ha adesso. */
function forestas_revision_store( int $revision_id, int $post_id, bool $baseline = false ): void {
	// update_metadata() e non update_post_meta(), che scriverebbe sul contenuto invece che sulla revisione
	update_metadata( 'post', $revision_id, FORESTAS_META_REVISION_DATA, wp_slash( [ 'fields' => forestas_revision_read( $post_id ), 'baseline' => $baseline ] ) );
}

/** Allinea una revisione al contenuto: i dati e i meta che WordPress conserva da sé (gli accordion). Il testo no. */
function forestas_revision_refresh( int $revision_id, int $post_id ): void {
	forestas_revision_store( $revision_id, $post_id );
	foreach ( wp_post_revision_meta_keys( (string) get_post_type( $post_id ) ) as $key ) {
		delete_metadata( 'post', $revision_id, $key );
		_wp_copy_post_meta( $post_id, $revision_id, $key );
	}
}

/** Revisione creata dal salvataggio in corso di un contenuto, 0 se non ne ha creata nessuna. */
function forestas_revision_in_progress( int $post_id, ?int $revision_id = null ): int {
	static $current = [];
	if ( null !== $revision_id ) {
		$current[ $post_id ] = $revision_id;
	}
	return $current[ $post_id ] ?? 0;
}

/** Vero se i due insiemi di valori sono uguali: un id può essere salvato come numero o come testo, e vuoto è come assente. */
function forestas_revision_same( array $a, array $b ): bool {
	$normalize = function ( array $values ): string {
		$values = array_filter( $values, fn( $value ): bool => '' !== $value );
		ksort( $values );
		array_walk_recursive(
			$values,
			function ( &$value ) {
				$value = (string) $value;
			}
		);
		return (string) wp_json_encode( $values );
	};
	return $normalize( $a ) === $normalize( $b );
}

/** Ultima revisione di un contenuto, senza le copie automatiche. */
function forestas_revision_last( int $post_id ): ?WP_Post {
	foreach ( wp_get_post_revisions( $post_id ) as $revision ) {
		if ( ! wp_is_post_autosave( $revision ) ) {
			return $revision;
		}
	}
	return null;
}

function forestas_revision_enabled( ?WP_Post $post ): bool {
	return $post && in_array( $post->post_type, FORESTAS_REVISION_TYPES, true ) && 'auto-draft' !== $post->post_status && wp_revisions_enabled( $post );
}

// Ogni revisione creata da un salvataggio riceve i dati. I riquadri li hanno già scritti (save_post viene prima); chi li
// scrive dopo il testo, come la sincronizzazione da Drupal, la traduzione di WPML e «Ripristina», li aggiorna qui sotto
add_action(
	'_wp_put_post_revision',
	function ( $revision_id, $post_id ) {
		if ( is_int( $revision_id ) && ! wp_is_post_autosave( $revision_id ) && forestas_revision_enabled( get_post( (int) $post_id ) ) ) {
			forestas_revision_store( $revision_id, (int) $post_id );
			doing_action( 'pre_post_update' ) || forestas_revision_in_progress( (int) $post_id, $revision_id );
		}
	},
	10,
	2
);
foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $forestas_hook ) {
	add_action(
		$forestas_hook,
		function ( $meta_ids, $post_id, $key ) {
			$post_id     = (int) $post_id;
			$revision_id = forestas_revision_in_progress( $post_id );
			// Cancellando il contenuto WordPress toglie prima le versioni e poi i campi: lì non c'è più niente da aggiornare
			if ( $revision_id && get_post( $revision_id ) && ( isset( forestas_revision_fields( $post_id )[ $key ] ) || in_array( $key, wp_post_revision_meta_keys( (string) get_post_type( $post_id ) ), true ) ) ) {
				forestas_revision_refresh( $revision_id, $post_id );
			}
		},
		10,
		3
	);
}
unset( $forestas_hook );

/**
 * Fine di una traduzione di WPML, che salva il testo e poi i campi. Se il testo è rimasto uguale WordPress non ha creato
 * la versione: si crea qui, con i campi tradotti. Se l'ha creata è già aggiornata, e non se ne aggiunge un'altra.
 *
 * @param mixed $post_id
 */
function forestas_revision_after_translation( $post_id ): void {
	if ( forestas_revision_enabled( get_post( (int) $post_id ) ) ) {
		wp_save_post_revision( (int) $post_id );
	}
}
add_action( 'wpml_pro_translation_completed', 'forestas_revision_after_translation' );

// Un dato cambiato basta a creare una versione, come il testo
add_filter(
	'wp_save_post_revision_post_has_changed',
	function ( $changed, WP_Post $last, WP_Post $post ) {
		if ( $changed || ! forestas_revision_enabled( $post ) ) {
			return $changed;
		}
		$data = forestas_revision_data( $last->ID );
		return null === $data || ! forestas_revision_same( $data['fields'], forestas_revision_read( $post->ID ) );
	},
	10,
	3
);

/**
 * Prima di una modifica: se nessuna versione dice com'è adesso il contenuto, la crea, così si può sempre tornare a
 * com'era. Serve ai contenuti importati, che non hanno versioni, e a quelli cambiati fuori dall'editor. Un'ultima
 * versione salvata prima di oc:9212 e uguale al contenuto riceve invece i dati che le mancano.
 *
 * Il salvataggio automatico di una bozza propria scrive nel contenuto ogni pochi secondi, e WordPress non ne fa versioni:
 * conta solo se non ce n'è ancora nessuna, perché cancellerebbe il testo di partenza.
 *
 * @param mixed $post_id
 */
function forestas_revision_ensure_baseline( $post_id ): void {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );
	forestas_revision_in_progress( $post_id, 0 );
	if ( ! forestas_revision_enabled( $post ) ) {
		return;
	}
	$last = forestas_revision_last( $post_id );
	if ( $last && defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	$same = (bool) $last;
	foreach ( $last ? array_keys( _wp_post_revision_fields( $post ) ) : [] as $field ) {
		$same = $same && normalize_whitespace( (string) $post->$field ) === normalize_whitespace( (string) $last->$field );
	}
	// Gli accordion, che WordPress conserva da sé
	$same = $same && ! wp_check_revisioned_meta_fields_have_changed( false, $last, $post );
	$data = $last ? forestas_revision_data( $last->ID ) : null;
	if ( $same && null === $data ) {
		forestas_revision_store( $last->ID, $post_id );
	} elseif ( ! $same || ! forestas_revision_same( $data['fields'], forestas_revision_read( $post_id ) ) ) {
		$revision_id = _wp_put_post_revision( $post );
		if ( is_int( $revision_id ) && $revision_id ) {
			forestas_revision_store( $revision_id, $post_id, true );
			// WordPress la firma con chi salva, che questo stato non l'ha scritto
			global $wpdb;
			$wpdb->update( $wpdb->posts, [ 'post_author' => $post->post_author ], [ 'ID' => $revision_id ] );
			clean_post_cache( $revision_id );
		}
	}
}
add_action( 'pre_post_update', 'forestas_revision_ensure_baseline' );

/**
 * Dopo «Aggiorna» la copia lasciata dall'anteprima è un doppione della versione appena creata, e starebbe fra le due da
 * confrontare: la schermata delle revisioni direbbe che il testo non è cambiato. Si toglie, come fa WordPress con una copia
 * uguale quando apre l'editor (wp-admin/edit-form-advanced.php). Una copia diversa resta: ha testo che non c'è altrove.
 *
 * Solo dal modulo dell'editor: ripristinando una copia automatica WordPress la legge ancora dopo il salvataggio.
 */
function forestas_revision_drop_preview_copy( int $post_id ): void {
	// phpcs:disable WordPress.Security.NonceVerification -- lo ha già controllato post.php
	$is_form = 'editpost' === ( $_POST['action'] ?? '' ) && absint( $_POST['post_ID'] ?? 0 ) === $post_id;
	// phpcs:enable
	$post = $is_form ? get_post( $post_id ) : null;
	$copy = forestas_revision_enabled( $post ) ? wp_get_post_autosave( $post_id, get_current_user_id() ) : false;
	if ( ! $copy ) {
		return;
	}
	foreach ( [ 'post_title', 'post_content', 'post_excerpt' ] as $field ) {
		if ( normalize_whitespace( $copy->$field ) !== normalize_whitespace( $post->$field ) ) {
			return;
		}
	}
	if ( forestas_accordion_revision_text( $copy ) === forestas_accordion_revision_text( $post ) ) {
		wp_delete_post_revision( $copy->ID );
	}
}
add_action( 'wp_after_insert_post', 'forestas_revision_drop_preview_copy', 20 );

/**
 * Un valore conservato come si può rimettere adesso: senza gli allegati cancellati nel frattempo dalla libreria.
 *
 * @param mixed $value
 * @return mixed
 */
function forestas_revision_usable_value( string $key, $value ) {
	if ( ! in_array( $key, FORESTAS_REVISION_MEDIA_FIELDS, true ) ) {
		return $value;
	}
	$exists = fn( $id ): bool => 'attachment' === get_post_type( (int) $id );
	return is_array( $value ) ? array_values( array_filter( $value, $exists ) ) : ( $exists( $value ) ? $value : '' );
}

/**
 * Campi che «Ripristina» lascia come sono adesso, qualunque cosa dica la versione. Su un contenuto pubblicato sono quelli
 * senza cui l'editor non lo farebbe pubblicare: il titolo di una slide, e le due date di un evento se quella di inizio manca
 * o viene dopo la fine. «Mostra nello slider» vuoto è una scelta mai fatta (la slide salvata da sé appena scritto il titolo):
 * il riquadro lo mostra spuntato e la home come non spuntato.
 *
 * @param array<string, mixed> $fields Campi della versione.
 * @return string[]
 */
function forestas_revision_untouched_fields( WP_Post $post, array $fields ): array {
	$published = in_array( $post->post_status, [ 'publish', 'future' ], true );
	$value     = fn( string $key ): string => is_scalar( $fields[ $key ] ?? '' ) ? (string) ( $fields[ $key ] ?? '' ) : '';
	$keys      = [];
	if ( 'evento' === $post->post_type && $published ) {
		if ( '' !== forestas_event_dates_error( $value( FORESTAS_META_EVENTO_INIZIO ), $value( FORESTAS_META_EVENTO_FINE ) ) ) {
			$keys = [ FORESTAS_META_EVENTO_INIZIO, FORESTAS_META_EVENTO_FINE ];
		}
	} elseif ( 'slide' === $post->post_type ) {
		if ( '' === $value( FORESTAS_META_SLIDE_VISIBLE ) ) {
			$keys[] = FORESTAS_META_SLIDE_VISIBLE;
		}
		if ( $published && forestas_slide_missing_fields( $value( FORESTAS_META_SLIDE_HEADING ), 'x' ) ) {
			$keys[] = FORESTAS_META_SLIDE_HEADING;
		}
	}
	return $keys;
}

/** Vero mentre WordPress rimette il testo di una versione in un contenuto. */
function forestas_revision_restoring( int $post_id, ?bool $restoring = null ): bool {
	static $current = [];
	if ( null !== $restoring ) {
		$current[ $post_id ] = $restoring;
	}
	return $current[ $post_id ] ?? false;
}
// WordPress non dice quando comincia un ripristino, ma solo lì chiede i campi di una revisione. Il filtro non li cambia:
// WordPress ne conserva il risultato, e varrebbe per tutte le versioni salvate dopo nella stessa richiesta
add_filter(
	'_wp_post_revision_fields',
	function ( $fields, $revision ) {
		if ( is_array( $revision ) && 'revision' === ( $revision['post_type'] ?? '' ) ) {
			forestas_revision_restoring( (int) $revision['post_parent'], true );
		}
		return $fields;
	},
	10,
	2
);
// Il testo di una slide pubblicata, come i campi qui sopra: se la versione non ne ha resta quello di adesso
add_filter(
	'wp_insert_post_data',
	function ( array $data, array $postarr ): array {
		$post_id = (int) ( $postarr['ID'] ?? 0 );
		if ( $post_id && forestas_revision_restoring( $post_id ) ) {
			forestas_revision_restoring( $post_id, false );
			if ( 'slide' === $data['post_type'] && in_array( $data['post_status'], FORESTAS_SLIDE_PUBLISHED, true ) && forestas_slide_missing_fields( 'x', wp_unslash( (string) $data['post_content'] ) ) ) {
				$data['post_content'] = wp_slash( (string) get_post_field( 'post_content', $post_id, 'raw' ) );
			}
		}
		return $data;
	},
	10,
	2
);

/**
 * Accordion di adesso, da rimettere dopo il ripristino di una versione salvata prima di oc:9212 che non ne ha: WordPress lo
 * cancellerebbe, e di quelle versioni non si sa se allora non c'era o se non era ancora conservato.
 *
 * @param array<string, mixed>|null $values
 * @return array<string, mixed>
 */
function forestas_revision_kept_accordion( int $post_id, ?array $values = null ): array {
	static $kept = [];
	if ( null !== $values ) {
		$kept[ $post_id ] = $values;
	}
	return $kept[ $post_id ] ?? [];
}
function forestas_revision_without_accordion( int $revision_id ): bool {
	return null === forestas_revision_data( $revision_id ) && ! metadata_exists( 'post', $revision_id, FORESTAS_ACCORDION_ITEMS );
}
add_action(
	'wp_restore_post_revision',
	function ( $post_id, $revision_id ) {
		$values = [];
		foreach ( forestas_revision_without_accordion( (int) $revision_id ) ? FORESTAS_REVISION_ACCORDION : [] as $key ) {
			$values[ $key ] = get_post_meta( (int) $post_id, $key, true );
		}
		forestas_revision_kept_accordion( (int) $post_id, array_filter( $values ) );
	},
	5,
	2
);

/**
 * «Ripristina»: dopo il testo, che rimette WordPress, riporta i dati della versione. Restano quelli di adesso se la
 * versione non li ha, se il campo è nato dopo, se i suoi file non sono più nella libreria, e nei casi di
 * forestas_revision_untouched_fields().
 *
 * @param mixed $post_id
 * @param mixed $revision_id
 */
function forestas_revision_restore( $post_id, $revision_id ): void {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );
	$data    = forestas_revision_data( (int) $revision_id );
	foreach ( forestas_revision_kept_accordion( $post_id ) as $key => $value ) {
		update_post_meta( $post_id, $key, wp_slash( $value ) );
	}
	if ( ! forestas_revision_enabled( $post ) ) {
		return;
	}
	$fields = array_intersect_key( $data['fields'] ?? [], forestas_revision_fields( $post_id ) );
	foreach ( array_diff_key( $fields, array_flip( forestas_revision_untouched_fields( $post, $fields ) ) ) as $key => $kept ) {
		$value = forestas_revision_usable_value( $key, $kept );
		if ( '' !== $value && [] !== $value ) {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		} elseif ( '' === $kept ) {
			delete_post_meta( $post_id, $key );
		}
	}
	// WordPress ha già creato la versione nuova prima che dati e accordion tornassero: si allinea. Se il testo era lo stesso
	// non l'ha creata, e si crea qui
	$revision_id = forestas_revision_in_progress( $post_id );
	if ( $revision_id ) {
		forestas_revision_refresh( $revision_id, $post_id );
	} else {
		wp_save_post_revision( $post_id );
	}
	// Un altro salvataggio con i dati a posto: WPML copia sull'inglese quelli condivisi e vede se è da aggiornare
	wp_update_post( [ 'ID' => $post_id ] );
	if ( forestas_home_is_home_page( $post_id ) && function_exists( 'wmwp_poi_selections_refresh' ) ) {
		wmwp_poi_selections_refresh();
	}
}
// Dopo WordPress, che a priorità 10 rimette gli accordion
add_action( 'wp_restore_post_revision', 'forestas_revision_restore', 20, 2 );

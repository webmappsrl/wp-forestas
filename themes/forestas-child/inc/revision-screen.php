<?php
/**
 * Pagina «Confronta le revisioni» (oc:9212): in cima la nota di chi ha salvato, e una riga per ogni dato cambiato fuori
 * dal testo (inc/revision-data.php), con i nomi della schermata di modifica e valori leggibili. Senza, «Ripristina»
 * cambierebbe foto e date che la pagina non mostra. L'Accordion ha già la sua riga (inc/accordion-admin.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Nome del file di un allegato, con la sua cartella se $path, o un avviso se non è più nella libreria. */
function forestas_revision_media_text( int $id, bool $path = false ): string {
	$file = 'attachment' === get_post_type( $id ) ? (string) get_post_meta( $id, '_wp_attached_file', true ) : '';
	return '' !== $file ? ( $path ? $file : wp_basename( $file ) ) : forestas_testo( 'File non più nella libreria', 'File no longer in the library' );
}

/**
 * Un valore conservato come lo legge una persona, una voce per riga.
 *
 * @param mixed $value
 * @param bool  $path  Con la cartella dei file: distingue due foto con lo stesso nome.
 */
function forestas_revision_field_text( string $key, $value, bool $path = false ): string {
	if ( in_array( $key, FORESTAS_REVISION_MEDIA_FIELDS, true ) ) {
		return implode( "\n", array_map( fn( $id ): string => forestas_revision_media_text( (int) $id, $path ), array_filter( (array) $value ) ) );
	}
	$text = is_scalar( $value ) ? (string) $value : '';
	switch ( $key ) {
		case FORESTAS_META_IN_EVIDENZA:
		case FORESTAS_META_SLIDE_VISIBLE:
			if ( '' === $text && FORESTAS_META_SLIDE_VISIBLE === $key ) {
				return ''; // scelta mai fatta: la slide salvata da sé appena scritto il titolo
			}
			return '1' === $text ? forestas_testo( 'Sì', 'Yes' ) : forestas_testo( 'No', 'No' );
		case FORESTAS_META_EVENTO_INIZIO:
		case FORESTAS_META_EVENTO_FINE:
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $text );
			return $date ? $date->format( 'd/m/Y' ) : $text;
		case FORESTAS_META_EVENTO_LUOGO:
			$lines = [];
			foreach ( FORESTAS_CAMPI_LUOGO as $part => $label ) {
				if ( is_array( $value ) && '' !== (string) ( $value[ $part ] ?? '' ) ) {
					$lines[] = "{$label}: {$value[ $part ]}";
				}
			}
			return implode( "\n", $lines );
		case FORESTAS_META_COLLEGAMENTI:
			return implode( "\n", array_map( fn( $link ): string => implode( ': ', array_filter( [ (string) ( $link['titolo'] ?? '' ), (string) ( $link['url'] ?? '' ) ], 'strlen' ) ), array_filter( (array) $value, 'is_array' ) ) );
		case FORESTAS_META_COLORE:
			return FORESTAS_COLORI_TEMATICI[ $text ] ?? $text;
		case FORESTAS_META_TESTATA:
			return 'titolo' === $text ? 'Solo titolo centrato' : 'Con immagine';
		case FORESTAS_META_SLIDE_SECTION:
			return isset( FORESTAS_SLIDE_SECTIONS[ $text ] ) ? forestas_testo( FORESTAS_SLIDE_SECTIONS[ $text ][0], FORESTAS_SLIDE_SECTIONS[ $text ][1] ) : $text;
		case FORESTAS_HOME_META_PREFIX . 'latest_mode':
			return forestas_home_latest_modes()[ $text ] ?? $text;
		case FORESTAS_HOME_META_PREFIX . 'area_overlay':
			$labels = function_exists( 'wmwp_app_overlays' ) ? array_column( wmwp_app_overlays( 'it' ), 'label', 'url' ) : [];
			return $labels[ $text ] ?? $text;
		case FORESTAS_HOME_META_PREFIX . 'poi_ids':
			$ids   = array_filter( array_map( 'intval', explode( ',', $text ) ) );
			$names = function_exists( 'wmwp_poi_names' ) ? (array) wmwp_poi_names( $ids, 'it' ) : [];
			return implode( "\n", array_map( fn( int $id ): string => (string) ( $names[ $id ] ?? '' ) ?: sprintf( forestas_testo( 'Punto di interesse %d', 'Point of interest %d' ), $id ), $ids ) );
	}
	return $text;
}

/**
 * Vero se una foto o un file ha preso il posto di un altro con lo stesso nome: senza la cartella sembrerebbe lo stesso.
 *
 * @param mixed $old
 * @param mixed $new
 */
function forestas_revision_same_names( string $key, $old, $new ): bool {
	if ( ! in_array( $key, FORESTAS_REVISION_MEDIA_FIELDS, true ) ) {
		return false;
	}
	$ids   = fn( $value ): array => array_map( 'intval', array_filter( (array) $value ) );
	$names = fn( array $list ): array => array_map( 'forestas_revision_media_text', $list );
	return (bool) array_intersect( $names( array_diff( $ids( $old ), $ids( $new ) ) ), $names( array_diff( $ids( $new ), $ids( $old ) ) ) );
}

/**
 * Nomi dei campi conservati di un contenuto, per l'avviso sulle versioni che non li hanno. Della Home solo le sezioni: i
 * campi sono una trentina, con il nome «Sezione: campo».
 *
 * @return string[]
 */
function forestas_revision_field_names( int $post_id ): array {
	return array_values( array_unique( array_map( fn( string $label ): string => explode( ': ', $label )[0], forestas_revision_fields( $post_id ) ) ) );
}

/**
 * Ultima versione prima di una copia automatica: ha i dati che il contenuto aveva allora. La copia di un'anteprima ha solo il
 * testo, e dopo «Aggiorna» resta fra le due versioni che la schermata confronta.
 */
function forestas_revision_before_autosave( WP_Post $autosave ): ?WP_Post {
	$is_older = false;
	foreach ( wp_get_post_revisions( $autosave->post_parent ) as $revision ) {
		if ( $is_older && ! wp_is_post_autosave( $revision ) ) {
			return $revision;
		}
		$is_older = $is_older || $autosave->ID === $revision->ID;
	}
	return null;
}

/**
 * Righe in più della schermata: la nota per prima, i dati dopo il testo.
 *
 * @param array<int, array{id: string, name: string, diff: string}> $fields
 * @param WP_Post|false $from Falso per la versione più vecchia, che non ha con chi confrontarsi.
 */
function forestas_revision_diff( array $fields, $from, WP_Post $to ): array {
	$post = 'revision' === $to->post_type ? get_post( $to->post_parent ) : $to;
	if ( ! $post || ! in_array( $post->post_type, FORESTAS_REVISION_TYPES, true ) ) {
		return $fields;
	}
	// Nella Home il testo è lo shortcode, che un redattore non vede nemmeno nell'editor (inc/site-pages.php)
	if ( 'page' === $post->post_type && ! current_user_can( 'manage_options' ) && forestas_home_is_home_page( $post->ID ) ) {
		$fields = array_values( array_filter( $fields, fn( array $field ): bool => 'post_content' !== $field['id'] ) );
	}
	// WordPress può confrontare anche con il contenuto stesso, che non è una revisione
	$read = fn( WP_Post $version ): ?array => 'revision' === $version->post_type ? forestas_revision_data( $version->ID ) : [ 'fields' => forestas_revision_read( $version->ID ), 'baseline' => false ];
	$new  = $read( $to );
	$from = $from instanceof WP_Post && wp_is_post_autosave( $from ) ? ( forestas_revision_before_autosave( $from ) ?? $from ) : $from;
	$old  = $from instanceof WP_Post ? $read( $from ) : [ 'fields' => array_fill_keys( array_keys( $new['fields'] ?? [] ), '' ), 'baseline' => false ];
	$row  = fn( string $id, string $name, string $text ): array => [ 'id' => $id, 'name' => $name, 'diff' => '<p>' . nl2br( esc_html( $text ) ) . '</p>' ];

	$missing = null === $new
		? forestas_testo( 'Non conservati in questa versione: ripristinandola restano quelli di adesso.', 'Not kept in this version: if you restore it, the current ones stay.' )
		: ( null === $old ? forestas_testo( 'La versione con cui la stai confrontando non li ha conservati: le differenze non si possono mostrare.', 'The version you are comparing with did not keep them: the differences cannot be shown.' ) : '' );
	if ( '' !== $missing ) {
		$names = forestas_revision_field_names( $post->ID );
		if ( null === $new && '' !== get_post_meta( $post->ID, FORESTAS_ACCORDION_ITEMS, true ) && forestas_revision_without_accordion( $to->ID ) ) {
			$names[] = 'Accordion';
		}
		if ( $names ) {
			$fields[] = $row( 'forestas_revision_data', forestas_testo( 'Altri dati', 'Other data' ), implode( ', ', $names ) . "\n" . $missing );
		}
	} else {
		// Un campo che una delle due versioni non conosceva ancora non si può confrontare
		foreach ( array_intersect_key( forestas_revision_fields( $post->ID ), $old['fields'], $new['fields'] ) as $key => $label ) {
			$path = forestas_revision_same_names( $key, $old['fields'][ $key ], $new['fields'][ $key ] );
			$diff = wp_text_diff(
				forestas_revision_field_text( $key, $old['fields'][ $key ], $path ),
				forestas_revision_field_text( $key, $new['fields'][ $key ], $path ),
				[ 'show_split_view' => true ]
			);
			if ( $diff ) {
				$fields[] = [ 'id' => $key, 'name' => $label, 'diff' => $diff ];
			}
		}
	}

	$note = forestas_revision_note( $to->ID );
	if ( '' === $note && ! empty( $new['baseline'] ) ) {
		$note = forestas_testo( 'Stato prima della modifica, conservato in automatico', 'State before the change, kept automatically' );
	}
	if ( '' !== $note ) {
		array_unshift( $fields, $row( 'forestas_revision_note', forestas_testo( 'Nota', 'Note' ), $note ) );
	}
	return $fields;
}
add_filter( 'wp_get_revision_ui_diff', 'forestas_revision_diff', 20, 3 );

/**
 * La data di una versione, sotto il nome di chi ha salvato. La traduzione italiana di WordPress ha la parola
 * «alle» nel formato senza proteggerla, e ogni lettera diventa un pezzo di data: «28 Dic 2026 amlunedìlunedìEurope/Rome 10:09».
 */
function forestas_revision_short_date( array $data, WP_Post $revision ): array {
	$format            = str_replace( ' alle ', ' \a\l\l\e ', _x( 'j M Y @ H:i', 'revision date short format' ) );
	$data['dateShort'] = date_i18n( $format, strtotime( $revision->post_modified ) );
	return $data;
}
add_filter( 'wp_prepare_revision_for_js', 'forestas_revision_short_date', 10, 2 );

add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( $screen && 'revision' === $screen->base ) {
			$text = forestas_testo( 'Ripristina riporta indietro testo, foto e dati di questa schermata. Non cambia categorie, tag, indirizzo della pagina, stato, data di pubblicazione e SEO.', 'Restore brings back the text, photos and data shown on this screen. It does not change categories, tags, page address, status, publication date and SEO.' );
			$post = get_post();
			if ( $post && in_array( $post->post_type, [ 'evento', 'slide' ], true ) && in_array( $post->post_status, [ 'publish', 'future' ], true ) ) {
				$text .= ' ' . forestas_testo( 'Se a questa versione manca qualcosa di obbligatorio per pubblicare, resta quello di adesso.', 'If this version lacks something required for publishing, the current one stays.' );
			}
			printf(
				'<div class="notice notice-info"><p>%s</p></div>',
				esc_html( $text )
			);
		}
	}
);

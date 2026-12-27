<?php
/**
 * Riquadro «Contenuti della home» (oc:9005): nella schermata di modifica della pagina Home e della sua traduzione, i
 * testi propri della home, uno per chiave di forestas_home_defaults(), raggruppati per sezione; nella Home italiana
 * anche le scelte che valgono per tutte le lingue (foto, overlay delle aree, POI in evidenza, ultimi contenuti). Card e
 * ordine dei due caroselli si decidono in Nova, nella Home dell'app (oc:9091). Un campo vuoto mostra il testo della
 * tavola (scritto accanto al campo).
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

/** Nella Home italiana: dove si cambiano i testi inglesi, con il link alla modifica della Home inglese (oc:9213). */
function forestas_home_english_note( int $post_id ): void {
	foreach ( (array) apply_filters( 'wpml_active_languages', null, [ 'skip_missing' => 0 ] ) as $code => $language ) {
		$english = 'en' === substr( (string) $code, 0, 2 ) ? (int) apply_filters( 'wpml_object_id', $post_id, 'page', false, $code ) : 0;
		if ( $english && $english !== $post_id ) {
			$url = add_query_arg( [ 'post' => $english, 'action' => 'edit', 'lang' => $code ], admin_url( 'post.php' ) );
			echo '<p>' . esc_html( forestas_testo( 'Qui si cambiano i testi italiani. Per quelli inglesi: ', 'The Italian texts are changed here. For the English ones: ' ) ) . '<a href="' . esc_url( $url ) . '">' . esc_html( forestas_testo( 'Modifica traduzione della Home in inglese', 'Edit the English translation of the Home' ) ) . '</a>.</p>';
			return;
		}
	}
}

/**
 * Nome di ogni sezione nel riquadro, per la prima parte della chiave dei suoi campi (`map_title` → `map`).
 *
 * @return array<string, string>
 */
function forestas_home_section_names(): array {
	return [
		'notices'     => forestas_testo( 'Avvisi', 'Notices' ),
		'slider'      => forestas_testo( 'Slider', 'Slider' ),
		'search'      => forestas_testo( 'Ricerca', 'Search' ),
		'areas'       => forestas_testo( 'Aree territoriali', 'Territorial areas' ),
		'map'         => forestas_testo( 'Mappa interattiva', 'Interactive map' ),
		'trails'      => forestas_testo( 'Catasto per attività', 'Trail register by activity' ),
		'itineraries' => forestas_testo( 'Catalogo di itinerari e cammini', 'Itineraries and walks catalogue' ),
		'poi'         => forestas_testo( 'Punti di interesse', 'Points of interest' ),
		'latest'      => forestas_testo( 'Ultimi contenuti in evidenza', 'Latest highlights' ),
	];
}

/**
 * Campi del riquadro che ogni versione della Home conserva (inc/revision-data.php), con il nome della sezione davanti:
 * «Titolo della sezione» da solo si ripeterebbe.
 *
 * @param bool $shared Anche le scelte che valgono per tutte le lingue, che stanno solo nella Home italiana.
 * @return array<string, string>
 */
function forestas_home_revision_fields( bool $shared ): array {
	$labels = [];
	foreach ( array_keys( forestas_home_defaults() ) as $key ) {
		$labels[ $key ] = forestas_home_field_label( $key );
	}
	if ( $shared ) {
		foreach ( forestas_home_image_fields() as $key => $field ) {
			$labels[ $key ] = $field['label'];
		}
		$labels += [
			'area_overlay' => forestas_testo( 'Aree della mappa', 'Map areas' ),
			'poi_ids'      => forestas_testo( 'Scelti dalla redazione', 'Chosen by the editors' ),
			'latest_mode'  => forestas_testo( 'Quali contenuti', 'Which contents' ),
		];
	}
	$sections = forestas_home_section_names();
	$fields   = [];
	foreach ( $labels as $key => $label ) {
		$section = 'area_overlay' === $key ? 'areas' : (string) strstr( $key, '_', true );
		$fields[ FORESTAS_HOME_META_PREFIX . $key ] = $sections[ $section ] . ': ' . $label;
	}
	return $fields;
}

/**
 * Il riquadro, raggruppato per sezione nell'ordine della home (richiesta del 30/11/2026): in ogni
 * gruppo i testi della sezione e, nella Home italiana, le scelte che valgono per tutte le lingue (foto, overlay, POI,
 * ultimi contenuti); nella Home inglese al loro posto una nota, perché la home le legge dall'italiana.
 */
function forestas_home_box( WP_Post $post ): void {
	$lang     = forestas_home_post_lang( $post->ID );
	$shared   = 'it' === $lang;
	$value    = fn( string $key ): string => (string) get_post_meta( $post->ID, FORESTAS_HOME_META_PREFIX . $key, true );
	$overlays = function_exists( 'wmwp_app_overlays' ) ? wmwp_app_overlays( $lang ) : [];
	// Scelte che valgono per tutte le lingue: nella Home italiana i campi, nell'inglese una nota
	$shared_only = function ( callable $fields ) use ( $shared ): callable {
		return function () use ( $shared, $fields ) {
			if ( $shared ) {
				$fields();
				return;
			}
			echo '<p class="description">' . esc_html( forestas_testo( 'Le scelte di questa sezione valgono per tutte le lingue: si cambiano nella Home italiana.', 'The choices of this section apply to all languages: change them in the Italian Home.' ) ) . '</p>';
		};
	};
	$slides   = function () {
		echo '<p class="description">' . esc_html( forestas_testo( 'Le slide si aggiungono, modificano e ordinano in ', 'Slides are added, edited and ordered in ' ) ) . '<a href="' . esc_url( admin_url( 'edit.php?post_type=slide' ) ) . '">' . esc_html( forestas_testo( 'Slide della home', 'Home slides' ) ) . '</a>.</p>';
	};
	$image    = fn( string $key, string $section ): callable => $shared_only( fn() => forestas_home_image_field( $key, (int) $value( $key ), $section ) );
	$names    = forestas_home_section_names();
	$map      = $names['map'];
	$trails   = $names['trails'];
	$walks    = $names['itineraries'];
	$sections = [
		[ $names['notices'], [ 'notices_all' ], null ],
		[ $names['slider'], [], $slides ],
		[ $names['search'], [ 'search_label', 'search_placeholder', 'search_button' ], null ],
		[ $names['areas'], [ 'areas_title' ], $shared_only( fn() => forestas_home_overlay_field( $value( 'area_overlay' ), $overlays ) ) ],
		[ $map, [ 'map_title', 'map_box_title', 'map_box_text', 'map_button' ], $image( 'map_image', $map ) ],
		[ $trails, [ 'trails_title', 'trails_text' ], $image( 'trails_image', $trails ) ],
		[ $walks, [ 'itineraries_title', 'itineraries_text' ], $image( 'itineraries_image', $walks ) ],
		[ $names['poi'], [ 'poi_title', 'poi_button' ], $shared_only( fn() => forestas_home_poi_pick_field( $value( 'poi_ids' ) ) ) ],
		[ $names['latest'], [ 'latest_title', 'latest_news', 'latest_know', 'latest_events' ], $shared_only( fn() => forestas_home_latest_mode_field( $value( 'latest_mode' ) ) ) ],
	];
	wp_nonce_field( FORESTAS_HOME_NONCE, FORESTAS_HOME_NONCE );
	echo '<p class="description">' . esc_html( forestas_testo( 'Un gruppo per sezione, nell\'ordine della home. Un testo vuoto mostra quello predefinito, scritto sotto il campo.', 'One group per section, in the order of the home. An empty text shows the default one, written below the field.' ) ) . '</p>';
	if ( $shared ) {
		forestas_home_english_note( $post->ID );
	}
	$defaults = forestas_home_defaults();
	foreach ( $sections as [ $legend, $keys, $extra ] ) {
		echo '<fieldset style="min-width:0;margin:0 0 16px;padding:8px 16px 4px;border:1px solid #dcdcde"><legend style="padding:0 6px"><strong>' . esc_html( $legend ) . '</strong></legend>';
		foreach ( $keys as $key ) {
			$max = FORESTAS_HOME_MAX_LENGTH[ $key ] ?? 120;
			$id  = 'forestas-home-' . $key;
			echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( forestas_home_field_label( $key ) ) . '</label><br>';
			if ( $max > 120 ) {
				printf( '<textarea class="widefat" rows="3" id="%1$s" name="forestas_home[%2$s]" maxlength="%3$d">%4$s</textarea>', esc_attr( $id ), esc_attr( $key ), (int) $max, esc_textarea( $value( $key ) ) );
			} else {
				printf( '<input type="text" class="widefat" id="%1$s" name="forestas_home[%2$s]" maxlength="%3$d" value="%4$s">', esc_attr( $id ), esc_attr( $key ), (int) $max, esc_attr( $value( $key ) ) );
			}
			echo '<span class="description">' . esc_html( forestas_testo( 'Predefinito: ', 'Default: ' ) . $defaults[ $key ][ $lang ] ) . '</span></p>';
		}
		if ( null !== $extra ) {
			$extra();
		}
		echo '</fieldset>';
	}
}

/**
 * Immagine del riquadro (oc:9213): anteprima, «Scegli immagine» e «Togli immagine» (assets/js/home-admin-image.js). L'id
 * dell'allegato sta in un campo nascosto; vuoto, la home mostra l'immagine del tema, e così l'anteprima.
 *
 * @param string $section Nome della sezione, che i pulsanti dicono allo screen reader.
 */
function forestas_home_image_field( string $key, int $image, string $section ): void {
	$field   = forestas_home_image_fields()[ $key ];
	$id      = 'forestas-home-' . str_replace( '_', '-', $key );
	$default = forestas_asset_url( 'assets/img/' . $field['default'] );
	// Un allegato cancellato dalla libreria non ha più indirizzo: la home mostra l'immagine del tema
	$chosen  = $image ? (string) wp_get_attachment_image_url( $image, 'medium' ) : '';
	$texts   = [
		'default' => forestas_testo( 'Immagine predefinita', 'Default image' ),
		'chosen'  => forestas_testo( 'Immagine scelta dalla redazione', 'Image chosen by the editors' ),
	];
	printf(
		'<div class="forestas-home-image" role="group" aria-labelledby="%1$s-label" aria-describedby="%1$s-help" data-default="%2$s" data-text-default="%3$s" data-text-chosen="%4$s" data-frame-title="%5$s"><p id="%1$s-label" style="margin-bottom:4px">%6$s</p><input type="hidden" id="%1$s" name="forestas_home[%7$s]" value="%8$s">',
		esc_attr( $id ),
		esc_url( $default ),
		esc_attr( $texts['default'] ),
		esc_attr( $texts['chosen'] ),
		esc_attr( $section . ': ' . $field['label'] ),
		esc_html( $field['label'] ),
		esc_attr( $key ),
		'' !== $chosen ? (int) $image : ''
	);
	printf( '<img src="%s" alt="" style="display:block;max-width:300px;height:auto">', esc_url( '' !== $chosen ? $chosen : $default ) );
	printf( '<p class="forestas-home-image__status" role="status" style="margin:4px 0">%s</p>', esc_html( '' !== $chosen ? $texts['chosen'] . ': ' . wp_basename( (string) get_attached_file( $image ) ) : $texts['default'] ) );
	printf(
		'<button type="button" class="button" data-image-act="choose">%1$s<span class="screen-reader-text"> (%3$s)</span></button> <button type="button" class="button-link button-link-delete" data-image-act="remove"%4$s>%2$s<span class="screen-reader-text"> (%3$s)</span></button>',
		esc_html( forestas_testo( 'Scegli immagine', 'Choose image' ) ),
		esc_html( forestas_testo( 'Togli immagine', 'Remove image' ) ),
		esc_html( $section ),
		'' !== $chosen ? '' : ' hidden'
	);
	printf( '<p class="description" id="%1$s-help">%2$s</p></div>', esc_attr( $id ), esc_html( $field['help'] ) );
}

/**
 * Overlay delle aree: dal config.json dello shard, per indirizzo (cambia fra ambienti, sul sito è stabile).
 *
 * @param list<array> $overlays Overlay dell'app con aree.
 */
function forestas_home_overlay_field( string $current, array $overlays ): void {
	echo '<p><label for="forestas-home-area-overlay">' . esc_html( forestas_testo( 'Aree della mappa', 'Map areas' ) ) . '</label><br><select id="forestas-home-area-overlay" style="max-width:100%" name="forestas_home[area_overlay]"><option value="">' . esc_html( forestas_home_overlay_auto_label( $overlays ) ) . '</option>';
	foreach ( $overlays as $overlay ) {
		if ( isset( $overlay['url'] ) ) {
			printf( '<option value="%1$s"%2$s>%3$s (%4$d)</option>', esc_attr( $overlay['url'] ), selected( $current, $overlay['url'], false ), esc_html( $overlay['label'] ), count( $overlay['areas'] ) );
		}
	}
	echo '</select></p>';
}

/** Scelte degli ultimi contenuti della home: valore → etichetta. La prima è la predefinita. */
function forestas_home_latest_modes(): array {
	return [
		'by_type' => forestas_testo( 'Una card per tipo: la news, il «da sapere» e l\'evento più recenti, più il più recente fra news e «da sapere»', 'One card per type: the latest news, "good to know" and event, plus the latest news or "good to know"' ),
		'latest'  => forestas_testo( 'I quattro più recenti, di qualunque tipo (data di pubblicazione)', 'The four most recent, of any type (publication date)' ),
	];
}

/** Scelta degli ultimi contenuti (vale per tutte le lingue). */
function forestas_home_latest_mode_field( string $current ): void {
	echo '<p><label for="forestas-home-latest-mode">' . esc_html( forestas_testo( 'Quali contenuti', 'Which contents' ) ) . '</label><br><select id="forestas-home-latest-mode" style="max-width:100%" name="forestas_home[latest_mode]">';
	foreach ( forestas_home_latest_modes() as $value => $label ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $current ?: 'by_type', $value, false ), esc_html( $label ) );
	}
	echo '</select></p>';
}

/**
 * POI in evidenza (vale per tutte le lingue, Rubens 30/11): fino a FORESTAS_HOME_POI_LIMIT, nell'ordine della home. I
 * scelti sono righe con l'id nascosto e i pulsanti «Su», «Giù», «Togli»; sotto, la ricerca per nome sulla rotta
 * `wmwp/v1/pois` del plugin, con «Aggiungi» per ogni risultato (assets/js/home-admin-poi.js). `poi_pick` dice al
 * salvataggio che il campo c'era, anche senza scelte.
 */
function forestas_home_poi_pick_field( string $current ): void {
	if ( ! function_exists( 'wmwp_poi_names' ) ) {
		return;
	}
	$chosen = array_values( array_filter( array_map( 'intval', explode( ',', $current ) ), fn( int $id ): bool => $id > 0 ) );
	// Nomi dal plugin (R16: il child non legge la copia dei POI da sé)
	$names  = (array) wmwp_poi_names( $chosen, 'it' );
	$texts  = [
		'up'      => forestas_testo( 'Su', 'Up' ),
		'down'    => forestas_testo( 'Giù', 'Down' ),
		'remove'  => forestas_testo( 'Togli', 'Remove' ),
		'add'     => forestas_testo( 'Aggiungi', 'Add' ),
		'results' => forestas_testo( '%d risultati', '%d results' ),
		'none'    => forestas_testo( 'Nessun punto di interesse con questo nome.', 'No point of interest with this name.' ),
		'full'    => sprintf( forestas_testo( 'Hai già scelto %d punti di interesse: togline uno per aggiungerne un altro.', 'You have already chosen %d points of interest: remove one to add another.' ), FORESTAS_HOME_POI_LIMIT ),
		'added'   => forestas_testo( 'Aggiunto: %s', 'Added: %s' ),
		'removed' => forestas_testo( 'Tolto: %s', 'Removed: %s' ),
		'moved'   => forestas_testo( '%1$s ora è al posto %2$d', '%1$s is now in position %2$d' ),
		'error'   => forestas_testo( 'Ricerca non disponibile: riprova fra poco.', 'Search not available: try again shortly.' ),
		'chosen'  => forestas_testo( 'già scelto', 'already chosen' ),
	];
	printf(
		'<div class="forestas-home-poi-pick" data-max="%1$d" data-rest="%2$s" data-texts="%3$s"><input type="hidden" name="forestas_home[poi_pick]" value="1">',
		(int) FORESTAS_HOME_POI_LIMIT,
		esc_url( rest_url( 'wmwp/v1/pois' ) ),
		esc_attr( (string) wp_json_encode( $texts ) )
	);
	echo '<p style="margin-bottom:4px" id="forestas-home-poi-pick-title">' . esc_html( forestas_testo( 'POI in evidenza', 'Featured POIs' ) ) . '</p><p class="description" style="margin-top:0">' . esc_html( sprintf( forestas_testo( 'Fino a %d, nell\'ordine della home: il primo è la card grande. I posti vuoti si riempiono da soli con i POI più recenti. La scelta vale anche per la home inglese.', 'Up to %d, in the order of the home: the first is the large card. Empty places fill themselves with the most recent POIs. The choice also applies to the English home.' ), FORESTAS_HOME_POI_LIMIT ) ) . '</p>';
	echo '<ol class="forestas-home-poi-pick__list" aria-labelledby="forestas-home-poi-pick-title">';
	foreach ( $chosen as $id ) {
		// Un POI tolto dallo shard non è più nella copia: resta in elenco per poterlo togliere, il salvataggio lo scarta
		$name = $names[ $id ] ?? sprintf( forestas_testo( 'POI %d (non più nello shard)', 'POI %d (no longer in the shard)' ), $id );
		printf(
			'<li data-id="%1$d" data-name="%2$s"><input type="hidden" name="forestas_home[poi_ids][]" value="%1$d"><span class="forestas-home-poi-pick__name">%3$s</span> <button type="button" class="button-link" data-poi-act="up">%4$s<span class="screen-reader-text"> %3$s</span></button> · <button type="button" class="button-link" data-poi-act="down">%5$s<span class="screen-reader-text"> %3$s</span></button> · <button type="button" class="button-link button-link-delete" data-poi-act="remove">%6$s<span class="screen-reader-text"> %3$s</span></button></li>',
			(int) $id,
			esc_attr( $name ),
			esc_html( $name ),
			esc_html( $texts['up'] ),
			esc_html( $texts['down'] ),
			esc_html( $texts['remove'] )
		);
	}
	echo '</ol>';
	printf(
		'<p><label for="forestas-home-poi-q">%1$s</label><br><input type="search" id="forestas-home-poi-q" class="regular-text" autocomplete="off"> <button type="button" class="button" data-poi-act="search">%2$s</button></p><p class="forestas-home-poi-pick__status" role="status"></p><ul class="forestas-home-poi-pick__results"></ul></div>',
		esc_html( forestas_testo( 'Cerca un punto di interesse per nome', 'Search a point of interest by name' ) ),
		esc_html( forestas_testo( 'Cerca', 'Search' ) )
	);
}

/**
 * Immagini del riquadro, con la foto del tema che la home mostra se non se ne sceglie una. Valgono per tutte le lingue
 * (forestas_home_option()). La misura minima è quella più grande a cui il sito mostra la foto, arrotondata (oc:9213).
 *
 * @return array<string, array{label: string, help: string, default: string}>
 */
function forestas_home_image_fields(): array {
	$help = fn( string $italian, string $english, string $size ): string => sprintf(
		/* translators: 1: dove si vede la foto, 2: misura minima */
		forestas_testo( '%1$s Orizzontale, almeno %2$s pixel; se è larga il doppio è più nitida sugli schermi ad alta densità. Se togli l\'immagine, dopo il salvataggio la home torna a quella predefinita.', '%1$s Landscape, at least %2$s pixels; twice as wide is sharper on high-density screens. If you remove the image, after saving the home page goes back to the default one.' ),
		forestas_testo( $italian, $english ),
		$size
	);
	return [
		'map_image'         => [
			'label'   => forestas_testo( 'Immagine della mappa', 'Map image' ),
			'help'    => $help( 'La figura della mappa nella sezione «Mappa interattiva» della home, dietro il riquadro con il testo.', 'The picture of the map in the "Interactive map" section of the home page, behind the box with the text.', '1300 × 450' ),
			'default' => 'home-map-preview.jpg',
		],
		'trails_image'      => [
			'label'   => forestas_testo( 'Foto della testata', 'Header photo' ),
			'help'    => $help( 'La foto dietro il titolo «Catasto per attività» della home, scurita per far leggere il testo.', 'The photo behind the "Trail register by activity" title of the home page, darkened so that the text can be read.', '1300 × 400' ),
			'default' => 'home-trails-head.jpg',
		],
		'itineraries_image' => [
			'label'   => forestas_testo( 'Foto della testata', 'Header photo' ),
			'help'    => $help( 'La foto dietro il titolo «Catalogo di itinerari e cammini» della home, scurita per far leggere il testo.', 'The photo behind the "Itineraries and walks catalogue" title of the home page, darkened so that the text can be read.', '1300 × 400' ),
			'default' => 'home-itineraries-head.jpg',
		],
	];
}

/**
 * Etichetta della scelta automatica dell'overlay delle aree, con il nome di quello che la home mostra oggi (il primo con
 * aree del config.json): la redazione vede cosa c'è in home senza aprirla.
 *
 * @param list<array{label: string}> $overlays Overlay dell'app con aree (wmwp_app_overlays()).
 */
function forestas_home_overlay_auto_label( array $overlays ): string {
	$first = (string) ( $overlays[0]['label'] ?? '' );
	return '' !== $first
		? sprintf( forestas_testo( 'Automatica: il primo dell\'app (oggi «%s»)', 'Automatic: the app\'s first (today "%s")' ), $first )
		: forestas_testo( 'Automatica: il primo dell\'app', 'Automatic: the app\'s first' );
}

/** Etichetta di un campo del riquadro. */
function forestas_home_field_label( string $key ): string {
	$labels = [
		'notices_all'        => [ 'Link a tutti gli avvisi', 'Link to all notices' ],
		'search_label'       => [ 'Etichetta del campo', 'Field label' ],
		'search_placeholder' => [ 'Esempio nel campo', 'Placeholder' ],
		'search_button'      => [ 'Pulsante', 'Button' ],
		'areas_title'        => [ 'Titolo della sezione', 'Section title' ],
		'map_title'          => [ 'Titolo della sezione', 'Section title' ],
		'map_box_title'      => [ 'Titolo del riquadro', 'Box title' ],
		'map_box_text'       => [ 'Testo del riquadro', 'Box text' ],
		'map_button'         => [ 'Pulsante', 'Button' ],
		'trails_title'       => [ 'Titolo della testata', 'Header title' ],
		'trails_text'        => [ 'Testo della testata', 'Header text' ],
		'itineraries_title'  => [ 'Titolo della testata', 'Header title' ],
		'itineraries_text'   => [ 'Testo della testata', 'Header text' ],
		'poi_title'          => [ 'Titolo della sezione', 'Section title' ],
		'poi_button'         => [ 'Pulsante', 'Button' ],
		'latest_title'       => [ 'Titolo della sezione', 'Section title' ],
		'latest_news'        => [ 'Pulsante delle news', 'News button' ],
		'latest_know'        => [ 'Pulsante dei «da sapere»', '"Good to know" button' ],
		'latest_events'      => [ 'Pulsante degli eventi', 'Events button' ],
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
	// Ultimi contenuti: solo una delle scelte; la predefinita non si salva, un valore sconosciuto lascia quella di prima
	if ( isset( $input['latest_mode'] ) && isset( forestas_home_latest_modes()[ (string) $input['latest_mode'] ] ) ) {
		'by_type' === $input['latest_mode'] ? delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'latest_mode' ) : update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'latest_mode', (string) $input['latest_mode'] );
	}
	// POI in evidenza: solo con il campo nel modulo (`poi_pick`, Home italiana); id della copia dei POI, senza doppioni, al
	// massimo FORESTAS_HOME_POI_LIMIT, nell'ordine inviato. Le selezioni del plugin si ricalcolano subito: la home le legge
	// Senza la copia dei POI (wmwp_poi_names() null) non si sa quali id esistono: la scelta resta com'era
	$sent  = array_values( array_unique( array_map( 'intval', array_filter( (array) ( $input['poi_ids'] ?? [] ), 'is_numeric' ) ) ) );
	$known = isset( $input['poi_pick'] ) && function_exists( 'wmwp_poi_names' ) ? wmwp_poi_names( $sent, 'it' ) : null;
	if ( null !== $known ) {
		$ids = array_slice( array_keys( $known ), 0, FORESTAS_HOME_POI_LIMIT );
		$ids ? update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'poi_ids', implode( ',', $ids ) ) : delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'poi_ids' );
		wmwp_poi_selections_refresh();
	}
	// Solo un overlay dell'app (le scelte della tendina): un indirizzo qualsiasi resta fuori. Solo con il campo nel modulo
	// (Home italiana) e con gli overlay dell'app letti: senza (plugin vecchio, config.json che non risponde) la scelta resta
	$known = function_exists( 'wmwp_app_overlays' ) ? array_column( wmwp_app_overlays( 'it' ), 'url' ) : [];
	if ( isset( $input['area_overlay'] ) && $known ) {
		$overlay = esc_url_raw( (string) $input['area_overlay'], [ 'http', 'https' ] );
		$overlay = in_array( $overlay, $known, true ) ? $overlay : '';
		'' === $overlay ? delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'area_overlay' ) : update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'area_overlay', $overlay );
	}
}

add_action(
	'save_post_page',
	function ( int $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST[ FORESTAS_HOME_NONCE ], $_POST['forestas_home'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_HOME_NONCE ] ) ), FORESTAS_HOME_NONCE )
			|| ! forestas_is_submitted_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! forestas_home_is_home_page( $post_id ) ) {
			return;
		}
		forestas_home_save_fields( $post_id, (array) wp_unslash( $_POST['forestas_home'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ripuliti in forestas_home_save_fields()
	}
);

// Script del riquadro: campi immagine, con la libreria media, e POI in evidenza
add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		global $post;
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || ! $post instanceof WP_Post || ! forestas_home_is_home_page( $post->ID ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'forestas-home-admin-image', get_stylesheet_directory_uri() . '/assets/js/home-admin-image.js', [ 'media-editor' ], forestas_versione(), true );
		wp_enqueue_script( 'forestas-home-admin-poi', get_stylesheet_directory_uri() . '/assets/js/home-admin-poi.js', [], forestas_versione(), true );
	}
);

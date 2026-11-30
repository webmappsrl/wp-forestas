<?php
/**
 * Riquadro «Contenuti della home» (oc:9005): nella schermata di modifica della pagina Home e della sua traduzione, i
 * testi propri della home, uno per chiave di forestas_home_defaults(), raggruppati per sezione; nella Home italiana
 * anche le scelte che valgono per tutte le lingue (foto, overlay delle aree, ordine delle card, POI in evidenza, ultimi
 * contenuti). Un campo vuoto mostra il testo della tavola (scritto accanto al campo).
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

/**
 * Il riquadro, raggruppato per sezione nell'ordine della home (Rubens, 30/11: «raggruppali meglio per sezione»): in ogni
 * gruppo i testi della sezione e, nella Home italiana, le scelte che valgono per tutte le lingue (foto, overlay, ordine
 * delle card, ultimi contenuti); nella Home inglese al loro posto una nota, perché la home le legge dall'italiana.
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
	$carousel = fn( string $key, string $image ): callable => $shared_only(
		function () use ( $key, $image, $value ) {
			forestas_home_image_field( $image, (int) $value( $image ) );
			forestas_home_card_order_fields( $key );
		}
	);
	$sections = [
		[ forestas_testo( 'Avvisi', 'Notices' ), [ 'notices_all' ], null ],
		[ forestas_testo( 'Slider', 'Slider' ), [], $slides ],
		[ forestas_testo( 'Ricerca', 'Search' ), [ 'search_label', 'search_placeholder', 'search_button' ], null ],
		[ forestas_testo( 'Aree territoriali', 'Territorial areas' ), [ 'areas_title' ], $shared_only( fn() => forestas_home_overlay_field( $value( 'area_overlay' ), $overlays ) ) ],
		[ forestas_testo( 'Mappa interattiva', 'Interactive map' ), [ 'map_title', 'map_box_title', 'map_box_text', 'map_button' ], $shared_only( fn() => forestas_home_image_field( 'map_image', (int) $value( 'map_image' ) ) ) ],
		[ forestas_testo( 'Catasto per attività', 'Trail register by activity' ), [ 'trails_title', 'trails_text' ], $carousel( 'trails', 'trails_image' ) ],
		[ forestas_testo( 'Catalogo di itinerari e cammini', 'Itineraries and walks catalogue' ), [ 'itineraries_title', 'itineraries_text' ], $carousel( 'itineraries', 'itineraries_image' ) ],
		[ forestas_testo( 'Punti di interesse', 'Points of interest' ), [ 'poi_title', 'poi_button' ], $shared_only( fn() => forestas_home_poi_pick_field( $value( 'poi_ids' ) ) ) ],
		[ forestas_testo( 'Ultimi contenuti in evidenza', 'Latest highlights' ), [ 'latest_title', 'latest_news', 'latest_know', 'latest_events' ], $shared_only( fn() => forestas_home_latest_mode_field( $value( 'latest_mode' ) ) ) ],
	];
	wp_nonce_field( FORESTAS_HOME_NONCE, FORESTAS_HOME_NONCE );
	echo '<p class="description">' . esc_html( forestas_testo( 'Un gruppo per sezione, nell\'ordine della home. Un testo vuoto mostra quello predefinito, scritto sotto il campo.', 'One group per section, in the order of the home. An empty text shows the default one, written below the field.' ) ) . '</p>';
	$defaults = forestas_home_defaults();
	foreach ( $sections as [ $legend, $keys, $extra ] ) {
		echo '<fieldset style="margin:0 0 16px;padding:8px 16px 4px;border:1px solid #dcdcde"><legend style="padding:0 6px"><strong>' . esc_html( $legend ) . '</strong></legend>';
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

/** Immagine del riquadro: un allegato della libreria media, vuoto = quella del tema. */
function forestas_home_image_field( string $key, int $image ): void {
	[ $label, $help ] = forestas_home_image_fields()[ $key ];
	$id               = 'forestas-home-' . str_replace( '_', '-', $key );
	echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><br>';
	printf( '<input type="number" min="0" id="%1$s" name="forestas_home[%2$s]" value="%3$s"> ', esc_attr( $id ), esc_attr( $key ), $image ? (int) $image : '' );
	echo '<button type="button" class="button" data-forestas-media="' . esc_attr( $id ) . '">' . esc_html( forestas_testo( 'Scegli dalla libreria', 'Choose from the library' ) ) . '</button>';
	if ( $image ) {
		echo '<br>' . wp_get_attachment_image( $image, 'medium' );
	}
	echo '<br><span class="description">' . esc_html( $help ) . '</span></p>';
}

/**
 * Overlay delle aree: dal config.json dello shard, per indirizzo (cambia fra ambienti, sul sito è stabile).
 *
 * @param list<array> $overlays Overlay dell'app con aree.
 */
function forestas_home_overlay_field( string $current, array $overlays ): void {
	echo '<p><label for="forestas-home-area-overlay">' . esc_html( forestas_testo( 'Aree della mappa', 'Map areas' ) ) . '</label><br><select id="forestas-home-area-overlay" name="forestas_home[area_overlay]"><option value="">' . esc_html( forestas_home_overlay_auto_label( $overlays ) ) . '</option>';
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
	echo '<p><label for="forestas-home-latest-mode">' . esc_html( forestas_testo( 'Quali contenuti', 'Which contents' ) ) . '</label><br><select id="forestas-home-latest-mode" name="forestas_home[latest_mode]">';
	foreach ( forestas_home_latest_modes() as $value => $label ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $current ?: 'by_type', $value, false ), esc_html( $label ) );
	}
	echo '</select></p>';
}

/**
 * Ordine delle card di un carosello (`trails`, `itineraries`, oc:9005): una riga per card con «Su» e «Giù», come i POI in
 * evidenza (Rubens, 30/11), e la posizione in un campo nascosto che assets/js/home-admin-order.js rinumera a ogni
 * spostamento. Il salvataggio legge le posizioni (forestas_home_save_fields()); le tipologie nuove arrivate dallo
 * shard vanno in fondo finché non si spostano.
 */
function forestas_home_card_order_fields( string $carousel ): void {
	if ( ! forestas_home_plugin_ready() ) {
		return;
	}
	$cards = 'trails' === $carousel ? forestas_home_activity_cards( 'it' ) : forestas_home_itinerary_cards( 'it' );
	if ( ! $cards ) {
		return;
	}
	$title = 'forestas-home-order-' . $carousel . '-title';
	echo '<p style="margin-bottom:4px" id="' . esc_attr( $title ) . '">' . esc_html( forestas_testo( 'Ordine delle card', 'Card order' ) ) . '</p><p class="description" style="margin-top:0">' . esc_html( forestas_testo( 'Sposta le card con «Su» e «Giù»: l\'ordine è quello della home. Una tipologia nuova va in fondo finché non la sposti.', 'Move the cards with "Up" and "Down": the order is the one of the home. A new type goes last until you move it.' ) ) . '</p>';
	printf(
		'<ol class="forestas-home-order" data-card-order="%1$s" data-moved="%2$s" aria-labelledby="%3$s">',
		esc_attr( $carousel ),
		esc_attr( forestas_testo( '%1$s ora è al posto %2$d', '%1$s is now in position %2$d' ) ),
		esc_attr( $title )
	);
	foreach ( array_values( $cards ) as $i => $card ) {
		printf(
			'<li data-name="%1$s"><input type="hidden" name="forestas_home[card_order][%2$s][%3$s]" value="%4$d"><span>%5$s</span> <button type="button" class="button-link" data-card-act="up">%6$s<span class="screen-reader-text"> %5$s</span></button> · <button type="button" class="button-link" data-card-act="down">%7$s<span class="screen-reader-text"> %5$s</span></button></li>',
			esc_attr( $card['name'] ),
			esc_attr( $carousel ),
			esc_attr( $card['id'] ),
			$i + 1,
			esc_html( $card['name'] ),
			esc_html( forestas_testo( 'Su', 'Up' ) ),
			esc_html( forestas_testo( 'Giù', 'Down' ) )
		);
	}
	echo '</ol><p class="forestas-home-order__status screen-reader-text" role="status"></p>';
}

/**
 * Nome italiano dei POI della copia del plugin, per id (per il campo dei POI in evidenza); vuoto senza copia.
 *
 * @return array<int, string>
 */
function forestas_home_poi_names(): array {
	$copy  = defined( 'WMWP_POI_SEARCH_OPTION' ) ? get_option( WMWP_POI_SEARCH_OPTION, null ) : null;
	$names = [];
	foreach ( is_array( $copy ) ? $copy : [] as $poi ) {
		$name = (array) ( $poi['name'] ?? [] );
		if ( (int) ( $poi['id'] ?? 0 ) > 0 ) {
			$names[ (int) $poi['id'] ] = (string) ( $name['it'] ?? reset( $name ) );
		}
	}
	return $names;
}

/**
 * POI in evidenza (vale per tutte le lingue, Rubens 30/11): fino a FORESTAS_HOME_POI_LIMIT, nell'ordine della home. I
 * scelti sono righe con l'id nascosto e i pulsanti «Su», «Giù», «Togli»; sotto, la ricerca per nome sulla rotta
 * `wmwp/v1/pois` del plugin, con «Aggiungi» per ogni risultato (assets/js/home-admin-poi.js). `poi_pick` dice al
 * salvataggio che il campo c'era, anche senza scelte.
 */
function forestas_home_poi_pick_field( string $current ): void {
	if ( ! function_exists( 'wmwp_poi_selections_refresh' ) ) {
		return;
	}
	$names  = forestas_home_poi_names();
	$chosen = array_values( array_filter( array_map( 'intval', explode( ',', $current ) ), fn( int $id ): bool => $id > 0 ) );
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
 * Immagini del riquadro: chiave → etichetta e aiuto. Valgono per tutte le lingue (forestas_home_option()).
 *
 * @return array<string, array{0: string, 1: string}>
 */
function forestas_home_image_fields(): array {
	return [
		'map_image'         => [ forestas_testo( 'Immagine di anteprima (id della libreria media)', 'Preview image (media library id)' ), forestas_testo( 'Vuoto: l\'anteprima della rete del tema.', 'Empty: the network preview of the theme.' ) ],
		'trails_image'      => [ forestas_testo( 'Foto della testata (id della libreria media)', 'Header photo (media library id)' ), forestas_testo( 'Vuoto: la foto del sito attuale.', 'Empty: the photo of the current site.' ) ],
		'itineraries_image' => [ forestas_testo( 'Foto della testata (id della libreria media)', 'Header photo (media library id)' ), forestas_testo( 'Vuoto: la foto del sito attuale.', 'Empty: the photo of the current site.' ) ],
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
	// Ordine delle card: per ogni carosello inviato, le card di oggi ordinate per numero (da 1 al numero di card; un numero
	// fuori intervallo o un identifier che non è una card non contano), a parità di numero quella che era prima, poi le
	// card senza numero nell'ordine di prima; si salva rinumerato da 1 a N, così due card non hanno mai lo stesso numero.
	// Senza i campi (Home inglese, plugin vecchio) l'ordine resta com'era
	if ( isset( $input['card_order'] ) && is_array( $input['card_order'] ) ) {
		$order = get_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'card_order', true );
		$order = is_array( $order ) ? $order : [];
		foreach ( [ 'trails' => 'forestas_home_activity_cards', 'itineraries' => 'forestas_home_itinerary_cards' ] as $carousel => $cards_of ) {
			$sent = $input['card_order'][ $carousel ] ?? null;
			$ids  = function_exists( $cards_of ) ? array_column( $cards_of( 'it' ), 'id' ) : [];
			if ( ! is_array( $sent ) || ! $ids ) {
				continue;
			}
			$count = count( $ids );
			$rank  = [];
			foreach ( $ids as $position => $id ) {
				$number      = isset( $sent[ $id ] ) && is_numeric( $sent[ $id ] ) ? (int) $sent[ $id ] : 0;
				$rank[ $id ] = [ $number >= 1 && $number <= $count ? $number : PHP_INT_MAX, $position ];
			}
			uasort( $rank, fn( array $a, array $b ): int => $a <=> $b );
			$order[ $carousel ] = array_combine( array_keys( $rank ), range( 1, $count ) );
		}
		$order ? update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'card_order', $order ) : delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'card_order' );
	}
	// Ultimi contenuti: solo una delle scelte; la predefinita non si salva, un valore sconosciuto lascia quella di prima
	if ( isset( $input['latest_mode'] ) && isset( forestas_home_latest_modes()[ (string) $input['latest_mode'] ] ) ) {
		'by_type' === $input['latest_mode'] ? delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'latest_mode' ) : update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'latest_mode', (string) $input['latest_mode'] );
	}
	// POI in evidenza: solo con il campo nel modulo (`poi_pick`, Home italiana); id della copia dei POI, senza doppioni, al
	// massimo FORESTAS_HOME_POI_LIMIT, nell'ordine inviato. Le selezioni del plugin si ricalcolano subito: la home le legge
	if ( isset( $input['poi_pick'] ) && function_exists( 'wmwp_poi_selections_refresh' ) ) {
		$known = forestas_home_poi_names();
		$ids   = array_values( array_unique( array_filter( array_map( 'intval', array_filter( (array) ( $input['poi_ids'] ?? [] ), 'is_numeric' ) ), fn( int $id ): bool => isset( $known[ $id ] ) ) ) );
		$ids   = array_slice( $ids, 0, FORESTAS_HOME_POI_LIMIT );
		$ids ? update_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'poi_ids', implode( ',', $ids ) ) : delete_post_meta( $post_id, FORESTAS_HOME_META_PREFIX . 'poi_ids' );
		wmwp_poi_selections_refresh();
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

// Scelta dell'immagine dalla libreria media: il pulsante apre wp.media e scrive l'id nel campo; campo dei POI in evidenza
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
		wp_enqueue_script( 'forestas-home-admin-order', get_stylesheet_directory_uri() . '/assets/js/home-admin-order.js', [], forestas_versione(), true );
		wp_enqueue_script( 'forestas-home-admin-poi', get_stylesheet_directory_uri() . '/assets/js/home-admin-poi.js', [], forestas_versione(), true );
	}
);

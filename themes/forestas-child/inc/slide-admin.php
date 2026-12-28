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
 * Salva i campi del riquadro di una slide, ripuliti: indirizzo che si apre (forestas_clean_link()), sezione solo fra FORESTAS_SLIDE_SECTIONS,
 * «mostra nello slider» «1» o «0».
 *
 * @param array<string, mixed> $input Valori del modulo: heading, link_url, link_text, section, visible.
 */
function forestas_slide_save_fields( int $post_id, array $input ): void {
	$written = trim( (string) ( $input['link_url'] ?? '' ) );
	$url     = forestas_clean_link( $written );
	if ( null === $url ) {
		// Un indirizzo che non si apre non si salva: resta quello di prima (oc:9212)
		$url = (string) get_post_meta( $post_id, FORESTAS_META_SLIDE_LINK_URL, true );
		if ( $url !== $written ) {
			forestas_editor_warn( $post_id, sprintf( forestas_testo( 'Il link del pulsante non è stato salvato: l\'indirizzo «%1$s» %2$s.', 'The button link was not saved: the address “%1$s” %2$s.' ), $written, forestas_link_problem( $written ) ) );
		}
	}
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

/**
 * Aiuto di un campo della slide nell'editor, in parole semplici per la redazione (oc:9201): $field è title (titolo del
 * post), text, heading, link_url, link_text, section, visible, image (immagine in evidenza) o order (ordinamento).
 * Categoria, visibilità e ordine la slide inglese li prende da quella italiana (`wpml-config.xml` del child,
 * `sync_page_ordering` in config/wpml.json).
 */
function forestas_slide_help( string $field ): string {
	switch ( $field ) {
		case 'title':
			return forestas_testo( 'Serve a ritrovare la slide nella dashboard. Nella home si vede il «Titolo visualizzato» del riquadro «Slide».', 'Used to find the slide in the dashboard. The home page shows the "Displayed title" of the "Slide" box.' );
		case 'text':
			return sprintf(
				/* translators: %d numero massimo di caratteri */
				forestas_testo( 'Obbligatorio per pubblicare la slide: il testo sotto il titolo, al massimo %d caratteri, spazi compresi. Grassetto, corsivo e link si vedono anche nella home.', 'Required to publish the slide: the text below the title, at most %d characters, spaces included. Bold, italics and links are shown on the home page too.' ),
				FORESTAS_SLIDE_TEXT_MAX
			);
		case 'heading':
			return sprintf(
				/* translators: %d numero massimo di caratteri */
				forestas_testo( 'Obbligatorio per pubblicare la slide: il titolo grande, al massimo %d caratteri. Il titolo del post resta per la dashboard.', 'Required to publish the slide: the large title, at most %d characters. The post title is for the dashboard.' ),
				FORESTAS_SLIDE_TITLE_MAX
			);
		case 'link_url':
			return forestas_testo( 'La pagina che apre il pulsante: un indirizzo del sito, come /sentieri/ (nella slide inglese /en/…), o un indirizzo completo, come https://… Se è vuoto, la slide non ha il pulsante.', 'The page the button opens: an address on this site, such as /sentieri/ (/en/… in the English slide), or a full address, such as https://… If it is empty, the slide has no button.' );
		case 'link_text':
			return forestas_testo( 'La scritta del pulsante, in poche parole, come «Scopri i sentieri». Se è vuoto, il pulsante dice «Scopri».', 'The button label, in a few words, such as "Discover the trails". If it is empty, the button says "Discover".' );
		case 'section':
			return forestas_testo( 'La scritta piccola sopra il titolo, con la riga colorata della sezione; con «Nessuna» la slide non ce l\'ha. La slide inglese prende la categoria da quella italiana: cambiala lì.', 'The small label above the title, with the coloured line of the section; with "None" the slide has none. The English slide takes the category from the Italian one: change it there.' );
		case 'visible':
			return forestas_testo( 'Senza la spunta la slide resta salvata ma non compare nella home. La slide inglese prende questa scelta da quella italiana: cambiala lì.', 'Unticked, the slide stays saved but does not appear on the home page. The English slide takes this choice from the Italian one: change it there.' );
		case 'image':
			return forestas_testo( 'La foto di sfondo della slide: orizzontale, larga almeno 1920 pixel, perché copre tutta la larghezza dello schermo. Titolo e testo stanno su una sfumatura scura in basso, che lascia chiara la parte alta della foto. Senza foto la slide non si vede nella home.', 'The background photo of the slide: landscape, at least 1920 pixels wide, because it covers the whole width of the screen. Title and text sit on a dark gradient at the bottom, which leaves the top of the photo clear. Without a photo the slide is not shown on the home page.' );
		case 'order':
			return forestas_testo( 'L\'ordine delle slide nella home: prima quella con il numero più basso; a parità di numero, quella creata prima. Si cambia anche dalla lista «Slide della home», trascinando le righe o con «Sposta su» e «Sposta giù»: la lista numera le slide da 1, e da lì una slide nuova, con 0, va in cima. La slide inglese prende l\'ordine da quella italiana.', 'The order of the slides on the home page: the lowest number comes first; with the same number, the one created first. It can also be changed from the "Home slides" list, by dragging the rows or with "Move up" and "Move down": the list numbers the slides from 1, and from then on a new slide, with 0, goes to the top. The English slide takes the order from the Italian one.' );
	}
	return '';
}

/** Paragrafo dell'aiuto di un campo della slide, con l'id a cui il campo rimanda (aria-describedby). */
function forestas_slide_help_html( string $field ): string {
	return sprintf( '<p class="description" id="forestas-slide-%1$s-help">%2$s</p>', esc_attr( $field ), esc_html( forestas_slide_help( $field ) ) );
}

/** Riquadro della slide nell'editor, con l'aiuto sotto ogni campo. */
function forestas_slide_box( WP_Post $post ): void {
	$value = fn( string $key ): string => (string) get_post_meta( $post->ID, $key, true );
	$lang  = 'it' === apply_filters( 'wpml_current_language', 'it' ) ? 0 : 1;
	wp_nonce_field( FORESTAS_SLIDE_NONCE, FORESTAS_SLIDE_NONCE );
	echo forestas_slide_notice_html( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML costruito con esc_html
	// Obbligatorio solo per pubblicare: aria-required e la scritta nell'etichetta, non l'attributo required, che
	// fermerebbe anche «Salva bozza»
	$field = function ( string $name, string $label, string $current, string $type = 'text', bool $required = false ) {
		printf(
			'<div class="forestas-slide-field"><label for="forestas-slide-%1$s"><strong>%2$s%6$s</strong></label><br><input type="text"%3$s class="widefat" id="forestas-slide-%1$s" name="forestas_slide[%1$s]" value="%4$s" maxlength="200" aria-describedby="forestas-slide-%1$s-help"%7$s>%5$s</div>',
			esc_attr( $name ),
			esc_html( $label ),
			// Un indirizzo può essere relativo (/itinerari/): type="url" lo rifiuterebbe e bloccherebbe il salvataggio
			'url' === $type ? ' inputmode="url"' : '',
			esc_attr( $current ),
			forestas_slide_help_html( $name ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
			$required ? ' ' . esc_html( forestas_testo( '(obbligatorio)', '(required)' ) ) : '',
			$required ? ' aria-required="true"' : ''
		);
	};
	$field( 'heading', forestas_testo( 'Titolo visualizzato', 'Displayed title' ), $value( FORESTAS_META_SLIDE_HEADING ), 'text', true );
	$field( 'link_url', forestas_testo( 'Indirizzo del pulsante', 'Button address' ), $value( FORESTAS_META_SLIDE_LINK_URL ), 'url' );
	$field( 'link_text', forestas_testo( 'Testo del pulsante', 'Button text' ), $value( FORESTAS_META_SLIDE_LINK_TEXT ) );
	echo '<div class="forestas-slide-field"><label for="forestas-slide-section"><strong>' . esc_html( forestas_testo( 'Categoria', 'Category' ) ) . '</strong></label><br><select id="forestas-slide-section" name="forestas_slide[section]" aria-describedby="forestas-slide-section-help"><option value="">' . esc_html( forestas_testo( 'Nessuna', 'None' ) ) . '</option>';
	foreach ( FORESTAS_SLIDE_SECTIONS as $key => $names ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $value( FORESTAS_META_SLIDE_SECTION ), $key, false ), esc_html( $names[ $lang ] ) );
	}
	echo '</select>' . forestas_slide_help_html( 'section' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
	printf(
		'<div class="forestas-slide-field"><label><input type="checkbox" id="forestas-slide-visible" name="forestas_slide[visible]" value="1"%1$s aria-describedby="forestas-slide-visible-help"> %2$s</label>%3$s</div>',
		checked( '0' !== $value( FORESTAS_META_SLIDE_VISIBLE ), true, false ),
		esc_html( forestas_testo( 'Mostra nello slider della home', 'Show in the home slider' ) ),
		forestas_slide_help_html( 'visible' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
	);
}

// Aiuti dei campi della slide fuori dal riquadro «Slide»: titolo del post, testo, immagine in evidenza e ordinamento,
// nella lingua della slide (oc:9201)
add_action(
	'edit_form_after_title',
	function ( WP_Post $post ) {
		if ( 'slide' === $post->post_type ) {
			echo forestas_slide_in_post_language( $post, fn() => forestas_slide_help_html( 'title' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
		}
	}
);
add_action(
	'edit_form_after_editor',
	function ( WP_Post $post ) {
		if ( 'slide' === $post->post_type ) {
			echo forestas_slide_in_post_language( $post, fn() => forestas_slide_help_html( 'text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
		}
	}
);
add_action(
	'page_attributes_misc_attributes',
	function ( WP_Post $post ) {
		if ( 'slide' === $post->post_type ) {
			echo forestas_slide_in_post_language( $post, fn() => forestas_slide_help_html( 'order' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito con esc_html
		}
	}
);
add_filter(
	'admin_post_thumbnail_html',
	function ( string $content, $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || 'slide' !== $post->post_type ) {
			return $content;
		}
		// Il link che sceglie l'immagine rimanda anche all'aiuto; con l'immagine già scelta WordPress gli dà la sua
		// descrizione («Fai clic sull'immagine…»), che resta prima
		$content = preg_match( '/id="set-post-thumbnail"[^>]*aria-describedby="/', $content )
			? (string) preg_replace( '/(id="set-post-thumbnail"[^>]*aria-describedby="[^"]*)"/', '$1 forestas-slide-image-help"', $content, 1 )
			: (string) preg_replace( '/id="set-post-thumbnail"/', 'id="set-post-thumbnail" aria-describedby="forestas-slide-image-help"', $content, 1 );
		return $content . forestas_slide_in_post_language( $post, fn() => forestas_slide_help_html( 'image' ) );
	},
	10,
	2
);

add_action(
	'save_post_slide',
	function ( int $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST[ FORESTAS_SLIDE_NONCE ], $_POST['forestas_slide'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_SLIDE_NONCE ] ) ), FORESTAS_SLIDE_NONCE )
			|| ! forestas_is_submitted_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = (array) wp_unslash( $_POST['forestas_slide'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ripuliti in forestas_slide_save_fields()
		// Un titolo visualizzato cambiato oltre il limite non si salva, come il testo: resta quello di prima (oc:9201)
		$old_title = (string) get_post_meta( $post_id, FORESTAS_META_SLIDE_HEADING, true );
		$new_title = sanitize_text_field( (string) ( $input['heading'] ?? '' ) );
		if ( ! forestas_slide_title_allowed( $new_title, $old_title ) ) {
			$input['heading'] = $old_title;
			forestas_slide_reject( $post_id, 'title', forestas_home_slide_title_text( $new_title ) );
		} elseif ( '' === forestas_home_slide_title_text( $new_title ) && in_array( get_post_status( $post_id ), FORESTAS_SLIDE_PUBLISHED, true ) ) {
			// Obbligatorio (oc:9201): una slide pubblicata non resta senza titolo; l'avviso lo prepara wp_insert_post_data
			$input['heading'] = $old_title;
		}
		forestas_slide_save_fields( $post_id, $input );
	}
);

/**
 * Testo della slide entro il limite della home (oc:9201): al massimo FORESTAS_SLIDE_TEXT_MAX caratteri visibili, contati
 * come il taglio della home (forestas_home_slide_text()). Un testo più lungo va bene solo se non è cambiato: le slide
 * di Drupal più lunghe si salvano se si cambia altro, e nella home si vedono tagliate con «…».
 */
function forestas_slide_text_allowed( string $new_html, string $old_html ): bool {
	return forestas_home_slide_text_length( $new_html ) <= FORESTAS_SLIDE_TEXT_MAX
		|| forestas_home_slide_text( $new_html ) === forestas_home_slide_text( $old_html );
}

/**
 * Titolo visualizzato entro il limite della home (oc:9201): al massimo FORESTAS_SLIDE_TITLE_MAX caratteri, contati come
 * il taglio della home (forestas_home_slide_title_text()). Un titolo più lungo va bene solo se non è cambiato.
 */
function forestas_slide_title_allowed( string $new, string $old ): bool {
	return mb_strlen( forestas_home_slide_title_text( $new ), 'UTF-8' ) <= FORESTAS_SLIDE_TITLE_MAX
		|| forestas_home_slide_title_text( $new ) === forestas_home_slide_title_text( $old );
}

/** Stati in cui una slide si vede nella home, o si vedrà: per pubblicarla servono titolo visualizzato e testo. */
const FORESTAS_SLIDE_PUBLISHED = [ 'publish', 'future' ];

/**
 * Campi obbligatori vuoti di una slide (oc:9201): «title» se il titolo visualizzato è vuoto, «text» se il testo non ha
 * caratteri visibili (spazi, paragrafi vuoti o solo un'immagine contano come vuoto), letti come la home.
 *
 * @return list<string>
 */
function forestas_slide_missing_fields( string $heading, string $content ): array {
	return array_values(
		array_filter(
			[
				'' === forestas_home_slide_title_text( $heading ) ? 'title' : '',
				'' === forestas_home_slide_text( $content ) ? 'text' : '',
			]
		)
	);
}

/**
 * Esegue $callback nella lingua della slide aperta nell'editor (oc:9201). forestas_testo() segue la lingua corrente di
 * WPML, che nel pannello, quando si caricano gli script e si stampano gli avvisi, è ancora quella scelta nella barra in
 * alto: una slide italiana aperta dopo aver guardato le inglesi avrebbe contatori e avviso in inglese e il riquadro
 * «Slide» in italiano. Senza lingua della slide (slide nuova) resta la lingua corrente.
 */
function forestas_slide_in_post_language( ?WP_Post $post, callable $callback ) {
	$lang = $post ? apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $post->ID, 'element_type' => 'post_slide' ] ) : null;
	return forestas_slide_in_language( is_string( $lang ) ? $lang : '', $callback );
}

/**
 * Esegue $callback con $lang come lingua corrente di WPML, e poi rimette quella di prima; con $lang vuota non cambia
 * nulla.
 */
function forestas_slide_in_language( string $lang, callable $callback ) {
	$previous = apply_filters( 'wpml_current_language', null );
	if ( '' === $lang || $lang === $previous ) {
		return $callback();
	}
	do_action( 'wpml_switch_language', $lang );
	try {
		return $callback();
	} finally {
		do_action( 'wpml_switch_language', $previous );
	}
}

/**
 * Ricorda per la pagina dopo il salvataggio un campo della slide non salvato (oc:9201): testo («text») e titolo
 * visualizzato («title») troppo lunghi, con il valore scartato per non perderlo, e i campi obbligatori vuoti
 * («missing», con l'elenco dei campi) finiscono nello stesso avviso; $draft dice che la slide è rimasta in bozza.
 *
 * @param string|list<string> $value
 */
function forestas_slide_reject( int $post_id, string $field, $value, bool $draft = false ): void {
	$key    = 'forestas_slide_too_long_' . get_current_user_id();
	$notice = get_transient( $key );
	if ( ! is_array( $notice ) || (int) $notice['post'] !== $post_id ) {
		$notice = [
			'post'  => $post_id,
			'draft' => false,
		];
	}
	$notice[ $field ] = $value;
	$notice['draft']  = $notice['draft'] || $draft;
	set_transient( $key, $notice, MINUTE_IN_SECONDS * 10 );
}

/**
 * Limite del testo nell'editor della slide (oc:9201): un testo cambiato oltre il limite non si salva, resta quello di
 * prima e la pagina dopo il salvataggio lo spiega (il testo scartato è nell'avviso, per non perderlo); gli altri campi
 * si salvano. Titolo visualizzato e testo sono anche obbligatori per pubblicare: una bozza si salva senza, una slide
 * nuova senza resta in bozza, una pubblicata tiene quelli di prima (il titolo lo rimette `save_post_slide`). Vale per
 * l'invio dall'editor (nonce del riquadro) e, per il limite, per il salvataggio automatico di una bozza; non per la
 * sincronizzazione da Drupal, per l'editor di traduzione di WPML (i testi lunghi li taglia la home) e per la modifica
 * rapida e in blocco dall'elenco delle slide. Il contatore di
 * assets/js/slide-admin.js disattiva già i pulsanti: questo è il controllo che non dipende dal browser.
 */
add_filter(
	'wp_insert_post_data',
	function ( array $data, array $postarr ) {
		if ( 'slide' !== ( $data['post_type'] ?? '' ) ) {
			return $data;
		}
		$post_id     = (int) ( $postarr['ID'] ?? 0 );
		$autosave    = defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE;
		$from_editor = isset( $_POST[ FORESTAS_SLIDE_NONCE ] )
			&& wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_SLIDE_NONCE ] ) ), FORESTAS_SLIDE_NONCE )
			&& forestas_is_submitted_post( $post_id );
		if ( ! $from_editor && ! $autosave ) {
			return $data;
		}
		// Un avviso vecchio non si mescola con quello di questo salvataggio: si cancella una volta per richiesta, così un
		// secondo passaggio sulla stessa slide nello stesso salvataggio non toglie quello che il primo ha scartato
		static $cleared = false;
		if ( ! $autosave && ! $cleared ) {
			delete_transient( 'forestas_slide_too_long_' . get_current_user_id() );
			$cleared = true;
		}
		$old        = $post_id ? (string) get_post_field( 'post_content', $post_id, 'raw' ) : '';
		$new        = wp_unslash( (string) $data['post_content'] ); // $data arriva con le barre di wp_slash()
		$publishing = in_array( $data['post_status'], FORESTAS_SLIDE_PUBLISHED, true );
		// Una slide non ancora pubblicata non si pubblica senza il suo testo o il suo titolo: resta in bozza
		$first = $publishing && ! in_array( get_post_status( $post_id ), FORESTAS_SLIDE_PUBLISHED, true );
		$draft         = false;
		$text_rejected = ! forestas_slide_text_allowed( $new, $old );
		if ( $text_rejected ) {
			$data['post_content'] = wp_slash( $old );
			$draft                = $first;
			if ( ! $autosave ) {
				forestas_slide_reject( $post_id, 'text', forestas_home_slide_text( $new ), $draft );
			}
		}
		if ( $publishing && ! $autosave ) {
			// Campi obbligatori vuoti, dopo i limiti: un testo o un titolo troppo lunghi restano quelli di prima (il titolo
			// lo rimette save_post_slide), che su una slide nuova sono vuoti. Il titolo conta solo se il riquadro «Slide» è
			// arrivato
			$input          = isset( $_POST['forestas_slide'] ) ? (array) wp_unslash( $_POST['forestas_slide'] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- letto solo come testo
			$heading        = sanitize_text_field( (string) ( $input['heading'] ?? '' ) );
			$old_heading    = $post_id ? (string) get_post_meta( $post_id, FORESTAS_META_SLIDE_HEADING, true ) : '';
			$title_rejected = null !== $input && ! forestas_slide_title_allowed( $heading, $old_heading );
			$missing        = forestas_slide_missing_fields(
				null === $input ? $old_heading . 'x' : ( $title_rejected ? $old_heading : $heading ),
				$text_rejected ? $old : $new
			);
			if ( $missing ) {
				$draft = $draft || $first;
				if ( ! $first && ! $text_rejected && in_array( 'text', $missing, true ) ) {
					$data['post_content'] = wp_slash( $old );
				}
				// Un campo scartato perché troppo lungo l'avviso lo spiega già: non si ripete come mancante
				$listed = array_values(
					array_diff( $missing, array_filter( [ $text_rejected ? 'text' : '', $title_rejected ? 'title' : '' ] ) )
				);
				forestas_slide_reject( $post_id, 'missing', $listed, $draft );
			}
		}
		if ( $draft ) {
			$data['post_status'] = 'draft';
		}
		return $data;
	},
	10,
	2
);

// Avviso nella pagina della slide salvata con testo o titolo troppo lunghi (il valore scartato da accorciare) o con i
// campi obbligatori vuoti. La chiave del transient dice «too_long» dal primo limite: vale per tutti e due i casi
add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		$post   = get_post();
		$key    = 'forestas_slide_too_long_' . get_current_user_id();
		$notice = $screen && 'post' === $screen->base && 'slide' === $screen->post_type && $post ? get_transient( $key ) : false;
		if ( ! is_array( $notice ) || (int) $notice['post'] !== $post->ID ) {
			return;
		}
		delete_transient( $key );
		forestas_slide_in_post_language( $post, fn() => forestas_slide_print_notice( $notice ) );
	}
);

/**
 * Avviso della pagina dopo un salvataggio con testo o titolo troppo lunghi, con il valore scartato, o con titolo e testo
 * obbligatori vuoti (oc:9201).
 */
function forestas_slide_print_notice( array $notice ): void {
	$fields = [
		'title' => [
			/* translators: %d numero massimo di caratteri */
			forestas_testo( 'Il titolo visualizzato non è stato salvato: supera i %d caratteri, spazi compresi. Gli altri campi sono stati salvati: accorcia il titolo e salva di nuovo.', 'The displayed title was not saved: it is longer than %d characters, spaces included. The other fields were saved: shorten the title and save again.' ),
			FORESTAS_SLIDE_TITLE_MAX,
			forestas_testo( 'Titolo non salvato:', 'Title not saved:' ),
		],
		'text'  => [
			/* translators: %d numero massimo di caratteri */
			forestas_testo( 'Il testo della slide non è stato salvato: supera i %d caratteri, spazi compresi. Gli altri campi sono stati salvati: accorcia il testo e salva di nuovo.', 'The slide text was not saved: it is longer than %d characters, spaces included. The other fields were saved: shorten the text and save again.' ),
			FORESTAS_SLIDE_TEXT_MAX,
			forestas_testo( 'Testo non salvato:', 'Text not saved:' ),
		],
	];
	$html = '';
	foreach ( $fields as $field => [ $message, $max, $label ] ) {
		if ( ! isset( $notice[ $field ] ) ) {
			continue;
		}
		$message = sprintf( $message, $max );
		$html   .= sprintf( '<p>%1$s</p><p><strong>%2$s</strong> %3$s</p>', esc_html( $message ), esc_html( $label ), esc_html( (string) $notice[ $field ] ) );
	}
	$missing = (array) ( $notice['missing'] ?? [] );
	if ( $missing ) {
		$names = [
			'title' => forestas_testo( 'il titolo visualizzato', 'the displayed title' ),
			'text'  => forestas_testo( 'il testo', 'the text' ),
		];
		$list  = implode( forestas_testo( ' e ', ' and ' ), array_intersect_key( $names, array_flip( $missing ) ) );
		$html .= '<p>' . esc_html(
			empty( $notice['draft'] )
				/* translators: %s campi mancanti, per esempio «il titolo visualizzato e il testo» */
				? sprintf( forestas_testo( 'Mancano campi obbligatori: %s. Sono rimasti quelli di prima; gli altri campi sono stati salvati.', 'Required fields are missing: %s. The previous ones were kept; the other fields were saved.' ), $list )
				/* translators: %s campi mancanti, per esempio «il titolo visualizzato e il testo» */
				: sprintf( forestas_testo( 'Mancano campi obbligatori per pubblicare: %s.', 'Required fields to publish are missing: %s.' ), $list )
		) . '</p>';
	}
	if ( ! empty( $notice['draft'] ) ) {
		$html .= '<p>' . esc_html( forestas_testo( 'La slide non è stata pubblicata: è in bozza.', 'The slide was not published: it is a draft.' ) ) . '</p>';
	}
	if ( '' !== $html ) {
		echo '<div class="notice notice-error">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pezzi passati da esc_html
	}
}

// Contatori dei caratteri del testo e del titolo visualizzato della slide (assets/js/slide-admin.js), con i testi nella
// lingua della slide
add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || ! $screen || 'slide' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script( 'forestas-slide-admin', get_stylesheet_directory_uri() . '/assets/js/slide-admin.js', [ 'jquery' ], forestas_versione(), true );
		$limits = forestas_slide_in_post_language( get_post(), 'forestas_slide_limit_texts' );
		wp_add_inline_script( 'forestas-slide-admin', 'window.forestasSlideLimit = ' . wp_json_encode( $limits ) . ';', 'before' );
		// Rosso scuro del pannello (#b32d2e): 5,5:1 sul grigio della pagina, il rosso degli avvisi (#d63638) ne fa 4,2.
		// La riga della spiegazione vuota resta nella pagina senza spazio: una regione role="status" nascosta con
		// display:none e mostrata insieme al testo non viene letta da tutti gli screen reader
		wp_add_inline_style( 'common', '.forestas-slide-field{margin:1em 0}.forestas-slide-counter{margin:.5em 0 0}.forestas-slide-counter.is-over,.forestas-slide-counter__status.is-over{color:#b32d2e;font-weight:600}.forestas-slide-counter__status:empty{margin:0}' );
	}
);

/**
 * Testi e massimi dei contatori dell'editor della slide (assets/js/slide-admin.js), nella lingua corrente (oc:9201).
 */
function forestas_slide_limit_texts(): array {
	return [
		'text'  => [
			'max'    => FORESTAS_SLIDE_TEXT_MAX,
			/* translators: %1$d caratteri del testo, %2$d massimo */
			'label'  => forestas_testo( 'Caratteri del testo: %1$d su %2$d, spazi compresi.', 'Text characters: %1$d of %2$d, spaces included.' ),
			/* translators: %d numero massimo di caratteri */
			'over'   => forestas_testo( 'Il testo supera i %d caratteri: accorcialo per poter salvare la slide.', 'The text is longer than %d characters: shorten it to save the slide.' ),
			/* translators: %d numero massimo di caratteri */
			'legacy' => forestas_testo( 'Il testo supera i %d caratteri e nella home si vede tagliato con «…». Se lo modifichi, accorcialo entro il limite.', 'The text is longer than %d characters and is shown cut with "…" on the home page. If you change it, keep it within the limit.' ),
			'empty'  => forestas_testo( 'Il testo è obbligatorio per pubblicare la slide.', 'The text is required to publish the slide.' ),
		],
		'title' => [
			'max'    => FORESTAS_SLIDE_TITLE_MAX,
			/* translators: %1$d caratteri del titolo, %2$d massimo */
			'label'  => forestas_testo( 'Caratteri del titolo: %1$d su %2$d, spazi compresi.', 'Title characters: %1$d of %2$d, spaces included.' ),
			/* translators: %d numero massimo di caratteri */
			'over'   => forestas_testo( 'Il titolo supera i %d caratteri: accorcialo per poter salvare la slide.', 'The title is longer than %d characters: shorten it to save the slide.' ),
			/* translators: %d numero massimo di caratteri */
			'legacy' => forestas_testo( 'Il titolo supera i %d caratteri e nella home si vede tagliato con «…». Se lo modifichi, accorcialo entro il limite.', 'The title is longer than %d characters and is shown cut with "…" on the home page. If you change it, keep it within the limit.' ),
			'empty'  => forestas_testo( 'Il titolo visualizzato è obbligatorio per pubblicare la slide.', 'The displayed title is required to publish the slide.' ),
		],
	];
}

/**
 * L'editor della slide ha solo ciò che la home mostra (forestas_home_slide_clean()): grassetto, corsivo, link. Il resto,
 * incollato, sparisce subito, così chi scrive vede quello che uscirà.
 */
function forestas_slide_editor_is_open(): bool {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'post' === $screen->base && 'slide' === $screen->post_type;
}
// Dopo inc/editor-buttons.php (priorità 100)
add_filter( 'mce_buttons', fn( array $buttons ): array => forestas_slide_editor_is_open() ? [ 'bold', 'italic', 'link', 'pastetext', 'undo', 'redo' ] : $buttons, 110 );
add_filter( 'mce_buttons_2', fn( array $buttons ): array => forestas_slide_editor_is_open() ? [] : $buttons, 110 );
add_filter( 'quicktags_settings', fn( array $settings ): array => forestas_slide_editor_is_open() ? [ 'buttons' => 'strong,em,link' ] + $settings : $settings, 110 );
add_filter( 'wp_editor_settings', fn( array $settings ): array => forestas_slide_editor_is_open() ? [ 'media_buttons' => false ] + $settings : $settings );
add_filter(
	'tiny_mce_before_init',
	function ( array $settings ): array {
		if ( ! forestas_slide_editor_is_open() ) {
			return $settings;
		}
		return [
			'valid_elements'   => 'p,br,strong/b,em/i,a[href|target|rel]',
			// Uno spazio dove finiva un titolo o una voce di elenco: senza, le parole si attaccano
			'paste_preprocess' => "function( plugin, args ) { args.content = args.content.replace( /<\\/(h[1-6]|li|div|td|th|blockquote)>/gi, ' $&' ); }",
		] + $settings;
	},
	110
);

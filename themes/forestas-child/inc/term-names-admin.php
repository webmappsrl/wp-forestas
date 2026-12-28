<?php
/**
 * Tag, categorie delle news e tipologie dei «da sapere» si creano dal pannello solo con il nome italiano e quello inglese
 * (oc:9214): il termine nasce già tradotto in WPML e il sito inglese non mostra nomi italiani.
 * - Si creano dalla pagina della tassonomia («Tag» o «Categorie» del menu della sua sezione), che ha il campo «Nome in inglese».
 * - Dentro un contenuto si scelgono quelli che esistono: un nome sconosciuto non viene creato, e un avviso lo dice.
 * Il controllo guarda solo l'invio di quei moduli: import, sincronizzazione, WP-CLI e WPML creano i termini come prima.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_TRANSLATED_TAXONOMIES = [ 'post_tag', 'category', 'tipologia_da_sapere' ];
const FORESTAS_TERM_ENGLISH_FIELD    = 'forestas_term_english';
const FORESTAS_TERM_ENGLISH_LANGUAGE = 'en-us'; // codice di WPML

/**
 * Vero se il modulo aperto o inviato è quello di WPML per tradurre un termine che c'è già. All'invio dal link «aggiungi
 * traduzione» arriva solo `icl_trid`: WPML disabilita il campo dell'originale, e un campo disabilitato non si invia.
 */
function forestas_is_term_translation(): bool {
	// phpcs:disable WordPress.Security.NonceVerification -- sola lettura; il nonce lo verifica WordPress prima di creare il termine
	return absint( $_GET['trid'] ?? 0 ) > 0 || absint( $_POST['icl_trid'] ?? 0 ) > 0 || absint( $_POST['icl_translation_of'] ?? 0 ) > 0;
	// phpcs:enable
}

/** Lingua del termine che si sta creando: quella scelta nel modulo di WPML, o quella del pannello. */
function forestas_new_term_language( string $taxonomy ): string {
	$chosen = sanitize_key( wp_unslash( (string) ( $_POST[ "icl_tax_{$taxonomy}_language" ] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- come sopra
	return '' !== $chosen ? $chosen : (string) apply_filters( 'wpml_current_language', 'it' );
}

/** Il campo «Nome in inglese» nel modulo «Aggiungi»: si inserisce dopo «Descrizione», dove WordPress mette i campi aggiunti. */
function forestas_term_english_field( string $taxonomy ): void {
	if ( forestas_is_term_translation() ) {
		return;
	}
	if ( ! in_array( forestas_new_term_language( $taxonomy ), [ 'it', 'all' ], true ) ) {
		printf(
			'<div class="notice notice-warning inline"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html( forestas_testo( 'Un termine nuovo si crea con il pannello in italiano.', 'New terms are created with the panel in Italian, with both the Italian and the English name.' ) ),
			esc_url( admin_url( 'edit-tags.php?taxonomy=' . $taxonomy . '&lang=it' ) ),
			esc_html( forestas_testo( 'Passa all\'italiano', 'Switch to Italian' ) )
		);
		return;
	}
	printf(
		'<div class="form-field form-required"><label for="%1$s">Nome in inglese</label><input type="text" name="%1$s" id="%1$s" value="" size="40" aria-required="true" aria-describedby="%1$s-help"><p id="%1$s-help">%2$s</p></div>',
		esc_attr( FORESTAS_TERM_ENGLISH_FIELD ),
		'Il nome che si vede sul sito inglese. È obbligatorio, anche quando è uguale a quello italiano.'
	);
}

/** Perché un termine non si può creare con quel nome inglese, o null se si può. */
function forestas_term_creation_error( string $english, string $taxonomy ): ?WP_Error {
	global $wpdb;
	$english = trim( $english );
	if ( '' === $english ) {
		// Codice di WordPress per il nome vuoto: tags.js segna in rosso i campi «form-required» senza testo solo con questo
		return new WP_Error( 'empty_term_name', 'Scrivi anche il nome in inglese.' );
	}
	$used = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT t.name FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id JOIN {$wpdb->prefix}icl_translations l ON l.element_id = tt.term_taxonomy_id AND l.element_type = %s WHERE tt.taxonomy = %s AND l.language_code = %s AND t.name = %s LIMIT 1",
			'tax_' . $taxonomy,
			$taxonomy,
			FORESTAS_TERM_ENGLISH_LANGUAGE,
			sanitize_term_field( 'name', $english, 0, $taxonomy, 'db' )
		)
	);
	return null === $used ? null : new WP_Error( 'forestas_term_english', sprintf( 'Il nome inglese «%s» è già usato: cerca nell\'elenco il termine che lo ha, oppure scrivine un altro.', $english ) );
}

/**
 * Prima di creare un termine: dal modulo «Aggiungi» servono i due nomi; «Aggiungi nuova categoria» dentro un contenuto non
 * ha dove scrivere l'inglese e viene rifiutata.
 *
 * @param string|WP_Error $term
 * @return string|WP_Error
 */
function forestas_term_names_guard( $term, string $taxonomy ) {
	if ( is_wp_error( $term ) || ! in_array( $taxonomy, FORESTAS_TRANSLATED_TAXONOMIES, true ) ) {
		return $term;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- il nonce lo ha verificato WordPress (wp_ajax_add_tag(), edit-tags.php)
	$action = (string) ( $_POST['action'] ?? '' );
	if ( 'add-' . $taxonomy === $action ) {
		return new WP_Error( 'forestas_term_english', sprintf( 'Un termine nuovo si crea dalla pagina «%s», con il nome italiano e quello inglese.', get_taxonomy( $taxonomy )->labels->menu_name ) );
	}
	if ( 'add-tag' !== $action || forestas_is_term_translation() ) {
		return $term;
	}
	if ( ! in_array( forestas_new_term_language( $taxonomy ), [ 'it', 'all' ], true ) ) {
		return new WP_Error( 'forestas_term_english', 'Un termine nuovo si crea in italiano, con il nome inglese accanto.' );
	}
	return forestas_term_creation_error( wp_unslash( (string) ( $_POST[ FORESTAS_TERM_ENGLISH_FIELD ] ?? '' ) ), $taxonomy ) ?? $term;
	// phpcs:enable
}

/** Crea la traduzione inglese di un termine italiano e la collega in WPML, sotto la traduzione dello stesso genitore. */
function forestas_create_english_term( int $term_id, string $english, string $taxonomy ): bool {
	global $wpdb, $sitepress;
	$term = get_term( $term_id, $taxonomy );
	if ( ! $term instanceof WP_Term || ! class_exists( 'WPML_Update_Term_Action' ) ) {
		return false;
	}
	$trid   = (int) apply_filters( 'wpml_element_trid', null, $term->term_taxonomy_id, 'tax_' . $taxonomy );
	$parent = $term->parent ? (int) apply_filters( 'wpml_object_id', $term->parent, $taxonomy, false, FORESTAS_TERM_ENGLISH_LANGUAGE ) : 0;
	$result = $trid ? ( new WPML_Update_Term_Action( $wpdb, $sitepress, [ 'term' => trim( $english ), 'taxonomy' => $taxonomy, 'lang_code' => FORESTAS_TERM_ENGLISH_LANGUAGE, 'trid' => $trid, 'parent' => $parent ] ) )->execute() : false;
	return is_array( $result ) && ! empty( $result['term_id'] );
}

/**
 * Dopo la creazione dal modulo «Aggiungi»: una categoria senza genitore va sotto «News» (fuori, il sito non la riconosce), poi
 * nasce la traduzione. Se non riesce si toglie anche il termine italiano: WordPress risponde con un errore e si riprova.
 */
function forestas_translate_new_term( int $term_id, int $term_taxonomy_id, string $taxonomy ): void {
	// phpcs:ignore WordPress.Security.NonceVerification -- come in forestas_term_names_guard()
	if ( 'add-tag' !== ( $_POST['action'] ?? '' ) || ! in_array( $taxonomy, FORESTAS_TRANSLATED_TAXONOMIES, true ) || forestas_is_term_translation() ) {
		return;
	}
	// La traduzione si crea nello stesso invio: senza toglierli, i due controlli si applicherebbero anche a lei
	remove_filter( 'pre_insert_term', 'forestas_term_names_guard', 10 );
	remove_action( 'created_term', 'forestas_translate_new_term', 10 );
	$news = 'category' === $taxonomy && ! get_term( $term_id, $taxonomy )->parent ? forestas_news_category_id() : 0;
	if ( $news ) {
		wp_update_term( $term_id, $taxonomy, [ 'parent' => $news ] );
	}
	if ( ! forestas_create_english_term( $term_id, wp_unslash( (string) ( $_POST[ FORESTAS_TERM_ENGLISH_FIELD ] ?? '' ) ), $taxonomy ) ) { // phpcs:ignore WordPress.Security -- ripulito da wp_insert_term()
		wp_delete_term( $term_id, $taxonomy );
	}
	forestas_guard_term_creation();
}

/** Id della categoria «News», il genitore di tutte le altre; quella italiana se il pannello mostra tutte le lingue. */
function forestas_news_category_id(): int {
	$news = (int) ( forestas_news_category()->term_id ?? 0 );
	return $news && 'all' === apply_filters( 'wpml_current_language', 'it' ) ? (int) apply_filters( 'wpml_object_id', $news, 'category', true, 'it' ) : $news;
}

/** Accende i controlli sulla creazione dei termini: solo nel pannello, mai per WP-CLI o per il sito. */
function forestas_guard_term_creation(): void {
	add_filter( 'pre_insert_term', 'forestas_term_names_guard', 10, 2 );
	add_action( 'created_term', 'forestas_translate_new_term', 10, 3 );
}
add_action( 'admin_init', 'forestas_guard_term_creation' );

foreach ( FORESTAS_TRANSLATED_TAXONOMIES as $forestas_taxonomy ) {
	add_action( "{$forestas_taxonomy}_add_form_fields", 'forestas_term_english_field', 1 );
}
unset( $forestas_taxonomy );

/* Categoria nuova: «News» già scelta come genitore, senza «Nessuno». */
add_filter(
	'taxonomy_parent_dropdown_args',
	fn( array $args, string $taxonomy, string $context ): array => 'category' === $taxonomy && 'new' === $context ? [ 'selected' => forestas_news_category_id(), 'show_option_none' => '' ] + $args : $args,
	10,
	3
);

/* «+ Aggiungi nuova categoria» dentro un contenuto: rifiutata da forestas_term_names_guard(), quindi non si mostra. */
foreach ( [ 'admin_head-post.php', 'admin_head-post-new.php' ] as $forestas_hook ) {
	add_action( $forestas_hook, fn() => print( '<style>#category-adder{display:none}</style>' ) );
}
unset( $forestas_hook );

/**
 * Traducendo una news WPML crea la categoria inglese che manca, ma senza genitore: fuori da «News» inglese, e nel pannello esce il suo avviso
 * «Alcuni termini non sono sincronizzati», che un redattore non sa risolvere (oc:9212). Si allinea subito, con la funzione di WPML.
 */
function forestas_sync_category_parents(): void {
	if ( ! function_exists( 'wpml_get_hierarchy_sync_helper' ) ) {
		return;
	}
	$helper = wpml_get_hierarchy_sync_helper( 'term' );
	$helper->clean_cache();
	$helper->sync_element_hierarchy( 'category', 'it' );
	clean_taxonomy_cache( 'category' );
}
add_action( 'created_category', 'forestas_sync_category_parents' );

/**
 * Perché un termine non può prendere quel nome, o null se può (oc:9212). WordPress rifiuta un nome che c'è già solo quando si crea: rinominando
 * nascerebbero due tag uguali, e chi scrive non saprebbe quale scegliere. La «News» doppia non conta: un redattore non la vede.
 */
function forestas_term_rename_error( int $term_id, string $taxonomy, string $name ): ?string {
	global $wpdb;
	$name    = trim( $name );
	$term    = get_term( $term_id, $taxonomy );
	$ignored = 'category' === $taxonomy ? [ $term_id, ...forestas_hidden_category_ids() ] : [ $term_id ];
	if ( '' === $name || ! $term instanceof WP_Term || $name === $term->name ) {
		return null;
	}
	$language = apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $term->term_taxonomy_id, 'element_type' => $taxonomy ] );
	$used     = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT t.term_id, t.name FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id JOIN {$wpdb->prefix}icl_translations l ON l.element_id = tt.term_taxonomy_id AND l.element_type = %s WHERE tt.taxonomy = %s AND l.language_code = %s AND t.name = %s AND NOT FIND_IN_SET( t.term_id, %s ) LIMIT 1",
			'tax_' . $taxonomy,
			$taxonomy,
			(string) $language,
			sanitize_term_field( 'name', $name, 0, $taxonomy, 'db' ),
			implode( ',', $ignored )
		)
	);
	/* translators: %s nome del termine */
	return $used ? sprintf( forestas_testo( 'Il nome «%s» c\'è già. Usa quello, oppure scrivine un altro.', 'The name "%s" already exists. Use that one, or write another.' ), $used->name ) : null;
}

/** Ferma il salvataggio di un termine rinominato come un altro: nella sua pagina e in «Modifica rapida», che mostra il testo accanto ai campi. */
function forestas_stop_duplicate_term_name(): void {
	// phpcs:disable WordPress.Security -- non salva nulla: nonce e permessi li verifica chi salva
	$action = (string) ( $_POST['action'] ?? '' );
	if ( ! is_user_logged_in() || ! in_array( $action, [ 'editedtag', 'inline-save-tax' ], true ) ) {
		return;
	}
	$taxonomy = sanitize_key( (string) ( $_POST['taxonomy'] ?? '' ) );
	$error    = in_array( $taxonomy, FORESTAS_TRANSLATED_TAXONOMIES, true )
		? forestas_term_rename_error( absint( $_POST['tag_ID'] ?? $_POST['tax_ID'] ?? 0 ), $taxonomy, wp_unslash( (string) ( $_POST['name'] ?? '' ) ) )
		: null;
	// phpcs:enable
	if ( null !== $error ) {
		wp_die( esc_html( $error ), '', wp_doing_ajax() ? [] : [ 'response' => 200, 'back_link' => true ] );
	}
}
add_action( 'admin_init', 'forestas_stop_duplicate_term_name' );

/**
 * Divide i nomi scritti nel riquadro di una tassonomia fra quelli che esistono e quelli che non esistono, nel loro ordine.
 * Un termine con le virgole nel nome («GPS, GPX, GIS e cartografia») torna come slug: WordPress divide la stringa alle
 * virgole, e con il nome intero il contenuto perderebbe il termine a ogni salvataggio.
 *
 * @param string $names Nomi separati da virgole, con le barre di $_POST.
 * @return array{known: list<string>, unknown: list<string>}
 */
function forestas_known_terms( string $names, string $taxonomy ): array {
	global $wpdb;
	// Il riquadro toglie gli spazi intorno alle virgole: si confronta senza
	$pack  = fn( string $text ): string => ',' . trim( (string) preg_replace( '/\s*,\s*/', ',', $text ), " \n\r\t," ) . ',';
	$names = $pack( str_replace( _x( ',', 'tag delimiter' ), ',', $names ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT t.name, t.slug FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt USING ( term_id ) WHERE tt.taxonomy = %s AND t.name LIKE %s ORDER BY LENGTH( t.name ) DESC", $taxonomy, '%,%' ) );
	foreach ( $rows as $row ) {
		$names = str_replace( $pack( wp_slash( wp_specialchars_decode( $row->name, ENT_QUOTES ) ) ), ',' . $row->slug . ',', $names );
	}
	$split = [ 'known' => [], 'unknown' => [] ];
	foreach ( array_filter( array_map( 'trim', explode( ',', $names ) ), fn( $name ) => '' !== $name ) as $name ) {
		$split[ term_exists( $name, $taxonomy ) ? 'known' : 'unknown' ][] = $name;
	}
	return $split;
}

/**
 * Toglie dall'invio di un contenuto (scheda, modifica rapida, modifica di gruppo) i termini che non esistono, prima che
 * WordPress li crei. Farlo qui e non su `pre_insert_term` serve anche agli altri: al primo termine che dà errore
 * wp_set_object_terms() si ferma e perde quelli che seguono.
 */
function forestas_filter_submitted_terms(): void {
	if ( ! is_user_logged_in() ) {
		return; // `admin_init` parte anche per chi chiama admin-ajax.php senza accesso
	}
	// phpcs:disable WordPress.Security -- toglie voci dall'invio e basta: nonce e permessi li verifica chi salva
	$unknown = [];
	foreach ( [ &$_POST, &$_GET, &$_REQUEST ] as &$input ) {
		foreach ( FORESTAS_TRANSLATED_TAXONOMIES as $taxonomy ) {
			if ( ! is_array( $input['tax_input'] ?? null ) || ! is_string( $input['tax_input'][ $taxonomy ] ?? null ) ) {
				continue;
			}
			$split = forestas_known_terms( $input['tax_input'][ $taxonomy ], $taxonomy );
			$input['tax_input'][ $taxonomy ] = implode( ',', $split['known'] );
			if ( $split['unknown'] ) {
				$unknown[ $taxonomy ] = $split['unknown'];
			}
		}
	}
	unset( $input );
	// phpcs:enable
	if ( ! $unknown ) {
		return;
	}
	$unknown = wp_unslash( $unknown );
	// «Modifica rapida» non ricarica la pagina: WordPress mostra accanto ai campi il testo di chi si ferma prima di salvare
	if ( wp_doing_ajax() && 'inline-save' === ( $_POST['action'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- non salva nulla
		wp_die( implode( ' ', array_map( 'forestas_unknown_terms_message', $unknown, array_keys( $unknown ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito
	}
	set_transient( 'forestas_unknown_terms_' . get_current_user_id(), $unknown, 10 * MINUTE_IN_SECONDS );
}
add_action( 'admin_init', 'forestas_filter_submitted_terms' );

/** «Non aggiunti … perché non esistono», con i nomi e il link alla pagina dove si creano (HTML già pulito). */
function forestas_unknown_terms_message( array $names, string $taxonomy ): string {
	$object = get_taxonomy( $taxonomy );
	return sprintf(
		'<strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a>%5$s',
		/* translators: %s nomi fra virgolette */
		esc_html( sprintf( forestas_testo( 'Non aggiunti al contenuto perché non esistono: %s.', 'Not added to the content because they do not exist: %s.' ), implode( ', ', array_map( fn( $name ) => '«' . $name . '»', $names ) ) ) ),
		esc_html( forestas_testo( 'Creali prima nella pagina', 'Create them first on the page' ) ),
		esc_url( admin_url( 'edit-tags.php?taxonomy=' . $taxonomy ) ),
		esc_html( $object ? $object->labels->menu_name : $taxonomy ),
		esc_html( forestas_testo( ', con il nome italiano e quello inglese, poi sceglili qui.', ', with the Italian and the English name, then choose them here.' ) )
	);
}

/** L'avviso nella pagina che si apre dopo il salvataggio, una volta sola. */
function forestas_unknown_terms_notice(): void {
	$key     = 'forestas_unknown_terms_' . get_current_user_id();
	$unknown = get_transient( $key );
	if ( ! is_array( $unknown ) || ! $unknown ) {
		return;
	}
	delete_transient( $key );
	foreach ( $unknown as $taxonomy => $names ) {
		printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', forestas_unknown_terms_message( (array) $names, (string) $taxonomy ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- già pulito
	}
}
add_action( 'admin_notices', 'forestas_unknown_terms_notice' );

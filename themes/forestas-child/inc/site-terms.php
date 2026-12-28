<?php
/**
 * Le categorie che reggono il sito, per un redattore (oc:9212). Il sito mostra solo le news della categoria News, che trova
 * dal suo indirizzo: una news pubblicata fuori da News non si vedrebbe da nessuna parte. Alcune pagine leggono una categoria
 * precisa (schede di News e «Da sapere», `_wpf_griglia` e `_wpf_pulsante`): cancellandola resterebbero vuote.
 *
 * Un redattore non cambia nemmeno l'indirizzo di una categoria o di un tag che esiste: a differenza dei contenuti, WordPress
 * non porta il vecchio indirizzo al nuovo, e i link già scritti («Leggi le F.A.Q.» nella Home) darebbero 404. Le opzioni di
 * Impreza non le vede: header, template e footer valgono per tutte le news di quella categoria. Con loro va via anche il suo «SEO» della
 * categoria, che nessuna usa.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Una categoria in tutte le lingue. @return list<int> */
function forestas_category_translation_ids( int $term_id ): array {
	$trid         = apply_filters( 'wpml_element_trid', null, $term_id, 'tax_category' );
	$translations = $trid ? (array) apply_filters( 'wpml_get_element_translations', null, $trid, 'tax_category' ) : [];
	return array_values( array_unique( [ $term_id, ...array_map( fn( $translation ): int => (int) $translation->term_id, array_values( $translations ) ) ] ) );
}

/** La categoria News in tutte le lingue. @return list<int> */
function forestas_news_term_ids(): array {
	return forestas_category_translation_ids( (int) get_option( 'default_category' ) );
}

/** La sottocategoria «News» arrivata da Drupal, in tutte le lingue: ha lo stesso slug di News, e per chi legge è la stessa. @return list<int> */
function forestas_news_twin_ids(): array {
	global $wpdb;
	static $ids = null;
	if ( null === $ids ) {
		$twins = $wpdb->get_col( $wpdb->prepare( "SELECT t.term_id FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = 'category' AND tt.parent > 0 AND t.slug = %s", FORESTAS_NEWS_CATEGORIA ) );
		$ids   = array_merge( ...array_map( fn( $twin ): array => forestas_category_translation_ids( (int) $twin ), $twins ) );
	}
	return $ids;
}

/** «Senza categoria», creata da WordPress all'installazione: nessuna news la usa. */
const FORESTAS_UNCATEGORIZED_ID = 1;

/** Categorie che il sito non mostra: la «News» doppia, che vale News, e «Senza categoria». @return list<int> */
function forestas_hidden_category_ids(): array {
	$ids = [ ...forestas_news_twin_ids(), ...forestas_category_translation_ids( FORESTAS_UNCATEGORIZED_ID ) ];
	return array_values( array_diff( $ids, forestas_news_term_ids() ) );
}

/**
 * Un redattore non sceglie le categorie che il sito non mostra (oc:9212): vedrebbe due «News» senza sapere quale usare. Si nascondono con il
 * CSS e non si tolgono: una news importata che ha la «News» doppia la tiene quando si salva.
 */
function forestas_hide_unused_categories(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	$selectors = array_map( fn( int $id ): string => "li:has(> label > input[value=\"{$id}\"])", forestas_hidden_category_ids() );
	echo $selectors ? '<style>' . implode( ', ', $selectors ) . " { display: none !important; }</style>\n" : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- numeri
}
foreach ( [ 'post.php', 'post-new.php', 'edit.php' ] as $forestas_screen ) {
	add_action( "admin_head-{$forestas_screen}", 'forestas_hide_unused_categories' );
}
unset( $forestas_screen );

/** Nella pagina «Categorie» non si leggono proprio, così il numero sopra l'elenco è quello delle righe. */
function forestas_exclude_unused_categories(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	$ids = forestas_hidden_category_ids();
	add_filter( 'get_terms_args', fn( array $args, $taxonomies ): array => in_array( 'category', (array) $taxonomies, true ) ? [ 'exclude' => [ ...wp_parse_id_list( $args['exclude'] ?? [] ), ...$ids ] ] + $args : $args, 99, 2 );
}
add_action( 'load-edit-tags.php', 'forestas_exclude_unused_categories' );

/* Colonna «Categorie» degli articoli: una news importata ha tutte e due le «News», con lo stesso link. */
add_filter( 'post_column_taxonomy_links', fn( array $links ): array => array_unique( $links ) );

/** Le stesse categorie nelle tendine: filtro degli articoli e «Categoria genitore». Quella già scelta resta. */
function forestas_drop_unused_category_options( string $html, array $args ): string {
	if ( 'category' !== ( $args['taxonomy'] ?? '' ) || ! is_user_logged_in() || current_user_can( 'manage_options' ) ) {
		return $html;
	}
	$ids = implode( '|', forestas_hidden_category_ids() );
	return '' === $ids ? $html : (string) preg_replace( '#\s*<option (?![^>]*selected)[^>]*value="(?:' . $ids . ')"[^>]*>[^<]*</option>#', '', $html );
}
add_filter( 'wp_dropdown_cats', 'forestas_drop_unused_category_options', 10, 2 );

/** Chiavi (`_drupal_chiave`) delle categorie lette dalle pagine del sito, come «tipologia_da_sapere:4709». @return list<string> */
function forestas_site_term_keys(): array {
	static $keys = null;
	if ( null === $keys ) {
		$keys  = [];
		$pages = get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_PAGINA, 'suppress_filters' => true ] );
		foreach ( $pages as $page ) {
			foreach ( forestas_page_grids( $page ) as $grid ) {
				if ( ! empty( $grid['tipologia'] ) ) {
					$keys[] = ( $grid['vocabolario'] ?? 'tipologia_news' ) . ':' . $grid['tipologia'];
				}
			}
			$button = get_post_meta( $page, FORESTAS_META_PULSANTE, true );
			$keys[] = is_array( $button ) ? (string) ( $button['verso'] ?? '' ) : '';
		}
		$keys = array_values( array_unique( array_filter( $keys ) ) );
	}
	return $keys;
}

function forestas_site_terms_protect( array $caps, string $cap, int $user_id, array $args ): array {
	if ( 'delete_term' !== $cap || ! isset( $args[0] ) || user_can( $user_id, 'manage_options' ) ) {
		return $caps;
	}
	$term_id = (int) $args[0];
	$key     = (string) get_term_meta( $term_id, FORESTAS_TERM_META_DRUPAL, true );
	return in_array( $term_id, forestas_news_term_ids(), true ) || ( '' !== $key && in_array( $key, forestas_site_term_keys(), true ) ) ? [ 'do_not_allow' ] : $caps;
}
add_filter( 'map_meta_cap', 'forestas_site_terms_protect', 10, 4 );

/** Categorie e tag che hanno una pagina sul sito. */
const FORESTAS_SITE_TAXONOMIES = [ 'category', 'post_tag', 'tipologia_da_sapere' ];

/** Vero se l'utente corrente non può cambiare l'indirizzo delle categorie e dei tag. */
function forestas_term_slugs_are_locked( string $taxonomy ): bool {
	return in_array( $taxonomy, FORESTAS_SITE_TAXONOMIES, true ) && is_user_logged_in() && ! current_user_can( 'manage_options' );
}
add_filter( 'wp_update_term_data', fn( array $data, int $term_id, string $taxonomy ): array => forestas_term_slugs_are_locked( $taxonomy ) ? [ 'slug' => get_term( $term_id )->slug ] + $data : $data, 10, 3 );

/** Vero se l'utente corrente non può spostare la categoria. */
function forestas_news_term_is_locked( int $term_id, string $taxonomy ): bool {
	return 'category' === $taxonomy && is_user_logged_in() && ! current_user_can( 'manage_options' ) && in_array( $term_id, forestas_news_term_ids(), true );
}
add_filter( 'wp_update_term_parent', fn( $parent, int $term_id, string $taxonomy ) => forestas_news_term_is_locked( $term_id, $taxonomy ) ? get_term( $term_id )->parent : $parent, 10, 3 );

/** Una news pubblicata da un redattore sta in News. Una sottocategoria da sola non basta: spostata o cancellata, la porterebbe via dal sito. */
function forestas_keep_in_news( int $post_id, WP_Post $post ): void {
	if ( 'post' !== $post->post_type || ! in_array( $post->post_status, [ 'publish', 'future' ], true ) || ! is_user_logged_in() || current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( array_intersect( wp_get_post_categories( $post_id ), forestas_news_term_ids() ) ) {
		return;
	}
	$language = apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $post_id, 'element_type' => 'post_post' ] );
	wp_set_post_categories( $post_id, [ (int) apply_filters( 'wpml_object_id', (int) get_option( 'default_category' ), 'category', true, $language ?: null ) ], true );
}
add_action( 'wp_after_insert_post', 'forestas_keep_in_news', 10, 2 );

/** Opzioni di Impreza di categorie e tag, tolte a un redattore anche dal salvataggio. */
function forestas_drop_impreza_term_options(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	foreach ( FORESTAS_SITE_TAXONOMIES as $taxonomy ) {
		remove_action( "{$taxonomy}_edit_form_fields", 'us_term_custom_fields', 9 );
		remove_action( "edited_{$taxonomy}", 'us_save_term_custom_fields', 10 );
	}
}
add_action( 'admin_init', 'forestas_drop_impreza_term_options' );

/**
 * Campi che per un redattore non hanno effetto: l'indirizzo di un termine che esiste, il genitore di News, la descrizione dove il sito non la
 * mostra. Impreza la dà a Google solo se la prima news dell'elenco non ha il riassunto.
 */
function forestas_hide_term_fields(): void {
	$taxonomy = (string) ( get_current_screen()->taxonomy ?? '' );
	if ( ! forestas_term_slugs_are_locked( $taxonomy ) ) {
		return;
	}
	$hidden = '#edittag .term-slug-wrap, .inline-edit-row label:has([name="slug"])';
	if ( 'tipologia_da_sapere' !== $taxonomy ) {
		$hidden .= ', .term-description-wrap, .column-description, label:has(#description-hide)';
	}
	if ( forestas_news_term_is_locked( (int) ( $_GET['tag_ID'] ?? 0 ), $taxonomy ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- sceglie solo cosa nascondere
		$hidden .= ', #edittag .term-parent-wrap';
	}
	echo '<style>' . $hidden . ' { display: none !important; }</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- selettori fissi
}
add_action( 'admin_head-edit-tags.php', 'forestas_hide_term_fields' );
add_action( 'admin_head-term.php', 'forestas_hide_term_fields' );

/**
 * Nella modifica di un termine, le tendine di WPML «Lingua» e «Questa è una traduzione di» si leggono e basta, come nel suo
 * modulo «Aggiungi»: una categoria italiana passata all'inglese sparirebbe dalle sue news. Il valore si invia lo stesso.
 */
function forestas_lock_term_language(): void {
	if ( ! forestas_term_slugs_are_locked( (string) ( get_current_screen()->taxonomy ?? '' ) ) ) {
		return;
	}
	?>
	<script>
		document.querySelectorAll( '#edittag [id^="icl_tax_"] select' ).forEach( ( select ) => {
			const field = Object.assign( document.createElement( 'input' ), { type: 'hidden', name: select.name, value: select.value } );
			select.after( field );
			select.disabled = true;
		} );
	</script>
	<?php
}
add_action( 'admin_footer-term.php', 'forestas_lock_term_language' );

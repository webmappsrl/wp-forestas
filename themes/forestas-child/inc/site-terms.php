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

/** La categoria News in tutte le lingue. @return list<int> */
function forestas_news_term_ids(): array {
	$default      = (int) get_option( 'default_category' );
	$trid         = apply_filters( 'wpml_element_trid', null, $default, 'tax_category' );
	$translations = $trid ? (array) apply_filters( 'wpml_get_element_translations', null, $trid, 'tax_category' ) : [];
	return array_values( array_unique( [ $default, ...array_map( fn( $translation ): int => (int) $translation->term_id, array_values( $translations ) ) ] ) );
}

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

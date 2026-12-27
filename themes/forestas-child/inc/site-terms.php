<?php
/**
 * Le categorie che reggono il sito, per un redattore (oc:9212). Il sito mostra solo le news della categoria News, che trova
 * dal suo indirizzo: una news pubblicata fuori da News non si vedrebbe da nessuna parte. Alcune pagine leggono una categoria
 * precisa (schede di News e «Da sapere», `_wpf_griglia` e `_wpf_pulsante`): cancellandola resterebbero vuote.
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

/** Vero se l'utente corrente non può spostare la categoria né cambiarne l'indirizzo. */
function forestas_news_term_is_locked( int $term_id, string $taxonomy ): bool {
	return 'category' === $taxonomy && is_user_logged_in() && ! current_user_can( 'manage_options' ) && in_array( $term_id, forestas_news_term_ids(), true );
}
add_filter( 'wp_update_term_data', fn( array $data, int $term_id, string $taxonomy ): array => forestas_news_term_is_locked( $term_id, $taxonomy ) ? [ 'slug' => get_term( $term_id )->slug ] + $data : $data, 10, 3 );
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

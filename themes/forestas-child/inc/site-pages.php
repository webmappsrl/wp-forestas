<?php
/**
 * Le pagine che reggono il sito, per un redattore (oc:9212): la Home e quelle con `_wpf_pagina` (menu, footer, elenchi,
 * moduli). Una pagina tolta o con un altro indirizzo lascia link rotti in tutto il sito: un redattore ne cambia i contenuti,
 * non la può cestinare, mettere in bozza, rendere privata, programmare, proteggere con password o spostare. Le pagine che
 * crea la redazione restano libere, e per l'amministratore non cambia niente.
 *
 * Dove il template non mostra il testo della pagina (Home, elenchi, mappa, ricerca), di chiunque sia la pagina, un redattore non
 * vede l'editor: ciò che scriverebbe non uscirebbe sul sito. Nella Home il testo è lo shortcode che la compone, e cancellarlo la svuoterebbe.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Moduli di wp-package in un testo, anche storpiati: [wmwp_form id="segnalazione"]. */
const FORESTAS_FORM_PATTERN = '/\[wmwp_form\b[^\]<\n]*\]?/';

/** Vero per la Home, nelle due lingue, e per le pagine di config/pagine.json. */
function forestas_is_site_page( int $post_id ): bool {
	return 'page' === get_post_type( $post_id ) && ( '' !== (string) get_post_meta( $post_id, FORESTAS_META_PAGINA, true ) || forestas_home_is_home_page( $post_id ) );
}

/** Vero se per l'utente corrente la pagina è protetta. Gli script senza utente scrivono come prima. */
function forestas_site_page_is_locked( int $post_id ): bool {
	return is_user_logged_in() && ! current_user_can( 'manage_options' ) && forestas_is_site_page( $post_id );
}

/** Sotto il titolo: cosa si cambia qui. Senza editor il contenuto parte lo stesso, nascosto: serve ad anteprima e salvataggio automatico. */
function forestas_site_page_notice( WP_Post $post ): void {
	$content = (string) get_post_field( 'post_content', $post->ID, 'raw' );
	preg_match( FORESTAS_FORM_PATTERN, $content, $form );
	if ( forestas_home_is_home_page( $post->ID ) ) {
		$text = forestas_testo( 'I testi della home si cambiano nel riquadro qui sotto.', 'Home page texts are changed in the box below.' );
	} elseif ( forestas_page_is_automatic( $post->ID ) ) {
		$text = forestas_page_shows_excerpt( $post->ID )
			? forestas_testo( 'Il contenuto di questa pagina si compone da solo. Qui si cambiano titolo, riassunto, immagine in evidenza e testi per i motori di ricerca.', 'The content of this page is built automatically. Here you change title, excerpt, featured image and search engine texts.' )
			: forestas_testo( 'Il contenuto di questa pagina si compone da solo. Qui si cambiano titolo, immagine in evidenza e testi per i motori di ricerca.', 'The content of this page is built automatically. Here you change title, featured image and search engine texts.' );
	} elseif ( $form && forestas_is_site_page( $post->ID ) ) {
		/* translators: %s codice del modulo */
		$text = sprintf( forestas_testo( 'Nel testo la riga %s è il modulo da compilare. Si può spostare; se la togli, torna in fondo al testo.', 'In the text, the line %s is the form to fill in. You can move it; if you remove it, it goes back to the end of the text.' ), $form[0] );
	} else {
		return;
	}
	printf( '<div class="notice notice-info inline"><p>%s</p></div>', esc_html( $text ) );
	if ( ! post_type_supports( 'page', 'editor' ) ) {
		printf( '<textarea id="content" name="content" hidden>%s</textarea>', esc_textarea( $content ) );
	}
}

/** Nel riquadro «Pubblica», i comandi che toglierebbero la pagina dal sito: stato, visibilità e data. */
function forestas_site_page_hide_status(): void {
	echo '<style>#submitdiv .edit-post-status, #submitdiv .edit-visibility, #submitdiv .edit-timestamp { display: none; }</style>';
}

function forestas_site_page_screen(): void {
	$post_id = 'edit' === ( $_GET['action'] ?? '' ) ? absint( $_GET['post'] ?? 0 ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- solo apertura della schermata
	if ( ! $post_id || current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( forestas_page_is_automatic( $post_id ) ) {
		remove_post_type_support( 'page', 'editor' ); // come fa WordPress con la pagina degli articoli
	}
	add_action( 'edit_form_after_title', 'forestas_site_page_notice' );
	if ( forestas_site_page_is_locked( $post_id ) && 'publish' === get_post_status( $post_id ) ) {
		add_action( 'admin_head', 'forestas_site_page_hide_status' );
	}
}
add_action( 'load-post.php', 'forestas_site_page_screen' );

// «Attributi della pagina»: la pagina madre cambia l'indirizzo. Dopo WordPress, che lo registra prima di `add_meta_boxes`
add_action(
	'add_meta_boxes_page',
	function ( WP_Post $post ) {
		if ( forestas_site_page_is_locked( $post->ID ) ) {
			remove_meta_box( 'pageparentdiv', 'page', 'side' );
		}
	}
);

// Il «Modifica» accanto all'indirizzo
add_filter(
	'get_sample_permalink_html',
	fn( string $html, int $post_id ): string => forestas_site_page_is_locked( $post_id ) ? (string) preg_replace( '#<span id="edit-slug-buttons">.*?</span>#s', '', $html ) : $html,
	10,
	2
);

// Nell'elenco, «Modifica rapida» e «Modifica di massa» offrono stato, password, indirizzo e madre
add_filter(
	'page_row_actions',
	function ( array $actions, WP_Post $post ): array {
		if ( forestas_site_page_is_locked( $post->ID ) ) {
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	},
	10,
	2
);
add_filter( 'wp_list_table_show_post_checkbox', fn( bool $show, WP_Post $post ): bool => $show && ! forestas_site_page_is_locked( $post->ID ), 10, 2 );

/** Il testo con i moduli che la pagina aveva: quelli tolti o cambiati tornano in fondo, quelli spostati restano dove sono. */
function forestas_keep_forms( string $content, string $saved ): string {
	preg_match_all( FORESTAS_FORM_PATTERN, $saved, $before );
	preg_match_all( FORESTAS_FORM_PATTERN, $content, $after );
	$missing = array_diff( $before[0], $after[0] );
	if ( ! $missing ) {
		return $content;
	}
	return ltrim( rtrim( str_replace( array_diff( $after[0], $before[0] ), '', $content ) ) . "\n\n" . implode( "\n\n", $missing ) );
}

/**
 * Ciò che un redattore non cambia, da qualunque parte arrivi: salvataggio, modifica rapida, ripristino, REST, traduzione. Lo
 * stato può solo diventare «pubblicato»: in bozza, privata o programmata il sito risponderebbe «Pagina non trovata». La
 * password non cambia mai: WPML porta password e data anche sull'altra lingua.
 */
function forestas_site_page_keep_saved( array $data, array $postarr ): array {
	$post_id = (int) ( $postarr['ID'] ?? 0 );
	if ( 'page' !== $data['post_type'] || ! $post_id || ! forestas_site_page_is_locked( $post_id ) ) {
		return $data;
	}
	$saved                 = get_post( $post_id );
	$is_home               = forestas_home_is_home_page( $post_id );
	$data['post_content']  = wp_slash( $is_home ? (string) $saved->post_content : forestas_keep_forms( wp_unslash( (string) $data['post_content'] ), (string) $saved->post_content ) );
	$data['post_password'] = wp_slash( (string) $saved->post_password );
	$data['post_name']     = wp_slash( (string) $saved->post_name );
	$data['post_parent']   = $saved->post_parent;
	if ( 'publish' !== $data['post_status'] ) {
		$data['post_status']   = $saved->post_status;
		$data['post_date']     = $saved->post_date;
		$data['post_date_gmt'] = $saved->post_date_gmt;
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'forestas_site_page_keep_saved', 10, 2 );

/** Il cestino. Per la Home WordPress lo toglie solo in parte: `page_on_front` segue la lingua del pannello. */
function forestas_site_page_protect( array $caps, string $cap, int $user_id, array $args ): array {
	if ( ! in_array( $cap, [ 'delete_post', 'delete_page' ], true ) || ! isset( $args[0] ) || user_can( $user_id, 'manage_options' ) ) {
		return $caps;
	}
	return forestas_is_site_page( (int) ( $args[0] instanceof WP_Post ? $args[0]->ID : $args[0] ) ) ? [ 'do_not_allow' ] : $caps;
}
add_filter( 'map_meta_cap', 'forestas_site_page_protect', 10, 4 );

<?php
/**
 * Template di una pagina che non ne ha uno scelto: «Pagina di testo» (oc:9152). Titolo, testata, riassunto, allegati e
 * galleria li stampa il template di Impreza, non la pagina: senza, si vede solo il testo. Chi non amministra il sito
 * non vede «Layout pagina» (inc/editor-boxes.php) e non può sceglierlo, e un amministratore può non accorgersene.
 * Si decide quando la pagina si mostra, non quando si salva: vale per una pagina nuova, per la sua traduzione e per una
 * già salvata senza template. Un template scelto resta, anche «Mostra il contenuto così com'è» (0).
 * L'opzione di Impreza «Template per le pagine» (`content_page_id`) non si usa: varrebbe anche per la Home, che è
 * composta nella pagina.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Chiave in config/post.json del template «Pagina di testo»: l'id cambia da un ambiente all'altro. */
const FORESTAS_TEXT_TEMPLATE_KEY = 'template-pagina-testo';

/** Id del template «Pagina di testo», o 0 se il sito non ce l'ha. */
function forestas_text_template_id(): int {
	static $id = null;
	if ( null === $id ) {
		$id = (int) ( get_posts(
			[
				'post_type'   => 'us_content_template',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_wp_forestas_chiave',
				'meta_value'  => FORESTAS_TEXT_TEMPLATE_KEY,
			]
		)[0] ?? 0 );
	}
	return $id;
}

/** Vero se la pagina è la Home, in una lingua qualunque. */
function forestas_is_home_page( int $page_id ): bool {
	$default_language = apply_filters( 'wpml_default_language', null );
	$original         = fn( int $id ): int => (int) apply_filters( 'wpml_object_id', $id, 'page', true, $default_language );
	return $original( $page_id ) === $original( (int) get_option( 'page_on_front' ) );
}

/**
 * Template della pagina mostrata, o di quella indicata da $page_args (us_get_page_area_id() di Impreza).
 *
 * @param mixed $area_id   id scelto da Impreza, '' o 0 se nessuno
 * @param mixed $page_args
 * @return mixed
 */
function forestas_default_page_template( $area_id, string $area, $page_args = [] ) {
	if ( 'content' !== $area || $area_id ) {
		return $area_id;
	}
	$given = (array) $page_args;
	if ( ! empty( $given['page_type'] ) ) {
		$page_id = 'post' === $given['page_type'] ? (int) ( $given['post_ID'] ?? 0 ) : 0;
	} else {
		$page_id = is_page() ? get_queried_object_id() : 0;
	}
	if ( ! $page_id || 'page' !== get_post_type( $page_id ) || '0' === get_post_meta( $page_id, 'us_content_id', true ) || forestas_is_home_page( $page_id ) ) {
		return $area_id;
	}
	return forestas_text_template_id() ?: $area_id;
}
add_filter( 'us_get_page_area_id', 'forestas_default_page_template', 20, 3 );

/** Vero se il template con cui una pagina si mostra stampa la testata ([forestas_testata]); la pagina di ricerca, per esempio, no. */
function forestas_page_has_header( int $page_id ): bool {
	$template = forestas_page_template_content( $page_id );
	return null === $template || str_contains( $template, '[forestas_testata' );
}

/** Vero se una pagina mostra il Riassunto: lo stampa solo la testata con l'immagine, sotto il titolo. La card della ricerca non ce l'ha (oc:9212). */
function forestas_page_shows_excerpt( int $page_id ): bool {
	return forestas_page_has_header( $page_id ) && 'titolo' !== get_post_meta( $page_id, FORESTAS_META_TESTATA, true );
}

/** Contenuto del template che mostra una pagina, '' se non ne ha uno, null senza us-core: il template non si conosce. */
function forestas_page_template_content( int $page_id ): ?string {
	if ( ! function_exists( 'us_get_page_area_id' ) ) {
		return null;
	}
	$template = (int) us_get_page_area_id( 'content', [ 'page_type' => 'post', 'post_type' => 'page', 'post_ID' => $page_id ] );
	return $template ? (string) get_post_field( 'post_content', $template ) : '';
}

/**
 * Vero se la pagina si compone da sola: la Home, e quelle con un template che non mostra il testo della pagina (elenchi,
 * mappa, ricerca). Testo, allegati e galleria scritti lì non uscirebbero sul sito (oc:9212).
 */
function forestas_page_is_automatic( int $page_id ): bool {
	if ( ! $page_id || 'page' !== get_post_type( $page_id ) ) {
		return false;
	}
	$template = (string) forestas_page_template_content( $page_id );
	return forestas_home_is_home_page( $page_id ) || ( '' !== $template && ! preg_match( '/\[(forestas_pagina_testo|us_post_content)\b/', $template ) );
}

/** Campi di «Colore e testata» che cambiano davvero la pagina. @return list<string> */
function forestas_page_look_fields( int $page_id ): array {
	if ( forestas_home_is_home_page( $page_id ) ) {
		return [];
	}
	$has_header = forestas_page_has_header( $page_id );
	// Le pagine del menu principale hanno il colore della loro voce; quella di ricerca ha solo il colore, senza testata
	$has_colour = ! isset( FORESTAS_PAGE_SECTIONS[ (string) get_post_meta( $page_id, FORESTAS_META_PAGINA, true ) ] )
		&& ( $has_header || str_contains( (string) forestas_page_template_content( $page_id ), '[forestas_search' ) );
	return array_keys( array_filter( [ FORESTAS_META_COLORE => $has_colour, FORESTAS_META_TESTATA => $has_header ] ) );
}

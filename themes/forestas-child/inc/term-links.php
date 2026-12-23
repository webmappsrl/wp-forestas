<?php
/**
 * Categorie e tag di news, eventi e «da sapere» (oc:9214): insieme all'inizio della pagina, e come link. Ognuno porta
 * all'elenco della sua sezione con il filtro acceso (?tag=, ?tipologia=, letti da forestas_filtri_scelti() in
 * inc/griglie.php). Le pagine che WordPress crea da sé per un termine (/news/tag/…, /news/category/…) non si usano: hanno la
 * grafica predefinita di Impreza.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Pagina con l'elenco completo di ogni tipo (chiave di config/pagine.json); i «da sapere» hanno l'archivio del tipo
const FORESTAS_LIST_PAGES = [ 'post' => 'tutte-le-news', 'evento' => 'eventi' ];

/** Indirizzo a cui porta un termine di un contenuto di tipo $post_type, nella lingua corrente; '' se non c'è. */
function forestas_term_url( WP_Term $term, string $post_type ): string {
	if ( 'da_sapere' === $post_type ) {
		$list = (string) get_post_type_archive_link( $post_type );
	} else {
		$page_id = isset( FORESTAS_LIST_PAGES[ $post_type ] ) ? forestas_pagina_per_chiave( FORESTAS_LIST_PAGES[ $post_type ] ) : 0;
		$list    = $page_id ? (string) get_permalink( $page_id ) : '';
	}
	return '' !== $list ? add_query_arg( 'post_tag' === $term->taxonomy ? 'tag' : 'tipologia', $term->slug, $list ) : '';
}

/** Il nome di un termine come link al suo elenco; solo il nome se l'elenco non c'è. */
function forestas_term_link_html( WP_Term $term, string $post_type ): string {
	$url  = forestas_term_url( $term, $post_type );
	$name = esc_html( $term->name );
	$lang = forestas_attributo_lingua_termine( $term );
	return '' !== $url ? '<a href="' . esc_url( $url ) . '"' . $lang . '>' . $name . '</a>' : ( '' !== $lang ? '<span' . $lang . '>' . $name . '</span>' : $name );
}

/**
 * Categorie e tag di un contenuto, all'inizio della sua pagina: due righe con il loro nome, perché si capisca che sono due
 * cose diverse (oc:9214). La categoria dice in quale gruppo sta il contenuto, i tag di che cosa parla. '' se non ha né l'una
 * né gli altri. Il blocco ha la lingua della pagina: sul sito inglese il contenuto intorno può essere italiano.
 */
function forestas_terms_html( int $post_id ): string {
	$type  = (string) get_post_type( $post_id );
	$types = 'da_sapere' === $type ? forestas_da_sapere_tipologie( $post_id ) : ( 'post' === $type ? array_filter( [ forestas_news_tipologia( $post_id ) ] ) : [] );
	$tags  = get_the_tags( $post_id );
	$label = count( $types ) > 1 ? forestas_testo( 'Categorie', 'Categories' ) : forestas_testo( 'Categoria', 'Category' );
	$rows  = forestas_terms_row( 'category', 'fa-folder', $label, $types, $type )
		. forestas_terms_row( 'tag', 'fa-bookmark', forestas_testo( 'Tag', 'Tags' ), is_array( $tags ) ? $tags : [], $type );
	return '' !== $rows ? '<div class="forestas-terms" lang="' . esc_attr( forestas_dettaglio_lingua() ) . '">' . $rows . '</div>' : '';
}

/**
 * Una riga di forestas_terms_html(): icona, nome e i termini come link; '' senza termini.
 *
 * @param WP_Term[] $terms
 */
function forestas_terms_row( string $kind, string $icon, string $label, array $terms, string $post_type ): string {
	if ( ! $terms ) {
		return '';
	}
	return sprintf(
		'<div class="forestas-terms__row forestas-terms__row--%1$s"><p class="forestas-terms__label" id="forestas-terms-%1$s"><i class="fal %2$s" aria-hidden="true"></i> %3$s</p><ul role="list" aria-labelledby="forestas-terms-%1$s">%4$s</ul></div>',
		esc_attr( $kind ),
		esc_attr( $icon ),
		esc_html( $label ),
		implode( '', array_map( fn( $term ) => '<li>' . forestas_term_link_html( $term, $post_type ) . '</li>', $terms ) )
	);
}

<?php
/**
 * Test (oc:9214): i tag e le categorie di news, eventi e «da sapere» sono link all'elenco della loro sezione con il filtro
 * acceso (inc/term-links.php), senza eccezioni. In inglese gli indirizzi sono quelli inglesi e un nome rimasto in italiano ha
 * lang="it".
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/term-links.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nelle option vere del sito, quindi su dev e UAT non partono.
// WMWP_LOCAL_TESTS=1 lo imposta solo `compose.local.yml` di wp-forestas
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

if ( ! function_exists( 'forestas_term_url' ) ) {
	echo "FAIL: forestas_term_url non esiste\n";
	exit( 1 );
}

$term = function ( string $drupal_key, string $taxonomy ) use ( $check ): WP_Term {
	$found = forestas_termine_drupal( $drupal_key, $taxonomy );
	$check( null !== $found, "termine {$drupal_key} presente" );
	return $found ?? new WP_Term( (object) [ 'term_id' => 0, 'slug' => '', 'taxonomy' => $taxonomy, 'name' => '' ] );
};
$list = fn( string $key ): string => (string) get_permalink( forestas_pagina_per_chiave( $key ) );
$tag  = get_terms( [ 'taxonomy' => 'post_tag', 'number' => 1, 'orderby' => 'count', 'order' => 'DESC' ] )[0];

// 1. Un tag porta all'elenco della sezione del contenuto
$check( add_query_arg( 'tags', $tag->slug, $list( 'tutte-le-news' ) ) === forestas_term_url( $tag, 'post' ), 'tag di una news: Tutte le news filtrate' );
$check( add_query_arg( 'tags', $tag->slug, $list( 'eventi' ) ) === forestas_term_url( $tag, 'evento' ), 'tag di un evento: Eventi filtrati' );
$archive = get_post_type_archive_link( 'da_sapere' );
$check( is_string( $archive ) && add_query_arg( 'tags', $tag->slug, $archive ) === forestas_term_url( $tag, 'da_sapere' ), 'tag di un «da sapere»: Tutti i Da sapere filtrati' );
$check( '' === forestas_term_url( $tag, 'page' ), 'tipo senza elenco: nessun link' );

// 2. Categorie delle news: tutte all'elenco filtrato, anche «Attività/comunicazione», che ha una sua pagina, e «News»
foreach ( [ 5006 => 'progetti', 4734 => 'Attività/comunicazione', 4733 => 'News' ] as $tid => $name ) {
	$category = $term( "tipologia_news:{$tid}", 'category' );
	$check( add_query_arg( 'categories', $category->slug, $list( 'tutte-le-news' ) ) === forestas_term_url( $category, 'post' ), "categoria «{$name}»: Tutte le news filtrate" );
}

// 3. Categoria di un «da sapere»: come quelle delle news
$type = $term( 'tipologia_da_sapere:4705', 'tipologia_da_sapere' );
$check( add_query_arg( 'categories', $type->slug, $archive ) === forestas_term_url( $type, 'da_sapere' ), 'categoria di un «da sapere»: Tutti i Da sapere filtrati' );

// 4. Categoria e tag all'inizio della pagina, su due righe con il loro nome
$row = function ( string $html, string $kind ): array {
	$found = preg_match( '#<div class="forestas-terms__row forestas-terms__row--' . $kind . '"><p class="forestas-terms__label" id="([^"]+)"[^>]*>.*?</i>([^<]*)</p><ul role="list" aria-labelledby="([^"]+)">(.*?)</ul></div>#s', $html, $m );
	return $found && $m[1] === $m[3] ? [ trim( $m[2] ), substr_count( $m[4], '<li><a href="' ) ] : [];
};
$with = get_posts( [ 'post_type' => 'post', 'numberposts' => -1, 'tax_query' => [ [ 'taxonomy' => 'post_tag', 'operator' => 'EXISTS' ] ] ] );
$with = array_values( array_filter( $with, fn( $p ) => count( get_the_tags( $p ) ?: [] ) >= 2 && 1 === count( forestas_news_subcategories( $p->ID ) ) ) );
$html = $with ? forestas_terms_html( $with[0]->ID ) : '';
$check( $with && [ 'Categoria', 1 ] === $row( $html, 'category' ), 'news: riga «Categoria» con il suo link' );
$check( $with && [ 'Tag', count( get_the_tags( $with[0] ) ) ] === $row( $html, 'tag' ), 'news: riga «Tag» con un link per tag' );
$check( strpos( $html, '--category' ) < strpos( $html, '--tag' ), 'news: prima la categoria, poi i tag' );
$without = get_posts( [ 'post_type' => 'post', 'numberposts' => 1, 'tax_query' => [ [ 'taxonomy' => 'post_tag', 'operator' => 'NOT EXISTS' ] ] ] );
$check( $without && [] === $row( forestas_terms_html( $without[0]->ID ), 'tag' ), 'senza tag: niente riga «Tag»' );
$events = get_posts( [ 'post_type' => 'evento', 'numberposts' => -1 ] );
$check( [] === array_filter( $events, fn( $p ) => [] !== $row( forestas_terms_html( $p->ID ), 'category' ) ), 'eventi: niente riga «Categoria», che non hanno' );
$bare = array_values( array_filter( $events, fn( $p ) => ! get_the_tags( $p->ID ) ) );
$check( $bare && '' === forestas_terms_html( $bare[0]->ID ), 'evento senza tag: niente' );
$guides = get_posts( [ 'post_type' => 'da_sapere', 'numberposts' => -1 ] );
foreach ( [ 1 => 'Categoria', 2 => 'Categorie' ] as $number => $label ) {
	$some = array_values( array_filter( $guides, fn( $p ) => $number === count( forestas_da_sapere_tipologie( $p->ID ) ) ) );
	$check( $some && [ $label, $number ] === $row( forestas_terms_html( $some[0]->ID ), 'category' ), "«da sapere» con {$number}: riga «{$label}»" );
}

// 5. La testata non le ripete: sopra il titolo di news e «da sapere» non c'è più niente, per un evento resta «Eventi»
$header = function ( WP_Post $p ): string {
	$GLOBALS['post'] = $p;
	setup_postdata( $p );
	$html = do_shortcode( '[forestas_testata]' );
	wp_reset_postdata();
	return $html;
};
$check( $with && false === strpos( $header( $with[0] ), 'forestas-testata-tipologia' ) && false === strpos( $header( $guides[0] ), 'forestas-testata-tipologia' ), 'testata di news e «da sapere»: niente categoria sopra il titolo' );
$check( false !== strpos( $header( $events[0] ), '<p class="forestas-testata-tipologia">Eventi</p>' ), 'testata di un evento: «Eventi»' );

// 6. In inglese: indirizzo inglese, nome italiano marcato
do_action( 'wpml_switch_language', 'en-us' );
$english = forestas_term_url( $tag, 'post' );
$check( false !== strpos( $english, '/en/' ) && false !== strpos( $english, '?tags=' ), 'inglese: elenco inglese filtrato (' . $english . ')' );
$check( false !== strpos( forestas_term_url( $tag, 'da_sapere' ), '/en/' ), 'inglese: Tutti i Da sapere inglese' );
$check( false !== strpos( forestas_term_link_html( $type, 'da_sapere' ), 'lang="it"' ), 'inglese: nome rimasto in italiano con lang="it"' );
$html = $with ? forestas_terms_html( $with[0]->ID ) : '';
$check( [ 'Category', 'Tags' ] === [ $row( $html, 'category' )[0] ?? '', $row( $html, 'tag' )[0] ?? '' ] && str_starts_with( $html, '<div class="forestas-terms" lang="en">' ), 'inglese: «Category» e «Tags» in un blocco con lang="en", perché il contenuto intorno può essere italiano' );

// 6b. Le categorie spuntate dalla redazione si vedono tutte, e «News» da sola è una categoria come le altre (oc:9212)
do_action( 'wpml_switch_language', 'it' );
$news   = (int) get_option( 'default_category' );
$twin   = $term( 'tipologia_news:4733', 'category' )->term_id;
$first  = $term( 'tipologia_news:5006', 'category' )->term_id;
$second = $term( 'tipologia_news:5001', 'category' )->term_id;
$made   = [];
$shown  = function ( array $categories, string $language = 'it' ) use ( &$made, $row ): array {
	$id     = wp_insert_post( [ 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Prova categorie 9212', 'post_content' => 'TESTO' ] );
	$made[] = $id;
	wp_set_post_categories( $id, $categories );
	do_action( 'wpml_switch_language', $language );
	$html = forestas_terms_html( $id );
	preg_match_all( '#<li><a href="[^"]*[?&]categories=([^"&]+)"[^>]*>#', $html, $links );
	do_action( 'wpml_switch_language', 'it' );
	return [ ...$row( $html, 'category' ), $links[1] ];
};
try {
	$check( [ 'Categoria', 1, [ 'news' ] ] === $shown( [ $news ] ), 'solo «News»: si vede e porta alle sue news' );
	$check( [ 'Categoria', 1, [ 'news' ] ] === $shown( [ $news, $twin ] ), 'le due «News» arrivate da Drupal: una sola' );
	$check( [ 'Categorie', 2, [ 'dal-territorio', 'progetti' ] ] === $shown( [ $news, $first, $second ] ), 'due categorie: si vedono tutte e due' );
	$check( [ 'Categoria', 1, [ 'progetti' ] ] === $shown( [ $news, $twin, $first ] ), 'News e un\'altra: si vede l\'altra, più precisa' );
	$check( [ 'Category', 1, [ 'news' ] ] === $shown( [ $news ], 'en-us' ), 'inglese, solo «News»: si vede' );
	$check( [ 'Category', 1, [ 'news' ] ] === $shown( [ $news, $twin ], 'en-us' ), 'inglese, le due «News»: una sola' );
	$check( [] === forestas_news_categories( $made[0] + 100000 ), 'contenuto che non c\'è: nessuna categoria' );
	$card = forestas_home_latest_card( $made[0] );
	$check( ! str_contains( $card, 'News · News' ) && str_contains( $card, 'News' ), 'Home: «News» non si ripete' );
	$check( str_contains( forestas_home_latest_card( $made[2] ), 'News · dal territorio, progetti' ), 'Home: le due categorie accanto a «News»' );
	$_GET = [ 'categories' => 'progetti,news' ];
	$both = wp_list_pluck( forestas_griglia_query( [ 'quanti' => -1 ] + forestas_page_grids( forestas_pagina_per_chiave( 'tutte-le-news' ) )[0] )->posts, 'ID' );
	$check( [] === array_diff( $made, $both ), 'filtro «News» più «progetti»: ci sono tutte' );
	$_GET = [ 'categories' => 'news' ];
	$only = wp_list_pluck( forestas_griglia_query( [ 'quanti' => -1 ] + forestas_page_grids( forestas_pagina_per_chiave( 'tutte-le-news' ) )[0] )->posts, 'ID' );
	$check( in_array( $made[0], $only, true ) && ! in_array( $made[2], $only, true ), 'filtro «News»: solo le news senza un\'altra categoria' );
	$_GET = [];
} finally {
	$_GET = [];
	foreach ( $made as $id ) {
		wp_delete_post( $id, true );
	}
}

// 7. In tutte e due le lingue ogni link apre un elenco che contiene il contenuto da cui parte
$grids = [
	'post'      => fn() => forestas_page_grids( forestas_pagina_per_chiave( 'tutte-le-news' ) )[0],
	'evento'    => fn() => forestas_page_grids( forestas_pagina_per_chiave( 'eventi' ) )[0],
	'da_sapere' => fn() => forestas_da_sapere_archive_grid(),
];
$get   = $_GET;
$ids   = [];
foreach ( [ 'it', 'en-us' ] as $lang ) {
	do_action( 'wpml_switch_language', $lang );
	foreach ( $grids as $type => $grid ) {
		$grid  = [ 'quanti' => -1 ] + $grid();
		$_GET  = [];
		$links = 0;
		foreach ( forestas_griglia_query( $grid )->posts as $p ) {
			$check( 'post' !== $type || [] !== $row( forestas_terms_html( $p->ID ), 'category' ), "{$lang}, news {$p->ID}: la categoria si vede" );
			foreach ( array_merge( get_the_tags( $p->ID ) ?: [], 'post' === $type ? forestas_news_categories( $p->ID ) : ( 'da_sapere' === $type ? forestas_da_sapere_tipologie( $p->ID ) : [] ) ) as $t ) {
				++$links;
				$url = forestas_term_url( $t, $type );
				parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $_GET );
				$ids[ $url ] ??= wp_list_pluck( forestas_griglia_query( $grid )->posts, 'ID' );
				$check( in_array( $p->ID, $ids[ $url ], true ), "{$lang}, {$type} {$p->ID}: l'elenco di «{$t->slug}» lo contiene" );
			}
		}
		$check( $links > 0, "{$lang}, {$type}: almeno un link provato" );
	}
}
$_GET = $get;
do_action( 'wpml_switch_language', 'it' );

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

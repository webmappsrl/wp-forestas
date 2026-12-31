<?php
/**
 * Test (oc:9252): con la cache delle pagine accesa, ogni modifica della redazione si vede alla visita dopo e la pagina torna
 * subito a venire dalla copia. Richieste vere al sito; le modifiche si fanno con le stesse funzioni che usa il pannello.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/page-cache-edits.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Accende la cache, usa una news, due slide, una foto, una categoria, una voce di menu
 * e una stringa tradotta di prova, che cancella, e rimette impostazioni, copia degli enti e interruttore com'erano. Serve `WP_CACHE` in wp-config.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nei dati veri del sito, quindi su dev e UAT non partono
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}
if ( ! defined( 'WP_CACHE' ) || ! WP_CACHE || ! function_exists( 'forestas_page_cache_config' ) || ! defined( 'WMWP_PAGE_CACHE_OPTION' ) ) {
	echo "FAIL: test non lanciato, manca WP_CACHE in wp-config.php o la cache delle pagine in wp-package\n";
	exit( 1 );
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

require_once ABSPATH . 'wp-admin/includes/image.php';
$options = [];
foreach ( [ FORESTAS_FOOTER_OPTION, FORESTAS_TAB_COUNTS_OPTION, 'usof_options_Impreza', FORESTAS_ENTES_OPTION, FORESTAS_ENTES_SLUGS_OPTION, FORESTAS_ENTES_STATE_OPTION, WMWP_PAGE_CACHE_OPTION ] as $name ) {
	$options[ $name ] = get_option( $name, null );
}
$home      = forestas_home_main_id();
$home_key  = FORESTAS_HOME_META_PREFIX . 'trails_text';
$home_text = get_post_meta( $home, $home_key, true );
$orders    = [];
foreach ( get_posts( [ 'post_type' => 'slide', 'post_status' => 'any', 'numberposts' => -1, 'suppress_filters' => true ] ) as $slide ) {
	$orders[ $slide->ID ] = $slide->menu_order;
}
$code_file = get_stylesheet_directory() . '/inc/page-cache.php';
$code_time = (int) filemtime( $code_file );
$posts     = [];
$term      = 0;
$image     = 0;
$restore   = function () use ( &$posts, &$term, &$image, $options, $home, $home_key, $home_text, $orders, $code_file, $code_time ) {
	global $wpdb;
	foreach ( $posts as $id ) {
		wp_delete_post( $id, true );
	}
	// WPML crea da solo una copia di ogni allegato, sullo stesso file: si tolgono tutte
	$file = $image ? get_post_meta( $image, '_wp_attached_file', true ) : '';
	foreach ( $file ? $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) : [] as $id ) {
		wp_delete_attachment( (int) $id, true );
	}
	$term && wp_delete_term( $term, 'category' );
	function_exists( 'icl_unregister_string' ) && icl_unregister_string( 'forestas-prova-9252', 'text' );
	foreach ( $orders as $id => $order ) {
		$wpdb->update( $wpdb->posts, [ 'menu_order' => $order ], [ 'ID' => $id ], [ '%d' ], [ '%d' ] );
		clean_post_cache( $id );
	}
	'' === $home_text ? delete_post_meta( $home, $home_key ) : update_post_meta( $home, $home_key, $home_text );
	touch( $code_file, $code_time ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	foreach ( $options as $name => $value ) {
		null === $value ? delete_option( $name ) : update_option( $name, $value, str_starts_with( $name, 'forestas_entes_' ) ? false : null );
	}
	[ $posts, $term, $image ] = [ [], 0, 0 ];
};
set_exception_handler(
	function ( Throwable $e ) use ( $restore ) {
		$restore();
		echo 'FAIL: interrotto, ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Contenuti di prova
$canvas = imagecreatetruecolor( 2000, 1300 );
ob_start();
imagejpeg( $canvas );
$file  = wp_upload_bits( 'prova-9252.jpg', null, (string) ob_get_clean() );
$image = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => 'prova-9252', 'post_status' => 'inherit' ], $file['file'], 0, true );
wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $file['file'] ) );
$term   = (int) wp_insert_term( 'Categoria 9252', 'category' )['term_id'];
$create = function ( array $fields, string $lang = 'it', int $original = 0 ) use ( &$posts, $image ): int {
	$id = (int) wp_insert_post( $fields + [ 'post_status' => 'publish', 'post_content' => 'Testo' ] );
	update_post_meta( $id, '_thumbnail_id', $image );
	$type = 'post_' . $fields['post_type'];
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $id, 'element_type' => $type, 'trid' => $original ? apply_filters( 'wpml_element_trid', null, $original, $type ) : false, 'language_code' => $lang, 'source_language_code' => $original ? 'it' : null ] );
	$posts[] = $id;
	return $id;
};
$news    = $create( [ 'post_type' => 'post', 'post_title' => 'Prova 9252', 'post_category' => [ $term ] ] );
$news_en = $create( [ 'post_type' => 'post', 'post_title' => 'Test 9252' ], 'en-us', $news );
$slides  = [];
foreach ( [ 'Slide uno 9252', 'Slide due 9252' ] as $i => $title ) {
	$slides[ $i ] = $create( [ 'post_type' => 'slide', 'post_title' => $title, 'menu_order' => $i ] );
	update_post_meta( $slides[ $i ], FORESTAS_META_SLIDE_VISIBLE, '1' );
}
$menu = wp_get_nav_menu_object( 'main-menu' );
$item = (int) wp_update_nav_menu_item( $menu->term_id, 0, [ 'menu-item-title' => 'Voce 9252', 'menu-item-url' => home_url( '/voce-9252/' ), 'menu-item-status' => 'publish' ] );
$posts[] = $item;

update_option( WMWP_PAGE_CACHE_OPTION, '1' );
$check( wmwp_page_cache_has_dropin(), 'cache accesa' );

$address = wp_parse_url( home_url() );
$host    = $address['host'] . ( isset( $address['port'] ) ? ':' . $address['port'] : '' );
$get     = function ( string $url ) use ( $host ): array {
	$path     = (string) wp_parse_url( $url, PHP_URL_PATH );
	$response = wp_remote_get( 'http://127.0.0.1' . $path, [ 'headers' => [ 'Host' => $host ], 'timeout' => 60, 'redirection' => 0 ] );
	return is_wp_error( $response ) ? [ $response->get_error_message(), '' ] : [ (string) wp_remote_retrieve_header( $response, 'x-wmwp-cache' ), (string) wp_remote_retrieve_body( $response ) ];
};
// Una visita dalla copia. Fino a quattro richieste: un lavoro in sottofondo di WordPress può svuotare la cache fra una e l'altra
$ready = function ( string $url ) use ( $get ): array {
	for ( $i = 0; $i < 4; $i++ ) {
		$page = $get( $url );
		if ( 'hit' === $page[0] ) {
			return $page;
		}
	}
	return $page;
};
$edit = function ( string $what, string $url, callable $change, callable $shows ) use ( $get, $ready, $check ) {
	[ $from, $before ] = $ready( $url );
	$check( 'hit' === $from, "{$what}: prima della modifica la pagina viene dalla copia, non {$from}" );
	$check( ! $shows( $before ), "{$what}: prima della modifica il valore nuovo non c'è" );
	$change();
	[ $from, $after ] = $get( $url );
	$check( 'miss' === $from && $shows( $after ), "{$what}: la modifica si vede alla visita dopo ({$from})" );
	[ $from, $again ] = $ready( $url );
	$check( 'hit' === $from && $shows( $again ), "{$what}: poi la pagina torna a venire dalla copia, con la modifica ({$from})" );
};
$has      = fn( string $text ): callable => fn( string $html ): bool => str_contains( $html, $text );
$front    = home_url( '/' );
$link     = (string) get_permalink( $news );
$link_en  = (string) apply_filters( 'wpml_permalink', get_permalink( $news_en ), 'en-us', true );

// Home
$edit(
	'ordine delle slide',
	$front,
	fn() => forestas_slide_save_order( [ $slides[1], $slides[0] ] ),
	fn( string $html ): bool => str_contains( $html, 'Slide due 9252' ) && strpos( $html, 'Slide due 9252' ) < strpos( $html, 'Slide uno 9252' )
);
$fields = [];
foreach ( array_keys( forestas_home_defaults() ) as $key ) {
	$fields[ $key ] = get_post_meta( $home, FORESTAS_HOME_META_PREFIX . $key, true );
}
foreach ( array_keys( forestas_home_image_fields() ) as $key ) {
	$fields[ $key ] = get_post_meta( $home, FORESTAS_HOME_META_PREFIX . $key, true );
}
$edit( 'testo della home', $front, fn() => forestas_home_save_fields( $home, [ 'trails_text' => 'Testo della home 9252' ] + $fields ), $has( 'Testo della home 9252' ) );
$edit( 'footer', $front, fn() => forestas_footer_save( [ 'socials' => [ array_key_first( FORESTAS_FOOTER_SOCIALS ) => 'https://social.example.test/9252' ] ] ), $has( 'social.example.test/9252' ) );
$edit( 'voce di menu', $front, fn() => wp_update_nav_menu_item( $menu->term_id, $item, [ 'menu-item-title' => 'Voce nuova 9252', 'menu-item-url' => home_url( '/voce-9252/' ), 'menu-item-status' => 'publish' ] ), $has( 'Voce nuova 9252' ) );
$edit( 'opzione di Impreza', $front, fn() => update_option( 'usof_options_Impreza', [ 'custom_html_head' => '<meta name="prova" content="9252">' ] + (array) $options['usof_options_Impreza'] ), $has( '<meta name="prova" content="9252">' ) );

// Codice: file dello stesso numero di versione con un'altra data. Il controllo si fa una volta al minuto: qui è già passato
$ready( $front );
touch( $code_file, $code_time + 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
wmwp_page_cache_state( 'code', [ 'tried' => time() - 61 ] + wmwp_page_cache_state( 'code' ) );
$from = $get( $front )[0];
$check( 'miss' === $from, "file del child cambiato: la pagina si ricalcola ({$from})" );
sleep( (int) ini_get( 'opcache.revalidate_freq' ) + 3 ); // Nei primi secondi la pagina non si salva: PHP può usare ancora il file di prima
$check( 'hit' === $ready( $front )[0], 'file del child cambiato: poi torna dalla copia' );

// Una scheda dei «Da sapere»: quante voci mostra
$tab   = (string) get_permalink( forestas_pagina_per_chiave( 'da-sapere-norme-di-comportamento' ) );
$count = fn( string $html ): int => substr_count( $html, '<article' );
$cards = $count( $ready( $tab )[1] );
$check( $cards > 1, "la scheda di prova ha più di una voce ({$cards})" );
$edit( 'voci di una scheda', $tab, fn() => forestas_tab_counts_save( [ 'da-sapere-norme-di-comportamento' => '1' ] ), fn( string $html ): bool => $count( $html ) < $cards && $count( $html ) > 0 );

// Una news: categoria, foto, traduzione
$edit( 'nome di un termine', $link, fn() => wp_update_term( $term, 'category', [ 'name' => 'Categoria nuova 9252' ] ), $has( 'Categoria nuova 9252' ) );
$edit( 'parte da vedere di una foto', $link, fn() => forestas_framing_save( $image, [ 'common' => [ 'x' => 12.5, 'y' => 0, 'zoom' => 1 ], 'formats' => [] ] ), $has( 'object-position:12.5%' ) );
$edit( 'crediti di una foto', $link, fn() => forestas_photo_save_credits( $image, [ FORESTAS_META_CREDITS => 'Archivio 9252' ] ), $has( 'Archivio 9252' ) );
$edit( 'traduzione di una news', $link_en, fn() => wp_update_post( [ 'ID' => $news_en, 'post_title' => 'New title 9252' ] ), $has( 'New title 9252' ) );

// Una stringa tradotta in WPML, che sta in tabelle sue
$string = (int) icl_register_string( 'forestas-prova-9252', 'text', 'Stringa 9252' );
icl_add_string_translation( $string, 'en-us', 'String 9252', 10 );
$ready( $link_en );
icl_add_string_translation( $string, 'en-us', 'New string 9252', 10 );
$from = $get( $link_en )[0];
$check( $string > 0 && 'miss' === $from, "traduzione di una stringa: la pagina inglese si ricalcola ({$from})" );

// Enti: conta la loro copia, non lo stato dei rinnovi, che il sito riscrive di continuo
$entes = get_option( FORESTAS_ENTES_OPTION, [] );
$check( ! empty( $entes['data'][0]['name']['it'] ), 'il sito ha la copia degli enti' );
if ( ! empty( $entes['data'][0]['name']['it'] ) ) {
	$entes['data'][0]['name']['it'] = 'Ente 9252';
	$list                           = home_url( '/enti/' );
	$edit( 'nome di un ente', $list, fn() => update_option( FORESTAS_ENTES_OPTION, $entes, false ), $has( 'Ente 9252' ) );
	update_option( FORESTAS_ENTES_STATE_OPTION, [ 'checked_at' => time() - 5 ] + (array) get_option( FORESTAS_ENTES_STATE_OPTION, [] ), false );
	$from = $get( $list )[0];
	$check( 'hit' === $from, "stato dei rinnovi degli enti: la pagina resta pronta ({$from})" );
}

// Dati di un termine, che si salvano a parte dal nome
$ready( $link );
update_term_meta( $term, 'forestas_prova_9252', 'x' );
$from = $get( $link )[0];
$check( 'miss' === $from, "dati di un termine: la pagina si ricalcola ({$from})" );

// La bacheca segna chi salva in una tabella sua (oc:9264), che le pagine non leggono: scriverci non svuota la cache
$ready( $link );
forestas_activity_store( $news, [ 'published_at' => '2026-12-31 09:25:02' ] );
$check( '2026-12-31 09:25:02' === ( forestas_activity_row( $news )->published_at ?? '' ), 'premessa: la riga della bacheca è scritta' );
$from = $get( $link )[0];
$check( 'hit' === $from, "riga della bacheca scritta: la pagina resta pronta ({$from})" );

// Aprire «Aspetto > Menu» senza salvare niente non svuota la cache: lì WPML mostra a ogni query le pagine di una lingua sola
// (WPML_Nav_Menu::parse_query), e le schede di News e «Da sapere» sembravano cambiate a ogni visita del pannello
forestas_regole_aggiorna();
$menus = function ( $query ) {
	if ( 'nav_menu_item' !== ( $query->query_vars['post_type'] ?? '' ) ) {
		$query->query_vars['suppress_filters'] = 0;
	}
};
$prepared = forestas_page_cache_paths( FORESTAS_PAGE_CACHE_PREPARED );
$ready( $link );
add_action( 'parse_query', $menus );
$rewritten = forestas_regole_aggiorna();
$in_menus  = forestas_page_cache_paths( FORESTAS_PAGE_CACHE_PREPARED );
$limited   = get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => FORESTAS_META_SCHEDA, 'suppress_filters' => true ] );
remove_action( 'parse_query', $menus );
// Senza questo limite i controlli qui sotto passerebbero anche con il difetto
$all_tabs = forestas_published_page_ids( FORESTAS_META_SCHEDA );
$check( $limited && count( $limited ) < count( $all_tabs ), 'premessa: come nella pagina dei menu, WPML dà le schede di una lingua sola (' . count( $limited ) . ' su ' . count( $all_tabs ) . ')' );
$from = $get( $link )[0];
$check( ! $rewritten && 'hit' === $from, 'pagina dei menu aperta: la pagina resta pronta (' . ( $rewritten ? 'regole riscritte, ' : '' ) . "{$from})" );
$rewritten && forestas_regole_aggiorna();
// Anche la configurazione della cache può riscriversi da quella pagina: le pagine da tenere pronte restano in tutte le lingue
$check( count( $prepared ) > 1 && $prepared === $in_menus, 'pagina dei menu aperta: pagine da tenere pronte ' . implode( ' ', $in_menus ) . ' invece di ' . implode( ' ', $prepared ) );

$restore();
$check( get_option( WMWP_PAGE_CACHE_OPTION, null ) === $options[ WMWP_PAGE_CACHE_OPTION ], 'interruttore rimesso com\'era' );
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

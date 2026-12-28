<?php
/**
 * Test (oc:9212): le categorie che reggono il sito per un redattore. Una news pubblicata sta sempre in News; le categorie lette
 * dalle pagine non si cancellano; categorie e tag tengono indirizzo e opzioni di Impreza. Su contenuti e categorie di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/site-terms.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nel database, quindi su dev e UAT non partono.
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
$post_ids = [];
$cleanup  = function () use ( &$post_ids ) {
	$_POST = [];
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	$post_ids = [];
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);


require_once ABSPATH . 'wp-admin/includes/admin.php';
$editor = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$admin  = (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
do_action( 'wpml_switch_language', 'it' );
$news    = (int) get_option( 'default_category' );
$english = (int) apply_filters( 'wpml_object_id', $news, 'category', false, 'en-us' );
$term    = get_term( $news );
$before  = [ $news => $term, $english => get_term( $english ) ]; // WPML può portare le modifiche sull'altra lingua
$check( 'news' === $term->slug && $english && $english !== $news, 'premessa: News è la categoria predefinita e c\'è in inglese' );
$other = wp_insert_term( 'Prova fuori da News 9212', 'category' )['term_id'];
$child = wp_insert_term( 'Prova dentro News 9212', 'category', [ 'parent' => $news ] )['term_id'];
$topic = wp_insert_term( 'Prova argomento 9212', 'tipologia_da_sapere' )['term_id'];
$tag   = wp_insert_term( 'Prova tag 9212', 'post_tag' )['term_id'];
$used  = forestas_termine_drupal( 'tipologia_news:4734', 'category' );
$guide = forestas_termine_drupal( 'tipologia_da_sapere:4709', 'tipologia_da_sapere' );

try {
	wp_set_current_user( $editor );
	$insert = function ( string $status, array $categories ) use ( &$post_ids ): int {
		$id         = wp_insert_post( [ 'post_type' => 'post', 'post_status' => $status, 'post_title' => 'Prova 9212', 'post_content' => 'TESTO', 'post_category' => $categories ] );
		$post_ids[] = $id;
		return $id;
	};
	$categories = function ( int $id ): array {
		$ids = array_map( 'intval', wp_get_post_categories( $id ) );
		sort( $ids );
		return $ids;
	};
	$sorted = function ( int ...$ids ): array {
		sort( $ids );
		return $ids;
	};
	$check( $sorted( $news, $other ) === $categories( $insert( 'publish', [ $other ] ) ), 'news pubblicata fuori da News: ci torna, e tiene l\'altra categoria' );
	// Solo in una sottocategoria uscirebbe dal sito il giorno in cui quella si sposta o si cancella
	$check( $sorted( $news, $child ) === $categories( $insert( 'publish', [ $child ] ) ), 'news in una sottocategoria: riceve anche News' );
	$check( [ $news ] === $categories( $insert( 'publish', [ $news ] ) ), 'news in News: resta com\'è' );
	$draft = $insert( 'draft', [ $other ] );
	$check( [ $other ] === $categories( $draft ), 'bozza: resta com\'è' );
	wp_publish_post( $draft );
	$check( $sorted( $news, $other ) === $categories( $draft ), 'bozza pubblicata: entra in News' );
	wp_set_current_user( $admin );
	$check( [ $other ] === $categories( $insert( 'publish', [ $other ] ) ), 'amministratore: sceglie lui' );

	// Categorie lette dalle pagine
	$check( $used && $guide, 'premessa: ci sono le categorie lette dalle pagine' );
	foreach ( [ 'News' => $news, 'News inglese' => $english, 'Attività/comunicazione' => $used->term_id, 'Come organizzare l\'escursione' => $guide->term_id ] as $name => $id ) {
		$check( ! user_can( $editor, 'delete_term', $id ), "{$name}: un redattore non la cancella" );
		$check( user_can( $editor, 'edit_term', $id ), "{$name}: un redattore la modifica" );
	}
	$check( user_can( $editor, 'delete_term', $other ) && user_can( $editor, 'delete_term', $child ), 'le altre categorie si cancellano come prima' );
	$check( user_can( $admin, 'delete_term', $used->term_id ), 'amministratore: può cancellarle' );

	// L'indirizzo di News
	wp_set_current_user( $editor );
	wp_update_term( $news, 'category', [ 'slug' => 'altro-9212', 'parent' => $other ] );
	clean_term_cache( $news, 'category' );
	$check( 'news' === get_term( $news )->slug && 0 === get_term( $news )->parent, 'News, redattore: indirizzo e posto restano' );
	// Il vecchio indirizzo di una categoria non porta al nuovo: i link già scritti, come «Leggi le F.A.Q.» nella Home, darebbero 404
	foreach ( [ 'category' => $child, 'tipologia_da_sapere' => $topic, 'post_tag' => $tag ] as $taxonomy => $id ) {
		$slug = get_term( $id )->slug;
		wp_update_term( $id, $taxonomy, [ 'slug' => 'altro-9212', 'name' => "Prova rinominata 9212 {$taxonomy}" ] );
		clean_term_cache( $id, $taxonomy );
		$check( $slug === get_term( $id )->slug, "{$taxonomy}, redattore: l'indirizzo resta" );
		$check( "Prova rinominata 9212 {$taxonomy}" === get_term( $id )->name, "{$taxonomy}, redattore: il nome cambia" );
	}

	// Header, template e footer di Impreza sulle news di una categoria: né mostrati né salvati per un redattore
	$fields = function ( int $id, string $taxonomy ): string {
		ob_start();
		do_action( "{$taxonomy}_edit_form_fields", get_term( $id ), $taxonomy );
		return (string) ob_get_clean();
	};
	set_current_screen( 'edit-category' );
	do_action( 'admin_init' );
	$check( ! str_contains( $fields( $child, 'category' ), 'pages_content_id' ), 'redattore: niente opzioni di Impreza nella categoria' );
	$check( ! str_contains( $fields( $tag, 'post_tag' ), 'pages_content_id' ), 'redattore: niente opzioni di Impreza nel tag' );
	$check( str_contains( $fields( $topic, 'tipologia_da_sapere' ), 'forestas_in_lista' ), 'redattore: i campi delle categorie «Da sapere» restano' );
	$_POST = [ 'pages_content_id' => '1' ];
	wp_update_term( $child, 'category', [ 'name' => 'Prova dentro News 9212' ] );
	$_POST = [];
	$check( '' === get_term_meta( $child, 'pages_content_id', true ), 'redattore: le opzioni di Impreza non si salvano' );

	// La descrizione si vede sul sito solo per le categorie «Da sapere»
	$css = function ( string $taxonomy ): string {
		set_current_screen( "edit-{$taxonomy}" );
		ob_start();
		forestas_hide_term_fields();
		return (string) ob_get_clean();
	};
	$check( str_contains( $css( 'category' ), '.term-description-wrap' ) && str_contains( $css( 'post_tag' ), '.term-description-wrap' ), 'categorie e tag: descrizione nascosta' );
	$check( ! str_contains( $css( 'category' ), '.term-parent-wrap' ), 'altra categoria: «Categoria genitore» resta' );
	$_GET['tag_ID'] = (string) forestas_news_term_ids()[0];
	$check( str_contains( $css( 'category' ), '.term-parent-wrap' ), 'News: «Categoria genitore» nascosta, è bloccata' );
	unset( $_GET['tag_ID'] );
	$check( '' !== $css( 'tipologia_da_sapere' ) && ! str_contains( $css( 'tipologia_da_sapere' ), '.term-description-wrap' ), 'categorie «Da sapere»: descrizione visibile' );

	// Le due categorie che un redattore non deve scegliere: la «News» doppia arrivata da Drupal e «Senza categoria» di WordPress
	$twin   = forestas_termine_drupal( 'tipologia_news:4733', 'category' )->term_id;
	$hidden = forestas_hidden_category_ids();
	$check( in_array( $twin, $hidden, true ) && in_array( 1, $hidden, true ) && ! array_intersect( $hidden, [ ...forestas_news_term_ids(), $used->term_id, $child ] ), 'categorie nascoste: la «News» doppia e «Senza categoria», non le altre' );
	$boxes = function (): string {
		ob_start();
		forestas_hide_unused_categories();
		return (string) ob_get_clean();
	};
	// Le voci che la regola prende davvero, nell'HTML dell'elenco di WordPress: gli id delle voci cambiano con le sue versioni
	$matched = function () use ( $boxes ): array {
		$page = new DOMDocument();
		$page->loadHTML( '<?xml encoding="utf-8"?><ul class="categorychecklist">' . wp_terms_checklist( 0, [ 'taxonomy' => 'category', 'echo' => false ] ) . '</ul>', LIBXML_NOERROR );
		preg_match_all( '#li:has\(> label > input\[value="(\d+)"\]\)#', $boxes(), $rules );
		$found = [];
		foreach ( $rules[1] as $value ) {
			foreach ( ( new DOMXPath( $page ) )->query( "//li[label/input[@value='{$value}']]" ) as $item ) {
				$found[] = (int) $value;
			}
		}
		sort( $found );
		return $found;
	};
	$check( [ 1, $twin ] === $matched(), 'redattore: nell\'elenco delle categorie una sola «News» e niente «Senza categoria» (' . wp_json_encode( $matched() ) . ')' );
	$count = fn(): int => (int) wp_count_terms( [ 'taxonomy' => 'category', 'hide_empty' => false ] );
	$all   = $count();
	forestas_exclude_unused_categories();
	$check( $all - 2 === $count(), 'redattore, pagina Categorie: il numero è quello delle righe che vede' );
	remove_all_filters( 'get_terms_args', 99 );
	$link = '<a href="edit.php?category_name=news">News</a>';
	$check( [ $link ] === array_values( apply_filters( 'post_column_taxonomy_links', [ $link, $link ], 'category', [] ) ), 'elenco degli articoli: «News» una volta sola' );
	$options = fn(): string => (string) wp_dropdown_categories( [ 'taxonomy' => 'category', 'hide_empty' => 0, 'hierarchical' => 1, 'echo' => 0 ] );
	$check( ! str_contains( $options(), "value=\"{$twin}\"" ) && str_contains( $options(), "value=\"{$news}\"" ), 'redattore: nelle tendine una sola «News»' );

	// Con la tendina di WPML una categoria italiana diventerebbe inglese, e le sue news la perderebbero
	$script = function ( string $taxonomy ): string {
		set_current_screen( "edit-{$taxonomy}" );
		ob_start();
		forestas_lock_term_language();
		return (string) ob_get_clean();
	};
	$check( str_contains( $script( 'category' ), 'select.disabled = true' ) && has_action( 'admin_footer-term.php', 'forestas_lock_term_language' ), 'redattore: lingua e originale di una categoria si leggono e basta' );

	wp_set_current_user( $admin );
	$check( '' === $css( 'category' ) && '' === $script( 'category' ), 'amministratore: vede tutti i campi' );
	forestas_exclude_unused_categories();
	$check( $all === $count(), 'amministratore, pagina Categorie: ci sono tutte' );
	$check( '' === $boxes() && str_contains( $options(), "value=\"{$twin}\"" ), 'amministratore: vede tutte le categorie' );
	wp_update_term( $child, 'category', [ 'slug' => 'altro-9212' ] );
	$check( 'altro-9212' === get_term( $child )->slug, 'amministratore: cambia l\'indirizzo' );
} finally {
	global $wpdb;
	foreach ( $before as $id => $old ) {
		$wpdb->update( $wpdb->terms, [ 'slug' => $old->slug, 'name' => $old->name ], [ 'term_id' => $id ] );
		$wpdb->update( $wpdb->term_taxonomy, [ 'parent' => $old->parent ], [ 'term_id' => $id ] );
	}
	wp_set_current_user( $admin );
	wp_delete_term( $child, 'category' );
	wp_delete_term( $topic, 'tipologia_da_sapere' );
	wp_delete_term( $tag, 'post_tag' );
	wp_delete_term( $other, 'category' );
	clean_term_cache( array_keys( $before ), 'category' );
}

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

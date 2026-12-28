<?php
/**
 * Test (oc:9197): riquadro «Accordion» nell'editor. Dove compare, cosa salva, sola lettura sulle traduzioni, revisioni,
 * ripristino e anteprima. Su contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/accordion-admin.php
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
$create = function ( string $type, array $fields = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova accordion', 'post_content' => 'DESCRIZIONE' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
$translate = function ( int $original, int $translation, string $type ): void {
	$trid = apply_filters( 'wpml_element_trid', null, $original, "post_{$type}" );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $translation, 'element_type' => "post_{$type}", 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
};

require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/revision.php';
wp_set_current_user( (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );

$a   = 'v0000000a';
$b   = 'v0000000b';
$g        = 'g0000000a';
$h        = 'g0000000b';
$items_of = fn( int $id ): array => array_merge( [], ...array_column( forestas_accordion_get( $id ), 'items' ) );
$box = function ( int $id ): string {
	ob_start();
	forestas_accordion_box( get_post( $id ) );
	return (string) ob_get_clean();
};
$submit = function ( int $id, array $fields, array $post = [] ): void {
	$_POST = wp_slash( $fields + [ 'post_ID' => (string) $id, FORESTAS_ACCORDION_NONCE => wp_create_nonce( FORESTAS_ACCORDION_NONCE ), 'wpf_accordion_sent' => '1' ] );
	wp_update_post( $post + [ 'ID' => $id ] );
	$_POST = [];
};
$saved = fn( int $id ) => get_post_meta( $id, FORESTAS_ACCORDION_ITEMS, true );

// Dove compare (R1)
$has_box = function ( string $type, int $id ): bool {
	$GLOBALS['wp_meta_boxes'] = [];
	set_current_screen( $type );
	do_action( 'add_meta_boxes', $type, get_post( $id ) );
	$found = str_contains( (string) wp_json_encode( $GLOBALS['wp_meta_boxes'] ), '"forestas-accordion"' );
	$GLOBALS['wp_meta_boxes'] = [];
	return $found;
};
$post = $create( 'post' );
$page = $create( 'page' );
$check( $has_box( 'post', $post ) && $has_box( 'page', $page ), 'riquadro su news e pagina nuova' );
$check( $has_box( 'evento', $create( 'evento' ) ) && $has_box( 'da_sapere', $create( 'da_sapere' ) ), 'riquadro su eventi e «Da sapere»' );
$check( ! $has_box( 'page', (int) get_option( 'page_on_front' ) ) && ! $has_box( 'slide', $create( 'slide' ) ), 'niente riquadro su Home e slide' );

// Salvataggio (R2, R4, R6)
$submit(
	$post,
	[
		FORESTAS_ACCORDION_ITEMS    => [
			$b          => [ 'title' => 'B "virgolette" \\ barra', 'text' => "L'acqua <b>x</b>" ],
			'v000000ff' => [ 'title' => '', 'text' => '<p>&nbsp;</p>' ],
			$a          => [ 'title' => 'Solo titolo', 'text' => '' ],
			'x y'       => [ 'title' => 'Codice non valido', 'text' => 'Testo' ],
		],
		FORESTAS_ACCORDION_TITLES   => [ $g => 'Domande', $h => 'Vuoto con titolo', 'g0000000c' => ' ' ],
		FORESTAS_ACCORDION_LAYOUT   => [ 'g0000000c' => [ 'position' => 'before' ], $g => [ 'position' => 'before', 'items' => [ $b, 'v000000ff' ] ], $h => [ 'position' => '' ] ],
	]
);
$items = (array) $saved( $post );
$keys  = array_keys( $items );
$check( 3 === count( $items ) && [ $b, $a ] === array_slice( $keys, 0, 2 ), 'ordine e codici conservati, voce vuota scartata, incompleta salvata' );
$check( 1 === preg_match( FORESTAS_ACCORDION_ID_PATTERN, (string) ( $keys[2] ?? '' ) ), 'codice non valido sostituito' );
$check( 'B "virgolette" \\ barra' === ( $items[ $b ]['title'] ?? '' ) && "L'acqua <b>x</b>" === ( $items[ $b ]['text'] ?? '' ), 'virgolette, apostrofi e barre intatti' );
$check( [ $g => 'Domande', $h => 'Vuoto con titolo' ] === get_post_meta( $post, FORESTAS_ACCORDION_TITLES, true ), 'titoli dei gruppi salvati' );
$layout = (array) get_post_meta( $post, FORESTAS_ACCORDION_LAYOUT, true );
$check( [ $g => [ 'position' => 'before', 'items' => [ $b ] ], $h => [ 'position' => '', 'items' => array_slice( $keys, 1 ) ] ] === $layout, 'gruppi: posizioni e voci, senza quello vuoto; voci senza gruppo nell\'ultimo: ' . wp_json_encode( $layout ) );
$_POST = wp_slash( [ 'post_ID' => (string) $post, FORESTAS_ACCORDION_NONCE => wp_create_nonce( FORESTAS_ACCORDION_NONCE ), FORESTAS_ACCORDION_ITEMS => [ $a => [ 'title' => 'x', 'text' => 'y' ] ] ] );
wp_update_post( [ 'ID' => $post ] );
$_POST = [];
$check( $items === $saved( $post ), 'modulo arrivato a metà: niente cambia' );
$submit( $page, [ FORESTAS_ACCORDION_ITEMS => [ $a => [ 'title' => 'A', 'text' => 'Testo' ] ], FORESTAS_ACCORDION_NONCE => 'sbagliato' ] );
$check( '' === $saved( $page ), 'senza nonce valido non salva' );

// Riquadro (R3, R5, R6, R19)
$html = $box( $post );
$check( str_contains( $html, '<div class="forestas-place-page"><p class="description" id="forestas-accordion-excerpt-help">' ), 'aiuto sul Riassunto: con «Solo titolo centrato» sparisce, come il campo' );
$check( str_contains( $html, 'name="wpf_accordion_items[' . $b . '][title]"' ) && str_contains( $html, 'name="wpf_accordion_items[' . $b . '][text]"' ), 'campi con il nome dei meta' );
$check( strrpos( $html, 'name="wpf_accordion_sent"' ) > strrpos( $html, 'name="wpf_accordion_items' ), 'campo di fine modulo per ultimo' );
preg_match_all( '/aria-describedby="([^"]+)"/', $html, $described );
$missing = array_filter( $described[1], fn( string $id ): bool => ! str_contains( $html, 'id="' . $id . '"' ) );
$check( count( $described[1] ) >= 4 && ! $missing, 'aiuti legati ai campi: ' . implode( ', ', $missing ) );
$check( 2 === substr_count( explode( '<template', $html )[0], '<section class="forestas-accordion-group' ) && str_contains( $html, 'name="wpf_accordion_titles[' . $h . ']"' ) && 1 === preg_match( '/name="wpf_accordion_layout\[' . $g . '\]\[items\]\[\]" value="' . $b . '"/', $html ), 'un riquadro per gruppo, con le sue voci' );
preg_match_all( '/ id="([^"]+)"/', explode( '<template', $html )[0], $ids );
$check( count( $ids[1] ) === count( array_unique( $ids[1] ) ), 'nessun id ripetuto' );
$check( str_contains( $html, '#voce-' . $b ) && 1 === substr_count( explode( '<template', $html )[0], 'is-incomplete' ), 'link diretto e una voce incompleta segnalata' );

// Traduzione: sola lettura, mai scritta (R14, R17)
$en = $create( 'post' );
$translate( $post, $en, 'post' );
$english = [ $b => [ 'title' => 'B en', 'text' => 'Text B' ] ];
update_post_meta( $en, FORESTAS_ACCORDION_ITEMS, $english );
$html = $box( $en );
$check( ! str_contains( $html, 'name="wpf_accordion' ) && ! str_contains( $html, '<textarea' ) && str_contains( $html, 'B en' ), 'traduzione in sola lettura' );
$check( 1 === preg_match( '/<a [^>]*href="[^"]*(translation-queue|post-new|post\.php|tm%2F|tm\/)[^"]*"/', $html ), 'traduzione: link a WPML' );
// Traduzione creata dal selettore di lingua: la bozza nuova non è ancora collegata, ma l'indirizzo dice di cosa è traduzione
$draft                = $create( 'post', [ 'post_status' => 'auto-draft' ] );
$_GET['trid']         = (string) apply_filters( 'wpml_element_trid', null, $post, 'post_post' );
$_GET['source_lang']  = 'it';
$_GET['lang']         = 'en-us';
$html                 = $box( $draft );
unset( $_GET['trid'], $_GET['source_lang'], $_GET['lang'] );
$check( ! str_contains( $html, 'name="wpf_accordion' ) && str_contains( $html, 'Da tradurre' ), 'bozza di una traduzione nuova: sola lettura' );
$submit( $en, [ FORESTAS_ACCORDION_ITEMS => [ $a => [ 'title' => 'Italiano', 'text' => 'Testo' ] ] ] );
$check( $english === $saved( $en ), 'traduzione mai scritta dal modulo' );
$_POST = wp_slash( [ 'post_ID' => (string) $post, FORESTAS_ACCORDION_NONCE => wp_create_nonce( FORESTAS_ACCORDION_NONCE ), 'wpf_accordion_sent' => '1', FORESTAS_ACCORDION_ITEMS => $items ] );
wp_update_post( [ 'ID' => $en ] );
$_POST = [];
$check( $english === $saved( $en ), 'salvare l\'italiano non scrive sull\'inglese' );
$only_en = $create( 'post' );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $only_en, 'element_type' => 'post_post', 'trid' => false, 'language_code' => 'en-us', 'source_language_code' => null ] );
$check( str_contains( $box( $only_en ), 'name="wpf_accordion_sent"' ), 'solo inglese: modificabile' );

// Revisioni (R18)
$two = [ $b => [ 'title' => 'B', 'text' => 'Testo B' ], $a => [ 'title' => 'A', 'text' => 'Testo A' ] ];
$submit( $post, [ FORESTAS_ACCORDION_ITEMS => $two ] );
$before = wp_get_post_revisions( $post );
$submit( $post, [ FORESTAS_ACCORDION_ITEMS => [ $a => $two[ $a ] ] ] );
$after = wp_get_post_revisions( $post );
$check( count( $after ) === count( $before ) + 1, 'cambiare solo una voce crea una revisione' );
$check( [] === $items_of( $en ), 'voce tolta in italiano: sparisce in inglese' );
$diff = wp_get_revision_ui_diff( $post, array_key_first( $before ), array_key_first( $after ) );
$row  = array_values( array_filter( (array) $diff, fn( $field ) => 'forestas_accordion' === $field['id'] ) );
$check( 1 === count( $row ) && str_contains( $row[0]['diff'], 'Testo B' ) && ! str_contains( $row[0]['diff'], 'Array' ), 'differenze leggibili' );
wp_restore_post_revision( array_key_first( $before ) );
$check( $two === $saved( $post ), 'il ripristino riporta la voce tolta' );
$check( [ $b ] === array_keys( $items_of( $en ) ), 'e in inglese torna la sua traduzione' );

// Anteprima di un contenuto pubblicato: legge la copia automatica. Come il pulsante «Anteprima», per due volte di fila
$preview_with = function ( array $fields ) use ( $post ): array {
	$_POST = wp_slash( $fields + [ 'post_ID' => (string) $post, 'wp-preview' => 'dopreview', '_wpnonce' => wp_create_nonce( 'update-post_' . $post ), 'wpf_accordion_sent' => '1', 'post_type' => 'post', 'post_title' => 'Prova accordion', 'post_content' => 'DESCRIZIONE', 'post_excerpt' => '' ] );
	forestas_accordion_reset_preview();
	wp_create_post_autosave( $post );
	$_POST               = [];
	$GLOBALS['post']     = get_post( $post );
	add_filter( 'get_post_metadata', '_wp_preview_meta_filter', 10, 4 );
	$preview = forestas_accordion_get( $post );
	remove_filter( 'get_post_metadata', '_wp_preview_meta_filter', 10 );
	return $preview;
};
$preview = $preview_with( [ FORESTAS_ACCORDION_ITEMS => [ $b => [ 'title' => 'B', 'text' => 'Bozza <script>alert(1)</script>nuova' ] ], FORESTAS_ACCORDION_TITLES => [ $g => 'Provvisorio' ], FORESTAS_ACCORDION_LAYOUT => [ $g => [ 'position' => 'before', 'items' => [ $b ] ] ] ] )[ $g ];
$check( 'before' === $preview['position'] && 'Provvisorio' === $preview['title'] && [ 'Bozza nuova' ] === array_column( $preview['items'], 'text' ), 'anteprima: voci non ancora pubblicate, ripulite' );
$preview = $preview_with( [ FORESTAS_ACCORDION_ITEMS => [ $b => [ 'title' => 'B', 'text' => 'Seconda bozza' ] ], FORESTAS_ACCORDION_TITLES => [ $g => '' ], FORESTAS_ACCORDION_LAYOUT => [ $g => [ 'position' => '', 'items' => [ $b ] ] ] ] )[ $g ];
$check( '' === $preview['title'] && [ 'Seconda bozza' ] === array_column( $preview['items'], 'text' ), 'seconda anteprima con solo gli accordion cambiati' );
$check( [] === $preview_with( [ FORESTAS_ACCORDION_ITEMS => '' ] ), 'anteprima con tutte le voci tolte' );
$check( $two === $saved( $post ), 'l\'anteprima non cambia ciò che è pubblicato' );

// Salvataggio automatico periodico: invia solo titolo, testo e riassunto, e riusa la copia che trova. Ripristinarlo
// recupera la descrizione e non tocca gli accordion salvati nel frattempo
$autosave_with = function ( string $content ) use ( $post ): int {
	$data  = [ 'post_ID' => (string) $post, 'post_type' => 'post', 'post_title' => 'Prova accordion', 'post_content' => $content, 'post_excerpt' => '' ];
	$_POST = wp_slash( [ 'data' => [ 'wp_autosave' => $data ] ] );
	$id    = wp_create_post_autosave( wp_slash( $data ) );
	$_POST = [];
	return (int) $id;
};
$autosaved = wp_get_post_autosave( $post, get_current_user_id() );
if ( $autosaved ) {
	wp_delete_post_revision( $autosaved->ID );
}
$submit( $post, [ FORESTAS_ACCORDION_ITEMS => '' ] );
$first = $autosave_with( 'Prima stesura' );
$submit( $post, [ FORESTAS_ACCORDION_ITEMS => $two ] );
$second = $autosave_with( "Seconda stesura con l'apostrofo" );
$check( $first > 0 && $first === $second, 'il salvataggio automatico riusa la stessa copia' );
wp_restore_post_revision( $second );
$check( "Seconda stesura con l'apostrofo" === get_post( $post )->post_content && $two === $saved( $post ), 'ripristinare un salvataggio automatico non toglie le voci salvate' );

// Voci viste in anteprima e non ancora salvate: un salvataggio automatico successivo le lascia nella copia
$preview_with( [ FORESTAS_ACCORDION_ITEMS => [ $b => [ 'title' => 'B', 'text' => 'Solo anteprima' ] ] ] );
$copy = wp_get_post_autosave( $post, get_current_user_id() )->ID;
$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_modified' => '2099-01-01 00:00:00', 'post_modified_gmt' => '2099-01-01 00:00:00' ], [ 'ID' => $copy ] );
clean_post_cache( $copy );
$autosave_with( 'Terza stesura' );
$check( 'Solo anteprima' === ( get_metadata( 'post', $copy, FORESTAS_ACCORDION_ITEMS, true )[ $b ]['text'] ?? '' ), 'le voci viste in anteprima restano nel salvataggio automatico' );

// Il CSS dell'editor sta nella pagina e non nella testata: lì lo supera quello di TinyMCE, e i tasti accesi restano bianchi
// su bianco in tutti gli editor della schermata
$load = 'forestas_accordion_load_editor';
if ( is_callable( $load ) ) {
	$load();
}
$check( (bool) did_action( 'wp_enqueue_editor' ), 'editor: script caricati' );
$check( ! wp_style_is( 'editor-buttons' ), 'editor: stile dei tasti fuori dalla testata' );
ob_start();
do_action( 'admin_footer', '' );
$check( str_contains( (string) ob_get_clean(), 'editor-buttons-css' ), 'editor: stile dei tasti nella pagina' );

$cleanup();
echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

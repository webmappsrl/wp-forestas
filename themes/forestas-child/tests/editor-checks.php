<?php
/**
 * Test (oc:9212): gli errori umani di chi scrive. Titolo vuoto, date di un evento sbagliate, indirizzi scritti male, nomi che
 * coincidono con un indirizzo del sito, file che non sono foto nella galleria, foto e link che i visitatori non vedono. Contenuti e
 * file di prova si cancellano alla fine.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-checks.php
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
$posts    = [];
$files    = [];
$editor   = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$cleanup  = function () use ( &$posts, &$files, $editor ) {
	global $wpdb;
	$_POST = [];
	delete_transient( "forestas_editor_warnings_{$editor}_list" );
	foreach ( $posts as $id ) {
		delete_transient( "forestas_editor_warnings_{$editor}_{$id}" );
		wp_delete_post( $id, true );
	}
	// WPML crea da solo una copia di ogni file: si tolgono tutte
	foreach ( $files as $file ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}
	// Senza le caselle, le prove sulle categorie ne creano due: il nome sbagliato e l'id preso per un nome
	foreach ( get_terms( [ 'taxonomy' => 'tipologia_da_sapere', 'hide_empty' => false ] ) as $term ) {
		if ( 'Come vestirse' === $term->name || ctype_digit( $term->name ) ) {
			wp_delete_term( $term->term_id, 'tipologia_da_sapere' );
		}
	}
	[ $posts, $files ] = [ [], [] ];
};
register_shutdown_function( $cleanup );
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

require_once ABSPATH . 'wp-admin/includes/admin.php';
do_action( 'wpml_switch_language', 'it' );
wp_set_current_user( $editor );
$create = function ( string $type, string $title, string $status = 'publish', string $content = 'Testo', array $more = [] ) use ( &$posts ): int {
	$id      = wp_insert_post( wp_slash( [ 'post_type' => $type, 'post_status' => $status, 'post_title' => $title, 'post_content' => $content ] + $more ) );
	$posts[] = $id;
	return $id;
};
// «Aggiorna» dell'editor: i campi del riquadro arrivano in $_POST
$submit = function ( int $id, array $fields, array $post = [] ): void {
	$_POST = wp_slash( [ 'post_ID' => $id, FORESTAS_RIQUADRO_NONCE => wp_create_nonce( FORESTAS_RIQUADRO_NONCE ) ] + $fields );
	wp_update_post( wp_slash( [ 'ID' => $id ] + $post + $fields ) );
	$_POST = [];
};
$warned = function ( int $id ): string {
	$text = implode( ' ', forestas_editor_warnings( $id ) );
	delete_transient( 'forestas_editor_warnings_' . get_current_user_id() . "_{$id}" );
	return $text;
};

// Titolo vuoto
foreach ( FORESTAS_CHECKED_TYPES as $type ) {
	$id = $create( $type, " \u{00A0} ", 'draft' );
	wp_update_post( [ 'ID' => $id, 'post_status' => 'publish' ] );
	$check( 'draft' === get_post_status( $id ) && '' === get_post_field( 'post_name', $id ), "{$type} senza titolo: resta in bozza, senza indirizzo: " . get_post_status( $id ) . ' ' . get_post_field( 'post_name', $id ) );
	$check( str_contains( $warned( $id ), 'Senza titolo' ), "{$type} senza titolo: avviso" );
}
$news = $create( 'post', 'Prova 9212 titolo' );
wp_update_post( [ 'ID' => $news, 'post_title' => '' ] );
$check( 'publish' === get_post_status( $news ) && 'Prova 9212 titolo' === get_post( $news )->post_title, 'news online: il titolo cancellato torna quello di prima' );
$check( str_contains( $warned( $news ), 'quello di prima' ), 'news online senza titolo: avviso' );
$check( 'draft' === get_post_status( $create( 'post', '', 'draft' ) ), 'bozza senza titolo: si salva' );

// Date di un evento
foreach ( [ [ '2027-02-10', '', true ], [ '2027-02-10', '2027-02-12', true ], [ '', '', false ], [ '2027-02-10', '2027-02-09', false ], [ '0026-12-28', '', false ], [ '2027-02-31', '', false ], [ '2027-02-10', '20270-02-12', false ], [ '2099-01-01', '', false ] ] as [ $start, $end, $ok ] ) {
	$check( $ok === ( '' === forestas_event_dates_error( $start, $end ) ), "date «{$start}» «{$end}»: " . forestas_event_dates_error( $start, $end ) );
}
$dates = fn( string $start, string $end, string $place = '' ): array => [ 'forestas_evento_presente' => '1', 'forestas_evento_inizio' => $start, 'forestas_evento_fine' => $end, 'forestas_luogo_locality' => $place ];
$saved = fn( int $id ): array => [ get_post_status( $id ), get_post_meta( $id, FORESTAS_META_EVENTO_INIZIO, true ), get_post_meta( $id, FORESTAS_META_EVENTO_FINE, true ) ];
$event = $create( 'evento', 'Prova 9212 evento', 'draft' );
$submit( $event, $dates( '', '' ), [ 'post_status' => 'publish' ] );
$check( 'draft' === get_post_status( $event ) && str_contains( $warned( $event ), 'bozza' ), 'evento senza data: resta in bozza, con un avviso' );
$submit( $event, $dates( '2027-02-10', '2027-02-12' ), [ 'post_status' => 'publish' ] );
$check( [ 'publish', '2027-02-10', '2027-02-12' ] === $saved( $event ) && '' === $warned( $event ), 'evento con le date giuste: online' );
$submit( $event, $dates( '2027-02-10', '2027-01-12', 'Nuoro' ) );
$check( [ 'publish', '2027-02-10', '2027-02-12' ] === $saved( $event ), 'evento online con una data sbagliata: resta online con quelle di prima: ' . implode( ' ', $saved( $event ) ) );
$check( str_contains( $warned( $event ), 'restano le date di prima' ) && 'Nuoro' === ( get_post_meta( $event, FORESTAS_META_EVENTO_LUOGO, true )['locality'] ?? '' ), 'evento online con una data sbagliata: avviso, e il resto si salva' );
$submit( $event, $dates( '', '' ), [ 'post_status' => 'draft' ] );
$check( [ 'draft', '', '' ] === $saved( $event ), 'evento rimesso in bozza apposta: si salva com\'è' );

$submit( $event, $dates( wp_date( 'Y-m-d', time() - 40 * DAY_IN_SECONDS ), '' ), [ 'post_status' => 'publish' ] );
$check( 'publish' === get_post_status( $event ) && str_contains( $warned( $event ), 'già passata' ), 'evento pubblicato con una data passata: online, con un avviso' );
$submit( $event, $dates( wp_date( 'Y-m-d', time() - 40 * DAY_IN_SECONDS ), '' ) );
$check( '' === $warned( $event ), 'evento passato già online: nessun avviso a ogni salvataggio' );

// Più schede aperte: l'elenco mostra solo gli avvisi della modifica rapida, quelli dell'editor aspettano nella loro pagina
$print = function ( string $base, ?int $id = null ): string {
	set_current_screen( 'edit' === $base ? 'edit-post' : 'post' );
	$GLOBALS['post'] = $id ? get_post( $id ) : null;
	ob_start();
	forestas_editor_notices();
	return (string) ob_get_clean();
};
forestas_editor_warn( $news, 'Avviso dell\'editor' );
$_REQUEST['bulk_edit'] = '1';
forestas_editor_warn( $event, 'Avviso dell\'elenco' );
unset( $_REQUEST['bulk_edit'] );
$list = $print( 'edit' );
$check( str_contains( $list, 'Prova 9212 evento</strong>: Avviso dell&#039;elenco' ) && ! str_contains( $list, 'editor' ), "elenco: solo i suoi avvisi, con il titolo: {$list}" );
$check( str_contains( $print( 'post', $news ), 'Avviso dell&#039;editor' ) && '' === $print( 'post', $news ) && '' === $print( 'edit' ), 'pagina: il suo avviso, una volta sola' );

// Indirizzi
$own = home_url( '/wp-admin/post.php?post=1&action=edit' );
foreach ( [
	''                                  => '',
	' www.example.org '                 => 'https://www.example.org',
	'http://www.example.org/a'          => 'http://www.example.org/a',
	'https://www.example.org/a b.pdf'   => 'https://www.example.org/a%20b.pdf',
	'/news/x/'                          => '/news/x/',
	'info@example.org'                  => 'mailto:info@example.org',
	'mailto:info@example.org'           => 'mailto:info@example.org',
	'mailto:info@example.org?subject=a%20b' => 'mailto:info@example.org?subject=a%20b',
	'tel:+39070123456'                  => 'tel:+39070123456',
	'www.tiktok.com/@sardegna.sentieri' => 'https://www.tiktok.com/@sardegna.sentieri',
	'mailto:a@example.org,b@example.org' => 'mailto:a@example.org,b@example.org',
	'mailto:a@example.org,b'            => null,
	'#voce-v1'                          => '#voce-v1',
	'?s=res'                            => '?s=res',
	'https://www.example.org/wp-admin/admin-ajax.php?action=download&id=3' => 'https://www.example.org/wp-admin/admin-ajax.php?action=download&id=3',
	'ftp://ftp.example.org/a.pdf'       => null,
	'bando'                             => null,
	'sito della regione'                => null,
	'https://sito della regione.it'     => null,
	'news/x'                            => null,
	'htps://www.example.org'            => null,
	'http:/www.example.org'             => null,
	'javascript:alert(1)'               => null,
	$own                                => null,
	'/wp-admin/'                        => null,
	home_url( '/?p=1&preview=true' )    => null,
	'file:///C:/bando.pdf'              => null,
] as $typed => $expected ) {
	$check( forestas_clean_link( (string) $typed ) === $expected, "indirizzo «{$typed}»: " . wp_json_encode( forestas_clean_link( (string) $typed ) ) );
}
$links = fn( array $rows ): array => [ FORESTAS_META_COLLEGAMENTI . '_presente' => '1', FORESTAS_META_COLLEGAMENTI => [ 'url' => array_column( $rows, 0 ), 'titolo' => array_column( $rows, 1 ) ] ];
update_post_meta( $news, FORESTAS_META_COLLEGAMENTI, [ [ 'titolo' => 'Vecchio', 'url' => 'http://vecchio' ] ] );
$submit( $news, $links( [ [ 'http://vecchio', 'Vecchio' ], [ 'www.example.org', 'Buono' ], [ 'bando', 'Rotto' ], [ '', 'Solo testo' ], [ $own, 'Pannello' ], [ '', '' ] ] ) );
$check( [ 'http://vecchio', 'https://www.example.org' ] === array_column( (array) get_post_meta( $news, FORESTAS_META_COLLEGAMENTI, true ), 'url' ), 'collegamenti: quelli di prima restano, quelli rotti no: ' . wp_json_encode( get_post_meta( $news, FORESTAS_META_COLLEGAMENTI, true ) ) );
$text = $warned( $news );
$check( str_contains( $text, '«bando»' ) && str_contains( $text, '«Rotto»' ) && str_contains( $text, '«Solo testo»' ) && str_contains( $text, 'pannello' ), "collegamenti: l'avviso dice quali e perché: {$text}" );

$check( str_contains( forestas_link_problem( 'ftp://ftp.example.org/a.pdf' ), 'browser' ) && str_contains( forestas_link_problem( 'bando' ), 'completo' ), 'il motivo segue lo sbaglio' );

// Pulsante di una slide
$slide = $create( 'slide', 'Prova 9212 slide', 'draft' );
forestas_slide_save_fields( $slide, [ 'heading' => 'x', 'link_url' => 'www.example.org' ] );
$check( 'https://www.example.org' === get_post_meta( $slide, FORESTAS_META_SLIDE_LINK_URL, true ), 'slide: indirizzo completato' );
forestas_slide_save_fields( $slide, [ 'heading' => 'x', 'link_url' => 'percorso bello' ] );
$check( 'https://www.example.org' === get_post_meta( $slide, FORESTAS_META_SLIDE_LINK_URL, true ) && str_contains( $warned( $slide ), '«percorso bello»' ), 'slide: con un indirizzo sbagliato resta quello di prima, con un avviso' );
forestas_slide_save_fields( $slide, [ 'heading' => 'x', 'link_url' => '' ] );
$check( '' === get_post_meta( $slide, FORESTAS_META_SLIDE_LINK_URL, true ), 'slide: indirizzo tolto' );

// Slide senza foto: nella home sarebbe un riquadro grigio
wp_update_post( [ 'ID' => $slide, 'post_status' => 'publish', 'post_content' => 'Testo' ] );
update_post_meta( $slide, FORESTAS_META_SLIDE_VISIBLE, '1' );
$shown = fn(): bool => in_array( $slide, wp_list_pluck( forestas_home_slide_posts( 'it' ), 'ID' ), true );
$check( ! $shown() && str_contains( implode( ' ', forestas_content_problems( get_post( $slide ) ) ), 'manca la foto' ), 'slide senza foto: non si vede nella home, con un avviso' );
$check( str_contains( forestas_slide_position_label( $slide, 0, 3 ), 'manca la foto' ), 'elenco delle slide: dice che manca la foto' );
set_post_thumbnail( $slide, (int) get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image/jpeg', 'numberposts' => 1, 'fields' => 'ids' ] )[0] );
$check( $shown() && [] === forestas_content_problems( get_post( $slide ) ), 'slide con la foto: si vede, nessun avviso' );

// Nomi che coincidono con un indirizzo del sito
$tab = explode( '/', forestas_schede_figlie()[0] ?? '' );
$check( 2 === count( $tab ), 'premessa: c\'è una scheda figlia' );
foreach ( [ [ 'post', 'Eventi' ], [ 'post', '2027' ], [ 'da_sapere', 'FAQ' ], [ 'page', 'Avvisi' ], [ 'page', 'Enti' ] ] as [ $type, $title ] ) {
	$id   = $create( $type, $title );
	$path = trim( (string) wp_parse_url( get_permalink( $id ), PHP_URL_PATH ), '/' );
	$check( sanitize_title( $title ) !== get_post_field( 'post_name', $id ) && forestas_address_is_free( $path, $type ), "{$type} «{$title}»: indirizzo che si apre: {$path}" );
}
// Sotto queste pagine ogni indirizzo è di un percorso, di un ente o di un «da sapere»: il nome resta quello scritto, e un avviso lo dice
$calls = 0;
$count = function ( $slug ) use ( &$calls ) {
	if ( ++$calls > 200 ) {
		throw new RuntimeException( 'la ricerca di un nome libero non finisce' );
	}
	return $slug;
};
add_filter( 'wp_unique_post_slug', $count, 1 );
foreach ( [ 'sentieri', 'da-sapere' ] as $parent ) {
	$child = $create( 'page', 'Prova 9212 figlia', 'publish', 'Testo', [ 'post_parent' => get_page_by_path( $parent )->ID ] );
	$check( 'prova-9212-figlia' === get_post_field( 'post_name', $child ), "pagina sotto {$parent}: si salva con il suo nome: " . get_post_field( 'post_name', $child ) );
	$check( str_contains( implode( ' ', forestas_content_problems( get_post( $child ) ) ), 'non si apre' ), "pagina sotto {$parent}: avviso" );
}
$child = $create( 'page', 'Prova 9212 figlia', 'publish', 'Testo', [ 'post_parent' => $create( 'page', 'Prova 9212 madre' ) ] );
$check( [] === forestas_content_problems( get_post( $child ) ) && 'prova-9212-figlia' === get_post_field( 'post_name', $child ), 'pagina sotto una pagina della redazione: nessun avviso' );
remove_filter( 'wp_unique_post_slug', $count, 1 );
$rules = $GLOBALS['wp_rewrite']->rules;
add_filter( 'pre_option_rewrite_rules', $no_rules = fn() => [ 'nessuna' => 'index.php' ] );
$GLOBALS['wp_rewrite']->rules = null;
$check( 'x' === forestas_free_slug( 'x', 0, 'publish', 'post', 0 ), 'senza regole degli indirizzi il nome resta quello scritto' );
remove_filter( 'pre_option_rewrite_rules', $no_rules );
$GLOBALS['wp_rewrite']->rules = $rules;
$plain = $create( 'post', 'Prova 9212 indirizzo normale' );
$check( 'prova-9212-indirizzo-normale' === get_post_field( 'post_name', $plain ), 'gli altri indirizzi non cambiano' );
$busy = [];
foreach ( get_posts( [ 'post_type' => FORESTAS_CHECKED_TYPES, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true, 'exclude' => $posts ] ) as $post ) {
	$path = trim( (string) preg_replace( '#^/en(?=/)#', '', (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ) ), '/' );
	if ( '' !== $path && ! forestas_address_is_free( $path, $post->post_type ) ) {
		$busy[] = $path;
	}
}
$check( [] === $busy, 'contenuti già online: nessun falso allarme: ' . implode( ', ', array_slice( $busy, 0, 5 ) ) );

// Galleria: solo foto
$file = function ( string $name, string $mime ) use ( &$files ): int {
	$upload  = wp_upload_bits( "prova-9212-{$name}", null, 'x' );
	$id      = wp_insert_attachment( [ 'post_mime_type' => $mime, 'post_title' => $name, 'post_status' => 'inherit' ], $upload['file'], 0, true );
	$files[] = (string) get_post_meta( $id, '_wp_attached_file', true );
	return $id;
};
[ $pdf, $photo ] = [ $file( 'bando.pdf', 'application/pdf' ), $file( 'foto.jpg', 'image/jpeg' ) ];
$submit( $news, [ FORESTAS_META_GALLERIA . '_presente' => '1', FORESTAS_META_GALLERIA => [ $pdf, $photo ], FORESTAS_META_ALLEGATI . '_presente' => '1', FORESTAS_META_ALLEGATI => [ $pdf ] ] );
$check( [ $photo ] === forestas_meta_ids( $news, FORESTAS_META_GALLERIA ) && [ $pdf ] === forestas_meta_ids( $news, FORESTAS_META_ALLEGATI ), 'galleria: un documento non entra, negli allegati sì' );
$check( str_contains( $warned( $news ), 'bando.pdf' ), 'galleria: avviso con il nome del file' );

// Cosa non si vede sul sito, letto dal contenuto salvato
$problems = function ( string $content, array $more = [] ) use ( $news ): string {
	$post               = clone get_post( $news );
	$post->post_content = $content;
	foreach ( $more as $key => $value ) {
		$post->$key = $value;
	}
	return implode( ' ', forestas_content_problems( $post ) );
};
$check( '' === $problems( '<p>Testo <a href="https://www.example.org/x">uno</a> <a href="/news/">due</a> <a href="#voce">tre</a> <a href="mailto:info@example.org">quattro</a></p><img src="' . home_url( '/wp-content/uploads/x.jpg' ) . '"><img src="/wp-content/uploads/x.jpg">' ), 'testo a posto: nessun avviso' );
$check( str_contains( $problems( '<img src="file:///C:/Users/x/foto.jpg">' ), 'tuo computer' ), 'foto rimasta sul computer' );
$check( str_contains( $problems( '<p>x</p><img src="https://www.example.org/foto.jpg">' ), 'www.example.org' ), 'foto di un altro sito' );
foreach ( [ 'www.example.org', 'news/x', 'http://sentieri%20per%20tutti:%20piano', $own ] as $href ) {
	$check( str_contains( $problems( '<p><a href="' . esc_attr( $href ) . '">x</a></p>' ), "«{$href}»" ), "link che non si apre: {$href}" );
}
update_post_meta( $plain, FORESTAS_ACCORDION_ITEMS, [ 'v00000001' => [ 'title' => 'Voce', 'text' => '<a href="www.example.org">x</a>' ] ] );
$check( str_contains( implode( ' ', forestas_content_problems( get_post( $plain ) ) ), '«www.example.org»' ), 'link che non si apre in una voce dell\'accordion' );
$empty = $create( 'post', 'Prova 9212 vuota', 'publish', '<p>&nbsp;</p>' );
$check( str_contains( implode( ' ', forestas_content_problems( get_post( $empty ) ) ), 'senza testo' ), 'online senza testo' );
$check( ! str_contains( implode( ' ', forestas_content_problems( get_post( $create( 'post', 'Prova 9212 bozza vuota', 'draft', '' ) ) ) ), 'senza testo' ), 'una bozza vuota non dà avvisi' );
$check( str_contains( $problems( 'Testo', [ 'post_status' => 'future', 'post_date' => '2062-12-27 10:00:00' ] ), '2062' ), 'programmata fra molti anni' );
$check( '' === $problems( 'Testo', [ 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + 30 * DAY_IN_SECONDS ) ] ), 'programmata fra un mese: nessun avviso' );
update_post_meta( $empty, FORESTAS_META_ALLEGATI, [ $pdf ] );
$check( [] === forestas_content_problems( get_post( $empty ) ), 'senza testo ma con un allegato: nessun avviso' );
// Un «Da sapere» senza categoria si apre, ma nessuna scheda della pagina «Da sapere» lo mostra
$good_to_know = $create( 'da_sapere', 'Prova 9212 senza categoria', 'publish', '<p>Testo</p>' );
$check( str_contains( implode( ' ', forestas_content_problems( get_post( $good_to_know ) ) ), 'categoria' ), '«Da sapere» senza categoria: avviso' );
wp_set_object_terms( $good_to_know, [ (int) get_terms( [ 'taxonomy' => 'tipologia_da_sapere', 'hide_empty' => false, 'fields' => 'ids', 'number' => 1 ] )[0] ], 'tipologia_da_sapere' );
$check( [] === forestas_content_problems( get_post( $good_to_know ) ), '«Da sapere» con la categoria: nessun avviso' );
// La categoria si spunta da un elenco: scritta a mano, un errore di battitura ne creava una nuova
$taxonomy = get_taxonomy( 'tipologia_da_sapere' );
$chosen   = forestas_da_sapere_tipologie( $good_to_know )[0]->term_id;
require_once ABSPATH . 'wp-admin/includes/meta-boxes.php';
ob_start();
call_user_func( $taxonomy->meta_box_cb, get_post( $good_to_know ), [ 'args' => [ 'taxonomy' => $taxonomy->name ] ] );
$box = new WP_HTML_Tag_Processor( (string) ob_get_clean() );
$ids = [];
while ( $box->next_tag( 'input' ) ) {
	if ( 'checkbox' === $box->get_attribute( 'type' ) ) {
		$ids[ (int) $box->get_attribute( 'value' ) ] = (bool) $box->get_attribute( 'checked' );
	} elseif ( 'text' === $box->get_attribute( 'type' ) ) {
		$ids['text'] = true;
	}
}
$check( ! isset( $ids['text'] ) && count( $ids ) > 1 && [ $chosen ] === array_keys( array_filter( $ids ) ), 'categoria «Da sapere»: caselle da spuntare, nessun campo di testo' );
$check( ! $taxonomy->show_in_quick_edit, 'categoria «Da sapere»: non si scrive nella modifica rapida' );
$other = (int) current( array_diff( array_keys( $ids ), [ $chosen ] ) );
$total = (int) wp_count_terms( [ 'taxonomy' => $taxonomy->name, 'hide_empty' => false ] );
$save  = function ( $terms ) use ( $good_to_know, $taxonomy ): array {
	edit_post( [ 'post_ID' => $good_to_know, 'post_type' => 'da_sapere', 'tax_input' => [ $taxonomy->name => $terms ] ] );
	return wp_list_pluck( forestas_da_sapere_tipologie( $good_to_know ), 'term_id' );
};
$check( [ $other ] === $save( [ '0', (string) $other ] ), 'categoria «Da sapere»: la casella spuntata si salva' );
// Una pagina aperta prima dell'aggiornamento manda ancora i nomi scritti a mano
$check( [ $chosen ] === $save( 'Come vestirse, ' . get_term( $chosen )->name ) && $total === (int) wp_count_terms( [ 'taxonomy' => $taxonomy->name, 'hide_empty' => false ] ), 'categoria «Da sapere»: un nome sbagliato non ne crea una nuova' );
$check( [] === $save( [ '0' ] ), 'categoria «Da sapere»: togliendo la spunta si toglie' );
$check( [] === forestas_content_problems( get_post( forestas_home_main_id() ) ), 'la Home non dà avvisi sul testo' );

// Tabelle larghe: scorrono dentro la pagina
$table = forestas_scroll_tables( '<p>a</p><table style="width:1400px"><tr><td>x</td></tr></table><p>b</p>' );
$check( 1 === substr_count( $table, 'forestas-tabella' ) && str_contains( $table, 'tabindex="0"' ) && str_ends_with( $table, '</table></div><p>b</p>' ), "tabella: {$table}" );
$check( '<p>senza</p>' === forestas_scroll_tables( '<p>senza</p>' ), 'testo senza tabelle: uguale' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

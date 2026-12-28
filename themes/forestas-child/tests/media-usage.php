<?php
/**
 * Test (oc:9212): un redattore non cancella dalla libreria una foto o un documento che il sito usa, e legge dove è usato. File,
 * contenuti e tipologia di prova si cancellano alla fine.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/media-usage.php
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
$front     = forestas_home_main_id();
$band_meta = FORESTAS_HOME_META_PREFIX . 'map_image';
$band      = get_post_meta( $front, $band_meta, true );
$posts     = [];
$files     = [];
$term      = 0;
$cleanup   = function () use ( &$posts, &$files, &$term, $front, $band_meta, $band ) {
	global $wpdb;
	'' === $band ? delete_post_meta( $front, $band_meta ) : update_post_meta( $front, $band_meta, $band );
	foreach ( $posts as $id ) {
		wp_delete_post( $id, true );
	}
	// WPML crea da solo una copia di ogni file: si tolgono tutte
	foreach ( $files as $file ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ) as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}
	$term && wp_delete_term( $term, 'tipologia_da_sapere' );
	[ $posts, $files, $term ] = [ [], [], 0 ];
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
$editor = (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$admin  = (int) ( get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 );
$check( $editor && $admin, 'premessa: ci sono un redattore e un amministratore' );

$canvas = imagecreatetruecolor( 1200, 800 );
ob_start();
imagejpeg( $canvas );
$jpeg = (string) ob_get_clean();
$file = function ( string $name ) use ( &$files, $jpeg ): int {
	$is_photo = str_ends_with( $name, '.jpg' );
	$upload   = wp_upload_bits( "prova-9212-{$name}", null, $is_photo ? $jpeg : '%PDF-1.4 prova' );
	$id       = wp_insert_attachment( [ 'post_mime_type' => $is_photo ? 'image/jpeg' : 'application/pdf', 'post_title' => $name, 'post_status' => 'inherit' ], $upload['file'], 0, true );
	$files[]  = (string) get_post_meta( $id, '_wp_attached_file', true );
	return $id;
};
$create = function ( string $type, array $meta = [], string $content = 'Testo', string $status = 'publish', string $title = 'Prova 9212' ) use ( &$posts ): int {
	$id      = wp_insert_post( wp_slash( [ 'post_type' => $type, 'post_status' => $status, 'post_title' => $title, 'post_content' => $content ] ) );
	$posts[] = $id;
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, wp_slash( $value ) );
	}
	return $id;
};
$usage  = function ( int $id ): array {
	forestas_media_usage_map( true );
	return array_column( forestas_media_usage( $id ), 'label' );
};
$copy   = fn( int $id ): int => (int) apply_filters( 'wpml_object_id', $id, 'attachment', false, 'en-us' );

// Dove un file è usato
$photo = $file( 'news.jpg' );
$check( [] === $usage( $photo ) && user_can( $editor, 'delete_post', $photo ), 'file mai usato: si cancella' );
$news = $create( 'post', [ '_thumbnail_id' => $photo ], 'Testo', 'publish', 'Notizia 9212' );
$check( [ 'News «Notizia 9212»' ] === $usage( $photo ), 'immagine in evidenza di una news: ' . implode( ', ', $usage( $photo ) ) );
$check( $copy( $photo ) && [ 'News «Notizia 9212»' ] === $usage( $copy( $photo ) ), 'la copia inglese dello stesso file conta come lui' );
$check( ! user_can( $editor, 'delete_post', $photo ) && ! user_can( $editor, 'delete_post', $copy( $photo ) ), 'redattore: un file usato non si cancella, nemmeno dalla copia inglese' );
$check( user_can( $admin, 'delete_post', $photo ), 'amministratore: può' );
$check( user_can( $editor, 'edit_post', $photo ) && user_can( $editor, 'delete_post', $news ), 'redattore: il file si modifica, la news si cestina' );

$url    = fn( int $id ): string => (string) wp_get_attachment_url( $id );
$cases  = [
	'galleria di una pagina in bozza' => [ 'galleria.jpg', 'page', fn( int $id ): array => [ [ FORESTAS_META_GALLERIA => [ $id ] ], 'Testo', 'draft' ], 'Pagina' ],
	'allegato di un «Da sapere»'      => [ 'allegato.pdf', 'da_sapere', fn( int $id ): array => [ [ FORESTAS_META_ALLEGATI => [ $id ] ] ], 'Da sapere' ],
	'link nel testo'                  => [ 'link.pdf', 'evento', fn( int $id ): array => [ [], '<p><a href="' . $url( $id ) . '">Scarica</a></p>' ], 'Evento' ],
	'foto ridotta nel testo'          => [ 'ridotta.jpg', 'post', fn( int $id ): array => [ [], '<img src="' . str_replace( '.jpg', '-300x200.jpg', $url( $id ) ) . '">' ], 'News' ],
	'foto nel testo con il suo id'    => [ 'classe.jpg', 'post', fn( int $id ): array => [ [], '<img class="alignleft wp-image-' . $id . '" src="/altro.jpg">' ], 'News' ],
	'galleria di WordPress nel testo' => [ 'gallery.jpg', 'post', fn( int $id ): array => [ [], '[gallery columns="2" ids="999999,' . $id . '"]' ], 'News' ],
	'link alla pagina del file'       => [ 'pagina.pdf', 'post', fn( int $id ): array => [ [], '<a href="' . home_url( '/pagina/' ) . '" rel="attachment wp-att-' . $id . '">Bando</a>' ], 'News' ],
	'elenco di audio e video'         => [ 'playlist.pdf', 'post', fn( int $id ): array => [ [], '[playlist type="video" ids="' . $id . ',999999"]' ], 'News' ],
	'link in un accordion'            => [ 'accordion.pdf', 'post', fn( int $id ): array => [ [ FORESTAS_ACCORDION_ITEMS => [ 'v0000000a' => [ 'title' => 'Voce', 'text' => '<a href="' . $url( $id ) . '">Modulo</a>' ] ] ] ], 'News' ],
	'collegamento'                    => [ 'collegamento.pdf', 'post', fn( int $id ): array => [ [ FORESTAS_META_COLLEGAMENTI => [ [ 'titolo' => 'Bando', 'url' => $url( $id ) ] ] ] ], 'News' ],
];
$used   = [];
foreach ( $cases as $what => [ $name, $type, $build, $label ] ) {
	$id            = $file( $name );
	$used[ $what ] = $id;
	$create( $type, ...$build( $id ) );
	$check( [ "{$label} «Prova 9212»" ] === $usage( $id ), "{$what}: " . implode( ', ', $usage( $id ) ) );
}
$other = $file( 'altra.jpg' );
$check( [] === $usage( $other ), 'un file che nessuno usa resta libero anche fra gli altri' );

$slide = $create( 'slide', [ '_thumbnail_id' => $other ] );
$check( [ 'Slide «Prova 9212»' ] === $usage( $other ), 'slide' );
wp_trash_post( $slide );
$check( [] === $usage( $other ), 'un contenuto nel cestino non conta' );
update_post_meta( $front, $band_meta, $other );
$check( [ 'Pagina «' . get_the_title( $front ) . '»' ] === $usage( $other ), 'immagine della home: ' . implode( ', ', $usage( $other ) ) );
'' === $band ? delete_post_meta( $front, $band_meta ) : update_post_meta( $front, $band_meta, $band );
$term = (int) wp_insert_term( 'Tipologia 9212', 'tipologia_da_sapere' )['term_id'];
update_term_meta( $term, FORESTAS_TERM_META_IMMAGINE, $other );
$check( [ 'Categoria «Tipologia 9212»' ] === $usage( $other ), 'categoria dei «Da sapere»: ' . implode( ', ', $usage( $other ) ) );
delete_term_meta( $term, FORESTAS_TERM_META_IMMAGINE );
$revision = _wp_put_post_revision( $news );
update_metadata( 'post', $revision, '_thumbnail_id', $other );
$check( [] === $usage( $other ), 'una versione vecchia non conta' );
add_filter( 'pre_option_site_icon', $icon = fn() => $other );
$check( 1 === count( $usage( $other ) ), 'icona del sito' );
wp_set_current_user( $editor );
$text = wp_strip_all_tags( (string) ( apply_filters( 'attachment_fields_to_edit', [], get_post( $other ) )['forestas_usage']['html'] ?? '' ) );
$check( str_contains( $text, 'Icona del sito (serve un amministratore)' ) && ! str_contains( $text, 'prima toglilo' ), "icona del sito: il redattore non legge di toglierla: «{$text}»" );
wp_set_current_user( 0 );
remove_filter( 'pre_option_site_icon', $icon );

// Una news e la sua traduzione sono un posto solo
$english = $create( 'post', [ '_thumbnail_id' => $copy( $photo ) ], 'Text', 'publish', 'English 9212' );
$trid    = apply_filters( 'wpml_element_trid', null, $news, 'post_post' );
do_action( 'wpml_set_element_language_details', [ 'element_id' => $english, 'element_type' => 'post_post', 'trid' => $trid, 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
$check( [ 'News «Notizia 9212»' ] === $usage( $photo ), 'news e traduzione: ' . implode( ', ', $usage( $photo ) ) );
delete_post_meta( $news, '_thumbnail_id' );
update_post_meta( $english, '_thumbnail_id', $copy( $photo ) ); // WPML l'ha tolta anche da qui
$check( [ 'News «English 9212»' ] === $usage( $photo ), 'solo nella traduzione: ' . implode( ', ', $usage( $photo ) ) );
update_post_meta( $news, '_thumbnail_id', $photo );

// Cosa vede chi apre il file
$field = fn( int $id ): string => (string) ( apply_filters( 'attachment_fields_to_edit', [], get_post( $id ) )['forestas_usage']['html'] ?? '' );
$usage( $photo );
wp_set_current_user( $editor );
$check( str_contains( $field( $photo ), 'Notizia 9212' ) && str_contains( $field( $photo ), "post={$news}" ) && str_contains( $field( $photo ), 'Per cancellare' ) && ! str_contains( $field( $photo ), 'amministratore' ), 'redattore: dove è usato, con il link, e cosa fare' );
$check( str_contains( $field( $used['allegato di un «Da sapere»'] ), 'Prova 9212' ), 'anche per un documento' );
$check( '' === $field( $other ), 'file non usato: niente riga' );
$check( false === wp_prepare_attachment_for_js( $photo )['nonces']['delete'] && false !== wp_prepare_attachment_for_js( $other )['nonces']['delete'], 'finestra dei media: «Elimina» solo per un file non usato' );
$actions = fn( int $id ): string => wp_strip_all_tags( implode( '|', apply_filters( 'media_row_actions', [ 'edit' => 'Modifica' ], get_post( $id ), false ) ) );
$check( 'Modifica|In uso: non si cancella' === $actions( $photo ) && 'Modifica' === $actions( $other ), 'elenco: ' . $actions( $photo ) );

// Azione di gruppo: si ferma prima di cancellare qualcosa, e dice quali
$die = fn() => function ( $message ) {
	throw new RuntimeException( wp_strip_all_tags( (string) $message ) );
};
add_filter( 'wp_die_handler', $die );
$bulk = function ( array $request ): string {
	$_REQUEST = $request;
	try {
		forestas_media_bulk_check();
		return '';
	} catch ( RuntimeException $e ) {
		return $e->getMessage();
	} finally {
		$_REQUEST = [];
	}
};
$message = $bulk( [ 'action' => 'delete', 'media' => [ (string) $other, (string) $photo ] ] );
$check( str_contains( $message, 'news.jpg' ) && str_contains( $message, 'Notizia 9212' ) && ! str_contains( $message, 'altra.jpg' ), "azione di gruppo: «{$message}»" );
$check( '' !== $bulk( [ 'action' => '-1', 'action2' => 'delete', 'media' => [ (string) $photo ] ] ), 'azione di gruppo dal menu in fondo' );
$check( '' === $bulk( [ 'action' => 'delete', 'media' => [ (string) $other ] ] ) && '' === $bulk( [ 'action' => 'attach', 'media' => [ (string) $photo ] ] ), 'azione di gruppo: libera per i file non usati e per il resto' );
wp_set_current_user( $admin );
$check( '' === $bulk( [ 'action' => 'delete', 'media' => [ (string) $photo ] ] ), 'azione di gruppo: libera per l\'amministratore' );
$check( str_contains( $field( $photo ), 'Notizia 9212' ) && ! str_contains( $field( $photo ), 'Per cancellare' ) && 'Modifica' === $actions( $photo ), 'amministratore: legge dove è usato, senza divieti' );
remove_filter( 'wp_die_handler', $die );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

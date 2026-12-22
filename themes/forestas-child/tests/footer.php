<?php
/**
 * Test (oc:9213): loghi del footer e social del sito. I social sono gli stessi, nello stesso ordine, in header, footer e
 * menu mobile, in italiano e in inglese; un indirizzo cambiato vale ovunque e uno svuotato toglie l'icona. Un logo con il
 * link si apre in una nuova finestra, senza link è solo un'immagine.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/footer.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette l'opzione com'era.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): i test scrivono nelle option vere del sito, quindi su dev e UAT non partono
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale
";
	exit( 1 );
}

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

if ( ! function_exists( 'forestas_footer_save' ) || ! function_exists( 'forestas_footer_socials' ) ) {
	echo "FAIL: funzioni del footer non trovate
";
	exit( 1 );
}

$saved_option = get_option( 'forestas_footer', null );
$cleanup      = fn() => null === $saved_option ? delete_option( 'forestas_footer' ) : update_option( 'forestas_footer', $saved_option );
register_shutdown_function( $cleanup );
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);
delete_option( 'forestas_footer' );

$types = [ 'facebook', 'instagram', 'twitter', 'telegram', 'whatsapp', 'youtube' ];
$links = function ( string $html ): array {
	preg_match_all( '/w-socials-item (\w+)"><a[^>]*?href="([^"]+)"/', $html, $found );
	return array_combine( $found[1], array_map( 'html_entity_decode', $found[2] ) );
};
// I tre punti del sito, con il contenuto vero dei blocchi nella lingua data
$places = function ( string $lang ) use ( $links ): array {
	global $wpdb;
	do_action( 'wpml_switch_language', $lang );
	$suffix  = 'it' === $lang ? '' : '-2';
	$content = fn( string $slug, string $type ): string => (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s", $slug . $suffix, $type ) );
	$header  = json_decode( $content( 'header', 'us_header' ), true );
	// L'header lo stampa Impreza: se smettesse di chiamare il filtro, qui uscirebbero gli indirizzi del blocco
	$places = array_keys( array_filter( $header['default']['layout'] ?? [], fn( $elements ): bool => is_array( $elements ) && preg_grep( '/^socials:/', $elements ) ) );
	ob_start();
	us_output_builder_elms( $header, 'default', $places[0] ?? '' );
	$top = (string) ob_get_clean();
	preg_match( '/\[us_socials [^\]]*\]/', $content( 'footer', 'us_page_block' ), $shortcode );
	$result = [ 'header' => $links( $top ), 'footer' => $links( do_shortcode( $shortcode[0] ?? '' ) ), 'menu' => $links( forestas_pannello_social() ) ];
	do_action( 'wpml_switch_language', 'it' );
	return $result;
};

$defaults = forestas_footer_default_socials();
$check( $types === array_keys( $defaults ), 'sei social nella configurazione, nell\'ordine dell\'header: ' . implode( ',', array_keys( $defaults ) ) );
foreach ( [ 'it', 'en-us' ] as $lang ) {
	foreach ( $places( $lang ) as $place => $found ) {
		$check( $defaults === $found, "$lang, $place: stessi social e stesso ordine: " . wp_json_encode( $found ) );
	}
}

// Con caratteri codificati, che Impreza decodifica più volte
$channel = 'https://whatsapp.com/channel/prova%2F1?a=1&b=2&text=Info%20%26%20%22avvisi%22%23';
update_option( 'forestas_footer', [ 'socials' => [ 'whatsapp' => $channel, 'telegram' => '' ] ] );
$expected = array_diff_key( array_merge( $defaults, [ 'whatsapp' => $channel ] ), [ 'telegram' => 1 ] );
foreach ( [ 'it', 'en-us' ] as $lang ) {
	foreach ( $places( $lang ) as $place => $found ) {
		$check( $expected === $found, "$lang, $place: indirizzo cambiato e icona svuotata: " . wp_json_encode( $found ) );
	}
}

$other = '[us_socials items="' . rawurlencode( wp_json_encode( [ [ 'type' => 'linkedin', 'url' => wp_json_encode( [ 'url' => 'https://example.test/' ] ) ] ] ) ) . '"]';
forestas_pannello_social();
$other = do_shortcode( $other );
$check( [ 'linkedin' => 'https://example.test/' ] === $links( $other ) && false === strpos( $other, 'nuova finestra' ), 'un elemento social senza la classe del sito non cambia, nome compreso: ' . $other );

// Header italiano non trovato: restano gli indirizzi dei blocchi, e «Seguici su»
update_option( 'forestas_footer', [ 'socials' => [ 'telegram' => '' ] ] );
$no_header = fn( string $sql ): string => str_contains( $sql, 'post_name IN' ) && str_contains( $sql, 'us_header' ) ? str_replace( 'us_header', 'us_nessuno', $sql ) : $sql;
wp_cache_set_last_changed( 'posts' );
add_filter( 'query', $no_header );
$check( [] === forestas_footer_default_socials(), 'prova: header italiano non trovato' );
$block = do_shortcode( '[us_socials el_class="forestas-social" items="' . rawurlencode( wp_json_encode( [ [ 'type' => 'telegram', 'url' => wp_json_encode( [ 'url' => 'https://example.test/t' ] ) ] ] ) ) . '"]' );
$check( [ 'telegram' => 'https://example.test/t' ] === $links( $block ) && ! in_array( 'forestas-no-socials', get_body_class(), true ), 'senza header italiano restano i social del blocco' );
remove_filter( 'query', $no_header );
wp_cache_set_last_changed( 'posts' );
$check( $types === array_keys( forestas_footer_default_socials() ), 'header italiano ritrovato' );

$check( ! in_array( 'forestas-no-socials', get_body_class(), true ), 'con i social «Seguici su» si vede' );
update_option( 'forestas_footer', [ 'socials' => array_fill_keys( $types, '' ) ] );
$check( '' === forestas_pannello_social(), 'senza social niente riga nel menu mobile' );
$check( in_array( 'forestas-no-socials', get_body_class(), true ), 'senza social la classe che nasconde «Seguici su»' );
foreach ( $places( 'it' ) as $place => $found ) {
	$check( [] === $found, "senza social: $place vuoto" );
}

// Nome dei social per lo screen reader, nella lingua della pagina
delete_option( 'forestas_footer' );
$check( false !== strpos( forestas_pannello_social(), 'aria-label="X (si apre in una nuova finestra)"' ), 'X e avviso della nuova finestra' );
do_action( 'wpml_switch_language', 'en-us' );
$check( false !== strpos( forestas_pannello_social(), 'aria-label="WhatsApp (opens in a new window)"' ), 'avviso in inglese' );
do_action( 'wpml_switch_language', 'it' );

// Loghi
delete_option( 'forestas_footer' );
$logos = do_shortcode( '[forestas_loghi_footer]' );
$check( 7 === substr_count( $logos, '<img ' ) && false === strpos( $logos, '<a ' ), 'sette loghi, nessun link al rilascio' );
update_option( 'forestas_footer', [ 'logos' => [ 'cai-club-alpino-italiano' => 'https://example.test/cai' ] ] );
$logos = do_shortcode( '[forestas_loghi_footer]' );
$check( 7 === substr_count( $logos, '<img ' ) && 1 === substr_count( $logos, '<a ' ), 'un link solo, sul logo compilato' );
$check( 1 === preg_match( '#<a href="https://example\.test/cai" target="_blank" rel="noopener"><img [^>]*alt="CAI - Club Alpino Italiano"[^>]*><span class="screen-reader-text"> \(si apre in una nuova finestra\)</span></a>#', $logos ), 'nome del logo e avviso nel link: ' . $logos );

// Icona di X e non l'uccellino di Twitter (oc:9213)
$check( false === strpos( (string) file_get_contents( get_stylesheet_directory() . '/style.css' ), '\f099' ), 'uccellino di Twitter tolto dal CSS' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "
FAIL: ", $failures ) . "
";
	exit( 1 );
}
echo "PASS
";

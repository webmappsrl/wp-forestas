<?php
/**
 * Test (oc:9213): pagina «Footer e social» del pannello. Completa gli indirizzi senza https://, rifiuta quelli non validi
 * tenendo il valore di prima, salva solo i social diversi dalla configurazione; la aprono editor e amministratori.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/footer-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette l'opzione com'era e cancella gli utenti di prova.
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
$users        = [];
$cleanup      = function () use ( $saved_option, &$users ) {
	null === $saved_option ? delete_option( 'forestas_footer' ) : update_option( 'forestas_footer', $saved_option );
	array_map( 'wp_delete_user', $users );
	$users = [];
};
register_shutdown_function( $cleanup );
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);
delete_option( 'forestas_footer' );

foreach ( [
	' www.facebook.com/a '      => 'https://www.facebook.com/a',
	'//www.facebook.com/a'      => 'https://www.facebook.com/a',
	'http://www.cai.it/'        => 'http://www.cai.it/',
	'https://x.com/a?b=1&c=2'   => 'https://x.com/a?b=1&c=2',
	''                          => '',
	'   '                       => '',
	'ciao'                      => null,
	'due parole.it'             => null,
	'javascript:alert(1)'       => null,
	'mailto:a@example.test'     => null,
	'https://'                  => null,
] as $typed => $expected ) {
	$check( $expected === forestas_footer_clean_url( (string) $typed ), 'indirizzo «' . $typed . '»: ' . wp_json_encode( forestas_footer_clean_url( (string) $typed ) ) );
}

$defaults = forestas_footer_default_socials();
$same     = [ 'logos' => array_fill_keys( array_keys( forestas_footer_logos() ), '' ), 'socials' => $defaults ];
$with     = fn( string $group, string $key, string $url ): array => array_replace_recursive( $same, [ $group => [ $key => $url ] ] );
$check( [] === forestas_footer_save( $same ) && [] === forestas_footer_saved( 'socials' ) && [] === forestas_footer_saved( 'logos' ), 'salvare senza cambiare nulla non blocca i social' );
forestas_footer_save( $with( 'logos', 'cai-club-alpino-italiano', 'www.cai.it' ) );
$check( [ 'cai-club-alpino-italiano' => 'https://www.cai.it' ] === forestas_footer_saved( 'logos' ) && [] === forestas_footer_saved( 'socials' ), 'il link di un logo non salva i social' );
forestas_footer_save( $with( 'socials', 'whatsapp', 'https://example.test/canale' ) );
$check( [ 'whatsapp' => 'https://example.test/canale' ] === forestas_footer_saved( 'socials' ) && [] === forestas_footer_saved( 'logos' ), 'solo il social cambiato; il logo svuotato perde il link' );
forestas_footer_save( $same );
$check( [] === forestas_footer_saved( 'socials' ), 'rimesso l\'indirizzo della configurazione, torna a seguirla' );
forestas_footer_save( $with( 'socials', 'telegram', '' ) );
forestas_footer_save( $with( 'socials', 'telegram', '' ) );
$check( [ 'telegram' => '' ] === forestas_footer_saved( 'socials' ) && ! isset( forestas_footer_socials()['telegram'] ), 'un social svuotato resta svuotato' );

// Errore su un campo: tiene il valore di prima, gli altri si salvano
forestas_footer_save( $with( 'socials', 'whatsapp', 'https://example.test/canale' ) );
$mixed                                        = $with( 'socials', 'whatsapp', 'non valido' );
$mixed['socials']['facebook']                 = 'https://example.test/fb';
$mixed['logos']['inventato']                  = 'https://example.test/';
$mixed['socials']['tiktok']                   = 'https://example.test/';
$errors                                       = forestas_footer_save( $mixed );
$check( [ 'socials-whatsapp' ] === array_keys( $errors ) && str_starts_with( reset( $errors ), 'WhatsApp:' ), 'errore con il nome del campo: ' . wp_json_encode( $errors ) );
$check( [ 'whatsapp' => 'https://example.test/canale', 'facebook' => 'https://example.test/fb' ] === forestas_footer_saved( 'socials' ) && [] === forestas_footer_saved( 'logos' ), 'valore di prima tenuto, altri salvati, chiavi sconosciute ignorate' );

// Pagina, permessi e nonce
delete_option( 'forestas_footer' );
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( [ 'editor', 'author' ] as $role ) {
	$users[ $role ] = wp_insert_user( [ 'user_login' => 'forestas-test-' . $role . '-' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => $role ] );
}
$render = function ( array $post ): string {
	$_POST = wp_slash( $post );
	ob_start();
	forestas_footer_page();
	$_POST = [];
	return (string) ob_get_clean();
};
wp_set_current_user( $users['editor'] );
$check( current_user_can( FORESTAS_FOOTER_CAPABILITY ), 'un editor apre la pagina' );
$page = $render( [] );
$check( 7 === substr_count( $page, 'name="forestas_footer[logos]' ) && 6 === substr_count( $page, 'name="forestas_footer[socials]' ), 'sette loghi e sei social' );
preg_match_all( '/<input type="text"[^>]* id="([^"]+)"/', $page, $ids );
foreach ( $ids[1] as $id ) {
	$check( 1 === substr_count( $page, '<label for="' . $id . '"' ) && 1 === substr_count( $page, 'id="' . $id . '-help"' ), 'etichetta e aiuto di ' . $id );
}
$check( false !== strpos( $page, 'value="' . esc_attr( $defaults['whatsapp'] ) . '"' ) && false === strpos( $page, 'class="notice' ), 'social compilati con l\'indirizzo in uso, nessun avviso' );
$page = $render( [ FORESTAS_FOOTER_NONCE => 'sbagliato', 'forestas_footer' => $with( 'socials', 'youtube', '' ) ] );
$check( [] === forestas_footer_saved( 'socials' ) && false !== strpos( $page, 'role="alert"' ), 'senza nonce valido non si salva, e la pagina lo dice' );
$page = $render( [ FORESTAS_FOOTER_NONCE => wp_create_nonce( FORESTAS_FOOTER_NONCE ), 'forestas_footer' => $with( 'socials', 'youtube', 'non "valido"' ) ] );
$check( false !== strpos( $page, 'role="alert"' ) && 1 === substr_count( $page, 'aria-invalid="true"' ) && 1 === preg_match( '/value="non &quot;valido&quot;"[^>]*aria-describedby="forestas-footer-socials-youtube-help forestas-footer-socials-youtube-error" aria-invalid="true"/', $page ) && 1 === substr_count( $page, 'id="forestas-footer-socials-youtube-error"' ), 'errore legato al campo, con il testo scritto' );
$page = $render( [ FORESTAS_FOOTER_NONCE => wp_create_nonce( FORESTAS_FOOTER_NONCE ), 'forestas_footer' => $with( 'socials', 'youtube', '' ) ] );
$check( [ 'youtube' => '' ] === forestas_footer_saved( 'socials' ) && false !== strpos( $page, 'role="status"' ), 'un editor salva' );
wp_set_current_user( $users['author'] );
$check( ! current_user_can( FORESTAS_FOOTER_CAPABILITY ), 'un autore non apre la pagina' );
$render( [ FORESTAS_FOOTER_NONCE => wp_create_nonce( FORESTAS_FOOTER_NONCE ), 'forestas_footer' => $same ] );
$check( [ 'youtube' => '' ] === forestas_footer_saved( 'socials' ), 'un autore non salva' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "
FAIL: ", $failures ) . "
";
	exit( 1 );
}
echo "PASS
";

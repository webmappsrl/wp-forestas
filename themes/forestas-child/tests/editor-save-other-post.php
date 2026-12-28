<?php
/**
 * Test (oc:9152): il modulo dell'editor scrive solo sul contenuto aperto. Quando si pubblica un contenuto con la
 * traduzione, WPML pubblica anche quella dentro lo stesso invio: gli hook `save_post_*` partono quindi pure per la
 * traduzione, con i campi del modulo italiano. Senza controllo titolo e pulsante della slide, testo dei collegamenti e
 * descrizione SEO inglesi tornerebbero in italiano.
 * Per ogni tipo, da editor e da amministratore: la bozza A si pubblica con il modulo compilato e, nello stesso invio, si
 * pubblica B; i campi di A si salvano, quelli di B restano. Su contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-save-other-post.php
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

require_once ABSPATH . 'wp-admin/includes/admin.php';
// Impreza lo carica solo nel pannello
require_once US_CORE_DIR . 'usof/functions/meta-box.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

$previous_user = get_current_user_id();
$front_page    = get_option( 'page_on_front' );
$post_ids      = [];
$source        = 0;
$front         = 0;
$editor_id     = 0;
$cleanup       = function () use ( &$editor_id, &$post_ids, &$front, $previous_user ) {
	$_POST = [];
	$front = 0; // prima di cancellare: WordPress, se si cancella la Home, azzera l'impostazione della pagina iniziale
	wp_set_current_user( $previous_user );
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	$post_ids = [];
	if ( $editor_id ) {
		wp_delete_user( $editor_id );
		$editor_id = 0;
	}
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

// Come WPML alla pubblicazione dell'originale: pubblica anche l'altro contenuto, prima di `save_post` del primo
$other = 0;
add_action(
	'transition_post_status',
	function ( string $new_status, string $old_status, WP_Post $post ) use ( &$other, &$source ) {
		if ( 'publish' === $new_status && 'publish' !== $old_status && $post->ID === $source ) {
			wp_update_post( [ 'ID' => $other, 'post_status' => 'publish' ] );
		}
	},
	10,
	3
);

// Anche il riquadro «Contenuti della home»: ogni pagina di prova risulta la Home mentre si salva
add_action(
	'save_post_page',
	function ( int $post_id ) use ( &$front ) {
		$front = $post_id;
	},
	1
);
add_filter(
	'pre_option_page_on_front',
	function ( $value ) use ( &$front ) {
		return $front ?: $value;
	}
);

/** Campi del modulo per tipo, il meta che scrivono, il valore atteso su A e quello già presente su B. */
$box   = [ FORESTAS_RIQUADRO_NONCE => fn() => wp_create_nonce( FORESTAS_RIQUADRO_NONCE ), 'us_metabox_save' => 1, 'us_meta_description' => 'SEO italiana' ];
$seo   = [ 'us_meta_description', 'SEO italiana', 'SEO inglese' ];
// Accordion (oc:9197): sull'altro contenuto restano le sue voci
$voice     = fn( string $title ): array => [ 'v0000000a' => [ 'title' => $title, 'text' => 'Testo' ] ];
$accordion = [ FORESTAS_ACCORDION_NONCE => fn() => wp_create_nonce( FORESTAS_ACCORDION_NONCE ), FORESTAS_ACCORDION_ITEMS => $voice( 'Domanda' ), 'wpf_accordion_sent' => 1 ];
$cases     = [
	'post'      => [ $box + [ FORESTAS_META_COLLEGAMENTI . '_presente' => 1, FORESTAS_META_COLLEGAMENTI => [ 'url' => [ 'https://example.org/' ], 'titolo' => [ 'Sito' ] ] ], [ $seo, [ FORESTAS_META_COLLEGAMENTI, [ [ 'titolo' => 'Sito', 'url' => 'https://example.org/' ] ], [ [ 'titolo' => 'Website', 'url' => 'https://example.org/' ] ] ] ] ],
	'evento'    => [ $box + [ 'forestas_evento_presente' => 1, 'forestas_evento_inizio' => '2027-03-10' ], [ $seo, [ FORESTAS_META_EVENTO_INIZIO, '2027-03-10', '2027-01-01' ] ] ],
	'da_sapere' => [ $box, [ $seo ] ],
	'page'      => [
		$box + [ 'forestas_colore' => 'is-news', FORESTAS_HOME_NONCE => fn() => wp_create_nonce( FORESTAS_HOME_NONCE ), 'forestas_home' => [ 'search_label' => 'Cerca' ] ],
		[ $seo, [ FORESTAS_META_COLORE, 'is-news', 'is-poi' ], [ FORESTAS_HOME_META_PREFIX . 'search_label', 'Cerca', 'Search' ] ],
	],
	'slide'     => [ [ FORESTAS_SLIDE_NONCE => fn() => wp_create_nonce( FORESTAS_SLIDE_NONCE ), 'forestas_slide' => [ 'heading' => 'Titolo', 'visible' => '1' ] ], [ [ FORESTAS_META_SLIDE_HEADING, 'Titolo', 'Heading' ], [ FORESTAS_META_SLIDE_VISIBLE, '1', '0' ] ] ],
];
foreach ( FORESTAS_ACCORDION_TYPES as $post_type ) {
	$cases[ $post_type ][0]  += $accordion;
	$cases[ $post_type ][1][] = [ FORESTAS_ACCORDION_ITEMS, $voice( 'Domanda' ), $voice( 'Question' ) ];
}

try {
	$editor_id = wp_insert_user( [ 'user_login' => 'test-oc9152-other-' . getmypid(), 'user_pass' => wp_generate_password( 24 ), 'role' => 'editor' ] );
	$check( is_int( $editor_id ) && $editor_id > 0, 'utente editor di prova creato' );
	$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
	foreach ( [ 'editor' => (int) $editor_id, 'amministratore' => (int) ( $admins[0] ?? 0 ) ] as $role => $user_id ) {
		wp_set_current_user( $user_id );
		foreach ( $cases as $post_type => [ $fields, $metas ] ) {
			$source     = wp_insert_post( [ 'post_type' => $post_type, 'post_status' => 'draft', 'post_title' => 'Test oc:9152 A', 'post_content' => 'Testo' ] ); // senza testo una slide resta in bozza (oc:9201)
			$other      = wp_insert_post( [ 'post_type' => $post_type, 'post_status' => 'draft', 'post_title' => 'Test oc:9152 B', 'post_content' => 'Testo' ] );
			$post_ids[] = $source;
			$post_ids[] = $other;
			foreach ( $metas as [ $key, , $kept ] ) {
				update_post_meta( $other, $key, $kept );
			}
			set_current_screen( $post_type );
			do_action( 'load-post.php' );
			$_POST = [ 'post_ID' => (string) $source, 'post_type' => $post_type ] + array_map( fn( $value ) => $value instanceof Closure ? $value() : $value, $fields );
			wp_update_post( [ 'ID' => $source, 'post_status' => 'publish' ] );
			$_POST = [];
			$check( 'publish' === get_post_status( $source ) && 'publish' === get_post_status( $other ), "{$role}, {$post_type}: pubblicati tutti e due nello stesso invio" );
			foreach ( $metas as [ $key, $saved, $kept ] ) {
				$check( $saved === get_post_meta( $source, $key, true ), "{$role}, {$post_type}: {$key} si salva sul contenuto aperto" );
				$check( $kept === get_post_meta( $other, $key, true ), "{$role}, {$post_type}: {$key} dell'altro contenuto resta" );
			}
		}
	}
} finally {
	$cleanup();
}

$check( $front_page === get_option( 'page_on_front' ), 'il test lascia la Home del sito com\'era' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

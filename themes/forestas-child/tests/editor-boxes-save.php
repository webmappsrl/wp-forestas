<?php
/**
 * Test (oc:9152): salvare un contenuto senza i riquadri nascosti da inc/editor-boxes.php non cancella i loro valori.
 * Impreza, al salvataggio, cancella i campi dei suoi riquadri che il modulo non invia: se a un editor «Layout pagina» e
 * «Impostazioni aggiuntive» non si vedono, la pagina perderebbe il modello (`us_content_id`), quindi titolo e testata.
 * - editor, ogni tipo con riquadri nascosti: i campi dei riquadri nascosti restano, quelli dei riquadri visibili (SEO) si salvano e si
 *   svuotano come prima;
 * - amministratore: «Layout pagina» si salva e si svuota come prima;
 * - editor: il modulo invia ancora `post_name`, che sta nel riquadro «Slug»: senza, l'indirizzo cambiato sotto il titolo
 *   non si salva. L'amministratore ha già il riquadro, quindi non ha il campo due volte.
 * Salva davvero, con gli hook di post.php (`load-post.php`, poi `save_post_*`), su contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/editor-boxes-save.php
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
$post_ids      = [];
$editor_id     = 0;
$cleanup       = function () use ( &$editor_id, &$post_ids, $previous_user ) {
	$_POST = [];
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

// Salvataggio di $id come in post.php: riquadri di Impreza registrati da capo, poi il modulo con i soli $fields
$save = function ( int $id, array $fields ) {
	$post_type = get_post_type( $id );
	remove_all_actions( "save_post_{$post_type}" );
	set_current_screen( $post_type );
	do_action( 'load-post.php' );
	$_POST = [ 'post_ID' => (string) $id, 'us_metabox_save' => 1 ] + $fields;
	wp_update_post( [ 'ID' => $id, 'post_title' => 'Test oc:9152 salvato' ] );
	$_POST = [];
};
// Campi che il modulo stampa sotto il titolo
$form_fields = function ( int $id ): string {
	ob_start();
	do_action( 'edit_form_after_title', get_post( $id ) );
	return (string) ob_get_clean();
};

try {
	$editor_id = wp_insert_user(
		[
			'user_login' => 'test-oc9152-save-' . getmypid(),
			'user_pass'  => wp_generate_password( 24 ),
			'role'       => 'editor',
		]
	);
	$check( is_int( $editor_id ) && $editor_id > 0, 'utente editor di prova creato' );
	$admins   = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
	$template = (string) ( get_posts( [ 'post_type' => 'us_content_template', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? '' );
	$check( '' !== $template, 'nel sito c\'è almeno un template di Impreza' );

	// Le slide non hanno riquadri di Impreza: per loro conta solo l'indirizzo, più sotto
	foreach ( [ 'page', 'post', 'evento', 'da_sapere' ] as $post_type ) {
		$has_tiles  = in_array( 'us_portfolio_settings', FORESTAS_EDITOR_HIDDEN_BOXES[ $post_type ], true );
		$id         = wp_insert_post( [ 'post_type' => $post_type, 'post_status' => 'draft', 'post_title' => 'Test oc:9152', 'post_name' => "test-oc9152-{$post_type}" ] );
		$post_ids[] = $id;
		update_post_meta( $id, 'us_content_id', $template );
		update_post_meta( $id, 'us_tile_bg_color', '#123456' );
		update_post_meta( $id, 'us_meta_title', 'Titolo da svuotare' );

		wp_set_current_user( (int) $editor_id );
		$save( $id, [ 'us_meta_description' => 'Descrizione nuova' ] );
		$check( $template === get_post_meta( $id, 'us_content_id', true ), "editor, {$post_type}: il modello resta dopo il salvataggio" );
		$check( '#123456' === get_post_meta( $id, 'us_tile_bg_color', true ), "editor, {$post_type}: le impostazioni aggiuntive restano dopo il salvataggio" );
		$check( 'Descrizione nuova' === get_post_meta( $id, 'us_meta_description', true ), "editor, {$post_type}: i campi SEO si salvano" );
		$check( '' === get_post_meta( $id, 'us_meta_title', true ), "editor, {$post_type}: i campi SEO si svuotano" );
		$check( 1 === preg_match( '/<input type="hidden" name="post_name" id="post_name" value="test-oc9152-' . $post_type . '"/', $form_fields( $id ) ), "editor, {$post_type}: il modulo invia l'indirizzo" );

		wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
		$check( false === strpos( $form_fields( $id ), 'post_name' ), "amministratore, {$post_type}: niente doppione del campo dell'indirizzo" );
		$save( $id, [ 'us_tile_bg_color' => '#654321' ] );
		$check( '' === get_post_meta( $id, 'us_content_id', true ), "amministratore, {$post_type}: il modello si toglie" );
		$check( ! $has_tiles || '#654321' === get_post_meta( $id, 'us_tile_bg_color', true ), "amministratore, {$post_type}: le impostazioni aggiuntive si salvano" );
	}

	// «Slug» è nascosto anche nelle slide; un tipo senza riquadri nascosti non ha il campo in più
	wp_set_current_user( (int) $editor_id );
	$print = function ( string $post_type ): string {
		ob_start();
		do_action( 'edit_form_after_title', new WP_Post( (object) [ 'ID' => 0, 'post_type' => $post_type, 'post_name' => 'prova' ] ) );
		return (string) ob_get_clean();
	};
	$check( str_contains( $print( 'slide' ), 'name="post_name"' ), 'editor, slide: il modulo invia l\'indirizzo' );
	$check( ! str_contains( $print( 'attachment' ), 'post_name' ), 'editor, altri tipi: niente campo dell\'indirizzo in più' );
} finally {
	$cleanup();
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

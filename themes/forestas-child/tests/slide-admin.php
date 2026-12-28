<?php
/**
 * Test (oc:9005): tipo «slide» e suo riquadro nell'editor. Il tipo non ha pagine pubbliche, si gestisce dalla dashboard
 * con titolo, testo, immagine in evidenza e ordine; il riquadro salva titolo visualizzato, link (indirizzo e testo),
 * sezione (una di FORESTAS_SLIDE_SECTIONS, altrimenti vuota) e «mostra nello slider»; un indirizzo non http(s) non si
 * salva. Una slide importata da Drupal (`_drupal_nid`) mostra l'avviso che le modifiche si perdono alla sincronizzazione,
 * e solo se la sincronizzazione è accesa (`DRUPAL_SYNC=on`): in produzione è spenta (oc:9152).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/slide-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Cancella la slide di prova.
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

foreach ( [ 'forestas_slide_save_fields', 'forestas_slide_notice_html' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$type = get_post_type_object( 'slide' );
$check( null !== $type && ! $type->public && $type->show_ui && $type->show_in_rest, 'tipo slide senza pagine pubbliche, nella dashboard' );
$check( post_type_supports( 'slide', 'thumbnail' ) && post_type_supports( 'slide', 'page-attributes' ) && post_type_supports( 'slide', 'editor' ), 'immagine in evidenza, ordine e testo' );

$id      = wp_insert_post(
	[
		'post_type'   => 'slide',
		'post_status' => 'publish',
		'post_title'  => 'Slide di prova 9005',
	]
);
$sync    = getenv( 'DRUPAL_SYNC' );
$cleanup = function () use ( $id, $sync ) {
	putenv( false === $sync ? 'DRUPAL_SYNC' : 'DRUPAL_SYNC=' . $sync );
	wp_delete_post( $id, true );
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

forestas_slide_save_fields(
	$id,
	[
		'heading'   => '  Le alte vie della Sardegna ',
		'link_url'  => 'javascript:alert(1)',
		'link_text' => 'Scopri le alte vie',
		'section'   => 'inventata',
		'visible'   => '1',
	]
);
$check( 'Le alte vie della Sardegna' === get_post_meta( $id, FORESTAS_META_SLIDE_HEADING, true ), 'titolo visualizzato ripulito' );
$check( '' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ), 'indirizzo javascript: non salvato' );
$check( 'Scopri le alte vie' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_TEXT, true ), 'testo del link' );
$check( '' === get_post_meta( $id, FORESTAS_META_SLIDE_SECTION, true ), 'sezione fuori elenco → vuota' );
$check( '1' === get_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, true ), 'mostra nello slider' );

forestas_slide_save_fields(
	$id,
	[
		'heading'   => 'Itinerari',
		'link_url'  => 'https://www.sardegnasentieri.it/itinerari',
		'link_text' => 'Vai alla sezione itinerari',
		'section'   => 'itineraries',
	]
);
$check( 'https://www.sardegnasentieri.it/itinerari' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ), 'indirizzo https salvato' );
$check( 'itineraries' === get_post_meta( $id, FORESTAS_META_SLIDE_SECTION, true ), 'sezione dell\'elenco salvata' );
$check( '0' === get_post_meta( $id, FORESTAS_META_SLIDE_VISIBLE, true ), 'casella non spuntata → non mostrata' );

// Link interno relativo: si salva, e il campo non blocca l'invio del modulo (type="url" rifiuta un percorso)
forestas_slide_save_fields( $id, [ 'heading' => 'x', 'link_url' => '/itinerari/', 'section' => 'itineraries', 'visible' => '1' ] );
$check( '/itinerari/' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ), 'link relativo salvato: ' . get_post_meta( $id, FORESTAS_META_SLIDE_LINK_URL, true ) );
ob_start();
forestas_slide_box( get_post( $id ) );
$box = (string) ob_get_clean();
$check( false === strpos( $box, 'type="url"' ) && false !== strpos( $box, 'inputmode="url"' ), 'campo dell\'indirizzo che accetta un percorso relativo' );

// Un aiuto per ogni campo della slide (oc:9201): nel riquadro legato al campo per gli screen reader, sotto il titolo,
// sotto il testo, nell'immagine in evidenza e nell'ordinamento; non negli altri contenuti
$check( function_exists( 'forestas_slide_help' ), 'funzione degli aiuti della slide' );
if ( function_exists( 'forestas_slide_help' ) ) {
	foreach ( [ 'title', 'text', 'heading', 'link_url', 'link_text', 'section', 'visible', 'image', 'order' ] as $field ) {
		$check( '' !== forestas_slide_help( $field ), 'testo dell\'aiuto del campo ' . $field );
	}
	$unlinked = array_filter(
		[ 'heading', 'link_url', 'link_text', 'section', 'visible' ],
		fn( string $field ): bool => 1 !== preg_match( '#id="forestas-slide-' . $field . '"[^>]*aria-describedby="forestas-slide-' . $field . '-help"#', $box )
			|| false === strpos( $box, 'id="forestas-slide-' . $field . '-help">' . esc_html( forestas_slide_help( $field ) ) )
	);
	$check( [] === $unlinked, 'aiuti dei campi del riquadro Slide legati ai campi' . ( $unlinked ? ': manca ' . implode( ', ', $unlinked ) : '' ) );
	$printed = function ( string $hook, $arg ): string {
		ob_start();
		do_action( $hook, $arg );
		return (string) ob_get_clean();
	};
	$slide_post = get_post( $id );
	$check( false !== strpos( $printed( 'edit_form_after_title', $slide_post ), 'id="forestas-slide-title-help">' . esc_html( forestas_slide_help( 'title' ) ) ), 'aiuto sotto il titolo del post' );
	$check( false !== strpos( $printed( 'edit_form_after_editor', $slide_post ), 'id="forestas-slide-text-help">' . esc_html( forestas_slide_help( 'text' ) ) ), 'aiuto sotto il testo' );
	$check( false !== strpos( (string) apply_filters( 'admin_post_thumbnail_html', '<p>riquadro</p>', $id, 0 ), esc_html( forestas_slide_help( 'image' ) ) ), 'aiuto nel riquadro Immagine in evidenza' );
	// Il link che sceglie l'immagine: senza immagine WordPress non gli dà una descrizione, con l'immagine rimanda a
	// set-post-thumbnail-desc, che resta
	$no_image   = (string) apply_filters( 'admin_post_thumbnail_html', '<p><a href="#" id="set-post-thumbnail" class="thickbox">Imposta</a></p>', $id, 0 );
	$with_image = (string) apply_filters( 'admin_post_thumbnail_html', '<p><a href="#" id="set-post-thumbnail" aria-describedby="set-post-thumbnail-desc" class="thickbox"><img></a></p><p id="set-post-thumbnail-desc">Fai clic</p>', $id, 1149 );
	$check(
		false !== strpos( $no_image, 'id="set-post-thumbnail" aria-describedby="forestas-slide-image-help"' )
			&& false !== strpos( $with_image, 'aria-describedby="set-post-thumbnail-desc forestas-slide-image-help"' ),
		'aiuto legato al link per scegliere la foto'
	);
	$check( false !== strpos( $printed( 'page_attributes_misc_attributes', $slide_post ), 'id="forestas-slide-order-help">' . esc_html( forestas_slide_help( 'order' ) ) ), 'aiuto nel riquadro Attributi, sotto Ordinamento' );
	$other = new WP_Post( (object) [ 'ID' => 0, 'post_type' => 'post' ] );
	$check(
		false === strpos( $printed( 'edit_form_after_title', $other ) . $printed( 'edit_form_after_editor', $other ) . $printed( 'page_attributes_misc_attributes', $other ), 'forestas-slide-' )
			&& '<p>riquadro</p>' === apply_filters( 'admin_post_thumbnail_html', '<p>riquadro</p>', 0, 0 ),
		'nessun aiuto negli altri contenuti'
	);
}

putenv( 'DRUPAL_SYNC=on' );
$check( '' === forestas_slide_notice_html( $id ), 'nessun avviso per una slide nata in WordPress' );
update_post_meta( $id, FORESTAS_META_NID, 1078 );
$notice = forestas_slide_notice_html( $id );
$check( false !== strpos( $notice, 'Drupal' ) && false !== strpos( $notice, 'notice' ), 'avviso per una slide importata da Drupal: ' . $notice );
putenv( 'DRUPAL_SYNC=off' );
$check( '' === forestas_slide_notice_html( $id ), 'sincronizzazione spenta: nessun avviso per una slide importata' );

// Limite di FORESTAS_SLIDE_TEXT_MAX caratteri nell'editor (oc:9201, R7): un testo nuovo più lungo non si salva dall'editor,
// una slide lunga di prima si salva se il suo testo non cambia, la sincronizzazione (senza il nonce del riquadro) scrive
$check( function_exists( 'forestas_slide_text_allowed' ) && defined( 'FORESTAS_SLIDE_TEXT_MAX' ), 'funzione del limite del testo' );
if ( function_exists( 'forestas_slide_text_allowed' ) && defined( 'FORESTAS_SLIDE_TEXT_MAX' ) ) {
	$saved_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification
	$notice_key = 'forestas_slide_too_long_' . get_current_user_id();
	delete_transient( $notice_key );
	$from_editor = function ( array $fields ) use ( $id ) {
		$_POST = [ FORESTAS_SLIDE_NONCE => wp_create_nonce( FORESTAS_SLIDE_NONCE ), 'post_ID' => (string) $id ];
		wp_update_post( array_merge( [ 'ID' => $id ], $fields ) );
		$_POST = [];
		return get_post( $id );
	};
	$max = str_repeat( 'abcd ', 29 ) . 'abcde'; // 150 caratteri
	$check( $max === $from_editor( [ 'post_content' => $max ] )->post_content, 'testo di 150 caratteri salvato dall\'editor' );
	$check( false === get_transient( $notice_key ), 'nessun avviso per un testo entro il limite' );
	$check( $max === $from_editor( [ 'post_content' => $max . 'f' ] )->post_content, 'testo di 151 caratteri: resta quello di prima' );
	$notice = get_transient( $notice_key );
	$check( is_array( $notice ) && $id === $notice['post'] && false !== strpos( $notice['text'], 'abcdef' ) && ! $notice['draft'], 'avviso della slide con il testo non salvato' );
	delete_transient( $notice_key );
	$legacy = str_repeat( 'sentiero ', 33 ); // 296 caratteri, come una slide di Drupal
	wp_update_post( [ 'ID' => $id, 'post_content' => $legacy ] ); // sincronizzazione: nessun nonce
	$check( $legacy === get_post( $id )->post_content, 'sincronizzazione: il testo lungo si scrive' );
	$after = $from_editor( [ 'post_content' => $legacy, 'post_title' => 'Slide di prova 9201' ] );
	$check( $legacy === $after->post_content && 'Slide di prova 9201' === $after->post_title, 'slide lunga di prima: si salva se il testo non cambia' );
	$check( $legacy === $from_editor( [ 'post_content' => $legacy . 'altro' ] )->post_content, 'slide lunga di prima: un testo cambiato e ancora lungo non si salva' );
	$check( 'corto' === $from_editor( [ 'post_content' => 'corto' ] )->post_content, 'slide lunga di prima: accorciata si salva' );
	$check( forestas_slide_text_allowed( "<p>a&nbsp;b</p>\n", 'a b' ) && ! forestas_slide_text_allowed( str_repeat( 'x', 151 ), '' ), 'confronto sul testo visibile, come la home' );
	// Una slide non ancora pubblicata con un testo rifiutato non si pubblica senza testo: resta in bozza
	$draft_id = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'draft', 'post_title' => 'Bozza di prova 9201' ] );
	$_POST    = [ FORESTAS_SLIDE_NONCE => wp_create_nonce( FORESTAS_SLIDE_NONCE ), 'post_ID' => (string) $draft_id ];
	wp_update_post( [ 'ID' => $draft_id, 'post_status' => 'publish', 'post_content' => $max . 'f' ] );
	$_POST = [];
	$draft  = get_post( $draft_id );
	$notice = get_transient( $notice_key );
	$check( 'draft' === $draft->post_status && '' === $draft->post_content && is_array( $notice ) && $notice['draft'], 'slide nuova con il testo rifiutato: resta in bozza' );
	wp_delete_post( $draft_id, true );
	delete_transient( $notice_key );

	// Limite di FORESTAS_SLIDE_TITLE_MAX caratteri sul titolo visualizzato, come per il testo (oc:9201)
	$check( defined( 'FORESTAS_SLIDE_TITLE_MAX' ), 'limite del titolo visualizzato' );
	if ( defined( 'FORESTAS_SLIDE_TITLE_MAX' ) ) {
		$saved_user = get_current_user_id();
		$admins     = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
		wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
		$notice_key = 'forestas_slide_too_long_' . get_current_user_id();
		delete_transient( $notice_key );
		$box = function ( string $heading, string $link_text = 'Scopri' ) use ( $id ) {
			$_POST = [
				FORESTAS_SLIDE_NONCE => wp_create_nonce( FORESTAS_SLIDE_NONCE ),
				'post_ID'            => (string) $id,
				'forestas_slide'     => [ 'heading' => $heading, 'link_text' => $link_text, 'visible' => '1' ],
			];
			wp_update_post( [ 'ID' => $id ] );
			$_POST = [];
			return (string) get_post_meta( $id, FORESTAS_META_SLIDE_HEADING, true );
		};
		$title45 = str_repeat( 'abcd ', 8 ) . 'abcde'; // 45 caratteri
		$check( $title45 === $box( $title45 ) && false === get_transient( $notice_key ), 'titolo di 45 caratteri salvato' );
		$check( $title45 === $box( $title45 . 'f' ), 'titolo di 46 caratteri: resta quello di prima' );
		$notice = get_transient( $notice_key );
		$check( is_array( $notice ) && $id === $notice['post'] && $title45 . 'f' === ( $notice['title'] ?? '' ) && ! isset( $notice['text'] ), 'avviso con il titolo non salvato' );
		delete_transient( $notice_key );
		$faq = 'Tutto sulla RES: le risposte alla domande più frequenti (FAQ)';
		update_post_meta( $id, FORESTAS_META_SLIDE_HEADING, $faq ); // come una slide di Drupal
		$check( $faq === $box( $faq, 'Leggi le FAQ' ) && 'Leggi le FAQ' === get_post_meta( $id, FORESTAS_META_SLIDE_LINK_TEXT, true ), 'titolo lungo di prima: si salva se non cambia, gli altri campi si salvano' );
		$check( $faq === $box( $faq . ' e altro' ), 'titolo lungo di prima: cambiato e ancora lungo non si salva' );
		$check( 'Le FAQ' === $box( 'Le FAQ' ), 'titolo lungo di prima: accorciato si salva' );
		delete_transient( $notice_key );

		// Titolo visualizzato e testo obbligatori per pubblicare (oc:9201, R10): una bozza si salva anche senza, una slide
		// nuova senza resta in bozza, una pubblicata tiene quelli di prima; la sincronizzazione non è limitata
		$check( function_exists( 'forestas_slide_missing_fields' ), 'funzione dei campi obbligatori' );
		if ( function_exists( 'forestas_slide_missing_fields' ) ) {
			$check(
				[ 'title', 'text' ] === forestas_slide_missing_fields( " \u{00A0}", '<p>&nbsp;</p><p><img src="x.jpg"></p>' )
					&& [] === forestas_slide_missing_fields( 'Titolo', '<p>Testo</p>' ),
				'titolo e testo vuoti anche con spazi, paragrafi vuoti o solo un\'immagine'
			);
			$editor_save = function ( int $post_id, array $post, string $heading ) {
				$_POST = [
					FORESTAS_SLIDE_NONCE => wp_create_nonce( FORESTAS_SLIDE_NONCE ),
					'post_ID'            => (string) $post_id,
					'forestas_slide'     => [ 'heading' => $heading, 'link_text' => 'Scopri', 'visible' => '1' ],
				];
				wp_update_post( array_merge( [ 'ID' => $post_id ], $post ) );
				$_POST = [];
				return get_post( $post_id );
			};
			$new_id = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'draft', 'post_title' => 'Slide nuova 9201' ] );
			$saved  = $editor_save( $new_id, [ 'post_status' => 'draft', 'post_content' => '' ], '' );
			$check( 'draft' === $saved->post_status && false === get_transient( $notice_key ), 'bozza senza titolo né testo: si salva, senza avviso' );
			$saved  = $editor_save( $new_id, [ 'post_status' => 'publish', 'post_content' => '' ], '' );
			$notice = get_transient( $notice_key );
			$check(
				'draft' === $saved->post_status && is_array( $notice ) && [ 'title', 'text' ] === ( $notice['missing'] ?? null ) && $notice['draft'],
				'slide nuova senza titolo né testo: resta in bozza, con avviso'
			);
			delete_transient( $notice_key );
			$saved = $editor_save( $new_id, [ 'post_status' => 'publish', 'post_content' => '<p>Testo</p>' ], 'Titolo' );
			$check( 'publish' === $saved->post_status && false === get_transient( $notice_key ), 'slide nuova con titolo e testo: pubblicata' );
			$saved  = $editor_save( $new_id, [ 'post_content' => '<p>Testo</p>', 'post_title' => 'Rinominata 9201' ], '' );
			$notice = get_transient( $notice_key );
			$check(
				'Titolo' === get_post_meta( $new_id, FORESTAS_META_SLIDE_HEADING, true ) && 'Rinominata 9201' === $saved->post_title
					&& 'publish' === $saved->post_status && is_array( $notice ) && [ 'title' ] === ( $notice['missing'] ?? null ) && ! $notice['draft'],
				'slide pubblicata, titolo svuotato: resta quello di prima, gli altri campi si salvano'
			);
			delete_transient( $notice_key );
			$saved  = $editor_save( $new_id, [ 'post_content' => '' ], 'Titolo' );
			$notice = get_transient( $notice_key );
			$check(
				'<p>Testo</p>' === $saved->post_content && 'publish' === $saved->post_status && is_array( $notice ) && [ 'text' ] === ( $notice['missing'] ?? null ),
				'slide pubblicata, testo svuotato: resta quello di prima'
			);
			delete_transient( $notice_key );
			// Testo troppo lungo e titolo svuotato nello stesso salvataggio: l'avviso dice tutte e due le cose
			$saved  = $editor_save( $new_id, [ 'post_content' => str_repeat( 'x', 151 ) ], '' );
			$notice = get_transient( $notice_key );
			$check(
				'<p>Testo</p>' === $saved->post_content && 'Titolo' === get_post_meta( $new_id, FORESTAS_META_SLIDE_HEADING, true )
					&& is_array( $notice ) && isset( $notice['text'] ) && [ 'title' ] === ( $notice['missing'] ?? null ),
				'slide pubblicata, testo troppo lungo e titolo svuotato: avviso per tutti e due'
			);
			delete_transient( $notice_key );
			// Slide nuova con il titolo troppo lungo: in bozza, e l'avviso lo dice come troppo lungo, non anche come mancante
			$long_id = wp_insert_post( [ 'post_type' => 'slide', 'post_status' => 'draft', 'post_title' => 'Slide lunga 9201' ] );
			$saved   = $editor_save( $long_id, [ 'post_status' => 'publish', 'post_content' => '<p>Testo</p>' ], str_repeat( 'abcd ', 10 ) );
			$notice  = get_transient( $notice_key );
			$check(
				'draft' === $saved->post_status && is_array( $notice ) && isset( $notice['title'] ) && $notice['draft'] && [] === ( $notice['missing'] ?? [] ),
				'slide nuova con il titolo troppo lungo: in bozza, avviso solo per la lunghezza'
			);
			wp_delete_post( $long_id, true );
			delete_transient( $notice_key );
			wp_update_post( [ 'ID' => $new_id, 'post_content' => '' ] ); // sincronizzazione: nessun nonce
			$check( '' === get_post( $new_id )->post_content, 'sincronizzazione: il testo vuoto si scrive' );
			wp_delete_post( $new_id, true );
			delete_transient( $notice_key );
			ob_start();
			forestas_slide_print_notice( [ 'post' => $id, 'draft' => true, 'missing' => [ 'title', 'text' ] ] );
			$printed_notice = (string) ob_get_clean();
			$check(
				false !== strpos( $printed_notice, 'il titolo visualizzato e il testo' ) && false !== strpos( $printed_notice, 'è in bozza' ),
				'avviso con i campi obbligatori mancanti'
			);
			ob_start();
			forestas_slide_box( get_post( $id ) );
			$required_box = (string) ob_get_clean();
			$check(
				1 === preg_match( '#id="forestas-slide-heading"[^>]*aria-required="true"#', $required_box ) && false !== stripos( forestas_slide_help( 'heading' ), 'obbligatorio' )
					&& false !== stripos( forestas_slide_help( 'text' ), 'obbligatorio' ),
				'titolo e testo segnati come obbligatori nel pannello'
			);
		}
		wp_set_current_user( $saved_user );
	}
	$_POST = $saved_post;
}

// L'editor della slide ha solo ciò che la home mostra: una foto o un titolo nel testo romperebbero lo slider (oc:9212)
require_once ABSPATH . WPINC . '/class-wp-editor.php';
add_filter( 'user_can_richedit', '__return_true' );
wp_set_current_user( (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) ); // «Aggiungi media» c'è solo per chi carica file
$editor_of = function ( string $post_type ): array {
	static $n = 0;
	set_current_screen( 'post' );
	get_current_screen()->post_type = $post_type;
	$id = 'prova9212slide' . ++$n;
	ob_start();
	wp_editor( '', $id );
	$html     = (string) ob_get_clean();
	$settings = fn( string $name ): array => ( new ReflectionProperty( '_WP_Editors', $name ) )->getValue()[ $id ] ?? [];
	return [ $settings( 'mce_settings' )['toolbar1'] ?? '', $settings( 'mce_settings' )['toolbar2'] ?? '', $settings( 'qt_settings' )['buttons'] ?? '', str_contains( $html, 'insert-media' ), $settings( 'mce_settings' )['valid_elements'] ?? '', $settings( 'mce_settings' )['paste_preprocess'] ?? '' ];
};
$check( [ 'bold,italic,link,pastetext,undo,redo', '', 'strong,em,link', false, 'p,br,strong/b,em/i,a[href|target|rel]' ] === array_slice( $editor_of( 'slide' ), 0, 5 ), 'editor della slide: ' . wp_json_encode( $editor_of( 'slide' ) ) );
// Senza lo spazio al posto dei blocchi tolti, un elenco incollato diventa «primosecondo»
$check( str_starts_with( $editor_of( 'slide' )[5], 'function(' ), 'editor della slide: le voci di un elenco incollato restano separate' );
$news = $editor_of( 'post' );
$check( str_contains( $news[0], 'bullist' ) && $news[3] && '' === $news[4] && '' === $news[5], 'editor delle news: come prima' );
$mixed = '<h2 class="x">Titolo</h2><ul><li>uno</li><li>due</li></ul><p style="text-align:center"><strong>forte</strong> <em>corsivo</em> <a href="https://x.it" target="_blank" rel="noopener">link</a> <img src="a.jpg"></p>';
$shown = forestas_home_slide_excerpt( $mixed );
$check( '<p>Titolo uno due <strong>forte</strong> <em>corsivo</em> <a href="https://x.it" target="_blank" rel="noopener">link</a></p>' === $shown, 'home: di un testo incollato restano parole, grassetto, corsivo e link: ' . $shown );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

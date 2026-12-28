<?php
/**
 * Test (oc:9212): pagina delle revisioni. Ogni versione mostra la sua nota e le differenze dei dati fuori dal testo, con
 * nomi e valori leggibili; una versione vecchia dice che non li ha; un avviso dice cosa «Ripristina» non cambia. Su
 * contenuti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/revision-screen.php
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
require_once ABSPATH . 'wp-admin/includes/revision.php';
wp_set_current_user( (int) ( get_users( [ 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ] )[0] ?? 0 ) );

$create = function ( string $type, array $meta = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova pagina revisioni', 'post_content' => 'TESTO A' ], true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, wp_slash( $value ) );
	}
	return $id;
};
$save = function ( int $id, array $meta, string $note = '' ): void {
	$write = function ( int $saved ) use ( $id, $meta ) {
		foreach ( $saved === $id ? $meta : [] as $key => $value ) {
			null === $value ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, wp_slash( $value ) );
		}
	};
	add_action( 'save_post', $write );
	$_POST = '' === $note ? [] : [ 'post_ID' => (string) $id, 'forestas_revision_note' => wp_slash( $note ), FORESTAS_REVISION_NOTE_NONCE => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ) ];
	wp_update_post( [ 'ID' => $id ] );
	$_POST = [];
	remove_action( 'save_post', $write );
};
$versions = fn( int $id ): array => array_values( array_filter( wp_get_post_revisions( $id ), fn( $r ) => ! wp_is_post_autosave( $r ) ) );
// Righe della schermata fra due versioni: nome => testo senza markup. Senza la prima è la versione da sola: WordPress scambia
// due versioni passate dalla più recente alla più vecchia
$rows = function ( int $id, ?WP_Post $from, WP_Post $to ): array {
	$rows = [];
	foreach ( (array) wp_get_revision_ui_diff( $id, $from->ID ?? 0, $to->ID ) as $row ) {
		$rows[ $row['name'] ] = html_entity_decode( trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) preg_replace( '#(<br|</?t[dr]|</p)#', ' $1', $row['diff'] ) ) ) ), ENT_QUOTES, 'UTF-8' );
	}
	return $rows;
};

$images = get_posts( [ 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'numberposts' => 2, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => true ] );
$gone   = wp_insert_attachment( [ 'post_date' => '2020-01-01 00:00:00', 'post_title' => 'Prova cancellata schermata', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ] );
// WPML ne crea la copia inglese: anche quella si cancella a fine test
array_push( $post_ids, ...get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Prova cancellata schermata', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ] ) );
$event  = $create( 'evento', [ 'wpf_evento_inizio' => '2027-05-10', 'wpf_galleria' => [ $gone ] ] );
$save(
	$event,
	[
		'wpf_evento_inizio' => '2027-05-17',
		'wpf_galleria'      => [ $images[0], $images[1] ],
		'wpf_evento_luogo'  => [ 'organization' => 'Centro visite', 'locality' => 'Nuoro', 'country_code' => 'IT' ],
		'wpf_collegamenti'  => [ [ 'titolo' => 'Programma', 'url' => '/news/programma/' ] ],
	],
	'Spostata la <b>data</b>'
);
wp_delete_attachment( $gone, true );
[ $new, $base ] = $versions( $event );
$diff = $rows( $event, $base, $new );
$check( 'Nota' === array_key_first( $diff ), 'la nota è la prima riga' );
$check( 'Spostata la data' === ( $diff['Nota'] ?? '' ), 'la nota della versione, come testo' );
$check( str_contains( $diff['Data di inizio'] ?? '', '10/05/2027' ) && str_contains( $diff['Data di inizio'] ?? '', '17/05/2027' ), 'data di inizio prima e dopo' );
$gallery = $diff['Galleria'] ?? '';
$check( str_contains( $gallery, wp_basename( (string) get_attached_file( $images[0] ) ) ) && str_contains( $gallery, wp_basename( (string) get_attached_file( $images[1] ) ) ), 'galleria: nomi dei file' );
$check( str_contains( $gallery, 'File non più nella libreria' ), 'galleria: file cancellato' );
$check( str_contains( $diff['Luogo'] ?? '', 'Centro visite' ) && str_contains( $diff['Luogo'] ?? '', 'Località: Nuoro' ) && ! str_contains( $diff['Luogo'] ?? '', 'country_code' ), 'luogo: parti con il loro nome' );
$check( str_contains( $diff['Collegamenti'] ?? '', 'Programma: /news/programma/' ), 'collegamenti: testo e indirizzo' );
$check( ! isset( $diff['Allegati'] ) && ! isset( $diff['Immagine in evidenza'] ), 'un dato che non cambia non ha una riga' );

// Stato di partenza, da solo: è la versione più vecchia
$first = (array) wp_get_revision_ui_diff( $event, 0, $base->ID );
$check( 'Nota' === ( $first[0]['name'] ?? '' ) && str_contains( wp_strip_all_tags( $first[0]['diff'] ?? '' ), 'Stato prima della modifica, conservato in automatico' ), 'la versione creata prima di una modifica lo dice' );

// Campo che la versione non conosceva ancora: nessuna riga, non si sa com'era
$unknown = forestas_revision_data( $base->ID );
unset( $unknown['fields']['wpf_evento_luogo'] );
update_metadata( 'post', $base->ID, FORESTAS_META_REVISION_DATA, $unknown );
$check( ! isset( $rows( $event, $base, $new )['Luogo'] ) && isset( $rows( $event, $base, $new )['Data di inizio'] ), 'campo che la versione non conosce: nessuna differenza inventata' );

// Versione salvata prima di oc:9212
delete_metadata( 'post', $base->ID, FORESTAS_META_REVISION_DATA );
$old = $rows( $event, null, $base );
$kept = 'Non conservati in questa versione: ripristinandola restano quelli di adesso.';
$check( str_contains( $old['Altri dati'] ?? '', $kept ) && str_contains( $old['Altri dati'] ?? '', 'Immagine in evidenza, Allegati, Galleria, Collegamenti, Data di inizio, Data di fine, Luogo' ), 'versione vecchia: i dati non ci sono, e la riga dice quali' );
$check( ! str_contains( $old['Altri dati'] ?? '', 'Accordion' ), 'versione vecchia, contenuto senza accordion: la riga non lo nomina' );
$check( ! isset( $old['Data di inizio'] ) && ! isset( $old['Nota'] ), 'versione vecchia: nessuna differenza inventata, nessuna nota' );

// Un accordion aggiunto dopo quella versione resta, e la riga lo dice
$voices = [ 'v0000000a' => [ 'title' => 'Voce', 'text' => 'Testo' ] ];
update_post_meta( $event, FORESTAS_ACCORDION_ITEMS, $voices );
$old = $rows( $event, null, $base );
$check( str_contains( $old['Altri dati'] ?? '', 'Luogo, Accordion' ), 'versione vecchia senza accordion: la riga nomina anche lui' );

// Ogni tipo nomina i suoi campi: una slide non ha data né allegati
$slide = $create( 'slide', [ FORESTAS_META_SLIDE_HEADING => 'Titolo A' ] );
wp_update_post( [ 'ID' => $slide, 'post_content' => 'TESTO B' ] );
$oldest = $versions( $slide )[1];
delete_metadata( 'post', $oldest->ID, FORESTAS_META_REVISION_DATA );
$old = $rows( $slide, null, $oldest )['Altri dati'] ?? '';
$check( str_contains( $old, 'Immagine in evidenza, Titolo visualizzato, Indirizzo del pulsante, Testo del pulsante, Categoria, Mostra nello slider della home' ) && ! str_contains( $old, 'Data' ) && ! str_contains( $old, 'Allegati' ), "versione vecchia di una slide: i campi della slide, non «{$old}»" );
$names = forestas_revision_field_names( forestas_home_main_id() );
$check( in_array( 'Mappa interattiva', $names, true ) && $names === array_unique( $names ) && ! preg_grep( '/: /', $names ), 'Home: solo i nomi delle sezioni, una volta ciascuno' );
$check( [] === array_intersect( [ 'Allegati', 'Galleria', 'Colore tematico', 'Testata' ], $names ), 'Home: niente nomi di dati che non ha, «' . implode( ', ', $names ) . '»' );
// «In evidenza» conta per le news, non per gli eventi
$news = $create( 'post', [ FORESTAS_META_IN_EVIDENZA => '' ] );
$save( $news, [ FORESTAS_META_IN_EVIDENZA => '1' ] );
$diff = $rows( $news, $versions( $news )[1], $versions( $news )[0] );
$check( str_contains( $diff['In evidenza'] ?? '', 'No' ) && str_contains( $diff['In evidenza'] ?? '', 'Sì' ), 'news in evidenza: Sì e No' );

// Anteprima e poi «Aggiorna», come fa la redazione: la copia dell'anteprima sta fra le due versioni e ha solo il testo
$preview = $create( 'evento', [ FORESTAS_META_EVENTO_INIZIO => '2027-05-10' ] );
$save( $preview, [ FORESTAS_META_EVENTO_INIZIO => '2027-05-17' ] );
$previous = $versions( $preview )[0];
$form     = [ FORESTAS_ACCORDION_TITLES => [ 'g00000000' => '' ], FORESTAS_ACCORDION_LAYOUT => [ 'g00000000' => [ 'position' => '' ] ] ];
$autosave = wp_create_post_autosave( [ 'post_ID' => $preview, 'post_type' => 'evento', 'post_title' => 'Prova pagina revisioni', 'post_content' => 'TESTO C', 'post_excerpt' => '' ] );
foreach ( $form as $key => $value ) {
	update_metadata( 'post', $autosave, $key, $value );
}
$save( $preview, [ FORESTAS_META_EVENTO_INIZIO => '2027-06-20' ] );
$latest = $versions( $preview )[0];
// Le date distinguono l'ordine anche se il test salva tutto nello stesso secondo
foreach ( [ $previous->ID => '10:00:00', $autosave => '10:00:01', $latest->ID => '10:00:02' ] as $id => $time ) {
	$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_date' => "2026-12-01 {$time}", 'post_date_gmt' => "2026-12-01 {$time}" ], [ 'ID' => $id ] );
	clean_post_cache( $id );
}
$after = $rows( $preview, get_post( $autosave ), get_post( $latest->ID ) );
$check( str_contains( $after['Data di inizio'] ?? '', '17/05/2027' ) && str_contains( $after['Data di inizio'] ?? '', '20/06/2027' ), 'dopo un\'anteprima: la data cambiata si vede, non «' . implode( ', ', array_keys( $after ) ) . '»' );
$check( ! isset( $after['Altri dati'] ) && ! isset( $after['Accordion'] ), 'dopo un\'anteprima: niente avviso e niente Accordion finto' );
$check( str_contains( $rows( $preview, get_post( $previous->ID ), get_post( $autosave ) )['Altri dati'] ?? '', $kept ), 'la copia dell\'anteprima: i suoi dati non ci sono, e lo dice' );

// Foto diverse con lo stesso nome, in cartelle di mesi diversi
$twins = [];
foreach ( [ '2026/05/gemella-oc9212.jpg', '2027/01/gemella-oc9212.jpg' ] as $file ) {
	$twins[] = wp_insert_attachment( [ 'post_date' => '2020-01-01 00:00:00', 'post_title' => 'Prova gemella schermata', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ], $file );
}
array_push( $post_ids, ...get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Prova gemella schermata', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ] ) );
$twin = $create( 'evento', [ 'wpf_evento_inizio' => '2027-05-10', 'wpf_galleria' => [ $twins[0] ] ] );
$save( $twin, [ 'wpf_galleria' => [ $twins[1] ] ] );
$diff = $rows( $twin, $versions( $twin )[1], $versions( $twin )[0] );
$check( str_contains( $diff['Galleria'] ?? '', '2026/05/' ) && str_contains( $diff['Galleria'] ?? '', '2027/01/' ), 'foto diverse con lo stesso nome: la riga c\'è, con la cartella' );

$save( $twin, [ 'wpf_galleria' => [ $images[0], $twins[0] ] ] );
$save( $twin, [ 'wpf_galleria' => [ $twins[1] ] ] );
$diff = $rows( $twin, $versions( $twin )[1], $versions( $twin )[0] );
$check( str_contains( $diff['Galleria'] ?? '', '2026/05/' ) && str_contains( $diff['Galleria'] ?? '', '2027/01/' ), 'foto con lo stesso nome fra altre che cambiano: si vede la cartella' );

// Valori delle slide, delle pagine e della home
$cases = [
	[ FORESTAS_META_SLIDE_SECTION, 'know', 'Da sapere' ],
	[ FORESTAS_META_SLIDE_VISIBLE, '0', 'No' ],
	[ FORESTAS_META_SLIDE_VISIBLE, '', '' ],
	[ FORESTAS_META_COLORE, 'is-event', 'Eventi' ],
	[ FORESTAS_META_TESTATA, 'titolo', 'Solo titolo centrato' ],
	[ FORESTAS_META_TESTATA, '', 'Con immagine' ],
	[ FORESTAS_META_EVENTO_FINE, '2027-06-02', '02/06/2027' ],
	[ FORESTAS_HOME_META_PREFIX . 'map_title', 'Mappa', 'Mappa' ],
	[ FORESTAS_HOME_META_PREFIX . 'latest_mode', 'latest', forestas_home_latest_modes()['latest'] ],
	[ FORESTAS_HOME_META_PREFIX . 'poi_ids', '999999991', 'Punto di interesse 999999991' ],
];
foreach ( $cases as [ $key, $value, $expected ] ) {
	$check( $expected === forestas_revision_field_text( $key, $value ), "{$key}: «{$expected}», non «" . forestas_revision_field_text( $key, $value ) . '»' );
}
$copy = get_option( WMWP_POI_SEARCH_OPTION, null );
$known = is_array( $copy ) ? array_slice( array_column( $copy, 'id' ), 0, 2 ) : [];
if ( $known ) {
	$names = (array) wmwp_poi_names( array_map( 'intval', $known ), 'it' );
	$check( implode( "\n", $names ) === forestas_revision_field_text( FORESTAS_HOME_META_PREFIX . 'poi_ids', implode( ',', array_keys( $names ) ) ), 'POI della home: i nomi' );
}

// Avviso nella schermata
set_current_screen( 'revision.php' );
ob_start();
do_action( 'admin_notices' );
$notice = html_entity_decode( wp_strip_all_tags( (string) ob_get_clean() ), ENT_QUOTES, 'UTF-8' );
$text   = 'Ripristina riporta indietro testo, foto e dati di questa schermata. Non cambia categorie, tag, indirizzo della pagina, stato, data di pubblicazione e SEO.';
$check( str_contains( $notice, $text ), 'avviso su cosa «Ripristina» non cambia' );
$extra = 'Se a questa versione manca qualcosa di obbligatorio per pubblicare, resta quello di adesso.';
foreach ( [ [ 'evento', 'publish', true ], [ 'evento', 'draft', false ], [ 'post', 'publish', false ] ] as [ $type, $status, $expected ] ) {
	$GLOBALS['post'] = new WP_Post( (object) [ 'ID' => 0, 'post_type' => $type, 'post_status' => $status, 'filter' => 'raw' ] );
	ob_start();
	do_action( 'admin_notices' );
	$check( $expected === str_contains( html_entity_decode( wp_strip_all_tags( (string) ob_get_clean() ), ENT_QUOTES, 'UTF-8' ), $extra ), "avviso sui campi obbligatori: {$type} {$status}" );
}
unset( $GLOBALS['post'] );

// Home: il testo è lo shortcode, che un redattore non vede nemmeno nell'editor
$editor_id = get_current_user_id();
$content   = [ [ 'id' => 'post_title', 'name' => 'Titolo', 'diff' => 'Home' ], [ 'id' => 'post_content', 'name' => 'Contenuto', 'diff' => '[forestas_home]' ] ];
$shown     = fn( int $id ): array => array_intersect( [ 'post_title', 'post_content' ], array_column( forestas_revision_diff( $content, false, get_post( $id ) ), 'id' ) );
$home_id   = (int) get_option( 'page_on_front' );
$check( [ 'post_title' ] === $shown( $home_id ), 'Home, redattore: niente codice interno' );
$check( [ 'post_title', 'post_content' ] === $shown( (int) get_posts( [ 'post_type' => 'page', 'post__not_in' => [ $home_id ], 'fields' => 'ids', 'numberposts' => 1 ] )[0] ), 'altra pagina, redattore: il testo c\'è' );
wp_set_current_user( (int) get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] );
$check( [ 'post_title', 'post_content' ] === $shown( $home_id ), 'Home, amministratore: il testo c\'è' );
wp_set_current_user( $editor_id );

// Data di una versione, sotto il nome di chi ha salvato: la traduzione italiana di WordPress ha «alle» fra i segni del formato
switch_to_locale( 'it_IT' );
$dated = get_post( (int) get_posts( [ 'post_type' => 'page', 'post__not_in' => [ $home_id ], 'fields' => 'ids', 'numberposts' => 1 ] )[0] );
$short = date_i18n( _x( 'j M Y @ H:i', 'revision date short format' ) );
$short = apply_filters( 'wp_prepare_revision_for_js', [ 'dateShort' => $short ], $dated, $dated )['dateShort'];
$check( 1 === preg_match( '/^\d{1,2} \p{L}+ \d{4} (alle|@) \d{1,2}:\d{2}$/u', $short ), 'la data della versione si legge' );
restore_previous_locale();

set_current_screen( 'edit-post' );
ob_start();
do_action( 'admin_notices' );
$check( ! str_contains( html_entity_decode( (string) ob_get_clean(), ENT_QUOTES, 'UTF-8' ), $text ), 'l\'avviso è solo lì' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

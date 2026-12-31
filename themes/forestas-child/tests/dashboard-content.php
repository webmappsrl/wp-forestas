<?php
/**
 * Test (oc:9264): i due riquadri della bacheca, «Cerca nei contenuti» e «Ultime attività». La ricerca guarda il testo che si
 * legge, in tutte le lingue e in tutti gli stati; gli elenchi mettono in ordine modifiche e pubblicazioni; le righe dicono cosa
 * sono e portano al posto giusto; il server non dà più di 50 righe e non risponde a chi non è un redattore. Su contenuti e
 * utenti di prova che cancella.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/dashboard-content.php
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
$user_ids = [];
$cleanup  = function () use ( &$post_ids, &$user_ids ) {
	$_POST = [];
	$_GET  = [];
	foreach ( $post_ids as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $user_ids as $id ) {
		// «Bozza rapida» crea una bozza vuota a chi apre la bacheca: con l'utente finirebbe nel cestino
		foreach ( get_posts( [ 'author' => $id, 'post_type' => 'any', 'post_status' => [ 'any', 'auto-draft', 'trash' ], 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ] ) as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		wp_delete_user( $id );
	}
	$post_ids = [];
	$user_ids = [];
};
set_exception_handler(
	function ( Throwable $e ) use ( $cleanup ) {
		$cleanup();
		echo 'FAIL: errore nel test: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
		exit( 1 );
	}
);

require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/dashboard.php';

if ( ! function_exists( 'forestas_dashboard_search_ids' ) ) {
	echo "FAIL: manca inc/dashboard-content.php\n";
	exit( 1 );
}

$create_user = function ( string $login, string $role, string $locale = 'it_IT' ) use ( &$user_ids ): int {
	$id = wp_insert_user( [ 'user_login' => $login, 'user_pass' => wp_generate_password(), 'user_email' => "{$login}@example.test", 'display_name' => $login, 'role' => $role, 'locale' => $locale ] );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$user_ids[] = $id;
	return $id;
};
$editor = $create_user( 'prova9264anna', 'editor' );
wp_set_current_user( $editor );
forestas_ensure_translator( wp_get_current_user() ); // nel pannello lo fa ogni pagina

// Orologio del test: ogni salvataggio cade in un minuto diverso, dopo tutto quello che c'è già
$clock = time() + DAY_IN_SECONDS;
add_filter(
	'wp_insert_post_data',
	function ( array $data ) use ( &$clock ): array {
		$clock                    += 60;
		$data['post_modified']     = wp_date( 'Y-m-d H:i:s', $clock );
		$data['post_modified_gmt'] = gmdate( 'Y-m-d H:i:s', $clock );
		return $data;
	}
);
$panel = function ( bool $on ): void { // vero: come dal pannello; falso: come uno script di WP-CLI
	remove_filter( 'forestas_activity_is_script', '__return_false' );
	if ( $on ) {
		add_filter( 'forestas_activity_is_script', '__return_false' );
	}
};
$create = function ( string $type, array $fields = [] ) use ( &$post_ids ): int {
	$id = wp_insert_post( wp_slash( $fields + [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Prova bacheca', 'post_content' => 'TESTO' ] ), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$post_ids[] = $id;
	return $id;
};
$translate = function ( int $id, array $fields = [] ) use ( $create ): int {
	$type = get_post_type( $id );
	$en   = $create( $type, $fields );
	do_action( 'wpml_set_element_language_details', [ 'element_id' => $en, 'element_type' => "post_{$type}", 'trid' => apply_filters( 'wpml_element_trid', null, $id, "post_{$type}" ), 'language_code' => 'en-us', 'source_language_code' => 'it' ] );
	return $en;
};
$search = fn( string $text ): array => forestas_dashboard_search_ids( $text );
$finds  = fn( string $text, int $id ): bool => in_array( $id, $search( $text ), true );

/*
 * Ricerca: dove cerca
 */
$panel( false );
$types = [];
foreach ( FORESTAS_REVISION_TYPES as $type ) {
	$types[] = $create( $type, [ 'post_title' => "Quokkatipo {$type}" ] );
}
$check( array_reverse( $types ) === $search( 'quokkatipo' ), 'trova i cinque tipi, dal più recente' );

$statuses = [];
foreach ( [ 'publish', 'draft', 'pending', 'private' ] as $status ) {
	$statuses[] = $create( 'post', [ 'post_title' => 'Quokkastato', 'post_status' => $status ] );
}
$statuses[] = $create( 'post', [ 'post_title' => 'Quokkastato', 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + WEEK_IN_SECONDS ) ] );
$trashed    = $create( 'post', [ 'post_title' => 'Quokkastato cestinato' ] );
wp_trash_post( $trashed );
$create( 'post', [ 'post_title' => 'Quokkastato', 'post_status' => 'auto-draft' ] );
$check( array_reverse( $statuses ) === $search( 'quokkastato' ), 'trova online, bozze, in attesa, privati e programmati; non il cestino né le bozze vuote di WordPress' );
$media      = wp_insert_attachment( [ 'post_title' => 'Quokkafoto', 'post_mime_type' => 'image/jpeg' ] );
$post_ids[] = $media;
$check( [] === $search( 'quokkafoto' ), 'foto e documenti non si trovano' );

$it = $create( 'post', [ 'post_title' => 'Quokkalingua italiano' ] );
$en = $translate( $it, [ 'post_title' => 'Quokkalingua english' ] );
foreach ( [ 'it', 'en-us', 'all' ] as $language ) {
	do_action( 'wpml_switch_language', $language );
	$check( [ $en, $it ] === $search( 'quokkalingua' ), "italiano e inglese insieme, con il pannello in «{$language}»" );
}
do_action( 'wpml_switch_language', 'it' );

$excerpt = $create( 'da_sapere', [ 'post_excerpt' => 'Riassunto con quokkariassunto' ] );
$check( [ $excerpt ] === $search( 'quokkariassunto' ), 'trova nel riassunto' );
$slide = $create( 'slide', [ 'post_title' => 'Slide interna' ] );
update_post_meta( $slide, FORESTAS_META_SLIDE_HEADING, 'Scopri il quokkaslide' );
$check( [ $slide ] === $search( 'quokkaslide' ), 'trova una slide dal titolo che ha sul sito' );
$accordion = $create( 'page', [ 'post_title' => 'Pagina con accordion' ] );
update_post_meta( $accordion, FORESTAS_ACCORDION_SEARCH, 'Come arrivare Dal quokkaccordion si sale' );
$check( [ $accordion ] === $search( 'quokkaccordion' ), 'trova negli accordion' );

/*
 * Ricerca: il testo che si legge
 */
$html = $create( 'post', [ 'post_title' => 'Quokkahtml', 'post_content' => '<p class="quokkaclasse">Un <strong>quokkatesto</strong>&nbsp;vero</p><p>fine</p><p>inizio</p><!-- quokkacommento --><a href="https://quokkalink.test/">qui</a> [vc_row height="quokkacodice"]dentro quokkariga[/vc_row] [Ultimo aggiornamento: quokkaquadra 2023] Ricerca &amp; quokkasviluppo' ] );
foreach ( [ 'strong', 'quokkaclasse', 'quokkalink', 'quokkacodice', 'quokkacommento', 'nbsp', 'vc_row' ] as $code ) {
	$check( ! $finds( "quokkahtml {$code}", $html ), "non trova il codice: {$code}" );
}
foreach ( [ 'quokkatesto vero', 'quokkariga', 'aggiornamento: quokkaquadra', 'ricerca & quokkasviluppo' ] as $text ) {
	$check( [ $html ] === $search( $text ), "trova il testo che si legge: {$text}" );
}
$check( ! $finds( 'quokkahtml fineinizio', $html ), 'due paragrafi non diventano una parola' );

$typed = $create( 'da_sapere', [ 'post_title' => 'L’àncora «Quokkapunti» – Sant’Efìsio R.E.S. G-502 100% a_b' ] );
foreach ( [ "l'ancora quokkapunti", 'L’ÀNCORA QUOKKAPUNTI', "quokkapunti - sant'efisio", 'quokkapunti – sant’efisio', '"quokkapunti"', '«Quokkapunti»', '“quokkapunti”', 'quokkapunti r.e.s.', 'quokkapunti g-502', 'quokkapunti G–502', 'quokkapunti 100%', 'quokkapunti a_b', '  quokkapunti   ', 'L’àncora «Quokkapunti» – Sant’Efìsio R.E.S. G-502 100% a_b' ] as $text ) {
	$check( [ $typed ] === $search( $text ), "trova scritto così: {$text}" );
}
$check( [ $create( 'post', [ 'post_title' => "L'quokkadritto - prova" ] ) ] === $search( 'l’quokkadritto – prova' ), 'apostrofo e trattino tipografici trovano quelli della tastiera' );
// Come WordPress li mostra sul sito, da cui si copiano i titoli
$shown = $create( 'post', [ 'post_title' => 'Quokkasegni... pannello 10x20 lungo 5\' costa 10€', 'post_content' => '<p>una <strong>quokka</strong>spezzata perch&eacute; serve</p>' ] );
foreach ( [ 'quokkasegni…', 'quokkasegni...', html_entity_decode( wptexturize( 'Quokkasegni... pannello 10x20 lungo 5\'' ), ENT_QUOTES, 'UTF-8' ), 'quokkasegni 10×20', 'quokkasegni 10€', 'quokkasegni 10 €', 'quokkaspezzata', 'quokkasegni perché' ] as $text ) {
	$check( [ $shown ] === $search( $text ), "trova scritto così: {$text}" );
}
foreach ( [ 'quokkapunti 1%0', 'quokkapunti a%b', 'quokkapunti acb', 'quokkapunti inesistente', "quokkapunti' OR '1'='1", 'quokkapunti <script>' ] as $text ) {
	$check( ! $finds( $text, $typed ), "non trova: {$text}" );
}
$check( count( $search( '%' ) ) < 60 && count( $search( '_' ) ) < 60, 'percento e trattino basso si cercano alla lettera' );
$check( [] === $search( '' ) && [] === $search( '   ' ) && [] === $search( '"«»' ), 'senza parole niente risultati' );

/*
 * Ricerca: ordine
 */
$title_old = $create( 'post', [ 'post_title' => 'Quokkaordine sentiero' ] );
$title_new = $create( 'page', [ 'post_title' => 'Sentiero del quokkaordine' ] );
$text_only = $create( 'post', [ 'post_title' => 'Altro', 'post_content' => 'quokkaordine e sentiero' ] );
$half      = $create( 'post', [ 'post_title' => 'Quokkaordine', 'post_content' => 'sentiero' ] );
$check( [ $title_new, $title_old, $half, $text_only ] === $search( 'quokkaordine sentiero' ), 'prima chi ha tutte le parole nel titolo, poi gli altri, dal più recente' );

/*
 * Elenchi
 */
$modified = forestas_dashboard_modified_ids( 5 );
$check( [ $half, $text_only, $title_new, $title_old ] === array_slice( $modified, 0, 4 ) && 5 === count( $modified ), 'ultime modifiche: dalla più recente, quante se ne chiedono' );
wp_trash_post( $title_old );
$check( $title_old === forestas_dashboard_modified_ids( 1 )[0], 'ultime modifiche: un contenuto tolto sale in cima' );
$check( ! in_array( $en, forestas_dashboard_modified_ids( 3 ), true ), 'premessa: l\'inglese è più indietro' );
wp_update_post( [ 'ID' => $en, 'post_content' => 'TEXT' ] );
$check( $en === forestas_dashboard_modified_ids( 1 )[0], 'ultime modifiche: anche l\'inglese' );

$future_date = fn( int $days ): string => wp_date( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
$recent      = wp_date( 'Y-m-d H:i:s', time() - MINUTE_IN_SECONDS );
$before      = [];
foreach ( FORESTAS_REVISION_TYPES as $type ) {
	$before[ $type ] = $create( $type, [ 'post_title' => 'Online da prima', 'post_date' => $recent ] );
}
$published = forestas_dashboard_published_ids( 50 );
$check( in_array( $before['post'], $published, true ) && in_array( $before['da_sapere'], $published, true ), 'già online: news e «Da sapere» con la data che hanno' );
$check( ! array_intersect( [ $before['page'], $before['evento'], $before['slide'] ], $published ), 'già online: pagine, eventi e slide hanno la data dell\'import, restano fuori' );
$panel( true );
$now = [];
foreach ( FORESTAS_REVISION_TYPES as $type ) {
	$now[ $type ] = $create( $type, [ 'post_title' => 'Online adesso', 'post_date' => '2026-01-10 10:00:00' ] );
}
$published = forestas_dashboard_published_ids( 50 );
$check( ! array_diff( $now, array_slice( $published, 0, 5 ) ), 'pubblicati adesso: tutti i tipi in cima, anche con una data vecchia' );
$draft = $create( 'post', [ 'post_status' => 'draft' ] );
wp_update_post( [ 'ID' => $now['page'], 'post_status' => 'draft' ] );
$check( ! array_intersect( [ $draft, $now['page'] ], forestas_dashboard_published_ids( 50 ) ), 'solo ciò che è online' );
$check( 3 === count( forestas_dashboard_published_ids( 3 ) ), 'ultimi pubblicati: quanti se ne chiedono' );

foreach ( $statuses as $id ) {
	wp_delete_post( $id, true ); // fra questi c'è un programmato
}
$scheduled = [];
foreach ( [ 6, 2, 4, 1, 5, 3 ] as $days ) {
	$scheduled[ $days ] = $create( 'evento', [ 'post_title' => "Fra {$days} giorni", 'post_status' => 'future', 'post_date' => $future_date( $days ) ] );
}
$check( [ $scheduled[1], $scheduled[2], $scheduled[3], $scheduled[4], $scheduled[5] ] === forestas_dashboard_scheduled_ids(), 'in programma: i prossimi cinque, dal più vicino' );

/*
 * Righe
 */
$row     = fn( int $id, string $list = 'search' ): string => forestas_dashboard_row( get_post( $id ), $list );
$links   = function ( string $html ): array { // [ testo => indirizzo ]; il testo per gli screen reader non conta
	$html = preg_replace( '#<span class="screen-reader-text">.*?</span>#s', '', $html );
	preg_match_all( '#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#s', $html, $found );
	return array_combine( array_map( fn( $text ) => trim( wp_strip_all_tags( $text ) ), $found[2] ), array_map( 'html_entity_decode', $found[1] ) );
};
$news = $create( 'post', [ 'post_title' => 'Riga news' ] );
$html = $row( $news );
$check( str_contains( $links( $html )['Riga news'] ?? '', "post.php?post={$news}&action=edit" ), 'il titolo apre la modifica' );
$check( get_permalink( $news ) === ( $links( $html )['Vedi sul sito'] ?? '' ), 'online: «Vedi sul sito»' );
$check( str_contains( $html, 'News' ) && str_contains( $html, 'Modificato il ' . wp_date( 'j F Y, H:i', get_post_timestamp( $news, 'modified' ) ) ), 'tipo e data' );
$check( ! str_contains( $html, 'Inglese' ) && ! str_contains( $html, 'Bozza' ), 'italiano online: nessuna scritta in più' );
foreach ( [ 'page' => 'Pagina', 'evento' => 'Evento', 'da_sapere' => 'Da sapere', 'slide' => 'Slide' ] as $type => $label ) {
	$check( str_contains( wp_strip_all_tags( $row( $create( $type, [ 'post_title' => 'Riga' ] ) ) ), $label ), "tipo «{$label}»" );
}
$future_post = $create( 'post', [ 'post_status' => 'future', 'post_date' => $future_date( 3 ) ] );
$labels      = [
	'Bozza'                   => $create( 'post', [ 'post_status' => 'draft' ] ),
	'In attesa di revisione'  => $create( 'post', [ 'post_status' => 'pending' ] ),
	'Privato'                 => $create( 'post', [ 'post_status' => 'private' ] ),
	'Programmato per il ' . wp_date( 'j F Y, H:i', get_post_timestamp( $future_post ) ) => $future_post,
];
foreach ( $labels as $label => $id ) {
	$html = $row( $id );
	$check( str_contains( $html, $label ) && isset( $links( $html )['Prova bacheca'] ) && ! isset( $links( $html )['Vedi sul sito'] ), "stato «{$label}», si apre e non ha la pagina sul sito" );
}
$untitled = $create( 'post', [ 'post_title' => '', 'post_status' => 'draft' ] );
$check( isset( $links( $row( $untitled ) )['(senza titolo)'] ) && ! str_contains( $row( $untitled ), ' lang="' ), 'senza titolo si apre lo stesso, e «(senza titolo)» resta nella lingua del pannello' );

$slide = $create( 'slide', [ 'post_title' => 'Slide interna' ] );
update_post_meta( $slide, FORESTAS_META_SLIDE_HEADING, 'Titolo che si legge' );
$check( str_contains( $row( $slide ), 'Titolo che si legge' ) && ! isset( $links( $row( $slide ) )['Vedi sul sito'] ), 'slide: titolo sul sito, nessuna pagina' );
update_post_meta( $slide, FORESTAS_META_SLIDE_HEADING, 'SLIDE interna' );
$check( ! str_contains( $row( $slide ), 'SLIDE interna' ), 'slide: stesso titolo, non si ripete' );

$it    = $create( 'page', [ 'post_title' => 'Riga italiana', 'post_name' => 'riga-italiana-9264' ] );
$en    = $translate( $it, [ 'post_title' => 'English row', 'post_name' => 'english-row-9264' ] );
$html  = forestas_dashboard_row( get_post( $en ), 'search', [ 'forestas_search' => 'caffè & latte', 'forestas_shown' => 20 ] );
$found = $links( $html );
$check( str_contains( $html, 'Inglese' ) && 1 === preg_match( '#/en/english-row-9264/$#', $found['English row'] ?? '' ), 'traduzione: il titolo apre la pagina inglese: ' . ( $found['English row'] ?? 'nessun link' ) );
$check( isset( $found['Vedi sul sito'] ) && $found['Vedi sul sito'] === ( $found['English row'] ?? '' ) && [ 'English row', 'Vedi sul sito', 'Modifica traduzione' ] === array_keys( $found ), 'traduzione online: «Vedi sul sito» come nelle righe italiane, poi «Modifica traduzione»: ' . implode( ', ', array_keys( $found ) ) );
/*
 * Screen reader (WCAG 2.2): titolo e titolo sul sito hanno la lingua del contenuto, il link del titolo dice cosa apre
 */
$check( 3 === substr_count( $html, '<span lang="en">English row</span>' ), 'traduzione: titolo e link sotto hanno la lingua inglese' );
$check( str_contains( $html, '<span lang="en">English row</span><span class="screen-reader-text"> (apre la pagina sul sito)</span></a>' ), 'traduzione: il titolo dice che apre il sito' );
$html = $row( $it );
$check( 2 === substr_count( $html, '<span lang="it">Riga italiana</span>' ) && str_contains( $html, '<span class="screen-reader-text"> (modifica)</span></a>' ), 'italiano: titolo e link sotto hanno la lingua italiana, e il titolo dice che apre la modifica' );
$slide_en = $translate( $slide, [ 'post_title' => 'Internal slide' ] );
update_post_meta( $slide_en, FORESTAS_META_SLIDE_HEADING, 'Title on <b>the</b> site' );
$check( str_contains( $row( $slide_en ), 'Sul sito: «<span lang="en">Title on the site</span>»' ), 'slide inglese: il titolo sul sito ha la sua lingua' );
$check( ! str_contains( $row( $slide_en ), '(apre' ) && ! str_contains( $row( $slide_en ), '(modifica)' ), 'titolo senza link: non dice che apre qualcosa' );
$check( str_contains( $found['Modifica traduzione'] ?? '', 'language_code=en-us' ) && ! str_contains( $found['Modifica traduzione'] ?? '', 'post.php' ), '«Modifica traduzione» apre WPML' );
parse_str( (string) wp_parse_url( $found['Modifica traduzione'] ?? '', PHP_URL_QUERY ), $query );
parse_str( (string) wp_parse_url( $query['return_url'] ?? '', PHP_URL_QUERY ), $back );
$check( str_ends_with( (string) wp_parse_url( $query['return_url'] ?? '', PHP_URL_PATH ), '/wp-admin/index.php' ) && 'caffè & latte' === ( $back['forestas_search'] ?? '' ) && '20' === ( $back['forestas_shown'] ?? '' ), 'da WPML si torna alla ricerca: ' . ( $query['return_url'] ?? '' ) );
do_action( 'wpml_switch_language', 'en-us' );
$check( str_ends_with( (string) wp_parse_url( $links( $row( $it ) )['Vedi sul sito'] ?? '', PHP_URL_PATH ), '/riga-italiana-9264/' ) && ! str_contains( $links( $row( $it ) )['Vedi sul sito'] ?? '', '/en/' ), 'con il pannello in inglese l\'italiano apre la pagina italiana' );
do_action( 'wpml_switch_language', 'it' );
foreach ( [ 'post' => 'draft', 'slide' => 'publish' ] as $type => $status ) {
	$html = $row( $translate( $create( $type ), [ 'post_title' => 'No page', 'post_status' => $status ] ) );
	$check( str_contains( $html, 'No page' ) && [ 'Modifica traduzione' ] === array_keys( $links( $html ) ), "traduzione senza pagina online ({$type} {$status}): solo «Modifica traduzione»" );
}
$home_en = (int) apply_filters( 'wpml_object_id', forestas_home_main_id(), 'page', false, 'en-us' );
$check( str_contains( $links( $row( $home_en ) )[ get_post( $home_en )->post_title ] ?? '', "post.php?post={$home_en}&action=edit" ) && ! isset( $links( $row( $home_en ) )['Modifica traduzione'] ), 'la Home inglese si apre in WordPress' );

$gone = $create( 'evento', [ 'post_title' => 'Riga tolta' ] );
wp_trash_post( $gone );
$html = $row( $gone, 'modified' );
$check( str_contains( $html, 'Nel cestino' ) && str_contains( $html, ' (apre il cestino)</span></a>' ) && str_contains( $html, 'da prova9264anna' ) && str_contains( $links( $html )['Riga tolta'] ?? '', 'edit.php?post_status=trash&post_type=evento' ) && 1 === count( $links( $html ) ), 'cestino: scritta, chi l\'ha tolto e link al cestino' );
wp_trash_post( $en );
$check( str_contains( $links( $row( $en, 'modified' ) )['English row'] ?? '', 'lang=en-us' ), 'cestino di una traduzione: si apre nella sua lingua' );

$check( str_contains( $row( $news, 'modified' ), 'da prova9264anna' ) && ! str_contains( $row( $news ), 'prova9264anna' ) && ! str_contains( $row( $news, 'published' ), 'prova9264anna' ), 'il nome si legge solo in «Ultime modifiche»' );
$panel( false );
wp_update_post( [ 'ID' => $news, 'post_content' => 'DA SCRIPT' ] );
$check( ! str_contains( $row( $news, 'modified' ), 'prova9264anna' ), 'modificato da uno script: nessun nome' );
$panel( true );
$check( str_contains( $row( $news, 'published' ), 'Online dal ' . wp_date( 'j F Y' ) ), '«Ultimi pubblicati»: da quando è online' );
$_POST = [ 'post_ID' => (string) $news, 'forestas_revision_note' => 'Nota <script>alert(1)</script> & "basta"', FORESTAS_REVISION_NOTE_NONCE => wp_create_nonce( FORESTAS_REVISION_NOTE_NONCE ) ];
add_filter( 'sanitize_textarea_field', $raw_note = fn( $clean, $dirty ) => $dirty, 10, 2 ); // una nota scritta senza il controllo di WordPress
wp_update_post( [ 'ID' => $news, 'post_content' => 'CON NOTA', 'post_title' => wp_slash( 'Titolo <script>alert(1)</script> & <em>altro</em>' ) ] );
remove_filter( 'sanitize_textarea_field', $raw_note );
$_POST = [];
$html  = $row( $news, 'modified' );
$check( str_contains( $html, 'Nota &lt;script&gt;alert(1)&lt;/script&gt; &amp;' ) && ! str_contains( $html, '<script' ) && ! str_contains( $html, '<em>' ), 'titolo e nota non diventano codice' );
$check( ! str_contains( $row( $news ), 'Nota ' ), 'la nota si legge solo in «Ultime modifiche»' );

$check( '30 aprile 2026, 09:05' === forestas_dashboard_date( '2026-04-30 09:05:00' ) && '30 aprile 2026' === forestas_dashboard_date( '2026-04-30 00:00:00' ), 'le date importate non hanno un\'ora: non si scrive «00:00»' );

// Un contenuto aperto con «Aggiungi» e mai salvato finisce nel cestino quando si cancella l'account di chi l'ha aperto
$never_saved = $create( 'post', [ 'post_title' => 'Bozza automatica', 'post_status' => 'auto-draft' ] );
$trashed_now = $create( 'post', [ 'post_title' => 'Quokkacestinato' ] );
wp_trash_post( $never_saved );
wp_trash_post( $trashed_now );
$recent = forestas_dashboard_modified_ids( 50 );
$check( 'trash' === get_post_status( $never_saved ) && ! in_array( $never_saved, $recent, true ) && in_array( $trashed_now, $recent, true ), 'nel cestino: i contenuti veri sì, quelli mai salvati no' );

/*
 * «Come leggere questi elenchi»: le scritte e i link si prendono dalle righe vere, in ogni stato, quindi una scritta nuova che
 * l'aiuto non spiega fa fallire il test
 */
$online_en = $translate( $create( 'post' ), [ 'post_title' => 'Online row' ] );
$samples   = [ ...array_values( $labels ), $news, $slide, $slide_en, $it, $online_en, $home_en, $gone ];
$help      = function () use ( $samples ): array { // [ voci => spiegazioni, scritte e link delle righe che mancano ]
	preg_match( '#<details class="forestas-content-help">.*?</details>#s', forestas_content_activity_html(), $found );
	$html = $found[0] ?? '';
	preg_match_all( '#<dt>(.*?)</dt><dd>(.*?)</dd>#s', $html, $pairs );
	$missing = [];
	foreach ( $samples as $id ) {
		foreach ( [ 'modified', 'published' ] as $list ) {
			$line = forestas_dashboard_row( get_post( $id ), $list );
			preg_match_all( '#<span class="forestas-content-row__label">.*?</span>#', $line, $chips );
			preg_match_all( '#<a class="forestas-content-row__action"[^>]*>([^<]+)#', $line, $actions );
			$chips   = str_replace( ' ' . forestas_dashboard_date( get_post( $id )->post_date ), '…', $chips[0] );
			$missing = [ ...$missing, ...array_filter( [ ...$chips, ...$actions[1] ], fn( $text ) => ! str_contains( $html, $text ) ) ];
		}
	}
	return [ array_combine( array_map( 'wp_strip_all_tags', $pairs[1] ), array_map( 'html_entity_decode', $pairs[2] ) ), array_unique( array_map( 'wp_strip_all_tags', $missing ) ), $html ];
};
[ $terms, $missing, $html ] = $help();
$check( str_contains( $html, '<summary>Come leggere questi elenchi</summary>' ) && ! str_contains( $html, '<details open' ), 'l\'aiuto c\'è, ed è chiuso finché non lo si apre' );
$check( [] === $missing, 'l\'aiuto spiega tutte le scritte e i link delle righe, mancano: ' . implode( ', ', $missing ) );
foreach ( [
	'Ultime modifiche'                                      => 'il cestino',
	'Ultimi pubblicati'                                     => '«In programma»',
	'Il titolo'                                             => '«Inglese»',
	'Inglese'                                               => '«Modifica traduzione»',
	'Bozza In attesa di revisione Programmato per il… Privato' => 'e senza «Nel cestino», è online',
	'Nel cestino'                                           => '«Tolto il…»',
	'Vedi sul sito'                                         => 'nelle slide',
	'Modificato il… da…'                                    => 'solo in «Ultime modifiche»',
	'Online dal…'                                           => 'versione italiana',
	'La nota, con la riga grigia a sinistra'                => 'solo in «Ultime modifiche»',
	'Sul sito: «…»'                                         => 'titolo della slide',
] as $term => $text ) {
	$check( str_contains( $terms[ $term ] ?? '', $text ), "l'aiuto, alla voce «{$term}», dice «{$text}»" );
}
$check( str_contains( $html, '«Cerca nei contenuti»' ), 'l\'aiuto vale anche per la ricerca' );
$english = $create_user( 'prova9264english', 'editor', 'en_US' );
$italian = get_current_user_id();
wp_set_current_user( $english );
[ $terms, $missing, $html ] = $help();
$check( 11 === count( $terms ) && [] === $missing, 'pannello in inglese: l\'aiuto spiega tutte le scritte e i link, mancano: ' . implode( ', ', $missing ) );
$check( str_contains( $terms['Changed on… by…'] ?? '', 'only in “Latest changes”' ) && str_contains( $terms['Online since…'] ?? '', 'Italian version' ), 'pannello in inglese: l\'aiuto dice le stesse cose' );
wp_set_current_user( $italian );

/*
 * Elenchi con «Mostra altri»
 */
$rows = fn( array $list ): int => substr_count( $list['html'], '<li class="forestas-content-row' );
$many = [];
for ( $i = 0; $i < 55; $i++ ) {
	$many[] = $create( 'post', [ 'post_title' => "Quokkamolti {$i}" ] );
}
foreach ( [ 0 => 10, 10 => 10, 14 => 20, 20 => 20, 50 => 50, 5000 => 50, -3 => 10 ] as $asked => $expected ) {
	$list = forestas_dashboard_list( 'search', $asked, 'quokkamolti' );
	$check( $expected === $rows( $list ), "chieste {$asked} righe: {$expected}" );
}
$check( str_contains( forestas_dashboard_list( 'search', 40, 'quokkamolti' )['html'], 'Mostra altri' ), 'a 40 righe c\'è ancora «Mostra altri»' );
foreach ( [ 'search' => 'contenuti trovati', 'modified' => 'contenuti modificati', 'published' => 'contenuti pubblicati' ] as $name => $what ) {
	$html = forestas_dashboard_list( $name, 10, 'quokkamolti' )['html'];
	$check( str_contains( $html, '>Mostra altri<span class="screen-reader-text"> ' . $what . '</span></button>' ), "«Mostra altri» dice di quale elenco ({$name})" );
	$check( str_contains( $html, '<ul class="forestas-content-rows" role="list">' ), "elenco letto come elenco anche da Safari ({$name})" );
}
$last = forestas_dashboard_list( 'search', 50, 'quokkamolti' );
$check( ! str_contains( $last['html'], 'Mostra altri' ) && str_contains( $last['html'], 'Sono i primi 50: aggiungi una parola per trovare gli altri' ), 'a 50 righe la scritta al posto del pulsante' );
$check( '55 contenuti trovati' === $last['message'], 'quanti contenuti ha trovato' );
foreach ( [ 'modified', 'published' ] as $list ) {
	$first = forestas_dashboard_list( $list, 10 );
	$check( ( 'published' === $list ? 15 : 10 ) === $rows( $first ) && str_contains( $first['html'], 'Mostra altri' ), "{$list}: 10 righe, oltre ai programmati, e «Mostra altri»" );
	$last = forestas_dashboard_list( $list, 5000 )['html'];
	$check( ! str_contains( $last, 'Mostra altri' ) && str_contains( $last, 'Per i contenuti più vecchi usa la ricerca' ), "{$list}: a 50 righe la scritta" );
}
foreach ( array_slice( $many, 0, 50 ) as $id ) {
	wp_delete_post( $id, true );
}
$few = forestas_dashboard_list( 'search', 10, 'quokkamolti' );
$check( 5 === $rows( $few ) && ! str_contains( $few['html'], 'Mostra altri' ) && ! str_contains( $few['html'], 'Sono i primi' ), 'pochi risultati: né pulsante né scritta' );
$check( '1 contenuto trovato' === forestas_dashboard_list( 'search', 10, 'quokkamolti 54' )['message'], 'un contenuto, al singolare' );
$check( 'Nessun contenuto con queste parole' === forestas_dashboard_list( 'search', 10, 'quokkaniente' )['message'] && '' === forestas_dashboard_list( 'search', 10, 'quokkaniente' )['html'], 'niente trovato' );
foreach ( [ '', 'a', '  à ', '"a"', '.-', '%' ] as $text ) {
	$check( 'Scrivi almeno due lettere' === forestas_dashboard_list( 'search', 10, $text )['message'] && '' === forestas_dashboard_list( 'search', 10, $text )['html'], "troppo corto: «{$text}»" );
}
$online = forestas_dashboard_list( 'published', 10 );
$check( str_contains( $online['html'], 'In programma' ) && 15 === $rows( $online ) && strpos( $online['html'], 'Fra 1 giorni' ) < strpos( $online['html'], 'Online dal' ), 'i prossimi cinque programmati in cima, oltre alle 10 righe' );
foreach ( [ ...$scheduled, $future_post ] as $id ) {
	wp_delete_post( $id, true );
}
$check( ! str_contains( forestas_dashboard_list( 'published', 10 )['html'], 'In programma' ), 'senza programmati niente titolo' );

/*
 * Risposta del server
 */
$ask = fn( array $request ): array|int => forestas_dashboard_respond( $request + [ 'nonce' => wp_create_nonce( FORESTAS_DASHBOARD_NONCE ), 'list' => 'modified', 'shown' => '10', 'text' => '' ] );
$check( is_array( $ask( [] ) ) && is_array( $ask( [ 'list' => 'search', 'text' => 'sentiero' ] ) ), 'un redattore ha la risposta' );
$check( [ 'html', 'message' ] === array_keys( $ask( [] ) ), 'la risposta porta solo ciò che la pagina legge' );
$check( 50 === $rows( $ask( [ 'shown' => '99999' ] ) ), 'il limite vale anche per una richiesta forzata' );
$create( 'post', [ 'post_title' => "L'àncora quokkabarre" ] );
$check( 1 === $rows( $ask( [ 'list' => 'search', 'text' => wp_slash( "L'àncora quokkabarre" ) ] ) ), 'apostrofi senza barre' );
$check( 403 === $ask( [ 'nonce' => 'scaduto' ] ), 'nonce scaduto: 403' );
$check( 400 === $ask( [ 'list' => 'altro' ] ) && 400 === $ask( [ 'list' => 'scheduled' ] ) && 400 === $ask( [ 'text' => [ 'a' ] ] ), 'richiesta strana: 400' );
foreach ( [ 'author', 'subscriber' ] as $role ) {
	wp_set_current_user( $create_user( "prova9264{$role}", $role ) );
	$check( 403 === $ask( [] ), "{$role}: 403" );
}
wp_set_current_user( 0 );
$check( 403 === $ask( [] ), 'senza accesso: 403' );

/*
 * Riquadri
 */
$boxes = function ( int $user ): array {
	global $wp_meta_boxes;
	wp_set_current_user( $user );
	set_current_screen( 'dashboard' );
	$wp_meta_boxes = []; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- la bacheca si ricostruisce da capo
	wp_dashboard_setup();
	return $wp_meta_boxes['dashboard'] ?? [];
};
$printed = function ( int $user, string $column ) use ( $boxes ): array {
	$boxes( $user );
	ob_start();
	do_meta_boxes( 'dashboard', $column, null );
	preg_match_all( '/<div id="([^"]+)" class="postbox/', (string) ob_get_clean(), $found );
	return $found[1];
};
$admin = $create_user( 'prova9264admin', 'administrator' );
foreach ( [ $editor, $admin ] as $user ) {
	$check( [ FORESTAS_CONTENT_SEARCH_BOX, FORESTAS_SITE_STATS_BOX ] === array_slice( $printed( $user, 'normal' ), 0, 2 ), 'ricerca in cima, statistiche sotto: ' . implode( ', ', $printed( $user, 'normal' ) ) );
	$check( FORESTAS_CONTENT_ACTIVITY_BOX === ( $printed( $user, 'side' )[0] ?? '' ), '«Ultime attività» in cima alla colonna accanto: ' . implode( ', ', $printed( $user, 'side' ) ) );
}
update_user_option( $editor, 'meta-box-order_dashboard', [ 'normal' => 'dashboard_activity,dashboard_right_now,forestas_site_stats', 'side' => 'dashboard_quick_press', 'column3' => '', 'column4' => '' ], true );
$check( FORESTAS_CONTENT_SEARCH_BOX === $printed( $editor, 'normal' )[0] && FORESTAS_CONTENT_ACTIVITY_BOX === $printed( $editor, 'side' )[0], 'in cima anche per chi ha già riordinato la bacheca' );
$check( ! in_array( 'dashboard_activity', $printed( $editor, 'normal' ), true ), '«Attività» non torna con un ordine salvato' );
foreach ( [ 'prova9264author', 'prova9264subscriber' ] as $login ) {
	$json = (string) wp_json_encode( $boxes( get_user_by( 'login', $login )->ID ) );
	$check( ! str_contains( $json, FORESTAS_CONTENT_SEARCH_BOX ) && ! str_contains( $json, FORESTAS_CONTENT_ACTIVITY_BOX ), "{$login}: niente riquadri" );
}
foreach ( [ $editor, $admin, get_user_by( 'login', 'prova9264author' )->ID ] as $user ) {
	$check( ! in_array( 'dashboard_activity', $printed( $user, 'normal' ), true ), 'il riquadro «Attività» non c\'è più' );
}
$box = function ( string $id, string $column, array $get = [] ) use ( $boxes, $editor ): string {
	$_GET = $get;
	$box  = $boxes( $editor )[ $column ]['high'][ $id ];
	ob_start();
	call_user_func( $box['callback'], null, $box );
	$_GET = [];
	return (string) ob_get_clean();
};
$empty = $box( FORESTAS_CONTENT_SEARCH_BOX, 'normal' );
$check( str_contains( $empty, 'name="forestas_search"' ) && 1 === preg_match( '#<label for="([^"]+)"#', $empty, $label ) && str_contains( $empty, 'id="' . $label[1] . '"' ) && ! str_contains( $empty, 'almeno due lettere' ), 'campo vuoto con la sua etichetta, nessun messaggio' );
$again = $box( FORESTAS_CONTENT_SEARCH_BOX, 'normal', [ 'forestas_search' => wp_slash( 'quokkamolti "><b>' ) ] );
$check( str_contains( $again, 'value="quokkamolti &quot;&gt;&lt;b&gt;"' ) && ! str_contains( $again, '"><b>' ), 'il testo cercato resta nel campo, come testo' );
$again = $box( FORESTAS_CONTENT_SEARCH_BOX, 'normal', [ 'forestas_search' => 'quokkamolti' ] );
$check( str_contains( $again, '5 contenuti trovati' ) && str_contains( $again, 'Quokkamolti 54' ), 'tornando alla bacheca con la parola nell\'indirizzo ci sono i risultati' );
$check( str_contains( $box( FORESTAS_CONTENT_SEARCH_BOX, 'normal', [ 'forestas_search' => [ 'a' ] ] ), 'name="forestas_search" value=""' ), 'indirizzo strano: campo vuoto' );
$tabs = $box( FORESTAS_CONTENT_ACTIVITY_BOX, 'side' );
$check( 2 === substr_count( $tabs, 'role="tab"' ) && 2 === substr_count( $tabs, 'role="tabpanel"' ) && 10 === substr_count( $tabs, '<li class="forestas-content-row' ), 'due schede, caricata solo la prima' );

// Pannello in inglese
wp_set_current_user( $english );
// I mesi del pannello inglese, come li carica WordPress a chi lo usa così: il sito resta in italiano
$site_locale                       = $GLOBALS['wp_locale'];
$GLOBALS['wp_locale']              = clone $site_locale;
$GLOBALS['wp_locale']->month['04'] = $GLOBALS['wp_locale']->month_genitive['04'] = 'April';
$english_date                      = forestas_dashboard_date( '2026-04-30 09:05:00' );
$GLOBALS['wp_locale']              = $site_locale;
$check( 'April 30, 2026, 09:05' === $english_date, 'i mesi inglesi hanno la maiuscola: ' . $english_date );
$check( str_contains( $row( $news ), 'View on site' ) && '5 items found' === forestas_dashboard_list( 'search', 10, 'quokkamolti' )['message'], 'testi in inglese per chi ha il pannello in inglese' );
$check( str_contains( $row( $it ), '<span lang="it">Riga italiana</span><span class="screen-reader-text"> (edit)</span></a>' ), 'pannello in inglese: il titolo italiano resta italiano per gli screen reader' );
$check( str_contains( $row( $untitled ), '<span class="screen-reader-text"> (edit)</span>' ) && str_contains( $row( $untitled ), '(no title)' ) && ! str_contains( $row( $untitled ), ' lang="' ), 'pannello in inglese: «(no title)» non è italiano' );

$cleanup();
if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

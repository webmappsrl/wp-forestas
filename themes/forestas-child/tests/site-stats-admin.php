<?php
/**
 * Test (oc:9232): riquadro «Statistiche del sito» della bacheca. Lo vedono editor e amministratori, per primo; in produzione
 * mostra i widget di Web Analytics Italia per il mese scorso e per quello in corso, altrove o senza il numero solo una
 * scritta; numero del sito e interruttore arrivano dall'ambiente.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/site-stats-admin.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette com'erano variabile, lingua e utente e cancella gli utenti di prova.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128): il test crea utenti, quindi sui server non parte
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

if ( ! function_exists( 'forestas_site_stats_html' ) ) {
	echo "FAIL: funzioni delle statistiche non trovate\n";
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/dashboard.php';

$saved_id       = getenv( 'WAI_SITE_ID' );
$saved_switch   = getenv( 'WAI_STATS_BOX' );
$saved_user     = get_current_user_id();
$saved_language = apply_filters( 'wpml_current_language', null );
$users          = [];
$cleanup        = function () use ( $saved_id, $saved_switch, $saved_user, $saved_language, &$users ) {
	putenv( false === $saved_id ? 'WAI_SITE_ID' : 'WAI_SITE_ID=' . $saved_id );
	putenv( false === $saved_switch ? 'WAI_STATS_BOX' : 'WAI_STATS_BOX=' . $saved_switch );
	do_action( 'wpml_switch_language', $saved_language );
	wp_set_current_user( $saved_user );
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

$create_user = function ( string $role, string $locale ) use ( &$users ): int {
	$id = wp_insert_user(
		[
			'user_login' => 'prova-9232-' . $role . '-' . strtolower( $locale ),
			'user_pass'  => wp_generate_password(),
			'user_email' => 'prova-9232-' . $role . '-' . strtolower( $locale ) . '@example.test',
			'role'       => $role,
			'locale'     => $locale,
		]
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$users[] = $id;
	return $id;
};

// Mesi giusti anche a fine mese e a Capodanno
foreach ( [
	'2026-12-26' => [ '2026-11-01', '2026-12-01' ],
	'2026-12-31' => [ '2026-11-01', '2026-12-01' ],
	'2027-01-01' => [ '2026-12-01', '2027-01-01' ],
	'2027-03-31' => [ '2027-02-01', '2027-03-01' ],
] as $day => [ $last, $current ] ) {
	$check( [ 'last' => $last, 'current' => $current ] === forestas_site_stats_months( new DateTimeImmutable( $day ) ), 'mesi del ' . $day );
}

// Cosa mostra il riquadro, secondo dominio e numero
$check( 'ready' === forestas_site_stats_status( 'https://www.sardegnasentieri.it/en/', '12345' ), 'produzione con il numero' );
$check( 'ready' === forestas_site_stats_status( 'https://WWW.SardegnaSentieri.it', '12345' ), 'dominio con le maiuscole' );
$check( 'not-configured' === forestas_site_stats_status( 'https://www.sardegnasentieri.it', '' ), 'produzione senza numero' );
foreach ( [ 'https://sardegnasentieri.it', 'https://www.sardegnasentieri.it:8443', 'https://wp.example.test', 'http://localhost:8090', 'https://www.sardegnasentieri.it.example.test', '' ] as $url ) {
	$check( 'elsewhere' === forestas_site_stats_status( $url, '12345' ), 'non è la produzione: ' . $url );
}

// Il numero arriva solo dall'ambiente
foreach ( [ [ '12345', '12345' ], [ ' 12345 ', '12345' ], [ '12a45', '' ], [ '-1', '' ], [ '0', '' ], [ '', '' ] ] as [ $value, $expected ] ) {
	putenv( 'WAI_SITE_ID=' . $value );
	$check( $expected === forestas_site_stats_site_id(), 'numero letto da «' . $value . '»' );
}
putenv( 'WAI_SITE_ID' );
$check( '' === forestas_site_stats_site_id(), 'numero assente' );

// Chi vede il riquadro, e dove
$boxes = function ( int $user ): array {
	global $wp_meta_boxes;
	wp_set_current_user( $user );
	set_current_screen( 'dashboard' );
	$wp_meta_boxes = []; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- la bacheca si ricostruisce da capo
	wp_dashboard_setup();
	return $wp_meta_boxes['dashboard'] ?? [];
};
$editor = $create_user( 'editor', 'it_IT' );
$author = $create_user( 'author', 'it_IT' );
$check( [ FORESTAS_CONTENT_SEARCH_BOX, FORESTAS_SITE_STATS_BOX ] === array_slice( array_keys( array_filter( $boxes( $editor )['normal']['high'] ?? [] ) ), 0, 2 ), 'un editor vede il riquadro subito sotto la ricerca' ); // oc:9264
$check( isset( $boxes( $create_user( 'administrator', 'it_IT' ) )['normal']['high'][ FORESTAS_SITE_STATS_BOX ] ), 'un amministratore vede il riquadro' );
$check( ! str_contains( (string) wp_json_encode( $boxes( $author ) ), FORESTAS_SITE_STATS_BOX ), 'un autore non lo vede' );

// Il riquadro com'è registrato: titolo, e contenuto secondo il dominio del sito
$render = function ( string $home ) use ( $boxes, $editor ): string {
	$box    = $boxes( $editor )['normal']['high'][ FORESTAS_SITE_STATS_BOX ];
	$filter = fn() => $home;
	add_filter( 'home_url', $filter, 1000 );
	ob_start();
	call_user_func( $box['callback'], null, $box );
	remove_filter( 'home_url', $filter, 1000 );
	return (string) ob_get_clean();
};
putenv( 'WAI_SITE_ID=12345' );
$check( 'Statistiche del sito' === $boxes( $editor )['normal']['high'][ FORESTAS_SITE_STATS_BOX ]['title'], 'titolo del riquadro' );
$live = $render( 'https://www.sardegnasentieri.it' );
$check( 6 === substr_count( $live, '<iframe' ) && 6 === substr_count( $live, 'idSite=12345' ) && str_contains( $live, 'date=' . forestas_site_stats_months( current_datetime() )['last'] ), 'riquadro in produzione: sei widget col numero dell\'ambiente e il mese di oggi' );
$check( ! str_contains( $render( 'https://wp.example.test' ), '<iframe' ) && str_contains( $render( 'https://wp.example.test' ), 'solo su www.sardegnasentieri.it' ), 'riquadro fuori produzione: solo la scritta' );
putenv( 'WAI_SITE_ID' );
$check( str_contains( $render( 'https://www.sardegnasentieri.it' ), 'non sono ancora configurate' ), 'riquadro in produzione senza numero' );

// Subito sotto la ricerca anche per chi ha già riordinato la bacheca
update_user_option( $editor, 'meta-box-order_dashboard', [ 'normal' => 'dashboard_right_now', 'side' => '', 'column3' => '', 'column4' => '' ], true );
$boxes( $editor );
ob_start();
do_meta_boxes( 'dashboard', 'normal', null );
preg_match_all( '/<div id="([^"]+)" class="postbox/', (string) ob_get_clean(), $printed );
$check( [ FORESTAS_CONTENT_SEARCH_BOX, FORESTAS_SITE_STATS_BOX, 'dashboard_right_now' ] === array_slice( $printed[1], 0, 3 ), 'sotto la ricerca anche con un ordine salvato: ' . implode( ', ', $printed[1] ) );

// JS e CSS solo nella bacheca, e solo per chi vede il riquadro
$enqueued = function ( int $user, string $hook ): bool {
	wp_set_current_user( $user );
	wp_dequeue_script( 'forestas-site-stats' );
	wp_dequeue_style( 'forestas-site-stats' );
	do_action( 'admin_enqueue_scripts', $hook );
	return wp_script_is( 'forestas-site-stats' ) && wp_style_is( 'forestas-site-stats' );
};
$check( $enqueued( $editor, 'index.php' ) && ! $enqueued( $editor, 'edit.php' ) && ! $enqueued( $author, 'index.php' ), 'JS e CSS solo nella bacheca' );
foreach ( [ 'forestas-site-stats', 'forestas-dashboard-content' ] as $style ) {
	$check( in_array( 'forestas-dashboard-choices', wp_styles()->registered[ $style ]->deps ?? [], true ), "{$style}: porta con sé lo stile dei pulsanti" );
}

// Interruttore nell'ambiente: si vede se non si dice altro, con «off» sparisce per tutti
foreach ( [ 'off', ' OFF ', '0', 'false', 'no' ] as $value ) {
	putenv( 'WAI_STATS_BOX=' . $value );
	$check( ! str_contains( (string) wp_json_encode( $boxes( $editor ) ), FORESTAS_SITE_STATS_BOX ) && ! $enqueued( $editor, 'index.php' ), 'riquadro tolto con WAI_STATS_BOX=«' . $value . '»' );
}
foreach ( [ 'WAI_STATS_BOX=', 'WAI_STATS_BOX=on', 'WAI_STATS_BOX' ] as $setting ) {
	putenv( $setting );
	$check( str_contains( (string) wp_json_encode( $boxes( $editor ) ), FORESTAS_SITE_STATS_BOX ) && $enqueued( $editor, 'index.php' ), 'riquadro visibile con ' . $setting );
}

// Il riquadro pronto
$today = new DateTimeImmutable( '2026-12-26' );
$query = function ( string $html, string $path ): DOMNodeList {
	$document = new DOMDocument();
	$document->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR );
	return ( new DOMXPath( $document ) )->query( $path );
};
wp_set_current_user( $editor );
$html = forestas_site_stats_html( 'ready', '12345', $today );
$check( 2 === $query( $html, '//div[@data-panel]' )->length && 3 === $query( $html, '//div[@data-panel="last"]//iframe' )->length && 3 === $query( $html, '//div[@data-panel="current"]//iframe' )->length, 'sei widget, tre per mese' );
$check(
	1 === $query( $html, '//div[@data-panel="current"][@hidden]' )->length && 0 === $query( $html, '//div[@data-panel="last"][@hidden]' )->length
	&& 1 === $query( $html, '//div[@class="forestas-dashboard-choices"]/button[@data-month="last"][@aria-pressed="true"]' )->length && 1 === $query( $html, '//button[@data-month="current"][@aria-pressed="false"]' )->length,
	'si apre su «Mese scorso»'
);
$expected = [
	'last'    => [ '2026-11-01', 'mese scorso' ],
	'current' => [ '2026-12-01', 'mese in corso' ],
];
$widgets  = [
	'summary' => [ 'Riepilogo visite', 'VisitsSummary', 'get' ],
	'trend'   => [ 'Andamento degli ultimi 6 mesi', 'VisitsSummary', 'getEvolutionGraph' ],
	'pages'   => [ 'Pagine più viste', 'Actions', 'getPageUrls' ],
];
foreach ( $expected as $panel => [ $date, $label ] ) {
	foreach ( $widgets as $widget => [ $title, $module, $action ] ) {
		$base  = '//div[@data-panel="' . $panel . '"]//*[contains(@class,"forestas-site-stats__widget--' . $widget . '")]';
		$frame = $query( $html, $base . '//iframe' )->item( 0 );
		$check( $title === trim( (string) $query( $html, $base . '//h3' )->item( 0 )?->textContent ), 'titolo del widget: ' . $title );
		if ( ! $frame instanceof DOMElement ) {
			$check( false, 'manca il widget ' . $panel . '/' . $widget );
			continue;
		}
		$url = wp_parse_url( $frame->getAttribute( 'src' ) );
		wp_parse_str( $url['query'] ?? '', $args );
		$check( $title . ', ' . $label === $frame->getAttribute( 'title' ), 'ogni iframe ha un titolo con il mese: ' . $frame->getAttribute( 'title' ) );
		$check( 'api.webanalytics.italia.it' === $url['host'] && $module === $args['moduleToWidgetize'] && $action === $args['actionToWidgetize'], 'widget di WAI: ' . $widget );
		$check( [ 'summary' => true, 'trend' => '6' === ( $args['evolution_month_last_n'] ?? '' ), 'pages' => '5' === ( $args['filter_limit'] ?? '' ) ][ $widget ], 'sei mesi nel grafico, cinque pagine: ' . $widget );
		$check( '12345' === $args['idSite'] && 'month' === $args['period'] && 'it' === $args['language'], 'numero, periodo e lingua: ' . $widget );
		$check( $date === $args['date'], 'il grafico finisce con il mese del pannello, come gli altri: ' . $panel . '/' . $widget );
		$check( 'lazy' === $frame->getAttribute( 'loading' ) && 'strict-origin-when-cross-origin' === $frame->getAttribute( 'referrerpolicy' ), 'caricamento e dominio mandato: ' . $widget );
	}
}
$note = 'Il mese non è ancora finito: il confronto con quello precedente non è indicativo.';
$check( 1 === substr_count( $html, $note ) && str_contains( $query( $html, '//div[@data-panel="current"]' )->item( 0 )->textContent, $note ), 'la nota sta solo nel mese in corso' );
$note_id = $query( $html, '//button[@data-month="current"]' )->item( 0 )->getAttribute( 'aria-describedby' );
$check( '' !== $note_id && $note === trim( (string) $query( $html, '//*[@id="' . $note_id . '"]' )->item( 0 )?->textContent ), 'il pulsante del mese in corso porta alla nota' );
$check( 1 === $query( $html, '//a[@href="https://webanalytics.italia.it/"][@target="_blank"]' )->length, 'link a WAI sotto i widget' );

// Fuori produzione e senza numero: solo la scritta
foreach ( [ 'elsewhere' => 'Le statistiche si vedono solo su www.sardegnasentieri.it', 'not-configured' => 'Le statistiche non sono ancora configurate' ] as $status => $text ) {
	$message = forestas_site_stats_html( $status, '12345', $today );
	$check( $text === trim( wp_strip_all_tags( $message ) ) && ! str_contains( $message, '<iframe' ) && ! str_contains( $message, '<button' ) && ! str_contains( $message, '12345' ), 'nessun iframe e nessun pulsante: ' . $status );
}

// La lingua è quella dell'utente, non quella del filtro di WPML
do_action( 'wpml_switch_language', 'all' );
$check( str_contains( forestas_site_stats_html( 'ready', '12345', $today ), 'Mese scorso' ), 'italiano con WPML su tutte le lingue' );
$check( 'Statistiche del sito' === $boxes( $editor )['normal']['high'][ FORESTAS_SITE_STATS_BOX ]['title'], 'titolo in italiano con WPML su tutte le lingue' );
do_action( 'wpml_switch_language', $saved_language );
wp_set_current_user( $create_user( 'editor', 'en_US' ) );
$english = forestas_site_stats_html( 'ready', '12345', $today );
$check( str_contains( $english, 'Last month' ) && str_contains( $english, 'language=en' ) && ! str_contains( $english, 'language=it' ), 'inglese per un utente en_US' );
$check( 'Statistics are only shown on www.sardegnasentieri.it' === trim( wp_strip_all_tags( forestas_site_stats_html( 'elsewhere', '', $today ) ) ), 'scritta in inglese' );

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

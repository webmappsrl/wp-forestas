<?php
/**
 * Test (oc:9152): commenti, portfolio e testimonianze spenti, per tutti.
 * - nessun tipo di contenuto supporta commenti e trackback; commenti e ping chiusi anche su un contenuto che li ha
 *   aperti nel database;
 * - la voce «Commenti» sparisce dal menu della bacheca e l'icona dei commenti dalla barra in alto, anche per
 *   l'amministratore;
 * - Portfolio e Testimonianze di Impreza spenti (`enable_portfolio`, `enable_testimonials` a 0 in config/impreza.json,
 *   applicato al sito locale): i due tipi di contenuto non esistono.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/comments.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Non scrive nel database.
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

foreach ( [ 'forestas_disable_comments', 'forestas_hide_comments_menu', 'forestas_hide_comments_admin_bar' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

// 1. Nessun tipo con commenti o trackback
$with_comments = array_values( array_filter( get_post_types(), fn( $type ) => post_type_supports( $type, 'comments' ) || post_type_supports( $type, 'trackbacks' ) ) );
$check( [] === $with_comments, 'nessun tipo con commenti o trackback (' . implode( ', ', $with_comments ) . ')' );

// 2. Chiusi anche dove il database li ha aperti
$open = new WP_Post( (object) [ 'ID' => 0, 'post_type' => 'post', 'comment_status' => 'open', 'ping_status' => 'open', 'filter' => 'raw' ] );
$check( false === comments_open( $open ), 'commenti chiusi su un articolo con i commenti aperti nel database' );
$check( false === pings_open( $open ), 'ping chiusi su un articolo con i ping aperti nel database' );

// 3. Voce del menu e icona della barra, anche per l'amministratore
$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
$GLOBALS['menu'] = [
	2  => [ 'Bacheca', 'read', 'index.php' ],
	25 => [ 'Commenti', 'moderate_comments', 'edit-comments.php' ],
];
forestas_hide_comments_menu();
$check( [ 'index.php' ] === array_values( array_map( fn( $item ) => $item[2], $GLOBALS['menu'] ) ), 'amministratore: niente «Commenti» nel menu' );
$check( has_action( 'admin_menu', 'forestas_hide_comments_menu' ) > 0, 'menu: agganciata ad admin_menu' );
$bar = new WP_Admin_Bar();
$bar->add_node( [ 'id' => 'comments', 'title' => 'Commenti' ] );
$bar->add_node( [ 'id' => 'new-content', 'title' => 'Nuovo' ] );
forestas_hide_comments_admin_bar( $bar );
$check( null === $bar->get_node( 'comments' ) && null !== $bar->get_node( 'new-content' ), 'barra in alto: niente icona dei commenti' );
$check( has_action( 'admin_bar_menu', 'forestas_hide_comments_admin_bar' ) > 60, 'barra: agganciata dopo l\'icona dei commenti (60)' );
wp_set_current_user( 0 );

// 4. Portfolio e Testimonianze di Impreza spenti
$check( ! post_type_exists( 'us_portfolio' ) && ! post_type_exists( 'us_testimonial' ), 'niente Portfolio né Testimonianze (config/impreza.json applicato in locale?)' );

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

<?php
/**
 * Test (oc:9232): robots.txt chiede ai bot di non aprire le liste filtrate, qualunque filtro abbiano e con tutti e due i nomi
 * (FORESTAS_FILTER_PARAMS, oc:9239), e lascia aperte le liste senza filtri e il resto del sito (inc/griglie.php).
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/filters-robots.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Solo nel container locale (oc:9128), come gli altri test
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

// Il robots.txt com'è servito in produzione: WordPress aggiunge la Sitemap con priorità 0. In locale non lo fa, perché il sito
// non è aperto ai motori di ricerca, quindi si aggiunge qui
if ( false === has_filter( 'robots_txt', [ wp_sitemaps_get_server(), 'add_robots' ] ) || ! get_option( 'blog_public' ) ) {
	add_filter( 'robots_txt', fn( $output ) => $output . "\nSitemap: https://site.test/wp-sitemap.xml\n", 0 );
}
$robots = (string) apply_filters( 'robots_txt', "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n", true );
$check( str_contains( $robots, "Disallow: /wp-admin/\n" ) && str_contains( $robots, "Allow: /wp-admin/admin-ajax.php\n" ), 'le regole di WordPress restano' );

// Un gruppo finisce alla prima riga vuota o alla Sitemap: le regole stanno nel gruppo di tutti i bot
$group = preg_split( '/\n\s*\n|\nSitemap:/', $robots )[0];
$check( 1 === substr_count( $robots, "\nSitemap: " ), 'la Sitemap c\'è una volta sola' );
$check( str_starts_with( $group, 'User-agent: *' ) && 1 === substr_count( $robots, 'User-agent:' ), 'un gruppo solo, per tutti i bot' );
preg_match_all( '/^Disallow: (.+)$/m', $group, $rules );

// Un indirizzo è escluso se una regola ne descrive l'inizio; «*» vale qualunque testo (RFC 9309)
$is_blocked = function ( string $url ) use ( $rules ): bool {
	$path = (string) preg_replace( '#^https?://[^/]+#', '', $url );
	foreach ( $rules[1] as $rule ) {
		if ( preg_match( '#^' . str_replace( '\*', '.*', preg_quote( trim( $rule ), '#' ) ) . '#', $path ) ) {
			return true;
		}
	}
	return false;
};

// Ogni filtro delle pagine d'elenco, da solo e insieme ad altri parametri, in italiano e in inglese
$pages  = json_decode( (string) @file_get_contents( '/opt/wp-forestas/config/pagine.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
$fields = [];
$check( is_array( $pages ), 'config/pagine.json letto' );
$pages = (array) $pages;
array_walk_recursive(
	$pages,
	function ( $value, $key ) use ( &$fields ) {
		if ( 'campo' === $key ) {
			$fields[ $value ] = true;
		}
	}
);
$check( isset( $fields['tag'], $fields['tipologia'], $fields['anno'] ), 'i tre filtri di oggi sono in config/pagine.json' );
$fields = array_keys( $fields );
foreach ( [ '/tutte-le-news/', '/en/tutte-le-news/', '/tutti-i-da-sapere/', '/tutte-le-news/page/2/' ] as $list ) {
	$check( ! $is_blocked( $list ), 'lista senza filtri aperta ai bot: ' . $list );
	foreach ( $fields as $field ) {
		$check( [ [ 'campo' => $field ] ] === forestas_filtri_campi( [ 'filtri' => [ [ 'campo' => $field ] ] ] ), 'filtro usato dalle liste: ' . $field );
		foreach ( [ FORESTAS_FILTER_PARAMS[ $field ] ?? '', $field ] as $param ) {
			$check( $is_blocked( $list . '?' . $param . '=a,b' ), "lista filtrata chiusa ai bot: {$list}?{$param}=" );
			$check( $is_blocked( $list . '?q=neve&' . $param . '=a' ), "filtro dopo un altro parametro: {$list}?q=&{$param}=" );
		}
	}
}
foreach ( [ '/enti/', '/en/enti/' ] as $list ) {
	$check( ! $is_blocked( $list ), 'elenco degli enti senza filtri aperto ai bot: ' . $list );
	foreach ( [ 'entity-types', 'argomento' ] as $param ) {
		$check( $is_blocked( $list . '?' . $param . '=comune%2Cgal' ), "elenco degli enti filtrato chiuso ai bot: {$list}?{$param}=" );
		$check( $is_blocked( $list . '?q=parco&' . $param . '=comune' ), "filtro degli enti dopo un altro parametro: {$list}?q=&{$param}=" );
	}
}
foreach ( [ '/', '/enti/?q=parco', '/enti/comune-di-prova/', '/sentieri/?activity=mtb', '/mappa-interattiva/?track=12', '/tutte-le-news/?q=neve', '/cerca-nel-sito/?q=parco&entity-type=comune', '/avvisi/?ordine=vecchi', '/wp-content/uploads/tag=1.jpg', '/sentiero/anno-nuovo/' ] as $open ) {
	$check( ! $is_blocked( $open ), 'pagina aperta ai bot: ' . $open );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

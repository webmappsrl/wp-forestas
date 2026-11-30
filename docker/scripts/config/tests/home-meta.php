<?php
/**
 * Test (oc:9005): i contenuti della home restano fuori da config/. I meta `_forestas_home_*` della pagina Home li scrive
 * la redazione dal riquadro «Contenuti della home»: l'export li salta (WPF_META_ESCLUSI_POST, comune.php), quindi non
 * finiscono in config/post.json e `applica`, che scrive solo i meta presenti in config/, non li tocca. Gli altri meta si
 * esportano come prima.
 * Si lancia con: docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/home-meta.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/comune.php';

$failures = [];
$check    = function ( bool $ok, string $what ) use ( &$failures ) {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

foreach ( [ '_forestas_home_search_label', '_forestas_home_map_image', '_forestas_home_area_overlay' ] as $name ) {
	$check( 1 === preg_match( WPF_META_ESCLUSI_POST, $name ), "{$name} va escluso dall'export" );
}
foreach ( [ '_wp_page_template', 'forestas_home', '_us_og_image', '_forestas_slide_heading' ] as $name ) {
	$check( 0 === preg_match( WPF_META_ESCLUSI_POST, $name ), "{$name} si esporta come prima" );
}

if ( $failures ) {
	echo 'FAIL: ' . implode( "\nFAIL: ", $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

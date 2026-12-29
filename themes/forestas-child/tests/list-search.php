<?php
/**
 * Test (oc:9214): campo di ricerca sopra gli elenchi con i filtri (`?q=`), come quello della ricerca dei percorsi: cerca nei
 * contenuti dell'elenco, si combina con i filtri e ne cambia i numeri. Che le voci dei filtri tengano il testo lo prova
 * tests/js/filter-url.test.cjs (oc:9239). Sola lettura.
 * Uso: wp eval-file wp-content/themes/forestas-child/tests/list-search.php
 */

// Solo nel container locale (oc:9128): WMWP_LOCAL_TESTS=1 lo imposta solo `compose.local.yml` di wp-forestas
if ( '1' !== getenv( 'WMWP_LOCAL_TESTS' ) ) {
	echo "FAIL: test non lanciato, manca WMWP_LOCAL_TESTS=1: i test girano solo nel container locale\n";
	exit( 1 );
}

$failures = [];
$check    = function ( $ok, string $what ) use ( &$failures ): void {
	if ( ! $ok ) {
		$failures[] = $what;
	}
};
foreach ( [ 'forestas_list_search_text', 'forestas_list_search_form', 'forestas_search_query', 'forestas_text_matches' ] as $function ) {
	if ( ! function_exists( $function ) ) {
		echo "FAIL: {$function} non esiste\n";
		exit( 1 );
	}
}

$before = [ $_GET, $_SERVER['REQUEST_URI'] ?? null ]; // phpcs:ignore WordPress.Security.NonceVerification -- stato del test
$grids  = [
	'tutte-le-news' => forestas_page_grids( forestas_pagina_per_chiave( 'tutte-le-news' ) )[0],
	'eventi'        => forestas_page_grids( forestas_pagina_per_chiave( 'eventi' ) )[0],
	'da-sapere'     => forestas_da_sapere_archive_grid(),
];
$ids    = function ( array $grid, array $get ): array {
	$_GET = $get;
	return wp_list_pluck( forestas_griglia_query( [ 'quanti' => -1 ] + $grid )->posts, 'ID' );
};

try {
	// 1. Il testo dell'indirizzo: pulito, vuoto se non è un testo, con un limite
	foreach ( [ [ '  grotta ', 'grotta' ], [ [ 'x' ], '' ], [ "\u{00A0}", '' ], [ '<b>uno</b> due', 'uno due' ] ] as [ $raw, $expected ] ) {
		$_GET = [ 'q' => $raw ];
		$check( $expected === forestas_list_search_text(), 'testo ' . wp_json_encode( $raw ) . ': ' . wp_json_encode( forestas_list_search_text() ) );
	}
	$_GET = [ 'q' => str_repeat( 'a', 5000 ) ];
	$check( FORESTAS_ENTES_SEARCH_MAX === mb_strlen( forestas_list_search_text() ), 'testo lunghissimo: tagliato' );

	// 2. Ogni elenco: trova il contenuto dal titolo, nell'ordine dell'elenco, e i filtri contano solo i trovati
	foreach ( $grids as $name => $grid ) {
		$all   = $ids( $grid, [] );
		$words = preg_split( '/[^\p{L}]+/u', html_entity_decode( get_the_title( end( $all ) ), ENT_QUOTES, 'UTF-8' ) );
		usort( $words, fn( $a, $b ) => mb_strlen( $b ) <=> mb_strlen( $a ) );
		$word  = $words[0];
		$found = $ids( $grid, [ 'q' => mb_strtoupper( $word ) ] );
		$check( in_array( end( $all ), $found, true ) && count( $found ) < count( $all ), "{$name}: «{$word}» trova il suo contenuto e non tutti: " . count( $found ) . ' di ' . count( $all ) );
		$check( array_values( array_intersect( $all, $found ) ) === $found, "{$name}: i trovati restano nell'ordine dell'elenco" );
		$check( [] === $ids( $grid, [ 'q' => 'zzqx9214' ] ), "{$name}: un testo che non c'è non trova niente" );

		$_GET = [ 'q' => $word ];
		foreach ( forestas_filtri_conta( $grid, forestas_filtri_campi( $grid ), [] ) as $field => $rows ) {
			foreach ( array_slice( $rows, 0, 3, true ) as $value => $row ) {
				$both = $ids( $grid, [ 'q' => $word, FORESTAS_FILTER_PARAMS[ $field ] => (string) $value ] );
				$check( $row[1] === count( $both ) && ! array_diff( $both, $found ), "{$name}, «{$word}» con {$field}={$value}: numero e contenuti" );
			}
			$_GET = [ 'q' => $word ];
		}

		// Una griglia senza filtri (schede, «In evidenza») non ha il campo e non ascolta ?q=
		$plain = array_diff_key( $grid, [ 'filtri' => 1 ] );
		$check( $all === $ids( $plain, [ 'q' => 'zzqx9214' ] ), "{$name}: senza filtri il testo non conta" );
		$check( ! str_contains( forestas_griglia( $plain ), 'role="search"' ), "{$name}: senza filtri nessun campo" );
	}

	// 3. Il campo: valore già scritto, filtri scelti tenuti, prima pagina; con un testo le voci dei filtri ci sono ancora
	$grid                   = $grids['eventi'];
	$_GET                   = [];
	$tag                    = (string) array_key_first( forestas_filtri_conta( $grid, forestas_filtri_campi( $grid ), [] )['tag'] );
	$_GET                   = [ 'q' => 'a"b', 'tags' => $tag ];
	$_SERVER['REQUEST_URI'] = '/eventi/page/2/?q=a%22b&tags=' . $tag;
	$html                   = forestas_griglia( $grid, 2 );
	$check( 1 === substr_count( $html, 'role="search"' ), 'eventi: un campo di ricerca' );
	$check( str_contains( $html, 'action="/eventi/"' ), 'la ricerca torna alla prima pagina' );
	$check( str_contains( $html, 'name="q" value="a&quot;b"' ), 'il testo cercato resta nel campo, con l\'escape' );
	$check( str_contains( $html, '<input type="hidden" name="tags" value="' . $tag . '">' ), 'la ricerca tiene i filtri scelti' );
	$check( str_contains( $html, '<label class="wmwp-search__label" for="forestas-list-q">' ), 'il campo ha un\'etichetta visibile' );
	$_GET                   = [ 'q' => 'sentieri' ];
	$_SERVER['REQUEST_URI'] = '/tutti-i-da-sapere/?q=sentieri';
	$check( str_contains( forestas_griglia( $grids['da-sapere'], 2 ), '<button type="button" data-param="categories" data-value="' ), 'con un testo cercato ci sono le voci dei filtri' );

	// 4. Enti: ogni parola nel nome o nella descrizione, in qualunque lingua, senza distinguere maiuscole e accenti
	$entes = [
		[ 'slug' => 'a', 'type' => 'comune', 'name' => [ 'it' => 'Comune di Orgòsolo', 'en' => 'Municipality of Orgosolo' ], 'description' => null ],
		[ 'slug' => 'b', 'type' => 'comune', 'name' => [ 'it' => 'Comune di Nuoro' ], 'description' => [ 'it' => '<p>Vicino a <b>Orgosolo</b></p>' ] ],
		[ 'slug' => 'c', 'type' => 'ente-partner', 'name' => [ 'it' => 'CAI' ], 'description' => null ],
	];
	$slugs = fn( string $type, string $text ) => array_column( forestas_entes_listed( $entes, $type, $text ), 'slug' );
	$check( [ 'a', 'b' ] === $slugs( '', 'orgosolo' ), 'enti: nome e descrizione, senza accenti' );
	$check( [ 'a' ] === $slugs( '', 'municipality ORGÒSOLO' ), 'enti: tutte le parole, anche in inglese' );
	$check( [ 'c' ] === $slugs( 'ente-partner', 'cai' ) && [] === $slugs( 'comune', 'cai' ), 'enti: testo e argomento si combinano' );
	$check( [ 'a', 'b', 'c' ] === $slugs( '', '' ), 'enti: senza testo tutti' );
	$check( [] === $slugs( '', '<b>' ), 'enti: i tag HTML non si cercano' );
} finally {
	$_GET = $before[0];
	if ( null === $before[1] ) {
		unset( $_SERVER['REQUEST_URI'] );
	} else {
		$_SERVER['REQUEST_URI'] = $before[1];
	}
}

echo $failures ? 'FAIL: ' . implode( '; ', $failures ) . "\n" : "PASS\n";
exit( $failures ? 1 : 0 );

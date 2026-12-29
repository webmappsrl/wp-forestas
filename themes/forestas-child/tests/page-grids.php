<?php
/**
 * Test (oc:9214): forestas_page_grids(), la lettura unica delle griglie salvate nelle pagine. Gli elenchi paginati hanno
 * FORESTAS_ITEMS_PER_PAGE elementi per pagina qualunque numero ci sia nel meta (in produzione config/pagine.json non viene
 * scritto), i filtri si chiamano «Categoria» e «Tag» e «Tutte le news» ha anche «Categoria»; i numeri dei filtri contano
 * tutti i contenuti e non quelli della prima pagina.
 * Si lancia con: wp eval-file wp-content/themes/forestas-child/tests/page-grids.php
 * Stampa «PASS» o «FAIL: …» ed esce con 0 o 1. Rimette il meta che cambia.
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

if ( ! function_exists( 'forestas_page_grids' ) ) {
	echo "FAIL: forestas_page_grids non esiste\n";
	exit( 1 );
}

$page   = fn( string $key ): int => forestas_pagina_per_chiave( $key );
$titles = fn( array $grid, string $lang ): array => array_combine( array_column( $grid['filtri'], 'campo' ), array_map( fn( $f ) => $f['titolo'][ $lang ], $grid['filtri'] ) );

// 1. Elementi per pagina: 12 nelle griglie paginate, il loro numero nelle altre
$check( 12 === FORESTAS_ITEMS_PER_PAGE, 'FORESTAS_ITEMS_PER_PAGE è 12' );
foreach ( [ 'tutte-le-news' => 0, 'eventi' => 0, 'attivita-e-comunicazioni' => 1 ] as $key => $index ) {
	$grids = forestas_page_grids( $page( $key ) );
	$check( 12 === ( $grids[ $index ]['quanti'] ?? null ), "{$key}: 12 per pagina" );
}
$check( 4 === ( forestas_page_grids( $page( 'attivita-e-comunicazioni' ) )[0]['quanti'] ?? null ), 'attivita-e-comunicazioni: le news in evidenza restano 4' );
foreach ( [ FORESTAS_TIPOLOGIA_PER_PAGINA, FORESTAS_ENTES_PER_PAGE, FORESTAS_NOTICES_PER_PAGE ] as $number ) {
	$check( FORESTAS_ITEMS_PER_PAGE === $number, 'tipologie, enti e avvisi: 12 per pagina' );
}

// 2. Filtri: nomi e ordine
$news = forestas_page_grids( $page( 'tutte-le-news' ) )[0];
$check( [ 'tipologia' => 'Categoria', 'tag' => 'Tag', 'anno' => 'Anno' ] === $titles( $news, 'it' ), 'tutte-le-news: Categoria, Tag, Anno' );
$check( [ 'tipologia' => 'Category', 'tag' => 'Tag', 'anno' => 'Year' ] === $titles( $news, 'en' ), 'tutte-le-news in inglese: Category, Tag, Year' );
$check( [ 'tag' => 'Tag', 'anno' => 'Anno' ] === $titles( forestas_page_grids( $page( 'eventi' ) )[0], 'it' ), 'eventi: Tag, Anno' );
$check( [ 'tipologia' => 'Categoria', 'anno' => 'Anno' ] === $titles( forestas_page_grids( $page( 'attivita-e-comunicazioni' ) )[1], 'it' ), 'attivita-e-comunicazioni: Categoria, Anno' );

// 3. Il meta salvato non decide: un altro numero, nessun numero, il filtro «Categoria» già presente
$id    = $page( 'tutte-le-news' );
$saved = get_post_meta( $id, FORESTAS_META_GRIGLIA, true );
try {
	$grid = array_is_list( $saved ) ? $saved[0] : $saved;
	foreach ( [ 9, null ] as $number ) {
		update_post_meta( $id, FORESTAS_META_GRIGLIA, array_diff_key( $grid, [ 'quanti' => 1 ] ) + ( null === $number ? [] : [ 'quanti' => $number ] ) );
		$check( 12 === forestas_page_grids( $id )[0]['quanti'], 'meta con quanti ' . wp_json_encode( $number ) . ': 12 per pagina' );
	}
	update_post_meta( $id, FORESTAS_META_GRIGLIA, [ 'filtri' => array_merge( [ [ 'campo' => 'tipologia', 'titolo' => [ 'it' => 'Tipologia', 'en' => 'Type' ] ] ], $grid['filtri'] ) ] + $grid );
	$check( [ 'tipologia', 'tag', 'anno' ] === array_column( forestas_page_grids( $id )[0]['filtri'], 'campo' ), 'filtro «Categoria» già salvato: non si ripete' );
} finally {
	update_post_meta( $id, FORESTAS_META_GRIGLIA, $saved );
}

// 4. La prima pagina ha 12 news, i numeri del filtro «Anno» le contano tutte
$query = forestas_griglia_query( $news );
$count = forestas_filtri_conta( $news, forestas_filtri_campi( $news ), [] );
$check( 12 === count( $query->posts ), 'tutte-le-news: 12 news nella prima pagina' );
$check( $query->found_posts > 12 && array_sum( array_column( $count['anno'], 1 ) ) === $query->found_posts, 'filtro «Anno»: conta tutte le news, non le prime 12' );

// 5. Ogni voce del filtro «Categoria» filtra, e insieme contano tutte le news: «News» quelle senza un'altra categoria (oc:9212)
$with_type = $news;
foreach ( $count['tipologia'] as $slug => $row ) {
	$_GET   = [ FORESTAS_FILTER_PARAMS['tipologia'] => (string) $slug ];
	$chosen = forestas_filtri_scelti( $with_type )['tipologia'][0] ?? null;
	$check( $chosen instanceof WP_Term && $slug === $chosen->slug && $row[1] === forestas_griglia_query( $with_type )->found_posts, "filtro «Categoria», voce {$slug}: mostra i suoi {$row[1]} contenuti" );
}
$_GET = [];
$check( isset( $count['tipologia']['news'], $count['tipologia']['progetti'] ), 'filtro «Categoria»: voci news e progetti' );
$check( array_sum( array_column( $count['tipologia'], 1 ) ) >= $query->found_posts, 'filtro «Categoria»: ogni news sta in almeno una voce' );

// 5b. La voce scelta è la prima del suo gruppo, così non finisce sotto «Mostra di più»; le altre restano nel loro ordine
foreach ( [ 'tutte-le-news' => $news, 'Tutti i Da sapere' => forestas_da_sapere_archive_grid() ] as $name => $grid ) {
	$fields = forestas_filtri_campi( $grid );
	foreach ( forestas_filtri_conta( $grid, $fields, [] ) as $field => $rows ) {
		$keys   = array_map( 'strval', array_keys( $rows ) );
		$last   = end( $keys );
		$_GET   = [ FORESTAS_FILTER_PARAMS[ $field ] => $last ];
		$sorted = array_map( 'strval', array_keys( forestas_filtri_conta( $grid, $fields, forestas_filtri_scelti( $grid ) )[ $field ] ) );
		$check( count( $keys ) > 1 && [ $last, ...array_slice( $keys, 0, -1 ) ] === $sorted, "{$name}, filtro {$field}: la voce scelta ({$last}) è la prima" );
	}
}
$_GET = [];

// 5c. Più voci dello stesso gruppo si sommano, i gruppi si combinano, e i numeri dicono quanti contenuti si vedono
$ids = function ( array $grid, array $chosen ): array { // $chosen: campo → valori, come nel meta della pagina
	$_GET = array_combine( array_map( fn( $field ) => FORESTAS_FILTER_PARAMS[ $field ], array_keys( $chosen ) ), $chosen );
	$ids  = wp_list_pluck( forestas_griglia_query( [ 'quanti' => -1 ] + $grid )->posts, 'ID' );
	$_GET = [];
	sort( $ids );
	return $ids;
};
foreach ( [ 'Tutte le news' => $news, 'Eventi' => forestas_page_grids( $page( 'eventi' ) )[0], 'Tutti i Da sapere' => forestas_da_sapere_archive_grid() ] as $name => $grid ) {
	$fields = forestas_filtri_campi( $grid );
	$rows   = forestas_filtri_conta( $grid, $fields, [] );
	foreach ( $rows as $field => $values ) {
		[ $a, $b ] = array_map( 'strval', array_slice( array_keys( $values ), 0, 2 ) );
		$union     = array_values( array_unique( array_merge( $ids( $grid, [ $field => $a ] ), $ids( $grid, [ $field => $b ] ) ) ) );
		sort( $union );
		$check( $union && $union === $ids( $grid, [ $field => "{$a},{$b}" ] ), "{$name}, filtro {$field}: {$a} e {$b} si sommano" );
		$check( $ids( $grid, [ $field => $a ] ) === $ids( $grid, [ $field => "{$a},non-esiste,{$a}" ] ), "{$name}, filtro {$field}: un valore che non c'è o ripetuto non conta" );
	}
	$first  = array_key_first( $rows );
	$second = array_keys( $rows )[1];
	$two    = implode( ',', array_slice( array_keys( $rows[ $first ] ), 0, 2 ) );
	$_GET   = [ FORESTAS_FILTER_PARAMS[ $first ] => $two ];
	$count  = forestas_filtri_conta( $grid, $fields, forestas_filtri_scelti( $grid ) );
	$_GET   = [];
	$check( explode( ',', $two ) === array_map( 'strval', array_slice( array_keys( $count[ $first ] ), 0, 2 ) ), "{$name}: le due voci scelte sono le prime" );
	foreach ( array_slice( $count[ $second ], 0, 3, true ) as $value => $row ) {
		$both = $ids( $grid, [ $first => $two, $second => (string) $value ] );
		$check( $row[1] === count( $both ) && [] === array_diff( $both, $ids( $grid, [ $first => $two ] ) ), "{$name}: {$first} {$two} con {$second} {$value}: {$row[1]} contenuti, come dice il numero" );
	}
}

// 5d. Ogni filtro si comporta allo stesso modo in ogni pagina, anche con le vecchie opzioni salvate nel meta: sempre il numero
// accanto alle voci, gli anni dal più recente
$lists = [ 'Tutti i Da sapere' => forestas_da_sapere_archive_grid() ];
foreach ( [ 'tutte-le-news', 'attivita-e-comunicazioni', 'eventi' ] as $key ) {
	foreach ( forestas_page_grids( $page( $key ) ) as $grid ) {
		if ( ! empty( $grid['filtri'] ) ) {
			$lists[ $key ] = $grid;
		}
	}
}
$check( 4 === count( $lists ), 'quattro elenchi con i filtri' );
foreach ( $lists as $name => $grid ) {
	$grid['filtri'] = array_map( fn( $f ) => [ 'numeri' => false, 'ordine' => 'numero' ] + $f, $grid['filtri'] );
	$rows           = forestas_filtri_conta( $grid, forestas_filtri_campi( $grid ), [] );
	$html           = forestas_filtri( $grid );
	$check( array_sum( array_map( 'count', $rows ) ) === substr_count( $html, 'class="forestas-filtri__numero"' ), "{$name}: ogni voce dei filtri ha il suo numero" );
	if ( isset( $rows['anno'] ) ) {
		$years  = array_keys( $rows['anno'] );
		$sorted = $years;
		rsort( $sorted );
		$check( count( $years ) > 1 && $sorted === $years, "{$name}: anni dal più recente" );
	}
}

// 6. Una pagina senza griglia
$check( [] === forestas_page_grids( 0 ), 'nessuna griglia: elenco vuoto' );

if ( $failures ) {
	echo 'FAIL: ' . implode( '; ', $failures ) . "\n";
	exit( 1 );
}
echo "PASS\n";

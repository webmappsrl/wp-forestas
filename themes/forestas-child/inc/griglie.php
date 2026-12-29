<?php
/**
 * Griglie di card delle schede e delle pagine d'elenco (config/pagine.json, meta _wpf_griglia), per news,
 * eventi e «da sapere»: la query come le View di Drupal, i filtri come le sue faccette, la paginazione. Le
 * card sono in inc/contenuti.php; le schede e le pagine d'elenco che le mostrano in inc/news.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Elementi per pagina di tutti gli elenchi del sito (oc:9214): 12 si divide per 1, 2, 3 e 4 colonne, quindi una pagina
// piena non lascia spazi vuoti in fondo. La usano anche tipologie dei «da sapere», enti, avvisi, percorsi e POI
const FORESTAS_ITEMS_PER_PAGE = 12;

// Nomi dei filtri, per campo: «Tipologia» era il nome che Drupal dava sia ai tag sia alle categorie delle news
const FORESTAS_FILTER_TITLES = [
	'tag'       => [ 'it' => 'Tag', 'en' => 'Tag' ],
	'tipologia' => [ 'it' => 'Categoria', 'en' => 'Category' ],
];

/**
 * Le griglie di una pagina come vanno mostrate: quelle salvate nel meta, con sopra ciò che decide il codice (oc:9214).
 * In produzione la sincronizzazione è spenta e nessuno riscrive il meta: un numero o un filtro cambiato solo in
 * config/pagine.json non ci arriverebbe. Chi legge le griglie di una pagina passa da qui, mai dal meta.
 *
 * @return list<array<string, mixed>> Vuoto se la pagina non ha griglie.
 */
function forestas_page_grids( int $page_id ): array {
	$grids = $page_id ? get_post_meta( $page_id, FORESTAS_META_GRIGLIA, true ) : '';
	if ( ! is_array( $grids ) || ! $grids ) {
		return [];
	}
	$page_key = (string) get_post_meta( $page_id, FORESTAS_META_PAGINA, true );
	return array_map(
		function ( array $grid ) use ( $page_key ): array {
			if ( ! empty( $grid['paginata'] ) ) {
				$grid['quanti'] = FORESTAS_ITEMS_PER_PAGE;
			} elseif ( isset( FORESTAS_TAB_COUNTS[ $page_key ] ) ) {
				$grid['quanti'] = forestas_tab_count( $page_key ); // scelto dalla redazione (inc/tab-counts-admin.php)
			}
			if ( ! empty( $grid['filtri'] ) ) {
				if ( 'tutte-le-news' === $page_key && ! in_array( 'tipologia', array_column( $grid['filtri'], 'campo' ), true ) ) {
					array_unshift( $grid['filtri'], [ 'campo' => 'tipologia' ] );
				}
				$grid['filtri'] = array_map( fn( $f ) => isset( FORESTAS_FILTER_TITLES[ $f['campo'] ?? '' ] ) ? [ 'titolo' => FORESTAS_FILTER_TITLES[ $f['campo'] ] ] + $f : $f, $grid['filtri'] );
			}
			return $grid;
		},
		array_is_list( $grids ) ? $grids : [ $grids ]
	);
}

/*
 * News di una griglia, come le View di Drupal: categoria «news», filtrate per tipologia o «in evidenza»,
 * ordinate per data (field_data), più recenti prima. Su Drupal la scheda Attività (blocco
 * attivita_e_comunicazioni, block_2) ordinava per field_date, un campo nascosto nel form che le news
 * recenti non hanno: qui per data anche lei (decisione del dev, 27/10).
 */
function forestas_griglia_query( array $griglia, int $pagina = 1 ): WP_Query {
	$tipo = (string) ( $griglia['tipo'] ?? 'post' );
	$args = [
		'post_type'      => $tipo,
		'post_status'    => 'publish',
		'posts_per_page' => (int) ( $griglia['quanti'] ?? 9 ),
		'paged'          => max( 1, $pagina ),
		// A parità di data prima il nid più basso, come le View di Drupal (le news si creano in ordine di nid)
		'orderby'        => [ 'date' => 'DESC', 'ID' => 'ASC' ],
	];
	// I post sono le news solo nella categoria News (la categoria predefinita, ma la redazione può cambiarla)
	if ( $tipo === 'post' ) {
		$args['category_name'] = FORESTAS_NEWS_CATEGORIA;
	}
	/*
	 * Gli eventi per data di inizio, come lista_eventi di Drupal (field_data DESC; i passati restano): l'ordine
	 * lo mette forestas_ordine_eventi, con un join che non esclude un evento senza data (pubblicato dalla
	 * Modifica rapida) e lo manda in fondo. Una meta_query OR EXISTS/NOT EXISTS ordinerebbe quell'evento sul
	 * valore di un suo meta qualsiasi (oc:8760).
	 * I «da sapere» delle schede per data di creazione su Drupal (la data del post), come la View
	 * sa_sapere_in_evidenza (created): «Sempre in cima» conta solo nella pagina della tipologia (inc/da-sapere.php).
	 * Davanti a tutti quelli «In evidenza» (oc:9214); non in «Tutti i Da sapere», che non ha una tipologia sua.
	 */
	if ( $tipo === 'evento' ) {
		$args['forestas_ordine_eventi'] = true;
	} elseif ( $tipo === 'da_sapere' && ! empty( $griglia['tipologia'] ) ) {
		$args['forestas_featured_first'] = true;
	}
	if ( ! empty( $griglia['tipologia'] ) ) {
		$tassonomia = (string) ( $griglia['tassonomia'] ?? 'category' );
		$termine    = forestas_termine_drupal( ( $griglia['vocabolario'] ?? 'tipologia_news' ) . ':' . (int) $griglia['tipologia'], $tassonomia );
		// Una tipologia che non c'è (import non ancora fatto) non mostra tutti i contenuti
		$args['tax_query'] = [ [ 'taxonomy' => $tassonomia, 'field' => 'term_id', 'terms' => $termine ? [ $termine->term_id ] : [ 0 ] ] ];
	}
	if ( ! empty( $griglia['in_evidenza'] ) ) {
		$args['meta_query'][] = [ 'key' => FORESTAS_META_IN_EVIDENZA, 'value' => '1' ];
	}
	// Filtri scelti nella colonna dei filtri (forestas_filtri): anche il controllo delle pagine oltre
	// l'ultima passa di qui, e conta le pagine della lista filtrata
	foreach ( forestas_filtri_scelti( $griglia ) as $campo => $scelti ) {
		if ( $campo !== 'anno' ) {
			$args['tax_query'][] = 'category' === $scelti[0]->taxonomy
				? forestas_news_categories_clause( $scelti )
				: [ 'taxonomy' => $scelti[0]->taxonomy, 'field' => 'term_id', 'terms' => wp_list_pluck( $scelti, 'term_id' ) ];
		} elseif ( $tipo === 'evento' ) {
			$args['meta_query'][] = [ 'relation' => 'OR', ...array_map( fn( $anno ) => [ 'key' => FORESTAS_META_EVENTO_INIZIO, 'value' => $anno . '-', 'compare' => 'LIKE' ], $scelti ) ];
		} else {
			$args['date_query'] = [ 'relation' => 'OR', ...array_map( fn( $anno ) => [ 'year' => $anno ], $scelti ) ];
		}
	}
	// Il testo cercato vale per gli elenchi con i filtri; i conteggi dei filtri passano qui con «filtri» vuoto e lo contano
	$text = isset( $griglia['filtri'] ) ? forestas_list_search_text() : '';
	return '' === $text ? new WP_Query( $args ) : forestas_search_query( [ 's' => $text ] + $args );
}

/*
 * Ordine degli eventi per data di inizio (forestas_griglia_query): join sul meta con la chiave nella
 * condizione, così un evento senza data resta nella lista e va in fondo; a parità di data il più vecchio
 * per id, come le altre liste.
 */
add_filter(
	'posts_clauses',
	function ( array $clausole, WP_Query $q ): array {
		if ( ! $q->get( 'forestas_ordine_eventi' ) ) {
			return $clausole;
		}
		global $wpdb;
		$clausole['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS forestas_inizio ON ( forestas_inizio.post_id = {$wpdb->posts}.ID AND forestas_inizio.meta_key = %s )", FORESTAS_META_EVENTO_INIZIO );
		$clausole['orderby'] = "forestas_inizio.meta_value IS NULL, forestas_inizio.meta_value DESC, {$wpdb->posts}.ID ASC";
		return $clausole;
	},
	10,
	2
);

/*
 * Prima i contenuti «In evidenza», poi l'ordine che la query ha già (oc:9214): schede e pagine delle tipologie dei «da
 * sapere». Join e non meta_query, che escluderebbe chi non ha mai avuto la spunta: al rilascio, tutti.
 */
add_filter(
	'posts_clauses',
	function ( array $clauses, WP_Query $q ): array {
		if ( ! $q->get( 'forestas_featured_first' ) ) {
			return $clauses;
		}
		global $wpdb;
		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS forestas_featured ON ( forestas_featured.post_id = {$wpdb->posts}.ID AND forestas_featured.meta_key = %s AND forestas_featured.meta_value = '1' )", FORESTAS_META_IN_EVIDENZA );
		$clauses['orderby'] = "forestas_featured.meta_id IS NULL, IF( forestas_featured.meta_id IS NULL, NULL, {$wpdb->posts}.post_date ) DESC, " . $clauses['orderby'];
		return $clauses;
	},
	10,
	2
);

// Voci visibili di un gruppo di filtri prima di «Mostra di più» (soft_limit delle faccette di Drupal)
const FORESTAS_FILTRI_VISIBILI = 5;
// Valori letti dall'indirizzo per ogni gruppo: ognuno costa una ricerca nel database, e un indirizzo scritto a mano non ne
// può chiedere migliaia
const FORESTAS_FILTER_MAX_VALUES = 30;

// Filtri che le griglie di news, eventi e «Da sapere» possono avere
const FORESTAS_FILTER_FIELDS = [ 'tipologia', 'tag', 'anno' ];

/*
 * Nome nell'indirizzo di ogni filtro degli elenchi, compreso «Argomento» degli enti (inc/entes.php): da qui lo prendono le voci, la
 * lettura dell'indirizzo e robots.txt. Un filtro nuovo delle griglie va qui e in FORESTAS_FILTER_FIELDS.
 * Prima di oc:9239 il nome era quello del campo, e i bot hanno in memoria gli indirizzi con più valori: con un nome nuovo Apache
 * li riconosce e risponde 410 senza avviare WordPress (docker/configs/php/vhost.conf).
 */
const FORESTAS_FILTER_PARAMS = [ 'tipologia' => 'categories', 'tag' => 'tags', 'anno' => 'years', 'argomento' => 'entity-types' ];

// Parametro del testo cercato in un elenco: lo stesso della ricerca dei percorsi
const FORESTAS_LIST_SEARCH_PARAM = 'q';

/*
 * Filtri di una lista, come le faccette di Drupal (Search API + Facets): il campo «filtri» della griglia in
 * config/pagine.json è l'elenco dei gruppi, ciascuno [ campo, titolo { it, en } ]. Il campo può essere:
 * - «tipologia» (nella tassonomia della griglia: la categoria per le news, la tipologia per i «da sapere»);
 * - «tag» (i tag della news o dell'evento);
 * - «anno» (della data mostrata: quella della news, l'inizio dell'evento; su Drupal il vecchio field_date, che le news
 *   recenti e gli eventi non hanno).
 * Un campo si comporta allo stesso modo in ogni pagina, senza opzioni per pagina (oc:9214): accanto a ogni voce c'è il numero
 * di contenuti; gli anni vanno dal più recente, le altre voci da quella con più contenuti. Le vecchie opzioni «numeri» e
 * «ordine», prese da Drupal, possono essere ancora nel meta delle pagine: non si leggono.
 * I valori scelti stanno nell'indirizzo, ?<nome>=<slug del termine o anno> (FORESTAS_FILTER_PARAMS), separati da una virgola se
 * sono più d'uno, come nella ricerca unica; uno che non c'è non filtra. Quelli dello stesso gruppo si sommano, i gruppi si
 * combinano (oc:9214).
 */
function forestas_filtri_campi( array $griglia ): array {
	return array_values( array_filter( (array) ( $griglia['filtri'] ?? [] ), fn( $f ) => in_array( $f['campo'] ?? '', FORESTAS_FILTER_FIELDS, true ) ) );
}

/*
 * I bot non aprono le liste filtrate (oc:9232): ogni combinazione di filtri è un indirizzo diverso, e un bot che le segue tutte
 * non finisce mai. La lista senza filtri e le singole pagine restano aperte. Vale per tutti e due i nomi di ogni filtro, perché i
 * link vecchi sono ancora in giro. Le stesse liste non si contano nelle statistiche: i nomi dei parametri stanno anche nel codice
 * di Web Analytics Italia, in Impreza, e un filtro nuovo va aggiunto anche lì.
 * Priorità -10: prima della Sitemap, che WordPress aggiunge a 0, così le regole restano nel gruppo «User-agent: *».
 */
add_filter(
	'robots_txt',
	function ( $output ): string {
		$params = [ ...array_values( FORESTAS_FILTER_PARAMS ), ...array_keys( FORESTAS_FILTER_PARAMS ) ];
		$rules  = array_map( fn( string $param ): string => "Disallow: /*?{$param}=\nDisallow: /*&{$param}=\n", $params );
		return rtrim( (string) $output, "\n" ) . "\n" . implode( '', $rules );
	},
	-10
);

/** Tassonomia di un campo dei filtri: i tag, o la tassonomia delle tipologie della griglia. */
function forestas_filtri_tassonomia( array $griglia, string $campo ): string {
	return $campo === 'tag' ? 'post_tag' : (string) ( $griglia['tassonomia'] ?? 'category' );
}

/**
 * I valori di un filtro come stanno nell'indirizzo (`a,b`), puliti e senza ripetizioni. Un parametro che non è un testo
 * (`?anno[]=…`) non ne ha.
 *
 * @param mixed $raw Valore del parametro, senza gli slash di WordPress.
 * @return list<string>
 */
function forestas_filter_request_values( $raw ): array {
	$values = is_string( $raw ) ? array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ), 'strlen' ) : [];
	return array_slice( array_values( array_unique( $values ) ), 0, FORESTAS_FILTER_MAX_VALUES );
}

/**
 * I valori scelti di un filtro nell'indirizzo della pagina, puliti: dal suo nome (FORESTAS_FILTER_PARAMS) o, se manca, da quello di
 * prima di oc:9239, che vale solo con un valore. Così il link salvato di un tag funziona ancora, e gli indirizzi con più valori che
 * i bot hanno in memoria no.
 *
 * @return list<string>
 */
function forestas_filter_requested( string $field ): array {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- filtro di sola lettura, pulito da forestas_filter_request_values()
	$param = FORESTAS_FILTER_PARAMS[ $field ];
	if ( isset( $_GET[ $param ] ) ) {
		return forestas_filter_request_values( wp_unslash( $_GET[ $param ] ) );
	}
	$values = forestas_filter_request_values( wp_unslash( $_GET[ $field ] ?? '' ) );
	// phpcs:enable
	return 1 === count( $values ) ? $values : [];
}

/**
 * Le voci di un gruppo di filtri in ordine: prima quelle scelte (oc:9214: in fondo, come su Drupal, finivano sotto «Mostra di
 * più»), poi gli anni dal più recente e le altre da quella con più contenuti, a parità per nome senza distinguere maiuscole e
 * accenti («alert» prima di «App»).
 *
 * @param array<string|int, array{0: string, 1: int}> $rows   Valore → [ nome, numero ].
 * @param list<string>                                $chosen Valori scelti.
 * @return array<string|int, array{0: string, 1: int}>
 */
function forestas_filter_sort( string $field, array $rows, array $chosen ): array {
	$order = [];
	foreach ( $rows as $value => [ $name, $count ] ) {
		$order[ $value ] = [ ! in_array( (string) $value, $chosen, true ), 'anno' === $field ? -(int) $value : -$count, strtolower( remove_accents( $name ) ) ];
	}
	uksort( $rows, fn( $a, $b ) => $order[ $a ] <=> $order[ $b ] );
	return $rows;
}

/**
 * I valori scelti nei filtri della griglia, [ campo => lista di WP_Term o di anni ]; un campo senza valori non c'è.
 *
 * @return array<string, list<WP_Term|int>>
 */
function forestas_filtri_scelti( array $griglia ): array {
	$scelti = [];
	foreach ( forestas_filtri_campi( $griglia ) as $f ) {
		$campo = $f['campo'];
		foreach ( forestas_filter_requested( $campo ) as $dato ) {
			if ( $campo === 'anno' ) {
				$valore = preg_match( '/^\d{4}$/', $dato ) ? (int) $dato : null;
			} else {
				$tassonomia = forestas_filtri_tassonomia( $griglia, $campo );
				$termine = $tassonomia === 'category' ? forestas_category_by_slug( $dato ) : get_term_by( 'slug', $dato, $tassonomia );
				$valore  = $termine instanceof WP_Term ? $termine : null;
			}
			if ( null !== $valore ) {
				$scelti[ $campo ][] = $valore;
			}
		}
	}
	return $scelti;
}

/**
 * Le chiavi dei valori scelti, come nell'indirizzo e nelle voci dei gruppi: [ campo => lista di slug o anni ].
 *
 * @param array<string, list<WP_Term|int>> $scelti Da forestas_filtri_scelti().
 * @return array<string, list<string>>
 */
function forestas_filter_keys( array $scelti ): array {
	return array_map( fn( $valori ) => array_map( fn( $v ) => $v instanceof WP_Term ? $v->slug : (string) $v, $valori ), $scelti );
}

/** I valori di un contenuto per un campo dei filtri: [ chiave => nome ] (un tag ne può avere più d'uno). */
function forestas_filtri_valori( WP_Post $p, string $campo, string $tassonomia ): array {
	if ( $campo === 'anno' ) {
		$data = $p->post_type === 'evento' ? (string) get_post_meta( $p->ID, FORESTAS_META_EVENTO_INIZIO, true ) : get_the_date( 'Y', $p );
		return $data !== '' ? [ substr( $data, 0, 4 ) => substr( $data, 0, 4 ) ] : [];
	}
	if ( $tassonomia === 'category' && $campo === 'tipologia' ) {
		$termini = forestas_news_categories( $p->ID );
	} else {
		$termini = get_the_terms( $p->ID, $tassonomia );
		$termini = is_array( $termini ) ? $termini : [];
	}
	return array_map( 'strval', wp_list_pluck( $termini, 'name', 'slug' ) );
}

/*
 * I numeri di ogni gruppo: [ campo => [ valore => [ nome, numero ] ] ], nell'ordine del gruppo. Un
 * contenuto conta in un gruppo solo se in ogni altro gruppo ha almeno uno dei valori scelti: dentro un gruppo i valori
 * sono in OR, come le faccette di Drupal, e il numero di una voce dice quanti contenuti porta tenendo gli altri gruppi.
 */
function forestas_filtri_conta( array $griglia, array $campi, array $scelti ): array {
	$base = forestas_griglia_query( array_merge( $griglia, [ 'filtri' => [], 'quanti' => -1 ] ) )->posts;
	// Tag e tipologie di tutti i contenuti in una query: senza, una per contenuto e per gruppo
	update_object_term_cache( wp_list_pluck( $base, 'ID' ), array_unique( wp_list_pluck( $base, 'post_type' ) ) );
	$valori_di = array_map(
		fn( $p ) => array_combine( array_column( $campi, 'campo' ), array_map( fn( $f ) => forestas_filtri_valori( $p, $f['campo'], forestas_filtri_tassonomia( $griglia, $f['campo'] ) ), $campi ) ),
		$base
	);
	$chiavi = forestas_filter_keys( $scelti );
	$gruppi = [];
	foreach ( $campi as $f ) {
		$campo = $f['campo'];
		$voci  = [];
		foreach ( $valori_di as $valori ) {
			foreach ( $chiavi as $altro => $scelte ) {
				if ( $altro !== $campo && ! array_intersect_key( $valori[ $altro ], array_flip( $scelte ) ) ) {
					continue 2;
				}
			}
			foreach ( $valori[ $campo ] as $chiave => $nome ) {
				$voci[ $chiave ] = [ $nome, ( $voci[ $chiave ][1] ?? 0 ) + 1 ];
			}
		}
		$gruppi[ $campo ] = forestas_filter_sort( $campo, $voci, $chiavi[ $campo ] ?? [] );
	}
	return $gruppi;
}

/*
 * Colonna dei filtri, come i blocchi delle faccette di Drupal (sase-block--facets, widget links):
 * - ogni gruppo ha il titolo e la freccia per aprirlo e chiuderlo; all'apertura della pagina è chiuso,
 *   tranne quello con un valore scelto (su Drupal la freccia è in su a gruppo chiuso, in giù ad aperto);
 * - le voci sono bottoni con il numero di contenuti in un riquadro a destra; le prime FORESTAS_FILTRI_VISIBILI,
 *   le altre dietro «Mostra di più» (soft limit);
 * - i valori scelti sono i primi del loro gruppo, e tutto il gruppo ha i numeri su fondo pieno (.facet-active di
 *   Drupal); cliccando un valore si aggiunge a quelli scelti, ricliccandolo si toglie.
 * L'aspetto è quello dei filtri della ricerca unica (oc:9000, style.css): titolo piccolo e grigio, casella disegnata
 * davanti alla voce (piena per le voci scelte, .forestas-filtri__scelta), numero nel riquadro arancione.
 */
function forestas_filtri( array $griglia ): string {
	$campi  = forestas_filtri_campi( $griglia );
	$scelti = forestas_filtri_scelti( $griglia );
	return forestas_filtri_colonna( $campi, forestas_filtri_conta( $griglia, $campi, $scelti ), forestas_filter_keys( $scelti ) );
}

/**
 * Indirizzo della pagina senza i filtri dati, con il nome nuovo e con quello vecchio, e senza la pagina (la pagina corrente
 * potrebbe non esserci nella lista con meno filtri).
 *
 * @param list<string> $campi Campi da togliere dall'indirizzo.
 * @param string|false $url   Indirizzo di partenza; quello della pagina se manca.
 */
function forestas_filtri_togli_url( array $campi, $url = false ): string {
	$params = array_map( fn( string $field ): string => FORESTAS_FILTER_PARAMS[ $field ], $campi );
	$url    = remove_query_arg( [ ...$campi, ...$params, 'paged' ], $url );
	return (string) preg_replace( '#/page/\d+/?#', '/', $url );
}

/**
 * «Filtri attivi» sopra la lista, come nella ricerca unica (oc:9000, .wmwp-search__active): una voce per ogni filtro
 * scelto, con il bottone che lo toglie (lo screen reader legge «Togli il filtro <gruppo>: <valore>»), e «Togli tutti i
 * filtri». '' senza filtri scelti. Da questi bottoni assets/js/filtri.js legge anche quali filtri sono scelti.
 *
 * @param list<array{gruppo: string, nome: string, param: string, value: string}> $voci  Filtri scelti; `param` è il nome nell'indirizzo.
 * @param string                                                                  $tutti Indirizzo senza nessun filtro.
 */
function forestas_filtri_attivi_html( array $voci, string $tutti ): string {
	if ( ! $voci ) {
		return '';
	}
	$html = '';
	foreach ( $voci as $voce ) {
		$html .= sprintf(
			'<li><button type="button" class="forestas-chip" data-param="%1$s" data-value="%2$s" aria-label="%3$s">%4$s<span class="forestas-chip__x" aria-hidden="true">✕</span></button></li>',
			esc_attr( $voce['param'] ),
			esc_attr( $voce['value'] ),
			esc_attr( sprintf( forestas_testo( 'Togli il filtro %1$s: %2$s', 'Remove filter %1$s: %2$s' ), $voce['gruppo'], $voce['nome'] ) ),
			esc_html( $voce['nome'] )
		);
	}
	return '<div class="forestas-filtri-attivi"><span class="forestas-filtri-attivi__titolo">' . esc_html( forestas_testo( 'Filtri attivi:', 'Active filters:' ) ) . '</span>'
		. '<ul class="forestas-filtri-attivi__voci" role="list">' . $html . '</ul>'
		. '<a class="forestas-filtri-attivi__tutti" href="' . esc_url( $tutti ) . '">' . esc_html( forestas_testo( 'Togli tutti i filtri', 'Remove all filters' ) ) . '</a></div>';
}

/** Testo cercato sopra un elenco (`?q=`, come nella ricerca dei percorsi), pulito e con un limite; '' senza testo. */
function forestas_list_search_text(): string {
	$raw  = wp_unslash( $_GET[ FORESTAS_LIST_SEARCH_PARAM ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- ricerca di sola lettura, pulita sotto
	$text = is_string( $raw ) ? forestas_entes_search_text( sanitize_text_field( $raw ) ) : '';
	return forestas_entes_search_text( mb_substr( $text, 0, FORESTAS_ENTES_SEARCH_MAX ) );
}

/**
 * Campo di ricerca sopra un elenco con i filtri, come quello della ricerca dei percorsi (oc:9214): stesse classi e stesso
 * parametro del plugin wp-package. Cerca nella pagina dell'elenco, dalla prima pagina, e tiene i filtri scelti.
 *
 * @param string                      $label       Etichetta visibile, per esempio «Cerca una news».
 * @param string                      $placeholder Cosa si può scrivere.
 * @param string                      $text        Testo già cercato.
 * @param array<string, list<string>> $chosen      Valori scelti nei filtri: [ campo => valori ].
 */
function forestas_list_search_form( string $label, string $placeholder, string $text, array $chosen ): string {
	$hidden = '';
	foreach ( array_filter( $chosen ) as $field => $values ) {
		$hidden .= sprintf( '<input type="hidden" name="%s" value="%s">', esc_attr( FORESTAS_FILTER_PARAMS[ $field ] ), esc_attr( implode( ',', $values ) ) );
	}
	return sprintf(
		'<form class="forestas-list-search" role="search" method="get" action="%1$s"><label class="wmwp-search__label" for="forestas-list-q">%2$s</label>'
		. '<div class="wmwp-search__field"><input class="wmwp-search__input" type="search" id="forestas-list-q" name="%3$s" value="%4$s" placeholder="%5$s" autocomplete="off">'
		. '<button class="wmwp-search__submit" type="submit">%6$s</button></div>%7$s</form>',
		esc_url( strtok( forestas_filtri_togli_url( [] ), '?' ) ),
		esc_html( $label ),
		esc_attr( FORESTAS_LIST_SEARCH_PARAM ),
		esc_attr( $text ),
		esc_attr( $placeholder ),
		esc_html( forestas_testo( 'Cerca', 'Search' ) ),
		$hidden
	);
}

/** Etichetta del campo di ricerca per il tipo di contenuti della griglia. */
function forestas_list_search_label( string $post_type ): string {
	return match ( $post_type ) {
		'evento'    => forestas_testo( 'Cerca un evento', 'Search for an event' ),
		'da_sapere' => forestas_testo( 'Cerca in Da sapere', 'Search good to know' ),
		default     => forestas_testo( 'Cerca una news', 'Search for a news item' ),
	};
}

/** Titolo di un gruppo di filtri nella lingua della pagina; senza titolo, il nome del campo. */
function forestas_filter_title( array $filter ): string {
	$title = (string) ( $filter['titolo']['it'] ?? $filter['campo'] );
	return forestas_testo( $title, (string) ( $filter['titolo']['en'] ?? $title ) );
}

/**
 * «Filtri attivi» dai gruppi e dalle voci scelte: ogni voce toglie solo se stessa. Lo usano le griglie e l'elenco degli enti.
 *
 * @param list<array<string, mixed>>              $filters Gruppi, come in forestas_filtri_colonna().
 * @param array<string, array<string|int, string>> $chosen  Voci scelte: [ campo => [ valore => nome ] ].
 */
function forestas_active_filters( array $filters, array $chosen ): string {
	$items = [];
	foreach ( $filters as $filter ) {
		foreach ( $chosen[ $filter['campo'] ] ?? [] as $value => $name ) {
			$items[] = [
				'gruppo' => forestas_filter_title( $filter ),
				'nome'   => $name,
				'param'  => FORESTAS_FILTER_PARAMS[ $filter['campo'] ],
				'value'  => (string) $value,
			];
		}
	}
	return forestas_filtri_attivi_html( $items, forestas_filtri_togli_url( array_column( $filters, 'campo' ) ) );
}

/** «Filtri attivi» di una griglia con i filtri: i valori scelti nell'indirizzo (forestas_filtri_scelti()). */
function forestas_filtri_attivi_griglia( array $griglia ): string {
	$chosen = [];
	foreach ( forestas_filtri_scelti( $griglia ) as $field => $values ) {
		foreach ( $values as $value ) {
			$chosen[ $field ][ $value instanceof WP_Term ? $value->slug : $value ] = $value instanceof WP_Term ? $value->name : (string) $value;
		}
	}
	return forestas_active_filters( forestas_filtri_campi( $griglia ), $chosen );
}

/*
 * Markup della colonna dei filtri (forestas_filtri), usato anche dal filtro «Argomento» dell'elenco degli enti
 * (templates/entes-list.php): $campi sono i gruppi [ campo, titolo { it, en } ], $gruppi le voci di ogni
 * gruppo [ campo => [ valore => [ nome, numero ] ] ] già in ordine, $attivi i valori scelti di ogni gruppo
 * [ campo => lista di valori ]. '' se nessun gruppo ha voci. Le voci scelte non hanno aria-current, che vale per una sola del
 * gruppo: lo screen reader legge «Togli il filtro».
 * Le voci sono bottoni con nome e valore, non link: l'indirizzo lo compone assets/js/filtri.js al clic. Un bot segue tutti i link
 * che trova, e con ogni combinazione di filtri scritta nella pagina ne apre all'infinito, fino a fermare il sito (oc:9239).
 */
function forestas_filtri_colonna( array $campi, array $gruppi, array $attivi ): string {
	$html = '';
	foreach ( $campi as $f ) {
		$campo = $f['campo'];
		if ( empty( $gruppi[ $campo ] ) ) {
			continue;
		}
		$scelte = array_map( 'strval', $attivi[ $campo ] ?? [] );
		$voci   = '';
		$i      = 0;
		foreach ( $gruppi[ $campo ] as $valore => [ $nome, $numero ] ) {
			$valore = (string) $valore;
			$scelto = in_array( $valore, $scelte, true );
			$voci  .= sprintf(
				'<li%5$s><button type="button"%4$s data-param="%1$s" data-value="%2$s"><span class="forestas-filtri__valore">%6$s%3$s</span> <span class="forestas-filtri__numero">%7$d<span class="screen-reader-text"> %8$s</span></span></button></li>',
				esc_attr( FORESTAS_FILTER_PARAMS[ $campo ] ),
				esc_attr( $valore ),
				esc_html( $nome ),
				$scelto ? ' class="forestas-filtri__scelta"' : '',
				++$i > FORESTAS_FILTRI_VISIBILI ? ' class="forestas-filtri__in-piu"' : '',
				$scelto ? '<span class="screen-reader-text">' . esc_html( forestas_testo( 'Togli il filtro', 'Remove filter' ) ) . ': </span>' : '',
				$numero,
				esc_html( forestas_testo( 'risultati', 'results' ) )
			);
		}
		$titolo = forestas_filter_title( $f );
		$id     = 'forestas-filtro-' . $campo;
		$altri  = count( $gruppi[ $campo ] ) > FORESTAS_FILTRI_VISIBILI
			? '<button type="button" class="forestas-filtri__mostra" aria-expanded="false">' . esc_html( forestas_testo( 'Mostra di più', 'Show more' ) ) . '</button>'
			: '';
		$html  .= sprintf(
			'<div class="forestas-filtri__gruppo%1$s"><div class="forestas-filtri__testata"><h3 class="forestas-filtri__titolo">%2$s</h3><button type="button" class="forestas-filtri__apri-gruppo" aria-expanded="%3$s" aria-controls="%4$s"><span class="screen-reader-text">%5$s</span><i class="far fa-chevron-down" aria-hidden="true"></i></button></div><div class="forestas-filtri__voci" id="%4$s"><ul role="list">%6$s</ul>%7$s</div></div>',
			$scelte ? ' is-aperto is-attivo' : '',
			esc_html( $titolo ),
			$scelte ? 'true' : 'false',
			esc_attr( $id ),
			esc_html( forestas_testo( 'Espandi/collassa filtro', 'Expand/collapse filter' ) . ': ' . $titolo ),
			$voci,
			$altri
		);
	}
	if ( $html === '' ) {
		return '';
	}
	// Sotto 960px i filtri stanno dietro il pulsante «Filtri», come sase-sidebar-mobile di Drupal (assets/js/filtri.js)
	return '<aside class="forestas-filtri" aria-labelledby="forestas-filtri-titolo">'
		. '<button type="button" class="forestas-filtri__apri" aria-expanded="false" aria-controls="forestas-filtri-gruppi">' . esc_html( forestas_testo( 'Filtri', 'Filters' ) ) . ' <i class="far fa-filter" aria-hidden="true"></i></button>'
		. '<div class="forestas-filtri__gruppi" id="forestas-filtri-gruppi"><h2 class="screen-reader-text" id="forestas-filtri-titolo">' . esc_html( forestas_testo( 'Filtri', 'Filters' ) ) . '</h2>' . $html . '</div></aside>';
}

/*
 * Le griglie di card di una pagina con il meta della griglia, una dopo l'altra: /attivita-e-comunicazioni
 * ha sopra le 4 in evidenza, come su Drupal. Con «paginata» anche la paginazione.
 */
function forestas_griglie_pagina( int $pagina_id, int $livello = 3 ): string {
	return implode( '', array_map( fn( $g ) => forestas_griglia( $g, $livello ), forestas_page_grids( $pagina_id ) ) );
}

/*
 * Una griglia di card. $livello è quello dei titoli delle card: h3 nelle schede, sotto il titolo della
 * scheda (h2); h2 nelle pagine d'elenco, subito sotto il titolo della pagina (h1), senza saltare un livello.
 */
function forestas_griglia( array $griglia, int $livello = 3 ): string {
	if ( ! empty( $griglia['pillole'] ) ) {
		return forestas_da_sapere_pillole( $livello ); // le tipologie, non dei contenuti (inc/da-sapere.php)
	}
	$paginata = ! empty( $griglia['paginata'] );
	$q        = forestas_griglia_query( $griglia, $paginata ? (int) get_query_var( 'paged' ) : 1 );
	$variante = $griglia['variante'] ?? 'immagine';
	$card     = '';
	update_post_thumbnail_cache( $q ); // le immagini delle card in una query sola
	foreach ( $q->posts as $i => $p ) {
		$card .= forestas_card( $p->ID, $variante === 'evidenza' ? ( $i === 0 ? 'evidenza' : 'compatta' ) : $variante, $livello );
	}
	$colonne = ! empty( $griglia['colonne'] ) ? ' forestas-griglia--colonne-' . (int) $griglia['colonne'] : '';
	$html    = $card === ''
		? '<p class="forestas-griglia-vuota">' . esc_html( forestas_testo( 'Nessun contenuto.', 'No content.' ) ) . '</p>'
		: '<div class="forestas-griglia forestas-griglia--' . esc_attr( $variante ) . $colonne . '">' . $card . '</div>';
	if ( $card !== '' && $paginata && $q->max_num_pages > 1 ) {
		$html .= '<nav class="forestas-paginazione" aria-label="' . esc_attr( forestas_testo( 'Paginazione', 'Pagination' ) ) . '">'
			// Le frecce con un nome per lo screen reader, che altrimenti leggerebbe «›» o niente
			. paginate_links(
				[
					'total'     => $q->max_num_pages,
					'current'   => max( 1, (int) get_query_var( 'paged' ) ),
					'prev_text' => '<span aria-hidden="true">‹</span><span class="screen-reader-text">' . esc_html( forestas_testo( 'Pagina precedente', 'Previous page' ) ) . '</span>',
					'next_text' => '<span aria-hidden="true">›</span><span class="screen-reader-text">' . esc_html( forestas_testo( 'Pagina successiva', 'Next page' ) ) . '</span>',
				]
			)
			. '</nav>';
	}
	// Con i filtri: colonna dei filtri a sinistra e lista, come la griglia 3-9 della pagina di Drupal
	if ( ! empty( $griglia['filtri'] ) ) {
		wp_enqueue_script( 'forestas-filtri', get_stylesheet_directory_uri() . '/assets/js/filtri.js', [], forestas_versione(), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		$search = forestas_list_search_form(
			forestas_list_search_label( (string) ( $griglia['tipo'] ?? 'post' ) ),
			forestas_testo( 'Titolo o parola del testo', 'Title or word in the text' ),
			forestas_list_search_text(),
			forestas_filter_keys( forestas_filtri_scelti( $griglia ) )
		);
		$html   = '<div class="forestas-filtrabile">' . forestas_filtri( $griglia ) . '<div class="forestas-filtrabile__lista">' . $search . forestas_filtri_attivi_griglia( $griglia ) . $html . '</div></div>';
	}
	return $html;
}

<?php
/**
 * Pagine statiche sincronizzate da Drupal (oc:8758): elementi dei tre template di Impreza
 * («template-pagina-testata», «template-pagina-testo», «template-pagina-mappa» in config/post.json).
 *
 * I dati li scrive bin/wordpress-config.sh pagine: il sottotitolo nel Riassunto nativo della pagina,
 * allegati e galleria nei meta wpf_allegati e wpf_galleria, più l'immagine in evidenza; qui c'è solo
 * come si mostrano. La testata segue l'artifact «Canvas Fase 2» con le modifiche concordate col cliente
 * (tavola 8, sezioni redazionali); testo, allegati e galleria seguono il tema Drupal «sardegnasentieri»,
 * che l'artifact non ridisegna.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Riassunto nativo anche per le pagine (WordPress lo ha solo per gli articoli): è il sottotitolo della
 * testata, la «Descrizione testata» di Drupal (oc:8758).
 */
add_action( 'init', fn() => add_post_type_support( 'page', 'excerpt' ) );

/*
 * Meta scritti dalla sincronizzazione (docker/scripts/config/, che il tema non carica: lì sono le costanti
 * WPF_META_*). Rinominandone uno negli script va rinominato anche qui.
 */
const FORESTAS_META_PAGINA       = '_wpf_pagina';        // chiave della pagina in config/pagine.json
const FORESTAS_META_TESTATA      = '_wpf_testata';       // «titolo»: sola intestazione, senza hero
const FORESTAS_META_COLORE       = '_wpf_colore';        // colore tematico di Drupal
const FORESTAS_META_TESTO_DRUPAL = '_wpf_testo_drupal';  // impronta del testo scritto dalla sincronizzazione
const FORESTAS_META_ALLEGATI     = 'wpf_allegati';
const FORESTAS_META_GALLERIA     = 'wpf_galleria';
const FORESTAS_META_AUTORE       = 'wpf_autore';         // dell'immagine
const FORESTAS_META_CREDITS      = 'wpf_credits';        // dell'immagine
const FORESTAS_META_ALIAS_DRUPAL = '_wpf_alias_drupal';  // vecchi indirizzi Drupal di contenuti e tipologie (WPF_META_ALIAS_DRUPAL di contenuti-lib.php)

/**
 * Indirizzo di una pagina del sito per la sua chiave di config/pagine.json (`_wpf_pagina`), nella lingua corrente; ''
 * se non c'è. Una query per chiave e lingua a richiesta: la home ne chiede una decina.
 */
function forestas_page_url( string $key ): string {
	static $cache = [];
	$lang = (string) apply_filters( 'wpml_current_language', '' );
	if ( ! isset( $cache[ $lang ][ $key ] ) ) {
		$ids                    = get_posts(
			[
				'post_type'        => 'page',
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => FORESTAS_META_PAGINA,
				'meta_value'       => $key,
				'suppress_filters' => false,
			]
		);
		$cache[ $lang ][ $key ] = $ids ? (string) get_permalink( $ids[0] ) : '';
	}
	return $cache[ $lang ][ $key ];
}

/**
 * Id delle pagine pubblicate che hanno un meta, in tutte le lingue. Si leggono dal database e non con get_posts(): in
 * «Aspetto > Menu» WPML limita ogni query a una lingua, anche con `suppress_filters`, e ciò che si salva a partire da questo
 * elenco cambierebbe solo a guardare quella pagina (oc:9252).
 *
 * @param list<string>|null $values Valori del meta da cercare; null vuol dire tutti.
 * @return list<int>
 */
function forestas_published_page_ids( string $meta, ?array $values = null ): array {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, m.meta_value FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = 'page' AND p.post_status = 'publish' ORDER BY p.ID ASC", $meta ) );
	$rows = null === $values ? $rows : array_filter( $rows, fn( object $row ): bool => in_array( $row->meta_value, $values, true ) );
	return array_values( array_unique( array_map( 'intval', array_column( $rows, 'ID' ) ) ) );
}

/** Id degli allegati salvati in un meta come elenco (allegati, galleria), nell'ordine scritto. */
function forestas_meta_ids( int $id, string $chiave ): array {
	return array_values( array_filter( array_map( 'intval', (array) get_post_meta( $id, $chiave, true ) ) ) );
}

// Pagine del menu principale (_wpf_pagina) e sezione che ne dà il colore
const FORESTAS_PAGE_SECTIONS = [
	'sentieri'  => 'sentieri',
	'itinerari' => 'itinerari',
	'cammini'   => 'cammini',
	'da-vedere' => 'punti-di-interesse',
	'da-sapere' => 'da-sapere',
	'news'      => 'news',
	// Carte prende la testata da Sentieri (testata_da), non il suo colore: su Drupal /carte e le sue aree hanno il filo
	// delle pagine senza sezione (oc:9120)
	'carte'     => 'base',
];

/*
 * Sezione del sito di una pagina del perimetro (_wpf_pagina): dà il colore della barretta della testata,
 * lo stesso della voce di menu che porta alla pagina (colori dell'artifact, oc:8783). Una pagina fuori dal
 * menu principale prende la sezione dal suo colore tematico di Drupal (_wpf_colore: App e Privacy sono
 * «is-sapere»); senza, il colore di base.
 */
function forestas_sezione_pagina( int $id ): string {
	$colori = [
		'is-pathway'     => 'sentieri',
		'is-itineraries' => 'itinerari',
		'is-poi'         => 'punti-di-interesse',
		'is-sapere'      => 'da-sapere',
		'is-news'        => 'news',
		'is-event'       => 'eventi',
	];
	return FORESTAS_PAGE_SECTIONS[ (string) get_post_meta( $id, FORESTAS_META_PAGINA, true ) ]
		?? $colori[ (string) get_post_meta( $id, FORESTAS_META_COLORE, true ) ]
		?? 'base';
}

/*
 * Percorso di navigazione «Home › pagina», sempre subito sotto la testata (o sotto il titolo, dove la
 * testata non c'è), seguito dalla riga dei pulsanti della pagina. Una pagina figlia ha in mezzo le pagine
 * madri e una news la pagina News: «Home › News › Attività e comunicazioni», come nel Canvas (oc:8759).
 * Un evento ha News e l'elenco degli eventi, un «da sapere» la pagina Da sapere (oc:8760).
 */
function forestas_percorso( int $id ): string {
	$sopra = match ( get_post_type( $id ) ) {
		'post'      => [ forestas_pagina_news() ],
		'evento'    => [ forestas_pagina_news(), forestas_pagina_per_chiave( 'eventi' ) ],
		'da_sapere' => [ forestas_pagina_per_chiave( 'da-sapere' ) ],
		default     => array_reverse( get_post_ancestors( $id ) ),
	};
	return forestas_breadcrumb( $sopra, get_the_title( $id ), forestas_attributo_lingua( $id ) ) . forestas_azioni( $id );
}

/**
 * Il percorso di navigazione: Home, le pagine sopra e il titolo della pagina aperta. Anche per una pagina che non è un
 * contenuto, come «Tutti i Da sapere» (archive-da_sapere.php).
 *
 * @param int[]  $page_ids   Pagine sopra quella aperta, dalla più alta; gli 0 si saltano.
 * @param string $attributes Attributi del titolo già escapati, per esempio ` lang="it"`.
 */
function forestas_breadcrumb( array $page_ids, string $title, string $attributes = '' ): string {
	$voci = '';
	foreach ( array_filter( $page_ids ) as $pagina ) {
		$voci .= sprintf( '<a href="%s">%s</a><span aria-hidden="true">›</span>', esc_url( get_permalink( $pagina ) ), esc_html( get_the_title( $pagina ) ) );
	}
	return sprintf(
		'<nav class="forestas-percorso" aria-label="%1$s"><a href="%2$s">Home</a><span aria-hidden="true">›</span>%3$s<span aria-current="page"%5$s>%4$s</span></nav>',
		esc_attr( forestas_testo( 'Percorso di navigazione', 'Breadcrumb' ) ),
		esc_url( apply_filters( 'wpml_home_url', home_url( '/' ) ) ),
		$voci,
		esc_html( $title ),
		$attributes
	);
}

/*
 * Attributo lang per il testo di un contenuto mostrato in un'altra lingua (WCAG 3.1.2): sul sito inglese
 * le news senza traduzione si vedono in italiano col ripiego di WPML, e lo screen reader le leggerebbe con
 * la pronuncia inglese. Vuoto se il contenuto è nella lingua della pagina.
 */
function forestas_attributo_lingua( int $id ): string {
	$dettagli = apply_filters( 'wpml_post_language_details', null, $id );
	$lingua   = is_array( $dettagli ) ? (string) ( $dettagli['language_code'] ?? '' ) : '';
	if ( $lingua === '' || $lingua === apply_filters( 'wpml_current_language', $lingua ) ) {
		return '';
	}
	return ' lang="' . esc_attr( strtok( $lingua, '-' ) ) . '"';
}

/** Attributo lang per il nome di un termine mostrato in un'altra lingua (ripiego di WPML), come per i contenuti. */
function forestas_attributo_lingua_termine( WP_Term $termine ): string {
	$lingua = (string) apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $termine->term_taxonomy_id, 'element_type' => $termine->taxonomy ] );
	if ( $lingua === '' || $lingua === apply_filters( 'wpml_current_language', $lingua ) ) {
		return '';
	}
	return ' lang="' . esc_attr( strtok( $lingua, '-' ) ) . '"';
}

/**
 * Nomi di più termini in un'etichetta, già escapati: il nome di un termine in un'altra lingua (ripiego di
 * WPML) sta in uno span con il suo lang (WCAG 3.1.2).
 *
 * @param WP_Term[] $termini
 */
function forestas_nomi_termini( array $termini, string $separatore ): string {
	$nomi = [];
	foreach ( $termini as $termine ) {
		$lingua = forestas_attributo_lingua_termine( $termine );
		$nomi[] = $lingua !== '' ? '<span' . $lingua . '>' . esc_html( $termine->name ) . '</span>' : esc_html( $termine->name );
	}
	return implode( esc_html( $separatore ), $nomi );
}

/*
 * Pagine senza «Condividi»: su Drupal il blocco di condivisione (AddToAny) è nascosto su questi indirizzi
 * (block.block.addtoanysharebuttons, visibilità per percorso); Cammini segue Itinerari.
 */
const FORESTAS_PAGINE_SENZA_CONDIVIDI = [ 'sentieri', 'itinerari', 'cammini', 'da-vedere', 'da-sapere', 'mappa-interattiva', 'news',
	// Le pagine d'elenco delle news, con le loro pagine successive (decisione del dev, oc:8759)
	'attivita-e-comunicazioni', 'tutte-le-news',
	// L'elenco degli eventi, come le pagine d'elenco delle news (oc:8760)
	'eventi',
	// La ricerca unica, come le pagine d'elenco: si condivide il suo indirizzo dal browser (oc:9000)
	'cerca-nel-sito',
	// La pagina delle aree, come /carte di Drupal (oc:9120)
	'carte' ];

/*
 * Riga dei pulsanti sotto il percorso (.sh-actions dell'artifact «Canvas Fase 2»): per le pagine c'è solo
 * «Condividi», al posto di quello di Drupal. Niente riga se non c'è nessun pulsante.
 */
function forestas_azioni( int $id ): string {
	// Neanche le schede della pagina News (oc:8759): su Drupal erano blocchi della pagina /news
	if ( in_array( (string) get_post_meta( $id, FORESTAS_META_PAGINA, true ), FORESTAS_PAGINE_SENZA_CONDIVIDI, true )
		|| get_post_meta( $id, FORESTAS_META_SCHEDA, true ) !== '' ) {
		return '';
	}
	return '<div class="forestas-azioni">' . forestas_condividi( $id ) . '</div>';
}

/*
 * «Condividi» come nell'artifact (.sh-share, oc:8783): senza servizi esterni. Su telefono apre il menu di
 * condivisione del sistema; altrove un pannello con i collegamenti di condivisione di WhatsApp, Facebook,
 * X, Telegram ed Email e «Copia link», che conferma «Link copiato». I collegamenti sono indirizzi
 * scritti: nessuno script né cookie di terzi finché non si sceglie un servizio
 * (assets/js/condividi.js). Riceve l'id di un post, o `[ 'url' => …, 'titolo' => … ]` per una pagina senza post.
 */
function forestas_condividi( $origine ): string {
	wp_enqueue_script( 'forestas-condividi', get_stylesheet_directory_uri() . '/assets/js/condividi.js', [], forestas_versione(), [ 'in_footer' => true, 'strategy' => 'defer' ] );
	// Un post per id, oppure una pagina senza post (dettaglio di percorso o POI, oc:8969) con URL e titolo
	if ( is_array( $origine ) ) {
		$url    = (string) ( $origine['url'] ?? '' );
		$titolo = (string) ( $origine['titolo'] ?? '' );
		$id     = 'd' . substr( md5( $url ), 0, 8 );
	} else {
		$id     = (int) $origine;
		$url    = (string) get_permalink( $id );
		$titolo = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	}
	$u      = rawurlencode( $url );
	$t      = rawurlencode( $titolo );
	$nuova  = forestas_new_window_note();
	// Icone dell'artifact, 24×24
	$servizi = [
		'WhatsApp' => [ "https://wa.me/?text={$t}%20{$u}", 'M12 2a10 10 0 0 0-8.5 15.2L2 22l4.9-1.4A10 10 0 1 0 12 2zm0 2a8 8 0 0 1 0 16 8 8 0 0 1-4.2-1.2l-.3-.2-2.5.7.7-2.4-.2-.3A8 8 0 0 1 12 4zm-3.3 4h.5c.1 0 .3 0 .5.4l.7 1.7v.5l-.3.5-.4.5c-.1.1-.2.3-.1.5.1.2.6 1 1.3 1.6.9.8 1.7 1.1 1.9 1.2.2.1.4.1.5-.1l.7-.9c.1-.2.3-.2.5-.1l1.4.7.6.3c.1.1.1.5-.1 1.1-.2.5-1.2 1.1-1.6 1.1-.4 0-.8.2-2.7-.6-2.4-.9-3.9-3.3-4-3.5-.1-.2-.9-1.3-.9-2.5s.6-1.7.8-2c.2-.3.5-.4.7-.4z' ],
		'Facebook' => [ "https://www.facebook.com/sharer/sharer.php?u={$u}", 'M12 2a10 10 0 1 0-1.6 19.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.7-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.2c-1.2 0-1.6.8-1.6 1.6V12h2.7l-.4 2.9h-2.3v7A10 10 0 0 0 12 2z' ],
		'X'        => [ "https://twitter.com/intent/tweet?text={$t}&url={$u}", 'M22 5.9c-.7.3-1.5.5-2.3.6.8-.5 1.4-1.3 1.7-2.2-.8.5-1.6.8-2.5 1a4 4 0 0 0-6.8 3.6C9.5 8.7 6.4 7 4.3 4.5a4 4 0 0 0 1.2 5.3c-.6 0-1.2-.2-1.8-.5a4 4 0 0 0 3.2 3.9c-.6.2-1.2.2-1.8.1a4 4 0 0 0 3.7 2.8A8 8 0 0 1 3 17.7a11.3 11.3 0 0 0 6.1 1.8c7.4 0 11.4-6.1 11.4-11.4v-.5c.8-.6 1.4-1.3 1.9-2.1z' ],
		'Telegram' => [ "https://t.me/share/url?url={$u}&text={$t}", 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm4.6 6.6-1.6 7.5c-.1.5-.4.6-.9.4l-2.4-1.8-1.2 1.1c-.1.1-.3.3-.6.3l.2-2.5 4.5-4c.2-.2 0-.3-.3-.1l-5.6 3.5-2.4-.8c-.5-.2-.5-.5.1-.8l9.4-3.6c.4-.2.8.1.8.8z' ],
	];
	$voci = '';
	foreach ( $servizi as $nome => [ $href, $icona ] ) {
		$voci .= sprintf(
			'<li><a href="%1$s" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="%2$s"/></svg><span>%3$s</span>%4$s</a></li>',
			esc_url( $href ),
			esc_attr( $icona ),
			esc_html( $nome ),
			$nuova
		);
	}
	$voci .= sprintf(
		'<li><a href="%s"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18v12H3z" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m3 7 9 6 9-6" fill="none" stroke="currentColor" stroke-width="1.8"/></svg><span>Email</span></a></li>',
		esc_url( 'mailto:?subject=' . $t . '&body=' . $u )
	);
	$pannello = 'forestas-condividi-' . $id;
	return sprintf(
		'<span class="forestas-condividi" data-url="%1$s" data-titolo="%2$s"><button type="button" class="forestas-pulsante forestas-condividi__pulsante" aria-expanded="false" aria-controls="%3$s">%4$s</button>'
		. '<span class="forestas-condividi__pannello" id="%3$s" hidden><span class="forestas-condividi__titolo" id="%3$s-titolo">%5$s</span><ul aria-labelledby="%3$s-titolo">%6$s</ul>'
		. '<button type="button" class="forestas-condividi__copia" data-copiato="%8$s"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span>%7$s</span></button>'
		. '<span class="forestas-condividi__esito" role="status"></span></span></span>',
		esc_attr( $url ),
		esc_attr( $titolo ),
		esc_attr( $pannello ),
		esc_html( forestas_testo( 'Condividi', 'Share' ) ),
		esc_html( forestas_testo( 'Condividi questa pagina', 'Share this page' ) ),
		$voci,
		esc_html( forestas_testo( 'Copia link', 'Copy link' ) ),
		esc_attr( forestas_testo( 'Link copiato', 'Link copied' ) )
	);
}

/*
 * Testata: immagine in evidenza con la sfumatura dal basso (senza immagine, quella del tema Drupal sul
 * bianco), barretta nel colore della sezione, titolo e sottotitolo in basso e centrati; sotto, il
 * percorso di navigazione e i pulsanti. L'immagine ha il suo testo alternativo, come su Drupal (formatter
 * «image» del core); si carica subito, non in differita come lì, perché è il primo elemento grande della
 * pagina.
 */
add_shortcode(
	'forestas_testata',
	function () {
		$id = get_the_ID();
		if ( ! $id ) {
			return '';
		}
		/*
		 * Sola intestazione, come le pagine di Drupal con un layout proprio senza hero (News): il titolo
		 * scuro con il filo sopra (sase-container sase-heading-has-decoration, h1.sase-h1), poi il percorso,
		 * come in tutte le pagine.
		 */
		if ( get_post_meta( $id, FORESTAS_META_TESTATA, true ) === 'titolo' ) {
			return sprintf(
				'<div class="forestas-intestazione forestas-sezione-%1$s"><h1 class="forestas-intestazione-titolo">%2$s</h1></div>',
				esc_attr( forestas_sezione_pagina( $id ) ),
				esc_html( get_the_title( $id ) )
			) . forestas_percorso( $id );
		}
		$id_immagine = (int) get_post_thumbnail_id( $id );
		$immagine    = $id_immagine
			? forestas_framed_image( $id_immagine, 'hero', 'full', [ 'class' => 'forestas-testata-sfondo', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ] )
			: '';
		// Il Riassunto scritto, non quello che WordPress ricava dal testo quando il campo è vuoto
		// (nascosto, come fa WordPress, finché un contenuto protetto chiede la password)
		$sottotitolo = post_password_required( $id ) ? '' : trim( (string) get_post_field( 'post_excerpt', forestas_shown_post( $id ) ?? $id ) );
		// Una news (oc:8759) ha in più la data sotto il titolo; news, eventi e «da sapere» il colore della loro sezione. La
		// categoria e le tipologie, che la sase-hero di Drupal ha sopra il titolo, stanno nella pagina con i tag (oc:9214,
		// forestas_terms_html())
		$tipo      = get_post_type( $id );
		$news      = $tipo === 'post';
		$sezione   = FORESTAS_TYPE_SECTIONS[ $tipo ] ?? forestas_sezione_pagina( $id );
		// Sopra il titolo di un evento c'è «Eventi», come la sase-hero di Drupal (categoria del tipo)
		$etichetta = $tipo === 'evento' ? esc_html( forestas_testo( 'Eventi', 'Events' ) ) : '';
		return sprintf(
			'<div class="forestas-testata forestas-sezione-%1$s%2$s">%3$s%4$s<div class="forestas-testata-testo"%9$s>%7$s<span class="forestas-testata-filo" aria-hidden="true"></span><h1 class="forestas-testata-titolo">%5$s</h1>%8$s%6$s</div></div>',
			esc_attr( $sezione ),
			$immagine ? '' : ' forestas-testata-senza-immagine',
			$immagine,
			// Argomento, non pezzo del formato: un «%» nei credits scritti dalla redazione romperebbe sprintf
			forestas_credits_immagine( $id_immagine ),
			esc_html( get_the_title( $id ) ),
			$sottotitolo !== '' ? '<p class="forestas-testata-sottotitolo">' . esc_html( $sottotitolo ) . '</p>' : '',
			$etichetta !== '' ? '<p class="forestas-testata-tipologia">' . $etichetta . '</p>' : '',
			$news ? '<p class="forestas-testata-data"><i class="fas fa-calendar-edit" aria-hidden="true"></i> ' . forestas_news_data( $id ) . '</p>' : '',
			forestas_attributo_lingua( $id )
		) . forestas_percorso( $id );
	}
);

/*
 * «Credits foto» della testata, come nel tema Drupal (media--image--testata-pagina.html.twig): il pulsante unico del
 * plugin wp-package (wmwp_photo_credits_html(), oc:9190), che mostra e nasconde «Autore foto» e «Credits immagine»;
 * aspetto e icone li dà lo stile del child (.wmwp-credits). Nascosti all'apertura; niente pulsante se l'immagine non
 * ha né autore né credits. Qui si leggono solo i valori: da un allegato di WordPress per id, o già letti dalla foto
 * dello shard.
 */
function forestas_credits_immagine( $immagine ): string {
	// Un allegato di WordPress per id, oppure i dati di una foto dello shard (dettaglio di un ente, oc:8990):
	// [ 'autore' => …, 'credits' => …, 'chiave' => … ]
	if ( is_array( $immagine ) ) {
		$autore  = (string) ( $immagine['autore'] ?? '' );
		$credits = (string) ( $immagine['credits'] ?? '' );
		$chiave  = (string) ( $immagine['chiave'] ?? 'dettaglio' );
	} else {
		$immagine = (int) $immagine;
		if ( ! $immagine ) {
			return '';
		}
		$autore  = (string) get_post_meta( $immagine, FORESTAS_META_AUTORE, true );
		$credits = (string) get_post_meta( $immagine, FORESTAS_META_CREDITS, true );
		$chiave  = (string) $immagine;
	}
	return wmwp_photo_credits_html( $autore, $credits, $chiave );
}

/*
 * Corpo di una pagina di testo: il testo (forestas_testo_importato) con gli accordion sopra o sotto, poi allegati e galleria, nella colonna
 * di 960px del tema Drupal. Lo shortcode dentro il testo che mostra non si ripete. Se la pagina è protetta da password,
 * al posto di tutto c'è il modulo di WordPress.
 */
add_shortcode(
	'forestas_pagina_testo',
	function () {
		static $in_corso = false;
		$id = get_the_ID();
		if ( ! $id || $in_corso ) {
			return ''; // lo shortcode dentro il testo che mostra: niente seconda copia di allegati e galleria
		}
		$in_corso = true;
		$html     = '<div class="forestas-pagina-testo">' . ( post_password_required( $id ) ? get_the_password_form( $id ) : forestas_accordion_html( $id, 'before' ) . forestas_testo_importato( $id ) . forestas_accordion_html( $id, 'after' ) . forestas_allegati( $id ) . forestas_galleria( $id ) ) . '</div>';
		$in_corso = false;
		return $html;
	}
);

/*
 * Testo di una pagina o di una news. Finché è quello scritto dalla sincronizzazione (la sua impronta è in
 * _wpf_testo_drupal) si mostra così com'è: è già l'HTML che mostra Drupal, filtrato all'import come il suo
 * «filtered_html». I filtri di the_content lo cambierebbero: wpautop fa di due <br> di fila un nuovo
 * paragrafo e mette in un paragrafo il testo dei blockquote, wptexturize cambia apostrofi e virgolette,
 * paragraph_fix di Impreza toglie il <br> dopo una «]» (nelle FAQ, dopo «[...]»). Un testo modificato in
 * WordPress passa invece per the_content, che serve all'editor classico (salva i paragrafi come righe
 * vuote). Se quel testo contiene lo shortcode che lo mostra, non lo si mostra di nuovo.
 */
function forestas_testo_importato( int $id ): string {
	static $in_corso = false;
	if ( $in_corso ) {
		return '';
	}
	$in_corso = true;
	$testo    = (string) get_post_field( 'post_content', forestas_shown_post( $id ) ?? $id ); // in anteprima quello appena scritto (oc:9212)
	$html     = md5( $testo ) === get_post_meta( $id, FORESTAS_META_TESTO_DRUPAL, true ) ? $testo : apply_filters( 'the_content', $testo );
	$in_corso = false;
	return forestas_scroll_tables( $html );
}

/*
 * Dimensione di un file scritta come la scrive Drupal (format_size): byte, KB, MB o GB con al più due
 * decimali e il punto, «86.74 KB».
 */
function forestas_dimensione_file( int $byte ): string {
	if ( $byte < 1024 ) {
		return $byte . ' bytes';
	}
	foreach ( [ 'KB', 'MB' ] as $unita ) {
		$byte /= 1024;
		if ( $byte < 1024 ) {
			return round( $byte, 2 ) . ' ' . $unita;
		}
	}
	return round( $byte / 1024, 2 ) . ' GB';
}

/*
 * Allegati, come nel tema Drupal (field--field-allegati-media e file-link): titolo «Allegati», poi per ogni
 * file il testo del link (la descrizione del documento su Drupal, o il nome del file) e, sotto, l'icona
 * del file nel colore del marchio con formato e dimensione. Li mostrano [forestas_pagina_testo] e
 * [forestas_news] sotto il testo. A differenza di Drupal si aprono in una nuova finestra, e senza `download`, che li
 * farebbe scaricare (oc:9163).
 */
function forestas_allegati( int $pagina ): string {
	$voci = '';
	foreach ( forestas_meta_ids( $pagina, FORESTAS_META_ALLEGATI ) as $id ) {
		$file = get_attached_file( $id );
		if ( ! $file ) {
			continue;
		}
		$voci .= sprintf(
			'<li><a class="forestas-file" href="%s" target="_blank" rel="noopener"><span class="forestas-file__descrizione">%s</span><span class="forestas-file__info"><i class="far fa-file forestas-file__icona" aria-hidden="true"></i> %s - %s</span>%s</a></li>',
			esc_url( wp_get_attachment_url( $id ) ),
			esc_html( get_the_title( $id ) ),
			esc_html( strtoupper( pathinfo( $file, PATHINFO_EXTENSION ) ) ),
			esc_html( is_readable( $file ) ? forestas_dimensione_file( (int) filesize( $file ) ) : '' ),
			forestas_new_window_note()
		);
	}
	return $voci === '' ? '' : sprintf(
		'<section class="forestas-allegati"><h2 class="forestas-allegati-titolo">%s</h2><ul>%s</ul></section>',
		esc_html( forestas_testo( 'Allegati', 'Attachments' ) ),
		$voci
	);
}

/*
 * Galleria, come nel tema Drupal (field--field-galleria-media e field--field-block-with-title-base): titolo
 * «Photogallery» con il filo colorato a sinistra, griglia di miniature quadrate (3 colonne su telefono, 4
 * da tablet); al passaggio del mouse la lente di Blazy. Il clic apre la lightbox di Drupal
 * (slick_lightbox) sull'immagine intera, con la didascalia configurata nel formatter della galleria:
 * testo alternativo, poi autore e credits dell'immagine. Link e didascalia nascosta hanno le classi e gli
 * attributi di blazy.html.twig, che lo script del modulo legge (assets/js/galleria-lightbox.js). La mostra
 * [forestas_pagina_testo] e [forestas_news] sotto gli allegati (nelle news, dopo i collegamenti).
 */
function forestas_galleria( int $pagina ): string {
	$voci      = '';
	$posizione = 0;
	// Un'immagine tolta dalla libreria resta nel meta finché la pagina non si risalva: si salta
	foreach ( forestas_meta_ids( $pagina, FORESTAS_META_GALLERIA ) as $id ) {
		$miniatura = forestas_framed_image( $id, 'gallery', 'medium', [ 'loading' => 'lazy' ] );
		if ( $miniatura === '' ) {
			continue;
		}
		$voci .= sprintf(
			'<li><a href="%1$s" class="blazy__slick-lightbox" data-slick-lightbox-trigger data-b-delta="%2$d">%3$s<span class="forestas-galleria__lente" aria-hidden="true"></span></a>'
			. '<div class="visually-hidden"><p>%4$s</p><em class="auth">%5$s</em><em class="cred">%6$s</em></div></li>',
			// Il file originale, come su Drupal (box_style vuoto), non la copia ridotta «-scaled» di WordPress
			esc_url( (string) ( wp_get_original_image_url( $id ) ?: wp_get_attachment_image_url( $id, 'full' ) ) ),
			$posizione++,
			$miniatura,
			esc_html( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
			esc_html( forestas_gallery_author( (string) get_post_meta( $id, FORESTAS_META_AUTORE, true ) ) ),
			esc_html( (string) get_post_meta( $id, FORESTAS_META_CREDITS, true ) )
		);
	}
	if ( $voci === '' ) {
		return '';
	}
	forestas_galleria_lightbox();
	// Etichette per i pulsanti della lightbox, che la libreria ha solo in inglese (assets/js/galleria-lightbox.js)
	return sprintf(
		'<section class="forestas-galleria"><h2 class="forestas-galleria-titolo">%1$s</h2><ul data-slick-lightbox-gallery data-precedente="%2$s" data-successivo="%3$s" data-chiudi="%4$s">%5$s</ul></section>',
		esc_html( forestas_testo( 'Galleria fotografica', 'Photogallery' ) ),
		esc_attr( forestas_testo( 'Precedente', 'Previous' ) ),
		esc_attr( forestas_testo( 'Successiva', 'Next' ) ),
		esc_attr( forestas_testo( 'Chiudi', 'Close' ) ),
		$voci
	);
}

/*
 * File della lightbox, solo nelle pagine con una galleria: i CSS dei moduli Slick hanno regole globali
 * (assets/vendor/drupal-slick/README.md). Stesso ordine delle librerie di Drupal: Slick, CSS dei moduli,
 * slick-lightbox, poi il caricamento del modulo.
 */
function forestas_galleria_lightbox(): void {
	$base     = get_stylesheet_directory_uri() . '/assets/vendor/';
	$versione = forestas_versione();
	wp_enqueue_style( 'slick', $base . 'slick/slick.css', [], '1.8.1' );
	wp_enqueue_style( 'drupal-slick-module', $base . 'drupal-slick/slick.module.css', [ 'slick' ], $versione );
	wp_enqueue_style( 'drupal-slick-theme', $base . 'drupal-slick/slick.theme.css', [ 'drupal-slick-module' ], $versione );
	wp_enqueue_style( 'drupal-slick-skin', $base . 'drupal-slick/slick.theme--default.css', [ 'drupal-slick-theme' ], $versione );
	wp_enqueue_style( 'slick-lightbox', $base . 'slick-lightbox/slick-lightbox.css', [ 'drupal-slick-skin' ], '0.2.12' );
	wp_enqueue_style( 'drupal-slick-lightbox', $base . 'drupal-slick/slick-lightbox.module.css', [ 'slick-lightbox' ], $versione );
	wp_enqueue_style( 'forestas-galleria-lightbox', get_stylesheet_directory_uri() . '/assets/css/galleria-lightbox.css', [ 'drupal-slick-lightbox' ], $versione );
	wp_enqueue_script( 'slick', $base . 'slick/slick.min.js', [ 'jquery' ], '1.8.1', true );
	wp_enqueue_script( 'slick-lightbox', $base . 'slick-lightbox/slick-lightbox.min.js', [ 'slick' ], '0.2.12', true );
	wp_enqueue_script( 'forestas-galleria-lightbox', get_stylesheet_directory_uri() . '/assets/js/galleria-lightbox.js', [ 'slick-lightbox' ], $versione, true );
}

/*
 * Indirizzo della mappa di ripiego, quello scritto nel blocco di Drupal (MappaInterattivaBlock): si usa solo se il plugin
 * wp-package non dà la webapp dello shard (plugin spento o shard non configurato).
 */
const FORESTAS_MAPPA_URL = 'https://32.app.webmapp.it/#/map';

/**
 * Indirizzo dell'iframe della pagina «Mappa interattiva» (oc:8969): la webapp dello shard configurato nel plugin
 * (`wmwp_webapp_url()`, `https://<app ID>.<shard>.webmapp.it/` o il campo «Webapp»), sulla mappa (`#/map`, come l'iframe
 * di Drupal), con il focus sull'elemento se l'indirizzo della pagina ha `?track=<id>` o `?poi=<id>` (id dello shard,
 * dal pulsante «Vedi sulla mappa interattiva» del dettaglio), come `/mappa-interattiva?id=<nid>` di Drupal, o con un
 * layer aperto se ha `?layer=<id>` (pulsante delle aree della home). Un id più
 * lungo di 10 cifre non è un id: niente focus.
 *
 * @param array<string, mixed> $parametri Parametri della richiesta ($_GET).
 */
function forestas_mappa_url( array $parametri ): string {
	if ( ! function_exists( 'wmwp_webapp_url' ) || '' === wmwp_webapp_url() ) {
		return FORESTAS_MAPPA_URL;
	}
	// ?layer=<id>: il layer aperto, dal pulsante delle aree della home (oc:9005)
	foreach ( [ 'track', 'poi', 'layer' ] as $tipo ) {
		$id = isset( $parametri[ $tipo ] ) && is_scalar( $parametri[ $tipo ] ) && preg_match( '/^[1-9][0-9]{0,9}$/', (string) $parametri[ $tipo ] ) ? (int) $parametri[ $tipo ] : 0;
		if ( $id > 0 ) {
			return wmwp_webapp_url( $tipo, $id );
		}
	}
	return wmwp_webapp_url() . '#/map';
}

/*
 * Mappa interattiva come su Drupal (oc:8758): il percorso, il titolo della pagina nascosto alla vista, poi
 * il blocco «mappa_interattiva» del tema (block--mappa-interattiva.html.twig): titolo nascosto, barra con
 * i pulsanti per allargare la mappa a tutto schermo e tornare indietro, iframe dell'app.
 */
add_shortcode(
	'forestas_mappa',
	function () {
		$id = get_the_ID();
		if ( ! $id ) {
			return '';
		}
		wp_enqueue_script( 'forestas-mappa', get_stylesheet_directory_uri() . '/assets/js/mappa.js', [], forestas_versione(), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		$titolo = get_the_title( $id );
		return sprintf(
			// Il pulsante che allarga la mappa sta nella riga del percorso, non in una barra sopra la mappa come su
			// Drupal: la barra toglieva 88px alla mappa (oc:8969). La barra resta per la mappa a schermo intero.
			'<h1 class="screen-reader-text">%2$s</h1>'
			. '<div class="forestas-mappa-testa">%1$s'
			. '<button type="button" id="mapExpander" class="forestas-pulsante forestas-pulsante--icona is-map-expander"><span>%4$s</span><i aria-hidden="true" class="far fa-expand-arrows forestas-pulsante__icona"></i></button>'
			. '</div>'
			. '<div class="forestas-mappa is-shrinked"><h2 class="screen-reader-text">%3$s</h2>'
			. '<div class="forestas-mappa__barra">'
			. '<button type="button" id="mapShrinker" class="forestas-pulsante forestas-pulsante--icona is-map-shrinker"><span>%5$s</span><i aria-hidden="true" class="far fa-compress-arrows-alt forestas-pulsante__icona"></i></button>'
			. '</div>'
			. '<div><iframe src="%6$s" scrolling="no" frameborder="0" marginheight="0px" marginwidth="0px" height="100%%" width="100%%" allowfullscreen="" title="%7$s"></iframe></div>'
			. '</div>',
			forestas_percorso( $id ),
			esc_html( $titolo ),
			esc_html( forestas_testo( "Mappa interattiva: cerca sentieri, itinerari, punti d'interesse", 'Interactive map: search for trails, routes, Point of Interest' ) ),
			esc_html( forestas_testo( 'Espandi la mappa', 'Expand map' ) ),
			esc_html( forestas_testo( 'Esci dalla modalità mappa a schermo intero', 'Minimize fullscreen map' ) ),
			esc_url( forestas_mappa_url( $_GET ) ), // phpcs:ignore WordPress.Security.NonceVerification -- solo lettura, id numerici
			esc_attr( forestas_testo( 'Mappa interattiva Sardegna Sentieri', 'Sardegna Sentieri interactive map' ) )
		);
	}
);

/*
 * Vecchi indirizzi di Drupal (301), che la sincronizzazione scrive in FORESTAS_META_ALIAS_DRUPAL: di una pagina
 * gli alias del suo nodo e dei nodi che rimpiazza (/pagina-base/privacy, /tutti-gli-eventi), di una news, un
 * evento o un «da sapere» il suo alias, anche con accenti o senza prefisso (/gradi_difficoltà), e per tutti
 * /node/<nid>; poi le pagine delle tipologie dei «da sapere» (/taxonomy/term/4707, FORESTAS_META_ALIAS_DRUPAL).
 * Prima il contenuto nella lingua della richiesta; altrimenti quello di un'altra lingua, portato nella lingua
 * corrente se ha la traduzione (oc:8760). Solo gli indirizzi che Drupal aveva: un altro 404 resta 404.
 * Priorità 9, prima di redirect_canonical: per un alias che finisce con una punteggiatura
 * (/da-sapere/vestiti-“-cipolla”) il core toglierebbe l'ultimo carattere e manderebbe a un altro 404.
 * Vale anche quando l'indirizzo è finito su un allegato con lo stesso slug: /da-vedere/ dopo che la pagina è
 * diventata /punti-di-interesse/ prendeva l'immagine da-vedere.jpg, e il core mandava al file (oc:8969).
 */
add_action(
	'template_redirect',
	function () {
		global $wp;
		if ( ! is_404() && ! is_attachment() ) {
			return;
		}
		// I parametri dell'indirizzo vecchio passano a quello nuovo (oc:9003: /da-vedere/?pg=2 e i filtri della griglia)
		$parametri = (string) wp_unslash( $_SERVER['QUERY_STRING'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passa a wp_safe_redirect, che controlla l'host
		$con       = fn( string $url ): string => '' === $parametri ? $url : $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . $parametri;
		$percorso = trim( strtolower( remove_accents( rawurldecode( (string) $wp->request ) ) ), '/' );
		// Gli alias di Drupal non hanno estensione né il prefisso wp-: un file statico mancante (immagine,
		// .xml, .php) o un indirizzo di WordPress non fa le tre ricerche sui meta
		if ( $percorso === '' || strlen( $percorso ) > 255 || str_starts_with( $percorso, 'wp-' ) || preg_match( '/\.[a-z0-9]{1,5}$/', $percorso ) ) {
			return;
		}
		// Il meta è un array serializzato: ogni percorso vi compare fra virgolette
		$cerca  = [ 'post_type' => [ 'page', ...FORESTAS_TIPI_IMPORTATI ], 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => [ [ 'key' => FORESTAS_META_ALIAS_DRUPAL, 'value' => '"' . $percorso . '"', 'compare' => 'LIKE' ] ] ];
		$pagine = get_posts( $cerca + [ 'suppress_filters' => false ] ) ?: get_posts( $cerca );
		if ( ! $pagine ) {
			// Le tipologie dei «da sapere» hanno una pagina: /taxonomy/term/<tid> e l'alias di Drupal (oc:8760)
			$termini = get_terms( [ 'taxonomy' => 'tipologia_da_sapere', 'hide_empty' => false, 'number' => 1, 'meta_query' => [ [ 'key' => FORESTAS_META_ALIAS_DRUPAL, 'value' => '"' . $percorso . '"', 'compare' => 'LIKE' ] ] ] );
			$link = is_array( $termini ) && $termini ? get_term_link( $termini[0] ) : null;
			if ( is_string( $link ) ) {
				wp_safe_redirect( $con( $link ), 301 );
				exit;
			}
			return;
		}
		$id = (int) apply_filters( 'wpml_object_id', (int) $pagine[0], get_post_type( (int) $pagine[0] ), true );
		wp_safe_redirect( $con( (string) get_permalink( $id ) ), 301 );
		exit;
	},
	9
);

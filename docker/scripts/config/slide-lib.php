<?php
/**
 * Slide della home da Drupal (oc:9005): il tipo «slide» del giro di import (import-lib.php). Ogni slide it/und di
 * Drupal (`slide_homepage`) è un post del tipo slide (registrato dal child, inc/slide-admin.php) con titolo
 * visualizzato, testo, immagine di sfondo, pulsante, categoria, ordine e «mostra nello slider»; le traduzioni inglesi
 * sono collegate in WPML. Finché la sincronizzazione è accesa vince Drupal: una slide importata e modificata o
 * eliminata in WordPress torna com'è su Drupal; una slide creata in WordPress non ha `_drupal_nid` e non si tocca.
 *
 * Le slide non hanno una pagina: nessun template, nessun prefisso, e non sono bersagli dei link delle altre pagine
 * (`linkable` false). Il controllo della copia non blocca un set sostituito per intero (lavoro normale della
 * redazione): blocca solo una copia senza nessuna slide da mostrare mentre WordPress ne ha (`block_when_empty`).
 */

require_once __DIR__ . '/import-lib.php';

// Sezione del sito dal nome del termine della categoria di Drupal (vocabolario delle slide): il colore del filetto.
// Le chiavi sono quelle di FORESTAS_SLIDE_SECTIONS del child
const WPF_SLIDE_SECTIONS = [
	'sentieri'           => 'trails',
	'itinerari'          => 'itineraries',
	'cammini'            => 'walks',
	'punti di interesse' => 'poi',
	'da vedere'          => 'poi',
	'da sapere'          => 'know',
	'news'               => 'news',
	'eventi'             => 'events',
];

/** Il tipo «slide» per wpf_import_sincronizza (import-lib.php). */
function wpf_slide_type(): array {
	return [
		'origine'          => 'slide',
		'riga'             => 'SLIDE',
		'nome'             => 'slide',
		'plurale'          => 'slide',
		'questo'           => 'la slide',
		'genere'           => [ 'nessuno' => 'nessuna slide scritta', 'pubblicati' => 'pubblicate', 'tolti' => 'state tolte', 'accettati' => 'accettate', 'sincronizzati' => 'sincronizzate' ],
		'post_type'        => 'slide',
		'prefisso'         => '',
		'schede'           => null,
		'pagina'           => null,
		'soglia_bozze'     => PHP_INT_MAX,
		'scarto_copia'     => PHP_INT_MAX,
		'conteggio'        => 'WPF_SLIDE_TEST_COUNT',
		'bundle'           => 'slide_homepage',
		'nodo'             => 'wpf_drupal_slide',
		'termini'          => 'wpf_slide_terms',
		'scrivi'           => 'wpf_slide_write',
		'template'         => null,
		'tassonomie'       => [],
		'block_when_empty' => true,
		'linkable'         => false,
	];
}

/** Le slide non hanno termini in WordPress: la categoria diventa la sezione (WPF_SLIDE_SECTIONS). */
function wpf_slide_terms( mysqli $db, array $dati, bool $prova ): array {
	return [
		'righe'    => [],
		'mancanti' => [],
	];
}

/** Sezione del sito per il nome di una categoria di Drupal, '' se non è una sezione nota. */
function wpf_slide_section( string $category ): string {
	return WPF_SLIDE_SECTIONS[ mb_strtolower( trim( $category ) ) ] ?? '';
}

/**
 * Crea o aggiorna una slide in una lingua (wpf_contenuto_scrivi).
 *
 * @param array $d da wpf_drupal_slide, con 'body' e 'collegamenti' già riscritti dal giro
 * @return array come wpf_contenuto_scrivi, più 'avvisi' => string[]
 */
function wpf_slide_write( int $nid, string $lang, array $d, ?WP_Post $post, ?int $id_it, array $termini, int $template, bool $prova, ?array $solo = null ): array {
	$link   = $d['collegamenti'][0] ?? null;
	$text   = is_array( $link ) ? (string) ( $link['titolo'] ?? '' ) : '';
	$url    = is_array( $link ) ? (string) ( $link['url'] ?? '' ) : '';
	$result = wpf_contenuto_scrivi(
		[
			'tipo'          => 'slide',
			'cosa'          => 'slide',
			'post'          => $post,
			'lingua'        => $lang,
			'slug'          => $d['slug'] ?? wpf_import_slug( $d ),
			'parent'        => 0,
			'id_it'         => $id_it,
			'voluti'        => [
				'post_title'   => trim( $d['titolo'] ),
				'post_content' => $d['body'],
				'post_status'  => $d['status'] ? 'publish' : 'draft',
				'post_excerpt' => '',
				'menu_order'   => (int) $d['order'],
			],
			'meta'          => [
				WPF_META_LINGUA               => $lang,
				WPF_META_NID                  => (string) $nid,
				WPF_META_LANGCODE             => $lang,
				WPF_META_TESTO_DRUPAL         => md5( $d['body'] ),
				FORESTAS_META_SLIDE_HEADING   => '' !== $d['heading'] ? $d['heading'] : null,
				// Un link senza testo su Drupal: wpf_import_collegamenti mette l'indirizzo come testo, il pulsante no
				FORESTAS_META_SLIDE_LINK_URL  => '' !== $url ? $url : null,
				FORESTAS_META_SLIDE_LINK_TEXT => '' !== $text && $text !== $url ? $text : null,
				FORESTAS_META_SLIDE_SECTION   => wpf_slide_section( $d['category'] ) ?: null,
				FORESTAS_META_SLIDE_VISIBLE   => $d['visible'] ? '1' : '0',
			],
			'media'         => [ 'immagine' => $d['immagine'] ? [ $d['immagine'] ] : [] ],
			'template'      => 0,
			'nome_template' => null,
			'termini'       => [],
		],
		$prova,
		$solo
	);
	return array_merge( $result, [ 'avvisi' => [] ] );
}

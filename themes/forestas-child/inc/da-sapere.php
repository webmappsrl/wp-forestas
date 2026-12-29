<?php
/**
 * Come si mostrano i «da sapere» (oc:8760): la pagina del contenuto, le pillole e l'elenco delle FAQ delle
 * schede di Da sapere (Canvas Fase 2, tavola 8), la pagina di una tipologia. L'import è
 * docker/scripts/config/da-sapere-lib.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Term meta delle tipologie scritti dall'import (WPF_TERM_META_* di da-sapere-lib.php)
const FORESTAS_TERM_META_IN_LISTA = 'wpf_mostra_in_lista'; // «1»: tipologia fra le pillole
const FORESTAS_TERM_META_PESO     = 'wpf_peso';            // ordine delle pillole
const FORESTAS_TERM_META_IMMAGINE = 'wpf_immagine';        // id dell'immagine della testata della tipologia
// Contenuti per pagina della pagina di una tipologia (inc/griglie.php, oc:9214)
const FORESTAS_TIPOLOGIA_PER_PAGINA = FORESTAS_ITEMS_PER_PAGE;

/**
 * Tipologie di un «da sapere», nell'ordine di Drupal (il delta di field_tipo_da_sapere, che l'import scrive
 * in term_order: la tassonomia ha «sort»), o alfabetico dopo un salvataggio dal pannello (oc:9212). Drupal le mostra tutte, nella card e nella testata.
 *
 * @return WP_Term[]
 */
function forestas_da_sapere_tipologie( int $id ): array {
	$termini = wp_get_object_terms( $id, 'tipologia_da_sapere', [ 'orderby' => 'term_order' ] );
	return is_array( $termini ) ? $termini : [];
}

/** Il riquadro delle categorie nell'editor: caselle da spuntare. Una categoria nuova si crea da «Da sapere → Categorie». */
function forestas_da_sapere_categories_box( WP_Post $post ): void {
	$name = 'tipologia_da_sapere';
	// Il valore vuoto c'è sempre: senza, togliere l'ultima spunta non cambierebbe niente
	printf( '<input type="hidden" name="tax_input[%1$s][]" value="0"><div role="group" aria-label="%2$s"><ul class="categorychecklist form-no-clear">', esc_attr( $name ), esc_attr( get_taxonomy( $name )->labels->name ) );
	wp_terms_checklist( $post->ID, [ 'taxonomy' => $name, 'checked_ontop' => false ] );
	printf( '</ul></div><p class="description">%s</p>', esc_html( forestas_testo( 'Decide in quale parte della pagina «Da sapere» si vede.', 'It decides in which part of the “Good to know” page it is shown.' ) ) );
}

/**
 * Le categorie scelte nel riquadro. I nomi scritti a mano, da una pagina aperta prima che ci fossero le caselle, valgono solo se
 * la categoria esiste.
 *
 * @param array|string $terms
 * @return list<int>
 */
function forestas_da_sapere_category_ids( string $taxonomy, $terms ): array {
	$ids = is_array( $terms ) ? array_map( 'intval', $terms ) : taxonomy_meta_box_sanitize_cb_input( $taxonomy, $terms );
	return array_values( array_filter( $ids, 'is_int' ) );
}

/*
 * Pagina del «da sapere»: su Drupal il tipo non ha un template suo, quindi il layout predefinito del nodo
 * dentro la testata delle pagine (core.entity_view_display.node.da_sapere.full): testo, allegati, galleria.
 * In più i tag, che in quel layout non c'erano (oc:9214).
 */
add_shortcode(
	'forestas_da_sapere',
	function () {
		static $in_corso = false;
		$id = get_the_ID();
		if ( ! $id || $in_corso ) {
			return '';
		}
		$in_corso = true;
		$html     = do_shortcode( '[forestas_testata]' ) . forestas_corpo_contenuto( $id, forestas_terms_html( $id ) );
		$in_corso = false;
		return $html;
	}
);

/*
 * Pillole di sentieristica (wireframe, tavola 8; da_sapere_le_altre_categorie di Drupal): le tipologie con
 * la spunta «Mostra in lista Da sapere», in ordine di peso, ciascuna verso la sua pagina. La spunta si
 * cambia dalla schermata del termine.
 */
function forestas_da_sapere_pillole( int $livello = 3 ): string {
	$termini = get_terms(
		[
			'taxonomy'   => 'tipologia_da_sapere',
			'hide_empty' => false,
			'meta_query' => [ [ 'key' => FORESTAS_TERM_META_IN_LISTA, 'value' => '1' ] ],
		]
	);
	if ( ! is_array( $termini ) || ! $termini ) {
		return '';
	}
	usort( $termini, fn( $a, $b ) => (int) get_term_meta( $a->term_id, FORESTAS_TERM_META_PESO, true ) <=> (int) get_term_meta( $b->term_id, FORESTAS_TERM_META_PESO, true ) );
	$voci = '';
	foreach ( $termini as $t ) {
		$voci .= sprintf( '<li><h%3$d class="forestas-pillola"><a href="%1$s"><i class="fal fa-book-open" aria-hidden="true"></i>%2$s</a></h%3$d></li>', esc_url( get_term_link( $t ) ), esc_html( $t->name ), $livello );
	}
	return '<ul class="forestas-pillole" role="list">' . $voci . '</ul>';
}

/*
 * Campi della tipologia nella schermata del termine, come il form del termine di Drupal (nome e
 * descrizione sono quelli nativi): l'immagine della testata della sua pagina, la spunta «Mostra in lista
 * Da sapere» (le pillole) e l'ordine fra le pillole (il peso, che su Drupal si cambia trascinando i
 * termini nell'elenco del vocabolario).
 */
add_action(
	'tipologia_da_sapere_edit_form_fields',
	function ( WP_Term $termine ) {
		wp_enqueue_media();
		wp_nonce_field( 'forestas_tipologia', 'forestas_tipologia_nonce' );
		// Come per i contenuti (forestas_riquadro_avviso): con la sincronizzazione accesa i valori di Drupal vincono
		if ( forestas_sincronizzazione_accesa() && get_term_meta( $termine->term_id, FORESTAS_TERM_META_DRUPAL, true ) !== '' ) {
			printf(
				'<tr class="form-field"><td colspan="2"><p class="notice notice-info inline">%s</p></td></tr>',
				esc_html( forestas_testo( 'Questa categoria è ancora collegata al vecchio sito: nome, descrizione, immagine, spunta delle pillole e ordine vengono aggiornati da lì in automatico, e le modifiche fatte qui si perdono.', 'This category is still linked to the old site: name, description, image, tips checkbox and order are updated from there automatically, and changes made here are lost.' ) )
			);
		}
		$immagine = (int) get_term_meta( $termine->term_id, FORESTAS_TERM_META_IMMAGINE, true );
		printf(
			'<tr class="form-field"><th scope="row">%1$s</th><td><div class="forestas-termine-immagine">%2$s</div><input type="hidden" name="forestas_immagine" value="%3$s"><p><button type="button" class="button forestas-termine-scegli">%4$s</button> <button type="button" class="button-link forestas-termine-togli"%5$s>%6$s</button></p><p class="description">%7$s</p></td></tr>',
			esc_html( forestas_testo( 'Immagine', 'Image' ) ),
			$immagine ? wp_get_attachment_image( $immagine, 'medium' ) : '',
			$immagine ? (string) $immagine : '',
			esc_html( forestas_testo( 'Scegli immagine', 'Choose image' ) ),
			$immagine ? '' : ' hidden',
			esc_html( forestas_testo( 'Togli', 'Remove' ) ),
			esc_html( forestas_testo( 'Sfondo della testata nella pagina della categoria.', 'Header background of the category page.' ) )
		);
		printf(
			'<tr class="form-field"><th scope="row">%1$s</th><td><label><input type="checkbox" name="forestas_in_lista" value="1"%2$s> %3$s</label></td></tr>',
			esc_html( forestas_testo( 'Pillole di sentieristica', 'Hiking tips' ) ),
			checked( get_term_meta( $termine->term_id, FORESTAS_TERM_META_IN_LISTA, true ), '1', false ),
			esc_html( forestas_testo( 'Mostra la categoria fra le pillole della pagina Da sapere', 'Show this category among the tips of the Good to know page' ) )
		);
		printf(
			'<tr class="form-field"><th scope="row"><label for="forestas-peso">%1$s</label></th><td><input type="number" id="forestas-peso" name="forestas_peso" value="%2$s" step="1" style="width:6em"><p class="description">%3$s</p></td></tr>',
			esc_html( forestas_testo( 'Ordine', 'Order' ) ),
			esc_attr( (string) (int) get_term_meta( $termine->term_id, FORESTAS_TERM_META_PESO, true ) ),
			esc_html( forestas_testo( 'Posizione fra le pillole: prima i numeri più bassi.', 'Position among the tips: lower numbers first.' ) )
		);
		?>
		<script>
		( function () {
			var riga = document.querySelector( '.forestas-termine-immagine' ).closest( 'td' );
			var campo = riga.querySelector( '[name="forestas_immagine"]' );
			var anteprima = riga.querySelector( '.forestas-termine-immagine' );
			var togli = riga.querySelector( '.forestas-termine-togli' );
			var finestra;
			riga.querySelector( '.forestas-termine-scegli' ).addEventListener( 'click', function () {
				finestra = finestra || wp.media( { library: { type: 'image' }, multiple: false } );
				finestra.off( 'select' ).on( 'select', function () {
					var scelta = finestra.state().get( 'selection' ).first().toJSON();
					var url = ( scelta.sizes && scelta.sizes.medium ? scelta.sizes.medium : scelta ).url;
					campo.value = scelta.id;
					anteprima.innerHTML = '';
					var img = document.createElement( 'img' );
					img.src = url;
					img.alt = '';
					anteprima.appendChild( img );
					togli.hidden = false;
				} );
				finestra.open();
			} );
			togli.addEventListener( 'click', function () {
				campo.value = '';
				anteprima.innerHTML = '';
				togli.hidden = true;
			} );
		} )();
		</script>
		<?php
	}
);
add_action(
	'edited_tipologia_da_sapere',
	function ( int $id ) {
		if ( ! isset( $_POST['forestas_tipologia_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['forestas_tipologia_nonce'] ), 'forestas_tipologia' ) ) {
			return;
		}
		empty( $_POST['forestas_in_lista'] ) ? delete_term_meta( $id, FORESTAS_TERM_META_IN_LISTA ) : update_term_meta( $id, FORESTAS_TERM_META_IN_LISTA, '1' );
		update_term_meta( $id, FORESTAS_TERM_META_PESO, (string) (int) ( $_POST['forestas_peso'] ?? 0 ) );
		$immagine = absint( $_POST['forestas_immagine'] ?? 0 );
		$immagine && wp_attachment_is_image( $immagine ) ? update_term_meta( $id, FORESTAS_TERM_META_IMMAGINE, (string) $immagine ) : delete_term_meta( $id, FORESTAS_TERM_META_IMMAGINE );
	}
);

/*
 * Pagina di una tipologia (/tipologia-da-sapere-argomenti/<termine>, termine_tassonomia_da_sapere di
 * Drupal): 12 per pagina, prima quelli «In evidenza» (oc:9214) e «Sempre in cima» (menu_order), poi i più recenti per data di
 * creazione su Drupal, come la View (sticky, created). Il template è taxonomy-tipologia_da_sapere.php.
 */
add_action(
	'pre_get_posts',
	function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_tax( 'tipologia_da_sapere' ) ) {
			$q->set( 'post_type', 'da_sapere' );
			$q->set( 'posts_per_page', FORESTAS_TIPOLOGIA_PER_PAGINA );
			$q->set( 'orderby', [ 'menu_order' => 'DESC', 'date' => 'DESC', 'ID' => 'ASC' ] );
			$q->set( 'forestas_featured_first', true ); // prima quelli «In evidenza» (inc/griglie.php, oc:9214)
		}
	}
);

/** Titolo di «Tutti i Da sapere», l'archivio del tipo (archive-da_sapere.php, oc:9214). */
function forestas_da_sapere_archive_title(): string {
	return forestas_testo( 'Tutti i Da sapere', 'All good to know' );
}

/**
 * Griglia di «Tutti i Da sapere»: tutti, dal più recente, con le card e la colonna dei filtri di «Tutte le news».
 *
 * @return array<string, mixed>
 */
function forestas_da_sapere_archive_grid(): array {
	return [
		'tipo'       => 'da_sapere',
		'tassonomia' => 'tipologia_da_sapere',
		'quanti'     => FORESTAS_ITEMS_PER_PAGE,
		'paginata'   => true,
		'variante'   => 'immagine',
		'filtri'     => [
			[ 'campo' => 'tipologia', 'titolo' => FORESTAS_FILTER_TITLES['tipologia'] ],
			[ 'campo' => 'tag', 'titolo' => FORESTAS_FILTER_TITLES['tag'] ],
		],
	];
}

/*
 * Sull'archivio dei «da sapere» il parametro ?tag= è solo del filtro della lista, che lo legge da sé (è il nome di prima di
 * oc:9239, ancora nei link salvati): lasciato alla query principale, WordPress tratterebbe la pagina anche come quella del tag,
 * con un 404 se il tag non esiste.
 */
add_filter(
	'request',
	function ( array $vars ): array {
		if ( ! is_admin() && 'da_sapere' === ( $vars['post_type'] ?? '' ) && empty( $vars['name'] ) && empty( $vars['da_sapere'] ) ) {
			unset( $vars['tag'] );
		}
		return $vars;
	}
);
add_action(
	'pre_get_posts',
	function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'da_sapere' ) ) {
			$q->set( 'posts_per_page', FORESTAS_ITEMS_PER_PAGE );
		}
	}
);
add_filter( 'post_type_archive_title', fn( $title, $type ) => 'da_sapere' === $type ? forestas_da_sapere_archive_title() : $title, 10, 2 );

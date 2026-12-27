<?php
/**
 * Filtro «Traduzione inglese» negli elenchi di news, pagine, eventi, «Da sapere» e slide (oc:9212): cosa manca in inglese, cosa è
 * rimasto indietro rispetto all'italiano. Ogni contenuto sta in una sola voce.
 *
 * WPML non ha un filtro per stato della traduzione da chiamare in una query: si leggono le sue tabelle. Se un
 * aggiornamento le cambiasse il filtro non compare (forestas_translation_filter_ready()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_TRANSLATION_FILTER_TYPES = [ 'post', 'page', 'evento', 'da_sapere', 'slide' ];

/** Parametro nell'indirizzo dell'elenco e nella query. */
const FORESTAS_TRANSLATION_FILTER = 'forestas_english';

/** Stato «completa» di WPML (ICL_TM_COMPLETE) in icl_translation_status. */
const FORESTAS_TRANSLATION_COMPLETE = 10;

/** @return array<string, string> Valore nell'indirizzo → voce della tendina. */
function forestas_translation_filter_options(): array {
	return [
		'with'     => forestas_testo( 'Con inglese', 'With English' ),
		'without'  => forestas_testo( 'Senza inglese', 'Without English' ),
		'outdated' => forestas_testo( 'Inglese da aggiornare', 'English to update' ),
	];
}

/** Vero se le tabelle di WPML hanno le colonne che il filtro legge. */
function forestas_translation_filter_ready( string $prefix ): bool {
	static $ready = [];
	if ( ! isset( $ready[ $prefix ] ) ) {
		global $wpdb;
		$columns          = [
			'icl_translations'       => [ 'translation_id', 'element_type', 'element_id', 'trid', 'language_code' ],
			'icl_translation_status' => [ 'translation_id', 'status', 'needs_update' ],
		];
		$ready[ $prefix ] = true;
		$suppressed       = $wpdb->suppress_errors(); // una tabella che manca è un caso previsto, non un errore da registrare
		foreach ( $columns as $table => $needed ) {
			$found            = $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $prefix . $table ) );
			$ready[ $prefix ] = $ready[ $prefix ] && ! array_diff( $needed, $found );
		}
		$wpdb->suppress_errors( $suppressed );
	}
	return $ready[ $prefix ];
}

/** Vero con WPML acceso e il pannello in italiano: sugli altri elenchi «senza inglese» non vuol dire niente. */
function forestas_translation_filter_enabled(): bool {
	global $wpdb;
	return has_filter( 'wpml_object_id' )
		&& apply_filters( 'wpml_current_language', null ) === apply_filters( 'wpml_default_language', null )
		&& forestas_translation_filter_ready( $wpdb->prefix );
}

function forestas_translation_filter_select( string $post_type ): void {
	if ( ! in_array( $post_type, FORESTAS_TRANSLATION_FILTER_TYPES, true ) || ! forestas_translation_filter_enabled() ) {
		return;
	}
	$current = sanitize_key( wp_unslash( $_GET[ FORESTAS_TRANSLATION_FILTER ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- filtro di un elenco, sola lettura
	printf(
		'<label class="screen-reader-text" for="forestas-english">%1$s</label><select id="forestas-english" name="%2$s"><option value="">%3$s</option>',
		esc_html( forestas_testo( 'Traduzione inglese', 'English translation' ) ),
		esc_attr( FORESTAS_TRANSLATION_FILTER ),
		esc_html( forestas_testo( 'Traduzione inglese: tutte', 'English translation: all' ) )
	);
	foreach ( forestas_translation_filter_options() as $value => $label ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'forestas_translation_filter_select' );

// Il valore dell'indirizzo vale solo per la query dell'elenco
add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( 'edit.php' !== ( $GLOBALS['pagenow'] ?? '' ) || ! is_admin() || ! $query->is_main_query() || empty( $_GET[ FORESTAS_TRANSLATION_FILTER ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- filtro di un elenco, sola lettura
			return;
		}
		$query->set( FORESTAS_TRANSLATION_FILTER, sanitize_key( wp_unslash( $_GET[ FORESTAS_TRANSLATION_FILTER ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		// La cache delle query di WordPress si svuota quando cambia un contenuto, non quando WPML cambia uno stato
		$query->set( 'cache_results', false );
	}
);

function forestas_translation_filter_where( string $where, WP_Query $query ): string {
	$value = $query->get( FORESTAS_TRANSLATION_FILTER );
	if ( ! is_string( $value ) || ! isset( forestas_translation_filter_options()[ $value ] )
		|| ! in_array( $query->get( 'post_type' ) ?: 'post', FORESTAS_TRANSLATION_FILTER_TYPES, true )
		|| ! forestas_translation_filter_enabled() ) {
		return $where;
	}
	global $wpdb;
	// Vero se il contenuto ha una traduzione inglese con questa condizione; nel cestino è come se non ci fosse
	$english  = fn( string $condition ): string => "EXISTS (
		SELECT 1 FROM {$wpdb->prefix}icl_translations original
		JOIN {$wpdb->prefix}icl_translations english ON english.trid = original.trid AND english.element_type = original.element_type AND english.language_code = '" . FORESTAS_TERM_ENGLISH_LANGUAGE . "'
		JOIN {$wpdb->posts} translated ON translated.ID = english.element_id AND translated.post_status NOT IN ( 'trash', 'auto-draft' )
		LEFT JOIN {$wpdb->prefix}icl_translation_status translation ON translation.translation_id = english.translation_id
		WHERE original.element_id = {$wpdb->posts}.ID AND original.element_type = CONCAT( 'post_', {$wpdb->posts}.post_type ) AND {$condition}
	)";
	$online   = "translated.post_status = 'publish'";
	$without  = "( NOT {$english( '1 = 1' )} OR ( {$wpdb->posts}.post_status = 'publish' AND NOT {$english( $online )} ) )";
	$outdated = $english( "{$online} AND ( translation.needs_update = 1 OR translation.status <> " . FORESTAS_TRANSLATION_COMPLETE . ' )' );
	$parts    = [
		'without'  => $without,
		'outdated' => $outdated,
		'with'     => "NOT {$without} AND NOT {$outdated}",
	];
	return "{$where} AND {$parts[ $value ]}";
}
add_filter( 'posts_where', 'forestas_translation_filter_where', 10, 2 );

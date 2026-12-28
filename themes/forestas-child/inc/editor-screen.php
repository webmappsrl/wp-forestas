<?php
/**
 * Ciò che un redattore non vede nelle schermate del pannello (oc:9212), perché non gli serve o può rovinare una pagina:
 * - nel riquadro «Lingua» di WPML restano la lingua del contenuto e il collegamento alla traduzione. Spariscono i comandi che
 *   cambiano una pagina con un clic («Sovrascrivi con il contenuto in Italiano», «Duplica», cambio di lingua, «Questa è una
 *   traduzione di») e quelli di chi gestisce le traduzioni (editor da usare, priorità, media);
 * - in «Meta tags SEO» restano titolo e descrizione: «noindex» in «Robots» toglierebbe la pagina da Google;
 * - gli avvisi per chi amministra, che un redattore non può risolvere.
 *
 * Si nascondono con il CSS e non si tolgono: WPML e Impreza leggono i loro valori a ogni salvataggio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Aggiornamento di WordPress, recensione di AccessiYes, novità e chiave di WPML, e il suo invito alla tabella delle categorie, che a un redattore apre un'altra pagina. */
const FORESTAS_EDITOR_HIDDEN_NOTICES = '.update-nag, .otgs-notice[data-group="taxonomy-term-help-notices"], .cya11y-review-notice-wrap, .wpml-tea-upgrade-compact-notice, .wpml-notices-list, .notice:has(.wpml-site-key-notice-container)';

const FORESTAS_EDITOR_HIDDEN_SEO = '#us_seo_settings [data-name="us_meta_robots"], #us_seo_settings [data-name="us_meta_itemtype"]';

/** Nel riquadro resta ciò che è elencato qui: un comando aggiunto da un aggiornamento di WPML non compare da solo. */
const FORESTAS_LANGUAGE_BOX_HIDDEN = '#icl_div .inside > :not(.forestas-language):not(#icl_translate_options), #translation-editor-post-settings, #icl-translation-dashboard, #icl_untranslated_table tr > :nth-child(3)';

function forestas_editor_hidden_parts(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	$post   = $GLOBALS['post'] ?? null;
	$hidden = implode( ', ', [ FORESTAS_EDITOR_HIDDEN_NOTICES, FORESTAS_EDITOR_HIDDEN_SEO, FORESTAS_LANGUAGE_BOX_HIDDEN ] );
	if ( $post instanceof WP_Post && forestas_home_is_home_page( $post->ID ) ) {
		$hidden .= ', #icl_div, label[for="icl_div-hide"]';
	}
	echo '<style>' . $hidden . ' { display: none !important; }</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- selettori fissi
}
add_action( 'admin_head', 'forestas_editor_hidden_parts' );

/** La lingua si legge: con la tendina di WPML una news italiana diventerebbe inglese, e sparirebbe dal sito italiano. */
function forestas_language_line( int $post_id ): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	$details = $post_id ? apply_filters( 'wpml_post_language_details', null, $post_id ) : null;
	$name    = is_array( $details ) ? (string) ( $details['display_name'] ?? '' ) : '';
	if ( '' === $name ) {
		// Contenuto nuovo: al primo salvataggio WPML gli dà la lingua del pannello, o l'italiano con «Tutte le lingue»
		$language = (string) apply_filters( 'wpml_current_language', 'it' );
		$language = 'all' === $language ? (string) apply_filters( 'wpml_default_language', 'it' ) : $language;
		$name     = (string) apply_filters( 'wpml_translated_language_name', '', $language, $language );
	}
	if ( '' !== $name ) {
		printf( '<p class="forestas-language">%1$s: <strong>%2$s</strong></p>', esc_html( forestas_testo( 'Lingua di questo contenuto', 'Language of this content' ) ), esc_html( $name ) );
	}
}
add_action( 'icl_post_languages_options_before', fn( $post_id ) => forestas_language_line( (int) $post_id ) );
// Su un contenuto nuovo WPML chiama solo questo, in fondo al riquadro
add_action( 'icl_post_languages_options_after', fn() => did_action( 'icl_post_languages_options_before' ) || forestas_language_line( (int) get_the_ID() ) );

/*
 * I testi della Home non passano da WPML (inc/home-admin.php): da lì si tradurrebbero solo titolo e shortcode. Per WPML la Home
 * si traduce nell'editor di WordPress, così non avvisa che le modifiche andranno perse, e le matite aprono la Home dell'altra
 * lingua: da sola la prima regola non basta, il collegamento resterebbe quello della traduzione.
 */
add_filter( 'wpml_use_tm_editor', fn( $use, $post_id ) => forestas_home_is_home_page( (int) $post_id ) ? false : $use, 10, 2 );
add_filter(
	'wpml_link_to_translation',
	function ( $link, $post_id, $language ) {
		if ( ! forestas_home_is_home_page( (int) $post_id ) ) {
			return $link;
		}
		$translated = (int) apply_filters( 'wpml_object_id', (int) $post_id, 'page', false, $language );
		return $translated ? add_query_arg( [ 'post' => $translated, 'action' => 'edit', 'lang' => $language ], admin_url( 'post.php' ) ) : $link;
	},
	PHP_INT_MAX,
	3
);

/*
 * «Traduzione in corso - attendi prima di modificare» non si mostra: basta aprire una traduzione e uscire perché esca a
 * chiunque apra l'italiano, finché nessuno la consegna. E non c'è niente da attendere: l'italiano si salva, l'inglese
 * consegnato dopo pure, e il filtro «Inglese da aggiornare» segna il contenuto. È la scelta «Non mostrare più questo
 * avviso» di WPML, valida per tutti; gli altri suoi avvisi restano.
 */
add_filter( 'get_user_option_wpml_dismiss_post_edit_original_te_notice', fn() => 1 );

// Bacheca: le notizie sul mondo di WordPress non servono alla redazione
add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
		}
	},
	20
);

/** Scritte di Impreza che un redattore vede e che la sua traduzione italiana non copre: il testo inglese e quello da mostrare. */
const FORESTAS_IMPREZA_TEXTS = [
	'Leave blank to use the default.' => 'Lascia vuoto per usare quello predefinito.',
	'Add new category'                => 'Aggiungi una categoria',
];

function forestas_impreza_text( string $translation, string $text ): string {
	$missing = $translation === $text && isset( FORESTAS_IMPREZA_TEXTS[ $text ] );
	return $missing && str_starts_with( determine_locale(), 'it' ) ? FORESTAS_IMPREZA_TEXTS[ $text ] : $translation;
}
add_filter( 'gettext_us', 'forestas_impreza_text', 10, 2 );
add_filter( 'gettext_default', 'forestas_impreza_text', 10, 2 );

<?php
/**
 * Comandi dell'editor tolti a tutti, amministratore compreso, perché sul sito non fanno niente (oc:9152, richieste della
 * redazione del cliente). A differenza dei riquadri di inc/editor-boxes.php non servono a nessuno:
 * - «Citazione»: il testo importato da Drupal usa blockquote per i rientri, quindi style.css gli toglie bordo e
 *   virgolette e una citazione esce come testo normale;
 * - «Metti questo articolo in evidenza nella pagina iniziale» di WordPress: home e News non lo leggono. La spunta che
 *   conta è «In evidenza» del child (inc/pagine-statiche-admin.php).
 * - «Link personalizzato» di Impreza nei dettagli di un media («link customizzati» in italiano): la galleria del sito
 *   apre sempre la foto ingrandita, e chi lo compila si aspetta che la foto porti a quel link.
 * I contenuti che hanno già una citazione, la spunta o il link non cambiano, nemmeno se si salvano di nuovo. «more» («Leggi
 * tutto») e «Titolo 1» restano, per scelta del dev.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scheda «Visuale»: prima riga dei tasti di TinyMCE.
 *
 * @param string[] $buttons
 * @return string[]
 */
function forestas_remove_editor_buttons( array $buttons ): array {
	return array_values( array_diff( $buttons, [ 'blockquote' ] ) );
}
add_filter( 'mce_buttons', 'forestas_remove_editor_buttons', 100 );

/**
 * Scheda «Codice»: tasti (`buttons`, separati da virgola).
 *
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function forestas_remove_quicktags( array $settings ): array {
	$settings['buttons'] = implode( ',', array_diff( explode( ',', (string) ( $settings['buttons'] ?? '' ) ), [ 'block' ] ) );
	return $settings;
}
add_filter( 'quicktags_settings', 'forestas_remove_quicktags', 100 );

/**
 * Spunta di WordPress «in evidenza nella pagina iniziale» nascosta con il CSS in «Pubblica», «Modifica rapida» e nella
 * modifica di gruppo: WordPress non ha un filtro per toglierla, e il campo deve restare nel modulo, perché se manca il
 * salvataggio la spegne. `!important` perché post.js la rimostra quando cambia la visibilità.
 */
function forestas_hide_sticky_option(): void {
	echo '<style>#sticky-span, .inline-edit-row label:has([name="sticky"]) { display: none !important; }</style>' . "\n";
}
foreach ( [ 'post.php', 'post-new.php', 'edit.php' ] as $forestas_screen ) {
	add_action( "admin_head-{$forestas_screen}", 'forestas_hide_sticky_option' );
}
unset( $forestas_screen );

/**
 * Campo «Link personalizzato» nei dettagli di un media (meta `us_attachment_link`), nascosto con il CSS ovunque si apra la
 * libreria: us_media_templates() di Impreza lo stampa insieme alle opzioni della galleria, quindi toglierla leverebbe
 * anche quelle. `!important` perché il CSS di WordPress mostra ogni campo della colonna con la stessa forza.
 */
function forestas_hide_attachment_link_field(): void {
	echo '<style>.setting[data-setting="us_attachment_link"] { display: none !important; }</style>' . "\n";
}
add_action( 'print_media_templates', 'forestas_hide_attachment_link_field' );

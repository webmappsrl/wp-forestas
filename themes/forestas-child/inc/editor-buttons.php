<?php
/**
 * Comandi dell'editor tolti a tutti, amministratore compreso, perché sul sito non fanno niente o fanno danni (oc:9152 e
 * oc:9212, richieste della redazione del cliente). A differenza dei riquadri di inc/editor-boxes.php non servono a nessuno:
 * - «Citazione»: il testo importato da Drupal usa blockquote per i rientri, quindi style.css gli toglie bordo e
 *   virgolette e una citazione esce come testo normale;
 * - «Leggi tutto»: nella pagina non fa niente, e le card degli elenchi non mostrano il testo;
 * - «Linea orizzontale»: esce quasi invisibile; «Colore testo»: permette testi che non si leggono;
 * - «Titolo 1»: è il titolo della pagina, già nella testata; «Preformattato»: riquadro grigio con caratteri da codice;
 * - «Metti questo articolo in evidenza nella pagina iniziale» di WordPress: home e News non lo leggono. La spunta che
 *   conta è «In evidenza» del child (inc/pagine-statiche-admin.php).
 * - «Link personalizzato» di Impreza nei dettagli di un media («link customizzati» in italiano): la galleria del sito
 *   apre sempre la foto ingrandita, e chi lo compila si aspetta che la foto porti a quel link.
 * I contenuti che hanno già uno di questi formati, la spunta o il link non cambiano, nemmeno se si salvano di nuovo.
 *
 * «Incolla come testo» invece resta, e passa nella prima riga: la seconda si può nascondere, e il testo guida
 * (inc/editor-guide.php) lo nomina.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scheda «Visuale»: prima riga dei tasti di TinyMCE, con «Incolla come testo» dopo il link.
 *
 * @param string[] $buttons
 * @return string[]
 */
function forestas_remove_editor_buttons( array $buttons ): array {
	$buttons = array_values( array_diff( $buttons, [ 'blockquote', 'wp_more', 'pastetext' ] ) );
	$link    = array_search( 'link', $buttons, true );
	array_splice( $buttons, false === $link ? count( $buttons ) : $link + 1, 0, [ 'pastetext' ] );
	return $buttons;
}
add_filter( 'mce_buttons', 'forestas_remove_editor_buttons', 100 );

/**
 * Scheda «Visuale»: seconda riga, che si apre e si chiude con «Mostra/nascondi barra».
 *
 * @param string[] $buttons
 * @return string[]
 */
function forestas_remove_editor_buttons_row2( array $buttons ): array {
	return array_values( array_diff( $buttons, [ 'hr', 'forecolor', 'pastetext' ] ) );
}
add_filter( 'mce_buttons_2', 'forestas_remove_editor_buttons_row2', 100 );

/**
 * Menu dei formati: i nomi restano in inglese, TinyMCE li traduce nella lingua del pannello.
 *
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function forestas_editor_formats( array $settings ): array {
	$settings['block_formats'] = 'Paragraph=p;Heading 2=h2;Heading 3=h3;Heading 4=h4;Heading 5=h5;Heading 6=h6';
	return $settings;
}
add_filter( 'tiny_mce_before_init', 'forestas_editor_formats', 100 );

/**
 * Scheda «Codice»: tasti (`buttons`, separati da virgola).
 *
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function forestas_remove_quicktags( array $settings ): array {
	$settings['buttons'] = implode( ',', array_diff( explode( ',', (string) ( $settings['buttons'] ?? '' ) ), [ 'block', 'more' ] ) );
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

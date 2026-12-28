<?php
/**
 * Pagina «Schede» sotto «Da sapere» nel pannello (oc:9214), per editor e amministratori: quante voci mostrano le schede
 * «Norme di comportamento» e «FAQ». Il numero vale per il sito italiano e per quello inglese, perché si salva con la chiave
 * della pagina e non con il suo id. Lo legge forestas_page_grids() (inc/griglie.php). «Come organizzare l'escursione» non c'è:
 * la sua griglia è fatta per 4 card.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_TAB_COUNTS_OPTION     = 'forestas_tab_counts';
const FORESTAS_TAB_COUNTS_PAGE       = 'forestas-schede';
const FORESTAS_TAB_COUNTS_NONCE      = 'forestas_tab_counts_nonce';
const FORESTAS_TAB_COUNTS_CAPABILITY = 'edit_others_pages';
const FORESTAS_TAB_COUNT_MAX         = 50;

// Schede che si scelgono (chiave di config/pagine.json) e numero di voci finché nessuno lo cambia
const FORESTAS_TAB_COUNTS = [
	'da-sapere-norme-di-comportamento' => 6,
	'da-sapere-faq'                    => 6,
];

/** Il numero scritto, se è intero e fra 1 e FORESTAS_TAB_COUNT_MAX; altrimenti null. */
function forestas_tab_count_clean( $typed ): ?int {
	$typed = is_scalar( $typed ) ? trim( (string) $typed ) : '';
	return 1 === preg_match( '/^\d{1,3}$/', $typed ) && (int) $typed >= 1 && (int) $typed <= FORESTAS_TAB_COUNT_MAX ? (int) $typed : null;
}

/** Quante voci mostra una scheda di FORESTAS_TAB_COUNTS. */
function forestas_tab_count( string $page_key ): int {
	$saved = get_option( FORESTAS_TAB_COUNTS_OPTION );
	return forestas_tab_count_clean( is_array( $saved ) ? ( $saved[ $page_key ] ?? null ) : null ) ?? FORESTAS_TAB_COUNTS[ $page_key ];
}

/** Il nome di una scheda, come sul sito. */
function forestas_tab_count_label( string $page_key ): string {
	$page_id = forestas_pagina_per_chiave( $page_key );
	return $page_id ? ( (string) get_post_meta( $page_id, FORESTAS_META_ETICHETTA, true ) ?: get_the_title( $page_id ) ) : $page_key;
}

add_action(
	'admin_menu',
	function () {
		$title = forestas_testo( 'Schede', 'Tabs' );
		add_submenu_page( 'edit.php?post_type=da_sapere', $title, $title, FORESTAS_TAB_COUNTS_CAPABILITY, FORESTAS_TAB_COUNTS_PAGE, 'forestas_tab_counts_page' );
	}
);

/**
 * Salva i numeri scritti. Un numero non valido lascia quello di prima, l'altro si salva.
 *
 * @param array<string, mixed> $input Chiave della scheda → numero scritto.
 * @return array<string, string> Errori: chiave della scheda → messaggio.
 */
function forestas_tab_counts_save( array $input ): array {
	$option = [];
	$errors = [];
	foreach ( array_keys( FORESTAS_TAB_COUNTS ) as $key ) {
		$number = forestas_tab_count_clean( $input[ $key ] ?? null );
		if ( null === $number ) {
			/* translators: 1: nome della scheda, 2: numero massimo */
			$errors[ $key ] = sprintf( forestas_testo( '%1$s: scrivi un numero intero da 1 a %2$d. Sul sito resta quello di prima.', '%1$s: enter a whole number from 1 to %2$d. The site keeps the previous one.' ), forestas_tab_count_label( $key ), FORESTAS_TAB_COUNT_MAX );
		}
		$option[ $key ] = $number ?? forestas_tab_count( $key );
	}
	update_option( FORESTAS_TAB_COUNTS_OPTION, $option );
	return $errors;
}

/**
 * Salva i dati inviati dal modulo, se arrivano dalla pagina e da chi può modificarla.
 *
 * @return array<string, string>|null Errori dei campi; null se non c'era niente da salvare.
 */
function forestas_tab_counts_handle_submit(): ?array {
	if ( ! isset( $_POST[ FORESTAS_TAB_COUNTS_NONCE ], $_POST['forestas_tab_counts'] ) || ! is_array( $_POST['forestas_tab_counts'] )
		|| ! current_user_can( FORESTAS_TAB_COUNTS_CAPABILITY )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_TAB_COUNTS_NONCE ] ) ), FORESTAS_TAB_COUNTS_NONCE ) ) {
		return null;
	}
	return forestas_tab_counts_save( wp_unslash( $_POST['forestas_tab_counts'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ripuliti in forestas_tab_count_clean()
}

/** La pagina. Il modulo si invia alla pagina stessa: con un errore il campo tiene ciò che è stato scritto. */
function forestas_tab_counts_page(): void {
	$errors = forestas_tab_counts_handle_submit();
	$typed  = $errors ? wp_unslash( $_POST['forestas_tab_counts'] ) : []; // phpcs:ignore WordPress.Security -- verificato in forestas_tab_counts_handle_submit(), ristampato con esc_attr

	echo '<div class="wrap"><h1>' . esc_html( forestas_testo( 'Schede di Da sapere', 'Good to know tabs' ) ) . '</h1>';
	if ( $errors ) {
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html( forestas_testo( 'Da correggere:', 'To be corrected:' ) ) . '</p><ul>';
		foreach ( $errors as $key => $message ) {
			echo '<li><a href="#forestas-tab-count-' . esc_attr( $key ) . '">' . esc_html( $message ) . '</a></li>';
		}
		echo '</ul></div>';
	} elseif ( null === $errors && isset( $_POST['forestas_tab_counts'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- solo per dire che non si è salvato
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html( forestas_testo( 'Non salvato: la pagina è rimasta aperta troppo a lungo. Riscrivi i numeri e premi di nuovo «Salva».', 'Not saved: the page was open for too long. Enter the numbers again and press "Save".' ) ) . '</p></div>';
	} elseif ( null !== $errors ) {
		echo '<div class="notice notice-success" role="status"><p>' . esc_html( forestas_testo( 'Salvato: il sito italiano e quello inglese sono aggiornati.', 'Saved: the Italian and English sites are updated.' ) ) . '</p></div>';
	}
	echo '<p>' . esc_html( forestas_testo( 'Quante voci si vedono in ogni scheda della pagina Da sapere, in italiano e in inglese. Le altre si trovano con il pulsante in fondo alla scheda.', 'How many items each tab of the Good to know page shows, in Italian and in English. The others are behind the button at the bottom of the tab.' ) ) . '</p>';
	echo '<p>' . esc_html( forestas_testo( 'Per scegliere quali vengono per prime, apri il contenuto e metti la spunta «In evidenza».', 'To choose which ones come first, open the item and tick "In evidenza".' ) ) . '</p>';
	echo '<form method="post" class="' . esc_attr( FORESTAS_PANEL_FORM_CLASS ) . '">';
	wp_nonce_field( FORESTAS_TAB_COUNTS_NONCE, FORESTAS_TAB_COUNTS_NONCE );
	echo '<table class="form-table" role="presentation">';
	foreach ( array_keys( FORESTAS_TAB_COUNTS ) as $key ) {
		$id    = 'forestas-tab-count-' . $key;
		$error = $errors[ $key ] ?? '';
		$value = '' !== $error && is_scalar( $typed[ $key ] ?? '' ) ? (string) ( $typed[ $key ] ?? '' ) : (string) forestas_tab_count( $key );
		printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td>', esc_attr( $id ), esc_html( forestas_tab_count_label( $key ) ) );
		printf(
			'<input type="number" class="small-text" id="%1$s" name="forestas_tab_counts[%2$s]" value="%3$s" min="1" max="%4$d" step="1" required aria-describedby="%1$s-help%5$s">',
			esc_attr( $id ),
			esc_attr( $key ),
			esc_attr( $value ),
			(int) FORESTAS_TAB_COUNT_MAX,
			'' !== $error ? ' ' . esc_attr( $id ) . '-error" aria-invalid="true' : ''
		);
		if ( '' !== $error ) {
			printf( '<p id="%1$s-error" style="color:#b32d2e"><strong>%2$s</strong></p>', esc_attr( $id ), esc_html( $error ) );
		}
		/* translators: 1: numero massimo, 2: numero predefinito */
		printf( '<p class="description" id="%1$s-help">%2$s</p></td></tr>', esc_attr( $id ), esc_html( sprintf( forestas_testo( 'Da 1 a %1$d. All\'inizio sono %2$d.', 'From 1 to %1$d. The initial number is %2$d.' ), FORESTAS_TAB_COUNT_MAX, FORESTAS_TAB_COUNTS[ $key ] ) ) );
	}
	echo '</table>';
	submit_button( forestas_testo( 'Salva', 'Save' ) );
	echo '</form></div>';
}

<?php
/**
 * Pagina «Footer e social» del pannello (oc:9213), per editor e amministratori: il link di ognuno dei sette loghi del
 * footer e l'indirizzo dei sei social di header, footer e menu mobile. Un solo salvataggio vale per il sito italiano e per
 * quello inglese. I valori li legge footer.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_FOOTER_PAGE       = 'forestas-footer';
const FORESTAS_FOOTER_NONCE      = 'forestas_footer_nonce';
const FORESTAS_FOOTER_CAPABILITY = 'edit_others_pages';

add_action(
	'admin_menu',
	function () {
		$title = forestas_testo( 'Footer e social', 'Footer and social links' );
		add_menu_page( $title, $title, FORESTAS_FOOTER_CAPABILITY, FORESTAS_FOOTER_PAGE, 'forestas_footer_page', 'dashicons-share', 27 );
	}
);

/**
 * Indirizzo ripulito: `https://` davanti se manca, solo http e https, con un dominio.
 *
 * @return string|null Vuoto se il campo è vuoto, null se l'indirizzo non è valido.
 */
function forestas_footer_clean_url( string $url ): ?string {
	$url = trim( $url );
	if ( '' === $url ) {
		return '';
	}
	if ( 1 === preg_match( '/\s/', $url ) ) {
		return null;
	}
	if ( str_starts_with( $url, '//' ) ) {
		$url = 'https:' . $url;
	} elseif ( 1 !== preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) {
		$url = 'https://' . $url;
	}
	$clean = esc_url_raw( $url, [ 'http', 'https' ] );
	$host  = (string) wp_parse_url( $clean, PHP_URL_HOST );
	return 1 === preg_match( '/^[^.%]+(\.[^.%]+)+$/', $host ) ? $clean : null; // «%»: uno spazio nel nome del sito
}

/**
 * Salva i campi della pagina. Un campo non valido tiene il valore di prima, gli altri si salvano. Un social uguale a
 * quello della configurazione non si salva, così continua a seguirla.
 *
 * @param array<string, mixed> $input `logos` e `socials`: chiave → indirizzo scritto.
 * @return array<string, string> Errori: `logos-<chiave>` o `socials-<tipo>` → messaggio.
 */
function forestas_footer_save( array $input ): array {
	$defaults = forestas_footer_default_socials();
	$names    = [ 'logos' => array_map( fn( array $logo ): string => forestas_testo( $logo[3], $logo[4] ), forestas_footer_logos() ), 'socials' => FORESTAS_FOOTER_SOCIALS ];
	$option   = [ 'logos' => forestas_footer_saved( 'logos' ), 'socials' => forestas_footer_saved( 'socials' ) ];
	$errors   = [];
	foreach ( $names as $group => $fields ) {
		foreach ( $fields as $key => $name ) {
			if ( ! is_string( $input[ $group ][ $key ] ?? null ) ) {
				continue;
			}
			$url = forestas_footer_clean_url( $input[ $group ][ $key ] );
			if ( null === $url ) {
				/* translators: %s nome del logo o del social */
				$errors[ $group . '-' . $key ] = sprintf( forestas_testo( '%s: l\'indirizzo non è valido, sul sito resta quello di prima. Scrivilo per intero, come https://www.esempio.it', '%s: the address is not valid, the site keeps the previous one. Write it in full, such as https://www.example.com' ), $name );
			} elseif ( 'socials' === $group ? forestas_footer_clean_url( $defaults[ $key ] ?? '' ) === $url : '' === $url ) {
				unset( $option[ $group ][ $key ] );
			} else {
				$option[ $group ][ $key ] = $url;
			}
		}
	}
	update_option( FORESTAS_FOOTER_OPTION, $option );
	return $errors;
}

/**
 * Salva i dati inviati dal modulo, se arrivano dalla pagina e da chi può modificarla.
 *
 * @return array<string, string>|null Errori dei campi; null se non c'era niente da salvare.
 */
function forestas_footer_handle_submit(): ?array {
	if ( ! isset( $_POST[ FORESTAS_FOOTER_NONCE ], $_POST['forestas_footer'] ) || ! is_array( $_POST['forestas_footer'] )
		|| ! current_user_can( FORESTAS_FOOTER_CAPABILITY )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ FORESTAS_FOOTER_NONCE ] ) ), FORESTAS_FOOTER_NONCE ) ) {
		return null;
	}
	return forestas_footer_save( wp_unslash( $_POST['forestas_footer'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ripuliti in forestas_footer_clean_url()
}

/**
 * Un campo della pagina: etichetta, indirizzo, aiuto e, se c'è, l'errore.
 *
 * @param string $before HTML prima del campo (l'immagine del logo), già pronto.
 */
function forestas_footer_field( string $group, string $key, string $name, string $value, string $help, string $error, string $before = '' ): void {
	$id = 'forestas-footer-' . $group . '-' . $key;
	printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td>%3$s', esc_attr( $id ), esc_html( $name ), $before ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- immagine di forestas_immagine()
	// type="text" e non "url": il browser rifiuterebbe un indirizzo senza https://, che qui si completa da solo
	printf(
		'<input type="text" inputmode="url" class="large-text code" id="%1$s" name="forestas_footer[%2$s][%3$s]" value="%4$s" autocomplete="off" spellcheck="false" aria-describedby="%1$s-help%5$s>',
		esc_attr( $id ),
		esc_attr( $group ),
		esc_attr( $key ),
		esc_attr( $value ),
		'' !== $error ? ' ' . esc_attr( $id ) . '-error" aria-invalid="true"' : '"'
	);
	if ( '' !== $error ) {
		printf( '<p id="%1$s-error" style="color:#b32d2e"><strong>%2$s</strong></p>', esc_attr( $id ), esc_html( $error ) );
	}
	printf( '<p class="description" id="%1$s-help">%2$s</p></td></tr>', esc_attr( $id ), esc_html( $help ) );
}

/** La pagina. Il modulo si invia alla pagina stessa: con un errore il campo tiene ciò che è stato scritto. */
function forestas_footer_page(): void {
	$errors  = forestas_footer_handle_submit();
	$typed   = $errors ? wp_unslash( $_POST['forestas_footer'] ) : []; // phpcs:ignore WordPress.Security -- verificato in forestas_footer_handle_submit(), ristampato con esc_attr
	$current = [ 'logos' => forestas_footer_saved( 'logos' ), 'socials' => forestas_footer_socials() ];
	$value   = fn( string $group, string $key ): string => isset( $errors[ $group . '-' . $key ] ) ? (string) $typed[ $group ][ $key ] : ( $current[ $group ][ $key ] ?? '' );

	echo '<div class="wrap"><h1>' . esc_html( forestas_testo( 'Footer e social', 'Footer and social links' ) ) . '</h1>';
	if ( $errors ) {
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html( forestas_testo( 'Da correggere (gli altri campi sono salvati):', 'To be corrected (the other fields are saved):' ) ) . '</p><ul>';
		foreach ( $errors as $field => $message ) {
			echo '<li><a href="#forestas-footer-' . esc_attr( $field ) . '">' . esc_html( $message ) . '</a></li>';
		}
		echo '</ul></div>';
	} elseif ( null === $errors && isset( $_POST['forestas_footer'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- solo per dire che non si è salvato
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html( forestas_testo( 'Non salvato: la pagina è rimasta aperta troppo a lungo. Riscrivi le modifiche e premi di nuovo «Salva».', 'Not saved: the page was open for too long. Enter your changes again and press "Save".' ) ) . '</p></div>';
	} elseif ( null !== $errors ) {
		echo '<div class="notice notice-success" role="status"><p>' . esc_html( forestas_testo( 'Salvato: il sito italiano e quello inglese sono aggiornati.', 'Saved: the Italian and English sites are updated.' ) ) . '</p></div>';
	}
	echo '<p>' . esc_html( forestas_testo( 'I link di questa pagina valgono per il sito italiano e per quello inglese.', 'The links on this page apply to both the Italian and the English site.' ) ) . '</p>';
	echo '<form method="post" class="' . esc_attr( FORESTAS_PANEL_FORM_CLASS ) . '">';
	wp_nonce_field( FORESTAS_FOOTER_NONCE, FORESTAS_FOOTER_NONCE );

	echo '<h2>' . esc_html( forestas_testo( 'Loghi del footer', 'Footer logos' ) ) . '</h2><p>' . esc_html( forestas_testo( 'Il sito dell\'ente che si apre, in una nuova finestra, cliccando sul logo.', 'The website that opens, in a new window, when the logo is clicked.' ) ) . '</p><table class="form-table" role="presentation">';
	foreach ( forestas_footer_logos() as $key => [ $file, $width, $height, $italian, $english ] ) {
		$image = '<div style="display:inline-block;padding:8px;margin-bottom:8px;background:#fff;border:1px solid #dcdcde">' . forestas_immagine( 'loghi-footer/' . $file, $width, $height, '', ' style="display:block;width:120px;height:auto"' ) . '</div>';
		forestas_footer_field( 'logos', $key, forestas_testo( $italian, $english ), $value( 'logos', $key ), forestas_testo( 'Vuoto: il logo non è cliccabile.', 'Empty: the logo is not clickable.' ), $errors[ 'logos-' . $key ] ?? '', $image );
	}
	echo '</table><h2>' . esc_html( forestas_testo( 'Social', 'Social links' ) ) . '</h2><p>' . esc_html( forestas_testo( 'Le icone in alto nel sito, nel footer e nel menu del telefono. Si cambiano solo qui: gli indirizzi scritti nei blocchi «Header» e «Footer» di Impreza non contano.', 'The icons at the top of the site, in the footer and in the mobile menu. They are changed only here: the addresses in the "Header" and "Footer" blocks of Impreza are not used.' ) ) . '</p><table class="form-table" role="presentation">';
	foreach ( FORESTAS_FOOTER_SOCIALS as $type => $name ) {
		forestas_footer_field( 'socials', $type, $name, $value( 'socials', $type ), forestas_testo( 'Vuoto: l\'icona non si vede.', 'Empty: the icon is not shown.' ), $errors[ 'socials-' . $type ] ?? '' );
	}
	echo '</table>';
	submit_button( forestas_testo( 'Salva', 'Save' ) );
	echo '</form></div>';
}

<?php
/**
 * Loghi del footer e link social del sito (oc:8757, oc:9213). I link dei loghi e gli indirizzi social si cambiano nella
 * pagina «Footer e social» del pannello (footer-admin.php) e valgono per header, footer e menu mobile, in italiano e in
 * inglese. Un social mai cambiato dal pannello segue l'header italiano di `config/post.json`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Valori salvati dal pannello: `logos` (chiave del logo → link) e `socials` (tipo → indirizzo, solo quelli diversi dalla
 * configurazione; vuoto = icona tolta). Sta fuori da `config/`: l'apply non la tocca.
 */
const FORESTAS_FOOTER_OPTION = 'forestas_footer';

/** Social del sito: tipo di Impreza → nome. X per Impreza è ancora «twitter». */
const FORESTAS_FOOTER_SOCIALS = [
	'facebook'  => 'Facebook',
	'instagram' => 'Instagram',
	'twitter'   => 'X',
	'telegram'  => 'Telegram',
	'whatsapp'  => 'WhatsApp',
	'youtube'   => 'YouTube',
];

/**
 * I sette loghi del footer, del wireframe oc:8783: i quattro del blocco istituzionale PR FESR Sardegna 2021-2027,
 * ritagliati dal file ufficiale «versione 2» con la stessa scala e la stessa fascia verticale, così le proporzioni fra i
 * loghi restano quelle del blocco; poi i tre enti della rete. Chiave → file in assets/img/loghi-footer, larghezza,
 * altezza, nome italiano, nome inglese. L'header non ha loghi, in attesa della conferma della referente UE.
 *
 * @return array<string, array{0: string, 1: int, 2: int, 3: string, 4: string}>
 */
function forestas_footer_logos(): array {
	return [
		'coesione-italia-sardegna'    => [ 'coesione-italia-sardegna.png', 342, 178, 'Coesione Italia 21-27 Sardegna', 'Coesione Italia 21-27 Sardegna' ],
		'cofinanziato-unione-europea' => [ 'cofinanziato-unione-europea.png', 342, 178, 'Cofinanziato dall\'Unione europea', 'Co-funded by the European Union' ],
		'repubblica-italiana'         => [ 'repubblica-italiana.png', 342, 178, 'Repubblica Italiana', 'Italian Republic' ],
		'regione-sardegna'            => [ 'regione-sardegna.png', 342, 178, 'Regione Autonoma della Sardegna', 'Autonomous Region of Sardinia' ],
		'forestas-sentieristica'      => [
			'forestas-sentieristica.png',
			342,
			141,
			'Forestas, Sentieristica — Agenzia forestale regionale per lo sviluppo del territorio e dell\'ambiente della Sardegna',
			'Forestas, Trails — Regional forestry agency for the development of the land and environment of Sardinia',
		],
		'cai-club-alpino-italiano'    => [ 'cai-club-alpino-italiano.png', 342, 178, 'CAI - Club Alpino Italiano', 'CAI - Italian Alpine Club' ],
		'sardegna-sentieri-per-tutti' => [ 'sardegna-sentieri-per-tutti.png', 342, 170, 'Sardegna Sentieri per tutti — natura accessibile, per ognuno', 'Sardegna Sentieri per tutti — accessible nature, for everyone' ],
	];
}

/**
 * Valori salvati di un gruppo dell'opzione (`logos` o `socials`).
 *
 * @return array<string, string>
 */
function forestas_footer_saved( string $group ): array {
	$option = get_option( FORESTAS_FOOTER_OPTION, [] );
	$values = is_array( $option ) ? ( $option[ $group ] ?? [] ) : [];
	return is_array( $values ) ? array_map( 'strval', $values ) : [];
}

// Riga dei loghi in cima al footer: un logo con il link si apre in una nuova finestra, senza link è solo un'immagine
add_shortcode(
	'forestas_loghi_footer',
	function () {
		$links = forestas_footer_saved( 'logos' );
		$html  = '';
		foreach ( forestas_footer_logos() as $key => [ $file, $width, $height, $italian, $english ] ) {
			$image = forestas_immagine( 'loghi-footer/' . $file, $width, $height, forestas_testo( $italian, $english ), ' loading="lazy"' );
			$url   = esc_url( $links[ $key ] ?? '' );
			$html .= '<div class="forestas-logo-ente">'
				. ( '' !== $url ? '<a href="' . $url . '" target="_blank" rel="noopener">' . $image . forestas_new_window_note() . '</a>' : $image )
				. '</div>';
		}
		return '<div class="forestas-loghi-footer">' . $html . '</div>';
	}
);

/**
 * Social della configurazione: tipo → indirizzo, nell'ordine dell'header italiano. L'elemento si cerca per tipo e non per
 * id, che l'Header Builder rinumera quando un elemento si ricrea.
 *
 * @return array<string, string>
 */
function forestas_footer_default_socials(): array {
	$post   = get_page_by_path( 'header', OBJECT, 'us_header' );
	$header = $post ? json_decode( $post->post_content, true ) : null;
	$found  = [];
	foreach ( $header['data'] ?? [] as $id => $element ) {
		if ( 'socials' !== strtok( (string) $id, ':' ) ) {
			continue;
		}
		foreach ( (array) ( $element['items'] ?? [] ) as $item ) {
			$link = is_string( $item['url'] ?? null ) ? json_decode( rawurldecode( $item['url'] ), true ) : ( $item['url'] ?? [] );
			if ( isset( FORESTAS_FOOTER_SOCIALS[ $item['type'] ?? '' ] ) && ! empty( $link['url'] ) ) {
				$found[ $item['type'] ] = (string) $link['url'];
			}
		}
		break;
	}
	return $found;
}

/**
 * Social in uso: tipo → indirizzo, quelli della configurazione con i cambi del pannello, senza gli svuotati.
 *
 * @return array<string, string>
 */
function forestas_footer_socials(): array {
	$saved    = forestas_footer_saved( 'socials' );
	$defaults = forestas_footer_default_socials();
	$socials  = [];
	// Prima quelli dell'header, nel loro ordine; un social che l'header non ha si vede solo se compilato dal pannello
	foreach ( array_keys( $defaults + FORESTAS_FOOTER_SOCIALS ) as $type ) {
		$url = $saved[ $type ] ?? $defaults[ $type ] ?? '';
		if ( '' !== $url ) {
			$socials[ $type ] = $url;
		}
	}
	return $socials;
}

/**
 * Social nella forma del parametro `items` dell'elemento «Social Links» di Impreza, che decodifica l'indirizzo tre volte
 * prima di stamparlo (us_generate_link_atts(), due volte, e us_implode_atts()): ogni `%` si codifica altrettante volte,
 * altrimenti `?text=a%26b` uscirebbe come `?text=a&b`.
 *
 * @param array<string, string> $socials Tipo → indirizzo.
 */
function forestas_footer_social_items( array $socials ): array {
	$items = [];
	foreach ( $socials as $type => $url ) {
		$url     = str_replace( '%', '%252525', $url );
		$items[] = [
			'type' => $type,
			'url'  => (string) wp_json_encode( [ 'url' => $url, 'target' => '_blank' ] ),
		];
	}
	return $items;
}

// I social di header, footer e menu mobile sono sempre quelli in uso, qualunque cosa ci sia nel blocco. Impreza chiama
// questo filtro sia per lo shortcode (footer, menu mobile), dove `items` è una stringa codificata, sia per l'header, dove
// è un array. Se l'header italiano non si trova più, restano gli indirizzi dei blocchi
$GLOBALS['forestas_social_element'] = false;
add_filter(
	'us_fallback_atts_us_socials',
	function ( $atts ) {
		$GLOBALS['forestas_social_element'] = is_array( $atts ) && in_array( 'forestas-social', explode( ' ', (string) ( $atts['el_class'] ?? '' ) ), true ) && forestas_footer_default_socials();
		if ( ! $GLOBALS['forestas_social_element'] ) {
			return $atts;
		}
		$items         = forestas_footer_social_items( forestas_footer_socials() );
		$atts['items'] = is_array( $atts['items'] ?? null ) ? $items : rawurlencode( (string) wp_json_encode( $items ) );
		return $atts;
	}
);

// Nome letto dallo screen reader: anche i social del sito dicono che si aprono in una nuova finestra, come gli altri link.
// Il filtro qui sopra, che Impreza chiama subito prima di stampare ogni elemento, dice se è uno di quelli
add_filter( 'us_socials_item_title', fn( $title ) => $GLOBALS['forestas_social_element'] ? $title . ' ' . wp_strip_all_tags( forestas_new_window_note() ) : $title );

// Senza social sparisce anche «Seguici su», che in header e footer è un elemento a sé (style.css)
add_filter( 'body_class', fn( array $classes ): array => forestas_footer_default_socials() && ! forestas_footer_socials() ? array_merge( $classes, [ 'forestas-no-socials' ] ) : $classes );

/**
 * Riga «Seguici su» con i social per il pannello del menu mobile (oc:8757). Il testo si legge dall'header della lingua
 * corrente, cercando l'elemento per classe. Nel JSON gli elementi «html» hanno il contenuto in
 * base64(rawurlencode()).
 */
function forestas_pannello_social(): string {
	if ( ! function_exists( 'us_get_page_area_id' ) || ! forestas_footer_default_socials() || ! forestas_footer_socials() ) {
		return '';
	}
	$header = json_decode( (string) get_post_field( 'post_content', us_get_page_area_id( 'header' ) ), true );
	$label  = '';
	foreach ( $header['data'] ?? [] as $id => $element ) {
		if ( 'html' === strtok( (string) $id, ':' ) && str_contains( (string) ( $element['el_class'] ?? '' ), 'forestas-seguici-wrap' ) ) {
			$label = wp_strip_all_tags( rawurldecode( base64_decode( (string) ( $element['content'] ?? '' ) ) ) );
		}
	}
	return forestas_voce_pannello(
		'forestas-pannello-social',
		'<span class="forestas-seguici">' . esc_html( $label ) . '</span>'
			. do_shortcode( '[us_socials icons_color="text" shape="none" hide_tooltip="1" el_class="forestas-social"]' )
	);
}

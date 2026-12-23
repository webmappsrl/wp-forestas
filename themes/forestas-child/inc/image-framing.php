<?php
/**
 * Parte da tenere delle foto della libreria (oc:9215). Il sito taglia ogni foto nel riquadro in cui la mostra; la redazione
 * sceglie quale parte resta con un punto e un ingrandimento, comuni a tutti i formati o corretti per uno solo
 * (inc/image-framing-admin.php). Il file non cambia: la scelta diventa uno stile in linea sulla singola foto, così le foto
 * dello shard, che usano gli stessi riquadri, non si muovono.
 *
 * Un formato nuovo si aggiunge a forestas_framing_formats() e si stampa con forestas_framed_image(): compare nella finestra
 * e la scelta vale anche lì.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sulla foto nella lingua predefinita: `[ 'common' => [ 'x', 'y', 'zoom' ], 'formats' => [ formato => [ 'x', 'y', 'zoom' ] ] ]`.
 * In wpml-config.xml è `ignore`: copiato, un salvataggio dell'italiano lo riscriverebbe sulla copia inglese.
 */
const FORESTAS_META_FRAMING = '_forestas_image_framing';

/** Valori ammessi, gli stessi di wmwp_image_framing_style(): il punto in percentuale da sinistra e dall'alto, l'ingrandimento. */
const FORESTAS_FRAMING_LIMITS = [
	'x'    => [ 0, 100 ],
	'y'    => [ 0, 100 ],
	'zoom' => [ 1, 4 ],
];

/** Al centro e non ingrandita: quello che il CSS fa senza una scelta. */
const FORESTAS_FRAMING_CENTER = [ 'x' => 50.0, 'y' => 50.0, 'zoom' => 1.0 ];

/**
 * Testo della finestra nella lingua del pannello dell'utente, come la finestra dei media di WordPress in cui si apre;
 * forestas_testo() segue invece la lingua dei contenuti scelta con WPML.
 */
function forestas_framing_text( string $italian, string $english ): string {
	return str_starts_with( get_user_locale(), 'it' ) ? $italian : $english;
}

/**
 * Formati in cui il sito taglia una foto della libreria, ognuno con le forme che ha. Le misure sono quelle dei riquadri nel
 * browser a 1920 e 390px (23/12/2026), per le anteprime: sul sito la forma cambia con la finestra e con il testo. `covers`
 * sono le zone coperte dal testo del sito, `[ sinistra, alto, larghezza, altezza ]` in percentuale del riquadro.
 *
 * @return array<string, array{label: string, shapes: list<array{label: string, width: int, height: int, covers: list<array{int, int, int, int}>}>}>
 */
function forestas_framing_formats(): array {
	$shape    = fn( string $label, int $width, int $height, array $covers = [] ): array => compact( 'label', 'width', 'height', 'covers' );
	$computer = forestas_framing_text( 'Computer', 'Computer' );
	$phone    = forestas_framing_text( 'Telefono', 'Phone' );
	return [
		'card'    => [
			'label'  => forestas_framing_text( 'Card', 'Card' ),
			'shapes' => [
				$shape( forestas_framing_text( 'Normale', 'Standard' ), 309, 206 ),
				$shape( forestas_framing_text( 'In evidenza', 'Highlighted' ), 640, 570, [ [ 0, 59, 100, 41 ] ] ),
				$shape( forestas_framing_text( 'Piccola, su telefono', 'Small, on a phone' ), 114, 180 ),
			],
		],
		'hero'    => [
			'label'  => forestas_framing_text( 'Testata della pagina', 'Page header' ),
			'shapes' => [
				$shape( $computer, 1920, 600, [ [ 0, 26, 100, 74 ] ] ),
				$shape( $phone, 390, 429, [ [ 0, 0, 100, 100 ] ] ),
			],
		],
		'slide'   => [
			'label'  => forestas_framing_text( 'Slide della home', 'Home slide' ),
			'shapes' => [
				$shape( $computer, 1920, 648, [ [ 0, 51, 100, 49 ] ] ),
				$shape( $phone, 390, 490, [ [ 0, 36, 100, 64 ] ] ),
			],
		],
		'band'    => [
			'label'  => forestas_framing_text( 'Riquadro panoramico della home', 'Home banner' ),
			'shapes' => [
				$shape( forestas_framing_text( 'Mappa interattiva', 'Interactive map' ), 1294, 432, [ [ 69, 11, 28, 73 ] ] ),
				$shape( forestas_framing_text( 'Catasto per attività e Catalogo', 'Trail register by activity and Catalogue' ), 1294, 256, [ [ 4, 22, 85, 37 ], [ 2, 86, 96, 14 ] ] ),
			],
		],
		'gallery' => [
			'label'  => forestas_framing_text( 'Galleria fotografica', 'Photogallery' ),
			'shapes' => [
				$shape( forestas_framing_text( 'Miniatura', 'Thumbnail' ), 300, 300 ),
			],
		],
	];
}

/** Id della foto nella lingua predefinita, dove sta la scelta; quello dato se la foto non ha altre lingue. */
function forestas_framing_original_id( int $id ): int {
	return (int) apply_filters( 'wpml_object_id', $id, 'attachment', true, (string) apply_filters( 'wpml_default_language', 'it' ) );
}

/**
 * Scelta ripulita e arrotondata a un decimale; null se un valore manca o non è ammesso: meglio rifiutarla tutta che salvarne
 * una diversa da quella vista nelle anteprime.
 *
 * @param mixed $value
 * @return array{common: array{x: float, y: float, zoom: float}, formats: array<string, array{x: float, y: float, zoom: float}>}|null
 */
function forestas_framing_sanitize( mixed $value ): ?array {
	$point   = function ( mixed $values ): ?array {
		$clean = [];
		foreach ( FORESTAS_FRAMING_LIMITS as $key => [ $min, $max ] ) {
			$number = is_array( $values ) ? ( $values[ $key ] ?? null ) : null;
			if ( ! is_numeric( $number ) || ! ( $number >= $min && $number <= $max ) ) {
				return null;
			}
			$clean[ $key ] = round( (float) $number, 1 );
		}
		return $clean;
	};
	$common  = is_array( $value ) ? $point( $value['common'] ?? null ) : null;
	$changes = is_array( $value ) ? ( $value['formats'] ?? [] ) : null;
	if ( null === $common || ! is_array( $changes ) ) {
		return null;
	}
	$formats = [];
	foreach ( $changes as $format => $values ) {
		$clean = $point( $values );
		if ( null === $clean || ! isset( forestas_framing_formats()[ $format ] ) ) {
			return null;
		}
		$formats[ $format ] = $clean;
	}
	return compact( 'common', 'formats' );
}

/** Scelta salvata per una foto, da una lingua qualunque; al centro se non c'è. */
function forestas_framing_get( int $id ): array {
	return forestas_framing_sanitize( get_post_meta( forestas_framing_original_id( $id ), FORESTAS_META_FRAMING, true ) )
		?? [ 'common' => FORESTAS_FRAMING_CENTER, 'formats' => [] ];
}

/** Salva la scelta sulla foto originale; al centro e senza correzioni non resta niente. Una scelta non valida non si salva. */
function forestas_framing_save( int $id, array $framing ): void {
	$framing = forestas_framing_sanitize( $framing );
	if ( null === $framing ) {
		return;
	}
	$original = forestas_framing_original_id( $id );
	if ( FORESTAS_FRAMING_CENTER === $framing['common'] && ! $framing['formats'] ) {
		delete_post_meta( $original, FORESTAS_META_FRAMING );
		return;
	}
	update_post_meta( $original, FORESTAS_META_FRAMING, $framing );
}

/**
 * Parte da tenere di una foto in un formato: la sua correzione, se no la scelta comune; null se la redazione non ha scelto.
 *
 * @return array{x: float, y: float, zoom: float}|null
 */
function forestas_framing( int $id, string $format ): ?array {
	if ( ! metadata_exists( 'post', forestas_framing_original_id( $id ), FORESTAS_META_FRAMING ) ) {
		return null;
	}
	$framing = forestas_framing_get( $id );
	return $framing['formats'][ $format ] ?? $framing['common'];
}

/**
 * `<img>` di una foto della libreria con la parte da tenere nel suo formato; senza una scelta è quella di
 * wp_get_attachment_image(). Il riquadro deve avere `overflow: clip`, perché una foto ingrandita ne esce (style.css,
 * .forestas-card__media). La regola CSS è del plugin (wmwp_image_framing_style()): finché non c'è, la foto resta al centro.
 *
 * Ingrandita, la foto usa il file intero, sul quale la finestra calcola l'avviso «sgranata», e senza `srcset`: il browser
 * sceglierebbe il file sulla misura del riquadro, che non sa dell'ingrandimento.
 *
 * @param array<string, string> $attr Attributi come in wp_get_attachment_image().
 */
function forestas_framed_image( int $id, string $format, string $size, array $attr = [] ): string {
	$framing = forestas_framing( $id, $format );
	$style   = function_exists( 'wmwp_image_framing_style' ) ? wmwp_image_framing_style( $framing ) : '';
	if ( '' === $style ) {
		return wp_get_attachment_image( $id, $size, false, $attr );
	}
	$attr['style'] = $style;
	if ( $framing['zoom'] <= 1 ) {
		return wp_get_attachment_image( $id, $size, false, $attr );
	}
	$without_srcset = fn( array $attributes ): array => array_diff_key( $attributes, [ 'srcset' => 1, 'sizes' => 1 ] );
	add_filter( 'wp_get_attachment_image_attributes', $without_srcset );
	$html = wp_get_attachment_image( $id, 'full', false, $attr );
	remove_filter( 'wp_get_attachment_image_attributes', $without_srcset );
	return $html;
}

/**
 * Quale parte di una foto resta in un riquadro (oc:9215), per le anteprime della finestra (image-framing.js): gli stessi conti
 * che fa il browser con `object-fit: cover`, `object-position` e `scale`. Solo calcoli, si provano con node --test.
 *
 * image   = { width, height } della foto; shape = { width, height } del riquadro;
 * framing = { x, y, zoom }: il punto in percentuale da sinistra e dall'alto, e l'ingrandimento.
 */
( function ( root, factory ) {
	if ( typeof module === 'object' && module.exports ) {
		module.exports = factory();
	} else {
		root.forestasFramingGeometry = factory();
	}
}( typeof self !== 'undefined' ? self : this, function () {
	'use strict';

	// Pixel del riquadro per ogni pixel della foto
	function scale( image, shape, framing ) {
		return Math.max( shape.width / image.width, shape.height / image.height ) * framing.zoom;
	}

	/** Parte che resta, in percentuale della foto: { left, top, width, height }. */
	function region( image, shape, framing ) {
		var factor = scale( image, shape, framing );
		var width = shape.width / ( image.width * factor );
		var height = shape.height / ( image.height * factor );
		return {
			left: framing.x * ( 1 - width ),
			top: framing.y * ( 1 - height ),
			width: 100 * width,
			height: 100 * height
		};
	}

	/** Vero se è l'ingrandimento a chiedere più pixel di quelli della foto; una foto già piccola da sola non conta. */
	function isBlurred( image, shape, framing ) {
		return framing.zoom > 1 && scale( image, shape, framing ) > 1;
	}

	/** Stile dell'immagine nelle anteprime: quello di wmwp_image_framing_style() del plugin, scritto sempre per intero. */
	function style( framing ) {
		var point = framing.x + '% ' + framing.y + '%';
		return 'object-position:' + point + ';transform-origin:' + point + ';scale:' + framing.zoom;
	}

	return { region: region, isBlurred: isBlurred, style: style };
} ) );

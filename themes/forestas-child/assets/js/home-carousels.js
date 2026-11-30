/**
 * Caroselli del catasto per attività e del catalogo della home (oc:9005), come nella tav. 1 del wireframe: Slick non
 * infinito con 5 card (4 sotto 1024px, 3 sotto 767px, 2 sotto 560px) e le frecce tonde nella testata. Slick toglie dal
 * tasto Tab le card fuori vista; la traccia non annuncia gli spostamenti (aria-live off).
 */
( function ( $ ) {
	'use strict';

	function arrow( cls, label ) {
		var safe = String( label || '' ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' );
		return '<button type="button" class="' + cls + '" aria-label="' + safe + '"></button>';
	}

	$( function () {
		$( '[data-forestas-carousel]' ).each( function () {
			var $list = $( this );
			var $nav = $list.closest( '.forestas-home-cc' ).find( '.forestas-home-cc__nav' );
			$list.on( 'init', function () {
				$list.find( '.slick-list' ).attr( 'aria-live', 'off' );
			} );
			$list.slick( {
				slidesToShow: 5,
				slidesToScroll: 1,
				infinite: false,
				arrows: true,
				appendArrows: $nav.length ? $nav : $list,
				// Etichette tradotte dal server (quelle di Slick sono in inglese). Slick vuole una stringa HTML: con un
				// oggetto jQuery dà per scontato che le frecce siano già nella pagina e non le aggiunge
				prevArrow: arrow( 'slick-prev', $list.attr( 'data-label-prev' ) ),
				nextArrow: arrow( 'slick-next', $list.attr( 'data-label-next' ) ),
				dots: false,
				speed: 300,
				responsive: [
					{ breakpoint: 1024, settings: { slidesToShow: 4 } },
					{ breakpoint: 767, settings: { slidesToShow: 3 } },
					{ breakpoint: 560, settings: { slidesToShow: 2 } }
				]
			} );
		} );
	} );
}( jQuery ) );

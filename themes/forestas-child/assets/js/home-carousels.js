/**
 * Caroselli del catasto per attività e del catalogo della home (oc:9005), come nella tav. 1 del wireframe: Slick non
 * infinito con 5 card (4 sotto 1024px, 3 sotto 767px, 2 sotto 560px) e le frecce tonde nella testata. Slick toglie dal
 * tasto Tab le card fuori vista; la traccia non annuncia gli spostamenti (aria-live off).
 */
( function ( $ ) {
	'use strict';

	// Immagine del box della home che non si carica (oc:9091): si toglie e resta il segnaposto della card. Con alt="" e
	// le misure fisse della card, Chrome disegnerebbe l'icona dell'immagine rotta. L'ascolto in cattura c'è da subito; le
	// immagini già fallite prima dello script si riconoscono da decode(), che le rifiuta (un SVG senza misure no)
	var MEDIA_IMG = '[data-forestas-carousel] .forestas-card__media img';
	document.addEventListener( 'error', function ( event ) {
		var img = event.target;
		if ( img && 'IMG' === img.tagName && img.matches( MEDIA_IMG ) ) {
			img.remove();
		}
	}, true );

	function dropIfBroken( img ) {
		if ( img.complete && 0 === img.naturalWidth && img.decode ) {
			img.decode().catch( function () {
				img.remove();
			} );
		}
	}

	// Icone del set dello shard nelle card (oc:9091): ogni disegno occupa una parte diversa del suo riquadro 1024×1024
	// (lo stivale tutta la larghezza, l'escursionista due terzi), e a parità di riquadro sembrano di misure diverse. Il
	// viewBox si stringe sul disegno, in un quadrato centrato: ogni icona riempie il riquadro della card allo stesso modo.
	// Senza JavaScript restano come le dà il plugin
	function fitIcon( svg ) {
		var box;
		try {
			box = svg.getBBox();
		} catch ( e ) {
			return;
		}
		if ( ! box.width || ! box.height ) {
			return;
		}
		var side = Math.max( box.width, box.height );
		svg.setAttribute( 'viewBox', [ box.x - ( side - box.width ) / 2, box.y - ( side - box.height ) / 2, side, side ].join( ' ' ) );
	}

	function arrow( cls, label ) {
		var safe = String( label || '' ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' );
		return '<button type="button" class="' + cls + '" aria-label="' + safe + '"></button>';
	}

	$( function () {
		document.querySelectorAll( MEDIA_IMG ).forEach( dropIfBroken );
		document.querySelectorAll( '.forestas-home-cc__icon svg' ).forEach( fitIcon );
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
					{ breakpoint: 560, settings: { slidesToShow: 2 } },
					// Una card e un pezzo della successiva (padding della lista in home.css): con due la card è troppo
					// stretta per i nomi lunghi. Slick applica la soglia sotto il valore, la media query di home.css fino a
					// 399px (oc:9120)
					{ breakpoint: 400, settings: { slidesToShow: 1 } }
				]
			} );
		} );
	} );
}( jQuery ) );

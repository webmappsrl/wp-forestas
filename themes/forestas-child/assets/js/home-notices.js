/**
 * Fascia degli avvisi della home (oc:9005): con più avvisi ne mostra uno ogni 5 secondi, con il contatore «1 di 3».
 * Il pulsante ferma e riprende lo scorrimento (WCAG 2.2.2); si ferma anche mentre il mouse o il focus sono sulla
 * fascia; con «riduci il movimento» parte fermo. Il cambio non si annuncia allo screen reader (aria-live off).
 */
( function () {
	'use strict';

	Array.prototype.forEach.call( document.querySelectorAll( '.forestas-home-notices' ), function ( band ) {
		var items = band.querySelectorAll( '.forestas-home-notices__item' );
		var pause = band.querySelector( '.forestas-home-notices__pause' );
		var counter = band.querySelector( '.forestas-home-notices__counter' );
		var current = 0;
		var stopped = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var held = false;
		if ( items.length < 2 || ! pause || ! counter ) {
			return;
		}
		function show( index ) {
			items[ current ].hidden = true;
			current = index;
			items[ current ].hidden = false;
			counter.textContent = ( current + 1 ) + ' ' + counter.getAttribute( 'data-of' ) + ' ' + items.length;
		}
		// Un'etichetta sola («Ferma lo scorrimento degli avvisi») e aria-pressed: premuto vuol dire fermo
		function render() {
			pause.setAttribute( 'aria-pressed', stopped ? 'true' : 'false' );
			pause.querySelector( 'i' ).className = stopped ? 'fas fa-play' : 'fas fa-pause';
		}
		setInterval( function () {
			if ( ! stopped && ! held ) {
				show( ( current + 1 ) % items.length );
			}
		}, 5000 );
		pause.addEventListener( 'click', function () {
			stopped = ! stopped;
			render();
		} );
		[ 'mouseenter', 'focusin' ].forEach( function ( type ) {
			band.addEventListener( type, function () {
				held = true;
			} );
		} );
		[ 'mouseleave', 'focusout' ].forEach( function ( type ) {
			band.addEventListener( type, function () {
				held = band.matches( ':hover' ) || band.contains( document.activeElement );
			} );
		} );
		render();
	} );
}() );

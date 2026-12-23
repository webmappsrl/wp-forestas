/*
 * Schede di una pagina a schede (oc:8759, [forestas_schede] in inc/news.php): sotto 860px la fila scorre
 * in orizzontale per conto suo; all'apertura si porta sulla scheda aperta, senza muovere la pagina, e con la tastiera su
 * quella che ha il focus: da solo il browser la lascia tagliata sul bordo (oc:9214).
 */
( function () {
	'use strict';

	document.querySelectorAll( '.forestas-schede' ).forEach( function ( fila ) {
		function centra( scheda ) {
			if ( scheda && fila.scrollWidth > fila.clientWidth ) {
				fila.scrollLeft = scheda.offsetLeft - ( fila.clientWidth - scheda.offsetWidth ) / 2;
			}
		}
		centra( fila.querySelector( '[aria-current="page"]' ) );
		fila.addEventListener( 'focusin', function ( e ) {
			// Solo da tastiera: con il mouse la scheda si sposterebbe da sotto il puntatore prima del clic
			if ( e.target.matches( 'a:focus-visible' ) ) {
				centra( e.target );
			}
		} );
	} );
} )();

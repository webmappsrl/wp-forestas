/**
 * Ordine delle card dei caroselli nel riquadro «Contenuti della home» (oc:9005, inc/home-admin.php): «Su» e «Giù»
 * spostano la card nell'elenco e rinumerano da 1 i campi nascosti delle posizioni, che il salvataggio della pagina
 * legge. Ogni spostamento si annuncia nel messaggio di stato (role="status") e il focus resta sul pulsante premuto.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-card-act]' );
		var list   = button ? button.closest( '[data-card-order]' ) : null;
		if ( ! list ) {
			return;
		}
		event.preventDefault();
		var item = button.closest( 'li' );
		if ( 'up' === button.getAttribute( 'data-card-act' ) && item.previousElementSibling ) {
			list.insertBefore( item, item.previousElementSibling );
		} else if ( 'down' === button.getAttribute( 'data-card-act' ) && item.nextElementSibling ) {
			list.insertBefore( item.nextElementSibling, item );
		}
		Array.prototype.forEach.call( list.children, function ( row, index ) {
			row.querySelector( 'input[type="hidden"]' ).value = String( index + 1 );
		} );
		button.focus();
		var status = list.nextElementSibling;
		if ( status && status.getAttribute( 'role' ) === 'status' ) {
			var position = Array.prototype.indexOf.call( list.children, item ) + 1;
			status.textContent = list.getAttribute( 'data-moved' ).replace( '%1$s', item.getAttribute( 'data-name' ) ).replace( '%2$d', String( position ) );
		}
	} );
}() );

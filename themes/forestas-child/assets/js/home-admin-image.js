/**
 * Campi immagine del riquadro «Contenuti della home» (oc:9213, inc/home-admin.php): «Scegli immagine» apre la libreria
 * media, «Togli immagine» rimette l'anteprima di quella predefinita. Il valore è l'id nel campo nascosto e si salva con
 * la pagina. La riga di stato dice quale immagine è in uso, con il nome del file: cambia anche passando da una foto a
 * un'altra, e lo screen reader lo annuncia.
 */
( function () {
	'use strict';

	function show( box, id, url, file ) {
		var remove = box.querySelector( '[data-image-act="remove"]' );
		box.querySelector( 'input[type="hidden"]' ).value = id;
		box.querySelector( 'img' ).src = url;
		box.querySelector( '[role="status"]' ).textContent = id ? box.dataset.textChosen + ': ' + file : box.dataset.textDefault;
		remove.hidden = ! id;
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-image-act]' );
		if ( ! button ) {
			return;
		}
		var box = button.closest( '.forestas-home-image' );
		var choose = box.querySelector( '[data-image-act="choose"]' );
		if ( 'remove' === button.dataset.imageAct ) {
			show( box, '', box.dataset.default );
			// Il pulsante premuto sparisce: il focus passa a quello accanto
			choose.focus();
			return;
		}
		var frame = window.wp.media( { title: box.dataset.frameTitle, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			show( box, image.id, image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url, image.filename );
		} );
		frame.on( 'close', function () {
			choose.focus();
		} );
		frame.open();
	} );
}() );

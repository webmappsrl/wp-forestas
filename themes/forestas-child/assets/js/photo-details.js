/**
 * Campi nei dettagli di una foto (oc:9215; PHP in inc/photo-details-admin.php): taglio sul sito, titolo, autore, credits, testo
 * alternativo, URL del file. Si spostano nella pagina e non solo alla vista, così Tab e lettori di schermo seguono lo stesso
 * ordine. Il pulsante del taglio apre la finestra di image-framing.js, che ne ascolta il clic.
 */
( function () {
	'use strict';

	var settings = window.forestasPhotoDetails;
	if ( ! settings ) {
		return;
	}

	function cropField( id ) {
		var field = document.createElement( 'div' );
		field.className = 'setting forestas-framing-field';
		field.innerHTML = '<div class="name"></div><div class="value"><button type="button" class="button" aria-haspopup="dialog"></button><div class="forestas-framing-saved"></div></div>';
		field.querySelector( '.name' ).textContent = settings.crop;
		var button = field.querySelector( 'button' );
		button.textContent = settings.cropButton;
		button.setAttribute( 'data-forestas-framing', id );
		return field;
	}

	// Copia del campo del titolo: stesso aspetto, e WordPress salva da solo ogni campo con `data-setting`
	function textField( title, key, value ) {
		var field = title.cloneNode( true );
		var input = field.querySelector( 'input' );
		var label = field.querySelector( 'label' );
		field.setAttribute( 'data-setting', key );
		input.id += '-' + key;
		input.value = value;
		label.htmlFor = input.id;
		label.textContent = settings.credits[ key ];
		return field;
	}

	function arrange( details, photo ) {
		var title = details.querySelector( '[data-setting="title"]' );
		var alt = details.querySelector( '[data-setting="alt"]' );
		// Solo le foto hanno il testo alternativo
		if ( ! title || ! alt ) {
			return;
		}
		alt.before( title );
		if ( photo.get( 'forestasFraming' ) ) {
			title.before( cropField( photo.id ) );
		}
		var input;
		Object.keys( settings.credits ).forEach( function ( key ) {
			var field = textField( title, key, photo.get( key ) || '' );
			input = field.querySelector( 'input' );
			alt.before( field );
		} );
		if ( photo.get( 'forestasCreditsHelp' ) ) {
			var help = document.createElement( 'p' );
			help.className = 'description';
			help.id = input.id + '-help';
			help.textContent = photo.get( 'forestasCreditsHelp' );
			input.setAttribute( 'aria-describedby', help.id );
			alt.before( help );
		}
	}

	// Finestre dei media: WordPress riscrive i campi ogni volta che ridisegna i dettagli
	var Details = window.wp && wp.media && wp.media.view && wp.media.view.Attachment && wp.media.view.Attachment.Details;
	if ( Details ) {
		var render = Details.prototype.render;
		Details.prototype.render = function () {
			render.apply( this, arguments );
			arrange( this.el, this.model );
			return this;
		};
	}

	// Pagina della foto: il titolo è già in cima; Autore e Credits sono la tabella dei campi aggiunti
	var pageAlt = document.querySelector( '.attachment-alt-text' );
	var pageCredits = document.querySelector( '.compat-attachment-fields' );
	if ( pageAlt && settings.photo ) {
		pageAlt.before( cropField( settings.photo ) );
	}
	if ( pageAlt && pageCredits ) {
		pageAlt.before( pageCredits );
	}
} )();

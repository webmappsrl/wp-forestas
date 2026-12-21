/**
 * Editor della slide (oc:9201): sotto l'editor il numero di caratteri del testo su FORESTAS_SLIDE_TEXT_MAX e, se un
 * testo cambiato supera il limite, la spiegazione in rosso e i pulsanti «Salva bozza», «Pubblica» e «Aggiorna»
 * disattivati. Il conteggio è quello della home (forestas_home_slide_text() in inc/home.php): tag tolti, paragrafi e a
 * capo come uno spazio, spazi uniti. Una slide di prima più lunga si salva finché il testo non cambia. Il controllo che
 * non dipende dal browser è sul server (inc/slide-admin.php). Lo screen reader sente la spiegazione solo quando cambia
 * (role="status"), non il numero a ogni tasto: il numero si legge passando sul contatore.
 */
( function ( $ ) {
	'use strict';

	var config = window.forestasSlideLimit;
	var textarea = document.getElementById( 'content' );
	var editorBox = document.getElementById( 'postdivrich' );
	if ( ! config || ! textarea || ! editorBox ) {
		return;
	}

	var counter = document.createElement( 'p' );
	counter.id = 'forestas-slide-counter';
	counter.className = 'forestas-slide-counter';
	var status = document.createElement( 'p' );
	status.className = 'forestas-slide-counter__status';
	status.setAttribute( 'role', 'status' );
	editorBox.parentNode.insertBefore( status, editorBox.nextSibling );
	editorBox.parentNode.insertBefore( counter, editorBox.nextSibling );

	var visibleText = function ( html ) {
		var doc = new DOMParser().parseFromString( '<body>' + html.replace( /<\/p>|<br\s*\/?>/gi, ' ' ) + '</body>', 'text/html' );
		return ( doc.body.textContent || '' ).replace( /[\s\u00a0]+/g, ' ' ).trim();
	};
	var currentHtml = function () {
		var editor = window.tinymce && window.tinymce.get( 'content' );
		return editor && ! editor.isHidden() ? editor.getContent() : textarea.value;
	};
	var original = visibleText( textarea.value );
	var lastStatus = null;

	var update = function () {
		var text = visibleText( currentHtml() );
		var length = Array.from( text ).length; // caratteri, come mb_strlen
		var over = length > config.max;
		var blocked = over && text !== original;
		var message = blocked ? config.over : ( over ? config.legacy : '' );
		counter.textContent = config.label.replace( '%1$d', length ).replace( '%2$d', config.max );
		counter.classList.toggle( 'is-over', over );
		if ( message !== lastStatus ) {
			status.textContent = message.replace( '%d', config.max );
			status.classList.toggle( 'is-over', blocked );
			lastStatus = message;
		}
		[ 'publish', 'save-post' ].forEach( function ( id ) {
			var button = document.getElementById( id );
			if ( button ) {
				button.disabled = blocked;
				if ( blocked ) {
					button.setAttribute( 'aria-describedby', 'forestas-slide-counter' );
				} else {
					button.removeAttribute( 'aria-describedby' );
				}
			}
		} );
	};

	textarea.addEventListener( 'input', update );
	var watch = function ( editor ) {
		if ( editor && 'content' === editor.id ) {
			editor.on( 'input keyup change SetContent undo redo', update );
			update();
		}
	};
	// L'editor visuale (TinyMCE) può partire prima o dopo questo script
	$( document ).on( 'tinymce-editor-init', function ( event, editor ) {
		watch( editor );
	} );
	watch( window.tinymce && window.tinymce.get( 'content' ) );
	// Passando da «Visuale» a «Testo» e ritorno il testo è lo stesso, ma il pannello mostrato cambia
	$( document ).on( 'click', '#content-html, #content-tmce', function () {
		window.setTimeout( update, 0 );
	} );
	update();
}( jQuery ) );

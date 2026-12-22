/**
 * Editor della slide (oc:9201): sotto il testo e sotto il «Titolo visualizzato» il numero di caratteri sul massimo della
 * home e, se un testo o un titolo cambiato supera il limite, la spiegazione in rosso e i pulsanti «Salva bozza»,
 * «Pubblica» e «Aggiorna» disattivati. Si conta come nella home (inc/home.php): il testo con i tag tolti e paragrafi e
 * a capo come uno spazio (forestas_home_slide_text()), il titolo con gli spazi uniti (forestas_home_slide_title_text()).
 * Una slide di prima più lunga si salva finché quel campo non cambia. Titolo e testo sono anche obbligatori per
 * pubblicare: vuoti, «Pubblica» e «Aggiorna» restano disattivati e la riga sotto il contatore lo dice; «Salva bozza» no.
 * Il controllo che non dipende dal browser è sul server (inc/slide-admin.php). Lo screen reader sente la spiegazione
 * solo quando cambia (role="status"), non il numero a ogni tasto: il numero si legge passando sul contatore.
 */
( function ( $ ) {
	'use strict';

	var config = window.forestasSlideLimit;
	if ( ! config ) {
		return;
	}
	var counters = [];

	var squeeze = function ( text ) {
		return text.replace( /[\s\u00a0]+/g, ' ' ).trim();
	};
	var visibleText = function ( html ) {
		var doc = new DOMParser().parseFromString( '<body>' + html.replace( /<\/p>|<br\s*\/?>/gi, ' ' ) + '</body>', 'text/html' );
		return squeeze( doc.body.textContent || '' );
	};

	// «Salva bozza», «Pubblica» e «Aggiorna» disattivati finché un campo cambiato supera il suo limite; «Pubblica» e
	// «Aggiorna» anche finché titolo o testo, obbligatori, sono vuoti: una bozza si salva anche senza. Il pulsante
	// disattivato rimanda alla spiegazione del campo che lo ferma
	var updateButtons = function () {
		[ [ 'publish', true ], [ 'save-post', false ] ].forEach( function ( pair ) {
			var button = document.getElementById( pair[ 0 ] );
			if ( ! button ) {
				return;
			}
			var stopping = counters.filter( function ( counter ) {
				return counter.blocked || ( pair[ 1 ] && counter.missing );
			} );
			button.disabled = stopping.length > 0;
			if ( stopping.length ) {
				button.setAttribute( 'aria-describedby', stopping.map( function ( counter ) {
					return counter.status.id;
				} ).join( ' ' ) );
			} else {
				button.removeAttribute( 'aria-describedby' );
			}
		} );
	};

	// Contatore e spiegazione dopo l'elemento $after, per il campo letto da read() con i testi di texts; focus() porta il
	// cursore sul campo
	var addCounter = function ( name, after, read, texts, focus ) {
		var element = document.createElement( 'p' );
		element.id = 'forestas-slide-counter-' + name;
		element.className = 'forestas-slide-counter';
		var status = document.createElement( 'p' );
		status.id = element.id + '-status';
		status.className = 'forestas-slide-counter__status';
		status.setAttribute( 'role', 'status' );
		after.parentNode.insertBefore( status, after.nextSibling );
		after.parentNode.insertBefore( element, after.nextSibling );
		var counter = { element: element, status: status, blocked: false, missing: false, focus: focus };
		var original = read();
		var lastMessage = null;
		counter.update = function () {
			var text = read();
			var length = Array.from( text ).length; // caratteri, come mb_strlen
			var over = length > texts.max;
			var message;
			counter.blocked = over && text !== original;
			counter.missing = 0 === length;
			if ( counter.blocked ) {
				message = texts.over;
			} else if ( counter.missing ) {
				message = texts.empty;
			} else {
				message = over ? texts.legacy : '';
			}
			element.textContent = texts.label.replace( '%1$d', length ).replace( '%2$d', texts.max );
			element.classList.toggle( 'is-over', over );
			if ( message !== lastMessage ) {
				status.textContent = message.replace( '%d', texts.max );
				status.classList.toggle( 'is-over', counter.blocked );
				lastMessage = message;
			}
			updateButtons();
		};
		counters.push( counter );
		counter.update();
		return counter;
	};

	// Titolo del post e ordinamento letti dagli screen reader con il loro aiuto (inc/slide-admin.php)
	[ [ 'title', 'forestas-slide-title-help' ], [ 'menu_order', 'forestas-slide-order-help' ] ].forEach( function ( pair ) {
		var input = document.getElementById( pair[ 0 ] );
		if ( input && document.getElementById( pair[ 1 ] ) ) {
			input.setAttribute( 'aria-describedby', pair[ 1 ] );
		}
	} );

	// Titolo visualizzato, nel riquadro «Slide»
	var title = document.getElementById( 'forestas-slide-heading' );
	if ( title && config.title ) {
		var titleCounter = addCounter( 'title', title.closest( '.forestas-slide-field' ) || title, function () {
			return squeeze( title.value );
		}, config.title, function () {
			title.focus();
		} );
		title.addEventListener( 'input', titleCounter.update );
		// Stando sul campo lo screen reader legge anche il conteggio, dopo l'aiuto del campo se c'è
		var help = title.parentNode.querySelector( '.description' );
		if ( help ) {
			help.id = help.id || 'forestas-slide-heading-help';
		}
		title.setAttribute( 'aria-describedby', ( help ? help.id + ' ' : '' ) + titleCounter.element.id );
	}

	// Testo, nell'editor visuale (TinyMCE) o testuale
	var textarea = document.getElementById( 'content' );
	var editorBox = document.getElementById( 'postdivrich' );
	if ( textarea && editorBox && config.text ) {
		var read = function () {
			var editor = window.tinymce && window.tinymce.get( 'content' );
			return visibleText( editor && ! editor.isHidden() ? editor.getContent() : textarea.value );
		};
		// Dopo l'aiuto del testo, come per il titolo
		var textCounter = addCounter( 'text', document.getElementById( 'forestas-slide-text-help' ) || editorBox, read, config.text, function () {
			var editor = window.tinymce && window.tinymce.get( 'content' );
			if ( editor && ! editor.isHidden() ) {
				editor.focus();
			} else {
				textarea.focus();
			}
		} );
		textarea.addEventListener( 'input', textCounter.update );
		// Lo screen reader legge aiuto e conteggio insieme al testo: nella scheda «Codice» con aria-describedby; l'editor
		// visuale sta in un iframe, che non vede gli id della pagina, e si descrive come fa WordPress, con il title
		// dell'iframe («Area testo elaborato. Premi…»), a cui si aggiunge l'aiuto
		var textHelp = document.getElementById( 'forestas-slide-text-help' );
		textarea.setAttribute( 'aria-describedby', ( textHelp ? textHelp.id + ' ' : '' ) + textCounter.element.id );
		textarea.setAttribute( 'aria-required', 'true' );
		var watch = function ( editor ) {
			if ( editor && 'content' === editor.id ) {
				editor.on( 'input keyup change SetContent undo redo', textCounter.update );
				textCounter.update();
				var frame = editor.iframeElement;
				if ( frame && textHelp && -1 === ( frame.title || '' ).indexOf( textHelp.textContent ) ) {
					frame.title = squeeze( ( frame.title || '' ) + ' ' + textHelp.textContent );
				}
			}
		};
		// L'editor visuale (TinyMCE) può partire prima o dopo questo script
		$( document ).on( 'tinymce-editor-init', function ( event, editor ) {
			watch( editor );
		} );
		watch( window.tinymce && window.tinymce.get( 'content' ) );
		// Passando da «Visuale» a «Testo» e ritorno il testo è lo stesso, ma il pannello mostrato cambia
		$( document ).on( 'click', '#content-html, #content-tmce', function () {
			window.setTimeout( textCounter.update, 0 );
		} );
	}

	// Invio in un campo salva la slide anche con i pulsanti disattivati: WordPress ha un pulsante «Salva» nascosto, il
	// primo del modulo, che Invio preme. Finché un campo cambiato supera il limite il salvataggio si ferma qui e il cursore
	// va sul campo da accorciare; l'anteprima resta possibile. Il server scarterebbe comunque il campo, ma la pagina dopo
	// direbbe anche «Articolo aggiornato». Legato all'avvio, il controllo passa prima di quello di WordPress
	// (submit.edit-post), che a salvataggio fermato non mostra la rotella e non disattiva i pulsanti.
	// Su una slide pubblicata (o programmata) Invio aggiornerebbe anche con titolo o testo vuoti: si ferma allo stesso modo;
	// su una bozza Invio salva la bozza, che può restare incompleta
	$( '#post' ).on( 'submit', function ( event ) {
		var preview = document.getElementById( 'wp-preview' );
		var original = document.getElementById( 'original_post_status' );
		var published = original && -1 !== [ 'publish', 'future' ].indexOf( original.value );
		var first = counters.filter( function ( counter ) {
			return counter.blocked || ( published && counter.missing );
		} )[ 0 ];
		if ( ! first || ( preview && 'dopreview' === preview.value ) ) {
			return;
		}
		event.preventDefault();
		first.focus();
	} );
}( jQuery ) );

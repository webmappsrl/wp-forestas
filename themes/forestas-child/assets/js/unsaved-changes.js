/**
 * Un solo avviso «modifiche non salvate» per tutto il modulo aperto nel pannello (oc:9212, inc/unsaved-changes.php).
 * WordPress avvisa solo per titolo, testo e riassunto, e per il testo smette dopo il primo salvataggio automatico nel browser
 * (15 secondi), che segna l'editor come pulito: foto, date, categorie, allegati e campi del sito si perdevano in silenzio.
 *
 * I campi si confrontano con quelli all'apertura e non si contano gli eventi: la foto in evidenza non ne lancia, e chi torna
 * al valore di prima non ha niente da salvare. Un pezzo del modulo che ha regole sue si aggiunge con addPart(), come gli
 * accordion (accordion-admin.js).
 */
( function () {
	'use strict';

	// Li aggiorna WordPress da solo mentre la pagina è aperta, o servono solo a lui
	var TECHNICAL = /nonce|^(active_post_lock|auto_draft|wp-preview|referredby|_wp_http_referer|_wp_original_http_referer)$|^(hidden|cur|original)_/;
	var BUTTONS = [ 'submit', 'button', 'reset', 'image' ];

	/** Valori dei campi, per nome: così un riquadro spostato nella pagina non conta, l'ordine degli allegati sì. */
	function readFields( elements, isSkipped ) {
		var values = {};
		Array.prototype.forEach.call( elements, function ( element ) {
			var name = element.name;
			if ( ! name || -1 !== BUTTONS.indexOf( element.type ) || TECHNICAL.test( name ) || ( isSkipped && isSkipped( name ) ) ) {
				return;
			}
			if ( ( 'checkbox' === element.type || 'radio' === element.type ) && ! element.checked ) {
				return;
			}
			values[ name ] = values[ name ] || [];
			if ( 'select-multiple' === element.type ) {
				Array.prototype.forEach.call( element.options, function ( option ) {
					if ( option.selected ) {
						values[ name ].push( option.value );
					}
				} );
			} else {
				values[ name ].push( element.value );
			}
		} );
		return values;
	}

	function differs( before, after ) {
		return Object.keys( before ).concat( Object.keys( after ) ).some( function ( name ) {
			return JSON.stringify( before[ name ] || [] ) !== JSON.stringify( after[ name ] || [] );
		} );
	}

	if ( typeof module === 'object' && module.exports ) {
		module.exports = { readFields: readFields, differs: differs };
		return;
	}

	var $ = window.jQuery;
	var texts = window.forestasUnsavedTexts;
	var form = document.querySelector( 'form#post, form#edittag, form.forestas-panel-form' );
	var parts = [];
	var saving = false;
	var leaveAllowedUntil = 0;

	/** part = { owns: RegExp dei nomi dei suoi campi, changed(): boolean, saved(), autosaving(), autosaved() }: solo changed serve. */
	function addPart( part ) {
		parts.push( part );
	}
	window.forestasUnsavedChanges = { addPart: addPart };
	if ( ! form ) {
		return;
	}

	function tell( event ) {
		parts.forEach( function ( part ) {
			if ( part[ event ] ) {
				part[ event ]();
			}
		} );
	}

	function hasChanges() {
		return ! saving && parts.some( function ( part ) {
			return part.changed();
		} );
	}

	/** Le proprie bozze WordPress le salva davvero, con il salvataggio automatico e con l'anteprima. */
	function isOwnDraft() {
		return /^(auto-)?draft$/.test( $( '#original_post_status' ).val() ) && $( '#post_author' ).val() === $( '#user-id' ).val();
	}

	// Tutti i campi del modulo, tranne quelli di cui risponde un altro pezzo
	( function () {
		var initial = null;
		var sent;
		function read() {
			return readFields( form.elements, function ( name ) {
				return parts.some( function ( part ) {
					return part.owns && part.owns.test( name );
				} );
			} );
		}
		function saved() {
			initial = read();
		}
		addPart( {
			changed: function () {
				return null !== initial && differs( initial, read() );
			},
			saved: saved,
			autosaving: function () {
				sent = read();
			},
			autosaved: function () {
				initial.post_title = sent.post_title;
				initial.excerpt = sent.excerpt;
			}
		} );
		// Dopo gli script che riempiono i campi all'apertura
		$( function () {
			window.setTimeout( saved, 0 );
		} );
	}() );

	// Il testo: l'editor visuale riscrive l'HTML da sé, quindi lì vale il suo segnale «dirty», e in «Codice» il valore del campo
	( function () {
		var area = 'post' === form.id && document.getElementById( 'content' );
		if ( ! area || ! window.wp || ! window.wp.autosave ) {
			return;
		}
		var touched = false;
		var touchedSinceSent = false;
		var mode = 'code';
		var codeValue = area.value;
		var sentValue;

		function textEditor() {
			return window.tinymce ? window.tinymce.get( 'content' ) : null;
		}
		function touch() {
			touched = true;
			touchedSinceSent = true;
		}
		function update() {
			var editor = textEditor();
			var current = ! editor || editor.isHidden() ? 'code' : 'visual';
			if ( current !== mode ) {
				mode = current;
				codeValue = area.value;
			} else if ( 'code' === mode && area.value !== codeValue ) {
				touch();
				codeValue = area.value;
			}
		}
		function watch( editor ) {
			if ( editor && 'content' === editor.id ) {
				editor.on( 'dirty', touch );
			}
		}
		$( document ).on( 'tinymce-editor-setup', function ( event, editor ) {
			watch( editor );
		} );
		watch( textEditor() );
		addPart( {
			owns: /^content$/,
			changed: function () {
				update();
				return touched;
			},
			saved: function () {
				update();
				touched = false;
			},
			autosaving: function () {
				var editor = textEditor();
				update();
				// L'ultima parola può non essere ancora nel campo inviato: WordPress lo riempie al massimo ogni 3 secondi
				touchedSinceSent = 'visual' === mode && editor.isDirty();
				sentValue = area.value;
			},
			autosaved: function () {
				update();
				touched = touchedSinceSent || ( 'code' === mode && area.value !== sentValue );
			}
		} );
	}() );

	$( document ).on( 'before-autosave', function () {
		tell( 'autosaving' );
	} ).on( 'after-autosave', function ( event, data ) {
		if ( data && data.success && isOwnDraft() ) {
			tell( 'autosaved' );
		}
	} ).on( 'submit', function ( event ) {
		// Sul documento passa dopo i controlli del modulo, che possono fermare il salvataggio (slide-admin.js)
		if ( event.target !== form || event.isDefaultPrevented() ) {
			return;
		}
		// getAttribute e non form.target: un riquadro di Impreza ha un campo che si chiama «target»
		if ( ! /^wp-preview/.test( form.getAttribute( 'target' ) || '' ) ) {
			saving = true;
		} else if ( isOwnDraft() ) {
			tell( 'saved' );
		}
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( Date.now() > leaveAllowedUntil && hasChanges() ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	// Il testo della finestra del browser non si può scrivere: una riga vicino al pulsante dice cosa manca
	var line = document.createElement( 'p' );
	line.className = 'forestas-unsaved';
	line.setAttribute( 'role', 'status' );
	var actions = form.querySelector( '#major-publishing-actions' );
	if ( actions ) {
		actions.insertBefore( line, actions.firstChild );
	} else {
		var button = form.querySelector( '.submit, .edit-tag-actions' );
		if ( button ) {
			button.parentNode.insertBefore( line, button );
		}
	}
	function refresh() {
		var text = hasChanges() ? texts.line : '';
		if ( line.textContent !== text ) {
			line.textContent = text;
		}
	}
	window.setInterval( refresh, 1000 );

	// Prima che il clic arrivi agli altri script: passando da «Codice» a «Visuale» il testo scritto cambia forma, e WPML
	// apre la traduzione con uno script suo, che prima di cambiare pagina prepara già il lavoro
	window.addEventListener( 'click', function ( event ) {
		var changed = hasChanges();
		window.setTimeout( refresh, 0 );
		if ( ! changed || ! event.target.closest || ! event.target.closest( 'a.js-wpml-translate-link' ) ) {
			return;
		}
		if ( window.confirm( texts.translate ) ) {
			leaveAllowedUntil = Date.now() + 10000;
			// Altrimenti per titolo e testo WordPress lo chiederebbe una seconda volta. Se si resta, basta l'avviso di qui
			$( window ).off( 'beforeunload.edit-post' );
		} else {
			event.preventDefault();
			event.stopImmediatePropagation();
		}
	}, true );
}() );

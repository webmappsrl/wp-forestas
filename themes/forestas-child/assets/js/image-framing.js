/**
 * Finestra «Scegli la parte da vedere» (oc:9215; PHP in inc/image-framing-admin.php). La apre il pulsante nei dettagli di una
 * foto, che WordPress può ridisegnare in ogni momento: il clic si ascolta sul documento e il pulsante si cerca di nuovo alla
 * chiusura. È un `<dialog>` aperto con showModal(), così sta sopra la finestra dei media e tiene il focus.
 *
 * La scelta è `common` più le correzioni dei singoli formati in `formats`; `selected` è il formato che i cursori cambiano, vuoto
 * per la scelta comune. Ogni modifica passa da change() e ridisegna tutto con render().
 */
( function () {
	'use strict';

	var settings = window.forestasImageFraming;
	var geometry = window.forestasFramingGeometry;
	if ( ! settings || ! geometry || ! window.wp || ! wp.apiFetch || ! wp.a11y ) {
		return;
	}
	var texts = settings.texts;
	var opening = false;

	// Elemento con attributi e figli: i testi entrano come testo, mai come HTML
	function el( tag, attributes, children ) {
		var node = document.createElement( tag );
		Object.keys( attributes || {} ).forEach( function ( name ) {
			node.setAttribute( name, attributes[ name ] );
		} );
		( children || [] ).forEach( function ( child ) {
			node.append( child );
		} );
		return node;
	}

	function button( text, attributes ) {
		return el( 'button', Object.assign( { type: 'button', class: 'button' }, attributes ), [ text ] );
	}

	function number( value ) {
		return value.toLocaleString( settings.locale );
	}

	function request( id, framing ) {
		var options = { path: '/forestas/v1/image-framing/' + id };
		return wp.apiFetch( framing ? Object.assign( options, { method: 'POST', data: { framing: framing } } ) : options );
	}

	// Pulsante e messaggio che si vedono ora: lo stesso campo può stare anche in una finestra dei media chiusa
	function field( id ) {
		var buttons = Array.from( document.querySelectorAll( '[data-forestas-framing="' + id + '"]' ) );
		var opener = buttons.find( function ( node ) {
			return node.getClientRects().length;
		} );
		return { opener: opener, message: opener && opener.parentNode.querySelector( '.forestas-framing-saved' ) };
	}

	// Messaggio accanto al pulsante, detto anche al lettore di schermo: con un role="status" VoiceOver taceva, perché il testo
	// arriva mentre la pagina torna attiva dopo la finestra
	function tell( id, text ) {
		var message = field( id ).message;
		if ( message ) {
			message.textContent = text;
		}
		if ( text ) {
			wp.a11y.speak( text );
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var opener = event.target.closest && event.target.closest( '[data-forestas-framing]' );
		if ( ! opener || opening ) {
			return;
		}
		var id = opener.getAttribute( 'data-forestas-framing' );
		opening = true;
		tell( id, '' );
		request( id ).then( function ( data ) {
			open( id, data );
		} ).catch( function () {
			tell( id, texts.loadFailed );
		} ).then( function () {
			opening = false;
		} );
	} );

	function open( id, data ) {
		var image = data.image;
		var state = { common: data.framing.common, formats: Object.assign( {}, data.framing.formats ), selected: '' };
		var saving = false;

		// Le correzioni nell'ordine dei formati: la stessa scelta dà sempre lo stesso testo
		function framing() {
			var formats = {};
			settings.formats.forEach( function ( format ) {
				if ( state.formats[ format.key ] ) {
					formats[ format.key ] = state.formats[ format.key ];
				}
			} );
			return { common: state.common, formats: formats };
		}

		function current( key ) {
			return state.formats[ key ] || state.common;
		}

		var saved = JSON.stringify( framing() );

		// Foto intera, con il punto e la parte che resta nel formato scelto
		var point = el( 'span', { class: 'forestas-framing__point' } );
		var regions = el( 'span', {} );
		var photo = el( 'div', { class: 'forestas-framing__photo' }, [ el( 'img', { src: image.src, alt: '', draggable: 'false', width: image.width, height: image.height } ), regions, point ] );

		var legend = el( 'div', { class: 'forestas-framing__legend', 'aria-hidden': 'true' } );

		// Cursori
		var sliders = [
			[ 'x', texts.horizontal, 0, 100, 1, texts.fromLeft ],
			[ 'y', texts.vertical, 0, 100, 1, texts.fromTop ],
			[ 'zoom', texts.zoom, 1, 4, 0.1, texts.times ]
		].map( function ( slider ) {
			var inputId = 'forestas-framing-' + slider[ 0 ];
			var input = el( 'input', { type: 'range', id: inputId, min: slider[ 2 ], max: slider[ 3 ], step: slider[ 4 ] } );
			var output = el( 'span', { class: 'forestas-framing__value', 'aria-hidden': 'true' } );
			input.addEventListener( 'input', function () {
				var part = {};
				part[ slider[ 0 ] ] = Number( input.value );
				change( part );
			} );
			return {
				node: el( 'div', { class: 'forestas-framing__slider' }, [ el( 'label', { for: inputId }, [ slider[ 1 ] ] ), output, input ] ),
				render: function ( values ) {
					var text = 'zoom' === slider[ 0 ] && 1 === values.zoom ? texts.noZoom : slider[ 5 ].replace( '%s', number( values[ slider[ 0 ] ] ) );
					input.value = values[ slider[ 0 ] ];
					input.setAttribute( 'aria-valuetext', text );
					output.textContent = text;
				}
			};
		} );
		var scope = el( 'h3', { id: 'forestas-framing-scope' } );
		var reset = button( texts.reset, {} );
		var notice = el( 'div', { class: 'forestas-framing__notice', role: 'status' } );

		// Scelta fra tutti i formati e uno solo, con le anteprime
		function choice( key, label, children ) {
			var radio = el( 'input', { type: 'radio', name: 'forestas-framing-format', value: key, id: 'forestas-framing-format-' + key } );
			radio.addEventListener( 'change', function () {
				state.selected = key;
				render();
			} );
			return { radio: radio, node: el( 'div', { class: 'forestas-framing__format' }, [ radio, el( 'label', { for: radio.id }, [ label ].concat( children ) ) ] ) };
		}

		var all = choice( '', texts.all, [] );
		var formats = settings.formats.map( function ( format ) {
			var changed = el( 'span', { class: 'forestas-framing__badge forestas-framing__badge--changed' }, [ texts.changed ] );
			var previews = format.shapes.map( function ( shape ) {
				var picture = el( 'img', { src: image.src, alt: '', draggable: 'false' } );
				var covers = shape.covers.map( function ( cover ) {
					return el( 'span', { class: 'forestas-framing__cover', style: 'left:' + cover[ 0 ] + '%;top:' + cover[ 1 ] + '%;width:' + cover[ 2 ] + '%;height:' + cover[ 3 ] + '%' } );
				} );
				return {
					picture: picture,
					node: el( 'span', { class: 'forestas-framing__preview', style: '--ratio:' + shape.width / shape.height }, [ el( 'span', { class: 'forestas-framing__frame' }, [ picture ].concat( covers ) ), shape.label ] )
				};
			} );
			var badges = data.usage.formats.indexOf( format.key ) < 0 ? [] : [ ' ', el( 'span', { class: 'forestas-framing__badge' }, [ texts.used ] ) ];
			var item = choice( format.key, format.label, badges.concat( [ ' ', changed ] ) );
			item.node.append( el( 'div', { class: 'forestas-framing__previews', 'aria-hidden': 'true' }, previews.map( function ( preview ) {
				return preview.node;
			} ) ) );
			// Anche le anteprime scelgono il formato, per chi usa il mouse
			item.node.lastChild.addEventListener( 'click', function () {
				item.radio.click();
			} );
			return { format: format, radio: item.radio, node: item.node, changed: changed, previews: previews };
		} );

		var usage = data.usage.places > 1 ? texts.usedMany.replace( '%s', number( data.usage.places ) ) : ( data.usage.places ? texts.usedOnce : texts.unused );
		var title = el( 'h2', { id: 'forestas-framing-title', tabindex: '-1' }, [ texts.title ] );
		var body = el( 'div', { class: 'forestas-framing__body' } );
		var error = el( 'div', { class: 'forestas-framing__error', role: 'alert' } );
		var cancel = button( texts.cancel, {} );
		var save = button( texts.save, { class: 'button button-primary' } );
		body.append(
			el( 'div', { class: 'forestas-framing__column' }, [
				photo,
				legend,
				el( 'p', { class: 'forestas-framing__hint' }, [ texts.hint ] ),
				el( 'div', { role: 'group', 'aria-labelledby': scope.id }, [ scope ].concat( sliders.map( function ( slider ) {
					return slider.node;
				} ), [ reset ] ) )
			] ),
			el( 'div', { class: 'forestas-framing__column' }, [
				el( 'fieldset', { class: 'forestas-framing__formats' }, [ el( 'legend', {}, [ texts.formats ] ), all.node ].concat( formats.map( function ( item ) {
					return item.node;
				} ) ) )
			] )
		);
		var dialog = el( 'dialog', { class: 'forestas-framing', 'aria-labelledby': title.id }, [
			el( 'div', { class: 'forestas-framing__head' }, [ title, el( 'p', {}, [ usage ] ) ] ),
			body,
			notice,
			error,
			el( 'div', { class: 'forestas-framing__foot' }, [ cancel, save ] )
		] );

		function change( part ) {
			var values = Object.assign( {}, current( state.selected ), part );
			if ( state.selected ) {
				state.formats[ state.selected ] = values;
			} else {
				state.common = values;
			}
			render();
		}

		function render() {
			var values = current( state.selected );
			var selected = formats.find( function ( item ) {
				return item.format.key === state.selected;
			} );
			var blurred = [];
			point.style.left = values.x + '%';
			point.style.top = values.y + '%';
			sliders.forEach( function ( slider ) {
				slider.render( values );
			} );
			regions.replaceChildren.apply( regions, selected ? selected.format.shapes.map( function ( shape ) {
				var part = geometry.region( image, shape, values );
				return el( 'span', { class: 'forestas-framing__region', style: 'left:' + part.left + '%;top:' + part.top + '%;width:' + part.width + '%;height:' + part.height + '%' } );
			} ) : [] );
			legend.replaceChildren.apply( legend, selected ? selected.format.shapes.map( function ( shape ) {
				return el( 'span', {}, [ shape.label ] );
			} ) : [] );
			formats.forEach( function ( item ) {
				var own = current( item.format.key );
				item.changed.hidden = ! state.formats[ item.format.key ];
				item.previews.forEach( function ( preview ) {
					preview.picture.style.cssText = geometry.style( own );
				} );
				if ( item.format.shapes.some( function ( shape ) {
					return geometry.isBlurred( image, shape, own );
				} ) ) {
					blurred.push( item.format.label );
				}
			} );
			( selected || all ).radio.checked = true;
			scope.textContent = selected ? texts.only.replace( '%s', selected.format.label ) : texts.all;
			reset.hidden = ! state.formats[ state.selected ];
			// Solo quando cambia, altrimenti il lettore di schermo lo ripete a ogni passo di un cursore
			var warning = blurred.length ? texts.blurred.replace( '%s', blurred.join( ', ' ) ) : '';
			if ( notice.textContent !== warning ) {
				notice.textContent = warning;
			}
		}

		// Clic e trascinamento sulla foto, in percentuali intere come i cursori
		function follow( event ) {
			var box = photo.getBoundingClientRect();
			var percent = function ( value ) {
				return Math.round( 100 * Math.min( 1, Math.max( 0, value ) ) );
			};
			change( { x: percent( ( event.clientX - box.left ) / box.width ), y: percent( ( event.clientY - box.top ) / box.height ) } );
		}
		photo.addEventListener( 'pointerdown', function ( event ) {
			if ( event.button ) {
				return;
			}
			photo.setPointerCapture( event.pointerId );
			follow( event );
		} );
		photo.addEventListener( 'pointermove', function ( event ) {
			if ( photo.hasPointerCapture( event.pointerId ) ) {
				follow( event );
			}
		} );

		reset.addEventListener( 'click', function () {
			delete state.formats[ state.selected ];
			render();
			// Il pulsante sparisce: il focus torna sul formato
			dialog.querySelector( '[name="forestas-framing-format"]:checked' ).focus();
		} );

		// WordPress ascolta i tasti sul body: frecce e Esc cambierebbero la foto o chiuderebbero la finestra dei media
		function modal( node, escape ) {
			node.addEventListener( 'keydown', function ( event ) {
				event.stopPropagation();
				if ( 'Escape' === event.key ) {
					event.preventDefault();
					escape();
				}
			} );
			node.addEventListener( 'cancel', function ( event ) {
				event.preventDefault();
				escape();
			} );
			document.body.append( node );
			node.showModal();
		}

		function close( message ) {
			dialog.close();
			dialog.remove();
			var target = field( id );
			if ( target.opener ) {
				target.opener.focus();
			}
			// Dopo il focus: detto insieme, il lettore di schermo legge solo il pulsante
			setTimeout( function () {
				tell( id, message );
			}, 200 );
		}

		function leave() {
			if ( saving ) {
				return;
			}
			if ( JSON.stringify( framing() ) === saved ) {
				close( '' );
				return;
			}
			var stay = button( texts.stay, { class: 'button button-primary' } );
			var discard = button( texts.discard, {} );
			var question = el( 'dialog', { class: 'forestas-framing forestas-framing--question', role: 'alertdialog', 'aria-labelledby': 'forestas-framing-question' }, [ el( 'h2', { id: 'forestas-framing-question' }, [ texts.question ] ), el( 'div', { class: 'forestas-framing__foot' }, [ discard, stay ] ) ] );
			var back = function () {
				question.close();
				question.remove();
				cancel.focus();
			};
			stay.addEventListener( 'click', back );
			discard.addEventListener( 'click', function () {
				question.close();
				question.remove();
				close( '' );
			} );
			modal( question, back );
			stay.focus();
		}

		cancel.addEventListener( 'click', leave );
		save.addEventListener( 'click', function () {
			if ( saving ) {
				return;
			}
			saving = true;
			body.inert = true; // una modifica fatta adesso non sarebbe salvata, e la finestra si chiuderebbe lo stesso
			error.textContent = '';
			save.setAttribute( 'aria-disabled', 'true' );
			save.textContent = texts.saving;
			request( id, framing() ).then( function () {
				close( texts.saved );
			} ).catch( function ( failure ) {
				var expired = failure && [ 'rest_cookie_invalid_nonce', 'rest_forbidden' ].indexOf( failure.code ) >= 0;
				error.textContent = expired ? texts.expired : texts.saveFailed;
			} ).then( function () {
				saving = false;
				body.inert = false;
				save.removeAttribute( 'aria-disabled' );
				save.textContent = texts.save;
			} );
		} );

		render();
		modal( dialog, leave );
		title.focus();
	}
} )();

/**
 * Ordine delle slide dalla lista della dashboard (oc:9201, R11; PHP in inc/slide-order.php). Le righe si spostano
 * trascinando la maniglia (jQuery UI Sortable, come la pagina Menu di WordPress) o con i pulsanti «Sposta su» e «Sposta
 * giù», per chi usa la tastiera o un telefono. A ogni spostamento la lista manda le righe nel nuovo ordine e aggiorna
 * la colonna «Posizione nella home» e il numero d'ordine della «Modifica rapida», che altrimenti rimetterebbe il
 * numero vecchio. Se il salvataggio non riesce, le righe tornano com'erano. Gli spostamenti fatti mentre un
 * salvataggio è in corso partono dopo, con l'ordine più recente.
 */
( function ( $ ) {
	'use strict';

	var settings = window.forestasSlideOrder;
	var $list = $( '#the-list' );
	if ( ! settings || ! $list.length ) {
		return;
	}

	var saving = false;
	var pending = null;
	var confirmed = ids();

	function rows() {
		return $list.children( 'tr.iedit' );
	}

	function ids() {
		return rows()
			.map( function () {
				return parseInt( this.id.replace( 'post-', '' ), 10 );
			} )
			.get();
	}

	function format( text, values ) {
		var index = 0;
		return text.replace( /%(\d)\$[sd]|%[sd]/g, function ( match, position ) {
			var value = position ? values[ position - 1 ] : values[ index++ ];
			return String( value );
		} );
	}

	// Con la «Modifica rapida» (o in blocco) aperta: il suo «Aggiorna» salva anche il campo «Ordine», compilato quando si è
	// aperta, e rimette la riga dove sta il modulo; uno spostamento fatto intanto verrebbe annullato
	function editing() {
		return $list.children( 'tr.inline-editor' ).length > 0;
	}

	// Il primo «Sposta su» e l'ultimo «Sposta giù» non fanno nulla: restano raggiungibili da tastiera (aria-disabled),
	// così il fuoco non si perde quando una slide arriva in cima o in fondo. Con la «Modifica rapida» aperta non si
	// sposta nulla: pulsanti inattivi e trascinamento spento
	function refreshButtons() {
		var $rows = rows();
		var locked = editing();
		$rows.each( function ( index ) {
			$( this ).find( '[data-forestas-move="up"]' ).attr( 'aria-disabled', locked || 0 === index ? 'true' : 'false' );
			$( this ).find( '[data-forestas-move="down"]' ).attr( 'aria-disabled', locked || $rows.length - 1 === index ? 'true' : 'false' );
		} );
		$list.toggleClass( 'forestas-slide-order--locked', locked );
		if ( $list.sortable( 'instance' ) ) {
			$list.sortable( 'option', 'disabled', locked );
		}
	}

	function restore( order ) {
		var focused = document.activeElement;
		order.forEach( function ( id ) {
			$list.append( $( '#post-' + id ) );
		} );
		// La riga della «Modifica rapida» aperta torna sotto la sua slide, dove la mette WordPress
		$list.children( 'tr.inline-edit-row' ).each( function () {
			var $edited = $( '#' + this.id.replace( 'edit-', 'post-' ) );
			if ( $edited.length ) {
				$( this ).insertAfter( $edited );
			}
		} );
		refreshButtons();
		// Spostare una riga nel DOM toglie il fuoco al pulsante che c'era dentro
		if ( focused && $list[ 0 ].contains( focused ) ) {
			focused.focus();
		}
	}

	function save( movedId ) {
		var order = ids();
		if ( saving ) {
			pending = movedId;
			return;
		}
		saving = true;
		$.post( window.ajaxurl, { action: settings.action, _ajax_nonce: settings.nonce, ids: order } )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					fail( response && response.data && response.data.message );
					return;
				}
				$.each( response.data.rows, function ( id, row ) {
					$( '#post-' + id + ' .forestas-slide-order__position' ).text( row.label );
					$( '#inline_' + id + ' .menu_order' ).text( row.order );
					// La «Modifica rapida» aperta mentre il salvataggio era in corso ha già copiato il numero vecchio
					$( '#edit-' + id + ' input[name="menu_order"]' ).val( row.order );
				} );
				confirmed = order;
				if ( null === pending ) {
					announce( movedId, order );
				}
			} )
			.fail( function ( xhr ) {
				// «-1» è la risposta di WordPress a un nonce scaduto: riprovare non basta, serve ricaricare la pagina
				var expired = '-1' === xhr.responseText && settings.texts.expired;
				fail( ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) || expired );
			} )
			.always( function () {
				saving = false;
				if ( null !== pending ) {
					var next = pending;
					pending = null;
					save( next );
				}
			} );
	}

	function fail( message ) {
		pending = null;
		restore( confirmed );
		window.wp.a11y.speak( format( settings.texts.failed, [ message || settings.texts.error ] ), 'assertive' );
	}

	function announce( movedId, order ) {
		var $title = $( '#post-' + movedId + ' .row-title' );
		var title = $title.length ? $title.text() : '';
		window.wp.a11y.speak( format( settings.texts.saved, [ title, order.indexOf( movedId ) + 1, order.length ] ) );
	}

	$list.on( 'click', '[data-forestas-move]', function () {
		var $button = $( this );
		if ( 'true' === $button.attr( 'aria-disabled' ) ) {
			if ( editing() ) {
				window.wp.a11y.speak( settings.texts.editing );
			}
			return;
		}
		var $row = $button.closest( 'tr' );
		var $other = 'up' === $button.data( 'forestas-move' ) ? $row.prevAll( 'tr.iedit' ).first() : $row.nextAll( 'tr.iedit' ).first();
		if ( ! $other.length ) {
			return;
		}
		if ( 'up' === $button.data( 'forestas-move' ) ) {
			$row.insertBefore( $other );
		} else {
			$row.insertAfter( $other );
		}
		refreshButtons();
		// Lo spostamento di una riga nel DOM toglie il fuoco al pulsante: torna lì, o sull'altro pulsante della riga se
		// la slide è arrivata in cima o in fondo
		( 'true' === $button.attr( 'aria-disabled' ) ? $row.find( '[data-forestas-move]' ).not( $button ) : $button ).trigger( 'focus' );
		save( parseInt( $row.attr( 'id' ).replace( 'post-', '' ), 10 ) );
	} );

	$list.sortable( {
		items: '> tr.iedit',
		handle: '.forestas-slide-order__handle',
		axis: 'y',
		cursor: 'move',
		placeholder: 'forestas-slide-order-placeholder',
		// La riga trascinata tiene la larghezza delle colonne, che fuori dalla tabella si stringerebbero, e non ha gli id
		// della riga vera (riga, casella, dati della «Modifica rapida»), che resta nella tabella nascosta
		helper: function ( event, $row ) {
			var $cells = $row.children();
			var $helper = $row.clone().removeAttr( 'id' );
			$helper.find( '[id]' ).removeAttr( 'id' );
			$helper.children().each( function ( index ) {
				$( this ).width( $cells.eq( index ).width() );
			} );
			return $helper;
		},
		start: function ( event, ui ) {
			ui.placeholder.height( ui.item.height() ).html( '<td colspan="' + ui.item.children( ':visible' ).length + '"></td>' );
		},
		update: function ( event, ui ) {
			refreshButtons();
			save( parseInt( ui.item.attr( 'id' ).replace( 'post-', '' ), 10 ) );
		},
	} );

	// La «Modifica rapida» si apre e si chiude, e una riga salvata da lì torna ridisegnata, senza eventi propri:
	// basta guardare le righe della lista
	new window.MutationObserver( refreshButtons ).observe( $list[ 0 ], { childList: true } );
	refreshButtons();
} )( jQuery );

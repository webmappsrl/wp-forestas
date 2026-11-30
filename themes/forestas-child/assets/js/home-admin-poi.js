/**
 * Campo «POI in evidenza» del riquadro «Contenuti della home» (oc:9005, inc/home-admin.php): cerca i POI per nome sulla
 * rotta `wmwp/v1/pois` del plugin, li aggiunge all'elenco (al massimo `data-max`), li sposta e li toglie. L'elenco ha un
 * campo nascosto per POI, nell'ordine della home: il salvataggio della pagina lo legge. Ogni azione si annuncia nel
 * messaggio di stato (role="status"); il tasto Invio nel campo di ricerca cerca, senza salvare la pagina.
 */
( function () {
	'use strict';

	var box = document.querySelector( '.forestas-home-poi-pick' );
	if ( ! box ) {
		return;
	}
	var list    = box.querySelector( '.forestas-home-poi-pick__list' );
	var results = box.querySelector( '.forestas-home-poi-pick__results' );
	var status  = box.querySelector( '.forestas-home-poi-pick__status' );
	var query   = box.querySelector( '#forestas-home-poi-q' );
	var max     = parseInt( box.getAttribute( 'data-max' ), 10 ) || 5;
	var texts   = JSON.parse( box.getAttribute( 'data-texts' ) || '{}' );
	var found   = [];

	function say( text ) {
		status.textContent = text;
	}

	function chosenIds() {
		return Array.prototype.map.call( list.children, function ( item ) {
			return item.getAttribute( 'data-id' );
		} );
	}

	// Pulsante con l'azione visibile e il nome del POI per lo screen reader
	function button( act, label, name, extra ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'button-link' + ( extra || '' );
		b.setAttribute( 'data-poi-act', act );
		b.appendChild( document.createTextNode( label ) );
		var sr = document.createElement( 'span' );
		sr.className = 'screen-reader-text';
		sr.textContent = ' ' + name;
		b.appendChild( sr );
		return b;
	}

	// Riga di un POI scelto, uguale a quella scritta dal PHP
	function chosenItem( id, name ) {
		var li = document.createElement( 'li' );
		li.setAttribute( 'data-id', id );
		li.setAttribute( 'data-name', name );
		var input = document.createElement( 'input' );
		input.type = 'hidden';
		input.name = 'forestas_home[poi_ids][]';
		input.value = id;
		var label = document.createElement( 'span' );
		label.className = 'forestas-home-poi-pick__name';
		label.textContent = name;
		li.appendChild( input );
		li.appendChild( label );
		li.appendChild( document.createTextNode( ' ' ) );
		li.appendChild( button( 'up', texts.up, name ) );
		li.appendChild( document.createTextNode( ' · ' ) );
		li.appendChild( button( 'down', texts.down, name ) );
		li.appendChild( document.createTextNode( ' · ' ) );
		li.appendChild( button( 'remove', texts.remove, name, ' button-link-delete' ) );
		return li;
	}

	// Risultati della ricerca (il nome; l'etichetta della rotta, «Punto di interesse», è uguale per tutti): «Aggiungi»
	// spento per i già scelti e con l'elenco pieno
	function renderResults() {
		var ids  = chosenIds();
		var full = ids.length >= max;
		results.textContent = '';
		found.forEach( function ( poi ) {
			var li = document.createElement( 'li' );
			var name = document.createElement( 'span' );
			name.textContent = poi.title;
			if ( poi.titleLang ) {
				name.lang = poi.titleLang;
			}
			li.appendChild( name );
			li.appendChild( document.createTextNode( ' ' ) );
			var chosen = ids.indexOf( String( poi.id ) ) !== -1;
			var add = button( 'add', chosen ? texts.chosen : texts.add, poi.title, '' );
			add.className = 'button button-small';
			add.setAttribute( 'data-poi-id', poi.id );
			add.setAttribute( 'data-poi-name', poi.title );
			add.disabled = chosen || full;
			li.appendChild( add );
			results.appendChild( li );
		} );
	}

	function search() {
		var q = query.value.trim();
		if ( '' === q ) {
			return;
		}
		var url = box.getAttribute( 'data-rest' );
		url += ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'per_page=10&lang=it&q=' + encodeURIComponent( q );
		fetch( url, { credentials: 'same-origin' } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.json();
			} )
			.then( function ( data ) {
				found = Array.isArray( data.items ) ? data.items : [];
				renderResults();
				say( found.length ? texts.results.replace( '%d', String( data.total || found.length ) ) : texts.none );
			} )
			.catch( function () {
				found = [];
				renderResults();
				say( texts.error );
			} );
	}

	query.addEventListener( 'keydown', function ( event ) {
		if ( 'Enter' === event.key ) {
			event.preventDefault();
			search();
		}
	} );

	box.addEventListener( 'click', function ( event ) {
		var b = event.target.closest( '[data-poi-act]' );
		if ( ! b ) {
			return;
		}
		event.preventDefault();
		var act  = b.getAttribute( 'data-poi-act' );
		var item = b.closest( 'li' );
		if ( 'search' === act ) {
			search();
			return;
		}
		if ( 'add' === act ) {
			if ( chosenIds().length >= max ) {
				say( texts.full );
				return;
			}
			var name = b.getAttribute( 'data-poi-name' );
			list.appendChild( chosenItem( b.getAttribute( 'data-poi-id' ), name ) );
			renderResults();
			say( texts.added.replace( '%s', name ) + ( chosenIds().length >= max ? '. ' + texts.full : '' ) );
			query.focus();
			return;
		}
		var label = item.getAttribute( 'data-name' );
		if ( 'remove' === act ) {
			var next = item.nextElementSibling || item.previousElementSibling;
			item.parentNode.removeChild( item );
			renderResults();
			say( texts.removed.replace( '%s', label ) );
			( next ? next.querySelector( '[data-poi-act="remove"]' ) : query ).focus();
			return;
		}
		if ( 'up' === act && item.previousElementSibling ) {
			list.insertBefore( item, item.previousElementSibling );
		} else if ( 'down' === act && item.nextElementSibling ) {
			list.insertBefore( item.nextElementSibling, item );
		}
		b.focus();
		var position = Array.prototype.indexOf.call( list.children, item ) + 1;
		say( texts.moved.replace( '%1$s', label ).replace( '%2$d', String( position ) ) );
	} );
}() );

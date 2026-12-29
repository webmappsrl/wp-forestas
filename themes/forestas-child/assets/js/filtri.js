/*
 * Colonna dei filtri di una lista (oc:8760, forestas_filtri in inc/griglie.php), come le faccette di
 * Drupal: la freccia apre e chiude un gruppo; «Mostra di più» apre le voci oltre la quinta e diventa
 * «Mostra meno»; sotto 960px il pulsante «Filtri» apre e chiude la colonna (sase-sidebar-mobile).
 * Le voci e le ✕ dei «Filtri attivi» sono bottoni con nome e valore del filtro (data-param, data-value): l'indirizzo della lista
 * filtrata si compone qui al clic, perché scritto nella pagina lo aprirebbero i bot (oc:9239).
 */
( function () {
	'use strict';

	// Nomi dei filtri prima di oc:9239: da un link vecchio si passa a quelli nuovi al primo clic
	var OLD_PARAMS = [ 'tipologia', 'tag', 'anno', 'argomento' ];

	/**
	 * Indirizzo della lista dopo il clic su una voce: la aggiunge a quelle scelte o, se c'è già, la toglie, e torna alla prima
	 * pagina. Gli altri parametri, come il testo cercato, restano.
	 *
	 * @param {string} path    Percorso della pagina.
	 * @param {string} search  Parametri della pagina, con il «?».
	 * @param {Array}  chosen  Voci scelte: [ nome, valore ].
	 * @param {Array}  clicked Voce cliccata: [ nome, valore ].
	 * @return {string}
	 */
	function filterUrl( path, search, chosen, clicked ) {
		var params = new URLSearchParams( search );
		var others = chosen.filter( function ( item ) {
			return item[ 0 ] !== clicked[ 0 ] || item[ 1 ] !== clicked[ 1 ];
		} );
		var next = others.length < chosen.length ? others : chosen.concat( [ clicked ] );
		OLD_PARAMS.concat( 'paged', clicked[ 0 ], chosen.map( function ( item ) {
			return item[ 0 ];
		} ) ).forEach( function ( name ) {
			params.delete( name );
		} );
		next.forEach( function ( item ) {
			params.set( item[ 0 ], params.has( item[ 0 ] ) ? params.get( item[ 0 ] ) + ',' + item[ 1 ] : item[ 1 ] );
		} );
		var query = params.toString().replace( /%2C/g, ',' );
		return path.replace( /\/page\/\d+\/?$/, '/' ) + ( query ? '?' + query : '' );
	}

	if ( typeof module === 'object' && module.exports ) {
		module.exports = { filterUrl: filterUrl };
		return;
	}

	function readFilter( button ) {
		return [ button.getAttribute( 'data-param' ), button.getAttribute( 'data-value' ) ];
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.forestas-filtrabile [data-param]' );
		if ( button ) {
			var chosen = Array.prototype.map.call( document.querySelectorAll( '.forestas-filtri-attivi [data-param]' ), readFilter );
			window.location.assign( filterUrl( window.location.pathname, window.location.search, chosen, readFilter( button ) ) );
		}
	} );

	var inglese = document.documentElement.lang.indexOf( 'en' ) === 0;

	// Un pulsante con aria-expanded che mette o toglie una classe sul suo contenitore
	function interruttore( selettore, contenitore, classe, dopo ) {
		document.querySelectorAll( selettore ).forEach( function ( pulsante ) {
			var bersaglio = pulsante.closest( contenitore );
			pulsante.addEventListener( 'click', function () {
				var aperto = pulsante.getAttribute( 'aria-expanded' ) !== 'true';
				pulsante.setAttribute( 'aria-expanded', aperto ? 'true' : 'false' );
				bersaglio.classList.toggle( classe, aperto );
				if ( dopo ) {
					dopo( pulsante, aperto );
				}
			} );
		} );
	}

	interruttore( '.forestas-filtri__apri-gruppo', '.forestas-filtri__gruppo', 'is-aperto' );
	interruttore( '.forestas-filtri__mostra', '.forestas-filtri__voci', 'is-tutte', function ( pulsante, aperto ) {
		pulsante.textContent = aperto ? ( inglese ? 'Show less' : 'Mostra meno' ) : ( inglese ? 'Show more' : 'Mostra di più' );
	} );
	interruttore( '.forestas-filtri__apri', '.forestas-filtri', 'is-aperto' );

	// La ✕ del campo di ricerca (evento «search» con il campo vuoto) toglie il testo dall'elenco, come nella ricerca dei percorsi
	document.querySelectorAll( '.forestas-list-search input[type="search"]' ).forEach( function ( campo ) {
		campo.addEventListener( 'search', function () {
			if ( campo.value === '' && campo.defaultValue !== '' ) {
				campo.form.submit();
			}
		} );
	} );
} )();

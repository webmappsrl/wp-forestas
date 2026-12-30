/**
 * Riquadri «Cerca nei contenuti» e «Ultime attività» della bacheca (oc:9264). Le righe le disegna il server
 * (inc/dashboard-content.php): qui si chiedono e si mettono al posto di quelle di prima.
 */
( function () {
	const config = window.forestasDashboard;
	if ( ! config ) {
		return;
	}
	const requests = new WeakMap();

	async function ask( list, shown, text, signal ) {
		const body = new URLSearchParams( { action: 'forestas_dashboard_list', nonce: config.nonce, list, shown, text } );
		const response = await fetch( config.url, { method: 'POST', body, signal } );
		// Senza accesso WordPress risponde 400, con il codice di sicurezza scaduto 403
		if ( 400 === response.status || 403 === response.status ) {
			return { error: config.expired };
		}
		return response.ok ? ( await response.json() ).data : { error: config.failed };
	}

	/** Chiede un elenco e lo mostra. Se la richiesta non riesce, resta quello di prima con la spiegazione sopra. */
	async function load( box, shown, text = '' ) {
		requests.get( box )?.abort(); // vale solo l'ultima richiesta
		const request = new AbortController();
		requests.set( box, request );
		const status = box.querySelector( '[role="status"]' );
		const rows = box.querySelector( '[data-rows]' );
		status.classList.remove( 'is-error' );
		status.textContent = config.loading;
		let answer;
		try {
			answer = await ask( box.dataset.list, shown, text, request.signal );
		} catch ( error ) {
			if ( request.signal.aborted ) {
				return false;
			}
			answer = { error: config.offline };
		}
		if ( request.signal.aborted ) {
			return false;
		}
		status.textContent = answer.error || answer.message;
		status.classList.toggle( 'is-error', !! answer.error );
		if ( answer.error ) {
			status.scrollIntoView( { block: 'nearest' } );
			return false;
		}
		rows.innerHTML = answer.html;
		return true;
	}

	/** Parola e righe nell'indirizzo: chi apre un contenuto e torna indietro le ritrova. */
	function remember( text, shown ) {
		const url = new URL( window.location.href );
		url.searchParams.delete( 'forestas_search' );
		url.searchParams.delete( 'forestas_shown' );
		if ( text ) {
			url.searchParams.set( 'forestas_search', text );
			shown > config.step && url.searchParams.set( 'forestas_shown', shown );
		}
		window.history.replaceState( window.history.state, '', url );
	}

	const form = document.querySelector( '.forestas-content-search' );
	const field = form?.querySelector( 'input[type="search"]' );
	const results = document.querySelector( '[data-list="search"]' );
	let searched = field?.value.trim() || ''; // «Mostra altri» vale per i risultati che si vedono, non per ciò che si sta scrivendo
	form?.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();
		const text = field.value.trim();
		remember( text, config.step );
		if ( await load( results, config.step, text ) ) {
			searched = text;
		}
	} );

	document.querySelectorAll( '[data-list]' ).forEach( ( box ) => {
		box.addEventListener( 'click', async ( event ) => {
			const button = event.target.closest( 'button[data-shown]' );
			if ( ! button ) {
				return;
			}
			const shown = Number( button.dataset.shown );
			const count = box.querySelectorAll( '.forestas-content-row' ).length;
			const isSearch = box === results;
			if ( ! await load( box, shown, isSearch ? searched : '' ) ) {
				return;
			}
			isSearch && remember( searched, shown );
			// Il pulsante premuto non c'è più: si riparte dalla prima riga nuova
			const rows = box.querySelectorAll( '.forestas-content-row' );
			const row = rows[ Math.min( count, rows.length - 1 ) ];
			const link = row?.querySelector( '.forestas-content-row__title a' );
			row && ! link && row.setAttribute( 'tabindex', '-1' );
			( link || row )?.focus();
		} );
	} );

	const tabs = [ ...document.querySelectorAll( '.forestas-content-activity [role="tab"]' ) ];
	function open( tab ) {
		tabs.forEach( ( other ) => {
			const isOpen = other === tab;
			other.setAttribute( 'aria-selected', String( isOpen ) );
			other.tabIndex = isOpen ? 0 : -1;
			document.getElementById( other.getAttribute( 'aria-controls' ) ).hidden = ! isOpen;
		} );
		const panel = document.getElementById( tab.getAttribute( 'aria-controls' ) );
		if ( ! panel.querySelector( '[data-rows]' ).childElementCount ) {
			load( panel, config.step );
		}
	}
	tabs.forEach( ( tab, index ) => {
		tab.addEventListener( 'click', () => open( tab ) );
		tab.addEventListener( 'keydown', ( event ) => {
			const target = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[ event.key ];
			if ( undefined === target ) {
				return;
			}
			event.preventDefault();
			const next = tabs[ ( target + tabs.length ) % tabs.length ];
			next.focus();
			open( next );
		} );
	} );
} )();

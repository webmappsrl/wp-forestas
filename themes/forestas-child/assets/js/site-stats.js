/**
 * Riquadro «Statistiche del sito» della bacheca (oc:9232): i due pulsanti mostrano il pannello del mese scelto. L'indirizzo
 * degli iframe non si cambia: aggiungerebbe un passo alla cronologia, e «Indietro» tornerebbe al mese prima.
 */
document.querySelectorAll( '.forestas-site-stats' ).forEach( ( box ) => {
	const buttons = box.querySelectorAll( 'button[data-month]' );
	const panels = box.querySelectorAll( '[data-panel]' );
	buttons.forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			buttons.forEach( ( other ) => other.setAttribute( 'aria-pressed', String( other === button ) ) );
			panels.forEach( ( panel ) => {
				panel.hidden = panel.dataset.panel !== button.dataset.month;
			} );
		} );
	} );
} );

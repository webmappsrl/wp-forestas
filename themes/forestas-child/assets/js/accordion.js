/*
 * Fisarmonica comune del sito (oc:9197): accordion dei contenuti, tappe del roadbook e gruppi dei dati dei percorsi.
 * Markup: un elemento con `data-forestas-accordion` («open» o «closed», lo stato iniziale) che contiene il titolo
 * (`[data-accordion-title]`) e il pannello (`[data-accordion-panel]`, con un id). Il contenuto del titolo diventa un
 * pulsante con aria-expanded e aria-controls; la classe del pulsante è quella di `data-accordion-button`.
 * Aprirne una non chiude le altre. Senza JavaScript i pannelli restano aperti. Dove il browser lo sa fare, un testo
 * cercato con Ctrl+F dentro un pannello chiuso lo apre (hidden="until-found", evento beforematch).
 * Un indirizzo con l'ancora di una voce, o di un elemento dentro il pannello, la apre.
 */
(function () {
	'use strict';

	var findsHidden = 'onbeforematch' in document.body;
	var setters = new Map();

	document.querySelectorAll('[data-forestas-accordion]').forEach(function (item) {
		var title = item.querySelector('[data-accordion-title]');
		var panel = item.querySelector('[data-accordion-panel]');
		if (!title || !panel) {
			return;
		}
		var button = document.createElement('button');
		button.type = 'button';
		button.className = title.getAttribute('data-accordion-button') || '';
		button.setAttribute('aria-controls', panel.id);
		while (title.firstChild) {
			button.appendChild(title.firstChild);
		}
		title.appendChild(button);

		var setOpen = function (open) {
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				panel.removeAttribute('hidden');
			} else if (findsHidden) {
				panel.setAttribute('hidden', 'until-found');
			} else {
				panel.hidden = true;
			}
		};
		setOpen(item.getAttribute('data-forestas-accordion') !== 'closed');
		// Da qui lo stato è in `hidden`: la regola di accordion.css contro il salto al caricamento non serve più
		item.setAttribute('data-accordion-ready', '');
		button.addEventListener('click', function () {
			setOpen(button.getAttribute('aria-expanded') !== 'true');
		});
		panel.addEventListener('beforematch', function () {
			setOpen(true);
		});
		setters.set(item, setOpen);
	});
	window.forestasAccordionReady = true;

	// Voce indicata dall'ancora dell'indirizzo: si apre e ci si arriva. Un'ancora che non c'è (voce tolta) non fa nulla
	function openTarget() {
		var id = '';
		try {
			id = decodeURIComponent(window.location.hash.slice(1));
		} catch (e) {
			return;
		}
		var target = id ? document.getElementById(id) : null;
		var item = target ? target.closest('[data-forestas-accordion]') : null;
		if (!item || !setters.has(item)) {
			return;
		}
		setters.get(item)(true);
		// Se l'ancora è il pannello, si arriva all'inizio della voce, con il suo titolo
		(target.hasAttribute('data-accordion-panel') ? item : target).scrollIntoView();
	}
	openTarget();
	window.addEventListener('hashchange', openTarget);
	// Un secondo clic sullo stesso link, con l'ancora già nell'indirizzo, non genera hashchange
	document.addEventListener('click', function (event) {
		var link = event.target.closest ? event.target.closest('a[href*="#"]') : null;
		if (link && link.hash && link.href === window.location.href) {
			window.setTimeout(openTarget, 0);
		}
	});
}());

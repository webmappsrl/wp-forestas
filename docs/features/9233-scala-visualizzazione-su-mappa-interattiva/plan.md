> Ticket: oc:9233
> Stato: seguito, con 3 divergenze annotate in notes.md

# Piano — Scala della mappa interattiva libera dai pulsanti del sito

> **Per chi esegue:** si usa `superpowers:executing-plans`, un task alla volta nella stessa sessione. I passi con la
> casella (`- [ ]`) si spuntano man mano.

**Obiettivo:** nella pagina «Mappa interattiva» l'icona di accessibilità e il pulsante dei cookie non coprono più i comandi
della mappa.

**Come:** l'icona si sposta cambiando i suoi margini nella configurazione di AccessiYes, prima che il plugin la legga. Il
pulsante dei cookie si sposta con il CSS del tema. Tutti e due solo nella pagina della mappa.

**Spec:** [overview.md](overview.md)

## Vincoli

- **Dove:** cartella `/Volumes/WebmappDev/Sites/Webmapp/Laravel/wp-forestas-9233`, branch
  `feature/oc-9233-scala-visualizzazione-su-mappa-interattiva`. La cartella di oc:9212 non si tocca.
- **Nessun commit** durante l'esecuzione: il primo lo fa il dev.
- **`overview.md` non si modifica:** ogni cambiamento a un requisito va in `notes.md`.
- **Nomi nel codice in inglese**, commenti e documenti in italiano.
- **Repo pubblico:** nessun identificativo di iubenda nei file. Sta solo nei file di prova fuori dal repo.
- **Contenuti del sito locale:** il WordPress di prova usa lo stesso database, quindi non si salva niente dal pannello.

## Casi da non dimenticare

- **Shortcode eseguito due volte:** l'icona sale una volta sola (Task 1).
- **Icona in un altro angolo nel pannello, anche solo sul telefono:** quella posizione non cambia (Task 1).
- **AccessiYes spento o senza `margins`:** nessun errore nella console (Task 1).
- **Finestra da computer stretta come un telefono:** vale la posizione da computer del pulsante dei cookie (Task 2).
- **Utente collegato, con la barra di WordPress in alto:** il calcolo ne tiene conto (Task 2).

---

### Task 1: l'icona di accessibilità sale sopra la scala

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1-licona-di-accessibilità-sale-sopra-la-scala)

Realizza [R1](overview.md#r1), [R3](overview.md#r3), [R4](overview.md#r4) e la parte AccessiYes di [R5](overview.md#r5).

**File:**
- Nuovo: `themes/forestas-child/assets/js/map-accessibility-icon.js`
- Modifica: `themes/forestas-child/inc/pagine-statiche.php`, prima e dentro lo shortcode `forestas_mappa`
- Test: `themes/forestas-child/tests/js/map-accessibility-icon.test.cjs`, `themes/forestas-child/tests/map-buttons.php`

**Interfacce:**
- JavaScript: `raiseAccessibilityIcon( config, lifts )`, esportata come `image-framing-geometry.js`. Nel browser si chiama
  da sé con `window._cyA11yConfig` e `{ desktop: 32, mobile: 74 }`.
- PHP: `forestas_map_raise_accessibility_icon(): void`.

- [x] **Passo 1: test JavaScript che fallisce**

```js
const config = ( desktop, mobile, bottom = 20 ) => ( {
	position: { desktop, mobile },
	margins: { desktop: { bottom, left: 20 }, mobile: { bottom, left: 20 } },
} );
const LIFTS = { desktop: 32, mobile: 74 };

test( 'in basso a sinistra: sale rispetto al margine del pannello', () => {
	const c = config( 'bottom-left', 'bottom-left', 30 );
	raiseAccessibilityIcon( c, LIFTS );
	assert.equal( c.margins.desktop.bottom, 62 );
	assert.equal( c.margins.mobile.bottom, 104 );
	assert.equal( c.margins.desktop.left, 20 );
} );
test( 'in un altro angolo: resta dov\'è, anche solo sul telefono', () => {
	const c = config( 'bottom-left', 'bottom-right' );
	raiseAccessibilityIcon( c, LIFTS );
	assert.equal( c.margins.desktop.bottom, 52 );
	assert.equal( c.margins.mobile.bottom, 20 );
} );
test( 'chiamata due volte: sale una volta sola', () => {
	const c = config( 'bottom-left', 'bottom-left' );
	raiseAccessibilityIcon( c, LIFTS );
	raiseAccessibilityIcon( c, LIFTS );
	assert.equal( c.margins.desktop.bottom, 52 );
} );
test( 'margine salvato come testo: è una somma', () => {
	const c = config( 'bottom-left', 'bottom-left', '20' );
	raiseAccessibilityIcon( c, LIFTS );
	assert.equal( c.margins.desktop.bottom, 52 );
} );
test( 'configurazione assente o incompleta: nessun errore', () => {
	for ( const c of [ undefined, null, {}, { position: { desktop: 'bottom-left' } }, { margins: {} } ] ) {
		assert.doesNotThrow( () => raiseAccessibilityIcon( c, LIFTS ) );
	}
} );
```

- [x] **Passo 2: verifica che fallisca**

`node --test themes/forestas-child/tests/js/map-accessibility-icon.test.cjs` con Node 22: fallisce, il file non esiste.

- [x] **Passo 3: scrivi `map-accessibility-icon.js`**

Un segno sulla configurazione (`forestasRaised`) evita la seconda somma. Il commento in testa dice da dove vengono 32 e
74: lo spazio fino al lato superiore della scala su computer e sul telefono, più il distacco dall'icona.

- [x] **Passo 4: il test JavaScript passa** (5 su 5)

- [x] **Passo 5: test PHP che fallisce**, `tests/map-buttons.php`

Blocco iniziale copiato da `tests/filters-robots.php`. Controlla, su `wp_scripts()->get_data( 'accessibility-widget', 'before' )`:
- dopo `do_action( 'wp_enqueue_scripts' )`, prima dello shortcode: non contiene `raiseAccessibilityIcon`;
- dopo `do_shortcode( '[forestas_mappa]' )` sulla pagina italiana, e poi su quella inglese: lo contiene;
- nell'HTML stampato lo script sta dopo `_cyA11yConfig` e prima di `widget`;
- con `wp_deregister_script( 'accessibility-widget' )`: lo shortcode stampa lo stesso HTML e nessuno script in più.

- [x] **Passo 6: scrivi `forestas_map_raise_accessibility_icon()`** e chiamala dallo shortcode

Se `accessibility-widget` è registrato, aggiunge il contenuto del file con `wp_add_inline_script( …, 'before' )`. In linea e
non come file a parte, perché deve girare fra la configurazione e lo script del plugin.

- [x] **Passo 7: il test PHP stampa `PASS`** nel WordPress di prova del Task 3

---

### Task 2: il pulsante dei cookie lascia liberi zoom e posizione

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-il-pulsante-dei-cookie-lascia-liberi-zoom-e-posizione)

Realizza [R2](overview.md#r2), [R3](overview.md#r3) e la parte iubenda di [R5](overview.md#r5).

**File:**
- Modifica: `themes/forestas-child/style.css`, dopo le regole `.forestas-mappa`; `Version` da 1.23.3 a 1.23.4

- [x] **Passo 1: aggiungi le regole**, con i valori già provati

```css
#page-top:has(.forestas-mappa) > .iubenda-tp-btn[data-tp-float="center-right"] {
	--_finestra: var(--forestas-vh, 100vh);
	--_sopra: calc(var(--forestas-mappa-header, 0px) + var(--forestas-mappa-percorso, 0px) + var(--wp-admin--admin-bar--height, 0px));
	top: min(var(--_finestra) - 46px, max(var(--_finestra) - 86px, var(--_sopra) + max(30rem, var(--_finestra) - var(--_sopra)) / 2 + 88px)) !important;
	bottom: auto !important;
	transform: none !important;
}
#page-top:has(.forestas-mappa.is-expanded) > .iubenda-tp-btn[data-tp-float="center-right"] {
	top: calc(var(--_finestra) - 86px) !important;
}
@media (max-width: 767px) and (pointer: coarse) {
	#page-top:has(.forestas-mappa) > .iubenda-tp-btn[data-tp-float="center-right"] {
		top: calc(max(var(--_sopra) + 30rem, var(--_finestra)) - 269px) !important;
	}
	#page-top:has(.forestas-mappa.is-expanded) > .iubenda-tp-btn[data-tp-float="center-right"] {
		top: calc(var(--_finestra) - 273px) !important;
	}
}
```

Il commento spiega: l'id serve perché le regole di iubenda sono più specifiche e hanno `!important`; `pointer: coarse`
distingue il telefono da una finestra stretta; cosa sono 86, 88, 269 e 273.

- [x] **Passo 2: `Version`**

Anche oc:9212 la alza (1.24.0). Chi entra secondo in `develop` tiene il numero più alto e lo aumenta.

---

### Task 3: prova in locale sulla porta 8091

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3-prova-in-locale-sulla-porta-8091)

Verifica tutti i requisiti sul codice vero, senza più aggiunte dal browser.

**File:** nessuno nel repo. Gli script di prova stanno in una cartella temporanea.

- [x] **Passo 1: accendi il WordPress di prova**

Un container `wordpress-forestas-9233` su `127.0.0.1:8091`: stessa immagine, rete, volume e database di
`wordpress-forestas`, ma tema dalla cartella di questo branch. Parte senza lo script di inizializzazione, che potrebbe
scrivere nel database. Un file caricato prima di WordPress imposta l'indirizzo sulla 8091 e aggiunge iubenda.
Atteso: `http://localhost:8091/mappa-interattiva/` risponde 200 e `http://localhost:8090` resta com'è.

- [x] **Passo 2: test**

`tests/map-buttons.php`, `tests/dettaglio.php` e il test JavaScript. Atteso: tutti passano.

- [x] **Passo 3: misura le sovrapposizioni**

| Dispositivo | Misure |
|---|---|
| Computer | 1280×600, 1366×625, 1366×657, 1280×720, 1366×768, 1440×900, 1920×1080, finestra stretta 390×844 |
| Tablet | iPad (gen 7), iPad Mini in orizzontale |
| Telefono (profilo del dispositivo) | iPhone SE, iPhone 13, iPhone 15 Pro Max, Galaxy S9+, Pixel 7 |

Mappa normale ed espansa, pagina italiana su tutte e inglese su una per tipo. Atteso: nessun comando coperto, tranne il
limite accettato dei telefoni da 320px. Su computer anche con filtri e livelli aperti, e con un utente collegato.

- [x] **Passo 4: le altre pagine**

Home, elenco dei sentieri e un dettaglio, su 8090 e 8091: i due pulsanti stanno nello stesso punto ([R3](overview.md#r3)).

- [x] **Passo 5: uso e accessibilità** ([R6](overview.md#r6))

Tastiera: Tab raggiunge i due pulsanti, Invio li apre, Esc chiude il menu, anche a mappa espansa. VoiceOver in Safari:
i due pulsanti si annunciano come sulla 8090. Console senza errori, anche con AccessiYes e iubenda assenti
([R5](overview.md#r5)).

- [x] **Passo 6: il dev guarda la pagina** su `http://localhost:8091/mappa-interattiva/`

---

### Task 4: documentazione

**File:**
- Modifica: `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`, voce «Pagina
  «Mappa interattiva»»; `CLAUDE.md`, sezione «Trappole»

- [x] **Passo 1: pagina di conoscenza**

Come si spostano i due pulsanti, da quali misure della webapp dipendono, e perché non una striscia vuota sotto la mappa:
con la finestra bassa finisce fuori vista e l'icona torna sulla scala, e toglie 88px alla mappa.

- [x] **Passo 2: trappola in `CLAUDE.md`**

Una riga: la webapp sceglie la disposizione dal dispositivo, quindi la mappa sul telefono si prova con il profilo del
dispositivo e non con una finestra stretta (oc:9233).

---

## Dopo il codice

1. Review di un agente senza contesto, ripetuta finché non restano problemi bloccanti.
2. Primo commit del dev, chiusura dell'overview, PR verso `develop`.
3. Prima del rilascio si decide come provare l'icona su dev e UAT, dove AccessiYes non c'è.
4. Pulizia: via il container sulla 8091 e la cartella `wp-forestas-9233`, e si torna alla sola `localhost:8090`.

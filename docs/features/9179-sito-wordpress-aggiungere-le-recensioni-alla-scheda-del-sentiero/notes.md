> Ticket: oc:9179
> Overview approvata il 2026-12-17 · impronta `00683fa644ea76629e3c92eba5b00c880eb4f1c9`

# Note di lavorazione

## Modifiche ai requisiti

- **2026-12-18 — [R5](overview.md#r5): ancora `#reviews` al posto di `#opinioni`.** Richiesta del dev dopo la prova
  in locale: l'ancora della sezione è in inglese, in italiano e in inglese, come gli indirizzi della ricerca unica
  (`?tab=trails`, `points-of-interest`, `organisations`). Un vecchio link di Drupal con `#opinioni` apre la scheda in
  cima.

## Divergenze dal piano, task per task

Un solo commit per repo al posto di uno per task: il lavoro è stato rivisto e provato tutto insieme prima del commit.

### Task 1: Parte comune dei due form

- Un solo test, `tests/form-pages.php`, per le due pagine: `tests/segnalazioni.php` è confluito lì, perché allestiva le
  stesse pagine e lo stesso `config.json`.

### Task 3: Stelle e numero nella testata

- `forestas_rating_text()` ha anche la scala (`$max`, obbligatoria): lo schema può darne una diversa.

### Task 4: Sezione «Opinioni e recensioni»

- Oltre 50 recensioni il pulsante dice «Mostra tutte (50)», cioè quante ne apre, e una riga sopra l'elenco dice «Le 50
  recensioni più recenti su 73».
- L'elenco ha un titolo «Recensioni» solo per lo screen reader, così si raggiunge dai titoli.
- Senza recensioni il testo «Non ci sono ancora recensioni per questo sentiero» sta prima dell'invito a scriverne una: sul
  telefono si legge prima la risposta e poi la proposta.

### Task 5: Aspetto e prova in locale

- Il caso «shard che non risponde» è simulato con un 404 per un solo sentiero: un errore vero metterebbe in pausa un
  minuto le letture di tutte le schede, e non si potrebbero guardare gli altri casi.
- In più: stelle e barre leggibili con il contrasto elevato di Windows (`forced-colors`).
- `assets/js/dettaglio.js` non era fra i file del task: vedi «Bug trovati».
- Controllo WCAG 2.2 AA del 17/12 (Chromium, form con gli errori aperti e scheda con 12 recensioni): axe senza violazioni;
  voto e numero in testata a 4,54:1 anche con una foto tutta bianca, che axe non sa calcolare (1.4.3); con la spaziatura
  del testo di 1.4.12 niente di tagliato o sovrapposto, e la riga di servizio dell'header che si scorre; bersagli di
  almeno 24 px, tranne il link all'informativa, che ha spazio intorno (2.5.8).
- Prova con VoiceOver e Safari del 17/12, nelle due lingue. Form delle recensioni: il sentiero fisso è letto con la sua
  etichetta; ogni voto è «Valutazione generale richiesto gruppo di scelta», poi «3 stelle pulsante di scelta, 3 di 5»;
  con l'invio a vuoto il focus va sulla prima stella, letta con «Questo campo è obbligatorio. richiesto dati non validi»;
  dopo la scelta «selezionato 3 stelle»; il pulsante è «Togli il voto: Facile da seguire» e riporta il focus sulla prima
  stella; con l'invio riuscito «Invio in corso… Non chiudere e non aggiornare la pagina.», poi il messaggio dello schema.
  Form delle segnalazioni: etichette, istruzioni dei file, invio a vuoto e invio riuscito come il 14/12. Scheda: in testata
  il link «4,2 su 5, 12 recensioni» porta il cursore alla sezione; «Mostra tutte (12)» lo porta sulla sesta recensione.
  Un difetto trovato e corretto: vedi «Bug trovati». La data letta due volte è di Safari, come nelle note di oc:9135.

## Bug trovati

- **Arrivo diretto a `…#reviews`:** Impreza porta la sezione a filo della finestra dopo il caricamento, e header e
  testata compatta coprivano il titolo. `assets/js/dettaglio.js` la rimette sotto le due barre. Vale per ogni ancora delle
  schede, non solo per le recensioni.

Trovati dalla review interna del 17/12 e corretti:

- **Header più largo della finestra fra 1025 e circa 1115px:** con «Segnalazioni» nel menu di servizio (oc:9135) il
  pulsante della ricerca usciva dallo schermo in ogni pagina. Fino a 1180px spazi e campo di ricerca si stringono con la
  finestra (`--sase-riga-stretta` in `style.css`).
- **Segnaposto dei campi a 2,4:1:** Impreza gli dà `opacity: .5`, e axe non lo segnala. Ora #595959, 7:1.
- **Voto di una recensione sempre su 5:** testata e riepilogo usavano il massimo dello schema, l'elenco no.
- **Voce «Segnalazioni» con la pagina in bozza:** restava nel menu e portava a un 404.
- **Etichetta di un voto solo in italiano nella pagina inglese:** ora ha `lang="it"`.

Trovato con VoiceOver:

- **Dettagli dei voti e recensioni non annunciati come elenchi:** senza `list-style` Safari toglie il ruolo a `<ul>`, e non
  si sentiva quante fossero. Ora hanno `role="list"`, come gli altri elenchi del tema (1.3.1).

## Decisioni

- **2026-12-17 — Un branch per due ticket.** Segnalazioni (oc:9135) e recensioni (oc:9179) stanno nello stesso branch,
  `feature/oc-9135-9179-segnalazioni-e-recensioni`, in `wp-package` e in `wp-forestas`: si mostrano insieme, e il form è
  lo stesso. I commit portano il numero del ticket a cui appartengono.
- **2026-12-17 — Analisi dei rischi.** 30 rischi distinti, 20 reali. Quattro decisi dal dev: nome o nickname visibile come su
  Drupal, rilascio solo con la parte dello shard completa, testo che annuncia l'approvazione, «Mostra tutte» al posto del
  caricamento a gruppi. Gli altri sono nei requisiti e nei rischi dell'overview.
- **2026-12-17 — Prove in locale** (Chrome, dati finti da un mu-plugin del container, fuori dal repo): schede con 12, una,
  nessuna e 73 recensioni, senza valutazione generale, non disponibili; italiano e inglese; 1440, 800, 390 e 320 px, zoom
  al 200%, da loggato e no. Form delle recensioni: voto da tastiera, voto tolto, obbligatori mancanti, invio con
  reCAPTCHA vero e risposta dello shard simulata. axe senza violazioni su testata, sezione e form.

## Follow-up

- Alla messa in opera, su ogni ambiente: le due pagine «Valuta la tua esperienza» / «Rate your experience» e lo shortcode
  nuovo nelle pagine Segnalazioni (`docs/howto/pagina-recensioni.md`, `docs/howto/pagina-segnalazioni.md`).
- Dal container locale va tolto il mu-plugin dei dati finti quando lo shard avrà le recensioni.
- `WP_PACKAGE_REF` si aggiorna dopo il merge di `wp-package`.
- Alla chiusura: nel «Punto di partenza» dell'overview i link ai file rinominati (`segnalazioni.css`).

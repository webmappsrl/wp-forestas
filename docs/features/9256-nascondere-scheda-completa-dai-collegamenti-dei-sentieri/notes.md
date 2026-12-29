> Ticket: oc:9256
> Overview approvata il 2026-12-29 · impronta `5338e10552cf2e117bbbe86d4ea8d520f37362df`

# Notes — Nascondere «Scheda completa» dai collegamenti dei sentieri

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

Nessuna.

## Verifiche

- **2026-12-29 — Test del child**, su una copia isolata del WordPress locale che legge lo shard dev: prima e dopo la modifica
  passano 58 file su 59. L'altro, `revision-notes.php`, ha scritta dentro la porta 8090 e nella copia risponde un altro
  indirizzo: con quella porta passa.
- **2026-12-29 — La funzione su tutte le 777 tracce del dev:** 777 link tolti, tutti «Scheda completa»; 143 rimasti; 702
  pagine senza sezione.
- **2026-12-29 — Pagine vere, prima e dopo, in italiano e in inglese:** nel 326 la sezione sparisce, nel 232 resta la scheda
  del gestore, nel 199 la news del sito; il resto della pagina è uguale. Il POI 20, che ha un collegamento, è identico.
- **2026-12-29 — Enti:** nella copia l'elenco degli enti è vuoto, perché manca il token dell'API. Li copre il test
  `entes-view.php`; una pagina vera si guarda sul dev dopo il deploy.
- **2026-12-29 — Rilettura di un agente senza contesto:** nessun problema bloccante né importante. Un rilievo minore accolto:
  un caso in più nei test, l'id seguito da altri caratteri (`326abc`), che resta.
- **2026-12-29 — Seconda revisione, di un altro agente senza contesto:** nessun bloccante e nessun cleanup, al primo giro.
- **2026-12-29 — Accessibilità** (Chromium a 1366 e 320px, axe con le regole WCAG 2.2 AA): nessuna violazione, nessun errore
  JavaScript, niente fuori dal bordo sulle pagine 326 (anche in inglese), 232 e 199. VoiceOver in Safari sul 232:
  «livello intestazione 2 Collegamenti», «elenco 1 elemento», «link La scheda del Cammino sul sito del Gestore (si apre in
  una nuova finestra)».

## Bug trovati

Nessuno.

## Decisioni

- **2026-12-29 — In produzione insieme a oc:9240** (dev). oc:9240 è già in `develop` di `forestas` e sul dev: questa
  modifica lo raggiunge lì. Scartato: un hotfix da solo, che oggi in produzione non cambierebbe niente di visibile.
- **2026-12-29 — La voce si riconosce dall'indirizzo, senza guardare il dominio** (dev, con l'overview). Scartato: il testo
  «Scheda completa», che può cambiare; e il confronto con il dominio del sito, che in locale è diverso da quello scritto
  dallo shard.
- **2026-12-29 — Una funzione a parte, chiamata solo da `track.php`.** Scartato: il filtro dentro
  `forestas_related_links()`, che serve anche POI ed enti.

## Follow-up

Nessuno.

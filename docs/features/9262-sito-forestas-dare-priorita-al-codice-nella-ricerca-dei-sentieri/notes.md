> Ticket: oc:9262
> Overview approvata il 2026-12-30 · impronta `b962a743456b592a91b258a495912785111c908a`

# Notes — Codice del sentiero sulle card

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

- **Task 3** — Da fare dopo il merge del plugin.

## Bug trovati

- `tests/carte.php` e `tests/search-facets.php` falliscono allo stesso modo senza questa modifica, nella copia di prova con i dati
  di produzione.

## Decisioni

### 2026-12-30 — Il codice sulla card, nello stesso ticket dell'ordine
- **Decide:** dev
- **Perché:** senza il codice il risultato giusto è fra i primi ma non si riconosce, e la richiesta del cliente parte proprio da
  G-100.
- **Scartato:** far uscire solo l'ordine.

### 2026-12-30 — Prove
- Chrome a 1280 e 320 px, WebKit a 1280 e 390 px: nessuna card fuori misura. axe su cinque pagine: nessun errore.
- VoiceOver in Safari, elenco Sentieri con «100»: «Sentiero G-100 Sant'Anna Casa del Parco - Janna 'e Ferulargiu Lodè · 11,9 km ·
  +892 m · 6 h 0 min, link». Il punto fra tipo e codice non si legge.

## Follow-up

Nessuno.

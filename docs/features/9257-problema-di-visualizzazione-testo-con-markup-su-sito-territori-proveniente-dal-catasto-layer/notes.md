> Ticket: oc:9257
> Overview approvata il 2026-12-29 · impronta `6ff0fa9d95f3cdad87279d23f967242a1efd4ae5`

# Notes — Descrizione formattata delle aree

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

- **Task 2** — La pagina dell'area riusa lo stile comune dei testi, `.forestas-pagina-testo`, invece di regole sue: spazi,
  elenchi, link e parole lunghe sono quelli già in uso in pagine, news ed enti. Di suo restano la grandezza del carattere, lo
  spazio sotto e le righe vuote, che Impreza nasconde.
- **Task 2** — In Firefox il punto di un elenco alzava la riga, e il riquadro arrivava a 4,07 righe: il punto è più piccolo.
- **Task 2** — Dalla review: una parola più lunga del riquadro va a capo. Nella pagina dell'area una tabella larga scorre nel suo
  riquadro, con `forestas_scroll_tables()` già in uso nelle pagine, e un codice lungo va a capo.
- **Task 3** — Le pagine degli enti non si sono confrontate: nella copia di prova l'API degli enti chiede un token e risponde
  503. Il loro codice non è stato toccato.
- **Task 3** — Accessibilità, 29/12: axe a 1300 e 390 px su home, `/carte/` e un'area, nessun errore, come prima. Da tastiera il
  cambio di area funziona e il fuoco resta sul pulsante. VoiceOver in Safari legge la descrizione di Marmilla come una frase sola,
  senza tag, nella pagina dell'area e nel riquadro dopo il cambio di area. Difetti trovati: nessuno.

## Bug trovati

- `tests/php/detail-render.php` del plugin fallisce nella copia di prova anche sul codice di partenza: due indirizzi AWS nel
  messaggio invece di uno. Non dipende da questo lavoro.
- `tests/php/live.php` del plugin confronta l'ora al secondo: ogni tanto fallisce se il secondo cambia durante la prova.

## Decisioni

- 2026-12-29 — Percorsi, punti di interesse ed enti restano fuori dal lavoro (dev): il sito li mostra già bene e non devono
  cambiare. **Scartato:** farli passare dalla pulizia nuova per avere una regola sola.

## Follow-up

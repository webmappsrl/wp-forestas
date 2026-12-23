> Ticket: oc:9211
> Overview approvata il 2026-12-22 · impronta `0c085ded95306e121cc7f1e0300b99a49f691d15`

# Notes — Vista Elenco | Mappa negli elenchi di percorsi

## Modifiche ai requisiti

### 2026-12-23 — Mappa dei punti di interesse
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** i punti di interesse hanno la stessa vista dei percorsi. Supera la voce sulla pagina Punti di interesse di «Out of scope».
- **Testo nuovo:**
  > La pagina Punti di interesse e la scheda «Punti di interesse» della ricerca hanno il selettore «Elenco | Mappa», in italiano e in inglese, con i filtri che aggiornano le due viste. Selezione, scarico e testo «Vai alla ricerca» non ci sono.

### 2026-12-23 — Aspetto dei punti sulla mappa
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** stesso sito, stessi colori.
- **Testo nuovo:**
  > [UX] Punti e cerchi hanno il colore dei punti di interesse del sito, si leggono e si toccano anche da telefono e rispettano le WCAG 2.2 AA. Da tastiera la mappa si sposta e si ingrandisce; gli stessi punti si aprono dall'elenco.

## Divergenze dal piano, task per task

- **Task 1:** il testo in inglese è provato in `tests/listings.php` e non in `tests/carte.php`, perché la funzione che lo
  scrive è una sola per le pagine d'elenco e per le aree.

## Bug trovati

- `tests/home.php` e `tests/editor-save-other-post.php` falliscono in locale anche sul codice di `develop`, con lo stesso
  messaggio: non dipendono da questo lavoro.

## Decisioni

- **Review:** due agenti senza contesto in momenti diversi, nessun punto bloccante. Il primo ha fatto correggere tre documenti,
  il secondo non ha trovato niente da cambiare.
- **Pagina della ricerca assente:** il codice lascia la griglia senza testo, ma non c'è un test, perché
  `forestas_page_url()` tiene l'indirizzo in memoria per tutto il processo.
- **Itinerari e Cammini in locale** non hanno percorsi: nella prova hanno usato due layer con percorsi. Con i dati veri si
  guardano su dev dopo il rilascio.

- **2026-12-23, prova con i dati di UAT** (supera la voce sopra): Itinerari, Cammini e i 109 percorsi di Supramontes sono
  stati provati in locale con i dati veri, letti da UAT. Totali uguali nelle due viste, anche con un filtro e dopo aver
  ricaricato la pagina. Tempi e pesi nelle note di `wp-package`.

- **Mappa dei punti di interesse, 2026-12-23:** accesa nella source `pois` di `inc/search.php`, senza stile nuovo nel child,
  quindi `Version` non cambia. Provata con i 955 punti di UAT nella pagina e nella scheda della ricerca, a 1440, 1024 e
  390px; a 390px il riquadro con più card resta dentro la mappa. Dettagli nelle note di `wp-package`.

## Follow-up

- **Scorrimento orizzontale a 1025px**, in tutte le pagine e non per questo lavoro: il campo «Cerca nel sito» dell'header
  sporge dallo schermo, e la pagina in locale è larga 1072px in italiano.

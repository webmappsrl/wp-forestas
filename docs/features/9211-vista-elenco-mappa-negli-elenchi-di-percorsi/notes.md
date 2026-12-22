> Ticket: oc:9211
> Overview approvata il 2026-12-22 · impronta `0c085ded95306e121cc7f1e0300b99a49f691d15`

# Notes — Vista Elenco | Mappa negli elenchi di percorsi

## Modifiche ai requisiti

Nessuna.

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

## Follow-up

- **Scorrimento orizzontale a 1025px**, in tutte le pagine e non per questo lavoro: il campo «Cerca nel sito» dell'header
  sporge dallo schermo, e la pagina in locale è larga 1072px in italiano.

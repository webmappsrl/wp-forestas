> Ticket: oc:9239
> Overview approvata il 2026-12-29 · impronta `0a6b51c60bdce3132c96dcd9aa94e193399ff5c4`

# Notes — Sito e catasto restano su anche quando i bot aprono i filtri

## Modifiche ai requisiti

I sette «non fatto» qui sotto si provano sulle macchine, dopo il merge. L'esito si scrive nel ticket oc:9239, non in un'altra PR.

### 2026-12-29 — Nomi nuovi nelle statistiche, al rilascio in produzione
- **Requisito:** [R6](overview.md#r6)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 8, passo 2)
- **Perché:** il codice delle statistiche sta in Impreza, solo in produzione, e si cambia a mano prima del rilascio. L'altra
  metà è fatta: `robots.txt` esclude i nomi nuovi e quelli vecchi (`tests/filters-robots.php`).

### 2026-12-29 — Limite alle richieste a WordPress, dopo il merge
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 6, 7 e 8)
- **Perché:** la regola sta sull'Apache delle macchine, e dev si aggiorna solo con il merge. In locale, su un Apache come quello
  delle macchine, è già provata: con WordPress pieno e con WordPress bloccato il catasto risponde sempre.
- **Scartato:** una copia del sito su dev per provarla prima del merge: sulle macchine si prova il sito vero, dopo il rilascio normale.

### 2026-12-29 — Avviso per il catasto, al rilascio in produzione
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 8, passo 1)
- **Perché:** l'avviso si aggiunge a mano nel servizio che controlla già il sito.

### 2026-12-29 — Difese provvisorie, la mattina del rilascio in produzione
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 8, passi 6 e 7)
- **Perché:** si tolgono solo quando quelle nuove rispondono come devono.

### 2026-12-29 — Quota dei bot, dopo il merge
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 6, 7 e 8)
- **Perché:** sta nello stesso file del limite alle richieste a WordPress, ed è provata in locale con quello.

### 2026-12-29 — Regole che restano dopo un aggiornamento, dopo il merge
- **Requisito:** [R11](overview.md#r11)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 6, passi 1, 3 e 5)
- **Perché:** la parte nei repo è fatta: la regola del container, la riga nei virtual host di dev e UAT, le procedure di messa
  in opera. Mancano i file sulle macchine, la loro copia nel ticket e la prova di un rilascio con le regole già installate.

### 2026-12-29 — Prove su dev e su UAT, dopo il merge
- **Requisito:** [R12](overview.md#r12)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 29/12 (Task 6 e 7)
- **Perché:** dev e UAT ricevono il lavoro solo con il merge.

## Divergenze dal piano, task per task

### Prima di cominciare

- Il WordPress locale era senza contenuti, e su liste vuote queste prove non dicono niente: ha preso da dev contenuti, immagini, Impreza
  e WPML, senza utenti né log. Il database di prima è salvato fuori dal repo.
- Al posto delle immagini «prima» c'è una seconda copia locale del sito con il codice di prima, accesa insieme a quella nuova. Le due
  hanno gli stessi contenuti e si confrontano quando serve.

### Task 1

- `forestas_filter_url()` è passata ai nomi nuovi in questo task, anche se il successivo la toglie: così i test passano anche fra un
  task e l'altro.
- `filters-params.php` controlla anche che ogni filtro degli elenchi abbia il suo nome in `FORESTAS_FILTER_PARAMS`.

### Task 2

- Il clic si ascolta su `.forestas-filtrabile [data-param]`, non su ogni `[data-param]`: un plugin potrebbe usare lo stesso attributo.
- `filterUrl()` toglie dall'indirizzo anche i nomi delle voci scelte e di quella cliccata, poi li riscrive dai «Filtri attivi». Senza,
  una voce spenta resterebbe nell'indirizzo.
- Due test JavaScript in più: di due voci scelte se ne toglie una; il numero di pagina scritto come parametro se ne va.

### Task 4

- Gli stati confrontati sono otto, non sei, e si accetta una differenza di 3 livelli di colore su 255: sul bordo degli angoli
  arrotondati Chrome disegna un bottone con 1-3 livelli di scarto da un link. Non si vede, e posizioni e misure sono identiche.
- In più ci sono una prova con WebKit, il motore di Safari, e la lettura dei nomi che Chrome passa allo screen reader. Safari vero,
  iPhone e VoiceOver restano al dev.

### Task 5

- **La riga `IncludeOptional` sta prima di `ProxyPass /`, non dopo `ProxyPassReverse`.** Apache applica la prima regola che combacia: in
  una prova con lo stesso Apache delle macchine, con la riga dopo, il limite non scattava mai e la pagina del 503 non si vedeva.
- Si è corretta anche la pagina 9000, che diceva che le voci «restano link».
- Le regole della macchina si sono provate prima in locale, su un Apache come quello delle macchine, con il traffico di una giornata
  normale e con le ondate di bot. Dati ed esiti sono nel ticket.
- Dopo la revisione le regole della macchina sono cambiate e si sono riprovate tutte: con WordPress bloccato il catasto si fermava
  ancora per colpa degli stili, e a chi naviga con una linea lenta mancavano delle foto. I file sono due e vanno installati insieme.

## Bug trovati

## Decisioni

### 2026-12-29 — Le voci diventano bottoni e l'indirizzo lo compone uno script
Chi visita il sito non vede differenze, e l'indirizzo con i filtri si può ancora salvare e mandare.
**Scartato:** un massimo di tre filtri, che toglie una funzione e lascia comunque troppe combinazioni; un tasto «Applica» e una
verifica del visitatore, che aggiungono un passo a tutti; i filtri inviati in POST, che tolgono l'indirizzo da mandare.

### 2026-12-29 — Nomi nuovi nell'indirizzo
Con nomi diversi il container riconosce gli indirizzi che i bot hanno già in elenco e li chiude senza avviare WordPress.
**Scartato:** tenere i nomi di oggi, perché un indirizzo di un bot e uno di chi usa i bottoni sarebbero uguali; `entity-type` per gli
enti, perché lo usa già la ricerca del sito.

### 2026-12-29 — Le difese provvisorie si tolgono tutte insieme
Con quelle vecchie ancora accese non si saprebbe se quelle nuove reggono, e si vede da subito.
**Scartato:** toglierne una al giorno.

### 2026-12-29 — Prove su dev e su UAT prima della produzione
Le tre macchine sono uguali, quindi il risultato vale anche per la produzione. dev si può fermare, UAT ha già un bot vero che apre i
filtri.
**Scartato:** provare solo su UAT, che guarda il cliente.

### 2026-12-29 — La riga che richiama le regole della macchina sta nei virtual host versionati
Su dev e UAT la procedura di messa in opera copia i virtual host dal repo sulla macchina: senza quella riga, rifarla toglierebbe le
regole senza avvisare ([R11](overview.md#r11)).

### 2026-12-29 — Una PR sola, insieme alla release
La release si prova su UAT e, se funziona, va in produzione. L'esito delle prove sulle macchine si scrive nel ticket oc:9239.
**Scartato:** una seconda PR di soli documenti a rilascio finito, che allungherebbe il rilascio.

## Follow-up

- Gli identificatori italiani che c'erano già (`forestas_filtri_…`, `$campo`, `.forestas-filtri__voci`) restano: rinominarli è un
  altro lavoro.
- `tests/revision-notes.php` ha la porta 8090 scritta dentro: dove il WordPress locale sta su un'altra porta non passa, con il codice di
  prima come con quello nuovo.

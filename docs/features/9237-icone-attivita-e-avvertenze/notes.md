> Ticket: oc:9237
> Overview approvata il 2026-12-28 · impronta `527d520b4d537155c151420e2d494b16a26a2709`

# Notes — Icone di attività e avvertenze

## Modifiche ai requisiti

### 2026-12-28 — la tabella delle difficoltà va per prima, poi le attività
- **Requisito:** [R1](overview.md#r1)
- **Effetto:** modificato
- **Testo nuovo:**
  > La sezione mostra le attività del sentiero in un elenco con il titolo «Attività» («Activities» in inglese), sotto la
  > tabella delle difficoltà: una colonna, una riga per attività, icona bianca in un cerchio blu `#1271B7` e nome. Le intestazioni
  > della tabella hanno l'aspetto dei titoli degli elenchi.
- **Decide:** dev
- **Perché:** con la tabella in mezzo i due elenchi sembravano spezzati. L'ordine è tabella, attività, avvertenze; le intestazioni
  «Scala» e «Difficoltà» hanno lo stesso aspetto dei titoli dei due elenchi.
- **Scartato:** la tabella fra i due elenchi, come nell'overview approvata.

### 2026-12-28 — le avvertenze stanno sotto le attività
- **Requisito:** [R2](overview.md#r2)
- **Effetto:** modificato
- **Testo nuovo:**
  > La sezione mostra le avvertenze in un elenco con il titolo «Avvertenze e pericoli» («Warnings and dangers» in inglese),
  > sotto le attività: stessa forma, cerchio rosso `#B70827`. Sostituisce la frase con le virgole.
- **Decide:** dev
- **Perché:** stesso cambio d'ordine: le avvertenze seguono l'elenco delle attività, non più la tabella.
- **Scartato:** come sopra.

### 2026-12-28 — il nome della tabella resta, il motivo cambia
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Testo nuovo:**
  > La tabella delle difficoltà ha un nome per lo screen reader, che dice di che tabella si tratta.
- **Decide:** dev
- **Perché:** la tabella non segue più l'elenco delle attività, ma il nome per lo screen reader dice comunque di che tabella si tratta.
- **Scartato:** togliere la `caption`.

### 2026-12-29 — i disegni hanno lo stesso spessore
- **Requisito:** [R12](overview.md#r12)
- **Effetto:** aggiunto
- **Testo nuovo:**
  > I disegni del vecchio sito hanno il tratto dello stesso spessore, circa 57 su 1024, come «Sentieri per tutti». Scende a 49 dove
  > le linee vicine si toccherebbero.
- **Decide:** dev
- **Perché:** nei disegni del vecchio sito il tratto andava da 23 («Mountain bike») a 54 («Sentieri didattici»): accanto alle altre, le
  icone sottili si vedevano poco.
- **Scartato:** 77, lo spessore di «Sentieri accessibili»: foglie, bici e «Placche scivolose» diventano macchie.

## Divergenze dal piano, task per task

### Task 1
- L'ordine nella sezione è quello delle «Modifiche ai requisiti»: tabella, attività, avvertenze.
- `$genera` di `tests/dettaglio.php` ha un argomento nuovo per le tassonomie, invece di estendere `$extra`: `$extra` si unisce con `+`
  alle properties, e una sua chiave `taxonomies` non sostituirebbe quella della funzione.
- La prova con `wp-package` 0.15.0 è fatta da riga di comando: Apache tiene in memoria il collegamento della cartella del plugin e
  per un po' serve ancora la versione di prima. Con i dati veri di un sentiero la 0.15.0 dà la tabella e la frase con le virgole,
  senza errori; la 0.16.0 dà i due elenchi.

### Task 2
- Le pagine di prova leggono lo shard di produzione, in sola lettura, invece di UAT: il file che lo fa c'era già nel WordPress locale.
  I dati di prima sono stati rimessi.
- In stampa Impreza toglie sfondi e colori a ogni elemento con `!important`: `print-color-adjust` da solo non basta. Una regola
  `@media print` li rimette ai cerchi.

## Bug trovati

### 2026-12-28 — `tests/home.php` dipende dai dati dello shard
Fallisce su «etichetta col nome del tipo di percorso dello shard» quando il sito locale legge uno shard senza cammini: il test cerca il
nome di `route-type-walk`, che lo shard non dà. Con i dati di produzione passa. Non dipende da questo lavoro.

### 2026-12-28 — non dipendono da questo lavoro
- Con il testo al 200% la pagina di un sentiero scorre in orizzontale per il campo di ricerca della testata: succede uguale
  togliendo la sezione.
- In inglese «Difficoltà escursionistica» resta in italiano, con `lang="it"`: è così anche in produzione.
- La tabella delle difficoltà prende i nomi delle scale dal `config.json` dell'app: finché il plugin non ne ha una copia valida, la
  tabella non c'è. Visto in locale, sulle prime pagine aperte insieme subito dopo il cambio di shard; dove la copia c'è già non
  succede.
- `docker/scripts/config/tests/slide-import.php` in locale fallisce perché la copia di Drupal è spenta.

## Decisioni

### 2026-12-28 — la guida dice di svuotare la cache del set
Dalla revisione: lo shard tiene il set delle icone in cache per un'ora e il caricamento non la svuota. Il comando della guida è
provato su dev; il 28/12 la stessa chiamata è servita sui tre ambienti per assegnare le icone nuove.

### 2026-12-29 — come sono stati ridisegnati
- Cambiano 18 disegni: 12 avvertenze e 6 attività. I nomi sono gli stessi.
- «Placche scivolose» e «Vegetazione invadente» hanno il tratto a 49: a 57 le linee vicine si toccano.
- «Sentieri accessibili» (77) resta com'è perché l'ha scelta il cliente, «Attraversamento stradale» perché è una figura piena.
- Il set di dev, UAT e produzione è aggiornato: cambiati solo quei 18 disegni, le altre icone sono identiche a prima. Il file nel repo è
  uguale a quello in linea.

### 2026-12-28 — prove di accessibilità
- **axe** (WCAG 2.0, 2.1 e 2.2 A e AA, buone pratiche) sulla sezione di quattro pagine, italiane e inglesi: nessuna violazione, nessun
  punto da verificare a mano.
- **320px, cioè lo zoom al 400%, con la spaziatura del testo di WCAG 1.4.12:** niente tagliato, niente scorrimento orizzontale, cerchi
  interi, nomi lunghi a capo nella loro colonna.
- **Stampa e colori forzati:** i cerchi restano blu e rossi con il disegno bianco.
- **VoiceOver in Safari** (comandato da AppleScript), sentiero con quattro attività e otto avvertenze, con l'ordine definitivo. Le icone non si leggono.
  - Italiano: livello intestazione 2 Attività e avvertenze · Difficoltà per attività tabella 2 colonne, 2 righe · Scala colonna 1 di 2 · Difficoltà colonna 2 di 2 · riga 2 di 2 Scala Difficoltà escursionistica colonna 1 di 2 · Difficoltà EE colonna 2 di 2 · fine della tabella · livello intestazione 3 Attività · elenco Attività 4 elementi · Escursionismo 1 di 4 · Equitazione 2 di 4 · Nordic Walking 3 di 4 · Alte vie 4 di 4 · fine elenco · livello intestazione 3 Avvertenze e pericoli · elenco Avvertenze e pericoli 8 elementi · Placche scivolose 1 di 8 … fine elenco.
  - Inglese: livello intestazione 2 Activities and warnings · Difficulty by activity tabella 2 colonne, 2 righe · Scale colonna 1 di 2 · Difficulty colonna 2 di 2 · riga 2 di 2 Scale Difficoltà escursionistica colonna 1 di 2 · Difficulty EE colonna 2 di 2 · fine della tabella · livello intestazione 3 Activities · elenco Activities 4 elementi · Hiking 1 di 4 · Horse riding 2 di 4 · Nordic walking 3 di 4 · High routes 4 di 4 · fine elenco · livello intestazione 3 Warnings and dangers · elenco Warnings and dangers 8 elementi · Slippery rocks 1 di 8 … fine elenco.

## Follow-up

> Ticket: oc:9190
> Overview approvata il 2026-12-18 · impronta `367ffba0b1b8a46499ce6035548cf5c2fc608b85`

# Notes — Foto delle aree territoriali: crediti sul sito con un pulsante unico

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

### Task 3 — Didascalia con la sua lingua
- **Piano:** `alt` dalla didascalia della foto dell'area.
- **Fatto:** anche `lang` sull'immagine quando la didascalia non è nella lingua della pagina
  (`caption_lang` di `wmwp_area_photo()` del plugin, scritto da `forestas_area_lang_attr()`): sulla pagina
  inglese `alt="…" lang="it"`.
- **Perché:** la didascalia in Nova è un campo solo, in italiano; con VoiceOver in Safari su
  `/en/carte/supramontes/` la pagina inglese la faceva leggere con la voce inglese (WCAG 3.1.2), come la
  descrizione dell'area, che porta già `lang="it"`.

## Bug trovati

- **2026-12-18 — Crediti illeggibili nella card della home**: aperti, il testo bianco stava sulla foto
  senza la sfumatura scura delle testate, e scendeva a 1,01:1 su Supramontes e 1,68:1 su Coros (WCAG 1.4.3).
  Ora nella card il testo aperto ha il fondo del pulsante chiuso, `rgba(0, 0, 0, 0.7)`: 8,6:1 anche su un
  bianco pieno (`style.css`, Version 1.21.54). Le testate restano come Drupal.

## Decisioni

### 2026-12-18 — Crediti in tre posti, con il pulsante «Credits foto»
- **Decide:** dev
- **Perché:** card della home, card di `/carte/` e testata della pagina dell'area; lo stesso pulsante
  del resto del sito, nascosto finché non si clicca, come su Drupal.
- **Scartato:** una riga di crediti sempre visibile sotto la foto: diversa dal resto del sito, e
  allunga la card.

### 2026-12-18 — Un solo pulsante, quello del plugin
- **Decide:** dev
- **Perché:** «gli elementi condivisi devono essere unici e riutilizzati sempre»; i crediti delle
  foto dello shard sono dati di wm-package, quindi il pulsante sta in `wp-package`, e il child lo
  usa anche per le foto WordPress e degli enti passandogli i dati.
- **Scartato:** il pulsante del child solo per le aree, con sentieri e POI rimandati.

### 2026-12-18 — Un branch per oc:9190, oc:9195 e il timer di oc:9135
- **Decide:** dev
- **Perché:** ticket urgenti del cliente, rilasciati insieme; un commit per ticket.

## Prove e accessibilità

Task 4 del piano, il 18/12/2026.

- **Crediti dallo shard locale:** WordPress locale collegato allo shard locale (mu-plugin non versionato
  `wpf-shard-locale.php`, MinIO locale acceso, indice dei dettagli ricostruito: 171 percorsi e 976 POI,
  quelli del database locale). Didascalia, autore e crediti scritti in Nova come l'Editor proprietario
  dell'app (Playwright, «Update Layer» con risposta 200) sulle foto delle aree Supramontes (tutti e tre),
  Coros (solo crediti) e Layer 1; il `config.json` locale rigenerato da Horizon li porta, e il sito li
  mostra nella card della home e nella testata dell'area. Goceano, senza crediti, non ha il pulsante.
- **Schermate «dopo» contro «prima»**, 1440px e 375px, chiuso e aperto, su pagina statica, «da sapere»,
  ente, itinerario, POI, card della home e testata dell'area: pulsante con le stesse misure e gli stessi
  colori (139×27 a 1440px, 133×28 a 375px; 141×27 nei dettagli; fondo `rgba(0, 0, 0, 0.7)` chiuso, bianco
  con testo `rgb(77, 77, 77)` aperto), separatore «•» come prima.
- **Card della home** (Playwright, Chromium e WebKit, 1440px e 375px, 36 controlli su 36): `currentSrc`
  sulla 1920×1080, `alt` dalla didascalia, cambio di area con e senza crediti (il pulsante si richiude e
  sparisce senza crediti), Invio e Spazio aprono e chiudono, con la 1920×1080 rotta resta la miniatura.
- **WCAG 2.2 AA:** axe (regole WCAG 2.0, 2.1 e 2.2 A e AA) senza violazioni su card della home IT/EN,
  testate delle aree IT/EN e Coros, itinerario, POI, pagina statica ed ente, con i crediti chiusi e aperti,
  a 1440px e 375px. Contrasto del testo bianco dei crediti aperti, misurato sul pixel più chiaro dello
  sfondo con il testo nascosto: testate fra 4,54:1 e 7,44:1 (soglia 4,5:1); card della home 8,6:1 dopo la
  correzione dei «Bug trovati». Pulsante alto 27-28px (bersaglio minimo 24px). Nome del pulsante
  «Mostra/nascondi credits foto», che contiene il testo visibile «Credits foto» (WCAG 2.5.3).
- **VoiceOver in Safari** (comandato da AppleScript, `move right`, `perform action` e
  `content of last phrase`): testata di `/carte/supramontes/` «Il Supramonte di Oliena visto da Su
  Gologone immagine», «Mostra/nascondi credits foto contratto pulsante», dopo l'azione «… espanso
  pulsante» e il testo «Autore foto … • Credits immagine …», chiuso il testo non si legge; card della home
  dopo la scelta dell'area: «Supramontes zona», foto, pulsante, stesso comportamento; Coros: la foto senza
  didascalia saltata, aperto solo «Credits immagine …»; Goceano: nessun pulsante; `/en/carte/supramontes/`
  «Show/hide photo credits», «Photo author … • Image credits …»; pagina statica «Dichiarazione di
  accessibilità»: stesso pulsante, aperto e richiuso.

## Follow-up

- **`alt` delle foto dei dettagli senza lingua sulle pagine inglesi**: testata e galleria di sentieri e POI
  prendono la didascalia dello shard (`forestas_foto_alt()`, oc:9120) senza `lang="it"`, e VoiceOver la
  legge con la voce inglese, come succedeva alle aree prima della correzione. È di prima di questo lavoro;
  la correzione è la stessa (`lang` quando la didascalia non è nella lingua della pagina).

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

### 2026-12-18 — Quattro correzioni di oc:9135 portate qui
- **Decide:** dev («tutti e quattro, non è necessario ritestare, erano stati testati lì»)
- **Cosa:** dal branch di oc:9135 e oc:9179, che non va in `develop` prima della parte Laravel, le
  modifiche che non riguardano i form, decise dal dev fra il 14 e il 16/12 dopo il giro con
  VoiceOver: il pulsante «Credits foto» senza `aria-label` (nel plugin, dove ora sta il pulsante),
  le didascalie nascoste delle gallerie (`forestas_gallery_author()`, `white-space: nowrap`, nome di
  file con `aria-hidden`, galleria e testata degli enti), «Percorso di navigazione» come nome della
  breadcrumb e le righe senza dato con «Area riservata» nascoste dal CSS del child invece che dal
  CSS aggiuntivo del Customizer. Le regole e i test sono quelli del branch; i motivi sono nelle note
  di oc:9135, in quel branch.
- **Perché:** il pulsante dei crediti del child, corretto lì, qui non c'è più: al merge la scelta del
  14/12 si sarebbe persa. Le altre arrivano prima, con lo stesso rilascio.
- **Commit:** pulsante e gallerie con `oc:9190`, breadcrumb e righe nascoste con `oc:9135`, come il
  timer.

### 2026-12-18 — Testata dell'area e card con la foto originale
- **Decide:** dev («usa quella originale»)
- **Perché:** guardate sul sito locale collegato allo shard di produzione le due foto caricate dal
  cliente il 17/12, l'originale è più definito delle conversioni. La testata usava la 1440×500: su
  telefono la testata è 375×420, ne restava il centro allargato circa 2,5 volte, sgranato; su retina
  allargato 2 volte. Ora la testata mostra l'originale (`url` di `wmwp_area_photo()`), senza `width` e
  `height`, che erano le misure della 1440×500; la card della home, nel plugin, lo stesso.
- **Peso:** l'originale si scarica intero. Le foto delle aree in produzione sono 49, 17,9 MB in tutto
  (18/12); la più pesante è quella di Gutturu Mannu, 3,6 MB contro i 182 kB della sua 1440×500; il
  Flumendosa 432 kB.
- **Scartato:** la 1920×1080 sui telefoni con la 1440×500 su desktop: meno definita dell'originale,
  e la conversione del Flumendosa (originale largo 1.600 pixel) è ingrandita.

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
  «Mostra/nascondi credits foto», che contiene il testo visibile «Credits foto» (WCAG 2.5.3). Dal 18/12
  il nome è solo «Credits foto» (decisione «Quattro correzioni di oc:9135 portate qui»), e VoiceOver
  legge «Credits foto» al posto di «Mostra/nascondi credits foto» nelle prove qui sotto.
- **VoiceOver in Safari** (comandato da AppleScript, `move right`, `perform action` e
  `content of last phrase`): testata di `/carte/supramontes/` «Il Supramonte di Oliena visto da Su
  Gologone immagine», «Mostra/nascondi credits foto contratto pulsante», dopo l'azione «… espanso
  pulsante» e il testo «Autore foto … • Credits immagine …», chiuso il testo non si legge; card della home
  dopo la scelta dell'area: «Supramontes zona», foto, pulsante, stesso comportamento; Coros: la foto senza
  didascalia saltata, aperto solo «Credits immagine …»; Goceano: nessun pulsante; `/en/carte/supramontes/`
  «Show/hide photo credits», «Photo author … • Image credits …»; pagina statica «Dichiarazione di
  accessibilità»: stesso pulsante, aperto e richiuso.
- **Foto originale, con le foto di produzione** (dopo la decisione «Testata dell'area e card con la foto
  originale»): WordPress locale collegato in sola lettura allo shard di produzione
  (mu-plugin locale non versionato `wpf-shard-prod.php`), con le foto di
  Gutturu Mannu (2400×1350) e del Flumendosa (1600×1200) caricate dal cliente il 17/12. Playwright in
  Chromium e WebKit, a 1440px con densità 1 e 2 e a 375px con densità 3, 26 controlli su 26: card della
  home e testata caricano l'originale ovunque; con l'originale bloccato la card torna alla miniatura
  400×200, all'avvio e cambiando area. axe senza violazioni su home e testate IT/EN a 1440px e 375px.
  VoiceOver in Safari: la testata senza didascalia salta la foto e legge il titolo; nella home, scelta
  Gutturu Mannu, la card legge zona, titolo, percorsi, descrizione e link.

## Follow-up

- **Regole del CSS aggiuntivo del Customizer da togliere dopo il deploy del child** (dev, UAT e
  produzione, ogni sito dopo il suo deploy: prima le voci tornerebbero visibili): righe senza dato e
  «Area riservata», ora in fondo a `style.css`. In produzione c'è anche una seconda regola di «Area
  riservata», sugli id delle due voci di menu. Finché restano nel Customizer non fanno danni. Lo
  stesso follow-up è nelle note di oc:9135.

- **`alt` delle foto dei dettagli senza lingua sulle pagine inglesi**: testata e galleria di sentieri e POI
  prendono la didascalia dello shard (`forestas_foto_alt()`, oc:9120) senza `lang="it"`, e VoiceOver la
  legge con la voce inglese, come succedeva alle aree prima della correzione. È di prima di questo lavoro;
  la correzione è la stessa (`lang` quando la didascalia non è nella lingua della pagina).

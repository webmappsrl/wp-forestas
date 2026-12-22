> Ticket: oc:9201
> Overview approvata il 2026-12-21 · impronta `9fd5795f89b742e57f5c39d7d6ee6f03e3853f06`

# Notes — Foto testata home troppo scura

## Modifiche ai requisiti

### 2026-12-22 — Titolo, testo e pulsante della slide a 4px
- **Requisito:** [R3](overview.md#r3)
- **Effetto:** modificato
- **Decide:** dev, dopo il primo commit, per avvicinare la slide alla testata dei percorsi e recuperare spazio per la
  foto: il testo parte 48px più in basso. Prima fra titolo, testo e pulsante c'era lo spazio di Drupal, 28px a 1512px
  (`--hero-text-gap`, 1.75em).
- **Testo nuovo:**
  > Il titolo della slide ha la grandezza del titolo della testata del dettaglio dei percorsi
  > (`.wm-hero__tit`), la tipologia sopra il titolo (Sentieri, Itinerari, Da sapere…) quella dell'occhiello (12px), i
  > numeri delle slide stanno in cerchi di 26px con cifre di 14px. Fra titolo e testo e fra testo e pulsante ci sono
  > 4px, come fra nome e provincia nella testata del dettaglio dei percorsi.

### 2026-12-22 — Titolo della slide a 45 caratteri
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** aggiunto
- **Decide:** dev, dopo il primo commit: il titolo deve stare in una riga su desktop e al massimo in due su telefono,
  con il limite anche nell'editor come per il testo. 45 caratteri dalla misura con il font del sito: in una riga di
  titolo, da 1024 a 1920px, ne stanno almeno 49 con maiuscole e minuscole (40 tutto in maiuscolo), a 390px circa 34
  per riga, 63 in due. Un titolo tutto in maiuscolo fra 41 e 45 caratteri può andare su due righe anche su desktop.
  Dei titoli pubblicati si tagliano i due delle FAQ, 61 caratteri in italiano e 56 in inglese.
- **Testo nuovo:**
  > Il titolo della slide nella home, italiana e inglese, mostra al massimo 45 caratteri, spazi
  > compresi, tagliato sull'ultima parola intera e chiuso da «…», così sta in una riga su desktop (da 1024 a 1920px, con
  > maiuscole e minuscole) e al massimo in due su telefono. Nell'editor, sotto il «Titolo visualizzato», un contatore come quello del testo
  > ([R7](overview.md#r7)); un titolo modificato oltre 45 caratteri non si salva, e un titolo più lungo arrivato da Drupal si salva
  > se non cambia.

### 2026-12-22 — Un aiuto per ogni campo della slide
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** aggiunto
- **Decide:** dev, dopo la prova di creazione e modifica dal pannello: ogni campo della slide nella dashboard deve
  avere il suo aiuto. Prima ne aveva uno solo il «Titolo visualizzato». Gli aiuti dicono solo ciò che il codice fa:
  pulsante assente senza indirizzo e «Scopri» senza testo, ordine per numero e poi per data di creazione, immagine
  stampata a piena misura (`full`), categoria, visibilità e ordine copiati sulla slide inglese (`wpml-config.xml` e
  `sync_page_ordering` in `config/wpml.json`, provato salvando l'italiano). Del testo non si dice che i paragrafi
  diventano spazi: succede solo al testo oltre il limite, che la home taglia.
- **Testo nuovo:**
  > Nell'editor della slide ogni campo ha sotto un aiuto in parole semplici, in italiano o in
  > inglese come la slide: titolo del post, testo, titolo visualizzato, indirizzo e testo del pulsante, categoria, «Mostra
  > nello slider della home», ordinamento e immagine in evidenza. Ogni aiuto dice a cosa serve il campo, i limiti e cosa
  > succede se resta vuoto; categoria, visibilità e ordine dicono che la slide inglese li prende da quella italiana. Gli
  > screen reader leggono l'aiuto insieme al campo; nell'editor visuale l'aiuto si aggiunge al nome dell'area di testo,
  > dove WordPress mette la sua guida.

### 2026-12-22 — Titolo visualizzato e testo obbligatori
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** aggiunto
- **Decide:** dev, dopo gli aiuti dei campi: titolo e descrizione della slide obbligatori. Letti come il «Titolo
  visualizzato» e il testo, i due campi che la slide mostra e che hanno un limite; il titolo del post resta facoltativo.
  Obbligatori per pubblicare, non per salvare una bozza. Nessuna slide esistente è toccata: in locale, su UAT e in
  produzione (6 slide per ambiente, controllo in sola lettura del 22/12) tutte hanno titolo visualizzato e testo. Il
  ripiego della home sul titolo del post resta nel codice per le slide sincronizzate da Drupal, ma l'aiuto non lo
  promette più.
- **Testo nuovo:**
  > Per pubblicare una slide dall'editor servono il «Titolo visualizzato» e il testo, obbligatori:
  > l'etichetta del titolo e l'aiuto del testo lo dicono, e finché uno dei due è vuoto (spazi, paragrafi vuoti o solo
  > un'immagine contano come vuoto) «Pubblica» e «Aggiorna» restano disattivati, con la riga che spiega cosa manca;
  > «Salva bozza» resta attivo, perché una bozza può essere incompleta. Sul server una slide nuova senza titolo o testo
  > resta in bozza, e una pubblicata a cui si svuota uno dei due tiene quello di prima; l'avviso dice cosa manca. La
  > sincronizzazione da Drupal, l'editor di traduzione di WPML e la modifica rapida e in blocco dall'elenco delle slide
  > non sono limitati.

### 2026-12-22 — Ordine delle slide dalla lista
- **Requisito:** [R11](overview.md#r11)
- **Effetto:** aggiunto
- **Decide:** dev, dopo i campi obbligatori: ordinare le slide anche dalla lista della dashboard, con il trascinamento e
  i pulsanti «Sposta su» / «Sposta giù» (fra trascinamento con pulsanti, solo pulsanti e numero modificabile nella
  lista, il dev ha scelto il primo, quello consigliato).
- **Testo nuovo:**
  > Nella dashboard la lista «Slide della home» si apre nell'ordine della home, con la colonna
  > «Posizione nella home»: «2 di 5», o perché la slide nella home non c'è (in bozza, «Mostra nello slider della home»
  > spento…). Nella lista delle slide italiane la redazione sposta una slide trascinando la riga dalla maniglia, o con i
  > pulsanti «Sposta su» e «Sposta giù», che si usano da tastiera e dicono allo screen reader quale slide spostano.
  > L'ordine si salva subito e un annuncio dice dove è finita la slide; le slide si numerano 1, 2, 3… (da lì una slide
  > nuova, con 0, va in cima) e le traduzioni inglesi prendono lo stesso numero. Le slide che la lista non mostra (un'altra
  > pagina, un filtro) restano al loro posto. Nella lista inglese, in «Tutte le lingue» e con la lista ordinata per
  > un'altra colonna non si sposta nulla, e un avviso dice dove farlo; con la «Modifica rapida» aperta, che salverebbe
  > il numero di prima, i pulsanti sono inattivi e il trascinamento spento. Se il salvataggio non riesce le righe tornano
  > com'erano e l'annuncio lo dice. Serve il permesso di modificare le slide degli altri.

## Divergenze dal piano, task per task

### Task 2 — Limite nell'editor della slide
- **Piano:** il controllo sul server solo per l'invio dall'editor; il contatore letto dagli screen reader con
  `aria-live="polite"`.
- **Fatto:** il controllo vale anche per il salvataggio automatico di una bozza (`DOING_AUTOSAVE`), e l'avviso dopo il
  salvataggio riporta il testo scartato. Il contatore non è una regione live: sotto c'è un paragrafo con
  `role="status"` che cambia solo quando cambia la spiegazione (oltre il limite, rientrato): è questa a dire perché
  non si salva. I pulsanti disattivati hanno anche `aria-describedby` verso quella spiegazione, che lo screen reader legge
  solo se arriva sul pulsante leggendo la pagina, perché un pulsante disattivato non prende il focus con Tab.
- **Perché:** senza il controllo sull'autosave una bozza nuova riceveva comunque il testo lungo dal salvataggio
  automatico; senza il testo nell'avviso chi preme Invio nel titolo perde quello che aveva scritto. Un `aria-live` sul
  numero fa leggere un numero a ogni tasto, sopra quello che si sta scrivendo.

### Task 3 — Fascia in basso, titolo, tipologia e numeri
- **Piano:** fascia, titolo, tipologia e numeri; nessuna regola per l'altezza della slide.
- **Fatto:** sotto 768px la slide ha l'altezza minima di Drupal (`min-height: var(--_hero-min-height)`, 35rem); fra i
  numeri `gap: .625rem`.
- **Perché:** sotto 768px Drupal lascia la slide alta quanto il testo (`--hero-height: auto`), e con la fascia dietro
  tutto il testo la foto non si vedeva più: a 500px la slide era di 374px e il testo ne copriva 348. Con l'altezza
  minima sopra il testo restano circa 140px di foto. Con cerchi di 26px lo spazio di Drupal fra i numeri era troppo
  largo.

## Bug trovati

Dalla review cieca del diff, prima del primo commit, tutti corretti:

- **Slide nuova pubblicata senza testo:** con il JavaScript spento, «Pubblica» con un testo oltre il limite pubblicava
  la slide con il testo vuoto. Ora una slide non ancora pubblicata con il testo rifiutato resta in bozza, e l'avviso
  lo dice (test in `tests/slide-admin.php`).
- **Avviso sulla slide sbagliata:** l'avviso compariva nella prima slide aperta dopo il salvataggio, anche un'altra.
  Ora porta l'id della slide e compare solo lì.
- **Rosso sotto 4,5:1:** il rosso degli avvisi (`#d63638`) fa 4,15:1 sul grigio del pannello (`#f0f0f1`); ora
  `#b32d2e`, 5,53:1.
- **Spiegazione non letta:** la riga con `role="status"` era nascosta con `display: none` finché vuota, e alcuni
  screen reader non leggono una regione che compare insieme al suo testo. Ora resta nella pagina, vuota e senza
  margine.

Dalla prova nel pannello del limite del titolo ([R8](overview.md#r8)), corretto:

- **Contatori e avviso nella lingua sbagliata:** aperta una slide italiana dopo una inglese, contatori e avviso erano
  in inglese e il riquadro «Slide» in italiano: `forestas_testo()` segue la lingua corrente di WPML, che quando si
  caricano gli script e si stampano gli avvisi è ancora quella della barra in alto. Ora contatori e avviso usano la
  lingua della slide (`forestas_slide_in_post_language()`); provato nei due versi, child 1.21.62.

Dalla prova di creazione e modifica di una slide con la sua traduzione, fatta dal pannello come la redazione, corretto:

- **Invio salvava con i pulsanti disattivati:** premendo Invio in un campo, WordPress preme il suo pulsante «Salva»
  nascosto, il primo del modulo, che il contatore non disattiva. Il server scartava il titolo troppo lungo, ma la pagina
  diceva insieme «Articolo aggiornato.» e l'avviso rosso. Ora il contatore ferma l'invio finché un campo cambiato
  supera il limite e porta il cursore sul campo da accorciare (titolo o testo); con i campi entro il limite Invio salva
  come prima. Child 1.21.63.

## Decisioni

### 2026-12-21 — Limite di 150 caratteri anche nell'editor della slide
- **Decide:** dev, prima dell'approvazione dell'overview ([R7](overview.md#r7)).
- **Perché:** le slide di oggi restano tagliate con «…» nella home; quando la redazione cambia un testo, lo scrive già
  entro il limite.
- **Scartato:** solo il taglio nella home, senza limite nell'editor: la redazione scriverebbe testi che nessuno vede
  per intero.

### 2026-12-21 — Fascia e titolo della testata come valori comuni
- **Decide:** agente, dalla revisione dei rischi dell'overview.
- **Perché:** la fascia e il titolo della home sono quelli della testata del dettaglio dei percorsi; scritti due volte
  andrebbero tenuti uguali a mano.
- **Scartato:** copiare i valori nel CSS dello slider.

### 2026-12-21 — VoiceOver solo sul sito, non nel pannello
- **Decide:** dev, durante la verifica.
- **Perché:** la prova con lo screen reader riguarda le pagine pubbliche; l'editor della slide si controlla nella
  pagina (contatore, spiegazione con `role="status"`, pulsanti disattivati con `aria-describedby`).
- **Scartato:** VoiceOver in Safari anche sul contatore dell'editor (Task 5, passo 5 del piano).

### 2026-12-22 — Pulsante «Scopri le alte vie» fuori da oc:9201
- **Decide:** dev.
- **Perché:** il link verso l'attività `high-routes` di oc:9182 non fa parte di questo ticket.
- **Scartato:** cambiare in questo branch il link della slide «Le alte vie della Sardegna».

### 2026-12-22 — Testi delle slide accorciati entro i limiti
- **Decide:** dev, sulle proposte dell'agente: le sei slide pubblicate (quattro italiane, due inglesi) si accorciano
  tenendo le frasi e il tono degli originali, con grassetti e corsivi sulle parole che restano, così nella home si
  leggono intere. Applicate in locale dal pannello il 22/12; in produzione, su dev e su UAT si aggiornano quando il
  lavoro, mergiato, arriva su ciascun server. La sincronizzazione da Drupal, accesa in locale, su dev e su UAT, le
  riporterebbe ai testi di Drupal, mentre in produzione è spenta. Il pulsante della FAQ italiana torna a
  «Leggi le F.A.Q.», come in produzione. Titoli (dove cambiano) e testi, con la loro lunghezza:
  - Le alte vie della Sardegna (nid 1078, italiano), testo (142): «Pur senza cime particolarmente elevate, la Sardegna
    offre all'escursionista suggestivi itinerari ***oltre quota 1000 metri***, ricchi di ***wilderness***.»
  - The high trails in Sardinia (nid 1078, inglese), testo (122): «Even without particularly high peaks, Sardinia offers
    hikers suggestive itineraries above 1000 meters, **rich in *wilderness***.»
  - Come usare la mappa interattiva (nid 1076), testo (150): «La mappa interattiva è il ***punto di accesso
    principale*** per la ricerca tra i percorsi della RES: scegli la zona e applica i filtri per categoria o area.»
  - Scoprire la Sardegna, quasi un continente... (nid 1101), testo (150): «I Cammini - o in generale gli *itinerari
    tematici* - non sono "sentieri" in senso stretto ma piuttosto "proposte di percorsi" che uniscono più sentieri.»
  - FAQ (nid 1325, italiano), titolo (43) «Tutto sulla RES: le domande frequenti (FAQ)», testo (149): «Le *risposte
    alle domande più frequenti*: se hai qualche dubbio, prova a cercare qua una risposta! Informazioni **tecniche** e
    termini della *sentieristica*.»
  - FAQ (nid 1325, inglese), titolo (40) «All you need to know about the RES (FAQ)», testo (146): «The answers to the
    *most frequently asked questions*: if you have any doubts, try looking for an answer here! Technical information
    and ***trail terms***.»
- **Perché:** con i limiti nuovi tutte e sei si vedevano tagliate con «…»; i testi originali finivano già con «...».
- **Scartato:** una prima proposta riscritta con parole nuove: il dev ha chiesto di tenere il tono degli originali.

### 2026-12-22 — Ordine delle slide numerato da 1, scritto solo nel numero
- **Decide:** agente, costruendo [R11](overview.md#r11).
- **Perché:** una slide nuova ha 0, il valore di WordPress, e dopo il primo spostamento dalla lista, con le altre
  numerate da 1, va in cima, dove la redazione la vede e la sposta; numerando da 0 finirebbe seconda, perché a parità
  di numero viene prima la slide creata prima. Prima del primo spostamento le slide importate da Drupal hanno anche 0,
  e la nuova viene dopo di loro. Il
  numero si scrive direttamente nella tabella dei post, sulla slide e sulle traduzioni: un salvataggio completo
  rifarebbe i controlli dei campi obbligatori, una revisione e la data di modifica di ogni slide.
- **Scartato:** numerare da 0, come le slide di Drupal; salvare ogni slide con `wp_update_post()`.

## Prove e accessibilità

Sul WordPress locale, il 2026-12-21, child alla versione 1.21.57 (`?ver=1.21.57` servito); il 2026-12-22, dopo
la modifica di [R3](overview.md#r3), alla 1.21.59 (`?ver=1.21.59` servito: titolo, testo e pulsante a 4px nelle quattro
slide, focus del pulsante visibile e staccato dal testo):

- **Test del child:** `tests/slide-admin.php` PASS; `tests/home.php` PASS in tutti i controlli di questo ticket. Dal
  22/12 in locale fallisce un solo controllo che il branch non tocca, «etichetta col nome del tipo di percorso dello
  shard»: il WordPress locale è passato allo shard locale, dove il tipo di percorso del controllo non ha il nome che
  il test si aspetta. Non dipende da oc:9201.
- **Home a 1512, 1024, 780 e 500px, italiano e inglese:** foto piena sopra, tipologia, titolo, testo, pulsante e
  numeri sulla fascia, testo allineato alla colonna del sito; titolo 34px a 1512px e 22px a 500px, tipologia 12px,
  numeri 26×26px con cifre di 14px. Le quattro slide italiane escono a 143, 148, 150 e 143 caratteri, le due inglesi a
  149 e 143.
- **Contrasto:** misurato sui pixel delle quattro foto vere, sotto la parte al 60% della fascia: minimo 4,57:1 (bianco
  sulla foto più chiara), 4,64:1 sulla più scura; su una foto bianca 4,57:1. Richiesto 4,5:1 (WCAG 1.4.3).
- **Testata del dettaglio dei percorsi:** con `dettaglio.css` caricato, `.wm-hero__scrim` e `.wm-hero__tit` hanno lo
  stesso gradiente e la stessa grandezza (34px a 1512px) dei valori scritti prima: nessun cambiamento.
- **Elementi nascosti raggiungibili con Tab ([R5](overview.md#r5)):** campionamento ogni 50ms per 12 secondi di
  rotazione, 240 controlli: nessun `aria-hidden="true"` con dentro un elemento raggiungibile con Tab; il pulsante della
  slide visibile raggiungibile in 203 controlli su 240 (gli altri sono i 600ms dei cambi). Lighthouse 12.2.1,
  accessibilità: 100 su mobile e su desktop, nessun audit fallito.
- **VoiceOver in Safari, home italiana:** «Salta lo slider…», «Metti in pausa lo slider pulsante», «SENTIERI Le alte vie
  della Sardegna articolo», il testo tagliato fino a «si tratta di sentieri…», «link Scopri le alte vie», «Slide 1 di 4
  selezionato pannello», poi le altre tre: le slide nascoste non vengono lette.
- **Editor della slide** (Chrome, utente amministratore): slide di 303 caratteri arrivata da Drupal: «Caratteri del
  testo: 303 su 150, spazi compresi.», spiegazione «nella home si vede tagliato con «…»», «Aggiorna» attivo; una parola
  aggiunta nell'editor visuale: 309, spiegazione in rosso, «Aggiorna» disattivato; cancellata la parola, di nuovo
  attivo; lo stesso nella scheda «Codice». Slide nuova con 169 caratteri e Invio nel titolo: titolo salvato, testo
  vuoto, avviso rosso con il testo scartato. La slide di prova è stata cancellata.

- **Titolo a 45 caratteri ([R8](overview.md#r8)), child 1.21.60:** `tests/home.php` (controlli del titolo; resta
  il solo controllo fuori dal ticket della riga sopra) e `tests/slide-admin.php` PASS. Home a 1512px: sei titoli su sei in una riga, «Tutto sulla RES: le risposte alla
  domande più…» e «All you need to know about Sardinian Trail…»; a 500px al massimo due righe. Editor della slide
  inglese delle FAQ: «Title characters: 56 of 45», spiegazione del titolo già lungo, «Aggiorna» attivo; una parola in
  più: 62, spiegazione in rosso, «Aggiorna» disattivato; cancellata, di nuovo attivo. Il campo ha l'aiuto con il
  limite e con il titolo del post usato se il campo è vuoto.
- **Creazione e modifica dal pannello, con la traduzione (child 1.21.63):** slide nuova da «Aggiungi slide» con testo e
  titolo prima oltre i limiti (pulsanti disattivati), poi accorciati, pulsante, categoria, immagine, pubblicata;
  traduzione inglese dall'editor di traduzione di WPML, salvata. Nella home italiana e inglese la slide esce con
  categoria, titolo, testo intero, pulsante e immagine. Modifica dell'italiano: i campi inglesi restano quelli tradotti e
  WPML segna la traduzione da aggiornare. Aggiornata la traduzione con titolo e testo oltre i limiti: l'editor di
  traduzione non ha contatori e li salva, la home inglese li taglia con «…» e il titolo resta su una riga. In locale
  l'editor di traduzione era quello avanzato di WPML, che senza la chiave del sito non crea il lavoro (errore 103):
  rimesso quello classico, come in `config/wpml.json`, su UAT e in produzione.
- **Aiuti dei campi della slide ([R9](overview.md#r9), child 1.21.64 e 1.21.65):** nella slide italiana e in quella inglese, nove aiuti nella
  lingua della slide: sotto il titolo del post, sotto il testo (prima del contatore), sotto i cinque campi del riquadro
  «Slide», nell'ordinamento e nell'immagine in evidenza. Ogni campo ha `aria-describedby` verso il suo
  aiuto: il «Titolo visualizzato» e il testo nella scheda «Codice» anche verso il contatore, il link «Imposta
  l'immagine in evidenza» dopo la descrizione di WordPress quando l'immagine c'è. L'editor visuale sta in un iframe, che
  non vede gli id della pagina: l'aiuto si aggiunge al suo `title` («Area testo elaborato. Premi Control-Option-H per
  aiuto. Il testo sotto il titolo…»), una volta sola anche passando da «Visuale» a «Codice» e ritorno. VoiceOver non
  usato: gli aiuti sono nel pannello, non nel sito.
- **Titolo e testo obbligatori ([R10](overview.md#r10), child 1.21.66):** slide nuova: etichetta «Titolo visualizzato
  (obbligatorio)», con le due righe che dicono cosa manca, «Pubblica» disattivato e collegato a quelle righe, «Salva
  bozza» attivo. Scritti titolo e testo «Pubblica» si attiva; cancellato il testo torna disattivato. Slide pubblicata
  5543 con il titolo svuotato: «Aggiorna» disattivato, Invio non salva e il cursore resta sul titolo; rimesso il titolo,
  «Aggiorna» torna attivo. Nessuna bozza lasciata dalla prova. `aria-required` sul titolo e sul testo nella scheda
  «Codice»; l'attributo `required` no, perché fermerebbe anche «Salva bozza». I pulsanti disattivati ora rimandano
  alla riga che spiega il motivo (troppo lungo o vuoto), non più al conteggio.
- **Ordine dalla lista ([R11](overview.md#r11), child 1.21.69):** `tests/slide-order.php` PASS, `tests/slide-admin.php`
  PASS, `tests/home.php` con il solo controllo fuori dal ticket. Lista italiana nell'ordine della home, con «1 di 5» …
  «5 di 5» e l'avviso su come spostare (e sulla sincronizzazione, accesa in locale). «Sposta giù» con Invio sulla prima
  slide: riga scesa, fuoco rimasto sul pulsante, annuncio «Ordine salvato: «Le alte vie della Sardegna» è 2 di 5 nella
  lista.», numero 2 anche sulla traduzione inglese. Trascinata la riga in cima dalla maniglia: salvata, primo «Sposta
  su» di nuovo inattivo. Salvataggio fallito (nonce falsato): righe tornate com'erano, fuoco sul pulsante, annuncio
  «La pagina è aperta da troppo tempo: ricaricala e riprova.». Dopo «Sposta su» la «Modifica rapida» mostra il numero
  nuovo, e la home italiana mostra le slide nel nuovo ordine. Lista inglese: posizioni «1 of 3»…, nessuna maniglia,
  avviso in inglese con il link alla lista italiana; lista ordinata per titolo: avviso con il link alla lista
  nell'ordine della home. Pulsanti di 24px di altezza (WCAG 2.2, 2.5.8), anello del fuoco del pannello, maniglia
  nascosta allo screen reader (il trascinamento ha i pulsanti come alternativa, 2.5.7). VoiceOver non usato: la lista
  è nel pannello. Le slide locali sono tornate nell'ordine di prima, numerate 1…5.
  Dopo la review (child 1.21.70): con la «Modifica rapida» aperta tutti i pulsanti sono inattivi, il trascinamento è
  spento e «Sposta su» annuncia «Chiudi la «Modifica rapida» per spostare le slide.»; dopo il suo «Aggiorna» la riga
  ridisegnata ha maniglia e pulsanti nella lista nell'ordine della home, nessuno in quella ordinata per titolo. In
  «Tutte le lingue» le slide italiane vanno da «1 di 5» a «5 di 5», le inglesi da «1 di 3» a «3 di 3».

## Informazioni per altri ticket

Condivise il 22/12 in testa alle note di sviluppo di oc:9213 e oc:9168, con il sì del dev.

- **oc:9213 (Home e footer dal pannello):** i suoi primi due requisiti, le slide ordinate trascinandole nell'elenco
  (con l'ordine che resta quello del campo «Ordine» e la home che lo segue) e lo stesso senza trascinare, con tasti
  «su» e «giù» da tastiera (WCAG 2.5.7), sono fatti qui, con [R11](overview.md#r11). Per il suo requisito sulla misura
  minima delle immagini della home, quella della slide è già nell'aiuto, 1920 pixel ([R9](overview.md#r9)): la slide
  copre tutta la larghezza dello schermo senza un massimo, quindi 1920 è la larghezza di uno schermo Full HD.
- **oc:9168 (interventi dalla prova dal vivo):** il primo punto, l'ordine delle slide che non si può scegliere, è fatto
  qui con [R11](overview.md#r11); gli altri cinque non riguardano le slide.

## Follow-up

Nessuno.

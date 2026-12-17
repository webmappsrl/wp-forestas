> Ticket: oc:9135
> Overview approvata il 2026-12-14 · impronta `10e1d2bb36c946b52c7acad93b3b55824cd00b89`

## Modifiche ai requisiti

### 2026-12-15 — Chiavi di reCAPTCHA solo nelle impostazioni di WP Package
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** allo scrum del 15/12 il responsabile tecnico ha chiesto un solo posto in cui inserire le chiavi di
  reCAPTCHA, la pagina del plugin. Prima erano due: la pagina e il `.env`, che a ogni avvio sovrascriveva quanto
  salvato nella pagina. Il token resta scritto dal `.env`: è lo stesso `WP_API_TOKEN` che gli enti leggono
  dall'ambiente, e così una rotazione si fa in un posto solo.
- **Scartato:** togliere anche il token dal `.env`: andrebbe aggiornato in due posti a ogni rotazione.
- **Testo nuovo:**
  > Le chiavi di reCAPTCHA si inseriscono solo nelle impostazioni di WP Package, non nel `.env`. Il token è documentato in `.env-example` e all'avvio del container finisce nelle impostazioni di WP Package: a differenza di shard e App, che si scrivono solo se vuote, si scrive a ogni avvio quando il `.env` ha un valore, così una rotazione arriva sia agli enti, che leggono `WP_API_TOKEN` dall'ambiente, sia alle segnalazioni. `compose.local.yml` imposta la variabile che in locale fa saltare la verifica di reCAPTCHA (requisito 9 dell'overview di `wp-package`). `WP_PACKAGE_REF` punta alla versione di `wp-package` con il form.

### 2026-12-14 — `WP_PACKAGE_REF` aspetta il merge di wp-package
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** non fatto
- **Decide:** agente
- **Perché:** `WP_PACKAGE_REF` è il commit di `wp-package` che il container scarica da GitHub, e la 0.13.0 con il form
  esiste solo nel branch di oc:9135 di `wp-package`, non ancora mergiato in `develop`. Il resto di [R7](overview.md#r7)
  è fatto: chiavi in `.env-example`, scritte all'avvio con il token, salto della verifica in `compose.local.yml`. Si fa
  dopo il merge di `wp-package` e prima della PR di questo repo (Follow-up).
- **Scartato:** puntare al commit del branch di feature: dopo lo squash merge non è nella storia di `develop`.

## Divergenze dal piano, task per task

### Task 2: Redirect del vecchio form

- L'inglese di WPML su questo sito è `en-us`, non `en` come nel piano: la funzione usa
  `forestas_entes_wpml_code( 'en' )`.
- Accetta anche il percorso senza prefisso di lingua e usa la lingua corrente: con WPML `$wp->request` arriva senza
  `en/` e la lingua è già attiva.
- Il redirect è una funzione con nome (`forestas_report_old_path_redirect`), non una closure, per controllarne la
  priorità nel test; il caso «senza la pagina» del test gira in un processo `wp` a parte, perché `forestas_page_url()`
  tiene gli indirizzi per tutta la richiesta.

### Task 4: Stile del form e voce di menu

- Asterisco e riga «* campo obbligatorio» li aggiunge il child con il filtro `wmwp_report_form_html`: il markup del
  plugin non li ha. L'asterisco è su ogni campo obbligatorio, è `aria-hidden` (lo stato lo annuncia già
  `aria-required`), e la riga sta prima del pulsante. Dalla review finale anche la riga è tutta `aria-hidden`: spiega
  solo l'asterisco, e con il solo asterisco nascosto lo screen reader leggeva «campo obbligatorio» da solo.
- Il pulsante di invio è il **principale** del wireframe (#333 su #F59F1A, 5,93:1; al passaggio bianco su #D63D00,
  4,64:1; premuto bianco su #CA4D1C, 4,58:1), non il secondario come diceva il piano: la specifica «Pulsanti» mette
  «Invia» fra i principali.
- La prova in Chrome (Task 6) ha trovato tre regole che perdevano la cascata, corrette con asserzioni nuove in
  `tests/segnalazioni.php`: il pulsante (Impreza dà a `[type="submit"]` un selettore 0,3,0 e il colore `!important`:
  ora 0,3,1 con `!important`); la casella della privacy, che Impreza disegna #F5F5F5 senza bordo, 1,09:1 sul bianco
  (ora bordo #767676 su bianco, 4,54:1, WCAG 1.4.11); il bordo rosso dei campi non validi, che non arrivava mai ai
  campi `input` (ora selettore 0,4,0). In più 2rem fra il testo della pagina e il form.
- Applica del menu e prova in Chrome sono stati fatti nel Task 6, con la pagina vera.

### Task 5: Chiavi, token e versione del plugin

- La rotazione delle chiavi si è provata con un override del compose temporaneo, non scrivendo valori di prova nel
  `.env`, che ha il token vero degli enti del locale.
- `WP_PACKAGE_REF` resta da aggiornare dopo il merge di `wp-package` (Follow-up).

### Task 6: Pagina «Segnalazioni» e documentazione

- La testata della pagina è il solo titolo centrato (`_wpf_testata = titolo`), come Cerca nel sito: vedi Decisioni.
- La prova in Chrome con lo shard locale si è fatta con un mu-plugin temporaneo che manda allo shard locale solo le
  segnalazioni, e con uno schema di prova con file da 1 MB al massimo: il WordPress locale legge il dev, che non ha
  `report_form`. Esiti: invio riuscito (segnalazione con sentiero e allegato nello shard), errore sulla segnalazione
  vuota, sulla privacy e sull'email, file troppo grande, 422 dello shard su un file non valido, 301 da
  `/en/form/segnalazione`, tastiera, 1440 e 390 px.
- L'errore della privacy usa il messaggio generico del plugin, non il testo del wireframe: vedi il Follow-up nelle
  note di `wp-package`.
- Verifica di accessibilità del form in Chrome (14/12), con lo stesso schema e la risposta dello shard simulata:
  etichette collegate ai campi con «(facoltativo)» nel nome e `required` sui due obbligatori (1.3.1, 4.1.2);
  ordine di tabulazione uguale all'ordine visivo e invio tutto da tastiera (2.1.1, 2.4.3); focus 3px #0089C7 su
  tutti i controlli, 3,89:1 sul bianco (2.4.7, 1.4.11); «Invio in corso…» e la conferma scritti nella regione
  `role="status"` senza spostare il focus (4.1.3: verificato il cambio nel DOM, non l'annuncio con uno screen
  reader vero; la regione vuota è `display: none`, vedi la review finale); con il 422 avviso in `role="alert"`,
  focus sul campo, testo e casella conservati (3.3.1; l'avviso poi è stato tolto, vedi la prova con VoiceOver); nessuno scorrimento orizzontale a 320 px e a 720 px, cioè lo zoom al 200% di 1440
  (1.4.10, 1.4.4); con la spaziatura del testo di 1.4.12 niente di tagliato. Il badge di reCAPTCHA in locale non
  compare: Google lo disegna solo con una chiave vera registrata per il dominio.
- Prova con VoiceOver e Safari (14/12), stesso schema e risposta dello shard simulata, pagina italiana:
  - nel modulo «Segnala un problema» ogni campo è letto con la sua etichetta, «(facoltativo)» dove serve,
    «richiesto» sui due obbligatori, il segnaposto del comune, le istruzioni dei file collegate al campo; la riga
    «* campo obbligatorio» non è letta; dopo la casella, il link «Leggi l'informativa (si apre in una nuova scheda)»;
  - invio a vuoto: focus sulla segnalazione, letta con «Questo campo è obbligatorio.», «richiesto», «dati non validi»;
  - invio riuscito: «Invio in corso…», il pulsante «non attivo», poi «Grazie, la tua segnalazione è stata inviata.»
    (il testo durante l'invio è poi diventato «Invio in corso… Non chiudere e non aggiornare la pagina.», scelta del
    dev: note di `wp-package`, Decisioni);
  - due difetti del plugin trovati e corretti in `wp-package` (vedi le sue note, «Bug trovati»): «dati non validi»
    sui campi obbligatori vuoti già all'apertura, e con il 422 l'avviso che copriva la lettura del campo.
  - Il percorso di navigazione era letto «Briciole di pane, navigazione», l'etichetta scelta con oc:8758: ora è
    «Percorso di navigazione» (vedi Decisioni).
- Giro con VoiceOver e Safari sul resto del sito (14/12, chiesto dal dev dopo il percorso di navigazione): home, lista e
  dettaglio dei sentieri, POI, FAQ, news, enti, ricerca. I difetti trovati sono in «Bug trovati»; lasciati come sono lo
  slider della home (gira da solo, ma con `aria-live="off"`, le slide nascoste e la pausa prima delle slide: WCAG 2.2.2)
  e la data delle news letta due volte (c'è un solo `<time>`: lo fa Safari).

## Bug trovati

- **Dalla prova del dev del 15/12**, corretto con un test che prima falliva: il badge di reCAPTCHA (14px dal fondo,
  alto 60px) finiva sotto il pulsante «torna su» di Impreza (15px dal fondo, alto 50px). Ora sta a 90px dal fondo
  (`assets/css/segnalazioni.css`, test «badge di reCAPTCHA sopra il «torna su»»), come nel child di EUMA.
- **Dalla review finale del 14/12**, corretti con un test che prima falliva:
  - la voce «Segnalazioni» del menu di servizio, applicata prima della pagina (anche dal cron `allinea`, che applica
    da solo il menu), era un link fisso a `/segnalazioni/` che dava 404 in ogni pagina: ora il child la toglie finché
    la pagina non c'è (`forestas_report_menu_items()`); l'howto chiede `wp-package` 0.13.0 fra i prerequisiti, perché
    con un plugin più vecchio la pagina mostra lo shortcode come testo;
  - la riga «* campo obbligatorio» con il solo asterisco nascosto si leggeva «campo obbligatorio» da sola: ora è
    tutta nascosta allo screen reader.
- **Dalla review interna dello stesso giorno**: la knowledge 8969 diceva ancora che «Segnala» non c'è; `link.php` e il
  README dicevano di rifare il link al vecchio form quando la pagina fosse esistita (ora dicono che lo copre il 301 dal
  cambio di dominio); i commenti di tre test degli enti dicevano ancora «ogni 15 minuti».

- **Dal giro con VoiceOver sul resto del sito** (14/12), corretti con un test che prima falliva (`tests/dettaglio.php`):
  - nella didascalia nascosta delle gallerie (dettagli, pagine e news, enti) autore ed ente si leggevano come una
    parola sola: Safari scarta lo spazio fra i due `<em>`. Ora lo spazio sta in fondo all'autore
    (`forestas_gallery_author()`) e il contenitore ha `white-space: nowrap`, che mancava in `style.css`; provate prima
    su una pagina a parte le varianti che non bastano (spazio fra i due `<em>`, `&nbsp;`, solo `nowrap`);
  - la stessa didascalia nascosta leggeva il nome del file (`_MAZ5270.jpg`): ora ha `aria-hidden="true"` quando la
    didascalia è il nome del file, e la lightbox, che la copia, la mostra come prima (scelta di oc:9120);
  - dettaglio degli enti: la galleria aveva come testo alternativo la didascalia così com'è (nome del file letto, o
    link senza nome) e ora usa «Foto N di M» come i dettagli; la foto della testata con il nome del file diventa
    decorativa (`forestas_foto_alt()`);
  - il «▾» dei pulsanti di tappe e gruppi di dati, scritto dal CSS, finiva nel nome del pulsante («Tappa 1 ▾»): ora
    ha il testo alternativo vuoto (`content: "▾" / ""`).

## Decisioni

- Testata della pagina Segnalazioni senza lo spazio dell'immagine in evidenza, come Cerca nel sito: chiesto dal dev il
  14/12 durante la prova finale. È il campo «Testata» → «Solo titolo centrato» della pagina (`_wpf_testata = titolo`),
  già usato da Carte; nessun codice nuovo, un passo in più nell'howto.
- Nome del percorso di navigazione «Percorso di navigazione» invece di «Briciole di pane», in tutti i template del
  child (pagine, dettagli, «Da sapere», enti): chiesto dal dev il 14/12 dopo la prova con VoiceOver, che legge
  «Briciole di pane, navigazione» alla lettera. In inglese resta «Breadcrumb». Supera la scelta di oc:8758 (21/10) di
  usare la traduzione di Drupal. Controllo in `tests/dettaglio.php`, «briciole di pane: nome … in ogni template».
  - Scartato: lasciare la traduzione di Drupal, che a voce non dice cosa contiene il `nav`.
- Pulsante dei credits della foto in testata senza l'`aria-label` «Mostra/nascondi credits foto» («Show/hide photo
  credits»): il nome è il testo che si vede, «Credits foto» («Photo credits», WCAG 2.5.3), e aperto o chiuso lo dice
  `aria-expanded`. Scelto dal dev il 14/12 fra i testi emersi dal giro con VoiceOver; gli altri (h2 «Tags» delle news,
  «Espandi/collassa filtro», «nuova finestra» contro la «nuova scheda» del plugin) restano come sono. Controllo in
  `tests/dettaglio.php`, «credits: nome del pulsante dal testo».
- Righe senza dato («Data di accatastamento», «Gestore», «Iscrizione al Registro») e «Area riservata» del footer nascoste
  da `style.css` del child e non più dal CSS aggiuntivo del Customizer: chiesto dal dev il 15/12 e confermato il 16/12,
  dopo il rebase su `develop`. Supera la decisione del 15/12 nelle note di oc:9152 («Il CSS aggiuntivo del pannello resta
  nel pannello»). Il codice delle voci resta: se un giorno servono, si riattivano togliendo la loro regola.
  - Scartato: lasciare le regole solo nel Customizer, fuori dal repo e da ripetere a mano su ogni sito.
- **2026-12-17 — Form generico con oc:9179.** I nomi di queste note sono quelli del 14-15/12. Con oc:9179, nello
  stesso branch, il form è diventato generico: lo shortcode è `[wmwp_form id="segnalazione"]`, lo stile
  `assets/css/form-pages.css`, la parte comune alle recensioni `inc/form-pages.php`, i test `tests/form-pages.php`;
  l'asterisco lo mette il CSS e la riga «* campo obbligatorio» il filtro `wmwp_form_before_submit`. Il percorso che
  arriva nell'indirizzo è fisso invece che preselezionato, e l'azione di reCAPTCHA è una per form
  (`form_segnalazione`). Motivi e tabella dei nomi in
  `docs/features/9179-sito-wordpress-aggiungere-le-recensioni-alla-scheda-del-sentiero/` (overview, plan e notes di
  oc:9179). I nomi e i requisiti validi sono quelli di oc:9179; nell'overview di oc:9135 sono aggiornate solo le righe
  «Verifica» e «Moduli toccati», con i file di oggi.

## Follow-up

- Dopo il deploy del child con le regole delle righe senza dato e di «Area riservata» (in fondo a `style.css`),
  togliere le stesse regole dal CSS aggiuntivo del Customizer di **dev, UAT e produzione**, ogni sito dopo il suo
  deploy: prima le voci tornerebbero visibili. In produzione va tolta anche la seconda regola di «Area riservata», sugli
  id delle due voci di menu (`#menu-item-1190`, `#menu-item-1207`). Finché restano nel Customizer, togliere le regole da
  `style.css` non fa ricomparire niente.

- Dopo il merge di `wp-package`: aggiornare `WP_PACKAGE_REF` al commit della 0.13.0.

- Nel deploy di oc:9129 sugli shard di dev e UAT: la riga `WM_REPORTS_CLIENT_TOKEN` nel `.env`, con lo stesso valore di
  `WP_API_TOKEN` del sito; il 14/12 manca, e senza ogni invio prende 401. La riga di stato della pagina WP Package lo
  mostra.

- Il CSS della pagina usa le variabili del tema che hanno nomi italiani (`--sase-testo`, `--sase-font-testo`,
  `--sase-testo-chiaro`, `--sase-fondo`): le classi nuove sono in inglese (`forestas-report-*`), quelle variabili non
  sono state rinominate perché il cambio toccherebbe tutto `style.css`, fuori da questo ticket.

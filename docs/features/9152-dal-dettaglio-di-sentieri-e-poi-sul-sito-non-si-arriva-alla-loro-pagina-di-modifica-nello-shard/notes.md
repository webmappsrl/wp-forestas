> Ticket: oc:9152
> Overview approvata il 2026-12-15 · impronta `28cd984587e4f5501a02b1a2ce9702fa0ad914a9`

# Notes — Tasto «Modifica» verso Nova ed esclusione del codice personalizzato di Impreza

## Modifiche ai requisiti

### 2026-12-15 — Riquadri dell'editor nascosti alla redazione
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** aggiunto
- **Decide:** il dev, in sessione, su richiesta della redazione del cliente alla call del 15/12 portata dalla sessione
  di oc:9138
- **Perché:** in articoli e pagine alcuni riquadri rompono il template (formati diversi da Standard, header e template
  di Impreza) o non servono (commenti, campi delle griglie di Impreza, campi personalizzati, slug doppione del
  permalink). Sta nello stesso branch e nella stessa PR, come «Modifica»: codice nel child (`inc/editor-boxes.php`).
- **Testo nuovo:**
  > Nell'editor di articoli e pagine, chi non ha `manage_options` non vede i riquadri che rompono il template o non
  > servono alla redazione: negli articoli «Formato», «Layout pagina» e «Impostazioni aggiuntive» di Impreza,
  > «Discussione», «Commenti», «Trackback», «Campi personalizzati» e «Slug»; nelle pagine gli stessi senza «Formato» e
  > «Trackback». Restano tutti gli altri, «Autore» e «Riassunto» compresi; l'amministratore li vede tutti.

### 2026-12-15 — Commenti, Portfolio e Testimonianze spenti per tutti
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** aggiunto
- **Decide:** il dev, in sessione (le tre voci del menu non servono; anche i commenti per l'amministratore)
- **Perché:** il sito non usa commenti, portfolio e testimonianze: 0, 0 e 0 in locale, su dev e su UAT (letti il
  15/12 con WP-CLI); i commenti 0 anche in produzione secondo la sessione di oc:9138. Spegnerli non nasconde nessun
  contenuto. Portfolio e Testimonianze hanno un interruttore nelle Theme Options di
  Impreza, versionate: vanno a 0 in `config/impreza.json`, altrimenti `allinea` chiude ogni giro con «non allineato» e
  un `applica` li riaccende. I commenti non hanno un'impostazione: «Discussione» chiude solo quelli dei contenuti
  nuovi e il menu resta, quindi `inc/comments.php` nel child.
- **Scartato:** i commenti nascosti solo ai non amministratori, come i riquadri di [R8](overview.md#r8).
- **Testo nuovo:**
  > Commenti, Portfolio e Testimonianze sono spenti per tutti, amministratore compreso: le tre voci non sono nel menu
  > della bacheca, l'icona dei commenti non è nella barra in alto, nessun tipo di contenuto supporta commenti e
  > trackback, e commenti e ping sono chiusi anche sui contenuti che nel database li hanno aperti. Portfolio e
  > Testimonianze si spengono dalle Theme Options di Impreza, versionate in `config/impreza.json`; i commenti dal child,
  > perché WordPress non ha un'impostazione per farlo.

### 2026-12-15 — L'amministratore non vede più i riquadri della discussione
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** modificato
- **Decide:** il dev, insieme a [R9](overview.md#r9)
- **Perché:** con i commenti spenti per tutti, nessun tipo di contenuto supporta commenti e trackback, quindi
  WordPress non registra più «Discussione», «Commenti» e «Trackback» nemmeno per l'amministratore. Restano
  nell'elenco di `FORESTAS_EDITOR_HIDDEN_BOXES`: non costano nulla e restano giusti se i commenti si riaccendono.
- **Testo nuovo:**
  > Nell'editor di articoli e pagine, chi non ha `manage_options` non vede i riquadri che rompono il template o non
  > servono alla redazione: negli articoli «Formato», «Layout pagina» e «Impostazioni aggiuntive» di Impreza,
  > «Discussione», «Commenti», «Trackback», «Campi personalizzati» e «Slug»; nelle pagine gli stessi senza «Formato» e
  > «Trackback». Restano tutti gli altri, «Autore» e «Riassunto» compresi; l'amministratore li vede tutti, salvo
  > «Discussione», «Commenti» e «Trackback», che con [R9](overview.md#r9) non esistono più per nessuno.

## Divergenze dal piano, task per task

### Task 1: controlli in più nel test
- Oltre a quelli del piano, `tests/dettaglio.php` prova il cammino (`route-type-walk`) e la traccia senza shard
  configurato, e il POI senza id: coprono i punti 1 e 3 della «Review Focus» del piano. Nessun effetto sui requisiti.

### Task 2: nomi in inglese e righe del ritratto
- La costante si chiama `WPF_IMPREZA_SITE_ONLY`, non `WPF_IMPREZA_PER_SITO`, e il test
  `docker/scripts/config/tests/custom-html.php`, non `codice-personalizzato.php`: identificatori e nomi di file nuovi
  vanno in inglese. Le costanti accanto (`WPF_IMPREZA_STATO`, `WPF_IMPREZA_COPIE`) restano in italiano: esistevano già.
- Il ritratto non toglie soltanto il codice personalizzato dall'impronta delle Theme Options: lo mostra anche in tre
  righe sue, `impreza custom_html…: md5 <impronta>` o `vuoto`. Il piano lo toglieva e basta, e così un reset che lo
  perde (la verifica di Search Console sulla produzione) non si sarebbe visto nel confronto prima/dopo, perché l'apply
  non lo rimette. L'ha deciso l'esecuzione, dal primo finding della review interna del branch; il testo non si
  stampa, per non mettere codice di un sito nei log. Il test `custom-html.php` prova le tre righe, il cambio con il
  valore e «vuoto».
- Il README e la knowledge dell'inizializzazione dicono che il Custom CSS della stessa scheda «Custom Code» di
  Impreza (`custom_css`) resta in `impreza.json` e l'apply lo sovrascrive: senza, il testo poteva far credere che
  tutta la scheda fosse di ogni sito (review interna).
- L'export del sito locale riscriveva anche `menu.json`, `post.json`, `sito.json` e `media/icona-sito.png`, per
  differenze del sito locale che non riguardano questo lavoro (`config/` era pulita prima dell'export): quei file sono
  stati rimessi com'erano, ed è rimasta solo la differenza di `impreza.json` (le tre chiavi tolte).
- Il test del dettaglio stampa avvisi PHP di us-core (`helpers.php:3567`, foreach su null) e del plugin
  (`detail-seo.php:33`): c'erano già prima di questo lavoro, nel giro di `tests/dettaglio.php` lanciato prima di ogni
  modifica, con lo stesso numero di avvisi (16) prima e dopo.
- `tests/slide-import.php` fallisce in locale perché la copia del database Drupal non è accesa
  (`host.docker.internal:3307: Connection refused`): non dipende da questo lavoro. Gli altri test della configurazione
  passano.

## Bug trovati

Nessuno.

## Decisioni

### 2026-12-15 — Nessun CSS nuovo per «Modifica»
- Il link usa la classe `forestas-pulsante` come «Stampa», e nel browser locale (italiano e inglese, sentiero e POI)
  rispetta [R6](overview.md#r6): nome accessibile «Modifica (si apre in una nuova finestra)», area di 165×48 px
  (331×42 px a 375 px di larghezza), focus visibile con il bordo scuro di 3 px, ordine di tab dopo «Condividi». Quindi
  `style.css` e la sua `Version` non cambiano.
- A 375 px il pulsante fisso dell'accessibilità copre in parte l'angolo destro dell'ultimo pulsante della colonna
  quando questo passa in fondo allo schermo: succede con qualunque elemento in quel punto, il link resta visibile e
  cliccabile.

### 2026-12-15 — Overview aperta fino al clic su dev e UAT
- Le righe «Verifica» ci sono per tutti i requisiti, ma lo stato dell'overview resta «approvata»: [R2](overview.md#r2) e [R3](overview.md#r3) si chiudono
  con il clic su «Modifica», da entrati in Nova, su un sentiero e su un POI di dev e di UAT dopo il rilascio (Task 3,
  Step 3 del piano), [R8](overview.md#r8) con la prova da editor su dev (Task 4, Step 6) e [R9](overview.md#r9) con la
  bacheca di dev e UAT dopo `applica --conferma` (Task 5, Step 6). La produzione segue al suo rilascio.

### 2026-12-15 — Documentazione aggiornata oltre i «Moduli toccati» previsti
- Oltre alla knowledge 8969 e al README, cambiano la riga 8969 della tabella «Conoscenza» del `CLAUDE.md` (il tasto
  «Modifica») e `docs/knowledge/inizializzazione-wordpress.md`, «Perché così», con la voce sul codice personalizzato di
  Impreza escluso da `config/`: è la pagina che spiega cosa export e apply lasciano al sito (review interna, primo
  giro).
- `docs/howto/ricreare-wordpress-da-zero.md`, «Verifiche»: le righe `impreza custom_html…` del ritratto e cosa fare se
  dopo un reset passano da `md5 …` a `vuoto`. È la regola del `CLAUDE.md` del repo: un lavoro che cambia `config/` o
  gli script di configurazione aggiorna quella pagina. La data dell'ultima verifica non cambia: il ciclo del reset non
  è stato rifatto.

### 2026-12-15 — In locale applicati solo Portfolio e Testimonianze
- L'apply in prova del sito locale mostrava, oltre ai due interruttori di Impreza, tre differenze del sito locale che
  non riguardano questo lavoro (il menu di servizio, il nome della Home inglese, l'icona del sito). Per non toccarle i
  due interruttori sono stati applicati da soli (`usof_save_options()` con le Theme Options del sito); dopo, l'apply
  in prova non ha più differenze di Impreza.
- La pagina `edit-comments.php` resta raggiungibile dall'indirizzo diretto, con l'elenco vuoto: è nascosta la voce del
  menu, come chiesto, non bloccata la pagina.

### 2026-12-15 — Il CSS aggiuntivo del pannello resta nel pannello
- Le regole del CSS aggiuntivo di dev e UAT (righe senza dato nei dettagli dei percorsi, «Area riservata» nel footer)
  restano dove sono: il dev ha deciso di continuare a gestirle da lì. Erano entrate nell'overview prima
  dell'approvazione e ne sono uscite durante la challenge.
- **Scartato:** spostarle nello `style.css` del child, o toglierle alla fonte (righe non stampate nel PHP, voce tolta
  da `config/menu.json`): il dev preferisce non toccarle in questo lavoro.

### 2026-12-15 — Tag di Orchestrator
- Nessuna proposta di tag dal workflow: tag e stato del ticket li gestisce il dev (tag di Forestas già associato).

## Follow-up

- **Campo Nova per `editing_inline_show`** (wm-package): la colonna `apps.editing_inline_show` va nel `config.json`
  (`WEBAPP.editing_inline_show`) ma nessuna Resource Nova ha un campo per cambiarla; si cambia solo da database. Quando
  ci sarà un'opzione in Nova, il tasto «Modifica» si sposta in `wp-package` (regola: ciò che viene da wm-package va nel
  plugin).
- **Tasto «Modifica» della webapp**: l'URL è fisso su GeoHub (`wm-webapp/src/app/functions/geohub-editor.ts`), non
  sullo shard che serve l'app; accendere `editing_inline_show` su uno shard come Forestas porterebbe a GeoHub.
- **Identificatori italiani nel test del dettaglio** (`$genera`, `$genera_poi`, `$sentiero`, `$sentiero_stampa`,
  `$origine` in `themes/forestas-child/tests/dettaglio.php`): esistevano già, non si rinominano in questo lavoro.

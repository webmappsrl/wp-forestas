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

### Task 3: clic da entrati fatto dal dev, il resto con curl
- Il clic su «Modifica» da entrato in Nova l'ha fatto il dev, il 15/12, e il form si apre. Il resto della verifica
  sugli ambienti l'ha fatta l'esecuzione senza accesso a Nova, su dev, UAT e produzione: pagine di un sentiero e di un
  POI in italiano e in inglese, link verso il form dell'id di quell'ambiente (il sentiero è 517 su dev e UAT, 518 in
  produzione; il POI 248, 249 e 250), nuova finestra, `rel`, e il redirect di Nova al login.

### Task 4: editor simulato con WP-CLI
- Sugli ambienti non si è entrati come editor: non ci sono utenti di prova, e crearne uno su un server è una scrittura
  in più. Su dev, UAT e produzione un controllo con WP-CLI, con un editor e un amministratore costruiti solo in memoria,
  ha registrato i riquadri di una news e di una pagina come fa il pannello: all'editor mancano «Formato», «Campi
  personalizzati» e «Slug», all'amministratore no. I riquadri di Impreza si registrano solo dentro il pannello
  (`is_admin()`), quindi per loro valgono il test `editor-boxes.php` e la prova nel browser locale.

### Task 5: differenze in più all'apply su dev e UAT
- **Dev:** l'apply in prova mostrava le due differenze di Impreza, `--conferma` ne ha applicate tre: anche
  `site_icon: 0 → 1218`. Il dev era senza icona del sito, che ora è `icona-sito.png` come su UAT e in produzione. La
  prova non la mostrava (vedi «Bug trovati»).
- **UAT:** la prova mostrava anche due differenze di WPML, presenti nel log di `allinea` dal 03/12 (l'ultimo giro
  allineato è del 02/12): `post_translation_editor` a `wpml` invece di `dashboard` e due scelte del wizard
  (`review-mode`, `translate-everything-drafts`). Nello stesso intervallo, il 02/12, su UAT era stato riletto
  l'abbonamento di WPML per togliere il banner «development site». Dev, produzione e `config/wpml.json` hanno
  `dashboard`: per avere i tre ambienti uguali le ha applicate `applica --conferma` (backup in
  `wp-forestas/backup/2026-12-15-154015` su UAT). Prima, per non toccarle, Portfolio e Testimonianze erano stati
  spenti salvando le Theme Options a mano: è il bug qui sotto.
- **Produzione:** non era nel piano. Il dev l'ha chiesta il 15/12 («dev, uat e prod tutto allineato»): vedi
  «Decisioni».
- La bacheca sugli ambienti non è stata aperta nel browser (nessun accesso da amministratore): WP-CLI ha controllato
  Theme Options, tipi registrati, commenti e agganci di menu e barra. Il comportamento della bacheca è quello provato
  nel browser locale.

## Bug trovati

### 2026-12-15 — Salvare le Theme Options a mano azzera l'icona del sito
- Su UAT, `usof_save_options()` con l'array letto da `get_option( 'usof_options_Impreza' )` ha messo `site_icon` a 0:
  l'array grezzo contiene una copia vecchia di `site_icon`, e Impreza (`us_update_site_icon_from_options()`, su
  `usof_after_save`) la riscrive nell'opzione di WordPress. L'icona è rimasta a 0 per circa un minuto, poi è stata
  rimessa a 1029, il valore di prima. `applica` non ha il problema: toglie la copia (`WPF_IMPREZA_COPIE`). La trappola
  è nel `CLAUDE.md` del repo.
- L'apply in prova non mostra la differenza di `site_icon` quando l'opzione del sito è 0 e l'allegato dell'icona c'è
  già: su dev la prova ha dato 2 differenze e `--conferma` ne ha applicate 3. Non è di questo lavoro: in «Follow-up».

## Decisioni

### 2026-12-15 — Nessun CSS nuovo per «Modifica»
- Il link usa la classe `forestas-pulsante` come «Stampa», e nel browser locale (italiano e inglese, sentiero e POI)
  rispetta [R6](overview.md#r6): nome accessibile «Modifica (si apre in una nuova finestra)», area di 165×48 px
  (331×42 px a 375 px di larghezza), focus visibile con il bordo scuro di 3 px, ordine di tab dopo «Condividi». Quindi
  `style.css` e la sua `Version` non cambiano.
- A 375 px il pulsante fisso dell'accessibilità copre in parte l'angolo destro dell'ultimo pulsante della colonna
  quando questo passa in fondo allo schermo: succede con qualunque elemento in quel punto, il link resta visibile e
  cliccabile.

### 2026-12-15 — Rilascio su dev, UAT e produzione
- Il dev ha chiesto di portare tutto fino in fondo («fai tutto tu»): wp-forestas#37 squash in `develop` e merge commit
  in `main` (`e6d4914`); in `forestas` il puntatore con forestas#120 in `develop` (deploy su dev) e forestas#121 da
  `develop` a `main` con merge commit (deploy su UAT), dopo aver visto che su `main` cambiava solo il puntatore. Prima
  del merge, `develop` di wp-forestas è stato portato in fast-forward su `main`: dopo il rilascio dell'11/12 non era
  stato fatto.
- La produzione, poi, su richiesta del dev: pull di `main`, aggiornamento del submodule, `wordpress-up.sh` (immagine
  uguale, container non ricreato) e `applica --conferma`. `deploy_prod.sh` non è stato lanciato: il codice di
  `forestas` non cambiava, e avrebbe messo lo shard in manutenzione per niente. Prima e dopo, una fotografia di ciò
  che il lancio (oc:9138) ha impostato a mano, con quella sessione avvisata: regola anti-PHP nel container e
  sull'host, `blog_public`, `DISALLOW_FILE_EDIT`, meta di Google Search Console, CSS aggiuntivo, Wordfence, icona del
  sito. È cambiato solo `enable_portfolio`/`enable_testimonials`.
- La chiusura dei documenti è un secondo merge di soli documenti in wp-forestas, fino a `main`; `forestas` non si
  tocca (il dev, 15/12).

### 2026-12-15 — Overview aperta fino al clic su dev e UAT
- Le righe «Verifica» ci sono per tutti i requisiti, ma lo stato dell'overview resta «approvata»: [R2](overview.md#r2) e [R3](overview.md#r3) si chiudono
  con il clic su «Modifica», da entrati in Nova, su un sentiero e su un POI di dev e di UAT dopo il rilascio (Task 3,
  Step 3 del piano), [R8](overview.md#r8) con la prova da editor su dev (Task 4, Step 6) e [R9](overview.md#r9) con la
  bacheca di dev e UAT dopo `applica --conferma` (Task 5, Step 6). La produzione segue al suo rilascio.
- Chiusa il 15/12, lo stesso giorno: rilascio su dev, UAT e produzione, verifiche dell'esecuzione e clic del dev da
  entrato in Nova.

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
- **L'apply in prova non mostra `site_icon` quando l'opzione del sito è 0** e l'allegato dell'icona esiste già
  (`docker/scripts/config/opzioni.php`): su dev la prova ha dato 2 differenze, `--conferma` 3. Un sito senza icona
  sembra allineato finché non si applica.
- **Rilascio in produzione senza procedura scritta**: `forestas/docs/howto/deploy-automatico.md` copre dev e UAT;
  per la produzione i passi di questo rilascio sono in «Decisioni». La pagina sta in `forestas`, che questo lavoro non
  tocca.

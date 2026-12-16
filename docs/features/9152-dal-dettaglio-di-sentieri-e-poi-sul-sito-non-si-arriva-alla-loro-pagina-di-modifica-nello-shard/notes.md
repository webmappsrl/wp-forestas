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

### 2026-12-16 — «[modifica]» nella breadcrumb, come su Wikipedia
- **Requisito:** [R1](overview.md#r1)
- **Effetto:** modificato
- **Decide:** il dev, in sessione, riportando la richiesta ricevuta dopo il rilascio del 15/12
- **Perché:** il link va dopo il nome nella breadcrumb, con lo stile di Wikipedia, invece che fra i tasti. Il nome e il
  link stanno nello stesso elemento della breadcrumb, così su un telefono il link segue l'ultima parola del nome invece
  di andare su una riga sua. La breadcrumb delle pagine delle carte, che usa la stessa funzione, non cambia.
- **Testo nuovo:**
  > Nel dettaglio di ogni percorso e di ogni POI la breadcrumb ha, subito dopo il nome, il link «[modifica]» («[edit]» in
  > inglese) con lo stile di Wikipedia: minuscolo, fra parentesi quadre, senza sottolineatura finché non ci si passa
  > sopra. Segue il nome anche quando va a capo. Ha `rel="nofollow noopener"` come «Stampa»: i crawler del sito in
  > produzione non lo seguono. Nella riga dei tasti non c'è più.

### 2026-12-16 — Le parentesi quadre non si leggono
- **Requisito:** [R6](overview.md#r6)
- **Effetto:** modificato
- **Decide:** l'esecuzione, insieme a [R1](overview.md#r1)
- **Perché:** le parentesi sono solo grafica: fuori dal link e con `aria-hidden`, lo screen reader legge «modifica (si
  apre in una nuova finestra)». Il link è testo da 12,5 px: un padding porta l'area di clic a 24 px senza alzare la
  breadcrumb.
- **Testo nuovo:**
  > [UX] WCAG 2.2 AA, provato con lo screen reader: il link annuncia «(si apre in una nuova finestra)» come «Stampa», ha
  > il focus visibile e un'area di clic di almeno 24×24 px; le parentesi quadre non si leggono.

### 2026-12-16 — Niente avvisi sul vecchio sito in bacheca
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** aggiunto
- **Decide:** il dev, tramite la sessione di oc:9138
- **Perché:** in produzione la sincronizzazione è spenta e WordPress è la fonte dei contenuti, quindi la redazione non
  deve leggere avvisi sul vecchio sito. Il 15/12 la modifica è stata fatta direttamente sul server di produzione: entra
  nel repo con questo branch, identica (stessa patch), e al rilascio si toglie prima quella fatta a mano, altrimenti
  l'aggiornamento del submodule si ferma su quei due file.
- **Conseguenza:** l'editor non ricorda più che il primo salvataggio di un testo importato lo fa passare per la
  formattazione di WordPress; resta scritto in `docs/howto/cron-sincronizzazione-pagine.md`, §5.
- **Testo nuovo:**
  > Con la sincronizzazione da Drupal spenta (`DRUPAL_SYNC` diverso da `on`, come in produzione) l'editor di pagine,
  > news, eventi, «da sapere» e slide non mostra avvisi sul vecchio sito: né la nota sul testo ancora importato, né
  > l'avviso sulle slide importate. Con la sincronizzazione accesa (dev e UAT) resta l'avviso che le modifiche fatte lì
  > si perdono. Il testo sotto «Evento in evidenza» non cita il vecchio sito su nessun ambiente: «Segna l'evento come in
  > evidenza.»

### 2026-12-16 — Editor di traduzione classico di WPML
- **Requisito:** [R11](overview.md#r11)
- **Effetto:** aggiunto
- **Decide:** il dev, tramite la sessione di oc:9138
- **Perché:** in produzione il dev ha scelto l'editor classico, ma nel repo c'era quello nuovo, e l'apply fa prevalere
  il repo: al primo giro la scelta si sarebbe persa. Dev e UAT seguono, perché il file è uno solo. Le due differenze di
  WPML tolte da UAT il 15/12 comprendevano `post_translation_editor: wpml`: ora quel valore torna, da `config/`.
- **Email sui lavori di traduzione:** in produzione risultavano spente dopo la scelta dell'editor (probabile effetto
  dello stesso salvataggio, non dimostrato), nel repo accese. Il dev le vuole spente: chi scrive un contenuto lo traduce
  da sé. `completed_frequency` è la stringa `"3"`, come la salva il pannello: il numero 3 conterebbe come differenza.
- **Configurazione XML personalizzata di WPML** (messa in produzione il 16/12 dalla sessione di oc:9138): l'apply non la
  tocca. Le azioni sui campi stanno in `wp_icl_meta_settings` (WPML 5.1), che l'apply non scrive; le voci in più di
  `custom_fields_attributes_whitelist` restano, perché l'unione tiene le chiavi che ci sono solo sul sito.
- **Testo nuovo:**
  > `config/wpml.json` indica l'editor di traduzione classico di WPML (`doc_translation_method` `1`,
  > `post_translation_editor` `wpml`), scelto in produzione: un apply non lo riporta a quello nuovo, e dev e UAT passano
  > al classico. Le email di WPML sui lavori di traduzione (`notification`) sono spente su ogni sito.

### 2026-12-16 — Riquadri e voci nascosti anche su eventi, «da sapere» e slide; i dati non cambiano
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** modificato
- **Decide:** il dev, tramite la sessione di oc:9138; la parte sui dati corregge un bug già in produzione («Bug trovati»)
- **Perché:** il requisito diceva solo quali riquadri si vedono, in articoli e pagine, non cosa succede al salvataggio.
  I «Tag» dei «da sapere» non si mostrano da nessuna parte (gli elenchi filtrano per tipologia); quelli già assegnati
  restano. Su news ed eventi i tag servono ai filtri «Tipologia» e restano.
- **Testo nuovo:**
  > Nell'editor, chi non ha `manage_options` non vede i riquadri che rompono il template o non
  > servono alla redazione: negli articoli «Formato», «Layout pagina» e «Impostazioni aggiuntive» di Impreza,
  > «Discussione», «Commenti», «Trackback», «Campi personalizzati» e «Slug»; nelle pagine gli stessi senza «Formato» e
  > «Trackback»; negli eventi «Layout pagina» e «Slug»; nei «da sapere» «Layout pagina», «Slug» e «Tag», che manca anche
  > dal menu e da «Modifica rapida»; nelle slide «Slug». Non vede nemmeno il menu «Strumenti», che per lui è vuoto.
  > Restano tutti gli altri, «Autore» e «Riassunto» compresi; l'amministratore li vede tutti, salvo «Discussione»,
  > «Commenti» e «Trackback», che con [R9](overview.md#r9) non esistono più per nessuno. Nascondere un riquadro non cambia i dati: se
  > salva chi non lo vede, i valori di quel riquadro restano, e l'indirizzo cambiato sotto il titolo si salva.

### 2026-12-16 — Via «Citazione» e la spunta «in evidenza» di WordPress; «more» e «Titolo 1» restano
- **Requisito:** [R12](overview.md#r12)
- **Effetto:** aggiunto
- **Decide:** il dev, tramite la sessione di oc:9138; «more» e «Titolo 1» rimessi dal dev lo stesso giorno, «per adesso»
- **Perché:** il testo importato usa blockquote per i rientri, quindi una citazione esce come testo normale, e la spunta
  di WordPress non la legge nessuna pagina (quella che conta è «In evidenza» del child). Togliere anche «more» e «Titolo
  1» era stato chiesto e provato, poi il dev li ha voluti di nuovo; non erano mai usciti dal branch.
  «link customizzati» si è aggiunto lo stesso giorno, tramite la sessione delle call con il cliente: chi lo compila si
  aspetta che la foto della galleria porti al link, ma la galleria apre sempre la foto ingrandita.
- **Testo nuovo:**
  > L'editor non ha, per nessuno, amministratore compreso, tre comandi che sul sito non fanno
  > niente: il tasto «Citazione», né nella scheda «Visuale» né in «Codice»; la spunta di WordPress «Metti questo articolo
  > in evidenza nella pagina iniziale», in «Pubblica», «Modifica rapida» e nella modifica di gruppo; il campo «link
  > customizzati» di Impreza nei dettagli di un media. Gli altri tasti, formati e campi restano uguali, «more» e «Titolo 1»
  > compresi; i contenuti che hanno già una citazione, la spunta o il link non cambiano.

### 2026-12-16 — Una pagina senza template si vede lo stesso con titolo e testata
- **Requisito:** [R13](overview.md#r13)
- **Effetto:** aggiunto
- **Decide:** il dev, tramite la sessione di oc:9138: chiunque salvi, modifichi o crei una pagina, la pagina si deve
  vedere correttamente
- **Perché:** con «Layout pagina» nascosto un redattore non può scegliere il template di una pagina nuova.
- **Testo nuovo:**
  > Una pagina senza un template scelto si mostra con «Pagina di testo», quindi con titolo, testata,
  > riassunto, allegati e galleria: vale per una pagina nuova, chiunque la crei, per la sua traduzione e per una pagina
  > rimasta senza template. Un template scelto resta, e la Home, che non ne ha uno, non cambia.

### 2026-12-16 — I contenuti protetti da password chiedono davvero la password
- **Requisito:** [R14](overview.md#r14)
- **Effetto:** aggiunto
- **Decide:** il dev, tramite la sessione di oc:9138
- **Perché:** la redazione ha «Protetto da password» nell'editor, ma il sito mostrava comunque tutto («Bug trovati»).
- **Testo nuovo:**
  > Un contenuto «Protetto da password» (pagina, news, evento, «da sapere») a chi non ha la password
  > mostra il titolo e il modulo di WordPress, e nient'altro: né riassunto, testo, tag, luogo e date, né allegati,
  > collegamenti e galleria. Con la password si vede tutto.

### 2026-12-16 — «Titolo 2» più grande di «Titolo 3»
- **Requisito:** [R15](overview.md#r15)
- **Effetto:** aggiunto
- **Decide:** il dev, tramite la sessione di oc:9138; la misura nuova confermata dal dev il 16/12 con il prima e dopo
- **Perché:** la misura veniva dal CSS di Drupal, dove la formula del titolo 2 resta ferma al minimo di 24 px. È una
  differenza voluta da Drupal.
- **Testo nuovo:**
  > Nel testo di pagine, news, eventi e «da sapere» il «Titolo 2» è sempre più grande del «Titolo 3», a ogni
  > larghezza.

### 2026-12-16 — Le slide tradotte compaiono sulla home inglese
- **Requisito:** [R16](overview.md#r16)
- **Effetto:** aggiunto
- **Decide:** il dev ha chiesto di provare creazione, modifica, eliminazione e traduzione di ogni tipo da redattore
- **Perché:** una slide tradotta nasceva senza titolo, pulsante e «mostra nello slider» («Bug trovati»).
- **Testo nuovo:**
  > Una slide tradotta dalla redazione compare sulla home inglese: l'editor di traduzione di
  > WPML chiede «Titolo visualizzato», «Indirizzo del pulsante» e «Testo del pulsante», mentre sezione e «mostra nello
  > slider» si copiano dall'italiano. `applica` fa rileggere a WPML l'elenco dei campi del tema (`wpml-config.xml`) e in
  > prova mostra quelli diversi.

### 2026-12-16 — Pubblicare l'italiano non riscrive l'inglese
- **Requisito:** [R17](overview.md#r17)
- **Effetto:** aggiunto
- **Decide:** come sopra
- **Perché:** la bozza tradotta e poi pubblicata perdeva i testi inglesi («Bug trovati»).
- **Testo nuovo:**
  > Salvare o pubblicare un contenuto scrive solo su quel contenuto, per chiunque: i campi
  > della sua traduzione (descrizione SEO, testo dei collegamenti, campi della slide e della Home) restano quelli
  > tradotti, anche quando si pubblica una bozza già tradotta.

### 2026-12-16 — WPML chiede cosa fare della traduzione per ogni tipo
- **Requisito:** [R18](overview.md#r18)
- **Effetto:** aggiunto
- **Decide:** come sopra
- **Perché:** la domanda c'era solo per news e pagine; per gli altri tipi l'inglese restava online senza avviso («Bug trovati»).
- **Testo nuovo:**
  > Quando la redazione sposta nel cestino o elimina un contenuto tradotto, WPML chiede se
  > farlo anche con la traduzione, per ogni tipo: news, pagine, eventi, «da sapere» e slide; lo stesso per categorie,
  > tag e tipologie.

### 2026-12-16 — Le regole di traduzione dei contenuti passano nel codice
- **Requisito:** [R19](overview.md#r19)
- **Effetto:** aggiunto
- **Decide:** il dev, in sessione, dopo il rilascio in produzione
- **Perché:** le regole c'erano solo nella configurazione XML personalizzata di WPML in produzione, scritta a mano nel
  pannello: su dev e UAT un evento tradotto nascerebbe senza data, luogo e allegati, e un sito ricreato da zero le avrebbe
  perse. Le azioni sono le stesse della produzione, dove quindi non cambia niente.
- **Rilascio:** solo nel `develop` di wp-forestas, senza puntatore in `forestas`, per decisione del dev: arriva sui
  server con il prossimo rilascio, e su dev e UAT serve `applica --conferma`. Dopo, la configurazione a mano in
  produzione è un doppione innocuo.
- **Testo nuovo:**
  > Un contenuto tradotto dalla redazione prende dall'italiano data, luogo, «in evidenza», allegati,
  > galleria, immagine, colore e testata, e dei collegamenti si traduce il testo: la regola sta in `wpml-config.xml` del
  > child, quindi vale su ogni sito, anche ricreato da zero.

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

### 2026-12-16 — Una pagina salvata da un redattore perde il modello
- **Dove:** produzione, dal rilascio del 15/12 ([R8](overview.md#r8)). Segnalato dalla sessione di oc:9138.
- **Cosa succedeva:** Impreza, in `US_Meta_Box::save_meta_boxes()`, scorre i campi di ogni suo riquadro e cancella quelli
  che il modulo non invia. «Layout pagina» tolto con `remove_meta_box()` non invia niente, mentre il segnale che fa
  partire il salvataggio (`us_metabox_save`) arriva da «Meta tags SEO», rimasto visibile: si cancellava `us_content_id`,
  il template, e la pagina usciva senza titolo né testata. Lo stesso per i campi `us_tile_*`, e anche sugli articoli,
  dove però la pagina non cambia perché il template viene dalle Theme Options (`content_post_id`).
- **Secondo effetto, trovato cercando il primo:** WordPress stampa `post_name` solo nel riquadro «Slug». Senza, il
  redattore cambiava l'indirizzo sotto il titolo, lo vedeva cambiato, e al salvataggio tornava quello di prima.
- **Danni in produzione**, letti il 16/12 confrontando i campi `us_*` di 152 pagine e articoli: una sola pagina,
  «Crediti» in italiano; il valore è stato rimesso dalla sessione di oc:9138 con l'ok del dev.
- **Correzione:** a chi non vede i riquadri si toglie il salvataggio di quelli di Impreza nascosti, e `post_name` si
  stampa come campo nascosto. Gli altri riquadri tolti non hanno il problema: `edit_post()` tocca formato e campi
  personalizzati solo se arrivano, e commenti e ping restano chiusi come vuole [R9](overview.md#r9).
- **Perché non era emerso:** il test e la prova nel browser del 15/12 guardavano quali riquadri si vedono, non un
  salvataggio. Da qui `tests/editor-boxes-save.php`.
- **Pagine nuove:** non hanno un valore da conservare, quindi nascevano lo stesso senza titolo. Lo risolve
  [R13](overview.md#r13) quando la pagina si mostra, con il filtro `us_get_page_area_id` di Impreza, e non al
  salvataggio: copre anche traduzioni e pagine scritte per altre strade. L'inglese di WPML qui ha codice `en-us`, non
  `en`: la Home si riconosce dalla sua versione nella lingua predefinita.

### 2026-12-16 — «Protetto da password» non proteggeva niente
- Testata, testo, allegati, collegamenti e galleria leggevano i campi senza `post_password_required()`: su news, eventi,
  «da sapere» e sulle pagine con «Pagina di testo» si leggeva tutto senza password, riassunto compreso. Corretto in
  `forestas_corpo_contenuto()`, `[forestas_pagina_testo]` e `[forestas_testata]`. Il 16/12 in produzione nessun contenuto
  pubblicato aveva una password, quindi non è uscito niente.

### 2026-12-16 — Una slide tradotta non compariva sulla home inglese
- WPML copia o traduce solo i campi che conosce: i `_forestas_slide_*` non erano in nessun elenco, quindi la slide inglese
  aveva titolo del post e testo, ma non titolo visualizzato, pulsante, sezione e «mostra nello slider». Le slide inglesi già
  online non hanno il problema: vengono dall'import. Corretto con `wpml-config.xml` nel child.
- WPML rilegge quel file solo da alcune pagine della bacheca aperte da un amministratore. `applica` ora lo fa rileggere
  (`wpf_wpml_fields()`), così un rilascio non dipende da chi apre la bacheca.

### 2026-12-16 — Pubblicare una bozza già tradotta riscriveva l'inglese in italiano
- **Cosa succedeva:** alla pubblicazione dell'originale WPML pubblica anche la traduzione, con un `wp_update_post()` dentro
  lo stesso invio (`SyncTranslationDocumentStatus`). Gli hook `save_post_*` partono quindi anche per l'inglese, con
  `$_POST` del modulo italiano: Impreza (SEO, impostazioni della pagina) e i riquadri del child (collegamenti, date, slide,
  Home) scrivevano i valori italiani sulla traduzione. Succedeva solo passando da bozza a pubblicato, non a ogni
  salvataggio, e anche all'amministratore.
- **Correzione:** `forestas_is_submitted_post()` confronta il contenuto salvato con `$_POST['post_ID']`; la usano i tre
  salvataggi del child e, attraverso `forestas_limit_impreza_box_saves()`, quelli di Impreza.
- **Contenuti già toccati:** una traduzione con SEO o testi dei collegamenti in italiano si corregge salvandola di nuovo
  dall'editor di traduzione.

### 2026-12-16 — Eventi, «da sapere» e slide nel cestino senza chiedere dell'inglese
- `content_deletion` di WPML, in `config/wpml.json` come in produzione, aveva solo articoli, pagine, media, categorie, tag e
  menu: un tipo che manca va nel cestino da solo (`sync_delete` a 0) e la traduzione resta online. Aggiunti i tre tipi e le
  tipologie.

## Decisioni

### 2026-12-15 — Nessun CSS nuovo per «Modifica»
- Superata il 16/12: nella breadcrumb il link ha uno stile suo, `.forestas-edit-link` («Modifiche ai requisiti»).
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

### 2026-12-16 — Secondo rilascio, con i documenti già chiusi
- Il dev ha dato l'ok a commit e rilascio su dev, UAT e produzione dopo aver confermato l'ultima scelta aperta
  ([R15](overview.md#r15)). L'overview si chiude nella stessa PR del codice, per avere un solo merge: l'esito delle
  verifiche sui server va nelle note di sviluppo del ticket.
- Restano fuori dal riavvio i container: cambiano solo file montati dall'host, quindi `wordpress-up.sh` non serve.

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
- **Il pulsante «Formato» resta nella modifica di gruppo degli articoli**: il riquadro è nascosto ai redattori
  ([R8](overview.md#r8)), ma dall'elenco si può ancora assegnare un formato a più news insieme. Non chiesto, non toccato.

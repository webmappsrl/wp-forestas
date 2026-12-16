> Ticket: oc:9152
> Stato: chiusa il 2026-12-16 · approvata il 2026-12-15

# Dal dettaglio di sentieri e POI sul sito non si arriva alla loro pagina di modifica nello shard

Solo `wp-forestas`: il tasto, i riquadri dell'editor e i commenti spenti nel child `forestas-child`, l'esclusione del
codice personalizzato negli script di `docker/scripts/config/`, Portfolio e Testimonianze spenti in `config/impreza.json`. Il plugin `wp-package` e lo shard non cambiano.

## Cosa cambia

- **Breadcrumb del dettaglio** di percorsi e POI: dopo il nome c'è «[modifica]» («[edit]» in inglese), come su
  Wikipedia, che apre in una nuova scheda il form di modifica dello stesso contenuto in Nova.
- Il link lo vedono tutti; chi non è entrato in Nova trova il login dello shard.
- **Codice personalizzato di Impreza fuori da `config/`**: export e apply non toccano più `custom_html_head`,
  `custom_html_body` e `custom_html` delle Theme Options, così ogni sito tiene il suo codice nell'`<head>` e nel body.
- **Editor più semplice per la redazione**: chi non amministra il sito non vede più i riquadri e le voci del menu che
  rompono il template o non servono (richiesta della redazione del cliente alla call del 15/12), e salvare non cambia i
  valori che non vede.
- **Commenti, Portfolio e Testimonianze spenti per tutti**: spariscono dal menu della bacheca, e i commenti sono chiusi
  su tutto il sito.
- **Niente avvisi sul vecchio sito in bacheca** quando la sincronizzazione da Drupal è spenta, come in produzione.
- **Editor di traduzione classico di WPML** su ogni sito, al posto di quello nuovo, e niente email di WPML sui lavori di
  traduzione.
- **Niente «Citazione», «in evidenza nella pagina iniziale» e «link customizzati» dei media nell'editor**, per nessuno: sul
  sito non fanno niente.
- **Ogni pagina si vede con titolo e testata**, anche nuova, tradotta o rimasta senza template.
- **Un contenuto protetto da password non mostra più niente** a chi non ha la password.
- **«Titolo 2» più grande di «Titolo 3»** nel testo di pagine, news, eventi e «da sapere».
- **Traduzioni della redazione**: un evento tradotto ha data, luogo e allegati, le slide tradotte
  compaiono sulla home inglese, pubblicare l'italiano non riscrive l'inglese, e nel cestino WPML chiede sempre cosa fare della traduzione.

## Perché

Richiesta dello scrum del 15/12: chi gestisce i contenuti, quando vede un sentiero o un POI sul sito, deve trovare
subito dove si modifica, senza cercarlo a mano in Nova; meno richieste di assistenza.

Decisioni del dialogo con il dev (15/12):

- **Sempre presente, nel child.** La webapp ha un tasto simile acceso da `WEBAPP.editing_inline_show` del
  `config.json`, ma la chiave è spenta su dev, UAT e produzione, in Nova non ha un campo (si cambia solo da database) e
  accenderla accenderebbe anche il tasto della webapp, che porta a GeoHub e non allo shard. Il tasto quindi non dipende
  da nessuna chiave e sta nel child; quando l'opzione arriverà da wm-package in Nova, si sposterà in `wp-package`.
- **Form di modifica**, non la detail view: il tasto si chiama «Modifica», e la webapp apre già il form.
- **Nella breadcrumb, dopo il nome, con lo stile di Wikipedia** (richiesta del 16/12, dopo il primo rilascio): fino ad
  allora era l'ultimo della riga dei tasti, «Modifica», con la resa di «Stampa» (notes.md, «Modifiche ai requisiti»).
- **Visibile a tutti**, come detto allo scrum: chi non è entrato in Nova trova il login. Il sito non sa chi è entrato in
  Nova, e chi lavora in Nova di solito non ha un utente WordPress.

Nello stesso lavoro, su richiesta del dev (15/12): in produzione il meta tag di verifica di Google Search Console sta
in `custom_html_head` delle Theme Options, e deve restare perché Google ricontrolla la verifica nel tempo; con quei
campi vuoti in `config/impreza.json`, un apply lanciato a mano lo cancellerebbe e la proprietà si perderebbe.

## Punto di partenza

- `themes/forestas-child/wp-package/track.php` (percorsi: sentieri, itinerari, cammini) e `poi.php` sostituiscono i
  template del plugin. La riga dei tasti è `.forestas-azioni` (`track.php`: «Scarica GPX/KML/GeoJSON», «Stampa»,
  «Condividi»; `poi.php`: «Stampa», «Condividi»).
- «Stampa» è `forestas_dettaglio_stampa()` in `inc/dettaglio.php`: link `forestas-pulsante` di solo testo, nuova
  finestra annunciata allo screen reader con «(si apre in una nuova finestra)».
- Il dettaglio del plugin (`wmwp_detail_current()`) dà `type` (`track` o `poi`) e `id`, l'id numerico del contenuto
  nello shard. L'indirizzo dello shard il child lo legge già dal plugin con `wmwp_configured_api_urls()['origin']`
  (`inc/notices.php`, `inc/entes.php`).
- Nessun link verso Nova, né nel child né nel plugin. In Nova le Resource `EcTrack` ed `EcPoi` hanno l'indirizzo
  predefinito (`ec-tracks`, `ec-pois`) e Nova sta su `/nova`.

- `config/impreza.json` ha `custom_html`, `custom_html_body` e `custom_html_head` vuoti. L'apply
  (`wpf_impreza_applica()`, `docker/scripts/config/opzioni.php`) salva con `array_merge( $ora, $impreza )`: una chiave
  assente dal json lascia il valore del sito. Export, apply e ritratto escludono già gli elenchi `WPF_IMPREZA_STATO`
  e `WPF_IMPREZA_COPIE` di `docker/scripts/config/comune.php`; il README, «Configurazione versionata», dice cosa resta
  fuori da `config/`.

## Requisiti

- <a id="r1"></a>**R1** — Nel dettaglio di ogni percorso e di ogni POI la breadcrumb ha, subito dopo il nome, il link
  «[modifica]» («[edit]» in inglese) con lo stile di Wikipedia: minuscolo, fra parentesi quadre, senza sottolineatura
  finché non ci si passa sopra. Segue il nome anche quando va a capo. Ha `rel="nofollow noopener"` come «Stampa»: i
  crawler del sito in produzione non lo seguono. Nella riga dei tasti non c'è più.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `traccia: «[modifica]» nella breadcrumb, dopo il nome`, `POI: «[modifica]» nella breadcrumb, dopo il nome`, `un solo link verso Nova: niente «Modifica» nella riga dei tasti`, `area: breadcrumb senza «[modifica]»`, `POI in inglese: «[edit]»`; a mano — Claude per il dev, 2026-12-16: browser locale a 1280 e 375 px, due sentieri (uno con il nome su due righe) e un POI; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r2"></a>**R2** — Il link apre in una nuova scheda il form di modifica dello stesso contenuto in Nova, sullo
  shard da cui il sito legge i dati: `<shard>/nova/resources/ec-tracks/<id>/edit` per i percorsi,
  `<shard>/nova/resources/ec-pois/<id>/edit` per i POI.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `traccia: «[modifica]» verso il form di Nova`, `POI: «[modifica]» verso il form di Nova`; `uriKey()` delle Resource `EcTrack` ed `EcPoi` con tinker sullo shard locale: `ec-tracks ec-pois`; a mano — Claude per il dev, 2026-12-15: su dev, UAT e produzione, un sentiero e un POI in italiano e in inglese: il link porta al form del contenuto sullo shard dell'ambiente (`ec-tracks/517` su dev e UAT, `ec-tracks/518` in produzione; `ec-pois/248`, `249`, `250`), con `target="_blank"`, e Nova risponde con il redirect al login; a mano — il dev, 2026-12-15: clic su «Modifica» da entrato in Nova: si apre il form di modifica
- <a id="r3"></a>**R3** — Il tasto lo vedono tutti i visitatori, su ogni ambiente, senza opzioni da accendere.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `itinerario: «[modifica]»`, `cammino: «[modifica]»`, `traccia: «[modifica]» anche con la stampa spenta`; pagine locali di un sentiero e di un POI scaricate senza accesso: il link c'è; a mano — Claude per il dev, 2026-12-15: le stesse pagine su dev, UAT e produzione (`www.sardegnasentieri.it`), scaricate senza accesso, in italiano e in inglese: il link c'è
- <a id="r4"></a>**R4** — L'indirizzo dello shard viene dalla configurazione del plugin, mai scritto nel codice; senza
  indirizzo dello shard o senza id del contenuto il tasto non compare.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `senza shard: niente «[modifica]»`, `POI senza shard: niente «[modifica]»`, `traccia senza shard: niente «[modifica]»`, `senza id: niente «[modifica]»`
- <a id="r5"></a>**R5** — Tutto sta in `wp-forestas`: `wp-package` e lo shard non cambiano.
  - Verifica: a mano — Claude per il dev, 2026-12-15: i commit del ticket sono solo nel branch di `wp-forestas`; nessun file di `wp-package` né di `forestas` cambiato dal ticket; in `forestas` solo il puntatore del submodule, in un commit a sé (forestas#120)
- <a id="r6"></a>**R6** — [UX] WCAG 2.2 AA, provato con lo screen reader: il link annuncia «(si apre in una nuova
  finestra)» come «Stampa», ha il focus visibile e un'area di clic di almeno 24×24 px; le parentesi quadre non si leggono.
  - Verifica: a mano — Claude per il dev, 2026-12-16: browser locale (Chromium headless), sentiero e POI in italiano e in inglese a 1280 e 375 px: nome accessibile calcolato dal browser, quello che legge lo screen reader, «modifica (si apre in una nuova finestra)» / «edit (opens in a new window)»; area 52×25,5 px in italiano e 24,3×25,5 px in inglese, con la breadcrumb sempre alta 40,5 px su una riga; focus visibile con il bordo azzurro di 3 px; Tab dalla voce dell'elenco porta al link; senza sottolineatura lo distinguono le parentesi, non solo il colore
- <a id="r7"></a>**R7** — Export e apply escludono i campi di codice personalizzato delle Theme Options di Impreza
  (`custom_html_head`, `custom_html_body`, `custom_html`): `config/impreza.json` non li contiene, e un apply lascia il
  valore di ogni sito anche se un `impreza.json` vecchio li ha ancora.
  - Verifica: [custom-html.php](../../../docker/scripts/config/tests/custom-html.php) › `config/impreza.json senza il codice personalizzato`, `export: impreza.json senza il codice personalizzato`, `apply in prova: nessuna differenza sul codice personalizzato`, `apply: il codice personalizzato del sito resta`; a mano — Claude per il dev, 2026-12-15: in produzione, dopo `applica --conferma`, `custom_html_head` ha la stessa impronta md5 e la stessa lunghezza di prima e la home ha ancora il meta di Google Search Console
- <a id="r8"></a>**R8** — Nell'editor, chi non ha `manage_options` non vede i riquadri che rompono il template o non
  servono alla redazione: negli articoli «Formato», «Layout pagina» e «Impostazioni aggiuntive» di Impreza,
  «Discussione», «Commenti», «Trackback», «Campi personalizzati» e «Slug»; nelle pagine gli stessi senza «Formato» e
  «Trackback»; negli eventi «Layout pagina» e «Slug»; nei «da sapere» «Layout pagina», «Slug» e «Tag», che manca anche
  dal menu e da «Modifica rapida»; nelle slide «Slug». Non vede nemmeno il menu «Strumenti», che per lui è vuoto.
  Restano tutti gli altri, «Autore» e «Riassunto» compresi; l'amministratore li vede tutti, salvo «Discussione»,
  «Commenti» e «Trackback», che con [R9](#r9) non esistono più per nessuno. Nascondere un riquadro non cambia i dati: se
  salva chi non lo vede, i valori di quel riquadro restano, e l'indirizzo cambiato sotto il titolo si salva.
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `editor, {$post_type}: riquadri nascosti`, `editor, {$post_type}: riquadri che restano`, `amministratore, {$post_type}: tutti i riquadri`, `editor: niente «Strumenti» né «Tag» di «Da sapere» nel menu`, `editor: niente «Tag» in «Modifica rapida» dei soli «da sapere»`, `amministratore: menu invariato`; a mano — Claude per il dev, 2026-12-15: su dev, UAT e produzione, con WP-CLI e un editor e un amministratore creati solo in memoria (nessuna scrittura), su articoli e pagine: all'editor mancano «Formato», «Campi personalizzati» e «Slug», all'amministratore no; eventi, «da sapere», slide e menu su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
  - Verifica: [editor-boxes-save.php](../../../themes/forestas-child/tests/editor-boxes-save.php) › `editor, {$post_type}: il modello resta dopo il salvataggio`, `editor, {$post_type}: le impostazioni aggiuntive restano dopo il salvataggio`, `editor, {$post_type}: i campi SEO si salvano`, `editor, {$post_type}: il modulo invia l'indirizzo`, `amministratore, {$post_type}: il modello si toglie`; a mano — Claude per il dev, 2026-12-16: nel browser locale, con un editor di prova poi cancellato, una pagina e una news di prova salvate dopo aver cambiato l'indirizzo: modello, impostazioni aggiuntive e indirizzo nuovo restano (senza la correzione si perdevano tutti e tre); copie di una news, un evento, un «da sapere», una pagina e una slide veri aperte e salvate: modello, campi, tag, indirizzo e spunta uguali prima e dopo, h1, citazioni e `<!--more-->` ancora nel testo; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r9"></a>**R9** — Commenti, Portfolio e Testimonianze sono spenti per tutti, amministratore compreso: le tre
  voci non sono nel menu della bacheca, l'icona dei commenti non è nella barra in alto, nessun tipo di contenuto
  supporta commenti e trackback, e commenti e ping sono chiusi anche sui contenuti che nel database li hanno aperti.
  Portfolio e Testimonianze si spengono dalle Theme Options di Impreza, versionate in `config/impreza.json`; i commenti
  dal child, perché WordPress non ha un'impostazione per farlo.
  - Verifica: [comments.php](../../../themes/forestas-child/tests/comments.php) › `nessun tipo con commenti o trackback`, `commenti chiusi su un articolo con i commenti aperti nel database`, `amministratore: niente «Commenti» nel menu`, `barra in alto: niente icona dei commenti`, `niente Portfolio né Testimonianze`; bacheca nel browser locale da amministratore di prova: il menu non ha Commenti, Portfolio e Testimonianze, la barra non ha l'icona dei commenti, l'editor di una news e di una pagina non ha i riquadri dei commenti, l'elenco degli articoli non ha la colonna dei commenti; a mano — Claude per il dev, 2026-12-15: su dev, UAT e produzione dopo `applica --conferma`, con WP-CLI: `enable_portfolio` e `enable_testimonials` a 0, `us_portfolio` e `us_testimonial` non registrati, nessun tipo con commenti o trackback, commenti e ping chiusi, voce del menu e icona della barra agganciate per essere tolte; portfolio, testimonianze e commenti erano 0 su ogni ambiente
- <a id="r10"></a>**R10** — Con la sincronizzazione da Drupal spenta (`DRUPAL_SYNC` diverso da `on`, come in
  produzione) l'editor di pagine, news, eventi, «da sapere» e slide non mostra avvisi sul vecchio sito: né la nota sul
  testo ancora importato, né l'avviso sulle slide importate. Con la sincronizzazione accesa (dev e UAT) resta l'avviso
  che le modifiche fatte lì si perdono. Il testo sotto «Evento in evidenza» non cita il vecchio sito su nessun ambiente:
  «Segna l'evento come in evidenza.»
  - Verifica: [page-box.php](../../../themes/forestas-child/tests/page-box.php) › `{$post_type}: sincronizzazione accesa, avviso che le modifiche si perdono`, `{$post_type}: sincronizzazione spenta, nessun avviso sul vecchio sito`, `evento: spunta «in evidenza» senza il vecchio sito`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `avviso per una slide importata da Drupal`, `sincronizzazione spenta: nessun avviso per una slide importata`; in produzione, bacheca di una news, un evento e una slide: l'esito è nelle note di sviluppo del ticket
- <a id="r11"></a>**R11** — `config/wpml.json` indica l'editor di traduzione classico di WPML (`doc_translation_method`
  `1`, `post_translation_editor` `wpml`), scelto in produzione: un apply non lo riporta a quello nuovo, e dev e UAT
  passano al classico. Le email di WPML sui lavori di traduzione (`notification`) sono spente su ogni sito.
  - Verifica: a mano — Claude per il dev, 2026-12-16: i due valori letti nel database di produzione sono quelli di `config/wpml.json`; con il file nuovo il confronto di apply con la produzione, in sola lettura, non dà differenze nelle impostazioni di WPML; apply su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r12"></a>**R12** — L'editor non ha, per nessuno, amministratore compreso, tre comandi che sul sito non fanno
  niente: il tasto «Citazione», né nella scheda «Visuale» né in «Codice»; la spunta di WordPress «Metti questo articolo
  in evidenza nella pagina iniziale», in «Pubblica», «Modifica rapida» e nella modifica di gruppo; il campo «link
  customizzati» di Impreza nei dettagli di un media. Gli altri tasti, formati e campi restano uguali, «more» e «Titolo 1»
  compresi; i contenuti che hanno già una citazione, la spunta o il link non cambiano.
  - Verifica: [editor-buttons.php](../../../themes/forestas-child/tests/editor-buttons.php) › `{$role}: niente «Citazione» nella scheda Visuale`, `{$role}: niente «Citazione» nella scheda Codice`, `{$role}: «more» resta nelle due schede`, `{$role}: altri tasti della scheda Visuale invariati`, `{$role}: altri tasti della scheda Codice invariati`, `{$role}: menu dei formati di WordPress, con «Titolo 1»`, `spunta «in evidenza nella pagina iniziale» nascosta in {$screen}`, `dettagli di un media: «Link personalizzato» nascosto`, `opzioni della galleria invariate`; a mano — Claude per il dev, 2026-12-16: editor e «Modifica rapida» di una news nel browser locale, con un editor di prova poi cancellato: «Citazione» e la spunta non si vedono, nemmeno dopo aver cambiato la visibilità; dettagli di un'immagine di prova, da editor e da amministratore, dalla libreria e dalla finestra dell'editor: «link customizzati» non si vede, testo alternativo, titolo, didascalia e descrizione si salvano, un link già compilato resta; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r13"></a>**R13** — Una pagina senza un template scelto si mostra con «Pagina di testo», quindi con titolo, testata,
  riassunto, allegati e galleria: vale per una pagina nuova, chiunque la crei, per la sua traduzione e per una pagina
  rimasta senza template. Un template scelto resta, e la Home, che non ne ha uno, non cambia.
  - Verifica: [page-template.php](../../../themes/forestas-child/tests/page-template.php) › `pagina nuova: un solo h1 con il titolo`, `pagina nuova: testata`, `pagina nuova: riassunto nella testata`, `pagina nuova: allegati`, `traduzione: un solo h1 con il titolo`, `template scelto: resta {$chosen}`, `template che non esiste più: «Pagina di testo»`, `Home: nessun template`, `Home in inglese: nessun template`; a mano — Claude per il dev, 2026-12-16: nel browser locale, con un editor di prova poi cancellato: pagina creata e pubblicata, poi modificata, e una pagina salvata per ognuno degli 11 template: h1 e testata uguali prima e dopo; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r14"></a>**R14** — Un contenuto «Protetto da password» (pagina, news, evento, «da sapere») a chi non ha la password
  mostra il titolo e il modulo di WordPress, e nient'altro: né riassunto, testo, tag, luogo e date, né allegati,
  collegamenti e galleria. Con la password si vede tutto.
  - Verifica: [password.php](../../../themes/forestas-child/tests/password.php) › `{$case}: senza password non si vede niente`, `{$case}: un solo modulo della password`, `{$case}: il titolo resta`, `{$case}: con la password si vede tutto`; a mano — Claude per il dev, 2026-12-16: nel browser locale, a 1280 e 375 px, una news protetta: la password sbagliata dà l'errore di WordPress, quella giusta apre il contenuto; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r15"></a>**R15** — Nel testo di pagine, news, eventi e «da sapere» il «Titolo 2» è sempre più grande del «Titolo 3», a ogni
  larghezza.
  - Verifica: a mano — Claude per il dev, 2026-12-16: browser locale, una news e la pagina «Note legali» a 320, 375, 768, 1280 e 1920 px: «Titolo 2» 24,7, 25, 26,9, 32,8 e 36 px, «Titolo 3» 19,3, 19,3, 22, 28 e 28 px (prima, da 768 px in su, il «Titolo 2» era più piccolo: 21 contro 22 e 24 contro 28), nessuno scorrimento orizzontale; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r16"></a>**R16** — Una slide tradotta dalla redazione compare sulla home inglese: l'editor di traduzione di
  WPML chiede «Titolo visualizzato», «Indirizzo del pulsante» e «Testo del pulsante», mentre sezione e «mostra nello
  slider» si copiano dall'italiano. `applica` fa rileggere a WPML l'elenco dei campi del tema (`wpml-config.xml`) e in
  prova mostra quelli diversi.
  - Verifica: [wpml-editorial.php](../../../docker/scripts/config/tests/wpml-editorial.php) › `la prova mostra il campo diverso`, `la prova non scrive`, `dopo la conferma il campo si traduce`, `dopo la conferma nessuna differenza`; a mano — Claude per il dev, 2026-12-16: copia locale configurata come la produzione, con un editor di prova: slide creata, tradotta e pubblicata, si vede su `/en/` con titolo e pulsante inglesi; nascosta, riordinata e rimessa in italiano, l'inglese la segue; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r17"></a>**R17** — Salvare o pubblicare un contenuto scrive solo su quel contenuto, per chiunque: i campi
  della sua traduzione (descrizione SEO, testo dei collegamenti, campi della slide e della Home) restano quelli
  tradotti, anche quando si pubblica una bozza già tradotta.
  - Verifica: [editor-save-other-post.php](../../../themes/forestas-child/tests/editor-save-other-post.php) › `{$role}, {$post_type}: {$key} si salva sul contenuto aperto`, `{$role}, {$post_type}: {$key} dell'altro contenuto resta`; a mano — Claude per il dev, 2026-12-16: nella stessa copia, con un editor di prova, bozza → traduzione → «Pubblica» per news, evento, «da sapere», pagina e slide: l'inglese resta in inglese; inglese modificato a mano su quattro tipi: l'italiano non cambia; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r18"></a>**R18** — Quando la redazione sposta nel cestino o elimina un contenuto tradotto, WPML chiede se
  farlo anche con la traduzione, per ogni tipo: news, pagine, eventi, «da sapere» e slide; lo stesso per categorie,
  tag e tipologie.
  - Verifica: [wpml-editorial.php](../../../docker/scripts/config/tests/wpml-editorial.php) › `{$key}: all'eliminazione WPML chiede cosa fare della traduzione`; a mano — Claude per il dev, 2026-12-16: nella stessa copia, con un editor di prova, sui cinque tipi: cestino di tutte e due le lingue, ripristino di tutte e due, cestino ed eliminazione del solo italiano, poi dell'inglese; a ogni passo il sito mostra o dà 404 come scelto; su dev, UAT e produzione: l'esito è nelle note di sviluppo del ticket
- <a id="r19"></a>**R19** — Un contenuto tradotto dalla redazione prende dall'italiano data, luogo, «in evidenza», allegati,
  galleria, immagine, colore e testata, e dei collegamenti si traduce il testo: la regola sta in `wpml-config.xml` del
  child, quindi vale su ogni sito, anche ricreato da zero.
  - Verifica: [wpml-editorial.php](../../../docker/scripts/config/tests/wpml-editorial.php) › `{$name}: copiato nella traduzione`, `wpf_collegamenti: da tradurre`; a mano — Claude per il dev, 2026-12-16: sito locale, evento con inizio, fine, luogo e allegati e la sua versione inglese: i quattro campi arrivano in inglese; in locale, su UAT e in produzione al 16/12 nessuna coppia italiano/inglese ha valori diversi in questi campi, quindi la copia non cambia niente di ciò che c'è

## Rischi

Nessuno aperto. I due previsti sono nella knowledge 8969, «Perché così»: il visitatore senza accesso che trova il
login di Nova ([R3](#r3), accettato) e gli indirizzi `ec-tracks` ed `ec-pois`, quelli predefiniti di Nova, verificati
su dev, UAT e produzione.

## Out of scope

- Un campo in Nova (wm-package) per accendere il tasto da configurazione, e lo spostamento del tasto in `wp-package`
  che ne seguirà.
- Il tasto «Modifica» della webapp, che porta a GeoHub invece che allo shard.
- I permessi in Nova: chi è entrato ma non può modificare quel contenuto vede la risposta di Nova.
- I template del plugin, usati dagli altri siti.

## Moduli toccati

In `wp-forestas` (wp-forestas#37):

- `themes/forestas-child/inc/dettaglio.php`, `themes/forestas-child/wp-package/track.php`,
  `themes/forestas-child/wp-package/poi.php`, `themes/forestas-child/tests/dettaglio.php` — tasto «Modifica»
- `docker/scripts/config/comune.php`, `docker/scripts/config/export.php`, `docker/scripts/config/opzioni.php`,
  `docker/scripts/config/ritratto.php`, `docker/scripts/config/tests/custom-html.php` — codice personalizzato di
  Impreza
- `themes/forestas-child/inc/editor-boxes.php`, `themes/forestas-child/tests/editor-boxes.php`,
  `themes/forestas-child/tests/editor-boxes-save.php` — riquadri dell'editor
- `themes/forestas-child/inc/comments.php`, `themes/forestas-child/tests/comments.php` — commenti spenti
- `themes/forestas-child/functions.php` — i due file nuovi del child
- `config/impreza.json` — senza i tre campi del codice personalizzato, Portfolio e Testimonianze a 0
- `README.md`, `CLAUDE.md`, `docs/howto/ricreare-wordpress-da-zero.md`, `docs/knowledge/inizializzazione-wordpress.md`,
  `docs/knowledge/8759-import-delle-news-da-drupal.md`,
  `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`
- `docs/features/9152-…/` — overview, piano e note; nella chiusura anche `CLAUDE.md` (trappola delle Theme Options)

Dal 16/12, per lo spostamento nella breadcrumb, anche `themes/forestas-child/style.css` (stile del link e `Version`). Per gli avvisi in
bacheca `themes/forestas-child/inc/pagine-statiche-admin.php`, `themes/forestas-child/inc/slide-admin.php`,
`themes/forestas-child/tests/page-box.php`, `themes/forestas-child/tests/slide-admin.php` e
`docs/howto/cron-sincronizzazione-pagine.md`. Per l'editor di WPML `config/wpml.json`.
Per i comandi dell'editor `themes/forestas-child/inc/editor-buttons.php` e `themes/forestas-child/tests/editor-buttons.php`;
per le pagine senza template `themes/forestas-child/inc/page-template.php` e `themes/forestas-child/tests/page-template.php`;
per la password `themes/forestas-child/inc/contenuti.php`, `themes/forestas-child/inc/pagine-statiche.php` e
`themes/forestas-child/tests/password.php`; per i file nuovi `themes/forestas-child/functions.php`; e
`docs/knowledge/8758-…md`.
Per le traduzioni `themes/forestas-child/wpml-config.xml`, `themes/forestas-child/inc/home-admin.php`,
`themes/forestas-child/tests/editor-save-other-post.php`, `docker/scripts/config/wpml.php`, `docker/scripts/config/apply.php`,
`docker/scripts/config/tests/wpml-editorial.php` e `docs/knowledge/9005-home-del-sito-wordpress.md`.

In `forestas` solo il puntatore del submodule `wp-forestas` (forestas#120, poi in `main` con forestas#121).

# wp-forestas — CLAUDE.md

Ambiente Docker del WordPress dello shard Forestas: immagine PHP 8.3 + Apache con WP-CLI, MariaDB
11.4, inizializzazione a passi. È un submodule di `forestas`, che include `compose.yml` nei suoi
compose: come entra nello shard è spiegato in `forestas/docs/knowledge/wordpress-nello-shard.md`.
Uso e avvio: [README.md](README.md).

## Regole che precedono tutte le altre

**Il repo è pubblico.** Nessun valore reale in un file tracciato: password, chiavi, URL interni
stanno solo in `.env` (escluso da git). `.env-example` contiene solo segnaposto.

**Impreza e WPML sono commerciali e non si ridistribuiscono.** Gli zip stanno in `docker/themes/` e
`docker/plugins/`, escluse da git: non vanno mai committati, nemmeno per una prova. Lo stesso vale
per le chiavi di licenza, che stanno solo nel `.env`.

**Non eseguire mai `git commit` senza istruzione esplicita dell'utente.** Vale anche per i
subagent.

## Regole del repo

- **Fonte di design: il sito attuale, sardegnasentieri.it (Drupal).** Il capitolato chiede la stessa
  UI, salvo modifiche concordate col cliente: per ogni lavoro su aspetto e comportamento del sito
  (header, footer, pagine, colori, tipografia, Theme Options) il riferimento è il frontend Drupal,
  non un prototipo. La copia del suo repository sta sul server UAT, `/root/sardegnasentieri.zip`
  (`scp uat.forestas:/root/sardegnasentieri.zip .`, MD5 `23215ab201b6d7bf994378222c523a69`; si
  estrae con `unzip sardegnasentieri.zip -x '__MACOSX/*'`). Il tema è in
  `docroot/themes/custom/sardegnasentieri`: `scss/` per misure e colori, `js/` per i comportamenti,
  `fonts/`. I valori si confrontano anche con il sito in produzione, misurando nel browser (oc:8757).
- Documentazione, commenti e messaggi di commit in italiano; i termini tecnici restano in inglese.
- `compose.yml` non deve mai far fallire il parsing del compose di `forestas`: niente
  `${VAR:?…}`, `env_file` con `required: false`. Le variabili mancanti le segnala lo script.
- `init-wordpress.sh` controlla ogni passo prima di eseguirlo e non distrugge mai
  un'installazione esistente: in produzione i dati di WordPress saranno permanenti.
- Dopo un merge su `develop`/`main`, in `forestas` il puntatore del submodule si aggiorna con
  l'hash letto da `git rev-parse`, mai scritto a mano.
- **La sequenza dal reset al sito completo è in `docs/howto/ricreare-wordpress-da-zero.md`:** ogni
  lavoro che cambia installazione, `config/`, `bin/wordpress-config.sh` o la sincronizzazione da
  Drupal aggiorna quella pagina nello stesso lavoro (passi, avvisi attesi, problemi incontrati), e ne
  aggiorna la data dell'ultima verifica se ha rifatto il ciclo (oc:8758).

## Trappole

- `wp-package` arriva dall'init a un commit fisso (`WP_PACKAGE_REF`) e si riscarica solo quando
  quel commit è diverso da quello scritto in `wp-content/plugins/wp-package/.wpf-ref`: un aggiornamento
  del plugin vuole il nuovo hash in `init-wordpress.sh`, poi `scripts/wordpress-up.sh` di `forestas`, che ricostruisce
  l'immagine con l'init nuovo. In locale invece la
  cartella è un link simbolico al clone montato in sola lettura (`compose.local.yml`): `wp i18n` e ogni
  comando che scrive nel plugin vanno lanciati su una copia, non lì (oc:8952)
- MariaDB crea utente e database solo al primo avvio su un volume vuoto: avviata senza password
  inizializzerebbe l'utente senza password e ignorerebbe il `.env` creato dopo. Per questo esce se
  manca `WP_DB_PASSWORD` — non togliere quel controllo (oc:8711)
- I valori del `.env` (URL, amministratore) valgono solo alla prima installazione: dopo si
  cambiano dal pannello o con WP-CLI, non dal `.env` (oc:8711)
- `blog_public = 0` viene impostato all'installazione e non più toccato: al lancio in produzione va
  tolto a mano (Impostazioni → Lettura) (oc:8711)
- Il child theme e la configurazione del sito si cambiano in locale, mai dal pannello di UAT né con
  Child Theme Configurator: lì finirebbero nel checkout del server, fuori da git (README, «Lavorare
  sul child theme» e «Configurazione versionata») (oc:8717)
- `init-wordpress.sh` sta nell'immagine, non è montato come gli script di `docker/scripts/config/`:
  una sua modifica gira solo dopo `scripts/wordpress-up.sh` di `forestas`, che ricostruisce
  l'immagine; un semplice `docker restart` esegue ancora quello vecchio (oc:8717)
- `init-wordpress.sh` legge nomi e percorsi da `docker/scripts/config/costanti.php`, che è montato dal
  repo (gli script PHP non sono più copiati nell'immagine): rinominare una costante o una funzione di
  `costanti.php` che l'init usa (`config_php`) vale anche per un init vecchio ancora nell'immagine.
  `costanti.php` resta piccolo e senza dipendenze; se non si carica l'init usa i valori di riserva e
  WordPress parte senza `.htaccess`, licenza e apply: un AVVISO nei log, non un errore (oc:8717)
- `us_header`, `us_page_block`, `us_content_template` e `us_grid_layout` (header, footer e altri
  oggetti dei builder di Impreza) si modificano solo in locale e poi si esportano: l'apply li
  sovrascrive sempre (`WPF_TIPI_BUILDER`), anche senza `--pagine`, e una modifica fatta dal pannello
  di UAT o produzione va persa al primo apply (oc:8757)
- La soglia tablet/desktop è una sola ma sta in tre posti: `tablets_breakpoint` (1024px) in
  `config/impreza.json`, `mobile_width` (1025px) del menu nei due header IT/EN in `config/post.json`,
  le media query `max-width: 1024px` / `min-width: 1025px` del child. Cambiandone una sola, fra le due
  soglie l'header desktop convive col pannello mobile o viceversa. Il `breakpoint: 900px` che si legge
  nel JSON degli header è ignorato (`custom_breakpoint` 0): non è quello da cambiare (oc:8757)
- Header e footer esistono in due copie, italiana e inglese (`config/post.json`): contatti e opzioni
  dell'header vanno cambiati in tutte e due. Dopo l'export, `git diff config/` mostra se le copie sono
  allineate (knowledge 8757, «Perché così») (oc:8757)
- Gli indirizzi social non si cambiano nei blocchi di Impreza: header, footer e menu mobile mostrano
  quelli della pagina «Footer e social» del pannello e, per quelli mai cambiati lì, quelli dell'header
  italiano di `config/post.json`. I valori del pannello stanno solo nel database: `esporta`, `applica` e i
  suoi backup non li vedono (knowledge 8757) (oc:9213)
- Nell'header, i colori al passaggio del mouse del child perdono contro `.no-touch .l-subheader.at_middle
  a:hover` di Impreza, che dà a ogni link e pulsante della riga centrale il blu dei link: serve
  `.l-subheader` nel selettore. Succede solo col mouse, quindi su un telefono non si vede; il pulsante
  «chiudi» era sceso a 1,66:1 (oc:8757)
- Header e footer sono identici a sardegnasentieri.it, salvo le differenze concordate nel wireframe di
  oc:8783 (elenco nella knowledge 8757): un ritocco si confronta con la produzione e con quel
  wireframe, non con il prototipo «Canvas Fase 2», e ogni altra differenza va concordata col cliente
  (oc:8757)
- Su desktop la riga compatta che resta in alto scorrendo è del child (`header-compatto.js`), non lo
  sticky di Impreza: accendere `sticky` nelle opzioni dell'header riserverebbe in cima lo spazio
  calcolato dalle altezze delle opzioni, non quello vero, e il contenuto salterebbe. Una voce del menu
  principale più lunga va rimisurata da 1025px: deve stare su una riga accanto al logo (oc:8757)
- L'header è sticky fino a 1024px (finestra alta almeno 480px, non sui dispositivi con lo schermo fra
  576 e 1024px in orizzontale, come sul sito attuale) solo perché `.l-canvas` ha `overflow: clip` e il
  blocco dello scorrimento a menu aperto sta sul body: un `overflow: hidden` su `.l-canvas` o su
  `<html>` ferma lo sticky, e aprire il menu dopo uno scorrimento riporta la pagina in cima (oc:8757)
- Per avere le misure del sito attuale il child batte regole di Impreza che non si vedono dal
  pannello: `--hwrapper-gap` scritto in linea sul gruppo «Seguici su» del footer (si batte col margine
  del testo), `background: none !important` sul pulsante di ricerca (fondo e lente stanno sull'icona),
  layout verticale responsive dei menu aggiuntivi
  (`responsive_width="0px"` nello shortcode del footer). Toccando quegli elementi si controlla il
  risultato nel browser, non solo nel pannello (oc:8757)
- Nelle Theme Options le famiglie dei font sono scritte con la virgola (`"Montserrat", sans-serif`)
  perché Impreza non le scarichi da Google: i font sono nel child. Non sono fra le scelte del pannello,
  e salvare la tipografia dalle Theme Options può sostituirle; «Store Google Fonts locally» resta
  spento, se no l'apply segnala sempre una differenza (oc:8757)
- Le Theme Options di Impreza non si salvano a mano (WP-CLI, `usof_save_options()`) con l'array letto da
  `get_option( 'usof_options_Impreza' )`: contiene una copia vecchia di `site_icon`, e Impreza la riscrive nell'icona del
  sito (`usof_after_save`); su UAT è andata a 0. Si cambia `config/impreza.json` e si lancia `applica`, che la toglie
  (`WPF_IMPREZA_COPIE`); un ritocco a mano toglie prima `site_icon` dall'array (oc:9152)
- Un salvataggio agganciato a `save_post_*` che legge `$_POST` controlla `forestas_is_submitted_post()`: pubblicando un
  originale WPML salva anche la traduzione nello stesso invio, e senza controllo i campi italiani finiscono
  sull'inglese. Un campo nuovo di un contenuto va anche in `wpml-config.xml` del child (tradotto o copiato), e un tipo
  nuovo in `content_deletion` di `config/wpml.json` (oc:9152)
- L'apply automatico vale solo nei 3 giorni dopo l'installazione (`WPF_APPLY_FINESTRA`) e aspetta,
  senza consumare tentativi, che tema e plugin di `config/versioni.json` siano installati: dopo, un
  sito cambiato dal pannello non viene più sovrascritto senza anteprima (oc:8717)
- Export, apply e ritratto girano come l'utente `WP_ADMIN_USER` del `.env` (`--user`): se
  quell'utente si rinomina o si cancella dal pannello, falliscono finché il `.env` non lo segue (oc:8717)
- L'apply automatico si ferma se `config/versioni.json` ha una versione di Impreza o di un plugin
  diversa da quella del sito, anche solo minore («9.4» contro «9.5»): dopo un aggiornamento degli
  zip va rifatto l'export, o si applica a mano guardando le differenze (oc:8717)
- `root_page` di WPML non sta in `config/` (è un id di pagina): su un sito ricreato si reimposta a
  mano. L'immagine Docker si chiama `wm-wordpress-<APP_NAME>`: un altro shard sulla stessa macchina
  non la sovrascrive (oc:8717)
- `init-wordpress.sh` assegna a `www-data` tutti i file di WordPress tranne il child montato: un
  `chown` sulla cartella montata cambierebbe il proprietario dei file del repo sull'host (oc:8717)
- `git diff config/` prima di ogni commit: l'export toglie i segreti per nome e si ferma sui valori
  con la forma di una chiave nota, ma un segreto con un nome insolito e una forma qualsiasi sfugge,
  in un repo pubblico (oc:8717)
- WPML si configura solo con le sue API (`CatalogueSyncRunner`, `SaveLanguages` con `presetCode`,
  `save_settings`): su un sito nuovo, senza sincronizzare il catalogo, l'API risponde
  `missing_preset` (oc:8717)
- I filtri per lingua di WPML si accendono solo con il primo passo del wizard completato
  (`existing_content_language_verified`): l'apply lo completa, così il locale si comporta come UAT.
  Con i filtri attivi, da WP-CLI la lingua corrente è quella predefinita: `get_terms()` non vede i
  menu (e i termini) tradotti e `get_term()` ne converte l'id in quello dell'originale. Il codice
  degli script che legge o scrive menu tradotti va dentro `wpf_wpml_tutte_le_lingue()`; nel child si
  confrontano i menu nella lingua predefinita (oc:8757)
- Da WP-CLI WPML non toglie la riga di traduzione di un post cancellato (lo fa solo dal pannello o
  dal sito) e converte il link di una traduzione in quello della lingua predefinita: negli script di
  `docker/scripts/config/` si cancella con `wpf_wpml_cancella_post` e si prende il link con
  `wpf_link_relativo` (oc:8717)
- Dopo un aggiornamento di Impreza o WPML dal pannello di UAT: `bin/wordpress-config.sh zip`, poi
  zip in locale e nella cartella condivisa (README), e un controllo delle funzioni interne che export
  e apply usano (`docs/knowledge/inizializzazione-wordpress.md`, «Dipendenze») (oc:8717)
- In `bin/` e negli script con `set -o pipefail`, niente `… | head` o `echo … | grep -q` per
  decidere: il SIGPIPE fa fallire la pipeline anche quando il testo c'è (oc:8717)
- `wp option get WPLANG` fallisce su un'installazione appena fatta: la lingua attiva si legge con
  `wp language core list --status=active` (oc:8711)
- Le pagine con `_wpf_pagina`, news, eventi e «da sapere» con `_drupal_nid` e le tipologie dei «da
  sapere» con `_drupal_chiave` le scrive solo `bin/wordpress-config.sh pagine`. Per le pagine `esporta` e
  `applica` le saltano (gli altri non sono in `config/` e non li toccano proprio); con `DRUPAL_SYNC=on`
  una modifica fatta dal pannello (testo, immagine, date, termini…) si perde alla sincronizzazione
  successiva. I campi di ogni tipo sono nelle pagine di conoscenza 8759 e 8760 (oc:8758, oc:8759, oc:8760)
- Il testo di una pagina sincronizzata si mostra senza `the_content` finché coincide con l'impronta
  `_wpf_testo_drupal`: un filtro aggiunto a `the_content` non cambia quelle pagine, e passa solo dopo
  una modifica fatta in WordPress (oc:8758)
- `DRUPAL_DB_USER` e `DRUPAL_DB_PASSWORD` non hanno valori predefiniti (repo pubblico): senza nel
  `.env` il comando `pagine` si ferma; su un server nuovo vanno aggiunte prima del primo giro, poi
  `scripts/wordpress-up.sh` di `forestas`, perché il container legge il `.env` solo all'avvio (oc:8758).
  Vale anche per `WP_API_TOKEN` degli enti: senza container ricreato il sito resta sull'ultima copia degli enti, o
  in 503 se una copia non c'è mai stata (oc:8990)
- Le traduzioni inglesi nostre (`config/traduzioni/en/`) portano l'impronta del testo italiano da cui
  sono state fatte (`sorgente`): se Drupal cambia l'italiano il log dà un AVVISO con l'impronta nuova,
  e la traduzione va rifatta prima di aggiornare `sorgente`; se Drupal aggiunge la sua traduzione,
  vince quella (oc:8758)
- Il cron usa `bin/wordpress-config.sh allinea`, con la riga versionata in `cron/allinea.crontab`
  (lì anche lo stato dell'installazione, da aggiornare quando la si installa o la si toglie). Applica
  da solo solo le differenze dei menu: un rilascio di `config/` (header, footer, Theme Options…) va
  applicato a mano con `applica --conferma`, altrimenti ogni giro chiude con `STATO non allineato` (oc:8758).
  Lo stesso per le righe `default:` dei contenuti di default su un sito installato prima di oc:8990 (oc:8990)
- La sincronizzazione non va lanciata durante il reload giornaliero della copia Drupal su UAT (alle
  10:00, crontab di `root`, circa un quarto d'ora: il 20/10 è finito alle 10:14): il controllo di integrità la ferma senza scrivere, ma il giro
  va perso; il cron va messo lontano da quell'ora (`docs/howto/cron-sincronizzazione-pagine.md`) (oc:8758)
- Una scheda figlia della pagina News o Da sapere aggiunta o rinominata dal pannello dà 404 finché non
  gira `pagine --conferma` o `wp rewrite flush`: le regole di rewrite (`inc/news.php`) si rigenerano solo
  quando cambia l'elenco delle schede o `FORESTAS_REGOLE_VERSIONE` (giro di `pagine`, riga `REGOLE`, o il
  pannello): chi cambia le regole del child alza quella costante (`inc/news.php`). Per la stessa precedenza una
  news o un «da sapere» con lo slug di una scheda (`/news/eventi/`, `/da-sapere/faq/`) prende «-2»
  (`forestas_free_slug()`, oc:9212), e lo script lo segnala con un AVVISO. Il perché sta in
  `docs/knowledge/8759-import-delle-news-da-drupal.md` (oc:8759, oc:8760)
- Il redirect dei vecchi indirizzi Drupal (`inc/pagine-statiche.php`) resta a priorità 9: a 10 lo
  precede `redirect_canonical` e un alias con la punteggiatura finale finisce in 404 (knowledge 8760) (oc:8760)
- Il valore che `forestas_dettaglio_nid()` (`themes/forestas-child/inc/dettaglio.php`) restituisce al filtro
  `wmwp_detail_source` è l'identità con cui `wp-package` ricorda a chi appartiene ogni indirizzo dei dettagli (storico
  dei percorsi): cambiarne valore o forma (per esempio `4076` → `nid-4076`, o un altro campo) rende orfane le righe
  dello storico, i 301 delle rinomine diventano 404 e gli omonimi possono scambiarsi l'indirizzo. Si cambia solo con
  un passaggio che converta lo storico (oc:8983)
- La copia degli enti (`forestas_entes_copy`) non si sostituisce con una che ha meno della metà degli enti o dei
  collegamenti ente-traccia (succede su UAT durante l'import dopo il reset): un calo vero si accetta da solo dopo 3
  ore. Per accettarlo subito: `wp option delete forestas_entes_copy`, poi `wp cron event run forestas_entes_refresh`;
  senza il secondo passo, fino al rinnovo successivo spariscono i link agli enti dai dettagli e la prima visita a
  `/enti/` aspetta il rinnovo (503 se fallisce). Il log lo dice a ogni rinnovo scartato (oc:8990)
- Passando il WordPress locale dallo shard locale (mu-plugin non versionato `wpf-shard-locale.php`, tracce con il nid)
  al dev, il plugin scarta il nuovo indice dei dettagli perché la chiave della fonte «crolla»: i dettagli dei percorsi
  danno 404 e i sentieri gestiti degli enti spariscono. Va cancellata la cache dell'indice e ricostruita:
  `wp transient delete wmwp_detail_index`, `wp option delete wmwp_detail_index_last wmwp_detail_index_rebuilt_at`,
  poi `wp eval 'wmwp_detail_index( true );'`. Nel verso opposto non serve (knowledge 8990) (oc:8990)
- Il plugin legge gli indirizzi vecchi di un percorso una volta sola (`wmwp_detail_legacy_done`), i POI a ogni giro:
  una modifica di `forestas_detail_legacy_paths()` (`inc/redirect-drupal.php`) o un dato nuovo dello shard per i
  percorsi, come `url_en`, non arriva ai percorsi già passati finché su ogni sito non si cancella quell'opzione. I passi
  sono nella knowledge 9018, «Indirizzi Drupal dei dettagli» (oc:9105)
- Lo stile dei filtri sta in due posti di `themes/forestas-child/style.css`, `.wmwp-facet*` e `.forestas-filtri*`:
  cambiandone uno solo i filtri del sito tornano diversi (knowledge 9000, «Stile dei filtri») (oc:9000)
- Le opzioni «numeri» e «ordine» dei filtri, ancora nel meta di alcune pagine, non si leggono: numeri, ordine, più voci
  insieme e campo di ricerca sono uguali negli elenchi di news, eventi, «da sapere» ed enti, e si cambiano solo in
  `inc/griglie.php` (knowledge 8760) (oc:9214)
- Le voci dei filtri di quegli elenchi sono bottoni, e l'indirizzo lo compone `assets/js/filtri.js`: un link con più filtri riapre
  ai bot tutte le combinazioni, che il 26 e il 27/12/2026 hanno fermato il sito (knowledge 9239) (oc:9239). Un filtro nuovo va in
  `FORESTAS_FILTER_FIELDS` e in `FORESTAS_FILTER_PARAMS` (`inc/griglie.php`), da cui nasce `robots.txt`, e a mano nel codice di WAI
  in Impreza, altrimenti gonfia le statistiche (oc:9232)
- Rinominando lo slug del menu principale (`main-menu*`) la breadcrumb dei dettagli torna al titolo della pagina
  d'elenco invece della voce del menu: oggi coincidono, ma un titolo diverso (da Drupal o da `config/pagine.json`)
  comparirebbe nella breadcrumb (knowledge 8969) (oc:9000)
- `forestas_search_layer_for_route_type()` (`inc/search.php`) usa la copia delle tracce del plugin quando c'è: un test che
  vuole provare la corrispondenza scaricata cancella e ripristina `WMWP_TRACKS_COPY_OPTION`, come `tests/search-facets.php`
  e `tests/dettaglio.php`, altrimenti prova la copia del sito (oc:9003)
- Titolo e sottotitolo di una pagina con nid li riscrive `bin/wordpress-config.sh pagine` da Drupal a ogni giro: un testo
  concordato diverso va in `titolo` o `sottotitolo` per lingua di `config/pagine.json` (es. `da-vedere` → «Punti di interesse», `itinerari` →
  «Itinerari»), non nel pannello
  (oc:9003)
- Una faccetta del child con la chiave `layer` diventa `f_layer`: `layer` è il parametro fisso di tutte le aree degli
  overlay (`WMWP_APP_AREA_PARAM` del plugin), letto anche dalla rotta dei POI. Gli id delle aree sono quelli dei layer
  dello shard e cambiano fra ambienti («Area F» è il layer 7 sul dev e 12 su UAT): un link con `?layer=` vale solo dove
  nasce (knowledge 9018) (oc:9018)
- Un nome, un'opzione o un ordine sbagliato nei filtri o nei dettagli si corregge nello shard, non nel child: i valori
  ancora scritti nel child sono i ripieghi dichiarati della knowledge 9018 (oc:9018)
- Un dato del child che si rinnova con la configurazione si aggancia a `wmwp_data_config_refreshed` del plugin: dalla
  0.12.0 l'azione parte dalla pagina che riceve un `config.json` nuovo, e il vecchio evento WP-Cron del `config.json`
  non c'è più (oc:9128). La cache di un dato legato a un intervallo dura almeno due giri
  (`forestas_entes_stale_after()`), altrimenti con un intervallo lungo scade prima del rinnovo; la durata di riserva
  della mappa route-type → layer (`forestas_search_layers_ttl()`) segue l'intervallo della copia delle tracce, perché
  il `config.json` un intervallo non ce l'ha più (oc:9076, oc:9128)
- Tacche e colori di accatastamento e percorribilità vengono dal numero in fondo all'identifier
  (`forestas_status_value()`), non dalla posizione nel registro; un identifier dello shard che non è nella scala di
  `inc/statuses.php` (un altro formato, o un valore oltre il 6 e il 5) dà «0 su 5 · nome» nel dettaglio e un'etichetta
  senza colore nella ricerca: la scala si allinea nello stesso rilascio dello shard (oc:9076)
- Un test del child che tocca option o transient veri (copia del `config.json`, overlay, cache route-type → layer) li
  ripristina anche se si interrompe con un errore, con `set_exception_handler`: con un errore fatale WordPress chiude il
  processo prima delle funzioni di shutdown, e il sito locale resta sui dati di prova. Esempio nel blocco iniziale di
  `themes/forestas-child/tests/search-facets.php` (oc:9018)
- Un test PHP nuovo (child, `docker/scripts/config/tests/`, wp-package) copia il blocco iniziale di un test esistente:
  senza `WMWP_LOCAL_TESTS=1` esce con «FAIL: test non lanciato…» senza toccare le option vere. Sui server i test del
  child e della configurazione ci sono (montati dal repo), quindi il blocco è l'unica difesa; la variabile la imposta
  solo `compose.local.yml` ([inizializzazione WordPress](docs/knowledge/inizializzazione-wordpress.md)) (oc:9128)
- I codici di voci e gruppi degli accordion (`v…`, `g…`) non si rigenerano e non diventano chiavi numeriche: WPML lega
  ogni traduzione alla chiave, e un codice cambiato fa sparire la voce dalla pagina inglese e rompe i link `#voce-…`
  (oc:9197)
- Una foto della libreria in un riquadro che la taglia si stampa con `forestas_framed_image()`, non con
  `wp_get_attachment_image()`: con quella la scelta della redazione si perde senza errori. Il riquadro vuole `overflow: clip`,
  un formato nuovo va in `forestas_framing_formats()` e un posto nuovo in cui si usano le foto in
  `forestas_framing_usage()`, altrimenti la finestra non lo segna «In uso». Una card disegnata dal plugin porta invece
  `image.framing`, come `forestas_search_card()` (oc:9215)
- Autore e Credits restano `show_in_modal => false` in `attachment_fields_to_edit`, e nella finestra dei media si salvano con
  `save-attachment`: spostando quei campi fuori dal loro modulo, Impreza toglie la categoria media alla foto (oc:9215)
- Pulsante del taglio e ordine dei campi della foto si appoggiano al markup di WordPress (`Attachment.Details` e
  `[data-setting]` nelle finestre dei media, `.attachment-alt-text` e `.compat-attachment-fields` nella pagina della foto): se
  cambia spariscono senza errori. Dopo un aggiornamento di WordPress o di Impreza si apre una foto dalla libreria, dalla sua
  pagina e da «Imposta immagine in evidenza» e si controlla (oc:9215)
- Un campo nuovo nei riquadri di news, eventi, «Da sapere», pagine, slide o Home va anche in `forestas_revision_fields()`
  (la Home in `forestas_home_revision_fields()`), altrimenti «Ripristina» non lo riporta e la pagina delle revisioni non lo
  mostra. Non usare `revisions_enabled`: ripristinando una versione vecchia WordPress cancellerebbe il campo (oc:9212)
- Un campo nuovo che contiene una foto o un documento va anche in `forestas_media_usage_map()` (`inc/media-usage.php`), altrimenti un
  redattore può cancellare dalla libreria un file che il sito usa (oc:9212)
- Un dato su chi lavora nel pannello (nome, id, email, chi ha salvato) non va mai in un campo del contenuto: l'export copia i campi
  della Home in `config/`, in questo repo pubblico. Va in una tabella, come `inc/content-activity.php`, e
  `docker/scripts/config/tests/activity-export.php` deve restare verde (oc:9264)
- Nel pannello `get_locale()` è la lingua del sito, non di chi lo usa (`determine_locale()`), e `get_permalink()` di un contenuto inglese
  dà l'indirizzo italiano se il pannello è in italiano (`forestas_dashboard_public_link()`) (oc:9264)
- Un template di pagina senza `[forestas_pagina_testo]` né `[us_post_content]` toglie ai redattori l'editor di quella pagina, e a
  tutti «Allegati e galleria»: `forestas_page_is_automatic()` la considera una pagina che si compone da sola (oc:9212)
- Un campo nuovo nel pannello si prova fino al sito: se i visitatori non lo vedono mai si nasconde a chi non è amministratore
  (`inc/editor-boxes.php`), se si vede solo in certi punti lo si scrive sotto il campo (oc:9212)
- Un modulo nuovo in una pagina nostra del pannello prende la classe `FORESTAS_PANEL_FORM_CLASS` e la sua pagina va in
  `inc/unsaved-changes.php`, altrimenti chi esce senza salvare non riceve l'avviso. Niente `beforeunload` propri: uno script con
  regole sue usa `forestasUnsavedChanges.addPart()` (oc:9212)
- La webapp nell'iframe della «Mappa interattiva» cambia con il dispositivo, non con la larghezza: ai telefoni il server manda
  un'altra build, con i comandi in altri posti. Ciò che sta sopra la mappa si prova con il profilo del dispositivo (per esempio
  quelli di Playwright) e con la webapp di produzione: su dev e UAT un telefono viene mandato a `1.mobile.webmapp.it`
  (28/12/2026) (oc:9233)
- La barra dei dispositivi di Chrome su un Mac disegna la «Mappa interattiva» a due terzi con i telefoni a densità 3 (iPhone 14 Pro
  Max): è un difetto della simulazione con gli iframe di un altro dominio, non del sito. Usare un telefono a densità 2, come
  iPhone SE, e ricaricare (oc:9233)

## Conoscenza

| Argomento | Cosa copre | Pagina |
|---|---|---|
| Inizializzazione di WordPress | perché lo script lavora a passi, perché il core non sta nell'immagine, cosa succede senza GitHub o senza Impreza | [docs/knowledge/inizializzazione-wordpress.md](docs/knowledge/inizializzazione-wordpress.md) |
| Header e footer del sito | identici al sito attuale, oggetti di Impreza scritti in codice e copiati per lingua, shortcode e font del child, menu mobile, riga compatta su desktop, loghi del footer, pagina «Footer e social» del pannello (link dei loghi, sei social), icone social, accessibilità | [docs/knowledge/8757-header-e-footer-di-wordpress-forestas-secondo-il-mockup.md](docs/knowledge/8757-header-e-footer-di-wordpress-forestas-secondo-il-mockup.md) |
| Pagine editoriali da Drupal | perimetro, sincronizzazione dalla copia Drupal, media, link, traduzioni nostre, template e shortcode del child, pagine senza template; il cron in [docs/howto/cron-sincronizzazione-pagine.md](docs/howto/cron-sincronizzazione-pagine.md) | [docs/knowledge/8758-import-delle-pagine-editoriali-da-drupal-e-ricostruzione-con-impreza-di-quelle-fatte-con-il-layout-builder.md](docs/knowledge/8758-import-delle-pagine-editoriali-da-drupal-e-ricostruzione-con-impreza-di-quelle-fatte-con-il-layout-builder.md) |
| News da Drupal | news come post della categoria News, termini con `_drupal_chiave`, pagina News a schede, tag e categorie come link all'elenco filtrato, quale categoria mostra una news e le due «News» (oc:9212), termini nuovi con il nome inglese obbligatorio, 12 per pagina ovunque (oc:9214), editor e protezioni sulla copia, riquadri e comandi dell'editor nascosti, contenuti protetti da password, traduzioni della redazione con WPML, commenti, Portfolio e Testimonianze spenti (oc:9152) | [docs/knowledge/8759-import-delle-news-da-drupal.md](docs/knowledge/8759-import-delle-news-da-drupal.md) |
| Eventi e «da sapere» da Drupal | ciclo di import comune ai tipi con un nodo, eventi e «da sapere» come tipi propri, tipologie e loro pagine, archivio «Tutti i Da sapere», «In evidenza» e numero di voci delle schede (oc:9214), filtri e campo di ricerca uguali negli elenchi di news, eventi, «da sapere» ed enti, vecchi indirizzi, template e editor | [docs/knowledge/8760-import-degli-eventi-e-dei-da-sapere-da-drupal.md](docs/knowledge/8760-import-degli-eventi-e-dei-da-sapere-da-drupal.md) |
| Pagine di dettaglio di percorsi e POI | template del child sopra il plugin, tavole e Drupal come riferimento, chiave stabile (nid di Drupal, anche a Drupal spento), indirizzi stabili e storico dei percorsi del plugin, mappa interattiva per ambiente e fascia per i pulsanti di accessibilità e cookie sotto la mappa espansa (oc:9233), icone dal set dello shard, attività e avvertenze con l'icona di Nova (oc:9237; per cambiarle [docs/howto/cambiare-le-icone-di-attivita-e-avvertenze.md](docs/howto/cambiare-le-icone-di-attivita-e-avvertenze.md)), allegati con il formato del file, collegamenti dal campo `related_url` (oc:9163), link «[modifica]» nella breadcrumb verso il form di Nova, messa in opera | [docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md](docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md) |
| Enti sul sito | copia del JSON degli enti con token e WP-Cron (intervallo e «Aggiorna ora» dal pannello «Aggiornamento dei dati dello shard» del plugin), ultima copia buona e plausibilità, elenco con filtro e campo di ricerca, dettaglio come Drupal, «Sentieri gestiti» con ricerca e «Elenco \| Mappa» e la regola sul nome dell'ente (oc:9263), tab della ricerca, link da percorsi e POI; la messa in opera in [docs/howto/messa-in-opera-degli-enti.md](docs/howto/messa-in-opera-degli-enti.md) | [docs/knowledge/8990-enti-sul-sito-wordpress-elenco-enti-dettaglio-enti-slug-e-ricerca-dallapi-di-oc8965.md](docs/knowledge/8990-enti-sul-sito-wordpress-elenco-enti-dettaglio-enti-slug-e-ricerca-dallapi-di-oc8965.md) |
| Percorribilità, avvisi e filtri | scale di accatastamento e percorribilità per valore-indicatore con colori a fasce e legenda dai nomi dello shard (oc:9076), fascia della percorribilità e avviso nel dettaglio, pagina `/avvisi`, filtri della ricerca e delle liste dei post con «Filtri attivi», icona del sito | [docs/knowledge/9000-sito-wordpress-percorribilita-e-avvisi-dei-sentieri-dai-dati-dello-shard.md](docs/knowledge/9000-sito-wordpress-percorribilita-e-avvisi-dei-sentieri-dai-dati-dello-shard.md) |
| Filtri e dettagli dai dati dello shard | filtri dal `config.json` come le app, parametri in inglese e `layer` per le aree, vecchi link della ricerca di Drupal, tipo «altro», colori delle linee dal layer, indirizzi Drupal dei dettagli nello storico, pulsante «Stampa», ripieghi dichiarati | [docs/knowledge/9018-sito-wordpress-filtri-e-dettagli-dai-dati-dello-shard.md](docs/knowledge/9018-sito-wordpress-filtri-e-dettagli-dai-dati-dello-shard.md) |
| Aggiornamento dei dati dello shard | ogni quanto il sito rinnova percorsi ed enti (da 1 minuto, oc:9135), «Aggiorna ora», e configurazione, overlay, icone e dettagli letti dalla pagina con una richiesta condizionale (oc:9128): pagina del plugin `wp-package/docs/knowledge/9076-aggiornamento-dei-dati-dello-shard.md`; lato sito gli enti (knowledge 8990, «Il rinnovo») e la mappa route-type → layer legata all'intervallo della copia delle tracce (knowledge 9018) | [wp-package README, «Aggiornamento dei dati dello shard»](https://github.com/webmappsrl/wp-package#aggiornamento-dei-dati-dello-shard) |
| Home del sito | shortcode nella pagina Home e nella sua traduzione, riquadro «Contenuti della home» (testi per lingua, scelte comuni nella Home italiana, campi immagine con anteprima e misura minima, POI in evidenza), catasto e catalogo dai box `horizontal_scroll` della `HOME` (Nova), slide da Drupal e dal pannello (limiti di titolo e testo, aiuti, campi obbligatori, ordine dalla lista, oc:9201), sezioni dal plugin con la loro soglia di versione, accessibilità verificata | [docs/knowledge/9005-home-del-sito-wordpress.md](docs/knowledge/9005-home-del-sito-wordpress.md) |
| Pagine d'elenco | griglie di Sentieri, Itinerari, Cammini e Punti di interesse dal plugin, layer dal route-type sulla copia delle tracce, faccette e slider, selettore «Elenco \| Mappa» (anche nelle aree e negli enti; per i punti di interesse si accende dalla source `pois` di `inc/search.php`), testo con il link alla ricerca sotto i percorsi, categorie di Drupal come faccette, titolo «Punti di interesse», prova in locale con i dati di UAT; la messa in opera in [docs/howto/messa-in-opera-delle-pagine-d-elenco.md](docs/howto/messa-in-opera-delle-pagine-d-elenco.md) | [docs/knowledge/9003-pagine-sentieri-itinerari-cammini-e-punti-di-interesse.md](docs/knowledge/9003-pagine-sentieri-itinerari-cammini-e-punti-di-interesse.md) |
| Pagine delle carte | `/carte` come la sezione «Aree territoriali» della home, riga pagina ↔ overlay scritta dal child, pagina `/carte/<area>` con testata, descrizione e griglia dell'area, formattazione del catasto nella descrizione e nel riquadro di 4 righe, colori tolti (oc:9257), aree senza percorsi, indirizzi `/carte/<slug>` di Drupal, foto sfocata su UAT fino a oc:9105; la messa in opera in [docs/howto/messa-in-opera-delle-carte.md](docs/howto/messa-in-opera-delle-carte.md) | [docs/knowledge/9120-pagine-delle-carte.md](docs/knowledge/9120-pagine-delle-carte.md) |
| Accordion dei contenuti | riquadro con gruppi e voci su news, eventi, «Da sapere» e pagine di testo, traduzioni legate al codice della voce, ricerca, link diretto a una voce, fisarmonica comune con roadbook e gruppi dei dati | [docs/knowledge/9197-accordion-dei-contenuti.md](docs/knowledge/9197-accordion-dei-contenuti.md) |
| Parte da vedere delle foto | scelta di punto e ingrandimento nei dettagli di una foto della libreria, cinque formati, dove si salva e dove vale, campi della foto riordinati, perché un punto e non il rettangolo di Drupal, cosa non tocca (foto dello shard, file originale) | [docs/knowledge/9215-immagini-del-sito-scegliere-quale-parte-tenere-in-ogni-formato.md](docs/knowledge/9215-immagini-del-sito-scegliere-quale-parte-tenere-in-ogni-formato.md) |
| Filtri degli elenchi e bot | perché le voci dei filtri di news, eventi, «Da sapere», attività ed enti sono bottoni, chi compone l'indirizzo, nomi nuovi e 410 agli indirizzi vecchi con più valori, regole delle macchine fuori dal repo, strade scartate | [docs/knowledge/9239-filtri-degli-elenchi-e-bot.md](docs/knowledge/9239-filtri-degli-elenchi-e-bot.md) |
| Statistiche del sito | conteggio delle visite con Web Analytics Italia dal codice di Impreza, fuori dal repo e solo in produzione; riquadro della bacheca con i widget di WAI, sotto la ricerca dei contenuti, `WAI_SITE_ID` e `WAI_STATS_BOX` nel `.env`, perché si vede solo su www, liste filtrate escluse dal conteggio e da `robots.txt` per i bot (`FORESTAS_FILTER_PARAMS`), dicembre 2026 non affidabile | [docs/knowledge/9232-statistiche-del-sito-con-web-analytics-italia.md](docs/knowledge/9232-statistiche-del-sito-con-web-analytics-italia.md) |
| Cache delle pagine | perché è nostra e sta in `wp-package`, cosa fa rifare una pagina (redazione, Nova, rilascio, durata massima scelta nel riquadro, mezzanotte), i parametri e i dati che dichiara il child (`inc/page-cache.php`), gli avvisi riletti appena cambiano, parametri lasciati al calcolo, cosa serve sul server; l'esito di ogni visita nel registro di Apache; accendere, controllare, contare le visite dalla copia, spegnere e aggiungere un filtro in [docs/howto/cache-delle-pagine.md](docs/howto/cache-delle-pagine.md) | [docs/knowledge/9252-cache-delle-pagine.md](docs/knowledge/9252-cache-delle-pagine.md) |
| Pannello per i redattori | bacheca con «Cerca nei contenuti» e «Ultime attività» (chi ha salvato, nota, programmati, limite di 50 righe; oc:9264), tasti dell'editor e testo guida, nota della revisione, versioni con foto, date e allegati e cosa «Ripristina» non cambia, errori di chi scrive e avvisi su ciò che i visitatori non vedono, avviso unico sulle modifiche non salvate, filtro «Traduzione inglese», «Traduci in inglese» nella barra, ogni Editor traduttore in WPML, cosa un redattore non può togliere dal sito (pagine, moduli, categoria News, file in uso) o cambiare (indirizzo e lingua di categorie e tag, nomi doppi) e cosa non vede (riquadro «Lingua», Robots, avvisi, campi senza effetto, la seconda «News»), dove si vedono foto e riassunto, editor delle slide, «Anteprima» dei contenuti pubblicati, regola anti-PHP nell'immagine | [docs/knowledge/9212-pannello-wordpress-per-i-redattori.md](docs/knowledge/9212-pannello-wordpress-per-i-redattori.md) |

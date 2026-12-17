# wp-forestas

WordPress dello shard Forestas: sostituisce la parte editoriale (news, post) del sito Drupal di
Sardegna Sentieri e riceve i percorsi dallo shard tramite il plugin
[`wp-package`](https://github.com/webmappsrl/wp-package) (ricerca unica, oc:8952), che dal
oc:8952 sostituisce [`wp-geohub`](https://github.com/webmappsrl/wp-geohub).

Il repo è un **submodule di [`forestas`](https://github.com/webmappsrl/forestas)**: i servizi di
`compose.yml` sono inclusi dai compose dello shard e partono con lui. Da solo serve solo per
provarlo.

> Il repo è **pubblico**: nessun valore reale nei file tracciati. La configurazione sta in `.env`,
> escluso da git.

## Cosa contiene

| Percorso | Cosa |
|---|---|
| `compose.yml` | servizi `wordpress` (PHP 8.3 + Apache) e `mariadb` (11.4), volumi `wordpress-<APP_NAME>` e `mariadb-<APP_NAME>` |
| `docker/configs/php/` | immagine con le estensioni di WordPress e WP-CLI; `wordpress.ini` con i limiti di PHP e gli errori nei log, mai in pagina; `wp-hardening.conf` con il blocco dei file PHP caricati e di `xmlrpc.php` (oc:9212) |
| `docker/scripts/init-wordpress.sh` | a ogni avvio porta WordPress allo stato atteso, un passo alla volta |
| `docker/themes/` | qui va messo `impreza.zip` (escluso da git) |
| `docker/plugins/` | zip dei plugin commerciali (esclusi da git); l'elenco è in `commerciali.txt`, versionato |
| `config/` | configurazione versionata del sito: Theme Options, header, footer, Home, menu, WPML |
| `docker/scripts/config/` | esporta, applica, sincronizzazione di pagine e news da Drupal (`pagine.php`, `contenuti-lib.php` comune, `pagine-lib.php`, `news-lib.php`, `drupal.php`, `link.php`, `media.php`), ritratto e licenza Impreza, eseguiti con `wp eval-file`; montati dal compose (non copiati nell'immagine). `costanti.php` contiene i nomi e i percorsi che legge l'init |
| `bin/wordpress-config.sh` | comando sull'host per esporta, applica, pagine, allinea, ritratto e zip |
| `cron/allinea.crontab` | riga del crontab per `allinea`, con lo stato dell'installazione sul server (non installata da nessuno script) |
| `backup/` | backup creati da `applica --conferma` (esclusi da git) |
| `themes/forestas-child/` | child theme di Impreza, montato in `wp-content/themes/forestas-child` |
| `docker/uat/` | virtual host di riferimento per l'Apache dell'host di UAT |
| `docker/dev/` | virtual host di riferimento per l'Apache dell'host di dev (oc:8947) |

## Avvio dentro forestas

1. In `forestas`: `git submodule update --init --recursive`.
2. `cp wp-forestas/.env-example wp-forestas/.env` e compila i valori.
3. Copia gli zip commerciali, che non stanno in git: `impreza.zip` in `docker/themes/`, quelli dei
   plugin elencati in `docker/plugins/commerciali.txt` in `docker/plugins/` (con un nome qualsiasi:
   lo slug si legge dalla cartella dentro lo zip). La copia di
   riferimento, insieme al `.env` con le chiavi, sta nella cartella condivisa del team
   (`Siti Webmapp/Wordpress/Forestas/`): se il server si perde, sono le uniche cose che il repo non
   può ricreare.
4. Avvia lo shard come al solito, oppure solo WordPress con `scripts/wordpress-up.sh` di `forestas`.
5. Il sito risponde su `WP_URL`; il pannello su `WP_URL/wp-admin` con `WP_ADMIN_USER` e
   `WP_ADMIN_PASSWORD`.

## Avvio da solo, per provarlo

```bash
cp .env-example .env
APP_NAME=prova docker compose up -d --build
docker compose logs -f wordpress          # attendi «WordPress pronto»
APP_NAME=prova docker compose down -v     # per buttare via tutto
```

## Cosa fa l'inizializzazione

A ogni avvio del container `init-wordpress.sh` controlla, nell'ordine: variabili presenti,
database raggiungibile, core, `wp-config.php` e costanti d'ambiente, installazione, `.htaccess` dei
permalink, lingua `it_IT`, plugin `wp-package` (a un commit fisso), tema Impreza, UpSolution Core,
plugin commerciali, child theme `forestas-child`, licenza Impreza, configurazione di `config/`,
proprietario dei file. Esegue solo i passi che mancano e non cancella mai contenuti né
configurazione di un'installazione esistente. Su un sito esistente agisce solo così: allinea alle
voci del `.env` le costanti di `wp-config.php` (`DISALLOW_FILE_MODS`, site key di WPML) e la licenza
di Impreza, crea `.htaccess` se manca, toglie il blocco lasciato da un apply interrotto, riattiva
UpSolution Core se è spento (wp-package e i plugin commerciali solo se la loro attivazione automatica
era fallita: spenti dal pannello restano spenti) e installa ciò che manca.

- Se MariaDB non risponde entro un minuto, o rifiuta utente e password del `.env`, l'init si ferma e il
  container riparte: proseguire farebbe scambiare un sito esistente per uno da installare.
- I passi che vanno in rete (wp-package, licenza di Impreza, apply automatico) hanno un tempo massimo:
  Apache parte solo alla fine dell'inizializzazione, e un servizio lento non deve tenere giù il sito.
- WP-CLI è a una versione fissa (`WP_CLI_VERSION` nel Dockerfile), come wp-package (`WP_PACKAGE_REF`).

`init-wordpress.sh` sta nell'immagine: dopo una sua modifica va ricostruita (`scripts/wordpress-up.sh`
di `forestas`). Gli script PHP della configurazione invece sono montati dal repo e valgono subito; l'init
legge nomi e percorsi da `costanti.php`, e se quel file non si carica (un errore arrivato con un pull)
WordPress parte lo stesso, con un AVVISO, senza `.htaccess`, licenza e apply.

- Le **chiavi di sicurezza** le genera WP-CLI in `wp-config.php`, che sta nel volume: non vanno nel
  `.env`.
- I valori del `.env` (URL, utente amministratore) contano **solo alla prima installazione**: per
  cambiarli dopo si usa il pannello o WP-CLI.
- `wp-package` si scarica dal repo pubblico a un commit fisso (`WP_PACKAGE_REF` in
  `init-wordpress.sh`, da aggiornare a mano) nella cartella `wp-content/plugins/wp-package`, e il commit
  scaricato resta scritto in `.wpf-ref`: quando `WP_PACKAGE_REF` cambia, il riavvio dopo
  `scripts/wordpress-up.sh` lo riscarica, anche su un sito che non si azzera. Finché il repo GitHub non
  esiste `WP_PACKAGE_REF` è vuoto e i log dicono «AVVISO: wp-package non ancora pubblicato»; se
  GitHub non risponde il sito parte lo stesso e il plugin arriva al riavvio successivo. Senza plugin la
  pagina `/cerca-nel-sito` mostra un campo di ricerca semplice verso `?s=`.
- Shard e app id della ricerca vengono da `WP_PACKAGE_SHARD` e `WP_PACKAGE_APP_ID` del `.env` (dev:
  `forestasdev` e 1): l'init li scrive nelle opzioni del plugin solo se sono vuote, poi valgono le
  impostazioni del pannello (Impostazioni → WP Package).
- **In locale, per sviluppare il plugin:** `WP_PACKAGE_DIR` nel `.env` con il percorso del clone di
  `wp-package`. `compose.local.yml`, incluso solo da `local.compose.yml` di forestas, lo monta in sola
  lettura in `/opt/wp-forestas/wp-package-dev`, e l'init collega la cartella del plugin con un link
  simbolico: ogni modifica nel clone vale subito. Il compose dei server non ha questo mount. Lo stesso file imposta
  `WMWP_LOCAL_TESTS=1`: i test PHP partono solo con questa variabile, quindi mai sui server (oc:9128).
- **Impreza** è un tema commerciale: lo zip si scarica dall'account Webmapp su ThemeForest e non va
  mai committato. Se lo zip manca il sito usa il tema di default; se lo aggiungi dopo, si installa
  al riavvio successivo. La **licenza** si riattiva da sola all'avvio con `IMPREZA_LICENSE_SECRET`
  del `.env` (vedi sotto, licenze e chiavi); il segreto si ottiene la prima volta attivando il tema dal
  pannello, in Impreza → Attivazione, e si legge poi dall'opzione `us_license_secret`.
- Il **child theme** `forestas-child` è codice del repo, in `themes/forestas-child/`: il compose lo
  monta dentro WordPress, quindi una modifica nel repo è subito visibile sul sito. Lo script lo
  attiva solo se Impreza è installato e il tema attivo è Impreza o un tema di default: un tema
  scelto a mano dal pannello non viene sostituito. Come ci si lavora:
  [Lavorare sul child theme](#lavorare-sul-child-theme).
- Lo slug di un plugin si prende dalla cartella contenuta nel suo zip in `docker/plugins/`, non dal
  nome del file. Un plugin già installato non si reinstalla; se è spento lo si segnala nei log senza
  riattivarlo, perché può essere stato disattivato apposta. UpSolution Core invece si riattiva sempre:
  senza, Impreza non ha Theme Options.
- **Licenze e chiavi** stanno nel `.env` (`WPML_SITE_KEY`, `IMPREZA_LICENSE_SECRET`,
  `IMPREZA_MAINTENANCE_KEY`) e si applicano **solo se `WP_URL` non è `localhost` o `127.0.0.1`**
  (le costanti in `wp-config.php` si tolgono quando il `.env` non le chiede più): un
  WordPress locale non deve registrarsi presso WPML e UpSolution con l'identità di UAT. In locale
  Impreza e WPML funzionano lo stesso, senza aggiornamenti e servizi cloud. WPML si registra con la
  costante `OTGS_INSTALLER_SITE_KEY_WPML`; Impreza ripete la chiamata di attivazione che fa il tema
  e salva ciò che risponde UpSolution.
- Con una licenza Impreza di **sviluppo** il tema tiene sempre accesa la **modalità manutenzione**
  (su UAT la pagina di manutenzione è la Home): in produzione serve un'attivazione come sito di
  produzione.
- Con `WP_AMBIENTE=produzione` lo script scrive `DISALLOW_FILE_MODS`: in produzione core, temi e
  plugin non si modificano dal pannello.
- Tutti i file di WordPress, core compreso, appartengono a `www-data`: se il core restasse di root,
  WordPress chiederebbe le credenziali FTP per installare plugin e temi dal pannello.

## Lavorare sul child theme

La cartella `themes/forestas-child/` del repo e `wp-content/themes/forestas-child` dentro WordPress
sono la stessa cartella: ogni file modificato, aggiunto o creato lì, sottocartelle comprese, compare
in `git status` di questo repo.

- **Si lavora solo in locale**, poi commit, push, aggiornamento del puntatore in `forestas` e pull
  sul server. Una modifica fatta dal pannello di UAT finisce nel checkout del repo sul server, fuori
  da git, e il pull successivo può andare in conflitto.
- **Anche ciò che scrive WordPress finisce nel repo**: l'editor dei temi, Child Theme Configurator o
  una funzione di Impreza che salva file nel tema attivo scrivono nella cartella del repo. Prima del
  commit controlla `git status` per non includere file generati.
- **CSS e PHP della grafica** vanno nei file del child: sono già nel repo e arrivano su UAT con il pull,
  senza passare dall'export di `config/`, che riguarda solo ciò che sta nel database.
- **Le immagini della grafica** (logo, icone, sfondi del tema) vanno dentro la cartella del child e si
  richiamano dal CSS o dal PHP. Ciò che si carica dalla Libreria media va in `wp-content/uploads`,
  che sta nel volume e non nel repo.
- **Restano fuori dal repo** contenuti e uploads. Theme Options, header, footer, Home, menu e WPML
  non stanno nel child ma in `config/`: vedi [Configurazione versionata](#configurazione-versionata).
- A ogni modifica del CSS, del JavaScript o delle immagini del child alza la `Version`
  nell'intestazione di `style.css` (1.0.1 per un ritocco, 1.1.0 per una sezione nuova): finisce
  nell'URL dei file (`style.css?ver=1.0.1`, e così script e immagini caricati dal child) e i browser
  scaricano quelli nuovi. Impreza userebbe la propria versione: è `functions.php` del child a
  sostituirla.

## Configurazione versionata

Theme Options di Impreza, header e footer, Home, menu (con le traduzioni WPML), lingue e impostazioni
di WPML, titolo, permalink, fuso orario e home statica stanno in `config/`, così un sito ricreato da zero torna
identico. Restano fuori contenuti editoriali, contenuti di esempio e uploads.

```bash
bin/wordpress-config.sh esporta                     # dal sito a config/
bin/wordpress-config.sh applica                      # cosa cambierebbe, senza scrivere
bin/wordpress-config.sh applica --conferma           # backup in backup/<data-ora>/, poi applica config/
bin/wordpress-config.sh applica --da DIR --conferma  # applica un'altra cartella (per esempio un backup)
bin/wordpress-config.sh applica --pagine --conferma  # aggiorna anche le pagine già presenti, come la Home
bin/wordpress-config.sh ritratto                   # stato del sito, da confrontare prima e dopo un reset
bin/wordpress-config.sh zip                        # zip di Impreza e dei plugin commerciali installati
```

Il comando trova da solo il container che monta il child da questa cartella; se ce n'è più di uno,
`WPF_CONTAINER=<nome>`.

- **La configurazione si fa in locale**, come il codice del child: cambi dal pannello di
  `localhost`, `esporta`, controlli `git diff config/`, commit, push, puntatore del submodule in
  `forestas`, pull su UAT, poi `applica` (che mostra le differenze) e `applica --conferma`. Se qualcosa si
  cambia comunque dal pannello di UAT, l'export lì va fatto fuori dal repo
  (`esporta --in /tmp/config`) e portato in locale: altrimenti il successivo `applica --conferma` riporta
  header, footer, menu e Theme Options a quelli del repo e la modifica si perde (resta solo nel backup
  dell'apply).
- **Nessun segreto nei file**: le opzioni con `key`, `secret`, `token`, `password` o `pass` fra le
  parole del nome (anche in camelCase, come `consumerSecret`, o in forme attaccate come `apikey`,
  `licensekey`) diventano `@segreto` e l'export le elenca; «api» da sola non basta, perché `apiUrl` è
  un'impostazione; quelle che servono vanno nel `.env` (oggi `IMPREZA_MAINTENANCE_KEY`). In più l'export si
  ferma senza scrivere nulla se un valore ha la forma di una chiave nota (Google, Stripe, GitHub,
  AWS, Slack, chiave privata), sotto qualsiasi nome e anche dentro il contenuto di un post. Prima del
  commit, `git diff config/` resta l'ultimo controllo: il repo è pubblico.
- Nei file l'URL del sito è `@url_sito` (`@url_sito_json` dentro il JSON del builder,
  `@url_sito_urlenc` dove è codificato dentro un link) e i riferimenti
  ai post sono `@chiave:<nome>`: header, footer, Home e menu si riconoscono dal metadato
  `_wp_forestas_chiave`, non da titolo o slug, quindi rinominarli dal pannello non crea duplicati.
- **L'icona del sito** (quella della scheda del browser, come la favicon di sardegnasentieri.it) è un file in
  `config/media/icona-sito.png`, indicato in `config/sito.json` con `"site_icon": "@file:media/icona-sito.png"`:
  l'apply ne crea l'allegato con le misure dell'icona di WordPress e lo ritrova ai giri dopo dal percorso e
  dall'impronta del file (`_wp_forestas_file`, `_wp_forestas_md5`); un file cambiato diventa un allegato nuovo. Per
  cambiarla si sostituisce il file (quadrato, almeno 512×512) e si applica, oppure si carica dal pannello in locale e
  si esporta: l'export scrive il file in `config/media/`. La
  copia che Impreza tiene nelle sue Theme Options (`site_icon`) non sta in `impreza.json` (oc:9000).
- **Il codice personalizzato delle Theme Options di Impreza** (scheda Custom Code: `custom_html_head`,
  `custom_html_body`, `custom_html`) è di ogni sito, come la verifica di Google Search Console della produzione: non sta
  in `impreza.json`, e l'apply lascia il valore del sito anche da un `impreza.json` vecchio che lo ha ancora
  (`WPF_IMPREZA_SITE_ONLY` in `docker/scripts/config/comune.php`). Il ritratto ne mostra una riga per campo (impronta
  md5, o «vuoto»), fuori dall'impronta delle Theme Options: un reset che lo perde si vede nel confronto. Il Custom CSS
  della stessa scheda (`custom_css`) invece resta in `impreza.json`, e l'apply lo sovrascrive come ogni altra opzione
  (oc:9152).
- **Cosa finisce in `config/`**: tutti gli header, i Page Block, i Content Template e i Grid Layout di
  Impreza, **anche in bozza** (una prova va cancellata o cestinata prima dell'export); le pagine a cui
  puntano le Theme Options e le impostazioni del sito, come la Home; tutti i menu con le loro
  traduzioni e le impostazioni di Impreza sulle singole voci (mega menu, voce come pulsante); le
  traduzioni dei testi delle opzioni fatte con String Translation (per esempio il messaggio dei
  cookie di Impreza in inglese). Le altre pagine e gli articoli sono contenuti, non configurazione.
- **Le pagine esportate sono anche contenuto della redazione** (la Home): l'apply le crea se mancano,
  ma se esistono già non le aggiorna, e lo dice; si aggiornano solo con `applica --pagine`. Header,
  Page Block e gli altri post del builder si aggiornano sempre.
- Una **voce di menu verso una pagina non esportata** (una pagina normale come «Chi siamo») si salva
  con tipo e percorso della pagina: l'apply la ritrova sul sito di destinazione, nella lingua del
  menu, e la voce resta un collegamento alla pagina. Se lì la pagina non c'è (per esempio un
  contenuto non ancora importato) la voce diventa un link al suo indirizzo, con un avviso, e un apply
  successivo la ricollega quando la pagina esiste.
- **Menu tradotti**: le voci di un menu tradotto con WPML (Menu Sync) restano collegate alle voci
  dell'originale; quando l'apply ricrea le voci dell'originale, ricollega anche quelle tradotte. Il
  selettore di lingua aggiunto a un menu non è una voce vera e non finisce in `config/`.
- **«Duplica» di Impreza** copia anche la chiave stabile: l'export assegna alla copia una chiave sua e
  lo segnala; l'originale tiene la sua.
- Restano fuori da `config/` anche lo stato dei plugin: i segni di migrazione di WPML e la modalità
  manutenzione di Impreza, che su UAT accende la licenza di sviluppo. Restano fuori anche i metadati
  che UpSolution Core e WPML ricavano da sé salvando un post (stili degli elementi del builder,
  filtri, allegati usati): l'apply salva il post e li ricalcolano loro.
- **Le immagini della Libreria media non stanno in `config/`**: l'export segnala le Theme Options di
  tipo immagine che puntano a un allegato (icona del sito, sfondi…), le immagini in evidenza e i post
  del builder che usano immagini; l'apply per le Theme Options tiene il valore del sito di
  destinazione. L'immagine va
  caricata dal pannello, oppure messa nel child (vedi «Lavorare sul child theme»). Lo stesso vale
  per un'immagine di sfondo di un mega menu.
- **Il titolo del sito è quello di `config/sito.json`**: `WP_TITLE` del `.env` vale solo
  all'installazione, poi l'apply lo sostituisce con `blogname` del repo.
- `config/versioni.json` registra le versioni di Impreza, UpSolution Core e dei plugin commerciali
  da cui è stato fatto l'export; l'apply avvisa se il sito ne ha altre. L'apply automatico di un sito
  appena installato, che nessuno guarda, con una versione diversa, anche solo minore (Impreza 9.4
  contro 9.5), non applica: si guardano le differenze e si lancia a mano. Se manca Impreza o un plugin
  dell'elenco aspetta che arrivi lo zip, entro i 3 giorni dall'installazione in cui vale.
- Il backup di `applica --conferma` è un export in sola lettura in `backup/<data-ora>/`, senza segreti;
  si rimette con `applica --da backup/<data-ora> --conferma`. Impreza conserva anche un suo backup delle
  Theme Options, ripristinabile dal pannello. Un apply che riesce solo in parte termina con errore e
  dice quali passi mancano.
- Due apply sullo stesso sito non partono insieme (per esempio quello automatico dell'avvio e uno
  lanciato a mano): il secondo si ferma e va rilanciato.
- Se l'apply cambia i permalink scrive anche `.htaccess`, come il pannello.
- Per aggiungere un plugin commerciale: il suo slug in `docker/plugins/commerciali.txt`, lo zip
  nella stessa cartella (con un nome qualsiasi; `zip` lo crea come `<slug>.zip`). L'init lo installa,
  `zip` lo rigenera e il ritratto ne mostra la versione.
- **Aggiornamenti di Impreza e WPML**: dal pannello di UAT, dove ci sono le licenze. Subito dopo, su
  UAT, `bin/wordpress-config.sh zip` rigenera gli zip nelle cartelle escluse da git; copiali in locale
  e nella cartella condivisa. Altrimenti un sito ricreato tornerebbe alle versioni vecchie.
  Poi la prova: su un WordPress usa e getta (`APP_NAME=prova`, «Avvio da solo») con gli zip nuovi,
  `esporta` e subito dopo `applica`, che deve dare «nessuna differenza»; altrimenti export o apply vanno
  adeguati alla nuova versione (le funzioni da controllare sono in
  `docs/knowledge/inizializzazione-wordpress.md`, «Dipendenze»). Infine `esporta` in locale per
  aggiornare `config/versioni.json`: l'apply automatico non applica un `config/` di un'altra versione.
- L'apply riscrive dei post esportati anche stato, riassunto e ordine: un header messo in bozza dal
  pannello torna come nel repo. `sito.json` può contenere solo le impostazioni che l'export scrive.
- Con «salva i Google Fonts in locale» attivo nelle Theme Options, l'apply scarica i font sul sito:
  Impreza lo fa da sé solo aprendo la pagina delle Theme Options. Se non ci riesce (per esempio senza
  rete verso Google) lo dice, la configurazione resta applicata e a ogni avvio l'init ricorda di
  rilanciare l'apply, che riprova solo i font; il ritratto mostra se sono aggiornati. Oggi l'opzione è
  spenta: il sito non usa Google Fonts, i font sono nel child (oc:8757, `CLAUDE.md`, «Trappole»).
- `root_page` di WPML (una pagina come radice del sito) non sta in `config/`: è un id di pagina.
  L'export avvisa se è impostata; su un altro sito si reimposta da WPML → Lingue.

## Pagine statiche da Drupal

Le pagine della struttura del sito (quelle dei menu: Sentieri, Itinerari, Cammini, Punti di
interesse, Da sapere, News, Mappa interattiva, Contatti, FAQ, App, Note legali, Privacy, Crediti,
Dichiarazione di accessibilità) si creano e si tengono allineate alla copia SQL del database Drupal
con un comando (oc:8758). L'elenco è `config/pagine.json`; la grafica sta nei template di Impreza
di `config/post.json` («Pagina con testata», «Pagina di testo», «Pagina mappa», e per le news «Pagina a
schede» e «Pagina d'elenco») e negli shortcode di `themes/forestas-child/inc/pagine-statiche.php`. Nell'editor
il riquadro «Allegati e galleria» (`inc/pagine-statiche-admin.php`) gestisce allegati e galleria; sulle
news si chiama «Allegati, collegamenti e galleria», e «In evidenza» (se la news compare nella pagina
News) ha un riquadro suo in cima alla colonna laterale.

Le pagine che Drupal ha solo in italiano hanno in inglese la nostra traduzione, in
`config/traduzioni/en/<chiave>.json` (titolo, sottotitolo, impronta del testo italiano tradotto) e
`<chiave>.html` (testo, con la stessa struttura HTML dell'originale). Si usa finché Drupal non ha una sua
traduzione; quando il testo italiano su Drupal cambia, il log scrive un AVVISO: la traduzione va rifatta
e la sua impronta aggiornata con quella che l'avviso riporta.

```bash
bin/wordpress-config.sh pagine                          # anteprima: cosa cambierebbe, nulla scritto
bin/wordpress-config.sh pagine --conferma               # scrive
bin/wordpress-config.sh pagine --contenuti-mancanti --conferma   # ritenta solo ciò che non è riuscito
```

- **Scrive solo con `DRUPAL_SYNC=on`** nel `wp-forestas/.env`; con `off` (il default) l'anteprima
  funziona ma esce con codice 1, così un cron si accorge che non scriverebbe, e `--conferma` si ferma
  subito con un `ERRORE`, senza anteprima. Al passaggio in produzione va messo a `off`: da lì la fonte è WordPress.
- **Drupal vince sempre:** a ogni esecuzione le pagine riprendono i dati di Drupal. Una pagina
  spubblicata su Drupal va in bozza e torna pubblicata, con lo stesso indirizzo, se su Drupal torna.
- **Dove legge Drupal:** per default `mysql-sardegnasentieri-dump:3306`, il container della copia
  sulla stessa macchina (UAT, produzione). Utente e password dell'utente in sola lettura della copia
  vanno sempre nel `.env` (`DRUPAL_DB_USER`, `DRUPAL_DB_PASSWORD`): non hanno default, perché il repo è
  pubblico e la copia contiene dati personali; senza, la sincronizzazione si ferma. In locale, col
  tunnel verso la copia di UAT aperto sulla 3307 del Mac (`forestas/docs/howto/copia-database-drupal.md`),
  anche `DRUPAL_DB_HOST=host.docker.internal` e `DRUPAL_DB_PORT=3307`.
- **Log:** ogni esecuzione scrive `log/pagine-<data-ora>.log` (escluso da git; si tengono gli ultimi
  60) con una riga per evento: `PAGINA`, `NEWS`, `TERMINE`, `MEDIA`, `LINK`, `MENU`, `MANCANTE`, `REGOLE`, `AVVISO`,
  `ERRORE`, `RIASSUNTO`. A schermo compaiono le righe che chiedono un intervento (`ERRORE`, `MANCANTE`, `MENU`,
  ogni `AVVISO`, gli avvisi ed errori di WordPress), il riassunto e i conteggi.
- **Ciò che non riesce** (un'immagine che non si scarica, un template assente…) resta in un elenco
  sul sito, con causa e date, e `--contenuti-mancanti` ritenta solo quegli elementi. Il comando esce
  con codice 1 se manca qualcosa che non si sistema da sé (pagina, traduzione, template), anche in
  anteprima se manca un template (`AVVISO … non riuscirebbe`: l'anteprima non scrive, e una pagina o
  una traduzione che non si salvano si scoprono solo al `--conferma`); se mancano solo media, che si ritentano al giro
  dopo, esce con 0 e un avviso. Un errore di PHP o di WP-CLI (un fatal, un `WP_ADMIN_USER` che non c'è)
  esce anche lui con 1, ma il giro non arriva al `RIASSUNTO` né a un `ERRORE`: allora il comando mostra
  la riga `Fatal error` del log (o le sue ultime righe). Dopo un errore il comando non aggiunge
  suggerimenti suoi (cosa fare lo dice, quando si sa, il messaggio dell'`ERRORE`: `--accetta-bozze`,
  togliere una voce da `config/pagine.json`, scrivere una traduzione),
  salvo come accendere la sincronizzazione quando è spenta ed è l'unico problema; per un template
  assente suggerisce `applica --conferma`.
- **Si ferma senza scrivere** se la copia Drupal non è integra (tabelle mancanti o vuote, un nodo del
  perimetro assente) o se più di 2 pagine andrebbero in bozza nello stesso giro (una pagina conta una
  volta sola, in qualunque numero di lingue): è il segno di una
  copia in ricarica (su UAT ogni giorno alle 10:00). Se le spubblicazioni su Drupal sono vere,
  `pagine --accetta-bozze --conferma` le accetta, una volta.
- **Controlli a ogni giro completo:** il riassunto dice la data dell'ultima modifica nella copia Drupal (non
  quello di `--contenuti-mancanti` quando non c'è nulla da ritentare), e un
  AVVISO la segnala oltre 30 giorni (il dump potrebbe non arrivare più); un AVVISO segnala le pagine
  sincronizzate che `config/pagine.json` non elenca più (voce tolta o chiave rinominata: la chiave
  non si rinomina). Un link verso una pagina del perimetro che resta in bozza resta verso Drupal, «in
  attesa», invece di un link che darebbe 404; in una pagina inglese, se in bozza è solo la versione
  inglese, il link ripiega su quella italiana, come per i contenuti senza traduzione.
- **Ricreare tutto dal reset** (installazione, pagine, menu, verifiche, problemi noti):
  [docs/howto/ricreare-wordpress-da-zero.md](docs/howto/ricreare-wordpress-da-zero.md).
- **Cron sul server:** `bin/wordpress-config.sh allinea`, un comando solo che da un sito appena
  ricreato o già in uso porta allo stato di riferimento (pagine e news dalla copia Drupal, menu collegati
  alle pagine, verifica finale) e chiude con `STATO allineato` o `STATO non allineato: <motivo>`. Applica da
  solo solo le differenze dei menu: un `config/` diverso dal sito si applica a mano. La riga da mettere
  nel crontab è in [cron/allinea.crontab](cron/allinea.crontab); procedura in
  [docs/howto/cron-sincronizzazione-pagine.md](docs/howto/cron-sincronizzazione-pagine.md).
- I link dei testi verso `www.sardegnasentieri.it` diventano link relativi al contenuto WordPress con
  lo stesso nodo Drupal (`_drupal_nid`, `_drupal_langcode`); quelli verso contenuti non ancora
  importati restano verso Drupal («in attesa» nel log) e si sistemano da soli quando arrivano. Quelli
  verso pagine di Drupal che non sono contenuti sono segnati «verso Drupal» e non si sistemano da soli:
  serve una regola in `docker/scripts/config/link.php`, se un redirect non li copre. Il form
  `/form/segnalazione` delle pagine App resta così: dal cambio di dominio lo porta alla pagina
  Segnalazioni il 301 del child (oc:9135), e fino ad allora apre il form di Drupal. Lo stesso vale per
  `/form/valutazione-sentiero` e la pagina «Valuta la tua esperienza» (oc:9179).

### News

Lo stesso comando sincronizza anche le news di Drupal, dopo le pagine (oc:8759): diventano post con la
categoria «News» e le tipologie come sottocategorie, all'indirizzo `/news/<titolo>/` come su Drupal.
La pagina News è a schede (News, la pagina stessa, e Attività e comunicazioni) e le pagine d'elenco sono
`/attivita-e-comunicazioni/` e `/tutte-le-news/`, tutte in `config/pagine.json`; la grafica è in
`themes/forestas-child/inc/news.php` e nei template «Pagina a schede», «Pagina d'elenco» e «News» di
`config/post.json`. Il log ha in più le righe `NEWS`, `TERMINE` e `REGOLE` (regole degli indirizzi
rigenerate quando cambiano le schede).

- **Si ferma senza scrivere le news** (le pagine sì) se più di 5 news andrebbero in bozza nello stesso
  giro, o se nella copia ci sono più di 5 news pubblicate in meno che in WordPress: è il segno di una
  copia caricata a metà. Se su Drupal sono state spubblicate o cancellate davvero:
  `pagine --accetta-bozze --conferma`. Una news che non c'è più su Drupal va in bozza, mai cancellata.
- **File dei media:** pagine e news li scaricano da `https://www.sardegnasentieri.it/sites/default/files/`;
  `DRUPAL_FILES_URL` nel `.env` cambia l'indirizzo, per esempio verso una copia della cartella dei file
  quando Drupal verrà spento.
- Scelte e vincoli: [docs/knowledge/8759-import-delle-news-da-drupal.md](docs/knowledge/8759-import-delle-news-da-drupal.md).

## Messa in opera su UAT

1. Copia sull'host gli zip in `docker/themes/` e `docker/plugins/` e aggiungi al `wp-forestas/.env`
   `WPML_SITE_KEY`, `IMPREZA_LICENSE_SECRET` e, se serve, `IMPREZA_MAINTENANCE_KEY`.
2. Aggiornamento abituale di `forestas`, poi `scripts/wordpress-up.sh` sull'host.
3. Disattiva Child Theme Configurator: il child ora arriva dal repo.
4. `bin/wordpress-config.sh applica` per vedere le differenze, poi `applica --conferma` se sono quelle
   attese. Su un sito che esisteva prima di `config/` l'init non applica nulla da solo, e header,
   footer e Home già presenti vengono **ricollegati** («senza chiave → ricollegato»), non duplicati.
   In quella prima anteprima possono comparire anche «voci diverse» nel menu, perché le voci puntano
   a post non ancora ricollegati, e qualche avviso «riferimento non risolto»: con `--conferma` i post
   si ricollegano prima, e un riferimento che resta senza post lascia il valore del sito.
5. Pagine statiche e news da Drupal: aggiungi al `wp-forestas/.env` `DRUPAL_DB_USER`, `DRUPAL_DB_PASSWORD`
   (l'utente in sola lettura della copia) e `DRUPAL_SYNC=on`, poi `scripts/wordpress-up.sh`, perché il
   container legge il `.env` solo all'avvio. `DRUPAL_FILES_URL` resta vuoto finché Drupal è acceso (i
   file si scaricano dal sito pubblico). `bin/wordpress-config.sh pagine` per l'anteprima, poi
   `pagine --conferma`, lontano dal reload della copia delle 10:00: il primo giro con le news dura una
   ventina di minuti, perché scarica circa 300 file. Va dopo `applica --conferma`, che
   scrive i template di Impreza delle pagine: senza, le pagine restano fra i mancanti. Poi un altro
   `applica --conferma`: le voci di menu verso pagine che al primo apply non c'erano sono rimaste link
   per indirizzo, e solo un apply le collega alle pagine.

## Indicizzazione

All'installazione è attiva l'opzione «Scoraggia i motori di ricerca dall'indicizzare questo sito».
**Al lancio in produzione va tolta** da Impostazioni → Lettura: lo script non la reimposta più,
perché l'installazione c'è già.

## Comandi utili

```bash
docker exec -it wordpress-<APP_NAME> wp --allow-root --path=/var/www/html <comando>
docker logs wordpress-<APP_NAME>    # anche avvisi ed errori PHP: in pagina non compaiono
```

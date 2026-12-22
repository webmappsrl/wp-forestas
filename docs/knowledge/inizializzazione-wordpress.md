# Inizializzazione di WordPress

## Come funziona oggi

L'entrypoint del container lancia `docker/scripts/init-wordpress.sh` prima di Apache, a ogni
avvio. Cosa controlla e in che ordine è descritto nel [README](../../README.md#cosa-fa-linizializzazione);
qui conta come si comporta e perché.

- **Ogni passo controlla prima di agire** e fa solo ciò che manca: un riavvio non tocca
  un'installazione esistente, e un pezzo mancante (uno zip di Impreza aggiunto dopo, un plugin non
  scaricato) viene rimesso al riavvio successivo.
- **Il core non sta nell'immagine:** lo scarica WP-CLI nel volume `wordpress-<APP_NAME>`, che
  contiene l'intera cartella di WordPress (core, `wp-config.php`, plugin, temi, lingue, uploads).
  Ricostruire l'immagine o ricreare il container non perde nulla.
- **Errori PHP nei log, non in pagina** (oc:8757): `docker/configs/php/wordpress.ini` spegne
  `display_errors` e manda gli errori su stderr, quindi in `docker logs wordpress-<APP_NAME>`. Senza,
  PHP li mostrava ai visitatori con i percorsi del server e non li registrava; una pagina bianca o
  incompleta si indaga dai log. `wordpress.ini` sta nell'immagine: una sua modifica vale dopo
  `scripts/wordpress-up.sh` di `forestas`.
- **GitHub non raggiungibile:** il sito parte lo stesso con un avviso nei log; `wp-package` si
  scarica al riavvio successivo, e intanto `/cerca-nel-sito` mostra un campo di ricerca semplice verso
  `?s=` (oc:8952).
- **Zip di Impreza assente:** avviso nei log, tema di default. Il tema si riconosce dallo slug della
  cartella (`impreza`, senza distinzione di maiuscole). Uno zip la cui cartella radice non è
  `Impreza/` non si installa: il child, che dichiara `Template: Impreza`, resterebbe senza padre.
- **Passi aggiunti con oc:8717 non bloccanti:** plugin commerciali, licenze e configurazione
  scrivono un avviso se falliscono e il sito parte comunque. Licenze e plugin si ritentano a ogni
  riavvio; l'apply automatico solo su un sito installato dall'init, al massimo 3 volte e solo nei 3
  giorni dopo l'installazione.
- **Contenuti di default di WordPress nel cestino** (oc:8990): `bin/wordpress-config.sh applica`, e quindi anche
  l'apply automatico dei primi 3 giorni, ha il passo «4. Contenuti di default di WordPress nel cestino»
  (`docker/scripts/config/default-content.php`).
  - Con `wp_trash_post()` ci vanno il post 1 «Ciao mondo!», la pagina 2 «Pagina di esempio» e la bozza 3 «Privacy
    Policy», a tre condizioni: hanno ancora lo slug di default, non sono già nel cestino e non sono mai stati modificati
    (`post_modified_gmt` uguale a `post_date_gmt`).
  - L'option `wp_page_for_privacy_policy` si azzera solo se punta alla pagina 3 e quella è la bozza di default.
  - L'anteprima mostra una riga `default: …` per ogni modifica; un secondo giro non fa nulla.
  - Il passo gira dentro `wpf_wpml_tutte_le_lingue()`, come quello dei menu.
- **Variabili mancanti:** lo script esce elencandole; Docker riavvia il container a intervalli
  crescenti finché il `.env` non c'è.
- **Dietro un proxy HTTPS** `wp-config.php` imposta `HTTPS=on` quando arriva
  `X-Forwarded-Proto: https`: senza, WordPress crede di essere in http e va in un ciclo di redirect.

Vincolo: `wp-package` si scarica dal repo pubblico a un commit fisso (`WP_PACKAGE_REF` in
`init-wordpress.sh`), che si aggiorna a mano; il commit scaricato resta in
`wp-content/plugins/wp-package/.wpf-ref`, e quando `WP_PACKAGE_REF` cambia il plugin si riscarica
anche su un sito già installato (oc:8952). Finché il repo GitHub non esiste il valore è vuoto e l'init
scrive solo un AVVISO. Shard e app id li scrive dal `.env` (`WP_PACKAGE_SHARD`, `WP_PACKAGE_APP_ID`)
solo se le opzioni del plugin sono vuote. In locale il clone di sviluppo, montato in sola lettura da
`compose.local.yml` (`WP_PACKAGE_DIR`), prende il posto del download con un link simbolico. Lo stesso file imposta
`WMWP_LOCAL_TESTS=1`, senza la quale i test PHP di plugin, child e configurazione non partono (oc:9128).

## Perché così

- **Passi indipendenti invece di un solo controllo «WordPress installato?»** (oc:8711): con un
  controllo unico, un pezzo perso o aggiunto dopo l'installazione non tornerebbe mai.
- **Contenuti di default nel cestino, non cancellati** (oc:8990):
  - `wpf_wpml_cancella_post` cancella per sempre (`wp_delete_post( $id, true )`); dal cestino un contenuto si recupera
    per 30 giorni (`EMPTY_TRASH_DAYS`), e la riga di traduzione di WPML resta finché il post esiste;
  - si toccano solo contenuti mai modificati, e l'option della privacy solo se punta alla bozza di default, perché una
    pagina 3 modificata può essere la privacy vera.
- **Chiavi di sicurezza generate da `wp config create`** (oc:8711): non passano da nessun `.env`,
  quindi niente caratteri speciali da proteggere e nulla da incollare.
- **Plugin scaricato come tarball nella sua cartella** (oc:8711, oc:8952): lo zip che GitHub genera per
  un branch crea una cartella con il nome del branch; l'archivio si estrae con `--strip-components=1` nella
  cartella `wp-package`.
- **Il commit scaricato scritto accanto al plugin** (oc:8952): con il solo controllo «c'è `index.php`?» un
  commit nuovo non sarebbe mai arrivato su un sito che non si azzera, come la produzione.
- **Clone di sviluppo fuori da `/var/www/html`, collegato con un link** (oc:8952): un mount sopra la
  cartella del plugin, con un valore predefinito vuoto nel compose dei server, avrebbe coperto il plugin
  scaricato; e `find` del passo dei permessi, senza `-L`, non entra nel link, quindi i file del clone
  sull'host non cambiano proprietario.
- **Child theme montato dal compose e non copiato dallo script** (oc:8717): una modifica nel repo è
  subito visibile sul sito, e il codice del child ha una sola copia.
- **`chown` su tutti i file di WordPress, core compreso** (oc:8717): WordPress confronta il
  proprietario del proprio codice (`wp-admin/includes/file.php`) con quello dei file creati da
  Apache; se sono diversi non scrive direttamente e chiede le credenziali FTP per installare plugin
  e temi dal pannello. La cartella montata del child resta esclusa (trappola nel `CLAUDE.md`).
- **Configurazione di `config/` applicata da sola solo su un sito appena installato, al massimo 3
  volte e nei 3 giorni dopo l'installazione** (oc:8717): un sito ricreato nasce configurato, ma un sito esistente (UAT alla prima messa in
  opera, la produzione) non viene mai riscritto senza anteprima, e un apply che non può riuscire, per
  esempio senza WPML, non riscrive la configurazione a ogni riavvio. Il segno
  `wp_forestas_config_applicata` si scrive solo a fine senza errori.
- **Stato dei plugin escluso da `config/`** (oc:8717): i segni di migrazione di WPML (`…_has_run`) e
  la modalità manutenzione di Impreza descrivono il sito da cui si esporta, non la configurazione.
  Versionati, un sito nuovo saltava migrazioni di WPML mai eseguite e nasceva in manutenzione.
- **Codice personalizzato di Impreza escluso da `config/`** (oc:9152): `custom_html_head`, `custom_html_body` e
  `custom_html` delle Theme Options contengono codice di un sito solo, come la verifica di Google Search Console della
  produzione. Export e apply li lasciano al sito (`WPF_IMPREZA_SITE_ONLY`), anche quando un `impreza.json` vecchio li
  ha ancora: versionati, il primo apply avrebbe tolto la verifica dalla produzione. Il ritratto ne mostra una riga per
  campo, con l'impronta md5 o «vuoto», fuori dall'impronta delle Theme Options: così un reset che lo perde si vede nel
  confronto. Il Custom CSS della stessa scheda di Impreza (`custom_css`) resta invece in `impreza.json`.
- **WPML configurato con le sue API** (oc:8717): la configurazione è sparsa fra opzioni e tabelle
  proprie, e l'endpoint della schermata «Lingue» crea le lingue con paese (`en-us`) come le crea il
  pannello. Su un WordPress nuovo il risultato è identico a UAT (prova dell'08/10 nelle note di
  oc:8717).
- **Licenze solo fuori da `localhost`** (oc:8717): un locale con la site key di WPML si registrerebbe
  su wpml.org e si collegherebbe ai servizi cloud con l'identità di UAT.
- **Aggiornamenti di Impreza e WPML dal pannello di UAT, poi `zip`** (oc:8717): le licenze sono
  attive solo lì, e in locale senza licenza il pannello non offre aggiornamenti.
- **Configurazione fatta in locale** (oc:8717): è lo stesso flusso del codice del child, con il repo
  come fonte di verità e UAT che la riceve.
- **Post e menu riconosciuti dal metadato `_wp_forestas_chiave` e non da titolo o slug** (oc:8717):
  gli id cambiano da un sito all'altro, nomi e slug si cambiano dal pannello e WPML modifica gli slug
  delle traduzioni. Il backup di `applica --conferma` è un export in sola lettura, per non assegnare
  chiavi fra l'anteprima e l'esecuzione.
- **Script di configurazione montati dal repo** (oc:8717): copiati solo nell'immagine, una loro
  modifica non valeva finché non si ricostruiva l'immagine, e su UAT `bin/` e `config/` nuovi potevano
  girare con script vecchi. `init-wordpress.sh` invece sta solo nell'immagine: una sua modifica vale
  dopo `scripts/wordpress-up.sh` di `forestas`, che la ricostruisce.
- **`.htaccess` scritto dall'init e dall'apply, non da WP-CLI** (oc:8717): `wp rewrite structure
  --hard` lo scrive solo se WP-CLI sa che `mod_rewrite` c'è, e da riga di comando non lo sa. Senza il
  file un sito ricreato risponde 404 su tutte le pagine tranne la home. Lo scrive
  `wpf_scrivi_htaccess()` con la funzione di WordPress che usa il pannello, dichiarando che
  `mod_rewrite` c'è (l'immagine lo abilita): l'init solo se il file manca, l'apply quando cambia i
  permalink. La funzione tocca solo la sezione «WordPress» del file.
- **Plugin a un commit fisso** (oc:8717 per wp-geohub, oc:8952 per wp-package): dal ramo `main` due
  siti ricreati in giorni diversi avevano codice diverso, contro l'obiettivo di un sito ricreabile.
- **Un apply alla volta, e l'automatico solo con le stesse versioni** (oc:8717): l'apply
  dell'avvio e uno lanciato dall'host nello stesso momento creerebbero post e menu doppi. All'avvio
  del container (passo 4c) si tolgono i blocchi presi prima dell'avvio, perché un apply gira dentro il
  container e muore con lui; quello di un apply lanciato durante l'avvio resta. Un `config/` di un
  Impreza o un WPML di versione diversa, anche solo minore (9.4 contro 9.5), può avere uno schema
  diverso, che l'apply automatico applicherebbe senza che nessuno guardi le differenze.
- **Nomi, percorsi ed elenco dei plugin commerciali solo in `costanti.php`** (oc:8717): bash e PHP non
  possono condividere codice, ma l'init li legge con `php -r` (`config_php`) e `bin/` con `php -r`
  dentro il container. Una copia in bash rinominata a metà avrebbe fatto ripartire l'apply automatico
  all'infinito, o mai. `costanti.php` è piccolo e senza dipendenze apposta; se non si carica l'init usa
  valori di riserva uguali al compose e WordPress parte: un errore in un file montato dal repo non deve
  tenere giù il sito. Gli script PHP non sono copiati nell'immagine: il mount del compose li avrebbe
  comunque nascosti, e una copia vecchia avrebbe potuto non coincidere con l'init.
- **Apply automatico solo nei giorni dopo l'installazione** (oc:8717): un apply riuscito in parte
  (per esempio senza WPML) ripartirebbe al riavvio successivo, anche settimane dopo, senza anteprima
  né backup, su un sito ormai cambiato dal pannello. Vale per 3 giorni (`WPF_APPLY_FINESTRA`); se
  mancano Impreza o un plugin di `config/versioni.json` aspetta senza consumare un tentativo.
- **Cosa riscrive l'apply** (oc:8717): dei post esportati riscrive titolo, slug, contenuto, ma anche
  stato (`post_status`), riassunto (`post_excerpt`) e ordine (`menu_order`); un header messo in bozza
  dal pannello torna come nel repo. Le pagine esistenti solo con `--pagine`.
- **Utente e proprietario dei file** (oc:8717): export, apply e ritratto girano come `WP_ADMIN_USER`
  (`--user`), che deve esistere; l'init e il suo apply girano come root e i file che scrivono
  (CSS di Impreza, font) passano a `www-data` al passo 9. Se l'init si ferma prima del passo 9,
  in `wp-content/uploads` possono restare file di root fino all'avvio successivo.
- **Google Fonts non scaricati: un avviso** (oc:8717): la configurazione resta applicata, l'init lo
  ricorda a ogni avvio e un nuovo apply riprova solo i font. Con un errore, un sito senza rete verso
  Google non sarebbe mai risultato configurato.
- **Database che non risponde: l'init si ferma** (oc:8717): proseguendo, `core is-installed` fallisce
  come su un sito vuoto e il passo 4 tratterebbe un sito esistente come nuovo, con l'apply automatico.
  Il controllo è una query vera con le credenziali del `.env`: `mariadb-admin ping` risponde sì anche
  con utente o password sbagliati.
- **Le pagine esistenti si aggiornano solo con `applica --pagine`** (oc:8717): la Home è in `config/`
  perché un sito ricreato deve averla, ma è anche contenuto della redazione; un apply fatto per un
  colore non deve riportarla alla versione del repo.
- **Voci di menu lette dal database, non da `wp_get_nav_menu_items()`** (oc:8717): da WP-CLI il suo
  filtro lascia a WPML aggiungere il selettore di lingua e togliere la «root page», che finirebbero
  in `config/` come voci vere o andrebbero perse.
- **WP-CLI a una versione fissa** (oc:8717): export e apply usano WP-CLI e sono provati con quella
  versione; prima l'immagine scaricava l'ultima.

## Dipendenze da codice interno di Impreza e WPML

Export e apply usano funzioni e classi che Impreza e WPML non documentano come API. Dopo un
aggiornamento dei due (README, «Aggiornamenti di Impreza e WPML») vanno controllati questi punti,
con un apply di prova su un WordPress usa e getta prima di quello su UAT:

- **Impreza / UpSolution Core:** `usof_save_options`, `usof_backup`, `us_get_option`,
  `us_config('theme-options')` (campi `upload`), `us_get_local_google_fonts_state`,
  `us_download_local_google_fonts`, il salvataggio dei metadati in `us_save_post`, l'handle
  `theme-style` del CSS del child (`functions.php`), `us_api` con `/envato_auth` e le opzioni
  `us_license_secret`, `us_license_activated`, `us_license_dev_activated`,
  `us_can_modify_favorite_sections` (`licenza-impreza.php` riproduce `us_check_and_activate_theme`,
  che legge `$_GET` e fa un redirect e quindi non si può richiamare).
- **WPML:** `\WPML\LanguageEditor\PageData`, `Endpoint\SaveLanguages`, `Presets\CatalogueSyncRunner`,
  `\WPML\FP\Right`, `wpml_collect`, `WPML_Package_Translation_Schema::run_update`,
  `WPML_Config::load_config_run`,
  `$sitepress->delete_element_translation` (vuole il trid come stringa), `$sitepress->save_settings`,
  `wpml_get_setup_instance()->finish_step1()` e l'impostazione `existing_content_language_verified`,
  `\WPML\Utils\AutoAdjustIds::runWithout` (oc:8757),
  `wpml_is_setup_complete`, `icl_add_string_translation` con `ICL_TM_COMPLETE`, i filtri e le azioni
  `wpml_element_language_details`, `wpml_set_element_language_details`, `wpml_object_id`,
  `wpml_switch_language`, le tabelle `icl_strings`/`icl_string_translations` lette da export e apply.
- **Child theme, header e footer** (oc:8757; dettaglio in
  [8757-header-e-footer-…](8757-header-e-footer-di-wordpress-forestas-secondo-il-mockup.md)): se
  questi punti cambiano, il pannello del menu mobile perde servizio, social o focus senza dare errori.
  - UpSolution Core: `us_get_page_area_id( 'header' )`; il formato del JSON dell'Header Builder
    (chiavi `tipo:n` in `data`, contenuto degli elementi `html` in `base64(rawurlencode())`,
    `el_class`, `custom_html_atts`); l'attributo `items` di `[us_socials]` in JSON `rawurlencode`; i
    filtri `us_fallback_atts_us_socials`, chiamato subito prima di stampare ogni elemento social, e
    `us_socials_item_title`; la tripla decodifica degli indirizzi dei link (`us_generate_link_atts()` e
    `us_implode_atts()`), da cui dipendono i social del sito (oc:9213, `tests/footer.php` la controlla); i
    meta `us_og_image`, `_us_page_block_ids` e `_us_posts_per_archive_page`, calcolati da us-core
    (`WPF_META_CALCOLATI`).
  - Impreza: la classe `US_Walker_Nav_Menu` (`Impreza/common/functions/menu.php`), che us-core
    istanzia per l'elemento menu e con cui il child riconosce il menu dell'header.
  - Markup e CSS di Impreza usati dal child: `.w-nav-control` con `aria-expanded` e lo `<span>` della
    scritta, `.w-nav-list.level_1`, `.m_layout_panel`, `.w-search-open`, `.l-subheader` (contenitore della
    riga del pulsante e selettore che batte l'hover di Impreza), la classe `no-touch`, il
    `<main id="page-content">`; in `Impreza/common/js/elements/menu.js` la chiusura con Esc e con
    Maiusc+Tab sulla prima voce, la chiusura al `touchend` fuori dal pannello (`closeOnClickOutside`,
    da cui dipende il tocco sul velo), il pannello non chiuso al passaggio al desktop e la classe
    `w-nav-open` su `<html>` a menu aperto.
  - Struttura e regole di Impreza che il CSS del child riprende o batte per avere le misure del sito
    attuale: `.header_hor`, `.l-header`, `.l-subheader.at_top`/`.at_middle`/`.at_bottom`,
    `.l-subheader-h`, `.l-subheader-cell` con i margini logici fra gli elementi, la variabile
    `--padding-inline` delle righe, `.w-nav.type_desktop` con `--menu-items-gap` e il `min-height`
    delle voci, `.w-nav-icon.style_custom_icon`, `.w-search.layout_simple.elm_in_header` e le sue
    regole sotto i 600px (`common/css/elements/search.css`), `.w-search-form-btn` con
    `background: none !important`, le classi `.w-socials-*` e l'SVG di X dentro `<i>` (icone social),
    `.w-hwrapper` con `--hwrapper-gap` in linea, `.w-menu.layout_hor` con `--main-gap` e
    `display: inline-flex`, `.l-canvas` con `overflow: hidden` (il child lo porta a `clip` per lo
    sticky), `.l-section`/`.l-section-h`/`.g-cols` del blocco riutilizzabile del footer, le variabili
    `--color-content-*` e `--color-subfooter-*` a cui rimandano le `--sase-*`. Se cambiano, header e
    footer si spostano di qualche pixel o perdono un effetto senza errori: dopo un aggiornamento di
    Impreza si ripete il confronto con il sito attuale (knowledge 8757).
  - Core di WordPress: `#wpadminbar`, il suo `position` che passa da `fixed` ad `absolute` sotto i
    600px, e `--wp-admin--admin-bar--height` con lo `scroll-padding-top` di `admin-bar.css`. Se
    cambiano, `limiteAlto()` di `menu-mobile.js` restituisce 0 senza errori e «chiudi» torna sotto la
    barra.

Una versione diversa (anche solo minore) ferma l'apply automatico; un apply a mano avvisa e mostra le
differenze prima di `--conferma`. Dopo ogni aggiornamento la prova è: su un WordPress usa e getta
(`APP_NAME=prova`, README) con gli zip nuovi, `esporta`, poi `applica` che deve dare «nessuna differenza».

## Come ci siamo arrivati

- **Script di copia da UAT al locale** (oc:8717, superata): progettato, poi sostituito da una copia
  una tantum con All-in-One WP Migration; la riproducibilità è passata alla configurazione nel repo.
- **Zip scaricati dagli account WPML e ThemeForest** (oc:8717, superata): puliti ma con versioni da
  allineare a mano a quelle di UAT; scelti invece gli zip ricavati dalle versioni installate.
- **Configurazione applicata a ogni avvio** (oc:8717, superata): su un sito esistente senza chiavi,
  come UAT alla prima messa in opera, avrebbe duplicato header, footer e Home senza anteprima (lo ha
  fatto, provato su un WordPress usa e getta); e a ogni riavvio avrebbe cancellato senza avviso le
  modifiche fatte dal pannello.
- **Post cercati con `post_type => any`** (oc:8717, superata): escludeva `us_header` e
  `us_page_block`; poi, con UpSolution Core spento, l'apply duplicava header e footer. Ora la ricerca
  va diretta sui metadati e un tipo non registrato si salta.
- **Plugin nella cartella `wp-geohub`** (oc:8711, superata): l'attivazione falliva perché il plugin
  cerca i suoi shortcode in `wp-content/plugins/wm-package/` (`functions/imports.php`).
- **wp-geohub (`wm-package`) come plugin del sito** (oc:8711, superata da oc:8952): sostituito da
  `wp-package`, il fork ridotto alla ricerca, che non ha percorsi con il nome della cartella scritti nel
  codice. Su un sito esistente l'init non disinstalla niente: `wm-package` si toglie a mano (howto di messa
  in opera di forestas).
- **`chown` solo su `wp-content`** (oc:8711, superata da oc:8717): il core scaricato da
  `wp --allow-root` restava di root e l'installazione dei plugin dal pannello falliva con
  `unable_to_connect_to_filesystem`.
- **Lingua letta da `wp option get WPLANG`** (oc:8711, superata): l'opzione non esiste subito dopo
  l'installazione e il comando fallisce.

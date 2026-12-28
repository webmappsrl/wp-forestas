# News sincronizzate da Drupal

## Come funziona oggi

Le news di Drupal (95 nodi `it`/`und`, 4 con la traduzione inglese) sono **post di WordPress** con la
categoria «News». Le scrive lo stesso giro delle pagine statiche: `bin/wordpress-config.sh pagine`, e
quindi `allinea` e il suo cron. Prima le pagine, poi le news, con lo stesso lock e lo stesso log. Le
regole delle pagine valgono anche qui (pagina di conoscenza di oc:8758): copia Drupal in sola lettura
con il controllo di integrità, Drupal vince sempre, `DRUPAL_SYNC`, mancanti da ritentare.

- **Codice.** `docker/scripts/config/contenuti-lib.php` è la parte comune (scrittura di un contenuto,
  pagina o post, con media, termini e traduzione WPML; pulizia del testo; elenco dei mancanti e righe
  di log; regole dei termini importati, `wpf_termine_per_drupal` e `wpf_termine_ritrova_o_crea`; schede).
  `pagine-lib.php` ha solo il perimetro delle pagine, `news-lib.php` solo le news. `drupal.php` legge
  la copia: per le news carica ogni tabella una volta sola, per bundle (`wpf_drupal_bundle_tabella`,
  `wpf_drupal_bundle_campo`), e riusa la stessa lettura per gli altri bundle di oc:8760.
- **Riconoscimento.** Una news si ritrova da `_drupal_nid` e `_wpf_lingua`, mai dall'id di WordPress.
- **Campi.** Titolo, testo filtrato come `filtered_html`, sottotitolo nel Riassunto, data del post da
  `field_data` (all'inizio del giorno, nel fuso del sito, versionato in `config/sito.json`: con un'ora
  del giorno una news con la data di oggi sincronizzata prima di quell'ora sarebbe «programmata»), immagine
  in evidenza, `wpf_galleria`, `wpf_allegati`. In più:
  `wpf_in_evidenza` («1»), `wpf_collegamenti` (titolo e url, link interni riscritti come quelli del
  testo) e `_wpf_riferimenti`. `field_date` non si importa: vedi «Come ci siamo arrivati».
- **Riferimenti salvati, non mostrati.** I 18 riferimenti di `field_references` (enti, sentieri,
  itinerari) stanno in `_wpf_riferimenti` come tipo neutro (`ente`, `sentiero`, `itinerario`, `poi`) e
  nid Drupal. Nessuna pagina li mostra: li userà il plugin che legge lo shard con le API, dove ogni
  contenuto ha il suo nid Drupal (`sardegnasentieri_id`).
- **Termini.** Categoria «News» (slug `news`) con le 6 tipologie di `tipologia_news` come figlie; i tag
  di `tag_news` e `tags` sono `post_tag`, creati solo se una news li usa. Ogni termine ha il term meta
  `_drupal_chiave` = `<vocabolario>:<tid>`, **non univoco**: un termine che ne fonde due porta tutte le
  coppie. Gli import di eventi e «da sapere» (oc:8760) ritrovano i termini da lì. La tassonomia
  `tipologia_da_sapere` è registrata nel child; termini e tipo di contenuto sono di oc:8760 (pagina di
  conoscenza 8760).
- **Lingue.** Le 4 news tradotte su Drupal hanno il post inglese collegato in WPML. Post, categorie e
  tag sono in WPML «traducibili, con ripiego»: sul sito inglese le altre news si vedono in italiano, e
  i termini, che su Drupal non hanno traduzioni, restano quelli italiani finché non si traducono in WPML.
- **Tag e categorie sono link** (oc:9214, `inc/term-links.php`) nella pagina di news, eventi e «da sapere»; sulle card
  restano testo, perché il link è quello della card. Aprono l'elenco della sezione
  già filtrato, `/tutte-le-news/?tag=`, `/eventi/?tag=`, `/tutti-i-da-sapere/?tag=`. Un tag mostra quindi una sezione
  sola. La categoria apre `/tutte-le-news/?tipologia=` o `/tutti-i-da-sapere/?tipologia=`, senza eccezioni:
  neanche «Attività/comunicazione», che ha anche una sua pagina (`/attivita-e-comunicazioni/`). Un termine nuovo
  funziona da solo.
- **Categoria e tag stanno insieme** all'inizio della pagina (`forestas_terms_html()`), su due righe con il loro nome: la
  categoria è un'etichetta piena, i tag link sottolineati. Su Drupal la categoria è sopra
  il titolo: la differenza è voluta (oc:9214). Sopra il titolo resta solo «Eventi», per gli eventi, che non hanno categorie.
- **Quale categoria mostra una news** (oc:9212, `forestas_news_categories()`): tutte quelle più precise di News; se ha solo News, «News». Il filtro
  segue la stessa regola (`forestas_news_categories_clause()`): la voce «News» sono le news senza una categoria più precisa.
- **«News» è due categorie con lo stesso slug:** quella in cima e una sottocategoria arrivata da Drupal (`forestas_news_twin_ids()`). Sul sito valgono
  come una, e un redattore vede solo la prima. WPML riduce ogni ricerca per slug a un termine solo (`get_term_by()`, `get_terms( [ 'slug' ] )`): si usano
  `forestas_news_category()` e `forestas_category_by_slug()`.
- **Il genitore di una categoria non dice se è di una news:** traducendo un contenuto WPML crea la categoria inglese senza. La rimette nel gruppo
  `forestas_sync_category_parents()`, ma il codice del sito non ci conta.
- **Un termine nuovo nasce con il nome italiano e quello inglese** (oc:9214, `inc/term-names-admin.php`): tag e
  categorie, anche dei «da sapere», si creano solo dalla loro pagina, dove «Nome in inglese» è obbligatorio, e la traduzione WPML nasce nello
  stesso invio. Dentro un contenuto (scheda, «Modifica rapida», modifica di gruppo) un nome che non esiste si toglie
  dall'invio e un avviso lo dice. Import, WP-CLI e WPML creano i termini come prima: il controllo guarda solo quel modulo.
  Un termine che c'è già si traduce aprendolo: in fondo, riquadro «Lingua», «aggiungi» accanto a Inglese. WPML usa lo stesso
  modulo «Aggiungi», e lo distingue solo `icl_trid`: il campo dell'originale è disabilitato e non si invia.
- **Indirizzi.** Permalink `/news/%postname%/` (`config/sito.json`): la news sta a `/news/<slug>/`, come
  su Drupal. Lo slug è l'alias di Drupal passato da `sanitize_title`, che toglie accenti e apostrofi
  tipografici (3 news). Il child porta in 301 i vecchi indirizzi: `/news/<alias con accenti>` e
  `/node/<nid>` (la news 1094 non ha alias e su Drupal sta solo lì).
- **Pagina News a schede** (Canvas Fase 2, tavola 9). La pagina News è la prima scheda, «News», con
  le 4 news in evidenza; la seconda, «Attività e comunicazioni», è la pagina figlia
  `/news/attivita-e-comunicazioni/`. Tutto in `config/pagine.json` (`genitore`, `scheda`, `pulsante`,
  `griglia`). Le pagine d'elenco sono `/attivita-e-comunicazioni/` e `/tutte-le-news/`, senza
  «Condividi» come la pagina News. Su Drupal schede ed elenchi sono View, quindi senza nid; la testata
  viene da News. Ogni pagina dice nel campo `griglia` quali news mostra, con i valori della View di
  Drupal (tipologia, in evidenza, quantità, ordine, paginazione, variante della card): il child non
  conosce nomi di View.
- **Card unica del Canvas** con tre varianti: in evidenza (foto piena), compatta (foto a lato), senza
  foto (filetto in alto); nelle pagine d'elenco la card con la foto in alto. Etichetta: la tipologia
  nelle card in evidenza, i tag nelle altre, come le anteprime di Drupal.
- **Pagina della news.** Template `template-news` (`[forestas_news]`), il predefinito di Impreza per tutti
  i post (`content_post_id` in `config/impreza.json`): anche una news scritta dalla redazione ha questo
  layout. Contiene la testata delle pagine con la data, poi categoria e tag, testo, allegati, collegamenti e galleria.
  Allegati e collegamenti si aprono in una nuova finestra (oc:9163, knowledge 8969).
  Le icone della news (data, segnalibro dei tag, file degli allegati, freccia dei collegamenti) hanno il
  colore della sezione News, come su Drupal (`--section-color`): `--sase-sezione-news`, `#C2410C`
  concordato al posto del `#F67745` del sito attuale. L'icona della data è `fa-calendar-edit`, l'equivalente
  in Font Awesome 5 Pro (quello di Impreza) del `fa-calendar-lines-pen` di Drupal, che è di FA 6.
- **Titoli nel testo** (oc:9214): barra a sinistra e fondo chiaro nel colore della sezione, come nel dettaglio del catasto,
  per i titoli senza classe figli diretti di `.forestas-corpo-contenuto`; i titoli vuoti lasciati dall'editor non si
  stampano (`forestas_drop_empty_headings()`, che pulisce anche i testi dei dettagli di percorsi, punti di interesse ed
  enti), il contenuto salvato resta com'è.
- **Editor della news.** Gli stessi campi del form della news di Drupal: data, immagine in evidenza,
  Riassunto, categorie e tag nativi, più il riquadro delle pagine con il titolo «Allegati, collegamenti
  e galleria» (`inc/pagine-statiche-admin.php`): allegati, collegamenti (righe URL e testo) e galleria,
  nell'ordine del form di Drupal. «In evidenza» ha un riquadro suo in cima alla colonna laterale
  («Mostra nella pagina News»): la pagina News mostra solo le 4 news in evidenza più recenti, e una news
  senza la spunta si vede solo negli elenchi; in fondo al riquadro grande la redazione non lo notava
  (27/10). La categoria predefinita dei post è News: la imposta il giro delle news.
- **Tasti, nota, versioni e testo guida dell'editor** (oc:9212): in
  [9212-pannello-wordpress-per-i-redattori.md](9212-pannello-wordpress-per-i-redattori.md).
- **Niente «Citazione» né spunta «in evidenza nella pagina iniziale» nell'editor** (oc:9152, `inc/editor-buttons.php`),
  per tutti, amministratore compreso. Il testo importato usa blockquote per i rientri, quindi `style.css` gli toglie bordo
  e virgolette e una citazione esce come testo normale; la spunta di WordPress non la legge nessuna pagina. La spunta si
  nasconde con il CSS e il suo campo resta nel modulo: se mancasse, il salvataggio la spegnerebbe.
  Dallo stesso file non si vede più nemmeno «link customizzati», il campo che Impreza aggiunge ai dettagli di un media
  (`us_attachment_link`): la galleria del sito apre sempre la foto ingrandita e non lo legge.
- **Protetto da password** (oc:9152): chi non ha la password vede il titolo e il modulo di WordPress. Chi stampa un campo
  di un contenuto (testo, riassunto, allegati…) senza passare da `the_content` deve controllare da sé
  `post_password_required()`, come `forestas_corpo_contenuto()` e `[forestas_testata]`.
- **Riquadri nascosti alla redazione** (oc:9152, call del 15/12 con il cliente). Chi non ha `manage_options` (in
  produzione la redazione ha il ruolo editor) non vede i riquadri che rompono il template o non
  servono (`inc/editor-boxes.php`, `FORESTAS_EDITOR_HIDDEN_BOXES`):
  - «Formato» (solo articoli): il tema dichiara video, galleria, audio e link, ma la news funziona solo con Standard;
  - «Layout pagina» di Impreza: header e template della pagina rompono il layout;
  - «Impostazioni aggiuntive» di Impreza: i campi `us_tile_*` servono solo alle griglie di Impreza, che il sito non usa;
  - «Discussione», «Commenti» e «Trackback» (solo articoli): il sito non mostra commenti;
  - «Campi personalizzati»: modificano a mano i metadati che leggono i template e la sincronizzazione;
  - «Slug» (anche eventi, «da sapere» e slide): doppione del permalink sotto il titolo;
  - «Autore» (articoli e pagine, oc:9212): il sito non lo mostra.
  «Layout pagina» manca anche da eventi e «da sapere», e il menu «Strumenti», vuoto per la redazione, non si vede.
  Restano gli altri e il Riassunto, che è il sottotitolo della testata e il testo dei risultati
  della ricerca. `remove_meta_box()` li toglie anche da «Impostazioni schermata»; l'amministratore li vede tutti, salvo
  quelli dei commenti, che con i commenti spenti (sotto) non esistono più per nessuno. La funzione si aggancia ad
  `add_meta_boxes` con priorità 100 perché Impreza registra i suoi a 10: un riquadro nuovo da nascondere si aggiunge
  all'elenco. Un riquadro tolto non invia i suoi campi: Impreza cancellerebbe quelli dei suoi (`us_content_id`, il
  template della pagina) e WordPress non salverebbe il permalink cambiato sotto il titolo. Per questo a chi non li vede
  si toglie il loro salvataggio (`forestas_limit_impreza_box_saves()`) e `post_name` si stampa nascosto
  (`forestas_print_slug_field()`): un riquadro nuovo nell'elenco si prova anche salvando da redattore.
- **Traduzioni della redazione** (oc:9152), per ogni tipo, con l'editor di traduzione classico di WPML. I campi da tradurre
  o copiare stanno in `wpml-config.xml` del child, che `applica` fa rileggere (`wpf_wpml_fields()`): data, luogo, allegati,
  galleria e immagine si copiano dall'italiano a ogni salvataggio, dei collegamenti si traduce il testo. Quando si pubblica un originale, WPML salva anche la traduzione nello stesso invio:
  per questo i salvataggi del child e di Impreza scrivono solo sul contenuto aperto (`forestas_is_submitted_post()`).
  Nel cestino WPML chiede cosa fare della traduzione per i tipi elencati in `content_deletion` di `config/wpml.json`; per
  un tipo che manca la traduzione resta online senza avviso. Comportamenti di WPML e WordPress da sapere: una traduzione
  senza «La traduzione è completata» non va online; una categoria, un tag o una tipologia nuovi nascono già
  tradotti (oc:9214); il vecchio indirizzo di una pagina dà 404, quello di news, eventi e «da sapere» rimanda al nuovo.
- **Commenti, Portfolio e Testimonianze spenti per tutti** (oc:9152). Il sito non li usa. Portfolio e Testimonianze
  hanno un interruttore nelle Theme Options di Impreza («Advanced»), a 0 in `config/impreza.json`: un cambio dal
  pannello di un server va perso al primo `applica` e intanto `allinea` dà «non allineato». I commenti non hanno
  un'impostazione che tolga il menu («Discussione» chiude solo i contenuti nuovi), quindi `inc/comments.php`: nessun
  tipo supporta commenti e trackback, commenti e ping chiusi anche dove il database li ha aperti, niente voce
  «Commenti» nel menu né icona nella barra in alto, anche per l'amministratore. La pagina `edit-comments.php` resta
  raggiungibile dall'indirizzo, vuota.
- **Accessibilità (WCAG 2.1 AA).** Schede come link in un `<nav>` con `aria-current="page"`; card con
  un solo link, sul titolo, e immagine decorativa (`alt=""`); titoli delle card `h3` nelle schede (sotto
  l'`h2` della scheda) e `h2` nelle pagine d'elenco, senza saltare livelli; frecce della paginazione con
  un nome per lo screen reader. Una news italiana mostrata sul sito inglese (ripiego di WPML) ha
  `lang="it"` su titolo, testo, percorso e card (`forestas_attributo_lingua`, WCAG 3.1.2), così lo
  screen reader la legge con la pronuncia italiana. Controllo axe-core 4.9.1 del 27/10 (A e AA): nessuna violazione;
  restano da verificare a mano i contrasti del testo bianco su immagini e sfumature (testata, card in
  evidenza).
- **Protezioni.** Una news spubblicata o non più nella copia va in bozza, mai cancellata; così anche la
  sola traduzione inglese tolta su Drupal. Con più di 5
  news da mettere in bozza nello stesso giro, o con le news pubblicate della copia sotto quelle di
  WordPress di più di 5, lo script non scrive nessuna news (le pagine sì) e si va avanti solo con
  `--accetta-bozze`. Per provare il controllo, `WPF_NEWS_PROVA_CONTEGGIO=<n>` simula una copia con `<n>`
  news, solo in anteprima. `bin/wordpress-config.sh` non la passa al container: va data a mano, per
  esempio `docker exec -u www-data -e WPF_PROVA=1 -e WPF_NEWS_PROVA_CONTEGGIO=10 wordpress-<APP_NAME> wp
  --path=/var/www/html --user=<admin> eval-file /usr/local/lib/wp-forestas/pagine.php`; con un sito in
  https serve anche `--exec='$_SERVER["HTTPS"]="on";'`, come aggiunge lo script. Le soglie sono due
  costanti di `news-lib.php`: `WPF_NEWS_SOGLIA_BOZZE` (news o traduzioni da mettere in bozza) e
  `WPF_NEWS_SCARTO_COPIA` (news pubblicate in meno nella copia).
- **File dei media.** Si scaricano dal sito pubblico di Drupal: la copia ha solo il database.
  `DRUPAL_FILES_URL` nel `.env` cambia l'indirizzo, per pagine e news. Esempio, l'immagine della news
  1040: nella copia `node__field_top_image_media` porta al media 6263, `media__field_media_image` al
  file 3052, e `file_managed` dice `uri` = `public://WhatsApp Image 2022-05-26 at 09.48.04.jpeg`. Lo
  script sostituisce `public://` con l'indirizzo dei file e scarica
  `https://www.sardegnasentieri.it/sites/default/files/WhatsApp%20Image%202022-05-26%20at%2009.48.04.jpeg`
  nella libreria media (allegato con `_drupal_fid` 3052, `uploads/…/locandina-oliena.jpeg`). Ai giri
  dopo lo ritrova dal `_drupal_fid` e non lo riscarica.

## Perché così

- **Post e non un tipo di contenuto proprio:** le news sono il blog del sito, e WordPress dà ai post
  categorie, tag, archivi e WPML senza codice. Eventi e «da sapere» sono tipi propri (oc:8760).
- **Riferimenti non mostrati:** sono contenuti del catasto che vivono nello shard. WordPress non girerà
  sulla stessa macchina di Laravel e li leggerà con le API (call con Giuseppe del 27/10); il dato si
  salva ora perché la copia SQL di Drupal sparirà.
- **Un giro solo per pagine e news:** i link si riscrivono in tutte e due le direzioni, e un cron solo
  tiene allineato tutto. Le news si leggono prima di scrivere le pagine, così un link di una pagina
  verso una news si risolve subito.
- **Le tabelle delle news in memoria:** dal Mac, col tunnel verso UAT, ogni query costa quasi mezzo
  secondo; una per campo e per news voleva dire 13 minuti a giro, una per tabella 9 secondi.
- **Soglia propria delle news (5) e controllo sul numero:** il controllo di integrità guarda solo che
  le tabelle non siano vuote, e una copia caricata a metà restituisce meno news. Senza controllo le
  news mancanti andrebbero in bozza a decine.
- **Schede come pagine con il loro indirizzo:** il Canvas vuole un indirizzo per scheda. Con i
  permalink `/news/%postname%/` WordPress prova `/news/<x>/` come post prima che come pagina: il child
  aggiunge in testa una regola per ogni pagina scheda, letta dal database, e lo script rigenera le
  regole quando l'elenco delle schede cambia o quando cambia la versione delle regole del child
  (`FORESTAS_REGOLE_VERSIONE` in `inc/news.php`): lo controlla `forestas_regole_aggiorna()`, chiamata dal
  giro di `pagine` (riga `REGOLE` nel log) e dal pannello, quindi anche dopo il lancio, con la
  sincronizzazione spenta. Da oc:9214 lo controlla anche il primo 404 del sito: se la versione è vecchia rigenera le
  regole e ripete la stessa pagina (302), così un indirizzo nuovo funziona appena rilasciato.
- **12 per pagina in tutti gli elenchi** (`FORESTAS_ITEMS_PER_PAGE`, oc:9214): 12 riempie l'ultima riga con 2, 3 e 4 colonne. In
  produzione `config/pagine.json` non si scrive sulle pagine, quindi numeri, filtro «Categoria» di «Tutte le news» ed
  etichette li mette `forestas_page_grids()` sopra il meta salvato: è l'unica lettura delle griglie.
- **`/news/` solo per i post:** con i permalink `/news/%postname%/` WordPress mette `/news/` davanti a
  ogni tipo e tassonomia registrati con `with_front`. Il child lo toglie a tutti quelli non nativi
  (`forestas_senza_front`): i tracciati di `wp-geohub` restano a `/track/`, e così i tipi di oc:8760.
  Categorie e tag, nativi, stanno a `/news/category/` e `/news/tag/`, che nessun link usa.
- **Slug normalizzati nello script:** WordPress salverebbe comunque lo slug senza accenti, e lo script
  vedrebbe lo slug «cambiato» a ogni giro (mancante perpetuo, uscita 1).

## Come ci siamo arrivati

- Nel Canvas la prima scheda era «Attività e comunicazioni», a un indirizzo suo, e News aveva
  `/news/news/`. Il dev ha scelto il contrario (27/10): `/news/` è già la scheda News, senza un
  indirizzo doppio.
- Il ticket nasceva con il plugin di Forestas per gli enti (lettura diretta del DB dello shard, pagine
  dinamiche `/enti/<slug>`). La call del 27/10 con Giuseppe l'ha tolto: il plugin nasce da un fork di
  `wp-geohub`, generico con personalizzazioni per shard, e legge lo shard con API dedicate a
  WordPress. Le note del ticket hanno il dettaglio.
- `/attivita-e-comunicazioni` su Drupal non ha un ordinamento (View `vista_attivita_e_comunicazioni`,
  senza criterio di ordine): qui le news sono in ordine di data, le più recenti prima. Senza ordine la
  paginazione di Drupal non è stabile e una news (nid 3436) non compare in nessuna pagina; qui ci sono
  tutte. Come su Drupal, le news in evidenza ricompaiono nella lista e il blocco «In evidenza» si ripete
  su ogni pagina (verificato il 27/10).
- Su Drupal la scheda Attività ordinava per `field_date`, un campo nascosto nel form che le news
  recenti non hanno: finivano in fondo. Il dev ha scelto l'ordine per data, come le altre griglie (27/10).
- Allegati nella libreria media di WordPress **in attesa di conferma**: se servono anche allo shard
  devono vivere su Laravel (dubbio di Giuseppe, da chiudere con Alessio).

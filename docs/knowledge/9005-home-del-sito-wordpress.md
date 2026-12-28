# Home del sito WordPress

> Lavoro d'origine: oc:9005. Artefatti in
> `docs/features/9005-sito-wordpress-home-secondo-il-wireframe-con-slide-e-banner-importati-da-drupal-al-posto-della-demo-di-impreza/`.
> La messa in opera è in [docs/howto/messa-in-opera-della-home.md](../howto/messa-in-opera-della-home.md); mappa delle
> aree, conteggi e POI scelti stanno nel plugin (`wp-package`, «Mappa delle aree» e «Conteggi della copia e POI
> scelti dal tema» del suo README).

## Come funziona oggi

- **La home è uno shortcode** (`[forestas_home]`, `inc/home.php`) nella pagina Home italiana e nella sua traduzione
  inglese (`config/post.json`, applicate con `applica --pagine`): sezioni nell'ordine della tav. 1 di oc:8783 (avvisi,
  slider, ricerca, stato della rete, aree territoriali, mappa interattiva, catasto per attività, catalogo, punti di
  interesse, ultimi contenuti), sfondi bianco e celeste alternati, un `<h1>` «Home» nascosto alla vista come su Drupal.
  Le sezioni che usano il plugin vogliono `wp-package` 0.8.0 (`FORESTAS_HOME_WMWP_MIN_VERSION`); con un plugin più
  vecchio la home mostra le altre e non va in errore. Catasto e catalogo vogliono anche `wmwp_app_home_scroll()` della
  0.10.0: il child controlla la funzione, e senza le due sezioni non compaiono (oc:9091).
- **Testi e scelte nel riquadro «Contenuti della home»** (`inc/home-admin.php`), raggruppato per sezione. I testi si
  leggono dalla Home della lingua della pagina (un testo scritto solo in italiano non esce su `/en/`); le scelte comuni
  (foto, overlay delle aree, POI in evidenza, ultimi contenuti) stanno nella Home italiana e valgono per tutte e due le
  lingue. I meta `_forestas_home_*` restano fuori da `config/`.
- **Campi immagine del riquadro** (oc:9213, `assets/js/home-admin-image.js`): anteprima, «Scegli immagine» e «Togli
  immagine». Tolta l'immagine, o cancellata dalla libreria, anteprima e home mostrano quella del tema
  (`forestas_home_image_fields()`). Il testo guida chiede almeno 1300 × 450 pixel per la mappa e 1300 × 400 per le
  testate, la misura più grande a cui il sito le mostra; una foto più piccola si salva lo stesso. Le due foto predefinite
  delle testate, del sito Drupal, sono larghe 1000px, sotto quella misura. Il riquadro della Home
  italiana porta alla modifica di quella inglese per i testi inglesi.
- **Parte da vedere delle foto** (oc:9215): slide e riquadri mostrano la parte scelta dalla redazione nella libreria, formati
  `slide` e `band`; le foto del tema, che non sono nella libreria, restano al centro. Come funziona:
  [knowledge 9215](9215-immagini-del-sito-scegliere-quale-parte-tenere-in-ogni-formato.md).
- **Slide**: tipo `slide` importato da Drupal (`slide_homepage`) nel giro di `pagine`, con la stessa regola delle news:
  finché la sincronizzazione è accesa vince Drupal, una slide nata in WordPress non si tocca. I link verso le pagine
  delle tipologie di Drupal si riscrivono verso il sito (`link.php`). Lo slider è quello di Drupal (Slick, CSS
  compilato del tema), con le slide alte uguali, il pulsante secondario del sito, e la rotazione che si ferma quando
  il focus entra e riparte solo con «Riprendi». La foto è piena e scura solo in basso, dietro il testo, come la testata
  dei dettagli dei percorsi: fascia e grandezza del titolo sono i valori comuni `--sase-hero-scrim` e
  `--sase-hero-title-size` di `style.css`, usati da `home-slider.css` e `dettaglio.css`, e fra titolo, testo e pulsante
  ci sono 4px, come fra nome e provincia (oc:9201). Nella home il testo
  della slide si vede al massimo di 150 caratteri, tagliato su una parola intera con «…» e con grassetto e corsivo
  (`forestas_home_slide_excerpt()` in `inc/home.php`), e il titolo al massimo di 45, perché stia in una riga su desktop e
  in due su telefono (`forestas_home_slide_title()`); testo e titolo salvati restano interi. Titoli, elenchi, foto e allineamenti
  la home li toglie, e l'editor della slide non li offre (`forestas_home_slide_clean()`, oc:9212).
  Nell'editor della slide un contatore sotto il testo («Caratteri del testo: N su 150») e uno sotto il «Titolo
  visualizzato» («Caratteri del titolo: N su 45») disattivano «Salva bozza», «Pubblica» e «Aggiorna» se un testo o un
  titolo cambiato supera il limite, fermano anche Invio premuto in un campo (salverebbe con il pulsante «Salva»
  nascosto di WordPress), e il server non lo salva comunque (resta quello di
  prima, gli altri campi si salvano, l'avviso riporta il testo o il titolo scartato, e una slide non ancora pubblicata
  senza il suo testo resta in bozza). Una slide con testo o titolo più lunghi arrivata da Drupal si salva finché quel
  campo non cambia; la sincronizzazione, l'editor di traduzione di WPML e la modifica rapida e in blocco dall'elenco
  non sono limitati, e i testi lunghi li taglia la home (`inc/slide-admin.php`, `assets/js/slide-admin.js`, oc:9201). Titolo visualizzato e testo sono
  obbligatori per pubblicare: vuoti, «Pubblica» e «Aggiorna» restano disattivati, una slide nuova resta in bozza e una
  pubblicata tiene quelli di prima; una bozza si salva anche senza. Una slide senza foto la home non la mostra (oc:9212). Il ripiego della home sul titolo del post resta
  per le slide sincronizzate. Ogni campo dell'editor ha sotto un
  aiuto per la redazione, nella lingua della slide (`forestas_slide_help()`): un comportamento nuovo della home che
  cambia cosa succede a un campo vuoto o pieno va riscritto anche lì.
  La lista «Slide della home» si apre nell'ordine della home, con la colonna «Posizione nella home», e nella lista
  italiana le slide si spostano trascinando la riga o con «Sposta su» e «Sposta giù» (`inc/slide-order.php`,
  `assets/js/slide-order.js`, oc:9201): l'ordine si salva subito, numerato 1, 2, 3… sulla slide e sulle traduzioni,
  scritto solo nel numero (niente revisione né data di modifica): un hook su `save_post` non scatta a un riordino.
  Con la «Modifica rapida» aperta pulsanti e trascinamento sono spenti, perché il suo «Aggiorna» salva anche il campo
  «Ordine» com'era all'apertura e annullerebbe lo spostamento; la lista inglese, «Tutte le lingue» e la lista ordinata
  per un'altra colonna mostrano solo la posizione. Da lì una slide nuova, che ha 0, va in cima; prima
  no, perché le slide importate da Drupal partono da 0 e a parità di numero viene prima la più vecchia. Le slide
  sincronizzate riprendono l'ordine di Drupal alla sincronizzazione successiva, come gli altri campi.
  Una slide tradotta dalla redazione prende sezione e «mostra nello slider» dall'italiano e chiede titolo e pulsante
  nell'editor di traduzione (`wpml-config.xml` del child, oc:9152).
- **Stato della rete**: totale e semaforo dai conteggi del plugin, con la regola del child
  (`forestas_network_group`, regola `FORESTAS_NETWORK_RULE` = `forestas_walkability_bands`: il nome nuovo fa
  ricalcolare al plugin i conteggi fatti con la regola di prima): tre gruppi per fascia di percorribilità della
  delibera, verde «Percorribili» (4–5), giallo «In verifica o in manutenzione» (2–3), rosso «Non percorribili o non
  verificati» (0–1); il totale è la somma dei tre (oc:9076). Nessuna data sotto i numeri.
- **Aree territoriali**: mappa delle aree del plugin, con cinque fasce e il pulsante dell'area verso
  `/mappa-interattiva/?layer=<id>`.
- **Catasto e catalogo** (oc:9091): le card sono gli elementi del primo box `horizontal_scroll` della `HOME` del
  `config.json` con `item_type` `activities` (catasto) e `itinerary-type` (catalogo), come nelle app: quali card, in
  che ordine, con che nome e che immagine si decide in Nova (App → Home). Un titolo vuoto prende il nome del filtro o
  del termine; sulla pagina inglese un nome rimasto italiano ha `lang="it"`. Un'immagine vuota o che non si carica
  lascia il segnaposto. Il box non ha un'icona: la card prende quella del termine nel filtro del `config.json` con il
  nome dell'`item_type` (`icon_name`), come il filtro dell'app, perché le tracce dello shard possono averla vuota;
  senza, quella delle tracce. Il filtro `itinerary-type` lo shard non lo scrive ancora: il catalogo è senza icone
  finché non ci sarà. L'icona è un cerchio nel colore del tipo di percorso con il disegno bianco al centro, come la
  tavola (`.cc-ic`); lo script dei caroselli stringe il viewBox del disegno, perché le icone del set occupano parti
  diverse del riquadro. Il cerchio sta sull'angolo in basso a destra della foto, con un anello bianco, e non accanto al
  nome come nella tavola; sotto i 400 px il carosello mostra una card e un pezzo della successiva invece di due
  (scelta del dev, 10/12, oc:9120): così il nome ha tutta la larghezza della card e le parole più lunghe («Escursionismo»,
  «Transhumance») stanno intere a ogni larghezza da 320 a 1440 px, misurato nel browser. Un nome nuovo con una parola
  più lunga di circa 15 lettere si rimisura. Etichetta, numeri del solo tipo della pagina a cui portano e km (nascosti se
  sono 0) vengono dalla copia delle tracce, a partire dal `res` dell'elemento. Senza il box la sezione non compare,
  testata compresa; la card «Cammini» non c'è più.
- **Punti di interesse**: fino a 5 scelti dalla redazione, poi la regola automatica (spunta «Promosso» se lo shard la
  porterà, altrimenti i più recenti con immagine).
- **Ultimi contenuti**: una card per tipo (predefinita) o i quattro più recenti, con le query degli elenchi del sito.
- **Accessibilità**: verificata il 30/11 con axe (0 violazioni WCAG 2.2 AA), VoiceOver in Safari e contrasto sopra le
  foto misurato sui pixel. VoiceOver legge due volte le date delle card (`<time datetime>`, come Drupal), e lo slider
  che scorre può spostarlo mentre legge il solo testo di una slide se non si preme la pausa. Ricontrollata il 10/12
  (oc:9120): il modulo di ricerca ha il nome della sua etichetta («Cerca un percorso»), perché nella home i landmark
  «ricerca» sono due; un Tab che arriva su una slide mentre la rotazione la sta già sostituendo la riporta davanti
  (`home-slider.js`); nelle card dei caroselli i nomi lunghi non escono più dalla card (sopra) e i due numeri vanno uno
  sotto l'altro se non stanno sulla riga. Niente sillabazione automatica: il browser spezza anche le parole che
  starebbero intere nella riga dopo («percor-renza»). Ricontrollata il 21/12 (oc:9201): sulla fascia in basso il
  contrasto minimo misurato sulle quattro foto è 4,57:1 (4,57:1 anche su una foto bianca), i numeri sono cerchi di
  26px, durante il cambio di slide nessun elemento con `aria-hidden` resta raggiungibile con Tab (Lighthouse 100 su
  desktop e mobile), e VoiceOver in Safari legge tipologia, titolo, testo tagliato, pulsante e «Slide 1 di 4».
- **Da sapere**: su dev e UAT il reset notturno fa perdere gli avvisi e, se la copia delle tracce si rinnova a metà,
  per un'ora le aree possono avere numeri parziali; finché Drupal è acceso le modifiche alle slide importate fatte in
  WordPress si perdono al giro successivo (lo dice l'editor della slide). Il gestore di `beforeChange` in
  `home-slider.js` toglie dal Tab le slide che escono prima che Slick le nasconda: dipende dall'ordine dei passi di
  Slick 1.8.1, e sostituendo Slick va rifatto il controllo di `aria-hidden` durante il cambio (oc:9201).

## Perché così

- **Il modello è la tavola del wireframe, non la home di Drupal** (oc:9005): aspetto e misure dalla tav. 1 di oc:8783;
  da Drupal solo lo slider e i dati.
- **Shortcode in una pagina, non un template** (oc:9005): la Home resta una pagina della redazione, tradotta con WPML
  come le altre, e la demo di Impreza si sostituisce senza toccare il tema padre.
- **Scelte comuni solo nella Home italiana, testi per lingua** (oc:9005): foto, overlay e POI in evidenza non hanno
  lingua; i testi sì.
- **Foto piena e fascia scura solo in basso, come la testata dei percorsi** (oc:9201): Forestas trovava la foto di
  apertura troppo scura. La fascia è il fondo del testo e cresce con lui, quindi tipologia, titolo, testo, pulsante e
  numeri restano sopra 4,5:1 anche su una foto bianca; i valori sono comuni alle due testate perché non si separino.
- **Testo della slide a 150 caratteri e titolo a 45, anche nell'editor** (oc:9201): con un testo lungo la fascia sale
  fino a coprire la foto, e il titolo sta in una riga su desktop; le slide già pubblicate restano tagliate con «…»,
  quelle nuove si scrivono già entro i limiti.
- **Soglia di versione del plugin propria della home** (oc:9005): alzare quella generale avrebbe spento ricerca e
  dettagli con un plugin più vecchio.
- **POI in evidenza scelti nel pannello** (oc:9005): la spunta «Promosso» di Drupal non arriva nello shard, e con la
  scelta diretta la home mostra esattamente i POI scelti.
- **Card e ordine dai box della `HOME`** (oc:9091): il sito è un frontend come la webapp, e i caroselli si configurano
  in Nova (Giuseppe, scrum del 02/12). Il nome della card lo decide il box e può essere diverso da quello del filtro a
  cui porta, come nell'app: con i nomi della tavola «Sentieri lunghi» portava ai sentieri «Trekking». Dal 02/12 i box
  di dev e UAT usano i nomi dei filtri, con l'ordine della tavola.
- **Controllo della funzione, non della versione** (oc:9091): alzare `FORESTAS_HOME_WMWP_MIN_VERSION` alla 0.10.0
  spegnerebbe tutte le sezioni del plugin per una funzione che serve solo a catasto e catalogo.
- **Un solo pulsante secondario e il mese minuscolo in tutto il sito** (oc:9005): lo stesso elemento con lo stesso
  aspetto ovunque.
- **Semaforo per fasce, totale come somma** (oc:9076): le scritte dicono cosa contiene ogni colore (lo stato 1 «Non
  verificato» sta nel rosso), e un totale diverso dalla somma dei tre numeri sembrerebbe un errore.
- **Nessuna data sotto lo stato della rete** (oc:9005): quella del plugin è l'ultima copia di WordPress, non un
  aggiornamento del catasto, e lo shard non pubblica quando i dati cambiano.
- **Slider fermo al focus fino a «Riprendi»** (oc:9005): come le linee guida W3C sui caroselli.

## Come ci siamo arrivati

- **Sezioni disegnate come la home di Drupal** (oc:9005, superata): il riferimento è la tavola del wireframe.
- **Velo delle slide identico a Drupal** (oc:9005, scartata): non rispetta WCAG 1.4.3 su foto chiare.
- **Velo più scuro di Drupal nella parte alta delle slide** (oc:9005, superato da oc:9201): rispettava il contrasto su
  un cielo chiaro, ma il velo copriva tutta la foto, che il cliente trovava troppo scura.
- **Lista di POI «promossi» da cui prendere i 5 più recenti** (oc:9005, scartata): con la spunta di Drupal 43 scelte su
  48 non hanno effetto.
- **Caselle numeriche per l'ordine delle card** (oc:9005, superata): due card potevano avere lo stesso numero.
- **Ordine delle card modificabile, con «Su» e «Giù»** (oc:9005, superata da oc:9091): lo shard non aveva un ordine per
  le attività; ora card e ordine vengono dai box della `HOME` in Nova.
- **Card «Cammini» nel catalogo** (oc:9005, tolta da oc:9091): `route-type-walk` non è un tipo di itinerario, e il box
  `itinerary-type` non la contiene.
- **Link «oppure sfoglia per» e testo accanto all'etichetta della ricerca** (oc:9005, tolti): portavano tutti alla
  stessa pagina.
- **Pulsante delle aree verso la ricerca unica** (oc:9005, superato): ora apre la mappa interattiva sul layer dell'area.
- **«Dati del catasto al» sotto lo stato della rete** (oc:9005, tolta): era la data dell'ultima copia, quasi sempre
  quella del giorno.
- **Slider che si ferma solo finché il focus resta dentro, come Drupal** (oc:9005, superato): riparte mentre chi usa la
  tastiera o VoiceOver ci sta lavorando.

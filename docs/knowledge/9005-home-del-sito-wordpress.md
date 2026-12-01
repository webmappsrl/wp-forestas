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
  vecchio la home mostra le altre e non va in errore.
- **Testi e scelte nel riquadro «Contenuti della home»** (`inc/home-admin.php`), raggruppato per sezione. I testi si
  leggono dalla Home della lingua della pagina (un testo scritto solo in italiano non esce su `/en/`); le scelte comuni
  (foto, overlay delle aree, ordine delle card con «Su» e «Giù», POI in evidenza, ultimi contenuti) stanno nella Home
  italiana e valgono per tutte e due le lingue. I meta `_forestas_home_*` restano fuori da `config/`.
- **Slide**: tipo `slide` importato da Drupal (`slide_homepage`) nel giro di `pagine`, con la stessa regola delle news:
  finché la sincronizzazione è accesa vince Drupal, una slide nata in WordPress non si tocca. I link verso le pagine
  delle tipologie di Drupal si riscrivono verso il sito (`link.php`). Lo slider è quello di Drupal (Slick, CSS
  compilato del tema), con le slide alte uguali, il velo più scuro in alto, il pulsante secondario del sito, e la
  rotazione che si ferma quando il focus entra e riparte solo con «Riprendi».
- **Stato della rete**: totale e semaforo dai conteggi del plugin, con la regola del child
  (`forestas_network_group`, regola `FORESTAS_NETWORK_RULE` = `forestas_walkability_bands`: il nome nuovo fa
  ricalcolare al plugin i conteggi fatti con la regola di prima): tre gruppi per fascia di percorribilità della
  delibera, verde «Percorribili» (4–5), giallo «In verifica o in manutenzione» (2–3), rosso «Non percorribili o non
  verificati» (0–1); il totale è la somma dei tre (oc:9076). Nessuna data sotto i numeri.
- **Aree territoriali**: mappa delle aree del plugin, con cinque fasce e il pulsante dell'area verso
  `/mappa-interattiva/?layer=<id>`.
- **Catasto e catalogo**: caroselli di card per attività e per tipo di itinerario dalla copia delle tracce, con i numeri
  del solo tipo della pagina a cui portano e i km sommati dalla copia (nascosti se sono 0); ordine della tavola o quello
  scelto nel riquadro.
- **Punti di interesse**: fino a 5 scelti dalla redazione, poi la regola automatica (spunta «Promosso» se lo shard la
  porterà, altrimenti i più recenti con immagine).
- **Ultimi contenuti**: una card per tipo (predefinita) o i quattro più recenti, con le query degli elenchi del sito.
- **Accessibilità**: verificata il 30/11 con axe (0 violazioni WCAG 2.2 AA), VoiceOver in Safari e contrasto sopra le
  foto misurato sui pixel. VoiceOver legge due volte le date delle card (`<time datetime>`, come Drupal), e lo slider
  che scorre può spostarlo mentre legge il solo testo di una slide se non si preme la pausa.
- **Da sapere**: su dev e UAT il reset notturno fa perdere gli avvisi e, se la copia delle tracce si rinnova a metà,
  per un'ora le aree possono avere numeri parziali; finché Drupal è acceso le modifiche alle slide importate fatte in
  WordPress si perdono al giro successivo (lo dice l'editor della slide).

## Perché così

- **Il modello è la tavola del wireframe, non la home di Drupal** (oc:9005): aspetto e misure dalla tav. 1 di oc:8783;
  da Drupal solo lo slider e i dati.
- **Shortcode in una pagina, non un template** (oc:9005): la Home resta una pagina della redazione, tradotta con WPML
  come le altre, e la demo di Impreza si sostituisce senza toccare il tema padre.
- **Scelte comuni solo nella Home italiana, testi per lingua** (oc:9005): foto, overlay e ordini non hanno lingua; i
  testi sì.
- **Velo più scuro di Drupal nella parte alta delle slide** (oc:9005): con il velo di Drupal categoria e titolo
  scendevano sotto 4,5:1 sul cielo chiaro.
- **Soglia di versione del plugin propria della home** (oc:9005): alzare quella generale avrebbe spento ricerca e
  dettagli con un plugin più vecchio.
- **POI in evidenza scelti nel pannello** (oc:9005): la spunta «Promosso» di Drupal non arriva nello shard, e con la
  scelta diretta la home mostra esattamente i POI scelti.
- **Ordine delle card modificabile, con «Su» e «Giù»** (oc:9005): lo shard non ha un ordine per le attività; posizioni
  nascoste rinumerate, quindi mai due card con lo stesso numero.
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
- **Lista di POI «promossi» da cui prendere i 5 più recenti** (oc:9005, scartata): con la spunta di Drupal 43 scelte su
  48 non hanno effetto.
- **Caselle numeriche per l'ordine delle card** (oc:9005, superata): due card potevano avere lo stesso numero.
- **Link «oppure sfoglia per» e testo accanto all'etichetta della ricerca** (oc:9005, tolti): portavano tutti alla
  stessa pagina.
- **Pulsante delle aree verso la ricerca unica** (oc:9005, superato): ora apre la mappa interattiva sul layer dell'area.
- **«Dati del catasto al» sotto lo stato della rete** (oc:9005, tolta): era la data dell'ultima copia, quasi sempre
  quella del giorno.
- **Slider che si ferma solo finché il focus resta dentro, come Drupal** (oc:9005, superato): riparte mentre chi usa la
  tastiera o VoiceOver ci sta lavorando.

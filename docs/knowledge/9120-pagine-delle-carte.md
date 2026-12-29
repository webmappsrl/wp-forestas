# Pagine delle carte

> Lavoro d'origine: oc:9120. Artefatti in `docs/features/9120-sito-wordpress-pagine-delle-carte/`. La parte generica
> (righe pagina ↔ overlay, indirizzi delle aree, SEO, sitemap, griglia fissata su un'area) è del plugin `wp-package`
> 0.11.0: il suo `README.md`, «Pagine delle aree», e la pagina `docs/knowledge/9120-pagine-delle-aree-di-un-overlay.md`
> del plugin. La messa in opera è in [docs/howto/messa-in-opera-delle-carte.md](../howto/messa-in-opera-delle-carte.md).

## Come funziona oggi

- **`/carte`** (chiave `carte` di `config/pagine.json`, senza nid, `/carte` anche in inglese) usa il template `aree`,
  cioè l'us_content_template `template-pagina-aree` di `config/post.json`: la testata «Solo titolo centrato» (chiave
  `testata`: `/carte` di Drupal ha il solo titolo) e `[forestas_areas]`, che scrive la stessa sezione «Aree
  territoriali» della home (`forestas_home_areas_html()`), nella stessa fascia (`forestas_home_section_html()`, sfondo
  chiaro) e con lo stesso stile: `home.css` si carica anche su questa pagina. Senza «Condividi», come `/carte` di
  Drupal. Il filo dei titoli, qui e nelle pagine delle aree, ha il colore delle pagine senza sezione (`base`):
  `testata_da: "sentieri"` dà la testata, non il colore, perché `forestas_sezione_pagina()` decide `carte` per chiave. Titolo «Territori della Sardegna» / «Territories of Sardinia», come la voce di mezzo della breadcrumb di
  Drupal. Nessuna voce di menu: ci si arriva dalla breadcrumb di un'area.
- **La riga pagina ↔ overlay la scrive il child** (`themes/forestas-child/inc/carte.php`, filter `wmwp_area_page_rows`):
  la pagina è quella con la chiave `carte`, l'overlay è quello scelto per la mappa delle aree in «Contenuti della home»,
  altrimenti il primo overlay con aree della lingua. Così mappa della home, `/carte` e pagine delle aree usano sempre lo
  stesso overlay.
- **Pagina di un'area** (`/carte/<area>`, in inglese `/en/carte/<area>`): il template `themes/forestas-child/wp-package/area.php`
  sostituisce quello del plugin. Testata piccola con la foto originale dell'area, non la conversione 1440×500, che su
  telefono e retina si sgrana (oc:9190), e il nome (`forestas-testata--small`, misure
  della `sase-hero--sm` di Drupal), breadcrumb «Home › Territori della Sardegna › <area>», descrizione nella colonna
  stretta di Drupal, poi la griglia dei percorsi dell'area con i filtri. La descrizione che lo shard ha solo in
  italiano porta `lang="it"` sulla pagina inglese. Dal plugin 0.16.1 ha la formattazione scritta nel catasto (oc:9257): stile
  comune dei testi (`.forestas-pagina-testo`), titoli da h2 sotto il nome dell'area; con un plugin più vecchio è testo semplice.
  Una tabella larga scorre nel suo riquadro, come nelle pagine (`forestas_scroll_tables()`).
  La foto della testata ha come testo alternativo la didascalia
  scritta in Nova sulla foto del layer (con `lang="it"` sulla pagina inglese: il campo è uno solo) e il pulsante
  «Credits foto» del plugin con autore e crediti, come nelle pagine statiche; senza autore né crediti il pulsante non
  c'è (oc:9190).
- **Descrizione nel riquadro della mappa**, in home e su `/carte` (oc:9257): grassetto, corsivo, sottolineato ed elenchi, al massimo
  4 righe e poi «…», così il riquadro ha la stessa altezza per ogni area. Paragrafi ed elenchi lì non hanno margini
  (`assets/css/home.css`): con i margini il riquadro arrivava a 5 righe. Il punto degli
  elenchi è più piccolo del testo: a grandezza piena, in Firefox, alza la riga. Un titolo è una riga in grassetto, un link è solo
  testo e le immagini non ci sono: quelli veri sono nella pagina dell'area.
- **Griglia dell'area** (`forestas_listing_area_config()`, id `WMWP_AREA_GRID_ID` del plugin): i filtri della ricerca,
  compresi «Tipo di percorso» e «Aree catastali»; «Aree geografiche», il filtro dell'overlay delle aree, lo toglie il
  plugin. 12 percorsi per pagina come la view
  `carte` di Drupal, conteggio «N percorsi». Selettore «Elenco | Mappa» e, sotto, il testo con il link alla ricerca
  (oc:9211): dettagli in
  [9003-pagine-sentieri-itinerari-cammini-e-punti-di-interesse.md](9003-pagine-sentieri-itinerari-cammini-e-punti-di-interesse.md).
- **Area con 0 percorsi** (Coros su dev e UAT al 10/12): la pagina risponde con «In quest'area non ci sono ancora
  percorsi.» e il link a tutte le aree; la card della mappa resta senza pulsante e l'indirizzo non va nella sitemap.
- **Con un plugin più vecchio di 0.11.0** il filter e il template del child non servono a nulla: `/carte` mostra la
  sezione con i link alla mappa interattiva, come la home, e `/carte/<area>` risponde 404.

## Perché così

- **Elenco con i filtri, come Drupal** (scelta del dev, 10/12): la «pagina di sintesi» dell'area del resoconto del 12/08 e della
  tav. 9 del wireframe di oc:8783 non è disegnata né chiara; resta la griglia di `/carte/<zona>` di Drupal.
- **`/carte` uguale alla sezione della home** (scelta del dev, 10/12): una sola implementazione della mappa delle aree, già
  provata per l'accessibilità in oc:9005.
- **Testata delle pagine statiche, non quella dei dettagli**: Drupal centra il titolo (`sase-hero--is-center-aligned`),
  la `.wm-hero` dei dettagli lo mette a sinistra.

## Da sapere

- **I colori scritti nel catasto non arrivano sul sito** (oc:9257): il plugin li toglie, insieme a sfondi e caratteri. Chi incolla
  un testo da un'altra pagina può farlo senza pulirlo.
- **Indirizzi di Drupal**: Drupal serve `/carte/<slug>` per le sue 34 zone geografiche, che non sono le 39 aree dello
  shard; 14 slug coincidono e funzionano da soli (per esempio `/carte/supramontes`). L'elenco completo, le fonti sui
  codici QR dei pannelli e le possibili destinazioni di un redirect sono in `notes.md` del lavoro, «Indirizzi
  `/carte/<slug>` di Drupal». I redirect si decidono con il lancio.
- **Foto della testata su UAT**: al 10/12 l'originale delle foto delle aree su UAT è ancora la miniatura di Geohub da
  400×200 (Sarcidano, Coros), e la testata la ingrandisce: è sfocata finché la foto originale di
  Geohub (oc:9105, già su `develop` di forestas) non arriva su UAT con l'import. Su dev l'originale è già quello buono
  (Sarcidano 880×480).
- **Rinominare un'area nello shard cambia il suo indirizzo**, e il vecchio risponde 404 (trappola della pagina del
  plugin): un indirizzo stampato o condiviso va rifatto, o servirà un redirect.

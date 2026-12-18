> Ticket: oc:9190
> Stato: approvata il 2026-12-18

# Foto delle aree territoriali: crediti sul sito con un pulsante unico

Parte del child. La card nitida e il pulsante «Credits foto» sono in `wp-package`, i campi in Nova
in `wm-package`, con lo stesso slug.

## Cosa cambia

- Le foto delle aree territoriali hanno il pulsante «Credits foto»: nella card della home e di
  `/carte/` (lo mette il plugin) e nella testata della pagina dell'area.
- Il pulsante «Credits foto» è uno solo in tutto il sito, quello del plugin: lo usano anche le
  testate di sentieri, POI, enti, pagine, news e «da sapere». Il child gli dà l'aspetto di oggi e gli
  passa i dati delle foto che non sono dello shard.

## Perché

Il cliente segnala che sulle foto delle aree non vede titolo e crediti. Il 18/12 il dev ha deciso di
mostrare i crediti in tre posti (card della home, card di `/carte/`, testata della pagina
dell'area) con il pulsante «Credits foto» del sito. Lo stesso giorno ha chiesto che il pulsante, che
mostra dati di wm-package, stia nel plugin e che sia uno solo: «gli elementi condivisi devono essere
unici e riutilizzati sempre».

## Punto di partenza

- `inc/pagine-statiche.php`, `forestas_credits_immagine()`: il pulsante «Credits foto» del tema
  Drupal, che mostra e nasconde «Autore foto» e «Credits immagine»; senza autore né crediti non c'è.
  Riceve l'id di un allegato WordPress o autore e crediti già letti. Lo script è
  `assets/js/credits-foto.js`, lo stile `.forestas-credits*` in `style.css`.
- Lo usano: le testate delle pagine statiche (`inc/pagine-statiche.php`), le tipologie dei «da
  sapere» (`taxonomy-tipologia_da_sapere.php`), il dettaglio dell'ente (`templates/ente-detail.php`)
  e le testate di sentieri e POI (`wp-package/track.php`, `wp-package/poi.php`), con le foto dello
  shard.
- `inc/home.php` e `inc/carte.php` mostrano la mappa delle aree del plugin (`wmwp_area_map()`).
- `inc/carte.php`, `forestas_area_hero_html()`: testata della pagina dell'area con la foto 1440×500,
  `alt=""` e nessun credito («lo shard non ha didascalie»).

## Requisiti

- <a id="r1"></a>**R1** — Nella card delle aree della home e di `/carte/` il pulsante «Credits foto»
  del plugin ha l'aspetto del pulsante di oggi (icone, colori, misure, posizione sulla foto, da
  telefono e da desktop).
- <a id="r2"></a>**R2** — La testata della pagina di un'area (`/carte/<area>`) ha il pulsante con
  autore e crediti della foto dell'area; il testo alternativo della foto è la didascalia, se c'è.
- <a id="r3"></a>**R3** — Il child non ha più un suo pulsante: `forestas_credits_immagine()` legge
  autore e crediti delle foto WordPress e passa al pulsante del plugin, e sentieri, POI, enti,
  pagine e «da sapere» lo mostrano con lo stesso aspetto e lo stesso comportamento di oggi.
  `credits-foto.js` non c'è più.

## Rischi

- **Testate già in produzione.** Sentieri, POI, enti e pagine passano al pulsante del plugin: un
  aspetto diverso si vedrebbe su tutto il sito. Si confrontano con schermate prima e dopo, da
  telefono e da desktop.
- **Ordine di rilascio.** Il child usa la funzione del plugin: si rilascia insieme al nuovo
  `WP_PACKAGE_REF`, dopo la versione di `wp-package` di questo lavoro.

## Out of scope

- Le foto stesse e i crediti da scrivere: li inserisce il cliente in Nova, e lo dice la risposta
  al cliente.
- Le foto delle aree prese da Drupal: il dev le verifica dopo questo lavoro.

## Moduli toccati

`wp-forestas`:

- `themes/forestas-child/inc/pagine-statiche.php` — `forestas_credits_immagine()` passa al pulsante
  del plugin;
- `themes/forestas-child/wp-package/track.php`, `wp-package/poi.php`,
  `templates/ente-detail.php`, `taxonomy-tipologia_da_sapere.php` — pulsante del plugin;
- `themes/forestas-child/inc/carte.php` — testata della pagina dell'area con il pulsante e il testo
  alternativo;
- `themes/forestas-child/style.css` — aspetto del pulsante del plugin, `Version`;
- `themes/forestas-child/assets/js/credits-foto.js` — tolto;
- test in `themes/forestas-child/tests/`;
- `docker/scripts/init-wordpress.sh` — `WP_PACKAGE_REF` della versione di `wp-package` di questo
  lavoro, al rilascio.

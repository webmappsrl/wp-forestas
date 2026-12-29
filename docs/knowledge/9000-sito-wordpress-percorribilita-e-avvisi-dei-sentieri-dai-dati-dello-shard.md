# Percorribilità, avvisi e filtri sul sito

> Lavoro d'origine: oc:9000. Artefatti in
> `docs/features/9000-sito-wordpress-percorribilita-e-avvisi-dei-sentieri-dai-dati-dello-shard/`.
> La parte generica (registro degli stati, letture del dettaglio, ricerca dei POI, filtri apribili) è del plugin
> `wp-package`: il suo `README.md` e la sua pagina di conoscenza di oc:9000. I dati vengono dallo shard: percorribilità
> oc:8989, avvisi oc:8981 (pagina di conoscenza `8981-avvisi-dei-sentieri.md` di forestas).
> **Superato in parte da oc:9018** ([9018-sito-wordpress-filtri-e-dettagli-dai-dati-dello-shard.md](9018-sito-wordpress-filtri-e-dettagli-dai-dati-dello-shard.md)):
> nomi degli stati dai termini dello shard (il registro tiene ordine e stato di assenza; `forestas_status_names()` non
> c'è più), filtri dal `config.json`, niente area, provincia e comune per nome, chiavi in inglese.
> **Stati e tacche riscritti da oc:9076**: scale della delibera regionale (`validation-status-0…6`,
> `walkability-status-0…5`), conteggio per valore-indicatore, colori a fasce (artefatti in
> `docs/features/9076-il-sito-wordpress-legge-gli-stati-di-accatastamento-e-percorribilita-con-gli-identifier-nuovi/`).

## Come funziona oggi

- **Stati e tacche** (oc:9076). Il registro degli stati è del plugin (`wmwp_status_families()`); il child ci
  dichiara le due scale di Forestas e l'accessibilità (`inc/statuses.php`): accatastamento `validation-status-0` … `-6`
  (assenza sullo 0, «Non ancora catalogato») e percorribilità `walkability-status-0` … `-5` (nessuna assenza: lo 0 è
  «Non percorribile», l'1 «Non verificato»), come le scrive `ConfigureTaxonomyTermsCommand` dello shard (oc:9074,
  oc:9077). Le due scale contano per **valore-indicatore**, il numero in fondo all'identifier
  (`forestas_status_value()`), come la scheda PDF dello shard: tacche accese quanto il valore su un totale pari al
  valore più alto (6, 5), testo «2 su 6 · nome» con il nome senza il numero davanti (`forestas_status_strip_value()`),
  legenda «da 0 a 6» con il nome dello shard dalla copia dei sentieri e il ripiego del child
  (`FORESTAS_STATUS_LEGEND_NAMES`) solo per gli stati che nessun sentiero ha. L'accessibilità resta a posizioni.
- **Colori a fasce della delibera** (`forestas_status_band()`): rosso 0–1, arancione 2–3, verde da 4, sull'etichetta
  della riga della ricerca, sulla fascia della percorribilità del dettaglio (classi `wm-state--<valore>`, anche per lo
  0 e l'1) e sul quadratino della barra in alto, che mostra la percorribilità come la tavola del sentiero del
  wireframe. L'1 «Non verificato» non ha l'etichetta nella riga (`FORESTAS_WALKABILITY_UNVERIFIED`). Senza
  percorribilità il dettaglio scrive «Dato non ancora disponibile», senza conteggio né fascia.
- **Filtri degli stati**: un'opzione per ogni stato che ha almeno un sentiero, in ordine da 0, con i nomi dello shard
  (numero compreso); i percorsi senza accatastamento contano nello 0 (`missing`).
- **Avvisi.** Fascia «Avviso» in cima al dettaglio di sentieri, cammini e itinerari (`wmwp_track_notice()`); pagina
  `/avvisi` (`inc/notices.php`, `templates/notices-list.php`) da `api/v1/avvisi` dello shard, con un transient di
  60 secondi e l'ultima risposta buona in un'opzione, ordinabile per data e a pagine. Con la cache delle pagine accesa gli avvisi si
  rileggono prima dei 60 secondi, appena il controllo ne vede di diversi ([9252](9252-cache-delle-pagine.md), oc:9252).
- **Ricerca unica** (`inc/search.php`, `assets/js/search.js`): tab «Punti di interesse» dalla sorgente del plugin, con i
  filtri tipo, area, provincia e comune (gli stessi di `forestas_search_track_facets()`; superato da oc:9018: tipi e aree
  degli overlay dal `config.json`, niente provincia e comune); tab «Enti» con «Tipo di ente»
  e «Ruolo sui sentieri», calcolati dalla rotta `forestas/v1/entes-search` (`forestas_entes_search_filter()`; i ruoli
  vengono sempre dalla copia degli enti). Intestazione e breadcrumb come le altre pagine.
- **Stile dei filtri.** Quello della ricerca è il riferimento: numero nel riquadro arancione (pieno nel filtro con una
  voce scelta), filtri che si aprono e chiudono dal titolo (`wmwp_search_collapsible_facets`), «Mostra di più». La
  colonna dei filtri dei post (`forestas_filtri_colonna()`: News, Eventi, Da sapere, Enti) ha lo stesso aspetto, con
  la casella disegnata davanti alle voci, che sono bottoni (oc:9239), e sopra la lista «Filtri attivi»
  (`forestas_filtri_attivi_html()`). Il campo di ricerca sopra quelle liste (oc:9214) usa le classi del plugin, `.wmwp-search__*`, e quindi le stesse regole di stile.
- **Icona del sito** in `config/media/icona-sito.png`, indicata da `config/sito.json` con `@file:` e messa da
  `bin/wordpress-config.sh applica` (README, «Configurazione versionata»).
- **Test.** `themes/forestas-child/tests/` (`dettaglio.php`, `notices.php`, `search-facets.php`, `entes-search.php`,
  `filtri-attivi.php`) e `docker/scripts/config/tests/icona-sito.php`, uno alla volta nel container.

## Perché così

- **Registro nel plugin, elenco degli stati scritto lì** (oc:9000): lo shard non espone l'elenco degli stati di una
  famiglia; quando lo farà, il registro leggerà l'API. Ordine e assenza vengono dal registro, non dal colore.
- **Scale di Forestas nel child, registro generico nel plugin** (oc:9076): ciò che arriva da wm-package sta nel
  plugin, ciò che arriva dallo shard sta nel child (decisione del dev).
- **Valore-indicatore come la scheda PDF** (oc:9076): scheda stampata e pagina del sito dicono la stessa cosa (oc:8982);
  la delibera chiama i numeri «valore-indicatore».
- **Fasce della delibera** (oc:9076): «le colorazioni sono sempre tre […] per ogni colorazione ce n'è due» (Giuseppe,
  scrum del 01/12); niente etichetta per l'1 perché vuol dire «non lo sappiamo», come «Sconosciuta» (Rubens, 18/11 e
  01/12).
- **Percorribilità separata dalla validazione** (oc:8989): la validazione catastale è lo stato della pratica, la
  percorribilità com'è il sentiero sul terreno; la riga della ricerca mostra il semaforo della percorribilità, con il
  nome sempre scritto (il colore non basta, WCAG 1.4.1).
- **Filtri dei post con l'aspetto della ricerca** (oc:9000): ogni voce cambia l'indirizzo della lista. Le voci e «Filtri attivi» sono
  bottoni, non più link (oc:9239, pagina [9239](9239-filtri-degli-elenchi-e-bot.md)), e riportano alla prima pagina. Una voce sola per
  gruppo, come su Drupal, fino a oc:9214: ora quelle dello stesso gruppo si sommano (knowledge 8760).
- **Ruoli degli enti dalla copia** (oc:9000): la ricerca dello shard non dà i sentieri degli enti; un ente non ancora
  nella copia non ha ruoli.
- **Filtri dei luoghi dei POI calcolati dal plugin sul server** (oc:9000): `pois.geojson` pesa 6 MB e non arriva al
  browser; il child dichiara solo le faccette, con le regole dei percorsi.

## Messa in opera

- `WP_PACKAGE_REF` al commit del plugin con la 0.5.0, poi `scripts/wordpress-up.sh` di forestas: con un plugin più
  vecchio il child degrada e non mostra percorribilità, avvisi, filtri degli stati né tab dei POI.
- Dopo l'aggiornamento il tab dei POI può rispondere 503 finché la prima ricostruzione dell'indice non scrive la copia
  dei POI (al massimo 5 minuti dopo l'ultima ricostruzione).
- Su UAT solo dopo oc:8989 e il suo import: prima i percorsi non hanno `walkability-status`.
- L'icona del sito la mette `bin/wordpress-config.sh applica --conferma`: il cron `allinea` non applica `sito.json`.
- Il file v1 della traccia c'è solo dove lo shard ha `WMFE_TRACK_VERSIONS` (oc:8997): altrove il plugin legge il file
  senza versione.

## Come ci siamo arrivati

- **Tacche per posizione nel registro, con lo stato di assenza a 0** (oc:9000, superato da oc:9076): con le scale
  della delibera e i nomi che portano il numero, lo stato 2 sarebbe stato «3 su 7 · 2 — …». Il conteggio per
  valore-indicatore è quello che il backend aveva già scelto per la scheda PDF (oc:9074).
- **Percorribilità dal registro generico del plugin, «Sconosciuta» come assenza** (oc:9000, superato da oc:9076): la
  scala a sei stati è di Forestas, e nel plugin resta quella generica di wm-package, come nel backend.

- **Tab «Enti» senza filtri** (oc:8990, superato da oc:9000).
- **Filtri dei post con titolo, voci e numeri di Drupal** (oc:8760, superati da oc:9000): il riferimento è diventato
  la ricerca unica; tolto anche il grassetto del gruppo attivo.

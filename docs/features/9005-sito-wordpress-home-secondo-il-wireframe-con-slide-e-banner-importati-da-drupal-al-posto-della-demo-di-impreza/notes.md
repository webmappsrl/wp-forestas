> Ticket: oc:9005
> Overview approvata il 2026-11-27 · impronta `f193d71502909fa5587441efc9d574dd3d54685f`

# Notes — Home secondo il wireframe, con le slide importate da Drupal

## Modifiche ai requisiti

### 2026-11-27 — Velo delle slide più scuro di Drupal nella parte alta
- **Requisito:** [R15](overview.md#r15)
- **Effetto:** modificato
- **Decide:** agente, su indicazione di Rubens («in caso di problemi vanno risolti»)
- **Perché:** misurato sui pixel delle quattro slide con il velo di Drupal, la categoria (12,7px) scendeva a 2:1 e il
  titolo a 2,4:1 sul cielo chiaro; con il velo più scuro in alto tutti i testi sono sopra 4,5:1 nel punto più chiaro.
  Anche la card a foto piena dei punti di interesse ha il velo sotto tutto il testo.
- **Scartato:** il velo identico a Drupal, che non rispetta WCAG 1.4.3 su foto chiare.
- **Testo nuovo:**
  > [UX] La home rispetta WCAG 2.2 AA: slider e avvisi hanno il pulsante pausa (WCAG 2.2.2: un movimento automatico che
  > dura più di 5 secondi si deve poter fermare, qualunque sia l'intervallo fra una slide e l'altra), con
  > `prefers-reduced-motion` partono fermi, e mentre scorrono non annunciano ogni cambio allo screen reader; focus
  > visibile su ogni controllo, aree dell'SVG comprese; la scelta di un'area si annuncia con un solo messaggio di stato
  > («Area selezionata: Supramontes, 105 percorsi»); il testo sopra le immagini (slider, card a foto piena) ha contrasto
  > almeno 4,5:1 nel punto più chiaro, con un velo più scuro di quello di Drupal nella parte alta della slide e un fondo
  > scuro se l'immagine manca, verificato a mano perché i controlli automatici non lo misurano sulle immagini; i
  > controlli hanno un'area di almeno 24×24 px; le immagini hanno lo spazio riservato, senza salti della pagina al
  > caricamento. A fine lavoro la home passa un controllo automatico di accessibilità e una prova del contenuto per lo
  > screen reader, in italiano e in inglese, e i problemi trovati si risolvono prima della chiusura.

### 2026-11-27 — Soglia di versione del plugin propria della home
- **Requisito:** [R16](overview.md#r16)
- **Effetto:** modificato
- **Decide:** agente
- **Perché:** alzare `FORESTAS_WMWP_MIN_VERSION` a 0.8.0 spegneva anche ricerca e dettagli con un plugin 0.7.0, che li
  regge: basta che non compaiano le sezioni della home.
- **Scartato:** una soglia unica per tutto il child (piano, Task 4).
- **Testo nuovo:**
  > Mappa delle aree, conteggi della copia delle tracce e POI della home vengono dal plugin (overview di `wp-package`); il
  > child non disegna geometrie, non conta tracce e non legge la copia dei POI da sé, e dà al plugin overlay, fasce,
  > colori, regola del semaforo, criterio dei POI, testi e aspetto con filter e override dei template. Con un plugin più
  > vecchio di quello che la home richiede (`FORESTAS_HOME_WMWP_MIN_VERSION`, 0.8.0) le sezioni che ne dipendono non
  > compaiono e la home non va in errore; il resto del child resta su `FORESTAS_WMWP_MIN_VERSION`.

### 2026-11-27 — Catasto e catalogo come il wireframe, non come la home attuale
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Decide:** Rubens («ma secondo te le sezioni di sentieri e itinerari + cammini sono come quelli del wireframe?»; per
  la foto: «per adesso sul wordpress metti il placeholder usato dalle card quando questa non c'è»; per i km: «i km cmq
  non devono essere valori finti hardcoded»)
- **Perché:** [R10](overview.md#r10) diceva «come quelli della home attuale» e le due sezioni copiavano il blocco di Drupal: fascia scura a
  tutta larghezza e card di solo testo. Il wireframe invece le allinea alla card unica (CSS di `.cc-card`: «non più
  identiche al sito ma coerenti con la card unica») e mette la foto nella testata.
- **Scartato:** la fascia scura con 4 card di solo testo (prima versione); come foto della card, quella di un percorso
  della tipologia o una scelta nel riquadro; i km finti `000,0` (contrari alla regola dei valori dallo shard, come in
  oc:9018).
- **Testo nuovo:**
  > Il catasto per attività e il catalogo sono come nella tav. 1 del wireframe (`.cat-blk.cc`):
  > una testata con la foto di Drupal sotto un velo scuro (sostituibile dal riquadro «Contenuti della home»), titolo,
  > testo e frecce tonde; sotto, sovrapposto alla testata, un carosello di 5 card (4, 3 e 2 sugli schermi più piccoli).
  > Le card sono la card unica del sito: foto, etichetta del tipo («Sentieri», «Itinerari»), nome e icona dallo shard,
  > numero di percorsi, km e link alla pagina d'elenco filtrata; ci sono le tipologie di attività e i tipi di itinerario
  > presenti nello shard, più i cammini nel catalogo. La foto della tipologia, che nello shard non c'è, è il segnaposto
  > delle card. I km sono la somma della lunghezza dei percorsi della tipologia nella copia delle tracce: se è 0 la card
  > mostra solo il numero di percorsi, mai un valore finto. Catasto su celeste, catalogo su bianco.

## Divergenze dal piano, task per task

### Task 2: Tipo slide e suo editor

Il piano diceva di aggiungere `slide` a `FORESTAS_TIPI_IMPORTATI`. Quell'elenco serve al redirect dei vecchi indirizzi
Drupal (`inc/pagine-statiche.php`), al riquadro «Allegati, collegamenti e galleria» e alla ricerca delle pagine con un
nodo (`inc/dettaglio.php`): una slide non ha una pagina pubblica, quindi un vecchio indirizzo del suo nodo finirebbe in
un redirect verso una pagina inesistente, e l'editor avrebbe un riquadro che non serve. Il tipo resta fuori
dall'elenco, con il suo riquadro (`inc/slide-admin.php`), registrato lì e non in `inc/contenuti.php`.

### Task 4: Pagina Home, shortcode e riquadro «Contenuti della home»

Il piano alzava `FORESTAS_WMWP_MIN_VERSION` a 0.8.0: la soglia generale resta 0.6.0 e la home ne ha una sua,
`FORESTAS_HOME_WMWP_MIN_VERSION` (vedi «Modifiche ai requisiti», [R16](overview.md#r16)). Chiavi del riquadro: senza `network_title` e
`areas_list` (la tavola non ha un titolo sopra lo stato della rete; «Vedi le aree come elenco» è del plugin), con
`search_hint` e `search_browse` (testi della tavola). La pagina Home in `config/post.json` si applica solo con
`applica --pagine`.

### Task 5: Slider

Il CSS è quello compilato del tema Drupal in produzione, per le classi che il markup usa come Drupal, con regole sopra
che battono Impreza (`h3`, `ul.slick-dots` con il suo `!important`), l'immagine ancorata alla slide (le foto hanno
proporzioni diverse: Drupal le taglia con lo stile «slider_homepage») e il velo più scuro in alto ([R15](overview.md#r15)).

### Task 7: Stato della rete, catasto per attività e catalogo

Le attività del carosello sono quelle della faccetta del `config.json` tolte quelle che sono anche un route-type
(«Sentiero», «Itinerario», «Cammini»). Nomi dei tipi di itinerario e icone stanno solo nella copia delle tracce: i
conteggi del plugin ora li portano (`names`, `icons`). Le card stanno in `div` e non in un elenco: Slick avvolge i figli
e un `ul`/`li` non resterebbe valido (axe).

### Task 8: Aree territoriali e mappa interattiva

L'anteprima della mappa è quella della tavola del wireframe (2400×911, ridotta a 1920), non una schermata di
`/mappa-interattiva/`, che si apre con il riquadro dei crediti dell'app sopra la mappa.

### Task 10: Accessibilità, prova completa e documentazione

VoiceOver non si può pilotare dalla sessione: al suo posto il contenuto per lo screen reader è stato controllato con
l'ordine del tasto Tab e i nomi accessibili (Playwright), e il contrasto sopra le immagini misurato sui pixel. La prova
con VoiceOver resta da fare a mano. `WP_PACKAGE_REF` di `init-wordpress.sh` si aggiorna dopo il merge del plugin: l'hash
non esiste ancora.

## Bug trovati

- **2026-11-27 — Etichette di Slick in inglese**: numeri dello slider («1 of 4») e frecce dei caroselli («Previous»,
  «Next») avevano il nome inglese anche sulla pagina italiana; Slick riscrive i numeri dopo `init` e a ogni cambio di
  slide. Ora le etichette tradotte vengono dal server e si rimettono dopo ogni passaggio di Slick.
- **2026-11-27 — Frecce dei caroselli sparite**: passate a Slick come oggetto jQuery non venivano aggiunte (Slick vuole
  una stringa HTML). Trovato con il giro del tasto Tab.
- **2026-11-27 — Id doppio `forestas-home-slider`**: lo avevano la sezione e la traccia dello slider (axe,
  `duplicate-id-aria`).
- **2026-11-27 — Card a foto piena su telefono**: il titolo bianco finiva fuori dalla foto, su fondo bianco (1:1).

Trovati dalla review dell'intero branch (ognuno con il suo test, rosso prima della correzione):

- **2026-11-27 — Avvisi con il nome come stringa**: la fascia degli avvisi andava in errore fatale (`reset()` su una
  stringa) e un nome solo italiano non aveva `lang="it"` sulla home inglese. Ora il nome passa da
  `forestas_dettaglio_testo_lingua()`, come nella pagina `/avvisi`, e un avviso senza `track_id` non ha link.
- **2026-11-27 — Due link della ricerca non portavano alla ricerca**: «area territoriale» e «attività» scendevano alle
  sezioni della home invece di aprire la ricerca unica, come chiede [R6](overview.md#r6). Ora i tre link portano a
  `forestas_search_url()`.
- **2026-11-27 — Indirizzo del pulsante di una slide**: il campo `type="url"` rifiutava un percorso relativo
  (`/itinerari/`) e bloccava il salvataggio della slide. Ora è un campo di testo con `inputmode="url"`.
- **2026-11-27 — Overlay e immagine della mappa sulla home inglese**: si leggevano dalla Home della lingua corrente,
  quindi la home inglese li perdeva; e il riquadro salvava qualunque indirizzo inviato dal modulo. Ora si leggono dalla
  Home italiana e si salva solo un overlay dell'app.
- **2026-11-27 — Punti di interesse sulla home inglese**: il child chiedeva la selezione con il codice `en` invece di
  quello di WPML (`en-us`), e il plugin non trovava l'indirizzo del dettaglio inglese (correzione anche nel plugin).
- **2026-11-27 — Blocco della sincronizzazione delle slide**: contava le slide pubblicate su Drupal, non quelle con
  «mostra nello slider»; una copia con slide pubblicate ma tutte nascoste svuotava lo slider senza bloccare.
- **2026-11-27 — Pulsanti delle slide verso il sito Drupal** (segnalato da Rubens): la 1078 portava a
  `https://www.sardegnasentieri.it/sentieri-per-attivita/4825`, la 1325 a `…/taxonomy/term/4710`, perché la riscrittura
  dei link conosceva solo i nodi. Ora `wpf_link_term_route()` (`link.php`) porta `/sentieri-per-attivita/<tid>` alla
  pagina Sentieri con `?activity=` e l'identifier del termine (campo `field_geohub_identifier` della copia Drupal, lo
  stesso che legge l'import dello shard: 4825 → `hiking`), e `/taxonomy/term/<tid>` di una tipologia dei «da sapere» alla
  sua pagina. Vale per tutti i testi importati: due «da sapere» ora portano a `/sentieri/?activity=accessible-trails`.
  Le view `itinerari-per-tipologia` e `poi-per-tipologia` restano verso Drupal (nessun link oggi). Test:
  `tests/slide-import.php`.
- **2026-11-27 — Pausa degli avvisi**: cambiava insieme etichetta e `aria-pressed`, e lo screen reader annunciava lo
  stato due volte. Ora l'etichetta è fissa e lo stato lo dice solo `aria-pressed`.
- **2026-11-27 — Due righe sbagliate nella howto della messa in opera**: con il plugin vecchio compaiono anche mappa
  interattiva e ultimi contenuti; le righe di log del plugin cominciano con «WP Package:».

## Decisioni

- **2026-11-27 — Esecuzione nella sessione principale** (Rubens): piano eseguito task per task dalla sessione, con una
  review dell'intero branch alla fine. *Scartato:* un subagente per task con revisore.
- **2026-11-27 — Tag Orchestrator non proposti** (Rubens: «ignora i tag»): nessun tag associato al ticket in questo
  lavoro.

- **2026-11-27 — `.env` dello shard uguali su dev e UAT** (Rubens: «non devono esserci differenze… e va fatto ora»):
  stesse 91 chiavi. Al dev mancavano `REGISTRO_CATASTALE_URL` (lo stesso di `.env-example`) e `APP_TIMEZONE`; a UAT
  `AWS_WMFE_URL`, `DB_SARDEGNASENTIERI_HOST`/`PORT` (i valori predefiniti), `FORESTAS_WEBSITE_URL`
  (`https://wp.forestas.uat.maphub.it`), `GEOHUB_DB_*` e `WM_PRINT_*` (token unico di Forestas). Tolta dal dev una
  `GEOHUB_URL` ripetuta con lo stesso valore; Horizon riavviato su tutti e due. Su UAT `FORESTAS_WEBSITE_URL` e la
  stampa valgono dal merge su main, che porta il codice che le legge.

## Follow-up

Lacune e migliorie dello shard emerse nel dialogo e nella challenge. Non sono state mandate a nessuno (Rubens, 27/11):
a fine lavoro si decide quali diventano ticket.

- **Spunta «Promosso alla pagina iniziale» dei POI** — l'import dello shard non la porta. Servirebbe: leggerla da
  Drupal (`promote` di `node_field_data`) per lingua, perché italiano e inglese hanno spunte diverse; salvarla nei dati
  Forestas del POI come `forestas.promote` (il nome che il child cerca) ed esporla in `pois.geojson`; un campo per
  modificarla in Nova dopo lo spegnimento di Drupal. Finché manca, la home mostra i 5 POI più recenti con immagine.
- **Descrizioni delle aree geografiche** — sul dev 34 descrizioni italiane su 39 finiscono con «...» (estratti
  troncati di Geohub) e nessuna ha l'inglese: la card dell'area le mostra così, in italiano anche sulla home inglese.
- **Immagini delle aree** — sul dev 4 aree non hanno `feature_image`: Mandrolisai, Marghine, Marmilla - Le Giare,
  Gerrei e bacini del Flumendosa.
- **Km per tipologia** (verificato il 27/11 sul dev e su UAT) — nell'indice Elastic da cui il sito copia le tracce
  `distance` vale 0 per tutti i percorsi, su entrambi gli ambienti, per due cause diverse:
  - **dev:** `REGISTRO_CATASTALE_URL` è vuoto, e il registro fallisce a ogni giro («forestas.registro_catastale.url non
    è l'URL di un foglio Google», log dell'import del 27/11 alle 06:43). Nel database nessuna traccia ha la lunghezza
    in `manual_data`, e solo 3 su 774 l'hanno dal DEM;
  - **UAT:** il registro scrive la lunghezza in `manual_data` di 587 tracce (06:05:23), ma con SQL diretto, senza eventi
    del modello e senza reindex (`RegistroCatastaleTrackWriter`). L'unico reindex della giornata è quello della catena
    dopo il reset (`CalculateNearbyTracksJob` → `RegenerateTaxonomyWhereOutputsJob`), accodato in parallelo al
    registro, sincrono (`scout.queue` false), e ha letto le tracce prima della scrittura del registro. Esempio: la
    traccia 7 ha 6,59 km nel database e 0 nell'indice; `toSearchableArray()` oggi darebbe 6,59.

  Servirebbe un reindex delle tracce dopo la scrittura del registro (e su dev l'URL del foglio).
- **«Alte vie» e «Dorsali» come attività distinte** — nello shard non ci sono: il carosello del catasto ha 7 card
  invece delle 9 della tavola (già nel tag 692).
- **Nomi delle tipologie della tavola** («Sentieri lunghi» per Trekking, «Camminate giornaliere» per Hiking) — si
  vedranno quando lo shard li avrà; il sito usa i nomi dello shard.
- **Chiave stabile degli overlay nel `config.json`** — vedi le note del plugin.
- **Icone delle attività** — nel set dello shard (`taxonomyIcons`) ci sono solo 4 attività su 10 (sentiero, itinerario,
  sentieri per tutti, sentieri didattici): le card di Alte vie, Turismo equestre, Mountain Bike, Dorsali e Nordic Walk
  non hanno icona (icone solo dallo shard, senza ripiego).
- **Nomi delle attività nello shard** — `hiking` si chiama «Alte vie» e `trekking` «Dorsali escursionistiche a tappe
  (per esperti)», mentre la tavola e Drupal li chiamano «Camminate giornaliere» e «Sentieri lunghi»; il sito mostra i
  nomi dello shard.
- **Nomi inglesi dei tipi di itinerario** — nella copia delle tracce ci sono solo in italiano: la home inglese li
  mostra in italiano con `lang="it"`.
- **Foto della card a foto piena dei POI** — la copia dei POI del plugin conserva solo la miniatura 400×200, che a
  tutta card si vede sgranata.
- **Prova con VoiceOver** — da fare a mano: dalla sessione il contenuto per lo screen reader è stato controllato con
  Tab e nomi accessibili.
- **Foto delle tipologie** (Rubens, 27/11) — nello shard le attività (`taxonomy_activities`) e i tipi di itinerario
  (`taxonomy_terms` sotto `itinerary-type`) non hanno immagini, e il `config.json` non le espone: l'import da Drupal
  dovrà portare la foto di ogni tipologia come immagine in evidenza. Finché manca, le card del catasto e del catalogo
  della home hanno il segnaposto delle card ([R10](overview.md#r10)).
- **Minori della review rimandati** (27/11), da valutare a fine lavoro: conteggi e POI scelti non si ricalcolano quando
  cambia la configurazione del tema (filtri `wmwp_tracks_count_rules` e `wmwp_poi_selections`) ma alla scrittura
  successiva della copia; la categoria degli ultimi contenuti si riconosce dal nome italiano del termine; una news senza
  categoria e un evento senza data non hanno una regola dichiarata; l'icona dei cammini non è quella della tavola.
- **Identificatori italiani già presenti nel child e negli script** (27/11): il codice nuovo chiama funzioni e
  costanti esistenti con nomi italiani (`forestas_testo()`, `forestas_griglia()`, `wpf_drupal_nodo()`,
  `wpf_import_*`, `FORESTAS_TIPI_IMPORTATI`…); il controllo automatico degli identificatori le segnala a ogni file che
  le usa. Non sono state rinominate (refactor fuori dal ticket); i nomi nuovi di questo lavoro sono in inglese.

> Ticket: oc:9091
> Stato: chiusa il 2026-12-02 · approvata il 2026-12-02

# wp-forestas: i caroselli della home vanno aggiornati agli horizontal_scroll del config.json

Overview del child `forestas-child` (repo `wp-forestas`). La lettura dei box dal `config.json` sta nel plugin
`wp-package`: overview in `wp-package/docs/features/<stesso slug>/`.

## Cosa cambia

Le card dei due caroselli della home, «Catasto per attività» e «Catalogo», vengono dalla stessa fonte delle card
della home di webmapp-app e wm-webapp: i box `horizontal_scroll` della `HOME` del `config.json` dell'app, che si
configurano in Nova.

- **Quali card, in che ordine, con che nome e che immagine** lo dice il box: tutti i suoi elementi, anche quelli
  senza percorsi, nell'ordine del box, con il `title` nella lingua della pagina e l'`image_url`. Senza immagine
  resta il segnaposto di prima.
- **Il resto della card resta come prima**: etichetta del tipo di percorso, numero di percorsi, km e link alla
  pagina filtrata, agganciati al `res` dell'elemento.
- **L'icona è quella della tassonomia dell'elemento** (il box non ne ha una): la prende dal filtro del `config.json`
  con il nome dell'`item_type` del box, come il filtro dell'app, nello stile della tav. 1 del wireframe, cioè un
  cerchio nel colore del tipo di percorso con il disegno bianco, tutte della stessa misura (richiesta del dev, 02/12).
- **La card «Cammini» esce dal catalogo**: il box `itinerary-type` contiene solo i termini della tipologia di
  itinerario, e `route-type-walk` non lo è.
- **L'ordine si decide solo in Nova**: dal riquadro «Contenuti della home» esce «Ordine delle card».
- **Una sezione senza il suo box non compare.**
- **Su dev e UAT**, in Nova, il box delle attività prende l'ordine e i nomi della tav. 1 del wireframe, e sotto si
  crea il box `horizontal_scroll` della tipologia di itinerario, nell'ordine della stessa tavola.

## Perché

Giuseppe, scrum del 02/12 ore 11:32: il sito è un frontend come la webapp e non decide i dati; «ti prendi il
config, ti prendi l'home e filtri tutti i contenuti per box type uguale orizzontal scroll», poi per ogni sezione
«il primo oggetto che ha item type uguale activity». Con oc:9080 (wm-package#363, forestas #105, sul dev dal
02/12) ogni famiglia di tassonomia accesa sull'app ha il suo box in Nova, e un `image_url` vuoto si riempie con
l'immagine della tassonomia. L'obiettivo del dev: un risultato simile fra app e sito. Scadenza: presentazione
del 03/12.

## Punto di partenza

- `themes/forestas-child/inc/home.php`:
  - `forestas_home_activity_cards()` prende le attività dalla faccetta `activity` della ricerca (`MAP.filters`),
    toglie quelle senza sentieri e quelle che hanno il nome di un tipo di percorso, e conta dai conteggi del
    plugin (`forestas_home_counts()`, chiave `by_kind['route-type-trail']['activities']`);
  - `forestas_home_itinerary_cards()` prende i tipi di itinerario presenti nei conteggi (famiglia
    `itinerary-type`) e aggiunge la card «Cammini» (`route-type-walk`);
  - `forestas_home_card_order()` ordina con il post meta `card_order` della Home italiana, poi con
    `FORESTAS_HOME_CARD_ORDER`, poi il resto;
  - `forestas_home_cards_band()` disegna la testata e le card, sempre con il segnaposto
    (`forestas-card__media--segnaposto`).
- `themes/forestas-child/inc/home-admin.php` › `forestas_home_card_order_fields()`: «Ordine delle card» con «Su» e
  «Giù» nel riquadro «Contenuti della home».
- `config.json` del dev e di UAT (02/12): la `HOME` ha due box `horizontal_scroll`, `activities` (7 elementi,
  `{title, res, image_url}`) e `poi_types`; il box `itinerary-type` non c'è. `itinerary-type` è fra le famiglie
  accese sull'app 1 (`LABELS.taxonomies`).
- La webapp mostra un box `horizontal_scroll` solo se `MAP.filters` ha un filtro con lo stesso `item_type`
  (wm-core `develop`, `conf.selector.ts`), e lo shard non scrive filtri per le famiglie di `taxonomy_terms`
  (wm-package `AppConfigService::config_section_map()`).

## Requisiti

- <a id="r1"></a>**R1** — Le card del «Catasto per attività» sono tutti gli elementi del primo box
  `horizontal_scroll` della `HOME` con `item_type` `activities`, nell'ordine del box, con il `title` nella lingua
  della pagina e l'immagine `image_url`; un elemento senza `image_url` mostra il segnaposto.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `card del catasto: tutti gli elementi del box, nel suo ordine`
- <a id="r2"></a>**R2** — Le card del «Catalogo» sono, allo stesso modo, gli elementi del primo box con
  `item_type` `itinerary-type`. La card «Cammini» non c'è più.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `catalogo dal box, senza la card dei cammini`
- <a id="r3"></a>**R3** — Etichetta del tipo di percorso, numero di percorsi, km e link alla pagina filtrata di
  ogni card sono calcolati come prima di questo lavoro, a partire dal `res` dell'elemento.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `numero e link come prima`
- <a id="r4"></a>**R4** — Una sezione il cui box non c'è nel `config.json` non compare, testata compresa.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `senza box nessuna delle due sezioni`
- <a id="r5"></a>**R5** — L'ordine delle card viene solo dal box: nel riquadro «Contenuti della home» non c'è più
  «Ordine delle card», e il child non ha più un ordine delle card scritto nel codice.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `niente ordine delle card nel riquadro`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `nessun ordine delle card nel codice`
- <a id="r6"></a>**R6** — Le due sezioni restano nella posizione di oggi nella home del sito, con la testata di
  oggi (titolo, testo e immagine).
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `testata del catasto con la foto predefinita`
  - Verifica: a mano — agente, 2026-12-02: home locale su `/` e `/en/`, desktop e 375px, sul `config.json` del dev
    ([plan](plan.md), Task 3, passo 3).
- <a id="r7"></a>**R7** — Le immagini delle card non aggiungono testo per lo screen reader (il nome è già nel
  titolo), e la home resta conforme a WCAG 2.2 AA.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `immagine del box sopra il segnaposto, senza testo per lo screen reader`
  - Verifica: a mano — agente, 2026-12-02: axe-core 4.10.2 con 0 violazioni, VoiceOver in Safari, tastiera
    ([notes, Task 3](notes.md#task-3-box-sul-dev-e-verifica-nel-browser)).
- <a id="r8"></a>**R8** — Su dev e UAT la `HOME` dell'app in Nova ha i due box descritti qui sotto, e la home del
  sito mostra i due caroselli da questi box:
  - il box `horizontal_scroll` `activities` ha l'ordine della tav. 1 del wireframe e come nomi italiani quelli dei
    filtri: `trekking` «Trekking», `hiking` «Escursionismo», `accessible-trails` «Sentieri per tutti», `mtb`
    «Mountain bike», `horse` «Equitazione», `nordic-walking` «Nordic Walking», `educational-trails` «Sentieri
    didattici». In inglese i nomi che il child usava prima di oc:9018 (Long-distance trails, Day hikes, Horse
    riding), per le altre quelli di oggi;
  - subito sotto, il box `horizontal_scroll` `itinerary-type` ha le 8 tipologie nell'ordine della tavola:
    `itinerary-type-transhumance`, `-long-distance`, `-mtb`, `-thematic`, `-spiritual`, `-orienteering`, `-urban`,
    `-geomining`. Il `Title` resta vuoto: i nomi dei termini sono già quelli della tavola.
  - Verifica: a mano — agente, 2026-12-02: `config.json` servito di dev e UAT letto con `jq` (ordine, `res` e titoli
    dei due box); home di dev e UAT in Chrome: catasto con 7 card dal box e 7 icone nel cerchio, catalogo con 8 card
    ([notes, Task 5](notes.md#task-5-messa-in-opera)).
- <a id="r9"></a>**R9** — L'icona di ogni card è quella del termine dell'elemento nel filtro di `MAP.filters` del
  `config.json` con il nome dell'`item_type` del box (`icon_name`), come il filtro dell'app; un termine che lì non ha
  icona prende quella delle tracce, come prima. Ha lo stile della tav. 1 del wireframe (`.cc-ic`): cerchio pieno nel
  colore del tipo di percorso con il disegno bianco al centro, grande circa metà del cerchio, e ogni disegno riempie
  il cerchio allo stesso modo. Il catalogo mostra l'icona solo quando lo shard scriverà in `MAP.filters` il filtro
  `itinerary-type` con `icon_name`: fino ad allora le sue card sono senza icona, come prima di questo lavoro
  ([Follow-up](notes.md#2026-12-02--la-webapp-non-mostra-il-box-itinerary-type-il-sito-non-ne-mostra-le-icone)).
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `icona dal termine del filtro Attività del config.json`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `icona in un cerchio del colore della card, come la tavola`
  - Verifica: a mano — agente, 2026-12-02: cerchio di 40px e disegno di 20px sul lato lungo per le 7 icone del
    catasto, misurati nel browser ([notes](notes.md#2026-12-02--icone-con-uno-stile-diverso-dalla-tavola)).

## Rischi

- **La webapp non mostra il box `itinerary-type`** finché `MAP.filters` non ha quel filtro: manca un pezzo in
  wm-package o wm-core, fuori da questo ticket. Senza quel filtro anche le card del catalogo del sito restano senza
  icona ([R9](#r9)). Resta aperto: lacuna dello shard in «Follow-up» di `notes.md`.
- **Le tipologie di itinerario hanno l'immagine solo dove è stata caricata sul termine** (oc:9080): sul dev le 8
  del box ce l'hanno, su UAT nessuna (02/12); dove manca, il catalogo mostra il segnaposto. Resta aperto su UAT, con
  la messa in opera di oc:9080.
- **Su UAT il lavoro arriva con il merge in `main` di forestas**, che fa Giuseppe: per la presentazione del 03/12
  serve che avvenga in tempo. Il box `itinerary-type` su UAT va creato subito dopo, perché senza box la sezione non
  compare ([R4](#r4)). Resta aperto: Task 5 del [plan](plan.md).
- **La card e la pagina in cui porta possono chiamare l'attività in due modi**: il nome della card viene dal box,
  quello del filtro dalla tassonomia (oc:9086). Per esempio «Sentieri lunghi» porta ai sentieri filtrati per
  «Trekking». È la stessa scelta dell'app (deciso il 02/12): non è più un rischio ma una scelta, descritta nella
  knowledge 9005.
- **Le immagini delle attività nel box sono scritte a mano** e sul dev puntano al MinIO di UAT: le sistema la messa in
  opera di oc:9080, che svuota gli Image URL. Resta aperto in oc:9080.

## Out of scope

- Immagini delle tassonomie dall'import di Drupal (Giuseppe) e icone di Drupal (ticket a parte).
- Il filtro `itinerary-type` in `MAP.filters`, che farebbe comparire il box nella webapp e le icone nel catalogo
  del sito.
- L'ordine delle sezioni della home del sito.
- Le card «Dorsali escursionistiche a tappe» e «Alte vie» della tavola: nello shard sono fuse in `trekking` e
  `hiking` (deciso il 30/11, note di oc:9005).

## Moduli toccati

In `wp-forestas` (`git diff --name-only` dal punto di partenza del branch):

- `themes/forestas-child/inc/home.php`
- `themes/forestas-child/inc/home-admin.php`
- `themes/forestas-child/assets/js/home-admin-order.js` (tolto)
- `themes/forestas-child/assets/js/home-carousels.js`
- `themes/forestas-child/assets/css/home.css`
- `themes/forestas-child/style.css`
- `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`, [Task 4](plan.md#task-4-il-child-prende-il-plugin-nuovo): il plugin 0.10.0 dal `main`
  di `wp-package`)
- `themes/forestas-child/tests/home.php`
- `docs/knowledge/9005-home-del-sito-wordpress.md`
- `docs/howto/messa-in-opera-della-home.md`
- `CLAUDE.md`
- `docs/features/9091-wp-forestas-i-caroselli-della-home-vanno-aggiornati-agli-horizontal-scroll-del-config-json/`

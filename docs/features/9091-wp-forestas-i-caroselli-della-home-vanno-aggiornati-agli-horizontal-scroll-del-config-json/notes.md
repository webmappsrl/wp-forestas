> Ticket: oc:9091
> Overview approvata il 2026-12-02 · impronta `e5d6888af04001c467497172730cceb634715433`

# Notes — Caroselli della home dai box `horizontal_scroll`

## Modifiche ai requisiti

### 2026-12-02 — L'icona non si calcola più come prima
- **Requisito:** [R3](overview.md#r3)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** l'icona non si calcola più come prima: ha un requisito suo, [R9](overview.md#r9).
- **Testo nuovo:**
  > Etichetta del tipo di percorso, numero di percorsi, km e link alla pagina filtrata di ogni card sono calcolati
  > come prima di questo lavoro, a partire dal `res` dell'elemento.

### 2026-12-02 — Icona dalla tassonomia del box, nello stile della tavola
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** aggiunto
- **Decide:** dev, in sessione il 02/12: l'icona è quella delle tassonomie del box, con lo stile del wireframe, e
  per il catalogo «nel secondo ancora non ci sono ma quando ci saranno si dovranno vedere». Il limite (le icone dei
  tipi di itinerario arrivano solo quando lo shard scriverà il filtro `itinerary-type` con `icon_name`) gli è stato
  detto in sessione nello stesso giro, senza obiezioni.
- **Perché:** sulla home locale 5 icone del catasto su 7 mancavano, poi avevano misure diverse, e lo stile non era
  quello della tavola (le tre voci in «Bug trovati»).
- **Scartato:** l'icona dei soli conteggi delle tracce, come prima: lo shard le ha avute vuote per un periodo
  («Follow-up»), e non ha mai le icone dei tipi di itinerario.
- **Testo nuovo:**
  > L'icona di ogni card è quella del termine dell'elemento nel filtro di `MAP.filters` del `config.json` con il nome
  > dell'`item_type` del box (`icon_name`), come il filtro dell'app; un termine che lì non ha icona prende quella delle
  > tracce, come prima. Ha lo stile della tav. 1 del wireframe (`.cc-ic`): cerchio pieno nel colore del tipo di
  > percorso con il disegno bianco al centro, grande circa metà del cerchio, e ogni disegno riempie il cerchio allo
  > stesso modo. Il catalogo mostra l'icona solo quando lo shard scriverà in `MAP.filters` il filtro `itinerary-type`
  > con `icon_name`: fino ad allora le sue card sono senza icona, come prima di questo lavoro
  > ([Follow-up](notes.md#2026-12-02--la-webapp-non-mostra-il-box-itinerary-type-il-sito-non-ne-mostra-le-icone)).

### 2026-12-02 — Dev e UAT si verificano alla messa in opera
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** non fatto
- **Decide:** agente
- **Perché:** i due box sono in Nova sul dev e il `config.json` del dev li ha (plan, Task 3, passi 1–2), ma la home
  del dev e quella di UAT li mostrano solo dopo il merge e `scripts/wordpress-up.sh` (Task 5), e su UAT i box si
  creano dopo l'arrivo del lavoro. Alla fine del Task 5 una voce «fatto» chiude il requisito.

### 2026-12-02 — Card del catasto con i nomi dei filtri
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** modificato
- **Decide:** dev: il 02/12 Rubens ha fatto riscrivere dalla sessione «registro-modifiche-import-call» i titoli
  italiani del box `activities` di dev e UAT con i nomi dei filtri, e ha chiesto che il box di UAT abbia lo stesso
  ordine e lo stesso inglese del dev.
- **Perché:** la card ha lo stesso nome del filtro a cui porta: con i nomi della tavola «Sentieri lunghi» portava ai
  sentieri «Trekking».
- **Testo nuovo:**
  > Su dev e UAT la `HOME` dell'app in Nova ha i due box descritti qui sotto, e la home del
  > sito mostra i due caroselli da questi box:
  > - il box `horizontal_scroll` `activities` ha l'ordine della tav. 1 del wireframe e come nomi italiani quelli dei
  >   filtri: `trekking` «Trekking», `hiking` «Escursionismo», `accessible-trails` «Sentieri per tutti», `mtb`
  >   «Mountain bike», `horse` «Equitazione», `nordic-walking` «Nordic Walking», `educational-trails` «Sentieri
  >   didattici». In inglese i nomi che il child usava prima di oc:9018 (Long-distance trails, Day hikes, Horse
  >   riding), per le altre quelli di oggi;
  > - subito sotto, il box `horizontal_scroll` `itinerary-type` ha le 8 tipologie nell'ordine della tavola:
  >   `itinerary-type-transhumance`, `-long-distance`, `-mtb`, `-thematic`, `-spiritual`, `-orienteering`, `-urban`,
  >   `-geomining`. Il `Title` resta vuoto: i nomi dei termini sono già quelli della tavola.

### 2026-12-02 — Messa in opera verificata su dev e UAT
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** fatto
- **Decide:** dev, che il 02/12 ha chiesto di segnare il requisito come fatto dopo la verifica dei due ambienti.
- **Perché:** dev e UAT hanno il plugin 0.10.0 e il child 1.21.37; i due box della `HOME` sono uguali sui due ambienti
  (ordine, `res`, titoli italiani e inglesi), e le due home mostrano i caroselli da questi box
  ([Task 5](notes.md#task-5-messa-in-opera)).

## Divergenze dal piano, task per task

### Task 1: card dai box
2026-12-02. Il nome della card passa da una funzione comune alle due card, `forestas_home_card_name()`: titolo del box
letto con `forestas_home_term_name()` (che usa `wmwp_text()` del plugin) invece di `wmwp_text()` diretto, così `lang`
compare solo quando il nome ripiega su un'altra lingua; un titolo stringa si usa così com'è. Nel test, il ripiego sul
nome del filtro si prova con la prima attività del filtro della copia invece che con `horse`: la copia locale del
`config.json` aveva in `MAP.filters` la sola `hiking`.
- **Scartato:** `wmwp_text()` diretto: sulla pagina italiana metteva `lang="it"` su ogni nome.

2026-12-02. L'icona della card non è più «come oggi» (passo 4): viene dal filtro del `config.json` con il nome
dell'`item_type`, con lo stile della tavola e la misura del disegno sistemata dallo script dei caroselli. Toccati anche
`assets/js/home-carousels.js` e `assets/css/home.css`. Requisito in «Modifiche ai requisiti», cause in «Bug trovati».

### Task 3: box sul dev e verifica nel browser
2026-12-02. La verifica nel browser ha trovato i due bug qui sotto, corretti nel Task 3 con un test in `tests/home.php`
per ciascuno: lo script dei caroselli toglie l'immagine che non si carica, e `forestas_home_card_name()` dà
`lang="it"` al nome italiano che il package copia come inglese. Il passo 4 del piano dava per scontato che con `alt=""`
il browser non disegnasse nulla. Il WordPress locale non si è potuto ridimensionare: la prova a 375px è stata fatta con
la home in un iframe largo 375px. Il passo 5 è fatto in parte (esito sotto).

**Esito della verifica, 2026-12-02** (home locale sul `config.json` del dev, `forestas-child` 1.21.35):
- ordine e nomi dei box su `/` e `/en/`: catasto con le 7 attività e le foto del box, catalogo con le 8 tipologie e il
  segnaposto, nessuna card «Cammini»; «Itinerari dello Spirito e altre Destinazioni» porta ai cammini;
- 375px: due card per carosello, nessuno scorrimento orizzontale della pagina;
- immagine rotta (indirizzo inesistente): resta il segnaposto, senza icona;
- albero di accessibilità: l'immagine non c'è, il nome è letto una volta (heading con il link), numero e
  «sentieri»/«percorsi» separati come prima; sulla pagina inglese i nomi italiani del catalogo hanno `lang="it"`;
- tastiera: link di salto, «Card precedenti», «Card successive», poi le card visibili, come prima;
- axe-core 4.10.2 (regole WCAG 2.0, 2.1 e 2.2, A e AA) su `/`: 0 violazioni sulle due sezioni e su tutta la pagina. Il
  contrasto resta «incomplete» solo su titolo e testo delle due testate sopra la foto (sfondo non leggibile per uno
  pseudo-elemento): non cambiano con questo lavoro, e oc:9005 ne ha misurato il contrasto sui pixel. I testi delle card
  passano (30 elementi);
- VoiceOver vero in Safari (comandato con l'AppleScript di VoiceOver, come in oc:9005), catasto su `/` e catalogo su
  `/en/`: per ogni card «<nome> articolo», l'etichetta del tipo, «livello intestazione 3 link <nome>», «140 sentieri» /
  «58 routes», «fine di <nome> articolo»; l'immagine non si legge; dopo la quinta card si passa alla sezione dopo
  (le card fuori vista sono nascoste da Slick, come prima). Su una delle quattro letture del catalogo, alla quinta card
  il cursore è uscito verso i pulsanti di Safari; nelle altre tre la stessa card è letta come le altre, e il suo markup
  è identico a quello della quarta: un'incertezza di tempi di VoiceOver, non della pagina.

### Task 5: messa in opera
2026-12-02. Il box `itinerary-type` di UAT (passo 5) lo ha creato la sessione «registro-modifiche-import-call», a cui
Rubens ha affidato le modifiche a mano in Nova su dev e UAT; la stessa sessione ha allineato al dev ordine e inglese
del box `activities` di UAT. Il meta `_forestas_home_card_order` (passi 3 e 6) non c'era né sul dev né su UAT. Sul dev,
dopo il deploy, anche `bin/wordpress-config.sh allinea`, chiesto da Rubens: «STATO allineato». Su UAT, finché l'import
lanciato da un collega alle 16:14 non ha riempito le icone vuote di 5 attività (il codice che le assegna, oc:9080, è
arrivato su UAT con lo stesso merge in `main`), il catasto aveva l'icona su 2 card su 7.

### Task 6: documentazione
2026-12-02. Fatta durante la review interna invece che in `update-context` dopo la review: per regola del dev una
pagina superata dal codice è un bloccante subito (review di wp-forestas, primo giro). Knowledge 9005, howto della home
(con il passo dei box in Nova, il `base-config.json` e la cancellazione del meta `_forestas_home_card_order`) e la
riga «Home del sito» del `CLAUDE.md`. La procedura dei box sta nella howto della home, non in una pagina a sé: è un
passo della stessa messa in opera.

## Bug trovati

### 2026-12-02 — Icona dell'immagine rotta sopra il segnaposto
Con un `image_url` che non si carica, Chrome disegnava l'icona dell'immagine rotta in alto a sinistra della card: con
`alt=""` la nasconde solo se l'immagine non ha misure, e quella della card ha `width` e `height` al 100%. Ora
`assets/js/home-carousels.js` toglie l'immagine all'evento `error` (ascolto in cattura sul documento) e, per quelle già
fallite prima dello script, quando `decode()` la rifiuta; resta il segnaposto della card. Si usa `decode()` e non solo
`naturalWidth` a 0 perché nel browser un SVG senza misure si carica e `decode()` lo accetta.
- **Scartato:** l'immagine come sfondo CSS sopra il segnaposto: niente icona rotta senza JS, ma si perdono il
  caricamento differito (`loading="lazy"`) e l'ingrandimento al passaggio del mouse delle altre card.

### 2026-12-02 — Nome italiano senza `lang` sulla pagina inglese
Sulla pagina inglese le 8 card del catalogo mostravano il nome italiano senza `lang="it"`. Prima di questo lavoro il
nome veniva dal termine, che ha solo l'italiano, e il ripiego metteva `lang="it"` (WCAG 3.1.2). Il box ha invece
`en` uguale all'italiano (causa in «Follow-up»). Ora `forestas_home_card_name()` dà la `lang` del nome dello shard a
un titolo identico a quel nome, quando il nome dello shard ripiega su un'altra lingua: «Mountain Bike», uguale nelle
due lingue ma con il termine tradotto, resta senza `lang`.
- **Scartato:** confrontare `en` con `it` del box: «Mountain Bike» avrebbe preso `lang="it"`.

### 2026-12-02 — Icone mancanti nel catasto
Sulla home locale 5 card del catasto su 7 erano senza icona (trekking, hiking, mtb, horse, nordic-walking; le avevano
solo accessible-trails ed educational-trails). L'icona veniva da `taxonomyIcons` della copia delle tracce, e la copia
scaricata dallo shard del dev il 02/12 alle 12:10 UTC ha quelle 5 senza `icon_name` (dettagli in «Follow-up»). Il box
`horizontal_scroll` non ha un campo icona (in Nova: elemento, titolo, immagine). Ora
`forestas_home_activity_cards()` prende l'icona del termine nel filtro Attività del `config.json` (`icon_name`, le
stesse del filtro dell'app) con `forestas_home_filter_icons()`, e ripiega sulle tracce per un termine che lì non ce
l'ha; il test in `tests/home.php` prova i due casi. Il catalogo legge allo stesso modo il filtro con il nome del suo
`item_type`, `itinerary-type`: oggi lo shard non lo scrive e le tracce hanno le icone delle sole attività, quindi le
card restano senza icona come prima, e la mostrano quando il filtro ci sarà (dev, 02/12; test con un filtro di prova).

### 2026-12-02 — Icone di misure diverse
Con le icone tornate, le 7 del catasto sembravano di misure diverse (screenshot del dev). Ogni icona del set dello
shard ha il viewBox `0 0 1024 1024`, ma il disegno ne occupa una parte diversa: misurato nel browser, lo stivale
1024×904, l'escursionista 696×820, la carrozzina 648×776, il sentiero didattico 716×724. Ora `home-carousels.js`
stringe il viewBox sul disegno (`getBBox()`), in un quadrato centrato: ogni icona arriva a 40px sul lato più lungo
(misurato dopo: 40×35, 34×40, 33×40, 40×29, 40×40, 32×40, 40×40). Lo stivale resta più pieno perché è disegnato pieno,
la carrozzina a linee. Senza JavaScript le icone restano come le dà il plugin.
- **Scartato:** misure scritte per ogni icona nel CSS: sono icone dello shard, e un'icona nuova scelta in Nova
  resterebbe fuori.

### 2026-12-02 — Icone con uno stile diverso dalla tavola
Le icone delle card erano il solo disegno, nel colore del tipo di percorso. Nella tavola 1 del wireframe (`.cc-ic`)
sono un cerchio pieno nel colore del tipo di percorso (`currentColor`, `#DE1B0D` per i sentieri, `#58810B` per gli
itinerari) con il disegno bianco al centro: misurato sui 17 disegni della tavola, il lato lungo occupa fra il 39% e il
63% del diametro, di solito intorno al 50%. Ora `.forestas-home-cc__icon` in `assets/css/home.css` è un cerchio di
2.5rem con `background: var(--c)`, disegno bianco e `padding: .625rem`: misurato nel browser, cerchio di 40px e disegno
di 20px sul lato lungo, per tutte e 7 le icone. Un controllo in `tests/home.php` legge la regola. Child 1.21.37.

## Decisioni

### 2026-12-02 — Il child controlla la funzione del plugin, non la versione
`forestas_home_scroll_items()` usa `function_exists( 'wmwp_app_home_scroll' )`; `FORESTAS_HOME_WMWP_MIN_VERSION` resta
`0.8.0`.
- **Scartato:** alzare la soglia a `0.10.0`: con un plugin vecchio sparirebbero tutte le sezioni della home che usano il
  plugin (stato della rete, aree, POI), non solo le due che leggono i box.

## Follow-up

### 2026-12-02 — La webapp non mostra il box `itinerary-type`, il sito non ne mostra le icone
wm-core (`develop`, `conf.selector.ts`) mostra un box `horizontal_scroll` della `HOME` solo se `MAP.filters` ha un
filtro con lo stesso `item_type`, e lo shard non scrive in `MAP.filters` i filtri delle famiglie di `taxonomy_terms`
(wm-package `AppConfigService::config_section_map()`: solo `activities`, `layers`, `poi_types`, `poi_type`,
`track_duration`, `track_distance`). Il sito mostra il box, la webapp no: per un risultato uguale serve il filtro
`itinerary-type` in `MAP.filters` (lato shard) oppure un controllo diverso in wm-core. Lo stesso filtro, con
`icon_name` nelle opzioni come quello delle attività, porterebbe le icone nelle card del catalogo del sito: un termine
di `taxonomy_terms` ha il campo `icon` in Nova (`TaxonomyTerm`), ma lo shard non lo scrive in nessun dato che il sito
legge (i `terms` delle tracce hanno `identifier`, `name` e `pivot_properties`; `taxonomyIcons` ha solo le attività).
Lacuna dello shard: resta qui finché il dev non decide a chi mandarla.

### 2026-12-02 — Il box scrive il nome italiano come inglese
Per un termine senza il nome inglese, wm-package salva nel box `title` con `en` uguale all'italiano:
`ConfigHomeResolver::normalizeTaxonomyTitle()` riceve `$term->name`, che per un campo traducibile è già la stringa
della lingua corrente, e la copia in `it` ed `en`. Sul dev succede alle 8 tipologie del catalogo (il termine
`itinerary-type-transhumance` ha solo `{"it": "Vie della Transumanza"}`, il box `{"it": …, "en": …}` con lo stesso
testo). Il sito ha un ripiego (bug qui sopra); la webapp mostra il testo italiano come inglese. Per un risultato pulito
il package dovrebbe passare `getTranslations('name')`. Lacuna dello shard: resta qui finché il dev non decide a chi
mandarla.

### 2026-12-02 — Il config.json del dev non si è aggiornato dopo il salvataggio in Nova
Dopo il salvataggio dei box nella Home dell'App 1 del dev (alle 13:16:40, `updated_at`; `config_home` nel database era
giusto), `api/app/webmapp/1/config.json` ha servito la versione vecchia per oltre due minuti. Una chiamata a
`api/app/webmapp/1/base-config.json` l'ha rigenerato. `AppObserver::saved()` riscrive il file in modo sincrono
(`writeAppConfigOnAws()`): la causa non l'ho cercata. Per UAT il passo è nel piano (Task 5, passo 5). Lacuna dello
shard: resta qui finché il dev non decide a chi mandarla.

### 2026-12-02 — Le tracce dello shard del dev hanno avuto icone vuote per 5 attività
Nella copia delle tracce scaricata dallo shard del dev il 02/12 alle 12:10 UTC (776 tracce), `taxonomyIcons` di
trekking, hiking, mtb, horse e nordic-walking non ha `icon_name`. Alle 13:38 UTC `api/v2/elasticsearch` del dev le dà
tutte e 7 (`txn-trekking`, `txn-hiking`, `txn-mtb`, `txn-horse-riding`, `txn-nordic-walking` e le due di prima), come
il filtro Attività del `config.json`: lo shard le ha avute vuote per un periodo, e un sito che scarica le tracce in
quel momento le perde fino al rinnovo dopo. Il sito ora prende l'icona dal `config.json` (bug qui sopra); la causa
nello shard non l'ho cercata. Lacuna dello shard: resta qui finché il dev non decide a chi mandarla.

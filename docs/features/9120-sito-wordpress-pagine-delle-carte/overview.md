> Ticket: oc:9120
> Stato: chiusa il 2026-12-10 · approvata il 2026-12-10

# Sito WordPress: pagine delle carte

Parte di Forestas (child `forestas-child` e `config/`). La parte generica (righe pagina base ↔ overlay in «Detail
pages», indirizzi delle aree, link delle mappe delle aree, griglia fissata su un'area) è nel plugin: `wp-package`,
`docs/features/9120-sito-wordpress-pagine-delle-carte/overview.md`.

## Cosa cambia

- **`/carte/`** (in inglese `/en/carte/`): nasce la pagina «Carte», che mostra esattamente la sezione «Aree
  territoriali» della home: titolo, mappa delle 39 aree a cinque fasce, card dell'area scelta, legenda, elenco.
- **`/carte/<area>`** (in inglese `/en/carte/<area>`), per ognuna delle 39 aree: la pagina dell'area come su Drupal
  (`/carte/sarcidano`), con testata, titolo, descrizione, breadcrumb, filtri e l'elenco dei percorsi dell'area.
- **Home**: il pulsante «Vedi i percorsi dell'area» della card, e i link dell'elenco, portano a `/carte/<area>` invece
  che alla mappa interattiva.

## Perché

Decisioni del dialogo con il dev (10/12):

- **Come Drupal**: indirizzi `/carte/<slug>` (anche in inglese, `/en/carte/<slug>`); la pagina dell'area ha il suo elenco
  di percorsi con i filtri, come `/carte/sarcidano` (12 per pagina). Questa scelta supera la «pagina di sintesi» del
  resoconto della riunione del 12/08 (§ 5, «Pagine di area»: riepilogo con «numeri, enti, comuni, provincia, incroci»,
  elenco delegato alla ricerca) e della tav. 9 del wireframe di oc:8783 («Pagina di sintesi, non un elenco», approvata
  con i wireframe il 23/09, verbale n. 3 § 7). La sintesi non è mai stata disegnata (la tav. 9 ha solo una scheda di
  testo) e la sua definizione viene da una riunione di agosto; la motivazione dei duplicati scritta nella nota della
  tav. 9 non ha una fonte rintracciabile. Il verbale n. 2 (17/09, § 4.2) chiede «Un solo template» per l'area
  territoriale, valido anche per le future «Carte»: resta valido.
- **`/carte` è la sezione della home**: stessa mappa, stessa card, stesso elenco.
- **La card porta alla pagina dell'area, anche in home** (prima andava alla mappa interattiva, scelta del 30/11): un
  solo comportamento per tutte le mappe delle aree.
- **Nessuna voce di menu nuova**: il menu concordato con Forestas ha sette voci senza Carte (oc:8783), e anche su Drupal
  nessun menu collega `/carte`. Si arriva a `/carte` dalla breadcrumb delle pagine delle aree.
- **Pagina base e overlay li impone il child**, come la pagina dei POI (`inc/dettaglio.php`): la pagina nasce dallo script
  delle pagine con un id diverso per ambiente, e l'indirizzo dell'overlay cambia fra dev (`2.geojson`) e UAT
  (`3.geojson`). Dev, UAT e un sito ricreato funzionano senza passi a mano.
- **Dati dallo shard** (regola del `config.json`): nome, descrizione e foto dell'area sono quelli del layer, i percorsi
  quelli della copia delle tracce del plugin.
- **Gli indirizzi delle zone di Drupal si annotano, i redirect si decidono dopo**: Drupal ha 34 indirizzi
  `/carte/<slug>`, uno per zona delle carte escursionistiche, non per area dello shard. I 14 con lo slug di un'area
  funzionano da soli, per esempio `/carte/supramontes`, l'indirizzo che Forestas ha linkato per i pannelli di Oliena.
  Per gli altri 20 il redirect si farà, se serve, per quelli necessari. Elenco completo in `notes.md`.

## Punto di partenza

- `/carte/` risponde 404 su dev; `config/pagine.json` non ha una pagina «carte».
- `themes/forestas-child/inc/home.php`: la sezione «Aree territoriali» chiama `wmwp_area_map()` con l'overlay del
  riquadro «Contenuti della home» (`area_overlay`; vuoto = il primo dell'app, oggi «Aree geografiche») e il titolo
  `areas_title`. Il filter `wmwp_area_map_config` dà fasce, etichette e il link `/mappa-interattiva/?layer=<id>`.
- `themes/forestas-child/inc/dettaglio.php`: il child impone le opzioni dei dettagli del plugin (`pre_option_…`).
- `themes/forestas-child/inc/listings.php`: griglie delle pagine d'elenco (oc:9003) con faccette e nomi del conteggio.
- Dati (dev e UAT, 10/12): 39 aree nell'overlay «Aree geografiche», nome in italiano e in inglese; descrizione solo in
  italiano per 38 su 39, 34 troncate con «...»; foto per 35 (sul dev l'originale di Geohub, con la conversione
  1440×500; su UAT l'originale è la versione 400×200). Sul dev «Coros» non ha percorsi.
- Drupal: `/carte` «Territori della Sardegna», 34 zone; `/carte/<slug>` con testata, descrizione, filtri ed elenco dei
  sentieri. Le zone sono i termini del vocabolario `zona_geografica`, e lo slug è il loro `field_slug`. Dei 34 slug, 14
  coincidono con lo slug del nome di un'area, su dev e su UAT.

## Requisiti

- <a id="r1"></a>**R1** — `/carte/` e `/en/carte/` esistono: pagina «Carte» creata da `config/pagine.json`, slug `carte`
  nelle due lingue come Drupal, titolo «Territori della Sardegna» come Drupal (in inglese «Territories of Sardinia»).
  Mostra esattamente la sezione «Aree territoriali» della home: titolo del riquadro della Home, mappa, card, legenda ed
  elenco, sullo stesso overlay.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `[forestas_areas] contiene la sezione della home`
- <a id="r2"></a>**R2** — In home e in `/carte` la card dell'area e l'elenco delle aree portano a `/carte/<area>` nella
  lingua della pagina.
  - Verifica: wp-package tests/php/area-map-render.php › `link ai percorsi della prima area`
- <a id="r3"></a>**R3** — `/carte/<area>` e `/en/carte/<area>` esistono per ogni area dell'overlay e mostrano, come Drupal:
  testata con la foto dell'area (senza foto, la testata senza immagine), titolo `<h1>` con il nome, descrizione dello
  shard (sulla pagina inglese con `lang="it"` finché l'inglese manca), breadcrumb Home › Carte › nome dell'area.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `pagina inglese: descrizione italiana con lang, nome senza`
- <a id="r4"></a>**R4** — Sotto, i filtri dei percorsi della ricerca tranne quello delle aree geografiche e la griglia dei
  percorsi dell'area, 12 per pagina, con il campo «cerca», il nome del conteggio e lo stato nell'indirizzo come le pagine
  d'elenco di oc:9003.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `griglia dell'area: 12 per pagina, senza layer`
- <a id="r5"></a>**R5** — La riga «pagina Carte ↔ overlay della mappa della home» la impone il child: nel pannello del
  plugin si vede disattivata, e su dev, UAT e un sito ricreato funziona senza passi a mano.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `riga imposta: pagina carte e overlay della home`
- <a id="r6"></a>**R6** — Il menu non cambia; dalla pagina di un'area si torna a `/carte` dalla breadcrumb.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `breadcrumb: Home › Carte › area`
- <a id="r7"></a>**R7** — [UX] Un'area senza percorsi (oggi Coros, su dev e UAT) ha la sua pagina: al posto della
  griglia un messaggio che lo dice e il link a `/carte`. La sua card resta senza pulsante, come oggi, e la pagina resta
  fuori dalla sitemap finché l'area non ha percorsi.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `0 percorsi: messaggio e link alle aree, nessuna griglia`
- <a id="r8"></a>**R8** — Il child usa le funzioni nuove del plugin solo se ci sono (controllo per funzione): fra
  l'aggiornamento del child e quello del plugin home e `/carte` mostrano la sezione delle aree con i link di oggi (mappa
  interattiva) e `/carte/<area>` non esiste ancora, senza errori. `WP_PACKAGE_REF` di `docker/scripts/init-wordpress.sh` al commit del plugin con questo
  lavoro.
  - Verifica: [init-wordpress.sh](../../../docker/scripts/init-wordpress.sh) › `WP_PACKAGE_REF=75ff2f75dd5e1d14c9f904d9f34c049d6e588e6f`
- <a id="r9"></a>**R9** — [UX] Controllo WCAG 2.2 AA fatto da chi sviluppa su `/carte` e su una pagina d'area, in italiano e
  in inglese, con tastiera e VoiceOver, sotto i 600px e da desktop (breadcrumb con la pagina corrente segnata, testata
  senza salti di impaginazione); ciò che non va si corregge in questo lavoro. Esito in `notes.md`.
  - Verifica: a mano — Claude, 2026-12-10: tastiera, VoiceOver, 375 e 1440 px, IT ed EN su `/carte` e tre pagine
    d'area; esito in [notes.md](notes.md#accessibilità-di-carte-e-delle-pagine-delle-aree)
- <a id="r10"></a>**R10** — Funziona su dev e su UAT con i dati veri; pagina di conoscenza, procedura di messa in opera e,
  se la sequenza cambia, `docs/howto/ricreare-wordpress-da-zero.md` aggiornati.
  - Verifica: a mano — Claude, 2026-12-10: messa in opera e controlli su dev e UAT, esito in
    [notes.md](notes.md#messa-in-opera-e-verifica-su-dev-e-uat)

## Rischi

- **Codici QR dei pannelli**: sui pannelli ci sono QR verso indirizzi che raggruppano i sentieri di un territorio
  (il referente di Forestas, riunione SAL del 01/04; pannelli di Oliena del 2023). Quali indirizzi e quanti non risulta. Dei 34
  indirizzi `/carte/<slug>` di Drupal, 20 non hanno un'area con lo stesso slug e al lancio risponderebbero 404 senza
  un redirect. I 14 che coincidono mostrano l'area dello shard, che non ha per forza gli stessi percorsi della zona:
  Supramontes ne ha 90 su Drupal e 109 nello shard.
- **Un nome d'area che cambia cambia l'indirizzo, senza storico** (l'import riscrive le aree): un link o un QR verso il
  vecchio indirizzo risponde 404.
- **Foto su UAT**: finché l'originale è 400×200, la testata a tutta larghezza è sgranata; sul dev c'è già l'originale.
- **Pagine da `config/pagine.json`**: una pagina creata resta pubblicata anche se la si toglie dal file.
- **Senza la copia del `config.json`** le pagine delle aree rispondono 503, come i dettagli, non 404.

Restano aperti tutti e cinque, e stanno dove si ritrovano: QR e indirizzi di Drupal nell'elenco di `notes.md` e nella
pagina di conoscenza [9120-pagine-delle-carte.md](../../knowledge/9120-pagine-delle-carte.md), «Da sapere», con il nome
d'area che cambia e la foto su UAT (che si risolve con l'import della foto originale, oc:9105); le pagine che restano
pubblicate sono il comportamento di tutte le pagine di `config/pagine.json`, già annotato nelle note di
oc:9003 ([notes.md](../9003-sito-wordpress-pagine-sentieri-itinerari-cammini-punti-di-interesse-e-carte/notes.md)); il 503 è quello dei
dettagli, nel `README.md` del plugin.

## Out of scope

- Redirect dagli indirizzi delle zone di Drupal (`/carte/<slug>`): l'elenco è in `notes.md`, quelli necessari si fanno
  dopo. La corrispondenza fra le 34 zone e le 39 aree è ancora aperta (oc:8783).
- I 16 PDF delle carte di Drupal (tipo `carta`): dove vanno è da decidere (tag 692).
- Le «Carte» del wireframe, poligoni dei progetti di sentieristica dei comuni: nome, fornitore e numero ancora aperti.
- Descrizioni troncate, solo in italiano, e foto mancanti delle aree: vengono da Geohub (tag 692, «Dati»).
- Una voce di menu o un link dalla home verso `/carte`.

## Moduli toccati

Toccati, repo `wp-forestas` (da git, rispetto a `develop`):

- `config/pagine.json` (pagina «carte»), `config/post.json` (`template-pagina-aree`), `docker/scripts/config/pagine.php`
  (chiave `testata` per una pagina senza nid).
- `themes/forestas-child/inc/carte.php` e `wp-package/area.php` (nuovi): sezione delle aree in `/carte`, riga pagina ↔
  overlay imposta al plugin, testata, descrizione e griglia della pagina dell'area.
- `themes/forestas-child/inc/home.php` (sezione delle aree condivisa con `/carte`, nome del modulo di ricerca),
  `inc/listings.php` (griglia dell'area), `inc/pagine-statiche.php` (colore di `/carte`), `functions.php`.
- Fuori dai task, dal giro di accessibilità chiesto dal dev (voce fra le divergenze di `notes.md`): `inc/dettaglio.php`,
  `inc/search.php`, `wp-package/poi.php`, `wp-package/track.php` (testi alternativi delle foto),
  `assets/js/home-slider.js`, `assets/js/home-carousels.js`, `assets/css/home.css`, `style.css`.
- Test: `tests/carte.php` (nuovo), `tests/dettaglio.php`, `tests/home.php`, `tests/search-facets.php`.
- Documenti: `docs/knowledge/9120-pagine-delle-carte.md` e `docs/howto/messa-in-opera-delle-carte.md` (nuovi),
  `docs/howto/ricreare-wordpress-da-zero.md`, knowledge 8757, 8969, 9003 e 9005, `CLAUDE.md` (indice).
- `docker/scripts/init-wordpress.sh`: `WP_PACKAGE_REF` al commit di `wp-package` 0.11.0 su `main` (`75ff2f7`).

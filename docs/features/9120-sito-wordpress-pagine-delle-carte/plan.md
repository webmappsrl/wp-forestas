> Ticket: oc:9120
> Stato: seguito, con 6 divergenze annotate in notes.md

# Sito WordPress: pagine delle carte — piano di implementazione (wp-forestas)

> **Per chi esegue:** usare superpowers:subagent-driven-development o superpowers:executing-plans, task per task. I
> passi sono caselle (`- [ ]`). **Nessun commit automatico:** i passi «Commit» sono istruzioni per il dev.

**Goal:** `/carte/` mostra la sezione «Aree territoriali» della home; `/carte/<area>` mostra testata, titolo,
descrizione, breadcrumb e la griglia dei percorsi dell'area; le card delle aree portano lì, in italiano e in inglese.

**Architecture:** la pagina «Carte» nasce da `config/pagine.json` con un template nuovo, `aree` (us_content_template
`template-pagina-aree`: testata solo titolo più `[forestas_areas]`). `inc/carte.php` impone al plugin la riga «pagina
Carte ↔ overlay della mappa della home» con il filter `wmwp_area_page_rows` e disegna la sezione con la stessa
funzione della home. La pagina dell'area è `wp-package/area.php`, template del child sopra quello del plugin, con la
griglia `[wmwp_tracks_grid id="area" area="<id>"]` configurata in `inc/listings.php`. I link delle card li cambia il
plugin: `inc/home.php` non cambia.

**Tech Stack:** WordPress child di Impreza, PHP 8.3, WPML, test con `wp eval-file`, Playwright e VoiceOver per le prove
nel browser.

**Spec:** [overview.md](overview.md) e l'overview gemella in `wp-package`; il piano del plugin
(`wp-package/docs/features/9120-sito-wordpress-pagine-delle-carte/plan.md`) definisce le interfacce usate qui:
filter `wmwp_area_page_rows`, `wmwp_area_current()`, `WMWP_AREA_GRID_ID`, attributo `area` della griglia, dati
dell'area (`id`, `name`, `name_lang`, `description`, `description_lang`, `photo{url, large, thumbnail}`, `count`,
`page`, `page_url`).

## Global Constraints

- Identificatori in inglese; commenti, docs e commit in italiano; scope `oc:9120`. Nessun commit durante l'esecuzione.
- Nessun id di layer, url di overlay o nome d'area scritto nel child: l'overlay è quello del riquadro «Contenuti della
  home» (`area_overlay`) o il primo dell'app.
- Il child usa una funzione o costante nuova del plugin solo dentro `function_exists()` / `defined()`: nessun aumento
  di `FORESTAS_WMWP_MIN_VERSION` né di `FORESTAS_HOME_WMWP_MIN_VERSION` ([R8](overview.md#r8)).
- Testi con `forestas_testo( 'italiano', 'inglese' )`.
- Test che toccano option, post meta o pagine vere li ripristinano anche su errore (`set_exception_handler`, come
  `themes/forestas-child/tests/search-facets.php`). Comando:
  `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/<file>.php`.
- Dopo ogni modifica di CSS o JS del child: Version di `style.css` alzata e `?ver=` servito controllato.
- `us_content_template` scritto a mano in `config/post.json` e creato anche nel sito locale con la stessa chiave, come
  `template-pagina-griglia` di oc:9003; `git diff config/` prima di ogni commit (repo pubblico).
- 12 card per pagina nella griglia dell'area.

## Review Focus

- **Pagina «carte» non ancora creata** (sito aggiornato prima di `pagine --conferma`): nessuna riga, le card restano
  verso la mappa interattiva — test nel Task 1.
- **Overlay della home cambiato** nel riquadro «Contenuti della home»: riga, `/carte` e card seguono l'overlay nuovo
  — test nel Task 1.
- **Pagina inglese**: titolo «Territories of Sardinia» in breadcrumb, descrizione italiana con `lang="it"` — test nel
  Task 3.
- **Area senza foto o con 0 percorsi**: testata senza immagine e senza salti; messaggio con il link a `/carte` al posto
  della griglia — test nel Task 3.
- **Plugin vecchio con child nuovo** (fra `git pull` e `wordpress-up.sh`): home e `/carte` con i link di oggi, nessun
  errore — prova nel Task 4.

---

### Task 1: riga imposta, sezione delle aree e griglia dell'area

> ⚠️ Eseguito con differenze: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 1.

Copre [R2](overview.md#r2) (insieme al plugin), [R5](overview.md#r5), [R6](overview.md#r6) e la configurazione di
[R4](overview.md#r4).

**Files:**
- Create: `themes/forestas-child/inc/carte.php`
- Modify: `themes/forestas-child/functions.php` (include dopo `home-admin`), `themes/forestas-child/inc/listings.php`
  (`forestas_listing_config()`, righe 108–128), `themes/forestas-child/inc/dettaglio.php` (`forestas_dettaglio_percorso()`,
  righe 266–281: `'area' => 'carte'` fra le chiavi)
- Test: `themes/forestas-child/tests/carte.php`

**Interfaces:**
- Consumes: filter `wmwp_area_page_rows`, `WMWP_AREA_GRID_ID` (piano del plugin, Task 1 e 5); `forestas_home_areas_html()`,
  `forestas_home_option()`, `forestas_pagina_per_chiave()`, `forestas_search_track_facets()`,
  `forestas_listing_search_texts()`.
- Produces:
  - `forestas_areas_overlay_url(): string` — `forestas_home_option( 'area_overlay' )`, se vuota l'url di
    `wmwp_app_overlays( <lingua corrente> )[0]`, '' senza dati.
  - `forestas_areas_row( int $page, string $overlay ): ?array{page: int, overlay: string}` — null se uno dei due è vuoto.
  - `forestas_areas_page_rows( array $rows ): array` — sul filter `wmwp_area_page_rows`: aggiunge
    `forestas_areas_row( forestas_pagina_per_chiave( 'carte' ), forestas_areas_overlay_url() )` quando non è null.
  - Shortcode `[forestas_areas]` → `forestas_home_areas_html()`.
  - `forestas_listing_area_config(): array` — `type` `tracks`, `facets` = `forestas_search_track_facets()` (tutte,
    «Tipo di percorso» compreso: la faccetta dell'overlay dell'area la toglie il plugin), `per_page` 12, `nouns`
    «%s percorso» / «%s percorsi» («%s route» / «%s routes»), `search_label` «Cerca un percorso» / «Search for a route»,
    `placeholder` quello dei percorsi (`forestas_listing_search_texts( 'sentiero' )['placeholder']`); niente `layer`.
    `forestas_listing_config()` la restituisce per `$id === WMWP_AREA_GRID_ID` quando la costante è definita.
  - `forestas_dettaglio_percorso( 'area', $name )` → «Home › <titolo della pagina carte> › <nome>».

- [x] **Step 1: test che falliscono** — `tests/carte.php`. Il test crea una pagina pubblicata con
  `_wpf_pagina = carte` se non c'è (prima di ogni chiamata a `forestas_pagina_per_chiave()`, che ha una cache statica) e
  la cancella alla fine; salva e rimette il meta `area_overlay` della Home. Casi:
  - `forestas_areas_row( 0, 'https://x/2.geojson' )` e `forestas_areas_row( 5, '' )` → null;
  - `apply_filters( 'wmwp_area_page_rows', [] )` → una riga con la pagina «carte» e `forestas_areas_overlay_url()`;
    con `area_overlay` impostato a un altro overlay della copia → la riga ha quell'url;
  - `do_shortcode( '[forestas_areas]' ) === forestas_home_areas_html()`;
  - `wmwp_grid_config( WMWP_AREA_GRID_ID )`: `per_page` 12, una faccetta con chiave `type`, una `from_overlays`,
    nessun `layer`; la configurazione di `sentieri` resta quella di oggi;
  - `forestas_dettaglio_percorso( 'area', 'Sarcidano' )` contiene il link alla pagina «carte» con il suo titolo e
    `<span aria-current="page">Sarcidano</span>`.
- [x] **Step 2:** test → `FAIL`.
- [x] **Step 3:** scrivere `inc/carte.php`, l'include, il ramo di `forestas_listing_config()` e la chiave della breadcrumb.
- [x] **Step 4:** test → `PASS`; `tests/home.php`, `tests/listings.php`, `tests/dettaglio.php` → `PASS`.
- [x] **Step 5: Commit** (fatto il 10/12 in un commit unico per repo, `db07ced`, su richiesta del dev): `feat(oc:9120): riga Carte ↔ overlay della home e griglia dell'area`

### Task 2: pagina «Carte» da `config/pagine.json`

> ⚠️ Eseguito con differenze: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 2.

Copre [R1](overview.md#r1).

**Files:**
- Modify: `config/pagine.json` (voce nuova), `config/post.json` (us_content_template `template-pagina-aree`: copia di
  `template-pagina-griglia` con `[forestas_areas]` al posto di `[forestas_listing]`), `docker/scripts/config/pagine.php`
  (righe 105–121: per una pagina senza nid, `testata` di `config/pagine.json`, se c'è, sostituisce quella della pagina
  di `testata_da`)

**Interfaces:**
- Produces: voce
  `{ "chiave": "carte", "nid": null, "testata_da": "sentieri", "testata": "titolo", "titolo": { "it": "Territori della Sardegna", "en": "Territories of Sardinia" }, "sottotitolo": { "it": "", "en": "" }, "template": "aree", "slug": { "it": "carte", "en": "carte" } }`
  — testata «Solo titolo centrato» (`_wpf_testata = titolo`), come `/carte` di Drupal, che ha il solo titolo.

- [x] **Step 1:** modificare i tre file; creare il template anche nel sito locale con `_wp_forestas_chiave` =
  `template-pagina-aree`.
- [x] **Step 2:** `bin/wordpress-config.sh pagine` (prova) → la sola differenza è la pagina «carte» nuova, in italiano
  e in inglese, con template `aree` e testata `titolo`.
- [x] **Step 3:** `bin/wordpress-config.sh pagine --conferma`, poi di nuovo la prova → nessuna differenza;
  `bin/wordpress-config.sh applica` (prova) → nessuna differenza.
- [x] **Step 4:** nel browser `/carte/` e `/en/carte/`: titolo «Territori della Sardegna» / «Territories of Sardinia»
  e sotto la sezione identica a quella della home (titolo del riquadro, mappa, card, legenda, elenco).
- [x] **Step 5:** `git diff config/` senza segreti.
- [x] **Step 6: Commit** (fatto il 10/12 in un commit unico per repo, `db07ced`, su richiesta del dev): `feat(oc:9120): pagina Carte con la sezione delle aree territoriali`

### Task 3: template della pagina dell'area

> ⚠️ Eseguito con differenze: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 3.

Copre [R3](overview.md#r3), la griglia di [R4](overview.md#r4) e [R7](overview.md#r7).

**Files:**
- Create: `themes/forestas-child/wp-package/area.php`
- Modify: `themes/forestas-child/inc/carte.php`, `themes/forestas-child/inc/dettaglio.php` (enqueue righe 1136–1147:
  `dettaglio.css`, senza `dettaglio.js`, anche quando `function_exists( 'wmwp_area_current' ) && wmwp_area_current()`),
  `themes/forestas-child/assets/css/dettaglio.css`, `themes/forestas-child/style.css` (Version)
- Test: `themes/forestas-child/tests/carte.php`

**Interfaces:**
- Consumes: `wmwp_area_current()`, `WMWP_AREA_GRID_ID`, dati dell'area (piano del plugin, Task 2);
  `forestas_dettaglio_percorso()`, `forestas_dettaglio_lingua()`.
- Produces:
  - `forestas_area_hero_html( array $area ): string` — `<header class="wm-hero">` come `wp-package/track.php`
    (righe 72–113) ma senza `data-wm-hero` e senza credits: `<img class="wm-hero__img">` con `photo['large']`,
    `alt=""`, `width="1440" height="500"`, `fetchpriority="high"`; senza foto la classe `wm-hero--senza-foto` e nessuna
    immagine; `<h1 class="wm-hero__tit">` col nome, con `lang` quando `name_lang` non è la lingua della pagina.
  - `forestas_area_body_html( array $area ): string` — descrizione in `<p>` (con `lang` come sopra), poi la griglia
    `[wmwp_tracks_grid id="<WMWP_AREA_GRID_ID>" area="<id>"]`; con `count === 0`, al posto della griglia «In quest'area
    non ci sono ancora percorsi.» / «There are no routes in this area yet.» e il link «Vedi tutte le aree» / «See all
    areas» a `page_url`.
  - `wp-package/area.php`: `wmwp_template_header()`, testata, breadcrumb `forestas_dettaglio_percorso( 'area', $area['name'] )`,
    corpo, `wmwp_template_footer()`.

- [x] **Step 1: test che falliscono** — in `tests/carte.php`, con array d'area scritti nel test (le chiavi del plugin):
  - con foto: `forestas_area_hero_html()` ha `<img` con `width="1440"`, `height="500"`, `alt=""` e `<h1` col nome;
    senza foto `wm-hero--senza-foto` e nessun `<img`;
  - su una pagina inglese (`do_action( 'wpml_switch_language', 'en' )`) con `description_lang` `it`:
    `<p lang="it">`; il nome senza `lang`;
  - `count` 0: il messaggio e il link a `page_url`, nessuna griglia; con `id` e `count` di un'area vera della copia
    locale che ha percorsi (la prima di `wmwp_app_overlays( 'it' )[0]['areas']` con un numero in `wmwp_tracks_counts()`):
    l'HTML della griglia del plugin con le sue card, non il messaggio (prima di ogni chiamata `wmwp_grid_rendered( false )`,
    perché il plugin ne disegna una per pagina).
- [x] **Step 2:** test → `FAIL`.
- [x] **Step 3:** scrivere le due funzioni, il template, l'enqueue e lo stile (testata piccola come `sase-hero--sm`
  di Drupal, descrizione nella colonna del contenuto, spazio fra descrizione e filtri); alzare Version.
- [x] **Step 4:** test → `PASS`; nel browser `/carte/sarcidano/` e `/en/carte/sarcidano/` confrontate con le pagine
  di Drupal (`sardegnasentieri.it/carte/sarcidano`): testata, titolo, descrizione, breadcrumb, filtri a sinistra e
  griglia; il numero della griglia è quello della card in home; `?ver=` del CSS è la Version nuova.
- [x] **Step 5: Commit** (fatto il 10/12 in un commit unico per repo, `db07ced`, su richiesta del dev): `feat(oc:9120): pagina dell'area con testata, descrizione e percorsi`

### Task 4: prova completa, plugin vecchio e accessibilità

> ⚠️ Eseguito con differenze: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 4.

Copre [R6](overview.md#r6), [R8](overview.md#r8) e [R9](overview.md#r9).

> Le prove valgono per plugin e child insieme; esiti e correzioni in `notes.md` di `wp-package`, rimando in quello
> di questo repo.

- [x] **Step 1:** WordPress locale sui dati del dev (`wp wmwp tracks-copy refresh`): home → card «Vedi i percorsi
  dell'area» e un link dell'elenco portano a `/carte/<area>/`; `/en/` porta a `/en/carte/<area>/`; `/carte/nessuna/` →
  404; Coros: pagina con il messaggio, card senza pulsante, assente da `wmwp_area_sitemap_urls()` (in locale la
  sitemap del core è spenta, `blog_public = 0`); pannello «WP Package» → la riga Carte disattivata con «Set by the
  theme»; il menu ha le stesse sette voci.
- [x] **Step 2:** plugin di `origin/develop` (senza questo lavoro) al posto del clone nel WordPress locale, per esempio
  con un worktree montato al suo posto: home e `/carte/` mostrano la sezione con i link alla mappa interattiva,
  `/carte/sarcidano/` risponde 404, nessun errore PHP nel log; poi si torna al plugin del branch.
- [x] **Step 3:** accessibilità WCAG 2.2 AA su `/carte/` e `/carte/sarcidano/` in italiano e in inglese: tastiera
  (ordine, focus visibile, skip link della mappa), `ariaSnapshot` (un solo `<h1>`, breadcrumb con `aria-current`,
  `lang` sulla descrizione), VoiceOver in Safari; Chromium, Firefox e WebKit a 1440px e 375px, anche da loggato sotto i
  600px e dopo lo scroll; testata senza salti di impaginazione (CLS). Correggere ciò che non va.
- [x] **Step 4:** esito in `notes.md` dei due repo.

### Task 5: messa in opera e documentazione

> ⚠️ Eseguito con differenze: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 5.

Copre [R10](overview.md#r10) e il riferimento del plugin di [R8](overview.md#r8).

**Files:**
- Modify: `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF` = hash del commit di `wp-package` con questo lavoro,
  letto con `git rev-parse`, su indicazione del dev), `CLAUDE.md` (riga in «Conoscenza»), `notes.md`,
  `docs/howto/ricreare-wordpress-da-zero.md` (solo se la sequenza o gli avvisi attesi cambiano)
- Create: `docs/knowledge/9120-pagine-delle-carte.md`, `docs/howto/messa-in-opera-delle-carte.md`

- [x] **Step 1:** pagina di conoscenza: `/carte` come sezione della home, riga imposta e overlay della home, template
  dell'area e breadcrumb col titolo della pagina, griglia dell'area senza la faccetta del suo overlay, 0 percorsi e
  sitemap, indirizzi Drupal (rimando all'elenco in `notes.md`), foto su UAT, rinomina di un'area.
- [x] **Step 2:** procedura di messa in opera per dev e UAT: `scripts/wordpress-up.sh` di forestas (o il deploy
  automatico), `bin/wordpress-config.sh pagine --conferma` per la pagina «carte», `applica --conferma` per
  `template-pagina-aree`, controlli (pannello, `/carte/`, `/carte/sarcidano/`, `/en/carte/sarcidano/`, una card della
  home). Controllo di forma con `wm-context-guard`.
- [x] **Step 3: Commit** (fatto il 10/12 in un commit unico per repo, `db07ced`, su richiesta del dev): `docs(oc:9120): pagine delle carte, messa in opera e plugin 0.11.0`
- [ ] **Step 4:** dopo il merge e la messa in opera, su dev e su UAT con i dati veri: le verifiche della procedura,
  esito in `notes.md`.
- [ ] **Step 5:** puntatore del submodule in `forestas` solo su indicazione del dev (commit a sé, nella PR del ticket).

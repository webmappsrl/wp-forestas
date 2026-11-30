> Ticket: oc:9005
> Stato: seguito, con 8 divergenze annotate in notes.md

# Home del sito secondo il wireframe, con le slide importate da Drupal — piano di implementazione

> **Per chi esegue:** sottoskill richiesta `superpowers:subagent-driven-development` (consigliata) o
> `superpowers:executing-plans`, task per task. **Nessun commit durante l'esecuzione**: il messaggio a fine task è
> quello che userà il dev. Identificatori sempre in inglese; commenti, docblock, documentazione e testi del sito in
> italiano e inglese (`forestas_testo()`). Il plugin ha il suo piano: `wp-package`, stesso percorso; i Task 1–4 del
> plugin vanno fatti prima dei Task 5–8 di questo piano.

**Obiettivo:** sostituire la demo di Impreza con la home della tav. 1 di oc:8783 in italiano e in inglese, con le
slide importate da Drupal e i testi della home modificabili dalla pagina Home.

**Architettura:** uno shortcode `[forestas_home]` nella pagina Home (italiana e inglese, in `config/post.json`) disegna
le sezioni in ordine da `inc/home.php`; ogni sezione è una funzione che restituisce HTML o stringa vuota. Le slide sono
un tipo `slide` sul ciclo di import comune (`import-tipi.php`). Dati generici dal plugin (conteggi, POI, mappa delle
aree); regole di Forestas (semaforo, criterio dei POI, fasce, link) passate al plugin con i suoi filter.

**Tecnologie:** WordPress 6, Impreza, WPML, PHP 8.3, jQuery + Slick 1.8.1 (già nel child), test `wp eval-file`.

**Spec:** [overview.md](overview.md)

## Vincoli globali

- Sezioni nell'ordine di [R1](overview.md#r1); sfondi alternati bianco/celeste a tutta larghezza.
- Ciò che viene da Drupal si sovrascrive, ciò che nasce in WordPress no: i meta `_forestas_home_*` fuori da `config/`.
- Valori dello shard mai scritti nel codice: attività, tipi di itinerario, nomi, icone, overlay dai dati.
- Dove manca un dato, dato finto riconoscibile: i km sono `000,0 km` finché lo shard non li dà.
- `FORESTAS_WMWP_MIN_VERSION` sale a `0.8.0` (piano del plugin, Task 5).
- Dopo ogni modifica di CSS o JS del child si alza `Version:` di `themes/forestas-child/style.css` (oggi 1.19.3) e si
  controlla il `?ver=` servito.
- Test del child: `docker exec -u www-data wordpress-forestas wp --path=/var/www/html eval-file wp-content/themes/forestas-child/tests/<file>.php`;
  test degli script: `… eval-file /usr/local/lib/wp-forestas/tests/<file>.php`. PASS/FAIL, exit 0/1, option e post di
  prova ripristinati anche con `set_exception_handler`.

## Attenzione in review

1. **Home inglese con una sola slide tradotta:** slider fermo, senza pausa né numeri — test nel Task 5.
2. **Nessun avviso:** la fascia non c'è e lo slider è il primo elemento — test nel Task 6.
3. **Overlay scelto nella Home che sparisce dal `config.json`:** la mappa usa il primo overlay con aree — test nel
   Task 8 (il log lo verifica il plugin).
4. **Campo del riquadro svuotato dalla redazione:** torna il testo della tavola, non una stringa vuota — test nel Task 4.
5. **Due eventi con la stessa data di inizio:** l'ordine resta stabile fra due richieste — test nel Task 9.

---

### Task 1: I meta della Home restano fuori da `config/` ([R13](overview.md#r13))

**File:**
- Modifica: `docker/scripts/config/comune.php:75` (`WPF_META_ESCLUSI_POST`)
- Test: `docker/scripts/config/tests/home-meta.php` (nuovo)

- [x] **Passo 1: test che fallisce**: su una pagina di prova con `_forestas_home_title_search` e un meta normale, il
  ciclo di export di `export.php` non mette in `meta` il primo e mette il secondo; `applica` (`post.php`) con un
  `post.json` senza quel meta lascia il valore sul sito.
- [x] **Passo 2:** lanciare il test → FAIL.
- [x] **Passo 3:** `WPF_META_ESCLUSI_POST = '/^(_edit_|_wp_old|_wpml|_icl_|_forestas_home_)/'`.
- [x] **Passo 4:** test → PASS; `bin/wordpress-config.sh esporta` in locale e `git diff config/` senza differenze.
- Messaggio di commit: `fix(oc:9005): i contenuti della home restano fuori da esporta e applica`

### Task 2: Tipo `slide` e suo editor ([R3](overview.md#r3))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-tipo-slide-e-suo-editor)

**File:**
- Modifica: `themes/forestas-child/inc/contenuti.php` (registrazione e `FORESTAS_TIPI_IMPORTATI`)
- Crea: `themes/forestas-child/inc/slide-admin.php` (richiesto in `functions.php` dopo `inc/contenuti.php`)
- Test: `themes/forestas-child/tests/slide-admin.php` (nuovo)

**Interfacce:**
- Produce:
  - post type `slide`: `public` false, `show_ui` true, `show_in_rest` true, `supports` title, editor, thumbnail,
    page-attributes (ordine = `menu_order`), `menu_icon` `dashicons-images-alt2`, etichette con `forestas_testo()`.
  - meta: `_forestas_slide_heading` (titolo visualizzato), `_forestas_slide_link_url`, `_forestas_slide_link_text`,
    `_forestas_slide_section` (una fra `trails`, `itineraries`, `walks`, `poi`, `know`, `news`, `events`, oppure
    vuoto), `_forestas_slide_visible` (`'1'`/`'0'`). Testo = contenuto, immagine = immagine in evidenza.
  - `FORESTAS_TIPI_IMPORTATI` con `'slide'`.
- [x] **Passo 1: test che fallisce**: il tipo esiste e non ha pagina pubblica; salvare il riquadro della slide scrive i
  cinque meta ripuliti (`esc_url_raw`, sezione fuori elenco → vuoto); una slide con `_drupal_nid` mostra l'avviso
  «Questa slide arriva da Drupal: le modifiche si perdono alla sincronizzazione successiva» (con l'inglese).
- [x] **Passo 2:** test → FAIL. **Passo 3:** implementare. **Passo 4:** test → PASS.
- Messaggio di commit: `feat(oc:9005): tipo slide con il suo editor nella dashboard`

### Task 3: Import delle slide da Drupal ([R2](overview.md#r2))

**File:**
- Crea: `docker/scripts/config/slide-lib.php`
- Modifica: `docker/scripts/config/drupal.php` (`wpf_drupal_slide()`), `import-tipi.php` (require e `$tipi`),
  `import-lib.php` (`wpf_import_controlla()`), `config/wpml.json` (`slide` traducibile, senza ripiego sull'italiano)
- Test: `docker/scripts/config/tests/slide-import.php` (nuovo)

**Interfacce:**
- Consuma: `wpf_drupal_nodo()`, `wpf_drupal_valori()`, `wpf_link_destinazione()` (`link.php`), il ciclo
  `wpf_import_sincronizza()`.
- Produce:
  - `wpf_drupal_slide( mysqli $db, int $nid, string $lingua ): ?array` → campi di `wpf_drupal_nodo()` più
    `heading` (`field_titolo_visualizzato`), `link_url`, `link_text` (`field_link_slide`), `category` (nome del
    termine di `field_categoria_slide` nella lingua), `order` (`field_ordine_di_visualizzazione`), `visible`
    (`field_mostra_nello_slider`); immagine da `field_immagine_di_sfondo` (media).
  - `wpf_slide_tipo(): array` con tutte le chiavi di `WPF_IMPORT_CHIAVI`, `post_type` `slide`, `bundle`
    `slide_homepage`, `nodo` `wpf_drupal_slide`, `template` 0 (nessuna pagina), `soglia_bozze` e `scarto_copia`
    `PHP_INT_MAX`, e la chiave nuova facoltativa `block_when_empty` true.
  - `wpf_slide_scrivi(…)` con la firma di `wpf_eventi_scrivi()`; la sezione si ricava dal nome del termine Drupal
    (Sentieri → `trails`, Itinerari → `itineraries`, Cammini → `walks`, Punti di interesse/Da vedere → `poi`,
    Da sapere → `know`, News → `news`, Eventi → `events`; altro o vuoto → vuoto).
  - `wpf_import_controlla()`: con `block_when_empty` vero, errore «copia Drupal sospetta: nessuna slide da mostrare
    nella copia contro N in WordPress» se la copia ha 0 pubblicate e WordPress più di 0.
- [x] **Passo 1: test che falliscono** sulla copia Drupal (locale accesa, o tunnel della howto
  `docs/howto/copia-database-drupal.md` del repo `forestas`): `pagine` in anteprima trova 4 slide `it` e 2 `en`;
  la slide 1078 ha `heading` «Le alte vie della Sardegna» e `visible` vero; il link verso `entity:node/1093` diventa
  il percorso della pagina della mappa del sito; con una copia simulata a 0 slide il tipo si blocca e gli altri tipi
  vanno avanti.
- [x] **Passo 2:** test → FAIL. **Passo 3:** implementare. **Passo 4:** test → PASS.
- [x] **Passo 5:** `bin/wordpress-config.sh pagine --conferma` in locale: righe `SLIDE` nel log, 4 slide italiane e 2
  inglesi nella dashboard; un secondo giro non cambia niente.
- Messaggio di commit: `feat(oc:9005): import e sincronizzazione delle slide da Drupal`

### Task 4: Pagina Home, shortcode e riquadro «Contenuti della home» ([R1](overview.md#r1), [R13](overview.md#r13), [R14](overview.md#r14), [R16](overview.md#r16))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-4-pagina-home-shortcode-e-riquadro-contenuti-della-home)

**File:**
- Crea: `themes/forestas-child/inc/home.php`, `themes/forestas-child/inc/home-admin.php`,
  `themes/forestas-child/assets/css/home.css`, `themes/forestas-child/assets/img/home-map-preview.jpg`
- Modifica: `themes/forestas-child/functions.php` (require), `themes/forestas-child/inc/statuses.php`
  (`FORESTAS_WMWP_MIN_VERSION = '0.8.0'`), `config/post.json` (`page-home` e `page-home-en-us`)
- Test: `themes/forestas-child/tests/home.php` (nuovo)

**Interfacce:**
- Produce:
  - `forestas_home_defaults(): array` → `[ key => [ 'it' => string, 'en' => string ] ]` con i testi della tavola, chiavi:
    `notices_all`, `search_label`, `search_placeholder`, `search_button`, `network_title`, `areas_title`,
    `areas_list`, `map_title`, `map_box_title`, `map_box_text`, `map_button`, `trails_title`, `trails_text`,
    `itineraries_title`, `itineraries_text`, `poi_title`, `latest_title`, `latest_news`, `latest_know`, `latest_events`.
  - `forestas_home_text( string $key ): string` — meta `_forestas_home_<key>` della pagina Home nella lingua corrente,
    se vuoto il default della lingua.
  - `forestas_home_option( string $key ): string` — per `map_image` (id allegato) e `area_overlay` (url), senza default
    nel meta.
  - shortcode `[forestas_home]` → `forestas_home_render(): string`, che concatena le sezioni dei Task 5–9 in ordine,
    ognuna avvolta in `<section class="forestas-home__section forestas-home__section--<nome>">` con lo sfondo
    alternato; le sezioni che dipendono dal plugin sono vuote se `! forestas_plugin_ready()`.
  - `config/post.json`: `page-home` con `post_content`
    `[vc_row height="auto" width="full"][vc_column][vc_column_text][forestas_home][/vc_column_text][/vc_column][/vc_row]`
    e `page-home-en-us` (`lingua` `en-us`, `originale` `page-home`, `post_title` `Home`, stesso contenuto).
- [x] **Passo 1: test che falliscono**: un campo vuoto dà il default nella lingua; un campo scritto vince; il riquadro
  compare solo sulla front page e sulla sua traduzione; con `forestas_plugin_ready()` falso lo shortcode non dà errori.
- [x] **Passo 2:** test → FAIL. **Passo 3:** implementare il riquadro in `home-admin.php` (campi testo per ogni chiave,
  libreria media per `map_image`, tendina degli overlay da `wmwp_app_overlays( lingua )` con `label` e `url`,
  `maxlength` sui campi) e lo shortcode; CSS degli sfondi alternati dal wireframe (bianco, `--surf-3` celeste).
- [x] **Passo 4:** test → PASS. `bin/wordpress-config.sh applica --conferma` in locale: `/` e `/en/` rispondono 200 con
  lo shortcode, `/en/` non fa più il 301.
- Messaggio di commit: `feat(oc:9005): pagina Home italiana e inglese con i contenuti modificabili`

### Task 5: Slider ([R4](overview.md#r4), [R15](overview.md#r15))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-5-slider)

**File:**
- Modifica: `themes/forestas-child/inc/home.php`, `assets/css/home.css`
- Crea: `themes/forestas-child/assets/js/home-slider.js`
- Test: `themes/forestas-child/tests/home.php`

**Interfacce:**
- Produce: `forestas_home_slides( string $lang ): array` → `list<array{heading, text, image, link_url, link_text, section}>`
  delle slide pubblicate con `_forestas_slide_visible` `'1'`, per `menu_order` e poi ID, solo nella lingua;
  `forestas_home_slider_html( array $slides ): string`.
- Markup e comportamento come la home Drupal (`sase-hero`): link «Salta lo slider dei contenuti in evidenza e vai alla
  sezione successiva», pulsante pausa/riprendi con testo per screen reader, categoria con il filetto del colore della
  sezione, titolo, testo, pulsante, numeri in basso. JS: Slick `fade` true, `speed` 600, `autoplay` true,
  `autoplaySpeed` 3000, `pauseOnHover` e `pauseOnFocus` true, `arrows` false; `aria-live="off"` sulla traccia;
  con `prefers-reduced-motion: reduce` parte fermo. Velo scuro sopra l'immagine con i valori del tema Drupal
  (`scss/` dello zip di UAT, `sase-hero`); senza immagine, fondo scuro.
- [x] **Passo 1: test che falliscono**: 0 slide → stringa vuota; 1 slide → niente pausa né numeri; 4 slide `it` e 2 `en`;
  una slide con `visible` `'0'` non c'è; ordine per `menu_order`.
- [x] **Passo 2:** FAIL. **Passo 3:** implementare (Slick accodato solo sulla front page, come
  `forestas_galleria_lightbox()`). **Passo 4:** PASS; nel browser i tempi misurati come su sardegnasentieri.it.
- Messaggio di commit: `feat(oc:9005): slider della home come sardegnasentieri.it`

### Task 6: Fascia degli avvisi e ricerca ([R5](overview.md#r5), [R6](overview.md#r6))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-6-fascia-degli-avvisi-e-ricerca)

**File:** `inc/home.php`, `assets/css/home.css`, crea `assets/js/home-notices.js`; test `tests/home.php`

**Interfacce:**
- Consuma: `forestas_notices()`, `forestas_search_url()`.
- Produce: `forestas_home_notices_html(): string` (vuota senza avvisi), `forestas_home_search_html(): string`.
- Avvisi come la tavola (`news avviso av-rot`): etichetta «Avviso», titolo come link al dettaglio, contatore «1 di N»,
  pulsante pausa/riprendi, «Leggi tutti gli avvisi» → `/avvisi`; JS: uno ogni 5 s, fermo con reduced motion.
  Ricerca: `<form role="search" action="forestas_search_url()">` con `<label>` «Cerca un percorso» legata al campo,
  segnaposto, pulsante; il parametro del testo è quello che la ricerca unica legge; sotto, link «area territoriale»,
  «difficoltà», «attività» alla ricerca unica.
- [x] **Passo 1: test**: nessun avviso → vuota; 2 avvisi → contatore «1 di 2» e due link; il form punta alla ricerca
  unica con il nome del parametro giusto. **Passo 2:** FAIL. **Passo 3:** implementare. **Passo 4:** PASS.
- Messaggio di commit: `feat(oc:9005): avvisi e ricerca in cima alla home`

### Task 7: Stato della rete, catasto per attività e catalogo ([R7](overview.md#r7), [R10](overview.md#r10))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-7-stato-della-rete-catasto-per-attività-e-catalogo)

**File:** `inc/home.php`, `assets/css/home.css`, crea `assets/js/home-carousels.js`; test `tests/home.php`

**Interfacce:**
- Consuma: `wmwp_tracks_counts()` e filter `wmwp_tracks_count_rules` (plugin, Task 1).
- Produce:
  - `forestas_network_group( array $track ): ?string` → `red` se `walkability-status-not-walkable`, `green` se
    `walkability-status-walkable` o `validation-status-validated`, `yellow` se `validation-status-under-review` o
    `validation-status-pre-registration`, altrimenti `null`; registrata come regola `forestas_network`.
  - `forestas_home_network_html(): string` — totale, tre numeri con etichetta, «Dati del catasto al <data>» da
    `accepted_at`; nessun dato → la sezione non c'è.
  - `forestas_home_activity_cards( string $lang ): array` e `forestas_home_itinerary_cards( string $lang ): array` →
    `list<array{name, icon, count, km, url}>`: attività dalla faccetta «attività» della pagina `/sentieri/`
    (`MAP.filters` del `config.json`, come oc:9003), tipi da `itinerary-type` della stessa fonte più i cammini
    (`route-type-walk`); conteggi da `activities` e `terms`; `url` come le pagine d'elenco (`/sentieri/?activity=…`,
    `/itinerari/?itinerary-type=…`, `/cammini/`); `km` sempre `000,0 km`.
  - `forestas_home_cards_section_html( string $kind ): string` per le due fasce, con il testo del riquadro e il link
    «Salta lo slider…».
- [x] **Passo 1: test**: la regola su 5 tracce finte (una percorribile e validata conta una volta, in verde); totale e
  tre numeri; card solo per le attività con almeno un percorso; i cammini in fondo al catalogo.
- [x] **Passo 2:** FAIL. **Passo 3:** implementare (caroselli Slick come la home Drupal, card fuori vista senza focus).
  **Passo 4:** PASS.
- Messaggio di commit: `feat(oc:9005): stato della rete e caroselli del catasto e del catalogo`

### Task 8: Aree territoriali e mappa interattiva ([R8](overview.md#r8), [R9](overview.md#r9))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-8-aree-territoriali-e-mappa-interattiva)

**File:** `inc/home.php`, `assets/css/home.css`; se il markup del plugin non basta per la tavola,
`themes/forestas-child/wp-package/area-map*.php`; test `tests/home.php`

**Interfacce:**
- Consuma: `wmwp_area_map()`, filter `wmwp_area_map_config` (plugin, Task 4), `forestas_home_option( 'area_overlay' )`.
- Produce: `forestas_home_areas_html(): string`, `forestas_home_map_banner_html(): string`.
- Fasce della tavola: 0 «nessun percorso», 1–10, 11–30, 31–60, oltre 60, con le classi e i colori `am-c0`…`am-c4`
  del wireframe; link dell'area: ricerca unica con il parametro `layer` (knowledge 9018), nessun link a 0 percorsi.
- Mappa interattiva: immagine `map_image` del riquadro o `assets/img/home-map-preview.jpg` (schermata della pagina
  `/mappa-interattiva/` a 1440 px), riquadro con titolo, testo, pulsante verso `/mappa-interattiva/`.
- [x] **Passo 1: test**: overlay scelto presente → usato; overlay scelto assente → mappa del primo overlay con aree; la
  sezione mappa ha il pulsante verso `/mappa-interattiva/` e l'immagine predefinita senza `map_image`.
- [x] **Passo 2:** FAIL. **Passo 3:** implementare. **Passo 4:** PASS.
- Messaggio di commit: `feat(oc:9005): aree territoriali e sezione della mappa interattiva`

### Task 9: Punti di interesse e ultimi contenuti ([R11](overview.md#r11), [R12](overview.md#r12))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-9-punti-di-interesse-e-ultimi-contenuti)

**File:** `inc/home.php`, `assets/css/home.css`; test `tests/home.php`

**Interfacce:**
- Consuma: `wmwp_poi_selection()` e filter `wmwp_poi_copy_extra_fields`, `wmwp_poi_selections` (plugin, Task 2),
  `forestas_card()`.
- Produce:
  - selezione `forestas_home`: `filter` `forestas.promote`, `order` `forestas.created_at`, `limit` 5, `image`
    `fallback`; campi in più `forestas.promote`, `forestas.created_at`.
  - `forestas_home_poi_html(): string` — prima card a foto piena, altre quattro come le card POI del sito.
  - `forestas_home_latest_ids(): array` → 4 ID: evento con `wpf_evento_inizio` più recente, news e «da sapere» più
    recenti per `post_date`, poi il più recente fra news e «da sapere» rimasti; a parità, ID più alto.
  - `forestas_home_latest_html(): string` con le tre link «Tutte le news», «Tutti i Da sapere», «Tutti gli eventi».
- [x] **Passo 1: test**: due eventi con lo stesso inizio → stesso risultato in due chiamate; un evento futuro non prende
  la quarta card; meno di 5 POI → tante card quanti sono.
- [x] **Passo 2:** FAIL. **Passo 3:** implementare. **Passo 4:** PASS.
- Messaggio di commit: `feat(oc:9005): punti di interesse e ultimi contenuti in home`

### Task 10: Accessibilità, prova completa e documentazione ([R15](overview.md#r15))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-10-accessibilità-prova-completa-e-documentazione)

- [x] **Passo 1:** `Version:` del child alzata; `/` e `/en/` aperte sul locale con Playwright: nessun errore in console,
  schermate a 1440 e 375 px confrontate con la tav. 1.
- [x] **Passo 2:** axe-core su `/` e `/en/` (A e AA): zero violazioni; contrasto del testo su slider, mappa e card a
  foto piena misurato a mano sui pixel dell'immagine più chiara.
- [x] **Passo 3:** prova con VoiceOver (fatta il 30/11 con VoiceOver in Safari, vedi notes.md, Task 10): salto dello slider, pausa, scelta di un'area con Invio e annuncio, elenco delle
  aree, caroselli; i problemi trovati si correggono e la prova si ripete.
- [x] **Passo 4:** `docs/howto/ricreare-wordpress-da-zero.md` (slide nel giro di `pagine`, Home inglese),
  `docs/howto/messa-in-opera-della-home.md` nuova (dev subito, UAT dopo il merge su `main`, `WP_PACKAGE_REF`, 301 di
  `/en/` nei browser, come togliere Home inglese, slide e meta tornando indietro), `README.md` se cambiano i passi.
- [ ] **Passo 5:** `docker/scripts/init-wordpress.sh`: `WP_PACKAGE_REF` con l'hash del plugin dopo il suo merge (letto con
  `git rev-parse`). Non fatto: il plugin non è ancora mergiato, ed è una condizione per il merge di wp-forestas (oggi
  `WP_PACKAGE_REF` è ancora quello della 0.7.0, e con la soglia 0.8.0 la home uscirebbe senza le sue sezioni).
- Messaggio di commit: `docs(oc:9005): accessibilità verificata, messa in opera e ricostruzione del sito`

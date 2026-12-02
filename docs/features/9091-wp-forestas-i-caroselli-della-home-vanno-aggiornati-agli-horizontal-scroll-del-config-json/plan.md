> Ticket: oc:9091
> Stato: seguito, con 4 divergenze annotate in notes.md · approvato il 2026-12-02

# Caroselli della home dai box `horizontal_scroll` — piano del child

> **Per chi esegue:** sub-skill `superpowers:executing-plans`; i passi usano le caselle (`- [ ]`). Nessun commit
> durante l'esecuzione: le righe «Commit» sono il testo da usare quando il dev lo chiede.

**Obiettivo:** le card del «Catasto per attività» e del «Catalogo» vengono dai box `horizontal_scroll` della `HOME`
del `config.json`, come nelle app; l'ordine si decide solo in Nova.

**Architettura:** il plugin dà il box (`wmwp_app_home_scroll()`, piano di `wp-package`); il child prende da lì quali
card, in che ordine, con che nome e che immagine, e calcola come oggi etichetta, icona, numero, km e link dai conteggi
del plugin. Escono l'ordine scritto nel codice, l'ordine nel riquadro «Contenuti della home» e la card «Cammini».

**Stack:** WordPress, child di Impreza, PHP 8.3; test con `wp eval-file` sul sito locale (shard: dev).

**Spec:** [overview.md](overview.md); il plugin in `wp-package/docs/features/<stesso slug>/`.

## Vincoli globali

- Identificatori in inglese; commenti, documentazione e commit in italiano.
- Il child controlla `function_exists( 'wmwp_app_home_scroll' )`: con il plugin `0.9.0` le due sezioni non compaiono
  e la home non va in errore. `FORESTAS_HOME_WMWP_MIN_VERSION` resta `0.8.0`: alzarla spegnerebbe tutte le sezioni del
  plugin per una funzione che serve solo a catasto e catalogo.
- Repo pubblico: nessun valore reale nei file tracciati.
- Dopo una modifica di CSS o JS del child si alza `Version:` in `style.css` (oggi `1.21.33`).
- Test del child: `docker exec -u www-data wordpress-forestas wp --path=/var/www/html eval-file
  wp-content/themes/forestas-child/tests/home.php` → `PASS`. Un test che cambia la copia del `config.json`
  (`WMWP_APP_CONFIG_OPTION`) la rimette com'era anche se si interrompe, con il `$restore` del blocco iniziale e
  `set_exception_handler`.

## Punti da guardare in review

- Elemento del box con `title` vuoto (o solo in un'altra lingua): la card ha il nome del filtro o del termine, mai
  l'identifier se un nome c'è; in inglese, con un titolo solo italiano, `lang="it"` sul nome.
- Elemento con un `res` che lo shard non ha più (attività cancellata): card con 0 percorsi, senza errori.
- `image_url` che non si carica: resta il segnaposto sotto l'immagine (il fondo della card), niente icona rotta.
- Box presente ma vuoto: la sezione non compare, come senza box ([R4](overview.md#r4)).
- Plugin vecchio (senza `wmwp_app_home_scroll`): le due sezioni non compaiono, il riquadro non va in errore.

---

### Task 1: card dai box ([R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4), [R5](overview.md#r5), [R7](overview.md#r7))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1-card-dai-box)

**File:**
- Modifica: `themes/forestas-child/inc/home.php:427-647` (ordine, card del catasto e del catalogo, fascia delle card)
- Test: `themes/forestas-child/tests/home.php` (blocco iniziale, righe 217-327)

**Interfacce:**
- Usa: `wmwp_app_home_scroll( string $item_type ): ?array` (plugin, `items: list<array{res: string, title: mixed,
  image_url: string}>`), `wmwp_text( $value, string $lang ): array{text, lang}`, `forestas_home_counts()`,
  `forestas_home_term_name()`, `forestas_page_url()`, `wmwp_app_filter_facet()`.
- Produce: `forestas_home_scroll_items( string $item_type ): array` — gli elementi del box, `[]` senza plugin nuovo o
  senza box; `forestas_home_activity_cards( string $lang )` e `forestas_home_itinerary_cards( string $lang )` con la
  stessa forma di oggi più `image: string`.

- [x] **Passo 1: test che falliscono.** In `tests/home.php`:
  - blocco iniziale: salvare `get_option( WMWP_APP_CONFIG_OPTION, null )` e rimetterla nel `$restore` (`null` →
    `delete_option`, altrimenti `update_option( …, false )`);
  - il blocco «Catasto per attività e catalogo» di oc:9005 (righe 217-279) diventa «Catasto e catalogo dai box della HOME
    (oc:9091)», sotto `function_exists( 'wmwp_app_home_scroll' ) && null !== wmwp_tracks_counts() && null !==
    wmwp_app_config()`. Prepara una copia con una `HOME` di prova, tenendo il resto del `config.json` vero (i nomi del
    filtro servono al ripiego):

    ```php
    $by_kind   = (array) ( wmwp_tracks_counts()['by_kind'] ?? [] );
    $itin_ids  = array_keys( array_filter( (array) ( $by_kind['route-type-itinerary']['terms']['itinerary-type'] ?? [] ) ) );
    $walk_only = array_values( array_diff( array_keys( array_filter( (array) ( $by_kind['route-type-walk']['terms']['itinerary-type'] ?? [] ) ) ), $itin_ids ) );
    $box_items = array_merge( array_reverse( $itin_ids ), array_slice( $walk_only, 0, 1 ) );
    $test_home = [
    	[ 'box_type' => 'horizontal_scroll', 'item_type' => 'activities', 'items' => [
    		[ 'res' => 'mtb', 'title' => [ 'it' => 'Bici di prova', 'en' => 'Test bike' ], 'image_url' => 'https://example.test/mtb.jpg' ],
    		[ 'res' => 'horse', 'title' => [ 'it' => '' ], 'image_url' => '' ],
    		[ 'res' => 'no-tracks-activity', 'title' => [ 'it' => 'Senza percorsi' ], 'image_url' => '' ],
    	] ],
    	[ 'box_type' => 'horizontal_scroll', 'item_type' => 'itinerary-type', 'items' => array_map( fn( string $id ): array => [ 'res' => $id, 'title' => [ 'it' => 'Tipo ' . $id ], 'image_url' => '' ], $box_items ) ],
    ];
    $with_home = function ( array $home ) use ( $saved_app_config ) {
    	$config         = (array) ( $saved_app_config['config'] ?? [] );
    	$config['HOME'] = $home;
    	update_option( WMWP_APP_CONFIG_OPTION, array_merge( (array) $saved_app_config, [ 'config' => $config ] ), false );
    };
    $with_home( $test_home );
    ```

    Controlli (messaggio fra virgolette):
    - `[ 'mtb', 'horse', 'no-tracks-activity' ] === array_column( forestas_home_activity_cards( 'it' ), 'id' )` —
      «card del catasto: tutti gli elementi del box, nel suo ordine»;
    - card `mtb`: `name` `'Bici di prova'`, `name_lang` `null`, `image` `'https://example.test/mtb.jpg'`, `count` uguale a
      `$by_kind['route-type-trail']['activities']['mtb']`, `route_type` `'route-type-trail'`, `url` con `activity=mtb`,
      `icon` uguale a `wmwp_tracks_counts()['icons']['mtb'] ?? ''` — «nome e immagine dal box, il resto come prima»;
    - `'Test bike' === forestas_home_activity_cards( 'en' )[0]['name']` — «titolo nella lingua della pagina»;
    - card `horse`: `name` non vuoto e diverso da `'horse'`, `image` `''` — «titolo vuoto: il nome del filtro»;
    - card `no-tracks-activity`: `count` `0` e `km` `0.0` — «anche senza percorsi»;
    - `$box_items === array_column( forestas_home_itinerary_cards( 'it' ), 'id' )` e nessun id `route-type-walk` —
      «catalogo dal box, senza la card dei cammini»;
    - ogni card del catalogo con un tipo in `$itin_ids`: `route_type` `'route-type-itinerary'`, `url` con `/itinerari/` e
      `itinerary-type=<id>`, `count` dai conteggi; quella di `$walk_only[0]` (se c'è): `route_type` `'route-type-walk'`,
      `url` con `/cammini/`, `count` dei cammini — «numero e link come prima»;
    - `$with_home( [ $test_home[0] ] )` → `'' === forestas_home_itineraries_html()`, `forestas_home_render()` senza
      `forestas-home__section--itineraries` e con `forestas-home__section--trails` — «senza box la sezione non c'è»;
      `$with_home( [] )` → senza tutte e due; poi `$with_home( $test_home )`;
    - `! defined( 'FORESTAS_HOME_CARD_ORDER' ) && ! function_exists( 'forestas_home_card_order' ) && !
      function_exists( 'forestas_home_sort_cards' )` — «nessun ordine delle card nel codice»;
    - resta «nessun valore finto dei km nel codice».
  - Nel blocco della fascia (righe 281-327): la card di prova riceve `'image' => 'https://example.test/mtb.jpg'`, la
    seconda `'image' => ''`, e si controlla
    `<div class="forestas-card__media forestas-card__media--segnaposto"><img src="https://example.test/mtb.jpg" alt=""
    loading="lazy" decoding="async"></div>` una volta e `<div class="forestas-card__media
    forestas-card__media--segnaposto"></div>` una volta — «immagine del box sopra il segnaposto, senza testo per lo
    screen reader». Escono i controlli della card dei cammini (righe 302-312) e «catalogo con i cammini».
  - Prima di `$restore()` finale non serve altro: la copia si rimette lì.

- [x] **Passo 2: lanciare i test** → `FAIL` su «card del catasto: tutti gli elementi del box…» e sugli altri controlli
  nuovi.

- [x] **Passo 3: `forestas_home_scroll_items( string $item_type ): array`** in `inc/home.php`, al posto di
  `FORESTAS_HOME_CARD_ORDER`, `forestas_home_card_order()` e `forestas_home_sort_cards()` (si tolgono). Restituisce
  `wmwp_app_home_scroll( $item_type )['items']`, o `[]` se la funzione del plugin non c'è o il box manca. Docblock: la
  fonte è la stessa delle app (Giuseppe, scrum del 02/12), l'ordine lo decide Nova.

- [x] **Passo 4: `forestas_home_activity_cards( string $lang )`.** Una card per elemento di
  `forestas_home_scroll_items( 'activities' )`, nell'ordine, senza filtri sul numero né sui tipi di percorso. Nome:
  `wmwp_text( $item['title'], $lang )`; se vuoto, l'etichetta della faccetta `activity` (come oggi), poi il `res`.
  `image` = `$item['image_url']`. Conteggi, km, icona, `route_type` e link come oggi. Senza conteggi (`null`) resta `[]`.

- [x] **Passo 5: `forestas_home_itinerary_cards( string $lang )`.** Una card per elemento di
  `forestas_home_scroll_items( 'itinerary-type' )`, nell'ordine. Tipo di percorso come oggi: `route-type-itinerary` se
  il tipo ha itinerari, `route-type-walk` se ha solo cammini, altrimenti `route-type-itinerary` con 0. Nome dal box,
  ripiego sul nome del termine (`$counts['names']['itinerary-type']`), poi il `res`. La card dei cammini esce, con la
  ricerca del layer dei cammini.

- [x] **Passo 6: `forestas_home_cards_band()`.** La media della card è sempre
  `forestas-card__media forestas-card__media--segnaposto`; con `'' !== ( $card['image'] ?? '' )` dentro c'è
  `<img src="…" alt="" loading="lazy" decoding="async">` (`esc_url`). L'immagine copre il segnaposto con le regole
  di `.forestas-card__media img` già in `style.css` (`object-fit: cover`, la miniatura 400×200 dello shard in una card
  3:2); se non si carica, con `alt=""` il browser non disegna nulla e si vede il segnaposto. Aggiornare il docblock
  (foto dal box, non più «le tipologie non hanno una foto») e quello in testa al file se cita l'ordine.

- [x] **Passo 7: lanciare i test** → `PASS`. `php -l inc/home.php` → `No syntax errors`.

- [x] **Passo 8: commit** (solo quando il dev lo chiede)

  ```bash
  git add themes/forestas-child/inc/home.php themes/forestas-child/tests/home.php
  git commit -m "feat(oc:9091): le card di catasto e catalogo dai box horizontal_scroll del config.json"
  ```

### Task 2: riquadro «Contenuti della home» senza l'ordine delle card ([R5](overview.md#r5))

**File:**
- Modifica: `themes/forestas-child/inc/home-admin.php` (righe 61-66, 146-185, 308-327, 381)
- Elimina: `themes/forestas-child/assets/js/home-admin-order.js`
- Modifica: `themes/forestas-child/style.css:8` (`Version: 1.21.34`)
- Test: `themes/forestas-child/tests/home.php` (controllo dei gruppi del riquadro, riga 401)

- [x] **Passo 1: test che falliscono.** Nel blocco del riquadro raggruppato per sezione: dalla riga 401 escono i due
  `$in_group( 'name="forestas_home[card_order]…' )`. Nuovi controlli sul riquadro della Home italiana
  (`forestas_home_box( get_post( $front ) )` in `ob_start()`):
  - `false === strpos( $box_html, 'card_order' ) && false === strpos( $box_html, 'data-card-order' )` — «niente ordine
    delle card nel riquadro»;
  - `! file_exists( get_stylesheet_directory() . '/assets/js/home-admin-order.js' )` — «script dell'ordine tolto»;
  - meta `card_order` prima e dopo `forestas_home_save_fields( $front, [ 'card_order' => [ 'trails' => [ 'mtb' => '1' ]
    ] ] )` identici — «il salvataggio ignora l'ordine».

- [x] **Passo 2: lanciare i test** → `FAIL` su «niente ordine delle card nel riquadro».

- [x] **Passo 3: togliere** `forestas_home_card_order_fields()` e la sua chiamata nella closure `$carousel` (resta il
  campo dell'immagine della testata), il blocco `card_order` di `forestas_home_save_fields()`, il
  `wp_enqueue_script( 'forestas-home-admin-order', … )` e il file JS. `Version: 1.21.34` in `style.css`.

- [x] **Passo 4: lanciare i test** → `PASS`. `php -l inc/home-admin.php` → `No syntax errors`.

- [x] **Passo 5: commit** (solo quando il dev lo chiede)

  ```bash
  git add -A themes/forestas-child/inc/home-admin.php themes/forestas-child/assets/js/home-admin-order.js themes/forestas-child/style.css themes/forestas-child/tests/home.php
  git commit -m "feat(oc:9091): l'ordine delle card si decide in Nova, non più nel riquadro della home"
  ```

### Task 3: box sul dev e verifica nel browser ([R6](overview.md#r6), [R7](overview.md#r7), [R8](overview.md#r8) per il dev)

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3-box-sul-dev-e-verifica-nel-browser)

Il WordPress locale legge il `config.json` del dev. I box si possono cambiare sul dev prima del deploy: il sito di oggi
non legge la `HOME`, e la webapp non mostra il box `itinerary-type` (lacuna in `notes.md`, «Follow-up»).

- [x] **Passo 1: Nova del dev, App 1 → Home.** Box Attività: elementi nell'ordine `trekking`, `hiking`,
  `accessible-trails`, `mtb`, `horse`, `nordic-walking`, `educational-trails`, con i titoli italiani di [R8](overview.md#r8) («Sentieri
  lunghi», «Camminate giornaliere», «Sentieri per tutti», «Mountain Bike», «Turismo equestre», «Passeggiate e Nordic
  Walk», «Sentieri didattici») e gli inglesi «Long-distance trails», «Day hikes», «Horse riding» (gli altri invariati).
  Subito sotto, un box `horizontal_scroll` della famiglia `itinerary-type` con `itinerary-type-transhumance`,
  `-long-distance`, `-mtb`, `-thematic`, `-spiritual`, `-orienteering`, `-urban`, `-geomining`, `Title` vuoto. Chi lo
  fa (dev o Claude nel browser) si decide quando si arriva qui.
- [x] **Passo 2: verifica del config.json.** `curl -s https://forestas.dev.maphub.it/api/app/webmapp/1/config.json | jq
  '[.HOME[] | select(.box_type=="horizontal_scroll") | {item_type, items: [.items[] | {res, it: .title.it}]}]'` → i due box
  con l'ordine e i nomi del passo 1. Poi «Aggiorna ora» della configurazione nel WordPress locale (Impostazioni → WP
  Package).
- [x] **Passo 3: home locale nel browser** (`/` e `/en/`, desktop e 375px): i due caroselli nella posizione di oggi, con
  la testata di oggi ([R6](overview.md#r6)), le card nell'ordine dei box, i nomi del box, nessuna card «Cammini». Screenshot.
- [x] **Passo 4: immagine che non si carica.** Bloccare l'URL di un'immagine delle card (richiesta bloccata nel
  browser) → al suo posto il segnaposto, senza icona rotta. Screenshot.
- [x] **Passo 5: accessibilità (WCAG 2.2 AA).** VoiceOver in Safari sulle due sezioni: l'immagine non si legge, il nome
  si legge una volta, numero e «sentieri» separati come oggi; da tastiera link e frecce del carosello come oggi; axe
  senza errori nuovi rispetto alla home di oggi. Esito con data in `notes.md`.

### Task 4: il child prende il plugin nuovo

È una condizione del merge del child: il commit sta in questo branch, prima del merge in `develop`. Con il plugin di
oggi (`0.9.0`) il child messo in opera fa sparire catasto e catalogo dalla home (review finale, 02/12).

- [x] **Passo 1:** dopo il merge del plugin su `main` (piano di `wp-package`, Task 2), `WP_PACKAGE_REF` in
  `docker/scripts/init-wordpress.sh:19` = l'hash letto con `git -C <clone wp-package> rev-parse origin/main`, mai
  scritto a mano.
- [x] **Passo 2: commit** (solo quando il dev lo chiede)

  ```bash
  git add docker/scripts/init-wordpress.sh
  git commit -m "chore(oc:9091): wp-package 0.10.0 con i box della home"
  ```

### Task 5: messa in opera ([R8](overview.md#r8))

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-5-messa-in-opera)

**Dev**
- [x] **Passo 1:** merge di `wp-forestas` su `develop` (dev) e su `main` di `wp-forestas` secondo la regola del team;
  il puntatore di `wp-forestas` in `forestas` `develop` si aggiorna solo su indicazione del dev, con un commit a sé. Il
  merge in `develop` di `forestas` fa partire il deploy sul dev.
- [x] **Passo 2:** sul server del dev, `scripts/wordpress-up.sh` di `forestas` (l'init nuovo scarica il plugin al nuovo
  `WP_PACKAGE_REF`), poi «Aggiorna ora» della configurazione nel pannello del sito.
- [x] **Passo 3:** `wp post meta delete <id Home italiana> _forestas_home_card_order` sul sito del dev: il dato non lo
  legge più nessuno.
- [x] **Passo 4:** home del dev nel browser come nel Task 3, passo 3.

**UAT** (dopo il merge in `main` di `forestas`, che fa Giuseppe)
- [x] **Passo 5:** Nova di UAT, gli stessi box del Task 3, passo 1, subito dopo il merge: senza il box `itinerary-type`
  il catalogo non compare ([R4](overview.md#r4)). Dopo il salvataggio, `curl -s
  https://forestas.uat.maphub.it/api/app/webmapp/1/base-config.json > /dev/null`, poi il `jq` del Task 3, passo 2, sul
  `config.json` di UAT: sul dev il `config.json` servito è rimasto quello vecchio finché non è stato chiamato
  `base-config.json` ([notes.md](notes.md#2026-12-02--il-configjson-del-dev-non-si-è-aggiornato-dopo-il-salvataggio-in-nova)).
- [x] **Passo 6:** sul server di UAT, `scripts/wordpress-up.sh`, «Aggiorna ora» della configurazione, cancellazione
  del meta come al passo 3, home nel browser.

### Task 6: documentazione

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-6-documentazione)

Si fa in `update-context`, dopo la review: `docs/knowledge/9005-home-del-sito-wordpress.md` (card dai box, ordine solo in
Nova, niente card «Cammini»; la voce «Ordine delle card modificabile» passa in «Come ci siamo arrivati» come superata),
la riga «Home del sito» della tabella Conoscenza in `CLAUDE.md`, e la messa in opera dei box (dev, UAT e produzione) in
una procedura. Va corretta anche `docs/howto/messa-in-opera-della-home.md` (review finale, 02/12): chiede wp-package
`0.8.0` (i caroselli vogliono la `0.10.0`), descrive l'«Ordine delle card» con Su e Giù che non c'è più, e dà per
presenti catasto e catalogo, che ora dipendono dai box in Nova.

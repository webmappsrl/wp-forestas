> Ticket: oc:9252
> Stato: approvato il 2026-12-29

# Cache delle pagine: piano di Sardegna Sentieri

> **Per chi esegue:** si usa `superpowers:executing-plans`, un task alla volta; i passi hanno la casella `- [ ]`. Nessun comando
> git durante l'esecuzione: le righe «Commit» sono testo, il primo commit lo fa il dev. `overview.md` non si tocca: ciò che
> cambia va in `notes.md`.

**Goal:** il sito dichiara al plugin i suoi filtri e i suoi dati, ed è pronto per la cache dopo `wordpress-up.sh`.

**Architecture:** il meccanismo è tutto in `wp-package`. Il child aggancia il filtro `wmwp_page_cache_config` e ricava gli elenchi
dalle costanti e dalle faccette che ha già. L'installazione aggiunge la costante `WP_CACHE` e una regola di Apache.

**Tech Stack:** PHP 8, child di Impreza, bash, Apache, WP-CLI per i test.

**Spec:** [overview.md](overview.md). Si parte quando i task 1-6 del piano di `wp-package` sono fatti.

## Global Constraints

- Il repo è pubblico: nessun host, password, token, dato del registro delle visite né nome del plugin di sicurezza della
  produzione. Impreza e WPML non si committano.
- Con `wp-package` spento o senza cache il child funziona come oggi: ogni funzione del plugin si chiama dopo `function_exists()`.
- Identificatori in inglese; commenti, documenti e commit in italiano.
- Un test nuovo comincia con il blocco di `themes/forestas-child/tests/filters-robots.php` (`WMWP_LOCAL_TESTS=1`) e rimette tutto
  com'era, anche dopo un errore.
- I test girano sulla copia di prova isolata, uguale alla produzione; il WordPress locale di sviluppo non si usa.
- La cache nasce spenta in ogni ambiente. In produzione si accende solo quando lo decide il dev.

## Review Focus

Casi che l'overview non nomina, in ordine di probabilità. Ognuno ha il suo test nel task indicato.

1. Un filtro a cursore del `config.json` con i decimali («5,5-10») non si riordina come un elenco (task 2).
2. `wp-config.php` ha già `WP_CACHE` a `false`: dopo `wordpress-up.sh` vale `true` ed è scritta una volta sola (task 1).
3. Lo shard passa da un avviso a nessun avviso: la home e l'elenco si aggiornano, non resta l'ultimo (task 3).
4. Una pagina inglese si aggiorna quando cambia solo la sua traduzione (task 4).
5. Il child arriva su un server che ha ancora il `wp-package` di prima: il sito risponde senza errori (task 2).

---

### Task 1: Installazione

Requisiti: [R5](overview.md#r5), [R6](overview.md#r6).

**Files:** Modify `docker/scripts/init-wordpress.sh`, `docker/configs/php/wp-hardening.conf`; Test
`docker/scripts/config/tests/wp-hardening.php`.

**Interfaces — Produces:** `WP_CACHE` vale `true` in `wp-config.php`; la cartella `wp-content/cache` risponde sempre 403.

- [x] **Step 1: test che fallisce**, in `wp-hardening.php`: un file `.html`, uno `.json` e uno senza estensione in
  `wp-content/cache/wp-package-pages/` rispondono 403; una foto in `wp-content/uploads`, un CSS e la home rispondono 200.
- [x] **Step 2:** `wp eval-file /usr/local/lib/wp-forestas/tests/wp-hardening.php` → FAIL: 200 invece di 403.
- [x] **Step 3:** in `wp-hardening.conf` un `DirectoryMatch` su `wp-content/cache` con `Require all denied`. Impreza e gli altri
  plugin non servono file da lì: si controlla con le 16 pagine di prova, nessuna richiesta a `/wp-content/cache/`.
- [x] **Step 4:** in `init-wordpress.sh`, passo 3b, prima delle altre costanti: se `wp config get WP_CACHE` non dà `true`,
  `wp config set WP_CACHE true --raw --type=constant`, con un AVVISO se non riesce. L'avvio non si blocca mai.
- [x] **Step 5:** sulla copia di prova: `wp-config.php` senza la costante, con la costante a `false` e già a posto; dopo due
  avvii la riga è una sola e vale `true`. Accesa la cache dal pannello e riavviato il container, resta accesa.
- [x] **Step 6: Commit** `feat(oc:9252): WordPress pronto per la cache delle pagine`

### Task 2: Filtri e dati dichiarati dal child

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2).

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R10](overview.md#r10).

**Files:** Create `themes/forestas-child/inc/page-cache.php`; Modify `themes/forestas-child/functions.php`; Test
`themes/forestas-child/tests/page-cache-params.php`.

**Interfaces:**

- Consumes, da `wp-package`: filtro `wmwp_page_cache_config`; `wmwp_page_cache_facet_params( array $facets ): array{list, text}`;
  `wmwp_grid_config()`, `wmwp_grid_tracks_facets()`.
- Produces: `forestas_page_cache_config( array $config ): array`; `FORESTAS_PAGE_CACHE_RETIRED_PARAMS` (vuota: i filtri che non
  si leggono più dall'indirizzo).

- [x] **Step 1: test che fallisce.**

```php
$config = forestas_page_cache_config( [ 'list' => [], 'text' => [], 'ignore' => [], 'ignored_options' => [], 'tracked_transients' => [] ] );
$check( [] === array_diff( [ ...FORESTAS_FILTER_FIELDS, FORESTAS_ENTES_TYPE_PARAM ], $config['list'] ), 'filtri delle liste' );
$check( in_array( FORESTAS_LIST_SEARCH_PARAM, $config['text'], true ), 'testo cercato' );
$check( in_array( FORESTAS_NOTICES_ORDER, $config['text'], true ), 'ordine degli avvisi' );
$check( [] === array_intersect( $config['list'], $config['text'] ), 'nessun parametro in due elenchi' );
$check( [] === array_intersect( FORESTAS_PAGE_CACHE_RETIRED_PARAMS, [ ...$config['list'], ...$config['text'] ] ), 'filtri tolti' );
```

  Poi:
  - ogni faccetta delle griglie di `FORESTAS_LISTING_PAGES` e della griglia delle aree è dichiarata; i cursori stanno fra i testi;
  - una faccetta aggiunta con il filtro `wmwp_grid_config` compare da sola;
  - **lettura del codice:** ogni `$_GET[ … ]` di `inc/`, `templates/`, `wp-package/` e `functions.php` è in uno dei due elenchi, è
    di una pagina di amministrazione, oppure è nell'elenco del test dei parametri lasciati al calcolo, con il motivo (`nojs`, `f`,
    `search_api_fulltext`, `track`, `poi`); un parametro dichiarato che nessuno legge fa fallire il test; lo stesso un file in più
    che passa `$_GET` intero a una funzione;
  - senza le funzioni di `wp-package` il file si carica senza errori.
- [x] **Step 2:** `WMWP_LOCAL_TESTS=1 wp eval-file wp-content/themes/forestas-child/tests/page-cache-params.php` → FAIL.
- [x] **Step 3: implementare.** `list`: `FORESTAS_FILTER_FIELDS`, `FORESTAS_ENTES_TYPE_PARAM` e le faccette; `text`:
  `FORESTAS_LIST_SEARCH_PARAM`, `FORESTAS_NOTICES_ORDER` e i cursori; `ignore`: `FORESTAS_PAGE_CACHE_RETIRED_PARAMS`, tolti
  dagli altri due; `ignored_options`: `FORESTAS_NOTICES_COPY`, `FORESTAS_ENTES_STATE_OPTION`; `tracked_transients`:
  `FORESTAS_NOTICES_TRANSIENT`. In `functions.php` il `require_once` va dopo `inc/carte.php`.
- [x] **Step 4:** PASS.
- [x] **Step 5: Commit** `feat(oc:9252): il child dichiara alla cache i suoi filtri`

### Task 3: Avvisi ed enti

Requisito: [R4](overview.md#r4).

**Files:** Modify `themes/forestas-child/inc/notices.php`; Test `themes/forestas-child/tests/page-cache-notices.php`,
`themes/forestas-child/tests/notices.php`.

**Interfaces:**

- Consumes, da `wp-package`: `wmwp_page_cache_source()`, `wmwp_page_cache_skip()`, `wmwp_page_cache_source_state()`.
- Produces: `forestas_notices_url(): string` (l'indirizzo degli avvisi nello shard, usato anche da `forestas_notices_fetch()`);
  `forestas_notices()` tiene la firma di oggi; il transient ha in più la chiave `seen`.

- [x] **Step 1: test che fallisce**, con lo shard finto di `tests/notices.php`:
  - una pagina che legge gli avvisi dichiara la fonte, con gli stessi dati che mostra;
  - shard fermo e copia presente: fonte dichiarata; shard fermo senza copia: la pagina non si salva;
  - il controllo ha visto un'impronta diversa da quella in memoria: gli avvisi si rileggono una volta sola, anche se lo shard
    ridà quelli di prima;
  - da un avviso a un elenco vuoto: l'impronta cambia e la pagina non mostra più l'avviso.
- [x] **Step 2:** `… tests/page-cache-notices.php` → FAIL.
- [x] **Step 3: implementare.** Il transient salva in `seen` l'ultima impronta del controllo; si ignora quando l'impronta attuale
  è diversa sia da quella dei suoi avvisi sia da `seen`. `inc/entes.php` non cambia: la copia degli enti è un'impostazione che
  le pagine leggono, quindi conta da sola, e lo stato dei rinnovi è fra quelle escluse.
- [x] **Step 4:** PASS, e restano PASS `notices.php`, `entes-copy.php`, `home.php`.
- [x] **Step 5: Commit** `feat(oc:9252): un avviso cambiato si vede anche nelle pagine in cache`

### Task 4: Le modifiche della redazione

Requisiti: [R3](overview.md#r3), [R7](overview.md#r7).

**Files:** Test `themes/forestas-child/tests/page-cache-edits.php`.

- [x] **Step 1: scrivere il test.** Per ognuna di queste modifiche, fatta con la funzione che usa il pannello: la pagina è pronta
  (`X-WMWP-Cache: hit`), si modifica, la visita dopo mostra il valore nuovo, quella dopo ancora è di nuovo `hit`.
  - ordine delle slide (`inc/slide-order.php`), campi della home, footer, conteggi delle tab;
  - nome e dati di un termine, voce di menu, opzione di Impreza;
  - parte da vedere e crediti di una foto;
  - traduzione WPML del titolo di una news, guardata sulla pagina inglese;
  - data di un file PHP del child cambiata, stesso numero di versione.
- [x] **Step 2:** `… tests/page-cache-edits.php` → PASS senza toccare il child. Una modifica che non si vede è un difetto del
  plugin: si corregge lì, con il suo test.
- [x] **Step 3: Commit** `test(oc:9252): le modifiche della redazione si vedono con la cache accesa`

### Task 5: Filtri e indirizzi dei crawler

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-5).

Requisiti: [R1](overview.md#r1), [R8](overview.md#r8), [R10](overview.md#r10).

**Files:** nessuno nel repo; esiti in `notes.md`, senza indirizzi.

- [x] **Step 1:** sulla copia di prova, con la cache spenta e poi accesa, le stesse richieste danno lo stesso HTML: news, eventi,
  «Da sapere», enti, avvisi, ricerca, sentieri, itinerari, cammini e punti di interesse; con un filtro, due filtri, testo e
  seconda pagina; in italiano e in inglese.
- [x] **Step 2:** 500 indirizzi con filtri chiesti dai crawler, presi fuori dal repo e senza dati dei visitatori: la seconda volta,
  con i filtri in un altro ordine, rispondono tutti `hit`.
- [x] **Step 3:** con `tipologia`, `tag` e `anno` in `FORESTAS_PAGE_CACHE_RETIRED_PARAMS` (solo nella prova): 60 vecchi indirizzi
  fanno un calcolo solo e ricevono la lista intera; una richiesta in POST risponde `bypass; method` e non cambia le copie.

### Task 6: Guida, conoscenza e versione

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-6).

Requisito: [R9](overview.md#r9).

**Files:** Create `docs/howto/cache-delle-pagine.md`, `docs/knowledge/9252-cache-delle-pagine.md`; Modify `CLAUDE.md`,
`docs/howto/ricreare-wordpress-da-zero.md`, `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`),
`themes/forestas-child/style.css` (`Version` 1.25.0).

- [x] **Step 1: guida**, per chi amministra il sito:
  - accendere, svuotare e spegnere dal pannello; dal server `wp wmwp page-cache off`, oppure, se WordPress non parte, creare il
    file `off` nella cartella della cache;
  - capire se una pagina viene dalla copia (`X-WMWP-Cache`); il sito visto da chi non è collegato (finestra in incognito);
  - prima di tornare a una versione precedente del plugin si spegne;
  - un filtro nuovo, o un filtro passato in POST: cosa dice il test e dove si scrive;
  - prime 24 ore in produzione, cosa guardare nel riquadro. Si spegne se in un'ora in cui la redazione non lavora ci sono più di
    12 svuotamenti, se i controlli falliscono per più di 10 minuti di fila, o se una pagina mostra un dato vecchio da più di 5
    minuti.
- [x] **Step 2: conoscenza:** perché la cache è nostra, cosa la svuota e cosa no, cosa dichiara il child, i numeri delle prove. In
  `CLAUDE.md` una riga nella tabella della conoscenza e una in quella delle procedure.
- [ ] **Step 3:** `WP_PACKAGE_REF` passa al commit di `main` di `wp-package` con la versione 0.18.0, quando c'è.
- [x] **Step 4:** `grep` di nomi, email, host e del plugin di sicurezza sui file del ticket → nessuna riga; controllo dei
  documenti con lo script del workflow → nessun errore.
- [x] **Step 5: Commit** `docs(oc:9252): guida e conoscenza della cache delle pagine`

### Task 8: Le pagine sempre pronte

Aggiunto il 30/12/2026. Requisito: [R11](overview.md#r11), in [notes.md](notes.md#modifiche-ai-requisiti). Serve il Task 11 del piano di `wp-package`.

**Files:** Modify `themes/forestas-child/inc/page-cache.php`; Test `themes/forestas-child/tests/page-cache-params.php`.

- [x] **Step 1: test che fallisce:** home, news e sentieri in ogni lingua sono dichiarate, il plugin le accetta tutte e ognuna risponde
  200 senza redirect.
- [x] **Step 2: implementare** `FORESTAS_PAGE_CACHE_PREPARED` e la chiave `prepare`, poi PASS.
- [x] **Step 3:** guida e conoscenza.

### Task 9: L'esito di ogni visita nel registro

Aggiunto il 30/12/2026. Requisito: [R12](overview.md#r12), in [notes.md](notes.md#modifiche-ai-requisiti).

**Files:** Modify `docker/configs/php/vhost.conf`, `docs/howto/cache-delle-pagine.md`.

- [x] **Step 1:** formato `page_cache`: `combined` con in fondo `cache="…"`, `saved="…"` e `ms=…`. I campi di prima non si spostano.
- [x] **Step 2:** `apache2ctl configtest` senza errori; una visita per ogni esito e il comando della guida che le conta.

### Task 7: Dev e UAT

Requisiti: [R5](overview.md#r5), [R8](overview.md#r8), [R9](overview.md#r9).

Il 30/12/2026 gli Step 1 e 2 sono fatti su dev con il branch, prima del merge, su 15 pagine ([esiti](notes.md#esiti-delle-prove)). Lo
Step 3 va rifatto su dev dopo la correzione delle ricerche a testo. Su UAT mancano tutti.

- [ ] **Step 1:** dopo il merge, su dev e poi su UAT con gli stessi passi: `scripts/wordpress-up.sh` di forestas, cache ancora
  spenta, fotografia delle 16 pagine.
- [ ] **Step 2:** cache accesa dal pannello, stesse 16 pagine uguali alla fotografia, seconda visita `hit`; una modifica nel
  pannello e una in Nova si vedono da sole, poi si rimettono com'erano.
- [ ] **Step 3:** 200 indirizzi con filtri, a ritmo basso: la seconda volta `hit`.
- [ ] **Step 4:** 24 ore accesa, poi il riquadro (svuotamenti con il motivo, spazio, controlli falliti) e la quota di visite dalla
  copia. Ogni svuotamento senza una modifica vera si spiega o si corregge.
- [ ] **Step 5:** esiti in `notes.md` e nelle righe «Verifica» delle due overview. La produzione resta spenta.

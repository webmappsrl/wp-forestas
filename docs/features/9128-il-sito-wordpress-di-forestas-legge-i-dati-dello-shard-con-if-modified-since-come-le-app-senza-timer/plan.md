> Ticket: oc:9128
> Stato: seguito, con 3 divergenze annotate in notes.md

# Dati dello shard con richieste condizionali, senza timer — piano di implementazione (wp-forestas)

> **Per chi esegue:** usare superpowers:subagent-driven-development o superpowers:executing-plans, task per task. I
> passi sono caselle (`- [ ]`). **Nessun commit automatico:** i passi «Commit» sono istruzioni per il dev.

**Goal:** il child smette di dipendere dall'intervallo e dal giro di WP-Cron del `config.json`, che il plugin non ha
più, e scarica il plugin con questo lavoro.

**Architecture:** tre ritocchi. La durata di riserva della mappa route-type → layer segue l'intervallo della copia
delle tracce; documenti e regole dicono che il `config.json` si rinnova alla prima pagina che lo usa; `WP_PACKAGE_REF`
punta al commit di `main` di `wp-package` con il lavoro. Il listener `forestas_search_layers_refresh()` resta su
`wmwp_data_config_refreshed`: cambia solo chi lancia l'azione (una pagina invece di WP-Cron).

**Tech Stack:** PHP 8.3 / WordPress, test PHP con `wp eval-file`.

**Spec:** [overview.md](overview.md) e l'overview gemella in `wp-package` (`docs/features/9128-…/overview.md`), con il
suo piano: questo piano usa i Task 2 e 5 di quello (voci `config` e `details` tolte dal pannello).

## Global Constraints

- Identificatori in inglese; commenti, docs e commit in italiano; scope `oc:9128`. Nessun commit durante l'esecuzione.
- Enti e avvisi non cambiano: restano con il loro evento e il loro transient (out of scope dell'overview).
- In locale il plugin è il clone montato (`/opt/wp-forestas/wp-package-dev`): i test del child girano con il plugin
  nuovo prima del merge. Sul dev il child va solo con il plugin su `main` ([R3](overview.md#r3)).
- Comando dei test: `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/<file>.php`.

## Review Focus

- **Intervallo delle tracce cambiato nel pannello** (da 1 a 12 ore): la mappa route-type → layer resta in cache almeno
  24 ore, mai meno di 2 — test nel Task 1.
- **Nessun intervallo salvato** (sito nuovo): almeno 2 ore — test nel Task 1.
- **Config nuovo arrivato da una pagina**: il listener dei layer gira una volta, nella richiesta che ha ricevuto il
  `200`, e non resta agganciato al vecchio evento — test nel Task 1.

---

### Task 1: durata della mappa dei layer legata alla copia delle tracce

Copre [R1](overview.md#r1).

**Files:**
- Modify: `themes/forestas-child/inc/search.php` (`forestas_search_layers_ttl()` e i commenti di `:871-885`)
- Test: `themes/forestas-child/tests/data-sources.php`

**Interfaces:**
- Consumes: `wmwp_data_interval( 'tracks' )` del plugin (predefinito 3600, intervalli da 900 a 86400).
- Produces: `forestas_search_layers_ttl(): int` = `max( 2 * HOUR_IN_SECONDS, 2 * wmwp_data_interval( 'tracks' ) )`.

- [ ] **Step 1: test che falliscono** — in `tests/data-sources.php`:
  - `update_option( WMWP_DATA_INTERVALS_OPTION, [ 'tracks' => 43200 ] )` → `86400 === forestas_search_layers_ttl()`;
  - `update_option( WMWP_DATA_INTERVALS_OPTION, [] )` → `2 * HOUR_IN_SECONDS`;
  - `[ 'config' => 43200 ]` (valore rimasto da prima) → `2 * HOUR_IN_SECONDS`;
  - `false !== has_action( 'wmwp_data_config_refreshed', 'forestas_search_layers_refresh' )` e nessun aggancio a
    `wmwp_app_config_refresh` (come oggi);
  - docblock del test senza «giri della configurazione» e «Aggiorna ora» della configurazione.
- [ ] **Step 2:** test con il plugin del clone → `FAIL` sul primo caso.
- [ ] **Step 3:** scrivere `forestas_search_layers_ttl()` e i commenti.
- [ ] **Step 4:** `data-sources.php` → `PASS`; `search-facets.php`, `filtri-attivi.php`, `carte.php`, `home.php`,
  `listings.php`, `dettaglio.php` → `PASS` (con il plugin nuovo).
- [ ] **Step 5: Commit** — `feat(oc:9128): mappa dei layer della ricerca legata all'intervallo delle tracce`

### Task 2: documenti e regole senza il giro del config

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-documenti-e-regole-senza-il-giro-del-config)

Copre [R2](overview.md#r2).

**Files:**
- Modify: `CLAUDE.md` (`:213-216` regola sui dati legati alla configurazione, `:240` riga «Aggiornamento dei dati dello
  shard»), `docs/howto/messa-in-opera-della-home.md` (`:31-32`, `:40-42`, `:56-57`),
  `docs/howto/ricreare-wordpress-da-zero.md` (`:243-245`)

- [ ] **Step 1:** riscrivere i punti: il `config.json` (e con lui overlay e path della mappa delle aree) si rinnova
  alla prima pagina del sito che lo usa, con una richiesta condizionale al file su AWS (`<aws_api>/<app>/config.json`);
  per vederlo subito basta aprire una pagina. Il controllo con `curl` della `HOME` si fa sul file AWS, che è quello che
  il sito legge. La regola del `CLAUDE.md` resta su `wmwp_data_config_refreshed`, con il motivo nuovo (l'azione parte
  dalla pagina che riceve il config nuovo) e la durata di riserva legata all'intervallo delle tracce.
- [ ] **Step 2:** `grep -rn "wmwp_app_config_refresh\|giri della configurazione\|Aggiorna ora» della configurazione\|intervallo della configurazione" CLAUDE.md docs/howto themes/forestas-child`
  → solo il ramo per il plugin vecchio in `inc/search.php` e il controllo del test.
- [ ] **Step 3: Commit** — `feat(oc:9128): config.json rinnovato dalla prima pagina che lo usa`

### Task 3: commit del plugin

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3-commit-del-plugin)

Copre [R3](overview.md#r3). **Si fa in chiusura, dopo il merge di `wp-package` su `main`**: prima l'hash non esiste.

**Files:**
- Modify: `docker/scripts/init-wordpress.sh:19`

- [ ] **Step 1:** `git ls-remote https://github.com/webmappsrl/wp-package refs/heads/main` → l'hash in `WP_PACKAGE_REF`.
- [ ] **Step 2:** in locale, con il plugin scaricato da quell'hash (senza il clone montato), i test del child → `PASS`;
  sul dev, dopo il deploy, solo letture: `wp eval 'echo WMWP_VERSION;'` → `0.12.0`, `wp cron event list` senza
  `wmwp_app_config_refresh`.
- [ ] **Step 3: Commit** — `feat(oc:9128): wp-package 0.12.0`

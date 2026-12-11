> Ticket: oc:9128
> Overview approvata il 2026-12-11 · impronta `a198c043c5413b7f6cbd1fbda5bb098dc5d883fd`

# Notes — Il sito WordPress legge i dati dello shard con If-Modified-Since, come le app, senza timer

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

### Task 2: documenti e regole senza il giro del config
Oltre ai file del piano è cambiata `docs/knowledge/9018-sito-wordpress-filtri-e-dettagli-dai-dati-dello-shard.md`:
diceva che la mappa route-type → layer resta in cache «almeno due giri della configurazione» e si rinnova anche da
«Aggiorna ora» della configurazione, che con la 0.12.0 non ci sono più. Ora dice che la durata segue la copia delle
tracce e che il rinnovo lo fa la pagina che riceve un `config.json` nuovo. Il controllo con `curl` della `HOME` nel
passo 6 della messa in opera della home usa l'indirizzo che stampa `wmwp_app_config_url()`.

Il grep del piano non cercava «cron»: alla review-gate restavano due righe di
`docs/howto/ricreare-wordpress-da-zero.md` (home e `/carte/<area>` dopo «il primo giro del cron degli overlay»), un
inciso della knowledge 9018 e i docblock di `forestas_search_family_label()` e
`forestas_search_layer_for_route_type()` in `themes/forestas-child/inc/search.php`. Corretti: solo testo, il codice
non cambia.

### Task 3: commit del plugin
Il piano chiedeva tutti i test del child in `PASS` con il plugin scaricato da `WP_PACKAGE_REF`, senza il clone. Ne
passano 11 su 15: `carte.php`, `dettaglio.php`, `listings.php` e `search-facets.php` leggono le fixture di `tests/` del
plugin (`config-uat.json`, `area-pages-fixture.php`), che l'archivio di GitHub non contiene (`.gitattributes`). Era
così anche prima di questo lavoro: quei test girano solo con il clone, e con il clone passano tutti.

## Bug trovati

### Fixture di wp-package lanciata da sola nel sito locale (dopo la review interna)
Un giro su tutti i file di `tests/php/` di wp-package ha lanciato da sola `area-pages-fixture.php`: tracce, conteggi,
`config.json` e overlay di prova e una pagina «Carte di prova» pubblicata, senza ripristino; il sito locale mostrava i
numeri a 0. Ricostruito dallo shard del dev, pagina nel cestino. I test di questo repo, provati uno per uno con una
copia delle option prima e dopo, non lasciano option cambiate.

## Decisioni

### 2026-12-11 — I test partono solo nel container locale
- **Decide:** dev
- **Perché:** test del child e di `docker/scripts/config/tests/` sono anche su dev e UAT, montati dal repo, e scrivono
  nelle option vere. Ogni test si ferma senza `WMWP_LOCAL_TESTS=1`, che imposta solo `compose.local.yml`; stesso
  blocco e stessa variabile dei test di wp-package.
- **Scartato:** `wp_get_environment_type()`, che su dev, UAT e locale vale `production`.

## Follow-up

### 2026-12-11 — Enti, avvisi e copia delle tracce restano con i loro tempi
Come dice l'overview (Out of scope): `EnteController` e `NoticeController` di `forestas` e la lista di Elasticsearch
non hanno `ETag` né `Last-Modified`, quindi enti (WP-Cron ogni 15 minuti), avvisi (transient di 60 secondi) e copia
delle tracce del plugin restano con il loro timer. I validatori vanno in un altro ticket, che il dev apre a fine
lavoro; con quelli si possono togliere anche questi timer.

### 2026-12-11 — Prova sul dev dopo l'aggiornamento del submodule
Il dev riceve il plugin nuovo quando `forestas` aggiorna il submodule `wp-forestas` su `develop`. Lì, solo letture:
`wp eval 'echo WMWP_VERSION;'` → `0.12.0`; `wp cron event list` senza `wmwp_app_config_refresh`.

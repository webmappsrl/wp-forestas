> Ticket: oc:9128
> Stato: chiusa il 2026-12-11 · approvata il 2026-12-11

# Il sito WordPress di Forestas legge i dati dello shard con If-Modified-Since, come le app, senza timer

## Cosa cambia

Nel tema child cambia poco. La mappa route-type → layer viene già dalla copia delle tracce del plugin, che resta con il
suo timer; il transient di riserva, usato solo senza la copia, non dipende più dall'intervallo della configurazione, che
sparisce dal pannello del plugin. Documenti e regole che citano il giro orario del `config.json` dicono come si aggiorna
ora, e il sito usa il commit di `wp-package` con questo lavoro. Enti e avvisi restano con il loro timer.

Il grosso del lavoro sta nel plugin: [overview in wp-package](https://github.com/webmappsrl/wp-package/tree/develop/docs/features/9128-il-sito-wordpress-di-forestas-legge-i-dati-dello-shard-con-if-modified-since-come-le-app-senza-timer/overview.md).

## Perché

Allo scrum dell'11/12 il CTO ha deciso che il sito WordPress deve fare «la stessa cosa» della web app: chiedere il file
quando serve, con If-Modified-Since, invece di controllarlo con un timer. Nella call delle 10:45 dello stesso giorno, con
il dev della web app, si è deciso di farlo per ora dove basta modificare `wp-package` e `wp-forestas`.

## Punto di partenza

- `themes/forestas-child/inc/search.php`, `forestas_search_layer_for_route_type()`: la corrispondenza route-type → layer
  viene dalla copia delle tracce del plugin (`wmwp_tracks_copy()`); senza copia scarica la lista intera da
  Elasticsearch e la tiene nel transient `forestas_search_route_type_layers` per due giri della configurazione
  (`forestas_search_layers_ttl()`, che legge `wmwp_data_interval( 'config' )`), rinnovata da
  `wmwp_data_config_refreshed`.
- `themes/forestas-child/inc/entes.php`: gli enti si rinnovano ogni 15 minuti con WP-Cron e sono una riga del pannello
  del plugin (`forestas_entes_data_source()`, filtro `wmwp_data_sources`).
- `themes/forestas-child/inc/notices.php`: gli avvisi stanno in un transient di 60 secondi.
- `docker/scripts/init-wordpress.sh`: il plugin arriva al commit `WP_PACKAGE_REF`.
- `docs/howto/messa-in-opera-della-home.md` e `docs/howto/ricreare-wordpress-da-zero.md` fanno aggiornare il
  `config.json` con `wp cron event run wmwp_app_config_refresh`; la regola del `CLAUDE.md` sui dati agganciati a
  `wmwp_data_config_refreshed` parla del giro di WP-Cron e di «Aggiorna ora» della configurazione (oc:9076).

## Requisiti

- <a id="r1"></a>**R1** — La durata del transient di riserva della mappa route-type → layer
  (`forestas_search_layers_ttl()`) non dipende più dall'intervallo della configurazione, che il plugin non ha più, ma
  da quello della copia delle tracce che sostituisce: almeno 2 ore e almeno due giri.
  - Verifica: [data-sources.php](../../../themes/forestas-child/tests/data-sources.php) › `layer della ricerca in cache per due giri della copia delle tracce`
- <a id="r2"></a>**R2** — Documenti e regole del repo non citano più il giro di WP-Cron del `config.json` né il suo
  «Aggiorna ora»: dicono che il file si aggiorna alla prima pagina che lo usa.
  - Verifica: [data-sources.php](../../../themes/forestas-child/tests/data-sources.php) › `layer della ricerca agganciati solo alla fine del rinnovo della configurazione`
  - Verifica: a mano — agente, 2026-12-11: grep di «Aggiorna ora», `wmwp_app_config_refresh` e «giri della configurazione» nei `.md` e nei `.php` del repo; restano solo le voci degli enti e il ripiego per un plugin senza pannello in `inc/search.php`
- <a id="r3"></a>**R3** — `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh` punta al commit di `wp-package` con
  questo lavoro.
  - Verifica: [docker/scripts/init-wordpress.sh](../../../docker/scripts/init-wordpress.sh) › `WP_PACKAGE_REF`
  - Verifica: a mano — agente, 2026-12-11: in locale con il plugin scaricato da quel commit, senza il clone: `.wpf-ref` con
    l'hash, `WMWP_VERSION` 0.12.0, nessun evento `wmwp_app_config_refresh`, 11 test del child su 15 (gli altri 4 in
    [notes.md](notes.md#task-3-commit-del-plugin))

## Rischi

Dalla challenge dell'11/12:

- **Il rinnovo della mappa route-type → layer passa dalla pagina del visitatore.** `wmwp_data_config_refreshed` parte
  nella pagina che riceve un `config.json` nuovo. Con la copia delle tracce del plugin `forestas_search_layers_refresh()`
  legge solo la copia (`inc/search.php:824-826`); senza copia, cioè su un sito appena creato prima del primo giro delle
  tracce, scarica una volta la lista intera da Elasticsearch (0,3–0,5 s su UAT). Accettato.
- **Il child si prova sul dev solo con il plugin già su `main`** (`WP_PACKAGE_REF`, [R3](#r3)): provato in locale prima
  del merge; la prova sul dev è in [notes.md](notes.md#follow-up).

## Out of scope

- Enti (`inc/entes.php`, WP-Cron ogni 15 minuti) e avvisi (`inc/notices.php`, transient di 60 secondi): restano come
  oggi, perché le loro rotte (`EnteController` e `NoticeController` di `forestas`) non hanno `ETag` né `Last-Modified`.
  I validatori vanno in un altro ticket, che il dev apre a fine lavoro (call dell'11/12 delle 10:45).
- La copia delle tracce del plugin, da cui vengono mappa route-type → layer, conteggi della home e «Sentieri gestiti»:
  resta con il suo timer finché la lista di Elasticsearch non ha un `ETag` (stesso ticket).

## Moduli toccati

Toccati, in `wp-forestas`:
- `themes/forestas-child/inc/search.php`, `themes/forestas-child/tests/data-sources.php`
- `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`), `compose.local.yml` (`WMWP_LOCAL_TESTS`)
- `themes/forestas-child/tests/*.php` e `docker/scripts/config/tests/*.php`: il blocco di `WMWP_LOCAL_TESTS`
- `docs/howto/messa-in-opera-della-home.md`, `docs/howto/ricreare-wordpress-da-zero.md`
- `docs/knowledge/9018-sito-wordpress-filtri-e-dettagli-dai-dati-dello-shard.md`, `docs/knowledge/inizializzazione-wordpress.md`
- `CLAUDE.md`, `README.md`

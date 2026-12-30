> Ticket: oc:9263
> Stato: seguito, con 2 divergenze annotate in notes.md · approvato il 2026-12-30

# Piano — sentieri gestiti di un ente con ricerca e vista Elenco | Mappa

**Obiettivo:** la sezione «Sentieri gestiti» di un ente usa la griglia di `wp-package`, su un elenco di tracce deciso qui.
Requisiti: [overview.md](overview.md).

**Come si lavora:** un task alla volta nella sessione principale, prima il test e poi il codice. Nessun commit durante
l'esecuzione: il primo lo fa il dev. Servono i task 1 e 2 del piano di `wp-package`, nel branch con lo stesso nome: chiave
`track_ids` e filter `wmwp_grid_text_ids( $text_ids, $raw, $config, $tracks )`.

**Test PHP:** nella copia di prova isolata (`WMWP_LOCAL_TESTS=1`), con il plugin e il tema dei due branch, mai sul WordPress
locale né sui server: `wp eval-file wp-content/themes/forestas-child/tests/<file>.php` stampa `PASS`.

## Casi da non dimenticare
- Plugin vecchio durante un rilascio: card di adesso, nessun messaggio (task 2).
- Sentiero nuovo non ancora nella copia delle tracce, in un ente che ha solo quello: card di adesso, non «0 percorsi» (task 2).
- Nome dell'ente con i punti, «Fo.Re.S.T.A.S.»: vale come «forestas» (task 1).
- Parole corte come «di»: non contano (task 1).
- Copia degli enti assente mentre si cerca: 404, nessuna richiesta allo shard (task 1).

## Task 1 — Configurazione della griglia e regola sul nome
> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1).
**File:** nuovo `themes/forestas-child/inc/entes-grid.php`, caricato in `functions.php` dopo `inc/carte.php`; nuovo
`tests/entes-grid.php`.

**Nomi:**
- `FORESTAS_ENTES_GRID_PREFIX = 'ente-'`: la griglia di un ente si chiama `ente-<slug>`.
- `forestas_entes_grid_config( $config, string $id )`, sul filter `wmwp_grid_config`: quella delle aree
  (`forestas_listing_area_config()`) con `facets` vuoto, `track_ids` da `forestas_entes_managed_tracks()` ed `ente_name`. Cerca
  l'ente con `forestas_entes_cached()`. Se non c'è, restituisce `$config`.
- `forestas_entes_name_words( string $text ): array` — parole di almeno tre lettere, normalizzate con `wmwp_grid_normalize()`;
  una parola con i punti vale anche unita.
- `forestas_entes_grid_text_ids( array $text_ids, string $raw, array $config, array $tracks ): array`, sul filter
  `wmwp_grid_text_ids`: senza `ente_name` restituisce `$text_ids` com'è. Una parola cercata che è l'inizio di una parola del nome
  dell'ente deve essere l'inizio di una parola nel nome, nel `ref` o in `taxonomyWheres` del sentiero.

- [x] Test della configurazione, che devono fallire: un ente dà i suoi id, 12 per pagina, mappa accesa e nessun filtro; un ente
  che non c'è dà `null`; senza la copia degli enti nessuna richiesta HTTP ([R1](overview.md#r1), [R2](overview.md#r2),
  [R5](overview.md#r5), [R6](overview.md#r6), [R9](overview.md#r9)).
- [x] Test della regola, che devono fallire: parola del nome dell'ente assente dal sentiero → tolto; presente nel nome, nel
  codice o nel luogo → resta; parola che non è del nome dell'ente → resta; «Fo.Re.S.T.A.S.», «fores» e «Comune di …»; stessa
  ricerca su `sentieri` → id invariati ([R3](overview.md#r3)).
- [x] Codice, poi `entes-grid.php`, `entes-view.php`, `listings.php` e `carte.php` danno `PASS`.

## Task 2 — Pagina dell'ente
**File:** `templates/ente-detail.php`, `inc/entes-grid.php`, `assets/css/entes.css`, `style.css`.

**Nome:** `forestas_entes_grid( string $slug, array $cards ): string` — la griglia con «Vai alla ricerca»
(`forestas_listing_with_search_link()`); le card di adesso (`forestas_dettaglio_griglia()`) se nell'HTML manca
`data-wmwp="search"` o se nessun id è in `wmwp_tracks_copy()`.

- [x] Test, che devono fallire: con il plugin nuovo escono griglia e link; con il messaggio al posto della griglia, o con
  nessun id nella copia, escono le card di adesso ([R7](overview.md#r7), [R8](overview.md#r8)).
- [x] Template: la funzione al posto di `forestas_dettaglio_griglia()`, commenti in testa aggiornati. La sezione resta solo se
  `$ente_managed` non è vuoto ([R4](overview.md#r4)).
- [x] CSS: griglia e link senza rientro né larghezza massima dentro `.forestas-ente__sezione`, tre colonne da 1025px
  ([R10](overview.md#r10)). `Version` del child a 1.27.0.

## Task 3 — Verifica
> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3).
- [x] Tutti i test PHP e JS del child, confrontati con un giro fatto prima delle modifiche: nessun fallimento nuovo.
- [x] Browser a 1440, 1024 e 390px, italiano e inglese, enti da 138, 5 e 1 sentiero: elenco, mappa, ricerca, pagine, indietro,
  pagina senza JavaScript, ente senza sentieri. Poi Sentieri, Itinerari, Cammini, un'area e la ricerca
  ([R11](overview.md#r11)).
- [x] Accessibilità: axe WCAG 2.2 AA, tastiera, VoiceOver in Safari ([R10](overview.md#r10)).
- [x] Plugin 0.16.2 con il tema nuovo: card di adesso, nessun errore ([R8](overview.md#r8)).
- [x] Review di un agente senza contesto; si corregge e si ripete finché non restano problemi bloccanti.
- [x] Documenti: `docs/knowledge/8990-…md` («Sentieri gestiti»), `docs/knowledge/9003-…md`, `README.md`, `CLAUDE.md`.

## Task 4 — Rilascio
- [x] `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh` all'hash di `main` di `wp-package` (task 4 di quel piano).
- [x] Riallineamento a `develop`, primo commit del dev, chiusura dei documenti, PR verso `develop` (squash), poi `main` con un
  merge commit.
- [ ] Puntatore in `forestas` solo quando lo dice il dev; poi verifica su dev e UAT con dati veri. Produzione quando lo dice il dev.

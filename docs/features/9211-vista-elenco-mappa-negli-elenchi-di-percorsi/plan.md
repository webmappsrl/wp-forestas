> Ticket: oc:9211
> Stato: seguito, con 1 divergenza annotata in notes.md; del Task 4 resta il rilascio sui siti · approvato il 2026-12-22, Task 5 il 2026-12-23

# Vista Elenco | Mappa nelle pagine del sito: piano di wp-forestas

> **Per chi esegue:** superpowers:executing-plans, un task alla volta, dopo i Task 1-3 del piano di `wp-package`. Nessun
> `git add`, `git commit` o `git push` durante l'esecuzione. `overview.md` non si tocca: le modifiche vanno in `notes.md`.

**Goal:** selettore Elenco | Mappa e link alla ricerca nelle pagine di aree, Sentieri, Itinerari e Cammini; selettore anche per i punti di interesse (Task 5).

**Architecture:** il child accende la chiave `map` delle sue griglie e aggiunge sotto la griglia il testo con il link.

**Tech Stack:** PHP 8.3, CSS del child, test PHP con `wp eval-file` nel container locale.

**Spec:** [overview.md](overview.md)

## Global Constraints
- Testo: «Accedi alle funzioni complete per ricerca, filtro e download in vari formati»; link: «Vai alla ricerca».
- Inglese: «Use the full search, filter and download features, with several file formats»; link: «Go to search».
- Identificatori in inglese; nessun nome di persona nei file.
- `Version` di `style.css` si alza a ogni modifica di CSS.

## Review Focus
- Area senza percorsi o copia delle tracce mancante: c'è solo il messaggio, senza il testo (Task 1).
- Pagina Punti di interesse: niente testo (Task 1); la mappa sì, dal Task 5.
- Pagina inglese: testo e link in inglese, verso la ricerca inglese (Task 1).
- Selettore su telefono: non esce dallo schermo (Task 2).

---

### Task 1: mappa accesa e link alla ricerca

**Files:** Modify `themes/forestas-child/inc/carte.php`, `themes/forestas-child/inc/listings.php`; Test `themes/forestas-child/tests/carte.php`, `themes/forestas-child/tests/listings.php`

**Interfaces:**
- Consumes: chiave `map` di `wmwp_grid_config` (wp-package, Task 1).
- Produces: `forestas_listing_with_search_link( string $grid_html ): string` in `inc/listings.php`: la griglia seguita dal testo; la griglia com'è se non contiene `data-wmwp="search"` o se `forestas_search_url()` è vuoto.

- [x] Test in `listings.php`: `map` è `true` per `sentieri`, `itinerari`, `cammini` e per la griglia delle aree, assente per `da-vedere` ([R1](overview.md#r1), [R2](overview.md#r2)). ⚠️ Per `da-vedere` superato dal Task 5.
- [x] Test: con una griglia il risultato contiene il testo e un `<a>` con `href` uguale a `forestas_search_url()`, senza query; con il messaggio al posto della griglia resta uguale; la pagina `da-vedere` non ha il testo ([R5](overview.md#r5)).
- [x] Test in `carte.php`: testo presente nell'area con percorsi, assente con 0 percorsi, in inglese nella pagina inglese.
  ⚠️ Il testo inglese è provato in `listings.php`, vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task).
- [x] Vederli fallire, implementare, rilanciarli: `PASS`. Markup: `<div class="forestas-search-link"><p>…</p><a class="forestas-pulsante" href="…">…</a></div>`.

### Task 2: aspetto

**Files:** Modify `themes/forestas-child/style.css`

- [x] Stile di `.forestas-search-link`, allineato alla colonna dei percorsi; `Version` alzata e controllata nel `?ver=` servito.
- [x] Confronto con la ricerca nel browser a 1440px, 1024px e 390px: selettore, mappa, nota e riquadro uguali ([R6](overview.md#r6)); nessuna casella né barra ([R4](overview.md#r4)); filtri che aggiornano le due viste ([R3](overview.md#r3)).
- [x] Contrasto, tastiera e VoiceOver in Safari.

### Task 3: documenti

**Files:** Modify `docs/knowledge/9003-pagine-sentieri-itinerari-cammini-e-punti-di-interesse.md`

- [x] Cosa accende la mappa, dove sta il testo e perché lo scarico resta nella ricerca.

### Task 5: punti di interesse sulla mappa, prima del Task 4

**Files:** Modify `themes/forestas-child/inc/search.php`, `style.css` se serve (e `Version`); Test `themes/forestas-child/tests/listings.php`; `docs/knowledge/9003-pagine-sentieri-itinerari-cammini-e-punti-di-interesse.md`, `CLAUDE.md`

**Interfaces:**
- Consumes: chiave `map` della source `pois` di `wp-package` (Task 6-8 del suo piano).
- La source `pois` del tema ha `map => true` e `map_style.color` preso da `forestas_dettaglio_colori( 'poi' )` ([R7](overview.md#r7), [R8](overview.md#r8)).

- [x] Test: la source `pois` ha la mappa accesa e il colore dei punti di interesse; la pagina resta senza il testo della ricerca.
- [x] Vederlo fallire, implementare, rilanciarlo: `PASS`.
- [x] Riquadro con più card controllato a 390px; documenti aggiornati.
- [x] Prova nel browser insieme al Task 10 di `wp-package`.

### Task 4: rilascio, dopo i commit

**Files:** Modify `docker/scripts/init-wordpress.sh`

- [x] `wp-package` su `main`, poi `WP_PACKAGE_REF` con l'hash letto da `git ls-remote`, nella stessa PR di `wp-forestas`.
- [ ] Puntatore di `wp-forestas` in `forestas` solo su indicazione del dev. Verifica su dev, UAT e produzione.

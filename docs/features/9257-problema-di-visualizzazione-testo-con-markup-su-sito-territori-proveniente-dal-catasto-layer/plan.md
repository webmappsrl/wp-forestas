> Ticket: oc:9257
> Stato: seguito, con 4 divergenze annotate in notes.md · approvato il 2026-12-29

# Descrizione formattata delle aree: piano di wp-forestas

> **Per chi esegue:** superpowers:executing-plans, un task alla volta. Nessun `git add`, `git commit` o `git push` durante
> l'esecuzione: il primo commit lo fa il dev. `overview.md` non si tocca: le modifiche ai requisiti vanno in `notes.md`.

**Goal:** home, `/carte/` e pagina di un'area mostrano la descrizione come nell'editor del catasto; il resto del sito non cambia.

**Architecture:** il testo pulito arriva dal plugin (`description_html`, vedi il piano di `wp-package`). Il child lo mette nella
pagina dell'area con i titoli rinumerati, e dà lo stile alla pagina e al riquadro.

**Tech Stack:** PHP, CSS del child, test `wp eval-file`, Playwright (Chromium, WebKit, Firefox), Safari con VoiceOver.

**Spec:** [overview.md](overview.md)

## Global Constraints
- Il codice di percorsi, punti di interesse ed enti non si tocca ([R8](overview.md#r8)).
- Il riquadro resta di 4 righe, con la stessa altezza per ogni area.
- `Version` del child da 1.24.3 a 1.24.4.
- Prove solo sulla copia isolata `lab9257-wp` (porta 8097), con le descrizioni vere di produzione.

## Review Focus
- Descrizione con più paragrafi o un elenco nel riquadro: 4 righe esatte (Task 2).
- Titolo `h1` o `h4` scritto nella descrizione: diventa `h2`, il nome dell'area resta l'unico `h1` (Task 1).
- Immagine più larga della colonna, su telefono: si rimpicciolisce (Task 2).
- Plugin 0.16.0 con il child nuovo: testo semplice come prima, nessun errore PHP (Task 1).
- Parola o indirizzo molto lungo: va a capo, la pagina non scorre di lato (Task 2).

---

### Task 1: pagina di un'area

Realizza [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4), [R5](overview.md#r5), [R6](overview.md#r6).

**Files:** Modify `themes/forestas-child/inc/carte.php` (`forestas_area_body_html()`); Test `themes/forestas-child/tests/carte.php`.

**Interfaces — Consumes:** `$area['description_html']` di `wp-package` 0.16.1, `forestas_dettaglio_titoli()`,
`forestas_drop_empty_headings()`. **Produces:** `<div class="forestas-area__description" lang="…">` con dentro la descrizione.

- [x] **Step 1: test che falliscono** in `tests/carte.php`: con `description_html` `<h4>Storia</h4><h4></h4><p>Monte <strong>Arci</strong></p>`
  il corpo ha `<h2>Storia</h2>`, un solo titolo e `<strong>Arci</strong>`; senza `description_html` ha
  `<p>Altopiani calcarei e boschi di leccio.</p>`; sulla pagina inglese con `description_lang` `it` il `div` ha `lang="it"`.
- [x] **Step 2:** `docker exec lab9257-wp wp --allow-root eval-file wp-content/themes/forestas-child/tests/carte.php` → FAIL.
- [x] **Step 3: codice.** Con `description_html` vuota o assente resta il paragrafo di oggi, con `esc_html()`.
- [x] **Step 4:** stesso comando → `PASS`.

### Task 2: stile

> ⚠️ Fatto in modo diverso in qualche punto: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task).

Realizza [R1](overview.md#r1), [R2](overview.md#r2).

**Files:** Modify `themes/forestas-child/assets/css/home.css`, `themes/forestas-child/style.css` (anche `Version: 1.24.4`).

- [x] **Step 1: misura che fallisce**, con Playwright su `/en/carte/` nei tre motori, a 1300 e 390 px: altezza del riquadro divisa
  per l'interlinea con testo lungo, quattro paragrafi, elenco puntato, elenco numerato, testo corto, vuoto. Attesa `4.00`
  ovunque; oggi arriva a `5.07`.
- [x] **Step 2: CSS del riquadro:** margini, padding e carattere di `p`, `ul`, `ol`, `li` azzerati, rientro degli elenchi `1.25em`.
- [x] **Step 3: CSS della pagina:** carattere e interlinea di oggi sul contenitore, così valgono anche per gli elenchi; 1rem fra un
  blocco e l'altro; paragrafo vuoto alto una riga; immagini `max-width: 100%`; `overflow-wrap: anywhere`; link sottolineati.
- [x] **Step 4:** la misura → `4.00` in tutti i casi; a 390 px nessuno scorrimento laterale nella pagina dell'area.

### Task 3: niente di ciò che si vede bene cambia

> ⚠️ Fatto in modo diverso in qualche punto: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task).

Realizza [R8](overview.md#r8), [R5](overview.md#r5).

- [x] **Step 1: confronto prima e dopo** delle 80 pagine salvate il 29/12 prima di toccare il codice (home, `/carte/`, 38 pagine
  di area, in due lingue). Nelle pagine delle aree cambiano solo i 4 testi con formattazione; il testo semplice ha le
  stesse parole, la stessa altezza e lo stesso carattere.
- [x] **Step 2** (⚠️ enti esclusi, vedi `notes.md`): cinque percorsi, cinque punti di interesse e due enti, con il child e il plugin di oggi e con quelli nuovi: HTML identico.
- [x] **Step 3: accessibilità** (WCAG 2.2 AA) delle tre pagine: axe senza errori nuovi, tastiera, VoiceOver in Safari sul cambio di area.
- [x] **Step 4:** tutti i test PHP del child → PASS.
- [x] **Step 5:** review di un agente senza contesto per ogni repo; si corregge e si ripete finché non restano bloccanti.

### Task 4: documenti e rilascio

Realizza [R7](overview.md#r7).

- [x] **Step 1:** `docs/knowledge/9120-pagine-delle-carte.md`: descrizione formattata, limite di 4 righe, colori tolti.
- [x] **Step 2:** dopo il merge di `wp-package` in `main`, `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh` con l'hash letto da
  `git rev-parse origin/main`.
- [ ] **Step 3** (dopo il merge, con il puntatore in `forestas`): dev e UAT, con la verifica sulle pagine vere di Marmilla, Marghine e Nurcara. La produzione parte solo
  quando lo dice il dev.
- [ ] **Step 4:** pulizia della copia isolata `lab9257`.

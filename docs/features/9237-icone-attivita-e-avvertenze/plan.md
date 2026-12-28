> Ticket: oc:9237
> Stato: seguito, con 2 divergenze annotate in notes.md; manca il Task 5, dopo il merge di wp-package

# Icone di attività e avvertenze: piano di wp-forestas

> **Per chi esegue:** superpowers:executing-plans, un task alla volta. Nessun `git add`, `git commit` o `git push` durante
> l'esecuzione: il primo commit lo fa il dev. `overview.md` non si tocca: le modifiche ai requisiti vanno in `notes.md`.

**Goal:** nella pagina di un sentiero le attività e le avvertenze sono due elenchi con l'icona, blu e rossa.

**Architecture:** termini e HTML dell'elenco arrivano dal plugin. Il child mette la maiuscola, i titoli e lo stile, e tiene la
frase di prima per un plugin più vecchio.

**Tech Stack:** WordPress, PHP 8.3, CSS senza build; Playwright e VoiceOver per le prove.

**Spec:** [overview.md](overview.md). Prima si fa il piano di `wp-package`, stessa cartella: qui si usano le sue
`wmwp_detail_terms( array $properties, string $family, string $lang ): array` e
`wmwp_term_list( array $terms, string $lang, string $class = '', string $labelled_by = '' ): string`.

## Global Constraints

- Identificatori nuovi in inglese; commenti e documenti in italiano, senza nomi di persone né dati personali.
- Colori: attività `#1271B7`, avvertenze `#B70827`, disegno `#fff`. Una colonna, una riga per voce.
- Titoli con `forestas_testo()`: «Attività» / «Activities», «Avvertenze e pericoli» / «Warnings and dangers».
- `Version` di `style.css` da 1.24.2 a 1.24.3; nel browser si controlla il `?ver=` servito.
- Test: `docker exec -u www-data wordpress-forestas wp eval-file wp-content/themes/forestas-child/tests/dettaglio.php`. Esito
  atteso: `PASS`.

## Review Focus

- Sentiero con le sole attività: la sezione c'è, senza tabella e senza il titolo delle avvertenze (Task 1).
- Sentiero senza niente dei tre: nessuna sezione, nemmeno il titolo (Task 1).
- Set di icone che non risponde: cerchi vuoti e nomi leggibili (Task 1).
- Otto avvertenze con un nome lungo su un telefono da 320px: il nome va a capo di fianco all'icona (Task 2).
- Pagina stampata o con i colori ad alto contrasto: il disegno bianco non sparisce (Task 2).

### Task 1: i due elenchi nella sezione

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4), [R7](overview.md#r7),
[R9](overview.md#r9), [R10](overview.md#r10)

**File:** modifica `inc/dettaglio.php`, `wp-package/track.php`, `tests/dettaglio.php`.

**Interfacce prodotte**, in `inc/dettaglio.php`:
- `forestas_term_lists_ready(): bool`: il plugin ha `wmwp_term_list()`. Non basta `forestas_plugin_ready()`, che chiede solo la 0.6.0.
- `forestas_capitalize( string $text ): string`: maiuscola iniziale con `mb_*`; la usa anche `forestas_dettaglio_avvertenze()`.
- `forestas_detail_terms( array $properties, string $family ): array`: i termini del plugin con la maiuscola; `[]` se
  `forestas_term_lists_ready()` è falso.
- `forestas_detail_terms_html( array $terms, string $kind, string $title ): string`: `''` senza termini, altrimenti
  `<h3 class="wm-terms__h" id="wm-terms-{kind}">` e l'elenco con le classi `wm-terms wm-terms--{kind}`; `kind` è `activity` o
  `warnings`.

⚠️ L'ordine è cambiato: tabella, attività, avvertenze, vedi [notes.md](notes.md#modifiche-ai-requisiti).

**Sezione in `track.php`**, nell'ordine: attività, tabella, avvertenze. C'è se almeno uno dei tre non è vuoto. La tabella ha
`<caption class="screen-reader-text">` «Difficoltà per attività» / «Difficulty by activity». Con un plugin più vecchio resta il
paragrafo `wm-att` con `forestas_dettaglio_avvertenze()`, che per questo non si toglie.

- [x] ⚠️ `$genera` ha un argomento in più, vedi [notes.md](notes.md#task-1). Test che fallisce, con la funzione `$genera` che `tests/dettaglio.php` ha già e l'argomento `$extra` esteso alle tassonomie:
  - attività, difficoltà e avvertenze insieme → `wm-terms--activity` prima di `wm-diff`, `wm-diff` prima di
    `wm-terms--warnings`; nessun `class="wm-att"`;
  - solo attività → c'è `id="wm-attivita"`, mancano `wm-diff` e `wm-terms--warnings`;
  - nessuno dei tre → manca `id="wm-attivita"`;
  - con lo shard bloccato dal test → la voce c'è, con `<span class="wmwp-terms__icon" aria-hidden="true"></span>`;
  - pagina inglese, `watch out for ticks` → `Watch out for ticks` e titolo `Warnings and dangers`;
  - la tabella ha la `caption` in italiano e in inglese.
- [x] Lancia il test: fallisce sulle voci nuove.
- [x] Scrivi le funzioni e la sezione.
- [x] Lancia il test: `PASS`.
- [x] Prova con il plugin 0.15.0: nel container locale il link `wp-content/plugins/wp-package` punta per un momento a una copia della
  0.15.0 (`git archive` di `5920395`). La pagina risponde 200 con la frase di prima. Poi il link torna com'era.

### Task 2: lo stile

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R5](overview.md#r5)

**File:** modifica `assets/css/dettaglio.css` (gruppo «Attività e avvertenze») e `style.css` (versione).

Valori: cerchio 36px, disegno 24px, 12px fra cerchio e nome, 10px fra le righe, testo 15px come la tabella; il cerchio non si
restringe (`flex: none`) e il nome va a capo nella sua colonna. `print-color-adjust: exact` per la stampa,
`forced-color-adjust: none` sul cerchio per l'alto contrasto. Colore con una variabile per elenco, regola del cerchio scritta una
volta sola.

- [x] ⚠️ Una regola in più per la stampa, vedi [notes.md](notes.md#task-2). Scrivi lo stile e alza la versione.
- [x] ⚠️ Dati della produzione, vedi [notes.md](notes.md#task-2). Playwright, su pagine con dati veri letti dallo shard di UAT in sola lettura, in italiano e in inglese: un sentiero con otto
  avvertenze, uno con le sole attività e uno senza avvertenze, a 1280, 768 e 320px. Si misura: nessuno scorrimento
  orizzontale, bordo sinistro del testo uguale su tutte le righe di un nome lungo, cerchio 36×36.
- [x] Stampa e `forced-colors: active` con l'emulazione di Playwright: i disegni si vedono.
- [x] Mostra le schermate al dev.

### Task 3: disegni nel repo e guida

Requisiti: [R8](overview.md#r8), [R11](overview.md#r11)

**File:** crea `docs/features/9237-icone-attivita-e-avvertenze/icone/new-icons.json` (12 `txn-warning-*` e 7
`txn-activity-*`, nel formato di `aggiungi-al-set.py`) e `docs/howto/cambiare-le-icone-di-attivita-e-avvertenze.md`;
modifica `CLAUDE.md` (il rimando alla guida nella riga dei dettagli dei percorsi).

- [x] Copia i 19 disegni e controlla che siano identici a quelli del set in linea in produzione.
- [x] Guida, in quest'ordine: scegliere un'icona che c'è già; aggiungerne una nuova partendo sempre dal set in linea; per
  un'attività, rigenerare `config.json` e icone dell'app; riscrivere i sentieri con «Update Tracks on AWS»; controllare la
  pagina. Un avviso dice che l'icona di un'attività cambia anche nella home, nei filtri e nell'app.
- [x] Prova della guida: con i soli comandi scritti lì, in una cartella temporanea, il set da 597 icone diventa quello in linea.

### Task 4: prova di accessibilità

Requisiti: [R5](overview.md#r5), [R6](overview.md#r6)

- [x] axe sulla pagina, in italiano e in inglese: nessuna violazione nuova rispetto a prima.
- [x] Zoom al 400% e spaziatura del testo di WCAG 1.4.12: niente tagliato, niente sovrapposto.
- [x] VoiceOver in Safari, in italiano e in inglese: si trascrive cosa legge per i due titoli, i due elenchi e la tabella. Atteso: il
  titolo, «elenco» con il numero delle voci, i nomi; nessuna icona.
- [x] Quello che non torna si corregge qui.
- [x] Alla fine tutti i test del child e di `docker/scripts/config/tests/`: verdi.

### Task 5: versione del plugin

Requisiti: [R7](overview.md#r7)

**File:** modifica `docker/scripts/init-wordpress.sh`.

Si fa per ultimo: l'hash esiste solo quando `wp-package` 0.16.0 è in `main`.

- [ ] `WP_PACKAGE_REF` all'hash del `main` di `wp-package`.
- [ ] L'archivio scaricato a quell'hash ha `WMWP_VERSION` 0.16.0 e `includes/term-list.php`.

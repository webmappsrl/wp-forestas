> Ticket: oc:9197
> Stato: seguito, con le divergenze di 4 task annotate in notes.md

# Accordion nel testo di news-da sapere — piano

**Obiettivo:** riquadro «Accordion» su news, eventi, «Da sapere» e pagine di testo, con uno script unico per tutte le fisarmoniche del sito.

**Esecuzione:** `superpowers:executing-plans`, in questa sessione: i task dipendono uno dall'altro. Alla fine una review di un agente senza contesto, ripetuta finché non restano problemi bloccanti.

**Spec:** [overview.md](overview.md). Percorsi relativi a `wp-forestas/themes/forestas-child/`.

## Scelte di fondo

- **Dati:** tre meta. `wpf_accordion_items` (`[ 'v1a2b3c4d' => [ 'title' => …, 'text' => … ] ]`), `wpf_accordion_titles` (titoli dei gruppi), `wpf_accordion_layout` (gruppi, posizione e ordine delle voci). I Task 2–6 sono scritti per un gruppo solo: vale il Task 9.
- **Traduzioni:** la chiave della voce è fissa. L'ordine inglese non si riscrive: **si legge ogni volta dall'italiano**. Riordino, voce tolta e ripristino di una revisione valgono subito, e una voce tolta per errore ritrova la sua traduzione.
- **Ricerca:** un meta derivato, `_wpf_accordion_search`, con il solo testo visibile. Si ricalcola quando cambia uno dei meta sopra.

## Vincoli

- Nessun commit fino al primo del dev; nessun `git add`. Identificatori in inglese, commenti e documenti in italiano.
- Testi visibili con `forestas_testo( it, en )`. Niente in `wp-package` né nello shard.
- Test PHP con il blocco iniziale dei test esistenti, lanciati nel container `wordpress-forestas` con `wp --allow-root eval-file wp-content/themes/forestas-child/tests/<file>`. Esito atteso: `PASS`.
- A ogni modifica di CSS o JS si alza `Version` in `style.css` (oggi 1.21.71).

## Casi da non dimenticare

- Testo incollato da Word o dal vecchio sito, con titoli, tabelle e stili (Task 2).
- Contenuto inglese senza originale italiano (Task 2).
- Modulo inviato a metà: gli accordion salvati restano (Task 4).
- Link a una voce tolta: la pagina si apre normalmente (Task 1).
- Script che non si carica: il testo resta leggibile (Task 1).

## Task 1 — Fisarmonica comune ([R10](overview.md#r10), [R11](overview.md#r11), [R20](overview.md#r20), [R22](overview.md#r22))

> ⚠️ In esecuzione è cambiato qualcosa: [notes.md](notes.md#task-1)

File: nuovi `assets/js/accordion.js`, `assets/css/accordion.css`; modifiche a `assets/js/dettaglio.js`, `assets/css/dettaglio.css`, `inc/dettaglio.php`, `wp-package/track.php`, `templates/ente-detail.php`, `functions.php`. Test: `tests/dettaglio.php`.

- [x] Schermate di riferimento di un percorso con roadbook, un POI e un ente: 390px, 1280px e stampa.
- [x] Test: roadbook e gruppi escono con `data-forestas-accordion="open|closed"`, titolo senza pulsante e pannello senza `hidden`. Deve fallire.
- [x] `accordion.js`: parte dal codice dei gruppi dei dati. Crea il pulsante nel titolo, gestisce `aria-expanded`, `hidden="until-found"` e `beforematch`, e apre la voce indicata da `#` al caricamento e su `hashchange`.
- [x] Contro il salto: uno script breve in `<head>` mette `forestas-js` su `<html>` e il CSS nasconde i pannelli `closed`. Se al `load` `accordion.js` non è partito, la classe si toglie.
- [x] Togliere i due blocchi da `dettaglio.js`; il CSS comune passa in `accordion.css`, l'aspetto di `.wm-rb` e `.wm-gr` resta dov'è. `forestas_enqueue_accordion(): void` carica i due file.
- [x] Test verde. Confronto con le schermate: nessuna differenza, tranne la stampa del roadbook, ora completa.

## Task 2 — Dati e lettura ([R7](overview.md#r7), [R16](overview.md#r16), [R21](overview.md#r21))

File: nuovo `inc/accordion.php`; `functions.php`. Test: nuovo `tests/accordion.php`.

- `forestas_accordion_sanitize_text( string $text ): string` — ammessi `p br strong b em i ul ol li a[href|target|rel]`; il contenuto di `script` e `style` sparisce, di titoli e tabelle resta il testo.
- `forestas_accordion_get( int $post_id ): array{title: string, position: string, items: array<string, array{title: string, text: string}>}` (un gruppo solo; dal Task 9 restituisce l'elenco dei gruppi) — solo voci complete; in una traduzione, ordine e voci dell'originale.
- `forestas_accordion_supports( WP_Post $post ): bool` — i tre tipi, più le pagine con il template «Pagina di testo» o senza template, Home esclusa.

- [x] Test: voce incompleta esclusa; traduzione con ordine C, A, B dell'originale; voce tolta in italiano assente in inglese; voce non tradotta assente; contenuto solo inglese letto da solo; `<h2>`, `<img>`, `<iframe>`, `<script>` e `[shortcode]` innocui. Deve fallire.
- [x] Implementare le tre funzioni e registrare i tre meta con `register_post_meta()` (`single`, `revisions_enabled`, `sanitize_callback`) sui quattro tipi. Test verde.

## Task 3 — Stampa sul sito ([R7](overview.md#r7), [R8](overview.md#r8), [R9](overview.md#r9), [R13](overview.md#r13))

> ⚠️ In esecuzione è cambiato qualcosa: [notes.md](notes.md#task-3)

File: `inc/accordion.php`, `inc/contenuti.php`, `inc/pagine-statiche.php`, `assets/css/accordion.css`. Test: `tests/accordion.php`, che copre anche i contenuti con password.

- `forestas_accordion_html( int $post_id, string $position ): string` — vuoto se la posizione non è quella scelta o se non ci sono voci. Ancora: `voce-<id>`.

- [x] Test: sotto e sopra la descrizione, su un tipo e su una pagina; `h2` + `h3` con il titolo del gruppo, solo `h2` senza; nessun markup senza voci; niente voci con la password. Deve fallire.
- [x] Chiamarla prima e dopo `forestas_testo_importato()` in `forestas_corpo_contenuto()` e in `[forestas_pagina_testo]`. Test verde.
- [x] Stile dell'accordion: area di almeno 44px, focus visibile, contrasti AA, `scroll-margin-top` per l'header.

## Task 4 — Riquadro in redazione ([R1](overview.md#r1)–[R6](overview.md#r6), [R17](overview.md#r17), [R19](overview.md#r19))

File: nuovi `inc/accordion-admin.php`, `assets/js/accordion-admin.js`, `assets/css/accordion-admin.css`. Test: nuovo `tests/accordion-admin.php`, `tests/editor-save-other-post.php`.

- `forestas_accordion_box( WP_Post $post ): void`, `forestas_accordion_save( int $post_id ): void`. I campi del modulo hanno il nome dei meta, come serve all'anteprima di WordPress.

- [x] Test: riquadro presente e assente dove previsto; salvataggio con ordine e codici conservati; voce vuota scartata, incompleta salvata; codice non valido sostituito; modulo senza il campo finale `wpf_accordion_sent` ignorato; traduzione mai scritta; sola lettura sull'inglese con il link a WPML. Deve fallire.
- [x] Riquadro e salvataggio, con gli stessi controlli di `forestas_riquadro_salva()`. Test verde.
- [x] Script: aggiungi, togli con conferma se c'è testo, trascina, pulsanti su e giù con annuncio al lettore di schermo, «Copia link», avviso di voce incompleta. L'editor si crea con `wp.editor.initialize()` all'apertura della voce e si ricrea dopo uno spostamento.
- [x] Aiuti di [R5](overview.md#r5) legati con `aria-describedby`. Uno dice che la sincronizzazione da Drupal non tocca gli accordion.
- [x] Prova nel browser con 21 voci: aggiunta, riordino, salvataggio e riapertura senza perdere testo.

## Task 5 — Revisioni e anteprima ([R18](overview.md#r18))

> ⚠️ In esecuzione è cambiato qualcosa: [notes.md](notes.md#task-5)

File: `inc/accordion-admin.php`. Test: `tests/accordion-admin.php`.

- [x] Test: cambiare solo una voce crea una revisione; il ripristino riporta la voce tolta, e in inglese torna la sua traduzione; l'anteprima legge la copia automatica. Deve fallire.
- [x] Differenze leggibili con il filtro `wp_get_revision_ui_diff`. Non con `_wp_post_revision_fields`, che si aspetta testo e non elenchi. Test verde, poi prova dal pannello.

## Task 6 — WPML ([R14](overview.md#r14), [R16](overview.md#r16))

> ⚠️ In esecuzione è cambiato qualcosa: [notes.md](notes.md#task-6)

File: `wpml-config.xml`, `inc/accordion.php`. Test: nuovo `tests/accordion-wpml.php`, che passa dalle funzioni vere di WPML.

- [x] XML: voci e titolo del gruppo `translate` (di ogni voce solo `title` e `text`), posizione `copy` (dal Task 9: titoli dei gruppi `translate`, disposizione `ignore`).
- [x] Test: tradurre A, B, C; riordinare e avere la stessa impronta di WPML; aggiungere D e avere «da aggiornare»; con il lavoro aperto prima, aggiungere D e togliere B, salvare: niente italiano in inglese e B non torna. Deve fallire.
- [x] Impronta indipendente dall'ordine con `wpml_custom_field_values_for_post_signature`. Su `wpml_pro_translation_completed` si tengono solo le voci presenti nel lavoro. Test verde.
- [x] Le stesse quattro prove a mano, con l'editor di traduzione.

## Task 7 — Ricerca del sito ([R12](overview.md#r12), [R13](overview.md#r13))

File: `inc/accordion.php`, `inc/search.php`. Test: nuovo `tests/accordion-search.php`.

- `forestas_accordion_refresh_search( int $post_id ): void` — aggiorna il testo di ricerca del contenuto e delle sue traduzioni.

- [x] Test: parola solo in una voce; due parole divise fra descrizione e voce; «title», «text» e «strong» non trovano nulla; voce incompleta non trovata; inglese con le voci inglesi; contenuto con password mai trovato per le voci. Deve fallire.
- [x] Filtro `posts_search` attivo solo nella rotta della ricerca: ogni parola si cerca in titolo, riassunto, descrizione o testo degli accordion. Test verde.

## Task 8 — Sincronizzazione, accessibilità e documenti ([R9](overview.md#r9), [R15](overview.md#r15))

- [x] Prova di [R15](overview.md#r15): la scrittura dell'import su un contenuto di prova lascia intatti i meta degli accordion.
- [x] WCAG 2.2 AA sul sito e nel riquadro: tastiera, zoom 400%, contrasti, VoiceOver in Safari. 390px, 768px e 1280px, anche da loggato.
- [x] Tutti i test del child e `node --check` sugli script nuovi.
- [x] `docs/knowledge/9197-accordion-dei-contenuti.md`, riga nell'indice del `CLAUDE.md`, trappola sulle chiavi fisse delle voci.
- [x] Messa in opera in `notes.md`: su ogni ambiente, dopo il deploy, `bin/wordpress-config.sh applica --conferma` per far leggere a WPML i campi nuovi; poi la prova con dati veri su dev e UAT.

## Task 9 — Gruppi multipli ([R4](overview.md#r4), [R7](overview.md#r7), [R8](overview.md#r8), [R14](overview.md#r14), [R16](overview.md#r16))

File: `inc/accordion.php`, `inc/accordion-admin.php`, `assets/js/accordion-admin.js`, `assets/css/accordion-admin.css`, `wpml-config.xml`. Test: i quattro `tests/accordion*.php`, `tests/editor-save-other-post.php`, `accordion-import.php`.

Dati: `wpf_accordion_items` resta `[ codice voce => [ title, text ] ]`; `wpf_accordion_titles` è `[ codice gruppo => titolo ]`, tradotto; `wpf_accordion_layout` è `[ codice gruppo => [ position, items: codici delle voci ] ]`, solo italiano. Sostituiscono `wpf_accordion_title` e `wpf_accordion_position`: non ci sono dati veri da convertire.

- [x] Test: due gruppi, uno sopra e uno sotto; gruppo senza voci complete assente; livelli dei titoli; voce senza gruppo o ripetuta in due gruppi mai persa né doppia. Deve fallire.
- [x] `forestas_accordion_get()` restituisce i gruppi; stampa, ricerca, revisioni e anteprima li leggono da lì. Test verde.
- [x] Riquadro: aggiungi, togli e riordina gruppi; voci spostate fra gruppi trascinandole e con i pulsanti su e giù, con annuncio al lettore di schermo; aiuti aggiornati; sola lettura in inglese divisa per gruppo.
- [x] Test WPML: voce spostata di gruppo con stessa impronta e stessa traduzione, anche dopo un nuovo lavoro; titolo di gruppo non tradotto assente. Test verde.
- [x] Browser: 21 voci in tre gruppi, a 390 e 1280 px, da tastiera; accessibilità del sito come nel Task 8.
- [x] Documenti aggiornati, poi review dell'agente sul risultato.

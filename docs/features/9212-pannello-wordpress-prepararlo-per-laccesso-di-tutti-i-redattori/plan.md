> Ticket: oc:9212
> Stato: seguito, con 5 divergenze annotate in notes.md · approvato il 2026-12-27

# Pannello WordPress per tutti i redattori: piano di wp-forestas

> **Per chi esegue:** superpowers:executing-plans, un task alla volta. Nessun `git add`, `git commit` o `git push` durante
> l'esecuzione: il primo commit lo fa il dev. `overview.md` non si tocca: le modifiche ai requisiti vanno in `notes.md`.

**Goal:** un redattore nuovo lavora nel pannello senza fare danni, lascia note a chi viene dopo e può tornare indietro su
tutto quello che scrive.

**Architecture:** un file del child per ogni funzione, tutti in `inc/`. I dati fuori dal testo si conservano in un solo meta
sulla revisione, non con `revisions_enabled` di WordPress: quello svuoterebbe i campi ripristinando una versione vecchia e li
toglierebbe dall'anteprima. Traduttori e link di traduzione usano le funzioni di WPML, il filtro le sue tabelle.

**Tech Stack:** WordPress 7.1.4 in locale e 7.2 sui server, PHP 8.3, WPML 5.1.0, editor classico, Apache 2.4, Playwright.

**Spec:** [overview.md](overview.md)

## Global Constraints

- Tutto in `wp-forestas`; niente in `wp-package`. Identificatori in inglese; commenti e documenti in italiano, senza nomi di
  persone né dati personali. Testi a schermo con `forestas_testo( italiano, inglese )`.
- Una traduzione si riconosce con `forestas_accordion_is_translation()`, la Home (italiana e inglese) con
  `forestas_home_is_home_page()`, il contenuto inviato con `forestas_is_submitted_post()`: non se ne scrivono di nuove.
- Lingue lette da WPML (`wpml_default_language`, `wpml_active_languages`), mai `en-us` scritto nel codice.
- Test PHP: `docker exec -u www-data wordpress-forestas wp eval-file wp-content/themes/forestas-child/tests/<file>`; blocco
  iniziale copiato da `tests/accordion-admin.php`; esce «PASS». Ogni test cancella i suoi contenuti, anche su errore.
- Tipi con note e versioni: `post`, `page`, `evento`, `da_sapere`, `slide`. Filtro: gli stessi senza `slide`.
- `Version` di `style.css` da 1.22.0 a 1.23.0.

## Review Focus

- Un redattore preme «Aggiorna» due volte, o riapre la pagina con «Indietro»: la nota non si ripete (Task 3).
- «Modifica rapida» e modifica di gruppo di un evento: la versione nuova conserva data e galleria di prima (Task 2).
- Ripristino di una versione con una foto cancellata dalla libreria: le altre foto tornano, nessun errore (Task 2).
- Il redattore ha la Home aperta da prima del rilascio e salva: lo shortcode resta (Task 8).
- Elenco filtrato e poi «Cerca» o cambio di mese: il filtro resta selezionato (Task 5).

### Task 1: tasti dell'editor e testo guida

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4)

**File:** modifica `inc/editor-buttons.php`, `tests/editor-buttons.php`, `functions.php`; crea `inc/editor-guide.php`,
`tests/editor-guide.php`.

**Interfacce prodotte:**
- `forestas_remove_editor_buttons( array $buttons ): array` toglie anche `wp_more` e aggiunge `pastetext` dopo `link`
- `forestas_remove_editor_buttons_row2( array $buttons ): array` su `mce_buttons_2`: toglie `hr`, `forecolor`, `pastetext`
- `forestas_editor_formats( array $settings ): array` su `tiny_mce_before_init`:
  `block_formats` = `Paragraph=p;Heading 2=h2;Heading 3=h3;Heading 4=h4;Heading 5=h5;Heading 6=h6` (TinyMCE traduce i nomi)
- `forestas_remove_quicktags()` toglie anche `more`
- `forestas_editor_guide( WP_Post $post ): void` su `edit_form_after_editor`

- [x] Aggiorna `tests/editor-buttons.php`, per editor e amministratore:
  - `wp_more`, `hr`, `forecolor` in nessuna riga; `more` non in «Codice»; `pastetext` una volta sola, nella prima riga
  - formati: esattamente i sei sopra, senza `h1` e `pre`; tutti gli altri tasti uguali e nello stesso ordine
- [x] Scrivi `tests/editor-guide.php`: su una news, un evento e un «Da sapere» italiani l'uscita ha «Come scrivere il testo» e
  le cinque voci di [R4](overview.md#r4); il riquadro è «Allegati, collegamenti e galleria» su news ed evento, «Allegati e galleria» su «Da
  sapere»; uscita vuota su pagina, slide e traduzione inglese
- [x] Lanciali: falliscono. Implementa; il nome del riquadro si prende da dove lo registra `inc/pagine-statiche-admin.php`,
  non si riscrive. Aggiorna il commento in testa a `inc/editor-buttons.php`
- [x] Rilanciali: PASS. In Playwright, da redattore, apri una news di prova con un `h1`, un `pre`, un `hr`, un testo colorato e
  `<!--more-->`, salva senza toccarla: il `post_content` è identico

### Task 2: versioni complete

⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-2-dati-nelle-versioni).

Requisiti: [R19](overview.md#r19), [R21](overview.md#r21), [R22](overview.md#r22), [R23](overview.md#r23)

**File:** crea `inc/revision-data.php`, `tests/revision-data.php`; modifica `functions.php`, `wpml-config.xml` (i due meta
della revisione con `action="ignore"`).

**Interfacce prodotte:**
- `const FORESTAS_REVISION_TYPES` (i cinque tipi) e `const FORESTAS_META_REVISION_DATA = '_forestas_revision_data'`:
  `[ 'fields' => [ meta_key => valore ], 'baseline' => bool ]`
- `forestas_revision_fields( int $post_id ): array`: `meta_key => etichetta`, per tipo; su una traduzione solo i campi che
  `wpml-config.xml` segna `translate`; sulla Home anche tutti i `_forestas_home_*`
- `forestas_revision_read( int $post_id ): array`: i valori di adesso; un campo assente non è nell'array
- `forestas_revision_data( int $revision_id ): ?array`: null se la versione non li ha
- `forestas_revision_store( int $revision_id, int $post_id, bool $baseline = false ): void`
- `forestas_revision_ensure_baseline( int $post_id ): void` su `pre_post_update`
- `forestas_revision_restore( int $post_id, int $revision_id ): void` su `wp_restore_post_revision`, priorità 20

| Tipo | Campi, oltre a `_thumbnail_id` |
|---|---|
| `post` | `wpf_allegati`, `wpf_galleria`, `wpf_collegamenti`, `wpf_in_evidenza` |
| `evento` | gli stessi, più `wpf_evento_inizio`, `wpf_evento_fine`, `wpf_evento_luogo` |
| `da_sapere` | `wpf_allegati`, `wpf_galleria`, `wpf_in_evidenza` |
| `page` | `wpf_allegati`, `wpf_galleria`, `_wpf_colore`, `_wpf_testata`; sulla Home i `_forestas_home_*` |
| `slide` | i cinque `_forestas_slide_*` del riquadro «Slide» |

- [x] Scrivi `tests/revision-data.php`:
  - cambiare solo la data di un evento crea una versione; salvare senza cambiare niente no
  - evento dal 10 al 17 maggio, ripristino della prima versione: testo e data tornano, la galleria aggiunta dopo sparisce
  - versione senza `_forestas_revision_data`: il ripristino cambia il testo e lascia data, luogo, allegati e galleria
  - contenuto senza versioni, prima modifica: ne restano due; la prima ha testo e dati di partenza, `baseline` vero e
    l'autore del contenuto, non chi salva
  - ultima versione vecchia ma uguale al contenuto: riceve i dati, non se ne crea un'altra
  - ripristino dell'italiano: `wpf_evento_inizio` dell'inglese uguale all'italiano; ripristino dell'inglese:
    `wpf_evento_inizio` invariato su entrambi
  - dopo un ripristino l'ultima versione ha i dati ripristinati, non quelli di prima
  - galleria con un allegato cancellato: tornano gli altri; `wp_update_post()` senza `$_POST`, come «Modifica rapida»: la
    versione nuova conserva data e galleria
  - `forestas_revision_data()` di un salvataggio automatico è null
- [x] Lancialo: fallisce. Implementa. Due punti che i test non dicono:
  - `wp_restore_post_revision()` crea la versione nuova prima di rimettere i dati: alla fine si riscrivono i dati di quella
    versione e si chiama `wp_update_post( [ 'ID' => $post_id ] )`, così WPML copia i campi condivisi e ricalcola se l'inglese
    è da aggiornare. Sulla Home poi `wmwp_poi_selections_refresh()`
  - confronto fra versioni sui valori normalizzati: un id può essere testo o numero
- [x] Rilancialo: PASS, e PASS anche `tests/accordion-admin.php`, `tests/home.php`, `tests/slide-admin.php`

### Task 3: nota della revisione

Requisiti: [R5](overview.md#r5), [R6](overview.md#r6), [R8](overview.md#r8), [R9](overview.md#r9)

**File:** crea `inc/revision-notes.php`, `tests/revision-notes.php`; modifica `functions.php`.

**Usa:** `FORESTAS_REVISION_TYPES`, `forestas_revision_data()`.

**Interfacce prodotte:**
- `const FORESTAS_META_REVISION_NOTE = '_forestas_revision_note'`, al massimo 500 caratteri
- `forestas_revision_submitted_note( int $post_id ): string`: vuota senza nonce, per un altro contenuto o con
  `wp-preview=dopreview`
- `forestas_revision_notes( int $post_id, int $limit = 5 ): array` di `[ 'date', 'author', 'note' ]`, dalla più recente
- `forestas_revision_note_box( WP_Post $post ): void`: riquadro laterale «Nota della revisione», priorità alta

Testi: etichetta «Cosa hai cambiato (facoltativo)»; aiuto «La legge chi apre questo contenuto dopo di te. Non si vede sul
sito.»; elenco «Ultime note»; link «Tutte le revisioni»; senza note «Nessuna nota, per ora.»

- [x] Scrivi `tests/revision-notes.php`:
  - la nota sta sulla versione, non sul contenuto; una nota da sola crea una versione; una nota vuota no
  - sei note: se ne leggono cinque, dalla più recente, con data e nome; dopo un ripristino sono le stesse
  - la casella è vuota anche quando ci sono note; HTML nella nota esce come testo
  - pubblicando l'italiano con la sua traduzione, l'inglese non ha note
  - con `wp-preview=dopreview` nessuna nota salvata; un salvataggio automatico non ne ha
  - lo stesso invio ripetuto due volte lascia una nota sola
  - la pagina pubblica, la ricerca e `wp/v2` di `slide` e `post` non contengono il testo della nota
- [x] Lancialo: fallisce. Implementa: salvataggio su `_wp_put_post_revision`, versione forzata con
  `wp_save_post_revision_post_has_changed`. Contro il doppio invio: se l'ultima nota ha stesso testo e stesso autore e il
  contenuto non è cambiato, non si crea niente
- [x] Rilancialo: PASS

### Task 4: pagina delle revisioni

⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-4-pagina-delle-revisioni).

Requisiti: [R7](overview.md#r7), [R20](overview.md#r20), [R21](overview.md#r21)

**File:** crea `inc/revision-screen.php`, `tests/revision-screen.php`; modifica `functions.php`.

**Usa:** `forestas_revision_data()`, `forestas_revision_fields()`, `FORESTAS_META_REVISION_NOTE`.

**Interfacce prodotte:**
- `forestas_revision_field_text( string $key, mixed $value ): string`: il valore come lo legge una persona
- `forestas_revision_diff( array $fields, $from, WP_Post $to ): array` su `wp_get_revision_ui_diff`, priorità 20

- [x] Scrivi `tests/revision-screen.php`:
  - la prima riga è «Nota» con il testo della versione; su quella di partenza «Stato di partenza, conservato in automatico»
  - data cambiata: riga «Data di inizio» con `10/05/2027` e `17/05/2027`; galleria: nomi dei file, non numeri; foto cancellata:
    «File non più nella libreria»; «in evidenza»: «Sì» e «No»; POI della home: i nomi
  - versione senza dati: riga «Data, foto e allegati» con «Non conservati in questa versione: ripristinandola restano quelli di
    adesso.»
  - `revision.php` ha l'avviso «Ripristina riporta indietro testo, foto e dati di questa schermata. Non cambia categorie, tag,
    indirizzo della pagina, stato, data di pubblicazione e SEO.»
- [x] Lancialo: fallisce. Implementa con `wp_text_diff()`, come `forestas_accordion_revision_diff()`; etichette riusate da
  `forestas_revision_fields()`. Rilancialo: PASS

### Task 5: filtro «Traduzione inglese»

⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-5-filtro-traduzione-inglese).

Requisiti: [R10](overview.md#r10), [R11](overview.md#r11)

**File:** crea `inc/translation-filter.php`, `tests/translation-filter.php`; modifica `functions.php`.

**Interfacce prodotte:**
- `forestas_translation_filter_options(): array`: `with` «Con inglese», `without` «Senza inglese», `outdated` «Inglese da
  aggiornare»
- `forestas_translation_filter_where( string $where, WP_Query $query ): string` su `posts_where`, solo per la query principale
  di `edit.php`; parametro `forestas_english`

- [x] Scrivi `tests/translation-filter.php`, con contenuti di prova in ogni caso:
  - traduzione assente, o in bozza con l'italiano online: `without`; in bozza con l'italiano in bozza: `with`
  - online con `needs_update` 1, oppure con stato WPML diverso da 10: `outdated`; stato 10 o senza riga di stato: `with`
  - per ogni tipo la somma delle tre voci è il totale dell'elenco, e nessun contenuto è in due voci
  - valore sconosciuto nell'indirizzo: elenco intero; pannello in inglese o «Tutte le lingue», o WPML spento: niente filtro
  - con ricerca, mese e categoria il risultato è l'intersezione, e la voce scelta resta `selected`
- [x] Lancialo: fallisce. Implementa con `EXISTS` su `icl_translations` e `icl_translation_status`; tendina con etichetta
  «Traduzione inglese» in `screen-reader-text`, prima voce «Traduzione inglese: tutte». Rilancialo: PASS
- [x] Confronta i numeri con una query in sola lettura in produzione: news 91 senza inglese, eventi 8, «Da sapere» 23, pagine 9
  da aggiornare

### Task 6: ogni redattore può tradurre

Requisito: [R18](overview.md#r18)

**File:** crea `inc/translators.php`, `tests/translators.php`; modifica `functions.php`.

**Interfacce prodotte:**
- `forestas_ensure_translator( WP_User $user ): void`, per l'utente collegato su `init`: con il ruolo `editor` aggiunge la
  capacità `translate` e il meta `{prefisso}language_pairs` con tutte le coppie fra le lingue attive, come i redattori di
  produzione: `{"it":{"en-us":1},"en-us":{"it":1}}`
- `forestas_remove_translator( int $user_id, string $role, array $old_roles ): void` su `set_user_role`

- [x] Scrivi `tests/translators.php`, con utenti di prova: editor nuovo → capacità e coppie uguali a quelle sopra; seconda
  chiamata → nessuna scrittura; Editor che diventa Autore → niente capacità né coppie; Autore e amministratore → invariati;
  WPML spento → nessuna scrittura
- [x] Lancialo: fallisce. Implementa, rilancialo: PASS

### Task 7: «Traduci in inglese» nella barra

⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-7-traduci-in-inglese-nella-barra).

Requisiti: [R12](overview.md#r12), [R13](overview.md#r13)

**File:** crea `inc/admin-bar-translate.php`, `tests/admin-bar-translate.php`; modifica `functions.php`, `style.css`
(`Version`).

**Interfacce prodotte:**
- `forestas_translation_link( int $post_id, string $language ): string`: indirizzo completo, o vuoto
- `forestas_translate_admin_bar( WP_Admin_Bar $bar ): void` su `admin_bar_menu`, priorità 999

- [x] Scrivi `tests/admin-bar-translate.php`, con un redattore e con un amministratore, su `/en/`:
  - contenuto non tradotto e contenuto tradotto: niente `edit`, un solo nodo `translate` con «Traduci in inglese» (in inglese
    «Translate into English»), indirizzo con `lang=it`
  - Home inglese: `edit` c'è, `translate` no; sito italiano: barra uguale a prima; elenco e pagina di categoria: uguali a prima
  - utente che non può tradurre: nessuno dei due; link di WPML vuoto per chi può tradurre: barra uguale a prima
- [x] Lancialo: fallisce. Implementa: il link di `wpml_link_to_translation` si chiede con la lingua corrente portata su quella
  predefinita (sotto `/en/` è vuoto per un redattore) e poi rimessa. L'id del nodo resta `translate`, a cui WPML lega l'avviso
  «qualcuno sta già traducendo». Sotto i 782 px WordPress nasconde i nodi che non conosce: serve una regola CSS, con icona e
  testo per lo screen reader
- [x] Rilancialo: PASS. In Playwright, da redattore: clic su una news non tradotta e su una tradotta, si apre l'editor di WPML
  con l'italiano a sinistra e il pannello resta in italiano; a 390 px il tasto si vede e si tocca

### Task 8: Home senza shortcode per i redattori

⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-8-home-senza-shortcode-per-i-redattori).

Requisito: [R14](overview.md#r14)

**File:** crea `inc/home-editor.php`, `tests/home-editor.php`; modifica `functions.php`.

**Interfacce prodotte:**
- `forestas_home_hide_editor(): void` su `load-post.php`: per chi non ha `manage_options`, toglie l'editor dalla Home e stampa
  la frase di [R14](overview.md#r14) con un `<textarea id="content" name="content" hidden>`, così anteprima e salvataggio automatico inviano il
  contenuto come oggi
- `forestas_home_keep_saved( array $data, array $postarr ): array` su `wp_insert_post_data`: per gli stessi utenti
  `post_content` della Home resta quello del database
- `forestas_home_protect( array $caps, string $cap, int $user_id, array $args ): array` su `map_meta_cap`: `delete_post` sulle
  due Home è `do_not_allow` per chi non ha `manage_options`

- [x] Scrivi `tests/home-editor.php`, da redattore, su Home italiana e inglese: niente editor, la frase c'è; salvataggio con
  contenuto vuoto, cambiato o assente → `post_content` identico; ripristino di una versione → identico, testi della home
  ripristinati; cestino negato con il pannello in italiano, in inglese e in «Tutte le lingue». Da amministratore: editor
  presente, contenuto modificabile, cestino come prima. Un'altra pagina: niente di cambiato
- [x] Lancialo: fallisce. Implementa, rilancialo: PASS. In Playwright: «Anteprima» della Home mostra la home intera

### Task 9: regola anti-PHP nell'immagine

Requisiti: [R15](overview.md#r15), [R16](overview.md#r16)

**File:** crea `docker/configs/php/wp-hardening.conf` (uguale, riga per riga, a quello in produzione) e
`docker/scripts/config/tests/wp-hardening.php`; modifica `docker/configs/php/Dockerfile`:
`COPY docker/configs/php/wp-hardening.conf /etc/apache2/conf-enabled/wp-hardening.conf`.

- [x] Confronta il file con quello del container di produzione, in sola lettura: `diff` vuoto
- [x] Scrivi il test, con file di prova che cancella e richieste a `http://127.0.0.1`: `.php`, `.PHP` e `.phtml` in `uploads`,
  `.php` in `languages` e nella radice di `wp-content` → 403, anche con un `.htaccess` in `uploads` che prova a riaccendere
  PHP; un `.jpg` in `uploads`, la home e `wp-login.php` → 200
- [x] Lancialo: fallisce. Ricrea il container con `scripts/wordpress-up.sh` di `forestas`, poi `apache2ctl configtest` dice
  `Syntax OK` e il test dà PASS
- [x] Dal pannello locale: carica una foto, aggiorna le traduzioni, installa e cancella un plugin gratuito di prova

### Task 10: verifica completa

Requisito: [R17](overview.md#r17)

- [x] Tutti i test del child e di `docker/scripts/config/tests/`, in parallelo dove non toccano le stesse option: PASS. Test JS
  con Node 22
- [x] Playwright da redattore su news, evento, «Da sapere», pagina, slide e Home, a 1440 e 390 px: nessun errore in console,
  casella, filtro e tasto usabili solo da tastiera, focus visibile
- [x] WCAG 2.2 AA: etichette collegate, contrasti, zoom al 200%. VoiceOver in Safari solo per il tasto della barra, che sta
  sul sito
- [x] Prova da capo a fondo di [R19](overview.md#r19): evento con data, luogo e galleria, tre modifiche con nota, ripristino dalla pagina delle
  revisioni, controllo della pagina italiana e di quella inglese

### Task 11: documentazione

- [x] Crea `docs/knowledge/9212-pannello-wordpress-per-i-redattori.md`: tasti, note, versioni (cosa conservano, cosa no, perché
  non `revisions_enabled`), filtro, barra, traduttori, Home, regola anti-PHP
- [x] Aggiorna `docs/knowledge/8759-import-delle-news-da-drupal.md` dove parla dell'editor, l'indice e le trappole di
  `CLAUDE.md`: un campo nuovo dell'editor va in `forestas_revision_fields()`, altrimenti «Ripristina» non lo riporta
- [x] `feature-docs-check.sh <cartella> prima-del-commit` senza errori

## Rilascio

1. Review in loop con un agente senza contesto, poi PR di `wp-forestas` verso `develop` (squash), `develop` → `main` con merge
   commit, puntatore in `forestas` verso `develop`: parte il deploy su dev.
2. Su dev e poi UAT: indirizzi `.php` di [R15](overview.md#r15), caricamento di una foto, aggiornamento delle traduzioni, i due redattori di UAT che
   oggi non possono tradurre, un evento ripristinato. Conta prima e dopo contenuti e revisioni.
3. Produzione con la release di `forestas`: stessi controlli con contenuti di prova in bozza. La regola arriva dall'immagine;
   la copia sul server resta, perché serve se si torna alla versione prima.

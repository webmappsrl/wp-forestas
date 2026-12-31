> Ticket: oc:9264
> Stato: seguito, con 4 divergenze annotate in notes.md · approvato il 2026-12-30

# Piano — bacheca WordPress: ricerca e ultime attività

**Obiettivo:** due riquadri nella bacheca, «Cerca nei contenuti» e «Ultime attività», al posto di «Attività» di WordPress.
Requisiti: [overview.md](overview.md).

**Architettura:** una tabella conserva chi ha salvato e quando un contenuto è andato online (`inc/content-activity.php`). I riquadri
(`inc/dashboard-content.php`) leggono contenuti e tabella con query proprie, che WPML non filtra, e disegnano le righe sul server; il
JavaScript chiede altre righe ad `admin-ajax.php` e sostituisce l'elenco.

**Come si lavora:** un task alla volta nella sessione principale (`superpowers:executing-plans`), prima il test e poi il codice. Nessun
commit durante l'esecuzione: il primo lo fa il dev. L'overview non si tocca: ogni cambiamento va in `notes.md`.

**Dove si prova:** una copia isolata, container `lab9264-wp` e `lab9264-db`, con WordPress 7.2 e gli stessi plugin e impostazioni della
produzione, senza internet e con email finte. Mai il WordPress locale, i container di altri lavori o i server. Un test PHP si lancia con
`WMWP_LOCAL_TESTS=1` e `wp eval-file wp-content/themes/forestas-child/tests/<file>.php`, e stampa `PASS`.

## Vincoli per tutti i task
- Tipi: `FORESTAS_REVISION_TYPES` (`post`, `page`, `evento`, `da_sapere`, `slide`). Stati: `publish`, `future`, `draft`, `pending`, `private`;
  `trash` solo in «Ultime modifiche».
- 10 righe per volta, 50 al massimo, anche se la richiesta ne chiede di più.
- Riquadri e risposte solo con `edit_others_pages`, come le statistiche; il link di modifica solo con `edit_post` su quel contenuto.
- Testi con `forestas_framing_text()`, date nel fuso del sito, ogni valore con l'escape.
- Nessun campo nuovo sui contenuti, nessuna modifica agli script di export ([R14](overview.md#r14)).

## Casi da non dimenticare
- Parole con `%`, `_`, virgolette o `<script>`: si cercano come sono scritte e non diventano codice (task 2 e 3).
- Due ricerche una dietro l'altra: resta la risposta dell'ultima (task 4).
- Un collega salva fra due «Mostra altri»: nessuna riga doppia o saltata, perché il server rimanda l'elenco intero (task 3).
- Bozza senza titolo: «(senza titolo)», con il link (task 3).
- Utente cancellato: la sola data, nessun errore (task 1).

## Task 1 — Chi ha modificato e quando è andato online
> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1).
**File:** nuovo `themes/forestas-child/inc/content-activity.php`, caricato in `functions.php` dopo `inc/revision-notes.php`; nuovi
`tests/content-activity.php` e `docker/scripts/config/tests/activity-export.php`.

**Nomi:**
- Tabella `{$wpdb->prefix}forestas_content_activity`: `post_id` chiave primaria, `user_id`, `modified_at`, `published_at` (anche vuoti).
- `forestas_activity_install(): bool` — su `init`, crea la tabella se l'option `forestas_activity_db_version` non è quella del codice.
  Falso se la tabella non c'è: allora non si scrive niente e i riquadri mostrano le sole date.
- `forestas_activity_record_edit( int $post_id ): void` — su `wp_after_insert_post`, priorità 100: utente corrente e `post_modified` riletto.
  Non da WP-CLI, da cron, senza utente, per una revisione o un `auto-draft`.
- `forestas_activity_record_publish( string $new, string $old, WP_Post $post ): void` — su `transition_post_status`, quando un contenuto
  diventa `publish`: ora corrente. Vale anche dal cron, che pubblica i programmati; non da uno script di WP-CLI.
- `forestas_activity_is_script(): bool` — vero in WP-CLI fuori dal cron; il filter `forestas_activity_is_script` serve ai test.
- `forestas_activity_editor( WP_Post $post ): int` — l'utente se `modified_at` è uguale a `post_modified`. Senza una riga: l'autore
  dell'ultima versione, se ha la stessa data, coincide con `_edit_last` e non è un amministratore. Altrimenti 0.
- `forestas_activity_note( WP_Post $post ): string` — nota dell'ultima versione, solo se ha la data di `post_modified`. Legge id e data
  dell'ultima versione, non tutte le versioni.
- Su `deleted_post` la riga si toglie.

- [x] Test, che devono fallire: salvataggio di un redattore → il suo id; poi una modifica da script → 0; due redattori → il secondo;
  contenuto di prima con versione e `_edit_last` d'accordo → quel redattore, in disaccordo o amministratore → 0; cestinato → chi l'ha
  tolto; utente cancellato → nessun nome ([R8](overview.md#r8)).
- [x] Test, che devono fallire: nota del lunedì e salvataggio del martedì senza nota → vuota ([R9](overview.md#r9)); italiano pubblicato
  ieri e inglese oggi → l'inglese ha la data di oggi; un programmato pubblicato dal cron ha la sua ([R10](overview.md#r10)).
- [x] Test dell'export, che deve fallire se il dato esce: un redattore di prova salva la Home, `export.php` gira con `WPF_EXPORT_DIR` in una
  cartella temporanea, e nei file non ci sono il nome della tabella, il login, l'email e il nome del redattore
  ([R14](overview.md#r14)). Si prova anche al contrario: scrivendo apposta il login in un campo della Home, il test deve accorgersene.
- [x] Codice, poi i due test, `revision-notes.php`, `revision-data.php` e `tests/home-meta.php` danno `PASS`.

## Task 2 — Le query della ricerca e delle due schede
> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2).
**File:** nuovo `themes/forestas-child/inc/dashboard-content.php`, caricato dopo `inc/admin-bar-translate.php` e prima di
`inc/site-stats-admin.php`; nuovo `tests/dashboard-content.php`.

**Nomi:**
- `FORESTAS_DASHBOARD_STEP = 10`, `FORESTAS_DASHBOARD_MAX = 50`, `FORESTAS_DASHBOARD_MIN_LETTERS = 2`.
- `forestas_dashboard_normalize( string $text ): string` — minuscole, senza accenti, apostrofi e trattini tutti uguali, spazi semplici.
- `forestas_dashboard_search_ids( string $text ): array` — tutti gli id, già in ordine. Il database sceglie i candidati con un `LIKE` per
  parola (al massimo 12 parole; apostrofi e trattini diventano `_`) su titolo, riassunto, testo, `FORESTAS_ACCORDION_SEARCH` e
  `FORESTAS_META_SLIDE_HEADING`. Poi ogni parola si cerca nel testo senza tag e shortcode. Prima chi le ha tutte nel titolo.
- `forestas_dashboard_modified_ids( int $limit ): array` — `post_modified`, poi `ID`, dal più recente.
- `forestas_dashboard_published_ids( int $limit ): array` — online, per `published_at` o, se manca, per `post_date`; senza `published_at`
  solo `post` e `da_sapere`.
- `forestas_dashboard_scheduled_ids(): array` — i prossimi 5 `future`, dal più vicino.

- [x] Test della ricerca, che devono fallire: ogni tipo e ogni stato di [R1](overview.md#r1), inglese compreso con il pannello in
  italiano; cestino e foto no; accordion e titolo della slide; «strong» non trova un grassetto; titolo con `’` e `–` trovato con `'` e
  `-` e viceversa; «R.E.S.»; una parola che manca → niente; `100%` e `a_b` alla lettera; titolo prima del testo
  ([R2](overview.md#r2)).
- [x] Test delle schede, che devono fallire: ordine e cestino ([R7](overview.md#r7)); pagina, evento e slide di prima fuori, gli stessi
  pubblicati adesso dentro ([R10](overview.md#r10)); programmati dal più vicino.
- [x] Codice, poi `PASS`. Tempi sulla copia: «sentiero» sotto i 100 ms.

## Task 3 — Righe, riquadri e risposta del server
> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3).
**File:** `inc/dashboard-content.php`, `tests/dashboard-content.php`, `tests/site-stats-admin.php`.

**Nomi:**
- `forestas_dashboard_row( WP_Post $post, string $list ): string` — `$list` è `search`, `modified`, `published` o `scheduled`.
- `forestas_dashboard_list( string $list, int $shown, string $text = '' ): array` — `[ 'html', 'total', 'shown', 'message' ]`; `$shown` fra 10
  e 50.
- Azione `wp_ajax_forestas_dashboard_list`, con nonce e permesso; risponde con quell'array. Con nonce scaduto o senza permesso 403.
- Riquadri `forestas_content_search` (`normal`, `high`) e `forestas_content_activity` (`side`, `high`); `dashboard_activity` tolto a tutti.
- Parametro `forestas_search` nell'indirizzo della bacheca: con quello la pagina esce già con i risultati.

**Testi:** «Cerca nei contenuti», «Ultime attività», «Ultime modifiche», «Ultimi pubblicati», «In programma», «Mostra altri», «Modifica
traduzione», «Vedi sul sito», «Nel cestino», «N contenuti trovati», «Nessun contenuto con queste parole», «Scrivi almeno due lettere»,
«Sono i primi 50: aggiungi una parola per trovare gli altri», «Per i contenuti più vecchi usa la ricerca».

- [x] Test delle righe, che devono fallire: italiano online → modifica e «Vedi sul sito»; bozza, programmato e privato con lo stato; slide
  con il titolo sul sito; inglese → titolo al sito e «Modifica traduzione» a WPML; bozza e slide inglesi senza link nel titolo; Home
  inglese in WordPress; cestinato → cestino; senza titolo; titolo e nota con `<script>` stampati come testo
  ([R3](overview.md#r3), [R4](overview.md#r4), [R8](overview.md#r8), [R9](overview.md#r9)).
- [x] Test degli elenchi, che devono fallire: 10, 20 e 50 righe, 5000 richieste → 50, scritta dopo 50 ([R5](overview.md#r5)); totale e
  messaggi ([R6](overview.md#r6)); autore e abbonato senza riquadri e con 403 ([R13](overview.md#r13)).
- [x] Test della bacheca, che devono fallire: la ricerca prima e le statistiche seconde nella colonna, anche con un ordine salvato;
  «Attività» assente per redattore e amministratore ([R11](overview.md#r11)). `site-stats-admin.php` si adegua.
- [x] Codice, poi i test danno `PASS`. I link delle traduzioni si calcolano solo per le righe stampate.

## Task 4 — Uso nel browser
> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-4).
**File:** nuovi `assets/js/dashboard-content.js` e `assets/css/dashboard-content.css`; `style.css` (`Version` alla prima libera, da
ricontrollare con `develop` prima della PR).

- Ricerca con Invio o con il pulsante, non a ogni lettera. Il JavaScript annulla la richiesta di prima.
- `history.replaceState()` con `forestas_search`: «Indietro» e il ritorno da WPML ritrovano i risultati.
- Schede con `role="tablist"`, frecce della tastiera e un solo elenco caricato all'inizio; «Ultimi pubblicati» si chiede al primo clic.
- Numero dei risultati e messaggi in una zona `role="status"`; dopo «Mostra altri» il focus sul titolo della prima riga nuova (se non è un
  link, sulla riga).
- Senza rete o con la sessione scaduta: messaggio, testo ancora nel campo, elenco di prima al suo posto. Senza JavaScript il modulo
  funziona ricaricando la pagina.

- [x] Codice, poi prova nel browser a 1440, 1024 e 390px, pannello in italiano e in inglese, con un redattore e un amministratore
  ([R5](overview.md#r5), [R6](overview.md#r6), [R7](overview.md#r7)).
- [x] Ritorno dalla traduzione di WPML e da «Indietro»: parola e risultati ci sono ancora ([R6](overview.md#r6)).
- [x] Accessibilità: axe WCAG 2.2 AA, sola tastiera, zoom 200% ([R12](overview.md#r12)).
- [x] VoiceOver in Safari, in italiano e in inglese ([R12](overview.md#r12)). ⚠️ Correzioni in [notes.md](notes.md#task-4).

## Task 5 — Verifica come la redazione
- [x] Un giro da redattore su news, evento, «Da sapere», pagina, slide, Home e traduzione: creare, salvare con e senza nota, programmare,
  pubblicare, cestinare, ripristinare. Dopo ogni passo si guarda la riga nelle due schede e nella ricerca.
- [x] Errori apposta: campo vuoto, una lettera, parola che non c'è, «Mostra altri» premuto due volte, due schede del browser, accesso
  scaduto, rete spenta.
- [x] Tutti i test PHP e JS del child e di `docker/scripts/config/tests`, confrontati con un giro fatto prima delle modifiche: nessun
  fallimento nuovo. Ricerca pubblica del sito uguale a prima ([R13](overview.md#r13)).
- [x] Review di un agente senza contesto; si corregge e si ripete finché non restano problemi bloccanti.
- [x] Documenti: `docs/knowledge/9212-pannello-wordpress-per-i-redattori.md`, `docs/knowledge/9232-…md` (posto delle statistiche), indice e
  trappole del `CLAUDE.md`.

## Task 6 — Rilascio
- [x] Riallineamento a `develop`, primo commit del dev, chiusura dei documenti, PR verso `develop` (squash). Messaggio:
  `feat(oc:9264): ricerca dei contenuti e ultime attività nella bacheca`.
- [ ] `main` di `wp-forestas` e puntatore in `forestas` solo quando lo dice il dev; poi verifica su dev e UAT con dati veri. Produzione
  quando lo dice il dev.
- [ ] Container e volumi `lab9264-*` tolti.

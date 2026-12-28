> Ticket: oc:9232
> Stato: seguito, con 2 divergenze annotate in notes.md · approvato il 2026-12-26

# Statistiche delle visite nella bacheca — piano

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans. I passi usano le caselle `- [ ]`.

**Goal:** un riquadro nella bacheca di WordPress con tre widget di Web Analytics Italia (WAI) e due pulsanti per il mese.

**Architecture:** un file PHP del child decide cosa mostrare (statistiche, scritta fuori produzione, scritta «non
configurate») e stampa due pannelli, uno per mese, ognuno con tre `iframe` `loading="lazy"`. I pulsanti mostrano un pannello e
nascondono l'altro: un `iframe` nascosto non si carica, quindi WAI riceve richieste solo per ciò che si vede.

**Tech Stack:** PHP 8.3, WordPress, JavaScript senza librerie, CSS.

**Spec:** [overview.md](overview.md)

## Global Constraints

- Repo `wp-forestas`, tutto nel child `themes/forestas-child/`. Niente in `wp-package`.
- Nessun `git add`, `git commit` o `git push` durante l'esecuzione: il primo commit lo fa il dev.
- Il numero del sito su WAI non si scrive in nessun file del repo; nei test si usa `12345` ([R9](overview.md#r9)).
- Identificatori in inglese; commenti e testi in italiano. Testi del riquadro con `forestas_framing_text()`
  (`inc/image-framing.php`), che segue la lingua dell'utente ([R8](overview.md#r8)).
- I test PHP girano solo in locale, con il blocco iniziale `WMWP_LOCAL_TESTS` copiato da `tests/footer-admin.php`.

## Review Focus

1. Il 31 dicembre, il 31 marzo e il 1° gennaio «Mese scorso» deve essere il mese prima ([R11](overview.md#r11)): Task 1.
2. `WAI_SITE_ID` con spazi attorno vale; con lettere, vuota o assente dà «non configurate»: Task 1.
3. Un utente italiano con il filtro WPML su «Tutte le lingue» vede l'italiano: Task 1.
4. Il dominio senza `www`, con un altro sottodominio o con la porta non è la produzione: Task 1.
5. Riquadro chiuso, o nascosto da «Impostazioni schermata»: nessuna richiesta a WAI: Task 2.

---

### Task 1: il riquadro e le sue regole

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1-il-riquadro-e-le-sue-regole)

**Files:**
- Create: `themes/forestas-child/inc/site-stats-admin.php`
- Modify: `themes/forestas-child/functions.php` (un `require_once` dopo `inc/photo-details-admin.php`)
- Modify: `.env-example` (in fondo)
- Test: `themes/forestas-child/tests/site-stats-admin.php`

**Interfaces — Produces:**
- `FORESTAS_SITE_STATS_BOX = 'forestas_site_stats'`, `FORESTAS_SITE_STATS_HOST = 'www.sardegnasentieri.it'`,
  `FORESTAS_SITE_STATS_CAPABILITY = 'edit_others_pages'`
- `forestas_site_stats_site_id(): string` — `WAI_SITE_ID` dall'ambiente, senza spazi attorno; vuota se non è di sole cifre
- `forestas_site_stats_status( string $home_url, string $site_id ): string` — `elsewhere`, `not-configured` o `ready`
- `forestas_site_stats_months( DateTimeImmutable $today ): array` — `[ 'last' => 'AAAA-MM-01', 'current' => 'AAAA-MM-01' ]`
- `forestas_site_stats_url( string $widget, string $month, string $site_id, string $language ): string` — `$widget` è
  `summary`, `trend` o `pages`
- `forestas_site_stats_html( string $status, string $site_id, DateTimeImmutable $today ): string`
- Markup per il Task 2: contenitore `.forestas-site-stats`, pulsanti `button[data-month]`, pannelli `div[data-panel]`, con
  valori `last` e `current`; ogni widget è `.forestas-site-stats__widget--<widget>` con un `h3` e un `iframe`

- [x] **Step 1: scrivere il test** `tests/site-stats-admin.php`, con queste verifiche:

```php
// R11: mesi giusti anche a fine mese e a Capodanno
foreach ( [
	'2026-12-26' => [ '2026-11-01', '2026-12-01' ],
	'2026-12-31' => [ '2026-11-01', '2026-12-01' ],
	'2027-01-01' => [ '2026-12-01', '2027-01-01' ],
	'2027-03-31' => [ '2027-02-01', '2027-03-01' ],
] as $day => [ $last, $current ] ) {
	$check( [ 'last' => $last, 'current' => $current ] === forestas_site_stats_months( new DateTimeImmutable( $day ) ), 'mesi del ' . $day );
}

// R5, R10: cosa mostra il riquadro
$check( 'ready' === forestas_site_stats_status( 'https://www.sardegnasentieri.it/en/', '12345' ), 'produzione con il numero' );
$check( 'not-configured' === forestas_site_stats_status( 'https://www.sardegnasentieri.it', '' ), 'produzione senza numero' );
foreach ( [ 'https://sardegnasentieri.it', 'https://wp.example.test', 'http://localhost:8090', 'https://www.sardegnasentieri.it.example.test' ] as $url ) {
	$check( 'elsewhere' === forestas_site_stats_status( $url, '12345' ), 'non è la produzione: ' . $url );
}

// R9: il numero arriva solo dall'ambiente
foreach ( [ '12345' => '12345', ' 12345 ' => '12345', '12a45' => '', '' => '' ] as $value => $expected ) {
	putenv( 'WAI_SITE_ID=' . $value );
	$check( $expected === forestas_site_stats_site_id(), 'numero letto da «' . $value . '»' );
}
putenv( 'WAI_SITE_ID' );
$check( '' === forestas_site_stats_site_id(), 'numero assente' );
```

  Le altre verifiche, ognuna con il suo messaggio:
  - `un editor vede il riquadro per primo` e `un autore non lo vede`: dopo `wp_dashboard_setup()`, il riquadro sta in
    `$wp_meta_boxes['dashboard']['normal']['high']` per l'editor e non c'è per l'autore ([R1](overview.md#r1));
  - `sei widget, tre per mese`, `si apre su «Mese scorso»` (pannello `current` con `hidden`, pulsante `last` con
    `aria-pressed="true"`), `ogni iframe ha un titolo con il mese` ([R2](overview.md#r2), [R3](overview.md#r3), [R7](overview.md#r7));
  - `il grafico finisce con il mese del pannello`: `date=` dell'andamento uguale a quella degli altri due widget
    ([R3](overview.md#r3));
  - `la nota sta solo nel mese in corso` ([R4](overview.md#r4)); `link a WAI sotto i widget` ([R6](overview.md#r6));
  - `nessun iframe e nessun pulsante` con `elsewhere` e con `not-configured`, con la scritta esatta
    ([R5](overview.md#r5), [R10](overview.md#r10));
  - `italiano con WPML su tutte le lingue`: utente `it_IT` e `wpml_switch_language` su `all`; `inglese per un utente en_US`,
    con `language=en` negli indirizzi ([R8](overview.md#r8)).

  Il test rimette com'erano `WAI_SITE_ID`, lingua di WPML e utente, e cancella gli utenti creati, anche dopo un errore.

- [x] **Step 2: lanciarlo e vederlo fallire**

  `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/site-stats-admin.php`
  Atteso: `FAIL: funzioni delle statistiche non trovate`.

- [x] **Step 3: scrivere `inc/site-stats-admin.php`**
  - Riquadro con `wp_add_dashboard_widget()` in `wp_dashboard_setup`, contesto `normal`, priorità `high`: WordPress lo stampa
    prima dei riquadri riordinati dall'utente.
  - Indirizzo base `https://api.webanalytics.italia.it/widgets/index.php`, parametri comuni `module=Widgetize`,
    `action=iframe`, `widget=1`, `disableLink=1`, `period=month`, `idSite`, `language`, `date`. Per widget:
    `summary` → `moduleToWidgetize=VisitsSummary`, `actionToWidgetize=get`, `forceView=1`, `viewDataTable=sparklines`;
    `trend` → `VisitsSummary`, `getEvolutionGraph`, `forceView=1`, `viewDataTable=graphEvolution`, `evolution_month_last_n=6`;
    `pages` → `Actions`, `getPageUrls`, `filter_limit=5`, `flat=1`.
  - Ogni `iframe` ha `loading="lazy"` e `referrerpolicy="strict-origin-when-cross-origin"`: WAI risponde solo se riceve il
    dominio di chi lo incorpora.
  - Data di oggi con `current_datetime()`; mesi con `modify( 'first day of last month' )` e `'first day of this month'`.
  - Il pulsante «Mese in corso» ha `aria-describedby` sulla nota.
  - Testi:
    - titolo «Statistiche del sito» / «Site statistics»; pulsanti «Mese scorso» / «Last month», «Mese in corso» / «This month»
    - widget «Riepilogo visite» / «Visits overview», «Andamento degli ultimi 6 mesi» / «Last 6 months», «Pagine più viste» /
      «Most viewed pages»
    - nota «Il mese non è ancora finito: il confronto con quello precedente non è indicativo.» / «The month is not over yet:
      the comparison with the previous one is not meaningful.»
    - fuori produzione «Le statistiche si vedono solo su www.sardegnasentieri.it» / «Statistics are only shown on
      www.sardegnasentieri.it»
    - senza numero «Le statistiche non sono ancora configurate» / «Statistics are not set up yet»
    - in fondo «Se i riquadri restano vuoti, guarda i numeri su Web Analytics Italia (serve l'account, si apre in una nuova
      scheda)» / «If the boxes stay empty, see the figures on Web Analytics Italia (account required, opens in a new tab)»,
      link a `https://webanalytics.italia.it/`

- [x] **Step 4: aggiungere `WAI_SITE_ID=` a `.env-example`**, vuota, con il commento: è il numero del sito nel pannello di WAI,
  diverso dal codice alfanumerico del conteggio; serve solo in produzione; dopo una modifica va lanciato
  `scripts/wordpress-up.sh` di `forestas`.

- [x] **Step 5: rilanciare il test.** Atteso: `PASS`.

### Task 2: pulsanti, aspetto e prova nel browser

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-pulsanti-aspetto-e-prova-nel-browser)

**Files:**
- Create: `themes/forestas-child/assets/js/site-stats.js`, `themes/forestas-child/assets/css/site-stats.css`
- Modify: `themes/forestas-child/inc/site-stats-admin.php` (caricamento dei due file)
- Modify: `themes/forestas-child/style.css` (`Version: 1.23.3`)
- Test: `themes/forestas-child/tests/site-stats-admin.php`

**Interfaces — Consumes:** il markup del Task 1.

- [x] **Step 1: aggiungere al test** `JS e CSS solo nella bacheca`: dopo `do_action( 'admin_enqueue_scripts', 'index.php' )` gli
  handle `forestas-site-stats` sono in coda, con `edit.php` no. Lanciarlo: atteso `FAIL`.
- [x] **Step 2: scrivere JS e CSS.**
  - JS: il clic su un pulsante aggiorna `aria-pressed` e `hidden` dei pannelli. Non cambia il `src` degli `iframe`, che
    aggiungerebbe passi alla cronologia del browser.
  - CSS: altezze secondo la larghezza del riquadro, con una container query. Riepilogo da 692 a 452px, grafico 296 o 260px,
    pagine più viste 360px. `iframe` largo quanto il riquadro, senza bordo. Il pulsante attivo si distingue
    anche senza il colore.
- [x] **Step 3: rilanciare il test.** Atteso: `PASS`.
- [x] **Step 4: provare la bacheca vera con i dati veri.** Con il browser di prova, sul WordPress locale. Atteso:
  - all'apertura tre `iframe` con i dati del mese scorso e nessuna richiesta per quello in corso; dopo il clic gli altri tre;
  - «Indietro» del browser dopo due clic sui pulsanti lascia la bacheca, non torna al mese prima;
  - riquadro chiuso e riquadro nascosto: nessuna richiesta a WAI ([R12](overview.md#r12));
  - a 320, 768, 1280 e 1920px nessun widget tagliato e nessuno scorrimento orizzontale ([R7](overview.md#r7));
  - senza la prova, sul locale: solo la scritta di [R5](overview.md#r5).
- [x] **Step 5: accessibilità.** Tastiera, contrasto, zoom al 200% e VoiceOver in Safari: legge il pulsante attivo, la nota e i
  titoli dei widget. Poi togliere il mu-plugin temporaneo.

### Task 3: conoscenza

**Files:**
- Create: `docs/knowledge/9232-statistiche-del-sito-con-web-analytics-italia.md`
- Modify: `CLAUDE.md` (una riga in «Conoscenza»)

- [x] **Step 1: scrivere la pagina**: come il sito manda le visite a WAI (codice nel campo di Impreza, fuori dal repo: su un sito
  ricreato da zero va rimesso a mano), come funziona il riquadro, perché i mesi interi e il primo del mese scritto per intero,
  perché due pannelli, le strade scartate («ultimi 30 giorni», data «mese scorso» di WAI).
- [x] **Step 2: aggiungere la riga** nell'indice di `CLAUDE.md`.
- [x] **Step 3: controllare** che il numero del sito e i dati personali non siano in nessun file: `git diff` e file nuovi.

## Rilascio

1. `WAI_SITE_ID` nel `.env` di `wp-forestas` in produzione, prima del deploy. Su dev e UAT non serve.
2. Dopo il deploy su dev e UAT: il riquadro mostra la scritta di [R5](overview.md#r5).
3. Dopo il deploy in produzione: i tre widget con i dati, i due pulsanti e il link, con un utente editor.
4. Dopo il deploy in produzione: `/robots.txt` ha le otto regole dei filtri prima della riga `Sitemap`.

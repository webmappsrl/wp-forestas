> Ticket: oc:9076
> Stato: approvato il 2026-12-01, eseguito il 2026-12-01 con le divergenze annotate in notes.md

# Stati nuovi di accatastamento e percorribilità sul sito — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or
> superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** il child `forestas-child` legge le scale nuove `validation-status-0…6` e `walkability-status-0…5` in
filtri, tacche, etichetta, fascia e semaforo della home.

**Architecture:** tutto nel child, sopra il registro degli stati del plugin (`wmwp_status_families`), che resta
invariato. Il child dichiara le due scale e aggiunge in `inc/statuses.php` poche funzioni che contano per
valore-indicatore (il numero in fondo all'identifier) invece che per posizione; dettaglio, ricerca e home le usano
al posto dei calcoli per posizione del plugin. I nomi vengono dallo shard; quelli scritti nel child sono solo il
ripiego della legenda.

**Tech Stack:** PHP 8.3 (WordPress, child di Impreza), CSS, test PHP del child lanciati con `wp eval-file`.

**Spec:** [overview.md](overview.md)

## Global Constraints

- Nessun commit durante l'esecuzione: i blocchi «Commit» sono testo per il dev, che fa il primo commit.
- `wp-package` non si tocca ([R5](overview.md#r5)); tutti i file sono in `wp-forestas/themes/forestas-child/`.
- Identificatori in inglese (funzioni, costanti, chiavi, classi CSS); italiano solo nei commenti e nei testi.
- Nessun identifier vecchio nel child alla fine ([R6](overview.md#r6)).
- Nomi degli stati: quelli dello shard; il numero davanti si toglie dove il valore è già scritto (tacche,
  fascia, legenda). Forma dello shard: `<n> — <nome>` (trattino lungo, `ConfigureTaxonomyTermsCommand::numbered()`).
- Fasce della delibera: 0–1 rosso, 2–3 arancione (giallo nel semaforo), ≥ 4 verde.
- Testi nuovi in italiano e inglese con `forestas_testo()`.
- Dopo ogni modifica di CSS si alza `Version` in `style.css` (oggi `1.21.29`) e si controlla il `?ver=` servito.
- Test: `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/<file>.php`
  → `PASS`. Il WordPress locale legge già lo shard del dev (mu-plugin dello shard locale disattivato): non c'è
  niente da cambiare per provarlo.

## Review Focus

- Percorso senza nessuno stato (16 itinerari e 3 cammini sul dev): accatastamento «0 su 6 · Non ancora
  catalogato», percorribilità «Dato non ancora disponibile», nessuna fascia, nessuna etichetta, fuori dal
  semaforo, nel filtro conta nello 0 dell'accatastamento con il nome dello shard (Task 2, Task 3).
- Stato che nessun sentiero ha (accatastamento 1, 5, 6; percorribilità 3, 5): legenda col nome scritto nel child,
  niente opzione nel filtro (Task 1).
- Pagina inglese: nomi dell'accatastamento in italiano dallo shard, marcati `lang="it"` anche nella legenda
  (Task 3).
- Identifier fuori scala (`walkability-status-9`, `validation-status-x`): nessuna tacca accesa, nessuna fascia,
  nessun errore (Task 1, Task 3).
- Nome lungo dell'etichetta e della barra in alto a 320px: va a capo, la pagina non scorre in orizzontale (Task 5).

---

### Task 1: Scale nel registro, valore-indicatore e legenda

Realizza [R5](overview.md#r5), parte di [R2](overview.md#r2) e [R6](overview.md#r6).

**Files:**
- Modify: `themes/forestas-child/inc/statuses.php`
- Create: `themes/forestas-child/tests/statuses.php`
- Modify: `themes/forestas-child/tests/dettaglio.php:813-818` (le tre verifiche della legenda passano a
  `tests/statuses.php`)

**Interfaces:**
- Produces:
  - `forestas_status_families( array $families ): array` — `validation-status`: `absent` =
    `validation-status-0`, stati `-0` … `-6` senza `name`; `walkability-status` (chiave
    `forestas_walkability_family()`): `absent` = `null`, stati `-0` … `-5` senza `name`; `inclusivity-difficulty`
    invariato.
  - `forestas_status_scales(): array` — `[ 'validation-status', forestas_walkability_family() ]`.
  - `forestas_status_value( string $family, ?string $identifier ): ?int` — il numero dopo `<famiglia>-`, solo se
    la famiglia è una scala e lo stato è nel registro; `null` altrimenti.
  - `forestas_status_scale_total( string $family ): int` — il valore più alto degli stati della scala (6, 5); 0
    per una famiglia che non è una scala.
  - `forestas_status_strip_value( string $name ): string` — toglie `^\d+\s*[—–-]\s+` (ancorato all'inizio:
    «1 — In fase di accreditamento — primo accatastamento» diventa «In fase di accreditamento — primo
    accatastamento»).
  - `forestas_status_band( int $value ): string` — `'red'` per 0–1, `'yellow'` per 2–3, `'green'` da 4.
  - `forestas_status_shard_name( string $family, string $identifier ): ?array` — `array{text: string, lang: ?string}`
    con il nome intero dello shard (numero compreso) dai conteggi della copia
    (`wmwp_tracks_counts()['names'][$family][$identifier]`, `wmwp_text()` nella lingua della pagina); `null` se
    nessun sentiero ha quello stato o la copia non c'è.
  - `forestas_status_legend_entries( string $family ): array` — `array<int, array{text: string, lang: ?string}>`
    per valore (scale) o per livello (`inclusivity-difficulty`, come oggi). Per le scale il nome è
    `forestas_status_shard_name()` con il numero tolto; se è `null`, `FORESTAS_STATUS_LEGEND_NAMES` nella lingua
    della pagina.
  - `forestas_status_legend( string $family ): array` — `array<int, string>`, i soli testi di
    `forestas_status_legend_entries()` (la usa la riga delle sigle dell'accessibilità).
- `FORESTAS_STATUS_LEGEND_NAMES`: chiavi `validation-status-0` … `-6` e `walkability-status-0` … `-5`, valori
  `[ italiano, inglese ]` senza numero; italiano di oc:9077 (`ConfigureTaxonomyTermsCommand`), inglese della
  percorribilità da `terms_en`, inglese dell'accatastamento da `lang/en.json` di forestas (chiavi
  `Validation: …`). `inclusivity-difficulty` invariato.

- [x] **Step 1: Scrivi `tests/statuses.php`** (stessa forma degli altri test: `$check`, `PASS`/`FAIL`, ripristino di
  `WMWP_TRACKS_COPY_OPTION` con `set_exception_handler` come `tests/search-facets.php`)

```php
$check( [ 'validation-status', 'walkability-status' ] === forestas_status_scales(), 'due scale' );
$check( 2 === forestas_status_value( 'validation-status', 'validation-status-2' ), 'valore 2' );
$check( 0 === forestas_status_value( 'walkability-status', 'walkability-status-0' ), 'lo 0 è un valore' );
$check( null === forestas_status_value( 'walkability-status', 'walkability-status-9' ), 'fuori scala' );
$check( null === forestas_status_value( 'validation-status', null ), 'senza stato' );
$check( null === forestas_status_value( 'inclusivity-difficulty', 'inclusivity-difficulty-AE' ), 'non è una scala' );
$check( 6 === forestas_status_scale_total( 'validation-status' ) && 5 === forestas_status_scale_total( 'walkability-status' ), 'totali 6 e 5' );
$check( 'In fase di accreditamento — primo accatastamento' === forestas_status_strip_value( '1 — In fase di accreditamento — primo accatastamento' ), 'toglie solo il numero davanti' );
$check( 'Validato' === forestas_status_strip_value( 'Validato' ), 'nome senza numero invariato' );
$check( [ 'red', 'red', 'yellow', 'yellow', 'green', 'green', 'green' ] === array_map( 'forestas_status_band', range( 0, 6 ) ), 'fasce della delibera' );
$families = wmwp_status_families();
$check( 'validation-status-0' === $families['validation-status']['absent'] && 7 === count( $families['validation-status']['states'] ), 'accatastamento: 7 stati, assenza sullo 0' );
$check( null === $families['walkability-status']['absent'] && 6 === count( $families['walkability-status']['states'] ), 'percorribilità: 6 stati, nessuna assenza' );
// Legenda: copia di prova con lo stato 2 dell'accatastamento; gli altri dal ripiego
update_option( WMWP_TRACKS_COPY_OPTION, [ [ 'terms' => [ 'validation-status' => [ [ 'identifier' => 'validation-status-2', 'name' => [ 'it' => '2 — Nome dallo shard' ] ] ] ] ] ] );
$check( [ 'text' => '2 — Nome dallo shard', 'lang' => null ] === forestas_status_shard_name( 'validation-status', 'validation-status-2' ), 'nome intero dello shard' );
$check( null === forestas_status_shard_name( 'validation-status', 'validation-status-6' ), 'stato senza sentieri: nessun nome dello shard' );
$legend = forestas_status_legend_entries( 'validation-status' );
$check( range( 0, 6 ) === array_keys( $legend ), 'legenda da 0 a 6' );
$check( 'Nome dallo shard' === $legend[2]['text'], 'nome dallo shard, senza numero' );
$check( 'Tracciato completo e gestito' === $legend[6]['text'], 'stato senza sentieri: nome del child' );
$check( [ 1 => 'AT', 2 => 'AE', 3 => 'AEE' ] === forestas_status_legend( 'inclusivity-difficulty' ), 'accessibilità invariata' );
$check( [] === forestas_status_legend( 'nessuna-famiglia' ), 'famiglia sconosciuta: legenda vuota' );
```

- [x] **Step 2: Lancia il test e verifica che fallisca** — `FAIL: … forestas_status_scales …` (funzioni che non
  esistono).
- [x] **Step 3: Implementa** le funzioni e la costante dell'Interfaces block in `inc/statuses.php`; togli da
  `tests/dettaglio.php` le tre verifiche della legenda (righe 813-818), ora in `tests/statuses.php`. Aggiorna il
  docblock in testa al file (scale per valore-indicatore, oc:9076).
- [x] **Step 4: Lancia `tests/statuses.php`** → `PASS`.
- [x] **Step 5: Commit** — `feat(oc:9076): le scale nuove di accatastamento e percorribilità nel registro del child`

### Task 2: Filtri della ricerca e etichetta della riga

Realizza [R1](overview.md#r1) e la parte «etichetta» di [R3](overview.md#r3).

**Files:**
- Modify: `themes/forestas-child/inc/search.php` (`forestas_search_status_facet()`, `badge_exclude` della source
  `tracks`)
- Modify: `themes/forestas-child/tests/search-facets.php:64-103`

**Interfaces:**
- Consumes: `forestas_status_legend_entries()`, `forestas_status_value()` (Task 1).
- Produces: nessuna funzione nuova.

- [x] **Step 1: Aggiorna i test di `tests/search-facets.php`**

```php
$facet = forestas_search_status_facet( 'walkability-status', 'walkability', 'Percorribilità' );
$check( ! isset( $facet['missing'] ), 'percorribilità: nessun gruppo di assenza' );
$check( array_map( fn( $n ) => 'walkability-status-' . $n, range( 0, 5 ) ) === $facet['order'], 'ordine da 0 a 5' );
$validation = forestas_search_status_facet( 'validation-status', 'validation', 'Validazione catastale' );
$check( 'validation-status-0' === $validation['missing'] && array_map( fn( $n ) => 'validation-status-' . $n, range( 0, 6 ) ) === $validation['order'], 'accatastamento da 0 a 6, senza stato vale 0' );
// Copia di prova (ripristinata alla fine) con lo stato 0 nella forma dello shard: il nome dello 0 è quello, numero compreso
update_option( WMWP_TRACKS_COPY_OPTION, [ [ 'terms' => [ 'validation-status' => [ [ 'identifier' => 'validation-status-0', 'name' => [ 'it' => '0 — Nome dallo shard' ] ] ] ] ] ] );
$validation = forestas_search_status_facet( 'validation-status', 'validation', 'Validazione catastale' );
$check( [ 'validation-status-0' => '0 — Nome dallo shard' ] === $validation['labels'], 'nome dello 0 dallo shard' );
$check( [ 'walkability-status-1' ] === $tracks['badge_exclude'], 'nessuna etichetta per «Non verificato»' );
$check( false !== strpos( $css, '.wmwp-badge--walkability-status-4' ) && false === strpos( $css, 'walkability-status-walkable' ), 'colori dell\'etichetta sugli identifier nuovi' );
```

- [x] **Step 2: Lancia `tests/search-facets.php`** → `FAIL` sulle verifiche nuove.
- [x] **Step 3: Implementa** — in `forestas_search_status_facet()` l'etichetta di `missing` (e `lang_labels`) viene
  da `forestas_status_shard_name( $family, $absent )`, numero compreso come le altre opzioni; se è `null`,
  `"<n> — <nome di FORESTAS_STATUS_LEGEND_NAMES>"`. `badge_exclude` = `[ forestas_walkability_family() . '-1' ]`, con
  il commento sulla decisione del 18/11 estesa allo stato 1 (oc:9076).
- [x] **Step 4: Lancia `tests/search-facets.php`** → `PASS` (le verifiche sul CSS passano dopo il Task 5).
- [x] **Step 5: Commit** — `feat(oc:9076): filtri ed etichetta della riga con gli stati nuovi`

### Task 3: Tacche, fascia e legenda nel dettaglio

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3-tacche-fascia-e-legenda-nel-dettaglio)

Realizza [R2](overview.md#r2), la parte «fascia» di [R3](overview.md#r3) e la parte `lang` di
[R7](overview.md#r7).

**Files:**
- Modify: `themes/forestas-child/inc/dettaglio.php` (`forestas_dettaglio_indicatori()`,
  `forestas_detail_walkability_html()`)
- Modify: `themes/forestas-child/wp-package/track.php:140-180` (riga del valore e legenda)
- Modify: `themes/forestas-child/tests/dettaglio.php` (righe 45, 273-291, 366-387, 453-455, 676-700, 728)

**Interfaces:**
- Consumes: Task 1.
- Produces: `forestas_dettaglio_indicatori()` restituisce le stesse chiavi di oggi, con
  `validazione_tacche.livello/totale` per valore e `percorribilita` = `wmwp_walkability()` con `level` = valore
  (0 senza stato), `total` = 5 e `name` senza numero.

- [x] **Step 1: Aggiorna i test di `tests/dettaglio.php`**

```php
$check( [ 2, 6 ] === [ $val( '2' )['livello'], $val( '2' )['totale'] ], 'accatastamento 2 su 6' );
$check( [ 0, 6 ] === [ $val( '0' )['livello'], $val( '0' )['totale'] ], 'accatastamento 0 su 6' );
$check( 0 === $val( 'x' )['livello'], 'fuori scala: nessuna tacca' );
$senza_val = forestas_dettaglio_indicatori( [] )['validazione_tacche'];
$check( 0 === $senza_val['livello'] && 6 === $senza_val['totale'] && 'Non ancora catalogato' === $senza_val['etichetta'], 'senza accatastamento: 0 su 6, Non ancora catalogato' );
$check( 'In fase di controllo' === $validation_label( '2 — In fase di controllo' ), 'etichetta senza numero' );
// $walkability_props( $value, $name ): properties con un solo termine walkability-status-<value>
$walk = forestas_dettaglio_indicatori( $walkability_props( '0', '0 — Non percorribile' ) )['percorribilita'];
$check( [ 0, 5, 'Non percorribile' ] === [ $walk['level'], $walk['total'], $walk['name'] ], 'percorribilità 0 su 5, nome senza numero' );
$check( true === forestas_dettaglio_indicatori( [] )['percorribilita']['absent'], 'senza percorribilità: assente' );
$check( false !== strpos( forestas_detail_walkability_html( $walk ), 'wm-state--0' ), 'fascia anche sullo 0, classe per valore' );
$check( false !== strpos( forestas_detail_walkability_html( $walk_1 ), 'wm-state--1' ), 'fascia anche sull\'1' );
$check( '' === forestas_detail_walkability_html( forestas_dettaglio_indicatori( [] )['percorribilita'] ), 'nessuna fascia senza stato' );
$check( '' === forestas_detail_walkability_html( $walk_out_of_scale ), 'nessuna fascia fuori scala' );
// Template (stesso giro di include già usato nel test, riga 720 e seguenti)
$check( false !== strpos( $html, '0 su 5' ) && false !== strpos( $html, 'Percorribilità, da 0 a 5' ), 'riga e titolo della legenda della percorribilità' );
$check( false !== strpos( $html_without_walkability, 'Dato non ancora disponibile' ) && false === strpos( $html_without_walkability, 'su 5' ), 'senza percorribilità: nessun conteggio' );
$check( 1 === preg_match( '/<li><b>2<\/b> <span lang="it">/', $html_en ), 'legenda inglese: nome italiano marcato' );
```

  Le fixture con gli identifier vecchi (righe 45, 366, 382, 685, 728) passano a `validation-status-4` /
  `walkability-status-0`, con nomi nella forma dello shard (`'4 — Iter di accatastamento completato (…)'`).

- [x] **Step 2: Lancia `tests/dettaglio.php`** → `FAIL`.
- [x] **Step 3: Implementa**
  - `forestas_dettaglio_indicatori()`: `validazione_tacche.livello` = `forestas_status_value()` ?? 0, `totale` =
    `forestas_status_scale_total( 'validation-status' )`, `etichetta` = nome del termine senza numero; senza
    termine il testo e la lingua di `forestas_status_legend_entries( 'validation-status' )[0]`. `validazione`
    (barra in alto) resta il nome intero dello shard. `percorribilita`: `wmwp_walkability()` con `level`, `total`
    e `name` sostituiti come nell'Interfaces block.
  - `forestas_detail_walkability_html()`: compare quando `identifier` non è null e `forestas_status_value()` non
    è null (anche 0); classe `wm-state--<valore>`.
  - `wp-package/track.php`: se `$per['absent']`, la riga del valore è solo `$non_disp`; la funzione `$legenda`
    riceve `forestas_status_legend_entries()` e stampa `<li><b>N</b> <span lang="…">nome</span></li>` solo quando
    la lingua del nome è diversa da quella della pagina (`forestas_detail_lang_text()`); per l'accessibilità resta
    la forma di oggi. Commenti delle tacche aggiornati (valore-indicatore, scheda PDF, oc:9076).
- [x] **Step 4: Lancia `tests/dettaglio.php`** → `PASS`.
- [x] **Step 5: Commit** — `feat(oc:9076): tacche, fascia e legenda del dettaglio per valore-indicatore`

### Task 4: Semaforo della home

Realizza [R4](overview.md#r4).

**Files:**
- Modify: `themes/forestas-child/inc/home.php:367-430`
- Modify: `themes/forestas-child/tests/home.php:189-208`

**Interfaces:**
- Consumes: `forestas_status_value()`, `forestas_status_band()` (Task 1).
- Produces: regola `forestas_walkability_bands` di `wmwp_tracks_count_rules` (nome nuovo: il plugin ricalcola i
  conteggi alla prima lettura); `forestas_network_group( array $track ): ?string` resta con lo stesso nome.

- [x] **Step 1: Aggiorna i test di `tests/home.php`**

```php
$cases = [
	'red'    => $term( 'walkability-status', 'walkability-status-0' ),
	'red '   => $term( 'walkability-status', 'walkability-status-1' ),
	'yellow' => $term( 'walkability-status', 'walkability-status-3' ),
	'green'  => array_merge( $term( 'walkability-status', 'walkability-status-5' ), $term( 'validation-status', 'validation-status-0' ) ),
	''       => $term( 'validation-status', 'validation-status-6' ), // senza percorribilità: in nessun gruppo
];
$check( null === $counts || isset( $counts['groups']['forestas_walkability_bands'] ), 'conteggi con la regola nuova' );
$check( null === $counts || ( false !== strpos( $network, 'Percorribili' ) && false !== strpos( $network, 'In verifica o in manutenzione' ) && false !== strpos( $network, 'Non percorribili o non verificati' ) ), 'tre scritte nuove' );
$check( null === $counts || false !== strpos( $network, '<b>' . number_format_i18n( array_sum( $counts['groups']['forestas_walkability_bands'] ) ) . '</b> <span>percorsi a catasto' ), 'totale = somma dei tre colori' );
```

- [x] **Step 2: Lancia `tests/home.php`** → `FAIL`.
- [x] **Step 3: Implementa** — `forestas_network_group()`: valore della percorribilità →
  `forestas_status_band()`, `null` senza percorribilità o fuori scala; nessuna regola sull'accatastamento.
  Regola registrata come `forestas_walkability_bands`. `forestas_home_network_html()`: scritte «Percorribili» /
  «Walkable», «In verifica o in manutenzione» / «Being checked or under maintenance», «Non percorribili o non
  verificati» / «Not walkable or not verified»; totale = somma dei tre gruppi. Docblock aggiornato (fasce della
  delibera, oc:9076).
- [x] **Step 4: Lancia `tests/home.php`** → `PASS`.
- [x] **Step 5: Commit** — `feat(oc:9076): semaforo della home per fasce di percorribilità`

### Task 5: Colori e nomi lunghi nel CSS

Realizza la parte colori di [R3](overview.md#r3) e [R7](overview.md#r7).

**Files:**
- Modify: `themes/forestas-child/style.css:3212-3230` e `Version`
- Modify: `themes/forestas-child/assets/css/dettaglio.css:57` e `:63-75`

- [x] **Step 1: Etichetta della riga** — `.wmwp-badge--walkability-status-0` sfondo `#B70827`; `-2`, `-3` sfondo
  `#F59B23` con testo `#333`; `-4`, `-5` sfondo `#0E7D2C` (colori e contrasti di oggi: 6,8:1, 5,8:1, 5,3:1).
  `.wmwp-row__badge` va a capo (`white-space: normal`, `overflow-wrap: anywhere`). Via i selettori vecchi.
- [x] **Step 2: Fascia** — `.wm-state--0`, `--1` come l'attuale `--not-walkable`; `--2`, `--3` come
  `--partially-walkable`; `--4`, `--5` come `--walkable`; regola del testo secondario sulle sei classi.
- [x] **Step 3: Barra in alto** — `.wm-stick__st` si restringe e va a capo invece di schiacciare il titolo
  (`flex: 0 1 auto; min-width: 0; max-width: 50%; text-align: right;`).
- [x] **Step 4: `Version`** a `1.21.30` (alla fine `1.21.33`, vedi notes.md).
- [x] **Step 5: Lancia `tests/search-facets.php`** → `PASS` (verifiche sul CSS del Task 2).
- [x] **Step 6: Commit** — `feat(oc:9076): colori a fasce e nomi lunghi che vanno a capo`

### Task 6: Nessun identifier vecchio, verifica sul sito

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-6-nessun-identifier-vecchio-verifica-sul-sito)

Realizza [R6](overview.md#r6) e la verifica di tutti i requisiti.

**Files:**
- Modify: `themes/forestas-child/tests/entes-view.php:422`, `tests/entes-copy.php:271`
  (`validation-status-validated` → `validation-status-4`)

- [x] **Step 1: Ricerca degli identifier vecchi**

```bash
grep -rnE "validation-status-(unverified|under-review|pre-registration|validated|certified)|walkability-status-(unknown|not-walkable|partially-walkable|walkable)" themes/forestas-child
```

  Atteso: nessuna riga.
- [x] **Step 2: Tutti i test del child** → `PASS` (`statuses`, `search-facets`, `dettaglio`, `home`,
  `entes-view`, `entes-copy`, e gli altri di `tests/` per non aver rotto nulla).
- [x] **Step 3: Verifica nel browser in locale** (sito sullo shard del dev; `?ver=1.21.30` servito):
  - `/sentieri/` e ricerca: opzioni dei due filtri in ordine da 0, conteggi diversi da zero, etichetta colorata e
    leggibile, nessuna etichetta sugli «1 — Non verificato»;
  - dettaglio di un sentiero con `validation-status-2` (id 2 sul dev) e di uno con `walkability-status-0` (id 49):
    «2 su 6 · …», «0 su 5 · Non percorribile», fascia rossa, legende «da 0 a 6» / «da 0 a 5»; un itinerario e
    un cammino senza stati; la pagina inglese;
  - home: tre numeri diversi da zero (275, 424, 58 sul dev il 01/12) e totale 757;
  - a 320px: etichetta e barra in alto senza scorrimento orizzontale.
- [x] **Step 4: Controllo WCAG 2.2 AA e screen reader** di etichetta, fascia, legenda e semaforo (contrasto, nome
  scritto oltre al colore, `lang`, riflusso a 320px).
- [x] **Step 5: Commit** — `test(oc:9076): fixture degli enti con gli identifier nuovi`

## Dopo il codice

- `notes.md`: i sette nomi inglesi dell'accatastamento per Nova (dev, UAT, produzione) e il comando di
  produzione `php artisan wm:resync-taxonomy-where --app=1 --outputs-only`; le lacune nella pagina delle lacune
  dello shard.
- Pagine di conoscenza 9000, 9018, 9005 (fase update-context).

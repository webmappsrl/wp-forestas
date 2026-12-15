> Ticket: oc:9152
> Stato: seguito, con 5 divergenze annotate in notes.md

# Tasto «Modifica» verso Nova ed esclusione del codice personalizzato di Impreza — piano

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or
> superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** nel dettaglio di percorsi e POI un link «Modifica» che apre il form di Nova dello stesso contenuto, export
e apply che non toccano più il codice personalizzato delle Theme Options di Impreza, e (Task 4, aggiunto dopo
l'approvazione) un editor di articoli e pagine senza i riquadri che alla redazione non servono, e (Task 5) commenti,
Portfolio e Testimonianze spenti per tutti.

**Architecture:** un helper del child, `forestas_detail_edit_link()`, sul modello di `forestas_dettaglio_stampa()`,
chiamato dai template `track.php` e `poi.php` dopo «Condividi». Un elenco in `comune.php`, sul modello di
`WPF_IMPREZA_STATO`, escluso da export, apply e ritratto. Un elenco di riquadri nel child, tolti con
`remove_meta_box()` a chi non amministra il sito.

**Tech Stack:** PHP 8.3, WordPress + Impreza, child `forestas-child`, WP-CLI, test con `wp eval-file`.

**Spec:** [overview.md](overview.md)

## Global Constraints

- Tutto in `wp-forestas`: `wp-package` e lo shard non cambiano ([R5](overview.md#r5)).
- Repo pubblico: nessun indirizzo di shard scritto nel codice o nei test; l'origin viene da
  `wmwp_configured_api_urls()['origin']` ([R4](overview.md#r4)).
- Testi con `forestas_testo( it, en )`: «Modifica» / «Edit», « (si apre in una nuova finestra)» / « (opens in a new
  window)».
- Identificatori in inglese; commenti, documenti e commit in italiano.
- Nessun commit durante l'esecuzione: i comandi `git commit` qui sotto sono istruzioni per il dev.
- I test PHP girano solo nel container locale (`WMWP_LOCAL_TESTS=1`) e rimettono option e transient com'erano.

## Review Focus

1. Itinerari e cammini (route-type diversi dal sentiero): hanno il tasto come i sentieri — test nel Task 1.
2. Pagina in inglese: «Edit» e « (opens in a new window)» — test nel Task 1.
3. Shard non configurato (origin vuoto): nessun tasto e nessun avviso PHP, né nella traccia né nel POI — test nel
   Task 1.
4. Un `impreza.json` vecchio che ha ancora i tre campi vuoti: l'apply lascia il valore del sito — test nel Task 2.
5. Ritratto del sito: l'impronta delle Theme Options non cambia se cambia solo il codice personalizzato — test nel
   Task 2.

---

### Task 1: link «Modifica» nel dettaglio di percorsi e POI

Realizza [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4),
[R6](overview.md#r6) (markup).

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1-controlli-in-più-nel-test)

**Files:**
- Modify: `themes/forestas-child/inc/dettaglio.php` (dopo `forestas_dettaglio_stampa()`)
- Modify: `themes/forestas-child/wp-package/track.php` (riga dei tasti, dopo `forestas_condividi(…)`)
- Modify: `themes/forestas-child/wp-package/poi.php` (riga dei tasti, dopo `forestas_condividi(…)`)
- Test: `themes/forestas-child/tests/dettaglio.php` (dopo i controlli di «Stampa»)

**Interfaces:**
- Consumes: `wmwp_configured_api_urls(): array` del plugin (chiave `origin`, senza slash finale); `$detail` del
  plugin con `type` (`track`|`poi`) e `id` (int).
- Produces: `forestas_detail_edit_link( array $detail ): string` — il markup del link, o `''`.

- [x] **Step 1: test che falliscono**, in `tests/dettaglio.php`, con le stesse `$genera` e `$genera_poi` della
  «Stampa» e `$origine = wmwp_configured_api_urls()['origin']`:

```php
$edit_link = function ( string $href, string $label = 'Modifica', string $new_window_note = ' (si apre in una nuova finestra)' ): string {
	return '<a class="forestas-pulsante" href="' . esc_url( $href ) . '" target="_blank" rel="nofollow noopener">' . $label
		. '<span class="screen-reader-text">' . $new_window_note . '</span></a>';
};
$check( false !== strpos( $sentiero_stampa, $edit_link( $origine . '/nova/resources/ec-tracks/999999901/edit' ) ), 'traccia: «Modifica» verso il form di Nova' );
$check( strpos( $sentiero_stampa, 'forestas-condividi' ) < strpos( $sentiero_stampa, '>Modifica<' ), 'traccia: «Modifica» dopo «Condividi»' );
$check( false !== strpos( $genera( 'route-type-itinerary' ), $edit_link( $origine . '/nova/resources/ec-tracks/999999901/edit' ) ), 'itinerario: «Modifica»' );
$check( false !== strpos( $genera_poi(), $edit_link( $origine . '/nova/resources/ec-pois/999999902/edit' ) ), 'POI: «Modifica» verso il form di Nova' );
$check( false !== strpos( $sentiero, '>Modifica<' ), 'traccia: «Modifica» anche con la stampa spenta' );
// Senza origin, senza id o con un tipo sconosciuto: niente link
$no_origin = fn( $urls ) => [ 'origin' => '' ] + $urls;
add_filter( 'wmwp_api_urls', $no_origin );
$check( '' === forestas_detail_edit_link( [ 'type' => 'track', 'id' => 5 ] ), 'senza shard: niente «Modifica»' );
$check( false === strpos( $genera_poi(), '>Modifica<' ), 'POI senza shard: niente «Modifica»' );
remove_filter( 'wmwp_api_urls', $no_origin );
$check( '' === forestas_detail_edit_link( [ 'type' => 'track', 'id' => 0 ] ), 'senza id: niente «Modifica»' );
$check( '' === forestas_detail_edit_link( [ 'type' => 'area', 'id' => 5 ] ), 'tipo sconosciuto: niente «Modifica»' );
// Un helper solo per i due template
foreach ( [ 'track', 'poi' ] as $t ) {
	$check( 1 === substr_count( (string) file_get_contents( get_stylesheet_directory() . "/wp-package/{$t}.php" ), 'forestas_detail_edit_link( $detail )' ), "{$t}: «Modifica» dall'helper del child" );
}
```

  Più un controllo in inglese: con la lingua di `forestas_testo()` portata a `en` come fa il test per le altre
  stringhe inglesi, `forestas_detail_edit_link( [ 'type' => 'poi', 'id' => 7 ] )` contiene `>Edit<` e
  `(opens in a new window)`.

- [x] **Step 2: lanciare il test e vederlo fallire**

  Run: `docker exec wordpress-forestas wp --allow-root --path=/var/www/html eval-file wp-content/themes/forestas-child/tests/dettaglio.php`
  Expected: `FAIL: …` con «forestas_detail_edit_link» non definita (errore fatale) o i controlli «Modifica» falliti.

- [x] **Step 3: `forestas_detail_edit_link( array $detail ): string`** in `inc/dettaglio.php`, docblock in
  italiano con oc:9152. Mappa `track` → `ec-tracks`, `poi` → `ec-pois`; `''` se il tipo non è in mappa, se `id <= 0`,
  se `wmwp_configured_api_urls` non esiste o l'origin è vuoto. URL `<origin>/nova/resources/<risorsa>/<id>/edit`,
  markup uguale a quello di «Stampa» (`forestas-pulsante`, `target="_blank"`, `rel="nofollow noopener"`, span
  `screen-reader-text`).

- [x] **Step 4: i due template**: in `track.php` e `poi.php`, nella riga `.forestas-azioni`, dopo
  `forestas_condividi(…)`: `<?php echo forestas_detail_edit_link( $detail ); // phpcs:ignore … markup già escapato ?>`.

- [x] **Step 5: lanciare il test**: stesso comando dello Step 2. Expected: `PASS`.

- [x] **Step 6: commit** (istruzione per il dev)

```bash
git add themes/forestas-child/inc/dettaglio.php themes/forestas-child/wp-package/track.php themes/forestas-child/wp-package/poi.php themes/forestas-child/tests/dettaglio.php
git commit -m "feat(oc:9152): tasto «Modifica» nel dettaglio di percorsi e POI verso il form di Nova"
```

### Task 2: export e apply non toccano il codice personalizzato di Impreza

Realizza [R7](overview.md#r7).

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-nomi-in-inglese-e-righe-del-ritratto)

**Files:**
- Modify: `docker/scripts/config/comune.php` (accanto a `WPF_IMPREZA_STATO`)
- Modify: `docker/scripts/config/export.php`, `docker/scripts/config/opzioni.php`, `docker/scripts/config/ritratto.php`
  (i tre `array_merge( WPF_IMPREZA_STATO, WPF_IMPREZA_COPIE )`)
- Modify: `config/impreza.json` (tolte `custom_html`, `custom_html_body`, `custom_html_head`)
- Modify: `README.md`, «Configurazione versionata» (cosa resta fuori da `config/`)
- Create: `docker/scripts/config/tests/custom-html.php`

**Interfaces:**
- Produces: `const WPF_IMPREZA_SITE_ONLY = [ 'custom_html_head', 'custom_html_body', 'custom_html' ];`, aggiunto ai tre
  `array_merge( WPF_IMPREZA_STATO, WPF_IMPREZA_COPIE, WPF_IMPREZA_SITE_ONLY )`.

- [x] **Step 1: test che fallisce**, `docker/scripts/config/tests/custom-html.php`, con il blocco iniziale
  di `tests/icona-sito.php` (`WMWP_LOCAL_TESTS`, `$check`, avvisi PHP). Salva le Theme Options del sito e le rimette
  com'erano anche dopo un errore (`set_exception_handler` e `finally`). Controlli:
  - `WPF_IMPREZA_SITE_ONLY` contiene i tre nomi;
  - `config/impreza.json` del repo non ha nessuna delle tre chiavi;
  - con `custom_html_head` del sito impostato a `<meta name="test-oc9152" content="1">`, `wpf_impreza_applica()` in
    prova con le Theme Options del sito più i tre campi a `''` non segnala differenze su quei campi (`$diff` non
    chiamato per `impreza: custom_html*`);
  - lo stesso apply senza prova lascia `custom_html_head` uguale al valore di prova;
  - l'export scritto in una cartella temporanea (come `icona-sito.php`) produce un `impreza.json` senza le tre chiavi;
  - l'impronta del ritratto non cambia fra due valori diversi di `custom_html_head`.

- [x] **Step 2: lanciarlo e vederlo fallire**

  Run: `docker exec wordpress-forestas wp --allow-root eval-file /usr/local/lib/wp-forestas/tests/custom-html.php`
  Expected: `FAIL: …` (costante non definita, chiavi presenti in `impreza.json`).

- [x] **Step 3: la costante in `comune.php`**, con il commento: il codice nell'`<head>` e nel body è di ogni sito
  (verifica di Google Search Console in produzione, statistiche): non si esporta e non si applica (oc:9152). Poi i
  tre `array_merge` e le tre chiavi tolte da `config/impreza.json`.

- [x] **Step 4: lanciare il test**: stesso comando dello Step 2. Expected: `PASS`. Poi gli altri test della
  configurazione (`icona-sito.php`, `default-content.php`, `home-meta.php`, `slide-import.php`): `PASS`.

- [x] **Step 5: export in prova sul sito locale**: `bin/wordpress-config.sh esporta` (o il comando di export del
  README) e `git diff config/impreza.json`. Expected: nessuna differenza oltre alle tre chiavi tolte.

- [x] **Step 6: README**, «Configurazione versionata»: una riga accanto a quella di `site_icon`, con i tre campi e il
  motivo.

- [x] **Step 7: commit** (istruzione per il dev)

```bash
git add docker/scripts/config/comune.php docker/scripts/config/export.php docker/scripts/config/opzioni.php docker/scripts/config/ritratto.php docker/scripts/config/tests/custom-html.php config/impreza.json README.md
git commit -m "fix(oc:9152): export e apply lasciano a ogni sito il codice personalizzato di Impreza"
```

### Task 3: verifiche nel browser e sugli ambienti

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3-clic-da-entrati-fatto-dal-dev-il-resto-con-curl)

Verifica [R2](overview.md#r2), [R3](overview.md#r3), [R6](overview.md#r6) e il rischio sugli indirizzi di Nova.

- [x] **Step 1: indirizzi delle Resource dallo shard locale**

  Run: `docker exec php-forestas php artisan tinker --execute="echo App\Nova\EcTrack::uriKey(), ' ', App\Nova\EcPoi::uriKey();"`
  Expected: `ec-tracks ec-pois`.

- [x] **Step 2: accessibilità in locale** (WCAG 2.2 AA), su un sentiero e su un POI, in italiano e in inglese:
  nome accessibile del link «Modifica (si apre in una nuova finestra)» nell'albero di accessibilità; focus visibile
  da tastiera con contrasto ≥ 3:1; area di clic ≥ 24×24 px misurata nel browser; ordine di tab: «Modifica» dopo
  «Condividi». Se il focus o la misura non bastano, la regola va in `style.css` accanto a `.l-main .forestas-pulsante`,
  e si alza `Version` del child.

- [x] **Step 3: dev, UAT e produzione** (dopo che il child è arrivato su ciascuno): entrati nel Nova dello shard di
  quell'ambiente, «Modifica» su un sentiero e su un POI apre il form di quel contenuto, con lo stesso nome; da non
  entrati porta al login di Nova. Esito nella riga `Verifica` dei requisiti, alla chiusura.

### Task 4: riquadri dell'editor nascosti alla redazione

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-4-editor-simulato-con-wp-cli)

Realizza [R8](overview.md#r8), aggiunto dopo l'approvazione del piano (notes.md, «Modifiche ai requisiti»).

**Files:**
- Create: `themes/forestas-child/inc/editor-boxes.php`, incluso da `themes/forestas-child/functions.php`
- Test: `themes/forestas-child/tests/editor-boxes.php`
- Modify: `docs/knowledge/8759-import-delle-news-da-drupal.md` («Editor della news»), riga 8759 del `CLAUDE.md`

**Interfaces:**
- Produces: `const FORESTAS_EDITOR_HIDDEN_BOXES` (id dei riquadri per `post` e `page`) e
  `forestas_hide_editor_boxes( string $post_type ): void`, agganciata ad `add_meta_boxes` con priorità 100, dopo
  Impreza (10).

- [x] **Step 1: test che fallisce**: con un editor di prova i riquadri dell'elenco mancano in qualunque colonna
  (normal, side, advanced), gli altri restano; un amministratore li vede tutti; `slide` non cambia; aggancio dopo la
  priorità 10. Cancella l'utente di prova anche dopo un errore.
- [x] **Step 2: lanciarlo e vederlo fallire**

  Run: `docker exec -u www-data wordpress-forestas wp --path=/var/www/html eval-file wp-content/themes/forestas-child/tests/editor-boxes.php`
  Expected: `FAIL: forestas_hide_editor_boxes non esiste`.

- [x] **Step 3: `forestas_hide_editor_boxes()`**: niente per chi ha `manage_options` o per un tipo fuori elenco;
  altrimenti `remove_meta_box()` di ogni id in tutte e tre le colonne.
- [x] **Step 4: lanciare il test**: stesso comando. Expected: `PASS`.
- [x] **Step 5: schermata vera nel browser locale**, da editor e da amministratore di prova, su una news e su una
  pagina: da editor i riquadri dell'elenco mancano anche da «Impostazioni schermata»; da amministratore ci sono tutti.
- [x] **Step 6: su dev**, entrati come editor, su una news e su una pagina, dopo il rilascio.
- [x] **Step 7: commit**

```bash
git add themes/forestas-child/inc/editor-boxes.php themes/forestas-child/functions.php themes/forestas-child/tests/editor-boxes.php docs/knowledge/8759-import-delle-news-da-drupal.md CLAUDE.md docs/features/9152-dal-dettaglio-di-sentieri-e-poi-sul-sito-non-si-arriva-alla-loro-pagina-di-modifica-nello-shard
git commit -m "feat(oc:9152): riquadri dell'editor di articoli e pagine nascosti a chi non amministra il sito"
```

### Task 5: commenti, Portfolio e Testimonianze spenti per tutti

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-5-differenze-in-più-allapply-su-dev-e-uat)

Realizza [R9](overview.md#r9), aggiunto dopo l'approvazione del piano (notes.md, «Modifiche ai requisiti»).

**Files:**
- Create: `themes/forestas-child/inc/comments.php`, incluso da `themes/forestas-child/functions.php`
- Test: `themes/forestas-child/tests/comments.php`
- Modify: `config/impreza.json` (`enable_portfolio` e `enable_testimonials` a 0), `docs/knowledge/8759-import-delle-news-da-drupal.md`, riga 8759 del `CLAUDE.md`

**Interfaces:**
- Produces: `forestas_disable_comments(): void` (init, priorità 100), `forestas_hide_comments_menu(): void`
  (admin_menu, 999), `forestas_hide_comments_admin_bar( WP_Admin_Bar $bar ): void` (admin_bar_menu, 999); filtri
  `comments_open` e `pings_open` a falso.

- [x] **Step 1: test che fallisce**: nessun tipo con commenti o trackback; chiusi su un articolo aperto nel database;
  menu e barra senza commenti per l'amministratore; `us_portfolio` e `us_testimonial` non esistono.
- [x] **Step 2: lanciarlo e vederlo fallire**

  Run: `docker exec -u www-data wordpress-forestas wp --path=/var/www/html eval-file wp-content/themes/forestas-child/tests/comments.php`
  Expected: `FAIL: forestas_disable_comments non esiste`.

- [x] **Step 3: `inc/comments.php`** e i due interruttori a 0 in `config/impreza.json`, applicati al sito locale.
- [x] **Step 4: lanciare il test**: stesso comando. Expected: `PASS`. Poi tutti i test del child: `PASS`.
- [x] **Step 5: bacheca nel browser locale** da amministratore di prova: menu senza Commenti, Portfolio e
  Testimonianze, barra senza l'icona dei commenti, editor di una news e di una pagina senza i riquadri dei commenti, elenco degli articoli senza la colonna dei commenti.
- [x] **Step 6: dev e UAT**: `bin/wordpress-config.sh applica` (in prova, solo i due interruttori di Impreza fra le
  differenze di questo lavoro), poi `applica --conferma`; bacheca da amministratore come allo Step 5. La produzione
  al suo rilascio.
- [x] **Step 7: commit**

```bash
git add themes/forestas-child/inc/comments.php themes/forestas-child/functions.php themes/forestas-child/tests/comments.php config/impreza.json docs/knowledge/8759-import-delle-news-da-drupal.md CLAUDE.md docs/features/9152-dal-dettaglio-di-sentieri-e-poi-sul-sito-non-si-arriva-alla-loro-pagina-di-modifica-nello-shard
git commit -m "feat(oc:9152): commenti, Portfolio e Testimonianze spenti per tutti"
```


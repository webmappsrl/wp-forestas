> Ticket: oc:9163
> Stato: seguito, con 5 divergenze annotate in notes.md

# Collegamenti nelle schede di tracce e POI — piano

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** le schede di tracce e POI mostrano la sezione «Collegamenti» con i link di `properties.related_url`.

**Architecture:** la lettura di `related_url` esce da `inc/entes.php`, prende un nome generico e la usano enti, tracce e
POI. Una seconda funzione produce l'elenco HTML; `track.php` e `poi.php` la mettono in una sezione sotto «Allegati», con
lo stesso schema che usano già per gli allegati.

**Tech Stack:** PHP 8.3, child theme di Impreza, CSS senza build; test con `wp eval-file` nel container locale.

**Spec:** [overview.md](overview.md)

## Global Constraints

- Solo `wp-forestas`: shard, `wm-package` e `wp-package` non si toccano.
- **Nessun commit durante l'esecuzione**, nemmeno dai subagent: i passi «Commit» sono testo per la chiusura.
- `overview.md` non si modifica: un cambiamento a un requisito va in `notes.md`, «Modifiche ai requisiti».
- Identificatori in inglese; commenti e documentazione in italiano; nessun nome di persona, email o host nei file.
- Percorsi relativi a `themes/forestas-child/`. Test:
  `docker exec wordpress-forestas wp eval-file wp-content/themes/forestas-child/tests/<file>.php --allow-root`;
  l'ultima riga è `PASS` (gli avvisi PHP di `us-core` e `detail-seo.php` ci sono già prima di questo lavoro).

## Review Focus

- `related_url` è una stringa, `null` o un numero: nessun avviso PHP e nessuna sezione.
- Un valore dell'elenco è a sua volta un array: quella voce si salta, le altre restano.
- Un'etichetta con HTML o virgolette esce come testo, senza aprire tag o attributi.
- Un indirizzo scritto senza protocollo (`www.sito.it`) porta al sito e non a un percorso relativo del nostro.
- Un'etichetta o un indirizzo molto lungo, senza spazi, va a capo a 320px e non allarga la pagina.

---

### Task 1: lettura dei link e HTML dell'elenco

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1-lettura-dei-link-e-html-dellelenco)

Requisiti: [R3](overview.md#r3), [R4](overview.md#r4), [R5](overview.md#r5), [R6](overview.md#r6), [R8](overview.md#r8).

**Files:**
- Modify: `inc/dettaglio.php` (dopo `forestas_dettaglio_allegati_html()`)
- Modify: `inc/entes.php` (toglie `forestas_entes_links()`, righe 1216-1242; la chiamata a riga 1282)
- Test: `tests/dettaglio.php` (dopo i test degli allegati), `tests/entes-view.php:340` (solo il nome della funzione)

**Interfaces:**
- Produces:
  - `forestas_related_links( $related ): array` → `list<array{url: string, title: string}>`: il corpo attuale di
    `forestas_entes_links()`, spostato senza modifiche al comportamento.
  - `forestas_detail_links_html( array $links ): string` → `<ul class="wm-links" role="list">…</ul>`, `''` senza link.

- [x] **Step 1: test che falliscono** in `tests/dettaglio.php`

```php
// oc:9163: collegamenti di tracce e POI da `related_url` (etichetta → indirizzo), la stessa lettura degli enti
$links = forestas_related_links( [ 'Wikipedia (italiano)' => 'http://it.wikipedia.org/wiki/Cala_Luna', 'Cattivo' => 'javascript:alert(1)', 'Vuoto' => ' ', 'Annidato' => [ 'x' ], '' => 'https://example.org/a' ] );
$check( [ [ 'url' => 'http://it.wikipedia.org/wiki/Cala_Luna', 'title' => 'Wikipedia (italiano)' ], [ 'url' => 'https://example.org/a', 'title' => 'https://example.org/a' ] ] === $links, 'collegamenti: in ordine, senza le voci da scartare' );
$check( [] === forestas_related_links( null ) && [] === forestas_related_links( 'https://example.org' ) && [] === forestas_related_links( 7 ) && [] === forestas_related_links( [] ), 'collegamenti: un valore che non è un elenco non dà link' );
$html_links = forestas_detail_links_html( $links );
$check( 2 === substr_count( $html_links, '<li>' ) && 2 === substr_count( $html_links, 'class="forestas-link-freccia"' ) && false === strpos( $html_links, 'target=' ), 'collegamenti: un link per voce, con la freccia, nella stessa scheda' );
$check( '' === forestas_detail_links_html( [] ), 'collegamenti: senza link niente elenco' );
$hostile = forestas_detail_links_html( forestas_related_links( [ '<b>"Uno"</b>' => 'www.sito.it' ] ) );
$check( false === strpos( $hostile, '<b>' ) && false !== strpos( $hostile, '&lt;b&gt;' ) && false !== strpos( $hostile, '://www.sito.it"' ), 'collegamenti: etichetta come testo, indirizzo senza protocollo completato' );
```

  Per la lingua, con `do_action( 'wpml_switch_language', 'en-us' )` e ritorno a `it` come nel resto del file: in inglese
  `forestas_detail_links_html()` scrive `lang="it"` sul testo con l'etichetta e non su quello che è l'indirizzo; in
  italiano nessun `lang`. Messaggio del controllo: `collegamenti: etichetta italiana marcata nella pagina inglese`.

- [x] **Step 2:** lancia `tests/dettaglio.php`. Atteso: errore, `forestas_related_links()` non esiste.
- [x] **Step 3:** sposta la funzione in `inc/dettaglio.php` con il nome nuovo e un docblock che dice chi la usa;
  aggiorna `inc/entes.php` e il nome in `tests/entes-view.php`, senza toccare i risultati attesi.
- [x] **Step 4:** scrivi `forestas_detail_links_html()`. Ogni voce è
  `<li><a class="forestas-link-freccia" href="…"><i class="fas fa-arrow-right" aria-hidden="true"></i><span…>testo</span></a></li>`:
  `esc_url()` sull'indirizzo, `esc_html()` sul testo, `forestas_dettaglio_lang( 'it' )` sullo `span` solo se il testo è
  un'etichetta (diverso dall'indirizzo).
- [x] **Step 5:** lancia `tests/dettaglio.php` e `tests/entes-view.php`. Atteso: `PASS` tutti e due.
- [x] **Step 6: Commit** — `feat(oc:9163): lettura dei link correlati in comune fra enti, percorsi e POI`

### Task 2: sezione nelle schede, stile e verifica nel browser

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-sezione-nelle-schede-stile-e-verifica-nel-browser)

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4),
[R6](overview.md#r6), [R7](overview.md#r7), [R8](overview.md#r8).

**Files:**
- Modify: `wp-package/track.php` (dopo la sezione `wm-allegati`, prima di `wm-dati`)
- Modify: `wp-package/poi.php` (dopo la sezione `wm-allegati`, ultima della colonna)
- Modify: `assets/css/dettaglio.css` (blocco «Galleria, allegati»), `style.css` (`Version: 1.21.49`)
- Modify: `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md` (radice del repo)

**Interfaces:**
- Consumes: `forestas_related_links()` e `forestas_detail_links_html()` del Task 1; `$titolo` e `$p`, già nei due template.

- [x] **Step 1:** nei due template aggiungi la sezione, con lo schema di «Allegati»:
  `forestas_detail_links_html( forestas_related_links( $p['related_url'] ?? null ) )`; se non è vuota,
  `<section class="wm-sec" aria-labelledby="wm-collegamenti">` con il titolo
  `forestas_testo( 'Collegamenti', 'Links' )`, id `wm-collegamenti`, e l'elenco.
- [x] **Step 2:** CSS di `.wm-links`: griglia a una colonna, distanza `.9375rem`, senza margini né puntini; icona
  `var(--sase-arancio)` come negli enti, che non si restringe; `overflow-wrap: anywhere` sul testo. Alza `Version`.
- [x] **Step 3:** controlla la sintassi (`php -l` nel container) e rilancia `tests/dettaglio.php` e
  `tests/entes-view.php`. Atteso: `PASS`.
- [x] **Step 4: verifica nel browser in locale** (`http://localhost:8090`), con `?ver=1.21.49` servito:
  - POI «Cala Luna»: sezione sotto il posto di «Allegati», due link, aprono l'indirizzo giusto nella stessa scheda;
  - una traccia: in locale nessuna ha link, quindi il campo si aggiunge solo alla risposta letta dal sito, con un filtro
    temporaneo fuori dal repo da togliere alla fine; mai scrivendo nel database dello shard;
  - una traccia e un POI senza link: nessuna sezione e nessun titolo;
  - pagina inglese del POI: «Links», etichette con `lang="it"`;
  - un ente con collegamenti: HTML della sezione identico a prima del lavoro.
- [x] **Step 5: accessibilità** (WCAG 2.2 AA): un `h2` per la sezione e nome della regione dal titolo, giro con Tab e
  contorno visibile, contrasto di testo e contorno, area cliccabile di almeno 24px, pagina senza scorrimento
  orizzontale a 320px con un'etichetta e un indirizzo lunghi, freccia ignorata dallo screen reader.
- [x] **Step 6:** nella pagina di conoscenza 8969, «Come funziona oggi», aggiungi la voce «Collegamenti» (oc:9163) dopo
  «Allegati»: da quale campo vengono, la lettura in comune con gli enti, che la lingua è una sola e perché stanno lì.
- [x] **Step 7: Commit** — `feat(oc:9163): sezione «Collegamenti» nelle schede di percorsi e POI`

> Ticket: oc:9190
> Stato: seguito con divergenze (vedi notes.md) · approvato il 2026-12-18

# Piano — Foto delle aree territoriali: crediti sul sito con un pulsante unico

Repo `wp-forestas`, branch `feature/oc-9190-9195-foto-aree-e-risultati-di-ricerca`, con oc:9195 e
il timer di oc:9135: un commit per ticket. Test del child con
`docker exec wordpress-forestas wp eval-file … --allow-root`; verifica con Playwright su
`http://localhost:8090`.

## Task 1 — Schermate «prima»

Prima di ogni modifica, anche del plugin: schermate del pulsante «Credits foto», chiuso e aperto, a
1440px e a 375px, sulle testate di una pagina statica, di un «da sapere», di un ente, di un
sentiero e di un POI con i crediti, più la card delle aree della home e di `/carte/` e la testata
di un'area.

## Task 2 — Il child usa il pulsante del plugin

Realizza [R3](overview.md#r3).

- `inc/pagine-statiche.php`, `forestas_credits_immagine()`: legge autore e crediti (allegato
  WordPress o dati già letti) e restituisce `wmwp_photo_credits_html()`. Il suo markup e
  `wp_enqueue_script( 'forestas-credits' )` spariscono.
- `wp-package/track.php`, `wp-package/poi.php`: `wmwp_photo_credits_html()` con la foto dello
  shard. `templates/ente-detail.php` e `taxonomy-tipologia_da_sapere.php` restano su
  `forestas_credits_immagine()`, che passa al plugin.
- `assets/js/credits-foto.js`: tolto.
- `style.css`: le regole `.forestas-credits*` passano alle classi del plugin, con le icone del Font
  Awesome Pro di Impreza disegnate dai `::before` (`fontawesome`: info, occhio, occhio barrato) come
  le altre icone del child; il pulsante della card delle aree sulla foto come nelle testate;
  `Version` alzata.
- `tests/dettaglio.php`: i controlli del pulsante sul markup del plugin.

## Task 3 — Testata della pagina dell'area

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-3--didascalia-con-la-sua-lingua)

Realizza [R2](overview.md#r2).

- `inc/carte.php`, `forestas_area_hero_html()`: `alt` dalla didascalia della foto dell'area
  (`wmwp_area_photo()`), pulsante `wmwp_photo_credits_html()` con autore e crediti, la classe della
  testata con i crediti come nelle pagine statiche. Il commento «lo shard non ha didascalie» va
  corretto.
- Test in `tests/carte.php`: testata con e senza crediti.

## Task 4 — Prova con i crediti e schermate «dopo»

Realizza [R1](overview.md#r1); verifica [R2](overview.md#r2) e [R3](overview.md#r3).

- Crediti scritti in Nova, nello shard locale, sulla foto di un'area; il `config.json` locale li
  porta e il sito locale li mostra nella card e nella testata dell'area.
- Schermate «dopo» degli stessi posti del Task 1, confrontate con le «prima»: stesso aspetto.
- Accessibilità WCAG 2.2 AA: tastiera, `aria-expanded`, `aria-controls`, contrasto del pulsante
  sulle foto, area di tocco a 375px, `alt` letto dallo screen reader.

## Task 5 — Documentazione e rilascio

- `docs/knowledge/9120-pagine-delle-carte.md` (testata dell'area con crediti e didascalia) e
  `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`
  (pulsante del plugin nelle testate di sentieri e POI); riga della conoscenza in `CLAUDE.md` se
  cambia ciò che copre.
- Al rilascio di `wp-package`: `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh` con l'hash del
  suo `main`.

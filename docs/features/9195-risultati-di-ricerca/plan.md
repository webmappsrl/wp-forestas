> Ticket: oc:9195
> Stato: seguito senza divergenze · approvato il 2026-12-18

# Piano — Risultati di ricerca

Repo `wp-forestas`, branch `feature/oc-9190-9195-foto-aree-e-risultati-di-ricerca`, condiviso con
oc:9190 e con il timer di oc:9135: un commit per ticket.

## Task 1 — Test del nome della scheda

Realizza [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3).

In `themes/forestas-child/tests/search-facets.php`, sezione 3, subito dopo il controllo «valori di
tab in inglese» (che copre già lo slug `content`):

```php
// oc:9195: nome della scheda dei contenuti, in italiano e in inglese; lo slug non cambia
$check( 'Contenuti redazionali' === ( $sources['content']['label'] ?? '' ), 'scheda dei contenuti: «Contenuti redazionali»' );
$force_en = fn(): string => 'en';
add_filter( 'wpml_current_language', $force_en, PHP_INT_MAX );
$sources_en = wmwp_search_sources();
remove_filter( 'wpml_current_language', $force_en, PHP_INT_MAX );
$check( 'Editorial content' === ( $sources_en['content']['label'] ?? '' ) && 'content' === ( $sources_en['content']['slug'] ?? '' ), 'scheda dei contenuti in inglese: «Editorial content», slug content' );
```

`docker exec wordpress-forestas wp eval-file wp-content/themes/forestas-child/tests/search-facets.php --allow-root`:
atteso FAIL sui due controlli nuovi.

## Task 2 — Nome nuovo

Realizza [R1](overview.md#r1), [R2](overview.md#r2).

- `themes/forestas-child/inc/search.php`, source `content`:
  `forestas_testo( 'Contenuti redazionali', 'Editorial content' )`.
- Commenti che citano il nome: `inc/search.php` (docblock in testa e commento del filtro
  `wp_package_search_sources`), `assets/js/search.js` (docblock in testa).
- `themes/forestas-child/style.css`: `Version` da 1.21.51 a 1.21.52, perché è cambiato un file JS.

Rilancio del test: atteso PASS.

## Task 3 — Howto

`docs/howto/ricreare-wordpress-da-zero.md`, verifica della ricerca: «Contenuti del sito» diventa
«Contenuti redazionali».

## Task 4 — Verifica in locale

- `/cerca-nel-sito/?q=esterzili`: scheda «Contenuti redazionali (N)», nella scheda «Tutti» il gruppo
  «Contenuti redazionali: N»; `?tab=content` apre la scheda ([R3](overview.md#r3)).
- `/en/search-in-our-website/?q=esterzili`: «Editorial content».
- Sotto i 600px, da anonimo e da loggato: la barra delle schede scorre in orizzontale, il nome non
  va a capo.
- I file del child serviti con `?ver=1.21.52`.
- Accessibilità: il nome accessibile della scheda è il testo visibile (nessun `aria-label` diverso).

## Commit

`fix(oc:9195): scheda «Contenuti redazionali» nella ricerca del sito`, con overview, piano e note,
dopo che il dev ha visto il diff.

## Messa in opera

Nessun cambio a Dockerfile, compose o init: per oc:9195 basta l'aggiornamento del child. La messa in
opera è quella del branch intero, decisa con oc:9190.

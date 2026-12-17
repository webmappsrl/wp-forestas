# Recensioni nella scheda del sentiero — piano di implementazione

> Ticket: oc:9179
> Stato: approvato il 2026-12-17

> **Per chi esegue:** sub-skill richiesta `superpowers:executing-plans` (o `superpowers:subagent-driven-development`), un
> task alla volta. I passi usano le caselle (`- [ ]`).
> **Nessun commit, push o branch durante l'esecuzione:** le righe «Commit» sono il messaggio da usare alla chiusura.

**Obiettivo:** la pagina «Valuta la tua esperienza», stelle e numero di recensioni nella testata del sentiero, la sezione
«Opinioni e recensioni» in fondo, e la pagina «Segnalazioni» sul form generico.

**Architettura:** `inc/form-pages.php` ha ciò che è uguale per i due form (pagina, 301, indirizzo con il sentiero, stile);
`inc/segnalazioni.php` e `inc/recensioni.php` solo ciò che è proprio di ognuno. I dati vengono da `wmwp_reviews()` di
`wp-package`, il markup lo scrive il child.

**Tecnologie:** WordPress, WPML, tema child di Impreza, WP-CLI.

**Spec:** [overview.md](overview.md). Dipende dal piano di `wp-package` con lo stesso nome (Task 1–6).

## Vincoli globali

- Repo pubblico: nessun nome, email, token o indirizzo di server nei file, nei test e nei commit.
- Identificatori in inglese; commenti in italiano; testi visibili con `forestas_testo( 'it', 'en' )`.
- Test del child solo nel container locale, uno alla volta:
  `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/<file>.php` → `PASS`.
- Id del form nello schema: `segnalazione` e `recensione` (da confermare con il backend).
- Pagina: chiave `_wpf_pagina = recensioni`, slug `valuta-la-tua-esperienza` e `rate-your-experience`.
- Dati finti solo nei test e in un mu-plugin del container locale, mai nel repo.
- `Version` di `style.css` sale a ogni modifica di CSS o JS (oggi 1.21.53).

## Review Focus

1. **Testo della recensione con `<script>` o `&`:** si legge come scritto, non viene eseguito → Task 4.
2. **Recensioni senza valutazione generale** (65 su 145 in Drupal): niente «0 su 5» né stelle vuote in testata, resta il
   numero → Task 3.
3. **`wp-package` senza `wmwp_reviews()`** (child aggiornato prima del plugin): la scheda resta com'è, senza errori → Task 3.
4. **Recensione senza nome, senza testo o senza data valida:** la voce si legge comunque, senza punti o virgole rimasti soli
   → Task 4.
5. **Una sola recensione:** «1 recensione», «Basato su 1 opinione», nessun «Mostra tutte» → Task 3 e 4.

---

### Task 1: Parte comune dei due form

> ⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-1-parte-comune-dei-due-form).

Realizza [R3](overview.md#r3), [R10](overview.md#r10) e l'asterisco di [R11](overview.md#r11).

**File:**
- Create: `themes/forestas-child/inc/form-pages.php`, `themes/forestas-child/tests/form-pages.php`
- Rename: `assets/css/segnalazioni.css` → `assets/css/form-pages.css` (classi `wmwp-form-*`)
- Modify: `inc/segnalazioni.php`, `functions.php:321`, `wp-package/track.php:141`, `tests/segnalazioni.php`

**Interfacce prodotte:**
- `FORESTAS_FORM_PAGES = [ 'segnalazione' => [ 'page' => 'segnalazioni', 'old_path' => 'form/segnalazione' ], 'recensione' => [ 'page' => 'recensioni', 'old_path' => 'form/valutazione-sentiero' ] ]`
- `forestas_form_old_path_target( string $request ): ?string`
- `forestas_form_track_url( string $form_id, array $detail ): string` — pagina del form con quel sentiero; `''` se non è un sentiero, se il form non è disponibile, se la pagina manca o se il plugin non ha le funzioni
- `forestas_form_is_page(): bool`, `forestas_form_enqueue(): void`
- `forestas_report_link_html( array $detail ): string` resta e usa `forestas_form_track_url()`

- [x] **Step 1:** nei test: `forestas_form_old_path_target( 'form/valutazione-sentiero' )` → pagina italiana, con `en/` → inglese, `form/valutazione_sentiero` e `form/altro` → `null`; i controlli di `tests/segnalazioni.php` con i nomi nuovi; la riga «* campo obbligatorio» arriva dal filter `wmwp_form_before_submit`; nessuna funzione del child è agganciata a `wmwp_form_html`; lo stile si accoda solo sulle due pagine.
- [x] **Step 2:** `FAIL`. **Step 3:** implementa; `forestas_report_form_markup()` sparisce, l'asterisco è `.wmwp-form-required::after { content: "*" }` nel CSS.
- [x] **Step 4:** `form-pages.php` e `segnalazioni.php` `PASS`. Nel locale le pagine 3768 e 3769 passano a `[wmwp_form id="segnalazione"]`; da una scheda «Segnala» apre il form con il sentiero fisso, dal menu con la select.
- [x] **Step 5:** commit `refactor(oc:9135): report page on the generic form`.

### Task 2: Pagina «Valuta la tua esperienza»

Realizza [R1](overview.md#r1) e [R2](overview.md#r2).

**File:**
- Create: `docs/howto/pagina-recensioni.md`
- Modify: `docs/howto/pagina-segnalazioni.md` (shortcode, nomi, rimando), `tests/form-pages.php`

- [x] **Step 1:** howto sul modello di quella delle segnalazioni: testo dal webform `valutazione_sentiero` di Drupal (solo i paragrafi), titoli «Valuta la tua esperienza» e «Rate your experience», `[wmwp_form id="recensione"]`, chiave `recensioni`, template «Pagina di testo», testata solo titolo; cosa deve avere lo schema (sentiero obbligatorio con `filter`, etichetta del nome con «visibile sul sito», link della privacy, testi di pulsante e conferma, `autocomplete`); passi per tornare indietro (pagine in bozza, poi il plugin). Nessuna voce di menu, come su Drupal.
- [x] **Step 2:** crea le due pagine nel locale seguendo la howto, senza scorciatoie: se un comando non basta si corregge la howto.
- [x] **Step 3:** verifica: le due pagine rispondono 200 con un solo `<h1>`; `curl -sI 'http://127.0.0.1:8090/form/valutazione-sentiero?nome_del_sentiero=123'` → `301` verso `/valuta-la-tua-esperienza/`, con `/en/` verso `/en/rate-your-experience/`, senza il parametro; `recaptcha/api.js` non è in nessuna scheda.
- [x] **Step 4:** commit `docs(oc:9179): review page`.

### Task 3: Stelle e numero nella testata

> ⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-3-stelle-e-numero-nella-testata).

Realizza [R4](overview.md#r4), [R8](overview.md#r8), [R9](overview.md#r9).

**File:**
- Create: `themes/forestas-child/inc/recensioni.php`, `themes/forestas-child/tests/recensioni.php`
- Modify: `functions.php`, `wp-package/track.php` (dentro `wm-hero__scrim`, dopo `wm-hero__sub`), `assets/css/dettaglio.css`, `tests/dettaglio.php:789-793,850`

**Interfacce prodotte:**
- `forestas_reviews_state( array $detail ): array` → `[ 'show' => bool, 'reviews' => ?array, 'form_url' => string ]`; `show` è falso fuori dai sentieri, senza `wmwp_reviews()`, e senza form quando il sentiero non ha recensioni
- `forestas_rating_text( float $average ): string` → «4,2 su 5», «4 su 5»; «4.2 out of 5»
- `forestas_stars_html( float $value, int $max = 5 ): string` → stelle piene per la parte intera, `aria-hidden="true"`
- `forestas_reviews_hero_html( array $state ): string`

- [x] **Step 1: test che falliscono:**
  - media 4.23 e 38 recensioni → link `href="#opinioni"` con «4,2 su 5» e «38 recensioni», quattro stelle piene; in inglese «4.2 out of 5» e «38 reviews»;
  - una recensione → «1 recensione» (Review Focus 5); nessuna valutazione generale → solo il numero, nessuna stella (Review Focus 2);
  - zero recensioni e form disponibile → «Ancora nessuna recensione per questo sentiero»; non disponibili (`null`) → `''`;
  - zero recensioni e form assente → `''`; itinerario e cammino → `''`; senza `wmwp_reviews()` → `''` (Review Focus 3);
  - in `dettaglio.php` i due controlli di oc:9000 diventano: template con `forestas_reviews_hero_html(`, e scheda di prova senza form e senza recensioni uguale a prima.
- [x] **Step 2:** `FAIL`. **Step 3:** implementa. **Step 4:** `recensioni.php` e `dettaglio.php` `PASS`.
- [x] **Step 5:** commit `feat(oc:9179): rating summary in the trail header`.

### Task 4: Sezione «Opinioni e recensioni»

> ⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-4-sezione-opinioni-e-recensioni).

Realizza [R5](overview.md#r5), [R6](overview.md#r6), [R7](overview.md#r7), [R8](overview.md#r8).

**File:** Modify `inc/recensioni.php`, `wp-package/track.php` (ultima sezione della colonna, dopo «Percorsi correlati»), `inc/dettaglio.php:1318` (`forestas_dettaglio_mostra_tutti()` con un parametro per il testo femminile), `assets/css/dettaglio.css`, `tests/recensioni.php`.

**Interfacce prodotte:** `forestas_reviews_section_html( array $state ): string`, `forestas_review_item_html( array $review, string $main ): string`; `forestas_dettaglio_mostra_tutti( string $id, int $totale, int $limite = 3, string $label = '' )`.

- [x] **Step 1: test che falliscono:**
  - `section#opinioni` con `h2` «Opinioni e recensioni», media, «Basato su 9 opinioni» (9 = voti dati, non recensioni), «Dettagli della valutazione» con le etichette dello schema; voto con `count` 0 → «Ancora nessuna valutazione»;
  - «Sei già stato qui?» e link «Scrivi una recensione» con l'id del sentiero e `rel="nofollow"`; form non disponibile → il riquadro non c'è;
  - voce: nome, `<time datetime="…">10 dicembre 2026</time>`, stelle con «5 su 5» leggibile, testo con gli a capo; senza nome, senza testo o con data non valida → la voce resta corretta (Review Focus 4);
  - testo `<script>alert(1)</script> & co` → scappato nel markup (Review Focus 1); testo con `lang: it` nella pagina inglese → `lang="it"`;
  - 12 recensioni → `data-wm-limite="5"` e «Mostra tutte (12)»; 5 → nessun pulsante; il titolo di ogni voce ha `tabindex="-1"`, così `dettaglio.js` ci porta il focus;
  - zero recensioni → «Non ci sono ancora recensioni per questo sentiero»; non disponibili → solo il riquadro con «Scrivi una recensione»; non disponibili e senza form → `''`;
  - nel markup non compaiono mai il comune e l'email dei dati di prova.
- [x] **Step 2:** `FAIL`. **Step 3:** implementa. **Step 4:** `PASS`, anche `dettaglio.php`.
- [x] **Step 5:** commit `feat(oc:9179): opinions section in the trail page`.

### Task 5: Aspetto e prova in locale

> ⚠️ Fatto in parte in modo diverso: [notes.md](notes.md#task-5-aspetto-e-prova-in-locale).

Realizza [R11](overview.md#r11), [R12](overview.md#r12) e il titolo visibile di [R4](overview.md#r4).

**File:** Modify `assets/css/form-pages.css`, `assets/css/dettaglio.css`, `style.css` (`Version`).

- [x] **Step 1:** mu-plugin di prova nel container locale, fuori dal repo: aggiunge il form `recensione` alla copia del `config.json`, risponde alla lettura con casi diversi per sentiero (12 recensioni, una, nessuna, senza valutazione generale, shard che non risponde) e accetta l'invio. Prima si guarda quello di oc:9135 già presente, perché i due convivano.
- [x] **Step 2:** CSS: stelle del form non scelte `#FFFFFF` con contorno `#767676`, scelte `#8A5A00`, almeno 24 × 24 px e 8 px fra una e l'altra; testata `#FFD873` sulla fascia scura; barre dei dettagli e riquadro come su Drupal; campo fisso leggibile come testo; `#opinioni` con `scroll-margin-top` pari alla testata compatta; badge di reCAPTCHA sopra «torna su» su tutte e due le pagine.
- [x] **Step 3:** prova con Chrome a 1440 e 390 px, in italiano e in inglese, da loggato e no: form (voto dato, tolto, obbligatorio mancante), invio, conferma, scheda nei cinque casi, click dalla testata alla sezione con il titolo visibile.
- [x] **Step 4:** accessibilità WCAG 2.2 AA: contrasti calcolati, ordine del Tab, frecce dentro i gruppi di stelle, zoom al 200%, `prefers-reduced-motion`, e VoiceOver sui **due** form, sulla testata e su «Mostra tutte».
- [x] **Step 5:** `Version` di `style.css` aggiornata e `?ver=` servito uguale. Commit `feat(oc:9179): stars and reviews style`.

### Task 6: Documentazione e suite

- [x] **Step 1:** aggiorna `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md` (`:65` e le recensioni), `CLAUDE.md:258` e una riga per la pagina delle recensioni, `README.md`, e in `docs/features/9135-…/notes.md` ciò che oc:9179 ha cambiato.
- [x] **Step 2:** controllo: `grep -rnE "wmwp_report|wmwp-report|segnalazioni\.css" themes docs/howto docs/knowledge CLAUDE.md README.md` non trova niente.
- [x] **Step 3:** tutti i test del child, uno alla volta: `PASS`. `WP_PACKAGE_REF` non si tocca: aspetta il merge di `wp-package`.
- [x] **Step 4:** commit `docs(oc:9179): reviews`.

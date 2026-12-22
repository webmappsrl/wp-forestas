> Ticket: oc:9201
> Stato: seguito con divergenze (vedi notes.md) · approvato il 2026-12-21

# Piano — Foto testata home troppo scura

Repo: wp-forestas, branch `feature/oc-9201-foto-testata-home-troppo-scura`. Tutti i file sono nel child
`themes/forestas-child/` ([R6](overview.md#r6)). Nessun commit durante l'esecuzione: il primo lo fa il dev.

I test del child si lanciano nel container locale:

```bash
docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/home.php
```

## Task 1 — Taglio del testo della slide ([R2](overview.md#r2))

File: `inc/home.php`, `tests/home.php`.

1. Prima i test, in `tests/home.php`, nel blocco dello slider:
   - un testo corto (`<p>Testo</p>`) esce identico;
   - il testo vero della slide «Le alte vie della Sardegna» (555 caratteri, con `<em><strong>` e `&nbsp;`) esce come
     nel prototipo: «Pur senza cime particolarmente elevate, la Sardegna offre all'escursionista suggestivi itinerari
     <em><strong>oltre quota 1000 metri</strong></em>: si tratta di sentieri…»;
   - in ogni testo tagliato: al massimo 150 caratteri prima di «…», l'ultima parola è intera, i tag aperti sono chiusi;
   - un'entità (`&amp;`, `&nbsp;`) conta come un carattere;
   - `forestas_home_slider_html()` stampa il testo tagliato nel `.sase-hero__subtitle`.
   Lanciati, devono fallire.
2. In `inc/home.php` la costante `FORESTAS_SLIDE_TEXT_MAX = 150` e la funzione
   `forestas_home_slide_excerpt( string $html, int $max = FORESTAS_SLIDE_TEXT_MAX ): string`:
   - testo visibile (tag tolti, entità decodificate, `&nbsp;` e a capo come spazi) entro `$max`: restituisce `$html`
     com'è;
   - altrimenti tiene solo `em`, `strong`, `b`, `i` e `a` con `href` (i paragrafi diventano uno spazio), divide in tag e
     testo, conta i caratteri del testo con `mb_strlen`, taglia nel primo pezzo che supera il limite sull'ultimo spazio,
     toglie in coda spazi e `,;:.-–`, aggiunge «…» prima dei tag di chiusura, chiude i tag rimasti aperti, toglie un tag
     aperto rimasto vuoto in coda; restituisce `<p>…</p>`.
3. In `forestas_home_slider_html()` il testo passa da `forestas_home_slide_excerpt()` prima di `wp_kses_post()`.
4. Test rilanciati: PASS.

## Task 2 — Limite nell'editor della slide ([R7](overview.md#r7))

File: `inc/slide-admin.php`, `assets/js/slide-admin.js` (nuovo), `tests/slide-admin.php`.

1. Prima i test, in `tests/slide-admin.php`: un salvataggio dall'editor con un testo nuovo di 151 caratteri lascia il
   testo di prima; con 150 lo salva; una slide con un testo di 300 caratteri si salva se il testo non cambia; il
   salvataggio dalla sincronizzazione (senza il nonce dell'editor) non è toccato. Lanciati, devono fallire.
2. `forestas_home_slide_text_length( string $html ): int` in `inc/home.php`, la stessa misura che usa il taglio di
   [R2](overview.md#r2) (tag tolti, entità decodificate, spazi uniti): una funzione sola per home ed editor.
3. Filtro `wp_insert_post_data` per il tipo `slide`, solo per un invio dall'editor (nonce `FORESTAS_SLIDE_NONCE`,
   `forestas_is_submitted_post()`): se il testo è cambiato e supera `FORESTAS_SLIDE_TEXT_MAX` rimette quello salvato e
   lascia un avviso per la pagina dopo il salvataggio (transient dell'utente), stampato come `notice-error`. Gli altri
   campi si salvano.
4. `assets/js/slide-admin.js`, caricato solo nell'editor della slide con il limite passato dal server: sotto l'editor
   «Caratteri: N su 150», aggiornato mentre si scrive nell'editor visuale (TinyMCE) e in quello testuale, letto dagli
   screen reader (`aria-live="polite"`); oltre il limite, testo in rosso con la spiegazione e i pulsanti «Salva
   bozza», «Pubblica» e «Aggiorna» disattivati, solo se il testo è stato cambiato. Testi italiano e inglese da
   `forestas_testo()`.
5. Test rilanciati: PASS.

⚠️ Fatto in modo diverso (controllo anche sull'autosave, `role="status"` al posto di `aria-live` sul numero): vedi
[notes.md, «Task 2»](notes.md#task-2--limite-nelleditor-della-slide).

## Task 3 — Fascia in basso, titolo, tipologia e numeri ([R1](overview.md#r1), [R3](overview.md#r3), [R4](overview.md#r4))

File: `style.css`, `assets/css/dettaglio.css`, `assets/css/home-slider.css`.

0. La fascia e la grandezza del titolo della testata dei percorsi diventano valori comuni nel `:root` di `style.css`
   (caricato su ogni pagina): `--sase-hero-scrim` (il gradiente al 60% che sale di 64px) e `--sase-hero-title-size`
   (`clamp(22px, 2.6vw, 34px)`). `.wm-hero__scrim` e `.wm-hero__tit` di `dettaglio.css` li usano al posto dei valori
   scritti, senza cambiare aspetto; lo slider della home usa gli stessi, così le due testate non si separano più.
1. Il blocco «Velo della slide più scuro in alto» (`--hero-content-gradient` di `.forestas-home .sase-hero--slide`)
   diventa la regola di oc:9201: `--hero-content-gradient: none`, `--hero-content-padding-b: 0`, categoria a `.75rem`
   (`--hero-category-font-size`) con lo spazio della sottolineatura a `.35rem`
   (`--hero-category-text-decoration-h-b-spacing`).
2. `.forestas-home .sase-hero--slide .sase-hero__text` a tutta larghezza (`width: auto; max-width: none; margin: 0`),
   con il testo allineato alla colonna del sito (`max(5%, (100% - 1294px) / 2)` a sinistra, più il 20% a destra da
   768px) e la fascia `var(--sase-hero-scrim)` come fondo del testo stesso, così cresce con il testo; 64px in più sopra
   il testo per la sfumatura; sotto,
   lo spazio dei numeri più 14px (`calc(var(--_slider-bottom-dots-offset) + 14px)`); con una slide sola, senza numeri,
   uno spazio fisso.
3. Titolo `.forestas-home .sase-hero--slide .sase-hero__title` a `var(--sase-hero-title-size)`, come `.wm-hero__tit`;
   categoria con `letter-spacing: .06em` come `.wm-hero__occ`.
4. Numeri: `.forestas-home .sase-slider--main` con `--slider-button-dot-size: 26px` e `--slider-dots-padding-v: .75rem`,
   cifre a 14px. Controllo della posizione del pulsante pausa sotto 1294px, dove Drupal lo porta in basso accanto ai
   numeri.
5. `Version` di `style.css` alzata, e controllo del `?ver=` servito.

⚠️ In più: altezza minima della slide sotto 768px: vedi
[notes.md, «Task 3»](notes.md#task-3--fascia-in-basso-titolo-tipologia-e-numeri).

## Task 4 — Nessun elemento nascosto raggiungibile durante il cambio ([R5](overview.md#r5))

File: `assets/js/home-slider.js`.

1. Prima della chiamata a `slick()`, un gestore di `beforeChange` che dà `tabindex="-1"` a link, pulsanti e campi di
   tutte le slide tranne quella che entra: Slick mette `aria-hidden` sulla slide che esce subito dopo `beforeChange`,
   e la toglie dal Tab solo a dissolvenza finita (`initADA`, in `postSlide`). A fine cambio `initADA` rimette
   `tabindex="0"` sulla slide visibile.
2. Commento con il perché e il riferimento a Slick 1.8.1.

## Task 5 — Verifica ([R1](overview.md#r1)–[R7](overview.md#r7))

Sul WordPress locale, home italiana e inglese:

1. Schermate a 1440, 1024, 768 e 390px: foto piena sopra, testo e numeri sulla fascia, testo allineato alla colonna.
2. Dettaglio di un percorso e pagina di un'area delle carte prima e dopo: testata identica.
3. Contrasto calcolato sul colore della fascia sopra il bianco (caso peggiore) per testo, categoria e numeri; misura
   dei cerchi dei numeri (≥ 24px); focus visibile su pulsante, numeri e pausa.
4. Campionamento ogni 50ms per 12 secondi di rotazione: nessun `aria-hidden="true"` con un discendente raggiungibile
   con Tab; poi Lighthouse 12 (accessibilità) desktop e mobile.
5. VoiceOver in Safari: lettura di una slide, Tab sul pulsante, pausa, numeri; nell'editor della slide il contatore
   letto mentre si scrive e i pulsanti disattivati oltre il limite.
   ⚠️ VoiceOver solo sulla home, non nell'editor: vedi
   [notes.md, «VoiceOver solo sul sito»](notes.md#2026-12-21--voiceover-solo-sul-sito-non-nel-pannello).
6. Editor della slide in locale: testo accorciato e salvato, testo oltre 150 non salvato, slide lunga di oggi salvata
   cambiando solo l'immagine.

## Task 6 — Documentazione

`docs/knowledge/9005-home-del-sito-wordpress.md`: lo slider con la fascia in basso e il testo tagliato in «Come
funziona oggi», il limite dell'editor, la scelta in «Perché così» (oc:9201), il velo più scuro in alto spostato in «Come ci siamo arrivati»
con il motivo.

## Task 7 — Limite del titolo visualizzato ([R8](overview.md#r8))

Aggiunto dopo il primo commit (notes.md, «Modifiche ai requisiti»). File: `inc/home.php`, `inc/slide-admin.php`,
`assets/js/slide-admin.js`, `tests/home.php`, `tests/slide-admin.php`, `style.css`.

1. Test del taglio del titolo in `tests/home.php` e del limite nel riquadro in `tests/slide-admin.php`: falliscono.
2. `FORESTAS_SLIDE_TITLE_MAX = 45`, `forestas_home_slide_title_text()` e `forestas_home_slide_title()` in
   `inc/home.php`, con `forestas_home_cut_at_word()` comune al taglio del testo; lo slider stampa il titolo tagliato.
3. Nel salvataggio del riquadro un titolo cambiato oltre il limite resta quello di prima; l'avviso dopo il salvataggio
   raccoglie testo e titolo scartati (`forestas_slide_reject()`).
4. `assets/js/slide-admin.js` con un contatore per il testo e uno per il titolo, pulsanti disattivati se uno dei due è
   bloccato; aiuto del campo con il limite. `Version` alzata.
5. Test rilanciati: PASS.

## Task 8 — Un aiuto per ogni campo della slide ([R9](overview.md#r9))

Aggiunto dopo il primo commit (notes.md, «Modifiche ai requisiti»). File: `inc/slide-admin.php`,
`assets/js/slide-admin.js`, `tests/slide-admin.php`, `style.css`.

1. Test degli aiuti in `tests/slide-admin.php`: falliscono.
2. `forestas_slide_help()` con i testi in italiano e in inglese e `forestas_slide_help_html()`; nel riquadro «Slide»
   un aiuto sotto ogni campo, legato con `aria-describedby`; gli altri quattro dagli hook di WordPress
   (`edit_form_after_title`, `edit_form_after_editor`, `page_attributes_misc_attributes`, `admin_post_thumbnail_html`)
   nella lingua della slide.
3. In `assets/js/slide-admin.js` i contatori dopo gli aiuti, `aria-describedby` sul titolo del post e
   sull'ordinamento. `Version` alzata.
4. Test rilanciati: PASS.

## Task 9 — Titolo visualizzato e testo obbligatori ([R10](overview.md#r10))

Aggiunto dopo il primo commit (notes.md, «Modifiche ai requisiti»). File: `inc/slide-admin.php`,
`assets/js/slide-admin.js`, `tests/slide-admin.php`, `style.css`.

1. Test in `tests/slide-admin.php`: bozza vuota salvata, slide nuova vuota in bozza, slide pubblicata che tiene titolo
   e testo di prima, sincronizzazione libera, segni di obbligatorio nell'editor. Falliscono.
2. `forestas_slide_missing_fields()` e `FORESTAS_SLIDE_PUBLISHED`; in `wp_insert_post_data` i campi mancanti per
   pubblicare, in `save_post_slide` il titolo di prima su una slide pubblicata; l'avviso dice cosa manca.
3. Etichetta «(obbligatorio)» e `aria-required`, aiuti di titolo e testo riscritti; nei contatori lo stato «vuoto»,
   che disattiva solo «Pubblica»/«Aggiorna» e ferma Invio su una slide pubblicata. `Version` alzata.
4. Test rilanciati: PASS.

## Task 10 — Ordine delle slide dalla lista ([R11](overview.md#r11))

Aggiunto dopo il primo commit (notes.md, «Modifiche ai requisiti»). File: `inc/slide-order.php`,
`assets/js/slide-order.js`, `tests/slide-order.php`, `inc/home.php`, `inc/slide-admin.php`, `functions.php`,
`style.css`.

1. Test in `tests/slide-order.php`: spostamento delle righe con le altre ferme, numeri da 1 copiati sulla traduzione,
   posizione nella home, permessi e lingua della richiesta. Falliscono.
2. `forestas_slide_reorder()`, `forestas_slide_save_order()`, `forestas_slide_home_positions()` (con
   `forestas_home_slide_posts()` estratta da `inc/home.php`) e `forestas_slide_apply_order()`; chiamata ajax che salva.
3. Lista nell'ordine della home, colonna «Posizione nella home» con maniglia e pulsanti, avvisi sopra la lista;
   `assets/js/slide-order.js` con jQuery UI Sortable, annunci con `wp.a11y.speak`, ripristino se il salvataggio non
   riesce, numero della «Modifica rapida» aggiornato. `Version` alzata.
4. Test rilanciati e prova nel browser: PASS.
5. Dalla review: spostamenti bloccati con la «Modifica rapida» aperta (un `MutationObserver` sulla lista spegne pulsanti
   e trascinamento), riga ridisegnata dalla «Modifica rapida» con i parametri della lista letti dal referer
   (`forestas_slide_list_args()`), posizione «nel cestino», posizioni senza cache nella funzione. Test e browser: PASS.

Commit previsti, solo su richiesta del dev: `fix(oc:9201): fascia scura solo in basso nello slider della home, testo
a 150 caratteri, aria-hidden durante il cambio di slide`.

> Ticket: oc:9214
> Stato: seguito, con 5 divergenze annotate in notes.md · approvato il 2026-12-23

# News, Eventi e «Da sapere»: piano di implementazione

> **Per chi esegue:** SUB-SKILL RICHIESTA `superpowers:executing-plans` (esecuzione in sessione) oppure
> `superpowers:subagent-driven-development`. I passi usano le caselle `- [ ]`.

**Obiettivo:** soddisfare i requisiti [R1](overview.md#r1)–[R10](overview.md#r10) dell'overview con modifiche al solo tema child di `wp-forestas`.

**Architettura:** le griglie salvate nelle pagine si leggono da una funzione sola, che ci mette sopra ciò che decide il
codice (12 per pagina, filtri, numeri del pannello): così il rilascio vale anche dove `config/pagine.json` non viene scritto.
I tag e le categorie diventano link agli elenchi filtrati che ci sono già; per i «Da sapere» l'elenco è l'archivio del tipo
di contenuto. La creazione dei termini si controlla solo nei punti del pannello da cui si crea a mano.

**Stack:** WordPress 7.1, PHP 8.3, Impreza, WPML; CSS senza build; test PHP con `wp eval-file`.

**Spec:** [overview.md](overview.md)

## Vincoli globali

- Tutti i file stanno in `themes/forestas-child/` di `wp-forestas`, salvo `config/pagine.json` e `docs/`.
- **Nessun commit durante l'esecuzione:** il primo lo fa il dev. Messaggi previsti: `feat(oc:9214): …`.
- Identificatori nuovi in inglese; commenti, testi e documenti in italiano. Testi visibili con `forestas_testo( it, en )`.
- Nessun nome di persona, email o citazione attribuita nei file: il repo è pubblico.
- In produzione `config/pagine.json` non arriva alle pagine: niente può dipendere da un numero o un filtro scritto solo lì.
- `Version` in `style.css` sale da 1.21.83 a 1.21.84; di nuovo a ogni modifica di CSS o JS già provata nel browser.
- WCAG 2.2 AA: contrasto 4,5:1, focus visibile, area cliccabile di almeno 24 × 24px.
- I test girano solo in locale (`WMWP_LOCAL_TESTS=1`) e rimettono option, meta e termini com'erano, anche se falliscono
  (`try/finally`). Un test nuovo copia il blocco iniziale di `tests/filtri-attivi.php`. Comando:
  `docker exec -u www-data wordpress-forestas wp eval-file wp-content/themes/forestas-child/tests/<file>.php --path=/var/www/html`,
  che deve stampare `PASS`.

## Punti da provare apposta

1. **Nome uguale nelle due lingue** («trekking» / «trekking»): il termine si crea lo stesso, con due slug diversi (task 7).
2. **Un tag sconosciuto in mezzo a tag buoni** («sentieri, frana, bosco»): restano «sentieri» e «bosco». WordPress, se un
   termine dà errore, si ferma e perde quelli che seguono (task 7).
3. **Tutti i Da sapere con un tag inesistente o con pagina oltre l'ultima:** il tag non filtra, la pagina dà 404 (task 3).
4. **Traduzione di un termine fatta da WPML** (pagina delle traduzioni o «+» accanto al termine): non viene bloccata (task 7).
5. **Contenuto inglese senza termini tradotti:** il link porta all'elenco inglese con il termine italiano, che filtra (task 2).

---

### Task 1: 12 per pagina e lettura unica delle griglie

> ⚠️ Fatto in modo diverso: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 1.

Requisiti: [R7](overview.md#r7), [R2](overview.md#r2)

**File:** modifica `inc/griglie.php`, `inc/news.php` (404, righe 270-290), `inc/da-sapere.php`, `inc/entes.php`,
`inc/notices.php`, `inc/listings.php`, `style.css`, `config/pagine.json`; test `tests/page-grids.php` (nuovo),
`tests/listings.php`, `tests/notices.php`, `tests/entes-view.php`.

**Produce:**
- `const FORESTAS_ITEMS_PER_PAGE = 12;` in `inc/griglie.php`, usata da `FORESTAS_TIPOLOGIA_PER_PAGINA`,
  `FORESTAS_ENTES_PER_PAGE`, `FORESTAS_NOTICES_PER_PAGE` e dai due `per_page` di `inc/listings.php`
- `forestas_page_grids( int $page_id ): array`, l'elenco delle griglie della pagina come vanno mostrate; `[]` se non ne ha

- [x] **Passo 1: test che fallisce.** `tests/page-grids.php` verifica che:
  - `forestas_page_grids()` di `tutte-le-news`, `eventi` e della seconda griglia di `attivita-e-comunicazioni` dia
    `quanti === 12`; della prima griglia di `attivita-e-comunicazioni` (in evidenza, non paginata) `4`;
  - il risultato non cambi se il meta salvato dice `quanti: 9` o non ha `quanti`;
  - `tutte-le-news` abbia i filtri `tipologia`, `tag`, `anno` in quest'ordine, con titoli «Categoria», «Tag», «Anno» e in
    inglese «Category», «Tag», «Year»; `eventi` «Tag» e «Anno»; `attivita-e-comunicazioni` «Categoria» e «Anno»;
  - la somma dei numeri del filtro «Anno» di `tutte-le-news` (`forestas_filtri_conta`) sia il totale delle news, non 12;
  - una pagina senza griglia dia `[]`.
- [x] **Passo 2:** il test si ferma con `forestas_page_grids non esiste`.
- [x] **Passo 3: `forestas_page_grids()`** legge il meta, normalizza a lista e, per le griglie con `paginata`, imposta `quanti`.
  I filtri si correggono per campo: `tag` → «Tag», `tipologia` → «Categoria»; a `tutte-le-news` si aggiunge `tipologia` in
  testa se manca. `forestas_griglia_query()` non cambia: chi chiede `quanti => -1` continua ad avere tutto.
- [x] **Passo 4:** `forestas_griglie_pagina()` e il controllo del 404 leggono da `forestas_page_grids()`. Nessun altro punto
  legge `FORESTAS_META_GRIGLIA`.
- [x] **Passo 5: CSS.** `.wmwp-search__list--cards` non supera 4 colonne:
  `repeat(auto-fill, minmax(max(220px, calc((100% - 48px) / 4)), 1fr))`. Le altre griglie hanno già 1, 2 o 3 colonne.
- [x] **Passo 6:** da `config/pagine.json` si tolgono i `quanti` delle griglie con `paginata`; nei tre test esistenti i
  numeri 9 e 10 diventano 12.
- [x] **Passo 7:** `page-grids`, `listings`, `notices`, `entes-view`, `filtri-attivi` stampano `PASS`.

### Task 2: tag e categorie come link

> ⚠️ Fatto in modo diverso: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 2.

Requisiti: [R1](overview.md#r1), [R8](overview.md#r8)

**File:** crea `inc/term-links.php` (richiesto in `functions.php` dopo `inc/da-sapere.php`); modifica `inc/news.php`,
`inc/eventi.php`, `inc/da-sapere.php`, `inc/pagine-statiche.php` (righe 285-301), `style.css`; test `tests/term-links.php`.

**Usa:** `forestas_pagina_per_chiave()`, `FORESTAS_TERM_META_DRUPAL`, `forestas_attributo_lingua_termine()`.

**Produce:**
- `forestas_term_url( WP_Term $term, string $post_type ): string`, `''` se la pagina d'arrivo non c'è
- `forestas_tags_html( int $post_id ): string`, `''` senza tag
- `forestas_terms_links( array $terms, string $post_type, string $separator ): string`

- [x] **Passo 1: test che fallisce.** `tests/term-links.php` verifica che:
  - un tag dia `…/tutte-le-news/?tag=<slug>` per `post`, `…/eventi/?tag=<slug>` per `evento`,
    `get_post_type_archive_link( 'da_sapere' )` + `?tag=<slug>` per `da_sapere`;
  - la categoria «progetti» dia `…/tutte-le-news/?tipologia=progetti`; quella con chiave `tipologia_news:4734` la pagina
    `attivita-e-comunicazioni`, quella con chiave `tipologia_news:4733` `tutte-le-news`, tutte e due senza parametri;
  - una tipologia dia `get_term_link()`;
  - con la lingua `en-us` gli indirizzi contengano `/en/` e il nome del termine italiano abbia `lang="it"`;
  - `forestas_tags_html()` sia `''` senza tag e, con due tag, abbia un `<ul role="list">` con due `<li><a`.
- [x] **Passo 2:** il test si ferma con `forestas_term_url non esiste`.
- [x] **Passo 3: `inc/term-links.php`.** Le due eccezioni si riconoscono dalla chiave Drupal, che la traduzione inglese
  porta con sé, non dal nome: `const FORESTAS_CATEGORY_PAGES = [ 'tipologia_news:4734' => 'attivita-e-comunicazioni',
  'tipologia_news:4733' => 'tutte-le-news' ];`.
- [x] **Passo 4:** `forestas_tags_html()` sostituisce il markup dei tag in `[forestas_news]` e va in `$prima` di eventi (dopo
  data e luogo) e «Da sapere». La testata usa `forestas_terms_links()` per news e «Da sapere»; «Eventi» resta testo.
- [x] **Passo 5: CSS.** `.forestas-news-tag` diventa `.forestas-tags`, con l'icona in `var(--forestas-sezione)`. I link sono
  sottolineati, alti almeno 24px, senza il trattino di separazione, con il focus in `var(--sase-focus)`. Il link nella
  testata è sottolineato e tiene il colore del testo.
- [x] **Passo 6:** `term-links` stampa `PASS` (il caso dei «Da sapere» dopo il task 3).

### Task 3: «Tutti i Da sapere»

> ⚠️ Fatto in modo diverso: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 3.

Requisito: [R2](overview.md#r2)

**File:** crea `archive-da_sapere.php`; modifica `inc/contenuti.php` (`has_archive`), `inc/da-sapere.php`, `inc/news.php`
(`FORESTAS_REGOLE_VERSIONE` da 5 a 6, 404, voce di menu attiva); test `tests/da-sapere-archive.php`.

**Produce:** `const FORESTAS_DA_SAPERE_ARCHIVE_SLUG = 'tutti-i-da-sapere';` e `forestas_da_sapere_archive_grid(): array`
(`tipo` `da_sapere`, `tassonomia` `tipologia_da_sapere`, `variante` `immagine`, `paginata`, `quanti` 12, filtri `tipologia`
«Tipologia»/«Type» e `tag` «Tag»/«Tag»).

- [x] **Passo 1: test che fallisce.** Verifica l'indirizzo dell'archivio in italiano e in inglese (`/tutti-i-da-sapere/`,
  `/en/tutti-i-da-sapere/`), l'ordine per data senza «In evidenza» né «Sempre in cima», i due filtri e il totale uguale ai
  «Da sapere» pubblicati. Con `wp_remote_get`: 200 sulla prima pagina, 200 con `?tag=non-esiste` e tutti i contenuti, 404
  sulla pagina 99 e sulla pagina 2 di un tag con un solo contenuto.
- [x] **Passo 2:** il test si ferma con `forestas_da_sapere_archive_grid non esiste`.
- [x] **Passo 3:** `has_archive` con lo slug. Un filtro su `request` toglie `tag` dalla query principale dell'archivio:
  altrimenti WordPress la tratta anche come pagina di un tag. Il filtro della lista legge già da `$_GET`.
- [x] **Passo 4: il template** ha titolo «Tutti i Da sapere» / «All good to know», percorso Home › Da sapere › titolo e la
  griglia con le card a livello 2, con lo stesso markup di «Tutte le news». `<title>` uguale al titolo.
- [x] **Passo 5:** il controllo del 404 vale anche per l'archivio; la voce «Da sapere» del menu è attiva.
- [x] **Passo 6:** `da-sapere-archive` e `term-links` stampano `PASS`.

### Task 4: «In evidenza» sui «Da sapere»

Requisito: [R6](overview.md#r6)

**File:** modifica `inc/pagine-statiche-admin.php`, `inc/griglie.php`, `inc/da-sapere.php`; test `tests/da-sapere-featured.php`.

- [x] **Passo 1: test che fallisce.** Verifica che:
  - senza spunte l'ordine di schede e pagina della tipologia sia identico a quello di `date DESC, ID ASC` e di
    `menu_order DESC, date DESC, ID ASC`, e che non manchi nessun contenuto;
  - con la spunta sul «Da sapere» più vecchio di «Norme di comportamento», quello sia primo in scheda e pagina, davanti
    anche a un «Sempre in cima»; con due spunte, prima il più recente;
  - «Tutti i Da sapere» non cambi ordine;
  - il salvataggio del riquadro scriva e tolga `wpf_in_evidenza` su `da_sapere`, e non tocchi i collegamenti.
- [x] **Passo 2:** il test fallisce sull'ordine con la spunta.
- [x] **Passo 3: ordine.** Una query var `forestas_featured_first` aggiunge in `posts_clauses` un `LEFT JOIN` sul meta e mette
  davanti all'ordine esistente `( forestas_featured.meta_value = '1' ) DESC`, con i NULL in fondo. La usano le griglie
  `da_sapere` con `tipologia` e la pagina della tipologia.
- [x] **Passo 4: riquadro** laterale su `da_sapere`: spunta «Mostra per primo», aiuto «Questo contenuto viene prima degli
  altri nella pagina Da sapere e in quella della sua tipologia. Fra quelli in evidenza viene prima il più recente.». In
  `forestas_riquadro_salva()` l'uscita anticipata vale per i collegamenti, non per «In evidenza».
- [x] **Passo 5:** `da-sapere-featured` stampa `PASS`.

### Task 5: numero di voci delle schede

Requisito: [R5](overview.md#r5)

**File:** crea `inc/tab-counts-admin.php` sul modello di `inc/footer-admin.php`; modifica `inc/griglie.php`, `functions.php`;
test `tests/tab-counts-admin.php`.

**Produce:** option `forestas_tab_counts` (`[ chiave della pagina => numero ]`); `forestas_tab_count( string $page_key ): int`;
`const FORESTAS_TAB_COUNTS = [ 'da-sapere-norme-di-comportamento' => 6, 'da-sapere-faq' => 6 ]`.

- [x] **Passo 1: test che fallisce.** Senza option il numero è 6; con 10 salvato, `forestas_page_grids()` della scheda FAQ dà
  10 in italiano e in inglese; 0, 51, «abc» e vuoto danno errore e lasciano il numero di prima; un autore non salva; un
  invio senza nonce non salva; «Come organizzare l'escursione» resta 4 anche se l'option contiene la sua chiave.
- [x] **Passo 2:** il test si ferma con `forestas_tab_count non esiste`.
- [x] **Passo 3: la pagina** «Schede» sotto «Da sapere» (`edit_others_pages`): due campi `type="number"` con `min="1"`,
  `max="50"`, etichetta visibile, aiuto ed errore collegati con `aria-describedby`, conferma con `role="status"`.
- [x] **Passo 4:** `tab-counts-admin` e `page-grids` stampano `PASS`.

### Task 6: tab e titoli

> ⚠️ Fatto in modo diverso: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 6.

Requisiti: [R3](overview.md#r3), [R4](overview.md#r4), [R8](overview.md#r8)

**File:** modifica `style.css`, `inc/contenuti.php` (righe 62-68); test `tests/content-headings.php`.

**Produce:** `forestas_drop_empty_headings( string $html ): string`, applicata al solo testo del contenuto.

- [x] **Passo 1: test che fallisce.** `<h2></h2>`, `<h3>&nbsp;</h3>`, `<h4><strong> </strong></h4>` e `<h2><br></h2>`
  spariscono; `<h2>Testo</h2>`, `<h3><img src="a.jpg" alt="x"></h3>` e un paragrafo vuoto restano. Il corpo di una news,
  di un evento e di un «Da sapere» ha `forestas-sezione-news`, `-eventi`, `-da-sapere`.
- [x] **Passo 2:** il test si ferma con `forestas_drop_empty_headings non esiste`.
- [x] **Passo 3: titoli.** Regola su `.forestas-corpo-contenuto > :is(h1, h2, h3, h4, h5, h6):not([class])`: testo
  `var(--sase-inchiostro)`, `border-left: 4px solid var(--forestas-sezione)`, fondo
  `color-mix(in srgb, var(--forestas-sezione) 10%, #fff)`, `padding: 8px 12px`, angoli `0 3px 3px 0`. Dimensioni invariate.
- [x] **Passo 4: tab.** `.forestas-schede a`: 16px, `padding: 12px 16px`, distanza fra le voci 4px; quella aperta ha
  grassetto, lo stesso fondo al 10% e il filetto da 3px; focus con `outline` interno, che lo scorrimento non taglia.
- [x] **Passo 5:** `content-headings` stampa `PASS`; `Version` alzata.

### Task 7: termini con il nome inglese, tag dei «Da sapere»

> ⚠️ Fatto in modo diverso: vedi [notes.md](notes.md#divergenze-dal-piano-task-per-task), Task 7.

Requisiti: [R10](overview.md#r10), [R9](overview.md#r9)

**File:** crea `inc/term-names-admin.php`; modifica `inc/editor-boxes.php`, `functions.php`; test
`tests/term-names-admin.php`, `tests/editor-boxes.php`, `tests/editor-boxes-save.php`.

**Produce:**
- `const FORESTAS_TRANSLATED_TAXONOMIES = [ 'post_tag', 'category', 'tipologia_da_sapere' ];`
- `forestas_term_creation_error( string $name, string $english, string $taxonomy ): ?WP_Error`
- `forestas_create_english_term( int $term_id, string $english, string $taxonomy ): bool`
- `forestas_known_terms( string $names, string $taxonomy ): array` → `[ 'known' => string[], 'unknown' => string[] ]`

- [x] **Passo 1: test che fallisce.** Verifica che:
  - senza nome inglese, o con soli spazi, ci sia l'errore «Scrivi anche il nome in inglese.»; con un nome inglese già usato,
    un errore che lo nomina;
  - «frana» / «landslide» crei due termini collegati in WPML (`it`, `en-us`); «prova9214» in tutte e due le lingue pure;
  - una categoria senza genitore scelto nasca sotto «News», e la sua traduzione sotto «News» inglese quando c'è;
  - se la traduzione non riesce, non resti nemmeno il termine italiano;
  - `forestas_known_terms( 'sentieri, frana9214, bosco' )` tenga gli altri due e segnali solo quello che non esiste;
  - `wp_insert_term()` chiamato da WP-CLI o da WPML, senza l'invio del modulo, funzioni come prima.
- [x] **Passo 2:** il test si ferma con `forestas_term_creation_error non esiste`.
- [x] **Passo 3: il campo** «Nome in inglese» nei moduli «Aggiungi» delle tre tassonomie, dentro `.form-field.form-required`
  (WordPress lo controlla da sé prima dell'invio). Con il pannello in inglese, al posto del campo c'è l'invito a passare
  all'italiano; nel modulo di una traduzione WPML (`trid` nell'indirizzo) non cambia niente.
- [x] **Passo 4: il controllo** su `pre_insert_term` agisce solo per l'invio di quel modulo (`action=add-tag`) e per
  «Aggiungi nuova categoria» dentro un contenuto (`add-category`), che viene rifiutato e nascosto. Import, sincronizzazione
  e WPML non passano da lì. La traduzione si crea in `created_term` con `WPML_Update_Term_Action`.
- [x] **Passo 5: genitore.** `taxonomy_parent_dropdown_args` preseleziona «News» e toglie «Nessuna» per una categoria nuova.
- [x] **Passo 6: nel contenuto.** In `admin_init` i nomi sconosciuti si tolgono da `tax_input` prima del salvataggio (scheda,
  modifica rapida, modifica di gruppo) e un avviso li elenca con il link alla pagina giusta: «Il tag «frana» non esiste e
  non è stato aggiunto. Crealo nella pagina Tag, con il nome italiano e quello inglese, poi sceglilo qui.».
- [x] **Passo 7: [R9](overview.md#r9).** Da `inc/editor-boxes.php` spariscono `tagsdiv-post_tag`, la voce di menu tolta e
  `forestas_hide_quick_edit_tags()`; i due test verificano che l'editor li veda.
- [x] **Passo 8:** i tre test stampano `PASS`.

### Task 8: prova d'insieme

Requisiti: tutti, in particolare [R8](overview.md#r8)

- [x] **Passo 1:** tutti i file di `tests/` stampano `PASS`; un test che falliva già su `develop` si annota in `notes.md`.
- [x] **Passo 2: browser** a 320, 768, 1280 e 1920px, in italiano e in inglese: una news, un evento e un «Da sapere» con i tag,
  le schede di News e «Da sapere», ogni elenco di [R7](overview.md#r7), «Tutti i Da sapere». A 320px `scrollWidth` della pagina non supera la
  larghezza dello schermo; nelle pagine piene l'ultima riga delle griglie è completa.
- [x] **Passo 3: pannello** da editor: creare un tag, digitarne uno inesistente in una news, mettere «In evidenza», cambiare
  il numero delle FAQ. Poi si rimette tutto com'era.
- [x] **Passo 4: accessibilità:** tastiera e VoiceOver in Safari su tag, tab, filtri e modulo «Schede».
- [x] **Passo 5: review** di un agente che non conosce il lavoro, sull'intero diff; si corregge e si ripete finché non restano
  problemi bloccanti.
- [x] **Passo 6: documenti:** `notes.md`, le pagine di `docs/knowledge/` sulle sezioni toccate e l'indice in `CLAUDE.md`.

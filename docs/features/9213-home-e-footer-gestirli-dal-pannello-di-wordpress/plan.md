> Ticket: oc:9213
> Stato: seguito, con 6 divergenze annotate in notes.md · approvato il 2026-12-22

# Home e footer dal pannello di WordPress — piano

> **Per chi esegue:** un task alla volta, con `superpowers:executing-plans`. Nessun commit, `git add` o push durante
> l'esecuzione: il primo commit lo fa il dev. `overview.md` non si modifica: i cambi ai requisiti vanno in `notes.md`.

**Obiettivo:** la redazione cambia da sola link dei loghi, social e immagini della home.

**Architettura:** i valori stanno in una sola opzione di WordPress, `forestas_footer`. Il child li mette nei social di
header, footer e menu mobile con il filtro `us_template_vars:templates/elements/socials`: `config/post.json` non cambia.

**Specifica:** [overview.md](overview.md)

## Vincoli per tutti i task

- Tutto in `wp-forestas`, tema `themes/forestas-child`. Identificatori in inglese, commenti e documenti in italiano, testi a
  schermo in italiano e inglese con `forestas_testo()`.
- Test PHP in locale: `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/<file>`.
  Stampano `PASS` o `FAIL: …`; ognuno rimette a posto i valori che cambia. Quelli che scrivono gli stessi dati si lanciano
  uno dopo l'altro, gli altri insieme.
- `Version` di `style.css` da 1.21.81 a 1.21.82; nel browser si controlla il `?ver=` servito.
- Nessun nome di persona né dato personale nei file.

## Casi da non dimenticare

- Indirizzo incollato con spazi o senza `https://`: si salva pulito (Task 2).
- Social svuotato e poi pagina salvata di nuovo: resta svuotato, non torna quello della configurazione (Task 1 e 2).
- Pagina inglese: stessi social dell'italiana, anche se il blocco inglese ne ha altri (Task 1).
- Foto scelta e poi cancellata dalla libreria: l'anteprima mostra la predefinita (Task 4).
- Salvataggio della Home senza toccare le immagini: la scelta resta (Task 4).

### Task 1: social e loghi letti da un posto solo

> ⚠️ Fatto con un altro filtro di Impreza: vedi [notes.md](notes.md), «Divergenze dal piano», Task 1.

Requisiti: [R3](overview.md#r3), [R4](overview.md#r4), [R5](overview.md#r5), [R7](overview.md#r7)

**File:** crea `inc/footer.php` e `tests/footer.php`; modifica `functions.php` (toglie lo shortcode dei loghi e
`forestas_pannello_social()`, carica il file nuovo) e `style.css`.

**Interfacce prodotte:**
- `const FORESTAS_FOOTER_OPTION = 'forestas_footer'`: `[ 'logos' => [ key => url ], 'socials' => [ type => url ] ]`
- `forestas_footer_logos(): array`: chiave (nome del file senza estensione) → file, larghezza, altezza, nome it, nome en
- `forestas_footer_default_socials(): array`: tipo → indirizzo, dall'header italiano (`us_header` con slug `header`)
- `forestas_footer_socials(): array`: tipo → indirizzo in uso, nell'ordine dell'header, senza quelli svuotati
- `forestas_footer_social_items( array $socials ): array`: la forma `items` di Impreza, con `target` `_blank`

- [x] Scrivi `tests/footer.php`, con questi controlli:
  - senza opzione: sei social nell'ordine `facebook, instagram, twitter, telegram, whatsapp, youtube`
  - `[us_socials … el_class="forestas-social"]` con gli `items` del footer attuale stampa sei link, X compreso, nello stesso ordine
  - `us_get_template( 'templates/elements/socials', … )` con `items` come array (caso dell'header) stampa gli stessi link
  - con `socials.whatsapp` cambiato, il nuovo indirizzo è nell'HTML di header, footer e `forestas_pannello_social()`, in
    italiano e con `wpml_switch_language` su `en-us`
  - con `socials.telegram => ''` l'icona manca in tutti e tre; con tutti vuoti `forestas_pannello_social()` è vuota e
    `body_class` ha `forestas-no-socials`
  - un `us_socials` senza la classe `forestas-social` non cambia
  - logo con link: `<a … target="_blank" rel="noopener">`, `alt` del logo e `forestas_new_window_note()` dentro il link; logo
    senza link: nessun `<a>`; sempre sette loghi
- [x] Lancialo: deve fallire perché le funzioni non esistono
- [x] Scrivi `inc/footer.php`. Il filtro agisce solo sugli elementi con classe `forestas-social`. Il menu mobile usa
  `forestas_footer_socials()`, e legge dall'header solo la scritta «Seguici su»
- [x] In `style.css`: `.forestas-no-socials .forestas-seguici { display: none }` e contorno visibile sui link dei loghi con
  `:focus-visible`. Il link occupa la stessa casella dell'immagine: la griglia non cambia
- [x] Rilancia `tests/footer.php`: `PASS`

### Task 2: pagina «Footer e social» nel pannello

> ⚠️ Codice scritto prima dei test: vedi [notes.md](notes.md), «Divergenze dal piano», Task 2.

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R4](overview.md#r4), [R6](overview.md#r6), [R7](overview.md#r7)

**File:** crea `inc/footer-admin.php` e `tests/footer-admin.php`; modifica `functions.php` (carica il file).

**Interfacce:** usa quelle del Task 1. Produce:
- `forestas_footer_clean_url( string $url ): ?string`: `''` se vuoto, `null` se non valido, altrimenti l'indirizzo pulito
- `forestas_footer_save( array $input ): array`: salva i campi validi e restituisce chiave → messaggio d'errore
- `forestas_footer_page(): void`: stampa la pagina

- [x] Scrivi `tests/footer-admin.php`, con questi controlli:
  - `clean_url`: `' www.facebook.com/a '` → `https://www.facebook.com/a`; `http://…` e `https://…` restano;
    `javascript:alert(1)`, `mailto:a@b.it`, `ciao` → `null`; `''` → `''`
  - salvare la pagina senza cambiare nulla lascia `socials` vuoto nell'opzione; un indirizzo diverso si salva; rimesso
    quello della configurazione, la chiave sparisce; un campo svuotato si salva come `''` e resta tale al salvataggio dopo
  - un campo non valido dà un errore con il nome del campo, tiene il valore di prima e gli altri campi si salvano
  - chiavi sconosciute di loghi e social ignorate
  - la pagina ha sette campi per i loghi e sei per i social, ognuno con la sua `label`; con un errore il campo ha
    `aria-invalid="true"`, `aria-describedby` verso il messaggio, e conserva il testo scritto
  - un editor vede la voce del menu e salva; un autore no; senza nonce valido non si salva nulla
- [x] Lancialo: deve fallire
- [x] Scrivi `inc/footer-admin.php`: voce del menu sotto «Slide della home», permesso `edit_others_pages`, controllato con il
  nonce anche al salvataggio. Il modulo si salva sulla stessa pagina; esito in un avviso con `role="status"`, errori con
  `role="alert"`
- [x] Testi della pagina: ogni logo dice «Vuoto: il logo non è cliccabile», ogni social «Vuoto: l'icona non si vede»; in
  testa, che i valori valgono per il sito italiano e inglese e che i social non si cambiano più nei blocchi di Impreza
- [x] Rilancia `tests/footer-admin.php`: `PASS`

### Task 3: icone social con un solo stile

> ⚠️ Spazio fra le icone ridotto sotto i 768px: vedi [notes.md](notes.md), «Divergenze dal piano», Task 3.

Requisiti: [R12](overview.md#r12), [R13](overview.md#r13)

**File:** modifica `style.css` (sezione «Social»); aggiunge un controllo a `tests/footer.php`.

- [x] Togli la regola dell'uccellino di Twitter
- [x] `<i>` diventa un cerchio `--sase-arancio-scuro` (#CA4D1C) grande quanto l'icona di Facebook di prima, con il simbolo
  bianco: `facebook-f` e `telegram-plane` al posto dei due disegni che hanno già il cerchio, X dall'SVG di Impreza con
  `fill: currentColor`. Passaggio del mouse: cerchio `--sase-arancio-hover`. Focus: contorno visibile
- [x] Controllo in `tests/footer.php`: in `style.css` non c'è più `\f099`
- [x] Nel browser, a 1440, 1024, 767 e 390px, in italiano e inglese: sei cerchi uguali in header, footer e menu mobile, con
  la stessa misura letta da `getBoundingClientRect()`; righe di header e footer alte come prima; simbolo bianco sul cerchio
  almeno 3:1 (WCAG 1.4.11), anche al passaggio del mouse; area di clic di almeno 24px o distanza equivalente (WCAG 2.5.8)

### Task 4: immagini della home e rimando alla Home inglese

> ⚠️ Codice e test scritti insieme: vedi [notes.md](notes.md), «Divergenze dal piano», Task 4.

Requisiti: [R8](overview.md#r8), [R9](overview.md#r9), [R10](overview.md#r10), [R11](overview.md#r11)

**File:** modifica `inc/home-admin.php` e `tests/home.php`; crea `assets/js/home-admin-image.js`, che prende il posto dello
script scritto in linea.

**Interfacce prodotte:** `forestas_home_image_fields()` restituisce, per chiave, `label`, `help` e `default` (file in `assets/img/`).

- [x] Aggiungi a `tests/home.php`:
  - il campo è `type="hidden"` con lo stesso `name`, e «id della libreria media» non compare più
  - senza immagine: anteprima del file predefinito, scritta «Immagine predefinita», pulsante «Togli immagine» nascosto
  - con un allegato: la sua anteprima e «Togli immagine» visibile; con un id che non esiste più: la predefinita
  - il testo guida ha `1300 × 450` per `map_image` e `1300 × 400` per le altre due
  - salvataggio con il campo vuoto: il meta sparisce e `forestas_home_image_url()` torna al file del tema
  - il riquadro italiano ha il link alla modifica della Home inglese; quello inglese no
- [x] Lancialo: deve fallire
- [x] Scrivi il campo e lo script. Dopo «Togli immagine» il focus passa a «Scegli immagine», e una riga `role="status"` dice
  quale immagine è in uso. Ogni pulsante nomina anche la sezione, per lo screen reader
- [x] Testi guida: «Si vede nella sezione “Mappa interattiva” della home. Orizzontale, almeno 1300 × 450 pixel; se è larga il
  doppio è più nitida sugli schermi ad alta densità.», e lo stesso per le due testate con 1300 × 400
- [x] Rilancia `tests/home.php`: `PASS`. Prova nel pannello: scegli, togli, salva, e guarda la home

### Task 5: accessibilità e screen reader

> ⚠️ VoiceOver solo sul sito, non nel pannello: vedi [notes.md](notes.md), «Divergenze dal piano», Task 5.

Requisito: [R14](overview.md#r14)

- [x] **Tastiera**, in italiano e inglese: header, menu mobile aperto e footer nell'ordine giusto, focus sempre visibile e mai
  coperto; un logo con link si apre con Invio; la pagina «Footer e social» e i campi immagine si usano senza mouse
- [x] **VoiceOver in Safari**, italiano e inglese, controllando ciò che legge davvero:
  - header e menu mobile: «Seguici su» e i sei social con il loro nome («X», non «Twitter»); simboli non letti
  - footer: un logo con link letto una volta sola, come link, con il nome e l'avviso della nuova finestra; uno senza link
    letto come immagine
  - pannello: etichetta e testo guida di ogni campo, esito del salvataggio, errore, cambio dell'immagine
- [x] **Lighthouse e axe** su home italiana e inglese, desktop e mobile: accessibilità non sotto quella misurata su `develop`
  prima del ticket
- [x] **Zoom** al 200% e 320px di larghezza: niente scorrimento orizzontale in header e footer
- [x] Correggi ciò che emerge nelle parti toccate e ripeti la prova. Un problema fuori da queste parti va in `notes.md`,
  «Follow-up»

### Task 6: prova d'insieme e documentazione

> ⚠️ Apply provato con l'esportazione del sito locale: vedi [notes.md](notes.md), «Divergenze dal piano», Task 6.

Requisiti: [R5](overview.md#r5), [R7](overview.md#r7)

- [x] In locale: cambia WhatsApp e il link di un logo, lancia `bin/wordpress-config.sh applica --conferma`, controlla che
  restino e che `esporta` non li scriva in `config/`; poi rimetti i valori di partenza e controlla `git diff config/`
- [x] Rilancia tutti i test del child; un fallimento si confronta con lo stesso test su `develop`
- [x] Aggiorna la regola sui social del `CLAUDE.md`, `docs/knowledge/8757-…` (pagina nuova, icone, valori solo nel database,
  come tornare indietro) e `docs/knowledge/9005-…` (campi immagine)
- [x] Review di un agente senza contesto sul diff; correggi e ripeti finché non restano bloccanti
- [x] Ferma e pulisci ciò che è servito alle prove, poi passa al dev per il primo commit

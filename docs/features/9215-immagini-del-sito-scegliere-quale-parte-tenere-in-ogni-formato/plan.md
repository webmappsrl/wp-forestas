> Ticket: oc:9215
> Stato: seguito, con divergenze in tutti e 6 i task annotate in notes.md · approvato il 2026-12-23

# Immagini del sito, parte da tenere: piano di wp-forestas

> **Per chi esegue:** superpowers:executing-plans, un task alla volta. Nessun `git add`, `git commit` o `git push` durante
> l'esecuzione: il primo commit lo fa il dev. `overview.md` non si tocca: le modifiche ai requisiti vanno in `notes.md`.

**Goal:** dalla libreria dei media la redazione vede come una foto esce in ogni formato del sito e sceglie quale parte tenere.

**Architecture:** la scelta è un solo meta sulla foto originale: un punto in percentuale con l'ingrandimento, comune, più le
correzioni per formato. Una funzione del child stampa ogni foto con lo `style` in linea che ne deriva, quindi le foto del
catasto non sono toccate. La finestra è un `<dialog>` del child, che legge e salva da una rotta REST.

**Tech Stack:** WordPress 7.1, PHP 8.3, JavaScript senza build né librerie, CSS; `node --test` con Node 22; Playwright.

**Spec:** [overview.md](overview.md). Il campo `framing` delle card della ricerca è nel piano di `wp-package`, stessa cartella:
va fatto per primo, perché qui si usa la sua `wmwp_image_framing_style( mixed $framing ): string`.

## Global Constraints

- Tutto in `themes/forestas-child`. Identificatori in inglese; commenti e documenti in italiano, senza nomi di persone né
  dati personali. Testi a schermo in italiano e inglese con `forestas_testo()`.
- `x` e `y` da 0 a 100 con un decimale, `zoom` da 1 a 4 a passi di 0,1. Il punto al `x`% della foto sta al `x`% del
  riquadro: così resta dentro a ogni larghezza.
- Test PHP: `docker exec -u www-data wordpress-forestas wp eval-file wp-content/themes/forestas-child/tests/<file>`; blocco
  iniziale copiato da `tests/footer-admin.php`; ogni test rimette a posto ciò che cambia, anche su errore.
- `Version` di `style.css` da 1.21.90 a 1.21.91; nel browser si controlla il `?ver=` servito.

## Review Focus

- Frecce della tastiera dentro la finestra: nella griglia dei media WordPress le usa per passare alla foto dopo. Devono
  muovere solo i nostri cursori (Task 5).
- Doppio Esc veloce con modifiche non salvate: Chrome può chiudere un `<dialog>` senza avvisare. La scelta non si perde
  (Task 5).
- Stessa foto in italiano e in inglese, scelta fatta dalla copia inglese, poi foto italiana salvata dai dettagli: la scelta
  resta (Task 1 e 3).
- Foto più piccola del riquadro, senza ingrandimento: nessun avviso «sgranata», che comparirebbe su due foto su tre (Task 4).
- Foto cancellata dalla libreria ma ancora indicata in una slide o in un riquadro: la pagina esce come oggi (Task 2).

### Task 1: formati, lettura e salvataggio della scelta

⚠️ Il codice finale differisce da questo task: vedi [notes.md](notes.md#task-1).

Requisiti: [R5](overview.md#r5), [R7](overview.md#r7), [R11](overview.md#r11), [R12](overview.md#r12)

**File:** crea `inc/image-framing.php` e `tests/image-framing.php`; modifica `functions.php`, `wpml-config.xml` (il meta con
`action="ignore"`).

**Interfacce prodotte:**
- `const FORESTAS_META_FRAMING = '_forestas_image_framing'`: `[ 'common' => [ 'x', 'y', 'zoom' ], 'formats' => [ key => [ 'x', 'y', 'zoom' ] ] ]`
- `forestas_framing_formats(): array`: chiave → `label`, `shapes`; ogni forma ha `label`, `width`, `height`, `covers`
- `forestas_framing_original_id( int $id ): int`
- `forestas_framing_sanitize( mixed $value ): ?array`: null se non valido
- `forestas_framing_get( int $id ): array` e `forestas_framing_save( int $id, array $framing ): void`
- `forestas_framing( int $id, string $format ): ?array`: la correzione del formato, se no la scelta comune, se no null
- `forestas_framed_image( int $id, string $format, string $size, array $attr = [] ): string`

Formati e forme, dalle misure sul sito. `covers` sono le zone coperte dal testo: sinistra, alto, larghezza, altezza in %.

| Chiave | Forma | Misure | `covers` |
|---|---|---|---|
| `card` | normale | 309 × 206 | |
| | in evidenza | 640 × 570 | `0,59,100,41` |
| | piccola, su telefono | 114 × 180 | |
| `hero` | computer | 1920 × 600 | `0,26,100,74` |
| | telefono | 390 × 429 | `0,0,100,100` |
| `slide` | computer | 1920 × 648 | `0,51,100,49` |
| | telefono | 390 × 490 | `0,36,100,64` |
| `band` | Mappa interattiva | 1294 × 432 | `69,11,28,73` |
| | Catasto per attività e Catalogo | 1294 × 256 | `4,22,85,37` e `2,86,96,14` |
| `gallery` | miniatura | 300 × 300 | |

- [x] Scrivi `tests/image-framing.php`, su una foto di prova creata dal test e la sua copia inglese:
  - senza meta `forestas_framing( $id, 'card' )` è null e `forestas_framed_image()` è uguale, carattere per carattere, a
    `wp_get_attachment_image()` con gli stessi argomenti
  - con comune `30, 10, 1` e correzione `slide` `50, 0, 1.5`: `card` dà la comune, `slide` la correzione
  - salvata dalla copia inglese, si legge uguale dalle due; il meta sta solo sull'originale; dopo `wp_update_post()`
    dell'originale è ancora lì
  - comune `50, 50, 1` senza correzioni: il meta si cancella; una correzione uguale alla comune invece si tiene
  - `sanitize`: `x` 101, `zoom` 5, una stringa, un formato inesistente → null; `33.333` → `33.3`
  - con `zoom` 1.5 l'immagine non ha `srcset` e usa `full` (`large` se la misura chiesta è `medium`)
  - id di una foto cancellata → stringa vuota
- [x] Lancialo: fallisce, le funzioni non esistono. Scrivi `inc/image-framing.php` e rilancialo: `PASS`.
- [x] Rilancialo con `--skip-plugins=wp-package`: nessun errore, foto senza `style`. È lo stato del sito nei minuti fra child
  nuovo e plugin vecchio.

### Task 2: la scelta applicata al sito

⚠️ Il codice finale differisce da questo task: vedi [notes.md](notes.md#task-2).

Requisiti: [R4](overview.md#r4), [R6](overview.md#r6), [R7](overview.md#r7), [R10](overview.md#r10), [R11](overview.md#r11)

**File:** modifica `inc/contenuti.php:164`, `inc/pagine-statiche.php:288` e `:445`, `taxonomy-tipologia_da_sapere.php:19`,
`inc/home.php:394`, `:728`, `:781`, `:873`, `inc/search.php:230`, `style.css`, `assets/css/home.css`,
`assets/css/home-slider.css`, `tests/home.php:415` e `:625`.

**Interfacce:** usa `forestas_framed_image()` e `forestas_framing()`. Produce
`forestas_home_band_image( string $key, string $file ): string`, che prende il posto di `forestas_home_image_url()`: la foto
della libreria con il formato `band`, se no l'immagine del tema.

- [x] Prima di toccare il codice salva le schermate di partenza, a 1920 e 390px: home, News, «Da sapere», una tipologia,
  Eventi, un articolo con galleria, la ricerca con un testo, l'elenco dei sentieri, un'area, un ente.
- [x] Card, testate, slide e galleria passano da `forestas_framed_image()`. La card tiene la classe `wp-post-image`.
- [x] Mappa: `.forestas-home-map__image` diventa un contenitore con bordo, angoli e `overflow: hidden`, con l'`<img>` dentro.
  Catasto e Catalogo: la foto non è più `background-image` ma un `<img alt="" loading="lazy">` in
  `.forestas-home-cc__photo`, sotto il velo (`z-index: -2`).
- [x] `overflow: hidden` anche su `.forestas-galleria a` e `.sase-hero--slide .sase-hero__image`.
- [x] `forestas_search_card()` aggiunge `image.framing` con il formato `card`, solo se c'è una scelta.
- [x] Aggiorna `tests/home.php` al markup nuovo e aggiungi: foto con scelta in una slide, in un riquadro e in una card della
  ricerca → `style` giusto; card dei sentieri dentro i riquadri → nessuno `style`. Rilancia tutti i test del child: `PASS`.
- [x] Rifai le schermate: uguali a quelle di partenza. Poi metti una scelta `30, 0, 1.5` a una foto e controlla in Chromium
  e WebKit, a 1920, 768 e 390px, che il punto stia dentro il riquadro in ogni formato, che il passaggio del mouse sulla card
  non tolga l'ingrandimento e che la pagina inglese mostri la stessa parte.

### Task 3: rotta, uso della foto e permessi

⚠️ Il codice finale differisce da questo task: vedi [notes.md](notes.md#task-3).

Requisiti: [R1](overview.md#r1), [R8](overview.md#r8), [R9](overview.md#r9), [R11](overview.md#r11)

**File:** crea `inc/image-framing-admin.php` e `tests/image-framing-admin.php`; modifica `functions.php`.

**Interfacce prodotte:**
- `forestas_framing_usage( int $id ): array{ places: int, formats: list<string> }`
- `GET` e `POST forestas/v1/image-framing/<id>` → `{ image: { src, width, height }, framing, usage }`; il `POST` riceve
  `{ framing }`. 403 senza `edit_post` sulla foto e sul suo originale, 404 se non è un'immagine, 400 se non è valida.

- [x] Scrivi `tests/image-framing-admin.php`:
  - una foto in evidenza in una news e nella sua traduzione, e nella galleria di una pagina in bozza: `places` 2, `formats`
    `card, hero, gallery`
  - slide → `slide`; foto di una tipologia → `hero`; `map_image` della home → `band`; pagina con testata «titolo» → niente
    `hero`; revisione e cestino non contano; foto non usata → 0 e lista vuota
  - anonimo e utente senza permessi: 403 in lettura e in scrittura, e il meta non cambia; editor: 200
  - PDF → 404; `framing` non valido → 400 e il meta non cambia
- [x] Scrivi la rotta e l'uso. L'uso si legge con `$wpdb`, senza il filtro per lingua di WPML, su originale e copie, contando
  una volta sola un contenuto e la sua traduzione. Rilancia: `PASS`.

### Task 4: calcolo delle anteprime

⚠️ Il codice finale differisce da questo task: vedi [notes.md](notes.md#task-4).

Requisiti: [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4)

**File:** crea `assets/js/image-framing-geometry.js` e `tests/js/image-framing-geometry.test.js`.

**Interfacce prodotte** (`window.forestasFramingGeometry`, anche `module.exports`):
- `region(image, shape, framing) → { left, top, width, height }`: la parte che resta, in % della foto
- `isBlurred(image, shape, framing) → boolean`

```js
// Come object-fit: cover con object-position e scale
const scale = Math.max( shape.width / image.width, shape.height / image.height ) * framing.zoom;
const width = shape.width / ( image.width * scale ), height = shape.height / ( image.height * scale );
// left = x * ( 1 - width ), top = y * ( 1 - height ); sgranata: zoom > 1 e scale > 1
```

- [x] Scrivi il test: foto 3000×2000 in 1920×600 con `50, 0, 1` → `0, 0, 100, 46.9`; in 300×300 con `100, 50, 1` →
  `33.3, 0, 66.7, 100`; in 1920×600 con `30, 50, 2` → `15, 38.3, 50, 23.4`; il punto è sempre dentro la parte che resta, per
  ogni forma del Task 1 e `x`, `y` in 0, 50, 100; foto 1000×700 in 1920×600 → sgranata con zoom 1.2, non con zoom 1.
- [x] Lancialo con Node 22: fallisce. Scrivi il file e rilancialo: passa.

### Task 5: pulsante e finestra

⚠️ Il codice finale differisce da questo task: vedi [notes.md](notes.md#task-5).

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4), [R5](overview.md#r5),
[R8](overview.md#r8), [R9](overview.md#r9), [R13](overview.md#r13), [R14](overview.md#r14), [R15](overview.md#r15)

**File:** crea `assets/js/image-framing.js` e `assets/css/image-framing.css`; modifica `inc/image-framing-admin.php`.

**Decisioni:**
- Il pulsante «Scegli la parte da tenere» entra con `attachment_fields_to_edit` (`input` `html`), solo su immagini e con
  `edit_post`. Script e stile si caricano con l'azione `wp_enqueue_media` e nella pagina della foto. Dati con `wp.apiFetch`.
- La finestra è un `<dialog>` aggiunto al `body` e aperto con `showModal()`: sta sopra la finestra dei media e tiene il focus.
  Ferma i `keydown`, così Esc e frecce non arrivano a WordPress.
- A sinistra la foto intera con il punto e tre cursori `<input type="range">`: «Orizzontale», «Verticale», «Ingrandimento»,
  con la posizione a parole (`aria-valuetext`: «30% da sinistra»). Clic e trascinamento sulla foto muovono i cursori.
- A destra una scelta fra «Tutti i formati» e i cinque formati, ognuno con le sue anteprime, «In uso» e «Corretto a parte».
  Con un formato scelto i cursori cambiano solo quello, sulla foto si vede un rettangolo per ogni sua forma e compare «Torna
  alla scelta comune».
- Le zone di `covers` si vedono come un velo scuro con righe finte di testo. Sotto 782px una colonna sola.
- In fondo «Annulla» e «Salva». Chiudendo con modifiche si apre la domanda «Chiudere senza salvare?», con «Continua a
  modificare» e «Chiudi senza salvare». Esc si gestisce nel `keydown`, non nell'evento `cancel`.
- Salvataggio riuscito: la finestra si chiude, il focus torna sul pulsante (cercato di nuovo, se WordPress l'ha ridisegnato)
  e accanto compare «Scelta salvata». Fallito: messaggio con `role="alert"`, finestra aperta, scelta intatta.
- Con più di un posto: «Questa foto è usata in 3 posti: la scelta vale per tutti».

- [x] Scrivi pulsante, finestra e stile.
- [x] Prova con Playwright, in Chromium e WebKit, da libreria a griglia, pagina della foto e «Imposta immagine in evidenza»:
  - clic sulla foto: si muovono tutte le anteprime, tranne quella con una correzione; ogni anteprima mostra la parte che si
    vede davvero sul sito per la stessa foto
  - correggi `slide`, torna alla scelta comune, salva, riapri: i valori sono quelli
  - frecce sui cursori: la foto aperta sotto non cambia; Esc una e due volte con modifiche: la domanda, e la finestra dei
    media resta aperta
  - rotta che risponde 500 e sessione scaduta: messaggio, scelta intatta
  - pannello in inglese: testi in inglese

### Task 6: accessibilità e chiusura

⚠️ Il codice finale differisce da questo task: vedi [notes.md](notes.md#task-6).

Requisiti: [R14](overview.md#r14)

**File:** quelli del Task 5; `style.css` (`Version`).

- [x] axe sulla finestra aperta: nessuna violazione WCAG 2.2 AA. Contrasto di testi, bordi e focus misurato; pulsanti e
  cursori di almeno 24px; finestra a 320px e con lo zoom al 200% senza scorrimento orizzontale.
- [x] Percorso completo solo da tastiera, poi con VoiceOver in Safari: apertura, scelta del formato, tre cursori, salvataggio,
  ritorno al pulsante. Si corregge ciò che non va.
- [x] Tutti i test di child e plugin: `PASS`.
- [ ] Dopo il merge della PR di `wp-package`: `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh:20` con l'hash letto da
  `git rev-parse`, nella PR di questo repo.

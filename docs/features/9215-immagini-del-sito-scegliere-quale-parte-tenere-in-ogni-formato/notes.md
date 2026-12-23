> Ticket: oc:9215
> Overview approvata il 2026-12-23 · impronta `20665d24315d79c934047131765b0606d89e4b19`

# Notes — Immagini del sito: scegliere quale parte tenere in ogni formato

## Modifiche ai requisiti

### 2026-12-23 — il pulsante è il primo campo, sopra il testo alternativo
- **Requisito:** [R1](overview.md#r1)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** la parte da tenere è la prima cosa da guardare di una foto; in fondo ai campi, sotto autore e credits, il
  pulsante non si vedeva senza scorrere.
- **Scartato:** lasciarlo in fondo, dove WordPress mette i campi aggiunti da temi e plugin.
- **Testo nuovo:**
  > Nei dettagli di una foto della libreria dei media c'è il pulsante «Scegli la parte da tenere», come primo campo, sopra il
  > testo alternativo. Compare solo sulle immagini e solo a chi può modificarle; chi non può non riesce nemmeno a salvare.

### 2026-12-23 — ordine dei campi della foto, senza didascalia e descrizione
- **Requisito:** [R16](overview.md#r16)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** didascalia e descrizione non si vedono da nessuna parte del sito, e la redazione le compilava per niente; i campi
  che si vedono stavano in fondo, dopo di loro.
- **Scartato:** nascondere anche «Categorie media»: sul sito non si vede, ma la redazione la usa per ritrovare le foto nella
  libreria. Resta in fondo.
- **Testo nuovo:**
  > Nei dettagli di una foto i campi sono in quest'ordine: taglio sul sito, titolo, autore, credits, testo alternativo, URL del
  > file. Didascalia e descrizione non si vedono, per nessun file della libreria; quello che c'è già scritto non si cancella.
  > Nella pagina della foto il titolo e l'URL restano dove li mette WordPress, in cima e nel riquadro «Salva».

### 2026-12-23 — il pulsante si chiama «Scegli la parte da vedere»
- **Requisito:** [R1](overview.md#r1)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** «da vedere» dice cosa cambia sul sito; «da tenere» fa pensare che il resto della foto venga tolto dal file.
- **Testo nuovo:**
  > Nei dettagli di una foto della libreria dei media c'è il pulsante «Scegli la parte da vedere», come primo campo, sopra il
  > titolo e il testo alternativo. Compare solo sulle immagini e solo a chi può modificarle; chi non può non riesce nemmeno a
  > salvare.

## Divergenze dal piano, task per task

<a id="task-1"></a>
### Task 1

- **Ogni foto ingrandita usa il file intero**, anche nella galleria, dove il piano diceva la misura `large`: con molto
  ingrandimento quella non basta, e la finestra, che fa i conti sul file intero, non avvisava.

<a id="task-2"></a>
### Task 2

- **`overflow: clip`, non `hidden`**, in ogni riquadro con una foto che si può ingrandire (`hidden` resta come ripiego per
  Safari prima del 16). Con `hidden` il riquadro scorre dentro quando il browser porta la foto in vista: nella card in
  evidenza il punto scelto si spostava in alto. Con `clip` è al suo posto in 72 controlli su 72 (Chromium e WebKit, 1920,
  768 e 390px).
- **`tests/image-framing-site.php`** prova la scelta in tutti i punti del sito, con un valore diverso per formato, invece
  dei casi sparsi in `tests/home.php`.
- **Schermate uguali, non identiche.** Mappa, Catasto e Catalogo passano da sfondo a immagine e il browser ridisegna i pixel
  in modo un po' diverso (circa 3.000 pixel nella home a 1920px, taglio uguale). Lo stesso nella prima card di News con
  `clip`.
- `/enti/` in locale risponde 503 per l'ambiente: gli enti non hanno una schermata di confronto.

<a id="task-3"></a>
### Task 3

- **Un anonimo riceve 401**, non 403: è la risposta normale delle rotte di WordPress a chi non ha fatto l'accesso.
- **Una pagina conta solo dove la sua foto si vede davvero:** come «Card» se esce nei risultati della ricerca (stessa regola,
  `FORESTAS_SEARCH_META_QUERY`), come «Testata» se il suo template la stampa (`forestas_page_has_header()`). La pagina della
  ricerca, per esempio, ha una foto in evidenza ma non la mostra: non conta.
- **Ogni riquadro della home conta come un posto**, anche se i tre stanno nella stessa pagina.

<a id="task-4"></a>
### Task 4

- **Il test è un `.test.cjs`** ed esegue a mano il file da provare: dentro `forestas` c'è un `package.json` con
  `type: module`, e Node leggerebbe ogni `.js` come modulo ES. Si lancia con
  `node --test themes/forestas-child/tests/js/*.test.cjs`.
- In più c'è `style(framing)`, lo stile delle anteprime: lo stesso che il plugin scrive sul sito.

<a id="task-5"></a>
### Task 5

- **I campi della foto li ordina uno script a parte** (`assets/js/photo-details.js`, PHP in `inc/photo-details-admin.php`), che
  aggiunge anche il pulsante. `attachment_fields_to_edit` mette ogni campo in fondo, e WordPress non ha un filtro per l'ordine.
  Nelle finestre dei media lo script lavora ogni volta che `wp.media.view.Attachment.Details` ridisegna i dettagli.
- **Nella finestra dei media Autore e Credits si salvano come il titolo** (`save-attachment`), non più come campi di
  `attachment_fields_to_edit`. Scartato: spostare le righe di quei campi. Fuori dal loro modulo si salverebbero senza la
  categoria media, e Impreza (`us_save_attachment_compat()`) in quel caso la toglie alla foto.
- **La lingua della finestra è quella dell'utente** (`forestas_framing_text()`), come la finestra dei media in cui si apre.
  Gli altri riquadri del child seguono la lingua dei contenuti scelta con WPML: chi lavora in italiano su una news inglese
  avrebbe trovato la finestra in inglese.
- **Il tratto dei rettangoli è spiegato in una legenda sotto la foto**, non dentro i rettangoli: con molto ingrandimento le
  scritte coprivano il punto.
- **L'avviso «sgranata» è uno solo**, con i nomi dei formati, sopra i pulsanti: sotto i cursori, su uno schermo di un portatile,
  non si vedeva senza scorrere.
- **Le due colonne scorrono ognuna per conto suo.** Con la foto ferma (`position: sticky`) e una finestra bassa, il cursore
  raggiunto con Tab finiva sotto i pulsanti.
- **Durante il salvataggio foto e cursori sono fermi** (`inert`): una modifica fatta in quel momento non sarebbe stata salvata,
  e la finestra si sarebbe chiusa lo stesso.

<a id="task-6"></a>
### Task 6

- **Finestra:** 156 controlli su 156 in Chromium e WebKit, dalla libreria, dalla pagina della foto e da «Imposta immagine in
  evidenza», con l'account di un redattore. Comprendono errore 500 e sessione scaduta davvero, con nuovo accesso e salvataggio.
- **axe** (WCAG 2.2 AA e buone pratiche): nessuna violazione con finestra aperta, formato scelto, avviso e domanda di
  chiusura. Nessuno scorrimento orizzontale a 1440, 720 (zoom al 200%), 390 e 320px, anche con
  finestre alte 600 e 713px; pulsanti e cursori di almeno 24px.
  Corretto il focus dei pulsanti, che prendeva quello più sottile di WordPress.
- **VoiceOver in Safari** su una pagina di prova con gli stessi script, stile e testi, per non usare un accesso al pannello
  in Safari: apertura, uso della foto, posizione dei cursori a parole, formati con «In uso», scelta di un formato, errore e
  salvataggio. Corretto «Scelta salvata», che non veniva detto: ora passa da `wp.a11y.speak()`. Il cursore è stato mosso con
  i comandi di VoiceOver; i tasti sono provati con Playwright.
- `WP_PACKAGE_REF` si aggiorna dopo il merge della PR di `wp-package`.

## Bug trovati

- 2026-12-23 — **Due test del child fallivano già su `develop`:** `tests/home.php` («etichetta col nome del tipo di percorso
  dello shard») e `tests/editor-save-other-post.php` («pubblicati tutti e due nello stesso invio»). Verificato lanciando il
  child di `develop` sullo stesso sito locale. Non corretti qui.

## Decisioni

- 2026-12-23 — **Un punto comune più le correzioni, non un rettangolo per formato.** Nella copia del database Drupal su UAT la
  stessa foto aveva la testata e la slide alla stessa altezza, o quasi, in 995 casi su 1.093, e la testata e la card in 584 su
  795: la redazione rifaceva quasi sempre la stessa scelta, ma non sempre.
- 2026-12-23 — **Codice nostro, non un plugin.** Schede lette su wordpress.org: Media Focus Point e Yinga Focus hanno un punto
  solo per tutti i formati, Crop Thumbnails un rettangolo per ogni formato.
- 2026-12-23 — **Niente ritagli da Drupal.** Delle 319 foto della produzione arrivate da Drupal, 80 ne avevano almeno uno (37 in
  evidenza, 2 nelle slide). Scartato riportarli con un comando: la redazione rimette i punti dove servono.
- 2026-12-23 — **La conoscenza è scritta prima del primo commit**, invece che dopo, così si rivede insieme al codice.

## Follow-up

- 2026-12-23 — **Card con il file intero.** Impreza toglie la misura `medium_large`, che le card chiedono: WordPress ripiega
  sul file intero e la scelta del file più leggero resta al solo `srcset`. Da verificare quanto pesa sulle prestazioni.
- 2026-12-23 — **Sincronizzazione accesa su dev e UAT.** Lì i contenuti nati su Drupal tornano indietro ogni giorno. La parte
  da tenere non è toccata, ma una foto cambiata a mano in un contenuto sì.
- 2026-12-23 — **Autore e credits mancano sulle pagine inglesi.** WPML crea una copia inglese di ogni foto e non vi porta
  autore e credits: se la pagina inglese usa la copia, «Credits foto» non compare. Succedeva già prima di questo ticket; in
  produzione oggi capita su una pagina sola (`/en/app/`), ma può capitare a ogni contenuto nuovo tradotto. La parte da vedere non ha
  il problema: si legge sempre dalla foto originale.

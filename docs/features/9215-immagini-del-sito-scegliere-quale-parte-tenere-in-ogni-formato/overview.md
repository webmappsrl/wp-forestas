> Ticket: oc:9215
> Stato: chiusa il 2026-12-23 · approvata il 2026-12-23

# Immagini del sito: scegliere quale parte tenere in ogni formato

## Cosa cambia

Aprendo una foto nella libreria dei media, la redazione trova un pulsante che mostra come la foto esce in ogni formato in
cui il sito la taglia. Con un clic sulla parte importante, per esempio la cima di un monte, tutti i formati si spostano
insieme; se uno non va bene, si corregge solo quello. Come su Drupal si può anche ingrandire. Il file originale non cambia:
cambia la parte che si vede, ovunque la foto è usata, sul sito italiano e su quello inglese.

## Perché

Nella call di formazione del 21/12/2026 il referente della redazione ha mostrato le slide della home e i riquadri
panoramici con le cime dei monti tagliate, e l'ha indicata come priorità importante: molte foto hanno il profilo dei monti
proprio in alto. Ha chiesto di vedere l'anteprima degli utilizzi e di poter dire, caso per caso, da dove partire.

Su Drupal la redazione sceglieva un rettangolo per ogni formato, e lo faceva davvero. Nella copia del database ci sono
3.582 ritagli fra testata, slide e card: circa tre su quattro sono spostati dal centro, più spesso verso l'alto, e 46
ingrandiscono la foto. La redazione deve ritrovare almeno quello che faceva lì: spostare e ingrandire, formato per formato.
Un punto con l'ingrandimento fa tutte e due le cose, e in più funziona sul telefono, dove Drupal tagliava di nuovo al
centro, e con un clic solo sistema tutti i formati insieme.

## Punto di partenza

- **Il taglio lo fa solo il CSS**, sempre al centro (`object-fit: cover`, `background-size: cover`). Il child non ha
  misure proprie né un punto da tenere.
- **Nessuna funzione comune:** ogni file del child stampa le foto per conto suo.

| Formato | Dove | Chi lo stampa |
|---|---|---|
| Card | elenchi, ultimi contenuti della home | `forestas_card()` in `inc/contenuti.php` |
| Card | risultati della ricerca | `forestas_search_card()` in `inc/search.php`; la disegna `wp-package` |
| Testata | news, eventi, «Da sapere», pagine | `inc/pagine-statiche.php`, `taxonomy-tipologia_da_sapere.php` |
| Slide | home | `inc/home.php` |
| Riquadro panoramico | Mappa interattiva, Catasto per attività, Catalogo | `inc/home.php` |
| Galleria | miniature quadrate in fondo ai contenuti | `forestas_galleria()` in `inc/pagine-statiche.php` |

- **La forma cambia con lo schermo:** su un computer da 1920px la slide perde sopra e sotto circa metà della foto, su un
  telefono ne perde metà ai lati (misura sulle 182 foto in evidenza del sito locale).
- **Lo stesso formato ha più forme.** Misure sul sito locale, larghezza per altezza:

| Formato | Su computer (1920px) | Su telefono (390px) |
|---|---|---|
| Card normale | 309 × 206 | 351 × 234 |
| Card in evidenza (News, «Da sapere») | 640 × 570 | 351 × 267 |
| Card piccola accanto a quella in evidenza | 207 × 180 | 114 × 180 |
| Testata | 1920 × 600 | 390 × 429, cresce con il testo |
| Slide | 1920 × 648 | 390 × 490 |
| Mappa interattiva | 1294 × 432 | 351 × 228 |
| Catasto per attività e Catalogo | 1294 × 256 | 351 × 308 |

- **Stesse regole CSS per le foto del catasto:** card e testate mostrano anche foto di percorsi, punti di interesse, aree
  ed enti, che non sono nella libreria.
- **Copie per lingua:** WPML può creare una copia della foto per l'inglese, con lo stesso file. In locale tre slide inglesi
  usano la copia.
- **Riquadri della home:** in produzione mostrano ancora le immagini del tema, che non sono nella libreria. Si possono
  sostituire dal pannello con una foto della libreria (oc:9213).
- **Uso in produzione** (23/12/2026): 314 foto, di cui 171 in card e testata, 129 solo in galleria, 4 nelle slide; 22 sono
  in più di un contenuto.

## Requisiti

- <a id="r1"></a>**R1** — Nei dettagli di una foto della libreria dei media c'è il pulsante «Scegli la parte da vedere», come primo campo, sopra il
  titolo e il testo alternativo. Compare solo sulle immagini e solo a chi può modificarle; chi non può non riesce nemmeno a
  salvare.
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `editor: pulsante sulla foto e sulla copia inglese`
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `nessun pulsante a chi non può modificare la foto`
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `nessun pulsante su un PDF`
- <a id="r2"></a>**R2** — Il pulsante apre una finestra con la foto intera e l'anteprima di cinque formati, ognuno in tutte le
  forme che ha sul sito, con le stesse proporzioni: card (normale, in evidenza, stretta), testata e slide della home
  (computer e telefono), riquadri panoramici della home (Mappa interattiva; Catasto e Catalogo), galleria. Un formato ha
  una scelta sola, che vale per tutte le sue forme.
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `zona coperta fuori dal riquadro`
  - Verifica: a mano — agente, 2026-12-23: finestra aperta dai tre posti in Chromium e WebKit, cinque formati con tutte le loro forme
- <a id="r3"></a>**R3** — La redazione mette sulla foto un punto comune, con un clic o trascinandolo, e tutti i formati
  senza una correzione propria si aggiornano subito nelle anteprime. Sulla foto intera si vede anche quale parte resta nel
  formato che si sta guardando, come con il rettangolo di Drupal.
  - Verifica: [image-framing-geometry.test.cjs](../../../themes/forestas-child/tests/js/image-framing-geometry.test.cjs) › `region: riquadro largo, si perde sopra e sotto`
  - Verifica: a mano — agente, 2026-12-23: punto messo con un clic e trascinato, anteprime aggiornate subito, in Chromium e WebKit
- <a id="r4"></a>**R4** — Come su Drupal la foto si può ingrandire, per tenerne solo una parte. Se è l'ingrandimento a farla
  vedere sgranata in un formato, la finestra avvisa, ma lascia scegliere. Il sito carica una foto abbastanza grande per
  l'ingrandimento scelto.
  - Verifica: [image-framing-geometry.test.cjs](../../../themes/forestas-child/tests/js/image-framing-geometry.test.cjs) › `isBlurred: solo se è l\'ingrandimento a far mancare i pixel`
  - Verifica: [image-framing-site.php](../../../themes/forestas-child/tests/image-framing-site.php) › `ingrandita: atteso il file intero`
- <a id="r5"></a>**R5** — Punto e ingrandimento di ogni formato si possono correggere da soli, senza muovere gli altri, e si
  possono riportare alla scelta comune. Si vede quali formati hanno una correzione propria.
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `formato corretto al centro: deve restare al centro`
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `slide: attesa la sua correzione`
  - Verifica: a mano — agente, 2026-12-23: testata corretta da sola e riportata alla scelta comune dalla finestra
- <a id="r6"></a>**R6** — Il punto scelto resta sempre dentro il riquadro, in ogni forma e a qualunque larghezza dello
  schermo. Il titolo e il testo del sito possono coprirlo: lo fa vedere [R13](#r13).
  - Verifica: [image-framing-geometry.test.cjs](../../../themes/forestas-child/tests/js/image-framing-geometry.test.cjs) › `region: il punto scelto sta sempre nella parte che resta, dentro la foto`
  - Verifica: a mano — agente, 2026-12-23: punto scelto al suo posto in 72 controlli su 72, Chromium e WebKit a 1920, 768 e 390px
- <a id="r7"></a>**R7** — Una foto senza una scelta si vede al centro e non ingrandita, come prima: al rilascio il sito non
  cambia aspetto.
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `senza scelta: immagine $size diversa da wp_get_attachment_image()`
  - Verifica: [image-framing-site.php](../../../themes/forestas-child/tests/image-framing-site.php) › `senza scelta non deve avere uno stile`
- <a id="r8"></a>**R8** — La finestra segna con «In uso» i formati in cui la foto è usata e dice in quanti posti si trova; se
  sono più di uno, avvisa che la scelta vale per tutti. Contano news, eventi, «Da sapere», pagine e slide, anche in bozza o
  programmati, le tipologie dei «Da sapere» e i riquadri della home. Un contenuto e la sua traduzione contano come uno.
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `news più galleria di una pagina in bozza: attesi 2 posti, anche dalla copia inglese`
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `evento programmato`
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `riquadro della home`
- <a id="r9"></a>**R9** — Il sito cambia solo con «Salva». Chiudere con modifiche non salvate chiede conferma; se il
  salvataggio non riesce la finestra lo dice e tiene la scelta fatta.
  - Verifica: [image-framing-admin.php](../../../themes/forestas-child/tests/image-framing-admin.php) › `scelta non valida o mancante: 400, resta quella di prima`
  - Verifica: a mano — agente, 2026-12-23: chiusura con modifiche, errore 500 e sessione scaduta: la finestra chiede conferma, avvisa e tiene la scelta
- <a id="r10"></a>**R10** — La scelta vale in tutti i punti della tabella in «Punto di partenza», compresi i risultati della
  ricerca. Il file originale non cambia mai, e le foto del catasto si vedono come prima.
  - Verifica: [image-framing-site.php](../../../themes/forestas-child/tests/image-framing-site.php) › `atteso lo stile del formato $format una volta sola`
  - Verifica: [image-framing-site.php](../../../themes/forestas-child/tests/image-framing-site.php) › `la foto dello shard nella card non deve avere uno stile`
- <a id="r11"></a>**R11** — Le pagine inglesi usano la stessa scelta di quelle italiane, anche quando la foto ha una copia
  per lingua, e la scelta si può fare da una qualunque delle due.
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `scelta dalla copia inglese: non si legge dall\'originale`
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `dopo un salvataggio dell\'italiano la scelta non è più quella`
- <a id="r12"></a>**R12** — L'elenco dei formati sta in un posto solo del child, e una sola funzione dà la parte da tenere:
  un formato aggiunto lì compare nella finestra e si applica al sito.
  - Verifica: [image-framing.php](../../../themes/forestas-child/inc/image-framing.php) › `forestas_framing_formats`
  - Verifica: [image-framing.php](../../../themes/forestas-child/inc/image-framing.php) › `forestas_framed_image`
- <a id="r13"></a>**R13** — [UX] Dove il sito mette un titolo o un testo sopra la foto (testata, slide, card in evidenza,
  riquadri della home), l'anteprima mostra la zona coperta, così la redazione non mette il punto importante dove poi non si
  vede.
  - Verifica: [image-framing.php](../../../themes/forestas-child/tests/image-framing.php) › `zona coperta fuori dal riquadro`
  - Verifica: a mano — agente, 2026-12-23: zone coperte confrontate con le pagine del sito a 1920 e 390px
- <a id="r14"></a>**R14** — [UX] La finestra rispetta le WCAG 2.2 AA e si usa per intero da tastiera e con VoiceOver in
  Safari: punto e ingrandimento si cambiano anche senza trascinare, la posizione è detta a parole, il focus si vede, resta
  nella finestra e alla chiusura torna sul pulsante. Vale nei tre posti in cui si aprono i dettagli di una foto: la
  libreria, la pagina della foto e «Imposta immagine in evidenza».
  - Verifica: a mano — agente, 2026-12-23: axe senza violazioni WCAG 2.2 AA da 1440 a 320px, percorso da sola tastiera dai tre posti, VoiceOver in Safari su
    una pagina di prova con gli stessi script e testi
- <a id="r15"></a>**R15** — I testi della finestra sono in italiano e in inglese, secondo la lingua del pannello.
  - Verifica: a mano — agente, 2026-12-23: finestra in italiano e in inglese, secondo la lingua dell'utente
- <a id="r16"></a>**R16** — Nei dettagli di una foto i campi sono in quest'ordine: taglio sul sito, titolo, autore, credits, testo alternativo, URL del
  file. Didascalia e descrizione non si vedono, per nessun file della libreria; quello che c'è già scritto non si cancella.
  Nella pagina della foto il titolo e l'URL restano dove li mette WordPress, in cima e nel riquadro «Salva».
  - Verifica: [photo-details.php](../../../themes/forestas-child/tests/photo-details.php) › `autore svuotato, credits come prima`
  - Verifica: [photo-details.php](../../../themes/forestas-child/tests/photo-details.php) › `la categoria media resta`
  - Verifica: a mano — agente, 2026-12-23: ordine dei campi e salvataggio dai tre posti, in Chromium e WebKit

## Rischi

I rischi superati dal lavoro non sono più qui. Restano aperti, e stanno nella
[pagina di conoscenza](../../knowledge/9215-immagini-del-sito-scegliere-quale-parte-tenere-in-ogni-formato.md):

- **Foto modificata dopo la scelta:** con «Modifica immagine» di WordPress il punto resta alla stessa percentuale e va
  ricontrollato («Cosa non tocca»).
- **Le scelte stanno solo nel database di ogni sito:** quelle fatte su UAT non passano in produzione («Dato»).
- **L'anteprima è un esempio:** se cambia la forma di un riquadro del sito, le misure si aggiornano a mano («Test»).

Va detto nella risposta al cliente, sul ticket: al rilascio non cambia niente da solo, i ritagli di Drupal non tornano, e nei
riquadri della home si sceglie prima una foto dalla libreria.

## Out of scope

- Riportare nel sito i ritagli fatti su Drupal: la redazione mette i punti dove servono.
- Le foto che arrivano dal catasto (percorsi, punti di interesse, aree, enti), anche nelle card dentro i riquadri della
  home: si ritagliano in Nova.
- Una scelta diversa per computer e telefono, o per ogni forma di card.
- La risoluzione delle foto e le foto sgranate.
- L'editor «Modifica immagine» di WordPress, che resta com'è.

## Moduli toccati

- in `wp-forestas`, tema `themes/forestas-child`:
  - nuovi: `inc/image-framing.php`, `inc/image-framing-admin.php`, `inc/photo-details-admin.php`; `image-framing.css`,
    `photo-details.css`, `image-framing-geometry.js`, `image-framing.js` e `photo-details.js` in `assets/`; quattro test PHP e
    `tests/js/image-framing-geometry.test.cjs`;
  - modificati: `functions.php`, `inc/contenuti.php`, `inc/home.php`, `inc/page-template.php`, `inc/pagine-statiche.php`,
    `inc/pagine-statiche-admin.php`, `inc/search.php`, `taxonomy-tipologia_da_sapere.php`, `style.css`,
    `assets/css/home.css`, `assets/css/home-slider.css`, `wpml-config.xml`, `tests/home.php`;
- in `wp-forestas`: `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`), `CLAUDE.md`, tre pagine di `docs/knowledge/`;
- in `wp-package` (0.15.0): `includes/image-framing.php`, `includes/grid.php`, `assets/js/search.js`,
  `assets/js/search-logic.js`, `README.md`, `CHANGELOG.md`, i test.

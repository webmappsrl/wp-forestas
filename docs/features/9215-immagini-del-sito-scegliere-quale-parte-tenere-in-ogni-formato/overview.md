> Ticket: oc:9215
> Stato: approvata il 2026-12-23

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

- <a id="r1"></a>**R1** — Nei dettagli di una foto della libreria dei media c'è il pulsante «Scegli la parte da tenere».
  Compare solo sulle immagini e solo a chi può modificarle; chi non può non riesce nemmeno a salvare.
- <a id="r2"></a>**R2** — Il pulsante apre una finestra con la foto intera e l'anteprima di cinque formati, ognuno in tutte le
  forme che ha sul sito, con le stesse proporzioni: card (normale, in evidenza, stretta), testata e slide della home
  (computer e telefono), riquadri panoramici della home (Mappa interattiva; Catasto e Catalogo), galleria. Un formato ha
  una scelta sola, che vale per tutte le sue forme.
- <a id="r3"></a>**R3** — La redazione mette sulla foto un punto comune, con un clic o trascinandolo, e tutti i formati
  senza una correzione propria si aggiornano subito nelle anteprime. Sulla foto intera si vede anche quale parte resta nel
  formato che si sta guardando, come con il rettangolo di Drupal.
- <a id="r4"></a>**R4** — Come su Drupal la foto si può ingrandire, per tenerne solo una parte. Se è l'ingrandimento a farla
  vedere sgranata in un formato, la finestra avvisa, ma lascia scegliere. Il sito carica una foto abbastanza grande per
  l'ingrandimento scelto.
- <a id="r5"></a>**R5** — Punto e ingrandimento di ogni formato si possono correggere da soli, senza muovere gli altri, e si
  possono riportare alla scelta comune. Si vede quali formati hanno una correzione propria.
- <a id="r6"></a>**R6** — Il punto scelto resta sempre dentro il riquadro, in ogni forma e a qualunque larghezza dello
  schermo. Il titolo e il testo del sito possono coprirlo: lo fa vedere [R13](#r13).
- <a id="r7"></a>**R7** — Una foto senza una scelta si vede al centro e non ingrandita, come prima: al rilascio il sito non
  cambia aspetto.
- <a id="r8"></a>**R8** — La finestra segna con «In uso» i formati in cui la foto è usata e dice in quanti posti si trova; se
  sono più di uno, avvisa che la scelta vale per tutti. Contano news, eventi, «Da sapere», pagine e slide, anche in bozza o
  programmati, le tipologie dei «Da sapere» e i riquadri della home. Un contenuto e la sua traduzione contano come uno.
- <a id="r9"></a>**R9** — Il sito cambia solo con «Salva». Chiudere con modifiche non salvate chiede conferma; se il
  salvataggio non riesce la finestra lo dice e tiene la scelta fatta.
- <a id="r10"></a>**R10** — La scelta vale in tutti i punti della tabella in «Punto di partenza», compresi i risultati della
  ricerca. Il file originale non cambia mai, e le foto del catasto si vedono come prima.
- <a id="r11"></a>**R11** — Le pagine inglesi usano la stessa scelta di quelle italiane, anche quando la foto ha una copia
  per lingua, e la scelta si può fare da una qualunque delle due.
- <a id="r12"></a>**R12** — L'elenco dei formati sta in un posto solo del child, e una sola funzione dà la parte da tenere:
  un formato aggiunto lì compare nella finestra e si applica al sito.
- <a id="r13"></a>**R13** — [UX] Dove il sito mette un titolo o un testo sopra la foto (testata, slide, card in evidenza,
  riquadri della home), l'anteprima mostra la zona coperta, così la redazione non mette il punto importante dove poi non si
  vede.
- <a id="r14"></a>**R14** — [UX] La finestra rispetta le WCAG 2.2 AA e si usa per intero da tastiera e con VoiceOver in
  Safari: punto e ingrandimento si cambiano anche senza trascinare, la posizione è detta a parole, il focus si vede, resta
  nella finestra e alla chiusura torna sul pulsante. Vale nei tre posti in cui si aprono i dettagli di una foto: la
  libreria, la pagina della foto e «Imposta immagine in evidenza».
- <a id="r15"></a>**R15** — I testi della finestra sono in italiano e in inglese, secondo la lingua del pannello.

## Rischi

- **Serve una piccola modifica a `wp-package`.** Le card dei contenuti nella ricerca le riempie il plugin, che della foto
  accetta solo indirizzo e testo alternativo. Serve un campo facoltativo con la parte da tenere: chi non lo usa non vede
  differenze. I due arrivano nello stesso deploy, ma il child qualche minuto prima del plugin: in quel tempo la ricerca
  resta al centro, senza errori.
- **Foto modificata dopo la scelta.** Se la redazione ritaglia il file con «Modifica immagine» di WordPress, il punto resta
  alla stessa percentuale e può cadere su un'altra parte. Le anteprime mostrano sempre la foto attuale.
- **L'anteprima è un esempio, il sito può avere una forma un po' diversa.** Una testata con un titolo lungo è più alta di
  una con un titolo corto, e una finestra stretta cambia la forma della slide. L'anteprima ne mostra una tipica per
  computer e una per telefono: i bordi possono cambiare di poco, ma il punto scelto si vede sempre ([R6](#r6)).
- **La scelta fatta dalla copia inglese non si deve perdere.** WPML riscrive sull'inglese i campi copiati a ogni
  salvataggio dell'italiano. La scelta sta solo sulla foto originale, e WPML non la tocca.
- **La finestra si apre sopra un'altra finestra.** I dettagli della foto stanno spesso nella finestra dei media di
  WordPress: il tasto Esc deve chiudere solo quella sopra, e il pulsante può essere ridisegnato mentre la nostra è aperta.
- **Le scelte stanno solo nel database di ogni sito.** I punti messi in prova su UAT non passano in produzione.
- **Al rilascio non cambia niente da solo.** Slide e riquadri restano tagliati al centro finché la redazione non mette i
  punti, e nei riquadri della home deve prima scegliere una foto dalla libreria. Va detto nella risposta al cliente.
- **Le foto del catasto non si devono muovere.** Nel sito le foto della redazione e quelle del catasto usano lo stesso
  riquadro. La scelta si applica alla singola foto e non al riquadro, altrimenti si sposterebbero anche percorsi e punti di
  interesse.

## Out of scope

- Riportare nel sito i ritagli fatti su Drupal: la redazione mette i punti dove servono.
- Le foto che arrivano dal catasto (percorsi, punti di interesse, aree, enti), anche nelle card dentro i riquadri della
  home: si ritagliano in Nova.
- Una scelta diversa per computer e telefono, o per ogni forma di card.
- La risoluzione delle foto e le foto sgranate.
- L'editor «Modifica immagine» di WordPress, che resta com'è.

## Moduli toccati

Previsti:

- in `wp-forestas`, tema `themes/forestas-child`: un file per i formati e la parte da tenere, uno per il pulsante e il
  salvataggio, con il loro JavaScript e CSS; i punti della tabella in «Punto di partenza»; `style.css`,
  `assets/css/home.css`, `wpml-config.xml`; i test in `tests/`;
- in `wp-forestas`: `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh`, `CLAUDE.md`, `docs/knowledge/`;
- in `wp-package`: la foto della card in `includes/grid.php` e `assets/js/search.js`, `README.md`, i test.

> Ticket: oc:9201
> Stato: chiusa il 2026-12-22 · approvata il 2026-12-21

# Foto testata home troppo scura

## Cosa cambia

Lo slider in apertura della home mostra la foto piena. La parte scura resta solo in basso, in una fascia che copre
categoria, titolo, testo, pulsante e numeri delle slide e che salendo sfuma fino a sparire, come la testata delle
pagine di dettaglio dei percorsi. Perché il testo stia tutto in basso e lasci libera la foto, il testo della slide si
ferma a 150 caratteri, il titolo a 45, e titolo, tipologia e numeri delle slide diventano più piccoli. Le slide già
pubblicate, più lunghe, si vedono tagliate con «…»; nella dashboard l'editor della slide non salva più un testo nuovo
oltre i 150 caratteri né un titolo nuovo oltre i 45, titolo visualizzato e testo diventano obbligatori per pubblicare,
ogni campo della slide ha sotto un aiuto per la redazione, e nella lista delle slide la redazione cambia l'ordine della
home trascinando le righe o con «Sposta su» e «Sposta giù».
Nello stesso lavoro si toglie
l'unico errore di accessibilità che Lighthouse trova nella home: durante il cambio di slide la slide che esce è già
nascosta agli screen reader ma il suo pulsante si raggiunge ancora con Tab.

## Perché

Forestas, nel ticket del 18/12, trova la foto di apertura della home troppo scura e chiede il trattamento delle
pagine dei sentieri: scuro solo in basso, dietro il testo, e foto visibile sopra. Si offre anche di ridurre i testi
delle slide. Le scelte di dimensione (150 caratteri, titolo, tipologia e numeri più piccoli) le ha prese il dev il
21/12, provandole su un prototipo della home. L'errore di Lighthouse è quello che teneva l'accessibilità della home a
97 nell'analisi del 02/12.

Il velo che c'era prima era più scuro di Drupal per l'accessibilità (oc:9005). Allo scrum del 21/12 il team ha deciso che una
modifica che abbassa l'accessibilità si fa solo dopo averlo spiegato al cliente e avere il suo sì. Questa testata non
la abbassa: il testo resta sopra 4,5:1 su qualsiasi foto ([R4](#r4)) e la home perde l'unico errore di Lighthouse
([R5](#r5)).

## Punto di partenza

- Lo slider è quello di Drupal (`themes/forestas-child/inc/home.php`, `forestas_home_slider_html()`; CSS in
  `assets/css/home-slider.css`, oc:9005). Prima del ticket il velo copriva tutta la foto: `--hero-content-gradient` della
  `.forestas-home .sase-hero--slide` va dal nero al 70% in basso al 50% in alto, più scuro di Drupal per il contrasto
  della categoria su un cielo chiaro (oc:9005).
- Il testo della slide è il contenuto del post `slide` (da Drupal) passato da `the_content`, stampato per intero. Le 4
  slide pubblicate in locale hanno testi da 222 a 555 caratteri.
- La slide si modifica nella dashboard con l'editor classico (`block_editor` spento in `config/impreza.json`), con il
  riquadro «Slide» di `inc/slide-admin.php`; il testo non ha limiti.
- Titolo 40–55px da 768px in su (`.sase-hero__title` di Drupal), categoria 12–14px, numeri in cerchi di 40px.
- La testata del dettaglio dei percorsi (`assets/css/dettaglio.css`): `.wm-hero__scrim` con la fascia
  `rgba(26, 26, 26, .6)` che sale di 64px sfumando, titolo `.wm-hero__tit` a `clamp(22px, 2.6vw, 34px)`, occhiello
  `.wm-hero__occ` a 12px.
- Slick 1.8.1 (`assets/vendor/slick/`), con la dissolvenza di 600ms: all'inizio del cambio mette `aria-hidden="true"`
  sulla slide che esce, e toglie i suoi link dall'ordine del Tab solo a dissolvenza finita. Nella home di UAT del
  21/12 la violazione c'è in 46 controlli su 235 fatti ogni 50ms per 12 secondi di rotazione.

## Requisiti

- <a id="r1"></a>**R1** — Nella home, italiana e inglese, la foto della slide si vede senza velo sopra il testo: la
  parte scura è una fascia a tutta larghezza in basso, dietro categoria, titolo, testo, pulsante e numeri delle slide,
  del 60% di #1A1A1A dove c'è testo, che sale per 64px sfumando fino a trasparente, come `.wm-hero__scrim` del
  dettaglio dei percorsi. Il testo resta allineato alla colonna del sito, su ogni larghezza.
  - Verifica: a mano — agente, 2026-12-21: home italiana e inglese a 1512, 1024, 780 e 500px: foto piena sopra, testo e
    numeri sulla fascia, testo allineato alla colonna; sotto 768px la slide tiene l'altezza minima di Drupal perché
    sopra il testo resti la foto (notes.md, «Prove e accessibilità» e «Task 3»)
- <a id="r2"></a>**R2** — Il testo della slide nella home, italiana e inglese, mostra al massimo 150 caratteri, spazi compresi, tagliato
  sull'ultima parola intera e chiuso da «…»; un testo più corto resta intero. Grassetto e corsivo restano. Il testo
  salvato nella slide non cambia.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `testo corto: intero e uguale`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `slide delle alte vie come nel prototipo`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `taglio nel grassetto`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `lo slider stampa il testo tagliato`
  - Verifica: a mano — agente, 2026-12-21: le quattro slide italiane escono a 143, 148, 150 e 143 caratteri, le due
    inglesi a 149 e 143 (notes.md, «Prove e accessibilità»)
- <a id="r3"></a>**R3** — Il titolo della slide ha la grandezza del titolo della testata del dettaglio dei percorsi
  (`.wm-hero__tit`), la tipologia sopra il titolo (Sentieri, Itinerari, Da sapere…) quella dell'occhiello (12px), i
  numeri delle slide stanno in cerchi di 26px con cifre di 14px. Fra titolo e testo e fra testo e pulsante ci sono
  4px, come fra nome e provincia nella testata del dettaglio dei percorsi.
  - Verifica: a mano — agente, 2026-12-21: titolo 34px a 1512px e 22px a 500px come `.wm-hero__tit`, tipologia 12px,
    numeri 26×26px con cifre di 14px (notes.md, «Prove e accessibilità»)
  - Verifica: a mano — agente, 2026-12-22: 4px fra titolo e testo e fra testo e pulsante nelle quattro slide, focus
    del pulsante visibile (notes.md, «Prove e accessibilità»)
- <a id="r4"></a>**R4** — La home resta WCAG 2.2 AA: testo bianco sulla fascia almeno a 4,5:1 anche sulla foto più
  chiara (1.4.3), numeri delle slide almeno di 24px (2.5.8), focus visibile; provata con VoiceOver in Safari.
  - Verifica: a mano — agente, 2026-12-21: contrasto misurato sui pixel delle quattro foto, minimo 4,57:1 (4,57:1 su
    una foto bianca); numeri 26px; VoiceOver in Safari sulla home legge tipologia, titolo, testo tagliato, pulsante e
    «Slide 1 di 4» e salta le slide nascoste; nell'editor il rosso `#b32d2e` a 5,53:1 (notes.md, «Prove e
    accessibilità» e «Bug trovati»)
- <a id="r5"></a>**R5** — In nessun momento della rotazione un elemento nascosto agli screen reader resta
  raggiungibile con Tab: la regola di Lighthouse «`[aria-hidden="true"]` elements contain focusable descendents» passa
  anche durante il cambio di slide, e i link e il pulsante della slide visibile restano raggiungibili.
  - Verifica: a mano — agente, 2026-12-21: 240 controlli ogni 50ms in 12 secondi di rotazione, nessun elemento con
    `aria-hidden="true"` raggiungibile con Tab; Lighthouse 12.2.1 accessibilità 100 su mobile e desktop (notes.md,
    «Prove e accessibilità»)
- <a id="r6"></a>**R6** — Tutto sta nel child `forestas-child` di wp-forestas: nessuna modifica a wp-package, allo
  shard o ai testi delle slide in Drupal e in WordPress.
  - Verifica: a mano — agente, 2026-12-22: il diff del branch tocca solo `themes/forestas-child/` e `docs/` di
    wp-forestas
- <a id="r7"></a>**R7** — Nell'editor della slide della dashboard un contatore mostra i caratteri del testo su 150 e
  dice quando il limite è superato; un testo modificato che supera 150 caratteri non si salva, né dal pulsante né
  inviando il modulo in altro modo, e l'editor spiega perché. Una slide di oggi più lunga si salva se il suo testo non
  cambia, e nella home resta tagliata con «…» ([R2](#r2)). Il conteggio è lo stesso del taglio nella home.
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `testo di 151 caratteri: resta quello di prima`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide lunga di prima: si salva se il testo non cambia`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide nuova con il testo rifiutato: resta in bozza`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `confronto sul testo visibile, come la home`
  - Verifica: a mano — agente, 2026-12-21: nell'editor contatore, spiegazione e pulsanti disattivati nella scheda
    Visuale e nella scheda Codice (notes.md, «Prove e accessibilità»)
  - Verifica: a mano — agente, 2026-12-22: Invio in un campo con un testo troppo lungo non salva e porta il cursore nel
    testo; con il JavaScript che non ferma l'invio il server salva gli altri campi, non il testo, e l'avviso riporta il
    testo scartato (notes.md, «Bug trovati» e «Prove e accessibilità»)
- <a id="r8"></a>**R8** — Il titolo della slide nella home, italiana e inglese, mostra al massimo 45 caratteri, spazi
  compresi, tagliato sull'ultima parola intera e chiuso da «…», così sta in una riga su desktop (da 1024 a 1920px, con
  maiuscole e minuscole) e al massimo in due su telefono. Nell'editor, sotto il «Titolo visualizzato», un contatore come quello del testo
  ([R7](#r7)); un titolo modificato oltre 45 caratteri non si salva, e un titolo più lungo arrivato da Drupal si salva
  se non cambia.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `titolo inglese tagliato`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `lo slider stampa il titolo tagliato`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `titolo di 46 caratteri: resta quello di prima`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `titolo lungo di prima: si salva se non cambia, gli altri campi si salvano`
  - Verifica: a mano — agente, 2026-12-22: nella home le sei slide (italiano e inglese) con il titolo in una riga a
    1512px e al massimo in due a 500px; nell'editor il contatore del titolo, la spiegazione e «Aggiorna» disattivato
    con un titolo cambiato oltre il limite (notes.md, «Prove e accessibilità»)
- <a id="r9"></a>**R9** — Nell'editor della slide ogni campo ha sotto un aiuto in parole semplici, in italiano o in
  inglese come la slide: titolo del post, testo, titolo visualizzato, indirizzo e testo del pulsante, categoria, «Mostra
  nello slider della home», ordinamento e immagine in evidenza. Ogni aiuto dice a cosa serve il campo, i limiti e cosa
  succede se resta vuoto; categoria, visibilità e ordine dicono che la slide inglese li prende da quella italiana. Gli
  screen reader leggono l'aiuto insieme al campo; nell'editor visuale l'aiuto si aggiunge al nome dell'area di testo,
  dove WordPress mette la sua guida.
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `aiuti dei campi del riquadro Slide legati ai campi`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `aiuto sotto il testo`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `aiuto nel riquadro Immagine in evidenza`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `aiuto legato al link per scegliere la foto`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `nessun aiuto negli altri contenuti`
  - Verifica: a mano — agente, 2026-12-22: nove aiuti nella slide italiana e in quella inglese, ognuno nella lingua
    della slide e legato al suo campo, l'aiuto del testo anche nel nome dell'editor visuale (notes.md, «Prove e
    accessibilità»)
- <a id="r10"></a>**R10** — Per pubblicare una slide dall'editor servono il «Titolo visualizzato» e il testo, obbligatori:
  l'etichetta del titolo e l'aiuto del testo lo dicono, e finché uno dei due è vuoto (spazi, paragrafi vuoti o solo
  un'immagine contano come vuoto) «Pubblica» e «Aggiorna» restano disattivati, con la riga che spiega cosa manca;
  «Salva bozza» resta attivo, perché una bozza può essere incompleta. Sul server una slide nuova senza titolo o testo
  resta in bozza, e una pubblicata a cui si svuota uno dei due tiene quello di prima; l'avviso dice cosa manca. La
  sincronizzazione da Drupal, l'editor di traduzione di WPML e la modifica rapida e in blocco dall'elenco delle slide
  non sono limitati.
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide nuova senza titolo né testo: resta in bozza, con avviso`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `bozza senza titolo né testo: si salva, senza avviso`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide pubblicata, titolo svuotato: resta quello di prima, gli altri campi si salvano`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide pubblicata, testo svuotato: resta quello di prima`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide pubblicata, testo troppo lungo e titolo svuotato: avviso per tutti e due`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `slide nuova con il titolo troppo lungo: in bozza, avviso solo per la lunghezza`
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `titolo e testo segnati come obbligatori nel pannello`
  - Verifica: a mano — agente, 2026-12-22: slide nuova con «Pubblica» disattivato finché mancano titolo o testo e
    «Salva bozza» attivo; slide pubblicata con il titolo svuotato: «Aggiorna» disattivato, Invio non salva e il cursore
    resta sul titolo (notes.md, «Prove e accessibilità»)
- <a id="r11"></a>**R11** — Nella dashboard la lista «Slide della home» si apre nell'ordine della home, con la colonna
  «Posizione nella home»: «2 di 5», o perché la slide nella home non c'è (in bozza, «Mostra nello slider della home»
  spento…). Nella lista delle slide italiane la redazione sposta una slide trascinando la riga dalla maniglia, o con i
  pulsanti «Sposta su» e «Sposta giù», che si usano da tastiera e dicono allo screen reader quale slide spostano.
  L'ordine si salva subito e un annuncio dice dove è finita la slide; le slide si numerano 1, 2, 3… (da lì una slide
  nuova, con 0, va in cima) e le traduzioni inglesi prendono lo stesso numero. Le slide che la lista non mostra (un'altra
  pagina, un filtro) restano al loro posto. Nella lista inglese, in «Tutte le lingue» e con la lista ordinata per
  un'altra colonna non si sposta nulla, e un avviso dice dove farlo; con la «Modifica rapida» aperta, che salverebbe
  il numero di prima, i pulsanti sono inattivi e il trascinamento spento. Se il salvataggio non riesce le righe tornano
  com'erano e l'annuncio lo dice. Serve il permesso di modificare le slide degli altri.
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `righe mostrate riordinate, le altre ferme`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `slide italiane in ordine di home, bozze comprese, senza le inglesi`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `ordine salvato da 1`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `la traduzione inglese prende lo stesso numero`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `nessuna posizione per una slide nascosta o in bozza`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `richiesta dalla lista con B e C scambiate: B, A, C, tutte rinumerate da 1`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `senza permesso di modifica: rifiutato`
  - Verifica: [slide-order.php](../../../themes/forestas-child/tests/slide-order.php) › `slide inglese nella richiesta: rifiutato`
  - Verifica: a mano — agente, 2026-12-22: lista italiana con «Sposta giù» da tastiera, trascinamento, salvataggio
    fallito, «Modifica rapida» e home nello stesso ordine; spostamenti bloccati con la «Modifica rapida» aperta; lista
    inglese e lista ordinata per titolo senza spostamenti (notes.md, «Prove e accessibilità»)

## Rischi

- **Testo tagliato a metà frase**: chi legge la home non vede tutto il testo della slide. Il pulsante della slide
  porta alla sezione, dove il testo c'è per intero; la redazione può accorciare i testi in Drupal, come Forestas ha
  proposto.
- **Il testo si stacca meno dalla foto di prima, ma resta a norma**: WCAG chiede che il testo bianco abbia almeno 4,5
  volte la luminosità dello sfondo. Con il velo di prima, nel punto peggiore si arriva a circa 5; con la fascia nuova,
  sulla foto più chiara possibile (tutta bianca), a 4,5. Su una foto vera, più scura del bianco, il valore sale. Il
  testo parte sotto la sfumatura, sulla parte al 60%. Si misura sulle foto delle slide pubblicate ([R4](#r4)).
- **La correzione di Lighthouse funziona per come lavora la versione di Slick che abbiamo**: quando cambia slide,
  Slick nasconde subito la slide vecchia agli screen reader e toglie il suo pulsante dal Tab solo 0,6 secondi dopo; la
  correzione lo toglie all'inizio del cambio. Slick è un file fisso nel repo (1.8.1) e non si aggiorna da solo: chi
  un giorno lo sostituisce ricontrolla [R5](#r5).
- **Una slide tradotta con l'editor di traduzione di WPML**: lì il contatore non c'è; il taglio nella home
  ([R2](#r2)) vale anche per l'inglese.
- **L'ordine delle slide arrivate da Drupal**: dove la sincronizzazione è accesa (in locale, su dev e su UAT) riporta
  l'ordine di Drupal, come gli altri campi; un avviso sopra la lista lo dice. In produzione è spenta ([R11](#r11)).

## Out of scope

- Le testate delle pagine di dettaglio, delle carte e delle pagine d'elenco: non cambiano.
- Il limite nell'editor di traduzione di WPML e nella sincronizzazione da Drupal: i testi che arrivano da lì li taglia
  la home ([R2](#r2)).
- Una nuova analisi Lighthouse completa del sito (velocità, SEO): si controlla solo l'accessibilità della home.

## Moduli toccati

Toccati, tutti in wp-forestas:

- `themes/forestas-child/inc/home.php` — taglio del testo e del titolo della slide, slide della home lette da una
  funzione sola, usata anche dalla colonna «Posizione nella home»
- `themes/forestas-child/inc/slide-order.php` — ordine delle slide dalla lista della dashboard (nuovo)
- `themes/forestas-child/assets/js/slide-order.js` — trascinamento e «Sposta su» / «Sposta giù» nella lista (nuovo)
- `themes/forestas-child/tests/slide-order.php` — test dell'ordine (nuovo)
- `themes/forestas-child/functions.php` — carica `inc/slide-order.php`
- `themes/forestas-child/assets/css/home-slider.css` — fascia in basso, titolo, tipologia e numeri, 4px fra titolo,
  testo e pulsante
- `themes/forestas-child/assets/js/home-slider.js` — correzione di `aria-hidden` durante il cambio di slide
- `themes/forestas-child/inc/slide-admin.php` — limiti di testo e titolo, titolo e testo obbligatori e aiuti dei campi
  nell'editor della slide, cambio di lingua comune anche alla lista
- `themes/forestas-child/assets/js/slide-admin.js` — contatori dei caratteri di testo e titolo (nuovo), aiuti del
  titolo del post e dell'ordinamento letti dagli screen reader
- `themes/forestas-child/tests/home.php` — test del taglio
- `themes/forestas-child/tests/slide-admin.php` — test dei limiti, dei campi obbligatori e degli aiuti
- `themes/forestas-child/style.css` — fascia e titolo della testata come valori comuni, `Version` del child
- `themes/forestas-child/assets/css/dettaglio.css` — la testata dei percorsi usa i valori comuni, con lo stesso aspetto
- `docs/knowledge/9005-home-del-sito-wordpress.md` — slider della home
- `CLAUDE.md` — riga «Home del sito» nella tabella della conoscenza: slide gestite dal pannello

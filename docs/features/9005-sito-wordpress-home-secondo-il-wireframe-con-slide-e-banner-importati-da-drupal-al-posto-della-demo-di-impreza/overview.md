> Ticket: oc:9005
> Stato: approvata il 2026-11-27

# Sito WordPress: home secondo il wireframe, con le slide importate da Drupal, al posto della demo di Impreza

Parte di Forestas (child `forestas-child`, script di sincronizzazione in `docker/scripts/config/` e `config/`). La
mappa delle aree, i conteggi della copia delle tracce e i POI della home sono generici e stanno nel plugin:
`wp-package`,
`docs/features/9005-sito-wordpress-home-secondo-il-wireframe-con-slide-e-banner-importati-da-drupal-al-posto-della-demo-di-impreza/overview.md`.

## Cosa cambia

La pagina iniziale del sito, `/` in italiano e `/en/` in inglese, diventa la home della tav. 1 del wireframe di
oc:8783, al posto della pagina dimostrativa di Impreza. Dall'alto: avvisi, slider, ricerca, stato della rete, aree
territoriali, mappa interattiva, catasto per attività, catalogo degli itinerari, punti di interesse, ultimi
contenuti.

Le slide dello slider diventano un tipo di contenuto WordPress, importato dalla copia di Drupal e sincronizzato ogni
giorno come news, eventi e «da sapere», e gestibile dalla dashboard. I testi e le immagini propri della home (titoli
delle sezioni, fasce del catasto e del catalogo, riquadro della mappa interattiva…) e l'overlay delle aree si
scelgono dalla pagina Home.

## Perché

Oggi chi apre il sito trova la demo di Impreza, e la home inglese porta a quella italiana. Decisioni del dialogo e
della challenge (Rubens, 27/11):

- **Il banner in apertura è lo slider di sardegnasentieri.it, identico**: stesso comportamento e stessi contenuti
  (vista `slider_homepage` di Drupal), con le slide gestibili dalla dashboard.
- **Ciò che si sincronizza da Drupal si può sovrascrivere, le parti nuove sono fisse**: finché Drupal è acceso le
  slide importate tornano come su Drupal (la sincronizzazione funziona fino al passaggio in produzione, poi si spegne
  e resta l'ultima copia); i testi della home, la scelta dell'overlay e le slide nate in WordPress non li tocca né
  la sincronizzazione né `esporta`/`applica`.
- **La sezione «Mappa interattiva» è quella della tavola**, con un'immagine di anteprima come sfondo e il pulsante
  verso `/mappa-interattiva/`: non viene da Drupal.
- **I testi della home si modificano nella pagina Home**, in un riquadro della sua schermata di modifica: la
  redazione li cerca lì, e l'inglese segue la traduzione WPML come per ogni altra pagina.
- **Stato della rete come la tavola**: percorribilità e validazione insieme. Con la sola percorribilità resterebbero
  fuori 506 tracce su 778 (copia del WordPress locale, 27/11).
- **Aree in SVG**, dalle geometrie dell'overlay delle aree geografiche: la tavola chiede uno strumento di scelta
  accessibile con zone-pulsante, non una mappa da navigare. L'overlay si sceglie dalla pagina Home perché nel
  `config.json` gli overlay non hanno un identificativo stabile.
- **Punti di interesse come Drupal**: la vista `da_vedere_anteprima` mostra i 5 POI pubblicati con «Promosso alla
  pagina iniziale», dal più recente per data di creazione, con la spunta per lingua. La spunta nello shard non c'è
  ancora: finché manca, i 5 più recenti per data di Drupal con immagine.
- **Ultimi contenuti sempre misti**: la tavola e la call del 16/10 col cliente promettono news, «da sapere» ed
  eventi combinati. Un evento si pubblica prima che accada (6 su 11 su Drupal): la sua data di inizio non compete con
  le date di pubblicazione.
- **Ciò che sta nel wm-package va nel wp-package, ciò che sta nello shard di Forestas va in `wp-forestas`**: mappa
  delle aree, conteggi e POI lavorano su dati del plugin (overlay e layer del `config.json`, copie di tracce e POI) e
  stanno lì; slide, avvisi, contenuti WordPress, regola del semaforo, criterio dei POI e aspetto stanno nel child,
  che configura il plugin.
- **Dove il dato non c'è ancora, un dato finto o un lorem ipsum riconoscibile**, mai «Dato non ancora disponibile»
  (Giuseppe, scrum del 16/11).

## Punto di partenza

- La front page è la pagina «Home» (`page-home` in `config/post.json`, `page_on_front` in `config/sito.json`), con
  i blocchi demo di Impreza, solo in italiano: WPML non ha la traduzione e `/en/` risponde 301 verso `/`.
- L'export scrive in `config/post.json` tutti i meta delle pagine tranne quelli esclusi per nome
  (`docker/scripts/config/export.php`, `comune.php`), e `applica` li riscrive.
- Il ciclo di import da Drupal è in `docker/scripts/config/`: `import-tipi.php` elenca i descrittori dei tipi
  (`wpf_news_tipo()`, `wpf_eventi_tipo()`, `wpf_da_sapere_tipo()`), `import-lib.php` scrive, mette in bozza i nodi
  spariti, ritrova i post con `_drupal_nid` e blocca un tipo con le soglie `soglia_bozze` e `scarto_copia`; i tipi
  sono registrati in `themes/forestas-child/inc/contenuti.php` (`FORESTAS_TIPI_IMPORTATI`). Le slide di Drupal non
  hanno un tipo in WordPress.
- Su Drupal ci sono 4 slide (`slide_homepage`), 2 con l'inglese; la vista `slider_homepage` usa Slick con autoplay a
  3 secondi, dissolvenza, pausa al passaggio del mouse e al focus, pulsante pausa e link di salto.
- Il child ha già: avvisi (`forestas_notices()`, `inc/notices.php`), url della ricerca unica (`forestas_search_url()`),
  card e griglie di news, eventi e «da sapere» (`forestas_card()`, `forestas_griglia()`), Slick in
  `assets/vendor/slick`, testi bilingui con `forestas_testo()`, la guardia sulla versione del plugin
  (`FORESTAS_WMWP_MIN_VERSION`). Il plugin espone la copia delle tracce (`wmwp_tracks_copy()`), gli overlay del
  `config.json` (`wmwp_app_overlays()`, solo id ed etichette: le geometrie le legge il cron) e il registro degli
  stati (`wmwp_status_families()`).
- Nei dati Forestas dei POI dello shard c'è la data di creazione di Drupal (`forestas.created_at`), non la spunta
  «Promosso alla pagina iniziale».

## Requisiti

- <a id="r1"></a>**R1** — `/` e `/en/` mostrano la home della tav. 1 di oc:8783 al posto della demo di Impreza, con le
  sezioni in quest'ordine: avvisi, slider, ricerca, stato della rete, aree territoriali, mappa interattiva, catasto
  per attività, catalogo, punti di interesse, ultimi contenuti; sfondi alternati bianco e celeste a tutta larghezza.
  `/en/` non rimanda più a `/`.
- <a id="r2"></a>**R2** — Le slide di Drupal (`slide_homepage`) sono un tipo di contenuto WordPress importato e
  sincronizzato ogni giorno sullo stesso ciclo di news, eventi e «da sapere», con titolo visualizzato, testo,
  immagine di sfondo, link, categoria, ordine, «mostra nello slider» e la traduzione inglese dove c'è. Finché la
  sincronizzazione è accesa vince Drupal: una slide importata e modificata o eliminata in WordPress torna com'è su
  Drupal al giro successivo, una slide creata in WordPress non viene toccata. L'import delle slide non ha un limite
  su quante ne cambiano in un giro: si blocca solo se la copia non ha nessuna slide da mostrare mentre WordPress ne
  ha.
- <a id="r3"></a>**R3** — Dalla dashboard la redazione aggiunge, modifica ed elimina le slide, ne cambia l'immagine di
  sfondo dalla libreria media, l'ordine e «mostra nello slider».
- <a id="r4"></a>**R4** — Lo slider è identico a quello di sardegnasentieri.it: autoplay ogni 3 secondi in
  dissolvenza, pausa al passaggio del mouse e al focus, pulsante pausa/riprendi, link «Salta lo slider…», categoria
  sottolineata, titolo, testo, pulsante e numeri delle slide in basso. Mostra le slide con «mostra nello slider», in
  ordine; sulla home inglese solo quelle con la traduzione, come Drupal (oggi 4 in italiano, 2 in inglese). Con una
  slide sola lo slider resta fermo, senza pausa né numeri; senza slide la sezione non c'è.
- <a id="r5"></a>**R5** — La fascia degli avvisi sta in cima, sopra lo slider, solo se c'è almeno un avviso, con gli
  avvisi della pagina `/avvisi`: più avvisi scorrono ogni 5 secondi con pulsante pausa/riprendi e contatore «1 di 3»,
  ogni avviso porta al dettaglio del suo percorso, «Leggi tutti gli avvisi» porta a `/avvisi`.
- <a id="r6"></a>**R6** — La ricerca è un campo con etichetta «Cerca un percorso», segnaposto «Dove vuoi andare?» e
  pulsante «Cerca», che apre la ricerca unica con il testo scritto; sotto, i link «area territoriale», «difficoltà» e
  «attività» portano alla ricerca unica.
- <a id="r7"></a>**R7** — Lo stato della rete mostra il totale dei percorsi della copia delle tracce e tre numeri a
  semaforo, ciascuno con la sua etichetta scritta: rosso «Non percorribili» (percorribilità non percorribile), verde
  «Percorribili o validati» (percorribile, oppure validato), giallo «In revisione o in pre-accatastamento»; ogni
  percorso conta una volta sola, nel primo colore che soddisfa in quest'ordine, e quelli che non ne soddisfano
  nessuno restano fuori dai tre numeri ma dentro il totale. Sotto, la data dei dati: quando il plugin ha accettato
  la copia delle tracce.
- <a id="r8"></a>**R8** — Le aree territoriali sono la mappa delle aree del plugin, con l'aspetto della tavola: cinque
  fasce di colore per numero di percorsi con la legenda scritta. L'overlay è quello scelto nella tendina «Aree della
  mappa» della pagina Home; senza una scelta, o se l'overlay scelto non c'è più, il primo overlay del `config.json`
  con aree (oggi «Aree geografiche»), e il secondo caso si scrive nel log. Ogni area è un pulsante con lo stato
  «premuto», scelto con clic, Invio o Spazio, mai al passaggio del mouse; le aree si raggiungono con il tasto Tab in
  ordine geografico, da nord a sud, e un link «Salta la mappa delle aree» le scavalca. La card accanto mostra
  immagine, descrizione e numero di percorsi del layer dell'area e il pulsante verso i suoi percorsi (nessun pulsante
  per un'area con 0 percorsi); un testo senza traduzione si mostra in italiano con `lang="it"`, un'area senza
  immagine ha il riquadro predefinito. Sotto, «Vedi le aree come elenco», chiuso come nella tavola, con le stesse aree
  e gli stessi numeri.
- <a id="r9"></a>**R9** — La sezione «Mappa interattiva» è quella della tavola: un'immagine di anteprima a tutta
  larghezza come sfondo e sopra un riquadro con titolo, testo e pulsante verso `/mappa-interattiva/`.
- <a id="r10"></a>**R10** — Il catasto per attività e il catalogo sono due caroselli come quelli della home attuale,
  con le tipologie di attività e i tipi di itinerario presenti nello shard, più i cammini nel catalogo: per ognuno
  nome e icona dallo shard, numero di percorsi e link alla sua pagina d'elenco filtrata. I km, che nello shard non ci
  sono ancora, sono un dato finto riconoscibile.
- <a id="r11"></a>**R11** — I punti di interesse sono 5, come la vista `da_vedere_anteprima` di Drupal: i POI con
  «Promosso alla pagina iniziale» nella lingua della pagina, dal più recente per data di creazione su Drupal (un POI
  nato in Nova, senza quella data, è il più recente). Finché lo shard non ha la spunta, i 5 più recenti per data di
  creazione su Drupal fra quelli con immagine; il passaggio alla spunta avviene da solo, quando compare nei dati. Il
  primo in una card a foto piena, gli altri quattro nella card del sito, senza l'etichetta «In evidenza».
- <a id="r12"></a>**R12** — Gli ultimi contenuti sono quattro card: l'evento con la data di inizio più recente (futuri
  compresi, come nell'elenco degli eventi), la news e il «da sapere» più recenti per data, e la più recente fra le
  news e i «da sapere» che restano; a parità di data viene prima il contenuto inserito per ultimo. Sotto, «Tutte le
  news», «Tutti i Da sapere» e «Tutti gli eventi».
- <a id="r13"></a>**R13** — Un riquadro «Contenuti della home» nella schermata di modifica della pagina Home fa
  modificare titoli delle sezioni, testi delle fasce del catasto e del catalogo, etichetta e segnaposto della ricerca,
  titolo, testo, pulsante e immagine di anteprima della sezione «Mappa interattiva», i testi dei link e la tendina
  «Aree della mappa» ([R8](#r8)). Un campo vuoto mostra il testo della tavola, scritto nel codice; l'immagine di
  anteprima predefinita sta nel child. L'inglese si modifica nella Home inglese. I meta del riquadro non finiscono in
  `config/`: `esporta`, `applica` e `allinea` non li leggono e non li scrivono.
- <a id="r14"></a>**R14** — I testi fissi della home esistono in italiano e in inglese; i dati dello shard sono nella
  lingua della pagina; un contenuto senza traduzione si mostra in italiano con `lang="it"`.
- <a id="r15"></a>**R15** — [UX] La home rispetta WCAG 2.2 AA: slider e avvisi hanno il pulsante pausa (WCAG 2.2.2:
  un movimento automatico che dura più di 5 secondi si deve poter fermare, qualunque sia l'intervallo fra una slide e
  l'altra), con `prefers-reduced-motion` partono fermi, e mentre scorrono non annunciano ogni cambio allo screen
  reader; focus visibile su ogni controllo, aree dell'SVG comprese; la scelta di un'area si annuncia con un solo
  messaggio di stato («Area selezionata: Supramontes, 105 percorsi»); il testo sopra le immagini (slider, mappa
  interattiva, card a foto piena) ha contrasto almeno 4,5:1, con un velo scuro come su Drupal e un fondo scuro se
  l'immagine manca, verificato a mano perché i controlli automatici non lo misurano sulle immagini; i controlli hanno
  un'area di almeno 24×24 px; le immagini hanno lo spazio riservato, senza salti della pagina al caricamento. A fine
  lavoro la home passa un controllo automatico di accessibilità e una prova con lo screen reader, in italiano e in
  inglese, e i problemi trovati si risolvono prima della chiusura.
- <a id="r16"></a>**R16** — Mappa delle aree, conteggi della copia delle tracce e POI della home vengono dal plugin
  (overview di `wp-package`); il child non disegna geometrie, non conta tracce e non legge la copia dei POI da sé, e
  dà al plugin overlay, fasce, colori, regola del semaforo, criterio dei POI, testi e aspetto con filter e override
  dei template. Con un plugin più vecchio di quello richiesto (`FORESTAS_WMWP_MIN_VERSION`) le sezioni che ne
  dipendono non compaiono, e la home non va in errore.

## Rischi

- **UAT è indietro rispetto a dev**: lì il plugin è precedente a oc:9018 e `wmwp_app_overlays()` non esiste ancora
  (verificato il 27/11; su dev l'overlay delle aree ha 39 aree, tutte con `layer_id`). UAT si allinea con il merge su
  `main`: la home si prova su dev subito e su UAT dopo quel merge.
- **Le modifiche alle slide importate fatte in WordPress si perdono** al giro successivo finché Drupal è acceso:
  voluto ([R2](#r2)), ma la redazione va avvisata; lo dice l'editor della slide, come per le news.
- **Reset notturno di dev e UAT (06:00)**: gli avvisi si perdono e, se la copia delle tracce si rinnova mentre i layer
  si ricalcolano, per un'ora le aree possono avere numeri parziali. Succede solo dove c'è il reset, non in produzione.
- **Il 301 di `/en/` resta nei browser** di chi ha già aperto `/en/` su dev o UAT: la messa in opera dice di aprirlo in
  una finestra anonima o di svuotare la cache.
- **Tornare indietro**: la Home inglese, le slide e i meta della Home restano nel database anche togliendo il codice;
  la messa in opera dice come toglierli (`wpf_wpml_cancella_post` per la Home inglese).
- [UX] **Slick e la tastiera**: nei caroselli le card fuori vista non devono ricevere il focus; si controlla con la
  tastiera e con lo screen reader, non solo nel browser.
- [UX] **39 zone piccole su telefono**: alcune aree sono troppo piccole per un dito; l'elenco delle aree è
  l'alternativa sempre presente ([R8](#r8)).
- [UX] **Testi modificabili dalla redazione**: un titolo o un testo molto lungo può rompere il riquadro; i campi
  hanno una lunghezza indicata e il layout regge testi più lunghi di quelli della tavola.
- **Km finti nei caroselli** ([R10](#r10)) finché lo shard non li fornisce: vanno tolti prima del passaggio in
  produzione se il dato non arriva.

## Out of scope

- **I banner di Drupal (`banner`, 3 nodi)**: non si importano. Sul sito attuale non compaiono in nessuna pagina e la
  home nuova non ha un posto per loro.
- **Ciò che manca nello shard** (km, «Alte vie» e «Dorsali» distinte, spunta «promosso» dei POI, descrizioni complete
  e inglesi delle aree, immagini di 4 aree, chiave stabile degli overlay): si annota in `notes.md`, «Follow-up», e
  a fine lavoro si decide se aprire ticket.
- **La scala 0–5 della percorribilità nel semaforo**: arriva quando la percorribilità sarà compilata per tutti i
  percorsi.
- **Strumenti di accessibilità e pulsante dei cookie** disegnati nella tavola: il servizio non è ancora scelto.

## Moduli toccati

Previsti in `wp-forestas` (quelli del plugin sono nella sua overview):

- `themes/forestas-child/inc/home.php` (nuovo): sezioni della home, regola del semaforo, criterio dei POI, riquadro
  «Contenuti della home»; `themes/forestas-child/templates/` e `assets/` per markup, CSS e JS della home;
  `themes/forestas-child/wp-package/` per l'aspetto della mappa delle aree; `functions.php`
  (`FORESTAS_WMWP_MIN_VERSION`).
- `docker/scripts/init-wordpress.sh`: `WP_PACKAGE_REF` del plugin aggiornato.
- `themes/forestas-child/inc/contenuti.php`: tipo di contenuto delle slide.
- `docker/scripts/config/`: descrittore e lettura Drupal delle slide (`import-tipi.php`, `drupal.php`, nuova
  libreria delle slide), esclusione dei meta della Home da export e apply (`comune.php`, `export.php`, `post.php`).
- `config/post.json`, `config/wpml.json`: pagina Home italiana e inglese, sincronizzazione WPML del tipo nuovo.
- `themes/forestas-child/tests/`: test della home e dell'import delle slide.
- `docs/howto/ricreare-wordpress-da-zero.md`, `README.md` se cambiano i passi.

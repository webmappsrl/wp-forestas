> Ticket: oc:9005
> Overview approvata il 2026-11-27 · impronta `f193d71502909fa5587441efc9d574dd3d54685f`

# Notes — Home secondo il wireframe, con le slide importate da Drupal

## Modifiche ai requisiti

### 2026-11-27 — Velo delle slide più scuro di Drupal nella parte alta
- **Requisito:** [R15](overview.md#r15)
- **Effetto:** modificato
- **Decide:** agente, su indicazione di Rubens («in caso di problemi vanno risolti»)
- **Perché:** misurato sui pixel delle quattro slide con il velo di Drupal, la categoria (12,7px) scendeva a 2:1 e il
  titolo a 2,4:1 sul cielo chiaro; con il velo più scuro in alto tutti i testi sono sopra 4,5:1 nel punto più chiaro.
  Anche la card a foto piena dei punti di interesse ha il velo sotto tutto il testo.
- **Scartato:** il velo identico a Drupal, che non rispetta WCAG 1.4.3 su foto chiare. Il testo nuovo cambia solo il
  velo: la mappa interattiva resta fra i testi sopra le immagini da misurare e la prova con lo screen reader resta
  quella del requisito (corretto il 30/11 dopo la review interna, che aveva trovato le due cose cambiate senza una
  decisione di Rubens).
- **Testo nuovo:**
  > [UX] La home rispetta WCAG 2.2 AA: slider e avvisi hanno il pulsante pausa (WCAG 2.2.2: un movimento automatico che
  > dura più di 5 secondi si deve poter fermare, qualunque sia l'intervallo fra una slide e l'altra), con
  > `prefers-reduced-motion` partono fermi, e mentre scorrono non annunciano ogni cambio allo screen reader; focus
  > visibile su ogni controllo, aree dell'SVG comprese; la scelta di un'area si annuncia con un solo messaggio di stato
  > («Area selezionata: Supramontes, 105 percorsi»); il testo sopra le immagini (slider, mappa interattiva, card a foto
  > piena) ha contrasto
  > almeno 4,5:1 nel punto più chiaro, con un velo più scuro di quello di Drupal nella parte alta della slide e un fondo
  > scuro se l'immagine manca, verificato a mano perché i controlli automatici non lo misurano sulle immagini; i
  > controlli hanno un'area di almeno 24×24 px; le immagini hanno lo spazio riservato, senza salti della pagina al
  > caricamento. A fine lavoro la home passa un controllo automatico di accessibilità e una prova con lo screen reader,
  > in italiano e in inglese, e i problemi trovati si risolvono prima della chiusura.

### 2026-11-27 — Soglia di versione del plugin propria della home
- **Requisito:** [R16](overview.md#r16)
- **Effetto:** modificato
- **Decide:** agente
- **Perché:** alzare `FORESTAS_WMWP_MIN_VERSION` a 0.8.0 spegneva anche ricerca e dettagli con un plugin 0.7.0, che li
  regge: basta che non compaiano le sezioni della home.
- **Scartato:** una soglia unica per tutto il child (piano, Task 4).
- **Testo nuovo:**
  > Mappa delle aree, conteggi della copia delle tracce e POI della home vengono dal plugin (overview di `wp-package`); il
  > child non disegna geometrie, non conta tracce e non legge la copia dei POI da sé, e dà al plugin overlay, fasce,
  > colori, regola del semaforo, criterio dei POI, testi e aspetto con filter e override dei template. Con un plugin più
  > vecchio di quello che la home richiede (`FORESTAS_HOME_WMWP_MIN_VERSION`, 0.8.0) le sezioni che ne dipendono non
  > compaiono e la home non va in errore; il resto del child resta su `FORESTAS_WMWP_MIN_VERSION`.

### 2026-11-27 — Catasto e catalogo come il wireframe, non come la home attuale
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Decide:** Rubens («ma secondo te le sezioni di sentieri e itinerari + cammini sono come quelli del wireframe?»; per
  la foto: «per adesso sul wordpress metti il placeholder usato dalle card quando questa non c'è»; per i km: «i km cmq
  non devono essere valori finti hardcoded»; per l'ordine: «l'ordine delle card di sentieri e itinerari + cammini deve
  essere come il wireframe»; per etichette e colori: «ogni tipo di percorso segue il suo colore come fa il sito»; per il nome dei cammini e per i numeri del solo tipo della pagina, «ok best»; per l'ordine modificabile, «la 1 ok
  best»)
- **Perché:** [R10](overview.md#r10) diceva «come quelli della home attuale» e le due sezioni copiavano il blocco di Drupal: fascia scura a
  tutta larghezza e card di solo testo. Il wireframe invece le allinea alla card unica (CSS di `.cc-card`: «non più
  identiche al sito ma coerenti con la card unica») e mette la foto nella testata.
- **Scartato:** la fascia scura con 4 card di solo testo (prima versione); come foto della card, quella di un percorso
  della tipologia o una scelta nel riquadro; i km finti `000,0` (contrari alla regola dei valori dallo shard, come in
  oc:9018).
- **Testo nuovo:**
  > Il catasto per attività e il catalogo sono come nella tav. 1 del wireframe (`.cat-blk.cc`):
  > una testata con la foto di Drupal sotto un velo scuro (sostituibile dal riquadro «Contenuti della home»), titolo,
  > testo e frecce tonde; sotto, sovrapposto alla testata, un carosello di 5 card (4, 3 e 2 sugli schermi più piccoli).
  > Le card sono la card unica del sito: foto, etichetta e colore del loro tipo di percorso (nome dallo shard, come le
  > card delle liste: sentiero, itinerario, cammino), nome e icona dallo shard,
  > numero di percorsi, km e link alla pagina d'elenco filtrata (il numero conta solo i percorsi che quella pagina
  > mostra: i sentieri per le attività, gli itinerari per i tipi di itinerario; un tipo con soli cammini porta ai suoi
  > cammini, con colore ed etichetta dei cammini); ci sono le tipologie di attività e i tipi di itinerario
  > presenti nello shard, più i cammini nel catalogo, con il titolo del layer che ha più cammini (al 30/11 «Cammini di
  > Sardegna»). La foto della tipologia, che nello shard non c'è, è il segnaposto
  > delle card. I km sono la somma della lunghezza dei percorsi della tipologia nella copia delle tracce: se è 0 la card
  > mostra solo il numero di percorsi, mai un valore finto. Le card sono nell'ordine che la redazione sceglie nel
  > riquadro «Contenuti della home»; senza una scelta, in quello della tavola (le altre dopo, nell'ordine dello shard). Catasto su celeste, catalogo su bianco.

### 2026-11-27 — Pulsante delle slide come il wireframe
- **Requisito:** [R4](overview.md#r4)
- **Effetto:** modificato
- **Decide:** Rubens («lo stile del tasto delle slide come quello del wireframe»)
- **Perché:** lo slider seguiva in tutto la home di Drupal, compreso il pulsante nero trasparente; il wireframe usa il
  pulsante chiaro (`a.act.sase-btn-inv`). Al passaggio il testo è #333, non il #4D4D4D di Drupal (3,97:1 sull'arancio).
- **Scartato:** il pulsante di Drupal.
- **Testo nuovo:**
  > Lo slider è identico a quello di sardegnasentieri.it: autoplay ogni 3 secondi in dissolvenza, pausa al passaggio
  > del mouse e al focus, pulsante pausa/riprendi, link «Salta lo slider…», categoria sottolineata, titolo, testo,
  > pulsante (con lo stile del pulsante secondario del wireframe: fondo bianco, testo e bordo #4D4D4D) e numeri delle
  > slide in basso. Mostra le slide con «mostra nello slider», in ordine; sulla home inglese solo quelle con la
  > traduzione, come Drupal (al 30/11 4 in italiano, 2 in inglese). Con una slide sola lo slider resta fermo, senza pausa
  > né numeri; senza slide la sezione non c'è.

### 2026-11-27 — Aree territoriali come la tavola, con i numeri dentro le aree
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** modificato
- **Decide:** Rubens («nelle aree territoriali … nel wireframe sono mostrati numeri all'interno di ognuna», «tutta la
  sezione di aree territoriali ha uno stile diverso dal wireframe, metti il background celeste e toglilo dalla parte in
  alto del semaforo»; il 30/11: «quando seleziono un'area il tasto punta … "/cerca-nel-sito/?layer=17" puoi farlo
  aprire nella pagina della mappa interattiva con il layer selezionato?»)
- **Perché:** la sezione aveva la mappa al centro di metà pagina, l'area scelta solo bordata e una card stretta con il
  pulsante arancio; la tavola ha i numeri nelle aree, la card larga con etichetta, numero grande e «di cui N sentieri
  del catasto», il pulsante secondario e l'elenco in un riquadro. All'inizio è scelta l'area con più percorsi, come
  nella tavola (Supramontes). Il pulsante apre la pagina «Mappa interattiva» del sito con il layer dell'area aperto
  (`/mappa-interattiva/?layer=<id>`, che passa all'app `#/map?layer=<id>`, parametro letto da wm-core), nella stessa
  scheda e non l'app in una nuova scheda come nella tavola, quindi senza l'icona «nuova scheda».
- **Scartato:** la prima area in ordine geografico come scelta iniziale; il pulsante verso la ricerca unica
  (`/cerca-nel-sito/?layer=<id>`), sostituito il 30/11.
- **Testo nuovo:**
  > Le aree territoriali sono la mappa delle aree del plugin, con l'aspetto della tavola: mappa a sinistra e card a
  > destra alte uguali, il numero di percorsi dentro ogni area, cinque fasce di colore con la legenda scritta e l'area
  > scelta in arancio, fondo celeste (il semaforo sopra resta bianco, come la ricerca). L'overlay è quello scelto
  > nella tendina «Aree della mappa» della pagina Home; senza una scelta, o se l'overlay scelto non c'è più, il primo
  > overlay del `config.json` con aree (al 30/11 «Aree geografiche»), e il secondo caso si scrive nel log. Ogni area è un
  > pulsante con lo stato «premuto», scelto con clic, Invio o Spazio, mai al passaggio del mouse; all'inizio è scelta
  > l'area con più percorsi; le aree si raggiungono con il tasto Tab in ordine geografico, da nord a sud, e un link
  > «Salta la mappa delle aree» le scavalca. La card accanto mostra immagine, l'etichetta «Area territoriale», nome,
  > numero di percorsi del layer dell'area con «di cui N sentieri del catasto» (se non sono né nessuno né tutti),
  > descrizione e il pulsante secondario verso i suoi percorsi nella mappa interattiva, con il layer dell'area aperto
  > (`/mappa-interattiva/?layer=<id>`; nessun pulsante per un'area con 0
  > percorsi); un testo senza traduzione si mostra in italiano con `lang="it"`, un'area senza immagine ha il riquadro
  > predefinito. Sotto, «Vedi le aree come elenco», chiuso come nella tavola, con un testo d'aiuto e le stesse aree e
  > gli stessi numeri.

### 2026-11-27 — Mappa interattiva dentro il contenitore, come la tavola
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** modificato
- **Decide:** Rubens («la mappa interattiva non è come quella del wireframe»)
- **Perché:** [R9](overview.md#r9) diceva «a tutta larghezza come sfondo», ma la tavola (`.map-ban.mb-a`) ha l'immagine nel contenitore,
  con angoli e bordo, e la card a destra con il pulsante secondario.
- **Scartato:** l'immagine a tutta larghezza con la card a sinistra.
- **Testo nuovo:**
  > La sezione «Mappa interattiva» è quella della tavola: un'immagine di anteprima dentro il contenitore, con angoli e
  > bordo, e sopra, a destra, un riquadro con titolo, testo e pulsante secondario verso `/mappa-interattiva/`; su
  > telefono il riquadro va sotto l'immagine.

### 2026-11-27 — Punti di interesse come la tavola
- **Requisito:** [R11](overview.md#r11)
- **Effetto:** modificato
- **Decide:** Rubens («la sezione punti di interesse ha uno stile diverso dal wireframe»)
- **Perché:** la tavola (`.ucg--poi`) ha la card unica con la categoria del POI come etichetta, l'estratto solo nella
  card grande e il pulsante «Scopri tutti i punti di interesse»; la categoria la dà ora il plugin (requisito 5 della sua overview).
- **Scartato:** le card con il filetto in alto e la descrizione in tutte.
- **Testo nuovo:**
  > I punti di interesse sono 5, come la vista `da_vedere_anteprima` di Drupal: i POI con «Promosso alla pagina
  > iniziale» nella lingua della pagina, dal più recente per data di creazione su Drupal (un POI nato in Nova, senza
  > quella data, è il più recente). Finché lo shard non ha la spunta, i 5 più recenti per data di creazione su Drupal
  > fra quelli con immagine; il passaggio alla spunta avviene da solo, quando compare nei dati. Il primo in una card a
  > foto piena con l'estratto, gli altri quattro nella card del sito; ogni card ha come etichetta la categoria del
  > POI, senza «In evidenza». Sotto, il pulsante «Scopri tutti i punti di interesse».

### 2026-11-30 — Stato della rete senza la data
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** modificato
- **Decide:** Rubens («questa stringa "Dati del catasto al 30 novembre 2026" la data dove arriva? è inventata?», poi
  «togli quella stringa»)
- **Perché:** la data era `accepted_at` dei conteggi del plugin, cioè l'ultima volta che WordPress ha copiato i percorsi
  dallo shard (ogni ora), non un aggiornamento del catasto: finché il rinnovo funziona è sempre la data del giorno.
  Lo shard non pubblica quando i dati cambiano (né il `config.json` né l'indice delle tracce del dev hanno un campo con
  una data, verificato il 30/11).
- **Scartato:** lasciare la data dell'ultima copia, o cambiarne il testo in «Numeri aggiornati al».
- **Testo nuovo:**
  > Lo stato della rete mostra il totale dei percorsi della copia delle tracce e tre numeri a semaforo, ciascuno con
  > la sua etichetta scritta: rosso «Non percorribili» (percorribilità non percorribile), verde «Percorribili o
  > validati» (percorribile, oppure validato), giallo «In revisione o in pre-accatastamento»; ogni percorso conta una
  > volta sola, nel primo colore che soddisfa in quest'ordine, e quelli che non ne soddisfano nessuno restano fuori
  > dai tre numeri ma dentro il totale. Nessuna data sotto i numeri.

### 2026-11-30 — POI in evidenza scelti dalla redazione nel pannello
- **Requisito:** [R11](overview.md#r11)
- **Effetto:** modificato
- **Decide:** Rubens («si può fare lo stesso anche per i punti di interesse come fanno loro su Drupal, cioè per quelli
  in evidenza?»; scelta diretta, «ok best»)
- **Perché:** su Drupal la redazione sceglie i POI della home con la spunta «Promosso alla pagina iniziale», ma l'import
  dello shard non la porta, e la home mostrava i 5 più recenti senza che la redazione potesse cambiarli. Con la scelta
  nel pannello la spunta non serve più al sito: tolta dal Follow-up il 30/11 (Rubens: «si può togliere visto che lo
  facciamo dal sito direttamente?»); se lo shard la portasse, riempirebbe i posti non scelti.
  La scelta diretta mostra esattamente i POI scelti: con la spunta di Drupal ne sono spuntati 48 in italiano (copia
  di UAT, 30/11) e la home ne mostra solo i 5 più recenti, le altre 43 spunte non hanno effetto.
- **Scartato:** una lista di POI «promossi» da cui la home prende i 5 più recenti, come Drupal.
- **Testo nuovo:**
  > I punti di interesse sono 5. Prima quelli scelti dalla redazione nel riquadro «Contenuti della home» della Home
  > italiana, campo «POI in evidenza» (fino a 5, cercati per nome fra i POI dello shard, nell'ordine scelto; la
  > scelta vale anche per la home inglese, e un POI senza traduzione ha nome ed estratto in italiano con `lang="it"`).
  > I posti vuoti come la vista `da_vedere_anteprima` di Drupal: i POI con «Promosso alla pagina iniziale» nella
  > lingua della pagina, dal più recente per data di creazione su Drupal (un POI nato in Nova, senza quella data, è il
  > più recente); finché lo shard non ha la spunta, i più recenti per data di creazione su Drupal fra quelli con
  > immagine. Un POI scelto che non è più nello shard si salta. Il primo in una card a foto piena con l'estratto, gli
  > altri quattro nella card del sito; ogni card ha come etichetta la categoria del POI, senza «In evidenza». Sotto,
  > il pulsante «Scopri tutti i punti di interesse».

### 2026-11-30 — Etichette e pulsanti degli ultimi contenuti come la tavola
- **Requisito:** [R12](overview.md#r12)
- **Effetto:** modificato
- **Decide:** Rubens («i tasti di Ultimi contenuti in evidenza hanno uno stile diverso da quello del wireframe»; per le
  etichette, «ok best»; per la scelta: «vorrei un booleano o un select che fa scegliere agli utenti se mostrare le card
  come ora … o le ultime in generale»)
- **Perché:** la home usava la card delle liste, con la categoria («Grifone», «F.A.Q.») e tre link di testo; la tavola
  scrive il tipo nell'etichetta, perché in home i tipi sono mescolati, e ha tre pulsanti secondari. Le liste del sito
  restano come sono: `forestas_card()` ha due parametri facoltativi, etichetta e riga in basso, usati solo dalla home.
- **Scartato:** la categoria come nel resto del sito.
- **Testo nuovo:**
  > Gli ultimi contenuti sono quattro card, scelti come decide la redazione nel riquadro «Contenuti della home» della
  > Home italiana (vale per tutte le lingue). Una card per tipo, la scelta predefinita: l'evento con la data di inizio
  > più recente (futuri compresi, come nell'elenco degli eventi), la news e il «da sapere» più recenti per data, e la più
  > recente fra le news e i «da sapere» che restano; a parità di data viene prima il contenuto inserito per ultimo.
  > Oppure i quattro più recenti, di qualunque tipo, per data di pubblicazione. Ogni card ha l'etichetta del tipo, come
  > la tavola: «News · tipologia», «Da sapere» (con le tipologie al posto della data) ed «Evento», e le card sono alte
  > uguali. Sotto, i pulsanti «Tutte le news», «Tutti i Da sapere» e «Tutti gli eventi».

### 2026-11-30 — La ricerca è solo il campo, senza i testi della tavola intorno
- **Requisito:** [R6](overview.md#r6)
- **Effetto:** modificato
- **Decide:** Rubens («togli questa stringa, lasciamo solo la ricerca: "oppure sfoglia per area territoriale,
  difficoltà, attività"»; poi «"sentieri, itinerari, cammini, aree e comuni" togli pure questa stringa»)
- **Perché:** i tre link «sfoglia per» portavano tutti alla stessa pagina, la ricerca unica senza filtri, quindi non
  aggiungevano niente al campo di ricerca; l'elenco accanto all'etichetta ripeteva cosa si cerca. Via anche i due
  campi del riquadro «Contenuti della home» («Cosa si cerca», «Testo prima dei link»).
- **Scartato:** i tre link verso la ricerca unica e l'elenco «sentieri, itinerari, cammini, aree e comuni» accanto
  all'etichetta, come nella tavola.
- **Testo nuovo:**
  > La ricerca è un campo con etichetta «Cerca un percorso», segnaposto «Dove vuoi andare?» e pulsante «Cerca», che
  > apre la ricerca unica con il testo scritto.

## Divergenze dal piano, task per task

### Task 2: Tipo slide e suo editor

Il piano diceva di aggiungere `slide` a `FORESTAS_TIPI_IMPORTATI`. Quell'elenco serve al redirect dei vecchi indirizzi
Drupal (`inc/pagine-statiche.php`), al riquadro «Allegati, collegamenti e galleria» e alla ricerca delle pagine con un
nodo (`inc/dettaglio.php`): una slide non ha una pagina pubblica, quindi un vecchio indirizzo del suo nodo finirebbe in
un redirect verso una pagina inesistente, e l'editor avrebbe un riquadro che non serve. Il tipo resta fuori
dall'elenco, con il suo riquadro (`inc/slide-admin.php`), registrato lì e non in `inc/contenuti.php`.

### Task 4: Pagina Home, shortcode e riquadro «Contenuti della home»

Il piano alzava `FORESTAS_WMWP_MIN_VERSION` a 0.8.0: la soglia generale resta 0.6.0 e la home ne ha una sua,
`FORESTAS_HOME_WMWP_MIN_VERSION` (vedi «Modifiche ai requisiti», [R16](overview.md#r16)). Chiavi del riquadro: senza `network_title` e
`areas_list` (la tavola non ha un titolo sopra lo stato della rete; «Vedi le aree come elenco» è del plugin).
`search_hint` e `search_browse`, testi della tavola accanto e sotto il campo di ricerca, sono stati tolti il 30/11
(vedi «Modifiche ai requisiti», [R6](overview.md#r6)). La pagina Home in `config/post.json` si applica solo con
`applica --pagine`. Il riquadro è raggruppato per sezione, e nella Home italiana ha anche le scelte che valgono per
tutte le lingue, che il piano non prevedeva: l'ordine delle card dei caroselli con «Su» e «Giù»
(`assets/js/home-admin-order.js`, vedi «Decisioni»), i POI in evidenza (`assets/js/home-admin-poi.js`, vedi «Modifiche
ai requisiti», [R11](overview.md#r11)) e la scelta degli ultimi contenuti.

### Task 5: Slider

Il CSS è quello compilato del tema Drupal in produzione, per le classi che il markup usa come Drupal, con regole sopra
che battono Impreza (`h3`, `ul.slick-dots` con il suo `!important`), l'immagine ancorata alla slide (le foto hanno
proporzioni diverse: Drupal le taglia con lo stile «slider_homepage») e il velo più scuro in alto ([R15](overview.md#r15)).
Il piano non diceva di due cose aggiunte il 30/11: le slide alte uguali come su Drupal (`rows: 0` e binario di Slick in
flex: su telefono le slide più basse lasciavano i numeri su una fascia bianca, «Bug trovati»), e lo slider che con il
focus della tastiera dentro si ferma fino a «Riprendi», oltre a `pauseOnFocus` del piano (vedi «Decisioni»).

### Task 6: Fascia degli avvisi e ricerca

Gli avvisi della fascia sono scritti «sigla · nome», come la pagina /avvisi, non «nome (sigla)» (review interna del
30/11, vedi «Decisioni»).
La ricerca è solo il campo: niente link «area territoriale», «difficoltà», «attività» sotto e niente elenco di cosa si
cerca accanto all'etichetta (vedi «Modifiche ai requisiti», [R6](overview.md#r6)). Il test controlla che non ci siano
link né le chiavi `search_hint` e `search_browse`.

### Task 7: Stato della rete, catasto per attività e catalogo

Lo stato della rete non ha la riga «Dati del catasto al <data>» del piano: tolta il 30/11 (vedi «Modifiche ai
requisiti», [R7](overview.md#r7)).
Le attività del carosello sono quelle della faccetta del `config.json` tolte quelle che sono anche un route-type
(«Sentiero», «Itinerario», «Cammini»). Nomi dei tipi di itinerario e icone stanno solo nella copia delle tracce: i
conteggi del plugin ora li portano (`names`, `icons`). Le card stanno in `div` e non in un elenco: Slick avvolge i figli
e un `ul`/`li` non resterebbe valido (axe).

### Task 8: Aree territoriali e mappa interattiva

L'anteprima della mappa è quella della tavola del wireframe (2400×911, ridotta a 1920), non una schermata di
`/mappa-interattiva/`, che si apre con il riquadro dei crediti dell'app sopra la mappa. Il link dell'area non va alla
ricerca unica con il parametro `layer`, ma alla pagina «Mappa interattiva» con il layer aperto
(`/mappa-interattiva/?layer=<id>`, che `forestas_mappa_url()` passa all'app come `#/map?layer=<id>`); vedi «Modifiche ai
requisiti», [R8](overview.md#r8).

### Task 9: Punti di interesse e ultimi contenuti

La selezione `forestas_home` ha anche `pinned`, i POI scelti dalla redazione nel riquadro (meta `poi_ids` della Home
italiana, letto da `forestas_home_poi_ids()`), e `limit` è `FORESTAS_HOME_POI_LIMIT`; un POI scelto senza traduzione ha
`lang` su titolo ed estratto. Vedi «Modifiche ai requisiti», [R11](overview.md#r11).

### Task 10: Accessibilità, prova completa e documentazione

Prova con VoiceOver fatta il 30/11, dalla sessione, con VoiceOver vero in Safari su `/` e `/en/` (comandato con
AppleScript, che su questo Mac era già abilitato): lettura di tutta la home elemento per elemento, link per saltare
slider e caroselli, pulsante di pausa dello slider («Metti in pausa lo slider» ↔ «Riprendi lo scorrimento dello
slider»), scelta di un'area con l'annuncio «Area selezionata: Mejlogu, 15 percorsi», elenco delle aree, titoli (un
`<h1>` «Home» e le sezioni in `<h2>`), etichette inglesi su `/en/`. Trovati e corretti: nessun `<h1>` e «549sentieri»
(«Bug trovati»). Restano: la data delle card letta due volte, perché VoiceOver legge testo e attributo `datetime` di
`<time>` (lo stesso markup di Drupal, lasciato); lo slider che, scorrendo da solo, sposta il cursore di VoiceOver
mentre legge il testo di una slide, se prima non si preme la pausa (il pulsante è il primo elemento dello slider): su
link e pulsanti della slide invece ora lo slider si ferma (vedi «Decisioni»). Contrasto sopra le foto rimisurato il
30/11, dopo le slide alte uguali su telefono: tutte le slide (4 in italiano, 2 in inglese) a 375, 518 e 1440 px, con
Playwright, testo e ombra nascosti e il pixel più chiaro dello sfondo (foto e velo) per categoria, titolo e
descrizione; 48 misure su 48 sopra la soglia, le più basse 5,11:1 per un titolo (soglia 3:1) e 5,17:1 per una
categoria (soglia 4,5:1), la descrizione sopra 5,4:1. Controllo automatico rifatto sulla versione committata: axe 0
violazioni (WCAG 2.2 A e AA) su `/` e `/en/` a 1440 e 375 px, un solo `<h1>`, focus visibile su ogni elemento, slider
fermo con «riduci movimento». Prima, il
27/11, controllo con Tab e nomi accessibili (Playwright) e contrasto sopra le immagini misurato sui pixel. `WP_PACKAGE_REF` di `init-wordpress.sh` aggiornato dopo il merge del plugin, il 30/11:
`b232d1d`, il `main` di wp-package con la 0.8.0 (PR #10).

## Bug trovati

- **2026-11-30 — «140sentieri» con VoiceOver**: nelle card dei caroselli la riga dei numeri è un flex, e lo spazio fra
  il numero e la parola nascosta («sentieri») spariva: VoiceOver leggeva «549sentieri». Ora il testo nascosto comincia
  con uno spazio che non si comprime (`&nbsp;`); riascoltato in Safari: «549 sentieri», «1 percorso».

- **2026-11-30 — Slide di altezze diverse su telefono** (segnalato da Rubens): sotto i 960 px ogni slide era alta quanto
  il suo testo (a 375 px 598, 449, 449 e 494), e nelle più basse restava una fascia bianca sotto l'immagine, dove
  finivano i numeri, bianchi su bianco. Drupal ha il binario di Slick in flex, con le slide alte quanto la più alta, e
  `rows: 0`. Ora anche il child: `.slick-track` flex, slide e `sase-hero` che si allungano, `rows: 0` in
  `home-slider.js`. Provato con Playwright a 375, 518 e 1440 px, in italiano e in inglese: slide tutte alte uguali, e i
  numeri sopra l'immagine (rosso prima, verde dopo).
- **2026-11-30 — Nessun `<h1>` nella home**: chi naviga per titoli con lo screen reader non trovava il titolo della
  pagina. Drupal ha un `<h1>` «Home» nascosto alla vista; ora anche il child, con il titolo della pagina Home della
  lingua (test in `tests/home.php`).

Trovati dalla review interna del 30/11 (sessione di review su wp-forestas), ognuno con il suo test, rosso prima:

- **2026-11-30 — I testi della Home inglese non arrivavano su /en/** ([R13](overview.md#r13), [R14](overview.md#r14)):
  `forestas_home_text()` leggeva sempre la Home italiana, quindi un testo scritto nella Home inglese non aveva effetto e
  uno scritto nella Home italiana usciva anche su /en/, in italiano. Ora i testi vengono dalla Home della lingua
  corrente (`forestas_home_page_id()`); restano sulla Home italiana solo le scelte comuni (`forestas_home_option()`).
- **2026-11-30 — Ultimi contenuti diversi dagli elenchi**: un post fuori dalla categoria News entrava come news, e la
  regola degli eventi usava `meta_key` scritto in chiaro, che esclude gli eventi senza data. Ora le query sono quelle di
  `griglie.php` (`category_name` News, `forestas_ordine_eventi`).
- **2026-11-30 — Scelte comuni cancellate salvando la Home inglese**: l'overlay delle aree si validava e cancellava a ogni
  salvataggio, anche senza il campo nel modulo o senza gli overlay dell'app; i POI in evidenza cadevano tutti se la copia
  dei POI mancava. Ora si salvano solo con il campo nel modulo e con i dati per controllarli (`wmwp_poi_names()` del
  plugin, null senza copia: il child non legge più la copia dei POI da sé, [R16](overview.md#r16)).
- **2026-11-30 — Data del catasto spostata dai ricalcoli**: il child cancellava i conteggi del plugin per ricalcolarli, e
  «Dati del catasto al» diventava il giorno del ricalcolo (riga poi tolta, vedi «Modifiche ai requisiti», [R7](overview.md#r7)). Ora il plugin ricalcola da solo conservando la data (notes del
  plugin, «Decisioni»), il child non tocca le sue option, e la data si formatta con `wp_date()` (timestamp UTC: alle
  23:30 UTC del 30/11 in Italia è il 1 dicembre).

- **2026-11-30 — Focus della ricerca unica diverso da quello della home** (segnalato da Rubens): con il campo
  selezionato, `/cerca-nel-sito/` aveva, oltre alla cornice azzurra del contenitore, lo sfondo grigio `#F5F5F5` e un
  anello arancio di 2px (`#F59F1A`, 1,9:1 sul grigio) da `input:not([type="submit"]):focus` di Impreza, più forte della
  regola del child (`.wmwp-search .wmwp-search__input`). Ora `.wmwp-search .wmwp-search__field .wmwp-search__input:focus`
  toglie sfondo e anello: un solo indicatore, la cornice `#0089C7` di 3px (3,9:1), come in home. Provato con Playwright
  sul campo selezionato di home, home inglese e ricerca unica (rosso prima, verde dopo).

- **2026-11-27 — Etichette di Slick in inglese**: numeri dello slider («1 of 4») e frecce dei caroselli («Previous»,
  «Next») avevano il nome inglese anche sulla pagina italiana; Slick riscrive i numeri dopo `init` e a ogni cambio di
  slide. Ora le etichette tradotte vengono dal server e si rimettono dopo ogni passaggio di Slick.
- **2026-11-27 — Frecce dei caroselli sparite**: passate a Slick come oggetto jQuery non venivano aggiunte (Slick vuole
  una stringa HTML). Trovato con il giro del tasto Tab.
- **2026-11-27 — Id doppio `forestas-home-slider`**: lo avevano la sezione e la traccia dello slider (axe,
  `duplicate-id-aria`).
- **2026-11-27 — Card a foto piena su telefono**: il titolo bianco finiva fuori dalla foto, su fondo bianco (1:1).

Trovati dalla review dell'intero branch (ognuno con il suo test, rosso prima della correzione):

- **2026-11-27 — Avvisi con il nome come stringa**: la fascia degli avvisi andava in errore fatale (`reset()` su una
  stringa) e un nome solo italiano non aveva `lang="it"` sulla home inglese. Ora il nome passa da
  `forestas_dettaglio_testo_lingua()`, come nella pagina `/avvisi`, e un avviso senza `track_id` non ha link.
- **2026-11-27 — Due link della ricerca non portavano alla ricerca**: «area territoriale» e «attività» scendevano alle
  sezioni della home invece di aprire la ricerca unica, come chiede [R6](overview.md#r6). Ora i tre link portano a
  `forestas_search_url()`.
- **2026-11-27 — Indirizzo del pulsante di una slide**: il campo `type="url"` rifiutava un percorso relativo
  (`/itinerari/`) e bloccava il salvataggio della slide. Ora è un campo di testo con `inputmode="url"`.
- **2026-11-27 — Overlay e immagine della mappa sulla home inglese**: si leggevano dalla Home della lingua corrente,
  quindi la home inglese li perdeva; e il riquadro salvava qualunque indirizzo inviato dal modulo. Ora si leggono dalla
  Home italiana e si salva solo un overlay dell'app.
- **2026-11-27 — Punti di interesse sulla home inglese**: il child chiedeva la selezione con il codice `en` invece di
  quello di WPML (`en-us`), e il plugin non trovava l'indirizzo del dettaglio inglese (correzione anche nel plugin).
- **2026-11-27 — Blocco della sincronizzazione delle slide**: contava le slide pubblicate su Drupal, non quelle con
  «mostra nello slider»; una copia con slide pubblicate ma tutte nascoste svuotava lo slider senza bloccare.
- **2026-11-27 — Pulsanti delle slide verso il sito Drupal** (segnalato da Rubens): la 1078 portava a
  `https://www.sardegnasentieri.it/sentieri-per-attivita/4825`, la 1325 a `…/taxonomy/term/4710`, perché la riscrittura
  dei link conosceva solo i nodi. Ora `wpf_link_term_route()` (`link.php`) porta `/sentieri-per-attivita/<tid>` alla
  pagina Sentieri con `?activity=` e l'identifier del termine (campo `field_geohub_identifier` della copia Drupal, lo
  stesso che legge l'import dello shard: 4825 → `hiking`), e `/taxonomy/term/<tid>` di una tipologia dei «da sapere» alla
  sua pagina. Vale per tutti i testi importati: due «da sapere» ora portano a `/sentieri/?activity=accessible-trails`.
  Le view `itinerari-per-tipologia` e `poi-per-tipologia` restano verso Drupal (nessun link oggi). Test:
  `tests/slide-import.php`.
- **2026-11-30 — Numeri del catalogo diversi dalla pagina a cui portano** (trovato con Rubens): le card dei tipi di
  itinerario contavano anche i cammini con quel tipo (41 cammini su 52 ne hanno uno), mentre `/itinerari/` mostra solo
  gli itinerari: «Lunga percorrenza» diceva 94 e la pagina 58, «Passeggiate Geo-Minerarie» 32 e 3, «Itinerari dello
  Spirito» 1 e nessun risultato. Ora ogni card conta solo il tipo di percorso della sua pagina (`by_kind` del plugin);
  un tipo con soli cammini (Itinerari dello Spirito: il Cammino di Sant'Efisio) porta a `/cammini/` filtrata per quel
  tipo (Rubens: «ok best»). Stessa regola per le attività (solo sentieri), oggi senza differenze.
- **2026-11-27 — Testo invisibile nel pulsante della mappa interattiva**: al passaggio del mouse testo e fondo erano
  dello stesso colore (#D63D00). Il pulsante secondario della tavola, al suo posto, ha il testo #333 sull'arancio.
- **2026-11-27 — Etichetta della card grande dei POI su telefono**: a 375px cadeva nella parte chiara della sfumatura,
  4,15:1 nel punto più chiaro. Ora la sfumatura è piena 3rem sotto il bordo, prima del testo: oltre 12:1.
- **2026-11-27 — Pausa degli avvisi**: cambiava insieme etichetta e `aria-pressed`, e lo screen reader annunciava lo
  stato due volte. Ora l'etichetta è fissa e lo stato lo dice solo `aria-pressed`.
- **2026-11-27 — Due righe sbagliate nella howto della messa in opera**: con il plugin vecchio compaiono anche mappa
  interattiva e ultimi contenuti; le righe di log del plugin cominciano con «WP Package:».

## Decisioni

- **2026-11-30 — Lo slider si ferma quando il focus entra, e riparte solo con «Riprendi»** (Rubens: «ok best»):
  come dicono le linee guida W3C sui caroselli (WAI-ARIA Authoring Practices, «Carousel»). Prima, come Drupal, si
  fermava solo finché il focus restava dentro. Così chi usa la tastiera, o VoiceOver su un link o un pulsante della
  slide, non se la vede cambiare sotto. Non copre la lettura del solo testo della slide, che non prende il focus: lì
  resta il pulsante di pausa. Provato con Playwright (focus dentro e fuori: slide ferma; «Riprendi»: riparte) e con
  VoiceOver in Safari (sul link della slide, dopo 8 secondi il pulsante dice «Riprendi lo scorrimento dello
  slider»). *Scartato:* il comportamento di Drupal.

- **2026-11-30 — Tabelle delle slide obbligatorie nel controllo della copia** (review interna, secondo giro): le tabelle
  dell'immagine di sfondo, del titolo visualizzato e dell'ordine delle slide, e quella degli identifier dei termini,
  devono essere non vuote in ogni giro di `pagine`, non solo per le slide: una tabella vuota vuol dire copia in
  ricarica. Il rischio accettato: se un giorno su Drupal le slide fossero tutte cancellate, si fermerebbe anche la
  sincronizzazione di pagine, news, eventi e «da sapere», con il messaggio «tabella … vuota (copia in ricarica?)»; in
  quel caso le tre tabelle passano a `WPF_DRUPAL_TABLES_MAY_BE_EMPTY` di `drupal.php`. *Scartato:* metterle subito fra
  quelle che possono essere vuote, perché durante il reload una tabella delle slide vuota farebbe sincronizzare slide
  senza titolo o senza immagine.

- **2026-11-30 — Pulizie della review interna** (senza cambi di comportamento, verificate con le schermate della home
  identiche prima e dopo): `forestas_page_url()` unico per home e ricerca, con una query per chiave e lingua;
  `forestas_home_main_id()` e `forestas_home_wpml_lang()` al posto dei calcoli ripetuti; una sola mappa delle sezioni delle
  slide (`FORESTAS_SLIDE_SECTIONS` con la classe del filetto); `forestas_home_term_name()` sopra `wmwp_text()`; avvisi in
  home come «sigla · nome», come la pagina /avvisi; regole di `sase-btn`, form e layout di Drupal tolte da
  `home-slider.css` (la home non le usa più); colori di `home.css` che hanno una variabile del child (arancio, testi,
  bordo, fondo del campo, focus) sostituiti con la variabile. Negli script: la categoria delle slide si legge sempre in
  italiano (le chiavi delle sezioni sono italiane; oggi i termini non hanno l'inglese), le tabelle delle slide e degli
  identifier dei termini sono nel controllo d'integrità della copia (i campi facoltativi possono essere vuoti), e gli
  identifier per i link si leggono nella fase di lettura di `pagine.php`.

- **2026-11-27 — Esecuzione nella sessione principale** (Rubens): piano eseguito task per task dalla sessione, con una
  review dell'intero branch alla fine. *Scartato:* un subagente per task con revisore.
- **2026-11-27 — Tag Orchestrator non proposti** (Rubens: «ignora i tag»): nessun tag associato al ticket in questo
  lavoro.

- **2026-11-27 — `.env` dello shard uguali su dev e UAT** (Rubens: «non devono esserci differenze… e va fatto ora»):
  stesse 91 chiavi. Al dev mancavano `REGISTRO_CATASTALE_URL` (lo stesso di `.env-example`) e `APP_TIMEZONE`; a UAT
  `AWS_WMFE_URL`, `DB_SARDEGNASENTIERI_HOST`/`PORT` (i valori predefiniti), `FORESTAS_WEBSITE_URL`
  (`https://wp.forestas.uat.maphub.it`), `GEOHUB_DB_*` e `WM_PRINT_*` (token unico di Forestas). Tolta dal dev una
  `GEOHUB_URL` ripetuta con lo stesso valore; Horizon riavviato su tutti e due. Su UAT `FORESTAS_WEBSITE_URL` e la
  stampa valgono dal merge su main, che porta il codice che le legge.

- **2026-11-27 — Ordine delle card come la tavola, scritto nel child** (Rubens: «deve essere come il wireframe»):
  `FORESTAS_HOME_CARD_ORDER` in `inc/home.php`, con gli identifier dello shard delle tipologie che la tavola nomina. È un
  ripiego dichiarato: lo shard non ha un ordine per le attività, e quello dei tipi di itinerario (`sort_order`) è un
  altro. *Scartato:* l'ordine del filtro del `config.json`, che per le attività è quello in cui lo shard le trova.
- **2026-11-30 — Ordine delle card modificabile dalla redazione** (Rubens: «la 1 ok best»): nel riquadro «Contenuti
  della home» della Home italiana l'elenco delle card di ogni carosello con «Su» e «Giù», come i POI in evidenza, senza
  «Togli» (Rubens, 30/11: «la roba di "su giù" mettila anche per l'ordinamento delle card»); ogni riga ha la sua
  posizione in un campo nascosto, che lo script rinumera da 1 a N a ogni spostamento (meta `_forestas_home_card_order`,
  vale per tutte le lingue). Le card non ancora spostate vanno dopo, nell'ordine di `FORESTAS_HOME_CARD_ORDER`, che
  resta l'ordine di partenza; una tipologia nuova va in fondo. Il salvataggio accetta solo posizioni da 1 al numero di
  card e le rimette in fila, così due card non hanno mai la stessa posizione. *Scartato:* l'ordine dallo shard, che oggi
  non lo espone (Follow-up); le caselle numeriche della prima versione, sostituite il 30/11.
- **2026-11-27 — Contenitore del sito anche dove la tavola usa 18px di margine**: aree e mappa interattiva nella tavola
  sono larghe 1404px a 1440px, il catasto 1294px; la home usa per tutte le sezioni il contenitore del sito (1294px).

- **2026-11-30 — Mese minuscolo nelle date italiane, in tutto il sito** (Rubens: «ok best»): WordPress in italiano
  scriveva «23 Settembre 2026», la tavola «19 ottobre 2026». Il filtro `forestas_lowercase_months()` (`inc/contenuti.php`)
  su `wp_date` e `date_i18n` porta in minuscolo il nome del mese quando la lingua è l'italiano: vale per home, news,
  eventi, «da sapere» e dettagli; l'inglese resta «23 September 2026». *Scartato:* la regola solo in home, che avrebbe
  dato date diverse per lo stesso contenuto.

- **2026-11-30 — Un solo pulsante secondario in tutto il sito** (Rubens: «il bottone delle slide … fallo come quello
  della mappa interattiva, in generale vorrei che lo stile bottoni di quel tipo sia sempre unificato su tutto il sito»):
  la home usa `.forestas-pulsante` di `style.css`, lo stesso dei dettagli, della condivisione e delle news, e il
  pulsante della card della mappa delle aree del plugin ne prende le regole; tolte le quattro copie della home. La
  classe unica ha preso i valori del wireframe: testo #333 al passaggio (il #4D4D4D di prima era 3,97:1 sull'arancio,
  sotto WCAG 1.4.3, in tutto il sito), focus azzurro con l'anello bianco del wireframe, nessuna ombra ereditata (sul
  pulsante della slide c'era quella del testo dello slider). Sotto 768px resta largo quanto la colonna, come il
  `sase-btn` di Drupal. Controllati con gli stili calcolati: uguali in home e nel dettaglio, normali e al passaggio.

- **2026-11-30 — Scelta automatica dell'overlay con il nome di oggi** (Rubens: «si»): nella tendina «Aree della mappa»
  la prima voce era «Il primo overlay con aree», che non diceva cosa mostra la home; ora è «Automatica: il primo
  dell'app (al 30/11 «Aree geografiche»)», con il nome letto dal `config.json`.

- **2026-11-30 — Riquadro «Contenuti della home» raggruppato per sezione** (Rubens: «raggruppali meglio per sezione così è
  troppo confusionario»): un gruppo (`fieldset`) per sezione nell'ordine della home, con le etichette corte; foto,
  overlay, ordine delle card e scelta degli ultimi contenuti stanno nel gruppo della loro sezione e solo nella Home
  italiana, che è quella da cui la home li legge; nella Home inglese al loro posto una nota. Lo slider rimanda a «Slide
  della home».

## Messa in opera

### Dev, 30/11

- **Puntatore:** PR forestas #92, solo il gitlink di `wp-forestas` da `e2df49e` a `0b50698` (main di wp-forestas),
  squash su `develop` (`bf1ae1c`) dopo i test. Il deploy su dev (run 46418435653) è riuscito e ha lanciato
  `scripts/wordpress-up.sh`: plugin `b232d1d` (0.8.0, `.wpf-ref`), child 1.21.29.
- **Passi di [messa-in-opera-della-home.md](../../howto/messa-in-opera-della-home.md):**
  1. `applica --conferma`: `custom_posts_sync_option` di WPML e la Home inglese creata;
  2. `applica --pagine --conferma`: Home italiana con `[forestas_home]`, `post_name` della Home inglese; dopo, «nessuna
     differenza». Backup della configurazione sul server in `wp-forestas/backup/2026-11-30-123555` e `-123606`;
  3. `pagine --conferma`: 6 slide create (4 italiane, 2 inglesi: post 1246, 1249–1251, 1254–1255) e 2 «da sapere»
     aggiornate per i link riscritti (l'anteprima contava anche 2 news, alla conferma risultate invariate); 2 media
     mancanti della news 4606, già noti dal 06/11;
  4. `wmwp_detail_index( true )` e `wmwp_app_config_refresh`: stato della rete 776 (276 verdi, 423 gialli, 41 rossi),
     path della mappa delle aree pronti.
- **Controllo:** `/` e `/en/` rispondono 200 con tutte le sezioni; con Playwright, a 1440 e 390 px, nessun errore in
  console, nessuna immagine rotta, nessuno scorrimento orizzontale, 39 aree. Nessuna riga `WP Package:` nel log di PHP.
  Il controllo `esporta` + `git diff config/` non si fa sul server (solo pull): è verificato in locale.
- **Catasto con una sola card:** il `config.json` del dev, riscritto a metà dell'import notturno, aveva in
  `MAP.filters.activities` solo `hiking` (lacuna «I filtri delle attività spariscono di notte»). Rimedio a mano:
  `UpdateAppConfigJob::dispatchSync(1)` nello shard e `wmwp_app_config_refresh` su WordPress; tornate 10 attività e il
  carosello completo. Può ripetersi dopo ogni reset notturno finché lo shard non riscrive il file a fine import. Il
  01/12 la card era di nuovo una con lo shard già giusto: WordPress aveva riletto il `config.json` alle 06:39, durante
  il reset; rimedio `wp cron event run wmwp_app_config_refresh`.
- **Scelte della Home non fatte:** overlay delle aree e POI in evidenza restano automatici (primo overlay, «Aree
  geografiche»; POI più recenti con immagine). La scelta dei POI spetta alla redazione o a un'indicazione di Rubens.

### UAT, 01/12

- **Puntatore:** merge di `develop` in `main` di forestas (#100, `3b1e713`), con `wp-forestas` a `0b50698`. Il deploy ha
  ricreato `wordpress-forestasuat` alle 13:50 UTC: plugin `b232d1d` (`.wpf-ref`), child 1.21.29.
- **Passi della procedura**, come sul dev:
  1. `applica --conferma`: `custom_posts_sync_option` e Home inglese creata (backup `wp-forestas/backup/2026-12-01-141246`,
     quello per tornare indietro);
  2. `applica --pagine --conferma`: Home italiana con `[forestas_home]` e `post_name` della Home inglese (backup
     `-141306`); dopo, «nessuna differenza»;
  3. `pagine --conferma`: 6 slide create (4 italiane, 2 inglesi) e 2 «da sapere» aggiornate per i link riscritti; 2 media
     della news 4606 mancanti su Drupal (dal 27/10);
  4. `wmwp_app_config_refresh` e `wmwp_detail_index( true )`.
- **Controllo:** `/` e `/en/` rispondono 200 con slider (4 slide in italiano, 2 in inglese), ricerca, stato della rete,
  aree, mappa interattiva, 16 card nei due caroselli, 5 punti di interesse e 4 ultimi contenuti; nessuna riga
  `WP Package:` nel log. La fascia degli avvisi non c'è perché `api/v1/avvisi` di UAT è vuota (reset del mattino). Le
  card mostrano i sentieri senza km (l'indice dello shard dà 0 km, vedi Follow-up).
- **Stato della rete a 0:** il totale è 776, ma i tre numeri a semaforo sono 0, su UAT e sul dev. Lo stesso merge #100
  porta oc:9077, che dà agli stati gli identifier `validation-status-0…6` e `walkability-status-0…5`, mentre
  `forestas_network_group()` cerca ancora quelli vecchi (`walkable`, `validated`…). Lo sistema oc:9076.
- **Scelte della Home:** overlay e POI in evidenza automatici, come sul dev; i POI li sceglie la redazione nel pannello
  di UAT (gli id sono quelli dello shard di UAT).

## Follow-up

Lacune e migliorie dello shard emerse nel dialogo e nella challenge. Non sono state mandate a nessuno (Rubens, 27/11):
a fine lavoro si decide quali diventano ticket.

**Scrum del 30/11 (Giuseppe, Alessio, Rubens):** decisi per l'import: config.json riscritto dopo l'import con un
comando nello scheduler, alias inglesi dei POI, attività `trail`/`itinerary`/`walk` tolte, immagine opzionale delle
tassonomie in wm-package, aree da Geohub intere, attività fuse che restano tali con i nomi «Escursionismo» / «Hiking» e
«Trekking». Il ticket oc:9075, nato il 30/11 con tutte queste voci, dal 01/12 copre solo i nomi delle attività fuse
(«Attività fuse dello shard Forestas: hiking e trekking prendono il nome di una sola tipologia di Drupal»): le altre
restano decise, senza ticket. Decisi da
fare, in un secondo ticket su `config.json` e API: l'ordine dei termini (`sort_order`) pubblicato nel `config.json` e
l'ordinamento alfabetico della ricerca Elastic. Non si fanno: il filtro del dislivello (solo se lo chiede il cliente) e
la chiave stabile degli overlay.

- **Nome italiano dei nodi nati in inglese** (verificato il 30/11 sul dev, su UAT e nella copia Drupal di UAT) — l'import
  mette in `name.it` il titolo della lingua originale del nodo e ignora la traduzione italiana, per replicare le vecchie
  API (`languages()` in `app/Services/Import/Source/SardegnaSentieriDatabaseSource.php`, «sentiero 3636»). Ne sono
  toccati 16 nodi pubblicati: 2 POI e 14 sentieri; per esempio il POI 327 (nodo 1103) si chiama «Tonara town center, GAL BMG itinerary
  starting point» anche in italiano, invece di «Centro abitato di Tonara, partenza itinerario GAL BMG», ed è il primo
  POI della home di Drupal. Nel campo «POI in evidenza» si trova cercando il nome inglese («Tonara town»). Servirebbe:
  per `name.it` (e i testi per lingua) la traduzione italiana quando esiste, la lingua originale solo se l'italiano
  manca.
- **Descrizioni delle aree geografiche** — sul dev 34 descrizioni italiane su 39 finiscono con «...» (estratti
  troncati di Geohub) e nessuna ha l'inglese: la card dell'area le mostra così, in italiano anche sulla home inglese.
- **Immagini delle aree** — sul dev 4 aree non hanno `feature_image`: Mandrolisai, Marghine, Marmilla - Le Giare,
  Gerrei e bacini del Flumendosa. Le altre sono 400×200 perché l'import le prende già ridotte (verificato il 30/11): il
  `config.json` di Geohub (app 32) mette in `feature_image` del layer solo la versione 400×200 (per «Alta Gallura»
  `EcMedia/Resize/400x200/14633_400x200.jpg`), e `TaxonomyWhereLayersImportService` la copia così, tanto che sullo
  shard dev anche il file originale del media è 400×200. Su Geohub l'originale è 1920×1285 (`EcMedia/14633.jpg`, con le
  misure fino a 1440×500): servirebbe che l'import prendesse l'originale da `api/ec/media/<id>` e poi rifare l'import.
- **Km per tipologia** (verificato il 27/11 sul dev e su UAT) — nell'indice Elastic da cui il sito copia le tracce
  `distance` vale 0 per tutti i percorsi, su entrambi gli ambienti, per due cause diverse:
  - **dev:** `REGISTRO_CATASTALE_URL` è vuoto, e il registro fallisce a ogni giro («forestas.registro_catastale.url non
    è l'URL di un foglio Google», log dell'import del 27/11 alle 06:43). Nel database nessuna traccia ha la lunghezza
    in `manual_data`, e solo 3 su 774 l'hanno dal DEM;
  - **UAT:** il registro scrive la lunghezza in `manual_data` di 587 tracce (06:05:23), ma con SQL diretto, senza eventi
    del modello e senza reindex (`RegistroCatastaleTrackWriter`). L'unico reindex della giornata è quello della catena
    dopo il reset (`CalculateNearbyTracksJob` → `RegenerateTaxonomyWhereOutputsJob`), accodato in parallelo al
    registro, sincrono (`scout.queue` false), e ha letto le tracce prima della scrittura del registro. Esempio: la
    traccia 7 ha 6,59 km nel database e 0 nell'indice; `toSearchableArray()` oggi darebbe 6,59.

  Il 30/11 i km ci sono: nell'indice del dev 279 tracce su 776 hanno `distance`, su UAT 581 su 776 (API
  `api/v2/elasticsearch`); sul dev l'URL del foglio c'è e il registro ha girato alle 06:44 (log dell'import). La causa
  di UAT resta nel codice (`RegistroCatastaleTrackWriter` scrive con `DB::update`, senza reindex): i km dipendono
  dall'ordine in cui girano registro e reindex. Servirebbe un reindex delle tracce dopo la scrittura del registro.
  Le tracce fuori dal registro (195 su 776 su UAT) hanno i km solo dal DEM, che l'import non calcola apposta (oc:8641).
- **«Alte vie» e «Dorsali» come attività distinte** (già nel tag 692; verificato il 30/11 sulla copia Drupal di UAT e
  sullo shard) — su Drupal le tipologie sono quattro: Trekking (4827, 107 sentieri, nella tavola «Sentieri lunghi»),
  Dorsali (4831, 40), Hiking (4833, 539, nella tavola «Camminate giornaliere») e Alte vie (4825, 95). Le coppie hanno lo
  stesso `geohub_identifier`, e l'import ne fa un'attività sola: `trekking`, col nome «Dorsali…» (`source_id` 4831), con
  140 sentieri (Trekking o Dorsali, 7 con entrambe), e `hiking`, col nome «Alte vie» (`source_id` 4825), con 549
  (Hiking o Alte vie, 85 con entrambe). In home la card «Alte vie» dice quindi 549 e «Dorsali» 140; per le 9 card della
  tavola servono identifier distinti in Drupal o nell'import dello shard. Con le attività separate arriverebbero anche
  i nomi della tavola e di Drupal («Camminate giornaliere» per Hiking, «Sentieri lunghi» per Trekking): oggi `hiking`
  si chiama «Alte vie» e `trekking` «Dorsali escursionistiche a tappe (per esperti)», e il sito mostra i nomi dello
  shard (le due voci sui nomi unite a questa il 30/11).
  **Deciso il 30/11 (Rubens):** le fusioni restano; `hiking` si chiama «Escursionismo» / «Hiking» e `trekking`
  «Trekking» / «Trekking». Oggi i nomi li riscrive l'import a ogni giro dal termine Drupal del `source_id`
  (`applyTaxonomyNames()`), quindi servono nomi fissi nell'import; non si cambiano da Nova.
- **Chiave stabile degli overlay nel `config.json`** — vedi le note del plugin. Oggi non serve (verificato il 30/11):
  senza scelta la mappa prende il primo overlay del `config.json` (`wmwp_area_map()`), che è «Aree geografiche», e un
  indirizzo scelto che non si trova più ricade sul primo con una riga di log al giorno. Il solo rischio è un cambio
  dell'ordine degli overlay in Nova, e lo risolve la scelta nel riquadro della Home, non una chiave.
- **Icone delle attività** — nel set dello shard (`taxonomyIcons`) ci sono solo 4 attività su 10 (sentiero, itinerario,
  sentieri per tutti, sentieri didattici): le card di Alte vie, Turismo equestre, Mountain Bike, Dorsali e Nordic Walk
  non hanno icona (icone solo dallo shard, senza ripiego). Su Drupal ci sono tutte e 9 (verificato il 30/11): ogni
  tipologia punta (`field_classe_id_icona`) a un termine di «icone_sentieri_» con il nome in `field_classe_icona`
  (`hiking`, `trekking`, `mountain-bike`, `sentieri-didattici`, `sentiero-equestre`, `escursioni-esperti`, `passeggiate`,
  `per-tutti`, `sentieri-montagna`), e i disegni sono i simboli con lo stesso nome nello sprite del tema
  (`themes/custom/sardegnasentieri/icons-sprite/main.svg`). Servirebbe caricare i 9 SVG nel set dello shard e far
  scrivere all'import il nome in `taxonomy_activities.icon`; con le attività fuse `hiking` e `trekking` hanno due icone
  ciascuna su Drupal, e l'import deve sceglierne una. Si può fare anche senza codice (verificato il 30/11): la pagina
  `/icons-upload` del pannello (utenti Nova) carica l'`icons.json` intero, e in Nova il campo «Icona» dell'attività
  legge quel file; l'import scrive l'icona solo se il campo è vuoto (`resolveActivityByIdentifier()`) e il reset non
  tronca le attività, quindi la scelta resta.
- **Nomi inglesi dei tipi di itinerario** — nella copia delle tracce ci sono solo in italiano: la home inglese li
  mostra in italiano con `lang="it"`. Drupal ha l'inglese per 6 tipologie su 9. Si possono scrivere in Nova (verificato
  il 30/11): a ogni import `configure-taxonomy-terms` riallinea solo il nome italiano e l'icona (`align()`), e i
  termini non si troncano; il nome italiano invece non va cambiato in Nova, perché il comando lo rimette. In
  alternativa, l'inglese di Drupal nella lista del comando vale su tutti gli ambienti.
- **Foto della card a foto piena dei POI** — la copia dei POI del plugin conserva solo la miniatura 400×200, che a
  tutta card si vede sgranata.
- **Foto delle tipologie** (Rubens, 27/11) — nello shard le attività (`taxonomy_activities`) e i tipi di itinerario
  (`taxonomy_terms` sotto `itinerary-type`) non hanno immagini, e il `config.json` non le espone: l'import da Drupal
  dovrà portare la foto di ogni tipologia come immagine in evidenza. Finché manca, le card del catasto e del catalogo
  della home hanno il segnaposto delle card ([R10](overview.md#r10)). Le foto delle 7 attività del catasto però ci
  sono già (verificato il 30/11): sono le immagini del carosello «Attività» della home dell'app, in `HOME` del
  `config.json` (`box_type: horizontal_scroll`, `item_type: activities`, `image_url` per `res`), scritte in Nova
  (app, Config Home, «Horizontal Scroll Activities», campo «Image URL») come su Geohub, 400×200; sul dev puntano ai
  media di UAT. Il sito potrebbe usarle per le card del catasto; per i tipi di itinerario non c'è un carosello.
- **Ordine delle tipologie nello shard** (27/11, aggiornato il 30/11) — le attività non hanno un campo d'ordine; i tipi
  di itinerario hanno «Sort order» in Nova (`TaxonomyTerm`), ma né il `config.json` né la copia delle tracce lo
  espongono. La home ha l'ordine modificabile in WordPress; un ordine nello shard servirebbe alle app e ai filtri.
- **Titolo inglese del layer «Cammini di Sardegna»** (30/11) — nel `config.json` c'è solo l'italiano: la card dei cammini
  della home inglese lo mostra in italiano con `lang="it"`. Lo stesso per i layer «Sentieri», «Itinerari», «Sentieri
  Accessibili» e la label dell'overlay «Aree Catastali». Si scrivono in Nova (scheda «en» del layer, «Label» della
  Feature Collection 1) e restano: né l'import né `configure-layers` scrivono quei nomi; il comando riconosce i layer
  dal nome italiano, che quindi non va cambiato. Su Drupal ci sono «Trails», «Itineraries» (menu principale) e
  «Official Sardinian Paths» (termine 4728); per gli altri due l'inglese non c'è.
- **Minori della review rimandati** (27/11), da valutare a fine lavoro: conteggi e POI scelti non si ricalcolano quando
  cambia la configurazione del tema (filtri `wmwp_tracks_count_rules` e `wmwp_poi_selections`) ma alla scrittura
  successiva della copia; la categoria degli ultimi contenuti si riconosce dal nome italiano del termine; una news senza
  categoria e un evento senza data non hanno una regola dichiarata; l'icona dei cammini non è quella della tavola.
- **Identificatori italiani già presenti nel child e negli script** (27/11): il codice nuovo chiama funzioni e
  costanti esistenti con nomi italiani (`forestas_testo()`, `forestas_griglia()`, `wpf_drupal_nodo()`,
  `wpf_import_*`, `FORESTAS_TIPI_IMPORTATI`…); il controllo automatico degli identificatori le segnala a ogni file che
  le usa. Non sono state rinominate (refactor fuori dal ticket); i nomi nuovi di questo lavoro sono in inglese.
- **«Sentiero», «Itinerario» e «Cammini di Sardegna» fra le attività** (30/11) — l'import crea le attività `trail`
  (616 tracce), `itinerary` (160) e `walk` (52) dal tipo del tracciato (`TYPE_ACTIVITIES`, `CAMMINO_ACTIVITY_NAME` di
  `SardegnaSentieriImportService`), senza nome inglese; nel filtro «Attività» del sito e delle app sono doppioni del
  filtro «Tipo». Le card della home non le usano (tipo e numeri dai termini `route-type-*`); l'unico aggancio è
  l'icona della card dei cammini, letta da `walk` e oggi vuota. Nelle app compaiono solo come opzioni del filtro:
  wm-core (develop, 26/11) non usa quei tre identifier.

## Info per altri ticket

- **Filtro del dislivello** (30/11): su Drupal c'è, nelle pagine Sentieri e Sentieri per attività (faccette
  `_dislivello` e `dislivello_sentieri_per_attivita`, campo `field_dislivello_totale`). Per averlo: nello shard campi
  dell'app e blocco `track_ascent` in `MAP.filters` come la distanza (`identifier: ascent`); nelle app niente
  (wm-core mostra ogni `slider` e `ElasticsearchController` fa l'intervallo sul campo); nel sito una riga
  `[ 'from_config' => 'track_ascent' ]` in `forestas_search_track_facets()`. Il dato viene solo dal DEM: quello di
  Drupal (595 sentieri su 616, 160 itinerari su 160) si ignora apposta (oc:8641).
- **Valori che si cambiano da Nova senza codice** (30/11): estremi e nome del cursore della distanza (app 1,
  `filter_track_distance_*`; con min 0 arriva a 30 km), colore del layer «Sentieri Accessibili» su UAT (Properties,
  «color», `#e100ff` come sul dev), nomi inglesi di layer, overlay e tipi di itinerario, icone delle attività. L'elenco
  con le prove è nella pagina «Lacune dello shard».
- **Attività fuse e call** (30/11): nelle trascrizioni del 08/09, 17/09, 23/09, 16/10, 17/11 e 20/11 nessuno dice se
  l'unione di Alte vie con Hiking e di Dorsali con Trekking sia voluta; il 16/10 si sono decisi i nomi delle card
  («Sentieri lunghi», «Camminate giornaliere», senza l'inglese tra parentesi, da rivedere sul sito) e l'ordine
  «trekking e hiking». Il tag 692 la dà come «segnalato, non ora (17/11)». Ricerca fatta leggendo i Doc da Drive,
  con NotebookLM senza accesso.

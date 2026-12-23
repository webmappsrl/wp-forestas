> Ticket: oc:9214
> Overview approvata il 2026-12-23 · impronta `aba49976382bd32273668f510054375e6eee292d`

# Notes — News, Eventi e «Da sapere»: tag, tab, titoli, FAQ ed elenchi

## Modifiche ai requisiti

### 2026-12-23 — categoria e tag insieme, con lo stesso nome e lo stesso link nelle tre sezioni

La categoria stava nella testata, sopra il titolo, e i tag nella pagina senza un nome: non si capiva che fossero due cose
diverse. «Tipologia» era il nome di Drupal per le categorie dei «Da sapere»: fanno la stessa cosa di quelle delle news, quindi
hanno lo stesso nome e aprono l'elenco filtrato. Tolte anche le due eccezioni delle news: «Attività/comunicazione» portava alla
sua pagina, con gli stessi 18 contenuti, e «News» a tutte le news, come se il clic non facesse
niente. Nel codice e negli indirizzi resta `tipologia`. Le pagine delle singole categorie, con immagine e descrizione, ci sono
ancora: ci portano le schede e le pillole.

- **Requisito:** [R1](overview.md#r1)
- **Effetto:** modificato
- **Decide:** dev
- **Testo nuovo:**
  > Nel dettaglio di news, eventi e «Da sapere» la categoria e i tag del contenuto stanno insieme all'inizio della
  > pagina, con lo stesso aspetto nelle tre sezioni: due righe con il loro nome, «Categoria»
  > (o «Categorie», se sono più di una) e «Tag». La categoria è un'etichetta piena nel colore della sezione, i tag sono link
  > sottolineati. Una riga senza termini non si mostra. Ogni tag è un link all'elenco completo di quella sezione con il filtro
  > del tag acceso: «Tutte le news», «Eventi», «Tutti i Da sapere». Anche la categoria è un link all'elenco della sua sezione con il
  > filtro acceso: «Tutte le news» o «Tutti i Da sapere», senza eccezioni. Sopra il titolo di
  > news e «Da sapere» non c'è più niente; per un evento, che non ha categorie, resta il testo «Eventi».

### 2026-12-23 — pulsante verso «Tutti i Da sapere» e filtri uguali in ogni elenco

La pagina nuova si raggiungeva solo da un tag. Il pulsante sta nel codice perché in produzione `config/pagine.json` non viene
scritto sulle pagine. La voce scelta di un filtro andava in fondo al gruppo, come su Drupal, e finiva sotto «Mostra di più»; e
una voce nuova prendeva il posto di quella scelta nello stesso gruppo, anche se le voci hanno una casella. I filtri avevano poi
opzioni diverse per pagina, prese da Drupal: in «Tutte le news» i tag erano senza numero, e solo lì gli anni erano in ordine di
data. Le opzioni non ci sono più, e l'elenco degli enti segue le stesse regole. Mancava infine il campo
di ricerca che la pagina «Sentieri» ha sopra l'elenco.

- **Requisito:** [R2](overview.md#r2)
- **Effetto:** modificato
- **Decide:** dev
- **Testo nuovo:**
  > C'è una pagina nuova, «Tutti i Da sapere», in italiano e in inglese: tutti i «Da sapere», dal più
  > recente, con le stesse card e la stessa colonna dei filtri di «Tutte le news», e i filtri «Categoria» e «Tag». Una pagina
  > oltre l'ultima dà 404. Ci porta un pulsante in fondo alla pagina «Da sapere», accanto a «Scopri altro su come organizzare
  > l'escursione»; le altre tre schede hanno solo il loro pulsante. Anche «Tutte le news» ha il filtro «Categoria». Negli
  > elenchi di news ed eventi il filtro dei tag si chiama «Tag» e quello delle categorie «Categoria». In ogni gruppo di
  > filtri si possono scegliere più voci: quelle dello stesso gruppo si sommano e i gruppi si combinano, come nella ricerca dei
  > sentieri. Le voci scelte sono le prime del gruppo; poi gli anni vanno dal più recente e le altre voci da quella con più
  > contenuti. Accanto a ogni voce c'è il numero di contenuti. Sopra l'elenco c'è un campo di ricerca come quello dei
  > sentieri, che cerca nei contenuti dell'elenco e si combina con i filtri. Vale in ogni elenco: news, eventi, «Da sapere» ed enti. La pagina
  > nuova e i filtri nuovi arrivano in produzione con il rilascio, senza passi a mano sui contenuti.

### 2026-12-23 — «Categorie» anche nel pannello dei «Da sapere»

- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Decide:** dev
- **Testo nuovo:**
  > Un tag, una categoria delle news o una categoria dei «Da sapere» si crea dal pannello solo con il
  > nome italiano e quello inglese, tutti e due obbligatori: il termine nasce già tradotto. Si crea dalla pagina «Tag» o
  > «Categorie» del menu della sua sezione, non mentre si scrive un contenuto: lì si scelgono quelli che ci sono, e un tag che
  > non esiste non viene creato, con un avviso che lo dice e porta alla pagina giusta. Una categoria nuova delle news ha già
  > «News» come genitore. I termini che esistono già e quelli creati dalla sincronizzazione non cambiano.

## Divergenze dal piano, task per task

- **Task 1.** `FORESTAS_ITEMS_PER_PAGE` vale anche per la ricerca del sito e per le pagine delle aree, che erano già a 12. Si
  aggiornano `tests/entes-route.php` e `tests/carte.php`, con attese a 9 per pagina, e non `tests/entes-view.php`. Le etichette
  dei filtri cambiano anche in `config/pagine.json`, perché il file dica quello che si vede. Da lì spariscono anche le opzioni
  `numeri` e `ordine`: quelle ancora salvate nelle pagine non si leggono. In `inc/griglie.php` ci sono poi le funzioni comuni
  a tutti gli elenchi, enti compresi: valori dall'indirizzo (`forestas_filter_request_values()`), ordine delle voci
  (`forestas_filter_sort()`), «Filtri attivi» (`forestas_active_filters()`) e campo di ricerca
  (`forestas_list_search_form()`, con `tests/list-search.php`). Il perché è in «Modifiche ai requisiti».
- **Task 2.** Categoria e tag stanno insieme in un blocco all'inizio della pagina, `forestas_terms_html()`, al posto di
  `forestas_tags_html()` e dei link nella testata. Non c'è `FORESTAS_CATEGORY_PAGES`: nessuna categoria fa eccezione, e quelle
  dei «Da sapere» aprono l'elenco filtrato e non la loro pagina. Il perché è in «Modifiche ai requisiti».
- **Task 3.** Aggiunta la rigenerazione delle regole degli indirizzi al primo 404 con una versione vecchia: senza, dopo il
  rilascio «Tutti i Da sapere» avrebbe dato 404 finché qualcuno non apriva il pannello. Il percorso di navigazione è una
  funzione sola, `forestas_breadcrumb()`, estratta da quella delle pagine.
- **Task 6.** Le schede scorrono anche seguendo il focus della tastiera (`assets/js/schede.js`): a 320px l'ultima restava
  tagliata sul bordo. Restano a 16px anche sotto 860px, dove 1rem di Impreza è 14px.
  La stessa pulizia dei titoli vuoti serve ora anche ai testi dei dettagli del catasto (`inc/dettaglio.php`), che ne avevano
  una loro, meno completa.
- **Task 7.** «Modifica rapida» si ferma prima di salvare se c'è un termine sconosciuto: risponde senza ricaricare la pagina,
  quindi l'avviso previsto dal piano si sarebbe visto solo alla pagina dopo.

## Bug trovati

- `tests/home.php` e `tests/editor-save-other-post.php` falliscono in locale già prima di questo lavoro, come annotato in
  oc:9211. Il secondo pubblica slide senza testo, che da oc:9201 è obbligatorio e le tiene in bozza (dedotto dal codice).
- **Trovati dalle due review di agenti senza contesto** (nessun bloccante) e corretti, con un test visto fallire prima:
  - il redirect al primo 404 portava alla home invece di ripetere la pagina chiesta;
  - la voce «News» del filtro «Categoria» non filtrava: la categoria in cima e una sua sottocategoria hanno lo stesso slug,
    e WPML riduce ogni ricerca per slug a un termine solo;
  - la tipologia «GPS, GPX, GIS e cartografia» si perdeva a ogni salvataggio di uno dei suoi 12 contenuti: WordPress divide
    i nomi alle virgole. Il difetto c'era già; ora il termine passa come slug;
  - con il pannello su «Tutte le lingue» una categoria nuova andava sotto la «News» inglese;
  - un invio senza accesso poteva lasciare un avviso nel database.
- **Trovato dalla review sul branch intero** (agente senza contesto, un bloccante) e corretto: tradurre un termine che c'è già
  dal link «aggiungi traduzione» di WPML veniva rifiutato come se fosse un termine nuovo. WPML disabilita il campo
  dell'originale, che quindi non si invia: arriva solo `icl_trid`. Il test simulava un invio che da quel link non arriva mai.
- **Trovato nel browser:** senza il nome inglese l'errore compariva solo in cima al modulo, fuori dalla vista. Con il codice
  `empty_term_name` WordPress segna in rosso il campo vuoto.

## Decisioni

- **Esecuzione:** in sessione, task per task, con la review di un agente senza contesto alla fine, ripetuta sulle correzioni. Dopo il primo commit, un altro
  agente senza contesto ha rivisto il branch intero: un bloccante e quattro pulizie al primo giro, niente al secondo.
- **Verifiche del 23/12/2026, in locale:**
  - 15 pagine a 320, 768, 1280 e 1920px, in italiano e in inglese: tutte 200, nessuno scorrimento orizzontale, elenchi di 12
    con le righe piene, link di tag e schede di almeno 24px.
  - Ogni link di tag e categoria apre, nelle due lingue, un elenco che contiene il contenuto di partenza.
  - Senza spunte «In evidenza» l'ordine dei «Da sapere» è quello di prima.
  - Pannello da redattore: creazione di tag e categoria con l'inglese, nome mancante, nome inglese già usato, pannello in
    inglese, tag sconosciuto nelle tre modifiche, «In evidenza» copiata sulla traduzione, numero delle schede. Dati di prova
    cancellati.
  - Le stesse prove rifatte in Chrome da redattore dopo la review: numero delle FAQ (51 rifiutato, 3 nelle due lingue), «In
    evidenza», tag e categorie con l'inglese obbligatorio, tag inventato non aggiunto, clic sul tag, traduzione di un tag che
    c'è già. Dati rimessi com'erano.
  - Tastiera: focus visibile su tag e schede, Invio apre l'elenco filtrato. Contrasti: titoli 15:1, tag 8,5:1, etichetta della
    categoria almeno 5,2:1, focus 3,4:1.
  - VoiceOver in Safari: «elenco Categoria 1 elemento, link progetti», «elenco Tag 3 elementi, link …», «Pagina attuale, link Come organizzare
    l'escursione», filtro acceso «link Remove filter Tag: sentieri»; con due voci scelte «link Togli il filtro: Come vestirsi 11
    risultati»; campo di ricerca «Cerca in Da sapere campo testo ricerca».
  - Filtri e ricerca con clic veri, in italiano e in inglese, a 1280 e 320px: più voci, combinazione con il testo, voce tolta una
    per una, testo che non trova niente, pagina oltre l'ultima 404. Il campo ha gli stessi stili di quello di «Sentieri».
  - L'elenco degli enti solo con i test e con dati finti in memoria: in locale mancano quelli dello shard e la pagina dà 503.

## Follow-up

- **Su dev, dopo il merge:** `/enti/` con due «Argomenti» scelti e con un testo cercato, che in locale non si può aprire.
- **Il campo di ricerca degli elenchi** cerca con «Cerca» o Invio, non mentre si scrive come in «Sentieri»: l'elenco lo
  compone il server.
- **Una voce scelta che non ha contenuti con gli altri filtri accesi** non si vede nella colonna, ma resta in «Filtri attivi», da
  dove si toglie. Era già così.
- **«Modifica rapida» mostra l'avviso senza il link** alla pagina «Tag»: WordPress toglie l'HTML da quella risposta. Il testo
  nomina la pagina.
- **Nel riquadro «Categorie» dei «Da sapere» il termine «GPS, GPX, GIS e cartografia» si vede come tre voci:** lo divide WordPress. Il dato è
  salvo; per vederlo intero basta togliere le virgole dal nome.
- **Dopo il rilascio,** in produzione: `/tutti-i-da-sapere/` in italiano e in inglese, e i link dei tag sulle pagine inglesi,
  dove i termini sono tradotti (in locale no).

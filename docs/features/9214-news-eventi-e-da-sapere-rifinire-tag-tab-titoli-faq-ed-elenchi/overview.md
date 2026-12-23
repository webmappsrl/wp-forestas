> Ticket: oc:9214
> Stato: chiusa il 2026-12-23 · approvata il 2026-12-23

# News, Eventi e «Da sapere»: rifinire tag, tab, titoli, FAQ ed elenchi

## Cosa cambia

Sei rifiniture nelle sezioni News, Eventi e «Da sapere» del sito:

- i tag e le categorie nel dettaglio di un contenuto stanno insieme all'inizio della pagina e sono link all'elenco della sua
  sezione, già filtrato; i «Da sapere», che un elenco completo non l'avevano, ne ricevono uno;
- in ogni elenco i filtri funzionano allo stesso modo, con più voci insieme e il numero accanto a ognuna, e sopra c'è un campo
  di ricerca;
- le tab delle sezioni si leggono come un menu, non come parte del testo;
- i titoli dentro la descrizione hanno la barra nel colore della sezione, come i titoli del dettaglio del catasto;
- la redazione sceglie dal pannello quante voci mostrano le schede «Norme di comportamento» e «FAQ», e quali «Da sapere»
  vengono per primi;
- tutti gli elenchi paginati mostrano 12 elementi per pagina.

In più, chi crea un tag o una categoria scrive subito anche il nome inglese.

## Perché

Nella call di formazione del 21/12/2026 il referente della redazione ha spiegato che usa i tag per collegare contenuti di
sezioni diverse: il caso tipico è vedere tutti gli avvisi di interruzione dei sentieri. I tag non portavano da nessuna
parte. Le tab di «Da sapere» sembravano parte del testo; i titoli dentro la descrizione non si distinguevano; la scheda FAQ
mostrava sempre le ultime 6 per data; le paginazioni a 9 e a 10, nate dalla griglia del sito precedente, lasciavano righe
incomplete.

## Punto di partenza

- **Tag:** `post_tag` vale per news, eventi e «Da sapere», ma si vede solo nelle news, come testo (`[forestas_news]` in
  `inc/news.php`). Nel sito locale i tag usati sono 112, di cui 8 in più di una sezione; hanno almeno un tag 42 news su 95,
  5 eventi su 11 e 51 «Da sapere» su 74.
- **Tag nel pannello:** da oc:9152 chi non è amministratore non può mettere i tag ai «Da sapere» (`inc/editor-boxes.php`),
  perché «la pagina non li mostra».
- **Creare un termine:** si può fare dalla pagina del termine e dal riquadro del contenuto; nessuno dei due chiede l'inglese.
  Senza traduzione, il sito inglese mostra il nome italiano. Una categoria creata fuori da «News» non è riconosciuta: non
  compare sopra il titolo né nei filtri.
- **Categorie:** sopra il titolo c'è la sottocategoria della news o la tipologia del «Da sapere», come testo
  (`[forestas_testata]` in `inc/pagine-statiche.php`). Le tipologie hanno già la loro pagina
  (`taxonomy-tipologia_da_sapere.php`). Delle sei sottocategorie delle news, «Attività/comunicazione» ha già
  `/attivita-e-comunicazioni/`, con le stesse 18 news; un'altra si chiama «News», come la sezione, e la usano 15 news su 95.
- **Elenchi con i filtri:** `/tutte-le-news/?tag=` ed `/eventi/?tag=` funzionano già, anche in produzione, ma il filtro dei tag
  si chiama «Tipologia» e nessun link lo usa. «Tutte le news» non ha il filtro per categoria, che il codice sa già fare
  (`forestas_filtri_campi` in `inc/griglie.php`).
- **«Da sapere»:** non hanno un elenco completo, solo la pagina di ogni tipologia, senza filtri. Dei 112 tag, 91 sono usati
  solo lì.
- **Tab:** `nav.forestas-schede` (`inc/news.php`, `style.css`), testo a 14px, filetto di 3px sotto quella aperta. Sotto 860px la
  fila scorre in orizzontale.
- **Titoli:** la barra c'è solo nel catasto (`.wm-dettaglio .wm-sec__h`): 4px a sinistra nel colore del tipo, fondo chiaro
  dello stesso colore, testo nero.
- **Schede di «Da sapere»:** 4, 6 e 6 voci, scritte in `config/pagine.json`, per data.
- **«In evidenza»:** c'è solo per news ed eventi. I «Da sapere» hanno «Sempre in cima» (`menu_order`), arrivato dal sito
  precedente: ordina solo la pagina della tipologia e non si cambia dal pannello.
- **Elementi per pagina:** tipologie dei «Da sapere» e avvisi 10; «Tutte le news», enti, sentieri, itinerari e cammini 9;
  «Attività e comunicazioni» ed eventi 8; punti di interesse, aree e ricerca 12.
- **`config/pagine.json` in produzione:** lo scrive sulle pagine solo `bin/wordpress-config.sh pagine`, che con
  `DRUPAL_SYNC=off` non scrive. Un numero cambiato lì non arriva in produzione.

## Requisiti

- <a id="r1"></a>**R1** — Nel dettaglio di news, eventi e «Da sapere» la categoria e i tag del contenuto stanno insieme all'inizio della
  pagina, con lo stesso aspetto nelle tre sezioni: due righe con il loro nome, «Categoria»
  (o «Categorie», se sono più di una) e «Tag». La categoria è un'etichetta piena nel colore della sezione, i tag sono link
  sottolineati. Una riga senza termini non si mostra. Ogni tag è un link all'elenco completo di quella sezione con il filtro
  del tag acceso: «Tutte le news», «Eventi», «Tutti i Da sapere». Anche la categoria è un link all'elenco della sua sezione con il
  filtro acceso: «Tutte le news» o «Tutti i Da sapere», senza eccezioni. Sopra il titolo di
  news e «Da sapere» non c'è più niente; per un evento, che non ha categorie, resta il testo «Eventi».
  - Verifica: [term-links.php](../../../themes/forestas-child/tests/term-links.php) › `news: riga «Categoria» con il suo link`
  - Verifica: [term-links.php](../../../themes/forestas-child/tests/term-links.php) › `categoria di un «da sapere»: Tutti i Da sapere filtrati`
- <a id="r2"></a>**R2** — C'è una pagina nuova, «Tutti i Da sapere», in italiano e in inglese: tutti i «Da sapere», dal più
  recente, con le stesse card e la stessa colonna dei filtri di «Tutte le news», e i filtri «Categoria» e «Tag». Una pagina
  oltre l'ultima dà 404. Ci porta un pulsante in fondo alla pagina «Da sapere», accanto a «Scopri altro su come organizzare
  l'escursione»; le altre tre schede hanno solo il loro pulsante. Anche «Tutte le news» ha il filtro «Categoria». Negli
  elenchi di news ed eventi il filtro dei tag si chiama «Tag» e quello delle categorie «Categoria». In ogni gruppo di
  filtri si possono scegliere più voci: quelle dello stesso gruppo si sommano e i gruppi si combinano, come nella ricerca dei
  sentieri. Le voci scelte sono le prime del gruppo; poi gli anni vanno dal più recente e le altre voci da quella con più
  contenuti. Accanto a ogni voce c'è il numero di contenuti. Sopra l'elenco c'è un campo di ricerca come quello dei
  sentieri, che cerca nei contenuti dell'elenco e si combina con i filtri. Vale in ogni elenco: news, eventi, «Da sapere» ed enti. La pagina
  nuova e i filtri nuovi arrivano in produzione con il rilascio, senza passi a mano sui contenuti.
  - Verifica: [da-sapere-archive.php](../../../themes/forestas-child/tests/da-sapere-archive.php) › `griglia: 12 contenuti, dal più recente`
  - Verifica: [list-search.php](../../../themes/forestas-child/tests/list-search.php) › `la ricerca tiene i filtri scelti`
  - Verifica: a mano — agente, 2026-12-23: filtri e ricerca con clic veri nel browser, in italiano e in inglese, a 1280 e 320px.
    L'elenco degli enti è provato solo con i test e con dati finti: va guardato su dev
- <a id="r3"></a>**R3** — Le tab di «Da sapere» e di News hanno un testo di almeno 16px; quella aperta ha il grassetto, il fondo
  chiaro e il filetto nel colore della sezione. A 320px di larghezza scorre la fila delle tab, non la pagina.
  - Verifica: a mano — agente, 2026-12-23: tab di News e «Da sapere» a 320, 768, 1280 e 1920px: testo a 16px, a 320px scorre la fila e non la pagina
- <a id="r4"></a>**R4** — Tutti i titoli dentro la descrizione di news, eventi e «Da sapere» hanno il testo nero, la barra a
  sinistra e il fondo chiaro nel colore della sezione, come nel catasto: news `#C2410C`, eventi `#1271B7`, «Da sapere»
  `#0F6E6A`. La dimensione del testo di ogni livello non cambia, e un titolo vuoto non si vede. Restano come sono i titoli
  degli accordion, degli allegati e dei collegamenti, e le pagine di testo del sito.
  - Verifica: [content-headings.php](../../../themes/forestas-child/tests/content-headings.php) › `titolo vuoto tolto: `
  - Verifica: a mano — agente, 2026-12-23: colore, barra e fondo dei titoli nelle tre sezioni; contrasto del testo 15:1
- <a id="r5"></a>**R5** — Nel menu «Da sapere» del pannello c'è la voce «Schede», aperta a editor e amministratori: un numero
  per «Norme di comportamento» e uno per «FAQ», da 1 a 50, che valgono in italiano e in inglese. Finché nessuno li cambia
  restano 6. Un rilascio o la sincronizzazione non li riscrivono. «Come organizzare l'escursione» resta a 4.
  - Verifica: [tab-counts-admin.php](../../../themes/forestas-child/tests/tab-counts-admin.php) › `FAQ in inglese: 10 voci`
  - Verifica: [tab-counts-admin.php](../../../themes/forestas-child/tests/tab-counts-admin.php) › `1 e 50 sono validi`
- <a id="r6"></a>**R6** — Anche i «Da sapere» hanno il riquadro «In evidenza». Quelli in evidenza vengono per primi, sia nelle
  schede sia nella pagina della tipologia; fra loro comanda la data, dal più recente. Al rilascio nessun «Da sapere» è in
  evidenza e l'ordine di schede e pagine è quello di prima; i «Sempre in cima» restano dove sono, solo nella pagina della
  tipologia, dopo quelli in evidenza. La spunta messa sull'italiano vale anche per l'inglese, e la sincronizzazione non la
  tocca. Il riquadro spiega dove si vede l'effetto, perché per le news la stessa spunta fa un'altra cosa.
  - Verifica: [da-sapere-featured.php](../../../themes/forestas-child/tests/da-sapere-featured.php) › `scheda senza spunte: per data, tutti`
  - Verifica: [da-sapere-featured.php](../../../themes/forestas-child/tests/da-sapere-featured.php) › `scheda: fra due in evidenza prima il più recente`
- <a id="r7"></a>**R7** — Tutti gli elenchi paginati mostrano 12 elementi per pagina: tipologie dei «Da sapere», «Tutte le
  news», «Attività e comunicazioni», eventi, sentieri, itinerari, cammini, enti, avvisi e «Tutti i Da sapere»,
  oltre a punti di interesse, aree e ricerca che lo sono già. Il numero è lo stesso su desktop, tablet e telefono, e a ogni
  larghezza il numero di colonne divide 12: una pagina piena non lascia spazi vuoti in fondo alla griglia. Può restarne
  solo nell'ultima pagina, quando i contenuti rimasti non bastano. I numeri accanto ai filtri contano tutti i contenuti, non
  i primi 12. Il numero vale anche in produzione, con la sincronizzazione spenta.
  - Verifica: [page-grids.php](../../../themes/forestas-child/tests/page-grids.php) › `tipologie, enti e avvisi: 12 per pagina`
  - Verifica: a mano — agente, 2026-12-23: 15 pagine a 320, 768, 1280 e 1920px, righe piene in ogni pagina intera
- <a id="r8"></a>**R8** — [UX] Tab, tag e categorie rispettano WCAG 2.2 AA: focus visibile, area cliccabile di almeno 24 × 24px,
  contrasto del testo di almeno 4,5:1, link riconoscibili non solo dal colore. VoiceOver legge i tag come un elenco di link e
  dice qual è la tab aperta.
  - Verifica: a mano — agente, 2026-12-23: tastiera, contrasti e VoiceOver in Safari su tag, categorie, tab, filtri e campo di ricerca
- <a id="r9"></a>**R9** — I redattori mettono e tolgono i tag dei «Da sapere» dal pannello, come per news ed eventi.
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `editor: «Tag» in «Modifica rapida» di tutti e tre`
- <a id="r10"></a>**R10** — Un tag, una categoria delle news o una categoria dei «Da sapere» si crea dal pannello solo con il
  nome italiano e quello inglese, tutti e due obbligatori: il termine nasce già tradotto. Si crea dalla pagina «Tag» o
  «Categorie» del menu della sua sezione, non mentre si scrive un contenuto: lì si scelgono quelli che ci sono, e un tag che
  non esiste non viene creato, con un avviso che lo dice e porta alla pagina giusta. Una categoria nuova delle news ha già
  «News» come genitore. I termini che esistono già e quelli creati dalla sincronizzazione non cambiano.
  - Verifica: [term-names-admin.php](../../../themes/forestas-child/tests/term-names-admin.php) › `stesso nome nelle due lingue: due termini collegati`
  - Verifica: [term-names-admin.php](../../../themes/forestas-child/tests/term-names-admin.php) › `Scrivi anche il nome in inglese.`
  - Verifica: a mano — agente, 2026-12-23: in Chrome da redattore, tag e categorie creati, usati in un contenuto e tradotti

## Rischi

Ancora aperti dopo il lavoro:

- **Un tag mostra una sezione sola.** Dal tag di una news si vedono le news, non gli eventi o i «Da sapere» con lo stesso tag.
  Nei dati locali succede per 8 tag su 112 (per esempio «pericolo»: 1 news e 5 «Da sapere»). Accettato: in cambio si usano
  gli elenchi con i filtri che c'erano già, senza pagine doppie. Scritto nella knowledge 8759.
- **Il caso degli avvisi dipende dai tag.** Al 23/12/2026 le news sulle interruzioni hanno tag diversi («pericolo», «alert»,
  «segnalazione», «attività sulla R.E.S.»): si vedono insieme scegliendoli tutti nel filtro, o con uno solo se la redazione usa
  sempre lo stesso. Ci sono anche tag doppi («sentiero» e «sentieri») e uno scritto come elenco («zaino; accessori; …»). Il
  codice non li corregge: va detto nella risposta al ticket.
- **Un testo usato come titolo:** in una news del sito in produzione una citazione di 793 caratteri è scritta come titolo 3 e
  diventa un blocco colorato. La corregge la redazione: va detto nella risposta al ticket.
- **Tag digitati nel contenuto:** chi è abituato a creare un tag al volo deve passare dalla pagina «Tag». Va detto nella
  risposta al ticket e nella guida della redazione.
- **Scelte solo nel database:** spunte e numeri delle schede non stanno in `config/`, come i valori di «Footer e social»: li
  salva solo il backup del database. Scritto nella knowledge 8760.
- **Controlli dopo il merge:** `/enti/` su dev; in produzione i link di tag e categorie sulle pagine inglesi, dove i termini sono
  tradotti (in locale no). Scritti nei follow-up di [notes.md](notes.md#follow-up).
- **Rilascio:** `forestas` punta a un `wp-forestas` precedente a oc:9211. Il primo rilascio di questo ticket porta online
  anche quello.
- [UX] **Titoli usati per l'aspetto:** se un testo salta dal titolo 2 al titolo 4, la barra lo rende più evidente ma non lo
  corregge.

## Out of scope

- La scheda FAQ resta un elenco di titoli: in call si è deciso di non trasformarla in domande e risposte apribili.
- Togliere «Titolo 1» dall'editor: è in oc:9212.
- Le pagine dei termini che WordPress crea da sé (`/news/tag/…`, `/news/category/…`) restano come sono: nessun link le usa.
- Le etichette sulle card restano testo: il link è quello della card.

## Moduli toccati

Tutti in `wp-forestas`. Nel tema child `themes/forestas-child`:

- `inc/term-links.php` (nuovo), `inc/news.php`, `inc/eventi.php`, `inc/da-sapere.php`, `inc/contenuti.php`,
  `inc/pagine-statiche.php`: categoria, tag, tab, schede e titoli; `inc/dettaglio.php`: titoli vuoti tolti con la stessa funzione;
- `inc/griglie.php`, `inc/search.php`, `inc/accordion.php`, `assets/js/filtri.js`, `assets/js/schede.js`: filtri, campo di ricerca,
  12 per pagina;
- `archive-da_sapere.php` (nuovo): «Tutti i Da sapere»;
- `inc/tab-counts-admin.php` e `inc/term-names-admin.php` (nuovi), `inc/pagine-statiche-admin.php`, `inc/editor-boxes.php`: pannello;
- `inc/listings.php`, `inc/entes.php`, `templates/entes-list.php`, `inc/notices.php`, `inc/carte.php`: elenchi del catasto, enti,
  avvisi e aree;
- `functions.php`, `style.css`, `tests/`.

Fuori dal tema: `config/pagine.json`, `CLAUDE.md`, `docs/knowledge/` (8759, 8760, 8990, 9000, 9003, 9197) e
`docs/howto/ricreare-wordpress-da-zero.md`. Niente in `wp-package` né nel codice di `forestas`.

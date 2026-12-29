> Ticket: oc:9239
> Stato: chiusa il 2026-12-29 · approvata il 2026-12-29

# Sito e catasto restano su anche quando i bot aprono i filtri

## Cosa cambia

- Nelle cinque liste con i filtri (news, eventi, «Da sapere», attività e comunicazioni, enti) le voci non sono più link. Chi visita
  il sito le vede e le usa come prima; un bot non trova più altre liste da aprire.
- Gli indirizzi filtrati che i bot conoscono già ricevono una pagina leggera, senza avviare WordPress.
- Se WordPress è sovraccarico per un altro motivo, il catasto continua a funzionare.
- I bot che si dichiarano, tolti quelli dei motori di ricerca, hanno una quota di WordPress tutta loro: non tolgono spazio a chi
  visita il sito.

## Perché

Il 26 e il 27/12/2026 sito e catasto sono rimasti irraggiungibili per ore. La prima interruzione, la mattina del 26, aveva
un'altra causa, già risolta. Le altre le hanno provocate dei bot che aprivano le combinazioni dei filtri: 1,1 milioni di liste
filtrate nel solo 27/12, quasi tutte di news e «Da sapere».

Ogni voce di un filtro è un link a un'altra lista, che contiene altri link. I tag si sommano, quindi le voci non finiscono quasi
mai e le combinazioni sono praticamente infinite. La ricerca dei sentieri ha i filtri nell'indirizzo come le liste, ma le sue voci
sono caselle da spuntare: un bot non trova indirizzi da seguire, e il 27/12 i suoi indirizzi filtrati sono stati aperti 96 volte.

Le difese messe a mano il 26 e il 27/12 sono provvisorie. Il sito e il catasto devono reggere da soli, senza interventi, se i bot
tornano.

## Punto di partenza

- **Voci dei filtri:** `forestas_filtri_colonna()` in `inc/griglie.php` scrive ogni voce come link, con i filtri già scelti più il
  suo. La usano le griglie e l'elenco degli enti (`templates/entes-list.php`). Sono link anche le ✕ di «Filtri attivi»
  (`forestas_active_filters()`).
- **Nomi nell'indirizzo:** `FORESTAS_FILTER_FIELDS` (`tipologia`, `tag`, `anno`) e `FORESTAS_ENTES_TYPE_PARAM` (`argomento`). Da qui
  nascono le regole di `robots.txt`. Nel codice delle statistiche, che sta in Impreza, i nomi sono scritti a mano
  ([statistiche del sito](../../knowledge/9232-statistiche-del-sito-con-web-analytics-italia.md)).
- **Link con un filtro solo:** in cima a ogni news, evento e «Da sapere», categorie e tag portano all'elenco con quel filtro
  acceso (`inc/term-links.php`).
- **Link scritti a mano:** al 29/12/2026, in produzione, nessun contenuto, menu o impostazione contiene un indirizzo con i filtri.
- **Server:** su dev, UAT e produzione WordPress e il catasto passano dallo stesso Apache della macchina. Nei repo ci sono solo i
  virtual host di WordPress di dev e UAT, che si copiano a mano. Valori, difese attive e procedura sono solo nel ticket oc:9239,
  perché questo repo è pubblico.
- **dev e UAT:** le tre macchine hanno lo stesso Apache, gli stessi limiti e la stessa memoria. I bot aprono i filtri anche lì: su
  dev fino a 33.000 liste al giorno.

## Requisiti

- <a id="r1"></a>**R1** — Nelle cinque liste le voci dei filtri e le ✕ di «Filtri attivi» non sono link, e nessun link della pagina porta a
  un'altra combinazione di filtri. Restano link «Togli tutti i filtri» e i numeri di pagina, che tengono i filtri scelti.
  - Verifica: [filters-links.php](../../../themes/forestas-child/tests/filters-links.php) › `nessun indirizzo con un filtro`
  - Verifica: [filters-links.php](../../../themes/forestas-child/tests/filters-links.php) › `le voci dei filtri sono bottoni con nome e valore`
  - Verifica: [filtri-attivi.php](../../../themes/forestas-child/tests/filtri-attivi.php) › `«Togli tutti i filtri»`
- <a id="r2"></a>**R2** — Per chi visita il sito i filtri restano come sono: stesso aspetto, la lista cambia a ogni clic, i filtri scelti si vedono
  nell'indirizzo. La lista si può ricaricare e mandare a qualcuno, e «Indietro» ci torna. Si perde solo «Apri in una nuova
  scheda» sulle voci.
  - Verifica: [filter-url.test.cjs](../../../themes/forestas-child/tests/js/filter-url.test.cjs) › `una seconda voce si aggiunge`
  - Verifica: a mano — agente, 2026-12-29: in locale, accanto al sito con il codice di prima. Aspetto uguale negli otto stati
    provati; in Chrome 133 controlli su clic, tasti, «Indietro», pagina ricaricata, stesso indirizzo in un'altra scheda e numeri di
    pagina; clic e aspetto anche in WebKit
- <a id="r3"></a>**R3** — Nell'indirizzo i filtri hanno nomi nuovi: `tags` al posto di `tag`, `categories` al posto di `tipologia`, `years` al posto di
  `anno` e, per gli enti, `entity-types` al posto di `argomento`. Li usano anche i link di categorie e tag in cima ai contenuti.
  - Verifica: [filters-params.php](../../../themes/forestas-child/tests/filters-params.php) › `i quattro nomi`
  - Verifica: [term-links.php](../../../themes/forestas-child/tests/term-links.php) › `tag di una news: Tutte le news filtrate`
- <a id="r4"></a>**R4** — Un indirizzo con un nome vecchio funziona solo con un valore; scegliendo altre voci da lì si passa ai nomi nuovi.
  Con due o più valori il sito risponde 410 con una pagina leggera, in italiano o in inglese, che porta all'elenco senza filtri, e
  WordPress non si avvia.
  - Verifica: [filters-legacy.php](../../../themes/forestas-child/tests/filters-legacy.php) › `pagina leggera, senza WordPress`
  - Verifica: [filter-url.test.cjs](../../../themes/forestas-child/tests/js/filter-url.test.cjs) › `da un indirizzo vecchio si passa ai nomi nuovi`
- <a id="r5"></a>**R5** — Le voci si usano da tastiera e con lo screen reader, che dice il nome, il numero di risultati e se la voce è scelta
  (WCAG 2.2 AA).
  - Verifica: a mano — agente, 2026-12-29: in locale, da tastiera e leggendo ciò che Chrome passa allo screen reader: nome,
    numero di risultati e voce scelta. Safari, iPhone e VoiceOver restano al dev ([Task 4](notes.md#task-4))
- <a id="r6"></a>**R6** — `robots.txt` e l'esclusione dalle statistiche valgono per i nomi nuovi e per quelli vecchi.
  - Non fatto: [le statistiche si aggiornano al rilascio in produzione](notes.md#2026-12-29--nomi-nuovi-nelle-statistiche-al-rilascio-in-produzione)
- <a id="r7"></a>**R7** — Se WordPress è sovraccarico, il catasto risponde lo stesso. Chi arriva in più sul sito riceve una pagina che invita a
  riprovare (503).
  - Non fatto: [si fa sulle macchine, dopo il merge](notes.md#2026-12-29--limite-alle-richieste-a-wordpress-dopo-il-merge)
- <a id="r8"></a>**R8** — Se il catasto non risponde arriva un avviso, come succede già per il sito.
  - Non fatto: [si fa al rilascio in produzione](notes.md#2026-12-29--avviso-per-il-catasto-al-rilascio-in-produzione)
- <a id="r9"></a>**R9** — La mattina del rilascio, appena le difese nuove rispondono come devono, si tolgono tutte insieme quelle provvisorie
  messe a mano il 26 e il 27/12/2026. Sito e catasto si controllano subito e nelle ore successive, notte compresa. Restano solo le
  difese che risolvono altri problemi: l'elenco è nel ticket oc:9239.
  - Non fatto: [si fa al rilascio in produzione](notes.md#2026-12-29--difese-provvisorie-la-mattina-del-rilascio-in-produzione)
- <a id="r10"></a>**R10** — I bot che si dichiarano, tolti quelli dei motori di ricerca, hanno una piccola quota di WordPress riservata a loro.
  Per quante pagine chiedano, non occupano lo spazio di chi visita il sito: oltre la quota ricevono lo stesso invito a riprovare
  di [R7](#r7). L'elenco dei bot è nel ticket oc:9239.
  - Non fatto: [si fa sulle macchine, dopo il merge](notes.md#2026-12-29--quota-dei-bot-dopo-il-merge)
- <a id="r11"></a>**R11** — Aggiornare il sito, WordPress o i pacchetti della macchina non toglie le regole di Apache. Quelle del
  container stanno nel repo. Quelle della macchina stanno in file nostri, che né un rilascio né un aggiornamento riscrivono, e nel
  ticket oc:9239 ce n'è una copia completa.
  - Non fatto: [si fa sulle macchine, dopo il merge](notes.md#2026-12-29--regole-che-restano-dopo-un-aggiornamento-dopo-il-merge)
- <a id="r12"></a>**R12** — Tutto si prova prima su dev e poi su UAT, che hanno le stesse regole di Apache della produzione. In produzione
  arriva solo ciò che lì ha già funzionato.
  - Non fatto: [si fa sulle macchine, dopo il merge](notes.md#2026-12-29--prove-su-dev-e-su-uat-dopo-il-merge)

## Rischi

Quelli che riguardano il sito (un bot che clicca le voci, i filtri senza JavaScript, un link con più filtri mandato prima del
rilascio) sono nella pagina di conoscenza [Filtri degli elenchi e bot](../../knowledge/9239-filtri-degli-elenchi-e-bot.md). Restano
aperti quelli delle macchine:

- **Le statistiche contano le liste filtrate** se in Impreza mancano i nomi nuovi ([R6](#r6)): si aggiungono prima del rilascio.
- **Un errore nella configurazione dell'Apache della macchina** fermerebbe tutti i siti ([R7](#r7), [R10](#r10)). Prima della
  modifica si salva una copia e si controlla la sintassi, e si comincia da dev ([R12](#r12)); per tornare indietro si rimette la
  copia.
- **Tolte le difese provvisorie, le reti bloccate possono tornare** ([R9](#r9)). Se quelle nuove non bastano, il catasto regge
  ([R7](#r7)) e le vecchie si rimettono.
- **Su una macchina nuova le regole della macchina non ci sono**: si rimettono dalla copia nel ticket ([R11](#r11)).

## Out of scope

- Le ricerche di sentieri, punti di interesse e contenuti: le loro voci sono già caselle.
- I vecchi filtri di Drupal (`f[0]=…`): li ferma già l'Apache della macchina, e la regola resta lì.
- La precedenza a chi visita il sito dall'Italia quando WordPress è pieno: rimandata. Vuole un elenco dei paesi sull'Apache della
  macchina, e se quel file manca Apache non riparte, catasto compreso. Si riprende se, dopo il rilascio, [R7](#r7) respinge
  visitatori veri per più di qualche minuto al giorno.

## Moduli toccati

**`wp-forestas`**

- `themes/forestas-child/inc/griglie.php`, `inc/entes.php`, `inc/term-links.php`, `inc/da-sapere.php`, `templates/entes-list.php`
- `themes/forestas-child/assets/js/filtri.js`, `themes/forestas-child/style.css`
- `themes/forestas-child/tests/`: nuovi `filters-params.php`, `filters-links.php`, `filters-legacy.php` e `js/filter-url.test.cjs`;
  aggiornati `filtri-attivi.php`, `filters-robots.php`, `list-search.php`, `entes-route.php`, `term-links.php`,
  `da-sapere-archive.php` e `page-grids.php`
- `docker/configs/php/`: `vhost.conf`, `Dockerfile` e `filters-gone/`, cioè la risposta 410 e la sua pagina
- `docker/dev/`, `docker/uat/`: nei virtual host, la riga che richiama le regole della macchina
- `docs/knowledge/`: la pagina nuova 9239; aggiornate 8759, 8760, 8990, 9000 e 9232
- `docs/howto/ricreare-wordpress-da-zero.md`, `README.md`, `CLAUDE.md` e le note di oc:9232

**`forestas`**: `docs/howto/messa-in-opera-wordpress-dev.md` e `-uat.md`, che dicono dove si trovano le regole della macchina, e il
puntatore di `wp-forestas`.

**Fuori dai repo, a mano, dopo il merge:** l'Apache delle macchine di dev, UAT e produzione, il codice delle statistiche in Impreza, gli
avvisi del catasto.

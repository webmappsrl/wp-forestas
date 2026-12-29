# Filtri degli elenchi e bot

> Lavoro d'origine: oc:9239. Artefatti in `docs/features/9239-sito-kaput-servizi-di-mappa-kaput/`.

## Come funziona oggi

Riguarda gli elenchi con i filtri nella colonna: news, eventi, «Da sapere», attività e comunicazioni, enti. Quali filtri ci sono e come
si contano le voci è nelle pagine [8760](8760-import-degli-eventi-e-dei-da-sapere-da-drupal.md) e
[8990](8990-enti-sul-sito-wordpress-elenco-enti-dettaglio-enti-slug-e-ricerca-dallapi-di-oc8965.md).

- **Le voci dei filtri e le ✕ di «Filtri attivi» sono bottoni.** Portano solo nome e valore (`data-param`, `data-value`), e in tutta la
  pagina non c'è un link a un'altra combinazione. Al clic `filterUrl()` (`assets/js/filtri.js`) compone l'indirizzo: aggiunge la voce a
  quelle scelte, o la toglie, tiene il testo cercato e torna alla prima pagina.
- **Restano link** «Togli tutti i filtri», i numeri di pagina e, in cima ai contenuti, categorie e tag, che portano all'elenco con un
  filtro solo (`inc/term-links.php`).
- **I nomi nell'indirizzo** sono in `FORESTAS_FILTER_PARAMS` (`inc/griglie.php`): `tags`, `categories`, `years`, `entity-types`. I campi
  si chiamano ancora `tag`, `tipologia` e `anno`, nel codice, nel meta `_wpf_griglia` e in `config/pagine.json`; quello degli enti,
  `argomento`, sta solo nel codice.
- **Gli indirizzi con i nomi vecchi** si aprono con un valore solo. Con due o più il container risponde 410 con una pagina leggera, senza
  avviare WordPress (`docker/configs/php/vhost.conf`, `filters-gone/`). La regola vale per ogni percorso, anche `/wp-admin/` e
  `/wp-json/`: un parametro nuovo non può chiamarsi come uno di quei quattro.
- **Sull'Apache delle macchine** altre regole limitano le richieste che arrivano insieme a WordPress, perché il catasto passa dallo
  stesso Apache. Si installano a mano, una macchina alla volta: dove mancano non c'è nessun limite. I virtual host di `docker/dev/` e
  `docker/uat/` le richiamano, ma il repo è pubblico e non le contiene: file, comandi e macchine già fatte sono nel ticket oc:9239.
- **`robots.txt` e statistiche** escludono le liste filtrate, con gli otto nomi: pagina
  [9232](9232-statistiche-del-sito-con-web-analytics-italia.md).

Un link con un filtro che ricompare in uno di questi elenchi fa fallire `tests/filters-links.php`.

**Limiti noti:**

- senza JavaScript le voci non rispondono, come nella ricerca dei sentieri; la lista intera si vede lo stesso;
- una voce non si apre in una scheda nuova;
- un bot che clicca i bottoni riaprirebbe le combinazioni. Nella ricerca dei sentieri, che ha già le caselle, i log di produzione al
  29/12/2026 non ne mostrano.

## Perché così

- **Bottoni e non link** (oc:9239): ogni voce era un link a un'altra lista, piena di altri link, e le combinazioni non finivano mai. Il
  26 e il 27/12/2026 i bot che le aprivano hanno fermato sito e catasto: 1,1 milioni di liste filtrate nel solo 27. Lo stesso giorno la
  ricerca dei sentieri, che ha i filtri nell'indirizzo ma le voci come caselle, è stata aperta con dei filtri 96 volte.
- **L'indirizzo resta in GET** (oc:9239): la lista filtrata si salva, si ricarica e si manda a qualcuno.
- **Nomi nuovi** (oc:9239): con quelli di prima l'indirizzo di un bot e quello di chi usa i bottoni sarebbero uguali, e il container non
  potrebbe chiudere solo il primo.
- **Un valore solo resta valido** (oc:9239): chi ha salvato una lista con un filtro, o la trova su Google, la apre ancora.

## Come ci siamo arrivati

- **Voci come link** (fino al child 1.24, superata): funzionavano anche senza JavaScript, ma davano ai bot un numero infinito di pagine.
- **Un massimo di tre filtri** (oc:9239, scartato): toglie una funzione, e le combinazioni restano comunque troppe.
- **Un tasto «Applica» o una verifica del visitatore** (oc:9239, scartati): aggiungono un passo a tutti.
- **Filtri inviati in POST** (oc:9239, scartato): la lista filtrata non avrebbe più un indirizzo.
- **Precedenza a chi visita dall'Italia** (oc:9239, rimandata): vuole un elenco dei paesi sull'Apache della macchina, e se il file manca
  Apache non riparte. Si riprende se il limite respinge visitatori veri per più di qualche minuto al giorno.

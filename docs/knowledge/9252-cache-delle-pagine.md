# Cache delle pagine

La prima visita calcola la pagina e la salva in un file; le altre ricevono il file. Il meccanismo è in `wp-package` (README, «Cache
delle pagine», e la sua pagina di conoscenza con lo stesso numero), nasce spento e si accende dal pannello. Qui c'è ciò che riguarda
questo sito. Le operazioni:
[docs/howto/cache-delle-pagine.md](../howto/cache-delle-pagine.md).

## Perché una cache nostra

Le pagine del sito nascono da due posti: WordPress e lo shard. Un plugin di cache già pronto sa quando cambia un contenuto di
WordPress, ma non quando cambia un sentiero, un avviso o un ente in Nova: con quello o si mostrano dati vecchi, o la cache dura così
poco da non servire. La nostra ricorda quali dati dello shard ha usato ogni pagina e li ricontrolla una volta al minuto.

## Cosa fa rifare una pagina

- **La redazione salva qualcosa**: tutte le pagine si rifanno alla visita dopo. Vale anche per ciò che non passa da `save_post`: ordine
  delle slide, campi della home, footer, numero di voci delle schede, parte da vedere e crediti di una foto, menu, opzioni di Impreza,
  traduzioni di WPML. Lo prova `tests/page-cache-edits.php`.
- **Cambia un dato in Nova**: solo le pagine che lo usano, entro un minuto. La configurazione dell'app la usano tutte, quindi si rifanno
  tutte. Gli elenchi di percorsi e punti di interesse, con gli indirizzi delle schede che nascono dai nomi, e gli enti seguono l'intervallo
  della loro copia (di partenza un'ora i primi, un minuto gli enti), a cui si aggiunge al massimo un altro minuto; quando quella copia
  cambia si rifanno tutte le pagine. L'attesa dell'intervallo c'è anche senza cache; «Aggiorna ora», in Impostazioni → WP Package, rifà la
  copia subito. La pagina di un ente segue tutte e due, perché mostra la griglia dei suoi sentieri, e l'indice delle schede per i loro indirizzi. Il minuto parte da quando lo shard pubblica
  il dato: per la scheda di un sentiero il salvataggio in Nova non basta, serve l'azione «Aggiorna Tracks su AWS» (`EcTrackObserver` del
  package non scatta su `App\Models\EcTrack`, visto il 29/12/2026).
- **Un rilascio**: tutte, entro un minuto, senza alzare numeri di versione.
- **Passa la durata massima**, di base 60 minuti da quando è stata calcolata: ogni pagina, anche se niente è cambiato. È una rete di
  sicurezza: se una modifica sfuggisse ai controlli, la pagina vecchia non durerebbe di più. Si cambia nel riquadro (1, 8 o 24 ore).
- **Mezzanotte**: tutte.

Mentre una pagina si ricalcola, chi arriva riceve per qualche secondo quella di prima, 10 al massimo. Aspetta invece quella nuova dopo un
rilascio, dopo la mezzanotte, dopo «Svuota la cache» o l'accensione, e quando la redazione ha tolto un contenuto dal sito o gli ha messo
una password. Un contenuto tolto in Nova può restare visibile per quei 10 secondi.

Non contano i salvataggi automatici, le revisioni e le bozze, una news tenuta aperta, gli accessi, i rinnovi delle copie con dati uguali.
Il primo salvataggio di una bozza nuova conta una volta, per la categoria che WordPress le assegna. Svuota la cache anche aprire la
schermata «Plugin», dove WPML riscrive il controllo dei suoi componenti: la vede solo un amministratore.

La bacheca dei redattori (oc:9264) segna chi ha salvato in una tabella sua, che le pagine non leggono: scriverci non svuota la cache. Solo
la prima apertura del pannello dopo il rilascio di oc:9264 la svuota una volta, perché crea la tabella e ne scrive la versione nelle impostazioni.

## Cosa dichiara il child

`inc/page-cache.php`, con il filtro `wmwp_page_cache_config`:

- **i parametri letti dall'indirizzo**: i filtri di news, eventi, «Da sapere» ed enti (`FORESTAS_FILTER_PARAMS`, con i nomi di oggi e
  quelli di prima di oc:9239, che si aprono ancora con un valore solo), il testo cercato, l'ordine degli avvisi e le
  faccette delle griglie, che vengono dal `config.json` dello shard. Il plugin conosce già quelli della ricerca. La griglia dei
  sentieri di un ente (oc:9263) non ha filtri: testo, pagina ed «Elenco | Mappa» sono parametri della ricerca, quindi non c'è altro
  da dichiarare. Se un giorno avrà filtri suoi, `ente-<slug>` va aggiunta alle griglie di cui si leggono le faccette;
- **due impostazioni di servizio** che si riscrivono a ogni rinnovo senza cambiare le pagine: la copia degli avvisi e lo stato dei
  rinnovi degli enti. La copia degli enti invece conta: le pagine la leggono, e quando cambia vanno rifatte;
- **il dato temporaneo degli avvisi**, di cui `inc/notices.php` dichiara la fonte;
- **le pagine da tenere pronte** (`FORESTAS_PAGE_CACHE_PREPARED`): home, «Tutte le news» e «Sentieri», nelle due lingue. Sono poche di
  proposito: ogni salvataggio della redazione svuota tutto, e ricalcolare l'intero sito ogni volta peserebbe più delle visite.

**Gli avvisi.** Il child li tiene in memoria per 60 secondi. Con la cache accesa la pagina si rifarebbe con il testo vecchio ancora in
memoria: per questo `forestas_notices()` confronta la sua copia con l'ultima impronta vista dal controllo e, se è diversa, rilegge
subito, una volta. Se lo shard non risponde vale l'ultima copia buona; senza nessuna copia la pagina con l'errore non si salva.

**Parametri lasciati al calcolo.** `nojs`, i vecchi link della ricerca di Drupal (`f`, `search_api_fulltext`) e `track` e `poi` della
mappa interattiva, che ha un indirizzo per ogni scheda: quelle pagine si calcolano a ogni visita, come prima.

**Parametri del pannello.** Un file che legge l'indirizzo solo nel pannello, come `inc/dashboard-content.php`, va nell'elenco `$admin` di
`tests/page-cache-params.php`, non in `inc/page-cache.php`: il pannello non passa dalla cache.

## Cosa serve sul server

- `WP_CACHE` in `wp-config.php`: la scrive l'init al passo 3b, su ogni ambiente. Da sola non accende niente.
- **L'esito di ogni visita nel registro di Apache** (`docker/configs/php/vhost.conf`): in fondo alla riga `cache="…"`, `saved="…"` e `ms=…`. I
  campi di prima non si spostano. È dentro l'immagine: una modifica arriva con `scripts/wordpress-up.sh` di forestas. Le visite si
  contano da lì e non nel plugin, dove servirebbe una scrittura per ogni pagina.
- `wp-content/cache` chiusa al web in `docker/configs/php/wp-hardening.conf`: le copie le legge solo WordPress.

## Cosa non cambia

- Chi è collegato, le anteprime, i contenuti con la password, i moduli e il pannello non passano dalla cache.
- Il conteggio delle visite (oc:9232) e il banner dei cookie funzionano come prima: li fa il browser, non il server.
- Il blocco dei visitatori indesiderati continua: chi è bloccato resta fuori anche quando la pagina è pronta.
- **I posti di WordPress restano contati** ([oc:9239](9239-filtri-degli-elenchi-e-bot.md)): una pagina che ha una copia non ne occupa, una
  da calcolare sì. Tante pagine diverse e senza copia, chieste nello stesso secondo, li superano come prima e ricevono «riprova fra poco».

## Prove

Fatte il 29 e il 30/12/2026 su una copia del sito con le stesse versioni della produzione, e il 30/12 sul server dev, da visitatore e da
redazione, in WordPress e in Nova. Gli esiti sono in
`docs/features/9252-sito-wordpress-mettere-in-cache-le-pagine/notes.md`. I test: `page-cache-params.php`, `page-cache-notices.php` e
`page-cache-edits.php` nel child, `wp-hardening.php` in `docker/scripts/config/tests`, sei file `page-cache-*` in `wp-package`.

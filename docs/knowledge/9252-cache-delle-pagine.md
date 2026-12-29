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
  tutte. Elenchi dei percorsi ed enti seguono l'intervallo della loro copia (di partenza un'ora i percorsi, un minuto gli enti), a cui si
  aggiunge al massimo un altro minuto; quando quella copia cambia si rifanno tutte le pagine. Il minuto parte da quando lo shard pubblica
  il dato: per la scheda di un sentiero il salvataggio in Nova non basta, serve l'azione «Aggiorna Tracks su AWS» (`EcTrackObserver` del
  package non scatta su `App\Models\EcTrack`, visto il 29/12/2026).
- **Un rilascio**: tutte, entro un minuto, senza alzare numeri di versione.
- **Mezzanotte**: tutte.

Non contano i salvataggi automatici, una news tenuta aperta, gli accessi, i rinnovi delle copie con dati uguali.

## Cosa dichiara il child

`inc/page-cache.php`, con il filtro `wmwp_page_cache_config`:

- **i parametri letti dall'indirizzo**: i filtri di news, eventi, «Da sapere» ed enti (`FORESTAS_FILTER_PARAMS`, con i nomi di oggi e
  quelli di prima di oc:9239, che si aprono ancora con un valore solo), il testo cercato, l'ordine degli avvisi e le
  faccette delle griglie, che vengono dal `config.json` dello shard. Il plugin conosce già quelli della ricerca;
- **due impostazioni di servizio** che si riscrivono a ogni rinnovo senza cambiare le pagine: la copia degli avvisi e lo stato dei
  rinnovi degli enti. La copia degli enti invece conta: le pagine la leggono, e quando cambia vanno rifatte;
- **il dato temporaneo degli avvisi**, di cui `inc/notices.php` dichiara la fonte.

**Gli avvisi.** Il child li tiene in memoria per 60 secondi. Con la cache accesa la pagina si rifarebbe con il testo vecchio ancora in
memoria: per questo `forestas_notices()` confronta la sua copia con l'ultima impronta vista dal controllo e, se è diversa, rilegge
subito, una volta. Se lo shard non risponde vale l'ultima copia buona; senza nessuna copia la pagina con l'errore non si salva.

**Parametri lasciati al calcolo.** `nojs`, i vecchi link della ricerca di Drupal (`f`, `search_api_fulltext`) e `track` e `poi` della
mappa interattiva, che ha un indirizzo per ogni scheda: quelle pagine si calcolano a ogni visita, come prima.

## Cosa serve sul server

- `WP_CACHE` in `wp-config.php`: la scrive l'init al passo 3b, su ogni ambiente. Da sola non accende niente.
- `wp-content/cache` chiusa al web in `docker/configs/php/wp-hardening.conf`: le copie le legge solo WordPress.

## Cosa non cambia

- Chi è collegato, le anteprime, i contenuti con la password, i moduli e il pannello non passano dalla cache.
- Il conteggio delle visite (oc:9232) e il banner dei cookie funzionano come prima: li fa il browser, non il server.
- Il blocco dei visitatori indesiderati continua: chi è bloccato resta fuori anche quando la pagina è pronta.

## Prove

Fatte il 29/12/2026 su una copia del sito con le stesse versioni della produzione. Gli esiti sono in
`docs/features/9252-sito-wordpress-mettere-in-cache-le-pagine/notes.md`. I test: `page-cache-params.php`, `page-cache-notices.php` e
`page-cache-edits.php` nel child, `wp-hardening.php` in `docker/scripts/config/tests`, sei file `page-cache-*` in `wp-package`.

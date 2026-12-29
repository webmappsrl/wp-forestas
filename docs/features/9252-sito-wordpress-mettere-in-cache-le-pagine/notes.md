> Ticket: oc:9252
> Overview approvata il 2026-12-29 · impronta `fbd1a665450fc87b600ca9b306e4892d23e7f61e`

# Cache delle pagine: note

## Modifiche ai requisiti

- [R10](overview.md#r10): **i filtri non passano più in POST.** oc:9239, entrato in `develop` durante questo lavoro, li ha tenuti
  nell'indirizzo con nomi nuovi e ha tolto i link alle combinazioni, così la lista filtrata si può ancora condividere. Vale quindi la prima metà del
  requisito. Il modo di ritirare un filtro resta: serve quando si toglieranno i nomi di prima.

## Divergenze dal piano, task per task

### Task 2

Il piano prevedeva un elenco di nomi ritirati da tutto il sito. Ora ogni nome dice anche da quali pagine: vedi «Decisioni».

I nomi dei filtri vengono da `FORESTAS_FILTER_PARAMS`: `FORESTAS_ENTES_TYPE_PARAM`, citata nel piano, è stata tolta da oc:9239.

### Task 5

I 500 indirizzi con i filtri non vengono dai log della produzione: li costruisce la prova, con i valori veri dei filtri delle liste.
Così non serve toccare dati dei visitatori, e l'ordine si può mescolare.

### Task 6

La versione del child è 1.26.0 e non 1.25.0, che nel frattempo è andata a oc:9239.

## Bug trovati

- **oc:9239 ha cambiato i nomi dei filtri** e tolto una costante che la cache usava: unendo i due lavori senza modifiche il sito si
  sarebbe fermato. Ora `inc/page-cache.php` prende i nomi da `FORESTAS_FILTER_PARAMS`: un filtro nuovo entra nella cache da solo.

- **I percorsi inglesi delle pagine** arrivavano senza `/en/`: un filtro ritirato dalle news valeva solo in italiano. Trovato dal test.
- **Un filtro ritirato mentre il sito lo legge ancora** non faceva fallire nessun test: la pagina avrebbe ignorato quel filtro. Ora
  `page-cache-params.php` legge anche i template del tema e fallisce.
- **Se lo shard risponde 403 o 404 agli avvisi e il sito ne ha una copia**, home e avvisi si ricalcolavano a ogni visita. Corretto in
  `wp-package`: la pagina vale finché lo shard risponde allo stesso modo.

## Decisioni

- **I test delle modifiche provano anche gli enti e una stringa tradotta in WPML:** la prima versione controllava solo che lo stato dei
  rinnovi degli enti non contasse.
- **Un filtro si può ritirare da una pagina sola** (`FORESTAS_PAGE_CACHE_RETIRED_PARAMS`, chiave `ignore_on` del plugin): news ed eventi
  usano gli stessi filtri, e se smettono di leggerne uno solo le news i loro vecchi indirizzi devono comunque avere una copia sola ([R10](overview.md#r10)).
- **La copia degli enti conta come modifica del sito**, quella degli avvisi no: le pagine leggono la prima dalle impostazioni, mentre per
  gli avvisi vale l'impronta del dato dello shard.

## Esiti delle prove

Fatte in locale il 29/12/2026 insieme a quelle del plugin, su una copia con le stesse versioni e gli stessi contenuti della produzione.

- **Filtri:** 84 indirizzi con filtri, testo e seconda pagina, in italiano e in inglese, danno lo stesso HTML con la cache spenta e
  accesa.
- **Indirizzi dei crawler:** 500 indirizzi con i filtri la prima volta si calcolano in 55 secondi; la seconda, con i filtri in un altro
  ordine e i parametri delle campagne, arrivano tutti dalla copia in 4 secondi.
- **Nomi di prima dei filtri:** con un valore solo la lista si apre, passa dalla cache e mostra gli stessi contenuti; con due o più
  Apache risponde 410 senza arrivare alla cache.
- **Filtro ritirato:** 60 vecchi indirizzi con i filtri fanno un calcolo solo e ricevono la lista intera; una richiesta in POST si
  calcola ogni volta e non tocca le copie; i filtri delle altre pagine continuano a funzionare.
- **Avvisi, enti, sentieri, punti di interesse e configurazione dell'app** cambiati nello shard si vedono da soli, in tutte le pagine che
  li mostrano.
- **Blocco di un visitatore da parte di un plugin di sicurezza:** vale anche per le pagine in copia, dopo circa 4 secondi.
- **Test del child:** passano tutti, JavaScript compresi, tranne `dettaglio`, `home`, `password` e `slide-admin`, che danno gli stessi errori
  anche con il codice di `develop` sulla stessa copia di prova.

Il 29/12/2026 anche con lo shard di dev vero, collegato alla copia locale, con modifiche fatte in Nova e poi annullate:

- **Avviso di un sentiero:** la pagina degli avvisi si aggiorna da sola in 25 secondi. La scheda del sentiero solo dopo «Aggiorna Tracks
  su AWS», perché prima lo shard non riscrive il file: senza cache la pagina era uguale.
- **Descrizione di un punto di interesse:** si vede da sola dopo 50 secondi, e si rifanno solo le due pagine di quel punto.
- **Configurazione dell'app:** dopo 29 e 49 secondi tutte le pagine si rifanno, una o due volte, e poi tornano dalla copia.
- **Titolo della pagina web di un ente:** si vede da solo dopo 79 secondi, in italiano e in inglese, e dopo 74 quando si rimette quello
  di prima. È più di un minuto perché la copia degli enti si rinnova ogni minuto, e solo dopo si rifanno le pagine.
- **Titolo di una news:** si vede alla prima visita in scheda, elenco e home.
- **Shard che non risponde per qualche secondo:** una home senza un dato e una scheda con errore 503 non si sono salvate, e alla visita
  dopo erano a posto.

## Follow-up

- **Il salvataggio di un sentiero in Nova non aggiorna il sito** (shard, non cache): `EcTrackObserver` di `wm-package` è registrato sulla
  classe del package e non scatta su `App\Models\EcTrack`. Serve «Aggiorna Tracks su AWS» a mano.
- **Una traduzione svuotata in Nova resta come paragrafo vuoto**, e la pagina in quella lingua non mostra più il testo italiano di
  riserva (editor di Nova, non cache).

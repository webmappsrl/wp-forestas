> Ticket: oc:9252
> Overview approvata il 2026-12-29 · impronta `fbd1a665450fc87b600ca9b306e4892d23e7f61e`

# Cache delle pagine: note

## Modifiche ai requisiti

### 2026-12-30 — le pagine principali si preparano da sole

- **Requisito:** [R11](overview.md#r11)
- **Effetto:** aggiunto
- **Decide:** dev
- **Testo nuovo:**
  > Home, «Tutte le news» e «Sentieri», in italiano e in inglese, sono pronte senza aspettare che qualcuno apra proprio
  > quella pagina: il plugin le ricalcola da solo poco dopo uno svuotamento e dopo la mezzanotte, con la prima visita al
  > sito che fa partire WP-Cron. Le altre pagine si calcolano quando qualcuno le apre.

### 2026-12-30 — il registro del server dice com'è andata ogni visita

- **Requisito:** [R12](overview.md#r12)
- **Effetto:** aggiunto
- **Decide:** dev
- **Testo nuovo:**
  > Il registro delle visite di Apache dice per ogni pagina se è arrivata dalla copia, il motivo se non è così, e quanto è
  > durata la risposta. Un comando della guida ne ricava la quota di visite servite dalla copia.

### 2026-12-29 — i filtri restano nell'indirizzo

- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Decide:** dev
- **Testo nuovo:**
  > La cache funziona con i filtri di news e «Da sapere» nell'indirizzo. Un filtro si può ritirare, da tutto il sito o da
  > alcune pagine: i vecchi indirizzi che lo hanno ancora ricevono tutti la stessa copia, quella della lista intera.

oc:9239, entrato in `develop` durante questo lavoro, ha tenuto i filtri nell'indirizzo con nomi nuovi e ha tolto i link alle
combinazioni, così la lista filtrata si può ancora condividere: i filtri non passano più in POST. Ritirare un filtro servirà quando si
toglieranno i nomi di prima.

## Divergenze dal piano, task per task

I passi «Commit» dei singoli task sono diventati un commit solo, fatto quando l'ha chiesto il dev.

### Task 2

Il piano prevedeva un elenco di nomi ritirati da tutto il sito. Ora ogni nome dice anche da quali pagine: vedi «Decisioni».

I nomi dei filtri vengono da `FORESTAS_FILTER_PARAMS`: `FORESTAS_ENTES_TYPE_PARAM`, citata nel piano, è stata tolta da oc:9239.

### Task 5

I 500 indirizzi con i filtri non vengono dai log della produzione: li costruisce la prova, con i valori veri dei filtri delle liste.
Così non serve toccare dati dei visitatori, e l'ordine si può mescolare.

### Task 6

La versione del child è 1.28.0 e non 1.25.0: le versioni fino alla 1.27.1 sono andate a oc:9239, oc:9262, oc:9263 e oc:9266, entrati
prima in `develop`. Per lo stesso motivo la cache sta nella versione 0.18.0 di `wp-package`, non nella 0.17.0 scritta nel piano.

## Bug trovati

- **oc:9239 ha cambiato i nomi dei filtri** e tolto una costante che la cache usava: unendo i due lavori senza modifiche il sito si
  sarebbe fermato. Ora `inc/page-cache.php` prende i nomi da `FORESTAS_FILTER_PARAMS`: un filtro nuovo entra nella cache da solo.

- **I percorsi inglesi delle pagine** arrivavano senza `/en/`: un filtro ritirato dalle news valeva solo in italiano. Trovato dal test.
- **Un filtro ritirato mentre il sito lo legge ancora** non faceva fallire nessun test: la pagina avrebbe ignorato quel filtro. Ora
  `page-cache-params.php` legge anche i template del tema e fallisce.
- **Se lo shard risponde 403 o 404 agli avvisi e il sito ne ha una copia**, home e avvisi si ricalcolavano a ogni visita. Corretto in
  `wp-package`: la pagina vale finché lo shard risponde allo stesso modo.
- **Aprire «Aspetto > Menu» svuotava la cache due volte, senza salvare niente** (30/12/2026, trovato su dev): in quella pagina WPML limita
  ogni query a una lingua, quindi `forestas_schede_figlie()` dava metà delle schede e il child rifaceva le regole degli indirizzi, poi le
  rifaceva di nuovo alla richiesta dopo. Succedeva già prima della cache, ma non si vedeva.
- **Dalla stessa pagina le inglesi potevano sparire dalle pagine da tenere pronte**, fino allo svuotamento dopo (30/12/2026, trovato dalla
  review): `forestas_page_cache_paths()` leggeva le pagine allo stesso modo. Ora tutti e due usano `forestas_published_page_ids()`, che le
  legge dal database, e l'elenco è lo stesso ovunque. In `page-cache-edits.php`.
- **Le ricerche a testo dei sentieri si ricalcolavano ogni minuto** (30/12/2026, trovato su dev): corretto in `wp-package`.
- **Scrivere in una news pubblicata poteva svuotare la cache prima di salvare** (30/12/2026, trovato su dev): corretto in `wp-package`.

## Decisioni

- **Prova su dev con il branch, senza unirlo a `develop`** (30/12/2026): `WP_PACKAGE_REF` indica per ora il commit del branch di `wp-package`.
  Prima della PR torna al commit di `main`. Sta in un commit e non in una modifica a mano sul server, che fermerebbe a metà il deploy
  successivo. Un deploy che cambia il puntatore di `wp-forestas` toglie il branch dal server; uno del solo shard no.
- **I test delle modifiche provano anche gli enti e una stringa tradotta in WPML:** la prima versione controllava solo che lo stato dei
  rinnovi degli enti non contasse.
- **Un filtro si può ritirare da una pagina sola** (`FORESTAS_PAGE_CACHE_RETIRED_PARAMS`, chiave `ignore_on` del plugin): news ed eventi
  usano gli stessi filtri, e se smettono di leggerne uno solo le news i loro vecchi indirizzi devono comunque avere una copia sola ([R10](overview.md#r10)).
- **La copia degli enti conta come modifica del sito**, quella degli avvisi no: le pagine leggono la prima dalle impostazioni, mentre per
  gli avvisi vale l'impronta del dato dello shard.
- **Una copia dura di base 60 minuti al massimo** (30/12/2026); prima poteva durare fino a mezzanotte, che resta comunque un limite. Dal
  riquadro si può passare a 8 o 24 ore. Il requisito è il 7 di `wp-package`, con il testo nuovo nelle note di quel repo. Le percentuali dei
  «Rischi» dell'overview (76%, 99,6% e 98%) sono di prima e non valgono più. Sulle visite vere di un altro giorno, senza contare gli
  svuotamenti, la stima è del 24% dalla copia con 1 ora, del 50% con 8 ore e del 52% con 24.
- **Con lo shard o il database fermo la cache non si spegne** (30/12/2026): il piano diceva di spegnerla dopo 10 minuti di controlli falliti.
  Vale solo se shard e database rispondono: se sono fermi, sono le copie a tenere in piedi le pagine, fino alla loro durata massima. Anche
  il dato vecchio da più di 5 minuti conta solo se la causa è la cache.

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
- **Pagine sempre pronte** (30/12/2026): dopo una modifica le sei pagine tornano pronte da sole in 30-70 secondi, e la prima visita le riceve
  dalla copia. Con 12 visite insieme alla home durante il ricalcolo, 11 ricevono subito la pagina di prima.
- **Registro delle visite** (30/12/2026): copia, copia di prima, pagina calcolata, 304, 404, parametro sconosciuto e utente collegato finiscono
  ognuno con il suo esito. Una pagina dalla copia esce in 39 ms in media, una calcolata in circa 600.
- **Avvisi, enti, sentieri, punti di interesse e configurazione dell'app** cambiati nello shard si vedono da soli, in tutte le pagine che
  li mostrano.
- **Blocco di un visitatore da parte di un plugin di sicurezza:** vale anche per le pagine in copia, dopo circa 4 secondi.
- **Test del child:** passano tutti, JavaScript compresi, tranne `dettaglio`, `home`, `password` e `slide-admin`, che danno gli stessi errori
  anche con il codice di `develop` sulla stessa copia di prova. `revision-notes` chiede la pagina all'indirizzo del WordPress locale: sulla
  copia di prova, che ne ha un altro, non passa; con il suo indirizzo sì.

Il 30/12/2026, unito `develop` con la griglia «Sentieri gestiti» nella pagina di un ente (oc:9263), provata con un ente di 14 sentieri:

- La pagina, la ricerca nella griglia, la seconda pagina, la vista «Mappa» e la pagina inglese arrivano dalla copia alla seconda visita,
  uguali a quelle con la cache spenta (cambia solo l'ora di un cookie di WPML, diversa a ogni visita anche senza cache).
- Il nome di un sentiero cambiato nella copia dei percorsi, e il suo indirizzo cambiato nell'indice delle schede, si vedono alla prima
  visita dopo la modifica. Non è servito cambiare il codice della cache.

Il 31/12/2026, unito `develop` con la ricerca e le ultime attività nella bacheca (oc:9264):

- **I salvataggi non svuotano la cache una volta in più:** la bacheca scrive in una tabella sua, che il plugin non segue. Lo prova un
  controllo nuovo in `tests/page-cache-edits.php`.
- **I parametri `forestas_search` e `forestas_shown` sono del pannello:** `tests/page-cache-params.php` li segnalava come non dichiarati, e
  `dashboard-content` è entrato nell'elenco dei file del pannello. Il codice della cache non è cambiato.
- **Versione del child 1.30.0**, più alta delle due unite (1.28.0 e 1.29.3).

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

Il 30/12/2026 sul WordPress di dev, passato al branch senza unirlo a `develop`, con modifiche vere dal pannello e da Nova, poi annullate e
confrontate con i valori di partenza:

- **Pagine uguali:** 15 indirizzi calcolati in quel momento e presi dalla copia danno lo stesso HTML.
- **News, evento, «Da sapere», slide, menu, footer:** titolo cambiato, bozza, contenuto rimesso, password, slide tolta dallo slider, voce di
  menu e link del footer si vedono alla prima visita. La news con password non si conserva mai.
- **Da Nova:** ente dopo 10 secondi, avviso pubblicato dopo 11 e tolto dopo 44, descrizione di un punto di interesse dopo 56, scheda di un
  sentiero circa 35 secondi dopo «Aggiorna Tracks su AWS».
- **Elenco dei punti di interesse:** mostra il testo nuovo quando WordPress rifà la sua copia dei dati, ogni ora, come senza cache. Rifatta
  la copia, la pagina conservata cambia alla visita dopo. Con «Aggiorna ora» nelle impostazioni di WP Package non si aspetta.
- **Menu cambiato da riga di comando** (`wordpress-config.sh applica`): la cache si è svuotata da sola.
- **Tante visite insieme:** 40 alla home senza cache superano i posti di WordPress (oc:9239) e da 7 a 13 ricevono la pagina «riprova fra
  poco»; dalla copia arrivano tutte, anche 100 insieme. Subito dopo il pulsante «Svuota la cache», quando non c'è una copia di prima da
  dare, 40 visite insieme possono ancora superarli per qualche secondo: in tre prove su server 0, 16 e 0. Dopo una modifica della
  redazione no, perché chi aspetta riceve la copia di prima: una risposta così su circa 2.000 visite.
- **200 indirizzi con filtri veri** di sentieri, punti di interesse, news, enti e «Da sapere», in due lingue: calcolati in 15 secondi; dopo
  più di un minuto, con i filtri in un altro ordine e i parametri delle campagne, tutti dalla copia, 8 ms in media. Le ricerche a testo
  restano dalla copia per tutti i tre minuti guardati.
- **Un minuto di punta del sito, rifatto su dev** allo stesso ritmo e senza dati dei visitatori (1.589 richieste in 40 secondi, quasi tutte
  liste con filtri): a cache spenta metà delle pagine arriva entro 493 ms, 38 superano i posti di WordPress e il processore sta a circa
  600%; con le copie metà arriva entro 2 ms e nessuna viene rifiutata. A cache accesa ma ancora vuota le rifiutate sono 60: il vantaggio
  comincia quando le copie ci sono.
- **408 visite nello stesso secondo** su 12 pagine comuni: tutte servite dalla copia, metà entro 1 ms. Con 382 pagine diverse e senza
  copia, nello stesso secondo, la cache non aiuta: 313 superano i posti di WordPress e ricevono un 503. La stessa prova a cache spenta non è
  stata fatta.
- **Dodici persone in un browser** insieme a quel traffico, senza accesso: filtri, pagina 2, ricarica, scheda, «Indietro», ricerca, mappa,
  inglese e telefono, senza errori nelle pagine.
- **Come la redazione, nel pannello:** una frase scritta in una news e in un «Da sapere» già pubblicati, con il salvataggio automatico, non
  svuota la cache e non si vede sul sito. Dopo «Aggiorna» il testo nuovo della news si vede nello stesso secondo in scheda, elenco e home, e nessuna
  visita dopo riceve quello vecchio. News nuova: la bozza non si vede, pubblicata compare entro un secondo anche dove prima c'era un 404,
  nel cestino sparisce dalla visita dopo. Ripristino da una revisione e testo di una slide: subito.
- **Come la redazione, in Nova:** nome di un punto di interesse dopo 52 secondi nella sua scheda, nome di un ente dopo 9 nella scheda e
  nell'elenco, avviso di un sentiero entro un minuto in «Avvisi» e in home, e lo stesso quando si toglie. I nomi negli elenchi di sentieri e
  punti di interesse, e gli indirizzi che ne nascono, cambiano quando WordPress rifà la sua copia, ogni ora o con «Aggiorna ora»: succede
  anche senza cache, e dopo «Aggiorna ora» le pagine cambiano entro un secondo.
- **Un deploy di `develop`** arrivato durante le prove ha lasciato il branch al suo posto.

## Follow-up

- **Il salvataggio di un sentiero in Nova non aggiorna il sito** (shard, non cache): `EcTrackObserver` di `wm-package` è registrato sulla
  classe del package e non scatta su `App\Models\EcTrack`. Serve «Aggiorna Tracks su AWS» a mano.
- **Una traduzione svuotata in Nova resta come paragrafo vuoto**, e la pagina in quella lingua non mostra più il testo italiano di
  riserva (editor di Nova, non cache).
- **`tests/editor-screen.php` a volte non passa** (test nato con oc:9212, non cache): prende la pagina «Contatti» senza dire la lingua, e
  l'italiana e l'inglese hanno la stessa data. Se esce l'inglese il controllo sulla matita fallisce.

> Ticket: oc:9252
> Stato: approvata il 2026-12-29, con gli aggiornamenti del controllo dei rischi confermati lo stesso giorno

# Sito WordPress: mettere in cache le pagine

Parte di Sardegna Sentieri: cosa dichiara il child, come si installa e come si prova. Il meccanismo è nell'overview con lo
stesso nome in `wp-package`; qui non si ripete.

## Cosa cambia

Le pagine del sito si calcolano una volta e poi si leggono da un file, finché la redazione o lo shard non cambiano qualcosa. Un
amministratore accende e spegne la cache dal pannello.

## Perché

Le liste di news, eventi, «Da sapere» ed enti hanno le voci dei filtri come link, e i crawler ne aprono tutte le combinazioni
(knowledge 9232). Il team, allo scrum del 29/12/2026, ha chiesto di far diventare le pagine «letture da file», cominciando da
queste liste.

## Punto di partenza

- `themes/forestas-child/inc/griglie.php` legge i filtri delle liste editoriali (`FORESTAS_FILTER_FIELDS`, `q`), `inc/entes.php`
  quelli degli enti (`FORESTAS_ENTES_TYPE_PARAM`), `inc/notices.php` l'ordine degli avvisi. Una combinazione senza risultati costa
  quanto una con risultati.
- `inc/notices.php` tiene gli avvisi per 60 secondi e li rinnova alla visita.
- `inc/slide-order.php` scrive l'ordine delle slide direttamente nel database, senza `save_post`; footer, home e conteggi delle
  tab stanno in option.
- Tutte le scritture del pannello fatte dal child passano da `$wpdb` e finiscono nelle tabelle dei contenuti o in `wp_options`;
  fanno eccezione le lingue dei traduttori, che stanno nei dati dell'utente e non cambiano le pagine. Nessuno script di
  `docker/scripts/`, `bin/` e `cron/` scrive nel database fuori da WordPress.
- Nel codice che crea le pagine solo l'anno del footer dipende dalla data di oggi (`functions.php`).
- Il cookie della lingua di WPML non decide nessuna pagina: con il cookie in inglese le pagine italiane restano italiane, e la
  ricerca manda sempre la lingua nella richiesta.
- Nel database locale nessun contenuto usa moduli, captcha, conti alla rovescia o liste in ordine casuale di Impreza. Se in un
  altro ambiente ce ne fosse uno con un nonce, la sua pagina non si salva (requisito 8 del plugin).
- `docker/scripts/init-wordpress.sh` crea `wp-config.php` solo se manca, senza `WP_CACHE`. `wp-content` è nel volume permanente.
- `docker/configs/php/wp-hardening.conf` spegne PHP in `wp-content/cache`, ma i file di quella cartella si leggono da un
  indirizzo.
- Il 29/12/2026 il team ha deciso, in un lavoro a parte, che i filtri di news e «Da sapere» non stanno più nell'indirizzo e si
  mandano in POST. Le liste filtrate così non passano dalla cache, e i crawler non le seguono. Il resto non cambia: ricerca,
  percorsi e punti di interesse tengono i filtri nell'indirizzo, così un risultato filtrato si può condividere.

## Requisiti

- <a id="r1"></a>**R1** — Tutti i filtri del sito funzionano come prima con la cache accesa: news, eventi, «Da sapere», enti,
  avvisi, ricerca, sentieri, itinerari, cammini e punti di interesse, in italiano e in inglese, con le pagine successive.
- <a id="r2"></a>**R2** — Un filtro nuovo del child o del `config.json` entra nella cache senza un secondo elenco da
  tenere aggiornato a mano. Se un parametro sfugge, la pagina è giusta e si calcola come oggi, senza copia. Un test
  fallisce se il child legge dall'indirizzo un parametro che non ha dichiarato, o se ne dichiara uno che non legge più:
  chi sposta un filtro in POST lo scopre dal test e lo passa nell'elenco dei parametri da ignorare.
- <a id="r3"></a>**R3** — Si vedono alla visita successiva anche le modifiche della redazione che non passano dal salvataggio di
  un contenuto: ordine delle slide, home, footer, conteggi delle tab, nomi e dati dei termini, menu, traduzioni, opzioni di
  Impreza, parte da vedere e crediti delle foto. Un test le ripete una per una.
- <a id="r4"></a>**R4** — Avvisi ed enti cambiati in Nova si vedono da soli in ogni pagina che li mostra: gli avvisi entro
  un minuto da quando lo shard li pubblica, anche se il tema ha ancora in memoria quelli di prima, gli enti entro
  l'intervallo scelto nel pannello, un minuto se nessuno lo cambia, più il minuto del controllo.
- <a id="r5"></a>**R5** — Un WordPress nuovo e uno già installato sono pronti per la cache dopo `wordpress-up.sh`, senza passi a
  mano sul server. La cache resta spenta finché un amministratore non la accende; un riavvio del container o un rilascio non
  cambia la sua scelta.
- <a id="r6"></a>**R6** — Le pagine salvate non si possono aprire da un indirizzo diretto.
- <a id="r7"></a>**R7** — Dopo un rilascio del child le pagine salvate prima non si usano più, anche se il numero di
  versione del tema è rimasto lo stesso: è successo in due degli ultimi dieci rilasci.
- <a id="r8"></a>**R8** — Richiedendo gli indirizzi con filtri chiesti dai crawler, ogni pagina già chiesta arriva dalla copia,
  anche con i filtri in un altro ordine. La prova si fa in locale, poi su dev e UAT; usa solo gli indirizzi, senza dati dei
  visitatori, e l'elenco non entra nel repo.
- <a id="r9"></a>**R9** — Una guida dice come accendere, svuotare e spegnere la cache; come capire se una pagina viene
  dalla copia; come vede il sito chi non è collegato (finestra in incognito); il comando per spegnerla dal server se il
  pannello non si apre; che prima di tornare a una versione precedente si spegne; cosa guardare nel riquadro nelle prime
  24 ore in produzione, e con quali valori spegnere. Dev e UAT non bastano: in produzione gli altri plugin scrivono di
  più.
- <a id="r10"></a>**R10** — La cache funziona sia con i filtri di news e «Da sapere» nell'indirizzo, sia con i filtri in POST,
  qualunque dei due lavori entri prima. Quando passano in POST: i vecchi indirizzi con i filtri ricevono tutti la stessa copia,
  quella della lista intera; la risposta a un filtro in POST si calcola ogni volta e non tocca le copie.

## Rischi

Tutti risolti prima di partire. Le prove sono del 29/12/2026, sul prototipo e sul registro delle visite del 28/12, usato solo per
ora, indirizzo e codice di risposta.

- **Le combinazioni restano molte** finché i filtri di news e «Da sapere» stanno nell'indirizzo. Rigiocando le 997.000
  pagine servite il 28/12 sarebbero 190.000 copie diverse, circa 5 GB. Soluzione: il massimo su disco del plugin (requisito 11, 1
  GB). Prova: con quel massimo il 76% delle pagine arriva dalla copia; in produzione ci sono 113 GB liberi. Quando i
  filtri passano in POST le copie scendono a 4.200, poco più di 100 MB, e dalla copia arriva il 99,6%, il 98% anche
  svuotando la cache ogni 5 minuti.
- **I filtri di news e «Da sapere» cambiano durante questo lavoro.** Soluzione: [R2](#r2) e [R10](#r10). Prova: passati i
  filtri nell'elenco dei parametri da ignorare, 60 vecchi indirizzi diversi fanno un calcolo solo e ricevono la lista
  intera; le copie fatte prima non si usano più; il POST non passa dalla cache; i filtri degli enti e della ricerca
  continuano a funzionare.
- **Una modifica fatta direttamente nel database** non passa da WordPress. Soluzione: il controllo del plugin (requisito 19), senza premere
  il pulsante. Prova: quattro modifiche con un client MySQL e un dump caricato durante le visite si vedono da soli.
- **Un avviso non si vede** perché lo shard era fermo quando la pagina è stata calcolata: `inc/notices.php` in quel caso
  usa l'ultima copia buona e la dà per buona. Soluzione: il child dichiara al plugin da quali avvisi nasce la pagina, e
  quando non ne ha la pagina non si salva. Prova: shard fermo, si vede l'ultima copia; quando torna con un avviso
  cambiato, si vede da solo.
- **Un avviso cambiato arriva in ritardo.** Il tema tiene gli avvisi in memoria per 60 secondi: la cache si accorgeva del
  cambio, ma il tema le ridava il testo vecchio, e in quel minuto home e avvisi si calcolavano a ogni visita. Soluzione:
  quando il controllo vede un avviso diverso, il tema lo rilegge subito, una volta sola. Prova: 40 visite dopo la
  modifica, l'avviso si vede al primo controllo e ogni pagina si calcola una volta, contro 34 di prima.

## Out of scope

- Cambiare i filtri delle liste e il `robots.txt`, che è pronto con oc:9232.
- Accendere la cache in produzione: si decide al rilascio.
- Segnalazioni e recensioni (oc:9135, oc:9179), che non sono in `develop`: quando entrano, i loro moduli seguono le esclusioni del
  plugin.

## Moduli toccati

Previsti, tutti in `wp-forestas`:

- `themes/forestas-child/inc/page-cache.php` (nuovo), `functions.php`, `inc/slide-order.php`, `inc/notices.php`, `inc/entes.php`;
- `docker/scripts/init-wordpress.sh`, `docker/configs/php/wp-hardening.conf`;
- `themes/forestas-child/tests/`, `docs/howto/`, `docs/knowledge/`, `CLAUDE.md`.

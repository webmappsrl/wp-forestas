# Accendere, controllare e spegnere la cache delle pagine

La cache la fa il plugin `wp-package`; qui c'è cosa fare sul sito. Come funziona e perché:
[docs/knowledge/9252-cache-delle-pagine.md](../knowledge/9252-cache-delle-pagine.md).

## Accendere, svuotare, spegnere

Dal pannello, con un utente amministratore: **Impostazioni → WP Package**, riquadro «Cache delle pagine». Vale subito.

- **Accendi la cache delle pagine**: se manca qualcosa il riquadro dice cosa. Su un server appena aggiornato la costante `WP_CACHE`
  la scrive l'init: se manca, si lancia `scripts/wordpress-up.sh` di `forestas`.
- **Svuota la cache**: di norma non serve, le pagine si rifanno da sole. È per i casi dubbi.
- **Durata massima**: dopo quanto una pagina si rifà anche se niente è cambiato. Di partenza 1 ora; si può passare a 8 o a 24 ore quando le
  prove dicono che ogni modifica si vede da sola. Si sceglie dalla tendina e si preme «Salva la durata»: vale subito, anche per le copie già
  fatte, e non svuota la cache. Le modifiche non aspettano questo tempo. Dopo la mezzanotte le pagine si rifanno comunque tutte.
- **Spegni la cache delle pagine**: cancella le copie; il sito torna a calcolare ogni pagina.

Dal server, quando il pannello non si apre:

```bash
docker exec wordpress-<nome> wp --allow-root wmwp page-cache off      # anche: on, clear, status
docker exec wordpress-<nome> wp --allow-root option update wmwp_page_cache_max_age 3600   # durata massima: 3600, 28800 o 86400 secondi
```

Se WordPress non parte proprio, un file vuoto ferma la cache dalla visita dopo; togliendolo riparte:

```bash
docker exec wordpress-<nome> touch /var/www/html/wp-content/cache/wp-package-pages/off
```

**Prima di tornare a una versione di `wp-package` senza cache si spegne.** Se ci si dimentica il sito funziona lo stesso, senza copie, ma
l'interruttore resta acceso: quando si rimette la versione nuova la cache riparte da sola.

## Capire da dove viene una pagina

```bash
curl -s -o /dev/null -D - https://<sito>/sentieri/ | grep -i x-wmwp
```

- `X-WMWP-Cache: hit`: dalla copia.
- `X-WMWP-Cache: stale`: dalla copia di prima, mentre un'altra visita calcola quella nuova. Dura 10 secondi al massimo.
- `X-WMWP-Cache: miss`: calcolata adesso. `X-WMWP-Cache-Saved` dice se è stata salvata e, se no, perché.
- `X-WMWP-Cache: bypass; …`: non passa dalla cache, con il motivo.

I motivi sono spiegati nel `README.md` di `wp-package`, «Cache delle pagine».

**Chi è collegato al pannello non riceve mai le copie.** Per vedere il sito come un visitatore si apre una finestra in incognito.

## Quante visite arrivano dalla copia

Il registro di Apache del container ha in fondo a ogni riga l'esito (`cache="…"`), il motivo se la pagina non si salva (`saved="…"`) e i
millisecondi della risposta (`ms=…`). Il conto delle ultime 24 ore, dal server:

```bash
docker logs --since 24h wordpress-<nome> 2>/dev/null | grep -v 'WP Package page cache' | awk '
  match($0, /cache="[^"]*"/) {
    e = substr($0, RSTART + 7, RLENGTH - 8); if (e == "-" || e == "bypass; not-a-page") next
    if (match($0, /saved="no[^"]*"/)) e = e " " substr($0, RSTART + 7, RLENGTH - 8)
    n[e]++; ms[e] += substr($NF, 4); t++
  }
  END { for (e in n) printf "%6d  %4.1f%%  %5d ms  %s\n", n[e], 100 * n[e] / t, ms[e] / n[e], e }' | sort -rn
```

Per ogni esito dà quante visite, la percentuale e il tempo medio. `hit` e `stale` arrivano dalla copia. Restano fuori file, servizi di
WordPress e le richieste che la cache fa a sé stessa; ci sono anche i bot. Se `bypass; parameter` è alto, un parametro non è dichiarato:
quale, lo dicono gli indirizzi (`grep 'cache="bypass; parameter"'`). Ricreando il container il registro riparte da zero.

**Molti `miss` sono normali**: di partenza una copia dura al massimo un'ora, e tanti indirizzi si aprono di rado. La stima, sulle visite
vere di un giorno, è di circa una su quattro dalla copia; con una durata di 8 ore sarebbe una su due. Ogni modifica della redazione ne
toglie qualcuna.

## Una modifica non si vede

1. Guardare la pagina in una finestra in incognito, e ricaricarla dopo qualche secondo: chi arriva mentre la pagina nuova si calcola
   riceve ancora quella di prima.
2. Se è una modifica in Nova, aspettare un minuto da quando lo shard l'ha pubblicata. Gli elenchi di percorsi e punti di interesse, gli
   indirizzi delle schede dopo un cambio di nome, e gli enti seguono invece l'intervallo scelto in «Aggiornamento dei dati dello shard»,
   sopra il riquadro della cache, come senza cache: di partenza un'ora per percorsi e punti di interesse, un minuto per gli enti. Per non
   aspettare si preme lì «Aggiorna ora». Per un ente si aspettano quindi circa due minuti; i nomi dei suoi
   sentieri nella griglia «Sentieri gestiti» seguono invece l'ora degli elenchi.
3. Se è la scheda di un sentiero, in Nova si lancia «Aggiorna Tracks su AWS» su quel sentiero: il salvataggio da solo non riscrive il
   file che il sito legge. Non dipende dalla cache.
4. Per sapere se la causa è la cache si apre la stessa pagina con `?prova=1` in fondo all'indirizzo: così si calcola sempre. Se anche lì
   la modifica manca, la cache non c'entra.
5. Se non basta, «Svuota la cache»: se così compare, è un difetto della cache. Segnare quale modifica era, poi spegnere se il dato
   sbagliato è importante.
6. Se la modifica è comparsa da sola, ma solo quando è passata la «Durata massima» del riquadro (di partenza un'ora) o la mezzanotte, può
   essere lo stesso difetto: la copia è scaduta. Va segnalata comunque, tranne per gli elenchi di percorsi e punti di interesse, che possono
   metterci un'ora di loro (punto 2).

## Un filtro nuovo, o un filtro che non si usa più

- **Filtro nuovo nell'indirizzo** (`?nome=…`): si dichiara in `themes/forestas-child/inc/page-cache.php`. Se manca, le sue pagine si
  calcolano a ogni visita. `tests/page-cache-params.php` fallisce e dice quale parametro manca. Un filtro aggiunto a
  `FORESTAS_FILTER_PARAMS` (`inc/griglie.php`), o una faccetta delle griglie dei percorsi, si dichiara da solo.
- **Filtro che non si legge più dall'indirizzo**: il nome va in `FORESTAS_PAGE_CACHE_RETIRED_PARAMS`, nello stesso file, con le chiavi
  delle pagine che non lo leggono più. I vecchi indirizzi che lo hanno ancora, compresi quelli che i bot conoscono, ricevono tutti la
  stessa pagina senza filtri: un calcolo solo. Serve per esempio il giorno in cui si tolgono i nomi di prima di oc:9239 (`tag`,
  `tipologia`, `anno`, `argomento`).
  - `'tags' => [ 'tutte-le-news' ]`: solo la pagina delle news, in italiano e in inglese. Gli eventi, che usano gli stessi `tags` e
    `years`, continuano a leggerlo.
  - `'tags' => [ 'da_sapere' ]`: l'elenco «Tutti i Da sapere», che non è una pagina ma l'archivio di quel tipo di contenuto: si scrive
    il nome del tipo, con il trattino basso.
  - `'tag' => []`: tutto il sito. Il test fallisce se qualche pagina lo legge ancora. Per un filtro ritirato da una pagina sola il
    test non può saperlo: va provato a mano che la pagina non lo legga più.
- **Prima si cambiano i link**: quelli di tag e categorie (`inc/term-links.php`) portano a `?tags=` e `?categories=`. Se una pagina non
  legge più quel filtro, il link mostrerebbe la lista intera.

## Le pagine sempre pronte

Home, «Tutte le news» e «Sentieri», in italiano e in inglese, si ricalcolano da sole, senza aspettare che qualcuno apra proprio quelle: di
norma entro un paio di minuti da uno svuotamento, e comunque ogni 5 minuti, quindi anche quando sono scadute (durata massima, o mezzanotte)
o dopo una modifica in Nova. Le fa WP-Cron, che parte con una visita qualunque: se nessuno apre il sito non si prepara niente.
L'elenco è `FORESTAS_PAGE_CACHE_PREPARED` in `themes/forestas-child/inc/page-cache.php` (chiavi delle pagine; la home c'è
sempre). Il plugin ne prende 10 al massimo, contando ogni lingua: si aggiunge una pagina solo se è fra le più visitate.

## La prima volta in produzione

Si accende solo quando lo decide il dev, dopo dev e UAT. Per le prime 24 ore si guarda il riquadro: quante volte la cache si è
svuotata e perché, i controlli falliti, lo spazio. «Ultima modifica trovata» è la data di una modifica fatta da fuori WordPress, o di un
rilascio: fa rifare le pagine ma non conta come svuotamento. Dal registro si vede quante visite arrivano dalla copia.

Si spegne se:

- in un'ora in cui la redazione non lavora ci sono più di 12 svuotamenti (riga «Svuotamenti nell'ultima ora» del riquadro, con i motivi);
- i controlli dello shard o del database falliscono per più di 10 minuti di fila, **ma shard e database rispondono**. Nel riquadro si vede
  così: l'ultimo controllo riuscito è di più di 10 minuti fa e quello fallito è più recente. Un controllo fallito seguito da uno riuscito
  non conta;
- una pagina mostra un dato vecchio da più di 5 minuti **e la causa è la cache**: con `?prova=1` in fondo all'indirizzo la modifica c'è,
  senza no. Prima si guardano i punti 2, 3 e 4 di «Una modifica non si vede»: gli elenchi di percorsi e punti di interesse possono
  metterci un'ora di loro, e la scheda di un sentiero vuole «Aggiorna Tracks su AWS».

**Se lo shard o il database sono fermi la cache si lascia accesa**: sono le copie a tenere in piedi le pagine, e spegnendo si cancellano.
Nel dubbio si lascia accesa. Per capirlo:

- lo shard risponde se si aprono **sia Nova sia la scheda di un sentiero nella webapp**: i file dei sentieri e la configurazione dell'app
  stanno in uno spazio a parte, che può essere fermo anche quando Nova si apre;
- il database risponde se si apre il pannello di WordPress.

Le copie bastano però solo fino alla «Durata massima» o alla mezzanotte. Dopo, con il database fermo le pagine danno errore; con lo shard
fermo il sito usa i dati che ha già, e alcune schede danno errore.

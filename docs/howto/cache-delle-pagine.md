# Accendere, controllare e spegnere la cache delle pagine

La cache la fa il plugin `wp-package`; qui c'è cosa fare sul sito. Come funziona e perché:
[docs/knowledge/9252-cache-delle-pagine.md](../knowledge/9252-cache-delle-pagine.md).

## Accendere, svuotare, spegnere

Dal pannello, con un utente amministratore: **Impostazioni → WP Package**, riquadro «Cache delle pagine». Vale subito.

- **Accendi la cache delle pagine**: se manca qualcosa il riquadro dice cosa. Su un server appena aggiornato la costante `WP_CACHE`
  la scrive l'init: se manca, si lancia `scripts/wordpress-up.sh` di `forestas`.
- **Svuota la cache**: di norma non serve, le pagine si rifanno da sole. È per i casi dubbi.
- **Spegni la cache delle pagine**: cancella le copie; il sito torna a calcolare ogni pagina.

Dal server, quando il pannello non si apre:

```bash
docker exec wordpress-<nome> wp --allow-root wmwp page-cache off      # anche: on, clear, status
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
- `X-WMWP-Cache: miss`: calcolata adesso. `X-WMWP-Cache-Saved` dice se è stata salvata e, se no, perché.
- `X-WMWP-Cache: bypass; …`: non passa dalla cache, con il motivo.

I motivi sono spiegati nel `README.md` di `wp-package`, «Cache delle pagine».

**Chi è collegato al pannello non riceve mai le copie.** Per vedere il sito come un visitatore si apre una finestra in incognito.

## Una modifica non si vede

1. Guardare la pagina in una finestra in incognito.
2. Se è una modifica in Nova, aspettare un minuto da quando lo shard l'ha pubblicata. Gli elenchi dei percorsi e gli enti seguono
   invece l'intervallo scelto in «Aggiornamento dei dati dello shard», sopra il riquadro della cache, come senza cache: di partenza
   un'ora per gli elenchi dei percorsi e un minuto per gli enti. Per un ente si aspettano quindi circa due minuti.
3. Se è la scheda di un sentiero, in Nova si lancia «Aggiorna Tracks su AWS» su quel sentiero: il salvataggio da solo non riscrive il
   file che il sito legge. Non dipende dalla cache.
4. Per sapere se la causa è la cache si apre la stessa pagina con `?prova=1` in fondo all'indirizzo: così si calcola sempre. Se anche lì
   la modifica manca, la cache non c'entra.
5. Se non basta, «Svuota la cache»: se così compare, è un difetto della cache. Segnare quale modifica era, poi spegnere se il dato
   sbagliato è importante.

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

## La prima volta in produzione

Si accende solo quando lo decide il dev, dopo dev e UAT. Per le prime 24 ore si guarda il riquadro: quante volte la cache si è
svuotata e perché, i controlli falliti, lo spazio.

Si spegne se:

- in un'ora in cui la redazione non lavora ci sono più di 12 svuotamenti;
- i controlli dello shard o del database falliscono per più di 10 minuti di fila;
- una pagina mostra un dato vecchio da più di 5 minuti.

> Ticket: oc:9163
> Stato: approvata il 2026-12-16

# Gli URL correlati della traccia non arrivano al sito WordPress

Solo `wp-forestas`, nel child `forestas-child`. Lo shard, `wm-package` e il plugin `wp-package` non cambiano: il dato
arriva già al sito.

## Cosa cambia

Le schede di sentieri, itinerari, cammini e punti di interesse mostrano la sezione «Collegamenti» («Links» in inglese),
con i link correlati inseriti nel catasto. Sta subito sotto «Allegati», e compare solo se la scheda ha almeno un link.

## Perché

Alla call del 15/12 il referente del cliente ha chiesto se i link vanno lasciati nel testo della scheda o messi in un
campo dedicato. Il campo c'è, app e webapp lo mostrano, il sito no: chi ripulisce il testo spostando i link li fa
sparire dalle pagine del sito. Al cliente è stato detto che torneranno visibili appena il sito legge il campo.

Decisioni del dialogo con il dev (16/12):

- **Anche i POI**, non solo le tracce del titolo: il campo è lo stesso e il problema è identico.
- **Aspetto, posizione e apertura del vecchio sito**, che mostrava gli stessi link su percorsi e POI sotto gli allegati.
  Nel wireframe la sezione non c'è.

## Punto di partenza

- In Nova il campo è «Related URL» (`properties->related_url`, etichetta → indirizzo), su `EcTrack` e su `EcPoi`. Nel
  JSON che il sito legge esce in `properties.related_url`, non dentro `properties.forestas`.
- In produzione, il 16/12, hanno link 74 tracce su 776 (142 link) e 47 POI su 954 (54 link). Sono tutti indirizzi
  `http` o `https`, e tutte le etichette sono in italiano.
- `themes/forestas-child/wp-package/track.php` e `poi.php` non leggono `related_url`. Controllate in produzione una
  traccia (Cammino di Santu Jacu, da Mandas a Nughedu Santa Vittoria) e un POI (Cala Luna): i link non ci sono.
- Il child mostra già dei «Collegamenti» con la stessa resa, `.forestas-link-freccia`: in news ed eventi
  (`forestas_collegamenti()`, `inc/contenuti.php`) e negli enti (`templates/ente-detail.php`). Per gli enti,
  `forestas_entes_links()` (`inc/entes.php`) legge già un `related_url` con la stessa forma.
- Nel vecchio sito (`field--field-collegamenti.html.twig`): titolo di sezione grande, elenco con la freccia davanti,
  stessa scheda del browser, etichetta intera. Su percorsi e POI il campo non era traducibile.

## Requisiti

- <a id="r1"></a>**R1** — La scheda di una traccia con link correlati mostra la sezione «Collegamenti» subito sotto il
  posto di «Allegati», con un link per ogni voce del campo, nell'ordine in cui arrivano dallo shard.
- <a id="r2"></a>**R2** — La scheda di un POI con link correlati mostra la stessa sezione, nello stesso posto.
- <a id="r3"></a>**R3** — Senza link da mostrare (campo assente, vuoto, o con sole voci scartate da [R5](#r5)) la sezione
  non compare, nemmeno il titolo.
- <a id="r4"></a>**R4** — Il titolo è come quello delle altre sezioni della scheda; ogni link ha la freccia davanti,
  l'etichetta intera e si apre nella stessa scheda del browser.
- <a id="r5"></a>**R5** — Una voce senza etichetta mostra l'indirizzo come testo; una voce senza indirizzo, o con un
  protocollo non ammesso da WordPress (per esempio `javascript:`), non si mostra.
- <a id="r6"></a>**R6** — Nella pagina inglese il titolo è «Links» e le etichette restano quelle del catasto, segnate come
  italiane per lo screen reader.
- <a id="r7"></a>**R7** — La sezione si usa da tastiera e con lo screen reader, rispetta i contrasti WCAG 2.2 AA e a 320px
  di larghezza un'etichetta o un indirizzo lungo va a capo senza allargare la pagina.
- <a id="r8"></a>**R8** — La lettura di `related_url` sta in una funzione sola, usata da tracce, POI ed enti; la pagina
  degli enti resta identica.

## Rischi

- **La lettura dei link degli enti è già in produzione**, e [R8](#r8) la mette in comune con tracce e POI: un errore lì
  romperebbe anche gli enti. La funzione non cambia comportamento, e i test degli enti sui collegamenti devono passare
  senza modifiche alle attese.
- **Il campo si scrive a mano in Nova**, quindi può contenere qualsiasi cosa: un valore che non è un elenco non deve
  dare errori, e un indirizzo o un'etichetta ostile non deve arrivare nella pagina ([R5](#r5)). I test lo provano con
  dati ostili.
- **Un import da Sardegna Sentieri riscrive il campo** con i link di Drupal, e un link messo a mano in Nova si perde. In
  produzione l'import non si lancia; su dev e UAT i link di prova possono sparire.

## Out of scope

- I link correlati nelle schede PDF: le genera lo shard (`ForestasPrintSheet`), che oggi non li stampa.
- Un'etichetta inglese per i link: il campo del catasto ha una lingua sola.

## Moduli toccati

Previsti, in `themes/forestas-child/`:

- `inc/dettaglio.php`, `inc/entes.php`: lettura dei link e HTML della sezione
- `wp-package/track.php`, `wp-package/poi.php`: la sezione sotto «Allegati»
- `assets/css/dettaglio.css`, `style.css` (solo `Version`)
- `tests/dettaglio.php`, `tests/entes-view.php`
- `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md` (nella radice del repo)

> Ticket: oc:9163
> Stato: chiusa il 2026-12-16 · approvata il 2026-12-16

# Gli URL correlati della traccia non arrivano al sito WordPress

Solo `wp-forestas`, nel child `forestas-child`. Lo shard, `wm-package` e il plugin `wp-package` non cambiano: il dato
arriva già al sito.

## Cosa cambia

Le schede di sentieri, itinerari, cammini e punti di interesse mostrano la sezione «Collegamenti» («Links» in inglese),
con i link correlati inseriti nel catasto. Sta subito sotto «Allegati», e compare solo se la scheda ha almeno un link.

In tutto il sito si aprono in una nuova finestra gli «Allegati» (percorsi, POI, news, eventi, «da sapere» e pagine) e i
«Collegamenti» (percorsi, POI, enti, news ed eventi).

## Perché

Alla call del 15/12 il referente del cliente ha chiesto se i link vanno lasciati nel testo della scheda o messi in un
campo dedicato. Il campo c'è, app e webapp lo mostrano, il sito no: chi ripulisce il testo spostando i link li fa
sparire dalle pagine del sito. Al cliente è stato detto che torneranno visibili appena il sito legge il campo.

Decisioni del dialogo con il dev (16/12):

- **Anche i POI**, non solo le tracce del titolo: il campo è lo stesso e il problema è identico.
- **Aspetto e posizione del vecchio sito**, che mostrava gli stessi link su percorsi e POI sotto gli allegati. Nel
  wireframe la sezione non c'è.
- **Nuova finestra per tutti i collegamenti e gli allegati**, chiesta dopo aver visto le schede in locale. Sul vecchio
  sito i collegamenti si aprivano nella stessa scheda e gli allegati si scaricavano.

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
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `traccia: sezione «Collegamenti» con i link in ordine`
- <a id="r2"></a>**R2** — La scheda di un POI con link correlati mostra la stessa sezione, nello stesso posto.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `POI: sezione «Collegamenti» con i link in ordine`
- <a id="r3"></a>**R3** — Senza link da mostrare (campo assente, vuoto, o con sole voci scartate da [R5](#r5)) la sezione
  non compare, nemmeno il titolo.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `senza link da mostrare: nessuna sezione «Collegamenti»`
- <a id="r4"></a>**R4** — Il titolo è come quello delle altre sezioni della scheda; ogni link ha la freccia davanti,
  l'etichetta intera e si apre in una nuova finestra, annunciata allo screen reader.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `collegamenti: un link per voce, con la freccia, in una nuova finestra annunciata`
- <a id="r5"></a>**R5** — Una voce senza etichetta mostra l'indirizzo come testo; una voce senza indirizzo, o con un
  protocollo non ammesso da WordPress (per esempio `javascript:`), non si mostra.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `collegamenti: in ordine, senza le voci da scartare`
- <a id="r6"></a>**R6** — Nella pagina inglese il titolo è «Links» e le etichette restano quelle del catasto, segnate come
  italiane per lo screen reader.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `pagina inglese: sezione «Links» in traccia e POI`
- <a id="r7"></a>**R7** — La sezione si usa da tastiera e con lo screen reader, rispetta i contrasti WCAG 2.2 AA e a 320px
  di larghezza un'etichetta o un indirizzo lungo va a capo senza allargare la pagina.
  - Verifica: a mano — agente, 2026-12-16: VoiceOver in Safari 26.4 su un cammino, la sua pagina inglese e un POI, prima
    della nuova finestra; con la nuova finestra, axe 4.14.1 su WebKit a 1366 e 320px su undici pagine e nome accessibile
    dei link. Tastiera, focus e indirizzo lungo senza spazi provati in locale
- <a id="r8"></a>**R8** — La lettura di `related_url` sta in una funzione sola, usata da tracce, POI ed enti; nella
  pagina degli enti i link si aprono come in [R4](#r4) e le etichette in inglese sono segnate come in [R6](#r6), il resto
  è identico.
  - Verifica: [entes-view.php](../../../themes/forestas-child/tests/entes-view.php) › `collegamenti: link della pagina inglese`
- <a id="r9"></a>**R9** — I «Collegamenti» di news ed eventi e gli «Allegati» di tracce, POI, news, eventi, «da sapere» e
  pagine si aprono in una nuova finestra, annunciata allo screen reader; un allegato che il browser sa mostrare si apre
  invece di scaricarsi.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `news, eventi, «da sapere» e pagine: allegati in una nuova finestra`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `news ed eventi: collegamenti in una nuova finestra, anche quelli interni`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `allegati e video in una nuova finestra`

## Rischi

- **Un import da Sardegna Sentieri riscrive il campo** con i link di Drupal, e un link messo a mano in Nova si perde. In
  produzione l'import non si lancia; su dev e UAT i link di prova possono sparire. Resta aperto: è scritto nella pagina di
  conoscenza 8969, voce «Collegamenti».

## Out of scope

- I link correlati nelle schede PDF: le genera lo shard (`ForestasPrintSheet`), che oggi non li stampa.
- Un'etichetta inglese per i link: il campo del catasto ha una lingua sola.
- «Pagina web» degli enti: è un altro campo (`website`) e si apre ancora nella stessa scheda.

## Moduli toccati

In `themes/forestas-child/`:

- `inc/dettaglio.php`, `inc/entes.php`: lettura dei link, HTML della sezione, allegati dei dettagli
- `inc/contenuti.php`: il link con la freccia e l'avviso della nuova finestra, in comune; collegamenti di news ed eventi
- `inc/pagine-statiche.php`: allegati di pagine, news, eventi e «da sapere»
- `inc/pagine-statiche-admin.php`: le frasi d'aiuto dell'editor
- `templates/ente-detail.php`: i link degli enti
- `wp-package/track.php`, `wp-package/poi.php`: la sezione sotto «Allegati»
- `assets/css/dettaglio.css`, `style.css` (solo `Version`)
- `tests/dettaglio.php`, `tests/entes-view.php`

Nella radice del repo: `CLAUDE.md` (indice) e le pagine di conoscenza 8758, 8759, 8760, 8969 e 8990.

> Ticket: oc:9163
> Overview approvata il 2026-12-16 · impronta `ca25ee2ecbb346adc7469f3eb06aacf628910935`

# Notes — Gli URL correlati della traccia non arrivano al sito WordPress

## Modifiche ai requisiti

### 2026-12-16 — I link si aprono in una nuova finestra

- **Requisito:** [R4](overview.md#r4)
- **Effetto:** modificato
- **Decide:** dev
- **Testo nuovo:**
  > Il titolo è come quello delle altre sezioni della scheda; ogni link ha la freccia davanti, l'etichetta intera e si
  > apre in una nuova finestra, annunciata allo screen reader.

### 2026-12-16 — Nella pagina degli enti cambia come si aprono i link

- **Requisito:** [R8](overview.md#r8)
- **Effetto:** modificato
- **Decide:** dev
- **Testo nuovo:**
  > La lettura di `related_url` sta in una funzione sola, usata da tracce, POI ed enti; nella pagina degli enti i link si
  > aprono come in [R4](overview.md#r4) e le etichette in inglese sono segnate come in [R6](overview.md#r6), il resto è
  > identico.

### 2026-12-16 — Nuova finestra anche per news, eventi e allegati

- **Requisito:** [R9](overview.md#r9)
- **Effetto:** aggiunto
- **Decide:** dev
- **Testo nuovo:**
  > I «Collegamenti» di news ed eventi e gli «Allegati» di tracce, POI, news, eventi, «da sapere» e pagine si aprono in
  > una nuova finestra, annunciata allo screen reader; un allegato che il browser sa mostrare si apre invece di
  > scaricarsi.

## Divergenze dal piano, task per task

### Task 1: lettura dei link e HTML dell'elenco

- **Il link non lo scrive `forestas_detail_links_html()`** (2026-12-16) ma `forestas_arrow_link()`, in comune con news,
  eventi ed enti: segue dalle «Modifiche ai requisiti».

### Task 2: sezione nelle schede, stile e verifica nel browser

- **Test anche sulle schede intere** (2026-12-16). `tests/dettaglio.php` genera già `track.php` e `poi.php`: la sezione,
  il suo posto, la pagina inglese e i casi senza link sono provati lì, e non solo a mano nel browser.
- **Nessun filtro temporaneo per la traccia** (2026-12-16). Il sito locale legge dallo shard di dev, dove 72 tracce hanno
  link: la verifica usa quelle.
- **Link largo quanto il testo e alto almeno 24px** (2026-12-16). Con la sola `.forestas-link-freccia` il link occupava
  tutta la riga, quindi lo spazio vuoto a destra lo apriva, ed era alto 22px. Vale solo per `.wm-links`: news, eventi ed
  enti non cambiano.
- **Freccia nel colore del tipo, non arancio** (2026-12-16): il perché è in «Decisioni». `Version` finale: 1.21.51,
  dopo il triangolino di «Bug trovati».

## Bug trovati

- **Pagina inglese degli enti** (2026-12-16): le etichette italiane dei «Links» uscivano senza `lang="it"`, da prima di
  questo ticket. Corretto con `forestas_related_link_html()`.
- **VoiceOver leggeva il triangolino «▾»** (2026-12-16) dei pulsanti del roadbook e dei gruppi dei dati («Tappa 2 ▾ contratto
  pulsante»), da prima di questo ticket. Corretto in `dettaglio.css` con il testo alternativo vuoto, come i pulsanti dei
  filtri. Riprovato con VoiceOver in Safari dopo la correzione, su un cammino: «Tappa 2 contratto pulsante», «MISURE
  contratto pulsante».

## Decisioni

- **2026-12-16 — La funzione degli enti si sposta e cambia nome** (`forestas_entes_links()` → `forestas_related_links()`),
  senza modifiche al corpo. Confronto fra la versione vecchia e la nuova sui 93 enti della copia locale, 10 con link:
  nessuna differenza. Scartato: una seconda funzione per tracce e POI, perché il campo e le regole sono gli stessi.

- **2026-12-16 — Freccia nel colore del tipo di contenuto** (`--wm-c`: lo stesso della barra dei titoli), chiesto dal dev
  dopo aver visto la scheda in locale. Scartato: l'arancio del tema (`--sase-arancio`), usato dagli enti. Anche il
  vecchio sito usava il colore del tipo: magenta nei POI e verde negli itinerari, misurati con il suo CSS. La freccia è
  decorativa e nascosta allo screen reader, quindi il suo contrasto non è un vincolo.

- **2026-12-16 — Come è stata verificata l'accessibilità.** VoiceOver in Safari 26.4 su un cammino, la sua pagina inglese e
  un POI: titolo di livello 2, «elenco 3 elementi», ogni link con la sua posizione, freccia non letta. axe 4.14.1 su
  WebKit a 1366 e 320px, WCAG 2.2 AA: nessuna violazione su cammino, itinerario, POI e pagina inglese. Tastiera, focus
  visibile, area dei link e spaziatura del testo misurati nello stesso motore.

- **2026-12-16 — Un solo punto scrive il link con la freccia** (`forestas_arrow_link()`) **e uno l'avviso della nuova
  finestra** (`forestas_new_window_note()`), in `inc/contenuti.php`: news, eventi, enti, percorsi e POI non possono
  aprirsi in modi diversi. Vale anche per i link verso pagine del sito, perché il dev ha chiesto tutti i collegamenti.
- **2026-12-16 — Tolto `download` dagli allegati.** Sui file del sito vince su `target="_blank"` e li fa scaricare; su
  quelli dello shard, che è un altro dominio, i browser lo ignorano. I KML si scaricano comunque, perché il browser non
  sa mostrarli. Il nome del file resta quello dell'indirizzo.
- **2026-12-16 — Fuori: «Pagina web» degli enti**, che è un altro campo (`website`) e si apre ancora nella stessa scheda.

## Follow-up

- **Menu principale con la spaziatura del testo allargata** (2026-12-16, WCAG 1.4.12): a 1366px le ultime due voci dell'header escono
  dalla finestra di 102px e si raggiungono scorrendo di lato. Riguarda tutte le pagine e l'header di oc:8757, non questa
  sezione: non toccato qui.
- **Al merge in `develop`** (2026-12-16): anche il branch di oc:9135 ha `Version: 1.21.51` e la stessa correzione del
  «▾». Chi entra per secondo alza `Version`, altrimenti il browser può tenere il `dettaglio.css` vecchio: Git segnala il
  conflitto sulle righe del «▾», non sulla versione.

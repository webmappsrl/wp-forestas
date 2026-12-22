> Ticket: oc:9197
> Stato: chiusa il 2026-12-22 · approvata il 2026-12-22

# Accordion nel testo di news-da sapere

## Cosa cambia

Nella schermata di modifica di news, eventi, «Da sapere» e pagine di testo compare un riquadro «Accordion»,
facoltativo: uno o più gruppi di voci, ogni voce con un titolo e un testo. Sul sito le voci diventano pannelli che si
aprono e si chiudono; ogni gruppo sta sotto la descrizione o sopra, a scelta della redazione.

Accordion, roadbook e gruppi dei dati dei percorsi usano lo stesso script.

## Perché

News, approfondimenti ed eventi importanti fanno anche da comunicati: sono lunghi e strutturati, e con soli titoli e
testo si leggono male. Il caso concreto portato dalla redazione nella call di formazione del 21/12/2026 è un articolo
di «Da sapere» con 21 domande e risposte, in crescita, oggi su un altro sito con un menu ad ancore. La richiesta scritta
del 17/12/2026 chiede gli accordion anche sui contenuti redazionali gestiti in WordPress: per questo ci sono le pagine.

In call la redazione ha preferito un riquadro separato, che può restare vuoto, a una modifica dell'editor della
descrizione.

## Punto di partenza

- `forestas_corpo_contenuto()` (`inc/contenuti.php`) stampa news, eventi e «Da sapere»: testo, allegati, collegamenti,
  galleria. Lo shortcode `[forestas_pagina_testo]` (`inc/pagine-statiche.php`) stampa le pagine con il template «Pagina
  di testo», che è anche quello delle pagine nuove (`inc/page-template.php`).
- Il riquadro «Allegati, collegamenti e galleria» (`inc/pagine-statiche-admin.php`, `assets/js/riquadro-pagina.js`) ha
  già elenchi con aggiungi, togli e trascina, ma nessun editor di testo e nessun comando di riordino da tastiera.
- Nel dettaglio dei percorsi ci sono due fisarmoniche con due script in `assets/js/dettaglio.js`: il roadbook (`.wm-rb`),
  che senza JavaScript e in stampa mostra solo le tappe aperte, e i gruppi dei dati (`.wm-gr`), che senza JavaScript
  sono aperti, si stampano per intero e si aprono con la ricerca del browser. CSS e script si caricano solo nei dettagli.
- La ricerca del sito (`inc/search.php`) usa `WP_Query` con `s`: legge titolo, riassunto e descrizione, non i meta.
- La sincronizzazione da Drupal scrive solo i meta del suo elenco (`docker/scripts/config/contenuti-lib.php`).

## Requisiti

### In redazione

- <a id="r1"></a>**R1** — Il riquadro «Accordion» compare nella schermata di modifica di news, eventi, «Da sapere» e delle pagine con il template «Pagina di testo», comprese le pagine nuove. Non compare nelle pagine composte in automatico (Home, elenchi, schede, griglie, carte, mappa, ricerca) né nelle slide.
  - Verifica: [accordion-admin.php](../../../themes/forestas-child/tests/accordion-admin.php) › `riquadro su news e pagina nuova`
- <a id="r2"></a>**R2** — Le voci si aggiungono, si tolgono e si riordinano, trascinandole o con pulsanti usabili da tastiera. Nella schermata sono chiuse, con il titolo visibile, e si aprono per modificarle.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale da redattore, 21 voci riordinate con le frecce e trascinandole
- <a id="r3"></a>**R3** — Ogni voce ha un titolo e un testo con un editor ridotto: grassetto, corsivo, elenchi, link e scheda «Codice». L'editor funziona anche nelle voci appena aggiunte e dopo un riordino, senza perdere il testo.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale da redattore, voci aggiunte, spostate e modificate anche dalla scheda «Codice», testo intatto dopo il salvataggio
- <a id="r4"></a>**R4** — Il riquadro contiene uno o più gruppi. Ogni gruppo ha le sue voci, un titolo facoltativo e la posizione: sotto la descrizione (predefinita) o sopra. Si parte con un gruppo solo; gli altri si aggiungono con «Aggiungi gruppo», si riordinano con pulsanti usabili da tastiera e si tolgono, con conferma se contengono testo. Una voce si sposta da un gruppo all'altro trascinandola o da tastiera, senza perdere testo, traduzione e indirizzo.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale da redattore, 21 voci in tre gruppi, voci spostate fra gruppi da tastiera e trascinandole, gruppi aggiunti, spostati e tolti
- <a id="r5"></a>**R5** — Ogni campo ha un aiuto per la redazione, legato al campo per il lettore di schermo, in italiano e in inglese: a cosa servono gli accordion, un esempio di titolo del gruppo, cosa cambia fra sopra e sotto, come scrivere il titolo di una voce, cosa può contenere il testo, dove vanno foto e documenti, come si traduce, e di compilare il Riassunto quando la descrizione è vuota, perché è il testo delle card e dei risultati della ricerca.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale, aiuti letti nella schermata e axe-core senza errori sui campi del riquadro
- <a id="r6"></a>**R6** — Una voce con solo il titolo o solo il testo è segnalata nella schermata; si salva così com'è e non esce sul sito finché non è completa. Una voce del tutto vuota non si salva.
  - Verifica: [accordion-admin.php](../../../themes/forestas-child/tests/accordion-admin.php) › `ordine e codici conservati, voce vuota scartata, incompleta salvata`
- <a id="r17"></a>**R17** — Nella schermata di modifica di una traduzione il riquadro è in sola lettura: mostra le voci e il link alla schermata di traduzione di WPML. Un contenuto che esiste solo in inglese, senza originale italiano, si modifica normalmente.
  - Verifica: [accordion-admin.php](../../../themes/forestas-child/tests/accordion-admin.php) › `traduzione in sola lettura`
- <a id="r18"></a>**R18** — Gli accordion fanno parte delle revisioni: la schermata delle revisioni mostra cosa è cambiato e il ripristino li riporta alla versione scelta. L'anteprima mostra le modifiche non ancora pubblicate. Togliere una voce che ha del testo chiede conferma.
  - Verifica: [accordion-admin.php](../../../themes/forestas-child/tests/accordion-admin.php) › `il ripristino riporta la voce tolta`
- <a id="r19"></a>**R19** — Ogni voce ha un pulsante «Copia link» con il suo indirizzo diretto ([R20](#r20)).
  - Verifica: a mano — sviluppo, 2026-12-22: in locale da redattore, link copiato e aperto

### Sul sito

- <a id="r7"></a>**R7** — Le voci complete compaiono nella posizione del loro gruppo, tutte chiuse; aprirne una non chiude le altre. I gruppi con la stessa posizione escono nell'ordine del riquadro. Un gruppo senza voci complete non esce, nemmeno con il suo titolo, e nella schermata è segnalato.
  - Verifica: [accordion.php](../../../themes/forestas-child/tests/accordion.php) › `gruppi: ordine del riquadro, senza quello che non ha voci complete`
- <a id="r8"></a>**R8** — Il titolo di un gruppo è un titolo di secondo livello e quelli delle sue voci di terzo; in un gruppo senza titolo le voci sono di secondo livello, come «Allegati».
  - Verifica: [accordion.php](../../../themes/forestas-child/tests/accordion.php) › `livelli dei titoli per gruppo`
- <a id="r9"></a>**R9** — [UX] Ogni voce è un pulsante dentro il suo titolo, usabile da tastiera, che il lettore di schermo annuncia come espanso o contratto; focus visibile, area cliccabile di almeno 44px e contrasti rispettano WCAG 2.2 AA.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale, axe-core WCAG 2.2 AA senza errori da 320 a 1280 px, tastiera e VoiceOver in Safari
- <a id="r10"></a>**R10** — Senza JavaScript e in stampa il testo di tutte le voci è visibile; nei browser che lo permettono, la ricerca nella pagina (Ctrl+F) apre la voce che contiene il testo.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale, stampa e pagina senza JavaScript con il testo di tutte le voci
- <a id="r11"></a>**R11** — Accordion, roadbook e gruppi dei dati dei percorsi usano un solo script. Nel dettaglio dei percorsi l'aspetto non cambia e la prima tappa resta aperta; il roadbook segue anche [R10](#r10).
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `roadbook: prima tappa aperta`
- <a id="r12"></a>**R12** — La ricerca del sito trova un contenuto anche per le parole dei titoli dei gruppi, dei titoli e dei testi delle voci che escono sul sito, nella lingua della ricerca, anche quando le parole cercate sono divise fra la descrizione e le voci. Markup e nomi dei campi non contano come testo.
  - Verifica: [accordion-search.php](../../../themes/forestas-child/tests/accordion-search.php) › `parole divise fra descrizione e voci`
- <a id="r13"></a>**R13** — In un contenuto protetto da password le voci non si vedono finché non si inserisce la password, e la ricerca del sito non rivela che le contengono.
  - Verifica: [accordion-search.php](../../../themes/forestas-child/tests/accordion-search.php) › `password: non trovato da un visitatore`
- <a id="r20"></a>**R20** — Ogni voce ha un indirizzo diretto che non cambia se la voce si sposta o cambia titolo: aprendolo, la pagina arriva sulla voce già aperta. Vale anche per un link dentro la stessa pagina.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale, link diretto e link interno aprono la voce, titolo visibile sotto la testata da 320 a 1280 px
- <a id="r21"></a>**R21** — Il testo di una voce esce con i paragrafi scritti dalla redazione e con la sola formattazione di [R3](#r3): titoli, immagini, tabelle, iframe e script incollati dalla scheda «Codice» non escono, nemmeno se arrivano dalla traduzione. Gli shortcode non si eseguono.
  - Verifica: [accordion.php](../../../themes/forestas-child/tests/accordion.php) › `testo: formattazione ammessa`
- <a id="r22"></a>**R22** — [UX] Al caricamento le voci non si vedono aperte prima di chiudersi, e la pagina non salta.
  - Verifica: [accordion.php](../../../themes/forestas-child/tests/accordion.php) › `voci chiuse solo dallo script`

### Dati e lingue

- <a id="r14"></a>**R14** — Titoli dei gruppi, titoli e testi delle voci si traducono con l'editor di traduzione di WPML; gruppi e posizioni si leggono dall'italiano. La pagina inglese mostra le voci inglesi, e salvare l'italiano non scrive le voci italiane sull'inglese.
  - Verifica: [accordion-wpml.php](../../../themes/forestas-child/tests/accordion-wpml.php) › `il riordino vale subito in inglese`
- <a id="r16"></a>**R16** — Ogni traduzione resta legata alla sua voce. Quando si salva l'italiano, le voci già tradotte prendono nella pagina inglese lo stesso ordine e quelle tolte spariscono, senza rifare la traduzione. Una voce nuova esce in inglese quando è tradotta, al suo posto nell'ordine, e fino ad allora la traduzione risulta da aggiornare. Vale anche quando si salva una traduzione iniziata prima delle modifiche all'italiano: in inglese non esce testo italiano e le voci tolte non tornano. Spostare voci o gruppi, anche una voce da un gruppo all'altro, vale subito in inglese e non segna la traduzione come da aggiornare. Un gruppo con il titolo non ancora tradotto esce in inglese con le voci tradotte e senza titolo.
  - Verifica: [accordion-wpml.php](../../../themes/forestas-child/tests/accordion-wpml.php) › `la voce spostata tiene la sua traduzione`
- <a id="r15"></a>**R15** — La sincronizzazione da Drupal non modifica e non cancella gli accordion, nemmeno sui contenuti che continua ad aggiornare.
  - Verifica: [accordion-import.php](../../../docker/scripts/config/tests/accordion-import.php) › `PASS`

## Rischi

- **Dipendenza da WPML.** L'allineamento delle traduzioni usa il modo in cui WPML scompone e ricompone i campi: un aggiornamento del plugin può cambiarlo senza errori. Dopo ogni aggiornamento si lancia `tests/accordion-wpml.php`, come scritto nella [pagina di conoscenza](../../knowledge/9197-accordion-dei-contenuti.md).
- **Dettagli dei punti di interesse.** Usano lo script unico ([R11](#r11)), ma in locale la pagina di prova risponde 503: si guardano su dev, come scritto nella messa in opera di [notes.md](notes.md#messa-in-opera).

## Out of scope

- Slide della home e pagine composte in automatico.
- La scheda FAQ di «Da sapere» resta un elenco, come detto nella call del 21/12/2026.
- La barra colorata accanto ai titoli della descrizione: oc:9214.
- Foto, allegati e titoli dentro il testo di una voce.

## Moduli toccati

Solo `wp-forestas`; niente in `wp-package` né nello shard `forestas`.

- `themes/forestas-child/`: `assets/css/accordion-admin.css`, `assets/css/accordion.css`, `assets/css/dettaglio.css`, `assets/js/accordion-admin.js`, `assets/js/accordion.js`, `assets/js/dettaglio.js`, `functions.php`, `inc/accordion-admin.php`, `inc/accordion.php`, `inc/contenuti.php`, `inc/dettaglio.php`, `inc/pagine-statiche.php`, `inc/search.php`, `style.css`, `tests/accordion-admin.php`, `tests/accordion-search.php`, `tests/accordion-wpml.php`, `tests/accordion.php`, `tests/dettaglio.php`, `tests/editor-save-other-post.php`, `wp-package/track.php`, `wpml-config.xml`
- `CLAUDE.md`
- `docker/scripts/config/tests/accordion-import.php`
- `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`
- `docs/knowledge/9197-accordion-dei-contenuti.md`

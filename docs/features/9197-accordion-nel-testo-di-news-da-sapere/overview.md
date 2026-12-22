> Ticket: oc:9197
> Stato: approvata il 2026-12-22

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
- <a id="r2"></a>**R2** — Le voci si aggiungono, si tolgono e si riordinano, trascinandole o con pulsanti usabili da tastiera. Nella schermata sono chiuse, con il titolo visibile, e si aprono per modificarle.
- <a id="r3"></a>**R3** — Ogni voce ha un titolo e un testo con un editor ridotto: grassetto, corsivo, elenchi, link e scheda «Codice». L'editor funziona anche nelle voci appena aggiunte e dopo un riordino, senza perdere il testo.
- <a id="r4"></a>**R4** — Il riquadro contiene uno o più gruppi. Ogni gruppo ha le sue voci, un titolo facoltativo e la posizione: sotto la descrizione (predefinita) o sopra. Si parte con un gruppo solo; gli altri si aggiungono con «Aggiungi gruppo», si riordinano con pulsanti usabili da tastiera e si tolgono, con conferma se contengono testo. Una voce si sposta da un gruppo all'altro trascinandola o da tastiera, senza perdere testo, traduzione e indirizzo.
- <a id="r5"></a>**R5** — Ogni campo ha un aiuto per la redazione, legato al campo per il lettore di schermo, in italiano e in inglese: a cosa servono gli accordion, un esempio di titolo del gruppo, cosa cambia fra sopra e sotto, come scrivere il titolo di una voce, cosa può contenere il testo, dove vanno foto e documenti, come si traduce, e di compilare il Riassunto quando la descrizione è vuota, perché è il testo delle card e dei risultati della ricerca.
- <a id="r6"></a>**R6** — Una voce con solo il titolo o solo il testo è segnalata nella schermata; si salva così com'è e non esce sul sito finché non è completa. Una voce del tutto vuota non si salva.
- <a id="r17"></a>**R17** — Nella schermata di modifica di una traduzione il riquadro è in sola lettura: mostra le voci e il link alla schermata di traduzione di WPML. Un contenuto che esiste solo in inglese, senza originale italiano, si modifica normalmente.
- <a id="r18"></a>**R18** — Gli accordion fanno parte delle revisioni: la schermata delle revisioni mostra cosa è cambiato e il ripristino li riporta alla versione scelta. L'anteprima mostra le modifiche non ancora pubblicate. Togliere una voce che ha del testo chiede conferma.
- <a id="r19"></a>**R19** — Ogni voce ha un pulsante «Copia link» con il suo indirizzo diretto ([R20](#r20)).

### Sul sito

- <a id="r7"></a>**R7** — Le voci complete compaiono nella posizione del loro gruppo, tutte chiuse; aprirne una non chiude le altre. I gruppi con la stessa posizione escono nell'ordine del riquadro. Un gruppo senza voci complete non esce, nemmeno con il suo titolo, e nella schermata è segnalato.
- <a id="r8"></a>**R8** — Il titolo di un gruppo è un titolo di secondo livello e quelli delle sue voci di terzo; in un gruppo senza titolo le voci sono di secondo livello, come «Allegati».
- <a id="r9"></a>**R9** — [UX] Ogni voce è un pulsante dentro il suo titolo, usabile da tastiera, che il lettore di schermo annuncia come espanso o contratto; focus visibile, area cliccabile di almeno 44px e contrasti rispettano WCAG 2.2 AA.
- <a id="r10"></a>**R10** — Senza JavaScript e in stampa il testo di tutte le voci è visibile; nei browser che lo permettono, la ricerca nella pagina (Ctrl+F) apre la voce che contiene il testo.
- <a id="r11"></a>**R11** — Accordion, roadbook e gruppi dei dati dei percorsi usano un solo script. Nel dettaglio dei percorsi l'aspetto non cambia e la prima tappa resta aperta; il roadbook segue anche [R10](#r10).
- <a id="r12"></a>**R12** — La ricerca del sito trova un contenuto anche per le parole dei titoli dei gruppi, dei titoli e dei testi delle voci che escono sul sito, nella lingua della ricerca, anche quando le parole cercate sono divise fra la descrizione e le voci. Markup e nomi dei campi non contano come testo.
- <a id="r13"></a>**R13** — In un contenuto protetto da password le voci non si vedono finché non si inserisce la password, e la ricerca del sito non rivela che le contengono.
- <a id="r20"></a>**R20** — Ogni voce ha un indirizzo diretto che non cambia se la voce si sposta o cambia titolo: aprendolo, la pagina arriva sulla voce già aperta. Vale anche per un link dentro la stessa pagina.
- <a id="r21"></a>**R21** — Il testo di una voce esce con i paragrafi scritti dalla redazione e con la sola formattazione di [R3](#r3): titoli, immagini, tabelle, iframe e script incollati dalla scheda «Codice» non escono, nemmeno se arrivano dalla traduzione. Gli shortcode non si eseguono.
- <a id="r22"></a>**R22** — [UX] Al caricamento le voci non si vedono aperte prima di chiudersi, e la pagina non salta.

### Dati e lingue

- <a id="r14"></a>**R14** — Titoli dei gruppi, titoli e testi delle voci si traducono con l'editor di traduzione di WPML; gruppi e posizioni si leggono dall'italiano. La pagina inglese mostra le voci inglesi, e salvare l'italiano non scrive le voci italiane sull'inglese.
- <a id="r16"></a>**R16** — Ogni traduzione resta legata alla sua voce. Quando si salva l'italiano, le voci già tradotte prendono nella pagina inglese lo stesso ordine e quelle tolte spariscono, senza rifare la traduzione. Una voce nuova esce in inglese quando è tradotta, al suo posto nell'ordine, e fino ad allora la traduzione risulta da aggiornare. Vale anche quando si salva una traduzione iniziata prima delle modifiche all'italiano: in inglese non esce testo italiano e le voci tolte non tornano. Spostare voci o gruppi, anche una voce da un gruppo all'altro, vale subito in inglese e non segna la traduzione come da aggiornare. Un gruppo con il titolo non ancora tradotto esce in inglese con le voci tradotte e senza titolo.
- <a id="r15"></a>**R15** — La sincronizzazione da Drupal non modifica e non cancella gli accordion, nemmeno sui contenuti che continua ad aggiornare.

## Rischi

- **Editor ripetuti nella schermata.** Un editor TinyMCE spostato nella pagina perde il contenuto, e 21 editor aperti insieme rallentano. Mitigazione: l'editor si crea quando la voce si apre e si ricrea dopo uno spostamento ([R3](#r3)); si prova con 21 voci.
- **Traduzioni sulla voce sbagliata.** WPML lega ogni testo annidato alla chiave della voce (`save_package_to_job()` e `save_job_custom_fields()` di `class-wpml-element-translation-package.php`): con chiavi numeriche un riordino scambierebbe le traduzioni. Ogni voce ha quindi un codice fisso, che non cambia con l'ordine e non si riusa ([R16](#r16)). Si prova con l'editor di traduzione vero: riordino, voce tolta e voce aggiunta dopo la traduzione, anche con un lavoro di traduzione lasciato a metà, che WPML da solo completerebbe con il testo italiano (`preserve_numerics_recursive()`).
- **Dipendenza da WPML.** L'allineamento delle traduzioni usa il modo in cui WPML scompone e ricompone i campi: un aggiornamento del plugin può cambiarlo senza errori. Un test automatico passa dalle sue funzioni vere.
- **Regressioni nel dettaglio dei percorsi.** Lo script unico tocca pagine in produzione, comprese quelle degli enti: vanno riprovati roadbook e gruppi dei dati, anche in stampa e senza JavaScript ([R11](#r11)).
- **Avviso della sincronizzazione.** Su dev e UAT il riquadro degli allegati avvisa che le modifiche si perdono: per gli accordion non è vero, e il loro aiuto deve dirlo.

- **Spostamento fra gruppi.** Se il testo tradotto fosse legato anche al gruppo, spostare una voce farebbe perdere la sua traduzione. Testi e disposizione si salvano quindi separati: WPML vede solo i testi, legati al codice della voce o del gruppo ([R16](#r16)).

## Out of scope

- Slide della home e pagine composte in automatico.
- La scheda FAQ di «Da sapere» resta un elenco, come detto nella call del 21/12/2026.
- La barra colorata accanto ai titoli della descrizione: oc:9214.
- Foto, allegati e titoli dentro il testo di una voce.

## Moduli toccati

Solo `wp-forestas`, tema child `themes/forestas-child`; niente in `wp-package` né nello shard `forestas`.

- nuovo file in `inc/` per riquadro, salvataggio e stampa, con il suo script e il suo stile di admin
- `inc/contenuti.php`, `inc/pagine-statiche.php`: stampa sopra o sotto la descrizione
- script e stile comuni della fisarmonica, tolti da `assets/js/dettaglio.js` e `assets/css/dettaglio.css`; `inc/dettaglio.php`, `wp-package/track.php`
- `inc/search.php`: ricerca nelle voci
- `wpml-config.xml`, `functions.php`, `style.css` (versione)
- `tests/`, `docs/knowledge/`

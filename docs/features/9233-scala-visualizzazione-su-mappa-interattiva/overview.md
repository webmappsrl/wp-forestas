> Ticket: oc:9233
> Stato: chiusa il 2026-12-28 · approvata il 2026-12-28

# Scala della mappa interattiva libera dai pulsanti del sito

## Cosa cambia

Nella pagina «Mappa interattiva» i due pulsanti fissi del sito, l'icona di accessibilità e il pulsante delle preferenze dei
cookie, coprivano i comandi della mappa. Ora:

- **con la mappa espansa** sotto la mappa c'è una fascia bianca, alta come quella in fondo al footer. I due pulsanti stanno lì
  e non coprono niente, nemmeno con la barra laterale della webapp aperta;
- **a mappa normale** il pulsante dei cookie scende sotto i pulsanti dello zoom su computer e tablet, e sul telefono sale sopra
  «inquadra» e «la mia posizione». L'icona di accessibilità resta al suo posto, come nel resto del sito, e copre ancora la scala
  ([perché](notes.md#2026-12-28--la-fascia-solo-a-mappa-espansa)).

Nelle altre pagine i due pulsanti restano dove sono.

## Perché

Il cliente segnala due problemi sulla scala geografica della mappa interattiva:

1. con la barra laterale della webapp aperta la scala non si vede;
2. con la barra laterale chiusa la scala si vede, ma l'icona di accessibilità ci sta sopra.

Questo lavoro risolve il secondo con la mappa espansa. Il primo nasce dentro la webapp, che il sito mostra in un `iframe` di un altro
dominio: da WordPress non si raggiunge (vedi [Out of scope](#out-of-scope)).

Il pulsante dei cookie e i telefoni il cliente non li segnala. Sono lo stesso difetto sulla stessa pagina, trovato
durante le prove, e si correggono insieme.

## Punto di partenza

- **Pagina:** lo shortcode `forestas_mappa` in `themes/forestas-child/inc/pagine-statiche.php` stampa l'`iframe` della
  webapp. «Espandi la mappa» (`assets/js/mappa.js`) lo porta a tutto schermo. Lo stesso shortcode serve la pagina
  italiana e quella inglese.
- **Due disposizioni:** il server manda ai telefoni un'altra build della webapp, qualunque sia la larghezza. Una finestra stretta da computer
  non mostra quello che si vede su un telefono.
  - **Computer e tablet:** barra laterale a sinistra, scala in basso a sinistra (lato superiore a 39px dal fondo della
    mappa), zoom a destra.
  - **Telefono:** barra «Home, Mappa, Profilo» in basso, scala appena sopra (a 85px dal fondo), zoom a sinistra,
    «inquadra» e «la mia posizione» a destra.
- **Icona di accessibilità:** è del plugin AccessiYes (`accessibility-widget`). In produzione sta in basso a sinistra con
  20px di margine. Su computer e tablet copre circa metà della scala; sul telefono copre «Home».
- **Posizione dell'icona:** il plugin la legge nel browser dalla variabile `_cyA11yConfig` (`position` e `margins`). Usa i
  valori `mobile` se al caricamento la finestra è più stretta di 768px, altrimenti i valori `desktop`. L'icona sta in uno
  shadow DOM, che il CSS del tema non raggiunge.
- **Pulsante dei cookie:** è di iubenda e compare dopo la risposta al banner, sul bordo destro al 75% dell'altezza della
  finestra. Copre parte dello zoom «−» sui portatili (1280×720, 1366×768) e parte di «la mia posizione» su tre dei quattro
  telefoni provati.
- **Finestra bassa:** la mappa non scende sotto i 480px (`30rem`). Con l'header da computer, sotto i 695px circa la pagina
  è più alta della finestra: il fondo della mappa resta fuori vista finché non si scorre.
- **Dove sono i due plugin:** in produzione ci sono entrambi. In locale c'è AccessiYes e non iubenda; su dev e UAT c'è
  iubenda e non AccessiYes.
- **Altre mappe del sito:** non hanno la scala.

## Requisiti

[R1](#r1) vale a mappa espansa, [R2](#r2) a mappa normale ed espansa. Tutti e due valgono in italiano e in inglese, all'apertura
della pagina: prima di scorrerla e senza una traccia aperta. Valgono su computer e tablet con la finestra alta almeno 600px, e
sui telefoni in verticale.

- <a id="r1"></a>**R1** — Con la mappa espansa, sotto la mappa c'è una fascia bianca, alta come quella in fondo al footer: ci stanno
  l'icona di accessibilità e il pulsante dei cookie, e nessuno dei due copre la webapp, nemmeno con la barra laterale aperta.
  - Verifica: a mano — agente, 2026-12-28: misurati i due pulsanti e la mappa con Playwright su computer, tablet e telefoni
  - Verifica: a mano — dev, 2026-12-28: guardata su computer e con iPhone SE simulato
- <a id="r2"></a>**R2** — Il pulsante delle preferenze dei cookie non copre i pulsanti della webapp né la scritta con i
  crediti della mappa. Su computer non copre nemmeno il pannello dei filtri e quello dei livelli, quando sono aperti.
  - Verifica: a mano — agente, 2026-12-28: misurato con la webapp di produzione; restano
    [25px del pannello dei filtri](notes.md#2026-12-28--filtri-con-un-gruppo-aperto-a-mappa-normale) con un gruppo aperto e
    [lo zoom «−»](notes.md#2026-12-28--chi-è-collegato-al-pannello-con-la-finestra-alta-fra-600-e-612px) per chi è collegato, a 600-612px
- <a id="r3"></a>**R3** — In tutte le altre pagine l'icona di accessibilità e il pulsante dei cookie restano dove sono.
  - Verifica: a mano — agente, 2026-12-28: posizioni su home, sentieri e contatti e misure del footer uguali a prima
- <a id="r5"></a>**R5** — Se AccessiYes o iubenda non sono attivi, la pagina funziona come prima e senza errori nella
  console.
  - Verifica: a mano — agente, 2026-12-28: pagina provata con uno dei due spento alla volta, nessun errore
- <a id="r6"></a>**R6** — I due pulsanti si usano ancora con mouse, tocco e tastiera, e il menu di accessibilità si apre e
  si chiude come prima, anche con la mappa espansa.
  - Verifica: a mano — agente, 2026-12-28: provati mouse, tocco, Tab ed Esc, uguali al sito senza la modifica
    ([a mappa espansa Tab ed Esc la richiudono](notes.md#2026-12-28--accessibilità), come prima)

## Rischi

- **La webapp, iubenda o Impreza possono cambiare** posizioni e classi su cui si appoggia il pulsante dei cookie. La pagina non si
  rompe, ma il difetto ricompare e nessun test se ne accorge: è scritto nella
  [pagina di conoscenza](../../knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md).
- **Su dev e UAT la prova non è completa:** manca AccessiYes e i telefoni aprono un'altra webapp
  ([Follow-up](notes.md#follow-up)).

Limiti accettati, perché i due pulsanti sono fissi e la mappa no:

- scorrendo la pagina i pulsanti possono ripassare sopra i comandi della mappa;
- con il telefono in orizzontale e la mappa espansa, alla mappa restano 184px su 342;
- a mappa normale, con una traccia aperta sul telefono, il pannello della webapp copre la scala e l'icona sta sopra il pannello;
- a mappa normale, sui telefoni bassi, il pulsante dei cookie può toccare «Chiudi» nell'avviso «La posizione non è disponibile».

## Out of scope

- **La scala coperta dall'icona a mappa normale**, per decisione del dev: la risposta al cliente lo deve dire.
- **La scala nascosta dalla barra laterale aperta**, primo punto del ticket: si corregge nella webapp ed è rimandata.
  Finché non è fatta, il ticket non è risolto per intero e la risposta al cliente lo deve dire: su computer la barra è
  aperta all'arrivo sulla pagina, quindi la scala si vede solo dopo averla chiusa.
- **La scala che sul telefono tocca la scritta con i crediti**: è dentro la webapp anche questa.

## Moduli toccati

Tutti in `wp-forestas`:

- `themes/forestas-child/style.css`: fascia sotto la mappa espansa, posizione del pulsante dei cookie, altezza della fascia in
  comune con il footer, `Version`
- `docs/knowledge/8969-…` e `8757-…`: come sono calcolate le posizioni e da dove viene l'altezza della fascia
- `CLAUDE.md`: come si prova la mappa sui telefoni
- `docs/features/9233-scala-visualizzazione-su-mappa-interattiva/`: overview, piano e note

> Ticket: oc:9233
> Stato: approvata il 2026-12-28

# Scala della mappa interattiva libera dai pulsanti del sito

## Cosa cambia

Nella pagina «Mappa interattiva» i due pulsanti fissi del sito non coprono più i comandi della mappa:

- **icona di accessibilità:** sale sopra la scala geografica, che si legge per intero. Sul telefono libera anche il
  pulsante «Home» della webapp;
- **pulsante delle preferenze dei cookie:** su computer e tablet scende sotto i pulsanti dello zoom, sul telefono sale
  sopra i pulsanti «inquadra» e «la mia posizione».

Nelle altre pagine i due pulsanti restano dove sono.

## Perché

Il cliente segnala due problemi sulla scala geografica della mappa interattiva:

1. con la barra laterale della webapp aperta la scala non si vede;
2. con la barra laterale chiusa la scala si vede, ma l'icona di accessibilità ci sta sopra.

Questo lavoro risolve il secondo. Il primo nasce dentro la webapp, che il sito mostra in un `iframe` di un altro
dominio: da WordPress non si raggiunge (vedi [Out of scope](#out-of-scope)).

Il pulsante dei cookie e i telefoni il cliente non li segnala. Sono lo stesso difetto sulla stessa pagina, trovato
durante le prove, e si correggono insieme.

## Punto di partenza

- **Pagina:** lo shortcode `forestas_mappa` in `themes/forestas-child/inc/pagine-statiche.php` stampa l'`iframe` della
  webapp. «Espandi la mappa» (`assets/js/mappa.js`) lo porta a tutto schermo. Lo stesso shortcode serve la pagina
  italiana e quella inglese.
- **Due disposizioni:** la webapp sceglie dal tipo di dispositivo, non dalla larghezza. Una finestra stretta da computer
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

I requisiti [R1](#r1) e [R2](#r2) valgono in italiano e in inglese, con la mappa normale ed espansa, all'apertura della
pagina: prima di scorrerla e senza una traccia aperta. Valgono su computer e tablet con la finestra alta almeno 600px, e
sui telefoni in verticale.

- <a id="r1"></a>**R1** — L'icona di accessibilità non copre la scala né i pulsanti della webapp.
- <a id="r2"></a>**R2** — Il pulsante delle preferenze dei cookie non copre i pulsanti della webapp né la scritta con i
  crediti della mappa. Su computer non copre nemmeno il pannello dei filtri e quello dei livelli, quando sono aperti.
- <a id="r3"></a>**R3** — In tutte le altre pagine l'icona di accessibilità e il pulsante dei cookie restano dove sono.
- <a id="r4"></a>**R4** — L'icona sale rispetto ai margini scelti nel pannello di AccessiYes, senza sostituirli. Se nel
  pannello l'icona è messa in un altro angolo, il tema non la sposta.
- <a id="r5"></a>**R5** — Se AccessiYes o iubenda non sono attivi, la pagina funziona come prima e senza errori nella
  console.
- <a id="r6"></a>**R6** — I due pulsanti si usano ancora con mouse, tocco e tastiera, e il menu di accessibilità si apre e
  si chiude come prima, anche con la mappa espansa.

## Rischi

- **Un aggiornamento di AccessiYes o iubenda** può cambiare la variabile o le classi su cui si appoggia la correzione. In
  quel caso il pulsante torna alla posizione di partenza: la pagina non si rompe, ma il difetto ricompare.
- **La webapp può spostare i suoi comandi:** lo spazio lasciato è calcolato sulle posizioni attuali, che nessun test del
  sito può controllare. Se cambiano, le misure vanno riviste. È scritto nella pagina di conoscenza.
- **Una prova con la finestra stretta da computer inganna:** i telefoni si provano con il profilo del dispositivo.
- **Nessun ambiente di prova ha i due plugin insieme:** in locale lo script di iubenda si aggiunge alla pagina di prova.

Limiti accettati, perché i due pulsanti sono fissi e la mappa no:

- scorrendo la pagina i pulsanti possono ripassare sopra i comandi della mappa;
- con il telefono in orizzontale e la mappa espansa non c'è spazio, e qualcosa resta coperto;
- con una traccia aperta sul telefono, il pannello della webapp copre la scala e l'icona sta sopra il pannello;
- sui telefoni larghi 320px il pulsante dei cookie può toccare «Chiudi» nell'avviso «La posizione non è disponibile».

## Out of scope

- **La scala nascosta dalla barra laterale aperta**, primo punto del ticket: si corregge nella webapp ed è rimandata.
  Finché non è fatta, il ticket non è risolto per intero e la risposta al cliente lo deve dire: su computer la barra è
  aperta all'arrivo sulla pagina, quindi la scala si vede solo dopo averla chiusa.
- **La scala che sul telefono tocca la scritta con i crediti**: è dentro la webapp anche questa.

## Moduli toccati

Previsti, tutti in `wp-forestas`:

- `themes/forestas-child/assets/js/map-accessibility-icon.js`: alza l'icona di accessibilità (nuovo)
- `themes/forestas-child/inc/pagine-statiche.php`: lo carica solo dallo shortcode della mappa
- `themes/forestas-child/style.css`: posizione del pulsante dei cookie nella pagina della mappa, e `Version`
- `themes/forestas-child/tests/`: un test PHP e uno JavaScript (nuovi)
- `docs/knowledge/` e `CLAUDE.md`: come sono calcolate le posizioni e come si provano i telefoni

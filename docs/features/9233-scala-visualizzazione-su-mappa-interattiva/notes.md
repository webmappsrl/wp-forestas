> Ticket: oc:9233
> Overview approvata il 2026-12-28 · impronta `5ca4125af1dcb99c84a4c6fa74dbc0c888bf7b22`

# Notes — Scala della mappa interattiva libera dai pulsanti del sito

## Modifiche ai requisiti

### 2026-12-28 — A mappa espansa c'è una fascia, l'icona non si sposta
- **Requisito:** [R1](overview.md#r1)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** guardando la pagina, l'icona alzata copriva i contenuti della barra laterale della webapp.
- **Scartato:** alzarla solo quando la barra è chiusa: la barra è dentro la webapp e il sito non sa se è aperta.
- **Testo nuovo:**
  > Con la mappa espansa, sotto la mappa c'è una fascia bianca, alta come quella in fondo al footer: ci stanno l'icona di
  > accessibilità e il pulsante dei cookie, e nessuno dei due copre la webapp, nemmeno con la barra laterale aperta.

### 2026-12-28 — L'icona resta dove la mette AccessiYes
- **Requisito:** [R4](overview.md#r4)
- **Effetto:** tolto
- **Decide:** dev
- **Perché:** l'icona sta dov'è nel resto del sito, quindi non c'è più uno spostamento da regolare.

## Divergenze dal piano, task per task

### Task 1: l'icona di accessibilità sale sopra la scala
Scritto, provato e poi tolto: `map-accessibility-icon.js`, `forestas_map_raise_accessibility_icon()` e i loro due test non ci
sono più ([Decisioni](#decisioni)). La fascia è solo CSS, quindi il ticket non ha test automatici nuovi: si misura nel browser.

### Task 2: il pulsante dei cookie lascia liberi zoom e posizione
- Le due variabili CSS nuove si chiamano `--_viewport` e `--_map-top` invece di `--_finestra` e `--_sopra`: i nomi nel codice
  sono in inglese.
- A mappa normale i valori sono quelli del piano. A mappa espansa il pulsante sta al centro della fascia.
- L'altezza della fascia è `--forestas-fixed-buttons-space` (88px, 80px fino a 600px), la stessa variabile che ora usa il footer.

### Task 3: prova in locale sulla porta 8091
- Il WordPress di prova si è acceso prima del Task 1, perché serve ai test PHP.
- Per WordPress l'indirizzo resta quello della 8090 e si riscrive solo nella pagina in uscita, così nel database non può
  finire un indirizzo della 8091. Il disco del sito è montato in sola lettura.
- La pagina di prova carica la webapp di produzione: quella di sviluppo non ha «inquadra» né i filtri.
- Il dev ha guardato la pagina il 28/12/2026, su computer e con il telefono simulato di Chrome (iPhone SE). Nessuna prova su un
  telefono vero.
- Al posto di un utente collegato si è mostrata la barra di WordPress a chi non lo è: la geometria è la stessa.

## Bug trovati

### 2026-12-28 — L'icona alzata copriva la barra laterale della webapp
- Trovato dal dev, a mappa espansa. Le misure controllavano la scala e i pulsanti della webapp, non i contenuti della barra.
- **Corretto:** la fascia sotto la mappa. Ora si controlla che i due pulsanti non tocchino la mappa in nessun punto.

### 2026-12-28 — In fondo alla pagina il pulsante dei cookie finiva su «torna su»
- A mappa normale e con la finestra bassa, per esempio 1280×600. **Corretto:** quando compare «torna su», il pulsante dei cookie
  torna al 75% della finestra, come nelle altre pagine.

### 2026-12-28 — Telefoni grandi in orizzontale: il pulsante dei cookie finiva su «inquadra»
- Trovato dalla review, a mappa normale: da 768px di larghezza (Pixel 7, iPhone 14 Pro Max) valeva la regola del computer.
- **Corretto:** un telefono si riconosce anche dall'altezza della finestra, fino a 500px. I tablet restano fuori.

## Decisioni

### 2026-12-28 — La fascia solo a mappa espansa
- **Decide:** dev
- A mappa normale l'icona sta al suo posto e copre la scala quando la barra laterale è chiusa, e «Home» sul telefono. È il secondo
  punto del ticket: resta risolto solo a mappa espansa, e la risposta al cliente lo deve dire.
- **Scartato:** la fascia anche a mappa normale. Provata e misurata, libera la scala ma la mappa perde 88px (80px sul telefono).

### 2026-12-28 — Una fascia bianca sotto la mappa espansa
- **Decide:** dev
- Alta come quella in fondo al footer. Il grigio del footer è stato provato e scartato dal dev.
- La mappa espansa è più bassa di 88px su computer e tablet. Sul telefono la fascia sostituisce i 57px che Drupal lasciava in basso.
- Con il telefono in orizzontale alla mappa espansa restano 184px su 342 (iPhone 13).
- **Scartato:** alzare l'icona sopra la scala, la prima scelta: copriva i contenuti della barra laterale.

### 2026-12-28 — Chi è collegato al pannello, con la finestra alta fra 600 e 612px
- **Decide:** agente
- A mappa normale la barra di WordPress abbassa la mappa di 32px e il pulsante dei cookie tocca lo zoom «−». Da 613px in su non succede.
- **Scartato:** un calcolo a parte per questo caso: riguarda solo chi gestisce il sito, con una finestra molto bassa.

### 2026-12-28 — Filtri con un gruppo aperto, a mappa normale
- **Decide:** agente
- A 1366×657 e 1366×768, con un gruppo dei filtri aperto, il pannello arriva in fondo alla mappa e il pulsante dei cookie ne copre
  circa 25px del bordo destro. Voci e numeri restano liberi. Con i gruppi chiusi il pannello è libero.
- **Scartato:** spostarlo ancora: a destra, sotto il pannello aperto, non c'è posto.

### 2026-12-28 — «Chiudi» dell'avviso di posizione
- **Decide:** agente
- L'overview mette fra i limiti accettati i telefoni larghi 320px. Conta invece l'altezza: succede sui telefoni bassi fino a 375px
  di larghezza. A 375px si toccano solo i riquadri, per circa 6px, e la scritta si legge.

### 2026-12-28 — Chi sceglie la disposizione della mappa
- **Decide:** agente
- L'overview dice che la sceglie la webapp. È il server: ai telefoni manda un'altra build della webapp, ai computer e agli
  iPad quella con la barra laterale. Le conseguenze sui requisiti sono le stesse.
- Su dev e UAT un telefono viene mandato a `1.mobile.webmapp.it`, che non è la webapp dello shard. Le misure sui telefoni sono
  prese con la webapp di produzione.

### 2026-12-28 — Accessibilità
- **Decide:** agente
- Mouse e tocco: i due pulsanti si aprono a mappa normale ed espansa. Da tastiera si usano a mappa normale: a mappa espansa Tab
  fuori dalla mappa ed Esc la richiudono, comportamento già esistente in `mappa.js` che il ticket non cambia. Nome, ruolo,
  stato e dimensione (48px, 42px con la finestra fino a 768px; 38px quello dei cookie) sono identici in italiano e in inglese.
- VoiceOver in Safari legge l'icona: «Apri menu accessibilità, finestra a comparsa, pulsante». Il pulsante dei cookie non è
  stato letto con VoiceOver: di quello cambia solo la posizione.

## Follow-up

- **A mappa normale l'icona di accessibilità copre la scala** ([Decisioni](#decisioni)): da dire nella risposta al cliente.
- **La scala nascosta dalla barra laterale della webapp** (primo punto del ticket): si corregge nella webapp, ed è
  rimandata per decisione del dev. La risposta al cliente lo deve dire.
- **La scala che sul telefono tocca la scritta con i crediti:** è dentro la webapp anche questa.
- **AccessiYes non è installato su dev e UAT:** prima del rilascio va deciso come provare lì l'icona.
- **Su dev e UAT il telefono non mostra la webapp dello shard** (vedi [Decisioni](#decisioni)): la pagina della mappa sul telefono
  lì non si può verificare con i comandi di produzione.

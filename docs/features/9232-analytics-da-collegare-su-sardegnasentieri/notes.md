> Ticket: oc:9232
> Overview approvata il 2026-12-26 · impronta `179113ae2eea6138b4443d483a7074dcd9d5ce8b`

# Notes — Statistiche delle visite nella bacheca di WordPress

## Modifiche ai requisiti

### 2026-12-26 — Interruttore nel `.env` per togliere il riquadro
- **Requisito:** [R13](overview.md#r13)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** se in produzione i widget si vedono male, il riquadro si toglie subito senza un rilascio di codice.
- **Scartato:** lasciare solo «Impostazioni schermata» di WordPress, che nasconde il riquadro a un utente per volta.
- **Testo nuovo:**
  > Il riquadro si vede se non si dice altro. Con `WAI_STATS_BOX=off` nel `.env` di `wp-forestas` sparisce dalla bacheca di
  > tutti, senza richieste a WAI; valgono anche `0`, `false` e `no`. Vuota o assente: il riquadro si vede.

## Divergenze dal piano, task per task

### Task 1: il riquadro e le sue regole
C'è una funzione in più, `forestas_site_stats_is_shown()`: ruolo dell'utente e interruttore `WAI_STATS_BOX` di
[R13](overview.md#r13), chiesto dal dev durante il lavoro.

### Task 2: pulsanti, aspetto e prova nel browser
VoiceOver non si usa: per regola del dev (oc:9201) si prova solo sul sito pubblico, non nel pannello. Al suo posto, esito del
2026-12-26 nel browser:
- tastiera: Tab passa da un pulsante all'altro, Spazio cambia mese, il focus si vede;
- nomi: gruppo «Mese delle statistiche», pulsanti con `aria-pressed`, nota legata al pulsante, ogni `iframe` con titolo e mese;
- contrasto: pulsante attivo 5,61:1, nota 9,48:1;
- larghezze 320, 768, 1280 e 1920px e zoom al 200%: nessun widget tagliato, nessuno scorrimento orizzontale;
- richieste a WAI: tre all'apertura, tre al primo clic su «Mese in corso», nessuna con il riquadro chiuso o nascosto; la
  cronologia del browser non cambia.

## Bug trovati

- **Solo nella prova:** dopo lo scorrimento il browser di prova cliccava sul pulsante fuori dalla finestra e il clic si perdeva.
  Riportando prima il riquadro in vista il mese cambia a tutte le larghezze: il codice era giusto.

## Decisioni

### 2026-12-26 — Due pannelli, uno per mese, invece di cambiare l'indirizzo degli `iframe`
- **Perché:** cambiare `src` a un `iframe` aggiunge un passo alla cronologia del browser, e «Indietro» tornerebbe al mese prima
  invece di lasciare la bacheca. Un pannello nascosto con `loading="lazy"` non chiama WAI finché non si apre.
- **Scartato:** un solo gruppo di `iframe` con l'indirizzo cambiato dal JavaScript.

### 2026-12-26 — Mesi interi invece di «ultimi 30 giorni»
- **Perché:** WAI risponde sempre 503 a un intervallo di date libero; ai mesi interi risponde.
- **Scartato:** «ultimi 30 giorni», che sarebbe stato un periodo unico senza il mese a metà.

### 2026-12-26 — Il primo del mese scritto per intero
- **Perché:** la data «mese scorso» di WAI toglie un mese al giorno: dal 31 dicembre porta al 1° dicembre.
- **Scartato:** `date=lastMonth` negli indirizzi dei widget.

### 2026-12-26 — Correzioni dopo la review
- `WAI_SITE_ID=0` non vale più come numero: il riquadro dice «non ancora configurate».
- Il test esegue il riquadro com'è registrato in WordPress e prova titolo, amministratore, ordine già salvato, sei mesi nel
  grafico e cinque pagine. Quattro errori messi apposta nel codice lo fanno fallire tutti.
- La procedura per provare i widget fuori dalla produzione non sta nel repo, che è pubblico, come il numero del sito.
- Il pulsante attivo con il focus ha un filo bianco interno, come i pulsanti principali di WordPress: l'anello da solo aveva il
  colore del fondo e si vedeva poco.
- Il test prova anche il titolo del riquadro con WPML su «Tutte le lingue».
- **Lasciato com'è:** la nota del mese in corso si legge quando si arriva sul pulsante, non dopo il clic; un valore sbagliato di
  `WAI_STATS_BOX` lascia il riquadro visibile, come dice [R13](overview.md#r13).

### 2026-12-26 — Meno spazio fra le sezioni
Il dev, guardando il riquadro, ha trovato troppo vuoto fra le sezioni. Le altezze erano abbondanti (il grafico 310px per un
contenuto di 256) e si sommavano al margine dei titoli. Ora seguono il contenuto misurato, in italiano e in inglese, con
soglie a 310, 380, 420, 450 e 540px. Lo scarto è di almeno 4px. Poco sotto una soglia ne resta di più, fino a 130px nei
riquadri più stretti di 310px. Nessun widget tagliato da 262 a 1000px, nelle due lingue. Se un numero più
lungo manda a capo una riga in più, quel widget scorre al suo interno di pochi pixel: niente va perso.

## Follow-up

- Prima del rilascio in produzione: `WAI_SITE_ID` nel `.env` di `wp-forestas`.
- Dopo il rilascio in produzione: i tre widget, i due pulsanti e il link con un utente editor.

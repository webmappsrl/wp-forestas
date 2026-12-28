# Statistiche del sito con Web Analytics Italia

Web Analytics Italia (WAI) è il servizio di AgID, basato su Matomo, con cui il cliente conta le visite. Il sito fa due cose
separate: manda le visite a WAI e mostra i numeri nella bacheca di WordPress.

## Come funziona oggi

**Il conteggio** non è nel repo. Il codice di WAI sta in Impreza, Theme Options → «Codice personalizzato», nel campo dell'`head`,
che è di ogni sito e `applica` non tocca. C'è solo in produzione, dal 26/12/2026. Su un sito ricreato da zero va rimesso a
mano. Usa i cookie solo per chi accetta la finalità «misurazione» nel banner di iubenda; senza consenso conta la visita senza
cookie. WAI è elencato nella cookie policy, che si gestisce da iubenda.

**Le liste filtrate di news, eventi, «Da sapere» ed enti non si contano** (dal 28/12/2026). La funzione che carica WAI comincia
con questa riga, da rimettere insieme al resto del codice:

```js
if (/[?&](anno|tag|tipologia|argomento)=/.test(location.search)) { return; }
```

I nomi sono quelli di `FORESTAS_FILTER_FIELDS` (`inc/griglie.php`) più il filtro degli enti, `FORESTAS_ENTES_TYPE_PARAM`
(`inc/entes.php`). Dagli stessi nascono le regole di `robots.txt` che chiedono ai bot di non aprire quelle liste. **Un filtro
nuovo va aggiunto anche in Impreza, a mano**: `robots.txt` si aggiorna solo se il filtro è in quelle costanti. Chi visita le news e
poi usa i filtri si conta lo stesso, dalla prima pagina.

**Il riquadro «Statistiche del sito»** è in `themes/forestas-child/inc/site-stats-admin.php`, con `assets/js/site-stats.js` e
`assets/css/site-stats.css`. Lo vedono editor e amministratori, per primo.

- **Cosa mostra:** tre widget di WAI, ognuno nel suo `iframe` (riepilogo, andamento degli ultimi sei mesi, cinque pagine più
  viste), per il mese scorso o per quello in corso.
- **Dove:** solo su `www.sardegnasentieri.it`. WAI controlla il dominio della pagina che contiene il widget e altrove risponde
  401. Su locale, dev e UAT il riquadro mostra una scritta e non chiama WAI.
- **`WAI_SITE_ID`** nel `.env`: il numero del sito nel pannello di WAI, solo cifre. Non è il codice alfanumerico del conteggio.
  Serve solo in produzione. Se manca, il riquadro dice che le statistiche non sono ancora configurate.
- **`WAI_STATS_BOX=off`** nel `.env`: toglie il riquadro a tutti, per esempio se i widget si vedono male. Vuota: si vede.
- Tutte e due le variabili valgono dopo `scripts/wordpress-up.sh` di `forestas`. Un singolo utente può nascondere il riquadro da
  «Impostazioni schermata», senza toccare il server.
- **Altezze:** l'altezza di un widget non si può leggere dal pannello, perché sta su un altro dominio. Sono scritte nel CSS
  secondo la larghezza del riquadro: se WAI cambia i widget, si rimisurano.
- **Riquadro stretto:** in «Pagine più viste» WAI dà alla colonna degli indirizzi una larghezza fissa. Sotto i 380px circa i
  numeri si leggono scorrendo la tabella di lato. L'interno dei widget è di WAI e da qui non si cambia.
- **Se WAI non risponde** l'errore resta dentro l'`iframe`: il pannello non può rilevarlo, per questo sotto i widget c'è sempre
  il link a WAI.

**In locale** si provano le regole del riquadro con `tests/site-stats-admin.php`. I dati veri si controllano in produzione dopo il
rilascio, con un utente editor.

**Dicembre 2026 non è affidabile:** fra il passaggio al sito nuovo e il 26/12 le visite non sono state contate, e dal 26 al 28/12
sono state quasi tutte di bot. Il picco si vede nel grafico fino a giugno 2027 e non è un errore del riquadro.

## Se i bot continuano ad aprire i filtri

**Da fare solo se serve** (deciso il 28/12/2026, oc:9232). `robots.txt` ferma i bot che lo rispettano. Dopo il rilascio in
produzione si guardano i log di Apache del sito: le richieste con `anno`, `tag`, `tipologia` o `argomento` nell'indirizzo,
separando i bot che si dichiarano da quelli che si presentano come un browser. Se restano tante, il problema si toglie alla radice.

**La causa:** in news, eventi, «Da sapere» ed enti ogni voce di un filtro è un link, che porta a una pagina con altri link. I
filtri di sentieri e punti di interesse, e la ricerca, usano caselle da spuntare: i bot non le usano e lì il problema non c'è.

**La soluzione:** le voci diventano bottoni (`<button type="submit">` in un `<form method="get">`), con lo stesso aspetto. Chi
visita il sito non nota differenze: la casella, il clic e l'indirizzo restano uguali, e funziona anche senza JavaScript. Si perde
solo «Apri in una nuova scheda» sulle voci.

**Dove si tocca**, tutto in `themes/forestas-child/`:

- `forestas_filtri_colonna()` in `inc/griglie.php`: è l'unico punto che scrive le voci, anche per gli enti
  (`templates/entes-list.php`).
- `style.css`: le regole `.forestas-filtri__voci a`, da portare sul bottone togliendo lo stile che Impreza dà ai pulsanti.
- `tests/filtri-attivi.php`: cerca le voci come `<a href=…>`.

**A cosa stare attenti:**

- Un form perde i parametri scritti nella sua `action`: il testo cercato e i valori degli altri gruppi vanno in campi nascosti,
  come fa già `forestas_list_search_form()`.
- Togliere l'ultimo valore di un gruppo non deve lasciare un parametro vuoto nell'indirizzo (`?anno=`).
- Le voci di «Filtri attivi» possono restare link: tolgono filtri, non ne aggiungono. Anche i link dei tag nelle card e nelle
  schede (`inc/term-links.php`) restano: accendono un filtro solo, quindi sono pochi.
- `robots.txt` e l'esclusione dal conteggio si tengono: i bot richiedono ancora per un po' gli indirizzi che già conoscono.
- Vanno riprovati il telefono, la tastiera e VoiceOver, che leggerà «pulsante» invece di «link».

## Perché così

- **Un `iframe` e non le API di WAI** (oc:9232): i widget sono la forma che WAI offre senza una chiave di accesso da custodire.
- **Mesi interi** (oc:9232): WAI risponde sempre 503 a un intervallo di date libero.
- **Il primo giorno del mese scritto per intero** (oc:9232): la data `lastMonth` di Matomo toglie un mese al giorno di oggi, e il
  31 dicembre porta al 1° dicembre.
- **Due pannelli, uno per mese** (oc:9232): cambiare il `src` di un `iframe` aggiunge un passo alla cronologia, e «Indietro»
  tornerebbe al mese prima. Con `loading="lazy"` un pannello nascosto, o il riquadro chiuso, non chiama WAI.
- **Testi nella lingua dell'utente** (oc:9232): `forestas_testo()` segue WPML, e con il filtro «Tutte le lingue» del pannello dà
  l'inglese a un utente italiano. Il riquadro usa `forestas_framing_text()`.
- **Priorità `high`** (oc:9232): WordPress stampa questi riquadri prima di quelli che l'utente ha già riordinato.
- **Liste filtrate fuori dal conteggio e da `robots.txt`** (oc:9232): ogni combinazione di filtri è un indirizzo diverso, e un bot
  che le segue tutte non finisce mai. Alcuni bot si comportano come un browser, quindi WAI li conta come persone. `robots.txt`
  ferma solo quelli che lo rispettano; il conteggio resta pulito anche con gli altri.

## Come ci siamo arrivati

- **«Ultimi 30 giorni»** (oc:9232, scartato): un periodo unico, senza il mese a metà, ma WAI non lo accetta.
- **Grafico fisso sul mese in corso** (oc:9232, scartato): finiva sempre con un crollo apparente, anche con «Mese scorso».
- **Bloccare i bot per indirizzo IP** (oc:9232, scartato): sono troppi.
- **Numero del sito nel codice** (oc:9232, scartato): il repo è pubblico, gli identificativi stanno nel `.env`.

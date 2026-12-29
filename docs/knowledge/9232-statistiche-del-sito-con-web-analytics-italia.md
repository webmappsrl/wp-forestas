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
if (/[?&](tags|categories|years|entity-types|tag|tipologia|anno|argomento)=/.test(location.search)) { return; }
```

I nomi sono quelli di `FORESTAS_FILTER_PARAMS` (`inc/griglie.php`): i quattro che il sito usa e i quattro vecchi. Dagli stessi
nascono le regole di `robots.txt` che chiedono ai bot di non aprire quelle liste. **Un filtro nuovo va aggiunto anche in Impreza, a
mano**: `robots.txt` si aggiorna solo se il filtro è in quella costante. Chi visita le news e poi usa i filtri si conta lo stesso,
dalla prima pagina.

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

## I bot e i filtri

`robots.txt` ferma solo i bot che lo rispettano. Il 26 e il 27/12/2026 altri bot hanno aperto le combinazioni dei filtri fino a
fermare il sito, e il problema si è tolto alla radice (oc:9239): in news, eventi, «Da sapere», attività ed enti le voci dei filtri
e le ✕ di «Filtri attivi» sono bottoni, e nella pagina non c'è più nessun link a un'altra combinazione. L'indirizzo della lista lo
compone `assets/js/filtri.js`.

- **I nomi nell'indirizzo sono nuovi:** `tags`, `categories`, `years` ed `entity-types`. Quelli vecchi (`tag`, `tipologia`, `anno`,
  `argomento`) valgono ancora con un valore solo; con due o più il container risponde 410 senza avviare WordPress
  (`docker/configs/php/vhost.conf`).
- **`robots.txt` e l'esclusione dal conteggio restano**, per tutti e otto i nomi: i bot richiedono ancora per un po' gli indirizzi che
  conoscono, e categorie e tag in cima ai contenuti sono link con un filtro solo (`inc/term-links.php`).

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

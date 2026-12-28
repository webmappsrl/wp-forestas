> Ticket: oc:9232
> Stato: chiusa il 2026-12-28 · approvata il 2026-12-26

# Statistiche delle visite nella bacheca di WordPress

## Cosa cambia

Chi entra nel pannello di WordPress trova nella bacheca il riquadro «Statistiche del sito», con i numeri di Web
Analytics Italia (WAI): riepilogo delle visite, andamento degli ultimi sei mesi e pagine più viste. Due pulsanti passano
dal mese scorso a quello in corso.

Il sito chiede ai bot di non aprire le liste filtrate di news, eventi, «Da sapere» ed enti, che gonfiano i numeri, e quelle
liste non si contano nelle visite.

## Perché

Il cliente ha un account WAI e chiede due cose: che il sito nuovo torni a mandare le visite a WAI, e che le statistiche
si vedano appena si entra in WordPress, senza aprire un altro sito. La prima è già fatta (vedi sotto); questo lavoro è
la seconda.

## Punto di partenza

- **Visite verso WAI:** attive in produzione dal 26/12/2026. Il codice di WAI sta nel campo «Codice personalizzato»
  delle Theme Options di Impreza, che è di ogni sito e fuori dal repo (oc:9152). Usa i cookie solo per chi accetta la
  misurazione nel banner di iubenda.
- **Bacheca:** il child non aggiunge nessun riquadro. In produzione un editor vede «In sintesi», «Attività», iubenda,
  «Bozza rapida» e le notizie di WordPress.
- **Vecchio sito Drupal:** mandava le visite a WAI ma non le mostrava nel pannello, quindi non c'è un modello da
  seguire.
- **Widget di WAI:** sono pagine da incorporare con un `iframe`. Prove del 26/12/2026:
  - rispondono solo se la pagina che li contiene sta su `www.sardegnasentieri.it`; altrove danno errore 401;
  - accettano un mese intero, passato o in corso; un intervallo libero, come «ultimi 30 giorni», dà sempre errore 503;
  - la loro altezza non si legge dalla pagina che li contiene. Fra 270 e 1000px di larghezza il riepilogo va da 670 a
    436px, le pagine più viste restano a 356px e il grafico a 300px;
  - la data «mese scorso» di WAI sbaglia a fine mese: dal 31 dicembre porta al 1° dicembre, perché toglie un mese al
    giorno. Con il primo giorno del mese scritto per intero rispondono giusti.
- **Ordine dei riquadri:** uno dei tre editor di produzione ha già riordinato la sua bacheca. WordPress stampa i
  riquadri con priorità `high` prima di quelli riordinati.
- **Lingua:** `forestas_testo()` segue la lingua di WPML e con il filtro «Tutte le lingue» del pannello dà l'inglese
  anche a un utente italiano; `inc/image-framing.php` segue invece la lingua dell'utente.
- **Valori riservati:** il child legge `WP_API_TOKEN` con `getenv()` dall'ambiente del container, che `compose.yml`
  riempie dal `.env` (`inc/entes.php`).
- **Ambienti:** `wp_get_environment_type()` risponde `production` anche su dev e UAT, quindi non distingue la
  produzione.

## Requisiti

- <a id="r1"></a>**R1** — Amministratori ed editor vedono nella bacheca il riquadro «Statistiche del sito», primo della
  colonna di sinistra anche per chi ha già riordinato la bacheca. Ognuno può spostarlo, chiuderlo o nasconderlo come gli
  altri riquadri di WordPress.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `un editor vede il riquadro per primo`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `un amministratore vede il riquadro`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `primo anche con un ordine salvato: `
- <a id="r2"></a>**R2** — Il riquadro mostra tre widget di WAI, ognuno con il suo titolo: «Riepilogo visite», «Andamento
  degli ultimi 6 mesi», «Pagine più viste» (le prime cinque).
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `titolo del widget: `
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `sei mesi nel grafico, cinque pagine: `
- <a id="r3"></a>**R3** — Due pulsanti, «Mese scorso» e «Mese in corso», cambiano il mese di tutti e tre i widget senza
  ricaricare la bacheca. Si apre sempre su «Mese scorso». Il grafico dell'andamento finisce con il mese scelto.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `si apre su «Mese scorso»`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `il grafico finisce con il mese del pannello, come gli altri: `
  - Verifica: a mano — agente, 2026-12-26: bacheca locale nel browser, i due pulsanti cambiano i tre widget senza ricaricare
- <a id="r4"></a>**R4** — Con «Mese in corso» compare una nota: il mese non è finito, quindi il confronto con quello
  precedente non è ancora indicativo.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `la nota sta solo nel mese in corso`
- <a id="r5"></a>**R5** — Fuori da `www.sardegnasentieri.it` (locale, dev, UAT) il riquadro mostra solo la scritta «Le
  statistiche si vedono solo su www.sardegnasentieri.it», senza pulsanti e senza richieste a WAI.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `riquadro fuori produzione: solo la scritta`
  - Verifica: a mano — agente, 2026-12-26: bacheca locale nel browser, nessuna richiesta a WAI
- <a id="r6"></a>**R6** — In fondo al riquadro un link apre WAI in una nuova scheda, per chi ha l'account, con
  l'indicazione di usarlo se i widget restano vuoti. Quando ci sono i widget c'è sempre anche il link, perché un loro
  errore dal pannello non si può rilevare.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `link a WAI sotto i widget`
- <a id="r7"></a>**R7** — [UX] Pulsanti e link si usano da tastiera, lo screen reader legge il mese attivo, la nota e il
  titolo di ogni widget. Da 320px di schermo in su il riquadro non esce dallo schermo e nessun widget è tagliato.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `ogni iframe ha un titolo con il mese: `
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `il pulsante del mese in corso porta alla nota`
  - Verifica: a mano — agente, 2026-12-26: tastiera, nomi e contrasto nel browser; widget veri interi in altezza da 262 a 1000px, in italiano e in inglese; nessuno scorrimento orizzontale della bacheca da 320px
- <a id="r8"></a>**R8** — I testi del riquadro e la lingua dei widget sono in italiano o in inglese secondo la lingua
  dell'utente nel pannello, non secondo il filtro di WPML.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `italiano con WPML su tutte le lingue`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `titolo in italiano con WPML su tutte le lingue`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `inglese per un utente en_US`
- <a id="r9"></a>**R9** — Il numero del sito su WAI sta solo nel `.env` di `wp-forestas`, nella variabile `WAI_SITE_ID`,
  come già `WP_API_TOKEN`. Nel repo, che è pubblico, non compare mai: né nel codice, né nei test, né nei documenti;
  `.env-example` ha la variabile vuota.
  - Verifica: [.env-example](../../../.env-example) › `WAI_SITE_ID`
  - Verifica: a mano — agente, 2026-12-26: ricerca del numero in tutti i file prima del commit, nessun risultato
- <a id="r10"></a>**R10** — In produzione, se `WAI_SITE_ID` manca o non è un numero, il riquadro dice «Le statistiche
  non sono ancora configurate», senza pulsanti e senza richieste a WAI.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `riquadro in produzione senza numero`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `numero assente`
- <a id="r11"></a>**R11** — «Mese scorso» e «Mese in corso» sono giusti in ogni giorno dell'anno, compresi gli ultimi
  del mese e il 1° gennaio, con il fuso orario del sito.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `mesi del `
  - Verifica: [inc/site-stats-admin.php](../../../themes/forestas-child/inc/site-stats-admin.php) › `current_datetime()`, l'ora di WordPress nel fuso del sito
- <a id="r12"></a>**R12** — Se il riquadro è chiuso o nascosto non parte nessuna richiesta a WAI.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `caricamento e dominio mandato: `
  - Verifica: a mano — agente, 2026-12-26: riquadro chiuso e poi nascosto nel browser, nessuna richiesta a WAI
- <a id="r13"></a>**R13** — Il riquadro si vede se non si dice altro. Con `WAI_STATS_BOX=off` nel `.env` di `wp-forestas` sparisce dalla bacheca di
  tutti, senza richieste a WAI; valgono anche `0`, `false` e `no`. Vuota o assente: il riquadro si vede.
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `riquadro tolto con WAI_STATS_BOX=«`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `riquadro visibile con `
- <a id="r14"></a>**R14** — `robots.txt` chiede ai bot di non aprire le liste filtrate di news, eventi, «Da sapere» ed enti, cioè quelle con
  `tipologia`, `tag`, `anno` o `argomento` nell'indirizzo, in italiano e in inglese. Le liste senza filtri, la ricerca nelle
  liste e le singole pagine restano aperte.
  - Verifica: [filters-robots.php](../../../themes/forestas-child/tests/filters-robots.php) › `lista filtrata chiusa ai bot: `
  - Verifica: [filters-robots.php](../../../themes/forestas-child/tests/filters-robots.php) › `lista senza filtri aperta ai bot: `
  - Verifica: [filters-robots.php](../../../themes/forestas-child/tests/filters-robots.php) › `elenco degli enti filtrato chiuso ai bot: `
- <a id="r15"></a>**R15** — Web Analytics Italia non conta le stesse liste filtrate di [R14](#r14), così i numeri restano quelli delle
  persone anche se un bot ignora `robots.txt`. Tutte le altre pagine si contano come prima.
  - Verifica: a mano — agente, 2026-12-28: in produzione nel browser, non contate le liste filtrate di news, eventi, «Da sapere» ed enti, contate le stesse liste senza filtri, la ricerca negli enti, la home e i sentieri

## Rischi

Quelli rimasti aperti stanno dove servono:

- **Prima e dopo il rilascio in produzione** (`WAI_SITE_ID` nel `.env`, controllo dei widget con un utente editor): sezione
  «Rilascio» di [plan.md](plan.md#rilascio) e «Follow-up» di [notes.md](notes.md#follow-up).
- **Dicembre 2026 inaffidabile, widget che dipendono da WAI, bot che ignorano `robots.txt`:** pagina di conoscenza
  [9232](../../knowledge/9232-statistiche-del-sito-con-web-analytics-italia.md).

## Out of scope

- Il primo collegamento del sito a WAI, già attivo in produzione: qui cambia solo l'esclusione delle liste filtrate ([R15](#r15)).
- La scelta di altri periodi o di altri widget dal pannello.
- Google Analytics o altri servizi di statistiche.
- I filtri come bottoni invece che link: si fa dopo il rilascio, solo se i bot continuano.

## Moduli toccati

Tutto nel repo `wp-forestas`, nel child: WAI è del cliente e `wp-package` serve anche ad altri siti.

- `themes/forestas-child/inc/site-stats-admin.php` (nuovo) e la sua riga in `functions.php`
- `themes/forestas-child/assets/js/site-stats.js` e `assets/css/site-stats.css` (nuovi)
- `themes/forestas-child/tests/site-stats-admin.php` (nuovo)
- `themes/forestas-child/inc/griglie.php` (regole di `robots.txt`) e `themes/forestas-child/tests/filters-robots.php` (nuovo)
- Il codice di WAI in Impreza, solo in produzione e fuori dal repo ([R15](#r15))
- `themes/forestas-child/style.css` (solo `Version`)
- `.env-example` (`WAI_SITE_ID` e `WAI_STATS_BOX` vuote, con la spiegazione)
- `docs/knowledge/9232-statistiche-del-sito-con-web-analytics-italia.md`, un rimando nella 9000,
  `docs/howto/ricreare-wordpress-da-zero.md` e `CLAUDE.md`

> Ticket: oc:9232
> Stato: approvata il 2026-12-26

# Statistiche delle visite nella bacheca di WordPress

## Cosa cambia

Chi entra nel pannello di WordPress trova nella bacheca il riquadro «Statistiche del sito», con i numeri di Web
Analytics Italia (WAI): riepilogo delle visite, andamento degli ultimi sei mesi e pagine più viste. Due pulsanti passano
dal mese scorso a quello in corso.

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
- <a id="r2"></a>**R2** — Il riquadro mostra tre widget di WAI, ognuno con il suo titolo: «Riepilogo visite», «Andamento
  degli ultimi 6 mesi», «Pagine più viste» (le prime cinque).
- <a id="r3"></a>**R3** — Due pulsanti, «Mese scorso» e «Mese in corso», cambiano il mese di tutti e tre i widget senza
  ricaricare la bacheca. Si apre sempre su «Mese scorso». Il grafico dell'andamento finisce con il mese scelto.
- <a id="r4"></a>**R4** — Con «Mese in corso» compare una nota: il mese non è finito, quindi il confronto con quello
  precedente non è ancora indicativo.
- <a id="r5"></a>**R5** — Fuori da `www.sardegnasentieri.it` (locale, dev, UAT) il riquadro mostra solo la scritta «Le
  statistiche si vedono solo su www.sardegnasentieri.it», senza pulsanti e senza richieste a WAI.
- <a id="r6"></a>**R6** — In fondo al riquadro un link apre WAI in una nuova scheda, per chi ha l'account, con
  l'indicazione di usarlo se i widget restano vuoti. Quando ci sono i widget c'è sempre anche il link, perché un loro
  errore dal pannello non si può rilevare.
- <a id="r7"></a>**R7** — [UX] Pulsanti e link si usano da tastiera, lo screen reader legge il mese attivo, la nota e il
  titolo di ogni widget. Da 320px di schermo in su il riquadro non esce dallo schermo e nessun widget è tagliato.
- <a id="r8"></a>**R8** — I testi del riquadro e la lingua dei widget sono in italiano o in inglese secondo la lingua
  dell'utente nel pannello, non secondo il filtro di WPML.
- <a id="r9"></a>**R9** — Il numero del sito su WAI sta solo nel `.env` di `wp-forestas`, nella variabile `WAI_SITE_ID`,
  come già `WP_API_TOKEN`. Nel repo, che è pubblico, non compare mai: né nel codice, né nei test, né nei documenti;
  `.env-example` ha la variabile vuota.
- <a id="r10"></a>**R10** — In produzione, se `WAI_SITE_ID` manca o non è un numero, il riquadro dice «Le statistiche
  non sono ancora configurate», senza pulsanti e senza richieste a WAI.
- <a id="r11"></a>**R11** — «Mese scorso» e «Mese in corso» sono giusti in ogni giorno dell'anno, compresi gli ultimi
  del mese e il 1° gennaio, con il fuso orario del sito.
- <a id="r12"></a>**R12** — Se il riquadro è chiuso o nascosto non parte nessuna richiesta a WAI.

## Rischi

- **I numeri veri si vedono solo in produzione.** Su dev e UAT si prova la scritta di [R5](#r5). I widget si provano in
  locale con la bacheca vera, servita al browser di prova con il dominio di produzione; il controllo finale si fa in
  produzione.
- **Dicembre 2026 è incompleto.** Fra il passaggio al sito nuovo e il 26/12 le visite non sono state contate: a gennaio
  «Mese scorso» mostrerà un calo che non c'è stato, e il grafico lo mostra fino a giugno 2027. Non si corregge nel
  codice; si dice al cliente nella risposta.
- **WAI può non rispondere, cambiare i widget o il controllo sul dominio.** L'errore resta dentro il riquadro, il resto
  della bacheca funziona e il link di [R6](#r6) porta ai numeri.
- **`WAI_SITE_ID` va scritta nel `.env` di `wp-forestas` in produzione prima del rilascio.** Il container legge il
  `.env` solo quando viene creato: scritta dopo, serve un altro `scripts/wordpress-up.sh` di `forestas`. Nel frattempo
  vale [R10](#r10).
- **L'interno dei widget è di WAI:** colori, testi e accessibilità dentro l'`iframe` non si possono correggere da qui.

## Out of scope

- Il collegamento del sito a WAI, già attivo in produzione.
- La scelta di altri periodi o di altri widget dal pannello.
- Google Analytics o altri servizi di statistiche.

## Moduli toccati

Tutto nel repo `wp-forestas`, nel child: WAI è del cliente e `wp-package` serve anche ad altri siti.

- `themes/forestas-child/inc/site-stats-admin.php` (nuovo) e la sua riga in `functions.php`
- `themes/forestas-child/assets/js/site-stats.js` e `assets/css/site-stats.css` (nuovi)
- `themes/forestas-child/tests/site-stats-admin.php` (nuovo)
- `themes/forestas-child/style.css` (solo `Version`)
- `.env-example` (la variabile vuota, con la spiegazione)
- `docs/knowledge/` e `CLAUDE.md`

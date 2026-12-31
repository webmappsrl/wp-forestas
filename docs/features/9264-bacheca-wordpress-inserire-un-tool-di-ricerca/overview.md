> Ticket: oc:9264
> Stato: chiusa il 2026-12-31 · approvata il 2026-12-30

# Bacheca WordPress: inserire un tool di ricerca

## Cosa cambia

Nella bacheca del pannello di WordPress, la prima pagina che si apre entrando, ci sono due riquadri nuovi:

- **«Cerca nei contenuti»**: si scrive una parola e si trovano insieme news, eventi, «Da sapere», pagine e slide, in italiano e in
  inglese, con un clic per modificarli;
- **«Ultime attività»**, con due schede: «Ultime modifiche» (cosa è cambiato, quando, chi l'ha cambiato e la sua nota) e «Ultimi
  pubblicati». Prende il posto del riquadro «Attività» di WordPress, che mostrava solo news.

## Perché

La redazione del cliente non trova come cercare un contenuto dalla bacheca, e chiede un elenco «ultime modifiche, ultimi pubblicati»
più ampio. Oggi bisogna sapere prima che tipo di contenuto si cerca, e aprire il suo elenco. Con più redattori serve anche vedere
subito chi ha cambiato cosa.

## Punto di partenza

- **Ricerca.** Ogni elenco del pannello ha il suo «Cerca», solo per quel tipo. Il tasto «⌘K» / «Ctrl+K» nella barra in alto, di
  WordPress 7.2, oggi trova solo news e pagine (`core-commands.js`, `getNavigationCommandLoaderPerPostType`), e dal nome non si
  capisce che cerca.
- **Elenco.** «Attività» (`wp_dashboard_site_activity()`) mostra le ultime 5 news pubblicate e le prossime 5 programmate. Le modifiche
  non ci sono.
- **Bacheca del child.** `inc/site-stats-admin.php` aggiunge «Statistiche del sito», oggi il primo riquadro per redattori e
  amministratori; `inc/editor-screen.php` toglie ai redattori le notizie di WordPress.
- **Contenuti in produzione** (30/12/2026): 295 fra news, eventi, «Da sapere», pagine e slide, 85 dei quali in inglese.
- **Da riusare:** `forestas_text_matches()` (parole senza maiuscole e accenti), `forestas_translation_link()` (apre la traduzione in
  WPML), `forestas_revision_note()` (nota di una versione), `forestas_framing_text()` (testi nella lingua dell'utente).

## Requisiti

- <a id="r1"></a>**R1** — In cima alla bacheca c'è «Cerca nei contenuti», per redattori e amministratori. Trova news, eventi, «Da
  sapere», pagine e slide, in italiano e in inglese, online o no (bozze, in attesa di revisione, programmati, privati); non il
  cestino, le foto e i documenti.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `trova i cinque tipi, dal più recente`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `trova online, bozze, in attesa, privati e programmati; non il cestino né le bozze vuote di WordPress`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `foto e documenti non si trovano`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `ricerca in cima, statistiche sotto:`
- <a id="r2"></a>**R2** — La ricerca guarda titolo, testo, riassunto e accordion, e di una slide anche il titolo che si legge sul sito.
  Conta solo il testo che si legge, non il codice HTML. Devono esserci tutte le parole scritte; maiuscole, accenti e forma di
  apostrofi e trattini non contano, così funziona anche un titolo copiato dal sito. Prima i contenuti con le parole nel titolo, poi
  gli altri; dentro ogni gruppo prima i modificati di recente.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `prima chi ha tutte le parole nel titolo, poi gli altri, dal più recente`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `trova negli accordion`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `trova una slide dal titolo che ha sul sito`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `apostrofo e trattino tipografici trovano quelli della tastiera`
- <a id="r3"></a>**R3** — Ogni riga, nella ricerca e nelle due schede, ha titolo, tipo e data; «Inglese» se è una traduzione; «Bozza»,
  «Programmato per il …» o un altro stato se non è online; per una slide anche il titolo sul sito, se è diverso. Il titolo apre la
  modifica. Se il contenuto è online e ha una sua pagina c'è «Vedi sul sito».
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `il titolo apre la modifica`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `online: «Vedi sul sito»`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `slide: titolo sul sito, nessuna pagina`
- <a id="r4"></a>**R4** — Di una traduzione il titolo apre la pagina sul sito, e un link a parte, «Modifica traduzione», apre
  WPML: aprire quella schermata segna la traduzione «in corso» anche senza salvare, e non deve succedere a chi vuole solo
  guardare. Accanto c'è «Vedi sul sito», come nelle righe italiane: se manca, il contenuto non ha una pagina online. Una
  traduzione senza una pagina online (una bozza, una slide) ha il titolo senza link. La Home inglese si apre in WordPress, come
  le altre pagine.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `traduzione: il titolo apre la pagina inglese:`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `traduzione online: «Vedi sul sito» come nelle righe italiane, poi «Modifica traduzione»:`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `«Modifica traduzione» apre WPML`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `la Home inglese si apre in WordPress`
- <a id="r5"></a>**R5** — Risultati e schede mostrano 10 righe. «Mostra altri» ne aggiunge 10 alla volta fino a 50, poi sparisce e una
  scritta dice cosa fare: aggiungere una parola nella ricerca, usare la ricerca nelle schede. Il limite vale anche per il server.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `a 50 righe la scritta al posto del pulsante`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `il limite vale anche per una richiesta forzata`
- <a id="r6"></a>**R6** — La ricerca dice quanti contenuti ha trovato. Con meno di due lettere, senza risultati, con la sessione
  scaduta o senza rete dice cosa è successo, e il testo scritto resta nel campo. Tornando indietro da un contenuto si ritrovano la
  parola cercata e i risultati.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `quanti contenuti ha trovato`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `niente trovato`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `il testo cercato resta nel campo, come testo`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `nonce scaduto: 403`
  - Verifica: a mano — agente, 2026-12-30: nel browser, rete spenta e accesso scaduto con il testo ancora nel campo; ritorno da un contenuto e dalla traduzione di WPML con parola e risultati
- <a id="r7"></a>**R7** — «Ultime attività» ha due schede. «Ultime modifiche», aperta all'inizio: in ordine di modifica, online o no,
  compresi i contenuti nel cestino, con scritto «Nel cestino», chi li ha tolti se è certo e il titolo che porta al cestino.
  «Ultimi pubblicati»: solo ciò che è online, dall'ultimo andato online; in cima, se ce ne sono, i prossimi 5 programmati.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `ultime modifiche: dalla più recente, quante se ne chiedono`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `solo ciò che è online`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `in programma: i prossimi cinque, dal più vicino`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `due schede, caricata solo la prima`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `nel cestino: chi l`
- <a id="r8"></a>**R8** — In «Ultime modifiche» si legge chi ha fatto l'ultima modifica solo quando è certo, altrimenti la sola data. Una
  modifica fatta da uno script o dalla sincronizzazione non prende nessun nome.
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `il redattore che ha salvato`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `fra due redattori, l`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `dopo uno script nessun nome, né di chi c`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `dopo il cron nessun nome`
- <a id="r9"></a>**R9** — Sotto c'è la nota della revisione, solo se è stata scritta nell'ultimo salvataggio.
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `la nota dell`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `un salvataggio senza nota dopo: la nota vecchia non si vede`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `la nota si legge solo in «Ultime modifiche»`
- <a id="r10"></a>**R10** — In «Ultimi pubblicati» conta il momento in cui un contenuto va online, traduzioni comprese. Per ciò che era online
  prima di questo lavoro conta la data che ha, e solo per news e «Da sapere»: pagine, eventi e slide hanno quella dell'import.
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `pubblicata: vale adesso, non la data che ha`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `un programmato pubblicato dal cron ha la sua data`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `già online: news e «Da sapere» con la data che hanno`
- <a id="r11"></a>**R11** — Il riquadro «Attività» di WordPress non c'è più, per nessuno. «Statistiche del sito» resta nella sua colonna,
  sotto la ricerca; «Ultime attività» è in cima alla colonna accanto.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `il riquadro «Attività» non c`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `«Ultime attività» in cima alla colonna accanto:`
  - Verifica: [site-stats-admin.php](../../../themes/forestas-child/tests/site-stats-admin.php) › `un editor vede il riquadro subito sotto la ricerca`
- <a id="r12"></a>**R12** — [UX] I due riquadri si usano con la sola tastiera e con VoiceOver: il numero dei risultati è annunciato, dopo
  «Mostra altri» il focus va sulla prima riga nuova, e si leggono anche in una colonna stretta e su un telefono.
  - Verifica: a mano — agente, 2026-12-31: VoiceOver in Safari, in italiano e in inglese; axe WCAG 2.2 AA senza violazioni, sola tastiera, 320px e spaziatura del testo aumentata ([notes.md](notes.md#task-4))
- <a id="r13"></a>**R13** — Il sito pubblico e la sua ricerca non cambiano. Senza i permessi di un redattore non si vedono i riquadri e il
  server non risponde alle loro richieste.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `senza accesso: 403`
  - Verifica: a mano — agente, 2026-12-30: ricerca pubblica del sito uguale a prima; tutti i test confrontati con quelli del codice di partenza, nessun fallimento nuovo
- <a id="r14"></a>**R14** — Chi ha modificato e quando sta in una tabella a parte del database, che nessuno script di esportazione legge:
  non può finire nei file di `config/`, che stanno in un repo pubblico. Non esce nemmeno sul sito o nelle API. Lo prova un export vero
  fatto dopo il salvataggio di un redattore.
  - Verifica: [activity-export.php](../../../docker/scripts/config/tests/activity-export.php) › `nessun dato del redattore nei file:`
  - Verifica: [activity-export.php](../../../docker/scripts/config/tests/activity-export.php) › `i file sono uguali a prima del salvataggio`
  - Verifica: [content-activity.php](../../../themes/forestas-child/tests/content-activity.php) › `nessun campo nuovo sul contenuto`
- <a id="r15"></a>**R15** — In «Ultime attività», sopra le due schede, «Come leggere questi elenchi» spiega alla redazione cosa
  vuol dire ogni scritta delle righe e dove porta ogni link. È chiuso finché non lo si apre, è nella lingua del pannello e vale
  anche per le righe della ricerca.
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `è chiuso finché non lo si apre`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `spiega tutte le scritte e i link delle righe, mancano:`
  - Verifica: [dashboard-content.php](../../../themes/forestas-child/tests/dashboard-content.php) › `pannello in inglese: l`

## Rischi

- **Pochi nomi all'inizio.** Per i contenuti salvati prima di questo lavoro il nome si mostra solo se versione e WordPress sono d'accordo su
  un redattore: 9 fra gli ultimi 50 modificati, in produzione, il 30/12/2026. Gli altri hanno la sola data finché non li si modifica.
  Accettato, scritto nella pagina di conoscenza 9212 («Contenuti di prima di oc:9264»).
- **La ricerca legge tutti i testi.** Con circa 300 contenuti impiega meno di un decimo di secondo, e il tempo cresce con i contenuti. È scritto
  nella stessa pagina.

Gli altri rischi previsti sono coperti da [R1](#r1), [R2](#r2), [R8](#r8), [R10](#r10) e [R14](#r14).

Per tornare indietro basta un revert: la tabella resta nel database, ma nessuno la legge.

## Out of scope

- Foto e documenti nella ricerca, e i contenuti del catasto (percorsi, punti di interesse, enti), che stanno in un altro pannello.
- La ricerca nelle altre pagine del pannello: «⌘K» resta com'è.
- I riquadri «In sintesi» e «Bozza rapida» di WordPress.
- Un estratto del testo nei risultati: la riga non dice in che punto sta la parola cercata.
- Le modifiche che non sono di un contenuto: nomi di categorie e tag, dati delle foto, «Footer e social».

## Moduli toccati

Solo `wp-forestas`.

- `themes/forestas-child/`, nuovi: `inc/dashboard-content.php` (riquadri), `inc/content-activity.php` (tabella con chi, quando, andato online),
  `assets/js/dashboard-content.js`, `assets/css/dashboard-content.css`, `assets/css/dashboard-choices.css` (pulsanti a scelta, comuni alle
  statistiche), `tests/dashboard-content.php`, `tests/content-activity.php`
- `themes/forestas-child/`, modificati: `functions.php`, `style.css` (versione 1.29.3), `inc/contenuti.php` (mesi in inglese),
  `inc/revision-notes.php`, `inc/site-stats-admin.php`, `inc/editor-boxes.php`, `inc/accordion-admin.php`, `assets/css/site-stats.css`,
  `tests/site-stats-admin.php`, `tests/editor-screen.php`
- `docker/scripts/config/tests/activity-export.php` (nuovo): gli script di export e di configurazione non cambiano
- `CLAUDE.md`, `docs/knowledge/9212-…md`, `docs/knowledge/9232-…md`

> Ticket: oc:9264
> Stato: approvata il 2026-12-30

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
- <a id="r2"></a>**R2** — La ricerca guarda titolo, testo, riassunto e accordion, e di una slide anche il titolo che si legge sul sito.
  Conta solo il testo che si legge, non il codice HTML. Devono esserci tutte le parole scritte; maiuscole, accenti e forma di
  apostrofi e trattini non contano, così funziona anche un titolo copiato dal sito. Prima i contenuti con le parole nel titolo, poi
  gli altri; dentro ogni gruppo prima i modificati di recente.
- <a id="r3"></a>**R3** — Ogni riga, nella ricerca e nelle due schede, ha titolo, tipo e data; «Inglese» se è una traduzione; «Bozza»,
  «Programmato per il …» o un altro stato se non è online; per una slide anche il titolo sul sito, se è diverso. Il titolo apre la
  modifica. Se il contenuto è online e ha una sua pagina c'è «Vedi sul sito».
- <a id="r4"></a>**R4** — Di una traduzione il titolo apre la pagina sul sito, e un link a parte, «Modifica traduzione», apre WPML: aprire
  quella schermata segna la traduzione «in corso» anche senza salvare, e non deve succedere a chi vuole solo guardare. Una
  traduzione senza una pagina online (una bozza, una slide) ha il titolo senza link. La Home inglese si apre in WordPress, come oggi.
- <a id="r5"></a>**R5** — Risultati e schede mostrano 10 righe. «Mostra altri» ne aggiunge 10 alla volta fino a 50, poi sparisce e una
  scritta dice cosa fare: aggiungere una parola nella ricerca, usare la ricerca nelle schede. Il limite vale anche per il server.
- <a id="r6"></a>**R6** — La ricerca dice quanti contenuti ha trovato. Con meno di due lettere, senza risultati, con la sessione
  scaduta o senza rete dice cosa è successo, e il testo scritto resta nel campo. Tornando indietro da un contenuto si ritrovano la
  parola cercata e i risultati.
- <a id="r7"></a>**R7** — «Ultime attività» ha due schede. «Ultime modifiche», aperta all'inizio: in ordine di modifica, online o no,
  compresi i contenuti nel cestino, con scritto «Nel cestino», chi li ha tolti se è certo e il titolo che porta al cestino.
  «Ultimi pubblicati»: solo ciò che è online, dall'ultimo andato online; in cima, se ce ne sono, i prossimi 5 programmati.
- <a id="r8"></a>**R8** — In «Ultime modifiche» si legge chi ha fatto l'ultima modifica solo quando è certo, altrimenti la sola data. Una
  modifica fatta da uno script o dalla sincronizzazione non prende nessun nome.
- <a id="r9"></a>**R9** — Sotto c'è la nota della revisione, solo se è stata scritta nell'ultimo salvataggio.
- <a id="r10"></a>**R10** — In «Ultimi pubblicati» conta il momento in cui un contenuto va online, traduzioni comprese. Per ciò che era online
  prima di questo lavoro conta la data che ha, e solo per news e «Da sapere»: pagine, eventi e slide hanno quella dell'import.
- <a id="r11"></a>**R11** — Il riquadro «Attività» di WordPress non c'è più, per nessuno. «Statistiche del sito» resta nella sua colonna,
  sotto la ricerca; «Ultime attività» è in cima alla colonna accanto.
- <a id="r12"></a>**R12** — [UX] I due riquadri si usano con la sola tastiera e con VoiceOver: il numero dei risultati è annunciato, dopo
  «Mostra altri» il focus va sulla prima riga nuova, e si leggono anche in una colonna stretta e su un telefono.
- <a id="r13"></a>**R13** — Il sito pubblico e la sua ricerca non cambiano. Senza i permessi di un redattore non si vedono i riquadri e il
  server non risponde alle loro richieste.
- <a id="r14"></a>**R14** — Chi ha modificato e quando sta in una tabella a parte del database, che nessuno script di esportazione legge:
  non può finire nei file di `config/`, che stanno in un repo pubblico. Non esce nemmeno sul sito o nelle API. Lo prova un export vero
  fatto dopo il salvataggio di un redattore.

## Rischi

Prove del 30/12/2026, in sola lettura, sui dati di produzione se non è scritto altro.

- **Nome sbagliato.** WordPress conserva l'ultimo redattore che ha usato il modulo, anche se dopo ha modificato uno script: su UAT una
  pagina risultava di un redattore, ma l'aveva cambiata la sincronizzazione. Gli script girano inoltre con l'utente dell'amministratore
  (`bin/wordpress-config.sh`). *Soluzione:* a ogni salvataggio dal pannello, mai da WP-CLI o da cron, si conservano insieme chi e quando ([R14](#r14)),
  e il nome si mostra solo se la data è ancora quella.
- **Pochi nomi all'inizio.** Per i contenuti di prima il nome si mostra solo se versione e WordPress sono d'accordo su un redattore: 9
  fra gli ultimi 50 modificati, tutti di chi li ha davvero salvati. Gli altri hanno la sola data, finché non li si modifica.
- **«Ultimi pubblicati» con date che non dicono niente.** 74 contenuti hanno come data il 15/12/2026, il giorno dell'import, e 84
  traduzioni su 85 hanno la data dell'italiano, perché WPML la copia. L'ultima news del 23/09 non si sarebbe vista, e una traduzione
  uscita oggi nemmeno. *Soluzione:* [R10](#r10). Con i dati di oggi in cima ci sono la news di apertura del sito, il «Da sapere» del
  07/10 e le news del 23/09.
- **Ricerca che trova il codice o non trova un titolo copiato.** Cercando nell'HTML «strong» esce in 238 contenuti, e un apostrofo
  tipografico non è uguale a quello della tastiera. *Soluzione:* il database sceglie i candidati, poi si guarda il testo che si legge.
  «strong» scende a 4, «dell'ambiente» trova 17 contenuti, un titolo copiato dal sito trova il suo.
- **Inglese che sparisce.** Con il pannello in italiano WPML toglie l'inglese dalle ricerche: «trail» dà 5 risultati invece di 37.
  *Soluzione:* la ricerca della bacheca è una sua query, che WPML non filtra. Non tocca quella del sito.
- **Dati di un redattore in un repo pubblico.** `esporta` copia in `config/post.json` tutti i campi della Home tranne quelli in un elenco
  di esclusi: un campo nuovo dimenticato lì ci finirebbe. È già successo l'08/10/2026 con un campo di WordPress che contiene il
  numero di un utente, tolto lo stesso giorno. *Soluzione:* niente campi nuovi sui contenuti ([R14](#r14)). L'export legge i campi dei
  contenuti e opzioni scelte per nome, non le tabelle: non c'è un elenco da ricordarsi di aggiornare.
- **Bacheca lenta.** Una ricerca dura fra 10 e 49 ms. I link di 50 traduzioni costano circa 450 ms su UAT: si calcolano solo per le righe
  mostrate, e la seconda scheda si carica quando la si apre.

## Out of scope

- Foto e documenti nella ricerca, e i contenuti del catasto (percorsi, punti di interesse, enti), che stanno in un altro pannello.
- La ricerca nelle altre pagine del pannello: «⌘K» resta com'è.
- I riquadri «In sintesi» e «Bozza rapida» di WordPress.
- Un estratto del testo nei risultati: la riga non dice in che punto sta la parola cercata.
- Le modifiche che non sono di un contenuto: nomi di categorie e tag, dati delle foto, «Footer e social».

## Moduli toccati

Solo `wp-forestas`. Nel child theme `themes/forestas-child`:

- nuovi: `inc/dashboard-content.php` (riquadri), `inc/content-activity.php` (tabella con chi, quando, andato online),
  `assets/js/dashboard-content.js`, `assets/css/dashboard-content.css`, `tests/dashboard-content.php`, `tests/content-activity.php`;
- modificati: `functions.php`, `style.css` (Version), `tests/site-stats-admin.php` (le statistiche non sono più il primo riquadro, e
  «Attività» non c'è più).

Gli script di export e di configurazione non cambiano.

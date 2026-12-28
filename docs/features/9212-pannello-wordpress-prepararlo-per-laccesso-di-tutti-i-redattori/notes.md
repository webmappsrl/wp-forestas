> Ticket: oc:9212
> Overview approvata il 2026-12-27 · impronta `988595424dba107af8a5cb2209ea89c87e3c27e4`

# Pannello WordPress per tutti i redattori: note di lavorazione

## Modifiche ai requisiti

### 2026-12-27 — «Anteprima» dei contenuti già pubblicati
- **Requisito:** [R24](overview.md#r24)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** su news, eventi, «Da sapere» e pagine già online l'anteprima mostrava il testo pubblicato, non quello appena
  scritto. Un redattore doveva pubblicare per vedere la sua modifica. C'era già prima di questo ticket.
- **Scartato:** lasciarla com'era e scriverlo solo nelle note.
- **Testo nuovo:**
  > «Anteprima» su una news, un evento, un «Da sapere» o una pagina già pubblicati mostra titolo, testo e riassunto appena scritti.
  > Un visitatore non li vede mai: la pagina resta quella pubblicata, e l'indirizzo dell'anteprima gli dà un errore. Date,
  > allegati, galleria e collegamenti cambiati e non ancora salvati non si vedono in anteprima.

### 2026-12-27 — la Home resta pubblicata
- **Requisito:** [R25](overview.md#r25)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** un redattore non poteva cestinare la Home, ma poteva metterla in bozza o renderla privata: il sito rispondeva
  «Pagina non trovata» al posto della home.
- **Scartato:** lasciarlo com'era e scriverlo solo nelle note.
- **Testo nuovo:**
  > Un redattore non può togliere dal sito la Home, italiana o inglese: né in bozza, né in attesa, né privata, né con password,
  > né programmata. Quei comandi nel riquadro «Pubblica» non si vedono. Un amministratore può come prima. Se un amministratore
  > l'ha tolta, un redattore può ripubblicarla.

### 2026-12-27 — la Home senza «Allegati e galleria»
- **Requisito:** [R26](overview.md#r26)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** la Home mostra solo le sue sezioni: allegati e foto messi in quel riquadro non uscivano sul sito. Il 27/12/2026 era
  vuoto in locale, su dev, UAT e in produzione, in italiano e in inglese.
- **Scartato:** lasciarlo e spiegare che nella Home non serve.
- **Testo nuovo:**
  > La Home, italiana e inglese, non ha il riquadro «Allegati e galleria», per nessun utente. Nelle altre pagine resta.

### 2026-12-27 — la Home senza comandi di WPML
- **Requisito:** [R27](overview.md#r27)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** nella Home c'erano due modi per tradurre, e quello di WPML non aveva effetto: i testi della Home stanno nel suo riquadro.
- **Scartato:** lasciarli tutti e due e spiegarlo.
- **Testo nuovo:**
  > La Home si traduce solo aprendo la Home dell'altra lingua. Un redattore lì non vede il riquadro «Lingua» né l'avviso di traduzione
  > in corso, e la matita nell'elenco apre la Home inglese.

### 2026-12-27 — le pagine del sito restano online allo stesso indirizzo
- **Requisito:** [R28](overview.md#r28)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** un redattore poteva cestinare, nascondere o spostare Sentieri, Mappa, Privacy e le altre pagine di menu e footer: i link di tutto il
  sito si sarebbero rotti. Per la Home c'era già [R25](overview.md#r25).
- **Scartato:** un avviso prima di farlo.
- **Testo nuovo:**
  > Un redattore non può cestinare le pagine del menu, del footer e degli elenchi, metterle in bozza, private, con password o
  > programmate, né cambiarne indirizzo e pagina madre. Ne cambia i contenuti. Le pagine che crea la redazione restano libere, e per
  > un amministratore non cambia niente.

### 2026-12-27 — niente campi senza effetto
- **Requisito:** [R29](overview.md#r29)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** elenchi, mappa e ricerca si compongono da soli: testo, allegati e foto scritti lì non uscivano sul sito. In produzione il 27/12/2026
  erano vuoti in tutte le 34 pagine di questo tipo. Lo stesso per «In evidenza» degli eventi, che nessuna pagina legge.
- **Scartato:** lasciarli con una spiegazione.
- **Testo nuovo:**
  > Nelle pagine che si compongono da sole non c'è «Allegati e galleria», e un redattore non vede l'editor: una frase dice cosa si
  > cambia lì. «Colore e testata» mostra solo i campi che cambiano davvero quella pagina. Gli eventi non hanno «In evidenza».

### 2026-12-27 — un modulo non si perde
- **Requisito:** [R30](overview.md#r30)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** il modulo delle segnalazioni è una riga di codice nel testo: cancellandola per sbaglio la pagina resta senza modulo.
- **Scartato:** bloccare tutto il testo della pagina.
- **Testo nuovo:**
  > In una pagina con un modulo un redattore cambia il testo e può spostare il modulo. Se lo toglie o lo rovina, al salvataggio torna in
  > fondo al testo. Una frase sopra l'editor lo dice.

### 2026-12-27 — il riquadro «Lingua» si legge
- **Requisito:** [R31](overview.md#r31)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** conteneva comandi che rovinano una pagina con un clic, come «Sovrascrivi con il contenuto in Italiano», e il cambio di lingua, che
  fa sparire una news dal sito italiano.
- **Scartato:** toglierlo del tutto: serve per aprire la traduzione.
- **Testo nuovo:**
  > Nel riquadro «Lingua» un redattore vede la lingua del contenuto e il collegamento alla traduzione, nient'altro.

### 2026-12-27 — una news si vede sempre sul sito
- **Requisito:** [R32](overview.md#r32)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** il sito mostra solo la categoria News: una news pubblicata con un'altra categoria non compariva da nessuna parte. Cancellando
  una categoria usata da una pagina, quella pagina restava vuota.
- **Scartato:** un avviso alla pubblicazione.
- **Testo nuovo:**
  > Una news pubblicata da un redattore senza la categoria News la riceve da sola; le altre categorie restano. Un
  > redattore non può cancellare le categorie usate dalle pagine del sito, né cambiare indirizzo e posizione di News.

### 2026-12-27 — niente avvisi e campi per chi amministra
- **Requisito:** [R33](overview.md#r33)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** un redattore vedeva avvisi che non può risolvere (aggiornamento di WordPress, chiave di WPML) e il campo «Robots», dove «noindex»
  toglie la pagina da Google. In produzione il 27/12/2026 nessuna pagina lo usava.
- **Scartato:** lasciarli.
- **Testo nuovo:**
  > Un redattore non vede gli avvisi per gli amministratori. In «Meta tags SEO» ha titolo e descrizione, non «Robots» e «Schema.org
  > Type».

### 2026-12-27 — il filtro «Traduzione inglese» anche per le slide
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** la redazione lo cerca in ogni elenco che si traduce.
- **Scartato:** aggiungerlo anche a Media: WPML crea da sé la copia inglese di ogni file, e «Senza inglese» non vorrebbe dire niente.
- **Testo nuovo:**
  > Negli elenchi di news, pagine, eventi, «Da sapere» e slide, con il pannello in italiano, c'è il filtro «Traduzione inglese» con tre
  > voci. Ogni contenuto sta in una sola voce:
  > - «Senza inglese»: la traduzione non c'è, oppure è iniziata ma non è online mentre l'italiano lo è;
  > - «Inglese da aggiornare»: la traduzione è online, ma l'italiano è cambiato dopo oppure qualcuno ha iniziato ad aggiornarla e
  >   non ha finito;
  > - «Con inglese»: tutte le altre, comprese quelle di cui WPML non ha lo stato.

### 2026-12-27 — un file in uso non si cancella
- **Requisito:** [R34](overview.md#r34)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** dalla libreria un file si cancella per sempre, senza cestino. Una news restava senza foto e un allegato dava «Pagina non
  trovata», senza che il redattore sapesse di averlo rotto.
- **Scartato:** lasciare la cancellazione libera, o solo un avviso.
- **Testo nuovo:**
  > Nei dettagli di una foto o di un documento c'è «Usato in», con i link a ciò che lo usa. Un redattore non può cancellare un file in
  > uso: prima lo toglie da lì. Un amministratore può.

### 2026-12-27 — un errore di chi scrive non rompe il sito
- **Requisito:** [R35](overview.md#r35)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** provando il pannello con gli errori che una persona fa davvero, una news senza titolo andava online come riquadro
  bianco, un evento già online spariva per una data scritta male, e un collegamento sbagliato si salvava rotto o spariva in silenzio.
- **Scartato:** bloccare il salvataggio di tutto il contenuto: chi scrive perderebbe anche le altre modifiche.
- **Testo nuovo:**
  > Un valore sbagliato non arriva sul sito, e chi scrive legge quale e perché; il resto si salva:
  > - senza titolo un contenuto nuovo resta in bozza, uno online tiene il titolo di prima;
  > - un evento nuovo con date mancanti o sbagliate resta in bozza, uno online tiene le date di prima;
  > - un collegamento o il link di una slide che non si apre non si salva; `www.esempio.it` e un'email si completano da soli;
  > - un nome già usato da una pagina del sito («Eventi», «FAQ», «Avvisi») prende un indirizzo con «-2»;
  > - nella galleria entrano solo foto.

### 2026-12-27 — il pannello dice cosa i visitatori non vedono
- **Requisito:** [R36](overview.md#r36)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** nel pannello una foto rimasta sul computer o un link a una bozza sembrano a posto, perché li apre chi li ha messi.
- **Scartato:** impedire di pubblicare: a volte si vuole così, per esempio una news programmata fra molto tempo.
- **Testo nuovo:**
  > Aprendo un contenuto salvato, un avviso segnala: foto del testo rimaste sul computer o prese da un altro sito, link che non si
  > aprono (anche negli accordion), contenuto online senza niente sotto il titolo, pubblicazione programmata oltre un anno, pagina messa
  > sotto un'altra dove non si apre, come Sentieri. L'avviso sparisce quando il problema non c'è più. Un evento pubblicato con una data già passata lo dice una volta.

### 2026-12-27 — una slide senza foto non si mostra
- **Requisito:** [R37](overview.md#r37)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** la home si apriva con un riquadro grigio grande quanto lo schermo.
- **Scartato:** tenerla in bozza: una foto si può togliere anche dopo, e la home resterebbe grigia.
- **Testo nuovo:**
  > La home salta una slide senza foto. La sua pagina e la colonna «Posizione nella home» dicono «manca la foto».

### 2026-12-27 — testi larghi sul telefono
- **Requisito:** [R38](overview.md#r38)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** una tabella incollata e un titolo con una parola lunghissima uscivano dallo schermo, e non si potevano leggere.
- **Scartato:** nessuna alternativa valutata.
- **Testo nuovo:**
  > Su un telefono una tabella larga scorre nel suo riquadro, anche con la tastiera, e un titolo lungo va a capo nella pagina e nelle card.

### 2026-12-27 — traduzione della Home senza doppioni
- **Requisito:** [R39](overview.md#r39)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** sulla Home italiana la barra in alto aveva «Modifica traduzione» di WPML, che apriva una pagina non trovata, e nell'editor il
  link alla Home inglese non diceva che lì si traduce.
- **Scartato:** correggere l'indirizzo del tasto: avrebbe aperto la stessa Home italiana di «Modifica pagina».
- **Testo nuovo:**
  > Sul sito italiano la barra in alto ha solo «Modifica». Nell'editor della Home il link ai testi inglesi si chiama «Modifica traduzione
  > della Home in inglese».

### 2026-12-28 — la barra del sito italiano
- **Requisito:** [R13](overview.md#r13)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** diceva che la barra del sito italiano non cambia, e con [R39](overview.md#r39) cambia.
- **Scartato:** nessuna alternativa valutata.
- **Testo nuovo:**
  > Sulla Home inglese resta «Modifica», senza «Traduci in inglese», perché i suoi testi si cambiano lì.

### 2026-12-28 — un «Da sapere» senza categoria lo dice
- **Requisito:** [R36](overview.md#r36)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** dalla prova da redattore: pubblicato senza categoria va online, ma nella pagina «Da sapere» non compare e nessuno lo dice. In
  produzione sono così 4 contenuti, due italiani e le loro traduzioni.
- **Scartato:** tenerlo in bozza finché la categoria manca: si trova comunque in «Tutti i Da sapere».
- **Testo nuovo:**
  > Aprendo un contenuto salvato, un avviso segnala: foto del testo rimaste sul computer o prese da un altro sito, link che non si
  > aprono (anche negli accordion), contenuto online senza niente sotto il titolo, pubblicazione programmata oltre un anno, pagina messa
  > sotto un'altra dove non si apre, come Sentieri, «Da sapere» online senza categoria. L'avviso sparisce quando il problema non c'è più. Un evento pubblicato con una data già passata lo dice una volta.

### 2026-12-28 — la categoria di un «Da sapere» si spunta
- **Requisito:** [R40](overview.md#r40)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** il riquadro era un campo libero: un errore di battitura creava una categoria nuova, e il contenuto spariva dalla pagina «Da
  sapere» senza avvisi.
- **Scartato:** tenere il campo nella modifica rapida e scartare i nomi che non esistono: chi scrive non saprebbe che non è servito.
- **Testo nuovo:**
  > La categoria di un «Da sapere» si spunta da un elenco. Scriverla a mano non si può, nemmeno nella modifica rapida: una nuova si
  > crea solo da «Da sapere → Categorie».

### 2026-12-28 — una traduzione a metà non ferma l'italiano
- **Requisito:** [R41](overview.md#r41)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** basta aprire una traduzione e uscire, e chi apre la pagina italiana trova «attendi prima di modificare» finché nessuno la
  consegna. Con tutti i redattori traduttori succede più spesso.
- **Scartato:** lasciarlo: provato che non protegge niente. L'italiano si salva, l'inglese consegnato dopo pure, il contenuto risulta «Inglese da
  aggiornare», e un altro redattore può finire la traduzione.
- **Testo nuovo:**
  > Una traduzione aperta e non finita non ferma chi modifica l'italiano: l'avviso «Traduzione in corso - attendi prima di
  > modificare» non esce.

### 2026-12-28 — niente campi che non fanno niente
- **Requisito:** [R42](overview.md#r42)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** la prova da redattore ha compilato ogni campo di ogni schermata e ha guardato il sito: questi non cambiavano nulla. In produzione il
  28/12/2026 nessuna categoria e nessun tag aveva una descrizione, tranne quelle dei «Da sapere», che si vedono.
- **Scartato:** toglierli dal modulo: senza il campo dell'autore WordPress mette come autore chi salva. Si nascondono. Riassunto e descrizione nascosti arrivavano solo a
  Google: per quello c'è «Descrizione» in «Meta tags SEO».
- **Testo nuovo:**
  > Un campo che i visitatori non vedono da nessuna parte un redattore non ce l'ha: autore e formato, «Ordinamento» delle pagine,
  > password delle slide, «Priorità di traduzione», descrizione di categorie e tag, genitore di News, riassunto di una pagina che non lo mostra.
  > Restano le categorie dei file, che servono a ordinare la libreria, e la foto di ogni pagina, che è quella dei link condivisi.

### 2026-12-28 — categorie e tag non rompono i link
- **Requisito:** [R43](overview.md#r43)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** cambiando l'indirizzo di una categoria «Leggi le F.A.Q.» nella Home apriva una pagina non trovata: WordPress porta il vecchio indirizzo al
  nuovo per i contenuti, non per le categorie. Passata all'inglese, una categoria spariva dalle sue news. Le opzioni di Impreza cambiavano la
  testata di tutte le news di quella categoria. Il SEO di una categoria sta nello stesso blocco: in produzione nessuna lo usa.
- **Scartato:** un rimando dal vecchio indirizzo al nuovo: più codice, per una cosa che la redazione non chiede.
- **Testo nuovo:**
  > Di una categoria o di un tag che esiste un redattore cambia il nome, non l'indirizzo né la lingua, e non vede le opzioni di
  > Impreza: header, template, footer e SEO della categoria.

### 2026-12-28 — dove si vedono foto e riassunto
- **Requisito:** [R44](overview.md#r44)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** in una pagina con «Solo titolo centrato» la foto esce nella ricerca e quando si condivide il link: chi la compila non la
  trova nella pagina e pensa a un guasto. La frase di WordPress sotto il riassunto parla di «tema» e rimanda alla sua documentazione.
- **Scartato:** nascondere anche lì la foto: la card della ricerca e i link condivisi resterebbero senza.
- **Testo nuovo:**
  > Sotto «Immagine in evidenza» e «Riassunto» c'è scritto dove si vedono sul sito. In una pagina la frase segue la testata
  > scelta.

### 2026-12-28 — la slide ha i tasti che servono
- **Requisito:** [R45](overview.md#r45)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** l'editor offriva elenchi, titoli, allineamenti e «Aggiungi media». Un testo corto usciva nella home così com'era, con titolo, elenco e foto dentro
  lo slider; uno lungo li perdeva.
- **Scartato:** lasciare i tasti e avvisare dopo il salvataggio.
- **Testo nuovo:**
  > L'editor di una slide ha solo grassetto, corsivo e link, quello che la home mostra. Di un testo incollato con titoli, elenchi o
  > foto restano le parole.

### 2026-12-28 — le categorie scelte si vedono
- **Requisito:** [R46](overview.md#r46)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** la pagina di una news mostrava solo una sottocategoria di News. Con «News» da sola, come 45 news su 95 in locale, la riga «Categoria» non
  c'era e il filtro non le contava; con due sottocategorie ne usciva una.
- **Scartato:** mostrare «News» su tutte: sta in ogni news, e il filtro «News» le elencherebbe tutte.
- **Testo nuovo:**
  > Le categorie spuntate in una news si vedono tutte nella sua pagina e portano al loro elenco. «News» da sola è una
  > categoria come le altre; accanto a una più precisa non si ripete. Il filtro «Categoria» conta e mostra le stesse news, in italiano e in inglese.

### 2026-12-28 — una sola «News» da scegliere
- **Requisito:** [R47](overview.md#r47)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** da Drupal è arrivata una sottocategoria che si chiama «News» come la categoria che la contiene: nell'elenco ce n'erano due, senza sapere quale
  usare. «Senza categoria» di WordPress non esce sul sito. Traducendo una news, WPML crea la categoria inglese fuori dal suo gruppo: la pagina
  inglese perdeva la categoria e nel pannello usciva un avviso che un redattore non sa risolvere.
- **Scartato:** cancellare la «News» doppia: su dev e UAT la sincronizzazione da Drupal la rimetterebbe.
- **Testo nuovo:**
  > Un redattore vede una sola «News», e non «Senza categoria», dove sceglie una categoria: scheda, modifica rapida e di gruppo, tendine,
  > pagina «Categorie». Una categoria tradotta da WPML resta nel suo gruppo.

### 2026-12-28 — niente nomi doppi
- **Requisito:** [R48](overview.md#r48)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** WordPress rifiuta un nome che c'è già quando si crea un tag, non quando si rinomina. Due tag uguali dividono i contenuti in due elenchi.
- **Scartato:** unire i due tag da soli: chi rinomina può essersi sbagliato.
- **Testo nuovo:**
  > Un tag o una categoria non si può rinominare con il nome di un altro: il salvataggio si ferma e dice quale nome c'è già.

### 2026-12-28 — chi esce senza salvare lo sa
- **Requisito:** [R49](overview.md#r49)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** in produzione un redattore ha scelto la foto nuova di una slide, ha aperto la traduzione senza premere «Aggiorna» e la foto è tornata
  quella di prima, senza un avviso (oc:9235). WordPress avvisa solo per titolo, testo e riassunto.
- **Scartato:** un avviso per ogni campo, come avevano gli accordion: il prossimo campo nuovo ne resterebbe senza.
- **Testo nuovo:**
  > Chi esce da una schermata del pannello con modifiche non salvate riceve un avviso, qualunque campo abbia cambiato: testo, foto,
  > categorie, tag, date, allegati, campi di slide e Home, «Footer e social», «Quante voci per scheda». Una riga vicino al pulsante dice che c'è qualcosa
  > da salvare. Aprendo la traduzione dal riquadro «Lingua» una domanda lo dice prima. Chi non ha cambiato niente, o ha salvato, non vede avvisi.

### 2026-12-28 — le pagine del menu principale
- **Requisito:** [R29](overview.md#r29)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** la redazione non deve poter scrivere dove poi non trova niente. Testo, allegati e galleria mancavano già; il riassunto di News e
  Mappa interattiva c'era ancora, perché quelle pagine escono nella ricerca, ma la card della ricerca non lo mostra.
- **Scartato:** togliere il riassunto da tutte e sette: in cinque è la frase sotto il titolo, e la redazione la cambia lì.
- **Testo nuovo:**
  > Nelle pagine che si compongono da sole non c'è «Allegati e galleria», e un redattore non vede l'editor: una frase dice cosa si
  > cambia lì. Sono così le sette del menu principale, in italiano e in inglese; il riassunto resta dove si legge sotto il titolo, quindi non in
  > News e in Mappa interattiva. «Colore e testata» mostra solo i campi che cambiano davvero quella pagina. Gli eventi non hanno «In evidenza».

## Divergenze dal piano, task per task

### Task 2: dati nelle versioni

Il piano lasciava com'è adesso solo un campo obbligatorio vuoto. Dopo le review restano com'è adesso anche il testo di una slide
pubblicata, le due date di un evento che insieme non si pubblicano, «Mostra nello slider» mai scelto e l'Accordion che una
versione vecchia non ha. In più, ciò che la sincronizzazione da Drupal e WPML scrivono dopo il testo entra nella versione appena
creata.

### Task 4: pagina delle revisioni

Su eventi e slide pubblicati l'avviso ha una frase in più: «Se a questa versione manca qualcosa di obbligatorio per pubblicare,
resta quello di adesso.» Due file con lo stesso nome si distinguono dalla cartella. La versione che nasce prima di una modifica
dice «Stato prima della modifica, conservato in automatico» e non «Stato di partenza»: nasce anche a metà di una bozza, dopo un
salvataggio automatico. Per una versione senza dati la riga si chiama «Altri dati» ed elenca i campi di quel contenuto, invece di
«Data, foto e allegati»: una slide non ha data né allegati.

### Task 5: filtro «Traduzione inglese»

C'è anche nell'elenco delle slide. Trascinare le slide con il filtro acceso non cambia l'ordine di quelle nascoste.

### Task 7: «Traduci in inglese» nella barra

Il piano lasciava com'era la barra del sito italiano. Lì ora si toglie «Modifica traduzione» di WPML ([R39](overview.md#r39)).

### Task 8: Home senza shortcode per i redattori

Il file è `inc/site-pages.php`, non `inc/home-editor.php`: la protezione della Home vale per tutte le pagine del sito. Le funzioni
sono `forestas_site_page_screen()`, `forestas_site_page_keep_saved()` e `forestas_site_page_protect()`. In più, non previsti dal
piano:
- `inc/site-terms.php` per le categorie;
- `inc/editor-screen.php` per ciò che un redattore non vede;
- `inc/preview.php` per l'anteprima dei contenuti pubblicati;
- `inc/media-usage.php` per i file in uso;
- `inc/editor-checks.php` per gli errori di chi scrive.

## Bug trovati

- **2026-12-27** — `tests/editor-save-other-post.php` falliva già prima di questo ticket: da oc:9201 una slide senza testo
  resta in bozza, e il test la pubblicava senza. Ora i contenuti di prova hanno un testo.
- **2026-12-27** — riquadro e casella della nota avevano lo stesso `id`: l'etichetta non portava alla casella. Trovato dalla
  prova nel browser, ora lo controlla `tests/revision-notes.php`.
- **2026-12-27** — Dalla review interna, tutti sulle versioni e tutti con un test in `tests/revision-data.php`:
  - i salvataggi automatici di una bozza propria creavano ognuno uno «Stato di partenza»;
  - ripristinando testo e Accordion insieme restava una versione mista, più un falso «Stato di partenza»;
  - i dati scritti dopo il testo (sincronizzazione da Drupal, traduzione di WPML) non entravano nella versione;
  - se la foto di una versione non era più nella libreria, il ripristino toglieva anche quella di adesso;
  - un campo aggiunto in futuro sarebbe stato svuotato ripristinando una versione di oggi.
- **2026-12-27** — Dalla seconda review, con i loro test nello stesso file:
  - ripristinando una slide nascosta si perdeva la scelta, e al salvataggio dopo tornava nella home;
  - una traduzione di WPML che cambia solo Accordion o collegamenti non aveva la sua versione;
  - salvando e cancellando un contenuto nella stessa richiesta restavano righe orfane nel database.
- **2026-12-27** — Dalla terza review, con i loro test in `tests/revision-data.php` e `tests/revision-screen.php`:
  - tornando alla versione che WordPress salva da sé appena scritto il titolo, una slide pubblicata spariva dalla home e
    restava senza testo;
  - un evento pubblicato poteva tornare ad avere la fine prima dell'inizio;
  - una versione di prima di questo ticket, senza Accordion, cancellava quello aggiunto dopo;
  - due foto diverse con lo stesso nome non davano nessuna differenza nella pagina delle revisioni.
- **2026-12-27** — Dalla quarta review, che non ha trovato difetti gravi: il ripristino di una versione di prima di questo ticket
  che cambia solo l'Accordion non aveva la sua versione.
- **2026-12-27** — Dalla quinta review, su anteprima e Home, nessun difetto grave:
  - se un amministratore aveva messo in bozza la Home italiana, un redattore poteva programmarla o darle una password, e WPML le
    portava anche sulla Home inglese, ancora pubblicata;
  - in anteprima il titolo restava quello pubblicato nella scheda del browser delle pagine e nei contenuti con password.
- **2026-12-27** — Dalla sesta review, su tutto il lavoro: il tasto della barra diceva sempre «Translate into English», perché
  `forestas_testo()` segue la lingua della pagina, che lì è sempre l'inglese. Ora segue quella del pannello di chi legge, e il
  testo dichiara la sua lingua agli screen reader.
- **2026-12-27** — Dalla prova nel browser come redattore, con i loro test:
  - dopo «Anteprima» e poi «Aggiorna» la pagina delle revisioni confrontava la versione nuova con la copia dell'anteprima: non
    mostrava date, luogo, galleria e testo cambiati, e aggiungeva una falsa differenza nell'Accordion. Ora i dati si confrontano
    sempre con la versione precedente. Titolo, testo e Accordion con la copia dell'anteprima, se è rimasta perché diversa: quella
    identica alla versione appena salvata si cancella;
  - nella versione più vecchia della Home un redattore leggeva lo shortcode della pagina.
- **2026-12-27** — Dal controllo di tutte le schermate di un redattore, comandi senza effetto o che rovinano il sito: sono diventati
  [R27](overview.md#r27), [R28](overview.md#r28), [R29](overview.md#r29), [R30](overview.md#r30), [R31](overview.md#r31),
  [R32](overview.md#r32) e [R33](overview.md#r33). C'erano già prima di questo ticket.
- **2026-12-27** — Dalla settima review: una versione vecchia della Home nominava «Allegati» e «Galleria», che la Home non ha.
- **2026-12-27** — Dall'ottava review, nessun difetto grave:
  - una news solo in una sottocategoria di News usciva dal sito spostando o cancellando quella sottocategoria;
  - l'avviso «ancora collegata al vecchio sito» mancava nelle pagine che si compongono da sole, e negli eventi nominava un campo tolto;
  - una pagina creata da un amministratore con un template senza testo mostrava ancora l'editor ai redattori.
- **2026-12-27** — Dalla nona review, nessun difetto grave: lo stesso avviso nominava «colore» e «testata» anche nelle pagine che non li
  hanno, come la Mappa.
- **2026-12-27** — Dalla decima review, un difetto grave nel blocco dei file in uso ([R34](overview.md#r34)): un documento inserito nel
  testo con «Link a: Pagina dell'allegato» risultava libero, e si poteva cancellare. Lo stesso per un elenco di audio o video. Corretta
  anche la frase per l'icona del sito, che chiedeva al redattore una cosa che non può fare.
- **2026-12-27** — Dalla prova nel browser con gli errori di una persona: sono diventati [R35](overview.md#r35), [R36](overview.md#r36),
  [R37](overview.md#r37) e [R38](overview.md#r38). C'erano già prima di questo ticket. In produzione nessun contenuto online li ha,
  tranne una news con una foto di un altro sito e un «Da sapere» con un link sbagliato: ora la loro pagina lo dice.
- **2026-12-27** — Dall'undicesima review, due difetti gravi del controllo appena aggiunto ([R35](overview.md#r35)):
  - una pagina con genitore Sentieri o Da sapere mandava il salvataggio in errore: la ricerca di un nome libero non finiva mai. Ora
    tiene il suo nome, e un avviso dice che lì sotto non si apre;
  - `www.tiktok.com/@nome` diventava un'email.

  Corretti anche alcuni indirizzi giusti che venivano rifiutati (`#voce`, `?s=…`, email con più destinatari, documenti di altri siti
  WordPress), e gli avvisi che l'elenco aperto in un'altra scheda mostrava al posto della pagina giusta.
- **2026-12-27** — Dalla prova del dev: «Modifica traduzione» nella barra della Home italiana apriva una pagina non trovata, perché WPML
  aggiunge l'indirizzo del pannello a un link che lo ha già. Ora non c'è ([R39](overview.md#r39)). C'era già prima di questo ticket. Aperte
  tutte le voci della barra: era l'unica rotta.
- **2026-12-28** — Con «Tutte le lingue» nella barra i testi del child nel pannello passavano in inglese anche per un utente italiano, perché
  `forestas_testo()` riconosceva solo la lingua scelta con WPML. Ora vale quella del profilo. C'era già prima di questo ticket.
- **2026-12-28** — Dalla seconda prova da redattore nel browser. C'erano già prima di questo ticket, anche in produzione:
  - dove c'è il riquadro «Accordion», i tasti accesi dell'editor («B» su un grassetto) erano bianchi su bianco: il foglio di stile dei tasti
    era caricato prima di quello dell'editor, che lo copriva;
  - la data di una versione era «28 Dic 2026 amlunedìlunedìEurope/Rome 10:09», per un errore nella traduzione italiana di WordPress;
  - «Leave blank to use the default.» e «Add new category» di Impreza erano in inglese;
  - i due difetti di [R40](overview.md#r40) e [R41](overview.md#r41), e la categoria mancante di [R36](overview.md#r36).
- **2026-12-28** — Dalla terza prova da redattore, campo per campo. C'erano già prima di questo ticket: i campi di [R42](overview.md#r42), i link
  rotti da un indirizzo di categoria cambiato ([R43](overview.md#r43)), lo slider rotto da un testo incollato ([R45](overview.md#r45)), e un
  avviso di WPML nella pagina delle categorie con un link che per un redattore apre un'altra pagina: ora non c'è.
- **2026-12-28** — Dopo la PR 52, da una news con la sola categoria «News». C'erano già prima di questo ticket, anche in produzione: la categoria che non
  si vede, una sola su due ([R46](overview.md#r46)), le due «News» nell'elenco ([R47](overview.md#r47)) e i nomi doppi ([R48](overview.md#r48)). La terza prova
  non le aveva trovate: provava le sottocategorie, mai «News» da sola. Ora i test guardano ogni news, evento e «Da sapere» nelle due lingue.
- **2026-12-28** — Dal caso di oc:9235. C'erano già prima di questo ticket, anche in produzione: foto, categorie, tag, date, allegati, collegamenti e
  campi di slide e Home persi in silenzio uscendo senza salvare. Anche il testo, dopo 15 secondi: il salvataggio automatico nel browser segna
  l'editor come pulito e WordPress smette di avvisare ([R49](overview.md#r49)).
- **2026-12-28** — Nato con questo ticket: sotto «Riassunto» c'era scritto che si legge anche nei risultati della ricerca, su news, eventi, «Da sapere» e
  pagine ([R44](overview.md#r44)). La card della ricerca ha solo foto, tipo e titolo: il riassunto fa trovare la pagina ma non si legge. La stessa frase
  c'era già nel riquadro «Accordion», da oc:9197. Era stata scritta leggendo i dati che il child passa alla ricerca, non guardando la card.
- **2026-12-27** — Su un telefono il riquadro «Contenuti della home» era più largo dello schermo. C'era già prima di questo ticket.

## Decisioni

- **2026-12-27** — La pagina delle revisioni, se la versione di confronto non ha i dati, scrive che le differenze non si
  possono mostrare. Senza, sembrerebbe che tutti i dati siano stati aggiunti in quella versione.
- **2026-12-27** — Una traduzione nel cestino conta come assente nel filtro «Traduzione inglese».
- **2026-12-27** — Un redattore che diventa amministratore continua a tradurre: le capacità di un amministratore le decide
  WPML.
- **2026-12-28** — La `Version` del child è 1.24.0, non 1.23.0 come nel piano: le 1.23.x sono uscite con oc:9232, entrato in `develop`
  durante questo lavoro. Dopo oc:9233, che ha preso la 1.24.1, è 1.24.2.

## Verifiche in locale (2026-12-27)

- Test del child: 57 su 58 il 28/12/2026, dopo le correzioni delle review e con `develop` aggiornato. `da-sapere-archive.php`,
  `da-sapere-featured.php`, `list-search.php` e `page-grids.php` vanno lanciati da soli: il primo fallisce se intanto un altro test
  salva una pagina, che rigenera le regole degli indirizzi (oc:9214), gli altri se un altro test pubblica un «Da sapere», un evento o una
  news. Resta rosso `home.php`, che vuole il nome «Cammino» dallo shard: in locale quel dato manca.
  Test della configurazione: 7 su 8. Resta rosso `slide-import.php`, che vuole la copia di Drupal, spenta.
- Filtro contro la produzione, in sola lettura: 91 news senza inglese su 96, 8 eventi su 11, 24 «Da sapere» su 73, 9 pagine da
  aggiornare su 26.
- Regola anti-PHP: `diff` vuoto con il file di produzione; prima 200, dopo 403; caricamento di una foto e installazione di
  un plugin dal pannello riusciti.
- Accessibilità: axe (WCAG 2.2 AA) senza segnalazioni su nota, testo guida, filtro e tasto, a 1440 e 390 px; tastiera, focus
  e zoom al 200% a posto. VoiceOver in Safari legge «Traduci in inglese».

- Prova nel browser con il ruolo Editor: evento (bozza, foto, anteprima, due modifiche, ripristino), traduzione inglese
  consegnata e poi aggiornata da WPML, filtro nelle cinque liste, Home italiana e inglese (modifica e ripristino, anche verso una
  versione nata prima di questo ticket), slide, news incollata da un testo formattato, news pubblicata senza categoria,
  salvataggio di Sentieri, Contatti e Segnalazioni, libreria dei media (griglia, elenco, pagina del file, cancellazione di gruppo). Contenuti di prova cancellati: il database è uguale a prima.

- Prova nel browser facendo apposta errori, come Editor: titolo vuoto (anche dalla modifica rapida e su Contatti), nomi già usati,
  collegamenti e date sbagliati, slide senza foto e con un link rotto, testo incollato da Word e da un sito, tabella larga, galleria con
  un PDF, news vuota e del 2062, doppio clic su «Pubblica», cestino e ripristino, indirizzo cambiato, caricamento di file non ammessi,
  sessione scaduta, due persone sulla stessa news. Accessibilità di avvisi e tabella (axe, WCAG 2.2 AA) senza segnalazioni a 1440, 390 e
  320 px.

- Seconda prova nel browser come Editor, il 28/12/2026: 33 schermate e 262 link del pannello aperti, 17 schermate senza scritte inglesi di
  troppo, tutti gli errori della prima prova rifatti, più: anteprima di una news mai salvata, modulo tolto da Segnalazioni, un testo della
  Home cambiato e rimesso, «Da sapere» senza categoria, traduzione aperta da un redattore e ripresa da un altro, italiano cambiato mentre
  l'inglese è a metà. I difetti trovati sono in «Bug trovati».

- Terza prova nel browser come Editor, il 28/12/2026, un campo per volta su news, eventi, «Da sapere», pagine, slide, categorie, tag e file: ogni
  campo compilato si ritrova sul sito, o ora è nascosto. Eventi: date a metà, fine prima dell'inizio, passato, un giorno solo, versione
  ripristinata, cestino. News: con e senza «In evidenza», programmata e anticipata, con password, tag che non esiste. Pagine: sotto un'altra
  pagina, solo titolo, senza testo. Aperti e salvati senza cambiare niente Home, Contatti, una news, un evento, un «Da sapere» e una slide: sul
  sito escono uguali. L'editor visuale riscrive solo la forma dell'HTML dei testi arrivati da Drupal, come faceva prima. I 19 testi della Home si vedono su UAT in italiano e in inglese; il link agli avvisi solo quando ce ne sono.

- Quarta prova come Editor, il 28/12/2026, su categorie e tag. Per ogni news, evento e «Da sapere» pubblicato, nelle due lingue: i termini scelti si
  vedono tutti, ogni link apre un elenco che contiene il contenuto, ogni numero dei filtri è quello dei risultati. Dal pannello: le prove a mano
  di [R46](overview.md#r46) e [R48](overview.md#r48), un tag che non esiste, un tag scritto due volte e con virgole di troppo.
- Quinta prova come Editor, il 28/12/2026, sulle modifiche non salvate: la prova a mano di [R49](overview.md#r49), poi una news di prova salvata in
  bozza, in anteprima, dal salvataggio automatico, pubblicata e aggiornata. L'avviso resta acceso solo per ciò che nel database non c'è. Un salvataggio
  fermato dai limiti di una slide lo lascia acceso. Le schermate aperte da amministratore, comprese quelle di Impreza, non avvisano da sole.
  Il caso di oc:9235, foto della slide e poi traduzione, è provato in Chrome, in Firefox e in WebKit, il motore di Safari.

## Follow-up

Da controllare su ogni ambiente dopo il deploy, che ricostruisce l'immagine:

- un indirizzo `.php` in `uploads` risponde 403; dal pannello si caricano ancora foto e si aggiornano plugin e lingue. Su dev e UAT la
  regola arriva per la prima volta;
- un redattore che non era fra i traduttori di WPML apre una traduzione e la consegna;
- «Ripristina» su una versione nata prima di questo lavoro cambia il testo e lascia foto, date e allegati;
- dove `DRUPAL_SYNC` è acceso, un giro di `pagine` in prova non ha differenze nuove, e l'avviso «ancora collegata al vecchio sito»
  compare anche nelle pagine che si compongono da sole;
- in produzione la copia della regola anti-PHP fatta a mano sul server non si cancella: serve se si torna all'immagine di prima.

Due contenuti in produzione danno già un avviso a chi li apre: una news con una foto di un altro sito e un «Da sapere» con un link
sbagliato. Li corregge la redazione.

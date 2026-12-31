# Pannello WordPress per i redattori

> Lavoro d'origine: oc:9212. Artefatti in `docs/features/9212-pannello-wordpress-prepararlo-per-laccesso-di-tutti-i-redattori/`.

## Come funziona oggi

- **Tasti dell'editor** (`inc/editor-buttons.php`): mancano «Titolo 1», «Preformattato», «Citazione», «Leggi tutto», riga
  orizzontale e colore del testo; «Incolla come testo» è nella prima riga, dopo il link. Un contenuto che li usa già li
  conserva: si tolgono i tasti, non il testo.
- **Testo guida** (`inc/editor-guide.php`): cinque consigli sotto l'editor di news, eventi e «Da sapere». Non sulle
  traduzioni. Sotto foto e riassunto c'è scritto dove si vedono (`forestas_field_place_help()`). Il riassunto si legge solo sotto il titolo,
  nella testata con l'immagine (`forestas_page_shows_excerpt()`): la card della ricerca lo riceve ma non lo mostra.
- **Nota della revisione** (`inc/revision-notes.php`): casella facoltativa nella colonna laterale di news, eventi, «Da
  sapere», pagine e slide. La nota sta sulla versione di quel salvataggio (`_forestas_revision_note`), mai sul contenuto:
  sito, ricerca, API e traduzione non la vedono. Al massimo 500 caratteri. Sotto la casella ci sono le ultime cinque, tutte le altre
  nella pagina delle revisioni.
- **Versioni complete** (`inc/revision-data.php`): ogni versione conserva anche foto, date, luogo, allegati, galleria,
  collegamenti, colore e testata, campi delle slide e testi della home, in `_forestas_revision_data`. «Ripristina» li
  riporta. Prima della prima modifica si conserva lo stato di partenza.
- **Pagina delle revisioni** (`inc/revision-screen.php`): in cima la nota, poi una riga per ogni dato cambiato. I dati
  si confrontano sempre con la versione precedente. Titolo, testo e Accordion con la copia dell'anteprima, se è rimasta perché
  diversa.
- **Filtro «Traduzione inglese»** (`inc/translation-filter.php`) negli elenchi di news, pagine, eventi, «Da sapere» e slide,
  con il pannello in italiano: con, senza, da aggiornare. Ogni contenuto sta in una sola voce. Non in Media: WPML crea da sé la
  copia inglese di ogni file.
- **«Traduci in inglese»** (`inc/admin-bar-translate.php`) nella barra in alto del sito inglese, al posto di «Modifica»:
  apre la traduzione in WPML. Sulla Home inglese resta «Modifica». Sul sito italiano «Modifica traduzione» di WPML si toglie: compare
  solo sulla Home, e porta a una pagina non trovata. I testi inglesi della Home si aprono dal link nel suo riquadro.
- **Traduttori** (`inc/translators.php`): chi ha il ruolo Editor può tradurre in WPML senza che un amministratore lo imposti.
  Conta solo il ruolo: toglierlo dai traduttori nelle pagine di WPML non ha effetto.
- **Pagine del sito** (`inc/site-pages.php`): la Home e quelle con `_wpf_pagina`, cioè menu, footer, elenchi e moduli. Un redattore
  ne cambia i contenuti ma non le può cestinare, mettere in bozza, private, con password o programmate, né spostare a un altro
  indirizzo. Un modulo tolto dal testo torna in fondo al salvataggio. Le pagine create dalla redazione sono libere.
- **Pagine che si compongono da sole** (`forestas_page_is_automatic()`): la Home e quelle il cui template non mostra il testo
  della pagina, comprese le sette del menu principale. Un redattore non vede l'editor; «Allegati e galleria» non c'è per nessuno. «Colore e testata» mostra solo i campi
  che contano (`forestas_page_look_fields()`).
- **Categorie** (`inc/site-terms.php`): una news pubblicata da un redattore fuori da News riceve News. Non si cancellano News e le
  categorie lette dalle pagine (`_wpf_griglia`, `_wpf_pulsante`).
- **Categorie dei «Da sapere»** (`forestas_da_sapere_categories_box()`): si spuntano da un elenco, e nella modifica rapida non ci sono. Una
  nuova si crea da «Da sapere → Categorie».
- **Categorie e tag che esistono** (`inc/site-terms.php`): un redattore ne cambia il nome, non indirizzo e lingua, e non vede le opzioni di
  Impreza, SEO della categoria compreso. Un indirizzo lo cambia un amministratore, che poi corregge i link: WordPress non porta il vecchio al nuovo.
  Il nome di un altro termine non si può usare (`forestas_term_rename_error()`).
- **Categorie nascoste a un redattore** (`forestas_hidden_category_ids()`): la seconda «News», arrivata da Drupal, e «Senza categoria». Nella scheda e
  nella modifica rapida si nascondono con il CSS, dal valore della casella: gli `id` di quell'elenco cambiano con le versioni di WordPress.
- **Campi senza effetto sul sito** (`inc/editor-boxes.php`): autore, formato, ordine delle pagine, password delle slide, riassunto dove non
  esce. Un redattore non li vede, il valore non cambia. La foto c'è in ogni pagina, anche nella Home: è l'anteprima dei link condivisi.
- **Editor delle slide** (`inc/slide-admin.php`): solo grassetto, corsivo e link. La home toglie il resto (`forestas_home_slide_clean()`), anche
  da una slide scritta altrove.
- **File in uso** (`inc/media-usage.php`): nei dettagli di una foto o di un documento «Usato in» elenca i contenuti che lo usano, bozze
  e programmati compresi. Un redattore non lo può cancellare finché è in uso, un amministratore sì. Si guardano immagine in evidenza,
  galleria, allegati, collegamenti, accordion, testi, foto della Home, foto delle categorie dei «Da sapere» e icona del sito.
- **Errori di chi scrive** (`inc/editor-checks.php`): un valore sbagliato non si salva e un avviso dice quale; il resto si salva. Un
  contenuto nuovo senza titolo, o un evento con date sbagliate, resta in bozza; uno online tiene il titolo o le date di prima. Un
  collegamento che non si apre non si salva (`forestas_clean_link()`), e la galleria accetta solo foto.
- **Cosa i visitatori non vedono** (`forestas_content_problems()`): aprendo un contenuto si legge se ha foto rimaste sul computer o di
  un altro sito, link che non si aprono, niente sotto il titolo, una pubblicazione oltre un anno, o un «Da sapere» senza categoria. Non
  blocca niente.
- **Modifiche non salvate** (`inc/unsaved-changes.php`, `assets/js/unsaved-changes.js`): un avviso solo per tutto il modulo, nell'editor di ogni
  contenuto e di una foto, nella pagina di un tag o di una categoria, in «Footer e social» e in «Quante voci per scheda». Una riga vicino al
  pulsante dice che c'è qualcosa da salvare; sul link della traduzione esce una domanda prima che WPML parta.
- **Nomi già usati dal sito** (`forestas_free_slug()`): una news «Eventi» o una pagina «Avvisi» prende «-2» nell'indirizzo, perché quello
  senza mostra già un'altra pagina.
- **Slide senza foto:** la home la salta (`forestas_home_slide_posts()`), e il pannello dice che manca la foto.
- **Tabelle nei testi** (`forestas_scroll_tables()`): stanno in un riquadro che scorre, anche con la tastiera. Su un telefono una tabella
  incollata non allarga la pagina.
- **Cosa un redattore non vede** (`inc/editor-screen.php`): nel riquadro «Lingua» tutto tranne lingua e traduzioni, «Robots» e
  «Schema.org Type» nei campi SEO, gli avvisi per chi amministra. La Home non ha il riquadro «Lingua»: si traduce aprendo la Home
  dell'altra lingua.
- **Traduzione aperta e non finita:** l'avviso di WPML «Traduzione in corso - attendi prima di modificare» è spento per tutti, con la sua stessa
  opzione «Non mostrare più questo avviso». Un altro redattore può aprire la traduzione e finirla.
- **«Cerca nei contenuti»** (`inc/dashboard-content.php`, oc:9264): in cima alla bacheca. Cerca nel titolo e nel testo di news, eventi, «Da
  sapere», pagine e slide, in italiano e in inglese, bozze, programmati e privati compresi, cestino escluso. Trova chi ha tutte le parole,
  anche dentro gli accordion e nel titolo della slide che si legge sul sito; prima chi le ha nel titolo.
- **«Ultime attività»** (stesso file): nella colonna accanto, al posto di «Attività» di WordPress. «Ultime modifiche» comprende i cestinati e
  dice chi ha salvato e la nota di quel salvataggio, se c'è. «Ultimi pubblicati» mostra prima i programmati.
- **Dieci righe, poi «Mostra altri» fino a 50**, limite controllato anche dal server. Nella ricerca, chi apre una riga e torna indietro,
  anche dalla traduzione di WPML, ritrova parola e righe: stanno nell'indirizzo (`forestas_search`, `forestas_shown`).
- **«Come leggere questi elenchi»** (`forestas_dashboard_help_html()`), sopra le due schede: spiega alla redazione ogni scritta delle righe. Una
  scritta nuova, o un link che cambia, si spiega anche lì.
- **Screen reader nei due riquadri:** titolo e titolo sul sito hanno il `lang` del contenuto, il link del titolo dice cosa apre e gli elenchi hanno
  `role="list"`, senza il quale Safari non li legge come elenchi. Una riga nuova o un testo nuovo segue la stessa regola.
- **Chi vede questi riquadri:** editor e amministratori, come «Statistiche del sito» (`FORESTAS_DASHBOARD_CAPABILITY`). «Attività» è tolto a
  tutti.
- **Chi ha salvato e quando è andato online** (`inc/content-activity.php`): tabella `{prefix}forestas_content_activity`, creata da sola
  alla prima apertura del pannello e scritta a ogni salvataggio dal pannello, e dal cron quando pubblica un programmato. Uno script di
  WP-CLI non scrive niente, e la riga che lascia vecchia non dà più un nome.
- **Regola anti-PHP** (`docker/configs/php/wp-hardening.conf`): sta nell'immagine. Un file PHP finito in `uploads`,
  `languages` o nella radice di `wp-content` risponde 403 e non si esegue; `xmlrpc.php` rimanda alla home.

## Perché così

- **Un solo meta sulla revisione, non `revisions_enabled`:** con quello WordPress, ripristinando una versione che non ha il
  campo, lo cancella dal contenuto. Tutte le versioni salvate prima di oc:9212 non lo hanno. In più l'anteprima legge i
  campi dalla copia automatica, che non li ha: un evento si vedrebbe senza data.
- **Stato prima della modifica:** WordPress conserva lo stato dopo ogni modifica, non quello di prima. Un contenuto importato non ha
  versioni, e alla prima modifica perderebbe il testo di partenza (il 27/12/2026 in produzione erano 194 su 209). Succede anche a una bozza
  dopo un salvataggio automatico.
- **Due salvataggi nel ripristino:** WordPress crea la versione nuova prima che i dati siano tornati. Dopo averli rimessi si
  corregge quella versione e si salva ancora, così WPML copia sull'inglese i dati condivisi.
- **Dati scritti dopo il testo:** la sincronizzazione da Drupal e la traduzione di WPML salvano prima il testo e poi i campi.
  Per questo, finché dura il salvataggio, ogni campo scritto aggiorna la versione appena creata
  (`forestas_revision_in_progress()`). Se la traduzione non cambia il testo, la versione si crea a traduzione finita
  (`forestas_revision_after_translation()`). Un test che simula due salvataggi in una sola richiesta lo azzera fra l'uno e l'altro.
- **Campi vuoti conservati come vuoti:** un campo che manca in una versione è uno aggiunto dopo, e il ripristino non lo tocca.
- **Copia dell'anteprima cancellata dopo «Aggiorna»:** se è identica alla versione appena salvata starebbe fra le due da
  confrontare, e il testo sembrerebbe non cambiato (`forestas_revision_drop_preview_copy()`). Una copia diversa resta: ha testo che
  non c'è altrove.
- **Capacità e coppie di lingue scritte come le scrive WPML:** la sua azione `wpml_edit_translator` c'è solo in alcune
  schermate del pannello.
- **Link chiesto con l'italiano come lingua corrente:** dal sito inglese WPML non dà il link a un redattore. L'id del nodo
  resta `translate`, a cui WPML lega l'avviso «qualcuno sta già traducendo».
- **`delete_post` negato anche sulla Home:** `page_on_front` segue la lingua del pannello, quindi WordPress protegge solo la Home
  di quella lingua.
- **File confrontati per percorso, non per id:** WPML fa una copia di ogni file per lingua, sullo stesso file del disco. Così si
  riconoscono anche i link scritti nei testi e le misure ridotte. Due file caricati come `foto.jpg` e `foto-300x200.jpg` contano come uno:
  al massimo si blocca un file libero, mai il contrario. Solo l'id c'è invece nelle gallerie, negli elenchi di audio e video
  e nei link alla pagina del file (`wp-att-…`).
- **Un evento online non torna in bozza per una data sbagliata:** chi ha in mano il suo indirizzo troverebbe «Pagina non trovata».
- **Avvisi salvati per contenuto, non per utente:** chi ha più schede aperte legge ogni avviso nella pagina giusta. Quelli della modifica
  rapida e in blocco compaiono nell'elenco alla pagina dopo.
- **L'indirizzo libero si cerca nelle regole di WordPress, non in un elenco di nomi:** una rotta nuova del plugin o del child vale da sé.
  Il filtro gira dopo WPML (priorità 200), che ricalcola il nome per lingua e perderebbe il nostro. Una pagina figlia di Sentieri o Da
  sapere non ha nessun indirizzo libero: tiene il suo nome, e il pannello dice di cambiarle il genitore.
- **`us_og_image` non conta come uso:** è l'immagine per i social, che Impreza ricava da sola dalla pagina. Un redattore non saprebbe come
  toglierla.
- **Avviso di traduzione in corso spento perché non protegge niente:** WPML mette «in corso» appena si apre una traduzione, anche senza
  salvarla. L'italiano cambiato intanto si salva, l'inglese consegnato dopo pure, e il contenuto resta «Inglese da aggiornare».
- **Stile dei tasti dell'editor stampato in fondo alla pagina** (`forestas_accordion_load_editor()`): `wp_enqueue_editor()` lo mette nella testata,
  dove l'editor aggiunge dopo il suo e lo copre. I tasti accesi diventano bianchi su bianco.
- **Avviso sui valori, non sugli eventi:** la foto in evidenza cambia senza lanciarne, e chi torna al valore di prima non ha niente da salvare. Per il
  testo vale il segnale dell'editor visuale, che riscrive l'HTML da sé. L'avviso di WordPress non basta neanche per il testo: dopo 15 secondi il
  salvataggio automatico nel browser segna l'editor come pulito.
- **Riquadro «Lingua» nascosto con il CSS, non tolto:** WPML legge i suoi campi a ogni salvataggio. Il CSS elenca cosa resta, non
  cosa sparisce: un comando nuovo di WPML non compare da solo.
- **Chi e quando in una tabella, non nei campi del contenuto** (oc:9264): l'export copia i campi della Home in `config/`, in un repo pubblico, e
  con loro uscirebbe chi l'ha modificata. Lo prova `docker/scripts/config/tests/activity-export.php` con un export vero.
- **`_edit_last` e `post_date` non bastano** (oc:9264): il primo resta al redattore di prima anche quando poi scrive uno script, il secondo in una
  traduzione è la data dell'italiano. Il nome vale solo se la data scritta con lui è ancora quella del contenuto.
- **La ricerca legge tutti i testi, senza un filtro nel database** (oc:9264): cercando nell'HTML «strong» troverebbe ogni grassetto, e non si
  troverebbero una parola con un tag in mezzo né un titolo copiato dal sito, dove WordPress cambia apostrofi, «...» e «10x20». Con 300
  contenuti impiega meno di un decimo di secondo (30/12/2026).

- **Autore nascosto con il CSS, non tolto:** senza il campo `post_author` nel modulo WordPress mette come autore chi salva.

## Da sapere

- **Un campo nuovo nel pannello** va provato fino al sito: se non cambia niente, o solo in certe pagine, si nasconde o si dice dove si vede.
- **Un modulo nuovo nel pannello** ha l'avviso sulle modifiche non salvate se ha la classe `FORESTAS_PANEL_FORM_CLASS` e la sua pagina è in
  `inc/unsaved-changes.php`. Un campo nuovo nell'editor lo ha già; uno script con regole sue si aggiunge con `addPart()`, come gli accordion.
- **Senza avviso** restano «Modifica rapida», il modulo «Aggiungi» di tag e categorie e il profilo dell'utente. La schermata di traduzione di WPML ha il suo.
- **Bozze:** WordPress salva da sé titolo, testo e riassunto delle proprie bozze, e per quelli l'avviso si spegne. Le categorie le salva anche loro, ma
  l'avviso resta: meglio uno in più che una scelta persa.
- **Contenuti di prima di oc:9264:** il nome compare solo se la loro ultima versione ha la data del contenuto e WordPress indica lo stesso
  utente, e non è un amministratore: con quell'utente girano anche gli script. Negli «Ultimi pubblicati» ci sono solo news e «Da
  sapere», perché pagine, eventi e slide hanno la data dell'import.
- **In «Ultime modifiche» la nota sparisce al salvataggio dopo**, se quello non ne ha una: resta nella pagina delle revisioni.
  Il salvataggio automatico di una bozza e «Anteprima» non contano: la nota rimane.
- **In bacheca le date a mezzanotte esatta escono senza ora:** sono quelle importate.
- **Lingua dei testi nel pannello:** `forestas_testo()` segue la lingua scelta nella barra di WPML; con «Tutte le lingue» quella del
  profilo dell'utente.
- **Note e dati stanno sulle versioni**, che non hanno limite: metterne uno (`WP_POST_REVISIONS`) farebbe sparire i più vecchi.
- **L'inglese non ha la nota:** le traduzioni si scrivono nella schermata di WPML, che non ha la casella.
- **Cosa «Ripristina» non cambia:** categorie, tag, indirizzo, stato, data di pubblicazione, SEO e ordine delle slide. Un
  file cancellato dalla libreria non torna.
- **Un contenuto pubblicato resta pubblicabile:** se la versione non ha ciò che l'editor vuole per pubblicare, resta quello di
  adesso (`forestas_revision_untouched_fields()`): titolo e testo di una slide, le due date di un evento.
- **Slide appena create:** WordPress le salva da sé appena scritto il titolo, senza i campi del riquadro. «Mostra nello slider»
  vuoto è quindi una scelta mai fatta, e il ripristino non la tocca.
- **Un template nuovo per le pagine** deve contenere `[forestas_pagina_testo]` o `[us_post_content]` se mostra il testo della
  pagina: senza, la pagina conta come una che si compone da sola e un redattore non vede l'editor.
- **«Anteprima» di un contenuto pubblicato** (`inc/preview.php`): mostra titolo, testo e riassunto appena scritti. Date, allegati,
  galleria e collegamenti restano quelli salvati, perché la copia che WordPress fa per l'anteprima non li ha. Chi legge un
  contenuto dal suo id per mostrarlo usa `forestas_shown_post()`.
- **Contenuti nel cestino e versioni vecchie** non tengono occupato un file: se lo si cancella, ripristinandoli torna tutto tranne quel
  file.
- **Cancellazione di gruppo:** dall'elenco si ferma tutta e dice quali file sono in uso; dalla griglia WordPress cancella solo quelli
  liberi e lascia gli altri.
- **Avvisi dalla sincronizzazione:** una news di Drupal con il nome di una scheda prende «-2», e il giro di `pagine` la segna come non
  allineata. Il 27/12/2026 non ce n'era nessuna.
- **File non più nella libreria:** si salta. Se era l'unica foto di quel campo, resta quella di adesso.
- **Versioni vecchie:** senza dati conservati riportano solo il testo, e l'Accordion se ce l'hanno; la pagina delle revisioni lo dice.
- **Traduzione inglese:** la sua versione conserva solo i campi che traduce. Data, foto e galleria seguono l'italiano.
- **Contenuti ancora collegati a Drupal** (dev e UAT, `DRUPAL_SYNC=on`): la sincronizzazione riscrive ciò che si ripristina.
- Tornando a un'immagine di prima di oc:9212 la regola anti-PHP sparisce: va ricopiata a mano nel container.
- Dopo un aggiornamento di WPML si lanciano `tests/translation-filter.php`, `tests/translators.php`, `tests/editor-screen.php`, `tests/site-terms.php`,
  `tests/admin-bar-translate.php` e `tests/dashboard-content.php`, e si guarda il riquadro «Lingua» con un utente Editor. Il link della traduzione deve avere
  ancora la classe `js-wpml-translate-link`: `unsaved-changes.js` lo riconosce da lì. Se WPML cambia le tabelle il filtro non compare; se non dà il link la barra resta com'era.

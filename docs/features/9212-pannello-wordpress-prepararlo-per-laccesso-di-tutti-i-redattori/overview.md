> Ticket: oc:9212
> Stato: chiusa il 2026-12-28 · approvata il 2026-12-27

# Pannello WordPress: prepararlo per l'accesso di tutti i redattori

## Cosa cambia

Il pannello di WordPress del sito Sardegna Sentieri diventa più sicuro da usare per chi non lo conosce:

- l'editor perde i tasti che non servono o fanno danni, e sotto ha un breve testo guida;
- a ogni salvataggio si può lasciare una nota interna, che il redattore successivo legge appena apre il contenuto;
- «Ripristina» riporta indietro tutto quello che si scrive nella schermata, non solo il testo, e la versione di partenza di ogni
  contenuto si conserva;
- «Anteprima» mostra il testo appena scritto anche su un contenuto già pubblicato;
- gli elenchi si filtrano per traduzione inglese: presente, mancante o da aggiornare;
- sul sito inglese al posto di «Modifica» c'è «Traduci in inglese»;
- ogni redattore può tradurre in inglese da subito, senza doverlo impostare a mano in WPML;
- il codice che costruisce la home non si vede più, quindi non si cancella per errore;
- un redattore non può togliere dal sito le pagine del menu e del footer, i moduli, la categoria News e i file in uso;
- un titolo cancellato, una data o un link sbagliati non arrivano sul sito, e un avviso dice cosa correggere e cosa i visitatori non
  vedono;
- riquadri, comandi e avvisi senza effetto per un redattore non si vedono più;
- categorie e tag scelti in un contenuto si vedono tutti nella sua pagina, e ognuno apre il suo elenco;
- chi esce senza salvare riceve un avviso, qualunque cosa abbia cambiato.

Insieme, una messa in sicurezza interna: la regola di Apache che impedisce di eseguire file PHP nelle cartelle di foto,
lingue e aggiornamenti entra nell'immagine di WordPress, invece di essere copiata a mano in produzione.

## Perché

Nella call di formazione del 21/12/2026 si è deciso di chiudere questi punti prima di aprire il pannello a tutti i redattori:
oggi lo usa quasi solo il referente della redazione, che i rischi li conosce. Ogni punto evita un errore di chi arriva dopo.
A un collaboratore è già successo di scrivere l'inglese nel contenuto sbagliato.

La nota c'era su Drupal («Messaggio di log della revisione») e la redazione la usava: nella copia del database 274 sentieri ne
hanno almeno una, l'ultima del 14/12/2026. Su Drupal però, riaprendo il contenuto, la casella era vuota, e per leggere le note
bisognava andare in «Revisioni».

La regola anti-PHP oggi sparisce ogni volta che il container di produzione viene ricreato, e va rimessa a mano.

## Punto di partenza

- **Editor.** È quello classico. Il child toglie solo «Citazione» (`inc/editor-buttons.php`); «Titolo 1» e «Leggi tutto» erano
  rimasti per scelta. Ogni tasto è stato provato in una news sul sito locale (27/12/2026):

| Tasto | Cosa fa sul sito |
|---|---|
| Leggi tutto | niente nella pagina; le card degli elenchi non mostrano il testo |
| Linea orizzontale | una riga quasi invisibile |
| Colore testo | funziona, ma permette testi illeggibili |
| Preformattato | funziona: riquadro grigio con caratteri a spaziatura fissa |
| tutti gli altri | funzionano |

  In produzione nessun contenuto usa linea, colore o preformattato; «Leggi tutto» è in un «Da sapere», «Titolo 1» in 21
  contenuti.
- **Revisioni.** Sono attive e senza limite per news, pagine, eventi, «Da sapere» e slide. Nessun campo per le note.
  WordPress conserva titolo, testo, riassunto e Accordion; data e luogo degli eventi, foto, allegati, galleria, collegamenti,
  campi delle slide e testi della home no. Conserva inoltre solo lo stato dopo la modifica: in produzione 194 contenuti italiani
  su 209 non hanno nessuna versione, e alla prima modifica il testo di partenza si perde (provato in locale il 27/12/2026).
- **Traduzioni in produzione** (27/12/2026, contenuti pubblicati):

| Tipo | Senza inglese | Totale | Inglese da aggiornare |
|---|---|---|---|
| News | 91 | 96 | 2 |
| Eventi | 8 | 11 | 1 |
| «Da sapere» | 23 | 72 | 0 |
| Pagine | 0 | 26 | 9 |

  Di 83 traduzioni pubblicate, 16 (10 pagine) non hanno in WPML una riga di stato: WPML non sa dire se sono da aggiornare.
  WPML 5.1.0 non ha un filtro per questo negli elenchi: aggiunge solo la colonna con le bandierine.
- **«Modifica» sul sito inglese.** Un contenuto non tradotto si vede in italiano anche sotto `/en/`, e lì «Modifica» apre
  l'originale italiano: chi ci scrive l'inglese cancella l'italiano. Su un contenuto tradotto «Modifica» apre l'inglese
  nell'editor normale; accanto WPML mette già il suo «Edit Translation».
- **Traduttori.** WPML apre le traduzioni solo a chi è impostato come traduttore dall'italiano all'inglese. In produzione lo
  sono tutti e tre i redattori, su UAT uno su tre: un redattore nuovo parte senza, e non può tradurre finché un
  amministratore non lo imposta.
- **Home.** Il contenuto della pagina è lo shortcode `[forestas_home]` dentro il layout di Impreza; i testi si cambiano nel
  riquadro «Contenuti della home» (`inc/home-admin.php`). Il Live Builder di Impreza non è aperto ai redattori.
- **Regola anti-PHP.** In produzione è nel container, copiata a mano; su dev e UAT non c'è.

## Requisiti

- <a id="r1"></a>**R1** — Nell'editor di ogni contenuto, per tutti, amministratore compreso, non ci sono più «Titolo 1» e
  «Preformattato» fra i formati, né «Leggi tutto», «Linea orizzontale» e «Colore testo» fra i tasti. «Leggi tutto» manca anche
  nella scheda «Codice». Gli altri tasti restano.
  - Verifica: [editor-buttons.php](../../../themes/forestas-child/tests/editor-buttons.php) › `niente {$button} nella scheda Visuale`
  - Verifica: [editor-buttons.php](../../../themes/forestas-child/tests/editor-buttons.php) › `niente «Citazione» e «Leggi tutto» nella scheda Codice`
  - Verifica: [editor-buttons.php](../../../themes/forestas-child/tests/editor-buttons.php) › `formati senza «Titolo 1» e «Preformattato»`
- <a id="r2"></a>**R2** — Un contenuto che usa già uno di quei formati non cambia, nemmeno se si apre e si salva di nuovo.
  - Verifica: a mano — sviluppo, 2026-12-28: in locale da redattore, una news con tutti quei formati salvata dalle schede «Visuale» e «Codice»: restano tutti
- <a id="r3"></a>**R3** — «Incolla come testo» è nella prima riga dei tasti, sempre visibile, perché il testo guida lo nomina.
  - Verifica: [editor-buttons.php](../../../themes/forestas-child/tests/editor-buttons.php) › `«Incolla come testo» nella prima riga, dopo il link`
- <a id="r4"></a>**R4** — Sotto l'editor di news, eventi e «Da sapere» c'è questo testo guida:

  > **Come scrivere il testo**
  > - Il titolo c'è già in cima alla pagina: qui parti da «Titolo 2», e usa «Titolo 3» per le parti più piccole.
  > - Se incolli da Word o da un sito, usa «Incolla come testo», così non porti dietro caratteri e colori.
  > - Nei link scrivi dove portano, per esempio «Scarica il regolamento», non «clicca qui».
  > - Domande e risposte vanno nel riquadro «Accordion»; file e foto nel riquadro «Allegati e galleria», qui sotto.
  > - Qui si scrive solo in italiano: l'inglese si aggiunge dalla traduzione di WPML.

  Il nome del riquadro è quello che il contenuto ha davvero: «Allegati, collegamenti e galleria» su news ed eventi.
  Sulle traduzioni inglesi il testo guida non c'è, perché direbbe di scrivere in italiano.
  - Verifica: [editor-guide.php](../../../themes/forestas-child/tests/editor-guide.php) › `cinque voci`
  - Verifica: [editor-guide.php](../../../themes/forestas-child/tests/editor-guide.php) › `traduzione inglese: niente testo guida`
- <a id="r5"></a>**R5** — Nella schermata di modifica di news, pagine, eventi, «Da sapere» e slide c'è la casella «Nota della
  revisione», sempre vuota all'apertura. Quello che ci si scrive resta attaccato alla versione creata da quel salvataggio, con
  data e nome di chi salva. «Anteprima» e il salvataggio automatico non consumano la nota e non la salvano due volte.
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `la nota sta sulla versione`
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `anteprima: niente nota`
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `un salvataggio automatico non ha la nota`
- <a id="r6"></a>**R6** — Sotto la casella si leggono le ultime cinque note del contenuto, dalla più recente, con data e nome, e
  un link a tutte le revisioni.
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `il riquadro mostra le ultime cinque e il link a tutte`
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `ogni nota ha autore e data`
- <a id="r7"></a>**R7** — Nella pagina delle revisioni ogni versione mostra la sua nota.
  - Verifica: [revision-screen.php](../../../themes/forestas-child/tests/revision-screen.php) › `la nota è la prima riga`
- <a id="r8"></a>**R8** — Una nota si salva anche se nel contenuto non è cambiato altro, e ripristinare una versione vecchia non
  cancella né sposta le note.
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `una nota da sola crea una versione`
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `ripristinare non cancella e non aggiunge note`
- <a id="r19"></a>**R19** — Ogni versione conserva anche: immagine in evidenza, data e luogo dell'evento, allegati, galleria,
  collegamenti, «in evidenza», colore e testata delle pagine, campi delle slide, campi della home. «Ripristina» li riporta
  indietro insieme al testo, e cambiarne uno solo basta a creare una versione.
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `cambiare solo la data crea una versione`
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `ripristino: luogo`
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `Home: ogni campo del riquadro`
- <a id="r20"></a>**R20** — La pagina delle revisioni mostra le differenze anche di questi dati, con i nomi che hanno nella
  schermata e valori leggibili (il nome di un file, non il suo numero).
  - Verifica: [revision-screen.php](../../../themes/forestas-child/tests/revision-screen.php) › `data di inizio prima e dopo`
  - Verifica: [revision-screen.php](../../../themes/forestas-child/tests/revision-screen.php) › `galleria: nomi dei file`
- <a id="r21"></a>**R21** — Ripristinare una versione salvata prima di questo rilascio, che quei dati non li ha, li lascia come
  sono adesso: non li svuota mai. La pagina delle revisioni lo dice.
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `versione vecchia: cambia il testo, i dati restano quelli di adesso`
  - Verifica: [revision-screen.php](../../../themes/forestas-child/tests/revision-screen.php) › `versione vecchia: i dati non ci sono, e la riga dice quali`
- <a id="r22"></a>**R22** — Prima della prima modifica di un contenuto si conserva lo stato di partenza, testo e dati, così si può
  sempre tornare a com'era.
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `lo stato di partenza ha testo e dati di prima`
- <a id="r23"></a>**R23** — Ripristinare l'italiano aggiorna anche sull'inglese i dati condivisi fra le lingue (data, luogo, foto,
  allegati, galleria). Ripristinare l'inglese cambia solo i suoi testi. Un file cancellato nel frattempo dalla libreria media
  si salta.
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `la data cambia anche sull\'inglese`
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `la data non cambia`
  - Verifica: [revision-data.php](../../../themes/forestas-child/tests/revision-data.php) › `foto cancellata: tornano le altre`
- <a id="r9"></a>**R9** — Una nota non compare mai sul sito, nella ricerca o nelle API pubbliche. La nota scritta
  sull'italiano non finisce sulla traduzione salvata nello stesso invio.
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `la nota non esce: `
  - Verifica: [revision-notes.php](../../../themes/forestas-child/tests/revision-notes.php) › `la nota non sta sul contenuto`
- <a id="r10"></a>**R10** — Negli elenchi di news, pagine, eventi, «Da sapere» e slide, con il pannello in italiano, c'è il filtro «Traduzione inglese» con tre
  voci. Ogni contenuto sta in una sola voce:
  - «Senza inglese»: la traduzione non c'è, oppure è iniziata ma non è online mentre l'italiano lo è;
  - «Inglese da aggiornare»: la traduzione è online, ma l'italiano è cambiato dopo oppure qualcuno ha iniziato ad aggiornarla e
    non ha finito;
  - «Con inglese»: tutte le altre, comprese quelle di cui WPML non ha lo stato.
  - Verifica: [translation-filter.php](../../../themes/forestas-child/tests/translation-filter.php) › `controllo di «{$other}»`
  - Verifica: [translation-filter.php](../../../themes/forestas-child/tests/translation-filter.php) › `la tendina c\'è anche sulle slide, non sui media`
- <a id="r11"></a>**R11** — L'elenco filtrato dice quanti contenuti ci sono, e il filtro si combina con quelli che ci sono già
  (data, categoria, ricerca, stato) e resta passando da una pagina all'altra dell'elenco.
  - Verifica: [translation-filter.php](../../../themes/forestas-child/tests/translation-filter.php) › `con la ricerca: intersezione`
  - Verifica: [translation-filter.php](../../../themes/forestas-child/tests/translation-filter.php) › `con la categoria: intersezione`
  - Verifica: a mano — sviluppo, 2026-12-28: in locale da redattore, il filtro resta passando alla seconda pagina dell'elenco
- <a id="r12"></a>**R12** — Sul sito inglese la barra in alto non ha «Modifica» sui contenuti, per tutti, amministratore
  compreso. Al suo posto c'è un solo tasto, «Traduci in inglese», che apre la traduzione di quel contenuto in WPML, sia da
  iniziare sia già fatta. Chi in WPML non può tradurre non vede nessuno dei due; i redattori possono sempre ([R18](#r18)).
  Il tasto si vede anche da telefono. Dopo il clic il pannello resta in italiano. Se un aggiornamento
  di WPML togliesse quel collegamento, la barra tornerebbe com'è oggi.
  - Verifica: [admin-bar-translate.php](../../../themes/forestas-child/tests/admin-bar-translate.php) › `niente «Modifica»`
  - Verifica: [admin-bar-translate.php](../../../themes/forestas-child/tests/admin-bar-translate.php) › `chi non può tradurre: nessuno dei due`
  - Verifica: [admin-bar-translate.php](../../../themes/forestas-child/tests/admin-bar-translate.php) › `porta al pannello in italiano`
- <a id="r13"></a>**R13** — Sulla Home inglese resta «Modifica», senza «Traduci in inglese», perché i suoi testi si cambiano lì.
  - Verifica: [admin-bar-translate.php](../../../themes/forestas-child/tests/admin-bar-translate.php) › `Home inglese: resta «Modifica»`
- <a id="r18"></a>**R18** — Ogni utente con il ruolo Editor può tradurre in WPML, con le stesse impostazioni dei redattori
  che oggi in produzione possono già farlo e senza che un amministratore intervenga: chi c'è già, chi si aggiunge e chi
  riceve il ruolo più avanti. Chi passa a un altro ruolo non può più. Conta solo il ruolo: togliere un redattore dai
  traduttori nelle pagine di WPML non ha effetto.
  - Verifica: [translators.php](../../../themes/forestas-child/tests/translators.php) › `redattore nuovo: può tradurre già in questa pagina`
  - Verifica: [translators.php](../../../themes/forestas-child/tests/translators.php) › `redattore che diventa autore: non può più`
  - Verifica: [translators.php](../../../themes/forestas-child/tests/translators.php) › `coppie di lingue`
- <a id="r14"></a>**R14** — Un redattore che apre la Home, italiana o inglese, non vede l'editor con lo shortcode. Al suo posto
  legge: «I testi della home si cambiano nel riquadro qui sotto». Salvando, guardando l'anteprima o ripristinando
  una versione, lo shortcode resta al suo posto. Un redattore non può cestinare nessuna delle due Home. L'amministratore vede
  l'editor come prima.
  - Verifica: [home-editor.php](../../../themes/forestas-child/tests/home-editor.php) › `redattore: niente editor, c'è la frase`
  - Verifica: [home-editor.php](../../../themes/forestas-child/tests/home-editor.php) › `redattore, ripristino: lo shortcode resta`
  - Verifica: [home-editor.php](../../../themes/forestas-child/tests/home-editor.php) › `un redattore non la cestina`
- <a id="r15"></a>**R15** — L'immagine di WordPress contiene la regola anti-PHP usata in produzione. Un indirizzo `.php` in
  `wp-content/uploads`, in `wp-content/languages` e nella radice di `wp-content` risponde 403 su ogni ambiente, anche dopo
  aver ricreato il container.
  - Verifica: [wp-hardening.php](../../../docker/scripts/config/tests/wp-hardening.php) › `403, non {$status}`
- <a id="r16"></a>**R16** — Con la regola attiva il pannello carica ancora le foto e aggiorna plugin e lingue.
  - Verifica: a mano — sviluppo, 2026-12-27: in locale con la regola attiva, caricamento di una foto e installazione di un plugin dal pannello
- <a id="r17"></a>**R17** — I testi nuovi sono in italiano e in inglese, secondo la lingua del pannello. Casella, elenco delle
  note, filtro e tasto della barra rispettano le WCAG 2.2 AA e si usano da tastiera.
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `pannello, «Tutte le lingue»: testi nella lingua del profilo`
  - Verifica: a mano — sviluppo, 2026-12-27: in locale, axe WCAG 2.2 AA senza segnalazioni a 1440 e 390px, tastiera, focus e zoom al 200%; VoiceOver in Safari legge «Traduci in inglese»
- <a id="r24"></a>**R24** — «Anteprima» su una news, un evento, un «Da sapere» o una pagina già pubblicati mostra titolo, testo e riassunto appena scritti.
  Un visitatore non li vede mai: la pagina resta quella pubblicata, e l'indirizzo dell'anteprima gli dà un errore. Date,
  allegati, galleria e collegamenti cambiati e non ancora salvati non si vedono in anteprima.
  - Verifica: [preview.php](../../../themes/forestas-child/tests/preview.php) › `anteprima: il testo appena scritto`
  - Verifica: [preview.php](../../../themes/forestas-child/tests/preview.php) › `niente di non pubblicato`
- <a id="r25"></a>**R25** — Un redattore non può togliere dal sito la Home, italiana o inglese: né in bozza, né in attesa, né privata, né con password,
  né programmata. Quei comandi nel riquadro «Pubblica» non si vedono. Un amministratore può come prima. Se un amministratore
  l'ha tolta, un redattore può ripubblicarla.
  - Verifica: [home-editor.php](../../../themes/forestas-child/tests/home-editor.php) › `i comandi per nasconderla non si vedono`
  - Verifica: [home-editor.php](../../../themes/forestas-child/tests/home-editor.php) › `Home in bozza, redattore: la ripubblica`
- <a id="r26"></a>**R26** — La Home, italiana e inglese, non ha il riquadro «Allegati e galleria», per nessun utente. Nelle altre pagine resta.
  - Verifica: [page-box.php](../../../themes/forestas-child/tests/page-box.php) › `niente «Allegati e galleria» e «Colore e testata»`
  - Verifica: [page-box.php](../../../themes/forestas-child/tests/page-box.php) › `le altre pagine: «Allegati e galleria» resta`
- <a id="r27"></a>**R27** — La Home si traduce solo aprendo la Home dell'altra lingua. Un redattore lì non vede il riquadro «Lingua» né l'avviso di traduzione
  in corso, e la matita nell'elenco apre la Home inglese.
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `Home, redattore: niente riquadro «Lingua»`
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `solo la Home si traduce fuori da WPML`
- <a id="r28"></a>**R28** — Un redattore non può cestinare le pagine del menu, del footer e degli elenchi, metterle in bozza, private, con password o
  programmate, né cambiarne indirizzo e pagina madre. Ne cambia i contenuti. Le pagine che crea la redazione restano libere, e per
  un amministratore non cambia niente.
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `redattore: cestino`
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `redattore: non diventa «{$what}»`
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `pagina nuova, redattore: stato, indirizzo e madre liberi`
- <a id="r29"></a>**R29** — Nelle pagine che si compongono da sole non c'è «Allegati e galleria», e un redattore non vede l'editor: una frase dice cosa si
  cambia lì. Sono così le sette del menu principale, in italiano e in inglese; il riassunto resta dove si legge sotto il titolo, quindi non in
  News e in Mappa interattiva. «Colore e testata» mostra solo i campi che cambiano davvero quella pagina. Gli eventi non hanno «In evidenza».
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `redattore: senza editor il testo parte lo stesso`
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `amministratore: schermata, senza allegati che non si vedrebbero`
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `redattore: niente testo, allegati, galleria e accordion`
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `il riassunto si legge solo con la testata con immagine`
  - Verifica: a mano — sviluppo, 2026-12-28: in locale, come Editor, aperte le sette pagine nelle due lingue: niente testo, allegati e galleria; in News il riassunto compare scegliendo «Con immagine»
- <a id="r30"></a>**R30** — In una pagina con un modulo un redattore cambia il testo e può spostare il modulo. Se lo toglie o lo rovina, al salvataggio torna in
  fondo al testo. Una frase sopra l'editor lo dice.
  - Verifica: [site-pages.php](../../../themes/forestas-child/tests/site-pages.php) › `modulo {$what}, redattore: `
- <a id="r31"></a>**R31** — Nel riquadro «Lingua» un redattore vede la lingua del contenuto e il collegamento alla traduzione, nient'altro.
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `altra pagina, redattore: del riquadro restano lingua e traduzioni`
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `redattore: la lingua si legge, non si sceglie`
- <a id="r32"></a>**R32** — Una news pubblicata da un redattore senza la categoria News la riceve da sola; le altre categorie restano. Un
  redattore non può cancellare le categorie usate dalle pagine del sito, né cambiare indirizzo e posizione di News.
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `news pubblicata fuori da News: ci torna, e tiene l\'altra categoria`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `un redattore non la cancella`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `News, redattore: indirizzo e posto restano`
- <a id="r33"></a>**R33** — Un redattore non vede gli avvisi per gli amministratori. In «Meta tags SEO» ha titolo e descrizione, non «Robots» e «Schema.org
  Type».
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `redattore: niente avvisi per chi amministra`
  - Verifica: [editor-screen.php](../../../themes/forestas-child/tests/editor-screen.php) › `redattore: dei campi SEO restano titolo e descrizione`
- <a id="r34"></a>**R34** — Nei dettagli di una foto o di un documento c'è «Usato in», con i link a ciò che lo usa. Un redattore non può cancellare un file in
  uso: prima lo toglie da lì. Un amministratore può.
  - Verifica: [media-usage.php](../../../themes/forestas-child/tests/media-usage.php) › `redattore: un file usato non si cancella, nemmeno dalla copia inglese`
  - Verifica: [media-usage.php](../../../themes/forestas-child/tests/media-usage.php) › `redattore: dove è usato, con il link, e cosa fare`
- <a id="r35"></a>**R35** — Un valore sbagliato non arriva sul sito, e chi scrive legge quale e perché; il resto si salva:
  - senza titolo un contenuto nuovo resta in bozza, uno online tiene il titolo di prima;
  - un evento nuovo con date mancanti o sbagliate resta in bozza, uno online tiene le date di prima;
  - un collegamento o il link di una slide che non si apre non si salva; `www.esempio.it` e un'email si completano da soli;
  - un nome già usato da una pagina del sito («Eventi», «FAQ», «Avvisi») prende un indirizzo con «-2»;
  - nella galleria entrano solo foto.
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `news online: il titolo cancellato torna quello di prima`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `evento online con una data sbagliata: avviso, e il resto si salva`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `slide: con un indirizzo sbagliato resta quello di prima, con un avviso`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `indirizzo che si apre: `
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `galleria: un documento non entra, negli allegati sì`
- <a id="r36"></a>**R36** — Aprendo un contenuto salvato, un avviso segnala: foto del testo rimaste sul computer o prese da un altro sito, link che non si
  aprono (anche negli accordion), contenuto online senza niente sotto il titolo, pubblicazione programmata oltre un anno, pagina messa
  sotto un'altra dove non si apre, come Sentieri, «Da sapere» online senza categoria. L'avviso sparisce quando il problema non c'è più. Un evento pubblicato con una data già passata lo dice una volta.
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `foto rimasta sul computer`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `link che non si apre: {$href}`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `online senza testo`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `programmata fra molti anni`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `pagina sotto {$parent}: avviso`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `evento pubblicato con una data passata: online, con un avviso`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `«Da sapere» senza categoria: avviso`
- <a id="r37"></a>**R37** — La home salta una slide senza foto. La sua pagina e la colonna «Posizione nella home» dicono «manca la foto».
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `slide senza foto: non si vede nella home, con un avviso`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `elenco delle slide: dice che manca la foto`
- <a id="r38"></a>**R38** — Su un telefono una tabella larga scorre nel suo riquadro, anche con la tastiera, e un titolo lungo va a capo nella pagina e nelle card.
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `tabella: {$table}`
  - Verifica: a mano — sviluppo, 2026-12-27: in locale a 390 e 320px, la tabella scorre anche con la tastiera e il titolo va a capo nella pagina e nella card
- <a id="r39"></a>**R39** — Sul sito italiano la barra in alto ha solo «Modifica». Nell'editor della Home il link ai testi inglesi si chiama «Modifica traduzione
  della Home in inglese».
  - Verifica: [admin-bar-translate.php](../../../themes/forestas-child/tests/admin-bar-translate.php) › `Home italiana: solo «Modifica»`
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `il link alla Home inglese dice cosa fa`
- <a id="r40"></a>**R40** — La categoria di un «Da sapere» si spunta da un elenco. Scriverla a mano non si può, nemmeno nella modifica rapida: una nuova si
  crea solo da «Da sapere → Categorie».
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `categoria «Da sapere»: caselle da spuntare, nessun campo di testo`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `categoria «Da sapere»: non si scrive nella modifica rapida`
  - Verifica: [editor-checks.php](../../../themes/forestas-child/tests/editor-checks.php) › `categoria «Da sapere»: un nome sbagliato non ne crea una nuova`
- <a id="r41"></a>**R41** — Una traduzione aperta e non finita non ferma chi modifica l'italiano: l'avviso «Traduzione in corso - attendi prima di
  modificare» non esce.
  - Verifica: [accordion-wpml.php](../../../themes/forestas-child/tests/accordion-wpml.php) › `traduzione aperta: niente avviso di attendere sull\'italiano`
- <a id="r42"></a>**R42** — Un campo che i visitatori non vedono da nessuna parte un redattore non ce l'ha: autore e formato, «Ordinamento» delle pagine,
  password delle slide, «Priorità di traduzione», descrizione di categorie e tag, genitore di News, riassunto di una pagina che non lo mostra.
  Restano le categorie dei file, che servono a ordinare la libreria, e la foto di ogni pagina, che è quella dei link condivisi.
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `riassunto dove si vede, foto sempre (`
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `niente autore e formato in «Modifica rapida» e di massa`
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `password nascosta solo nelle slide`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `categorie e tag: descrizione nascosta`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `News: «Categoria genitore» nascosta, è bloccata`
- <a id="r43"></a>**R43** — Di una categoria o di un tag che esiste un redattore cambia il nome, non l'indirizzo né la lingua, e non vede le opzioni di
  Impreza: header, template, footer e SEO della categoria.
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `{$taxonomy}, redattore: l'indirizzo resta`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `redattore: le opzioni di Impreza non si salvano`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `redattore: lingua e originale di una categoria si leggono e basta`
- <a id="r44"></a>**R44** — Sotto «Immagine in evidenza» e «Riassunto» c'è scritto dove si vedono sul sito. In una pagina la frase segue la testata
  scelta.
  - Verifica: [editor-guide.php](../../../themes/forestas-child/tests/editor-guide.php) › `{$type}: dove si vede la foto`
  - Verifica: [editor-guide.php](../../../themes/forestas-child/tests/editor-guide.php) › `{$type}: dove si legge il riassunto`
  - Verifica: [editor-guide.php](../../../themes/forestas-child/tests/editor-guide.php) › `due righe: vale quella della testata scelta`
- <a id="r45"></a>**R45** — L'editor di una slide ha solo grassetto, corsivo e link, quello che la home mostra. Di un testo incollato con titoli, elenchi o
  foto restano le parole.
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `editor della slide: `
  - Verifica: [slide-admin.php](../../../themes/forestas-child/tests/slide-admin.php) › `home: di un testo incollato restano parole, grassetto, corsivo e link: `
  - Verifica: a mano — sviluppo, 2026-12-28: in locale, come Editor, un titolo, un elenco e una foto incollati in una slide; nella home esce il testo, con le parole separate
- <a id="r46"></a>**R46** — Le categorie spuntate in una news si vedono tutte nella sua pagina e portano al loro elenco. «News» da sola è una
  categoria come le altre; accanto a una più precisa non si ripete. Il filtro «Categoria» conta e mostra le stesse news, in italiano e in inglese.
  - Verifica: [term-links.php](../../../themes/forestas-child/tests/term-links.php) › `solo «News»: si vede e porta alle sue news`
  - Verifica: [term-links.php](../../../themes/forestas-child/tests/term-links.php) › `due categorie: si vedono tutte e due`
  - Verifica: [term-links.php](../../../themes/forestas-child/tests/term-links.php) › `inglese, solo «News»: si vede`
  - Verifica: [page-grids.php](../../../themes/forestas-child/tests/page-grids.php) › `filtro «Categoria»: ogni news sta in almeno una voce`
  - Verifica: a mano — sviluppo, 2026-12-28: in locale, come Editor, news pubblicate con «News» sola, senza scelta, con due categorie e due tag, dalla schermata, dalla modifica rapida e da quella di gruppo; categorie e tag escono tutti e ogni link apre un elenco che contiene la news
- <a id="r47"></a>**R47** — Un redattore vede una sola «News», e non «Senza categoria», dove sceglie una categoria: scheda, modifica rapida e di gruppo, tendine,
  pagina «Categorie». Una categoria tradotta da WPML resta nel suo gruppo.
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `redattore: nell\'elenco delle categorie una sola «News» e niente «Senza categoria» (`
  - Verifica: [site-terms.php](../../../themes/forestas-child/tests/site-terms.php) › `redattore: nelle tendine una sola «News»`
  - Verifica: [term-names-admin.php](../../../themes/forestas-child/tests/term-names-admin.php) › `categoria tradotta da WPML: sotto «News» inglese`
- <a id="r48"></a>**R48** — Un tag o una categoria non si può rinominare con il nome di un altro: il salvataggio si ferma e dice quale nome c'è già.
  - Verifica: [term-names-admin.php](../../../themes/forestas-child/tests/term-names-admin.php) › `rinominare come un altro tag: errore`
  - Verifica: a mano — sviluppo, 2026-12-28: in locale, come Editor, un tag rinominato «Grifone», che c'è già, dalla sua pagina e dalla modifica rapida; il messaggio esce in tutte e due e il nome resta quello di prima
- <a id="r49"></a>**R49** — Chi esce da una schermata del pannello con modifiche non salvate riceve un avviso, qualunque campo abbia cambiato: testo, foto,
  categorie, tag, date, allegati, campi di slide e Home, «Footer e social», «Quante voci per scheda». Una riga vicino al pulsante dice che c'è qualcosa
  da salvare. Aprendo la traduzione dal riquadro «Lingua» una domanda lo dice prima. Chi non ha cambiato niente, o ha salvato, non vede avvisi.
  - Verifica: [unsaved-changes.test.cjs](../../../themes/forestas-child/tests/js/unsaved-changes.test.cjs) › `un valore cambiato si vede, e tornando a quello di prima non più`
  - Verifica: [unsaved-changes.test.cjs](../../../themes/forestas-child/tests/js/unsaved-changes.test.cjs) › `i campi che WordPress aggiorna da solo e i pulsanti non contano`
  - Verifica: [unsaved-changes.php](../../../themes/forestas-child/tests/unsaved-changes.php) › `avviso assente in `
  - Verifica: a mano — sviluppo, 2026-12-28: in locale, come Editor, 27 campi cambiati uno per volta e usciti senza salvare: avviso ogni volta. Foto di una slide cambiata e clic sulla traduzione: esce la domanda, e restando la foto è ancora lì. Nessun avviso in 21 schermate aperte senza toccare niente, né salvando

## Rischi

Quelli rimasti aperti stanno dove servono:

- **La regola anti-PHP arriva su dev e UAT per la prima volta**, e tornando all'immagine di prima sparisce: «Follow-up» di
  [notes.md](notes.md#follow-up) e pagina di conoscenza [9212](../../knowledge/9212-pannello-wordpress-per-i-redattori.md).
- **WPML è un plugin commerciale fuori da git**, e un aggiornamento può cambiare le tabelle e le funzioni usate da filtro, barra e
  riquadro «Lingua»: nella stessa pagina, con i test da lanciare dopo un aggiornamento.
- **Note e dati seguono le versioni**, e l'inglese non ha la nota: nella stessa pagina, «Da sapere».

## Out of scope

- Correggere i 21 contenuti che usano già «Titolo 1».
- Portare in WordPress le note di Drupal: su news, pagine e «Da sapere» quelle scritte a mano sono 8.
- I testi inglesi della home, il disegno dei titoli, la traduzione automatica di WPML: sono altri punti della stessa call.
- Le note sui contenuti del catasto, che ci sono già in Nova.
- Nelle versioni non entrano categorie, tag, indirizzo della pagina, stato, data di pubblicazione e SEO: «Ripristina» non li
  tocca, e la pagina delle revisioni lo dice.
- Le foto cancellate dalla libreria media, che nessuna versione può riportare indietro.

## Moduli toccati

Solo in `wp-forestas`; niente in `wp-package`. In `forestas` cambia il puntatore del submodule.

- `themes/forestas-child/inc/`, file nuovi: `editor-guide.php`, `revision-data.php`, `revision-notes.php`, `revision-screen.php`,
  `preview.php`, `translation-filter.php`, `translators.php`, `admin-bar-translate.php`, `site-pages.php`, `site-terms.php`,
  `media-usage.php`, `editor-checks.php`, `editor-screen.php`, `unsaved-changes.php`
- `themes/forestas-child/inc/`, file cambiati: `editor-buttons.php`, `home.php`, `home-admin.php`, `accordion.php`, `accordion-admin.php`,
  `da-sapere.php`, `editor-boxes.php`, `news.php`, `footer-admin.php`, `tab-counts-admin.php`, `page-template.php`, `pagine-statiche.php`, `pagine-statiche-admin.php`, `slide-admin.php`, `slide-order.php`
- `themes/forestas-child/assets/js/`: `unsaved-changes.js` (nuovo), `accordion-admin.js`
- `themes/forestas-child/functions.php`, `style.css`, `wpml-config.xml` e `tests/`
- `docker/configs/php/Dockerfile`, `docker/configs/php/wp-hardening.conf` (nuovo) e il suo test in `docker/scripts/config/tests/`
- `docs/knowledge/9212-pannello-wordpress-per-i-redattori.md` (nuova), rimandi nelle pagine 8759, 8760 e 9005, `CLAUDE.md` e
  `README.md`

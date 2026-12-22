> Ticket: oc:9213
> Stato: chiusa il 2026-12-22 · approvata il 2026-12-22

# Home e footer: gestirli dal pannello di WordPress

## Cosa cambia

La redazione cambia da sola, dal pannello di WordPress, tre cose che prima passavano da Webmapp o non erano chiare:

- i link dei loghi del footer e gli indirizzi dei social, in una pagina nuova del pannello, «Footer e social»;
- le tre immagini della home (Mappa interattiva, Catasto per attività, Catalogo di itinerari e cammini), con un campo che
  mostra subito l'anteprima e dice la misura minima;
- i testi inglesi della home: il riquadro della Home italiana dice dove si cambiano.

Nello stesso lavoro i social diventano sei e uguali in tutto il sito: X compare anche nel footer, e la sua icona è il
logo di X al posto dell'uccellino di Twitter. Le sei icone hanno un solo stile, quello di Facebook: un cerchio arancione
pieno con il simbolo bianco.

## Perché

Nella call di formazione del 21/12/2026 il referente della redazione ha chiesto di poter cambiare link e immagini senza
passare da Webmapp: il link di WhatsApp apre ancora la chat con un numero, mentre l'ente ha un canale per gli avvisi; i
loghi non sono cliccabili; il testo guida dell'immagine della Mappa interattiva non si capisce e nessuno dice la misura
minima. Sono modifiche rare, circa una volta l'anno: serve una pagina semplice, non un sistema completo.

## Punto di partenza

- **Loghi:** sette immagini scritte nello shortcode `[forestas_loghi_footer]` (`themes/forestas-child/functions.php`), con
  i file in `assets/img/loghi-footer/`, senza link.
- **Social:** gli indirizzi sono ripetuti in quattro blocchi di Impreza, header e footer in italiano e in inglese
  (`config/post.json`), che l'apply della configurazione riscrive. L'header ne ha sei (Facebook, Instagram, X, Telegram,
  WhatsApp, YouTube); il footer cinque, senza X e in un altro ordine. Il menu mobile li legge dall'header
  (`forestas_pannello_social()`). Tutti passano dal template `templates/elements/socials` di Impreza, che ha il filtro
  `us_template_vars:templates/elements/socials`, chiamato però solo per l'header ([notes.md](notes.md), Task 1).
- **Icona di X:** Impreza stampa il logo X; una regola di `style.css` lo copre con l'uccellino di Twitter, come sul sito
  precedente.
- **Stile delle icone:** Facebook e Telegram sono cerchi arancioni pieni, Instagram e WhatsApp sono solo contorno, YouTube è
  un rettangolo pieno: sono i disegni di Font Awesome, così come arrivano.
- **Immagini della home:** in `inc/home-admin.php` il campo è un numero, l'id dell'allegato; l'anteprima cambia solo dopo
  il salvataggio. Un campo vuoto mostra già l'immagine del tema.
- **Misure nel browser** (finestre da 320 a 2560px): la Mappa interattiva arriva a 1294 × 432px, la testata del Catasto per
  attività a 1294 × 256px su desktop e a 288 × 356px a 320px di larghezza. Quella del Catalogo ha lo stesso CSS, ma in
  locale non compare e non è stata misurata.
- **Già fatto in oc:9201:** ordine delle slide dall'elenco, anche da tastiera, e misura minima della foto delle slide.

## Requisiti

- <a id="r1"></a>**R1** — Nel pannello c'è la pagina «Footer e social», aperta ad amministratori ed editor. Un solo «Salva»
  vale per il sito italiano e per quello inglese.
  - Verifica: [footer-admin.php](../../../themes/forestas-child/tests/footer-admin.php) › `un editor apre la pagina`
  - Verifica: [footer-admin.php](../../../themes/forestas-child/tests/footer-admin.php) › `un autore non salva`
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `stessi social e stesso ordine`
- <a id="r2"></a>**R2** — La pagina elenca i sette loghi del footer, ognuno con immagine, nome e un campo per il link.
  Immagini, nomi e ordine dei loghi non si cambiano da qui. Al rilascio i campi sono vuoti.
  - Verifica: [footer-admin.php](../../../themes/forestas-child/tests/footer-admin.php) › `sette loghi e sei social`
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `sette loghi, nessun link al rilascio`
- <a id="r3"></a>**R3** — Un logo con il link apre il sito in una nuova scheda; lo screen reader legge il nome del logo e
  l'avviso della nuova scheda, e il focus da tastiera si vede. Un logo senza link resta un'immagine, come prima.
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `nome del logo e avviso nel link`
  - Verifica: a mano — agente, 2026-12-22: VoiceOver legge il logo del CAI come link, con
    l'avviso della nuova finestra, e un logo senza link come immagine (notes.md, «Decisioni»)
- <a id="r4"></a>**R4** — La pagina ha un campo per ognuno dei sei social (Facebook, Instagram, X, Telegram, WhatsApp,
  YouTube), già compilato con l'indirizzo in uso. Header, footer e menu mobile, in italiano e in inglese, mostrano gli
  stessi social, con gli stessi indirizzi e nello stesso ordine, quello dell'header.
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `stessi social e stesso ordine`
  - Verifica: [footer-admin.php](../../../themes/forestas-child/tests/footer-admin.php) › `social compilati con l\'indirizzo in uso, nessun avviso`
- <a id="r5"></a>**R5** — Un campo social svuotato toglie l'icona da tutti quei punti. Senza nessun social sparisce
  anche la scritta «Seguici su».
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `indirizzo cambiato e icona svuotata`
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `senza social la classe che nasconde «Seguici su»`
- <a id="r6"></a>**R6** — Si salvano solo indirizzi `http` o `https`; a un indirizzo scritto senza, come
  `www.facebook.com/…`, si aggiunge `https://`. Con un indirizzo non valido la pagina dice quale campo correggere, il sito
  tiene il valore di prima e gli altri campi si salvano.
  - Verifica: [footer-admin.php](../../../themes/forestas-child/tests/footer-admin.php) › `errore legato al campo, con il testo scritto`
  - Verifica: a mano — agente, 2026-12-22: nel pannello un indirizzo non valido è segnalato sul
    campo e gli altri si salvano (notes.md, «Decisioni»)
- <a id="r7"></a>**R7** — Link dei loghi e social cambiati dal pannello restano dopo l'apply della configurazione. Un social
  mai cambiato dal pannello continua a seguire la configurazione, anche dopo che si è salvata la pagina per altro.
  - Verifica: a mano — agente, 2026-12-22: dopo un `applica --conferma` con un altro indirizzo negli
    header il sito tiene quello del pannello; tolto quello, segue la configurazione (notes.md, «Decisioni»)
- <a id="r8"></a>**R8** — I tre campi immagine della home mostrano l'anteprima, che cambia appena si sceglie la foto, con i
  pulsanti «Scegli immagine» e «Togli immagine», usabili da tastiera. L'id dell'allegato non si vede.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `foto scelta: la sua anteprima e «Togli immagine»`
  - Verifica: a mano — agente, 2026-12-22: scelta e rimozione da tastiera nel pannello,
    prima delle correzioni della prima review (notes.md, «Decisioni»)
- <a id="r9"></a>**R9** — Tolta l'immagine, l'anteprima mostra subito quella predefinita, indicata come tale, e al
  salvataggio la home torna a quella.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `tolta la foto, la home torna a quella predefinita`
- <a id="r10"></a>**R10** — Il testo guida di ogni campo dice, in parole semplici, dove si vede la foto e la misura minima:
  1300 × 450 pixel per la Mappa interattiva, 1300 × 400 per le due testate. Dice anche che una
  foto larga il doppio è più nitida sugli schermi ad alta densità. È un'indicazione: una foto più piccola si salva.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `misura minima nel testo guida`
- <a id="r11"></a>**R11** — Il riquadro «Contenuti della home» della Home italiana dice che i testi inglesi si cambiano nella
  Home inglese, con il link per aprirla.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `la Home italiana rimanda alla Home inglese`
- <a id="r12"></a>**R12** — L'icona di X è il logo di X, in header, footer e menu mobile.
  - Verifica: [footer.php](../../../themes/forestas-child/tests/footer.php) › `uccellino di Twitter tolto dal CSS`
  - Verifica: a mano — agente, 2026-12-22: logo di X in header, footer e menu mobile (notes.md, «Decisioni»)
- <a id="r13"></a>**R13** — Le sei icone social hanno lo stesso stile, quello di Facebook: cerchio arancione pieno, della stessa
  misura per tutte, con il simbolo bianco al centro. Vale in header, footer e menu mobile, anche al passaggio del mouse.
  - Verifica: a mano — agente, 2026-12-22: sei cerchi della stessa misura in ogni gruppo a 1440, 1024,
    767 e 390px, simbolo bianco a 4,58:1, al passaggio del mouse 4,64:1 (notes.md, «Decisioni»)
- <a id="r14"></a>**R14** — Header, footer, menu mobile e le parti nuove del pannello rispettano le WCAG 2.2 AA e si usano con
  la tastiera e con VoiceOver in Safari. I problemi che emergono nelle parti toccate dal ticket si correggono qui.
  - Verifica: a mano — agente, 2026-12-22: axe senza problemi e Lighthouse 100 su header e footer,
    italiano e inglese; VoiceOver in Safari sul sito, tastiera e axe nel pannello (notes.md, «Decisioni»)

## Rischi

Restano aperti, scritti dove li ritrova chi ci lavora:

- **Aggiornamenti di Impreza:** se cambiano i filtri dei social il sito torna agli indirizzi dei blocchi senza errori.
  `tests/footer.php` lo controlla; i punti sono in `docs/knowledge/inizializzazione-wordpress.md`.
- **Valori solo nel database e senza storico:** in `docs/knowledge/8757-…` e, per il reset, in
  `docs/howto/ricreare-wordpress-da-zero.md`.
- **Foto predefinite delle testate larghe 1000px**, sotto la misura chiesta alla redazione: in `docs/knowledge/9005-…`.

## Out of scope

- Cambiare immagini, nomi e ordine dei loghi, o aggiungerne.
- Aggiungere altri social o cambiarne l'ordine dal pannello.
- I nuovi indirizzi dei social, compreso il canale WhatsApp, e i link dei loghi: li inserisce la redazione.
- L'immagine nuova della Mappa interattiva, attesa dal cliente.
- La protezione del contenuto della pagina Home: oc:9212.

## Moduli toccati

Toccati, tutti in `wp-forestas`:

- `themes/forestas-child/inc/footer.php` (nuovo): loghi e social del sito, lettura dei valori
- `themes/forestas-child/inc/footer-admin.php` (nuovo): pagina del pannello e salvataggio
- `themes/forestas-child/functions.php`: shortcode dei loghi e social del menu mobile passati al file nuovo
- `themes/forestas-child/inc/home-admin.php`: campi immagine e rimando alla Home inglese
- `themes/forestas-child/assets/js/home-admin-image.js` (nuovo): anteprima dei campi immagine
- `themes/forestas-child/style.css`: icone dei social, loghi con link, versione del child
- `themes/forestas-child/tests/footer.php` e `tests/footer-admin.php` (nuovi), `tests/home.php`
- `CLAUDE.md`, `docs/knowledge/8757-…`, `9005-…` e `inizializzazione-wordpress.md`,
  `docs/howto/ricreare-wordpress-da-zero.md`

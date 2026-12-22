> Ticket: oc:9213
> Stato: approvata il 2026-12-22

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
  `us_template_vars:templates/elements/socials`.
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
- <a id="r2"></a>**R2** — La pagina elenca i sette loghi del footer, ognuno con immagine, nome e un campo per il link.
  Immagini, nomi e ordine dei loghi non si cambiano da qui. Al rilascio i campi sono vuoti.
- <a id="r3"></a>**R3** — Un logo con il link apre il sito in una nuova scheda; lo screen reader legge il nome del logo e
  l'avviso della nuova scheda, e il focus da tastiera si vede. Un logo senza link resta un'immagine, come prima.
- <a id="r4"></a>**R4** — La pagina ha un campo per ognuno dei sei social (Facebook, Instagram, X, Telegram, WhatsApp,
  YouTube), già compilato con l'indirizzo in uso. Header, footer e menu mobile, in italiano e in inglese, mostrano gli
  stessi social, con gli stessi indirizzi e nello stesso ordine, quello dell'header.
- <a id="r5"></a>**R5** — Un campo social svuotato toglie l'icona da tutti quei punti. Senza nessun social sparisce
  anche la scritta «Seguici su».
- <a id="r6"></a>**R6** — Si salvano solo indirizzi `http` o `https`; a un indirizzo scritto senza, come
  `www.facebook.com/…`, si aggiunge `https://`. Con un indirizzo non valido la pagina dice quale campo correggere, il sito
  tiene il valore di prima e gli altri campi si salvano.
- <a id="r7"></a>**R7** — Link dei loghi e social cambiati dal pannello restano dopo l'apply della configurazione. Un social
  mai cambiato dal pannello continua a seguire la configurazione, anche dopo che si è salvata la pagina per altro.
- <a id="r8"></a>**R8** — I tre campi immagine della home mostrano l'anteprima, che cambia appena si sceglie la foto, con i
  pulsanti «Scegli immagine» e «Togli immagine», usabili da tastiera. L'id dell'allegato non si vede.
- <a id="r9"></a>**R9** — Tolta l'immagine, l'anteprima mostra subito quella predefinita, indicata come tale, e al
  salvataggio la home torna a quella.
- <a id="r10"></a>**R10** — Il testo guida di ogni campo dice, in parole semplici, dove si vede la foto e la misura minima:
  1300 × 450 pixel per la Mappa interattiva, 1300 × 400 per le due testate. Dice anche che una
  foto larga il doppio è più nitida sugli schermi ad alta densità. È un'indicazione: una foto più piccola si salva.
- <a id="r11"></a>**R11** — Il riquadro «Contenuti della home» della Home italiana dice che i testi inglesi si cambiano nella
  Home inglese, con il link per aprirla.
- <a id="r12"></a>**R12** — L'icona di X è il logo di X, in header, footer e menu mobile.
- <a id="r13"></a>**R13** — Le sei icone social hanno lo stesso stile, quello di Facebook: cerchio arancione pieno, della stessa
  misura per tutte, con il simbolo bianco al centro. Vale in header, footer e menu mobile, anche al passaggio del mouse.
- <a id="r14"></a>**R14** — Header, footer, menu mobile e le parti nuove del pannello rispettano le WCAG 2.2 AA e si usano con
  la tastiera e con VoiceOver in Safari. I problemi che emergono nelle parti toccate dal ticket si correggono qui.

## Rischi

- **Due posti per i social.** I blocchi di Impreza tengono i loro indirizzi, che dopo un cambio dal pannello non
  contano più: chi li cambia con Impreza non vede effetto. Per questo si salvano solo gli indirizzi diversi dalla
  configurazione ([R7](#r7)), e si aggiorna la regola sui social del `CLAUDE.md`, che altrimenti diventerebbe falsa.
- **Aggiornamenti di Impreza.** Se il filtro del template sparisse, il sito tornerebbe agli indirizzi dei blocchi senza
  errori. Un test controlla che l'indirizzo salvato arrivi nell'HTML.
- **Valori solo nel database.** Ciò che si salva dal pannello resta su quell'ambiente: non entra nell'export né nel backup
  dell'apply, e un sito ricreato da zero riparte dalla configurazione. Va scritto nella documentazione.
- **Nessuno storico.** Un indirizzo valido ma sbagliato va online su tutte le pagine e quello di prima non si recupera dal
  pannello. Accettato: si corregge riscrivendolo.
- **Foto predefinite delle testate.** Sono larghe 1000px, sotto la misura chiesta alla redazione. Vengono dal sito
  precedente e qui non si cambiano.

## Out of scope

- Cambiare immagini, nomi e ordine dei loghi, o aggiungerne.
- Aggiungere altri social o cambiarne l'ordine dal pannello.
- I nuovi indirizzi dei social, compreso il canale WhatsApp, e i link dei loghi: li inserisce la redazione.
- L'immagine nuova della Mappa interattiva, attesa dal cliente.
- La protezione del contenuto della pagina Home: oc:9212.

## Moduli toccati

Previsti, tutti in `wp-forestas`:

- `themes/forestas-child/inc/footer.php` (nuovo): loghi e social del sito, lettura dei valori
- `themes/forestas-child/inc/footer-admin.php` (nuovo): pagina del pannello e salvataggio
- `themes/forestas-child/functions.php`: shortcode dei loghi e social del menu mobile, che passano al file nuovo
- `themes/forestas-child/inc/home-admin.php`: campi immagine e rimando alla Home inglese
- `themes/forestas-child/assets/js/home-admin-image.js` (nuovo): anteprima dei campi immagine
- `themes/forestas-child/style.css`: focus dei loghi, icone dei social, versione del child
- `themes/forestas-child/tests/footer.php` e `tests/footer-admin.php` (nuovi), `tests/home.php`
- `CLAUDE.md`, `docs/knowledge/8757-…` e `9005-…`: regola sui social, header e footer, home

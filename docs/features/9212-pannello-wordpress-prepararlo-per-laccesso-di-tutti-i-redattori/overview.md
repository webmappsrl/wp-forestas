> Ticket: oc:9212
> Stato: approvata il 2026-12-27

# Pannello WordPress: prepararlo per l'accesso di tutti i redattori

## Cosa cambia

Il pannello di WordPress del sito Sardegna Sentieri diventa più sicuro da usare per chi non lo conosce:

- l'editor perde i tasti che non servono o fanno danni, e sotto ha un breve testo guida;
- a ogni salvataggio si può lasciare una nota interna, che il redattore successivo legge appena apre il contenuto;
- «Ripristina» riporta indietro tutto quello che si scrive nella schermata, non solo il testo, e la versione di partenza di ogni
  contenuto si conserva;
- gli elenchi si filtrano per traduzione inglese: presente, mancante o da aggiornare;
- sul sito inglese al posto di «Modifica» c'è «Traduci in inglese»;
- ogni redattore può tradurre in inglese da subito, senza doverlo impostare a mano in WPML;
- il codice che costruisce la home non si vede più, quindi non si cancella per errore.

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
- <a id="r2"></a>**R2** — Un contenuto che usa già uno di quei formati non cambia, nemmeno se si apre e si salva di nuovo.
- <a id="r3"></a>**R3** — «Incolla come testo» è nella prima riga dei tasti, sempre visibile, perché il testo guida lo nomina.
- <a id="r4"></a>**R4** — Sotto l'editor di news, eventi e «Da sapere» c'è questo testo guida:

  > **Come scrivere il testo**
  > - Il titolo c'è già in cima alla pagina: qui parti da «Titolo 2», e usa «Titolo 3» per le parti più piccole.
  > - Se incolli da Word o da un sito, usa «Incolla come testo», così non porti dietro caratteri e colori.
  > - Nei link scrivi dove portano, per esempio «Scarica il regolamento», non «clicca qui».
  > - Domande e risposte vanno nel riquadro «Accordion»; file e foto nel riquadro «Allegati e galleria», qui sotto.
  > - Qui si scrive solo in italiano: l'inglese si aggiunge dalla traduzione di WPML.

  Il nome del riquadro è quello che il contenuto ha davvero: «Allegati, collegamenti e galleria» su news ed eventi.
  Sulle traduzioni inglesi il testo guida non c'è, perché direbbe di scrivere in italiano.
- <a id="r5"></a>**R5** — Nella schermata di modifica di news, pagine, eventi, «Da sapere» e slide c'è la casella «Nota della
  revisione», sempre vuota all'apertura. Quello che ci si scrive resta attaccato alla versione creata da quel salvataggio, con
  data e nome di chi salva. «Anteprima» e il salvataggio automatico non consumano la nota e non la salvano due volte.
- <a id="r6"></a>**R6** — Sotto la casella si leggono le ultime cinque note del contenuto, dalla più recente, con data e nome, e
  un link a tutte le revisioni.
- <a id="r7"></a>**R7** — Nella pagina delle revisioni ogni versione mostra la sua nota.
- <a id="r8"></a>**R8** — Una nota si salva anche se nel contenuto non è cambiato altro, e ripristinare una versione vecchia non
  cancella né sposta le note.
- <a id="r19"></a>**R19** — Ogni versione conserva anche: immagine in evidenza, data e luogo dell'evento, allegati, galleria,
  collegamenti, «in evidenza», colore e testata delle pagine, campi delle slide, campi della home. «Ripristina» li riporta
  indietro insieme al testo, e cambiarne uno solo basta a creare una versione.
- <a id="r20"></a>**R20** — La pagina delle revisioni mostra le differenze anche di questi dati, con i nomi che hanno nella
  schermata e valori leggibili (il nome di un file, non il suo numero).
- <a id="r21"></a>**R21** — Ripristinare una versione salvata prima di questo rilascio, che quei dati non li ha, li lascia come
  sono adesso: non li svuota mai. La pagina delle revisioni lo dice.
- <a id="r22"></a>**R22** — Prima della prima modifica di un contenuto si conserva lo stato di partenza, testo e dati, così si può
  sempre tornare a com'era.
- <a id="r23"></a>**R23** — Ripristinare l'italiano aggiorna anche sull'inglese i dati condivisi fra le lingue (data, luogo, foto,
  allegati, galleria). Ripristinare l'inglese cambia solo i suoi testi. Un file cancellato nel frattempo dalla libreria media
  si salta.
- <a id="r9"></a>**R9** — Una nota non compare mai sul sito, nella ricerca o nelle API pubbliche. La nota scritta
  sull'italiano non finisce sulla traduzione salvata nello stesso invio.
- <a id="r10"></a>**R10** — Negli elenchi di news, pagine, eventi e «Da sapere», con il pannello in italiano, c'è il filtro
  «Traduzione inglese» con tre voci. Ogni contenuto sta in una sola voce:
  - «Senza inglese»: la traduzione non c'è, oppure è iniziata ma non è online mentre l'italiano lo è;
  - «Inglese da aggiornare»: la traduzione è online, ma l'italiano è cambiato dopo oppure qualcuno ha iniziato ad aggiornarla e
    non ha finito;
  - «Con inglese»: tutte le altre, comprese quelle di cui WPML non ha lo stato.
- <a id="r11"></a>**R11** — L'elenco filtrato dice quanti contenuti ci sono, e il filtro si combina con quelli che ci sono già
  (data, categoria, ricerca, stato) e resta passando da una pagina all'altra dell'elenco.
- <a id="r12"></a>**R12** — Sul sito inglese la barra in alto non ha «Modifica» sui contenuti, per tutti, amministratore
  compreso. Al suo posto c'è un solo tasto, «Traduci in inglese», che apre la traduzione di quel contenuto in WPML, sia da
  iniziare sia già fatta. Chi in WPML non può tradurre non vede nessuno dei due; i redattori possono sempre ([R18](#r18)).
  Il tasto si vede anche da telefono. Dopo il clic il pannello resta in italiano. Se un aggiornamento
  di WPML togliesse quel collegamento, la barra tornerebbe com'è oggi.
- <a id="r13"></a>**R13** — Sulla Home inglese resta «Modifica», senza «Traduci in inglese», perché i suoi testi si cambiano lì.
  Sul sito italiano la barra non cambia.
- <a id="r18"></a>**R18** — Ogni utente con il ruolo Editor può tradurre in WPML, con le stesse impostazioni dei redattori
  che oggi in produzione possono già farlo e senza che un amministratore intervenga: chi c'è già, chi si aggiunge e chi
  riceve il ruolo più avanti. Chi passa a un altro ruolo non può più. Conta solo il ruolo: togliere un redattore dai
  traduttori nelle pagine di WPML non ha effetto.
- <a id="r14"></a>**R14** — Un redattore che apre la Home, italiana o inglese, non vede l'editor con lo shortcode. Al suo posto
  legge: «I testi della home si cambiano nel riquadro qui sotto». Salvando, guardando l'anteprima o ripristinando
  una versione, lo shortcode resta al suo posto. Un redattore non può cestinare nessuna delle due Home. L'amministratore vede
  l'editor come prima.
- <a id="r15"></a>**R15** — L'immagine di WordPress contiene la regola anti-PHP usata in produzione. Un indirizzo `.php` in
  `wp-content/uploads`, in `wp-content/languages` e nella radice di `wp-content` risponde 403 su ogni ambiente, anche dopo
  aver ricreato il container.
- <a id="r16"></a>**R16** — Con la regola attiva il pannello carica ancora le foto e aggiorna plugin e lingue.
- <a id="r17"></a>**R17** — I testi nuovi sono in italiano e in inglese, secondo la lingua del pannello. Casella, elenco delle
  note, filtro e tasto della barra rispettano le WCAG 2.2 AA e si usano da tastiera.

## Rischi

- **WPML è un plugin commerciale fuori da git.** Filtro e tasto leggono le sue tabelle e le sue funzioni, che un aggiornamento
  può cambiare. Se mancano, il filtro non compare e la barra resta com'è oggi, senza errori; un test lo controlla.
- **La regola anti-PHP arriva su dev e UAT per la prima volta.** Si prova lì prima della produzione. Il rilascio ricrea il
  container e il sito si ferma circa mezzo minuto (misurato il 23/12/2026: 25 secondi su UAT, 22 in produzione).
- **Tornare alla versione prima toglie la regola anti-PHP dalla produzione**, perché l'immagine vecchia non la contiene: in quel
  caso va ricopiata a mano, e la copia sul server non si cancella.
- **Note e dati seguono le revisioni.** Oggi non hanno limite; se un giorno se ne mettesse uno, i più vecchi sparirebbero.
- **L'inglese non ha la nota.** Le traduzioni si scrivono nella schermata di WPML, che non ha la casella.
- **Tornare indietro col codice non perde contenuti:** note e dati già conservati resterebbero nel database, senza effetti.

## Out of scope

- Correggere i 21 contenuti che usano già «Titolo 1».
- Portare in WordPress le note di Drupal: su news, pagine e «Da sapere» quelle scritte a mano sono 8.
- I testi inglesi della home, il disegno dei titoli, la traduzione automatica di WPML: sono altri punti della stessa call.
- Le note sui contenuti del catasto, che ci sono già in Nova.
- Nelle versioni non entrano categorie, tag, indirizzo della pagina, stato, data di pubblicazione e SEO: «Ripristina» non li
  tocca, e la pagina delle revisioni lo dice.
- Le foto cancellate dalla libreria media, che nessuna versione può riportare indietro.

## Moduli toccati

Previsti, solo in `wp-forestas`:

- `themes/forestas-child/inc/`: `editor-buttons.php`, `home-admin.php` e file nuovi per testo guida, note, versioni, filtro,
  barra e traduttori;
- `themes/forestas-child/functions.php`, `wpml-config.xml`, `tests/`;
- `docker/configs/php/Dockerfile` e la regola accanto a `vhost.conf`;
- `docs/knowledge/` e `CLAUDE.md`.

In `forestas` cambia solo il puntatore del submodule; niente in `wp-package`.

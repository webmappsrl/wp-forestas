> Ticket: oc:9264
> Overview approvata il 2026-12-30 · impronta `ac76573caa331162478f2b503eedb336422130b7`

# Notes — bacheca WordPress: ricerca e ultime attività

## Modifiche ai requisiti

### 2026-12-31 — «Vedi sul sito» anche nelle righe inglesi online
- **Requisito:** [R4](overview.md#r4)
- **Effetto:** modificato
- **Decide:** dev
- **Perché:** c'era solo «Modifica traduzione», perché al sito portava già il titolo, e non si capiva perché l'altro link mancasse. Ora se
  manca vuol dire una cosa sola: il contenuto non ha una pagina online.
- **Scartato:** lasciare la differenza e spiegarla nell'aiuto.
- **Testo nuovo:**
  > Di una traduzione il titolo apre la pagina sul sito, e un link a parte, «Modifica traduzione», apre WPML: aprire quella
  > schermata segna la traduzione «in corso» anche senza salvare, e non deve succedere a chi vuole solo guardare. Accanto c'è
  > «Vedi sul sito», come nelle righe italiane: se manca, il contenuto non ha una pagina online. Una traduzione senza una pagina
  > online (una bozza, una slide) ha il titolo senza link. La Home inglese si apre in WordPress, come le altre pagine.

### 2026-12-31 — Aiuto per leggere gli elenchi
- **Requisito:** [R15](overview.md#r15)
- **Effetto:** aggiunto
- **Decide:** dev
- **Perché:** la redazione deve poter distinguere le righe da sola: stati, lingua, date, nota e link.
- **Testo nuovo:**
  > In «Ultime attività», sopra le due schede, «Come leggere questi elenchi» spiega alla redazione cosa vuol dire ogni scritta
  > delle righe e dove porta ogni link. È chiuso finché non lo si apre, è nella lingua del pannello e vale anche per le righe
  > della ricerca.

## Divergenze dal piano, task per task

### Task 1

La tabella ha una colonna in più, `note_revision_id`: la versione con la nota scritta nell'ultimo salvataggio. Il piano
confrontava solo le date, ma premendo «Aggiorna» due volte WordPress cambia la data e non crea un'altra versione: la nota appena
scritta sarebbe sparita. Per i contenuti salvati prima di oc:9264 resta il confronto delle date.

La tabella si crea all'apertura del pannello (`admin_init`) e non a ogni visita del sito (`init`): se il database non lasciasse
crearla, il tentativo si ripeterebbe a ogni pagina.

### Task 2

`dashboard-content.php` si carica dopo `admin-bar-translate.php`, come le funzioni che usa: la ricerca sta sopra le statistiche
perché il suo hook ha priorità 9, non per l'ordine dei file. Nella ricerca le virgolette si ignorano («"da sapere"» scritto come
su un motore di ricerca non darebbe niente) e dai testi si tolgono solo gli shortcode registrati: tra parentesi quadre ci sono
anche frasi vere, come «[Ultimo aggiornamento: ottobre 2023]». Il database non sceglie più i candidati con un `LIKE`: perdeva
«10€», una parola con un tag in mezzo e una scritta con le entità HTML. Si leggono tutti i testi, e «sentiero» passa da 44 a
circa 70 ms, sempre sotto i 100 del piano.

### Task 3

L'indirizzo ricorda anche quante righe si erano aperte (`forestas_shown`), non solo la parola: chi apre la riga 27 e torna
indietro ritrova tutte le righe. La risposta del server porta solo le righe e il messaggio (`html`, `message`), non il totale:
la pagina non lo legge. Le date a mezzanotte esatta escono senza ora: sono quelle importate, e «00:00» non è un orario vero.

### Task 4

È stato toccato anche `inc/contenuti.php`, che il piano non nominava: vedi il primo dei bug qui sotto. I pulsanti a scelta di
«Ultime attività» e di «Statistiche del sito» sono uguali: lo stile sta una volta sola, in `assets/css/dashboard-choices.css`.

**Accessibilità** ([R12](overview.md#r12)), provata il 31/12 sui due riquadri, con il pannello in italiano e in inglese:

- **VoiceOver in Safari** (comandato da AppleScript) legge: «Cerca pulsante», «Carico…», «109 contenuti trovati», «elenco 10 elementi», «link …
  (modifica) 1 di 10», «Ultimi pubblicati pannello, 2 di 2, selezionato», «Mostra altri contenuti trovati pulsante» e, dopo averlo
  premuto, la prima riga nuova con «elenco 20 elementi». In inglese lo stesso, con i titoli italiani letti in italiano.
- **axe**, regole WCAG 2.2 AA e buone pratiche: nessuna violazione. Tastiera, 320px e spaziatura del testo aumentata: niente si perde.
- **Corretto dopo il primo ascolto:** la lingua era indicata solo sui titoli inglesi e non nei link sotto, né sui titoli italiani con il pannello
  in inglese; gli elenchi non si leggevano come elenchi (Safari li ignora se sono senza pallini: `role="list"`); il link del titolo
  non diceva se apre la modifica o il sito; i «Mostra altri» avevano tutti lo stesso nome; i titoli erano alti 17px da premere, ora 25.

## Bug trovati

- **Mesi inglesi in minuscolo nel pannello** (c'era già, oc:9005): il filtro che scrive «23 settembre» guardava la lingua del
  sito e non quella di chi usa il pannello, quindi in inglese usciva «december 22». Ora usa `determine_locale()`.
- **Indirizzo di una pagina inglese con il pannello in italiano**: WPML fa dare a `get_permalink()` l'indirizzo della pagina
  italiana. `forestas_dashboard_public_link()` lo chiede nella lingua del contenuto.
- **Ritorno dalla traduzione di WPML**: chiesto da `admin-ajax.php`, il link di WPML riporta alla pagina da cui parte la
  richiesta e perde la ricerca. L'indirizzo di ritorno si riscrive verso la bacheca con parola e righe.
- **Titoli copiati dal sito**: WordPress li mostra con «…» e «10×20» al posto di «...» e «10x20», e la ricerca non li trovava.
- **Traduzione privata pubblicata insieme all'italiano**: WPML ne cambia lo stato scrivendo nel database, senza avvisare WordPress, e in
  «Ultimi pubblicati» mancava. La si segna a salvataggio finito (`forestas_activity_follow_translations()`).
- **Salvataggio automatico e «Anteprima» toglievano la nota**: WordPress riscrive la bozza di chi la sta scrivendo, e in «Ultime modifiche»
  la nota spariva senza che il redattore avesse salvato. Ora resta quella del suo ultimo salvataggio.
- **Bozze mai salvate in «Ultime modifiche»**: cancellando un account, WordPress sposta nel cestino anche i contenuti vuoti che quella
  persona aveva solo aperto con «Aggiungi», e uscivano come «Bozza automatica». Ora non si mostrano.
- **`tests/content-activity.php` cancellava la tabella vera** nel WordPress locale, per provare che si ricrea. Ora la mette da parte e la
  rimette al suo posto, anche se il test si ferma a metà.
- **`tests/editor-screen.php` falliva ogni tanto** (c'era già): cercava la pagina «Contatti» senza dire in che lingua, e la copia inglese
  ha la stessa data. Ora prende sempre l'italiana.

## Decisioni

- **Nessun commit durante l'esecuzione:** il primo è del dev, con i documenti già completi.
- **La nota di un salvataggio senza modifiche non resta:** chi preme «Aggiorna» più tardi, senza scrivere una nota, vede la riga senza
  nota ([R9](overview.md#r9)). Il doppio clic invece la conserva, perché è lo stesso invio.
- **«Ultime modifiche» resta la prima scheda** (dev, 31/12): contiene quasi tutto ciò che è in «Ultimi pubblicati», più le bozze, ed è l'ordine
  a cui la redazione era abituata. In Drupal la pagina «Contenuto» partiva dagli ultimi modificati, con la ricerca nel titolo; un elenco
  degli ultimi pubblicati non c'era.

## Follow-up

- **«I miei contenuti»**, un riquadro con i contenuti di chi è entrato, come in Drupal: rimandato dal dev il 31/12, si fa se la redazione lo
  chiede. Dovrà contare anche i contenuti modificati, non solo quelli creati: con l'import quasi tutti risultano creati
  dall'amministratore, e per i redattori l'elenco sarebbe quasi vuoto.

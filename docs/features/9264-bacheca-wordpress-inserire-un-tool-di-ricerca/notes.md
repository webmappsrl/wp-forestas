> Ticket: oc:9264
> Overview approvata il 2026-12-30 · impronta `ac76573caa331162478f2b503eedb336422130b7`

# Notes — bacheca WordPress: ricerca e ultime attività

## Modifiche ai requisiti

- **[R12](overview.md#r12)** — la parte «con VoiceOver» non è stata provata con VoiceOver: nel progetto lo si usa solo sulle pagine
  pubbliche, non nel pannello (regola del dev). Al suo posto si è letto l'albero di accessibilità dei due riquadri, in italiano e in
  inglese, con gli annunci della zona `role="status"`. Tastiera, focus, colonna stretta e telefono sono provati.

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
VoiceOver non si è usato: vedi [Modifiche ai requisiti](#modifiche-ai-requisiti).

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

## Follow-up

Nessuno.

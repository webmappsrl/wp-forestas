> Ticket: oc:9213
> Overview approvata il 2026-12-22 · impronta `1b9ad6298a69db1b96c44fb33f69ec15b3eefd34`

# Notes — Home e footer: gestirli dal pannello di WordPress

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

- **Task 1.** Il filtro `us_template_vars:templates/elements/socials`, citato anche nel «Punto di partenza» dell'overview,
  non passa dallo shortcode `us_socials`: footer e menu mobile sarebbero rimasti con gli indirizzi dei blocchi. Si usa
  `us_fallback_atts_us_socials`, che Impreza chiama per lo shortcode e per l'header. `inc/footer.php` è stato scritto
  prima del suo test.
- **Task 2.** `inc/footer-admin.php` è stato scritto prima del suo test.
- **Task 3.** Con sei icone, a 390px YouTube andava a capo da solo: tolto lo spazio fra i riquadri di 45px in footer e
  menu mobile, le sei icone stanno su una riga; a 320px restano su due.
- **Task 4.** Codice e test scritti nello stesso passo: il test non è stato visto fallire prima.
- **Task 5.** VoiceOver usato solo sul sito: nel pannello non si usa, per indicazione del dev (oc:9201). Pagina «Footer e
  social» e campi immagine provati con tastiera, axe, etichette e messaggi `role="status"` e `role="alert"`.
- **Task 6.** `applica --conferma` con `config/` avrebbe tolto dal sito locale voci di menu di un altro lavoro in corso.
  La prova è stata fatta con l'esportazione del sito locale, cambiando solo l'indirizzo di WhatsApp negli header.

## Bug trovati

- **Social senza avviso della nuova finestra.** Si aprono in una nuova finestra ma lo screen reader non lo diceva. Ora il
  nome è «X (si apre in una nuova finestra)», in inglese «X (opens in a new window)».
- **`tests/home.php` cancellava campi della home locale.** Ogni salvataggio di prova toglie i campi che non nomina: ora il
  test rimette tutti i meta `_forestas_home_*` come li ha trovati.
- **Trovati dalla review di un agente senza contesto** (nessun bloccante) e corretti:
  - un indirizzo social con caratteri codificati (`%26`) usciva alterato, perché Impreza lo decodifica tre volte;
  - senza l'header italiano sparivano tutti i social: ora restano quelli dei blocchi;
  - l'avviso della nuova finestra andava anche a elementi social non del sito;
  - il test dell'header applicava il filtro da sé: ora l'header lo stampa Impreza;
  - la pagina rimasta aperta troppo a lungo non diceva di non aver salvato;
  - cambiando una foto con un'altra lo screen reader poteva non annunciarlo: ora si legge il nome del file.

## Decisioni

- **X e icone con un solo stile** (dev, 22/12/2026): differenza voluta dal sito precedente.
- **Verifiche del 22/12/2026, in locale:**
  - Chrome a 1440, 1024, 767 e 390px: header, footer e riga dei social alti come con lo `style.css` di `develop`; nessuno
    scorrimento orizzontale, nemmeno a 320px; icone bianche su arancione 4,58:1, al passaggio del mouse 4,64:1.
  - axe (WCAG 2.2 AA) su header e footer, italiano e inglese, desktop e mobile: nessun problema. Lighthouse,
    accessibilità: 100 su home italiana e inglese, desktop e mobile.
  - VoiceOver in Safari: «link X», «link CAI - Club Alpino Italiano (si apre in una nuova finestra)», «Coesione Italia
    21-27 Sardegna immagine»; in inglese «link CAI - Italian Alpine Club (opens in a new window)»; nel menu mobile «link
    X» e «link YouTube» con l'avviso. Lo spazio prima della parentesi, nel nome dei social, è stato aggiunto dopo questa
    prova e controllato nell'HTML.
  - Pannello, con un utente editor: salvataggio, indirizzo non valido, scelta e rimozione dell'immagine da tastiera, link
    alla Home inglese. Unico avviso di axe nella pagina: il contrasto di un link che non è di questa pagina.
  - Apply confermato con un altro indirizzo negli header: il sito tiene i valori del pannello; tolti quelli, segue la
    configurazione. L'esportazione non contiene i valori del pannello.
- **Seconda review, con un altro agente senza contesto** (22/12/2026), a ciclo: primo giro nessun bloccante e un cleanup,
  l'avviso in `docs/howto/ricreare-wordpress-da-zero.md`; secondo giro nessun rilievo.
- **Test e pannello non insieme:** `tests/footer.php` e `tests/footer-admin.php` rimettono l'opzione com'era all'inizio. Un
  salvataggio fatto dalla pagina mentre girano si perde: è successo in locale il 22/12/2026. Su dev, UAT e produzione i test
  non partono.

## Follow-up

- **Test che falliscono anche su `develop`**, con lo stesso messaggio: `home.php`, «etichetta col nome del tipo di
  percorso dello shard»; `editor-save-other-post.php`, «slide: pubblicati tutti e due nello stesso invio» (editor e
  amministratore).
- **Catalogo di itinerari e cammini:** in locale la sezione non compare, la sua testata va guardata su dev.
- **Per oc:9135:** in locale, dove il menu di servizio ha in più la voce «Segnalazioni», la riga alta dell'header è troppo
  larga e la pagina scorre in orizzontale: 47px a 1025px in italiano, 77px in inglese, dove si ferma poco oltre 1100px. In
  produzione, senza la voce, non succede (22/12/2026). Il CSS di questo ticket non c'entra: con quello di `develop` le
  misure inglesi sono le stesse. Che la causa sia la voce in più è dedotto dal confronto, non provato togliendola.

> Ticket: oc:9179
> Stato: approvata il 2026-12-17

# Sito WordPress: aggiungere le recensioni alla scheda del sentiero

Questa overview copre la parte di Sardegna Sentieri: pagina del form, scheda del sentiero, testi, stile e
adeguamento della pagina «Segnalazioni». Il form generico e la lettura delle recensioni sono in `wp-package`,
nell'overview con lo stesso nome.

## Cosa cambia

Chi ha percorso un sentiero può lasciare una valutazione con testo e stelle: dalla scheda «Scrivi una recensione»
porta alla pagina «Valuta la tua esperienza», con quel sentiero già fissato. Le recensioni accettate da Forestas si
vedono nella scheda: voto medio e numero in alto, sulla foto, e in fondo la sezione «Opinioni e recensioni». Anche
da «Segnala» il sentiero arriva fissato.

## Perché

- Il sito Drupal ha le valutazioni dei sentieri e il nuovo no: nella call del 15/12 il cliente ha chiesto di non perdere
  i commenti, e il responsabile tecnico si è impegnato a chiudere segnalazioni e recensioni prima di Natale.
- Il cliente vuole accettare ogni recensione prima che si veda (scrum del 16/12).
- Form su una pagina a sé e non dentro la scheda, come nel wireframe oc:8783: scelta del dev del 17/12, come Drupal e come
  «Segnalazioni», così lo script di reCAPTCHA si carica solo lì.
- Nome o nickname visibile accanto alla recensione, come su Drupal: scelta del dev del 17/12. Le note del wireframe oc:8783
  chiedevano solo voto e testo.
- Sentiero fisso quando si arriva dalla scheda, per recensioni e segnalazioni: scelta del dev del 17/12, perché nessuno
  mandi per sbaglio l'invio su un altro sentiero.

## Punto di partenza

- **Drupal.** In testata la media della valutazione generale («4.3/5», stelle) e «N Recensioni» con link a `#opinioni`. In
  fondo la sezione «Opinioni»: valutazione generale con «Basato su N opinioni», «Dettagli della valutazione» con le medie di
  «Facile da seguire», «Impegnativo, ma gratificante», «Pericoli da considerare», il riquadro «Sei già stato qui?» con
  «Valuta la tua esperienza», e l'elenco: nome se c'è, data, stelle, testo, 5 per volta. Email e comune non si mostrano. Solo
  sui sentieri. Il form è `/form/valutazione-sentiero?nome_del_sentiero=<nid>`.
- **Dati di Drupal** (copia di UAT, 17/12): 526 valutazioni, di cui 145 con un sentiero, 190 con un testo e 110 con la
  valutazione generale. Il sentiero non era obbligatorio, e senza sentiero una valutazione non compare su nessuna scheda. Le
  145 stanno su 109 sentieri, al massimo 5 per sentiero; 80 hanno la valutazione generale, 139 il nome o nickname.
- **Scheda.** [wp-package/track.php](../../../themes/forestas-child/wp-package/track.php) non ha recensioni, e
  [tests/dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) impone che non ci siano («template con «Segnala» e
  senza recensioni», «sentiero: niente segnalazioni né recensioni»).
- **Segnalazioni** (oc:9135, stesso branch). [inc/segnalazioni.php](../../../themes/forestas-child/inc/segnalazioni.php) ha
  link «Segnala», 301 dal form di Drupal, asterisco dei campi obbligatori; lo stile è in
  [assets/css/segnalazioni.css](../../../themes/forestas-child/assets/css/segnalazioni.css). Tutto è scritto per il solo form
  `segnalazione` e usa i nomi `wmwp_report…` del plugin. La pagina si crea a mano
  ([pagina-segnalazioni.md](../../howto/pagina-segnalazioni.md)).

## Requisiti

### Pagina del form

- <a id="r1"></a>**R1** — La pagina «Valuta la tua esperienza» risponde su `/valuta-la-tua-esperienza/` e, in inglese, «Rate your experience» su `/en/rate-your-experience/`. Ha il testo introduttivo del form di Drupal nella sua lingua e sotto il form delle recensioni. Il campo del nome dice che sarà visibile sul sito, e dopo l'invio si legge che la valutazione si vedrà dopo l'approvazione: sono testi dello schema. La pagina si crea a mano su ogni ambiente, con le istruzioni in `docs/howto/`, come «Segnalazioni».
- <a id="r2"></a>**R2** — `/form/valutazione-sentiero` e `/en/form/valutazione-sentiero`, gli indirizzi di Drupal, portano con un 301 alla pagina di [R1](#r1) nella stessa lingua, senza il parametro `nome_del_sentiero`: il nid di Drupal non è l'id dello shard e sceglierebbe un altro sentiero.
- <a id="r3"></a>**R3** — Lo script di reCAPTCHA si carica solo nelle pagine con un form, mai nelle schede.

### Scheda del sentiero

- <a id="r4"></a>**R4** — In testata, sulla foto, ci sono stelle, media della valutazione generale e numero di recensioni («4,2 su 5 · 38 recensioni», in inglese «4.2 out of 5 · 38 reviews»), con link alla sezione in fondo, il cui titolo resta visibile sotto le barre fisse quando ci si arriva. Il numero conta tutte le recensioni, anche quelle senza valutazione generale, e con una sola è «1 recensione». Le stelle sono decorative e piene per la parte intera della media, come su Drupal: il voto si legge nel testo. Se nessuna recensione ha la valutazione generale resta solo il numero.
- <a id="r5"></a>**R5** — In fondo alla scheda la sezione «Opinioni e recensioni» (`#reviews`, in inglese come gli indirizzi della ricerca) ha la valutazione generale con «Basato su N opinioni», dove N sono quelle che hanno dato quel voto, i «Dettagli della valutazione» con la media di ogni altro voto, «Sei già stato qui?» con «Scrivi una recensione», e l'elenco dalla più recente: le prime 5, poi «Mostra tutte (N)», lo stesso pulsante dei correlati e della galleria, che apre le altre e porta il focus sulla prima (2.4.3). L'elenco arriva a 50, e senza JavaScript si vede intero. Un voto che nessuno ha dato dice «Ancora nessuna valutazione», non 0.
- <a id="r6"></a>**R6** — Di ogni recensione si vedono nome o nickname se c'è, data, stelle della valutazione generale se data, e testo. Mai email e comune. Un testo in una lingua diversa da quella della pagina ha il suo `lang` (3.1.2), se lo shard manda la lingua.
- <a id="r7"></a>**R7** — «Scrivi una recensione» porta alla pagina di [R1](#r1) nella stessa lingua con quel sentiero fissato nel form, con `rel="nofollow"` come «Segnala». Non c'è quando il form non è disponibile o la pagina non esiste.
- <a id="r8"></a>**R8** — Senza recensioni la testata dice «Ancora nessuna recensione per questo sentiero» e la sezione «Non ci sono ancora recensioni per questo sentiero», i testi di Drupal. Se lo shard non risponde e non c'è una copia, la testata non dice niente e la sezione ha solo «Scrivi una recensione». Se il form delle recensioni non c'è e il sentiero non ha recensioni, testata e sezione restano come senza questa funzione: le recensioni si accendono mettendo il form nello schema in Nova.
- <a id="r9"></a>**R9** — Recensioni e «Scrivi una recensione» ci sono solo sui sentieri: niente su itinerari, cammini e punti di interesse, come su Drupal.

### Segnalazioni e aspetto

- <a id="r10"></a>**R10** — La pagina «Segnalazioni» usa il form generico. Da «Segnala» il sentiero arriva fissato; aprendo la pagina dal menu si sceglie. Tutto il resto dell'[overview di oc:9135](../9135-pagina-segnalazioni-su-wordpress-di-sardegna-sentieri-form-di-invio-verso-lapi-del-wm-package/overview.md) resta valido.
- <a id="r11"></a>**R11** — I due form hanno lo stesso aspetto, quello della specifica dei moduli del wireframe ([implementazione-wordpress.md](../8783-sardegna-sentieri-wireframe-v3/implementazione-wordpress.md)), compresi asterisco e riga «* campo obbligatorio»: per un voto obbligatorio l'asterisco è uno, sul nome del gruppo. Il child non riscrive l'HTML del form. Stelle non scelte bianche con contorno #767676, scelte #8A5A00; in testata #FFD873 sulla fascia scura.
- <a id="r12"></a>**R12** — Form, testata e sezione rispettano WCAG 2.2 AA a 1440 e a 390 px, da tastiera, con lo zoom al 200% e con uno screen reader.

## Rischi

- **Il backend non è pronto.** Si lavora e si mostra in locale con dati finti, che stanno nei test e in un mu-plugin locale
  fuori dal repo, mai nel codice del sito. La forma dei dati può cambiare: vedi l'overview di `wp-package`.
- **Condizione del rilascio.** In produzione si va solo quando la parte dello shard è completa, compreso l'import delle
  valutazioni di Drupal (dev, 17/12). Senza l'import anche i 109 sentieri che su Drupal hanno recensioni direbbero «Ancora
  nessuna recensione». Fino ad allora in produzione non c'è nemmeno la pagina «Segnalazioni». Con l'import, circa 507
  sentieri su 616 restano senza recensioni.
- **Tornare indietro.** Lo shortcode è nel contenuto delle pagine, create a mano: con un plugin senza il form generico il
  visitatore leggerebbe `[wmwp_form id="…"]`. L'ordine dei passi (prima le pagine in bozza, poi il plugin) va nella howto.
- **Le segnalazioni cambiano prima del rilascio.** Il form di oc:9135 è già stato provato con VoiceOver e ora cambia nomi,
  testi e campo del sentiero. Mitigazione: i suoi test continuano a girare con i nomi nuovi, e la prova con VoiceOver si rifà
  in questo lavoro su tutti e due i form ([R12](#r12)).
- **Sentiero obbligatorio nelle recensioni.** L'obbligo è una riga dello schema in Nova (`"required": true` sul campo del
  sentiero), non si imposta nella pagina di WordPress. Se manca, chi apre la pagina senza passare da una scheda può inviare
  una recensione che non comparirà da nessuna parte, come succede su Drupal. Da chiedere al referente
  backend.
- **Informativa privacy.** Su Drupal il testo dell'informativa del form è un segnaposto. Anche il link sta nello schema, nella
  casella della privacy: `https://www.sardegnasentieri.it/privacy/` e `https://www.sardegnasentieri.it/en/privacy/`. Da
  chiedere al referente backend.

## Out of scope

- L'import delle recensioni di Drupal e l'accettazione in Nova (oc:9137).
- Le recensioni su itinerari, cammini e punti di interesse.
- La pagina delle recensioni e le stelle nelle card, nelle griglie e nella ricerca.
- `WP_PACKAGE_REF` e la messa in opera su dev, UAT e produzione: dopo il merge di `wp-package`, quando è pronta anche la parte
  Laravel.

## Moduli toccati

Previsti, in `themes/forestas-child/`:

- `inc/recensioni.php` (nuovo) — pagina, 301, link, testata e sezione della scheda.
- `inc/segnalazioni.php` e un file comune ai due form per ciò che condividono (asterisco, 301, link dalla scheda).
- `wp-package/track.php`, `functions.php`, `style.css` (`Version`).
- `assets/css/segnalazioni.css` → stile comune dei form; `assets/css/dettaglio.css` — testata e sezione.
- `tests/recensioni.php` (nuovo), `tests/segnalazioni.php`, `tests/dettaglio.php`.

Nel resto del repo: `docs/howto/pagina-segnalazioni.md`, una howto per la pagina delle recensioni,
`docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`, `README.md`.

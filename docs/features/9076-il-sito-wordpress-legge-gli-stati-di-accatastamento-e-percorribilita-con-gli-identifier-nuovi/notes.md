> Ticket: oc:9076
> Overview approvata il 2026-12-01 · impronta `7a741c1e5a710ee91bab088a8a4398b4ecfb294f`

# Notes — Il sito WordPress legge gli stati di accatastamento e percorribilità con gli identifier nuovi

## Modifiche ai requisiti

### 2026-12-01 — La barra in alto del dettaglio mostra la percorribilità
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** aggiunto
- **Decide:** dev (Rubens, 01/12, guardando il sito locale: «nella fascia in alto dovrebbe starci la percorribilità come
  nel wireframe»), con la tavola del sentiero del wireframe di oc:8783 (`#s2`, `.ss-st`)
- **Perché:** la barra compatta che resta in alto scorrendo mostrava l'accatastamento, e con i nomi nuovi un testo
  lungo («3 — Accreditamento parziale (verifiche documentali parziali)»); il wireframe ci mette la percorribilità,
  con un quadratino colorato.
- **Scartato:** lasciare l'accatastamento togliendo solo il numero.
- **Testo nuovo:**
  > La barra che resta in alto scorrendo il dettaglio mostra a destra la percorribilità, come la tavola del sentiero
  > del wireframe: un quadratino del colore della fascia della delibera (rosso 0–1, arancione 2–3, verde 4–5) e il
  > nome senza il numero davanti. Senza percorribilità, e per gli itinerari, a destra non c'è niente.

### 2026-12-01 — Etichetta della riga su una riga sola su desktop
- **Requisito:** [R7](overview.md#r7)
- **Effetto:** modificato
- **Decide:** dev (Rubens, 01/12: «anche nell'elenco si vedono spezzati»)
- **Perché:** l'etichetta andava a capo anche su desktop, dove lo spazio c'è; ora va a capo solo sotto i 600px, dove
  sta sotto il nome del percorso. Nei filtri, casella e numero si allineano alla prima riga del nome, e le righe dopo
  rientrano sotto il testo («anche nei filtri si vedono spezzati»).
- **Testo nuovo:**
  > [UX] Ogni stato ha il nome scritto accanto al colore (etichetta, fascia, semaforo, tacche, barra in alto): il colore
  > non è mai l'unico segnale (WCAG 1.4.1), e gli stati 0 e 1 hanno lo stesso rosso e si distinguono solo dal nome. Il
  > testo di etichetta e fascia ha contrasto di almeno 4,5:1 (WCAG 1.4.3). I nomi lunghi non spezzano il conteggio
  > delle tacche («3 su 6» resta su una riga); l'etichetta della riga sta su una riga su desktop e va a capo solo sotto
  > i 600px; nei filtri le righe dopo la prima rientrano sotto il nome; la barra in alto si restringe senza schiacciare
  > il titolo; a 320px niente esce dallo schermo (WCAG 1.4.10). Un nome che non è nella lingua della pagina, anche
  > nella legenda, è marcato con `lang` (WCAG 3.1.2).

### 2026-12-01 — Pagina «Open data» in costruzione, collegata dall'header
- **Requisito:** [R9](overview.md#r9)
- **Effetto:** aggiunto
- **Decide:** dev (Rubens, 01/12: «mi serve che crei una pagina collegata ad open data nell'header con solo contenuto
  che indica "Pagina in costruzione" […] e questa deve essere presente come le altre pagine alla creazione»)
- **Perché:** la voce «Open Data» del menu di servizio puntava a «#»; la pagina vera arriverà con i dati aperti, intanto
  il link porta a una pagina che esiste.
- **Scartato:** una pagina creata dal pannello, che un WordPress ricreato da zero non avrebbe (dettagli in «Decisioni»).
- **Testo nuovo:**
  > La voce «Open Data» del menu di servizio dell'header, in italiano e in inglese, porta alla pagina «Open data»
  > (`/open-data`, `/en/open-data`), che ha come contenuto solo «Pagina in costruzione» / «Page under construction».
  > La pagina nasce come le altre pagine del sito, dal passo `pagine` con `config/pagine.json`, anche su un WordPress
  > ricreato da zero.

### 2026-12-01 — Gli enti nel pannello di aggiornamento del plugin
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** aggiunto
- **Decide:** dev (Rubens, 01/12: «voglio che questo sia unificato e gestibile anche dalla dashboard del plugin con
  possibilità di impostare sia ogni quanto questi si aggiornano sia un tasto che li aggiorna subito»; «fallo qui mi
  serve subito»)
- **Perché:** il pannello sta nel plugin (`wp-package`, overview nella sua cartella della feature); gli enti sono una
  copia del child, che li aggiunge allo stesso elenco.
- **Scartato:** un ticket a parte per il pannello (proposto, il dev l'ha voluto qui).
- **Testo nuovo:**
  > Gli enti e i layer della ricerca compaiono nel pannello «Aggiornamento dei dati dello shard» del plugin come gli
  > altri dati: ultima copia buona, «ogni quanto» (enti: predefinito 15 minuti, da 5 minuti a 24 ore; layer della
  > ricerca: predefinito 2 ore, da 1 a 24 ore) e «Aggiorna ora» con l'esito (riuscito, già in corso, errore). Le
  > soglie interne degli enti (rinnovo fatto da una pagina quando WP-Cron è fermo) seguono l'intervallo scelto. Con un
  > plugin più vecchio, senza il pannello, tutto si aggiorna come prima.
- **Nota (challenge del pannello, 01/12):** gli intervalli ammessi e la parte dei layer sono stati aggiunti dopo la
  challenge dell'overview del plugin; il dev ha deciso che il branch di `wp-package` va su `main` a lavoro finito e che
  la versione nuova entra nel sito con questo ticket.

### 2026-12-01 — I layer della ricerca si aggiornano con la configurazione dell'app
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** modificato
- **Decide:** agente, durante il lavoro
- **Perché:** la mappa route-type → layer della ricerca si rinnovava già con il giro del `config.json`, e serve solo
  senza la copia delle tracce: una riga sua nel pannello avrebbe avuto un pulsante quasi sempre senza effetto. Si
  rinnova con «Aggiorna ora» della configurazione (azione `wmwp_data_config_refreshed` del plugin) e la sua cache dura
  almeno due giri della configurazione.
- **Scartato:** una riga «Layer della ricerca» nel pannello (annunciata al dev nel messaggio della challenge).
- **Testo nuovo:**
  > Gli enti compaiono nel pannello «Aggiornamento dei dati dello shard» del plugin come gli altri dati: ultima copia
  > buona, «ogni quanto» (predefinito 15 minuti, da 5 minuti a 24 ore) e «Aggiorna ora» con l'esito (riuscito, già in
  > corso, errore). Le soglie interne degli enti (rinnovo fatto da una pagina quando WP-Cron è fermo) seguono
  > l'intervallo scelto. La mappa route-type → layer della ricerca si aggiorna con «Aggiorna ora» della configurazione
  > dell'app e resta in cache almeno due giri della configurazione. Con un plugin più vecchio, senza il pannello, tutto
  > si aggiorna come prima.

### 2026-12-01 — Il plugin cambia per il pannello, non per la scala
- **Requisito:** [R5](overview.md#r5)
- **Effetto:** modificato
- **Decide:** dev (con [R10](overview.md#r10), il pannello nel plugin)
- **Perché:** il requisito diceva «`wp-package` non cambia»; con il pannello di aggiornamento il plugin cambia, ma non il suo
  registro degli stati, che è il punto del requisito.
- **Testo nuovo:**
  > La scala a sei stati della percorribilità la dichiara il child, con il filtro `wmwp_status_families`; il registro
  > degli stati di `wp-package` resta quello generico. Regola: ciò che arriva da wm-package sta nel plugin, ciò che
  > arriva dallo shard sta nel child.

## Divergenze dal piano, task per task

### Task 3: Tacche, fascia e legenda nel dettaglio

- La funzione `$legenda` del template serve anche alle legende dell'accessibilità e del punteggio di inclusività,
  che passano testi semplici: accetta sia un testo sia una voce `{text, lang}` di
  `forestas_status_legend_entries()`, invece di ricevere solo le voci.
- Nei test sono rimasti i nomi delle funzioni di prova già esistenti (`$walk`, `$val`, `$stato_per`, `$genera`)
  invece di quelli scritti nel piano (`$walkability_props`, `$validation_label`): fanno la stessa cosa.

### Task 6: Nessun identifier vecchio, verifica sul sito

- La verifica nel browser a 1280px ha mostrato il conteggio spezzato su due righe («2 su» / «6») accanto ai nomi
  lunghi dell'accatastamento; il dev l'ha segnalato nello stesso momento. Il conteggio sta in
  `<span class="wm-ind__count">` che non va a capo, e `.wm-ind__v` allinea conteggio, punto e nome alla prima riga:
  va a capo solo il nome ([R7](overview.md#r7)). Con le correzioni chieste dal dev durante la verifica (barra in alto,
  etichetta della riga, filtri) `Version` del child arriva a `1.21.33`, non `1.21.30` come nel piano.
- La verifica sui test del CSS di `tests/search-facets.php` controlla con un'espressione regolare che non resti
  nessuna classe `walkability-status-<lettere>`, invece di cercare il vecchio identifier per nome: così la ricerca
  degli identifier vecchi ([R6](overview.md#r6)) non trova nemmeno il test.

## Bug trovati

- **Conteggio delle tacche spezzato con i nomi lunghi** (vedi Task 6): non esisteva con i nomi vecchi, corti
  («Validato»), ed è emerso con quelli di oc:9077.
- **Il database locale di WordPress era fermo** (`mariadb-forestas` uscito alle 08:20 circa): i test del child
  fallivano con «Errore nello stabilire una connessione al database». Riavviato con `docker start`.

- **Il `config.json` del dev ha una sola attività nel filtro, `hiking`** (scaricato il 01/12 alle 16:39 con «Aggiorna
  ora» della configurazione; la copia locale di prima era del 24/11). Il carosello dei sentieri della home e il filtro
  «Attività» del sito mostrano solo «Escursionismo», e `tests/home.php` fallisce sul controllo delle card `mtb` e
  `route-type-walk`: dati dello shard del giorno (lavoro sulle tassonomie del backend), non codice di questo ticket.

## Decisioni

### 2026-12-01 — Scala della percorribilità nel child
- La dichiara il child con `wmwp_status_families`, non `wp-package` ([R5](overview.md#r5)). Regola del dev: ciò
  che arriva da wm-package sta nel plugin, ciò che arriva dallo shard sta nel child; la scala a sei stati è di
  forestas (`ConfigureTaxonomyTermsCommand`), quella generica a quattro resta nel plugin come nel backend.
- **Scartato:** la scala nel plugin, che l'avrebbe portata a tutti gli shard e voleva un nuovo `WP_PACKAGE_REF`.

### 2026-12-01 — Tacche per valore-indicatore, come la scheda PDF
- Livello = numero dello stato, totale = valore più alto (6 e 5), nome senza numero davanti
  ([R2](overview.md#r2)). Non è una scelta del dev: la decisione c'è già nel backend (oc:9074, sesto requisito,
  `ForestasPrintSheet`), e la regola di oc:8982 è che scheda stampata e pagina del sito dicano la stessa cosa. La
  delibera (Allegato I, §5.1.1 e §5.1.2, pag. 10 e 11) chiama i numeri «valore-indicatore».
- **Scartato:** il conteggio per posizione nel registro del plugin, che darebbe «3 su 7 · 2 — …».

### 2026-12-01 — Semaforo della home a fasce di percorribilità
- Rosso 0–1, giallo 2–3, verde 4–5, con le scritte «Non percorribili o non verificati», «In verifica o in
  manutenzione», «Percorribili»; totale = somma dei tre colori ([R4](overview.md#r4)). Fonte: Giuseppe, scrum del
  01/12 ore 13:58 («Ora sono più cose che diventano verdi, più cose che diventano gialli, più cose che ti segnano
  rossi»), e le fasce colorate della delibera.
- **Scartato:** la regola di oggi tradotta stato per stato (rosso solo lo 0, verde anche per accatastamento 4–6);
  il totale di tutti i percorsi (776 sul dev), che non torna con i tre colori.

### 2026-12-01 — Nessuna etichetta della riga per lo stato 1
- «Non verificato» ha lo stesso senso della vecchia «Sconosciuta», che non aveva etichetta (decisione del 18/11,
  oc:9000); un'etichetta rossa su un sentiero che nessuno ha controllato sembrerebbe un allarme
  ([R3](overview.md#r3)). La fascia nel dettaglio invece c'è, come nella scheda PDF.
- **Scartato:** l'etichetta rossa come per lo 0.

### 2026-12-01 — Legenda dinamica dove si può
- Nomi della legenda dai conteggi della copia dei sentieri (nomi dello shard); scritti nel child solo per gli stati
  che nessun sentiero ha ([R2](overview.md#r2)). Fonte: Giuseppe, scrum del 01/12 ore 13:58 («non l'hai fatto
  dinamico, l'hai fatto arcodato»).
- **Scartato:** tutti i nomi scritti nel child; tutti dallo shard, che oggi non pubblica l'elenco degli stati.

### 2026-12-01 — Inglese dell'accatastamento a mano in Nova
- Il dev inserisce a mano in Nova (`/nova/resources/taxonomy-terms`, scheda EN del nome) l'inglese dei sette stati,
  su dev, UAT e produzione, come per i route-type (oc:8969). Il comando del backend li crea solo in italiano, e
  l'allineamento non tocca una lingua che non ha: l'inglese resta anche dopo il reset notturno, non dopo
  un'installazione nuova o `--fresh`.
- **Scartato:** aggiungere `terms_en` per l'accatastamento in `ConfigureTaxonomyTermsCommand` (PR in `forestas`).

#### Testi da inserire (col numero davanti, come l'italiano)

| Termine | Inglese |
|---|---|
| `validation-status-0` | `0 — Not catalogued yet` |
| `validation-status-1` | `1 — Under accreditation — first registration` |
| `validation-status-2` | `2 — Under check, first validation or review` |
| `validation-status-3` | `3 — Partial accreditation (partial documentary checks)` |
| `validation-status-4` | `4 — Registration completed (added to the regional register)` |
| `validation-status-5` | `5 — Validated stage by stage` |
| `validation-status-6` | `6 — Complete and managed trail` |

Fonte: `lang/en.json` di forestas, chiavi `Validation: …` della scheda PDF. Salvare in Nova non aggiorna file e
indice dei sentieri: su dev e UAT lo fa il reset notturno, in produzione
`php artisan wm:resync-taxonomy-where --app=1 --outputs-only`.

- [ ] dev
- [ ] UAT
- [ ] produzione

### 2026-12-01 — Pagina «Open data» in costruzione
- Su richiesta del dev, in questo branch: pagina «Open data» (`/open-data`, `/en/open-data`) con il solo testo «Pagina
  in costruzione» / «Page under construction», creata come le altre dal passo `pagine` (`config/pagine.json`, chiave
  `open-data`, senza nid, testata da «Crediti», sottotitolo vuoto) e collegata alla voce «Open Data» del menu di
  servizio, che puntava a «#» (`config/menu.json`, italiano e inglese). `pagine.php` usa il nuovo campo `testo` per
  lingua come testo di una pagina senza nid; senza il campo, come prima, nessun testo.
- Il campo si chiama `testo`, in italiano come tutte le altre chiavi di `config/pagine.json` (`titolo`, `sottotitolo`,
  `testata_da`…): una chiave inglese in mezzo sarebbe l'unica.
- Provato in locale: `pagine` (anteprima: 2 pagine create, il resto invariato salvo 2 news da Drupal) e `applica`
  (solo la voce «Open Data» dei due menu di servizio); le due pagine rispondono 200 e il link dell'header porta lì.
- **Scartato:** una pagina creata dal pannello, che un WordPress ricreato da zero non avrebbe; un testo nel template del
  child, fuori dal flusso delle pagine.

### 2026-12-01 — Enti nel pannello del plugin, fuori dal piano
- [R10](overview.md#r10) è nato dopo il piano, che resta quello degli stati: il lavoro del child sta in `inc/entes.php`
  (voce `forestas-entes` del filtro `wmwp_data_sources`, `forestas_entes_data_refresh()`, `forestas_entes_interval()`,
  `forestas_entes_stale_after()`, niente pianificazione del child quando c'è il pannello), `inc/search.php`
  (`forestas_search_layers_ttl()`, rinnovo su `wmwp_data_config_refreshed`), test nuovo `tests/data-sources.php` e
  `tests/entes-copy.php` aggiornato (con il pannello l'evento lo pianifica il plugin, `wmwp_every_900`).
- Il child non chiede una versione minima del plugin per il pannello: con la 0.8.0 il filtro non viene letto e gli
  enti si pianificano come prima; la versione nuova del plugin entra nel sito con `WP_PACKAGE_REF` quando il branch di
  `wp-package` è su `main`.

### 2026-12-01 — Note di altri ticket nel branch
- Su richiesta del dev, il branch porta anche le note di oc:9005 e oc:9018 e la riga dell'overview di oc:9003,
  sparite dalla copia di lavoro di `wp-forestas` prima dell'inizio di questo lavoro (patch ricostruita dalla
  sessione di oc:9005). Vanno in un commit a parte, `docs(oc:9005): …`.

## Follow-up

- **Lacuna dello shard:** lo shard non pubblica l'elenco degli stati di una famiglia, quindi il child scrive la
  scala (registro) e i nomi degli stati senza sentieri (legenda). La scala sta in quattro posti (comando dello
  shard, scheda PDF, traduzioni del backend, registro del child), e ogni correzione di Forestas li tocca tutti. Da
  riportare nella pagina «Lacune dello shard», sezione degli stati.
- **Lacuna dello shard:** i termini `validation-status-*` nascono solo in italiano (manca `terms_en` nel comando),
  mentre la percorribilità ha l'inglese. Coperta per ora dall'inserimento a mano in Nova.
- **Identificatori italiani già presenti** che il lavoro ha usato senza rinominarli (refactor fuori dallo scope):
  funzioni `forestas_testo()`, `forestas_dettaglio_lingua()`, `forestas_dettaglio_indicatori()`, chiavi
  `validazione`, `validazione_tacche`, `livello`, `totale`, `etichetta`, `lingua`, `percorribilita`, variabili dei
  test (`$walk`, `$val`, `$stato_per`, `$genera`, `$riga`) e del template (`$legenda`, `$livelli`, `$chiave`).
- **Lacuna del plugin (wp-package):** l'opzione `missing` di una faccetta (`search-logic.js`, `grid.php`) non porta la
  lingua di `lang_labels`: sulla pagina inglese «0 — Non ancora catalogato» resta senza `lang="it"` quando nei risultati
  ci sono solo percorsi senza accatastamento (review finale, 01/12). Si corregge nel plugin, fuori da questo ticket.
- **Stato fuori scala** (uno stato aggiunto nello shard prima del child, es. `walkability-status-6`): il dettaglio scrive
  «0 su 5 · <nome>» e l'etichetta della riga non ha sfondo. Rischio accettato nell'overview («Sito e dati non cambiano
  nello stesso istante»); la correzione è mostrare solo il nome, senza conteggio, e uno sfondo neutro di default
  (review finale, 01/12, rimandata).

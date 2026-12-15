> Ticket: oc:9152
> Stato: approvata il 2026-12-15

# Dal dettaglio di sentieri e POI sul sito non si arriva alla loro pagina di modifica nello shard

Solo `wp-forestas`: il tasto, i riquadri dell'editor e i commenti spenti nel child `forestas-child`, l'esclusione del
codice personalizzato negli script di `docker/scripts/config/`, Portfolio e Testimonianze spenti in `config/impreza.json`. Il plugin `wp-package` e lo shard non cambiano.

## Cosa cambia

- **Riga dei tasti del dettaglio** di percorsi e POI: dopo «Condividi» c'è «Modifica» («Edit» in inglese), che apre
  in una nuova scheda il form di modifica dello stesso contenuto in Nova.
- Il tasto lo vedono tutti; chi non è entrato in Nova trova il login dello shard.
- **Codice personalizzato di Impreza fuori da `config/`**: export e apply non toccano più `custom_html_head`,
  `custom_html_body` e `custom_html` delle Theme Options, così ogni sito tiene il suo codice nell'`<head>` e nel body.
- **Editor più semplice per la redazione**: chi non amministra il sito non vede più, in articoli e pagine, i riquadri
  che rompono il template o non servono (richiesta della redazione del cliente alla call del 15/12).
- **Commenti, Portfolio e Testimonianze spenti per tutti**: spariscono dal menu della bacheca, e i commenti sono chiusi
  su tutto il sito.

## Perché

Richiesta dello scrum del 15/12: chi gestisce i contenuti, quando vede un sentiero o un POI sul sito, deve trovare
subito dove si modifica, senza cercarlo a mano in Nova; meno richieste di assistenza.

Decisioni del dialogo con il dev (15/12):

- **Sempre presente, nel child.** La webapp ha un tasto simile acceso da `WEBAPP.editing_inline_show` del
  `config.json`, ma la chiave è spenta su dev, UAT e produzione, in Nova non ha un campo (si cambia solo da database) e
  accenderla accenderebbe anche il tasto della webapp, che porta a GeoHub e non allo shard. Il tasto quindi non dipende
  da nessuna chiave e sta nel child; quando l'opzione arriverà da wm-package in Nova, si sposterà in `wp-package`.
- **Form di modifica**, non la detail view: il tasto si chiama «Modifica», e la webapp apre già il form.
- **Solo nella riga dei tasti**, di solo testo come gli altri tasti.
- **Visibile a tutti**, come detto allo scrum: chi non è entrato in Nova trova il login. Il sito non sa chi è entrato in
  Nova, e chi lavora in Nova di solito non ha un utente WordPress.

Nello stesso lavoro, su richiesta del dev (15/12): in produzione il meta tag di verifica di Google Search Console sta
in `custom_html_head` delle Theme Options, e deve restare perché Google ricontrolla la verifica nel tempo; con quei
campi vuoti in `config/impreza.json`, un apply lanciato a mano lo cancellerebbe e la proprietà si perderebbe.

## Punto di partenza

- `themes/forestas-child/wp-package/track.php` (percorsi: sentieri, itinerari, cammini) e `poi.php` sostituiscono i
  template del plugin. La riga dei tasti è `.forestas-azioni` (`track.php`: «Scarica GPX/KML/GeoJSON», «Stampa»,
  «Condividi»; `poi.php`: «Stampa», «Condividi»).
- «Stampa» è `forestas_dettaglio_stampa()` in `inc/dettaglio.php`: link `forestas-pulsante` di solo testo, nuova
  finestra annunciata allo screen reader con «(si apre in una nuova finestra)».
- Il dettaglio del plugin (`wmwp_detail_current()`) dà `type` (`track` o `poi`) e `id`, l'id numerico del contenuto
  nello shard. L'indirizzo dello shard il child lo legge già dal plugin con `wmwp_configured_api_urls()['origin']`
  (`inc/notices.php`, `inc/entes.php`).
- Nessun link verso Nova, né nel child né nel plugin. In Nova le Resource `EcTrack` ed `EcPoi` hanno l'indirizzo
  predefinito (`ec-tracks`, `ec-pois`) e Nova sta su `/nova`.

- `config/impreza.json` ha `custom_html`, `custom_html_body` e `custom_html_head` vuoti. L'apply
  (`wpf_impreza_applica()`, `docker/scripts/config/opzioni.php`) salva con `array_merge( $ora, $impreza )`: una chiave
  assente dal json lascia il valore del sito. Export, apply e ritratto escludono già gli elenchi `WPF_IMPREZA_STATO`
  e `WPF_IMPREZA_COPIE` di `docker/scripts/config/comune.php`; il README, «Configurazione versionata», dice cosa resta
  fuori da `config/`.

## Requisiti

- <a id="r1"></a>**R1** — Nel dettaglio di ogni percorso e di ogni POI, la riga dei tasti ha per ultimo, dopo
  «Condividi», un link di solo testo «Modifica» («Edit» in inglese), con la stessa resa di «Stampa» e, come
  «Stampa», `rel="nofollow noopener"`: i crawler del sito in produzione non lo seguono.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `traccia: «Modifica» verso il form di Nova` (markup con `rel="nofollow noopener"`), `traccia: «Modifica» dopo «Condividi»`, `POI in inglese: «Edit»`
- <a id="r2"></a>**R2** — Il link apre in una nuova scheda il form di modifica dello stesso contenuto in Nova, sullo
  shard da cui il sito legge i dati: `<shard>/nova/resources/ec-tracks/<id>/edit` per i percorsi,
  `<shard>/nova/resources/ec-pois/<id>/edit` per i POI.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `traccia: «Modifica» verso il form di Nova`, `POI: «Modifica» verso il form di Nova`; `uriKey()` delle Resource `EcTrack` ed `EcPoi` con tinker sullo shard locale: `ec-tracks ec-pois`; clic da entrati in Nova su dev e UAT: dopo il rilascio
- <a id="r3"></a>**R3** — Il tasto lo vedono tutti i visitatori, su ogni ambiente, senza opzioni da accendere.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `itinerario: «Modifica»`, `cammino: «Modifica»`, `traccia: «Modifica» anche con la stampa spenta`; pagine locali di un sentiero e di un POI scaricate senza accesso: il link c'è; su dev e UAT: dopo il rilascio
- <a id="r4"></a>**R4** — L'indirizzo dello shard viene dalla configurazione del plugin, mai scritto nel codice; senza
  indirizzo dello shard o senza id del contenuto il tasto non compare.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `senza shard: niente «Modifica»`, `POI senza shard: niente «Modifica»`, `traccia senza shard: niente «Modifica»`, `senza id: niente «Modifica»`
- <a id="r5"></a>**R5** — Tutto sta in `wp-forestas`: `wp-package` e lo shard non cambiano.
  - Verifica: a mano — Claude per il dev, 2026-12-15: i commit del ticket sono solo nel branch di `wp-forestas`; nessun file di `wp-package` né di `forestas` cambiato dal ticket
- <a id="r6"></a>**R6** — [UX] WCAG 2.2 AA, provato con lo screen reader: il link annuncia «(si apre in una nuova
  finestra)» come «Stampa», ha il focus visibile e un'area di clic di almeno 24×24 px.
  - Verifica: a mano — Claude per il dev, 2026-12-15: browser locale (Chromium headless), sentiero e POI in italiano e in inglese: nome accessibile calcolato dal browser, quello che legge lo screen reader, «Modifica (si apre in una nuova finestra)» / «Edit (opens in a new window)»; area 165×48 px (331×42 px a 375 px); focus visibile con il bordo scuro di 3 px; Tab da «Condividi» porta a «Modifica»
- <a id="r7"></a>**R7** — Export e apply escludono i campi di codice personalizzato delle Theme Options di Impreza
  (`custom_html_head`, `custom_html_body`, `custom_html`): `config/impreza.json` non li contiene, e un apply lascia il
  valore di ogni sito anche se un `impreza.json` vecchio li ha ancora.
  - Verifica: [custom-html.php](../../../docker/scripts/config/tests/custom-html.php) › `config/impreza.json senza il codice personalizzato`, `export: impreza.json senza il codice personalizzato`, `apply in prova: nessuna differenza sul codice personalizzato`, `apply: il codice personalizzato del sito resta`
- <a id="r8"></a>**R8** — Nell'editor di articoli e pagine, chi non ha `manage_options` non vede i riquadri che
  rompono il template o non servono alla redazione: negli articoli «Formato», «Layout pagina» e «Impostazioni
  aggiuntive» di Impreza, «Discussione», «Commenti», «Trackback», «Campi personalizzati» e «Slug»; nelle pagine gli
  stessi senza «Formato» e «Trackback». Restano tutti gli altri, «Autore» e «Riassunto» compresi; l'amministratore li
  vede tutti, salvo «Discussione», «Commenti» e «Trackback», che con [R9](#r9) non esistono più per nessuno.
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `editor, {$post_type}: riquadri nascosti`, `editor, {$post_type}: riquadri che restano`, `editor, slide: gli altri tipi non cambiano`, `amministratore, {$post_type}: tutti i riquadri`; schermata di modifica nel browser locale, da editor e da amministratore di prova, su una news e su una pagina: da editor i riquadri dell'elenco mancano anche da «Impostazioni schermata», da amministratore ci sono tutti; su dev da editor: dopo il rilascio
- <a id="r9"></a>**R9** — Commenti, Portfolio e Testimonianze sono spenti per tutti, amministratore compreso: le tre
  voci non sono nel menu della bacheca, l'icona dei commenti non è nella barra in alto, nessun tipo di contenuto
  supporta commenti e trackback, e commenti e ping sono chiusi anche sui contenuti che nel database li hanno aperti.
  Portfolio e Testimonianze si spengono dalle Theme Options di Impreza, versionate in `config/impreza.json`; i commenti
  dal child, perché WordPress non ha un'impostazione per farlo.
  - Verifica: [comments.php](../../../themes/forestas-child/tests/comments.php) › `nessun tipo con commenti o trackback`, `commenti chiusi su un articolo con i commenti aperti nel database`, `amministratore: niente «Commenti» nel menu`, `barra in alto: niente icona dei commenti`, `niente Portfolio né Testimonianze`; bacheca nel browser locale da amministratore di prova: il menu non ha Commenti, Portfolio e Testimonianze, la barra non ha l'icona dei commenti, l'editor di una news e di una pagina non ha i riquadri dei commenti, l'elenco degli articoli non ha la colonna dei commenti; su dev e UAT dopo `applica --conferma`

## Rischi

- [UX] Un visitatore senza accesso apre il login di Nova e non capisce dove è finito: accettato con [R3](#r3); il
  sito resta aperto nella sua scheda.
- Gli indirizzi `ec-tracks` ed `ec-pois` sono quelli predefiniti di Nova: se una Resource cambiasse indirizzo il link
  darebbe 404. Il test del child prova solo la stringa che costruisce: gli indirizzi si verificano dalle classi di
  Nova dello shard (tinker in locale) e a mano, entrati in Nova, su dev, UAT e in produzione dopo il rilascio.

## Out of scope

- Un campo in Nova (wm-package) per accendere il tasto da configurazione, e lo spostamento del tasto in `wp-package`
  che ne seguirà.
- Il tasto «Modifica» della webapp, che porta a GeoHub invece che allo shard.
- I permessi in Nova: chi è entrato ma non può modificare quel contenuto vede la risposta di Nova.
- I template del plugin, usati dagli altri siti.

## Moduli toccati

Previsti, tutti in `wp-forestas`:

- `themes/forestas-child/inc/dettaglio.php` — URL di modifica e markup dei due link
- `themes/forestas-child/wp-package/track.php`, `themes/forestas-child/wp-package/poi.php`
- `themes/forestas-child/style.css` — `Version` del child
- `themes/forestas-child/tests/dettaglio.php`
- `docker/scripts/config/comune.php`, `docker/scripts/config/export.php`, `docker/scripts/config/opzioni.php`,
  `docker/scripts/config/ritratto.php`, un test in `docker/scripts/config/tests/`
- `config/impreza.json` — senza i tre campi
- `README.md` — «Configurazione versionata»
- `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`
- `themes/forestas-child/inc/editor-boxes.php`, `themes/forestas-child/functions.php`,
  `themes/forestas-child/tests/editor-boxes.php`, `docs/knowledge/8759-import-delle-news-da-drupal.md` — riquadri
  dell'editor ([R8](#r8))
- `themes/forestas-child/inc/comments.php`, `themes/forestas-child/tests/comments.php`, `config/impreza.json`
  (`enable_portfolio`, `enable_testimonials`) — commenti, Portfolio e Testimonianze spenti ([R9](#r9))

In `forestas` solo il puntatore del submodule `wp-forestas`, a lavoro finito.

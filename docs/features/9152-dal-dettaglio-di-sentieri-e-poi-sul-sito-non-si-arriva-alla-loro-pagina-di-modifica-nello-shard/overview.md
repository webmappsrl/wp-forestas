> Ticket: oc:9152
> Stato: chiusa il 2026-12-15 · approvata il 2026-12-15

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
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `traccia: «Modifica» verso il form di Nova`, `POI: «Modifica» verso il form di Nova`; `uriKey()` delle Resource `EcTrack` ed `EcPoi` con tinker sullo shard locale: `ec-tracks ec-pois`; a mano — Claude per il dev, 2026-12-15: su dev, UAT e produzione, un sentiero e un POI in italiano e in inglese: il link porta al form del contenuto sullo shard dell'ambiente (`ec-tracks/517` su dev e UAT, `ec-tracks/518` in produzione; `ec-pois/248`, `249`, `250`), con `target="_blank"`, e Nova risponde con il redirect al login; a mano — il dev, 2026-12-15: clic su «Modifica» da entrato in Nova: si apre il form di modifica
- <a id="r3"></a>**R3** — Il tasto lo vedono tutti i visitatori, su ogni ambiente, senza opzioni da accendere.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `itinerario: «Modifica»`, `cammino: «Modifica»`, `traccia: «Modifica» anche con la stampa spenta`; pagine locali di un sentiero e di un POI scaricate senza accesso: il link c'è; a mano — Claude per il dev, 2026-12-15: le stesse pagine su dev, UAT e produzione (`www.sardegnasentieri.it`), scaricate senza accesso, in italiano e in inglese: il link c'è
- <a id="r4"></a>**R4** — L'indirizzo dello shard viene dalla configurazione del plugin, mai scritto nel codice; senza
  indirizzo dello shard o senza id del contenuto il tasto non compare.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `senza shard: niente «Modifica»`, `POI senza shard: niente «Modifica»`, `traccia senza shard: niente «Modifica»`, `senza id: niente «Modifica»`
- <a id="r5"></a>**R5** — Tutto sta in `wp-forestas`: `wp-package` e lo shard non cambiano.
  - Verifica: a mano — Claude per il dev, 2026-12-15: i commit del ticket sono solo nel branch di `wp-forestas`; nessun file di `wp-package` né di `forestas` cambiato dal ticket; in `forestas` solo il puntatore del submodule, in un commit a sé (forestas#120)
- <a id="r6"></a>**R6** — [UX] WCAG 2.2 AA, provato con lo screen reader: il link annuncia «(si apre in una nuova
  finestra)» come «Stampa», ha il focus visibile e un'area di clic di almeno 24×24 px.
  - Verifica: a mano — Claude per il dev, 2026-12-15: browser locale (Chromium headless), sentiero e POI in italiano e in inglese: nome accessibile calcolato dal browser, quello che legge lo screen reader, «Modifica (si apre in una nuova finestra)» / «Edit (opens in a new window)»; area 165×48 px (331×42 px a 375 px); focus visibile con il bordo scuro di 3 px; Tab da «Condividi» porta a «Modifica»
- <a id="r7"></a>**R7** — Export e apply escludono i campi di codice personalizzato delle Theme Options di Impreza
  (`custom_html_head`, `custom_html_body`, `custom_html`): `config/impreza.json` non li contiene, e un apply lascia il
  valore di ogni sito anche se un `impreza.json` vecchio li ha ancora.
  - Verifica: [custom-html.php](../../../docker/scripts/config/tests/custom-html.php) › `config/impreza.json senza il codice personalizzato`, `export: impreza.json senza il codice personalizzato`, `apply in prova: nessuna differenza sul codice personalizzato`, `apply: il codice personalizzato del sito resta`; a mano — Claude per il dev, 2026-12-15: in produzione, dopo `applica --conferma`, `custom_html_head` ha la stessa impronta md5 e la stessa lunghezza di prima e la home ha ancora il meta di Google Search Console
- <a id="r8"></a>**R8** — Nell'editor di articoli e pagine, chi non ha `manage_options` non vede i riquadri che
  rompono il template o non servono alla redazione: negli articoli «Formato», «Layout pagina» e «Impostazioni
  aggiuntive» di Impreza, «Discussione», «Commenti», «Trackback», «Campi personalizzati» e «Slug»; nelle pagine gli
  stessi senza «Formato» e «Trackback». Restano tutti gli altri, «Autore» e «Riassunto» compresi; l'amministratore li
  vede tutti, salvo «Discussione», «Commenti» e «Trackback», che con [R9](#r9) non esistono più per nessuno.
  - Verifica: [editor-boxes.php](../../../themes/forestas-child/tests/editor-boxes.php) › `editor, {$post_type}: riquadri nascosti`, `editor, {$post_type}: riquadri che restano`, `editor, slide: gli altri tipi non cambiano`, `amministratore, {$post_type}: tutti i riquadri`; schermata di modifica nel browser locale, da editor e da amministratore di prova, su una news e su una pagina: da editor i riquadri dell'elenco mancano anche da «Impostazioni schermata», da amministratore ci sono tutti; a mano — Claude per il dev, 2026-12-15: su dev, UAT e produzione, con WP-CLI e un editor e un amministratore creati solo in memoria (nessuna scrittura): all'editor mancano «Formato», «Campi personalizzati» e «Slug», all'amministratore no; i riquadri di Impreza si registrano solo nel pannello, e per loro valgono il test e la prova nel browser locale
- <a id="r9"></a>**R9** — Commenti, Portfolio e Testimonianze sono spenti per tutti, amministratore compreso: le tre
  voci non sono nel menu della bacheca, l'icona dei commenti non è nella barra in alto, nessun tipo di contenuto
  supporta commenti e trackback, e commenti e ping sono chiusi anche sui contenuti che nel database li hanno aperti.
  Portfolio e Testimonianze si spengono dalle Theme Options di Impreza, versionate in `config/impreza.json`; i commenti
  dal child, perché WordPress non ha un'impostazione per farlo.
  - Verifica: [comments.php](../../../themes/forestas-child/tests/comments.php) › `nessun tipo con commenti o trackback`, `commenti chiusi su un articolo con i commenti aperti nel database`, `amministratore: niente «Commenti» nel menu`, `barra in alto: niente icona dei commenti`, `niente Portfolio né Testimonianze`; bacheca nel browser locale da amministratore di prova: il menu non ha Commenti, Portfolio e Testimonianze, la barra non ha l'icona dei commenti, l'editor di una news e di una pagina non ha i riquadri dei commenti, l'elenco degli articoli non ha la colonna dei commenti; a mano — Claude per il dev, 2026-12-15: su dev, UAT e produzione dopo `applica --conferma`, con WP-CLI: `enable_portfolio` e `enable_testimonials` a 0, `us_portfolio` e `us_testimonial` non registrati, nessun tipo con commenti o trackback, commenti e ping chiusi, voce del menu e icona della barra agganciate per essere tolte; portfolio, testimonianze e commenti erano 0 su ogni ambiente

## Rischi

Nessuno aperto. I due previsti sono nella knowledge 8969, «Perché così»: il visitatore senza accesso che trova il
login di Nova ([R3](#r3), accettato) e gli indirizzi `ec-tracks` ed `ec-pois`, quelli predefiniti di Nova, verificati
su dev, UAT e produzione.

## Out of scope

- Un campo in Nova (wm-package) per accendere il tasto da configurazione, e lo spostamento del tasto in `wp-package`
  che ne seguirà.
- Il tasto «Modifica» della webapp, che porta a GeoHub invece che allo shard.
- I permessi in Nova: chi è entrato ma non può modificare quel contenuto vede la risposta di Nova.
- I template del plugin, usati dagli altri siti.

## Moduli toccati

In `wp-forestas` (wp-forestas#37):

- `themes/forestas-child/inc/dettaglio.php`, `themes/forestas-child/wp-package/track.php`,
  `themes/forestas-child/wp-package/poi.php`, `themes/forestas-child/tests/dettaglio.php` — tasto «Modifica»
- `docker/scripts/config/comune.php`, `docker/scripts/config/export.php`, `docker/scripts/config/opzioni.php`,
  `docker/scripts/config/ritratto.php`, `docker/scripts/config/tests/custom-html.php` — codice personalizzato di
  Impreza
- `themes/forestas-child/inc/editor-boxes.php`, `themes/forestas-child/tests/editor-boxes.php` — riquadri dell'editor
- `themes/forestas-child/inc/comments.php`, `themes/forestas-child/tests/comments.php` — commenti spenti
- `themes/forestas-child/functions.php` — i due file nuovi del child
- `config/impreza.json` — senza i tre campi del codice personalizzato, Portfolio e Testimonianze a 0
- `README.md`, `CLAUDE.md`, `docs/howto/ricreare-wordpress-da-zero.md`, `docs/knowledge/inizializzazione-wordpress.md`,
  `docs/knowledge/8759-import-delle-news-da-drupal.md`,
  `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`
- `docs/features/9152-…/` — overview, piano e note; nella chiusura anche `CLAUDE.md` (trappola delle Theme Options)

`themes/forestas-child/style.css` non è cambiato: «Modifica» usa la classe di «Stampa» (notes.md, «Decisioni»).

In `forestas` solo il puntatore del submodule `wp-forestas` (forestas#120, poi in `main` con forestas#121).

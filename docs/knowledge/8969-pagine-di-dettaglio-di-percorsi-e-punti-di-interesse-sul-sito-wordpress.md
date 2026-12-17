# Pagine di dettaglio di percorsi e punti di interesse

> Lavoro d'origine: oc:8969. Artefatti in `docs/features/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress/`.
> Percorribilità, avviso, breadcrumb e POI come la Tavola 7: oc:9000, artefatti in
> `docs/features/9000-sito-wordpress-percorribilita-e-avvisi-dei-sentieri-dai-dati-dello-shard/`.
> Link «[modifica]» verso Nova: oc:9152, artefatti in
> `docs/features/9152-dal-dettaglio-di-sentieri-e-poi-sul-sito-non-si-arriva-alla-loro-pagina-di-modifica-nello-shard/`.
> Link correlati: oc:9163, artefatti in
> `docs/features/9163-gli-url-correlati-della-traccia-non-arrivano-al-sito-wordpress/`.
> Pulsanti del sito sopra la mappa interattiva: oc:9233, artefatti in
> `docs/features/9233-scala-visualizzazione-su-mappa-interattiva/`.
> Icone di attività e avvertenze: oc:9237, artefatti in `docs/features/9237-icone-attivita-e-avvertenze/`.
> La parte generica (indirizzi, indice, lettura del JSON, SEO, mappa) è del plugin `wp-package`: il suo `README.md` e la
> sua pagina `docs/knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md`.

## Come funziona oggi

Sentieri, itinerari, cammini e punti di interesse dello shard hanno una pagina sul sito senza post in WordPress:
`/sentiero/<slug>/`, `/itinerario/…`, `/cammino/…` (base dal `route-type`) e `/punti-di-interesse/<slug>/` (sotto la
pagina «Punti di interesse», chiave `da-vedere` di `config/pagine.json`, che ha preso il posto di «Da vedere»: `/da-vedere/`
porta lì con un 301). Il plugin risolve l'indirizzo e legge il JSON; il child disegna la pagina secondo le Tavole 3, 4, 5
e 7 del wireframe di oc:8783.

- **Codice.** `themes/forestas-child/wp-package/track.php` e `poi.php` sostituiscono i template del plugin;
  `inc/dettaglio.php` trasforma il JSON nei dati di ogni sezione (tipo e colori, indicatori, «Sentiero per tutti»,
  gruppi dei dati, enti, correlati, mappa, allegati) e passa al plugin la chiave stabile (`forestas_dettaglio_nid()`
  sul filtro `wmwp_detail_source`: il nid di Drupal, `sardegnasentieri_id`). CSS e JS in `assets/css/dettaglio.css` e
  `assets/js/dettaglio.js`, caricati solo sui dettagli; `wp-package/card.php` dà alla ricerca la stessa card dei post.
- **Indirizzi stabili** (oc:8983, plugin 0.3.0): per Forestas la chiave con cui il plugin riconosce gli elementi, e
  con cui decide fra gli omonimi chi tiene l'indirizzo senza suffisso, è il nid di Drupal; i contenuti creati in Nova,
  senza nid, li riconosce dall'id dello shard. Come funzionano doppioni, storico dei percorsi e 301: README e pagina di
  conoscenza 8969 del plugin. Le correzioni a mano si fanno con `wp wmwp detail-paths`.
- **Testo alternativo delle foto** (oc:9120): dalla didascalia dello shard, scartata quando è solo il nome del file
  (`IMG_20230618_105138`, `DSC_9009`: `forestas_foto_alt()`), che lo screen reader leggerebbe lettera per lettera. La
  testata resta allora con la foto decorativa; nella galleria la foto sta dentro il link che la apre grande, che prende
  «Foto N di M» (`forestas_galleria_alt()`). Nella finestra della foto grande la didascalia resta quella dello shard:
  la lightbox la copia dalla didascalia nascosta sotto ogni foto, dove un nome di file ha `aria-hidden="true"` e lo
  screen reader non lo legge (oc:9135).
- **Autore ed ente nella didascalia nascosta** (oc:9135, prova con VoiceOver): l'autore porta uno spazio in fondo
  (`forestas_gallery_author()`, vuoto se l'autore manca, perché la lightbox scrive «Foto di:» solo con
  `.auth:not(:empty)`) e il contenitore ha `white-space: nowrap`. Senza le due cose Safari scarta lo spazio fra
  `<em class="auth">` e `<em class="cred">` e VoiceOver legge autore ed ente come una parola sola; uno spazio fra i due
  `<em>` non basta, nemmeno `&nbsp;`. Vale per le gallerie dei dettagli, delle pagine e news e degli enti.
- **Simbolo «▾» dei pulsanti** di tappe e gruppi di dati: lo scrive il CSS con il testo alternativo vuoto
  (`content: "▾" / ""`), se no VoiceOver lo legge nel nome del pulsante.
- **«Credits foto» della testata** (oc:9190): è il pulsante unico del plugin (`wmwp_photo_credits_html()`), lo stesso
  delle pagine statiche, degli enti, dei «da sapere» e della mappa delle aree; il child gli dà solo l'aspetto di Drupal
  (`.wmwp-credits*` in `style.css`) e i valori, autore e crediti della foto principale dello shard.
- **Dati letti dal plugin** (oc:9000, plugin 0.5.0): Blocchi Dettaglio, galleria, POI correlati, dati tecnici,
  luoghi, tipo del POI, percorribilità (`wmwp_walkability()`) e avviso (`wmwp_track_notice()`); il child li disegna e
  con un plugin più vecchio degrada (`forestas_plugin_ready()`). Fascia della percorribilità e indicatori a tacche
  seguono il registro degli stati del plugin: pagina di conoscenza di oc:9000.
- **File v1 della traccia** (oc:9000, scrum del 19/11): il child sceglie `v1` con `wmwp_track_json_version`, e il
  plugin legge `tracks/v1/<id>.json`, con ripiego sul file senza versione dove lo shard non la scrive.
- **Allegati** (Tavola 3, nota 17): elenco di link, uno per riga, con il titolo dello shard; dopo il titolo l'icona del
  file e il formato preso dall'estensione dell'indirizzo (`forestas_detail_file_format()`), come `file-link` del tema
  Drupal, senza la dimensione che lo shard non dà (oc:9105). La sezione c'è solo se l'elemento ha file.
- **Attività e avvertenze** (oc:9237): nella sezione «Attività e avvertenze» la tabella delle difficoltà, le attività in blu e le
  avvertenze in rosso, una riga per voce con l'icona nel cerchio. I termini e l'HTML dell'elenco sono del plugin
  (`wmwp_detail_terms()`, `wmwp_term_list()`, 0.16.0); il child ci mette titoli, maiuscola iniziale (`forestas_detail_terms()`) e
  stile (`.wm-terms` in `dettaglio.css`). L'icona è quella che il termine ha in Nova, dal set dello shard; se manca, il cerchio
  resta vuoto. Con un plugin più vecchio le avvertenze tornano nella frase con le virgole (`forestas_term_lists_ready()`).
  Per cambiare un'icona: [howto](../howto/cambiare-le-icone-di-attivita-e-avvertenze.md).
- **Collegamenti** (oc:9163): i link correlati del catasto, in percorsi e POI, sotto «Allegati» e anche senza allegati.
  Vengono da `properties.related_url` (campo «Related URL» di Nova, etichetta → indirizzo), che sta fuori da
  `properties.forestas`. `forestas_related_links()` li legge per percorsi, POI ed enti, `forestas_detail_links_html()`
  scrive l'elenco. Il campo ha una lingua sola: nella pagina inglese le etichette restano in italiano, con `lang="it"`.
  Senza link la sezione non c'è. Un import da Sardegna Sentieri riscrive il campo con i link di Drupal.
- **Breadcrumb** «Home › <elenco del tipo> › nome» sotto la testata (`forestas_dettaglio_percorso()`): la voce di mezzo
  ha il nome della voce del menu principale che porta all'elenco (`forestas_voce_menu_principale()`).
- **POI** (Tavola 7): etichetta del tipo magenta con il testo bianco come le altre; la tipologia è il primo tipo che
  non sia l'area sosta; «Il punto in breve» con Quota (`properties.ele` del DEM, solo quando c'è) e «Area sosta
  attrezzata» (tipo `equipped-rest-area`); poi descrizione, galleria, «Percorsi correlati» (i percorsi entro 1 km
  dallo shard) e «Punti di interesse correlati» (`forestas.related_pois`, i correlati di Drupal, senza tipo).
- **«Segnala» solo nei sentieri** (oc:9135): nella riga di azioni dei sentieri un link «Segnala»
  (`rel="nofollow"`, nome accessibile «Segnala un problema») porta alla pagina Segnalazioni con il sentiero già scelto
  (`forestas_form_track_url()` in `inc/form-pages.php`), che nel form è fisso; non c'è senza il form nello schema dello
  shard, senza la pagina o con un `wp-package` senza le funzioni del form (`forestas_report_link_html()` in
  `inc/segnalazioni.php`, guida in `docs/howto/pagina-segnalazioni.md`). «Stampa» è tornato con oc:9018, quando la stampa
  dell'app è accesa (knowledge 9018).
- **Recensioni solo nei sentieri** (oc:9179, `inc/recensioni.php`): stelle e numero nella testata, che portano alla
  sezione «Opinioni e recensioni» in fondo alla colonna, e lì «Scrivi una recensione» con il sentiero fisso nel form. I
  dati sono di `wmwp_reviews()` del plugin. Tutto si accende quando lo schema dello shard ha il form `recensione`: prima,
  la scheda resta com'era. Una recensione può non avere la valutazione generale: la testata dice solo il numero, senza
  stelle vuote. «Non disponibili» (lo shard non risponde) non è «nessuna recensione»: la testata tace. Guida in
  `docs/howto/pagina-recensioni.md`.
- **Arrivo con un'ancora nell'indirizzo** (oc:9179, `assets/js/dettaglio.js`): Impreza porta la sezione a filo della
  finestra, e header e testata compatta ne coprono il titolo. Lo script la rimette sotto, 300 ms dopo il `load`.
- **«[modifica]»** (oc:9152): nella breadcrumb di percorsi e POI, subito dopo il nome, con lo stile di Wikipedia
  (`.forestas-edit-link`: minuscolo, fra parentesi quadre che lo screen reader non legge). Apre in una nuova finestra
  il form di modifica dello stesso elemento in Nova, sullo shard da cui il sito legge i dati:
  `<shard>/nova/resources/ec-tracks/<id>/edit` per i percorsi, `…/ec-pois/<id>/edit` per i POI
  (`forestas_detail_edit_link()`, l'indirizzo dello shard da `wmwp_configured_api_urls()` del plugin). Ha
  `rel="nofollow noopener"` (i crawler non lo seguono) e l'avviso della nuova finestra per lo screen reader.
  Senza shard configurato o senza id non compare.
- **Pagina «Mappa interattiva»** (`inc/pagine-statiche.php`, `forestas_mappa_url()`): iframe della webapp dello shard
  dell'ambiente (`wmwp_webapp_url()` del plugin), con il focus sull'elemento da «Vedi sulla mappa interattiva»
  (`?track=<id>`, `?poi=<id>`) o con un layer aperto dal pulsante delle aree della home (`?layer=<id>`, oc:9005).
- **I pulsanti fissi del sito sulla «Mappa interattiva»** (oc:9233), icona di accessibilità (AccessiYes) e pulsante delle
  preferenze dei cookie (iubenda). Solo CSS, in `style.css`:
  - A mappa espansa stanno in una fascia bianca sotto la mappa, alta come quella in fondo al footer. L'altezza è una variabile
    sola per tutti e due, `--forestas-fixed-buttons-space` (88px, 80px fino a 600px): se un pulsante cresce, si cambia lì. Quello
    dei cookie è alto 38px, misura scritta anche nel calcolo che lo centra.
  - A mappa normale l'icona resta dov'è nel resto del sito e copre la scala: deciso dal dev, per non togliere 88px alla mappa.
    Il pulsante dei cookie si sposta sotto lo zoom su computer e tablet, sopra «inquadra» e «la mia posizione» sul telefono.
  - Cosa può farle invecchiare: la webapp sposta i suoi comandi (le misure a mappa normale vanno riviste, nessun test se ne
    accorge), iubenda cambia le sue classi o Impreza quelle di «torna su» (il pulsante dei cookie torna al 75% della finestra).
  - La webapp cambia con il dispositivo (trappola nel `CLAUDE.md`). La scala coperta dalla barra laterale aperta è dentro
    la webapp e da qui non si corregge.
- **Icone delle tipologie di disabilità** dal set IcoMoon dello shard (`wmwp_icon_svg()`), che le prende dai termini
  `inclusivity-disabilities-*` (`txn-disability-motor`, `-sensory`, `-cognitive`).
- **Righe senza dato nascoste** (anteprima per Forestas del 03/12, prima nel CSS aggiuntivo del Customizer di dev, UAT e
  produzione, ora in fondo a `themes/forestas-child/style.css`, oc:9135): «Data di accatastamento» nella tabella «Catasto» dei
  sentieri, «Gestore» e «Iscrizione al Registro» in «Il cammino, in sintesi». Il dato non esiste in nessuna fonte
  (Drupal, shard, registro). Le righe si scelgono per posizione (`wm-gr-2` + `tr:last-child`, `nth-child(2)` e `(3)`):
  cambiando l'ordine delle righe in `inc/dettaglio.php` o in `wp-package/track.php` va cambiato anche il CSS. Quando
  il dato arriva si toglie il selettore della sua riga, con il suo controllo in `tests/dettaglio.php`: le righe sono
  ancora stampate, e le altre restano nascoste.
- **Test.** `themes/forestas-child/tests/dettaglio.php`, con `wp eval-file` nel container.

## Perché così

- **Le tavole decidono, Drupal dove le tavole tacciono.** Ordine delle sezioni, gruppi dei dati (sentiero Percorso,
  Misure, Catasto; itinerario Percorso e Misure; cammino Misure e Stato), indicatori: dalle tavole. Dove il wireframe
  non dice, il sito attuale: partenza e arrivo sulla mappa come la mappa di GeoHub (cerchio verde, bandiera a scacchi,
  negli anelli solo la partenza), «Maggiori info» accanto al grado di difficoltà e alla validazione verso le pagine che
  Drupal linka (nodo 1102, «gradi di difficoltà», e nodo 87, Note legali, che spiegano i livelli 0-6), frecce della
  lightbox.
- **Collegamenti come sul sito Drupal, tranne la nuova finestra** (oc:9163): nel wireframe la sezione non c'è, quindi
  posto, freccia nel colore del tipo (`--wm-c`) ed etichetta intera vengono da `field--field-collegamenti` del tema
  Drupal e dalla vista `full` di itinerari e POI. Intera è anche negli enti, dove
  la freccia è arancio; news ed eventi la tagliano a 80 caratteri (`FORESTAS_COLLEGAMENTO_MAX`), come Drupal per le
  news. Lo shard mandava già il campo: non serve aggiungerlo a `properties.forestas`.
- **Collegamenti e allegati in una nuova finestra, in tutto il sito** (oc:9163, deciso dal dev): gli allegati ovunque, i
  collegamenti in percorsi, POI, enti, news ed eventi. Su Drupal i collegamenti si aprivano nella stessa scheda e gli
  allegati avevano `download`: qui è tolto, perché sui file del sito vince su `target="_blank"` e li fa scaricare. Il
  link con la freccia lo scrive solo `forestas_arrow_link()`, l'avviso per lo screen reader solo
  `forestas_new_window_note()` (`inc/contenuti.php`).
- **Itinerario senza Segnala e recensioni**: l'itinerario non è nel catasto (call del 02/11); la Tavola 4 ha
  «Segnala» e le recensioni, ma su Drupal le segnalazioni sono solo dei sentieri. Con oc:9000 segnalazioni e
  recensioni erano state tolte da tutti i dettagli per il primo rilascio; con oc:9135 «Segnala» e con oc:9179 le
  recensioni sono tornati nei soli sentieri. La fascia «Avviso» compare anche sugli itinerari, perché
  `api/v1/avvisi` include i loro avvisi.
- **«Segnala» porta alla pagina del form, non apre un modulo sotto la riga** (oc:9135): il wireframe apriva il modulo
  sotto la riga di azioni; il dev il 14/12 ha scelto la pagina Segnalazioni con il sentiero già scelto, come fa Drupal,
  così lo script di reCAPTCHA si carica solo sulla pagina del form e non in ogni dettaglio.
- **Segnaposto dichiarati** («Dato non ancora disponibile») per i dati che lo shard non ha ancora, come la data di
  accatastamento: occupano lo spazio del componente finito, così il layout non cambia quando il dato arriva. Avviso e
  percorribilità vengono dal dato vero da oc:9000.
- **Gruppi dei dati chiusi da aprire** (pattern «disclosure», come il roadbook; script e stile comuni in
  [Accordion dei contenuti](9197-accordion-dei-contenuti.md)): titolo `h3` con il pulsante, tabella
  con il nome dal titolo, tutto aperto senza JavaScript; gli Enti aperti se ce n'è uno solo. Il triangolino «▾», qui e
  nel roadbook, ha il testo alternativo vuoto (`content: "▾" / ""`), altrimenti VoiceOver lo legge (oc:9163).
- **Su mobile la mappa sale dopo i pulsanti, spostata nel DOM** e non solo a vista: Tab e screen reader seguono
  l'ordine che si vede.
- **Pulsanti senza funzione tolti dal markup, non nascosti con il CSS** (oc:9000): lo screen reader non trova un
  pulsante che non fa niente; un commento nel template dice dove rimetterli.
- **Tacche nascoste allo screen reader** (oc:9000): il testo sotto dice già livello e stato («3 su 4, Parzialmente
  percorribile»), e l'immagine con la stessa frase lo faceva leggere due volte; il «·» visibile si legge come virgola.
- **Nome della voce del menu nella breadcrumb, non il titolo della pagina** (oc:9000): allora la pagina dei POI si
  intitolava «Da vedere», perché il titolo arrivava dalla sincronizzazione con Drupal, mentre il menu diceva «Punti di
  interesse». Da oc:9003 le pagine si intitolano come le voci del menu («Punti di interesse», «Itinerari»: `titolo` in
  `config/pagine.json`); la voce del menu resta la fonte della breadcrumb.
- **«Percorsi correlati» anche nel POI** (oc:9000): percorsi vicini al POI e percorsi correlati della traccia si
  calcolano tutti e due per vicinanza, quindi un'etichetta sola.
- **Pagina «Mappa interattiva» più alta di Drupal**: «Espandi la mappa» sta nella riga del percorso invece che in una
  barra di 88px; differenza voluta, decisa dal dev.
- **Una fascia sotto la mappa espansa, non l'icona più in alto** (oc:9233): sopra la scala l'icona copriva i contenuti della
  barra laterale della webapp.
- **Avvertenze tutte rosse, attività tutte blu** (oc:9237): i colori sono quelli del vecchio sito. Lo shard non distingue
  avvertenze e pericoli, quindi non c'è un secondo colore.
- **Attività e difficoltà mostrate come sono nello shard** (oc:9237): un sentiero può avere una difficoltà senza la sua attività; la
  pagina non deduce l'una dall'altra, il dato si corregge in Nova.
- **Icone dal set dello shard, non dal package**: il set si carica da `/icons-upload` dello shard e i termini lo usano
  per nome; il package non si tocca per i dati di uno shard.
- **Il nid resta la chiave anche dopo lo spegnimento di Drupal** (oc:8983): l'import lo salva nello shard (per le
  tracce in `properties->sardegnasentieri_id`, per i POI in `properties->forestas->sardegnasentieri_id`), quindi gli
  elementi importati lo tengono per sempre. L'id dei contenuti creati dopo non si rinumera, perché il reset notturno
  con `RESTART IDENTITY` gira solo dove `SARDEGNASENTIERI_DAILY_RESET` è acceso, e nell'ordine degli omonimi i nuovi
  vengono dopo i nid, quindi non tolgono l'indirizzo a chi c'era.

- **«Modifica» lo vedono tutti, e porta al form** (oc:9152, decisione del 15/12): chi è entrato in Nova modifica
  subito; chi non lo è trova il login di Nova, che dopo l'accesso lo riporta al form (`redirect()->intended()`). Cosa
  può modificare lo decidono i permessi di Nova, che questo lavoro non tocca. Nascondere il tasto ai visitatori non si
  può: il sito non sa chi è entrato nello shard, che sta su un altro dominio. Il form e non la detail view, perché lo scopo è correggere un dato visto sul sito.
- **«Modifica» sta nel child, non nel plugin** (oc:9152): nessuna opzione del `config.json` lo accende.
  `WEBAPP.editing_inline_show` esiste, ma nessuna Resource di Nova ha un campo per cambiarlo, e il tasto «Modifica»
  della webapp porta a GeoHub, non allo shard. Quando l'opzione arriverà in Nova da wm-package, il tasto si sposta in
  `wp-package` e la segue.
- **Gli indirizzi di Nova sono quelli predefiniti** (oc:9152): `ec-tracks` ed `ec-pois` sono gli `uriKey()` delle
  Resource `EcTrack` ed `EcPoi` dello shard, che non li cambiano. Se uno shard li cambiasse, il tasto darebbe 404, e
  il test del child non se ne accorgerebbe, perché prova solo la stringa che costruisce. Si verificano con tinker
  sullo shard e con un clic da entrati in Nova su ogni ambiente.

## Messa in opera

L'elenco dei passi è nella howto `docs/howto/ricreare-wordpress-da-zero.md` («Prima di cominciare» e «Verifiche») e
nel Passo 5 del Task 6 del piano. Tre cose da sapere:

- con `WP_PACKAGE_REF` a un commit del plugin senza oc:8969 i dettagli si spengono in silenzio (i template controllano
  che le funzioni del plugin esistano), mentre «Punti di interesse» è già rinominata;
- le icone `txn-disability-*` si **aggiungono** al set che lo shard dell'ambiente ha già, mai al posto suo: il set è lo
  stesso che usano Nova e l'app (script in
  `docs/features/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress/icone/`, con il
  controllo che non se ne perda nessuna);
- prima che un ambiente passi a `wp-package` 0.3.0, le tracce nell'Elasticsearch dello shard devono avere
  `sardegnasentieri_id`: altrimenti al primo giro il plugin le registra con l'id e, quando il nid arriva, gli omonimi
  possono scambiarsi l'indirizzo (oc:8983). Controllo e comando nella howto, «Prima di cominciare».

## Come ci siamo arrivati

- **Etichetta del tipo del POI bianca con il testo magenta** (oc:8969, superata da oc:9000): la guida del wireframe
  diceva «tipologia in etichetta bianca su #B7127F (6,16:1)», cioè testo bianco su magenta; il CSS della Tavola 7
  (`.tipo.pt`) lo conferma.
- **Tipologia del POI = primo tipo** (oc:8969, superata da oc:9000): su Perda Liana il primo tipo è «Area sosta
  attrezzata», che ora ha la sua riga nel riquadro.
- **Breadcrumb con il titolo della pagina d'elenco** (oc:9000, superata lo stesso giorno): dava «Da vedere».

- Le API del dettaglio sono cresciute insieme a queste pagine (oc:8959): enti per ruolo in `organizations`, percorsi
  vicini dei POI calcolati per vicinanza, `layer_name` per il nome del cammino, il nid di Drupal per la chiave stabile.
  La distanza fra due percorsi correlati è stata scartata: né il sito attuale né il wireframe la mostrano.

# Mettere in opera la home su dev e UAT

Procedura per portare su un sito WordPress già installato (dev, UAT) il lavoro di oc:9005 (la home della tav. 1 in
italiano e in inglese, le slide importate da Drupal, il riquadro «Contenuti della home») e quello di oc:9091 (catasto e
catalogo dai box della `HOME` in Nova, passo 6). Si fa una volta sola, dopo il merge. Su dev subito; su UAT dopo il
merge di `develop` in `main`, che porta insieme il plugin aggiornato (UAT al 27/11 ha un plugin precedente a oc:9018).
Per un sito ricreato da zero vale [ricreare-wordpress-da-zero.md](ricreare-wordpress-da-zero.md).

1. **Plugin.** La home vuole `wp-package` 0.8.0 (conteggi, POI scelti, mappa delle aree), catasto e catalogo la 0.10.0
   (`wmwp_app_home_scroll()`, oc:9091): `WP_PACKAGE_REF` di `docker/scripts/init-wordpress.sh` all'hash del plugin dopo
   il suo merge, poi `scripts/wordpress-up.sh` di forestas, che il deploy automatico lancia da solo quando cambia il
   puntatore di `wp-forestas`. Il controllo è `.wpf-ref` del plugin nel container. Con un plugin più vecchio della 0.8.0
   la home mostra solo avvisi, slider, ricerca, mappa interattiva e ultimi contenuti; con uno fra la 0.8.0 e la 0.10.0
   mancano solo catasto e catalogo. In tutti e due i casi non va in errore. L'hash deve essere quello del merge del
   branch di oc:9005 del plugin, non un commit intermedio della 0.8.0: la versione resta 0.8.0, ma solo il merge ha
   `wmwp_poi_names()` (senza, il campo «POI in evidenza» del pannello non compare) e il ricalcolo dei conteggi quando il
   tema aggiunge una regola (senza, lo stato della rete può restare senza i tre numeri). La soglia di versione del child
   non se ne accorge.
2. **Apply delle impostazioni.** `bin/wordpress-config.sh applica` mostra le differenze del rilascio (le slide
   traducibili in WPML, `custom_posts_sync_option`), poi `applica --conferma`. Va fatto prima del passo 4: senza, le slide
   inglesi nascerebbero scollegate dall'italiano.
3. **Pagina Home.** `bin/wordpress-config.sh applica --pagine`: la Home italiana passa dalla demo di Impreza allo
   shortcode `[forestas_home]` e nasce la Home inglese; poi `applica --pagine --conferma`. Senza `--pagine` l'apply non
   tocca le pagine, che sono della redazione. Da questo momento `/en/` non rimanda più a `/`.
4. **Slide.** `bin/wordpress-config.sh pagine`: in anteprima le righe `SLIDE`, 4 «creata» in italiano e 2 in inglese;
   la prima volta anche qualche «da sapere» o news «aggiornata», perché la riscrittura dei link verso le pagine delle
   tipologie (`/sentieri-per-attivita/<tid>`, `/taxonomy/term/<tid>`) cambia anche i loro testi; poi `pagine --conferma`. Su UAT lontano dal reload della copia Drupal delle 10:00. Senza questo passo le slide
   arrivano con la sincronizzazione notturna, e fino ad allora la home non ha lo slider.
5. **Conteggi e POI.** Il plugin calcola conteggi e POI della home dalle copie al rebuild orario dell'indice dei
   dettagli; per averli subito, `docker exec -u www-data wordpress-<APP_NAME> wp --path=/var/www/html eval
   'wmwp_detail_index( true );'`. I path della mappa delle aree si preparano alla prima pagina che legge gli overlay del
   `config.json`: per averli subito basta aprire la home.
6. **Box della home in Nova** (oc:9091). Nova dello shard, App → Home: un box `horizontal_scroll` `activities` con le
   attività del catasto nell'ordine voluto, con titolo per lingua e immagine per elemento; subito sotto un box
   `horizontal_scroll` della famiglia `itinerary-type` con le tipologie del catalogo e il `Title` vuoto (valgono i nomi
   dei termini). Elementi, ordine e nomi della tav. 1 sono in
   [R8 di oc:9091](../features/9091-wp-forestas-i-caroselli-della-home-vanno-aggiornati-agli-horizontal-scroll-del-config-json/overview.md#r8).
   Senza un box la sua sezione non compare. Dopo il salvataggio il `config.json` su AWS, quello che il sito legge
   (l'indirizzo lo stampa `wp eval 'echo wmwp_app_config_url();'`), deve avere i due box:
   `curl -s <aws_api>/<app>/config.json | jq '[.HOME[] | select(.box_type=="horizontal_scroll") | .item_type]'`. Se
   resta quello di prima (sul dev è successo il 02/12),
   `curl -s https://<shard>/api/app/webmapp/<app>/base-config.json > /dev/null` lo riscrive su AWS. Poi basta aprire
   una pagina del sito: la prima che usa il `config.json` lo rinnova con una richiesta condizionale (oc:9128). Si
   cancella anche il meta dell'ordine di prima, che nessuno legge più:
   `wp post meta delete $(wp option get page_on_front) _forestas_home_card_order`.
7. **Controllo.**
   - `/` e `/en/` rispondono 200 con tutte le sezioni: slider, ricerca, stato della rete, aree, mappa interattiva,
     catasto e catalogo (con le card dei box del passo 6, nel loro ordine), punti di interesse, ultimi contenuti; la
     fascia degli avvisi c'è solo se ci sono avvisi (su dev e UAT si perdono ogni mattina col reset delle 06:00);
   - nella pagina Home del pannello c'è il riquadro «Contenuti della home»; un testo scritto lì compare in home, e
     svuotato torna quello della tavola;
   - `bin/wordpress-config.sh esporta` seguito da `git diff config/` non mostra i meta `_forestas_home_*`;
   - nel log di PHP non ci sono righe nuove che cominciano con `WP Package:`.

## Da sapere

- **Card e ordine dei due caroselli** si decidono in Nova, App → Home, nei box `horizontal_scroll` `activities` e
  `itinerary-type`: elementi, ordine, titolo per lingua e immagine, per tutte e due le lingue (oc:9091). Il sito li
  prende dal `config.json` su AWS alla prima pagina dopo il salvataggio, con una richiesta condizionale (oc:9128).
  Un'attività o una tipologia nuova dello shard compare sul sito solo quando la si aggiunge al box. Un titolo vuoto
  prende il nome del filtro o del termine; un'immagine vuota o che non si carica lascia il segnaposto.
- **Gli ultimi contenuti in evidenza** si scelgono nello stesso riquadro, tendina «Ultimi contenuti in evidenza»: una
  card per tipo (predefinita) oppure i quattro più recenti di qualunque tipo, per data di pubblicazione. Vale anche per
  la home inglese.

- **I POI in evidenza** si scelgono nello stesso riquadro, campo «POI in evidenza» del gruppo «Punti di interesse»:
  fino a 5, cercati per nome, nell'ordine della home (il primo è la card grande), con «Su», «Giù» e «Togli». I posti
  vuoti si riempiono da soli con i POI più recenti. Vale anche per la home inglese. La scelta va rifatta su ogni
  ambiente: sta nel database di WordPress, e gli id dei POI sono quelli dello shard di quell'ambiente.
- **Il 301 di `/en/` resta nei browser.** Prima della Home inglese `/en/` rispondeva 301 verso `/`, e un 301 il browser
  lo ricorda: chi aveva già aperto `/en/` (team, cliente) lo apre in una finestra anonima o svuota la cache.
- **I km dei caroselli sono la somma delle lunghezze dei percorsi** nella copia delle tracce del plugin. Se l'indice
  dello shard dà 0 (su dev e UAT il 27/11) le card mostrano solo il numero di percorsi, e i km compaiono da soli al
  rebuild orario dopo che l'indice li ha.
- **Le slide importate si modificano su Drupal** finché la sincronizzazione è accesa: una modifica fatta nel pannello
  torna com'era al giro successivo (lo dice l'editor della slide). Una slide creata nel pannello invece resta.

## Tornare indietro

Togliere il codice non toglie i dati: restano la Home inglese, le slide e i meta `_forestas_home_*` della Home.
- Home inglese: si cancella con `wpf_wpml_cancella_post` (da WP-CLI WPML non toglie la riga di traduzione), poi `/en/`
  torna a rimandare a `/`.
- Slide: `wp post delete $(wp post list --post_type=slide --format=ids) --force`.
- Home italiana: `config/post.json` della versione precedente e `applica --pagine --conferma`.
- Plugin e child tornano indietro insieme: il child con la home chiama le funzioni del plugin 0.8.0, ma le sezioni che
  le usano si spengono da sole con un plugin più vecchio. Il child di oc:9091 con un plugin precedente alla 0.10.0 non
  mostra catasto e catalogo. Un child precedente a oc:9091 torna all'ordine della tavola, perché il meta
  `_forestas_home_card_order` è stato cancellato al passo 6.

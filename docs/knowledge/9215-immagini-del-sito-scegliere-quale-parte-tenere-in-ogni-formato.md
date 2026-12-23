# Parte da vedere delle foto della libreria

> Lavoro d'origine: oc:9215. Artefatti in `docs/features/9215-immagini-del-sito-scegliere-quale-parte-tenere-in-ogni-formato/`.

## Come funziona oggi

- **Per la redazione:** nei dettagli di una foto della libreria «Scegli la parte da vedere» apre una finestra con la foto
  intera e le anteprime. Un punto e un ingrandimento valgono per tutti i formati, e ognuno si può correggere da solo. La
  scelta è della foto: vale ovunque il sito la usa, in italiano e in inglese. Il file non cambia mai.
- **Formati:** card, testata, slide della home, riquadro panoramico della home, galleria. L'elenco, con le forme delle
  anteprime e le zone coperte dal testo, è `forestas_framing_formats()` in `inc/image-framing.php`.
- **Dato:** meta `_forestas_image_framing` sulla foto nella lingua predefinita:
  `[ 'common' => [ x, y, zoom ], 'formats' => [ formato => [ x, y, zoom ] ] ]`, con `x` e `y` da 0 a 100 e `zoom` da 1 a 4.
  Senza meta la foto è al centro, come prima di oc:9215. Sta solo nel database: `esporta`, `applica` e la sincronizzazione
  da Drupal non la vedono, e una scelta fatta su UAT non passa in produzione.
- **Stampa:** `forestas_framed_image( $id, $formato, $misura, $attributi )`. Lo stile in linea lo dà
  `wmwp_image_framing_style()` di `wp-package` (dalla 0.15.0, README «Parte di una foto da tenere»); con un plugin più vecchio la
  foto resta al centro, senza errori. Ingrandita, la foto usa il file intero e perde `srcset`. Nei risultati della ricerca
  la disegna il plugin, dal campo `image.framing` di `forestas_search_card()`.
- **Pannello:** la finestra è in `assets/js/image-framing.js`, la rotta `forestas/v1/image-framing/<id>` in
  `inc/image-framing-admin.php`. Leggere e salvare chiede `edit_post` sulla foto e sul suo originale.
- **«In uso»:** `forestas_framing_usage()` conta news, eventi, «Da sapere», pagine, slide, tipologie e riquadri della home,
  bozze e programmati compresi. Un contenuto e la sua traduzione valgono uno. Una pagina conta solo dove la sua foto si vede.
- **Campi della foto:** taglio sul sito, titolo, autore, credits, testo alternativo, URL del file; «Categorie media» resta in
  fondo. L'ordine lo dà `assets/js/photo-details.js` (`inc/photo-details-admin.php`); nella pagina della foto titolo e URL
  restano dove li mette WordPress. Didascalia e descrizione sono nascoste con il CSS per ogni file della libreria, documenti
  compresi, e restano nella pagina: salvando non si perde quello che c'è già scritto.
- **Cosa non tocca:** le foto dello shard (percorsi, punti di interesse, aree, enti), la foto grande aperta dalla galleria e
  le foto dentro un testo. «Modifica immagine» di WordPress ritaglia invece il file davvero, e il punto resta alla stessa
  percentuale: dopo va ricontrollato.

## Perché così

- **Un punto, non un rettangolo** (oc:9215): il riquadro cambia forma con lo schermo e con il testo. Con la posizione in
  percentuale il punto al 30% della foto sta al 30% del riquadro, quindi si vede a ogni larghezza.
- **Una scelta comune più le correzioni** (oc:9215): su Drupal la redazione rifaceva quasi la stessa scelta nei tre formati (testata
  e slide simili in 9 foto su 10), ma a volte servivano diverse.
- **Codice nostro, non un plugin** (oc:9215): quelli guardati hanno un punto solo per tutti i formati, o un rettangolo per
  formato.
- **Stile sulla singola foto, non sul riquadro** (oc:9215): card e testate mostrano anche foto dello shard, che si
  sposterebbero.
- **`scale`, non `transform`** (oc:9215): `transform` lo usano già le card al passaggio del mouse.
- **`overflow: clip` nei riquadri** (oc:9215; `hidden` è il ripiego per Safari prima del 16): con `hidden` il riquadro scorre dentro
  quando il browser porta la foto in vista, e il punto scelto si sposta.
- **Scelta solo sull'originale** (oc:9215): anche fatta dalla copia inglese, si salva sulla foto originale e si legge da lì. In
  `wpml-config.xml` il meta è `ignore`, così WPML non ne crea una seconda sulla copia.
- **Autore e Credits salvati con `save-attachment`** (oc:9215): con i campi di `attachment_fields_to_edit` fuori dal loro modulo
  Impreza toglie la categoria media alla foto (`us_save_attachment_compat()`).
- **Lingua dell'utente nella finestra** (`forestas_framing_text()`, oc:9215): è quella della finestra dei media in cui si apre. Gli
  altri riquadri del child seguono la lingua dei contenuti di WPML.
- **«Categorie media» resta** (oc:9215): sul sito non si vede, ma la redazione la usa per ritrovare le foto.

## Come ci siamo arrivati

- **Taglio sempre al centro** (superato, oc:9215): slide e riquadri perdevano le cime dei monti, che nelle foto stanno spesso in
  alto.
- **Un rettangolo per formato, come su Drupal** (scartato, oc:9215): va disegnato una volta per ogni formato, e sul telefono Drupal
  lo tagliava di nuovo al centro.
- **Ritagli di Drupal portati in WordPress** (scartato, oc:9215): 80 foto della produzione ne avevano uno; la redazione rimette i
  punti dove servono.
- **`background-image` nei riquadri Catasto per attività e Catalogo della home** (superato, oc:9215): ora è un `<img>` in un
  contenitore, come negli altri formati, così la scelta passa dalla stessa funzione.

## Test

- PHP: `tests/image-framing.php`, `tests/image-framing-site.php` (la scelta in ogni punto del sito),
  `tests/image-framing-admin.php`, `tests/photo-details.php`.
- JavaScript: `node --test themes/forestas-child/tests/js/*.test.cjs`. I file sono `.cjs` perché dentro `forestas` un
  `package.json` con `type: module` farebbe leggere ogni `.js` come modulo ES.
- Le misure delle anteprime sono prese a mano nel browser (23/12/2026): se cambia la forma di un riquadro si aggiornano in
  `forestas_framing_formats()`, nessun test se ne accorge.

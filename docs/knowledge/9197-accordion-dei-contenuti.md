# Accordion dei contenuti

> Lavoro d'origine: oc:9197. Artefatti in `docs/features/9197-accordion-nel-testo-di-news-da-sapere/`.

## Come funziona oggi

- **Dove:** riquadro «Accordion» nella modifica di news, eventi, «Da sapere» e pagine con il template «Pagina di testo».
  Codice in `inc/accordion.php` (dati, stampa, WPML, ricerca) e `inc/accordion-admin.php` (riquadro, revisioni, anteprima).
- **Dati:** tre meta. `wpf_accordion_items` è `[ codice => [ title, text ] ]`; `wpf_accordion_titles` è
  `[ codice del gruppo => titolo ]`; `wpf_accordion_layout` dice in che gruppo e ordine stanno le voci e se il gruppo va
  sopra (`before`) o sotto la descrizione. I codici (`v…` e `g…`, 8 cifre esadecimali) nascono con la voce o il gruppo e
  non cambiano. La sincronizzazione da Drupal non conosce questi meta, quindi non li tocca.
- **Traduzioni:** la pagina inglese legge gruppi, ordine e voci dall'italiano e i testi dai propri meta, legati dal codice. Una
  voce non tradotta non esce. In inglese il riquadro è in sola lettura; un contenuto senza originale italiano si modifica.
- **Ricerca:** `_wpf_accordion_search` è il testo delle voci che escono sul sito. È derivato: non si scrive a mano. Lo usa
  `forestas_search_query()`: la ricerca del sito (`/forestas/v1/search`) e il campo sopra gli elenchi di news, eventi e «Da
  sapere» (oc:9214). Le altre ricerche di WordPress non cambiano.
- **Fisarmonica comune:** `assets/js/accordion.js` e `assets/css/accordion.css` servono anche il roadbook e i gruppi dei
  dati di percorsi e punti di interesse. Il markup è `data-forestas-accordion="open|closed"` con `data-accordion-title` e
  `data-accordion-panel`; il pulsante lo crea lo script, quindi senza JavaScript e in stampa il testo c'è tutto.
- **Indirizzo diretto:** `#voce-<codice>`, stabile anche se la voce si sposta o cambia titolo.

## Perché così

- **Codice fisso, non posizione:** WPML lega ogni testo tradotto alla chiave della voce. Con chiavi numeriche un riordino
  scambierebbe le traduzioni.
- **Testi separati dalla disposizione:** con le voci annidate nei gruppi, spostarne una ne farebbe perdere la traduzione.
- **`forestas_accordion_post_signature()`:** toglie ordine e campi vuoti dall'impronta con cui WPML decide cosa è da
  aggiornare. Senza, ogni contenuto già tradotto risulterebbe da aggiornare al primo salvataggio.
- **`forestas_accordion_after_translation()`:** WPML riempie con l'italiano le voci aggiunte mentre si traduceva; qui si
  tolgono.
- **`forestas_accordion_refresh_autosave()`:** WordPress riusa la stessa copia automatica e il salvataggio periodico non
  invia il riquadro. Senza, ripristinarla cancellerebbe le voci salvate dopo che la copia era nata.
- **`forestas_accordion_reset_preview()` e `forestas_accordion_wrap_preview()`:** senza, l'anteprima mostrerebbe gli
  accordion pubblicati al posto di quelli appena scritti.
- **Ancora vuota sopra la voce:** Impreza ignora `scroll-margin-top`.

## Da sapere

- I campi vanno letti da WPML su ogni ambiente: `bin/wordpress-config.sh applica --conferma` dopo il deploy.
- Dopo un aggiornamento di WPML si lancia `tests/accordion-wpml.php`, che passa dalle sue funzioni vere.

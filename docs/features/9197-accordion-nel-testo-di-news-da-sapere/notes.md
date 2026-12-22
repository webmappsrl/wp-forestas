> Ticket: oc:9197
> Overview approvata il 2026-12-22 · impronta `afd47fa8f38d8d232e2567bbe16c5ddce063cdba`

# Notes — Accordion nel testo di news-da sapere

## Modifiche ai requisiti

Nessuna rispetto alla versione approvata qui sopra. I gruppi multipli sono entrati nell'overview, con una nuova approvazione, prima del primo commit: può servire alla redazione dividere le voci per tema.

## Divergenze dal piano, task per task

### Task 1
- `templates/ente-detail.php` non è cambiato: la scheda di un ente non usa fisarmoniche.
- Titolo e pannello di ogni tappa stanno in un elemento in più, `.wm-rb__i`: il pannello nascosto non può avere spazi suoi. Percorsi ed ente sono identici alle schermate di partenza a 390 e 1280 px; in stampa cambia solo il roadbook, ora completo.
- Il punto di interesse non è stato confrontato: in locale la sua pagina risponde 503. Usa gli stessi gruppi dei percorsi; si guarda su dev.

### Task 3
- Il caso dei contenuti con password sta in `tests/accordion.php` e `tests/accordion-search.php`: `tests/password.php` non è cambiato.
- L'indirizzo diretto punta a un elemento vuoto sopra la voce (64 px, 110 px fino a 1024 px di larghezza, dove l'header è più alto), non al titolo: Impreza porta l'ancora al bordo della finestra e ignora `scroll-margin-top`, quindi il titolo finirebbe sotto l'header.

### Task 5
- WordPress non legge dalla copia automatica i campi che sono elenchi, e alla seconda anteprima con soli campi cambiati cancella la copia. Servono due correzioni: `forestas_accordion_wrap_preview()` e `forestas_accordion_reset_preview()`.

### Task 6
- I campi vuoti si tolgono dall'impronta di WPML: le loro virgole l'avrebbero cambiata a tutti i contenuti già tradotti, che al primo salvataggio sarebbero risultati da aggiornare.

## Bug trovati

- **L'originale in bozza non si trovava.** Ai visitatori `wpml_original_element_id` non restituisce un originale non pubblicato e la traduzione passava per un contenuto solo inglese. L'originale si legge dalla tabella di WPML.
- **Riordino segnato come modifica.** Il browser manda gli a capo come `\r\n`: bastava questo a segnare la traduzione da aggiornare. Gli a capo sono ora uniformi.
- **Editor ricreato troppo presto.** Più spostamenti rapidi da tastiera davano errori di TinyMCE e facevano perdere il focus: l'editor si ricrea 400 ms dopo l'ultimo.
- **Voci perse uscendo dalla pagina.** WordPress avvisa solo per titolo, testo e riassunto: ora avvisa anche il riquadro, confrontando il testo di ogni voce aperta con quello di partenza. Trovato dalla review.
- **Traduzione nuova modificabile.** Aperta dal selettore di lingua, la bozza non è ancora collegata all'italiano: il riquadro accettava voci che il salvataggio poi scartava. Ora è in sola lettura. Trovato dalla review.
- **Voci pubblicate cancellate ripristinando un salvataggio automatico.** WordPress riusa la stessa copia automatica, che teneva gli accordion di quando era nata: ora la copia li riprende dal contenuto se è più vecchia. Trovato dalla review.
- **Shortcode.** La forma `&#91;` torna `[` dentro `do_shortcode()`: si usa `&#x5B;`, che resta com'è. Trovato dalla review.
- **`tests/editor-save-other-post.php` fallisce per le slide** («pubblicati tutti e due nello stesso invio») già su `develop`, senza questo lavoro. I casi degli accordion aggiunti lì passano.
- **`tests/home.php`**: in locale fallisce «etichetta col nome del tipo di percorso dello shard». Legge i dati salvati dallo shard; questo lavoro non tocca la home.

## Decisioni

### 2026-12-22 — L'ordine inglese si legge dall'italiano, non si riscrive
- **Perché:** riordino, voce tolta e ripristino di una revisione valgono subito, senza agganciarsi a ogni salvataggio, e una voce tolta per errore ritrova la sua traduzione.
- **Scartato:** riscrivere il meta inglese a ogni salvataggio dell'italiano: cancellerebbe le traduzioni delle voci tolte e dipenderebbe dall'ordine degli hook di WPML.

### 2026-12-22 — La ricerca usa un testo derivato, non il campo delle voci
- **Perché:** nel campo ci sono anche «title», «text», i tag e le voci incomplete. `_wpf_accordion_search` contiene solo ciò che si legge sul sito e si riscrive a ogni modifica, anche per le traduzioni.
- **Scartato:** cercare nel campo e filtrare dopo: le parole divise fra descrizione e voci non si troverebbero.

### 2026-12-22 — Testi separati dalla disposizione
- **Perché:** WPML lega ogni testo tradotto al suo percorso di chiavi. Con le voci dentro i gruppi, spostarne una in un altro gruppo farebbe perdere la traduzione.
- **Scartato:** un solo campo con gruppi e voci annidati.

## Prove

- **Test nel container locale:** `accordion`, `accordion-admin`, `accordion-wpml`, `accordion-search`, `accordion-import` (scrittura dell'import) e gli altri del child, tranne i due elencati fra i bug.
- **Editor di traduzione classico di WPML, dal browser:** 21 voci tradotte; il riordino vale subito in inglese e non segna da aggiornare; una voce nuova non esce in inglese e segna da aggiornare. Il lavoro aperto prima delle modifiche è coperto dal test, con le funzioni vere di WPML.
- **Riquadro, da redattore:** riordino, trascinamento, scheda «Codice», copia del link, voce incompleta, due anteprime di fila, confronto e ripristino di una revisione, ripristino di un salvataggio automatico.
- **Gruppi, da redattore:** 21 voci in tre gruppi; voci spostate fra gruppi da tastiera e trascinandole, gruppi aggiunti, spostati e tolti, anteprima. Avviso di uscita provato in otto casi: c'è con testo, grassetto o scheda «Codice» cambiati, non c'è senza modifiche o dopo il salvataggio.
- **Accessibilità:** axe-core con le regole WCAG 2.2 AA senza errori sul sito a 320, 390, 768, 1000 e 1280 px, a 390, 768 e 1280 anche da loggato. Nel riquadro segnala solo i pulsanti dell'editor TinyMCE di WordPress. Tastiera provata.
- **VoiceOver in Safari, sul sito:** legge il titolo del gruppo come livello 2, le voci come livello 3 con «pulsante» e «contratto», che diventa «espanso» quando si aprono.

## Messa in opera

Su dev, UAT e produzione, dopo il deploy:

1. `bin/wordpress-config.sh applica` e controllare che fra le differenze ci siano `wpf_accordion_items` e `wpf_accordion_titles`; poi `applica --conferma`. Senza, WPML non traduce gli accordion e la pagina inglese non li mostra.
2. Su dev e UAT: un contenuto con due gruppi, tradotto, riordinato e cercato dal sito; un punto di interesse e un percorso con roadbook, anche in stampa.

## Follow-up

Nessuno.

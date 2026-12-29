> Ticket: oc:9257
> Stato: chiusa il 2026-12-29 · approvata il 2026-12-29

# Testo con markup sul sito (territori) proveniente dal catasto (layer) — wp-forestas

## Cosa cambia
In home, in `/carte/` e nella pagina di ogni area la descrizione si vede come nell'editor del catasto: grassetti, corsivi,
sottolineati, elenchi, e nella pagina dell'area anche titoli, link e immagini. Spariscono i tag HTML scritti nel testo.

## Perché
Segnalazione del referente della redazione: ha scritto una traduzione inglese con grassetti e corsivi e sul sito si legge il
codice. Il dev ha deciso (29/12): WYSIWYG nei tre posti, senza i colori incollati; nel riquadro della mappa restano le 4
righe del wireframe.

## Punto di partenza
- Home e `/carte/` usano la stessa sezione (`forestas_home_areas_html()`), con la card del plugin; il limite di 4 righe è in
  `assets/css/home.css`, `.wmwp-area-map__card-description`.
- `forestas_area_body_html()` (`inc/carte.php`) scrive la descrizione in un solo paragrafo con `esc_html()`.
- Percorsi, punti di interesse ed enti mostrano già i testi ricchi con `forestas_dettaglio_ricco()`.

## Requisiti
- <a id="r1"></a>**R1** — In home e in `/carte/` il riquadro mostra la descrizione formattata in al massimo 4 righe, poi «…»;
  l'altezza del testo è la stessa per ogni area, in italiano e in inglese, su computer e telefono.
  - Verifica: a mano — agente, 2026-12-29: 4,00 righe in 19 testi di prova e nelle 39 aree, su Chromium, WebKit e Firefox, a 1300, 768, 390 e 320 px, in home e `/carte/`
- <a id="r2"></a>**R2** — La pagina di un'area mostra tutta la descrizione formattata nella colonna di oggi, con lo stesso carattere per
  paragrafi ed elenchi, gli spazi fra i paragrafi e le righe vuote dell'editor; un'immagine non esce mai dalla colonna. Le
  descrizioni senza tag (37 aree su 39 in italiano) si vedono come prima.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `descrizione formattata: titoli da h2, niente titoli vuoti`
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `descrizione con una tabella: nel riquadro che scorre`
  - Verifica: a mano — agente, 2026-12-29: immagine, elenchi, righe vuote, parole e codici lunghi restano nella colonna a 1300, 390 e 320 px nei tre motori
- <a id="r3"></a>**R3** — I titoli scritti nella descrizione stanno sotto il nome dell'area nella gerarchia della pagina (dal livello 2,
  senza salti), e i titoli vuoti non ci sono.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `descrizione formattata: titoli da h2, niente titoli vuoti`
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `descrizione con il solo titolo vuoto: nessun blocco vuoto`
- <a id="r4"></a>**R4** — Nessun colore, sfondo o carattere incollato nel catasto arriva sul sito.
  - Verifica: wp-package tests/php/rich-text.php › `completo: allineamento sì, colori, caratteri, classi e id no`
  - Verifica: a mano — agente, 2026-12-29: nessun colore nell'HTML delle quattro descrizioni formattate, con i dati di produzione
- <a id="r5"></a>**R5** — Un testo che ripiega sull'italiano nella pagina inglese tiene il suo `lang`; le tre pagine restano
  conformi a WCAG 2.2 AA.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `pagina inglese: descrizione formattata italiana con lang`
  - Verifica: a mano — agente, 2026-12-29: axe senza errori sulle tre pagine a 1300 e 390 px, tastiera, VoiceOver in Safari
- <a id="r6"></a>**R6** — Con un `wp-package` più vecchio la pagina dell'area mostra il testo semplice, come prima.
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `plugin più vecchio, senza description_html: testo semplice come prima`
  - Verifica: a mano — agente, 2026-12-29: child nuovo con il plugin 0.16.0 vero, la pagina di un'area mostra il paragrafo di prima
- <a id="r7"></a>**R7** — `WP_PACKAGE_REF` punta alla versione del plugin con questa correzione.
  - Verifica: [init-wordpress.sh](../../../docker/scripts/init-wordpress.sh) › `oc:9257, 0.16.1`
- <a id="r8"></a>**R8** — Niente di ciò che oggi si vede bene cambia: le pagine di percorsi, punti di interesse ed enti restano
  identiche, e così le aree con la descrizione in testo semplice, nel riquadro e nella loro pagina.
  - Verifica: a mano — agente, 2026-12-29: 76 pagine delle aree e le 39 aree nel riquadro, prima e dopo, con i dati di produzione: cambiano solo le quattro descrizioni formattate; cinque percorsi e cinque punti di interesse identici; il codice degli enti non è toccato (le loro pagine non si aprono nella copia di prova)

## Rischi
- **Ordine del rilascio**: `wp-package` è entrato per primo e il puntatore è alla sua versione; se un ambiente avesse il child nuovo
  con il plugin vecchio vale [R6](#r6).
- **Altro ticket in corso sullo stesso repo** (oc:9252): entra per secondo in `develop`, quindi aggiorna versione del child e
  `WP_PACKAGE_REF`.

## Out of scope
- Percorsi, punti di interesse ed enti: mostrano già i testi formattati, `forestas_dettaglio_ricco()` resta com'è (dev, 29/12).
- Correggere i testi nel catasto: dopo il rilascio si vedono bene senza rifarli.
- L'app e la webapp, che mostrano già la descrizione formattata.

## Moduli toccati
- `themes/forestas-child/inc/carte.php`, `themes/forestas-child/assets/css/home.css`, `themes/forestas-child/style.css`
- `themes/forestas-child/tests/carte.php`
- `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`)
- `docs/knowledge/9120-pagine-delle-carte.md`, `CLAUDE.md` (indice)

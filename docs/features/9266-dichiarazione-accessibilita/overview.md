> Ticket: oc:9266
> Stato: correzioni al codice del 2026-12-30; la relazione e la pagina della dichiarazione sono un lavoro a parte

# Accessibilità della home: correzioni prima della dichiarazione — wp-forestas

## Cosa cambia
L'email del footer e i link «Salta…» sono sottolineati. Il contorno del focus da tastiera resta com'era, ma è scritto in un modo
che anche i validatori automatici leggono. Il campo «Cerca nel sito» dichiara `autocomplete="off"` e una larghezza massima.

Con VoiceOver, i filtri degli elenchi e della ricerca non fanno più ripartire la lettura dalla cima della pagina, e i numeri dello
stato della rete nella home si leggono staccati dalla scritta («757 percorsi a catasto»). L'aspetto non cambia.

## Perché
Il cliente deve compilare la dichiarazione di accessibilità con le misure del sito. MAUVE++ (ISTI-CNR), sulla home in produzione
del 2026-12-30, dà 95% con 10 errori: 7 si tolgono con poco, 3 no (vedi «Out of scope»).

## Punto di partenza
- MAUVE++ segnala il focus (WCAG 1.4.11 e 2.4.7) su 58 elementi della home, e sono quelli a cui si applica una regola `:focus`
  senza contorno o con `outline: none`. Le regole `:focus-visible` non le legge: il contorno c'era già su tutti.
- Sulla stessa home axe non trova errori e Lighthouse dà 100 (accessibilità, desktop e mobile).
- Lettura con VoiceOver in Safari di 10 pagine in produzione, 2026-12-30: a ogni clic su un filtro il plugin ridisegnava tutti i
  filtri; la tastiera restava al suo posto, VoiceOver no. Nella home leggeva «757percorsi». Gli strumenti automatici non trovano
  nessuno dei due difetti.

## Requisiti
- <a id="r1"></a>**R1** — Ogni elemento della home mostra il contorno con la tastiera, e nessuna regola `:focus` lo lascia senza.
  Fa eccezione il campo della ricerca della home: il contorno sta sul riquadro che lo contiene e MAUVE++ non lo segnala.
  - Verifica: a mano — agente, 2026-12-30: 117 elementi con Tab, tutti con il contorno (il pulsante di AccessiYes, di terzi,
    non è misurato); elementi con una regola `:focus` senza contorno da 61 a 1 (nella copia di prova, che ha una slide in più
    della produzione)
- <a id="r2"></a>**R2** — L'email del footer e i link «Salta…» si riconoscono senza il colore (WCAG 1.4.1).
  - Verifica: a mano — agente, 2026-12-30: schermate prima e dopo
- <a id="r3"></a>**R3** — «Cerca nel sito» dell'header e il campo della pagina di ricerca hanno `autocomplete="off"`, come quello
  della home (WCAG 1.3.5); quello dell'header ha una larghezza massima (WCAG 1.4.10), che serve al validatore e non cambia le
  misure.
  - Verifica: a mano — agente, 2026-12-30: HTML della home; nessuno scorrimento orizzontale a 320, 390, 768 e 1440 px
- <a id="r4"></a>**R4** — Il sito installa la versione di `wp-package` con la stessa correzione per la mappa delle aree.
  - Verifica: [init-wordpress.sh](../../../docker/scripts/init-wordpress.sh) › `WP_PACKAGE_REF=`

- <a id="r5"></a>**R5** — Aprire un filtro, «Mostra di più», scegliere una voce o muovere un cursore non sposta la lettura di
  VoiceOver: il filtro in uso resta lo stesso elemento della pagina e cambiano solo i numeri.
  - Verifica: `tests/js/search-facets.test.js` di wp-package; a mano — agente, 2026-12-30: VoiceOver in Safari sull'elenco dei
    sentieri (aprire tre filtri, «Mostra di più», due scelte di fila in due filtri diversi). I cursori e le altre pagine sono
    provati nel browser, non con VoiceOver
- <a id="r6"></a>**R6** — I numeri dello stato della rete nella home si leggono staccati dalla scritta.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php); a mano — agente, 2026-12-30: VoiceOver in Safari

## Una differenza da conoscere
Un pulsante cliccato con il mouse non resta più arancione quando il mouse si sposta: quel colore ora segue il mouse o la tastiera.

## Rischi
- Il punteggio nuovo di MAUVE++ si misura solo su un sito pubblico: va rifatto su dev. La correzione meno certa è la larghezza
  del campo (tecnica C38), perché il criterio era già rispettato.

## Out of scope
- **Icone delle card (ARIA6):** sono decorative, con `aria-hidden` e il testo accanto; un'etichetta le farebbe leggere due volte.
- **Contrasto (G18):** i testi sulle foto misurano almeno 4,69:1, menu e footer 8,45:1.
- **G140:** avviso generico sulla pagina, senza un elemento indicato.
- **Mappa interattiva:** è la webapp in un iframe e ha errori suoi, da correggere lì.

## Moduli toccati
- `themes/forestas-child/style.css` (child 1.27.1), `functions.php`, `inc/search.php`, `inc/home.php`,
  `assets/css/home-slider.css`, `assets/css/entes.css`
- wp-package 0.17.1: `assets/js/search.js` (filtri)
- `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`)
- `docs/knowledge/8757-header-e-footer-di-wordpress-forestas-secondo-il-mockup.md`

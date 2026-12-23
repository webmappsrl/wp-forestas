> Ticket: oc:9211
> Stato: chiusa il 2026-12-23 · approvata il 2026-12-22, con [requisiti aggiunti](notes.md#modifiche-ai-requisiti) il 2026-12-23

# Vista Elenco | Mappa nelle pagine delle aree, Sentieri, Itinerari, Cammini e Punti di interesse

## Cosa cambia
Nella pagina di un'area (`/carte/<area>/`) e nelle pagine Sentieri, Itinerari e Cammini, sopra i percorsi c'è il selettore
«Elenco | Mappa» della ricerca. Sotto i percorsi una scritta con un link porta alla ricerca, dove si scaricano i file.
La mappa c'è anche per i punti di interesse, nella loro pagina e nella ricerca, con i punti vicini raggruppati.

## Perché
La redazione del cliente ha chiesto, nella formazione del 21/12/2026 e nel ticket, la mappa anche in questi elenchi, con
lo scarico solo nella ricerca e un testo fisso che ci porti.

## Punto di partenza
Le pagine usano già `[wmwp_tracks_grid]` (`inc/carte.php`, `inc/listings.php`). Selettore e mappa hanno già lo
stile del sito in `style.css` (`.wmwp-search__view`, `.wmwp-search__map`). La vista mappa delle griglie si fa in
`wp-package`, nel branch con lo stesso nome.

## Requisiti
- <a id="r1"></a>**R1** — Nella pagina di un'area c'è il selettore «Elenco | Mappa»: per Supramontes, 109 percorsi nell'elenco e gli stessi 109 sulla mappa. Il resto della pagina non cambia.
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `mappa accesa`
  - Verifica: a mano — sviluppo, 2026-12-23: in locale con i dati di UAT, Supramontes ha 109 percorsi in elenco e 109 sulla mappa, in italiano e in inglese
- <a id="r2"></a>**R2** — Lo stesso selettore c'è in Sentieri, Itinerari e Cammini, in italiano e in inglese.
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `mappa accesa`
  - Verifica: a mano — sviluppo, 2026-12-23: in locale con i dati di UAT, 616 sentieri, 108 itinerari e 52 cammini, gli stessi nelle due viste
- <a id="r3"></a>**R3** — I filtri della pagina aggiornano elenco e mappa, come nella ricerca.
  - Verifica: a mano — sviluppo, 2026-12-22: nel browser in locale, con un filtro 63 percorsi in elenco e 63 sulla mappa
- <a id="r4"></a>**R4** — In queste pagine non si selezionano e non si scaricano percorsi.
  - Verifica: a mano — sviluppo, 2026-12-22: nel browser in locale, nessuna casella, barra della selezione o scarico nelle due viste e nel riquadro della mappa
- <a id="r5"></a>**R5** — Sotto i percorsi, nelle due viste, c'è il testo «Accedi alle funzioni complete per ricerca, filtro e download in vari formati» con il link «Vai alla ricerca», che apre la pagina di ricerca nella lingua corrente, senza filtri. Il testo non compare senza la pagina di ricerca, in un'area senza percorsi e nella pagina Punti di interesse.
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `testo della ricerca: link alla pagina, senza filtri`
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `pagina Punti di interesse: nessun testo`
  - Verifica: [carte.php](../../../themes/forestas-child/tests/carte.php) › `testo con il link alla ricerca (oc:9211): con i percorsi sì, con 0 percorsi no`
- <a id="r6"></a>**R6** — [UX] Selettore, mappa e link hanno l'aspetto che hanno nella ricerca, anche su telefono, e rispettano le WCAG 2.2 AA; il link è un link vero.
  - Verifica: a mano — sviluppo, 2026-12-22: in locale a 1440, 1024 e 390px, axe (WCAG 2.2 A e AA) senza violazioni, tastiera e VoiceOver in Safari
- <a id="r7"></a>**R7** — La pagina Punti di interesse e la scheda «Punti di interesse» della ricerca hanno il selettore «Elenco | Mappa», in italiano e in inglese, con i filtri che aggiornano le due viste. Selezione, scarico e testo «Vai alla ricerca» non ci sono.
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `punti di interesse: mappa accesa`
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `pagina Punti di interesse: nessun testo`
  - Verifica: a mano — sviluppo, 2026-12-23: in locale con i dati di UAT, 955 punti nelle due viste, nella pagina e nella ricerca, in italiano e in inglese
- <a id="r8"></a>**R8** — [UX] Punti e cerchi hanno il colore dei punti di interesse del sito, si leggono e si toccano anche da telefono e rispettano le WCAG 2.2 AA. Da tastiera la mappa si sposta e si ingrandisce; gli stessi punti si aprono dall'elenco.
  - Verifica: [listings.php](../../../themes/forestas-child/tests/listings.php) › `punti di interesse: colore della scheda anche sulla mappa`
  - Verifica: a mano — sviluppo, 2026-12-23: in locale a 1440, 1024 e 390px, axe (WCAG 2.2 A e AA) senza violazioni, tastiera e VoiceOver in Safari

## Rischi
Superato: lo stile del selettore è stato controllato nel browser anche nella pagina dell'area. Resta aperto l'ordine di
rilascio, nel Task 4 del [piano](plan.md): finché il sito ha il plugin vecchio, compare solo il testo con il link.

## Out of scope
- «Sentieri gestiti» nelle pagine degli enti.
- Aprire la ricerca con i filtri della pagina.
- La mappa delle aree della pagina Carte.

## Moduli toccati
`themes/forestas-child/inc/carte.php`, `inc/listings.php`, `inc/search.php`, `style.css` (stile del testo e `Version` 1.21.83), test in
`themes/forestas-child/tests`, `CLAUDE.md` e due pagine di `docs/knowledge`. `docker/scripts/init-wordpress.sh`
(`WP_PACKAGE_REF`) si aggiunge con il rilascio di `wp-package`, nella stessa PR.

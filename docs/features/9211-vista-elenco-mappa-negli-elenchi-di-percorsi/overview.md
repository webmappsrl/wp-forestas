> Ticket: oc:9211
> Stato: approvata il 2026-12-22

# Vista Elenco | Mappa nelle pagine delle aree, Sentieri, Itinerari e Cammini

## Cosa cambia
Nella pagina di un'area (`/carte/<area>/`) e nelle pagine Sentieri, Itinerari e Cammini, sopra i percorsi c'è il selettore
«Elenco | Mappa» della ricerca. Sotto i percorsi una scritta con un link porta alla ricerca, dove si scaricano i file.

## Perché
La redazione del cliente ha chiesto, nella formazione del 21/12/2026 e nel ticket, la mappa anche in questi elenchi, con
lo scarico solo nella ricerca e un testo fisso che ci porti.

## Punto di partenza
Le pagine usano già `[wmwp_tracks_grid]` (`inc/carte.php`, `inc/listings.php`). Selettore e mappa hanno già lo
stile del sito in `style.css` (`.wmwp-search__view`, `.wmwp-search__map`). La vista mappa delle griglie si fa in
`wp-package`, nel branch con lo stesso nome.

## Requisiti
- <a id="r1"></a>**R1** — Nella pagina di un'area c'è il selettore «Elenco | Mappa»: per Supramontes, 109 percorsi nell'elenco e gli stessi 109 sulla mappa. Il resto della pagina non cambia.
- <a id="r2"></a>**R2** — Lo stesso selettore c'è in Sentieri, Itinerari e Cammini, in italiano e in inglese.
- <a id="r3"></a>**R3** — I filtri della pagina aggiornano elenco e mappa, come nella ricerca.
- <a id="r4"></a>**R4** — In queste pagine non si selezionano e non si scaricano percorsi.
- <a id="r5"></a>**R5** — Sotto i percorsi, nelle due viste, c'è il testo «Accedi alle funzioni complete per ricerca, filtro e download in vari formati» con il link «Vai alla ricerca», che apre la pagina di ricerca nella lingua corrente, senza filtri. Il testo non compare senza la pagina di ricerca, in un'area senza percorsi e nella pagina Punti di interesse.
- <a id="r6"></a>**R6** — [UX] Selettore, mappa e link hanno l'aspetto che hanno nella ricerca, anche su telefono, e rispettano le WCAG 2.2 AA; il link è un link vero.

## Rischi
- **Ordine di rilascio:** la vista arriva sul sito solo con il nuovo `WP_PACKAGE_REF` in `init-wordpress.sh` e `scripts/wordpress-up.sh` di `forestas`. Con il plugin vecchio le pagine restano come prima, con in più solo il link.
- **Stile:** le regole del selettore sono nate per la ricerca; nella pagina dell'area il contenitore è diverso e va controllato nel browser.

## Out of scope
- «Sentieri gestiti» nelle pagine degli enti e la pagina Punti di interesse.
- Aprire la ricerca con i filtri della pagina.
- La mappa delle aree della pagina Carte.

## Moduli toccati
`themes/forestas-child/inc/carte.php`, `inc/listings.php`, `style.css` (stile del testo e `Version`), test in
`themes/forestas-child/tests`, `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`).

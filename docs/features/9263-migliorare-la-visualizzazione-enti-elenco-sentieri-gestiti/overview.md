> Ticket: oc:9263
> Stato: chiusa il 2026-12-30 · approvata il 2026-12-30

# Sentieri gestiti di un ente: ricerca e vista Elenco | Mappa

## Cosa cambia
Nella pagina di un ente (`/enti/<slug>/`) i «Sentieri gestiti» si mostrano come i percorsi di un'area (`/carte/<area>/`):
campo «Cerca un percorso», numero dei percorsi, selettore «Elenco | Mappa» e pagine da 12 card. Senza la colonna dei
filtri.

## Perché
Lo ha chiesto la redazione del cliente nel ticket: sono elenchi di sentieri, e devono avere la stessa vista delle altre
sezioni. In oc:9211 gli enti erano rimasti fuori.

## Punto di partenza
`templates/ente-detail.php` mostra oggi le card di `forestas_entes_managed_tracks()` con `forestas_dettaglio_griglia()`: le
prime tre, dalla più recente, e «Mostra tutti (N)» che apre le altre. La griglia di `wp-package` (`[wmwp_tracks_grid]`) ha
già ricerca, pagine e mappa, ma sceglie i percorsi solo da un layer, e un ente non è un layer.

Gli enti sono una personalizzazione dello shard forestas (`app/Models/Ente.php`), quindi tutto ciò che li riguarda sta in
questo repo. In `wp-package` va solo ciò che vale per qualsiasi sito, descritto nell'overview di quel repo, nel branch con lo
stesso nome.

Su UAT, il 30/12/2026: 93 enti, 46 con almeno un sentiero gestito. 29 ne hanno da 1 a 3, 13 da 4 a 12, 4 più di 12; il
massimo è 138. In produzione i numeri sono gli stessi.

## Requisiti
- <a id="r1"></a>**R1** — Nella pagina di un ente la sezione «Sentieri gestiti» ha il campo «Cerca un percorso», il numero dei percorsi e il selettore «Elenco | Mappa». Elenco e mappa hanno gli stessi percorsi. I filtri non ci sono, nemmeno su telefono.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `configurazione: nessun filtro, mappa accesa, 12 per pagina`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `pagina: la griglia`
  - Verifica: a mano — agente, 2026-12-30: stessi percorsi in elenco e in mappa, a 1440, 1024 e 390px
- <a id="r2"></a>**R2** — La ricerca trova solo fra i sentieri gestiti da quell'ente, con le regole delle altre liste (nome, codice o luogo; prima il codice).
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `rotta: un altro ente ha i suoi`
  - Verifica: a mano — agente, 2026-12-30: «marganai» dà 9 sentieri nell'Agenzia e «pelosa» 2 a Stintino, su una copia del sito con i dati di UAT
- <a id="r3"></a>**R3** — Una parola cercata che fa parte del nome dell'ente trova un sentiero solo se sta nel nome, nel codice o in un luogo di quel sentiero, non perché l'ente lo gestisce. Se nessun sentiero dell'ente ha quella parola, o se le parole del nome non lasciano nessun risultato, decidono le altre parole cercate; senza altre parole i risultati sono zero. Vale solo nelle pagine degli enti.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `cerco «Fo.Re.S.T.A.S.»: come «forestas»`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `se la parola dell`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `fuori dalle pagine degli enti la regola non vale`
  - Verifica: a mano — agente, 2026-12-30: «forestas» e «sentiero forestas» 1 sentiero su 138, «comune di stintino» 13, «sentiero F-401» 1
- <a id="r4"></a>**R4** — La sezione è uguale per tutti gli enti con almeno un sentiero gestito, anche uno solo. Un ente senza sentieri gestiti non ha la sezione, come adesso.
  - Verifica: a mano — agente, 2026-12-30: enti da 138, 5 e 1 sentiero con la stessa sezione; la condizione che la nasconde senza sentieri non è cambiata
- <a id="r5"></a>**R5** — I sentieri sono 12 per pagina, nell'ordine delle altre liste: alfabetico per nome italiano, anche nella pagina inglese. «Mostra tutti (N)» non c'è più.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `configurazione: nessun filtro, mappa accesa, 12 per pagina`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `rotta: i sentieri dell`
  - Verifica: a mano — agente, 2026-12-30: ordine alfabetico in italiano, lo stesso nella pagina inglese
- <a id="r6"></a>**R6** — I sentieri di un ente sono gli stessi che la pagina mostra adesso: quelli con ruolo `gestore`, con una pagina di dettaglio e con il nome controllato sull'indice. Ogni card porta all'indirizzo della pagina del sentiero, in inglese a quello inglese.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `configurazione: solo i sentieri gestiti con una pagina`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `rotta in inglese: la card porta alla pagina inglese`
  - Verifica: a mano — agente, 2026-12-30: 328 sentieri di tutti gli enti, gli stessi e nello stesso ordine del codice di prima, in italiano e in inglese
- <a id="r7"></a>**R7** — Sotto l'elenco e sotto la mappa c'è «Accedi alle funzioni complete per ricerca, filtro e download in vari formati» con «Vai alla ricerca», come nelle pagine delle aree. Apre la ricerca di tutto il sito.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `pagina: «Vai alla ricerca» sotto la griglia`
  - Verifica: a mano — agente, 2026-12-30: sotto l'elenco e sotto la mappa, nelle due lingue
- <a id="r8"></a>**R8** — Se la griglia non è disponibile, la sezione mostra le card di adesso, con «Mostra tutti (N)», e non un messaggio di errore.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `pagina con il plugin vecchio: le card di prima, nessun messaggio`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `pagina senza la copia delle tracce: le card di prima`
  - Verifica: a mano — agente, 2026-12-30: con il plugin 0.16.2 la pagina mostra le 138 card di prima, senza errori
- <a id="r9"></a>**R9** — La ricerca di una griglia non fa mai partire una richiesta degli enti allo shard: usa la copia che c'è.
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `senza la copia degli enti: 404 e nessuna richiesta`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `copia degli enti da rinnovare: i sentieri della copia e nessuna richiesta`
  - Verifica: [entes-grid.php](../../../themes/forestas-child/tests/entes-grid.php) › `indice dei dettagli scaduto: i sentieri dell`
- <a id="r10"></a>**R10** — [UX] La sezione resta nella colonna centrale della pagina, allineata ai titoli, con tre card per riga su desktop e una su telefono. Rispetta le WCAG 2.2 AA, da tastiera e con VoiceOver.
  - Verifica: a mano — agente, 2026-12-30: 1440, 1024 e 390px, axe WCAG 2.2 AA senza violazioni, tastiera, VoiceOver in Safari su elenco e mappa in italiano e in inglese ([notes.md](notes.md#verifiche))
- <a id="r11"></a>**R11** — Il resto della pagina dell'ente non cambia. Le griglie di Sentieri, Itinerari, Cammini e aree cambiano solo nell'indirizzo delle card, che diventa quello diretto.
  - Verifica: a mano — agente, 2026-12-30: Sentieri, Itinerari, Cammini, l'area Supramontes, Punti di interesse e ricerca come prima; tutti i test lanciati anche sul codice di partenza, nessun fallimento nuovo

## Rischi
- **La ricerca del catasto a volte non risponde in tempo.** Su UAT è successo in poche ricerche, dopo 8 secondi, e riprovando
  funziona; in produzione 12 ricerche su 12 hanno risposto in meno di un secondo. Il limite e il messaggio sono quelli delle altre
  liste. La ricerca del catasto è in oc:9253.
- **«Sentiero» più una parola del nome dell'ente che nessun sentiero contiene** («sentiero agenzia») dà tutti i sentieri
  dell'ente. Accettato, scritto nella pagina di conoscenza 8990.

Gli altri rischi previsti sono coperti da [R3](#r3), [R8](#r8) e [R10](#r10).

Per tornare indietro basta un revert: non ci sono migrazioni, dati o indirizzi da ripristinare.

## Out of scope
- I sentieri a cui l'ente è collegato con un altro ruolo.
- La ricerca del sito aperta già sui sentieri dell'ente.
- L'elenco degli enti (`/enti/`).
- Il titolo delle card, che nelle griglie non è un `<h3>`: vale per tutte le liste.
- I campi in cui cerca il catasto (oc:9253).
- La cache delle pagine (oc:9252): i parametri della pagina di un ente si aggiungono in quel ticket.

## Moduli toccati
- `themes/forestas-child/`: `inc/entes-grid.php` (nuovo), `inc/entes.php`, `inc/listings.php` (commento), `functions.php`,
  `templates/ente-detail.php`, `assets/css/entes.css`, `assets/js/dettaglio.js` (commento), `style.css` (versione 1.27.0),
  `tests/entes-grid.php` (nuovo)
- `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`), `CLAUDE.md`, `docs/knowledge/8990-…md`, `docs/knowledge/9003-…md`

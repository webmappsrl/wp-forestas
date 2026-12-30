> Ticket: oc:9263
> Stato: approvata il 2026-12-30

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
- <a id="r2"></a>**R2** — La ricerca trova solo fra i sentieri gestiti da quell'ente, con le regole delle altre liste (nome, codice o luogo; prima il codice).
- <a id="r3"></a>**R3** — Una parola cercata che fa parte del nome dell'ente trova un sentiero solo se sta nel nome, nel codice o in un luogo di quel sentiero, non perché l'ente lo gestisce. Vale solo nelle pagine degli enti.
- <a id="r4"></a>**R4** — La sezione è uguale per tutti gli enti con almeno un sentiero gestito, anche uno solo. Un ente senza sentieri gestiti non ha la sezione, come adesso.
- <a id="r5"></a>**R5** — I sentieri sono 12 per pagina, nell'ordine delle altre liste: alfabetico per nome italiano, anche nella pagina inglese. «Mostra tutti (N)» non c'è più.
- <a id="r6"></a>**R6** — I sentieri di un ente sono gli stessi che la pagina mostra adesso: quelli con ruolo `gestore`, con una pagina di dettaglio e con il nome controllato sull'indice. Ogni card porta all'indirizzo della pagina del sentiero, in inglese a quello inglese.
- <a id="r7"></a>**R7** — Sotto l'elenco e sotto la mappa c'è «Accedi alle funzioni complete per ricerca, filtro e download in vari formati» con «Vai alla ricerca», come nelle pagine delle aree. Apre la ricerca di tutto il sito.
- <a id="r8"></a>**R8** — Se la griglia non è disponibile, la sezione mostra le card di adesso, con «Mostra tutti (N)», e non un messaggio di errore.
- <a id="r9"></a>**R9** — La ricerca di una griglia non fa mai partire una richiesta degli enti allo shard: usa la copia che c'è.
- <a id="r10"></a>**R10** — [UX] La sezione resta nella colonna centrale della pagina, allineata ai titoli, con tre card per riga su desktop e una su telefono. Rispetta le WCAG 2.2 AA, da tastiera e con VoiceOver.
- <a id="r11"></a>**R11** — Il resto della pagina dell'ente non cambia. Le griglie di Sentieri, Itinerari, Cammini e aree cambiano solo nell'indirizzo delle card, che diventa quello diretto.

## Rischi
Provati il 30/12/2026 con un prototipo fuori dai repo, su una copia isolata del sito con i dati di UAT.
- **Durante un rilascio il tema nuovo gira qualche minuto con il plugin vecchio**, che non sa mostrare un elenco di tracce. Lo copre [R8](#r8). Prova: con il plugin 0.16.2 la pagina mostra le 138 card di adesso e nessun errore. Vale anche se il plugin torna indietro da solo.
- **Cercando il nome dell'ente escono tutti i suoi sentieri**, perché da oc:9228 il nome del gestore è nel testo cercato. Lo copre [R3](#r3). Prova: «forestas» nell'ente da 138 passa da 138 a 1, «Normann» da 15 a 3, «marganai» resta 9. In Sentieri, Itinerari e Cammini cinque parole danno gli stessi risultati con la regola accesa e spenta.
- **La griglia mostra percorsi di altri enti, o tutti.** L'elenco lo decide il server dall'indirizzo dell'ente. Prova: 138 percorsi in elenco e 138 per la mappa; un ente inesistente dà 404; con `grid_area` aggiunto a mano restano quelli dell'ente.
- **La pagina diventa lenta.** Prova: leggere gli enti e scegliere 138 sentieri costa 26 ms. L'HTML scende da 185 a 127 KB nell'ente da 138 e sale da 102 a 110 KB in un ente con un sentiero solo.
- **La sezione esce dalla colonna.** Senza correzioni la griglia rientra di 24px e fa quattro card per riga. Prova: con poche regole in `entes.css` tutto è allineato a 1440, 1024 e 390px, axe senza violazioni.
- **La ricerca del catasto non risponde in tempo.** Su UAT è successo in poche ricerche, dopo 8 secondi, e riprovando funziona; in produzione 12 ricerche su 12 hanno risposto in meno di un secondo. Il limite e il messaggio sono quelli già in uso nelle altre liste.

Per tornare indietro basta un revert: non ci sono migrazioni, dati o indirizzi da ripristinare.

## Out of scope
- I sentieri a cui l'ente è collegato con un altro ruolo.
- La ricerca del sito aperta già sui sentieri dell'ente.
- L'elenco degli enti (`/enti/`).
- Il titolo delle card, che nelle griglie non è un `<h3>`: vale per tutte le liste.
- I campi in cui cerca il catasto (oc:9253).
- La cache delle pagine (oc:9252): i parametri della pagina di un ente si aggiungono in quel ticket.

## Moduli toccati
Previsti: `themes/forestas-child/templates/ente-detail.php`, `inc/entes.php`, `inc/listings.php`, `assets/css/entes.css`,
`style.css` (`Version`), `tests/entes-view.php`, `tests/listings.php`, `docker/scripts/init-wordpress.sh`
(`WP_PACKAGE_REF`), `docs/knowledge/8990-…md`, `docs/knowledge/9003-…md`, `CLAUDE.md`.

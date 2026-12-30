> Ticket: oc:9262
> Stato: approvata il 2026-12-30

# Codice del sentiero sulle card della ricerca e degli elenchi — wp-forestas

## Cosa cambia
Le card dei sentieri mostrano il codice accanto al tipo, «Sentiero · G-100»: nella scheda «Tutti» della ricerca, negli elenchi
e nel riquadro della mappa.

## Perché
Il plugin mette per primi i sentieri con il codice cercato (oc:9262 di `wp-package`), ma la card non mostrava il codice: chi
cerca «100» dalla lente in alto arriva a «Tutti» e non riconosce G-100, che lì è solo «Sant'Anna Casa del Parco - Janna 'e
Ferulargiu».

## Punto di partenza
- La card è `themes/forestas-child/wp-package/card.php`, una sola per ricerca, elenchi e riquadro della mappa. Il plugin sa già
  riempire un elemento `data-wmwp="code"`, dal server e dal browser, e lo toglie se il codice manca: nella card non c'era.

## Requisiti
- <a id="r1"></a>**R1** — La card di un percorso con un codice lo mostra accanto al tipo, prima del titolo, in italiano e in
  inglese, su computer e telefono.
- <a id="r2"></a>**R2** — La card di chi non ha un codice (punti di interesse, contenuti, itinerari, cammini) resta com'è, senza
  spazi vuoti.
- <a id="r3"></a>**R3** — Il codice fa parte del nome del link per gli screen reader, il punto che lo separa dal tipo no; la card
  resta conforme a WCAG 2.2 AA.
- <a id="r4"></a>**R4** — Il sito installa la versione di `wp-package` con il nuovo ordine della ricerca.

## Rischi
- La card è usata anche nel riquadro della mappa, che non deve uscire dalla mappa: il codice sta sulla riga del tipo e non ne
  aggiunge una.

## Out of scope
- Le card della home e dei percorsi collegati nel dettaglio, che non dipendono da una ricerca.
- I risultati restituiti da Elastic (oc:9253).

## Moduli toccati
- `themes/forestas-child/wp-package/card.php`, `style.css`, `tests/card-code.php`
- `docker/scripts/init-wordpress.sh` (`WP_PACKAGE_REF`)

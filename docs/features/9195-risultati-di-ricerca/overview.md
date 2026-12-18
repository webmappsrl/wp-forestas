> Ticket: oc:9195
> Stato: approvata il 2026-12-18

# Risultati di ricerca

## Cosa cambia

Nella pagina «Cerca nel sito» la scheda che raccoglie news, eventi, «da sapere» e pagine si chiama
«Contenuti redazionali» (in inglese «Editorial content») invece di «Contenuti del sito» («Site
content»): nella barra delle schede e nel titolo del suo gruppo nella scheda «Tutti».

## Perché

Il cliente segnala che «Contenuti del sito» fa pensare che solo quelli siano contenuti del sito, e
che percorsi, punti di interesse ed enti siano «roba esterna». Fra le due proposte del cliente,
«Altri contenuti» e «Contenuti redazionali», il dev ha scelto la seconda il 18/12: dice cosa
contiene la scheda, mentre «Altri» cambia senso secondo le schede che le stanno accanto.

## Punto di partenza

- `themes/forestas-child/inc/search.php`, filtro `wp_package_search_sources`: la source `content`
  ha `label` = `forestas_testo( 'Contenuti del sito', 'Site content' )`.
- Il plugin `wp-package` usa `label` per la scheda (`assets/js/search.js`, `tab.appendChild`) e per
  il titolo del gruppo nella scheda «Tutti» («Contenuti del sito: 4»).
- Slug della scheda (`content`), contatore («1 contenuto») e filtro «Tipo di contenuto» non
  dipendono dal nome.

## Requisiti

- <a id="r1"></a>**R1** — Nella pagina di ricerca italiana la scheda di news, eventi, «da sapere» e
  pagine si chiama «Contenuti redazionali», nella barra delle schede e nel titolo del suo gruppo
  nella scheda «Tutti».
- <a id="r2"></a>**R2** — Nella pagina di ricerca inglese la stessa scheda si chiama «Editorial
  content».
- <a id="r3"></a>**R3** — L'indirizzo della scheda non cambia: `?tab=content` e i link già
  condivisi aprono ancora la stessa scheda.

## Rischi

- La procedura `docs/howto/ricreare-wordpress-da-zero.md` elenca le schede con il nome vecchio: si
  aggiorna nello stesso lavoro, altrimenti chi la segue cerca una scheda che non c'è più.

## Out of scope

- Il contatore sotto la casella («1 contenuto», «4 contenuti») e il filtro «Tipo di contenuto»: il
  cliente non li ha segnalati.
- I nomi delle altre schede.

## Moduli toccati

`wp-forestas`:

- `themes/forestas-child/inc/search.php` — nome della source `content` e commenti che lo citano;
- `themes/forestas-child/assets/js/search.js` — solo il commento in testa, con la `Version` del
  child in `style.css`;
- `themes/forestas-child/tests/search-facets.php` — controllo del nome in italiano e in inglese;
- `docs/howto/ricreare-wordpress-da-zero.md` — nome della scheda nella verifica della ricerca.

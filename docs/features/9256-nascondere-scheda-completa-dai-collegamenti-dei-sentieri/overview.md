> Ticket: oc:9256
> Stato: approvata il 2026-12-29

# Nascondere «Scheda completa» dai collegamenti dei sentieri

Il codice sta solo in `wp-forestas`, nel child `forestas-child`. Il codice dello shard e il plugin `wp-package` non cambiano;
in `forestas` si aggiornano il puntatore e i documenti che aspettano questa modifica.

## Cosa cambia

Nella pagina di un percorso la sezione «Collegamenti» non mostra più la voce che porta alla pagina stessa. Se era l'unico
collegamento, la sezione non compare.

## Perché

Con oc:9240 lo shard mette in cima a `related_url` di ogni traccia la voce «Scheda completa», che dalla app apre la pagina
del percorso sul sito. Il sito legge lo stesso campo, quindi la voce rimanda alla pagina in cui il visitatore si trova già.
Alla call del 29/12 il team ha deciso di nasconderla sul sito.

## Punto di partenza

- `wp-package/track.php` stampa la sezione con `forestas_related_links()` e `forestas_detail_links_html()`
  (`inc/dettaglio.php`). La prima funzione è usata anche da `wp-package/poi.php` e, per gli enti, da `inc/entes.php`.
- La voce ha l'indirizzo `<sito>/?wmwp_detail=track&wmwp_id=<id>`, costruito dallo shard.
- Sul dev, il 29/12, la voce c'è su 777 tracce su 777: per 702 è l'unico collegamento, 75 ne hanno altri. In produzione non
  c'è ancora su nessuna.

## Requisiti

- <a id="r1"></a>**R1** — La pagina di un sentiero, di un itinerario o di un cammino non mostra, in italiano e in inglese,
  la voce aggiunta dallo shard che porta alla pagina stessa.
- <a id="r2"></a>**R2** — Il collegamento si riconosce dall'indirizzo (`wmwp_detail=track` e `wmwp_id` uguale all'id del
  percorso aperto), non dal testo né dal dominio: vale su ogni ambiente e anche se il testo cambia.
- <a id="r3"></a>**R3** — Se non restano altri collegamenti, la sezione «Collegamenti» non compare, nemmeno il titolo.
- <a id="r4"></a>**R4** — Ogni altro collegamento resta, nello stesso ordine: siti esterni, una news del sito, la pagina di un
  altro percorso (anche con un id simile, 3260 e non 326) o di un POI con lo stesso id. Nel dubbio il collegamento si mostra.
- <a id="r5"></a>**R5** — I collegamenti di POI ed enti non cambiano.

## Rischi

- **Un collegamento tolto per errore: risolto.** Si toglie solo un indirizzo con tutti e due i valori esatti di
  [R2](#r2). Lo stesso indirizzo è nella app e nel QR code delle schede PDF, quindi si può copiare a mano: sullo stesso
  percorso è un link a sé stesso e va tolto, su un altro percorso resta. Prova del 29/12: sul dev tolte 777 voci, tutte
  «Scheda completa», e rimasti tutti gli altri 143 link; su UAT e in produzione, dove la voce non c'è ancora, nessun link
  tolto (143 e 142 rimasti). Giusti anche gli undici casi difficili provati, che diventano test.
- **Ordine del rilascio: risolto.** oc:9240 è già in `develop` di `forestas` e sul dev; questa modifica lo raggiunge lì, e i
  due vanno in produzione insieme, con lo stesso rilascio di `forestas`. «Update Tracks on AWS», che scrive la voce in tutti
  i file, si lancia dopo il deploy, quando il sito ha già questa modifica.
- **Tornare indietro solo sul sito** fa ricomparire il link, perché la voce sta nei file delle tracce. Nessun dato si perde.

## Out of scope

- La voce nella app e nella webapp, e il campo `related_url` dello shard.

## Moduli toccati

Previsti, in `themes/forestas-child/`:

- `inc/dettaglio.php`, `wp-package/track.php`
- `tests/dettaglio.php`

E la pagina di conoscenza 8969, voce «Collegamenti».

In `forestas`, il puntatore di `wp-forestas` e i punti che dicono di aspettare questo filtro: `CLAUDE.md`,
`docs/howto/link-alla-scheda-sul-sito.md`, `docs/howto/deploy-automatico.md`,
`docs/knowledge/dettaglio-della-traccia-dati-forestas.md` e un commento in `app/Models/EcTrack.php`.

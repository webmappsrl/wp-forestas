# Mettere in opera le pagine delle carte su dev e UAT

Procedura per portare su un sito WordPress già installato (dev, UAT) il lavoro di oc:9120: la pagina `/carte` con la
mappa delle aree e le pagine `/carte/<area>` con i percorsi dell'area. Si fa una volta sola, dopo il merge. Il perché
delle scelte è in [9120-pagine-delle-carte.md](../knowledge/9120-pagine-delle-carte.md); per un sito ricreato da zero
vale [ricreare-wordpress-da-zero.md](ricreare-wordpress-da-zero.md).

1. **Plugin.** `WP_PACKAGE_REF` di `docker/scripts/init-wordpress.sh` punta al commit di `wp-package` 0.11.0 su `main`
   (`75ff2f7`). Basta `scripts/wordpress-up.sh` di forestas, che il deploy automatico lancia da solo quando cambia il
   puntatore di `wp-forestas` (dev con `develop` di forestas, UAT con `main`). Il controllo è `.wpf-ref` del plugin nel container.
   Fino a questo passo `/carte/<area>` risponde 404 e le card della mappa portano alla mappa interattiva, come oggi.
2. **Apply.** `bin/wordpress-config.sh applica` per vedere le differenze del rilascio (il template nuovo
   `template-pagina-aree`), poi `applica --conferma`. Va fatto a mano: il cron `allinea` applica da solo solo i menu.
3. **Pagine.** `bin/wordpress-config.sh pagine`: crea «Territori della Sardegna» (`/carte`) e la sua traduzione
   («Territories of Sardinia», `/en/carte`); poi `pagine --conferma`. Su UAT lontano dal reload della copia Drupal delle
   10:00. Le regole di rewrite delle aree si rigenerano da sole alla prima richiesta.
4. **Controllo.**
   - nel pannello «WP Package», «Pagine delle aree»: la riga «Territori della Sardegna» con l'overlay delle aree della
     home, disattivata («Impostato dal tema»);
   - `/carte/` e `/en/carte/` rispondono 200 con il titolo, la mappa e l'elenco delle aree;
   - `/carte/sarcidano/` e `/en/carte/sarcidano/` rispondono 200 con la foto, la breadcrumb «Home › Territori della
     Sardegna › Sarcidano» e la griglia: il numero dei percorsi è quello della card di Sarcidano nella home;
   - nella home, «Vedi i percorsi dell'area» della card porta a `/carte/<area>/`;
   - `/carte/coros/` ha il messaggio «In quest'area non ci sono ancora percorsi.» finché Coros non ha percorsi;
   - nel log di PHP non ci sono righe `wp-package` nuove.

## Da sapere

- **Se `applica` mostra differenze che non sono di questo rilascio** (su UAT al 10/12: due impostazioni di WPML),
  `applica --conferma` le riporta come nel repo. Per scrivere solo il template: `bin/wordpress-config.sh esporta --in
  <cartella fuori dal repo>`, una copia di `config/` con il file di quelle differenze preso dall'esportazione, poi
  `applica --da <copia>`: l'anteprima deve mostrare solo `template-pagina-aree`, e solo allora `--conferma`.
- **Su UAT la foto della testata è sfocata** finché non arriva oc:9105 (pagina di conoscenza, «Foto della testata su
  UAT»): non è un difetto di questa messa in opera.
- **I vecchi indirizzi `/carte/<slug>` di Drupal** che non sono aree dello shard rispondono 404: i redirect si decidono
  con il lancio (pagina di conoscenza, «Indirizzi di Drupal»).

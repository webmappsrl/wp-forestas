> Ticket: oc:9076
> Stato: chiusa il 2026-12-01 · approvata il 2026-12-01 (dopo la challenge)

# Il sito WordPress legge gli stati di accatastamento e percorribilità con gli identifier nuovi

Overview del child `forestas-child` (repo `wp-forestas`). Il pannello di aggiornamento dei dati dello shard, aggiunto
durante il lavoro ([R10](#r10)), sta nel plugin `wp-package`: overview in `wp-package/docs/features/<stesso slug>/`.

## Cosa cambia

Il sito torna a capire gli stati del sentiero che il Catasto scrive dopo oc:9074, oc:9077 e oc:9083:
accatastamento `validation-status-0` … `-6`, percorribilità `walkability-status-0` … `-5`.

- **I filtri della ricerca** «Validazione catastale» e «Percorribilità» mostrano gli stati nuovi in ordine da
  0, con i nomi dello shard.
- **Le tacche del dettaglio** contano come la scheda PDF dello shard: il livello è il valore-indicatore della
  delibera, il totale è il valore più alto. «2 su 6 · In fase di controllo, prima validazione o revisione»,
  «0 su 5 · Non percorribile».
- **Etichetta e fascia della percorribilità** prendono il colore della fascia della delibera: rosso per 0 e 1,
  arancione per 2 e 3, verde per 4 e 5.
- **Il semaforo «Stato della rete» della home** conta i sentieri per fasce di percorribilità, con tre scritte
  nuove e un totale che è la somma dei tre colori.
- **La barra in alto del dettaglio** mostra la percorribilità con il quadratino del colore, come il wireframe.
- **La pagina «Open data»**, in costruzione, è collegata dalla voce dell'header.
- **Gli enti** stanno nel pannello «Aggiornamento dei dati dello shard» del plugin, con «ogni quanto» e «Aggiorna ora».

## Perché

Il backend con gli stati nuovi è sul dev (merge di `forestas` #99) e su UAT (merge in `main` #100, 01/12 ore
14:38): sui due ambienti tutti i 757 sentieri hanno gli identifier nuovi, nel database e nell'indice
`ec_tracks`. Il child conosce ancora quelli vecchi, e su dev e UAT oggi:

- il semaforo della home segna 0 0 0 su 776 percorsi;
- l'etichetta della percorribilità nei risultati ha il testo bianco e nessuno sfondo, quindi non si legge;
- le tacche contano per posizione su scale vecchie, e la fascia della percorribilità non compare;
- i filtri mostrano gli stati nuovi in ordine sparso, e l'accatastamento ha in più l'opzione «Non verificato»
  per i percorsi senza stato.

Giuseppe, scrum del 01/12 ore 13:58: «se io ora vado nel VP a regola c'hai tutto spaccato […] Però ora mi
interessa che sistemi la parte WordPress».

## Punto di partenza

- `themes/forestas-child/inc/statuses.php`: `forestas_status_families()` dichiara nel registro del plugin
  (filtro `wmwp_status_families`) l'accatastamento con i cinque stati vecchi e `absent` su
  `validation-status-unverified`, con il suo nome; `FORESTAS_STATUS_LEGEND_NAMES` ha i nomi delle legende
  delle tacche con gli identifier vecchi. La percorribilità non la dichiara il child: è la scala generica a
  quattro stati del plugin (`wp-package/includes/status.php`, `wmwp_status_families()`).
- Le tacche oggi contano per posizione nel registro (`wmwp_status_level()` e `wmwp_walkability()` del plugin):
  totale = numero degli stati, stato di assenza compreso; livello = posizione. Il template del child
  (`wp-package/track.php`) scrive «<livello> su <totale> · <nome>» e la legenda «da 0 a <totale>».
- I nomi degli stati arrivano già dallo shard (oc:9018) e da oc:9083 portano il numero davanti
  («3 — Accreditamento parziale (…)»). Restano scritti nel child solo l'elenco degli stati, l'ordine, il
  nome dello stato di assenza e i nomi delle legende: ripieghi dichiarati, perché lo shard non pubblica
  l'elenco degli stati di una famiglia.
- `inc/search.php`: le faccette degli stati nascono dal registro (`forestas_search_status_facet()`); il plugin
  mostra solo i valori che hanno almeno un sentiero, e il nome dello stato di assenza del registro vince su
  quello del termine. L'etichetta della riga esclude lo stato di assenza (`badge_exclude`, decisione del
  18/11: niente etichetta per «Sconosciuta»).
- `style.css`: etichetta `.wmwp-badge--walkability-status-walkable`, `-partially-walkable`, `-not-walkable`,
  su `.wmwp-row__badge` che ha il testo bianco e non va a capo.
- `assets/css/dettaglio.css`: fascia `.wm-state--walkable`, `--partially-walkable`, `--not-walkable`;
  `inc/dettaglio.php` (`forestas_detail_walkability_html()`) la mostra solo per livello maggiore di zero. Il
  nome dello stato di accatastamento sta anche nella barra in alto del dettaglio (`.wm-stick__st`, che non si
  restringe).
- `inc/home.php`: `forestas_network_group()` mette un sentiero nel rosso se `not-walkable`, nel verde se
  `walkable` o `validated`, nel giallo se `under-review` o `pre-registration`; il totale è quello di tutti i
  percorsi della copia. Il plugin salva i conteggi e li ricalcola solo con una copia nuova dei sentieri o con
  una regola dal nome nuovo (`wmwp_tracks_counts()`).
- Test del child con gli identifier vecchi: `tests/search-facets.php`, `tests/dettaglio.php`,
  `tests/home.php`, `tests/entes-view.php`, `tests/entes-copy.php`.

## Requisiti

- <a id="r1"></a>**R1** — Nella ricerca e nelle pagine d'elenco i filtri «Validazione catastale» e
  «Percorribilità» hanno un'opzione per ogni stato che ha almeno un sentiero, in ordine di valore (0 → 6,
  0 → 5), ciascuna con il nome che arriva dallo shard, anche quella dello 0. Un percorso senza accatastamento
  conta nello 0; per la percorribilità non c'è un gruppo di assenza.
  - Verifica: [search-facets.php](../../../themes/forestas-child/tests/search-facets.php) › `accatastamento da 0 a 6, senza stato vale 0`
- <a id="r2"></a>**R2** — Nel dettaglio del percorso le tacche contano come la scheda PDF dello shard
  (`ForestasPrintSheet`, oc:9074): accese tante quanto il valore-indicatore, su un totale di 6 per
  l'accatastamento e di 5 per la percorribilità. Il testo è «<valore> su <totale> · <nome>», con il nome
  senza il numero davanti; la legenda (il riquadro che si apre con la «i») è «da 0 a <totale>» ed elenca
  tutti gli stati con il loro valore. Il nome di ogni stato nella legenda è quello dello shard quando almeno
  un sentiero ha quello stato; solo per gli stati che nessun sentiero ha resta il nome scritto nel child.
  Senza accatastamento: «0 su 6 · Non ancora catalogato». Senza percorribilità: «Dato non ancora
  disponibile», senza conteggio.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `accatastamento 4 su 6`
  - Verifica: [statuses.php](../../../themes/forestas-child/tests/statuses.php) › `stato senza sentieri: nome del child`
- <a id="r3"></a>**R3** — L'etichetta della percorribilità nei risultati e la fascia della percorribilità nel
  dettaglio hanno il colore della fascia della delibera: rosso per 0 e 1, arancione per 2 e 3, verde per 4 e
  5. L'etichetta c'è per ogni stato tranne l'1 «Non verificato», come prima per «Sconosciuta». La fascia,
  come nella scheda PDF, compare per ogni stato presente, compresi lo 0 e l'1, con il nome senza il numero
  davanti.
  - Verifica: [search-facets.php](../../../themes/forestas-child/tests/search-facets.php) › `nessuna etichetta per «Non verificato»`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `fascia anche sullo 0`
- <a id="r4"></a>**R4** — Il semaforo «Stato della rete» della home conta i sentieri per fasce di
  percorribilità: verde «Percorribili» (4 e 5), giallo «In verifica o in manutenzione» (2 e 3), rosso «Non
  percorribili o non verificati» (0 e 1); in inglese «Walkable», «Being checked or under maintenance», «Not
  walkable or not verified». Il totale è la somma dei tre colori (757 sul dev il 01/12): i percorsi senza
  percorribilità non si contano. I numeri sono quelli nuovi dalla prima visita dopo l'aggiornamento del child,
  senza aspettare la copia successiva dei sentieri.
  - Verifica: [home.php](../../../themes/forestas-child/tests/home.php) › `totale = somma dei tre colori`
  - Verifica: a mano — agente, 2026-12-01: home locale sullo shard del dev, 757 · 275 · 424 · 58
- <a id="r5"></a>**R5** — La scala a sei stati della percorribilità la dichiara il child, con il filtro
  `wmwp_status_families`; il registro degli stati di `wp-package` resta quello generico. Regola: ciò che arriva
  da wm-package sta nel plugin, ciò che arriva dallo shard sta nel child.
  - Verifica: [statuses.php](../../../themes/forestas-child/tests/statuses.php) › `percorribilità: 6 stati, nessuna assenza`
- <a id="r6"></a>**R6** — Nel child non resta nessun identifier di stato vecchio
  (`validation-status-unverified|under-review|pre-registration|validated|certified`,
  `walkability-status-unknown|not-walkable|partially-walkable|walkable`), né nel codice né nei test.
  - Verifica: a mano — agente, 2026-12-01: `grep -rnE` degli identifier vecchi su `themes/forestas-child`, nessuna riga
- <a id="r7"></a>**R7** — [UX] Ogni stato ha il nome scritto accanto al colore (etichetta, fascia, semaforo,
  tacche, barra in alto): il colore non è mai l'unico segnale (WCAG 1.4.1), e gli stati 0 e 1 hanno lo stesso
  rosso e si distinguono solo dal nome. Il testo di etichetta e fascia ha contrasto di almeno 4,5:1 (WCAG
  1.4.3). I nomi lunghi non spezzano il conteggio delle tacche («3 su 6» resta su una riga); l'etichetta della
  riga sta su una riga su desktop e va a capo solo sotto i 600px; nei filtri le righe dopo la prima rientrano
  sotto il nome; la barra in alto si restringe senza schiacciare il titolo; a 320px niente esce dallo schermo
  (WCAG 1.4.10). Un nome che non è nella lingua della pagina, anche nella legenda, è marcato con `lang`
  (WCAG 3.1.2).
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `legenda inglese: nome italiano dello shard marcato`
  - Verifica: a mano — agente, 2026-12-01: ricerca, filtri e dettaglio nel browser a 1280 e 320px, nessuno
    scorrimento orizzontale, conteggio su una riga, contrasti 6,8:1, 5,8:1 e 5,3:1
- <a id="r8"></a>**R8** — La barra che resta in alto scorrendo il dettaglio mostra a destra la percorribilità, come
  la tavola del sentiero del wireframe: un quadratino del colore della fascia della delibera (rosso 0–1, arancione
  2–3, verde 4–5) e il nome senza il numero davanti. Senza percorribilità, e per gli itinerari, a destra non c'è
  niente.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `barra in alto: percorribilità col quadratino rosso, nome senza numero`
- <a id="r9"></a>**R9** — La voce «Open Data» del menu di servizio dell'header, in italiano e in inglese, porta alla
  pagina «Open data» (`/open-data`, `/en/open-data`), che ha come contenuto solo «Pagina in costruzione» / «Page
  under construction». La pagina nasce come le altre pagine del sito, dal passo `pagine` con `config/pagine.json`,
  anche su un WordPress ricreato da zero.
  - Verifica: a mano — agente, 2026-12-01: `pagine` e `applica` in locale, le due pagine rispondono 200 e il link
    dell'header porta lì
- <a id="r10"></a>**R10** — Gli enti compaiono nel pannello «Aggiornamento dei dati dello shard» del plugin come gli
  altri dati: ultima copia buona, «ogni quanto» (predefinito 15 minuti, da 5 minuti a 24 ore) e «Aggiorna ora» con
  l'esito (riuscito, già in corso, errore). Le soglie interne degli enti (rinnovo fatto da una pagina quando WP-Cron
  è fermo) seguono l'intervallo scelto. La mappa route-type → layer della ricerca si aggiorna con «Aggiorna ora»
  della configurazione dell'app e resta in cache almeno due giri della configurazione. Con un plugin più vecchio,
  senza il pannello, tutto si aggiorna come prima.
  - Verifica: [data-sources.php](../../../themes/forestas-child/tests/data-sources.php) › `enti nel pannello con il loro evento e 15 minuti`

## Rischi

- **UAT è già rotto dal 01/12 ore 14:38**, ed è il collaudo che vede il cliente: il lavoro va rilasciato appena
  possibile. Percorso: `develop` e `main` di `wp-forestas`, puntatore di `wp-forestas` su `develop` di
  `forestas` (su indicazione del dev), poi `main` di `forestas`, che fa Giuseppe.
- **L'inglese dell'accatastamento si inserisce a mano in Nova** su dev, UAT e produzione, come quello dei
  route-type (oc:8969): il backend crea i termini `validation-status-*` solo in italiano. I sette testi, col
  numero davanti come l'italiano, sono quelli che la scheda PDF usa già (`lang/en.json` di `forestas`), e
  stanno in `notes.md`. Salvare in Nova non aggiorna file e indice dei sentieri: su dev e UAT lo fa il reset
  notturno, in produzione serve `php artisan wm:resync-taxonomy-where --app=1 --outputs-only`. Finché manca,
  la pagina inglese mostra il nome italiano marcato con `lang="it"`.
- **Una parte dei nomi delle legende resta scritta nel child** (ripiego dichiarato, oc:9018): quella degli
  stati che nessun sentiero ha (sul dev l'accatastamento 1, 5 e 6, la percorribilità 3 e 5). Se Forestas
  rinomina uno di quegli stati, la legenda lo mostra col nome vecchio finché un sentiero non lo prende.
- **La scala è scritta in più posti** — comando dello shard, scheda PDF, traduzioni del backend, registro del
  child — e la prossima correzione di Forestas li tocca tutti. Accettato: è la lacuna «lo shard non pubblica
  l'elenco degli stati di una famiglia», nella pagina delle lacune dello shard.
- **Sito e dati non cambiano nello stesso istante**: il child legge solo gli identifier nuovi ([R6](#r6)), quindi su
  un ambiente dove arriva prima uno dei due il sito è rotto fino all'arrivo dell'altro. Accettato: dev e UAT
  hanno già i dati nuovi, e in produzione backend e sito arrivano insieme dal puntatore.
- **Conteggi del semaforo salvati con la regola vecchia**: la regola cambia nome, così il plugin li ricalcola
  alla prima lettura ([R4](#r4)).
- **La prova in locale usa lo shard del dev**: al passaggio va ricostruita la cache dell'indice dei
  dettagli (trappola del CLAUDE.md di `wp-forestas`, oc:8990), altrimenti i dettagli danno 404.

## Out of scope

- **L'elenco completo degli stati letto dallo shard invece che scritto nel child**, con i nomi anche degli
  stati che nessun sentiero ha: serve un'API che lo shard oggi non ha. Va nella pagina delle lacune dello
  shard.
- **Il colore delle tacche**: resta uno per famiglia, come nel wireframe di oc:8783. La scheda PDF le colora
  per fascia già da prima di questo lavoro.

## Moduli toccati

In `wp-forestas` (il plugin nella sua overview):

- `themes/forestas-child/inc/statuses.php` — scale nuove nel registro, valore-indicatore, fasce, legende
- `themes/forestas-child/inc/search.php` — faccette degli stati, etichetta della riga, mappa dei layer con la
  configurazione
- `themes/forestas-child/inc/dettaglio.php` — indicatori a tacche, fascia della percorribilità
- `themes/forestas-child/wp-package/track.php` — testo e legenda delle tacche, barra in alto
- `themes/forestas-child/inc/home.php` — semaforo della home
- `themes/forestas-child/inc/entes.php` — enti nel pannello del plugin
- `themes/forestas-child/style.css`, `themes/forestas-child/assets/css/dettaglio.css` — colori a fasce, nomi lunghi,
  filtri, barra in alto, `Version` 1.21.33
- `themes/forestas-child/tests/` — `statuses.php` e `data-sources.php` nuovi; `dettaglio.php`, `search-facets.php`,
  `home.php`, `entes-copy.php`, `entes-view.php`
- `config/pagine.json`, `config/menu.json`, `docker/scripts/config/pagine.php` — pagina Open data
- `docker/scripts/init-wordpress.sh` — `WP_PACKAGE_REF` al `main` del plugin con il pannello (0.9.0)
- `docs/howto/ricreare-wordpress-da-zero.md`, `docs/howto/messa-in-opera-degli-enti.md`, `docs/knowledge/` (pagine
  8990, 9000, 9005, 9018), `CLAUDE.md`
- `docs/features/` di 9003, 9005 e 9018 — note di quei ticket rimaste fuori, in un commit a parte

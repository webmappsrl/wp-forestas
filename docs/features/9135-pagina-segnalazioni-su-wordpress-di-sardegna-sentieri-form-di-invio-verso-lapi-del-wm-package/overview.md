> Ticket: oc:9135
> Stato: chiusa il 2026-12-14 · approvata il 2026-12-14

# Pagina Segnalazioni su WordPress di Sardegna Sentieri: form di invio verso l'API del wm-package

Questa overview copre la parte di Sardegna Sentieri: pagina, menu, link «Segnala» nel dettaglio, stile,
configurazione e timer degli enti. Il form costruito dallo schema e l'invio all'API sono in
`wp-package`, nell'overview con lo stesso nome.

## Cosa cambia

Il sito ha la pagina «Segnalazioni», raggiungibile dal menu di servizio dell'header: il testo
introduttivo del form di Drupal e, sotto, il form di `wp-package`. Nel dettaglio di un sentiero
«Segnala» nella riga di azioni porta alla pagina con quel sentiero già scelto nel form. I vecchi
indirizzi del form di Drupal portano alla pagina nuova. Il rinnovo degli enti passa da 15 minuti a
1 minuto.

## Perché

- Quando il Drupal si spegne, chi percorre un sentiero deve poter continuare a segnalare un
  problema dal nuovo sito (customer request di oc:9135). Allo scrum del 14/12 il responsabile
  tecnico ha assegnato al dev tutta la parte WordPress delle segnalazioni.
- «Segnala» nella riga di azioni del dettaglio è nel wireframe oc:8783, come miglioria accettata
  nelle call col cliente del 17/09 e del 16/10
  ([decisioni.md](../8783-sardegna-sentieri-wireframe-v3/decisioni.md)); oc:9000 l'aveva tolto
  perché il primo rilascio non aveva le segnalazioni. Il wireframe apriva il modulo sotto la riga;
  il dev il 14/12 ha scelto di portare alla pagina del form con il sentiero già scelto, come fa
  Drupal, così lo script di reCAPTCHA si carica solo sulla pagina del form e non in ogni dettaglio.
- Solo i sentieri: su Drupal il form elenca solo i sentieri e il riquadro di segnalazione c'è solo
  nel loro dettaglio. Decisione del dev del 14/12.
- Il minuto per gli enti è la richiesta dello scrum del 14/12, finché non si sistema il modo in cui
  il sito legge enti e avvisi.

## Punto di partenza

- **Drupal.** Il form è il webform `segnalazione` su `/form/segnalazione` (`/en/form/segnalazione`
  in inglese): testo introduttivo, sentiero, comune o zona di provenienza, nome o nickname, email,
  segnalazione, file, privacy obbligatoria, «Invia la segnalazione». Nel dettaglio di un sentiero il
  riquadro «Segnala un problema sul sentiero» porta a `/form/segnalazione?nome_del_sentiero=<nid>`.
  Nel menu `links-utili---testata` la voce «Segnalazioni» («SEND a Report») segue «Contatti».
- **Menu.** Il `servizio-menu` di [config/menu.json](../../../config/menu.json) è Contatti, FAQ, App,
  Sentieri per tutti, Open Data (Contact, FAQ, App… in inglese). Le voci «Segnalazioni» e «Report an
  issue», messe da oc:8757 subito dopo Contatti con link `#`, le ha tolte oc:9000.
- **Dettaglio.** In [wp-package/track.php](../../../themes/forestas-child/wp-package/track.php) del
  child la riga di azioni (`forestas-azioni wm-actions`) ha Scarica, Stampa e Condividi. Il test
  [tests/dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) impone che nel template
  non ci sia «Segnala» (`template senza segnalazioni né recensioni`).
- **Indirizzi vecchi.** Il 301 dagli alias di Drupal
  ([inc/pagine-statiche.php](../../../themes/forestas-child/inc/pagine-statiche.php),
  [inc/redirect-drupal.php](../../../themes/forestas-child/inc/redirect-drupal.php)) copre pagine,
  contenuti importati e dettagli. Il form di Drupal non è un nodo: su UAT `/form/segnalazione` dà 404.
- **Timer.** In [inc/entes.php](../../../themes/forestas-child/inc/entes.php)
  `FORESTAS_ENTES_INTERVAL` vale 900 e il pannello «Aggiornamento dei dati dello shard» ammette per gli
  enti da 5 minuti a 24 ore (`forestas_entes_data_source()`). Gli avvisi
  ([inc/notices.php](../../../themes/forestas-child/inc/notices.php)) sono un transient di 60 secondi
  (`FORESTAS_NOTICES_TTL`).
- **Configurazione.** [.env-example](../../../.env-example) ha `WP_API_TOKEN`, il token del sito per
  lo shard, letto oggi solo dagli enti. All'avvio del container
  [docker/scripts/init-wordpress.sh](../../../docker/scripts/init-wordpress.sh) scrive dal `.env` le
  impostazioni di WP Package `wmwp_shard` e `wmwp_app_id`.
  [docker/configs/php/wordpress.ini](../../../docker/configs/php/wordpress.ini) ha
  `upload_max_filesize` e `post_max_size` a 64M, valori che valgono anche per le richieste web (PHP
  gira dentro Apache): non sono più bassi di quelli dello shard (32M a file, 64M a richiesta). La versione di `wp-package` è `WP_PACKAGE_REF` in
  [docker/scripts/init-wordpress.sh](../../../docker/scripts/init-wordpress.sh).

## Requisiti

- <a id="r1"></a>**R1** — La pagina «Segnalazioni» risponde su `/segnalazioni/` e, in inglese, su `/en/reports/`. Ha il testo introduttivo del form di Drupal nella sua lingua (solo i paragrafi, senza il contenitore `sase-hero` e il suo `<h1>`, perché l'h1 della pagina è già il titolo: WCAG 1.3.1, 2.4.6; con corretti i tre refusi decisi il 14/12: «attraverso compilando questo questo modulo qui» → «compilando questo modulo», la ripetizione finale «punto che stai segnalando.», e in inglese «during your path on the path?» → «on the trail?») e sotto il form di `wp-package`, con la testata e l'impaginazione delle altre pagine di servizio. È una pagina WordPress statica, fuori da `config/pagine.json`: il testo, che contiene un indirizzo email, sta solo nel contenuto della pagina e mai nel repo. Chi la crea le dà a mano anche la chiave `_wpf_pagina = segnalazioni` e il template, così il tema la trova con `forestas_page_url()` (link di [R4](#r4), redirect di [R3](#r3)) e le dà la testata; lo script `pagine` lavora solo sulle voci di `config/pagine.json` e non la tocca.
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `pagina Segnalazioni riconosciuta`
  - Verifica: a mano — agente, 2026-12-14: Chrome e VoiceOver sul sito locale, `/segnalazioni/` e `/en/reports/` con testo introduttivo, testata e form
- <a id="r2"></a>**R2** — Nel menu di servizio dell'header la voce «Segnalazioni» («Report an issue» in inglese) segue «Contatti» e porta alla pagina di [R1](#r1).
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `con la pagina: la voce di menu resta`
  - Verifica: [config/menu.json](../../../config/menu.json) › `Report an issue`
- <a id="r3"></a>**R3** — `/form/segnalazione` e `/en/form/segnalazione` portano con un 301 alla pagina di [R1](#r1) nella stessa lingua, senza il parametro `nome_del_sentiero`: il nid di Drupal non è l'id dello shard e preselezionerebbe un altro percorso.
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `form/segnalazione → pagina italiana`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `en/form/segnalazione → pagina inglese`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `destinazione senza parametri`
- <a id="r4"></a>**R4** — Nel dettaglio di un sentiero la riga di azioni ha «Segnala», un link con nome accessibile «Segnala un problema» (2.4.4, 4.1.2), che porta alla pagina di [R1](#r1) nella stessa lingua con quel sentiero già scelto nel form. Il link ha `rel="nofollow"`, perché i motori di ricerca non seguano 616 indirizzi del form. Non c'è nel dettaglio di itinerari, cammini e punti di interesse, né quando il form non è disponibile, né quando il `wp-package` installato non ha ancora il form: il child controlla che la funzione del plugin esista, così fra il `git pull` del child e il riavvio del container con il plugin nuovo il dettaglio non si rompe.
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `sentiero → «Segnala» verso la pagina con il sentiero`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `niente «Segnala» per un punto di interesse`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `form spento → niente «Segnala»`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `wp-package senza il form → niente «Segnala»`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `template con «Segnala» e senza recensioni`
- <a id="r5"></a>**R5** — Il form ha l'aspetto della specifica dei moduli del wireframe oc:8783 ([implementazione-wordpress.md](../8783-sardegna-sentieri-wireframe-v3/implementazione-wordpress.md)): errori in #B70827 (6,82:1 sul bianco, 1.4.3), conferma #1A1A1A su #E8F3EC (15,3:1), campi con bordo pieno (1.4.11), riga «* campo obbligatorio».
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `riga «* campo obbligatorio» prima del pulsante`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `casella con bordo #767676 sul bianco`
  - Verifica: [segnalazioni.php](../../../themes/forestas-child/tests/segnalazioni.php) › `campi non validi: bordo 2px #B70827 anche su testo, email e file`
- <a id="r6"></a>**R6** — Gli enti si rinnovano ogni minuto come valore predefinito, e nel pannello «Aggiornamento dei dati dello shard» si può scegliere da 1 minuto in su. Gli avvisi restano a 60 secondi.
  - Verifica: [entes-copy.php](../../../themes/forestas-child/tests/entes-copy.php) › `FORESTAS_ENTES_INTERVAL = 60`
  - Verifica: [data-sources.php](../../../themes/forestas-child/tests/data-sources.php) › `enti: da 1 minuto a 24 ore`
- <a id="r7"></a>**R7** — Le chiavi di reCAPTCHA si inseriscono solo nelle impostazioni di WP Package, non nel `.env`. Il token è documentato in `.env-example` e all'avvio del container finisce nelle impostazioni di WP Package: a differenza di shard e App, che si scrivono solo se vuote, si scrive a ogni avvio quando il `.env` ha un valore, così una rotazione arriva sia agli enti, che leggono `WP_API_TOKEN` dall'ambiente, sia alle segnalazioni. `compose.local.yml` imposta la variabile che in locale fa saltare la verifica di reCAPTCHA (requisito 9 dell'overview di `wp-package`). `WP_PACKAGE_REF` punta alla versione di `wp-package` con il form.
  - Non fatto: [`WP_PACKAGE_REF` aspetta il merge di wp-package](notes.md#2026-12-14--wp_package_ref-aspetta-il-merge-di-wp-package)

## Rischi

Superato quello della pagina statica da creare a mano: il passo, con la fonte del testo, la chiave `_wpf_pagina` e il
template, è in [docs/howto/pagina-segnalazioni.md](../../howto/pagina-segnalazioni.md). Ancora aperti, in
[notes.md](notes.md#follow-up):

- **Lo shard deve accettare il token del sito per le segnalazioni.** L'API legge
  `WM_REPORTS_CLIENT_TOKEN` (in `.env-example` di forestas vale `${WP_API_TOKEN}`), ma il 14/12 la
  riga manca nel `.env` degli shard di dev e UAT: senza, ogni invio prende 401. Va aggiunta nel
  deploy di oc:9129, prima della prova del form; la riga di stato della pagina WP Package lo mostra.
- **`WP_PACKAGE_REF` dipende da una versione di `wp-package`:** il child non può usare il form
  prima che quella versione esista.

Accettato, resta così:

- **Enti ogni minuto senza richiesta condizionale.** L'API degli enti non risponde 304, quindi il
  sito scarica l'elenco intero ogni minuto: carico in più sullo shard, accettato allo scrum del 14/12
  come soluzione provvisoria.

## Out of scope

- Le recensioni (il riquadro «Sei già stato qui? … Valuta la tua esperienza» di Drupal).
- Le segnalazioni dal dettaglio di itinerari, cammini e punti di interesse.
- L'import delle segnalazioni di Drupal e le notifiche: sono della parte Laravel.
- La chiave `filter` dello schema e i limiti di upload dei server dello shard: lavoro del backend
  (oc:9129).

## Moduli toccati

- [config/menu.json](../../../config/menu.json) — voci «Segnalazioni» e «Report an issue» nel menu di servizio.
- `themes/forestas-child/inc/segnalazioni.php` (nuovo), `themes/forestas-child/assets/css/segnalazioni.css` (nuovo),
  `themes/forestas-child/functions.php` — redirect del vecchio form, «Segnala» nel dettaglio, riga dei campi
  obbligatori, stile del form.
- `themes/forestas-child/wp-package/track.php` — «Segnala» nella riga di azioni.
- `themes/forestas-child/inc/entes.php` — enti ogni minuto, da 1 minuto in su nel pannello.
- `docker/scripts/init-wordpress.sh`, [.env-example](../../../.env-example), [compose.local.yml](../../../compose.local.yml)
  — token all'avvio, salto della verifica in locale.
- `docker/scripts/config/link.php` — commento sui link al vecchio form, che il 301 porta alla pagina nuova.
- Giro con VoiceOver sul resto del sito: `taxonomy-tipologia_da_sapere.php`, `inc/pagine-statiche.php`,
  `inc/dettaglio.php`, `wp-package/poi.php`, `templates/ente-detail.php`, `templates/entes-list.php`,
  `assets/css/dettaglio.css`, `style.css` (versione 1.21.51).
- `themes/forestas-child/style.css` — righe senza dato e «Area riservata» del footer nascoste dal child e non più dal
  Customizer ([notes.md](notes.md#decisioni), le knowledge 8757 e 8969).
- `themes/forestas-child/tests/` (`segnalazioni.php` nuovo, `dettaglio.php`, `entes-copy.php`, `entes-search.php`,
  `data-sources.php`, `search-facets.php`).
- [docs/howto/pagina-segnalazioni.md](../../howto/pagina-segnalazioni.md) (nuovo), [CLAUDE.md](../../../CLAUDE.md),
  [README.md](../../../README.md), `docs/howto/ricreare-wordpress-da-zero.md`,
  `docs/howto/messa-in-opera-degli-enti.md`, le knowledge 8969 e 8990.

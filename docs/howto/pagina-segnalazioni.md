# Creare la pagina «Segnalazioni»

> Ticket: oc:9135, oc:9179

La pagina `/segnalazioni/` (in inglese `/en/reports/`) ha il testo introduttivo del form di Drupal e sotto il form
delle segnalazioni di `wp-package`, che invia allo shard. La pagina gemella, per le recensioni dei sentieri, è in
[pagina-recensioni.md](pagina-recensioni.md). È una pagina statica fuori da `config/pagine.json`: nessuno
script la crea, e va creata a mano una volta su ogni ambiente (locale, dev, UAT, produzione). Il testo contiene un
indirizzo email e sta solo nel contenuto della pagina, mai nel repo: qui si dice dove leggerlo.

Il tema la trova dalla chiave `_wpf_pagina = segnalazioni`: senza la chiave il vecchio indirizzo
`/form/segnalazione` resta un 404, il link «Segnala» dei sentieri non compare e la voce del menu di servizio non si
vede (il child la toglie, perché sarebbe un link a un 404).

I comandi valgono su ogni ambiente, con il nome del container di WordPress dello shard (`wordpress-<APP_NAME>`,
in locale `wordpress-forestas`).

## Prima di cominciare

| Cosa | Dove |
|---|---|
| `wp-package` con il form (0.13.0, oc:9135 e oc:9179) | `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh` al commit di `wp-package` con il form, poi `scripts/wordpress-up.sh` di `forestas`; con un plugin più vecchio lo shortcode non è registrato e la pagina mostra `[wmwp_form id="segnalazione"]` come testo |
| Form nello schema dello shard | `config.json` dell'app con `OPTIONS.reports_enabled` acceso e il form `segnalazione` in `APP.report_form` (Nova, oc:9129); senza, la pagina mostra «Questo modulo non è disponibile in questo momento.» Nel form, `submit_label` e `success_message` nelle due lingue per il pulsante e la conferma, `"autocomplete": "address-level2"` sul campo del comune e `"autocomplete": "nickname"` su quello del nickname: senza, il browser non li compila da solo (1.3.5) |
| Chiavi di reCAPTCHA | solo in Impostazioni › WP Package › Moduli, generate nella console di reCAPTCHA di Google (https://www.google.com/recaptcha/admin) per i domini del sito; non stanno nel `.env`. In locale la verifica si salta (`WMWP_LOCAL_SKIP_RECAPTCHA` in `compose.local.yml`) |
| Token dello shard | `WP_API_TOKEN` nel `wp-forestas/.env` (`.env-example`), poi `scripts/wordpress-up.sh` di `forestas`: a ogni avvio finisce anche nelle impostazioni del form; lo shard ha lo stesso token in `WM_REPORTS_CLIENT_TOKEN` |
| Stato | Impostazioni › WP Package › Moduli: la riga «Stato» dice l'ultimo invio e l'ultimo errore |

## 1. Il testo

Il testo è quello del webform `segnalazione` di Drupal: nella copia del database Drupal, tabella `config`, riga
`name = 'webform.webform.segnalazione'`. L'italiano è nella riga con `collection = ''`, l'inglese in quella con
`collection = 'language.en'`; in tutte e due il testo è la chiave `'#text'` del primo elemento dentro `elements`.
Dal container di WordPress, che raggiunge la copia con i `DRUPAL_DB_*` del `.env`:

```bash
docker exec wordpress-<APP_NAME> wp --allow-root eval '
require "/usr/local/lib/wp-forestas/drupal.php";
$rows = wpf_drupal_connessione()->query( "SELECT collection, data FROM config WHERE name = \"webform.webform.segnalazione\"" );
foreach ( $rows as $row ) {
	$elements = (string) ( unserialize( $row["data"], [ "allowed_classes" => false ] )["elements"] ?? "" );
	preg_match( "/\x27#text\x27: \x27(.*)\x27\n/", $elements, $m );
	echo "== ", "" === $row["collection"] ? "it" : $row["collection"], "\n", str_replace( "\x27\x27", "\x27", $m[1] ?? "" ), "\n";
}'
```

Della pagina si tengono **solo i paragrafi** (`<p>`), senza il contenitore `<header class="sase-hero">`, il suo
`<h1>` e l'immagine: il titolo della pagina è già l'`h1` (WCAG 1.3.1, 2.4.6). Via anche le classi `sase-*` e lo stile
in linea del link. Tre refusi si correggono (decisi il 14/12):

- italiano: «attraverso compilando questo questo modulo qui» → «compilando questo modulo»;
- italiano: la ripetizione finale «punto che stai segnalando.» si toglie, ne resta una;
- inglese: «during your path on the path?» → «on the trail?».

Sotto i paragrafi, su una riga a sé, lo shortcode del form: `[wmwp_form id="segnalazione"]`.

Si salvano i due contenuti in due file sul computer da cui si lanciano i comandi, fuori dal repo (per esempio
`segnalazioni-it.html` e `segnalazioni-en.html`), e si cancellano alla fine.

## 2. Le due pagine

```bash
# Pagina italiana, in bozza: il comando stampa l'id
docker exec wordpress-<APP_NAME> wp --allow-root post create --post_type=page --post_status=draft --post_title='Segnalazioni' --post_name=segnalazioni --porcelain
# Pagina inglese, in bozza
docker exec wordpress-<APP_NAME> wp --allow-root post create --post_type=page --post_status=draft --post_title='Report an issue' --post_name=reports --porcelain
```

Con i due id (`<IT>`, `<EN>`):

```bash
# Traduzione: la pagina inglese nel gruppo di quella italiana (la lingua inglese di WPML è en-us)
docker exec wordpress-<APP_NAME> wp --allow-root eval '
$trid = apply_filters( "wpml_element_trid", null, <IT>, "post_page" );
do_action( "wpml_set_element_language_details", [ "element_id" => <EN>, "element_type" => "post_page", "trid" => $trid, "language_code" => "en-us", "source_language_code" => "it" ] );'
# Chiave della pagina, la stessa nelle due lingue
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <IT> _wpf_pagina segnalazioni
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <EN> _wpf_pagina segnalazioni
# Template di contenuto di Impreza «Pagina di testo» (config/post.json, template-pagina-testo), come FAQ e App:
# il primo comando stampa il suo id (<TPL>), lo stesso nelle due lingue
docker exec wordpress-<APP_NAME> wp --allow-root post list --post_type=us_content_template --name=pagina-testo --field=ID --suppress_filters=1
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <IT> us_content_id <TPL>
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <EN> us_content_id <TPL>
# Testata solo titolo, senza lo spazio dell'immagine in evidenza, come la pagina Cerca nel sito
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <IT> _wpf_testata titolo
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <EN> _wpf_testata titolo
# Contenuto, dai file del passo 1
docker exec -i wordpress-<APP_NAME> wp --allow-root post update <IT> - < segnalazioni-it.html
docker exec -i wordpress-<APP_NAME> wp --allow-root post update <EN> - < segnalazioni-en.html
# Pubblicazione
docker exec wordpress-<APP_NAME> wp --allow-root post update <IT> <EN> --post_status=publish
```

Il template «Pagina di testo» dà la testata con il titolo come unico `<h1>`, il percorso «Home › Segnalazioni» e
«Condividi». Con `_wpf_testata = titolo` la testata è il solo titolo centrato con il filo sopra, sul bianco, come in
Cerca nel sito: in wp-admin è il campo «Testata» → «Solo titolo centrato» della pagina. Senza `us_content_id` il
child usa comunque «Pagina di testo» (oc:9152, `inc/page-template.php`): scriverlo serve solo a vedere il template
scelto in «Layout pagina».

## 3. Menu di servizio

La voce «Segnalazioni» («Report an issue» in inglese) dopo «Contatti» è in `config/menu.json`: con la pagina creata
la collega `bin/wordpress-config.sh applica`, poi `applica --conferma` (o il cron `allinea`, che applica da solo le
differenze dei menu). Applicato prima della pagina, la voce resta un link fisso all'indirizzo scritto: finché la
pagina non c'è il child non la mostra (`forestas_report_menu_items()` in `inc/segnalazioni.php`), e compare da sola
quando la pagina è pubblicata. L'ordine consigliato resta: plugin con il form, pagina, poi menu.

## 4. Verifiche

- `/segnalazioni/` e `/en/reports/` rispondono 200, con un solo `<h1>` (il titolo), i paragrafi e il form;
- `/form/segnalazione?nome_del_sentiero=123` porta con un 301 a `/segnalazioni/`, `/en/form/segnalazione` a
  `/en/reports/`, senza il parametro;
- nel dettaglio di un sentiero la riga di azioni ha «Segnala», che apre la pagina con quel sentiero scritto e non modificabile;
  aprendo la pagina dal menu il sentiero si sceglie dall'elenco;
  negli itinerari, nei cammini e nei punti di interesse non c'è;
- il menu di servizio dell'header ha «Segnalazioni» dopo «Contatti»;
- un invio di prova solo in locale, verso lo shard locale: su dev e UAT un invio diventa una segnalazione vera dello
  shard.

# Creare la pagina «Valuta la tua esperienza»

> Ticket: oc:9179

La pagina `/valuta-la-tua-esperienza/` (in inglese `/en/rate-your-experience/`) ha il testo introduttivo del form di
Drupal e sotto il form delle recensioni di `wp-package`, che invia allo shard. Le recensioni approvate sullo shard si
vedono nella scheda del sentiero. È una pagina statica fuori da `config/pagine.json`, come «Segnalazioni»: nessuno
script la crea, e va creata a mano una volta su ogni ambiente (locale, dev, UAT, produzione).

Il tema la trova dalla chiave `_wpf_pagina = recensioni`: senza la chiave il vecchio indirizzo
`/form/valutazione-sentiero` resta un 404 e nella scheda non c'è «Scrivi una recensione». Come su Drupal la pagina non
ha una voce di menu: ci si arriva dalla scheda di un sentiero.

I comandi valgono su ogni ambiente, con il nome del container di WordPress dello shard (`wordpress-<APP_NAME>`,
in locale `wordpress-forestas`).

## Prima di cominciare

Plugin, chiavi di reCAPTCHA e token dello shard sono gli stessi delle segnalazioni:
[pagina-segnalazioni.md](pagina-segnalazioni.md), «Prima di cominciare».

Il form `recensione` deve essere nel `config.json` dell'app, in `APP.report_form`, con `OPTIONS.reports_enabled`
acceso (Nova). **Mettere il form nello schema accende le recensioni anche nelle schede dei sentieri**: su ogni ambiente
si fa quando lo shard le espone in lettura e quelle di Drupal sono già importate, altrimenti le schede dicono «Ancora
nessuna recensione» anche dove ce ne sono. Nello schema servono:

| Cosa | Perché |
|---|---|
| sentiero (`reportable`) con `required` e con `filter` sui soli sentieri (`route-type` → `route-type-trail`) | una recensione senza sentiero non si può mostrare; itinerari e cammini non hanno recensioni |
| `overall` (`rating`) | è la valutazione generale della testata: il nome del campo conta |
| gli altri `rating` | diventano da soli i «Dettagli della valutazione», con la loro etichetta |
| `author_name`, con un'etichetta che dica «visibile sul sito» e `"autocomplete": "nickname"` | il nome si pubblica, e chi scrive deve saperlo prima; senza `autocomplete` il browser non lo compila da solo (1.3.5) |
| `text` (`textarea`) | il testo della recensione |
| comune ed email, se servono alla moderazione | il sito non li mostra e non li conserva mai |
| privacy (`checkbox`, `required`) con `url` nelle due lingue | il link all'informativa |
| `submit_label` e `success_message`, in italiano e in inglese | il pulsante, e la conferma che dica che la recensione si vedrà dopo l'approvazione; senza, valgono i testi generici del plugin |

## 1. Il testo

Il testo è quello del webform `valutazione_sentiero` di Drupal: nella copia del database Drupal, tabella `config`, riga
`name = 'webform.webform.valutazione_sentiero'`, italiano con `collection = ''` e inglese con
`collection = 'language.en'`. Dal container di WordPress, che raggiunge la copia con i `DRUPAL_DB_*` del `.env`:

```bash
docker exec wordpress-<APP_NAME> wp --allow-root eval '
require "/usr/local/lib/wp-forestas/drupal.php";
$rows = wpf_drupal_connessione()->query( "SELECT collection, data FROM config WHERE name = \"webform.webform.valutazione_sentiero\"" );
foreach ( $rows as $row ) {
	$elements = (string) ( unserialize( $row["data"], [ "allowed_classes" => false ] )["elements"] ?? "" );
	preg_match( "/<p class=\"sase-p sase-hero__subtitle\">(.*?)<\/p>/s", $elements, $m );
	echo "== ", "" === $row["collection"] ? "it" : $row["collection"], "\n<p>", str_replace( "\x27\x27", "\x27", $m[1] ?? "" ), "</p>\n";
}'
```

Il comando stampa già il solo paragrafo, senza il titolo: l'`h1` è quello della pagina (WCAG 1.3.1, 2.4.6). In
locale la copia del database Drupal di solito è spenta: il testo si prende dalla pagina dello stesso nome di un altro
ambiente, o la si accende (`docs/howto/copia-database-drupal.md` in `forestas`).

Sotto il paragrafo, dopo una riga vuota, lo shortcode del form: `[wmwp_form id="recensione"]`.

Si salvano i due contenuti in due file sul computer da cui si lanciano i comandi, fuori dal repo (per esempio
`recensioni-it.html` e `recensioni-en.html`), e si cancellano alla fine.

## 2. Le due pagine

```bash
# Pagina italiana, in bozza: il comando stampa l'id
docker exec wordpress-<APP_NAME> wp --allow-root post create --post_type=page --post_status=draft --post_title='Valuta la tua esperienza' --post_name=valuta-la-tua-esperienza --porcelain
# Pagina inglese, in bozza
docker exec wordpress-<APP_NAME> wp --allow-root post create --post_type=page --post_status=draft --post_title='Rate your experience' --post_name=rate-your-experience --porcelain
```

Con i due id (`<IT>`, `<EN>`):

```bash
# Traduzione: la pagina inglese nel gruppo di quella italiana (la lingua inglese di WPML è en-us)
docker exec wordpress-<APP_NAME> wp --allow-root eval '
$trid = apply_filters( "wpml_element_trid", null, <IT>, "post_page" );
do_action( "wpml_set_element_language_details", [ "element_id" => <EN>, "element_type" => "post_page", "trid" => $trid, "language_code" => "en-us", "source_language_code" => "it" ] );'
# Chiave della pagina, la stessa nelle due lingue
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <IT> _wpf_pagina recensioni
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <EN> _wpf_pagina recensioni
# Template di contenuto di Impreza «Pagina di testo», come Segnalazioni: il primo comando stampa il suo id (<TPL>)
docker exec wordpress-<APP_NAME> wp --allow-root post list --post_type=us_content_template --name=pagina-testo --field=ID --suppress_filters=1
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <IT> us_content_id <TPL>
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <EN> us_content_id <TPL>
# Testata solo titolo, come Segnalazioni
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <IT> _wpf_testata titolo
docker exec wordpress-<APP_NAME> wp --allow-root post meta update <EN> _wpf_testata titolo
# Contenuto, dai file del passo 1
docker exec -i wordpress-<APP_NAME> wp --allow-root post update <IT> - < recensioni-it.html
docker exec -i wordpress-<APP_NAME> wp --allow-root post update <EN> - < recensioni-en.html
# Pubblicazione
docker exec wordpress-<APP_NAME> wp --allow-root post update <IT> <EN> --post_status=publish
```

## 3. Verifiche

- `/valuta-la-tua-esperienza/` e `/en/rate-your-experience/` rispondono 200, con un solo `<h1>` (il titolo), il
  paragrafo e il form;
- `/form/valutazione-sentiero?nome_del_sentiero=123` porta con un 301 a `/valuta-la-tua-esperienza/`,
  `/en/form/valutazione-sentiero` a `/en/rate-your-experience/`, senza il parametro;
- in fondo alla scheda di un sentiero c'è «Opinioni e recensioni» con «Scrivi una recensione», che apre la pagina con
  quel sentiero scritto e non modificabile; aprendo la pagina da sola il sentiero si sceglie dall'elenco;
- itinerari, cammini e punti di interesse non hanno né recensioni né link;
- la scheda di un sentiero non carica `recaptcha/api.js`;
- un invio di prova solo in locale: su dev e UAT un invio diventa una recensione vera da moderare sullo shard.

## Tornare indietro

Per spegnere le recensioni basta togliere il form `recensione` dallo schema in Nova: «Scrivi una recensione» sparisce e
i sentieri senza recensioni tornano come prima. Quelli che ne hanno le mostrano ancora.

Per tornare a un `wp-package` più vecchio di quello con `[wmwp_form]`, nell'ordine:

1. le pagine «Valuta la tua esperienza» e «Segnalazioni», nelle due lingue, in bozza
   (`wp post update <IT> <EN> --post_status=draft`): con il plugin vecchio mostrerebbero `[wmwp_form id="…"]` come testo;
2. poi il plugin. Le schede tornano da sole senza recensioni e senza «Segnala».

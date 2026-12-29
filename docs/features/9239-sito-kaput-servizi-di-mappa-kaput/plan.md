> Ticket: oc:9239
> Stato: seguito fino al Task 5, con 13 divergenze annotate in notes.md; i Task 6, 7 e 8 si fanno dopo il merge

# Sito e catasto restano su anche quando i bot aprono i filtri — piano

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans. I passi usano le caselle `- [ ]`.

**Goal:** sito e catasto reggono da soli se i bot tornano, e per chi visita il sito i filtri restano come sono.

**Architecture:** le voci dei filtri diventano bottoni che portano solo nome e valore; uno script compone l'indirizzo al clic. I nomi
nell'indirizzo cambiano, così l'Apache del container riconosce quelli vecchi con più valori e risponde 410 senza avviare WordPress.
Sull'Apache della macchina un tetto limita le richieste che arrivano insieme a WordPress, con una quota a parte per i bot che si
dichiarano.

**Tech Stack:** PHP 8.3, WordPress, JavaScript senza librerie, CSS, Apache 2.4.

**Spec:** [overview.md](overview.md)

## Global Constraints

- Codice solo in `wp-forestas`; in `forestas` il puntatore e una riga nelle due procedure di messa in opera di WordPress (dev e UAT).
- **Il repo è pubblico.** Valori del tetto, comandi della macchina, reti bloccate e nomi dei bot stanno solo nel ticket oc:9239.
- Tutto si prova su dev e poi su UAT ([R12](overview.md#r12)). In produzione arrivano lo stesso commit e la stessa configurazione.
- Nessun `git add`, `git commit` o `git push` durante l'esecuzione: il primo commit lo fa il dev. Messaggio proposto:
  `feat(oc:9239): filtri degli elenchi come bottoni, 410 agli indirizzi vecchi con più valori`.
- I campi `tipologia`, `tag`, `anno` e `argomento` non si rinominano: sono salvati nel meta `_wpf_griglia` delle pagine e in
  `config/pagine.json`. Cambia solo il nome nell'indirizzo.
- Identificatori in inglese; commenti e testi in italiano. Le classi CSS restano quelle di oggi.
- Test PHP solo nel container locale (`WMWP_LOCAL_TESTS=1`), atteso `PASS`:
  `docker exec wordpress-forestas wp --allow-root eval-file wp-content/themes/forestas-child/tests/<nome>.php`.
  Test JavaScript: `node --test themes/forestas-child/tests/js/*.test.cjs`.

## Review Focus

1. Un indirizzo vecchio con un filtro, salvato o trovato su Google: la lista si apre filtrata, e la voce scelta dopo si aggiunge con i
   nomi nuovi ([R4](overview.md#r4)): Task 1 e 2.
2. Da pagina 3 con un testo cercato: la voce riporta alla prima pagina e il testo resta, anche con virgolette, `&` e accenti
   ([R2](overview.md#r2)): Task 2.
3. Un valore scritto in maiuscolo o che non esiste: la lista si apre, e una voce accesa si riesce sempre a spegnere: Task 2.
4. Le pagine già salvate in produzione hanno nel meta i nomi di oggi: i loro filtri ci sono lo stesso: Task 1.
5. La ricerca del sito usa già `entity-type`: `robots.txt` e il 410 non la toccano: Task 1 e 3.

---

### Prima di cominciare

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#prima-di-cominciare)

- [x] Docker acceso e sito locale che risponde (`WP_URL` nel `.env`).
- [x] Lanciare tutti i test del child e salvare l'esito: serve a riconoscere un errore che c'era già.
- [x] Salvare le immagini «prima» dei sei stati provati sul prototipo: elenco con i gruppi aperti, due filtri scelti, mouse su una voce,
  mouse su un filtro attivo, mouse su un numero di pagina, telefono con i filtri aperti.

### Task 1: nomi nuovi nell'indirizzo

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-1)

Requisiti: [R3](overview.md#r3), [R4](overview.md#r4), [R6](overview.md#r6).

**Files:**
- Modify: `themes/forestas-child/inc/griglie.php`, `inc/entes.php`, `inc/term-links.php`, `templates/entes-list.php`
- Modify: `inc/da-sapere.php` (solo il commento: il filtro `request` su `tag` resta, perché l'indirizzo vecchio con un valore vale)
- Test: `tests/filters-params.php` (nuovo), `filters-robots.php`, `term-links.php`, `entes-route.php`, `list-search.php`,
  `page-grids.php`, `da-sapere-archive.php`

**Interfaces — Produces:**
- `FORESTAS_FILTER_PARAMS` in `inc/griglie.php`: campo → nome nell'indirizzo. Il nome vecchio è quello del campo.
  `[ 'tipologia' => 'categories', 'tag' => 'tags', 'anno' => 'years', 'argomento' => 'entity-types' ]`
- `forestas_filter_requested( string $field ): array` — i valori scelti nell'indirizzo, già puliti: dal nome nuovo o, se manca, da
  quello vecchio solo quando ha un valore
- `FORESTAS_ENTES_TYPE_FIELD = 'argomento'` al posto di `FORESTAS_ENTES_TYPE_PARAM`: stesso valore, ma non è più il nome nell'indirizzo
- `forestas_filtri_togli_url( array $campi, $url = false ): string` — riceve i campi e toglie sia il nome nuovo sia quello vecchio

- [x] **Step 1: scrivere `tests/filters-params.php`**, con il blocco iniziale di `tests/filters-robots.php`:

```php
$check( [ 'tipologia' => 'categories', 'tag' => 'tags', 'anno' => 'years', 'argomento' => 'entity-types' ] === FORESTAS_FILTER_PARAMS, 'i quattro nomi' );
foreach ( FORESTAS_FILTER_PARAMS as $field => $param ) {
	foreach ( [
		[ [ $param => 'a,b' ], [ 'a', 'b' ], 'nome nuovo, due valori' ],
		[ [ $field => 'a' ], [ 'a' ], 'nome vecchio, un valore: vale' ],
		[ [ $field => 'a,b' ], [], 'nome vecchio, due valori: non filtra' ],
		[ [ $param => 'b', $field => 'a' ], [ 'b' ], 'tutti e due: vince il nuovo' ],
		[ [ $param => [ 'a' ] ], [], 'un elenco al posto di un testo: non filtra' ],
	] as [ $get, $expected, $what ] ) {
		$_GET = $get;
		$check( $expected === forestas_filter_requested( $field ), "{$field}: {$what}" );
	}
}
```

- [x] **Step 2: portare i test esistenti ai nomi nuovi.** Dove un test passa i filtri in `$_GET` o confronta un indirizzo, usa
  `FORESTAS_FILTER_PARAMS[ $field ]`. Restano con i nomi di oggi le voci `campo` e il meta salvato di `page-grids.php`. In più:
  - `filters-robots.php`: ogni filtro è chiuso ai bot con tutti e due i nomi; `/cerca-nel-sito/?q=parco&entity-type=comune` resta aperto.
  - `entes-route.php`: `$_GET['argomento'] = 'comune'` filtra ancora; gli indirizzi generati hanno `entity-types`.
  - `da-sapere-archive.php`: i casi con un filtro si provano con `?tags=` e con `?tag=`.
- [x] **Step 3: lanciarli.** Atteso: `FAIL`, `forestas_filter_requested` non esiste.
- [x] **Step 4: scrivere il codice.** `forestas_filtri_scelti()` e `forestas_entes_page()` leggono con `forestas_filter_requested()`.
  Scrivono il nome nuovo: `forestas_list_search_form()`, `forestas_term_url()`, `forestas_entes_list_url()` e le pagine
  dell'elenco degli enti (`add_args`). `robots.txt` prende le chiavi e i valori di `FORESTAS_FILTER_PARAMS`.
- [x] **Step 5: rilanciarli.** Atteso: `PASS`.

### Task 2: voci e ✕ come bottoni

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2)

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R5](overview.md#r5).

**Files:**
- Modify: `themes/forestas-child/inc/griglie.php`, `assets/js/filtri.js`, `style.css` (con `Version: 1.25.0`, se no i browser tengono lo
  script vecchio)
- Test: `tests/filtri-attivi.php`, `tests/list-search.php`, `tests/filters-links.php` (nuovo), `tests/js/filter-url.test.cjs` (nuovo)

**Interfaces — Consumes:** `FORESTAS_FILTER_PARAMS`. **Produces:**
- Voce: `<button type="button" data-param="tags" data-value="abbigliamento">`, con dentro lo stesso contenuto di oggi; se è scelta, prima
  di `data-param` c'è `class="forestas-filtri__scelta"`
- ✕: `<button type="button" class="forestas-chip" data-param="tags" data-value="abbigliamento" aria-label="Togli il filtro Tag: abbigliamento">`
- `forestas_filtri_attivi_html()`: ogni voce ha `param` e `value` al posto di `url`. `forestas_filter_url()` si toglie: non la usa più nessuno
- `filterUrl( path, search, chosen, clicked )` in `filtri.js`: `chosen` è l'elenco di coppie `[ nome, valore ]` lette dai «Filtri attivi»,
  `clicked` la coppia cliccata; restituisce percorso e parametri. Si espone a Node come in `assets/js/unsaved-changes.js`

- [x] **Step 1: scrivere `tests/js/filter-url.test.cjs`:**

```js
test( 'la prima voce accende il filtro', () => assert.equal( filterUrl( '/eventi/', '', [], [ 'tags', 'a' ] ), '/eventi/?tags=a' ) );
test( 'una seconda voce si aggiunge', () => assert.equal( filterUrl( '/eventi/', '?tags=a', [ [ 'tags', 'a' ] ], [ 'tags', 'b' ] ), '/eventi/?tags=a,b' ) );
test( 'i gruppi si combinano', () => assert.equal( filterUrl( '/eventi/', '?tags=a', [ [ 'tags', 'a' ] ], [ 'years', '2026' ] ), '/eventi/?tags=a&years=2026' ) );
test( 'la voce scelta si toglie, e il nome non resta vuoto', () => assert.equal( filterUrl( '/eventi/', '?tags=a', [ [ 'tags', 'a' ] ], [ 'tags', 'a' ] ), '/eventi/' ) );
test( 'si torna alla prima pagina', () => assert.equal( filterUrl( '/en/enti/page/3/', '', [], [ 'entity-types', 'a' ] ), '/en/enti/?entity-types=a' ) );
test( 'da un indirizzo vecchio si passa ai nomi nuovi', () => assert.equal( filterUrl( '/eventi/', '?tag=a', [ [ 'tags', 'a' ] ], [ 'tags', 'b' ] ), '/eventi/?tags=a,b' ) );
test( 'un valore scritto in maiuscolo si spegne', () => assert.equal( filterUrl( '/eventi/', '?tags=A', [ [ 'tags', 'a' ] ], [ 'tags', 'a' ] ), '/eventi/' ) );
test( 'il testo cercato resta', () => {
	const url = filterUrl( '/eventi/page/2/', '?q=a%22b+%26+citt%C3%A0', [], [ 'tags', 'a' ] );
	assert.equal( new URLSearchParams( url.split( '?' )[ 1 ] ).get( 'q' ), 'a"b & città' );
} );
```

- [x] **Step 2: scrivere `tests/filters-links.php`**, che chiede le pagine al sito come `$get` di `da-sapere-archive.php`. Per le cinque
  liste, in italiano e in inglese:
  - senza filtri, in tutto l'HTML non c'è nessun indirizzo con un nome di filtro, nuovo o vecchio, neanche dentro un attributo;
  - con la prima voce scelta, ogni indirizzo con un filtro ha gli stessi filtri della pagina (numeri di pagina, altra lingua).
- [x] **Step 3: aggiornare `filtri-attivi.php` e `list-search.php`** al markup scritto sopra: due voci scelte danno due ✕ con il loro
  `data-value`, e «Togli tutti i filtri» resta un link senza filtri, anche da un indirizzo vecchio.
- [x] **Step 4: lanciarli.** Atteso: `FAIL`.
- [x] **Step 5: scrivere markup e script.** Un solo ascolto del clic su `document`, per ogni `[data-param]`. Gli altri parametri
  dell'indirizzo restano, tolti `paged` e i quattro nomi vecchi. Le virgole restano leggibili.
- [x] **Step 6: scrivere lo stile.** Il selettore `.forestas-filtri__voci [data-param]` prende il posto di `.forestas-filtri__voci a` con gli
  stessi valori, più ciò che azzera il bottone e ciò che oggi arriva dai link di Impreza:

```css
.forestas-filtri__voci [data-param] { width: 100%; margin: 0; border: 0; border-radius: 0; background: none; font: inherit; text-align: left; cursor: pointer; }
.forestas-filtri__voci [data-param], .l-main .forestas-chip { transition: background .2s, border .2s, color .2s; }
.forestas-filtri__voci [data-param]:hover { color: var(--color-content-link-hover, #D63D00); }
.l-main .forestas-chip { cursor: pointer; }
```

- [x] **Step 7: rilanciarli.** Atteso: `PASS`, e tutti i test JavaScript passati.

### Task 3: 410 agli indirizzi vecchi con più valori

Requisiti: [R4](overview.md#r4), [R11](overview.md#r11).

**Files:**
- Create: `docker/configs/php/filters-gone/it.html`, `docker/configs/php/filters-gone/en.html`
- Modify: `docker/configs/php/vhost.conf`, `docker/configs/php/Dockerfile` (copia la cartella in
  `/usr/local/share/wp-forestas/filters-gone`)
- Test: `themes/forestas-child/tests/filters-legacy.php` (nuovo)

- [x] **Step 1: scrivere il test**, che chiede le pagine al sito come `$get` di `da-sapere-archive.php`:

```php
$gone = [ '/tutte-le-news/?tag=a,b', '/tutte-le-news/?tag=a%2Cb', '/tutte-le-news/page/3/?tipologia=a&anno=2026', '/tutti-i-da-sapere/?q=x&tipologia=a&tag=b', '/enti/?argomento=comune,gal', '/en/eventi/?tag=a,b' ];
$open = [ '/tutte-le-news/?tag=a', '/tutte-le-news/?anno=&tipologia=news', '/tutte-le-news/?q=a,b&tag=a', '/tutte-le-news/?tags=a,b&years=2026', '/enti/?entity-types=comune,gal', '/cerca-nel-sito/?q=parco&entity-type=comune,gal' ];
```

  I primi danno 410 con un corpo sotto i 3 KB, senza `wp-content`, in inglese sotto `/en/`; gli altri 200.
- [x] **Step 2: lanciarlo.** Atteso: `FAIL`, 200 al posto di 410.
- [x] **Step 3: scrivere le due pagine**, senza risorse esterne. Il link è `./`; una riga di script toglie `/page/N/`.
  - Italiano: «Questo indirizzo non è più valido» · «I filtri di questo elenco hanno un indirizzo nuovo. Riparti dall'elenco e sceglili di
    nuovo.» · «Vai all'elenco»
  - Inglese: «This address is no longer valid» · «The filters of this list have a new address. Start again from the list and choose them.» ·
    «Go to the list»
- [x] **Step 4: scrivere la regola in `vhost.conf`, dentro `<VirtualHost>`.** Fuori da lì mod_rewrite la ignora (provato):

```apache
    Alias /filters-gone/ /usr/local/share/wp-forestas/filters-gone/
    <Directory /usr/local/share/wp-forestas/filters-gone>
        Require all granted
        AllowOverride None
    </Directory>
    ErrorDocument 410 /filters-gone/it.html
    <LocationMatch "^/en/">
        ErrorDocument 410 /filters-gone/en.html
    </LocationMatch>
    RewriteEngine On
    RewriteCond %{QUERY_STRING} "(^|&)(tag|tipologia|anno|argomento)=[^&]*(,|%2C)" [NC,OR]
    RewriteCond %{QUERY_STRING} "(^|&)(tag|tipologia|anno|argomento)=[^&].*&(tag|tipologia|anno|argomento)=[^&]" [NC]
    RewriteRule ^ - [G,L]
```

- [x] **Step 5: ricostruire l'immagine locale** con `scripts/wordpress-up.sh` di `forestas` e rilanciare il test. Atteso: `PASS`.

### Task 4: prova sul sito locale

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-4)

Requisiti: [R1](overview.md#r1), [R2](overview.md#r2), [R5](overview.md#r5).

- [x] **Step 1: clic veri con Chrome** sulle cinque liste, in italiano e in inglese: due voci accese e poi spente una per volta, voci di due
  gruppi insieme, «Togli tutti i filtri», pagina 2 con i filtri, una voce da pagina 2, una ricerca con i filtri accesi, «Indietro» da un
  contenuto, pagina ricaricata, stesso indirizzo in un'altra scheda, indirizzo vecchio con un filtro.
- [x] **Step 2: confronto con le immagini «prima»** nei sei stati. Atteso: nessun pixel diverso.
- [x] **Step 3: tastiera.** Con Tab si arriva a ogni voce aperta e il contorno si vede; Invio e Spazio la accendono e la spengono.
- [x] **Step 4: tutti i test del child.** Atteso: nessun `FAIL` che non ci fosse già prima di cominciare.
- [ ] **Step 5, il dev:** Safari, iPhone e VoiceOver. VoiceOver legge nome, numero di risultati e, su una voce accesa, «Togli il filtro».

### Task 5: documentazione e virtual host di dev e UAT

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-5)

Requisiti: [R6](overview.md#r6), [R11](overview.md#r11).

- [x] **Step 1: pagine di conoscenza.** 8759 e 8760: nomi nuovi negli indirizzi. 8990: `entity-types` e `FORESTAS_ENTES_TYPE_FIELD`. 9232: la
  sezione «Se i bot continuano ad aprire i filtri» dice cosa si è fatto, e i nomi da escludere in Impreza sono otto.
- [x] **Step 2: `CLAUDE.md`.** La trappola sulle voci dei filtri diventa: sono bottoni, e un link con più filtri riapre ai bot tutte le
  combinazioni; un filtro nuovo va in `FORESTAS_FILTER_PARAMS` e nel codice di WAI in Impreza.
- [x] **Step 3: `docs/howto/ricreare-wordpress-da-zero.md`.** Indirizzi di prova con i nomi nuovi, e il 410 fra i controlli.
- [x] **Step 4: virtual host versionati** (`docker/dev/…-le-ssl.conf`, `docker/uat/…-le-ssl.conf`). Dopo `ProxyPassReverse`, la riga
  `IncludeOptional /etc/apache2/conf-available/wp-forestas-limits.conf`: rifare la messa in opera non toglie le regole, e dove il file
  manca Apache parte lo stesso. In `forestas`, `docs/howto/messa-in-opera-wordpress-dev.md` e `-uat.md` dicono che il file sta nel ticket.
- [x] La pagina di conoscenza nuova sui filtri si scrive alla chiusura.

### Task 6: prove su dev

Requisiti: [R7](overview.md#r7), [R10](overview.md#r10), [R11](overview.md#r11), [R12](overview.md#r12). Dopo il merge, che rilascia su dev da
solo. dev si può fermare: il cliente non lo guarda. **Ogni scrittura su un server vuole prima il sì del dev.**

- [ ] **Step 1: scrivere nel ticket la configurazione completa**, con i comandi per esteso per dev, UAT e produzione, per metterla e per
  toglierla. Condizioni:
  - sta tutta in file nostri, mai in quelli dei pacchetti, e vale per ogni indirizzo che porta a WordPress;
  - i posti di visitatori e bot insieme stanno nella memoria libera, misurata su ogni macchina;
  - immagini, stili e script non occupano i posti delle pagine;
  - la pagina del 503 è un file della macchina, in italiano e in inglese, e dice al browser quando riprovare.
- [ ] **Step 2: provare il sito.** Un filtro acceso e spento in ogni lista; un indirizzo vecchio con un valore (200) e con due (410);
  `robots.txt` con gli otto nomi.
- [ ] **Step 3: mettere la configurazione**, dopo una copia dei file e il controllo della sintassi.
- [ ] **Step 4: tre prove di un minuto.** Atteso:
  - WordPress pieno: il catasto risponde in meno di un secondo, chi è in più riceve il 503;
  - indirizzi vecchi alla velocità dell'ondata del 27/12 (il numero è nel ticket): WordPress non si avvia e il catasto risponde;
  - un bot oltre la sua quota riceve il 503, un visitatore nello stesso momento 200.
- [ ] **Step 5: rilanciare il rilascio e ripetere la prova di WordPress pieno.** Atteso: le regole ci sono ancora.

### Task 7: prove su UAT

Requisiti: [R1](overview.md#r1), [R4](overview.md#r4), [R7](overview.md#r7), [R10](overview.md#r10), [R11](overview.md#r11), [R12](overview.md#r12).
Il cliente guarda UAT: le prove di carico durano un minuto, a un'ora decisa con il dev.

- [ ] **Step 1: togliere le difese provvisorie di UAT**, che coprirebbero il risultato.
- [ ] **Step 2: rilasciare su UAT e mettere la configurazione**, poi rifare tutte le prove di dev: filtri nelle cinque liste, indirizzi
  vecchi, `robots.txt`, le tre prove di un minuto, un altro rilascio.
- [ ] **Step 3: guardare per un giorno un bot vero**, che su UAT sta già aprendo i filtri. Atteso: agli indirizzi vecchi con più valori
  riceve 410, e nel log non apre nessun indirizzo nuovo con più valori.

### Task 8: rilascio in produzione

Requisiti: [R6](overview.md#r6), [R7](overview.md#r7), [R8](overview.md#r8), [R9](overview.md#r9), [R10](overview.md#r10). Di mattina, in
quest'ordine.

- [ ] **Step 1, il dev:** avviso per il catasto, con gli stessi destinatari di quello del sito.
- [ ] **Step 2, il dev:** i quattro nomi nuovi nel codice delle statistiche in Impreza.
- [ ] **Step 3:** la configurazione provata su dev e UAT, sull'Apache di produzione.
- [ ] **Step 4, il dev:** rilascio, come in `docs/howto/deploy-automatico.md` di `forestas`.
- [ ] **Step 5: controlli.** Un filtro acceso e spento in ogni lista; un indirizzo vecchio con un valore (200) e con due (410);
  `robots.txt` con gli otto nomi; una lista filtrata non manda la visita a WAI; il catasto risponde.
- [ ] **Step 6: togliere insieme le difese provvisorie** elencate nel ticket.
- [ ] **Step 7: guardare i log** subito, dopo un'ora, la sera e la mattina dopo: richieste per rete, 503, tempi del catasto. Se le difese
  nuove non bastano, le vecchie si rimettono con i comandi del ticket.

# Pagina Segnalazioni di Sardegna Sentieri — piano di implementazione

> Ticket: oc:9135
> Stato: seguito, con le divergenze di 3 task annotate in notes.md

> **Per chi esegue:** sub-skill richiesta `superpowers:subagent-driven-development` (consigliata) o
> `superpowers:executing-plans`, un task alla volta. I passi usano le caselle (`- [ ]`).
> **Nessun commit e nessun branch durante l'esecuzione:** le righe «Commit» sono il messaggio da
> usare alla chiusura, non un comando da lanciare.

**Obiettivo:** la pagina `/segnalazioni/` (`/en/reports/`) con il form di `wp-package`, la voce nel
menu di servizio, il link «Segnala» nel dettaglio dei sentieri, i 301 dal vecchio form di Drupal, gli
enti rinnovati ogni minuto e la configurazione di chiavi e token.

**Architettura:** un file nuovo del child, `inc/segnalazioni.php`, con il redirect, il link del
dettaglio e lo stile della pagina; il resto sono modifiche puntuali a `track.php`, `entes.php`,
`config/menu.json` e agli script Docker. La pagina si crea a mano su ogni ambiente con WP-CLI,
seguendo un howto nuovo; il suo testo non entra nel repo.

**Tecnologie:** WordPress, WPML, tema child di Impreza, WP-CLI, Docker (`init-wordpress.sh`).

**Spec:** [overview.md](overview.md), approvata il 2026-12-14 dopo la challenge. Dipende dal piano di
`wp-package` dello stesso ticket (versione `0.13.0`).

## Vincoli globali

- Repo pubblico: nessuna email, nessun nome, nessun token, nessun IP nei file, nei test e nei commit.
- Identificatori in inglese; prosa e commenti in italiano; testi visibili con `forestas_testo( 'it', 'en' )`.
- Test del child solo nel container locale, uno alla volta:
  `docker exec wordpress-forestas wp --allow-root --path=/var/www/html eval-file wp-content/themes/forestas-child/tests/<file>.php`.
  Mai su dev e UAT.
- Id del form nello schema di Forestas: `segnalazione` (costante `FORESTAS_REPORT_FORM_ID`).
- Chiave della pagina: `_wpf_pagina = segnalazioni`; slug `segnalazioni` (IT) e `reports` (EN).
- Enti: predefinito 60 secondi, intervalli `[ 60, 300, 900, 1800, 3600, 7200, 21600, 43200, 86400 ]`;
  avvisi a 60 secondi, invariati.
- Colori del wireframe: errori `#B70827`, conferma `#1A1A1A` su `#E8F3EC`.

## Cosa può andare storto (Review Focus)

1. **`wp-package` senza il form** (child aggiornato prima del container): il dettaglio non dà errori e
   non mostra «Segnala» → test nel Task 3.
2. **Pagina «Segnalazioni» non ancora creata:** niente link «Segnala» rotto, e il redirect non porta
   a una 404 → test nel Task 2 e nel Task 3.
3. **Vecchio indirizzo con parametri** (`/form/segnalazione?nome_del_sentiero=123`): 301 alla pagina
   senza il parametro → test nel Task 2.
4. **Dettaglio di un itinerario o di un cammino:** nessun «Segnala» → test nel Task 3.
5. **`.env` senza le chiavi di reCAPTCHA:** l'avvio del container non svuota i valori già salvati nel
   pannello → verifica nel Task 5.

---

### Task 1: Enti ogni minuto

Realizza [R6](overview.md#r6).

**File:**
- Modify: `themes/forestas-child/inc/entes.php` (`:56` `FORESTAS_ENTES_INTERVAL`, `:625` intervalli, `:1711` testo della pianificazione, docblock in testa)
- Modify: `themes/forestas-child/tests/entes-copy.php:220-222`, `themes/forestas-child/tests/data-sources.php:57-61,86`
- Modify: `CLAUDE.md` (riga «Aggiornamento dei dati dello shard»), `docs/knowledge/8990-enti-sul-sito-wordpress-elenco-enti-dettaglio-enti-slug-e-ricerca-dallapi-di-oc8965.md`, `docs/howto/ricreare-wordpress-da-zero.md`, `docs/howto/messa-in-opera-degli-enti.md`

**Interfacce:** nessuna nuova; `FORESTAS_ENTES_INTERVAL` vale `MINUTE_IN_SECONDS`.

- [ ] **Step 1:** nei test gli attesi diventano: `60 === FORESTAS_ENTES_INTERVAL`; intervallo di `forestas_quarter_hour` `60`; `[ 60, 300, 900, 1800, 3600, 7200, 21600, 43200, 86400 ] === $source['intervals']` («enti: da 1 minuto a 24 ore»); `60 === forestas_entes_interval()` con il pannello vuoto; pianificazione `wmwp_every_60`.
- [ ] **Step 2:** lancia `entes-copy.php` e `data-sources.php`: `FAIL`.
- [ ] **Step 3:** cambia costante, elenco e testo della pianificazione («Ogni minuto (enti dello shard)» con 60, altrimenti «Ogni %d minuti»). Il nome `forestas_quarter_hour` resta: rinominarlo lascerebbe un evento orfano sui siti esistenti.
- [ ] **Step 4:** i due test `PASS`.
- [ ] **Step 5:** nei quattro documenti «15 minuti» degli enti diventa «1 minuto», e in `CLAUDE.md` anche «i percorsi partono da 15 minuti» diventa «da 1 minuto». Controllo: `grep -rn "15 minuti" CLAUDE.md docs/knowledge docs/howto themes/forestas-child/inc/entes.php` non trova più gli enti.
- [ ] **Step 6:** commit `feat(oc:9135): entes refresh every minute`.

### Task 2: Redirect del vecchio form

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-2-redirect-del-vecchio-form)

Realizza [R3](overview.md#r3).

**File:**
- Create: `themes/forestas-child/inc/segnalazioni.php`
- Modify: `themes/forestas-child/functions.php` (require dopo `inc/redirect-drupal.php`, riga 319)
- Test: `themes/forestas-child/tests/segnalazioni.php`

**Interfacce:**
- Consuma: `forestas_page_url( string $key ): string` (`inc/pagine-statiche.php:41`, lingua corrente di WPML).
- Produce: costanti `FORESTAS_REPORT_FORM_ID = 'segnalazione'`, `FORESTAS_REPORT_PAGE_KEY = 'segnalazioni'`;
  `forestas_report_old_path_target( string $request ): ?string` (`form/segnalazione` e `en/form/segnalazione`
  → indirizzo della pagina nella lingua; null per altri percorsi o se la pagina non c'è).

- [ ] **Step 1: test che falliscono** con una pagina di prova con `_wpf_pagina = segnalazioni` e la traduzione inglese:
  - `forestas_report_old_path_target( 'form/segnalazione' )` → l'indirizzo italiano della pagina; `'en/form/segnalazione'` → quello inglese; `'form/altro'` → null.
  - Senza la pagina → null (Review Focus 2).
  - Il redirect usa solo il percorso: `?nome_del_sentiero=123` non arriva nella destinazione (Review Focus 3).
- [ ] **Step 2:** `FAIL`.
- [ ] **Step 3:** implementa la funzione e un `template_redirect` a priorità 8, solo su `is_404()`, con `wp_safe_redirect( $target, 301 )`, come in `inc/search.php:780-795`. Per l'inglese passa da `wpml_switch_language` prima di `forestas_page_url()`.
- [ ] **Step 4:** `PASS`; poi `curl -sI http://localhost:<porta>/form/segnalazione?nome_del_sentiero=123` nel locale dà `301` con `Location: …/segnalazioni/`.
- [ ] **Step 5:** commit `feat(oc:9135): 301 from the old Drupal report form`.

### Task 3: «Segnala» nel dettaglio dei sentieri

Realizza [R4](overview.md#r4).

**File:**
- Modify: `themes/forestas-child/inc/segnalazioni.php`, `themes/forestas-child/wp-package/track.php:134-140` (riga di azioni)
- Modify: `themes/forestas-child/tests/dettaglio.php:737-739`
- Test: `themes/forestas-child/tests/segnalazioni.php`

**Interfacce:**
- Consuma: `forestas_dettaglio_tipo( array $detail ): string` (`inc/dettaglio.php`, `sentiero` per `route-type-trail`),
  `wmwp_reports_available( string $form_id ): bool` e `wmwp_report_prefill_url( string $page_url, string $form_id, int $id ): string` (piano di `wp-package`, Task 2 e 3).
- Produce: `forestas_report_link_html( array $detail ): string` (stringa vuota se il tipo non è `sentiero`, se le
  funzioni del plugin non esistono, se il form non è disponibile o se la pagina non c'è).

- [ ] **Step 1: test che falliscono:**
  - Sentiero con form disponibile → `<a class="forestas-pulsante" href="…/segnalazioni/?<campo>=<id>" rel="nofollow">` con testo visibile «Segnala» e nome accessibile «Segnala un problema» (`aria-label`), «Report» / «Report a problem» in inglese.
  - Itinerario e cammino → `''` (Review Focus 4).
  - `wmwp_reports_available()` falso, oppure funzione assente (simulata con un filtro del test che fa rispondere al child come senza plugin) → `''` (Review Focus 1).
  - Pagina assente → `''` (Review Focus 2).
  - In `dettaglio.php` il controllo di oc:9000 diventa: il template contiene `forestas_report_link_html(` e ancora nessuna recensione (`'Recensioni: '`, `Opinioni e recensioni`).
- [ ] **Step 2:** `FAIL`.
- [ ] **Step 3:** implementa la funzione con `function_exists( 'wmwp_reports_available' )` e `function_exists( 'wmwp_report_prefill_url' )`; in `track.php` la chiamata va dopo `forestas_condividi( … )` nella `div.forestas-azioni`.
- [ ] **Step 4:** `segnalazioni.php` e `dettaglio.php` `PASS`.
- [ ] **Step 5:** commit `feat(oc:9135): report link in the trail detail`.

### Task 4: Stile del form e voce di menu

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-4-stile-del-form-e-voce-di-menu)

Realizza [R5](overview.md#r5) e [R2](overview.md#r2).

**File:**
- Create: `themes/forestas-child/assets/css/segnalazioni.css`
- Modify: `themes/forestas-child/inc/segnalazioni.php` (accodamento sulla pagina con `_wpf_pagina = segnalazioni`), `config/menu.json`

**Interfacce:**
- Consuma: classi `wmwp-report-*` del markup del plugin (piano di `wp-package`, Task 3 e 7).

- [ ] **Step 1:** CSS dalla specifica dei moduli del wireframe ([implementazione-wordpress.md](../8783-sardegna-sentieri-wireframe-v3/implementazione-wordpress.md)): errori `#B70827`, conferma `#1A1A1A` su `#E8F3EC`, campi con bordo pieno (contrasto 3:1 con lo sfondo, 1.4.11), riga «* campo obbligatorio», focus visibile. Accodato con `wp_enqueue_style( 'forestas-segnalazioni', get_stylesheet_directory_uri() . '/assets/css/segnalazioni.css', [ 'wmwp-reports' ], forestas_versione() )` solo su quella pagina.
- [ ] **Step 2:** in `config/menu.json`, menu `menu-servizio-menu`, dopo «Contatti»: `{ "titolo": "Segnalazioni", "destinazione": { "tipo": "pagina", "post_type": "page", "percorso": "segnalazioni", "url": "/segnalazioni/" }, … }` con gli altri campi vuoti come le voci vicine. In `menu-servizio-menu-en-us` la voce «Report an issue» con `percorso` `reports`, `url` `/en/reports/` e `originale: 1`; gli `originale` delle voci seguenti salgono di uno.
- [ ] **Step 3:** nel locale, con la pagina creata (Task 6), `bin/wordpress-config.sh applica` e poi: il menu di servizio mostra «Segnalazioni» dopo «Contatti» in italiano e «Report an issue» in inglese.
- [ ] **Step 4:** prova con Chrome (Claude) a 1440 e 390 px: contrasti degli errori e della conferma, focus, form dentro la pagina.
- [ ] **Step 5:** commit `feat(oc:9135): report form style and service menu entry`.

### Task 5: Chiavi, token e versione del plugin

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-5-chiavi-token-e-versione-del-plugin)

Realizza [R7](overview.md#r7).

**File:**
- Modify: `.env-example` (dopo `WP_API_TOKEN`, riga 69), `docker/scripts/init-wordpress.sh` (passo 6, righe 280-289; `WP_PACKAGE_REF` a riga 19), `compose.local.yml` (`environment`)

**Interfacce:**
- Produce: variabili `WP_RECAPTCHA_SITE_KEY`, `WP_RECAPTCHA_SECRET_KEY` (vuote nell'esempio, con il commento che le
  chiavi si generano nella console di reCAPTCHA per i domini del sito); `WMWP_LOCAL_SKIP_RECAPTCHA: "1"` in `compose.local.yml`.

- [ ] **Step 1:** in `init-wordpress.sh`, dopo il ciclo di shard e App, un secondo ciclo su `wmwp_recaptcha_site_key=${WP_RECAPTCHA_SITE_KEY:-}`, `wmwp_recaptcha_secret_key=${WP_RECAPTCHA_SECRET_KEY:-}`, `wmwp_reports_token=${WP_API_TOKEN:-}` che scrive l'option **a ogni avvio** se il valore non è vuoto, con un log che nomina l'option e non il valore.
- [ ] **Step 2:** `WP_PACKAGE_REF` al commit di `wp-package` con la versione `0.13.0` (dopo il merge di quel piano).
- [ ] **Step 3:** nel locale, `.env` con valori di prova: ricrea il container; `wp option get wmwp_reports_token` dà il valore del `.env`; cambia il valore, ricrea: dà quello nuovo. Con le due chiavi vuote nel `.env` i valori salvati restano (Review Focus 5).
- [ ] **Step 4:** `grep -n -E "RECAPTCHA|reports_token" .env-example docker/scripts/init-wordpress.sh compose.local.yml` mostra solo nomi, nessun valore.
- [ ] **Step 5:** commit `feat(oc:9135): reCAPTCHA keys and report token from the env`.

### Task 6: Pagina «Segnalazioni» e documentazione

> ⚠️ L'implementazione ha deviato da questo task: [notes.md](notes.md#task-6-pagina-segnalazioni-e-documentazione)

Realizza [R1](overview.md#r1).

**File:**
- Create: `docs/howto/pagina-segnalazioni.md`
- Modify: `docs/howto/ricreare-wordpress-da-zero.md` (rimando al passo), `CLAUDE.md` (riga della pagina statica)

- [ ] **Step 1:** l'howto dice, con i comandi WP-CLI per ambiente: creare la pagina italiana `segnalazioni` e la traduzione inglese `reports` collegate in WPML; dare a entrambe `_wpf_pagina = segnalazioni` e il template delle pagine di servizio; incollare il testo del webform `segnalazione` di Drupal (`#text` di `webform.webform.segnalazione` e della sua traduzione `en`), solo i paragrafi, senza `<header class="sase-hero">` e il suo `<h1>`, con i tre refusi corretti scritti nell'overview; sotto, lo shortcode `[wmwp_report_form id="segnalazione"]`; pubblicare. Il testo non si copia nell'howto: si indica dove leggerlo.
- [ ] **Step 2:** segui l'howto nel locale: `/segnalazioni/` e `/en/reports/` rispondono 200 con il testo e il form; un solo `<h1>` per pagina; da un dettaglio di sentiero il link «Segnala» apre la pagina con quel sentiero già scelto.
- [ ] **Step 3:** `grep -n "@" docs/howto/pagina-segnalazioni.md` non trova indirizzi email.
- [ ] **Step 4:** prova finale con Chrome (Claude) nel locale, con lo shard locale e `WMWP_LOCAL_SKIP_RECAPTCHA=1`: invio riuscito, errore su un campo, file troppo grande, 301 del vecchio indirizzo.
- [ ] **Step 5:** commit `docs(oc:9135): how to create the reports page`.

Prima della prova su dev servono le chiavi di reCAPTCHA (da generare con il dev) e la riga
`WM_REPORTS_CLIENT_TOKEN` nel `.env` dello shard (deploy di oc:9129): la riga di stato della pagina
WP Package dice se manca qualcosa.

> Ticket: oc:9120
> Overview approvata il 2026-12-10 · impronta `bb2491c2a1ba1a6bb3b6697d1f0f1d2222fe3bb6`

# Notes — Sito WordPress: pagine delle carte

## Modifiche ai requisiti

### 2026-12-10 — WP_PACKAGE_REF dopo il rilascio del plugin
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 10/12 (Task 5, passo 5)
- **Perché:** `WP_PACKAGE_REF` punta al merge del plugin in `main`, come `de423f4` per oc:9091: si scrive in questo
  branch quando `wp-package` 0.11.0 è in `main`, prima del merge di wp-forestas. L'altra metà del requisito è fatta: con
  il plugin 0.10.0 home e `/carte` mostrano la sezione delle aree con i link alla mappa interattiva, `/carte/<area>`
  risponde 404 e il log non ha errori (note del plugin, «Prove nel browser e di accessibilità», «Plugin di develop»).

### 2026-12-10 — WP_PACKAGE_REF al rilascio di wp-package 0.11.0
- **Requisito:** [R8](overview.md#r8)
- **Effetto:** fatto
- **Decide:** dev, con il merge dei due branch chiesto il 10/12
- **Perché:** `wp-package` 0.11.0 è in `main` con il merge commit `75ff2f7` («Merge branch 'develop'», dopo la PR #13):
  `WP_PACKAGE_REF` punta a quel commit, in questo branch, prima del suo merge, come per oc:9091.

### 2026-12-10 — verifica su dev e UAT dopo il merge
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** non fatto
- **Decide:** dev, con il piano approvato il 10/12 (Task 5, passo 4)
- **Perché:** dev e UAT ricevono il lavoro solo dopo il merge. La parte dei documenti è fatta: pagina di conoscenza
  9120, `docs/howto/messa-in-opera-delle-carte.md` e il paragrafo di `docs/howto/ricreare-wordpress-da-zero.md`.

### 2026-12-10 — verificato su dev e UAT
- **Requisito:** [R10](overview.md#r10)
- **Effetto:** fatto
- **Decide:** dev, con il rilascio su dev e su UAT chiesto il 10/12
- **Perché:** messa in opera fatta e controllata su tutti e due gli ambienti con i dati veri; esiti in «Messa in opera
  e verifica su dev e UAT».

## Divergenze dal piano, task per task

- **Task 1**: senza un overlay scelto nella Home, `forestas_areas_overlay_url()` prende il primo overlay **con aree**
  della lingua, non il primo in assoluto: un overlay senza aree davanti in elenco avrebbe lasciato Carte senza riga.
  `tests/carte.php`, se la pagina Carte manca, la crea e si rilancia in un processo nuovo: `forestas_pagina_per_chiave()`
  ricorda le pagine della lingua in una cache statica, che il plugin riempie già su `init`.
- **Task 2**: il template `template-pagina-aree` è entrato nel sito locale con `applica --conferma` (l'anteprima
  mostrava solo lui), non a mano. La copia di Drupal per `pagine` è stata letta dal tunnel verso la copia di UAT
  (procedura «Lavorare dal locale sulla copia di UAT»): il container locale della copia non esiste su questo Mac.
- **Task 3**: la testata dell'area è quella delle pagine statiche (`.forestas-testata`, titolo centrato col filo
  colorato, come `sase-hero--is-center-aligned` di Drupal) nella variante `forestas-testata--small`, non la `.wm-hero`
  dei dettagli, che ha il titolo a sinistra: sulle pagine dell'area quindi `dettaglio.css` non si carica. Misure da
  `sase-hero--sm` del CSS di produzione di sardegnasentieri.it (`/carte/sarcidano`): metà della finestra, fra 25 e
  30rem; descrizione nella colonna di 960px (`sase-container--xs`), 3,75rem sopra e 2,5rem sotto, filo sotto; griglia
  con 1,875rem sopra e 3,75rem sotto. La breadcrumb sta sotto la testata come in tutte le pagine del sito (Drupal la
  mette sopra). `style.css` 1.21.39.
- **Task 4**: prove sul WordPress locale con la copia dello shard locale invece che con i dati del dev; il motivo e gli
  esiti sono nelle note del plugin (`wp-package`, stessa cartella), «Prove nel browser e di accessibilità».
- **Fuori dai task** (10/12, chiesto dal dev): il giro di accessibilità e screen reader su tutto il sito e le card dei
  caroselli della home (icona sulla foto, senza sillabazione) hanno allargato il lavoro oltre `/carte`. File toccati
  per questo: `assets/js/home-slider.js`, `assets/js/home-carousels.js`, `assets/css/home.css`, `style.css`,
  `inc/home.php` (nome del modulo di ricerca), `inc/search.php`, `inc/dettaglio.php`, `wp-package/poi.php` e
  `wp-package/track.php` (testi alternativi delle foto), i loro test e le pagine di conoscenza 8757, 8969 e 9005.
  Correzioni e motivi in «Giro di accessibilità del sito» e in «Bug trovati».
- **Task 5**: `docs/howto/ricreare-wordpress-da-zero.md` ha un paragrafo su `template-pagina-aree` anche se la sequenza
  non cambia: il `CLAUDE.md` chiede di aggiornare quella pagina a ogni lavoro che cambia `config/`, come oc:9003 per
  `template-pagina-griglia`. `WP_PACKAGE_REF` è passato al commit di `wp-package` 0.11.0 su `main` (`75ff2f7`) dopo il
  merge del plugin, prima del merge di questo branch.

## Bug trovati

- **`/carte` senza l'aspetto della home** (segnalato dal dev, 10/12): `[forestas_areas]` scriveva la sezione delle
  aree senza la sua fascia (`.forestas-home`, `.forestas-home__section--areas`, sfondo chiaro) e `home.css` si caricava
  solo sulla front page: mappa senza i colori delle fasce, card senza stile, titolo a sinistra. Il test confrontava solo
  l'HTML interno della sezione, che con i dati di prova è vuoto. Ora lo shortcode scrive la stessa fascia della home
  (`forestas_home_section_html()`, usata anche dalla home), `home.css` si carica anche sulla pagina Carte, e il test
  confronta con la home vera dopo il ripristino dei dati. Nella stessa correzione: niente «Condividi» su Carte, come
  `/carte` di Drupal (i pulsanti AddToAny ci sono solo su pagine come Contatti), e niente spazio bianco fra la
  breadcrumb e la fascia. `style.css` 1.21.40.
- **Filo rosso di Sentieri su `/carte` e sulle pagine delle aree** (segnalato dal dev, 10/12): `testata_da: "sentieri"`,
  scelta nel piano per dare a Carte una testata, portava con sé anche il colore di Sentieri, e le aree prendono il colore
  della pagina Carte. Su Drupal `/carte` e `/carte/<area>` hanno il filo delle pagine senza sezione (misurato nel
  browser: `--custom-theme-brand-color`), che sul sito è il colore `base` (terra, come FAQ, Contatti e il titolo «Aree
  territoriali» della home). Ora `forestas_sezione_pagina()` dà `base` alla chiave `carte`, in italiano e in inglese;
  test in `tests/carte.php`.
- **Nomi delle card dei caroselli della home spezzati col trattino** (segnalato dal dev, 10/12): la sillabazione
  automatica messa nel giro di accessibilità (`hyphens: auto` in `home.css`) perché sui telefoni le parole lunghe
  uscivano dalla card fa sillabare il browser ovunque può, anche su desktop dove la parola starebbe intera nella riga
  dopo («percor-renza», «tema-tici»). Senza, il problema torna: nel catasto il nome divide la riga con l'icona (50 px), e
  «Escursionismo» (112 px, 128 su desktop) o «Transhumance» (115, 131) stanno interi solo da 1440 px. Provate sul
  locale a 14 larghezze, IT ed EN, tre soluzioni (icona sulla foto con una card e mezza sotto i 400 px e margini
  interni a 14 px; meno card per schermata; nome più piccolo). Scelta del dev: la prima, per tutte le card con quello
  stile, cioè i due caroselli della home, catasto e catalogo (il catalogo prenderà l'icona quando lo shard scriverà il
  filtro `itinerary-type`). Fatto: sillabazione tolta, icona per due terzi sulla foto (la parte sotto il bordo resta
  sopra la riga del tipo, che sulle card strette arriva sotto l'icona), una card e mezza sotto i 400 px
  (`home-carousels.js` e `home.css`). Misura nel browser da 320 a 1440 px (17 larghezze, IT ed EN, Chromium, Firefox,
  WebKit): rossa su 34 casi su 34 prima, verde dopo; test in `tests/home.php` rosso prima, verde dopo; axe pulito sulla
  home a 390 e 1440 px; col Tab la card con il focus è sempre intera. `style.css` 1.21.46.
- **Test delle carte rosso dopo l'isolamento dei test del plugin** (10/12): per la review finale i test delle aree del
  plugin tolgono i filter del tema su `wmwp_area_page_rows`, compresa la fixture che usa anche `tests/carte.php`, che
  prova proprio la riga del tema. Ora la fixture ha `theme_rows`, che il test chiama per rimettere il filter del child.

## Decisioni

- **Icona delle card dei caroselli sulla foto, una card e mezza sotto i 400 px** (scelta del dev, 10/12): fra le tre soluzioni
  provate per i nomi spezzati, la sola che tiene interi i nomi a ogni larghezza senza togliere card su tablet e
  desktop. Vale per tutte le card con quello stile, i caroselli catasto e catalogo della home. Si allontana dalla tavola
  di oc:8783, che ha l'icona accanto al nome.

- **Pagina dell'area con l'elenco dei percorsi, come Drupal** (scelta del dev, 10/12, confermata dopo la rilettura delle
  fonti): resta la griglia con i filtri. Le fonti della «pagina di sintesi» sono il resoconto della riunione del 12/08
  (§ 5, «Pagine di area») e la tav. 9 del wireframe di oc:8783; la sintesi non è chiara né disegnata (nel wireframe,
  sia nella copia di lavoro sia nell'originale condiviso con Forestas, la tav. 9 ha solo una scheda di testo con
  quattro punti) e viene da una call vecchia.
- **Aree con 0 percorsi fuori dalla sitemap** (scelta del dev, challenge del 10/12): Coros ha 0 percorsi su dev e su UAT; la
  card resta senza pulsante come oggi e la pagina, che nessun link del sito raggiunge, non va nella sitemap finché
  l'area non ha percorsi. Risponde comunque al suo indirizzo, con il messaggio di [R7](overview.md#r7).
- **Scelte del piano, approvate dal dev con il piano (10/12)**: `/carte` ha la testata «Solo titolo centrato», perché
  `/carte` di Drupal ha il solo titolo, senza foto (chiave `testata` nuova in `config/pagine.json`); la voce di mezzo
  della breadcrumb dell'area è il titolo della pagina Carte, «Territori della Sardegna», come la breadcrumb di Drupal
  (Home › Territori della Sardegna); la foto della testata è la conversione 1440×500 dell'area, che esiste su dev e su
  UAT; la griglia dell'area ha tutti i filtri della ricerca tranne «Aree geografiche», compresi «Tipo di percorso» e
  «Aree catastali». Scartato: un'etichetta fissa «Carte» nella breadcrumb, che su Drupal non c'è.
- **Indirizzi delle zone di Drupal annotati, redirect dopo** (scelta del dev, 10/12): `/carte/<area>` si costruisce sulle 39
  aree dell'overlay. Gli indirizzi `/carte/<slug>` di Drupal si annotano qui sotto, tutti e 34; i 14 con lo slug di
  un'area funzionano da soli (per esempio `/carte/supramontes`), per gli altri il redirect si fa dopo, se serve, per
  quelli necessari.

## Indirizzi `/carte/<slug>` di Drupal (ricerca del 10/12)

Fonti: copia del database Drupal su UAT (dump del 10/12, ultima modifica dei nodi 09/12), codice Drupal (copia in
`/root/sardegnasentieri.zip` su UAT), home del WordPress di dev e UAT per i percorsi delle aree.

### Come li serve Drupal

- Le zone sono i 34 termini del vocabolario `zona_geografica`; lo slug dell'indirizzo è il campo `field_slug` del
  termine (in inglese il nome è lo stesso per tutte e 34).
- L'indirizzo lo serve la view `carte` (path `carte/%`, 12 risultati per pagina, filtro contestuale
  `field_zona_geografica`). Il modulo custom `carte_views` (`carte_views_views_query_alter`) cerca il termine con quel
  `field_slug` nel vocabolario `zona_geografica` e filtra per il suo id.
- Nessun alias in `path_alias` e nessun modulo di redirect: un indirizzo esiste finché esiste il termine con quello slug.
  In inglese l'indirizzo è `/en/carte/<slug>`, con lo stesso slug.
- Le zone vengono dalle carte escursionistiche stampate nel 2009 (notizia di Forestas del 19/08/2009: «sono state
  pubblicate 12 carte escursionistiche», per Baronie, Goceano, Guilcer-Barigadu, Mandrolisai, Supramonte ogliastrino,
  Gennargentu, Gennargentu ogliastrino, Barbagia, Sarcidano, Tacchi d'Ogliastra, Barbagia di Seulo, Iglesiente e
  Gerrei). Su Drupal i contenuti di tipo `carta` collegati alle zone sono 12 (nove carte, più la carta 14 in tre
  lingue); una carta può coprire più zone (la «Carta 8 - Sarcidano» ne ha sette). Il referente di Forestas, riunione SAL del
  01/04: zone «alfa numerico», senza geometria, «non ortogonale alle zone geografiche nuove».

### Elenco

Contenuti pubblicati della zona su Drupal; nell'ultima colonna, i percorsi dell'area dello shard con lo stesso slug
(uguali su dev e UAT, home del 10/12).

| Indirizzo | Zona | Sentieri | Itinerari | POI | Carte | Area dello shard con lo stesso slug |
|---|---|---:|---:|---:|---:|---|
| `/carte/anglona` | Anglona | 1 | 1 | 1 | 0 | sì, 3 percorsi |
| `/carte/arci-grighine` | Arci Grighine | 5 | 1 | 6 | 1 | sì, 7 percorsi |
| `/carte/baratz-porto-conte` | Baratz-Porto Conte | 3 | 2 | 16 | 3 | no |
| `/carte/barbagia` | Barbagia | 29 | 28 | 55 | 4 | no |
| `/carte/barbagia-di-seulo` | Barbagia di Seulo | 17 | 4 | 42 | 4 | sì, 26 percorsi |
| `/carte/barbagia-nuorese` | Barbagia Nuorese | 26 | 8 | 17 | 0 | no |
| `/carte/baronie-e-montalbo` | Baronie e Montalbo | 41 | 8 | 28 | 1 | no |
| `/carte/campidano-di-cagliari` | Campidano di Cagliari | 12 | 5 | 35 | 0 | sì, 14 percorsi |
| `/carte/campidano-di-oristano` | Campidano di Oristano | 3 | 2 | 2 | 0 | no |
| `/carte/gallura` | Gallura | 12 | 11 | 37 | 0 | no |
| `/carte/gennargentu` | Gennargentu | 22 | 24 | 51 | 5 | no |
| `/carte/gennargentu-ogliastrino` | Gennargentu Ogliastrino | 39 | 5 | 48 | 2 | sì, 44 percorsi |
| `/carte/gerrei` | Gerrei | 13 | 8 | 30 | 2 | no |
| `/carte/goceano` | Goceano | 19 | 0 | 10 | 0 | sì, 20 percorsi |
| `/carte/guilcer-barigadu-mandrolisai` | Guilcer-Barigadu-Mandrolisai | 30 | 22 | 77 | 2 | no |
| `/carte/gutturu-mannu` | Gutturu Mannu | 22 | 4 | 66 | 0 | sì, 32 percorsi |
| `/carte/iglesiente` | Iglesiente | 58 | 36 | 129 | 0 | no |
| `/carte/linas-monreale` | Linas - Monreale | 36 | 1 | 44 | 0 | no |
| `/carte/marghine` | Marghine | 24 | 1 | 33 | 0 | sì, 27 percorsi |
| `/carte/marmilla` | Marmilla | 0 | 2 | 1 | 1 | no |
| `/carte/meilogu` | Meilogu | 14 | 1 | 12 | 0 | no |
| `/carte/monte-minerva` | Monte Minerva | 7 | 1 | 10 | 0 | no |
| `/carte/monteacuto` | Monteacuto | 13 | 8 | 5 | 0 | no |
| `/carte/montiferru` | Montiferru | 0 | 3 | 6 | 0 | sì, 3 percorsi |
| `/carte/nurra` | Nurra | 13 | 1 | 0 | 0 | no |
| `/carte/pedra-bianca-tepilora` | Pedra Bianca-Tepilora | 24 | 2 | 35 | 0 | no |
| `/carte/planargia` | Planargia | 0 | 2 | 1 | 0 | sì, 2 percorsi |
| `/carte/sarcidano` | Sarcidano | 13 | 0 | 33 | 3 | sì, 13 percorsi |
| `/carte/sarrabus-sette-fratelli` | Sarrabus-Sette Fratelli | 23 | 8 | 53 | 0 | no |
| `/carte/sassarese` | Sassarese | 9 | 1 | 7 | 0 | no |
| `/carte/sulcis` | Sulcis | 0 | 2 | 13 | 0 | sì, 20 percorsi |
| `/carte/supramontes` | Supramontes | 71 | 19 | 64 | 1 | sì, 109 percorsi |
| `/carte/tacchi-dogliastra` | Tacchi d'Ogliastra | 36 | 15 | 80 | 3 | no |
| `/carte/trexenta` | Trexenta | 1 | 3 | 1 | 1 | sì, 3 percorsi |

Le 25 aree dello shard senza una zona con lo stesso slug: alta-gallura, arburese-e-linas,
barbagia-di-belvi-gennargentu, barbagia-di-nuoro, barbagia-di-ollollai, barigadu, baronie-tuttavista-cedrino,
campidano-di-oristano-sinis-arborea, coros, gerrei-e-bacini-del-flumendosa, guilcer-media-valle-del-tirso,
iglesiente-e-marganai, limbara-e-colli-del-limbara, mandrolisai, marmilla-le-giare, medio-campidano-monreale, mejlogu,
montalbo-tepilora, monte-acuto-e-monte-nieddu, nurcara-alta-valle-del-temo, parteolla, romangia-e-nurra,
sarrabus-settefratelli, tacchi-quirra-ogliastra-costiero, terranova-e-arcipelaghi-galluresi. Alcune hanno quasi lo
stesso nome di una zona (`sarrabus-sette-fratelli` ↔ `sarrabus-settefratelli`, `meilogu` ↔ `mejlogu`): possibili
destinazioni di un redirect, da confermare confrontando i percorsi.

### Codici QR dei pannelli

- **Esistono, verso indirizzi che raggruppano i sentieri di un territorio**: il referente di Forestas, riunione SAL del
  01/04/2026 (`20260401_FORESTAS_Riunione_SAL.pdf`, trascrizione): «ci sono URL che aggregano eh che aggregano / tracce
  che noi abbiamo messo sotto forma di QR code già in tutti i pannelli della Sardegna. / di questa cosa poi sul nuovo
  sito e la URL front-end dovrà continuare a esistere.» La frase «MANTENENDO LE URL GIA USATE IN TUTTI I PANNELLI», che
  le note di oc:8952 attribuiscono allo stesso PDF, nel testo non c'è.
- **Oliena** (Supramonte), l'unico caso documentato online:
  - notizia di sardegnasentieri.it del 26/05/2022, «R.E.S.: inaugurazione dei nuovi sentieri di Oliena»: «arriveranno
    (anche nel centro abitato i grandi pannelli cartografici con tutte le tracce della rete ed i codici QR per scaricare
    le tracce ufficiali dal catasto SardegnaSENTIERI»;
  - notizia di Forestas del 06/02/2023, «R.E.S. Oliena: al completo i sentieri con i grandi pannelli informativi anche
    nel centro abitato»: foto dei pannelli «Rete Escursionistica del Territorio di Oliena» con un QR in basso a destra
    (troppo piccolo nella foto per decodificarlo); il link «SARDEGNASentieri.it» della notizia è
    `http://www.sardegnasentieri.it/carte/supramontes`.
- **Pannelli del 2021** (notizie di Forestas del 05/01 e del 19/11/2021): pannelli da 140×100 «corredati da codici QR»
  con «raccomandazioni e informazioni su come andare per sentieri in tutta sicurezza»; nessun indirizzo.
- **Regole**: il modello grafico ufficiale del pannello RES (Forestas, file del 04/11/2026) ha un QR «Più info» accanto
  al logo SARDEGNA Sentieri, ma è un segnaposto (immagine di 16×17 pixel). L'Allegato H alle linee guida RES (DGR
  40/40 del 29/07/2026, sentieri accessibili) cita «QR-code e Tag NFC posizionati sui pali e sui pannelli informativi»
  senza dire a quale indirizzo; il 2° aggiornamento delle linee guida (2024) non parla di QR.
- **Non risulta da nessuna fonte** quali indirizzi siano stampati e su quanti pannelli: lo può dire Forestas, o una foto
  ravvicinata di un pannello.

### Cosa sa già lo shard

L'import salva per ogni traccia l'id del termine `zona_geografica` di Drupal in `properties.forestas.zona_geografica`
(`app/Dto/Import/ForestasTrackData.php` di forestas), ma l'output del dettaglio lo toglie (`ForestasTrackDetail`) e
nomi e slug delle 34 zone non li importa. Un redirect «per zona» potrebbe partire da lì.

## Accessibilità di `/carte` e delle pagine delle aree

Il controllo di [R9](overview.md#r9), fatto il 10/12 su `/carte/`, `/en/carte/`, `/carte/sarcidano/`, `/en/carte/sarcidano/` e `/carte/coros/` (area senza
percorsi), a 375 e 1440 px, anche da collegato: un solo `<h1>`, breadcrumb con `aria-current`, descrizione italiana
con `lang="it"` sulla pagina inglese, foto della testata decorativa, nessuno scorrimento orizzontale, testata senza
salti (CLS 0,0037); tastiera dalla breadcrumb a filtri, campo, card e «Vedi tutte le aree» in Chromium e Firefox;
VoiceOver in Safari su `/en/carte/sarcidano/` e `/carte/coros/`. Nessun difetto. Il dettaglio è nelle note del plugin
(`wp-package`, `docs/features/9120-sito-wordpress-pagine-delle-carte/notes.md`, «Prove nel browser e di
accessibilità»); `/carte` è entrata anche nel giro di tutto il sito qui sotto (axe a 1440 e 390 px, Tab).

## Messa in opera e verifica su dev e UAT

Rilascio del 10/12: `wp-package` #13 (in `main` con `75ff2f7`), wp-forestas #34 (`main` `ae3ea58`), puntatore in
forestas #111 su `develop` (deploy sul dev) e #112 su `main` (deploy su UAT). I due deploy sono riusciti e hanno
lanciato `scripts/wordpress-up.sh`; nei due container il plugin è 0.11.0, scaricato al commit `75ff2f7`. Poi i passi di
`docs/howto/messa-in-opera-delle-carte.md`:

- **Dev**: `applica` aveva una sola differenza, `template-pagina-aree`; `applica --conferma`, `pagine --conferma` (pagina
  «Territori della Sardegna» creata in italiano e in inglese), `allinea` con «STATO allineato».
- **UAT**: `applica` aveva anche due differenze di WPML che non sono di questo lavoro (vedi «Informazioni per altri
  ticket»). Per non riportarle come nel repo, il template è entrato con `applica --da` su una copia di `config/` con il
  `wpml.json` esportato da UAT: l'anteprima mostrava solo il template. Poi `pagine --conferma`; `allinea` resta «non
  allineato» solo per WPML, come dal 03/12.
- **Controlli, uguali sui due ambienti**: riga «Territori della Sardegna» impostata dal tema, con l'overlay della mappa
  delle aree della home; `/carte/` e `/en/carte/` con le 39 aree; `/carte/sarcidano/` e `/en/carte/sarcidano/` con la
  foto 1440×500 (decorativa), la breadcrumb e 12 dei 13 percorsi su 2 pagine, lo stesso numero della card della home;
  `/carte/coros/` con il messaggio e il link a tutte le aree; `/carte/supramontes/` 200, un'area inesistente 404; 38
  card della home portano a `/carte/<area>/`; nessuno scorrimento orizzontale a 375 px; axe senza violazioni sulle
  cinque pagine a 1440 e 390 px; nessun errore PHP nei log né in console. Su UAT la foto è la miniatura ingrandita,
  come previsto (pagina di conoscenza, «Foto della testata su UAT»).

## Giro di accessibilità del sito (10/12)

Chiesto dal dev: tutte le pagine statiche, la home, la ricerca unica, un sentiero (D 512), un itinerario
(L'Ogliastra, tappa 3), un POI, un post per tipo (news, evento, da sapere), enti, avvisi, carte, 404 e quattro pagine
inglesi: 43 pagine, sul WordPress locale collegato al dev.

- **Controlli**: axe-core 4.14 con WCAG 2.2 AA e best practice a 1440 e 390 px, anche da collegato; Tab su ogni pagina
  con segno di focus, focus nascosto o coperto; 320 px (zoom al 400%) e spaziatura del testo WCAG 1.4.12; contrasto
  dei testi sopra foto e sfumature misurato sui pixel; struttura per lo screen reader (titoli, landmark, nomi dei link,
  lingue); VoiceOver in Safari su home, ricerca unica e sentiero; menu mobile da tastiera dopo lo scorrimento, anche da
  collegato; Firefox e WebKit sulle correzioni.
- **Corretti** (test o misura rossi prima, verdi dopo):
  - due landmark «ricerca» senza nome nella home: il modulo della home prende il nome dalla sua etichetta
    (`tests/home.php`);
  - campo «Cerca nel sito» dell'header senza nessun segno di focus (WCAG 2.4.7): il contorno di Impreza era tolto da
    `outline: none !important`;
  - slider della home: un Tab nell'istante del cambio di slide lasciava il focus su una slide trasparente (WCAG 2.4.11);
  - indirizzi scritti per intero in App e Privacy tagliati a 320 px (WCAG 1.4.10);
  - card dei caroselli della home: nomi lunghi fuori dalla card da 320 a 414 px, numeri attaccati (la sillabazione
    messa all'inizio è stata sostituita dall'icona sulla foto: «Bug trovati»);
  - card dei contenuti nella ricerca unica: il nome del link cominciava con il testo alternativo della foto («DSC_9009»)
    (`tests/search-facets.php`);
  - foto della testata e della galleria di sentieri e POI con il nome del file come testo alternativo
    (`tests/dettaglio.php`).
- **Lasciati com'erano**:
  - livelli dei titoli saltati e due h1 nei testi sincronizzati da Drupal (App, Crediti, Note legali, Privacy,
    Dichiarazione di accessibilità): è il testo di Forestas; cambiarli al volo cambierebbe l'aspetto rispetto a Drupal;
  - il trattino «—» dei valori mancanti nelle tabelle dei dettagli, letto così com'è;
  - l'etichetta della card in evidenza delle news sopra la foto (10,5 px, contrasto 4,36 nei punti più chiari, 5,7 di
    media);
  - la descrizione dell'area nella card della mappa tagliata a 4 righe: per intero sta nella pagina dell'area.
- **Falsi allarmi scartati**: i numeri della mappa hanno un alone bianco e si leggono su ogni fascia; le card
  mostrano il focus col contorno blu della card, non del link.

## Test

- `tests/carte.php`, `tests/listings.php`, `tests/dettaglio.php`: passano.
- `tests/home.php` falliva su «etichetta col nome del tipo di percorso dello shard» con lo shard locale (170 sentieri e
  un itinerario, nessun cammino): dipende dai dati locali, non dal codice. Con il WordPress locale collegato al dev
  (10/12) passa.
- Dopo il giro di accessibilità passano tutti i 15 test del child.

## Follow-up

- **Didascalie delle foto con il nome del file** (shard): molte foto dei dettagli hanno come `caption` il nome del file
  (`IMG_20230618_105138`). Il sito non lo usa più come testo alternativo, ma lo mostra come didascalia nella finestra
  della foto grande; si corregge nello shard o nell'import.
- **Finestra dei crediti della webapp nella pagina Mappa interattiva** (wm-core): alla prima visita la webapp apre i
  crediti (`ion-modal`), che prendono il focus appena la pagina si carica, così chi usa la tastiera parte dentro la
  mappa invece che dal link «Vai al contenuto». Esc la chiude e dalle visite successive non compare più.

## Informazioni per altri ticket

- **WPML su UAT diverso dal repo dal 03/12**: il cron `allinea` di UAT chiude ogni giorno con «STATO non allineato» per
  due impostazioni cambiate sul sito, `post_translation_editor` «wpml» invece di «dashboard» (`translation-management`)
  e, nel wizard, `review-mode` «no-review» e `translate-everything-drafts` «0», che il repo non ha. Un `applica
  --conferma` completo le riporterebbe come nel repo: va deciso se riallinearle su UAT o esportarle nel repo. Sul dev
  sono come nel repo.

- **Link agli indirizzi `/carte/` di Drupal nei contenuti sincronizzati**: due eventi (nid 4416 e 5416) linkano
  `https://www.sardegnasentieri.it/carte/gennargentu` e `/carte/monte-minerva`; la sincronizzazione (`link.php`) non li
  riscrive e restano verso Drupal. Nessuno dei due slug è un'area dello shard: vanno nel ticket dei redirect.

- **Redirect del lancio**: elenco dei 34 indirizzi `/carte/<slug>` e fonti sui codici QR nella sezione sopra; da
  condividere nel ticket dei redirect quando c'è (oc:8952 aveva già fra le cose da chiedere a Forestas l'elenco degli
  URL stampati).

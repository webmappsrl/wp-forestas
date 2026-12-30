> Ticket: oc:9263
> Overview approvata il 2026-12-30 · impronta `b2a53c0f6cfb38229af516c2c54e2bbe157361d8`

# Notes — Sentieri gestiti di un ente con ricerca e vista Elenco | Mappa

## Modifiche ai requisiti

### 2026-12-30 — La regola sul nome dell'ente non cancella ciò che trova un'altra parola
- **Requisito:** [R3](overview.md#r3)
- **Effetto:** modificato
- **Decide:** dev, il 2026-12-30, su proposta dell'agente dopo la review
- **Perché:** alla lettera dava zero risultati a ricerche normali: «sentiero F-401» nello Sportello territoriale del sentiero,
  «comune di stintino» nel Comune di Stintino. I casi per cui la regola è nata restano: nell'Agenzia «forestas» e «sentiero
  forestas» danno 1 sentiero e non 138, a Stintino «comune» dà zero.
- **Scartato:** un elenco di parole generiche da ignorare («sentiero», «percorso», «trail»), da tenere a mano per ogni lingua;
  spegnere la regola appena c'è un'altra parola, perché «sentiero forestas» ridava tutti i 138 sentieri.
- **Limite accettato:** «sentiero agenzia» nell'Agenzia dà tutti i sentieri, come «sentiero» da solo, perché nessuno ha
  «agenzia» nel nome.
- **Testo nuovo:**
  > Una parola cercata che fa parte del nome dell'ente trova un sentiero solo se sta nel nome, nel codice o in un luogo di quel sentiero, non perché l'ente lo gestisce. Se nessun sentiero dell'ente ha quella parola, o se le parole del nome non lasciano nessun risultato, decidono le altre parole cercate; senza altre parole i risultati sono zero. Vale solo nelle pagine degli enti.

## Divergenze dal piano, task per task

### Task 1

- La funzione `forestas_entes_has_word()` è in più: una parola con apostrofo, trattino o punti vale unita o con tutte le sue
  parti. Con la sola forma unita «sant'elena» non trovava «Sant' Elena» (review).

### Task 3

- `README.md` non cambia: non parla né degli enti né delle griglie.

## Verifiche

Il 2026-12-30, su una copia del sito con i dati di UAT.

- **Pagine:** enti da 138, 5 e 1 sentiero a 1440, 1024 e 390px, elenco e mappa: tre card per riga da 1025px, nessuno scorrimento
  orizzontale. Ricerca, cambio di pagina, ricarica con testo e mappa aperta, pagina 2 senza JavaScript, inglese. Sentieri,
  Itinerari, Cammini, l'area Supramontes, Punti di interesse e la ricerca come prima.
- **Accessibilità:** axe WCAG 2.2 AA senza violazioni nella sezione. VoiceOver in Safari legge, nell'ordine: «livello
  intestazione 2 Sentieri gestiti», «Cerca un percorso … campo testo ricerca», «Cerca pulsante», «5 percorsi», «Vista dei
  risultati gruppo», «Elenco selezionato pulsante attivazione», «Mappa pulsante attivazione», ogni card con tipo, codice, nome,
  luogo e misure, «link Vai alla ricerca».
  Lo stesso in inglese («Managed trails», «Search for a route», «5 routes», «List», «Map», «Go to search»). Sulla mappa, nelle due
  lingue: «Mappa dei risultati zona», le istruzioni per la tastiera, «Ingrandisci», «Riduci», «Mappa a schermo intero» e
  «Inquadratura sul riquadro che contiene tutti i risultati». Senza risultati l'avviso è in un'area che lo screen reader annuncia.
- **Tastiera:** il fuoco si vede su campo, pulsanti, card e pagine; Invio passa da Elenco a Mappa e ritorno.
- **Plugin 0.16.2 con il tema nuovo:** le 138 card di prima, in italiano e in inglese, nessun messaggio e nessun errore.
- **Ricerche:** Agenzia «forestas» 1, «sentiero forestas» 1, «marganai» 9, «forestas marganai» 9; Stintino «stintino» e «comune
  di stintino» 13, «comune» 0, «pelosa» 2; Sportello del sentiero «sentiero F-401» 1.

## Bug trovati

- **I test delle aree del plugin e di `carte.php` presuppongono il sito collegato a dev.** `area-pages-fixture.php` prende
  l'indirizzo del `config.json` prima di cambiare shard: su una copia con i dati di UAT falliscono, anche senza queste
  modifiche. Con lo shard `forestasdev`, come nel WordPress locale, passano. Non corretto: non riguarda questo ticket.

## Decisioni

### 2026-12-30 — I bot e la griglia degli enti
La griglia di un ente non ha filtri, quindi non serve niente di ciò che oc:9239 ha fatto per news, eventi e «Da sapere»: nella
pagina non c'è nessun link a una combinazione. I link nuovi sono i numeri di pagina: con i dati di UAT 14 in più per lingua, su
46 enti con sentieri. Il testo cercato sta in un modulo, che un bot non compila da un link.

### 2026-12-30 — La griglia non ricostruisce l'indice dei dettagli
Trovato dal riepilogo del diff: con l'indice scaduto la rotta di un ente lo ricostruiva chiamando lo shard. Ora la griglia prende gli
id con `forestas_entes_managed_rows()` da `wmwp_detail_index_stored()` del plugin; la pagina usa ancora
`forestas_entes_managed_tracks()`, come prima. **Scartato:** ricostruirlo anche dalla rotta, che è pubblica e parte mentre si scrive.

## Info per altri ticket

**oc:9253 (ricerca del catasto), da controllare quando è finito.** Provato in produzione il 30/12/2026.

- **Il nome del gestore serve nel testo cercato**, o si perde oc:9228: «Comune di Stintino» trova 13 sentieri su 13, e nessuno
  ha quelle parole nel nome.
- **Cambiare solo `searchable` non basta.** `ElasticsearchController` di `wm-package` cerca in tutti i campi, anche in
  `feature_image`: l'indirizzo delle foto contiene `/forestas/`, e «forestas» trova tutti i 776 percorsi. Su UAT non si vede,
  perché lì l'indirizzo è diverso.

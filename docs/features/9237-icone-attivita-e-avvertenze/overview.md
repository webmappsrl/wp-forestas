> Ticket: oc:9237
> Stato: chiusa il 2026-12-28 · approvata il 2026-12-28

# Icone di attività e avvertenze nella pagina del sentiero

## Cosa cambia

Nella pagina di un sentiero la sezione «Attività e avvertenze» mostra, dall'alto in basso:

1. la tabella delle difficoltà, con le intestazioni che hanno l'aspetto dei titoli degli elenchi;
2. **«Attività»**: un elenco con un'icona in un cerchio blu e il nome, una riga per attività;
3. **«Avvertenze e pericoli»**: un elenco con un'icona in un cerchio rosso e il nome, una riga per avvertenza.

Le icone sono quelle del vecchio sito, con il tratto dello stesso spessore. Fanno eccezione «Sentieri accessibili» e «Sentieri per
tutti», che tengono quelle già concordate con il cliente.

## Perché

Il cliente chiede di riavere le icone del vecchio sito per le attività e per le avvertenze, con una riga per ogni avvertenza. Nella
pagina di prima le avvertenze erano una frase sola con le virgole: con otto avvertenze non si leggeva.

Il cliente scrive «blu per le avvertenze, rosso per i pericoli, come nel vecchio sito». Nel vecchio sito il blu era delle
attività, e la sezione «Avvertenze e pericoli» era tutta rossa: si segue il vecchio sito. Lo shard non distingue avvertenze
e pericoli.

## Punto di partenza

- **Pagina:** `themes/forestas-child/wp-package/track.php`, sezione `wm-attivita`: la tabella delle difficoltà e poi un
  paragrafo con le avvertenze separate da virgole (`forestas_dettaglio_avvertenze()` in `inc/dettaglio.php`). Le attività non
  sono nominate. La sezione c'è solo se il sentiero ha difficoltà o avvertenze.
- **Dati in produzione al 28/12/2026:** 777 sentieri, 618 con attività, 765 con difficoltà, 232 con avvertenze (fino a 8 per
  sentiero).
- **Icone:** dal 28/12/2026, su dev, UAT e produzione, in Nova hanno un'icona le 13 avvertenze e le 9 attività. Vengono dal
  vecchio sito 12 avvertenze e 7 attività; «Attraversamento stradale» usa un'icona che il set aveva già. L'icona di
  un'attività è una sola per tutti: è cambiata anche nella home, nei filtri e nell'app.
- **JSON dei sentieri:** riscritti il 28/12/2026 sui tre ambienti, hanno le icone nuove. Salvare un termine in Nova non li
  riscrive: serve l'azione «Update Tracks on AWS» sui sentieri.
- **Plugin:** l'elenco dei termini con l'icona arriva da `wp-package` 0.16.0, stesso ticket.

## Requisiti

- <a id="r1"></a>**R1** — La sezione mostra le attività del sentiero in un elenco con il titolo «Attività» («Activities» in inglese), sotto la
  tabella delle difficoltà: una colonna, una riga per attività, icona bianca in un cerchio blu `#1271B7` e nome. Le intestazioni
  della tabella hanno l'aspetto dei titoli degli elenchi.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `tabella, attività e avvertenze in quest`
  - Verifica: a mano — agente, 2026-12-28: schermate a 1280, 768 e 320px con i dati di tre sentieri veri
- <a id="r2"></a>**R2** — La sezione mostra le avvertenze in un elenco con il titolo «Avvertenze e pericoli» («Warnings and dangers» in inglese),
  sotto le attività: stessa forma, cerchio rosso `#B70827`. Sostituisce la frase con le virgole.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `titolo ed elenco delle avvertenze`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `niente frase con le virgole`
- <a id="r3"></a>**R3** — Un termine senza icona mostra il cerchio colorato vuoto e il nome.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `icona vuoto se il set non risponde`
- <a id="r4"></a>**R4** — Un elenco senza voci non compare, nemmeno con il titolo. La sezione c'è se il sentiero ha almeno un'attività,
  una difficoltà o un'avvertenza.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `solo attività: niente tabella né avvertenze`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `solo avvertenze: niente titolo delle attività`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `niente dei tre: nessuna sezione`
- <a id="r5"></a>**R5** — La sezione rispetta le WCAG 2.2 AA. Il colore non è l'unico modo per distinguere i due elenchi: lo dicono i
  titoli. A 320px e con lo zoom al 400% i nomi lunghi vanno a capo senza finire sotto l'icona e senza scorrimento
  orizzontale. Le icone si vedono anche in stampa e con i colori ad alto contrasto del sistema.
  - Verifica: a mano — agente, 2026-12-28: axe senza violazioni su quattro pagine, 320px con la spaziatura del testo aumentata, stampa e colori forzati ([prove](notes.md#2026-12-28--prove-di-accessibilità))
- <a id="r6"></a>**R6** — VoiceOver in Safari, in italiano e in inglese, annuncia il titolo, l'elenco con il numero delle voci e i nomi, e non
  legge le icone.
  - Verifica: a mano — agente, 2026-12-28: VoiceOver in Safari sull'ordine definitivo, in italiano e in inglese
- <a id="r7"></a>**R7** — Con un `wp-package` più vecchio della 0.16.0 la pagina funziona e le avvertenze restano scritte come prima.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/inc/dettaglio.php) › `forestas_term_lists_ready`
  - Verifica: a mano — agente, 2026-12-28: pagina generata da WP-CLI con il plugin 0.15.0, tabella e frase con le virgole, nessun errore
- <a id="r8"></a>**R8** — Una pagina di `docs/` spiega come cambiare o aggiungere un'icona di un'attività o di un'avvertenza e come farla
  arrivare sul sito. Avverte che un caricamento sostituisce tutto il set: si parte sempre da quello in linea.
  - Verifica: [cambiare-le-icone-di-attivita-e-avvertenze.md](../../../docs/howto/cambiare-le-icone-di-attivita-e-avvertenze.md) › `Se il disegno è nuovo`
- <a id="r9"></a>**R9** — I nomi iniziano con la maiuscola in italiano e in inglese, anche quando nello shard sono minuscoli.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `maiuscola iniziale con un accento`
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `avvertenze inglesi con la maiuscola`
- <a id="r10"></a>**R10** — La tabella delle difficoltà ha un nome per lo screen reader, che dice di che tabella si tratta.
  - Verifica: [dettaglio.php](../../../themes/forestas-child/tests/dettaglio.php) › `tabella delle difficoltà con un nome`
- <a id="r11"></a>**R11** — I 19 disegni nuovi stanno nel repo: se il set in linea viene sostituito, si possono rimettere.
  - Verifica: [new-icons.json](icone/new-icons.json) › `txn-activity-hiking`
- <a id="r12"></a>**R12** — I disegni del vecchio sito hanno il tratto dello stesso spessore, circa 57 su 1024, come «Sentieri per tutti». Scende a 49 dove
  le linee vicine si toccherebbero.
  - Verifica: a mano — agente, 2026-12-29: spessore misurato su ogni disegno; home di produzione e pagina di un sentiero su dev e UAT con i
    disegni nuovi, in italiano e in inglese

## Rischi

- **Attività e difficoltà che non vanno d'accordo:** 12 sentieri hanno la difficoltà per la mountain bike e non l'attività; 151
  hanno una difficoltà e nessuna attività. La pagina mostra i dati come sono (è nella
  [pagina di conoscenza](../../knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md)), e i 12 si
  segnalano al cliente nella risposta al ticket.
- **Colori diversi da come li scrive il cliente:** la risposta al cliente spiega che si segue il vecchio sito.
- **Set di icone sostituito:** un file caricato da un vecchio export toglie le icone nuove, e i cerchi restano vuoti senza errori.
  Coprono il caso [R8](#r8) e [R11](#r11).
- **Rilascio insieme ad altri lavori:** `main` di wp-forestas ha già oc:9212, oc:9232 e oc:9233, non ancora in produzione. Escono
  insieme a questo, e tornare indietro li toglie tutti. oc:9232 chiede prima `WAI_SITE_ID` nel `.env` di produzione.
- **Sezione senza avvertenze:** il titolo resta «Attività e avvertenze», come prima.

## Out of scope

- Una divisione fra avvertenze e pericoli: nello shard e nel vecchio sito non c'è.
- L'aggiornamento automatico dei sentieri quando un'icona cambia in Nova: si fa a mano.
- Le avvertenze nell'app, nella webapp e nella scheda PDF.
- I punti di interesse: non hanno avvertenze.

## Moduli toccati

- `themes/forestas-child/wp-package/track.php`, `inc/dettaglio.php`: la sezione;
- `themes/forestas-child/assets/css/dettaglio.css`, `style.css` (versione): lo stile;
- `themes/forestas-child/tests/dettaglio.php`;
- `docker/scripts/init-wordpress.sh`: `WP_PACKAGE_REF` alla 0.16.0;
- `CLAUDE.md`, `docs/knowledge/`, `docs/howto/cambiare-le-icone-di-attivita-e-avvertenze.md`,
  `docs/features/9237-icone-attivita-e-avvertenze/icone/`.

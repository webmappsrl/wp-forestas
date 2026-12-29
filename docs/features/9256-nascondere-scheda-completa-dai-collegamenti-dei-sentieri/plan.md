> Ticket: oc:9256
> Stato: seguito senza divergenze; il Task 4, in `forestas`, si fa dopo il merge di questo repo

# Nascondere «Scheda completa» dai collegamenti dei sentieri — piano

> **Per chi esegue:** `superpowers:executing-plans`, nella sessione principale. I passi si spuntano (`- [x]`).

**Obiettivo:** la pagina di un percorso non mostra il collegamento a sé stessa.

**Come:** una funzione nuova toglie dall'elenco dei link quello alla pagina aperta; la chiama solo `wp-package/track.php`.
`forestas_related_links()` non cambia, perché la usano anche POI ed enti.

**Spec:** [overview.md](overview.md)

## Vincoli

- Nessun commit, `git add` o push durante l'esecuzione: il primo commit lo fa il dev.
- Si lavora solo in `/Volumes/WebmappDev/Sites/Webmapp/worktrees/oc-9256/`. Non si toccano `worktrees/oc-9252`, i container
  `lab9252-*`, il checkout principale di `wp-forestas` né il WordPress locale su `8090`.
- `overview.md` non si modifica fino alla chiusura: ogni cambiamento a un requisito va in `notes.md`.
- Identificatori in inglese, commenti e documenti in italiano. Nessun testo nuovo sul sito, quindi nessuna traduzione.
- Nessun CSS né JS cambia: la `Version` del child resta quella che è.

## Casi da non dimenticare

- Id che comincia allo stesso modo (3260 sulla pagina 326): il link resta. Task 1.
- POI con lo stesso numero del percorso: il link resta. Task 1.
- Link alla pagina stessa con un'altra etichetta: si toglie lo stesso. Task 1.
- Indirizzo rotto o parametro scritto come elenco (`wmwp_id[]=326`): il link resta e non esce nessun avviso PHP. Task 1.
- Pagina inglese: stesso risultato di quella italiana. Task 1 e Task 2.

---

### Task 1: togliere il link alla pagina stessa

Realizza [R1](overview.md#r1), [R2](overview.md#r2), [R3](overview.md#r3), [R4](overview.md#r4) e [R5](overview.md#r5).

**File**
- Modifica: `themes/forestas-child/inc/dettaglio.php`, dopo `forestas_related_links()`
- Modifica: `themes/forestas-child/wp-package/track.php:394`
- Test: `themes/forestas-child/tests/dettaglio.php`

**Interfaccia**
- Usa: `forestas_related_links( $related ): array`, che dà `list<array{url: string, title: string}>`.
- Produce: `forestas_links_without_self( array $links, int $track_id ): array`, stessa forma, indici da 0.

- [x] **Passo 1: copia di prova.** Container `lab9256-db` (MariaDB, con un dump del database locale) e `lab9256-wp`
  (immagine `wm-wordpress-forestas:php8.3`, porta `127.0.0.1:8098`, `WMWP_LOCAL_TESTS=1`), su una rete `lab9256`. I file di
  WordPress sono una copia in un volume `lab9256-html`; il child è montato da questo worktree, `wp-package` in sola lettura
  dal suo checkout. La copia legge lo shard dev, che ha già la voce.
- [x] **Passo 2: punto di partenza.** Lancia nella copia tutti i test del child, prima di toccare il codice, e segna quali
  falliscono già.
- [x] **Passo 3: test della funzione**, dopo quelli di oc:9163:

```php
// oc:9256: nella pagina di un percorso non si mostra il link alla pagina stessa, riconosciuto dall'indirizzo
$own_link    = fn( int $id, string $title = 'Scheda completa' ): array => [ 'url' => "https://www.example.org/?wmwp_detail=track&wmwp_id={$id}", 'title' => $title ];
$other_links = array_map(
	fn( string $url ): array => [ 'url' => $url, 'title' => $url ],
	[
		'https://www.example.org/?wmwp_detail=track&wmwp_id=3260',
		'https://www.example.org/?wmwp_detail=track&wmwp_id=327',
		'https://www.example.org/?wmwp_detail=poi&wmwp_id=326',
		'https://www.example.org/news/prova',
		'https://example.org/?id=326',
		'https://example.org/?wmwp_id=326',
		'https://example.org/?wmwp_detail=track&wmwp_id[]=326',
		'https://example.org/#?wmwp_detail=track&wmwp_id=326',
		'http:///?wmwp_detail',
		'www.sito.it',
	]
);
$check( [] === forestas_links_without_self( [ $own_link( 326 ) ], 326 ), 'link alla pagina stessa: tolto' );
$check( [] === forestas_links_without_self( [ $own_link( 326, 'Altro testo' ) ], 326 ), 'link alla pagina stessa: tolto con qualunque etichetta' );
$check( $other_links === forestas_links_without_self( array_merge( [ $own_link( 326 ) ], $other_links ), 326 ), 'link alla pagina stessa: gli altri restano, in ordine' );
```

- [x] **Passo 4: test della pagina**, dopo quelli della sezione «Collegamenti» (gli helper `$genera` e `$genera_poi`
  esistono già; il percorso di prova ha id 999999901, il POI 999999902):

| Nome del controllo | Dati | Atteso |
|---|---|---|
| `solo il link a sé stessa: nessuna sezione` | sentiero, itinerario e cammino, in italiano e in inglese, con la sola «Scheda completa» | `wm-collegamenti` assente |
| `il link a sé stessa sparisce, gli altri restano in ordine` | «Scheda completa» e poi i due link di `$related`, in italiano e in inglese | la sezione c'è, `Wikipedia` prima di `Gestore`, nessun `wmwp_id=999999901` |
| `POI: un percorso con lo stesso numero resta` | POI con un link a `wmwp_detail=track&wmwp_id=999999902` | il link c'è |

- [x] **Passo 5:** `wp eval-file wp-content/themes/forestas-child/tests/dettaglio.php` nella copia. Atteso: FAIL,
  `forestas_links_without_self()` non esiste.
- [x] **Passo 6: funzione** in `inc/dettaglio.php`, con `wp_parse_url()` e `wp_parse_str()`. Toglie il link se
  `wmwp_detail` è esattamente `'track'` e `wmwp_id` è esattamente la stringa dell'id. Il commento dice da dove viene la voce
  (oc:9240) e perché il dominio non si guarda.
- [x] **Passo 7: template.** In `track.php` i link passano da `forestas_links_without_self()` con l'id di `$detail`.
- [x] **Passo 8:** rilancia `dettaglio.php` ed `entes-view.php`. Atteso: PASS. Poi tutti i test del child: nessun
  fallimento in più rispetto al Passo 2.

### Task 2: controllo sulle pagine vere

Realizza [R1](overview.md#r1), [R3](overview.md#r3) e [R4](overview.md#r4) con i dati del dev.

- [x] **Passo 1:** nella copia apri, in italiano e in inglese, i percorsi 326 (nessuna sezione «Collegamenti»), 232 (resta
  la scheda del gestore) e 199 (resta la news del sito). In nessuna pagina c'è un link con `wmwp_id` uguale al suo id.
- [x] **Passo 2:** un POI e un ente con collegamenti: identici a prima.
- [x] **Passo 3:** axe sulle stesse pagine e VoiceOver in Safari sul 232: l'elenco annuncia il numero giusto di voci.
- [x] **Passo 4:** un agente senza contesto rilegge le modifiche; si corregge finché non restano problemi bloccanti.

### Task 3: documenti di wp-forestas

- [x] **Passo 1:** in `docs/knowledge/8969-…md`, voce «Collegamenti»: la voce dello shard non si mostra sulla sua pagina, si
  riconosce da `wmwp_detail` e `wmwp_id`, e se lo shard cambia la forma di quell'indirizzo il link ricompare. In «Perché
  così», la scelta dell'indirizzo invece del testo, con oc:9256.
- [x] **Passo 2:** `notes.md` completo, poi `feature-docs-check.sh … prima-del-commit` senza `error`.

### Task 4: forestas

Dopo il merge in `wp-forestas`, in un worktree suo (`worktrees/oc-9256/forestas`), con lo stesso nome di branch.

- [ ] **Passo 1: documenti.** `CLAUDE.md`: togliere la regola «Non rilasciare in produzione finché…».
  `docs/howto/link-alla-scheda-sul-sito.md` e `docs/howto/deploy-automatico.md`: il controllo del sito si fa dopo il deploy
  e prima di «Update Tracks on AWS», non prima del deploy. `docs/knowledge/dettaglio-della-traccia-dati-forestas.md` e il
  commento di `EcTrack::withWebsiteLink()`: il filtro c'è, e riconosce la voce da `wmwp_detail` e `wmwp_id`.
- [ ] **Passo 2:** `scripts/check.sh` (stile e PHPStan; i test solo dopo aver letto `.claude/rules/test.md`).
- [ ] **Passo 3: puntatore** di `wp-forestas`, in un commit suo nella stessa PR, solo quando lo dice il dev.
- [ ] **Passo 4:** dopo il deploy sul dev, ricontrolla i percorsi 326, 232 e 199 su `wp.forestas.dev.maphub.it`.

## Alla fine

Si tolgono i container, la rete e il volume `lab9256-*`, creati da questo lavoro. I worktree si tolgono dopo il merge.

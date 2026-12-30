> Ticket: oc:9262
> Stato: seguito senza divergenze · approvato il 2026-12-30

# Piano — codice del sentiero sulle card

## Task 1 — Card
- `tests/card-code.php` prima del codice: percorso con codice ([R1](overview.md#r1)), senza codice ([R2](overview.md#r2)), senza tipo.
- `wp-package/card.php`: tipo e codice nella stessa riga; `style.css`: stile, punto fra i due solo grafico ([R3](overview.md#r3)),
  versione del child.

## Task 2 — Verifica
- Browser: «Tutti», Sentieri, Itinerari, Cammini, Punti di interesse, riquadro della mappa; computer e telefono, italiano e
  inglese; axe e VoiceOver in Safari.

## Task 3 — Versione del plugin
- Dopo il merge di oc:9262 in `wp-package`: `WP_PACKAGE_REF` in `docker/scripts/init-wordpress.sh` ([R4](overview.md#r4)).

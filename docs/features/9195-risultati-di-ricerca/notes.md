> Ticket: oc:9195
> Overview approvata il 2026-12-18 · impronta `8d2c1a2f2d7e017cdc815a9e2aed44ad5d44b87b`

# Notes — Risultati di ricerca

## Modifiche ai requisiti

Nessuna.

## Divergenze dal piano, task per task

Nessuna.

## Bug trovati

Nessuno.

## Decisioni

### 2026-12-18 — Nome «Contenuti redazionali»
- **Decide:** dev
- **Perché:** dice cosa contiene la scheda (news, eventi, «da sapere», pagine).
- **Scartato:** «Altri contenuti», l'altra proposta del cliente: cambia senso secondo le schede
  accanto, e nella scheda «Tutti» il titolo «Altri contenuti: 4» non dice cosa c'è dentro.

### 2026-12-18 — Un branch per oc:9190, oc:9195 e il timer di oc:9135
- **Decide:** dev
- **Perché:** ticket urgenti del cliente, rilasciati insieme; un commit per ticket.

## Follow-up

- **2026-12-18 — Su telefono la scheda attiva non scorre in vista.** Con `?tab=content` a 375px la barra
  delle schede mostra solo «Contenuti»: il resto della scheda selezionata è fuori, a destra, finché non
  si scorre. Succedeva anche con il nome vecchio, perché la posizione della scheda non dipende dal suo
  nome. Riguarda la barra delle schede di `wp-package`, non questo ticket.

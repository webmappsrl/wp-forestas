# Cambiare le icone di attività e avvertenze

Come si sostituisce, o si aggiunge, il disegno di un'attività o di un'avvertenza del dettaglio di un sentiero (oc:9237). Il sito
non ha icone sue: mostra quella che il termine ha in Nova, presa dal set dello shard. Se il termine non ha un'icona resta il
cerchio colorato vuoto con il nome accanto. Il perché è nella pagina
[Pagine di dettaglio di percorsi e POI](../knowledge/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress.md).

Va rifatto su **ogni ambiente** (dev, UAT, produzione): ognuno ha il suo set e i suoi termini.

## Se il disegno è già nel set

1. In Nova, «Tassonomie» → «Attività» o «Avvertenze»: si apre il termine e si sceglie l'icona.
2. Il sito legge l'icona dal file JSON di ogni sentiero, che **non si riscrive da solo** quando cambia un termine: nell'elenco
   delle EC Tracce si selezionano i sentieri che hanno quel termine e si lancia l'azione «Update Tracks on AWS» («Aggiorna Tracks su AWS»).
3. Le icone delle attività le usano anche la home, i filtri e l'app: dopo il cambio vanno rigenerati anche il `config.json` dell'app,
   salvando l'App in Nova, e il suo `icons.json`, con l'azione «Regenerate icons.json» («Rigenera icons.json») sulla detail view dell'App. L'app legge i
   disegni da quel file, che contiene solo quelli in uso, e non dal set: senza questo passo il sito va bene e nell'app l'icona manca.

## Se cambia solo il disegno di un'icona che c'è già

Il nome resta quello, quindi i termini in Nova e i file dei sentieri non si toccano: «Update Tracks on AWS» non serve.

1. I passi da 1 a 4 di «Se il disegno è nuovo», con il nome dell'icona che c'è già: lo script ne sostituisce il disegno.
2. Per un'attività, l'azione «Regenerate icons.json» («Rigenera icons.json») sulla detail view dell'App: l'app legge i disegni da lì.

## Se il disegno è nuovo

1. **Convertirlo.** Il set è in formato IcoMoon: per ogni icona i tracciati (`d`) in una griglia di 1024 × 1024, senza colori né
   bordi. Un tracciato con `fill="none"`, suo o ereditato dall'elemento che lo contiene (spesso `<svg>`), nel
   disegno di partenza non si vede, e va tolto prima. Il nome è `txn-warning-<termine>` o
   `txn-activity-<termine>`: un nome nuovo, mai quello di un'icona che c'è già. Il tratto è spesso **57** nella griglia da 1024, come nelle
   altre icone: più sottile, nel cerchio si vede poco. Se le linee vicine si toccano si scende fino a 49.
2. **Aggiungerlo al set dell'ambiente, mai al posto suo:** il set è lo stesso di Nova, dell'app e della home. Si scarica
   `json/icons.json` dello shard, se ne tiene una copia, e si uniscono i disegni con lo script, che si ferma se si perde un'icona:

   ```bash
   python3 docs/features/8969-pagine-di-dettaglio-di-percorsi-e-punti-di-interesse-sul-sito-wordpress/icone/aggiungi-al-set.py \
     icons.json nuove.json icons-nuovo.json
   ```

   I 19 disegni del vecchio sito, con il tratto già portato a 57, sono in
   `docs/features/9237-icone-attivita-e-avvertenze/icone/new-icons.json`, che fa da esempio.
3. **Caricarlo** da `/icons-upload` dello shard. Il file caricato **sostituisce tutto il set**: per questo si parte sempre da quello in
   linea, mai da un vecchio export.
4. **Svuotare la copia dello shard.** Nova e l'`icons.json` dell'app leggono il set da una cache di un'ora, che il caricamento non
   svuota: fino ad allora il disegno nuovo non è fra le scelte, e uno ridisegnato arriva all'app com'era prima. Sul server dello
   shard (il container è `php-forestas` in produzione, `php-forestasuat` su UAT e `php-forestasdev` su dev):

   ```bash
   docker exec php-forestas php artisan tinker \
     --execute="\Wm\WmPackage\Helpers\GlobalFileHelper::clearCache('icons.json');"
   ```

   Senza accesso al server si aspetta un'ora. Il sito non passa da questa cache.
5. I passi di «Se il disegno è già nel set».

## Controllo

- Il file di un sentiero con quel termine (`tracks/v1/<id>.json`, quello che legge il sito) ha in `properties.taxonomies` il nuovo `icon_name`.
- La pagina del sentiero mostra il disegno nel cerchio, in italiano e in inglese. La copia delle icone del plugin si controlla da sola a
  ogni pagina: non c'è niente da svuotare. Se subito dopo il caricamento si vede ancora un disegno vecchio, si ricarica la pagina.
- La home e i filtri mostrano ancora tutte le loro icone.
- Per un'attività, l'`icons.json` dell'app (`<app>/icons.json` dello shard) contiene il nome nuovo.

## Da sapere

- **I colori non stanno nel disegno:** blu per le attività e rosso per le avvertenze li dà `assets/css/dettaglio.css` del child.
- **«Sentieri accessibili» e «Sentieri per tutti»** hanno le icone scelte dal cliente: non si cambiano con quelle del vecchio sito.
- **Le icone delle difficoltà** le riscrive un comando dello shard a ogni import: cambiarle in Nova non basta.

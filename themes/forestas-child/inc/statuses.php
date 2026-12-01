<?php
/**
 * Stati delle famiglie di forestas nel registro degli stati del plugin (oc:9000): le due scale del Catasto,
 * accatastamento e percorribilità (oc:9076), e l'accessibilità.
 *
 * Le due scale sono quelle dell'Allegato I alla Delib.G.R. n. 40/40 del 29.7.2026 (§5.1.1 e §5.1.2) con le correzioni
 * di Forestas (oc:9077): `validation-status-0` … `-6`, `walkability-status-0` … `-5`, come le scrive
 * `app/Console/Commands/ConfigureTaxonomyTermsCommand.php` dello shard. La percorribilità la dichiara il child perché la
 * scala a sei stati è di forestas: nel plugin resta quella generica di wm-package, come nel backend (oc:9076).
 *
 * Le scale contano per valore-indicatore, il numero in fondo all'identifier, come la scheda PDF dello shard
 * (`ForestasPrintSheet`, oc:9074): il livello è il valore, il totale è il valore più alto. Non per posizione nel
 * registro, che darebbe «3 su 7» allo stato 2. L'accessibilità resta a posizioni (AT, AE, AEE = 1, 2, 3).
 *
 * I nomi arrivano con i termini dello shard (oc:9018) e da oc:9083 portano il numero davanti («2 — …»). Resta un
 * ripiego dichiarato, finché lo shard non pubblica l'elenco degli stati di una famiglia: l'elenco degli stati qui sotto
 * e i nomi della legenda per gli stati che nessun sentiero ha (FORESTAS_STATUS_LEGEND_NAMES).
 *
 * I gradi di accessibilità hanno le sigle maiuscole dello shard (`inclusivity-difficulty-AE`): scritte minuscole le
 * tacche restavano spente.
 *
 * @package forestas-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nomi della legenda delle tacche, senza il numero davanti, per gli stati che nessun sentiero ha (ripiego dichiarato,
 * oc:9018, oc:9076): gli altri prendono il nome dello shard dalla copia dei sentieri. Italiano di oc:9077
 * (`ConfigureTaxonomyTermsCommand`), inglese della percorribilità dai suoi `terms_en`, inglese dell'accatastamento
 * dalle traduzioni della scheda PDF (`lang/en.json` dello shard, chiavi `Validation: …`).
 */
const FORESTAS_STATUS_LEGEND_NAMES = [
	'validation-status'      => [
		'validation-status-0' => [ 'Non ancora catalogato', 'Not catalogued yet' ],
		'validation-status-1' => [ 'In fase di accreditamento — primo accatastamento', 'Under accreditation — first registration' ],
		'validation-status-2' => [ 'In fase di controllo, prima validazione o revisione', 'Under check, first validation or review' ],
		'validation-status-3' => [ 'Accreditamento parziale (verifiche documentali parziali)', 'Partial accreditation (partial documentary checks)' ],
		'validation-status-4' => [ 'Iter di accatastamento completato (inserito nel catasto regionale)', 'Registration completed (added to the regional register)' ],
		'validation-status-5' => [ 'Tracciato validato tappa per tappa', 'Validated stage by stage' ],
		'validation-status-6' => [ 'Tracciato completo e gestito', 'Complete and managed trail' ],
	],
	'walkability-status'     => [
		'walkability-status-0' => [ 'Non percorribile', 'Not walkable' ],
		'walkability-status-1' => [ 'Non verificato (percorribilità sconosciuta o non attestabile)', 'Not verified (walkability unknown or not attestable)' ],
		'walkability-status-2' => [ 'Verifiche necessarie o in corso', 'Checks needed or in progress' ],
		'walkability-status-3' => [ 'Parzialmente percorribile / in manutenzione', 'Partially walkable / under maintenance' ],
		'walkability-status-4' => [ 'Tracciato percorribile', 'Walkable trail' ],
		'walkability-status-5' => [ 'Tracciato controllato', 'Checked trail' ],
	],
	'inclusivity-difficulty' => [
		'inclusivity-difficulty-AT'  => [ 'AT', 'AT' ],
		'inclusivity-difficulty-AE'  => [ 'AE', 'AE' ],
		'inclusivity-difficulty-AEE' => [ 'AEE', 'AEE' ],
	],
];

/**
 * Valore-indicatore della percorribilità «Non verificato (percorribilità sconosciuta o non attestabile)», il «non lo
 * sappiamo» della scala di Forestas (oc:9077): nei risultati non ha l'etichetta, come prima «Sconosciuta» (Rubens,
 * 18/11, oc:9000; 01/12, oc:9076).
 */
const FORESTAS_WALKABILITY_UNVERIFIED = 1;

/** Valore più alto delle due scale: accatastamento 0–6, percorribilità 0–5 (Allegato I, §5.1.1 e §5.1.2). */
const FORESTAS_STATUS_SCALE_MAX = [
	'validation-status'  => 6,
	'walkability-status' => 5,
];

/**
 * Stati di una scala nell'ordine del valore, senza nome: il nome arriva con il termine dello shard.
 *
 * @return list<array{identifier: string}>
 */
function forestas_status_scale_states( string $family, int $max ): array {
	return array_map( fn( int $value ): array => [ 'identifier' => $family . '-' . $value ], range( 0, $max ) );
}

/**
 * Famiglie di forestas nel registro del plugin: ordine e stato di assenza. L'accatastamento ha l'assenza sullo 0
 * («Non ancora catalogato», come la scheda PDF per un percorso senza stato); la percorribilità non ha uno stato di
 * assenza, perché lo 0 è «Non percorribile», un giudizio (oc:9077).
 *
 * @param array<string, array<string, mixed>> $families Famiglie già registrate.
 * @return array<string, array<string, mixed>>
 */
function forestas_status_families( array $families ): array {
	$families['validation-status']      = [
		'absent' => 'validation-status-0',
		'states' => forestas_status_scale_states( 'validation-status', FORESTAS_STATUS_SCALE_MAX['validation-status'] ),
	];
	$walkability                        = forestas_walkability_family();
	$families[ $walkability ]           = [
		'absent' => null,
		'states' => forestas_status_scale_states( $walkability, FORESTAS_STATUS_SCALE_MAX['walkability-status'] ),
	];
	$families['inclusivity-difficulty'] = [
		'absent' => null,
		'states' => [
			[ 'identifier' => 'inclusivity-difficulty-AT' ],
			[ 'identifier' => 'inclusivity-difficulty-AE' ],
			[ 'identifier' => 'inclusivity-difficulty-AEE' ],
		],
	];
	return $families;
}
add_filter( 'wmwp_status_families', 'forestas_status_families' );

/** Versione di wp-package da cui il child legge dati del dettaglio, stati e percorribilità con le funzioni del plugin. */
const FORESTAS_WMWP_MIN_VERSION = '0.6.0';

/**
 * Il plugin ha le funzioni che il child usa da oc:9000? Con un wp-package più vecchio (`WP_PACKAGE_REF` non aggiornato,
 * o l'init non ancora rifatto dopo il pull del child) il child degrada invece di andare in fatal: dettagli con il
 * template del plugin, ricerca senza i filtri e le etichette degli stati, testi senza la lingua da cui vengono. Una
 * condizione sola, controllata nei punti d'ingresso, invece di una guardia per ogni chiamata.
 *
 * @param string|null $version Versione da controllare; null = quella del plugin attivo.
 */
function forestas_plugin_ready( ?string $version = null ): bool {
	$version = $version ?? ( defined( 'WMWP_VERSION' ) ? (string) WMWP_VERSION : '' );
	return '' !== $version && version_compare( $version, FORESTAS_WMWP_MIN_VERSION, '>=' );
}

/** Famiglia della percorribilità: quella del plugin, `walkability-status` con un plugin più vecchio. */
function forestas_walkability_family(): string {
	return forestas_plugin_ready() ? wmwp_walkability_taxonomy() : 'walkability-status';
}

/**
 * Le famiglie che contano per valore-indicatore (oc:9076).
 *
 * @return list<string>
 */
function forestas_status_scales(): array {
	return [ 'validation-status', forestas_walkability_family() ];
}

/**
 * Valore-indicatore di uno stato: il numero in fondo all'identifier (`validation-status-2` → 2). Null senza stato, per
 * una famiglia che non è una scala o per un identifier che il registro non conosce (fuori scala: nessuna tacca).
 */
function forestas_status_value( string $family, ?string $identifier ): ?int {
	if ( null === $identifier || ! forestas_plugin_ready() || ! in_array( $family, forestas_status_scales(), true ) ) {
		return null;
	}
	if ( ! preg_match( '/^' . preg_quote( $family, '/' ) . '-(\d+)$/', $identifier, $match ) ) {
		return null;
	}
	$states = array_column( (array) ( wmwp_status_families()[ $family ]['states'] ?? [] ), 'identifier' );
	return in_array( $identifier, $states, true ) ? (int) $match[1] : null;
}

/** Totale delle tacche di una scala: il valore più alto dei suoi stati (6, 5); 0 per una famiglia che non è una scala. */
function forestas_status_scale_total( string $family ): int {
	$values = [];
	foreach ( (array) ( forestas_plugin_ready() ? ( wmwp_status_families()[ $family ]['states'] ?? [] ) : [] ) as $state ) {
		$value = is_array( $state ) ? forestas_status_value( $family, (string) ( $state['identifier'] ?? '' ) ) : null;
		if ( null !== $value ) {
			$values[] = $value;
		}
	}
	return $values ? max( $values ) : 0;
}

/**
 * Nome di uno stato senza il valore-indicatore davanti («2 — In fase di controllo…» → «In fase di controllo…»), dove il
 * numero è già scritto accanto: tacche, fascia, legenda. Solo il numero all'inizio seguito da un trattino: il trattino
 * dentro il nome («primo accatastamento») resta. Come `ForestasPrintSheet::scaleName()` dello shard.
 */
function forestas_status_strip_value( string $name ): string {
	return (string) preg_replace( '/^\d+\s*[—–-]\s+/u', '', $name );
}

/**
 * Fascia di colore della delibera per un valore-indicatore, uguale nelle due scale: rosso fino all'1, giallo (arancione
 * nella delibera) sul 2 e sul 3, verde dal 4 in su (Allegato I, §5.1.1 e §5.1.2; scheda PDF, `STATUS_COLORS`).
 */
function forestas_status_band( int $value ): string {
	if ( $value <= 1 ) {
		return 'red';
	}
	return $value <= 3 ? 'yellow' : 'green';
}

/**
 * Nome intero di uno stato come lo scrive lo shard (numero compreso), dai conteggi della copia dei sentieri del plugin,
 * nella lingua della pagina con ripiego; `lang` solo se il nome è in un'altra lingua. Null se nessun sentiero ha quello
 * stato o la copia non c'è.
 *
 * @return array{text: string, lang: ?string}|null
 */
function forestas_status_shard_name( string $family, string $identifier ): ?array {
	if ( ! function_exists( 'wmwp_tracks_counts' ) || ! function_exists( 'wmwp_text' ) ) {
		return null;
	}
	$names = ( wmwp_tracks_counts() ?? [] )['names'][ $family ][ $identifier ] ?? null;
	if ( ! is_array( $names ) ) {
		return null;
	}
	$lang = forestas_dettaglio_lingua();
	$text = wmwp_text( $names, $lang );
	if ( '' === $text['text'] ) {
		return null;
	}
	return [
		'text' => $text['text'],
		'lang' => null !== $text['lang'] && $text['lang'] !== $lang ? $text['lang'] : null,
	];
}

/**
 * Legenda di una famiglia per gli indicatori a tacche, dal valore più basso. Per le scale la chiave è il
 * valore-indicatore e il nome è quello dello shard senza numero, o il ripiego del child per gli stati che nessun
 * sentiero ha; per l'accessibilità la chiave è il livello del registro (wmwp_status_level()). `lang` dice da quale
 * lingua viene un nome diverso da quella della pagina (WCAG 3.1.2). Vuota se il registro non conosce la famiglia o il
 * plugin è più vecchio.
 *
 * @return array<int, array{text: string, lang: ?string}>
 */
function forestas_status_legend_entries( string $family ): array {
	if ( ! forestas_plugin_ready() ) {
		return [];
	}
	$fallback = FORESTAS_STATUS_LEGEND_NAMES[ $family ] ?? [];
	$is_scale = in_array( $family, forestas_status_scales(), true );
	$entries  = [];
	foreach ( (array) ( wmwp_status_families()[ $family ]['states'] ?? [] ) as $state ) {
		$id = is_array( $state ) ? (string) ( $state['identifier'] ?? '' ) : '';
		if ( '' === $id ) {
			continue;
		}
		$key = $is_scale ? forestas_status_value( $family, $id ) : wmwp_status_level( $family, $id )['level'];
		if ( null === $key ) {
			continue;
		}
		$shard = $is_scale ? forestas_status_shard_name( $family, $id ) : null;
		if ( null !== $shard ) {
			$entries[ $key ] = [
				'text' => forestas_status_strip_value( $shard['text'] ),
				'lang' => $shard['lang'],
			];
			continue;
		}
		$entries[ $key ] = [
			'text' => isset( $fallback[ $id ] ) ? forestas_testo( $fallback[ $id ][0], $fallback[ $id ][1] ) : $id,
			'lang' => null,
		];
	}
	ksort( $entries );
	return $entries;
}

/**
 * Legenda di una famiglia con i soli nomi (la riga delle sigle dell'accessibilità).
 *
 * @return array<int, string>
 */
function forestas_status_legend( string $family ): array {
	return array_map( fn( array $entry ): string => $entry['text'], forestas_status_legend_entries( $family ) );
}

<?php
/**
 * Riquadro «Statistiche del sito» della bacheca (oc:9232), per editor e amministratori: tre widget di Web Analytics Italia
 * (WAI) per il mese scorso e per quello in corso.
 *
 * WAI risponde ai widget solo se la pagina che li contiene sta sul dominio di produzione: altrove il riquadro mostra una
 * scritta e non chiama WAI. Il numero del sito sta nel `.env` (`WAI_SITE_ID`), non qui: il repo è pubblico.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_SITE_STATS_BOX        = 'forestas_site_stats';
const FORESTAS_SITE_STATS_HOST       = 'www.sardegnasentieri.it';
const FORESTAS_SITE_STATS_CAPABILITY = 'edit_others_pages';

/** Parametri dei widget di WAI, oltre a quelli comuni di forestas_site_stats_url(). */
const FORESTAS_SITE_STATS_WIDGETS = [
	'summary' => [
		'moduleToWidgetize' => 'VisitsSummary',
		'actionToWidgetize' => 'get',
		'forceView'         => '1',
		'viewDataTable'     => 'sparklines',
	],
	'trend'   => [
		'moduleToWidgetize'      => 'VisitsSummary',
		'actionToWidgetize'      => 'getEvolutionGraph',
		'forceView'              => '1',
		'viewDataTable'          => 'graphEvolution',
		'evolution_month_last_n' => '6',
	],
	'pages'   => [
		'moduleToWidgetize' => 'Actions',
		'actionToWidgetize' => 'getPageUrls',
		'filter_limit'      => '5',
		'flat'              => '1',
	],
];

/** Numero del sito nel pannello di WAI, dall'ambiente del container; vuoto se manca o non è un numero. */
function forestas_site_stats_site_id(): string {
	$site_id = trim( (string) getenv( 'WAI_SITE_ID' ) );
	return 1 === preg_match( '/^[1-9][0-9]*$/', $site_id ) ? $site_id : '';
}

/**
 * Il riquadro c'è per l'utente corrente: editor o amministratore, e non tolto a tutti con `WAI_STATS_BOX=off` nel `.env`, che
 * serve a toglierlo subito se in produzione i widget di WAI danno problemi.
 */
function forestas_site_stats_is_shown(): bool {
	$is_off = in_array( strtolower( trim( (string) getenv( 'WAI_STATS_BOX' ) ) ), [ 'off', '0', 'false', 'no' ], true );
	return ! $is_off && current_user_can( FORESTAS_SITE_STATS_CAPABILITY );
}

/**
 * Cosa mostra il riquadro: `elsewhere` fuori dalla produzione, `not-configured` in produzione senza il numero, `ready`.
 * wp_get_environment_type() non serve: risponde `production` anche su dev e UAT.
 */
function forestas_site_stats_status( string $home_url, string $site_id ): string {
	$url = wp_parse_url( $home_url );
	if ( ! is_array( $url ) || FORESTAS_SITE_STATS_HOST !== strtolower( $url['host'] ?? '' ) || isset( $url['port'] ) ) {
		return 'elsewhere';
	}
	return '' === $site_id ? 'not-configured' : 'ready';
}

/**
 * Primo giorno del mese scorso e di quello in corso. Il giorno si scrive per intero: la data «mese scorso» di WAI toglie un
 * mese al giorno di oggi, e il 31 dicembre porta al 1° dicembre.
 *
 * @return array{last: string, current: string}
 */
function forestas_site_stats_months( DateTimeImmutable $today ): array {
	return [
		'last'    => $today->modify( 'first day of last month' )->format( 'Y-m-d' ),
		'current' => $today->modify( 'first day of this month' )->format( 'Y-m-d' ),
	];
}

/** Indirizzo di un widget (chiave di FORESTAS_SITE_STATS_WIDGETS) per il mese che comincia in `$month`. */
function forestas_site_stats_url( string $widget, string $month, string $site_id, string $language ): string {
	$common = [
		'module'      => 'Widgetize',
		'action'      => 'iframe',
		'widget'      => '1',
		'disableLink' => '1',
		'idSite'      => $site_id,
		'language'    => $language,
		'period'      => 'month',
		'date'        => $month,
	];
	return add_query_arg( $common + FORESTAS_SITE_STATS_WIDGETS[ $widget ], 'https://api.webanalytics.italia.it/widgets/index.php' );
}

/**
 * Contenuto del riquadro. I mesi sono due pannelli e i pulsanti mostrano l'uno o l'altro (site-stats.js): un iframe `lazy` in
 * un pannello nascosto, o nel riquadro chiuso, non si carica finché non si apre.
 *
 * I testi usano forestas_framing_text(), che segue la lingua dell'utente: forestas_testo() segue WPML, e con il filtro «Tutte
 * le lingue» del pannello darebbe l'inglese a un utente italiano.
 */
function forestas_site_stats_html( string $status, string $site_id, DateTimeImmutable $today ): string {
	if ( 'ready' !== $status ) {
		$message = 'elsewhere' === $status
			? sprintf( forestas_framing_text( 'Le statistiche si vedono solo su %s', 'Statistics are only shown on %s' ), FORESTAS_SITE_STATS_HOST )
			: forestas_framing_text( 'Le statistiche non sono ancora configurate', 'Statistics are not set up yet' );
		return '<p>' . esc_html( $message ) . '</p>';
	}

	$titles  = [
		'summary' => forestas_framing_text( 'Riepilogo visite', 'Visits overview' ),
		'trend'   => forestas_framing_text( 'Andamento degli ultimi 6 mesi', 'Last 6 months' ),
		'pages'   => forestas_framing_text( 'Pagine più viste', 'Most viewed pages' ),
	];
	$labels  = [
		'last'    => forestas_framing_text( 'Mese scorso', 'Last month' ),
		'current' => forestas_framing_text( 'Mese in corso', 'This month' ),
	];
	$buttons = '';
	$panels  = '';
	foreach ( forestas_site_stats_months( $today ) as $key => $month ) {
		$is_current = 'current' === $key;
		$buttons   .= sprintf(
			'<button type="button" class="button" data-month="%s" aria-pressed="%s"%s>%s</button>',
			esc_attr( $key ),
			$is_current ? 'false' : 'true',
			$is_current ? ' aria-describedby="forestas-site-stats-note"' : '',
			esc_html( $labels[ $key ] )
		);
		$panels    .= sprintf( '<div data-panel="%s"%s>', esc_attr( $key ), $is_current ? ' hidden' : '' );
		if ( $is_current ) {
			$panels .= '<p class="forestas-site-stats__note" id="forestas-site-stats-note">' . esc_html( forestas_framing_text( 'Il mese non è ancora finito: il confronto con quello precedente non è indicativo.', 'The month is not over yet: the comparison with the previous one is not meaningful.' ) ) . '</p>';
		}
		foreach ( $titles as $widget => $title ) {
			// WAI controlla il dominio di chi incorpora il widget: referrerpolicy lo manda anche se il sito lo togliesse
			$panels .= sprintf(
				'<div class="forestas-site-stats__widget forestas-site-stats__widget--%s"><h3>%s</h3><iframe src="%s" title="%s" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>',
				esc_attr( $widget ),
				esc_html( $title ),
				esc_url( forestas_site_stats_url( $widget, $month, $site_id, forestas_framing_text( 'it', 'en' ) ) ),
				esc_attr( $title . ', ' . mb_strtolower( $labels[ $key ] ) )
			);
		}
		$panels .= '</div>';
	}

	return '<div class="forestas-site-stats"><div class="forestas-dashboard-choices" role="group" aria-label="' . esc_attr( forestas_framing_text( 'Mese delle statistiche', 'Statistics month' ) ) . '">' . $buttons . '</div>' . $panels
		. '<p class="forestas-site-stats__link">' . esc_html( forestas_framing_text( 'Se i riquadri restano vuoti, guarda i numeri su', 'If the boxes stay empty, see the figures on' ) )
		. ' <a href="https://webanalytics.italia.it/" target="_blank" rel="noopener">Web Analytics Italia</a> '
		. esc_html( forestas_framing_text( '(serve l\'account, si apre in una nuova scheda).', '(account required, opens in a new tab).' ) ) . '</p></div>';
}

add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! forestas_site_stats_is_shown() ) {
			return;
		}
		// Priorità «high»: WordPress la stampa prima dei riquadri che l'utente ha già riordinato
		wp_add_dashboard_widget(
			FORESTAS_SITE_STATS_BOX,
			forestas_framing_text( 'Statistiche del sito', 'Site statistics' ),
			function () {
				$site_id = forestas_site_stats_site_id();
				echo forestas_site_stats_html( forestas_site_stats_status( home_url(), $site_id ), $site_id, current_datetime() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escape in forestas_site_stats_html()
			},
			null,
			null,
			'normal',
			'high'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( string $hook ) {
		if ( 'index.php' !== $hook || ! forestas_site_stats_is_shown() ) {
			return;
		}
		wp_enqueue_script( 'forestas-site-stats', get_stylesheet_directory_uri() . '/assets/js/site-stats.js', [], forestas_versione(), true );
		wp_register_style( 'forestas-dashboard-choices', get_stylesheet_directory_uri() . '/assets/css/dashboard-choices.css', [], forestas_versione() );
		wp_enqueue_style( 'forestas-site-stats', get_stylesheet_directory_uri() . '/assets/css/site-stats.css', [ 'forestas-dashboard-choices' ], forestas_versione() );
	}
);

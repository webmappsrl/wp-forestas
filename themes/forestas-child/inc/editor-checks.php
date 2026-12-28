<?php
/**
 * Errori umani di chi scrive (oc:9212): ciò che romperebbe il sito non si salva, il resto si dice. Un contenuto già online resta
 * online con il valore di prima; uno nuovo resta in bozza. Ogni valore non salvato ha un avviso nella pagina che si riapre, perché
 * chi scrive altrimenti crede di averlo salvato.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FORESTAS_CHECKED_TYPES = [ 'post', 'evento', 'da_sapere', 'page' ];

/** Stati in cui un contenuto si vede, o si vedrà, senza altri passaggi. */
const FORESTAS_ONLINE_STATUSES = [ 'publish', 'future', 'private' ];

/**
 * Avvisi dell'ultimo salvataggio. Quelli dell'editor stanno da soli per contenuto: con più schede aperte ognuna mostra i suoi. Quelli
 * della modifica rapida e in blocco stanno insieme, perché chi scrive resta nell'elenco.
 */
function forestas_editor_warn( int $post_id, string $message ): void {
	$in_list           = wp_doing_ajax() || isset( $_REQUEST['bulk_edit'] ); // phpcs:ignore WordPress.Security.NonceVerification -- sceglie solo dove mostrare l'avviso
	$key               = forestas_editor_warnings_key( $in_list ? 'list' : (string) $post_id );
	$saved             = (array) ( get_transient( $key ) ?: [] );
	$saved[ $post_id ] = array_values( array_unique( [ ...( $saved[ $post_id ] ?? [] ), $message ] ) );
	set_transient( $key, $saved, 10 * MINUTE_IN_SECONDS );
}

/** @param string $where Id del contenuto, o «list» per l'elenco. */
function forestas_editor_warnings_key( string $where ): string {
	return 'forestas_editor_warnings_' . get_current_user_id() . "_{$where}";
}

/** @return list<string> */
function forestas_editor_warnings( int $post_id ): array {
	return ( (array) ( get_transient( forestas_editor_warnings_key( (string) $post_id ) ) ?: [] ) )[ $post_id ] ?? [];
}

/**
 * Un contenuto senza titolo non va online: la news non si apre (il suo indirizzo è vuoto) e negli elenchi è un riquadro bianco.
 * Vale da ogni parte: editor, modifica rapida, REST, traduzione.
 */
function forestas_require_title( array $data, array $postarr ): array {
	if ( ! in_array( $data['post_type'], FORESTAS_CHECKED_TYPES, true ) || ! in_array( $data['post_status'], FORESTAS_ONLINE_STATUSES, true ) || forestas_accordion_has_text( wp_unslash( (string) $data['post_title'] ) ) ) {
		return $data;
	}
	$post_id = (int) ( $postarr['ID'] ?? 0 );
	$saved   = $post_id ? get_post( $post_id ) : null;
	if ( $saved && in_array( $saved->post_status, FORESTAS_ONLINE_STATUSES, true ) && forestas_accordion_has_text( $saved->post_title ) ) {
		$data['post_title'] = wp_slash( $saved->post_title );
		forestas_editor_warn( $post_id, forestas_testo( 'Il titolo era vuoto: è rimasto quello di prima.', 'The title was empty: the previous one was kept.' ) );
		return $data;
	}
	$data['post_status'] = 'draft';
	if ( $post_id ) {
		forestas_editor_warn( $post_id, forestas_testo( 'Senza titolo non si può pubblicare: è rimasto in bozza. Scrivi il titolo e premi di nuovo «Pubblica».', 'It cannot be published without a title: it is still a draft. Write the title and press “Publish” again.' ) );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'forestas_require_title', 10, 2 );

/** Cosa non va nelle date di un evento («2027-02-10»), o vuoto. La data di fine è facoltativa. */
function forestas_event_dates_error( string $start, string $end ): string {
	$valid = fn( string $date ): bool => 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m )
		&& checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) && (int) $m[1] >= 2000 && (int) $m[1] <= (int) wp_date( 'Y' ) + 10;
	return match ( true ) {
		'' === $start                     => forestas_testo( 'Manca la data di inizio dell\'evento.', 'The start date of the event is missing.' ),
		! $valid( $start )                => forestas_testo( 'La data di inizio dell\'evento non è giusta: controlla l\'anno.', 'The start date of the event is wrong: check the year.' ),
		'' !== $end && ! $valid( $end )   => forestas_testo( 'La data di fine dell\'evento non è giusta: controlla l\'anno.', 'The end date of the event is wrong: check the year.' ),
		'' !== $end && $end < $start      => forestas_testo( 'La data di fine dell\'evento è prima di quella di inizio.', 'The end date of the event is before the start date.' ),
		default                           => '',
	};
}

/** Link di questo sito che solo chi è entrato nel pannello può aprire. Un altro sito WordPress può avere documenti pubblici lì sotto. */
function forestas_is_panel_link( string $url ): bool {
	$host = fn( string $address ): string => (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $address, PHP_URL_HOST ) ) );
	return in_array( $host( $url ), [ '', $host( (string) get_option( 'home' ) ) ], true )
		&& 1 === preg_match( '~/wp-admin(/|\?|$)|/wp-login\.php|[?&](preview=true|preview_id=)~i', $url );
}

/**
 * Indirizzo scritto da un redattore, pronto da salvare: `https://` davanti se manca, email come `mailto:`, spazi nel nome di un
 * file codificati. Un percorso del sito («/news/x/») resta relativo.
 *
 * @return string|null Vuoto se il campo è vuoto, null se l'indirizzo non porta da nessuna parte.
 */
function forestas_clean_link( string $url ): ?string {
	$url = trim( $url );
	if ( '' === $url ) {
		return '';
	}
	if ( forestas_is_panel_link( $url ) ) {
		return null;
	}
	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		return '' !== esc_url_raw( home_url( $url ) ) ? $url : null;
	}
	if ( 1 === preg_match( '/^[#?]./', $url ) ) {
		return esc_url_raw( $url ); // un punto di questa pagina, o una ricerca del sito
	}
	$recipients = explode( ',', (string) strtok( (string) preg_replace( '/^mailto:/i', '', $url ), '?' ) );
	// Con una «/» è un profilo social («www.tiktok.com/@nome»), che is_email() accetterebbe
	if ( ! array_filter( $recipients, fn( string $address ): bool => ! is_email( trim( $address ) ) || str_contains( $address, '/' ) ) ) {
		return esc_url_raw( 'mailto:' . preg_replace( '/^mailto:/i', '', $url ) ); // anche con l'oggetto: «mailto:x@y.it?subject=…»
	}
	if ( 1 === preg_match( '/^tel:\+?[\d\s().-]+$/i', $url ) ) {
		return 'tel:' . preg_replace( '/[^\d+]/', '', $url );
	}
	$url = (string) preg_replace_callback( '~^(?:[a-z][a-z0-9+.-]*://)?[^/\s:]+(?::\d+)?\K/.*$~i', fn( array $m ): string => str_replace( ' ', '%20', $m[0] ), $url );
	if ( str_starts_with( $url, untrailingslashit( (string) get_option( 'home' ) ) . '/' ) ) {
		return esc_url_raw( $url ); // il nostro sito, anche senza un punto nel nome («localhost»)
	}
	return forestas_footer_clean_url( $url );
}

/** Perché un indirizzo non va bene, da mettere dopo «l'indirizzo «…»»; vuoto se va bene. */
function forestas_link_problem( string $url ): string {
	return match ( true ) {
		null !== forestas_clean_link( $url )                    => '',
		forestas_is_panel_link( $url )                          => forestas_testo( 'porta al pannello o a un\'anteprima, che i visitatori non possono aprire', 'leads to the dashboard or to a preview, which visitors cannot open' ),
		1 === preg_match( '~^(file:|[a-z]:[\\\\/])~i', $url )  => forestas_testo( 'è un file del tuo computer, che i visitatori non possono aprire', 'is a file on your computer, which visitors cannot open' ),
		1 === preg_match( '~^(?!https?:|mailto:|tel:)[a-z][a-z0-9+.-]*:~i', $url ) => forestas_testo( 'non si apre con un browser: deve cominciare con «https://»', 'does not open in a browser: it must start with “https://”' ),
		default                                                 => forestas_testo( 'non è completo: scrivilo come «https://www.esempio.it/pagina», oppure «/news/» per una pagina di questo sito', 'is not complete: write it as “https://www.example.com/page”, or “/news/” for a page of this site' ),
	};
}

/**
 * Vero se a quell'indirizzo il sito mostra davvero il contenuto. Alcuni sono già presi da pagine del sito che non sono fra i
 * contenuti (`/avvisi/`, `/enti/`) o vengono prima (`/news/eventi/`, `/news/2027/`): chi ha quel nome risponderebbe 404 o mostrerebbe
 * un'altra pagina. Senza una regola che corrisponda (regole non ancora scritte) non c'è niente da dire: vero.
 */
function forestas_address_is_free( string $path, string $type ): bool {
	$vars = [ 'post' => 'name', 'page' => 'pagename', 'evento' => 'evento', 'da_sapere' => 'da_sapere' ];
	foreach ( (array) $GLOBALS['wp_rewrite']->wp_rewrite_rules() as $rule => $query ) {
		if ( ! preg_match( "#^{$rule}#", $path, $matches ) ) {
			continue;
		}
		parse_str( (string) wp_parse_url( (string) $query, PHP_URL_QUERY ), $args );
		// Come WordPress: la regola delle pagine vale solo se la pagina esiste
		if ( 'page' !== $type && preg_match( '/^\$matches\[(\d+)\]$/', (string) ( $args['pagename'] ?? '' ), $m ) && ! get_page_by_path( $matches[ (int) $m[1] ] ?? '' ) ) {
			continue;
		}
		return isset( $args[ $vars[ $type ] ] );
	}
	return true;
}

/** Indirizzo di un contenuto senza dominio né lingua: «news/x». */
function forestas_content_path( string $slug, string $type, int $parent ): string {
	return match ( $type ) {
		'post'      => 'news/',
		'evento'    => 'evento/',
		'da_sapere' => 'da-sapere/',
		default     => $parent ? get_page_uri( $parent ) . '/' : '',
	} . $slug;
}

/**
 * Il nome nell'indirizzo, con «-2» se quell'indirizzo mostrerebbe altro: lo stesso che fa WordPress con due nomi uguali. Se nessun
 * nome va bene, perché lì sotto gli indirizzi sono tutti di un'altra rotta (una pagina figlia di Sentieri), resta quello scritto e lo
 * dice forestas_content_problems().
 */
function forestas_free_slug( $slug, $post_id, $status, $type, $parent ) {
	static $searching = false; // wp_unique_post_slug(), chiamata qui sotto, ripassa di qua
	if ( $searching || '' === (string) $slug || ! in_array( $type, FORESTAS_CHECKED_TYPES, true ) || ! in_array( $status, FORESTAS_ONLINE_STATUSES, true )
		|| forestas_address_is_free( forestas_content_path( $slug, $type, (int) $parent ), $type ) ) {
		return $slug;
	}
	$searching = true;
	try {
		for ( $n = 2; $n < 20; $n++ ) {
			$candidate = "{$slug}-{$n}";
			if ( forestas_address_is_free( forestas_content_path( $candidate, $type, (int) $parent ), $type ) && wp_unique_post_slug( $candidate, $post_id, $status, $type, $parent ) === $candidate ) {
				return $candidate;
			}
		}
	} finally {
		$searching = false;
	}
	return $slug;
}
// Dopo WPML, che alla priorità 100 ricalcola il nome per lingua e perderebbe il nostro
add_filter( 'wp_unique_post_slug', 'forestas_free_slug', 200, 5 );

/**
 * Cosa i visitatori non vedono, o vedono male, in un contenuto salvato: si legge ogni volta che si apre, quindi l'avviso sparisce
 * quando il problema non c'è più. Non blocca niente: sono cose che a volte si vogliono così.
 *
 * @return list<string>
 */
function forestas_content_problems( WP_Post $post ): array {
	if ( 'slide' === $post->post_type ) {
		return 'publish' === $post->post_status && '1' === get_post_meta( $post->ID, FORESTAS_META_SLIDE_VISIBLE, true ) && ! get_post_thumbnail_id( $post )
			? [ forestas_testo( 'Questa slide nella home non si vede: manca la foto. Sceglila in «Immagine in evidenza».', 'This slide is not shown on the home page: the photo is missing. Choose it in “Featured image”.' ) ] : [];
	}
	if ( ! in_array( $post->post_type, FORESTAS_CHECKED_TYPES, true ) || forestas_page_is_automatic( $post->ID ) ) {
		return []; // il testo di una pagina automatica non si vede
	}
	$problems = [];
	// Il testo e le voci degli accordion
	$html     = $post->post_content . implode( '', array_merge( [], ...array_map( fn( array $group ): array => array_column( $group['items'], 'text' ), array_values( forestas_accordion_get( $post->ID ) ) ) ) );
	$own_host = (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_HOST );
	foreach ( forestas_html_values( $html, 'img', 'src' ) as $src ) {
		$host = (string) wp_parse_url( $src, PHP_URL_HOST );
		if ( preg_match( '~^(file|blob|cid|webkit-fake-url):|^[a-z]:[\\\\/]~i', $src ) ) {
			$problems[] = forestas_testo( 'Nel testo c\'è una foto rimasta sul tuo computer: i visitatori non la vedono. Toglila e caricala con «Aggiungi media».', 'The text contains a photo that is still on your computer: visitors cannot see it. Remove it and upload it with “Add media”.' );
		} elseif ( '' !== $host && $host !== $own_host ) {
			$problems[] = sprintf( forestas_testo( 'Nel testo c\'è una foto presa da un altro sito (%s): se là la tolgono, sparisce anche qui. Meglio caricarla con «Aggiungi media».', 'The text contains a photo taken from another site (%s): if they remove it there, it disappears here too. It is better to upload it with “Add media”.' ), $host );
		}
	}
	foreach ( forestas_html_values( $html, 'a', 'href' ) as $href ) {
		// Nel testo l'indirizzo resta com'è scritto: senza «https://» il browser lo cerca dentro questo sito
		$complete = preg_match( '~^(https?://|/|#|\?|\[)~i', $href ) || in_array( strtolower( (string) strstr( $href, ':', true ) ), [ 'mailto', 'tel', 'sms' ], true );
		$reason   = preg_match( '~^[#?\[]~', $href ) ? '' : forestas_link_problem( $href );
		if ( '' === $reason && ! $complete ) {
			$reason = forestas_testo( 'non è completo: manca «https://»', 'is not complete: “https://” is missing' );
		}
		if ( '' !== $reason ) {
			$problems[] = sprintf( forestas_testo( 'Un link del testo non si apre: «%1$s» %2$s.', 'A link in the text does not open: “%1$s” %2$s.' ), $href, $reason );
		}
	}
	if ( 'publish' === $post->post_status && ! forestas_address_is_free( forestas_content_path( $post->post_name, $post->post_type, $post->post_parent ), $post->post_type ) ) {
		$problems[] = 'page' === $post->post_type && $post->post_parent
			? sprintf( forestas_testo( 'Questa pagina sul sito non si apre: sotto «%s» il sito mostra altri contenuti. In «Attributi della pagina» scegli un altro genitore, o nessuno.', 'This page does not open on the site: under “%s” the site shows other contents. In “Page Attributes” choose another parent page, or none.' ), get_the_title( $post->post_parent ) )
			: forestas_testo( 'Sul sito non si apre: il suo indirizzo è già di un\'altra pagina. Cambialo con «Modifica», sotto il titolo.', 'It does not open on the site: its address already belongs to another page. Change it with “Edit”, under the title.' );
	}
	if ( 'publish' === $post->post_status && forestas_is_empty_content( $post ) ) {
		$problems[] = forestas_testo( 'È online senza testo: chi apre la pagina vede solo il titolo.', 'It is online without any text: visitors only see the title.' );
	}
	if ( 'publish' === $post->post_status && 'da_sapere' === $post->post_type && ! forestas_da_sapere_tipologie( $post->ID ) ) {
		$problems[] = sprintf( forestas_testo( 'Manca la categoria: nella pagina «Da sapere» non si vede, si trova solo in «%s». Sceglila nel riquadro «Categorie “Da sapere”».', 'The category is missing: this content is not shown on the “Good to know” page, only in “%s”. Choose it in the “Good to know” categories box.' ), forestas_da_sapere_archive_title() );
	}
	if ( 'future' === $post->post_status && strtotime( $post->post_date ) > strtotime( '+1 year', (int) current_time( 'timestamp' ) ) ) { // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- post_date è nell'ora del sito
		$problems[] = sprintf( forestas_testo( 'Andrà online solo il %s: se non è voluto, correggi la data in «Pubblica».', 'It will only go online on %s: if this is not intended, correct the date in “Publish”.' ), mysql2date( 'j F Y', $post->post_date ) );
	}
	return array_values( array_unique( $problems ) );
}

/** Valori di un attributo in tutti i tag di un tipo. @return list<string> */
function forestas_html_values( string $html, string $tag, string $attribute ): array {
	$values = [];
	$tags   = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( $tag ) ) {
		$value = $tags->get_attribute( $attribute );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$values[] = trim( $value );
		}
	}
	return array_values( array_unique( $values ) );
}

/** Vero se sotto il titolo non c'è niente: né testo, né foto o video, né accordion, allegati, galleria, collegamenti. */
function forestas_is_empty_content( WP_Post $post ): bool {
	return ! forestas_accordion_has_text( $post->post_content ) && ! preg_match( '/<(img|iframe|video|audio)\b/i', $post->post_content )
		&& ! forestas_accordion_get( $post->ID )
		&& ! array_filter( [ FORESTAS_META_ALLEGATI, FORESTAS_META_GALLERIA, FORESTAS_META_COLLEGAMENTI ], fn( string $key ): bool => (bool) get_post_meta( $post->ID, $key, true ) );
}

/**
 * Gli avvisi: nella pagina del contenuto i suoi, compreso ciò che i visitatori non vedono; nell'elenco quelli della modifica rapida e
 * in blocco, con il titolo.
 */
function forestas_editor_notices(): void {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->base, [ 'post', 'edit' ], true ) || ! in_array( $screen->post_type, [ ...FORESTAS_CHECKED_TYPES, 'slide' ], true ) ) {
		return;
	}
	if ( 'edit' === $screen->base ) {
		$key   = forestas_editor_warnings_key( 'list' );
		$saved = (array) ( get_transient( $key ) ?: [] );
		delete_transient( $key );
		foreach ( $saved as $post_id => $messages ) {
			$title = (string) get_post_field( 'post_title', (int) $post_id );
			forestas_print_warnings( 'error', $messages, forestas_accordion_has_text( $title ) ? $title : forestas_testo( '(senza titolo)', '(no title)' ) );
		}
		return;
	}
	$post = get_post();
	if ( ! $post ) {
		return;
	}
	forestas_print_warnings( 'error', forestas_editor_warnings( $post->ID ) );
	delete_transient( forestas_editor_warnings_key( (string) $post->ID ) );
	if ( 'auto-draft' !== $post->post_status ) {
		forestas_print_warnings( 'warning', forestas_content_problems( $post ) );
	}
}
add_action( 'admin_notices', 'forestas_editor_notices' );

/** @param list<string> $messages */
function forestas_print_warnings( string $level, array $messages, string $title = '' ): void {
	foreach ( $messages as $message ) {
		printf( '<div class="notice notice-%1$s"><p>%2$s%3$s</p></div>', esc_attr( $level ), '' === $title ? '' : '<strong>' . esc_html( $title ) . '</strong>: ', esc_html( $message ) );
	}
}

/** Le tabelle del testo in un riquadro che scorre di lato: su un telefono una tabella larga resterebbe tagliata. */
function forestas_scroll_tables( string $html ): string {
	if ( false === stripos( $html, '<table' ) ) {
		return $html;
	}
	$open = sprintf( '<div class="forestas-tabella" role="region" tabindex="0" aria-label="%s">', esc_attr( forestas_testo( 'Tabella', 'Table' ) ) );
	return preg_replace( '~<table\b(?>[^<]++|<(?!/?table\b)|(?R))*+</table>~i', $open . '$0</div>', $html ) ?? $html;
}

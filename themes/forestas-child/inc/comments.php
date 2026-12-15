<?php
/**
 * Commenti spenti su tutto il sito, per tutti (oc:9152, call del 15/12 con il cliente): il sito non mostra commenti e
 * non ne ha. Nessun tipo di contenuto supporta più commenti e trackback, quindi spariscono anche i riquadri
 * «Discussione», «Commenti» e «Trackback» e le colonne degli elenchi; commenti e ping sono chiusi anche sui contenuti che
 * nel database li hanno aperti (`comment_status`, `ping_status`), così il modulo di WordPress e le API non ne accettano;
 * la voce «Commenti» del menu della bacheca e l'icona nella barra in alto spariscono anche per l'amministratore.
 * WordPress non ha un'impostazione per questo: «Discussione» chiude solo i commenti dei contenuti nuovi, e il menu
 * resta. Portfolio e Testimonianze invece si spengono dalle Theme Options di Impreza (`config/impreza.json`).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Toglie il supporto di commenti e trackback a ogni tipo di contenuto registrato. */
function forestas_disable_comments(): void {
	foreach ( get_post_types() as $post_type ) {
		remove_post_type_support( $post_type, 'comments' );
		remove_post_type_support( $post_type, 'trackbacks' );
	}
}
// Dopo la registrazione dei tipi del tema, di Impreza e dei plugin (init, priorità 10 o prima)
add_action( 'init', 'forestas_disable_comments', 100 );
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

/** Toglie «Commenti» dal menu della bacheca. */
function forestas_hide_comments_menu(): void {
	remove_menu_page( 'edit-comments.php' );
}
add_action( 'admin_menu', 'forestas_hide_comments_menu', 999 );

/** Toglie l'icona dei commenti dalla barra in alto, che WordPress aggiunge su `admin_bar_menu` a priorità 60. */
function forestas_hide_comments_admin_bar( WP_Admin_Bar $bar ): void {
	$bar->remove_node( 'comments' );
}
add_action( 'admin_bar_menu', 'forestas_hide_comments_admin_bar', 999 );

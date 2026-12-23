<?php
/**
 * «Tutti i Da sapere» (oc:9214): l'elenco completo dei «da sapere» con i filtri, dove portano i loro tag. Stessa struttura di
 * «Tutte le news»: titolo, percorso, colonna dei filtri e griglia paginata (forestas_griglia(), inc/griglie.php). È l'archivio
 * del tipo e non una pagina, così c'è su ogni ambiente senza crearla.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="page-content" class="l-main">
	<section class="l-section wpb_row height_auto width_full">
		<div class="l-section-h i-cf">
			<div class="forestas-intestazione forestas-sezione-da-sapere"><h1 class="forestas-intestazione-titolo"><?php echo esc_html( forestas_da_sapere_archive_title() ); ?></h1></div>
			<?php echo forestas_breadcrumb( [ forestas_pagina_per_chiave( 'da-sapere' ) ], forestas_da_sapere_archive_title() ); // phpcs:ignore WordPress.Security.EscapeOutput -- già escapato ?>
		</div>
	</section>
	<section class="l-section wpb_row height_auto width_full">
		<div class="l-section-h i-cf">
			<div class="forestas-elenco forestas-sezione-da-sapere"><?php echo forestas_griglia( forestas_da_sapere_archive_grid(), 2 ); // phpcs:ignore WordPress.Security.EscapeOutput -- card già escapate ?></div>
		</div>
	</section>
</main>
<?php
get_footer();

<?php
/**
 * Pagina di un'area di un overlay (oc:9120), come `/carte/<area>` di Drupal: testata piccola con la foto e il nome,
 * percorso di navigazione «Home › Territori della Sardegna › <area>», descrizione, griglia dei percorsi dell'area con i
 * filtri della ricerca. Sostituisce il template del plugin wp-package; i dati sono `wmwp_area_current()`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$area = wmwp_area_current();

wmwp_template_header();
?>
<main id="page-content" class="l-main forestas-area-page">
	<?php echo forestas_area_hero_html( $area ); // phpcs:ignore WordPress.Security.EscapeOutput -- markup già escapato ?>
	<?php echo forestas_dettaglio_percorso( 'area', (string) $area['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- markup già escapato ?>
	<section class="l-section wpb_row height_auto width_full">
		<div class="l-section-h i-cf">
			<?php echo forestas_area_body_html( $area ); // phpcs:ignore WordPress.Security.EscapeOutput -- markup già escapato ?>
		</div>
	</section>
</main>
<?php
wmwp_template_footer();

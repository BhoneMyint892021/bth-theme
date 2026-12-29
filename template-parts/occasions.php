<?php
/**
 * "Perfect for…": pill links to the occasion pages kept from the old site
 * (bth_occasion_links(): only the published ones). Nothing when none.
 *
 * @package BTH
 *
 * @var array $args { @type string $location click_location. }
 */

defined( 'ABSPATH' ) || exit;

$bth_links = bth_occasion_links();
if ( ! $bth_links ) {
	return;
}
?>
<section class="container occasions" aria-labelledby="occasions-title" data-bth-location="<?php echo esc_attr( $args['location'] ?? 'occasions' ); ?>">
	<h2 class="occasions__title" id="occasions-title"><?php esc_html_e( 'Perfect for', 'bth' ); ?></h2>
	<ul class="occasions__list" role="list">
		<?php foreach ( $bth_links as $bth_label => $bth_url ) : ?>
			<li><a class="pill occasions__pill" href="<?php echo esc_url( $bth_url ); ?>"><?php echo esc_html( $bth_label ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</section>

<?php
/**
 * Google reviews strip (homepage, About, Contact, Why choose us): "★ 4.9 ·
 * 60 Google reviews" (Bangkok Treasure Hunts, links to its Google profile)
 * and a smaller second badge "Part of Team Building BKK · 4.x ★ · 784
 * Google reviews" (links to the parent's profile). The two counts are never
 * added together. Then the "last updated" date, and "Trusted by …" names
 * only when there are no client logos. Customize → BTH reviews. Nothing
 * when empty.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

$bth_reviews = bth_reviews_data();
$bth_bth     = $bth_reviews['bth'];
$bth_tb      = $bth_reviews['tb'];
// "Trusted by": the client logos below the strip; the Customizer names only without logos.
$bth_trusted = bth_client_logos() ? '' : bth_text( bth_contact( 'bth_trusted' ) );
if ( '' === $bth_bth['count'] && '' === $bth_tb['count'] && '' === $bth_trusted ) {
	return;
}
$bth_badge = static function ( $html, $url, $class ) {
	if ( '' !== $url ) {
		printf( '<a class="%1$s" href="%2$s" target="_blank" rel="noopener">%3$s</a>', esc_attr( $class ), esc_url( $url ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
	} else {
		printf( '<span class="%1$s">%2$s</span>', esc_attr( $class ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
	}
};
?>
<section class="reviews-strip" aria-label="<?php esc_attr_e( 'Reviews', 'bth' ); ?>">
	<div class="container reviews-strip__inner">
		<?php
		if ( '' !== $bth_bth['count'] ) {
			/* translators: %s: number of reviews. */
			$bth_line = esc_html( sprintf( __( '%s Google reviews', 'bth' ), $bth_bth['count'] ) );
			if ( $bth_bth['rating'] ) {
				$bth_line = '<span class="reviews-strip__star" aria-hidden="true">★</span> ' . esc_html( number_format( $bth_bth['rating'], 1 ) ) . ' · ' . $bth_line;
			}
			$bth_badge( $bth_line, $bth_bth['url'], 'reviews-strip__rating' );
		}
		if ( '' !== $bth_tb['count'] ) {
			$bth_parts = array( esc_html__( 'Part of Team Building BKK', 'bth' ) );
			if ( $bth_tb['rating'] ) {
				$bth_parts[] = esc_html( number_format( $bth_tb['rating'], 1 ) ) . ' <span aria-hidden="true">★</span>';
			}
			/* translators: %s: number of reviews. */
			$bth_parts[] = esc_html( sprintf( __( '%s Google reviews', 'bth' ), $bth_tb['count'] ) );
			$bth_badge( implode( ' · ', $bth_parts ), $bth_tb['url'], 'reviews-strip__family' );
		}
		?>
		<?php if ( '' !== $bth_reviews['updated'] ) : ?>
			<span class="reviews-strip__date">
				<?php
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'Updated %s', 'bth' ), $bth_reviews['updated'] ) );
				?>
			</span>
		<?php endif; ?>
		<?php if ( '' !== $bth_trusted ) : ?>
			<span class="reviews-strip__trusted">
				<?php
				/* translators: %s: client names. */
				echo esc_html( sprintf( __( 'Trusted by %s', 'bth' ), $bth_trusted ) );
				?>
			</span>
		<?php endif; ?>
	</div>
</section>

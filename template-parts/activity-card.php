<?php
/**
 * Activity card (category page grid, homepage "Most booked"): photo (the
 * page's featured image), category label (homepage), name, length · area,
 * short text, price for the smallest group (or "Ask for a quote").
 *
 * @package BTH
 *
 * @var array $args {
 *     @type array  $activity Activity (bth_get_activity()).
 *     @type bool   $category Show the category label (homepage).
 *     @type string $note     Text after the price ('' = "See details →").
 * }
 */

defined( 'ABSPATH' ) || exit;

$bth_a     = $args['activity'];
$bth_cat   = ! empty( $args['category'] ) ? bth_activity_category( $bth_a ) : null;
$bth_meta  = array_filter( array( bth_text( $bth_a['length'] ), bth_text( $bth_a['area'] ) ) );
$bth_count = count( $bth_a['versions'] );
if ( $bth_count > 1 && $bth_meta ) {
	/* translators: %d: number of versions. */
	$bth_meta[ array_key_first( $bth_meta ) ] .= ' · ' . sprintf( _n( '%d version', '%d versions', $bth_count, 'bth' ), $bth_count );
}
$bth_text = bth_text( $bth_a['card'] );
?>
<li class="act-card" data-length="<?php echo esc_attr( implode( ' ', $bth_a['buckets'] ) ); ?>">
	<a class="act-card__link" href="<?php echo esc_url( $bth_a['url'] ); ?>">
		<?php bth_card_photo( $bth_a['photos'][0] ?? 0, '(min-width: 1240px) 390px, (min-width: 700px) 45vw, 92vw', 'act-card__media' ); ?>
		<span class="act-card__body">
			<?php if ( $bth_cat ) : ?>
				<span class="act-card__cat"><?php echo esc_html( $bth_cat['title'] ); ?></span>
			<?php endif; ?>
			<span class="act-card__name"><?php echo esc_html( $bth_a['title'] ); ?></span>
			<?php if ( $bth_meta ) : ?>
				<span class="act-card__meta">
					<?php foreach ( $bth_meta as $bth_part ) : ?>
						<span><?php echo esc_html( $bth_part ); ?></span>
					<?php endforeach; ?>
				</span>
			<?php endif; ?>
			<?php if ( '' !== $bth_text ) : ?>
				<span class="act-card__text"><?php echo esc_html( $bth_text ); ?></span>
			<?php endif; ?>
			<span class="act-card__foot">
				<?php if ( '' !== $bth_a['price_text'] ) : ?>
					<span class="act-card__price"><?php echo esc_html( $bth_a['price_text'] . ( empty( $args['note'] ) ? bth_vat_suffix( true ) : '' ) ); // The note says "+ VAT" when there is one. ?></span>
				<?php else : ?>
					<span class="act-card__price act-card__price--ask"><?php esc_html_e( 'Ask for a quote', 'bth' ); ?></span>
				<?php endif; ?>
				<span class="act-card__note"><?php echo esc_html( ! empty( $args['note'] ) && '' !== $bth_a['price_text'] ? $args['note'] : __( 'See details →', 'bth' ) ); ?></span>
			</span>
		</span>
	</a>
</li>

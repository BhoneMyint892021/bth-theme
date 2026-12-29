<?php
/**
 * The category cards (homepage "Choose your hunt", "All hunts" page):
 * photo (featured image of the category page), name, card text, lowest
 * price, number of activities.
 *
 * @package BTH
 *
 * @var array $args { @type array[] $categories Categories (bth_all_categories()). }
 */

defined( 'ABSPATH' ) || exit;

$bth_cats = $args['categories'] ?? bth_all_categories();
if ( ! $bth_cats ) {
	return;
}
?>
<ul class="cat-grid" role="list">
	<?php foreach ( $bth_cats as $bth_cat ) : ?>
		<?php
		$bth_count = count( $bth_cat['activities'] );
		$bth_card  = bth_text( $bth_cat['card'] );
		?>
		<li>
			<a class="cat-card" href="<?php echo esc_url( $bth_cat['url'] ); ?>">
				<?php bth_card_photo( (int) get_post_thumbnail_id( $bth_cat['id'] ), '(min-width: 1240px) 380px, (min-width: 900px) 31vw, (min-width: 600px) 46vw, 92vw', 'cat-card__media' ); ?>
				<span class="cat-card__name"><?php echo esc_html( $bth_cat['title'] ); ?></span>
				<?php if ( '' !== $bth_card ) : ?>
					<span class="cat-card__text"><?php echo esc_html( $bth_card ); ?></span>
				<?php endif; ?>
				<span class="cat-card__foot">
					<span class="cat-card__price">
						<?php
						/* translators: %s: price. */
						echo esc_html( $bth_cat['from'] ? sprintf( __( 'from %s', 'bth' ), bth_price( $bth_cat['from'] ) ) . bth_vat_suffix( true ) : __( 'Ask for a quote', 'bth' ) );
						?>
					</span>
					<?php if ( $bth_count ) : ?>
						<?php
						// "9 trails", "1 trail": the count word is plural; one = without its "s".
						$bth_word = 1 === $bth_count && 's' === substr( $bth_cat['count_word'], -1 ) ? substr( $bth_cat['count_word'], 0, -1 ) : $bth_cat['count_word'];
						?>
						<span><?php echo esc_html( $bth_count . ' ' . $bth_word ); ?></span>
					<?php endif; ?>
				</span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>

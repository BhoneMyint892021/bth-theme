<?php
/**
 * Blog post card: 16:10 photo (or sand placeholder
 * with the compass mark), first category as a gold tag, title, ~20-word
 * excerpt, date · reading time, "Read →".
 *
 * @package BTH
 *
 * @var array $args { @type WP_Post $post Post. }
 */

defined( 'ABSPATH' ) || exit;

$bth_post = $args['post'];
$bth_cat  = bth_post_category( $bth_post );
?>
<li>
	<a class="post-card" href="<?php echo esc_url( get_permalink( $bth_post ) ); ?>">
		<span class="post-card__media">
			<?php bth_post_image( $bth_post, '(min-width: 1200px) 400px, (min-width: 700px) 45vw, 92vw' ); ?>
			<?php if ( $bth_cat ) : ?>
				<span class="post-card__tag"><?php echo esc_html( $bth_cat->name ); ?></span>
			<?php endif; ?>
		</span>
		<span class="post-card__body">
			<b class="post-card__title"><?php echo esc_html( get_the_title( $bth_post ) ); ?></b>
			<?php $bth_excerpt = bth_post_excerpt( $bth_post ); ?>
			<?php if ( '' !== $bth_excerpt ) : ?>
				<span class="post-card__excerpt"><?php echo esc_html( $bth_excerpt ); ?></span>
			<?php endif; ?>
			<span class="post-card__meta">
				<span><?php echo esc_html( bth_post_meta_line( $bth_post ) ); ?></span>
				<span class="post-card__read" aria-hidden="true"><?php esc_html_e( 'Read →', 'bth' ); ?></span>
			</span>
		</span>
	</a>
</li>

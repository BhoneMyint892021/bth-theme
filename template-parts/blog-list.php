<?php
/**
 * Category chips + 3-column post card grid + numbered pagination, for the
 * main query (blog page, category and archive pages).
 *
 * @package BTH
 *
 * @var array $args { @type int $current Current category ID (0 = all). }
 */

defined( 'ABSPATH' ) || exit;

ob_start();
bth_blog_chips( (int) ( $args['current'] ?? 0 ) );
$bth_chips = trim( (string) ob_get_clean() );
if ( '' === $bth_chips && ! have_posts() && is_home() && bth_newest_post_id() ) {
	return; // Nothing to list: no empty section.
}
?>
<section class="container blog-list" aria-label="<?php esc_attr_e( 'Posts', 'bth' ); ?>">
	<?php echo $bth_chips; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by bth_blog_chips(). ?>
	<?php if ( have_posts() ) : ?>
		<ul class="post-grid" role="list">
			<?php
			while ( have_posts() ) {
				the_post();
				get_template_part( 'template-parts/post-card', null, array( 'post' => get_post() ) );
			}
			?>
		</ul>
		<?php bth_pagination(); ?>
	<?php elseif ( ! is_home() || ! bth_newest_post_id() ) : ?>
		<p class="notice"><?php esc_html_e( 'No posts here yet.', 'bth' ); ?></p>
	<?php endif; ?>
</section>

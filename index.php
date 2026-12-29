<?php
/**
 * Fallback template: search results and other lists. Pages use page.php,
 * blog posts single.php, the blog home.php, archives archive.php.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<section class="container section section--narrow">
		<h1 class="section-title">
			<?php
			if ( is_search() ) {
				/* translators: %s: search terms. */
				printf( esc_html__( 'Search: %s', 'bth' ), esc_html( get_search_query() ) );
			} else {
				echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ?: get_bloginfo( 'name' ) );
			}
			?>
		</h1>
		<?php if ( have_posts() ) : ?>
			<ul class="post-list" role="list">
				<?php while ( have_posts() ) : ?>
					<?php the_post(); ?>
					<li <?php post_class( 'post-list__item' ); ?>>
						<h2 class="post-list__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php bth_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing found.', 'bth' ); ?></p>
			<?php get_search_form(); ?>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();

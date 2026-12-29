<?php
/**
 * Blog page (Settings → Reading → Posts page): title block, the newest post
 * as the big featured card (page 1), category chips, card grid, numbered
 * pagination, "Plan your hunt" band.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bth_blog   = bth_blog_page_id();
$bth_title  = $bth_blog ? get_the_title( $bth_blog ) : __( 'Blog', 'bth' );
$bth_newest = is_paged() ? 0 : bth_newest_post_id();
?>
<main id="main" class="site-main">
	<section class="hero hero--page">
		<div class="container hero__inner hero__inner--stack">
			<?php bth_breadcrumbs( array( array( $bth_title, '' ) ), 'breadcrumbs--light' ); ?>
			<h1 class="hero__title hero__title--page"><?php echo esc_html( $bth_title ); ?></h1>
			<p class="hero__lead"><?php esc_html_e( 'Team building ideas, Bangkok guides and stories from our hunts.', 'bth' ); ?></p>
		</div>
	</section>

	<?php if ( $bth_newest ) : ?>
		<?php
		$bth_post = get_post( $bth_newest );
		$bth_cat  = bth_post_category( $bth_post );
		$bth_line = array_filter( array( $bth_cat ? $bth_cat->name : '', bth_post_meta_line( $bth_post ) ) );
		?>
		<section class="container section section--tight-bottom" aria-label="<?php esc_attr_e( 'Latest post', 'bth' ); ?>">
			<a class="blog-featured" href="<?php echo esc_url( get_permalink( $bth_post ) ); ?>">
				<span class="blog-featured__media"><?php bth_post_image( $bth_post, '(min-width: 1240px) 620px, 92vw', true ); ?></span>
				<span class="blog-featured__body">
					<span class="blog-featured__meta"><?php echo esc_html( implode( ' · ', $bth_line ) ); ?></span>
					<span class="blog-featured__title"><?php echo esc_html( get_the_title( $bth_post ) ); ?></span>
					<?php $bth_excerpt = bth_post_excerpt( $bth_post, 30 ); ?>
					<?php if ( '' !== $bth_excerpt ) : ?>
						<span class="blog-featured__text"><?php echo esc_html( $bth_excerpt ); ?></span>
					<?php endif; ?>
					<span class="link-arrow"><?php esc_html_e( 'Read the post →', 'bth' ); ?></span>
				</span>
			</a>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/blog-list', null, array( 'current' => 0 ) ); ?>

	<?php
	get_template_part(
		'template-parts/cta-band',
		null,
		array(
			'title'    => __( 'Plan your hunt', 'bth' ),
			'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
			'location' => 'blog_cta',
		)
	);
	?>
</main>
<?php
get_footer();

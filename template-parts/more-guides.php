<?php
/**
 * "More guides" at the bottom of a blog post: 3 post cards, same category
 * first, then the newest posts (never the current one).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

$bth_guides = bth_more_guides( get_the_ID() );
if ( ! $bth_guides ) {
	return;
}
$bth_blog = bth_blog_page_id();
?>
<section class="container more-guides" aria-labelledby="more-guides-title">
	<div class="more-guides__head">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Keep reading', 'bth' ); ?></p>
			<h2 class="section-title section-title--md" id="more-guides-title"><?php esc_html_e( 'More guides', 'bth' ); ?></h2>
		</div>
		<?php if ( $bth_blog ) : ?>
			<a class="more-guides__all" href="<?php echo esc_url( get_permalink( $bth_blog ) ); ?>"><?php esc_html_e( 'All posts →', 'bth' ); ?></a>
		<?php endif; ?>
	</div>
	<ul class="post-grid" role="list">
		<?php
		foreach ( $bth_guides as $bth_guide ) {
			get_template_part( 'template-parts/post-card', null, array( 'post' => $bth_guide ) );
		}
		?>
	</ul>
</section>

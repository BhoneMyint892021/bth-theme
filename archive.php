<?php
/**
 * Category, tag, date and author archives: the blog card grid under a
 * title block. category.php uses this file too.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bth_blog  = bth_blog_page_id();
$bth_title = is_category() || is_tag() ? single_term_title( '', false ) : wp_strip_all_tags( get_the_archive_title() );
$bth_desc  = wp_strip_all_tags( (string) get_the_archive_description() );
$bth_crumb = array();
if ( $bth_blog ) {
	$bth_crumb[] = array( get_the_title( $bth_blog ), get_permalink( $bth_blog ) );
}
$bth_crumb[] = array( $bth_title, '' );
?>
<main id="main" class="site-main">
	<section class="hero hero--page">
		<div class="container hero__inner hero__inner--stack">
			<?php bth_breadcrumbs( $bth_crumb, 'breadcrumbs--light' ); ?>
			<h1 class="hero__title hero__title--page"><?php echo esc_html( $bth_title ); ?></h1>
			<?php if ( '' !== trim( $bth_desc ) ) : ?>
				<p class="hero__lead"><?php echo esc_html( $bth_desc ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/blog-list', null, array( 'current' => is_category() ? get_queried_object_id() : 0 ) ); ?>
</main>
<?php
get_footer();

<?php
/**
 * Single blog posts: the standard page design (green hero, styled text,
 * More guides, "Plan your hunt" band), see template-parts/standard-page.php.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<?php
	while ( have_posts() ) {
		the_post();
		get_template_part( 'template-parts/standard-page' );
	}
	?>
</main>
<?php
get_footer();

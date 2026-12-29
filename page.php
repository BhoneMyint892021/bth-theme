<?php
/**
 * Normal pages (old pages, landing pages…): the standard page design, see
 * template-parts/standard-page.php. Category, activity, about and contact
 * pages use their own templates in templates/.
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

<?php
/**
 * "Page not found", with links to the hunts and to WhatsApp.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<section class="container section section--narrow not-found">
		<p class="eyebrow">404</p>
		<h1 class="section-title"><?php esc_html_e( 'This trail leads nowhere', 'bth' ); ?></h1>
		<p><?php esc_html_e( 'The page you are looking for does not exist. All our hunts and prices are on the homepage.', 'bth' ); ?></p>
		<div class="btn-row">
			<a class="btn btn--gold" href="<?php echo esc_url( home_url( '/#hunts' ) ); ?>"><?php esc_html_e( 'See all hunts', 'bth' ); ?></a>
			<?php bth_whatsapp_link( 'not_found', 'btn btn--green' ); ?>
		</div>
	</section>
</main>
<?php
get_footer();

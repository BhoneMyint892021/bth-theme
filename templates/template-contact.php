<?php
/**
 * Template Name: Contact page
 *
 * "Get a quote" (approved design Contact.dc.html): breadcrumb, "Plan your
 * hunt", the contact card (WhatsApp, phone, email, office, map) and the
 * quote form (inc/contact-form.php), or the thank-you box after a sent
 * request. The page's own text, when it has some, shows under the intro.
 * This page is never cached (the form carries a nonce).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_email   = bth_email();
	$bth_address = bth_contact( 'bth_address' );
	$bth_content = trim( (string) apply_filters( 'the_content', get_the_content() ) );
	?>
	<main id="main" class="site-main">
		<section class="container section contact">
			<div class="contact__side">
				<?php bth_breadcrumbs( array( array( get_the_title(), '' ) ) ); ?>
				<h1 class="contact__title"><?php esc_html_e( 'Plan your hunt', 'bth' ); ?></h1>
				<p class="contact__lead"><?php esc_html_e( 'Tell us your date, group size and what you have in mind. We reply with options and a price.', 'bth' ); ?></p>
				<?php if ( '' !== wp_strip_all_tags( $bth_content ) ) : ?>
					<div class="prose"><?php echo $bth_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?></div>
				<?php endif; ?>
				<div class="contact-card">
					<?php bth_whatsapp_link( 'contact_page', 'btn btn--green btn--block btn--lg' ); ?>
					<p><strong><?php esc_html_e( 'Phone:', 'bth' ); ?></strong> <a href="<?php echo esc_url( bth_phone_link() ); ?>" data-bth-location="contact_page"><?php echo esc_html( bth_phone_display() ); ?></a></p>
					<?php if ( '' !== $bth_email ) : ?>
						<p><strong><?php esc_html_e( 'Email:', 'bth' ); ?></strong> <a href="<?php echo esc_url( 'mailto:' . $bth_email ); ?>" data-bth-location="contact_page"><?php echo esc_html( $bth_email ); ?></a></p>
					<?php endif; ?>
					<?php if ( '' !== $bth_address ) : ?>
						<p><strong><?php esc_html_e( 'Office:', 'bth' ); ?></strong> <?php echo esc_html( $bth_address ); ?></p>
						<iframe class="contact-card__map" title="<?php esc_attr_e( 'Map of our office', 'bth' ); ?>" src="<?php echo esc_url( 'https://www.google.com/maps?q=' . rawurlencode( $bth_address ) . '&output=embed' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
					<?php endif; ?>
				</div>
			</div>
			<div class="contact__form" id="quote">
				<?php bth_quote_form(); ?>
			</div>
		</section>
		<?php get_template_part( 'template-parts/reviews-strip' ); ?>
	</main>
	<?php
endwhile;

get_footer();

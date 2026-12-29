<?php
/**
 * Site footer (approved design menu-v3.html, section E): a row with the
 * name, address, phone, WhatsApp and email; then 5 columns (2 on tablets,
 * 1 on phones): Hunts (the category pages + All treasure hunts) ·
 * Occasions (the 8 corporate pages) · Private groups (6) · Locations (9)
 * · Company (About us, Why choose us, How it works, Hunt vs. Escape Room,
 * Blog, Contact): bth_footer_columns(). The Occasions, Private groups and
 * Locations titles link to their hub pages. Every occasion and location
 * page is linked here. Then "Part of the Team Building BKK family" (the 4
 * brands' logos, links), the copyright line and wp_footer().
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

$bth_email = bth_email();
?>
<footer class="site-footer">
	<div class="container site-footer__top">
		<p class="site-footer__brand"><?php echo esc_html( bth_site_name() ); ?></p>
		<ul class="site-footer__contact">
			<?php if ( '' !== bth_text( bth_contact( 'bth_address' ) ) ) : ?>
				<li><?php echo esc_html( bth_contact( 'bth_address' ) ); ?></li>
			<?php endif; ?>
			<li><a class="site-footer__strong" href="<?php echo esc_url( bth_phone_link() ); ?>" data-bth-location="footer"><?php echo esc_html( bth_phone_display() ); ?></a></li>
			<li><?php bth_whatsapp_link( 'footer', 'site-footer__strong', __( 'WhatsApp', 'bth' ) ); ?></li>
			<?php if ( '' !== $bth_email ) : ?>
				<li><a class="site-footer__strong" href="<?php echo esc_url( 'mailto:' . $bth_email ); ?>" data-bth-location="footer"><?php echo esc_html( $bth_email ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>
	<div class="container site-footer__grid">
		<?php foreach ( bth_footer_columns() as $bth_title => $bth_links ) : ?>
			<?php $bth_id = 'footer-' . sanitize_title( $bth_title ); ?>
			<nav class="site-footer__col" aria-labelledby="<?php echo esc_attr( $bth_id ); ?>">
				<?php $bth_hub = bth_footer_hub_links()[ $bth_title ] ?? ''; ?>
				<p class="site-footer__title" id="<?php echo esc_attr( $bth_id ); ?>">
					<?php if ( '' !== $bth_hub ) : // The column's hub page. ?>
						<a class="site-footer__strong" href="<?php echo esc_url( $bth_hub ); ?>"><?php echo esc_html( $bth_title ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $bth_title ); ?>
					<?php endif; ?>
				</p>
				<ul class="site-footer__list">
					<?php foreach ( $bth_links as $bth_link ) : ?>
						<li><a href="<?php echo esc_url( $bth_link[1] ); ?>"><?php echo esc_html( $bth_link[0] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endforeach; ?>
	</div>
	<?php bth_family_footer_row(); ?>
	<div class="container site-footer__bottom">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . bth_site_name() ); ?></div>
</footer>

<?php wp_footer(); ?>
</body>
</html>

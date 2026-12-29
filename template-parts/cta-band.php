<?php
/**
 * Dark call-to-action band: title, text, "Get a quote" and WhatsApp
 * (category pages, About, standard pages, blog).
 *
 * @package BTH
 *
 * @var array $args { @type string $title Title. @type string $text Text ('' = none). @type string $location click_location. }
 */

defined( 'ABSPATH' ) || exit;

$bth_location = $args['location'] ?? 'cta_band';
?>
<section class="band band--dark cta-band">
	<div class="container cta-band__inner">
		<div class="cta-band__text">
			<h2 class="section-title section-title--md"><?php echo esc_html( $args['title'] ?? __( 'Plan your hunt', 'bth' ) ); ?></h2>
			<?php if ( ! empty( $args['text'] ) ) : ?>
				<p><?php echo esc_html( $args['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="btn-row">
			<?php bth_quote_link( $bth_location, 'btn btn--gold' ); ?>
			<?php if ( ! isset( $args['whatsapp'] ) || $args['whatsapp'] ) : ?>
				<?php bth_whatsapp_link( $bth_location, 'btn btn--outline-light' ); ?>
			<?php endif; ?>
		</div>
	</div>
</section>

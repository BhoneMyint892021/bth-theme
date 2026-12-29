<?php
/**
 * Template Name: Reasons page
 *
 * Why choose us: hero (page title, the first paragraph as lead); the text
 * before the reasons as prose; each numbered heading ("1. Fully Customized
 * Experiences") with its text as a card (number badge 01, a line icon) in
 * a 2-column grid; the photos of the reasons as a row; the text after them
 * as prose; then "Trusted by" logos, the Google reviews strip, 3 "Most
 * booked" activities with prices, the CTA band.
 *
 * Every word of the page text is kept, only re-arranged
 * (bth_reasons_layout(), inc/layouts.php).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_layout = bth_reasons_layout( get_post() );
	$bth_icon   = static function ( $title, $n ) {
		$rules = array(
			'/custom|tailor|personal/i'         => 'compass',
			'/group|size|team|people/i'         => 'users',
			'/location|place|venue|format/i'    => 'pin',
			'/time|duration|schedule|manage/i'  => 'clock',
			'/result|engag|proven|reliab|quality/i' => 'check',
		);
		foreach ( $rules as $re => $icon ) {
			if ( preg_match( $re, $title ) ) {
				return $icon;
			}
		}
		return array( 'check', 'compass', 'users', 'pin', 'clock' )[ $n % 5 ];
	};
	?>
	<main id="main" class="site-main">
		<?php bth_layout_hero( $bth_layout['lead'] ); ?>

		<?php bth_layout_prose( $bth_layout['intro'], 'section--tight-bottom' ); ?>

		<?php if ( $bth_layout['reasons'] ) : ?>
			<section class="container section" aria-label="<?php esc_attr_e( 'Reasons', 'bth' ); ?>">
				<ol class="reason-grid" role="list">
					<?php foreach ( $bth_layout['reasons'] as $bth_i => $bth_reason ) : ?>
						<li class="reason-card">
							<span class="reason-card__head">
								<span class="reason-card__n" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $bth_reason['n'] ) ); ?></span>
								<span class="reason-card__icon" aria-hidden="true"><?php echo bth_icon( $bth_icon( $bth_reason['title'], $bth_i ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							</span>
							<h2 class="reason-card__title"><?php echo esc_html( $bth_reason['title'] ); ?></h2>
							<div class="reason-card__text prose"><?php echo wp_kses_post( implode( '', array_map( 'bth_layout_block_html', $bth_reason['blocks'] ) ) ); ?></div>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endif; ?>

		<?php bth_layout_photos( $bth_layout['photos'] ); ?>
		<?php bth_layout_prose( $bth_layout['outro'] ); ?>

		<?php bth_client_logos_row( 20, 'reasons' ); ?>
		<?php get_template_part( 'template-parts/reviews-strip' ); ?>

		<?php $bth_popular = array_slice( bth_popular_activities(), 0, 3 ); ?>
		<?php if ( $bth_popular ) : ?>
			<section class="container section">
				<div class="section-head">
					<h2 class="section-title"><?php esc_html_e( 'Most booked', 'bth' ); ?></h2>
					<a class="link-arrow" href="<?php echo esc_url( home_url( '/#hunts' ) ); ?>"><?php esc_html_e( 'All hunts and prices →', 'bth' ); ?></a>
				</div>
				<ul class="card-grid" role="list">
					<?php
					foreach ( $bth_popular as $bth_a ) {
						get_template_part(
							'template-parts/activity-card',
							null,
							array(
								'activity' => $bth_a,
								'category' => true,
								/* translators: %s: " + VAT" (or nothing). */
								'note'     => sprintf( __( 'per person%s · biggest groups', 'bth' ), bth_vat_suffix( true ) ),
							)
						);
					}
					?>
				</ul>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Plan your hunt', 'bth' ),
				'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
				'location' => 'reasons_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

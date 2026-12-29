<?php
/**
 * Template Name: Steps page
 *
 * How it works: hero (page title, the first paragraph as lead); the text
 * before the steps as prose; the steps ("Step 1: Share Your
 * Requirements", or numbered headings, or an ordered list) as a
 * horizontal row on desktop — a 2-column timeline in aligned rows when a
 * step has more than ~35 words — and a vertical timeline on smaller screens
 * (big number, title, text); their photos (banner / gallery row); the
 * other sections as prose (questions go to the FAQ; a section of text and
 * one list — "Why Our Process Works" — as 2 columns: text + "Get a quote" |
 * the list as checks); "What's included" (facts from the page and the
 * Activity boxes) right below it, same width; FAQ; the CTA band.
 *
 * Every word of the page text is kept, only re-arranged
 * (bth_steps_layout(), inc/layouts.php).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_layout   = bth_steps_layout( get_post() );
	$bth_included = array(
		__( 'Meeting point at your hotel or office', 'bth' ),
		__( 'Game masters who brief the teams and run the game', 'bth' ),
		__( 'Game materials and digital setup', 'bth' ),
		__( 'Water for the teams during the game', 'bth' ),
	);
	?>
	<main id="main" class="site-main">
		<?php bth_layout_hero( $bth_layout['lead'] ); ?>

		<?php bth_layout_prose( $bth_layout['intro'], 'section--tight-bottom' ); ?>

		<?php if ( $bth_layout['steps'] ) : ?>
			<section class="container section" aria-label="<?php esc_attr_e( 'Steps', 'bth' ); ?>">
				<ol class="step-row step-row--<?php echo esc_attr( $bth_layout['long'] ? 'timeline' : min( 5, count( $bth_layout['steps'] ) ) ); ?>" role="list">
					<?php foreach ( $bth_layout['steps'] as $bth_step ) : ?>
						<li class="step-item">
							<span class="step-item__n">
								<?php if ( '' !== $bth_step['label'] ) : ?>
									<span class="step-item__label"><?php echo esc_html( preg_replace( '/\s*\d+$/', '', $bth_step['label'] ) ); ?></span>
								<?php endif; ?>
								<?php echo esc_html( (string) $bth_step['n'] ); ?>
							</span>
							<span class="step-item__body">
								<h2 class="step-item__title"><?php echo esc_html( $bth_step['title'] ); ?></h2>
								<?php if ( $bth_step['blocks'] ) : ?>
									<span class="step-item__text prose"><?php echo wp_kses_post( implode( '', array_map( 'bth_layout_block_html', $bth_step['blocks'] ) ) ); ?></span>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endif; ?>

		<?php bth_layout_photos( $bth_layout['photos'] ); ?>
		<?php
		// "Why Our Process Works": heading, text and one list → 2 columns
		// (text + Get a quote | the list as checks), "What's included" right below.
		$bth_points = null;
		$bth_rest   = array();
		foreach ( $bth_layout['extra'] as $bth_section ) {
			$bth_types = array_count_values( wp_list_pluck( $bth_section['blocks'], 'type' ) );
			if ( ! $bth_points && $bth_section['heading'] && 1 === ( $bth_types['list'] ?? 0 ) && empty( $bth_types['img'] ) && ! empty( $bth_types['p'] ) ) {
				$bth_points = $bth_section;
			} else {
				$bth_rest[] = $bth_section;
			}
		}
		bth_layout_prose( $bth_rest );
		$bth_included_box = static function () use ( $bth_included ) {
			?>
			<div class="included">
				<h2 class="included__title" id="included-title"><?php esc_html_e( 'What’s included', 'bth' ); ?></h2>
				<ul class="ticks" role="list">
					<?php foreach ( $bth_included as $bth_line ) : ?>
						<li><?php echo bth_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $bth_line ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php
		};
		?>
		<?php if ( $bth_points ) : ?>
			<section class="container section" aria-labelledby="points-title">
				<div class="points">
					<div class="points__text prose">
						<h2 id="points-title"><?php echo wp_kses_post( $bth_points['heading']['html'] ); ?></h2>
						<?php
						foreach ( $bth_points['blocks'] as $bth_block ) {
							if ( 'list' !== $bth_block['type'] ) {
								echo wp_kses_post( bth_layout_block_html( $bth_block ) );
							}
						}
						?>
						<p class="points__cta"><?php bth_quote_link( 'steps_points', 'btn btn--gold' ); ?></p>
					</div>
					<?php foreach ( $bth_points['blocks'] as $bth_block ) : ?>
						<?php if ( 'list' === $bth_block['type'] ) : ?>
							<ul class="ticks points__list" role="list">
								<?php foreach ( $bth_block['items'] as $bth_item ) : ?>
									<li><?php echo bth_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo wp_kses_post( $bth_item ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<?php $bth_included_box(); ?>
			</section>
		<?php else : ?>
			<section class="container section" aria-labelledby="included-title">
				<?php $bth_included_box(); ?>
			</section>
		<?php endif; ?>

		<?php bth_layout_faq( get_the_ID(), $bth_layout['faq'] ); ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Plan your hunt', 'bth' ),
				'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
				'location' => 'steps_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

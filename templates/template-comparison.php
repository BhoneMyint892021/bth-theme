<?php
/**
 * Template Name: Comparison page
 *
 * Hunt vs. Escape Room: hero (page title, the first paragraph as lead);
 * the comparison table (from the "Key differences" rows of the text, else
 * the design's rows; scrolls on phones); the intro text; "What is a
 * treasure hunt?" and "What is an escape room?" side by side (their
 * photos as a shared row below, never inside a column); the key
 * differences text; "Which one is right for you?" as two boxes (when to
 * choose each, the verdict's two choices) each with its "Book" links and
 * from-prices (Amazing Race, Scavenger Hunt / Classic Escape Room, Table
 * Escape Room, Detective Dash); the rest of the text; FAQ; the CTA band.
 *
 * Every word of the page text is kept, only re-arranged
 * (bth_comparison_layout(), inc/layouts.php).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_layout = bth_comparison_layout( get_post() );
	$bth_rows   = $bth_layout['rows'] ? $bth_layout['rows'] : bth_comparison_default_rows();
	// "Book" links under each choice: [name, URL, from-price] of categories / activities.
	$bth_cats = array();
	foreach ( bth_all_categories() as $bth_cat ) {
		$bth_cats[ $bth_cat['slug'] ] = array( $bth_cat['title'], $bth_cat['url'], $bth_cat['from'] );
	}
	$bth_acts = array();
	foreach ( array( 'classic-escape-room', 'table-escape-room', 'detective-dash' ) as $bth_slug ) {
		$bth_a = bth_activity_by_slug( $bth_slug );
		if ( $bth_a ) {
			$bth_acts[ $bth_slug ] = array( $bth_a['title'], $bth_a['url'], $bth_a['pending'] ? 0 : $bth_a['lowest'] );
		}
	}
	$bth_book = array(
		'hunt'   => array_values( array_filter( array( $bth_cats['amazing-race'] ?? null, $bth_cats['scavenger-hunt'] ?? null ) ) ),
		'escape' => array_values( array_filter( array( $bth_acts['classic-escape-room'] ?? null, $bth_acts['table-escape-room'] ?? null, $bth_acts['detective-dash'] ?? null ) ) ),
	);
	?>
	<main id="main" class="site-main">
		<?php bth_layout_hero( $bth_layout['lead'] ); ?>

		<section class="container section section--tight-bottom" aria-labelledby="compare-title">
			<h2 class="section-title section-title--md" id="compare-title"><?php esc_html_e( 'At a glance', 'bth' ); ?></h2>
			<div class="table-wrap">
				<table class="table compare-table">
					<thead><tr><th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Point', 'bth' ); ?></span></th><th scope="col"><?php esc_html_e( 'Treasure hunt', 'bth' ); ?></th><th scope="col"><?php esc_html_e( 'Escape room', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $bth_rows as $bth_row ) : ?>
							<tr><th scope="row"><?php echo esc_html( $bth_row['k'] ); ?></th><td><?php echo wp_kses_post( $bth_row['a'] ); ?></td><td><?php echo wp_kses_post( $bth_row['b'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>

		<?php bth_layout_prose( $bth_layout['intro'] ); ?>

		<?php $bth_cols = array_filter( $bth_layout['columns'] ); ?>
		<?php if ( $bth_cols ) : ?>
			<section class="container section" aria-label="<?php esc_attr_e( 'Treasure hunt and escape room', 'bth' ); ?>">
				<div class="vs-grid">
					<?php foreach ( $bth_cols as $bth_key => $bth_col ) : ?>
						<div class="vs-col vs-col--<?php echo esc_attr( $bth_key ); ?> prose"><?php echo wp_kses_post( bth_layout_section_html( $bth_col ) ); ?></div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php bth_layout_photos( $bth_layout['col_photos'] ); // Never inside a column. ?>

		<?php if ( $bth_layout['diff'] ) : ?>
			<?php bth_layout_prose( array( $bth_layout['diff'] ) ); ?>
		<?php endif; ?>

		<?php bth_layout_prose( $bth_layout['before'] ); ?>

		<section class="band band--sand" aria-labelledby="which-title">
			<div class="container section">
				<h2 class="section-title" id="which-title"><?php esc_html_e( 'Which one is right for you?', 'bth' ); ?></h2>
				<div class="vs-grid vs-grid--start">
					<?php foreach ( array( 'hunt' => __( 'Treasure hunt', 'bth' ), 'escape' => __( 'Escape room', 'bth' ) ) as $bth_key => $bth_label ) : ?>
						<?php if ( $bth_layout['boxes'][ $bth_key ] || $bth_book[ $bth_key ] ) : ?>
							<div class="vs-box vs-box--<?php echo esc_attr( $bth_key ); ?>">
								<p class="vs-box__label"><?php echo esc_html( $bth_label ); ?></p>
								<?php if ( $bth_layout['boxes'][ $bth_key ] ) : ?>
									<div class="prose">
										<?php
										foreach ( $bth_layout['boxes'][ $bth_key ] as $bth_part ) {
											echo wp_kses_post( bth_layout_section_html( $bth_part, 3 ) );
										}
										?>
									</div>
								<?php endif; ?>
								<?php if ( $bth_book[ $bth_key ] ) : ?>
									<ul class="vs-book__list" role="list" aria-label="<?php esc_attr_e( 'Book', 'bth' ); ?>">
										<?php foreach ( $bth_book[ $bth_key ] as $bth_link ) : ?>
											<li>
												<a class="vs-book__link" href="<?php echo esc_url( $bth_link[1] ); ?>">
													<span class="vs-book__name"><?php echo esc_html( $bth_link[0] ); ?></span>
													<span class="vs-book__price">
														<?php
														/* translators: %s: price. */
														echo esc_html( $bth_link[2] > 0 ? sprintf( __( 'from %s', 'bth' ), bth_price( $bth_link[2] ) ) . bth_vat_suffix( true ) : __( 'On request', 'bth' ) );
														?>
													</span>
												</a>
											</li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php bth_layout_prose( $bth_layout['after'] ); ?>

		<?php bth_layout_faq( get_the_ID() ); ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Plan your hunt', 'bth' ),
				'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
				'location' => 'comparison_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

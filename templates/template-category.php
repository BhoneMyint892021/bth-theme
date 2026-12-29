<?php
/**
 * Template Name: Category page
 *
 * A hunt category (approved design Category.dc.html): green hero
 * (breadcrumb, H1, intro, fact pills), length filter buttons, the cards of
 * its activities (its child Activity pages and the ones "also listed"
 * here, by page order), "Compare at a glance" table, the page's own text
 * when it has some, questions, a small link to the sister category
 * (Detective Hunt <-> Escape Room, bth_category_cross_link()), and the
 * "Not sure which one?" band.
 *
 * Texts: the Category box (inc/activity-box.php). Prices: the Activity
 * boxes of the activities.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_cat = bth_get_category( get_the_ID() );
	if ( ! $bth_cat ) {
		continue;
	}
	$bth_acts    = $bth_cat['activities'];
	$bth_buckets = array();
	foreach ( $bth_acts as $bth_a ) {
		foreach ( $bth_a['buckets'] as $bth_b ) {
			$bth_buckets[ $bth_b ] = true;
		}
	}
	$bth_filters = array_intersect_key( bth_length_filters(), $bth_buckets );
	$bth_content = trim( (string) apply_filters( 'the_content', get_the_content() ) );
	$bth_intro   = bth_text( $bth_cat['intro'] );
	$bth_facts   = bth_text_lines( $bth_cat['facts'] );
	?>
	<main id="main" class="site-main">
		<section class="hero hero--page">
			<div class="container hero__inner hero__inner--stack">
				<?php bth_breadcrumbs( array( array( $bth_cat['title'], '' ) ), 'breadcrumbs--light' ); ?>
				<h1 class="hero__title hero__title--page"><?php echo esc_html( $bth_cat['h1'] ); ?></h1>
				<?php if ( '' !== $bth_intro ) : ?>
					<p class="hero__lead"><?php echo esc_html( $bth_intro ); ?></p>
				<?php endif; ?>
				<?php if ( $bth_facts ) : ?>
					<ul class="pills" role="list">
						<?php foreach ( $bth_facts as $bth_fact ) : ?>
							<li class="pill pill--light"><?php echo esc_html( $bth_fact ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</section>

		<section class="container section section--cards" aria-label="<?php esc_attr_e( 'Hunts', 'bth' ); ?>">
			<?php if ( count( $bth_filters ) > 1 ) : ?>
				<div class="filters js-only" role="group" aria-label="<?php esc_attr_e( 'Filter by length', 'bth' ); ?>">
					<button type="button" class="filter" aria-pressed="true" data-filter="all"><?php esc_html_e( 'All', 'bth' ); ?></button>
					<?php foreach ( $bth_filters as $bth_key => $bth_label ) : ?>
						<button type="button" class="filter" aria-pressed="false" data-filter="<?php echo esc_attr( $bth_key ); ?>"><?php echo esc_html( $bth_label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $bth_acts ) : ?>
				<ul class="card-grid" role="list" data-filter-list>
					<?php
					foreach ( $bth_acts as $bth_a ) {
						get_template_part( 'template-parts/activity-card', null, array( 'activity' => $bth_a ) );
					}
					?>
				</ul>
				<p class="empty-note" data-filter-empty hidden><?php esc_html_e( 'No hunts of this length yet. Ask us for a custom version.', 'bth' ); ?></p>
				<p class="small-note">
					<?php
					/* translators: %s: "excluding VAT". */
					echo esc_html( sprintf( __( 'From = lowest price per person, for the biggest groups, %s. Each page shows the price for every group size.', 'bth' ), bth_vat_words( true ) ) );
					?>
				</p>
			<?php else : ?>
				<p class="empty-note"><?php esc_html_e( 'New hunts are coming soon. Ask us for a quote.', 'bth' ); ?></p>
			<?php endif; ?>
		</section>

		<?php if ( count( $bth_acts ) > 1 ) : ?>
			<section class="band band--sand">
				<div class="container section">
					<h2 class="section-title section-title--md"><?php esc_html_e( 'Compare at a glance', 'bth' ); ?></h2>
					<div class="table-wrap">
						<table class="table table--compare">
							<thead><tr><th scope="col"><?php esc_html_e( 'Hunt', 'bth' ); ?></th><th scope="col"><?php esc_html_e( 'Length', 'bth' ); ?></th><th scope="col"><?php esc_html_e( 'Area', 'bth' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Price per person', 'bth' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $bth_acts as $bth_a ) : ?>
									<tr>
										<th scope="row"><a href="<?php echo esc_url( $bth_a['url'] ); ?>"><?php echo esc_html( $bth_a['title'] ); ?></a></th>
										<td><?php echo esc_html( bth_text( $bth_a['length'] ) ?: ( $bth_a['pending'] ? __( 'On request', 'bth' ) : '—' ) ); ?></td>
										<td><?php echo esc_html( bth_text( $bth_a['area'] ) ?: ( $bth_a['pending'] ? __( 'On request', 'bth' ) : '—' ) ); ?></td>
										<td class="num"><?php echo esc_html( '' !== $bth_a['price_text'] ? $bth_a['price_text'] : __( 'Ask for a quote', 'bth' ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="small-note">
						<?php
						/* translators: %s: "excluding VAT". */
						echo esc_html( sprintf( __( 'From = lowest price per person, for the biggest groups, %s.', 'bth' ), bth_vat_words( true ) ) );
						?>
					</p>
				</div>
			</section>
		<?php endif; ?>

		<?php $bth_seo = bth_content_paras( $bth_cat['seo_text'] ); // Category box "SEO text" (a draft until saved). ?>
		<?php if ( '' !== $bth_seo ) : ?>
			<section class="container section section--tight-top">
				<div class="prose cat-seo"><?php echo $bth_seo; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped (bth_content_paras()). ?></div>
			</section>
		<?php endif; ?>

		<?php if ( '' !== wp_strip_all_tags( $bth_content ) ) : ?>
			<section class="container section">
				<div class="prose prose--narrow"><?php echo $bth_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?></div>
				<?php bth_editor_note( get_the_ID() ); ?>
			</section>
		<?php endif; ?>

		<?php $bth_faq = bth_faq_items( $bth_cat['faq'], $bth_cat['slug'] ); ?>
		<?php if ( $bth_faq ) : ?>
			<section class="container section section--narrow">
				<?php bth_faq_section( $bth_faq ); ?>
			</section>
		<?php endif; ?>

		<?php $bth_other = bth_category_cross_link( $bth_cat['slug'] ); ?>
		<?php if ( $bth_other ) : ?>
			<section class="container section section--tight-top">
				<p class="read-more"><?php echo esc_html( $bth_other['text'] ); ?> <a href="<?php echo esc_url( $bth_other['url'] ); ?>"><?php echo esc_html( $bth_other['link'] ); ?></a></p>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Not sure which one?', 'bth' ),
				'text'     => __( 'Tell us your group size, date and goal. We suggest the best fit.', 'bth' ),
				'location' => 'category_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

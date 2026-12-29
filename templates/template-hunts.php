<?php
/**
 * Template Name: All hunts
 *
 * The overview of every hunt (the old /treasure-hunts/ page): green hero
 * (breadcrumb, H1, lead: the excerpt or the first real sentence of the
 * page's text), the category cards, "Most booked at a glance" (the
 * homepage's Most booked, as a compare table), the page's own cleaned old
 * text, and the "Plan your hunt" band. As a hub, it also shows the cards
 * of its pages (inc/keyword-pages.php).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_id      = get_the_ID();
	$bth_content = str_replace( ']]>', ']]&gt;', (string) apply_filters( 'the_content', get_the_content() ) );
	$bth_excerpt = has_excerpt() ? wp_strip_all_tags( get_the_excerpt() ) : '';
	list( $bth_lead, $bth_content ) = bth_hero_lead( $bth_id, $bth_excerpt, $bth_content );
	$bth_lead    = '' !== $bth_lead ? $bth_lead : __( 'Amazing Race, scavenger hunts, detective games and night hunts across Bangkok, for 5 to 500+ people.', 'bth' );
	$bth_cats    = bth_all_categories();
	$bth_popular = bth_popular_activities();
	?>
	<main id="main" class="site-main">
		<section class="hero hero--page">
			<div class="container hero__inner hero__inner--stack">
				<?php bth_breadcrumbs( array( array( get_the_title(), '' ) ), 'breadcrumbs--light' ); ?>
				<h1 class="hero__title hero__title--page"><?php the_title(); ?></h1>
				<p class="hero__lead"><?php echo esc_html( $bth_lead ); ?></p>
			</div>
		</section>

		<?php if ( $bth_cats ) : ?>
			<section class="container section" id="hunts">
				<h2 class="section-title"><?php esc_html_e( 'Choose your hunt', 'bth' ); ?></h2>
				<p class="section-lead"><?php esc_html_e( 'Pick a category to see every hunt, its length and its price by group size.', 'bth' ); ?></p>
				<?php get_template_part( 'template-parts/category-cards', null, array( 'categories' => $bth_cats ) ); ?>
			</section>
		<?php endif; ?>

		<?php if ( $bth_popular ) : ?>
			<section class="band band--sand">
				<div class="container section">
					<h2 class="section-title section-title--md"><?php esc_html_e( 'Most booked at a glance', 'bth' ); ?></h2>
					<div class="table-wrap">
						<table class="table table--compare">
							<thead><tr><th scope="col"><?php esc_html_e( 'Hunt', 'bth' ); ?></th><th scope="col"><?php esc_html_e( 'Type', 'bth' ); ?></th><th scope="col"><?php esc_html_e( 'Length', 'bth' ); ?></th><th scope="col"><?php esc_html_e( 'Area', 'bth' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Price per person', 'bth' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $bth_popular as $bth_a ) : ?>
									<?php $bth_cat = bth_activity_category( $bth_a ); ?>
									<tr>
										<th scope="row"><a href="<?php echo esc_url( $bth_a['url'] ); ?>"><?php echo esc_html( $bth_a['title'] ); ?></a></th>
										<td><?php echo esc_html( $bth_cat ? $bth_cat['title'] : '—' ); ?></td>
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
						echo esc_html( sprintf( __( 'From = lowest price per person, for the biggest groups, %s. Each hunt page shows the price for every group size.', 'bth' ), bth_vat_words( true ) ) );
						?>
					</p>
				</div>
			</section>
		<?php endif; ?>

		<?php
		// The category pages of the list are the cards above already.
		$bth_members = array_values(
			array_filter(
				bth_hub_members( get_post() ),
				static function ( $page ) {
					return ! bth_is_category_page( $page );
				}
			)
		);
		?>
		<?php if ( $bth_members ) : ?>
			<section class="container section">
				<h2 class="section-title section-title--md"><?php esc_html_e( 'More about our treasure hunts', 'bth' ); ?></h2>
				<ul class="page-grid" role="list">
					<?php
					foreach ( $bth_members as $bth_member ) {
						bth_page_card( $bth_member );
					}
					?>
				</ul>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/occasions', null, array( 'location' => 'hunts_occasions' ) ); ?>

		<?php if ( '' !== trim( wp_strip_all_tags( $bth_content ) ) ) : ?>
			<section class="container section">
				<div class="prose prose--narrow"><?php echo bth_layout_tidy_html( $bth_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output, tidied. ?></div>
				<?php bth_editor_note( $bth_id ); ?>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Not sure which one?', 'bth' ),
				'text'     => __( 'Tell us your group size, date and goal. We suggest the best fit.', 'bth' ),
				'location' => 'hunts_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

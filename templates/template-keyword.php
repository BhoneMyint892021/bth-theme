<?php
/**
 * Template Name: Keyword page
 *
 * An old SEO page kept at its URL (converted from Elementor, see
 * inc/elementor-convert.php): green hero (breadcrumb Home / hub / page,
 * H1, lead), the page text in the styled prose, its questions (FAQ
 * accordion, with a FAQPage schema unless Rank Math prints one), "Book
 * this hunt" with one or two related activities (price table, versions,
 * Get a quote, WhatsApp), 3 other pages of the same hub, and the "Plan
 * your hunt" band.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_id      = get_the_ID();
	$bth_page    = get_post();
	$bth_hub     = bth_page_hub( $bth_id );
	$bth_content = str_replace( ']]>', ']]&gt;', (string) apply_filters( 'the_content', get_the_content() ) );
	$bth_excerpt = has_excerpt() ? wp_strip_all_tags( get_the_excerpt() ) : '';
	list( $bth_lead, $bth_content ) = bth_hero_lead( $bth_id, $bth_excerpt, $bth_content );
	$bth_acts   = bth_keyword_activities( $bth_page );
	$bth_kcat   = $bth_acts ? bth_activity_category( $bth_acts[0] ) : null;
	$bth_faq    = bth_faq_items( (string) get_post_meta( $bth_id, '_bth_faq', true ), $bth_kcat ? $bth_kcat['slug'] : '' );
	$bth_crumbs = array();
	if ( $bth_hub ) {
		$bth_crumbs[] = array( wp_strip_all_tags( get_the_title( $bth_hub['page'] ) ), get_permalink( $bth_hub['page'] ) );
	}
	$bth_crumbs[] = array( wp_strip_all_tags( get_the_title() ), '' );
	$bth_photo    = (int) get_post_thumbnail_id();
	?>
	<main id="main" class="site-main">
		<section class="hero hero--page">
			<div class="container hero__inner<?php echo $bth_photo ? ' hero__inner--split' : ' hero__inner--stack'; ?>">
				<div class="hero__text">
					<?php bth_breadcrumbs( $bth_crumbs, 'breadcrumbs--light' ); ?>
					<h1 class="hero__title hero__title--page"><?php the_title(); ?></h1>
					<?php if ( '' !== $bth_lead ) : ?>
						<p class="hero__lead"><?php echo esc_html( $bth_lead ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( $bth_photo ) : ?>
					<figure class="hero__photo">
						<?php
						echo wp_get_attachment_image(
							$bth_photo,
							'large',
							false,
							array(
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'sizes'         => '(min-width: 1240px) 560px, (min-width: 900px) 45vw, 92vw',
							)
						);
						?>
					</figure>
				<?php endif; ?>
			</div>
		</section>

		<section class="container act-body keyword-body">
			<div class="act-body__main">
				<article <?php post_class( 'prose' ); ?>>
					<?php
					echo bth_layout_tidy_html( $bth_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output, tidied.
					wp_link_pages();
					?>
				</article>
				<?php bth_editor_note( $bth_id ); ?>
				<?php if ( $bth_faq ) : ?>
					<?php bth_faq_section( $bth_faq ); ?>
					<?php
					if ( ! bth_rank_math_has_faq( $bth_id ) ) {
						bth_faq_schema( $bth_faq );
					}
					?>
				<?php endif; ?>
			</div>

			<?php if ( $bth_acts ) : ?>
				<aside class="book-col" aria-label="<?php esc_attr_e( 'Book this hunt', 'bth' ); ?>">
					<?php foreach ( $bth_acts as $bth_a ) : ?>
						<?php get_template_part( 'template-parts/book-box', null, array( 'activity' => $bth_a ) ); ?>
					<?php endforeach; ?>
				</aside>
			<?php endif; ?>
		</section>

		<?php
		$bth_more = array();
		if ( $bth_hub ) {
			foreach ( $bth_hub['members'] as $bth_member ) {
				// Other keyword pages (the hunt pages are in "Book this hunt").
				if ( (int) $bth_member->ID !== $bth_id && count( $bth_more ) < 3 && ! bth_is_category_page( $bth_member ) && ! bth_is_activity_page( $bth_member ) ) {
					$bth_more[] = $bth_member;
				}
			}
		}
		?>
		<?php if ( $bth_more ) : ?>
			<section class="band band--sand">
				<div class="container section">
					<div class="section-head">
						<h2 class="section-title section-title--md"><?php esc_html_e( 'More on this topic', 'bth' ); ?></h2>
						<a class="link-arrow" href="<?php echo esc_url( get_permalink( $bth_hub['page'] ) ); ?>">
							<?php
							/* translators: %s: hub name. */
							echo esc_html( sprintf( __( 'All of %s →', 'bth' ), wp_strip_all_tags( get_the_title( $bth_hub['page'] ) ) ) );
							?>
						</a>
					</div>
					<ul class="page-grid" role="list">
						<?php
						foreach ( $bth_more as $bth_member ) {
							bth_page_card( $bth_member );
						}
						?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Plan your hunt', 'bth' ),
				'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
				'location' => 'keyword_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

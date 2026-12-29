<?php
/**
 * Template Name: Hub page
 *
 * A hub of keyword pages (/by-event/, /corporate/, /locations/): green
 * hero (breadcrumb, H1, lead), the page's cleaned intro text, the cards of
 * its pages (Hub box list, else the old menu's sub-items, else its child
 * pages: inc/keyword-pages.php), and the "Plan your hunt" band.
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
	$bth_members = bth_hub_members( get_post() );
	$bth_faq     = bth_faq_items( (string) get_post_meta( $bth_id, '_bth_faq', true ) );
	?>
	<main id="main" class="site-main">
		<section class="hero hero--page">
			<div class="container hero__inner hero__inner--stack">
				<?php bth_breadcrumbs( array( array( wp_strip_all_tags( get_the_title() ), '' ) ), 'breadcrumbs--light' ); ?>
				<h1 class="hero__title hero__title--page"><?php the_title(); ?></h1>
				<?php if ( '' !== $bth_lead ) : ?>
					<p class="hero__lead"><?php echo esc_html( $bth_lead ); ?></p>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( '' !== trim( wp_strip_all_tags( $bth_content ) ) ) : ?>
			<section class="container section section--tight-bottom">
				<div class="prose prose--narrow"><?php echo bth_layout_tidy_html( $bth_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output, tidied. ?></div>
				<?php bth_editor_note( $bth_id ); ?>
			</section>
		<?php endif; ?>

		<?php if ( $bth_members ) : ?>
			<section class="container section">
				<ul class="page-grid" role="list">
					<?php
					foreach ( $bth_members as $bth_member ) {
						bth_page_card( $bth_member );
					}
					?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( $bth_faq ) : ?>
			<section class="container section section--narrow">
				<?php bth_faq_section( $bth_faq ); ?>
				<?php
				if ( ! bth_rank_math_has_faq( $bth_id ) ) {
					bth_faq_schema( $bth_faq );
				}
				?>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Plan your hunt', 'bth' ),
				'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
				'location' => 'hub_cta',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

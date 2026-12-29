<?php
/**
 * Standard page (page.php: old and other pages; single.php: blog posts):
 * green hero (breadcrumb, H1, lead, date on posts, featured image on the
 * right when set) → the cleaned page text in the styled prose (first
 * paragraph as lead, "Tip:" / "Note:" boxes, h2 / h3, lists, images) →
 * on posts, "More guides" → the "Plan your hunt" band.
 *
 * Lead: the excerpt, else the first real sentence of the text (taken out
 * of the text so it is not shown twice), else none.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

$bth_id     = get_the_ID();
$bth_post   = 'post' === get_post_type();
$bth_crumbs = array();
if ( $bth_post ) {
	$bth_blog = bth_blog_page_id();
	if ( $bth_blog ) {
		$bth_crumbs[] = array( get_the_title( $bth_blog ), get_permalink( $bth_blog ) );
	}
} else {
	foreach ( array_reverse( get_post_ancestors( $bth_id ) ) as $bth_parent ) {
		$bth_crumbs[] = array( get_the_title( $bth_parent ), get_permalink( $bth_parent ) );
	}
}
$bth_crumbs[] = array( get_the_title(), '' );

// Cleaned text (inc/content-cleaner.php), then the hero lead.
$bth_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
$bth_excerpt = has_excerpt() ? wp_strip_all_tags( get_the_excerpt() ) : '';
list( $bth_lead, $bth_content ) = bth_hero_lead( $bth_id, $bth_excerpt, $bth_content );
$bth_photo = (int) get_post_thumbnail_id();
?>
<section class="hero hero--page">
	<div class="container hero__inner<?php echo $bth_photo ? ' hero__inner--split' : ' hero__inner--stack'; ?>">
		<div class="hero__text">
			<?php bth_breadcrumbs( $bth_crumbs, 'breadcrumbs--light' ); ?>
			<?php if ( $bth_post ) : ?>
				<?php $bth_cat = bth_post_category( $bth_id ); ?>
				<p class="hero__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $bth_cat ? $bth_cat->name : '', bth_post_meta_line( $bth_id ) ) ) ) ); ?></p>
			<?php endif; ?>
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

<?php if ( '' !== trim( wp_strip_all_tags( $bth_content ) ) || preg_match( '/<(?:img|iframe|video|table)\b/i', $bth_content ) ) : // No empty section when all the text is the lead. ?>
	<section class="container section">
		<article <?php post_class( 'prose prose--narrow' ); ?>>
			<?php
			echo bth_layout_tidy_html( $bth_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output, tidied.
			wp_link_pages();
			?>
		</article>
		<?php bth_editor_note( $bth_id ); ?>
	</section>
<?php endif; ?>

<?php
if ( $bth_post ) {
	get_template_part( 'template-parts/more-guides' );
}
get_template_part(
	'template-parts/cta-band',
	null,
	array(
		'title'    => __( 'Plan your hunt', 'bth' ),
		'text'     => __( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ),
		'location' => $bth_post ? 'blog_cta' : 'page_cta',
	)
);

<?php
/**
 * Template Name: About page
 *
 * About us, top to bottom: green hero (breadcrumb, H1, lead) with a wide
 * event photo on the right; "Our story" (About box text) with a photo;
 * "Our family of brands" (Team Building BKK, the parent, then the sister
 * brands: Customize → BTH family);
 * "What we do" (the text of the old top sections as the lead, 760px; the
 * old values — icon boxes and top headings — as one row of equal tiles:
 * our own line icon, 48px, + title; the old long text's sub-sections as 2
 * equal cards);
 * "Our team" (the About box team list: 4 / 2 / 2 per row, square photos,
 * alt = full name); "How we work" (4 cards with "Read more →" to their
 * pages); "Trusted by" logos; the Google reviews strip; "What clients
 * say" (Customize → BTH reviews); the CTA band.
 *
 * Every word of the page text is kept, only re-arranged
 * (bth_about_layout(), inc/about.php). No empty section is ever shown.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_post   = get_post();
	$bth_id     = get_the_ID();
	$bth_layout = bth_about_layout( $bth_post );
	$bth_photos = bth_about_photos( $bth_post );
	$bth_story  = bth_about_text( $bth_id, '_bth_about_story' );
	$bth_team   = array_filter(
		bth_about_team_list( $bth_post ),
		static function ( $row ) {
			return $row['show'] && '' !== trim( $row['name'] ); // A row without a name waits for one (admin "check").
		}
	);
	$bth_pages  = array();
	foreach ( bth_label_pages( bth_nav_lists()['approach'] ) as $bth_item ) {
		$bth_pages[ sanitize_title( $bth_item['label'] ) ] = $bth_item['page'];
	}
	$bth_pillars = array_filter(
		array(
			array( __( 'Gamification expertise', 'bth' ), __( 'Challenges designed like games, with points, bonuses and a clear winner.', 'bth' ), $bth_pages['gamification-expertise'] ?? null ),
			array( __( 'Lean management', 'bth' ), __( 'Simple planning, fast quotes and a clear run sheet for every event.', 'bth' ), $bth_pages['lean-management'] ?? null ),
			array( __( 'Why we stand out', 'bth' ), bth_about_text( $bth_id, '_bth_about_standout' ), $bth_pages['why-we-stand-out'] ?? null ),
			array( __( 'Sustainability', 'bth' ), bth_about_text( $bth_id, '_bth_about_sustain' ), $bth_pages['sustainability'] ?? null ),
		),
		static function ( $pillar ) {
			return '' !== bth_text( $pillar[1] );
		}
	);
	$bth_blocks = static function ( $blocks ) {
		return wp_kses_post( implode( '', array_map( 'bth_layout_block_html', $blocks ) ) );
	};
	// "What we do": the values' text is the section lead; the values are tiles.
	$bth_lead = '';
	foreach ( $bth_layout['cards'] as $bth_card ) {
		$bth_lead .= $bth_blocks( $bth_card['blocks'] );
	}
	$bth_value_icon = static function ( $title, $n ) {
		$rules = array(
			'/expert|knowledge|skill/i'          => 'award',
			'/collaborat|team|together/i'        => 'users',
			'/adventure|creativ|explor|fun/i'    => 'compass',
			'/excellen|quality|experience/i'     => 'star',
			'/client|customer|care|centric/i'    => 'heart',
			'/idea|innovat/i'                    => 'bulb',
		);
		foreach ( $rules as $re => $icon ) {
			if ( preg_match( $re, wp_strip_all_tags( $title ) ) ) {
				return $icon;
			}
		}
		return array( 'award', 'users', 'compass', 'star', 'heart' )[ $n % 5 ];
	};
	?>
	<main id="main" class="site-main">
		<section class="hero hero--page">
			<div class="container hero__inner<?php echo $bth_photos['hero'] ? ' hero__inner--split' : ' hero__inner--stack'; ?>">
				<div class="hero__text">
					<?php bth_breadcrumbs( array( array( wp_strip_all_tags( get_the_title() ), '' ) ), 'breadcrumbs--light' ); ?>
					<h1 class="hero__title hero__title--page"><?php esc_html_e( 'We turn team outings into adventures', 'bth' ); ?></h1>
					<p class="hero__lead"><?php esc_html_e( 'We mix treasure hunts with Bangkok’s streets and hidden spots to build teamwork and creativity. Every program can be customised for your company or group.', 'bth' ); ?></p>
				</div>
				<?php if ( $bth_photos['hero'] ) : ?>
					<figure class="hero__photo hero__photo--wide"><?php echo bth_layout_img( $bth_photos['hero'], '(min-width: 1240px) 600px, (min-width: 900px) 48vw, 92vw', true, '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped. ?></figure>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( '' !== $bth_story ) : ?>
			<section class="container section" aria-labelledby="story-title">
				<div class="split<?php echo $bth_photos['story'] ? '' : ' split--single'; ?>">
					<div class="split__text prose">
						<h2 id="story-title"><?php esc_html_e( 'Our story', 'bth' ); ?></h2>
						<p><?php echo esc_html( $bth_story ); ?></p>
					</div>
					<?php if ( $bth_photos['story'] ) : ?>
						<figure class="split__photo"><?php echo bth_layout_img( $bth_photos['story'], '(min-width: 900px) 560px, 92vw', false, '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped. ?></figure>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php $bth_family = bth_family(); ?>
		<?php if ( $bth_family ) : ?>
			<section class="container section section--tight-top" aria-labelledby="family-title">
				<h2 class="section-title section-title--md" id="family-title"><?php esc_html_e( 'Our family of brands', 'bth' ); ?></h2>
				<ul class="family-grid" role="list">
					<?php foreach ( $bth_family as $bth_key => $bth_brand ) : ?>
						<li class="family-card<?php echo 'tb' === $bth_key ? ' family-card--parent' : ''; ?>">
							<?php if ( 'tb' === $bth_key ) : ?>
								<span class="family-card__tag"><?php esc_html_e( 'Parent company', 'bth' ); ?></span>
							<?php endif; ?>
							<?php if ( $bth_brand['logo'] && wp_attachment_is_image( $bth_brand['logo'] ) ) : ?>
								<span class="family-card__logo"><?php echo bth_family_logo( $bth_brand, 64 ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped. ?></span>
							<?php endif; ?>
							<h3 class="family-card__name"><?php echo esc_html( $bth_brand['name'] ); ?></h3>
							<?php if ( '' !== $bth_brand['line'] ) : ?>
								<p class="family-card__line"><?php echo esc_html( $bth_brand['line'] ); ?></p>
							<?php endif; ?>
							<a class="link-arrow family-card__link" href="<?php echo esc_url( $bth_brand['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visit website', 'bth' ); ?>&nbsp;→<span class="screen-reader-text"> <?php echo esc_html( $bth_brand['name'] ); ?></span></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( $bth_layout['cards'] || $bth_layout['details'] ) : ?>
			<section class="band band--sand" aria-labelledby="what-title">
				<div class="container section">
					<h2 class="section-title" id="what-title"><?php esc_html_e( 'What we do', 'bth' ); ?></h2>
					<?php if ( ! bth_layout_is_empty( $bth_lead ) ) : ?>
						<div class="what-lead prose"><?php echo $bth_lead; // phpcs:ignore WordPress.Security.EscapeOutput -- kses above. ?></div>
					<?php endif; ?>
					<?php if ( $bth_layout['cards'] ) : ?>
						<ul class="value-row value-row--<?php echo esc_attr( (string) min( 5, count( $bth_layout['cards'] ) ) ); ?>" role="list">
							<?php foreach ( $bth_layout['cards'] as $bth_n => $bth_card ) : ?>
								<li class="value-tile">
									<span class="value-tile__icon" aria-hidden="true"><?php echo bth_icon( $bth_value_icon( $bth_card['title'], $bth_n ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									<h3 class="value-tile__title"><?php echo wp_kses_post( $bth_card['title'] ); ?></h3>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( $bth_layout['details'] ) : ?>
						<ul class="detail-grid" role="list">
							<?php foreach ( $bth_layout['details'] as $bth_detail ) : ?>
								<li class="detail-card">
									<h3 class="detail-card__title"><?php echo wp_kses_post( $bth_detail['title'] ); ?></h3>
									<div class="detail-card__text"><?php echo $bth_blocks( $bth_detail['blocks'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- kses above. ?></div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $bth_layout['prose'] ) : ?>
			<?php bth_layout_prose( array( array( 'heading' => null, 'blocks' => $bth_layout['prose'] ) ) ); ?>
		<?php endif; ?>

		<?php if ( $bth_team ) : ?>
			<section class="container section" aria-labelledby="team-title">
				<h2 class="section-title" id="team-title"><?php esc_html_e( 'Our team', 'bth' ); ?></h2>
				<ul class="team-grid" role="list">
					<?php foreach ( $bth_team as $bth_member ) : ?>
						<li class="team-card">
							<?php if ( '' !== $bth_member['photo'] ) : ?>
								<?php
								// A photo given by its address: shown in its 200px square box.
								$bth_img = is_numeric( $bth_member['photo'] ) ? $bth_member['photo'] : array(
									'src'    => $bth_member['photo'],
									'id'     => 0,
									'alt'    => '',
									'width'  => 200,
									'height' => 200,
								);
								?>
								<span class="team-card__photo"><?php echo bth_layout_img( $bth_img, '200px', false, $bth_member['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped. ?></span>
							<?php endif; ?>
							<h3 class="team-card__name"><?php echo esc_html( $bth_member['name'] ); ?></h3>
							<?php if ( '' !== $bth_member['role'] ) : ?>
								<p class="team-card__role"><?php echo esc_html( $bth_member['role'] ); ?></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( $bth_pillars ) : ?>
			<section class="band band--sand">
				<div class="container section">
					<h2 class="section-title"><?php esc_html_e( 'How we work', 'bth' ); ?></h2>
					<ul class="pillar-grid" role="list">
						<?php foreach ( $bth_pillars as $bth_pillar ) : ?>
							<li class="pillar">
								<span class="pillar__title"><?php echo esc_html( $bth_pillar[0] ); ?></span>
								<span class="pillar__text"><?php echo esc_html( $bth_pillar[1] ); ?></span>
								<?php if ( $bth_pillar[2] ) : ?>
									<a class="link-arrow pillar__more" href="<?php echo esc_url( get_permalink( $bth_pillar[2] ) ); ?>"><?php esc_html_e( 'Read more →', 'bth' ); ?><span class="screen-reader-text"> <?php echo esc_html( $bth_pillar[0] ); ?></span></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<?php bth_client_logos_row( 20, 'about' ); ?>
		<?php get_template_part( 'template-parts/reviews-strip' ); ?>
		<?php bth_review_cards_section(); ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title'    => __( 'Ready to plan your hunt?', 'bth' ),
				'text'     => '',
				'location' => 'about_cta',
				'whatsapp' => false,
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();

<?php
/**
 * Homepage (approved design Main.dc.html): hero with tagline, two buttons,
 * three stats and the click-to-play video; reviews strip; "Trusted by"
 * (the client logos, assets/img/clients); the category
 * cards; "Most booked" (6 activities, Customize → BTH homepage); "Perfect
 * for" (10 occasion cards), "Where we play" (the location pages), "More
 * ideas for your hunt" (20 hunt-type pages: inc/navigation.php); "Bigger
 * group, lower price" (an activity's price ladder); How it works; Why
 * teams choose us; "What clients say" (Customize → BTH reviews); the
 * enquiry band.
 *
 * Prices are read from the Activity boxes. The page's own text is not
 * shown.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bth_cats    = bth_all_categories();
$bth_popular = bth_popular_activities();
$bth_lowest  = bth_lowest_price();
$bth_video   = bth_video_id();
$bth_mp4     = esc_url_raw( bth_contact( 'bth_hero_mp4' ) ); // Customize → BTH homepage → Hero loop video.
$bth_ladder  = null;
$bth_pick    = absint( get_theme_mod( 'bth_ladder', 0 ) );
$bth_ladder  = $bth_pick && 'publish' === get_post_status( $bth_pick ) ? bth_get_activity( $bth_pick ) : null;
$bth_ladder  = $bth_ladder ? $bth_ladder : bth_activity_by_slug( 'ultimate-trail' );
$bth_tiers   = $bth_ladder && ! $bth_ladder['pending'] && $bth_ladder['versions'] ? array_filter(
	$bth_ladder['versions'][0]['tiers'],
	static function ( $tier ) {
		return $tier['price'] > 0;
	}
) : array();
$bth_words   = array( 2 => __( 'Two', 'bth' ), 3 => __( 'Three', 'bth' ), 4 => __( 'Four', 'bth' ), 5 => __( 'Five', 'bth' ), 6 => __( 'Six', 'bth' ), 7 => __( 'Seven', 'bth' ), 8 => __( 'Eight', 'bth' ), 9 => __( 'Nine', 'bth' ) );
?>
<main id="main" class="site-main">
	<section class="hero hero--home">
		<div class="container hero__inner hero__inner--home">
			<div class="hero__text">
				<p class="pill pill--light hero__pill"><?php esc_html_e( 'Amazing Race · Scavenger Hunt · Detective Hunt', 'bth' ); ?></p>
				<h1 class="hero__title"><?php esc_html_e( 'Build collaboration through adventure', 'bth' ); ?></h1>
				<p class="hero__lead"><?php esc_html_e( 'Team challenges through Bangkok’s markets, canals, temples and night streets. From a 1-hour hunt to a full-day race, for 5 to 500+ people.', 'bth' ); ?></p>
				<div class="btn-row">
					<?php bth_whatsapp_link( 'home_hero', 'btn btn--gold btn--lg' ); ?>
					<a class="btn btn--outline-light btn--lg" href="#hunts"><?php esc_html_e( 'See all hunts', 'bth' ); ?></a>
				</div>
				<dl class="stats">
					<?php if ( $bth_lowest ) : ?>
						<div class="stat">
							<dt class="stat__value">
								<?php
								/* translators: %s: price. */
								echo esc_html( sprintf( __( 'from %s', 'bth' ), bth_price( $bth_lowest ) ) );
								?>
							</dt>
							<dd class="stat__label"><?php echo esc_html( __( 'per person', 'bth' ) . bth_vat_suffix( true ) ); ?></dd>
						</div>
					<?php endif; ?>
					<div class="stat"><dt class="stat__value"><?php esc_html_e( '1 h – full day', 'bth' ); ?></dt><dd class="stat__label"><?php esc_html_e( 'pick your length', 'bth' ); ?></dd></div>
					<div class="stat"><dt class="stat__value"><?php esc_html_e( '5 – 500+', 'bth' ); ?></dt><dd class="stat__label"><?php esc_html_e( 'people per event', 'bth' ); ?></dd></div>
				</dl>
			</div>
			<?php if ( '' !== $bth_mp4 ) : ?>
				<div class="hero__media">
					<?php
					// A plain HTML5 video, no YouTube parts (client, Nov 2026).
					$bth_hero_poster = absint( bth_contact( 'bth_hero_mp4_poster' ) );
					get_template_part(
						'template-parts/hero-video',
						null,
						array(
							'src'    => $bth_mp4,
							'poster' => $bth_hero_poster ? $bth_hero_poster : absint( bth_contact( 'bth_video_poster' ) ),
							'title'  => __( 'Teams on a Bangkok treasure hunt', 'bth' ),
						)
					);
					?>
				</div>
			<?php elseif ( '' !== $bth_video ) : ?>
				<div class="hero__media">
					<?php
					get_template_part(
						'template-parts/video',
						null,
						array(
							'id'     => $bth_video,
							'title'  => __( 'Teams on a Bangkok treasure hunt', 'bth' ),
							'poster' => absint( bth_contact( 'bth_video_poster' ) ),
							'label'  => __( 'Watch our teams in action', 'bth' ),
							'eager'  => true,
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/reviews-strip' ); ?>

	<?php bth_client_logos_row( 9, 'home' ); ?>

	<?php if ( $bth_cats ) : ?>
		<section class="container section" id="hunts">
			<h2 class="section-title"><?php esc_html_e( 'Choose your hunt', 'bth' ); ?></h2>
			<p class="section-lead">
				<?php
				$bth_n = count( $bth_cats );
				/* translators: %s: number in words ("Five"). */
				echo esc_html( isset( $bth_words[ $bth_n ] ) ? sprintf( __( '%s ways to explore Bangkok as a team.', 'bth' ), $bth_words[ $bth_n ] ) : __( 'Ways to explore Bangkok as a team.', 'bth' ) );
				?>
			</p>
			<?php get_template_part( 'template-parts/category-cards', null, array( 'categories' => $bth_cats ) ); ?>
		</section>
	<?php endif; ?>

	<?php if ( $bth_popular ) : ?>
		<section class="container section section--tight-top">
			<div class="section-head">
				<h2 class="section-title"><?php esc_html_e( 'Most booked', 'bth' ); ?></h2>
				<?php if ( $bth_cats ) : ?>
					<a class="link-arrow" href="#hunts"><?php esc_html_e( 'All hunts and prices →', 'bth' ); ?></a>
				<?php endif; ?>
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
	// Approved design menu-v3.html, sections A, B, D: where the occasion,
	// location and hunt-type pages are linked.
	$bth_lists = bth_home_lists();
	$bth_hubs  = bth_hubs();
	?>
	<?php if ( $bth_lists['occasions'] ) : ?>
		<section class="container section section--tight-top" aria-labelledby="occasions-title">
			<h2 class="section-title" id="occasions-title"><?php esc_html_e( 'Perfect for', 'bth' ); ?></h2>
			<p class="section-lead"><?php esc_html_e( 'Pick your occasion. Every hunt can be adapted.', 'bth' ); ?></p>
			<ul class="occ-grid" role="list">
				<?php foreach ( $bth_lists['occasions'] as $bth_occ ) : ?>
					<?php $bth_photo = (int) get_post_thumbnail_id( $bth_occ['page'] ); ?>
					<li>
						<a class="occ-card" href="<?php echo esc_url( get_permalink( $bth_occ['page'] ) ); ?>">
							<?php if ( $bth_photo ) : ?>
								<?php bth_card_photo( $bth_photo, '(min-width: 1240px) 230px, (min-width: 600px) 30vw, 46vw', 'occ-card__media' ); ?>
							<?php endif; ?>
							<span class="occ-card__title"><?php echo esc_html( $bth_occ['label'] ); ?></span>
							<span class="occ-card__text"><?php echo esc_html( $bth_occ['line'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( isset( $bth_hubs['by-event'] ) ) : ?>
				<p class="section-more"><a class="link-arrow" href="<?php echo esc_url( get_permalink( $bth_hubs['by-event']['page'] ) ); ?>"><?php esc_html_e( 'All occasions →', 'bth' ); ?></a></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( $bth_lists['locations'] ) : ?>
		<section class="band band--sand" aria-labelledby="where-title">
			<div class="container section">
				<h2 class="section-title" id="where-title"><?php esc_html_e( 'Where we play', 'bth' ); ?></h2>
				<p class="section-lead">
					<?php
					$bth_n = count( $bth_lists['locations'] );
					/* translators: %s: number in words ("Nine"). */
					echo esc_html( isset( $bth_words[ $bth_n ] ) ? sprintf( __( '%s areas of Bangkok, or we start from your hotel or office.', 'bth' ), $bth_words[ $bth_n ] ) : __( 'Areas of Bangkok, or we start from your hotel or office.', 'bth' ) );
					?>
				</p>
				<ul class="link-pills" role="list">
					<?php foreach ( $bth_lists['locations'] as $bth_item ) : ?>
						<li><a class="link-pill" href="<?php echo esc_url( get_permalink( $bth_item['page'] ) ); ?>"><?php echo esc_html( $bth_item['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $bth_lists['ideas'] ) : ?>
		<section class="container section" aria-labelledby="ideas-title">
			<h2 class="section-title" id="ideas-title"><?php esc_html_e( 'More ideas for your hunt', 'bth' ); ?></h2>
			<p class="section-lead">
				<?php
				// The number of pills shown (never the hub's total).
				/* translators: %d: number of hunt ideas shown. */
				echo esc_html( sprintf( _n( '%d more way to play. Each idea links to the matching hunt and price.', '%d more ways to play. Each idea links to the matching hunt and price.', count( $bth_lists['ideas'] ), 'bth' ), count( $bth_lists['ideas'] ) ) );
				?>
			</p>
			<ul class="link-pills" role="list">
				<?php foreach ( $bth_lists['ideas'] as $bth_item ) : ?>
					<li><a class="link-pill" href="<?php echo esc_url( get_permalink( $bth_item['page'] ) ); ?>"><?php echo esc_html( $bth_item['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( isset( $bth_hubs['treasure-hunts'] ) ) : ?>
				<p class="section-more"><a class="link-arrow" href="<?php echo esc_url( get_permalink( $bth_hubs['treasure-hunts']['page'] ) ); ?>"><?php esc_html_e( 'See all treasure hunt types →', 'bth' ); ?></a></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( $bth_tiers ) : ?>
		<section class="band band--sand">
			<div class="container section ladder">
				<div class="ladder__text">
					<h2 class="section-title section-title--md"><?php esc_html_e( 'Bigger group, lower price', 'bth' ); ?></h2>
					<p>
						<?php
						/* translators: %s: activity name (link). */
						printf( esc_html__( 'Every hunt page shows the full price by group size. Example: the %s.', 'bth' ), '<a href="' . esc_url( $bth_ladder['url'] ) . '">' . esc_html( $bth_ladder['title'] ) . '</a>' );
						?>
					</p>
					<?php bth_quote_link( 'home_ladder', 'link-arrow', __( 'Get an exact quote →', 'bth' ) ); ?>
				</div>
				<div class="ladder__table">
					<div class="table-wrap">
						<table class="table">
							<thead><tr><th scope="col"><?php esc_html_e( 'Group size', 'bth' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Price per person', 'bth' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $bth_tiers as $bth_tier ) : ?>
									<tr><td><?php echo esc_html( bth_group_label( $bth_tier['group'] ) ); ?></td><td class="num"><?php echo esc_html( bth_price( $bth_tier['price'] ) ); ?></td></tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="small-note">
						<?php
						/* translators: %s: "excluding 7% VAT". */
						echo esc_html( sprintf( __( 'Prices per person in Thai baht, %s.', 'bth' ), bth_vat_words() ) );
						?>
					</p>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="container section" id="how">
		<h2 class="section-title"><?php esc_html_e( 'How it works', 'bth' ); ?></h2>
		<ol class="steps" role="list">
			<?php
			$bth_steps = array(
				array( __( 'Pick a hunt', 'bth' ), __( 'Choose by length, area and budget. Not sure? Tell us your goal.', 'bth' ) ),
				array( __( 'Get a quote', 'bth' ), __( 'Send your date and group size. We reply with options and a price.', 'bth' ) ),
				array( __( 'Play', 'bth' ), __( 'We meet you at your hotel or office, brief the teams and run the game.', 'bth' ) ),
			);
			foreach ( $bth_steps as $bth_i => $bth_step ) :
				?>
				<li class="step">
					<span class="step__n" aria-hidden="true"><?php echo esc_html( (string) ( $bth_i + 1 ) ); ?></span>
					<span class="step__title"><?php echo esc_html( $bth_step[0] ); ?></span>
					<span class="step__text"><?php echo esc_html( $bth_step[1] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>

	<?php
	$bth_why = array_filter(
		array(
			array( __( 'Expertly designed adventures', 'bth' ), __( 'Routes and challenges built and tested by our game team.', 'bth' ) ),
			array( __( 'Build real collaboration', 'bth' ), __( 'Every challenge needs the whole team to win.', 'bth' ) ),
			array( __( 'Explore Bangkok like never before', 'bth' ), __( 'Markets, canals and hidden streets most visitors never see.', 'bth' ) ),
			array( __( 'Customized for every team', 'bth' ), __( 'Mix hunts, add CSR, change the route or the length.', 'bth' ) ),
			array( __( 'Unforgettable memories', 'bth' ), __( 'A day out your team will still talk about months later.', 'bth' ) ),
		),
		static function ( $item ) {
			return '' !== trim( $item[0] ) && '' !== trim( $item[1] );
		}
	);
	?>
	<?php if ( $bth_why ) : // Never an empty dark band. ?>
		<section class="band band--dark">
			<div class="container section">
				<h2 class="section-title"><?php esc_html_e( 'Why teams choose us', 'bth' ); ?></h2>
				<ul class="why-grid" role="list">
					<?php foreach ( $bth_why as $bth_item ) : ?>
						<li class="why-item">
							<span class="why-item__title"><?php echo esc_html( $bth_item[0] ); ?></span>
							<span class="why-item__text"><?php echo esc_html( $bth_item[1] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php bth_review_cards_section( '', 3 ); ?>

	<section class="container section plan" id="plan">
		<div class="plan__text">
			<h2 class="section-title"><?php esc_html_e( 'Plan your hunt', 'bth' ); ?></h2>
			<p><?php esc_html_e( 'Tell us your date and group size. We reply with options and a quote.', 'bth' ); ?></p>
		</div>
		<div class="btn-row">
			<?php bth_quote_link( 'home_cta', 'btn btn--gold btn--lg' ); ?>
			<?php bth_whatsapp_link( 'home_cta', 'btn btn--green btn--lg' ); ?>
		</div>
	</section>
</main>
<?php
get_footer();

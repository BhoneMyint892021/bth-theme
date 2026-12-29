<?php
/**
 * Template Name: Activity page
 *
 * One hunt (approved design Activity.dc.html): breadcrumb, title, tagline,
 * chips (length, area, group); then two columns from 1100px.
 * Left (2/3): the gallery (the teaser video, click to play, following the
 * version buttons: inc/teasers.php; then the photos); version buttons
 * (switch the text, length and prices without a reload; #version=compact
 * in the URL opens that version); price by group size (excluding VAT,
 * bth_vat_words()); the content of the TB templates (About this
 * experience, Highlights, What's included, Why / Who, Schedule:
 * inc/activity-content.php; "What you'll do" where there is no About text); Good to know;
 * Meeting point; the page's own text when it
 * has some; "Explore more" (Where: location pages, Popular for: occasion
 * pages, Read more: keyword pages, side by side; from the Activity box,
 * prefilled: inc/navigation.php); questions.
 * Right (1/3): only the booking card, sticky, top-aligned with the video
 * (the selected version's price for the smallest group, "down to" its
 * lowest tier; Get a quote, WhatsApp); it stops at the end of the columns.
 * Under 1100px: one column, a price bar under the video, the booking card
 * after the questions, and a slim bar at the bottom (price, Get a quote,
 * WhatsApp; hidden while the price bar, the card or the footer shows).
 * Then "You may also like".
 *
 * Everything comes from the Activity box (inc/activity-box.php). Pending
 * activities (no prices yet) show "Ask for a quote" instead of prices.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bth_a = bth_get_activity( get_the_ID() );
	if ( ! $bth_a ) {
		continue;
	}
	$bth_cat      = bth_activity_category( $bth_a );
	$bth_versions = $bth_a['versions'];
	$bth_many     = count( $bth_versions ) > 1;
	$bth_pending  = $bth_a['pending'];
	$bth_area     = bth_text( $bth_a['area'] );
	$bth_group    = bth_text( $bth_a['group'] );
	$bth_know     = bth_text_lines( $bth_a['know'] );
	$bth_meeting  = bth_text( $bth_a['meeting'] );
	$bth_tagline  = bth_text( $bth_a['tagline'] );
	$bth_content  = trim( (string) apply_filters( 'the_content', get_the_content() ) );
	$bth_crumbs   = $bth_cat ? array( array( $bth_cat['title'], $bth_cat['url'] ) ) : array();
	$bth_crumbs[] = array( $bth_a['title'], '' );
	/* translators: %s: activity name. */
	$bth_wa_text = sprintf( __( 'Hi! I would like to know more about the %s.', 'bth' ), $bth_a['title'] );
	$bth_first   = $bth_versions ? $bth_versions[0] : null;
	$bth_teasers = bth_activity_teasers( $bth_a );
	$bth_video   = $bth_teasers['first'];
	// An MP4 teaser (not YouTube) uses the first photo (featured image) as its poster.
	$bth_poster = $bth_a['photos'] ? (int) $bth_a['photos'][0] : 0;
	// Per version key: its video and poster (main.js swaps the slot; null = no video for that version).
	$bth_switch = array();
	foreach ( $bth_teasers['versions'] as $bth_key => $bth_id ) {
		$bth_switch[ $bth_key ] = '' !== $bth_id ? array( 'id' => bth_teaser_is_file( $bth_id ) ? bth_teaser_file_url( $bth_id ) : $bth_id ) + bth_teaser_poster( $bth_id, $bth_poster ) : null;
	}
	$bth_photos = array_slice( $bth_a['photos'], 0, '' !== $bth_teasers['any'] ? 4 : 6 );
	$bth_class  = 'act-gallery' . ( '' !== $bth_video ? ' act-gallery--video' : '' );
	// Price shown per version: the smallest group's price (big), and "down to" the lowest tier when lower.
	$bth_show_price = ! $bth_pending && $bth_a['first'];
	$bth_prices     = array();
	foreach ( $bth_versions as $bth_v ) {
		$bth_prices[ $bth_v['key'] ] = $bth_show_price && $bth_v['first'] > 0 ? $bth_v : null;
	}
	if ( ! $bth_versions ) {
		$bth_prices[''] = null; // No version: "On request".
	}
	$bth_active = $bth_first ? $bth_first['key'] : '';
	?>
	<main id="main" class="site-main" data-activity="<?php echo esc_attr( $bth_a['title'] ); ?>"<?php echo $bth_first ? ' data-version="' . esc_attr( $bth_first['label'] ) . '"' : ''; ?>>
		<section class="container act-head">
			<?php bth_breadcrumbs( $bth_crumbs ); ?>
			<h1 class="act-head__title"><?php echo esc_html( $bth_a['title'] ); ?></h1>
			<?php if ( '' !== $bth_tagline ) : ?>
				<p class="act-head__lead"><?php echo esc_html( $bth_tagline ); ?></p>
			<?php endif; ?>
			<ul class="pills" role="list">
				<?php foreach ( $bth_versions as $bth_i => $bth_v ) : ?>
					<?php if ( '' !== bth_text( $bth_v['duration'] ) ) : ?>
						<li class="pill<?php echo 0 === $bth_i ? ' is-active' : ''; ?>" data-version-show="<?php echo esc_attr( $bth_v['key'] ); ?>"><?php echo bth_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $bth_v['duration'] ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( ! $bth_versions && '' !== bth_text( $bth_a['length'] ) ) : // No version (GPS Hunt): the length of the Activity box. ?>
					<li class="pill"><?php echo bth_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $bth_a['length'] ); ?></li>
				<?php endif; ?>
				<?php if ( '' !== $bth_area ) : ?>
					<li class="pill"><?php echo bth_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $bth_area ); ?></li>
				<?php endif; ?>
				<?php if ( '' !== $bth_group ) : ?>
					<li class="pill"><?php echo bth_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $bth_group ); ?></li>
				<?php endif; ?>
			</ul>
		</section>

		<?php // Two columns from 1100px: the gallery and the page (2/3), the booking card (1/3, sticky) beside the video. ?>
		<section class="container act-body">
			<div class="act-body__main">
				<?php if ( '' !== $bth_teasers['any'] || $bth_photos ) : ?>
					<div class="<?php echo esc_attr( $bth_class ); ?>" role="group" aria-label="<?php esc_attr_e( 'Photos and video', 'bth' ); ?>">
						<?php if ( '' !== $bth_teasers['any'] ) : ?>
							<?php // Fixed 16:9 slot (no layout shift); hidden while the version shown has no video. ?>
							<div class="act-gallery__item act-gallery__video"<?php echo count( array_filter( $bth_switch ) ) ? ' data-teasers="' . esc_attr( (string) wp_json_encode( $bth_switch ) ) . '"' : ''; ?><?php echo '' === $bth_video ? ' hidden' : ''; ?>>
								<?php
								get_template_part(
									'template-parts/video',
									null,
									array(
										'id'    => '' !== $bth_video ? $bth_video : $bth_teasers['any'],
										/* translators: %s: activity name. */
										'title' => sprintf( __( '%s – teaser', 'bth' ), $bth_a['title'] ),
										'label' => __( 'Watch the teaser', 'bth' ),
										'eager' => '' !== $bth_video, // First screen.
										'sizes' => '(min-width: 1240px) 780px, (min-width: 1100px) 62vw, 92vw',
										'track' => true,
										'file_poster' => $bth_poster, // Poster of an MP4 teaser.
									)
								);
								?>
							</div>
						<?php endif; ?>
						<?php foreach ( $bth_photos as $bth_n => $bth_photo ) : ?>
							<figure class="act-gallery__item">
								<?php
								echo wp_get_attachment_image(
									$bth_photo,
									'large',
									false,
									array(
										'sizes'         => '' !== $bth_teasers['any'] ? '(min-width: 1240px) 190px, (min-width: 600px) 23vw, 46vw' : '(min-width: 1240px) 380px, (min-width: 600px) 46vw, 92vw',
										'loading'       => 0 === $bth_n && '' === $bth_video ? 'eager' : 'lazy',
										'fetchpriority' => 0 === $bth_n && '' === $bth_video ? 'high' : 'auto',
									)
								);
								?>
							</figure>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php // Phones and tablets: the price and "Get a quote" right under the video (the full card is at the end). ?>
				<div class="price-bar" data-price-bar>
					<?php bth_activity_price_line( $bth_prices, $bth_active, 'bar' ); ?>
					<?php
					bth_quote_link(
						'price_bar',
						'btn btn--gold',
						'',
						array(
							'hunt'    => $bth_a['slug'],
							'version' => $bth_first ? $bth_first['label'] : '',
						)
					);
					?>
				</div>
				<?php if ( $bth_many ) : ?>
					<div class="act-block">
						<h2 class="section-title section-title--sm"><?php esc_html_e( 'Choose your version', 'bth' ); ?></h2>
						<div class="versions js-only" role="group" aria-label="<?php esc_attr_e( 'Versions', 'bth' ); ?>">
							<?php foreach ( $bth_versions as $bth_i => $bth_v ) : ?>
								<button type="button" class="version-btn" aria-pressed="<?php echo 0 === $bth_i ? 'true' : 'false'; ?>" data-version-btn="<?php echo esc_attr( $bth_v['key'] ); ?>" data-version-label="<?php echo esc_attr( $bth_v['label'] ); ?>">
									<span class="version-btn__label"><?php echo esc_html( $bth_v['label'] ); ?></span>
									<?php if ( '' !== bth_text( $bth_v['duration'] ) ) : ?>
										<span class="version-btn__dur"><?php echo esc_html( $bth_v['duration'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! $bth_pending && $bth_v['first'] > 0 ) : ?>
										<span class="version-btn__price">
											<?php
											/* translators: %s: price. */
											echo esc_html( sprintf( __( '%s / person', 'bth' ), bth_price( $bth_v['first'] ) ) . bth_vat_suffix( true ) );
											?>
										</span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php // Price by group size first (Ben, Part 11), then the content: inc/activity-content.php. ?>
				<?php foreach ( $bth_versions as $bth_i => $bth_v ) : ?>
					<?php
					$bth_tiers = array_filter(
						$bth_v['tiers'],
						static function ( $tier ) {
							return $tier['price'] > 0 && ! bth_has_placeholder( $tier['group'] );
						}
					);
					?>
					<div class="version-panel<?php echo 0 === $bth_i ? ' is-active' : ''; ?>" data-version-panel="<?php echo esc_attr( $bth_v['key'] ); ?>">
						<?php if ( $bth_many ) : ?>
							<p class="version-panel__name nojs-only"><?php echo esc_html( $bth_v['label'] . ( '' !== bth_text( $bth_v['duration'] ) ? ' · ' . $bth_v['duration'] : '' ) ); ?></p>
						<?php endif; ?>
						<?php if ( $bth_tiers && ! $bth_pending ) : ?>
							<div class="act-block">
								<h2 class="section-title section-title--sm"><?php esc_html_e( 'Price by group size', 'bth' ); ?></h2>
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
									echo esc_html( sprintf( __( 'Prices per person in Thai baht, %s. Bigger group or special request? Ask for a quote.', 'bth' ), bth_vat_words() ) );
									?>
								</p>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<?php // About this experience (or What you'll do), Highlights, What's included, Why / Who, Schedule: inc/activity-content.php. ?>
				<?php bth_content_sections( $bth_a ); ?>

				<?php if ( $bth_know || '' !== $bth_meeting ) : ?>
					<div class="info-cards">
						<?php if ( $bth_know ) : ?>
							<div class="info-card">
								<h3 class="info-card__title"><?php esc_html_e( 'Good to know', 'bth' ); ?></h3>
								<ul class="info-card__list" role="list">
									<?php foreach ( $bth_know as $bth_line ) : ?>
										<li><?php echo esc_html( $bth_line ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $bth_meeting ) : ?>
							<div class="info-card">
								<h3 class="info-card__title"><?php esc_html_e( 'Meeting point', 'bth' ); ?></h3>
								<p><?php echo esc_html( $bth_meeting ); ?></p>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php
				// "Explore more": Where (location pages), Popular for (occasion pages), Read more (keyword pages), side by side.
				$bth_side   = array_filter( bth_activity_side( $bth_a ) );
				$bth_titles = array(
					'where'     => __( 'Where', 'bth' ),
					'popular'   => __( 'Popular for', 'bth' ),
					'read_more' => __( 'Read more', 'bth' ),
				);
				?>
				<?php if ( $bth_side ) : ?>
					<nav class="explore" aria-labelledby="explore-title">
						<h2 class="section-title section-title--sm" id="explore-title"><?php esc_html_e( 'Explore more', 'bth' ); ?></h2>
						<div class="explore__grid">
							<?php foreach ( $bth_side as $bth_field => $bth_links ) : ?>
								<div class="explore__group">
									<p class="explore__title"><?php echo esc_html( $bth_titles[ $bth_field ] ); ?></p>
									<ul class="chips" role="list">
										<?php foreach ( $bth_links as $bth_link ) : ?>
											<li><a class="chip<?php echo 'read_more' === $bth_field ? ' chip--green' : ''; ?>" href="<?php echo esc_url( get_permalink( $bth_link['page'] ) ); ?>"><?php echo esc_html( $bth_link['label'] ); ?></a></li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endforeach; ?>
						</div>
					</nav>
				<?php endif; ?>

				<?php if ( '' !== wp_strip_all_tags( $bth_content ) ) : ?>
					<div class="act-block prose"><?php echo $bth_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?></div>
					<?php bth_editor_note( get_the_ID() ); ?>
				<?php endif; ?>

				<?php bth_faq_section( bth_faq_items( $bth_a['faq'], $bth_cat ? $bth_cat['slug'] : '', ! $bth_pending ) ); ?>

			</div>

			<div class="act-side">
			<aside class="booking" aria-label="<?php esc_attr_e( 'Booking', 'bth' ); ?>">
				<?php bth_activity_price_line( $bth_prices, $bth_active, 'card' ); // The selected version's price (main.js switches it). ?>
				<dl class="booking__facts">
					<?php foreach ( $bth_versions as $bth_i => $bth_v ) : ?>
						<?php
						$bth_v_area = '' !== bth_text( $bth_v['area'] ) ? $bth_v['area'] : $bth_area;
						$bth_attr   = ' data-version-show="' . esc_attr( $bth_v['key'] ) . '"';
						$bth_class  = 'booking__fact' . ( 0 === $bth_i ? ' is-active' : '' );
						?>
						<?php if ( '' !== bth_text( $bth_v['duration'] ) ) : ?>
							<div class="<?php echo esc_attr( $bth_class ); ?>"<?php echo $bth_attr; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>><dt><?php esc_html_e( 'Length', 'bth' ); ?></dt><dd><?php echo esc_html( $bth_v['duration'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( '' !== $bth_v_area ) : ?>
							<div class="<?php echo esc_attr( $bth_class ); ?>"<?php echo $bth_attr; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>><dt><?php esc_html_e( 'Area', 'bth' ); ?></dt><dd><?php echo esc_html( $bth_v_area ); ?></dd></div>
						<?php endif; ?>
					<?php endforeach; ?>
					<?php if ( ! $bth_versions && $bth_pending ) : // No version yet: its length (Activity box), else given with the quote. ?>
						<div class="booking__fact"><dt><?php esc_html_e( 'Length', 'bth' ); ?></dt><dd><?php echo esc_html( '' !== bth_text( $bth_a['length'] ) ? $bth_a['length'] : __( 'On request', 'bth' ) ); ?></dd></div>
					<?php endif; ?>
					<?php if ( ! $bth_versions && '' !== $bth_area ) : ?>
						<div class="booking__fact"><dt><?php esc_html_e( 'Area', 'bth' ); ?></dt><dd><?php echo esc_html( $bth_area ); ?></dd></div>
					<?php endif; ?>
					<?php if ( '' !== $bth_group ) : ?>
						<div class="booking__fact"><dt><?php esc_html_e( 'Group', 'bth' ); ?></dt><dd><?php echo esc_html( $bth_group ); ?></dd></div>
					<?php endif; ?>
				</dl>
				<?php
				bth_quote_link(
					'booking_card',
					'btn btn--gold btn--block btn--lg',
					'',
					array(
						'hunt'    => $bth_a['slug'],
						'version' => $bth_first ? $bth_first['label'] : '',
					)
				);
				bth_whatsapp_link( 'booking_card', 'btn btn--green btn--block btn--lg', __( 'Ask on WhatsApp', 'bth' ), $bth_wa_text );
				$bth_reply = bth_contact( 'bth_reply_time' );
				if ( '' !== bth_text( $bth_reply ) ) {
					echo '<p class="booking__reply">' . esc_html( $bth_reply ) . '</p>';
				}
				?>
			</aside>
			</div>
		</section>

		<?php // Phones and tablets: slim bar at the bottom, hidden while the price bar, the booking card or the footer is on screen (main.js). ?>
		<div class="sticky-bar" data-sticky-bar data-bth-location="sticky_bar" hidden>
			<?php bth_activity_price_line( $bth_prices, $bth_active, 'sticky' ); ?>
			<?php
			bth_quote_link(
				'sticky_bar',
				'btn btn--gold sticky-bar__quote',
				'',
				array(
					'hunt'    => $bth_a['slug'],
					'version' => $bth_first ? $bth_first['label'] : '',
				)
			);
			?>
			<a class="sticky-bar__wa" href="<?php echo esc_attr( bth_whatsapp_url( $bth_wa_text ) ); // esc_attr: esc_url() would drop the encoded line breaks. ?>" target="_blank" rel="noopener" data-bth-location="sticky_bar"><?php echo bth_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( 'Ask on WhatsApp', 'bth' ); ?></span></a>
		</div>

		<?php $bth_related = bth_related_activities( $bth_a ); ?>
		<?php if ( $bth_related ) : ?>
			<section class="band band--sand">
				<div class="container section">
					<h2 class="section-title section-title--md"><?php esc_html_e( 'You may also like', 'bth' ); ?></h2>
					<ul class="mini-grid" role="list">
						<?php foreach ( $bth_related as $bth_r ) : ?>
							<li>
								<a class="mini-card" href="<?php echo esc_url( $bth_r['url'] ); ?>">
									<span class="mini-card__name"><?php echo esc_html( $bth_r['title'] ); ?></span>
									<?php if ( '' !== bth_text( $bth_r['menu_meta'] ) ) : ?>
										<span class="mini-card__meta"><?php echo esc_html( $bth_r['menu_meta'] ); ?></span>
									<?php endif; ?>
									<span class="mini-card__price"><?php echo esc_html( '' !== $bth_r['price_text'] ? $bth_r['price_text'] . bth_vat_suffix( true ) : __( 'Ask for a quote', 'bth' ) ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();

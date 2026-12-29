<?php
/**
 * Reviews and the Team Building BKK family (Part 7).
 *
 * - Reviews (Customize → BTH reviews): BTH's Google rating, count and
 *   profile link, and Team Building BKK's (the parent company) — shown as
 *   two separate badges, the counts are never added together; the
 *   "What clients say" cards (an editable list of BTH Google reviews).
 * - The family (Customize → BTH family): Team Building BKK (parent) and the
 *   sister brands Amazing Adventure, CSR Team Building Bangkok, Detective
 *   Dash: logo (upload; until then the name as text), one line, link.
 *   Shown on the About page ("Our family of brands") and in the footer —
 *   never on activity / category pages or in the menu.
 * - Schema: BTH's Organization / LocalBusiness gets parentOrganization =
 *   Team Building BKK (Rank Math's entity when Rank Math prints the
 *   schema, else a small LocalBusiness block on the homepage). No
 *   aggregateRating / review schema: Team Building BKK's reviews are never
 *   counted as BTH's.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** The parent company's site. */
define( 'BTH_PARENT_URL', 'https://teambuildingbkk.com/' );

/**
 * The family: key => [name, default line, default URL]. "tb" is the parent.
 *
 * @return array<string,array{0:string,1:string,2:string}>
 */
function bth_family_brands() {
	return array(
		'tb'  => array( 'Team Building BKK', __( 'Our parent company for team building events in Bangkok.', 'bth' ), BTH_PARENT_URL ),
		'aa'  => array( 'Amazing Adventure', __( 'Amazing Race adventures across Bangkok.', 'bth' ), 'https://amazingadventurebangkok.com/' ),
		'csr' => array( 'CSR Team Building Bangkok', __( 'Team building with a CSR activity.', 'bth' ), 'https://bangkokcsrteambuilding.com/' ),
		'dd'  => array( 'Detective Dash', __( 'Detective games for teams.', 'bth' ), 'https://detectivedash.com/' ),
	);
}

/**
 * The family as shown: name, line, URL, logo (attachment ID, 0 = the name
 * as text).
 *
 * @return array<string,array{name:string,line:string,url:string,logo:int}>
 */
function bth_family() {
	$out = array();
	foreach ( bth_family_brands() as $key => $brand ) {
		$url = esc_url_raw( bth_contact( 'bth_brand_' . $key . '_url' ) );
		if ( '' === $url ) {
			continue; // An emptied link hides the brand.
		}
		$out[ $key ] = array(
			'name' => $brand[0],
			'line' => bth_text( bth_contact( 'bth_brand_' . $key . '_line' ) ),
			'url'  => $url,
			'logo' => absint( bth_contact( 'bth_brand_' . $key . '_logo' ) ),
		);
	}
	return $out;
}

/**
 * A brand's logo (its upload, sized by height) or its name as text.
 *
 * @param array $brand  Brand (bth_family()).
 * @param int   $height Logo height in px.
 * @return string HTML.
 */
function bth_family_logo( $brand, $height = 40 ) {
	if ( $brand['logo'] && wp_attachment_is_image( $brand['logo'] ) ) {
		$meta  = wp_get_attachment_metadata( $brand['logo'] );
		$ratio = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? $meta['width'] / $meta['height'] : 3;
		return wp_get_attachment_image(
			$brand['logo'],
			'medium',
			false,
			array(
				'alt'     => $brand['name'],
				'width'   => (int) round( $height * $ratio ),
				'height'  => $height,
				'loading' => 'lazy',
				'sizes'   => (int) round( $height * $ratio * 2 ) . 'px',
				'class'   => 'brand-logo',
			)
		);
	}
	return '<span class="brand-name">' . esc_html( $brand['name'] ) . '</span>';
}

/**
 * The reviews of the strip: BTH and Team Building BKK (each: rating, count,
 * link), and the "last updated" date.
 *
 * @return array{bth:array{rating:float,count:string,url:string},tb:array{rating:float,count:string,url:string},updated:string}
 */
function bth_reviews_data() {
	$rating = static function ( $key ) {
		$value = str_replace( ',', '.', bth_contact( $key ) );
		return is_numeric( $value ) ? max( 0, min( 5, (float) $value ) ) : 0.0;
	};
	return array(
		'bth'     => array(
			'rating' => $rating( 'bth_rating' ),
			'count'  => bth_text( bth_contact( 'bth_reviews' ) ),
			'url'    => bth_contact( 'bth_reviews_url' ),
		),
		'tb'      => array(
			'rating' => $rating( 'bth_tb_rating' ),
			'count'  => bth_text( bth_contact( 'bth_tb_reviews' ) ),
			'url'    => bth_contact( 'bth_tb_reviews_url' ),
		),
		'updated' => bth_text( bth_contact( 'bth_reviews_updated' ) ),
	);
}

/**
 * "What clients say": the review list of the Customizer, one review per
 * block — the quote, then the first name, then the date. Up to 6.
 *
 * @return array<int,array{quote:string,name:string,date:string}>
 */
function bth_review_cards() {
	$out = array();
	foreach ( bth_blocks( bth_contact( 'bth_review_list' ) ) as $block ) {
		$quote = bth_text( $block[0] ?? '' );
		if ( '' === $quote ) {
			continue;
		}
		$out[] = array(
			'quote' => trim( $quote, " \"“”" ),
			'name'  => bth_text( $block[1] ?? '' ),
			'date'  => bth_text( $block[2] ?? '' ),
		);
	}
	return array_slice( $out, 0, 6 );
}

/**
 * Prints "What clients say" (nothing when the list is empty).
 *
 * @param string $class Extra class of the section.
 * @param int    $limit Number of reviews (homepage 3; About all, up to 6).
 */
function bth_review_cards_section( $class = '', $limit = 6 ) {
	$cards = array_slice( bth_review_cards(), 0, $limit );
	if ( ! $cards ) {
		return;
	}
	$url = bth_reviews_data()['bth']['url'];
	?>
	<section class="container section <?php echo esc_attr( $class ); ?>" aria-labelledby="reviews-title">
		<div class="section-head">
			<h2 class="section-title" id="reviews-title"><?php esc_html_e( 'What clients say', 'bth' ); ?></h2>
			<?php if ( '' !== $url ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'All Google reviews →', 'bth' ); ?></a>
			<?php endif; ?>
		</div>
		<ul class="review-grid review-grid--<?php echo esc_attr( (string) min( 3, count( $cards ) ) ); ?>" role="list">
			<?php foreach ( $cards as $card ) : ?>
				<li class="review-card">
					<blockquote class="review-card__quote"><p><?php echo esc_html( $card['quote'] ); ?></p></blockquote>
					<p class="review-card__by">
						<?php if ( '' !== $card['name'] ) : ?>
							<strong><?php echo esc_html( $card['name'] ); ?></strong>
						<?php endif; ?>
						<?php if ( '' !== $card['date'] ) : ?>
							<span><?php echo esc_html( $card['date'] ); ?></span>
						<?php endif; ?>
						<span class="review-card__source"><?php esc_html_e( 'Google review', 'bth' ); ?></span>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * Prints the footer row "Part of the Team Building BKK family".
 */
function bth_family_footer_row() {
	$family = bth_family();
	if ( ! $family ) {
		return;
	}
	?>
	<div class="container site-footer__family">
		<p class="site-footer__family-title"><?php esc_html_e( 'Part of the Team Building BKK family', 'bth' ); ?></p>
		<ul class="site-footer__family-list" role="list">
			<?php foreach ( $family as $brand ) : ?>
				<?php $logo = $brand['logo'] && wp_attachment_is_image( $brand['logo'] ); ?>
				<li>
					<a class="family-tile" href="<?php echo esc_url( $brand['url'] ); ?>" target="_blank" rel="noopener">
						<span class="family-tile__logo"><?php echo bth_family_logo( $brand, 40 ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped (the name when no logo). ?></span>
						<?php if ( $logo ) : ?>
							<span class="family-tile__name"><?php echo esc_html( $brand['name'] ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * The parent company as schema.org data.
 *
 * @return array
 */
function bth_parent_schema() {
	return array(
		'@type' => 'Organization',
		'name'  => 'Team Building BKK',
		'url'   => BTH_PARENT_URL,
	);
}

add_filter( 'rank_math/json_ld', 'bth_rank_math_parent', 99, 2 );
/**
 * Rank Math's Organization / LocalBusiness entity gets parentOrganization
 * = Team Building BKK. Nothing else changes (no rating is added).
 *
 * @param array $data   Rank Math's schema entities.
 * @param mixed $jsonld Rank Math's JsonLD object.
 * @return array
 */
function bth_rank_math_parent( $data, $jsonld = null ) {
	foreach ( (array) $data as $key => $entity ) {
		$types = is_array( $entity ) ? (array) ( $entity['@type'] ?? array() ) : array();
		foreach ( $types as $type ) {
			if ( 'Organization' === $type || false !== strpos( (string) $type, 'Business' ) ) {
				$data[ $key ]['parentOrganization'] = bth_parent_schema();
				break;
			}
		}
	}
	return $data;
}

add_action( 'wp_head', 'bth_local_business_schema', 30 );
/**
 * Without Rank Math's schema: a LocalBusiness block for BTH on the
 * homepage (name, address, phone, parentOrganization). No rating.
 */
function bth_local_business_schema() {
	if ( ! is_front_page() || has_action( 'rank_math/head' ) || class_exists( 'RankMath' ) ) {
		return;
	}
	$schema = array(
		'@context'           => 'https://schema.org',
		'@type'              => 'LocalBusiness',
		'name'               => bth_site_name(),
		'url'                => home_url( '/' ),
		'telephone'          => bth_contact( 'bth_phone' ),
		'address'            => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => bth_contact( 'bth_address' ),
			'addressLocality' => 'Bangkok',
			'addressCountry'  => 'TH',
		),
		'parentOrganization' => bth_parent_schema(),
	);
	$logo   = (int) get_theme_mod( 'custom_logo' );
	if ( $logo ) {
		$schema['logo'] = wp_get_attachment_image_url( $logo, 'full' );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}

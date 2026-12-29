<?php
/**
 * Service schema of an activity page (Part 9): the activity as a Service
 * in Bangkok, provided by Bangkok Treasure Hunts, with an AggregateOffer
 * (THB per person, the lowest and highest tier of its versions; VAT as the
 * Customizer says, excluded by default). No offer while it is "Ask for a
 * quote only". No review / rating schema.
 *
 * Added to Rank Math's graph unless Rank Math already has a Product or a
 * Service there; without Rank Math, its own JSON-LD block.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Service entity of an activity.
 *
 * @param array $activity Activity (bth_get_activity()).
 * @return array
 */
function bth_activity_service_schema( $activity ) {
	$tagline = bth_text( $activity['tagline'] );
	$service = array(
		'@type'       => 'Service',
		'name'        => $activity['title'],
		'serviceType' => __( 'Team building activity', 'bth' ),
		'url'         => $activity['url'],
		'areaServed'  => array(
			'@type' => 'City',
			'name'  => 'Bangkok',
		),
		'provider'    => array(
			'@type' => 'Organization',
			'name'  => bth_site_name(),
			'url'   => home_url( '/' ),
		),
	);
	if ( '' !== $tagline ) {
		$service['description'] = $tagline;
	}
	$prices = array();
	if ( ! $activity['pending'] ) {
		foreach ( $activity['versions'] as $version ) {
			foreach ( $version['tiers'] as $tier ) {
				if ( $tier['price'] > 0 ) {
					$prices[] = (float) $tier['price'];
				}
			}
		}
	}
	if ( $prices ) {
		$service['offers'] = array(
			'@type'              => 'AggregateOffer',
			'priceCurrency'      => 'THB',
			'lowPrice'           => min( $prices ),
			'highPrice'          => max( $prices ),
			'offerCount'         => count( $prices ),
			'priceSpecification' => array(
				'@type'                 => 'PriceSpecification',
				'priceCurrency'         => 'THB',
				'minPrice'              => min( $prices ),
				'maxPrice'              => max( $prices ),
				'valueAddedTaxIncluded' => bth_prices_include_vat(),
				'unitText'              => __( 'per person', 'bth' ),
			),
		);
	}
	return $service;
}

add_filter( 'rank_math/json_ld', 'bth_service_rank_math', 101, 2 );
/**
 * Rank Math prints the schema: the Service is added, unless Rank Math has
 * a Product or a Service already.
 *
 * @param array $data   Rank Math's schema entities.
 * @param mixed $jsonld Rank Math's JsonLD object.
 * @return array
 */
function bth_service_rank_math( $data, $jsonld = null ) {
	$activity = bth_teaser_activity();
	if ( ! $activity ) {
		return $data;
	}
	foreach ( (array) $data as $entity ) {
		$types = is_array( $entity ) ? (array) ( $entity['@type'] ?? array() ) : array();
		if ( array_intersect( array( 'Product', 'Service' ), $types ) ) {
			return $data;
		}
	}
	$data['bthService'] = bth_activity_service_schema( $activity );
	return $data;
}

add_action( 'wp_head', 'bth_service_schema_head', 31 );
/**
 * Without Rank Math: the Service as its own JSON-LD block.
 */
function bth_service_schema_head() {
	if ( has_action( 'rank_math/head' ) || class_exists( 'RankMath' ) ) {
		return;
	}
	$activity = bth_teaser_activity();
	if ( ! $activity ) {
		return;
	}
	$schema = array( '@context' => 'https://schema.org' ) + bth_activity_service_schema( $activity );
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}

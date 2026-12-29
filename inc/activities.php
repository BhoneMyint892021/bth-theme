<?php
/**
 * Activities and categories: regular pages with the "Activity page" and
 * "Category page" templates (same idea as the MRB bike pages).
 *
 * An activity is a child page of its category page (/amazing-race/
 * ultimate-trail/). Its "Activity box" (inc/activity-box.php) holds the
 * texts and the versions; each version has its own length, area,
 * description and price tiers (THB per person by group size). Every price
 * on the site (cards, menu, tables, booking card) is read from there.
 *
 * Text in [square brackets] is a placeholder for what is still missing: it
 * shows in the editor, never on the site (bth_text()).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post meta keys of the Activity box: short name => meta key.
 *
 * @return array<string,string>
 */
function bth_activity_keys() {
	return array(
		'tagline'       => '_bth_tagline',
		'area'          => '_bth_area',
		'group'         => '_bth_group',
		'meeting'       => '_bth_meeting',
		'highlights'    => '_bth_highlights',
		'know'          => '_bth_know',
		'card'          => '_bth_card',
		'menu_name'     => '_bth_menu_name',
		'menu_meta'     => '_bth_menu_meta',
		'menu_column'   => '_bth_menu_column',
		'menu_versions' => '_bth_menu_versions',
		'video'         => '_bth_video',
		'length'        => '_bth_length',
		'gallery'       => '_bth_gallery',
		'faq'           => '_bth_faq',
		'pending'       => '_bth_pending',
		'versions'      => '_bth_versions',
		'also_in'       => '_bth_also_in',
		'listed_in'     => '_bth_listed_in',
		'check'         => '_bth_check',
	);
}

/**
 * Post meta keys of the Category box: short name => meta key.
 *
 * @return array<string,string>
 */
function bth_category_keys() {
	return array(
		'h1'         => '_bth_cat_h1',
		'intro'      => '_bth_cat_intro',
		'facts'      => '_bth_cat_facts',
		'card'       => '_bth_cat_card',
		'count_word' => '_bth_cat_count_word',
		'all_label'  => '_bth_cat_all_label',
		'faq'        => '_bth_faq',
		'read_more'  => '_bth_cat_read_more',
		'menu_notes' => '_bth_cat_menu_notes',
		'seo_text'   => '_bth_cat_seo_text',
	);
}

/**
 * The design's value of a Category box list never saved (data/bth-
 * texts.json → categories → slug → read_more / menu_notes), as box text.
 *
 * @param string $slug  Category slug.
 * @param string $field read_more|menu_notes.
 * @return string
 */
function bth_category_default( $slug, $field ) {
	$value = bth_texts_data()['categories'][ $slug ][ $field ] ?? '';
	return is_array( $value ) ? implode( "\n", $value ) : (string) $value;
}

/**
 * A text with per-category values: "default; escape-rooms: other" gives
 * "other" in the Escape Room category, "default" everywhere else (Menu
 * column, Menu meta of the Activity box).
 *
 * @param string $text     Field value.
 * @param string $cat_slug Category slug ('' = the default).
 * @return string
 */
function bth_per_category( $text, $cat_slug = '' ) {
	$default = '';
	foreach ( array_map( 'trim', explode( ';', (string) $text ) ) as $part ) {
		if ( preg_match( '/^([a-z0-9-]+)\s*:\s*(.+)$/', $part, $m ) ) {
			if ( '' !== $cat_slug && $m[1] === $cat_slug ) {
				return trim( $m[2] );
			}
		} elseif ( '' === $default && '' !== $part ) {
			$default = $part;
		}
	}
	return $default;
}

/**
 * Is this page an activity page?
 *
 * @param WP_Post|int|null $post Page.
 * @return bool
 */
function bth_is_activity_page( $post = null ) {
	$post = get_post( $post );
	return $post && 'page' === $post->post_type && BTH_ACTIVITY_TEMPLATE === get_page_template_slug( $post );
}

/**
 * Is this page a category page?
 *
 * @param WP_Post|int|null $post Page.
 * @return bool
 */
function bth_is_category_page( $post = null ) {
	$post = get_post( $post );
	return $post && 'page' === $post->post_type && BTH_CATEGORY_TEMPLATE === get_page_template_slug( $post );
}

/**
 * Parses price tiers typed one per line, "10–20 | 3000" (or "10-20: 3,000").
 *
 * @param string $text Text.
 * @return array<int,array{group:string,price:float}>
 */
function bth_parse_tiers( $text ) {
	$tiers = array();
	foreach ( bth_lines( $text ) as $line ) {
		$parts = preg_split( '/\s*[|:=]\s*/', $line, 2 );
		if ( count( $parts ) < 2 ) {
			continue;
		}
		$group = trim( str_replace( array( ' - ', '-', ' – ' ), '–', $parts[0] ) );
		$price = bth_number( $parts[1] );
		if ( '' !== $group ) {
			$tiers[] = array(
				'group' => $group,
				'price' => $price,
			);
		}
	}
	return $tiers;
}

/**
 * Price tiers as text for the box: "10–20 | 3000" per line.
 *
 * @param array $tiers Tiers.
 * @return string
 */
function bth_tiers_text( $tiers ) {
	$lines = array();
	foreach ( (array) $tiers as $tier ) {
		$price   = (float) ( $tier['price'] ?? 0 );
		$lines[] = $tier['group'] . ' | ' . ( $price > 0 ? (string) ( floor( $price ) == $price ? (int) $price : $price ) : '' ); // phpcs:ignore Universal.Operators.StrictComparisons
	}
	return implode( "\n", $lines );
}

/**
 * The numbers of a group size ("10–20" → [10, 20], "201–500" → [201, 500]).
 *
 * @param string $group Group size.
 * @return int[]
 */
function bth_group_numbers( $group ) {
	preg_match_all( '/\d+/', (string) $group, $m );
	return array_map( 'intval', $m[0] );
}

/**
 * Hours of a length text: "Full day (4–5 hours)" → [4, 5, true],
 * "1 hour" → [1, 1, false].
 *
 * @param string $text Length.
 * @return array{0:float,1:float,2:bool} [min, max, full day].
 */
function bth_duration_hours( $text ) {
	$text = (string) $text;
	preg_match_all( '/\d+(?:\.\d+)?/', $text, $m );
	$nums = array_map( 'floatval', $m[0] );
	$full = (bool) preg_match( '/full\s*day/i', $text );
	if ( ! $nums ) {
		return array( 0.0, 0.0, $full );
	}
	return array( min( $nums ), max( $nums ), $full );
}

/**
 * Length filter of a version (category page buttons): short (up to 2.5
 * hours), half (half day / evening, 3–4 hours), long (4–5 hours) or full
 * (full day). '' when the length is unknown.
 *
 * @param string $text Length.
 * @return string
 */
function bth_length_bucket( $text ) {
	list( $min, $max, $full ) = bth_duration_hours( $text );
	if ( $full ) {
		return 'full';
	}
	if ( preg_match( '/half\s*day|evening/i', (string) $text ) ) {
		return 'half';
	}
	if ( $max <= 0 ) {
		return '';
	}
	if ( $max <= 2.5 ) {
		return 'short';
	}
	return $min >= 4 ? 'long' : 'half';
}

/**
 * Length filters of the category page: key => label.
 *
 * @return array<string,string>
 */
function bth_length_filters() {
	return array(
		'short' => __( 'Up to 2.5 hours', 'bth' ),
		'half'  => __( 'Half day', 'bth' ),
		'long'  => __( '4–5 hours', 'bth' ),
		'full'  => __( 'Full day', 'bth' ),
	);
}

/**
 * "2.5" / "4" for hours.
 *
 * @param float $hours Hours.
 * @return string
 */
function bth_hours_text( $hours ) {
	return floor( $hours ) == $hours ? (string) (int) $hours : rtrim( rtrim( number_format( $hours, 1, '.', '' ), '0' ), '.' ); // phpcs:ignore Universal.Operators.StrictComparisons
}

/**
 * Versions of an activity, ready to show.
 *
 * @param int $post_id Page ID.
 * @return array<int,array{key:string,label:string,duration:string,area:string,description:string,highlights:string[],video:string,tiers:array,first:float,first_group:string,from:float,from_group:string}>
 */
function bth_get_versions( $post_id ) {
	$raw  = get_post_meta( $post_id, '_bth_versions', true );
	$out  = array();
	$keys = array();
	foreach ( is_array( $raw ) ? $raw : array() as $version ) {
		$label = trim( (string) ( $version['label'] ?? '' ) );
		if ( '' === $label ) {
			continue;
		}
		$key = sanitize_title( $label );
		$key = '' !== $key ? $key : 'v';
		while ( isset( $keys[ $key ] ) ) {
			$key .= '-2';
		}
		$keys[ $key ] = true;
		$tiers        = array();
		foreach ( (array) ( $version['tiers'] ?? array() ) as $tier ) {
			if ( '' !== trim( (string) ( $tier['group'] ?? '' ) ) ) {
				$tiers[] = array(
					'group' => trim( (string) $tier['group'] ),
					'price' => (float) ( $tier['price'] ?? 0 ),
				);
			}
		}
		$priced = array_values(
			array_filter(
				$tiers,
				static function ( $tier ) {
					return $tier['price'] > 0;
				}
			)
		);
		$from   = $priced ? $priced[0] : null;
		foreach ( $priced as $tier ) {
			if ( $tier['price'] < $from['price'] ) {
				$from = $tier;
			}
		}
		$out[] = array(
			'key'         => $key,
			'label'       => $label,
			'duration'    => trim( (string) ( $version['duration'] ?? '' ) ),
			'area'        => trim( (string) ( $version['area'] ?? '' ) ),
			'description' => trim( (string) ( $version['description'] ?? '' ) ),
			'highlights'  => bth_lines( $version['highlights'] ?? '' ),
			'menu_name'   => trim( (string) ( $version['menu_name'] ?? '' ) ),
			'menu_meta'   => trim( (string) ( $version['menu_meta'] ?? '' ) ),
			'video'       => bth_teaser_video( (string) ( $version['video'] ?? '' ) ),
			'content'     => array_map( 'strval', array_intersect_key( (array) ( $version['content'] ?? array() ), bth_content_fields() ) ),
			'tiers'       => $tiers,
			'first'       => $priced ? $priced[0]['price'] : 0.0,
			'first_group' => $priced ? $priced[0]['group'] : '',
			'from'        => $from ? $from['price'] : 0.0,
			'from_group'  => $from ? $from['group'] : '',
		);
	}
	return $out;
}

/**
 * The activity-level content fields of a page (inc/activity-content.php).
 *
 * @param int $post_id Page ID.
 * @return array<string,string>
 */
function bth_activity_content_meta( $post_id ) {
	$out = array();
	foreach ( array_keys( bth_content_fields() ) as $field ) {
		$out[ $field ] = (string) get_post_meta( $post_id, bth_content_key( $field ), true );
	}
	return $out;
}

/**
 * All the data of an activity page.
 *
 * @param WP_Post|int|null $post Page.
 * @return array|null Null when the page is not an activity page.
 */
function bth_get_activity( $post = null ) {
	static $cache = array();
	$post = get_post( $post );
	if ( ! $post || ! bth_is_activity_page( $post ) ) {
		return null;
	}
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}
	$id   = (int) $post->ID;
	$meta = array();
	foreach ( bth_activity_keys() as $short => $key ) {
		$meta[ $short ] = get_post_meta( $id, $key, true );
	}
	$versions = bth_get_versions( $id );
	$pending  = ! empty( $meta['pending'] );

	// "first": the lowest smallest-group price of the versions (booking card,
	// SEO). "lowest" / price_text: the "from" price shown everywhere else =
	// the lowest price per person, the biggest group's (Ben, Part 11).
	$firsts  = array();
	$lowests = array();
	$groups  = array();
	foreach ( $versions as $version ) {
		if ( $version['first'] > 0 ) {
			$firsts[] = $version['first'];
		}
		if ( $version['from'] > 0 ) {
			$lowests[] = $version['from'];
		}
		foreach ( $version['tiers'] as $tier ) {
			$groups = array_merge( $groups, bth_group_numbers( $tier['group'] ) );
		}
	}
	$first  = ( $firsts && ! $pending ) ? min( $firsts ) : 0.0;
	$lowest = ( $lowests && ! $pending ) ? min( $lowests ) : 0.0;
	/* translators: %s: price. */
	$price_text = $lowest > 0 ? sprintf( __( 'from %s', 'bth' ), bth_price( $lowest ) ) : '';

	// Length: one length, or the range of the versions.
	$lengths = array_values( array_unique( array_filter( wp_list_pluck( $versions, 'duration' ) ) ) );
	$length  = $lengths ? $lengths[0] : trim( (string) $meta['length'] ); // No version (GPS Hunt): the box's length.
	$buckets = array();
	if ( count( $lengths ) > 1 ) {
		$min  = 0;
		$max  = 0;
		$full = false;
		foreach ( $lengths as $text ) {
			list( $lo, $hi, $is_full ) = bth_duration_hours( $text );
			if ( $is_full ) {
				$full = true;
				continue;
			}
			$min = $min ? min( $min, $lo ) : $lo;
			$max = max( $max, $hi );
		}
		if ( $full && $min ) {
			/* translators: %s: hours. */
			$length = 1.0 === (float) $min ? __( '1 hour to full day', 'bth' ) : sprintf( __( '%s hours to full day', 'bth' ), bth_hours_text( $min ) );
		} elseif ( $min && $max ) {
			/* translators: 1: hours, 2: hours. */
			$length = sprintf( __( 'Approx. %1$s–%2$s hours', 'bth' ), bth_hours_text( $min ), bth_hours_text( $max ) );
		}
	}
	foreach ( $versions as $version ) {
		$bucket = bth_length_bucket( $version['duration'] );
		if ( '' !== $bucket ) {
			$buckets[ $bucket ] = true;
		}
	}
	if ( ! $versions && '' !== bth_length_bucket( $length ) ) {
		$buckets[ bth_length_bucket( $length ) ] = true;
	}

	$group = trim( (string) $meta['group'] );
	if ( '' === $group && $groups ) {
		/* translators: 1: smallest group, 2: largest group. */
		$group = sprintf( __( '%1$d to %2$d people', 'bth' ), min( $groups ), max( $groups ) );
	}
	$gallery = array_values( array_filter( array_map( 'absint', explode( ',', (string) $meta['gallery'] ) ) ) );
	$thumb   = (int) get_post_thumbnail_id( $id );

	$cache[ $id ] = array(
		'id'            => $id,
		'slug'          => $post->post_name,
		'title'         => get_the_title( $post ),
		'url'           => get_permalink( $post ),
		'parent'        => (int) $post->post_parent,
		'also_in'       => array_map( 'intval', (array) ( $meta['also_in'] ?: array() ) ),
		// Category page it is listed under: "Listed in" (Activity box), else its parent.
		// Only the listing (cards, menu, counts, prices); the URL and breadcrumb keep the parent.
		'listed'        => absint( $meta['listed_in'] ) ? absint( $meta['listed_in'] ) : (int) $post->post_parent,
		'tagline'       => (string) $meta['tagline'],
		'area'          => (string) $meta['area'],
		'group'         => $group,
		'meeting'       => (string) $meta['meeting'],
		'highlights'    => bth_lines( $meta['highlights'] ),
		'know'          => bth_lines( $meta['know'] ),
		'card'          => (string) $meta['card'],
		'menu_name'     => trim( (string) $meta['menu_name'] ),
		'menu_meta'     => bth_per_category( (string) $meta['menu_meta'] ), // Cards: the default part.
		'menu_meta_raw' => (string) $meta['menu_meta'],
		'menu_column'   => (string) $meta['menu_column'],
		'max_group'     => $groups ? max( $groups ) : 0,
		'menu_versions' => ! empty( $meta['menu_versions'] ),
		'video'         => bth_teaser_video( (string) $meta['video'] ),
		'content'       => bth_activity_content_meta( $id ),
		'photos'        => array_values( array_unique( array_filter( array_merge( array( $thumb ), $gallery ) ) ) ),
		'faq'           => (string) $meta['faq'],
		'pending'       => $pending || ! $versions,
		'versions'      => $versions,
		'first'         => $first,
		'lowest'        => $lowest,
		'price_text'    => $price_text,
		'min_group'     => $groups ? min( $groups ) : 0,
		'length'        => $length,
		'buckets'       => array_keys( $buckets ),
		'menu_order'    => (int) $post->menu_order,
	);
	return $cache[ $id ];
}

/**
 * Published activity pages, by menu order then title.
 *
 * @return array[] Activities (bth_get_activity()).
 */
function bth_all_activities() {
	static $all = null;
	if ( null !== $all ) {
		return $all;
	}
	$pages = get_pages(
		array(
			'hierarchical' => false,
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => BTH_ACTIVITY_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'post_status' => 'publish',
			'sort_column' => 'menu_order,post_title',
		)
	);
	$all = array();
	foreach ( $pages as $page ) {
		$activity = bth_get_activity( $page );
		if ( $activity ) {
			$all[] = $activity;
		}
	}
	return $all;
}

/**
 * An activity by its slug (published), or null.
 *
 * @param string $slug Slug.
 * @return array|null
 */
function bth_activity_by_slug( $slug ) {
	foreach ( bth_all_activities() as $activity ) {
		if ( $activity['slug'] === $slug ) {
			return $activity;
		}
	}
	return null;
}

/**
 * Activities listed on a category page: its child activity pages (unless
 * "Listed in" puts one under another category: Bank Escape, a child of
 * Detective Hunt, is listed under Escape Room), the ones "Listed in" this
 * category, then the activities that are also listed there ("Also list
 * in"), each by menu order.
 *
 * @param int $category_id Category page ID.
 * @return array[]
 */
function bth_category_activities( $category_id ) {
	$own  = array();
	$also = array();
	foreach ( bth_all_activities() as $activity ) {
		if ( $activity['listed'] === (int) $category_id ) {
			$own[] = $activity;
		} elseif ( in_array( (int) $category_id, $activity['also_in'], true ) ) {
			$also[] = $activity;
		}
	}
	return array_merge( $own, $also );
}

/**
 * The small link at the bottom of a category page to its sister category
 * (client, Nov 2026: each game is listed in one of the two only). Null when
 * the category has none or the other page is not published.
 *
 * @param string $slug Category slug.
 * @return array{text:string,link:string,url:string}|null
 */
function bth_category_cross_link( $slug ) {
	$links = array(
		'detective-hunt' => array( 'escape-rooms', __( 'Prefer an indoor puzzle?', 'bth' ), __( 'See Escape Rooms', 'bth' ) ),
		'escape-rooms'   => array( 'detective-hunt', __( 'Want an outdoor mystery?', 'bth' ), __( 'See Detective Hunt', 'bth' ) ),
	);
	if ( ! isset( $links[ $slug ] ) ) {
		return null;
	}
	foreach ( bth_all_categories() as $category ) {
		if ( $category['slug'] === $links[ $slug ][0] ) {
			return array(
				'text' => $links[ $slug ][1],
				'link' => $links[ $slug ][2] . ' →',
				'url'  => $category['url'],
			);
		}
	}
	return null;
}

/**
 * Published category pages, by menu order then title.
 *
 * @return array[] Categories (bth_get_category()).
 */
function bth_all_categories() {
	static $all = null;
	if ( null !== $all ) {
		return $all;
	}
	$pages = get_pages(
		array(
			'hierarchical' => false,
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => BTH_CATEGORY_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'post_status' => 'publish',
			'sort_column' => 'menu_order,post_title',
		)
	);
	$all = array();
	foreach ( $pages as $page ) {
		$all[] = bth_get_category( $page );
	}
	return array_values( array_filter( $all ) );
}

/**
 * All the data of a category page.
 *
 * @param WP_Post|int|null $post Page.
 * @return array|null
 */
function bth_get_category( $post = null ) {
	static $cache = array();
	$post = get_post( $post );
	if ( ! $post || ! bth_is_category_page( $post ) ) {
		return null;
	}
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}
	$meta = array();
	foreach ( bth_category_keys() as $short => $key ) {
		$meta[ $short ] = trim( (string) get_post_meta( $post->ID, $key, true ) );
	}
	foreach ( array( 'read_more', 'menu_notes', 'seo_text' ) as $short ) {
		if ( ! metadata_exists( 'post', $post->ID, bth_category_keys()[ $short ] ) ) {
			$meta[ $short ] = bth_category_default( $post->post_name, $short ); // Never saved: the design's lines / the draft text.
		}
	}
	$notes = array();
	foreach ( bth_lines( $meta['menu_notes'] ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) >= 2 && '' !== bth_text( $parts[0] ) && '' !== bth_text( $parts[1] ) ) {
			// "Column | Line | Detail | page": the 4th part (title, slug or URL) makes it a link.
			$notes[] = array( $parts[0], $parts[1], bth_text( $parts[2] ?? '' ), (string) ( $parts[3] ?? '' ) );
		}
	}
	$activities = bth_category_activities( $post->ID );
	$lowests    = array_filter( wp_list_pluck( $activities, 'lowest' ) );
	$from       = $lowests ? min( $lowests ) : 0.0; // "from": the lowest price per person of its activities.
	$facts      = array();
	foreach ( bth_lines( $meta['facts'] ) as $fact ) {
		if ( false !== strpos( $fact, '{from}' ) ) {
			if ( ! $from ) {
				continue; // No price yet: the fact is left out.
			}
			$fact = str_replace( '{from}', bth_price( $from ), $fact ) . ( false === stripos( $fact, 'VAT' ) ? bth_vat_suffix( true ) : '' );
		}
		$facts[] = $fact;
	}
	$title = get_the_title( $post );

	$cache[ $post->ID ] = array(
		'id'         => (int) $post->ID,
		'slug'       => $post->post_name,
		'title'      => $title,
		'url'        => get_permalink( $post ),
		'h1'         => '' !== bth_text( $meta['h1'] ) ? $meta['h1'] : $title,
		'intro'      => $meta['intro'],
		'facts'      => $facts,
		'card'       => $meta['card'],
		'count_word' => '' !== $meta['count_word'] ? $meta['count_word'] : __( 'hunts', 'bth' ),
		/* translators: %s: category name. */
		'all_label'  => '' !== bth_text( $meta['all_label'] ) ? $meta['all_label'] : sprintf( __( 'All %s', 'bth' ), $title ),
		'faq'        => $meta['faq'],
		'read_more'  => $meta['read_more'],
		'seo_text'   => $meta['seo_text'],
		'menu_notes' => $notes,
		'activities' => $activities,
		'from'       => $from,
	);
	return $cache[ $post->ID ];
}

/**
 * The category an activity belongs to (its parent category page), or null.
 *
 * @param array $activity Activity.
 * @return array|null
 */
function bth_activity_category( $activity ) {
	return $activity['parent'] ? bth_get_category( $activity['parent'] ) : null;
}

/**
 * Menu column of an activity in a category's dropdown. The field holds a
 * default and per-category overrides: "Night race; amazing-race: Special".
 *
 * @param array  $activity Activity.
 * @param string $cat_slug Category slug.
 * @return string
 */
function bth_menu_column( $activity, $cat_slug ) {
	return bth_per_category( $activity['menu_column'], $cat_slug );
}

/**
 * Menu detail line of an activity in a category's dropdown ("Menu meta",
 * with the same per-category values as the Menu column).
 *
 * @param array  $activity Activity.
 * @param string $cat_slug Category slug.
 * @return string
 */
function bth_menu_meta( $activity, $cat_slug ) {
	return bth_per_category( $activity['menu_meta_raw'], $cat_slug );
}

/**
 * FAQ items from a "FAQ" field: one question per block (first line =
 * question, next lines = answer). Items with a placeholder are left out
 * on the site. With a category, the shared questions (bth_shared_faq())
 * fill a placeholder answer, and the ones the page does not ask are added.
 *
 * @param string      $text     Field value.
 * @param string|null $category Category slug ('' = none; null = no shared questions).
 * @param bool        $prices   Add "Can we see the full prices?" (not on a page without prices).
 * @return array<int,array{0:string,1:string}>
 */
function bth_faq_items( $text, $category = null, $prices = true ) {
	$items  = array();
	$shared = null === $category ? array() : bth_shared_faq( $category );
	$no_buy = $prices ? '' : bth_shared_faq( '' )['prices']['match'];
	unset( $shared[ $prices ? '' : 'prices' ] );
	foreach ( bth_blocks( $text ) as $block ) {
		$question = bth_text( array_shift( $block ) );
		if ( '' !== $no_buy && preg_match( $no_buy, $question ) ) {
			continue; // No prices on this page.
		}
		$answer   = implode( "\n", $block );
		foreach ( $shared as $key => $item ) {
			if ( preg_match( $item['match'], $question ) ) {
				// The shared answer where this one is still a placeholder.
				if ( bth_has_placeholder( $answer ) || false !== strpos( $answer, '{rain}' ) ) {
					$answer = $item['a'];
				}
				unset( $shared[ $key ] );
			}
		}
		$answer = bth_text( $answer );
		if ( '' !== $question && '' !== $answer ) {
			$items[] = array( $question, $answer );
		}
	}
	foreach ( $shared as $item ) {
		$items[] = array( $item['q'], $item['a'] );
	}
	return $items;
}

/**
 * The questions every hunt page shares (data/bth-texts.json): "What
 * happens if it rains?" (the answer of the category: raincoats on the
 * scavenger hunts, a plan B with shelter on the trails, indoor parts on
 * the detective and escape games) and "Can we see the full prices?".
 *
 * @param string $category Category slug ('' = a page of no one category).
 * @return array<string,array{q:string,a:string,match:string}>
 */
function bth_shared_faq( $category ) {
	$rain = bth_texts_data()['faq_rain'] ?? array();
	$out  = array();
	$text = (string) ( $rain[ $category ] ?? ( $rain['default'] ?? '' ) );
	if ( '' !== bth_text( $text ) ) {
		$out['rain'] = array(
			'q'     => __( 'What happens if it rains?', 'bth' ),
			'a'     => $text,
			'match' => '/\brain(?:s|y|ing)?\b/i',
		);
	}
	$out['prices'] = array(
		'q'     => __( 'Can we see the full prices?', 'bth' ),
		'a'     => __( 'Yes. Every activity page shows the price per person by group size.', 'bth' ),
		'match' => '/\bfull prices?\b|\bsee (?:the|all) prices\b/i',
	);
	return $out;
}

/**
 * data/bth-texts.json (read once per request), or [].
 *
 * @return array
 */
function bth_texts_data() {
	static $data = null;
	if ( null === $data ) {
		$path = BTH_DIR . '/data/bth-texts.json';
		$data = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- theme file.
		$data = is_array( $data ) ? $data : array();
	}
	return $data;
}

/**
 * Up to $limit other activities: the same category first, then the others.
 *
 * @param array $activity Activity.
 * @param int   $limit    Number.
 * @return array[]
 */
function bth_related_activities( $activity, $limit = 3 ) {
	$same  = array();
	$other = array();
	foreach ( bth_all_activities() as $item ) {
		if ( $item['id'] === $activity['id'] || $item['pending'] ) {
			continue;
		}
		if ( $item['listed'] === $activity['listed'] || in_array( $activity['listed'], $item['also_in'], true ) ) {
			$same[] = $item;
		} else {
			$other[] = $item;
		}
	}
	return array_slice( array_merge( $same, $other ), 0, $limit );
}

/**
 * "Most booked" on the homepage: the Customizer choices, else the
 * design's six (by slug). Published activity pages only.
 *
 * @return array[]
 */
function bth_popular_activities() {
	$out      = array();
	$defaults = bth_popular_defaults();
	for ( $i = 1; $i <= 6; $i++ ) {
		$id       = absint( get_theme_mod( 'bth_popular_' . $i, 0 ) );
		$activity = $id && 'publish' === get_post_status( $id ) ? bth_get_activity( $id ) : null;
		if ( ! $activity && isset( $defaults[ $i - 1 ] ) ) {
			$activity = bth_activity_by_slug( $defaults[ $i - 1 ] );
		}
		if ( $activity && ! isset( $out[ $activity['id'] ] ) ) {
			$out[ $activity['id'] ] = $activity;
		}
	}
	return array_values( $out );
}

/**
 * The lowest per-person price of all activities (hero stat), or 0.
 *
 * @return float
 */
function bth_lowest_price() {
	$lowests = array_filter( wp_list_pluck( bth_all_activities(), 'lowest' ) );
	return $lowests ? min( $lowests ) : 0.0;
}

/**
 * "10 – 20 people" for a price table row.
 *
 * @param string $group Group size ("10–20").
 * @return string
 */
function bth_group_label( $group ) {
	/* translators: %s: group size, e.g. "10 – 20". */
	return sprintf( __( '%s people', 'bth' ), str_replace( '–', ' – ', $group ) );
}

/**
 * Prints the price of an activity page, one box per version (the selected
 * one shown, main.js switches them): in the booking card the smallest
 * group's price per person and, when lower, "down to" the lowest tier; in
 * the price bar and the bottom bar "from" the lowest tier; "On request"
 * without a price.
 *
 * @param array<string,array|null> $prices Version key => version (bth_get_versions()), null = no price; '' = no version.
 * @param string                   $active Key of the version shown first.
 * @param string                   $mode   card (booking card) | bar (price bar) | sticky (bottom bar).
 */
function bth_activity_price_line( $prices, $active, $mode ) {
	foreach ( $prices as $key => $version ) {
		$attr  = '' !== (string) $key ? ' data-version-show="' . esc_attr( $key ) . '"' : '';
		$class = 'price-line price-line--' . $mode . ( (string) $key === (string) $active || '' === (string) $key ? ' is-active' : '' );
		echo '<span class="' . esc_attr( $class ) . '"' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		if ( ! $version ) {
			if ( 'card' === $mode ) {
				echo '<span class="price-card__amount price-card__amount--ask">' . esc_html__( 'On request', 'bth' ) . '</span>';
				echo '<span class="price-card__note">' . esc_html__( 'Tell us your date and group size. We reply with options and a price.', 'bth' ) . '</span>';
			} else {
				echo '<span class="price-' . esc_attr( $mode ) . '__amount">' . esc_html( 'bar' === $mode ? __( 'Price on request', 'bth' ) : __( 'On request', 'bth' ) ) . '</span>';
			}
		} elseif ( 'card' === $mode ) {
			printf(
				'<span class="price-card__line"><span class="price-card__amount">%1$s</span> <span class="price-card__per">%2$s</span></span>',
				esc_html( bth_price( $version['first'] ) ),
				/* translators: 1: " + 7% VAT" (or nothing), 2: group size, e.g. "10 – 20 people". */
				esc_html( sprintf( __( '/ person%1$s · %2$s', 'bth' ), bth_vat_suffix(), bth_group_label( $version['first_group'] ) ) )
			);
			if ( $version['from'] > 0 && $version['from'] < $version['first'] ) {
				/* translators: 1: price, 2: group size, e.g. "101 – 200 people". */
				echo '<span class="price-card__down">' . esc_html( sprintf( __( 'down to %1$s for %2$s', 'bth' ), bth_price( $version['from'] ), bth_group_label( $version['from_group'] ) ) ) . '</span>';
			}
		} else {
			printf(
				'<span class="price-%1$s__amount">%2$s</span>',
				esc_attr( $mode ),
				/* translators: %s: price. */
				esc_html( sprintf( 'bar' === $mode ? __( 'From %s / person', 'bth' ) : __( 'from %s / person', 'bth' ), bth_price( $version['from'] > 0 ? $version['from'] : $version['first'] ) ) . bth_vat_suffix( true ) )
			);
		}
		echo '</span>';
	}
}

/**
 * Prints the photo of a card: the page's featured image, else a neutral
 * sand box with the compass mark (no placeholder text on the site).
 *
 * @param int    $photo_id Attachment ID (0 = none).
 * @param string $sizes    Sizes attribute.
 * @param string $class    Box class.
 */
function bth_card_photo( $photo_id, $sizes, $class = 'card__media' ) {
	echo '<span class="' . esc_attr( $class ) . '">';
	if ( $photo_id ) {
		echo wp_get_attachment_image(
			$photo_id,
			'large',
			false,
			array(
				'alt'      => '',
				'sizes'    => $sizes,
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	} else {
		echo '<span class="card__ph" aria-hidden="true">' . bth_icon( 'compass' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</span>';
}

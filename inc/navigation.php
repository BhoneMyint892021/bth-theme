<?php
/**
 * Where the old SEO pages are linked (approved design menu-v3.html):
 *
 * - Header: one dropdown per category (its activities, then "Read more:"
 *   keyword pages from the Category box) and the About dropdown
 *   (bth_about_menu()).
 * - Homepage: "Perfect for" (10 occasion cards), "Where we play" (the 9
 *   location pages), "More ideas for your hunt" (20 hunt-type pages).
 * - Activity pages: the side box under the booking card: "Where",
 *   "Popular for", "Read more" (Activity box; prefilled by
 *   bth_side_default()).
 * - Footer: Hunts · Occasions · Private groups · Locations · Company
 *   (bth_footer_columns()).
 *
 * Pages are named by their label in the live menu and found by title,
 * then slug (bth_page_by_label()). bth_link_places() lists where each page
 * is linked, for the Pages audit.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page lists of the menu, homepage and footer (labels as in the
 * approved design; "Label|other-slug" when the slug differs).
 *
 * @return array<string,array>
 */
function bth_nav_lists() {
	return array(
		// Footer "Occasions": the corporate pages.
		'occasions'      => array( 'Corporate Event', 'Team Building', 'Leadership Development', 'Communication & Collaboration', 'Icebreaker Hunts', 'CSR Gamified Events', 'Large Group (100+)', 'Hybrid & Conference' ),
		'private'        => array( 'Adult Birthday', 'Kids Birthday', 'Bachelor Party', 'Bachelorette Party', 'School Activity', 'Friends & Private Groups' ),
		// Homepage "Perfect for": label => line when the page has no excerpt.
		'home_occasions' => array(
			'Corporate Event'          => __( 'Half-day or full-day programs', 'bth' ),
			'Team Building'            => __( 'Games that build teamwork', 'bth' ),
			'CSR Gamified Events'      => __( 'Have fun, give back', 'bth' ),
			'Large Group (100+)'       => __( 'Many teams, one event', 'bth' ),
			'Adult Birthday'           => __( 'Celebrate with a hunt', 'bth' ),
			'Kids Birthday'            => __( 'Games, snacks & a trophy', 'bth' ),
			'Bachelor Party'           => __( 'A day out with the crew', 'bth' ),
			'Bachelorette Party'       => __( 'Fun with the bride squad', 'bth' ),
			'School Activity'          => __( 'Learn by playing', 'bth' ),
			'Friends & Private Groups' => __( 'Any group, any day', 'bth' ),
		),
		// Homepage "More ideas": short label => page.
		'ideas'          => array(
			'Gastronomic'           => 'Gastronomic Treasure Hunt',
			'Cultural'              => 'Cultural Treasure Hunt',
			'Sport'                 => 'Sport Treasure Hunt',
			'Night Time'            => 'Night Time Treasure Hunt',
			'River Boat Race'       => 'River Boat Race Treasure Hunt',
			'Canal Boat Race'       => 'Canal Boat Race Treasure Hunt',
			'City Exploration Game' => 'City Exploration Game',
			'Adventure Challenge'   => 'Adventure Challenge',
			'Outdoor'               => 'Outdoor Treasure Hunt',
			'Indoor'                => 'Indoor Treasure Hunt',
			'Digital'               => 'Digital Treasure Hunt',
			'GPS Based'             => 'GPS Based Treasure Hunt',
			'AI Powered'            => 'AI Powered Treasure Hunt',
			'Puzzle Hunt'           => 'Puzzle Hunt',
			'Escape Room Outdoor'   => 'Escape Room Outdoor',
			'Kids'                  => 'Kids Treasure Hunt',
			'Teen'                  => 'Teen Treasure Hunt',
			'CSR'                   => 'CSR Treasure Hunt',
			'Customized'            => 'Customized Treasure Hunt',
			'Ancient City'          => 'Ancient City',
		),
		// About dropdown "Read more:" (the first 4 are also the About page's "How we work" links).
		'approach'       => array( 'Gamification Expertise|gamification-expertise-bangkok', 'Lean Management|lean-management-and-customer-centric-approach', 'Why We Stand Out|why-we-stand-out-bangkok-treasure-hunt-experience', 'Sustainability|sustainable-treasure-hunt-bangkok', 'Hunt vs. Escape Room|hunt-vs-escape-room' ),
	);
}

/**
 * Pages of a list of labels (published pages only, the missing ones left
 * out): [page, label].
 *
 * @param string[] $labels Labels ("Label|other-slug").
 * @return array<int,array{page:WP_Post,label:string}>
 */
function bth_label_pages( $labels ) {
	$out = array();
	foreach ( $labels as $label ) {
		$page = bth_page_by_label( $label );
		if ( $page ) {
			$out[] = array(
				'page'  => $page,
				'label' => strtok( $label, '|' ),
			);
		}
	}
	return $out;
}

/**
 * The location pages (the Locations hub list of the live menu).
 *
 * @return array<int,array{page:WP_Post,label:string}>
 */
function bth_location_pages() {
	return bth_label_pages( bth_hub_live_lists()['locations'] );
}

/**
 * Pages typed in a box, one per line: "page | label shown" (the page: its
 * title, slug, URL or ID; the label is optional).
 *
 * @param string $text Field value.
 * @return array<int,array{page:WP_Post,label:string}>
 */
function bth_page_lines( $text ) {
	$out  = array();
	$seen = array();
	foreach ( bth_lines( (string) $text ) as $line ) {
		$parts = array_map( 'trim', explode( ' | ', $line, 2 ) );
		$ref   = $parts[0];
		if ( ctype_digit( $ref ) ) {
			$page = get_post( (int) $ref );
			$page = $page && 'page' === $page->post_type && 'publish' === $page->post_status ? $page : null;
		} elseif ( preg_match( '#^(?:https?:)?/#', $ref ) ) {
			$page = bth_link_page( 0 === strpos( $ref, '/' ) ? home_url( $ref ) : $ref );
		} else {
			$page = bth_page_by_label( $ref );
		}
		if ( ! $page || isset( $seen[ $page->ID ] ) ) {
			continue;
		}
		$seen[ $page->ID ] = true;
		$out[]             = array(
			'page'  => $page,
			'label' => '' !== ( $parts[1] ?? '' ) ? $parts[1] : bth_page_label( $page ),
		);
	}
	return $out;
}

/**
 * A page's title as typed in a box line (its name, decoded).
 *
 * @param WP_Post $page Page.
 * @return string
 */
function bth_page_line_name( $page ) {
	return html_entity_decode( wp_strip_all_tags( $page->post_title ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Keyword pages by activity (Part 3 mapping): the hunt-type pages (All
 * treasure hunts list) whose related activities (Related activity box,
 * else the suggestion) include it, and the location pages a keyword rule
 * points to an activity (Chinatown → Chinatown Scavenger Hunt).
 *
 * @return array<int,int[]> Activity ID => page IDs.
 */
function bth_keyword_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map  = array();
	$hubs = bth_hubs();
	$ids  = isset( $hubs['treasure-hunts'] ) ? wp_list_pluck( $hubs['treasure-hunts']['members'], 'ID' ) : bth_hub_live_match( 'treasure-hunts' )['ids'];
	foreach ( $ids as $id ) {
		$page = get_post( $id );
		if ( ! $page || bth_is_category_page( $page ) || bth_is_activity_page( $page ) ) {
			continue;
		}
		foreach ( bth_keyword_activities( $page ) as $activity ) {
			$map[ $activity['id'] ][] = (int) $page->ID;
		}
	}
	foreach ( bth_location_pages() as $item ) {
		foreach ( bth_keyword_suggest( $item['page'], true ) as $slug ) {
			$activity = bth_activity_by_slug( $slug );
			if ( $activity ) {
				$map[ $activity['id'] ][] = (int) $item['page']->ID;
			}
		}
	}
	return $map;
}

/**
 * The prefill of an activity's side box, as box lines (page names).
 *
 * - where: the location pages its areas name (Klong Toey → Khlong Toei,
 *   Chinatown, Pak Khlong Talat / Golden Mount → Old Town Bangkok, Chao
 *   Phraya → Riverside, Sukhumvit Area → Sukhumvit);
 * - popular: Corporate Event + Team Building; + Adult Birthday, Bachelor
 *   and Bachelorette Party for half-day trails and night hunts; + Kids
 *   Birthday and School Activity for the Kids Amazing Race; + Large Group
 *   (100+) when the prices go to 101–200;
 * - read_more: its keyword pages (bth_keyword_map()).
 *
 * @param array  $activity Activity.
 * @param string $field    where|popular|read_more.
 * @return string
 */
function bth_side_default( $activity, $field ) {
	$lines = array();
	if ( 'where' === $field ) {
		$text  = implode( ' ', array_merge( array( $activity['area'] ), wp_list_pluck( $activity['versions'], 'area' ), wp_list_pluck( $activity['versions'], 'label' ) ) );
		$rules = array(
			'/kh?lo?ng[\s-]?toe?[iy]/i'          => 'Khlong Toei|klong-toey',
			'/chinatown|yaowarat/i'              => 'Chinatown',
			'/pak\s+khlong\s+talat|golden\s+mount/i' => 'Old Town Bangkok',
			'/chao\s+phraya/i'                   => 'Riverside',
			'/sukhumvit(?:\s+(?:24|area))?/i'    => 'Sukhumvit',
		);
		foreach ( $rules as $re => $label ) {
			if ( preg_match( $re, $text ) ) {
				$lines[] = $label;
			}
		}
	} elseif ( 'popular' === $field ) {
		$lines    = array( 'Corporate Event', 'Team Building' );
		$category = bth_activity_category( $activity );
		$cat      = $category ? $category['slug'] : '';
		$half     = 'amazing-race' === $cat && preg_grep( '/half\s+day/i', wp_list_pluck( $activity['versions'], 'duration' ) );
		if ( $half || 'night-hunts' === $cat ) {
			$lines = array_merge( $lines, array( 'Adult Birthday', 'Bachelor Party', 'Bachelorette Party' ) );
		}
		if ( 'kids-amazing-race' === $activity['slug'] ) {
			$lines = array_merge( $lines, array( 'Kids Birthday', 'School Activity' ) );
		}
		if ( $activity['max_group'] >= 200 ) {
			$lines[] = 'Large Group (100+)';
		}
	} else {
		$where = wp_list_pluck( wp_list_pluck( bth_page_lines( bth_side_default( $activity, 'where' ) ), 'page' ), 'ID' );
		foreach ( bth_keyword_map()[ $activity['id'] ] ?? array() as $id ) {
			if ( ! in_array( $id, array_map( 'intval', $where ), true ) ) {
				$lines[] = bth_page_line_name( get_post( $id ) );
			}
		}
	}
	// As box lines: the page's own title when found (the box resolves titles).
	$out = array();
	foreach ( array_unique( $lines ) as $line ) {
		$page  = false !== strpos( $line, '|' ) || 'read_more' !== $field ? bth_page_by_label( $line ) : null;
		$out[] = $page ? bth_page_line_name( $page ) : $line;
	}
	return implode( "\n", array_unique( $out ) );
}

/**
 * Meta keys of the side box fields.
 *
 * @return array<string,string>
 */
function bth_side_keys() {
	return array(
		'where'     => '_bth_side_where',
		'popular'   => '_bth_side_popular',
		'read_more' => '_bth_side_read_more',
	);
}

/**
 * An activity's side box text: saved in the Activity box, else the prefill.
 *
 * @param array  $activity Activity.
 * @param string $field    where|popular|read_more.
 * @return string
 */
function bth_side_text( $activity, $field ) {
	$key = bth_side_keys()[ $field ];
	return metadata_exists( 'post', $activity['id'], $key ) ? (string) get_post_meta( $activity['id'], $key, true ) : bth_side_default( $activity, $field );
}

/**
 * An activity's side box: [where, popular, read_more] page links.
 *
 * @param array $activity Activity.
 * @return array<string,array<int,array{page:WP_Post,label:string}>>
 */
function bth_activity_side( $activity ) {
	$out  = array();
	$seen = array();
	foreach ( array_keys( bth_side_keys() ) as $field ) {
		// A page shows once (Chinatown: in "Where", not again in "Read more").
		$out[ $field ] = array_values(
			array_filter(
				bth_page_lines( bth_side_text( $activity, $field ) ),
				static function ( $link ) use ( &$seen ) {
					if ( isset( $seen[ $link['page']->ID ] ) ) {
						return false;
					}
					$seen[ $link['page']->ID ] = true;
					return true;
				}
			)
		);
	}
	return $out;
}

/**
 * The About dropdown: columns of [label, detail, URL], then "Our approach"
 * pages. Missing pages are left out.
 *
 * @return array{columns:array<string,array>,approach:array,url:string}
 */
function bth_about_menu() {
	static $menu = null;
	if ( null !== $menu ) {
		return $menu;
	}
	$hubs  = bth_hubs();
	$page  = static function ( $slug ) {
		$found = bth_page_by_slug( $slug );
		return $found ? get_permalink( $found ) : '';
	};
	$count = static function ( $slug ) use ( $hubs ) {
		return isset( $hubs[ $slug ] ) ? count( $hubs[ $slug ]['members'] ) : 0;
	};
	$hunts = $count( 'treasure-hunts' );
	$areas = $count( 'locations' );
	$cols  = array(
		__( 'Who we are', 'bth' )     => array(
			array( __( 'About us', 'bth' ), __( 'Our story & team', 'bth' ), bth_about_page_url() ),
			array( __( 'Why choose us', 'bth' ), __( 'What makes our hunts different', 'bth' ), $page( 'why-choose-us' ) ),
			array( __( 'How it works', 'bth' ), __( 'From quote to game day', 'bth' ), $page( 'how-it-works' ) ),
		),
		__( 'Explore', 'bth' )        => array(
			/* translators: %d: number of hunt types. */
			array( __( 'All treasure hunts', 'bth' ), $hunts ? sprintf( __( '%d hunt types', 'bth' ), $hunts ) : '', isset( $hubs['treasure-hunts'] ) ? get_permalink( $hubs['treasure-hunts']['page'] ) : '' ),
			array( __( 'Occasions', 'bth' ), __( 'Corporate & private groups', 'bth' ), isset( $hubs['by-event'] ) ? get_permalink( $hubs['by-event']['page'] ) : '' ),
			/* translators: %d: number of areas. */
			array( __( 'Locations', 'bth' ), $areas ? sprintf( __( '%d areas of Bangkok', 'bth' ), $areas ) : '', isset( $hubs['locations'] ) ? get_permalink( $hubs['locations']['page'] ) : '' ),
		),
		__( 'Read & contact', 'bth' ) => array(
			array( __( 'Blog', 'bth' ), __( 'Guides & ideas', 'bth' ), bth_blog_url() ),
			array( __( 'Contact', 'bth' ), __( 'Get a quote or ask a question', 'bth' ), bth_contact_page_url() ),
		),
	);
	foreach ( $cols as $title => $links ) {
		$cols[ $title ] = array_values(
			array_filter(
				$links,
				static function ( $link ) {
					return '' !== $link[2];
				}
			)
		);
	}
	$menu = array(
		'columns'  => array_filter( $cols ),
		'approach' => bth_label_pages( bth_nav_lists()['approach'] ),
		'url'      => bth_about_page_url(),
	);
	return $menu;
}

/**
 * The hub page each footer column title links to: Occasions → /corporate/,
 * Private groups → /by-event/, Locations → /locations/.
 *
 * @return array<string,string> Column title => URL.
 */
function bth_footer_hub_links() {
	$hubs = bth_hubs();
	$out  = array();
	foreach ( array( 'corporate' => __( 'Occasions', 'bth' ), 'by-event' => __( 'Private groups', 'bth' ), 'locations' => __( 'Locations', 'bth' ) ) as $slug => $title ) {
		if ( isset( $hubs[ $slug ] ) ) {
			$out[ $title ] = get_permalink( $hubs[ $slug ]['page'] );
		}
	}
	return $out;
}

/**
 * The footer columns: title => links [label, URL] (Hunts, Occasions,
 * Private groups, Locations, Company).
 *
 * @return array<string,array<int,array{0:string,1:string}>>
 */
function bth_footer_columns() {
	static $cols = null;
	if ( null !== $cols ) {
		return $cols;
	}
	$pages = static function ( $items ) {
		return array_map(
			static function ( $item ) {
				return array( $item['label'], get_permalink( $item['page'] ) );
			},
			$items
		);
	};
	$hunts = array();
	foreach ( bth_all_categories() as $category ) {
		$hunts[] = array( $category['title'], $category['url'] );
	}
	$hubs = bth_hubs();
	if ( isset( $hubs['treasure-hunts'] ) ) {
		$hunts[] = array( __( 'All treasure hunts', 'bth' ), get_permalink( $hubs['treasure-hunts']['page'] ) );
	}
	$company = array( array( __( 'About us', 'bth' ), bth_about_page_url() ) );
	foreach ( array( 'Why choose us|why-choose-us', 'How it works|how-it-works', 'Hunt vs. Escape Room|hunt-vs-escape-room' ) as $label ) {
		$found     = bth_page_by_label( $label );
		$company[] = array( strtok( $label, '|' ), $found ? get_permalink( $found ) : ( 'How it works|how-it-works' === $label ? home_url( '/#how' ) : '' ) );
	}
	$company[] = array( __( 'Blog', 'bth' ), bth_blog_url() );
	$company[] = array( __( 'Contact', 'bth' ), bth_contact_page_url() );
	$lists     = bth_nav_lists();
	$cols      = array(
		__( 'Hunts', 'bth' )          => $hunts,
		__( 'Occasions', 'bth' )      => $pages( bth_label_pages( $lists['occasions'] ) ),
		__( 'Private groups', 'bth' ) => $pages( bth_label_pages( $lists['private'] ) ),
		__( 'Locations', 'bth' )      => $pages( bth_location_pages() ),
		__( 'Company', 'bth' )        => array_values(
			array_filter(
				$company,
				static function ( $link ) {
					return '' !== $link[1];
				}
			)
		),
	);
	return array_filter( $cols );
}

/**
 * Where each page is linked by the theme (menu, footer, homepage, hub
 * pages, activity side boxes, About page): page ID => places.
 *
 * @return array<int,string[]>
 */
function bth_link_places() {
	$places = array();
	$add    = static function ( $page_or_url, $place ) use ( &$places ) {
		$page = $page_or_url instanceof WP_Post ? $page_or_url : ( '' !== (string) $page_or_url ? bth_link_page( (string) $page_or_url ) : null );
		if ( $page ) {
			$places[ (int) $page->ID ][ $place ] = true;
		}
	};
	$menu   = __( 'menu', 'bth' );
	foreach ( bth_menu_data() as $item ) {
		$add( get_post( $item['category']['id'] ), $menu );
		foreach ( $item['columns'] as $links ) {
			foreach ( $links as $link ) {
				if ( ! empty( $link['id'] ) ) {
					$add( get_post( $link['id'] ), $menu );
				}
			}
		}
		foreach ( $item['read_more'] as $link ) {
			$add( $link['page'], $menu );
		}
	}
	$about = bth_about_menu();
	foreach ( $about['columns'] as $links ) {
		foreach ( $links as $link ) {
			$add( $link[2], $menu );
		}
	}
	foreach ( $about['approach'] as $link ) {
		$add( $link['page'], $menu );
	}
	foreach ( bth_footer_columns() as $links ) {
		foreach ( $links as $link ) {
			$add( $link[1], __( 'footer', 'bth' ) );
		}
	}
	foreach ( bth_footer_hub_links() as $url ) {
		$add( $url, __( 'footer', 'bth' ) );
	}
	$home = __( 'homepage', 'bth' );
	foreach ( bth_home_lists() as $items ) {
		foreach ( $items as $item ) {
			$add( $item['page'], $home );
		}
	}
	foreach ( bth_hubs() as $hub ) {
		foreach ( $hub['members'] as $member ) {
			/* translators: %s: hub name. */
			$add( $member, sprintf( __( 'hub page %s', 'bth' ), $hub['label'] ) );
		}
	}
	foreach ( bth_all_activities() as $activity ) {
		foreach ( bth_activity_side( $activity ) as $links ) {
			foreach ( $links as $link ) {
				$add( $link['page'], __( 'activity pages', 'bth' ) );
			}
		}
	}
	foreach ( bth_about_links() as $page ) {
		$add( $page, __( 'About page', 'bth' ) );
	}
	foreach ( bth_about_read_more() as $page ) {
		$add( $page, __( 'About page', 'bth' ) );
	}
	return array_map( 'array_keys', $places );
}

/**
 * The pages of the About page's "Read more →" links (the first 4 of the
 * About dropdown's "Read more:": Gamification Expertise, Lean Management,
 * Why We Stand Out, Sustainability). The About page is their hub.
 *
 * @return WP_Post[]
 */
function bth_about_read_more() {
	return wp_list_pluck( bth_label_pages( array_slice( bth_nav_lists()['approach'], 0, 4 ) ), 'page' );
}

/**
 * The homepage lists: occasions (cards), locations, ideas (pills).
 *
 * @return array<string,array<int,array{page:WP_Post,label:string,line?:string}>>
 */
function bth_home_lists() {
	static $lists = null;
	if ( null !== $lists ) {
		return $lists;
	}
	$nav       = bth_nav_lists();
	$occasions = array();
	foreach ( $nav['home_occasions'] as $label => $line ) {
		$page = bth_page_by_label( $label );
		if ( $page ) {
			$excerpt     = has_excerpt( $page ) ? wp_strip_all_tags( get_the_excerpt( $page ) ) : '';
			$occasions[] = array(
				'page'  => $page,
				'label' => $label,
				'line'  => '' !== $excerpt ? wp_trim_words( $excerpt, 10 ) : $line,
			);
		}
	}
	$ideas = array();
	foreach ( $nav['ideas'] as $label => $title ) {
		$page = bth_page_by_label( $title );
		if ( $page ) {
			$ideas[] = array(
				'page'  => $page,
				'label' => $label,
			);
		}
	}
	$lists = array(
		'occasions' => $occasions,
		'locations' => bth_location_pages(),
		'ideas'     => $ideas,
	);
	return $lists;
}

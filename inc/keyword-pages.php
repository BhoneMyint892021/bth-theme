<?php
/**
 * Keyword pages and hubs: the old SEO pages kept at their URL.
 *
 * - Hubs: /treasure-hunts/ (All hunts template), /by-event/, /corporate/,
 *   /locations/ (Hub page template). A hub's pages: the list typed in its
 *   "Hub box" when there is one, else the list of the live site's menu
 *   (bth_hub_live_lists(): the old menu was an Elementor header, not an
 *   Appearance → Menus menu), else the sub-items under it in an old menu,
 *   else its child pages. Live-menu items are matched by page title first,
 *   then slug (published pages only); the ones not found are listed in
 *   Tools → BTH import and in the Hub box.
 * - Keyword page (template): breadcrumb Home / hub / page, the converted
 *   text, its questions, "Book this hunt" with its related activities
 *   (sidebar box "Related activity"; suggested from the slug and title),
 *   3 other pages of the same hub.
 * - Activity pages link to their keyword pages in their side box
 *   (inc/navigation.php).
 * - [bth_video id="…"]: the click-to-play YouTube box (used by converted
 *   pages).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The hubs: slug => label (menu, footer, breadcrumbs).
 *
 * @return array<string,string>
 */
function bth_hub_slugs() {
	return array(
		'treasure-hunts' => __( 'All treasure hunts', 'bth' ),
		'by-event'       => __( 'By event', 'bth' ),
		'corporate'      => __( 'Corporate', 'bth' ),
		'locations'      => __( 'Locations', 'bth' ),
	);
}

/**
 * The pages of each hub as in the live site's menu (labels, as shown
 * there; "Label|other-slug" when the slug differs), plus "about" (not a
 * hub: the About page's "Learn more" list and the footer's Company column).
 *
 * @return array<string,string[]>
 */
function bth_hub_live_lists() {
	return array(
		'treasure-hunts' => array( 'Amazing Race', 'Ancient City', 'Scavenger Hunt', 'Detective Hunt', 'Puzzle Hunt', 'Adventure Challenge', 'City Exploration Game', 'CSR Treasure Hunt', 'Customized Treasure Hunt', 'Indoor Treasure Hunt', 'Outdoor Treasure Hunt', 'Digital Treasure Hunt', 'GPS Based Treasure Hunt', 'AI Powered Treasure Hunt', 'Cultural Treasure Hunt', 'Sport Treasure Hunt', 'Canal Boat Race Treasure Hunt', 'River Boat Race Treasure Hunt', 'Night Time Treasure Hunt', 'Gastronomic Treasure Hunt', 'Kids Treasure Hunt', 'Teen Treasure Hunt', 'Escape Room Outdoor' ),
		'by-event'       => array( 'Team Building', 'Corporate Event', 'Kids Birthday', 'Adult Birthday', 'Bachelor Party', 'Bachelorette Party', 'School Activity', 'Friends & Private Groups' ),
		'corporate'      => array( 'Leadership Development', 'Communication & Collaboration', 'Icebreaker Hunts', 'CSR Gamified Events', 'Large Group (100+)', 'Hybrid & Conference' ),
		'locations'      => array( 'Sukhumvit', 'Silom', 'Riverside', 'Chinatown', 'Khlong Toei|klong-toey', 'Old Town Bangkok', 'Lumpini Park', 'Asiatique', 'Shopping Mall' ),
		'about'          => array( 'Lean Management|lean-management-and-customer-centric-approach', 'Gamification Expertise|gamification-expertise-bangkok', 'Why We Stand Out|why-we-stand-out-bangkok-treasure-hunt-experience', 'Sustainability|sustainable-treasure-hunt-bangkok', 'Hunt vs. Escape Room|hunt-vs-escape-room' ),
	);
}

/**
 * A published page by a menu label: the same title first ("Hybrid &amp;
 * Conference" = "Hybrid & Conference"; with two such pages, the one whose
 * slug matches, else a top-level one), then the slug of the label, then
 * the other slugs given after "|".
 *
 * @param string $label "Label" or "Label|other-slug|…".
 * @return WP_Post|null
 */
function bth_page_by_label( $label ) {
	static $pages = null;
	if ( null === $pages ) {
		$pages = get_posts(
			array(
				'post_type'              => 'page',
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => array(
					'parent'     => 'ASC',
					'menu_order' => 'ASC',
					'ID'         => 'ASC',
				),
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
	}
	$parts = array_map( 'trim', explode( '|', (string) $label ) );
	$key   = sanitize_title( html_entity_decode( array_shift( $parts ), ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $key ) {
		return null;
	}
	$slugs  = array_merge( array( $key ), array_map( 'sanitize_title', $parts ) );
	$titled = array();
	foreach ( $pages as $page ) {
		if ( sanitize_title( html_entity_decode( wp_strip_all_tags( $page->post_title ), ENT_QUOTES, 'UTF-8' ) ) === $key ) {
			$titled[] = $page;
		}
	}
	foreach ( $titled as $page ) {
		if ( in_array( $page->post_name, $slugs, true ) ) {
			return $page; // Two pages with that title: the one with the matching slug.
		}
	}
	if ( $titled ) {
		return $titled[0];
	}
	foreach ( $slugs as $slug ) {
		foreach ( $pages as $page ) {
			if ( $page->post_name === $slug ) {
				return $page;
			}
		}
	}
	return null;
}

/**
 * A list of the live site's menu, matched to pages.
 *
 * @param string $key Hub slug or "about".
 * @return array{ids:int[],missing:string[]}
 */
function bth_hub_live_match( $key ) {
	$out = array(
		'ids'     => array(),
		'missing' => array(),
	);
	foreach ( bth_hub_live_lists()[ $key ] ?? array() as $label ) {
		$page = bth_page_by_label( $label );
		if ( $page ) {
			$out['ids'][] = (int) $page->ID;
			bth_page_label( $page, strtok( $label, '|' ) );
		} else {
			$out['missing'][] = strtok( $label, '|' );
		}
	}
	$out['ids'] = array_values( array_unique( $out['ids'] ) );
	return $out;
}

/**
 * A page's name in menus and lists: its label in the live site's menu
 * ("Communication & Collaboration" for the page titled "Comm. &
 * Collaboration"), else its title.
 *
 * @param WP_Post     $page  Page.
 * @param string|null $label Label to remember (used by bth_hub_live_match()).
 * @return string
 */
function bth_page_label( $page, $label = null ) {
	static $labels = array();
	if ( null !== $label ) {
		$labels[ (int) $page->ID ] = $label;
		return $label;
	}
	return $labels[ (int) $page->ID ] ?? wp_strip_all_tags( get_the_title( $page ) );
}

/**
 * The About-us pages of the live menu (About "Learn more", footer Company
 * column): published pages, in menu order.
 *
 * @return WP_Post[]
 */
function bth_about_links() {
	return array_values( array_filter( array_map( 'get_post', bth_hub_live_match( 'about' )['ids'] ) ) );
}

/**
 * The published hub pages: [page, label, members] by slug.
 *
 * @return array<string,array{page:WP_Post,label:string,members:WP_Post[]}>
 */
function bth_hubs() {
	static $hubs = null;
	if ( null !== $hubs ) {
		return $hubs;
	}
	$hubs = array();
	foreach ( bth_hub_slugs() as $slug => $label ) {
		$page = bth_page_by_slug( $slug );
		if ( $page && 0 === (int) $page->post_parent ) {
			$hubs[ $slug ] = array(
				'page'    => $page,
				'label'   => $label,
				'members' => bth_hub_members( $page ),
			);
		}
	}
	return $hubs;
}

/**
 * Where a hub's pages come from: "list" (Hub box), "live" (the live
 * site's menu, bth_hub_live_lists()), "menu" (old menu sub-items) or
 * "children" (child pages).
 *
 * @param WP_Post $hub Hub page.
 * @return array{source:string,ids:int[],missing?:string[]}
 */
function bth_hub_member_ids( $hub ) {
	// 1. The list typed in the Hub box (slugs, URLs or IDs, one per line).
	$ids = array();
	foreach ( bth_lines( (string) get_post_meta( $hub->ID, '_bth_hub_pages', true ) ) as $line ) {
		if ( ctype_digit( $line ) ) {
			$ids[] = (int) $line;
			continue;
		}
		$page = false !== strpos( $line, '/' ) ? bth_link_page( 0 === strpos( $line, 'http' ) ? $line : home_url( '/' . trim( $line, '/' ) . '/' ) ) : bth_page_by_slug( sanitize_title( $line ) );
		if ( $page ) {
			$ids[] = (int) $page->ID;
		}
	}
	if ( $ids ) {
		return array(
			'source' => 'list',
			'ids'    => $ids,
		);
	}
	// 2. The list of the live site's menu.
	$live = bth_hub_live_match( $hub->post_name );
	if ( $live['ids'] ) {
		return array(
			'source'  => 'live',
			'ids'     => $live['ids'],
			'missing' => $live['missing'],
		);
	}
	// 3. The sub-items under the hub in an old menu.
	foreach ( wp_get_nav_menus() as $menu ) {
		$items  = (array) wp_get_nav_menu_items( $menu->term_id );
		$parent = 0;
		foreach ( $items as $item ) {
			if ( 'post_type' === $item->type && (int) $item->object_id === (int) $hub->ID ) {
				$parent = (int) $item->ID;
				break;
			}
		}
		if ( ! $parent ) {
			continue;
		}
		foreach ( $items as $item ) {
			if ( (int) $item->menu_item_parent === $parent && 'post_type' === $item->type && 'page' === $item->object ) {
				$ids[] = (int) $item->object_id;
			}
		}
		if ( $ids ) {
			return array(
				'source' => 'menu',
				'ids'    => $ids,
			);
		}
	}
	// 4. Its child pages.
	$children = get_pages(
		array(
			'hierarchical' => false,
			'parent'      => $hub->ID,
			'post_status' => 'publish',
			'sort_column' => 'menu_order,post_title',
		)
	);
	return array(
		'source' => 'children',
		'ids'    => wp_list_pluck( $children, 'ID' ),
	);
}

/**
 * A hub's published pages. A list (Hub box, live menu) keeps every page it
 * names (the "Amazing Race" item is the category page now); old-menu
 * sub-items and child pages leave the activity / category pages out.
 *
 * @param WP_Post $hub Hub page.
 * @return WP_Post[]
 */
function bth_hub_members( $hub ) {
	$out    = array();
	$source = bth_hub_member_ids( $hub );
	$listed = in_array( $source['source'], array( 'list', 'live' ), true );
	foreach ( $source['ids'] as $id ) {
		$page = get_post( $id );
		if ( $page && 'page' === $page->post_type && 'publish' === $page->post_status && (int) $page->ID !== (int) $hub->ID && ( $listed || ( ! bth_is_activity_page( $page ) && ! bth_is_category_page( $page ) ) ) ) {
			$out[ $page->ID ] = $page;
		}
	}
	return array_values( $out );
}

/**
 * The hub a page belongs to (the first one listing it), or null.
 *
 * @param int $page_id Page ID.
 * @return array|null Hub (bth_hubs()).
 */
function bth_page_hub( $page_id ) {
	foreach ( bth_hubs() as $hub ) {
		foreach ( $hub['members'] as $member ) {
			if ( (int) $member->ID === (int) $page_id ) {
				return $hub;
			}
		}
	}
	return null;
}

/**
 * Suggested activities for a keyword page, from words in its slug and
 * title (the first rule that matches; Ultimate Trail when none does).
 *
 * @param WP_Post $page   Page.
 * @param bool    $strict No Ultimate Trail when no rule matches.
 * @return string[] Activity slugs.
 */
function bth_keyword_suggest( $page, $strict = false ) {
	$text  = strtolower( $page->post_name . ' ' . sanitize_title( $page->post_title ) );
	$rules = array(
		'/chinatown|yaowarat/'                        => array( 'chinatown-scavenger-hunt' ),
		'/kh?lo?ng-?toe?y|khlong-toei/'               => array( 'klong-toey-scavenger-hunt' ),
		'/gastronom|gastro|food/'                     => array( 'gastro-trail' ),
		'/night/'                                     => array( 'night-trail', 'night-food-tuk-tuk' ),
		'/(?:^|[- ])(?:gps|digital|ai)(?:[- ]|$)/'    => array( 'gps-hunt' ),
		'/canal/'                                     => array( 'canal-boat-race', 'chao-phraya-boat-race' ),
		'/boat|river/'                                => array( 'chao-phraya-boat-race', 'canal-boat-race' ),
		'/cultur/'                                    => array( 'cultural-trail' ),
		'/sport/'                                     => array( 'sport-trail' ),
		'/(?:^|[- ])(?:kids?|teens?|children)(?:[- ]|$)/' => array( 'kids-amazing-race' ),
		'/escape.*outdoor|outdoor.*escape/'           => array( 'detective-dash', 'classic-escape-room' ),
		'/escape|puzzle|indoor/'                      => array( 'classic-escape-room', 'detective-dash' ),
		'/ancient/'                                   => array( 'ancient-city-scavenger-hunt' ),
		'/custom|csr/'                                => array( 'custom-amazing-race' ),
	);
	foreach ( $rules as $re => $slugs ) {
		if ( preg_match( $re, $text ) ) {
			return $slugs;
		}
	}
	return $strict ? array() : array( 'ultimate-trail' );
}

/**
 * The related activities of a keyword page: the ones chosen in its
 * "Related activity" box, else the suggestion (up to 2, published).
 *
 * @param WP_Post $page Page.
 * @return array[] Activities (bth_get_activity()).
 */
function bth_keyword_activities( $page ) {
	$ids = array_map( 'intval', (array) get_post_meta( $page->ID, '_bth_related_activity' ) );
	$out = array();
	foreach ( $ids as $id ) {
		$activity = 'publish' === get_post_status( $id ) ? bth_get_activity( $id ) : null;
		if ( $activity ) {
			$out[ $activity['id'] ] = $activity;
		}
	}
	if ( ! $out ) {
		foreach ( bth_keyword_suggest( $page ) as $slug ) {
			$activity = bth_activity_by_slug( $slug );
			if ( $activity ) {
				$out[ $activity['id'] ] = $activity;
			}
		}
	}
	return array_slice( array_values( $out ), 0, 2 );
}

/**
 * Does Rank Math already print a FAQ schema on this page (a FAQPage schema
 * in its Schema tab, or its FAQ block in the text)?
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function bth_rank_math_has_faq( $post_id ) {
	foreach ( (array) get_post_meta( $post_id ) as $key => $values ) {
		if ( 0 === strpos( (string) $key, 'rank_math_schema_' ) && false !== stripos( implode( ' ', array_map( 'maybe_serialize', (array) $values ) ), 'FAQPage' ) ) {
			return true;
		}
	}
	return false !== strpos( (string) get_post_field( 'post_content', $post_id ), 'wp:rank-math/faq-block' );
}

/**
 * Prints a FAQPage schema (JSON-LD) for questions shown on the page.
 *
 * @param array<int,array{0:string,1:string}> $items Questions and answers.
 */
function bth_faq_schema( $items ) {
	if ( ! $items ) {
		return;
	}
	$schema = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array(),
	);
	foreach ( $items as $item ) {
		$schema['mainEntity'][] = array(
			'@type'          => 'Question',
			'name'           => $item[0],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $item[1],
			),
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}

/**
 * A page card (hub pages, "More on this topic"): photo, title, one line.
 *
 * @param WP_Post $page Page.
 */
function bth_page_card( $page ) {
	$text = bth_post_excerpt( $page, 18 );
	?>
	<li>
		<a class="page-card" href="<?php echo esc_url( get_permalink( $page ) ); ?>">
			<?php bth_card_photo( (int) get_post_thumbnail_id( $page ), '(min-width: 1240px) 390px, (min-width: 700px) 45vw, 92vw', 'page-card__media' ); ?>
			<span class="page-card__body">
				<span class="page-card__title"><?php echo esc_html( bth_page_label( $page ) ); ?></span>
				<?php if ( '' !== $text ) : ?>
					<span class="page-card__text"><?php echo esc_html( $text ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	</li>
	<?php
}

add_shortcode( 'bth_video', 'bth_video_shortcode' );
/**
 * [bth_video id="Hqpuh6XezR0" title="…"]: the click-to-play YouTube box.
 *
 * @param array $atts Attributes.
 * @return string
 */
function bth_video_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'    => '',
			'title' => '',
		),
		$atts
	);
	if ( ! preg_match( '/^[A-Za-z0-9_-]{6,20}$/', (string) $atts['id'] ) ) {
		return '';
	}
	ob_start();
	echo '<div class="prose-video">';
	get_template_part(
		'template-parts/video',
		null,
		array(
			'id'    => $atts['id'],
			'title' => '' !== $atts['title'] ? $atts['title'] : wp_strip_all_tags( get_the_title() ),
		)
	);
	echo '</div>';
	return (string) ob_get_clean();
}

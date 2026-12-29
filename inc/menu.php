<?php
/**
 * Header menu (approved design menu-v3.html: the menu is only services and
 * prices): one dropdown per published category page (by menu order), then
 * About, then the "Get a quote" button.
 *
 * Each category dropdown: 3 columns of its activities (the Activity box
 * "Menu column", by menu order; a cross-listed activity has its own
 * column there: "Outdoor; escape-rooms: Outdoor version"), each link with
 * its name ("Menu name", else the title; per category too: Detective Dash
 * is "Outdoor Escape Game" in the Escape Room dropdown only), one detail
 * line ("Menu meta", same per-category values) and its "from" price (the lowest price per
 * person, the biggest group's; "On request" in grey when there is none). An activity with "List its versions in the
 * menu" shows one link per version (the version's menu name / detail line,
 * else "Activity – Version" / its length; #version=… opens it). Text-only
 * lines of the Category box ("Menu text lines": Night Hunts "Good to
 * know", GPS Hunt "Good for") are added as columns; a line with a 4th part
 * (a page: title, slug or URL) links to it ("Large groups" → /large-group/). Then "Read more:" (the
 * Category box's keyword pages) and the prices note. On top, a header
 * strip: the category name, "<length range> · <n> trails · from ฿<lowest>
 * + VAT" (bth_menu_summary(), from the activity data) and a "See all … →"
 * button (under 1100px only the button, first in the opened section).
 *
 * About: Who we are · Explore · Read & contact, "Read more:" pages
 * (inc/navigation.php).
 *
 * Under 1100px: the burger opens the menu as a list; a dropdown opens
 * below its button (accordion). Without JavaScript the dropdown names are
 * plain links to the category / About page.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The dropdowns: one per category.
 *
 * @return array<int,array{category:array,columns:array<string,array>,read_more:array}>
 */
function bth_menu_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$data = array();
	foreach ( bth_all_categories() as $category ) {
		$columns = array();
		foreach ( $category['activities'] as $activity ) {
			$column = bth_text( bth_menu_column( $activity, $category['slug'] ) );
			$column = '' !== $column ? $column : $category['title'];
			$label  = bth_text( bth_per_category( $activity['menu_name'], $category['slug'] ) ); // "escape-rooms: Outdoor Escape Game".
			$name   = '' !== $label ? $label : $activity['title'];
			if ( $activity['menu_versions'] && count( $activity['versions'] ) > 1 && ! $activity['pending'] ) {
				foreach ( $activity['versions'] as $version ) {
					$columns[ $column ][] = array(
						'name'  => '' !== bth_text( $version['menu_name'] ) ? $version['menu_name'] : bth_menu_version_name( $name, $version['label'], $column ),
						'meta'  => bth_text( '' !== $version['menu_meta'] ? $version['menu_meta'] : $version['duration'] ),
						/* translators: %s: price. */
						'price' => $version['from'] > 0 ? sprintf( __( 'from %s', 'bth' ), bth_price( $version['from'] ) ) : '',
						'url'   => $activity['url'] . '#version=' . $version['key'],
						'id'    => $activity['id'],
					);
				}
				continue;
			}
			$columns[ $column ][] = array(
				'name'  => $name,
				'meta'  => bth_text( bth_menu_meta( $activity, $category['slug'] ) ),
				'price' => $activity['price_text'],
				'url'   => $activity['url'],
				'id'    => $activity['id'],
			);
		}
		foreach ( $category['menu_notes'] as $note ) {
			$page                  = '' !== $note[3] ? ( bth_page_lines( $note[3] )[0]['page'] ?? null ) : null;
			$columns[ $note[0] ][] = array(
				'name'  => $note[1],
				'meta'  => $note[2],
				'price' => null, // A text line: no price; a link when it names a page.
				'url'   => $page ? get_permalink( $page ) : '',
				'id'    => $page ? (int) $page->ID : 0,
			);
		}
		$data[] = array(
			'category'  => $category,
			'columns'   => $columns,
			'read_more' => bth_page_lines( $category['read_more'] ),
			'summary'   => bth_menu_summary( $category ),
		);
	}
	return $data;
}

/**
 * The header line of a category dropdown: "1 to 4 hours · 5 games · from
 * ฿800 + VAT" — the length range of its activities (their versions, or the
 * length of one without a version), how many, the lowest price per person.
 *
 * @param array $category Category (bth_get_category()).
 * @return string
 */
function bth_menu_summary( $category ) {
	$min  = 0.0;
	$max  = 0.0;
	$full = false;
	foreach ( $category['activities'] as $activity ) {
		$lengths = $activity['versions'] ? wp_list_pluck( $activity['versions'], 'duration' ) : array( $activity['length'] );
		foreach ( $lengths as $length ) {
			list( $lo, $hi, $is_full ) = bth_duration_hours( bth_text( $length ) );
			if ( $is_full ) {
				$full = true; // "Full day (4–5 hours)": a full day, not 4 hours.
				continue;
			}
			if ( $lo > 0 ) {
				$min = $min > 0 ? min( $min, $lo ) : $lo;
				$max = max( $max, $hi );
			}
		}
	}
	$parts = array();
	if ( $full && $min ) {
		/* translators: %s: hours. */
		$parts[] = 1.0 === (float) $min ? __( '1 hour to full day', 'bth' ) : sprintf( __( '%s hours to full day', 'bth' ), bth_hours_text( $min ) );
	} elseif ( $min && $max && $min !== $max ) {
		/* translators: 1: hours, 2: hours. */
		$parts[] = sprintf( __( '%1$s to %2$s hours', 'bth' ), bth_hours_text( $min ), bth_hours_text( $max ) );
	} elseif ( $min ) {
		/* translators: %s: hours. */
		$parts[] = 1.0 === (float) $min ? __( '1 hour', 'bth' ) : sprintf( __( '%s hours', 'bth' ), bth_hours_text( $min ) );
	}
	$count = count( $category['activities'] );
	if ( $count ) {
		$word    = 1 === $count && 's' === substr( $category['count_word'], -1 ) ? substr( $category['count_word'], 0, -1 ) : $category['count_word'];
		$parts[] = $count . ' ' . $word;
	}
	if ( $category['from'] > 0 ) {
		/* translators: %s: price. */
		$parts[] = sprintf( __( 'from %s', 'bth' ), bth_price( $category['from'] ) ) . bth_vat_suffix( true );
	}
	return implode( ' · ', $parts );
}

/**
 * "See all …" of a category dropdown: from its "All …" label ("All
 * Amazing Race trails" → "See all Amazing Race trails"), else its name in
 * the plural ("GPS Hunt" → "See all GPS hunts").
 *
 * @param array $category Category.
 * @return string
 */
function bth_menu_see_all( $category ) {
	$label = trim( (string) $category['all_label'] );
	if ( 0 === stripos( $label, 'all ' ) ) {
		/* translators: %s: e.g. "Amazing Race trails". */
		return sprintf( __( 'See all %s', 'bth' ), substr( $label, 4 ) );
	}
	$words = explode( ' ', $category['title'] );
	$last  = strtolower( array_pop( $words ) );
	$words[] = 's' === substr( $last, -1 ) ? $last : $last . 's';
	/* translators: %s: e.g. "GPS hunts". */
	return sprintf( __( 'See all %s', 'bth' ), implode( ' ', $words ) );
}

/**
 * Name of a version link: the version alone when the column already says
 * which activity it is ("Klong Toey" → "Compact"), "Night Food Tuk Tuk +
 * Dinner" for an add-on, else "Boat Race – Canals".
 *
 * @param string $title  Activity (menu) name.
 * @param string $label  Version label.
 * @param string $column Column title.
 * @return string
 */
function bth_menu_version_name( $title, $label, $column ) {
	if ( '' !== $column && false !== stripos( $title, $column ) ) {
		return $label;
	}
	if ( 0 === strpos( $label, '+' ) ) {
		return $title . ' ' . $label;
	}
	return $title . ' – ' . $label;
}

/**
 * Prints one link (or text line) of a dropdown column.
 *
 * @param array $link    name, meta, price (null = a text line), url, id.
 * @param int   $current Current page ID.
 */
function bth_menu_link( $link, $current ) {
	$text = '<span class="mega__text"><span class="mega__name">' . esc_html( $link['name'] ) . '</span>' . ( '' !== $link['meta'] ? '<span class="mega__meta">' . esc_html( $link['meta'] ) . '</span>' : '' ) . '</span>';
	if ( '' === $link['url'] ) {
		echo '<li><span class="mega__link mega__link--text">' . $text . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		return;
	}
	$price = '';
	if ( null !== $link['price'] ) {
		$price = '' !== $link['price'] ? '<span class="mega__price">' . esc_html( $link['price'] ) . '</span>' : '<span class="mega__price mega__price--ask">' . esc_html__( 'On request', 'bth' ) . '</span>';
	}
	printf(
		'<li><a class="mega__link%5$s" href="%1$s"%2$s>%3$s%4$s</a></li>',
		esc_url( $link['url'] ),
		$link['id'] && $current === $link['id'] && false === strpos( $link['url'], '#' ) ? ' aria-current="page"' : '',
		$text, // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		$price, // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		null === $link['price'] ? ' mega__link--page' : '' // A text line linked to a page ("Large groups" → /large-group/).
	);
}

add_action( 'init', 'bth_menu_notes_link_update' );
/**
 * One time per link (client, Nov 2026): a GPS Hunt "Menu text lines" field
 * saved before the lines could link gets the links of the default lines
 * ("Large groups" → /large-group/, "Malls & big venues" → /shopping-mall/;
 * a saved field wins over the default). Only those lines, only when they
 * have no page yet; the field stays editable in the Category box.
 */
function bth_menu_notes_link_update() {
	// Option flag => [the line without a page (regex), its page].
	$links = array(
		'bth_menu_notes_large_group_2026_11'   => array( '/^(\s*Good for\s*\|\s*Large groups\s*\|\s*Many teams at the same time)\s*$/mi', '/large-group/' ),
		'bth_menu_notes_shopping_mall_2026_11' => array( '/^(\s*Good for\s*\|\s*Malls &(?:amp;)? big venues\s*\|\s*Indoor or outdoor)\s*$/mi', '/shopping-mall/' ),
	);
	foreach ( array_keys( $links ) as $flag ) {
		if ( get_option( $flag ) ) {
			unset( $links[ $flag ] ); // Done before.
		}
	}
	if ( ! $links ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_bth_cat_menu_notes', // phpcs:ignore WordPress.DB.SlowDBQuery -- runs once.
		)
	);
	foreach ( $ids as $id ) {
		$text = (string) get_post_meta( $id, '_bth_cat_menu_notes', true );
		$new  = $text;
		foreach ( $links as $link ) {
			$new = (string) preg_replace( $link[0], '$1 | ' . $link[1], $new );
		}
		if ( '' !== $new && $new !== $text ) {
			update_post_meta( $id, '_bth_cat_menu_notes', wp_slash( $new ) );
		}
	}
	foreach ( array_keys( $links ) as $flag ) {
		update_option( $flag, gmdate( 'Y-m-d H:i' ) );
	}
}

/**
 * Prints a dropdown: its button (a plain link without JS) and its panel.
 *
 * @param array $args id, title, url, here, columns (title => links), guides_label, guides ([page, label]), note, all_label,
 *                    head (optional: [summary line, "See all …" label] — the header strip; no "All … →" in the foot then).
 */
function bth_menu_dropdown( $args ) {
	$current = is_singular( 'page' ) ? (int) get_queried_object_id() : 0;
	$panel   = 'mega-' . $args['id'];
	printf(
		'<li class="nav-item nav-item--mega%1$s"><a class="nav-link nojs-only" href="%2$s">%3$s</a><button class="nav-btn js-only" type="button" aria-expanded="false" aria-controls="%4$s">%3$s %5$s</button>',
		$args['here'] ? ' is-current' : '',
		esc_url( $args['url'] ),
		esc_html( $args['title'] ),
		esc_attr( $panel ),
		bth_icon( 'chevron' ) // phpcs:ignore WordPress.Security.EscapeOutput
	);
	echo '<div class="mega" id="' . esc_attr( $panel ) . '" hidden>';
	if ( ! empty( $args['head'] ) ) {
		printf(
			'<div class="container mega__head"><div class="mega__intro"><p class="mega__heading">%1$s</p>%2$s</div><a class="mega__see" href="%3$s">%4$s →</a></div>',
			esc_html( $args['title'] ),
			'' !== $args['head'][0] ? '<p class="mega__summary">' . esc_html( $args['head'][0] ) . '</p>' : '',
			esc_url( $args['url'] ),
			esc_html( $args['head'][1] )
		);
	}
	echo '<div class="container mega__grid">';
	foreach ( $args['columns'] as $title => $links ) {
		echo '<div class="mega__col"><p class="mega__title">' . esc_html( $title ) . '</p><ul class="mega__list">';
		foreach ( $links as $link ) {
			bth_menu_link( $link, $current );
		}
		echo '</ul></div>';
	}
	echo '</div>';
	if ( $args['guides'] ) {
		echo '<div class="container mega__guides"><b>' . esc_html( $args['guides_label'] ) . '</b>';
		foreach ( $args['guides'] as $guide ) {
			printf( '<a href="%1$s"%2$s>%3$s</a>', esc_url( get_permalink( $guide['page'] ) ), $current === (int) $guide['page']->ID ? ' aria-current="page"' : '', esc_html( $guide['label'] ) );
		}
		echo '</div>';
	}
	if ( ! empty( $args['head'] ) ) {
		echo '' !== $args['note'] ? '<div class="container mega__foot"><span>' . esc_html( $args['note'] ) . '</span></div>' : '';
		echo '</div></li>';
		return;
	}
	printf(
		'<div class="container mega__foot"><span>%1$s</span><a href="%2$s">%3$s →</a></div></div></li>',
		esc_html( $args['note'] ),
		esc_url( $args['url'] ),
		esc_html( $args['all_label'] )
	);
}

/**
 * Prints the header navigation.
 */
function bth_header_nav() {
	$current = is_singular( 'page' ) ? (int) get_queried_object_id() : 0;
	$parents = $current ? array_map( 'intval', get_post_ancestors( $current ) ) : array();
	echo '<ul class="nav-list">';
	foreach ( bth_menu_data() as $menu ) {
		$category = $menu['category'];
		bth_menu_dropdown(
			array(
				'id'           => $category['slug'],
				'title'        => $category['title'],
				'url'          => $category['url'],
				'here'         => $current === $category['id'] || in_array( $category['id'], $parents, true ),
				'columns'      => $menu['columns'],
				'guides_label' => __( 'Read more:', 'bth' ),
				'guides'       => $menu['read_more'],
				'note'         => __( 'From = lowest price per person, for the biggest groups.', 'bth' ) . ' ' . ( bth_prices_include_vat() ? __( 'Prices include 7% VAT.', 'bth' ) : __( 'Prices exclude 7% VAT.', 'bth' ) ),
				'all_label'    => $category['all_label'],
				'head'         => array( $menu['summary'], bth_menu_see_all( $category ) ),
			)
		);
	}

	// About: who we are, explore, read & contact; our approach.
	$about = bth_about_menu();
	if ( '' !== $about['url'] || $about['columns'] ) {
		$columns = array();
		$here    = false;
		foreach ( $about['columns'] as $title => $links ) {
			foreach ( $links as $link ) {
				$page                = bth_link_page( $link[2] );
				$here                = $here || ( $page && $current === (int) $page->ID ) || ( $link[2] === bth_blog_url() && bth_is_blog_context() );
				$columns[ $title ][] = array(
					'name'  => $link[0],
					'meta'  => $link[1],
					'price' => null,
					'url'   => $link[2],
					'id'    => $page ? (int) $page->ID : 0,
				);
			}
		}
		foreach ( $about['approach'] as $item ) {
			$here = $here || $current === (int) $item['page']->ID;
		}
		bth_menu_dropdown(
			array(
				'id'           => 'about',
				'title'        => __( 'About', 'bth' ),
				'url'          => '' !== $about['url'] ? $about['url'] : home_url( '/' ),
				'here'         => $here,
				'columns'      => $columns,
				'guides_label' => __( 'Read more:', 'bth' ),
				'guides'       => $about['approach'],
				'note'         => '',
				'all_label'    => __( 'About us', 'bth' ),
			)
		);
	}
	echo '</ul>';
}

<?php
/**
 * Theme supports, menus and front-end clean-up.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'bth_setup' );
/**
 * Registers theme features.
 */
function bth_setup() {
	load_theme_textdomain( 'bth', BTH_DIR . '/languages' );

	// WordPress (and Rank Math) build the <title> tag. Never hard-code it.
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'html5',
		array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	// Customize → Site Identity → Logo. Without one, the text logo with the
	// compass mark is shown (bth_logo()).
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 88,
			'width'       => 240,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
	// No menu locations: the header and footer are built from the pages
	// (approved design menu-v3.html, inc/menu.php, inc/navigation.php).
}

/*
 * Front-end clean-up: things WordPress prints by default that this site
 * does not use. Removing them saves requests and bytes on every page.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Adds a "js" class to <html> as early as possible, so CSS can show the
 * JS-only controls (menu buttons, version buttons, filters) and hide the
 * no-JS fallbacks.
 */
add_action(
	'wp_head',
	static function () {
		echo "<script>document.documentElement.classList.add('js');</script>\n";
	},
	1
);

/**
 * Body classes used by the CSS.
 *
 * @param string[] $classes Existing classes.
 * @return string[]
 */
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( is_page_template( BTH_ACTIVITY_TEMPLATE ) ) {
			$classes[] = 'is-activity-page';
		} elseif ( is_page_template( BTH_CATEGORY_TEMPLATE ) ) {
			$classes[] = 'is-category-page';
		}
		return $classes;
	}
);

/**
 * Is this a blog page?
 *
 * @return bool
 */
function bth_is_blog_context() {
	return is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_date() || is_author();
}

/**
 * Pages of the theme: the first published page using a template.
 *
 * @param string $template Template file.
 * @return WP_Post|null
 */
function bth_page_by_template( $template ) {
	static $pages = array();
	if ( ! array_key_exists( $template, $pages ) ) {
		$found              = get_pages(
			array(
				'hierarchical' => false,
				'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $template, // phpcs:ignore WordPress.DB.SlowDBQuery
				'number'      => 1,
				'post_status' => 'publish',
			)
		);
		$pages[ $template ] = $found ? $found[0] : null;
	}
	return $pages[ $template ];
}

/**
 * URL of the contact ("Get a quote") page: the page using the "Contact
 * page" template, else a page with the slug "contact", else the homepage
 * enquiry section.
 *
 * @return string
 */
function bth_contact_page_url() {
	$page = bth_page_by_template( BTH_CONTACT_TEMPLATE );
	if ( ! $page ) {
		$page = get_page_by_path( 'contact' );
	}
	return $page ? get_permalink( $page ) : home_url( '/#plan' );
}

/**
 * URL of the About page ("About page" template, else slug "about-us" /
 * "about"), or ''.
 *
 * @return string
 */
function bth_about_page_url() {
	$page = bth_page_by_template( BTH_ABOUT_TEMPLATE );
	foreach ( array( 'about-us', 'about' ) as $slug ) {
		if ( ! $page ) {
			$found = get_page_by_path( $slug );
			$page  = $found && 'publish' === $found->post_status ? $found : null;
		}
	}
	return $page ? get_permalink( $page ) : '';
}

/**
 * URL of the blog (the Posts page), or ''.
 *
 * @return string
 */
function bth_blog_url() {
	$id = bth_blog_page_id();
	return $id ? get_permalink( $id ) : '';
}

/**
 * A published page by its slug, at any level (/silom/ or /locations/silom/;
 * a top-level one first), or null.
 *
 * @param string $slug Slug.
 * @return WP_Post|null
 */
function bth_page_by_slug( $slug ) {
	static $cache = array();
	if ( ! array_key_exists( $slug, $cache ) ) {
		$pages          = get_posts(
			array(
				'post_type'      => 'page',
				'name'           => $slug,
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'orderby'        => array(
					'parent' => 'ASC',
					'ID'     => 'ASC',
				),
				'no_found_rows'  => true,
			)
		);
		$cache[ $slug ] = $pages ? $pages[0] : null;
	}
	return $cache[ $slug ];
}

/**
 * "Perfect for…" links: the occasion pages kept from the old site, only the
 * published ones: label => URL.
 *
 * @return array<string,string>
 */
function bth_occasion_links() {
	$pages = array(
		'corporate-event'     => __( 'Corporate events', 'bth' ),
		'csr-gamified-events' => __( 'CSR events', 'bth' ),
		'bachelorette-party'  => __( 'Bachelorette party', 'bth' ),
		'bachelor-party'      => __( 'Bachelor party', 'bth' ),
		'adult-birthday'      => __( 'Adult birthdays', 'bth' ),
		'kids-birthday'       => __( 'Kids’ birthdays', 'bth' ),
		'school-activity'     => __( 'School activities', 'bth' ),
	);
	$out   = array();
	foreach ( $pages as $slug => $label ) {
		$page = bth_page_by_slug( $slug );
		if ( $page ) {
			$out[ $label ] = get_permalink( $page );
		}
	}
	return $out;
}

/**
 * The location pages kept from the old site (published ones): label =>
 * URL. The "Locations" page itself is bth_page_by_slug( 'locations' ).
 *
 * @return array<string,string>
 */
function bth_location_links() {
	$pages = array(
		'old-town-bangkok' => __( 'Old Town', 'bth' ),
		'sukhumvit'        => __( 'Sukhumvit', 'bth' ),
		'silom'            => __( 'Silom', 'bth' ),
		'chinatown'        => __( 'Chinatown', 'bth' ),
		'riverside'        => __( 'Riverside', 'bth' ),
		'asiatique'        => __( 'Asiatique', 'bth' ),
		'shopping-mall'    => __( 'Shopping malls', 'bth' ),
	);
	$out   = array();
	foreach ( $pages as $slug => $label ) {
		$page = bth_page_by_slug( $slug );
		if ( $page ) {
			$out[ $label ] = get_permalink( $page );
		}
	}
	return $out;
}

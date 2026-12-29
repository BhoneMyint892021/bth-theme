<?php
/**
 * CSS / JS / font loading.
 *
 * One stylesheet and one deferred script (no jQuery). Every file is
 * versioned with its modification date (filemtime), so the "?ver=" in the
 * URL changes on each deploy and browsers / CDNs fetch the new file.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version string for a theme file: its last-modified timestamp.
 *
 * @param string $relative_path Path inside the theme, e.g. 'assets/css/main.css'.
 * @return string
 */
function bth_asset_version( $relative_path ) {
	$file = BTH_DIR . '/' . ltrim( $relative_path, '/' );
	if ( is_readable( $file ) ) {
		return (string) filemtime( $file );
	}
	return (string) wp_get_theme( get_template() )->get( 'Version' );
}

/**
 * Public URL of a theme file.
 *
 * @param string $relative_path Path inside the theme.
 * @return string
 */
function bth_asset_url( $relative_path ) {
	return BTH_URI . '/' . ltrim( $relative_path, '/' );
}

/**
 * The stylesheet to load: assets/css/main.min.css (made by
 * tools/minify-css.php) when it was made from the current main.css (its
 * first line holds the md5 of main.css), else main.css. A forgotten minify
 * never serves old styles.
 *
 * @return string Path inside the theme.
 */
function bth_css_file() {
	static $file = null;
	if ( null !== $file ) {
		return $file;
	}
	$file = 'assets/css/main.css';
	$src  = BTH_DIR . '/' . $file;
	$min  = BTH_DIR . '/assets/css/main.min.css';
	if ( ! is_readable( $min ) || ! is_readable( $src ) ) {
		return $file;
	}
	$head = (string) file_get_contents( $min, false, null, 0, 120 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	// md5 of main.css with LF line ends (a Windows checkout has CRLF).
	$hash = md5( str_replace( "\r\n", "\n", (string) file_get_contents( $src ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	if ( preg_match( '/bth-min source:([a-f0-9]{32})/', $head, $m ) && hash_equals( $m[1], $hash ) ) {
		$file = 'assets/css/main.min.css';
	}
	return $file;
}

/**
 * Page data for the tracking events (main.js): the page type (home,
 * category, activity, contact, about, blog, other) and, on an activity
 * page, the activity name. No personal data.
 *
 * @return array{page_type:string,activity:string}
 */
function bth_track_page() {
	$type     = 'other';
	$activity = '';
	if ( is_front_page() ) {
		$type = 'home';
	} elseif ( is_singular( 'page' ) ) {
		$types = array(
			BTH_ACTIVITY_TEMPLATE => 'activity',
			BTH_CATEGORY_TEMPLATE => 'category',
			BTH_CONTACT_TEMPLATE  => 'contact',
			BTH_ABOUT_TEMPLATE    => 'about',
			BTH_HUNTS_TEMPLATE    => 'hunts',
			BTH_KEYWORD_TEMPLATE  => 'keyword',
			BTH_HUB_TEMPLATE      => 'hub',
		);
		$type  = $types[ get_page_template_slug( get_queried_object_id() ) ] ?? 'other';
		if ( 'activity' === $type ) {
			$activity = wp_strip_all_tags( get_the_title( get_queried_object_id() ) );
		}
	} elseif ( bth_is_blog_context() ) {
		$type = 'blog';
	}
	return array(
		'page_type' => $type,
		'activity'  => $activity,
	);
}

add_action( 'wp_enqueue_scripts', 'bth_enqueue_assets' );
/**
 * Enqueues the one stylesheet and the one script of the theme.
 */
function bth_enqueue_assets() {
	$css = bth_css_file();
	wp_enqueue_style( 'bth-main', bth_asset_url( $css ), array(), bth_asset_version( $css ) );

	// No jQuery. Deferred so it never blocks rendering.
	wp_enqueue_script(
		'bth-main',
		bth_asset_url( 'assets/js/main.js' ),
		array(),
		bth_asset_version( 'assets/js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'bth-main',
		'BTH',
		array(
			'track' => bth_track_page(),
		)
	);

}

add_action( 'wp_enqueue_scripts', 'bth_dequeue_block_styles', 100 );
/**
 * Block styles the theme does not need: "classic-theme-styles" never, the
 * block library on the homepage and the activity, category and contact
 * pages (their templates hold no blocks; blog posts and standard pages
 * keep it, their text may hold blocks).
 */
function bth_dequeue_block_styles() {
	wp_dequeue_style( 'classic-theme-styles' );
	if ( is_front_page() || is_page_template( array( BTH_ACTIVITY_TEMPLATE, BTH_CATEGORY_TEMPLATE, BTH_CONTACT_TEMPLATE, BTH_HUNTS_TEMPLATE ) ) ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'global-styles' );
	}
}

add_action( 'wp_head', 'bth_preload_fonts', 2 );
/**
 * Preloads the fonts every page shows above the fold (only if the
 * files are present). The URL is exactly the one main.css asks for
 * ("../fonts/…", no ?ver), so the browser uses the preloaded file.
 */
function bth_preload_fonts() {
	foreach ( array( 'assets/fonts/bricolage-grotesque-latin.woff2', 'assets/fonts/figtree-latin.woff2', 'assets/fonts/cinzel-700-latin.woff2' ) as $font ) {
		if ( is_readable( BTH_DIR . '/' . $font ) ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( bth_asset_url( $font ) ) );
		}
	}
}

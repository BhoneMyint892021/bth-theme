<?php
/**
 * Rank Math compatibility.
 *
 * Rank Math does the SEO: <title>, meta description, canonical, Open Graph,
 * schema and sitemaps. The theme only has to:
 * - call wp_head() / wp_footer() (header.php / footer.php),
 * - let WordPress build the title (add_theme_support( 'title-tag' )),
 * - never print its own meta description, canonical or schema.
 *
 * This file adds Rank Math breadcrumbs support (for its schema) and the
 * theme's visible breadcrumb trail.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		// Enables Rank Math > General Settings > Breadcrumbs for this theme.
		add_theme_support( 'rank-math-breadcrumbs' );
	}
);

/**
 * Prints the breadcrumb of the design: "Home / Amazing Race / Ultimate
 * Trail". Rank Math still prints its own BreadcrumbList schema (when
 * enabled in its settings); this is only the visible trail.
 *
 * @param array<int,array{0:string,1:string}> $trail Items after "Home": [label, url]. The last one is the current page (no link).
 * @param string                               $class Extra CSS class (e.g. "breadcrumbs--light" on green).
 */
function bth_breadcrumbs( $trail = array(), $class = '' ) {
	$items = array( array( __( 'Home', 'bth' ), home_url( '/' ) ) );
	foreach ( $trail as $item ) {
		$items[] = $item;
	}
	$last  = count( $items ) - 1;
	$parts = array();
	foreach ( $items as $i => $item ) {
		$parts[] = ( $i < $last && ! empty( $item[1] ) )
			? sprintf( '<a href="%s">%s</a>', esc_url( $item[1] ), esc_html( $item[0] ) )
			: sprintf( '<span aria-current="page">%s</span>', esc_html( $item[0] ) );
	}
	printf(
		'<nav class="breadcrumbs %1$s" aria-label="%2$s">%3$s</nav>',
		esc_attr( $class ),
		esc_attr__( 'Breadcrumb', 'bth' ),
		implode( ' <span aria-hidden="true">/</span> ', $parts ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	);
}

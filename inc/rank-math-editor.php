<?php
/**
 * Rank Math content analysis in the page editor (admin only).
 *
 * Rank Math's editor analysis only reads the page text (post_content). On
 * Activity and Category pages most of what visitors and Google see is
 * printed by the theme from the Activity / Category box (tagline, versions,
 * About this experience, Highlights, What's included, Why / Who, schedule,
 * Good to know, Explore more links, questions, cards, compare table, SEO
 * text…), so Rank Math scored them ~40/100 ("0 links", low word count).
 *
 * This file gives Rank Math that theme content too, through its JS content
 * filter (wp.hooks 'rank_math_content', assets/js/rank-math-editor.js).
 * Editor / admin only: nothing changes on the front end, no page text, no
 * SEO meta. The HTML is built with the same helpers as the templates.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', 'bth_rank_math_editor_script' );
/**
 * Loads the content filter on the edit screen of Activity and Category
 * pages, when Rank Math is active.
 *
 * @param string $hook Admin page.
 */
function bth_rank_math_editor_script( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! defined( 'RANK_MATH_VERSION' ) ) {
		return;
	}
	$screen = get_current_screen();
	$post   = get_post();
	if ( ! $screen || 'page' !== $screen->post_type || ! $post ) {
		return;
	}
	$html = bth_rank_math_theme_html( $post );
	if ( '' === $html ) {
		return;
	}
	$file = 'assets/js/rank-math-editor.js';
	wp_enqueue_script( 'bth-rank-math-editor', bth_asset_url( $file ), array( 'wp-hooks' ), bth_asset_version( $file ), true );
	wp_add_inline_script( 'bth-rank-math-editor', 'window.bthRankMath = ' . wp_json_encode( array( 'html' => $html ) ) . ';', 'before' );
}

/**
 * The content the theme prints on an Activity or Category page, as HTML
 * (everything except the page text, which Rank Math reads already).
 *
 * @param WP_Post $post Page.
 * @return string '' when the page is neither.
 */
function bth_rank_math_theme_html( $post ) {
	ob_start();
	if ( bth_is_activity_page( $post ) ) {
		bth_rank_math_activity_html( $post );
	} elseif ( bth_is_category_page( $post ) ) {
		bth_rank_math_category_html( $post );
	}
	return trim( (string) ob_get_clean() );
}

/**
 * Prints an Activity page's theme content (same order as
 * templates/template-activity.php).
 *
 * @param WP_Post $post Page.
 */
function bth_rank_math_activity_html( $post ) {
	$a = bth_get_activity( $post );
	if ( ! $a ) {
		return;
	}
	$cat = bth_activity_category( $a );
	if ( $cat ) {
		printf( '<p><a href="%1$s">%2$s</a></p>', esc_url( $cat['url'] ), esc_html( $cat['title'] ) ); // Breadcrumb.
	}
	if ( '' !== bth_text( $a['tagline'] ) ) {
		echo '<p>' . esc_html( bth_text( $a['tagline'] ) ) . '</p>';
	}
	$facts = array_filter( array( bth_text( $a['length'] ), bth_text( $a['area'] ), bth_text( $a['group'] ) ) );
	if ( $facts ) {
		echo '<p>' . esc_html( implode( ' · ', $facts ) ) . '</p>';
	}
	if ( count( $a['versions'] ) > 1 ) {
		echo '<ul>';
		foreach ( $a['versions'] as $version ) {
			$line = array_filter( array( $version['label'], bth_text( $version['duration'] ), bth_text( $version['area'] ) ) );
			echo '<li>' . esc_html( implode( ' · ', $line ) ) . '</li>';
		}
		echo '</ul>';
	}

	bth_content_sections( $a ); // About this experience, Highlights, What's included, Why / Who, Schedule.

	$know = bth_text_lines( $a['know'] );
	if ( $know ) {
		echo '<h3>' . esc_html__( 'Good to know', 'bth' ) . '</h3><ul>';
		foreach ( $know as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
	}
	if ( '' !== bth_text( $a['meeting'] ) ) {
		echo '<h3>' . esc_html__( 'Meeting point', 'bth' ) . '</h3><p>' . esc_html( bth_text( $a['meeting'] ) ) . '</p>';
	}

	$side = array_filter( bth_activity_side( $a ) );
	if ( $side ) {
		echo '<h2>' . esc_html__( 'Explore more', 'bth' ) . '</h2><ul>';
		foreach ( $side as $links ) {
			foreach ( $links as $link ) {
				printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( get_permalink( $link['page'] ) ), esc_html( $link['label'] ) );
			}
		}
		echo '</ul>';
	}

	bth_faq_section( bth_faq_items( $a['faq'], $cat ? $cat['slug'] : '', ! $a['pending'] ) );

	$related = bth_related_activities( $a );
	if ( $related ) {
		echo '<h2>' . esc_html__( 'You may also like', 'bth' ) . '</h2><ul>';
		foreach ( $related as $r ) {
			printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $r['url'] ), esc_html( $r['title'] ) );
		}
		echo '</ul>';
	}
}

/**
 * Prints a Category page's theme content (same order as
 * templates/template-category.php).
 *
 * @param WP_Post $post Page.
 */
function bth_rank_math_category_html( $post ) {
	$cat = bth_get_category( $post );
	if ( ! $cat ) {
		return;
	}
	if ( '' !== bth_text( $cat['intro'] ) ) {
		echo '<p>' . esc_html( bth_text( $cat['intro'] ) ) . '</p>';
	}
	$facts = bth_text_lines( $cat['facts'] );
	if ( $facts ) {
		echo '<p>' . esc_html( implode( ' · ', $facts ) ) . '</p>';
	}
	if ( $cat['activities'] ) {
		echo '<ul>';
		foreach ( $cat['activities'] as $a ) {
			get_template_part( 'template-parts/activity-card', null, array( 'activity' => $a ) );
		}
		echo '</ul>';
	}
	echo bth_content_paras( $cat['seo_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.

	bth_faq_section( bth_faq_items( $cat['faq'], $cat['slug'] ) );

	$other = bth_category_cross_link( $cat['slug'] );
	if ( $other ) {
		printf( '<p>%1$s <a href="%2$s">%3$s</a></p>', esc_html( $other['text'] ), esc_url( $other['url'] ), esc_html( $other['link'] ) );
	}
}

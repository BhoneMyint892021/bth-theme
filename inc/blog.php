<?php
/**
 * Blog helpers (design blog-page): post cards, clean excerpts, reading
 * time, numbered pagination, and the number of posts per page.
 *
 * - Blog page (home.php): the newest post is the big featured card, the
 *   grid shows 6 others per page (the newest is never repeated in it).
 * - Category / archive pages (archive.php): 9 posts per page.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'pre_get_posts', 'bth_blog_query' );
/**
 * Posts per page of the blog and archive listings.
 *
 * @param WP_Query $query Query.
 */
function bth_blog_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_home() ) {
		$query->set( 'posts_per_page', 6 );
		$newest = bth_newest_post_id();
		if ( $newest ) {
			$query->set( 'post__not_in', array( $newest ) );
		}
	} elseif ( $query->is_category() || $query->is_tag() || $query->is_date() || $query->is_author() ) {
		$query->set( 'posts_per_page', 9 );
	}
}

/**
 * The blog page: the Posts page of Settings → Reading, else the published
 * page with slug "blog" (BTH_BLOG_SLUG). 0 when none. The menu, "All posts"
 * and the breadcrumbs link here.
 *
 * @return int
 */
function bth_blog_page_id() {
	static $id = null;
	if ( null === $id ) {
		$id = (int) get_option( 'page_for_posts' );
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			$page = get_page_by_path( BTH_BLOG_SLUG );
			$id   = $page && 'publish' === $page->post_status ? (int) $page->ID : 0;
		}
	}
	return $id;
}

/**
 * ID of the newest published post (the featured card), or 0.
 *
 * @return int
 */
function bth_newest_post_id() {
	static $id = null;
	if ( null === $id ) {
		$posts = get_posts(
			array(
				'numberposts'      => 1,
				'fields'           => 'ids',
				'post_status'      => 'publish',
				'suppress_filters' => false,
			)
		);
		$id    = $posts ? (int) $posts[0] : 0;
	}
	return $id;
}

/**
 * Reading time in minutes (200 words a minute, at least 1).
 *
 * @param int|WP_Post $post Post.
 * @return int
 */
function bth_read_minutes( $post ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Card excerpt (~20 words): the post's own excerpt, else the first real
 * sentence of its cleaned text (never old lines like "#1 team building in
 * Bangkok"). Cached per post version.
 *
 * @param int|WP_Post $post  Post.
 * @param int         $words Words.
 * @return string
 */
function bth_post_excerpt( $post, $words = 20 ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( '' !== trim( $post->post_excerpt ) ) {
		return wp_trim_words( $post->post_excerpt, $words );
	}
	$key  = 'bth_exc_' . $post->ID . '_' . md5( $post->post_modified );
	$text = get_transient( $key );
	if ( false === $text ) {
		$clean = bth_clean_content( wpautop( strip_shortcodes( $post->post_content ) ), array( 'titles' => array( get_the_title( $post ) ) ) );
		$text  = $clean['first'] ? $clean['first']['text'] : '';
		set_transient( $key, $text, WEEK_IN_SECONDS );
	}
	return wp_trim_words( $text, $words );
}

/**
 * First category of a post (not "Uncategorized"), or null.
 *
 * @param int|WP_Post $post Post.
 * @return WP_Term|null
 */
function bth_post_category( $post ) {
	foreach ( get_the_category( is_object( $post ) ? $post->ID : $post ) as $cat ) {
		if ( 'uncategorized' !== $cat->slug ) {
			return $cat;
		}
	}
	return null;
}

/**
 * "8 Aug 2024 · 5 min read".
 *
 * @param int|WP_Post $post Post.
 * @return string
 */
function bth_post_meta_line( $post ) {
	/* translators: %d: minutes. */
	return get_the_date( 'j M Y', $post ) . ' · ' . sprintf( __( '%d min read', 'bth' ), bth_read_minutes( $post ) );
}

/**
 * Prints the photo of a post card: featured image, else a neutral striped
 * sand placeholder with the compass mark.
 *
 * @param int|WP_Post $post  Post.
 * @param string      $sizes Sizes attribute.
 * @param bool        $eager Load now (featured card).
 */
function bth_post_image( $post, $sizes, $eager = false ) {
	$id = (int) get_post_thumbnail_id( $post );
	if ( $id ) {
		echo wp_get_attachment_image(
			$id,
			'large',
			false,
			array(
				'alt'     => '',
				'sizes'   => $sizes,
				'loading' => $eager ? 'eager' : 'lazy',
			)
		);
		return;
	}
	echo '<span class="post-ph" aria-hidden="true">' . bth_icon( 'compass' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Category chips: "All posts" + the real categories with posts.
 *
 * @param int $current Current category ID (0 = all posts).
 */
function bth_blog_chips( $current = 0 ) {
	$cats = get_categories(
		array(
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
		)
	);
	if ( ! $cats ) {
		return;
	}
	$blog = bth_blog_page_id();
	echo '<nav class="blog-chips" aria-label="' . esc_attr__( 'Blog categories', 'bth' ) . '">';
	printf(
		'<a class="cat-pill%1$s" href="%2$s"%3$s>%4$s</a>',
		$current ? '' : ' is-active',
		esc_url( $blog ? get_permalink( $blog ) : home_url( '/' ) ),
		$current ? '' : ' aria-current="page"',
		esc_html__( 'All posts', 'bth' )
	);
	foreach ( $cats as $cat ) {
		$active = (int) $cat->term_id === (int) $current;
		printf(
			'<a class="cat-pill%1$s" href="%2$s"%3$s>%4$s</a>',
			$active ? ' is-active' : '',
			esc_url( get_category_link( $cat ) ),
			$active ? ' aria-current="page"' : '',
			esc_html( $cat->name )
		);
	}
	echo '</nav>';
}

/**
 * Numbered pagination: 1 2 3 … Next →.
 */
function bth_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'prev_next' => true,
			'prev_text' => __( '← Previous', 'bth' ),
			'next_text' => __( 'Next →', 'bth' ),
			'mid_size'  => 1,
		)
	);
	if ( ! $links ) {
		return;
	}
	echo '<nav class="pager" aria-label="' . esc_attr__( 'Pages', 'bth' ) . '">' . implode( '', $links ) . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput -- paginate_links output.
}

/**
 * Up to 3 other posts for "More guides": same category first, then the
 * newest.
 *
 * @param int $post_id Current post.
 * @return WP_Post[]
 */
function bth_more_guides( $post_id ) {
	$base  = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'suppress_filters'    => false,
	);
	$posts = array();
	$cat   = bth_post_category( $post_id );
	if ( $cat ) {
		$posts = get_posts(
			$base + array(
				'numberposts'  => 3,
				'cat'          => $cat->term_id,
				'post__not_in' => array( $post_id ),
			)
		);
	}
	if ( count( $posts ) < 3 ) {
		$posts = array_merge(
			$posts,
			get_posts(
				$base + array(
					'numberposts'  => 3 - count( $posts ),
					'post__not_in' => array_merge( array( $post_id ), wp_list_pluck( $posts, 'ID' ) ),
				)
			)
		);
	}
	return $posts;
}

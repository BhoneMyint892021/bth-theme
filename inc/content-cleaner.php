<?php
/**
 * Cleans the old (Elementor) page text on every page and post.
 *
 * Old pages keep their text for SEO, but it holds old prices, old buttons
 * and Elementor leftovers. the_content of the page being viewed is
 * filtered (standard pages, blog posts, and any old text on activity and
 * category pages). It works on the full Elementor output (Elementor on)
 * and on the stripped copy Elementor saved in post_content (Elementor off:
 * no div / span, and loose text like "2,500 ฿").
 *
 * Removed:
 * - prices: every <p>, <li>, <tr>, <td>/<th> (whole row) and <h2>-<h6>
 *   whose text holds a number next to ฿, THB, baht or บาท (prices on the
 *   site come from the Activity box only); Elementor price table / list
 *   widgets;
 * - lone values: elements or loose text that are only a currency sign, only
 *   a number, or a price fragment ("/ person");
 * - old hero lines: "#1 … in Bangkok";
 * - old buttons and links: "E-MAIL", "CALL", "BOOK NOW", "Get it",
 *   "Read more", "Click here…" (when they stand alone, never a link inside
 *   a sentence);
 * - short ALL-CAPS "… RATES" lines, old forms, Google Maps iframes, lone
 *   [shortcodes];
 * - short leftover lines: any standalone block, link or button of 3 words
 *   or fewer (5 in ALL CAPS), linked or not (see step 8b for what is kept);
 * - old price boxes: a button link next to a short slogan with the box's
 *   title heading(s), photo and feature list (step 7b);
 * - blocks, lists and photos that are on the page 2+ times: the repeats,
 *   or all of them when under 12 words (step 9b);
 * - old reviews: star glyphs, testimonial / star-rating widgets, small
 *   avatars next to a short text; broken icon-font glyphs;
 * - any heading with RATES / PRICES / PRICE LIST (with its block), short
 *   headings left with nothing under them, a heading repeating the page
 *   H1, the same heading twice in a row, emptied tables / lists /
 *   paragraphs / Elementor widgets, columns and sections.
 *
 * Presentation: 2+ images in a row become a 2-column gallery, "Tip:" /
 * "Note:" paragraphs become the gold box, and on standard pages the first
 * paragraph gets the "lead" class.
 *
 * All other text and headings are kept. Editors see "X old lines hidden on
 * this page" under the content (bth_editor_note()).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'bth_filter_content', 20 ); // After shortcodes (11), so Elementor output is included.
/**
 * the_content filter: cleans the content of the page being viewed.
 *
 * @param string $content HTML.
 * @return string
 */
function bth_filter_content( $content ) {
	$post_id = get_the_ID();
	if ( is_admin() || ! $post_id || ! is_singular() || (int) get_queried_object_id() !== (int) $post_id ) {
		return $content;
	}
	if ( bth_is_raw_view() ) {
		// Samples for tests/fetch-samples.php: the text as it is, marked.
		return "\n<!--bth-raw-start-->\n" . $content . "\n<!--bth-raw-end-->\n";
	}
	$result = bth_clean_content( $content, bth_content_clean_args( get_post( $post_id ) ) );
	bth_content_result( $post_id, $result );
	return $result['html'];
}

/**
 * ?bth_raw=1 shows the page text without the cleaner, for the leftover
 * report (tests/fetch-samples.php). Only on the staging server: the site
 * address must end in "cloudwaysapps.com", so it never works on the live
 * domain.
 *
 * @return bool
 */
function bth_is_raw_view() {
	static $raw = null;
	if ( null === $raw ) {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$raw  = isset( $_GET['bth_raw'] ) && '1' === $_GET['bth_raw'] // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
			&& '.cloudwaysapps.com' === substr( '.' . $host, -18 );
	}
	return $raw;
}

add_action( 'template_redirect', 'bth_raw_view_headers' );
/**
 * Raw view: not indexed, not cached.
 */
function bth_raw_view_headers() {
	if ( bth_is_raw_view() ) {
		header( 'X-Robots-Tag: noindex, nofollow' );
		nocache_headers();
	}
}

/**
 * Cleaning options for a post.
 *
 * @param WP_Post $post Post.
 * @return array{titles:string[],lead:bool}
 */
function bth_content_clean_args( $post ) {
	$template = get_page_template_slug( $post );
	return array(
		// Pages converted from Elementor are clean already: light mode.
		'light'  => (bool) get_post_meta( $post->ID, '_bth_converted', true ),
		'titles' => array_filter( array( get_the_title( $post ) ) ),
		'lead'   => ! in_array( $template, array( BTH_CATEGORY_TEMPLATE, BTH_ACTIVITY_TEMPLATE, BTH_CONTACT_TEMPLATE, BTH_ABOUT_TEMPLATE, BTH_HUNTS_TEMPLATE, BTH_KEYWORD_TEMPLATE, BTH_HUB_TEMPLATE ), true ),
	);
}

/**
 * Stores / reads the cleaning result of a post (per request).
 *
 * @param int        $post_id Post ID.
 * @param array|null $result  Result to store, or null to read.
 * @return array{html:string,removed:int,specs:array,images:array}
 */
function bth_content_result( $post_id, $result = null ) {
	static $results = array();
	if ( null !== $result ) {
		$results[ $post_id ] = $result;
	}
	return $results[ $post_id ] ?? array(
		'html'    => '',
		'removed' => 0,
		'specs'   => array(),
		'images'  => array(),
		'first'   => null,
	);
}

/**
 * Number of old lines hidden on a post (0 before the content is rendered).
 *
 * @param int $post_id Post ID.
 * @return int
 */
function bth_hidden_lines( $post_id ) {
	return (int) bth_content_result( $post_id )['removed'];
}

/**
 * Prints the editors-only note under the content: "X old lines hidden".
 *
 * @param int  $post_id Post ID.
 * @param bool $hidden  True when "Hide old page text" is on.
 */
function bth_editor_note( $post_id, $hidden = false ) {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$count = bth_hidden_lines( $post_id );
	if ( $hidden ) {
		$note = __( 'Old page text hidden on this page ("Hide old page text" is on).', 'bth' );
	} elseif ( $count ) {
		/* translators: %d: number of hidden lines. */
		$note = sprintf( _n( '%d old line hidden on this page', '%d old lines hidden on this page', $count, 'bth' ), $count );
	} else {
		return;
	}
	printf(
		'<p class="editor-note">%1$s <span>%2$s</span></p>',
		esc_html( $note ),
		esc_html__( '(only editors see this)', 'bth' )
	);
}

/* -------------------------------------------------------------------------
 * Text tests
 * ---------------------------------------------------------------------- */

/**
 * Text with every kind of space / line break collapsed to one space.
 *
 * @param string $text Text.
 * @return string Trimmed.
 */
function bth_norm_text( $text ) {
	$text = preg_replace( '/[\p{Zs}\s]+/u', ' ', (string) $text );
	return null === $text ? '' : trim( $text );
}

/**
 * Comparison key of a heading: lower case letters and digits only (a
 * trailing "cc" after a number dropped).
 *
 * @param string $text Text.
 * @return string
 */
function bth_text_key( $text ) {
	$text = bth_norm_text( $text );
	$key  = preg_replace( '/[^\p{L}\p{N}]+/u', '', function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text ) );
	return preg_replace( '/(\d)cc$/', '$1', (string) $key );
}

/**
 * Comparison key of a heading, with plurals ignored ("TREASURE HUNTS IN
 * BANGKOK" = "Treasure hunt in Bangkok").
 *
 * @param string $text Text.
 * @return string
 */
function bth_heading_key( $text ) {
	return bth_text_key( preg_replace( '/(?<=\p{L})s\b/iu', '', bth_norm_text( $text ) ) );
}

/**
 * Does this text contain a price? Matches "฿250", "฿ 1,500", "THB 2 000",
 * "250 baht", "1.500 บาท", "2,000-3,000 THB", "250.- baht"... Line breaks
 * count as spaces and <br> adds nothing, so "฿<br>300" matches too.
 *
 * @param string $text Plain text.
 * @return bool
 */
function bth_has_price( $text ) {
	$text = bth_norm_text( $text );
	if ( '' === $text ) {
		return false;
	}
	$cur = '(?:฿|(?<![a-z])(?:thb|baht)(?![a-z])|บาท)';
	$num = '(?:\d{1,3}(?:[,. ]\d{3})+|\d+)(?:\.\d+)?';
	return (bool) preg_match( '/' . $cur . ' ?[:.\-]? ?' . $num . '|' . $num . ' ?(?:\.-|-|–)? ?' . $cur . '/iu', $text );
}

/**
 * A rate: a price about a day, week, month, night, hour or person ("300
 * THB / day", "3,000 THB per person"). A one-off amount is not one.
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_rental_price( $text ) {
	return bth_has_price( $text ) && (bool) preg_match( '/\b(?:day|days|daily|week|weeks|weekly|month|months|monthly|night|nights|hour|hours|per)\b|\//iu', bth_norm_text( $text ) );
}

/**
 * Is the whole text only a currency sign?
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_lone_currency( $text ) {
	return (bool) preg_match( '/^(?:฿|thb|baht|บาท)$/iu', bth_norm_text( $text ) );
}

/**
 * Is the whole text only a number ("300", "1,400", "250.-")?
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_lone_number( $text ) {
	return (bool) preg_match( '/^(?:\d{1,3}(?:[,. ]\d{3})+|\d+)(?:\.\d+)?(?:\.-)?$/u', bth_norm_text( $text ) );
}

/**
 * Is the whole text a price fragment ("฿ 300 / day", "/ day", "1,400 per
 * week")? It must hold a digit, a currency or a "/".
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_price_fragment( $text ) {
	$text = bth_norm_text( $text );
	if ( '' === $text || ! preg_match( '/[\d฿\/]|thb|baht|บาท/iu', $text ) ) {
		return false;
	}
	$rest = preg_replace( '/฿|บาท|(?<![a-z])(?:thb|baht|from|only|per|days?|daily|weeks?|weekly|months?|monthly)(?![a-z])|[\d\s,.:\/\-–!]+/iu', '', $text );
	return null !== $rest && '' === trim( $rest );
}

/**
 * Old hero lines: "#1 team building in Bangkok", "No.1 treasure hunt…".
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_old_hero_line( $text ) {
	$text = bth_norm_text( $text );
	if ( '' === $text || strlen( $text ) > 120 ) {
		return false;
	}
	return (bool) preg_match( '/(?:#|no\.?)\s*1\b.{0,60}\bin\s+(?:bangkok|thailand)\b/iu', $text );
}

/**
 * Rate headings: "Rates", "Prices", "Daily", "Weekly rate", "Per month",
 * "Ultimate Trail rates"...
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_rate_heading( $text ) {
	$text = bth_norm_text( $text );
	return (bool) preg_match( '/^(?:our |the )?(?:rental )?(?:rates?|prices?|pricing|price list|daily|weekly|monthly|per (?:day|week|month)|day|week|month)(?: (?:rates?|prices?|rental|price list))?\s*:?$/iu', $text )
		|| ( strlen( $text ) <= 60 && (bool) preg_match( '/\b(?:rental )?(?:rates|prices|price list)\s*:?$/iu', $text ) );
}

/**
 * Old button / link texts: "E-MAIL", "CALL", "BOOK NOW", "Get it",
 * "Read more", "Click here…".
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_junk_link( $text ) {
	return (bool) preg_match(
		'/^(?:e-?mail(?: us)?|call(?: us| now)?|(?:book|reserve)(?: (?:it|now|your (?:hunt|spot|team)))?(?: now)?(?: (?:on|via) (?:whatsapp|line))?|get it|read more|click here.*)[^\p{L}\p{N}]*$/iu',
		bth_norm_text( $text )
	);
}

/**
 * Other old Elementor texts: "BE THE FIRST", "AMAZING RIDE" (price box
 * ribbons), a short ALL-CAPS "… RATES" / "… PRICES" line that is not a
 * heading ("SECOND-HAND MOTORBIKES RATES" in a list or a cell), a lone
 * [shortcode].
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_junk_text( $text ) {
	$text = bth_norm_text( $text );
	return (bool) preg_match( '/^(?:be the first|amazing ride)[!.]*$/iu', $text )
		|| (bool) preg_match( '/^\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]$/i', $text )
		|| ( bth_word_count( $text ) <= 6 && bth_is_caps( $text ) && (bool) preg_match( '/\b(?:rates|prices)\s*:?$/iu', $text ) );
}

/**
 * Number of words in a text ("E-MAIL US" = 2).
 *
 * @param string $text Text.
 * @return int
 */
function bth_word_count( $text ) {
	$text = bth_norm_text( $text );
	return '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
}

/**
 * Heading about rates or prices ("ULTIMATE TRAIL RATES", "GROUP
 * LICENSE CLASSES RATES", "Our prices", "Price list").
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_price_heading( $text ) {
	return (bool) preg_match( '/\b(?:rates|prices|price\s*list)\b/iu', bth_norm_text( $text ) );
}

/**
 * Review marker: star glyphs (★ ☆ ⭐) or 3+ broken icon-font glyphs.
 *
 * @param string $text Text.
 * @return bool
 */
function bth_has_review_stars( $text ) {
	return (bool) preg_match( '/[★☆⭐✩✪✫✭✮✯]/u', (string) $text ) || preg_match_all( '/[\x{E000}-\x{F8FF}]/u', (string) $text ) >= 3;
}

/* -------------------------------------------------------------------------
 * Cleaning
 * ---------------------------------------------------------------------- */

/**
 * Cleans some HTML (see the file header).
 *
 * @param string $html HTML.
 * @param array  $args { titles: H1 texts, lead: mark the first paragraph, rental_prices_only: only drop prices per day / week…, drop_images: drop every image }.
 * @return array{html:string,removed:int,specs:array,images:array}
 */
function bth_clean_content( $html, $args = array() ) {
	$args   = wp_parse_args(
		$args,
		array(
			'titles'             => array(),
			'lead'               => false,
			'rental_prices_only' => false,
			'drop_images'        => false,
			'light'              => false,
		)
	);
	$result = array(
		'html'           => (string) $html,
		'removed'        => 0,
		'specs'          => array(),
		'images'         => array(),
		'first'          => null,
		'dropped_images' => array(),
	);
	if ( '' === trim( (string) $html ) ) {
		return $result;
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		$result['html'] = bth_clean_content_regex( $html, $result['removed'] );
		return $result;
	}
	if ( $args['light'] ) {
		return bth_clean_content_light( $html, $result );
	}

	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$loaded   = $dom->loadHTML(
		'<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="bth-root">' . $html . '</div></body></html>',
		LIBXML_NONET
	);
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );

	$xp   = new DOMXPath( $dom );
	$root = $loaded ? $xp->query( '//div[@id="bth-root"]' )->item( 0 ) : null;
	if ( ! $root ) {
		$result['html'] = bth_clean_content_regex( $html, $result['removed'] );
		return $result;
	}

	$removed = 0;
	$tables  = array(); // Tables that lost rows.
	$remove  = static function ( $node ) use ( $root, &$tables, &$removed ) {
		if ( ! $node || ! bth_dom_attached( $node, $root ) ) {
			return;
		}
		$table = 'table' === $node->nodeName ? null : bth_dom_closest( $node, array( 'table' ), $root );
		if ( $table ) {
			$tables[ spl_object_id( $table ) ] = $table;
		}
		if ( isset( $GLOBALS['bth_clean_trace'] ) ) { // tests/report-leftovers.php --why.
			$caller                       = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 2 );
			$GLOBALS['bth_clean_trace'][] = array( ( $caller[1]['function'] ?? '' ) . ':' . ( $caller[0]['line'] ?? '' ), $node->nodeName, mb_substr( bth_norm_text( $node->textContent ), 0, 90 ) );
		}
		$node->parentNode->removeChild( $node );
		++$removed;
	};
	$blocks = './/p|.//li|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//span|.//strong|.//b|.//em|.//div|.//figcaption';

	// 1. Old forms, Google Maps iframes, inline SVG icons / dividers (they
	// have no size without Elementor's CSS and stretch the page).
	foreach ( iterator_to_array( $xp->query( './/svg', $root ) ) as $svg ) {
		if ( bth_dom_attached( $svg, $root ) ) {
			$svg->parentNode->removeChild( $svg );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/form', $root ) ) as $form ) {
		$remove( bth_dom_closest_class( $form, array( 'elementor-widget-form' ), $root ) ?: $form );
	}
	foreach ( iterator_to_array( $xp->query( './/iframe', $root ) ) as $frame ) {
		if ( preg_match( '#google\.[a-z.]+/maps|maps\.google\.#i', (string) $frame->getAttribute( 'src' ) ) ) {
			$remove( bth_dom_closest_class( $frame, array( 'elementor-widget-google_maps' ), $root ) ?: $frame );
		}
	}

	// 1b. Old review blocks: star ratings, testimonial widgets, small
	// avatars next to a short text. Broken icon-font glyphs are dropped.
	$review_classes = array( 'elementor-widget-testimonial', 'elementor-testimonial', 'elementor-widget-reviews', 'elementor-star-rating', 'elementor-widget-star-rating', 'star-rating', 'e-rating', 'testimonial', 'testimonials', 'fa-star', 'fa-star-o', 'fa-star-half-o' );
	foreach ( iterator_to_array( $xp->query( bth_xpath_classes( $review_classes ), $root ) ) as $el ) {
		if ( bth_dom_attached( $el, $root ) ) {
			$remove( bth_dom_review_block( $el, $root ) );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $text ) {
		if ( ! bth_dom_attached( $text, $root ) ) {
			continue;
		}
		if ( bth_has_review_stars( $text->textContent ) ) {
			$remove( bth_dom_review_block( $text, $root ) );
			continue;
		}
		$clean = preg_replace( '/[\x{E000}-\x{F8FF}]/u', '', $text->textContent );
		if ( null !== $clean && $clean !== $text->textContent ) {
			$text->nodeValue = $clean; // Broken icon glyphs (tofu boxes).
		}
	}
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( ! bth_dom_attached( $img, $root ) || ! bth_dom_is_avatar( $img ) ) {
			continue;
		}
		$box = $img;
		while ( $box->parentNode && $box->parentNode !== $root && bth_word_count( $box->parentNode->textContent ) <= 60 && 1 === $box->parentNode->getElementsByTagName( 'img' )->length ) {
			$box = $box->parentNode;
		}
		$words = bth_word_count( $box->textContent );
		if ( $words > 0 && $words <= 60 ) {
			$remove( $box ); // Avatar + short text: an old review.
		} elseif ( 0 === $words ) {
			// Avatar alone (Elementor off: the reviewer name <cite> and the
			// review text follow it as loose text). Up to 2 such pieces go
			// with it: loose text or inline elements only, never a block
			// like a paragraph, a heading or an image.
			for ( $i = 0; $i < 2; $i++ ) {
				$next   = bth_dom_next_content( $box );
				$inline = $next instanceof DOMText || ( $next instanceof DOMElement && in_array( $next->nodeName, array( 'cite', 'span', 'strong', 'b', 'em', 'small', 'i', 'q' ), true ) && ! bth_dom_has_media( $xp, $next ) );
				if ( ! $inline || bth_word_count( $next->textContent ) > 150 ) {
					break;
				}
				$remove( $next );
			}
			$remove( $box );
		}
	}

	// 2. Elementor price table / price list widgets that show a price.
	foreach ( iterator_to_array( $xp->query( bth_xpath_classes( array( 'elementor-widget-price-table', 'elementor-widget-price-list', 'elementor-price-table', 'elementor-price-list' ) ), $root ) ) as $el ) {
		if ( bth_dom_attached( $el, $root ) && bth_has_price( $el->textContent ) ) {
			$remove( $el );
		}
	}

	// 3. Text lines with a price (a cell goes with its whole row), old hero lines.
	bth_dom_remove_innermost( $xp, $root, './/p|.//li|.//tr|.//td|.//th|.//h2|.//h3|.//h4|.//h5|.//h6', $args['rental_prices_only'] ? 'bth_is_rental_price' : 'bth_has_price', $remove, true );
	bth_dom_remove_innermost( $xp, $root, $blocks, 'bth_is_old_hero_line', $remove, false );

	// 4. "MOST POPULAR / CONVENIENT / CITY SAVVY" lists, "BE THE FIRST", lone [shortcodes].
	$tags = array( 'most popular', 'convenient', 'city savvy' );
	foreach ( iterator_to_array( $xp->query( './/ul|.//ol', $root ) ) as $list ) {
		$items = array();
		foreach ( $xp->query( './li', $list ) as $li ) {
			$items[] = strtolower( bth_norm_text( $li->textContent ) );
		}
		// Also any list of short ALL-CAPS tags ("PRIVATE CLASSES / GREAT
		// TEACHERS / RIGHT GUIDANCE"): old price-table feature lists.
		$caps = count( $items ) >= 2;
		foreach ( $xp->query( './li', $list ) as $li ) {
			$text = bth_norm_text( $li->textContent );
			$caps = $caps && bth_word_count( $text ) <= 5 && bth_is_caps( $text );
		}
		if ( $items && ( ! array_diff( $items, $tags ) || $caps ) ) {
			$remove( $list );
		}
	}
	bth_dom_remove_innermost( $xp, $root, $blocks, 'bth_is_junk_text', $remove, false );

	// 6. Elements that are only a currency sign, a number or a price fragment.
	$inline = array( 'span', 'strong', 'b', 'em' );
	foreach ( iterator_to_array( $xp->query( $blocks . '|.//td|.//th', $root ) ) as $el ) {
		if ( ! bth_dom_attached( $el, $root ) || bth_dom_has_media( $xp, $el ) ) {
			continue;
		}
		$text     = $el->textContent;
		$currency = bth_is_lone_currency( $text );
		if ( ! $currency && ! bth_is_lone_number( $text ) && ! bth_is_price_fragment( $text ) ) {
			continue;
		}
		if ( in_array( $el->nodeName, array( 'td', 'th' ), true ) ) {
			// A currency-only cell removes its row; a number-only cell only
			// when the row talks about rates ("Seats | 2" stays).
			$row = bth_dom_closest( $el, array( 'tr' ), $root );
			if ( $row && ( $currency || preg_match( '/\b(?:day|daily|week|weekly|month|monthly|price|prices|rate|rates|per|hour|hours)\b/iu', bth_dom_row_text( $xp, $row ) ) ) ) {
				$remove( $row );
			}
			continue;
		}
		if ( in_array( $el->nodeName, $inline, true ) ) {
			$block = bth_dom_closest( $el, array( 'p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'td', 'th', 'figcaption' ), $root );
			if ( ! $block || ! bth_is_price_fragment( $block->textContent ) ) {
				continue; // "Engine: <b>125</b> cc" stays.
			}
		}
		$remove( $el );
	}

	// 7. Loose text (Elementor off: "350", "฿", "BE THE FIRST" straight in the page).
	foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $text ) {
		$parent = $text->parentNode;
		if ( ! $parent || ! bth_dom_attached( $text, $root ) || ! in_array( $parent->nodeName, array( 'div', 'section', 'article' ), true ) ) {
			continue;
		}
		$value = $text->textContent;
		if ( '' !== bth_norm_text( $value ) && ( bth_has_price( $value ) || bth_is_lone_currency( $value ) || bth_is_price_fragment( $value ) || bth_is_old_hero_line( $value ) || bth_is_junk_text( $value ) ) ) {
			$remove( $text );
		}
	}

	// 7b. Old Elementor price boxes: a button link ("Get it", "E-MAIL US",
	// "BOOK NOW") next to a short slogan ("BE THE FIRST", "AMAZING RIDE",
	// "CHOOSE ME"). The whole box goes: its title heading(s) ("DRIVING
	// CLASS", "DAILY"), feature list, link and slogan.
	bth_dom_remove_price_boxes( $xp, $root, $remove );

	// 8. Old buttons and links, only when they stand alone.
	foreach ( iterator_to_array( $xp->query( './/a|.//button', $root ) ) as $el ) {
		if ( ! bth_dom_attached( $el, $root ) ) {
			continue;
		}
		$text   = $el->textContent;
		$button = bth_dom_closest_class( $el, array( 'elementor-widget-button', 'elementor-button-wrapper', 'wp-block-button', 'wp-block-buttons' ), $root );
		if ( ! bth_is_junk_link( $text ) ) {
			continue;
		}
		if ( $button ) {
			$remove( bth_dom_closest_class( $el, array( 'elementor-widget-button', 'wp-block-buttons' ), $root ) ?: $button );
			continue;
		}
		$target = $el;
		$key    = bth_norm_text( $text );
		while ( $target->parentNode && $target->parentNode !== $root && bth_norm_text( $target->parentNode->textContent ) === $key ) {
			$target = $target->parentNode;
		}
		if ( $target->parentNode === $root || $target !== $el || bth_norm_text( $target->parentNode->textContent ) === $key ) {
			$remove( $target ); // Alone in its block. A link inside a sentence stays.
		}
	}

	// 8b. Short leftover lines: any standalone block, link or button of 3
	// words or fewer ("Get it", "BE THE FIRST", "Click here", "E-MAIL US",
	// "CALL"), linked or not, nested in span / strong / i or not. Kept: text
	// inside a sentence, list, table, caption, quote or FAQ answer, a line
	// ending with "?", and the answer right after a question. Headings are
	// handled in step 9.
	$keep_inside = array( 'li', 'td', 'th', 'dt', 'dd', 'figcaption', 'blockquote', 'label', 'option', 'table', 'ul', 'ol', 'nav', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
	$containers  = array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer', 'body' );
	$candidates  = './/p|.//div|.//span|.//strong|.//b|.//em|.//i|.//a|.//button|.//small|.//text()';
	foreach ( iterator_to_array( $xp->query( $candidates, $root ) ) as $el ) {
		if ( ! bth_dom_attached( $el, $root ) ) {
			continue;
		}
		$text = bth_norm_text( $el->textContent );
		// Up to 3 words, or up to 5 in ALL CAPS ("TOURING AVAILABLE ON DEMAND").
		if ( '' === $text || bth_word_count( $text ) > ( bth_is_caps( $text ) ? 5 : 3 ) || '?' === substr( $text, -1 ) ) {
			continue;
		}
		if ( $el instanceof DOMElement && ( bth_dom_has_media( $xp, $el ) || $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $el )->length ) ) {
			continue;
		}
		if ( bth_dom_closest( $el, $keep_inside, $root ) || bth_dom_closest_class( $el, array( 'elementor-tab-content', 'elementor-toggle-content', 'faq-answer', 'prose-gallery' ), $root ) ) {
			continue;
		}
		$target = $el;
		while ( $target->parentNode && $target->parentNode !== $root && bth_norm_text( $target->parentNode->textContent ) === $text ) {
			$target = $target->parentNode;
		}
		$parent = $target->parentNode;
		if ( ! $parent || ( $parent !== $root && ! in_array( $parent->nodeName, $containers, true ) ) ) {
			continue; // Inside a sentence (p, h, li...).
		}
		if ( $target instanceof DOMElement && $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//img|.//iframe|.//video', $target )->length ) {
			continue;
		}
		$prev = bth_dom_prev_content( $target );
		if ( $prev && '?' === substr( bth_norm_text( $prev->textContent ), -1 ) ) {
			continue; // Short answer to a question ("Yes.").
		}
		$remove( $target );
	}

	// 9b. A block, list or image that is on the page 2+ times: the repeats
	// go, and all of them when short (under 12 words). Not on the FAQ page
	// (answers like "Yes." repeat).
	if ( ! $args['rental_prices_only'] ) {
		bth_dom_remove_repeats( $xp, $root, $remove );
	}

	// 8c. Images: a broken one always goes (no src, or a file of this site's
	// uploads that does not exist: a broken image and a 404 in the console),
	// srcset files that do not exist are left out, and with drop_images
	// every image of the text goes. Each with its figure / link / gallery
	// box when that holds nothing else. Listed in the result.
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( ! bth_dom_attached( $img, $root ) ) {
			continue;
		}
		$src = bth_dom_img_src( $img );
		$why = '';
		if ( '' === $src ) {
			$why = 'no src';
		} elseif ( ! bth_upload_url_exists( $src ) ) {
			$why = 'missing file';
		} elseif ( ! empty( $args['drop_images'] ) ) {
			$why = 'hidden';
		}
		if ( '' !== $why ) {
			$result['dropped_images'][] = array(
				'src' => $src,
				'why' => $why,
			);
			$remove( bth_dom_image_box( $img, $root ) );
			continue;
		}
		$srcset = trim( (string) $img->getAttribute( 'srcset' ) );
		if ( '' !== $srcset ) {
			$keep = array();
			foreach ( preg_split( '/,\s+(?=\S)/', $srcset ) as $candidate ) {
				$url = strtok( trim( $candidate ), ' ' );
				if ( false !== $url && bth_upload_url_exists( $url ) ) {
					$keep[] = trim( $candidate );
				} elseif ( false !== $url ) {
					$result['dropped_images'][] = array(
						'src' => $url,
						'why' => 'missing srcset file',
					);
				}
			}
			if ( $keep ) {
				$img->setAttribute( 'srcset', implode( ', ', $keep ) );
			} else {
				$img->removeAttribute( 'srcset' );
				$img->removeAttribute( 'sizes' );
			}
		}
	}

	// 9. Emptied tables, then empty leftovers and heading clean-up (repeated,
	// as removing "Daily" can leave "Rates" with nothing under it).
	foreach ( $tables as $table ) {
		if ( ! bth_dom_attached( $table, $root ) ) {
			continue;
		}
		$filled = false;
		foreach ( $xp->query( './/td', $table ) as $cell ) {
			if ( '' !== bth_norm_text( $cell->textContent ) ) {
				$filled = true;
				break;
			}
		}
		if ( ! $filled ) {
			$remove( bth_dom_closest( $table, array( 'figure' ), $root ) ?: $table );
		}
	}
	$keys = array_filter( array_map( 'bth_text_key', (array) $args['titles'] ) );
	for ( $pass = 0; $pass < 5; $pass++ ) {
		bth_dom_remove_empty( $xp, $root );
		$before = $removed;
		foreach ( iterator_to_array( $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root ) ) as $heading ) {
			if ( ! bth_dom_attached( $heading, $root ) ) {
				continue;
			}
			$block = bth_dom_heading_block( $heading, $root );
			if ( in_array( bth_text_key( $heading->textContent ), $keys, true ) ) {
				$remove( $block ); // Repeats the H1.
				continue;
			}
			$next  = bth_dom_next_content( $block );
			$first = $next ? bth_dom_first_heading( $xp, $next ) : null;
			if ( $first && bth_heading_key( $first->textContent ) === bth_heading_key( $heading->textContent ) ) {
				// Same heading twice in a row ("TREASURE HUNTS IN BANGKOK" then
				// "Treasure hunts in Bangkok"): the ALL-CAPS one goes, else the second.
				$remove( bth_is_caps( $heading->textContent ) && ! bth_is_caps( $first->textContent ) ? $block : bth_dom_heading_block( $first, $root ) );
				continue;
			}
			if ( bth_is_price_heading( $heading->textContent ) || bth_is_rate_heading( $heading->textContent ) ) {
				$remove( $block ); // "ULTIMATE TRAIL RATES", "DAILY": always, even without a price.
				continue;
			}
			$empty = ! $next || ( $first && (int) substr( $first->nodeName, 1 ) <= (int) substr( $heading->nodeName, 1 ) );
			if ( $empty && bth_word_count( $heading->textContent ) <= 8 ) {
				$remove( $block ); // Heading with nothing under it.
			}
		}
		if ( $removed === $before ) {
			break;
		}
	}
	bth_dom_remove_empty( $xp, $root );

	// 10. Presentation: image galleries, tip boxes, lead paragraph.
	bth_dom_group_images( $xp, $root, $dom );
	// Old images carry Elementor's small size hint ("(max-width: 300px) 100vw,
	// 300px"); in the prose a photo is full column width (or a gallery
	// column), so the browser picks a large enough file from the srcset.
	foreach ( $xp->query( './/img[@srcset]', $root ) as $img ) {
		$img->setAttribute( 'sizes', bth_dom_closest_class( $img, array( 'prose-gallery' ), $root ) ? '(min-width: 900px) 380px, 50vw' : '(min-width: 900px) 760px, 100vw' );
	}
	foreach ( iterator_to_array( $xp->query( './/p', $root ) ) as $p ) {
		if ( preg_match( '/^(?:tip|note)\s*:/iu', bth_norm_text( $p->textContent ) ) ) {
			$box  = $dom->createElement( 'div' );
			$mark = $dom->createElement( 'b', '!' );
			$box->setAttribute( 'class', 'tip-box' );
			$mark->setAttribute( 'class', 'tip-box__mark' );
			$mark->setAttribute( 'aria-hidden', 'true' );
			$p->parentNode->replaceChild( $box, $p );
			$box->appendChild( $mark );
			$box->appendChild( $p );
		}
	}
	if ( $args['lead'] ) {
		foreach ( $xp->query( './/p', $root ) as $p ) {
			if ( '' !== bth_norm_text( $p->textContent ) && ! bth_dom_closest_class( $p, array( 'tip-box' ), $root ) ) {
				$p->setAttribute( 'class', trim( $p->getAttribute( 'class' ) . ' lead' ) );
				break;
			}
		}
	}

	// 11. Images of the text, without duplicates.
	$result['images'] = bth_dom_images( $xp, $root );

	// 12. First real sentence (8+ words, not all caps, not an old line): a
	// hero lead when the page has no "Hero text" field (bth_hero_lead()).
	foreach ( $xp->query( './/p', $root ) as $p ) {
		$text = bth_norm_text( $p->textContent );
		if ( bth_word_count( $text ) >= 8 && preg_match( '/\p{Ll}/u', $text ) && ! bth_is_old_hero_line( $text ) && ! bth_has_price( $text )
			&& ! bth_dom_closest( $p, array( 'li', 'blockquote', 'td', 'figcaption' ), $root ) && ! bth_dom_closest_class( $p, array( 'tip-box', 'elementor-tab-content', 'elementor-toggle-content' ), $root ) ) {
			$result['first'] = array(
				'text' => $text,
				'html' => $dom->saveHTML( $p ),
			);
			break;
		}
	}

	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	$result['html']    = $out;
	$result['removed'] = $removed;
	return $result;
}

/**
 * Is the text in capitals ("BE THE FIRST", "FULL DAY")?
 *
 * @param string $text Text.
 * @return bool
 */
function bth_is_caps( $text ) {
	return (bool) preg_match( '/\p{Lu}.*\p{Lu}/u', (string) $text ) && ! preg_match( '/\p{Ll}/u', (string) $text );
}

/**
 * Does an element hold a real sentence: a paragraph, list item or loose
 * text of $limit words or more?
 *
 * @param DOMXPath $xp    XPath.
 * @param DOMNode  $el    Element.
 * @param int      $limit Words.
 * @return bool
 */
function bth_dom_has_long_text( $xp, $el, $limit = 12 ) {
	if ( $el instanceof DOMText ) {
		return bth_word_count( $el->textContent ) >= $limit;
	}
	if ( bth_word_count( $el->textContent ) < $limit ) {
		return false;
	}
	foreach ( $xp->query( './/p|.//li|.//blockquote|.//td|.//dd|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//text()[parent::div or parent::section or parent::article]', $el ) as $part ) {
		if ( bth_word_count( $part->textContent ) >= $limit ) {
			return true;
		}
	}
	return in_array( $el->nodeName, array( 'p', 'li', 'blockquote', 'td', 'dd' ), true );
}

/**
 * The next / previous piece of text in reading order (not inside $node),
 * as the largest element holding only that text.
 *
 * @param DOMNode $node Node.
 * @param DOMNode $root Root.
 * @param bool    $next Next (true) or previous (false).
 * @return DOMNode|null
 */
function bth_dom_near_text( $node, $root, $next ) {
	$n = $node;
	while ( $n && $n !== $root ) {
		$sib = $next ? $n->nextSibling : $n->previousSibling;
		while ( $sib ) {
			if ( '' !== bth_norm_text( $sib->textContent ) ) {
				// Go down to the first / last text inside it.
				$texts = array();
				if ( $sib instanceof DOMText ) {
					$texts[] = $sib;
				} else {
					foreach ( ( new DOMXPath( $sib->ownerDocument ) )->query( './/text()[normalize-space()]', $sib ) as $t ) {
						$texts[] = $t;
					}
				}
				$text = $next ? $texts[0] : $texts[ count( $texts ) - 1 ];
				$key  = bth_norm_text( $text->textContent );
				$unit = $text;
				while ( $unit->parentNode && $unit->parentNode !== $root && bth_norm_text( $unit->parentNode->textContent ) === $key ) {
					$unit = $unit->parentNode;
				}
				// A line broken by <br> is one line: its whole block.
				$block = bth_dom_closest( $unit, array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote' ), $root );
				return $block ? $block : $unit;
			}
			$sib = $next ? $sib->nextSibling : $sib->previousSibling;
		}
		$n = $n->parentNode;
	}
	return null;
}

/**
 * Removes old Elementor price boxes (see step 7b of bth_clean_content()).
 *
 * A box is found by its button: a standalone link or button of 1–3 words
 * with a real link (or an old button text), with a short slogan (1–4
 * words, not a heading, not a link, not a sentence) just before or after
 * it. The box is the largest element around the button without a real
 * sentence, plus the short blocks and headings right before it (its
 * title, feature list: stopped by a sentence, a photo or a long heading)
 * and the slogan right after it.
 *
 * @param DOMXPath $xp     XPath.
 * @param DOMNode  $root   Root.
 * @param callable $remove Removes one node (and counts it).
 */
function bth_dom_remove_price_boxes( $xp, $root, $remove ) {
	$containers = array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer', 'figure' );
	$slogan     = static function ( $unit ) use ( $xp ) {
		if ( ! $unit ) {
			return false;
		}
		$text = bth_norm_text( $unit->textContent );
		if ( '' === $text || bth_word_count( $text ) > 4 || preg_match( '/[.?:!,;]$/u', $text ) || bth_has_price( $text ) ) {
			return false;
		}
		if ( $unit instanceof DOMElement && ( preg_match( '/^(?:h[1-6]|a|button|li|ul|ol|td|th)$/', $unit->nodeName ) || $xp->query( './/a|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//li', $unit )->length ) ) {
			return false;
		}
		return ! ( $unit->parentNode && in_array( $unit->parentNode->nodeName, array( 'a', 'button', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) );
	};
	foreach ( iterator_to_array( $xp->query( './/a|.//button', $root ) ) as $cta ) {
		if ( ! bth_dom_attached( $cta, $root ) ) {
			continue;
		}
		$text = bth_norm_text( $cta->textContent );
		$href = 'a' === $cta->nodeName ? trim( (string) $cta->getAttribute( 'href' ) ) : 'button';
		if ( '' === $text || bth_word_count( $text ) > 3 || '?' === substr( $text, -1 ) || ( ( '' === $href || '#' === $href ) && ! bth_is_junk_link( $text ) ) ) {
			continue;
		}
		// Standalone: the largest element holding only the button text.
		$line = $cta;
		while ( $line->parentNode && $line->parentNode !== $root && bth_norm_text( $line->parentNode->textContent ) === $text ) {
			$line = $line->parentNode;
		}
		if ( $line->parentNode !== $root && ! in_array( $line->parentNode->nodeName, $containers, true ) ) {
			continue; // A link inside a sentence, list or heading.
		}
		$after  = bth_dom_near_text( $line, $root, true );
		$before = bth_dom_near_text( $line, $root, false );
		if ( ! $slogan( $after ) && ! $slogan( $before ) ) {
			continue;
		}

		$box = $line;
		while ( $box->parentNode && $box->parentNode !== $root && ! bth_dom_has_long_text( $xp, $box->parentNode ) ) {
			$box = $box->parentNode;
		}
		$drop   = array( $box );
		$titled = $box instanceof DOMElement && bth_dom_first_heading( $xp, $box );
		// Title, feature list… just before the box.
		for ( $n = $box->previousSibling; $n; $n = $n->previousSibling ) {
			$words = bth_word_count( $n->textContent );
			$media = $n instanceof DOMElement && bth_dom_has_media( $xp, $n );
			if ( 0 === $words && ! $media ) {
				continue;
			}
			$heading = $n instanceof DOMElement ? bth_dom_first_heading( $xp, $n ) : null;
			if ( $media && 0 === $words && $titled ) {
				$drop[] = $n; // The box photo, just above its title.
				break;
			}
			if ( $media || $words > 30 || bth_dom_has_long_text( $xp, $n ) || ( $heading && bth_word_count( $heading->textContent ) > 6 ) || '?' === substr( bth_norm_text( $n->textContent ), -1 ) ) {
				break;
			}
			$drop[] = $n;
			$titled = (bool) $heading;
		}
		// The slogan just after it.
		$count = 0;
		for ( $n = $box->nextSibling; $n && $count < 2; $n = $n->nextSibling ) {
			$words = bth_word_count( $n->textContent );
			if ( 0 === $words && ! ( $n instanceof DOMElement && bth_dom_has_media( $xp, $n ) ) ) {
				continue;
			}
			if ( ! $slogan( $n ) ) {
				break;
			}
			$drop[] = $n;
			++$count;
		}
		foreach ( $drop as $n ) {
			$remove( $n );
		}
	}
}

/**
 * Removes blocks, lists and images that are on the page 2+ times: the
 * repeats, or all of them when short (under 12 words). Text inside a list
 * item, table, caption, tab or toggle, and questions, are not compared one
 * by one.
 *
 * @param DOMXPath $xp     XPath.
 * @param DOMNode  $root   Root.
 * @param callable $remove Removes one node (and counts it).
 */
function bth_dom_remove_repeats( $xp, $root, $remove ) {
	$handle = static function ( $groups ) use ( $remove ) {
		foreach ( $groups as $nodes ) {
			if ( count( $nodes ) < 2 ) {
				continue;
			}
			// A heading keeps its first copy (it may have text under it).
			$short = bth_word_count( $nodes[0]->textContent ) < 12 && ! preg_match( '/^h[1-6]$/', $nodes[0]->nodeName );
			foreach ( $nodes as $i => $node ) {
				if ( $short || $i > 0 ) {
					$remove( $node );
				}
			}
		}
	};
	$skip = static function ( $node ) use ( $root ) {
		return ! bth_dom_attached( $node, $root ) || bth_dom_closest( $node, array( 'li', 'td', 'th', 'figcaption', 'table', 'nav' ), $root )
			|| bth_dom_closest_class( $node, array( 'elementor-tab-content', 'elementor-toggle-content', 'faq-answer' ), $root );
	};

	// Whole lists, and the same item twice in one list.
	$groups = array();
	foreach ( iterator_to_array( $xp->query( './/ul|.//ol', $root ) ) as $list ) {
		if ( $skip( $list ) ) {
			continue;
		}
		$seen = array();
		foreach ( iterator_to_array( $xp->query( './li', $list ) ) as $li ) {
			$key = bth_text_key( $li->textContent );
			if ( '' !== $key && isset( $seen[ $key ] ) ) {
				$remove( $li );
			}
			$seen[ $key ] = true;
		}
		$key = bth_text_key( $list->textContent );
		if ( strlen( $key ) >= 4 ) {
			$groups[ $key ][] = $list;
		}
	}
	$handle( $groups );

	// Paragraphs, headings, quotes, loose text.
	$groups = array();
	foreach ( iterator_to_array( $xp->query( './/p|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//blockquote|.//text()[parent::div or parent::section or parent::article]', $root ) ) as $node ) {
		if ( $skip( $node ) || ( $node instanceof DOMElement && 'p' === $node->nodeName && bth_dom_closest( $node, array( 'blockquote' ), $root ) ) ) {
			continue;
		}
		$text = bth_norm_text( $node->textContent );
		$key  = bth_text_key( $text );
		if ( strlen( $key ) < 4 || in_array( substr( $text, -1 ), array( '?', ':' ), true ) ) {
			continue; // Questions, and labels like "PROS:" / "CONS:" of each section.
		}
		$groups[ $key ][] = $node;
	}
	$handle( $groups );

	// The same photo again (any size of it): the repeats go.
	$seen = array();
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( ! bth_dom_attached( $img, $root ) ) {
			continue;
		}
		$src = '';
		foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
			$value = trim( (string) $img->getAttribute( $attr ) );
			if ( '' !== $value && 0 !== strpos( $value, 'data:' ) ) {
				$src = $value;
				break;
			}
		}
		$key = preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', strtok( $src, '?' ) );
		if ( '' === $src ) {
			continue;
		}
		if ( isset( $seen[ $key ] ) ) {
			$box = $img;
			while ( $box->parentNode && $box->parentNode !== $root && '' === bth_norm_text( $box->parentNode->textContent ) && 1 === $box->parentNode->getElementsByTagName( 'img' )->length ) {
				$box = $box->parentNode;
			}
			$remove( $box );
		}
		$seen[ $key ] = true;
	}
}

/**
 * Wraps 2+ image-only blocks in a row in <div class="prose-gallery
 * prose-gallery--2"> (2 or 4 photos) or "prose-gallery--3" (3, 5 or more).
 *
 * @param DOMXPath    $xp   XPath.
 * @param DOMNode     $root Root.
 * @param DOMDocument $dom  Document.
 */
function bth_dom_group_images( $xp, $root, $dom ) {
	$parents = array( $root );
	foreach ( $xp->query( './/*', $root ) as $el ) {
		$parents[] = $el;
	}
	foreach ( $parents as $parent ) {
		if ( ! bth_dom_attached( $parent, $root ) || ( $parent instanceof DOMElement && preg_match( '/\bprose-gallery\b/', $parent->getAttribute( 'class' ) ) ) ) {
			continue;
		}
		$run = array();
		$children = iterator_to_array( $parent->childNodes );
		$children[] = null; // End marker.
		foreach ( $children as $child ) {
			if ( $child instanceof DOMText && '' === bth_norm_text( $child->textContent ) ) {
				continue;
			}
			if ( $child instanceof DOMElement && '' === bth_norm_text( $child->textContent ) && ( 'img' === $child->nodeName || $child->getElementsByTagName( 'img' )->length ) ) {
				$run[] = $child;
				continue;
			}
			if ( count( $run ) >= 2 ) {
				// 2 or 4 photos: 2 columns; 3, 5 or more: 3 columns.
				$wrap = $dom->createElement( 'div' );
				$wrap->setAttribute( 'class', 'prose-gallery prose-gallery--' . ( in_array( count( $run ), array( 2, 4 ), true ) ? 2 : 3 ) );
				$parent->insertBefore( $wrap, $run[0] );
				foreach ( $run as $item ) {
					$wrap->appendChild( $item );
				}
			}
			$run = array();
		}
	}
}

/**
 * The file an image shows: data-src / data-lazy-src (lazy-load plugins),
 * else src; never a data: placeholder. '' when there is none.
 *
 * @param DOMElement $img Image.
 * @return string
 */
function bth_dom_img_src( $img ) {
	foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
		$value = trim( (string) $img->getAttribute( $attr ) );
		if ( '' !== $value && 0 !== strpos( $value, 'data:' ) ) {
			return $value;
		}
	}
	return '';
}

/**
 * Does an image URL work? A file of this site's uploads folder must exist
 * on disk; other URLs (another domain, the theme) are trusted. Cached per
 * request.
 *
 * @param string $url URL (absolute, protocol-relative or /wp-content/…).
 * @return bool
 */
function bth_upload_url_exists( $url ) {
	static $cache = array();
	$url = html_entity_decode( trim( (string) $url ), ENT_QUOTES );
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$site  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$ok    = true;
	$local = '' === $host || preg_replace( '/^www\./', '', $host ) === preg_replace( '/^www\./', '', $site );
	if ( $local && false !== ( $at = strpos( $path, '/wp-content/uploads/' ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.Found
		$uploads = wp_get_upload_dir();
		$file    = trailingslashit( $uploads['basedir'] ) . rawurldecode( substr( $path, $at + strlen( '/wp-content/uploads/' ) ) );
		$ok      = '' !== $uploads['basedir'] && is_file( $file );
	}
	$cache[ $url ] = $ok;
	return $ok;
}

/**
 * What goes with an image: its figure, link, picture or gallery box when
 * that holds no text and no other image, else the image.
 *
 * @param DOMElement $img  Image.
 * @param DOMNode    $root Root.
 * @return DOMNode
 */
function bth_dom_image_box( $img, $root ) {
	$figure = bth_dom_closest( $img, array( 'figure' ), $root );
	if ( $figure && 1 === $figure->getElementsByTagName( 'img' )->length ) {
		$img = $figure; // With its caption.
	}
	$box = $img;
	while ( $box->parentNode && $box->parentNode !== $root && '' === bth_norm_text( $box->parentNode->textContent ) && 1 >= $box->parentNode->getElementsByTagName( 'img' )->length ) {
		$box = $box->parentNode;
	}
	return $box;
}

/**
 * Images of the content, without duplicates (same attachment, or the same
 * file in another size like "-300x200").
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 * @return array<int,array{id:int,src:string,alt:string}>
 */
function bth_dom_images( $xp, $root ) {
	$images = array();
	foreach ( $xp->query( './/img', $root ) as $img ) {
		$src = '';
		foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
			$value = trim( (string) $img->getAttribute( $attr ) );
			if ( '' !== $value && 0 !== strpos( $value, 'data:' ) ) {
				$src = $value;
				break;
			}
		}
		if ( '' === $src || preg_match( '/\.svg(\?|$)/i', $src ) ) {
			continue;
		}
		$id  = preg_match( '/\bwp-image-(\d+)\b/', (string) $img->getAttribute( 'class' ), $m ) ? (int) $m[1] : 0;
		$key = $id ? 'id' . $id : preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', strtok( $src, '?' ) );
		if ( ! isset( $images[ $key ] ) ) {
			$images[ $key ] = array(
				'id'  => $id,
				'src' => $src,
				'alt' => (string) $img->getAttribute( 'alt' ),
			);
		}
	}
	return array_values( $images );
}

/**
 * The block of an old review: its Elementor widget, else the closest
 * paragraph / list item / quote / figure, else a small div around it.
 *
 * @param DOMNode $node Node with a review marker.
 * @param DOMNode $root Root.
 * @return DOMNode
 */
function bth_dom_review_block( $node, $root ) {
	$widget = bth_dom_closest_class( $node, array( 'elementor-widget', 'elementor-testimonial-wrapper', 'testimonial', 'testimonials' ), $root );
	if ( $widget ) {
		return $widget;
	}
	$block = bth_dom_closest( $node, array( 'p', 'li', 'blockquote', 'figure' ), $root );
	if ( $block ) {
		return $block;
	}
	$div = bth_dom_closest( $node, array( 'div' ), $root );
	return ( $div && bth_word_count( $div->textContent ) <= 80 ) ? $div : $node;
}

/**
 * A small, roughly square image (≤ 120 px) or one marked as an avatar.
 *
 * @param DOMElement $img Image.
 * @return bool
 */
function bth_dom_is_avatar( $img ) {
	$class = strtolower( (string) $img->getAttribute( 'class' ) . ' ' . ( $img->parentNode instanceof DOMElement ? $img->parentNode->getAttribute( 'class' ) : '' ) );
	if ( false !== strpos( $class, 'avatar' ) || false !== strpos( $class, 'testimonial' ) ) {
		return true;
	}
	// Google review avatars are saved as "unnamed.png"; also avatar / profile files.
	$file = basename( (string) strtok( (string) $img->getAttribute( 'src' ), '?' ) );
	if ( preg_match( '/^(?:unnamed(?:-\d+)?|avatar[^.]*|profile[^.]*|gravatar[^.]*)\.(?:png|jpe?g|webp|gif)$/i', $file ) ) {
		return true;
	}
	$w = (int) $img->getAttribute( 'width' );
	$h = (int) $img->getAttribute( 'height' );
	return $w > 0 && $h > 0 && $w <= 120 && $h <= 120 && abs( $w - $h ) <= 0.2 * max( $w, $h );
}

/**
 * Previous sibling with text or media, or null.
 *
 * @param DOMNode $node Node.
 * @return DOMNode|null
 */
function bth_dom_prev_content( $node ) {
	for ( $n = $node->previousSibling; $n; $n = $n->previousSibling ) {
		if ( '' !== bth_norm_text( $n->textContent ) || ( $n instanceof DOMElement && ( 'img' === $n->nodeName || $n->getElementsByTagName( 'img' )->length ) ) ) {
			return $n;
		}
	}
	return null;
}

/**
 * Is the element only bold text ("<p><strong>Engine:</strong></p>")?
 *
 * @param DOMElement $el Element.
 * @return bool
 */
function bth_dom_is_bold_only( $el ) {
	$bold = '';
	foreach ( $el->childNodes as $child ) {
		if ( $child instanceof DOMText ) {
			if ( '' !== bth_norm_text( $child->textContent ) ) {
				return false;
			}
		} elseif ( $child instanceof DOMElement && in_array( $child->nodeName, array( 'strong', 'b' ), true ) ) {
			$bold .= $child->textContent;
		} elseif ( $child instanceof DOMElement && '' !== bth_norm_text( $child->textContent ) ) {
			return false;
		}
	}
	return '' !== bth_norm_text( $bold );
}

/**
 * Removes the innermost elements (of $query) whose text passes $test: an
 * element is skipped when one of its $query descendants also passes, so a
 * list keeps its other items. Repeated until nothing matches.
 *
 * @param DOMXPath $xp        XPath.
 * @param DOMNode  $root      Root.
 * @param string   $query     Relative XPath of the candidates.
 * @param callable $test      Text test.
 * @param callable $remove    Removes one element (and counts it).
 * @param bool     $cell_rows True: a td / th is replaced by its row.
 */
function bth_dom_remove_innermost( $xp, $root, $query, $test, $remove, $cell_rows ) {
	for ( $pass = 0; $pass < 5; $pass++ ) {
		$targets = array();
		foreach ( $xp->query( $query, $root ) as $el ) {
			if ( ! $test( $el->textContent ) ) {
				continue;
			}
			foreach ( $xp->query( $query, $el ) as $child ) {
				if ( $test( $child->textContent ) ) {
					continue 2; // A smaller element matches: that one goes.
				}
			}
			if ( $cell_rows && in_array( $el->nodeName, array( 'td', 'th' ), true ) ) {
				$el = bth_dom_closest( $el, array( 'tr' ), $root ) ?: $el;
			}
			$targets[ spl_object_id( $el ) ] = $el;
		}
		if ( ! $targets ) {
			return;
		}
		foreach ( $targets as $el ) {
			$remove( $el );
		}
	}
}

/**
 * Removes lists, paragraphs, table parts, headings and Elementor widgets /
 * accordions / columns / sections left without text or media.
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 */
function bth_dom_remove_empty( $xp, $root ) {
	$query = './/ul|.//ol|.//li|.//p|.//tbody|.//thead|.//tr|.//table|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//a|.//strong|.//b|' . bth_xpath_classes(
		array( 'elementor-widget', 'elementor-widget-wrap', 'elementor-column', 'elementor-container', 'elementor-section', 'elementor-accordion', 'elementor-accordion-item', 'elementor-toggle', 'elementor-toggle-item', 'elementor-divider', 'e-con', 'e-con-inner' )
	);
	for ( $pass = 0; $pass < 4; $pass++ ) {
		$gone = 0;
		foreach ( iterator_to_array( $xp->query( $query, $root ) ) as $el ) {
			if ( bth_dom_attached( $el, $root ) && '' === bth_norm_text( $el->textContent ) && ! bth_dom_has_media( $xp, $el ) ) {
				$el->parentNode->removeChild( $el );
				++$gone;
			}
		}
		if ( ! $gone ) {
			return;
		}
	}
}

/**
 * Relative XPath matching elements that have one of the classes.
 *
 * @param string[] $classes Class names.
 * @return string
 */
function bth_xpath_classes( $classes ) {
	$parts = array();
	foreach ( $classes as $class ) {
		$parts[] = './/*[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]';
	}
	return implode( '|', $parts );
}

/**
 * Does the element contain an image, video, iframe, form...?
 *
 * @param DOMXPath $xp XPath.
 * @param DOMNode  $el Element.
 * @return bool
 */
function bth_dom_has_media( $xp, $el ) {
	if ( in_array( $el->nodeName, array( 'img', 'picture', 'iframe', 'video', 'svg', 'input', 'form', 'hr' ), true ) ) {
		return true;
	}
	return (bool) $xp->query( './/img|.//picture|.//iframe|.//video|.//svg|.//input|.//form', $el )->length;
}

/**
 * The outermost wrapper of a heading that holds nothing else (Elementor
 * puts headings in widget / container divs).
 *
 * @param DOMElement $heading Heading.
 * @param DOMNode    $root    Root.
 * @return DOMNode
 */
function bth_dom_heading_block( $heading, $root ) {
	$text  = bth_norm_text( $heading->textContent );
	$block = $heading;
	while ( $block->parentNode && $block->parentNode !== $root && bth_norm_text( $block->parentNode->textContent ) === $text ) {
		$block = $block->parentNode;
	}
	return $block;
}

/**
 * Next sibling with text or media, or null.
 *
 * @param DOMNode $node Node.
 * @return DOMNode|null
 */
function bth_dom_next_content( $node ) {
	for ( $n = $node->nextSibling; $n; $n = $n->nextSibling ) {
		if ( $n instanceof DOMText && '' !== bth_norm_text( $n->textContent ) ) {
			return $n;
		}
		if ( $n instanceof DOMElement && ( '' !== bth_norm_text( $n->textContent ) || in_array( $n->nodeName, array( 'img', 'picture', 'iframe', 'video', 'figure' ), true ) || $n->getElementsByTagName( 'img' )->length ) ) {
			return $n;
		}
	}
	return null;
}

/**
 * The heading a node starts with (its first non-empty text is inside a
 * heading), or null.
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $node Node.
 * @return DOMElement|null
 */
function bth_dom_first_heading( $xp, $node ) {
	if ( ! $node instanceof DOMElement ) {
		return null;
	}
	if ( preg_match( '/^h[1-6]$/', $node->nodeName ) ) {
		return $node;
	}
	$first = null;
	foreach ( $xp->query( './/text()', $node ) as $text ) {
		if ( '' !== bth_norm_text( $text->textContent ) ) {
			$first = $text;
			break;
		}
	}
	for ( $n = $first ? $first->parentNode : null; $n; $n = $n->parentNode ) {
		if ( preg_match( '/^h[1-6]$/', $n->nodeName ) ) {
			return $n;
		}
		if ( $n === $node ) {
			break;
		}
	}
	return null;
}

/**
 * Text of a table row with its cells separated by spaces.
 *
 * @param DOMXPath $xp  XPath.
 * @param DOMNode  $row Row.
 * @return string
 */
function bth_dom_row_text( $xp, $row ) {
	$cells = array();
	foreach ( $xp->query( './/td|.//th', $row ) as $cell ) {
		$cells[] = $cell->textContent;
	}
	return bth_norm_text( implode( ' ', $cells ) );
}

/**
 * Fallback without the PHP DOM extension: removes simple (not nested)
 * <p>, <li>, <tr> and <h2>-<h6> elements with a price, an old hero line,
 * a price fragment or an old text.
 *
 * @param string $html    HTML.
 * @param int    $removed Set to the number of removed lines.
 * @return string
 */
function bth_clean_content_regex( $html, &$removed = 0 ) {
	$removed = 0;
	$out     = preg_replace_callback(
		'#<(p|li|tr|h[2-6])\b[^>]*>(?:(?!<\1\b).)*?</\1>#is',
		static function ( $m ) use ( &$removed ) {
			$text = html_entity_decode( wp_strip_all_tags( $m[0] ), ENT_QUOTES, 'UTF-8' );
			if ( bth_has_price( $text ) || bth_is_old_hero_line( $text ) || bth_is_junk_text( $text ) || ( 'tr' !== strtolower( $m[1] ) && bth_is_price_fragment( $text ) ) ) {
				++$removed;
				return '';
			}
			return $m[0];
		},
		$html
	);
	return null === $out ? $html : $out;
}

/**
 * Is the node still inside $root (not removed with one of its parents)?
 *
 * @param DOMNode $node Node.
 * @param DOMNode $root Root.
 * @return bool
 */
function bth_dom_attached( $node, $root ) {
	for ( $n = $node; $n; $n = $n->parentNode ) {
		if ( $n === $root ) {
			return true;
		}
	}
	return false;
}

/**
 * Closest ancestor (not the node itself) with one of the tag names, below $root.
 *
 * @param DOMNode  $node  Node.
 * @param string[] $names Tag names.
 * @param DOMNode  $root  Root.
 * @return DOMElement|null
 */
function bth_dom_closest( $node, $names, $root ) {
	for ( $n = $node->parentNode; $n && $n !== $root; $n = $n->parentNode ) {
		if ( in_array( $n->nodeName, $names, true ) ) {
			return $n;
		}
	}
	return null;
}

/**
 * Closest ancestor (not the node itself) with one of the classes, below $root.
 *
 * @param DOMNode  $node    Node.
 * @param string[] $classes Class names.
 * @param DOMNode  $root    Root.
 * @return DOMElement|null
 */
function bth_dom_closest_class( $node, $classes, $root ) {
	for ( $n = $node->parentNode; $n && $n !== $root; $n = $n->parentNode ) {
		if ( $n instanceof DOMElement ) {
			$has = preg_split( '/\s+/', (string) $n->getAttribute( 'class' ) );
			if ( array_intersect( $classes, $has ) ) {
				return $n;
			}
		}
	}
	return null;
}

/**
 * Light cleaning, for the pages converted from Elementor (their text is
 * clean already): only the lines holding a price go (old prices; the
 * prices on the site come from the Activity box). The first real sentence
 * is found for the hero lead, as in bth_clean_content().
 *
 * @param string $html   HTML.
 * @param array  $result Empty result of bth_clean_content().
 * @return array Result.
 */
function bth_clean_content_light( $html, $result ) {
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="bth-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="bth-root"]' )->item( 0 );
	if ( ! $root ) {
		return $result;
	}
	$removed = 0;
	$remove  = static function ( $node ) use ( $root, &$removed ) {
		if ( $node && bth_dom_attached( $node, $root ) ) {
			$node->parentNode->removeChild( $node );
			++$removed;
		}
	};
	bth_dom_remove_innermost( $xp, $root, './/p|.//li|.//tr|.//td|.//th|.//h2|.//h3|.//h4|.//h5|.//h6', 'bth_has_price', $remove, true );
	foreach ( $xp->query( './/p', $root ) as $p ) {
		$text = bth_norm_text( $p->textContent );
		if ( bth_word_count( $text ) >= 8 && preg_match( '/\p{Ll}/u', $text ) && ! bth_dom_closest( $p, array( 'li', 'blockquote', 'td', 'figcaption' ), $root ) ) {
			$result['first'] = array(
				'text' => $text,
				'html' => $dom->saveHTML( $p ),
			);
			break;
		}
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	$result['html']    = $out;
	$result['removed'] = $removed;
	return $result;
}

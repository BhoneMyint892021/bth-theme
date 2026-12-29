<?php
/**
 * Small reusable helpers: text lines, prices, placeholders, logo, icons.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cleans a price typed as "3,000" / "3000 THB" / 3000 into a number.
 *
 * @param mixed $value Raw value.
 * @return float 0 when empty.
 */
function bth_number( $value ) {
	if ( is_numeric( $value ) ) {
		return (float) $value;
	}
	$clean = preg_replace( '/[^\d.]/', '', (string) $value );
	return '' === $clean ? 0.0 : (float) $clean;
}

/**
 * Formats a price in Thai baht, e.g. "฿3,000".
 *
 * @param float $amount Amount.
 * @return string Empty string when the amount is 0.
 */
function bth_price( $amount ) {
	if ( $amount <= 0 ) {
		return '';
	}
	return '฿' . number_format( (float) $amount, floor( $amount ) == $amount ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons
}

/**
 * Do the prices include VAT? Customize → BTH contact → "Prices include VAT"
 * (off: every price says it excludes the 7% VAT). One switch for all the
 * wording below.
 *
 * @return bool
 */
function bth_prices_include_vat() {
	return '' !== bth_contact( 'bth_prices_vat' );
}

/**
 * What follows a price: " + 7% VAT" (long) or " + VAT" (short, bars and
 * cards); '' when the prices include VAT.
 *
 * @param bool $short Short form.
 * @return string
 */
function bth_vat_suffix( $short = false ) {
	if ( bth_prices_include_vat() ) {
		return '';
	}
	return $short ? __( ' + VAT', 'bth' ) : __( ' + 7% VAT', 'bth' );
}

/**
 * "excluding 7% VAT" / "excluding VAT" (or "including …") for the notes.
 *
 * @param bool $short Without the rate.
 * @return string
 */
function bth_vat_words( $short = false ) {
	if ( bth_prices_include_vat() ) {
		return $short ? __( 'including VAT', 'bth' ) : __( 'including 7% VAT', 'bth' );
	}
	return $short ? __( 'excluding VAT', 'bth' ) : __( 'excluding 7% VAT', 'bth' );
}

/**
 * Splits a textarea into non-empty trimmed lines.
 *
 * @param string $text Text.
 * @return string[]
 */
function bth_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/**
 * Splits a textarea into blocks separated by an empty line.
 *
 * @param string $text Text.
 * @return string[][] Each block is a list of lines.
 */
function bth_blocks( $text ) {
	$chunks = preg_split( '/(\r\n|\r|\n)\s*(\r\n|\r|\n)/', trim( (string) $text ) );
	$blocks = array();
	foreach ( $chunks as $chunk ) {
		$lines = bth_lines( $chunk );
		if ( $lines ) {
			$blocks[] = $lines;
		}
	}
	return $blocks;
}

/**
 * Does a text hold a placeholder in square brackets ("[PRICE]", "[Answer
 * from Ben]")? Placeholders are typed in the editor for what is still
 * missing; they are never shown on the site.
 *
 * @param string $text Text.
 * @return bool
 */
function bth_has_placeholder( $text ) {
	return (bool) preg_match( '/\[[^\]\[]{2,}\]/u', (string) $text );
}

/**
 * A text for the site: trimmed, or '' when it holds a placeholder (the
 * whole text is left out, never half a sentence). "[ask us]" alone is
 * shown as "On request".
 *
 * @param string $text Text.
 * @return string
 */
function bth_text( $text ) {
	$text = trim( (string) $text );
	if ( preg_match( '/^\[\s*ask us\s*\]$/i', $text ) ) {
		return __( 'On request', 'bth' ); // "[ask us]" in the admin: "On request" on the site.
	}
	return bth_has_placeholder( $text ) ? '' : $text;
}

/**
 * Lines for the site: placeholders left out.
 *
 * @param string[] $lines Lines.
 * @return string[]
 */
function bth_text_lines( $lines ) {
	return array_values( array_filter( array_map( 'bth_text', (array) $lines ), 'strlen' ) );
}

/**
 * Prints the logo. Header ('dark'): the emblem (the Customizer logo, else
 * the compass mark) + the wordmark "Bangkok / Treasure Hunts" on two lines,
 * same size (Cinzel: "Bangkok" green, "Treasure Hunts" dark gold).
 * 'light' (dark backgrounds): the compass mark + the plain text name.
 *
 * @param string $variant 'dark' text on light backgrounds, 'light' on dark ones.
 * @param bool   $link    Wrap it in a link to the homepage.
 */
function bth_logo( $variant = 'dark', $link = true ) {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$mark    = '<span class="logo__mark" aria-hidden="true">' . bth_icon( 'compass' ) . '</span>';
	if ( 'dark' === $variant ) {
		if ( $logo_id ) {
			$mark = wp_get_attachment_image(
				$logo_id,
				'full',
				false,
				array(
					'class'   => 'logo__img',
					'alt'     => '',
					'loading' => 'eager',
				)
			);
		}
		$inner = $mark
			. '<span class="logo__text logo__name" aria-hidden="true">'
			. '<span class="logo__name-1">Bangkok</span>'
			. '<span class="logo__name-2">Treasure Hunts</span>'
			. '</span>';
	} else {
		$inner = $mark . '<span class="logo__text">Bangkok<br>Treasure Hunts</span>';
	}
	if ( $link ) {
		printf(
			'<a class="logo logo--%1$s" href="%2$s" rel="home" aria-label="%3$s">%4$s</a>',
			esc_attr( $variant ),
			esc_url( home_url( '/' ) ),
			esc_attr( bth_site_name() ),
			$inner // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
		);
	} else {
		printf( '<span class="logo logo--%1$s">%2$s</span>', esc_attr( $variant ), $inner ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Inline SVG icon (tiny, no icon font).
 *
 * @param string $name compass|whatsapp|phone|mail|check|arrow|chevron|menu|close|play|pin|clock|users|award|star|heart|bulb,
 *                     and the highlight icons (activity content): search|cart|car|utensils|boat|bike|zap|music|mic|eye|
 *                     sparkle|chat|temple|target|flower|leaf|cup|lantern|mask|map|mobile|coins|lock|train|puzzle.
 * @return string SVG markup.
 */
function bth_icon( $name ) {
	$paths = array(
		'compass'  => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
		'whatsapp' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.4 8.4 0 1 1 21 11.5z"/>',
		'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
		'mail'     => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm18 2-10 7L2 6"/>',
		'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'arrow'    => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
		'chevron'  => '<path d="M6 9l6 6 6-6"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'pin'      => '<path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Zm0-9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>',
		'clock'    => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4.5l3 2"/>',
		'users'    => '<path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm10 9v-1.5a3.5 3.5 0 0 0-2.6-3.4M15.5 4.1a3.5 3.5 0 0 1 0 6.8"/>',
		'award'    => '<circle cx="12" cy="9" r="6"/><path d="M8.5 13.9 7 22l5-3 5 3-1.5-8.1"/>',
		'star'     => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>',
		'heart'    => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1L12 21.5l8.8-8.8a5 5 0 0 0 0-7.1Z"/>',
		'bulb'     => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3Z"/>',
		// Highlight icons (activity content, inc/activity-content.php).
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'cart'     => '<path d="M3 4h2l2.4 11h11L21 8H7"/><circle cx="10" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
		'car'      => '<path d="M5 17H3v-5l2-5h11l3 5h2v5h-2M9 17h6M5 12h14"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
		'utensils' => '<path d="M7 3v8a2 2 0 0 0 2 2v8M5 3v5M9 3v5M17 21V3c-2 1.5-3 4-3 7v3h3"/>',
		'boat'     => '<path d="M4 15h16l-2 5H6l-2-5ZM12 15V4l6 8h-6"/>',
		'bike'     => '<circle cx="6" cy="16" r="4"/><circle cx="18" cy="16" r="4"/><path d="M6 16l4-8h5l3 8M10 8 8 5H6m7 3 3-3h2"/>',
		'zap'      => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
		'music'    => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
		'mic'      => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8 21h8"/>',
		'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
		'sparkle'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
		'chat'     => '<path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.2-4.4A8 8 0 1 1 21 12Z"/>',
		'temple'   => '<path d="M12 2 9 7h6l-3-5ZM7 7h10l2 3H5l2-3ZM5 10l-2 3h18l-2-3M5 13v8h14v-8M10 21v-5h4v5"/>',
		'target'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
		'flower'   => '<path d="M12 5a3 3 0 1 1 3 3 3 3 0 1 1-3 3 3 3 0 1 1-3-3 3 3 0 1 1 3-3ZM12 11v10M12 16c1.5-2 3.5-2.5 5-2M12 18c-1.5-2-3.5-2.5-5-2"/>',
		'leaf'     => '<path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15M5 19l7-7"/>',
		'cup'      => '<path d="M6 8h11v5a5 5 0 0 1-5 5h-1a5 5 0 0 1-5-5V8ZM17 9h1.5a2.5 2.5 0 0 1 0 5H17M8 2v3M11 2v3M14 2v3M5 21h13"/>',
		'lantern'  => '<path d="M12 2v3M9 5h6M8 7h8c1.5 2 1.5 8 0 10H8c-1.5-2-1.5-8 0-10ZM12 7v10M9 19h6M12 19v3"/>',
		'mask'     => '<path d="M4 5h16v6a8 8 0 0 1-16 0V5Z"/><path d="M8.5 10h1M14.5 10h1M9 14c1.8 1.5 4.2 1.5 6 0"/>',
		'map'      => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2ZM9 4v14M15 6v14"/>',
		'mobile'   => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
		'coins'    => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9a2.5 2.5 0 0 0-2.5-1.5c-1.5 0-2.5.8-2.5 2s1 1.7 2.5 2 2.5.8 2.5 2-1 2-2.5 2A2.5 2.5 0 0 1 9.5 15M12 6v1.5M12 16.5V18"/>',
		'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'train'    => '<rect x="5" y="3" width="14" height="14" rx="3"/><path d="M5 11h14M9 21l1.5-4M15 21l-1.5-4"/>',
		'puzzle'   => '<path d="M10 4a2 2 0 1 1 4 0v2h4v4h-2a2 2 0 1 0 0 4h2v4h-4v-2a2 2 0 1 0-4 0v2H6v-4h2a2 2 0 1 0 0-4H6V6h4V4Z"/>',
	);
	if ( 'play' === $name ) {
		return '<svg class="icon icon--play" viewBox="0 0 24 24" width="34" height="34" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13l11-6.5z"/></svg>';
	}
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Prints a "Get a quote" link to the contact page (tracked as quote_click).
 *
 * @param string $location Where it is (click_location of the event).
 * @param string $class    CSS classes.
 * @param string $label    Text ('' = "Get a quote").
 * @param array  $query    Query args for the contact page (hunt, version).
 */
function bth_quote_link( $location, $class = 'btn btn--gold', $label = '', $query = array() ) {
	$url = bth_contact_page_url();
	if ( $query ) {
		$url = add_query_arg( array_map( 'rawurlencode', array_filter( $query ) ), $url );
	}
	printf(
		'<a class="%1$s" href="%2$s" data-bth-quote data-bth-location="%3$s">%4$s</a>',
		esc_attr( $class ),
		esc_url( $url ),
		esc_attr( $location ),
		esc_html( '' !== $label ? $label : __( 'Get a quote', 'bth' ) )
	);
}

/**
 * Prints a WhatsApp link.
 *
 * @param string $location Where it is (click_location of the event).
 * @param string $class    CSS classes.
 * @param string $label    Text ('' = "Chat on WhatsApp").
 * @param string $message  Pre-filled message.
 */
function bth_whatsapp_link( $location, $class = 'btn btn--green', $label = '', $message = '' ) {
	printf(
		'<a class="%1$s" href="%2$s" target="_blank" rel="noopener" data-bth-location="%3$s">%4$s</a>',
		esc_attr( $class ),
		esc_attr( bth_whatsapp_url( $message ) ), // esc_attr: esc_url() would drop the encoded line breaks.
		esc_attr( $location ),
		esc_html( '' !== $label ? $label : __( 'Chat on WhatsApp', 'bth' ) )
	);
}

/**
 * Name of a page template ("Activity page"), or the file.
 *
 * @param string $file Template file.
 * @return string
 */
function bth_template_label( $file ) {
	$labels = array(
		BTH_CATEGORY_TEMPLATE   => __( 'Category page', 'bth' ),
		BTH_ACTIVITY_TEMPLATE   => __( 'Activity page', 'bth' ),
		BTH_ABOUT_TEMPLATE      => __( 'About page', 'bth' ),
		BTH_CONTACT_TEMPLATE    => __( 'Contact page', 'bth' ),
		BTH_HUNTS_TEMPLATE      => __( 'All hunts', 'bth' ),
		BTH_KEYWORD_TEMPLATE    => __( 'Keyword page', 'bth' ),
		BTH_HUB_TEMPLATE        => __( 'Hub page', 'bth' ),
		BTH_REASONS_TEMPLATE    => __( 'Reasons page', 'bth' ),
		BTH_STEPS_TEMPLATE      => __( 'Steps page', 'bth' ),
		BTH_COMPARISON_TEMPLATE => __( 'Comparison page', 'bth' ),
	);
	return $labels[ $file ] ?? (string) $file;
}

/**
 * The page a link points to (a URL of this site), or null.
 *
 * @param string $url URL.
 * @return WP_Post|null
 */
function bth_link_page( $url ) {
	$url = (string) $url;
	if ( '' === $url || ( 0 !== strpos( $url, '/' ) && false === strpos( $url, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ) {
		return null;
	}
	$url  = 0 === strpos( $url, '/' ) ? home_url( $url ) : $url;
	$id   = url_to_postid( $url );
	$blog = (int) get_option( 'page_for_posts' );
	if ( ! $id && $blog && untrailingslashit( strtok( $url, '?#' ) ) === untrailingslashit( (string) get_permalink( $blog ) ) ) {
		$id = $blog; // url_to_postid() does not know the Posts page.
	}
	$post = $id ? get_post( $id ) : null;
	return $post && 'page' === $post->post_type ? $post : null;
}

/**
 * Hero lead of a standard page: its excerpt, else the first clean
 * paragraph that is a real sentence (8+ words, found by the cleaner),
 * taken out of the page text so it is never shown twice; a long one (45+
 * words) gives its first whole sentences (about 40 words) to the hero.
 *
 * @param int    $post_id Post ID (the content must be cleaned already).
 * @param string $field   Typed lead ('' = none).
 * @param string $content Cleaned content HTML.
 * @return array{0:string,1:string} [lead, content without that text].
 */
function bth_hero_lead( $post_id, $field, $content ) {
	$field = trim( (string) $field );
	if ( '' !== $field ) {
		return array( $field, $content );
	}
	$first = bth_content_result( $post_id )['first'];
	if ( ! $first ) {
		return array( '', $content );
	}
	$lead = $first['text'];
	if ( count( preg_split( '/\s+/u', $lead ) ) > 45 ) {
		$lead = '';
		foreach ( preg_split( '/(?<=[.!?])\s+/u', $first['text'] ) as $sentence ) {
			$next = trim( $lead . ' ' . $sentence );
			if ( '' !== $lead && count( preg_split( '/\s+/u', $next ) ) > 40 ) {
				break;
			}
			$lead = $next;
		}
		if ( count( preg_split( '/\s+/u', $lead ) ) > 40 ) {
			// One very long sentence: the hero shows its start, the text stays.
			return array( implode( ' ', array_slice( preg_split( '/\s+/u', $lead ), 0, 30 ) ) . '…', $content );
		}
	}
	return array( $lead, bth_html_drop_lead( $content, $first['text'], $lead ) );
}

/**
 * Takes a hero lead out of the page text: finds the paragraph whose text is
 * $text and removes it, or only its first sentences when the lead is
 * shorter (links and bold words of the rest are kept).
 *
 * @param string $html Content HTML.
 * @param string $text Normalised text of the paragraph.
 * @param string $lead Lead shown in the hero (the whole text or its start).
 * @return string
 */
function bth_html_drop_lead( $html, $text, $lead ) {
	if ( ! class_exists( 'DOMDocument' ) || '' === trim( (string) $html ) ) {
		return $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="bth-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="bth-root"]' )->item( 0 );
	if ( ! $root ) {
		return $html;
	}
	$para = null;
	foreach ( $xp->query( './/p', $root ) as $p ) {
		if ( bth_norm_text( $p->textContent ) === $text ) {
			$para = $p;
			break;
		}
	}
	if ( ! $para ) {
		return $html;
	}
	if ( bth_norm_text( $lead ) === $text ) {
		$para->parentNode->removeChild( $para );
	} else {
		// Remove as many characters (spaces not counted) as the lead has.
		$left = mb_strlen( preg_replace( '/\s+/u', '', bth_norm_text( $lead ) ) );
		foreach ( iterator_to_array( $xp->query( './/text()', $para ) ) as $node ) {
			if ( $left <= 0 ) {
				break;
			}
			$chars = preg_split( '//u', $node->nodeValue, -1, PREG_SPLIT_NO_EMPTY );
			$count = count( $chars );
			$i     = 0;
			while ( $i < $count && $left > 0 ) {
				if ( ! preg_match( '/^[\s\x{00A0}]$/u', $chars[ $i ] ) ) {
					--$left;
				}
				++$i;
			}
			$node->nodeValue = preg_replace( '/^[\s\x{00A0}]+/u', '', implode( '', array_slice( $chars, $i ) ) );
		}
		foreach ( iterator_to_array( $xp->query( './/*[not(self::img) and not(self::br)]', $para ) ) as $el ) {
			if ( $el->parentNode && '' === trim( $el->textContent ) && ! $xp->query( './/img', $el )->length ) {
				$el->parentNode->removeChild( $el );
			}
		}
		if ( '' === trim( $para->textContent ) && ! $xp->query( './/img', $para )->length ) {
			$para->parentNode->removeChild( $para );
		}
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * Before a tool saves a page with wp_update_post(): a page template that no
 * longer exists (an old Elementor template) makes WordPress refuse the save
 * ("Invalid page template"). Such a template is set to "default"; the old
 * value is returned so the tool can put it back on Undo. '' when nothing
 * was changed.
 *
 * @param int $post_id Post ID.
 * @return string The old template, or ''.
 */
function bth_reset_bad_page_template( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$template = (string) get_post_meta( $post->ID, '_wp_page_template', true );
	if ( '' === $template || 'default' === $template ) {
		return '';
	}
	$templates = wp_get_theme()->get_page_templates( $post, $post->post_type );
	if ( isset( $templates[ $template ] ) ) {
		return '';
	}
	update_post_meta( $post->ID, '_wp_page_template', 'default' );
	clean_post_cache( $post->ID );
	return $template;
}

/**
 * The site's name for the footer: the Site Title, or "Bangkok Treasure
 * Hunts" when the title looks like a server name (a fresh Cloudways copy
 * is called "wordpress-123456-…cloudwaysapps.com").
 *
 * @return string
 */
function bth_site_name() {
	$name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
	if ( '' === $name || preg_match( '/cloudwaysapps|wordpress-/i', $name ) ) {
		return 'Bangkok Treasure Hunts';
	}
	return $name;
}

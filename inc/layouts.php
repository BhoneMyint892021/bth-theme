<?php
/**
 * Layouts of the company pages (Part 6): About, Why choose us ("Reasons
 * page"), How it works ("Steps page"), Hunt vs. Escape Room ("Comparison
 * page").
 *
 * The rule: every word of the page's own text is kept (SEO, paid
 * content); the text is only re-arranged. bth_layout_blocks() turns the
 * saved page text (Elementor's saved copy or the converted text) into a
 * flat list of blocks — headings, paragraphs, lists, images, tables,
 * buttons — and bth_layout_sections() groups them under their headings.
 * Each bth_*_layout() returns the parts its template prints, plus what it
 * leaves out on purpose ("removed": a heading equal to the page title,
 * "Contact us" buttons the CTA band replaces…). Tools → BTH import →
 * "Page layouts" compares the words of the page text with the words the
 * layout shows (bth_layout_check()).
 *
 * Rank Math meta and the page itself are never changed: this is display
 * only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page text as saved (shortcodes run, paragraphs added), without
 * scripts and styles.
 *
 * @param WP_Post $post Page.
 * @return string HTML.
 */
function bth_layout_source( $post ) {
	$html = do_shortcode( shortcode_unautop( wpautop( (string) $post->post_content ) ) );
	return (string) preg_replace( '#<(script|style|noscript)\b.*?</\1>#is', '', $html );
}

/**
 * Inline HTML of a node's children: text, links, bold / italic, line
 * breaks; every other tag is unwrapped, attributes are dropped (links keep
 * their address).
 *
 * @param DOMNode $node Node.
 * @return string
 */
function bth_layout_inline( $node ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		$out .= bth_layout_inline_node( $child );
	}
	return $out;
}

/**
 * Inline HTML of one node (see bth_layout_inline()).
 *
 * @param DOMNode $node Node.
 * @return string
 */
function bth_layout_inline_node( $node ) {
	if ( $node instanceof DOMText ) {
		return esc_html( $node->textContent );
	}
	if ( ! $node instanceof DOMElement ) {
		return '';
	}
	$tag = strtolower( $node->nodeName );
	if ( 'br' === $tag ) {
		return '<br>';
	}
	if ( in_array( $tag, array( 'strong', 'b', 'em', 'i', 'u', 'sup', 'sub', 'mark', 'code' ), true ) ) {
		return '<' . $tag . '>' . bth_layout_inline( $node ) . '</' . $tag . '>';
	}
	if ( 'a' === $tag && '' !== trim( (string) $node->getAttribute( 'href' ) ) ) {
		return '<a href="' . esc_url( $node->getAttribute( 'href' ) ) . '">' . bth_layout_inline( $node ) . '</a>';
	}
	return in_array( $tag, array( 'script', 'style', 'svg', 'img' ), true ) ? '' : bth_layout_inline( $node );
}

/**
 * The page text as a flat list of blocks, in page order:
 * h (level, text, html), p (html), list (ordered, items: html), img (src,
 * alt, width, height, id), table (html), button (text, url).
 *
 * @param string $html HTML.
 * @return array<int,array>
 */
function bth_layout_blocks( $html ) {
	$blocks = array();
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return $blocks;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="bth-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$root = ( new DOMXPath( $dom ) )->query( '//div[@id="bth-root"]' )->item( 0 );
	if ( ! $root ) {
		return $blocks;
	}
	$inline = '';
	$flush  = static function () use ( &$inline, &$blocks ) {
		if ( preg_match( '#^\s*<a href="([^"]*)">([^<]{2,40})</a>\s*$#', $inline, $m ) && preg_match( '/^(?:contact(?:\s+us)?|get\s+a\s+quote|book(?:\s+now)?|enquire(?:\s+now)?|inquire(?:\s+now)?|send\s+(?:us\s+)?a\s+message)$/i', trim( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) ) ) ) {
			$blocks[] = array(
				'type' => 'button',
				'text' => trim( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) ),
				'url'  => html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ),
			);
			$inline   = '';
			return;
		}
		if ( ! bth_layout_is_empty( $inline ) ) {
			$html     = preg_replace( '/(?:<br>\s*){2,}/', '<br>', $inline ); // Runs of line breaks: one.
			$blocks[] = array(
				'type' => 'p',
				'html' => trim( preg_replace( '/^(?:\s|&nbsp;|&#160;|\x{00A0}|<br>)+|(?:\s|&nbsp;|&#160;|\x{00A0}|<br>)+$/u', '', $html ) ),
			);
		}
		$inline = '';
	};
	$has_block = static function ( $node ) {
		foreach ( array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'img', 'table', 'div', 'figure' ) as $tag ) {
			if ( $node->getElementsByTagName( $tag )->length ) {
				return true;
			}
		}
		foreach ( $node->getElementsByTagName( 'a' ) as $link ) {
			if ( preg_match( '/\b(?:elementor-button|wp-block-button__link)\b/', (string) $link->getAttribute( 'class' ) ) ) {
				return true; // A button: its own block.
			}
		}
		return false;
	};
	$walk = static function ( $node ) use ( &$walk, &$inline, &$blocks, $flush, $has_block ) {
		foreach ( $node->childNodes as $child ) {
			if ( $child instanceof DOMText ) {
				$inline .= '' !== trim( $child->textContent ) ? esc_html( $child->textContent ) : ( '' !== $inline ? ' ' : '' );
				continue;
			}
			if ( ! $child instanceof DOMElement ) {
				continue;
			}
			$tag   = strtolower( $child->nodeName );
			$class = ' ' . $child->getAttribute( 'class' ) . ' ';
			if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
				$flush();
				$text = bth_norm_text( $child->textContent );
				if ( ! bth_layout_is_empty( $text ) ) {
					$blocks[] = array(
						'type'  => 'h',
						'level' => (int) $m[1],
						'text'  => $text,
						'html'  => trim( bth_layout_inline( $child ) ),
					);
				}
			} elseif ( 'p' === $tag || 'figcaption' === $tag || 'blockquote' === $tag ) {
				if ( $has_block( $child ) ) {
					$flush();
					$walk( $child );
					$flush();
					continue;
				}
				$flush();
				$inline = bth_layout_inline( $child );
				$flush();
			} elseif ( 'ul' === $tag || 'ol' === $tag ) {
				$flush();
				$items = array();
				foreach ( $child->childNodes as $li ) {
					if ( $li instanceof DOMElement && 'li' === strtolower( $li->nodeName ) && ! bth_layout_is_empty( $li->textContent ) ) {
						$items[] = trim( bth_layout_inline( $li ) );
					}
				}
				if ( $items ) {
					$blocks[] = array(
						'type'    => 'list',
						'ordered' => 'ol' === $tag,
						'items'   => $items,
					);
				}
			} elseif ( 'img' === $tag ) {
				$flush();
				$src = (string) ( $child->getAttribute( 'src' ) ?: $child->getAttribute( 'data-src' ) );
				if ( '' !== $src && 0 !== strpos( $src, 'data:' ) ) {
					$blocks[] = array(
						'type'   => 'img',
						'src'    => $src,
						'alt'    => trim( (string) $child->getAttribute( 'alt' ) ),
						'width'  => (int) $child->getAttribute( 'width' ),
						'height' => (int) $child->getAttribute( 'height' ),
						'id'     => preg_match( '/wp-image-(\d+)/', (string) $child->getAttribute( 'class' ), $m ) ? (int) $m[1] : 0,
					);
				}
			} elseif ( 'table' === $tag ) {
				$flush();
				$blocks[] = array(
					'type' => 'table',
					'html' => wp_kses_post( $child->ownerDocument->saveHTML( $child ) ),
				);
			} elseif ( 'a' === $tag && ( false !== strpos( $class, 'elementor-button' ) || false !== strpos( $class, 'wp-block-button__link' ) ) ) {
				$flush();
				$blocks[] = array(
					'type' => 'button',
					'text' => bth_norm_text( $child->textContent ),
					'url'  => (string) $child->getAttribute( 'href' ),
				);
			} elseif ( in_array( $tag, array( 'script', 'style', 'noscript', 'svg', 'iframe', 'form', 'input', 'button', 'select', 'textarea' ), true ) ) {
				continue;
			} elseif ( in_array( $tag, array( 'a', 'strong', 'b', 'em', 'i', 'span', 'small', 'u', 'sup', 'sub', 'mark', 'code', 'abbr', 'br' ), true ) && ! $has_block( $child ) ) {
				$inline .= bth_layout_inline_node( $child );
			} else {
				// A box (div, section, figure, a link around an image…): its own blocks.
				$flush();
				$walk( $child );
				$flush();
			}
		}
	};
	$walk( $root );
	$flush();
	return $blocks;
}

/**
 * Is an HTML text empty (only spaces, &nbsp;, line breaks, empty tags)?
 * Elementor leaves such paragraphs behind: they are never shown.
 *
 * @param string $html HTML.
 * @return bool
 */
function bth_layout_is_empty( $html ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	return '' === preg_replace( '/[\s\x{00A0}\x{200B}]+/u', '', $text );
}

/**
 * Words of an HTML text (lower case, numbers and symbols left out): the
 * unit of the "every word kept" check.
 *
 * @param string $html HTML or text.
 * @return string[]
 */
function bth_layout_tokens( $html ) {
	$text = preg_replace( '#<(?:br|/p|/h\d|/li|/td|/th|/tr|/div|/figcaption)\b[^>]*>#i', ' ', (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = str_replace( array( '’', '‘' ), "'", function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text ) );
	preg_match_all( "/[\\p{L}\\p{N}]+(?:'[\\p{L}]+)*/u", $text, $m );
	return array_values(
		array_filter(
			$m[0],
			static function ( $word ) {
				return ! ctype_digit( $word );
			}
		)
	);
}

/**
 * The HTML of one block (images lazy, with their size).
 *
 * @param array $block Block.
 * @return string
 */
function bth_layout_block_html( $block ) {
	switch ( $block['type'] ) {
		case 'h':
			$level = max( 2, min( 4, (int) $block['level'] ) );
			return '<h' . $level . '>' . $block['html'] . '</h' . $level . '>';
		case 'p':
			return '<p>' . $block['html'] . '</p>';
		case 'list':
			$tag = $block['ordered'] ? 'ol' : 'ul';
			return '<' . $tag . '><li>' . implode( '</li><li>', $block['items'] ) . '</li></' . $tag . '>';
		case 'img':
			return '<figure class="layout-photo">' . bth_layout_img( $block, '(min-width: 800px) 760px, 92vw' ) . '</figure>';
		case 'table':
			return '<div class="table-wrap">' . $block['html'] . '</div>';
	}
	return '';
}

/**
 * An image of the page text or a box field: an attachment (ID, or found
 * from its address) with its sizes, else the address with the width and
 * height it had. Lazy unless $eager.
 *
 * @param array|int|string $image Block (src, alt, width, height, id), attachment ID or URL.
 * @param string           $sizes sizes attribute.
 * @param bool             $eager Above the fold.
 * @param string           $alt   Alt text (overrides the block's).
 * @return string
 */
function bth_layout_img( $image, $sizes, $eager = false, $alt = null ) {
	$block = is_array( $image ) ? $image : array(
		'src'    => is_numeric( $image ) ? '' : (string) $image,
		'id'     => is_numeric( $image ) ? (int) $image : 0,
		'alt'    => '',
		'width'  => 0,
		'height' => 0,
	);
	$id    = (int) $block['id'];
	if ( ! $id && '' !== $block['src'] ) {
		$id = (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $block['src'] ) );
	}
	if ( null === $alt ) {
		$alt = trim( (string) $block['alt'] );
		if ( '' === $alt && $id ) {
			// The old page HTML has no alt: use the photo's alt text from the Media Library.
			$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		}
	}
	$attrs = array(
		'alt'      => $alt,
		'sizes'    => $sizes,
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
	);
	if ( $eager ) {
		$attrs['fetchpriority'] = 'high';
	}
	if ( $id && wp_attachment_is_image( $id ) ) {
		return wp_get_attachment_image( $id, 'large', false, $attrs );
	}
	if ( '' === $block['src'] ) {
		return '';
	}
	$w = (int) $block['width'];
	$h = (int) $block['height'];
	return sprintf(
		'<img src="%1$s" alt="%2$s"%3$s loading="%4$s" decoding="async">',
		esc_url( $block['src'] ),
		esc_attr( $alt ),
		$w && $h ? sprintf( ' width="%d" height="%d"', $w, $h ) : '',
		$eager ? 'eager' : 'lazy'
	);
}

/**
 * Blocks grouped under their headings (the top heading level of the
 * page): [heading block|null, blocks].
 *
 * @param array $blocks Blocks.
 * @return array<int,array{heading:?array,blocks:array}>
 */
function bth_layout_sections( $blocks ) {
	$levels = array();
	foreach ( $blocks as $block ) {
		if ( 'h' === $block['type'] ) {
			$levels[] = $block['level'];
		}
	}
	$top      = $levels ? min( $levels ) : 2;
	$sections = array(
		array(
			'heading' => null,
			'blocks'  => array(),
		),
	);
	foreach ( $blocks as $block ) {
		if ( 'h' === $block['type'] && $block['level'] === $top ) {
			$sections[] = array(
				'heading' => $block,
				'blocks'  => array(),
			);
			continue;
		}
		$sections[ count( $sections ) - 1 ]['blocks'][] = $block;
	}
	if ( ! $sections[0]['blocks'] ) {
		array_shift( $sections );
	}
	return $sections;
}

/**
 * A section as HTML (its heading, then its blocks; buttons left out).
 *
 * @param array $section Section.
 * @param int   $level   Heading level.
 * @return string
 */
function bth_layout_section_html( $section, $level = 2 ) {
	$html = $section['heading'] ? '<h' . $level . '>' . $section['heading']['html'] . '</h' . $level . '>' : '';
	foreach ( $section['blocks'] as $block ) {
		$html .= bth_layout_block_html( $block );
	}
	return $html;
}

/**
 * "✔ Easy to organize✔ Fully customized": a paragraph of ticks becomes a
 * list (same words).
 *
 * @param array $blocks Blocks.
 * @return array
 */
function bth_layout_ticks( $blocks ) {
	foreach ( $blocks as $i => $block ) {
		if ( 'p' === $block['type'] && substr_count( $block['html'], '✔' ) >= 2 ) {
			$items = array_values( array_filter( array_map( 'trim', explode( '✔', preg_replace( '#<br\s*/?>#i', '', $block['html'] ) ) ), 'strlen' ) );
			$blocks[ $i ] = array(
				'type'    => 'list',
				'ordered' => false,
				'items'   => $items,
				'ticks'   => true,
			);
		}
	}
	return $blocks;
}

/**
 * Buttons of a list of blocks (left out of the layouts: the CTA band does
 * their job): their texts, for the "removed" report.
 *
 * @param array $blocks   Blocks.
 * @param array $removed  Report (by reference).
 * @return array Blocks without buttons.
 */
function bth_layout_drop_buttons( $blocks, &$removed ) {
	$out = array();
	foreach ( $blocks as $block ) {
		if ( 'button' === $block['type'] ) {
			/* translators: %s: button text. */
			$removed[] = sprintf( __( 'Button "%s" (the CTA band does its job)', 'bth' ), $block['text'] );
			continue;
		}
		$out[] = $block;
	}
	return $out;
}

/**
 * Common start of the Reasons, Steps and Comparison layouts: blocks
 * without buttons, ticks as lists, sections; the intro (text before the
 * first section heading, and a first section that opens the page) and the
 * lead (its first paragraph, shown in the hero).
 *
 * @param WP_Post $post Page.
 * @return array{sections:array,intro:array,lead:string,removed:string[]}
 */
function bth_layout_base( $post ) {
	$removed  = array();
	$blocks   = bth_layout_ticks( bth_layout_drop_buttons( bth_layout_blocks( bth_layout_source( $post ) ), $removed ) );
	$sections = bth_layout_sections( $blocks );
	$intro    = array();
	// The text before the first heading, and the page's own title heading
	// ("Why Choose Bangkok Treasure Hunts") with its paragraphs.
	while ( $sections && ( ! $sections[0]['heading'] || ! $intro ) && ! bth_layout_is_item( $sections[0]['heading'] ) ) {
		$intro[] = array_shift( $sections );
		if ( $intro[ count( $intro ) - 1 ]['heading'] ) {
			break;
		}
	}
	$lead = '';
	foreach ( $intro as $n => $section ) {
		foreach ( $section['blocks'] as $i => $block ) {
			if ( 'p' === $block['type'] ) {
				$lead = $block['html'];
				array_splice( $intro[ $n ]['blocks'], $i, 1 );
				break 2;
			}
		}
	}
	return array(
		'sections' => $sections,
		'intro'    => $intro,
		'lead'     => $lead,
		'removed'  => $removed,
	);
}

/**
 * Is a heading a numbered item ("1. Fully Customized Experiences", "Step
 * 2: Customized Experience Design")? Returns [number, label, title].
 *
 * @param array|null $heading Heading block.
 * @return array{0:int,1:string,2:string}|null
 */
function bth_layout_is_item( $heading ) {
	if ( ! $heading ) {
		return null;
	}
	if ( preg_match( '/^\s*(step)\s*(\d{1,2})\s*[:.\-–—)]?\s*(.+)$/iu', $heading['text'], $m ) ) {
		return array( (int) $m[2], $m[1] . ' ' . $m[2], trim( $m[3] ) );
	}
	if ( preg_match( '/^\s*(\d{1,2})\s*[.):\-–—]\s*(.+)$/u', $heading['text'], $m ) ) {
		return array( (int) $m[1], '', trim( $m[2] ) );
	}
	return null;
}

/**
 * Splits a section's blocks into its text and its images.
 *
 * @param array $blocks Blocks.
 * @return array{0:array,1:array} [text blocks, image blocks]
 */
function bth_layout_split_images( $blocks ) {
	$text   = array();
	$images = array();
	foreach ( $blocks as $block ) {
		if ( 'img' === $block['type'] ) {
			$images[] = $block;
		} else {
			$text[] = $block;
		}
	}
	return array( $text, $images );
}

/**
 * Reasons page (Why choose us): the numbered headings as cards (number,
 * title, text), their photos as a row, the other sections as text above /
 * below.
 *
 * @param WP_Post $post Page.
 * @return array
 */
function bth_reasons_layout( $post ) {
	$base    = bth_layout_base( $post );
	$reasons = array();
	$outro   = array();
	$photos  = array();
	foreach ( $base['sections'] as $section ) {
		$item = bth_layout_is_item( $section['heading'] );
		if ( $item && ! $outro ) {
			list( $text, $images ) = bth_layout_split_images( $section['blocks'] );
			$reasons[]             = array(
				'n'      => $item[0],
				'title'  => $item[2],
				'blocks' => $text,
			);
			$photos                = array_merge( $photos, $images );
		} elseif ( $reasons ) {
			$outro[] = $section;
		} else {
			$base['intro'][] = $section;
		}
	}
	return $base + array(
		'reasons' => $reasons,
		'outro'   => $outro,
		'photos'  => $photos,
	);
}

/**
 * Steps page (How it works): "Step 1: …" headings (or numbered headings,
 * or an ordered list) as steps; questions as FAQ, other sections as text.
 *
 * @param WP_Post $post Page.
 * @return array
 */
function bth_steps_layout( $post ) {
	$base   = bth_layout_base( $post );
	$steps  = array();
	$extra  = array();
	$faq    = array();
	$photos = array();
	foreach ( $base['sections'] as $section ) {
		$item = bth_layout_is_item( $section['heading'] );
		if ( $item ) {
			list( $text, $images ) = bth_layout_split_images( $section['blocks'] );
			$steps[]               = array(
				'n'      => $item[0],
				'label'  => $item[1],
				'title'  => $item[2],
				'blocks' => $text,
			);
			$photos                = array_merge( $photos, $images );
		} elseif ( $section['heading'] && '?' === substr( $section['heading']['text'], -1 ) && ! array_filter( $section['blocks'], static function ( $b ) { return 'img' === $b['type']; } ) ) {
			$faq[] = array( $section['heading']['text'], trim( wp_strip_all_tags( implode( "\n\n", array_map( 'bth_layout_block_html', $section['blocks'] ) ) ) ) );
		} else {
			$extra[] = $section;
		}
	}
	// No step headings: an ordered list of the text is the steps.
	if ( ! $steps ) {
		foreach ( array_merge( $base['intro'], $extra ) as $s => $section ) {
			foreach ( $section['blocks'] as $i => $block ) {
				if ( 'list' === $block['type'] && $block['ordered'] && count( $block['items'] ) >= 3 ) {
					foreach ( $block['items'] as $n => $item ) {
						$steps[] = array(
							'n'      => $n + 1,
							'label'  => '',
							'title'  => wp_strip_all_tags( $item ),
							'blocks' => array(),
						);
					}
					$block['items'] = array();
					break 2;
				}
			}
		}
	}
	$long = false;
	foreach ( $steps as $step ) {
		$long = $long || count( bth_layout_tokens( implode( ' ', array_map( 'bth_layout_block_html', $step['blocks'] ) ) ) ) > 35;
	}
	return $base + array(
		'steps'  => $steps,
		'long'   => $long, // Too long for a row of 4-5: a 2-column timeline.
		'extra'  => $extra,
		'faq'    => $faq,
		'photos' => $photos,
	);
}

/**
 * Comparison page (Hunt vs. Escape Room): the comparison table (from the
 * "Key differences" rows "Treasure Hunt: … / Escape Room: …", else the
 * design's rows), "What is a treasure hunt / an escape room" side by side,
 * "When to choose" / the verdict's two choices as two boxes, the rest as
 * text in page order.
 *
 * @param WP_Post $post Page.
 * @return array
 */
function bth_comparison_layout( $post ) {
	$base    = bth_layout_base( $post );
	$columns = array(
		'hunt'   => null,
		'escape' => null,
	);
	$boxes   = array(
		'hunt'   => array(),
		'escape' => array(),
	);
	$rows    = array();
	$diff    = null;
	$before  = array(); // Text sections before the boxes.
	$after   = array(); // Text sections after the boxes (verdict, booking text).
	$hunt_re = '/^\s*(?:<[^>]+>)*\s*(?:the\s+)?treasure\s+hunts?\s*(?:<\/[^>]+>)*\s*:\s*/iu';
	$esc_re  = '/^\s*(?:<[^>]+>)*\s*(?:an?\s+)?escape\s+rooms?\s*(?:<\/[^>]+>)*\s*:\s*/iu';
	foreach ( $base['sections'] as $section ) {
		$title = $section['heading'] ? $section['heading']['text'] : '';
		if ( preg_match( '/what\s+is\s+an?\s+treasure\s+hunt/i', $title ) ) {
			$columns['hunt'] = $section;
		} elseif ( preg_match( '/what\s+is\s+an?\s+escape\s+room/i', $title ) ) {
			$columns['escape'] = $section;
		} elseif ( preg_match( '/differences?/i', $title ) ) {
			// Rows: an h3 followed by its "Treasure Hunt: …" / "Escape Room: …" items.
			$rest = array();
			$row  = null;
			foreach ( $section['blocks'] as $block ) {
				if ( 'h' === $block['type'] ) {
					if ( $row ) {
						$rows[] = $row;
					}
					$row    = array(
						'k'     => trim( preg_replace( '/^\s*\d{1,2}\s*[.):\-–]\s*/u', '', $block['text'] ) ),
						'a'     => '',
						'b'     => '',
						'notes' => array(),
					);
					$rest[] = $block;
					continue;
				}
				if ( $row && 'list' === $block['type'] ) {
					$others = array();
					foreach ( $block['items'] as $li ) {
						if ( '' === $row['a'] && preg_match( $hunt_re, $li ) ) {
							$row['a'] = preg_replace( $hunt_re, '', $li );
						} elseif ( '' === $row['b'] && preg_match( $esc_re, $li ) ) {
							$row['b'] = preg_replace( $esc_re, '', $li );
						} else {
							$others[] = $li;
						}
					}
					if ( $others ) {
						$block['items'] = $others;
						$rest[]         = $block;
					}
					continue;
				}
				$rest[] = $block;
			}
			if ( $row ) {
				$rows[] = $row;
			}
			$diff = array(
				'heading' => $section['heading'],
				'blocks'  => $rest,
			);
		} elseif ( preg_match( '/when\s+to\s+choose\s+an?\s+treasure/i', $title ) ) {
			$boxes['hunt'][] = $section;
		} elseif ( preg_match( '/when\s+to\s+choose\s+an?\s+escape/i', $title ) ) {
			$boxes['escape'][] = $section;
		} elseif ( preg_match( '/verdict/i', $title ) ) {
			// Its two choices go to the boxes ("Choose a treasure hunt if …").
			foreach ( $section['blocks'] as $i => $block ) {
				if ( 'list' !== $block['type'] ) {
					continue;
				}
				$keep = array();
				foreach ( $block['items'] as $li ) {
					$text = wp_strip_all_tags( $li );
					if ( preg_match( '/escape\s+room/i', $text ) && ! preg_match( '/treasure\s+hunt/i', $text ) ) {
						$boxes['escape'][] = array( 'heading' => null, 'blocks' => array( array( 'type' => 'p', 'html' => $li ) ) );
					} elseif ( preg_match( '/treasure\s+hunt/i', $text ) && ! preg_match( '/escape\s+room/i', $text ) ) {
						$boxes['hunt'][] = array( 'heading' => null, 'blocks' => array( array( 'type' => 'p', 'html' => $li ) ) );
					} else {
						$keep[] = $li;
					}
				}
				$section['blocks'][ $i ]['items'] = $keep;
			}
			$section['blocks'] = array_values(
				array_filter(
					$section['blocks'],
					static function ( $block ) {
						return 'list' !== $block['type'] || $block['items'];
					}
				)
			);
			$after[] = $section;
		} elseif ( $boxes['hunt'] || $boxes['escape'] || preg_match( '/^book\b/i', $title ) ) {
			$after[] = $section;
		} else {
			$before[] = $section;
		}
	}
	$rows = array_values(
		array_filter(
			$rows,
			static function ( $row ) {
				return '' !== $row['a'] && '' !== $row['b'];
			}
		)
	);
	// Photos never inside a column (one column would be much taller): a shared row below.
	$col_photos = array();
	foreach ( $columns as $key => $column ) {
		if ( $column ) {
			list( $text, $images )      = bth_layout_split_images( $column['blocks'] );
			$columns[ $key ]['blocks'] = $text;
			$col_photos                = array_merge( $col_photos, $images );
		}
	}
	if ( $rows ) {
		$base['removed'][] = __( 'The "Treasure Hunt:" / "Escape Room:" labels of the comparison rows (the table shows them once, as column titles)', 'bth' );
	}
	return $base + array(
		'rows'         => $rows,
		'default_rows' => ! $rows,
		'columns'      => $columns,
		'col_photos'   => $col_photos,
		'diff'         => $diff,
		'before'       => $before,
		'boxes'        => $boxes,
		'after'        => $after,
	);
}

/**
 * The comparison rows of the design (About.dc.html), when the page text
 * has none.
 *
 * @return array<int,array{k:string,a:string,b:string}>
 */
function bth_comparison_default_rows() {
	return array(
		array( 'k' => __( 'Where', 'bth' ), 'a' => __( 'Outdoors, across real Bangkok streets', 'bth' ), 'b' => __( 'Indoors, in one room', 'bth' ) ),
		array( 'k' => __( 'Group size', 'bth' ), 'a' => __( '10 to 200+ people', 'bth' ), 'b' => __( 'Small teams, about 15–20 people', 'bth' ) ),
		array( 'k' => __( 'Length', 'bth' ), 'a' => __( '1 hour to a full day', 'bth' ), 'b' => __( 'About 1 hour', 'bth' ) ),
		array( 'k' => __( 'Best for', 'bth' ), 'a' => __( 'Exploring the city and team bonding', 'bth' ), 'b' => __( 'Puzzle lovers and short sessions', 'bth' ) ),
	);
}

/**
 * Words a layout shows from the page text: every text part of its
 * structure (not image addresses / alt texts, not the theme's own texts).
 *
 * @param mixed $part Layout (or a part of it).
 * @return string HTML.
 */
function bth_layout_shown_text( $part ) {
	if ( is_string( $part ) ) {
		return $part . ' ';
	}
	if ( ! is_array( $part ) ) {
		return '';
	}
	if ( isset( $part['type'] ) && 'img' === $part['type'] ) {
		return '';
	}
	if ( isset( $part['type'] ) && 'h' === $part['type'] ) {
		return $part['html'] . ' ';
	}
	$out = '';
	foreach ( $part as $key => $value ) {
		if ( in_array( $key, array( 'removed', 'src', 'alt', 'url', 'icon', 'photo', 'photos', 'checks', 'k_default', 'default_rows', 'id', 'n', 'level', 'type', 'ordered', 'width', 'height', 'sections', 'team', 'long', 'col_photos' ), true ) ) {
			continue;
		}
		$out .= bth_layout_shown_text( $value );
	}
	return $out;
}

/**
 * The word check of a page: words of the page text, words the layout
 * shows, and the words missing (each one as often as it is missing).
 *
 * @param WP_Post $post   Page.
 * @param array   $layout Layout.
 * @param string  $extra  Text the page shows elsewhere (the About team list).
 * @return array{before:int,after:int,missing:array<string,int>,removed:string[]}
 */
function bth_layout_check( $post, $layout, $extra = '' ) {
	$before  = bth_layout_tokens( bth_layout_source( $post ) );
	$after   = bth_layout_tokens( bth_layout_shown_text( $layout ) . ' ' . $extra );
	$have    = array_count_values( $after );
	$missing = array();
	foreach ( array_count_values( $before ) as $word => $count ) {
		$gap = $count - ( $have[ $word ] ?? 0 );
		if ( $gap > 0 ) {
			$missing[ $word ] = $gap;
		}
	}
	arsort( $missing );
	return array(
		'before'  => count( $before ),
		'after'   => count( $after ),
		'missing' => $missing,
		'removed' => (array) ( $layout['removed'] ?? array() ),
	);
}

/**
 * Prints text sections: in the narrow prose column (760px); a section with
 * one photo and text as "media + text" (photo one side, text the other;
 * stacked on phones); a section with more photos as its text, then a
 * gallery row; photos without text as a banner / gallery. Never an empty
 * section.
 *
 * @param array  $sections Sections.
 * @param string $class    Extra class of the <section>s.
 */
function bth_layout_prose( $sections, $class = '' ) {
	$text  = '';
	$flush = static function () use ( &$text, $class ) {
		if ( ! bth_layout_is_empty( $text ) ) {
			echo '<section class="container section ' . esc_attr( $class ) . '"><div class="prose prose--narrow">' . wp_kses_post( $text ) . '</div></section>';
		}
		$text = '';
	};
	foreach ( $sections as $section ) {
		list( $blocks, $photos ) = bth_layout_split_images( $section['blocks'] );
		$html                    = bth_layout_section_html(
			array(
				'heading' => $section['heading'],
				'blocks'  => $blocks,
			)
		);
		if ( ! $photos ) {
			$text .= $html;
			continue;
		}
		$flush();
		if ( bth_layout_is_empty( $html ) ) {
			bth_layout_photos( $photos );
		} elseif ( 1 === count( $photos ) ) {
			echo '<section class="container section ' . esc_attr( $class ) . '"><div class="media-text"><div class="media-text__text prose">' . wp_kses_post( $html ) . '</div><figure class="media-text__photo">' . bth_layout_img( $photos[0], '(min-width: 900px) 560px, 92vw' ) . '</figure></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
		} else {
			echo '<section class="container section ' . esc_attr( $class ) . '"><div class="prose prose--narrow">' . wp_kses_post( $html ) . '</div><div class="layout-media">' . bth_layout_photos_html( $photos ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
		}
	}
	$flush();
}

/**
 * Tidies the cleaned text of a keyword / hub / standard page (display
 * only, same words): empty leftovers out (&nbsp; paragraphs, runs of
 * line breaks, empty headings and boxes); a photo alone between texts =
 * a banner; 2–3 photos in a row = a gallery row.
 *
 * @param string $html Cleaned page text.
 * @return string
 */
function bth_layout_tidy_html( $html ) {
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return (string) $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="bth-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="bth-root"]' )->item( 0 );
	if ( ! $root ) {
		return (string) $html;
	}
	// Empty leftovers (never a box holding media).
	foreach ( iterator_to_array( $xp->query( './/p|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//div|.//span|.//li', $root ) ) as $el ) {
		if ( $el->parentNode && bth_layout_is_empty( $el->textContent ) && ! $xp->query( './/img|.//iframe|.//video|.//svg|.//input|.//button', $el )->length ) {
			$el->parentNode->removeChild( $el );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/br[following-sibling::node()[1][self::br]]', $root ) ) as $br ) {
		$br->parentNode->removeChild( $br );
	}
	// Photos with an empty alt in the old page HTML: use the photo's alt text
	// from the Media Library (found by the wp-image-ID class WordPress adds).
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( '' !== trim( $img->getAttribute( 'alt' ) ) || ! preg_match( '/\bwp-image-(\d+)\b/', $img->getAttribute( 'class' ), $m ) ) {
			continue;
		}
		$media_alt = trim( (string) get_post_meta( (int) $m[1], '_wp_attachment_image_alt', true ) );
		if ( '' !== $media_alt ) {
			$img->setAttribute( 'alt', $media_alt );
		}
	}
	// A top-level node that is only photo(s): its images.
	$images_of = static function ( $node ) use ( $xp ) {
		if ( ! $node instanceof DOMElement ) {
			return null;
		}
		$imgs = 'img' === strtolower( $node->nodeName ) ? array( $node ) : iterator_to_array( $xp->query( './/img', $node ) );
		if ( ! $imgs || ! bth_layout_is_empty( $node->textContent ) ) {
			return null;
		}
		return $imgs;
	};
	$runs = array();
	$run  = array();
	foreach ( iterator_to_array( $root->childNodes ) as $node ) {
		if ( $node instanceof DOMText && bth_layout_is_empty( $node->textContent ) ) {
			continue;
		}
		if ( null !== $images_of( $node ) ) {
			$run[] = $node;
			continue;
		}
		if ( $run ) {
			$runs[] = $run;
		}
		$run = array();
	}
	if ( $run ) {
		$runs[] = $run;
	}
	foreach ( $runs as $run ) {
		$imgs = array();
		foreach ( $run as $node ) {
			$imgs = array_merge( $imgs, $images_of( $node ) );
		}
		$box = $dom->createElement( 1 === count( $imgs ) ? 'figure' : 'div' );
		$box->setAttribute( 'class', 1 === count( $imgs ) ? 'layout-banner' : 'layout-gallery layout-gallery--' . ( 2 === count( $imgs ) ? 2 : 3 ) );
		foreach ( $imgs as $img ) {
			$img->removeAttribute( 'style' );
			$img->setAttribute( 'loading', $img->getAttribute( 'loading' ) ?: 'lazy' );
			if ( 1 === count( $imgs ) ) {
				$box->appendChild( $img );
			} else {
				$item = $dom->createElement( 'figure' );
				$item->setAttribute( 'class', 'layout-gallery__item' );
				$item->appendChild( $img );
				$box->appendChild( $item );
			}
		}
		$run[0]->parentNode->insertBefore( $box, $run[0] );
		foreach ( $run as $node ) {
			$node->parentNode->removeChild( $node );
		}
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * Photos of the page text, never one alone in half the width: 1 photo = a
 * banner (container width up to 1100px, 21:9); 2–3 = one row of equal
 * tiles; more = rows of 3.
 *
 * @param array $photos Image blocks.
 * @return string HTML.
 */
function bth_layout_photos_html( $photos ) {
	if ( ! $photos ) {
		return '';
	}
	if ( 1 === count( $photos ) ) {
		return '<figure class="layout-banner">' . bth_layout_img( $photos[0], '(min-width: 1140px) 1100px, 94vw' ) . '</figure>';
	}
	$html = '<div class="layout-gallery layout-gallery--' . ( 2 === count( $photos ) ? 2 : 3 ) . '">';
	foreach ( $photos as $photo ) {
		$html .= '<figure class="layout-gallery__item">' . bth_layout_img( $photo, '(min-width: 1140px) 540px, (min-width: 700px) 46vw, 92vw' ) . '</figure>';
	}
	return $html . '</div>';
}

/**
 * Prints the photos as their own section (banner or gallery row).
 *
 * @param array $photos Image blocks.
 */
function bth_layout_photos( $photos ) {
	if ( ! $photos ) {
		return;
	}
	echo '<section class="container section section--tight-top layout-media" aria-label="' . esc_attr__( 'Photos', 'bth' ) . '">' . bth_layout_photos_html( $photos ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped.
}

/**
 * Prints the hero of the company pages (green, breadcrumb, H1, lead).
 *
 * @param string $lead Lead (inline HTML of the page text).
 */
function bth_layout_hero( $lead ) {
	?>
	<section class="hero hero--page">
		<div class="container hero__inner hero__inner--stack">
			<?php bth_breadcrumbs( array( array( wp_strip_all_tags( get_the_title() ), '' ) ), 'breadcrumbs--light' ); ?>
			<h1 class="hero__title hero__title--page"><?php the_title(); ?></h1>
			<?php if ( '' !== trim( wp_strip_all_tags( $lead ) ) ) : ?>
				<p class="hero__lead hero__lead--wide"><?php echo wp_kses_post( $lead ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Prints the FAQ of a company page: its own questions (the box, the
 * page's question headings) and the shared ones; FAQPage schema unless
 * Rank Math prints one.
 *
 * @param int   $post_id Page ID.
 * @param array $items   Questions of the page text [q, a].
 */
function bth_layout_faq( $post_id, $items = array() ) {
	$faq = array_merge( $items, bth_faq_items( (string) get_post_meta( $post_id, '_bth_faq', true ), '' ) );
	if ( ! $faq ) {
		return;
	}
	echo '<section class="container section section--narrow">';
	bth_faq_section( $faq );
	if ( ! bth_rank_math_has_faq( $post_id ) ) {
		bth_faq_schema( $faq );
	}
	echo '</section>';
}

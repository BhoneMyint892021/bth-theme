<?php
/**
 * FAQ: the accordion of the category, activity and contact pages, and a
 * parser that reads questions and answers out of an old page text.
 *
 * The questions of a category or activity page are typed in its box
 * ("Questions": one question per block, first line = question, next lines
 * = answer, see bth_faq_items()). A question whose answer is still a
 * placeholder ("[Answer from Ben]") is left out on the site.
 *
 * bth_faq_parse() splits cleaned old HTML into intro + questions: a
 * question is an accordion / toggle title (with Elementor off: a link
 * without an address), or a heading that ends with "?" or starts with a
 * question word. Its answer is everything after it until the next one.
 *
 * No FAQ schema is printed: Rank Math handles SEO.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;


/**
 * Does this heading text read as a question?
 *
 * @param string $text Text.
 * @return bool
 */
function bth_faq_is_question( $text ) {
	$text = bth_norm_text( $text );
	if ( '' === $text || strlen( $text ) > 200 ) {
		return false;
	}
	return '?' === substr( $text, -1 )
		|| (bool) preg_match( '/^(?:what|when|where|who|whom|whose|why|how|can|could|do|does|did|is|are|was|were|will|would|should|shall|which|may|might|have|has|it[\'’]s possible)\b/i', $text );
}

/**
 * Splits cleaned FAQ HTML into intro + questions.
 *
 * @param string $html Cleaned HTML (inc/content-cleaner.php).
 * @return array{intro:string,outro:string,items:array<int,array{q:string,a:string}>}
 */
function bth_faq_parse( $html ) {
	$out = array(
		'intro' => '',
		'outro' => '',
		'items' => array(),
	);
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		$out['intro'] = (string) $html;
		return $out;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="bth-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="bth-root"]' )->item( 0 );
	if ( ! $root ) {
		$out['intro'] = (string) $html;
		return $out;
	}

	// 1. Question nodes, in page order.
	$questions = array();
	foreach ( $xp->query( './/a|.//h2|.//h3|.//h4|.//h5|.//h6|.//p|' . bth_xpath_classes( array( 'elementor-tab-title', 'elementor-toggle-title' ) ), $root ) as $el ) {
		$text = bth_norm_text( $el->textContent );
		if ( '' === $text || bth_word_count( $text ) < 2 ) {
			continue;
		}
		$class = ' ' . $el->getAttribute( 'class' ) . ' ';
		$title = false !== strpos( $class, ' elementor-tab-title ' ) || false !== strpos( $class, ' elementor-toggle-title ' );
		if ( 'a' === $el->nodeName ) {
			$href  = trim( (string) $el->getAttribute( 'href' ) );
			$title = ( '' === $href || '#' === $href ) && strlen( $text ) <= 200; // Accordion title, Elementor off.
			if ( $title && bth_dom_closest_class( $el, array( 'elementor-tab-title', 'elementor-toggle-title' ), $root ) ) {
				continue; // The title div is taken instead.
			}
		} elseif ( 'p' === $el->nodeName ) {
			$title = bth_dom_is_bold_only( $el ) && bth_faq_is_question( $text ); // "<p><strong>Question?</strong></p>".
		} elseif ( ! $title ) {
			$title = bth_faq_is_question( $text ); // Heading.
		}
		if ( $title ) {
			$questions[] = $el;
		}
	}
	$is_question = static function ( $node ) use ( $questions ) {
		foreach ( $questions as $q ) {
			if ( $q === $node || ( $node instanceof DOMElement && bth_dom_contains( $node, $q ) ) ) {
				return true;
			}
		}
		return false;
	};

	// Marker where the questions start: text before it is the intro (above
	// the groups), text after the questions is the outro (below them).
	$marker = $dom->createElement( 'bth-faq-marker' );
	if ( $questions ) {
		$start = bth_dom_heading_block( $questions[0], $root );
		$start->parentNode->insertBefore( $marker, $start );
	}

	// 2. Each question takes the siblings after it, until the next question.
	foreach ( $questions as $q ) {
		if ( ! bth_dom_attached( $q, $root ) ) {
			continue;
		}
		$block  = bth_dom_heading_block( $q, $root );
		$answer = '';
		$take   = array();
		for ( $n = $block->nextSibling; $n; $n = $n->nextSibling ) {
			// Stop at the next question, and at an image (Elementor off: the
			// text after the accordion starts with its image).
			if ( $is_question( $n ) || ( $n instanceof DOMElement && ( 'img' === $n->nodeName || bth_dom_has_media( $xp, $n ) ) ) ) {
				break;
			}
			$take[] = $n;
		}
		foreach ( $take as $n ) {
			if ( $n instanceof DOMText ) {
				$text    = bth_norm_text( $n->textContent );
				$answer .= '' !== $text ? '<p>' . esc_html( $text ) . '</p>' : '';
			} elseif ( $n instanceof DOMElement && bth_dom_has_class( $n, array( 'elementor-tab-content', 'elementor-toggle-content' ) ) ) {
				foreach ( $n->childNodes as $c ) {
					$answer .= $dom->saveHTML( $c );
				}
			} else {
				$answer .= $dom->saveHTML( $n );
			}
			$n->parentNode->removeChild( $n );
		}
		$question           = trim( bth_norm_text( $q->textContent ) );
		$out['items'][]     = array(
			'q'     => $question,
			'a'     => trim( $answer ),
		);
		$block->parentNode->removeChild( $block );
	}

	// 3. The rest is the intro (without a lone "FAQ" heading).
	foreach ( iterator_to_array( $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root ) ) as $h ) {
		if ( in_array( bth_text_key( $h->textContent ), array( 'faq', 'faqs', 'frequentlyaskedquestions' ), true ) ) {
			bth_dom_heading_block( $h, $root )->parentNode->removeChild( bth_dom_heading_block( $h, $root ) );
		}
	}
	if ( ! $marker->parentNode ) {
		bth_dom_remove_empty( $xp, $root );
		foreach ( $root->childNodes as $c ) {
			$out['intro'] .= $dom->saveHTML( $c );
		}
		$out['intro'] = trim( $out['intro'] );
		return $out;
	}
	// Split at the marker: one copy keeps what comes before it, the other
	// what comes after (the ancestors of the marker stay in both).
	foreach ( array( 'intro' => 'following', 'outro' => 'preceding' ) as $part => $axis ) {
		$copy = $root->cloneNode( true );
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		$body->appendChild( $copy );
		$mark = $xp->query( './/bth-faq-marker', $copy )->item( 0 );
		foreach ( iterator_to_array( $xp->query( $axis . '::node()', $mark ) ) as $n ) {
			if ( $n->parentNode && bth_dom_contains( $copy, $n ) ) {
				$n->parentNode->removeChild( $n );
			}
		}
		$mark->parentNode->removeChild( $mark );
		bth_dom_remove_empty( $xp, $copy );
		foreach ( $copy->childNodes as $c ) {
			$out[ $part ] .= $dom->saveHTML( $c );
		}
		$out[ $part ] = trim( $out[ $part ] );
		$body->removeChild( $copy );
	}
	return $out;
}

/**
 * Does $parent contain $node?
 *
 * @param DOMNode $parent Parent.
 * @param DOMNode $node   Node.
 * @return bool
 */
function bth_dom_contains( $parent, $node ) {
	for ( $n = $node->parentNode; $n; $n = $n->parentNode ) {
		if ( $n === $parent ) {
			return true;
		}
	}
	return false;
}

/**
 * Has the element one of the classes?
 *
 * @param DOMElement $el      Element.
 * @param string[]   $classes Classes.
 * @return bool
 */
function bth_dom_has_class( $el, $classes ) {
	return (bool) array_intersect( $classes, preg_split( '/\s+/', (string) $el->getAttribute( 'class' ) ) );
}

/**
 * Prints the "Questions" accordion (native <details>: works without JS).
 *
 * @param array<int,array{0:string,1:string}> $items   Question, answer (plain text).
 * @param string                               $heading Heading ('' = "Questions").
 * @param string                               $tag     Heading tag (h2 / h3).
 */
function bth_faq_section( $items, $heading = '', $tag = 'h2' ) {
	if ( ! $items ) {
		return;
	}
	$tag = in_array( $tag, array( 'h2', 'h3' ), true ) ? $tag : 'h2';
	echo '<div class="faq">';
	printf( '<%1$s class="section-title section-title--md">%2$s</%1$s>', $tag, esc_html( '' !== $heading ? $heading : __( 'Questions', 'bth' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed tag.
	echo '<div class="faq__list">';
	foreach ( $items as $item ) {
		printf(
			'<details class="faq__item"><summary class="faq__q">%1$s<span class="faq__sign" aria-hidden="true"></span></summary><div class="faq__a">%2$s</div></details>',
			esc_html( $item[0] ),
			wp_kses_post( wpautop( esc_html( $item[1] ) ) )
		);
	}
	echo '</div></div>';
}

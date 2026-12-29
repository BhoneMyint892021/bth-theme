<?php
/**
 * Tools > "BTH import" > "d) Elementor → clean content": turns the
 * Elementor layout of the old pages into clean HTML in the page itself, so
 * they keep their URL, text and Rank Math SEO in the new design.
 *
 * Pages: every published page with Elementor data (_elementor_data),
 * except the activity, category, about and contact pages, the homepage,
 * the Posts page and WooCommerce pages.
 *
 * Widgets: heading → h2–h6 (an h1 becomes h2: the page title is the only
 * H1); text editor → paragraphs, lists, tables (styles and classes
 * removed); image → <img> with its alt, attachment ID, size, width and
 * height; image box → image + h3 + text; icon list → list; accordion /
 * toggle → the page's questions (Keyword page FAQ); button → a link;
 * video → [bth_video] (click-to-play); testimonial, counter, icon box →
 * short text; image gallery → images; HTML → kept (cleaned); shortcode →
 * kept. Spacers and dividers are left out; forms, sliders, carousels,
 * posts lists, menus and maps are left out and listed. Global widgets and
 * templates are read from their library item.
 *
 * Preview per page: words before (all Elementor text) and after, headings,
 * images, questions; a page losing more than 5% of its words, or any
 * heading or image, is flagged. Apply saves the HTML as the page text and
 * sets the template (Keyword page; Hub page for /by-event/, /corporate/,
 * /locations/; All hunts and Hub pages keep theirs), after a backup of the
 * old text, template, Elementor meta and Rank Math values in the page
 * (_bth_pre_convert); _elementor_edit_mode is removed. Slug, title, date,
 * author and Rank Math meta are never changed (checked and reported).
 * "Undo last convert" puts the pages of the last Apply back.
 *
 * Admins only (the BTH import page), nonce-protected.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: the IDs of each Apply (the last one is undone first). */
define( 'BTH_CONVERT_RUNS', 'bth_convert_runs' );

/**
 * Rank Math meta that must never change.
 *
 * @return string[]
 */
function bth_convert_rank_math_keys() {
	return array( 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword', 'rank_math_robots', 'rank_math_canonical_url' );
}

/**
 * Widgets left out on purpose, and listed: type => label.
 *
 * @return array<string,string>
 */
function bth_convert_skipped_widgets() {
	return array(
		'form'                 => __( 'form', 'bth' ),
		'login'                => __( 'login form', 'bth' ),
		'slides'               => __( 'slider', 'bth' ),
		'image-carousel'       => __( 'image carousel', 'bth' ),
		'media-carousel'       => __( 'media carousel', 'bth' ),
		'testimonial-carousel' => __( 'testimonial carousel', 'bth' ),
		'reviews'              => __( 'reviews carousel', 'bth' ),
		'posts'                => __( 'posts list', 'bth' ),
		'loop-grid'            => __( 'loop grid', 'bth' ),
		'loop-carousel'        => __( 'loop carousel', 'bth' ),
		'archive-posts'        => __( 'archive posts', 'bth' ),
		'nav-menu'             => __( 'menu', 'bth' ),
		'google_maps'          => __( 'map', 'bth' ),
		'video-playlist'       => __( 'video playlist', 'bth' ),
		'sitemap'              => __( 'sitemap', 'bth' ),
		'search-form'          => __( 'search form', 'bth' ),
		'social-icons'         => __( 'social icons', 'bth' ),
		'share-buttons'        => __( 'share buttons', 'bth' ),
		'price-table'          => __( 'price table', 'bth' ),
		'price-list'           => __( 'price list', 'bth' ),
		'countdown'            => __( 'countdown', 'bth' ),
		'lottie'               => __( 'animation', 'bth' ),
	);
}

/**
 * Pages the converter works on.
 *
 * @return WP_Post[]
 */
function bth_convert_pages() {
	$ids = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_key'       => '_elementor_data', // phpcs:ignore WordPress.DB.SlowDBQuery
			'no_found_rows'  => true,
		)
	);
	$out = array();
	foreach ( $ids as $id ) {
		$page = get_post( $id );
		if ( ! $page
			|| in_array( get_page_template_slug( $page ), array( BTH_ACTIVITY_TEMPLATE, BTH_CATEGORY_TEMPLATE, BTH_ABOUT_TEMPLATE, BTH_CONTACT_TEMPLATE ), true )
			|| (int) get_option( 'page_on_front' ) === (int) $id
			|| (int) get_option( 'page_for_posts' ) === (int) $id
			|| ( function_exists( 'bth_oldpages_is_woo' ) && bth_oldpages_is_woo( $page ) ) ) {
			continue;
		}
		$out[] = $page;
	}
	return $out;
}

/**
 * The Elementor elements of a post (or a library template).
 *
 * @param int $post_id Post ID.
 * @return array
 */
function bth_convert_elements_of( $post_id ) {
	$data = get_post_meta( $post_id, '_elementor_data', true );
	if ( is_string( $data ) ) {
		$data = json_decode( $data, true );
	}
	return is_array( $data ) ? $data : array();
}

/**
 * Words of a text (HTML allowed).
 *
 * @param string $text Text.
 * @return int
 */
function bth_convert_words( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', (string) $text ) ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/[\p{Zs}\s]+/u', ' ', $text ) );
	return '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
}

/**
 * Cleans HTML from a text widget: allowed tags only, no style / class /
 * data attributes, <span> and <font> unwrapped, an h1 turned into h2.
 *
 * @param string $html HTML.
 * @return string
 */
function bth_convert_clean_html( $html ) {
	// YouTube iframes (kses removes iframes): the click-to-play box.
	$html = preg_replace( '~<iframe\b[^>]*youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,20})[^>]*>\s*</iframe>~i', "\n[bth_video id=\"$1\"]\n", (string) $html );
	$html = wp_kses_post( (string) $html );
	$html = preg_replace( '#<(/?)h1\b#i', '<$1h2', $html );
	$html = preg_replace( '#</?(?:span|font)\b[^>]*>#i', '', $html );
	$html = preg_replace( '#\s(?:style|class|id|data-[\w-]+|dir|lang|align)\s*=\s*("[^"]*"|\'[^\']*\')#i', '', $html );
	$html = preg_replace( '#<p>(?:\s|&nbsp;|<br\s*/?>)*</p>#i', '', $html );
	if ( ! preg_match( '#<(?:p|ul|ol|h[2-6]|table|blockquote|figure|div)\b#i', $html ) ) {
		$html = wpautop( $html );
	}
	return trim( $html );
}

/**
 * <figure><img></figure> of an Elementor image setting.
 *
 * @param array  $image   Setting {id, url, alt}.
 * @param string $size    Image size ('custom' = full).
 * @param string $caption Caption.
 * @param string $link    Link URL.
 * @return string '' when there is no image.
 */
function bth_convert_image( $image, $size = 'large', $caption = '', $link = '' ) {
	$id  = (int) ( $image['id'] ?? 0 );
	$url = (string) ( $image['url'] ?? '' );
	if ( ! $id && '' !== $url ) {
		$id = (int) attachment_url_to_postid( $url );
	}
	$size = ( '' === $size || 'custom' === $size ) ? 'full' : $size;
	$alt  = $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
	$alt  = '' !== $alt ? $alt : (string) ( $image['alt'] ?? '' );
	if ( $id && wp_get_attachment_image_src( $id, $size ) ) {
		list( $src, $w, $h ) = wp_get_attachment_image_src( $id, $size );
		$img                 = sprintf( '<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" class="wp-image-%5$d">', esc_url( $src ), esc_attr( $alt ), (int) $w, (int) $h, $id );
	} elseif ( '' !== $url ) {
		$img = sprintf( '<img src="%1$s" alt="%2$s">', esc_url( $url ), esc_attr( $alt ) );
	} else {
		return '';
	}
	if ( '' !== $link ) {
		$img = '<a href="' . esc_url( $link ) . '">' . $img . '</a>';
	}
	$caption = trim( wp_strip_all_tags( $caption ) );
	return '<figure class="wp-block-image size-' . esc_attr( $size ) . '">' . $img . ( '' !== $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . "</figure>\n";
}

/**
 * Plain text of an answer: paragraphs and list items on their own lines.
 *
 * @param string $html HTML.
 * @return string
 */
function bth_convert_answer_text( $html ) {
	$text = preg_replace( '#</(?:p|li|h[1-6]|div)>|<br\s*/?>#i', "\n", (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	$lines = array_filter( array_map( 'trim', preg_split( '/\R/u', $text ) ), 'strlen' );
	return implode( "\n", $lines );
}

/**
 * All the text of an element tree (words before), plus its headings and
 * images (counts before).
 *
 * @param array $elements Elements.
 * @param array $stats    Counts, by reference: words, headings, images.
 * @param int   $depth    Template depth (no endless loops).
 */
function bth_convert_count( $elements, &$stats, $depth = 0 ) {
	$text_keys = array( 'title', 'editor', 'title_text', 'description_text', 'text', 'tab_title', 'tab_content', 'testimonial_content', 'testimonial_name', 'testimonial_job', 'caption', 'heading', 'description', 'button_text', 'html', 'inner_text', 'content' );
	$walk      = static function ( $settings ) use ( &$walk, $text_keys, &$stats ) {
		foreach ( (array) $settings as $key => $value ) {
			if ( is_array( $value ) ) {
				if ( isset( $value[0] ) && is_array( $value[0] ) ) {
					foreach ( $value as $row ) {
						$walk( $row );
					}
				}
				continue;
			}
			if ( is_string( $value ) && in_array( $key, $text_keys, true ) ) {
				$stats['words'] += bth_convert_words( $value );
			}
		}
	};
	foreach ( (array) $elements as $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		$type     = (string) ( $el['widgetType'] ?? '' );
		$settings = (array) ( $el['settings'] ?? array() );
		if ( 'widget' === ( $el['elType'] ?? '' ) ) {
			$library = 'global' === $type ? (int) ( $el['templateID'] ?? 0 ) : ( 'template' === $type ? (int) ( $settings['template_id'] ?? 0 ) : 0 );
			if ( $library && $depth < 3 ) {
				bth_convert_count( bth_convert_elements_of( $library ), $stats, $depth + 1 );
				continue;
			}
			$walk( $settings );
			if ( 'heading' === $type && '' !== trim( wp_strip_all_tags( (string) ( $settings['title'] ?? '' ) ) ) ) {
				++$stats['headings'];
			}
			if ( in_array( $type, array( 'image', 'image-box' ), true ) && ! empty( $settings['image']['url'] ) ) {
				++$stats['images'];
			}
			foreach ( array( 'wp_gallery', 'carousel', 'gallery' ) as $key ) {
				if ( ! empty( $settings[ $key ] ) && is_array( $settings[ $key ] ) ) {
					$stats['images'] += count( $settings[ $key ] );
				}
			}
			if ( 'text-editor' === $type ) {
				$stats['headings'] += preg_match_all( '#<h[1-6]\b#i', (string) ( $settings['editor'] ?? '' ) );
				$stats['images']   += preg_match_all( '#<img\b#i', (string) ( $settings['editor'] ?? '' ) );
			}
		}
		if ( ! empty( $el['elements'] ) ) {
			bth_convert_count( $el['elements'], $stats, $depth );
		}
	}
}

/**
 * Converts an element tree.
 *
 * @param array $elements Elements.
 * @param array $ctx      Result, by reference: html, faq[], skipped[type => count], text_only[type => count].
 * @param int   $depth    Template depth.
 */
function bth_convert_tree( $elements, &$ctx, $depth = 0 ) {
	foreach ( (array) $elements as $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		if ( 'widget' !== ( $el['elType'] ?? '' ) ) {
			bth_convert_tree( (array) ( $el['elements'] ?? array() ), $ctx, $depth );
			continue;
		}
		$type = (string) ( $el['widgetType'] ?? '' );
		$s    = (array) ( $el['settings'] ?? array() );
		$out  = '';
		switch ( $type ) {
			case 'global':
			case 'template':
				$library = 'global' === $type ? (int) ( $el['templateID'] ?? 0 ) : (int) ( $s['template_id'] ?? 0 );
				if ( $library && $depth < 3 ) {
					bth_convert_tree( bth_convert_elements_of( $library ), $ctx, $depth + 1 );
				}
				break;
			case 'heading':
				$title = trim( wp_kses( (string) ( $s['title'] ?? '' ), array( 'a' => array( 'href' => true ), 'strong' => array(), 'em' => array(), 'br' => array() ) ) );
				if ( '' !== wp_strip_all_tags( $title ) ) {
					$tag = preg_match( '/^h([1-6])$/', (string) ( $s['header_size'] ?? 'h2' ), $m ) ? max( 2, (int) $m[1] ) : 2;
					$out = "<h{$tag}>{$title}</h{$tag}>\n";
				}
				break;
			case 'text-editor':
				$out = bth_convert_clean_html( (string) ( $s['editor'] ?? '' ) ) . "\n";
				break;
			case 'image':
				$link = 'custom' === ( $s['link_to'] ?? '' ) ? (string) ( $s['link']['url'] ?? '' ) : '';
				$out  = bth_convert_image( (array) ( $s['image'] ?? array() ), (string) ( $s['image_size'] ?? 'large' ), 'custom' === ( $s['caption_source'] ?? '' ) ? (string) ( $s['caption'] ?? '' ) : '', $link );
				break;
			case 'image-box':
				$out  = bth_convert_image( (array) ( $s['image'] ?? array() ), (string) ( $s['thumbnail_size'] ?? 'medium_large' ) );
				$tag  = preg_match( '/^h([2-6])$/', (string) ( $s['title_size'] ?? 'h3' ), $m ) ? (int) $m[1] : 3;
				$out .= '' !== trim( (string) ( $s['title_text'] ?? '' ) ) ? "<h{$tag}>" . esc_html( wp_strip_all_tags( $s['title_text'] ) ) . "</h{$tag}>\n" : '';
				$out .= '' !== trim( (string) ( $s['description_text'] ?? '' ) ) ? bth_convert_clean_html( (string) $s['description_text'] ) . "\n" : '';
				break;
			case 'icon-box':
				$title = trim( wp_strip_all_tags( (string) ( $s['title_text'] ?? '' ) ) );
				$desc  = trim( wp_strip_all_tags( (string) ( $s['description_text'] ?? '' ) ) );
				if ( '' !== $title . $desc ) {
					$out = '<p>' . ( '' !== $title ? '<strong>' . esc_html( $title ) . '</strong>' . ( '' !== $desc ? ' — ' : '' ) : '' ) . esc_html( $desc ) . "</p>\n";
				}
				break;
			case 'icon-list':
				$items = '';
				foreach ( (array) ( $s['icon_list'] ?? array() ) as $row ) {
					$text = trim( wp_kses( (string) ( $row['text'] ?? '' ), array( 'strong' => array(), 'em' => array(), 'b' => array() ) ) );
					$url  = (string) ( $row['link']['url'] ?? '' );
					if ( '' !== $text ) {
						$items .= '<li>' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text ) . '</li>';
					}
				}
				$out = '' !== $items ? "<ul>{$items}</ul>\n" : '';
				break;
			case 'accordion':
			case 'toggle':
			case 'nested-accordion':
				foreach ( (array) ( $s['tabs'] ?? $s['items'] ?? array() ) as $row ) {
					$q = trim( wp_strip_all_tags( (string) ( $row['tab_title'] ?? $row['item_title'] ?? '' ) ) );
					$a = bth_convert_answer_text( (string) ( $row['tab_content'] ?? '' ) );
					if ( '' !== $q && '' !== $a ) {
						$ctx['faq'][] = array( $q, $a );
					}
				}
				break;
			case 'button':
				$text = trim( wp_strip_all_tags( (string) ( $s['text'] ?? '' ) ) );
				$url  = trim( (string) ( $s['link']['url'] ?? '' ) );
				if ( '' !== $text && '' !== $url && '#' !== $url ) {
					$out = '<p><a href="' . esc_url( $url ) . '">' . esc_html( $text ) . "</a></p>\n";
				} elseif ( '' !== $text ) {
					$ctx['skipped'][ __( 'button without a link', 'bth' ) ] = ( $ctx['skipped'][ __( 'button without a link', 'bth' ) ] ?? 0 ) + 1;
				}
				break;
			case 'video':
				$url = (string) ( $s['youtube_url'] ?? $s['vimeo_url'] ?? '' );
				if ( preg_match( '~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{6,20})~', $url, $m ) ) {
					$out = '[bth_video id="' . $m[1] . "\"]\n";
				} elseif ( '' !== $url ) {
					$out = '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Watch the video', 'bth' ) . "</a></p>\n";
				}
				break;
			case 'testimonial':
				$text = trim( wp_strip_all_tags( (string) ( $s['testimonial_content'] ?? '' ) ) );
				$who  = trim( implode( ', ', array_filter( array( wp_strip_all_tags( (string) ( $s['testimonial_name'] ?? '' ) ), wp_strip_all_tags( (string) ( $s['testimonial_job'] ?? '' ) ) ) ) ) );
				if ( '' !== $text ) {
					$out = '<blockquote><p>' . esc_html( $text ) . '</p>' . ( '' !== $who ? '<p>— ' . esc_html( $who ) . '</p>' : '' ) . "</blockquote>\n";
				}
				break;
			case 'counter':
				$number = trim( ( $s['prefix'] ?? '' ) . ( $s['ending_number'] ?? '' ) . ( $s['suffix'] ?? '' ) );
				$title  = trim( wp_strip_all_tags( (string) ( $s['title'] ?? '' ) ) );
				if ( '' !== $number . $title ) {
					$out = '<p><strong>' . esc_html( $number ) . '</strong> ' . esc_html( $title ) . "</p>\n";
				}
				break;
			case 'image-gallery':
			case 'gallery':
				foreach ( (array) ( $s['wp_gallery'] ?? $s['gallery'] ?? array() ) as $image ) {
					$out .= bth_convert_image( (array) $image, 'medium_large' );
				}
				break;
			case 'html':
				$out = bth_convert_clean_html( (string) ( $s['html'] ?? '' ) ) . "\n";
				break;
			case 'shortcode':
				$out = trim( (string) ( $s['shortcode'] ?? '' ) ) . "\n";
				if ( '' !== trim( $out ) ) {
					$ctx['text_only'][ __( 'shortcode kept', 'bth' ) ] = ( $ctx['text_only'][ __( 'shortcode kept', 'bth' ) ] ?? 0 ) + 1;
				}
				break;
			case 'spacer':
			case 'divider':
			case 'menu-anchor':
				break;
			default:
				if ( isset( bth_convert_skipped_widgets()[ $type ] ) ) {
					$label                    = bth_convert_skipped_widgets()[ $type ];
					$ctx['skipped'][ $label ] = ( $ctx['skipped'][ $label ] ?? 0 ) + 1;
					break;
				}
				// Unknown widget: its texts as paragraphs.
				$texts = array();
				foreach ( array( 'title', 'title_text', 'heading', 'text', 'description_text', 'description', 'editor', 'content' ) as $key ) {
					if ( ! empty( $s[ $key ] ) && is_string( $s[ $key ] ) ) {
						$texts[] = trim( wp_strip_all_tags( $s[ $key ] ) );
					}
				}
				$texts = array_filter( $texts, 'strlen' );
				if ( $texts ) {
					$out                      = '<p>' . esc_html( implode( ' — ', $texts ) ) . "</p>\n";
					$ctx['text_only'][ $type ] = ( $ctx['text_only'][ $type ] ?? 0 ) + 1;
				}
		}
		if ( '' !== trim( $out ) ) {
			$ctx['html'] .= $out;
		}
	}
}

/**
 * Converts one page: the HTML, questions and the before / after counts.
 *
 * @param WP_Post $page Page.
 * @return array{html:string,faq:array,skipped:array,text_only:array,before:array,after:array,flags:string[],template:string}
 */
function bth_convert_page( $page ) {
	$elements = bth_convert_elements_of( $page->ID );
	$keep     = false;
	$before   = array(
		'words'    => 0,
		'headings' => 0,
		'images'   => 0,
	);
	bth_convert_count( $elements, $before );
	$ctx = array(
		'html'      => '',
		'faq'       => array(),
		'skipped'   => array(),
		'text_only' => array(),
	);
	bth_convert_tree( $elements, $ctx );
	$html     = trim( preg_replace( "/\n{2,}/", "\n", $ctx['html'] ) );
	// No text in the Elementor data (empty or broken) but the page has a
	// saved text: that text is kept as it is (never replaced by nothing).
	if ( ! $ctx['faq'] && 0 === bth_convert_words( preg_replace( '/\[bth_video[^\]]*\]/', '', $html ) ) && false === stripos( $html, '<img' ) && bth_convert_words( $page->post_content ) > 0 ) {
		$keep               = true;
		$html               = trim( (string) $page->post_content );
		$before['words']    = bth_convert_words( $html );
		$before['headings'] = preg_match_all( '#<h[1-6]\b#i', $html );
		$before['images']   = preg_match_all( '#<img\b#i', $html );
		$ctx['text_only'][ __( 'Elementor data empty: the page’s saved text is kept', 'bth' ) ] = 1;
	}
	$faq_text = '';
	foreach ( $ctx['faq'] as $item ) {
		$faq_text .= ' ' . $item[0] . ' ' . $item[1];
	}
	$after = array(
		'words'    => bth_convert_words( preg_replace( '/\[bth_video[^\]]*\]/', '', $html ) ) + bth_convert_words( $faq_text ),
		'headings' => preg_match_all( '#<h[1-6]\b#i', $html ),
		'images'   => preg_match_all( '#<img\b#i', $html ),
		'faq'      => count( $ctx['faq'] ),
	);
	$flags = array();
	if ( $before['words'] && $after['words'] < 0.95 * $before['words'] ) {
		/* translators: %d: percent. */
		$flags[] = sprintf( __( 'loses %d%% of its words', 'bth' ), (int) round( 100 - 100 * $after['words'] / $before['words'] ) );
	}
	if ( $after['headings'] < $before['headings'] ) {
		$flags[] = __( 'loses a heading', 'bth' );
	}
	if ( $after['images'] < $before['images'] ) {
		$flags[] = __( 'loses an image', 'bth' );
	}
	// Old prices are hidden on the site (light cleaning): say how many lines.
	$light = '' !== $html ? bth_clean_content_light( $html, array( 'html' => $html, 'removed' => 0, 'first' => null ) ) : array( 'removed' => 0 );
	if ( $light['removed'] ) {
		/* translators: %d: lines. */
		$ctx['text_only'][ sprintf( _n( '%d line with an old price hidden on the site', '%d lines with an old price hidden on the site', $light['removed'], 'bth' ), $light['removed'] ) ] = 1;
	}
	$template = get_page_template_slug( $page );
	if ( ! in_array( $template, array( BTH_HUNTS_TEMPLATE, BTH_HUB_TEMPLATE, BTH_REASONS_TEMPLATE, BTH_STEPS_TEMPLATE, BTH_COMPARISON_TEMPLATE ), true ) ) {
		$template = in_array( $page->post_name, array( 'by-event', 'corporate', 'locations' ), true ) && 0 === (int) $page->post_parent ? BTH_HUB_TEMPLATE : BTH_KEYWORD_TEMPLATE;
	}
	return array(
		'html'      => $html,
		'faq'       => $ctx['faq'],
		'skipped'   => $ctx['skipped'],
		'text_only' => $ctx['text_only'],
		'before'    => $before,
		'after'     => $after,
		'flags'     => $flags,
		'template'  => $template,
		'keep'      => $keep,
	);
}

/**
 * The Rank Math values of a page (for the "unchanged" check).
 *
 * @param int $id Page ID.
 * @return array<string,string|null>
 */
function bth_convert_rank_math( $id ) {
	$out = array();
	foreach ( bth_convert_rank_math_keys() as $key ) {
		$out[ $key ] = metadata_exists( 'post', $id, $key ) ? maybe_serialize( get_post_meta( $id, $key, true ) ) : null;
	}
	return $out;
}

/**
 * Applies the converter to the ticked pages.
 *
 * @param int[] $ids Page IDs.
 * @return string[] Result lines.
 */
function bth_convert_apply( $ids ) {
	$allowed = wp_list_pluck( bth_convert_pages(), 'ID' );
	$done    = array();
	$lines   = array();
	foreach ( array_map( 'intval', (array) $ids ) as $id ) {
		$page = get_post( $id );
		if ( ! $page || ! in_array( $id, array_map( 'intval', $allowed ), true ) || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) && metadata_exists( 'post', $id, '_bth_pre_convert' ) ) {
			continue;
		}
		$result = bth_convert_page( $page );
		$backup = array(
			'content'   => $page->post_content,
			'template'  => (string) get_post_meta( $id, '_wp_page_template', true ),
			'faq'       => metadata_exists( 'post', $id, '_bth_faq' ) ? get_post_meta( $id, '_bth_faq', true ) : null,
			'related'   => array_map( 'intval', (array) get_post_meta( $id, '_bth_related_activity' ) ),
			'elementor' => array(),
			'rank_math' => bth_convert_rank_math( $id ),
			'slug'      => $page->post_name,
			'title'     => $page->post_title,
			'date'      => $page->post_date,
			'author'    => (int) $page->post_author,
			'time'      => time(),
		);
		foreach ( bth_takeover_elementor_keys() as $key ) {
			$backup['elementor'][ $key ] = metadata_exists( 'post', $id, $key ) ? get_post_meta( $id, $key, true ) : null;
		}
		update_post_meta( $id, '_bth_pre_convert', wp_slash( $backup ) );

		// Template first (an old Elementor template makes wp_update_post() fail).
		update_post_meta( $id, '_wp_page_template', $result['template'] );
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => $result['html'],
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			update_post_meta( $id, '_wp_page_template', $backup['template'] );
			delete_post_meta( $id, '_bth_pre_convert' );
			/* translators: 1: page, 2: error. */
			$lines[] = sprintf( __( '%1$s: not converted (%2$s).', 'bth' ), $page->post_title, $saved->get_error_message() );
			continue;
		}
		delete_post_meta( $id, '_elementor_edit_mode' );
		if ( $result['faq'] ) {
			update_post_meta( $id, '_bth_faq', wp_slash( bth_import_faq_text( $result['faq'] ) ) );
		}
		if ( BTH_KEYWORD_TEMPLATE === $result['template'] && ! $backup['related'] ) {
			foreach ( bth_keyword_suggest( $page ) as $slug ) {
				$activity = bth_activity_by_slug( $slug );
				if ( $activity ) {
					add_post_meta( $id, '_bth_related_activity', $activity['id'] );
				}
			}
		}
		if ( ! $result['keep'] ) {
			// Clean HTML: the light cleaner on the site (only old prices go).
			// A kept old text stays with the full cleaner.
			update_post_meta( $id, '_bth_converted', time() );
		}
		clean_post_cache( $id );
		$done[]  = $id;
		$check   = bth_convert_check( $id );
		$lines[] = sprintf(
			/* translators: 1: page, 2: template, 3: words, 4: questions, 5: Rank Math check. */
			__( '%1$s: converted (%2$s, %3$d words, %4$d questions). %5$s', 'bth' ),
			$page->post_title,
			bth_template_label( $result['template'] ),
			$result['after']['words'],
			$result['after']['faq'],
			$check ? __( 'Changed: ', 'bth' ) . implode( ', ', $check ) : __( 'Slug, title, date, author and Rank Math unchanged.', 'bth' )
		);
	}
	if ( $done ) {
		$runs   = get_option( BTH_CONVERT_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $done;
		update_option( BTH_CONVERT_RUNS, $runs, false );
	}
	/* translators: %d: pages. */
	array_unshift( $lines, sprintf( _n( '%d page converted.', '%d pages converted.', count( $done ), 'bth' ), count( $done ) ) );
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * What changed on a converted page that must not: slug, title, date,
 * author, Rank Math values. [] = nothing.
 *
 * @param int $id Page ID.
 * @return string[]
 */
function bth_convert_check( $id ) {
	$backup = get_post_meta( $id, '_bth_pre_convert', true );
	$page   = get_post( $id );
	if ( ! is_array( $backup ) || ! $page ) {
		return array();
	}
	$changed = array();
	foreach ( array( 'slug' => $page->post_name, 'title' => $page->post_title, 'date' => $page->post_date, 'author' => (int) $page->post_author ) as $key => $now ) {
		if ( isset( $backup[ $key ] ) && (string) $backup[ $key ] !== (string) $now ) {
			$changed[] = $key;
		}
	}
	foreach ( bth_convert_rank_math( $id ) as $key => $value ) {
		if ( ( $backup['rank_math'][ $key ] ?? null ) !== $value ) {
			$changed[] = $key;
		}
	}
	return $changed;
}

/**
 * Undo of the last Apply.
 *
 * @return string[] Result lines.
 */
function bth_convert_undo() {
	$runs = get_option( BTH_CONVERT_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'bth' ) );
	}
	$ids  = array_pop( $runs );
	$back = 0;
	foreach ( (array) $ids as $id ) {
		$backup = get_post_meta( $id, '_bth_pre_convert', true );
		if ( ! is_array( $backup ) || ! get_post( $id ) ) {
			continue;
		}
		wp_update_post(
			wp_slash(
				array(
					'ID'           => (int) $id,
					'post_content' => (string) $backup['content'],
				)
			)
		);
		if ( '' === (string) $backup['template'] ) {
			delete_post_meta( $id, '_wp_page_template' );
		} else {
			update_post_meta( $id, '_wp_page_template', $backup['template'] );
		}
		foreach ( (array) $backup['elementor'] as $key => $value ) {
			if ( null === $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
		if ( null === $backup['faq'] ) {
			delete_post_meta( $id, '_bth_faq' );
		} else {
			update_post_meta( $id, '_bth_faq', wp_slash( $backup['faq'] ) );
		}
		delete_post_meta( $id, '_bth_related_activity' );
		foreach ( (array) $backup['related'] as $activity ) {
			add_post_meta( $id, '_bth_related_activity', (int) $activity );
		}
		delete_post_meta( $id, '_bth_converted' );
		delete_post_meta( $id, '_bth_pre_convert' );
		clean_post_cache( $id );
		++$back;
	}
	if ( $runs ) {
		update_option( BTH_CONVERT_RUNS, $runs, false );
	} else {
		delete_option( BTH_CONVERT_RUNS );
	}
	return array(
		/* translators: %d: pages. */
		sprintf( _n( '%d page put back as it was (text, template, Elementor, questions, related activities).', '%d pages put back as they were (text, template, Elementor, questions, related activities).', $back, 'bth' ), $back ),
		bth_purge_caches_line(),
	);
}

/**
 * Handles the section's buttons.
 *
 * @return array{0:string[],1:bool} [result lines, show the preview].
 */
function bth_convert_handle() {
	if ( isset( $_POST['bth_conv_preview'] ) ) {
		check_admin_referer( 'bth_convert', 'bth_conv_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_conv_apply'] ) ) {
		check_admin_referer( 'bth_convert', 'bth_conv_nonce' );
		return array( bth_convert_apply( array_map( 'absint', (array) wp_unslash( $_POST['bth_conv'] ?? array() ) ) ), true );
	}
	if ( isset( $_POST['bth_conv_undo'] ) ) {
		check_admin_referer( 'bth_convert', 'bth_conv_nonce' );
		return array( bth_convert_undo(), true );
	}
	return array( array(), false );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 * @param bool     $show  Show the preview.
 */
function bth_convert_section( $lines, $show ) {
	?>
	<hr>
	<h2 id="bth-convert"><?php esc_html_e( 'd) Elementor → clean content', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Turns the Elementor layout of each old page into clean text in the page itself (headings, paragraphs, lists, images with alt and size, questions, video), and gives it the Keyword page design (Hub page for /by-event/, /corporate/, /locations/). Slug, title, date, author and Rank Math SEO never change; everything is backed up in the page first, and "Undo last convert" puts it back. Pages losing more than 5% of their words, or a heading or an image, are flagged.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $bth_line ) : ?>
				<p><?php echo esc_html( $bth_line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-convert">
		<?php wp_nonce_field( 'bth_convert', 'bth_conv_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview conversion', 'bth' ), 'secondary', 'bth_conv_preview', false ); ?>
		<?php else : ?>
			<?php
			$bth_pages = bth_convert_pages();
			$bth_todo  = 0;
			?>
			<?php if ( ! $bth_pages ) : ?>
				<p><?php esc_html_e( 'No published page with Elementor data.', 'bth' ); ?></p>
			<?php else : ?>
				<p><label><input type="checkbox" checked onclick="document.querySelectorAll('input[name=&quot;bth_conv[]&quot;]').forEach(function(c){c.checked=this.checked;}.bind(this))"> <?php esc_html_e( 'Tick all', 'bth' ); ?></label></p>
				<table class="widefat striped">
					<thead><tr><td class="check-column"></td><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Words before → after', 'bth' ); ?></th><th><?php esc_html_e( 'Headings', 'bth' ); ?></th><th><?php esc_html_e( 'Images', 'bth' ); ?></th><th><?php esc_html_e( 'Questions', 'bth' ); ?></th><th><?php esc_html_e( 'Left out / as text', 'bth' ); ?></th><th><?php esc_html_e( 'Status', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $bth_pages as $bth_page ) : ?>
							<?php
							$bth_done = 'builder' !== get_post_meta( $bth_page->ID, '_elementor_edit_mode', true ) && metadata_exists( 'post', $bth_page->ID, '_bth_pre_convert' );
							$bth_r    = $bth_done ? null : bth_convert_page( $bth_page );
							$bth_todo += $bth_done ? 0 : 1;
							?>
							<tr<?php echo $bth_r && $bth_r['flags'] ? ' style="background:#fcf0f1"' : ''; ?>>
								<th scope="row" class="check-column">
									<?php if ( ! $bth_done ) : ?>
										<input type="checkbox" name="bth_conv[]" value="<?php echo esc_attr( $bth_page->ID ); ?>" checked>
									<?php endif; ?>
								</th>
								<td>
									<a href="<?php echo esc_url( get_edit_post_link( $bth_page->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $bth_page ) ?: $bth_page->post_name ); ?></strong></a><br>
									<a href="<?php echo esc_url( get_permalink( $bth_page ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( get_permalink( $bth_page ) ) ); ?></a>
									<?php if ( $bth_r ) : ?>
										<br><span class="description"><?php echo esc_html( '→ ' . bth_template_label( $bth_r['template'] ) ); ?></span>
										<details><summary><?php esc_html_e( 'Converted HTML', 'bth' ); ?></summary><pre style="white-space:pre-wrap;max-height:240px;overflow:auto;font-size:11px"><?php echo esc_html( $bth_r['html'] ); ?></pre></details>
									<?php endif; ?>
								</td>
								<?php if ( $bth_r ) : ?>
									<td><?php echo esc_html( $bth_r['before']['words'] . ' → ' . $bth_r['after']['words'] ); ?></td>
									<td><?php echo esc_html( $bth_r['before']['headings'] . ' → ' . $bth_r['after']['headings'] ); ?></td>
									<td><?php echo esc_html( $bth_r['before']['images'] . ' → ' . $bth_r['after']['images'] ); ?></td>
									<td><?php echo esc_html( (string) $bth_r['after']['faq'] ); ?></td>
									<td>
										<?php
										$bth_list = array();
										foreach ( $bth_r['skipped'] as $bth_what => $bth_n ) {
											$bth_list[] = $bth_what . ( $bth_n > 1 ? ' ×' . $bth_n : '' );
										}
										foreach ( $bth_r['text_only'] as $bth_what => $bth_n ) {
											/* translators: %s: widget. */
											$bth_list[] = ( false !== strpos( $bth_what, ' ' ) ? $bth_what : sprintf( __( '%s (as text)', 'bth' ), $bth_what ) ) . ( $bth_n > 1 ? ' ×' . $bth_n : '' );
										}
										echo esc_html( $bth_list ? implode( ', ', $bth_list ) : '—' );
										?>
									</td>
									<td><?php echo $bth_r['flags'] ? '<strong>' . esc_html( implode( ', ', $bth_r['flags'] ) ) . '</strong>' : esc_html__( 'OK', 'bth' ); ?></td>
								<?php else : ?>
									<td colspan="5"><?php esc_html_e( 'Converted.', 'bth' ); ?></td>
									<td>
										<?php
										$bth_changed = bth_convert_check( $bth_page->ID );
										echo $bth_changed ? '<strong>' . esc_html( __( 'Changed since: ', 'bth' ) . implode( ', ', $bth_changed ) ) . '</strong>' : esc_html__( 'Rank Math, slug, title, date unchanged', 'bth' );
										?>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<p>
				<?php if ( $bth_todo ) : ?>
					<?php submit_button( __( 'Apply: convert ticked pages', 'bth' ), 'primary', 'bth_conv_apply', false ); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( get_option( BTH_CONVERT_RUNS ) ) : ?>
			<?php submit_button( __( 'Undo last convert', 'bth' ), 'secondary', 'bth_conv_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put the pages of the last convert back as they were?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}

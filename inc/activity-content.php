<?php
/**
 * Activity page content from the TB team's email templates (Part 9), in
 * the left column after the version buttons:
 * - "About this experience": the lead line (styled) and the text;
 * - "Highlights": the flow of the day, in order (icon, title, sentence);
 * - "What's included" (2 columns), "Why teams choose it", "Who is it for";
 * - "Tentative schedule" (a table, only when there is one).
 * Each field is in the Activity box for the activity, and for a version
 * (empty = the activity's): switching version switches the sections that
 * differ. A section that is the same for every version is printed once.
 *
 * "What you'll do" (the version description and its ticks) shows only for
 * a version without "About this experience" text: the pages without a
 * template keep it.
 *
 * Filled from data/bth-activity-content.json by Tools > BTH import > "Fill
 * content from TB templates" (inc/content-fill.php), only into empty fields.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The content fields: name => [label, help, textarea rows].
 *
 * @return array<string,array{0:string,1:string,2:int}>
 */
function bth_content_fields() {
	return array(
		'lead'     => array( __( 'About: lead line', 'bth' ), __( 'One short line, shown large above the text.', 'bth' ), 2 ),
		'about'    => array( __( 'About this experience', 'bth' ), __( 'Paragraphs with an empty line between; a line starting with "- " is a list item.', 'bth' ), 6 ),
		'stages'   => array( __( 'Highlights (the flow of the day)', 'bth' ), __( 'In the order of the day, one per block with an empty line between: first line "Title | icon", then the sentence. Icons: search, cart, car, utensils, boat, bike, zap, music, mic, eye, sparkle, chat, temple, target, flower, leaf, cup, lantern, mask, map, mobile, coins, lock, train, puzzle, award, users, compass, clock, pin, heart, star.', 'bth' ), 10 ),
		'included' => array( __( 'What’s included (one per line)', 'bth' ), '', 6 ),
		'why'      => array( __( 'Why teams choose it', 'bth' ), '', 3 ),
		'who'      => array( __( 'Who is it for', 'bth' ), '', 2 ),
		'schedule' => array( __( 'Tentative schedule (one step per line)', 'bth' ), __( '"00:00 – 00:05 (5 mins) | Welcome and briefing"; the time is optional.', 'bth' ), 4 ),
	);
}

/**
 * Meta key of an activity-level content field.
 *
 * @param string $field Field name.
 * @return string
 */
function bth_content_key( $field ) {
	return '_bth_c_' . $field;
}

/**
 * The content of a version: its own field, else the activity's.
 *
 * @param array      $activity Activity (bth_get_activity()).
 * @param array|null $version  Version (null = the activity alone).
 * @return array<string,string>
 */
function bth_content_for( $activity, $version ) {
	$out = array();
	foreach ( array_keys( bth_content_fields() ) as $field ) {
		$own           = $version ? (string) ( $version['content'][ $field ] ?? '' ) : '';
		$out[ $field ] = '' !== bth_text( $own ) ? $own : (string) ( $activity['content'][ $field ] ?? '' );
	}
	return $out;
}

/**
 * Highlights text → items: [title, icon, text].
 *
 * @param string $text Field text.
 * @return array<int,array{title:string,icon:string,text:string}>
 */
function bth_content_stages( $text ) {
	$out = array();
	foreach ( bth_blocks( $text ) as $lines ) {
		$head  = array_map( 'trim', explode( '|', (string) array_shift( $lines ), 2 ) );
		$title = bth_text( $head[0] );
		if ( '' === $title ) {
			continue;
		}
		$out[] = array(
			'title' => $title,
			'icon'  => sanitize_key( $head[1] ?? '' ),
			'text'  => bth_text( implode( ' ', $lines ) ),
		);
	}
	return $out;
}

/**
 * Schedule text → rows: [time, item].
 *
 * @param string $text Field text.
 * @return array<int,array{time:string,item:string}>
 */
function bth_content_schedule( $text ) {
	$out = array();
	foreach ( bth_text_lines( bth_lines( $text ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$out[] = isset( $parts[1] ) ? array(
			'time' => $parts[0],
			'item' => $parts[1],
		) : array(
			'time' => '',
			'item' => $parts[0],
		);
	}
	return $out;
}

/**
 * Paragraphs and "- " lists of a text, as HTML.
 *
 * @param string $text  Text.
 * @param string $class Paragraph class.
 * @return string
 */
function bth_content_paras( $text, $class = 'act-block__text' ) {
	$html = '';
	foreach ( bth_blocks( bth_text( $text ) ) as $lines ) {
		$para = array();
		$list = array();
		foreach ( $lines as $line ) {
			if ( 0 === strpos( $line, '- ' ) ) {
				$list[] = '<li>' . esc_html( substr( $line, 2 ) ) . '</li>';
			} else {
				$para[] = $line;
			}
		}
		if ( $para ) {
			$html .= '<p class="' . esc_attr( $class ) . '">' . esc_html( implode( ' ', $para ) ) . '</p>';
		}
		if ( $list ) {
			$html .= '<ul class="about-list" role="list">' . implode( '', $list ) . '</ul>';
		}
	}
	return $html;
}

/**
 * "Show all" button under a long list (phones: items after the 8th wait).
 *
 * @param int $count Items.
 * @return string
 */
function bth_content_more( $count ) {
	if ( $count <= 8 ) {
		return '';
	}
	/* translators: %d: number of items. */
	return '<button type="button" class="show-more js-only" data-show-more>' . esc_html( sprintf( __( 'Show all %d', 'bth' ), $count ) ) . '</button>';
}

/**
 * The HTML of each section for one version (or the activity alone).
 *
 * @param array      $activity Activity.
 * @param array|null $version  Version.
 * @return array<string,string> about|stages|included|why|who|schedule => HTML ('' = none).
 */
function bth_content_html( $activity, $version ) {
	$c   = bth_content_for( $activity, $version );
	$out = array_fill_keys( array( 'about', 'stages', 'included', 'why', 'who', 'schedule' ), '' );

	// About this experience, else "What you'll do" (the version description and its ticks).
	$lead  = bth_text( $c['lead'] );
	$about = bth_content_paras( $c['about'] );
	if ( '' !== $lead || '' !== $about ) {
		$out['about'] = '<div class="act-block act-about"><h2 class="section-title section-title--sm">' . esc_html__( 'About this experience', 'bth' ) . '</h2>'
			. ( '' !== $lead ? '<p class="act-about__lead">' . esc_html( $lead ) . '</p>' : '' ) . $about . '</div>';
	} else {
		$desc  = $version ? bth_text( $version['description'] ) : '';
		$ticks = bth_content_stages( $c['stages'] ) ? array() : bth_text_lines( $version && $version['highlights'] ? $version['highlights'] : $activity['highlights'] );
		if ( '' !== $desc || $ticks ) {
			$html = '<div class="act-block"><h2 class="section-title section-title--sm">' . esc_html__( 'What you’ll do', 'bth' ) . '</h2>';
			$html .= '' !== $desc ? '<p class="act-block__text">' . esc_html( $desc ) . '</p>' : '';
			if ( $ticks ) {
				$html .= '<ul class="ticks" role="list">';
				foreach ( $ticks as $line ) {
					$html .= '<li>' . bth_icon( 'check' ) . '<span>' . esc_html( $line ) . '</span></li>';
				}
				$html .= '</ul>';
			}
			$out['about'] = $html . '</div>';
		}
	}

	// Highlights: the flow of the day, numbered.
	$stages = bth_content_stages( $c['stages'] );
	if ( $stages ) {
		$html = '<div class="act-block"><h2 class="section-title section-title--sm">' . esc_html__( 'Highlights', 'bth' ) . '</h2><ol class="route' . ( count( $stages ) > 8 ? ' has-more' : '' ) . '" role="list">';
		foreach ( $stages as $stage ) {
			$icon  = bth_icon( '' !== $stage['icon'] ? $stage['icon'] : 'check' );
			$html .= '<li class="route__step"><h3 class="route__title">' . ( '' !== $icon ? $icon : bth_icon( 'check' ) ) . '<span>' . esc_html( $stage['title'] ) . '</span></h3>'
				. ( '' !== $stage['text'] ? '<p class="route__text">' . esc_html( $stage['text'] ) . '</p>' : '' ) . '</li>';
		}
		$out['stages'] = $html . '</ol>' . bth_content_more( count( $stages ) ) . '</div>';
	}

	// What's included: 2 columns of checks.
	$items = bth_text_lines( bth_lines( $c['included'] ) );
	if ( $items ) {
		$html = '<div class="act-block"><h2 class="section-title section-title--sm">' . esc_html__( 'What’s included', 'bth' ) . '</h2><ul class="included' . ( count( $items ) > 8 ? ' has-more' : '' ) . '" role="list">';
		foreach ( $items as $item ) {
			$html .= '<li>' . bth_icon( 'check' ) . '<span>' . esc_html( $item ) . '</span></li>';
		}
		$out['included'] = $html . '</ul>' . bth_content_more( count( $items ) ) . '</div>';
	}

	foreach ( array(
		'why' => __( 'Why teams choose it', 'bth' ),
		'who' => __( 'Who is it for', 'bth' ),
	) as $field => $title ) {
		$text = bth_content_paras( $c[ $field ] );
		if ( '' !== $text ) {
			$out[ $field ] = '<div class="act-block"><h2 class="section-title section-title--sm">' . esc_html( $title ) . '</h2>' . $text . '</div>';
		}
	}

	$rows = bth_content_schedule( $c['schedule'] );
	if ( $rows ) {
		$times = (bool) array_filter( wp_list_pluck( $rows, 'time' ) );
		$html  = '<div class="act-block"><h2 class="section-title section-title--sm">' . esc_html__( 'Tentative schedule', 'bth' ) . '</h2><div class="table-wrap"><table class="table schedule"><thead><tr>'
			. ( $times ? '<th scope="col">' . esc_html__( 'Time', 'bth' ) . '</th>' : '' ) . '<th scope="col">' . esc_html__( 'What happens', 'bth' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr>' . ( $times ? '<td class="schedule__time">' . esc_html( $row['time'] ) . '</td>' : '' ) . '<td>' . esc_html( $row['item'] ) . '</td></tr>';
		}
		$out['schedule'] = $html . '</tbody></table></div></div>';
	}
	return $out;
}

/**
 * Prints the content sections of an activity page, in order. A section
 * that is the same for every version is printed once; else one copy per
 * version (the selected one shown, main.js switches them).
 *
 * @param array $activity Activity.
 */
function bth_content_sections( $activity ) {
	$versions = $activity['versions'] ? $activity['versions'] : array( null );
	$active   = $activity['versions'] ? $activity['versions'][0]['key'] : '';
	$per      = array();
	foreach ( $versions as $version ) {
		foreach ( bth_content_html( $activity, $version ) as $section => $html ) {
			$per[ $section ][ $version ? $version['key'] : '' ] = $html;
		}
	}
	foreach ( $per as $htmls ) {
		$shown = array_filter( $htmls, 'strlen' );
		if ( ! $shown ) {
			continue;
		}
		if ( count( $shown ) === count( $htmls ) && 1 === count( array_unique( $shown ) ) ) {
			echo reset( $shown ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped (bth_content_html()).
			continue;
		}
		foreach ( $shown as $key => $html ) {
			printf(
				'<div class="version-part%1$s" data-version-show="%2$s">%3$s</div>',
				$key === $active ? ' is-active' : '',
				esc_attr( $key ),
				$html // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped (bth_content_html()).
			);
		}
	}
}

/**
 * Words of the content fields of an activity page (Pages audit), each
 * text counted once.
 *
 * @param int $post_id Page ID.
 * @return int
 */
function bth_content_words( $post_id ) {
	$texts = array();
	foreach ( array_keys( bth_content_fields() ) as $field ) {
		$texts[] = (string) get_post_meta( $post_id, bth_content_key( $field ), true );
	}
	$versions = get_post_meta( $post_id, '_bth_versions', true );
	foreach ( is_array( $versions ) ? $versions : array() as $version ) {
		foreach ( (array) ( $version['content'] ?? array() ) as $text ) {
			$texts[] = (string) $text;
		}
	}
	$texts = array_unique( array_filter( array_map( 'trim', $texts ) ) );
	return bth_word_count( preg_replace( '/\s\|\s*[a-z]+\s*$/m', '', implode( "\n", $texts ) ) ); // Icon names do not count.
}

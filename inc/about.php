<?php
/**
 * About page helpers: the page text re-arranged without losing a word
 * (bth_about_layout(): "What we do" cards, the long text as cards, the
 * team found under "Our Team" — a job title is never taken as a name, an
 * icon never as a team photo), the team list of the About box, the hero /
 * story photos, the About box texts (Our story, Why we stand out,
 * Sustainability) and the client logos ("Trusted by").
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * Does a text read as a person's name ("Benjamin Conrazier", "Anne de
 * Vries")?
 *
 * @param string $text Text.
 * @return bool
 */
function bth_about_is_name( $text ) {
	$text  = bth_norm_text( $text );
	$words = preg_split( '/\s+/u', $text );
	if ( '' === $text || strlen( $text ) > 40 || count( $words ) < 2 || count( $words ) > 4 || preg_match( '/[\d:?!@]/', $text ) ) {
		return false;
	}
	foreach ( $words as $word ) {
		if ( ! preg_match( '/^\p{Lu}/u', $word ) && ! in_array( strtolower( $word ), array( 'de', 'van', 'der', 'von', 'da', 'del', 'di', 'le', 'la' ), true ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Does a text read as a job title ("Managing Director", "Party Planning
 * Manager")?
 *
 * @param string $text Text.
 * @return bool
 */
function bth_about_is_role( $text ) {
	return (bool) preg_match( '/\b(?:manager|director|officer|head|lead|leader|coordinator|executive|ceo|cfo|coo|cto|founder|co-founder|owner|assistant|specialist|planner|consultant|accountant|accounting|designer|master|intern|supervisor|partnership|marketing|sales|operations|operating|human\s+resources?|customer\s+service|business\s+development|developer|engineer|analyst|admin|administrator|chef|guide|facilitator|host)\b/i', (string) $text );
}

/**
 * Is an image of the page an icon (small, or named "Frame…" / "icon…")?
 *
 * @param array $img Image block.
 * @return bool
 */
function bth_about_is_icon( $img ) {
	return ( $img['width'] && $img['width'] <= 120 ) || ( $img['height'] && $img['height'] <= 120 ) || preg_match( '#/(?:frame|icon)[^/]*$#i', $img['src'] );
}

/**
 * The About page text, re-arranged (every word kept):
 * - cards ("What we do"): each icon + its title (+ text), and each top
 *   heading with the text before its sub-headings ("Our Expertise");
 * - details: the sub-headed sections ("Event Planning & Execution") as
 *   cards;
 * - photos: the large images (hero / Our story photo candidates);
 * - team: from the "Our Team" heading on, each photo with the name and
 *   role after it (a role is never taken as a name; icons are never team
 *   photos), with "check" notes;
 * - prose: text that fits none of these (kept, shown as text);
 * - removed: a heading equal to the page title, the old "Our Team"
 *   heading, a repeated role line, buttons.
 *
 * @param WP_Post $post About page.
 * @return array
 */
function bth_about_layout( $post ) {
	static $cache = array();
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}
	$out     = array(
		'cards'   => array(),
		'details' => array(),
		'photos'  => array(),
		'team'    => array(),
		'prose'   => array(),
		'removed' => array(),
	);
	$blocks  = bth_layout_drop_buttons( bth_layout_blocks( bth_layout_source( $post ) ), $out['removed'] );
	$title   = strtolower( bth_norm_text( get_the_title( $post ) ) );
	$team_at = null;
	$levels  = array();
	foreach ( $blocks as $i => $block ) {
		if ( 'h' === $block['type'] && null === $team_at && preg_match( '/^(?:our|the|meet\s+(?:the|our))?\s*team$/i', $block['text'] ) ) {
			$team_at = $i;
		}
	}
	foreach ( $blocks as $i => $block ) {
		if ( 'h' === $block['type'] && ( null === $team_at || $i < $team_at ) ) {
			$levels[] = $block['level'];
		}
	}
	$top     = $levels ? min( $levels ) : 2;
	$current = null; // Reference to the card / detail being filled.
	$icon    = null;
	$end     = null === $team_at ? count( $blocks ) : $team_at;
	for ( $i = 0; $i < $end; $i++ ) {
		$block = $blocks[ $i ];
		if ( 'img' === $block['type'] ) {
			if ( bth_about_is_icon( $block ) ) {
				$icon = $block;
			} else {
				$out['photos'][] = $block;
			}
			unset( $current );
			$current = null;
			continue;
		}
		if ( 'h' === $block['type'] ) {
			$text = strtolower( $block['text'] );
			if ( $text === $title || in_array( $text, array( 'about us', 'about' ), true ) ) {
				/* translators: %s: heading. */
				$out['removed'][] = sprintf( __( 'Heading "%s" (the page title)', 'bth' ), $block['text'] );
				continue;
			}
			unset( $current );
			if ( $block['level'] === $top || $icon ) {
				$out['cards'][] = array(
					'icon'   => $icon,
					'title'  => $block['html'],
					'blocks' => array(),
				);
				$current        = &$out['cards'][ count( $out['cards'] ) - 1 ];
			} else {
				$out['details'][] = array(
					'title'  => $block['html'],
					'blocks' => array(),
				);
				$current          = &$out['details'][ count( $out['details'] ) - 1 ];
			}
			$icon = null;
			continue;
		}
		if ( null !== $current ) {
			$current['blocks'][] = $block;
		} else {
			$out['prose'][] = $block;
		}
	}
	unset( $current );

	// The team: each photo, then its name and role (the texts before the next photo).
	if ( null !== $team_at ) {
		/* translators: %s: heading. */
		$out['removed'][] = sprintf( __( 'Heading "%s" (the team grid has its own)', 'bth' ), $blocks[ $team_at ]['text'] );
		$photo = null;
		$texts = array();
		$close = static function () use ( &$photo, &$texts, &$out ) {
			if ( ! $photo ) {
				foreach ( $texts as $text ) {
					if ( bth_about_is_role( $text['text'] ) && bth_word_count( $text['text'] ) <= 6 ) {
						/* translators: %s: text. */
						$out['removed'][] = sprintf( __( 'Stray role line "%s" (no photo)', 'bth' ), $text['text'] );
					} else {
						$out['prose'][] = $text['block'];
					}
				}
				$texts = array();
				return;
			}
			$member = array(
				'name'   => '',
				'role'   => '',
				'photo'  => $photo,
				'checks' => array(),
			);
			// One text repeated (name and role both "Business Development Manager"): kept once.
			$seen = array();
			foreach ( $texts as $n => $text ) {
				$key = strtolower( $text['text'] );
				if ( isset( $seen[ $key ] ) ) {
					/* translators: %s: text. */
					$out['removed'][] = sprintf( __( 'Repeated line "%s" in the team', 'bth' ), $text['text'] );
					unset( $texts[ $n ] );
				}
				$seen[ $key ] = true;
			}
			$texts = array_values( $texts );
			$first = $texts[0]['text'] ?? '';
			if ( '' !== $first && ! bth_about_is_role( $first ) ) {
				$member['name'] = $first;
				$member['role'] = $texts[1]['text'] ?? '';
				$rest           = array_slice( $texts, 2 );
				if ( ! bth_about_is_name( $first ) ) {
					$member['checks'][] = __( 'name does not look like a name', 'bth' );
				}
			} else {
				// The first line is a job title: never used as a name.
				$member['role'] = $first;
				$rest           = array_slice( $texts, 1 );
				$member['checks'][] = __( 'no name (the line under the photo is a job title)', 'bth' );
			}
			if ( '' === $member['role'] ) {
				$member['checks'][] = __( 'no role', 'bth' );
			} elseif ( '' !== $member['name'] && ! bth_about_is_role( $member['role'] ) ) {
				$member['checks'][] = __( 'the role does not look like a job title', 'bth' );
			}
			foreach ( $rest as $text ) {
				$out['prose'][] = $text['block']; // Never lost: shown as text.
			}
			$out['team'][] = $member;
			$photo         = null;
			$texts         = array();
		};
		for ( $i = $team_at + 1; $i < count( $blocks ); $i++ ) {
			$block = $blocks[ $i ];
			if ( 'img' === $block['type'] ) {
				$close();
				if ( bth_about_is_icon( $block ) ) {
					continue; // Never a team photo.
				}
				$photo = $block;
				continue;
			}
			if ( in_array( $block['type'], array( 'h', 'p' ), true ) ) {
				$texts[] = array(
					'text'  => bth_norm_text( wp_strip_all_tags( 'h' === $block['type'] ? $block['text'] : html_entity_decode( $block['html'], ENT_QUOTES, 'UTF-8' ) ) ),
					'block' => 'h' === $block['type'] ? array( 'type' => 'p', 'html' => $block['html'] ) : $block,
				);
				continue;
			}
			$out['prose'][] = $block;
		}
		$close();
		// The fallback order (bth_about_team_order()); others after, in page order.
		$order = array();
		foreach ( $out['team'] as $n => $member ) {
			$order[ $n ] = bth_about_team_order_of( $member['name'], $n );
		}
		asort( $order );
		$team = array();
		foreach ( array_keys( $order ) as $n ) {
			$team[] = $out['team'][ $n ];
		}
		$out['team'] = $team;
	}
	$cache[ $post->ID ] = $out;
	return $out;
}

/**
 * The team order used until the About box is saved (client, Nov 2026): the
 * same numbers to type in the box's "Order" column. Once the box is saved,
 * its Order numbers decide.
 *
 * @return array<string,int> Name => order.
 */
function bth_about_team_order() {
	return array(
		'Watcharaporn Jaemsuk'    => 10,
		'Priyaphat Ungchim-im'    => 20,
		'Gita Pandey'             => 30,
		'Kasinchin Sivanarthanon' => 40,
		'Ibrahim Noordin'         => 50,
		'Manassanan Urai'         => 60,
		'Phetbodin Thippinwong'   => 70,
		'Nob Arunothai Taengkaew' => 80,
		'Warat Dittapongpitch'    => 90,
		'Thaw Kaung Khant'        => 100,
		'Tanny Meemun'            => 110,
		'Benjamin Conrazier'      => 120,
	);
}

/**
 * The fallback order number of a team member (bth_about_team_order()).
 * Matched on the words of the name, in any order, case and punctuation
 * ignored ("Arunothai Taengkaew (Nob)" = "Nob Arunothai Taengkaew"); a
 * name of 2+ words that is part of a listed name also matches ("Arunothai
 * Taengkaew"). Not listed: after the list, in page order.
 *
 * @param string $name     Name.
 * @param int    $position Place in the page text (0 = first).
 * @return int
 */
function bth_about_team_order_of( $name, $position ) {
	$words = static function ( $text ) {
		$text = strtolower( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', (string) $text ) );
		$list = array_values( array_unique( array_filter( explode( ' ', $text ), 'strlen' ) ) );
		sort( $list );
		return $list;
	};
	$mine = $words( $name );
	if ( $mine ) {
		foreach ( bth_about_team_order() as $listed => $number ) {
			$theirs = $words( $listed );
			if ( $mine === $theirs || ( count( $mine ) >= 2 && ! array_diff( $mine, $theirs ) ) ) {
				return $number;
			}
		}
	}
	return 1000 + ( $position + 1 ) * 10;
}

add_action( 'init', 'bth_about_team_order_update' );
/**
 * One time only (client, Nov 2026): the Order numbers of a team list already
 * saved in the About box are set to bth_about_team_order() (10 Watcharaporn
 * Jaemsuk … 120 Benjamin Conrazier); a name not in that list keeps its
 * place after them. Only the Order numbers change (names, roles, photos and
 * "Show" stay). After that, the numbers typed in the box decide again.
 */
function bth_about_team_order_update() {
	$flag = 'bth_team_order_2026_11';
	if ( get_option( $flag ) ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_bth_about_team', // phpcs:ignore WordPress.DB.SlowDBQuery -- runs once.
		)
	);
	foreach ( $ids as $id ) {
		$list = get_post_meta( $id, '_bth_about_team', true );
		if ( ! is_array( $list ) ) {
			continue;
		}
		// Unknown names keep their place among themselves: the current order first.
		uasort(
			$list,
			static function ( $a, $b ) {
				return (int) ( $a['order'] ?? 0 ) <=> (int) ( $b['order'] ?? 0 );
			}
		);
		$position = 0;
		foreach ( $list as $n => $row ) {
			$list[ $n ]['order'] = bth_about_team_order_of( (string) ( $row['name'] ?? '' ), $position++ );
		}
		update_post_meta( $id, '_bth_about_team', wp_slash( array_values( $list ) ) );
	}
	update_option( $flag, gmdate( 'Y-m-d H:i' ) );
}

/**
 * The team of the About page: the list saved in the About box, else the
 * one found in the page text (prefill). Rows: name, role, photo (ID or
 * URL), order, show, checks (admin notes).
 *
 * @param WP_Post $post  About page.
 * @param bool    $saved Set to true when the list comes from the box.
 * @return array<int,array{name:string,role:string,photo:string,order:int,show:bool,checks:string[]}>
 */
function bth_about_team_list( $post, &$saved = null ) {
	$list  = get_post_meta( $post->ID, '_bth_about_team', true );
	$saved = is_array( $list );
	$rows  = array();
	if ( $saved ) {
		foreach ( $list as $row ) {
			$rows[] = array(
				'name'   => (string) ( $row['name'] ?? '' ),
				'role'   => (string) ( $row['role'] ?? '' ),
				'photo'  => (string) ( $row['photo'] ?? '' ),
				'order'  => (int) ( $row['order'] ?? 0 ),
				'show'   => ! empty( $row['show'] ),
				'checks' => array(),
			);
		}
	} else {
		foreach ( bth_about_layout( $post )['team'] as $n => $member ) {
			$id     = $member['photo']['id'] ? $member['photo']['id'] : (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $member['photo']['src'] ) );
			$rows[] = array(
				'name'   => $member['name'],
				'role'   => $member['role'],
				'photo'  => $id && wp_attachment_is_image( $id ) ? (string) $id : $member['photo']['src'],
				'order'  => bth_about_team_order_of( $member['name'], $n ),
				'show'   => true,
				'checks' => $member['checks'],
			);
		}
	}
	foreach ( $rows as $n => $row ) {
		if ( $saved ) {
			if ( '' === trim( $row['name'] ) ) {
				$rows[ $n ]['checks'][] = __( 'no name', 'bth' );
			} elseif ( bth_about_is_role( $row['name'] ) ) {
				$rows[ $n ]['checks'][] = __( 'the name looks like a job title', 'bth' );
			}
			if ( '' === trim( $row['role'] ) ) {
				$rows[ $n ]['checks'][] = __( 'no role', 'bth' );
			}
		}
		if ( '' === $row['photo'] ) {
			$rows[ $n ]['checks'][] = __( 'no photo', 'bth' );
		}
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		}
	);
	return $rows;
}

/**
 * The photos of the About hero and "Our story": the About box choice; for
 * the hero, else the featured image, then the large photos of the page
 * text; "Our story" only shows a photo chosen in the box.
 *
 * @param WP_Post $post About page.
 * @return array{hero:array|int|string|null,story:array|int|string|null}
 */
function bth_about_photos( $post ) {
	$pool  = array();
	$thumb = (int) get_post_thumbnail_id( $post );
	if ( $thumb ) {
		$pool[] = $thumb;
	}
	foreach ( bth_about_layout( $post )['photos'] as $photo ) {
		$pool[] = $photo;
	}
	$hero  = trim( (string) get_post_meta( $post->ID, '_bth_about_hero_photo', true ) );
	$story = trim( (string) get_post_meta( $post->ID, '_bth_about_story_photo', true ) );
	return array(
		'hero'  => '' !== $hero ? $hero : array_shift( $pool ),
		'story' => '' !== $story ? $story : null, // Only a chosen one: else the text takes the full width.
	);
}

/**
 * The About box texts (Ben's answers, Part 4: drafts until he approves
 * them). Each one: the text saved in the About box, else this default.
 *
 * @return array<string,array{label:string,default:string}>
 */
function bth_about_fields() {
	return array(
		'_bth_about_story'    => array(
			'label'   => __( 'Our story', 'bth' ),
			'default' => 'Bangkok Treasure Hunts is the treasure hunt team of Team Building BKK. We design and run team games across Bangkok — in markets, temples, canals and hidden streets — for companies, schools and private groups. Every hunt is built and tested by our own game team, and every event is run on the day by our staff, from the first briefing to the final ranking.',
		),
		'_bth_about_standout' => array(
			'label'   => __( 'Why we stand out', 'bth' ),
			'default' => 'Our own routes and challenges, not off-the-shelf games. One team handles everything: planning, transport, game masters and photos. Prices are clear, per person and by group size.',
		),
		'_bth_about_sustain'  => array(
			'label'   => __( 'Sustainability', 'bth' ),
			'default' => 'We work with local vendors, markets and communities on every route, keep printed material to a minimum, and can add a CSR activity to any hunt.',
		),
	);
}

/**
 * One About box text for the site: the saved one (an emptied field hides
 * it), else the default; placeholders are never shown.
 *
 * @param int    $post_id  About page ID.
 * @param string $meta_key A key of bth_about_fields().
 * @return string
 */
function bth_about_text( $post_id, $meta_key ) {
	$fields = bth_about_fields();
	$text   = metadata_exists( 'post', $post_id, $meta_key ) ? (string) get_post_meta( $post_id, $meta_key, true ) : $fields[ $meta_key ]['default'];
	return bth_text( $text );
}

/**
 * The client logos (assets/img/clients/clients.json: name, file, size;
 * the order is the order on the site).
 *
 * @return array<int,array{name:string,file:string,width:int,height:int}>
 */
function bth_client_logos() {
	static $logos = null;
	if ( null === $logos ) {
		$path  = BTH_DIR . '/assets/img/clients/clients.json';
		$logos = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- theme file.
		$logos = is_array( $logos ) ? array_values(
			array_filter(
				$logos,
				static function ( $logo ) {
					return ! empty( $logo['file'] ) && is_readable( BTH_DIR . '/assets/img/clients/' . basename( $logo['file'] ) );
				}
			)
		) : array();
	}
	return $logos;
}

/**
 * Prints the "Trusted by" logo row (grey, in colour on hover; lazy, sized:
 * no layout shift). Nothing when there are no logos.
 *
 * @param int    $limit    Number of logos.
 * @param string $location Section name (tracking / CSS).
 */
function bth_client_logos_row( $limit = 9, $location = 'home' ) {
	$logos = array_slice( bth_client_logos(), 0, $limit );
	if ( ! $logos ) {
		return;
	}
	?>
	<section class="clients clients--<?php echo esc_attr( $location ); ?>" aria-labelledby="clients-title-<?php echo esc_attr( $location ); ?>">
		<div class="container clients__inner">
			<h2 class="clients__title" id="clients-title-<?php echo esc_attr( $location ); ?>"><?php esc_html_e( 'Trusted by', 'bth' ); ?></h2>
			<ul class="clients__list" role="list">
				<?php foreach ( $logos as $bth_logo ) : ?>
					<li><img src="<?php echo esc_url( BTH_URI . '/assets/img/clients/' . rawurlencode( basename( $bth_logo['file'] ) ) ); ?>" alt="<?php echo esc_attr( $bth_logo['name'] ); ?>" width="<?php echo (int) $bth_logo['width']; ?>" height="<?php echo (int) $bth_logo['height']; ?>" loading="lazy" decoding="async"></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
}

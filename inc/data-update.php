<?php
/**
 * Tools → BTH import → "b2) Update pages from data": brings the pages the
 * import made (or took over) in line with data/bth-activities.json and
 * data/bth-texts.json after the data changed, without touching prices
 * (b) or the page text:
 *
 * - an activity whose category changed moves under its new category page
 *   (Escape Room and Escape Table → /escape-rooms/; new pages, not indexed:
 *   no redirect);
 * - the menu order of the category and activity pages (dropdown order);
 * - the box texts that differ from the data (tagline, meeting point,
 *   questions, category intro, menu name / detail line / column…), each
 *   shown old → new;
 * - the menu lines of the versions (menu name, detail line) and "Also
 *   list in" (Escape Room in the Detective Hunt dropdown; Night Trail no
 *   longer in Amazing Race);
 * - a renamed activity ("renamed_from"): its title, its slug (the old URL
 *   gets a 301 in the redirect map) and the old name in its Rank Math
 *   title;
 * - the teaser videos ("video" of an activity or a version): only where
 *   the box has none, a video set by hand is never replaced;
 * - the lengths of the versions (the TB templates' lengths, Ben 30 Oct
 *   2026), and the length of an activity without a version;
 * - the description of a version still empty on the page (Bank Escape);
 * - a retired activity ("retired" in the data: Bangkok Boat Race, split
 *   into Chao Phraya Boat Race and Canal Boat Race): its page goes to
 *   Draft (never deleted) with a 301 to the new page, its featured image
 *   and photos are copied to the new pages that have none, and the keyword
 *   pages that pointed to it point to the new page ("canal" pages to the
 *   Canal Boat Race). The new pages are created with a) first.
 *
 * Preview lists every change, all ticked: untick what was edited on
 * purpose. Apply changes the ticked ones; "Undo last update" puts back what
 * the last Apply changed. A category with no page yet is created with a)
 * first.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: what the last Apply changed (for Undo). */
define( 'BTH_DATA_UPDATE_RUNS', 'bth_data_update_runs' );

/**
 * Box fields this tool compares (prices and versions are b)'s job).
 *
 * @return string[]
 */
function bth_data_update_keys() {
	return array( '_bth_tagline', '_bth_area', '_bth_group', '_bth_meeting', '_bth_highlights', '_bth_know', '_bth_card', '_bth_menu_meta', '_bth_menu_name', '_bth_menu_column', '_bth_menu_versions', '_bth_faq', '_bth_pending', '_bth_cat_h1', '_bth_cat_intro', '_bth_cat_facts', '_bth_cat_card', '_bth_cat_count_word', '_bth_cat_all_label', '_bth_check', '_bth_length' );
}

/**
 * A value as compared and shown: text with plain line ends, trimmed.
 *
 * @param mixed $value Value.
 * @return string
 */
function bth_data_update_text( $value ) {
	return trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $value ) );
}

/**
 * The changes: one row per page and field.
 *
 * @return array{rows:array<string,array>,missing:string[]}
 */
function bth_data_update_plan() {
	$data = bth_import_data();
	$out  = array(
		'rows'    => array(),
		'missing' => array(),
	);
	if ( ! $data ) {
		return $out;
	}
	$labels  = ( function_exists( 'bth_box_labels' ) ? bth_box_labels() : array() ) + array(
		'_bth_check'     => __( 'Data check note', 'bth' ),
		'_bth_menu_name' => __( 'Menu name', 'bth' ),
		'_bth_length'    => __( 'Length (no version)', 'bth' ),
	);
	$also    = array();
	foreach ( $data['categories'] as $cat ) {
		foreach ( (array) ( $cat['also_lists'] ?? array() ) as $slug ) {
			$also[ $slug ][] = (string) $cat['slug'];
		}
	}
	$cat_ids = array();
	// Type "vpatch": $raw = version label => fields, set on the saved versions at Apply ($field = "_bth_versions:…").
	$add     = static function ( $page, $type, $field, $label, $old, $new, $target = 0, $raw = null ) use ( &$out ) {
		$out['rows'][ $page->ID . ':' . $field ] = array(
			'page'   => $page,
			'type'   => $type,
			'field'  => $field,
			'label'  => $label,
			'old'    => $old,
			'new'    => $new,
			'target' => $target, // New parent page ID.
			'raw'    => $raw, // Value to save when it is not the text shown (versions, IDs).
		);
	};
	foreach ( $data['categories'] as $i => $cat ) {
		$page = bth_import_our_page( (string) $cat['slug'], BTH_CATEGORY_TEMPLATE );
		if ( ! $page ) {
			$out['missing'][] = (string) $cat['title'];
			continue;
		}
		$cat_ids[ (string) $cat['slug'] ] = (int) $page->ID;
		$order                             = (int) ( $data['texts']['categories'][ $cat['slug'] ]['order'] ?? $i + 1 );
		if ( (int) $page->menu_order !== $order ) {
			$add( $page, 'order', 'menu_order', __( 'Menu order', 'bth' ), (string) $page->menu_order, (string) $order );
		}
		foreach ( bth_import_category_meta( $cat, $data ) as $meta_key => $value ) {
			$old = bth_data_update_text( get_post_meta( $page->ID, $meta_key, true ) );
			$new = bth_data_update_text( $value );
			if ( in_array( $meta_key, bth_data_update_keys(), true ) && $old !== $new ) {
				$add( $page, 'meta', $meta_key, $labels[ $meta_key ] ?? $meta_key, $old, $new );
			}
		}
	}
	foreach ( $data['activities'] as $i => $act ) {
		$page = bth_import_our_page( (string) $act['slug'], BTH_ACTIVITY_TEMPLATE );
		if ( ! $page ) {
			continue;
		}
		// Renamed: title, slug, the old name in the Rank Math title.
		if ( html_entity_decode( $page->post_title, ENT_QUOTES, 'UTF-8' ) !== (string) $act['title'] ) {
			$add( $page, 'title', 'post_title', __( 'Title (and H1)', 'bth' ), html_entity_decode( $page->post_title, ENT_QUOTES, 'UTF-8' ), (string) $act['title'] );
			$seo = (string) get_post_meta( $page->ID, 'rank_math_title', true );
			$old = html_entity_decode( $page->post_title, ENT_QUOTES, 'UTF-8' );
			if ( '' !== $seo && false !== stripos( $seo, $old ) && false === stripos( $seo, (string) $act['title'] ) ) {
				$add( $page, 'meta', 'rank_math_title', __( 'Rank Math title', 'bth' ), $seo, str_ireplace( $old, (string) $act['title'], $seo ) );
			}
		}
		if ( $page->post_name !== (string) $act['slug'] ) {
			$add( $page, 'slug', 'post_name', __( 'Slug (the old URL gets a 301)', 'bth' ), $page->post_name, (string) $act['slug'] );
		}
		$parent = $cat_ids[ (string) $act['category'] ] ?? 0;
		if ( $parent && (int) $page->post_parent !== $parent ) {
			$add( $page, 'parent', 'post_parent', __( 'Category (moves the page)', 'bth' ), wp_make_link_relative( get_permalink( $page ) ), wp_make_link_relative( get_permalink( $parent ) ) . $page->post_name . '/', $parent );
		}
		$order = (int) ( $data['texts']['activities'][ $act['slug'] ]['order'] ?? $i + 1 );
		if ( (int) $page->menu_order !== $order ) {
			$add( $page, 'order', 'menu_order', __( 'Menu order', 'bth' ), (string) $page->menu_order, (string) $order );
		}
		foreach ( bth_import_activity_meta( $act, $data ) as $meta_key => $value ) {
			if ( ! in_array( $meta_key, bth_data_update_keys(), true ) ) {
				continue;
			}
			$old = bth_data_update_text( get_post_meta( $page->ID, $meta_key, true ) );
			$new = bth_data_update_text( $value );
			if ( $old !== $new ) {
				$add( $page, 'meta', $meta_key, $labels[ $meta_key ] ?? $meta_key, $old, $new );
			}
		}
		// Menu lines of the versions (matched by label; prices untouched).
		$versions = get_post_meta( $page->ID, '_bth_versions', true );
		$versions = is_array( $versions ) ? array_values( $versions ) : array();
		$texts    = (array) ( $data['texts']['activities'][ $act['slug'] ]['versions'] ?? array() );
		$merged   = $versions;
		$show     = static function ( $list ) {
			$lines = array();
			foreach ( $list as $version ) {
				if ( '' !== trim( ( $version['menu_name'] ?? '' ) . ( $version['menu_meta'] ?? '' ) ) ) {
					$lines[] = $version['label'] . ': ' . trim( ( $version['menu_name'] ?? '' ) . ' · ' . ( $version['menu_meta'] ?? '' ), ' ·' );
				}
			}
			return implode( "\n", $lines );
		};
		$patch    = array();
		foreach ( $merged as $n => $version ) {
			$label = (string) ( $version['label'] ?? '' );
			$text  = (array) ( $texts[ $label ] ?? array() );
			foreach ( array( 'menu_name', 'menu_meta' ) as $part ) {
				$merged[ $n ][ $part ]    = (string) ( $text[ $part ] ?? '' );
				$patch[ $label ][ $part ] = $merged[ $n ][ $part ];
			}
		}
		if ( $show( $versions ) !== $show( $merged ) ) {
			$add( $page, 'vpatch', '_bth_versions:menu', __( 'Menu lines of the versions', 'bth' ), $show( $versions ), $show( $merged ), 0, $patch );
		}
		// Lengths of the versions (matched by label).
		$lengths = array();
		foreach ( $merged as $version ) {
			$label = (string) ( $version['label'] ?? '' );
			$want  = (string) ( $texts[ $label ]['duration'] ?? '' );
			if ( '' !== $want && trim( (string) ( $version['duration'] ?? '' ) ) !== $want ) {
				$lengths[ $label ] = array(
					'old'      => trim( (string) ( $version['duration'] ?? '' ) ),
					'duration' => $want,
				);
			}
		}
		if ( $lengths ) {
			$line = static function ( $part ) use ( $lengths ) {
				$out = array();
				foreach ( $lengths as $label => $length ) {
					$out[] = $label . ': ' . $length[ $part ];
				}
				return implode( "\n", $out );
			};
			$add(
				$page,
				'vpatch',
				'_bth_versions:length',
				__( 'Length of the versions', 'bth' ),
				$line( 'old' ),
				$line( 'duration' ),
				0,
				array_map(
					static function ( $length ) {
						return array( 'duration' => $length['duration'] );
					},
					$lengths
				)
			);
		}
		// Areas of the versions (matched by label): the pill and the "Area" line of the price box.
		$areas_want = array();
		foreach ( (array) ( bth_import_activity_meta( $act, $data )['_bth_versions'] ?? array() ) as $version ) {
			$areas_want[ strtolower( (string) $version['label'] ) ] = trim( (string) $version['area'] );
		}
		$areas = array();
		foreach ( $versions as $version ) {
			$label = (string) ( $version['label'] ?? '' );
			$want  = $areas_want[ strtolower( $label ) ] ?? '';
			if ( '' !== $want && trim( (string) ( $version['area'] ?? '' ) ) !== $want ) {
				$areas[ $label ] = array(
					'old'  => trim( (string) ( $version['area'] ?? '' ) ),
					'area' => $want,
				);
			}
		}
		if ( $areas ) {
			$line = static function ( $part ) use ( $areas ) {
				$out = array();
				foreach ( $areas as $label => $area ) {
					$out[] = $label . ': ' . $area[ $part ];
				}
				return implode( "\n", $out );
			};
			$add(
				$page,
				'vpatch',
				'_bth_versions:area',
				__( 'Area of the versions', 'bth' ),
				$line( 'old' ),
				$line( 'area' ),
				0,
				array_map(
					static function ( $area ) {
						return array( 'area' => $area['area'] );
					},
					$areas
				)
			);
		}
		// Descriptions of the versions: only where the page has none (Bank Escape).
		$wanted = array();
		foreach ( (array) ( bth_import_activity_meta( $act, $data )['_bth_versions'] ?? array() ) as $version ) {
			$wanted[ strtolower( (string) $version['label'] ) ] = (string) $version['description'];
		}
		$describe = array();
		foreach ( $versions as $version ) {
			$label = (string) ( $version['label'] ?? '' );
			$want  = trim( $wanted[ strtolower( $label ) ] ?? '' );
			if ( '' !== $want && '' === trim( (string) ( $version['description'] ?? '' ) ) ) {
				$describe[ $label ] = array( 'description' => $want );
			}
		}
		if ( $describe ) {
			$add(
				$page,
				'vpatch',
				'_bth_versions:description',
				__( 'Description of the versions (empty on the page)', 'bth' ),
				'',
				implode(
					"\n",
					array_map(
						static function ( $label, $set ) {
							return $label . ': ' . $set['description'];
						},
						array_keys( $describe ),
						$describe
					)
				),
				0,
				$describe
			);
		}
		// Teaser videos: only where the box has none (a video set by hand stays).
		$video = bth_youtube_id( (string) ( $act['video'] ?? '' ) );
		if ( '' !== $video && '' === bth_teaser_video( (string) get_post_meta( $page->ID, '_bth_video', true ) ) ) {
			$add( $page, 'meta', '_bth_video', __( 'Teaser video', 'bth' ), '', $video );
		}
		$fill = array();
		foreach ( (array) ( $act['versions'] ?? array() ) as $version ) {
			$video = bth_youtube_id( (string) ( $version['video'] ?? '' ) );
			foreach ( $versions as $have ) {
				if ( '' !== $video && strtolower( trim( (string) ( $have['label'] ?? '' ) ) ) === strtolower( trim( (string) ( $version['label'] ?? '' ) ) ) && '' === bth_teaser_video( (string) ( $have['video'] ?? '' ) ) ) {
					$fill[ (string) $have['label'] ] = array( 'video' => $video );
				}
			}
		}
		if ( $fill ) {
			$add(
				$page,
				'vpatch',
				'_bth_versions:video',
				__( 'Teaser videos of the versions', 'bth' ),
				'',
				implode(
					"\n",
					array_map(
						static function ( $label, $set ) {
							return $label . ': ' . $set['video'];
						},
						array_keys( $fill ),
						$fill
					)
				),
				0,
				$fill
			);
		}
		// "Also list in": exactly the categories the data asks for.
		$want = array();
		foreach ( array_merge( (array) ( $data['texts']['activities'][ $act['slug'] ]['also_in'] ?? array() ), $also[ $act['slug'] ] ?? array() ) as $slug ) {
			if ( $slug !== $act['category'] && ! empty( $cat_ids[ $slug ] ) ) {
				$want[] = (int) $cat_ids[ $slug ];
			}
		}
		$want = array_values( array_unique( $want ) );
		$have = array_values( array_filter( array_map( 'intval', (array) get_post_meta( $page->ID, '_bth_also_in', true ) ) ) );
		sort( $want );
		sort( $have );
		if ( $want !== $have ) {
			$names = static function ( $ids ) {
				return implode( ', ', array_map( 'get_the_title', $ids ) );
			};
			$add( $page, 'meta', '_bth_also_in', __( 'Also list in', 'bth' ), $names( $have ), $names( $want ), 0, $want );
		}
		// "Listed in" (the data's "listed_in"): only where it is listed, never its URL.
		$slug_in     = (string) ( $act['listed_in'] ?? '' );
		$listed_want = '' !== $slug_in && $slug_in !== $act['category'] ? (int) ( $cat_ids[ $slug_in ] ?? 0 ) : 0;
		$listed_have = absint( get_post_meta( $page->ID, '_bth_listed_in', true ) );
		if ( $listed_want !== $listed_have && ( $listed_want || '' === $slug_in ) ) {
			$cat_name = static function ( $id ) {
				return $id ? get_the_title( $id ) : __( '(its category)', 'bth' );
			};
			$add( $page, 'meta', '_bth_listed_in', __( 'Listed in (URL unchanged)', 'bth' ), $cat_name( $listed_have ), $cat_name( $listed_want ), 0, $listed_want ? $listed_want : '' );
		}
	}
	// Retired activities: Draft + 301 to the new page (the new pages are made by a) first).
	foreach ( (array) ( $data['retired'] ?? array() ) as $old ) {
		$page = bth_import_our_page( (string) $old['slug'], BTH_ACTIVITY_TEMPLATE );
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			continue;
		}
		$to      = bth_import_our_page( (string) $old['to'], BTH_ACTIVITY_TEMPLATE );
		$targets = array();
		foreach ( array_merge( array( (string) $old['to'] ), (array) ( $old['also'] ?? array() ) ) as $slug ) {
			$target = bth_import_our_page( $slug, BTH_ACTIVITY_TEMPLATE );
			if ( ! $target || 'publish' !== get_post_status( $target ) ) {
				/* translators: %s: page slug. */
				$out['missing'][] = sprintf( __( '%s (then b2 retires the old page)', 'bth' ), $slug );
				$to = null;
				continue;
			}
			$targets[] = $target;
		}
		if ( ! $to ) {
			continue;
		}
		$add(
			$page,
			'retire',
			'post_status',
			__( 'Retired: set to Draft, 301 to the new page', 'bth' ),
			wp_make_link_relative( get_permalink( $page ) ) . ' (' . __( 'published', 'bth' ) . ')',
			/* translators: 1: new path, 2: pages. */
			sprintf( __( '301 → %1$s; featured image and photos copied to %2$s (where empty); keyword pages that point to it moved', 'bth' ), wp_make_link_relative( get_permalink( $to ) ), implode( ', ', array_map( 'get_the_title', $targets ) ) ),
			(int) $to->ID,
			wp_list_pluck( $targets, 'ID' )
		);
	}
	return $out;
}

/**
 * Applies the ticked rows (backed up first).
 *
 * @param string[] $keys Row keys.
 * @return string[] Report lines.
 */
function bth_data_update_apply( $keys ) {
	$plan   = bth_data_update_plan()['rows'];
	$backup = array();
	$lines  = array();
	foreach ( $keys as $key ) {
		if ( ! isset( $plan[ $key ] ) ) {
			continue;
		}
		$row = $plan[ $key ];
		$id  = (int) $row['page']->ID;
		if ( 'meta' === $row['type'] ) {
			$backup[] = array(
				'id'     => $id,
				'type'   => 'meta',
				'field'  => $row['field'],
				'exists' => metadata_exists( 'post', $id, $row['field'] ),
				'value'  => get_post_meta( $id, $row['field'], true ),
			);
			update_post_meta( $id, $row['field'], wp_slash( null !== $row['raw'] ? $row['raw'] : $row['new'] ) );
		} elseif ( 'vpatch' === $row['type'] ) {
			// The saved versions, as they are now (another row may have changed them), matched by label.
			$versions = get_post_meta( $id, '_bth_versions', true );
			$versions = is_array( $versions ) ? $versions : array();
			$backup[] = array(
				'id'     => $id,
				'type'   => 'meta',
				'field'  => '_bth_versions',
				'exists' => metadata_exists( 'post', $id, '_bth_versions' ),
				'value'  => $versions,
			);
			foreach ( $versions as $n => $version ) {
				foreach ( (array) ( $row['raw'][ (string) ( $version['label'] ?? '' ) ] ?? array() ) as $part => $value ) {
					$filled = 'video' === $part ? '' !== bth_teaser_video( (string) ( $version['video'] ?? '' ) ) : ( 'description' === $part && '' !== trim( (string) ( $version['description'] ?? '' ) ) );
					if ( ! $filled ) { // A video or a description set by hand stays.
						$versions[ $n ][ $part ] = $value;
					}
				}
			}
			update_post_meta( $id, '_bth_versions', wp_slash( $versions ) );
		} elseif ( 'retire' === $row['type'] ) {
			$lines = array_merge( $lines, bth_data_update_retire( $id, $row, $backup ) );
		} elseif ( in_array( $row['type'], array( 'title', 'slug' ), true ) ) {
			$backup[] = array(
				'id'    => $id,
				'type'  => $row['type'],
				'field' => $row['field'],
				'value' => (string) get_post_field( $row['field'], $id ),
				'path'  => bth_redirect_path( get_permalink( $id ) ),
			);
			wp_update_post(
				wp_slash(
					array(
						'ID'         => $id,
						$row['field'] => $row['new'],
					)
				)
			);
		} else {
			$field    = 'parent' === $row['type'] ? 'post_parent' : 'menu_order';
			$backup[] = array(
				'id'    => $id,
				'type'  => $row['type'],
				'field' => $field,
				'value' => (int) get_post_field( $field, $id ),
				'path'  => bth_redirect_path( get_permalink( $id ) ),
			);
			wp_update_post(
				array(
					'ID'   => $id,
					$field => 'parent' === $row['type'] ? (int) $row['target'] : (int) $row['new'],
				)
			);
		}
		/* translators: 1: page, 2: field. */
		$lines[] = sprintf( __( '%1$s: %2$s updated.', 'bth' ), get_the_title( $id ), $row['label'] );
	}
	$data = bth_import_data();
	if ( $data ) {
		bth_import_refresh_also_in( $data ); // Adds the "also listed" categories the data asks for.
	}
	bth_teasers_prefetch( bth_all_teaser_ids() ); // Posters of new teaser videos.
	// A page whose URL changed (new slug or category): 301 from its old URL.
	$moved = array();
	foreach ( $backup as $n => $change ) {
		if ( ! empty( $change['path'] ) && in_array( $change['type'], array( 'slug', 'parent' ), true ) && ! isset( $moved[ $change['id'] ] ) ) {
			$moved[ $change['id'] ] = $change['path'];
		}
	}
	foreach ( $moved as $id => $old ) {
		$new = bth_redirect_path( get_permalink( $id ) );
		if ( $old !== $new && bth_redirect_map_add( $old, $new ) ) {
			$backup[] = array(
				'id'   => $id,
				'type' => 'redirect',
				'from' => $old,
			);
			/* translators: 1: old path, 2: new path. */
			$lines[] = sprintf( __( '301: %1$s → %2$s', 'bth' ), $old, $new );
		}
	}
	if ( $backup ) {
		update_option(
			BTH_DATA_UPDATE_RUNS,
			array(
				'time'    => time(),
				'changes' => $backup,
			),
			false
		);
	}
	/* translators: %d: changes. */
	array_unshift( $lines, sprintf( _n( '%d change applied.', '%d changes applied.', count( $backup ), 'bth' ), count( $backup ) ) );
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * Retires an activity page: Draft, 301 to the new page, featured image and
 * photos copied to the new pages that have none, keyword pages moved.
 *
 * @param int   $id     Old page ID.
 * @param array $row    Plan row (target = the new page, raw = the new page IDs).
 * @param array $backup Backup (added to).
 * @return string[] Report lines.
 */
function bth_data_update_retire( $id, $row, &$backup ) {
	$lines   = array();
	$path    = bth_redirect_path( get_permalink( $id ) ); // Before Draft (a draft has no pretty URL).
	$targets = array_map( 'intval', (array) $row['raw'] );
	$thumb   = (string) get_post_thumbnail_id( $id );
	$gallery = (string) get_post_meta( $id, '_bth_gallery', true );
	foreach ( $targets as $target ) {
		foreach ( array(
			'_thumbnail_id' => '0' !== $thumb ? $thumb : '',
			'_bth_gallery'  => $gallery,
		) as $key => $value ) {
			if ( '' !== $value && '' === (string) get_post_meta( $target, $key, true ) ) {
				$backup[] = array(
					'id'     => $target,
					'type'   => 'meta',
					'field'  => $key,
					'exists' => false,
					'value'  => '',
				);
				update_post_meta( $target, $key, $value );
				/* translators: 1: page, 2: what. */
				$lines[] = sprintf( __( '%1$s: %2$s copied from the old page.', 'bth' ), get_the_title( $target ), '_thumbnail_id' === $key ? __( 'featured image', 'bth' ) : __( 'photos', 'bth' ) );
			}
		}
	}
	// Keyword pages ("Related activity" box) that point to the old page.
	$keyword_pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_bth_related_activity', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $keyword_pages as $keyword ) {
		$values   = array_map( 'intval', get_post_meta( $keyword, '_bth_related_activity' ) );
		$backup[] = array(
			'id'    => (int) $keyword,
			'type'  => 'multi',
			'field' => '_bth_related_activity',
			'value' => $values,
		);
		$new = (int) $row['target'];
		foreach ( $targets as $target ) {
			$word = strtok( (string) get_post_field( 'post_name', $target ), '-' ); // "canal" of canal-boat-race.
			if ( $target !== (int) $row['target'] && '' !== $word && false !== strpos( (string) get_post_field( 'post_name', $keyword ), $word ) ) {
				$new = $target;
			}
		}
		delete_post_meta( $keyword, '_bth_related_activity', $id );
		if ( ! in_array( $new, $values, true ) ) {
			add_post_meta( $keyword, '_bth_related_activity', $new );
		}
		/* translators: 1: keyword page, 2: new activity page. */
		$lines[] = sprintf( __( '%1$s: related activity → %2$s.', 'bth' ), get_the_title( $keyword ), get_the_title( $new ) );
	}
	$backup[] = array(
		'id'    => $id,
		'type'  => 'status',
		'field' => 'post_status',
		'value' => get_post_status( $id ),
	);
	wp_update_post(
		array(
			'ID'          => $id,
			'post_status' => 'draft',
		)
	);
	$to = bth_redirect_path( get_permalink( (int) $row['target'] ) );
	if ( $path !== $to && bth_redirect_map_add( $path, $to ) ) {
		$backup[] = array(
			'id'   => $id,
			'type' => 'redirect',
			'from' => $path,
		);
		/* translators: 1: old path, 2: new path. */
		$lines[] = sprintf( __( '301: %1$s → %2$s', 'bth' ), $path, $to );
	}
	return $lines;
}

/**
 * Undo of the last Apply.
 *
 * @return string[]
 */
function bth_data_update_undo() {
	$run = get_option( BTH_DATA_UPDATE_RUNS );
	if ( ! $run || empty( $run['changes'] ) ) {
		return array( __( 'Nothing to undo.', 'bth' ) );
	}
	foreach ( array_reverse( $run['changes'] ) as $change ) {
		$id = (int) $change['id'];
		if ( ! get_post( $id ) ) {
			continue;
		}
		if ( 'redirect' === $change['type'] ) {
			bth_redirect_map_remove( $change['from'] );
			continue;
		}
		if ( 'status' === $change['type'] ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $change['value'],
				)
			);
			continue;
		}
		if ( 'multi' === $change['type'] ) {
			delete_post_meta( $id, $change['field'] );
			foreach ( (array) $change['value'] as $value ) {
				add_post_meta( $id, $change['field'], $value );
			}
			continue;
		}
		if ( in_array( $change['type'], array( 'title', 'slug' ), true ) ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'              => $id,
						$change['field'] => $change['value'],
					)
				)
			);
			continue;
		}
		if ( 'meta' === $change['type'] ) {
			if ( $change['exists'] ) {
				update_post_meta( $id, $change['field'], wp_slash( $change['value'] ) );
			} else {
				delete_post_meta( $id, $change['field'] );
			}
		} else {
			wp_update_post(
				array(
					'ID'              => $id,
					$change['field'] => (int) $change['value'],
				)
			);
		}
	}
	delete_option( BTH_DATA_UPDATE_RUNS );
	/* translators: %d: changes. */
	return array( sprintf( _n( '%d change put back.', '%d changes put back.', count( $run['changes'] ), 'bth' ), count( $run['changes'] ) ), bth_purge_caches_line() );
}

/**
 * Handles the buttons: [report lines, show the plan].
 *
 * @return array{0:string[],1:bool}
 */
function bth_data_update_handle() {
	if ( isset( $_POST['bth_upd_preview'] ) ) {
		check_admin_referer( 'bth_data_update', 'bth_upd_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_upd_apply'] ) ) {
		check_admin_referer( 'bth_data_update', 'bth_upd_nonce' );
		$keys = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['bth_upd'] ?? array() ) );
		return array( $keys ? bth_data_update_apply( $keys ) : array( __( 'No row ticked: nothing was done.', 'bth' ) ), true );
	}
	if ( isset( $_POST['bth_upd_undo'] ) ) {
		check_admin_referer( 'bth_data_update', 'bth_upd_nonce' );
		return array( bth_data_update_undo(), true );
	}
	return array( array(), false );
}

/**
 * The section.
 *
 * @param string[] $lines Report lines.
 * @param bool     $show  Show the plan.
 */
function bth_data_update_section( $lines, $show ) {
	?>
	<hr>
	<h2 id="bth-update"><?php esc_html_e( 'b2) Update pages from data', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'After the data changed: moves an activity to its new category, sets the menu order, and updates the box texts that differ from the data (old → new). Prices: b). The page text is never touched. Every change is ticked: untick what you edited on purpose. Undo puts back what the last Apply changed.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-update">
		<?php wp_nonce_field( 'bth_data_update', 'bth_upd_nonce' ); ?>
		<?php if ( $show ) : ?>
			<?php $plan = bth_data_update_plan(); ?>
			<?php if ( $plan['missing'] ) : ?>
				<div class="notice notice-warning inline"><p>
					<?php
					/* translators: %s: categories. */
					echo esc_html( sprintf( __( 'No page yet for: %s. Create it with a) (Preview → Apply) first, then come back here to move its activities.', 'bth' ), implode( ', ', $plan['missing'] ) ) );
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( $plan['rows'] ) : ?>
				<table class="widefat striped">
					<thead><tr><td class="check-column"><input type="checkbox" checked onclick="document.querySelectorAll('.bth-upd-row').forEach(function(c){c.checked=this.checked}.bind(this))"></td><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Field', 'bth' ); ?></th><th><?php esc_html_e( 'Now', 'bth' ); ?></th><th><?php esc_html_e( 'From the data', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $plan['rows'] as $key => $row ) : ?>
							<tr>
								<th scope="row" class="check-column"><input class="bth-upd-row" type="checkbox" name="bth_upd[]" value="<?php echo esc_attr( $key ); ?>" checked></th>
								<td><a href="<?php echo esc_url( get_edit_post_link( $row['page']->ID ) ); ?>"><?php echo esc_html( get_the_title( $row['page'] ) ); ?></a></td>
								<td><?php echo esc_html( $row['label'] ); ?></td>
								<td><pre style="margin:0;white-space:pre-wrap;max-width:420px"><?php echo esc_html( '' !== $row['old'] ? $row['old'] : '—' ); ?></pre></td>
								<td><pre style="margin:0;white-space:pre-wrap;max-width:420px"><strong><?php echo esc_html( '' !== $row['new'] ? $row['new'] : '—' ); ?></strong></pre></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply the ticked changes', 'bth' ), 'primary', 'bth_upd_apply', false ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'The pages already match the data.', 'bth' ); ?></strong></p>
			<?php endif; ?>
		<?php else : ?>
			<?php submit_button( __( 'Preview changes', 'bth' ), 'secondary', 'bth_upd_preview', false ); ?>
		<?php endif; ?>
		<?php if ( get_option( BTH_DATA_UPDATE_RUNS ) ) : ?>
			<?php submit_button( __( 'Undo last update', 'bth' ), 'secondary', 'bth_upd_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back what the last update changed?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}

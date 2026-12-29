<?php
/**
 * Tools > "BTH import": creates the category and activity pages from the
 * price sheet data, refreshes their prices, and holds the admin tools.
 *
 * Data: data/bth-activities.json (a copy of the price sheet extract:
 * categories, activities, versions and price tiers; prices are never typed
 * anywhere else) and data/bth-texts.json (the page texts: the sheet
 * descriptions rewritten in short plain English, plus the design's
 * taglines, card and menu texts).
 *
 * a) "Create activity pages from data": Preview lists what would happen,
 *    then Apply creates the 5 category pages ("Category page" template)
 *    and the activity pages as their children (/amazing-race/ultimate-
 *    trail/, "Activity page" template, Activity box filled). A page whose
 *    slug already exists (an old Elementor page…) is never touched: it is
 *    skipped and listed, and so are the activities of a skipped category.
 *    Activities marked "pending" get their page with "Ask for a quote" and
 *    no prices. "Undo last import" moves the pages of the last Apply to the
 *    trash.
 * b) "Update prices from data": only the price tiers of the versions are
 *    refreshed (matched by version label); nothing else changes. Preview
 *    first, Apply, then Undo puts the old tiers back.
 *
 * b2) "Update pages from data" (inc/data-update.php): moves, menu order
 *    and box texts of the pages already made, after the data changed.
 * "Fill content from TB templates" (inc/content-fill.php), "SEO titles for
 * new pages" (inc/seo-new.php), "Fill missing featured images"
 * (inc/featured-images.php).
 *
 * Then: Hubs report (inc/keyword-box.php), Old pages plan
 * (inc/old-pages.php), Elementor converter, Elementor leftovers check,
 * Pages audit (+ Tracking check, links to redirected URLs), Launch
 * redirects, SEO titles, Text fixes.
 *
 * Admins only (manage_options), nonce-protected, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: IDs of the pages created by the last import (for Undo). */
define( 'BTH_IMPORT_LAST', 'bth_import_last' );

/** Option: the versions of the pages before the last price update (for Undo). */
define( 'BTH_PRICES_BACKUP', 'bth_prices_backup' );

/**
 * The import data: the price sheet extract and the page texts, merged.
 *
 * @return array{source:string,categories:array,activities:array,texts:array}|null Null when the data file is missing.
 */
function bth_import_data() {
	static $data = false;
	if ( false !== $data ) {
		return $data;
	}
	$read  = static function ( $file ) {
		$path = BTH_DIR . '/data/' . $file;
		$json = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- theme file.
		return is_array( $json ) ? $json : null;
	};
	$sheet = $read( 'bth-activities.json' );
	$texts = $read( 'bth-texts.json' );
	if ( ! $sheet || empty( $sheet['activities'] ) ) {
		$data = null;
		return $data;
	}
	$data = array(
		'source'     => (string) ( $sheet['source'] ?? '' ),
		'categories' => (array) ( $sheet['categories'] ?? array() ),
		'activities' => (array) $sheet['activities'],
		'retired'    => (array) ( $sheet['retired'] ?? array() ), // Pages split / replaced: b2 sets them to Draft with a 301.
		'texts'      => $texts ? $texts : array(),
	);
	return $data;
}

/**
 * Pages with a slug (any parent, any status but trash).
 *
 * @param string $slug Slug.
 * @return WP_Post[]
 */
function bth_import_pages_with_slug( $slug ) {
	return get_posts(
		array(
			'post_type'      => 'page',
			'name'           => $slug,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	);
}

/**
 * The page this import made for a slug, or null. A category and an
 * activity can share a slug (was /detective-hunt/detective-hunt/): the
 * template tells them apart.
 *
 * @param string $slug     Slug.
 * @param string $template Template file.
 * @return WP_Post|null
 */
function bth_import_our_page( $slug, $template ) {
	foreach ( bth_import_pages_with_slug( $slug ) as $page ) {
		if ( get_post_meta( $page->ID, '_bth_import', true ) && get_page_template_slug( $page ) === $template ) {
			return $page;
		}
	}
	// A renamed activity ("renamed_from" in the data): its page under the old slug, until b2) renames it.
	if ( BTH_ACTIVITY_TEMPLATE === $template ) {
		$data = bth_import_data();
		foreach ( $data ? $data['activities'] : array() as $act ) {
			if ( $act['slug'] === $slug && ! empty( $act['renamed_from'] ) && $act['renamed_from'] !== $slug ) {
				return bth_import_our_page( (string) $act['renamed_from'], $template );
			}
		}
	}
	return null;
}

/**
 * Pages with a slug that this import did not make (old pages: never
 * touched, the row is skipped).
 *
 * @param string $slug Slug.
 * @return WP_Post[]
 */
function bth_import_other_pages( $slug ) {
	return array_values(
		array_filter(
			bth_import_pages_with_slug( $slug ),
			static function ( $page ) {
				return ! get_post_meta( $page->ID, '_bth_import', true );
			}
		)
	);
}

/**
 * "Full Day (4-5 hours)" → "Full day (4–5 hours)", "2H to 2.5H" →
 * "2–2.5 hours", "1 H" → "1 hour" (used when the texts file has no length).
 *
 * @param string $text Sheet length.
 * @return string
 */
function bth_import_duration( $text ) {
	$text = trim( (string) $text );
	$text = preg_replace( '/(\d(?:\.\d)?)\s*H\s*to\s*(\d(?:\.\d)?)\s*H\b/i', '$1–$2 hours', $text );
	$text = preg_replace( '/^1\s*H$/i', '1 hour', $text );
	$text = preg_replace( '/^(\d+(?:\.\d)?)\s*H$/i', '$1 hours', $text );
	$text = preg_replace( '/(\d)\s*-\s*(\d)/', '$1–$2', $text );
	return str_replace( array( 'Full Day', 'Half Day', 'Hours' ), array( 'Full day', 'Half day', 'hours' ), $text );
}

/**
 * A sheet description as plain text, when the texts file has none: spaces
 * cleaned, a full stop at the end.
 *
 * @param string $text Sheet text.
 * @return string
 */
function bth_import_plain( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
	if ( '' === $text ) {
		return '';
	}
	$text = ucfirst( $text );
	return preg_match( '/[.!?]$/u', $text ) ? $text : $text . '.';
}

/**
 * "Question\nAnswer" blocks for a Questions field.
 *
 * @param array $items [question, answer] pairs.
 * @return string
 */
function bth_import_faq_text( $items ) {
	$blocks = array();
	foreach ( (array) $items as $item ) {
		$blocks[] = trim( (string) ( $item[0] ?? '' ) ) . "\n" . trim( (string) ( $item[1] ?? '' ) );
	}
	return implode( "\n\n", $blocks );
}

/**
 * The plan: what Apply would do, row by row (categories first).
 *
 * @return array<int,array{kind:string,slug:string,title:string,category:string,action:string,note:string,pages:WP_Post[]}>
 */
function bth_import_plan() {
	$data = bth_import_data();
	if ( ! $data ) {
		return array();
	}
	$rows       = array();
	$cat_action = array();
	$cat_pages  = array(); // Old pages a category row would take over.
	foreach ( $data['categories'] as $cat ) {
		$slug   = (string) $cat['slug'];
		$ours   = bth_import_our_page( $slug, BTH_CATEGORY_TEMPLATE );
		$pages  = bth_import_other_pages( $slug );
		$action = $ours ? 'ours' : ( $pages ? 'skip' : 'create' );

		$cat_action[ $slug ] = $action;
		if ( 'skip' === $action ) {
			$cat_pages = array_merge( $cat_pages, wp_list_pluck( $pages, 'ID' ) );
		}
		$rows[]              = array(
			'kind'     => 'category',
			'slug'     => $slug,
			'title'    => (string) $cat['title'],
			'category' => '',
			'action'   => $action,
			'note'     => (string) ( $cat['note'] ?? '' ),
			'pages'    => $ours ? array( $ours ) : $pages,
		);
	}
	foreach ( $data['activities'] as $act ) {
		$slug  = (string) $act['slug'];
		$cat   = (string) $act['category'];
		$ours  = bth_import_our_page( $slug, BTH_ACTIVITY_TEMPLATE );
		// A category and an activity can share a slug (detective-hunt): the
		// old category page belongs to the category row.
		$pages = array_values(
			array_filter(
				bth_import_other_pages( $slug ),
				static function ( $page ) use ( $cat_pages ) {
					return ! in_array( (int) $page->ID, array_map( 'intval', $cat_pages ), true );
				}
			)
		);
		if ( $ours ) {
			$action = 'ours';
		} elseif ( $pages ) {
			$action = 'skip';
		} elseif ( ! isset( $cat_action[ $cat ] ) || 'skip' === $cat_action[ $cat ] ) {
			$action = 'skip-parent';
		} else {
			$action = 'create';
		}
		$notes = array();
		$home  = $ours ? bth_import_our_page( $cat, BTH_CATEGORY_TEMPLATE ) : null;
		if ( $home && (int) $ours->post_parent !== (int) $home->ID ) {
			$notes[] = __( 'its category changed: b2) "Update pages from data" moves it', 'bth' );
		}
		if ( $ours && $ours->post_name !== $slug ) {
			/* translators: %s: old slug. */
			$notes[] = sprintf( __( 'renamed (now "%s"): b2) "Update pages from data" renames it, with a 301 from the old URL', 'bth' ), $ours->post_name );
		}
		if ( ! empty( $act['pending'] ) ) {
			$notes[] = __( 'pending: page with "Ask for a quote", no prices', 'bth' );
		}
		foreach ( (array) ( $act['versions'] ?? array() ) as $version ) {
			if ( ! empty( $version['check'] ) ) {
				$notes[] = (string) $version['check'];
			}
		}
		$rows[] = array(
			'kind'     => 'activity',
			'slug'     => $slug,
			'title'    => (string) $act['title'],
			'category' => $cat,
			'action'   => $action,
			'note'     => implode( ' · ', $notes ),
			'pages'    => $ours ? array( $ours ) : $pages,
		);
	}
	return $rows;
}

/**
 * Activity box values of an activity of the data.
 *
 * @param array $act  Activity (sheet).
 * @param array $data Import data.
 * @return array<string,mixed> Meta key => value.
 */
function bth_import_activity_meta( $act, $data ) {
	$texts    = (array) ( $data['texts']['activities'][ $act['slug'] ] ?? array() );
	$hotel    = (string) ( $data['texts']['meeting_hotel'] ?? '' );
	$versions = array();
	$groups   = array();
	$checks   = array();
	foreach ( (array) ( $act['versions'] ?? array() ) as $version ) {
		$label = trim( (string) ( $version['label'] ?? '' ) );
		if ( '' === $label ) {
			continue;
		}
		$text  = (array) ( $texts['versions'][ $label ] ?? array() );
		$tiers = array();
		foreach ( (array) ( $version['tiers'] ?? array() ) as $tier ) {
			$tiers[] = array(
				'group' => (string) $tier['group'],
				'price' => (float) ( $tier['price_thb'] ?? 0 ),
			);
			$groups  = array_merge( $groups, bth_group_numbers( (string) $tier['group'] ) );
		}
		if ( ! empty( $version['check'] ) ) {
			$checks[] = $label . ': ' . $version['check'];
		}
		$versions[] = array(
			'label'       => $label,
			'duration'    => (string) ( $text['duration'] ?? bth_import_duration( $version['duration'] ?? '' ) ),
			'area'        => (string) ( $text['area'] ?? ( $version['area'] ?? '' ) ),
			'description' => (string) ( $text['description'] ?? bth_import_plain( $version['description_from_sheet'] ?? '' ) ),
			'highlights'  => implode( "\n", (array) ( $text['highlights'] ?? array() ) ),
			'menu_name'   => (string) ( $text['menu_name'] ?? '' ),
			'menu_meta'   => (string) ( $text['menu_meta'] ?? '' ),
			'video'       => bth_youtube_id( (string) ( $version['video'] ?? '' ) ),
			'tiers'       => $tiers,
		);
	}
	$faq = (array) ( $data['texts']['activity_faq'] ?? array() );
	foreach ( $faq as $i => $item ) {
		$faq[ $i ][1] = str_replace( array( '{min}', '{rain}' ), array( $groups ? (string) min( $groups ) : '[MIN GROUP]', bth_import_rain( $data, (string) $act['category'] ) ), (string) $item[1] );
	}
	$pending = ! empty( $act['pending'] ) || ! $versions;
	if ( $pending ) {
		// No prices on the page: no "Can we see the full prices?".
		$faq = array_values(
			array_filter(
				$faq,
				static function ( $item ) {
					return ! preg_match( bth_shared_faq( '' )['prices']['match'], (string) $item[0] );
				}
			)
		);
	}
	return array(
		'_bth_tagline'       => (string) ( $texts['tagline'] ?? '' ),
		'_bth_area'          => (string) ( $texts['area'] ?? '' ),
		'_bth_group'         => (string) ( $texts['group'] ?? '' ),
		'_bth_meeting'       => str_replace( '{hotel}', $hotel, (string) ( $texts['meeting'] ?? '' ) ),
		'_bth_highlights'    => implode( "\n", (array) ( $texts['highlights'] ?? array() ) ),
		'_bth_know'          => implode( "\n", (array) ( $texts['know'] ?? array() ) ),
		'_bth_card'          => (string) ( $texts['card'] ?? '' ),
		'_bth_menu_meta'     => (string) ( $texts['menu_meta'] ?? '' ),
		'_bth_menu_name'     => (string) ( $texts['menu_name'] ?? '' ),
		'_bth_menu_column'   => (string) ( $texts['menu_column'] ?? '' ),
		'_bth_menu_versions' => empty( $texts['menu_versions'] ) ? '' : '1',
		'_bth_faq'           => bth_import_faq_text( $faq ),
		'_bth_pending'       => $pending ? '1' : '',
		'_bth_versions'      => $versions,
		'_bth_video'         => bth_youtube_id( (string) ( $act['video'] ?? '' ) ),
		'_bth_length'        => (string) ( $texts['length'] ?? '' ),
		'_bth_check'         => implode( ' · ', $checks ),
	);
}

/**
 * The answer to the rain question for a category ("faq_rain" of the texts
 * file; its "default" for a category without one).
 *
 * @param array  $data     Import data.
 * @param string $category Category slug.
 * @return string
 */
function bth_import_rain( $data, $category ) {
	$rain = (array) ( $data['texts']['faq_rain'] ?? array() );
	return (string) ( $rain[ $category ] ?? ( $rain['default'] ?? '[Answer from Ben]' ) );
}

/**
 * Category box values of a category of the data.
 *
 * @param array $cat  Category (sheet).
 * @param array $data Import data.
 * @return array<string,mixed> Meta key => value.
 */
function bth_import_category_meta( $cat, $data ) {
	$texts = (array) ( $data['texts']['categories'][ $cat['slug'] ] ?? array() );
	$faq   = (array) ( $data['texts']['category_faq'] ?? array() );
	foreach ( $faq as $i => $item ) {
		$faq[ $i ][1] = str_replace( '{rain}', bth_import_rain( $data, (string) $cat['slug'] ), (string) $item[1] );
	}
	return array(
		'_bth_cat_h1'         => (string) ( $texts['h1'] ?? '' ),
		'_bth_cat_intro'      => (string) ( $texts['intro'] ?? '' ),
		'_bth_cat_facts'      => implode( "\n", (array) ( $texts['facts'] ?? array() ) ),
		'_bth_cat_card'       => (string) ( $texts['card'] ?? '' ),
		'_bth_cat_count_word' => (string) ( $texts['count_word'] ?? '' ),
		'_bth_cat_all_label'  => (string) ( $texts['all_label'] ?? '' ),
		'_bth_faq'            => bth_import_faq_text( $faq ),
	);
}

/**
 * Creates one page with its template and box values.
 *
 * @param string $title    Title.
 * @param string $slug     Slug.
 * @param int    $parent   Parent page ID.
 * @param string $template Template file.
 * @param int    $order    Menu order.
 * @param string $status   publish|draft.
 * @param array  $meta     Meta key => value.
 * @return int|WP_Error Page ID.
 */
function bth_import_create_page( $title, $slug, $parent, $template, $order, $status, $meta ) {
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_parent'  => $parent,
				'post_status'  => $status,
				'post_content' => '',
				'menu_order'   => $order,
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	update_post_meta( $id, '_wp_page_template', $template );
	update_post_meta( $id, '_bth_import', '1' );
	update_post_meta( $id, '_bth_slug', $slug );
	foreach ( $meta as $key => $value ) {
		if ( '' !== $value && array() !== $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
	}
	return $id;
}

/**
 * Applies the plan: creates the pages marked "create".
 *
 * @param string     $status  publish|draft.
 * @param array|null $created Filled with the IDs of the created pages.
 * @param bool       $record  Keep them for "Undo last import" (the take-over
 *                            run keeps its own undo instead).
 * @return string[] Result lines.
 */
function bth_import_apply( $status, &$created = null, $record = true ) {
	$data = bth_import_data();
	if ( ! $data ) {
		return array( __( 'data/bth-activities.json is missing or not valid: nothing was done.', 'bth' ) );
	}
	$status  = 'draft' === $status ? 'draft' : 'publish';
	$plan    = bth_import_plan();
	$actions = array();
	foreach ( $plan as $row ) {
		$actions[ $row['kind'] . ':' . $row['slug'] ] = $row;
	}
	$lines   = array();
	$created = array();
	$cat_ids = array();

	// 1. Categories.
	foreach ( $data['categories'] as $i => $cat ) {
		$row  = $actions[ 'category:' . $cat['slug'] ];
		$ours = 'ours' === $row['action'] ? $row['pages'][0] : null;
		if ( $ours ) {
			$cat_ids[ $cat['slug'] ] = (int) $ours->ID;
			continue;
		}
		if ( 'create' !== $row['action'] ) {
			continue;
		}
		$texts = (array) ( $data['texts']['categories'][ $cat['slug'] ] ?? array() );
		$id    = bth_import_create_page( (string) $cat['title'], (string) $cat['slug'], 0, BTH_CATEGORY_TEMPLATE, (int) ( $texts['order'] ?? $i + 1 ), $status, bth_import_category_meta( $cat, $data ) );
		if ( is_wp_error( $id ) ) {
			/* translators: 1: page, 2: error. */
			$lines[] = sprintf( __( '%1$s: not created (%2$s).', 'bth' ), $cat['title'], $id->get_error_message() );
			continue;
		}
		$created[]               = $id;
		$cat_ids[ $cat['slug'] ] = $id;
		$lines[]                 = bth_import_created_line( $id, (string) $cat['slug'] );
	}

	// 2. Activities, as children of their category.
	$also = array();
	foreach ( $data['categories'] as $cat ) {
		foreach ( (array) ( $cat['also_lists'] ?? array() ) as $slug ) {
			$also[ $slug ][] = (string) $cat['slug'];
		}
	}
	foreach ( $data['activities'] as $i => $act ) {
		$row = $actions[ 'activity:' . $act['slug'] ];
		if ( 'create' !== $row['action'] || empty( $cat_ids[ $act['category'] ] ) ) {
			continue;
		}
		$texts = (array) ( $data['texts']['activities'][ $act['slug'] ] ?? array() );
		$meta  = bth_import_activity_meta( $act, $data );
		// "Also list in": the texts file, and a category's "also_lists".
		$in = array();
		foreach ( array_merge( (array) ( $texts['also_in'] ?? array() ), $also[ $act['slug'] ] ?? array() ) as $slug ) {
			if ( $slug !== $act['category'] && ! empty( $cat_ids[ $slug ] ) ) {
				$in[] = (int) $cat_ids[ $slug ];
			}
		}
		$meta['_bth_also_in'] = array_values( array_unique( $in ) );
		if ( ! empty( $act['listed_in'] ) && ! empty( $cat_ids[ $act['listed_in'] ] ) && $act['listed_in'] !== $act['category'] ) {
			$meta['_bth_listed_in'] = (int) $cat_ids[ $act['listed_in'] ];
		}
		$id                   = bth_import_create_page( (string) $act['title'], (string) $act['slug'], (int) $cat_ids[ $act['category'] ], BTH_ACTIVITY_TEMPLATE, (int) ( $texts['order'] ?? $i + 1 ), $status, $meta );
		if ( is_wp_error( $id ) ) {
			/* translators: 1: page, 2: error. */
			$lines[] = sprintf( __( '%1$s: not created (%2$s).', 'bth' ), $act['title'], $id->get_error_message() );
			continue;
		}
		$created[] = $id;
		$lines[]   = bth_import_created_line( $id, (string) $act['slug'] );
	}

	bth_import_refresh_also_in( $data );
	if ( $created && $record ) {
		update_option(
			BTH_IMPORT_LAST,
			array(
				'time' => time(),
				'ids'  => $created,
			),
			false
		);
	}
	/* translators: %d: pages. */
	array_unshift( $lines, sprintf( _n( '%d page created.', '%d pages created.', count( $created ), 'bth' ), count( $created ) ) );
	return $lines;
}

/**
 * "Also list in" of the activity pages made by the import: adds the
 * categories the data asks for that exist now (Night Trail is created
 * before Amazing Race when that one was taken over later). Only adds; a
 * category ticked by hand stays.
 *
 * @param array $data Import data.
 */
function bth_import_refresh_also_in( $data ) {
	$cat_ids = array();
	$also    = array();
	foreach ( $data['categories'] as $cat ) {
		$page = bth_import_our_page( (string) $cat['slug'], BTH_CATEGORY_TEMPLATE );
		if ( $page ) {
			$cat_ids[ (string) $cat['slug'] ] = (int) $page->ID;
		}
		foreach ( (array) ( $cat['also_lists'] ?? array() ) as $slug ) {
			$also[ $slug ][] = (string) $cat['slug'];
		}
	}
	foreach ( $data['activities'] as $act ) {
		$slug  = (string) $act['slug'];
		$texts = (array) ( $data['texts']['activities'][ $slug ] ?? array() );
		$want  = array();
		foreach ( array_merge( (array) ( $texts['also_in'] ?? array() ), $also[ $slug ] ?? array() ) as $other ) {
			if ( $other !== $act['category'] && ! empty( $cat_ids[ $other ] ) ) {
				$want[] = $cat_ids[ $other ];
			}
		}
		$page = $want ? bth_import_our_page( $slug, BTH_ACTIVITY_TEMPLATE ) : null;
		if ( ! $page ) {
			continue;
		}
		$have = array_map( 'intval', (array) get_post_meta( $page->ID, '_bth_also_in', true ) );
		$new  = array_values( array_unique( array_merge( array_filter( $have ), $want ) ) );
		if ( array_diff( $new, $have ) ) {
			update_post_meta( $page->ID, '_bth_also_in', array_values( array_diff( $new, array( (int) $page->post_parent ) ) ) );
		}
	}
}

/**
 * "Ultimate Trail: created, /amazing-race/ultimate-trail/" (with a warning
 * when WordPress changed the slug).
 *
 * @param int    $id   Page ID.
 * @param string $slug Wanted slug.
 * @return string
 */
function bth_import_created_line( $id, $slug ) {
	$line = sprintf( /* translators: 1: page, 2: path. */ __( '%1$s: created, %2$s', 'bth' ), get_the_title( $id ), wp_make_link_relative( get_permalink( $id ) ) );
	if ( get_post_field( 'post_name', $id ) !== $slug ) {
		/* translators: %s: slug. */
		$line .= ' ' . sprintf( __( '(WordPress changed the slug: "%s" is used by something else, check it)', 'bth' ), $slug );
	}
	return $line;
}

/**
 * Undo of the last import: its pages go to the trash (only pages this
 * import made, not changed since… a page edited since is still trashed:
 * it can be restored from Pages → Trash).
 *
 * @return string
 */
function bth_import_undo() {
	$last = get_option( BTH_IMPORT_LAST );
	if ( ! is_array( $last ) || empty( $last['ids'] ) ) {
		return __( 'Nothing to undo.', 'bth' );
	}
	$done = 0;
	foreach ( array_reverse( (array) $last['ids'] ) as $id ) {
		if ( get_post( $id ) && get_post_meta( $id, '_bth_import', true ) && wp_trash_post( $id ) ) {
			++$done;
		}
	}
	delete_option( BTH_IMPORT_LAST );
	/* translators: %d: pages. */
	return sprintf( _n( '%d page of the last import moved to the trash (Pages → Trash to restore it).', '%d pages of the last import moved to the trash (Pages → Trash to restore them).', $done, 'bth' ), $done );
}

/**
 * The price plan: for each activity of the data with prices, its page and
 * the tiers that would change.
 *
 * @return array<int,array{slug:string,title:string,page:?WP_Post,changes:array,missing:string[],note:string}>
 */
function bth_prices_plan() {
	$data = bth_import_data();
	$rows = array();
	if ( ! $data ) {
		return $rows;
	}
	foreach ( $data['activities'] as $act ) {
		$slug = (string) $act['slug'];
		$page = bth_import_our_page( $slug, BTH_ACTIVITY_TEMPLATE );
		if ( ! $page ) {
			foreach ( bth_import_pages_with_slug( $slug ) as $candidate ) {
				if ( bth_is_activity_page( $candidate ) ) {
					$page = $candidate;
					break;
				}
			}
		}
		$row = array(
			'slug'    => $slug,
			'title'   => (string) $act['title'],
			'page'    => $page,
			'changes' => array(),
			'missing' => array(),
			'note'    => '',
		);
		if ( empty( $act['versions'] ) ) {
			$row['note'] = __( 'No prices in the data (pending).', 'bth' );
			$rows[]      = $row;
			continue;
		}
		if ( ! $page ) {
			$row['note'] = __( 'No activity page with this slug: run "Create activity pages" first.', 'bth' );
			$rows[]      = $row;
			continue;
		}
		$current = get_post_meta( $page->ID, '_bth_versions', true );
		$current = is_array( $current ) ? $current : array();
		foreach ( (array) $act['versions'] as $version ) {
			$label = trim( (string) ( $version['label'] ?? '' ) );
			$new   = array();
			foreach ( (array) ( $version['tiers'] ?? array() ) as $tier ) {
				$new[] = array(
					'group' => (string) $tier['group'],
					'price' => (float) ( $tier['price_thb'] ?? 0 ),
				);
			}
			$index = null;
			foreach ( $current as $i => $have ) {
				if ( strtolower( trim( (string) ( $have['label'] ?? '' ) ) ) === strtolower( $label ) ) {
					$index = $i;
					break;
				}
			}
			if ( null === $index ) {
				$row['missing'][] = $label;
				continue;
			}
			$old = bth_tiers_text( $current[ $index ]['tiers'] ?? array() );
			if ( $old !== bth_tiers_text( $new ) ) {
				$row['changes'][] = array(
					'index' => $index,
					'label' => $label,
					'old'   => $old,
					'new'   => bth_tiers_text( $new ),
					'tiers' => $new,
				);
			}
		}
		$rows[] = $row;
	}
	return $rows;
}

/**
 * Applies the price plan (only the tiers of the matched versions).
 *
 * @return string[] Result lines.
 */
function bth_prices_apply() {
	$backup = array();
	$lines  = array();
	foreach ( bth_prices_plan() as $row ) {
		if ( ! $row['page'] || ! $row['changes'] ) {
			continue;
		}
		$id       = (int) $row['page']->ID;
		$versions = get_post_meta( $id, '_bth_versions', true );
		$versions = is_array( $versions ) ? $versions : array();
		$backup[ $id ] = $versions;
		foreach ( $row['changes'] as $change ) {
			$versions[ $change['index'] ]['tiers'] = $change['tiers'];
		}
		update_post_meta( $id, '_bth_versions', wp_slash( $versions ) );
		/* translators: 1: page, 2: versions. */
		$lines[] = sprintf( __( '%1$s: new prices for %2$s.', 'bth' ), get_the_title( $id ), implode( ', ', wp_list_pluck( $row['changes'], 'label' ) ) );
	}
	if ( $backup ) {
		update_option( BTH_PRICES_BACKUP, $backup, false );
	}
	return $lines ? $lines : array( __( 'All prices are already the ones of the data: nothing was changed.', 'bth' ) );
}

/**
 * Puts back the versions from before the last price update.
 *
 * @return string
 */
function bth_prices_undo() {
	$backup = get_option( BTH_PRICES_BACKUP );
	if ( ! is_array( $backup ) || ! $backup ) {
		return __( 'Nothing to undo.', 'bth' );
	}
	foreach ( $backup as $id => $versions ) {
		if ( get_post( $id ) ) {
			update_post_meta( (int) $id, '_bth_versions', wp_slash( $versions ) );
		}
	}
	delete_option( BTH_PRICES_BACKUP );
	/* translators: %d: pages. */
	return sprintf( _n( 'The prices of %d page from before the last update are back.', 'The prices of %d pages from before the last update are back.', count( $backup ), 'bth' ), count( $backup ) );
}

/**
 * Clears the caches after a change (menu, cards and homepage stats are
 * built from the pages): the object cache, and Breeze (+ its Varnish
 * purge), WP Rocket, W3 Total Cache or LiteSpeed when they are active.
 *
 * @return string Result line.
 */
function bth_purge_caches_line() {
	$done = array();
	wp_cache_flush();
	$done[] = __( 'object cache', 'bth' );
	if ( has_action( 'breeze_clear_all_cache' ) ) {
		do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Breeze's hook.
		$done[] = 'Breeze';
	}
	if ( has_action( 'breeze_clear_varnish' ) ) {
		do_action( 'breeze_clear_varnish' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Breeze's hook.
		$done[] = 'Varnish';
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
		$done[] = 'WP Rocket';
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		$done[] = 'W3 Total Cache';
	}
	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- LiteSpeed's hook.
		$done[] = 'LiteSpeed';
	}
	/* translators: %s: list of caches. */
	$line = sprintf( __( 'Caches cleared: %s.', 'bth' ), implode( ', ', $done ) );
	if ( ! in_array( 'Varnish', $done, true ) ) {
		$line .= ' ' . __( 'Purge Varnish (Cloudways) and Cloudflare by hand if the site uses them.', 'bth' );
	}
	return $line;
}

add_action( 'admin_menu', 'bth_import_menu' );
/**
 * Adds Tools > BTH import.
 */
function bth_import_menu() {
	add_management_page( __( 'BTH import', 'bth' ), __( 'BTH import', 'bth' ), 'manage_options', 'bth-import', 'bth_import_page' );
}

/**
 * Prints the page links of a plan row.
 *
 * @param WP_Post[] $pages Pages.
 */
function bth_import_page_links( $pages ) {
	foreach ( $pages as $page ) {
		$template = get_page_template_slug( $page );
		printf(
			'<a href="%1$s">%2$s</a> <span class="description">(%3$s · %4$s · %5$s%6$s)</span><br>',
			esc_url( get_edit_post_link( $page->ID ) ),
			esc_html( get_the_title( $page ) ?: $page->post_name ),
			esc_html( get_permalink( $page ) ),
			esc_html( get_post_status_object( $page->post_status )->label ?? $page->post_status ),
			esc_html( $template ? bth_template_label( $template ) : __( 'default template', 'bth' ) ),
			function_exists( 'bth_takeover_has_elementor' ) && bth_takeover_has_elementor( $page->ID ) ? esc_html( ' · ' . __( 'Elementor data', 'bth' ) ) : ''
		);
	}
}

/**
 * The admin page.
 */
function bth_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'bth' ) );
	}
	$data         = bth_import_data();
	$import_lines = array();
	$show_plan    = false;
	if ( isset( $_POST['bth_import_preview'] ) ) {
		check_admin_referer( 'bth_import', 'bth_import_nonce' );
		$show_plan = true;
	}
	if ( isset( $_POST['bth_import_apply'] ) ) {
		check_admin_referer( 'bth_import', 'bth_import_nonce' );
		$import_lines   = bth_import_apply( sanitize_key( wp_unslash( $_POST['bth_import_status'] ?? 'publish' ) ) );
		$import_lines[] = bth_purge_caches_line();
		$show_plan      = true;
	}
	if ( isset( $_POST['bth_import_undo'] ) ) {
		check_admin_referer( 'bth_import', 'bth_import_nonce' );
		$import_lines = array( bth_import_undo(), bth_purge_caches_line() );
	}
	if ( isset( $_POST['bth_take_selected'] ) || isset( $_POST['bth_take_all'] ) ) {
		check_admin_referer( 'bth_import', 'bth_import_nonce' );
		$bth_keys     = isset( $_POST['bth_take_all'] ) ? array_keys( bth_takeover_rows() ) : array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['bth_take'] ?? array() ) );
		$import_lines = $bth_keys ? bth_takeover_apply( $bth_keys, sanitize_key( wp_unslash( $_POST['bth_import_status'] ?? 'publish' ) ) ) : array( __( 'No row ticked: nothing was done.', 'bth' ) );
		$show_plan    = true;
	}
	if ( isset( $_POST['bth_take_undo'] ) ) {
		check_admin_referer( 'bth_import', 'bth_import_nonce' );
		$import_lines = bth_takeover_undo();
		$show_plan    = true;
	}
	$price_lines = array();
	$show_prices = false;
	if ( isset( $_POST['bth_prices_preview'] ) ) {
		check_admin_referer( 'bth_prices', 'bth_prices_nonce' );
		$show_prices = true;
	}
	if ( isset( $_POST['bth_prices_apply'] ) ) {
		check_admin_referer( 'bth_prices', 'bth_prices_nonce' );
		$price_lines   = bth_prices_apply();
		$price_lines[] = bth_purge_caches_line();
		$show_prices   = true;
	}
	if ( isset( $_POST['bth_prices_undo'] ) ) {
		check_admin_referer( 'bth_prices', 'bth_prices_nonce' );
		$price_lines = array( bth_prices_undo(), bth_purge_caches_line() );
	}
	list( $upd_lines, $upd_show ) = bth_data_update_handle();
	list( $feat_lines, $feat_show ) = bth_featured_handle();
	list( $fill_lines, $fill_show ) = bth_fill_handle();
	$seonew_lines   = bth_seo_new_handle();
	list( $old_lines, $old_show ) = bth_oldpages_handle();
	list( $conv_lines, $conv_show ) = bth_convert_handle();
	$redirect_lines = bth_launch_redirects_handle();
	$seo_lines      = bth_seo_handle();
	list( $trim_lines, $trim_show ) = bth_meta_trim_handle();
	list( $seofix_lines, $seofix_show ) = bth_seo_fix_handle();
	$tf_lines       = bth_text_fix_handle();
	$audit          = null;
	if ( isset( $_POST['bth_audit_run'] ) ) {
		check_admin_referer( 'bth_pages_audit', 'bth_audit_nonce' );
		$audit = bth_pages_audit();
	}
	$elementor = null;
	if ( isset( $_POST['bth_elementor_run'] ) ) {
		check_admin_referer( 'bth_elementor_check', 'bth_elementor_nonce' );
		$elementor = bth_elementor_check();
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'BTH import', 'bth' ); ?></h1>
		<?php if ( ! $data ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'data/bth-activities.json is missing or not valid JSON.', 'bth' ); ?></p></div>
		<?php else : ?>
			<p class="description">
				<?php
				/* translators: 1: categories, 2: activities, 3: source. */
				echo esc_html( sprintf( __( 'Data: %1$d categories, %2$d activities. Source: %3$s', 'bth' ), count( $data['categories'] ), count( $data['activities'] ), $data['source'] ) );
				?>
			</p>
		<?php endif; ?>

		<h2 id="bth-import"><?php esc_html_e( 'a) Create activity pages from data', 'bth' ); ?></h2>
		<p><?php esc_html_e( 'Creates the category pages (Category page template) and the activity pages as their children (Activity page template), and fills the boxes: short plain-English texts, versions and prices. A page whose slug already exists (old Elementor pages…) is never touched by Apply: it is skipped and listed below, so you can decide. Pending activities get a page with "Ask for a quote" and no prices. Preview first; nothing changes until you click a button.', 'bth' ); ?></p>
		<p><?php esc_html_e( 'Take over: a ticked skipped page becomes the new page itself. It keeps its ID, date, author and text (same page: keeps its Google history); a category moves to the top level, an activity under its category, and a moved URL (and its child pages) gets a 301; title, template and box come from the data; Elementor stops rendering it. Everything is backed up first: "Undo last take-over" puts it all back. Then the activity pages of the taken-over categories are created as usual.', 'bth' ); ?></p>
		<?php if ( $import_lines ) : ?>
			<div class="notice notice-info inline">
				<?php foreach ( $import_lines as $bth_line ) : ?>
					<p><?php echo esc_html( $bth_line ); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<form method="post" action="#bth-import">
			<?php wp_nonce_field( 'bth_import', 'bth_import_nonce' ); ?>
			<?php if ( $show_plan && $data ) : ?>
				<?php
				$bth_plan  = bth_import_plan();
				$bth_count = count( wp_list_filter( $bth_plan, array( 'action' => 'create' ) ) );
				?>
				<?php
				$bth_takes = bth_takeover_rows( $bth_plan );
				bth_takeover_table( $bth_plan, $bth_takes );
				?>
				<?php if ( $bth_count || $bth_takes ) : ?>
					<p>
						<?php esc_html_e( 'Create new pages as:', 'bth' ); ?>
						<label><input type="radio" name="bth_import_status" value="publish" checked> <?php esc_html_e( 'Published', 'bth' ); ?></label>
						<label><input type="radio" name="bth_import_status" value="draft"> <?php esc_html_e( 'Drafts', 'bth' ); ?></label>
						<span class="description"><?php esc_html_e( '(a taken-over page keeps its own status)', 'bth' ); ?></span>
					</p>
					<p>
						<?php if ( $bth_count ) : ?>
							<?php /* translators: %d: pages. */ submit_button( sprintf( _n( 'Apply: create %d page', 'Apply: create %d pages', $bth_count, 'bth' ), $bth_count ), 'primary', 'bth_import_apply', false ); ?>
						<?php endif; ?>
						<?php if ( $bth_takes ) : ?>
							<?php submit_button( __( 'Take over selected', 'bth' ), 'secondary', 'bth_take_selected', false ); ?>
							<?php /* translators: %d: pages. */ submit_button( sprintf( __( 'Take over all skipped (%d)', 'bth' ), count( $bth_takes ) ), 'secondary', 'bth_take_all', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Take over every skipped old page? Each one is backed up first (Undo last take-over).', 'bth' ) ) . "');" ) ); ?>
						<?php endif; ?>
					</p>
				<?php else : ?>
					<p><strong><?php esc_html_e( 'Nothing to create or take over.', 'bth' ); ?></strong></p>
				<?php endif; ?>
			<?php else : ?>
				<?php submit_button( __( 'Preview', 'bth' ), 'secondary', 'bth_import_preview', false ); ?>
			<?php endif; ?>
			<?php if ( get_option( BTH_IMPORT_LAST ) ) : ?>
				<?php submit_button( __( 'Undo last import', 'bth' ), 'secondary', 'bth_import_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Move the pages of the last import to the trash?', 'bth' ) ) . "');" ) ); ?>
			<?php endif; ?>
			<?php if ( get_option( BTH_TAKEOVER_RUNS ) ) : ?>
				<?php submit_button( __( 'Undo last take-over', 'bth' ), 'secondary', 'bth_take_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put the pages of the last take-over back as they were, and move the pages it created to the trash?', 'bth' ) ) . "');" ) ); ?>
			<?php endif; ?>
		</form>

		<hr>
		<h2 id="bth-prices"><?php esc_html_e( 'b) Update prices from data', 'bth' ); ?></h2>
		<p><?php esc_html_e( 'Refreshes only the price tiers of each version (matched by version label) from data/bth-activities.json. Texts, versions and everything else stay as they are. Preview first.', 'bth' ); ?></p>
		<?php if ( $price_lines ) : ?>
			<div class="notice notice-info inline">
				<?php foreach ( $price_lines as $bth_line ) : ?>
					<p><?php echo esc_html( $bth_line ); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<form method="post" action="#bth-prices">
			<?php wp_nonce_field( 'bth_prices', 'bth_prices_nonce' ); ?>
			<?php if ( $show_prices && $data ) : ?>
				<?php
				$bth_prices  = bth_prices_plan();
				$bth_changed = array_filter(
					$bth_prices,
					static function ( $row ) {
						return (bool) $row['changes'];
					}
				);
				?>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Activity', 'bth' ); ?></th><th><?php esc_html_e( 'Version', 'bth' ); ?></th><th><?php esc_html_e( 'Now', 'bth' ); ?></th><th><?php esc_html_e( 'From the data', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $bth_prices as $bth_row ) : ?>
							<?php if ( ! $bth_row['changes'] ) : ?>
								<tr>
									<td><?php echo $bth_row['page'] ? '<a href="' . esc_url( get_edit_post_link( $bth_row['page']->ID ) ) . '">' . esc_html( $bth_row['title'] ) . '</a>' : esc_html( $bth_row['title'] ); ?></td>
									<td colspan="3">
										<?php echo esc_html( '' !== $bth_row['note'] ? $bth_row['note'] : __( 'No change', 'bth' ) ); ?>
										<?php if ( $bth_row['missing'] ) : ?>
											<br><span class="description"><?php /* translators: %s: versions. */ echo esc_html( sprintf( __( 'Versions in the data but not on the page (not added): %s', 'bth' ), implode( ', ', $bth_row['missing'] ) ) ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
								<?php continue; ?>
							<?php endif; ?>
							<?php foreach ( $bth_row['changes'] as $bth_change ) : ?>
								<tr>
									<td><a href="<?php echo esc_url( get_edit_post_link( $bth_row['page']->ID ) ); ?>"><?php echo esc_html( $bth_row['title'] ); ?></a></td>
									<td><?php echo esc_html( $bth_change['label'] ); ?></td>
									<td><pre style="margin:0"><?php echo esc_html( $bth_change['old'] ); ?></pre></td>
									<td><pre style="margin:0"><strong><?php echo esc_html( $bth_change['new'] ); ?></strong></pre></td>
								</tr>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( $bth_changed ) : ?>
					<p><?php submit_button( __( 'Apply: update these prices', 'bth' ), 'primary', 'bth_prices_apply', false ); ?></p>
				<?php else : ?>
					<p><strong><?php esc_html_e( 'All prices are already the ones of the data.', 'bth' ); ?></strong></p>
				<?php endif; ?>
			<?php else : ?>
				<?php submit_button( __( 'Preview price changes', 'bth' ), 'secondary', 'bth_prices_preview', false ); ?>
			<?php endif; ?>
			<?php if ( get_option( BTH_PRICES_BACKUP ) ) : ?>
				<?php submit_button( __( 'Undo last price update', 'bth' ), 'secondary', 'bth_prices_undo', false ); ?>
			<?php endif; ?>
		</form>

		<?php bth_data_update_section( $upd_lines, $upd_show ); ?>
		<?php bth_fill_section( $fill_lines, $fill_show ); ?>
		<?php bth_seo_new_section( $seonew_lines ); ?>
		<?php bth_featured_section( $feat_lines, $feat_show ); ?>
		<?php bth_hubs_report_section(); ?>
		<?php bth_layouts_check_section(); ?>
		<?php bth_oldpages_section( $old_lines, $old_show ); ?>
		<?php bth_convert_section( $conv_lines, $conv_show ); ?>
		<?php bth_elementor_check_section( $elementor ); ?>
		<?php bth_pages_audit_section( $audit ); ?>
		<?php bth_meta_trim_section( $trim_lines, $trim_show ); ?>
		<?php bth_seo_fix_section( $seofix_lines, $seofix_show ); ?>
		<?php bth_launch_redirects_section( $redirect_lines ); ?>
		<?php bth_seo_section( $seo_lines ); ?>
		<?php bth_text_fix_section( $tf_lines ); ?>
	</div>
	<?php
}

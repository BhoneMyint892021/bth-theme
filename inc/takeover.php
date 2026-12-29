<?php
/**
 * Tools > "BTH import" > "Take over": turns the old pages the import
 * skipped (an old Elementor page with the slug of a category or activity)
 * into the new pages, instead of leaving them out.
 *
 * For each ticked row (or "Take over all skipped"):
 * - the page keeps its ID (same page, keeps its Google history), its date,
 *   author, status and text; nothing is deleted;
 * - a category moves to the top level (/treasure-hunts/amazing-race/ →
 *   /amazing-race/), an activity under its category page; when the URL
 *   changes, the old URL of the page and of its child pages goes into the
 *   redirect map (inc/redirects.php: the site answers it with a 301, and
 *   "Launch redirects" can create it in the Redirection plugin);
 * - title = the data's title, template = Category page / Activity page,
 *   box filled from the data;
 * - Elementor stops rendering it: _elementor_edit_mode and _elementor_data
 *   leave the page (kept in the backup only);
 * - backup first, in one option, of the old title, text, parent, order,
 *   template and Elementor meta (_elementor_data, _elementor_edit_mode,
 *   _elementor_template_type, _elementor_page_settings).
 * Then the activity pages of the taken-over categories are created as
 * usual. "Undo last take-over" puts every page of the last run back as it
 * was (title, parent, template, Elementor meta, box removed), moves the
 * pages that run created to the trash and removes its redirects.
 *
 * Admins only (the BTH import page), nonce-protected.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: the take-over runs (backups), the last one is undone first. */
define( 'BTH_TAKEOVER_RUNS', 'bth_takeover_runs' );

/**
 * Elementor meta saved in the backup.
 *
 * @return string[]
 */
function bth_takeover_elementor_keys() {
	return array( '_elementor_data', '_elementor_edit_mode', '_elementor_template_type', '_elementor_page_settings' );
}

/**
 * Does a page hold Elementor data?
 *
 * @param int $id Page ID.
 * @return bool
 */
function bth_takeover_has_elementor( $id ) {
	return metadata_exists( 'post', $id, '_elementor_data' ) || 'builder' === get_post_meta( $id, '_elementor_edit_mode', true );
}

/**
 * The old page a skipped row takes over: published first, then (category)
 * a top-level one or (activity) one already under its category, then the
 * oldest.
 *
 * @param array $row       Plan row.
 * @param int   $parent_id The activity's category page (0 = none yet).
 * @return WP_Post|null
 */
function bth_takeover_candidate( $row, $parent_id = 0 ) {
	$pages = (array) $row['pages'];
	usort(
		$pages,
		static function ( $a, $b ) use ( $row, $parent_id ) {
			$score = static function ( $p ) use ( $row, $parent_id ) {
				$s = 'publish' === $p->post_status ? 0 : 10;
				if ( 'category' === $row['kind'] ) {
					$s += $p->post_parent ? 1 : 0;
				} else {
					$s += ( $parent_id && (int) $p->post_parent === $parent_id ) ? 0 : 1;
				}
				return $s;
			};
			return array( $score( $a ), $a->ID ) <=> array( $score( $b ), $b->ID );
		}
	);
	return $pages ? $pages[0] : null;
}

/**
 * The skipped rows, with what "Take over" would do: key "kind:slug" =>
 * page, current URL, new URL, template, status, Elementor, action.
 *
 * @param array|null $plan Import plan (null = now).
 * @return array<string,array>
 */
function bth_takeover_rows( $plan = null ) {
	$plan = null === $plan ? bth_import_plan() : $plan;
	$cats = array();
	foreach ( $plan as $row ) {
		if ( 'category' === $row['kind'] ) {
			$cats[ $row['slug'] ] = $row;
		}
	}
	$out = array();
	foreach ( $plan as $row ) {
		if ( 'skip' !== $row['action'] ) {
			continue;
		}
		$cat_row = 'activity' === $row['kind'] ? ( $cats[ $row['category'] ] ?? null ) : null;
		$cat_id  = $cat_row && 'ours' === $cat_row['action'] ? (int) $cat_row['pages'][0]->ID : 0;
		$page    = bth_takeover_candidate( $row, $cat_id );
		if ( ! $page ) {
			continue;
		}
		$needs = '';
		if ( 'category' === $row['kind'] ) {
			$new = home_url( '/' . $row['slug'] . '/' );
		} elseif ( $cat_id ) {
			$new = trailingslashit( get_permalink( $cat_id ) ) . $row['slug'] . '/';
		} else {
			$new   = home_url( '/' . $row['category'] . '/' . $row['slug'] . '/' );
			$needs = $cat_row && 'skip' === $cat_row['action'] ? $row['category'] : '';
		}
		$old      = get_permalink( $page );
		$moves    = bth_redirect_path( $old ) !== bth_redirect_path( $new );
		$template = get_page_template_slug( $page );
		$label    = 'category' === $row['kind'] ? __( 'Category page', 'bth' ) : __( 'Activity page', 'bth' );
		if ( $moves ) {
			/* translators: 1: template, 2: old path, 3: new path. */
			$action = sprintf( __( 'Take over as %1$s: moves %2$s → %3$s (301 added; child pages move too)', 'bth' ), $label, bth_redirect_path( $old ), bth_redirect_path( $new ) );
		} else {
			/* translators: 1: template, 2: path. */
			$action = sprintf( __( 'Take over as %1$s: same URL %2$s', 'bth' ), $label, bth_redirect_path( $old ) );
		}
		if ( '' !== $needs ) {
			/* translators: %s: category slug. */
			$action .= ' — ' . sprintf( __( 'only together with its category (%s)', 'bth' ), $needs );
		}
		if ( 'publish' !== $page->post_status ) {
			/* translators: %s: status. */
			$action .= ' — ' . sprintf( __( 'stays %s', 'bth' ), get_post_status_object( $page->post_status )->label ?? $page->post_status );
		}
		$out[ $row['kind'] . ':' . $row['slug'] ] = array(
			'row'       => $row,
			'page'      => $page,
			'old_url'   => $old,
			'new_url'   => $new,
			'moves'     => $moves,
			'template'  => $template ? bth_template_label( $template ) : __( 'default template', 'bth' ),
			'status'    => get_post_status_object( $page->post_status )->label ?? $page->post_status,
			'elementor' => bth_takeover_has_elementor( $page->ID ),
			'action'    => $action,
			'needs'     => $needs,
		);
	}
	return $out;
}

/**
 * The page and all its descendants (any status), for the redirects of a
 * move: ID => current URL.
 *
 * @param int $id Page ID.
 * @return array<int,string>
 */
function bth_takeover_family_urls( $id ) {
	$all  = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	);
	$urls = array( (int) $id => get_permalink( $id ) );
	foreach ( get_page_children( (int) $id, $all ) as $child ) {
		$urls[ (int) $child->ID ] = get_permalink( $child );
	}
	return $urls;
}

/**
 * Takes over one old page (see the file header).
 *
 * @param WP_Post $page     Old page.
 * @param string  $template BTH_CATEGORY_TEMPLATE or BTH_ACTIVITY_TEMPLATE.
 * @param string  $title    New title (the data's).
 * @param string  $slug     Data slug.
 * @param int     $parent   New parent (0 = top level).
 * @param int     $order    Menu order.
 * @param array   $meta     Box values.
 * @param array   $run      The run (backup, redirects), by reference.
 * @return string Result line.
 */
function bth_takeover_page( $page, $template, $title, $slug, $parent, $order, $meta, &$run ) {
	$id = (int) $page->ID;
	if ( ! isset( $run['pages'][ $id ] ) ) {
		$backup = array(
			'title'     => $page->post_title,
			'content'   => $page->post_content,
			'parent'    => (int) $page->post_parent,
			'order'     => (int) $page->menu_order,
			'template'  => (string) get_post_meta( $id, '_wp_page_template', true ),
			'elementor' => array(),
		);
		foreach ( bth_takeover_elementor_keys() as $key ) {
			$backup['elementor'][ $key ] = metadata_exists( 'post', $id, $key ) ? get_post_meta( $id, $key, true ) : null;
		}
		$run['pages'][ $id ] = $backup;
	}
	$urls = bth_takeover_family_urls( $id );

	// Template first: an old Elementor template that no longer exists would
	// make wp_update_post() refuse the save ("Invalid page template").
	update_post_meta( $id, '_wp_page_template', $template );
	$saved = wp_update_post(
		wp_slash(
			array(
				'ID'            => $id,
				'post_title'    => $title,
				'post_parent'   => $parent,
				'menu_order'    => $order,
				// Date and author stay as they are.
				'post_date'     => $page->post_date,
				'post_date_gmt' => $page->post_date_gmt,
				'edit_date'     => true,
				'post_author'   => $page->post_author,
			)
		),
		true
	);
	if ( is_wp_error( $saved ) ) {
		update_post_meta( $id, '_wp_page_template', $run['pages'][ $id ]['template'] );
		unset( $run['pages'][ $id ] );
		/* translators: 1: page, 2: error. */
		return sprintf( __( '%1$s: not taken over (%2$s).', 'bth' ), $page->post_title, $saved->get_error_message() );
	}

	// Elementor never renders it again (its data stays in the backup).
	delete_post_meta( $id, '_elementor_edit_mode' );
	delete_post_meta( $id, '_elementor_data' );

	update_post_meta( $id, '_bth_import', '1' );
	update_post_meta( $id, '_bth_takeover', '1' );
	update_post_meta( $id, '_bth_slug', $slug );
	foreach ( $meta as $key => $value ) {
		if ( '' !== $value && array() !== $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
	}
	clean_post_cache( $id );

	// The old URLs of the page and its child pages → their new URLs.
	$moved = 0;
	foreach ( $urls as $page_id => $old ) {
		clean_post_cache( $page_id );
		$new = get_permalink( $page_id );
		if ( bth_redirect_path( $old ) !== bth_redirect_path( $new ) ) {
			bth_redirect_map_add( $old, $new );
			$run['redirects'][] = bth_redirect_path( $old );
			++$moved;
		}
	}
	$line = sprintf( /* translators: 1: page, 2: path. */ __( '%1$s: taken over (same page ID), %2$s', 'bth' ), $title, wp_make_link_relative( get_permalink( $id ) ) );
	if ( $moved ) {
		/* translators: %d: number of redirects. */
		$line .= ' ' . sprintf( _n( '(%d old URL now redirects here)', '(%d old URLs now redirect, incl. child pages)', $moved, 'bth' ), $moved );
	}
	if ( get_post_field( 'post_name', $id ) !== $slug ) {
		/* translators: %s: slug. */
		$line .= ' ' . sprintf( __( '— its slug is not "%s", check it', 'bth' ), $slug );
	}
	return $line;
}

/**
 * Category page IDs made by the import (or taken over), by slug.
 *
 * @param array $data Import data.
 * @return array<string,int>
 */
function bth_takeover_category_ids( $data ) {
	$ids = array();
	foreach ( $data['categories'] as $cat ) {
		$page = bth_import_our_page( (string) $cat['slug'], BTH_CATEGORY_TEMPLATE );
		if ( $page ) {
			$ids[ (string) $cat['slug'] ] = (int) $page->ID;
		}
	}
	return $ids;
}

/**
 * Runs "Take over": the ticked rows, then the pages that can now be
 * created.
 *
 * @param string[] $keys   "category:amazing-race", "activity:ultimate-trail"…
 * @param string   $status publish|draft (pages created in the run).
 * @return string[] Result lines.
 */
function bth_takeover_apply( $keys, $status ) {
	$data = bth_import_data();
	if ( ! $data ) {
		return array( __( 'data/bth-activities.json is missing or not valid: nothing was done.', 'bth' ) );
	}
	$run   = array(
		'time'      => time(),
		'pages'     => array(),
		'created'   => array(),
		'redirects' => array(),
	);
	$lines = array();
	$cats  = array();
	$acts  = array();
	foreach ( $data['categories'] as $i => $cat ) {
		$cats[ (string) $cat['slug'] ] = array( $cat, $i );
	}
	foreach ( $data['activities'] as $i => $act ) {
		$acts[ (string) $act['slug'] ] = array( $act, $i );
	}
	$keys = array_values( array_unique( array_map( 'strval', (array) $keys ) ) );

	// 1. Categories (to the top level).
	$rows = bth_takeover_rows();
	foreach ( $keys as $key ) {
		if ( 0 !== strpos( $key, 'category:' ) || ! isset( $rows[ $key ] ) ) {
			continue;
		}
		list( $cat, $i ) = $cats[ $rows[ $key ]['row']['slug'] ];
		$texts           = (array) ( $data['texts']['categories'][ $cat['slug'] ] ?? array() );
		$lines[]         = bth_takeover_page( $rows[ $key ]['page'], BTH_CATEGORY_TEMPLATE, (string) $cat['title'], (string) $cat['slug'], 0, (int) ( $texts['order'] ?? $i + 1 ), bth_import_category_meta( $cat, $data ), $run );
	}

	// 2. The pages that can be created now (the activities of the taken-over
	// categories, as usual).
	$created   = array();
	$new_lines = bth_import_apply( $status, $created, false );
	if ( $created ) {
		$run['created'] = $created;
		$lines          = array_merge( $lines, array_slice( $new_lines, 1 ) );
	}

	// 3. Activities (under their category page).
	$rows    = bth_takeover_rows();
	$cat_ids = bth_takeover_category_ids( $data );
	$also    = array();
	foreach ( $data['categories'] as $cat ) {
		foreach ( (array) ( $cat['also_lists'] ?? array() ) as $slug ) {
			$also[ $slug ][] = (string) $cat['slug'];
		}
	}
	foreach ( $keys as $key ) {
		if ( 0 !== strpos( $key, 'activity:' ) ) {
			continue;
		}
		$slug = substr( $key, 9 );
		if ( ! isset( $rows[ $key ], $acts[ $slug ] ) ) {
			continue;
		}
		list( $act, $i ) = $acts[ $slug ];
		if ( empty( $cat_ids[ $act['category'] ] ) ) {
			/* translators: 1: activity, 2: category slug. */
			$lines[] = sprintf( __( '%1$s: not taken over, its category (%2$s) is not a Category page yet: take it over too.', 'bth' ), $act['title'], $act['category'] );
			continue;
		}
		$texts = (array) ( $data['texts']['activities'][ $slug ] ?? array() );
		$meta  = bth_import_activity_meta( $act, $data );
		$in    = array();
		foreach ( array_merge( (array) ( $texts['also_in'] ?? array() ), $also[ $slug ] ?? array() ) as $other ) {
			if ( $other !== $act['category'] && ! empty( $cat_ids[ $other ] ) ) {
				$in[] = (int) $cat_ids[ $other ];
			}
		}
		$meta['_bth_also_in'] = array_values( array_unique( $in ) );
		if ( ! empty( $act['listed_in'] ) && ! empty( $cat_ids[ $act['listed_in'] ] ) && $act['listed_in'] !== $act['category'] ) {
			$meta['_bth_listed_in'] = (int) $cat_ids[ $act['listed_in'] ];
		}
		$lines[]              = bth_takeover_page( $rows[ $key ]['page'], BTH_ACTIVITY_TEMPLATE, (string) $act['title'], $slug, (int) $cat_ids[ $act['category'] ], (int) ( $texts['order'] ?? $i + 1 ), $meta, $run );
	}

	if ( $run['pages'] || $run['created'] ) {
		$runs   = get_option( BTH_TAKEOVER_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $run;
		update_option( BTH_TAKEOVER_RUNS, $runs, false );
	}
	array_unshift(
		$lines,
		sprintf(
			/* translators: 1: pages taken over, 2: pages created. */
			__( '%1$d old pages taken over, %2$d new pages created.', 'bth' ),
			count( $run['pages'] ),
			count( $run['created'] )
		)
	);
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * Undo of the last take-over run (see the file header).
 *
 * @return string[] Result lines.
 */
function bth_takeover_undo() {
	$runs = get_option( BTH_TAKEOVER_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'bth' ) );
	}
	$run   = array_pop( $runs );
	$lines = array();

	// Pages the run created: to the trash.
	$trashed = 0;
	foreach ( array_reverse( (array) $run['created'] ) as $id ) {
		if ( get_post( $id ) && get_post_meta( $id, '_bth_import', true ) && wp_trash_post( $id ) ) {
			++$trashed;
		}
	}

	// Taken-over pages: back as they were. The parent first (with our
	// template, which is valid), then the old template and Elementor meta.
	$box = array_merge( array_values( bth_activity_keys() ), array_values( bth_category_keys() ), array( '_bth_import', '_bth_takeover', '_bth_slug' ) );
	foreach ( (array) $run['pages'] as $id => $old ) {
		$page = get_post( $id );
		if ( ! $page ) {
			continue;
		}
		wp_update_post(
			wp_slash(
				array(
					'ID'            => (int) $id,
					'post_title'    => $old['title'],
					'post_content'  => $old['content'],
					'post_parent'   => (int) $old['parent'],
					'menu_order'    => (int) $old['order'],
					'post_date'     => $page->post_date,
					'post_date_gmt' => $page->post_date_gmt,
					'edit_date'     => true,
					'post_author'   => $page->post_author,
				)
			)
		);
		if ( '' === (string) $old['template'] ) {
			delete_post_meta( $id, '_wp_page_template' );
		} else {
			update_post_meta( $id, '_wp_page_template', $old['template'] );
		}
		foreach ( (array) $old['elementor'] as $key => $value ) {
			if ( null === $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
		foreach ( array_unique( $box ) as $key ) {
			delete_post_meta( $id, $key );
		}
		clean_post_cache( $id );
	}

	// Its redirects (and the ones created from them in Redirection).
	$done = (array) get_option( defined( 'BTH_REDIRECTS_OPTION' ) ? BTH_REDIRECTS_OPTION : 'bth_launch_redirects', array() );
	foreach ( array_unique( (array) $run['redirects'] ) as $source ) {
		if ( isset( $done[ $source ] ) && function_exists( 'bth_redirection_ready' ) && bth_redirection_ready() ) {
			bth_redirect_undo( $source );
		}
		bth_redirect_map_remove( $source );
	}

	if ( $runs ) {
		update_option( BTH_TAKEOVER_RUNS, $runs, false );
	} else {
		delete_option( BTH_TAKEOVER_RUNS );
	}
	$lines[] = sprintf(
		/* translators: 1: pages put back, 2: pages trashed, 3: redirects removed. */
		__( 'Last take-over undone: %1$d old pages put back as they were (title, URL, template, Elementor), %2$d created pages moved to the trash, %3$d redirects removed.', 'bth' ),
		count( (array) $run['pages'] ),
		$trashed,
		count( array_unique( (array) $run['redirects'] ) )
	);
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * Prints the plan table of the import page, with the take-over details
 * and tick boxes of the skipped rows.
 *
 * @param array $plan  Import plan.
 * @param array $takes Take-over rows (bth_takeover_rows()).
 */
function bth_takeover_table( $plan, $takes ) {
	$labels = array(
		'create'      => __( 'Create', 'bth' ),
		'ours'        => __( 'Already created by the import: no change', 'bth' ),
		'skip'        => __( 'Skipped: an old page has this slug', 'bth' ),
		'skip-parent' => __( 'Skipped for now: created once its category is a Category page', 'bth' ),
	);
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<td class="check-column"><?php if ( $takes ) : ?><input type="checkbox" aria-label="<?php esc_attr_e( 'Tick all skipped', 'bth' ); ?>" onclick="document.querySelectorAll('input[name=&quot;bth_take[]&quot;]').forEach(function(c){c.checked=this.checked;}.bind(this))"><?php endif; ?></td>
				<th><?php esc_html_e( 'Page', 'bth' ); ?></th>
				<th><?php esc_html_e( 'New URL', 'bth' ); ?></th>
				<th><?php esc_html_e( 'What happens', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Old page (title, current URL, template, status, Elementor)', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Note', 'bth' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $plan as $bth_row ) : ?>
				<?php
				$bth_key  = $bth_row['kind'] . ':' . $bth_row['slug'];
				$bth_take = $takes[ $bth_key ] ?? null;
				?>
				<tr>
					<th scope="row" class="check-column">
						<?php if ( $bth_take ) : ?>
							<input type="checkbox" name="bth_take[]" value="<?php echo esc_attr( $bth_key ); ?>" aria-label="<?php echo esc_attr( $bth_row['title'] ); ?>"<?php echo '' !== $bth_take['needs'] ? ' data-needs="category:' . esc_attr( $bth_take['needs'] ) . '"' : ''; ?>>
						<?php endif; ?>
					</th>
					<td><?php echo 'category' === $bth_row['kind'] ? '<strong>' . esc_html( $bth_row['title'] ) . '</strong>' : '&nbsp;&nbsp;↳ ' . esc_html( $bth_row['title'] ); ?></td>
					<td><code><?php echo esc_html( '/' . ( '' !== $bth_row['category'] ? $bth_row['category'] . '/' : '' ) . $bth_row['slug'] . '/' ); ?></code></td>
					<td>
						<?php echo 'create' === $bth_row['action'] ? '<strong>' . esc_html( $labels['create'] ) . '</strong>' : esc_html( $labels[ $bth_row['action'] ] ); ?>
						<?php if ( $bth_take ) : ?>
							<br><span class="description"><?php echo esc_html( __( 'If ticked:', 'bth' ) . ' ' . $bth_take['action'] ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $bth_take ) : ?>
							<a href="<?php echo esc_url( get_edit_post_link( $bth_take['page']->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $bth_take['page'] ) ?: $bth_take['page']->post_name ); ?></strong></a> (ID <?php echo (int) $bth_take['page']->ID; ?>)<br>
							<a href="<?php echo esc_url( $bth_take['old_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $bth_take['old_url'] ); ?></a><br>
							<span class="description"><?php echo esc_html( $bth_take['template'] . ' · ' . $bth_take['status'] . ' · ' . ( $bth_take['elementor'] ? __( 'Elementor data: yes', 'bth' ) : __( 'Elementor data: no', 'bth' ) ) ); ?></span>
							<?php if ( count( $bth_row['pages'] ) > 1 ) : ?>
								<br><span class="description">
									<?php
									/* translators: %d: other pages. */
									echo esc_html( sprintf( _n( '+ %d other page with this slug (not touched)', '+ %d other pages with this slug (not touched)', count( $bth_row['pages'] ) - 1, 'bth' ), count( $bth_row['pages'] ) - 1 ) );
									?>
								</span>
							<?php endif; ?>
						<?php else : ?>
							<?php bth_import_page_links( $bth_row['pages'] ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $bth_row['note'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<script>
	// A ticked activity also ticks its category when that one is skipped too.
	document.addEventListener('change', function (e) {
		var box = e.target;
		if (box.name !== 'bth_take[]' || !box.checked || !box.dataset.needs) { return; }
		var cat = document.querySelector('input[name="bth_take[]"][value="' + box.dataset.needs + '"]');
		if (cat) { cat.checked = true; }
	});
	</script>
	<?php
}

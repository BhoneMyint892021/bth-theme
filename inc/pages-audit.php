<?php
/**
 * Tools > "BTH import" > "Pages audit": one table of every published page
 * with title, URL, template, word count (cleaned text), Rank Math title and
 * flags:
 * - "Same slug as an import page": an old page with the slug of a category
 *   or activity of the data (the import skips it, so it must be decided);
 * - "Activity page without prices": an activity page with no price tier
 *   (shows "Ask for a quote");
 * - "Placeholders in the box": [PRICE]-style text still to fill in;
 * - "Text links to an old (redirected) URL": the page text still points
 *   to a URL of the redirect map / launch redirects;
 * - "Orphan": no link from the theme (menu, footer, homepage, hub pages,
 *   activity side boxes, About page: bth_link_places());
 * - keyword, occasion and location pages linked from one place only, and
 *   occasion / location pages not in the footer;
 * The Words column counts the box texts too (activity content, category
 * SEO text). The "Linked from" column lists those places; the "Teaser video" column
 * the video IDs of an activity page (its own, then "version: ID"), or
 * "missing".
 * - meta description too long / too short (cut them with "Trim long meta
 *   descriptions", inc/meta-trim.php).
 * Then the Tracking check (inc/tracking-check.php) and "Links to redirected
 * URLs" (menu, header, footer and card links whose URL is redirected).
 * Nothing is changed.
 * Admins only, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page groups the audit checks: keyword pages (Keyword page template,
 * the hunt-type pages of All treasure hunts, the homepage ideas), occasion
 * pages (footer Occasions and Private groups) and location pages.
 *
 * @return array<string,array<int,true>> group => page IDs.
 */
function bth_audit_groups() {
	$groups = array(
		'keyword'  => array(),
		'occasion' => array(),
		'location' => array(),
	);
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => BTH_KEYWORD_TEMPLATE ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$groups['keyword'][ (int) $id ] = true;
	}
	$hubs = bth_hubs();
	foreach ( isset( $hubs['treasure-hunts'] ) ? $hubs['treasure-hunts']['members'] : array() as $page ) {
		if ( ! bth_is_category_page( $page ) && ! bth_is_activity_page( $page ) ) {
			$groups['keyword'][ (int) $page->ID ] = true;
		}
	}
	foreach ( bth_home_lists()['ideas'] as $item ) {
		$groups['keyword'][ (int) $item['page']->ID ] = true;
	}
	$lists = bth_nav_lists();
	foreach ( bth_label_pages( array_merge( $lists['occasions'], $lists['private'] ) ) as $item ) {
		$groups['occasion'][ (int) $item['page']->ID ] = true;
	}
	foreach ( bth_location_pages() as $item ) {
		$groups['location'][ (int) $item['page']->ID ] = true;
	}
	return $groups;
}

/**
 * WooCommerce's own pages (shop, cart, checkout, account): not flagged as
 * orphans (the theme has no shop).
 *
 * @return int[]
 */
function bth_audit_system_pages() {
	$ids = array();
	foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $page ) : (int) get_option( 'woocommerce_' . $page . '_page_id' );
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * Slugs of the categories and activities of the import data.
 *
 * @return string[]
 */
function bth_audit_import_slugs() {
	$data = function_exists( 'bth_import_data' ) ? bth_import_data() : null;
	if ( ! $data ) {
		return array();
	}
	return array_merge( wp_list_pluck( $data['categories'], 'slug' ), wp_list_pluck( $data['activities'], 'slug' ) );
}

/**
 * Runs the audit.
 *
 * @return array<int,array{id:int,template:string,words:int,rank_math:string,flags:string[]}>
 */
function bth_pages_audit() {
	$pages  = get_pages(
		array(
			'hierarchical' => false,
			'post_status' => 'publish',
			'sort_column' => 'post_title',
		)
	);
	$import = bth_audit_import_slugs();
	$linked = bth_link_places();
	$groups = bth_audit_groups();
	$system = bth_audit_system_pages();
	$front  = (int) get_option( 'page_on_front' );
	$footer = __( 'footer', 'bth' );
	// Old URLs (redirect map + launch redirects, e.g. /escape-rooms/escape-room/).
	$old    = array_keys( function_exists( 'bth_launch_redirect_rows' ) ? bth_launch_redirect_rows() : bth_redirect_map() );
	$about  = array_flip( wp_list_pluck( bth_about_read_more(), 'ID' ) );
	$rows   = array();
	foreach ( $pages as $page ) {
		$flags = array();
		$ours  = (bool) get_post_meta( $page->ID, '_bth_import', true );
		if ( in_array( $page->post_name, $import, true ) && ! $ours ) {
			$flags[] = __( 'Same slug as an import page: the import skips it (BTH import → Preview → Take over, or keep it)', 'bth' );
		}
		$activity = bth_get_activity( $page );
		if ( $activity && ! $activity['first'] ) {
			$flags[] = __( 'Activity page without prices (shows "Ask for a quote")', 'bth' );
		}
		if ( function_exists( 'bth_box_placeholders' ) && bth_box_placeholders( $page->ID ) ) {
			/* translators: %s: list of fields. */
			$flags[] = sprintf( __( 'Placeholders in the box: %s', 'bth' ), implode( ', ', bth_box_placeholders( $page->ID ) ) );
		}
		$about_hub = isset( $about[ (int) $page->ID ] ); // Linked from the About page's "Read more →": that is its hub.
		if ( BTH_KEYWORD_TEMPLATE === get_page_template_slug( $page ) && ! bth_page_hub( $page->ID ) && ! $about_hub ) {
			$flags[] = __( 'Keyword page not linked from a hub (add it in the Hub box of /treasure-hunts/, /by-event/, /corporate/ or /locations/)', 'bth' );
		}
		$hits = array();
		foreach ( $old as $path ) {
			if ( false !== stripos( (string) $page->post_content, (string) $path ) ) {
				$hits[] = $path;
			}
		}
		if ( $hits ) {
			/* translators: %s: paths. */
			$flags[] = sprintf( __( 'Text links to an old (redirected) URL: %s', 'bth' ), implode( ', ', $hits ) );
		}
		$places = $linked[ (int) $page->ID ] ?? array();
		if ( (int) $page->ID !== $front && ! $places && ! in_array( (int) $page->ID, $system, true ) ) {
			$flags[] = __( 'Orphan: no link from the menu, footer, homepage, hubs or activity pages', 'bth' );
		} elseif ( $places ) {
			$kind = isset( $groups['occasion'][ $page->ID ] ) || isset( $groups['location'][ $page->ID ] );
			if ( ( $kind || isset( $groups['keyword'][ $page->ID ] ) ) && count( $places ) < 2 && ! $about_hub ) {
				$flags[] = __( 'Linked from one place only', 'bth' );
			}
			if ( $kind && ! in_array( $footer, $places, true ) ) {
				$flags[] = __( 'Occasion / location page not in the footer', 'bth' );
			}
		}
		// Rank Math meta description: 70–160 characters (empty = Rank Math's default, not flagged).
		$desc = trim( (string) get_post_meta( $page->ID, 'rank_math_description', true ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $desc ) : strlen( $desc );
		if ( '' !== $desc && $len > 160 ) {
			/* translators: %d: characters. */
			$flags[] = sprintf( __( 'Meta description too long (%d characters, max 160)', 'bth' ), $len );
		} elseif ( '' !== $desc && $len < 70 ) {
			/* translators: %d: characters. */
			$flags[] = sprintf( __( 'Meta description too short (%d characters, min 70)', 'bth' ), $len );
		}
		$rows[] = array(
			'id'        => (int) $page->ID,
			'template'  => bth_audit_template( $page ),
			'words'     => bth_elementor_words( $page ) + bth_audit_box_words( $page ),
			'rank_math' => trim( (string) get_post_meta( $page->ID, 'rank_math_title', true ) ),
			'flags'     => $flags,
			'linked'    => $places,
			'teaser'    => bth_audit_teaser( $page ),
		);
	}
	return $rows;
}

/**
 * Template shown in the audit ("Activity page", "Standard page", or the old
 * template saved in the page, e.g. Elementor's "elementor_header_footer",
 * which falls back to the standard page).
 *
 * @param WP_Post $page Page.
 * @return string
 */
function bth_audit_template( $page ) {
	$file = get_page_template_slug( $page );
	if ( (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
		return __( 'Homepage', 'bth' );
	}
	if ( (int) get_option( 'page_for_posts' ) === (int) $page->ID ) {
		return __( 'Blog (Posts page)', 'bth' );
	}
	if ( '' === $file || 'default' === $file ) {
		return __( 'Standard page', 'bth' );
	}
	if ( 0 === strpos( $file, 'templates/' ) ) {
		$label = bth_template_label( $file );
		$cat   = BTH_ACTIVITY_TEMPLATE === $file && $page->post_parent ? get_post( $page->post_parent ) : null;
		return $cat ? $label . ' (' . get_the_title( $cat ) . ')' : $label;
	}
	/* translators: %s: template saved in the page. */
	return sprintf( __( 'Standard page (saved: %s)', 'bth' ), $file );
}

/**
 * Words the boxes add to a page (Words column): the page content of an
 * activity (About, Highlights, What's included…), the SEO text of a
 * category.
 *
 * @param WP_Post $page Page.
 * @return int
 */
function bth_audit_box_words( $page ) {
	if ( BTH_ACTIVITY_TEMPLATE === get_page_template_slug( $page ) ) {
		return bth_content_words( $page->ID );
	}
	if ( BTH_CATEGORY_TEMPLATE === get_page_template_slug( $page ) ) {
		$cat = bth_get_category( $page );
		return $cat ? bth_word_count( bth_text( $cat['seo_text'] ) ) : 0;
	}
	return 0;
}

/**
 * The "Teaser video" column of an activity page: its video ID, then
 * "version: ID" for the versions with their own; "missing" when none.
 *
 * @param WP_Post $page Page.
 * @return string '' when not an activity page.
 */
function bth_audit_teaser( $page ) {
	if ( BTH_ACTIVITY_TEMPLATE !== get_page_template_slug( $page ) ) {
		return '';
	}
	$ids = array();
	$own = bth_teaser_video( (string) get_post_meta( $page->ID, '_bth_video', true ) );
	if ( '' !== $own ) {
		$ids[] = $own;
	}
	foreach ( bth_get_versions( $page->ID ) as $version ) {
		if ( '' !== $version['video'] ) {
			$ids[] = $version['label'] . ': ' . $version['video'];
		}
	}
	return $ids ? implode( ', ', $ids ) : 'missing';
}

/**
 * The section on the Tools page.
 *
 * @param array|null $rows Result of bth_pages_audit(), null = not run.
 */
function bth_pages_audit_section( $rows ) {
	?>
	<hr>
	<h2 id="bth-pages-audit"><?php esc_html_e( 'Pages audit', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Every published page: template, words of the cleaned text, Rank Math title, where the theme links it, and flags: old page with the slug of an import page, activity page without prices, placeholders still in the box, orphan page (no link), keyword / occasion / location page linked from one place only or (occasion / location) not in the footer. Then the Tracking check. Nothing is changed.', 'bth' ); ?></p>
	<form method="post" action="#bth-pages-audit">
		<?php wp_nonce_field( 'bth_pages_audit', 'bth_audit_nonce' ); ?>
		<?php submit_button( __( 'Run pages audit', 'bth' ), 'secondary', 'bth_audit_run', false ); ?>
	</form>
	<?php
	if ( null === $rows ) {
		return;
	}
	bth_tracking_section();
	bth_redirected_links_section();
	$flagged = count(
		array_filter(
			$rows,
			static function ( $row ) {
				return (bool) $row['flags'];
			}
		)
	);
	$orphans = count(
		array_filter(
			$rows,
			static function ( $row ) {
				return (bool) preg_grep( '/^' . preg_quote( __( 'Orphan', 'bth' ), '/' ) . '/', $row['flags'] );
			}
		)
	);
	?>
	<h3><?php esc_html_e( 'Pages', 'bth' ); ?></h3>
	<p>
		<?php
		/* translators: 1: pages, 2: flagged pages, 3: orphan pages. */
		echo esc_html( sprintf( __( '%1$d published pages · %2$d with a flag · %3$d orphan pages', 'bth' ), count( $rows ), $flagged, $orphans ) );
		?>
	</p>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Title', 'bth' ); ?></th>
				<th><?php esc_html_e( 'URL', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Template', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Words', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Rank Math title', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Linked from', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Teaser video', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Flags', 'bth' ); ?></th>
				<th><?php esc_html_e( 'Edit', 'bth' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $bth_row ) : ?>
				<?php $bth_url = get_permalink( $bth_row['id'] ); ?>
				<tr>
					<td><strong><?php echo esc_html( get_the_title( $bth_row['id'] ) ?: __( '(no title)', 'bth' ) ); ?></strong></td>
					<td><a href="<?php echo esc_url( $bth_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( $bth_url ) ); ?></a></td>
					<td><?php echo esc_html( $bth_row['template'] ); ?></td>
					<td><?php echo $bth_row['words'] < BTH_SHORT_PAGE_WORDS ? '<strong>' . esc_html( $bth_row['words'] ) . '</strong>' : esc_html( $bth_row['words'] ); ?></td>
					<td><?php echo '' !== $bth_row['rank_math'] ? esc_html( $bth_row['rank_math'] ) : '<span class="description">' . esc_html__( '(default)', 'bth' ) . '</span>'; ?></td>
					<td><?php echo esc_html( $bth_row['linked'] ? implode( ', ', $bth_row['linked'] ) : '—' ); ?></td>
					<td><?php echo 'missing' === $bth_row['teaser'] ? '<strong style="color:#b32d2e">' . esc_html__( 'missing', 'bth' ) . '</strong>' : ( '' !== $bth_row['teaser'] ? '<code>' . esc_html( $bth_row['teaser'] ) . '</code>' : '—' ); ?></td>
					<td><?php echo $bth_row['flags'] ? '<strong>' . implode( '</strong><br><strong>', array_map( 'esc_html', $bth_row['flags'] ) ) . '</strong>' : '—'; ?></td>
					<td><a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $bth_row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'bth' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Links the site shows (menus, header dropdowns, footer, cards, "Perfect
 * for") that point to a redirected URL (the redirect map, or a redirect
 * created by "Launch redirects"): where => [label, path, target].
 *
 * @return array<int,array{0:string,1:string,2:string,3:string}>
 */
function bth_audit_redirected_links() {
	$map   = function_exists( 'bth_launch_redirect_rows' ) ? bth_launch_redirect_rows() : bth_redirect_map();
	$done  = (array) get_option( defined( 'BTH_REDIRECTS_OPTION' ) ? BTH_REDIRECTS_OPTION : 'bth_launch_redirects', array() );
	$links = array();
	foreach ( wp_get_nav_menus() as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
			$url = (string) $item->url;
			if ( 'post_type' === $item->type && 'page' === $item->object && (int) $item->object_id ) {
				// A drafted page has a "?page_id=" link: its path tells where it was.
				$url = home_url( '/' . get_page_uri( (int) $item->object_id ) . '/' );
			}
			/* translators: %s: menu name. */
			$links[] = array( sprintf( __( 'Menu "%s"', 'bth' ), $menu->name ), wp_strip_all_tags( $item->title ), $url );
		}
	}
	foreach ( bth_all_categories() as $category ) {
		$links[] = array( __( 'Header / footer (category)', 'bth' ), $category['title'], $category['url'] );
		foreach ( $category['activities'] as $activity ) {
			$links[] = array( __( 'Dropdown / cards (activity)', 'bth' ), $activity['title'], $activity['url'] );
		}
	}
	foreach ( array( __( 'About', 'bth' ) => bth_about_page_url(), __( 'Contact', 'bth' ) => bth_contact_page_url(), __( 'Blog', 'bth' ) => bth_blog_url() ) as $label => $url ) {
		$links[] = array( __( 'Header / footer', 'bth' ), $label, $url );
	}
	foreach ( bth_footer_columns() as $column => $items ) {
		foreach ( $items as $item ) {
			/* translators: %s: footer column. */
			$links[] = array( sprintf( __( 'Footer "%s"', 'bth' ), $column ), $item[0], $item[1] );
		}
	}
	foreach ( bth_home_lists() as $items ) {
		foreach ( $items as $item ) {
			$links[] = array( __( 'Homepage', 'bth' ), $item['label'], get_permalink( $item['page'] ) );
		}
	}
	$out = array();
	foreach ( $links as $link ) {
		$host = (string) wp_parse_url( (string) $link[2], PHP_URL_HOST );
		if ( '' === (string) $link[2] || ( '' !== $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) ) {
			continue; // Empty or another site.
		}
		$path = bth_redirect_path( $link[2] );
		if ( isset( $map[ $path ] ) ) {
			$out[] = array( $link[0], $link[1], $path, bth_redirect_resolve( $path, $map ) );
		} elseif ( isset( $done[ $path ] ) ) {
			$out[] = array( $link[0], $link[1], $path, (string) $done[ $path ]['target'] );
		}
	}
	return $out;
}

/**
 * The "Links to redirected URLs" table (Pages audit).
 */
function bth_redirected_links_section() {
	$rows = bth_audit_redirected_links();
	?>
	<h3 id="bth-redirected-links"><?php esc_html_e( 'Links to redirected URLs', 'bth' ); ?></h3>
	<?php if ( ! $rows ) : ?>
		<p><?php esc_html_e( 'No menu, header, footer or card link points to a redirected URL.', 'bth' ); ?></p>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'These links still work (301), but should point to the new URL: change them in Appearance → Menus, or in the page they come from.', 'bth' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Where', 'bth' ); ?></th><th><?php esc_html_e( 'Link', 'bth' ); ?></th><th><?php esc_html_e( 'Redirected URL', 'bth' ); ?></th><th><?php esc_html_e( 'Goes to', 'bth' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $rows as $bth_row ) : ?>
					<tr><td><?php echo esc_html( $bth_row[0] ); ?></td><td><strong><?php echo esc_html( $bth_row[1] ); ?></strong></td><td><code><?php echo esc_html( $bth_row[2] ); ?></code></td><td><code><?php echo esc_html( $bth_row[3] ); ?></code></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}

<?php
/**
 * Tools > "BTH import" > "Launch redirects".
 *
 * Old pages → their new page (bth_launch_redirect_rows(): a fixed list,
 * empty for now, plus the pages moved by "Take over", which the site also
 * answers with a 301 by itself, inc/redirects.php).
 * Nothing happens until rows are ticked and "Create selected" is clicked.
 * For each created row, through the Redirection plugin's own API
 * (Red_Item::create), in its "Redirections" group:
 * - a 301 for the path, with and without the trailing slash (Redirection's
 *   "ignore trailing slash" flag, case ignored, query string passed on);
 * - with language prefixes set (BTH_LANG_PREFIXES, none: English only), a
 *   301 regex for the same path with a language prefix → the target with
 *   that prefix;
 * - the old page is set to Draft (never trashed).
 * The row then shows "Done" and an Undo button (deletes those redirects,
 * publishes the page again). A row whose source already has a redirect is
 * skipped and shows it. Existing redirects are never changed.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Language prefixes of the site, "th|fr" (none: the site is English only). */
define( 'BTH_LANG_PREFIXES', '' );

/** Option holding what this tool created: source => [ids, page, status]. */
define( 'BTH_REDIRECTS_OPTION', 'bth_launch_redirects' );

/**
 * The launch redirects: source path => target path. The fixed list below,
 * plus the pages moved by "Take over" (option bth_redirect_map,
 * inc/redirects.php).
 *
 * @return array<string,string>
 */
function bth_launch_redirect_rows() {
	$fixed = array(
		// Part 6: the two escape games renamed (new pages, not in Google: 301s to be safe).
		'/escape-rooms/escape-room/'   => '/escape-rooms/classic-escape-room/',
		'/escape-rooms/escape-table/'  => '/escape-rooms/table-escape-room/',
		'/detective-hunt/escape-room/' => '/escape-rooms/classic-escape-room/',
		'/detective-hunt/escape-table/' => '/escape-rooms/table-escape-room/',
		// Part 7d: the Detective Hunt activity is now Detective Dash (the category keeps its name).
		'/detective-hunt/detective-hunt/' => '/detective-hunt/detective-dash/',
		// Part 11: Bangkok Boat Race split into Chao Phraya Boat Race and Canal Boat Race (old page: Draft).
		'/amazing-race/bangkok-boat-race/' => '/amazing-race/chao-phraya-boat-race/',
	);
	return array_merge( function_exists( 'bth_redirect_map' ) ? bth_redirect_map() : array(), $fixed );
}

/**
 * Regex rows: pattern => target (none for now).
 *
 * @return array<string,string>
 */
function bth_launch_regex_rows() {
	return array(
		// '^/old-folder/(.*)$' => '/$1',
	);
}

/**
 * Is the Redirection plugin loaded?
 *
 * @return bool
 */
function bth_redirection_ready() {
	return class_exists( 'Red_Item' ) && class_exists( 'Red_Group' );
}

/**
 * ID of Redirection's "Redirections" group, or 0.
 *
 * @return int
 */
function bth_redirection_group() {
	global $wpdb;
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}redirection_groups WHERE name = %s ORDER BY id LIMIT 1", 'Redirections' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return ( $id && false !== Red_Group::get( $id ) ) ? $id : 0;
}

/**
 * Language regex of a source path: "^/(th|fr)/old-page/?$".
 *
 * @param string $source Source path.
 * @return string
 */
function bth_redirect_lang_regex( $source ) {
	$path = trim( $source, '/' );
	return '^/(' . BTH_LANG_PREFIXES . ')/' . preg_quote( $path ) . '/?$';
}

/**
 * Redirects that already exist for a source (plain or language regex).
 *
 * @param string $source Source path.
 * @return array<int,array{id:int,url:string,target:string,status:string}>
 */
function bth_redirect_existing( $source ) {
	global $wpdb;
	if ( isset( bth_launch_regex_rows()[ $source ] ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, url, action_data, status FROM {$wpdb->prefix}redirection_items WHERE url = %s", $source ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$data  = maybe_unserialize( $row->action_data );
			$out[] = array(
				'id'     => (int) $row->id,
				'url'    => (string) $row->url,
				'target' => is_array( $data ) ? (string) ( $data['url'] ?? '' ) : (string) $data,
				'status' => (string) $row->status,
			);
		}
		return $out;
	}
	$match = class_exists( 'Red_Url_Match' ) ? ( new Red_Url_Match( $source ) )->get_url() : strtolower( untrailingslashit( $source ) );
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT id, url, action_data, status FROM {$wpdb->prefix}redirection_items WHERE match_url IN (%s, %s) OR url IN (%s, %s, %s)",
			$match,
			untrailingslashit( $match ),
			trailingslashit( $source ),
			untrailingslashit( $source ),
			bth_redirect_lang_regex( $source )
		)
	);
	$out   = array();
	foreach ( (array) $rows as $row ) {
		$data   = maybe_unserialize( $row->action_data );
		$out[]  = array(
			'id'     => (int) $row->id,
			'url'    => (string) $row->url,
			'target' => is_array( $data ) ? (string) ( $data['url'] ?? '' ) : (string) $data,
			'status' => (string) $row->status,
		);
	}
	return $out;
}

/**
 * The old page of a source path (any status except trash), or null.
 *
 * @param string $source Source path.
 * @return WP_Post|null
 */
function bth_redirect_page( $source ) {
	$page = get_page_by_path( trim( $source, '/' ) );
	return ( $page && 'trash' !== $page->post_status ) ? $page : null;
}

/**
 * Does the target exist ("/" always; else a published page)?
 *
 * @param string $target Target path.
 * @return bool
 */
function bth_redirect_target_ok( $target ) {
	if ( '/' === $target ) {
		return true;
	}
	$page = get_page_by_path( trim( $target, '/' ) );
	return $page && 'publish' === $page->post_status;
}

/**
 * Creates the redirects of one row and sets the old page to Draft.
 *
 * @param string $source Source path.
 * @param string $target Target path.
 * @param int    $group  Redirection group ID.
 * @return string Result line.
 */
function bth_redirect_create( $source, $target, $group ) {
	$done = (array) get_option( BTH_REDIRECTS_OPTION, array() );
	if ( isset( $done[ $source ] ) ) {
		return sprintf( /* translators: %s: path. */ __( '%s: already done.', 'bth' ), $source );
	}
	$existing = bth_redirect_existing( $source );
	if ( $existing ) {
		return sprintf( /* translators: 1: path, 2: redirect IDs. */ __( '%1$s: skipped, a redirect already exists (#%2$s).', 'bth' ), $source, implode( ', #', wp_list_pluck( $existing, 'id' ) ) );
	}
	if ( isset( bth_launch_regex_rows()[ $source ] ) ) {
		return bth_redirect_create_regex( $source, $target, $group, $done );
	}
	if ( ! bth_redirect_target_ok( $target ) ) {
		return sprintf( /* translators: 1: path, 2: target. */ __( '%1$s: skipped, the target %2$s is not a published page.', 'bth' ), $source, $target );
	}
	$base = array(
		'group_id'    => $group,
		'match_type'  => 'url',
		'action_type' => 'url',
		'action_code' => 301,
		'title'       => __( 'BTH launch redirect', 'bth' ),
	);
	$plain = Red_Item::create(
		$base + array(
			'url'         => $source,
			'regex'       => 0,
			'match_data'  => array(
				'source' => array(
					'flag_regex'    => false,
					'flag_trailing' => true, // With and without the end slash.
					'flag_case'     => true,
					'flag_query'    => 'pass',
				),
			),
			'action_data' => array( 'url' => $target ),
		)
	);
	if ( is_wp_error( $plain ) ) {
		return sprintf( /* translators: 1: path, 2: error. */ __( '%1$s: not created (%2$s).', 'bth' ), $source, $plain->get_error_message() );
	}
	$ids  = array( (int) $plain->get_id() );
	$lang = '' === BTH_LANG_PREFIXES ? null : Red_Item::create(
		$base + array(
			'url'         => bth_redirect_lang_regex( $source ),
			'regex'       => 1,
			'match_data'  => array(
				'source' => array(
					'flag_regex' => true,
					'flag_case'  => true,
					'flag_query' => 'pass',
				),
			),
			'action_data' => array( 'url' => '/$1' . ( '/' === $target ? '/' : $target ) ),
		)
	);
	$note = '';
	if ( null === $lang ) {
		$note = '';
	} elseif ( is_wp_error( $lang ) ) {
		$note = ' ' . sprintf( /* translators: %s: error. */ __( 'Language redirect not created (%s).', 'bth' ), $lang->get_error_message() );
	} else {
		$ids[] = (int) $lang->get_id();
	}

	$page   = bth_redirect_page( $source );
	$status = $page ? $page->post_status : '';
	if ( $page && 'draft' !== $page->post_status ) {
		wp_update_post(
			array(
				'ID'          => $page->ID,
				'post_status' => 'draft',
			)
		);
	}
	$done[ $source ] = array(
		'ids'    => $ids,
		'page'   => $page ? (int) $page->ID : 0,
		'status' => $status,
		'target' => $target,
	);
	update_option( BTH_REDIRECTS_OPTION, $done, false );
	return sprintf( /* translators: 1: path, 2: target. */ __( '%1$s → %2$s: done.', 'bth' ), $source, $target ) . ( $page ? ' ' . __( 'Old page set to Draft.', 'bth' ) : '' ) . $note;
}

/**
 * Creates a regex row (one 301, no page to draft).
 *
 * @param string $source Regex.
 * @param string $target Target with $1.
 * @param int    $group  Redirection group ID.
 * @param array  $done   Rows done so far (option).
 * @return string Result line.
 */
function bth_redirect_create_regex( $source, $target, $group, $done ) {
	$item = Red_Item::create(
		array(
			'group_id'    => $group,
			'match_type'  => 'url',
			'action_type' => 'url',
			'action_code' => 301,
			'title'       => __( 'BTH launch redirect (regex)', 'bth' ),
			'url'         => $source,
			'regex'       => 1,
			'match_data'  => array(
				'source' => array(
					'flag_regex' => true,
					'flag_case'  => true,
				),
			),
			'action_data' => array( 'url' => $target ),
		)
	);
	if ( is_wp_error( $item ) ) {
		return sprintf( /* translators: 1: pattern, 2: error. */ __( '%1$s: not created (%2$s).', 'bth' ), $source, $item->get_error_message() );
	}
	$done[ $source ] = array(
		'ids'    => array( (int) $item->get_id() ),
		'page'   => 0,
		'status' => '',
		'target' => $target,
	);
	update_option( BTH_REDIRECTS_OPTION, $done, false );
	return sprintf( /* translators: 1: pattern, 2: target. */ __( '%1$s → %2$s: done.', 'bth' ), $source, $target );
}

/**
 * Undo of one row: deletes its redirects, publishes the page again.
 *
 * @param string $source Source path.
 * @return string Result line.
 */
function bth_redirect_undo( $source ) {
	$done = (array) get_option( BTH_REDIRECTS_OPTION, array() );
	if ( ! isset( $done[ $source ] ) ) {
		return sprintf( /* translators: %s: path. */ __( '%s: nothing to undo.', 'bth' ), $source );
	}
	foreach ( (array) $done[ $source ]['ids'] as $id ) {
		$item = Red_Item::get_by_id( (int) $id );
		if ( $item ) {
			$item->delete();
		}
	}
	$page_id = (int) $done[ $source ]['page'];
	$status  = (string) $done[ $source ]['status'];
	if ( $page_id && get_post( $page_id ) && '' !== $status && 'draft' !== $status ) {
		wp_update_post(
			array(
				'ID'          => $page_id,
				'post_status' => $status,
			)
		);
	}
	unset( $done[ $source ] );
	update_option( BTH_REDIRECTS_OPTION, $done, false );
	return sprintf( /* translators: %s: path. */ __( '%s: undone (redirects deleted, page published again).', 'bth' ), $source );
}

/**
 * Handles the section's buttons (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function bth_launch_redirects_handle() {
	if ( ! isset( $_POST['bth_redirects_create'] ) && ! isset( $_POST['bth_redirect_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'bth_launch_redirects', 'bth_redirects_nonce' );
	if ( ! bth_redirection_ready() ) {
		return array( __( 'The Redirection plugin is not active: nothing was done.', 'bth' ) );
	}
	$rows = bth_launch_redirect_rows() + bth_launch_regex_rows();
	if ( isset( $_POST['bth_redirect_undo'] ) ) {
		$source = sanitize_text_field( wp_unslash( $_POST['bth_redirect_undo'] ) );
		return isset( $rows[ $source ] ) ? array( bth_redirect_undo( $source ) ) : array();
	}
	$group = bth_redirection_group();
	if ( ! $group ) {
		return array( __( 'Redirection group "Redirections" not found: nothing was done.', 'bth' ) );
	}
	$lines = array();
	foreach ( (array) wp_unslash( $_POST['bth_redirect'] ?? array() ) as $source ) {
		$source = sanitize_text_field( $source );
		if ( isset( $rows[ $source ] ) ) {
			$lines[] = bth_redirect_create( $source, $rows[ $source ], $group );
		}
	}
	return $lines ? $lines : array( __( 'No row ticked: nothing was done.', 'bth' ) );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 */
function bth_launch_redirects_section( $lines ) {
	$ready = bth_redirection_ready();
	$done  = (array) get_option( BTH_REDIRECTS_OPTION, array() );
	?>
	<hr>
	<h2 id="bth-launch-redirects"><?php esc_html_e( 'Launch redirects', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Old pages → their new page, with the Redirection plugin (group "Redirections"). For each ticked row: a 301 for the path with and without the end slash, and the old page is set to Draft (not trashed). Rows that already have a redirect are skipped. Existing redirects are never changed. Each done row has an Undo button.', 'bth' ); ?></p>
	<?php if ( ! bth_launch_redirect_rows() && ! bth_launch_regex_rows() ) : ?>
		<p><em><?php esc_html_e( 'No redirects in the list yet (pages moved by "Take over", or the list in inc/launch-redirects.php).', 'bth' ); ?></em></p>
		<?php
		return;
	endif;
	?>
	<?php if ( ! $ready ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'The Redirection plugin is not active.', 'bth' ); ?></p></div>
	<?php elseif ( ! bth_redirection_group() ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Redirection group "Redirections" not found.', 'bth' ); ?></p></div>
	<?php endif; ?>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $bth_line ) : ?>
				<p><?php echo esc_html( $bth_line ); ?></p>
			<?php endforeach; ?>
			<p><strong><?php esc_html_e( 'Purge Breeze + Varnish + Object Cache now.', 'bth' ); ?></strong></p>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-launch-redirects">
		<?php wp_nonce_field( 'bth_launch_redirects', 'bth_redirects_nonce' ); ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<td class="check-column"></td>
					<th><?php esc_html_e( 'Old URL', 'bth' ); ?></th>
					<th><?php esc_html_e( 'New URL', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Old page', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Status', 'bth' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( bth_launch_redirect_rows() + bth_launch_regex_rows() as $bth_source => $bth_target ) : ?>
					<?php
					$bth_regex    = isset( bth_launch_regex_rows()[ $bth_source ] );
					$bth_done     = isset( $done[ $bth_source ] );
					$bth_existing = ( $ready && ! $bth_done ) ? bth_redirect_existing( $bth_source ) : array();
					$bth_page     = $bth_regex ? null : bth_redirect_page( $bth_source );
					$bth_target_ok = $bth_regex || bth_redirect_target_ok( $bth_target );
					$bth_can      = $ready && ! $bth_done && ! $bth_existing && $bth_target_ok;
					?>
					<tr>
						<th scope="row" class="check-column">
							<?php if ( $bth_can ) : ?>
								<input type="checkbox" name="bth_redirect[]" value="<?php echo esc_attr( $bth_source ); ?>" aria-label="<?php echo esc_attr( $bth_source ); ?>">
							<?php endif; ?>
						</th>
						<td><code><?php echo esc_html( $bth_source ); ?></code></td>
						<td><code><?php echo esc_html( $bth_target ); ?></code><?php echo $bth_target_ok ? '' : ' <strong>' . esc_html__( '(not a published page)', 'bth' ) . '</strong>'; ?></td>
						<td>
							<?php if ( $bth_regex ) : ?>
								<span class="description"><?php esc_html_e( 'Regex rule.', 'bth' ); ?></span>
							<?php elseif ( $bth_page ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $bth_page->ID ) ); ?>"><?php echo esc_html( get_the_title( $bth_page ) ?: $bth_page->post_name ); ?></a>
								<span class="description">(<?php echo esc_html( get_post_status_object( $bth_page->post_status )->label ?? $bth_page->post_status ); ?>)</span>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $bth_done ) : ?>
								<strong><?php esc_html_e( 'Done', 'bth' ); ?></strong>
								<span class="description">(#<?php echo esc_html( implode( ', #', (array) $done[ $bth_source ]['ids'] ) ); ?>)</span>
								<button type="submit" class="button button-small" name="bth_redirect_undo" value="<?php echo esc_attr( $bth_source ); ?>"><?php esc_html_e( 'Undo', 'bth' ); ?></button>
							<?php elseif ( $bth_existing ) : ?>
								<?php esc_html_e( 'Skipped, a redirect exists:', 'bth' ); ?>
								<?php foreach ( $bth_existing as $bth_item ) : ?>
									<br><span class="description">#<?php echo esc_html( $bth_item['id'] . ' ' . $bth_item['url'] . ' → ' . $bth_item['target'] . ( 'enabled' !== $bth_item['status'] ? ' (' . $bth_item['status'] . ')' : '' ) ); ?></span>
								<?php endforeach; ?>
							<?php else : ?>
								<?php esc_html_e( 'Not created', 'bth' ); ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><?php submit_button( __( 'Create selected', 'bth' ), 'primary', 'bth_redirects_create', false, $ready ? array() : array( 'disabled' => 'disabled' ) ); ?></p>
	</form>
	<?php
}

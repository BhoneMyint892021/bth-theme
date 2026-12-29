<?php
/**
 * Editor boxes of the keyword pages and hubs (inc/keyword-pages.php):
 *
 * - "Related activity" (sidebar, Keyword page template): one or two
 *   activities for the "Book this hunt" box. Empty = the suggestion from
 *   the slug and title (shown in the box).
 * - "Hub box" (Hub page and All hunts templates): the pages of the hub,
 *   one per line (slug, URL or ID). Empty = the sub-items under the hub in
 *   an old menu, else its child pages (the box shows which).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_page', 'bth_keyword_boxes' );
/**
 * Adds the boxes that fit the page's template.
 *
 * @param WP_Post $post Page.
 */
function bth_keyword_boxes( $post ) {
	$template = get_page_template_slug( $post );
	if ( BTH_KEYWORD_TEMPLATE === $template ) {
		add_meta_box( 'bth-related-activity', __( 'Related activity', 'bth' ), 'bth_related_activity_box', 'page', 'side', 'default' );
	}
	if ( in_array( $template, array( BTH_HUB_TEMPLATE, BTH_HUNTS_TEMPLATE ), true ) ) {
		add_meta_box( 'bth-hub', __( 'Hub box', 'bth' ), 'bth_hub_box', 'page', 'normal', 'high' );
	}
}

/**
 * The "Related activity" box.
 *
 * @param WP_Post $post Page.
 */
function bth_related_activity_box( $post ) {
	wp_nonce_field( 'bth_related_activity', 'bth_related_nonce' );
	$chosen  = array_map( 'intval', (array) get_post_meta( $post->ID, '_bth_related_activity' ) );
	$suggest = array();
	foreach ( bth_keyword_suggest( $post ) as $slug ) {
		$activity = bth_activity_by_slug( $slug );
		if ( $activity ) {
			$suggest[] = $activity['title'];
		}
	}
	$all = bth_all_activities();
	for ( $i = 0; $i < 2; $i++ ) {
		$current = $chosen[ $i ] ?? 0;
		echo '<p><select name="bth_related_activity[]" class="widefat" aria-label="' . esc_attr( 1 + $i ) . '">';
		echo '<option value="0">' . esc_html( 0 === $i ? __( '— suggested —', 'bth' ) : __( '— none —', 'bth' ) ) . '</option>';
		foreach ( $all as $activity ) {
			printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $activity['id'], selected( $current, $activity['id'], false ), esc_html( $activity['title'] ) );
		}
		echo '</select></p>';
	}
	if ( $suggest ) {
		/* translators: %s: activity names. */
		echo '<p class="description">' . esc_html( sprintf( __( 'Suggested from the slug and title: %s.', 'bth' ), implode( ', ', $suggest ) ) ) . '</p>';
	}
	echo '<p class="description">' . esc_html__( 'Shown in "Book this hunt" with its prices; the activity page links back here ("Read more").', 'bth' ) . '</p>';
}

/**
 * The "Hub box".
 *
 * @param WP_Post $post Page.
 */
function bth_hub_box( $post ) {
	wp_nonce_field( 'bth_hub_box', 'bth_hub_nonce' );
	$source  = bth_hub_member_ids( $post );
	$labels  = array(
		'list'     => __( 'the list below', 'bth' ),
		'live'     => __( 'the live site’s menu (built into the theme)', 'bth' ),
		'menu'     => __( 'the sub-items under this page in an old menu (Appearance → Menus)', 'bth' ),
		'children' => __( 'its child pages', 'bth' ),
	);
	$members = bth_hub_members( $post );
	$list    = (string) get_post_meta( $post->ID, '_bth_hub_pages', true );
	if ( 'live' === $source['source'] ) {
		// Shown filled in, so it can be edited: Update saves it as this hub's list.
		$list = implode( "\n", wp_list_pluck( array_filter( array_map( 'get_post', $source['ids'] ) ), 'post_name' ) );
	}
	?>
	<p><label for="bth-hub-pages"><strong><?php esc_html_e( 'Pages of this hub (one per line: slug, URL or ID)', 'bth' ); ?></strong></label></p>
	<textarea id="bth-hub-pages" name="bth_hub_pages" rows="10" class="widefat"><?php echo esc_textarea( $list ); ?></textarea>
	<p class="description">
		<?php
		/* translators: %s: where the pages come from. */
		echo esc_html( sprintf( __( 'Order = order on the site. Empty = the live site’s menu list, else the sub-items under this page in an old menu, else its child pages. Now taken from: %s.', 'bth' ), $labels[ $source['source'] ] ) );
		?>
	</p>
	<?php if ( ! empty( $source['missing'] ) ) : ?>
		<p class="description" style="color:#b32d2e">
			<?php
			/* translators: %s: menu labels. */
			echo esc_html( sprintf( __( 'Live menu items with no published page (title or slug): %s.', 'bth' ), implode( ', ', $source['missing'] ) ) );
			?>
		</p>
	<?php endif; ?>
	<?php if ( $members ) : ?>
		<p><strong><?php esc_html_e( 'Shown as cards now:', 'bth' ); ?></strong> <?php echo esc_html( implode( ', ', array_map( static function ( $page ) { return wp_strip_all_tags( get_the_title( $page ) ); }, $members ) ) ); ?></p>
	<?php endif; ?>
	<?php
}

add_action( 'save_post_page', 'bth_save_keyword_boxes', 10, 1 );
/**
 * Saves the boxes.
 *
 * @param int $post_id Page ID.
 */
function bth_save_keyword_boxes( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['bth_related_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_related_nonce'] ) ), 'bth_related_activity' ) ) {
		delete_post_meta( $post_id, '_bth_related_activity' );
		$ids = array_values( array_filter( array_unique( array_map( 'absint', (array) wp_unslash( $_POST['bth_related_activity'] ?? array() ) ) ), 'bth_is_activity_page' ) );
		if ( ! $ids ) {
			// "Suggested": saved too, so the activity page links back here.
			$ids = wp_list_pluck( bth_keyword_activities( get_post( $post_id ) ), 'id' );
		}
		foreach ( $ids as $id ) {
			add_post_meta( $post_id, '_bth_related_activity', (int) $id );
		}
	}
	if ( isset( $_POST['bth_hub_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_hub_nonce'] ) ), 'bth_hub_box' ) ) {
		$list = sanitize_textarea_field( wp_unslash( $_POST['bth_hub_pages'] ?? '' ) );
		if ( '' === trim( $list ) ) {
			delete_post_meta( $post_id, '_bth_hub_pages' );
		} else {
			update_post_meta( $post_id, '_bth_hub_pages', wp_slash( $list ) );
		}
	}
}

/**
 * Tools → BTH import: "Hubs and About links": each hub's pages and where
 * they come from, and the live menu items with no published page.
 */
function bth_hubs_report_section() {
	$names = bth_hub_slugs() + array( 'about' => __( 'About us (Learn more, footer Company column)', 'bth' ) );
	?>
	<hr>
	<h2 id="bth-hubs"><?php esc_html_e( 'Hubs and About links (live site menu)', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'The pages of each hub, as in the live site’s menu: matched by page title first, then slug (published pages only). A hub with its own list in its Hub box uses that list instead. Nothing to apply: this is a report.', 'bth' ); ?></p>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Hub', 'bth' ); ?></th><th><?php esc_html_e( 'Pages shown', 'bth' ); ?></th><th><?php esc_html_e( 'Not found (no published page)', 'bth' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $names as $slug => $label ) : ?>
				<?php
				$hub = 'about' === $slug ? null : bth_page_by_slug( $slug );
				if ( 'about' === $slug ) {
					$pages   = bth_about_links();
					$missing = bth_hub_live_match( 'about' )['missing'];
					$source  = __( 'live menu', 'bth' );
				} elseif ( $hub ) {
					$ids     = bth_hub_member_ids( $hub );
					$pages   = bth_hub_members( $hub );
					$missing = 'live' === $ids['source'] ? $ids['missing'] : array_map( static function ( $l ) { return strtok( $l, '|' ); }, array_values( array_filter( bth_hub_live_lists()[ $slug ], static function ( $l ) { return ! bth_page_by_label( $l ); } ) ) );
					$source  = array(
						'list'     => __( 'Hub box list', 'bth' ),
						'live'     => __( 'live menu', 'bth' ),
						'menu'     => __( 'old menu', 'bth' ),
						'children' => __( 'child pages', 'bth' ),
					)[ $ids['source'] ];
				} else {
					$pages   = array();
					$missing = array();
					$source  = '';
				}
				?>
				<tr>
					<td>
						<?php if ( $hub ) : ?>
							<a href="<?php echo esc_url( get_edit_post_link( $hub->ID ) ); ?>"><?php echo esc_html( $label ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $label ); ?>
						<?php endif; ?>
						<?php if ( 'about' !== $slug && ! $hub ) : ?>
							<br><strong><?php /* translators: %s: path. */ echo esc_html( sprintf( __( 'No published page /%s/: not shown on the site.', 'bth' ), $slug ) ); ?></strong>
						<?php elseif ( '' !== $source ) : ?>
							<br><span class="description"><?php /* translators: %s: source. */ echo esc_html( sprintf( __( 'from: %s', 'bth' ), $source ) ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<?php /* translators: %d: pages. */ echo esc_html( sprintf( _n( '%d page', '%d pages', count( $pages ), 'bth' ), count( $pages ) ) ); ?>:
						<?php echo implode( ', ', array_map( static function ( $page ) { return '<a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $page ) ) ) . '</a>'; }, $pages ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the callback. ?>
					</td>
					<td><?php echo $missing ? '<strong>' . esc_html( implode( ', ', $missing ) ) . '</strong>' : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

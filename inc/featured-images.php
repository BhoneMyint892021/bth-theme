<?php
/**
 * Tools → BTH import → "Fill missing featured images": for the published
 * category, activity, occasion, location, hub and keyword pages without a
 * featured image, proposes the best image already in the page — its text,
 * or its Elementor data / the converter's Elementor backup: the largest
 * landscape image of the media library, at least 800px wide, not a logo or
 * an icon. Preview shows each page with the proposed image (untick to
 * skip); pages with no candidate are listed ("add by hand"). Apply sets the
 * ticked ones; an existing featured image is never replaced. Undo removes
 * the featured images the last Apply set (when they were not changed
 * since).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: what the last Apply set (for Undo). */
define( 'BTH_FEATURED_RUNS', 'bth_featured_runs' );

/**
 * The pages this tool looks at: page ID => kind.
 *
 * @return array<int,string>
 */
function bth_featured_pages() {
	$pages = array();
	$add   = static function ( $id, $kind ) use ( &$pages ) {
		$id = (int) $id;
		if ( $id && ! isset( $pages[ $id ] ) && 'publish' === get_post_status( $id ) ) {
			$pages[ $id ] = $kind;
		}
	};
	foreach ( bth_all_categories() as $category ) {
		$add( $category['id'], __( 'Category', 'bth' ) );
	}
	foreach ( bth_all_activities() as $activity ) {
		$add( $activity['id'], __( 'Activity', 'bth' ) );
	}
	foreach ( bth_hubs() as $hub ) {
		$add( $hub['page']->ID, __( 'Hub', 'bth' ) );
	}
	$lists = bth_nav_lists();
	foreach ( bth_label_pages( array_merge( $lists['occasions'], $lists['private'] ) ) as $item ) {
		$add( $item['page']->ID, __( 'Occasion', 'bth' ) );
	}
	foreach ( bth_location_pages() as $item ) {
		$add( $item['page']->ID, __( 'Location', 'bth' ) );
	}
	foreach ( bth_hubs() as $hub ) {
		foreach ( $hub['members'] as $member ) {
			$add( $member->ID, __( 'Keyword page', 'bth' ) );
		}
	}
	foreach ( bth_home_lists()['ideas'] as $item ) {
		$add( $item['page']->ID, __( 'Keyword page', 'bth' ) );
	}
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => BTH_KEYWORD_TEMPLATE ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$add( $id, __( 'Keyword page', 'bth' ) );
	}
	return $pages;
}

/**
 * Attachment IDs of the images of a page: its text, its Elementor data and
 * the converter's Elementor backup.
 *
 * @param int $post_id Page ID.
 * @return int[]
 */
function bth_featured_images_of( $post_id ) {
	$ids  = array();
	$urls = array();
	$html = (string) get_post_field( 'post_content', $post_id );
	if ( preg_match_all( '/<img\b[^>]*>/i', $html, $m ) ) {
		foreach ( $m[0] as $tag ) {
			if ( preg_match( '/wp-image-(\d+)/', $tag, $c ) ) {
				$ids[] = (int) $c[1];
			} elseif ( preg_match( '/\ssrc="([^"]+)"/', $tag, $c ) ) {
				$urls[] = $c[1];
			}
		}
	}
	// Elementor: every {"id":…, "url":…} image of the data (current and backup).
	$walk   = static function ( $node ) use ( &$walk, &$ids, &$urls ) {
		if ( ! is_array( $node ) ) {
			return;
		}
		if ( isset( $node['url'] ) && is_string( $node['url'] ) && preg_match( '/\.(?:jpe?g|png|webp|avif)(?:\?|$)/i', $node['url'] ) ) {
			if ( ! empty( $node['id'] ) && is_numeric( $node['id'] ) ) {
				$ids[] = (int) $node['id'];
			} else {
				$urls[] = $node['url'];
			}
		}
		foreach ( $node as $child ) {
			$walk( $child );
		}
	};
	$backup = get_post_meta( $post_id, '_bth_pre_convert', true );
	foreach ( array( get_post_meta( $post_id, '_elementor_data', true ), is_array( $backup ) ? ( $backup['elementor']['_elementor_data'] ?? '' ) : '' ) as $data ) {
		$data = is_string( $data ) ? json_decode( $data, true ) : $data;
		$walk( $data );
	}
	foreach ( array_unique( $urls ) as $url ) {
		$id = (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', strtok( $url, '?' ) ) );
		if ( $id ) {
			$ids[] = $id;
		}
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * The best candidate: the largest landscape photo (at least 800px wide),
 * not a logo / icon / SVG. 0 when none.
 *
 * @param int $post_id Page ID.
 * @return int Attachment ID.
 */
function bth_featured_candidate( $post_id ) {
	$best = 0;
	$area = 0;
	foreach ( bth_featured_images_of( $post_id ) as $id ) {
		if ( ! wp_attachment_is_image( $id ) || 'image/svg+xml' === get_post_mime_type( $id ) ) {
			continue;
		}
		$meta = wp_get_attachment_metadata( $id );
		$w    = (int) ( $meta['width'] ?? 0 );
		$h    = (int) ( $meta['height'] ?? 0 );
		$file = strtolower( basename( (string) get_attached_file( $id ) ) );
		if ( $w < 800 || $w <= $h || preg_match( '/logo|icon|frame|favicon|badge|removebg/', $file ) ) {
			continue;
		}
		if ( $w * $h > $area ) {
			$area = $w * $h;
			$best = $id;
		}
	}
	return $best;
}

/**
 * The plan: pages without a featured image, with their candidate (0 = add
 * by hand).
 *
 * @return array<int,array{kind:string,image:int}>
 */
function bth_featured_plan() {
	$rows = array();
	foreach ( bth_featured_pages() as $id => $kind ) {
		if ( has_post_thumbnail( $id ) ) {
			continue;
		}
		$rows[ $id ] = array(
			'kind'  => $kind,
			'image' => bth_featured_candidate( $id ),
		);
	}
	return $rows;
}

/**
 * Applies the ticked rows (never over an existing featured image).
 *
 * @param int[] $ids Page IDs.
 * @return string[]
 */
function bth_featured_apply( $ids ) {
	$plan = bth_featured_plan();
	$done = array();
	foreach ( $ids as $id ) {
		if ( empty( $plan[ $id ]['image'] ) || has_post_thumbnail( $id ) ) {
			continue;
		}
		if ( set_post_thumbnail( $id, $plan[ $id ]['image'] ) ) {
			$done[ $id ] = $plan[ $id ]['image'];
		}
	}
	if ( $done ) {
		update_option(
			BTH_FEATURED_RUNS,
			array(
				'time' => time(),
				'set'  => $done,
			),
			false
		);
	}
	/* translators: %d: pages. */
	return array( sprintf( _n( '%d featured image set.', '%d featured images set.', count( $done ), 'bth' ), count( $done ) ), bth_purge_caches_line() );
}

/**
 * Undo of the last Apply: removes the featured images it set, when they
 * are still the same.
 *
 * @return string[]
 */
function bth_featured_undo() {
	$run = get_option( BTH_FEATURED_RUNS );
	$n   = 0;
	foreach ( (array) ( $run['set'] ?? array() ) as $id => $image ) {
		if ( (int) get_post_thumbnail_id( $id ) === (int) $image && delete_post_thumbnail( $id ) ) {
			++$n;
		}
	}
	delete_option( BTH_FEATURED_RUNS );
	/* translators: %d: pages. */
	return array( sprintf( _n( '%d featured image removed.', '%d featured images removed.', $n, 'bth' ), $n ), bth_purge_caches_line() );
}

/**
 * Handles the buttons: [report lines, show the plan].
 *
 * @return array{0:string[],1:bool}
 */
function bth_featured_handle() {
	if ( isset( $_POST['bth_feat_preview'] ) ) {
		check_admin_referer( 'bth_featured', 'bth_feat_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_feat_apply'] ) ) {
		check_admin_referer( 'bth_featured', 'bth_feat_nonce' );
		$ids = array_map( 'absint', (array) wp_unslash( $_POST['bth_feat'] ?? array() ) );
		return array( $ids ? bth_featured_apply( $ids ) : array( __( 'No row ticked: nothing was done.', 'bth' ) ), true );
	}
	if ( isset( $_POST['bth_feat_undo'] ) ) {
		check_admin_referer( 'bth_featured', 'bth_feat_nonce' );
		return array( bth_featured_undo(), true );
	}
	return array( array(), false );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Report lines.
 * @param bool     $show  Show the plan.
 */
function bth_featured_section( $lines, $show ) {
	?>
	<hr>
	<h2 id="bth-featured"><?php esc_html_e( 'Fill missing featured images', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Category, activity, occasion, location, hub and keyword pages without a featured image (the card photo): proposes the largest landscape photo already in the page (its text or its old Elementor data), at least 800px wide, not a logo or icon. Untick what you do not want. An existing featured image is never replaced. Undo removes what the last Apply set.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-featured">
		<?php wp_nonce_field( 'bth_featured', 'bth_feat_nonce' ); ?>
		<?php if ( $show ) : ?>
			<?php
			$plan  = bth_featured_plan();
			$found = array_filter(
				$plan,
				static function ( $row ) {
					return (bool) $row['image'];
				}
			);
			$none  = array_diff_key( $plan, $found );
			?>
			<?php if ( $found ) : ?>
				<table class="widefat striped">
					<thead><tr><td class="check-column"><input type="checkbox" checked onclick="document.querySelectorAll('.bth-feat-row').forEach(function(c){c.checked=this.checked}.bind(this))"></td><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Kind', 'bth' ); ?></th><th><?php esc_html_e( 'Proposed featured image', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $found as $id => $row ) : ?>
							<?php $meta = wp_get_attachment_metadata( $row['image'] ); ?>
							<tr>
								<th scope="row" class="check-column"><input class="bth-feat-row" type="checkbox" name="bth_feat[]" value="<?php echo esc_attr( (string) $id ); ?>" checked></th>
								<td><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a><br><span class="description"><?php echo esc_html( wp_make_link_relative( get_permalink( $id ) ) ); ?></span></td>
								<td><?php echo esc_html( $row['kind'] ); ?></td>
								<td><?php echo wp_get_attachment_image( $row['image'], 'thumbnail', false, array( 'style' => 'width:120px;height:80px;object-fit:cover;border-radius:4px', 'loading' => 'eager' ) ); ?><br><span class="description"><?php echo esc_html( basename( (string) get_attached_file( $row['image'] ) ) . ' · ' . (int) ( $meta['width'] ?? 0 ) . '×' . (int) ( $meta['height'] ?? 0 ) ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply: set the ticked featured images', 'bth' ), 'primary', 'bth_feat_apply', false ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'No proposal: every page has a featured image, or no image of the page fits.', 'bth' ); ?></strong></p>
			<?php endif; ?>
			<?php if ( $none ) : ?>
				<p><strong><?php esc_html_e( 'No photo in the page — add by hand (Edit → Featured image):', 'bth' ); ?></strong></p>
				<ul style="list-style:disc;margin-left:20px">
					<?php foreach ( $none as $id => $row ) : ?>
						<li><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a> <span class="description">(<?php echo esc_html( $row['kind'] ); ?>)</span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php else : ?>
			<?php submit_button( __( 'Preview', 'bth' ), 'secondary', 'bth_feat_preview', false ); ?>
		<?php endif; ?>
		<?php if ( get_option( BTH_FEATURED_RUNS ) ) : ?>
			<?php submit_button( __( 'Undo last fill', 'bth' ), 'secondary', 'bth_feat_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Remove the featured images the last fill set?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}

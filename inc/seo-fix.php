<?php
/**
 * Tools > "BTH import" > "Fix SEO titles: hours and from-price".
 *
 * Rank Math titles that were saved earlier and no longer match the page:
 * - the "from ฿…" part becomes the "from" price the page's cards and price
 *   box show (activity: the lowest price per person of its versions;
 *   category: the lowest of its activities), from the same data
 *   (bth_all_activities(), bth_all_categories());
 * - the hours part ("4-Hour", "3–4 Hour") of the pages listed in
 *   bth_seo_fix_hours() becomes the new hours (Price Table 2026).
 * Only these two parts change: the rest of the title stays as typed. A new
 * title over 60 characters first drops its hours part (as the "SEO titles
 * for new pages" rule does); such rows are unticked with a note.
 * Preview → untick → Apply → Undo (the last Apply). Only rank_math_title
 * changes: never the description, focus keyword, URL or page text. An
 * empty title (Rank Math default) is left alone.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: the titles before the last Apply (post ID => title). */
define( 'BTH_SEO_FIX_UNDO', 'bth_seo_fix_undo' );

/** Longest title written by this tool. */
define( 'BTH_SEO_FIX_MAX', 60 );

/**
 * New hours for the title, by page slug (approved by client, Price Table
 * 2026). GPS Hunt: not until its hours are confirmed.
 *
 * @return array<string,string>
 */
function bth_seo_fix_hours() {
	return array(
		'ultimate-trail' => '4–5 Hour',
		'gastro-trail'   => '3–4 Hour',
		'sport-trail'    => '3–4 Hour',
		'night-trail'    => '3–4 Hour',
		'detective-dash' => '2–2.5 Hour',
	);
}

/** Hours part of a title: "4-Hour", "3.5-Hour", "3–4 Hour", "1-1.5 Hours". */
define( 'BTH_SEO_FIX_HOURS_RE', '/\d+(?:\.\d+)?(?:\s*[–-]\s*\d+(?:\.\d+)?)?(?:-|\s)Hours?\b/u' );

/** "from" price part of a title: "from ฿3,000", "From ฿ 2,300.50". */
define( 'BTH_SEO_FIX_PRICE_RE', '/\b(from)\s*฿\s*\d[\d,]*(?:\.\d+)?/iu' );

/**
 * The new title of one page.
 *
 * @param string $title Title now.
 * @param float  $from  "from" price of the page (0 = none).
 * @param string $hours New hours ('' = keep).
 * @return array{title:string,notes:string[]}
 */
function bth_seo_fix_title( $title, $from, $hours ) {
	$new   = $title;
	$notes = array();
	if ( preg_match( BTH_SEO_FIX_PRICE_RE, $new ) ) {
		if ( $from > 0 ) {
			$new = preg_replace_callback(
				BTH_SEO_FIX_PRICE_RE,
				static function ( $m ) use ( $from ) {
					return $m[1] . ' ' . bth_price( $from );
				},
				$new
			);
		} else {
			$notes[] = __( 'the page shows no price: price not changed', 'bth' );
		}
	}
	if ( '' !== $hours ) {
		if ( preg_match( BTH_SEO_FIX_HOURS_RE, $new ) ) {
			$new = preg_replace( BTH_SEO_FIX_HOURS_RE, $hours, $new, 1 );
		} else {
			$notes[] = __( 'no hours in the title: hours not added', 'bth' );
		}
	}
	if ( mb_strlen( $new ) > BTH_SEO_FIX_MAX && preg_match( BTH_SEO_FIX_HOURS_RE, $new ) ) {
		/* translators: %d: characters. */
		$notes[] = sprintf( __( 'over %d characters with the hours: hours left out', 'bth' ), BTH_SEO_FIX_MAX );
		$new     = trim( preg_replace( '/\s{2,}/u', ' ', preg_replace( BTH_SEO_FIX_HOURS_RE, '', $new, 1 ) ) );
	}
	if ( mb_strlen( $new ) > BTH_SEO_FIX_MAX ) {
		/* translators: %d: characters. */
		$notes[] = sprintf( __( 'still over %d characters', 'bth' ), BTH_SEO_FIX_MAX );
	}
	if ( preg_match( '/%[a-z_]+%/i', $title ) ) {
		$notes[] = __( 'Rank Math variables (%…%) in the title', 'bth' );
	}
	return array(
		'title' => $new,
		'notes' => $notes,
	);
}

/**
 * The rows: activity and category pages whose saved title would change.
 *
 * @return array<int,array{id:int,kind:string,old:string,new:string,notes:string[]}>
 */
function bth_seo_fix_rows() {
	$pages = array();
	$hours = bth_seo_fix_hours();
	foreach ( bth_all_activities() as $act ) {
		$pages[] = array( (int) $act['id'], __( 'Activity', 'bth' ), (float) $act['lowest'], $hours[ $act['slug'] ] ?? '' );
	}
	foreach ( bth_all_categories() as $cat ) {
		$pages[] = array( (int) $cat['id'], __( 'Category', 'bth' ), (float) $cat['from'], '' );
	}
	$rows = array();
	foreach ( $pages as $page ) {
		list( $id, $kind, $from, $new_hours ) = $page;
		$old = trim( (string) get_post_meta( $id, 'rank_math_title', true ) );
		if ( '' === $old ) {
			continue; // Rank Math default title: nothing typed to fix.
		}
		$fix = bth_seo_fix_title( $old, $from, $new_hours );
		if ( $fix['title'] === $old && ! $fix['notes'] ) {
			continue;
		}
		$rows[] = array(
			'id'    => $id,
			'kind'  => $kind,
			'old'   => $old,
			'new'   => $fix['title'],
			'notes' => $fix['notes'],
		);
	}
	return $rows;
}

/**
 * Handles the buttons: [report lines, show the preview].
 *
 * @return array{0:string[],1:bool}
 */
function bth_seo_fix_handle() {
	if ( isset( $_POST['bth_seofix_preview'] ) ) {
		check_admin_referer( 'bth_seo_fix', 'bth_seofix_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_seofix_apply'] ) ) {
		check_admin_referer( 'bth_seo_fix', 'bth_seofix_nonce' );
		$want = array_map( 'absint', (array) wp_unslash( $_POST['bth_seofix'] ?? array() ) );
		$undo = array();
		$done = array();
		foreach ( bth_seo_fix_rows() as $row ) {
			if ( $row['new'] !== $row['old'] && in_array( $row['id'], $want, true ) ) {
				$undo[ $row['id'] ] = $row['old'];
				update_post_meta( $row['id'], 'rank_math_title', wp_slash( $row['new'] ) );
				/* translators: 1: page, 2: old title, 3: new title. */
				$done[] = sprintf( __( '%1$s: "%2$s" → "%3$s"', 'bth' ), get_the_title( $row['id'] ), $row['old'], $row['new'] );
			}
		}
		if ( ! $undo ) {
			return array( array( __( 'No row ticked: nothing was changed.', 'bth' ) ), true );
		}
		update_option( BTH_SEO_FIX_UNDO, $undo, false );
		$done[] = bth_purge_caches_line();
		return array( $done, true );
	}
	if ( isset( $_POST['bth_seofix_undo'] ) ) {
		check_admin_referer( 'bth_seo_fix', 'bth_seofix_nonce' );
		$undo = get_option( BTH_SEO_FIX_UNDO );
		if ( ! is_array( $undo ) || ! $undo ) {
			return array( array( __( 'Nothing to undo.', 'bth' ) ), true );
		}
		foreach ( $undo as $id => $title ) {
			if ( get_post( (int) $id ) ) {
				update_post_meta( (int) $id, 'rank_math_title', wp_slash( $title ) );
			}
		}
		delete_option( BTH_SEO_FIX_UNDO );
		/* translators: %d: pages. */
		return array( array( sprintf( _n( 'The old SEO title of %d page is back.', 'The old SEO titles of %d pages are back.', count( $undo ), 'bth' ), count( $undo ) ), bth_purge_caches_line() ), true );
	}
	return array( array(), false );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Report lines.
 * @param bool     $show  Show the preview.
 */
function bth_seo_fix_section( $lines, $show ) {
	?>
	<hr>
	<h2 id="bth-seo-fix"><?php esc_html_e( 'Fix SEO titles: hours and from-price', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Rank Math titles of the activity and category pages: "from ฿…" becomes the "from" price the page\'s cards and price box show (lowest price per person), and the hours of Ultimate Trail, Gastro Trail, Sport Trail, Night Trail and Detective Dash become the 2026 hours. The rest of each title stays as it is. Only the title changes (never the description or focus keyword); Undo puts back the last Apply.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-seo-fix">
		<?php wp_nonce_field( 'bth_seo_fix', 'bth_seofix_nonce' ); ?>
		<?php if ( $show ) : ?>
			<?php $rows = bth_seo_fix_rows(); ?>
			<?php if ( $rows ) : ?>
				<table class="widefat striped">
					<thead><tr><td class="check-column"></td><th style="width:18%"><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Now', 'bth' ); ?></th><th><?php esc_html_e( 'New', 'bth' ); ?></th><th style="width:16%"><?php esc_html_e( 'Check', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<th scope="row" class="check-column">
									<?php if ( $row['new'] !== $row['old'] ) : ?>
										<input type="checkbox" name="bth_seofix[]" value="<?php echo esc_attr( $row['id'] ); ?>"<?php checked( ! $row['notes'] ); ?> aria-label="<?php echo esc_attr( get_the_title( $row['id'] ) ); ?>">
									<?php endif; ?>
								</th>
								<td><a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['id'] ) ?: __( '(no title)', 'bth' ) ); ?></a><br><span class="description"><?php echo esc_html( $row['kind'] . ' · ' . wp_make_link_relative( get_permalink( $row['id'] ) ) ); ?></span></td>
								<td><span class="description">(<?php echo (int) mb_strlen( $row['old'] ); ?>)</span> <?php echo esc_html( $row['old'] ); ?></td>
								<td>
									<?php if ( $row['new'] === $row['old'] ) : ?>
										<em><?php esc_html_e( 'no change', 'bth' ); ?></em>
									<?php else : ?>
										<span class="description">(<?php echo (int) mb_strlen( $row['new'] ); ?>)</span> <strong><?php echo esc_html( $row['new'] ); ?></strong>
									<?php endif; ?>
								</td>
								<td><?php echo $row['notes'] ? '<strong style="color:#b32d2e">' . esc_html__( 'check:', 'bth' ) . '</strong> ' . esc_html( implode( ', ', $row['notes'] ) ) : '—'; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply the ticked titles', 'bth' ), 'primary', 'bth_seofix_apply', false ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'Every SEO title already has the page\'s "from" price and hours.', 'bth' ); ?></strong></p>
			<?php endif; ?>
		<?php else : ?>
			<?php submit_button( __( 'Preview the title fixes', 'bth' ), 'secondary', 'bth_seofix_preview', false ); ?>
		<?php endif; ?>
		<?php if ( get_option( BTH_SEO_FIX_UNDO ) ) : ?>
			<?php submit_button( __( 'Undo last title fix', 'bth' ), 'secondary', 'bth_seofix_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back the SEO titles changed by the last Apply?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}

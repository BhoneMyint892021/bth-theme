<?php
/**
 * Tools > "BTH import" > "Trim long meta descriptions" (Part 8b).
 *
 * Rank Math descriptions over 160 characters, cut for the search results:
 * the last full sentence when one ends after 110 characters (nothing
 * added), else the last full word before 157 characters, without a
 * dangling "and" / "the" / comma, plus "…". A cut that may not read well
 * (much shorter, ends on a number, an open bracket or quote) is shown
 * unticked with a note. Preview → untick → Apply → Undo (the last Apply).
 * Only rank_math_description changes: never titles or focus keywords. A
 * description with Rank Math variables (%title%…) is left alone. Too short
 * ones (under 70) are listed, not changed.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: the descriptions before the last Apply (post ID => text). */
define( 'BTH_META_TRIM_UNDO', 'bth_meta_trim_undo' );

/**
 * The cut of a description.
 *
 * @param string $desc Description (over 160 characters).
 * @return array{text:string,notes:string[]}
 */
function bth_meta_trim( $desc ) {
	$desc = trim( preg_replace( '/\s+/u', ' ', (string) $desc ) );
	// A full sentence ending between 110 and 160 characters: kept as it is.
	if ( preg_match_all( '/[.!?](?=\s|$)/u', mb_substr( $desc, 0, 160 ), $m, PREG_OFFSET_CAPTURE ) ) {
		$end = end( $m[0] );
		$cut = trim( substr( $desc, 0, $end[1] + 1 ) ); // Byte offset of the same string.
		if ( mb_strlen( $cut ) >= 110 ) {
			return array(
				'text'  => $cut,
				'notes' => array(),
			);
		}
	}
	$cut = mb_substr( $desc, 0, 157 );
	if ( ! preg_match( '/^\s/u', mb_substr( $desc, 157, 1 ) ) ) {
		$cut = preg_replace( '/\s+\S*$/u', '', $cut ); // The word cut in two goes.
	}
	// No dangling comma, dash or small word at the end.
	$small = 'a|an|the|and|or|but|of|to|in|on|at|for|with|by|from|as|our|your|its|their|is|are|we|you|that|which|into|near|per|plus|&|\+';
	do {
		$before = $cut;
		$cut    = rtrim( $cut, " ,;:-–—/(\"'“‘" );
		$cut    = preg_replace( '/\s+(?:' . $small . ')$/iu', '', $cut );
	} while ( $cut !== $before );
	$notes = array();
	if ( mb_strlen( $cut ) < 110 ) {
		$notes[] = __( 'much shorter', 'bth' );
	}
	if ( preg_match( '/[\d฿$%]$/u', $cut ) ) {
		$notes[] = __( 'ends on a number', 'bth' );
	}
	if ( substr_count( $cut, '(' ) !== substr_count( $cut, ')' ) || 1 === substr_count( $cut, '"' ) % 2 || substr_count( $cut, '“' ) !== substr_count( $cut, '”' ) ) {
		$notes[] = __( 'open bracket or quote', 'bth' );
	}
	return array(
		'text'  => $cut . '…',
		'notes' => $notes,
	);
}

/**
 * The rows: long descriptions (with their cut) and short ones.
 *
 * @return array{long:array<int,array{id:int,old:string,new:string,notes:string[],skip:string}>,short:array<int,array{id:int,old:string}>}
 */
function bth_meta_trim_rows() {
	$out = array(
		'long'  => array(),
		'short' => array(),
	);
	$ids = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_key'       => 'rank_math_description', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_compare'   => 'EXISTS',
		)
	);
	foreach ( $ids as $id ) {
		$desc = trim( (string) get_post_meta( $id, 'rank_math_description', true ) );
		$len  = mb_strlen( $desc );
		if ( '' === $desc ) {
			continue;
		}
		if ( $len < 70 ) {
			$out['short'][] = array(
				'id'  => (int) $id,
				'old' => $desc,
			);
		} elseif ( $len > 160 ) {
			$vars          = (bool) preg_match( '/%[a-z_]+%/i', $desc );
			$cut           = $vars ? array( 'notes' => array(), 'text' => '' ) : bth_meta_trim( $desc ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
			$out['long'][] = array(
				'id'    => (int) $id,
				'old'   => $desc,
				'new'   => $cut['text'],
				'notes' => $cut['notes'],
				'skip'  => $vars ? __( 'Rank Math variables (%…%): not changed', 'bth' ) : '',
			);
		}
	}
	return $out;
}

/**
 * Handles the buttons: [report lines, show the preview].
 *
 * @return array{0:string[],1:bool}
 */
function bth_meta_trim_handle() {
	if ( isset( $_POST['bth_trim_preview'] ) ) {
		check_admin_referer( 'bth_meta_trim', 'bth_trim_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_trim_apply'] ) ) {
		check_admin_referer( 'bth_meta_trim', 'bth_trim_nonce' );
		$want = array_map( 'absint', (array) wp_unslash( $_POST['bth_trim'] ?? array() ) );
		$undo = array();
		$done = array();
		foreach ( bth_meta_trim_rows()['long'] as $row ) {
			if ( '' === $row['skip'] && in_array( $row['id'], $want, true ) ) {
				$undo[ $row['id'] ] = $row['old'];
				update_post_meta( $row['id'], 'rank_math_description', wp_slash( $row['new'] ) );
				/* translators: 1: page, 2: characters before, 3: after. */
				$done[] = sprintf( __( '%1$s: %2$d → %3$d characters.', 'bth' ), get_the_title( $row['id'] ), mb_strlen( $row['old'] ), mb_strlen( $row['new'] ) );
			}
		}
		if ( ! $undo ) {
			return array( array( __( 'No row ticked: nothing was changed.', 'bth' ) ), true );
		}
		update_option( BTH_META_TRIM_UNDO, $undo, false );
		$done[] = bth_purge_caches_line();
		return array( $done, true );
	}
	if ( isset( $_POST['bth_trim_undo'] ) ) {
		check_admin_referer( 'bth_meta_trim', 'bth_trim_nonce' );
		$undo = get_option( BTH_META_TRIM_UNDO );
		if ( ! is_array( $undo ) || ! $undo ) {
			return array( array( __( 'Nothing to undo.', 'bth' ) ), true );
		}
		foreach ( $undo as $id => $text ) {
			if ( get_post( (int) $id ) ) {
				update_post_meta( (int) $id, 'rank_math_description', wp_slash( $text ) );
			}
		}
		delete_option( BTH_META_TRIM_UNDO );
		/* translators: %d: pages. */
		return array( array( sprintf( _n( 'The old description of %d page is back.', 'The old descriptions of %d pages are back.', count( $undo ), 'bth' ), count( $undo ) ), bth_purge_caches_line() ), true );
	}
	return array( array(), false );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Report lines.
 * @param bool     $show  Show the preview.
 */
function bth_meta_trim_section( $lines, $show ) {
	?>
	<hr>
	<h2 id="bth-meta-trim"><?php esc_html_e( 'Trim long meta descriptions', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Rank Math descriptions over 160 characters, cut at the last full sentence (110+ characters) or the last full word before 157, plus "…". Read each one: rows marked "check" are unticked, untick any other that does not read well. Only the description changes (never the title or the focus keyword); Undo puts back the last Apply.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-meta-trim">
		<?php wp_nonce_field( 'bth_meta_trim', 'bth_trim_nonce' ); ?>
		<?php if ( $show ) : ?>
			<?php $rows = bth_meta_trim_rows(); ?>
			<?php if ( $rows['long'] ) : ?>
				<table class="widefat striped">
					<thead><tr><td class="check-column"></td><th style="width:16%"><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Now', 'bth' ); ?></th><th><?php esc_html_e( 'Cut', 'bth' ); ?></th><th style="width:12%"><?php esc_html_e( 'Check', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows['long'] as $row ) : ?>
							<tr>
								<th scope="row" class="check-column">
									<?php if ( '' === $row['skip'] ) : ?>
										<input type="checkbox" name="bth_trim[]" value="<?php echo esc_attr( $row['id'] ); ?>"<?php checked( ! $row['notes'] ); ?> aria-label="<?php echo esc_attr( get_the_title( $row['id'] ) ); ?>">
									<?php endif; ?>
								</th>
								<td><a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['id'] ) ?: __( '(no title)', 'bth' ) ); ?></a><br><span class="description"><?php echo esc_html( wp_make_link_relative( get_permalink( $row['id'] ) ) ); ?></span></td>
								<td><span class="description">(<?php echo (int) mb_strlen( $row['old'] ); ?>)</span> <?php echo esc_html( $row['old'] ); ?></td>
								<td>
									<?php if ( '' !== $row['skip'] ) : ?>
										<em><?php echo esc_html( $row['skip'] ); ?></em>
									<?php else : ?>
										<span class="description">(<?php echo (int) mb_strlen( $row['new'] ); ?>)</span> <strong><?php echo esc_html( $row['new'] ); ?></strong>
									<?php endif; ?>
								</td>
								<td><?php echo $row['notes'] ? '<strong style="color:#b32d2e">' . esc_html__( 'check:', 'bth' ) . '</strong> ' . esc_html( implode( ', ', $row['notes'] ) ) : '—'; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply the ticked cuts', 'bth' ), 'primary', 'bth_trim_apply', false ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'No Rank Math description over 160 characters.', 'bth' ); ?></strong></p>
			<?php endif; ?>
			<?php if ( $rows['short'] ) : ?>
				<h3><?php esc_html_e( 'Too short (under 70 characters): to rewrite in Rank Math, not changed here', 'bth' ); ?></h3>
				<ul>
					<?php foreach ( $rows['short'] as $row ) : ?>
						<li><a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['id'] ) ?: __( '(no title)', 'bth' ) ); ?></a> <span class="description">(<?php echo (int) mb_strlen( $row['old'] ); ?>)</span> <?php echo esc_html( $row['old'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php else : ?>
			<?php submit_button( __( 'Preview the cuts', 'bth' ), 'secondary', 'bth_trim_preview', false ); ?>
		<?php endif; ?>
		<?php if ( get_option( BTH_META_TRIM_UNDO ) ) : ?>
			<?php submit_button( __( 'Undo last trim', 'bth' ), 'secondary', 'bth_trim_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back the descriptions changed by the last Apply?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}

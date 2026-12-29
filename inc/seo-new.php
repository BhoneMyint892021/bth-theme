<?php
/**
 * Tools > "BTH import" > "SEO titles for new pages" (Part 10).
 *
 * Rank Math title, description and focus keyword for the pages the import
 * made, built from their data, ONLY where the Rank Math field is empty (a
 * value set in Rank Math is never replaced):
 * - activity pages: "<Name> Bangkok | <length> Team Building from ฿<lowest
 *   price per person>" (60 characters at most: the length, then the price
 *   are dropped when too long; no price on "Ask for a quote" pages); a
 *   description of 140–158 characters (tagline, then the About text, then
 *   the area, the group size and "Get a quote."); keyword "<name> bangkok";
 * - category pages: the same, with the lowest price of their activities;
 * - the homepage: a suggested description only, unticked (approve it).
 * Preview → Apply (ticked pages) → Undo (empties again the fields the last
 * Apply filled). Admins only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: the fields the last Apply filled (for Undo). */
define( 'BTH_SEO_NEW_UNDO', 'bth_seo_new_undo' );

/**
 * A length for a title: "Approx. 4 hours" → "4-Hour", "Approx. 1.5–2
 * hours" → "1.5–2 Hour", "Half day (3–4 hours)" → "Half-Day".
 *
 * @param string $length Length.
 * @return string
 */
function bth_seo_new_length( $length ) {
	$length = trim( (string) $length );
	if ( preg_match( '/^(full|half)\s*day/iu', $length, $m ) ) {
		return ucfirst( strtolower( $m[1] ) ) . '-Day';
	}
	if ( preg_match( '/(\d+(?:\.\d+)?(?:\s*[–-]\s*\d+(?:\.\d+)?)?)\s*hours?/iu', $length, $m ) ) {
		$num = preg_replace( '/\s*[–-]\s*/u', '–', $m[1] );
		return false !== strpos( $num, '–' ) ? $num . ' Hour' : $num . '-Hour';
	}
	return '';
}

/**
 * The title: the longest that fits in 60 characters.
 *
 * @param string $name   Page name.
 * @param string $length Length ('' = none).
 * @param float  $price  Price for 10–20 people (0 = none).
 * @return string
 */
function bth_seo_new_title( $name, $length, $price ) {
	$base  = false !== stripos( $name, 'bangkok' ) ? $name : $name . ' Bangkok';
	$len   = bth_seo_new_length( $length );
	$from  = $price > 0 ? ' from ' . bth_price( $price ) : '';
	$tries = array(
		$base . ' | ' . ( '' !== $len ? $len . ' ' : '' ) . 'Team Building' . $from,
		$base . ' | Team Building' . $from,
		$base . ' | ' . ( '' !== $len ? $len . ' ' : '' ) . 'Team Building',
		$base . ' | Team Building',
		$base,
	);
	foreach ( $tries as $title ) {
		if ( mb_strlen( $title ) <= 60 ) {
			return $title;
		}
	}
	return mb_substr( $base, 0, 60 );
}

/**
 * Sentences of a text (placeholders and list markers left out).
 *
 * @param string $text Text.
 * @return string[]
 */
function bth_seo_new_sentences( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', str_replace( '- ', '', bth_text( $text ) ) ) );
	return '' === $text ? array() : preg_split( '/(?<=[.!?])\s+/u', $text );
}

/**
 * A description of 140–158 characters: sentences (as many as fit), then
 * the area, the group size and "Get a quote.".
 *
 * @param string[] $sentences Sentences, best first.
 * @param string   $area      Area ('' = none).
 * @param string   $group     Group size ('' = none).
 * @param string[] $extra     Short sentences added (whole) while it is under 140 characters.
 * @return string
 */
function bth_seo_new_description( $sentences, $area, $group, $extra = array() ) {
	$facts = array_filter( array( bth_text( $area ), '' !== bth_text( $group ) ? sprintf( 'for %s', $group ) : '' ) );
	$tail  = ( $facts ? ' ' . ucfirst( implode( ', ', $facts ) ) . '.' : '' ) . ' Get a quote.';
	$room  = 158 - mb_strlen( $tail );
	$text  = '';
	foreach ( $sentences as $sentence ) {
		$try = trim( $text . ' ' . $sentence );
		if ( mb_strlen( $try ) <= $room ) {
			$text = $try;
			continue;
		}
		// The next sentence does not fit: its start, cut at the last full word, when there is room for it.
		$left = $room - mb_strlen( $text ) - ( '' === $text ? 1 : 2 );
		if ( $left >= 25 ) {
			$cut  = preg_replace( '/\s+\S*$/u', '', mb_substr( $sentence, 0, $left ) );
			$text = trim( $text . ' ' . rtrim( $cut, ' ,;:–-' ) . '…' );
		}
		break;
	}
	foreach ( $extra as $sentence ) {
		$try = trim( $text . ' ' . $sentence );
		if ( mb_strlen( $text . $tail ) < 140 && '…' !== mb_substr( $text, -1 ) && mb_strlen( $try ) <= $room && false === mb_stripos( $text, $sentence ) ) {
			$text = $try;
		}
	}
	return trim( $text . $tail );
}

/**
 * The rows: page, the three proposals, what is already set.
 *
 * @return array<int,array{id:int,kind:string,new:array<string,string>,cur:array<string,string>,tick:bool}>
 */
function bth_seo_new_rows() {
	$rows = array();
	$keys = bth_seo_keys();
	$add  = static function ( $id, $kind, $new, $tick = true ) use ( &$rows, $keys ) {
		$cur = array();
		foreach ( $keys as $short => $key ) {
			$cur[ $short ] = trim( (string) get_post_meta( $id, $key, true ) );
		}
		$rows[] = array(
			'id'   => (int) $id,
			'kind' => $kind,
			'new'  => $new,
			'cur'  => $cur,
			'tick' => $tick,
		);
	};
	foreach ( bth_all_activities() as $act ) {
		$id      = (int) $act['id'];
		$name    = html_entity_decode( $act['title'], ENT_QUOTES, 'UTF-8' );
		$first   = $act['versions'] ? $act['versions'][0] : null;
		$content = bth_content_for( $act, $first );
		$add(
			$id,
			__( 'Activity', 'bth' ),
			array(
				'title'   => bth_seo_new_title( $name, $first ? $first['duration'] : $act['length'], $act['pending'] ? 0 : $act['lowest'] ),
				'desc'    => bth_seo_new_description( array_merge( bth_seo_new_sentences( $act['tagline'] ), bth_seo_new_sentences( $content['about'] ) ), $first && '' !== bth_text( $first['area'] ) ? $first['area'] : $act['area'], $act['group'], bth_seo_new_sentences( $act['card'] ) ),
				'keyword' => mb_strtolower( false !== stripos( $name, 'bangkok' ) ? $name : $name . ' bangkok' ),
			)
		);
	}
	foreach ( bth_all_categories() as $cat ) {
		$name = html_entity_decode( $cat['title'], ENT_QUOTES, 'UTF-8' );
		$add(
			(int) $cat['id'],
			__( 'Category', 'bth' ),
			array(
				'title'   => bth_seo_new_title( $name, '', $cat['from'] ),
				'desc'    => bth_seo_new_description( array_merge( bth_seo_new_sentences( $cat['intro'] ), bth_seo_new_sentences( $cat['seo_text'] ) ), '', '', bth_seo_new_sentences( $cat['card'] ) ),
				'keyword' => mb_strtolower( false !== stripos( $name, 'bangkok' ) ? $name : $name . ' bangkok' ),
			)
		);
	}
	$front = (int) get_option( 'page_on_front' );
	if ( $front ) {
		$add(
			$front,
			__( 'Homepage (suggestion: tick to approve)', 'bth' ),
			array(
				'desc' => __( 'Team building treasure hunts in Bangkok: Amazing Race trails, scavenger hunts, detective games and escape rooms for 5 to 500+ people. Get a quote.', 'bth' ),
			),
			false
		);
	}
	return $rows;
}

/**
 * Fields a row would fill (empty in Rank Math, with a proposal).
 *
 * @param array $row Row.
 * @return string[] Short names.
 */
function bth_seo_new_fill( $row ) {
	$out = array();
	foreach ( $row['new'] as $short => $value ) {
		if ( '' !== $value && '' === $row['cur'][ $short ] ) {
			$out[] = $short;
		}
	}
	return $out;
}

/**
 * Handles Apply and Undo.
 *
 * @return string[] Result lines.
 */
function bth_seo_new_handle() {
	if ( ! isset( $_POST['bth_seonew_apply'] ) && ! isset( $_POST['bth_seonew_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'bth_seo_new', 'bth_seonew_nonce' );
	$keys = bth_seo_keys();
	if ( isset( $_POST['bth_seonew_undo'] ) ) {
		$undo = get_option( BTH_SEO_NEW_UNDO );
		if ( ! is_array( $undo ) || ! $undo ) {
			return array( __( 'Nothing to undo.', 'bth' ) );
		}
		foreach ( $undo as $item ) {
			delete_post_meta( (int) $item[0], $item[1] ); // They were empty before.
		}
		delete_option( BTH_SEO_NEW_UNDO );
		/* translators: %d: fields. */
		return array( sprintf( _n( '%d Rank Math field emptied again.', '%d Rank Math fields emptied again.', count( $undo ), 'bth' ), count( $undo ) ), bth_purge_caches_line() );
	}
	$want  = array_map( 'absint', (array) wp_unslash( $_POST['bth_seonew'] ?? array() ) );
	$undo  = array();
	$lines = array();
	foreach ( bth_seo_new_rows() as $row ) {
		if ( ! in_array( $row['id'], $want, true ) ) {
			continue;
		}
		$done = array();
		foreach ( bth_seo_new_fill( $row ) as $short ) {
			update_post_meta( $row['id'], $keys[ $short ], wp_slash( $row['new'][ $short ] ) );
			$undo[] = array( $row['id'], $keys[ $short ] );
			$done[] = $short;
		}
		if ( $done ) {
			/* translators: 1: page, 2: fields. */
			$lines[] = sprintf( __( '%1$s: %2$s set.', 'bth' ), get_the_title( $row['id'] ), implode( ', ', $done ) );
		}
	}
	if ( ! $undo ) {
		return array( __( 'Nothing was filled (no row ticked, or the fields are set already).', 'bth' ) );
	}
	update_option( BTH_SEO_NEW_UNDO, $undo, false );
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * The section.
 *
 * @param string[] $lines Result lines.
 */
function bth_seo_new_section( $lines ) {
	$show = $lines || isset( $_POST['bth_seonew_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$keys = array(
		'title'   => __( 'Title', 'bth' ),
		'desc'    => __( 'Description', 'bth' ),
		'keyword' => __( 'Keyword', 'bth' ),
	);
	?>
	<hr>
	<h2 id="bth-seo-new"><?php esc_html_e( 'SEO titles for new pages', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Rank Math title, description and focus keyword for the activity and category pages, built from their data and the new content; the homepage gets a suggested description (unticked: tick it to approve). Only EMPTY Rank Math fields are filled: a value set in Rank Math is shown and kept. Undo empties again what the last Apply filled. Never touches the other pages.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-seo-new">
		<?php wp_nonce_field( 'bth_seo_new', 'bth_seonew_nonce' ); ?>
		<?php if ( $show ) : ?>
			<table class="widefat striped">
				<thead><tr><td class="check-column"></td><th style="width:16%"><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Proposed (only where Rank Math is empty)', 'bth' ); ?></th><th style="width:28%"><?php esc_html_e( 'Set in Rank Math now (kept)', 'bth' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( bth_seo_new_rows() as $row ) : ?>
						<?php $fill = bth_seo_new_fill( $row ); ?>
						<tr>
							<th scope="row" class="check-column">
								<?php if ( $fill ) : ?>
									<input type="checkbox" name="bth_seonew[]" value="<?php echo esc_attr( $row['id'] ); ?>"<?php checked( $row['tick'] ); ?>>
								<?php endif; ?>
							</th>
							<td><a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><strong><?php echo esc_html( get_the_title( $row['id'] ) ); ?></strong></a><br><span class="description"><?php echo esc_html( $row['kind'] ); ?></span></td>
							<td>
								<?php foreach ( $row['new'] as $short => $value ) : ?>
									<?php if ( in_array( $short, $fill, true ) ) : ?>
										<?php
										$len  = mb_strlen( $value );
										$warn = ( 'title' === $short && $len > 60 ) || ( 'desc' === $short && ( $len < 140 || $len > 158 ) );
										?>
										<p style="margin:0 0 6px"><span class="description"><?php echo esc_html( $keys[ $short ] ); ?> (<span style="<?php echo $warn ? 'color:#b32d2e;font-weight:600' : ''; ?>"><?php echo (int) $len; ?></span>):</span> <?php echo esc_html( $value ); ?></p>
									<?php endif; ?>
								<?php endforeach; ?>
								<?php if ( ! $fill ) : ?>
									<span class="description"><?php esc_html_e( 'Nothing to fill.', 'bth' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php foreach ( $row['cur'] as $short => $value ) : ?>
									<?php if ( '' !== $value ) : ?>
										<p style="margin:0 0 6px"><span class="description"><?php echo esc_html( $keys[ $short ] ); ?>:</span> <?php echo esc_html( $value ); ?></p>
									<?php endif; ?>
								<?php endforeach; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><?php submit_button( __( 'Apply the ticked pages', 'bth' ), 'primary', 'bth_seonew_apply', false ); ?></p>
		<?php else : ?>
			<?php submit_button( __( 'Preview', 'bth' ), 'secondary', 'bth_seonew_preview', false ); ?>
		<?php endif; ?>
		<?php if ( get_option( BTH_SEO_NEW_UNDO ) ) : ?>
			<?php submit_button( __( 'Undo last apply', 'bth' ), 'secondary', 'bth_seonew_undo', false ); ?>
		<?php endif; ?>
	</form>
	<?php
}

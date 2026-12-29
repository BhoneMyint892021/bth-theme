<?php
/**
 * Tools > "BTH import" > "SEO titles".
 *
 * A preview of new Rank Math titles, descriptions and focus keywords for
 * the pages listed in bth_seo_main_pages() (found by path; empty for now).
 * Nothing changes until rows are ticked and "Apply selected" is clicked.
 * Only rank_math_title, rank_math_description and rank_math_focus_keyword
 * are written; the old values are kept in the post meta _bth_seo_old for
 * the Undo button.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Longest meta description written by this tool. */
define( 'BTH_SEO_DESC_MAX', 155 );

/** Post meta holding the Rank Math values before "Apply". */
define( 'BTH_SEO_BACKUP', '_bth_seo_old' );

/**
 * Rank Math meta keys: short name => meta key.
 *
 * @return array<string,string>
 */
function bth_seo_keys() {
	return array(
		'title'   => 'rank_math_title',
		'desc'    => 'rank_math_description',
		'keyword' => 'rank_math_focus_keyword',
	);
}

/**
 * Pages: path ('' = the homepage) => [title, description, keyword].
 *
 * @return array<string,array{0:string,1:string,2:string}>
 */
function bth_seo_main_pages() {
	return array(
		// '' = the homepage; else the page path, e.g. 'amazing-race/ultimate-trail'.
		// 'amazing-race' => array( 'Title', 'Description (max 155 characters)', 'focus keyword' ),
	);
}

/**
 * All rows of the preview.
 *
 * @return array<int,array{id:int,group:string,new:array,cur:array,backup:bool}>
 */
function bth_seo_rows() {
	$rows = array();
	$add  = static function ( $page, $group, $new ) use ( &$rows ) {
		$cur = array();
		foreach ( bth_seo_keys() as $short => $key ) {
			$cur[ $short ] = (string) get_post_meta( $page->ID, $key, true );
		}
		$rows[] = array(
			'id'     => (int) $page->ID,
			'group'  => $group,
			'new'    => $new,
			'cur'    => $cur,
			'backup' => metadata_exists( 'post', $page->ID, BTH_SEO_BACKUP ),
		);
	};
	foreach ( bth_seo_main_pages() as $slug => $texts ) {
		$page = '' === $slug ? get_post( (int) get_option( 'page_on_front' ) ) : get_page_by_path( $slug );
		if ( $page && 'page' === $page->post_type ) {
			$add(
				$page,
				'' === $slug ? __( 'Homepage', 'bth' ) : __( 'Main page', 'bth' ),
				array(
					'title'   => $texts[0],
					'desc'    => $texts[1],
					'keyword' => $texts[2],
				)
			);
		}
	}
	return $rows;
}

/**
 * Are the saved Rank Math texts the new ones (spaces around ignored)?
 *
 * @param array $cur Saved texts.
 * @param array $new New texts.
 * @return bool
 */
function bth_seo_same( $cur, $new ) {
	foreach ( array_keys( bth_seo_keys() ) as $short ) {
		if ( trim( (string) ( $cur[ $short ] ?? '' ) ) !== trim( (string) ( $new[ $short ] ?? '' ) ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Writes the new texts of a page (keeps the old ones for Undo, once).
 *
 * @param int   $post_id Page ID.
 * @param array $new     New texts.
 */
function bth_seo_apply( $post_id, $new ) {
	if ( ! metadata_exists( 'post', $post_id, BTH_SEO_BACKUP ) ) {
		$old = array();
		foreach ( bth_seo_keys() as $short => $key ) {
			$old[ $short ] = metadata_exists( 'post', $post_id, $key ) ? (string) get_post_meta( $post_id, $key, true ) : null;
		}
		update_post_meta( $post_id, BTH_SEO_BACKUP, wp_slash( $old ) );
	}
	foreach ( bth_seo_keys() as $short => $key ) {
		update_post_meta( $post_id, $key, wp_slash( $new[ $short ] ) );
	}
}

/**
 * Puts back the Rank Math texts saved before "Apply".
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function bth_seo_undo( $post_id ) {
	$old = get_post_meta( $post_id, BTH_SEO_BACKUP, true );
	if ( ! is_array( $old ) ) {
		return false;
	}
	foreach ( bth_seo_keys() as $short => $key ) {
		if ( null === ( $old[ $short ] ?? null ) ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $old[ $short ] ) );
		}
	}
	delete_post_meta( $post_id, BTH_SEO_BACKUP );
	return true;
}

/**
 * Handles "Apply selected" and Undo (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function bth_seo_handle() {
	if ( ! isset( $_POST['bth_seo_apply'] ) && ! isset( $_POST['bth_seo_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'bth_seo_titles', 'bth_seo_nonce' );
	$rows = array();
	foreach ( bth_seo_rows() as $row ) {
		$rows[ $row['id'] ] = $row;
	}
	if ( isset( $_POST['bth_seo_undo'] ) ) {
		$id = absint( $_POST['bth_seo_undo'] );
		/* translators: %s: page title. */
		return array( isset( $rows[ $id ] ) && bth_seo_undo( $id ) ? sprintf( __( '%s: old Rank Math texts put back.', 'bth' ), get_the_title( $id ) ) : __( 'Nothing to undo.', 'bth' ) );
	}
	$lines = array();
	foreach ( array_map( 'absint', (array) wp_unslash( $_POST['bth_seo'] ?? array() ) ) as $id ) {
		if ( isset( $rows[ $id ] ) ) {
			bth_seo_apply( $id, $rows[ $id ]['new'] );
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: new title, description and focus keyword saved.', 'bth' ), get_the_title( $id ) );
		}
	}
	return $lines ? $lines : array( __( 'No row ticked: nothing was changed.', 'bth' ) );
}

/**
 * Prints title / description / keyword of one side of a row.
 *
 * @param array $texts Texts.
 */
function bth_seo_cell( $texts ) {
	$parts = array(
		'title'   => __( 'Title', 'bth' ),
		'desc'    => __( 'Description', 'bth' ),
		'keyword' => __( 'Keyword', 'bth' ),
	);
	foreach ( $parts as $short => $label ) {
		$value = (string) ( $texts[ $short ] ?? '' );
		printf(
			'<p style="margin:0 0 6px"><span class="description">%1$s (%2$d):</span> %3$s</p>',
			esc_html( $label ),
			(int) mb_strlen( $value ),
			'' !== $value ? esc_html( $value ) : '<em>' . esc_html__( '(default)', 'bth' ) . '</em>'
		);
	}
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 */
function bth_seo_section( $lines ) {
	$show = isset( $_GET['bth_seo_preview'] ) || $lines || isset( $_POST['bth_seo_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	?>
	<hr>
	<h2 id="bth-seo-titles"><?php esc_html_e( 'SEO titles', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'New Rank Math titles, descriptions and focus keywords for the pages listed in inc/seo-titles.php (bth_seo_main_pages(), empty for now). Only the ticked rows change, and only these three Rank Math values; the old ones are kept for Undo.', 'bth' ); ?></p>
	<?php if ( ! defined( 'RANK_MATH_VERSION' ) ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Rank Math is not active: the values are saved, but nothing uses them until it is.', 'bth' ); ?></p></div>
	<?php endif; ?>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $bth_line ) : ?>
				<p><?php echo esc_html( $bth_line ); ?></p>
			<?php endforeach; ?>
			<p><strong><?php esc_html_e( 'Purge Breeze + Varnish + Object Cache now.', 'bth' ); ?></strong></p>
		</div>
	<?php endif; ?>
	<?php if ( ! $show ) : ?>
		<form method="post" action="#bth-seo-titles">
			<?php submit_button( __( 'Show SEO titles preview', 'bth' ), 'secondary', 'bth_seo_preview', false ); ?>
		</form>
		<?php
		return;
	endif;
	?>
	<form method="post" action="#bth-seo-titles">
		<?php wp_nonce_field( 'bth_seo_titles', 'bth_seo_nonce' ); ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<td class="check-column"></td>
					<th style="width:18%"><?php esc_html_e( 'Page', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Now (Rank Math)', 'bth' ); ?></th>
					<th><?php esc_html_e( 'New', 'bth' ); ?></th>
					<th style="width:12%"><?php esc_html_e( 'Status', 'bth' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( bth_seo_rows() as $bth_row ) : ?>
					<?php $bth_same = bth_seo_same( $bth_row['cur'], $bth_row['new'] ); // Saved values differ (e.g. texts changed since Apply) = a checkbox again. ?>
					<tr>
						<th scope="row" class="check-column">
							<?php if ( ! $bth_same ) : ?>
								<input type="checkbox" name="bth_seo[]" value="<?php echo esc_attr( $bth_row['id'] ); ?>" aria-label="<?php echo esc_attr( get_the_title( $bth_row['id'] ) ); ?>">
							<?php endif; ?>
						</th>
						<td>
							<strong><a href="<?php echo esc_url( get_edit_post_link( $bth_row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $bth_row['id'] ) ?: __( '(no title)', 'bth' ) ); ?></a></strong><br>
							<span class="description"><?php echo esc_html( $bth_row['group'] . ' · ' . wp_make_link_relative( get_permalink( $bth_row['id'] ) ) . ( 'publish' !== get_post_status( $bth_row['id'] ) ? ' · ' . get_post_status( $bth_row['id'] ) : '' ) ); ?></span>
						</td>
						<td><?php bth_seo_cell( $bth_row['cur'] ); ?></td>
						<td><?php bth_seo_cell( $bth_row['new'] ); ?></td>
						<td>
							<?php if ( $bth_same ) : ?>
								<strong><?php esc_html_e( 'Applied', 'bth' ); ?></strong>
							<?php elseif ( $bth_row['backup'] ) : ?>
								<?php esc_html_e( 'Applied earlier, new texts differ: apply again', 'bth' ); ?>
							<?php else : ?>
								<?php esc_html_e( 'Not applied', 'bth' ); ?>
							<?php endif; ?>
							<?php if ( $bth_row['backup'] ) : ?>
								<br><button type="submit" class="button button-small" name="bth_seo_undo" value="<?php echo esc_attr( $bth_row['id'] ); ?>"><?php esc_html_e( 'Undo', 'bth' ); ?></button>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><?php submit_button( __( 'Apply selected', 'bth' ), 'primary', 'bth_seo_apply', false ); ?></p>
	</form>
	<?php
}

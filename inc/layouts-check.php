<?php
/**
 * Tools → BTH import → "Company pages: words check" (inc/layouts.php):
 * for About, Why choose us, How it works and Hunt vs. Escape Room, the
 * template, the words of the page text, the words the new layout shows,
 * the words missing (should be none), what is left out on purpose, and the
 * About team rows marked "check". Changes nothing.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * The company pages: slug => [template, layout function].
 *
 * @return array<string,array{0:string,1:string}>
 */
function bth_layouts_pages() {
	return array(
		'about-us'            => array( BTH_ABOUT_TEMPLATE, 'bth_about_layout' ),
		'why-choose-us'       => array( BTH_REASONS_TEMPLATE, 'bth_reasons_layout' ),
		'how-it-works'        => array( BTH_STEPS_TEMPLATE, 'bth_steps_layout' ),
		'hunt-vs-escape-room' => array( BTH_COMPARISON_TEMPLATE, 'bth_comparison_layout' ),
	);
}

/**
 * The check of each company page.
 *
 * @return array<int,array>
 */
function bth_layouts_report() {
	$rows = array();
	foreach ( bth_layouts_pages() as $slug => $info ) {
		$page = BTH_ABOUT_TEMPLATE === $info[0] ? ( bth_page_by_template( BTH_ABOUT_TEMPLATE ) ?: bth_page_by_slug( $slug ) ) : bth_page_by_slug( $slug );
		if ( ! $page ) {
			$rows[] = array(
				'slug' => $slug,
				'page' => null,
			);
			continue;
		}
		$layout = call_user_func( $info[1], $page );
		$extra  = '';
		$team   = array();
		if ( BTH_ABOUT_TEMPLATE === $info[0] ) {
			foreach ( bth_about_team_list( $page ) as $member ) {
				if ( $member['show'] && '' !== trim( $member['name'] ) ) {
					$extra .= ' ' . $member['name'] . ' ' . $member['role'];
				} elseif ( $member['show'] ) {
					/* translators: %s: role. */
					$layout['removed'][] = sprintf( __( 'Team row "%s": hidden until it has a name (About box)', 'bth' ), $member['role'] );
				}
				if ( $member['checks'] ) {
					$team[] = $member;
				}
			}
		}
		$rows[] = array(
			'slug'     => $slug,
			'page'     => $page,
			'template' => $info[0],
			'check'    => bth_layout_check( $page, $layout, $extra ),
			'team'     => $team,
		);
	}
	return $rows;
}

/**
 * The section on the Tools page.
 */
function bth_layouts_check_section() {
	$rows = bth_layouts_report();
	?>
	<hr>
	<h2 id="bth-layouts"><?php esc_html_e( 'Company pages: words check', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'About, Why choose us, How it works and Hunt vs. Escape Room keep every word of their text: the new layouts only re-arrange it. "Words now" counts the page text the layout shows (the same word can show twice, e.g. a comparison row). "Missing" should be empty, apart from what is left out on purpose (listed). The template is set by c) Old pages. Changes nothing.', 'bth' ); ?></p>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Template', 'bth' ); ?></th><th><?php esc_html_e( 'Words of the text', 'bth' ); ?></th><th><?php esc_html_e( 'Words now', 'bth' ); ?></th><th><?php esc_html_e( 'Missing words', 'bth' ); ?></th><th><?php esc_html_e( 'Left out on purpose', 'bth' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<?php if ( ! $row['page'] ) : ?>
					<tr><td>/<?php echo esc_html( $row['slug'] ); ?>/</td><td colspan="5"><?php esc_html_e( 'No published page.', 'bth' ); ?></td></tr>
					<?php continue; ?>
				<?php endif; ?>
				<?php
				$bth_now     = get_page_template_slug( $row['page'] );
				$bth_missing = array();
				foreach ( $row['check']['missing'] as $bth_word => $bth_n ) {
					$bth_missing[] = $bth_n > 1 ? $bth_word . ' ×' . $bth_n : $bth_word;
				}
				?>
				<tr>
					<td><a href="<?php echo esc_url( get_permalink( $row['page'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $row['page'] ) ); ?></a></td>
					<td>
						<?php echo esc_html( bth_template_label( $row['template'] ) ); ?>
						<?php if ( $bth_now !== $row['template'] ) : ?>
							<br><strong><?php /* translators: %s: template. */ echo esc_html( sprintf( __( 'Not set yet (now: %s): c) Old pages → Apply', 'bth' ), $bth_now ? bth_template_label( $bth_now ) : __( 'default', 'bth' ) ) ); ?></strong>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( (string) $row['check']['before'] ); ?></td>
					<td><?php echo esc_html( (string) $row['check']['after'] ); ?></td>
					<td><?php echo $bth_missing ? '<strong style="color:#b32d2e">' . esc_html( implode( ', ', $bth_missing ) ) . '</strong>' : '—'; ?></td>
					<td><?php echo $row['check']['removed'] ? esc_html( implode( ' · ', $row['check']['removed'] ) ) : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
	foreach ( $rows as $row ) {
		if ( empty( $row['team'] ) ) {
			continue;
		}
		?>
		<h3><?php esc_html_e( 'About: team rows to check', 'bth' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Fix them in the About box (edit the About page), then Update.', 'bth' ); ?> <a href="<?php echo esc_url( get_edit_post_link( $row['page']->ID ) ); ?>"><?php esc_html_e( 'Edit the About page', 'bth' ); ?></a></p>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Name', 'bth' ); ?></th><th><?php esc_html_e( 'Role', 'bth' ); ?></th><th><?php esc_html_e( 'Photo', 'bth' ); ?></th><th><?php esc_html_e( 'Check', 'bth' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $row['team'] as $bth_member ) : ?>
					<tr>
						<td><?php echo '' !== $bth_member['name'] ? esc_html( $bth_member['name'] ) : '<em>' . esc_html__( '(none)', 'bth' ) . '</em>'; ?></td>
						<td><?php echo esc_html( $bth_member['role'] ); ?></td>
						<td><?php echo esc_html( is_numeric( $bth_member['photo'] ) ? basename( (string) wp_get_attachment_url( (int) $bth_member['photo'] ) ) : basename( $bth_member['photo'] ) ); ?></td>
						<td><?php echo esc_html( implode( '; ', $bth_member['checks'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}

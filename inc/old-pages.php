<?php
/**
 * Tools > "BTH import" > "Old pages": the old pages that get one of the
 * theme's templates (Preview → Apply → Undo; nothing is deleted):
 * about-us → About page, contact-us → Contact page, treasure-hunts → All
 * hunts, by-event / corporate / locations → Hub page, blogs → the Posts
 * page (Settings → Reading). The old template and
 * Elementor meta are backed up, then _elementor_edit_mode is removed.
 *
 * Every other old page stays at its URL, with its text and Rank Math SEO
 * (no redirects): the Elementor converter (inc/elementor-convert.php) gives
 * it the Keyword page design.
 *
 * An earlier version also redirected old pages (301 + Draft). "Undo last
 * plan" still undoes such a run completely: pages published again, their
 * redirects removed.
 *
 * Admins only (the BTH import page), nonce-protected.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: the Apply runs (backups), the last one is undone first. */
define( 'BTH_OLDPAGES_RUNS', 'bth_oldpages_runs' );

/**
 * a) Pages that get a template: slug => template file ('posts' = the Posts
 * page of Settings → Reading).
 *
 * @return array<string,string>
 */
function bth_oldpages_templates() {
	return array(
		'about-us'            => BTH_ABOUT_TEMPLATE,
		'why-choose-us'       => BTH_REASONS_TEMPLATE,
		'how-it-works'        => BTH_STEPS_TEMPLATE,
		'hunt-vs-escape-room' => BTH_COMPARISON_TEMPLATE,
		'contact-us'          => BTH_CONTACT_TEMPLATE,
		'treasure-hunts'      => BTH_HUNTS_TEMPLATE,
		'by-event'            => BTH_HUB_TEMPLATE,
		'corporate'           => BTH_HUB_TEMPLATE,
		'locations'           => BTH_HUB_TEMPLATE,
		'blogs'               => 'posts',
	);
}

/**
 * Is this a WooCommerce page (shop, cart, checkout, account, terms, or a
 * page holding a WooCommerce shortcode / block)?
 *
 * @param WP_Post $page Page.
 * @return bool
 */
function bth_oldpages_is_woo( $page ) {
	foreach ( array( 'shop', 'cart', 'checkout', 'myaccount', 'terms' ) as $key ) {
		if ( (int) get_option( 'woocommerce_' . $key . '_page_id' ) === (int) $page->ID ) {
			return true;
		}
	}
	return in_array( $page->post_name, array( 'shop', 'cart', 'checkout', 'my-account' ), true )
		|| false !== strpos( (string) $page->post_content, '[woocommerce_' )
		|| false !== strpos( (string) $page->post_content, '<!-- wp:woocommerce/' );
}

/**
 * Pages of the new site, never part of the plan: made by the import or
 * taken over, activity / category pages, the homepage.
 *
 * @param WP_Post $page Page.
 * @return bool
 */
function bth_oldpages_is_new( $page ) {
	return (int) get_option( 'page_on_front' ) === (int) $page->ID
		|| (bool) get_post_meta( $page->ID, '_bth_import', true )
		|| in_array( get_page_template_slug( $page ), array( BTH_ACTIVITY_TEMPLATE, BTH_CATEGORY_TEMPLATE ), true );
}

/**
 * The plan, from the published pages: the template rows and the other old
 * pages (kept at their URL).
 *
 * @return array{template:array,others:WP_Post[],missing:string[]}
 */
function bth_oldpages_plan() {
	$plan      = array(
		'template' => array(),
		'others'   => array(),
		'missing'  => array(),
	);
	$templates = bth_oldpages_templates();
	$pages     = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	$found     = array();
	foreach ( $pages as $page ) {
		if ( bth_oldpages_is_new( $page ) || bth_oldpages_is_woo( $page ) ) {
			continue;
		}
		$slug    = (string) $page->post_name;
		$found[] = $slug;
		if ( isset( $templates[ $slug ] ) ) {
			$want               = $templates[ $slug ];
			$done               = 'posts' === $want ? (int) get_option( 'page_for_posts' ) === (int) $page->ID : get_page_template_slug( $page ) === $want;
			$plan['template'][] = array(
				'page' => $page,
				'want' => $want,
				'done' => $done && 'builder' !== get_post_meta( $page->ID, '_elementor_edit_mode', true ),
			);
			continue;
		}
		if ( (int) get_option( 'page_for_posts' ) === (int) $page->ID || in_array( get_page_template_slug( $page ), array( BTH_ABOUT_TEMPLATE, BTH_CONTACT_TEMPLATE, BTH_HUNTS_TEMPLATE, BTH_HUB_TEMPLATE ), true ) ) {
			continue;
		}
		$plan['others'][] = $page;
	}
	foreach ( array_keys( $templates ) as $slug ) {
		if ( ! in_array( $slug, $found, true ) ) {
			$plan['missing'][] = $slug;
		}
	}
	return $plan;
}

/**
 * Backup of a page's template and Elementor meta.
 *
 * @param int $id Page ID.
 * @return array
 */
function bth_oldpages_backup( $id ) {
	$backup = array(
		'template'  => (string) get_post_meta( $id, '_wp_page_template', true ),
		'elementor' => array(),
	);
	foreach ( bth_takeover_elementor_keys() as $key ) {
		$backup['elementor'][ $key ] = metadata_exists( 'post', $id, $key ) ? get_post_meta( $id, $key, true ) : null;
	}
	return $backup;
}

/**
 * Applies the ticked rows.
 *
 * @param string[] $keys "tpl:123", "redir:456".
 * @return string[] Result lines.
 */
function bth_oldpages_apply( $keys ) {
	$plan  = bth_oldpages_plan();
	$keys  = array_map( 'strval', (array) $keys );
	$run   = array(
		'time'      => time(),
		'templates' => array(),
		'reading'   => null,
		'drafted'   => array(),
		'redirects' => array(),
	);
	$lines = array();

	// a) Templates.
	foreach ( $plan['template'] as $row ) {
		$id = (int) $row['page']->ID;
		if ( $row['done'] || ! in_array( 'tpl:' . $id, $keys, true ) ) {
			continue;
		}
		$run['templates'][ $id ] = bth_oldpages_backup( $id );
		if ( 'posts' === $row['want'] ) {
			if ( 'page' !== get_option( 'show_on_front' ) ) {
				unset( $run['templates'][ $id ] );
				/* translators: %s: page title. */
				$lines[] = sprintf( __( '%s: not set as the Posts page, the homepage shows the latest posts (Settings → Reading: choose a static homepage first).', 'bth' ), $row['page']->post_title );
				continue;
			}
			$run['reading'] = (int) get_option( 'page_for_posts' );
			update_option( 'page_for_posts', $id );
			/* translators: %s: page title. */
			$lines[] = sprintf( __( '%s: now the Posts page (Settings → Reading).', 'bth' ), $row['page']->post_title );
		} else {
			update_post_meta( $id, '_wp_page_template', $row['want'] );
			/* translators: 1: page title, 2: template. */
			$lines[] = sprintf( __( '%1$s: template "%2$s".', 'bth' ), $row['page']->post_title, bth_template_label( $row['want'] ) );
		}
		delete_post_meta( $id, '_elementor_edit_mode' ); // Elementor stops rendering it (its data stays).
		clean_post_cache( $id );
	}

	if ( $run['templates'] || $run['redirects'] ) {
		$runs   = get_option( BTH_OLDPAGES_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $run;
		update_option( BTH_OLDPAGES_RUNS, $runs, false );
	}
	array_unshift(
		$lines,
		sprintf(
			/* translators: %d: pages. */
			__( '%d pages got their template (nothing deleted).', 'bth' ),
			count( $run['templates'] )
		)
	);
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * Undo of the last Apply.
 *
 * @return string[] Result lines.
 */
function bth_oldpages_undo() {
	$runs = get_option( BTH_OLDPAGES_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'bth' ) );
	}
	$run = array_pop( $runs );
	foreach ( (array) $run['drafted'] as $id => $status ) {
		if ( get_post( $id ) ) {
			wp_update_post(
				array(
					'ID'          => (int) $id,
					'post_status' => $status,
				)
			);
		}
	}
	$done = (array) get_option( defined( 'BTH_REDIRECTS_OPTION' ) ? BTH_REDIRECTS_OPTION : 'bth_launch_redirects', array() );
	foreach ( (array) $run['redirects'] as $source ) {
		if ( isset( $done[ $source ] ) && function_exists( 'bth_redirection_ready' ) && bth_redirection_ready() ) {
			bth_redirect_undo( $source );
		}
		bth_redirect_map_remove( $source );
	}
	foreach ( (array) $run['templates'] as $id => $old ) {
		if ( ! get_post( $id ) ) {
			continue;
		}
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
		clean_post_cache( $id );
	}
	if ( null !== $run['reading'] ) {
		update_option( 'page_for_posts', (int) $run['reading'] );
	}
	if ( $runs ) {
		update_option( BTH_OLDPAGES_RUNS, $runs, false );
	} else {
		delete_option( BTH_OLDPAGES_RUNS );
	}
	return array(
		sprintf(
			/* translators: 1: pages, 2: redirects. */
			__( 'Last plan undone: %1$d templates put back, %2$d redirects removed and their pages published again.', 'bth' ),
			count( (array) $run['templates'] ),
			count( (array) $run['redirects'] )
		),
		bth_purge_caches_line(),
	);
}

/**
 * Handles the section's buttons.
 *
 * @return array{0:string[],1:bool} [result lines, show the preview].
 */
function bth_oldpages_handle() {
	if ( isset( $_POST['bth_old_preview'] ) ) {
		check_admin_referer( 'bth_oldpages', 'bth_old_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_old_apply'] ) ) {
		check_admin_referer( 'bth_oldpages', 'bth_old_nonce' );
		return array( bth_oldpages_apply( array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['bth_old'] ?? array() ) ) ), true );
	}
	if ( isset( $_POST['bth_old_undo'] ) ) {
		check_admin_referer( 'bth_oldpages', 'bth_old_nonce' );
		return array( bth_oldpages_undo(), true );
	}
	return array( array(), false );
}

/**
 * A page cell: title (edit link), full URL, template, Elementor.
 *
 * @param WP_Post $page Page.
 */
function bth_oldpages_page_cell( $page ) {
	$template = get_page_template_slug( $page );
	printf(
		'<a href="%1$s"><strong>%2$s</strong></a><br><a href="%3$s" target="_blank" rel="noopener">%3$s</a><br><span class="description">%4$s%5$s</span>',
		esc_url( get_edit_post_link( $page->ID ) ),
		esc_html( get_the_title( $page ) ?: $page->post_name ),
		esc_url( get_permalink( $page ) ),
		esc_html( $template ? bth_template_label( $template ) : __( 'default template', 'bth' ) ),
		bth_takeover_has_elementor( $page->ID ) ? esc_html( ' · ' . __( 'Elementor', 'bth' ) ) : ''
	);
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 * @param bool     $show  Show the preview.
 */
function bth_oldpages_section( $lines, $show ) {
	?>
	<hr>
	<h2 id="bth-old-pages"><?php esc_html_e( 'c) Old pages', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'About us, Contact us, Treasure hunts, the hubs (By event, Corporate, Locations) and Blogs get the theme’s templates (old template and Elementor meta backed up, then Elementor stops rendering them). Every other old page keeps its URL, text and Rank Math SEO: no redirects. Preview first; "Undo last plan" puts everything back, including the redirects and drafts of an earlier version of this tool.', 'bth' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $bth_line ) : ?>
				<p><?php echo esc_html( $bth_line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-old-pages">
		<?php wp_nonce_field( 'bth_oldpages', 'bth_old_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview old pages', 'bth' ), 'secondary', 'bth_old_preview', false ); ?>
		<?php else : ?>
			<?php $plan = bth_oldpages_plan(); ?>
			<h3><?php esc_html_e( 'a) New templates', 'bth' ); ?></h3>
			<?php if ( ! $plan['template'] ) : ?>
				<p><?php esc_html_e( 'None of these pages exists (or they are done).', 'bth' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr><td class="check-column"></td><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'What happens', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $plan['template'] as $bth_row ) : ?>
							<tr>
								<th scope="row" class="check-column">
									<?php if ( ! $bth_row['done'] ) : ?>
										<input type="checkbox" name="bth_old[]" value="<?php echo esc_attr( 'tpl:' . $bth_row['page']->ID ); ?>" checked>
									<?php endif; ?>
								</th>
								<td><?php bth_oldpages_page_cell( $bth_row['page'] ); ?></td>
								<td>
									<?php
									if ( $bth_row['done'] ) {
										esc_html_e( 'Done: no change.', 'bth' );
									} elseif ( 'posts' === $bth_row['want'] ) {
										esc_html_e( 'Set as the Posts page (Settings → Reading); Elementor stops rendering it.', 'bth' );
										if ( 'page' !== get_option( 'show_on_front' ) ) {
											echo '<br><strong>' . esc_html__( 'The homepage shows the latest posts: choose a static homepage first.', 'bth' ) . '</strong>';
										} elseif ( (int) get_option( 'page_for_posts' ) ) {
											/* translators: %s: page title. */
											echo '<br><span class="description">' . esc_html( sprintf( __( 'Replaces the current Posts page: %s', 'bth' ), get_the_title( (int) get_option( 'page_for_posts' ) ) ) ) . '</span>';
										}
									} else {
										/* translators: %s: template. */
										echo esc_html( sprintf( __( 'Template "%s"; Elementor stops rendering it (its data is kept).', 'bth' ), bth_template_label( $bth_row['want'] ) ) );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<?php if ( $plan['missing'] ) : ?>
				<p class="description">
					<?php
					/* translators: %s: slugs. */
					echo esc_html( sprintf( __( 'Not found as a published page: %s', 'bth' ), implode( ', ', $plan['missing'] ) ) );
					?>
				</p>
			<?php endif; ?>
			<p>
				<?php submit_button( __( 'Apply ticked rows', 'bth' ), 'primary', 'bth_old_apply', false ); ?>
				<?php if ( get_option( BTH_OLDPAGES_RUNS ) ) : ?>
					<?php submit_button( __( 'Undo last plan', 'bth' ), 'secondary', 'bth_old_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back the templates, statuses and Posts page of the last plan, and remove its redirects?', 'bth' ) ) . "');" ) ); ?>
				<?php endif; ?>
			</p>

			<h3><?php esc_html_e( 'Other old pages: kept at their URL', 'bth' ); ?></h3>
			<?php if ( ! $plan['others'] ) : ?>
				<p><?php esc_html_e( 'None.', 'bth' ); ?></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'They keep their URL, text and Rank Math SEO (WooCommerce pages left out). The Elementor converter below gives them the Keyword page design.', 'bth' ); ?></p>
				<table class="widefat striped">
					<tbody>
						<?php foreach ( $plan['others'] as $bth_page ) : ?>
							<tr><td><?php bth_oldpages_page_cell( $bth_page ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( ! $show && get_option( BTH_OLDPAGES_RUNS ) ) : ?>
			<?php submit_button( __( 'Undo last plan', 'bth' ), 'secondary', 'bth_old_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back the templates, statuses and Posts page of the last plan, and remove its redirects?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}

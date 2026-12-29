<?php
/**
 * Tools > "BTH import" > "Elementor leftovers check".
 *
 * Lists (nothing is changed):
 * 1. every published page and post whose Elementor data (_elementor_data)
 *    holds widgets that show nothing once Elementor is off: form, posts /
 *    loop grid / archive posts, gallery / image carousel / media carousel,
 *    slides, testimonial carousel, nav menu, video playlist, shortcode,
 *    template. The basic "Image gallery" widget is not listed: Elementor
 *    saves it as a WordPress [gallery], which still works;
 * 2. published pages whose cleaned text is under 40 words (not the pages
 *    a template fills: homepage, blog, activity, category, about, contact).
 *
 * Words are counted on the text saved in the page (post_content: what shows
 * once Elementor is off), after the theme's cleaner (inc/content-cleaner.php)
 * took the old prices, buttons and short lines out.
 *
 * Admins only, loaded in the admin only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Pages under this many words (cleaned text) are listed. */
define( 'BTH_SHORT_PAGE_WORDS', 40 );

/**
 * Elementor widgets that show nothing without Elementor: type => label.
 *
 * @return array<string,string>
 */
function bth_elementor_empty_widgets() {
	return array(
		'form'                 => __( 'Form', 'bth' ),
		'posts'                => __( 'Posts', 'bth' ),
		'loop-grid'            => __( 'Loop grid', 'bth' ),
		'loop-carousel'        => __( 'Loop carousel', 'bth' ),
		'archive-posts'        => __( 'Archive posts', 'bth' ),
		'gallery'              => __( 'Gallery', 'bth' ),
		'image-carousel'       => __( 'Image carousel', 'bth' ),
		'media-carousel'       => __( 'Media carousel', 'bth' ),
		'slides'               => __( 'Slides', 'bth' ),
		'testimonial-carousel' => __( 'Testimonial carousel', 'bth' ),
		'nav-menu'             => __( 'Nav menu', 'bth' ),
		'video-playlist'       => __( 'Video playlist', 'bth' ),
		'shortcode'            => __( 'Shortcode', 'bth' ),
		'template'             => __( 'Template', 'bth' ),
	);
}

/**
 * Counts the listed widgets in a post's Elementor data.
 *
 * @param int $post_id Post ID.
 * @return array<string,int> Widget type => count (only listed types).
 */
function bth_elementor_widgets_of( $post_id ) {
	$data = get_post_meta( $post_id, '_elementor_data', true );
	if ( is_string( $data ) && '' !== $data ) {
		$data = json_decode( $data, true );
	}
	$found = array();
	if ( is_array( $data ) ) {
		bth_elementor_walk( $data, bth_elementor_empty_widgets(), $found );
	}
	return $found;
}

/**
 * Walks Elementor elements (sections, columns, containers, widgets).
 *
 * @param array              $elements Elements.
 * @param array              $types    Types to count.
 * @param array<string,int>  $found    Counts, by reference.
 */
function bth_elementor_walk( $elements, $types, &$found ) {
	foreach ( $elements as $element ) {
		if ( ! is_array( $element ) ) {
			continue;
		}
		$type = (string) ( $element['widgetType'] ?? '' );
		if ( 'widget' === ( $element['elType'] ?? '' ) && isset( $types[ $type ] ) ) {
			$found[ $type ] = ( $found[ $type ] ?? 0 ) + 1;
		}
		if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
			bth_elementor_walk( $element['elements'], $types, $found );
		}
	}
}

/**
 * Words of a post's cleaned text (post_content, as without Elementor).
 *
 * @param WP_Post $post Post.
 * @return int
 */
function bth_elementor_words( $post ) {
	$html   = wpautop( (string) $post->post_content );
	$result = bth_clean_content( $html, bth_content_clean_args( $post ) );
	$text   = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $result['html'] ) ), ENT_QUOTES, 'UTF-8' );
	return bth_word_count( $text );
}

/**
 * What the page's template does with the text, when it is not shown.
 *
 * @param WP_Post $post Page.
 * @return string '' when the text is shown.
 */
function bth_elementor_note( $post ) {
	if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return __( 'Homepage: its text is not shown (the homepage template fills it).', 'bth' );
	}
	if ( (int) get_option( 'page_for_posts' ) === (int) $post->ID ) {
		return __( 'Blog page: its text is not shown (list of posts).', 'bth' );
	}
	if ( in_array( get_page_template_slug( $post ), array( BTH_ACTIVITY_TEMPLATE, BTH_CATEGORY_TEMPLATE ), true ) ) {
		return __( 'Activity / category page: the box fills the page; old text shows under it.', 'bth' );
	}
	if ( in_array( get_page_template_slug( $post ), array( BTH_ABOUT_TEMPLATE, BTH_CONTACT_TEMPLATE ), true ) ) {
		return __( 'About / contact page: the template fills the page; its text is optional.', 'bth' );
	}
	return '';
}

/**
 * Runs the check.
 *
 * @return array{checked:int,elementor:int,widgets:array,short:array}
 */
function bth_elementor_check() {
	$ids    = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => array(
				'type'  => 'ASC',
				'title' => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$result = array(
		'checked'   => count( $ids ),
		'elementor' => 0,
		'widgets'   => array(),
		'short'     => array(),
	);
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		if ( '' !== (string) get_post_meta( $id, '_elementor_edit_mode', true ) || metadata_exists( 'post', $id, '_elementor_data' ) ) {
			++$result['elementor'];
		}
		$widgets = bth_elementor_widgets_of( $id );
		$page    = 'page' === $post->post_type;
		if ( ! $widgets && ! $page ) {
			continue;
		}
		$row = array(
			'id'       => (int) $id,
			'type'     => $page ? __( 'Page', 'bth' ) : __( 'Post', 'bth' ),
			'template' => $page ? bth_elementor_template_name( $post ) : '',
			'widgets'  => $widgets,
			'words'    => bth_elementor_words( $post ),
			'note'     => $page ? bth_elementor_note( $post ) : '',
		);
		if ( $widgets ) {
			$result['widgets'][] = $row;
		}
		// Short text only matters where the text is the page (no template fills it).
		if ( $page && $row['words'] < BTH_SHORT_PAGE_WORDS && '' === $row['note'] ) {
			$result['short'][] = $row;
		}
	}
	return $result;
}

/**
 * Template name of a page.
 *
 * @param WP_Post $post Page.
 * @return string
 */
function bth_elementor_template_name( $post ) {
	$file = get_page_template_slug( $post );
	if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return __( 'Homepage', 'bth' );
	}
	if ( '' === $file || 'default' === $file ) {
		return __( 'Standard page', 'bth' );
	}
	return bth_template_label( $file );
}

/**
 * "form ×2, slides" for a row.
 *
 * @param array<string,int> $widgets Counts.
 * @return string
 */
function bth_elementor_widget_list( $widgets ) {
	$labels = bth_elementor_empty_widgets();
	$out    = array();
	foreach ( $widgets as $type => $count ) {
		$out[] = ( $labels[ $type ] ?? $type ) . ( $count > 1 ? ' ×' . $count : '' );
	}
	return implode( ', ', $out );
}

/**
 * Prints the title / URL / edit cells shared by both tables.
 *
 * @param array $row Row.
 */
function bth_elementor_row_start( $row ) {
	$url = get_permalink( $row['id'] );
	?>
	<td>
		<strong><?php echo esc_html( get_the_title( $row['id'] ) ?: __( '(no title)', 'bth' ) ); ?></strong><br>
		<span class="description"><?php echo esc_html( $row['type'] . ( '' !== $row['template'] ? ' · ' . $row['template'] : '' ) ); ?></span>
	</td>
	<td><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( $url ) ); ?></a></td>
	<?php
}

/**
 * Prints the "Edit" cell (plus "Edit with Elementor" when it is active).
 *
 * @param array $row Row.
 */
function bth_elementor_edit_cell( $row ) {
	?>
	<td>
		<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'bth' ); ?></a>
		<?php if ( did_action( 'elementor/loaded' ) && $row['widgets'] ) : ?>
			<a class="button button-small" href="<?php echo esc_url( admin_url( 'post.php?post=' . $row['id'] . '&action=elementor' ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'bth' ); ?></a>
		<?php endif; ?>
	</td>
	<?php
}

/**
 * The section on the Tools page: explanation, button, the two tables.
 *
 * @param array|null $result Result of bth_elementor_check(), null = not run.
 */
function bth_elementor_check_section( $result ) {
	?>
	<hr>
	<h2 id="bth-elementor-check"><?php esc_html_e( 'Elementor leftovers check', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'Lists every published page and post with Elementor widgets that show nothing without Elementor (form, posts / loop grid / archive posts, gallery / image carousel / media carousel, slides, testimonial carousel, nav menu, video playlist, shortcode, template), and the published pages whose cleaned text is under 40 words. Words are counted on the text saved in the page (what shows once Elementor is off), after the theme\'s cleaner. Nothing is changed.', 'bth' ); ?></p>
	<form method="post" action="#bth-elementor-check">
		<?php wp_nonce_field( 'bth_elementor_check', 'bth_elementor_nonce' ); ?>
		<?php submit_button( __( 'Run Elementor check', 'bth' ), 'secondary', 'bth_elementor_run', false ); ?>
	</form>
	<?php
	if ( null === $result ) {
		return;
	}
	?>
	<p>
		<?php
		printf(
			/* translators: 1: pages and posts checked, 2: with Elementor data, 3: with widgets, 4: short pages. */
			esc_html__( '%1$d published pages and posts checked · %2$d built with Elementor · %3$d with widgets that show nothing · %4$d pages under 40 words', 'bth' ),
			(int) $result['checked'],
			(int) $result['elementor'],
			count( $result['widgets'] ),
			count( $result['short'] )
		);
		?>
	</p>

	<h3><?php esc_html_e( '1. Widgets that show nothing without Elementor', 'bth' ); ?></h3>
	<?php if ( ! $result['widgets'] ) : ?>
		<p><?php esc_html_e( 'None found.', 'bth' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Title', 'bth' ); ?></th>
					<th><?php esc_html_e( 'URL', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Widgets found', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Words', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Edit', 'bth' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $result['widgets'] as $bth_row ) : ?>
					<tr>
						<?php bth_elementor_row_start( $bth_row ); ?>
						<td>
							<?php echo esc_html( bth_elementor_widget_list( $bth_row['widgets'] ) ); ?>
							<?php if ( '' !== $bth_row['note'] ) : ?>
								<br><span class="description"><?php echo esc_html( $bth_row['note'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo $bth_row['words'] < BTH_SHORT_PAGE_WORDS ? '<strong>' . esc_html( $bth_row['words'] ) . '</strong>' : esc_html( $bth_row['words'] ); ?></td>
						<?php bth_elementor_edit_cell( $bth_row ); ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h3>
		<?php
		/* translators: %d: number of words. */
		echo esc_html( sprintf( __( '2. Pages under %d words (cleaned text)', 'bth' ), BTH_SHORT_PAGE_WORDS ) );
		?>
	</h3>
	<?php if ( ! $result['short'] ) : ?>
		<p><?php esc_html_e( 'None found.', 'bth' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Title', 'bth' ); ?></th>
					<th><?php esc_html_e( 'URL', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Widgets found', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Words', 'bth' ); ?></th>
					<th><?php esc_html_e( 'Edit', 'bth' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $result['short'] as $bth_row ) : ?>
					<tr>
						<?php bth_elementor_row_start( $bth_row ); ?>
						<td>
							<?php echo esc_html( $bth_row['widgets'] ? bth_elementor_widget_list( $bth_row['widgets'] ) : '—' ); ?>
							<?php if ( '' !== $bth_row['note'] ) : ?>
								<br><span class="description"><?php echo esc_html( $bth_row['note'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><strong><?php echo esc_html( $bth_row['words'] ); ?></strong></td>
						<?php bth_elementor_edit_cell( $bth_row ); ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}

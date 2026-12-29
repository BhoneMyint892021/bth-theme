<?php
/**
 * The "Activity box" and "Category box" in the page editor (like the MRB
 * Bike box), shown on pages saved with the "Activity page" / "Category
 * page" template (choose the template, save, and the box appears).
 *
 * Activity box: category (= parent page), also list in other categories,
 * short tagline, area, group size, meeting point, highlights, good-to-know
 * lines, card and menu texts, teaser video, photos, questions, "Ask for a
 * quote only", the page content of the TB templates (About this experience,
 * Highlights, What's included, Why / Who, Schedule: inc/activity-content.php),
 * the length when there is no version, and the versions (label, length,
 * area, description, highlights, teaser video, price tiers "10–20 | 3000",
 * and their own page content). Every price on the site comes from here.
 *
 * Category box: H1, intro, facts ({from} = the lowest price of its
 * activities), homepage card text, count word, "All …" link label,
 * questions.
 *
 * Text in [square brackets] is a placeholder: the box lists them at the
 * top, the site never shows them.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_page', 'bth_add_boxes' );
/**
 * Adds the box that fits the page's template.
 *
 * @param WP_Post $post Page.
 */
function bth_add_boxes( $post ) {
	$template = get_page_template_slug( $post );
	if ( BTH_ACTIVITY_TEMPLATE === $template ) {
		add_meta_box( 'bth-activity', __( 'Activity box', 'bth' ), 'bth_activity_box', 'page', 'normal', 'high' );
	} elseif ( BTH_CATEGORY_TEMPLATE === $template ) {
		add_meta_box( 'bth-category', __( 'Category box', 'bth' ), 'bth_category_box', 'page', 'normal', 'high' );
	}
}

/**
 * Field labels of the boxes: meta key => label (for the placeholder list).
 *
 * @return array<string,string>
 */
function bth_box_labels() {
	return array(
		'_bth_tagline'     => __( 'Short tagline', 'bth' ),
		'_bth_area'        => __( 'Area', 'bth' ),
		'_bth_group'       => __( 'Group size', 'bth' ),
		'_bth_meeting'     => __( 'Meeting point', 'bth' ),
		'_bth_highlights'  => __( 'Highlights', 'bth' ),
		'_bth_know'        => __( 'Good to know', 'bth' ),
		'_bth_card'        => __( 'Card text', 'bth' ),
		'_bth_menu_meta'   => __( 'Menu meta', 'bth' ),
		'_bth_menu_column' => __( 'Menu column', 'bth' ),
		'_bth_faq'         => __( 'Questions', 'bth' ),
		'_bth_cat_h1'      => __( 'H1', 'bth' ),
		'_bth_cat_intro'   => __( 'Intro', 'bth' ),
		'_bth_cat_facts'   => __( 'Facts', 'bth' ),
		'_bth_cat_card'    => __( 'Homepage card text', 'bth' ),
	);
}

/**
 * Fields of a page's box that still hold a placeholder ("[PRICE]").
 *
 * @param int $post_id Page ID.
 * @return string[] Field labels.
 */
function bth_box_placeholders( $post_id ) {
	$found = array();
	if ( ! bth_is_activity_page( $post_id ) && ! bth_is_category_page( $post_id ) ) {
		return $found;
	}
	foreach ( bth_box_labels() as $key => $label ) {
		if ( bth_has_placeholder( (string) get_post_meta( $post_id, $key, true ) ) ) {
			$found[] = $label;
		}
	}
	foreach ( bth_get_versions( $post_id ) as $version ) {
		foreach ( array( 'label', 'duration', 'area', 'description' ) as $part ) {
			if ( bth_has_placeholder( $version[ $part ] ) ) {
				/* translators: %s: version label. */
				$found[] = sprintf( __( 'Version "%s"', 'bth' ), $version['label'] );
				break;
			}
		}
	}
	return array_values( array_unique( $found ) );
}

/**
 * Prints one text / textarea row of a box.
 *
 * @param string $name  Field name.
 * @param string $label Label.
 * @param string $value Value.
 * @param string $help  Help text.
 * @param int    $rows  0 = one-line input, else textarea rows.
 */
function bth_box_field( $name, $label, $value, $help = '', $rows = 0 ) {
	$id    = 'bth-' . sanitize_key( str_replace( array( '[', ']' ), '-', $name ) );
	$class = bth_has_placeholder( $value ) ? ' bth-box__field--ph' : '';
	echo '<p class="bth-box__field' . esc_attr( $class ) . '"><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $label ) . '</strong></label>';
	if ( $rows ) {
		printf( '<textarea id="%1$s" name="%2$s" rows="%3$d" class="widefat">%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), (int) $rows, esc_textarea( $value ) );
	} else {
		printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="widefat">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
	}
	if ( '' !== $help ) {
		echo '<span class="description">' . esc_html( $help ) . '</span>';
	}
	echo '</p>';
}

/**
 * Admin styles of the boxes (inline, only on the page editor).
 */
function bth_box_styles() {
	?>
	<style>
		.bth-box__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:0 20px}
		.bth-box__field{margin:0 0 14px}.bth-box__field label{display:block;margin-bottom:4px}
		.bth-box__field .description{display:block;margin-top:3px}
		.bth-box__field--ph input,.bth-box__field--ph textarea{border-color:#d63638;background:#fcf0f1}
		.bth-box__version{border:1px solid #dcdcde;border-radius:6px;padding:12px 14px;margin:0 0 14px;background:#f6f7f7}
		.bth-box__version h4{margin:0 0 10px}.bth-box__version--new{background:#fff;border-style:dashed}
		.bth-box__photos{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.bth-box__photos img{width:72px;height:54px;object-fit:cover;border-radius:4px}
		.bth-box h3{margin:18px 0 10px;padding-top:12px;border-top:1px solid #dcdcde}
	</style>
	<?php
}

/**
 * The Activity box.
 *
 * @param WP_Post $post Page.
 */
function bth_activity_box( $post ) {
	wp_nonce_field( 'bth_activity_box', 'bth_activity_nonce' );
	bth_box_styles();
	$get      = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	$cats     = get_pages(
		array(
			'hierarchical' => false,
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => BTH_CATEGORY_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
			'sort_column' => 'menu_order,post_title',
		)
	);
	$also     = array_map( 'intval', (array) get_post_meta( $post->ID, '_bth_also_in', true ) );
	$listed   = absint( get_post_meta( $post->ID, '_bth_listed_in', true ) );
	$check    = $get( '_bth_check' );
	$missing  = bth_box_placeholders( $post->ID );
	$versions = get_post_meta( $post->ID, '_bth_versions', true );
	$versions = is_array( $versions ) ? array_values( $versions ) : array();
	?>
	<div class="bth-box">
		<?php if ( $check ) : ?>
			<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'To check:', 'bth' ); ?></strong> <?php echo esc_html( $check ); ?></p></div>
		<?php endif; ?>
		<?php if ( $missing ) : ?>
			<div class="notice notice-info inline"><p><strong><?php esc_html_e( 'Placeholders, not shown on the site until filled:', 'bth' ); ?></strong> <?php echo esc_html( implode( ', ', $missing ) ); ?></p></div>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'Text in [square brackets] is a placeholder: it stays here and is never shown on the site. Prices: one tier per line, "group size | price per person in THB", smallest group first.', 'bth' ); ?></p>

		<div class="bth-box__grid">
			<p class="bth-box__field">
				<label for="bth-category"><strong><?php esc_html_e( 'Category (parent page)', 'bth' ); ?></strong></label>
				<select id="bth-category" name="bth_category" class="widefat">
					<option value="0"><?php esc_html_e( '— none —', 'bth' ); ?></option>
					<?php foreach ( $cats as $bth_cat ) : ?>
						<option value="<?php echo esc_attr( $bth_cat->ID ); ?>"<?php selected( (int) $post->post_parent, (int) $bth_cat->ID ); ?>><?php echo esc_html( get_the_title( $bth_cat ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="hidden" name="bth_category_was" value="<?php echo esc_attr( (int) $post->post_parent ); ?>">
				<span class="description"><?php esc_html_e( 'The URL becomes /category/this-page/.', 'bth' ); ?></span>
			</p>
			<p class="bth-box__field">
				<label for="bth-listed-in"><strong><?php esc_html_e( 'Listed in', 'bth' ); ?></strong></label>
				<select id="bth-listed-in" name="bth_listed_in" class="widefat">
					<option value="0"><?php esc_html_e( '— its category (parent page) —', 'bth' ); ?></option>
					<?php foreach ( $cats as $bth_cat ) : ?>
						<?php if ( (int) $bth_cat->ID !== (int) $post->post_parent ) : ?>
							<option value="<?php echo esc_attr( $bth_cat->ID ); ?>"<?php selected( $listed, (int) $bth_cat->ID ); ?>><?php echo esc_html( get_the_title( $bth_cat ) ); ?></option>
						<?php endif; ?>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( 'Shown in this category (cards, menu, counts, prices) instead of its parent. The URL and breadcrumb keep the parent.', 'bth' ); ?></span>
			</p>
			<div class="bth-box__field">
				<strong><?php esc_html_e( 'Also list in', 'bth' ); ?></strong><br>
				<?php foreach ( $cats as $bth_cat ) : ?>
					<?php if ( (int) $bth_cat->ID !== (int) $post->post_parent ) : ?>
						<label><input type="checkbox" name="bth_also_in[]" value="<?php echo esc_attr( $bth_cat->ID ); ?>"<?php checked( in_array( (int) $bth_cat->ID, $also, true ) ); ?>> <?php echo esc_html( get_the_title( $bth_cat ) ); ?></label><br>
					<?php endif; ?>
				<?php endforeach; ?>
				<span class="description"><?php esc_html_e( 'Shown on these category pages and dropdowns too.', 'bth' ); ?></span>
			</div>
		</div>

		<?php bth_box_field( 'bth_tagline', __( 'Short tagline', 'bth' ), $get( '_bth_tagline' ), __( 'One sentence under the title.', 'bth' ), 2 ); ?>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_area', __( 'Area', 'bth' ), $get( '_bth_area' ), __( 'Chip under the title, e.g. "Klong Toey & Bang Kachao". A version can have its own.', 'bth' ) ); ?>
			<?php bth_box_field( 'bth_group', __( 'Group size', 'bth' ), $get( '_bth_group' ), __( 'e.g. "10 to 200 people". Empty = from the price tiers.', 'bth' ) ); ?>
		</div>
		<?php bth_box_field( 'bth_meeting', __( 'Meeting point', 'bth' ), $get( '_bth_meeting' ), __( 'Empty = no "Meeting point" card.', 'bth' ), 2 ); ?>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_highlights', __( 'Highlights (one per line)', 'bth' ), $get( '_bth_highlights' ), __( '"What you’ll do" ticks. A version with its own highlights shows those instead.', 'bth' ), 5 ); ?>
			<?php bth_box_field( 'bth_know', __( 'Good to know (one per line)', 'bth' ), $get( '_bth_know' ), '', 5 ); ?>
		</div>

		<h3><?php esc_html_e( 'Cards and menu', 'bth' ); ?></h3>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_card', __( 'Card text', 'bth' ), $get( '_bth_card' ), __( 'One short line on the category and homepage cards.', 'bth' ), 2 ); ?>
			<?php bth_box_field( 'bth_menu_meta', __( 'Menu meta', 'bth' ), $get( '_bth_menu_meta' ), __( 'Under the name in the header dropdown, e.g. "Full day · lunch included". Another one in a category it is also listed in: "2–2.5 hours · Klong Toey · 1–3 teams; escape-rooms: 2–2.5 hours · Klong Toey".', 'bth' ), 2 ); ?>
			<?php bth_box_field( 'bth_menu_name', __( 'Menu name', 'bth' ), $get( '_bth_menu_name' ), __( 'Shorter name in the dropdown, e.g. "Ancient City". Empty = the title. Another one in a category it is also listed in (the label there): "escape-rooms: Outdoor Escape Game" (the title elsewhere), or "Ancient City; escape-rooms: Other".', 'bth' ) ); ?>
		</div>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_menu_column', __( 'Menu column', 'bth' ), $get( '_bth_menu_column' ), __( 'Column title in the dropdown, e.g. "Day trails". Another one in a category it is also listed in: "Night race; amazing-race: Special".', 'bth' ) ); ?>
			<p class="bth-box__field"><strong><?php esc_html_e( 'Menu links', 'bth' ); ?></strong><br>
				<label><input type="checkbox" name="bth_menu_versions" value="1"<?php checked( '' !== $get( '_bth_menu_versions' ) ); ?>> <?php esc_html_e( 'List its versions in the menu (one link per version)', 'bth' ); ?></label>
			</p>
		</div>

		<h3><?php esc_html_e( 'Side box (under the booking card)', 'bth' ); ?></h3>
		<p class="description"><?php esc_html_e( 'One page per line: its title, slug or URL, then optionally " | label shown". Prefilled from the area, the prices and the keyword pages until you save other lines; an empty field hides that row.', 'bth' ); ?></p>
		<div class="bth-box__grid">
			<?php
			$bth_act = bth_get_activity( $post );
			foreach ( array(
				'where'     => __( 'Where (location pages)', 'bth' ),
				'popular'   => __( 'Popular for (occasion pages)', 'bth' ),
				'read_more' => __( 'Read more (keyword pages)', 'bth' ),
			) as $bth_field => $bth_label ) {
				bth_box_field( 'bth_side_' . $bth_field, $bth_label, $bth_act ? bth_side_text( $bth_act, $bth_field ) : '', '', 5 );
			}
			?>
		</div>

		<h3><?php esc_html_e( 'Video and photos', 'bth' ); ?></h3>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_video', __( 'Teaser video', 'bth' ), $get( '_bth_video' ), __( 'YouTube link or ID (youtu.be/…, youtube.com/watch?v=…): only the ID is kept. Or an MP4 file address from Media (…/wp-content/uploads/…/video.mp4): the featured image is its poster. Shown first in the gallery, big (click to play). A version can have its own.', 'bth' ) ); ?>
			<div class="bth-box__field">
				<strong><?php esc_html_e( 'Photos', 'bth' ); ?></strong>
				<input type="hidden" id="bth-gallery" name="bth_gallery" value="<?php echo esc_attr( $get( '_bth_gallery' ) ); ?>">
				<div class="bth-box__photos" id="bth-gallery-preview">
					<?php foreach ( array_filter( array_map( 'absint', explode( ',', $get( '_bth_gallery' ) ) ) ) as $bth_img ) : ?>
						<?php echo wp_get_attachment_image( $bth_img, 'thumbnail' ); ?>
					<?php endforeach; ?>
				</div>
				<button type="button" class="button" id="bth-gallery-pick"><?php esc_html_e( 'Choose photos', 'bth' ); ?></button>
				<span class="description"><?php esc_html_e( 'The featured image comes first (it is also the card photo), then these.', 'bth' ); ?></span>
			</div>
		</div>

		<h3><?php esc_html_e( 'Page content (TB templates)', 'bth' ); ?></h3>
		<p class="description"><?php esc_html_e( 'The sections after the version buttons. Filled from the TB email templates by Tools → BTH import → "Fill content from TB templates" (only empty fields). A version can have its own (in its block below); empty there = these. With "About this experience" text, the version\'s "What you\'ll do" description is not shown.', 'bth' ); ?></p>
		<?php foreach ( bth_content_fields() as $bth_field => $bth_def ) : ?>
			<?php bth_box_field( 'bth_c_' . $bth_field, $bth_def[0], $get( bth_content_key( $bth_field ) ), $bth_def[1], $bth_def[2] ); ?>
		<?php endforeach; ?>
		<?php bth_box_field( 'bth_length', __( 'Length (only when there is no version)', 'bth' ), $get( '_bth_length' ), __( 'e.g. "Approx. 2.5–3 hours". With versions, each version has its own length.', 'bth' ) ); ?>

		<h3><?php esc_html_e( 'Questions', 'bth' ); ?></h3>
		<?php bth_box_field( 'bth_faq', __( 'Questions', 'bth' ), $get( '_bth_faq' ), __( 'One question per block: first line = question, next lines = answer, an empty line between questions.', 'bth' ), 8 ); ?>

		<h3><?php esc_html_e( 'Versions and prices', 'bth' ); ?></h3>
		<p class="bth-box__field"><label><input type="checkbox" name="bth_pending" value="1"<?php checked( '' !== $get( '_bth_pending' ) ); ?>> <strong><?php esc_html_e( 'Ask for a quote only', 'bth' ); ?></strong></label> <span class="description"><?php esc_html_e( 'No prices shown (details still missing). Also the case when there is no version.', 'bth' ); ?></span></p>
		<?php
		$versions[] = array(); // One empty block to add a version.
		foreach ( $versions as $bth_i => $bth_v ) :
			$bth_new = ! $bth_v;
			$bth_n   = 'bth_versions[' . $bth_i . ']';
			?>
			<div class="bth-box__version<?php echo $bth_new ? ' bth-box__version--new' : ''; ?>">
				<h4>
					<?php
					/* translators: %s: version label. */
					echo $bth_new ? esc_html__( 'Add a version', 'bth' ) : esc_html( sprintf( __( 'Version: %s', 'bth' ), $bth_v['label'] ?? '' ) );
					?>
				</h4>
				<div class="bth-box__grid">
					<?php bth_box_field( $bth_n . '[label]', __( 'Label (button)', 'bth' ), (string) ( $bth_v['label'] ?? '' ), __( 'e.g. "Compact", "Half day", "+ Dinner".', 'bth' ) ); ?>
					<?php bth_box_field( $bth_n . '[duration]', __( 'Length', 'bth' ), (string) ( $bth_v['duration'] ?? '' ), __( 'e.g. "Half day (3–4 hours)", "1 hour".', 'bth' ) ); ?>
					<?php bth_box_field( $bth_n . '[area]', __( 'Area', 'bth' ), (string) ( $bth_v['area'] ?? '' ), __( 'Empty = the activity area.', 'bth' ) ); ?>
				</div>
				<?php bth_box_field( $bth_n . '[description]', __( 'Description ("What you’ll do")', 'bth' ), (string) ( $bth_v['description'] ?? '' ), '', 3 ); ?>
				<div class="bth-box__grid">
					<?php bth_box_field( $bth_n . '[highlights]', __( 'Highlights of this version (optional, one per line)', 'bth' ), (string) ( $bth_v['highlights'] ?? '' ), '', 3 ); ?>
					<?php bth_box_field( $bth_n . '[tiers]', __( 'Price tiers (THB per person)', 'bth' ), bth_tiers_text( $bth_v['tiers'] ?? array() ), __( 'One per line: 10–20 | 3000', 'bth' ), 4 ); ?>
				</div>
				<div class="bth-box__grid">
					<?php bth_box_field( $bth_n . '[menu_name]', __( 'Menu name of this version', 'bth' ), (string) ( $bth_v['menu_name'] ?? '' ), __( 'When the menu lists the versions. Empty = "Activity – Version".', 'bth' ) ); ?>
					<?php bth_box_field( $bth_n . '[menu_meta]', __( 'Menu detail line of this version', 'bth' ), (string) ( $bth_v['menu_meta'] ?? '' ), __( 'e.g. "1 hour · market". Empty = its length.', 'bth' ) ); ?>
					<?php bth_box_field( $bth_n . '[video]', __( 'Teaser video of this version', 'bth' ), (string) ( $bth_v['video'] ?? '' ), __( 'YouTube link or ID, or an MP4 file address. Empty = the activity’s teaser video.', 'bth' ) ); ?>
				</div>
				<?php $bth_vc = (array) ( $bth_v['content'] ?? array() ); ?>
				<details<?php echo array_filter( $bth_vc ) ? ' open' : ''; ?>>
					<summary><strong><?php esc_html_e( 'Page content of this version', 'bth' ); ?></strong> <span class="description"><?php esc_html_e( '(empty = the activity’s)', 'bth' ); ?></span></summary>
					<?php foreach ( bth_content_fields() as $bth_field => $bth_def ) : ?>
						<?php bth_box_field( $bth_n . '[content][' . $bth_field . ']', $bth_def[0], (string) ( $bth_vc[ $bth_field ] ?? '' ), '', $bth_def[2] ); ?>
					<?php endforeach; ?>
				</details>
				<?php if ( ! $bth_new ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $bth_n . '[remove]' ); ?>" value="1"> <?php esc_html_e( 'Remove this version', 'bth' ); ?></label>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * The Category box.
 *
 * @param WP_Post $post Page.
 */
function bth_category_box( $post ) {
	wp_nonce_field( 'bth_category_box', 'bth_category_nonce' );
	bth_box_styles();
	$get     = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	$missing = bth_box_placeholders( $post->ID );
	?>
	<div class="bth-box">
		<?php if ( $missing ) : ?>
			<div class="notice notice-info inline"><p><strong><?php esc_html_e( 'Placeholders, not shown on the site until filled:', 'bth' ); ?></strong> <?php echo esc_html( implode( ', ', $missing ) ); ?></p></div>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'The page lists its child Activity pages (and the activities "also listed" here), by page order.', 'bth' ); ?></p>
		<?php bth_box_field( 'bth_cat_h1', __( 'H1', 'bth' ), $get( '_bth_cat_h1' ), __( 'Empty = the page title.', 'bth' ) ); ?>
		<?php bth_box_field( 'bth_cat_intro', __( 'Intro', 'bth' ), $get( '_bth_cat_intro' ), '', 3 ); ?>
		<?php bth_box_field( 'bth_cat_facts', __( 'Facts (one per line)', 'bth' ), $get( '_bth_cat_facts' ), __( 'Pills in the hero. {from} = the lowest price of its activities, e.g. "from {from} per person".', 'bth' ), 3 ); ?>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_cat_card', __( 'Homepage card text', 'bth' ), $get( '_bth_cat_card' ), '', 2 ); ?>
			<?php bth_box_field( 'bth_cat_count_word', __( 'Count word', 'bth' ), $get( '_bth_cat_count_word' ), __( '"trails", "hunts", "games": the homepage card says "9 trails".', 'bth' ) ); ?>
			<?php bth_box_field( 'bth_cat_all_label', __( 'Dropdown link', 'bth' ), $get( '_bth_cat_all_label' ), __( 'e.g. "All Amazing Race trails".', 'bth' ) ); ?>
		</div>
		<h3><?php esc_html_e( 'Header dropdown', 'bth' ); ?></h3>
		<?php $bth_cat = bth_get_category( $post ); ?>
		<div class="bth-box__grid">
			<?php bth_box_field( 'bth_cat_read_more', __( '"Read more:" pages', 'bth' ), $bth_cat ? $bth_cat['read_more'] : $get( '_bth_cat_read_more' ), __( 'Keyword pages under the columns, one per line: title, slug or URL, then optionally " | short label" ("River Boat Race Treasure Hunt | River Boat Race").', 'bth' ), 6 ); ?>
			<?php bth_box_field( 'bth_cat_menu_notes', __( 'Menu text lines', 'bth' ), $bth_cat ? implode( "\n", array_map( static function ( $note ) { return implode( ' | ', '' !== $note[3] ? $note : array_filter( $note, 'strlen' ) ); }, $bth_cat['menu_notes'] ) ) : $get( '_bth_cat_menu_notes' ), __( 'Lines as their own column: "Column | Line | Detail", optionally " | page" (title, slug or URL) to make the line a link, e.g. "Good to know | Starts in the evening | 3–4 hours · cooler weather".', 'bth' ), 4 ); ?>
		</div>
		<?php
		$bth_seo   = $bth_cat ? $bth_cat['seo_text'] : $get( '_bth_cat_seo_text' );
		$bth_draft = ! metadata_exists( 'post', $post->ID, '_bth_cat_seo_text' ) && '' !== trim( $bth_seo );
		?>
		<p class="bth-box__field">
			<label for="bth-bth_cat_seo_text"><strong><?php esc_html_e( 'SEO text (under the compare table)', 'bth' ); ?></strong></label>
			<?php if ( $bth_draft ) : ?>
				<span style="background:#f0c33c;border-radius:3px;padding:0 6px;font-size:11px;font-weight:600"><?php esc_html_e( 'draft: to check, then Update to keep it', 'bth' ); ?></span>
			<?php endif; ?>
			<textarea id="bth-bth_cat_seo_text" name="bth_cat_seo_text" rows="10" class="widefat"><?php echo esc_textarea( $bth_seo ); ?></textarea>
			<span class="description"><?php esc_html_e( '150–250 words in plain English, paragraphs with an empty line between. Shown on the category page under the compare table. Empty = no text.', 'bth' ); ?></span>
		</p>
		<?php bth_box_field( 'bth_faq', __( 'Questions', 'bth' ), $get( '_bth_faq' ), __( 'One question per block: first line = question, next lines = answer, an empty line between questions.', 'bth' ), 8 ); ?>
	</div>
	<?php
}

add_filter( 'wp_insert_post_data', 'bth_box_set_parent', 10, 2 );
/**
 * Activity box "Category": sets the parent page, only when it was changed
 * in the box (a parent picked in the editor sidebar is kept otherwise).
 *
 * @param array $data    Post data to save.
 * @param array $postarr Raw post data.
 * @return array
 */
function bth_box_set_parent( $data, $postarr ) {
	if ( 'page' !== ( $data['post_type'] ?? '' ) || ! isset( $_POST['bth_activity_nonce'], $_POST['bth_category'], $_POST['bth_category_was'] ) ) {
		return $data;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_activity_nonce'] ) ), 'bth_activity_box' ) ) {
		return $data;
	}
	$new = absint( $_POST['bth_category'] );
	if ( absint( $_POST['bth_category_was'] ) !== $new && $new !== (int) ( $postarr['ID'] ?? 0 ) ) {
		$data['post_parent'] = $new;
	}
	return $data;
}

add_action( 'save_post_page', 'bth_save_boxes', 10, 2 );
/**
 * Saves the box of the page.
 *
 * @param int     $post_id Page ID.
 * @param WP_Post $post    Page.
 */
function bth_save_boxes( $post_id, $post ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}
	$text = static function ( $name, $multi = false ) {
		$value = wp_unslash( $_POST[ $name ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- checked by the caller, sanitized here.
		return $multi ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
	};
	$put  = static function ( $key, $value ) use ( $post_id ) {
		if ( '' === $value || array() === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	};

	if ( isset( $_POST['bth_activity_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_activity_nonce'] ) ), 'bth_activity_box' ) ) {
		foreach ( array( 'tagline' => true, 'area' => false, 'group' => false, 'meeting' => true, 'highlights' => true, 'know' => true, 'card' => true, 'menu_meta' => true, 'menu_name' => false, 'menu_column' => false, 'faq' => true, 'length' => false ) as $field => $multi ) {
			$put( '_bth_' . $field, $text( 'bth_' . $field, $multi ) );
		}
		foreach ( array_keys( bth_content_fields() ) as $field ) {
			$put( bth_content_key( $field ), $text( 'bth_c_' . $field, true ) );
		}
		// Side box: saved even when empty (empty = that row hidden; never saved = the prefill).
		foreach ( bth_side_keys() as $field => $key ) {
			if ( isset( $_POST[ 'bth_side_' . $field ] ) ) {
				update_post_meta( $post_id, $key, wp_slash( $text( 'bth_side_' . $field, true ) ) );
			}
		}
		$put( '_bth_video', bth_teaser_video( $text( 'bth_video' ) ) ); // YouTube: only the ID is kept; or an MP4 address.
		$put( '_bth_gallery', implode( ',', array_filter( array_map( 'absint', explode( ',', $text( 'bth_gallery' ) ) ) ) ) );
		$put( '_bth_menu_versions', empty( $_POST['bth_menu_versions'] ) ? '' : '1' );
		$put( '_bth_pending', empty( $_POST['bth_pending'] ) ? '' : '1' );
		$also = array_values( array_diff( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['bth_also_in'] ?? array() ) ) ), array( (int) $post->post_parent ) ) );
		$put( '_bth_also_in', $also );
		if ( isset( $_POST['bth_listed_in'] ) ) {
			$listed = absint( $_POST['bth_listed_in'] );
			$put( '_bth_listed_in', $listed && $listed !== (int) $post->post_parent ? $listed : '' );
		}

		$versions = array();
		foreach ( (array) wp_unslash( $_POST['bth_versions'] ?? array() ) as $raw ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below.
			$raw   = is_array( $raw ) ? $raw : array();
			$label = sanitize_text_field( (string) ( $raw['label'] ?? '' ) );
			if ( '' === $label || ! empty( $raw['remove'] ) ) {
				continue;
			}
			$versions[] = array(
				'label'       => $label,
				'duration'    => sanitize_text_field( (string) ( $raw['duration'] ?? '' ) ),
				'area'        => sanitize_text_field( (string) ( $raw['area'] ?? '' ) ),
				'description' => sanitize_textarea_field( (string) ( $raw['description'] ?? '' ) ),
				'highlights'  => sanitize_textarea_field( (string) ( $raw['highlights'] ?? '' ) ),
				'menu_name'   => sanitize_text_field( (string) ( $raw['menu_name'] ?? '' ) ),
				'menu_meta'   => sanitize_text_field( (string) ( $raw['menu_meta'] ?? '' ) ),
				'video'       => bth_teaser_video( sanitize_text_field( (string) ( $raw['video'] ?? '' ) ) ),
				'content'     => array_filter(
					array_map(
						static function ( $value ) {
							return trim( sanitize_textarea_field( (string) $value ) );
						},
						array_intersect_key( (array) ( $raw['content'] ?? array() ), bth_content_fields() )
					),
					'strlen'
				),
				'tiers'       => bth_parse_tiers( sanitize_textarea_field( (string) ( $raw['tiers'] ?? '' ) ) ),
			);
		}
		$put( '_bth_versions', $versions );
		// The posters of the videos: asked now, so visitors never wait for YouTube.
		bth_teasers_prefetch( array_merge( array( bth_teaser_video( $text( 'bth_video' ) ) ), wp_list_pluck( $versions, 'video' ) ) );
	}

	if ( isset( $_POST['bth_category_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_category_nonce'] ) ), 'bth_category_box' ) ) {
		foreach ( array( 'h1' => false, 'intro' => true, 'facts' => true, 'card' => true, 'count_word' => false, 'all_label' => false ) as $field => $multi ) {
			$put( '_bth_cat_' . $field, $text( 'bth_cat_' . $field, $multi ) );
		}
		$put( '_bth_faq', $text( 'bth_faq', true ) );
		// Saved even when empty (empty = no "Read more" / no text lines).
		foreach ( array( 'read_more', 'menu_notes', 'seo_text' ) as $field ) {
			if ( isset( $_POST[ 'bth_cat_' . $field ] ) ) {
				update_post_meta( $post_id, '_bth_cat_' . $field, wp_slash( $text( 'bth_cat_' . $field, true ) ) );
			}
		}
	}
}

add_action( 'admin_enqueue_scripts', 'bth_box_scripts' );
/**
 * The photo picker of the Activity box (WordPress media library).
 *
 * @param string $hook Admin page.
 */
function bth_box_scripts( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'page' !== get_current_screen()->post_type ) {
		return;
	}
	wp_enqueue_media();
	$title  = wp_json_encode( __( 'Activity photos', 'bth' ) );
	$button = wp_json_encode( __( 'Use these photos', 'bth' ) );
	wp_add_inline_script(
		'media-editor',
		"document.addEventListener('click',function(e){var b=e.target.closest('#bth-gallery-pick');if(!b){return;}e.preventDefault();var input=document.getElementById('bth-gallery'),box=document.getElementById('bth-gallery-preview');var frame=wp.media({title:{$title},button:{text:{$button}},multiple:'add',library:{type:'image'}});frame.on('open',function(){var sel=frame.state().get('selection');(input.value||'').split(',').filter(Boolean).forEach(function(id){var a=wp.media.attachment(id);a.fetch();sel.add(a);});});frame.on('select',function(){var ids=[];box.innerHTML='';frame.state().get('selection').each(function(a){ids.push(a.id);var s=a.get('sizes'),u=(s&&s.thumbnail?s.thumbnail.url:a.get('url'));var img=document.createElement('img');img.src=u;img.alt='';box.appendChild(img);});input.value=ids.join(',');});frame.open();});"
	);
}

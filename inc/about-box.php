<?php
/**
 * "About box" (About page template): Our story, Why we stand out and
 * Sustainability (inc/about.php). A field still holding Ben's draft text
 * is marked "draft" here only, never on the site. An emptied field hides
 * its text on the site. Then the hero and "Our story" photos, and the
 * team list (name, role, photo, order, show): prefilled from the old page
 * text until saved, with a "check" note on every doubtful row.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_page', 'bth_about_box_add' );
/**
 * Adds the box to the About page.
 *
 * @param WP_Post $post Page.
 */
function bth_about_box_add( $post ) {
	if ( BTH_ABOUT_TEMPLATE === get_page_template_slug( $post ) ) {
		add_meta_box( 'bth-about', __( 'About box', 'bth' ), 'bth_about_box', 'page', 'normal', 'high' );
	}
}

/**
 * The box.
 *
 * @param WP_Post $post Page.
 */
function bth_about_box( $post ) {
	wp_nonce_field( 'bth_about_box', 'bth_about_nonce' );
	echo '<p class="description">' . esc_html__( 'Shown on the About page: "Our story" under the hero, the other two in "How we work". Empty a field to hide it.', 'bth' ) . '</p>';
	foreach ( bth_about_fields() as $key => $field ) {
		$saved = metadata_exists( 'post', $post->ID, $key );
		$value = $saved ? (string) get_post_meta( $post->ID, $key, true ) : $field['default'];
		$draft = trim( $value ) === trim( $field['default'] );
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label>%3$s<br><textarea id="%1$s" name="%1$s" rows="4" class="widefat">%4$s</textarea></p>',
			esc_attr( ltrim( $key, '_' ) ),
			esc_html( $field['label'] ),
			$draft ? ' <span style="background:#f0c33c;border-radius:3px;padding:0 6px;font-size:11px;font-weight:600">' . esc_html__( 'draft: Ben’s answers, to approve', 'bth' ) . '</span>' : '',
			esc_textarea( $value )
		);
	}

	// Photos of the hero and "Our story".
	$photos = bth_about_photos( $post );
	echo '<h3 style="margin:18px 0 8px">' . esc_html__( 'Photos', 'bth' ) . '</h3><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px 20px">';
	foreach ( array(
		'_bth_about_hero_photo'  => array( __( 'Hero photo (right of the title)', 'bth' ), $photos['hero'] ),
		'_bth_about_story_photo' => array( __( '"Our story" photo', 'bth' ), $photos['story'] ),
	) as $key => $field ) {
		$saved = trim( (string) get_post_meta( $post->ID, $key, true ) );
		$auto  = is_array( $field[1] ) ? $field[1]['src'] : (string) $field[1];
		bth_about_photo_field( ltrim( $key, '_' ), $field[0], $saved, '' === $saved && '' !== $auto ? $auto : '' );
		if ( '_bth_about_story_photo' === $key && '' === $saved ) {
			echo '<p class="description" style="margin-top:-6px">' . esc_html__( 'Empty: "Our story" is text only, at full width.', 'bth' ) . '</p>';
		}
	}
	echo '</div>';

	// The team.
	$list = bth_about_team_list( $post, $saved_team );
	echo '<h3 style="margin:18px 0 8px">' . esc_html__( 'Our team', 'bth' ) . '</h3>';
	echo '<p class="description">' . esc_html( $saved_team ? __( 'Shown in this order (smallest number first). Untick "Show" to hide someone; empty the name and the role to remove a row. The photo alt text is the full name.', 'bth' ) : __( 'Prefilled from the old page: each photo with the name and role under it. Check the rows marked "check", then Update to save the list.', 'bth' ) ) . '</p>';
	echo '<table class="widefat striped bth-team"><thead><tr><th>' . esc_html__( 'Photo', 'bth' ) . '</th><th>' . esc_html__( 'Name', 'bth' ) . '</th><th>' . esc_html__( 'Role', 'bth' ) . '</th><th style="width:70px">' . esc_html__( 'Order', 'bth' ) . '</th><th style="width:50px">' . esc_html__( 'Show', 'bth' ) . '</th><th>' . esc_html__( 'Check', 'bth' ) . '</th></tr></thead><tbody>';
	$list[] = array(
		'name'   => '',
		'role'   => '',
		'photo'  => '',
		'order'  => ( count( $list ) + 1 ) * 10,
		'show'   => true,
		'checks' => array(),
	); // One empty row to add someone.
	foreach ( $list as $n => $row ) {
		$name = 'bth_team[' . $n . ']';
		echo '<tr><td>';
		bth_about_photo_field( $name . '[photo]', '', $row['photo'], '', true );
		printf(
			'</td><td><input type="text" class="widefat" name="%1$s[name]" value="%2$s"></td><td><input type="text" class="widefat" name="%1$s[role]" value="%3$s"></td><td><input type="number" class="small-text" name="%1$s[order]" value="%4$d"></td><td><input type="checkbox" name="%1$s[show]" value="1"%5$s></td><td>%6$s</td></tr>',
			esc_attr( $name ),
			esc_attr( $row['name'] ),
			esc_attr( $row['role'] ),
			(int) $row['order'],
			checked( $row['show'], true, false ),
			$row['checks'] ? '<strong style="color:#b32d2e">' . esc_html__( 'check:', 'bth' ) . '</strong> ' . esc_html( implode( '; ', $row['checks'] ) ) : '—'
		);
	}
	echo '</tbody></table>';
}

/**
 * A photo field: attachment ID or image address, a "Choose" button (media
 * library) and a preview.
 *
 * @param string $name    Field name.
 * @param string $label   Label ('' = none).
 * @param string $value   Saved value.
 * @param string $auto    What is used while empty (shown as a note).
 * @param bool   $compact Small (team table).
 */
function bth_about_photo_field( $name, $label, $value, $auto = '', $compact = false ) {
	$id   = 'bth-photo-' . substr( md5( $name ), 0, 8 );
	$show = '' !== $value ? $value : $auto;
	$src  = is_numeric( $show ) ? (string) wp_get_attachment_image_url( (int) $show, 'thumbnail' ) : $show;
	echo '<div class="bth-photo-field">';
	if ( '' !== $label ) {
		echo '<p style="margin:0 0 4px"><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $label ) . '</strong></label></p>';
	}
	printf(
		'<img src="%1$s" alt="" style="width:%2$dpx;height:%2$dpx;object-fit:cover;border-radius:6px;background:#f0f0f1;display:block;margin-bottom:4px">',
		esc_url( $src ),
		$compact ? 48 : 96
	);
	printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="%4$s" placeholder="%5$s"> ', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $compact ? 'small-text' : 'regular-text', esc_attr__( 'ID or URL', 'bth' ) );
	echo '<button type="button" class="button button-small bth-photo-pick" data-target="' . esc_attr( $id ) . '">' . esc_html__( 'Choose', 'bth' ) . '</button>';
	if ( '' === $value && '' !== $auto && ! $compact ) {
		echo '<br><span class="description">' . esc_html__( 'Empty: the photo shown is picked from the page (the featured image, then the large photos of the text).', 'bth' ) . '</span>';
	}
	echo '</div>';
}

add_action( 'save_post_page', 'bth_about_box_save' );
/**
 * Saves the box.
 *
 * @param int $post_id Page ID.
 */
function bth_about_box_save( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['bth_about_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_about_nonce'] ) ), 'bth_about_box' ) ) {
		return;
	}
	foreach ( array_keys( bth_about_fields() ) as $key ) {
		$name = ltrim( $key, '_' );
		if ( isset( $_POST[ $name ] ) ) {
			update_post_meta( $post_id, $key, wp_slash( sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) ) );
		}
	}
	foreach ( array( '_bth_about_hero_photo', '_bth_about_story_photo' ) as $key ) {
		$name = ltrim( $key, '_' );
		if ( isset( $_POST[ $name ] ) ) {
			$value = trim( sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, ctype_digit( $value ) ? $value : esc_url_raw( $value ) );
			}
		}
	}
	if ( isset( $_POST['bth_team'] ) && is_array( $_POST['bth_team'] ) ) {
		$team = array();
		foreach ( wp_unslash( $_POST['bth_team'] ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized below.
			$row   = is_array( $row ) ? $row : array();
			$name  = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			$role  = sanitize_text_field( (string) ( $row['role'] ?? '' ) );
			$photo = trim( sanitize_text_field( (string) ( $row['photo'] ?? '' ) ) );
			if ( '' === $name && '' === $role ) {
				continue; // An empty row (removed, or the "add" row).
			}
			$team[] = array(
				'name'  => $name,
				'role'  => $role,
				'photo' => ctype_digit( $photo ) ? $photo : esc_url_raw( $photo ),
				'order' => (int) ( $row['order'] ?? 0 ),
				'show'  => empty( $row['show'] ) ? 0 : 1,
			);
		}
		update_post_meta( $post_id, '_bth_about_team', $team );
	}
}

add_action( 'admin_enqueue_scripts', 'bth_about_box_script' );
/**
 * The "Choose" buttons of the About box (media library).
 *
 * @param string $hook Admin page.
 */
function bth_about_box_script( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'page' !== get_current_screen()->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script(
		'media-editor',
		"document.addEventListener('click',function(e){var b=e.target.closest('.bth-photo-pick');if(!b){return;}e.preventDefault();var input=document.getElementById(b.dataset.target);var frame=wp.media({multiple:false,library:{type:'image'}});frame.on('select',function(){var a=frame.state().get('selection').first();input.value=a.id;var img=input.parentNode.querySelector('img');var s=a.get('sizes');if(img){img.src=(s&&s.thumbnail?s.thumbnail.url:a.get('url'));}});frame.open();});"
	);
}

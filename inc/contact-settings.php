<?php
/**
 * Business details and homepage choices, editable in Appearance >
 * Customize > "BTH contact" and "BTH homepage".
 *
 * The defaults are the details of the approved design. What is not known
 * yet (enquiry email, GTM ID, Google rating…) stays empty: the site then
 * leaves that part out, and the admin shows a notice where it matters.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings: key => [default, label, type, section]. Type is text, email,
 * emails (a comma list), url, textarea, page (a page dropdown) or image
 * (attachment ID).
 *
 * @return array<string,array{0:string,1:string,2:string,3:string}>
 */
function bth_contact_fields() {
	return array(
		'bth_phone'           => array( '+66 63 462 2525', __( 'Phone (shown on the site)', 'bth' ), 'text', 'bth_contact' ),
		'bth_whatsapp'        => array( '66634622525', __( 'WhatsApp number (with country code, digits only)', 'bth' ), 'text', 'bth_contact' ),
		'bth_address'         => array( '39/4 Sukhumvit 26, Khlong Tan, Khlong Toei, Bangkok 10110', __( 'Office address', 'bth' ), 'text', 'bth_contact' ),
		'bth_email'           => array( '', __( 'Enquiry email(s): every address receives the quote form; several = a comma list (sales@…, ben@…). The first one is shown on the contact page and in the footer. Empty = the form cannot send (admin notice).', 'bth' ), 'emails', 'bth_contact' ),
		'bth_quote_subject'   => array( 'Bangkok Treasure Hunts Enquiry – {company} – {name}', __( 'Quote email subject. Placeholders: {name} {company} {hunt} {activity} {version} {people} {date} {group}; {activity|hunt} = the activity when the form came from an activity page, else the hunt chosen. Empty values go cleanly (no "()", no "– –", no "0 pax"). 150 characters at most.', 'bth' ), 'text', 'bth_contact' ),
		'bth_gtm_id'          => array( '', __( 'Google Tag Manager ID (GTM-XXXXXXX). Empty = GTM is not loaded. The theme only pushes events to the dataLayer.', 'bth' ), 'text', 'bth_contact' ),
		'bth_prices_vat'      => array( '', __( 'Prices include VAT. Off (the default): every price says it excludes the 7% VAT ("฿2,500 / person + 7% VAT", "excluding VAT" in the notes). On: the notes say "including VAT" and the "+ VAT" goes.', 'bth' ), 'checkbox', 'bth_contact' ),
		'bth_reply_time'      => array( '', __( 'Reply time under the booking card, e.g. "We reply within 2 hours". Empty = not shown.', 'bth' ), 'text', 'bth_contact' ),
		'bth_video_id'        => array( 'Hqpuh6XezR0', __( 'Homepage video: YouTube video ID (the part after youtu.be/). Empty = no video box.', 'bth' ), 'text', 'bth_home' ),
		'bth_video_poster'    => array( '', __( 'Homepage video poster image (optional, 16:9). Empty = the YouTube thumbnail.', 'bth' ), 'image', 'bth_home' ),
		'bth_hero_mp4'        => array( '', __( 'Hero video (MP4 address from the Media Library, short and light, no sound): plays muted in a loop in the hero box, no buttons, no YouTube parts. Empty = the click-to-play YouTube box. Visitors who prefer reduced motion see the poster.', 'bth' ), 'url', 'bth_home' ),
		'bth_hero_mp4_poster' => array( '', __( 'Hero loop video poster (16:9): shown before the loop plays and for reduced motion. Empty = the video poster above.', 'bth' ), 'image', 'bth_home' ),
		'bth_rating'          => array( '4.9', __( 'Bangkok Treasure Hunts: Google rating (reviews strip: "★ 4.9 · 60 Google reviews"). Empty = no stars.', 'bth' ), 'text', 'bth_reviews' ),
		'bth_reviews'         => array( '60', __( 'Bangkok Treasure Hunts: number of Google reviews. Empty = no BTH badge.', 'bth' ), 'text', 'bth_reviews' ),
		'bth_reviews_url'     => array( '', __( 'Bangkok Treasure Hunts: Google profile / reviews link', 'bth' ), 'url', 'bth_reviews' ),
		'bth_tb_rating'       => array( '', __( 'Team Building BKK: Google rating (the smaller "Part of Team Building BKK" badge). Empty = no stars.', 'bth' ), 'text', 'bth_reviews' ),
		'bth_tb_reviews'      => array( '784', __( 'Team Building BKK: number of Google reviews (never added to BTH’s). Empty = no badge.', 'bth' ), 'text', 'bth_reviews' ),
		'bth_tb_reviews_url'  => array( '', __( 'Team Building BKK: Google profile / reviews link', 'bth' ), 'url', 'bth_reviews' ),
		'bth_reviews_updated' => array( '', __( 'Reviews last updated, e.g. "Oct 2026" (shown small in the strip). Empty = not shown.', 'bth' ), 'text', 'bth_reviews' ),
		'bth_review_list'     => array( '', __( '"What clients say" (homepage, About): BTH Google reviews, one per block with an empty line between: the quote, then the first name, then the date. 3 to 6. Empty = no section.', 'bth' ), 'textarea', 'bth_reviews' ),
		'bth_trusted'         => array( '', __( 'Reviews strip: "Trusted by …" (client names), only when there are no client logos. Empty = not shown.', 'bth' ), 'text', 'bth_reviews' ),
		'bth_brand_tb_logo'   => array( '', __( 'Team Building BKK (parent): logo. Empty = the name as text.', 'bth' ), 'image', 'bth_family' ),
		'bth_brand_tb_line'   => array( bth_family_brands()['tb'][1], __( 'Team Building BKK: one line (About page)', 'bth' ), 'text', 'bth_family' ),
		'bth_brand_tb_url'    => array( bth_family_brands()['tb'][2], __( 'Team Building BKK: link', 'bth' ), 'url', 'bth_family' ),
		'bth_brand_aa_logo'   => array( '', __( 'Amazing Adventure: logo. Empty = the name as text.', 'bth' ), 'image', 'bth_family' ),
		'bth_brand_aa_line'   => array( bth_family_brands()['aa'][1], __( 'Amazing Adventure: one line', 'bth' ), 'text', 'bth_family' ),
		'bth_brand_aa_url'    => array( bth_family_brands()['aa'][2], __( 'Amazing Adventure: link (empty = hidden)', 'bth' ), 'url', 'bth_family' ),
		'bth_brand_csr_logo'  => array( '', __( 'CSR Team Building Bangkok: logo. Empty = the name as text.', 'bth' ), 'image', 'bth_family' ),
		'bth_brand_csr_line'  => array( bth_family_brands()['csr'][1], __( 'CSR Team Building Bangkok: one line', 'bth' ), 'text', 'bth_family' ),
		'bth_brand_csr_url'   => array( bth_family_brands()['csr'][2], __( 'CSR Team Building Bangkok: link (empty = hidden)', 'bth' ), 'url', 'bth_family' ),
		'bth_brand_dd_logo'   => array( '', __( 'Detective Dash: logo. Empty = the name as text.', 'bth' ), 'image', 'bth_family' ),
		'bth_brand_dd_line'   => array( bth_family_brands()['dd'][1], __( 'Detective Dash: one line', 'bth' ), 'text', 'bth_family' ),
		'bth_brand_dd_url'    => array( bth_family_brands()['dd'][2], __( 'Detective Dash: link (empty = hidden)', 'bth' ), 'url', 'bth_family' ),
		'bth_popular_1'       => array( '', __( 'Most booked 1 (empty = Ultimate Trail)', 'bth' ), 'page', 'bth_home' ),
		'bth_popular_2'       => array( '', __( 'Most booked 2 (empty = Gastro Trail)', 'bth' ), 'page', 'bth_home' ),
		'bth_popular_3'       => array( '', __( 'Most booked 3 (empty = Klong Toey Scavenger Hunt)', 'bth' ), 'page', 'bth_home' ),
		'bth_popular_4'       => array( '', __( 'Most booked 4 (empty = Detective Dash)', 'bth' ), 'page', 'bth_home' ),
		'bth_popular_5'       => array( '', __( 'Most booked 5 (empty = Night Food Tuk Tuk)', 'bth' ), 'page', 'bth_home' ),
		'bth_popular_6'       => array( '', __( 'Most booked 6 (empty = Chao Phraya Boat Race)', 'bth' ), 'page', 'bth_home' ),
		'bth_ladder'          => array( '', __( '"Bigger group, lower price" example (empty = Ultimate Trail)', 'bth' ), 'page', 'bth_home' ),
	);
}

/**
 * Slugs used when a "Most booked" slot is empty (the design's choice).
 *
 * @return string[]
 */
function bth_popular_defaults() {
	return array( 'ultimate-trail', 'gastro-trail', 'klong-toey-scavenger-hunt', 'detective-dash', 'night-food-tuk-tuk', 'chao-phraya-boat-race' );
}

/**
 * Reads one setting (Customizer value or default).
 *
 * @param string $key A key of bth_contact_fields().
 * @return string
 */
function bth_contact( $key ) {
	$fields  = bth_contact_fields();
	$default = $fields[ $key ][0] ?? '';
	return trim( (string) get_theme_mod( $key, $default ) );
}

/**
 * Phone number as shown to people, e.g. "+66 63 462 2525".
 *
 * @return string
 */
function bth_phone_display() {
	return bth_contact( 'bth_phone' );
}

/**
 * Phone number for tel: links, e.g. "tel:+66634622525".
 *
 * @return string
 */
function bth_phone_link() {
	return 'tel:+' . preg_replace( '/\D+/', '', bth_contact( 'bth_phone' ) );
}

/**
 * WhatsApp number in the digits-only format wa.me expects.
 *
 * @return string
 */
function bth_whatsapp_number() {
	return preg_replace( '/\D+/', '', bth_contact( 'bth_whatsapp' ) );
}

/**
 * wa.me link with an optional pre-filled message. Print it with
 * esc_attr(), not esc_url() (esc_url() drops the encoded line breaks).
 *
 * @param string $message Text to pre-fill.
 * @return string
 */
function bth_whatsapp_url( $message = '' ) {
	$url = 'https://wa.me/' . bth_whatsapp_number();
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

/**
 * The enquiry emails (the Customizer comma list, valid addresses only).
 *
 * @return string[]
 */
function bth_emails() {
	return array_values( array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', bth_contact( 'bth_email' ) ) ), 'is_email' ) );
}

/**
 * The enquiry email shown on the site: the first of the list ('' when not
 * set).
 *
 * @return string
 */
function bth_email() {
	$emails = bth_emails();
	return $emails ? $emails[0] : '';
}

/**
 * Customizer sanitizer of a comma list of emails: valid ones, ", " joined.
 *
 * @param string $value Value.
 * @return string
 */
function bth_sanitize_emails( $value ) {
	return implode( ', ', array_values( array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', (string) $value ) ), 'is_email' ) ) );
}

/**
 * The GTM container ID when it is valid ("GTM-XXXXXXX"), else ''.
 *
 * @return string
 */
function bth_gtm_id() {
	$id = strtoupper( bth_contact( 'bth_gtm_id' ) );
	return preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $id ) ? $id : '';
}

/**
 * The homepage video ID when it looks like a YouTube ID, else ''.
 *
 * @return string
 */
function bth_video_id() {
	$id = bth_contact( 'bth_video_id' );
	return preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ? $id : '';
}

add_action( 'customize_register', 'bth_customize_register' );
/**
 * Adds the "BTH contact" and "BTH homepage" Customizer sections.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function bth_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'bth_contact',
		array(
			'title'    => __( 'BTH contact', 'bth' ),
			'priority' => 30,
		)
	);
	$wp_customize->add_section(
		'bth_reviews',
		array(
			'title'       => __( 'BTH reviews', 'bth' ),
			'description' => __( 'Google ratings of Bangkok Treasure Hunts and of Team Building BKK (two separate badges: the counts are never added together), and the "What clients say" reviews.', 'bth' ),
			'priority'    => 32,
		)
	);
	$wp_customize->add_section(
		'bth_family',
		array(
			'title'       => __( 'BTH family', 'bth' ),
			'description' => __( 'Team Building BKK and its sister brands: About page ("Our family of brands") and footer.', 'bth' ),
			'priority'    => 33,
		)
	);
	$wp_customize->add_section(
		'bth_home',
		array(
			'title'       => __( 'BTH homepage', 'bth' ),
			'description' => __( 'Video, "Most booked" activities and the price ladder of the homepage. Reviews: BTH reviews.', 'bth' ),
			'priority'    => 31,
		)
	);

	$sanitize = array(
		'text'     => 'sanitize_text_field',
		'email'    => 'sanitize_email',
		'emails'   => 'bth_sanitize_emails',
		'textarea' => 'sanitize_textarea_field',
		'url'      => 'esc_url_raw',
		'page'     => 'absint',
		'image'    => 'absint',
		'checkbox' => 'bth_sanitize_checkbox',
	);
	foreach ( bth_contact_fields() as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $field[0],
				'sanitize_callback' => $sanitize[ $field[2] ],
			)
		);
		if ( 'image' === $field[2] ) {
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					$key,
					array(
						'label'     => $field[1],
						'section'   => $field[3],
						'mime_type' => 'image',
					)
				)
			);
			continue;
		}
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $field[1],
				'section' => $field[3],
				'type'    => 'page' === $field[2] ? 'dropdown-pages' : ( 'emails' === $field[2] ? 'text' : $field[2] ),
			)
		);
	}
}

/**
 * A Customizer checkbox: '1' or ''.
 *
 * @param mixed $value Value.
 * @return string
 */
function bth_sanitize_checkbox( $value ) {
	return empty( $value ) ? '' : '1';
}

add_action( 'admin_notices', 'bth_email_notice' );
/**
 * Admin notice while the enquiry email is empty (the quote form cannot
 * send): for admins, on the dashboard, the Pages list and the BTH tools.
 */
function bth_email_notice() {
	if ( '' !== bth_email() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && ! in_array( $screen->id, array( 'dashboard', 'edit-page', 'tools_page_bth-import', 'themes' ), true ) ) {
		return;
	}
	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
		esc_html__( 'Bangkok Treasure Hunts:', 'bth' ),
		esc_html__( 'the enquiry email is empty, so the quote form cannot send requests.', 'bth' ),
		esc_url( admin_url( 'customize.php?autofocus[section]=bth_contact' ) ),
		esc_html__( 'Set it in Customize → BTH contact', 'bth' )
	);
}

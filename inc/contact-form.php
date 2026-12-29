<?php
/**
 * Quote form without a plugin (approved design Contact.dc.html).
 *
 * Fields (same names as the Team Building BKK form): your name, company
 * name, position, email, country code, phone number, event date, number of
 * people, hunt, group type, message. The form posts to admin-post.php; the request
 * is sent with wp_mail() to the enquiry emails (Customize → BTH contact),
 * then the visitor is sent back to the page with ?bth_quote=sent (the
 * thank-you message) or =error.
 *
 * Anti-spam: WordPress nonce, hidden honeypot field, minimum fill time and
 * one request per 30 seconds per visitor (IP hashed, never stored). The
 * page that shows the form is never cached (bth_quote_no_cache()), so the
 * nonce is always fresh.
 *
 * A "Get a quote" link from an activity page carries ?hunt=<activity slug>
 * &version=<label>: the form then picks that hunt and the request says
 * which activity and version, and the price shown on the page.
 *
 * The email: subject from the Customizer template ("Quote email subject",
 * bth_quote_subject()), sender name "Bangkok Treasure Hunts" (this email
 * only; the From address stays WP Mail SMTP's), Reply-To the visitor,
 * plain text. Every value is plain: HTML entities decoded, tags and line
 * breaks removed (no header injection).
 *
 * When the request fails, an admin who is logged in sees the exact reason
 * under the error (no enquiry email, expired form, 30-second limit, invalid
 * email, wp_mail() failure and the mailer's error); visitors see the
 * friendly message only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

// Quote email subject: the default (Team Building BKK's layout, with the BTH name) and the old defaults it replaces.
const BTH_QUOTE_SUBJECT      = 'Bangkok Treasure Hunts Enquiry – {company} – {name}';
const BTH_QUOTE_SUBJECTS_OLD = array(
	'[BTH] Quote request – {name} ({company}) – {activity|hunt} – {people} pax – {date}',
	'Team Building Enquiry – {company} – {name}',
	'Bangkok Treasure Hunts – {company} – {name}',
);

/**
 * "Group type" choices.
 *
 * @return string[]
 */
function bth_quote_group_types() {
	return array(
		__( 'Company', 'bth' ),
		__( 'Travel agency', 'bth' ),
		__( 'Tourist group', 'bth' ),
		__( 'Expat family', 'bth' ),
		__( 'School', 'bth' ),
		__( 'Friends / private', 'bth' ),
	);
}

/**
 * "Hunt" choices: Not sure yet, the categories, Custom.
 *
 * @return string[]
 */
function bth_quote_hunts() {
	$hunts = array( __( 'Not sure yet', 'bth' ) );
	foreach ( bth_all_categories() as $category ) {
		$hunts[] = $category['title'];
	}
	$hunts[] = __( 'Custom', 'bth' );
	return $hunts;
}

/**
 * The activity a "Get a quote" link came from (?hunt=slug&version=label).
 *
 * @return array{activity:?array,version:string}
 */
function bth_quote_context() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only, validated below.
	$slug     = sanitize_title( wp_unslash( $_GET['hunt'] ?? '' ) );
	$label    = sanitize_text_field( wp_unslash( $_GET['version'] ?? '' ) );
	// phpcs:enable
	$activity = '' !== $slug ? bth_activity_by_slug( $slug ) : null;
	$version  = '';
	if ( $activity ) {
		foreach ( $activity['versions'] as $item ) {
			if ( $item['label'] === $label ) {
				$version = $item['label'];
			}
		}
	}
	return array(
		'activity' => $activity,
		'version'  => $version,
	);
}

add_action( 'template_redirect', 'bth_quote_no_cache' );
/**
 * The contact page is never cached (its form carries a nonce): no-cache
 * headers (Varnish, Cloudflare) and DONOTCACHEPAGE (Breeze and other page
 * caches).
 */
function bth_quote_no_cache() {
	if ( is_page_template( BTH_CONTACT_TEMPLATE ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}

/**
 * Prints the quote form, or the thank-you box after a sent request.
 */
function bth_quote_form() {
	$status = isset( $_GET['bth_quote'] ) ? sanitize_key( wp_unslash( $_GET['bth_quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$back   = get_permalink() ?: home_url( '/' );
	if ( 'sent' === $status ) {
		// For Google Tag Manager (main.js): what was asked, never who asked.
		$hunt    = sanitize_text_field( wp_unslash( $_GET['bth_h'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$act     = sanitize_text_field( wp_unslash( $_GET['bth_a'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$version = sanitize_text_field( wp_unslash( $_GET['bth_v'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="quote-thanks" id="bth-quote-success" role="status" data-bth-hunt="<?php echo esc_attr( $hunt ); ?>" data-bth-activity="<?php echo esc_attr( $act ); ?>" data-bth-version="<?php echo esc_attr( $version ); ?>">
			<h2 class="quote-thanks__title"><?php esc_html_e( 'Thank you!', 'bth' ); ?></h2>
			<p><?php esc_html_e( 'We got your request and will reply soon. Need an answer now? Chat with us on WhatsApp.', 'bth' ); ?></p>
			<p class="quote-thanks__actions">
				<?php bth_whatsapp_link( 'contact_thanks', 'btn btn--green' ); ?>
				<a class="btn btn--line" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Send another request', 'bth' ); ?></a>
			</p>
		</div>
		<?php
		return;
	}
	$context  = bth_quote_context();
	$activity = $context['activity'];
	$picked   = '';
	if ( $activity ) {
		$category = bth_activity_category( $activity );
		$picked   = $category ? $category['title'] : '';
	}
	// key => [label, type, autocomplete, required, placeholder]. Same names as the Team Building BKK form.
	$fields = array(
		'name'     => array( __( 'Your name', 'bth' ), 'text', 'name', true, '' ),
		'company'  => array( __( 'Company name (optional)', 'bth' ), 'text', 'organization', false, '' ),
		'position' => array( __( 'Position (optional)', 'bth' ), 'text', 'organization-title', false, '' ),
		'email'    => array( __( 'Email', 'bth' ), 'email', 'email', true, '' ),
		'country'  => array( __( 'Country code', 'bth' ), 'text', 'tel-country-code', false, '+66' ),
		'phone'    => array( __( 'Phone number (WhatsApp)', 'bth' ), 'tel', 'tel-national', false, '' ),
		'date'     => array( __( 'Event date', 'bth' ), 'date', 'off', false, '' ),
		'people'   => array( __( 'Number of people', 'bth' ), 'number', 'off', false, '' ),
	);
	?>
	<form class="quote-form" id="quote-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bth-location="contact_form">
		<?php if ( 'error' === $status ) : ?>
			<p class="notice notice--error" role="alert">
				<?php esc_html_e( 'Sorry, the request could not be sent. Please check the fields, or chat with us on WhatsApp.', 'bth' ); ?>
				<?php $reason = bth_quote_admin_reason(); ?>
				<?php if ( '' !== $reason ) : ?>
					<br><small><strong><?php esc_html_e( 'Admin only:', 'bth' ); ?></strong> <?php echo esc_html( $reason ); ?></small>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<p class="quote-form__vat">
			<?php
			echo esc_html( bth_prices_include_vat() ? __( 'All prices include 7% VAT.', 'bth' ) : __( 'All prices exclude 7% VAT.', 'bth' ) );
			?>
		</p>
		<?php if ( $activity ) : ?>
			<p class="quote-form__about">
				<?php
				/* translators: %s: activity (and version). */
				echo esc_html( sprintf( __( 'Your request is about: %s', 'bth' ), $activity['title'] . ( '' !== $context['version'] ? ' – ' . $context['version'] : '' ) ) );
				?>
			</p>
			<input type="hidden" name="bth_activity" value="<?php echo esc_attr( $activity['slug'] ); ?>">
			<input type="hidden" name="bth_version" value="<?php echo esc_attr( $context['version'] ); ?>">
		<?php endif; ?>
		<input type="hidden" name="action" value="bth_quote">
		<input type="hidden" name="bth_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="bth_back" value="<?php echo esc_url( $back ); ?>">
		<?php wp_nonce_field( 'bth_quote', 'bth_quote_nonce' ); ?>
		<div class="field--hp" aria-hidden="true">
			<label for="bth-website"><?php esc_html_e( 'Leave this empty', 'bth' ); ?></label>
			<input type="text" id="bth-website" name="bth_website" tabindex="-1" autocomplete="off">
		</div>

		<?php foreach ( $fields as $bth_key => $bth_field ) : ?>
			<label class="field">
				<span class="field__label"><?php echo esc_html( $bth_field[0] ); ?></span>
				<input type="<?php echo esc_attr( $bth_field[1] ); ?>" name="bth_<?php echo esc_attr( $bth_key ); ?>" autocomplete="<?php echo esc_attr( $bth_field[2] ); ?>"<?php echo $bth_field[3] ? ' required' : ''; ?><?php echo 'number' === $bth_field[1] ? ' min="1" max="5000" inputmode="numeric"' : ' maxlength="150"'; ?><?php echo 'date' === $bth_field[1] ? ' min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' : ''; ?><?php echo '' !== $bth_field[4] ? ' placeholder="' . esc_attr( $bth_field[4] ) . '"' : ''; ?>>
			</label>
		<?php endforeach; ?>

		<label class="field">
			<span class="field__label"><?php esc_html_e( 'Hunt', 'bth' ); ?></span>
			<select name="bth_hunt">
				<?php foreach ( bth_quote_hunts() as $bth_hunt ) : ?>
					<option<?php selected( $picked, $bth_hunt ); ?>><?php echo esc_html( $bth_hunt ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="field">
			<span class="field__label"><?php esc_html_e( 'Group type', 'bth' ); ?></span>
			<select name="bth_group">
				<?php foreach ( bth_quote_group_types() as $bth_type ) : ?>
					<option><?php echo esc_html( $bth_type ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="field field--wide">
			<span class="field__label"><?php esc_html_e( 'Message (goals, venue, food allergies)', 'bth' ); ?></span>
			<textarea name="bth_message" rows="4" maxlength="3000"></textarea>
		</label>
		<button type="submit" class="btn btn--gold btn--block field--wide"><?php esc_html_e( 'Send request', 'bth' ); ?></button>
	</form>
	<?php
}

/**
 * Visitor IP: Cloudflare's CF-Connecting-IP header first, then REMOTE_ADDR.
 *
 * @return string Valid IP, or '' if none.
 */
function bth_visitor_ip() {
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		$ip = filter_var( trim( wp_unslash( $_SERVER[ $header ] ) ), FILTER_VALIDATE_IP ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $ip ) {
			return $ip;
		}
	}
	return '';
}

add_action( 'admin_post_nopriv_bth_quote', 'bth_handle_quote' );
add_action( 'admin_post_bth_quote', 'bth_handle_quote' );
/**
 * Validates and sends the quote form, then redirects back.
 */
function bth_handle_quote() {
	$back = isset( $_POST['bth_back'] ) ? esc_url_raw( wp_unslash( $_POST['bth_back'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
	$back = wp_validate_redirect( $back, home_url( '/' ) );

	// $track: hunt, activity and version for the tracking event (no personal data).
	$redirect = static function ( $status, $track = array() ) use ( $back ) {
		$url = remove_query_arg( array( 'bth_quote', 'bth_h', 'bth_a', 'bth_v' ), $back );
		wp_safe_redirect( add_query_arg( array_merge( array( 'bth_quote' => $status ), array_map( 'rawurlencode', $track ) ), $url ) . '#quote' );
		exit;
	};

	// A failed request: the friendly error; the exact reason for an admin (shown once, under it).
	$fail = static function ( $reason ) use ( $redirect ) {
		if ( current_user_can( 'manage_options' ) ) {
			set_transient( 'bth_qf_reason_' . get_current_user_id(), $reason, 10 * MINUTE_IN_SECONDS );
		}
		$redirect( 'error' );
	};

	// Bots fill the honeypot or submit in under 3 seconds: pretend it worked.
	$ts = isset( $_POST['bth_ts'] ) ? (int) $_POST['bth_ts'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_POST['bth_website'] ) || ( time() - $ts ) < 3 ) { // phpcs:ignore WordPress.Security.NonceVerification
		$redirect( 'sent' );
	}
	if ( ! isset( $_POST['bth_quote_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bth_quote_nonce'] ) ), 'bth_quote' ) ) {
		$fail( __( 'The form’s security token (nonce) has expired or is missing. Reload the contact page and send again; if it keeps happening, the page is cached (Breeze / Varnish / Cloudflare).', 'bth' ) );
	}

	$get     = static function ( $key, $multi = false ) {
		$value = wp_unslash( $_POST[ $key ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- nonce checked above, sanitized here.
		$value = $multi ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
		return $multi ? trim( html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ) ) : bth_quote_plain( $value );
	};
	$name    = $get( 'bth_name' );
	$email   = sanitize_email( $get( 'bth_email' ) );
	$date    = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $get( 'bth_date' ) ) ? $get( 'bth_date' ) : '';
	$people  = absint( $get( 'bth_people' ) );
	$hunt    = in_array( $get( 'bth_hunt' ), bth_quote_hunts(), true ) ? $get( 'bth_hunt' ) : '';
	$group   = in_array( $get( 'bth_group' ), bth_quote_group_types(), true ) ? $get( 'bth_group' ) : '';
	$act     = bth_activity_by_slug( sanitize_title( $get( 'bth_activity' ) ) );
	$version = $act ? $get( 'bth_version' ) : '';

	if ( '' === bth_email() ) {
		$fail( __( 'No enquiry email is set: Customize → BTH contact → Enquiry email(s).', 'bth' ) );
	}
	if ( '' === $name ) {
		$fail( __( 'The name is empty.', 'bth' ) );
	}
	if ( ! is_email( $email ) ) {
		$fail( __( 'The email address is not valid.', 'bth' ) );
	}

	// One request per 30 s per visitor (IP is hashed, never stored as-is).
	$key = 'bth_qf_' . md5( bth_visitor_ip() . wp_salt() );
	if ( get_transient( $key ) ) {
		$fail( __( 'Only one request per 30 seconds per visitor: wait a little and send again.', 'bth' ) );
	}
	set_transient( $key, 1, 30 );

	$act_name = $act ? bth_quote_plain( $act['title'] ) : '';
	$price    = '';
	if ( $act && ! $act['pending'] ) {
		$from = $act['lowest'];
		foreach ( $act['versions'] as $item ) {
			if ( '' !== $version && $item['label'] === $version && $item['from'] > 0 ) {
				$from = $item['from']; // The version the visitor had picked.
			}
		}
		/* translators: %s: price. */
		$price = $from > 0 ? sprintf( __( 'from %s / person', 'bth' ), bth_price( $from ) ) . bth_vat_suffix( true ) : '';
	}

	$line = static function ( $label, $value ) {
		return $label . ' ' . ( '' !== (string) $value ? $value : '-' );
	};
	$subject = bth_quote_subject(
		array(
			'name'     => $name,
			'company'  => $get( 'bth_company' ),
			'hunt'     => $hunt,
			'activity' => $act_name,
			'version'  => $version,
			'people'   => $people ? (string) $people : '',
			'date'     => $date,
			'group'    => $group,
		)
	);
	$body    = implode(
		"\n",
		array_filter(
			array(
				// Same order and names as the Team Building BKK enquiry email.
				$line( __( 'Your Name:', 'bth' ), $name ),
				$line( __( 'Email:', 'bth' ), $email ),
				$line( __( 'Position:', 'bth' ), $get( 'bth_position' ) ),
				$line( __( 'Company name:', 'bth' ), $get( 'bth_company' ) ),
				$line( __( 'Country Code:', 'bth' ), ltrim( $get( 'bth_country' ), '+ ' ) ),
				$line( __( 'Phone Number:', 'bth' ), $get( 'bth_phone' ) ),
				$line( __( 'Event date:', 'bth' ), $date ),
				$line( __( 'Number of people:', 'bth' ), $people ? (string) $people : '' ),
				$line( __( 'Hunt:', 'bth' ), $hunt ),
				$line( __( 'Activity:', 'bth' ), '' !== $act_name ? $act_name . ( '' !== $version ? ' – ' . $version : '' ) : '' ),
				'' !== $price ? $line( __( 'Price shown on page:', 'bth' ), $price ) : null, // Only from an activity page.
				$line( __( 'Group type:', 'bth' ), $group ),
				$line( __( 'Page:', 'bth' ), $back ),
				'',
				__( 'Message:', 'bth' ) . ' ' . ( '' !== $get( 'bth_message', true ) ? $get( 'bth_message', true ) : __( '(no message)', 'bth' ) ),
			),
			'is_string' // A line left out is null.
		)
	);
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $name ) . ' <' . $email . '>' );

	// Sender name for this email only (WP Mail SMTP keeps its From address); the mailer's error, if any.
	$from_name = static function () {
		return 'Bangkok Treasure Hunts';
	};
	$mail_error = '';
	$on_error   = static function ( $error ) use ( &$mail_error ) {
		$mail_error = is_wp_error( $error ) ? $error->get_error_message() : '';
	};
	add_filter( 'wp_mail_from_name', $from_name, 99 );
	add_action( 'wp_mail_failed', $on_error );
	$sent = wp_mail( bth_emails(), $subject, $body, $headers ); // Every enquiry email of the Customizer.
	remove_filter( 'wp_mail_from_name', $from_name, 99 );
	remove_action( 'wp_mail_failed', $on_error );

	if ( $sent ) {
		$redirect(
			'sent',
			array(
				'bth_h' => $hunt,
				'bth_a' => $act_name,
				'bth_v' => $version,
			)
		);
	}
	delete_transient( $key ); // The request was not sent: the visitor may try again at once.
	/* translators: %s: the mailer's error. */
	$fail( sprintf( __( 'wp_mail() failed: %s', 'bth' ), '' !== $mail_error ? $mail_error : __( 'no error message (check WP Mail SMTP → Email Log / Tools → Email Test).', 'bth' ) ) );
}

/**
 * A value for the email: HTML entities decoded ("Blossom &#038; Street
 * Art" → "Blossom & Street Art"), no tags, no line breaks, single spaces.
 *
 * @param string $value Value.
 * @return string
 */
function bth_quote_plain( $value ) {
	$value = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', str_replace( array( "\r", "\n", "\t" ), ' ', $value ) ) );
}

/**
 * The email subject from the Customizer template: placeholders filled,
 * empty ones removed cleanly (no "()", no "– –", no "0 pax"), the date as
 * "31 Oct 2026", 150 characters at most.
 *
 * @param array<string,string> $values name, company, hunt, activity, version, people, date (Y-m-d), group.
 * @return string
 */
function bth_quote_subject( $values ) {
	$template = bth_contact( 'bth_quote_subject' );
	// An old default (it may still be saved in the Customizer) moves to the new one.
	if ( '' === $template || in_array( $template, BTH_QUOTE_SUBJECTS_OLD, true ) ) {
		$template = BTH_QUOTE_SUBJECT;
	}
	$values   = array_map( 'bth_quote_plain', $values );
	if ( '' !== $values['date'] ) {
		$day            = DateTime::createFromFormat( '!Y-m-d', $values['date'] );
		$values['date'] = $day ? $day->format( 'j M Y' ) : $values['date'];
	}
	$values['activity|hunt'] = '' !== $values['activity'] ? $values['activity'] : $values['hunt'];
	$values['people']        = '0' === $values['people'] ? '' : $values['people'];
	$subject                 = bth_quote_plain(
		preg_replace_callback(
			'/\{([a-z|]+)\}/',
			static function ( $m ) use ( $values ) {
				return $values[ $m[1] ] ?? '';
			},
			$template
		)
	);
	// Clean what an empty value left: "()", then parts with nothing but a unit ("pax") between the dashes.
	$subject = preg_replace( '/\(\s*\)/', '', $subject );
	$parts   = preg_split( '/\s*[–—|]\s*|\s+-\s+/u', $subject ); // En / em dashes and bars, or a spaced hyphen (never the one in "Tuk-Tuk").
	$parts   = array_filter(
		array_map( 'trim', $parts ),
		static function ( $part ) {
			return '' !== $part && ! preg_match( '/^(?:pax|people|persons?|guests?)$/i', $part );
		}
	);
	$subject = trim( preg_replace( '/\s{2,}/', ' ', implode( ' – ', $parts ) ), " –-|" );
	if ( mb_strlen( $subject ) > 150 ) {
		$subject = rtrim( mb_substr( $subject, 0, 149 ) ) . '…';
	}
	return $subject;
}

/**
 * The exact reason of the last failed request, for a logged-in admin
 * (shown once).
 *
 * @return string
 */
function bth_quote_admin_reason() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	$key    = 'bth_qf_reason_' . get_current_user_id();
	$reason = (string) get_transient( $key );
	delete_transient( $key );
	return $reason;
}

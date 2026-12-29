<?php
/**
 * Speed clean-up (Customize > BTH contact > "Speed clean-up", default on):
 * on the site only (never in wp-admin, the Customizer preview, the login
 * page, AJAX / REST or a page builder preview), assets of plugins the
 * theme does not use are not loaded, and Pixel Cat loads later. No plugin
 * is changed or deactivated: turn the switch off and everything loads as
 * before.
 *
 * Removed:
 * - WooCommerce (no shop in the theme): all its styles and scripts (every
 *   file of plugins/woocommerce/). Kept on WooCommerce's own pages (shop,
 *   cart, checkout, account) if any is still published.
 * - Starter Templates (astra-sites): its template preview script.
 * - Google Fonts stylesheets (fonts.googleapis.com): the theme's fonts are
 *   self-hosted (assets/fonts).
 *
 * Pixel Cat: with no pixel ID (or all paused) its front-end files are not
 * loaded at all; with one they load later (defer).
 *
 * The page source shows what was removed, for admins (an HTML comment at
 * the end of the page).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the speed clean-up on for this request?
 *
 * @return bool
 */
function bth_speed_active() {
	static $active = null;
	if ( null !== $active ) {
		return $active;
	}
	$login  = isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'];
	$editor = isset( $_GET['elementor-preview'] ) || isset( $_GET['fl_builder'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only switch.
	$active = ! is_admin() && ! $login && ! $editor && ! wp_doing_ajax() && ! wp_doing_cron()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! is_customize_preview()
		&& (bool) get_theme_mod( 'bth_speed_cleanup', true );
	/**
	 * Filters whether the theme's speed clean-up runs on this page.
	 *
	 * @param bool $active True on the site with the switch on.
	 */
	$active = (bool) apply_filters( 'bth_speed_cleanup', $active );
	return $active;
}

/**
 * Is this one of WooCommerce's own pages (its assets are kept there)?
 *
 * @return bool
 */
function bth_speed_woo_page() {
	return ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}


/**
 * What to remove: handles and parts of file URLs.
 *
 * @return array{scripts:string[],styles:string[],script_src:string[],style_src:string[]}
 */
function bth_speed_rules() {
	$woo   = ! bth_speed_woo_page();
	$rules = array(
		'scripts'    => array( 'starter-templates-zip-preview' ),
		'styles'     => array(),
		'script_src' => array( '/plugins/astra-sites/' ),
		'style_src'  => array( '/plugins/astra-sites/', 'fonts.googleapis.com' ),
	);
	if ( $woo ) {
		$rules['scripts']    = array_merge( $rules['scripts'], array( 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wc-order-attribution', 'sourcebuster-js', 'wc-jquery-blockui', 'wc-js-cookie', 'jquery-blockui', 'js-cookie' ) );
		$rules['styles']     = array_merge( $rules['styles'], array( 'woocommerce-inline', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general', 'wc-blocks-style', 'wc-blocks-vendors-style' ) );
		$rules['script_src'] = array_merge( $rules['script_src'], array( '/plugins/woocommerce/' ) );
		$rules['style_src']  = array_merge( $rules['style_src'], array( '/plugins/woocommerce/' ) );
	}
	return $rules;
}

/**
 * Does a URL hold one of the parts?
 *
 * @param string   $src   URL.
 * @param string[] $parts Parts.
 * @return bool
 */
function bth_speed_src_matches( $src, $parts ) {
	foreach ( $parts as $part ) {
		if ( '' !== (string) $src && false !== stripos( (string) $src, $part ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Handles removed on this page (for the HTML note).
 *
 * @param string|null $add Handle to add.
 * @return string[]
 */
function bth_speed_removed( $add = null ) {
	static $removed = array();
	if ( null !== $add && ! in_array( $add, $removed, true ) ) {
		$removed[] = $add;
	}
	return $removed;
}

/**
 * Takes the unused assets out of the queue (dependencies of kept scripts
 * are still printed by WordPress) and defers Pixel Cat.
 */
function bth_speed_dequeue() {
	if ( ! bth_speed_active() ) {
		return;
	}
	$rules   = bth_speed_rules();
	$scripts = wp_scripts();
	foreach ( (array) $scripts->queue as $handle ) {
		$src = isset( $scripts->registered[ $handle ] ) ? (string) $scripts->registered[ $handle ]->src : '';
		if ( in_array( $handle, $rules['scripts'], true ) || bth_speed_src_matches( $src, $rules['script_src'] ) ) {
			wp_dequeue_script( $handle );
			bth_speed_removed( $handle );
		}
	}
	$styles = wp_styles();
	foreach ( (array) $styles->queue as $handle ) {
		$src = isset( $styles->registered[ $handle ] ) ? (string) $styles->registered[ $handle ]->src : '';
		$wc_block = 0 === strpos( $handle, 'wc-blocks-' ) && in_array( 'wc-blocks-style', $rules['styles'], true );
		if ( $wc_block || in_array( $handle, $rules['styles'], true ) || bth_speed_src_matches( $src, $rules['style_src'] ) ) {
			wp_dequeue_style( $handle );
			bth_speed_removed( $handle );
		}
	}
	// Pixel Cat: with no pixel ID its files have nothing to do (not loaded);
	// with one, they load later (the Meta Pixel still fires PageView).
	$pixel = bth_speed_pixelcat_has_pixel();
	foreach ( array( 'fca_pc_client_js', 'fca_pc_video_js' ) as $handle ) {
		if ( ! $pixel ) {
			if ( in_array( $handle, (array) $scripts->queue, true ) ) {
				wp_dequeue_script( $handle );
				bth_speed_removed( $handle );
			}
		} elseif ( isset( $scripts->registered[ $handle ] ) ) {
			wp_script_add_data( $handle, 'strategy', 'defer' );
		}
	}
}

/**
 * Does Pixel Cat have a pixel ID that is not paused (its option "fca_pc":
 * "pixels" = JSON entries with "pixel" and "paused")? True when Pixel Cat
 * is not installed the old way (an "id" / "ids" option).
 *
 * @return bool
 */
function bth_speed_pixelcat_has_pixel() {
	$options = get_option( 'fca_pc', array() );
	if ( ! is_array( $options ) ) {
		return false;
	}
	if ( ! empty( $options['id'] ) || ! empty( $options['ids'] ) ) {
		return true; // Settings from before Pixel Cat 2.6.
	}
	foreach ( (array) ( $options['pixels'] ?? array() ) as $pixel ) {
		$pixel = is_string( $pixel ) ? json_decode( $pixel, true ) : (array) $pixel;
		if ( is_array( $pixel ) && '' !== trim( (string) ( $pixel['pixel'] ?? '' ) ) && empty( $pixel['paused'] ) ) {
			return true;
		}
	}
	return false;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( bth_speed_active() && ! bth_speed_woo_page() ) {
			add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
		}
	},
	1
);
add_action( 'wp_enqueue_scripts', 'bth_speed_dequeue', 9999 );
// Assets queued while the page is built (blocks, shortcodes) print in the
// footer: clean the queue once more before they print.
add_action( 'wp_print_footer_scripts', 'bth_speed_dequeue', 1 );

add_filter( 'script_loader_tag', 'bth_speed_defer_tag', 10, 2 );
/**
 * Adds "defer" to Pixel Cat's script tags when WordPress did not (WordPress
 * older than 6.3 has no loading strategy). Their data script comes before
 * them, so it still runs first.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function bth_speed_defer_tag( $tag, $handle ) {
	if ( ! in_array( $handle, array( 'fca_pc_client_js', 'fca_pc_video_js' ), true ) || ! bth_speed_active() ) {
		return $tag;
	}
	return preg_replace( '/<script(?![^>]*\b(?:defer|async)\b)([^>]*\bsrc=)/i', '<script defer$1', $tag, 1 );
}

add_action( 'wp_footer', 'bth_speed_note', 9999 );
/**
 * For admins: an HTML comment listing what the clean-up removed on this
 * page (view the page source to check).
 */
function bth_speed_note() {
	if ( bth_speed_active() && current_user_can( 'manage_options' ) ) {
		echo "\n<!-- BTH speed clean-up removed: " . esc_html( implode( ', ', bth_speed_removed() ) ?: 'nothing' ) . " -->\n";
	}
}

add_action( 'customize_register', 'bth_speed_customize', 20 );
/**
 * The "Speed clean-up" switch (section BTH contact).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function bth_speed_customize( $wp_customize ) {
	$wp_customize->add_setting(
		'bth_speed_cleanup',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'bth_speed_cleanup',
		array(
			'label'       => __( 'Speed clean-up', 'bth' ),
			'description' => __( 'On: the site does not load files of plugins the theme does not use (WooCommerce, Starter Templates, Google Fonts) and loads Pixel Cat later. Plugins are not changed. Off: everything loads as before.', 'bth' ),
			'section'     => 'bth_contact',
			'type'        => 'checkbox',
			'priority'    => 6,
		)
	);
}

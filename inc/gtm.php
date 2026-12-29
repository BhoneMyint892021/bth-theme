<?php
/**
 * Google Tag Manager: loaded only when Customize → BTH contact → "Google
 * Tag Manager ID" holds a valid ID (GTM-XXXXXXX). The theme prints no other
 * tag: Google Analytics, Ads and any pixel are set up inside GTM, from the
 * events main.js pushes to the dataLayer (README: "Tracking").
 *
 * In its own file so the Tracking check (inc/tracking-check.php) can tell
 * this loader apart from code printed by plugins.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', 'bth_gtm_head', 1 );
/**
 * The GTM snippet, as high in the <head> as possible.
 */
function bth_gtm_head() {
	$id = bth_gtm_id();
	if ( '' === $id || is_customize_preview() ) {
		return;
	}
	?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js( $id ); ?>');</script>
	<?php
}

add_action( 'wp_body_open', 'bth_gtm_body', 1 );
/**
 * The GTM <noscript> fallback, right after <body>.
 */
function bth_gtm_body() {
	$id = bth_gtm_id();
	if ( '' === $id || is_customize_preview() ) {
		return;
	}
	printf(
		'<noscript><iframe src="%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n",
		esc_url( 'https://www.googletagmanager.com/ns.html?id=' . rawurlencode( $id ) )
	);
}

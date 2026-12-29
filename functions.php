<?php
/**
 * Bangkok Treasure Hunts theme bootstrap.
 *
 * Only loads the files in /inc. Each file has one job, see README.md.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

define( 'BTH_DIR', get_template_directory() );
define( 'BTH_URI', get_template_directory_uri() );

/** Page templates (relative to the theme folder). */
define( 'BTH_CATEGORY_TEMPLATE', 'templates/template-category.php' );
define( 'BTH_ACTIVITY_TEMPLATE', 'templates/template-activity.php' );
define( 'BTH_ABOUT_TEMPLATE', 'templates/template-about.php' );
define( 'BTH_CONTACT_TEMPLATE', 'templates/template-contact.php' );
define( 'BTH_HUNTS_TEMPLATE', 'templates/template-hunts.php' );
define( 'BTH_KEYWORD_TEMPLATE', 'templates/template-keyword.php' );
define( 'BTH_HUB_TEMPLATE', 'templates/template-hub.php' );
define( 'BTH_REASONS_TEMPLATE', 'templates/template-reasons.php' );
define( 'BTH_STEPS_TEMPLATE', 'templates/template-steps.php' );
define( 'BTH_COMPARISON_TEMPLATE', 'templates/template-comparison.php' );

/** Slug of the blog page (Settings → Reading → Posts page), when it exists. */
define( 'BTH_BLOG_SLUG', 'blog' );

require BTH_DIR . '/inc/gettext-guard.php'; // First: translations with broken placeholders never reach sprintf().
require BTH_DIR . '/inc/setup.php';
require BTH_DIR . '/inc/helpers.php';
require BTH_DIR . '/inc/family.php'; // Reviews, Team Building BKK and its sister brands (before the settings: their defaults).
require BTH_DIR . '/inc/contact-settings.php';
require BTH_DIR . '/inc/activities.php';
require BTH_DIR . '/inc/teasers.php'; // Activity teaser videos (YouTube): IDs, posters, schema.
require BTH_DIR . '/inc/activity-content.php'; // Activity content from the TB templates: About, Highlights, What's included…
require BTH_DIR . '/inc/activity-schema.php'; // Service schema of activity pages (unless Rank Math has one).
require BTH_DIR . '/inc/menu.php';
require BTH_DIR . '/inc/assets.php';
require BTH_DIR . '/inc/gtm.php';
require BTH_DIR . '/inc/content-cleaner.php';
require BTH_DIR . '/inc/faq.php';
require BTH_DIR . '/inc/blog.php';
require BTH_DIR . '/inc/contact-form.php';
require BTH_DIR . '/inc/speed.php'; // Speed clean-up: unused plugin files not loaded (Customizer switch).
require BTH_DIR . '/inc/rank-math.php';
require BTH_DIR . '/inc/redirects.php'; // 301s of pages moved by "Take over".
require BTH_DIR . '/inc/keyword-pages.php'; // Keyword pages, hubs, related activities.
require BTH_DIR . '/inc/layouts.php'; // Company pages: the page text re-arranged, every word kept.
require BTH_DIR . '/inc/about.php'; // About page: its layout, team list, logos.
require BTH_DIR . '/inc/navigation.php'; // Where the pages are linked: menu lists, homepage lists, side box, footer.

if ( is_admin() ) {
	require BTH_DIR . '/inc/activity-box.php';
	require BTH_DIR . '/inc/admin-import.php';
	require BTH_DIR . '/inc/data-update.php';
	require BTH_DIR . '/inc/featured-images.php';
	require BTH_DIR . '/inc/content-fill.php';
	require BTH_DIR . '/inc/seo-new.php';
	require BTH_DIR . '/inc/rank-math-editor.php'; // Rank Math editor analysis reads the theme's content too (editor only).
	require BTH_DIR . '/inc/takeover.php';
	require BTH_DIR . '/inc/old-pages.php';
	require BTH_DIR . '/inc/elementor-convert.php';
	require BTH_DIR . '/inc/keyword-box.php';
	require BTH_DIR . '/inc/about-box.php';
	require BTH_DIR . '/inc/layouts-check.php';
	require BTH_DIR . '/inc/elementor-check.php';
	require BTH_DIR . '/inc/pages-audit.php';
	require BTH_DIR . '/inc/meta-trim.php';
	require BTH_DIR . '/inc/seo-fix.php';
	require BTH_DIR . '/inc/launch-redirects.php';
	require BTH_DIR . '/inc/seo-titles.php';
	require BTH_DIR . '/inc/text-fixes.php';
	require BTH_DIR . '/inc/tracking-check.php';
}

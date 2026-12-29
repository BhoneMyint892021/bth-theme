<?php
/**
 * Site header (approved design Header.dc.html): <head> (with wp_head() for
 * Rank Math), the dark top bar (line, phone, "Get a quote"), then the
 * header: logo, the hunt dropdowns built from the pages (inc/menu.php),
 * About · Blog and the gold "Get a quote" button. Phones (≤900px): burger.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#1F4D3F">
	<?php if ( ! has_site_icon() ) : ?>
		<link rel="icon" href="<?php echo esc_url( bth_asset_url( 'assets/img/bth-icon.svg' ) ); ?>" type="image/svg+xml">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'bth' ); ?></a>

<div class="topbar">
	<div class="container topbar__inner">
		<span class="topbar__line">
			<?php
			printf(
				/* translators: %s: "Team Building BKK" (link to the parent company). */
				esc_html__( 'A %s company · groups of 5 to 500+', 'bth' ),
				'<a href="' . esc_url( BTH_PARENT_URL ) . '" target="_blank" rel="noopener">Team Building BKK</a>'
			);
			?>
		</span>
		<span class="topbar__links">
			<a href="<?php echo esc_url( bth_phone_link() ); ?>" data-bth-location="top_bar"><?php echo esc_html( bth_phone_display() ); ?></a>
			<?php bth_quote_link( 'top_bar', 'topbar__quote' ); ?>
		</span>
	</div>
</div>

<header class="site-header">
	<div class="container site-header__inner">
		<?php bth_logo( 'dark' ); ?>
		<button class="nav-toggle js-only" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?php esc_attr_e( 'Open menu', 'bth' ); ?>" data-label-open="<?php esc_attr_e( 'Open menu', 'bth' ); ?>" data-label-close="<?php esc_attr_e( 'Close menu', 'bth' ); ?>">
			<?php echo bth_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
		<nav id="site-nav" class="site-nav" aria-label="<?php esc_attr_e( 'Main', 'bth' ); ?>">
			<?php bth_header_nav(); ?>
			<?php bth_quote_link( 'header', 'btn btn--gold site-nav__cta' ); ?>
		</nav>
	</div>
</header>

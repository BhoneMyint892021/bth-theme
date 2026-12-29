<?php
/**
 * Homepage hero video: a plain HTML5 video (an MP4 from the Media
 * Library), no YouTube player, no buttons. Muted, looped, inline, no
 * controls; clicks do nothing. The poster image (the LCP image) shows until
 * the video plays. main.js sets the video's address and starts it after
 * the page has loaded, never for reduced motion; without JavaScript the
 * poster stays.
 *
 * Settings: Customize → BTH homepage → "Hero loop video" (MP4 address) and
 * "Hero loop video poster" (empty = "Homepage video poster image").
 *
 * @package BTH
 *
 * @var array $args {
 *     @type string $src    MP4 address.
 *     @type int    $poster Poster attachment ID (0 = none).
 *     @type string $title  Accessible name of the box.
 * }
 */

defined( 'ABSPATH' ) || exit;

$bth_src    = (string) ( $args['src'] ?? '' );
$bth_poster = (int) ( $args['poster'] ?? 0 );
if ( '' === $bth_src ) {
	return;
}
?>
<div class="video video--hero" role="img" aria-label="<?php echo esc_attr( (string) ( $args['title'] ?? '' ) ); ?>">
	<?php
	if ( $bth_poster ) {
		echo wp_get_attachment_image(
			$bth_poster,
			'large',
			false,
			array(
				'class'         => 'video__poster',
				'alt'           => '',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'sizes'         => '(min-width: 1240px) 580px, (min-width: 900px) 46vw, 92vw',
			)
		);
	}
	?>
	<video class="video__clip" muted autoplay loop playsinline disablepictureinpicture disableremoteplayback preload="none" data-src="<?php echo esc_url( $bth_src ); ?>" aria-hidden="true" tabindex="-1"></video>
</div>

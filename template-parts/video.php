<?php
/**
 * Click-to-play YouTube box ("lite" embed): a poster image and a play
 * button; the youtube-nocookie.com iframe is only added after the click
 * (main.js), so the page loads no YouTube code. Without JavaScript the
 * button is a link to the video on YouTube. An MP4 address instead of the
 * ID (activity teaser): same box, the HTML5 player after the click.
 *
 * @package BTH
 *
 * @var array $args {
 *     @type string $id     YouTube video ID.
 *     @type string $title  Accessible name, e.g. "Teams on a Bangkok treasure hunt".
 *     @type int    $poster Poster attachment ID (0 = the YouTube thumbnail:
 *                          hqdefault, and maxresdefault when YouTube has it).
 *     @type string $sizes  Sizes of the YouTube thumbnail ('' = the default).
 *     @type bool   $track  Push "video_play" to the dataLayer on play
 *                          (activity teaser: activity, version, video_id).
 *     @type string $label  Text under the play button ('' = none).
 *     @type bool   $eager  Load the poster now (first screen).
 *     @type string $loop   MP4 address: a muted loop plays in the box (not for
 *                          reduced motion), with a "Watch the full video"
 *                          button that opens the YouTube player.
 *     @type int    $loop_poster Poster of the loop (0 = $poster).
 *     @type int    $file_poster Poster when $id is a video file (MP4) address
 *                          instead of a YouTube ID (activity teaser: the first
 *                          photo). The click then plays the file in an HTML5
 *                          player (controls, sound), no YouTube at all.
 * }
 */

defined( 'ABSPATH' ) || exit;

$bth_id     = (string) $args['id'];
$bth_title  = (string) ( $args['title'] ?? '' );
$bth_poster = (int) ( $args['poster'] ?? 0 );
$bth_eager  = ! empty( $args['eager'] );
$bth_loop   = (string) ( $args['loop'] ?? '' );
$bth_file   = function_exists( 'bth_teaser_is_file' ) && bth_teaser_is_file( $bth_id );
if ( $bth_file ) {
	$bth_id     = bth_teaser_file_url( $bth_id );
	$bth_poster = (int) ( $args['file_poster'] ?? 0 );
	$bth_loop   = '';
}
if ( '' !== $bth_loop && ! empty( $args['loop_poster'] ) ) {
	$bth_poster = (int) $args['loop_poster'];
}
?>
<div class="video<?php echo '' !== $bth_loop ? ' video--loop' : ''; ?><?php echo $bth_file ? ' video--file' : ''; ?>" data-video="<?php echo esc_attr( $bth_id ); ?>" data-video-title="<?php echo esc_attr( $bth_title ); ?>"<?php echo ! empty( $args['track'] ) ? ' data-video-track' : ''; ?>>
	<?php
	if ( $bth_poster ) {
		echo wp_get_attachment_image(
			$bth_poster,
			'large',
			false,
			array(
				'class'         => 'video__poster',
				'alt'           => '',
				'loading'       => $bth_eager ? 'eager' : 'lazy',
				'fetchpriority' => $bth_eager ? 'high' : 'auto',
				'sizes'         => $bth_file && ! empty( $args['sizes'] ) ? $args['sizes'] : '(min-width: 1240px) 580px, (min-width: 900px) 46vw, 92vw',
			)
		);
	} elseif ( ! $bth_file ) {
		$bth_thumb = bth_youtube_poster( $bth_id );
		printf(
			'<img class="video__poster" src="%1$s"%2$s width="480" height="360" alt="" loading="%3$s"%4$s decoding="async">',
			esc_url( $bth_thumb['src'] ),
			'' !== $bth_thumb['srcset'] ? ' srcset="' . esc_attr( $bth_thumb['srcset'] ) . '" sizes="' . esc_attr( ! empty( $args['sizes'] ) ? $args['sizes'] : '(min-width: 1240px) 580px, (min-width: 900px) 46vw, 92vw' ) . '"' : '',
			$bth_eager ? 'eager' : 'lazy',
			$bth_eager ? ' fetchpriority="high"' : ''
		);
	}
	?>
	<?php if ( '' !== $bth_loop ) : ?>
		<?php // Muted loop: started by main.js (never for reduced motion; without JS the poster stays). ?>
		<video class="video__loop" muted loop playsinline preload="none" data-src="<?php echo esc_url( $bth_loop ); ?>" aria-hidden="true" tabindex="-1"></video>
	<?php endif; ?>
	<a class="video__play" href="<?php echo esc_url( $bth_file ? $bth_id : 'https://www.youtube.com/watch?v=' . rawurlencode( $bth_id ) ); ?>" target="_blank" rel="noopener" data-bth-location="video">
		<span class="video__btn"><?php echo bth_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<?php if ( '' !== $bth_loop ) : ?>
			<span class="video__label"><?php esc_html_e( 'Watch the full video', 'bth' ); ?></span>
		<?php elseif ( ! empty( $args['label'] ) ) : ?>
			<span class="video__label"><?php echo esc_html( $args['label'] ); ?></span>
		<?php endif; ?>
		<span class="screen-reader-text">
			<?php
			/* translators: %s: video title. */
			echo esc_html( sprintf( __( 'Play video: %s', 'bth' ), $bth_title ) );
			?>
		</span>
	</a>
</div>

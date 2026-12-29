<?php
/**
 * Activity teaser videos (Part 8): a YouTube video per activity, and
 * optionally one per version (the version's video wins). Instead of YouTube,
 * a teaser can be an MP4 file of the media library (bth_teaser_video()):
 * same box, the activity's first photo as poster, the HTML5 player with
 * controls and sound after the click. Shown as the big
 * first slot of the activity gallery (template-parts/video.php: poster,
 * play button, the youtube-nocookie player only after the click); the
 * slot follows the version buttons (main.js).
 *
 * - bth_youtube_id(): any YouTube link or ID → the 11-character ID (the
 *   only thing stored).
 * - Poster: hqdefault.jpg, plus maxresdefault.jpg when YouTube has it
 *   (checked once per video, remembered in an option).
 * - Schema: a VideoObject per teaser on the activity page, only when Rank
 *   Math does not print one already. No upload date: it is not known here
 *   (Google asks for it for video rich results).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: video ID => 1 (maxresdefault.jpg exists) / 0 (it does not). */
define( 'BTH_YOUTUBE_MAXRES', 'bth_youtube_maxres' );

/**
 * The 11-character ID of a YouTube link or ID ('' when there is none):
 * youtu.be/ID?si=…, youtube.com/watch?v=ID, /embed/ID, /shorts/ID,
 * /live/ID, youtube-nocookie.com/embed/ID, or the ID itself.
 *
 * @param string $input Link or ID.
 * @return string
 */
function bth_youtube_id( $input ) {
	$input = trim( (string) $input );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $input ) ) {
		return $input;
	}
	if ( '' === $input ) {
		return '';
	}
	if ( ! preg_match( '~^[a-z]+://~i', $input ) ) {
		$input = 'https://' . ltrim( $input, '/' );
	}
	$parts = wp_parse_url( $input );
	$host  = strtolower( preg_replace( '/^(?:www|m|music)\./', '', (string) ( $parts['host'] ?? '' ) ) );
	$path  = trim( (string) ( $parts['path'] ?? '' ), '/' );
	$id    = '';
	if ( 'youtu.be' === $host ) {
		$id = strtok( $path, '/' );
	} elseif ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com' ), true ) ) {
		parse_str( (string) ( $parts['query'] ?? '' ), $query );
		if ( ! empty( $query['v'] ) && is_string( $query['v'] ) ) {
			$id = $query['v'];
		} elseif ( preg_match( '~^(?:embed|shorts|live|v|e)/([^/]+)~', $path, $m ) ) {
			$id = $m[1];
		}
	}
	return preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $id ) ? (string) $id : '';
}

/**
 * A teaser video field: a YouTube link or ID gives the 11-character ID (as
 * before); else an MP4 / WebM file address (a full http(s) URL, or a path
 * from the site root such as /wp-content/uploads/…/clip.mp4) is kept as
 * typed (cleaned); anything else gives ''.
 *
 * @param string $input YouTube link or ID, or a video file address.
 * @return string
 */
function bth_teaser_video( $input ) {
	$input = trim( (string) $input );
	$id    = bth_youtube_id( $input );
	if ( '' !== $id || '' === $input ) {
		return $id;
	}
	$path = (string) wp_parse_url( $input, PHP_URL_PATH );
	if ( ! preg_match( '/\.(?:mp4|m4v|webm)$/i', $path ) ) {
		return '';
	}
	if ( '/' === $input[0] && '/' !== ( $input[1] ?? '' ) ) {
		return '/' . ltrim( (string) preg_replace( '#[^A-Za-z0-9/_.%~-]#', '', $path ), '/' ); // A path only.
	}
	return (string) esc_url_raw( $input, array( 'http', 'https' ) );
}

/**
 * Whether a teaser value (bth_teaser_video()) is a video file (MP4…), not a
 * YouTube ID. A YouTube ID never holds a "/".
 *
 * @param string $video Teaser value.
 * @return bool
 */
function bth_teaser_is_file( $video ) {
	return false !== strpos( (string) $video, '/' );
}

/**
 * The full address of a video file teaser (a path from the site root gets
 * the site's address).
 *
 * @param string $video Teaser value (a file).
 * @return string
 */
function bth_teaser_file_url( $video ) {
	$video = (string) $video;
	return '/' === substr( $video, 0, 1 ) && '/' !== substr( $video, 1, 1 ) ? home_url( $video ) : $video;
}

/**
 * The poster of a teaser: YouTube's for a YouTube ID; for a video file the
 * activity's first photo (the featured image), as an attachment ID.
 *
 * @param string $video  Teaser value.
 * @param int    $poster Attachment ID used for a video file (0 = none).
 * @return array{src:string,srcset:string}
 */
function bth_teaser_poster( $video, $poster = 0 ) {
	if ( ! bth_teaser_is_file( $video ) ) {
		return bth_youtube_poster( $video );
	}
	$src = $poster ? wp_get_attachment_image_url( $poster, 'large' ) : '';
	$set = $poster ? wp_get_attachment_image_srcset( $poster, 'large' ) : '';
	return array(
		'src'    => (string) $src,
		'srcset' => (string) $set,
	);
}

/**
 * Whether YouTube has the big poster (maxresdefault.jpg) of a video:
 * asked once (HEAD request), then remembered. A failed request is tried
 * again after a day, and means "no" meanwhile.
 *
 * @param string $id    Video ID.
 * @param bool   $fetch Ask YouTube when not known yet.
 * @return bool
 */
function bth_youtube_maxres( $id, $fetch = true ) {
	$known = get_option( BTH_YOUTUBE_MAXRES, array() );
	$known = is_array( $known ) ? $known : array();
	if ( isset( $known[ $id ] ) ) {
		return (bool) $known[ $id ];
	}
	if ( ! $fetch || get_transient( 'bth_yt_wait_' . $id ) ) {
		return false;
	}
	$response = wp_remote_head( 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/maxresdefault.jpg', array( 'timeout' => 3 ) );
	$code     = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code && 404 !== $code ) {
		set_transient( 'bth_yt_wait_' . $id, 1, DAY_IN_SECONDS );
		return false;
	}
	$known[ $id ] = 200 === $code ? 1 : 0;
	update_option( BTH_YOUTUBE_MAXRES, $known );
	return (bool) $known[ $id ];
}

/**
 * The poster of a video: src (hqdefault, 480 × 360) and srcset (with
 * maxresdefault, 1280 × 720, when YouTube has it).
 *
 * @param string $id Video ID.
 * @return array{src:string,srcset:string}
 */
function bth_youtube_poster( $id ) {
	$base = 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/';
	return array(
		'src'    => $base . 'hqdefault.jpg',
		'srcset' => bth_youtube_maxres( $id ) ? $base . 'hqdefault.jpg 480w, ' . $base . 'maxresdefault.jpg 1280w' : '',
	);
}

/**
 * The teasers of an activity: the video of the first version (what the
 * page opens with), any video at all, and per version key its video (its
 * own, else the activity's; '' = none).
 *
 * @param array $activity Activity (bth_get_activity()).
 * @return array{first:string,any:string,versions:array<string,string>}
 */
function bth_activity_teasers( $activity ) {
	$out = array(
		'first'    => (string) $activity['video'],
		'any'      => (string) $activity['video'],
		'versions' => array(),
	);
	foreach ( $activity['versions'] as $i => $version ) {
		$id                                 = '' !== $version['video'] ? $version['video'] : (string) $activity['video'];
		$out['versions'][ $version['key'] ] = $id;
		if ( 0 === $i ) {
			$out['first'] = $id;
		}
		if ( '' === $out['any'] ) {
			$out['any'] = $id;
		}
	}
	return $out;
}

/**
 * The VideoObject entities of an activity page: one per video.
 *
 * @param array $activity Activity.
 * @return array[]
 */
function bth_teaser_schema( $activity ) {
	$videos = array();
	if ( '' !== $activity['video'] ) {
		$videos[ $activity['video'] ] = '';
	}
	foreach ( $activity['versions'] as $version ) {
		if ( '' !== $version['video'] && ! isset( $videos[ $version['video'] ] ) ) {
			$videos[ $version['video'] ] = $version['label'];
		}
	}
	$tagline = bth_text( $activity['tagline'] );
	$out     = array();
	foreach ( $videos as $id => $label ) {
		$name = '' !== $label ? $activity['title'] . ' (' . $label . ')' : $activity['title'];
		if ( bth_teaser_is_file( $id ) ) {
			// A video file (MP4): its address, and the poster shown on the page (the first photo).
			$thumb = $activity['photos'] ? (string) wp_get_attachment_image_url( $activity['photos'][0], 'large' ) : '';
			if ( '' === $thumb ) {
				continue; // Google needs a thumbnail.
			}
			$out[] = array(
				'@type'        => 'VideoObject',
				/* translators: %s: activity name. */
				'name'         => sprintf( __( '%s – teaser', 'bth' ), $name ),
				'description'  => '' !== $tagline ? $tagline : $activity['title'],
				'thumbnailUrl' => $thumb,
				'contentUrl'   => bth_teaser_file_url( $id ),
			);
			continue;
		}
		$poster = bth_youtube_poster( $id );
		$out[]  = array(
			'@type'        => 'VideoObject',
			/* translators: %s: activity name. */
			'name'         => sprintf( __( '%s – teaser', 'bth' ), $name ),
			'description'  => '' !== $tagline ? $tagline : $activity['title'],
			'thumbnailUrl' => '' !== $poster['srcset'] ? str_replace( 'hqdefault', 'maxresdefault', $poster['src'] ) : $poster['src'],
			'embedUrl'     => 'https://www.youtube.com/embed/' . $id,
			'contentUrl'   => 'https://www.youtube.com/watch?v=' . $id,
		);
	}
	return $out;
}

/**
 * The activity shown on this request (an activity page), or null.
 *
 * @return array|null
 */
function bth_teaser_activity() {
	if ( ! is_page() || ! bth_is_activity_page( get_queried_object_id() ) ) {
		return null;
	}
	return bth_get_activity( get_queried_object_id() );
}

add_filter( 'rank_math/json_ld', 'bth_teaser_rank_math', 100, 2 );
/**
 * Rank Math prints the schema: the teasers are added to its graph, unless
 * it has a VideoObject already (a Video schema set in Rank Math).
 *
 * @param array $data   Rank Math's schema entities.
 * @param mixed $jsonld Rank Math's JsonLD object.
 * @return array
 */
function bth_teaser_rank_math( $data, $jsonld = null ) {
	$activity = bth_teaser_activity();
	if ( ! $activity ) {
		return $data;
	}
	foreach ( (array) $data as $entity ) {
		if ( is_array( $entity ) && in_array( 'VideoObject', (array) ( $entity['@type'] ?? array() ), true ) ) {
			return $data;
		}
	}
	foreach ( bth_teaser_schema( $activity ) as $n => $video ) {
		$data[ 'bthTeaser' . $n ] = $video;
	}
	return $data;
}

add_action( 'wp_head', 'bth_teaser_schema_head', 30 );
/**
 * Without Rank Math: the teasers as their own JSON-LD block.
 */
function bth_teaser_schema_head() {
	if ( has_action( 'rank_math/head' ) || class_exists( 'RankMath' ) ) {
		return;
	}
	$activity = bth_teaser_activity();
	$videos   = $activity ? bth_teaser_schema( $activity ) : array();
	if ( ! $videos ) {
		return;
	}
	$schema = array(
		'@context' => 'https://schema.org',
		'@graph'   => $videos,
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}

/**
 * Asks YouTube about the posters not known yet (admin: after a save or an
 * update, so visitors never wait for it).
 *
 * @param string[] $ids Video IDs.
 */
function bth_teasers_prefetch( $ids ) {
	foreach ( array_unique( array_filter( $ids ) ) as $id ) {
		if ( bth_teaser_is_file( $id ) ) {
			continue; // A video file: no YouTube poster to ask about.
		}
		bth_youtube_maxres( $id );
	}
}

/**
 * Every teaser video ID of the activity pages.
 *
 * @return string[]
 */
function bth_all_teaser_ids() {
	$ids   = array();
	$pages = get_pages(
		array(
			'hierarchical' => false,
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => BTH_ACTIVITY_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
		)
	);
	foreach ( $pages as $page ) {
		$ids[] = bth_youtube_id( (string) get_post_meta( $page->ID, '_bth_video', true ) );
		foreach ( bth_get_versions( $page->ID ) as $version ) {
			$ids[] = $version['video'];
		}
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

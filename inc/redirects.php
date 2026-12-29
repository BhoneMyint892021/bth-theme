<?php
/**
 * Redirect map: old path => new path, kept in the option
 * "bth_redirect_map" (so it works on any copy of the site, staging or
 * live). Filled by "Take over" (inc/takeover.php) when an old page moves
 * to its new place (/treasure-hunts/amazing-race/ → /amazing-race/), with
 * its child pages, and by the "Old pages plan" (inc/old-pages.php).
 *
 * - The site answers these old paths with a 301 to the new one while
 *   nothing else does (the old path gives a 404), so links and Google keep
 *   working even without a redirect plugin. The query string is kept;
 *   wp-admin, REST, login and other system paths are never redirected;
 *   chains are followed and loops never redirect.
 * - Tools → BTH import → "Launch redirects" lists them too, to create
 *   them in the Redirection plugin (with Undo).
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option holding the map. */
define( 'BTH_REDIRECT_MAP', 'bth_redirect_map' );

/**
 * The map: old path => new path ("/a/b/" => "/b/").
 *
 * @return array<string,string>
 */
function bth_redirect_map() {
	$map = get_option( BTH_REDIRECT_MAP, array() );
	return is_array( $map ) ? $map : array();
}

/**
 * A path of this site, "/amazing-race/" style (from a URL or a path).
 *
 * @param string $url URL or path.
 * @return string
 */
function bth_redirect_path( $url ) {
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	$home = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
	if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	return '/' . trim( $path, '/' ) . ( '' === trim( $path, '/' ) ? '' : '/' );
}

/**
 * Where a path ends up through the map (following chains), or '' when the
 * chain loops. A path not in the map ends up as itself.
 *
 * @param string     $path Path.
 * @param array|null $map  Map (null = the saved one).
 * @return string
 */
function bth_redirect_resolve( $path, $map = null ) {
	$map  = null === $map ? bth_redirect_map() : $map;
	$seen = array();
	$path = bth_redirect_path( $path );
	while ( isset( $map[ $path ] ) ) {
		if ( isset( $seen[ $path ] ) || count( $seen ) > 10 ) {
			return ''; // A loop (or a silly chain): never redirect.
		}
		$seen[ $path ] = true;
		$path          = bth_redirect_path( $map[ $path ] );
	}
	return $path;
}

/**
 * Adds (or updates) a row. Never a loop: a row whose target ends up back
 * at its source is refused; rows pointing to the new source are pointed
 * straight at the final target (no chains); a target that is a source
 * itself stops being one only when it is a published page again.
 *
 * @param string $from Old path or URL.
 * @param string $to   New path or URL.
 * @return bool Added.
 */
function bth_redirect_map_add( $from, $to ) {
	$from = bth_redirect_path( $from );
	$to   = bth_redirect_path( $to );
	$map  = bth_redirect_map();
	if ( $from === $to || '/' === $from || bth_redirect_is_system( $from ) ) {
		return false;
	}
	if ( isset( $map[ $to ] ) && bth_redirect_is_live( $to ) ) {
		unset( $map[ $to ] ); // The target is a real page again.
	}
	$final = bth_redirect_resolve( $to, $map );
	if ( '' === $final || $final === $from ) {
		return false;
	}
	foreach ( $map as $source => $target ) {
		if ( bth_redirect_path( $target ) === $from ) {
			$map[ $source ] = $final;
		}
	}
	$map[ $from ] = $final;
	foreach ( $map as $source => $target ) {
		if ( $source === bth_redirect_path( $target ) ) {
			unset( $map[ $source ] );
		}
	}
	update_option( BTH_REDIRECT_MAP, $map, false );
	return true;
}

/**
 * Is a path a published page or post of this site (or the homepage)?
 *
 * @param string $path Path.
 * @return bool
 */
function bth_redirect_is_live( $path ) {
	$path = bth_redirect_path( $path );
	if ( '/' === $path ) {
		return true;
	}
	$id = url_to_postid( home_url( $path ) );
	return $id && 'publish' === get_post_status( $id );
}

/**
 * A WordPress system path that must never be redirected (admin, REST,
 * login, XML-RPC, cron, uploads).
 *
 * @param string $path Path.
 * @return bool
 */
function bth_redirect_is_system( $path ) {
	return (bool) preg_match( '#^/(?:wp-admin|wp-json|wp-login\.php|xmlrpc\.php|wp-cron\.php|wp-content|wp-includes)(?:/|$)#i', (string) $path );
}

/**
 * Removes a row.
 *
 * @param string $from Old path.
 */
function bth_redirect_map_remove( $from ) {
	$map = bth_redirect_map();
	unset( $map[ bth_redirect_path( $from ) ] );
	update_option( BTH_REDIRECT_MAP, $map, false );
}

add_action( 'template_redirect', 'bth_redirect_moved_page', 1 );
/**
 * 301 from an old path of the map to its new path, when the old path is
 * a 404 (a real page or a Redirection rule always wins).
 */
function bth_redirect_moved_page() {
	if ( ! is_404() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$map = bth_redirect_map();
	if ( ! $map ) {
		return;
	}
	$uri  = (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared to the map only.
	$path = bth_redirect_path( $uri );
	if ( bth_redirect_is_system( $path ) ) {
		return;
	}
	$from = null;
	foreach ( array_keys( $map ) as $source ) {
		if ( strtolower( $source ) === strtolower( $path ) ) {
			$from = $source;
			break;
		}
	}
	if ( null === $from ) {
		return;
	}
	$to = bth_redirect_resolve( $from, $map );
	if ( '' === $to || strtolower( $to ) === strtolower( $path ) ) {
		return; // Loop: never redirect.
	}
	$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
	wp_safe_redirect( home_url( $to ) . ( '' !== $query ? '?' . $query : '' ), 301, 'Bangkok Treasure Hunts' );
	exit;
}

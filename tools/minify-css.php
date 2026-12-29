<?php
/**
 * Makes assets/css/main.min.css from assets/css/main.css.
 *
 * Run it before each commit that changes main.css (command line only):
 *
 *     php tools/minify-css.php
 *
 * (tools/minify-css.py does exactly the same where PHP is not installed:
 * python tools/minify-css.py.) The theme loads main.min.css only while its
 * first line holds the md5 of the current main.css (inc/assets.php,
 * bth_css_file()), so a forgotten run never serves old styles: main.css is
 * used instead.
 *
 * Safe minifying only: comments go, whitespace is collapsed, and spaces are
 * removed only around { } ; , > and after ":" (never before ":", so
 * ":lang(th) :is(h1)" keeps its descendant space; never around + or -, so
 * calc() keeps working). Quoted strings are never touched.
 *
 * @package BTH
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$bth_dir = dirname( __DIR__ );
$bth_src = $bth_dir . '/assets/css/main.css';
$bth_out = $bth_dir . '/assets/css/main.min.css';

$bth_css  = str_replace( "\r\n", "\n", (string) file_get_contents( $bth_src ) );
$bth_hash = md5( $bth_css );

// 1. One pass, left to right: comments go, quoted strings are put aside
// (an apostrophe in a comment never starts a string).
$bth_strings = array();
$bth_css     = preg_replace_callback(
	'#/\*.*?\*/|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'#s',
	static function ( $m ) use ( &$bth_strings ) {
		if ( 0 === strpos( $m[0], '/*' ) ) {
			return ' ';
		}
		$bth_strings[] = $m[0];
		return "\x01" . ( count( $bth_strings ) - 1 ) . "\x01";
	},
	$bth_css
);
// 2. Whitespace, spaces around { } ; , > and after ":".
$bth_css = preg_replace( '/\s+/', ' ', $bth_css );
$bth_css = preg_replace( '/\s*([{};,>])\s*/', '$1', $bth_css );
$bth_css = preg_replace( '/:\s+/', ':', $bth_css );
$bth_css = str_replace( ';}', '}', trim( $bth_css ) );
// 3. Strings back.
$bth_css = preg_replace_callback(
	"/\x01(\\d+)\x01/",
	static function ( $m ) use ( $bth_strings ) {
		return $bth_strings[ (int) $m[1] ];
	},
	$bth_css
);

file_put_contents( $bth_out, '/* bth-min source:' . $bth_hash . " (made by tools/minify-css from main.css, do not edit) */\n" . $bth_css . "\n" );
printf( "main.min.css: %d bytes (main.css %d bytes)\n", filesize( $bth_out ), filesize( $bth_src ) );

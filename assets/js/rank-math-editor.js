/**
 * Rank Math editor analysis: adds the content the theme prints on Activity
 * and Category pages (window.bthRankMath.html, from inc/rank-math-editor.php)
 * to the page text Rank Math analyses. Admin editor only; loaded only on
 * those pages.
 */
( function () {
	'use strict';
	var data = window.bthRankMath;
	if ( ! data || ! data.html || ! window.wp || ! window.wp.hooks ) {
		return;
	}
	window.wp.hooks.addFilter( 'rank_math_content', 'bth/theme-content', function ( content ) {
		return ( content || '' ) + '\n' + data.html;
	} );
	function refresh() {
		if ( window.rankMathEditor && typeof window.rankMathEditor.refresh === 'function' ) {
			window.rankMathEditor.refresh( 'content' );
		}
	}
	if ( 'complete' === document.readyState ) {
		setTimeout( refresh, 1000 );
	} else {
		window.addEventListener( 'load', function () {
			setTimeout( refresh, 1000 );
		} );
	}
}() );

/**
 * Bangkok Treasure Hunts theme script (no jQuery, loaded with "defer").
 *
 * 0. Sticky header: html.is-scrolled after 80px, header size in CSS variables
 * 1. Phone menu (burger, ≤900px)
 * 2. Hunt dropdowns (mega menu): click / Enter opens, Escape and a click
 *    outside close, one open at a time
 * 3. Category page: length filter buttons
 * 4. Activity page: version buttons (text, length, price table and booking
 *    card switch without a reload; #version=compact opens that version)
 * 5. Click-to-play YouTube ("lite" embed: the iframe loads after the click);
 *    an MP4 teaser: the HTML5 player (controls, sound) after the click;
 *    homepage hero: HTML5 video (muted loop, after page load)
 * 6. Tracking events for Google Tag Manager (window.dataLayer.push only)
 */
(function () {
	'use strict';

	var cfg = window.BTH || { track: {} };

	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

	/* 0. Sticky header ------------------------------------------------------
	   The header is position: sticky (main.css). A 1px marker 80px down the
	   page tells when the page is scrolled (IntersectionObserver, no scroll
	   handler): html.is-scrolled = shadow + smaller padding. The header's
	   real place is kept in CSS variables: --bth-header-bottom (the hunt
	   panels' max height), --bth-nav-top (the phone menu's max height) and
	   --bth-anchor (scroll-margin-top of in-page anchors). */
	var root = document.documentElement;
	var header = $('.site-header');
	var toggle = $('.nav-toggle');
	var nav = $('#site-nav');
	function measure() {
		if (!header) { return; }
		var box = header.getBoundingClientRect();
		var top = parseFloat(window.getComputedStyle(header).top) || 0;
		root.style.setProperty('--bth-header-bottom', Math.max(0, Math.round(box.bottom)) + 'px');
		root.style.setProperty('--bth-anchor', Math.round(top + header.offsetHeight + 16) + 'px');
		if (nav) {
			root.style.setProperty('--bth-nav-top', Math.max(0, Math.round(nav.getBoundingClientRect().top)) + 'px');
		}
	}
	if (header && 'IntersectionObserver' in window) {
		var marker = document.createElement('div');
		marker.setAttribute('aria-hidden', 'true');
		marker.style.cssText = 'position:absolute;top:80px;left:0;width:1px;height:1px;pointer-events:none;';
		document.body.insertBefore(marker, document.body.firstChild);
		new IntersectionObserver(function (entries) {
			var e = entries[0];
			root.classList.toggle('is-scrolled', !e.isIntersecting && e.boundingClientRect.top < 0);
			window.setTimeout(measure, 220); // After the padding transition.
		}).observe(marker);
	}
	measure();
	window.addEventListener('resize', measure, { passive: true });
	window.addEventListener('load', measure);

	/* 1. Phone menu ------------------------------------------------------- */
	function setMenu(open) {
		if (!toggle || !nav) { return; }
		nav.classList.toggle('is-open', open);
		toggle.setAttribute('aria-expanded', String(open));
		toggle.setAttribute('aria-label', toggle.getAttribute(open ? 'data-label-close' : 'data-label-open') || '');
		measure();
	}
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			setMenu(toggle.getAttribute('aria-expanded') !== 'true');
		});
	}

	/* 2. Hunt dropdowns --------------------------------------------------- */
	var megaButtons = $$('.nav-btn[aria-controls]');
	function panelOf(btn) { return document.getElementById(btn.getAttribute('aria-controls')); }
	function closeAll(except) {
		megaButtons.forEach(function (btn) {
			if (btn === except) { return; }
			btn.setAttribute('aria-expanded', 'false');
			var panel = panelOf(btn);
			if (panel) { panel.hidden = true; }
		});
	}
	megaButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var open = btn.getAttribute('aria-expanded') !== 'true';
			closeAll(btn);
			btn.setAttribute('aria-expanded', String(open));
			var panel = panelOf(btn);
			if (panel) { panel.hidden = !open; }
			measure();
		});
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		var openBtn = megaButtons.filter(function (btn) { return btn.getAttribute('aria-expanded') === 'true'; })[0];
		if (openBtn) {
			closeAll();
			openBtn.focus();
		} else if (nav && nav.classList.contains('is-open')) {
			setMenu(false);
			toggle.focus();
		}
	});
	document.addEventListener('click', function (e) {
		if (!e.target.closest || e.target.closest('.nav-item--mega')) { return; }
		closeAll();
	});
	// Desktop: focus leaving a dropdown (Tab past its last link) closes it.
	$$('.nav-item--mega').forEach(function (item) {
		item.addEventListener('focusout', function (e) {
			if (e.relatedTarget && !item.contains(e.relatedTarget) && toggle && window.getComputedStyle(toggle).display === 'none') {
				closeAll();
			}
		});
	});

	/* 3. Category page: length filter ------------------------------------- */
	var filters = $$('.filter[data-filter]');
	var list = $('[data-filter-list]');
	var empty = $('[data-filter-empty]');
	filters.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var want = btn.getAttribute('data-filter');
			var shown = 0;
			filters.forEach(function (other) { other.setAttribute('aria-pressed', String(other === btn)); });
			$$('.act-card', list).forEach(function (card) {
				var lengths = (card.getAttribute('data-length') || '').split(' ');
				var show = want === 'all' || lengths.indexOf(want) !== -1;
				card.classList.toggle('is-filtered', !show);
				shown += show ? 1 : 0;
			});
			if (empty) { empty.hidden = shown > 0; }
		});
	});

	/* 4. Activity page: versions ------------------------------------------ */
	var main = $('main[data-activity]');
	var versionButtons = $$('[data-version-btn]');
	// A teaser is a YouTube ID, or the address of a video file (MP4): an ID never holds a "/".
	function isVideoFile(id) { return String(id || '').indexOf('/') !== -1; }
	// Teaser slot: each version's video ({id, src, srcset} or null = slot hidden).
	var teaser = $('[data-teasers]');
	var teaserHtml = teaser ? teaser.innerHTML : '';
	var teaserNow = teaser ? ($('.video', teaser) || teaser).getAttribute('data-video') : '';
	function swapTeaser(key) {
		var map = {};
		try { map = JSON.parse(teaser.getAttribute('data-teasers')) || {}; } catch (err) { return; }
		if (!(key in map)) { return; }
		var item = map[key];
		teaser.hidden = !item;
		teaser.parentNode.classList.toggle('act-gallery--video', !!item);
		if (!item || item.id === teaserNow) { return; } // Same video: a playing one keeps playing.
		teaser.innerHTML = teaserHtml;
		var box = $('.video', teaser);
		var img = $('.video__poster', teaser);
		var link = $('.video__play', teaser);
		box.setAttribute('data-video', item.id);
		if (img) {
			if (item.srcset) { img.srcset = item.srcset; } else { img.removeAttribute('srcset'); }
			img.src = item.src;
		}
		if (img && !item.src) { img.parentNode.removeChild(img); } // A video file without a photo: no poster.
		box.classList.toggle('video--file', isVideoFile(item.id));
		if (link) { link.href = isVideoFile(item.id) ? item.id : 'https://www.youtube.com/watch?v=' + encodeURIComponent(item.id); }
		teaserNow = item.id;
	}
	function selectVersion(key, focus) {
		var btn = versionButtons.filter(function (b) { return b.getAttribute('data-version-btn') === key; })[0];
		if (!btn) { return; }
		versionButtons.forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
		$$('[data-version-panel]').forEach(function (el) { el.classList.toggle('is-active', el.getAttribute('data-version-panel') === key); });
		$$('[data-version-show]').forEach(function (el) { el.classList.toggle('is-active', el.getAttribute('data-version-show') === key); });
		if (teaser) { swapTeaser(key); }
		var label = btn.getAttribute('data-version-label') || '';
		if (main) { main.setAttribute('data-version', label); }
		// "Get a quote" links carry the version to the form.
		$$('a[data-bth-quote]', main || document).forEach(function (a) {
			try {
				var url = new URL(a.href, window.location.href);
				if (url.searchParams.has('version')) {
					url.searchParams.set('version', label);
					a.href = url.toString();
				}
			} catch (err) { /* old browser: the link keeps the first version */ }
		});
		if (focus) { btn.focus(); }
	}
	versionButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var key = btn.getAttribute('data-version-btn');
			selectVersion(key);
			if (window.history && window.history.replaceState) {
				window.history.replaceState(window.history.state, '', '#version=' + key);
			}
		});
	});
	function versionFromHash() {
		var m = /^#version=([a-z0-9-]+)$/.exec(window.location.hash || '');
		if (m) { selectVersion(m[1]); }
	}
	if (versionButtons.length) {
		versionFromHash();
		window.addEventListener('hashchange', versionFromHash);
	}
	// Long lists on phones (Highlights, What's included): "Show all" opens the rest.
	document.addEventListener('click', function (e) {
		var more = e.target && e.target.closest ? e.target.closest('[data-show-more]') : null;
		if (!more) { return; }
		if (more.previousElementSibling) { more.previousElementSibling.classList.add('is-open'); }
		more.hidden = true;
	});
	// Bottom bar (phones and tablets): shown unless the price bar, the booking
	// card or the footer is on screen (CSS hides it from 1100px).
	var stickyBar = $('[data-sticky-bar]');
	if (stickyBar && 'IntersectionObserver' in window) {
		var watched = [$('[data-price-bar]'), $('.act-side .booking'), $('.site-footer')].filter(Boolean);
		var onScreen = watched.map(function () { return true; });
		var barObserver = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) { onScreen[watched.indexOf(entry.target)] = entry.isIntersecting; });
			stickyBar.hidden = onScreen.some(Boolean);
			// A plugin's "back to top" button goes above the bar (CSS) while the bar shows.
			if (!stickyBar.hidden) { document.documentElement.style.setProperty('--sticky-bar-h', stickyBar.offsetHeight + 'px'); }
			document.documentElement.classList.toggle('has-sticky-bar', !stickyBar.hidden);
		});
		watched.forEach(function (el) { barObserver.observe(el); });
	}

	/* 5. Click-to-play YouTube -------------------------------------------- */
	// Hero loop (MP4, muted): starts when the box is shown, never for reduced motion.
	var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	$$('.video__loop[data-src]').forEach(function (video) {
		if (still) { return; }
		video.src = video.getAttribute('data-src');
		video.addEventListener('playing', function () { video.classList.add('is-playing'); });
		var p = video.play();
		if (p && p.catch) { p.catch(function () {}); }
	});
	// Homepage hero video (HTML5, muted, looped): its address is set and it
	// starts after the page has loaded, never for reduced motion (the poster
	// stays). Shown over the poster once it plays. No pause: when the browser
	// pauses it (tab hidden, power saving), it plays again when visible.
	$$('.video__clip[data-src]').forEach(function (video) {
		if (still) { return; }
		var play = function () {
			var p = video.play();
			if (p && p.catch) { p.catch(function () {}); }
		};
		video.addEventListener('playing', function () { video.classList.add('is-playing'); });
		video.addEventListener('pause', function () {
			if (!video.ended && !document.hidden) { play(); }
		});
		document.addEventListener('visibilitychange', function () {
			if (!document.hidden && video.paused) { play(); }
		});
		var start = function () {
			video.src = video.getAttribute('data-src');
			video.removeAttribute('data-src');
			play();
		};
		if (document.readyState === 'complete') { start(); } else { window.addEventListener('load', start); }
	});
	// One listener for every box (the teaser slot is re-built when the version changes).
	document.addEventListener('click', function (e) {
		var play = e.target && e.target.closest ? e.target.closest('.video__play') : null;
		var box = play ? play.closest('.video[data-video]') : null;
		if (!box || e.metaKey || e.ctrlKey || e.shiftKey) { return; } // New tab: keep the link.
		e.preventDefault();
		var id = box.getAttribute('data-video');
		if (box.hasAttribute('data-video-track')) { track('video_play', 'act_gallery', { video_id: id }); }
		if (isVideoFile(id)) {
			// MP4 teaser: the HTML5 player over the box, normal controls, with sound (started by the click).
			var clip = document.createElement('video');
			var poster = $('.video__poster', box);
			clip.className = 'video__file';
			clip.controls = true;
			clip.playsInline = true;
			clip.preload = 'auto';
			if (poster) { clip.poster = poster.currentSrc || poster.src; }
			clip.src = id;
			clip.setAttribute('aria-label', box.getAttribute('data-video-title') || 'Video');
			box.innerHTML = '';
			box.appendChild(clip);
			var started = clip.play();
			if (started && started.catch) { started.catch(function () {}); } // Blocked: the controls stay.
			clip.focus();
			return;
		}
		var frame = document.createElement('iframe');
		frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1';
		frame.title = box.getAttribute('data-video-title') || 'YouTube video';
		frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		frame.allowFullscreen = true;
		box.innerHTML = '';
		box.appendChild(frame);
		frame.focus();
	});

	/* 6. Tracking events for Google Tag Manager ----------------------------
	   window.dataLayer.push() only (GTM itself loads only when its ID is set
	   in the Customizer). One push per click, links are never delayed. The
	   company's standard names: whatsapp_click, clic_tel, clic_mail,
	   generate_lead_contact_form, plus quote_click for "Get a quote" and
	   video_play (activity teaser: activity, version, video_id).
	   Fields: click_location (data-bth-location of the link or its box,
	   else "other"), page_type, activity, version. No personal data. */
	function track(event, location, extra) {
		var data = {
			event: event,
			click_location: location || 'other',
			page_type: (cfg.track && cfg.track.page_type) || 'other',
			activity: (cfg.track && cfg.track.activity) || '',
			version: main ? (main.getAttribute('data-version') || '') : ''
		};
		Object.keys(extra || {}).forEach(function (key) { data[key] = extra[key]; });
		try {
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(data);
		} catch (err) { /* never stop the click */ }
	}
	function locationOf(el) {
		var box = el.closest('[data-bth-location]');
		return box ? box.getAttribute('data-bth-location') : 'other';
	}
	window.dataLayer = window.dataLayer || [];
	// Capture phase: the push happens before any other click handler.
	document.addEventListener('click', function (e) {
		var el = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!el) { return; }
		var href = el.getAttribute('href') || '';
		var where = locationOf(el);
		if (el.hasAttribute('data-bth-quote')) {
			track('quote_click', where, {});
		} else if (/^(?:https?:)?\/\/(?:www\.)?(?:wa\.me|api\.whatsapp\.com|web\.whatsapp\.com|chat\.whatsapp\.com)(?:\/|\?|$)/i.test(href) || /^whatsapp:/i.test(href)) {
			track('whatsapp_click', where, {});
		} else if (/^tel:/i.test(href)) {
			track('clic_tel', where, {});
		} else if (/^mailto:/i.test(href)) {
			track('clic_mail', where, {});
		}
	}, true);
	// Quote form: after a successful send (the thank-you box is on the page),
	// once; the tracking parameters then leave the address, so a reload does
	// not count the same request again.
	var sent = document.getElementById('bth-quote-success');
	if (sent) {
		track('generate_lead_contact_form', 'contact_form', {
			activity: sent.getAttribute('data-bth-activity') || '',
			version: sent.getAttribute('data-bth-version') || '',
			hunt: sent.getAttribute('data-bth-hunt') || ''
		});
		try {
			var url = new URL(window.location.href);
			['bth_quote', 'bth_h', 'bth_a', 'bth_v'].forEach(function (p) { url.searchParams.delete(p); });
			window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
		} catch (err) { /* old browser: nothing */ }
	}
})();

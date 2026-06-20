/* EPBD Premium Marketplace Header — JS (v1.7.54)
 * Vanilla JS, no jQuery. Owns: AJAX search (debounced, keyboard nav,
 * recent searches), sticky shrink, off-canvas drawer, mini-cart drawer.
 * WooCommerce cart_fragments hook keeps cart count + mini-cart fresh.
 */
(function () {
	if (!window.EPBD_PH) return;
	var CFG = window.EPBD_PH;
	var I18N = CFG.i18n || {};
	var RECENT_KEY = 'epbd_ph_recent_v1';

	/* ── Sticky shrink ─────────────────────────────────── */
	var header = document.querySelector('[data-epbd-ph]');
	if (header && CFG.sticky_shrink) {
		var raf = 0;
		var onScroll = function () {
			if (raf) return;
			raf = requestAnimationFrame(function () {
				header.setAttribute('data-scrolled', window.scrollY > 8 ? '1' : '0');
				raf = 0;
			});
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* ── Off-canvas drawer ─────────────────────────────── */
	var drawer = document.getElementById('epbd-ph-drawer');
	var burger = document.querySelector('[data-epbd-ph-burger]');
	function openDrawer() {
		if (!drawer) return;
		drawer.hidden = false;
		document.body.style.overflow = 'hidden';
		if (burger) burger.setAttribute('aria-expanded', 'true');
		var first = drawer.querySelector('a, button');
		if (first) first.focus();
	}
	function closeDrawer() {
		if (!drawer) return;
		drawer.hidden = true;
		document.body.style.overflow = '';
		if (burger) { burger.setAttribute('aria-expanded', 'false'); burger.focus(); }
	}
	if (burger) burger.addEventListener('click', openDrawer);

	/* ── Mini-cart drawer ──────────────────────────────── */
	var mc = document.getElementById('epbd-ph-mc');
	var cartBtn = document.querySelector('[data-epbd-ph-cart]');
	function openMC() {
		if (!mc) return;
		mc.hidden = false;
		document.body.style.overflow = 'hidden';
		if (cartBtn) cartBtn.setAttribute('aria-expanded', 'true');
		// Trigger WC mini-cart refresh
		if (window.jQuery && jQuery.fn) { jQuery(document.body).trigger('wc_fragment_refresh'); }
	}
	function closeMC() {
		if (!mc) return;
		mc.hidden = true;
		document.body.style.overflow = '';
		if (cartBtn) { cartBtn.setAttribute('aria-expanded', 'false'); cartBtn.focus(); }
	}
	if (cartBtn) cartBtn.addEventListener('click', function (e) { e.preventDefault(); openMC(); });

	/* ── Global close ─────────────────────────────────── */
	document.addEventListener('click', function (e) {
		var t = e.target;
		if (t && t.closest && t.closest('[data-epbd-ph-close]')) {
			closeDrawer(); closeMC();
		}
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			if (drawer && !drawer.hidden) closeDrawer();
			if (mc && !mc.hidden) closeMC();
			closeAllPops();
		}
	});

	/* ── AJAX search ──────────────────────────────────── */
	function getRecent() {
		try { return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); } catch (e) { return []; }
	}
	function pushRecent(q) {
		try {
			var arr = getRecent().filter(function (x) { return x !== q; });
			arr.unshift(q);
			localStorage.setItem(RECENT_KEY, JSON.stringify(arr.slice(0, 6)));
		} catch (e) {}
	}
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
		});
	}

	var searchInputs = document.querySelectorAll('[data-epbd-ph-search]');
	var searchPops = document.querySelectorAll('[data-epbd-ph-pop]');
	var debounceTimer = 0;
	var activeIdx = -1;

	function getPop(input) {
		var wrap = input.closest('.epbd-ph__search') || input.closest('.epbd-ph__bar-mobile');
		return wrap ? wrap.querySelector('[data-epbd-ph-pop]') : null;
	}

	function showPop(pop) { if (pop) pop.hidden = false; }
	function hidePop(pop) { if (pop) pop.hidden = true; }
	function closeAllPops() { searchPops.forEach(hidePop); activeIdx = -1; }

	function renderRecent(pop) {
		var r = getRecent();
		if (!r.length) { hidePop(pop); return; }
		var html = '<div class="epbd-ph__sr-head">' + esc(I18N.recent || 'Recent') + '</div>';
		r.forEach(function (q) {
			html += '<a class="epbd-ph__sr-row" data-recent="1" href="' + esc(CFG.shop_url) + '?s=' + encodeURIComponent(q) + '">' +
				'<span class="epbd-ph__sr-thumb" aria-hidden="true">🕘</span>' +
				'<div class="epbd-ph__sr-info"><span class="epbd-ph__sr-title">' + esc(q) + '</span></div></a>';
		});
		pop.innerHTML = html;
		showPop(pop);
	}

	function renderResults(pop, items, q) {
		if (!items.length) {
			pop.innerHTML = '<div class="epbd-ph__sr-empty">' + esc(I18N.no_results || 'No results') + '</div>';
			showPop(pop); return;
		}
		var html = '';
		items.forEach(function (it) {
			var meta = (it.type === 'product' ? 'Product' : (it.type || ''));
			if (it.sku) meta += ' · SKU ' + esc(it.sku);
			var price = it.price ? '<span class="epbd-ph__sr-price">' + it.price + '</span>' : '';
			var thumb = it.img
				? '<img class="epbd-ph__sr-thumb" src="' + esc(it.img) + '" alt="" loading="lazy">'
				: '<span class="epbd-ph__sr-thumb" aria-hidden="true">' + (it.type === 'product' ? '🛍' : '📄') + '</span>';
			html += '<a class="epbd-ph__sr-row" role="option" href="' + esc(it.url) + '">' +
				thumb + '<div class="epbd-ph__sr-info">' +
				'<span class="epbd-ph__sr-title">' + esc(it.title) + '</span>' +
				'<span class="epbd-ph__sr-meta">' + esc(meta) + price + '</span></div></a>';
		});
		html += '<a class="epbd-ph__sr-all" href="' + esc(CFG.shop_url) + '?s=' + encodeURIComponent(q) + '">' + esc(I18N.view_all || 'View all') + '</a>';
		pop.innerHTML = html;
		showPop(pop);
	}

	function runSearch(input) {
		var pop = getPop(input);
		if (!pop) return;
		var q = (input.value || '').trim();
		if (q.length < 2) { renderRecent(pop); return; }
		pop.innerHTML = '<div class="epbd-ph__sr-loading">' + esc(I18N.searching || '…') + '</div>';
		showPop(pop);
		var url = CFG.ajax_url + '?action=' + encodeURIComponent(CFG.search_action) + '&q=' + encodeURIComponent(q);
		fetch(url, { credentials: 'omit', cache: 'no-store' })
			.then(function (r) { return r.ok ? r.json() : { items: [], q: q }; })
			.then(function (j) {
				if ((input.value || '').trim() !== q) return; // stale
				renderResults(pop, j.items || [], q);
			})
			.catch(function () {
				pop.innerHTML = '<div class="epbd-ph__sr-empty">' + esc(I18N.no_results) + '</div>';
				showPop(pop);
			});
	}

	searchInputs.forEach(function (input) {
		input.addEventListener('focus', function () { runSearch(input); });
		input.addEventListener('input', function () {
			clearTimeout(debounceTimer);
			activeIdx = -1;
			debounceTimer = setTimeout(function () { runSearch(input); }, 180);
		});
		input.addEventListener('keydown', function (e) {
			var pop = getPop(input);
			if (!pop || pop.hidden) return;
			var rows = pop.querySelectorAll('.epbd-ph__sr-row');
			if (e.key === 'ArrowDown') {
				e.preventDefault();
				activeIdx = Math.min(activeIdx + 1, rows.length - 1);
				updateActive(rows);
			} else if (e.key === 'ArrowUp') {
				e.preventDefault();
				activeIdx = Math.max(activeIdx - 1, 0);
				updateActive(rows);
			} else if (e.key === 'Enter') {
				if (activeIdx >= 0 && rows[activeIdx]) {
					e.preventDefault();
					var q = (input.value || '').trim();
					if (q) pushRecent(q);
					window.location.href = rows[activeIdx].getAttribute('href');
				} else {
					var qv = (input.value || '').trim();
					if (qv) pushRecent(qv);
				}
			}
		});
		// submit handler
		var form = input.closest('form');
		if (form) form.addEventListener('submit', function () {
			var q = (input.value || '').trim();
			if (q) pushRecent(q);
		});
	});
	function updateActive(rows) {
		rows.forEach(function (r, i) {
			if (i === activeIdx) { r.setAttribute('aria-selected', 'true'); r.scrollIntoView({ block: 'nearest' }); }
			else r.removeAttribute('aria-selected');
		});
	}
	// click-outside closes pop
	document.addEventListener('click', function (e) {
		var t = e.target;
		if (t.closest && (t.closest('[data-epbd-ph-pop]') || t.closest('[data-epbd-ph-search]'))) return;
		closeAllPops();
	});

	/* ── WC cart fragments → ensure mini-cart auto-refresh ── */
	if (window.jQuery) {
		jQuery(document.body).on('added_to_cart removed_from_cart wc_fragments_refreshed', function () {
			// fragments handler updates [data-cart-count] + [data-mini-cart-inner] automatically
		});
	}
})();

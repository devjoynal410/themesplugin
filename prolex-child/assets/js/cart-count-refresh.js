/* EPBD Cart Count Refresh — keep header badge in sync with real WC session.
   Hits ?wc-ajax=get_refreshed_fragments on load and after every add_to_cart event. */
(function () {
	'use strict';
	if (typeof window === 'undefined' || !window.EPBD_CC || !EPBD_CC.endpoint) return;

	// Selectors of all known cart-count nodes across header + floating widgets
	const SELECTORS = [
		'.epbdg__cart',
		'.epbdg__cart .epbdg__count',
		'.cart-contents-count',
		'.cart-contents .count',
		'.prolex-fc-fab__badge',
		'[data-cart-count]',
		'.wcm-count',
		'.menu-cart-count'
	];

	function extractCount(html) {
		// Parse the fragments response (or any HTML) and look for the first
		// integer-ish cart count value (data-cart-count="N" or visible digits).
		if (!html) return null;
		// Try JSON first (WC returns JSON with fragments + cart_hash)
		try {
			const j = (typeof html === 'string') ? JSON.parse(html) : html;
			if (j && j.fragments) {
				for (const k in j.fragments) {
					const m = String(j.fragments[k]).match(/data-cart-count="(\d+)"|>\s*(\d+)\s*</);
					if (m) return parseInt(m[1] || m[2], 10);
				}
			}
			if (j && typeof j.cart_count !== 'undefined') return parseInt(j.cart_count, 10);
		} catch (_) {}
		return null;
	}

	function applyCount(n) {
		if (n == null || isNaN(n)) return;
		document.querySelectorAll(SELECTORS.join(',')).forEach(el => {
			// If element has a dedicated counter child, prefer that
			const inner = el.querySelector('.epbdg__count, .count, .badge');
			const target = inner || el;
			// Don't blow away icon SVGs that sit alongside text — only replace text nodes
			if (target === el && el.children && el.children.length) {
				// Walk text nodes and replace last text node containing only digits/whitespace
				let replaced = false;
				for (const node of el.childNodes) {
					if (node.nodeType === 3 && /\S/.test(node.nodeValue)) {
						node.nodeValue = node.nodeValue.replace(/\d+/, n);
						replaced = true;
					}
				}
				if (!replaced) target.appendChild(document.createTextNode(' ' + n));
			} else {
				target.textContent = String(n);
			}
			el.setAttribute('data-cart-count', String(n));
		});
	}

	async function refresh() {
		try {
			const r = await fetch(EPBD_CC.endpoint, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
			const j = await r.json();
			const n = extractCount(j);
			if (n !== null) applyCount(n);
			// Also splice in WC fragments where keys match selectors (mini cart, etc.)
			if (j && j.fragments) {
				for (const sel in j.fragments) {
					document.querySelectorAll(sel).forEach(el => { el.outerHTML = j.fragments[sel]; });
				}
			}
		} catch (e) { /* silent */ }
	}

	// Initial sync on every page load (fixes stale page-cached badge)
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', refresh, { once: true });
	} else {
		refresh();
	}

	// Hook into WC events when present (works with both jQuery + native)
	if (window.jQuery) {
		jQuery(document.body).on('added_to_cart removed_from_cart wc_fragments_refreshed wc_fragments_loaded updated_cart_totals', refresh);
	}
	document.addEventListener('added_to_cart', refresh);
	document.addEventListener('wc_fragments_refreshed', refresh);

	// When user comes back from /cart/ via back button, also refresh
	window.addEventListener('pageshow', e => { if (e.persisted) refresh(); });
})();

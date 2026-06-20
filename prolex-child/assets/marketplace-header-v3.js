/* EPBD Marketplace Header v3 — overlay search + Bangla-digit countdown */
(function () {
	'use strict';
	var BN = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
	function toBn(n) { n = String(n).padStart(2, '0'); return n.replace(/\d/g, function (d) { return BN[+d]; }); }

	function initSearch() {
		var overlay = document.querySelector('[data-mh3-search]');
		if (!overlay) return;
		var input = overlay.querySelector('[data-mh3-search-input]');
		function open() {
			overlay.hidden = false;
			document.body.style.overflow = 'hidden';
			setTimeout(function () { if (input) input.focus(); }, 30);
		}
		function close() {
			overlay.hidden = true;
			document.body.style.overflow = '';
		}
		document.querySelectorAll('[data-mh3-search-open]').forEach(function (b) { b.addEventListener('click', open); });
		document.querySelectorAll('[data-mh3-search-close]').forEach(function (b) { b.addEventListener('click', close); });
		overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !overlay.hidden) close(); });
	}

	function initCountdown() {
		var el = document.querySelector('[data-mh3-cd]');
		if (!el) return;
		var end = new Date(el.getAttribute('data-end')).getTime();
		if (isNaN(end)) { el.style.display = 'none'; return; }
		var h = el.querySelector('[data-h]'), m = el.querySelector('[data-m]'), s = el.querySelector('[data-s]');
		function tick() {
			var diff = end - Date.now();
			if (diff <= 0) { el.style.display = 'none'; return; }
			var hrs = Math.floor(diff / 3.6e6);
			var min = Math.floor(diff % 3.6e6 / 6e4);
			var sec = Math.floor(diff % 6e4 / 1000);
			h.textContent = toBn(hrs);
			m.textContent = toBn(min);
			s.textContent = toBn(sec);
		}
		tick();
		setInterval(tick, 1000);
	}

	function init() { initSearch(); initCountdown(); }
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else { init(); }
})();

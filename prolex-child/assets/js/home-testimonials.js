/* EPBD Testimonials slider — autoplay 5s, pause on hover/focus/visibility, swipe, keyboard */
(function () {
	'use strict';
	const root = document.querySelector('[data-ht-slider]');
	if (!root) return;
	const slides = Array.from(root.querySelectorAll('[data-ht-slide]'));
	const dots   = Array.from(root.querySelectorAll('[data-ht-dot]'));
	const prev   = root.querySelector('[data-ht-prev]');
	const next   = root.querySelector('[data-ht-next]');
	if (!slides.length) return;

	let idx = 0, timer = null, paused = false;
	const DELAY = 5500;
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function show(i) {
		idx = (i + slides.length) % slides.length;
		slides.forEach((s, k) => { if (k === idx) s.removeAttribute('hidden'); else s.setAttribute('hidden', ''); });
		dots.forEach((d, k) => { d.classList.toggle('is-active', k === idx); d.setAttribute('aria-selected', k === idx ? 'true' : 'false'); });
	}
	function start() { if (reduced || paused) return; stop(); timer = setInterval(() => show(idx + 1), DELAY); }
	function stop()  { if (timer) { clearInterval(timer); timer = null; } }

	prev && prev.addEventListener('click', () => { show(idx - 1); start(); });
	next && next.addEventListener('click', () => { show(idx + 1); start(); });
	dots.forEach(d => d.addEventListener('click', () => { show(parseInt(d.dataset.htDot, 10) || 0); start(); }));

	root.addEventListener('mouseenter', () => { paused = true; stop(); });
	root.addEventListener('mouseleave', () => { paused = false; start(); });
	root.addEventListener('focusin',    () => { paused = true; stop(); });
	root.addEventListener('focusout',   () => { paused = false; start(); });

	document.addEventListener('visibilitychange', () => { document.hidden ? stop() : start(); });

	// Swipe
	let x0 = null;
	root.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
	root.addEventListener('touchend',   e => {
		if (x0 == null) return;
		const dx = e.changedTouches[0].clientX - x0;
		if (Math.abs(dx) > 40) show(idx + (dx < 0 ? 1 : -1));
		x0 = null; start();
	});

	// Keyboard
	root.addEventListener('keydown', e => {
		if (e.key === 'ArrowLeft')  { e.preventDefault(); show(idx - 1); start(); }
		if (e.key === 'ArrowRight') { e.preventDefault(); show(idx + 1); start(); }
	});

	show(0); start();
})();

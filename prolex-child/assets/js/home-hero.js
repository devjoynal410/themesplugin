/* EPBD Home Hero — AJAX search, keyboard nav, debounced (180ms) */
(function () {
	'use strict';
	if (typeof window === 'undefined' || !window.EPBD_HH) return;

	const root = document.querySelector('[data-hh-search]');
	if (!root) return;

	const input = root.querySelector('[data-hh-q]');
	const box   = root.querySelector('[data-hh-suggest]');
	let timer = null, ctl = null, items = [], idx = -1;

	const debounce = (fn, ms) => (...a) => { clearTimeout(timer); timer = setTimeout(() => fn(...a), ms); };

	function render(list) {
		idx = -1;
		if (!list || !list.length) { box.hidden = true; box.innerHTML = ''; items = []; return; }
		box.innerHTML = list.slice(0, 8).map(p => {
			const img = p.thumb ? `<img class="epbd-hh__sug-thumb" src="${p.thumb}" alt="" loading="lazy">` : `<span class="epbd-hh__sug-thumb"></span>`;
			const price = p.price ? `<span class="epbd-hh__sug-meta">${p.price}</span>` : '';
			return `<a class="epbd-hh__sug-item" href="${p.url}">${img}<span class="epbd-hh__sug-body"><span class="epbd-hh__sug-title">${p.title}</span>${price}</span></a>`;
		}).join('');
		box.hidden = false;
		items = Array.from(box.querySelectorAll('.epbd-hh__sug-item'));
	}

	async function search(q) {
		if (!q || q.length < 2) { render([]); return; }
		if (ctl) ctl.abort();
		ctl = new AbortController();
		try {
			const url = `${EPBD_HH.ajax}?action=${EPBD_HH.action}&nonce=${EPBD_HH.nonce}&q=${encodeURIComponent(q)}`;
			const r = await fetch(url, { signal: ctl.signal, credentials: 'same-origin' });
			const j = await r.json();
			render(Array.isArray(j?.data?.items) ? j.data.items : (Array.isArray(j?.items) ? j.items : []));
		} catch (e) { if (e.name !== 'AbortError') console.warn('hh search', e); }
	}

	input.addEventListener('input', debounce(e => search(e.target.value.trim()), 180));
	input.addEventListener('focus', () => { if (input.value.trim().length >= 2) search(input.value.trim()); });

	input.addEventListener('keydown', e => {
		if (!items.length) return;
		if (e.key === 'ArrowDown') { e.preventDefault(); idx = (idx + 1) % items.length; highlight(); }
		else if (e.key === 'ArrowUp') { e.preventDefault(); idx = (idx - 1 + items.length) % items.length; highlight(); }
		else if (e.key === 'Enter' && idx >= 0) { e.preventDefault(); items[idx].click(); }
		else if (e.key === 'Escape') { box.hidden = true; input.blur(); }
	});

	function highlight() {
		items.forEach((el, i) => el.classList.toggle('is-active', i === idx));
		if (idx >= 0) items[idx].scrollIntoView({ block: 'nearest' });
	}

	document.addEventListener('click', e => {
		if (!root.contains(e.target)) box.hidden = true;
	});

	root.addEventListener('submit', e => {
		const q = input.value.trim();
		if (!q) { e.preventDefault(); return; }
		// let form submit fall through to /?s=q via shop link
		e.preventDefault();
		window.location.href = '/shop/?s=' + encodeURIComponent(q);
	});
})();

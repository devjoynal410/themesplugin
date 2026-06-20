/* EPBD AI Bot — Live presence + Offline message form (v1.7.53)
 * ─────────────────────────────────────────────────────────────
 * 1. Polls /wp-json/epbd/v1/presence every 60s, updating any
 *    element marked .epbd-presence-status OR [data-epbd-presence]
 *    + sets body[data-epbd-presence-state]=ONLINE|BUSY|...
 * 2. When state !== ONLINE, mounts a "leave a message" form into
 *    #tp-aibot-panel so users still have a way to reach us
 *    instead of seeing a dead/idle bot.
 */
(function () {
  if (!window.EPBD_AIBOT_OFFLINE) return;
  var CFG = window.EPBD_AIBOT_OFFLINE;
  var I18N = CFG.i18n || {};
  var current = (CFG.initial && CFG.initial.state) || 'ONLINE';
  var currentLabel = (CFG.initial && CFG.initial.label) || '';
  applyState(current, currentLabel);

  // ── presence poller ────────────────────────────────────────
  function poll() {
    fetch(CFG.rest_presence, { credentials: 'omit', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j || !j.state) return;
        if (j.state !== current || j.label !== currentLabel) {
          current = j.state; currentLabel = j.label || '';
          applyState(current, currentLabel);
        }
      })
      .catch(function () {});
  }
  setInterval(poll, Math.max(15000, CFG.poll_ms || 60000));
  // first refresh after 5s so the user sees live data quickly
  setTimeout(poll, 5000);

  function applyState(state, label) {
    document.body.setAttribute('data-epbd-presence-state', state);
    var nodes = document.querySelectorAll('.epbd-presence-status, [data-epbd-presence]');
    for (var i = 0; i < nodes.length; i++) {
      if (label) nodes[i].textContent = label;
      nodes[i].setAttribute('data-state', state);
    }
    syncOfflineForm(state);
  }

  // ── offline form injection ─────────────────────────────────
  function panel() { return document.getElementById('tp-aibot-panel'); }

  function syncOfflineForm(state) {
    var p = panel();
    if (!p) { setTimeout(function () { syncOfflineForm(state); }, 800); return; }
    var existing = p.querySelector('.epbd-offline-form');
    var shouldShow = (state !== 'ONLINE');
    if (shouldShow && !existing) mount(p);
    if (!shouldShow && existing) existing.remove();
  }

  function mount(p) {
    var anchor = p.querySelector('.tp-aibot-input') || p.querySelector('.tp-aibot-messages') || p;
    var wrap = document.createElement('form');
    wrap.className = 'epbd-offline-form';
    wrap.setAttribute('novalidate', 'novalidate');
    wrap.innerHTML =
      '<div class="epbd-of__head">' +
        '<div class="epbd-of__title">' + esc(I18N.heading) + '</div>' +
        '<div class="epbd-of__sub">' + esc(I18N.sub) + '</div>' +
      '</div>' +
      '<input type="text" name="name" required maxlength="80" placeholder="' + esc(I18N.name) + '" class="epbd-of__inp">' +
      '<input type="text" name="contact" required maxlength="120" placeholder="' + esc(I18N.contact) + '" class="epbd-of__inp">' +
      '<textarea name="message" required maxlength="2000" rows="3" placeholder="' + esc(I18N.message) + '" class="epbd-of__inp"></textarea>' +
      '<input type="text" name="hp" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">' +
      '<button type="submit" class="epbd-of__btn">' + esc(I18N.send) + '</button>' +
      '<div class="epbd-of__msg" role="status" aria-live="polite"></div>';
    anchor.parentNode.insertBefore(wrap, anchor);
    var mountedAt = Date.now();
    wrap.addEventListener('submit', function (e) {
      e.preventDefault();
      submit(wrap, mountedAt);
    });
  }

  function submit(form, mountedAt) {
    var btn = form.querySelector('.epbd-of__btn');
    var msg = form.querySelector('.epbd-of__msg');
    var name = (form.querySelector('[name=name]') || {}).value || '';
    var contact = (form.querySelector('[name=contact]') || {}).value || '';
    var message = (form.querySelector('[name=message]') || {}).value || '';
    var hp = (form.querySelector('[name=hp]') || {}).value || '';
    if (!name.trim() || !contact.trim() || message.trim().length < 4) {
      msg.textContent = I18N.err_validate; msg.style.color = '#dc2626'; return;
    }
    btn.disabled = true;
    var orig = btn.textContent;
    btn.textContent = I18N.sending;
    var body = new FormData();
    body.append('name', name); body.append('contact', contact);
    body.append('message', message); body.append('hp', hp);
    body.append('dwell', String(Date.now() - mountedAt));
    fetch(CFG.rest_submit, { method: 'POST', body: body, credentials: 'omit' })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (j) {
        if (j && j.ok) {
          form.innerHTML = '<div class="epbd-of__ok">' + esc(I18N.ok) + '</div>';
        } else {
          btn.disabled = false; btn.textContent = orig;
          msg.textContent = I18N.err_generic; msg.style.color = '#dc2626';
        }
      })
      .catch(function () {
        btn.disabled = false; btn.textContent = orig;
        msg.textContent = I18N.err_generic; msg.style.color = '#dc2626';
      });
  }

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  }); }

  // ── inline styles (self-contained; survives parent overrides) ──
  var css =
    '.epbd-offline-form{display:flex;flex-direction:column;gap:8px;padding:12px;margin:10px;border-radius:14px;' +
    'background:linear-gradient(180deg,#0f172a 0%,#1e293b 100%);color:#f8fafc;font:14px/1.5 system-ui,-apple-system,sans-serif;' +
    'box-shadow:0 8px 24px rgba(15,23,42,.18);position:relative;}' +
    '.epbd-offline-form .epbd-of__title{font-weight:700;font-size:15px;color:#fff;}' +
    '.epbd-offline-form .epbd-of__sub{font-size:12px;opacity:.78;margin-bottom:4px;}' +
    '.epbd-offline-form .epbd-of__inp{width:100%;padding:9px 11px;border-radius:9px;border:1px solid #334155;' +
    'background:#0b1220;color:#f8fafc;font:inherit;box-sizing:border-box;}' +
    '.epbd-offline-form .epbd-of__inp:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.28);}' +
    '.epbd-offline-form textarea.epbd-of__inp{resize:vertical;min-height:64px;}' +
    '.epbd-offline-form .epbd-of__btn{padding:10px 14px;border:0;border-radius:10px;font-weight:700;cursor:pointer;' +
    'background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;}' +
    '.epbd-offline-form .epbd-of__btn:disabled{opacity:.6;cursor:wait;}' +
    '.epbd-offline-form .epbd-of__msg{font-size:12px;min-height:1em;}' +
    '.epbd-offline-form .epbd-of__ok{padding:14px;text-align:center;color:#34d399;font-weight:600;}';
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
})();

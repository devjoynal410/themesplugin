/*! EPBD Checkout UX — v1.6.60
 *  Hardens tp-checkout form: double-submit guard, loading state,
 *  Send Money helper, TXN/phone validation, success banner on /account/.
 */
(function () {
  'use strict';
  var CFG  = window.EPBD_CHECKOUT_UX || {};
  var I18N = CFG.i18n || {};
  var CART_KEY  = 'epbd_cart';
  var FLAG_KEY  = 'epbd_just_ordered';
  var DUP_KEY   = 'epbd_last_trx';
  var DUP_WIN   = 5 * 60 * 1000; // 5 minutes

  function $(s, r) { return (r || document).querySelector(s); }
  function $all(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function on(el, ev, fn) { if (el) el.addEventListener(ev, fn); }
  function txt(s) { return String(s == null ? '' : s); }

  function isValidPhoneBD(v) {
    return /^01[3-9]\d{8}$/.test(txt(v).replace(/\s+/g, ''));
  }
  function isValidTrx(v) {
    v = txt(v).trim();
    return /^[A-Za-z0-9]{6,14}$/.test(v); // bKash 10, Nagad 8-10, allow a bit of slack
  }

  /* -------- Send Money helper panel (under payment radios) -------- */
  function injectSendMoneyPanel() {
    var pmBlock = $('input[name="method"]');
    if (!pmBlock) return;
    var host = pmBlock.closest('section, fieldset, div');
    if (!host || host.querySelector('.epbd-sm-panel')) return;

    var num = CFG.bkash || '+880 1919-052411';
    var wa  = CFG.whatsapp || num;
    var waDigits = wa.replace(/[^0-9]/g, '');

    var html =
      '<div class="epbd-sm-panel" role="note">' +
        '<div class="epbd-sm-panel__num">' +
          '<span class="epbd-sm-panel__label">Send Money করুন এই নাম্বারে:</span>' +
          '<button type="button" class="epbd-sm-panel__copy" data-copy="' + num.replace(/[^0-9+]/g,'') + '">' +
            '<strong>' + num + '</strong>' +
            '<span class="epbd-sm-panel__copybtn" aria-hidden="true">📋 কপি</span>' +
          '</button>' +
        '</div>' +
        '<h4 class="epbd-sm-panel__title">' + (I18N.sm_title || '📲 পেমেন্ট পাঠানোর নিয়ম') + '</h4>' +
        '<ol class="epbd-sm-panel__steps">' +
          '<li>' + (I18N.sm_step1 || '') + '</li>' +
          '<li>' + (I18N.sm_step2 || '') + '</li>' +
          '<li>' + (I18N.sm_step3 || '') + '</li>' +
          '<li>' + (I18N.sm_step4 || '') +
            '<a href="https://wa.me/' + waDigits + '" target="_blank" rel="noopener">' + wa + '</a></li>' +
        '</ol>' +
      '</div>';

    var wrap = document.createElement('div');
    wrap.innerHTML = html;
    // Place right after radios block
    var radios = host.querySelectorAll('input[name="method"]');
    var lastRadio = radios[radios.length - 1];
    var anchor = lastRadio ? lastRadio.closest('label, .pp-pm, .ppco-pm, div') : null;
    if (anchor && anchor.parentNode) {
      anchor.parentNode.insertBefore(wrap.firstChild, anchor.nextSibling);
    } else {
      host.appendChild(wrap.firstChild);
    }

    on(document, 'click', function (e) {
      var t = e.target.closest('.epbd-sm-panel__copy');
      if (!t) return;
      e.preventDefault();
      var v = t.getAttribute('data-copy') || '';
      try {
        navigator.clipboard.writeText(v).then(function () {
          t.classList.add('is-copied');
          var b = t.querySelector('.epbd-sm-panel__copybtn');
          if (b) b.textContent = '✓ কপি হয়েছে';
          setTimeout(function () {
            t.classList.remove('is-copied');
            if (b) b.textContent = '📋 কপি';
          }, 1800);
        });
      } catch (_) {}
    });
  }

  /* -------- Inline error helpers -------- */
  function setErr(field, msg) {
    if (!field) return;
    field.setAttribute('aria-invalid', 'true');
    var par = field.closest('label, .field, div') || field.parentNode;
    var prev = par && par.querySelector('.epbd-ux-err');
    if (prev) prev.remove();
    if (msg) {
      var s = document.createElement('span');
      s.className = 'epbd-ux-err';
      s.textContent = msg;
      par.appendChild(s);
    }
  }
  function clearErr(field) { setErr(field, ''); if (field) field.removeAttribute('aria-invalid'); }

  /* -------- Submit guard + loading + cart clear -------- */
  function bindForm(form) {
    if (!form || form.__epbdUx) return;
    form.__epbdUx = true;

    var btn = form.querySelector('#pp-checkout-submit, button[type="submit"]');
    var trxEl = form.querySelector('#ppco-txn, input[name="txn"]');
    var phoneEl = form.querySelector('#ppco-phone, input[name="phone"]');

    if (trxEl)   on(trxEl, 'input', function () { clearErr(trxEl); });
    if (phoneEl) on(phoneEl, 'input', function () { clearErr(phoneEl); });

    on(form, 'submit', function (e) {
      // Validate
      var ok = true;
      if (phoneEl && !isValidPhoneBD(phoneEl.value)) {
        setErr(phoneEl, I18N.invalid_phone || 'সঠিক নম্বর দিন।'); ok = false;
      }
      if (trxEl && !isValidTrx(trxEl.value)) {
        setErr(trxEl, I18N.invalid_trx || 'সঠিক TrxID দিন।'); ok = false;
      }
      // Duplicate guard (5 min, same TXN)
      var trxVal = trxEl ? txt(trxEl.value).trim() : '';
      if (ok && trxVal) {
        try {
          var raw = sessionStorage.getItem(DUP_KEY);
          if (raw) {
            var prev = JSON.parse(raw);
            if (prev && prev.trx === trxVal && (Date.now() - prev.ts) < DUP_WIN) {
              setErr(trxEl, I18N.dup_block || 'ডুপ্লিকেট ব্লক।'); ok = false;
            }
          }
        } catch (_) {}
      }

      if (!ok) {
        e.preventDefault();
        // bring first error into view
        var firstErr = form.querySelector('[aria-invalid="true"]');
        if (firstErr) {
          firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
          try { firstErr.focus({ preventScroll: true }); } catch(_){}
        }
        return;
      }

      // Loading state + double-click guard
      if (btn) {
        if (btn.disabled) { e.preventDefault(); return; }
        btn.disabled = true;
        btn.dataset.epbdLabel = btn.textContent;
        btn.classList.add('is-loading');
        btn.innerHTML = '<span class="epbd-spinner" aria-hidden="true"></span> ' +
          (I18N.submitting || 'সাবমিট হচ্ছে…');
      }

      // Clear floating cart now — order is going server-side
      try { localStorage.removeItem(CART_KEY); } catch (_) {}
      try {
        sessionStorage.setItem(FLAG_KEY, JSON.stringify({ trx: trxVal, ts: Date.now() }));
        if (trxVal) {
          sessionStorage.setItem(DUP_KEY, JSON.stringify({ trx: trxVal, ts: Date.now() }));
        }
      } catch (_) {}

      // Hide floating cart UI immediately for visual confirmation
      $all('.epbdg__cart-badge').forEach(function (b) { b.textContent = '0'; b.style.display = 'none'; });
    });
  }

  /* -------- Success banner on /account/ landing -------- */
  function showSuccessBanner() {
    var raw = null;
    try { raw = sessionStorage.getItem(FLAG_KEY); } catch (_) {}
    if (!raw) return;
    try { sessionStorage.removeItem(FLAG_KEY); } catch (_) {}
    var info; try { info = JSON.parse(raw); } catch(_) { info = null; }
    if (!info || (Date.now() - info.ts) > 5 * 60 * 1000) return;

    // Also make sure cart is empty + badge is 0
    try { localStorage.removeItem(CART_KEY); } catch (_) {}
    $all('.epbdg__cart-badge').forEach(function (b) { b.textContent = '0'; b.style.display = 'none'; });

    var banner = document.createElement('div');
    banner.className = 'epbd-order-banner';
    banner.setAttribute('role', 'status');
    banner.innerHTML =
      '<div class="epbd-order-banner__icon">✅</div>' +
      '<div class="epbd-order-banner__body">' +
        '<h3 class="epbd-order-banner__title">' + (I18N.banner_title || 'অর্ডার গৃহীত হয়েছে') + '</h3>' +
        '<p class="epbd-order-banner__text">' + (I18N.banner_body || '') +
          (info.trx ? '<br><small>TrxID: <code>' + info.trx + '</code></small>' : '') +
        '</p>' +
      '</div>' +
      '<button type="button" class="epbd-order-banner__close" aria-label="বন্ধ">×</button>';

    // Insert near top of <main>
    var host = document.querySelector('main') || document.body;
    host.insertBefore(banner, host.firstChild);
    on(banner.querySelector('.epbd-order-banner__close'), 'click', function () { banner.remove(); });
  }

  function init() {
    if (CFG.is_checkout) {
      var form = document.getElementById('pp-checkout-form');
      if (form) {
        bindForm(form);
        injectSendMoneyPanel();
      } else {
        // tp-checkout may render late — retry briefly
        var n = 0, iv = setInterval(function () {
          form = document.getElementById('pp-checkout-form');
          if (form) { clearInterval(iv); bindForm(form); injectSendMoneyPanel(); }
          else if (++n > 20) clearInterval(iv);
        }, 250);
      }
    }
    if (CFG.is_account) {
      showSuccessBanner();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

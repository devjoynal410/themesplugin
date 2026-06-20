/**
 * EPBD ptco Cart Sync (child v1.6.141+)
 *
 * Goal: the `.ptco-summary` block on /checkout/ must ALWAYS reflect the
 * current cart — even when the pt-cart-checkout plugin's server-rendered
 * summary is stale, when WooCommerce fires `updated_checkout`, or when a
 * cart change happens in another tab. We pull authoritative data from the
 * WooCommerce Store API and rebuild `.ptco-sum-body` + the totals row.
 */
(function () {
  'use strict';

  var ENDPOINT = '/wp-json/wc/store/v1/cart';
  var inflight = null;

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function fmtMoney(minor, unit, symbol) {
    var u = Math.max(0, parseInt(unit, 10) || 2);
    var n = (parseInt(minor, 10) || 0) / Math.pow(10, u);
    return n.toLocaleString('en-IN', { minimumFractionDigits: u, maximumFractionDigits: u }) +
      (symbol ? (symbol.indexOf('৳') > -1 ? symbol : (' ' + symbol)) : '৳');
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  function itemHTML(it, t) {
    var img = (it.images && it.images[0] && it.images[0].thumbnail) ? it.images[0].thumbnail : '';
    var line = it.totals && it.totals.line_total != null
      ? fmtMoney(it.totals.line_total, t.currency_minor_unit, t.currency_symbol)
      : '';
    return ''
      + '<div class="ptco-item" data-key="' + esc(it.key) + '">'
      +   (img ? '<img src="' + esc(img) + '" class="ptco-item-img" alt="' + esc(it.name) + '" loading="lazy">' : '<div class="ptco-item-img" style="background:rgba(255,255,255,.05)"></div>')
      +   '<div class="ptco-item-info">'
      +     '<div class="ptco-item-name">' + esc(it.name) + '</div>'
      +     '<div class="ptco-item-qty">Qty: ' + (parseInt(it.quantity, 10) || 1) + '</div>'
      +   '</div>'
      +   '<div class="ptco-item-price"><span class="woocommerce-Price-amount amount"><bdi>' + line + '</bdi></span></div>'
      + '</div>';
  }

  function render(cart) {
    var summary = $('.ptco-summary');
    if (!summary) return;
    var body = $('.ptco-sum-body', summary);
    var totals = cart.totals || {};
    var items = Array.isArray(cart.items) ? cart.items : [];

    if (body) {
      if (!items.length) {
        body.innerHTML = '<div class="ptco-item" style="justify-content:center;color:var(--txm,#888)">কার্ট খালি — <a href="/shop/" style="color:var(--gold,#c9a84c);margin-inline-start:6px">শপিং চালিয়ে যান</a></div>';
      } else {
        body.innerHTML = items.map(function (it) { return itemHTML(it, totals); }).join('');
      }
    }

    // Item count label
    var count = $('.ptco-sum-count', summary);
    if (count) {
      var qty = items.reduce(function (s, it) { return s + (parseInt(it.quantity, 10) || 0); }, 0);
      count.textContent = qty + ' item' + (qty === 1 ? '' : 's') + ' in your cart';
    }

    // Totals rows: update by data-label match if present, otherwise replace span amounts.
    if (totals && totals.total_price != null) {
      var total = fmtMoney(totals.total_price, totals.currency_minor_unit, totals.currency_symbol);
      $all('.ptco-total-row, .ptco-summary [data-ptco-total]').forEach(function (el) {
        var amt = el.querySelector('.amount bdi, bdi, .amount');
        if (amt) amt.innerHTML = total;
      });
      // Generic fallback: any element with class ptco-grand-total
      $all('.ptco-grand-total').forEach(function (el) { el.innerHTML = total; });
    }

    // Header / floating cart count badges
    var totalQty = items.reduce(function (s, it) { return s + (parseInt(it.quantity, 10) || 0); }, 0);
    $all('.cart-count, .header-cart-count, .floating-cart-count, .prolex-cart-count, [data-cart-count]').forEach(function (el) {
      el.textContent = totalQty;
      el.setAttribute('data-count', String(totalQty));
    });
  }

  function sync() {
    if (inflight) return inflight;
    inflight = fetch(ENDPOINT, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (cart) { if (cart) render(cart); })
      .catch(function () { /* swallow */ })
      .then(function () { inflight = null; });
    return inflight;
  }

  function init() {
    if (!$('.ptco-summary')) return;
    sync();

    // Re-sync on Woo events (jQuery only if present).
    if (window.jQuery) {
      var $b = window.jQuery(document.body);
      $b.on('updated_checkout updated_cart_totals updated_wc_div added_to_cart removed_from_cart wc_fragments_refreshed wc_fragments_loaded', function () { sync(); });
    }

    // Cross-tab updates
    window.addEventListener('storage', function (e) {
      if (e && e.key && /wc_cart|cart_hash|epbd_cart/i.test(e.key)) sync();
    });

    // When user returns to the tab
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) sync();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

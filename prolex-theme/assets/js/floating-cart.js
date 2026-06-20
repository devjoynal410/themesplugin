/* Themes Plugin Pixel Perfect — Floating Cart Drawer (v3.4.76)
 * Reads/writes localStorage 'pp_cart_v1' so it stays in sync with main cart.
 * Open via: click [data-fc-open], click [href*="/cart/"], or window event 'prolex:fc:open'.
 */
(function () {
    var CFG = (window.PROLEX_FC || {});
    var AUTO_COUPON_KEY = 'pp_cart_coupon_auto_v1';
    var qsa = function (sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); };
    var wasUnlocked = null; // tri-state: null|false|true
    var autoCouponTried = false; // try unconditional auto-apply once per page load
    var KEY = 'pp_cart_v1';
    var COUPON_KEY = 'pp_cart_coupon_v1';
    var COUPONS = { 'WELCOME10': { pct: 10 }, 'EPBD5': { pct: 5 }, 'SAVE100': { flat: 100 } };

    function read() { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
    function write(items) { localStorage.setItem(KEY, JSON.stringify(items)); document.dispatchEvent(new CustomEvent('ppcart:update')); }
    function readCoupon() { try { return JSON.parse(localStorage.getItem(COUPON_KEY) || 'null'); } catch (e) { return null; } }
    function writeCoupon(c) { if (c) localStorage.setItem(COUPON_KEY, JSON.stringify(c)); else localStorage.removeItem(COUPON_KEY); }
    function count(items) { return items.reduce(function (s, i) { return s + (i.qty || 1); }, 0); }
    function subtotal(items) { return items.reduce(function (s, i) { return s + (i.price || 0) * (i.qty || 1); }, 0); }
    function toBn(s) { var bn='০১২৩৪৫৬৭৮৯'; return String(s).replace(/[0-9]/g, function(d){ return bn.charAt(+d); }); }
    function fmt(n) { return toBn(Number(n || 0).toLocaleString('en-IN')); }
    function escHtml(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]; }); }

    var root = document.querySelector('[data-fc-root]');
    if (!root) return;
    var $ = function (sel) { return root.querySelector(sel); };
    var els = {
        body:    $('[data-fc-body]'),
        items:   $('[data-fc-items]'),
        empty:   $('[data-fc-empty]'),
        foot:    $('[data-fc-foot]'),
        countTxt:$('[data-fc-count-text]'),
        shipWrap:$('[data-fc-ship]'),
        shipMsg: $('[data-fc-ship-msg]'),
        shipFill:$('[data-fc-ship-fill]'),
        sub:     $('[data-fc-subtotal]'),
        disc:    $('[data-fc-discount]'),
        discRow: $('[data-fc-discount-row]'),
        ship:    $('[data-fc-shipping]'),
        total:   $('[data-fc-total]'),
        recosWrap: $('[data-fc-recos]'),
        recosList: $('[data-fc-recos-list]'),
        couponInput:  $('[data-fc-coupon-input]'),
        couponApply:  $('[data-fc-coupon-apply]'),
        couponMsg:    $('[data-fc-coupon-msg]'),
        couponToggle: $('[data-fc-coupon-toggle]'),
        couponRow:    root.querySelector('.prolex-fc-coupon__row'),
    };

    /* ---------- Open / Close ---------- */
    function open() {
        root.classList.add('is-open');
        root.setAttribute('aria-hidden', 'false');
        document.documentElement.classList.add('prolex-fc-lock');
        render();
        loadRecos();
        setTimeout(function () { var btn = root.querySelector('.prolex-fc-drawer__x'); if (btn) btn.focus(); }, 50);
    }
    function close() {
        root.classList.remove('is-open');
        root.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('prolex-fc-lock');
    }
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-fc-open]'))  { e.preventDefault(); open(); return; }
        if (e.target.closest('[data-fc-close]')) { e.preventDefault(); close(); return; }
        // Intercept header cart link → open drawer instead of navigate.
        var cartLink = e.target.closest('a.pp-cartbtn, a[href$="/cart/"]');
        if (cartLink && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
            // Allow if user is already on /cart/ — let them stay; otherwise open drawer
            if (!/\/cart\/?$/.test(window.location.pathname)) {
                e.preventDefault(); open();
            }
        }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('is-open')) close(); });
    window.addEventListener('prolex:fc:open', open);

    /* ---------- Auto-open on add-to-cart (after 350ms so click feedback is visible) ---------- */
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-add-cart]')) {
            setTimeout(open, 380);
        }
    }, true);

    /* ---------- Coupon ---------- */
    if (els.couponToggle) {
        els.couponToggle.addEventListener('click', function () {
            var expanded = els.couponToggle.getAttribute('aria-expanded') === 'true';
            els.couponToggle.setAttribute('aria-expanded', !expanded);
            if (els.couponRow) els.couponRow.hidden = expanded;
            if (!expanded && els.couponInput) setTimeout(function () { els.couponInput.focus(); }, 60);
        });
    }
    if (els.couponApply) {
        els.couponApply.addEventListener('click', function () {
            var code = (els.couponInput.value || '').trim().toUpperCase();
            if (!code) return;
            if (COUPONS[code]) {
                writeCoupon(Object.assign({ code: code }, COUPONS[code]));
                showCouponMsg('✓ কুপন অ্যাপ্লাই হয়েছে: ' + code, true);
            } else {
                writeCoupon(null);
                showCouponMsg('⚠ অবৈধ কুপন কোড', false);
            }
            render();
        });
        els.couponInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); els.couponApply.click(); } });
    }
    function showCouponMsg(msg, ok) {
        if (!els.couponMsg) return;
        els.couponMsg.hidden = false;
        els.couponMsg.textContent = msg;
        els.couponMsg.className = 'prolex-fc-coupon__msg' + (ok ? ' is-ok' : ' is-err');
    }
    function applyCoupon(sub) {
        var c = readCoupon();
        if (!c) return 0;
        if (c.pct)  return Math.round(sub * (c.pct / 100));
        if (c.flat) return Math.min(sub, c.flat);
        return 0;
    }

    /* ---------- Render ---------- */
    function render() {
        var items = read();
        var n = count(items);
        if (els.countTxt) els.countTxt.textContent = '(' + n + ')';

        if (!items.length) {
            if (els.empty) els.empty.hidden = false;
            if (els.items) els.items.innerHTML = '';
            if (els.foot)  els.foot.hidden = true;
            if (els.shipWrap) els.shipWrap.hidden = false;
            renderShipping(0);
            return;
        }
        // Always-on auto-coupon (e.g. WELCOME5). Validator on the server enforces
        // one-time-per-customer (email/user/IP), so a repeat customer silently won't apply.
        if (!autoCouponTried && CFG.shipping && CFG.shipping.autoCoupon && CFG.shipping.autoCouponAlways) {
            autoCouponTried = true;
            if (!readCoupon()) autoApplyCoupon(subtotal(items));
        }
        if (els.empty) els.empty.hidden = true;
        if (els.foot)  els.foot.hidden = false;

        var html = '';
        items.forEach(function (it) {
            var thumb = it.img
                ? '<img src="' + escHtml(it.img) + '" alt="" loading="lazy">'
                : '<span class="prolex-fc-item__ph">' + escHtml(((it.name || 'P')[0] || '').toUpperCase()) + '</span>';
            html += ''
                + '<li class="prolex-fc-item" data-id="' + escHtml(it.id) + '">'
                +   '<a class="prolex-fc-item__thumb" href="' + escHtml(it.url || '#') + '">' + thumb + '</a>'
                +   '<div class="prolex-fc-item__body">'
                +     '<a class="prolex-fc-item__name" href="' + escHtml(it.url || '#') + '">' + escHtml(it.name) + '</a>'
                +     '<div class="prolex-fc-item__price">' + escHtml(it.priceLabel || ('৳' + fmt(it.price))) + '</div>'
                +     '<div class="prolex-fc-item__qty">'
                +       '<button type="button" data-fc-dec aria-label="−">−</button>'
                +       '<span data-fc-qty>' + (it.qty || 1) + '</span>'
                +       '<button type="button" data-fc-inc aria-label="+">+</button>'
                +     '</div>'
                +   '</div>'
                +   '<button type="button" class="prolex-fc-item__rm" data-fc-rm aria-label="' + escHtml(CFG.text && CFG.text.remove || 'Remove') + '">×</button>'
                + '</li>';
        });
        if (els.items) els.items.innerHTML = html;

        var sub      = subtotal(items);
        var tier     = (window.PPCart && window.PPCart.tierDiscount) ? window.PPCart.tierDiscount(sub) : { pct:0, amount:0 };
        var couponD  = applyCoupon(sub);
        var disc     = Math.max(tier.amount || 0, couponD || 0);
        if (els.sub)   els.sub.textContent   = fmt(sub);
        if (els.disc)  els.disc.textContent  = fmt(disc);
        if (els.discRow) els.discRow.hidden  = disc <= 0;
        if (els.total) els.total.textContent = fmt(Math.max(0, sub - disc));
        renderShipping(sub - disc);
        renderTierHint(sub, tier);
    }
    function renderTierHint(sub, tier){
        var box = root.querySelector('[data-fc-tier]');
        if (!box) return;
        if (tier && tier.pct > 0){
            box.hidden = false;
            box.className = 'prolex-fc-tier is-active';
            box.textContent = '🎉 অটো ডিসকাউন্ট ' + tier.pct + '% অ্যাপ্লাই হয়েছে';
            return;
        }
        var hint = (window.PPCart && window.PPCart.nextTierHint) ? window.PPCart.nextTierHint(sub) : '';
        if (hint){ box.hidden = false; box.className = 'prolex-fc-tier'; box.textContent = hint; }
        else { box.hidden = true; }
    }

    /* ---------- Bonus / Shipping progress ---------- */
    function showUnlockToast(text) {
        if (!CFG.shipping || !CFG.shipping.toastEnabled) return;
        if (document.querySelector('.prolex-fc-toast')) return;
        var t = document.createElement('div');
        t.className = 'prolex-fc-toast';
        t.setAttribute('role','status');
        t.textContent = text || CFG.shipping.toastText || '🎉 বোনাস আনলক!';
        document.body.appendChild(t);
        requestAnimationFrame(function(){ t.classList.add('is-in'); });
        setTimeout(function(){ t.classList.remove('is-in'); setTimeout(function(){ t.remove(); }, 400); }, 4200);
    }
    function autoApplyCoupon(sub) {
        var code = (CFG.shipping && CFG.shipping.autoCoupon) || '';
        if (!code || !CFG.ajaxUrl) return;
        if (readCoupon()) return; // don't override manual coupon
        var fd = new FormData();
        fd.append('action','prolex_validate_coupon');
        fd.append('code', code);
        fd.append('subtotal', String(sub));
        fetch(CFG.ajaxUrl, { method:'POST', body: fd, credentials:'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(j){
                if (!j || !j.ok) return;
                var c = { code: code, pct: j.pct || 0, flat: j.pct ? 0 : (j.amount || 0), auto: true };
                writeCoupon(c);
                try { localStorage.setItem(AUTO_COUPON_KEY, '1'); } catch(e){}
                if (els.couponInput) els.couponInput.value = code;
                if (typeof showCouponMsg === 'function') showCouponMsg(j.msg || ('✓ ' + code + ' অ্যাপ্লাই হয়েছে'), true);
                document.dispatchEvent(new CustomEvent('ppcart:update'));
                render();
            })
            .catch(function(){});
    }
    function removeAutoCoupon() {
        if (!(CFG.shipping && CFG.shipping.autoCouponRm)) return;
        var c = readCoupon();
        if (!c || !c.auto) return;
        writeCoupon(null);
        try { localStorage.removeItem(AUTO_COUPON_KEY); } catch(e){}
        document.dispatchEvent(new CustomEvent('ppcart:update'));
    }
    function renderShipping(sub) {
        if (!CFG.shipping || !CFG.shipping.enabled) return;
        var threshold = Math.max(0, parseInt(CFG.shipping.threshold, 10) || 0);
        var wraps = qsa('[data-fc-ship]');
        var inlines = qsa('[data-fc-inline]');
        if (!wraps.length) return;
        if (!threshold) {
            wraps.forEach(function(w){ w.hidden = true; });
            inlines.forEach(function(i){ i.style.display = 'none'; });
            return;
        }
        inlines.forEach(function(i){ i.style.display = ''; });
        var pct  = Math.max(0, Math.min(100, Math.round((sub / threshold) * 100)));
        var left = Math.max(0, threshold - sub);
        var done = left <= 0;
        wraps.forEach(function(w){
            w.hidden = false;
            var fill = w.querySelector('[data-fc-ship-fill]');
            var msg  = w.querySelector('[data-fc-ship-msg]');
            if (fill) fill.style.width = pct + '%';
            if (msg) {
                if (done) msg.textContent = CFG.shipping.labelDone || '🎉 ফ্রি বোনাস আনলক হয়েছে!';
                else {
                    var tmpl = CFG.shipping.labelPre || 'আর %s প্রয়োজন';
                    // Defensive: if admin wiped the %s placeholder, fall back to default
                    // so customers never see a raw URL / static string instead of the amount.
                    if (tmpl.indexOf('%s') === -1) {
                        tmpl = '🎁 ফ্রি বোনাস আনলক করতে আর %s প্রয়োজন';
                    }
                    msg.textContent = tmpl.replace('%s', '৳' + fmt(left));
                }
            }
            w.classList.toggle('is-done', done);
        });
        if (els.ship) els.ship.textContent = done ? (CFG.text && CFG.text.free || 'ফ্রি') : '৳—';

        // Transition detection
        if (wasUnlocked === null) { wasUnlocked = done; return; }
        if (done && !wasUnlocked) {
            wasUnlocked = true;
            showUnlockToast();
            autoApplyCoupon(sub);
        } else if (!done && wasUnlocked) {
            wasUnlocked = false;
            removeAutoCoupon();
        }
    }

    /* ---------- Item events ---------- */
    if (els.items) {
        els.items.addEventListener('click', function (e) {
            var li = e.target.closest('.prolex-fc-item'); if (!li) return;
            var id = li.dataset.id;
            var items = read();
            var it = items.find(function (x) { return x.id === id; }); if (!it) return;
            if (e.target.closest('[data-fc-inc]')) it.qty = Math.min(99, (it.qty || 1) + 1);
            else if (e.target.closest('[data-fc-dec]')) it.qty = Math.max(1, (it.qty || 1) - 1);
            else if (e.target.closest('[data-fc-rm]')) items = items.filter(function (x) { return x.id !== id; });
            else return;
            write(items); render();
        });
    }

    /* ---------- Recommendations ---------- */
    var recosLoaded = false;
    function loadRecos() {
        if (recosLoaded || !els.recosWrap || !CFG.recos || !CFG.recos.enabled || !CFG.restUrl) return;
        var items = read();
        if (!items.length) return;
        var ids = items.map(function (i) { return (i.id || '').split('-')[0]; }).filter(Boolean).join(',');
        var cat = items[0] && items[0].cat || '';
        var limit = CFG.recos.limit || 4;
        var url = CFG.restUrl + '?ids=' + encodeURIComponent(ids) + '&cat=' + encodeURIComponent(cat) + '&limit=' + limit;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (list) {
                if (!Array.isArray(list) || !list.length) return;
                recosLoaded = true;
                els.recosWrap.hidden = false;
                els.recosList.innerHTML = list.map(function (p) {
                    var thumb = p.img ? '<img src="' + escHtml(p.img) + '" alt="" loading="lazy">' : '<span class="prolex-fc-reco__ph">' + escHtml((p.name || 'P')[0]) + '</span>';
                    return ''
                        + '<li class="prolex-fc-reco">'
                        +   '<a class="prolex-fc-reco__link" href="' + escHtml(p.url) + '">'
                        +     '<span class="prolex-fc-reco__thumb">' + thumb + '</span>'
                        +     '<span class="prolex-fc-reco__name">' + escHtml(p.name) + '</span>'
                        +     '<span class="prolex-fc-reco__price">' + escHtml(p.price_label || ('৳' + fmt(p.price))) + '</span>'
                        +   '</a>'
                        +   '<button type="button" class="prolex-fc-reco__add" data-add-cart'
                        +     ' data-id="' + escHtml(p.id) + '"'
                        +     ' data-name="' + escHtml(p.name) + '"'
                        +     ' data-price="' + escHtml(p.price) + '"'
                        +     ' data-price-label="' + escHtml(p.price_label) + '"'
                        +     ' data-img="' + escHtml(p.img) + '"'
                        +     ' data-cat="' + escHtml(p.cat) + '"'
                        +     ' data-url="' + escHtml(p.url) + '">+ যোগ করুন</button>'
                        + '</li>';
                }).join('');
            })
            .catch(function () { /* silent */ });
    }

    document.addEventListener('ppcart:update', render);
    window.addEventListener('storage', function (e) { if (e.key === KEY) render(); });
    document.addEventListener('DOMContentLoaded', render);
})();
(function(){
    var toggle = document.querySelector('.menu-toggle');
    var nav = document.getElementById('site-nav');
    if(!toggle || !nav) return;
    toggle.addEventListener('click', function(){
        var open = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    // close on link click (mobile)
    nav.addEventListener('click', function(e){
        if(e.target.tagName === 'A' && window.innerWidth <= 860){
            nav.classList.remove('is-open');
            toggle.setAttribute('aria-expanded','false');
        }
    });
})();


(function(){
    var timers = document.querySelectorAll('[data-ps-countdown]');
    if(!timers.length) return;
    timers.forEach(function(timer){
        var hours = parseInt(timer.getAttribute('data-hours') || '24', 10);
        var key = 'prolex_countdown_' + hours;
        var end = parseInt(localStorage.getItem(key) || '0', 10);
        var now = Date.now();
        if(!end || end < now){
            end = now + hours * 60 * 60 * 1000;
            localStorage.setItem(key, String(end));
        }
        var h = timer.querySelector('[data-h]');
        var m = timer.querySelector('[data-m]');
        var s = timer.querySelector('[data-s]');
        function pad(n){ return String(Math.max(0, n)).padStart(2, '0'); }
        function tick(){
            var remaining = Math.max(0, end - Date.now());
            var total = Math.floor(remaining / 1000);
            var hh = Math.floor(total / 3600);
            var mm = Math.floor((total % 3600) / 60);
            var ss = total % 60;
            if(h) h.textContent = pad(hh);
            if(m) m.textContent = pad(mm);
            if(s) s.textContent = pad(ss);
            if(remaining <= 0){
                end = Date.now() + hours * 60 * 60 * 1000;
                localStorage.setItem(key, String(end));
            }
        }
        tick();
        setInterval(tick, 1000);
    });
})();

/* v3.0.3: product filter */
(function(){
  var btns=document.querySelectorAll('.ph-filter__btn');
  if(!btns.length)return;
  btns.forEach(function(b){
    b.addEventListener('click',function(){
      var f=b.getAttribute('data-filter');
      btns.forEach(function(x){x.classList.remove('is-active');x.setAttribute('aria-selected','false');});
      b.classList.add('is-active');b.setAttribute('aria-selected','true');
      document.querySelectorAll('#ph-product-grid .ph-card').forEach(function(c){
        if(f==='all'||c.getAttribute('data-type')===f){c.classList.remove('is-hidden');}
        else{c.classList.add('is-hidden');}
      });
    });
  });
})();

/* v3.0.6: Product carousel prev/next */
(function(){
    function step(el){ return Math.max(240, Math.floor(el.clientWidth * 0.85)); }
    document.querySelectorAll('[data-pc-prev]').forEach(function(btn){
        btn.addEventListener('click', function(){
            var t = document.getElementById(btn.dataset.pcPrev);
            if(t) t.scrollBy({left: -step(t), behavior:'smooth'});
        });
    });
    document.querySelectorAll('[data-pc-next]').forEach(function(btn){
        btn.addEventListener('click', function(){
            var t = document.getElementById(btn.dataset.pcNext);
            if(t) t.scrollBy({left: step(t), behavior:'smooth'});
        });
    });
    /* v3.5.23 — Auto-scroll product carousels.
       - One card width every 3.5s
       - Pause on hover, focus, touch, tab hidden, or prefers-reduced-motion
       - Loops back to start when reaching the end */
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce) {
        document.querySelectorAll('.pp-carousel').forEach(function(track){
            if (track.dataset.pcAuto === 'off') return;
            var paused = false, timer = null;
            var card = track.querySelector('.pp-carousel__card');
            var gap  = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap || '16') || 16;
            function dist(){
                var c = track.querySelector('.pp-carousel__card');
                return c ? (c.getBoundingClientRect().width + gap) : step(track);
            }
            function tick(){
                if (paused || document.hidden) return;
                var max = track.scrollWidth - track.clientWidth - 2;
                if (track.scrollLeft >= max) {
                    track.scrollTo({ left: 0, behavior: 'smooth' });
                } else {
                    track.scrollBy({ left: dist(), behavior: 'smooth' });
                }
            }
            function start(){ stop(); timer = setInterval(tick, 3500); }
            function stop(){ if (timer) { clearInterval(timer); timer = null; } }
            ['mouseenter','focusin','touchstart'].forEach(function(ev){
                track.addEventListener(ev, function(){ paused = true; }, {passive:true});
            });
            ['mouseleave','focusout','touchend','touchcancel'].forEach(function(ev){
                track.addEventListener(ev, function(){ paused = false; }, {passive:true});
            });
            document.addEventListener('visibilitychange', function(){
                if (document.hidden) stop(); else start();
            });
            start();
        });
    }
    /* Mobile menu toggle */
    /* v3.4.16: use the canonical .is-open class toggle (same as the other
       handler at top of file). Setting inline style here conflicted with the
       CSS media-query rule and kept the menu pinned open on mobile. */
    var burger2 = document.querySelector('.pp-burger');
    var nav2 = document.querySelector('.pp-header__nav');
    if (burger2 && nav2 && !burger2.classList.contains('menu-toggle')) {
        burger2.addEventListener('click', function () {
            var open = nav2.classList.toggle('is-open');
            burger2.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
})();

/* ============================================================
   v3.0.7 — Client-side cart (localStorage)
   ============================================================ */
(function(){
    var KEY = 'pp_cart_v1';
    var fmt = function(n){ return Number(n||0).toLocaleString('en-IN'); };

    function read(){
        try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; }
        catch(e){ return []; }
    }
    function write(items){
        localStorage.setItem(KEY, JSON.stringify(items));
        document.dispatchEvent(new CustomEvent('ppcart:update'));
    }
    function count(items){ return items.reduce(function(s,i){return s + (i.qty||1);},0); }
    function subtotal(items){ return items.reduce(function(s,i){return s + (i.price||0) * (i.qty||1);},0); }

    function add(item){
        var items = read();
        var ex = items.find(function(x){ return x.id === item.id; });
        var wasNew = !ex;
        if (ex) { ex.qty = Math.min(99, (ex.qty||1) + 1); }
        else    { items.push(Object.assign({qty:1}, item)); }
        write(items);
        toast(item, wasNew);
    }
    function setQty(id, qty){
        var items = read().map(function(i){ if(i.id===id) i.qty = Math.max(1, Math.min(99, qty)); return i; });
        write(items);
    }
    function remove(id){ write(read().filter(function(i){ return i.id !== id; })); }
    function clearAll(){ write([]); }

    /* Professional Toast — product card + 2 CTAs + progress + a11y */
    var toastBox, liveRegion;
    function ensureToastInfra(){
        if (!toastBox){
            toastBox = document.createElement('div');
            toastBox.className = 'pp-toast-wrap';
            toastBox.setAttribute('role', 'region');
            toastBox.setAttribute('aria-label', 'Cart notifications');
            document.body.appendChild(toastBox);
        }
        if (!liveRegion){
            liveRegion = document.createElement('div');
            liveRegion.className = 'pp-sr-only';
            liveRegion.setAttribute('role', 'status');
            liveRegion.setAttribute('aria-live', 'polite');
            document.body.appendChild(liveRegion);
        }
    }
    function toast(item, wasNew){
        ensureToastInfra();
        // Coalesce: if a toast for same id is already showing, just bump its qty/highlight.
        var existing = toastBox.querySelector('.pp-toast[data-toast-id="' + cssEsc(item.id) + '"]');
        if (existing){
            existing.classList.remove('is-bump'); void existing.offsetWidth; existing.classList.add('is-bump');
            var q = existing.querySelector('[data-toast-qty]');
            if (q){ var n = (parseInt(q.textContent,10)||1) + 1; q.textContent = '×' + n; }
            announce(item.name + ' কার্টে আবার যোগ হয়েছে');
            return;
        }
        var t  = document.createElement('div');
        t.className = 'pp-toast pp-toast--card';
        t.setAttribute('data-toast-id', item.id);
        var img = item.img
            ? '<div class="pp-toast__thumb"><img src="' + escAttr(item.img) + '" alt="" loading="lazy" decoding="async"></div>'
            : '<div class="pp-toast__thumb pp-toast__thumb--ph">✓</div>';
        var price = item.priceLabel || ('৳' + fmt(item.price||0));
        t.innerHTML =
            '<div class="pp-toast__check" aria-hidden="true">' +
                '<svg viewBox="0 0 24 24" width="18" height="18"><path d="M5 12l4.5 4.5L19 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
            '</div>' +
            img +
            '<div class="pp-toast__body">' +
                '<div class="pp-toast__label">' + (wasNew ? 'কার্টে যোগ হলো' : 'কার্ট আপডেট হলো') + '</div>' +
                '<div class="pp-toast__name" title="' + escAttr(item.name) + '">' + escHtml(item.name) + '</div>' +
                '<div class="pp-toast__meta"><span class="pp-toast__price">' + escHtml(price) + '</span> <span data-toast-qty>×1</span></div>' +
            '</div>' +
            '<div class="pp-toast__actions">' +
                '<a class="pp-toast__btn pp-toast__btn--primary" href="/checkout/">চেকআউট →</a>' +
                '<button type="button" class="pp-toast__btn pp-toast__btn--ghost" data-toast-dismiss>শপিং চালিয়ে যান</button>' +
            '</div>' +
            '<button type="button" class="pp-toast__x" aria-label="বন্ধ করুন" data-toast-dismiss>×</button>' +
            '<div class="pp-toast__progress"><span></span></div>';
        toastBox.appendChild(t);
        // Animate in
        requestAnimationFrame(function(){ t.classList.add('is-in'); });
        announce(item.name + ' কার্টে যোগ হয়েছে');

        var hideTimer, totalMs = 5200;
        function dismiss(){
            if (t._dismissed) return; t._dismissed = true;
            t.classList.add('is-out');
            setTimeout(function(){ if (t.parentNode) t.parentNode.removeChild(t); }, 320);
        }
        function startTimer(){
            t.classList.add('is-ticking');
            hideTimer = setTimeout(dismiss, totalMs);
        }
        function stopTimer(){ clearTimeout(hideTimer); t.classList.remove('is-ticking'); }
        t.addEventListener('mouseenter', stopTimer);
        t.addEventListener('mouseleave', startTimer);
        t.addEventListener('focusin', stopTimer);
        t.addEventListener('focusout', startTimer);
        t.querySelectorAll('[data-toast-dismiss]').forEach(function(b){ b.addEventListener('click', dismiss); });
        startTimer();
    }
    function announce(msg){ if (liveRegion){ liveRegion.textContent = ''; setTimeout(function(){ liveRegion.textContent = msg; }, 20); } }
    function escHtml(s){ return String(s==null?'':s).replace(/[&<>"]/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'})[c]; }); }
    function escAttr(s){ return escHtml(s); }
    function cssEsc(s){ return String(s).replace(/(["\\\]\[#.:>+~*^$|()=!])/g, '\\$1'); }

    /* Fly-to-cart micro-animation: clone product img and animate to cart badge */
    function flyToCart(btn){
        var target = document.querySelector('.pp-cartbtn');
        if (!target) return;
        var src = btn.dataset.img;
        var card = btn.closest('article, .ph-card, .ps-tier, .pp-prodcard, li, div');
        if (!src && card){ var ci = card.querySelector('img'); if (ci) src = ci.currentSrc || ci.src; }
        if (!src) return;
        var startRect = (card && card.getBoundingClientRect) ? card.getBoundingClientRect() : btn.getBoundingClientRect();
        var endRect   = target.getBoundingClientRect();
        var ghost = document.createElement('img');
        ghost.src = src; ghost.className = 'pp-fly';
        var size = 56;
        var sx = startRect.left + Math.min(startRect.width-size, Math.max(0,(startRect.width-size)/2));
        var sy = startRect.top  + Math.min(startRect.height-size, Math.max(0,(startRect.height-size)/2));
        var ex = endRect.left + endRect.width/2 - size/2;
        var ey = endRect.top  + endRect.height/2 - size/2;
        ghost.style.cssText = 'position:fixed;left:'+sx+'px;top:'+sy+'px;width:'+size+'px;height:'+size+'px;z-index:10000;border-radius:12px;object-fit:cover;box-shadow:0 12px 30px rgba(0,0,0,.25);transition:transform .7s cubic-bezier(.5,-0.2,.3,1.2),opacity .7s ease,border-radius .7s ease;will-change:transform,opacity';
        document.body.appendChild(ghost);
        requestAnimationFrame(function(){
            ghost.style.transform = 'translate('+(ex-sx)+'px,'+(ey-sy)+'px) scale(.25) rotate(8deg)';
            ghost.style.opacity = '.2';
            ghost.style.borderRadius = '50%';
        });
        setTimeout(function(){ ghost.remove(); pulseCart(); }, 720);
    }
    function pulseCart(){
        var t = document.querySelector('.pp-cartbtn');
        if (!t) return;
        t.classList.remove('is-pulse'); void t.offsetWidth; t.classList.add('is-pulse');
        setTimeout(function(){ t.classList.remove('is-pulse'); }, 600);
    }

    /* Badge */
    var __lastBadge = -1;
    function updateBadge(){
        var n = count(read());
        document.querySelectorAll('[data-cart-count]').forEach(function(el){
            el.textContent = n;
            el.hidden = n === 0;
            if (n !== __lastBadge && n > 0){
                el.classList.remove('is-bump'); void el.offsetWidth; el.classList.add('is-bump');
            }
        });
        __lastBadge = n;
    }
    document.addEventListener('ppcart:update', updateBadge);
    document.addEventListener('DOMContentLoaded', updateBadge);
    window.addEventListener('storage', function(e){ if(e.key === KEY) updateBadge(); });

    /* Add to cart buttons */
    document.addEventListener('click', function(e){
        var btn = e.target.closest('[data-add-cart]');
        if (!btn) return;
        e.preventDefault();
        if (btn.dataset.busy === '1') return;
        btn.dataset.busy = '1';
        var d = btn.dataset;
        // Button micro-state: lock + checkmark swap
        var originalHTML = btn.dataset.origHtml || btn.innerHTML;
        btn.dataset.origHtml = originalHTML;
        btn.classList.add('is-adding');
        btn.setAttribute('aria-live', 'polite');
        btn.innerHTML = '<span class="pp-btn-spin" aria-hidden="true"></span><span>যোগ করা হচ্ছে…</span>';
        flyToCart(btn);
        add({
            id: d.id || ('p-' + Date.now()),
            name: d.name || 'Product',
            price: parseInt(d.price || '0', 10) || 0,
            priceLabel: d.priceLabel || ('৳' + fmt(d.price||0)),
            cat: d.cat || '',
            img: d.img || '',
            url: d.url || '#',
            productId: parseInt(d.productId || '0', 10) || 0,
            sites: parseInt(d.sites || '0', 10) || 0
        });
        setTimeout(function(){
            btn.classList.remove('is-adding');
            btn.classList.add('is-added');
            btn.innerHTML = '<span aria-hidden="true">✓</span><span>কার্টে যোগ হয়েছে</span>';
        }, 380);
        setTimeout(function(){
            btn.classList.remove('is-added');
            btn.innerHTML = originalHTML;
            btn.dataset.busy = '0';
        }, 1900);
    });

    /* Cart page renderer */
    function renderCartPage(){
        var root = document.querySelector('[data-cart-root]');
        if (!root) return;
        var listEl  = root.querySelector('[data-cart-list]');
        var emptyEl = root.querySelector('[data-cart-empty]');
        var fillEl  = root.querySelector('[data-cart-filled]');
        var tpl     = document.getElementById('pp-cart-row-tpl');
        var items   = read();

        emptyEl.hidden = items.length > 0;
        fillEl.hidden  = items.length === 0;
        if (items.length === 0) return;

        listEl.innerHTML = '';
        items.forEach(function(it){
            var node = tpl.content.firstElementChild.cloneNode(true);
            node.dataset.id = it.id;
            var img = node.querySelector('[data-img]');
            if (it.img) { img.src = it.img; img.alt = it.name; }
            else        { img.remove(); }
            node.querySelectorAll('[data-link]').forEach(function(a){ a.href = it.url || '#'; });
            node.querySelector('[data-name]').textContent = it.name;
            node.querySelector('[data-cat]').textContent  = it.cat || '';
            node.querySelector('[data-price-label]').textContent = it.priceLabel || ('৳' + fmt(it.price));
            var qtyInput = node.querySelector('[data-qty]');
            qtyInput.value = it.qty || 1;
            node.querySelector('[data-line]').textContent = fmt((it.price||0) * (it.qty||1));

            node.querySelector('[data-inc]').addEventListener('click', function(){ setQty(it.id, (it.qty||1) + 1); renderCartPage(); });
            node.querySelector('[data-dec]').addEventListener('click', function(){ setQty(it.id, (it.qty||1) - 1); renderCartPage(); });
            qtyInput.addEventListener('change', function(){ setQty(it.id, parseInt(qtyInput.value,10) || 1); renderCartPage(); });
            node.querySelector('[data-remove]').addEventListener('click', function(){
                if (confirm('"' + it.name + '" সরিয়ে দিতে চান?')) { remove(it.id); renderCartPage(); }
            });
            listEl.appendChild(node);
        });

        var sub  = subtotal(items);
        var tier = (window.PPCart && window.PPCart.tierDiscount) ? window.PPCart.tierDiscount(sub) : { pct: 0, amount: 0, label: '' };
        var disc = tier.amount || 0;
        var $ = function(sel){ return root.querySelector(sel); };
        var set = function(sel, val){ var el = $(sel); if (el) el.textContent = val; };
        var show = function(sel, on){ var el = $(sel); if (el) el.hidden = !on; };
        set('[data-cart-subtotal]', fmt(sub));
        set('[data-cart-total]',    fmt(sub - disc));
        // Dedicated tier row (separate from coupon — exact breakdown for customer trust).
        if (tier.pct > 0){
            set('[data-cart-tier-pct]', tier.pct);
            set('[data-cart-tier-amt]', fmt(disc));
            show('[data-cart-tier-row]', true);
        } else {
            show('[data-cart-tier-row]', false);
        }
        // Total savings highlight (today: tier only; coupon adds later).
        if (disc > 0){
            set('[data-cart-savings]', fmt(disc));
            show('[data-cart-savings-row]', true);
        } else {
            show('[data-cart-savings-row]', false);
        }
        var tierBadge = $('[data-cart-tier]');
        if (tierBadge){
            if (tier.pct > 0){
                var hintUp = (window.PPCart && window.PPCart.nextTierHint) ? window.PPCart.nextTierHint(sub) : '';
                tierBadge.hidden = !hintUp;
                tierBadge.className = 'pp-cart-tier';
                tierBadge.textContent = hintUp || '';
            } else {
                tierBadge.hidden = true;
                var nextTier = (window.PPCart && window.PPCart.nextTierHint) ? window.PPCart.nextTierHint(sub) : '';
                if (nextTier){ tierBadge.hidden = false; tierBadge.textContent = nextTier; }
            }
        }

        /* WhatsApp checkout link */
        var lines = items.map(function(i){
            return '• ' + i.name + ' × ' + (i.qty||1) + ' = ৳' + fmt((i.price||0)*(i.qty||1));
        });
        var msg = 'আসসালামু আলাইকুম, আমি নিচের অর্ডারটি দিতে চাই:\n\n' +
            lines.join('\n') +
            '\n\nসাবটোটাল: ৳' + fmt(sub) +
            (disc > 0 ? '\nডিসকাউন্ট (' + tier.pct + '%): -৳' + fmt(disc) : '') +
            '\nমোট: ৳' + fmt(sub - disc) +
            '\n\nঅনুগ্রহ করে পেমেন্ট ইন্সট্রাকশন দিন।';
        var wa = (window.PPCart && window.PPCart.whatsapp) || 'https://wa.me/8801919052411';
        root.querySelector('[data-cart-checkout]').href = wa + '?text=' + encodeURIComponent(msg);

        var clr = root.querySelector('[data-cart-clear]');
        if (clr && !clr.dataset.bound){
            clr.dataset.bound = '1';
            clr.addEventListener('click', function(){
                if (confirm('পুরো কার্ট খালি করতে চান?')) { clearAll(); renderCartPage(); }
            });
        }
    }
    document.addEventListener('DOMContentLoaded', renderCartPage);
    document.addEventListener('ppcart:update', renderCartPage);

    /* ---------- Tiered Auto Discount ---------- */
    /* ৳5,000 → 5%, ৳10,000 → 10%, ৳20,000 → 15%, ৳50,000 → 20% */
    var TIERS = [
        { min: 50000, pct: 20, label: '৳৫০,০০০+' },
        { min: 20000, pct: 15, label: '৳২০,০০০+' },
        { min: 10000, pct: 10, label: '৳১০,০০০+' },
        { min: 5000,  pct: 5,  label: '৳৫,০০০+'  }
    ];
    function tierDiscount(sub){
        for (var i = 0; i < TIERS.length; i++){
            if (sub >= TIERS[i].min){
                return { pct: TIERS[i].pct, amount: Math.round(sub * TIERS[i].pct / 100), label: TIERS[i].label };
            }
        }
        return { pct: 0, amount: 0, label: '' };
    }
    function bn(s){ var d=['০','১','২','৩','৪','৫','৬','৭','৮','৯']; return String(s).replace(/\d/g,function(x){return d[+x];}); }
    function nextTierHint(sub){
        for (var i = TIERS.length - 1; i >= 0; i--){
            if (sub < TIERS[i].min){
                var left = TIERS[i].min - sub;
                return 'আরও ৳' + bn(fmt(left)) + ' কিনলে ' + bn(TIERS[i].pct) + '% অটো ডিসকাউন্ট!';
            }
        }
        return '';
    }

    /* Public API */
    window.PPCart = Object.assign(window.PPCart || {}, {
        add: add, remove: remove, clear: clearAll, items: read, count: function(){return count(read());},
        tierDiscount: tierDiscount, nextTierHint: nextTierHint, tiers: TIERS
    });
})();

/* v3.4.62 — Header condense on scroll */
(function(){
    var h = document.querySelector('.pp-header');
    if (!h) return;
    var ticking = false;
    function update(){
        if (window.scrollY > 30) h.classList.add('is-scrolled');
        else h.classList.remove('is-scrolled');
        ticking = false;
    }
    window.addEventListener('scroll', function(){
        if (!ticking){ window.requestAnimationFrame(update); ticking = true; }
    }, { passive:true });
    update();
})();

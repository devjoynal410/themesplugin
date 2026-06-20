/* ════════════════════════════════════════════════════════════════════
 * EPBD AI Chatbot — CTA Collision Yield (v1.7.52)
 * --------------------------------------------------------------------
 * Audit ধরা পড়েছে: mobile (≤640px)-এ product page-এর in-content
 * CTAs (`a[href*="wa.me"]`, `.single_add_to_cart_button`, ইত্যাদি)
 * যখন bottom-right এ scroll হয়ে আসে, `#tp-aibot-fab`-এর নিচে চাপা
 * পড়ে — user CTA tap করতে পারে না।
 *
 * এই module:
 *   1) ছোট viewport-এ in-content CTA-গুলো IntersectionObserver দিয়ে
 *      watch করে।
 *   2) যখন একটা CTA viewport-এ visible AND FAB-এর bbox-এর সাথে
 *      collide করে — `<body>`-তে `epbd-aibot-fab-yield` ক্লাস যোগ
 *      করে। CSS ওই ক্লাসে FAB-কে উপরে slide করে দেয়।
 *   3) Collision শেষ হলে ক্লাস remove হয়, FAB স্বাভাবিক position-এ
 *      ফিরে আসে।
 *   4) Chat panel open থাকলে FAB-কে disturb করে না (panel-ই গুরুত্ব
 *      পায়)।
 *
 * Desktop (≥641px) এ এই module কিছুই করে না — সেখানে যথেষ্ট জায়গা।
 * ════════════════════════════════════════════════════════════════════ */
(function(){
  if (typeof window === 'undefined' || !window.IntersectionObserver) return;

  var MOBILE_MQ = '(max-width: 640px)';
  var YIELD_CLASS = 'epbd-aibot-fab-yield';

  // Selectors for in-content CTAs that historically clash with the FAB.
  // Floating siblings (`.prolex-fc-fab`, `.wa-float-btn`) are excluded —
  // fab-stack.css already stacks those above the AI FAB.
  var CTA_SELECTOR = [
    'a[href*="wa.me"]',
    'a[href*="api.whatsapp.com"]',
    '.single_add_to_cart_button',
    '.cart .button[type="submit"]',
    '.buy-now', '.epbd-buy-now', '.epbd-order-btn',
    '.wc-bacs-pay-now-button'
  ].join(',');

  function rectsCollide(a, b, pad){
    pad = pad || 8;
    return !(a.right + pad < b.left || b.right + pad < a.left ||
             a.bottom + pad < b.top || b.bottom + pad < a.top);
  }

  function chatOpen(panel){
    if (!panel) return false;
    if (panel.classList && (panel.classList.contains('is-open') || panel.classList.contains('open') || panel.classList.contains('active'))) return true;
    if (panel.getAttribute && (panel.getAttribute('aria-hidden') === 'false' || panel.getAttribute('data-state') === 'open' || panel.getAttribute('data-open') === '1')) return true;
    if (document.body && document.body.classList.contains('tp-aibot-open')) return true;
    return false;
  }

  function setup(){
    if (!window.matchMedia(MOBILE_MQ).matches) {
      document.body.classList.remove(YIELD_CLASS);
      return;
    }
    var fab = document.getElementById('tp-aibot-fab');
    var panel = document.getElementById('tp-aibot-panel');
    if (!fab) return;

    var visibleCtas = new Set();

    function recompute(){
      if (chatOpen(panel)) {
        document.body.classList.remove(YIELD_CLASS);
        return;
      }
      var fabRect = fab.getBoundingClientRect();
      var collide = false;
      visibleCtas.forEach(function(el){
        if (!el.isConnected) { visibleCtas.delete(el); return; }
        var r = el.getBoundingClientRect();
        if (r.width < 2 || r.height < 2) return;
        if (rectsCollide(r, fabRect)) collide = true;
      });
      document.body.classList.toggle(YIELD_CLASS, collide);
    }

    var io = new IntersectionObserver(function(entries){
      entries.forEach(function(e){
        if (e.isIntersecting) visibleCtas.add(e.target);
        else visibleCtas.delete(e.target);
      });
      recompute();
    }, { threshold: [0, 0.2, 0.8, 1] });

    function scanAndObserve(root){
      (root || document).querySelectorAll(CTA_SELECTOR).forEach(function(el){
        // Skip our own floating elements
        if (el.closest('#tp-aibot-fab, #tp-aibot-panel, .prolex-fc-fab, .wa-float-btn, .whatsapp-float, .floating-whatsapp')) return;
        var cs = getComputedStyle(el);
        if (cs.position === 'fixed') return;
        if (!el.__epbdCtaObs){ el.__epbdCtaObs = true; io.observe(el); }
      });
    }

    scanAndObserve();
    // Re-scan whenever the DOM adds new product cards (infinite scroll / AJAX cart).
    var dom = new MutationObserver(function(){ scanAndObserve(); });
    dom.observe(document.body, { childList: true, subtree: true });
    // Recompute on scroll & resize (rAF-throttled).
    var pending = false;
    function schedule(){
      if (pending) return; pending = true;
      requestAnimationFrame(function(){ pending = false; recompute(); });
    }
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    // Recompute when the chat panel toggles.
    if (panel){
      new MutationObserver(schedule).observe(panel, { attributes: true, attributeFilter: ['class','aria-hidden','data-state','data-open'] });
    }
    new MutationObserver(schedule).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    // Re-evaluate when the viewport crosses the mobile breakpoint.
    try { window.matchMedia(MOBILE_MQ).addEventListener('change', function(){ setup(); }); } catch(e){}
  }

  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', setup, { once: true });
  } else { setup(); }
})();

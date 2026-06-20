/* EPBD AI Bot branding: brand logo + WhatsApp handoff + markdown link rendering */
(function(){
  var B = window.EPBD_AIBOT_BRAND || {};

  function ensureLogo(){
    if (!B.brand_logo) return;
    var fab = document.getElementById('tp-aibot-fab');
    if (!fab) return;
    var img = fab.querySelector('img.tp-aibot-fab__logo');
    if (img){
      if (img.src !== B.brand_logo) img.src = B.brand_logo;
    } else {
      fab.innerHTML = '<img class="tp-aibot-fab__logo" src="'+B.brand_logo+'" alt="Chat">'+
                      '<span class="tp-aibot-fab__pulse" aria-hidden="true"></span>';
    }
  }

  function cleanLabel(raw){
    var s = String(raw || 'মানুষের সাথে কথা বলুন');
    // strip leading emoji / pictographs / symbols / whitespace
    try { s = s.replace(/^[\p{Extended_Pictographic}\p{Emoji_Presentation}\p{So}\p{Sk}\s]+/u, ''); }
    catch(e){ s = s.replace(/^[\s\u2600-\u27BF\uD800-\uDBFF\uDC00-\uDFFF]+/, ''); }
    // remove a trailing "(WhatsApp)" since the icon already says it
    s = s.replace(/\s*\(\s*whatsapp\s*\)\s*$/i, '');
    return s.trim();
  }

  function ensureHandoff(){ /* disabled */ }

  /* ---------- Markdown link + URL auto-render in bot messages ---------- */
  var MD_LINK = /\[([^\]\n]+)\]\(\s*((?:https?:\/\/|mailto:|tel:)[^\s)]+)\s*\)/g;
  var BARE_URL = /(^|[\s(])((?:https?:\/\/)[^\s<)]+)/g;

  function escapeHtml(s){
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  function renderMarkdownIn(el){
    if (!el || el.dataset.epbdMd === '1') return;
    // Skip if it already contains rich HTML (e.g. an <a>)
    if (el.querySelector && el.querySelector('a,img,button,input')) {
      el.dataset.epbdMd = '1';
      return;
    }
    var raw = el.textContent;
    if (!raw || (raw.indexOf('](') === -1 && !/https?:\/\//.test(raw))) return;
    var html = escapeHtml(raw)
      .replace(MD_LINK, function(_, text, url){
        return '<a href="'+url+'" target="_blank" rel="noopener nofollow">'+escapeHtml(text)+'</a>';
      })
      .replace(BARE_URL, function(m, pre, url){
        return pre + '<a href="'+url+'" target="_blank" rel="noopener nofollow">'+url+'</a>';
      })
      .replace(/\n/g,'<br>');
    el.innerHTML = html;
    el.dataset.epbdMd = '1';
  }

  function renderAllMessages(root){
    var scope = root || document;
    var nodes = scope.querySelectorAll(
      '#tp-aibot-msgs .tp-aibot-msg, #tp-aibot-msgs .tp-aibot-bubble, #tp-aibot-msgs [class*="msg"], #tp-aibot-msgs [class*="bubble"]'
    );
    nodes.forEach(renderMarkdownIn);
  }


  /* ---------- Panel-open state -> body.tp-aibot-open (drives cart auto-hide) ---------- */
  function isPanelOpen(panel){
    if (!panel) return false;
    if (panel.classList && (panel.classList.contains('is-open') || panel.classList.contains('open') || panel.classList.contains('active'))) return true;
    if (panel.getAttribute && (panel.getAttribute('aria-hidden') === 'false' || panel.getAttribute('data-open') === '1' || panel.getAttribute('data-state') === 'open')) return true;
    // Fallback: visible bounding box
    var st = panel.ownerDocument && panel.ownerDocument.defaultView && panel.ownerDocument.defaultView.getComputedStyle(panel);
    if (st && st.display !== 'none' && st.visibility !== 'hidden' && parseFloat(st.opacity||'1') > 0.01){
      var r = panel.getBoundingClientRect();
      if (r.width > 40 && r.height > 40) return true;
    }
    return false;
  }
  function syncOpenState(){
    var panel = document.getElementById('tp-aibot-panel');
    var open = isPanelOpen(panel);
    var wasOpen = document.body.classList.contains('tp-aibot-open');
    document.body.classList.toggle('tp-aibot-open', !!open);
    /* ---------- Background scroll lock ---------- */
    if (open && !wasOpen){
      var sy = window.pageYOffset || document.documentElement.scrollTop || 0;
      window.__epbdLockedY = sy;
      var b = document.body;
      // Save inline styles we will overwrite so we can restore them.
      window.__epbdSavedBodyStyle = {
        position: b.style.position, top: b.style.top, left: b.style.left,
        right: b.style.right, width: b.style.width, overflow: b.style.overflow,
        overscrollBehavior: b.style.overscrollBehavior, touchAction: b.style.touchAction
      };
      b.style.position = 'fixed';
      b.style.top = (-sy) + 'px';
      b.style.left = '0';
      b.style.right = '0';
      b.style.width = '100%';
      b.style.overflow = 'hidden';
      b.style.overscrollBehavior = 'none';
      b.style.touchAction = 'none';
      document.documentElement.style.overflow = 'hidden';
      document.documentElement.style.overscrollBehavior = 'none';
      /* iOS-safe touchmove blocker: cancel touch scroll OUTSIDE the chat panel.
       * Inside #tp-aibot-panel touchmove is allowed so message list can scroll. */
      window.__epbdTouchBlocker = function(e){
        var t = e.target;
        var panel = document.getElementById('tp-aibot-panel');
        if (panel && t && (t === panel || panel.contains(t))) return; // allow inside
        if (e.cancelable) e.preventDefault();
      };
      document.addEventListener('touchmove', window.__epbdTouchBlocker, {passive:false, capture:true});
    }
    if (!open && wasOpen){
      var saved = window.__epbdSavedBodyStyle || {};
      var b2 = document.body;
      b2.style.position = saved.position || '';
      b2.style.top = saved.top || '';
      b2.style.left = saved.left || '';
      b2.style.right = saved.right || '';
      b2.style.width = saved.width || '';
      b2.style.overflow = saved.overflow || '';
      b2.style.overscrollBehavior = saved.overscrollBehavior || '';
      b2.style.touchAction = saved.touchAction || '';
      document.documentElement.style.overflow = '';
      document.documentElement.style.overscrollBehavior = '';
      if (window.__epbdTouchBlocker){
        document.removeEventListener('touchmove', window.__epbdTouchBlocker, {capture:true});
        window.__epbdTouchBlocker = null;
      }
      var y = window.__epbdLockedY || 0;
      // Restore scroll synchronously (no smooth) so position is preserved precisely.
      window.scrollTo(0, y);
      window.__epbdSavedBodyStyle = null;
    }
    /* ---------- Opener tracking for focus-restore on close ---------- */
    if (open && !wasOpen){
      // Edge: closed → open. Remember who launched it for focus-restore.
      var ae = document.activeElement;
      var fabEl = document.getElementById('tp-aibot-fab');
      // Prefer a stable launcher (FAB or cart); fall back to whatever has focus.
      if (ae && (ae.id === 'tp-aibot-fab' || (ae.classList && ae.classList.contains('prolex-fc-fab')))){
        window.__epbdLastOpener = ae;
      } else {
        window.__epbdLastOpener = fabEl || ae || null;
      }
    }
    if (!open && wasOpen){
      // Edge: open → closed. Restore focus to the original launcher.
      var op = window.__epbdLastOpener;
      if (op && typeof op.focus === 'function' && document.body.contains(op)){
        setTimeout(function(){ try { op.focus(); } catch(e){} }, 0);
      } else {
        var fabEl2 = document.getElementById('tp-aibot-fab');
        if (fabEl2) setTimeout(function(){ try { fabEl2.focus(); } catch(e){} }, 0);
      }
    }
    /* ---------- A11y mirroring ---------- */
    var fab = document.getElementById('tp-aibot-fab');
    if (fab){
      if (!fab.hasAttribute('aria-label')) fab.setAttribute('aria-label','AI চ্যাট খুলুন');
      if (!fab.hasAttribute('type'))       fab.setAttribute('type','button');
      fab.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (panel && panel.id) fab.setAttribute('aria-controls', panel.id);
    }
    if (panel){
      panel.setAttribute('aria-hidden', open ? 'false' : 'true');
      if (!panel.hasAttribute('role')) panel.setAttribute('role','dialog');
      if (!panel.hasAttribute('aria-label') && !panel.hasAttribute('aria-labelledby')) {
        panel.setAttribute('aria-label','AI চ্যাট সহকারী');
      }
    }
    /* Hide cart from AT + tab order while chat panel is open */
    var carts = document.querySelectorAll('.prolex-fc-fab');
    for (var i=0; i<carts.length; i++){
      var c = carts[i];
      if (open){
        c.setAttribute('aria-hidden','true');
        c.setAttribute('tabindex','-1');
        try { c.inert = true; } catch(e){}
      } else {
        c.removeAttribute('aria-hidden');
        c.removeAttribute('tabindex');
        try { c.inert = false; } catch(e){}
      }
    }
    /* Announce */
    var live = document.getElementById('tp-aibot-live');
    if (!live){
      live = document.createElement('div');
      live.id = 'tp-aibot-live';
      live.setAttribute('aria-live','polite');
      live.setAttribute('aria-atomic','true');
      live.style.cssText='position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap;';
      document.body.appendChild(live);
    }
    var msg = open ? 'চ্যাট প্যানেল খোলা হয়েছে। কার্ট সাময়িকভাবে লুকানো।' : 'চ্যাট প্যানেল বন্ধ। কার্ট আবার উপলব্ধ।';
    if (live.textContent !== msg) live.textContent = msg;
  }
  window.addEventListener('resize', syncOpenState, {passive:true});
  window.addEventListener('orientationchange', syncOpenState);
  document.addEventListener('click', function(){ setTimeout(syncOpenState, 0); }, true);
  document.addEventListener('transitionend', syncOpenState, true);
  /* Escape closes the chat panel (clicks FAB to toggle) */
  document.addEventListener('keydown', function(e){
    if (e.key !== 'Escape' && e.keyCode !== 27) return;
    var panel = document.getElementById('tp-aibot-panel');
    if (!panel || !isPanelOpen(panel)) return;
    var fab = document.getElementById('tp-aibot-fab');
    // Toggle close; focus restore is handled centrally by syncOpenState (open→closed edge).
    if (fab) { fab.click(); }
  });

  function tick(){
    ensureLogo();
    syncOpenState();
    var panel = document.getElementById('tp-aibot-panel');
    /* handoff disabled */
    renderAllMessages();
  }

  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', tick);
  } else { tick(); }
  new MutationObserver(tick).observe(document.body, {childList:true, subtree:true});
})();

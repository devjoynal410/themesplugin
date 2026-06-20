/* ════════════════════════════════════════════════════════════════════
 * EPBD AI Chatbot — Runtime Style Guard (v1.7.49)
 * --------------------------------------------------------------------
 * Some host themes / plugins inject inline `style="..."` attributes
 * onto our chatbox elements at runtime (e.g. theme dark-mode toggles
 * that brute-force `style.color = '#fff'` on every node). Inline
 * styles beat any !important rule in our stylesheet.
 *
 * This guard listens for inline-style mutations on critical chatbox
 * elements and re-applies our canonical color contract via
 * setProperty(prop, value, 'important') — which writes into the same
 * inline-style layer that the offender used, but wins because we run
 * last.
 * ════════════════════════════════════════════════════════════════════ */
(function(){
  if (typeof window === 'undefined' || !window.document) return;

  function isDark(){
    try {
      if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) return true;
    } catch(e){}
    var html = document.documentElement, body = document.body;
    if (html && (html.classList.contains('dark') || html.getAttribute('data-theme') === 'dark')) return true;
    if (body && (body.classList.contains('dark') || body.getAttribute('data-theme') === 'dark')) return true;
    return false;
  }

  // Canonical style map. Keep in sync with assets/css/aibot-fallback.css.
  function styleMap(dark){
    return {
      panel: dark
        ? { 'background-color': '#0b1220', 'color': '#f1f5f9' }
        : { 'background-color': '#ffffff', 'color': '#0f172a' },
      input: dark
        ? { 'background-color': '#0f172a', 'color': '#f1f5f9',
            '-webkit-text-fill-color': '#f1f5f9', 'caret-color': '#f1f5f9',
            'border-color': '#334155' }
        : { 'background-color': '#ffffff', 'color': '#0f172a',
            '-webkit-text-fill-color': '#0f172a', 'caret-color': '#0f172a',
            'border-color': '#cbd5e1' },
      send: { 'background-color': '#6366f1', 'color': '#ffffff' },
      fab:  { 'background-color': '#6366f1', 'color': '#ffffff' },
      userMsg: { 'background-color': '#6366f1', 'color': '#ffffff' },
      botMsg: dark
        ? { 'background-color': '#1e293b', 'color': '#f1f5f9' }
        : { 'background-color': '#ffffff', 'color': '#0f172a' },
      header: dark
        ? { 'background-color': '#4338ca', 'color': '#ffffff' }
        : { 'background-color': '#6366f1', 'color': '#ffffff' },
      messages: dark
        ? { 'background-color': '#0f172a', 'color': '#f1f5f9' }
        : { 'background-color': '#f8fafc', 'color': '#0f172a' }
    };
  }

  function apply(el, map){
    if (!el || !el.style) return;
    for (var prop in map){
      if (Object.prototype.hasOwnProperty.call(map, prop)){
        try { el.style.setProperty(prop, map[prop], 'important'); } catch(e){}
      }
    }
  }

  function enforce(){
    var dark = isDark();
    var m = styleMap(dark);
    var panel = document.getElementById('tp-aibot-panel');
    var fab   = document.getElementById('tp-aibot-fab');
    if (panel) apply(panel, m.panel);
    if (fab)   apply(fab,   m.fab);
    if (panel){
      var headers = panel.querySelectorAll('.tp-aibot-header, [class*="aibot-header"]');
      for (var h = 0; h < headers.length; h++) apply(headers[h], m.header);
      var lists = panel.querySelectorAll('.tp-aibot-messages, [class*="aibot-messages"]');
      for (var l = 0; l < lists.length; l++) apply(lists[l], m.messages);
      var inputs = panel.querySelectorAll('textarea, input[type="text"], .tp-aibot-input, [contenteditable="true"]');
      for (var i = 0; i < inputs.length; i++) apply(inputs[i], m.input);
      var send = panel.querySelector('#tp-aibot-send, [class*="aibot-send"]');
      if (send) apply(send, m.send);
      var bubbles = panel.querySelectorAll('.tp-aibot-msg');
      for (var j = 0; j < bubbles.length; j++){
        var b = bubbles[j];
        apply(b, b.classList.contains('is-user') ? m.userMsg : m.botMsg);
      }
    }
  }

  var pending = false;
  function schedule(){
    if (pending) return;
    pending = true;
    (window.requestAnimationFrame || function(cb){ return setTimeout(cb, 16); })(function(){
      pending = false;
      try { enforce(); } catch(e){}
    });
  }

  function watch(){
    var panel = document.getElementById('tp-aibot-panel');
    var fab   = document.getElementById('tp-aibot-fab');
    if (!panel && !fab) return false;
    enforce();
    var obs = new MutationObserver(schedule);
    var opts = { attributes: true, attributeFilter: ['style', 'class'], subtree: true, childList: true };
    if (panel) obs.observe(panel, opts);
    if (fab)   obs.observe(fab,   { attributes: true, attributeFilter: ['style', 'class'] });
    // Re-enforce when the host theme toggles dark mode at <html>/<body> level.
    var rootObs = new MutationObserver(schedule);
    rootObs.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });
    if (document.body) rootObs.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-theme'] });
    try {
      if (window.matchMedia){
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', schedule);
      }
    } catch(e){}
    return true;
  }

  function boot(){
    if (watch()) return;
    // Chatbot loads slightly later — retry until DOM lands or give up after ~10s.
    var tries = 0;
    var t = setInterval(function(){
      tries++;
      if (watch() || tries > 50) clearInterval(t);
    }, 200);
  }

  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', boot, { once: true });
  } else {
    boot();
  }
})();

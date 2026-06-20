/* EPBD AI Bot FAQ chips — injects quick-reply buttons into the tp-aibot widget */
(function(){
  if (!window.EPBD_AIBOT_FAQ || !Array.isArray(EPBD_AIBOT_FAQ.items) || !EPBD_AIBOT_FAQ.items.length) return;
  var SK='epbd_aibot_faq_collapsed';

  function build(panel){
    if (panel.querySelector('.epbd-faq')) return;
    var inputEl = panel.querySelector('.tp-aibot-input');
    if (!inputEl) return;
    var wrap = document.createElement('div');
    wrap.className = 'epbd-faq';
    if (localStorage.getItem(SK)==='1') wrap.classList.add('collapsed');

    var head = document.createElement('div');
    head.style.cssText='display:flex;align-items:center;';
    var t = document.createElement('div');
    t.className='epbd-faq-title';
    t.textContent = EPBD_AIBOT_FAQ.title || 'Quick questions';
    head.appendChild(t);
    var tog = document.createElement('button');
    tog.type='button'; tog.className='epbd-faq-toggle';
    tog.textContent = wrap.classList.contains('collapsed') ? 'Show' : 'Hide';
    tog.addEventListener('click', function(){
      wrap.classList.toggle('collapsed');
      var c = wrap.classList.contains('collapsed');
      localStorage.setItem(SK, c?'1':'0');
      tog.textContent = c ? 'Show' : 'Hide';
    });
    head.appendChild(tog);
    wrap.appendChild(head);

    var chips = document.createElement('div');
    chips.className = 'epbd-faq-chips';
    EPBD_AIBOT_FAQ.items.forEach(function(it){
      if (!it || !it.q) return;
      var b = document.createElement('button');
      b.type='button';
      b.className='epbd-faq-chip';
      b.setAttribute('data-q', it.q);
      b.innerHTML = (it.icon?'<span class="ic">'+it.icon+'</span>':'')+
                    '<span class="lb"></span>';
      b.querySelector('.lb').textContent = it.label || it.q;
      b.addEventListener('click', function(){ ask(it.q); });
      chips.appendChild(b);
    });
    wrap.appendChild(chips);
    inputEl.parentNode.insertBefore(wrap, inputEl);
  }

  function ask(q){
    var ta = document.getElementById('tp-aibot-text');
    var send = document.getElementById('tp-aibot-send');
    if (!ta || !send) return;
    ta.value = q;
    ta.dispatchEvent(new Event('input', {bubbles:true}));
    send.click();
  }

  function tryInit(){
    var panel = document.getElementById('tp-aibot-panel');
    if (panel) build(panel);
  }

  if (document.readyState==='loading'){
    document.addEventListener('DOMContentLoaded', tryInit);
  } else {
    tryInit();
  }
  // The widget creates the panel on script load; also observe in case of late init.
  var mo = new MutationObserver(function(){
    var panel = document.getElementById('tp-aibot-panel');
    if (panel && !panel.querySelector('.epbd-faq')) build(panel);
  });
  mo.observe(document.body, {childList:true, subtree:true});
})();

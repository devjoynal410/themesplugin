/*! Prolex FAQ accordion — deep links + copy-to-clipboard
 *  - Reads location.hash on load and opens matching <details>, scrolls + focuses
 *  - Updates URL hash when a question is toggled open (replaceState, no scroll jump)
 *  - "Copy link" button on each question copies a shareable URL with #hash
 *  - Toast feedback (aria-live=polite) for screen readers + visible users
 */
(function () {
  'use strict';
  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  function makeToast() {
    var t = document.createElement('div');
    t.className = 'prolex-faq__toast';
    t.setAttribute('role', 'status');
    t.setAttribute('aria-live', 'polite');
    t.hidden = true;
    document.body.appendChild(t);
    var timer;
    return function (msg) {
      t.textContent = msg;
      t.hidden = false;
      t.classList.add('is-visible');
      clearTimeout(timer);
      timer = setTimeout(function () {
        t.classList.remove('is-visible');
        setTimeout(function () { t.hidden = true; }, 250);
      }, 1800);
    };
  }

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      try {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'absolute';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        resolve();
      } catch (e) { reject(e); }
    });
  }

  function openFromHash(items) {
    var hash = (location.hash || '').replace(/^#/, '');
    if (!hash) return;
    for (var i = 0; i < items.length; i++) {
      var item = items[i];
      if (item.id === hash || item.id === hash + '-item') {
        item.open = true;
        // wait a tick so layout settles before scrolling
        setTimeout(function (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'start' });
          var s = el.querySelector('summary');
          if (s) s.focus({ preventScroll: true });
        }.bind(null, item), 50);
        return;
      }
    }
  }

  ready(function () {
    var faq = document.querySelector('.prolex-faq');
    if (!faq) return;
    var items = faq.querySelectorAll('.prolex-faq__item');
    if (!items.length) return;
    var toast = makeToast();

    // Ensure each item has a stable id used as the hash anchor
    Array.prototype.forEach.call(items, function (item, idx) {
      if (!item.id) item.id = 'prolex-faq-q-' + (idx + 1) + '-item';
      var summary = item.querySelector('summary');
      if (!summary) return;

      // Add copy-link button (skip if already injected)
      if (!summary.querySelector('.prolex-faq__copy')) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'prolex-faq__copy';
        btn.setAttribute('aria-label', 'এই প্রশ্নের লিংক কপি করুন');
        btn.title = 'লিংক কপি করুন';
        btn.innerHTML =
          '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
          'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
          '<path d="M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.5 1.5"/>' +
          '<path d="M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.5-1.5"/>' +
          '</svg>';
        // Insert before the +/× icon so layout: [text] [copy] [icon]
        var icon = summary.querySelector('.prolex-faq__icon');
        if (icon) summary.insertBefore(btn, icon);
        else summary.appendChild(btn);

        btn.addEventListener('click', function (e) {
          // Stop the click from bubbling to <summary> (which would toggle)
          e.preventDefault();
          e.stopPropagation();
          var url = location.origin + location.pathname + '#' + item.id;
          copyText(url).then(function () {
            toast('লিংক কপি হয়েছে ✓');
            // Reflect the chosen item in the URL too
            history.replaceState(null, '', '#' + item.id);
          }, function () {
            toast('কপি করা যায়নি — নিজে কপি করুন: ' + url);
          });
        });
        // Keyboard: ensure Space/Enter don't also toggle the details
        btn.addEventListener('keydown', function (e) {
          if (e.key === ' ' || e.key === 'Enter') e.stopPropagation();
        });
      }

      // Update hash when opened (so deep link reflects current state)
      item.addEventListener('toggle', function () {
        if (item.open) {
          history.replaceState(null, '', '#' + item.id);
        }
      });
    });

    // Open the item referenced by initial hash
    openFromHash(items);

    // Respond to hash changes (e.g. user pastes a deep link in the address bar)
    window.addEventListener('hashchange', function () { openFromHash(items); });
  });
})();

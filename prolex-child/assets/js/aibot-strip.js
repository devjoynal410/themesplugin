/**
 * EPBD AI Bot — Reply Sanitizer (configurable)
 * Removes lines matching admin-configured patterns from bot replies inside
 * the tp-aibot chat panel. Patterns come from window.EPBD_AIBOT_STRIP.patterns
 * (Customizer → 🤖 EPBD AI Chatbot → "স্ট্রিপ প্যাটার্ন")。
 *
 * Each pattern is either:
 *   • a JS regex literal: /body/flags  → matched as RegExp against a line
 *   • plain text         → case-insensitive substring match against a line
 *
 * A "line" is the trimmed textContent of an <li> / <p>, or one line of a
 * \n-separated text node. If a line matches any pattern, that <li>/<p> is
 * removed; for raw text nodes, only the matching line is dropped.
 */
(function () {
  'use strict';

  var CFG = window.EPBD_AIBOT_STRIP || {};
  if (CFG.enabled === false) return;

  var raw = Array.isArray(CFG.patterns) ? CFG.patterns : [];
  var compiled = [];
  raw.forEach(function (p) {
    if (typeof p !== 'string' || !p) return;
    var m = p.match(/^\/(.+)\/([gimsuy]*)$/);
    if (m) {
      try { compiled.push(new RegExp(m[1], m[2] || 'i')); return; }
      catch (e) { /* fall through to substring */ }
    }
    // plain substring (case-insensitive)
    var esc = p.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    try { compiled.push(new RegExp(esc, 'i')); } catch (e) {}
  });
  if (!compiled.length) return;

  function lineMatches(text) {
    var t = String(text == null ? '' : text).trim();
    if (!t) return false;
    for (var i = 0; i < compiled.length; i++) {
      if (compiled[i].test(t)) return true;
    }
    return false;
  }

  function stripFromElement(root) {
    if (!root || root.nodeType !== 1) return;

    root.querySelectorAll('li').forEach(function (li) {
      if (lineMatches(li.textContent)) li.remove();
    });
    root.querySelectorAll('p').forEach(function (p) {
      if (lineMatches(p.textContent)) p.remove();
    });

    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(function (n) {
      if (!n.nodeValue || n.nodeValue.indexOf('\n') === -1) {
        // single-line text node — if it matches, blank it out
        if (lineMatches(n.nodeValue)) n.nodeValue = '';
        return;
      }
      var lines = n.nodeValue.split(/\r?\n/);
      var kept = lines.filter(function (line) { return !lineMatches(line); });
      if (kept.length !== lines.length) n.nodeValue = kept.join('\n');
    });
  }

  function scan(root) {
    var msgs = root.querySelectorAll(
      '.tp-aibot-msg--bot, .tp-aibot-bot, .aibot-msg-bot, .msg-bot, [data-role="assistant"], [data-role="bot"]'
    );
    if (msgs.length) {
      msgs.forEach(function (m) { stripFromElement(m); linkifyElement(m); });
    } else {
      stripFromElement(root);
      linkifyElement(root);
    }
  }

  function startObserver(panel) {
    scan(panel);
    var mo = new MutationObserver(function (muts) {
      for (var i = 0; i < muts.length; i++) {
        var m = muts[i];
        if (m.type === 'childList') {
          m.addedNodes.forEach(function (n) {
            if (n.nodeType === 1) { stripFromElement(n); linkifyElement(n); }
            else if (n.nodeType === 3 && n.parentNode) {
              stripFromElement(n.parentNode);
              linkifyElement(n.parentNode);
            }
          });
        } else if (m.type === 'characterData' && m.target && m.target.parentNode) {
          stripFromElement(m.target.parentNode);
          linkifyElement(m.target.parentNode);
        }
      }
    });
    mo.observe(panel, { childList: true, subtree: true, characterData: true });
  }

  /* ────────────── Markdown link rendering + dedupe ──────────────
     Bot replies often emit links as:
       [https://x](https://x) (https://x)
     The chatbot widget shows raw markdown because it doesn't render
     it. We post-process bot message text nodes:
       1. Replace [text](url) with a real <a> (text=url ⇒ show short URL).
       2. Drop trailing "(url)" that immediately follows the same URL.
       3. Auto-link bare http(s):// URLs that aren't already inside <a>.
     Skip nodes inside existing <a>/<code>/<pre>. */

  // Patterns operate on HTML-ESCAPED text (so brackets/parens are unchanged,
  // but & has become &amp; — anchors are built using the raw URL).
  var MD_LINK_RE  = /\[([^\]]+?)\]\((https?:\/\/[^\s)]+)\)/g;
  var BARE_URL_RE = /(^|[\s(>])(https?:\/\/[^\s<>"'()\[\]]+[^\s<>"'.,;:!?)\]])/g;

  function shouldSkip(node) {
    var p = node.parentNode;
    while (p && p.nodeType === 1) {
      var t = p.tagName;
      if (t === 'A' || t === 'CODE' || t === 'PRE' || t === 'TEXTAREA' || t === 'INPUT') return true;
      p = p.parentNode;
    }
    return false;
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c];
    });
  }

  function makeAnchorHTML(href, label) {
    var safeHref = href.replace(/"/g, '%22');
    return '<a class="epbd-aibot-link" href="' + escapeHtml(safeHref) +
      '" target="_blank" rel="nofollow noopener">' + escapeHtml(label) + '</a>';
  }

  function shortLabel(url) {
    try { return url.replace(/^https?:\/\//, '').replace(/\/$/, ''); }
    catch (e) { return url; }
  }

  function processText(raw) {
    // Quick reject if nothing link-like.
    if (raw.indexOf('http') === -1) return null;

    // 1) Escape first so any HTML-special chars in the source text are inert.
    var safe = escapeHtml(raw);
    var changed = false;

    // 2) [text](url) — operates on escaped text (brackets/parens untouched).
    safe = safe.replace(MD_LINK_RE, function (_, text, url) {
      changed = true;
      var label = (text === url) ? shortLabel(url) : text;
      return makeAnchorHTML(url, label);
    });

    // 3) Drop trailing "(url)" that immediately follows the same anchor.
    safe = safe.replace(/(<\/a>)\s*\((https?:\/\/[^\s)]+)\)/g, '$1');

    // 4) Bare URLs not already inside an <a>. Use a tag-aware split so we
    //    skip tag attribute regions.
    var parts = safe.split(/(<[^>]+>)/);
    for (var i = 0; i < parts.length; i++) {
      if (i % 2 === 1) continue; // tag — skip
      var seg = parts[i];
      if (seg.indexOf('http') === -1) continue;
      var replaced = seg.replace(BARE_URL_RE, function (m, lead, url) {
        changed = true;
        return lead + makeAnchorHTML(url, shortLabel(url));
      });
      parts[i] = replaced;
    }
    safe = parts.join('');

    return changed ? safe : null;
  }

  function linkifyElement(root) {
    if (!root || root.nodeType !== 1) return;
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
    var pending = [];
    while (walker.nextNode()) {
      var n = walker.currentNode;
      if (!n.nodeValue) continue;
      if (!MD_LINK_RE.test(n.nodeValue) && !/https?:\/\//.test(n.nodeValue)) {
        MD_LINK_RE.lastIndex = 0; continue;
      }
      MD_LINK_RE.lastIndex = 0;
      if (shouldSkip(n)) continue;
      pending.push(n);
    }
    pending.forEach(function (n) {
      var html = processText(n.nodeValue);
      if (html == null) return;
      var span = document.createElement('span');
      span.className = 'epbd-aibot-linkified';
      span.innerHTML = html;
      n.parentNode.replaceChild(span, n);
    });
  }

  function init() {
    var tryAttach = function () {
      var panel = document.getElementById('tp-aibot-panel')
        || document.querySelector('.tp-aibot-panel, #tp-aibot, .tp-aibot');
      if (panel && !panel.__epbdStripBound) {
        panel.__epbdStripBound = true;
        startObserver(panel);
      }
    };
    tryAttach();
    var docObs = new MutationObserver(tryAttach);
    docObs.observe(document.body, { childList: true, subtree: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

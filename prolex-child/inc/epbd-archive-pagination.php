<?php
/**
 * EPBD Archive Pagination (universal, CSP-safe)
 * @package Prolex_Child
 * @since   1.7.13
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_footer', 'epbd_archive_pagination_assets', 20 );

function epbd_archive_pagination_assets() {
    if ( is_admin() ) { return; }

    $css = '.epm-card.is-page-hidden{display:none !important}'
        . '.epm-pager{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.4rem;margin:2rem auto 0;font-family:"Hind Siliguri",system-ui,sans-serif}'
        . '.epm-pager[hidden]{display:none}'
        . '.epm-pager__btn{min-width:40px;height:40px;padding:0 .85rem;display:inline-flex;align-items:center;justify-content:center;border-radius:10px;border:1px solid rgba(255,255,255,.08);background:#11161f;color:#9aa3b2;font-size:.92rem;font-weight:600;cursor:pointer;transition:all .18s ease;font-family:inherit;text-decoration:none}'
        . '.epm-pager__btn:hover:not(:disabled):not(.is-current){border-color:rgba(249,115,22,.45);color:#e7eaf0;background:#161c27}'
        . '.epm-pager__btn:disabled{opacity:.4;cursor:not-allowed}'
        . '.epm-pager__btn.is-current{background:linear-gradient(135deg,#f97316,#fb923c);border-color:transparent;color:#fff;box-shadow:0 6px 18px -6px rgba(249,115,22,.55)}'
        . '.epm-pager__gap{padding:0 .35rem;color:#9aa3b2;user-select:none}'
        . '.epm-pager__info{flex-basis:100%;text-align:center;font-size:.82rem;color:#9aa3b2;margin-top:.4rem;order:99}';
    echo '<style id="epm-pager-css">' . $css . '</style>';

    $js = <<<'JS'
(function(){
  function init(root){
    var size = parseInt(root.getAttribute('data-page-size'), 10) || 0;
    if (!size) return;
    var grid = root.querySelector('.epm-grid, .epm-grid-el');
    if (!grid) return;
    if (grid.__epmPager) return; grid.__epmPager = true;
    var anchor = grid.parentNode.querySelector('.epm-empty, .epm-empty-el') || grid;
    var pager = document.createElement('nav');
    pager.className = 'epm-pager';
    pager.setAttribute('aria-label', 'Pagination');
    pager.hidden = true;
    anchor.parentNode.insertBefore(pager, anchor.nextSibling);
    var param = root.getAttribute('data-page-param') || 'pg';
    function readUrlPage(){
      try {
        var p = new URL(window.location.href).searchParams.get(param);
        var n = parseInt(p, 10);
        return (n && n > 0) ? n : 1;
      } catch(e){ return 1; }
    }
    function writeUrlPage(page, replace){
      try {
        var url = new URL(window.location.href);
        if (page <= 1) { url.searchParams.delete(param); }
        else { url.searchParams.set(param, String(page)); }
        var next = url.pathname + (url.searchParams.toString() ? '?' + url.searchParams.toString() : '') + url.hash;
        if (replace) { window.history.replaceState({}, '', next); }
        else { window.history.pushState({}, '', next); }
      } catch(e){}
    }
    var current = readUrlPage(), rendering = false, initialized = false, useReplace = true, obs = null;
    function visibleCards(){
      return Array.prototype.slice.call(grid.querySelectorAll('.epm-card')).filter(function(c){ return !c.classList.contains('is-hidden'); });
    }
    function render(){
      rendering = true;
      if (obs) { obs.disconnect(); }
      var vis = visibleCards();
      var totalPages = Math.max(1, Math.ceil(vis.length / size));
      if (current > totalPages) current = totalPages;
      if (current < 1) current = 1;
      var start = (current - 1) * size, end = start + size;
      var ordered = Array.prototype.slice.call(grid.querySelectorAll('.epm-card')).filter(function(c){ return !c.classList.contains('is-hidden'); });
      ordered.forEach(function(c, i){ c.classList.toggle('is-page-hidden', !(i >= start && i < end)); });
      grid.querySelectorAll('.epm-card.is-hidden').forEach(function(c){ c.classList.remove('is-page-hidden'); });
      buildPager(totalPages, vis.length);
      writeUrlPage(current, useReplace || !initialized);
      initialized = true;
      useReplace = true;
      if (obs) { obs.takeRecords(); obs.observe(grid, { attributes: true, attributeFilter: ['class'], subtree: true }); }
      rendering = false;
    }
    function btn(label, page, opts){
      opts = opts || {};
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'epm-pager__btn' + (opts.current ? ' is-current' : '');
      b.innerHTML = label;
      if (opts.disabled) b.disabled = true;
      if (opts.current) b.setAttribute('aria-current', 'page');
      if (!opts.disabled && !opts.current) {
        b.addEventListener('click', function(){
          current = page; useReplace = false; render();
          var top = grid.getBoundingClientRect().top + window.pageYOffset - 80;
          window.scrollTo({ top: top, behavior: 'smooth' });
        });
      }
      return b;
    }
    function gap(){ var s = document.createElement('span'); s.className = 'epm-pager__gap'; s.textContent = '…'; return s; }
    function buildPager(totalPages, totalVisible){
      pager.innerHTML = '';
      if (totalPages <= 1) { pager.hidden = true; return; }
      pager.hidden = false;
      pager.appendChild(btn('‹', current - 1, { disabled: current === 1 }));
      var pages = [1];
      for (var i = current - 1; i <= current + 1; i++) { if (i > 1 && i < totalPages) pages.push(i); }
      if (totalPages > 1) pages.push(totalPages);
      pages = pages.filter(function(v, i, a){ return a.indexOf(v) === i; }).sort(function(a,b){ return a-b; });
      var prev = 0;
      pages.forEach(function(p){
        if (prev && p - prev > 1) pager.appendChild(gap());
        pager.appendChild(btn(String(p), p, { current: p === current }));
        prev = p;
      });
      pager.appendChild(btn('›', current + 1, { disabled: current === totalPages }));
      var info = document.createElement('span');
      info.className = 'epm-pager__info';
      var s = (current - 1) * size + 1, e = Math.min(s + size - 1, totalVisible);
      info.textContent = 'পেজ ' + current + ' / ' + totalPages + ' · ' + s + '–' + e + ' (মোট ' + totalVisible + ')';
      pager.appendChild(info);
    }
    obs = new MutationObserver(function(){ if (rendering) return; current = 1; useReplace = true; render(); });
    obs.observe(grid, { attributes: true, attributeFilter: ['class'], subtree: true });
    window.addEventListener('popstate', function(){ current = readUrlPage(); render(); });
    render();
  }
  function boot(){ document.querySelectorAll('.epm-page[data-page-size]').forEach(init); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
JS;

    if ( function_exists( 'wp_print_inline_script_tag' ) ) {
        wp_print_inline_script_tag( $js, array( 'id' => 'epm-pager-js' ) );
    } else {
        echo '<script id="epm-pager-js">' . $js . '</script>';
    }
}
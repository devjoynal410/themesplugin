/* Lightweight scroll-reveal + hover lift. No deps. */
(function(){
  if (typeof window === 'undefined') return;
  var io = ('IntersectionObserver' in window) ? new IntersectionObserver(function(entries){
    entries.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add('is-visible'); io.unobserve(e.target);} });
  }, { threshold: 0.12 }) : null;
  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('[data-reveal]').forEach(function(el){
      el.classList.add('reveal');
      if (io) io.observe(el); else el.classList.add('is-visible');
    });
  });
})();

<?php
/** Shop archive — product grid */
get_header();

/* Collect all product_cat terms for filter chips (Theme / Plugin / Bundle / …) */
$pp_terms = get_terms( [
    'taxonomy'   => 'product_cat',
    'hide_empty' => true,
] );
$pp_search = isset( $_GET['pp_s'] ) ? sanitize_text_field( wp_unslash( $_GET['pp_s'] ) ) : '';
$pp_active = isset( $_GET['pp_type'] ) ? sanitize_title( wp_unslash( $_GET['pp_type'] ) ) : '';
$pp_sort   = isset( $_GET['pp_sort'] ) ? sanitize_key( wp_unslash( $_GET['pp_sort'] ) ) : 'popular';
global $wp_query;
$pp_total = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
$pp_total_bn = strtr( (string) $pp_total, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'] );
?>
<main class="prolex-home pp-shop">
    <section class="pp-shop__hero">
        <div class="pp-shop__hero-overlay" aria-hidden="true"></div>
        <div class="ph-container pp-shop__hero-inner">
            <p class="pp-shop__eyebrow">Shop</p>
            <h1 class="pp-shop__title">সব <span class="pp-shop__title-grad">প্রিমিয়াম প্রোডাক্ট</span></h1>
            <p class="pp-shop__sub"><?php echo esc_html( $pp_total_bn ); ?>টি প্রিমিয়াম WordPress থিম ও প্লাগইন — অরিজিনাল লাইসেন্সসহ।</p>
        </div>
    </section>
    <section class="ph-section pp-shop__body">
        <div class="ph-container">

            <!-- Search + Sort row -->
            <div class="pp-shop__tools" data-pp-shop>
                <div class="pp-shop__search">
                    <svg class="pp-shop__search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
                    <input type="search" id="pp-shop-search" data-pp-search
                        value="<?php echo esc_attr( $pp_search ); ?>"
                        placeholder="প্রোডাক্ট খুঁজুন..."
                        autocomplete="off">
                </div>
                <?php if ( $pp_search !== '' ) : ?>
                    <div class="pp-shop__active-search" data-pp-active-search>
                        <span class="pp-shop__active-label">সার্চ:</span>
                        <span class="pp-shop__active-term">“<?php echo esc_html( $pp_search ); ?>”</span>
                        <span class="pp-shop__active-count"><?php echo esc_html( $pp_total_bn ); ?>টি ফলাফল</span>
                        <a href="<?php echo esc_url( remove_query_arg( array( 'pp_s', 'paged' ), get_pagenum_link( 1 ) ) ); ?>"
                           class="pp-shop__active-clear" aria-label="সার্চ ক্লিয়ার করুন" title="ক্লিয়ার">×</a>
                    </div>
                <?php endif; ?>
                <div class="pp-shop__sort">
                    <svg class="pp-shop__sort-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 5H3"/><path d="M12 19H3"/><path d="M14 3v4"/><path d="M16 17v4"/><path d="M21 12h-9"/><path d="M21 19h-5"/><path d="M21 5h-7"/><path d="M8 10v4"/><path d="M8 12H3"/></svg>
                    <select data-pp-sort aria-label="Sort">
                        <option value="popular" <?php selected( $pp_sort, 'popular' ); ?>>পপুলার</option>
                        <option value="low" <?php selected( $pp_sort, 'low' ); ?>>দাম: কম থেকে বেশি</option>
                        <option value="high" <?php selected( $pp_sort, 'high' ); ?>>দাম: বেশি থেকে কম</option>
                    </select>
                </div>
            </div>

            <!-- Category chips -->
            <div class="pp-shop__chips" role="tablist" aria-label="Product type">
                <button type="button" class="pp-chip is-active" data-pp-filter="" role="tab" aria-selected="true">All</button>
                <?php if ( ! is_wp_error( $pp_terms ) && $pp_terms ) : foreach ( $pp_terms as $t ) : ?>
                    <button type="button" class="pp-chip<?php echo $pp_active === $t->slug ? ' is-active' : ''; ?>"
                        data-pp-filter="<?php echo esc_attr( $t->slug ); ?>"
                        role="tab" aria-selected="<?php echo $pp_active === $t->slug ? 'true' : 'false'; ?>">
                        <?php echo esc_html( $t->name ); ?>
                    </button>
                <?php endforeach; endif; ?>
            </div>
            <p class="pp-shop__empty" data-pp-empty hidden>কোনো প্রোডাক্ট পাওয়া যায়নি। অন্য কীওয়ার্ড ট্রাই করুন।</p>

            <?php if ( have_posts() ) : ?>
                <div class="pp-shop__grid" data-pp-grid>
                <?php while ( have_posts() ) : the_post();
                    $pid   = get_the_ID();
                    $price = prolex_get_price($pid);
                    $old   = prolex_get_old_price($pid);
                    $badge = prolex_get_badge($pid);
                    $cats  = get_the_terms($pid,'product_cat');
                    $cat_slugs = '';
                    $cat_name  = '';
                    if ( $cats && ! is_wp_error( $cats ) ) {
                        $cat_slugs = implode( ' ', wp_list_pluck( $cats, 'slug' ) );
                        $cat_name  = $cats[0]->name;
                    }
                    $feat_text = strtolower( wp_strip_all_tags( implode( ' ', (array) prolex_get_features( $pid ) ) ) );
                    $haystack  = strtolower( get_the_title() . ' ' . $cat_name . ' ' . $feat_text );
                    /* Deterministic gradient per product so colors look intentional, not random. */
                    $pp_grads = [
                        'linear-gradient(135deg,#3b82f6,#22d3ee)',
                        'linear-gradient(135deg,#06b6d4,#3b82f6)',
                        'linear-gradient(135deg,#ec4899,#f43f5e)',
                        'linear-gradient(135deg,#10b981,#22d3ee)',
                        'linear-gradient(135deg,#a855f7,#ec4899)',
                        'linear-gradient(135deg,#22d3ee,#10b981)',
                        'linear-gradient(135deg,#f97316,#f43f5e)',
                        'linear-gradient(135deg,#6366f1,#a855f7)',
                    ];
                    $pp_grad = $pp_grads[ $pid % count( $pp_grads ) ];
                ?>
                    <article class="pp-pcard" data-pp-card
                        data-cats="<?php echo esc_attr( $cat_slugs ); ?>"
                        data-text="<?php echo esc_attr( $haystack ); ?>"
                        data-price="<?php echo esc_attr( $price ); ?>"
                        data-href="<?php echo esc_url( get_permalink() ); ?>"
                        tabindex="-1">
                        <a href="<?php the_permalink(); ?>" class="pp-pcard__media" style="background:<?php echo esc_attr( $pp_grad ); ?>">
                            <?php if ($badge): ?><span class="pp-pcard__badge"><?php echo esc_html($badge); ?></span><?php endif; ?>
                            <?php if (has_post_thumbnail()): ?>
                                <?php the_post_thumbnail('large', [ 'class' => 'pp-pcard__img', 'loading' => 'lazy', 'decoding' => 'async' ]); ?>
                            <?php else: ?>
                                <span class="pp-pcard__placeholder"><?php echo esc_html(mb_substr(get_the_title(),0,2,'UTF-8')); ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="pp-pcard__body">
                            <?php if ( $cat_name ): ?><p class="pp-pcard__cat"><?php echo esc_html( strtoupper( $cat_name ) ); ?></p><?php endif; ?>
                            <h3 class="pp-pcard__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                            <div class="pp-pcard__foot">
                                <?php if ($price): ?>
                                    <p class="pp-pcard__price"><?php echo esc_html( prolex_format_price($price) ); ?><?php if ($old): ?> <s><?php echo esc_html( prolex_format_price($old) ); ?></s><?php endif; ?></p>
                                <?php else: ?>
                                    <span></span>
                                <?php endif; ?>
                                <a href="<?php echo esc_url(prolex_get_buy_url($pid)); ?>" class="pp-pcard__cta">কিনুন <span aria-hidden="true">→</span></a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
                </div>
                <div class="ph-pagination"><?php the_posts_pagination(['mid_size'=>2]); ?></div>
            <?php else: ?>
                <div class="ph-empty">
                    <p>এখনো কোনো প্রোডাক্ট যোগ করা হয়নি।</p>
                    <p class="ph-head__sub">Admin Panel → Products → Add New থেকে প্রোডাক্ট যোগ করুন।</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<script>
(function(){
    var root = document.querySelector('[data-pp-shop]'); if(!root) return;
    var body = document.querySelector('.pp-shop__body') || document;
    var grid = body.querySelector('[data-pp-grid]');
    var input = root.querySelector('[data-pp-search]');
    var sortSel = root.querySelector('[data-pp-sort]');
    var emptyMsg = body.querySelector('[data-pp-empty]');
    var chips = root.parentNode.querySelectorAll('[data-pp-filter]');
    var cards = grid ? grid.querySelectorAll('[data-pp-card]') : [];
    var active = '';
    var sort = sortSel ? sortSel.value : 'popular';
    var originalOrder = Array.prototype.slice.call(cards);
    var initialQ = (input.value || '').trim().toLowerCase();
    var debounceT = null;
    var lastQuery = initialQ;
    var inflight = null; // AbortController for in-flight fetch
    /** Build the target URL for a given search query, resetting to page 1. */
    function buildUrl(q){
        try {
            var url = new URL(window.location.href);
            url.pathname = url.pathname.replace(/\/page\/\d+\/?$/, '/');
            if(q) url.searchParams.set('pp_s', q); else url.searchParams.delete('pp_s');
            url.searchParams.delete('paged');
            if(active) url.searchParams.set('pp_type', active); else url.searchParams.delete('pp_type');
            if(sort && sort !== 'popular') url.searchParams.set('pp_sort', sort); else url.searchParams.delete('pp_sort');
            return url.toString();
        } catch(e){ return null; }
    }
    function apply(){
        var q = (input.value || '').trim().toLowerCase();
        var shown = 0;
        cards.forEach(function(c){
            var cats = (c.getAttribute('data-cats') || '').toLowerCase();
            var txt  = (c.getAttribute('data-text') || '');
            var typeOk = !active || cats.split(' ').indexOf(active) !== -1;
            var qOk = !q || txt.indexOf(q) !== -1;
            var ok = typeOk && qOk;
            c.style.display = ok ? '' : 'none';
            if(ok) shown++;
        });
        var arr = originalOrder.slice();
        if (sort === 'low' || sort === 'high') {
            arr.sort(function(a,b){
                var pa = parseInt(a.getAttribute('data-price')||'0',10);
                var pb = parseInt(b.getAttribute('data-price')||'0',10);
                return sort === 'low' ? pa - pb : pb - pa;
            });
            if (grid) arr.forEach(function(c){ grid.appendChild(c); });
        } else {
            if (grid) originalOrder.forEach(function(c){ grid.appendChild(c); });
        }
        if (emptyMsg) emptyMsg.hidden = shown > 0;
    }
    /**
     * AJAX live search — fetch the target URL, swap grid + pagination + the
     * active-search chip, then pushState so the URL reflects current results.
     * Re-queries grid/cards/emptyMsg refs after each swap. Aborts any
     * in-flight request so only the latest keystroke wins.
     */
    function ajaxSearch(q, opts){
        opts = opts || {};
        var url = buildUrl(q); if (!url) return;
        if (inflight) { try { inflight.abort(); } catch(_){} }
        inflight = (typeof AbortController !== 'undefined') ? new AbortController() : null;
        var section = document.querySelector('.pp-shop__body') || body;
        section.setAttribute('aria-busy', 'true');
        section.classList.add('is-loading');
        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' },
            signal: inflight ? inflight.signal : undefined
        })
        .then(function(r){ return r.text(); })
        .then(function(html){
            var doc = new DOMParser().parseFromString(html, 'text/html');
            // grid
            var newGrid = doc.querySelector('[data-pp-grid]');
            var oldGrid = document.querySelector('[data-pp-grid]');
            if (newGrid && oldGrid) {
                oldGrid.innerHTML = newGrid.innerHTML;
                grid = oldGrid;
            } else if (newGrid && !oldGrid) {
                // previous state had zero results — recreate grid before the empty message
                var holder = document.querySelector('.pp-shop__body .ph-container') || section;
                holder.appendChild(newGrid);
                grid = newGrid;
            } else if (!newGrid && oldGrid) {
                oldGrid.innerHTML = '';
            }
            cards = grid ? grid.querySelectorAll('[data-pp-card]') : [];
            originalOrder = Array.prototype.slice.call(cards);
            // pagination
            var newPag = doc.querySelector('.ph-pagination');
            var curPag = document.querySelector('.ph-pagination');
            if (newPag && curPag) curPag.innerHTML = newPag.innerHTML;
            else if (newPag && !curPag && grid && grid.parentNode) grid.parentNode.appendChild(newPag);
            else if (!newPag && curPag) curPag.innerHTML = '';
            // active-search chip (lives in tools row, outside grid)
            var newChip = doc.querySelector('[data-pp-active-search]');
            var curChip = document.querySelector('[data-pp-active-search]');
            if (newChip && curChip) {
                curChip.replaceWith(newChip.cloneNode(true));
            } else if (newChip && !curChip) {
                var sortBox = root.querySelector('.pp-shop__sort');
                if (sortBox) sortBox.parentNode.insertBefore(newChip.cloneNode(true), sortBox);
                else root.appendChild(newChip.cloneNode(true));
            } else if (!newChip && curChip) {
                curChip.remove();
            }
            // empty-state copy from server
            var newEmpty = doc.querySelector('[data-pp-empty]');
            emptyMsg = document.querySelector('[data-pp-empty]');
            if (newEmpty && emptyMsg) emptyMsg.textContent = newEmpty.textContent;
            // total count is inside .pp-shop__sub — refresh subtitle too
            var newSub = doc.querySelector('.pp-shop__sub');
            var curSub = document.querySelector('.pp-shop__sub');
            if (newSub && curSub) curSub.innerHTML = newSub.innerHTML;
            if (!opts.skipPush) {
                try { window.history.pushState({ ppQ: q }, '', url); } catch(_){}
            }
            apply();
            lastQuery = q;
        })
        .catch(function(err){ if (err && err.name === 'AbortError') return; })
        .finally(function(){
            section.removeAttribute('aria-busy');
            section.classList.remove('is-loading');
            inflight = null;
        });
    }
    input.addEventListener('input', function(){
        apply(); // instant in-page hide
        var q = (input.value || '').trim().toLowerCase();
        if (q === lastQuery) return;
        if (debounceT) clearTimeout(debounceT);
        debounceT = setTimeout(function(){ ajaxSearch(q); }, 280);
    });
    input.addEventListener('keydown', function(e){
        if (e.key === 'Enter') {
            e.preventDefault();
            if (debounceT) clearTimeout(debounceT);
            ajaxSearch((input.value || '').trim().toLowerCase());
        }
        if (e.key === 'Escape') {
            if (!input.value && !(new URL(window.location.href)).searchParams.get('pp_s')) return;
            e.preventDefault();
            if (debounceT) { clearTimeout(debounceT); debounceT = null; }
            input.value = '';
            ajaxSearch('');
        }
        if (e.key === 'ArrowDown') {
            var first = visibleCards()[0];
            if (first) { e.preventDefault(); focusCard(first); }
        }
    });
    if (sortSel) sortSel.addEventListener('change', function(){ sort = sortSel.value; apply(); });
    chips.forEach(function(ch){
        ch.addEventListener('click', function(){
            active = ch.getAttribute('data-pp-filter') || '';
            chips.forEach(function(x){ x.classList.toggle('is-active', x===ch); x.setAttribute('aria-selected', x===ch ? 'true' : 'false'); });
            apply();
        });
    });
    // initial sync
    apply();

    /** Delegated handler — clear (×) chip works even after AJAX re-renders. */
    document.addEventListener('click', function(e){
        var btn = e.target && e.target.closest && e.target.closest('[data-pp-active-search] .pp-shop__active-clear');
        if (!btn) return;
            e.preventDefault();
            if (debounceT) { clearTimeout(debounceT); debounceT = null; }
            input.value = '';
            input.focus();
        ajaxSearch('');
        });

    /** Back/forward — re-sync input + results to the URL. */
    window.addEventListener('popstate', function(){
        try {
            var u = new URL(window.location.href);
            var q = (u.searchParams.get('pp_s') || '').trim().toLowerCase();
            input.value = q;
            ajaxSearch(q, { skipPush: true });
        } catch(_){}
    });

    /**
     * Keyboard navigation across result cards.
     * Arrow keys move focus between visible cards (grid is responsive; we
     * navigate in DOM order — Right/Down = next, Left/Up = previous).
     * Up from the first card returns focus to the search input.
     * Enter on a focused card opens its product page.
     * Esc on a focused card returns focus to the search input.
     */
    function visibleCards(){
        return Array.prototype.filter.call(
            (grid ? grid.querySelectorAll('[data-pp-card]') : []),
            function(c){ return c.offsetParent !== null; }
        );
    }
    /**
     * Focus a card and bring it into view, throttled to avoid jitter when
     * Arrow keys are held or pressed rapidly:
     *   - Focus moves immediately (navigation stays responsive).
     *   - If the previous scroll happened <140ms ago, use 'auto' (instant)
     *     so each intermediate card stays visible without queuing smooth
     *     animations on top of each other.
     *   - A trailing 160ms timer fires one final smooth scroll to whatever
     *     card is focused after the burst ends — feels polished, no jitter.
     *   - Respects prefers-reduced-motion: reduce.
     */
    var _lastScroll = 0, _scrollTimer = null, _pendingCard = null;
    var _reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    function _doScroll(c, behavior){
        if (!c || !c.isConnected) return;
        try { c.scrollIntoView({ behavior: behavior, block: 'nearest', inline: 'nearest' }); }
        catch(_) { c.scrollIntoView(false); }
        _lastScroll = Date.now();
    }
    function focusCard(c){
        if (!c) return;
        c.focus({ preventScroll: true });
        _pendingCard = c;
        if (_reduceMotion) { _doScroll(c, 'auto'); return; }
        var since = Date.now() - _lastScroll;
        if (since < 140) {
            _doScroll(c, 'auto'); // rapid press → instant, no smooth jitter
        } else {
            _doScroll(c, 'smooth');
        }
        // Trailing smooth scroll once the burst settles.
        if (_scrollTimer) clearTimeout(_scrollTimer);
        _scrollTimer = setTimeout(function(){
            _scrollTimer = null;
            var target = _pendingCard;
            if (!target || !target.isConnected) return;
            // Only re-scroll if not fully in view
            var r = target.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight;
            if (r.top < 8 || r.bottom > vh - 8) _doScroll(target, 'smooth');
        }, 160);
    }
    document.addEventListener('keydown', function(e){
        var card = e.target && e.target.closest && e.target.closest('[data-pp-card]');
        if (!card) return;
        var list = visibleCards();
        var idx = list.indexOf(card);
        if (idx === -1) return;
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
            e.preventDefault();
            var nxt = list[Math.min(list.length - 1, idx + 1)];
            if (nxt) focusCard(nxt);
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (idx === 0) { input.focus(); input.select(); return; }
            focusCard(list[idx - 1]);
        } else if (e.key === 'Home') {
            e.preventDefault();
            if (list[0]) focusCard(list[0]);
        } else if (e.key === 'End') {
            e.preventDefault();
            if (list[list.length - 1]) focusCard(list[list.length - 1]);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            var href = card.getAttribute('data-href');
            if (href) {
                if (e.ctrlKey || e.metaKey) window.open(href, '_blank', 'noopener');
                else window.location.href = href;
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            input.focus();
            input.select();
        }
    });
    /** Make cards keyboard-focusable even on AJAX-swapped DOM. */
    function ensureCardFocusable(){
        if (!grid) return;
        grid.querySelectorAll('[data-pp-card]').forEach(function(c){
            if (!c.hasAttribute('tabindex')) c.setAttribute('tabindex', '-1');
            if (!c.hasAttribute('data-href')) {
                var a = c.querySelector('.pp-pcard__title a, a.pp-pcard__media');
                if (a) c.setAttribute('data-href', a.getAttribute('href'));
            }
        });
    }
    ensureCardFocusable();
    // Run after every AJAX swap by hooking into apply()
    var _apply = apply;
    apply = function(){ _apply(); ensureCardFocusable(); };
})();
</script>
<?php get_footer();

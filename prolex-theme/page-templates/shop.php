<?php
/** Template Name: Shop */
get_header();

$q = new WP_Query([
    'post_type'      => 'prolex_product',
    'posts_per_page' => -1,
    'orderby'        => 'menu_order date',
    'order'          => 'ASC',
]);

// Build category counts
$cat_counts = [];
$badges_set = [];
$max_price  = 0;
$products   = [];
if ($q->have_posts()) {
    foreach ($q->posts as $pp) {
        $pid    = $pp->ID;
        $price  = (int) prolex_get_price($pid);
        $old    = (int) prolex_get_old_price($pid);
        $badge  = (string) prolex_get_badge($pid);
        $terms  = wp_get_object_terms($pid, 'product_cat', ['fields' => 'names']);
        $terms  = is_wp_error($terms) ? [] : $terms;
        foreach ($terms as $t) $cat_counts[$t] = ($cat_counts[$t] ?? 0) + 1;
        if ($badge !== '') $badges_set[$badge] = true;
        if ($price > $max_price) $max_price = $price;
        $products[] = compact('pp','pid','price','old','badge','terms');
    }
}
ksort($cat_counts);
$badges = array_keys($badges_set);
sort($badges);
$max_price = $max_price > 0 ? (int) (ceil($max_price / 100) * 100) : 10000;
?>
<main class="prolex-home shop-page">
    <section class="ph-hero ph-hero--compact">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-hero__inner">
            <span class="ph-eyebrow"><span class="ph-dot"></span>Shop</span>
            <h1 class="ph-hero__title"><span class="ph-gradient">সব প্রিমিয়াম প্রোডাক্ট</span></h1>
            <p class="ph-hero__sub"><?php echo esc_html($q->found_posts); ?>টি প্রিমিয়াম WordPress থিম ও প্লাগইন — অরিজিনাল লাইসেন্সসহ।</p>
        </div>
    </section>

    <section class="ph-section ph-shop">
        <div class="ph-container">
        <?php if (empty($products)): ?>
            <div class="ph-empty"><p>প্রোডাক্ট লোড হচ্ছে — অ্যাডমিন ড্যাশবোর্ডে একবার ক্লিক করলে অটোমেটিক যোগ হয়ে যাবে।</p></div>
        <?php else: ?>

            <div class="ph-shop-layout">
                <!-- Mobile filter trigger -->
                <button type="button" class="ph-shop-filter-toggle" id="ph-shop-filter-open" aria-controls="ph-shop-sidebar" aria-expanded="false">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M6 12h12M10 18h4"/></svg>
                    ফিল্টার
                </button>

                <!-- SIDEBAR -->
                <aside class="ph-shop-sidebar" id="ph-shop-sidebar" aria-label="Product filters">
                    <div class="ph-shop-sidebar__head">
                        <h2>ফিল্টার</h2>
                        <button type="button" class="ph-shop-sidebar__close" id="ph-shop-filter-close" aria-label="Close">×</button>
                    </div>

                    <div class="ph-filter">
                        <h3 class="ph-filter__title">সার্চ</h3>
                        <div class="ph-search">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input id="ph-shop-search" type="search" placeholder="প্রোডাক্ট খুঁজুন...">
                        </div>
                    </div>

                    <div class="ph-filter">
                        <h3 class="ph-filter__title">ক্যাটেগরি</h3>
                        <ul class="ph-filter__list" id="ph-filter-cats">
                            <?php foreach ($cat_counts as $name => $count): ?>
                                <li>
                                    <label class="ph-check">
                                        <input type="checkbox" value="<?php echo esc_attr($name); ?>" data-filter="cat">
                                        <span class="ph-check__box"></span>
                                        <span class="ph-check__label"><?php echo esc_html($name); ?></span>
                                        <span class="ph-check__count"><?php echo (int) $count; ?></span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="ph-filter">
                        <h3 class="ph-filter__title">দাম (BDT)</h3>
                        <div class="ph-price-range" data-min="0" data-max="<?php echo esc_attr($max_price); ?>">
                            <div class="ph-price-range__track">
                                <div class="ph-price-range__fill" id="ph-price-fill"></div>
                                <input type="range" id="ph-price-min" min="0" max="<?php echo esc_attr($max_price); ?>" value="0" step="100">
                                <input type="range" id="ph-price-max" min="0" max="<?php echo esc_attr($max_price); ?>" value="<?php echo esc_attr($max_price); ?>" step="100">
                            </div>
                            <div class="ph-price-range__values">
                                <span>৳<span id="ph-price-min-v">0</span></span>
                                <span>৳<span id="ph-price-max-v"><?php echo esc_html(number_format($max_price)); ?></span></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($badges)): ?>
                    <div class="ph-filter">
                        <h3 class="ph-filter__title">ব্যাজ</h3>
                        <ul class="ph-filter__list" id="ph-filter-badges">
                            <?php foreach ($badges as $b): ?>
                                <li>
                                    <label class="ph-check">
                                        <input type="checkbox" value="<?php echo esc_attr($b); ?>" data-filter="badge">
                                        <span class="ph-check__box"></span>
                                        <span class="ph-check__label"><?php echo esc_html($b); ?></span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <div class="ph-filter">
                        <label class="ph-check ph-check--toggle">
                            <input type="checkbox" id="ph-filter-sale" data-filter="sale">
                            <span class="ph-check__box"></span>
                            <span class="ph-check__label">শুধু সেল-এ থাকা পণ্য</span>
                        </label>
                    </div>

                    <button type="button" class="ph-btn ph-btn--ghost ph-btn--block" id="ph-filter-reset">সব ফিল্টার রিসেট</button>
                </aside>

                <!-- MAIN -->
                <div class="ph-shop-main">
                    <div class="ph-shop-toolbar">
                        <div class="ph-shop-count">দেখানো হচ্ছে <strong id="ph-shop-shown"><?php echo (int) count($products); ?></strong> / <?php echo (int) count($products); ?> টি প্রোডাক্ট</div>
                        <div class="ph-shop-toolbar__right">
                            <select id="ph-shop-sort" class="ph-select">
                                <option value="popular">পপুলার</option>
                                <option value="asc">দাম: কম থেকে বেশি</option>
                                <option value="desc">দাম: বেশি থেকে কম</option>
                                <option value="az">নাম: A → Z</option>
                            </select>
                            <div class="ph-view-toggle" role="tablist" aria-label="View mode">
                                <button type="button" class="ph-view-btn is-active" data-view="grid" aria-label="Grid">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                                </button>
                                <button type="button" class="ph-view-btn" data-view="list" aria-label="List">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><rect x="3" y="4" width="18" height="3" rx="1"/><rect x="3" y="10.5" width="18" height="3" rx="1"/><rect x="3" y="17" width="18" height="3" rx="1"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="ph-active-filters" id="ph-active-filters" hidden></div>

                    <div class="ph-grid ph-grid--shop" id="ph-shop-grid">
                        <?php foreach ($products as $row):
                            $pp = $row['pp']; $pid = $row['pid']; setup_postdata($pp);
                            $price = $row['price']; $old = $row['old']; $badge = $row['badge'];
                            $buy   = prolex_get_buy_url($pid);
                            $cat   = $row['terms'] ? $row['terms'][0] : '';
                            $cats_attr = implode('|', array_map('mb_strtolower', $row['terms']));
                        ?>
                            <article class="ph-card"
                                data-name="<?php echo esc_attr(mb_strtolower(get_the_title($pid))); ?>"
                                data-cats="<?php echo esc_attr($cats_attr); ?>"
                                data-cat="<?php echo esc_attr($cat); ?>"
                                data-badge="<?php echo esc_attr($badge); ?>"
                                data-price="<?php echo esc_attr($price); ?>"
                                data-old="<?php echo esc_attr($old); ?>">
                                <?php if ($badge): ?><span class="ph-badge"><?php echo esc_html($badge); ?></span><?php endif; ?>
                                <div class="ph-card__thumb-img">
                                    <?php if (has_post_thumbnail($pid)) {
                                        echo get_the_post_thumbnail($pid, 'large', ['loading'=>'lazy','alt'=>get_the_title($pid)]);
                                    } else { ?>
                                        <span class="ph-card__thumb-name"><?php echo esc_html(get_the_title($pid)); ?></span>
                                    <?php } ?>
                                </div>
                                <div class="ph-card__body">
                                    <?php if ($cat): ?><p class="ph-card__cat"><?php echo esc_html($cat); ?></p><?php endif; ?>
                                    <h3 class="ph-card__title"><a href="<?php echo esc_url(get_permalink($pid)); ?>"><?php echo esc_html(get_the_title($pid)); ?></a></h3>
                                    <?php if ($price): ?>
                                    <div class="ph-card__price">
                                        <strong><?php echo esc_html( prolex_format_price($price) ); ?></strong>
                                        <?php if ($old): ?><s><?php echo esc_html( prolex_format_price($old) ); ?></s><?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url($buy); ?>" target="_blank" rel="noopener" class="ph-btn ph-btn--primary ph-btn--block">কিনুন</a>
                                </div>
                            </article>
                        <?php endforeach; wp_reset_postdata(); ?>
                    </div>
                    <div id="ph-shop-empty" class="ph-empty" style="display:none;">
                        <p>কোনো প্রোডাক্ট পাওয়া যায়নি।</p>
                        <button type="button" class="ph-btn ph-btn--primary" onclick="document.getElementById('ph-filter-reset').click()">ফিল্টার রিসেট</button>
                    </div>
                </div>
            </div>

        <?php endif; ?>
        </div>
    </section>
</main>

<style>
.ph-hero--compact{padding:80px 0 32px}
.ph-shop .ph-section{padding-top:0}
.ph-shop-layout{display:grid;grid-template-columns:280px 1fr;gap:28px;align-items:flex-start}
@media (max-width:960px){.ph-shop-layout{grid-template-columns:1fr}}

/* Sidebar */
.ph-shop-sidebar{position:sticky;top:90px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:18px;max-height:calc(100vh - 110px);overflow-y:auto;scrollbar-width:thin}
.ph-shop-sidebar::-webkit-scrollbar{width:6px}
.ph-shop-sidebar::-webkit-scrollbar-thumb{background:rgba(255,255,255,.12);border-radius:3px}
.ph-shop-sidebar__head{display:none;align-items:center;justify-content:space-between}
.ph-shop-sidebar__head h2{margin:0;font-size:18px}
.ph-shop-sidebar__close{background:none;border:none;color:#fff;font-size:28px;line-height:1;cursor:pointer}
.ph-filter{display:flex;flex-direction:column;gap:10px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.06)}
.ph-filter:last-of-type{border-bottom:none;padding-bottom:0}
.ph-filter__title{margin:0;font-size:14px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#e5ecf7}
.ph-filter__list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:6px;max-height:240px;overflow-y:auto;scrollbar-width:thin}
.ph-filter__list::-webkit-scrollbar{width:4px}
.ph-filter__list::-webkit-scrollbar-thumb{background:rgba(255,255,255,.1);border-radius:2px}

.ph-check{display:flex;align-items:center;gap:10px;cursor:pointer;padding:6px 8px;border-radius:8px;transition:background .15s;color:#cfd6e4;font-size:14px}
.ph-check:hover{background:rgba(255,255,255,.04);color:#fff}
.ph-check input{position:absolute;opacity:0;pointer-events:none}
.ph-check__box{width:18px;height:18px;border:1.5px solid rgba(255,255,255,.25);border-radius:5px;flex-shrink:0;position:relative;transition:all .15s;background:rgba(255,255,255,.02)}
.ph-check input:checked + .ph-check__box{background:linear-gradient(135deg,#3b82f6,#8b5cf6);border-color:transparent}
.ph-check input:checked + .ph-check__box::after{content:"";position:absolute;left:5px;top:1.5px;width:5px;height:10px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
.ph-check__label{flex:1}
.ph-check__count{font-size:12px;color:rgba(255,255,255,.45);background:rgba(255,255,255,.05);padding:2px 8px;border-radius:10px}

/* Price slider */
.ph-price-range{padding:8px 4px 0}
.ph-price-range__track{position:relative;height:32px}
.ph-price-range__track::before{content:"";position:absolute;left:0;right:0;top:14px;height:4px;background:rgba(255,255,255,.08);border-radius:2px}
.ph-price-range__fill{position:absolute;top:14px;height:4px;background:linear-gradient(90deg,#3b82f6,#8b5cf6);border-radius:2px;pointer-events:none}
.ph-price-range input[type=range]{position:absolute;top:0;left:0;width:100%;height:32px;-webkit-appearance:none;appearance:none;background:transparent;pointer-events:none;margin:0}
.ph-price-range input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;appearance:none;width:18px;height:18px;border-radius:50%;background:#fff;border:2px solid #3b82f6;cursor:pointer;pointer-events:auto;box-shadow:0 2px 6px rgba(0,0,0,.3);position:relative;z-index:2}
.ph-price-range input[type=range]::-moz-range-thumb{width:18px;height:18px;border-radius:50%;background:#fff;border:2px solid #3b82f6;cursor:pointer;pointer-events:auto;box-shadow:0 2px 6px rgba(0,0,0,.3)}
.ph-price-range input[type=range]::-webkit-slider-runnable-track{background:transparent;border:none}
.ph-price-range__values{display:flex;justify-content:space-between;margin-top:12px;font-size:13px;color:#cfd6e4;font-weight:600}

/* Main */
.ph-shop-main{min-width:0}
.ph-shop-toolbar{display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:16px;padding:14px 16px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:12px}
.ph-shop-count{color:#cfd6e4;font-size:14px}
.ph-shop-count strong{color:#fff}
.ph-shop-toolbar__right{display:flex;gap:10px;align-items:center}
.ph-select{padding:10px 14px;border-radius:10px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.04);color:#fff;font:inherit;cursor:pointer;outline:none}
.ph-view-toggle{display:flex;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:10px;overflow:hidden}
.ph-view-btn{padding:8px 12px;background:none;border:none;color:rgba(255,255,255,.5);cursor:pointer;display:flex;align-items:center;transition:all .15s}
.ph-view-btn:hover{color:#fff}
.ph-view-btn.is-active{background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff}

/* Search input (inside sidebar) */
.ph-shop-sidebar .ph-search{position:relative}
.ph-shop-sidebar .ph-search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:rgba(255,255,255,.5)}
.ph-shop-sidebar .ph-search input{width:100%;padding:10px 12px 10px 36px;border-radius:10px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.04);color:#fff;font:inherit;outline:none;box-sizing:border-box}
.ph-shop-sidebar .ph-search input:focus{border-color:rgba(80,140,255,.5)}

/* Active filters */
.ph-active-filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
.ph-active-chip{display:inline-flex;align-items:center;gap:6px;background:rgba(80,140,255,.12);border:1px solid rgba(80,140,255,.35);color:#fff;padding:5px 10px;border-radius:999px;font-size:12px}
.ph-active-chip button{background:none;border:none;color:#fff;cursor:pointer;font-size:16px;line-height:1;padding:0 0 0 2px}
.ph-active-chip--clear{background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.4);cursor:pointer}

/* Grid */
.ph-grid--shop{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px}
.ph-grid--shop .ph-card{display:flex;flex-direction:column}
.ph-grid--shop .ph-card__body{display:flex;flex-direction:column;gap:6px;flex:1;padding-top:10px}
.ph-grid--shop .ph-card__body .ph-btn{margin-top:auto}

/* List view */
.ph-grid--list{display:flex;flex-direction:column;gap:14px}
.ph-grid--list .ph-card{display:grid;grid-template-columns:180px 1fr;gap:18px;padding:14px}
.ph-grid--list .ph-card__thumb-img{aspect-ratio:1/1;margin:0}
.ph-grid--list .ph-card__body{padding-top:0}
@media (max-width:560px){.ph-grid--list .ph-card{grid-template-columns:1fr}}

/* Filter toggle (mobile) */
.ph-shop-filter-toggle{display:none;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.04);color:#fff;font:inherit;cursor:pointer;margin-bottom:14px;width:100%;justify-content:center}
@media (max-width:960px){
    .ph-shop-filter-toggle{display:flex}
    .ph-shop-sidebar{position:fixed;top:0;left:-100%;height:100vh;max-height:none;width:85%;max-width:340px;z-index:9999;border-radius:0;transition:left .25s ease;background:#0b1224}
    .ph-shop-sidebar.is-open{left:0;box-shadow:0 0 40px rgba(0,0,0,.5)}
    .ph-shop-sidebar__head{display:flex}
    body.ph-shop-drawer-open{overflow:hidden}
    body.ph-shop-drawer-open::after{content:"";position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9998}
}
</style>

<script>
(function(){
  var grid=document.getElementById('ph-shop-grid'); if(!grid)return;
  var cards=Array.from(grid.querySelectorAll('.ph-card'));
  var initial=cards.slice();
  var search=document.getElementById('ph-shop-search');
  var sortSel=document.getElementById('ph-shop-sort');
  var emptyEl=document.getElementById('ph-shop-empty');
  var shownEl=document.getElementById('ph-shop-shown');
  var activeWrap=document.getElementById('ph-active-filters');
  var pMin=document.getElementById('ph-price-min'),pMax=document.getElementById('ph-price-max');
  var pMinV=document.getElementById('ph-price-min-v'),pMaxV=document.getElementById('ph-price-max-v');
  var pFill=document.getElementById('ph-price-fill');
  var saleEl=document.getElementById('ph-filter-sale');
  var maxP=parseInt(pMax.max,10)||10000;

  function getChecked(sel){return Array.from(document.querySelectorAll(sel+' input:checked')).map(function(i){return i.value})}

  function fmt(n){return Number(n).toLocaleString('en-IN')}

  function updateFill(){
    var a=parseInt(pMin.value,10),b=parseInt(pMax.value,10);
    if(a>b){var t=a;a=b;b=t;pMin.value=a;pMax.value=b;}
    pFill.style.left=(a/maxP*100)+'%';
    pFill.style.right=(100 - b/maxP*100)+'%';
    pMinV.textContent=fmt(a); pMaxV.textContent=fmt(b);
  }

  function renderActive(state){
    if(!activeWrap)return;
    activeWrap.innerHTML='';
    var bits=[];
    state.cats.forEach(function(c){bits.push({type:'cat',v:c,label:c})});
    state.badges.forEach(function(b){bits.push({type:'badge',v:b,label:b})});
    if(state.sale)bits.push({type:'sale',v:'1',label:'সেল-এ থাকা পণ্য'});
    if(state.pMin>0||state.pMax<maxP)bits.push({type:'price',v:'1',label:'৳'+fmt(state.pMin)+' - ৳'+fmt(state.pMax)});
    if(state.q)bits.push({type:'q',v:'1',label:'"'+state.q+'"'});
    if(!bits.length){activeWrap.hidden=true;return;}
    activeWrap.hidden=false;
    bits.forEach(function(b){
      var chip=document.createElement('span'); chip.className='ph-active-chip';
      chip.innerHTML='<span></span><button type="button" aria-label="Remove">×</button>';
      chip.firstChild.textContent=b.label;
      chip.querySelector('button').addEventListener('click',function(){
        if(b.type==='cat'){var i=document.querySelector('#ph-filter-cats input[value="'+CSS.escape(b.v)+'"]');if(i){i.checked=false}}
        else if(b.type==='badge'){var i=document.querySelector('#ph-filter-badges input[value="'+CSS.escape(b.v)+'"]');if(i){i.checked=false}}
        else if(b.type==='sale'){saleEl.checked=false}
        else if(b.type==='price'){pMin.value=0;pMax.value=maxP;updateFill()}
        else if(b.type==='q'){search.value=''}
        apply();
      });
      activeWrap.appendChild(chip);
    });
    var clr=document.createElement('span');clr.className='ph-active-chip ph-active-chip--clear';clr.textContent='সব রিসেট';
    clr.addEventListener('click',resetAll);
    activeWrap.appendChild(clr);
  }

  function apply(){
    var state={
      cats:getChecked('#ph-filter-cats'),
      badges:getChecked('#ph-filter-badges'),
      sale:!!(saleEl&&saleEl.checked),
      pMin:parseInt(pMin.value,10),
      pMax:parseInt(pMax.value,10),
      q:(search&&search.value||'').trim().toLowerCase(),
      sort:sortSel?sortSel.value:'popular'
    };
    var list=initial.slice();
    if(state.sort==='asc')list.sort(function(a,b){return (+a.dataset.price)-(+b.dataset.price)});
    else if(state.sort==='desc')list.sort(function(a,b){return (+b.dataset.price)-(+a.dataset.price)});
    else if(state.sort==='az')list.sort(function(a,b){return a.dataset.name.localeCompare(b.dataset.name)});
    list.forEach(function(c){grid.appendChild(c)});

    var visible=0;
    cards.forEach(function(c){
      var price=+c.dataset.price||0;
      var cats=(c.dataset.cats||'').split('|').filter(Boolean);
      var ok=true;
      if(state.cats.length){
        var lc=state.cats.map(function(s){return s.toLowerCase()});
        ok=cats.some(function(x){return lc.indexOf(x)>-1});
      }
      if(ok&&state.badges.length)ok=state.badges.indexOf(c.dataset.badge)>-1;
      if(ok&&state.sale){var oldp=+c.dataset.old||0; ok=oldp>price&&price>0}
      if(ok&&(price<state.pMin||price>state.pMax))ok=false;
      if(ok&&state.q&&c.dataset.name.indexOf(state.q)===-1)ok=false;
      c.style.display=ok?'':'none';
      if(ok)visible++;
    });
    if(shownEl)shownEl.textContent=visible;
    if(emptyEl)emptyEl.style.display=visible?'none':'';
    renderActive(state);
  }

  function resetAll(){
    document.querySelectorAll('#ph-shop-sidebar input[type=checkbox]').forEach(function(i){i.checked=false});
    pMin.value=0;pMax.value=maxP;updateFill();
    if(search)search.value='';
    if(sortSel)sortSel.value='popular';
    apply();
  }

  document.querySelectorAll('#ph-shop-sidebar input[type=checkbox]').forEach(function(i){i.addEventListener('change',apply)});
  [pMin,pMax].forEach(function(i){i.addEventListener('input',function(){updateFill();apply()})});
  search&&search.addEventListener('input',apply);
  sortSel&&sortSel.addEventListener('change',apply);
  var resetBtn=document.getElementById('ph-filter-reset'); resetBtn&&resetBtn.addEventListener('click',resetAll);

  // View toggle
  document.querySelectorAll('.ph-view-btn').forEach(function(b){
    b.addEventListener('click',function(){
      document.querySelectorAll('.ph-view-btn').forEach(function(x){x.classList.remove('is-active')});
      b.classList.add('is-active');
      grid.classList.toggle('ph-grid--shop',b.dataset.view==='grid');
      grid.classList.toggle('ph-grid--list',b.dataset.view==='list');
    });
  });

  // Mobile drawer
  var openBtn=document.getElementById('ph-shop-filter-open');
  var closeBtn=document.getElementById('ph-shop-filter-close');
  var sb=document.getElementById('ph-shop-sidebar');
  function openD(){sb.classList.add('is-open');document.body.classList.add('ph-shop-drawer-open');openBtn.setAttribute('aria-expanded','true')}
  function closeD(){sb.classList.remove('is-open');document.body.classList.remove('ph-shop-drawer-open');openBtn.setAttribute('aria-expanded','false')}
  openBtn&&openBtn.addEventListener('click',openD);
  closeBtn&&closeBtn.addEventListener('click',closeD);
  document.addEventListener('click',function(e){
    if(document.body.classList.contains('ph-shop-drawer-open')&&!sb.contains(e.target)&&e.target!==openBtn&&!openBtn.contains(e.target))closeD();
  });

  updateFill();
})();
</script>

<?php get_footer();

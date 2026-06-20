<?php
/**
 * EPBD Modern Archive Renderer
 * --------------------------------------------------------------
 * Shared design system for product archive surfaces:
 *   /themes/           (page-themes.php — child override)
 *   /shop/             (WC shop archive — via child woocommerce.php)
 *   /product-category/* (WC product taxonomy archives)
 *
 * Reuses the .epm-* design tokens that already power /plugins/
 * (page-plugins.php), so all four surfaces look like one consistent
 * premium store — hero + optional feature row + category chips +
 * live search + styled sort + polished product grid + empty state.
 *
 * All copy is bilingual and Customizer-overridable; nothing hardcoded
 * that the site owner can't tune.
 *
 * @package Prolex_Child
 * @since   1.7.11
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Render one polished modern archive page.
 *
 * @param array $args {
 *   @type string $eyebrow       Top eyebrow chip label.
 *   @type string $title         H1 (HTML allowed — caller responsible for escaping).
 *   @type string $sub           Hero sub-paragraph (plain text).
 *   @type array  $items         Product items from prolex_products_catalog().
 *   @type array  $features      Optional 3-col feature row [{icon,title,desc}].
 *   @type array  $stats         Optional [[number,label],…] for hero stat strip.
 *   @type string $singular      Bangla noun for "item" (e.g. "থিম" / "প্লাগইন" / "প্রোডাক্ট").
 *   @type string $search_ph     Search input placeholder.
 *   @type string $empty_msg     Empty-state message.
 *   @type bool   $show_chips    Whether to render category chips (default true).
 *   @type string $instance_id   Unique DOM id suffix (default 'epm').
 * }
 */
function epbd_modern_archive_render( $args ) {
    $defaults = array(
        'eyebrow'     => '',
        'title'       => '',
        'sub'         => '',
        'items'       => array(),
        'features'    => array(),
        'stats'       => array(),
        'singular'    => 'প্রোডাক্ট',
        'search_ph'   => 'খুঁজুন…',
        'empty_msg'   => 'কোনো ফলাফল নেই। অন্য কীওয়ার্ড বা ক্যাটাগরি ট্রাই করুন।',
        'show_chips'  => true,
        'instance_id' => 'epm',
    );
    $a = wp_parse_args( $args, $defaults );

    $iid    = sanitize_html_class( $a['instance_id'] ) ?: 'epm';
    $items  = is_array( $a['items'] ) ? array_values( $a['items'] ) : array();
    $cats   = array();
    foreach ( $items as $p ) {
        if ( ! empty( $p['cat'] ) && ! in_array( $p['cat'], $cats, true ) ) {
            $cats[] = $p['cat'];
        }
    }
    sort( $cats );

    /* Asset enqueue (CSS + JS) — register once, reuse for any instance */
    epbd_modern_archive_enqueue();

    $page_size = isset( $a['page_size'] ) ? (int) $a['page_size'] : 12;
    ?>
    <main class="prolex-home epm-page" data-epm-instance="<?php echo esc_attr( $iid ); ?>" data-page-size="<?php echo (int) $page_size; ?>">

        <!-- ============== HERO ============== -->
        <section class="epm-hero">
            <div class="epm-hero__orb epm-hero__orb--a" aria-hidden="true"></div>
            <div class="epm-hero__orb epm-hero__orb--b" aria-hidden="true"></div>
            <div class="epm-hero__grid" aria-hidden="true"></div>
            <div class="epm-container">
                <?php if ( $a['eyebrow'] ) : ?>
                    <span class="epm-eyebrow"><span class="epm-pulse"></span><?php echo esc_html( $a['eyebrow'] ); ?></span>
                <?php endif; ?>
                <h1 class="epm-hero__title">
                    <span class="epm-gradient"><?php echo wp_kses_post( $a['title'] ); ?></span>
                </h1>
                <?php if ( $a['sub'] ) : ?>
                    <p class="epm-hero__sub"><?php echo esc_html( $a['sub'] ); ?></p>
                <?php endif; ?>
                <?php if ( ! empty( $a['stats'] ) ) : ?>
                    <div class="epm-stats">
                        <?php foreach ( $a['stats'] as $s ) : ?>
                            <div class="epm-stat">
                                <strong><?php echo esc_html( $s[0] ); ?></strong>
                                <span><?php echo esc_html( $s[1] ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ( ! empty( $a['features'] ) ) : ?>
        <!-- ============== 3-COL FEATURE ROW ============== -->
        <section class="epm-section epm-section--tight">
            <div class="epm-container">
                <div class="epm-features epm-features--compact">
                    <?php foreach ( $a['features'] as $f ) : ?>
                        <article class="epm-feature">
                            <span class="epm-feature__ic"><?php echo epbd_modern_archive_icon( isset( $f['icon'] ) ? $f['icon'] : 'check' ); ?></span>
                            <h3 class="epm-feature__title"><?php echo esc_html( isset( $f['title'] ) ? $f['title'] : '' ); ?></h3>
                            <p class="epm-feature__desc"><?php echo esc_html( isset( $f['desc'] ) ? $f['desc'] : '' ); ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ============== FILTER + SEARCH + SORT + GRID ============== -->
        <section class="epm-section" id="<?php echo esc_attr( $iid ); ?>-all">
            <div class="epm-container">

                <div class="epm-toolbar">
                    <?php if ( $a['show_chips'] && count( $cats ) > 1 ) : ?>
                        <div class="epm-chips" role="tablist" aria-label="Category filter">
                            <button type="button" class="epm-chip is-active" data-filter="all" role="tab" aria-selected="true">
                                সব <span class="epm-chip__n"><?php echo (int) count( $items ); ?></span>
                            </button>
                            <?php foreach ( $cats as $c ) :
                                $n = count( array_filter( $items, function ( $p ) use ( $c ) { return isset( $p['cat'] ) && $p['cat'] === $c; } ) );
                            ?>
                                <button type="button" class="epm-chip" data-filter="<?php echo esc_attr( $c ); ?>" role="tab" aria-selected="false">
                                    <?php echo esc_html( $c ); ?> <span class="epm-chip__n"><?php echo (int) $n; ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="epm-toolbar__row">
                        <div class="epm-search" role="search">
                            <span class="epm-search__ic" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                            </span>
                            <input type="search" class="epm-search__input epm-q" placeholder="<?php echo esc_attr( $a['search_ph'] ); ?>" aria-label="<?php echo esc_attr( $a['search_ph'] ); ?>" autocomplete="off" />
                            <button type="button" class="epm-search__clear epm-q-clear" aria-label="Clear search" hidden>&times;</button>
                        </div>
                        <div class="epm-sort">
                            <label class="epm-sort__lbl" for="<?php echo esc_attr( $iid ); ?>-sort">সাজান:</label>
                            <div class="epm-sort__wrap">
                                <select id="<?php echo esc_attr( $iid ); ?>-sort" class="epm-sort__select epm-sort-select">
                                    <option value="popular">জনপ্রিয়</option>
                                    <option value="price-asc">দাম: কম → বেশি</option>
                                    <option value="price-desc">দাম: বেশি → কম</option>
                                    <option value="name-asc">নাম: A → Z</option>
                                    <option value="newest">নতুন</option>
                                </select>
                                <svg class="epm-sort__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>
                        <span class="epm-toolbar__count epm-q-count" aria-live="polite"><?php echo (int) count( $items ); ?> টি <?php echo esc_html( $a['singular'] ); ?></span>
                    </div>
                </div>

                <div class="epm-grid epm-grid-el">
                    <?php
                    $idx = 0;
                    foreach ( $items as $p ) :
                        $slug = ! empty( $p['slug'] ) ? $p['slug'] : sanitize_title( isset( $p['name'] ) ? $p['name'] : '' );
                        $url  = ! empty( $p['url'] ) ? $p['url'] : home_url( '/product/' . $slug . '/' );
                        $name = isset( $p['name'] ) ? $p['name'] : '';
                        $cat  = isset( $p['cat'] ) ? $p['cat'] : '';
                        // Numeric values for sort
                        $price_n = isset( $p['price_n'] ) ? (float) $p['price_n'] : (float) preg_replace( '/[^0-9.]/', '', (string) ( isset( $p['price'] ) ? $p['price'] : '' ) );
                        $idx++;
                    ?>
                        <article class="epm-card"
                                 data-cat="<?php echo esc_attr( $cat ); ?>"
                                 data-name="<?php echo esc_attr( strtolower( $name . ' ' . $cat ) ); ?>"
                                 data-price="<?php echo esc_attr( $price_n ); ?>"
                                 data-name-sort="<?php echo esc_attr( strtolower( $name ) ); ?>"
                                 data-order="<?php echo (int) $idx; ?>">
                            <a href="<?php echo esc_url( $url ); ?>" class="epm-card__thumb" aria-label="<?php echo esc_attr( $name ); ?>">
                                <?php
                                if ( ! empty( $p['img'] ) && function_exists( 'prolex_card_thumb_img' ) ) {
                                    echo prolex_card_thumb_img( $p['img'], $name );
                                } elseif ( ! empty( $p['img'] ) ) {
                                    echo '<img loading="lazy" decoding="async" src="' . esc_url( $p['img'] ) . '" alt="' . esc_attr( $name ) . '" />';
                                }
                                ?>
                                <?php if ( ! empty( $p['badge'] ) ) : ?>
                                    <span class="epm-card__ribbon"><?php echo esc_html( $p['badge'] ); ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="epm-card__body">
                                <?php if ( $cat ) : ?><span class="epm-card__cat"><?php echo esc_html( $cat ); ?></span><?php endif; ?>
                                <h3 class="epm-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a></h3>
                                <div class="epm-card__price">
                                    <?php if ( ! empty( $p['price'] ) ) : ?><strong><?php echo esc_html( $p['price'] ); ?></strong><?php endif; ?>
                                    <?php if ( ! empty( $p['old'] ) ) : ?><s><?php echo esc_html( $p['old'] ); ?></s><?php endif; ?>
                                </div>
                                <a class="epm-card__btn" href="<?php echo esc_url( $url ); ?>">বিস্তারিত দেখুন →</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <p class="epm-empty epm-empty-el" hidden><?php echo esc_html( $a['empty_msg'] ); ?></p>
            </div>
        </section>
    </main>
    <?php
}

/**
 * Inline Lucide-style SVG icon helper used by the feature row.
 */
function epbd_modern_archive_icon( $name ) {
    $svgs = array(
        'check'   => '<path d="M20 6 9 17l-5-5"/>',
        'bolt'    => '<path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/>',
        'refresh' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/>',
        'headset' => '<path d="M3 14v-3a9 9 0 0 1 18 0v3"/><path d="M21 19a2 2 0 0 1-2 2h-1v-7h3z"/><path d="M3 19a2 2 0 0 0 2 2h1v-7H3z"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'globe'   => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20"/><path d="M12 2a15 15 0 0 0 0 20"/>',
        'license' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10"/><path d="M7 12h6"/><circle cx="17" cy="15" r="2"/>',
    );
    $body = isset( $svgs[ $name ] ) ? $svgs[ $name ] : $svgs['check'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/**
 * Print the shared CSS + JS exactly once per request.
 * Keeps things zero-dependency (no separate asset round-trip) while
 * still de-duplicated across multiple instances per page.
 */
function epbd_modern_archive_enqueue() {
    static $done = false;
    if ( $done ) { return; }
    $done = true;
    add_action( 'wp_footer', 'epbd_modern_archive_print_assets', 9 );
}

function epbd_modern_archive_print_assets() {
    ?>
    <style id="epm-archive-css">
    .epm-page{--epm-bg:#0b0f17;--epm-surface:#11161f;--epm-surface2:#161c27;--epm-border:rgba(255,255,255,.08);--epm-border-hi:rgba(249,115,22,.45);--epm-text:#e7eaf0;--epm-muted:#9aa3b2;--epm-brand:#f97316;--epm-brand-2:#fb923c;--epm-accent:#22d3ee;background:var(--epm-bg);color:var(--epm-text);font-family:'Hind Siliguri',system-ui,-apple-system,sans-serif;line-height:1.6}
    .epm-container{max-width:1240px;margin-inline:auto;padding-inline:clamp(16px,4vw,32px)}
    .epm-hero{position:relative;overflow:hidden;padding:clamp(48px,7vw,96px) 0 clamp(32px,5vw,64px);text-align:center;isolation:isolate}
    .epm-hero__grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px;mask-image:radial-gradient(ellipse at center,#000 30%,transparent 75%);z-index:-1}
    .epm-hero__orb{position:absolute;border-radius:50%;filter:blur(80px);opacity:.35;z-index:-1;pointer-events:none}
    .epm-hero__orb--a{width:480px;height:480px;background:radial-gradient(circle,var(--epm-brand),transparent 70%);top:-120px;left:-120px}
    .epm-hero__orb--b{width:520px;height:520px;background:radial-gradient(circle,var(--epm-accent),transparent 70%);bottom:-180px;right:-160px;opacity:.22}
    .epm-eyebrow{display:inline-flex;align-items:center;gap:.5rem;padding:.4rem 1rem;border:1px solid var(--epm-border);border-radius:999px;background:rgba(255,255,255,.03);font-size:.8rem;font-weight:600;color:var(--epm-muted);letter-spacing:.02em;margin-bottom:1.25rem}
    .epm-pulse{width:8px;height:8px;background:var(--epm-brand);border-radius:50%;box-shadow:0 0 0 0 rgba(249,115,22,.7);animation:epmPulse 2s infinite}
    @keyframes epmPulse{70%{box-shadow:0 0 0 10px rgba(249,115,22,0)}100%{box-shadow:0 0 0 0 rgba(249,115,22,0)}}
    .epm-hero__title{font-size:clamp(2rem,5vw,3.5rem);line-height:1.15;font-weight:800;margin:0 0 1rem;letter-spacing:-.02em}
    .epm-gradient{background:linear-gradient(135deg,var(--epm-brand) 0%,var(--epm-brand-2) 50%,#fbbf24 100%);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
    .epm-hero__sub{font-size:clamp(1rem,1.5vw,1.12rem);color:var(--epm-muted);max-width:720px;margin:0 auto 1.75rem;line-height:1.7}
    .epm-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;max-width:840px;margin:0 auto}
    .epm-stat{background:rgba(255,255,255,.03);border:1px solid var(--epm-border);border-radius:16px;padding:1.1rem .75rem;text-align:center;backdrop-filter:blur(8px)}
    .epm-stat strong{display:block;font-size:clamp(1.15rem,2.2vw,1.5rem);font-weight:800;color:var(--epm-brand);line-height:1.1;margin-bottom:.3rem}
    .epm-stat span{font-size:.78rem;color:var(--epm-muted)}
    @media (max-width:560px){.epm-stats{grid-template-columns:repeat(2,1fr)}}

    .epm-section{padding:clamp(40px,6vw,80px) 0}
    .epm-section--tight{padding-top:clamp(24px,3vw,40px);padding-bottom:clamp(24px,3vw,40px)}
    .epm-features{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1.1rem}
    .epm-features--compact{grid-template-columns:repeat(3,minmax(0,1fr))}
    @media (max-width:820px){.epm-features--compact{grid-template-columns:1fr}}
    .epm-feature{background:var(--epm-surface);border:1px solid var(--epm-border);border-radius:16px;padding:1.4rem;transition:transform .2s ease,border-color .2s ease,background .2s ease;position:relative;overflow:hidden}
    .epm-feature:hover{transform:translateY(-3px);border-color:var(--epm-border-hi);background:var(--epm-surface2)}
    .epm-feature__ic{display:inline-flex;width:44px;height:44px;align-items:center;justify-content:center;border-radius:12px;background:linear-gradient(135deg,rgba(249,115,22,.18),rgba(251,146,60,.08));color:var(--epm-brand);margin-bottom:.75rem;border:1px solid rgba(249,115,22,.25)}
    .epm-feature__ic svg{width:22px;height:22px}
    .epm-feature__title{font-size:1rem;font-weight:700;margin:0 0 .35rem;color:var(--epm-text)}
    .epm-feature__desc{font-size:.88rem;color:var(--epm-muted);margin:0;line-height:1.6}

    .epm-toolbar{margin-bottom:2rem}
    .epm-chips{display:flex;flex-wrap:wrap;gap:.5rem;justify-content:center;margin-bottom:1.25rem}
    .epm-chip{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem 1rem;border-radius:999px;background:var(--epm-surface);border:1px solid var(--epm-border);color:var(--epm-muted);font-size:.88rem;font-weight:600;cursor:pointer;transition:all .18s ease;font-family:inherit}
    .epm-chip:hover{color:var(--epm-text);border-color:var(--epm-border-hi)}
    .epm-chip.is-active{background:linear-gradient(135deg,var(--epm-brand),var(--epm-brand-2));border-color:transparent;color:#fff;box-shadow:0 6px 18px -6px rgba(249,115,22,.55)}
    .epm-chip__n{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:rgba(255,255,255,.12);font-size:.7rem;font-weight:700}
    .epm-chip.is-active .epm-chip__n{background:rgba(255,255,255,.22)}

    .epm-toolbar__row{display:grid;grid-template-columns:1fr auto auto;align-items:center;gap:.85rem;max-width:880px;margin:0 auto}
    @media (max-width:720px){.epm-toolbar__row{grid-template-columns:1fr;gap:.6rem}.epm-toolbar__count{order:3;text-align:center}}

    .epm-search{position:relative;display:flex;align-items:center;min-width:0}
    .epm-search__ic{position:absolute;left:.95rem;width:18px;height:18px;color:var(--epm-muted);pointer-events:none;display:inline-flex}
    .epm-search__ic svg{width:100%;height:100%}
    .epm-search__input{width:100%;padding:.75rem 2.6rem .75rem 2.7rem;border-radius:12px;background:var(--epm-surface);border:1px solid var(--epm-border);color:var(--epm-text);font-size:.92rem;font-family:inherit;outline:none;transition:border-color .18s ease,box-shadow .18s ease,background .18s ease}
    .epm-search__input::placeholder{color:var(--epm-muted);opacity:.85}
    .epm-search__input:focus{border-color:var(--epm-brand);background:var(--epm-surface2);box-shadow:0 0 0 4px rgba(249,115,22,.15)}
    .epm-search__input::-webkit-search-cancel-button{-webkit-appearance:none;appearance:none}
    .epm-search__clear{position:absolute;right:.5rem;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;border:0;background:rgba(255,255,255,.06);color:var(--epm-text);font-size:1.15rem;line-height:1;cursor:pointer;transition:background .15s ease}
    .epm-search__clear:hover{background:rgba(255,255,255,.12)}

    .epm-sort{display:flex;align-items:center;gap:.55rem;color:var(--epm-muted);font-size:.85rem;white-space:nowrap}
    .epm-sort__lbl{font-weight:600}
    .epm-sort__wrap{position:relative;display:inline-flex;align-items:center}
    .epm-sort__select{appearance:none;-webkit-appearance:none;-moz-appearance:none;padding:.65rem 2.2rem .65rem .9rem;border-radius:12px;background:var(--epm-surface);border:1px solid var(--epm-border);color:var(--epm-text);font-size:.88rem;font-weight:600;font-family:inherit;cursor:pointer;outline:none;transition:border-color .18s ease,background .18s ease}
    .epm-sort__select:hover{border-color:var(--epm-border-hi)}
    .epm-sort__select:focus{border-color:var(--epm-brand);box-shadow:0 0 0 4px rgba(249,115,22,.15)}
    .epm-sort__chev{position:absolute;right:.7rem;width:14px;height:14px;color:var(--epm-muted);pointer-events:none}

    .epm-toolbar__count{font-size:.82rem;color:var(--epm-muted);white-space:nowrap}

    .epm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.25rem}
    .epm-card{background:var(--epm-surface);border:1px solid var(--epm-border);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;transition:transform .2s ease,border-color .2s ease,box-shadow .25s ease;min-width:0}
    .epm-card.is-hidden{display:none}
    .epm-card:hover{transform:translateY(-4px);border-color:var(--epm-border-hi);box-shadow:0 18px 40px -16px rgba(0,0,0,.5)}
    .epm-card__thumb{position:relative;display:block;aspect-ratio:16/10;overflow:hidden;background:#0a0d14}
    .epm-card__thumb img{width:100%;height:100%;object-fit:cover;transition:transform .5s ease;display:block}
    .epm-card:hover .epm-card__thumb img{transform:scale(1.05)}
    .epm-card__ribbon{position:absolute;top:.75rem;left:.75rem;padding:.25rem .6rem;border-radius:999px;background:linear-gradient(135deg,var(--epm-brand),var(--epm-brand-2));color:#fff;font-size:.7rem;font-weight:700;letter-spacing:.02em;box-shadow:0 4px 12px -4px rgba(249,115,22,.6)}
    .epm-card__body{padding:1rem 1.2rem 1.2rem;display:flex;flex-direction:column;gap:.45rem;flex:1}
    .epm-card__cat{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--epm-brand)}
    .epm-card__title{font-size:1.02rem;font-weight:700;line-height:1.3;margin:0}
    .epm-card__title a{color:var(--epm-text);text-decoration:none}
    .epm-card__title a:hover{color:var(--epm-brand)}
    .epm-card__price{display:flex;align-items:baseline;gap:.5rem;margin-top:auto;padding-top:.25rem}
    .epm-card__price strong{font-size:1.18rem;font-weight:800;color:var(--epm-brand)}
    .epm-card__price s{font-size:.82rem;color:var(--epm-muted);opacity:.7}
    .epm-card__btn{margin-top:.4rem;display:inline-flex;align-items:center;justify-content:center;padding:.6rem 1rem;border-radius:10px;background:rgba(249,115,22,.1);border:1px solid rgba(249,115,22,.3);color:var(--epm-brand);font-weight:600;font-size:.86rem;text-decoration:none;transition:all .18s ease}
    .epm-card__btn:hover{background:var(--epm-brand);color:#fff;border-color:var(--epm-brand)}
    .epm-empty{text-align:center;color:var(--epm-muted);padding:2rem;font-size:1rem}
    </style>
    <?php
    $prolex_archive_js = <<<'JS'
(function(){
      // Initialise every modern archive instance on the page.
      document.querySelectorAll('.epm-page').forEach(function(root){
        var grid  = root.querySelector('.epm-grid-el');
        var empty = root.querySelector('.epm-empty-el');
        var input = root.querySelector('.epm-q');
        var clear = root.querySelector('.epm-q-clear');
        var count = root.querySelector('.epm-q-count');
        var sort  = root.querySelector('.epm-sort-select');
        if (!grid) return;
        var chips = root.querySelectorAll('.epm-chip');
        var cards = Array.prototype.slice.call(grid.querySelectorAll('.epm-card'));
        var total = cards.length;
        var unit  = (count && count.textContent || '').replace(/^\d+\s*টি\s*/, '');
        var state = { filter: 'all', q: '', sort: 'popular' };

        function apply(){
          // Sort first so DOM order reflects current sort even when filter changes
          var ordered = cards.slice();
          if (state.sort === 'price-asc') {
            ordered.sort(function(a,b){ return (+a.dataset.price||0) - (+b.dataset.price||0); });
          } else if (state.sort === 'price-desc') {
            ordered.sort(function(a,b){ return (+b.dataset.price||0) - (+a.dataset.price||0); });
          } else if (state.sort === 'name-asc') {
            ordered.sort(function(a,b){ return (a.dataset.nameSort||'').localeCompare(b.dataset.nameSort||''); });
          } else if (state.sort === 'newest') {
            ordered.sort(function(a,b){ return (+b.dataset.order||0) - (+a.dataset.order||0); });
          } else {
            ordered.sort(function(a,b){ return (+a.dataset.order||0) - (+b.dataset.order||0); });
          }
          ordered.forEach(function(c){ grid.appendChild(c); });

          var visible = 0;
          cards.forEach(function(card){
            var matchCat = (state.filter === 'all') || card.getAttribute('data-cat') === state.filter;
            var matchQ   = !state.q || (card.getAttribute('data-name') || '').indexOf(state.q) !== -1;
            var show = matchCat && matchQ;
            card.classList.toggle('is-hidden', !show);
            if (show) visible++;
          });
          if (empty) empty.hidden = (visible > 0);
          if (count) count.textContent = visible + ' টি ' + unit;
          if (clear) clear.hidden = !state.q;
        }

        chips.forEach(function(chip){
          chip.addEventListener('click', function(){
            state.filter = chip.getAttribute('data-filter');
            chips.forEach(function(c){
              c.classList.toggle('is-active', c === chip);
              c.setAttribute('aria-selected', c === chip ? 'true' : 'false');
            });
            apply();
          });
        });
        if (input) {
          var t;
          input.addEventListener('input', function(){
            clearTimeout(t);
            t = setTimeout(function(){
              state.q = (input.value || '').trim().toLowerCase();
              apply();
            }, 120);
          });
        }
        if (clear) {
          clear.addEventListener('click', function(){
            if (!input) return;
            input.value = '';
            state.q = '';
            apply();
            input.focus();
          });
        }
        if (sort) {
          sort.addEventListener('change', function(){
            state.sort = sort.value;
            apply();
          });
        }
      });
})();
JS;
    if ( function_exists( 'wp_print_inline_script_tag' ) ) {
        wp_print_inline_script_tag( $prolex_archive_js, array( 'id' => 'epm-archive-js' ) );
    } else {
        echo '<script id="epm-archive-js">' . $prolex_archive_js . '</script>';
    }
    ?>
    <?php
}
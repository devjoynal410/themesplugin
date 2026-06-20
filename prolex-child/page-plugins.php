<?php
/**
 * Template Name: Plugins (EPBD Modern)
 * Modern Plugins page — hero + trust badges + feature icon cards
 * + category filter chips + plugin grid + CTA. Fully dynamic via
 * Customizer (theme_mod) with sensible bilingual defaults; the site
 * owner can override every label/number from Appearance → Customize.
 *
 * Bypasses the_content() to avoid raw HTML/shortcode leaks in DB body.
 *
 * @package Prolex_Child
 * @since   1.7.6
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

/* ---------- Dynamic settings (all editable from Customizer) ---------- */
$eyebrow   = get_theme_mod( 'prolex_plugins_eyebrow', 'Premium WordPress Plugins' );
$intro_sub = get_theme_mod( 'prolex_plugins_intro', 'WordPress সাইটের প্রতিটি প্রয়োজনের জন্য প্রিমিয়াম প্লাগইন — Page Builder, SEO, Performance, Security, Marketing — সব এক জায়গায়, ১০০% অরিজিনাল লাইসেন্সসহ।' );

$stats = array(
    array( get_theme_mod( 'prolex_plugins_stat1_n', '২৫+' ),    get_theme_mod( 'prolex_plugins_stat1_l', 'Premium Plugins' ) ),
    array( get_theme_mod( 'prolex_plugins_stat2_n', '১০০%' ),   get_theme_mod( 'prolex_plugins_stat2_l', 'অরিজিনাল লাইসেন্স' ) ),
    array( get_theme_mod( 'prolex_plugins_stat3_n', '৩ দিন' ),   get_theme_mod( 'prolex_plugins_stat3_l', 'মানি ব্যাক গ্যারান্টি' ) ),
    array( get_theme_mod( 'prolex_plugins_stat4_n', '৯am–১০pm' ), get_theme_mod( 'prolex_plugins_stat4_l', 'বাংলা সাপোর্ট' ) ),
);

$wa_raw       = get_theme_mod( 'prolex_whatsapp', '+8801919052411' );
$wa_clean     = preg_replace( '/\D+/', '', $wa_raw );
$contact_mail = sanitize_email( get_theme_mod( 'prolex_contact_email', 'admin@themesplugin.net' ) );

/* ---------- 6 feature icon cards ---------- */
$features = array(
    array( 'icon' => 'check',    'title' => '১০০% অরিজিনাল লাইসেন্স',  'desc' => 'কোনো nulled/cracked নয় — সরাসরি ডেভেলপার থেকে কেনা প্রিমিয়াম লাইসেন্স।' ),
    array( 'icon' => 'bolt',     'title' => 'আমরাই Activate করে দেব', 'desc' => 'অর্ডার confirm হওয়ার পর আপনার সাইটে install ও activate করে দেব — সম্পূর্ণ ফ্রি।' ),
    array( 'icon' => 'refresh',  'title' => 'অটোমেটিক আপডেট',           'desc' => 'অরিজিনাল ডেভেলপারের সার্ভার থেকে সরাসরি future update পেতে থাকবেন।' ),
    array( 'icon' => 'headset',  'title' => 'ফ্রি ইনস্টলেশন সাপোর্ট',    'desc' => 'Install বা configure-এ সমস্যা হলে WhatsApp/Email-এ সরাসরি সাপোর্ট পাবেন।' ),
    array( 'icon' => 'shield',   'title' => '৩ দিনের মানি ব্যাক',        'desc' => 'লাইসেন্স activate-এর আগ পর্যন্ত পূর্ণ refund — কোনো প্রশ্ন ছাড়াই।' ),
    array( 'icon' => 'globe',    'title' => 'বাংলা ভাষায় সাপোর্ট',       'desc' => 'WhatsApp-এ বাংলায় সাপোর্ট, সকাল ৯টা থেকে রাত ১০টা পর্যন্ত।' ),
);

/* ---------- Trust badges row ---------- */
$badges = array(
    array( 'icon' => 'bkash',   'label' => 'bKash / Nagad' ),
    array( 'icon' => 'lock',    'label' => 'SSL Encrypted' ),
    array( 'icon' => 'verify',  'label' => 'অরিজিনাল লাইসেন্স' ),
    array( 'icon' => 'refund',  'label' => '৩ দিন রিফান্ড' ),
    array( 'icon' => 'support', 'label' => '২৪/৭ সাপোর্ট' ),
);

/* ---------- Product catalog (theme excluded) ---------- */
$items = array_values( array_filter(
    function_exists( 'prolex_products_catalog' ) ? prolex_products_catalog() : array(),
    function ( $p ) { return isset( $p['cat'] ) && 'Theme' !== $p['cat']; }
) );

$cats = array();
foreach ( $items as $p ) {
    if ( ! in_array( $p['cat'], $cats, true ) ) { $cats[] = $p['cat']; }
}
sort( $cats );

/* ---------- Inline SVG icon helper (lucide-style) ---------- */
if ( ! function_exists( 'epbd_plugins_icon' ) ) {
    function epbd_plugins_icon( $name ) {
        $svgs = array(
            'check'   => '<path d="M20 6 9 17l-5-5"/>',
            'bolt'    => '<path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/>',
            'refresh' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/>',
            'headset' => '<path d="M3 14v-3a9 9 0 0 1 18 0v3"/><path d="M21 19a2 2 0 0 1-2 2h-1v-7h3z"/><path d="M3 19a2 2 0 0 0 2 2h1v-7H3z"/>',
            'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
            'globe'   => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20"/><path d="M12 2a15 15 0 0 0 0 20"/>',
            'lock'    => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'verify'  => '<path d="m9 12 2 2 4-4"/><path d="M21 12c-1 1-1 3-3 4s-2 3-4 3-3-1-5-1-3 1-5 0-1-3-2-4 0-3 0-5 1-2 1-4 2-2 4-2 2-2 4-2 2 1 4 2 3 1 4 3 1 3 2 4z"/>',
            'refund'  => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
            'support' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
            'bkash'   => '<circle cx="12" cy="12" r="9"/><path d="M8 9h4a2 2 0 0 1 0 4H8z"/><path d="M8 13h5a2 2 0 0 1 0 4H8z"/><path d="M8 9v8"/>',
        );
        $body = isset( $svgs[ $name ] ) ? $svgs[ $name ] : $svgs['check'];
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }
}
?>

<main class="prolex-home epm-page" data-page-size="12">

    <!-- ============== HERO ============== -->
    <section class="epm-hero">
        <div class="epm-hero__orb epm-hero__orb--a" aria-hidden="true"></div>
        <div class="epm-hero__orb epm-hero__orb--b" aria-hidden="true"></div>
        <div class="epm-hero__grid" aria-hidden="true"></div>
        <div class="epm-container">
            <span class="epm-eyebrow"><span class="epm-pulse"></span><?php echo esc_html( $eyebrow ); ?></span>
            <h1 class="epm-hero__title">
                WordPress-এর জন্য<br>
                <span class="epm-gradient"><?php the_title(); ?> — ১০০% অরিজিনাল</span>
            </h1>
            <p class="epm-hero__sub"><?php echo esc_html( $intro_sub ); ?></p>
            <div class="epm-hero__cta">
                <a href="#epm-all" class="epm-btn epm-btn--primary">সব প্লাগইন দেখুন →</a>
                <a href="https://wa.me/<?php echo esc_attr( $wa_clean ); ?>" target="_blank" rel="noopener" class="epm-btn epm-btn--ghost">কাস্টম প্লাগইন রিকোয়েস্ট</a>
            </div>
            <div class="epm-stats">
                <?php foreach ( $stats as $s ) : ?>
                    <div class="epm-stat"><strong><?php echo esc_html( $s[0] ); ?></strong><span><?php echo esc_html( $s[1] ); ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============== TRUST BADGES STRIP ============== -->
    <section class="epm-trustbar">
        <div class="epm-container">
            <div class="epm-trustbar__row">
                <?php foreach ( $badges as $b ) : ?>
                    <div class="epm-trust">
                        <span class="epm-trust__ic"><?php echo epbd_plugins_icon( $b['icon'] ); ?></span>
                        <span class="epm-trust__lbl"><?php echo esc_html( $b['label'] ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============== FEATURE ICON CARDS ============== -->
    <section class="epm-section">
        <div class="epm-container">
            <header class="epm-section__head">
                <span class="epm-eyebrow-sm">কেন আমাদের কাছ থেকে?</span>
                <h2>সেরা WordPress প্লাগইন — সেরা সার্ভিসসহ</h2>
                <p>শুধু লাইসেন্স বিক্রি নয় — install, activate, update, support সব একসাথে।</p>
            </header>
            <div class="epm-features">
                <?php foreach ( $features as $f ) : ?>
                    <article class="epm-feature">
                        <span class="epm-feature__ic"><?php echo epbd_plugins_icon( $f['icon'] ); ?></span>
                        <h3 class="epm-feature__title"><?php echo esc_html( $f['title'] ); ?></h3>
                        <p class="epm-feature__desc"><?php echo esc_html( $f['desc'] ); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============== CATEGORY FILTER + PLUGIN GRID ============== -->
    <section class="epm-section" id="epm-all">
        <div class="epm-container">
            <header class="epm-section__head">
                <span class="epm-eyebrow-sm">Plugin Library</span>
                <h2><?php echo (int) count( $items ); ?>+ প্রিমিয়াম প্লাগইন — ক্যাটাগরি অনুসারে</h2>
                <p>আপনার সাইটের জন্য সঠিক টুলটি খুঁজে নিন।</p>
            </header>

            <div class="epm-chips" role="tablist" aria-label="Category filter">
                <button type="button" class="epm-chip is-active" data-filter="all" role="tab" aria-selected="true">
                    সব <span class="epm-chip__n"><?php echo (int) count( $items ); ?></span>
                </button>
                <?php foreach ( $cats as $c ) :
                    $n = count( array_filter( $items, function ( $p ) use ( $c ) { return $p['cat'] === $c; } ) );
                ?>
                    <button type="button" class="epm-chip" data-filter="<?php echo esc_attr( $c ); ?>" role="tab" aria-selected="false">
                        <?php echo esc_html( $c ); ?> <span class="epm-chip__n"><?php echo (int) $n; ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="epm-search" role="search">
                <span class="epm-search__ic" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <input type="search" id="epm-q" class="epm-search__input" placeholder="প্লাগইন খুঁজুন — যেমন: Rocket, SEO, WPForms..." aria-label="Search plugins" autocomplete="off" />
                <button type="button" class="epm-search__clear" id="epm-q-clear" aria-label="Clear search" hidden>&times;</button>
                <span class="epm-search__count" id="epm-q-count" aria-live="polite"></span>
            </div>

            <div class="epm-grid" id="epm-grid">
                <?php foreach ( $items as $p ) :
                    $slug = ! empty( $p['slug'] ) ? $p['slug'] : sanitize_title( $p['name'] );
                    $url  = ! empty( $p['url'] ) ? $p['url'] : home_url( '/product/' . $slug . '/' );
                ?>
                    <article class="epm-card" data-cat="<?php echo esc_attr( $p['cat'] ); ?>" data-name="<?php echo esc_attr( strtolower( $p['name'] . ' ' . $p['cat'] ) ); ?>">
                        <a href="<?php echo esc_url( $url ); ?>" class="epm-card__thumb" aria-label="<?php echo esc_attr( $p['name'] ); ?>">
                            <?php
                            if ( ! empty( $p['img'] ) && function_exists( 'prolex_card_thumb_img' ) ) {
                                echo prolex_card_thumb_img( $p['img'], $p['name'] );
                            } elseif ( ! empty( $p['img'] ) ) {
                                echo '<img loading="lazy" decoding="async" src="' . esc_url( $p['img'] ) . '" alt="' . esc_attr( $p['name'] ) . '" />';
                            }
                            ?>
                            <?php if ( ! empty( $p['badge'] ) ) : ?>
                                <span class="epm-card__ribbon"><?php echo esc_html( $p['badge'] ); ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="epm-card__body">
                            <span class="epm-card__cat"><?php echo esc_html( $p['cat'] ); ?></span>
                            <h3 class="epm-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $p['name'] ); ?></a></h3>
                            <div class="epm-card__price">
                                <strong><?php echo esc_html( $p['price'] ); ?></strong>
                                <?php if ( ! empty( $p['old'] ) ) : ?><s><?php echo esc_html( $p['old'] ); ?></s><?php endif; ?>
                            </div>
                            <a class="epm-card__btn" href="<?php echo esc_url( $url ); ?>">বিস্তারিত দেখুন →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <p class="epm-empty" id="epm-empty" hidden>কোনো প্লাগইন পাওয়া যায়নি। অন্য কীওয়ার্ড বা ক্যাটাগরি ট্রাই করুন।</p>
        </div>
    </section>

    <!-- ============== CTA ============== -->
    <section class="epm-cta-band">
        <div class="epm-container">
            <div class="epm-cta">
                <div class="epm-cta__txt">
                    <h2>খুঁজে পাচ্ছেন না? আমরা যেকোনো প্রিমিয়াম প্লাগইন এনে দেব।</h2>
                    <p>WhatsApp-এ নাম পাঠান — অরিজিনাল লাইসেন্সসহ ২৪ ঘণ্টার মধ্যে ডেলিভারি।</p>
                </div>
                <div class="epm-cta__btns">
                    <a href="https://wa.me/<?php echo esc_attr( $wa_clean ); ?>" target="_blank" rel="noopener" class="epm-btn epm-btn--primary">WhatsApp-এ অর্ডার</a>
                    <a href="mailto:<?php echo esc_attr( $contact_mail ); ?>" class="epm-btn epm-btn--ghost">ইমেইল করুন</a>
                </div>
            </div>
        </div>
    </section>

</main>

<style id="epm-css">
.epm-page{--epm-bg:#0b0f17;--epm-surface:#11161f;--epm-surface2:#161c27;--epm-border:rgba(255,255,255,.08);--epm-border-hi:rgba(249,115,22,.45);--epm-text:#e7eaf0;--epm-muted:#9aa3b2;--epm-brand:#f97316;--epm-brand-2:#fb923c;--epm-accent:#22d3ee;background:var(--epm-bg);color:var(--epm-text);font-family:'Hind Siliguri',system-ui,-apple-system,sans-serif;line-height:1.6}
.epm-container{max-width:1240px;margin-inline:auto;padding-inline:clamp(16px,4vw,32px)}
.epm-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.85rem 1.5rem;border-radius:12px;font-weight:600;font-size:.95rem;text-decoration:none;transition:transform .15s ease,box-shadow .2s ease,background .2s ease,border-color .2s ease;border:1px solid transparent;cursor:pointer}
.epm-btn--primary{background:linear-gradient(135deg,var(--epm-brand),var(--epm-brand-2));color:#fff;box-shadow:0 8px 24px -8px rgba(249,115,22,.6)}
.epm-btn--primary:hover{transform:translateY(-1px);box-shadow:0 12px 28px -8px rgba(249,115,22,.75)}
.epm-btn--ghost{background:rgba(255,255,255,.04);color:var(--epm-text);border-color:var(--epm-border)}
.epm-btn--ghost:hover{background:rgba(255,255,255,.08);border-color:var(--epm-border-hi)}

/* HERO */
.epm-hero{position:relative;overflow:hidden;padding:clamp(56px,9vw,120px) 0 clamp(40px,6vw,80px);text-align:center;isolation:isolate}
.epm-hero__grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px;mask-image:radial-gradient(ellipse at center,#000 30%,transparent 75%);z-index:-1}
.epm-hero__orb{position:absolute;border-radius:50%;filter:blur(80px);opacity:.35;z-index:-1;pointer-events:none}
.epm-hero__orb--a{width:480px;height:480px;background:radial-gradient(circle,var(--epm-brand),transparent 70%);top:-120px;left:-120px}
.epm-hero__orb--b{width:520px;height:520px;background:radial-gradient(circle,var(--epm-accent),transparent 70%);bottom:-180px;right:-160px;opacity:.22}
.epm-eyebrow{display:inline-flex;align-items:center;gap:.5rem;padding:.4rem 1rem;border:1px solid var(--epm-border);border-radius:999px;background:rgba(255,255,255,.03);font-size:.8rem;font-weight:600;color:var(--epm-muted);letter-spacing:.02em;margin-bottom:1.5rem}
.epm-pulse{width:8px;height:8px;background:var(--epm-brand);border-radius:50%;box-shadow:0 0 0 0 rgba(249,115,22,.7);animation:epmPulse 2s infinite}
@keyframes epmPulse{70%{box-shadow:0 0 0 10px rgba(249,115,22,0)}100%{box-shadow:0 0 0 0 rgba(249,115,22,0)}}
.epm-hero__title{font-size:clamp(2rem,5vw,3.75rem);line-height:1.15;font-weight:800;margin:0 0 1.25rem;letter-spacing:-.02em}
.epm-gradient{background:linear-gradient(135deg,var(--epm-brand) 0%,var(--epm-brand-2) 50%,#fbbf24 100%);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.epm-hero__sub{font-size:clamp(1rem,1.6vw,1.15rem);color:var(--epm-muted);max-width:760px;margin:0 auto 2rem;line-height:1.7}
.epm-hero__cta{display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;margin-bottom:3rem}
.epm-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;max-width:840px;margin:0 auto}
.epm-stat{background:rgba(255,255,255,.03);border:1px solid var(--epm-border);border-radius:16px;padding:1.25rem .75rem;text-align:center;backdrop-filter:blur(8px)}
.epm-stat strong{display:block;font-size:clamp(1.25rem,2.4vw,1.75rem);font-weight:800;color:var(--epm-brand);line-height:1.1;margin-bottom:.35rem}
.epm-stat span{font-size:.8rem;color:var(--epm-muted)}
@media (max-width:560px){.epm-stats{grid-template-columns:repeat(2,1fr)}}

/* TRUST BAR */
.epm-trustbar{padding:1.25rem 0;background:linear-gradient(180deg,transparent,rgba(255,255,255,.02));border-block:1px solid var(--epm-border)}
.epm-trustbar__row{display:flex;justify-content:space-around;gap:1rem;flex-wrap:wrap}
.epm-trust{display:inline-flex;align-items:center;gap:.6rem;color:var(--epm-muted);font-size:.88rem;font-weight:500}
.epm-trust__ic{width:22px;height:22px;color:var(--epm-brand);display:inline-flex;flex-shrink:0}
.epm-trust__ic svg{width:100%;height:100%}

/* SECTIONS */
.epm-section{padding:clamp(48px,7vw,96px) 0}
.epm-section__head{text-align:center;max-width:720px;margin:0 auto 3rem}
.epm-eyebrow-sm{display:inline-block;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--epm-brand);margin-bottom:.75rem}
.epm-section__head h2{font-size:clamp(1.5rem,3vw,2.25rem);font-weight:800;line-height:1.2;margin:0 0 .75rem;letter-spacing:-.015em}
.epm-section__head p{color:var(--epm-muted);font-size:1rem;margin:0}

/* FEATURE CARDS */
.epm-features{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem}
.epm-feature{background:var(--epm-surface);border:1px solid var(--epm-border);border-radius:18px;padding:1.75rem;transition:transform .2s ease,border-color .2s ease,background .2s ease;position:relative;overflow:hidden}
.epm-feature::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at top right,rgba(249,115,22,.08),transparent 50%);opacity:0;transition:opacity .3s ease;pointer-events:none}
.epm-feature:hover{transform:translateY(-4px);border-color:var(--epm-border-hi);background:var(--epm-surface2)}
.epm-feature:hover::before{opacity:1}
.epm-feature__ic{display:inline-flex;width:52px;height:52px;align-items:center;justify-content:center;border-radius:14px;background:linear-gradient(135deg,rgba(249,115,22,.18),rgba(251,146,60,.08));color:var(--epm-brand);margin-bottom:1rem;border:1px solid rgba(249,115,22,.25)}
.epm-feature__ic svg{width:26px;height:26px}
.epm-feature__title{font-size:1.1rem;font-weight:700;margin:0 0 .5rem;color:var(--epm-text)}
.epm-feature__desc{font-size:.93rem;color:var(--epm-muted);margin:0;line-height:1.65}

/* CHIPS */
.epm-chips{display:flex;flex-wrap:wrap;gap:.5rem;justify-content:center;margin-bottom:2.5rem}
.epm-chip{display:inline-flex;align-items:center;gap:.5rem;padding:.55rem 1.1rem;border-radius:999px;background:var(--epm-surface);border:1px solid var(--epm-border);color:var(--epm-muted);font-size:.9rem;font-weight:600;cursor:pointer;transition:all .18s ease;font-family:inherit}
.epm-chip:hover{color:var(--epm-text);border-color:var(--epm-border-hi)}
.epm-chip.is-active{background:linear-gradient(135deg,var(--epm-brand),var(--epm-brand-2));border-color:transparent;color:#fff;box-shadow:0 6px 18px -6px rgba(249,115,22,.55)}
.epm-chip__n{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:rgba(255,255,255,.12);font-size:.72rem;font-weight:700}
.epm-chip.is-active .epm-chip__n{background:rgba(255,255,255,.22)}

/* SEARCH BAR */
.epm-search{position:relative;max-width:560px;margin:0 auto 2rem;display:flex;align-items:center}
.epm-search__ic{position:absolute;left:1rem;width:18px;height:18px;color:var(--epm-muted);pointer-events:none;display:inline-flex}
.epm-search__ic svg{width:100%;height:100%}
.epm-search__input{width:100%;padding:.85rem 2.8rem .85rem 2.85rem;border-radius:14px;background:var(--epm-surface);border:1px solid var(--epm-border);color:var(--epm-text);font-size:.95rem;font-family:inherit;outline:none;transition:border-color .18s ease,box-shadow .18s ease,background .18s ease}
.epm-search__input::placeholder{color:var(--epm-muted);opacity:.85}
.epm-search__input:focus{border-color:var(--epm-brand);background:var(--epm-surface2);box-shadow:0 0 0 4px rgba(249,115,22,.15)}
.epm-search__input::-webkit-search-cancel-button{-webkit-appearance:none;appearance:none}
.epm-search__clear{position:absolute;right:.55rem;width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;border:0;background:rgba(255,255,255,.06);color:var(--epm-text);font-size:1.2rem;line-height:1;cursor:pointer;transition:background .15s ease}
.epm-search__clear:hover{background:rgba(255,255,255,.12)}
.epm-search__count{position:absolute;left:0;right:0;bottom:-1.5rem;text-align:center;font-size:.78rem;color:var(--epm-muted);min-height:1.1em}

/* GRID & CARDS */
.epm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.25rem}
.epm-card{background:var(--epm-surface);border:1px solid var(--epm-border);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;transition:transform .2s ease,border-color .2s ease,box-shadow .25s ease}
.epm-card.is-hidden{display:none}
.epm-card:hover{transform:translateY(-4px);border-color:var(--epm-border-hi);box-shadow:0 18px 40px -16px rgba(0,0,0,.5)}
.epm-card__thumb{position:relative;display:block;aspect-ratio:16/10;overflow:hidden;background:#0a0d14}
.epm-card__thumb img{width:100%;height:100%;object-fit:cover;transition:transform .5s ease}
.epm-card:hover .epm-card__thumb img{transform:scale(1.05)}
.epm-card__ribbon{position:absolute;top:.75rem;left:.75rem;padding:.25rem .6rem;border-radius:999px;background:linear-gradient(135deg,var(--epm-brand),var(--epm-brand-2));color:#fff;font-size:.7rem;font-weight:700;letter-spacing:.02em;box-shadow:0 4px 12px -4px rgba(249,115,22,.6)}
.epm-card__body{padding:1.1rem 1.25rem 1.25rem;display:flex;flex-direction:column;gap:.5rem;flex:1}
.epm-card__cat{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--epm-brand)}
.epm-card__title{font-size:1.05rem;font-weight:700;line-height:1.3;margin:0}
.epm-card__title a{color:var(--epm-text);text-decoration:none}
.epm-card__title a:hover{color:var(--epm-brand)}
.epm-card__price{display:flex;align-items:baseline;gap:.5rem;margin-top:auto}
.epm-card__price strong{font-size:1.2rem;font-weight:800;color:var(--epm-brand)}
.epm-card__price s{font-size:.85rem;color:var(--epm-muted);opacity:.7}
.epm-card__btn{margin-top:.5rem;display:inline-flex;align-items:center;justify-content:center;padding:.65rem 1rem;border-radius:10px;background:rgba(249,115,22,.1);border:1px solid rgba(249,115,22,.3);color:var(--epm-brand);font-weight:600;font-size:.88rem;text-decoration:none;transition:all .18s ease}
.epm-card__btn:hover{background:var(--epm-brand);color:#fff;border-color:var(--epm-brand)}
.epm-empty{text-align:center;color:var(--epm-muted);padding:2rem;font-size:1rem}

/* CTA */
.epm-cta-band{padding:clamp(40px,6vw,80px) 0}
.epm-cta{background:linear-gradient(135deg,rgba(249,115,22,.12),rgba(34,211,238,.06));border:1px solid var(--epm-border);border-radius:24px;padding:clamp(2rem,4vw,3rem);display:grid;grid-template-columns:1fr auto;align-items:center;gap:2rem;position:relative;overflow:hidden}
.epm-cta::before{content:"";position:absolute;top:-50%;right:-10%;width:300px;height:300px;background:radial-gradient(circle,rgba(249,115,22,.25),transparent 70%);filter:blur(40px);pointer-events:none}
.epm-cta__txt h2{font-size:clamp(1.25rem,2.4vw,1.65rem);font-weight:800;margin:0 0 .5rem;line-height:1.25}
.epm-cta__txt p{color:var(--epm-muted);margin:0;font-size:.95rem}
.epm-cta__btns{display:flex;gap:.6rem;flex-wrap:wrap;position:relative;z-index:1}
@media (max-width:768px){.epm-cta{grid-template-columns:1fr;text-align:center}.epm-cta__btns{justify-content:center}}
</style>

<?php
$prolex_plugins_js = <<<'JS'
(function(){
  var grid = document.getElementById('epm-grid');
  var empty = document.getElementById('epm-empty');
  var input = document.getElementById('epm-q');
  var clear = document.getElementById('epm-q-clear');
  var count = document.getElementById('epm-q-count');
  if (!grid) return;
  var chips = document.querySelectorAll('.epm-chip');
  var cards = grid.querySelectorAll('.epm-card');
  var total = cards.length;
  var currentFilter = 'all';
  var currentQuery = '';

  function apply(){
    var q = currentQuery;
    var visible = 0;
    cards.forEach(function(card){
      var matchCat = (currentFilter === 'all') || card.getAttribute('data-cat') === currentFilter;
      var matchQ = !q || (card.getAttribute('data-name') || '').indexOf(q) !== -1;
      var show = matchCat && matchQ;
      card.classList.toggle('is-hidden', !show);
      if (show) visible++;
    });
    if (empty) empty.hidden = (visible > 0);
    if (count) {
      if (q || currentFilter !== 'all') {
        count.textContent = visible + ' / ' + total + ' টি প্লাগইন';
      } else {
        count.textContent = '';
      }
    }
    if (clear) clear.hidden = !q;
  }

  chips.forEach(function(chip){
    chip.addEventListener('click', function(){
      currentFilter = chip.getAttribute('data-filter');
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
        currentQuery = (input.value || '').trim().toLowerCase();
        apply();
      }, 120);
    });
  }
  if (clear) {
    clear.addEventListener('click', function(){
      if (!input) return;
      input.value = '';
      currentQuery = '';
      apply();
      input.focus();
    });
  }
})();
JS;
if ( function_exists( 'wp_print_inline_script_tag' ) ) {
    wp_print_inline_script_tag( $prolex_plugins_js, array( 'id' => 'epm-plugins-filter-js' ) );
} else {
    echo '<script id="epm-plugins-filter-js">' . $prolex_plugins_js . '</script>';
}
?>

<?php get_footer(); ?>

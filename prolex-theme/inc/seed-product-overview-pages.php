<?php
/**
 * Themes Plugin Pixel Perfect — product overview page seeder.
 *
 * Seeds professional Bangla sales content into product-overview pages
 * (currently: wp-rokect-plugin-overview). Re-runs when PROLEX_OVERVIEW_SEED_V bumps,
 * so theme updates can refresh copy without overwriting unrelated user edits.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'PROLEX_OVERVIEW_SEED_V' ) ) {
    define( 'PROLEX_OVERVIEW_SEED_V', 3 );
}

if ( ! function_exists( 'prolex_overview_pages_data' ) ) {
    function prolex_overview_pages_data() {
        $shop = esc_url( home_url( '/shop/' ) );
        $wa   = 'https://wa.me/8801919052411?text=' . rawurlencode( 'হ্যালো! আমি WP Rocket plugin কিনতে চাই।' );
        $rocket_content = <<<HTML
<div class="prolex-overview prolex-overview--rocket">

<section class="prolex-overview__hero">
<h2 class="prolex-overview__hero-title">WP Rocket — WordPress সাইট ২x–৫x দ্রুত করার #১ Premium Cache Plugin</h2>
<p class="prolex-overview__lead"><strong>মাত্র ৳৩০০-এ</strong> পাচ্ছেন বিশ্বের সবচেয়ে জনপ্রিয় WordPress speed optimization plugin — <em>মূল দাম ৳১,৫০০</em>। এক ক্লিকে activate করলেই Google PageSpeed স্কোর লাফিয়ে বাড়ে, Core Web Vitals পাশ করে, এবং Visitor আপনার সাইটে বেশি সময় কাটায়।</p>
<p class="prolex-overview__cta">
<a class="prolex-btn prolex-btn--primary" href="{$shop}?s=WP+Rocket">🚀 এখনই কিনুন ৳৩০০</a>
<a class="prolex-btn prolex-btn--ghost" href="{$wa}" target="_blank" rel="noopener">📱 WhatsApp-এ অর্ডার</a>
</p>
<ul class="prolex-overview__badges">
<li>✅ Lifetime License Key</li>
<li>✅ Auto-Update সাপোর্ট</li>
<li>✅ Unlimited Site-এ ব্যবহারযোগ্য</li>
<li>✅ ১০০% Original GPL</li>
<li>✅ Instant Delivery</li>
</ul>
</section>

<section class="prolex-overview__problem">
<h2>আপনার WordPress সাইট কি ধীর?</h2>
<p>একটি স্লো সাইটের কারণে আপনি প্রতিদিন হারাচ্ছেন —</p>
<ul>
<li>📉 <strong>৫৩% মোবাইল ভিজিটর</strong> — পেইজ ৩ সেকেন্ডের বেশি লোড হলে চলে যায় (Google গবেষণা)।</li>
<li>💸 <strong>Conversion Rate ৭% কমে</strong> প্রতিটি অতিরিক্ত ১ সেকেন্ড লোড টাইমে।</li>
<li>🔻 <strong>Google র‌্যাঙ্কিং নিচে নামে</strong> — Core Web Vitals fail হলে SEO ক্ষতিগ্রস্ত হয়।</li>
<li>😞 <strong>Customer Trust কমে</strong> — Slow site = Unprofessional brand।</li>
</ul>
<p><strong>সমাধান একটাই — WP Rocket।</strong></p>
</section>

<section class="prolex-overview__features">
<h2>WP Rocket-এ কী কী পাচ্ছেন?</h2>
<div class="prolex-overview__grid">

<div class="prolex-overview__card">
<h3>⚡ Page Caching</h3>
<p>Activate করার সাথে সাথেই WordPress পেইজগুলো static HTML হিসেবে cache হয়ে যায় — server load ৯০% পর্যন্ত কমে।</p>
</div>

<div class="prolex-overview__card">
<h3>🗜️ GZIP Compression</h3>
<p>HTML, CSS, JavaScript ফাইল ৭০%+ ছোট হয়ে browser-এ পাঠানো হয় — bandwidth সেভ ও দ্রুত লোড।</p>
</div>

<div class="prolex-overview__card">
<h3>🖼️ LazyLoad Images & Videos</h3>
<p>Scroll না করলে image/iframe লোডই হয় না — initial page load কয়েকগুণ দ্রুত, Core Web Vitals পাশ।</p>
</div>

<div class="prolex-overview__card">
<h3>📦 Minify CSS / JS / HTML</h3>
<p>Code থেকে অপ্রয়োজনীয় space, comment, line break মুছে file size ছোট করে।</p>
</div>

<div class="prolex-overview__card">
<h3>🧩 Database Optimization</h3>
<p>Revision, trash, transient, expired data এক ক্লিকে clean করে database lightning-fast রাখে।</p>
</div>

<div class="prolex-overview__card">
<h3>🌐 CDN Integration</h3>
<p>Cloudflare, BunnyCDN, KeyCDN — যেকোনো CDN-এর সাথে এক ক্লিকে connect, বিশ্বের যেকোনো প্রান্ত থেকে দ্রুত লোড।</p>
</div>

<div class="prolex-overview__card">
<h3>🛒 WooCommerce Compatible</h3>
<p>Cart, Checkout, My Account page automatic exclude হয় cache থেকে — order হারানোর কোনো ভয় নেই।</p>
</div>

<div class="prolex-overview__card">
<h3>📱 Mobile Caching</h3>
<p>Mobile এবং Desktop user-দের জন্য আলাদা optimized cache — সব ডিভাইসে নিখুঁত performance।</p>
</div>

<div class="prolex-overview__card">
<h3>🔥 Preload + Prefetch</h3>
<p>Visitor ক্লিক করার আগেই পরবর্তী পেইজ background-এ লোড হয়ে যায় — instant navigation experience।</p>
</div>

</div>
</section>

<section class="prolex-overview__benefits">
<h2>WP Rocket Install করার ৩০ মিনিটেই ফলাফল</h2>
<ul>
<li>🟢 <strong>Google PageSpeed 90+</strong> স্কোর — Mobile ও Desktop দুটোতেই।</li>
<li>🟢 <strong>LCP, FID, CLS</strong> — Core Web Vitals তিনটিই পাশ।</li>
<li>🟢 <strong>Bounce Rate কমে ৪০% পর্যন্ত</strong> — Visitor বেশি পেইজ ভিজিট করে।</li>
<li>🟢 <strong>SEO ranking বাড়ে</strong> — Google fast site কে priority দেয়।</li>
<li>🟢 <strong>Conversion ও Sale বাড়ে</strong> — Fast checkout = Happy customer।</li>
<li>🟢 <strong>Hosting খরচ কমে</strong> — কম resource ব্যবহার করে।</li>
</ul>
</section>

<section class="prolex-overview__compare">
<h2>WP Rocket vs Free Cache Plugins</h2>
<table class="prolex-overview__table">
<thead><tr><th>Feature</th><th>Free Plugins</th><th>WP Rocket</th></tr></thead>
<tbody>
<tr><td>Setup সময়</td><td>২–৩ ঘন্টা configure</td><td>৩ মিনিটে done</td></tr>
<tr><td>Page Cache</td><td>✅</td><td>✅ (Advanced)</td></tr>
<tr><td>LazyLoad</td><td>আংশিক</td><td>✅ Full + Video</td></tr>
<tr><td>Database Cleanup</td><td>❌</td><td>✅</td></tr>
<tr><td>CDN Integration</td><td>❌</td><td>✅ One-click</td></tr>
<tr><td>Heartbeat Control</td><td>❌</td><td>✅</td></tr>
<tr><td>Critical CSS</td><td>❌</td><td>✅ Auto-generate</td></tr>
<tr><td>WooCommerce Ready</td><td>Manual</td><td>✅ Automatic</td></tr>
<tr><td>Update + Support</td><td>সীমিত</td><td>✅ Lifetime</td></tr>
</tbody>
</table>
</section>

<section class="prolex-overview__pricing">
<h2>মূল্য — কেন আমাদের কাছ থেকে কিনবেন?</h2>
<div class="prolex-overview__price-card">
<p class="prolex-overview__price"><span class="prolex-overview__price-old">৳১,৫০০</span> <span class="prolex-overview__price-new">৳৩০০</span> <span class="prolex-overview__price-save">৮০% ছাড়</span></p>
<ul>
<li>✅ <strong>১০০% Original GPL License</strong> — কোনো nulled/cracked version নয়।</li>
<li>✅ <strong>Lifetime License Key</strong> — মেয়াদ শেষ হয় না।</li>
<li>✅ <strong>Unlimited Website</strong>-এ install করা যাবে।</li>
<li>✅ <strong>Auto-Update</strong> — Direct dashboard থেকে।</li>
<li>✅ <strong>২৪/৭ Bangla Support</strong> — WhatsApp + Support Ticket।</li>
<li>✅ <strong>Instant Delivery</strong> — পেমেন্টের সাথে সাথেই Download Link।</li>
<li>✅ <strong>Money-Back Guarantee</strong> — কাজ না করলে ১০০% refund।</li>
</ul>
<p class="prolex-overview__cta">
<a class="prolex-btn prolex-btn--primary prolex-btn--lg" href="{$shop}?s=WP+Rocket">🛒 এখনই কিনুন — মাত্র ৳৩০০</a>
</p>
</div>
</section>

<section class="prolex-overview__faq">
<h2>সাধারণ প্রশ্ন (FAQ)</h2>

<h3>WP Rocket কি সব hosting-এ কাজ করে?</h3>
<p>হ্যাঁ — Shared, VPS, Dedicated, Cloud (DigitalOcean, AWS, Cloudways) — সব hosting-এ কাজ করে। বিশেষ কোনো configuration লাগে না।</p>

<h3>WooCommerce সাইটে নিরাপদ?</h3>
<p>সম্পূর্ণ নিরাপদ। WP Rocket automatically cart, checkout, my-account পেইজ cache থেকে exclude করে — order এবং customer data ১০০% protected।</p>

<h3>License key কতদিন কাজ করবে?</h3>
<p>Lifetime। একবার কিনলে চিরদিনের জন্য activated থাকবে এবং auto-update পেতে থাকবেন।</p>

<h3>আমি কি একাধিক সাইটে use করতে পারব?</h3>
<p>হ্যাঁ — Unlimited site-এ install করতে পারবেন। কোনো restriction নেই।</p>

<h3>Support পাব কীভাবে?</h3>
<p>WhatsApp (+880 19190 52411) এবং Support Ticket — দুটো option আছে। Bangla এবং English দুই language-এ সাহায্য পাবেন।</p>

<h3>কীভাবে delivery হবে?</h3>
<p>Payment সফল হওয়ার সাথে সাথে আপনার Account → Downloads section-এ ZIP file এবং License key পেয়ে যাবেন। Email-এও পাঠানো হবে।</p>

<h3>Refund পাব কি?</h3>
<p>লাইসেন্স activate করার আগে ৩০ দিনের মধ্যে ক্যানসেল করলে ১০০% pre-activation refund পাবেন। Activate হয়ে গেলে refund applicable নয় — কারণ একবার ব্যবহার শুরু হলে license key revoke করা যায় না।</p>
</section>

<section class="prolex-overview__final-cta">
<h2>আজই WP Rocket দিয়ে আপনার সাইট গতিশীল করুন</h2>
<p>আর একটি দিনও স্লো সাইটের কারণে customer হারাবেন না। মাত্র ৳৩০০-এ পেয়ে যান বিশ্বের #১ WordPress cache plugin — lifetime license সহ।</p>
<p class="prolex-overview__cta">
<a class="prolex-btn prolex-btn--primary prolex-btn--lg" href="{$shop}?s=WP+Rocket">🚀 এখনই কিনুন ৳৩০০</a>
<a class="prolex-btn prolex-btn--ghost prolex-btn--lg" href="{$wa}" target="_blank" rel="noopener">💬 WhatsApp-এ কথা বলুন</a>
</p>
</section>

</div>
HTML;

        return array(
            'wp-rocket-plugin-overview' => array(
                'title'        => 'WP Rocket Plugin — WordPress সাইট ২x দ্রুত করুন | মাত্র ৳৩০০',
                'excerpt'      => 'WP Rocket — বিশ্বের #১ WordPress speed optimization plugin। Lifetime license, unlimited site, ১০০% original GPL — মাত্র ৳৩০০-এ। Google PageSpeed 90+ স্কোর গ্যারান্টি।',
                'content'      => $rocket_content,
                // Older typo'd slug — seed migrates page from this if found.
                'legacy_slugs' => array( 'wp-rokect-plugin-overview' ),
            ),
        );
    }
}

if ( ! function_exists( 'prolex_seed_overview_pages' ) ) {
    function prolex_seed_overview_pages() {
        $pages = prolex_overview_pages_data();
        foreach ( $pages as $slug => $data ) {
            $existing = get_page_by_path( $slug, OBJECT, 'page' );
            // Migration: also look up legacy/typo'd slugs so we rename
            // the existing page instead of inserting a duplicate.
            if ( ! $existing && ! empty( $data['legacy_slugs'] ) ) {
                foreach ( (array) $data['legacy_slugs'] as $legacy ) {
                    $existing = get_page_by_path( $legacy, OBJECT, 'page' );
                    if ( $existing ) break;
                }
            }
            $args = array(
                'post_title'   => $data['title'],
                'post_name'    => $slug,
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_excerpt' => $data['excerpt'],
                'post_content' => $data['content'],
                'post_author'  => get_current_user_id() ?: 1,
            );
            if ( $existing ) {
                $current_v = (int) get_post_meta( $existing->ID, '_prolex_overview_seed_v', true );
                if ( $current_v >= PROLEX_OVERVIEW_SEED_V ) {
                    continue;
                }
                $args['ID'] = $existing->ID;
                $new_id = wp_update_post( $args, true );
            } else {
                $new_id = wp_insert_post( $args, true );
            }
            if ( $new_id && ! is_wp_error( $new_id ) ) {
                update_post_meta( $new_id, '_prolex_overview_seed_v', PROLEX_OVERVIEW_SEED_V );
                // SEO meta — picked up by share-preview / yoast if present.
                update_post_meta( $new_id, '_prolex_meta_title', $data['title'] );
                update_post_meta( $new_id, '_prolex_meta_description', $data['excerpt'] );
                // Persist legacy slugs into WP's old-slug history so wp_old_slug_redirect
                // automatically 301s any cached/indexed old URL to the canonical one.
                if ( ! empty( $data['legacy_slugs'] ) ) {
                    foreach ( (array) $data['legacy_slugs'] as $legacy ) {
                        if ( $legacy === $slug ) continue;
                        $existing_old = get_post_meta( $new_id, '_wp_old_slug' );
                        if ( ! in_array( $legacy, (array) $existing_old, true ) ) {
                            add_post_meta( $new_id, '_wp_old_slug', $legacy );
                        }
                    }
                }
            }
        }
    }
}

// Run on theme activation and on admin_init when version bumps.
add_action( 'after_switch_theme', 'prolex_seed_overview_pages', 25 );
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $stored = (int) get_option( 'prolex_overview_seed_v', 0 );
    if ( $stored >= PROLEX_OVERVIEW_SEED_V ) return;
    prolex_seed_overview_pages();
    update_option( 'prolex_overview_seed_v', PROLEX_OVERVIEW_SEED_V );
}, 6 );

// Belt-and-braces 301 redirect for the legacy typo'd slug → canonical.
// (wp_old_slug_redirect handles this when _wp_old_slug post meta exists, but
// some indexed URLs may slip through 404 first — catch them here as well.)
add_action( 'template_redirect', function () {
    if ( ! is_404() ) return;
    $path = trim( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ), '/' );
    if ( $path === 'wp-rokect-plugin-overview' ) {
        wp_safe_redirect( home_url( '/wp-rocket-plugin-overview/' ), 301 );
        exit;
    }
}, 2 );

// Inline styles for overview pages — scoped, no global leakage.
add_action( 'wp_head', function () {
    if ( ! is_page() ) return;
    global $post;
    if ( ! $post || ! in_array( $post->post_name, array( 'wp-rocket-plugin-overview', 'wp-rokect-plugin-overview' ), true ) ) return;
    ?>
<style id="prolex-overview-css">
.prolex-overview{max-width:980px;margin:0 auto;padding:24px 20px;line-height:1.75;color:var(--prolex-text,#1f2937);font-size:17px}
.prolex-overview h1{font-size:34px;line-height:1.25;margin:0 0 16px;color:var(--prolex-primary,#0f172a)}
.prolex-overview h2{font-size:26px;margin:48px 0 18px;padding-bottom:8px;border-bottom:2px solid #e5e7eb}
.prolex-overview h3{font-size:19px;margin:18px 0 8px;color:var(--prolex-primary,#0f172a)}
.prolex-overview p{margin:0 0 14px}
.prolex-overview ul{margin:0 0 16px;padding-left:22px}
.prolex-overview li{margin:6px 0}
.prolex-overview__lead{font-size:19px;color:#374151}
.prolex-overview__hero{background:linear-gradient(135deg,#fff7ed,#fef3c7);padding:32px 28px;border-radius:16px;border:1px solid #fde68a;box-shadow:0 4px 18px rgba(245,158,11,.08)}
.prolex-overview__badges{list-style:none;padding:0;margin:18px 0 0;display:flex;flex-wrap:wrap;gap:10px}
.prolex-overview__badges li{background:#fff;border:1px solid #fcd34d;border-radius:999px;padding:6px 14px;font-size:14px;font-weight:600;color:#92400e}
.prolex-overview__cta{margin:24px 0;display:flex;flex-wrap:wrap;gap:12px}
.prolex-btn{display:inline-block;padding:14px 24px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;transition:transform .15s,box-shadow .15s}
.prolex-btn--primary{background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;box-shadow:0 6px 18px rgba(239,68,68,.35)}
.prolex-btn--primary:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(239,68,68,.45);color:#fff}
.prolex-btn--ghost{background:#fff;color:#0f172a;border:2px solid #0f172a}
.prolex-btn--ghost:hover{background:#0f172a;color:#fff}
.prolex-btn--lg{padding:16px 30px;font-size:18px}
.prolex-overview__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin:20px 0}
.prolex-overview__card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.04);transition:transform .15s,box-shadow .15s}
.prolex-overview__card:hover{transform:translateY(-3px);box-shadow:0 8px 22px rgba(0,0,0,.08)}
.prolex-overview__card h3{margin-top:0}
.prolex-overview__table{width:100%;border-collapse:collapse;margin:18px 0;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.05)}
.prolex-overview__table th,.prolex-overview__table td{padding:12px 14px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:15px}
.prolex-overview__table th{background:#0f172a;color:#fff;font-weight:600}
.prolex-overview__table tr:last-child td{border-bottom:0}
.prolex-overview__price-card{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border:2px solid #10b981;border-radius:16px;padding:28px;text-align:center}
.prolex-overview__price{font-size:22px;margin:0 0 18px}
.prolex-overview__price-old{text-decoration:line-through;color:#9ca3af;margin-right:10px}
.prolex-overview__price-new{font-size:36px;font-weight:800;color:#059669}
.prolex-overview__price-save{display:inline-block;background:#ef4444;color:#fff;padding:4px 12px;border-radius:999px;font-size:14px;margin-left:10px;vertical-align:middle}
.prolex-overview__price-card ul{text-align:left;display:inline-block;margin:0 auto 18px}
.prolex-overview__final-cta{background:#0f172a;color:#fff;padding:34px 28px;border-radius:16px;text-align:center;margin-top:48px}
.prolex-overview__final-cta h2{border:0;color:#fff;margin-top:0}
.prolex-overview__final-cta p{color:#cbd5e1}
.prolex-overview__final-cta .prolex-overview__cta{justify-content:center}
@media (max-width:640px){.prolex-overview h1{font-size:26px}.prolex-overview h2{font-size:22px}.prolex-overview__hero{padding:22px 18px}.prolex-overview__price-new{font-size:28px}}
</style>
    <?php
}, 50 );
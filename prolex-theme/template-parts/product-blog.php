<?php
/**
 * Product blog template — long-form SEO article auto-generated per prolex_product.
 * Loaded by inc/product-blog.php on /blog/<slug>/.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
global $post;
$pid       = $post->ID;
$title     = get_the_title( $pid );
$slug      = $post->post_name;
$tagline   = (string) get_post_meta( $pid, '_prolex_tagline', true );
$excerpt   = wp_strip_all_tags( get_the_excerpt( $post ) );
if ( ! $excerpt ) { $excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), 40 ); }
$body_html = apply_filters( 'the_content', $post->post_content );
$thumb     = get_the_post_thumbnail_url( $pid, 'large' );
$cats      = get_the_terms( $pid, 'product_cat' );
$cat_name  = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : 'Premium Plugin / Theme';

$price     = function_exists( 'prolex_get_price' )     ? (int) prolex_get_price( $pid )     : 0;
$old       = function_exists( 'prolex_get_old_price' ) ? (int) prolex_get_old_price( $pid ) : 0;
$badge     = function_exists( 'prolex_get_badge' )     ? prolex_get_badge( $pid )           : '';
$features  = function_exists( 'prolex_get_features' )  ? (array) prolex_get_features( $pid ) : array();
$problems  = function_exists( 'prolex_get_problems' )  ? (array) prolex_get_problems( $pid ) : array();
$steps     = function_exists( 'prolex_get_steps' )     ? (array) prolex_get_steps( $pid )    : array();
$faqs      = function_exists( 'prolex_get_faqs' )      ? (array) prolex_get_faqs( $pid )     : array();
$tiers     = function_exists( 'prolex_get_tiers' )     ? (array) prolex_get_tiers( $pid )    : array();
$buy_url   = function_exists( 'prolex_get_buy_url' )   ? prolex_get_buy_url( $pid )          : get_permalink( $pid );
$wa_num    = '8801919052411';
if ( function_exists( 'prolex_child_get' ) ) {
    $wa_num = preg_replace( '/[^0-9]/', '', (string) prolex_child_get( 'whatsapp', $wa_num ) );
}
$wa_msg = rawurlencode( 'আমি ' . $title . ' সম্পর্কে আরও জানতে চাই।' );
$wa_url = 'https://wa.me/' . $wa_num . '?text=' . $wa_msg;

$published = get_the_date( 'j F, Y', $post );
$modified  = get_the_modified_date( 'j F, Y', $post );
$reading   = max( 4, (int) round( str_word_count( wp_strip_all_tags( $post->post_content ) ) / 220 ) + 6 );

$bn = function ( $n ) {
    $map = array( '0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯' );
    return strtr( (string) $n, $map );
};

get_header(); ?>
<style>
.pb-wrap{background:#f7f9fc;color:#0f172a;padding:32px 0 64px}
.pb-container{max-width:880px;margin:0 auto;padding:0 20px}
.pb-crumb{font-size:13px;color:#64748b;margin-bottom:14px}
.pb-crumb a{color:#3b82f6;text-decoration:none}
.pb-tag{display:inline-block;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:700;padding:5px 11px;border-radius:999px;letter-spacing:.04em;margin-bottom:14px}
.pb-h1{font-size:36px;line-height:1.25;font-weight:800;color:#0b1220;margin:0 0 14px;letter-spacing:-.01em}
@media(max-width:600px){.pb-h1{font-size:28px}}
.pb-lede{font-size:18px;line-height:1.7;color:#334155;margin:0 0 22px}
.pb-meta{display:flex;flex-wrap:wrap;gap:14px 22px;font-size:13px;color:#64748b;padding:14px 0;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;margin-bottom:28px}
.pb-meta span{display:inline-flex;align-items:center;gap:6px}
.pb-cover{margin:0 0 30px;border-radius:16px;overflow:hidden;background:#0f172a;box-shadow:0 14px 40px -18px rgba(2,8,23,.35)}
.pb-cover img{display:block;width:100%;height:auto}
.pb-toc{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;margin:0 0 32px;box-shadow:0 2px 10px -6px rgba(2,8,23,.1)}
.pb-toc h2{font-size:14px;text-transform:uppercase;letter-spacing:.14em;color:#0f172a;margin:0 0 12px;font-weight:800}
.pb-toc ol{margin:0;padding-left:22px;columns:2;column-gap:30px}
@media(max-width:600px){.pb-toc ol{columns:1}}
.pb-toc li{margin:4px 0;font-size:14.5px;break-inside:avoid}
.pb-toc a{color:#1d4ed8;text-decoration:none}
.pb-toc a:hover{text-decoration:underline}
.pb-sec{margin:0 0 36px;scroll-margin-top:90px}
.pb-sec h2{font-size:26px;font-weight:800;color:#0b1220;margin:0 0 14px;line-height:1.3;padding-bottom:10px;border-bottom:2px solid #e2e8f0}
.pb-sec h3{font-size:19px;font-weight:700;color:#0b1220;margin:22px 0 10px}
.pb-sec p{font-size:16.5px;line-height:1.85;color:#1f2937;margin:0 0 14px}
.pb-sec ul,.pb-sec ol{padding-left:22px;margin:0 0 14px}
.pb-sec li{font-size:16px;line-height:1.8;color:#1f2937;margin:6px 0}
.pb-sec strong{color:#0b1220}
.pb-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;margin:14px 0;box-shadow:0 2px 10px -6px rgba(2,8,23,.08)}
.pb-grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:680px){.pb-grid2{grid-template-columns:1fr}}
.pb-pros,.pb-cons{border-radius:14px;padding:20px 22px}
.pb-pros{background:#ecfdf5;border:1px solid #a7f3d0}
.pb-cons{background:#fef2f2;border:1px solid #fecaca}
.pb-pros h3,.pb-cons h3{margin-top:0}
.pb-pros li{color:#065f46}
.pb-cons li{color:#991b1b}
.pb-tiers{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin:18px 0}
.pb-tier{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;text-align:center}
.pb-tier .lbl{font-size:13px;color:#64748b;font-weight:600}
.pb-tier .pr{font-size:24px;font-weight:800;color:#0b1220;margin:6px 0}
.pb-tier .old{font-size:13px;color:#94a3b8;text-decoration:line-through}
.pb-steps{counter-reset:pbs}
.pb-step{position:relative;padding:18px 22px 18px 70px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;margin:0 0 12px}
.pb-step::before{counter-increment:pbs;content:counter(pbs);position:absolute;left:18px;top:18px;width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#22d3ee,#3b82f6);color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center}
.pb-step h3{margin:0 0 4px;font-size:17px;color:#0b1220}
.pb-step p{margin:0;font-size:14.5px;color:#475569;line-height:1.7}
.pb-faq{background:#fff;border:1px solid #e2e8f0;border-radius:12px;margin:10px 0;overflow:hidden}
.pb-faq summary{cursor:pointer;padding:16px 20px;font-weight:700;color:#0b1220;font-size:16px;list-style:none;position:relative}
.pb-faq summary::after{content:"+";position:absolute;right:20px;top:14px;font-size:22px;color:#3b82f6}
.pb-faq[open] summary::after{content:"−"}
.pb-faq .ans{padding:0 20px 18px;color:#334155;line-height:1.85;font-size:15.5px;border-top:1px solid #f1f5f9}
.pb-cta{background:linear-gradient(135deg,#0b1220,#1e3a8a);color:#fff;border-radius:18px;padding:28px;text-align:center;margin:36px 0}
.pb-cta h2{color:#fff;border:0;margin:0 0 10px;font-size:24px}
.pb-cta p{color:#cbd5e1;margin:0 0 18px}
.pb-cta .row{display:flex;flex-wrap:wrap;justify-content:center;gap:12px}
.pb-btn{display:inline-flex;align-items:center;gap:8px;padding:13px 24px;border-radius:12px;font-weight:800;text-decoration:none;font-size:15px}
.pb-btn--primary{background:linear-gradient(135deg,#22d3ee,#3b82f6);color:#0b1220}
.pb-btn--ghost{background:rgba(255,255,255,.08);color:#fff;border:1px solid rgba(255,255,255,.25)}
.pb-share{display:flex;flex-wrap:wrap;gap:10px;margin:24px 0;align-items:center}
.pb-share span{font-size:13px;color:#64748b;font-weight:600}
.pb-share a{padding:8px 14px;border-radius:8px;background:#fff;border:1px solid #e2e8f0;color:#0b1220;text-decoration:none;font-size:13px;font-weight:600}
</style>

<article class="pb-wrap">
    <div class="pb-container">
        <nav class="pb-crumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">হোম</a> ›
            <a href="<?php echo esc_url( home_url( '/blog/' ) ); ?>">ব্লগ</a> ›
            <span><?php echo esc_html( $title ); ?></span>
        </nav>

        <span class="pb-tag"><?php echo esc_html( $cat_name ); ?> · বাংলা গাইড</span>
        <h1 class="pb-h1"><?php echo esc_html( $title ); ?> — সম্পূর্ণ গাইড, ফিচার, ইনস্টল ও প্রাইজ</h1>
        <p class="pb-lede">
            <?php
            printf(
                /* translators: 1: product title, 2: tagline or excerpt */
                esc_html__( '%1$s নিয়ে এই বিস্তারিত বাংলা গাইডে আপনি পাবেন — সম্পূর্ণ ফিচার লিস্ট, কীভাবে ইনস্টল ও কনফিগার করবেন, কোন প্যাকেজ আপনার জন্য সঠিক, লাইসেন্স একটিভেশন প্রসেস, সাধারণ সমস্যা ও সমাধান এবং প্রায়শই জিজ্ঞাসিত প্রশ্ণের উত্তর। %2$s', 'prolex' ),
                esc_html( $title ),
                esc_html( $tagline ?: $excerpt )
            );
            ?>
        </p>

        <div class="pb-meta">
            <span>📅 প্রকাশিত: <?php echo esc_html( $published ); ?></span>
            <span>🔄 আপডেট: <?php echo esc_html( $modified ); ?></span>
            <span>⏱ পড়তে: <?php echo esc_html( $bn( $reading ) ); ?> মিনিট</span>
            <span>📂 ক্যাটাগরি: <?php echo esc_html( $cat_name ); ?></span>
            <?php if ( $price ): ?><span>💸 শুরু: ৳<?php echo esc_html( $bn( number_format( $price ) ) ); ?></span><?php endif; ?>
        </div>

        <?php if ( $thumb ): ?>
            <figure class="pb-cover">
                <img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="eager" fetchpriority="high">
            </figure>
        <?php endif; ?>

        <!-- TOC -->
        <nav class="pb-toc" aria-label="বিষয়সূচি">
            <h2>📋 বিষয়সূচি</h2>
            <ol>
                <li><a href="#overview">পরিচিতি ও সংক্ষিপ্ত ওভারভিউ</a></li>
                <li><a href="#why"><?php echo esc_html( $title ); ?> কেন বেছে নেবেন?</a></li>
                <?php if ( $features ): ?><li><a href="#features">সম্পূর্ণ ফিচার লিস্ট</a></li><?php endif; ?>
                <?php if ( $problems ): ?><li><a href="#problems">কোন সমস্যা সমাধান হবে?</a></li><?php endif; ?>
                <li><a href="#install">ইনস্টলেশন ও কনফিগারেশন গাইড</a></li>
                <?php if ( $steps ): ?><li><a href="#process">অর্ডার থেকে লঞ্চ — ৩ ধাপ</a></li><?php endif; ?>
                <?php if ( $tiers ): ?><li><a href="#pricing">প্যাকেজ ও প্রাইজ বিশ্লেষণ</a></li><?php endif; ?>
                <li><a href="#proscons">Pros ও Cons</a></li>
                <li><a href="#usecases">কাদের জন্য উপযুক্ত?</a></li>
                <li><a href="#compare">GPL / Nulled এর সাথে তুলনা</a></li>
                <li><a href="#troubleshoot">সাধারণ সমস্যা ও সমাধান</a></li>
                <?php if ( $faqs ): ?><li><a href="#faq">প্রায়শই জিজ্ঞাসিত প্রশ্ণ</a></li><?php endif; ?>
                <li><a href="#verdict">চূড়ান্ত মতামত</a></li>
            </ol>
        </nav>

        <!-- Overview -->
        <section id="overview" class="pb-sec">
            <h2>পরিচিতি ও সংক্ষিপ্ত ওভারভিউ</h2>
            <p><strong><?php echo esc_html( $title ); ?></strong> হলো একটি প্রিমিয়াম <?php echo esc_html( $cat_name ); ?> — বাংলাদেশে অরিজিনাল লাইসেন্স সহ <?php if ( $price ): ?>মাত্র <strong>৳<?php echo esc_html( $bn( number_format( $price ) ) ); ?></strong> থেকে শুরু,<?php endif; ?> লাইফটাইম আপডেট, ফ্রি ইনস্টলেশন এবং সম্পূর্ণ বাংলা সাপোর্টের সাথে। অফিসিয়াল ডেভেলপার থেকে সরাসরি কেনা multi-site agency tier লাইসেন্স আমাদের কাছে রেখে আপনার সাইটে অ্যাক্টিভ করে দেওয়া হয় — এতে আপনি GPL/Nulled এর ঝুঁকি ছাড়াই অরিজিনাল ফিচার, আপডেট ও সিকিউরিটি পান।</p>
            <?php if ( $tagline ): ?><p><em>"<?php echo esc_html( $tagline ); ?>"</em></p><?php endif; ?>
            <?php /* Raw post_content card removed — long-form sections below cover all details */ ?>
        </section>

        <!-- Why -->
        <section id="why" class="pb-sec">
            <h2><?php echo esc_html( $title ); ?> কেন বেছে নেবেন?</h2>
            <p>বাংলাদেশে অসংখ্য সাইটে নাল-ড / ক্র্যাক করা ফাইল ব্যবহার হচ্ছে, যার ফলে সাইট হ্যাক, Google blacklist বা hosting suspend হওয়ার ঝুঁকি প্রতিনিয়ত বাড়ছে। <strong><?php echo esc_html( $title ); ?></strong> অরিজিনাল লাইসেন্সে কিনলে আপনি একসাথে পাচ্ছেন —</p>
            <ul>
                <li>✅ <strong>১০০% অরিজিনাল লাইসেন্স কী</strong> — সরাসরি অফিসিয়াল ডেভেলপার / অথরাইজড ভেন্ডর থেকে কেনা।</li>
                <li>✅ <strong>লাইফটাইম আপডেট</strong> — yearly renewal নেই, WordPress Dashboard → Updates থেকে এক ক্লিকে latest version।</li>
                <li>✅ <strong>ফ্রি ইনস্টলেশন ও বেসিক কনফিগারেশন</strong> — WP অ্যাডমিন অ্যাক্সেস দিলে আমাদের টিম একটিভ করে দেয়।</li>
                <li>✅ <strong>বাংলা সাপোর্ট</strong> — WhatsApp + ইমেইল, সকাল ৮টা থেকে রাত ১০টা।</li>
                <li>✅ <strong>৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড</strong> ও lifetime troubleshooting।</li>
                <li>✅ <strong>৭০–৯০% সাশ্রয়</strong> — অফিসিয়াল দামের তুলনায়, কারণ multi-site agency tier shared model।</li>
            </ul>
        </section>

        <?php if ( $features ): ?>
        <section id="features" class="pb-sec">
            <h2>সম্পূর্ণ ফিচার লিস্ট</h2>
            <p>নিচে <?php echo esc_html( $title ); ?>-এর সব মূল ফিচার এক জায়গায় দেওয়া হলো — যেগুলো অরিজিনাল লাইসেন্সে আনলকড থাকে:</p>
            <div class="pb-card"><ul>
                <?php foreach ( $features as $f ): ?>
                    <li>✓ <?php echo esc_html( wp_strip_all_tags( $f ) ); ?></li>
                <?php endforeach; ?>
            </ul></div>
        </section>
        <?php endif; ?>

        <?php if ( $problems ): ?>
        <section id="problems" class="pb-sec">
            <h2>কোন সমস্যাগুলো সমাধান হবে?</h2>
            <p>আপনি যদি এই সমস্যাগুলোতে আটকে থাকেন, তাহলে <?php echo esc_html( $title ); ?> অরিজিনাল লাইসেন্স আপনার জন্য —</p>
            <ul>
                <?php foreach ( array_slice( $problems, 0, 12 ) as $pr ): ?>
                    <li>⚠️ <?php echo esc_html( wp_strip_all_tags( $pr ) ); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <!-- Install -->
        <section id="install" class="pb-sec">
            <h2>ইনস্টলেশন ও কনফিগারেশন গাইড</h2>
            <p>অর্ডার দেওয়ার পর <?php echo esc_html( $title ); ?> আপনার সাইটে চালু করতে নিচের ধাপগুলো অনুসরণ করুন — অথবা সম্পূর্ণ কাজটি আমাদের টিমকে দিয়ে করিয়ে নিন (ফ্রি):</p>
            <h3>১. ফাইল ও লাইসেন্স প্রস্তুতি</h3>
            <p>পেমেন্ট কনফার্ম হওয়ার ৫–১৫ মিনিটের মধ্যে আপনাকে ইমেইলে অর্ডার কনফার্মেশন পাঠানো হয়। আমাদের multi-site agency লাইসেন্স আমাদের কাছেই থাকে — তাই আপনাকে কোনো কী ম্যানেজ করতে হবে না।</p>
            <h3>২. WordPress অ্যাডমিন অ্যাক্সেস শেয়ার</h3>
            <p>WhatsApp-এ আপনার সাইটের URL ও admin ইউজারনেম + পাসওয়ার্ড অথবা <strong>Temporary Login Without Password</strong> প্লাগইন ব্যবহার করে টেম্পোরারি লগইন লিংক দিন। Temporary login সবচেয়ে নিরাপদ — কাজ শেষে এক ক্লিকে revoke করা যায়।</p>
            <h3>৩. আমাদের টিম একটিভেট করে দেয়</h3>
            <p>আমরা <?php echo esc_html( $title ); ?> ইনস্টল, একটিভেট এবং বেসিক কনফিগারেশন (settings, license, demo import যদি প্রযোজ্য হয়) করে দিয়ে আপনাকে notify করি। সবমিলিয়ে ১৫–৪৫ মিনিট।</p>
            <h3>৪. টেস্ট ও লঞ্চ</h3>
            <p>আপনি লগইন করে সব features পরীক্ষা করুন। কোনো issue হলে ৩০ দিনের ফ্রি troubleshooting এ আমরা ঠিক করে দেবো — শুধু WhatsApp-এ স্ক্রিনশট পাঠান।</p>
        </section>

        <?php if ( $steps ): ?>
        <section id="process" class="pb-sec">
            <h2>অর্ডার থেকে লঞ্চ — সহজ <?php echo esc_html( $bn( count( $steps ) ) ); ?> ধাপ</h2>
            <div class="pb-steps">
                <?php foreach ( $steps as $s ): ?>
                    <div class="pb-step">
                        <h3><?php echo esc_html( $s['title'] ?? '' ); ?></h3>
                        <p><?php echo esc_html( $s['desc'] ?? '' ); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ( $tiers ): ?>
        <section id="pricing" class="pb-sec">
            <h2>প্যাকেজ ও প্রাইজ বিশ্লেষণ</h2>
            <p>আপনি যে কয়টি সাইটে ব্যবহার করতে চান, ঠিক সেই প্যাকেজ বেছে নিন। সব প্যাকেজেই লাইফটাইম আপডেট, ফ্রি ইনস্টলেশন ও বাংলা সাপোর্ট অন্তর্ভুক্ত।</p>
            <div class="pb-tiers">
                <?php foreach ( $tiers as $t ): ?>
                    <div class="pb-tier">
                        <div class="lbl"><?php echo esc_html( $t['label'] ?? '' ); ?></div>
                        <div class="pr">৳<?php echo esc_html( $bn( number_format( (int) ( $t['price'] ?? 0 ) ) ) ); ?></div>
                        <?php if ( ! empty( $t['old'] ) ): ?><div class="old">৳<?php echo esc_html( $bn( number_format( (int) $t['old'] ) ) ); ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <p><strong>কোন প্যাকেজ আপনার জন্য?</strong> — একক ব্লগ/পোর্টফোলিও সাইট হলে ১-সাইট প্যাকেজ যথেষ্ট। এজেন্সি বা একাধিক ক্লায়েন্ট সাইট ম্যানেজ করলে ৫ / ১০ / ২০-সাইট প্যাকেজ ৭০% পর্যন্ত সাশ্রয় দেয়।</p>
        </section>
        <?php endif; ?>

        <section id="proscons" class="pb-sec">
            <h2>Pros ও Cons — সৎ পর্যালোচনা</h2>
            <div class="pb-grid2">
                <div class="pb-pros">
                    <h3>✅ যেগুলো ভালো</h3>
                    <ul>
                        <li>অরিজিনাল লাইসেন্স — হ্যাক / blacklist ঝুঁকি নেই</li>
                        <li>লাইফটাইম আপডেট ও সাপোর্ট</li>
                        <li>৭০–৯০% সাশ্রয় অফিসিয়ালের তুলনায়</li>
                        <li>ফ্রি ইনস্টলেশন ও কনফিগারেশন</li>
                        <li>সম্পূর্ণ বাংলা সাপোর্ট, bKash/Nagad পেমেন্ট</li>
                        <li>৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড</li>
                    </ul>
                </div>
                <div class="pb-cons">
                    <h3>⚠️ মনে রাখার বিষয়</h3>
                    <ul>
                        <li>লাইসেন্স কী সরাসরি আপনাকে দেওয়া হয় না — কারণ multi-site agency tier।</li>
                        <li><strong>লাইসেন্স non-transferable</strong> — অর্ডারের সময় যে ডোমেইন দেবেন শুধু সেটিতেই activate হবে; পরবর্তীতে অন্য ডোমেইনে transfer করার সুযোগ নেই।</li>
                        <li>একটিভ হওয়ার পর রিফান্ড পাওয়া যাবে না (ডিজিটাল প্রোডাক্ট)।</li>
                        <li>অফিসিয়াল ডেভেলপার সাপোর্টে সরাসরি ticket খোলা যায় না।</li>
                    </ul>
                </div>
            </div>
        </section>

        <section id="usecases" class="pb-sec">
            <h2>কাদের জন্য <?php echo esc_html( $title ); ?> উপযুক্ত?</h2>
            <ul>
                <li><strong>ফ্রিল্যান্সার ও ওয়েব ডেভেলপার</strong> — ক্লায়েন্ট প্রজেক্টে দ্রুত প্রিমিয়াম ফিচার ডেলিভার দিতে।</li>
                <li><strong>ছোট ও মাঝারি ব্যবসা</strong> — যারা প্রফেশনাল সাইট চান কিন্তু $৭৯–৪৯৯/বছর অফিসিয়াল দাম দিতে পারছেন না।</li>
                <li><strong>ই-কমার্স স্টোর মালিক</strong> — যারা WooCommerce/Shopify-র মতো প্ল্যাটফর্মে advanced functionality চান।</li>
                <li><strong>এজেন্সি ও স্টুডিও</strong> — multi-site প্যাকেজে একসাথে ৫–২০ সাইটে ব্যবহারের জন্য।</li>
                <li><strong>ব্লগার ও কনটেন্ট ক্রিয়েটর</strong> — যারা SEO, পারফরম্যান্স ও design-এ premium experience চান।</li>
            </ul>
        </section>

        <section id="compare" class="pb-sec">
            <h2>GPL / Nulled / Cracked এর সাথে তুলনা</h2>
            <p>অনেকেই Telegram/Facebook গ্রুপ থেকে GPL বা nulled কপি ডাউনলোড করেন — কিন্তু এতে যে বিপদ লুকিয়ে আছে তা অনেক সময় পরে বুঝতে পারেন। তুলনাটি দেখুন:</p>
            <div class="pb-card">
                <h3>🔒 আমাদের অরিজিনাল লাইসেন্স</h3>
                <ul>
                    <li>সরাসরি অফিসিয়াল আপডেট সার্ভার থেকে latest version</li>
                    <li>কোনো ম্যালওয়্যার / backdoor / spam injection নেই</li>
                    <li>Google Safe Browsing ও hosting clean হিসেবে detect করে</li>
                    <li>সম্পূর্ণ premium feature unlocked, license-protected modules সহ</li>
                </ul>
                <h3>⚠️ GPL / Nulled কপি</h3>
                <ul>
                    <li>আপডেট সার্ভার connect হয় না — পুরোনো ভার্সনেই আটকে থাকতে হয়</li>
                    <li>৭০%+ ক্ষেত্রে hidden backdoor / SEO spam কোড থাকে</li>
                    <li>সাইট হ্যাক হলে hosting suspend ও Google blacklist হতে পারে</li>
                    <li>License-protected feature কাজ করে না (e.g. premium addons, cloud services)</li>
                </ul>
            </div>
        </section>

        <section id="troubleshoot" class="pb-sec">
            <h2>সাধারণ সমস্যা ও সমাধান</h2>
            <h3>"License invalid" বা "License expired" দেখাচ্ছে</h3>
            <p>একই ডোমেইন নতুন হোস্টিং-এ মাইগ্রেট করার পর সাময়িকভাবে এই মেসেজ আসতে পারে। WhatsApp-এ জানান — ২–১০ মিনিটে আমরা remote check করে re-sync করে দেবো, কোনো অতিরিক্ত চার্জ নেই। উল্লেখ্য, লাইসেন্স অর্ডারের সময় দেওয়া ডোমেইনেই lock থাকে; ভিন্ন ডোমেইনে transfer করার সুযোগ নেই।</p>
            <h3>আপডেট চাপলে কাজ করছে না</h3>
            <p>সাধারণত WordPress বা hosting-এর cache সংক্রান্ত সাময়িক সমস্যা। WP Dashboard → Updates → "Check Again" চাপুন অথবা cache clear করে পুনরায় চেষ্টা করুন — অধিকাংশ ক্ষেত্রেই সাথে সাথে নতুন ভার্সন দেখাবে। প্রয়োজন হলে WhatsApp-এ জানান, আমাদের টিম রিমোটলি চেক করে সমাধান করে দেবে।</p>
            <h3>অন্য প্লাগইনের সাথে conflict</h3>
            <p>প্রথম ৩০ দিন ফ্রি troubleshooting — error log ও স্ক্রিনশট WhatsApp-এ পাঠান, আমরা cause identify করে fix করে দেবো।</p>
            <h3>সাইট মাইগ্রেট / হোস্টিং পরিবর্তন</h3>
            <p>একই ডোমেইন রেখে নতুন হোস্টিং-এ মাইগ্রেট করলে লাইসেন্স অটোমেটিকভাবে কাজ চালিয়ে যাবে — কিছু করতে হবে না। কোনো verification issue দেখা দিলে WhatsApp-এ জানান, আমরা ফ্রিতে re-sync করে দেবো (লাইফটাইম সাপোর্ট)। তবে <strong>লাইসেন্স non-transferable</strong> — অর্ডারের সময় দেওয়া ডোমেইন বাদে অন্য কোনো ডোমেইনে activate করা যাবে না।</p>
        </section>

        <?php if ( $faqs ): ?>
        <section id="faq" class="pb-sec">
            <h2>প্রায়শই জিজ্ঞাসিত প্রশ্ণ (FAQ)</h2>
            <?php foreach ( array_slice( $faqs, 0, 20 ) as $i => $f ): if ( empty( $f['q'] ) ) continue; ?>
                <details class="pb-faq"<?php echo $i < 2 ? ' open' : ''; ?>>
                    <summary><?php echo esc_html( $f['q'] ); ?></summary>
                    <div class="ans"><?php echo esc_html( $f['a'] ?? '' ); ?></div>
                </details>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <section id="verdict" class="pb-sec">
            <h2>চূড়ান্ত মতামত</h2>
            <p>আপনি যদি <strong><?php echo esc_html( $title ); ?></strong> সাইটে ব্যবহার করতে চান কিন্তু অফিসিয়াল মূল্য বা ডলার পেমেন্টে আটকে আছেন, এবং একই সাথে GPL/nulled এর সিকিউরিটি ঝুঁকি এড়াতে চান — তাহলে আমাদের অরিজিনাল লাইসেন্স প্যাকেজ আপনার জন্য সবচেয়ে ভালো সমাধান। <?php if ( $price ): ?>মাত্র <strong>৳<?php echo esc_html( $bn( number_format( $price ) ) ); ?></strong> থেকে শুরু,<?php endif; ?> লাইফটাইম আপডেট, ফ্রি ইনস্টলেশন এবং সম্পূর্ণ বাংলা সাপোর্টের নিশ্চয়তা সহ — এর তুলনায় ভালো ডিল বাংলাদেশে আর কোথাও পাবেন না।</p>
        </section>

        <div class="pb-cta">
            <h2>🚀 আজই অর্ডার করুন</h2>
            <p><?php echo esc_html( $title ); ?> অরিজিনাল লাইসেন্স — দ্রুত ডেলিভারি, ফ্রি ইনস্টল</p>
            <div class="row">
                <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>#pricing" class="pb-btn pb-btn--primary">🛒 প্যাকেজ দেখুন ও অর্ডার করুন</a>
                <a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" class="pb-btn pb-btn--ghost">💬 WhatsApp-এ কথা বলুন</a>
            </div>
        </div>

        <div class="pb-share">
            <span>শেয়ার করুন:</span>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( home_url( '/blog/' . $slug . '/' ) ); ?>" target="_blank" rel="noopener">Facebook</a>
            <a href="https://twitter.com/intent/tweet?url=<?php echo rawurlencode( home_url( '/blog/' . $slug . '/' ) ); ?>&text=<?php echo rawurlencode( $title ); ?>" target="_blank" rel="noopener">X / Twitter</a>
            <a href="https://wa.me/?text=<?php echo rawurlencode( $title . ' — ' . home_url( '/blog/' . $slug . '/' ) ); ?>" target="_blank" rel="noopener">WhatsApp</a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo rawurlencode( home_url( '/blog/' . $slug . '/' ) ); ?>" target="_blank" rel="noopener">LinkedIn</a>
        </div>
    </div>
</article>

<?php get_footer(); ?>

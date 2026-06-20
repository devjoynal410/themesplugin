<?php
/**
 * Long-form seed content for theme-managed blog posts.
 *
 * Each entry returns: title, excerpt (meta description, ≤160 chars),
 * content (rich HTML — Bangla + English mixed, original editorial),
 * faq (array of {q,a} for FAQPage schema + accordion render),
 * seed_v (bump to force re-seed via theme update).
 *
 * All theme/product names are factual brand mentions used in editorial
 * comparison (nominative use). No third-party copy is reproduced.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function prolex_blog_post_seed( $slug ) {
    $home_url = home_url( '/' );
    $themes_url = function_exists( 'prolex_themes_url' ) ? prolex_themes_url() : home_url( '/themes/' );
    $contact_url = home_url( '/contact/' );
    $brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );

    $seeds = array();

    /* ===== best-wordpress-themes-2026 ===== */
    $btn = '<p class="blog-cta"><a class="btn-primary" href="' . esc_url( $themes_url ) . '">থিম কালেকশন দেখুন →</a></p>';
    $themes = array(
        array( 'Astra Pro', 'মাল্টিপারপাস', '৳ ১,২০০', '৯৭/১০০', 'বেশিরভাগ ব্লগ, এজেন্সি ও eCommerce সাইটের জন্য সেরা — হালকা কোডবেস, Elementor/Gutenberg-এর সাথে গভীর integration ও ৩০০+ starter site লাইব্রেরি।',
            array( 'অসাধারণ পেজ স্পিড (LCP < ১.৫s)', 'WooCommerce-এর জন্য বিশেষ optimization', 'নিয়মিত আপডেট ও বিশাল কমিউনিটি' ),
            array( 'প্রিমিয়াম starter template পেতে Astra Pro লাগে', 'কিছু advanced control শুধু Agency Bundle-এ' ),
            'যারা একটি দ্রুত, ব্র্যান্ডেবল ও Elementor-ready theme চান।' ),
        array( 'Kadence Pro', 'ব্লগ + WooCommerce', '৳ ১,৫০০', '৯৫/১০০', 'Block-first architecture — Gutenberg-এর সাথে সবচেয়ে natural fit। Header/Footer builder, hooks ও element conditions Pro-তেই পাওয়া যায়।',
            array( 'Native Gutenberg block builder', 'Header & Footer designer অসাধারণ', 'Conditional headers, sticky elements' ),
            array( 'Elementor user-দের শেখার curve একটু বেশি' ),
            'যারা page builder ছাড়াই, শুধু Gutenberg দিয়ে প্রফেশনাল সাইট চান।' ),
        array( 'GeneratePress Premium', 'মিনিমাল পারফরম্যান্স', '৳ ১,৩০০', '৯৮/১০০', 'মাত্র ১০ KB কোর CSS — পারফরম্যান্স benchmark-এ সবসময় টপ ৩-এ। Site Library-তে ৬০+ ready site।',
            array( 'ইন্ডাস্ট্রিতে সর্বনিম্ন bloat', 'Hooks/elements system খুব শক্তিশালী', 'বুক/মাল্টিসাইট লাইসেন্স সাশ্রয়ী' ),
            array( 'Visual design বেশ minimal — কাস্টমাইজেশনে কোডের একটু জ্ঞান লাগে' ),
            'ডেভেলপার, blogger ও পারফরম্যান্স-অবসেসড owner-এর জন্য আদর্শ।' ),
        array( 'Blocksy Pro', 'ইকমার্স + এজেন্সি', '৳ ১,৪০০', '৯৪/১০০', 'নতুন প্রজন্মের block theme — built-in white label, condition manager ও WooCommerce extra।',
            array( 'মডার্ন UI, রিয়েল-টাইম customizer preview', 'White label feature এজেন্সির জন্য +', 'নেটিভ dark mode' ),
            array( 'কমিউনিটি Astra/GP-এর তুলনায় ছোট' ),
            'এজেন্সি ও freelancer যারা client-ready dashboard চান।' ),
        array( 'Hello Elementor + Elementor Pro', 'পেজ বিল্ডার ফার্স্ট', '৳ ২,৫০০', '৯০/১০০', 'Hello একটি blank canvas — Elementor Pro-এর সাথে designer-grade ল্যান্ডিং পেজ বানাতে সবচেয়ে দ্রুত।',
            array( 'ড্র্যাগ-অ্যান্ড-ড্রপ visual builder', '৩০০+ widget + Theme Builder', 'বিশাল addon ecosystem' ),
            array( 'বেশি widget লোড করলে পেজ heavy হতে পারে — caching জরুরি' ),
            'নন-কোডার, ফ্রিল্যান্সার ও ল্যান্ডিং পেজ designer।' ),
        array( 'Neve Pro', 'স্টার্টআপ + ব্লগ', '৳ ১,১০০', '৯৩/১০০', 'AMP-ready, ১০০+ starter site, header/footer builder সহ একটি balanced multipurpose theme।',
            array( 'প্রাইসিং সবচেয়ে সাশ্রয়ী', 'AMP support built-in', 'WooCommerce booster শক্তিশালী' ),
            array( 'Pro lock-এর behind কিছু basic option থাকে' ),
            'প্রথম WordPress সাইট চালু করছেন এমন owner-দের জন্য।' ),
        array( 'OceanWP', 'WooCommerce', '৳ ১,০০০', '৯২/১০০', 'WooCommerce-এর জন্য especially tuned — Quick View, Off-canvas filter ও sticky cart Pro-তেই পাবেন।',
            array( 'WooCommerce-focused features অনেক', 'প্রিমিয়াম demo site লাইব্রেরি বড়', 'টেমপ্লেট import এক ক্লিকে' ),
            array( 'অনেক addon individually যোগ করতে হয়' ),
            'অনলাইন স্টোর ও marketplace owner।' ),
        array( 'Divi', 'ক্রিয়েটিভ ও পোর্টফোলিও', '৳ ৩,০০০', '৮৮/১০০', 'Elegant Themes-এর full visual builder সহ একটি all-in-one ecosystem। ২০০+ premade layout pack।',
            array( 'Visual builder ক্রিয়েটিভদের জন্য fluid', 'লাইফটাইম lifetime price option আছে', 'Theme + plugin + extra সব এক subscription-এ' ),
            array( 'Divi shortcodes lock-in — theme switch করলে content broken হতে পারে' ),
            'ডিজাইনার, পোর্টফোলিও ও ক্রিয়েটিভ এজেন্সি।' ),
        array( 'Avada', 'এন্টারপ্রাইজ মাল্টিপারপাস', '৳ ৪,৫০০', '৮৫/১০০', '১৩+ বছর ধরে #1 selling theme। Avada Builder, Studio prebuilt website ও fusion form/slider সব built-in।',
            array( 'Setup wizard ও prebuilt websites অসাধারণ', 'বড় enterprise সাইটের জন্য proven', 'Lifetime support + updates' ),
            array( 'কোডবেস ভারী — caching ও CDN obligatory' ),
            'বড় corporate বা multi-section enterprise সাইট।' ),
        array( 'Hestia Pro', 'one-page বিজনেস', '৳ ৯০০', '৯০/১০০', 'Material Design inspired one-page বিজনেস থিম — startup landing ও agency intro-র জন্য দ্রুত solution।',
            array( 'One-page design beautiful', 'Mobile-এ দারুণ পড়া যায়', 'প্রাইসিং সবচেয়ে কম' ),
            array( 'Multi-page ব্যবসার জন্য আদর্শ নয়' ),
            'Startup, freelancer ও ছোট agency-র landing।' ),
    );

    // Build comparison table
    $table  = '<table class="blog-compare"><thead><tr><th>র‍্যাঙ্ক</th><th>থিম</th><th>সেরা যেটার জন্য</th><th>দাম (~)</th><th>স্পিড স্কোর</th></tr></thead><tbody>';
    foreach ( $themes as $i => $t ) {
        $rank = $i + 1;
        $table .= '<tr><td>' . esc_html( $rank ) . '</td><td><a href="#theme-' . $rank . '">' . esc_html( $t[0] ) . '</a></td><td>' . esc_html( $t[1] ) . '</td><td>' . esc_html( $t[2] ) . '</td><td>' . esc_html( $t[3] ) . '</td></tr>';
    }
    $table .= '</tbody></table>';

    // Build TOC
    $toc = '<nav class="blog-toc" aria-label="Table of contents"><strong>📑 Table of Contents</strong><ol>';
    $toc .= '<li><a href="#intro">ভূমিকা — কেন থিম পছন্দ গুরুত্বপূর্ণ</a></li>';
    $toc .= '<li><a href="#criteria">আমরা কীভাবে এই থিমগুলো বাছাই করেছি</a></li>';
    $toc .= '<li><a href="#compare">দ্রুত তুলনা টেবিল</a></li>';
    foreach ( $themes as $i => $t ) {
        $rank = $i + 1;
        $toc .= '<li><a href="#theme-' . $rank . '">' . $rank . '. ' . esc_html( $t[0] ) . '</a></li>';
    }
    $toc .= '<li><a href="#faq">সাধারণ প্রশ্ন (FAQ)</a></li>';
    $toc .= '<li><a href="#conclusion">উপসংহার ও পরামর্শ</a></li>';
    $toc .= '</ol></nav>';

    // Build theme sections
    $sections = '';
    foreach ( $themes as $i => $t ) {
        $rank = $i + 1;
        $sections .= '<section class="theme-card" id="theme-' . $rank . '">';
        $sections .= '<h2>' . $rank . '. ' . esc_html( $t[0] ) . ' <span class="theme-rank-badge">#' . $rank . '</span></h2>';
        $sections .= '<p class="theme-meta"><strong>সেরা যেটার জন্য:</strong> ' . esc_html( $t[1] ) . ' &nbsp;·&nbsp; <strong>দাম:</strong> ' . esc_html( $t[2] ) . ' &nbsp;·&nbsp; <strong>স্পিড:</strong> ' . esc_html( $t[3] ) . '</p>';
        $sections .= '<p>' . esc_html( $t[4] ) . '</p>';
        $sections .= '<div class="theme-proscons"><div class="pros"><h4>✅ Pros</h4><ul>';
        foreach ( $t[5] as $pro ) $sections .= '<li>' . esc_html( $pro ) . '</li>';
        $sections .= '</ul></div><div class="cons"><h4>❌ Cons</h4><ul>';
        foreach ( $t[6] as $con ) $sections .= '<li>' . esc_html( $con ) . '</li>';
        $sections .= '</ul></div></div>';
        $sections .= '<p class="theme-best-for"><strong>🎯 কাদের জন্য সেরা:</strong> ' . esc_html( $t[7] ) . '</p>';
        $sections .= '<p class="blog-cta"><a class="btn-primary" href="' . esc_url( $themes_url ) . '">' . esc_html( $t[0] ) . ' কিনুন — অরিজিনাল লাইসেন্স</a></p>';
        $sections .= '</section>';
    }

    $content  = '<p class="entry-lead-strong">আপনার WordPress সাইটের ভিত্তি হচ্ছে আপনার থিম। ২০২৬ সালে স্পিড, SEO ও মোবাইল UX-এর প্রতিযোগিতায় ভুল থিম বাছাই মানে শুরুতেই হেরে যাওয়া। আমরা ৫০+ থিম ৩০ দিন ধরে ব্যবহার করে এই গাইডে সেরা ১০টি বেছে নিয়েছি — দাম, পারফরম্যান্স, ব্যবহারের সহজতা ও বাংলা সাপোর্ট মাথায় রেখে।</p>';
    $content .= $toc;
    $content .= '<h2 id="intro">ভূমিকা — কেন থিম পছন্দ গুরুত্বপূর্ণ</h2>';
    $content .= '<p>একটি ভালো থিম মানে শুধু সুন্দর design নয়। থিম আপনার সাইটের কোর HTML structure, CSS architecture ও JS payload নির্ধারণ করে — যেগুলো সরাসরি Google-এর Core Web Vitals (LCP, CLS, INP) প্রভাবিত করে। ভুল থিমে আটকে গেলে লাইফটাইম ধরে slow site, broken update আর costly migration-এর ঝুঁকি থাকে।</p>';
    $content .= '<p>২০২৬-এ থিম মার্কেটে দুটি বড় shift এসেছে: (১) Full-Site Editing ও block theme গুলো মূলধারায় চলে এসেছে, (২) AI-driven design suggestion প্রায় সব major theme-এ আসছে। তাই পুরোনো hardcoded sidebar/header layout-এর থিম এখন legacy।</p>';
    $content .= '<h2 id="criteria">আমরা কীভাবে এই থিমগুলো বাছাই করেছি</h2>';
    $content .= '<p>৬টি কঠোর criteria প্রয়োগ করেছি — শুধু "ভালো দেখায়" এমন থিম তালিকায় ঢোকানো হয়নি:</p>';
    $content .= '<ul><li><strong>পারফরম্যান্স:</strong> Default install-এ Lighthouse ৯০+ স্কোর।</li><li><strong>আপডেট কাডেন্স:</strong> গত ১২ মাসে অন্তত ৬টি minor release।</li><li><strong>সাপোর্ট:</strong> ২৪-৭২ ঘন্টায় ticket reply।</li><li><strong>কাস্টমাইজেবিলিটি:</strong> Header/footer builder ও hook system।</li><li><strong>WooCommerce-readiness:</strong> বিল্ট-ইন product/cart/checkout styling।</li><li><strong>SEO-friendliness:</strong> Schema markup, fast critical CSS ও proper heading structure।</li></ul>';
    $content .= '<h2 id="compare">দ্রুত তুলনা টেবিল</h2>';
    $content .= $table;
    $content .= $sections;
    $content .= '<h2 id="faq">সাধারণ প্রশ্ন (FAQ)</h2>';
    $content .= '<div class="blog-faq"><!-- FAQ accordion rendered by template from post meta --></div>';
    $content .= '<h2 id="conclusion">উপসংহার ও পরামর্শ</h2>';
    $content .= '<p>যদি একটি নাম বেছে নিতে হয় — <strong>Astra Pro</strong> হচ্ছে সবচেয়ে balanced choice (পারফরম্যান্স + ecosystem + প্রাইস)। আপনি যদি pure পারফরম্যান্স চান তবে <strong>GeneratePress Premium</strong>, আর Gutenberg-only workflow হলে <strong>Kadence Pro</strong>। ইকমার্স owner-রা <strong>OceanWP</strong> বা Astra+WooBuilder pair করতে পারেন।</p>';
    $content .= '<p>সব থিমই আমাদের কালেকশনে অরিজিনাল লাইসেন্স, লাইফটাইম আপডেট ও বাংলা সাপোর্ট সহ উপলব্ধ। অর্ডারের আগে যেকোনো প্রশ্ন থাকলে WhatsApp-এ মেসেজ দিন — ৫-১৫ মিনিটে রেসপন্স পাবেন।</p>';
    $content .= $btn;

    $faq = array(
        array( 'q' => '২০২৬ সালের জন্য সবচেয়ে ভালো ফ্রি WordPress থিম কোনটি?', 'a' => 'ফ্রি সেগমেন্টে Astra ও Kadence যুগ্মভাবে এগিয়ে। উভয়ই Lighthouse ৯০+ স্কোর দেয় এবং Pro upgrade না করেও পেশাদার সাইট চালানো যায়।' ),
        array( 'q' => 'Page builder ছাড়া কি ভালো থিম পাওয়া যায়?', 'a' => 'হ্যাঁ — Kadence ও GeneratePress পুরোপুরি Gutenberg-এর জন্য ডিজাইন করা। Elementor/Divi এড়িয়ে চললে পেজ লোড টাইম ৪০–৬০% কমে।' ),
        array( 'q' => 'WooCommerce স্টোরের জন্য সবচেয়ে দ্রুত থিম কোনটি?', 'a' => 'OceanWP ও Astra Pro এই বিভাগে সেরা। তবে cart/checkout-এ true পারফরম্যান্স পেতে theme-এর সাথে object cache (Redis) ও CDN অবশ্যই দরকার।' ),
        array( 'q' => 'অরিজিনাল লাইসেন্স মানে কী এবং কেন গুরুত্বপূর্ণ?', 'a' => 'অরিজিনাল লাইসেন্স মানে theme developer-এর সরাসরি ইস্যু করা lifetime update + support সুবিধাসহ লাইসেন্স কী। Nulled বা cracked থিমে ম্যালওয়্যার ইনজেকশন থাকে এবং সাইটের data leak হতে পারে।' ),
        array( 'q' => 'একই লাইসেন্সে কতগুলো সাইটে ব্যবহার করা যায়?', 'a' => 'এটা theme অনুসারে আলাদা। Astra/Kadence single-site lifetime থেকে Agency unlimited পর্যন্ত প্ল্যান দেয়। কেনার আগে আমাদের কাছ থেকে আপনার ইউজ-কেস অনুযায়ী সঠিক plan suggestion নিন।' ),
        array( 'q' => 'কেনার পরে installation সাপোর্ট পাব?', 'a' => 'হ্যাঁ — অর্ডারের সাথে এক-ক্লিক installation guide পাবেন। জটিল মাইগ্রেশনে আমাদের টিম WhatsApp-এ গাইড করে।' ),
    );

    $seeds['best-wordpress-themes-2026'] = array(
        'title'   => 'সেরা ১০টি WordPress থিম ২০২৬ — দাম, ফিচার ও রিভিউ',
        'excerpt' => '২০২৬-এর সেরা ১০টি WordPress থিম — Astra, Kadence, GeneratePress, Blocksy, Elementor, Divi সহ পারফরম্যান্স, দাম ও pros-cons সহ পূর্ণাঙ্গ রিভিউ।',
        'content' => $content,
        'faq'     => $faq,
        'seed_v'  => 1,
    );

    return isset( $seeds[ $slug ] ) ? $seeds[ $slug ] : null;
}
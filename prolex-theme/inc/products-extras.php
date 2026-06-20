<?php
/**
 * Per-product unique content (descriptions + features) to eliminate
 * duplicate-content SEO problems on /product/{slug}/ pages.
 * v3.0.4 — Themes Plugin Pixel Perfect
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'prolex_products_extras' ) ) {
function prolex_products_extras() {
    return [
        'Astra Pro' => [
            'tagline' => 'লাইটওয়েট, দ্রুত লোডিং ও সবচেয়ে কাস্টমাইজেবল WordPress থিম — ১M+ সাইটে সক্রিয়।',
            'body'    => 'Astra Pro হলো বিশ্বের সবচেয়ে জনপ্রিয় lightweight WordPress থিম। ১০০+ ready-to-import starter সাইট, Header/Footer builder, WooCommerce Pro, LearnDash ও Elementor/Gutenberg-এর জন্য full integration — সব মিলিয়ে প্রফেশনাল সাইট বানানোর কমপ্লিট সলিউশন। সাইট স্পিড ০.৫ সেকেন্ডের নিচে রাখা যায় সহজেই।',
            'features'=> [ 'Site Builder + Starter Templates', 'WooCommerce ও LearnDash Pro Add-on', 'Header/Footer Builder', 'Page-level Layout Control', 'Mega Menu Builder', 'White Label Branding', 'Custom Layouts ও Hooks API' ],
        ],
        'OceanWP' => [
            'tagline' => 'WooCommerce-friendly, multi-purpose থিম — ১৩+ premium extension সহ।',
            'body'    => 'OceanWP-এ পাচ্ছেন Ocean Extra, Sticky Header, Footer Callout, Pop-up Login, Side Panel, Product Search, Modal Window, Sales Pop, White Label সহ ১৩টি premium extension। ই-কমার্স, পোর্টফোলিও বা কর্পোরেট সাইট — যেকোনো সাইটের জন্য পারফেক্ট multi-purpose theme।',
            'features'=> [
                '১০০% অরিজিনাল OceanWP Core Extension Bundle লাইসেন্স',
                'Ocean Extra Premium (অ্যাডভান্সড মেটাবক্স ও ইম্পোর্ট/এক্সপোর্ট)',
                '১৩+ Premium Extension একসাথে এক বান্ডেলে',
                'Ocean Sticky Header (স্ক্রলে fixed header)',
                'Ocean Side Panel (অফ-ক্যানভাস সাইডবার)',
                'Ocean Pop-up Login (Ajax login/register modal)',
                'Ocean Footer Callout (footer-এর উপরে CTA strip)',
                'Ocean Modal Window (যেকোনো content পপআপে দেখান)',
                'Ocean Sales Popup (WooCommerce social proof notification)',
                'Ocean Product Sharing (single product পেইজে social share)',
                'Ocean Product Catalog Mode (ক্যাটালগ-only WooCommerce)',
                'Ocean Cookie Notice (GDPR কুকি কনসেন্ট)',
                'Ocean Custom Sidebar (পেইজ-ভিত্তিক unlimited sidebar)',
                'Ocean Posts Slider (পোস্ট থেকে ডায়নামিক slider)',
                'Ocean Portfolio (filterable portfolio module)',
                'Ocean White Label (নিজের ব্র্যান্ডে rebrand)',
                'Ocean Hooks (visual hook manager — কোডিং ছাড়াই custom code inject)',
                'Ocean Instagram Feed (Instagram gallery embed)',
                'Ocean Mega Menu Builder (multi-column mega menu)',
                'WooCommerce Deep Integration (Quick View, Floating Cart, Distraction-free checkout)',
                'Header Builder — ৬+ style + 100% responsive',
                'Footer Builder — ৫+ widget area সহ কাস্টমাইজেবল',
                '২০০+ Free Demo + Premium Demo Library (1-click import)',
                'WPML, Polylang ও Translation-ready (multi-language)',
                'Elementor, Beaver, Brizy ও Gutenberg পূর্ণ সাপোর্ট',
                'Schema.org Markup ও Rank Math/Yoast SEO অপ্টিমাইজড',
                'Lighthouse/PageSpeed 90+ পারফরম্যান্স রেডি',
                'WCAG 2.1 Accessibility ও Keyboard Navigation',
                'লাইফটাইম ফ্রি আপডেট ও Auto-Update সাপোর্ট',
                '৫-১৫ মিনিটে আমাদের লাইসেন্স দিয়ে আপনার সাইটে অ্যাক্টিভেশন + বাংলা সাপোর্ট',
            ],
        ],
        'Divi' => [
            'tagline' => 'Visual drag-and-drop builder সহ premium মাল্টিপারপাস থিম — Elegant Themes-এর ফ্ল্যাগশিপ।',
            'body'    => 'Divi-তে Visual Builder দিয়ে real-time edit, Theme Builder দিয়ে header/footer customization, ২০০+ pre-made layout pack ও ৪০+ মডিউল — সব কিছু drag-drop ভিত্তিক। নন-কোডারদের জন্য পারফেক্ট।',
            'features'=> [ 'Divi Visual Builder', 'Theme Builder', '২০০+ Pre-made Layout Packs', '৪০+ Modules', 'Split Testing', 'Role Editor', 'Bloom Email Opt-ins' ],
        ],
        'GeneratePress Premium' => [
            'tagline' => 'বিশ্বের দ্রুততম WordPress থিম — সাইট স্পিড ও SEO obsessed ডেভেলপারদের প্রথম পছন্দ।',
            'body'    => 'GeneratePress Premium মাত্র ১০KB-এর কম, কোনো bloat নেই। Site Library থেকে ৭০+ ready site ১-ক্লিকে ইম্পোর্ট করুন। Hooks, Page Headers, Secondary Nav, WooCommerce styling — সব কিছু integrated।',
            'features'=> [ '১০KB-এর কম footprint', '৭০+ Site Library Templates', 'Color, Typography, Layout Controls', 'WooCommerce Premium Add-on', 'Hooks ও Elements Module', 'Spacing Module', 'Lifetime Updates Available' ],
        ],
        'Blocksy' => [
            'tagline' => 'Gutenberg-first modern থিম — performance ও flexibility-এর পারফেক্ট ব্যালান্স।',
            'body'    => 'Blocksy Pro-তে পাচ্ছেন Header/Footer Builder, Conditional Headers, Custom Fonts, White Label, Local SEO module, Custom Account, Ajax Search সহ ১৫+ premium feature। FSE-compatible ও 100/100 PageSpeed-friendly।',
            'features'=> [ 'Gutenberg-First Design', 'Header/Footer Builder', 'Conditional Headers', 'WooCommerce Extra', 'Custom Fonts', 'White Label', 'Ajax Search ও Quick View' ],
        ],
        'Kadence Theme' => [
            'tagline' => 'Block-based modern theme — ই-কমার্স ও agency সাইটের জন্য বিল্ট।',
            'body'    => 'Kadence Pro-তে Header/Footer Addon, Header Add-ons, Elementor Pro Header, WooCommerce Addon ও Custom Fonts pack পাচ্ছেন। Starter Templates প্লাগইনের সাথে সরাসরি integrated।',
            'features'=> [ 'Kadence Blocks Pro Compatible', 'Header & Footer Addons', 'Custom Header Builder', 'WooCommerce Addon', 'Hooked Elements', 'Custom Fonts Pack', 'Local Gravatars' ],
        ],
        'Elementor Pro' => [
            'tagline' => 'বিশ্বের নং ১ WordPress page builder — ৯০+ Pro widget ও Theme Builder সহ।',
            'body'    => 'Elementor Pro দিয়ে drag-and-drop-এ pixel-perfect ডিজাইন, Theme Builder দিয়ে header/footer/single/archive টেমপ্লেট, Form, Popup, WooCommerce Builder, Motion Effects, Custom Code, Role Manager — কোডিং ছাড়াই সব।',
            'features'=> [ '৯০+ Pro Widgets', 'Theme Builder (Header/Footer/Single/Archive)', 'WooCommerce Builder', 'Popup Builder', 'Form Builder + ৮ Integration', 'Motion & Scroll Effects', 'Custom Code & Role Manager' ],
        ],
        'Crocoblock JetPlugins' => [
            'tagline' => '২০টি Jet প্লাগইনের কমপ্লিট বান্ডেল — Elementor-এর জন্য আল্টিমেট পাওয়ার-আপ।',
            'body'    => 'JetEngine, JetSmartFilters, JetBooking, JetAppointment, JetFormBuilder, JetWooBuilder, JetElements, JetBlog, JetMenu — সব Jet প্লাগইন একসাথে। Dynamic content, custom post type, listing grid, booking system — সব কিছু Elementor-এ।',
            'features'=> [ 'JetEngine (Dynamic Content)', 'JetSmartFilters', 'JetBooking + JetAppointment', 'JetFormBuilder', 'JetWooBuilder', 'JetMenu ও JetTabs', '২০+ Jet Plugin সহ Crocoblock Library' ],
        ],
        'GreenShift WP' => [
            'tagline' => 'Gutenberg-এর সবচেয়ে এডভান্সড block toolkit — Animation, Query Loop, Dynamic Data সহ।',
            'body'    => 'GreenShift-এ ৫০+ Gutenberg block, GSAP-powered animation, Query Loop Builder, Dynamic data integration, SVG generator, Custom CSS panel — সব Gutenberg native।',
            'features'=> [ '৫০+ Advanced Gutenberg Blocks', 'GSAP Animation Builder', 'Query Loop Pro', 'Dynamic Data Integration', 'SVG & Shape Generator', 'Custom CSS in Editor', 'WooCommerce Blocks Pro' ],
        ],
        'Smart Slider Pro' => [
            'tagline' => 'WordPress-এর সবচেয়ে শক্তিশালী slider ও hero builder — ১৮০+ template সহ।',
            'body'    => 'Smart Slider 3 Pro-তে ১৮০+ premium slider template, Visual Editor, Layer Animation, Background Video, WooCommerce Slider, Post Slider, Carousel Mode সহ সব কিছু।',
            'features'=> [ '১৮০+ Premium Slider Templates', 'Visual Layer Editor', 'WooCommerce ও Post Slider', 'Carousel & Showcase', 'Background Video', 'Animation Library', 'Mobile Optimized Slides' ],
        ],
        'Rank Math Pro' => [
            'tagline' => '১৭ লক্ষ সাইটের ট্রাস্টেড #1 SEO প্লাগইন — AI Content Analysis ও Schema সহ।',
            'body'    => 'Rank Math Pro-তে Google Analytics 4 integration, Advanced Schema Generator (২০+ schema type), Local SEO, Image SEO, News & Video Sitemap, Content AI, Keyword Tracker — সব Pro feature।',
            'features'=> [ 'Google Analytics 4 + Search Console', '২০+ Schema Markup Generator', 'Local SEO ও Multiple Locations', 'Image SEO Automation', 'News + Video Sitemap', 'Content AI Suggestions', 'Keyword Rank Tracker' ],
        ],
        'SEOPress' => [
            'tagline' => 'Lightweight, no-bloat SEO প্লাগইন — সাইট স্পিড না কমিয়েই full SEO control।',
            'body'    => 'SEOPress-এ XML/HTML/News/Video Sitemap, Meta robots control, Open Graph, Twitter Card, Google Analytics, Schema, Breadcrumb, Redirections — সব আছে। কোনো upsell বা ad নেই।',
            'features'=> [ 'XML/HTML/News/Video Sitemap', 'Open Graph + Twitter Cards', 'Schema Markup', 'Google Analytics Integration', 'Redirection Manager', 'Breadcrumb', 'Image SEO' ],
        ],
        'SEOPress Pro' => [
            'tagline' => 'SEOPress-এর Pro সংস্করণ — Local SEO, WooCommerce SEO, Backlinks সহ।',
            'body'    => 'Pro সংস্করণে পাচ্ছেন WooCommerce SEO, Local Business + Multi-location, Google Search Console, Backlinks Tracker, Broken Link Checker, White Label, ৪০+ Schema type।',
            'features'=> [ 'Local SEO + Multi-location', 'WooCommerce SEO', 'Google Search Console Sync', 'Backlinks Tracker', 'Broken Link Checker', 'White Label', '৪০+ Schema Types' ],
        ],
        'WP Rocket' => [
            'tagline' => 'WordPress-এর #1 cache প্লাগইন — ১ ক্লিকে PageSpeed 90+ স্কোর।',
            'body'    => 'WP Rocket-এ Page Cache, Cache Preloading, Static File Compression, Lazy Load, Database Optimization, CDN integration, Heartbeat Control — সব auto-configured।',
            'features'=> [ 'Page Cache + Browser Cache', 'GZIP Compression', 'Lazy Load Images/Iframes/Videos', 'Database Optimization', 'CDN Integration', 'Delay JavaScript Execution', 'Critical CSS Generation' ],
        ],
        'WP Compressor Pro' => [
            'tagline' => 'WordPress-এর সবচেয়ে efficient image compression টুল — WebP/AVIF সহ।',
            'body'    => 'WP Compressor Pro lossless ও lossy compression দুটোই করে, WebP/AVIF generation, Bulk optimization, CDN integration — সব auto।',
            'features'=> [ 'Lossless + Lossy Compression', 'WebP ও AVIF Conversion', 'Bulk Optimize', 'CDN Integration', 'Backup Original', 'Resize on Upload', 'Lazy Load' ],
        ],
        'OMGF Pro' => [
            'tagline' => 'Google Fonts লোকাল হোস্ট করার সেরা টুল — GDPR কমপ্লায়েন্ট ও দ্রুত।',
            'body'    => 'OMGF Pro Google Fonts-কে স্থানীয়ভাবে hosted করে, font preload করে, FOUT/FOIT সমস্যা সমাধান করে এবং GDPR কমপ্লায়েন্স নিশ্চিত করে।',
            'features'=> [ 'Local Hosting of Google Fonts', 'Auto Detect & Replace', 'Font Preload', 'Subset Optimization', 'Multisite Support', 'WP Rocket Compatibility', 'GDPR Compliant' ],
        ],
        'Imagify Pro' => [
            'tagline' => 'WP Rocket টিমের image optimization টুল — ৩ level compression সহ।',
            'body'    => 'Imagify-তে Normal, Aggressive, Ultra তিন level compression, WebP conversion, Bulk optimize, Original backup, CDN integration — Image SEO-র কমপ্লিট সলিউশন।',
            'features'=> [ 'Normal/Aggressive/Ultra Compression', 'WebP ও AVIF Conversion', 'Bulk Optimization', 'Backup Original Images', 'CDN Integration', 'Resize on Upload', 'Async Optimization' ],
        ],
        'ShortPixel Pro' => [
            'tagline' => 'PNG/JPG/GIF/WebP/AVIF — সব ফরম্যাটে স্মার্ট কম্প্রেশন।',
            'body'    => 'ShortPixel লসলেস ও লসি দুই মোড সাপোর্ট করে, PDF compression, CDN delivery, Adaptive Images, Bulk Restore — সব Pro feature পাবেন।',
            'features'=> [ 'Lossless + Lossy + Glossy', 'WebP/AVIF Generation', 'PDF Compression', 'ShortPixel CDN', 'Adaptive Images', 'Bulk Optimize + Restore', 'NextGen Format Delivery' ],
        ],
        'PixelYourSite Pro' => [
            'tagline' => 'Facebook Pixel, Google Analytics 4, TikTok Pixel — সব এক প্লাগইনে।',
            'body'    => 'PixelYourSite Pro-তে Facebook CAPI, GA4 ও Google Ads Conversion, TikTok Pixel, Pinterest, Bing — সব tracking একসাথে। WooCommerce ও EDD-র জন্য advanced e-commerce event।',
            'features'=> [ 'Facebook Pixel + CAPI', 'Google Analytics 4', 'Google Ads Conversion', 'TikTok ও Pinterest Pixel', 'Advanced WooCommerce Events', 'Dynamic Remarketing', 'GDPR & Consent Mode' ],
        ],
        'AffiliateWP' => [
            'tagline' => 'WordPress-এর সেরা affiliate marketing প্লাগইন — ১ ক্লিকে full referral system।',
            'body'    => 'AffiliateWP-তে Affiliate Dashboard, Real-time Reporting, Recurring Referrals, Coupon Tracking, Multi-tier Affiliate, Lifetime Commission, WooCommerce/EDD/MemberPress integration — সব integrated।',
            'features'=> [ 'Affiliate Registration ও Dashboard', 'Real-time Reporting', 'Recurring & Lifetime Commission', 'Coupon Code Tracking', 'Multi-tier (MLM) Support', 'PayPal Payouts', 'WooCommerce/EDD Integration' ],
        ],
        'WPForms Pro' => [
            'tagline' => '৬ মিলিয়ন+ সাইটে চলা WordPress-এর #1 drag-and-drop Form Builder।',
            'body'    => 'WPForms Pro-তে ৩০০+ ready-made template, Conditional Logic, Multi-page Form, File Upload, Payment Integration (Stripe, PayPal, Square, Authorize.Net), Email Marketing connection (Mailchimp, ActiveCampaign, ConvertKit সহ ১৫+), Survey ও Polls Add-on, Form Abandonment, Geolocation — সব Pro feature।',
            'features'=> [ 'Drag-and-Drop Form Builder', '৩০০+ Form Templates', 'Conditional Logic', 'Stripe/PayPal/Square Payment', 'Mailchimp + ১৫+ Email Marketing', 'Survey, Polls ও Quiz Forms', 'File Upload ও Form Abandonment' ],
        ],
        'MonsterInsights Pro' => [
            'tagline' => 'WordPress-এর #1 Google Analytics প্লাগইন — ৩ মিলিয়ন+ ডাউনলোড।',
            'body'    => 'MonsterInsights Pro-তে GA4 setup এক ক্লিকে, WordPress dashboard-এই real-time analytics, eCommerce Tracking (WooCommerce/EDD), Form Conversion Tracking, Custom Dimensions, Author/Category Tracking, EU Compliance, Google Optimize, Affiliate Link Tracking — কোডিং ছাড়াই সব।',
            'features'=> [ 'GA4 One-click Setup', 'Real-time Stats in WP Dashboard', 'eCommerce Conversion Tracking', 'Form Tracking Add-on', 'Custom Dimensions Add-on', 'EU Compliance (GDPR/CCPA)', 'Affiliate ও Outbound Link Tracking' ],
        ],
        'UpdraftPlus Premium' => [
            'tagline' => '৩ মিলিয়ন+ সাইটে চলা WordPress-এর #1 Backup ও Migration প্লাগইন।',
            'body'    => 'UpdraftPlus Premium-এ Scheduled Backup, Incremental Backup, Cloud Storage support (Google Drive, Dropbox, OneDrive, Amazon S3, Backblaze, UpdraftVault সহ ১৩+), Site Migration ও Cloning, Database Encryption, Multisite Support, Network/Multisite Restore, Premium Support — সব included।',
            'features'=> [ 'Scheduled ও Incremental Backup', '১৩+ Cloud Storage Destination', 'Site Migration ও Cloning Tool', 'Database Encryption', 'WordPress Multisite Support', 'Files & Database Separate Schedule', 'Premium Support + No Ads' ],
        ],
        'Wordfence Premium' => [
            'tagline' => '৫ মিলিয়ন+ সাইটের ট্রাস্টেড #1 WordPress Security প্লাগইন — Real-time Firewall সহ।',
            'body'    => 'Wordfence Premium-এ Real-time Threat Defense Feed, Real-time IP Blocklist, Real-time Malware Signature Updates, Country Blocking, Two-Factor Authentication (TOTP), Login Security, Brute Force Protection, Audit Log, Premium Support — Enterprise-grade WordPress সিকিউরিটি।',
            'features'=> [ 'Real-time Firewall Rules Update', 'Real-time IP Blocklist', 'Real-time Malware Signatures', 'Country Blocking', 'Two-Factor Authentication', 'Brute Force ও Login Security', 'Premium Support ও Site Cleaning Tools' ],
        ],
    ];
}}

/* Seeder: update existing products with unique content (runs once for v3). */
add_action( 'admin_init', 'prolex_seed_product_extras_v5', 30 );
function prolex_seed_product_extras_v5() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( get_option( 'prolex_extras_seeded_v5' ) === 'yes' ) return;
    if ( ! post_type_exists( 'prolex_product' ) ) return;

    $extras = prolex_products_extras();
    foreach ( $extras as $name => $ext ) {
        $post = get_page_by_title( $name, OBJECT, 'prolex_product' );
        if ( ! $post ) continue;

        wp_update_post([
            'ID'           => $post->ID,
            'post_excerpt' => $ext['tagline'],
            'post_content' => $ext['body'],
        ]);
        update_post_meta( $post->ID, '_prolex_features', implode( "\n", $ext['features'] ) );
        update_post_meta( $post->ID, '_prolex_tagline',  $ext['tagline'] );
    }
    update_option( 'prolex_extras_seeded_v5', 'yes' );
}

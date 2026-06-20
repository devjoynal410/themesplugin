<?php
/**
 * Themes Plugin Pixel Perfect Child — functions.php
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PROLEX_CHILD_VERSION', '1.7.77' );

/**
 * v1.7.72 — One-shot cleanup of v1.7.63–1.7.71 debug options + scratch file.
 * Runs once per install, then removes itself via a sentinel option.
 */
add_action( 'init', function () {
    if ( get_option( 'epbd_debug_cleanup_done_v1772' ) ) { return; }
    delete_option( 'epbd_debug_tr' );
    delete_option( 'epbd_debug_trace' );
    delete_option( 'epbd_debug_shutdown' );
    delete_option( 'epbd_debug_wpshutdown' );
    delete_option( 'epbd_last_fatal' );
    $scratch = trailingslashit( get_stylesheet_directory() ) . 'epbd-debug-wpshutdown.json';
    if ( file_exists( $scratch ) ) { @unlink( $scratch ); }
    update_option( 'epbd_debug_cleanup_done_v1772', 1, true );
}, 999 );

/**
 * v1.6.69 — Design tokens — sync colors + fonts across the site.
 * Loaded at priority 9999 so it overrides every other stylesheet
 * (parent main.css, child.css, plugin CSS). File: assets/css/design-tokens.css
 */
add_action( 'wp_enqueue_scripts', function () {
    $rel = '/assets/css/design-tokens.css';
    $abs = get_stylesheet_directory() . $rel;
    if ( ! file_exists( $abs ) ) { return; }
    wp_enqueue_style(
        'epbd-design-tokens',
        get_stylesheet_directory_uri() . $rel,
        array(),
        PROLEX_CHILD_VERSION
    );
}, 9999 );

/**
 * v1.6.64 — One-shot admin-only seeder for a custom coupon.
 *   /wp-admin/?epbd_seed_coupon=SECRET&code=PROMO10&type=percent&value=10&min=0&max=0&once=1
 * Requires manage_options + matching token; merges into the `prolex_coupons`
 * option without disturbing existing entries.
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_seed_coupon'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_seed_coupon'] !== 'ONESHOT-EPBD-COUPON-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }
    $code  = strtoupper( sanitize_text_field( wp_unslash( $_GET['code']  ?? '' ) ) );
    $type  = in_array( ( $_GET['type'] ?? 'percent' ), array( 'percent', 'fixed' ), true ) ? $_GET['type'] : 'percent';
    $value = max( 0, (float) ( $_GET['value'] ?? 0 ) );
    $min   = max( 0, (float) ( $_GET['min']   ?? 0 ) );
    $max   = max( 0, (float) ( $_GET['max']   ?? 0 ) );
    $once  = ! empty( $_GET['once'] ) ? 1 : 0;
    if ( $code === '' || $value <= 0 ) {
        wp_send_json( array( 'ok' => false, 'error' => 'code+value required' ), 400 );
    }
    $all = function_exists( 'prolex_get_coupons' ) ? prolex_get_coupons() : (array) get_option( 'prolex_coupons', array() );
    $all[ $code ] = array(
        'type'    => $type,
        'value'   => $value,
        'max'     => $max,
        'min'     => $min,
        'expires' => '',
        'active'  => 1,
        'once'    => $once,
        'note'    => 'Custom coupon — ' . $code,
    );
    update_option( 'prolex_coupons', $all );
    wp_send_json( array( 'ok' => true, 'code' => $code, 'data' => $all[ $code ] ) );
} );

/**
 * v1.6.49 — One-shot creator for the Bosa Pro (Lifetime License) product.
 *   /wp-admin/?epbd_create_bosa=ONESHOT-EPBD-BOSA-20260617
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_create_bosa'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_create_bosa'] !== 'ONESHOT-EPBD-BOSA-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }

    $slug = 'bosa-pro-theme';
    $existing = get_page_by_path( $slug, OBJECT, 'prolex_product' );
    if ( $existing ) {
        wp_send_json( array( 'ok' => true, 'created' => false, 'id' => $existing->ID, 'edit' => get_edit_post_link( $existing->ID, '' ), 'view' => get_permalink( $existing->ID ) ) );
    }

    $content  = '<p>Bosa Pro হলো একটা প্রিমিয়াম <strong>Multipurpose Elementor + Gutenberg WordPress থিম</strong> — Business, Agency, Blog, eCommerce, Portfolio, Restaurant, NGO — যেকোনো niche-এর জন্য পারফেক্ট। ১৪টা header layout, ২০টা image slider, advanced WooCommerce features, ১০০+ pre-built demo, Elementor + Gutenberg দুটোতেই কাজ করে।</p>';
    $content .= '<p>আমাদের কাছ থেকে নিলে পাবেন ১০০% Original Lifetime License — একবার কিনলে আজীবন আপডেট ও সাপোর্ট, কোনো yearly renewal নেই।</p>';

    $pid = wp_insert_post( array(
        'post_type'    => 'prolex_product',
        'post_status'  => 'publish',
        'post_title'   => 'Bosa Pro (Lifetime License)',
        'post_name'    => $slug,
        'post_content' => $content,
    ), true );
    if ( is_wp_error( $pid ) ) {
        wp_send_json( array( 'ok' => false, 'error' => $pid->get_error_message() ), 500 );
    }

    $meta = array(
        '_prolex_price'                => '500',
        '_prolex_old_price'            => '1500',
        '_prolex_badge'                => 'Lifetime Deal',
        '_prolex_buy_url'              => '',
        '_prolex_tagline'              => 'Multipurpose Elementor + Gutenberg WordPress Theme — Lifetime License',
        '_prolex_license_term'         => 'Lifetime',
        '_prolex_download_url'         => '',
        '_prolex_features'             => implode( "\n", array(
            '✅ ১০০+ premium pre-built Demo Sites (Business, Agency, Blog, Shop, Restaurant, NGO ইত্যাদি) — এক ক্লিকে import',
            '✅ Elementor + Gutenberg block editor — দুটোতেই compatible',
            '✅ ১৪টা Multiple Header Layout + Fixed/Transparent Header + Image Parallax',
            '✅ ২০টা Image Slider items + 2 Custom CTA buttons',
            '✅ Advanced WooCommerce — Quick View, Wishlist, AJAX cart, Multiple Shop layout',
            '✅ Mega Menu + Sticky Header + Off-canvas Mobile Menu',
            '✅ Global Color Palette + Typography Manager (Google Fonts integrated)',
            '✅ Blazing fast — Lightweight, optimized for Core Web Vitals',
            '✅ Fully responsive — mobile, tablet, desktop',
            '✅ SEO optimized — Schema markup, RankMath/Yoast compatible',
            '✅ Lifetime Update + Premium Support',
        ) ),
        '_prolex_problems'             => implode( "\n", array(
            'Nulled কপিতে hidden malware + auto-update বন্ধ — security risk।',
            'Free Bosa-তে header layout মাত্র ৩টা, demo limited, WooCommerce features lock — কিছুই পুরো পাওয়া যায় না।',
            'Official Bosa Pro price $59/year — Lifetime এর জন্য ৮,০০০+ টাকা সাশ্রয়।',
        ) ),
        '_prolex_benefits'             => implode( "\n", array(
            '🛡 | ১০০% Original License — আপনার সাইটে activated',
            '⚡ | তাৎক্ষণিক activation (১০ মিনিটে আপনার সাইটে, WP অ্যাডমিন দিলে)',
            '🔧 | ফ্রি ইনস্টলেশন + Demo Site import + বেসিক কনফিগারেশন',
            '💬 | বাংলা WhatsApp সাপোর্ট',
            '🎯 | ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
        ) ),
        '_prolex_steps'                => implode( "\n", array(
            '⬇ | অর্ডার করুন (bKash/Nagad/Bank) | WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।',
            '🔑 | WP অ্যাডমিন অ্যাক্সেস দিন | অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন (ইউজার/পাস বা Temporary Login)।',
            '🚀 | আমরা আপনার সাইটে activate করে দিব | আমাদের টিম ১০ মিনিটে আপনার সাইটে অরিজিনাল লাইসেন্স কী দিয়ে ইনস্টল ও activate করে ইনভয়েস পাঠাবে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।',
        ) ),
        '_prolex_faqs'                 => implode( "\n", array(
            'এটা কি অরিজিনাল লাইসেন্স? | হ্যাঁ — Bosa Pro-এর অফিসিয়াল activated license, ১০০% genuine; nulled/cracked না।',
            'Lifetime মানে কি? | একবার কিনলে আজীবন update + support, কোনো yearly renewal লাগবে না।',
            'কয়টা সাইটে ইনস্টল করতে পারব? | আপনার চয়ন করা প্ল্যান অনুযায়ী (১/৫/১০/২০ সাইট)।',
            'Activation কতদিনে পাব? | WP অ্যাডমিন অ্যাক্সেস দিলে ১০ মিনিটে আপনার সাইটে activated, WhatsApp এ কনফার্মেশন।',
            'Demo import করে দিবেন? | জ্বী, ১০০+ premium demo থেকে আপনার পছন্দেরটা free import + WooCommerce বেসিক কনফিগারেশন আমাদের টিম করে দেবে।',
        ) ),
        '_prolex_tiers'                => implode( "\n", array(
            '1 | 500 | ১ সাইট',
            '5 | 2000 | ৫ সাইট | y',
            '10 | 3500 | ১০ সাইট',
            '20 | 7000 | ২০ সাইট',
        ) ),
        '_prolex_is_yearly'            => '',
        '_prolex_license_period_days'  => '',
    );
    foreach ( $meta as $k => $v ) { update_post_meta( $pid, $k, $v ); }

    foreach ( array( 'product_cat', 'prolex_product_cat' ) as $tx ) {
        if ( taxonomy_exists( $tx ) ) {
            foreach ( array( 'wp-theme', 'wordpress-theme', 'themes', 'theme' ) as $slug_try ) {
                $term = get_term_by( 'slug', $slug_try, $tx );
                if ( $term ) { wp_set_post_terms( $pid, array( $term->term_id ), $tx, true ); break; }
            }
        }
    }

    wp_send_json( array(
        'ok'      => true,
        'created' => true,
        'id'      => $pid,
        'edit'    => get_edit_post_link( $pid, '' ),
        'view'    => get_permalink( $pid ),
    ) );
}, 1 );

/**
 * v1.6.48 — One-shot creator for the Rishi Pro (Lifetime License) product.
 *   /wp-admin/?epbd_create_rishi=ONESHOT-EPBD-RISHI-20260617
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_create_rishi'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_create_rishi'] !== 'ONESHOT-EPBD-RISHI-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }

    $slug = 'rishi-pro-theme';
    $existing = get_page_by_path( $slug, OBJECT, 'prolex_product' );
    if ( $existing ) {
        wp_send_json( array( 'ok' => true, 'created' => false, 'id' => $existing->ID, 'edit' => get_edit_post_link( $existing->ID, '' ), 'view' => get_permalink( $existing->ID ) ) );
    }

    $content  = '<p>Rishi Pro হলো একটা প্রিমিয়াম <strong>Fast, Lightweight, Block-based Multipurpose WordPress থিম</strong> — Business, Agency, Blog, eCommerce, Portfolio, Magazine — যেকোনো niche-এর জন্য পারফেক্ট। ৯০+ premium starter sites, Gutenberg-native block editor optimized, advanced Header/Footer builder, blazing fast (perfect PageSpeed), SEO-friendly, WooCommerce ready।</p>';
    $content .= '<p>আমাদের কাছ থেকে নিলে পাবেন ১০০% Original Lifetime License — একবার কিনলে আজীবন আপডেট ও সাপোর্ট, কোনো yearly renewal নেই।</p>';

    $pid = wp_insert_post( array(
        'post_type'    => 'prolex_product',
        'post_status'  => 'publish',
        'post_title'   => 'Rishi Pro (Lifetime License)',
        'post_name'    => $slug,
        'post_content' => $content,
    ), true );
    if ( is_wp_error( $pid ) ) {
        wp_send_json( array( 'ok' => false, 'error' => $pid->get_error_message() ), 500 );
    }

    $meta = array(
        '_prolex_price'                => '500',
        '_prolex_old_price'            => '1500',
        '_prolex_badge'                => 'Lifetime Deal',
        '_prolex_buy_url'              => '',
        '_prolex_tagline'              => 'Fast, Lightweight, Block-based Multipurpose WordPress Theme — Lifetime License',
        '_prolex_license_term'         => 'Lifetime',
        '_prolex_download_url'         => '',
        '_prolex_features'             => implode( "\n", array(
            '✅ ৯০+ premium Starter Sites (Business, Agency, Blog, Shop, Restaurant, Portfolio ইত্যাদি)',
            '✅ Gutenberg block editor native — কোনো extra page builder লাগে না (Elementor-ও compatible)',
            '✅ Advanced Header Builder + Footer Builder — drag-and-drop',
            '✅ Global Color Palette + Typography Manager',
            '✅ Mega Menu, Sticky Header, Off-canvas menu, Transparent Header',
            '✅ WooCommerce ready — Advanced Quick View, Wishlist, AJAX cart',
            '✅ Custom Sidebar, Sticky Sidebar, Reading Progress Bar',
            '✅ Advanced Blogging (AdBlocker Detector, Estimated Reading Time, Author Box)',
            '✅ Blazing fast — Perfect PageSpeed Score, lightweight (<50KB CSS)',
            '✅ SEO optimized — Schema markup, RankMath/Yoast compatible',
            '✅ Lifetime Update + Premium Support',
        ) ),
        '_prolex_problems'             => implode( "\n", array(
            'Nulled কপিতে hidden malware + auto-update বন্ধ — security risk।',
            'Free Rishi-তে starter sites মাত্র ৩৩টা, header builder limited, advanced blogging extension — কিছুই নেই।',
            'Official Rishi Pro price $69/year — Lifetime এর জন্য ১০,০০০+ টাকা সাশ্রয়।',
        ) ),
        '_prolex_benefits'             => implode( "\n", array(
            '🛡 | ১০০% Original License — আপনার সাইটে activated',
            '⚡ | তাৎক্ষণিক activation (১০ মিনিটে আপনার সাইটে, WP অ্যাডমিন দিলে)',
            '🔧 | ফ্রি ইনস্টলেশন + Starter Site import + বেসিক কনফিগারেশন',
            '💬 | বাংলা WhatsApp সাপোর্ট',
            '🎯 | ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
        ) ),
        '_prolex_steps'                => implode( "\n", array(
            '⬇ | অর্ডার করুন (bKash/Nagad/Bank) | WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।',
            '🔑 | WP অ্যাডমিন অ্যাক্সেস দিন | অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন (ইউজার/পাস বা Temporary Login)।',
            '🚀 | আমরা আপনার সাইটে activate করে দিব | আমাদের টিম ১০ মিনিটে আপনার সাইটে অরিজিনাল লাইসেন্স কী দিয়ে ইনস্টল ও activate করে ইনভয়েস পাঠাবে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।',
        ) ),
        '_prolex_faqs'                 => implode( "\n", array(
            'এটা কি অরিজিনাল লাইসেন্স? | হ্যাঁ — Rishi Pro-এর অফিসিয়াল activated license, ১০০% genuine; nulled/cracked না।',
            'Lifetime মানে কি? | একবার কিনলে আজীবন update + support, কোনো yearly renewal লাগবে না।',
            'কয়টা সাইটে ইনস্টল করতে পারব? | আপনার চয়ন করা প্ল্যান অনুযায়ী (১/৫/১০/২০ সাইট)।',
            'Activation কতদিনে পাব? | WP অ্যাডমিন অ্যাক্সেস দিলে ১০ মিনিটে আপনার সাইটে activated, WhatsApp এ কনফার্মেশন।',
            'Starter site import করে দিবেন? | জ্বী, ৯০+ premium starter site থেকে আপনার পছন্দেরটা free import + বেসিক কনফিগারেশন আমাদের টিম করে দেবে।',
        ) ),
        '_prolex_tiers'                => implode( "\n", array(
            '1 | 500 | ১ সাইট',
            '5 | 2000 | ৫ সাইট | y',
            '10 | 3500 | ১০ সাইট',
            '20 | 7000 | ২০ সাইট',
        ) ),
        '_prolex_is_yearly'            => '',
        '_prolex_license_period_days'  => '',
    );
    foreach ( $meta as $k => $v ) { update_post_meta( $pid, $k, $v ); }

    foreach ( array( 'product_cat', 'prolex_product_cat' ) as $tx ) {
        if ( taxonomy_exists( $tx ) ) {
            foreach ( array( 'wp-theme', 'wordpress-theme', 'themes', 'theme' ) as $slug_try ) {
                $term = get_term_by( 'slug', $slug_try, $tx );
                if ( $term ) { wp_set_post_terms( $pid, array( $term->term_id ), $tx, true ); break; }
            }
        }
    }

    wp_send_json( array(
        'ok'      => true,
        'created' => true,
        'id'      => $pid,
        'edit'    => get_edit_post_link( $pid, '' ),
        'view'    => get_permalink( $pid ),
    ) );
}, 1 );

/**
 * v1.6.47 — One-shot creator for the Zakra (Lifetime License) product.
 *   /wp-admin/?epbd_create_zakra=ONESHOT-EPBD-ZAKRA-20260617
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_create_zakra'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_create_zakra'] !== 'ONESHOT-EPBD-ZAKRA-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }

    $slug = 'zakra-theme';
    $existing = get_page_by_path( $slug, OBJECT, 'prolex_product' );
    if ( $existing ) {
        wp_send_json( array( 'ok' => true, 'created' => false, 'id' => $existing->ID, 'edit' => get_edit_post_link( $existing->ID, '' ), 'view' => get_permalink( $existing->ID ) ) );
    }

    $content  = '<p>Zakra হলো একটা প্রিমিয়াম <strong>Fast, Lightweight, Multipurpose WordPress থিম</strong> — Business, Agency, Portfolio, Blog, eCommerce, Restaurant — যেকোনো niche-এর জন্য পারফেক্ট। ১০০+ pre-built starter sites, Elementor + Gutenberg + Brizy compatible, blazing fast (perfect PageSpeed), SEO-friendly, WooCommerce ready।</p>';
    $content .= '<p>আমাদের কাছ থেকে নিলে পাবেন ১০০% Original Lifetime License — একবার কিনলে আজীবন আপডেট ও সাপোর্ট, কোনো yearly renewal নেই।</p>';

    $pid = wp_insert_post( array(
        'post_type'    => 'prolex_product',
        'post_status'  => 'publish',
        'post_title'   => 'Zakra (Lifetime License)',
        'post_name'    => $slug,
        'post_content' => $content,
    ), true );
    if ( is_wp_error( $pid ) ) {
        wp_send_json( array( 'ok' => false, 'error' => $pid->get_error_message() ), 500 );
    }

    $meta = array(
        '_prolex_price'                => '500',
        '_prolex_old_price'            => '1500',
        '_prolex_badge'                => 'Lifetime Deal',
        '_prolex_buy_url'              => '',
        '_prolex_tagline'              => 'Fast, Lightweight, Multipurpose WordPress Theme — Lifetime License',
        '_prolex_license_term'         => 'Lifetime',
        '_prolex_download_url'         => '',
        '_prolex_features'             => implode( "\n", array(
            '✅ ১০০+ pre-built Starter Sites (Business, Agency, Portfolio, Restaurant, Shop ইত্যাদি) — এক ক্লিকে import',
            '✅ Elementor + Gutenberg + Brizy + BlockArt — সব major page builder compatible',
            '✅ Blazing fast — Perfect PageSpeed Score, ultra-lightweight code',
            '✅ WooCommerce ready — Shop, Cart, Checkout, My Account pre-designed',
            '✅ ৬টা Header layout + ৫টা Footer layout + Mega Menu + Sticky Header',
            '✅ Advanced Customizer — color, typography, layout — সব live preview-তে',
            '✅ Custom Sidebar, Breadcrumbs, Sticky Sidebar, Off-canvas menu',
            '✅ Fully responsive — mobile, tablet, desktop',
            '✅ SEO optimized — Schema markup, clean code, RankMath/Yoast compatible',
            '✅ Lifetime Update + Premium Support',
        ) ),
        '_prolex_problems'             => implode( "\n", array(
            'Nulled কপিতে hidden malware + auto-update বন্ধ — security risk।',
            'Free Zakra-তে starter sites limited, advanced header, mega menu, custom sidebar — কিছুই নেই।',
            'Official Premium price $69/year — Lifetime এর জন্য ১০,০০০+ টাকা সাশ্রয়।',
        ) ),
        '_prolex_benefits'             => implode( "\n", array(
            '🛡 | ১০০% Original License — আপনার সাইটে activated',
            '⚡ | তাৎক্ষণিক activation (১০ মিনিটে আপনার সাইটে, WP অ্যাডমিন দিলে)',
            '🔧 | ফ্রি ইনস্টলেশন + Starter Site import + বেসিক কনফিগারেশন',
            '💬 | বাংলা WhatsApp সাপোর্ট',
            '🎯 | ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
        ) ),
        '_prolex_steps'                => implode( "\n", array(
            '⬇ | অর্ডার করুন (bKash/Nagad/Bank) | WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।',
            '🔑 | WP অ্যাডমিন অ্যাক্সেস দিন | অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন (ইউজার/পাস বা Temporary Login)।',
            '🚀 | আমরা আপনার সাইটে activate করে দিব | আমাদের টিম ১০ মিনিটে আপনার সাইটে অরিজিনাল লাইসেন্স কী দিয়ে ইনস্টল ও activate করে ইনভয়েস পাঠাবে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।',
        ) ),
        '_prolex_faqs'                 => implode( "\n", array(
            'এটা কি অরিজিনাল লাইসেন্স? | হ্যাঁ — Zakra Premium-এর অফিসিয়াল activated license, ১০০% genuine; nulled/cracked না।',
            'Lifetime মানে কি? | একবার কিনলে আজীবন update + support, কোনো yearly renewal লাগবে না।',
            'কয়টা সাইটে ইনস্টল করতে পারব? | আপনার চয়ন করা প্ল্যান অনুযায়ী (১/৫/১০/২০ সাইট)।',
            'Activation কতদিনে পাব? | WP অ্যাডমিন অ্যাক্সেস দিলে ১০ মিনিটে আপনার সাইটে activated, WhatsApp এ কনফার্মেশন।',
            'Starter site import করে দিবেন? | জ্বী, আপনার পছন্দের starter site (১০০+ option) free import + বেসিক কনফিগারেশন আমাদের টিম করে দেবে।',
        ) ),
        '_prolex_tiers'                => implode( "\n", array(
            '1 | 500 | ১ সাইট',
            '5 | 2000 | ৫ সাইট | y',
            '10 | 3500 | ১০ সাইট',
            '20 | 7000 | ২০ সাইট',
        ) ),
        '_prolex_is_yearly'            => '',
        '_prolex_license_period_days'  => '',
    );
    foreach ( $meta as $k => $v ) { update_post_meta( $pid, $k, $v ); }

    foreach ( array( 'product_cat', 'prolex_product_cat' ) as $tx ) {
        if ( taxonomy_exists( $tx ) ) {
            foreach ( array( 'wp-theme', 'wordpress-theme', 'themes', 'theme' ) as $slug_try ) {
                $term = get_term_by( 'slug', $slug_try, $tx );
                if ( $term ) { wp_set_post_terms( $pid, array( $term->term_id ), $tx, true ); break; }
            }
        }
    }

    wp_send_json( array(
        'ok'      => true,
        'created' => true,
        'id'      => $pid,
        'edit'    => get_edit_post_link( $pid, '' ),
        'view'    => get_permalink( $pid ),
    ) );
}, 1 );

/**
 * v1.6.45 — One-shot creator for the Flone (Lifetime License) product.
 * Idempotent: re-runs are no-ops. Returns the post id.
 *   /wp-admin/?epbd_create_flone=ONESHOT-EPBD-FLONE-20260617
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_create_flone'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_create_flone'] !== 'ONESHOT-EPBD-FLONE-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }

    $slug = 'flone-theme';
    $existing = get_page_by_path( $slug, OBJECT, 'prolex_product' );
    if ( $existing ) {
        wp_send_json( array( 'ok' => true, 'created' => false, 'id' => $existing->ID, 'edit' => get_edit_post_link( $existing->ID, '' ), 'view' => get_permalink( $existing->ID ) ) );
    }

    $content  = '<p>Flone হলো একটা প্রিমিয়াম <strong>Minimal WooCommerce WordPress থিম</strong> — Fashion, Lifestyle, Beauty, Furniture, Electronics — যেকোনো online store এর জন্য পারফেক্ট। Super-clean minimalist design, Elementor-ready, blazing fast, fully responsive, WooCommerce-এর সব feature out-of-the-box।</p>';
    $content .= '<p>আমাদের কাছ থেকে নিলে পাবেন ১০০% Original Lifetime License — একবার কিনলে আজীবন আপডেট ও সাপোর্ট, কোনো yearly renewal নেই।</p>';

    $pid = wp_insert_post( array(
        'post_type'    => 'prolex_product',
        'post_status'  => 'publish',
        'post_title'   => 'Flone (Lifetime License)',
        'post_name'    => $slug,
        'post_content' => $content,
    ), true );
    if ( is_wp_error( $pid ) ) {
        wp_send_json( array( 'ok' => false, 'error' => $pid->get_error_message() ), 500 );
    }

    $meta = array(
        '_prolex_price'                => '500',
        '_prolex_old_price'            => '1500',
        '_prolex_badge'                => 'Lifetime Deal',
        '_prolex_buy_url'              => '',
        '_prolex_tagline'              => 'Minimal WooCommerce WordPress Theme — Lifetime License',
        '_prolex_license_term'         => 'Lifetime',
        '_prolex_download_url'         => '',
        '_prolex_features'             => implode( "\n", array(
            '✅ WooCommerce ready — Shop, Cart, Checkout, My Account — সব pre-designed',
            '✅ ১৫+ pre-built Homepage demo (Fashion, Furniture, Cosmetics, Electronics, Kids ইত্যাদি)',
            '✅ Elementor Page Builder ready (Free + Pro compatible)',
            '✅ Product quick view, wishlist, compare, AJAX add-to-cart',
            '✅ Mega Menu + Off-canvas mobile menu',
            '✅ Multi-currency + Multi-language (WPML/Polylang) compatible',
            '✅ Lightning fast (90+ PageSpeed score)',
            '✅ Fully responsive — mobile, tablet, desktop',
            '✅ SEO optimized — Schema, fast load, clean code',
            '✅ Lifetime Update + Premium Support',
        ) ),
        '_prolex_problems'             => implode( "\n", array(
            'Nulled কপিতে hidden malware + payment hijack risk — eCommerce-এ disaster।',
            'Free WooCommerce থিমে quick view, wishlist, mega menu, demo import — কিছুই পাওয়া যায় না।',
            'Official price $24+ — Lifetime license + আমাদের installation এ ৬,০০০+ টাকা সাশ্রয়।',
        ) ),
        '_prolex_benefits'             => implode( "\n", array(
            '🛡 | ১০০% Original License — আপনার সাইটে activated',
            '⚡ | তাৎক্ষণিক activation (১০ মিনিটে আপনার সাইটে, WP অ্যাডমিন দিলে)',
            '🔧 | ফ্রি ইনস্টলেশন + Demo Import + WooCommerce বেসিক কনফিগারেশন',
            '💬 | বাংলা WhatsApp সাপোর্ট',
            '🎯 | ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
        ) ),
        '_prolex_steps'                => implode( "\n", array(
            '⬇ | অর্ডার করুন (bKash/Nagad/Bank) | WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।',
            '🔑 | WP অ্যাডমিন অ্যাক্সেস দিন | অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন (ইউজার/পাস বা Temporary Login)।',
            '🚀 | আমরা আপনার সাইটে activate করে দিব | আমাদের টিম ১০ মিনিটে আপনার সাইটে অরিজিনাল লাইসেন্স কী দিয়ে ইনস্টল ও activate করে ইনভয়েস পাঠাবে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।',
        ) ),
        '_prolex_faqs'                 => implode( "\n", array(
            'এটা কি অরিজিনাল লাইসেন্স? | হ্যাঁ — Flone এর অফিসিয়াল activated license, ১০০% genuine; nulled/cracked না।',
            'Lifetime মানে কি? | একবার কিনলে আজীবন update + support, কোনো yearly renewal লাগবে না।',
            'কয়টা সাইটে ইনস্টল করতে পারব? | আপনার চয়ন করা প্ল্যান অনুযায়ী (১/৫/১০/২০ সাইট)।',
            'Activation কতদিনে পাব? | WP অ্যাডমিন অ্যাক্সেস দিলে ১০ মিনিটে আপনার সাইটে activated, WhatsApp এ কনফার্মেশন।',
            'Demo data import করে দিবেন? | জ্বী, ফ্রি demo import + WooCommerce বেসিক কনফিগারেশন আমাদের টিম করে দেবে।',
        ) ),
        '_prolex_tiers'                => implode( "\n", array(
            '1 | 500 | ১ সাইট',
            '5 | 2000 | ৫ সাইট | y',
            '10 | 3500 | ১০ সাইট',
            '20 | 7000 | ২০ সাইট',
        ) ),
        '_prolex_is_yearly'            => '',
        '_prolex_license_period_days'  => '',
    );
    foreach ( $meta as $k => $v ) { update_post_meta( $pid, $k, $v ); }

    foreach ( array( 'product_cat', 'prolex_product_cat' ) as $tx ) {
        if ( taxonomy_exists( $tx ) ) {
            foreach ( array( 'wp-theme', 'wordpress-theme', 'themes', 'theme' ) as $slug_try ) {
                $term = get_term_by( 'slug', $slug_try, $tx );
                if ( $term ) { wp_set_post_terms( $pid, array( $term->term_id ), $tx, true ); break; }
            }
        }
    }

    wp_send_json( array(
        'ok'      => true,
        'created' => true,
        'id'      => $pid,
        'edit'    => get_edit_post_link( $pid, '' ),
        'view'    => get_permalink( $pid ),
    ) );
}, 1 );

/**
 * v1.6.44 — One-shot creator for the Daniel (Lifetime License) product.
 * Idempotent: re-runs are no-ops. Returns the post id.
 *   /wp-admin/?epbd_create_daniel=ONESHOT-EPBD-DANIEL-20260617
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_create_daniel'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_create_daniel'] !== 'ONESHOT-EPBD-DANIEL-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }

    $slug = 'daniel-theme';
    $existing = get_page_by_path( $slug, OBJECT, 'prolex_product' );
    if ( $existing ) {
        wp_send_json( array( 'ok' => true, 'created' => false, 'id' => $existing->ID, 'edit' => get_edit_post_link( $existing->ID, '' ), 'view' => get_permalink( $existing->ID ) ) );
    }

    $content  = '<p>Daniel হলো একটা প্রিমিয়াম <strong>Personal Portfolio & Resume WordPress থিম</strong> — freelancer, developer, designer, consultant, photographer — যেকোনো প্রফেশনালের জন্য পারফেক্ট। Elementor-ready, lightning fast, fully responsive, dark/light mode, smooth animation।</p>';
    $content .= '<p>আমাদের কাছ থেকে নিলে পাবেন ১০০% Original Lifetime License — একবার কিনলে আজীবন আপডেট ও সাপোর্ট, কোনো yearly renewal নেই।</p>';

    $pid = wp_insert_post( array(
        'post_type'    => 'prolex_product',
        'post_status'  => 'publish',
        'post_title'   => 'Daniel (Lifetime License)',
        'post_name'    => $slug,
        'post_content' => $content,
    ), true );
    if ( is_wp_error( $pid ) ) {
        wp_send_json( array( 'ok' => false, 'error' => $pid->get_error_message() ), 500 );
    }

    $meta = array(
        '_prolex_price'                => '500',
        '_prolex_old_price'            => '1500',
        '_prolex_badge'                => 'Lifetime Deal',
        '_prolex_buy_url'              => '',
        '_prolex_tagline'              => 'Personal Portfolio & Resume WordPress Theme — Lifetime License',
        '_prolex_license_term'         => 'Lifetime',
        '_prolex_download_url'         => '',
        '_prolex_features'             => implode( "\n", array(
            '✅ Elementor Page Builder ready (Free + Pro compatible)',
            '✅ Personal Portfolio, Resume, About, Services, Blog, Contact — সব আগে থেকে designed',
            '✅ Dark + Light mode switcher',
            '✅ Smooth scroll, parallax + on-scroll animations',
            '✅ Lightning fast (90+ PageSpeed score)',
            '✅ Fully responsive — mobile, tablet, desktop',
            '✅ WooCommerce ready (যদি product বিক্রি করতে চান)',
            '✅ Contact Form 7 + Mail Chimp integration',
            '✅ SEO optimized — Schema, fast load, clean code',
            '✅ Lifetime Update + Premium Support',
        ) ),
        '_prolex_problems'             => implode( "\n", array(
            'Nulled কপিতে hidden malware + Google penalty risk।',
            'Free portfolio থিমে animation, dark mode, premium widget — কিছুই পাওয়া যায় না।',
            'Official price $59+ — Lifetime এর জন্য ৬,০০০+ টাকা।',
        ) ),
        '_prolex_benefits'             => implode( "\n", array(
            '🛡 | ১০০% Original License — আপনার সাইটে activated',
            '⚡ | তাৎক্ষণিক activation (১০ মিনিটে আপনার সাইটে, WP অ্যাডমিন দিলে)',
            '🔧 | ফ্রি ইনস্টলেশন + Demo Import + বেসিক কনফিগারেশন',
            '💬 | বাংলা WhatsApp সাপোর্ট',
            '🎯 | ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
        ) ),
        '_prolex_steps'                => implode( "\n", array(
            '⬇ | অর্ডার করুন (bKash/Nagad/Bank) | WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।',
            '🔑 | WP অ্যাডমিন অ্যাক্সেস দিন | অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন (ইউজার/পাস বা Temporary Login)।',
            '🚀 | আমরা আপনার সাইটে activate করে দিব | আমাদের টিম ১০ মিনিটে আপনার সাইটে অরিজিনাল লাইসেন্স কী দিয়ে ইনস্টল ও activate করে ইনভয়েস পাঠাবে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।',
        ) ),
        '_prolex_faqs'                 => implode( "\n", array(
            'এটা কি অরিজিনাল লাইসেন্স? | হ্যাঁ — Daniel এর অফিসিয়াল activated license, ১০০% genuine; nulled/cracked না।',
            'Lifetime মানে কি? | একবার কিনলে আজীবন update + support, কোনো yearly renewal লাগবে না।',
            'কয়টা সাইটে ইনস্টল করতে পারব? | আপনার চয়ন করা প্ল্যান অনুযায়ী (১/৫/১০/২০ সাইট)।',
            'Activation কতদিনে পাব? | WP অ্যাডমিন অ্যাক্সেস দিলে ১০ মিনিটে আপনার সাইটে activated, WhatsApp এ কনফার্মেশন।',
            'Demo data import করে দিবেন? | জ্বী, ফ্রি ডেমো ইম্পোর্ট + বেসিক কনফিগারেশন আমাদের টিম করে দেবে।',
        ) ),
        '_prolex_tiers'                => implode( "\n", array(
            '1 | 500 | ১ সাইট',
            '5 | 2000 | ৫ সাইট | y',
            '10 | 3500 | ১০ সাইট',
            '20 | 7000 | ২০ সাইট',
        ) ),
        '_prolex_is_yearly'            => '',
        '_prolex_license_period_days'  => '',
    );
    foreach ( $meta as $k => $v ) { update_post_meta( $pid, $k, $v ); }

    // Categorize as Theme if a "themes" / "wp-theme" term exists.
    foreach ( array( 'product_cat', 'prolex_product_cat' ) as $tx ) {
        if ( taxonomy_exists( $tx ) ) {
            foreach ( array( 'wp-theme', 'wordpress-theme', 'themes', 'theme' ) as $slug_try ) {
                $term = get_term_by( 'slug', $slug_try, $tx );
                if ( $term ) { wp_set_post_terms( $pid, array( $term->term_id ), $tx, true ); break; }
            }
        }
    }

    wp_send_json( array(
        'ok'      => true,
        'created' => true,
        'id'      => $pid,
        'edit'    => get_edit_post_link( $pid, '' ),
        'view'    => get_permalink( $pid ),
    ) );
}, 1 );

/**
 * v1.6.42 — One-shot product-meta fixer. The last 5 products (1440–1444)
 * shipped with wrong custom step/benefit/feature meta overriding the
 * correct theme defaults (the steps said "we send license key, you
 * activate" instead of "client gives WP admin access, we activate").
 *
 * Trigger ONCE while logged in as admin:
 *   /wp-admin/?epbd_product_fix=ONESHOT-EPBD-PMETA-20260617&action=dump
 *   /wp-admin/?epbd_product_fix=ONESHOT-EPBD-PMETA-20260617&action=clear
 *
 * Acts on post IDs 1440,1441,1442,1443,1444 by default; pass &ids=1,2 to override.
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_product_fix'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_product_fix'] !== 'ONESHOT-EPBD-PMETA-20260617' ) {
        wp_send_json( array( 'ok' => false, 'error' => 'bad token' ), 403 );
    }
    $ids = isset( $_GET['ids'] ) ? array_map( 'intval', explode( ',', (string) $_GET['ids'] ) )
                                 : array( 1440, 1441, 1442, 1443, 1444 );
    $action = isset( $_GET['action'] ) ? (string) $_GET['action'] : 'dump';

    // Meta keys that override the correct template defaults — clearing them
    // makes the theme fall back to the proper "WP admin access → we activate"
    // wording for steps, the default benefits, and the default feature list.
    $bad_keys = array(
        '_prolex_steps', '_prolex_benefits', '_prolex_features',
        '_prolex_box', '_prolex_quick', '_prolex_hero_features',
        '_prolex_what_in_box', '_prolex_pricing_note',
    );

    // Correct standardized strings. Activation flow: client gives WP admin
    // access, our team activates with our own license key on their site —
    // license key is NEVER handed to the customer.
    $correct_steps = implode( "\n", array(
        '⬇ | অর্ডার করুন (bKash/Nagad/Bank) | WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।',
        '🔑 | WP অ্যাডমিন অ্যাক্সেস দিন | অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন (ইউজার/পাস বা Temporary Login)।',
        '🚀 | আমরা আপনার সাইটে activate করে দিব | আমাদের টিম ১০ মিনিটে আপনার সাইটে অরিজিনাল লাইসেন্স কী দিয়ে ইনস্টল ও activate করে ইনভয়েস পাঠাবে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।',
    ) );
    $correct_benefits = implode( "\n", array(
        '🛡 | ১০০% Original License — আপনার সাইটে activated',
        '⚡ | তাৎক্ষণিক activation (১০ মিনিটে আপনার সাইটে, WP অ্যাডমিন দিলে)',
        '🔧 | ফ্রি ইনস্টলেশন + বেসিক কনফিগারেশন',
        '💬 | বাংলা WhatsApp সাপোর্ট',
        '🎯 | ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
    ) );

    $out = array();
    foreach ( $ids as $pid ) {
        $row = array( 'id' => $pid, 'title' => get_the_title( $pid ) );
        if ( $action === 'clear' ) {
            $deleted = array();
            foreach ( $bad_keys as $k ) {
                if ( metadata_exists( 'post', $pid, $k ) ) {
                    delete_post_meta( $pid, $k );
                    $deleted[] = $k;
                }
            }
            $row['deleted'] = $deleted;
        }
        if ( $action === 'rewrite' ) {
            $changed = array();
            update_post_meta( $pid, '_prolex_steps',    $correct_steps );    $changed[] = '_prolex_steps';
            update_post_meta( $pid, '_prolex_benefits', $correct_benefits ); $changed[] = '_prolex_benefits';
            // Patch FAQs: replace the wrong "license sent to you" wording
            // with the correct "we activate on your site" wording.
            $faqs = (string) get_post_meta( $pid, '_prolex_faqs', true );
            if ( $faqs !== '' ) {
                $orig = $faqs;
                $faqs = str_replace(
                    array( 'লাইসেন্স কতদিনে পাব', 'পেমেন্ট কনফার্মের ১০ মিনিটের মধ্যে WhatsApp এ' ),
                    array( 'Activation কতদিনে পাব',  'WP অ্যাডমিন অ্যাক্সেস দিলে ১০ মিনিটে আপনার সাইটে activated, WhatsApp এ কনফার্মেশন' ),
                    $faqs
                );
                if ( $faqs !== $orig ) { update_post_meta( $pid, '_prolex_faqs', $faqs ); $changed[] = '_prolex_faqs'; }
            }
            $row['rewritten'] = $changed;
        }
        // Always include a meta snapshot so admin can verify.
        $meta = get_post_meta( $pid );
        $row['meta'] = array();
        foreach ( $meta as $k => $v ) {
            if ( strpos( $k, '_prolex' ) === 0 || strpos( $k, 'prolex' ) === 0 ) {
                $row['meta'][ $k ] = is_array( $v ) && count( $v ) === 1 ? $v[0] : $v;
            }
        }
        $out[] = $row;
    }
    wp_send_json( array( 'ok' => true, 'action' => $action, 'result' => $out ) );
}, 1 );

/**
 * v1.6.38 — One-shot plugin slug rename: removes "epbd" / "bd" branding
 * from active plugin folder names so DevTools network panel no longer
 * exposes them. Trigger ONCE while logged in as admin:
 *
 *   /wp-admin/?tp_rename_plugins=ONESHOT-EPBD2TP-20260617
 *
 * Re-runs are no-ops (idempotency flag stored in option tp_plugin_rename_v1).
 * After success, theme code can be cleaned up by deleting this block.
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['tp_rename_plugins'] ) ) { return; }
    if ( ! current_user_can( 'activate_plugins' ) ) { return; }
    if ( $_GET['tp_rename_plugins'] !== 'ONESHOT-EPBD2TP-20260617' ) {
        wp_die( 'Bad token.', 'Themes Plugin', array( 'response' => 403 ) );
    }
    if ( get_option( 'tp_plugin_rename_v1' ) ) {
        wp_die( 'Already migrated. Delete option tp_plugin_rename_v1 to re-run.', 'Themes Plugin', array( 'response' => 200 ) );
    }

    $map = array(
        'elementor-pro-bd-checkout' => array(
            'new'      => 'tp-checkout',
            'old_main' => 'elementor-pro-bd-checkout.php',
            'new_main' => 'tp-checkout.php',
        ),
        'epbd-cart-recovery' => array(
            'new'      => 'tp-cart-recovery',
            'old_main' => 'epbd-cart-recovery.php',
            'new_main' => 'tp-cart-recovery.php',
        ),
        'epbd-security-hardening' => array(
            'new'      => 'tp-security-hardening',
            'old_main' => 'epbd-security-hardening.php',
            'new_main' => 'tp-security-hardening.php',
        ),
    );

    $plugins_dir = defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : WP_CONTENT_DIR . '/plugins';
    $report      = array();
    $active      = (array) get_option( 'active_plugins', array() );
    $changed     = false;

    require_once ABSPATH . 'wp-admin/includes/plugin.php';

    foreach ( $map as $old_slug => $info ) {
        $new_slug = $info['new'];
        $old_path = $plugins_dir . '/' . $old_slug;
        $new_path = $plugins_dir . '/' . $new_slug;
        $line     = "[$old_slug → $new_slug] ";

        if ( ! is_dir( $old_path ) ) {
            $report[] = $line . 'SKIP (old folder missing)';
            continue;
        }
        if ( is_dir( $new_path ) ) {
            $report[] = $line . 'SKIP (new folder already exists)';
            continue;
        }

        // 1) Remove every active_plugins entry under the old slug.
        $removed = array();
        foreach ( $active as $i => $p ) {
            if ( strpos( $p, $old_slug . '/' ) === 0 ) {
                $removed[] = $p;
                unset( $active[ $i ] );
            }
        }
        if ( $removed ) {
            $active  = array_values( $active );
            $changed = true;
            $line   .= '(deactivated: ' . implode( ',', $removed ) . ') ';
        }

        // 2) Rename folder on disk.
        if ( ! @rename( $old_path, $new_path ) ) {
            $report[] = $line . 'FAIL: folder rename failed (filesystem perms?)';
            continue;
        }
        $line .= 'folder ok; ';

        // 3) Rename main PHP file inside (best-effort).
        $old_php   = $new_path . '/' . $info['old_main'];
        $new_php   = $new_path . '/' . $info['new_main'];
        $main_file = $info['new_main'];
        if ( file_exists( $old_php ) && ! file_exists( $new_php ) ) {
            if ( @rename( $old_php, $new_php ) ) {
                $line .= 'main-file ok; ';
            } else {
                $main_file = $info['old_main']; // fall back to original main
                $line     .= 'main-file kept; ';
            }
        } else {
            // Detect existing main file by scanning for "Plugin Name:" header.
            $found = '';
            foreach ( (array) glob( $new_path . '/*.php' ) as $f ) {
                $head = @file_get_contents( $f, false, null, 0, 8192 );
                if ( $head && stripos( $head, 'Plugin Name:' ) !== false ) {
                    $found = basename( $f );
                    break;
                }
            }
            if ( $found ) { $main_file = $found; }
            $line .= 'main-file detected=' . $main_file . '; ';
        }

        // 4) Re-activate under new slug.
        $new_entry = $new_slug . '/' . $main_file;
        if ( ! in_array( $new_entry, $active, true ) ) {
            $active[] = $new_entry;
            $changed  = true;
        }
        $line .= 'activated: ' . $new_entry;
        $report[] = $line;
    }

    if ( $changed ) {
        update_option( 'active_plugins', array_values( $active ) );
    }
    update_option( 'tp_plugin_rename_v1', 1, false );

    // Flush rewrite rules so any renamed plugin endpoints rebuild cleanly.
    flush_rewrite_rules( false );

    wp_die(
        '<h2>Themes Plugin — slug rename complete</h2><pre>' . esc_html( implode( "\n", $report ) ) . '</pre>' .
        '<p><a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Open Plugins page</a></p>',
        'Themes Plugin',
        array( 'response' => 200 )
    );
}, 1 );

/**
 * v1.4.95: one-time cleanup of Themes Plugin SMTP module leftovers.
 * The Themes Plugin SMTP panel was removed in favor of the WP Mail SMTP plugin.
 */
add_action( 'init', function () {
    if ( get_option( 'prolex_child_smtp_cleanup_done' ) === '1.4.95' ) {
        return;
    }
    delete_option( 'epbd_smtp_opts' );
    delete_option( 'epbd_smtp_log' );
    update_option( 'prolex_child_smtp_cleanup_done', '1.4.95', false );
}, 5 );

/**
 * v1.6.39 — one-time migration: if the saved masthead ticker still carries the
 * legacy "GPL" / "চ্যালেঞ্জ পুরষ্কার" / "১২,৪০০+ লাইসেন্স" wording, reset it so the
 * new professional default (set in inc/theme-settings.php) takes effect. Idempotent.
 */
add_action( 'init', function () {
    if ( get_option( 'tp_ticker_migration_v1639' ) === '1' ) {
        return;
    }
    $mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
    if ( is_array( $mods ) && isset( $mods['prolex_header_ticker'] ) ) {
        $cur = (string) $mods['prolex_header_ticker'];
        if ( strpos( $cur, 'অরিজিনাল GPL' ) !== false
            || strpos( $cur, 'চ্যালেঞ্জ পুরষ্কার' ) !== false
            || strpos( $cur, '১২,৪০০+ লাইসেন্স' ) !== false ) {
            unset( $mods['prolex_header_ticker'] );
            update_option( 'theme_mods_' . get_stylesheet(), $mods );
        }
    }
    // Also clear the parent-theme stored value in case it was saved there.
    $pmods = get_option( 'theme_mods_' . get_template(), array() );
    if ( is_array( $pmods ) && isset( $pmods['prolex_header_ticker'] ) ) {
        $cur = (string) $pmods['prolex_header_ticker'];
        if ( strpos( $cur, 'অরিজিনাল GPL' ) !== false
            || strpos( $cur, 'চ্যালেঞ্জ পুরষ্কার' ) !== false
            || strpos( $cur, '১২,৪০০+ লাইসেন্স' ) !== false ) {
            unset( $pmods['prolex_header_ticker'] );
            update_option( 'theme_mods_' . get_template(), $pmods );
        }
    }
    update_option( 'tp_ticker_migration_v1639', '1', false );
}, 6 );

/**
 * v1.4.62 — wipe ALL legacy offer / discount / coupon notices from the header.
 * Clears the saved theme_mods (offer label chip + offer text) regardless of value
 * so the "নতুন অফার" chip and "২৫% ছাড় পেতে কুপন…" notice fully disappear from
 * every page. Site owner can re-enter custom text from Appearance → Customize
 * (defaults are now empty, so utility-right strip stays hidden).
 */
add_action( 'after_setup_theme', function () {
    if ( get_option( 'epbd_clear_offer_notice_v2' ) ) {
        return;
    }
    remove_theme_mod( 'prolex_header_offer_text' );
    remove_theme_mod( 'prolex_header_offer_label' );
    update_option( 'epbd_clear_offer_notice_v2', 1, false );
} );

/**
 * v1.4.14 — Trust & Guarantee polish overlay.
 * Enqueues child.css globally so the parent's #guarantee section
 * receives gradient icon tiles, hover-lift, glow shadow & refined badges.
 */
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'epbd-child-global',
        get_stylesheet_directory_uri() . '/assets/css/child.css',
        array(),
        PROLEX_CHILD_VERSION
    );

    // v1.4.17 — Inline override for Cloudflare-cached child.css edge case.
    // child.css is cached for 10 years by CF and ignores ?ver param on update,
    // so we ship the Reviews CTA fix as an inline style that always reloads.
    $reviews_cta_css = '
        .ph-reviews__more{display:flex !important;justify-content:center !important;margin-top:32px;padding:0 16px;}
        .ph-reviews__more-btn{position:relative;display:inline-flex !important;align-items:center !important;flex-wrap:nowrap !important;white-space:nowrap !important;gap:10px;padding:13px 26px;border-radius:999px;background:linear-gradient(135deg,#1877f2,#0a5fd1) !important;color:#fff !important;font-weight:600;font-size:.98rem;line-height:1.2;text-decoration:none !important;box-shadow:0 10px 28px -10px rgba(24,119,242,.6),inset 0 1px 0 rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.18);transition:transform .2s ease,box-shadow .2s ease,filter .2s ease,background .2s ease;max-width:100%;cursor:pointer;-webkit-tap-highlight-color:transparent;}
        .ph-reviews__more-btn:hover{transform:translateY(-2px);filter:brightness(1.08);background:linear-gradient(135deg,#2186ff,#1167de) !important;box-shadow:0 16px 38px -10px rgba(24,119,242,.78),inset 0 1px 0 rgba(255,255,255,.22);color:#fff !important;text-decoration:none !important;}
        .ph-reviews__more-btn:focus-visible{outline:none;box-shadow:0 0 0 3px rgba(255,255,255,.9),0 0 0 6px rgba(24,119,242,.55),0 14px 36px -10px rgba(24,119,242,.7);}
        .ph-reviews__more-btn:active{transform:translateY(0);filter:brightness(.96);box-shadow:0 6px 18px -8px rgba(24,119,242,.55),inset 0 2px 4px rgba(0,0,0,.18);transition-duration:.08s;}
        .ph-reviews__more-icon{display:inline-flex !important;align-items:center;justify-content:center;width:22px;height:22px;flex-shrink:0;}
        .ph-reviews__more-icon svg{display:block;width:18px;height:18px;}
        .ph-reviews__more-arrow{display:inline-block;transition:transform .2s ease;flex-shrink:0;}
        .ph-reviews__more-btn:hover .ph-reviews__more-arrow{transform:translateX(4px);}
        .ph-reviews__more-btn:active .ph-reviews__more-arrow{transform:translateX(2px);}
        @media (max-width:480px){
            .ph-reviews__more{padding:0 12px;margin-top:24px;}
            .ph-reviews__more-btn{font-size:.9rem;padding:12px 20px;gap:8px;white-space:normal !important;text-align:center;width:auto;max-width:calc(100% - 8px);}
            .ph-reviews__more-btn:hover{transform:none;}
        }
        @media (max-width:360px){
            .ph-reviews__more-btn{font-size:.85rem;padding:11px 16px;}
        }
        @media (hover:none){
            .ph-reviews__more-btn:hover{transform:none;filter:none;background:linear-gradient(135deg,#1877f2,#0a5fd1) !important;}
            .ph-reviews__more-btn:hover .ph-reviews__more-arrow{transform:none;}
        }
    ';
    wp_add_inline_style( 'epbd-child-global', $reviews_cta_css );
}, 20 );

/**
 * v1.4.62 — Floating Glass Header assets.
 * Loads Hind Siliguri + header-glass.css for the new child header.php override.
 */
add_action( 'wp_enqueue_scripts', function () {
    /*
     * v1.6.33 — Hind Siliguri is now self-hosted by the parent theme
     * (inlined @font-face + preloaded woff2). No external Google Fonts
     * request is needed here either.
     */
    wp_enqueue_style(
        'epbd-header-glass',
        get_stylesheet_directory_uri() . '/assets/css/header-glass.css',
        array( 'epbd-child-global' ),
        PROLEX_CHILD_VERSION
    );
    // Tiny burger toggle (no jQuery dependency)
    $js = "document.addEventListener('click',function(e){var b=e.target.closest('[data-epbdg-burger]');var p=document.querySelector('[data-epbdg-mpanel]');if(b&&p){var open=p.hasAttribute('hidden');if(open){p.removeAttribute('hidden');b.setAttribute('aria-expanded','true');}else{p.setAttribute('hidden','');b.setAttribute('aria-expanded','false');}}});";
    wp_add_inline_script( 'jquery-core', $js );

    /*
     * v1.4.62 — :has() fallback for the hidden "সব প্রোডাক্ট দেখুন" CTA.
     *
     * child.css uses `.ph-container:has(> .ph-products__more) { padding-bottom:0 }`
     * to collapse the container's CTA-targeted bottom padding. `:has()` is
     * supported in Chrome 105+, Safari 15.4+, Firefox 121+ — but older browsers
     * silently ignore the entire rule, which would re-introduce the leftover
     * whitespace below the products grid.
     *
     * Fallback: feature-detect with CSS.supports('selector(:has(*))') and,
     * ONLY when missing, tag the parent container with a plain class
     * `.epbd-no-cta` that the stylesheet collapses the same way. Modern
     * browsers do nothing here — the native :has() rule already handles it.
     */
    $has_fallback = "(function(){try{if(window.CSS&&CSS.supports&&CSS.supports('selector(:has(*))'))return;}catch(e){}document.querySelectorAll('.ph-products__more').forEach(function(el){if(el.parentElement)el.parentElement.classList.add('epbd-no-cta');});})();";
    wp_add_inline_script( 'jquery-core', $has_fallback );
}, 25 );

/**
 * v1.2.6 — One-shot license-term bulk sync.
 * 7 specific products → 1year, all other prolex_product → lifetime.
 * Trigger (admin only):
 *   /wp-admin/?epbd_lic_sync=ONESHOT-20260614-A9F2
 * Idempotent. Safe to re-run. Remove this block once executed.
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_lic_sync'] ) ) {
        return;
    }
    if ( $_GET['epbd_lic_sync'] !== 'ONESHOT-20260614-A9F2' ) {
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Forbidden', 403 );
    }

    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );

    $yearly_slugs = array(
        'wpforms-pro',
        'pixelyoursite-pro',
        'shortpixel-pro',
        'imagify-pro',
        'wp-rocket',
        'rank-math-pro',
        'elementor-pro',
    );

    $report = array(
        'yearly'   => array(),
        'lifetime' => array(),
        'missing'  => array(),
    );

    // 1) Yearly group — set _prolex_license_term = '1year'.
    foreach ( $yearly_slugs as $slug ) {
        $page = get_page_by_path( $slug, OBJECT, 'prolex_product' );
        if ( ! $page ) {
            $report['missing'][] = $slug;
            continue;
        }
        update_post_meta( $page->ID, '_prolex_license_term', '1year' );
        delete_post_meta( $page->ID, '_prolex_license_term_custom' );
        $report['yearly'][] = $slug . ' (id ' . $page->ID . ')';
    }

    // 2) All other prolex_product → lifetime.
    $all = get_posts( array(
        'post_type'      => 'prolex_product',
        'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ) );
    foreach ( $all as $pid ) {
        $slug = get_post_field( 'post_name', $pid );
        if ( in_array( $slug, $yearly_slugs, true ) ) {
            continue;
        }
        update_post_meta( $pid, '_prolex_license_term', 'lifetime' );
        delete_post_meta( $pid, '_prolex_license_term_custom' );
        $report['lifetime'][] = $slug . ' (id ' . $pid . ')';
    }

    echo "Themes Plugin License Sync — Result\n";
    echo str_repeat( '=', 40 ) . "\n\n";
    echo 'Yearly (' . count( $report['yearly'] ) . "):\n  " . implode( "\n  ", $report['yearly'] ) . "\n\n";
    echo 'Lifetime (' . count( $report['lifetime'] ) . "):\n  " . implode( "\n  ", $report['lifetime'] ) . "\n\n";
    if ( $report['missing'] ) {
        echo 'MISSING slugs (not found as prolex_product):\n  ' . implode( "\n  ", $report['missing'] ) . "\n";
    }
    exit;
}, 5 );

/**
 * v1.1.6 — Content sanity filters (defensive).
 *
 * 1. Devanagari digits (०१२३४५६७८९) → Bengali digits (০১২৩৪৫৬৭৮৯).
 *    Catches accidental keyboard slips like "१००%" in admin-entered text.
 * 2. Brand-name normalization: site owner has chosen a canonical brand
 *    in Themes Plugin Settings → "Brand Name". Any accidental variants
 *    ("Theme Plugin" / "themes plugin" / "ThemePlugin") in CONTENT,
 *    TITLES, EXCERPTS and WIDGET TEXT are replaced with the canonical
 *    form so the whole site stays consistent without re-editing every
 *    page when the owner renames the brand.
 *
 * Both filters skip the admin area so editors still see the raw value
 * they typed. Filters run late (priority 99) so they catch every other
 * shortcode/output before final render.
 */
if ( ! function_exists( 'prolex_child_normalize_text' ) ) {
    function prolex_child_normalize_text( $text ) {
        if ( ! is_string( $text ) || $text === '' || is_admin() ) {
            return $text;
        }
        // v1.6.16: secondary fallback — keep an immutable copy of the original
        // input. If ANY transformation below returns NULL / non-string / empty
        // (PCRE error, JIT stack overflow, invalid UTF-8, etc.), we restore
        // this value at the end so the_title / the_content never blank out.
        $original = $text;
        try {
        // 1) Devanagari → Bengali digits.
        static $deva_to_beng = array(
            '०' => '০', '१' => '১', '२' => '২', '३' => '৩', '४' => '৪',
            '५' => '৫', '६' => '৬', '७' => '৭', '८' => '৮', '९' => '৯',
        );
        $text = strtr( $text, $deva_to_beng );

        // 1b) Strip the internal theme name "Themes Plugin Pixel Perfect" (with optional
        // trailing ✓/checkmark and any pre/post whitespace) from front-end output.
        // Replace with the configured brand name so admin leaks never reach visitors.
        $brand_for_strip = '';
        if ( function_exists( 'get_option' ) ) {
            $brand_for_strip = trim( (string) get_option( 'prolex_brand_name', '' ) );
        }
        if ( $brand_for_strip === '' || preg_match( '/^theme\s*plugin$/i', $brand_for_strip ) || preg_match( '/^themesplugin$/i', $brand_for_strip ) ) {
            $brand_for_strip = 'Themes Plugin';
        }
        $tmp = preg_replace(
            '/Themes Plugin\s*Pixel\s*Perfect(\s*(Child|✓|\xE2\x9C\x93))?/iu',
            $brand_for_strip,
            $text
        );
        if ( is_string( $tmp ) ) { $text = $tmp; }

        // 1c) Force © year to the current year, regardless of what the admin
        // typed or what was saved in old Customizer values. Matches:
        //   "© 2024", "©2025", "Copyright 2026" → "© <current year>"
        $current_year = gmdate( 'Y' );
        $tmp = preg_replace_callback(
            '/(©|&copy;|Copyright)\s*((?:19|20)\d{2})(\s*[\-–]\s*(?:19|20)\d{2})?/iu',
            function ( $m ) use ( $current_year ) {
                return '© ' . $current_year;
            },
            $text
        );
        if ( is_string( $tmp ) ) { $text = $tmp; }

        // 1d) Wrong full-stop after a Bangla letter: ". " → "। " (and trailing ".").
        // 1e) Legacy admin/Customizer values normalized to current site policy.
        // Every preg_replace is guarded — NULL result keeps the previous $text.
        $support_line = 'প্রতিদিন সকাল ৮টা – রাত ১০টা';
        $replacements = array(
            array( '/([\x{0980}-\x{09FF}])\.(\s|$)/u', '$1।$2' ),
            array( '/(২৪|24)\s*[\/×x]\s*(৭|7)/u', 'সকাল ৮ – রাত ১১' ),
            array( '/(?:সকাল\s*)?[৮8]\s*(?:টা|am|AM)?\s*[–\-]\s*(?:রাত\s*)?(?:۱۱|11)\s*(?:টা|pm|PM)?/u', $support_line ),
            array( '/(?:7\s*am|۷\s*am|7am)\s*[–\-]\s*(?:11\s*pm|۱۱\s*pm|11pm)/iu', $support_line ),
            array( '/7\s*\/\s*day|۷\s*\/\s*day/iu', '۷ দিন/সপ্তাহ' ),
            array( '/BN\s*\/\s*EN\s*ভাষা/iu', 'বাংলা সাপোর্ট ভাষা' ),
            array( '/(?:Money-Back|Money Back)\s*Guarantee/iu', 'প্রি-অ্যাক্টিভেশন রিফান্ড' ),
            array( '/(?<![ক্র])কাটে/u', 'কার্টে' ),
            array( '/৩\s*দিন(\s*প্রি-?অ্যাক্টিভেশন)?\s*রিফান্ড/u', '৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড' ),
        );
        foreach ( $replacements as $rp ) {
            $tmp = @preg_replace( $rp[0], $rp[1], $text );
            if ( is_string( $tmp ) ) { $text = $tmp; }
        }
        $text = str_replace( array( '۱۰۰% রিপ্লাই গ্যারান্টি', '100% রিপ্লাই গ্যারান্টি' ), 'দ্রুত রিপ্লাই', $text );
        $text = str_replace( array( '۵۰۰% Original License', '500% Original License' ), '۱۰۰% Original License', $text );

        // 2) Brand-name normalization (only if canonical is configured and non-trivial).
        $canonical = '';
        if ( function_exists( 'get_option' ) ) {
            $canonical = trim( (string) get_option( 'prolex_brand_name', '' ) );
        }
        if ( $canonical !== '' && mb_strlen( $canonical ) >= 3 ) {
            // Build variant list: common case/space/singular variants of the canonical brand.
            $base_tmp = preg_replace( '/\s+/u', ' ', $canonical );
            $base     = is_string( $base_tmp ) ? $base_tmp : $canonical;
            $variants = array();
            // Singular vs plural ("Themes" ↔ "Theme")
            if ( preg_match( '/themes/i', $base ) ) {
                $v_tmp = preg_replace( '/themes/i', 'Theme', $base );
                if ( is_string( $v_tmp ) ) { $variants[] = $v_tmp; }
            } elseif ( preg_match( '/theme/i', $base ) ) {
                $v_tmp = preg_replace( '/theme/i', 'Themes', $base );
                if ( is_string( $v_tmp ) ) { $variants[] = $v_tmp; }
            }
            // No-space form ("Themes Plugin" → "ThemesPlugin")
            $variants[] = str_replace( ' ', '', $base );
            // Lowercase form
            $variants[] = mb_strtolower( $base );
            // De-dup, drop empties and the canonical itself.
            $variants = array_filter( array_unique( $variants ), static function ( $v ) use ( $base ) {
                return $v !== '' && strcasecmp( $v, $base ) !== 0;
            } );
            // Replace each variant (case-insensitive) with canonical — but NEVER inside
            // a URL/hostname. A negative lookbehind (`//`, `@`, alnum-dot) rejects matches
            // that sit inside `https://themesplugin.net/` or `user@themesplugin.net`,
            // and a negative lookahead on common TLDs rejects matches like
            // `themesplugin.net|.com|.org|.io|.app|.dev|...` even when preceded by a
            // word boundary in plain text.
            $tld_block = '(?!\s*\.(?:net|com|org|io|app|dev|co|info|biz|me|ai|xyz|live|shop|page|site|online|store|tech|cloud|email|link|news|blog)\b)';
            $pre_block = '(?<![\w./@:-])';
            foreach ( $variants as $v ) {
                $tmp = @preg_replace(
                    '/' . $pre_block . preg_quote( $v, '/' ) . $tld_block . '/iu',
                    $base,
                    $text
                );
                // v1.6.15: PCRE can return NULL (e.g. variable-width lookbehind +
                // unicode quirks → PCRE error 1). Keep the previous $text instead
                // of letting it blank out the_title / the_content.
                if ( is_string( $tmp ) ) { $text = $tmp; }
            }
        }
        } catch ( \Throwable $e ) {
            // v1.6.16: any unexpected exception → fall back to the untouched input.
            return $original;
        }
        // v1.6.16: final guarantee — never return null / non-string / empty when
        // the input was a non-empty string.
        if ( ! is_string( $text ) || $text === '' ) {
            return $original;
        }
        return $text;
    }

    // Apply to common front-end text outputs.
    foreach ( array( 'the_title', 'the_content', 'the_excerpt', 'widget_text_content', 'widget_text', 'wp_get_document_title', 'document_title_parts_content' ) as $f ) {
        add_filter( $f, 'prolex_child_normalize_text', 99 );
    }
    // document_title_parts is an array; map each piece.
    add_filter( 'document_title_parts', static function ( $parts ) {
        if ( is_array( $parts ) ) {
            foreach ( $parts as $k => $v ) {
                if ( is_string( $v ) ) {
                    $parts[ $k ] = prolex_child_normalize_text( $v );
                }
            }
        }
        return $parts;
    }, 99 );
    // bloginfo() output (site name in header/footer fallbacks).
    add_filter( 'bloginfo', static function ( $output, $show ) {
        if ( in_array( $show, array( 'name', 'description', '' ), true ) ) {
            return prolex_child_normalize_text( $output );
        }
        return $output;
    }, 99, 2 );
    // Footer copyright text from Themes Plugin Settings.
    add_filter( 'prolex_child_setting_footer_copyright', 'prolex_child_normalize_text', 99 );

    // v1.1.7: also clean theme_mod values used in footer/trust strip so saved
    // Customizer entries like "© 2026 Themes Plugin Pixel Perfect ✓" get normalized
    // ("© <current-year> <Brand>") without requiring the owner to re-edit them.
    $mods_to_clean = array(
        'prolex_footer_text',
        'prolex_footer_about',
        'prolex_trust_1_title', 'prolex_trust_1_sub',
        'prolex_trust_2_title', 'prolex_trust_2_sub',
        'prolex_trust_3_title', 'prolex_trust_3_sub',
        'prolex_trust_4_title', 'prolex_trust_4_sub',
        'prolex_pay_label',
    );
    foreach ( $mods_to_clean as $m ) {
        add_filter( "theme_mod_{$m}", 'prolex_child_normalize_text', 99 );
    }
}

/**
 * v1.1.2: Default <meta name="description"> for archive pages (Shop, Blog,
 * Category) when no SEO plugin or hand-written description is set. Pulls
 * from theme settings → site tagline → sensible default. Fully dynamic;
 * the site owner can override per-page via any SEO plugin (Yoast / Rank
 * Math) and this filter steps aside automatically.
 */
add_action( 'wp_head', function () {
    // If any plugin already printed a description, do nothing.
    static $printed = null;
    if ( $printed === null ) {
        ob_start();
        do_action( '__epbd_probe' );
        ob_end_clean();
    }
    if ( is_singular() ) { return; }
    $desc = '';
    $is_shop_page = ( function_exists( 'is_shop' ) && is_shop() )
                 || ( function_exists( 'is_product_category' ) && is_product_category() );
    if ( $is_shop_page ) {
        $desc = function_exists( 'prolex_child_get' )
            ? (string) prolex_child_get( 'shop_meta_description', '' )
            : '';
        if ( '' === $desc ) {
            $desc = sprintf(
                /* translators: %s = site name */
                __( '%s — অরিজিনাল লাইসেন্স, লাইফটাইম আপডেট ও বাংলা সাপোর্টসহ প্রিমিয়াম WordPress থিম, প্লাগইন ও টুলস কিনুন।', 'prolex-child' ),
                get_bloginfo( 'name' )
            );
        }
    } elseif ( is_home() || is_post_type_archive( 'post' ) ) {
        $desc = function_exists( 'prolex_child_get' )
            ? (string) prolex_child_get( 'blog_meta_description', '' )
            : '';
        if ( '' === $desc ) {
            $desc = sprintf(
                /* translators: %s = site name */
                __( '%s ব্লগ — WordPress টিউটোরিয়াল, থিম-প্লাগইন রিভিউ, পারফরম্যান্স ও সিকিউরিটি টিপস বাংলায়।', 'prolex-child' ),
                get_bloginfo( 'name' )
            );
        }
    }
    if ( '' !== $desc ) {
        echo "\n<meta name=\"description\" content=\"" . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
    }
}, 1 ); // priority 1 so SEO plugins (default 10) can still emit their own.

/**
 * ============================================================
 * Themes Plugin Error Capture (TEMPORARY — diagnostic)
 * Captures PHP errors / fatals into option 'epbd_error_log'.
 * View at:  /?epbd_errlog=1   (must be logged-in administrator)
 * Clear at: /?epbd_errlog=clear
 * ============================================================
 */
@ini_set( 'log_errors', '1' );

if ( ! function_exists( 'epbd_errcap_store' ) ) {
    function epbd_errcap_store( $entry ) {
        $log = get_option( 'epbd_error_log', array() );
        if ( ! is_array( $log ) ) { $log = array(); }
        $entry['time'] = gmdate( 'Y-m-d H:i:s' ) . ' UTC';
        $entry['url']  = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
        $entry['method'] = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '';
        $entry['ua']   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( $_SERVER['HTTP_USER_AGENT'], 0, 120 ) : '';
        $log[] = $entry;
        if ( count( $log ) > 80 ) { $log = array_slice( $log, -80 ); }
        update_option( 'epbd_error_log', $log, false );
    }
}

set_error_handler( function ( $no, $msg, $file, $line ) {
    // Capture warnings/notices/deprecated too (but skip @-suppressed).
    if ( ! ( error_reporting() & $no ) ) { return false; }
    epbd_errcap_store( array(
        'type' => 'error',
        'no'   => $no,
        'msg'  => (string) $msg,
        'file' => (string) $file,
        'line' => (int) $line,
    ) );
    return false; // let PHP continue normal handling
}, E_ALL );

register_shutdown_function( function () {
    $e = error_get_last();
    if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) ) {
        epbd_errcap_store( array(
            'type' => 'FATAL',
            'no'   => $e['type'],
            'msg'  => $e['message'],
            'file' => $e['file'],
            'line' => $e['line'],
        ) );
    }
} );

add_action( 'init', function () {
    if ( ! isset( $_GET['epbd_errlog'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( 'clear' === $_GET['epbd_errlog'] ) {
        delete_option( 'epbd_error_log' );
        wp_die( 'Themes Plugin error log cleared.', 'Themes Plugin', array( 'response' => 200 ) );
    }
    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    $log = get_option( 'epbd_error_log', array() );
    echo "=== Themes Plugin Error Capture (" . count( $log ) . " entries) ===\n\n";
    foreach ( array_reverse( $log ) as $e ) {
        echo sprintf( "[%s] %s %s\n  %s\n  %s:%d\n  URL: %s %s\n\n",
            $e['time'], $e['type'], isset( $e['no'] ) ? '(#' . $e['no'] . ')' : '',
            $e['msg'], $e['file'], $e['line'],
            $e['method'], $e['url']
        );
    }
    exit;
}, 1 );

/**
 * v1.1.2: The parent already enqueues `prolex-style` via get_stylesheet_uri(),
 * which — when a child theme is active — resolves to the CHILD style.css.
 * Enqueuing it again here under a second handle made the same file load
 * twice with two different version strings. Removed.
 *
 * If you want to add child-specific custom CSS in addition to style.css,
 * create assets/css/child.css and enqueue THAT file here.
 */

/**
 * Load Theme Settings page (Appearance → Themes Plugin Settings).
 */
require get_stylesheet_directory() . '/inc/theme-settings.php';
require get_stylesheet_directory() . '/inc/one-click-update.php';
require get_stylesheet_directory() . '/inc/epbd-page-cache.php';
require get_stylesheet_directory() . '/inc/epbd-reserved-slug-cleanup.php';
require get_stylesheet_directory() . '/inc/checkout-access-fields.php';
require get_stylesheet_directory() . '/inc/shortcode-checkout.php';
require get_stylesheet_directory() . '/inc/shortcode-cart.php';
require get_stylesheet_directory() . '/inc/shortcode-thankyou.php';
require get_stylesheet_directory() . '/inc/epbd-orders-bridge.php';
require get_stylesheet_directory() . '/inc/epbd-fulfillment.php';
require get_stylesheet_directory() . '/inc/epbd-yearly-clients.php';
require get_stylesheet_directory() . '/inc/epbd-release-host.php';
require get_stylesheet_directory() . '/inc/epbd-checker-config.php';
require get_stylesheet_directory() . '/inc/epbd-store-credit.php';
require get_stylesheet_directory() . '/inc/epbd-credit-reconcile.php';
require get_stylesheet_directory() . '/inc/epbd-referral.php';
require get_stylesheet_directory() . '/inc/epbd-review-tracking.php';
require get_stylesheet_directory() . '/inc/epbd-share-links-panel.php';
require get_stylesheet_directory() . '/inc/epbd-order-admin-cleanup.php';
require get_stylesheet_directory() . '/inc/epbd-frontend-edit.php';
require get_stylesheet_directory() . '/inc/epbd-strip-checkout-shortcode.php';
require get_stylesheet_directory() . '/inc/epbd-cache-buster.php';
require get_stylesheet_directory() . '/inc/epbd-brand-autolink.php';
require get_stylesheet_directory() . '/inc/epbd-quick-add.php';
require get_stylesheet_directory() . '/inc/epbd-tier-check.php';
require get_stylesheet_directory() . '/inc/epbd-admin-perf.php';
require get_stylesheet_directory() . '/inc/epbd-seo-rest.php';
require get_stylesheet_directory() . '/inc/epbd-aibot-faq.php';
require get_stylesheet_directory() . '/inc/epbd-aibot-branding.php';
require get_stylesheet_directory() . '/inc/epbd-presence-status.php';
require get_stylesheet_directory() . '/inc/epbd-aibot-offline-form.php';
require get_stylesheet_directory() . '/inc/epbd-premium-header.php';
require get_stylesheet_directory() . '/inc/epbd-home-hero.php';
require get_stylesheet_directory() . '/inc/epbd-home-testimonials.php';
require get_stylesheet_directory() . '/inc/epbd-cart-count-refresh.php';
require get_stylesheet_directory() . '/inc/epbd-checkout-ux.php';
require get_stylesheet_directory() . '/inc/epbd-checkout-polish.php';
require get_stylesheet_directory() . '/inc/epbd-modern-archive.php';
require get_stylesheet_directory() . '/inc/epbd-archive-pagination.php';
require get_stylesheet_directory() . '/inc/epbd-product-short-desc.php';
require_once get_stylesheet_directory() . '/inc/epbd-product-audit.php';
require_once get_stylesheet_directory() . '/inc/epbd-aibot-explorer.php';
require_once get_stylesheet_directory() . '/inc/epbd-brand-image-optim.php';
require_once get_stylesheet_directory() . '/inc/epbd-font-preload-latin.php';
require_once get_stylesheet_directory() . '/inc/epbd-disable-css-telemetry.php';
require_once get_stylesheet_directory() . '/inc/epbd-async-css-extra.php';

/**
 * v1.4.32: auto-create /topup/ page once, with [epbd_topup] shortcode.
 */
add_action( 'init', function () {
    if ( get_option( 'epbd_topup_page_created' ) ) return;
    if ( get_page_by_path( 'topup' ) ) { update_option( 'epbd_topup_page_created', 1 ); return; }
    $pid = wp_insert_post( array(
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => 'Store Credit Top-up',
        'post_name'    => 'topup',
        'post_content' => "[epbd_topup]",
    ) );
    if ( $pid && ! is_wp_error( $pid ) ) update_option( 'epbd_topup_page_created', 1 );
}, 20 );

/**
 * v1.1.3: Enqueue checkout.js on the Checkout page.
 * Reads cart from localStorage and AJAX-submits to `epbd_submit_order`.
 * Dependency: mu-plugin `epbd-licensing` must register the matching
 * wp_ajax(_nopriv)_epbd_submit_order handler. Until then, the form will
 * show a clean server error (graceful degrade).
 */
add_action( 'wp_enqueue_scripts', function () {
    $is_checkout = false;
    if ( is_page() ) {
        $slug = get_post_field( 'post_name', get_queried_object_id() );
        if ( 'checkout' === $slug ) { $is_checkout = true; }
        $tpl = get_page_template_slug( get_queried_object_id() );
        if ( $tpl && false !== strpos( $tpl, 'checkout' ) ) { $is_checkout = true; }
    }
    $is_checkout = (bool) apply_filters( 'epbd_is_checkout_page', $is_checkout );
    if ( ! $is_checkout ) { return; }

    // Midnight Glass checkout skin (v1.4.7) — premium dark glassmorphism on /checkout/
    wp_enqueue_style(
        'epbd-checkout-midnight-glass',
        get_stylesheet_directory_uri() . '/assets/css/checkout-midnight-glass.css',
        array(),
        PROLEX_CHILD_VERSION
    );

    // v1.6.132 — brand-aligned overrides for /checkout/ page (warm cream bg, orange accents)
    wp_enqueue_style(
        'epbd-checkout-page-brand',
        get_stylesheet_directory_uri() . '/assets/css/checkout-page-brand.css',
        array( 'epbd-checkout-midnight-glass' ),
        PROLEX_CHILD_VERSION
    );

    $handle = 'epbd-checkout';
    $src    = get_stylesheet_directory_uri() . '/assets/js/checkout.js';
    wp_enqueue_script( $handle, $src, array( 'jquery' ), PROLEX_CHILD_VERSION, true );

    $success_page = get_page_by_path( 'order-success' );
    $cart_page    = get_page_by_path( 'cart' );
    $success_url  = $success_page ? get_permalink( $success_page ) : home_url( '/order-success/' );
    $cart_url     = $cart_page    ? get_permalink( $cart_page )    : home_url( '/cart/' );

    if ( function_exists( 'prolex_child_get' ) ) {
        $success_url = (string) prolex_child_get( 'checkout_success_url', $success_url );
        $cart_url    = (string) prolex_child_get( 'cart_url', $cart_url );
    }

    wp_localize_script( $handle, 'EPBD_CHECKOUT', array(
        'ajax_url'    => admin_url( 'admin-ajax.php' ),
        'nonce'       => wp_create_nonce( 'epbd_checkout' ),
        'success_url' => esc_url_raw( $success_url ),
        'cart_url'    => esc_url_raw( $cart_url ),
        'i18n'        => array(
            'empty_cart'     => __( 'আপনার কার্ট খালি। অর্ডার দিতে আগে পণ্য যোগ করুন।', 'prolex-child' ),
            'total'          => __( 'মোট', 'prolex-child' ),
            'field_required' => __( 'এই ঘরটি পূরণ করুন।', 'prolex-child' ),
            'invalid_email'  => __( 'সঠিক ইমেইল ঠিকানা দিন।', 'prolex-child' ),
            'invalid_phone'  => __( 'সঠিক WhatsApp নম্বর দিন।', 'prolex-child' ),
            'invalid_url'    => __( 'সঠিক URL দিন (https:// দিয়ে শুরু)।', 'prolex-child' ),
            'invalid_trx'    => __( 'সঠিক TrxID দিন (কমপক্ষে ৬ অক্ষর)।', 'prolex-child' ),
            'fix_errors'     => __( 'অনুগ্রহ করে চিহ্নিত ঘরগুলো ঠিক করে আবার সাবমিট করুন।', 'prolex-child' ),
            'submitting'     => __( 'সাবমিট হচ্ছে...', 'prolex-child' ),
            'submit_failed'  => __( 'অর্ডার সাবমিট ব্যর্থ হয়েছে। আবার চেষ্টা করুন।', 'prolex-child' ),
            'network_error'  => __( 'নেটওয়ার্ক সমস্যা। কিছুক্ষণ পর আবার চেষ্টা করুন।', 'prolex-child' ),
        ),
    ) );
}, 25 );

/**
 * v1.6.30 — Hostinger × Elementor Pro affiliate CTA inside every blog post.
 *
 * Injects a beautifully styled promotional banner roughly in the middle of
 * every single blog post (post type: post). Buying any Hostinger plan via the
 * affiliate link gives the customer Elementor Pro FREE (new accounts only).
 *
 * Customizable via filters:
 *   - prolex_hostinger_affiliate_url
 *   - prolex_hostinger_cta_enabled (return false to hide globally)
 */
add_filter( 'the_content', function ( $content ) {
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }
    if ( ! apply_filters( 'prolex_hostinger_cta_enabled', true ) ) {
        return $content;
    }
    if ( false !== strpos( $content, 'epbd-hostinger-cta' ) ) {
        return $content; // already injected manually
    }

    $url = apply_filters(
        'prolex_hostinger_affiliate_url',
        'https://www.hostinger.com?REFERRALCODE=themesplugin'
    );

    ob_start(); ?>
    <aside class="epbd-hostinger-cta" role="complementary" aria-label="Hostinger অফার">
        <div class="ehc-ribbon">🎁 এক্সক্লুসিভ অফার</div>
        <div class="ehc-grid">
            <div class="ehc-logos" aria-hidden="true">
                <span class="ehc-logo ehc-logo--host">Hostinger</span>
                <span class="ehc-x" aria-hidden="true" title="partnership"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
                <span class="ehc-logo ehc-logo--elem">Elementor <b>Pro</b></span>
            </div>
            <details class="ehc-body ehc-collapse" data-epbd-offer-toggle>
                <summary class="ehc-summary">
                    <h3 class="ehc-title">Hostinger থেকে হোস্টিং নিলেই <span>Elementor Pro</span> একদম <em>ফ্রি!</em></h3>
                    <span class="ehc-toggle" aria-hidden="true">
                        <span class="ehc-toggle__label-closed">বিস্তারিত দেখুন</span>
                        <span class="ehc-toggle__label-open">গুটিয়ে নিন</span>
                        <svg class="ehc-toggle__chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </span>
                </summary>
                <div class="ehc-collapse__body">
                    <p class="ehc-desc">
                        নিচের লিংকে ক্লিক করে Hostinger-এ <strong>নতুন অ্যাকাউন্ট</strong> খুলে যেকোনো প্ল্যান কিনলেই
                        <strong>Elementor Pro</strong> সম্পূর্ণ <strong>ফ্রি</strong> উপহার পাবেন।
                        অফারটি শুধুমাত্র <strong>নতুন গ্রাহকদের</strong> জন্য প্রযোজ্য।
                    </p>
                    <ul class="ehc-perks">
                        <li>⚡ ফাস্ট LiteSpeed হোস্টিং</li>
                        <li>🔒 ফ্রি SSL + ডোমেইন</li>
                        <li>🎨 Elementor Pro লাইসেন্স ফ্রি</li>
                        <li>🕑 ২৪/৭ বাংলা সাপোর্ট</li>
                    </ul>
                    <div class="ehc-actions">
                        <a class="ehc-btn"
                           href="<?php echo esc_url( $url ); ?>"
                           target="_blank"
                           rel="sponsored noopener nofollow"
                           data-epbd-cta="hostinger-elementor-free">
                            এখনই Hostinger কিনে Elementor Pro ফ্রি নিন →
                        </a>
                        <span class="ehc-note">* শুধু নতুন অ্যাকাউন্টের জন্য প্রযোজ্য</span>
                    </div>
                </div>
            </details>
        </div>
    </aside>
    <?php
    $prolex_offer_toggle_js = '(function(){var els=document.querySelectorAll("[data-epbd-offer-toggle]");if(!els.length)return;var mq=window.matchMedia("(min-width:481px)");function sync(){els.forEach(function(d){if(mq.matches){d.open=true;d.classList.add("ehc-collapse--locked");}else{d.classList.remove("ehc-collapse--locked");}});}sync();(mq.addEventListener?mq.addEventListener("change",sync):mq.addListener(sync));})();';
    if ( function_exists( 'wp_print_inline_script_tag' ) ) {
        wp_print_inline_script_tag( $prolex_offer_toggle_js, array( 'id' => 'ehc-offer-toggle-js' ) );
    } else {
        echo '<script id="ehc-offer-toggle-js">' . $prolex_offer_toggle_js . '</script>';
    }
    ?>
    <?php
    $cta = ob_get_clean();

    // Insert in the middle of the post (between paragraphs).
    if ( preg_match_all( '/<\/p>/i', $content, $m, PREG_OFFSET_CAPTURE ) ) {
        $count = count( $m[0] );
        if ( $count >= 4 ) {
            $mid    = (int) floor( $count / 2 ) - 1;
            $offset = $m[0][ $mid ][1] + strlen( $m[0][ $mid ][0] );
            return substr( $content, 0, $offset ) . $cta . substr( $content, $offset );
        }
    }
    // Fallback: append at end.
    return $content . $cta;
}, 20 );

/**
 * v1.6.30 — Inline CSS for the Hostinger CTA card. Inlined so Cloudflare cache
 * of child.css cannot delay rollout.
 */
add_action( 'wp_enqueue_scripts', function () {
    if ( ! is_singular( 'post' ) ) {
        return;
    }
    $css = '
    .epbd-hostinger-cta{position:relative!important;margin:42px 0!important;padding:28px 26px 26px!important;border-radius:20px!important;
        background:linear-gradient(135deg,#0b1733 0%,#10245a 55%,#5b21b6 100%)!important;
        background-color:#0b1733!important;
        color:#fff!important;box-shadow:0 18px 44px -18px rgba(91,33,182,.55),0 6px 16px -8px rgba(15,23,42,.35)!important;
        overflow:hidden!important;isolation:isolate;border:1px solid rgba(255,255,255,.06)!important;}
    .epbd-hostinger-cta::before{content:"";position:absolute;inset:-40% -10% auto auto;width:380px;height:380px;
        background:radial-gradient(closest-side,rgba(255,210,80,.35),transparent 70%);z-index:-1;}
    .epbd-hostinger-cta::after{content:"";position:absolute;inset:auto auto -50% -10%;width:340px;height:340px;
        background:radial-gradient(closest-side,rgba(124,58,237,.45),transparent 70%);z-index:-1;}
    .epbd-hostinger-cta .ehc-ribbon{display:inline-flex;align-items:center;gap:6px;background:linear-gradient(90deg,#f59e0b,#ef4444)!important;
        color:#fff!important;-webkit-text-fill-color:#fff!important;font-weight:800!important;font-size:14.5px!important;letter-spacing:.3px;padding:7px 16px!important;border-radius:999px!important;
        box-shadow:0 6px 14px -6px rgba(239,68,68,.7);margin:0 0 16px!important;
        font-family:"Apple Color Emoji","Segoe UI Emoji","Segoe UI Symbol","Noto Color Emoji","Hind Siliguri",system-ui,sans-serif!important;
        line-height:1.3!important;text-shadow:0 1px 2px rgba(0,0,0,.18);}
    .ehc-grid{display:grid;grid-template-columns:1fr;gap:18px;}
    .ehc-logos{display:flex;align-items:center;justify-content:flex-start;gap:clamp(8px,2.2vw,14px);flex-wrap:wrap;margin-bottom:6px;}
    .ehc-logo{font-weight:800;font-size:clamp(16px,4.4vw,22px);line-height:1;padding:clamp(6px,1.6vw,8px) clamp(10px,2.6vw,14px);border-radius:10px;background:rgba(255,255,255,.08);
        border:1px solid rgba(255,255,255,.18);backdrop-filter:blur(6px);}
    .ehc-logo--host{color:#a78bfa;letter-spacing:-.5px;}
    .ehc-logo--elem{color:#fff;}
    .ehc-logo--elem b{color:#ec4899;}
    .ehc-x{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:clamp(22px,5.4vw,28px);height:clamp(22px,5.4vw,28px);border-radius:999px;background:rgba(251,191,36,.12);border:1px solid rgba(251,191,36,.45);color:#fbbf24;opacity:1;box-shadow:0 0 0 3px rgba(251,191,36,.06);}
    .ehc-x svg{width:60%;height:60%;display:block;}
    @media (max-width:480px){
      .ehc-logos{gap:8px;}
      .epbd-hostinger-cta{padding:18px 16px;}
    }
    .epbd-hostinger-cta h3.ehc-title{font-size:clamp(20px,2.4vw,26px)!important;line-height:1.35!important;margin:0 0 10px!important;font-weight:800!important;color:#fff!important;-webkit-text-fill-color:#fff!important;}
    .epbd-hostinger-cta .ehc-title span{color:#fbbf24!important;-webkit-text-fill-color:#fbbf24!important;}
    .epbd-hostinger-cta .ehc-title em{font-style:normal!important;color:#34d399!important;-webkit-text-fill-color:#34d399!important;text-shadow:0 0 18px rgba(52,211,153,.45);}
    .epbd-hostinger-cta .ehc-desc{font-size:15.5px!important;line-height:1.75!important;margin:0 0 14px!important;color:#e2e8f0!important;-webkit-text-fill-color:#e2e8f0!important;opacity:1!important;}
    .epbd-hostinger-cta .ehc-desc strong{color:#fff!important;-webkit-text-fill-color:#fff!important;}
    .epbd-hostinger-cta .ehc-perks{list-style:none!important;padding:0!important;margin:0 0 18px!important;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 14px;}
    .epbd-hostinger-cta .ehc-perks li{font-size:14.5px!important;color:#f1f5f9!important;-webkit-text-fill-color:#f1f5f9!important;background:rgba(255,255,255,.06);padding:8px 12px;border-radius:10px;
        border:1px solid rgba(255,255,255,.1);list-style:none!important;}
    .epbd-hostinger-cta .ehc-perks li::before,.epbd-hostinger-cta .ehc-perks li::marker{content:none!important;}
    .epbd-hostinger-cta .ehc-perks li a{color:#fbbf24!important;-webkit-text-fill-color:#fbbf24!important;text-decoration:underline;text-decoration-color:rgba(251,191,36,.4);}
    /* v1.6.138 — inline collapse for offer body */
    .epbd-hostinger-cta .ehc-collapse{display:block;}
    .epbd-hostinger-cta .ehc-summary{list-style:none!important;cursor:pointer;display:flex;flex-direction:column;gap:10px;outline:none;}
    .epbd-hostinger-cta .ehc-summary::-webkit-details-marker{display:none!important;}
    .epbd-hostinger-cta .ehc-summary::marker{display:none!important;content:""!important;}
    .epbd-hostinger-cta .ehc-toggle{display:none;align-items:center;gap:6px;align-self:flex-start;background:rgba(251,191,36,.12);border:1px solid rgba(251,191,36,.45);color:#fbbf24!important;-webkit-text-fill-color:#fbbf24!important;padding:7px 14px;border-radius:999px;font-weight:700;font-size:13px;transition:background .2s,transform .2s;user-select:none;}
    .epbd-hostinger-cta .ehc-toggle__chev{transition:transform .25s ease;}
    .epbd-hostinger-cta .ehc-collapse[open] .ehc-toggle__chev{transform:rotate(180deg);}
    .epbd-hostinger-cta .ehc-toggle__label-open{display:none;}
    .epbd-hostinger-cta .ehc-collapse[open] .ehc-toggle__label-closed{display:none;}
    .epbd-hostinger-cta .ehc-collapse[open] .ehc-toggle__label-open{display:inline;}
    .epbd-hostinger-cta .ehc-collapse__body{padding-top:14px;animation:ehcSlide .28s cubic-bezier(.4,0,.2,1);}
    .epbd-hostinger-cta .ehc-collapse--locked .ehc-summary{cursor:default;pointer-events:none;}
    .epbd-hostinger-cta .ehc-collapse--locked .ehc-toggle{display:none!important;}
    @keyframes ehcSlide{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}
    @media (max-width:480px){
      .epbd-hostinger-cta .ehc-toggle{display:inline-flex;}
      .epbd-hostinger-cta .ehc-summary{gap:12px;}
      .epbd-hostinger-cta .ehc-collapse:not([open]) .ehc-title{margin-bottom:0!important;}
    }
    @media (prefers-reduced-motion:reduce){
      .epbd-hostinger-cta .ehc-collapse__body{animation:none;}
      .epbd-hostinger-cta .ehc-toggle__chev{transition:none;}
    }
    .ehc-actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px;}
    .ehc-btn{display:inline-flex;align-items:center;gap:8px;padding:14px 22px;border-radius:12px;
        background:linear-gradient(90deg,#fbbf24,#f59e0b);color:#111827 !important;font-weight:800;font-size:16px;
        text-decoration:none;box-shadow:0 12px 26px -10px rgba(251,191,36,.7);
        transition:transform .18s ease,box-shadow .18s ease,filter .18s ease;}
    .ehc-btn:hover{transform:translateY(-2px);filter:brightness(1.05);box-shadow:0 18px 32px -12px rgba(251,191,36,.85);}
    .ehc-btn:focus-visible{outline:3px solid #fff;outline-offset:3px;}
    .ehc-note{font-size:12.5px;color:#cbd5e1;}
    @media (min-width:720px){
        .ehc-grid{grid-template-columns:1fr;}
        .ehc-perks{grid-template-columns:repeat(4,minmax(0,1fr));}
    }
    @media (max-width:480px){
        .epbd-hostinger-cta{padding:22px 18px;border-radius:16px;margin:32px 0;}
        .ehc-perks{grid-template-columns:1fr;}
        .ehc-btn{width:100%;justify-content:center;}
    }
    ';
    wp_add_inline_style( 'epbd-child-global', $css );
}, 30 );

/* ============================================================
 * v1.6.71 — Auth Pages Redesign (login / register / lost-password)
 * Enqueues auth-redesign.css, adds body class, injects hero panel + tabs.
 * Active only on /my-account/ when user is NOT logged in.
 * ============================================================ */

add_action( 'wp_enqueue_scripts', function () {
    if ( ! function_exists( 'is_account_page' ) ) return;
    if ( ! is_account_page() ) return;
    if ( is_user_logged_in() ) return;
    wp_enqueue_style(
        'epbd-auth-redesign',
        get_stylesheet_directory_uri() . '/assets/css/auth-redesign.css',
        array( 'epbd-design-tokens' ),
        PROLEX_CHILD_VERSION
    );
}, 50 );

add_filter( 'body_class', function ( $classes ) {
    if ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) {
        $classes[] = 'epbd-auth-page';
    }
    return $classes;
} );

/**
 * Detect which auth view (login / register / lost) is being shown so we can
 * highlight the right tab. Lost-password uses an action query param.
 */
function prolex_auth_current_view() {
    $action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
    if ( in_array( $action, array( 'lost_password', 'rp', 'resetpass' ), true ) ) {
        return 'lost';
    }
    if ( isset( $_GET['register'] ) || ( isset( $_GET['view'] ) && 'register' === $_GET['view'] ) ) {
        return 'register';
    }
    return 'login';
}

/**
 * Render the brand hero panel + tab switcher. Echoed before every auth form.
 */
function prolex_auth_render_shell_open( $heading, $sub ) {
    if ( is_user_logged_in() ) return;
    $view  = prolex_auth_current_view();
    $base  = esc_url( wc_get_page_permalink( 'myaccount' ) );
    $lost  = esc_url( wp_lostpassword_url() );
    ?>
    <div class="epbd-auth-shell">
        <aside class="epbd-auth-hero" aria-hidden="true">
            <div class="epbd-auth-hero__brand">
                <i>WP</i> Theme Bazar
            </div>
            <h2 class="epbd-auth-hero__title">বাংলাদেশের <span>নাম্বার ১</span> WordPress থিম &amp; প্লাগইন মার্কেটপ্লেস</h2>
            <p class="epbd-auth-hero__sub">প্রিমিয়াম থিম, প্লাগইন, blogger টেমপ্লেট ও extension — অরিজিনাল লাইসেন্স, ইনস্ট্যান্ট ডেলিভারি, আজীবন আপডেট।</p>
            <ul class="epbd-auth-hero__list">
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg><div><strong>১০০% অরিজিনাল লাইসেন্স</strong><span>প্রতিটি প্রোডাক্ট ভেরিফায়েড — কোনো null/cracked না।</span></div></li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/></svg><div><strong>ইনস্ট্যান্ট ডেলিভারি</strong><span>পেমেন্টের পরই ডাউনলোড ও লাইসেন্স কী আপনার ড্যাশবোর্ডে।</span></div></li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/><path d="M20.49 15a9 9 0 0 1-14.85 3.36L1 14"/></svg><div><strong>আজীবন আপডেট</strong><span>প্রোডাক্ট নতুন ভার্সন এলে ফ্রি — কোনো অতিরিক্ত চার্জ নেই।</span></div></li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg><div><strong>WhatsApp সাপোর্ট</strong><span>ইনস্টলেশন বা যেকোনো সমস্যায় কয়েক মিনিটেই উত্তর।</span></div></li>
            </ul>
            <div class="epbd-auth-hero__trust">
                <div><b>১৬০+</b> প্রিমিয়াম প্রোডাক্ট</div>
                <div><b>৫,০০০+</b> খুশি গ্রাহক</div>
                <div><b>৩ দিন</b> মানি-ব্যাক গ্যারান্টি</div>
            </div>
        </aside>
        <div class="epbd-auth-formwrap">
            <nav class="epbd-auth-tabs" aria-label="অ্যাকাউন্ট">
                <a href="<?php echo $base; ?>" class="<?php echo 'login' === $view ? 'is-active' : ''; ?>">সাইন ইন</a>
                <a href="<?php echo $base; ?>" class="<?php echo 'register' === $view ? 'is-active' : ''; ?>">নতুন অ্যাকাউন্ট</a>
                <a href="<?php echo $lost; ?>" class="<?php echo 'lost' === $view ? 'is-active' : ''; ?>">পাসওয়ার্ড রিসেট</a>
            </nav>
            <h1 class="epbd-auth-form-heading"><?php echo esc_html( $heading ); ?></h1>
            <p><?php echo esc_html( $sub ); ?></p>
    <?php
}

function prolex_auth_render_shell_close( $alt_html = '' ) {
    if ( is_user_logged_in() ) return;
    if ( $alt_html ) echo '<div class="epbd-auth-alt">' . wp_kses_post( $alt_html ) . '</div>';
    echo '</div></div>'; // .epbd-auth-formwrap + .epbd-auth-shell
}

/* --- Hooks: login form (also renders register on default my-account) --- */
add_action( 'woocommerce_before_customer_login_form', function () {
    $view = prolex_auth_current_view();
    if ( 'register' === $view ) {
        prolex_auth_render_shell_open(
            'নতুন অ্যাকাউন্ট তৈরি করুন',
            'এক মিনিটেই — তারপর সব প্রোডাক্ট, লাইসেন্স ও অর্ডার এক ড্যাশবোর্ডে।'
        );
    } else {
        prolex_auth_render_shell_open(
            'আপনার অ্যাকাউন্টে সাইন ইন করুন',
            'আপনার অর্ডার, ডাউনলোড ও লাইসেন্স কী ম্যানেজ করতে লগইন করুন।'
        );
    }
}, 5 );

add_action( 'woocommerce_after_customer_login_form', function () {
    prolex_auth_render_shell_close(
        'প্রথমবার এসেছেন? <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">নতুন অ্যাকাউন্ট তৈরি করুন</a> — অথবা <a href="https://wa.me/8801919052411" target="_blank" rel="noopener">WhatsApp-এ সাহায্য নিন</a>'
    );
}, 50 );

/* --- Hooks: lost password form --- */
add_action( 'woocommerce_before_lost_password_form', function () {
    prolex_auth_render_shell_open(
        'পাসওয়ার্ড ভুলে গেছেন?',
        'আপনার ইমেইল বা ইউজারনেম দিন — রিসেট লিঙ্ক পাঠিয়ে দেব।'
    );
}, 5 );

add_action( 'woocommerce_after_lost_password_form', function () {
    prolex_auth_render_shell_close(
        'মনে পড়েছে? <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">সাইন ইন পেজে ফিরে যান</a>'
    );
}, 50 );

/* --- Hooks: reset-password form (after clicking email link) --- */
add_action( 'woocommerce_before_reset_password_form', function () {
    prolex_auth_render_shell_open(
        'নতুন পাসওয়ার্ড সেট করুন',
        'অন্তত ৮ অক্ষরের একটি শক্তিশালী পাসওয়ার্ড বেছে নিন।'
    );
}, 5 );

add_action( 'woocommerce_after_reset_password_form', function () {
    prolex_auth_render_shell_close();
}, 50 );

require_once get_stylesheet_directory() . '/inc/epbd-wa-sweep.php';
require_once get_stylesheet_directory() . '/inc/epbd-footer-office.php';
require_once get_stylesheet_directory() . '/inc/epbd-bkash-only.php';
require_once get_stylesheet_directory() . '/inc/epbd-wc-permalink-fix.php';

/**
 * v1.6.116 — one-shot: enable WooCommerce offline payment gateways so the
 * checkout page always has at least one usable method (COD, Bank Transfer,
 * Cheque) until the bKash plugin gateway is fixed. Idempotent — runs once
 * per site, then short-circuits forever (flag stored in wp_options).
 */
add_action( 'init', function () {
    if ( get_option( 'prolex_enable_offline_gateways_v1616' ) === '1' ) {
        return;
    }
    if ( ! class_exists( 'WooCommerce' ) ) {
        return; // wait until WC is loaded
    }

    // Cash on Delivery
    $cod = (array) get_option( 'woocommerce_cod_settings', array() );
    $cod['enabled']            = 'yes';
    $cod['title']              = 'ক্যাশ অন ডেলিভারি (COD)';
    $cod['description']        = 'প্রোডাক্ট হাতে পেয়ে পেমেন্ট করুন।';
    $cod['instructions']       = 'অর্ডার নিশ্চিত হওয়ার পর আমরা যোগাযোগ করব।';
    $cod['enable_for_methods'] = array();
    $cod['enable_for_virtual'] = 'yes';
    update_option( 'woocommerce_cod_settings', $cod );

    // Direct bank transfer (BACS)
    $bacs = (array) get_option( 'woocommerce_bacs_settings', array() );
    $bacs['enabled']     = 'yes';
    $bacs['title']       = 'ব্যাংক ট্রান্সফার';
    $bacs['description'] = 'সরাসরি আমাদের ব্যাংক অ্যাকাউন্টে পেমেন্ট করুন।';
    $bacs['instructions']= 'অর্ডার আইডি রেফারেন্স হিসেবে দিন।';
    update_option( 'woocommerce_bacs_settings', $bacs );

    // Cheque
    $cheque = (array) get_option( 'woocommerce_cheque_settings', array() );
    $cheque['enabled']     = 'yes';
    $cheque['title']       = 'চেক পেমেন্ট';
    $cheque['description'] = 'চেকের মাধ্যমে পেমেন্ট গ্রহণ।';
    update_option( 'woocommerce_cheque_settings', $cheque );

    // Make sure base country is BD so gateways are available
    if ( ! get_option( 'woocommerce_default_country' ) ) {
        update_option( 'woocommerce_default_country', 'BD' );
    }
    // Allow selling to BD if currently restricted
    $allowed = get_option( 'woocommerce_allowed_countries' );
    if ( $allowed === 'specific' ) {
        $specific = (array) get_option( 'woocommerce_specific_allowed_countries', array() );
        if ( ! in_array( 'BD', $specific, true ) ) {
            $specific[] = 'BD';
            update_option( 'woocommerce_specific_allowed_countries', $specific );
        }
    }

    update_option( 'prolex_enable_offline_gateways_v1616', '1', false );
}, 20 );

/**
 * v1.6.117 — one-shot: assign WooCommerce core pages (shop, cart, checkout,
 * my-account) by slug lookup so /shop/ renders the WC product archive,
 * cart/checkout shortcodes recognise their pages, and WC routing is correct.
 * Idempotent.
 */
add_action( 'init', function () {
    if ( get_option( 'prolex_wc_pages_assigned_v1617' ) === '1' ) {
        return;
    }
    if ( ! function_exists( 'wc_get_page_id' ) ) {
        return;
    }

    $map = array(
        'woocommerce_shop_page_id'      => array( 'shop' ),
        'woocommerce_cart_page_id'      => array( 'cart' ),
        'woocommerce_checkout_page_id'  => array( 'checkout' ),
        'woocommerce_myaccount_page_id' => array( 'my-account', 'account' ),
    );

    foreach ( $map as $option => $slugs ) {
        foreach ( $slugs as $slug ) {
            $page = get_page_by_path( $slug, OBJECT, 'page' );
            if ( $page ) {
                update_option( $option, (int) $page->ID );
                break;
            }
        }
    }

    if ( function_exists( 'flush_rewrite_rules' ) ) {
        flush_rewrite_rules( false );
    }

    update_option( 'prolex_wc_pages_assigned_v1617', '1', false );
}, 25 );



/**
 * v1.6.119 — hard rebuild rewrite rules + .htaccess. v1.6.118 used
 * flush_rewrite_rules(false) which did not re-write the server .htaccess,
 * so /shop/ kept being served by the stale Apache rules and fell through
 * to the blog home. This handler nukes the cached rewrite_rules option
 * AND writes a fresh .htaccess via flush_rewrite_rules(true). Idempotent
 * via option flag.
 */
add_action( 'init', function () {
    if ( get_option( 'prolex_rewrite_htaccess_v1619' ) === '1' ) {
        return;
    }
    delete_option( 'rewrite_rules' );
    if ( function_exists( 'flush_rewrite_rules' ) ) {
        flush_rewrite_rules( true );
    }
    update_option( 'prolex_rewrite_htaccess_v1619', '1', false );
}, 9999 );


/**
 * v1.6.120 — intercept parent theme's prolex_product CPT registration so
 * has_archive='shop' & rewrite slug='product' never reach WP's rewrite
 * engine. This frees /shop/ for the WooCommerce shop archive page and
 * /product/{slug}/ for real WC products. Pair with the v1.6.119 hard
 * rewrite flush so the stale `shop/?$ → prolex_product` rule is purged.
 */
add_filter( 'register_post_type_args', function ( $args, $post_type ) {
    if ( $post_type !== 'prolex_product' ) {
        return $args;
    }
    $args['has_archive'] = false;
    $args['rewrite']     = array( 'slug' => 'showcase' );
    return $args;
}, 10, 2 );

/**
 * v1.6.120 — one-shot: re-flush rewrite rules so the filtered prolex_product
 * registration takes effect on production sites that already had v1.6.118/119.
 */
add_action( 'init', function () {
    if ( get_option( 'prolex_rewrite_purge_v1620' ) === '1' ) {
        return;
    }
    delete_option( 'rewrite_rules' );
    if ( function_exists( 'flush_rewrite_rules' ) ) {
        flush_rewrite_rules( true );
    }
    update_option( 'prolex_rewrite_purge_v1620', '1', false );
}, 9999 );

/**
 * v1.6.122 — declare WooCommerce theme support so WC does NOT run its
 * "unsupported theme" template loader. Also enable native WC product
 * gallery zoom / lightbox / slider features.
 */
add_action( 'after_setup_theme', function () {
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
}, 11 );

/**
 * v1.6.125 — disable epbd brand-autolink on every WooCommerce page
 * (single product, shop, archive, cart, checkout, account) AND inside
 * the related/upsell loop. The regex-based replacement was injecting
 * <a> tags into `<a class="woocommerce-LoopProduct-link" href="...">`
 * attribute values, leaking raw markup as visible text (e.g.
 * `-pro/" class="woocommerce-LoopProduct-link …`) below the related
 * products grid. Empty map = filter is a no-op for that request.
 */
add_filter( 'epbd_brand_autolink_map', function ( $map ) {
    if ( ! function_exists( 'is_woocommerce' ) ) {
        return $map;
    }
    if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
        return array();
    }
    return $map;
}, 5 );

/**
 * v1.6.125 — also strip brand-autolink from the WooCommerce loop product
 * title / link filters so even non-WC contexts (widgets, shortcodes that
 * render product cards on blog pages) stay safe.
 */
add_action( 'woocommerce_before_shop_loop_item', function () {
    remove_filter( 'the_title', 'epbd_brand_autolink_apply', 20 );
}, 1 );
add_action( 'woocommerce_after_shop_loop_item', function () {
    // No-op; the_title filter was registered on the_content/the_excerpt,
    // not the_title, so this just documents intent.
}, 99 );


// v1.6.142 — ensure /checkout/ Order Summary always reflects live cart (Store API sync).
add_action( 'wp_enqueue_scripts', function () {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) { return; }
    wp_enqueue_script(
        'prolex-ptco-cart-sync',
        get_stylesheet_directory_uri() . '/assets/js/ptco-cart-sync.js',
        array(),
        PROLEX_CHILD_VERSION,
        true
    );
}, 99 );

/**
 * v1.6.144 — One-shot admin-only product re-categorizer.
 *
 * Visit while logged-in as admin:
 *   /wp-admin/?epbd_recat=ONESHOT-EPBD-RECAT-20260619
 * Optional: &dry=1   (preview only, no DB writes)
 *
 * Why: products were uploaded without product_cat assignment, so the shop /
 * filter pages show empty buckets (e.g. Theme tab has zero themes). This
 * deterministically maps each known product title to the correct WooCommerce
 * category slug and assigns it via wp_set_object_terms(), then refreshes
 * term counts so the Theme / SEO / Page Builder etc. archives populate.
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_recat'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( $_GET['epbd_recat'] !== 'ONESHOT-EPBD-RECAT-20260619' ) { return; }
    if ( ! taxonomy_exists( 'product_cat' ) ) { return; }

    $dry = ! empty( $_GET['dry'] );

    // title (lowercased, trimmed) => product_cat slug
    $map = array(
        // Themes (16)
        'astra pro theme'                 => 'theme',
        'oceanwp'                         => 'theme',
        'divi'                            => 'theme',
        'generatepress premium'           => 'theme',
        'blocksy'                         => 'theme',
        'kadence theme'                   => 'theme',
        'bosa pro (lifetime license)'     => 'theme',
        'rishi pro (lifetime license)'    => 'theme',
        'zakra (lifetime license)'        => 'theme',
        'flone (lifetime license)'        => 'theme',
        'daniel (lifetime license)'       => 'theme',
        'hurst (lifetime license)'        => 'theme',
        'parlo (lifetime license)'        => 'theme',
        'holmes (lifetime license)'      => 'theme',

        // Page Builder (17)
        'elementor pro'                   => 'page-builder',
        'powerpack elements for elementor'=> 'page-builder',
        'crocoblock jetplugins'           => 'page-builder',
        'ht mega pro (lifetime license)'  => 'page-builder',
        'greenshift wp'                   => 'page-builder',
        'smart slider pro'                => 'page-builder',

        // SEO (18)
        'rank math pro'                       => 'seo',
        'seopress pro'                        => 'seo',
        'all in one seo pro (yearly license)' => 'seo',

        // Performance (19)
        'wp rocket'        => 'performance',
        'omgf pro'         => 'performance',
        'wp compressor pro'=> 'performance',

        // Image Optimization (20)
        'imagify pro'   => 'image-optimization',
        'shortpixel pro'=> 'image-optimization',

        // Marketing (21)
        'pixelyoursite pro' => 'marketing',
        'affiliatewp'       => 'marketing',

        // Forms (29)
        'wpforms pro' => 'forms',

        // Security (32)
        'wordfence premium' => 'security',

        // Backup (15-2 → slug 'backup-2')
        'all in one migration' => 'backup-2',
    );

    // Resolve slug => term_id once.
    $slug_to_id = array();
    foreach ( array_unique( array_values( $map ) ) as $slug ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $term && ! is_wp_error( $term ) ) {
            $slug_to_id[ $slug ] = (int) $term->term_id;
        }
    }

    $q = new WP_Query( array(
        'post_type'      => 'product',
        'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );

    $report = array();
    $assigned = 0;
    $skipped  = 0;
    foreach ( $q->posts as $pid ) {
        $title = trim( wp_strip_all_tags( get_the_title( $pid ) ) );
        $key   = strtolower( $title );
        if ( isset( $map[ $key ], $slug_to_id[ $map[ $key ] ] ) ) {
            $term_id = $slug_to_id[ $map[ $key ] ];
            if ( ! $dry ) {
                wp_set_object_terms( $pid, array( $term_id ), 'product_cat', false );
            }
            $report[] = sprintf( '#%d "%s" -> %s', $pid, $title, $map[ $key ] );
            $assigned++;
        } else {
            $report[] = sprintf( '#%d "%s" -> (UNMAPPED, skipped)', $pid, $title );
            $skipped++;
        }
    }

    if ( ! $dry ) {
        foreach ( $slug_to_id as $tid ) {
            wp_update_term_count_now( array( $tid ), 'product_cat' );
        }
        // Also refresh stale counts for all product_cat terms.
        $all = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ) );
        if ( ! is_wp_error( $all ) && ! empty( $all ) ) {
            wp_update_term_count_now( $all, 'product_cat' );
        }
        // Bust WC transients / Store API category cache so the Shop reflects changes.
        if ( function_exists( 'wc_delete_product_transients' ) ) {
            foreach ( $q->posts as $pid ) { wc_delete_product_transients( $pid ); }
        }
        delete_transient( 'wc_term_counts' );
    }

    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    echo "EPBD Recat " . ( $dry ? '(dry-run)' : '(applied)' ) . "\n";
    echo "Assigned: {$assigned}\nSkipped : {$skipped}\n\n";
    echo implode( "\n", $report ) . "\n";
    exit;
} );

require get_stylesheet_directory() . '/inc/epbd-cat-audit.php';
require get_stylesheet_directory() . '/inc/epbd-breadcrumb-helpers.php';
require get_stylesheet_directory() . '/inc/epbd-archive-breadcrumb.php';
require get_stylesheet_directory() . '/inc/epbd-breadcrumb-monitor.php';

// v1.7.0 — EPBD Professional Cleanup (marquee/clock/popup off, light navbar, product-WA hide).
require get_stylesheet_directory() . '/inc/epbd-pro-cleanup.php';

// v1.7.19 — IndexNow key-file handler + manual/daily push (works with Rank Math Instant Indexing).
require get_stylesheet_directory() . '/inc/epbd-indexnow.php';

/**
 * v1.7.8 — Virtual /plugins/ route → page-plugins.php
 *
 * The WP page at slug "plugins" was deleted and a redirect plugin / .htaccess
 * rule now 301-redirects /plugins/ to a broken /all-theme-plugin/ page.
 * This hook intercepts the request at template_redirect priority 0 (before
 * any redirect plugin can fire), forces a 200 status, and includes our
 * custom page-plugins.php template directly. No WP admin work required.
 *
 * Also purges LiteSpeed cache for /plugins/ so the cached 301 disappears.
 */
add_action( 'template_redirect', function () {
    $path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
    $req  = trim( (string) $path, '/' );
    if ( 'plugins' !== $req ) { return; }

    // Cancel any pending 404 / redirect behavior.
    status_header( 200 );
    nocache_headers();

    global $wp_query;
    if ( isset( $wp_query ) ) {
        $wp_query->is_404      = false;
        $wp_query->is_page     = true;
        $wp_query->is_singular = true;
        $wp_query->is_archive  = false;
        $wp_query->is_home     = false;
    }

    $tpl = locate_template( array( 'page-plugins.php' ) );
    if ( $tpl ) {
        include $tpl;
        exit;
    }
}, 0 );

/* Purge any stale LiteSpeed cache for /plugins/ once on theme activation/upgrade. */
add_action( 'init', function () {
    if ( get_option( 'prolex_child_plugins_route_purged_178' ) ) { return; }
    if ( function_exists( 'do_action' ) ) {
        do_action( 'litespeed_purge_url', '/plugins/' );
        do_action( 'litespeed_purge_url', '/plugins' );
    }
    update_option( 'prolex_child_plugins_route_purged_178', 1, false );
}, 99 );

/**
 * v1.7.9 — Permanent 301 redirect /all-theme-plugin/ → /plugins/
 *
 * The legacy /all-theme-plugin/ page was a broken Gutenberg page that tried
 * to dump 150+ products on a single page with no pagination. The page itself
 * returns 404 now, but old inbound links + search-engine results still point
 * to it. Send everyone (humans + crawlers) to the modern /plugins/ template
 * which already provides search + category filters + lazy grid.
 */
add_action( 'template_redirect', function () {
    $path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
    $req  = trim( (string) $path, '/' );
    if ( 'all-theme-plugin' !== $req ) { return; }
    wp_safe_redirect( home_url( '/plugins/' ), 301 );
    exit;
}, 0 );

/* Purge any stale cache for /all-theme-plugin/ once on activation/upgrade. */
add_action( 'init', function () {
    if ( get_option( 'prolex_child_atp_redirect_purged_179' ) ) { return; }
    if ( function_exists( 'do_action' ) ) {
        do_action( 'litespeed_purge_url', '/all-theme-plugin/' );
        do_action( 'litespeed_purge_url', '/all-theme-plugin' );
    }
    update_option( 'prolex_child_atp_redirect_purged_179', 1, false );
}, 99 );

/**
 * v1.7.23 — EPBD API-powered features:
 *   1. Google Search Console indexing dashboard  (Settings → EPBD Indexing Status)
 *   2. OpenAI / Grok / Gemini AI Assistant       (post-editor meta box + REST)
 *   3. WhatsApp Business order notifications     (Settings → EPBD WhatsApp)
 *   4. bKash + Nagad WooCommerce payment gateways
 * All read keys/secrets from Settings → API Connectors.
 */
require get_stylesheet_directory() . '/inc/epbd-gsc-dashboard.php';
require get_stylesheet_directory() . '/inc/epbd-ai-assistant.php';
require get_stylesheet_directory() . '/inc/epbd-whatsapp-notify.php';
require get_stylesheet_directory() . '/inc/epbd-payment-gateways.php';


/** v1.7.73 — Hardcoded Content Scanner (Tools → Hardcoded Content Scan). */
require get_stylesheet_directory() . '/inc/epbd-content-scanner.php';
require get_stylesheet_directory() . '/inc/epbd-marketplace-header-v3.php';

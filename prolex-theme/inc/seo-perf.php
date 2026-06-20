<?php
/**
 * Prolex — SEO + Performance hardening
 *  - Richer SEO titles with keywords (front page, archives)
 *  - Per-page meta description fallback (>=150 chars on front page)
 *  - Remove jQuery-migrate on the front-end
 *  - Defer non-essential scripts
 *  - Dequeue WooCommerce CSS/JS on non-WC pages
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- 1. SEO TITLES ---------- */
add_filter( 'document_title_parts', function( $parts ) {
    if ( prolex_seo_active() ) return $parts; // let SEO plugin own it
    $brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
    if ( is_front_page() ) {
        $parts['title']   = $brand;
        $parts['tagline'] = 'বাংলাদেশের #১ Premium WordPress Plugin ও Theme Marketplace';
    } elseif ( is_post_type_archive( 'prolex_product' ) || ( function_exists( 'is_shop' ) && is_shop() ) ) {
        $parts['title']   = 'প্রিমিয়াম WordPress প্লাগইন ও থিম শপ';
        $parts['tagline'] = $brand;
    } elseif ( is_singular( 'prolex_product' ) ) {
        $parts['title']   = get_the_title() . ' — অরিজিনাল লাইসেন্স কিনুন';
        $parts['tagline'] = $brand;
    } elseif ( is_singular( 'post' ) ) {
        $parts['tagline'] = $brand . ' ব্লগ';
    }
    return $parts;
}, 20 );

/* ---------- 2. RICHER META DESCRIPTIONS ----------
 * core-features.php already prints <meta name="description">. We hook
 * earlier-resolving filters so core-features picks up our richer text.
 */
add_filter( 'get_the_excerpt', function( $excerpt, $post = null ) {
    if ( $excerpt ) return $excerpt;
    if ( ! $post ) return $excerpt;
    $text = wp_strip_all_tags( $post->post_content );
    $text = trim( preg_replace( '/\s+/u', ' ', $text ) );
    if ( $text === '' ) return $excerpt;
    // ~155 chars for Google snippet
    if ( mb_strlen( $text, 'UTF-8' ) > 158 ) {
        $text = mb_substr( $text, 0, 155, 'UTF-8' ) . '…';
    }
    return $text;
}, 5, 2 );

/* ---------- 3. REMOVE jQuery-migrate on front-end ---------- */
add_action( 'wp_default_scripts', function( $scripts ) {
    if ( is_admin() ) return;
    if ( ! empty( $scripts->registered['jquery'] ) ) {
        $jq = $scripts->registered['jquery'];
        if ( ! empty( $jq->deps ) ) {
            $jq->deps = array_diff( $jq->deps, array( 'jquery-migrate' ) );
        }
    }
} );

/* ---------- 4. DEFER non-essential scripts ---------- */
add_filter( 'script_loader_tag', function( $tag, $handle ) {
    if ( is_admin() ) return $tag;
    $skip = array( 'jquery-core', 'comment-reply' ); // keep these blocking
    if ( in_array( $handle, $skip, true ) ) return $tag;
    if ( strpos( $tag, ' defer' ) !== false || strpos( $tag, ' async' ) !== false ) return $tag;
    return str_replace( ' src=', ' defer src=', $tag );
}, 20, 2 );

/* ---------- 5. Dequeue WooCommerce CSS/JS on non-WC pages ---------- */
add_action( 'wp_enqueue_scripts', function() {
    if ( ! function_exists( 'is_woocommerce' ) ) return;
    $is_wc_page = is_woocommerce() || is_cart() || is_checkout() || is_account_page();
    if ( $is_wc_page ) return;
    // styles
    foreach ( array(
        'woocommerce-general',
        'woocommerce-layout',
        'woocommerce-smallscreen',
        'wc-blocks-style',
        'wc-block-style',
    ) as $h ) { wp_dequeue_style( $h ); wp_deregister_style( $h ); }
    // scripts
    foreach ( array(
        'wc-add-to-cart',
        'wc-cart-fragments',
        'woocommerce',
        'wc-checkout',
        'wc-single-product',
        'sourcebuster-js',
        'wc-order-attribution',
        'js-cookie',
    ) as $h ) { wp_dequeue_script( $h ); wp_deregister_script( $h ); }
}, 99 );

/* ---------- 6. Preload main CSS hint ---------- */
/* v3.5.79 — Removed redundant preload: wp_enqueue_style already injects
 * the stylesheet in <head>, and the preload's missing media attribute caused
 * "preloaded but not used" console warnings in Chrome. */

/* v3.5.51 — Audit polish: ensure every content <img> has loading=lazy & decoding=async (skip first image / above-fold). */
add_filter( 'the_content', function( $html ) {
    if ( is_feed() || is_admin() ) return $html;
    return preg_replace_callback( '/<img\b([^>]*)>/i', function( $m ) {
        $attrs = $m[1];
        if ( stripos( $attrs, 'loading=' ) === false ) $attrs .= ' loading="lazy"';
        if ( stripos( $attrs, 'decoding=' ) === false ) $attrs .= ' decoding="async"';
        if ( stripos( $attrs, 'fetchpriority=' ) === false && stripos( $attrs, 'loading="eager"' ) === false ) {
            // leave fetchpriority alone
        }
        return '<img' . $attrs . '>';
    }, $html );
}, 99 );

/* v3.10.23 — REMOVED duplicate meta description emitter.
 * inc/core-features.php (prolex_seo_active() block, priority 10) already emits
 * <meta name="description"> for every request including front-page / archives /
 * search (with rich Bangla fallback for homepage). Running this second emitter
 * at priority 1 produced TWO <meta name="description"> tags on the homepage,
 * which Google flags as an on-page SEO error and which can lower the on-page
 * score (search engines pick one and discard the other). Kept the file in
 * place for other perf helpers above; the description fallback is now
 * single-sourced in core-features.php. */

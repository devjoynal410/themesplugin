<?php
/**
 * EPBD — WooCommerce short description auto-fallback.
 *
 * যেসব product-এ admin খালি short description (post_excerpt) রেখেছেন,
 * সেখানে full description-এর প্রথম paragraph থেকে dynamic excerpt
 * generate করে display করা হয়। কোনো hardcoded copy নেই; admin চাইলে
 * Woo product editor-এ short description লিখলেই সেটাই priority পাবে।
 *
 * @package ProlexChild
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'epbd_short_desc_autofallback' ) ) {
    function epbd_short_desc_autofallback( $short_desc, $product = null ) {
        // Non-empty admin value wins.
        if ( is_string( $short_desc ) && trim( wp_strip_all_tags( $short_desc ) ) !== '' ) {
            return $short_desc;
        }
        // Resolve product object → full description content.
        $content = '';
        if ( $product && is_object( $product ) && method_exists( $product, 'get_description' ) ) {
            $content = (string) $product->get_description();
        }
        if ( $content === '' ) {
            $post = is_object( $product ) && method_exists( $product, 'get_id' )
                ? get_post( $product->get_id() )
                : get_post();
            if ( $post ) {
                $content = (string) $post->post_content;
            }
        }
        if ( $content === '' ) return $short_desc;

        // Take first paragraph (or first 40 words) — strip blocks/shortcodes safely.
        $content = strip_shortcodes( $content );
        $content = wp_strip_all_tags( $content, true );
        $content = preg_replace( '/\s+/u', ' ', $content );
        $content = trim( $content );
        if ( $content === '' ) return $short_desc;

        // First sentence/paragraph break, else 40 words.
        $first = $content;
        $break = preg_match( '/^(.{60,}?[।!?\.])\s/u', $content, $m ) ? $m[1] : '';
        if ( $break !== '' ) {
            $first = $break;
        } else {
            $first = wp_trim_words( $content, 40, '…' );
        }
        return wpautop( esc_html( $first ) );
    }
}

// Filters run in WC core both for display (the_content-equivalent) and store API.
add_filter( 'woocommerce_short_description', 'epbd_short_desc_autofallback', 10, 1 );

// On single product pages WC reads $post->post_excerpt directly via
// woocommerce_template_single_excerpt → apply_filters('woocommerce_short_description', $post->post_excerpt).
// To cover the WC Store/REST API response too, hook get_the_excerpt for product post type.
add_filter( 'get_the_excerpt', function ( $excerpt, $post = null ) {
    if ( ! $post && function_exists( 'get_post' ) ) {
        $post = get_post();
    }
    if ( ! $post || $post->post_type !== 'product' ) return $excerpt;
    if ( trim( wp_strip_all_tags( (string) $excerpt ) ) !== '' ) return $excerpt;
    $product = function_exists( 'wc_get_product' ) ? wc_get_product( $post->ID ) : null;
    return epbd_short_desc_autofallback( '', $product );
}, 10, 2 );

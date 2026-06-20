<?php
/**
 * Themes Plugin Brand Autolink (v1.6.17)
 *
 * Auto-links plain-text brand mentions in post/page content & excerpts
 * to their canonical product pages on themesplugin.net.
 *
 * Safe rules:
 *  - Only the FIRST occurrence per post per brand is linked.
 *  - Never touches text inside existing <a>, headings, code, pre, script, style.
 *  - Skipped on the product page itself (no self-link).
 *  - Word-boundary aware; case-insensitive; preserves original casing.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'epbd_brand_autolink_map' ) ) {
    function epbd_brand_autolink_map() {
        // pattern => product slug (under /product/<slug>/)
        return apply_filters( 'epbd_brand_autolink_map', array(
            'WP Rocket'        => 'wp-rocket',
            'Rank Math Pro'    => 'rank-math-pro',
            'Rank Math'        => 'rank-math-pro',
            'Elementor Pro'    => 'elementor-pro',
            'Elementor'        => 'elementor-pro',
            'WPForms Pro'      => 'wpforms-pro',
            'WPForms'          => 'wpforms-pro',
            'ShortPixel'       => 'shortpixel-pro',
            'Imagify'          => 'imagify-pro',
            'PixelYourSite'    => 'pixelyoursite-pro',
        ) );
    }
}

if ( ! function_exists( 'epbd_brand_autolink_apply' ) ) {
    function epbd_brand_autolink_apply( $html ) {
        if ( ! is_string( $html ) || $html === '' ) { return $html; }
        if ( is_admin() && ! wp_doing_ajax() )      { return $html; }
        if ( is_feed() )                            { return $html; }

        // Don't self-link on the product page itself.
        if ( function_exists( 'is_singular' ) && is_singular( 'prolex_product' ) ) {
            return $html;
        }

        $map = epbd_brand_autolink_map();
        if ( empty( $map ) ) { return $html; }

        // Sort by length DESC so "Rank Math Pro" matches before "Rank Math".
        $brands = array_keys( $map );
        usort( $brands, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );

        // Split HTML so we only operate on text nodes outside protected tags.
        // v1.7.10 — Two-pass split:
        //   1) protect block contents of <a>, <h1..6>, <code>, <pre>, <script>,
        //      <style>, <button>, <select>, <textarea> (don't auto-link inside).
        //   2) ALSO protect any HTML tag itself (anything between < and >), so
        //      brand names appearing inside attributes like <img alt="…Elementor…">
        //      are never replaced — that previously injected an <a> into the
        //      alt attribute, prematurely closing the alt quote and leaking
        //      srcset/sizes/loading as raw text on /themes/ and similar pages.
        $protected_blocks = '<a|<h1|<h2|<h3|<h4|<h5|<h6|<code|<pre|<script|<style|<button|<select|<textarea';
        $parts = preg_split(
            '#(' . $protected_blocks . '[^>]*>.*?</(?:a|h[1-6]|code|pre|script|style|button|select|textarea)>|<[^>]+>)#is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );
        if ( ! is_array( $parts ) ) { return $html; }

        $done = array(); // brand => true once linked.

        foreach ( $parts as $i => $chunk ) {
            // Odd indexes are the protected blocks — skip.
            if ( $i % 2 === 1 ) { continue; }
            if ( $chunk === '' || strpos( $chunk, '<' ) === 0 && substr( $chunk, 0, 2 ) !== '< ' ) {
                // Still process: may be plain text after a tag close.
            }

            foreach ( $brands as $brand ) {
                if ( ! empty( $done[ $brand ] ) ) { continue; }
                $slug = $map[ $brand ];
                if ( ! $slug ) { continue; }

                $pattern = '/\b(' . preg_quote( $brand, '/' ) . ')\b/i';
                $url = esc_url( home_url( '/product/' . $slug . '/' ) );
                $replaced = 0;
                $tmp = @preg_replace_callback(
                    $pattern,
                    function ( $m ) use ( $url ) {
                        return '<a href="' . $url . '" class="epbd-brand-link" data-epbd-brand="1">' . $m[1] . '</a>';
                    },
                    $chunk,
                    1,
                    $replaced
                );
                if ( is_string( $tmp ) && $replaced > 0 ) {
                    $chunk = $tmp;
                    $done[ $brand ] = true;
                }
            }

            $parts[ $i ] = $chunk;
        }

        return implode( '', $parts );
    }
}

add_filter( 'the_content', 'epbd_brand_autolink_apply', 20 );
add_filter( 'the_excerpt', 'epbd_brand_autolink_apply', 20 );

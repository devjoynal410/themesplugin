<?php
/**
 * Themes Plugin Child — [epbd_checkout] shortcode (v1.3.4)
 * Embeds the native checkout form on any page or post.
 * Usage:  [epbd_checkout]
 *
 * Renders the parent theme's template-parts/checkout-body.php so layout and
 * logic stay in one place. Safe to drop into Gutenberg, Elementor, widgets.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_shortcode( 'epbd_checkout', 'epbd_checkout_shortcode' );
function epbd_checkout_shortcode( $atts = array(), $content = '', $tag = '' ) {
    // Don't double-render on the canonical /checkout/ page.
    if ( is_page( 'checkout' ) || is_page_template( 'page-checkout.php' ) ) {
        return '';
    }
    $partial = locate_template( 'template-parts/checkout-body.php' );
    if ( ! $partial ) {
        return '<div class="pp-alert pp-alert--error">Checkout টেমপ্লেট পাওয়া যায়নি — parent theme আপডেট করুন (v3.5.24+)।</div>';
    }
    ob_start();
    include $partial;
    return ob_get_clean();
}

/* Alias for convenience. */
add_shortcode( 'prolex_checkout', 'epbd_checkout_shortcode' );

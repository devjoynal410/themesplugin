<?php
/**
 * Themes Plugin Cart shortcode — graceful no-op.
 *
 * The cart UI is rendered by the theme template + floating-cart drawer; no
 * shortcode is needed. However, the Cart WP page historically contains a
 * literal [epbd_cart] string, which WordPress prints verbatim when the
 * shortcode is unregistered. Registering it as a no-op makes the literal
 * disappear without requiring the page content to be edited.
 *
 * Filterable so future versions can plug in a real renderer without breaking
 * the no-op contract.
 *
 * @package EPBD_Pixel_Perfect_Child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'epbd_cart_shortcode' ) ) {
    function epbd_cart_shortcode( $atts = array(), $content = '' ) {
        /**
         * Allow other code to render real markup in place of the empty no-op.
         *
         * @param string $html  HTML to output (default '').
         * @param array  $atts  Shortcode attributes.
         */
        return (string) apply_filters( 'epbd_cart_shortcode_html', '', (array) $atts );
    }
    add_shortcode( 'epbd_cart', 'epbd_cart_shortcode' );
}

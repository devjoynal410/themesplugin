<?php
/**
 * Strip stray [epbd_checkout] / [prolex_checkout] shortcode text from
 * front-end output. The shortcode itself still works on its own checkout
 * page (page-checkout.php), but any leftover literal text accidentally
 * pasted into post/page content, excerpts, widgets, or menu items will be
 * silently removed on the front-end so visitors never see "[epbd_checkout]".
 *
 * @package PixelPerfectChild
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function epbd_strip_checkout_sc( $content ) {
    if ( is_admin() || ! is_string( $content ) || $content === '' ) { return $content; }
    // Skip on the actual checkout page — shortcode renders normally there.
    if ( function_exists( 'is_page_template' ) && is_page_template( 'page-checkout.php' ) ) { return $content; }
    return preg_replace( '/\[\/?(?:epbd|prolex)_checkout(?:\s[^\]]*)?\]/i', '', $content );
}

add_filter( 'the_content',        'epbd_strip_checkout_sc', 1 );
add_filter( 'the_excerpt',        'epbd_strip_checkout_sc', 1 );
add_filter( 'the_title',          'epbd_strip_checkout_sc', 1 );
add_filter( 'widget_text',        'epbd_strip_checkout_sc', 1 );
add_filter( 'widget_text_content','epbd_strip_checkout_sc', 1 );
add_filter( 'widget_block_content','epbd_strip_checkout_sc', 1 );
add_filter( 'comment_text',       'epbd_strip_checkout_sc', 1 );
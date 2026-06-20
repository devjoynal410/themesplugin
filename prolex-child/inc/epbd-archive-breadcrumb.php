<?php
/**
 * WP-core archive breadcrumb injection.
 *
 * Strategy split (v1.6.152):
 *   1. Visible HTML breadcrumb — inject before <header class="archive-header">
 *      via template_redirect → ob_start callback (mirrors the v1.6.149 logic
 *      that proved stable on live).
 *   2. BreadcrumbList JSON-LD — emitted in wp_head independently, so a
 *      problem in the visible-HTML path never blocks structured data, and
 *      vice versa. JSON-LD in <head> is fully valid for Google Rich Results.
 *
 * WooCommerce archives (shop / product_cat / product_tag) are handled in
 * woocommerce.php — we explicitly skip them here.
 *
 * @since prolex-child 1.6.149
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Helpers: detect non-WC archive + compute crumb labels ------ */

function epbd_arch_is_target() {
    if ( is_admin() ) { return false; }
    if ( ! ( is_category() || is_tag() || is_tax() || is_author() || is_date() ) ) { return false; }
    if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) { return false; }
    return true;
}

function epbd_arch_labels() {
    $current = '';
    if ( is_category() || is_tag() || is_tax() ) {
        $current = single_term_title( '', false );
    } elseif ( is_author() ) {
        $current = get_the_author();
    } elseif ( is_date() ) {
        $current = wp_strip_all_tags( get_the_archive_title() );
    }
    $parent_label = is_category() ? __( 'Categories', 'prolex' )
                  : ( is_tag() ? __( 'Tags', 'prolex' )
                  : ( is_author() ? __( 'Authors', 'prolex' ) : __( 'Archive', 'prolex' ) ) );
    return array( $current, $parent_label );
}

/* ---------- 1. Visible HTML breadcrumb via ob_start (v1.6.149 logic) --- */

add_action( 'template_redirect', function () {
    // v1.7.71 — Off by default; archive header inject moved to a safer hook in future.
    if ( ! apply_filters( 'epbd_archive_breadcrumb_ob_rewrite_enabled', false ) ) { return; }
    if ( ! epbd_arch_is_target() ) { return; }

    ob_start( function ( $html ) {
        if ( strpos( $html, '<header class="archive-header">' ) === false ) {
            return $html;
        }
        list( $current, $parent_label ) = epbd_arch_labels();
        $bc = '<nav class="epbd-pdp__breadcrumb" aria-label="Breadcrumb" style="max-width:1200px;margin:0 auto;padding:14px 20px 0">'
            . '<div class="woocommerce-breadcrumb">'
            . '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'prolex' ) . '</a>'
            . '<span class="sep">/</span>'
            . '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( $parent_label ) . '</a>'
            . '<span class="sep">/</span>'
            . '<span>' . esc_html( $current ) . '</span>'
            . '</div></nav>';
        return preg_replace(
            '#(<header class="archive-header">)#',
            $bc . '$1',
            $html,
            1
        );
    } );
}, 0 );

/* ---------- 2. BreadcrumbList JSON-LD via wp_head ---------------------- */

add_action( 'wp_head', function () {
    if ( ! epbd_arch_is_target() ) { return; }
    if ( ! function_exists( 'epbd_breadcrumb_jsonld' ) ) { return; }
    list( $current, $parent_label ) = epbd_arch_labels();
    if ( ! $current ) { return; }
    epbd_breadcrumb_jsonld( array(
        array( 'name' => __( 'Home', 'prolex' ), 'item' => home_url( '/' ) ),
        array( 'name' => $parent_label,          'item' => home_url( '/' ) ),
        array( 'name' => $current,               'item' => epbd_current_url() ),
    ) );
}, 50 );

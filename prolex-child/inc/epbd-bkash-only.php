<?php
/**
 * EPBD bKash-only Checkout
 * Force-hide all payment gateways except bKash PGW (epbd_bkash_pgw)
 * regardless of admin Payments toggles.
 *
 * Override (emergency): wp-config.php → define( 'EPBD_BKASH_ONLY', false );
 * Per-request bypass (admin only): ?epbd_all_gateways=1
 * Admin diagnostic: ?epbd_gw_debug=1
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_available_payment_gateways', function ( $gateways ) {
    if ( is_admin() && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) return $gateways;
    if ( defined( 'EPBD_BKASH_ONLY' ) && false === EPBD_BKASH_ONLY ) return $gateways;
    if ( isset( $_GET['epbd_all_gateways'] ) && current_user_can( 'manage_woocommerce' ) ) return $gateways;
    if ( ! is_array( $gateways ) || empty( $gateways ) ) return $gateways;
    $allowed  = array( 'epbd_bkash_pgw', 'pcc_bkash' );
    $filtered = array();
    foreach ( $gateways as $id => $gw ) {
        if ( in_array( $id, $allowed, true ) ) $filtered[ $id ] = $gw;
    }
    return ! empty( $filtered ) ? $filtered : $gateways;
}, 9999 );

add_action( 'wp_loaded', function () {
    if ( empty( $_GET['epbd_gw_debug'] ) ) return;
    if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'forbidden', 403 );
    if ( ! function_exists( 'WC' ) ) wp_die( 'WC missing' );
    $pg = WC()->payment_gateways();
    if ( ! $pg ) wp_die( 'payment_gateways not initialized' );
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    $reg = array();
    foreach ( $pg->payment_gateways() as $id => $gw ) {
        $reg[ $id ] = array( 'title' => $gw->get_title(), 'enabled' => ( 'yes' === $gw->enabled ) );
    }
    $available = $pg->get_available_payment_gateways();
    echo wp_json_encode( array(
        'site'                    => home_url(),
        'child_version'           => defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : null,
        'filter_active'           => true,
        'allowed_ids'             => array( 'epbd_bkash_pgw', 'pcc_bkash' ),
        'registered'              => $reg,
        'available_after_filter'  => array_keys( $available ),
        'note'                    => 'available_after_filter এ শুধু epbd_bkash_pgw থাকলে ফিল্টার OK। খালি থাকলে PGW disabled — safety fallback original list ফিরে দেয়।',
    ), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
    exit;
}, 99 );

/**
 * Force the parent theme's custom checkout-body to render ONLY bKash.
 * Parent exposes the filter `prolex_checkout_enabled_methods` over the
 * Customizer toggle map; we override it after admin toggles are read.
 */
add_filter( 'prolex_checkout_enabled_methods', function ( $enabled ) {
    if ( ! is_array( $enabled ) ) $enabled = array();
    foreach ( $enabled as $k => $v ) { $enabled[ $k ] = false; }
    $enabled['bkash'] = true;
    return $enabled;
}, 9999 );

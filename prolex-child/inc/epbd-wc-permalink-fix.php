<?php
/**
 * v1.6.114 — Free the /product/<slug>/ URL space for WooCommerce.
 *
 * Parent theme inc/shop.php registers a custom `prolex_product` CPT with
 * `rewrite => ['slug' => 'product']`. Because the theme loads before the
 * WooCommerce plugin, the legacy CPT wins URL routing and every
 * /product/<slug>/ request hits single-prolex_product.php instead of WC's
 * single-product template — so the add-to-cart button never renders and the
 * cart stays empty (which in turn hides every checkout gateway).
 *
 * Fix: rewrite the legacy CPT's slug to `legacy-product` via the
 * `register_post_type_args` filter (runs before register_post_type stores
 * the args), then flush rewrite rules ONCE so WC owns /product/<slug>/.
 *
 * Old /product/<slug>/ links that pointed at prolex_product posts will
 * continue to work as long as a matching WC product exists at the same
 * slug — that's already the case on this site (32 prolex_product = 32 WC
 * product, identical slugs). For any legacy-only post the new canonical
 * URL is /legacy-product/<slug>/.
 *
 * No parent theme edit. Pure child override.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'register_post_type_args', function ( $args, $post_type ) {
    if ( $post_type !== 'prolex_product' ) {
        return $args;
    }
    if ( ! is_array( $args ) ) {
        return $args;
    }
    $rw = isset( $args['rewrite'] ) && is_array( $args['rewrite'] ) ? $args['rewrite'] : array();
    $rw['slug']       = 'legacy-product';
    $rw['with_front'] = false;
    $args['rewrite']  = $rw;
    // Keep query var stable so existing admin filters still work.
    if ( ! isset( $args['query_var'] ) || $args['query_var'] === true ) {
        $args['query_var'] = 'prolex_product';
    }
    return $args;
}, 99, 2 );

// One-shot rewrite flush after activation/upgrade.
add_action( 'init', function () {
    $flag = 'epbd_wc_permalink_flushed_v1_6_114';
    if ( get_option( $flag ) === 'yes' ) {
        return;
    }
    // Run late so WC has registered its product CPT too.
    flush_rewrite_rules( false );
    update_option( $flag, 'yes', false );
}, 9999 );

// Admin notice once, so the site owner knows what happened.
add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $seen = get_option( 'epbd_wc_permalink_notice_v1_6_114' );
    if ( $seen === 'yes' ) return;
    echo '<div class="notice notice-success is-dismissible"><p><strong>EPBD v1.6.114:</strong> WooCommerce-এর জন্য <code>/product/&lt;slug&gt;/</code> permalink মুক্ত করা হয়েছে। Legacy <code>prolex_product</code> CPT এখন <code>/legacy-product/&lt;slug&gt;/</code>-এ আছে। Rewrite rules auto-flushed।</p></div>';
    update_option( 'epbd_wc_permalink_notice_v1_6_114', 'yes', false );
} );

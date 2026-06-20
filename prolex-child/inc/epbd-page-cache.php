<?php
/**
 * EPBD Page Cache — child-theme bootstrapper.
 *
 * Drops a mu-plugin (wp-content/mu-plugins/epbd-page-cache.php) that:
 *   - Serves a previously cached HTML response for anonymous GET requests
 *     before WordPress loads themes/plugins (drastically lowers TTFB → LCP).
 *   - Captures the rendered HTML for cacheable requests via ob_start().
 *   - Purges automatically on content / theme / customizer changes.
 *
 * Cache root: wp-content/cache/epbd-page-cache/
 * TTL: 1 hour (filter: epbd_pc_ttl).
 *
 * v1.6.46
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'epbd_pc_install_muplugin' ) ) {
    function epbd_pc_install_muplugin() {
        $mu_dir  = WPMU_PLUGIN_DIR;
        $mu_file = $mu_dir . '/epbd-page-cache.php';
        $src     = trailingslashit( get_stylesheet_directory() ) . 'mu/epbd-page-cache.mu.php';
        if ( ! is_dir( $mu_dir ) ) { @wp_mkdir_p( $mu_dir ); }
        if ( ! is_dir( $mu_dir ) || ! is_writable( $mu_dir ) ) { return; }
        if ( ! file_exists( $src ) ) { return; }
        $new = @file_get_contents( $src );
        if ( $new === false ) { return; }
        $cur = file_exists( $mu_file ) ? @file_get_contents( $mu_file ) : '';
        if ( $cur !== $new ) { @file_put_contents( $mu_file, $new ); }

        // Ensure cache dir exists & writable
        $cache_dir = WP_CONTENT_DIR . '/cache/epbd-page-cache';
        if ( ! is_dir( $cache_dir ) ) { @wp_mkdir_p( $cache_dir ); }
        // Hardening: index.html + .htaccess deny direct browse
        if ( is_dir( $cache_dir ) ) {
            if ( ! file_exists( $cache_dir . '/index.html' ) ) {
                @file_put_contents( $cache_dir . '/index.html', '' );
            }
            if ( ! file_exists( $cache_dir . '/.htaccess' ) ) {
                @file_put_contents( $cache_dir . '/.htaccess', "Deny from all\n" );
            }
        }
    }
}
add_action( 'init', 'epbd_pc_install_muplugin', 1 );
add_action( 'after_switch_theme', 'epbd_pc_install_muplugin' );

/**
 * Purge cache on common content/theme changes.
 * (The mu-plugin also registers these, but child-theme hooks ensure purges
 * happen even if the mu-plugin file gets removed accidentally.)
 */
if ( ! function_exists( 'epbd_pc_purge_all' ) ) {
    function epbd_pc_purge_all() {
        $dir = WP_CONTENT_DIR . '/cache/epbd-page-cache';
        if ( ! is_dir( $dir ) ) { return; }
        $h = @opendir( $dir );
        if ( ! $h ) { return; }
        while ( ( $f = readdir( $h ) ) !== false ) {
            if ( $f === '.' || $f === '..' ) { continue; }
            if ( substr( $f, -5 ) === '.html' || substr( $f, -5 ) === '.meta' ) {
                @unlink( $dir . '/' . $f );
            }
        }
        closedir( $h );
    }
}
foreach ( array(
    'save_post', 'deleted_post', 'trashed_post', 'transition_post_status',
    'comment_post', 'edit_comment', 'wp_set_comment_status',
    'switch_theme', 'after_switch_theme', 'customize_save_after',
    'wp_update_nav_menu', 'updated_option', 'update_option_active_plugins',
    'woocommerce_update_product', 'woocommerce_new_product',
) as $h ) {
    add_action( $h, 'epbd_pc_purge_all', 99 );
}

/**
 * Admin: Tools → EPBD Page Cache — show stats + manual purge.
 */
add_action( 'admin_menu', function () {
    add_management_page( 'EPBD Page Cache', '⚡ EPBD Page Cache', 'manage_options', 'epbd-page-cache', 'epbd_pc_admin_page' );
} );

if ( ! function_exists( 'epbd_pc_admin_page' ) ) {
    function epbd_pc_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        if ( isset( $_POST['epbd_pc_purge'] ) && check_admin_referer( 'epbd_pc_purge' ) ) {
            epbd_pc_purge_all();
            echo '<div class="notice notice-success"><p>Cache সম্পূর্ণ মুছে ফেলা হয়েছে।</p></div>';
        }
        $dir  = WP_CONTENT_DIR . '/cache/epbd-page-cache';
        $mu   = WPMU_PLUGIN_DIR . '/epbd-page-cache.php';
        $files = 0; $bytes = 0;
        if ( is_dir( $dir ) ) {
            $items = @scandir( $dir );
            if ( is_array( $items ) ) {
                foreach ( $items as $f ) {
                    if ( substr( $f, -5 ) !== '.html' ) { continue; }
                    $files++;
                    $bytes += (int) @filesize( $dir . '/' . $f );
                }
            }
        }
        echo '<div class="wrap"><h1>⚡ EPBD Page Cache</h1>';
        echo '<table class="widefat striped" style="max-width:760px"><tbody>';
        echo '<tr><th>Mu-plugin file</th><td><code>' . esc_html( $mu ) . '</code> — ' . ( file_exists( $mu ) ? '<span style="color:#0a7">active ✓</span>' : '<span style="color:#c00">missing ✗</span>' ) . '</td></tr>';
        echo '<tr><th>Cache directory</th><td><code>' . esc_html( $dir ) . '</code> — ' . ( is_writable( $dir ) ? 'writable ✓' : 'not writable ✗' ) . '</td></tr>';
        echo '<tr><th>Cached pages</th><td>' . (int) $files . '</td></tr>';
        echo '<tr><th>Cache size</th><td>' . esc_html( size_format( $bytes ) ) . '</td></tr>';
        echo '<tr><th>TTL</th><td>' . (int) apply_filters( 'epbd_pc_ttl', 3600 ) . ' সেকেন্ড</td></tr>';
        echo '</tbody></table>';
        echo '<form method="post" style="margin-top:16px">';
        wp_nonce_field( 'epbd_pc_purge' );
        echo '<button class="button button-primary" name="epbd_pc_purge" value="1">🧹 Cache পুরোপুরি মুছুন</button>';
        echo '</form>';
        echo '<p style="margin-top:24px;color:#666"><strong>কীভাবে কাজ করে:</strong> অ্যানোনিমাস ভিজিটরদের জন্য rendered HTML ১ ঘন্টার জন্য cache হয়। লগইন করা user, cart-এ আইটেম থাকা user, POST request — কোনোটাই cache হয় না। Post/comment/theme/customizer যেকোনো পরিবর্তনে cache auto-purge হয়।</p>';
        echo '</div>';
    }
}

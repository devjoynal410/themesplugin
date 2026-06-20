<?php
/**
 * EPBD Admin Performance Booster
 * ------------------------------
 * /wp-admin/index.php (Dashboard) ও সামগ্রিক admin slowness fix:
 *   1) Dashboard widgets বন্ধ — WordPress News, Quick Draft, Activity, Site Health, Welcome
 *      (এগুলো external HTTP + heavy DB query চালায়)
 *   2) Heartbeat — Dashboard-এ disable, post editor-এ 60s slow করা, admin-ajax pressure কমে
 *   3) Browser update notice, welcome panel disable
 *   4) Plugin update API call defer (admin_init thrash কমায়)
 *   5) Emoji + embed scripts disable admin-এ
 *   6) Admin bar থেকে WP logo + comments bubble (slow query) সরানো
 *   7) Search admin-এ post_count truncate (large post lists দ্রুত হয়)
 *
 * Trigger Customizer toggle: EPBD Settings → "Admin Speed Boost" (default: ON)
 * Bypass URL: /wp-admin/?epbd_no_perf=1 (যদি debugging দরকার হয়)
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function epbd_admin_perf_enabled() {
    if ( isset( $_GET['epbd_no_perf'] ) ) { return false; }
    // Default ON; theme-mod can disable.
    return (bool) get_theme_mod( 'epbd_admin_speed_boost', true );
}

/* ---------------- 1) Dashboard widgets ---------------- */
add_action( 'wp_dashboard_setup', function () {
    if ( ! epbd_admin_perf_enabled() ) { return; }
    global $wp_meta_boxes;
    $kill = array(
        'dashboard_primary',        // WordPress News (external fetch, biggest culprit)
        'dashboard_quick_press',
        'dashboard_recent_drafts',
        'dashboard_recent_comments',
        'dashboard_activity',
        'dashboard_right_now',
        'dashboard_site_health',
        'dashboard_php_nag',
        'dashboard_incoming_links',
        'dashboard_plugins',
        'dashboard_secondary',
    );
    foreach ( array( 'normal', 'side' ) as $ctx ) {
        foreach ( array( 'core', 'high', 'low' ) as $pri ) {
            foreach ( $kill as $id ) {
                if ( isset( $wp_meta_boxes['dashboard'][ $ctx ][ $pri ][ $id ] ) ) {
                    unset( $wp_meta_boxes['dashboard'][ $ctx ][ $pri ][ $id ] );
                }
            }
        }
    }
    // Welcome panel
    remove_action( 'welcome_panel', 'wp_welcome_panel' );
}, 999 );

add_action( 'admin_init', function () {
    if ( ! epbd_admin_perf_enabled() ) { return; }
    // Welcome panel option = 0 for everyone on this install
    update_user_meta( get_current_user_id(), 'show_welcome_panel', 0 );
} );

/* ---------------- 2) Heartbeat ---------------- */
add_filter( 'heartbeat_settings', function ( $s ) {
    if ( ! epbd_admin_perf_enabled() ) { return $s; }
    $s['interval'] = 60; // default 15
    return $s;
} );
add_action( 'init', function () {
    if ( ! epbd_admin_perf_enabled() || ! is_admin() ) { return; }
    $screen_id = isset( $_GET['page'] ) ? '' : ( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '' );
    // Disable heartbeat completely on Dashboard + listing screens (not on post edit)
    if ( strpos( $screen_id, 'post.php' ) === false && strpos( $screen_id, 'post-new.php' ) === false ) {
        wp_deregister_script( 'heartbeat' );
    }
}, 1 );

/* ---------------- 3) Browser nag + welcome ---------------- */
add_action( 'wp_dashboard_setup', function () {
    if ( ! epbd_admin_perf_enabled() ) { return; }
    remove_meta_box( 'dashboard_browser_nag', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_php_nag', 'dashboard', 'normal' );
}, 1000 );

/* ---------------- 4) Defer external plugin/theme update HTTP calls ---------------- */
add_filter( 'pre_site_transient_update_plugins', function ( $value ) {
    static $in = false;
    if ( $in ) { return $value; }
    if ( ! epbd_admin_perf_enabled() ) { return $value; }
    // On Dashboard screen, serve cached transient unconditionally — no live fetch
    if ( function_exists( 'get_current_screen' ) ) {
        $s = get_current_screen();
        if ( $s && in_array( $s->id, array( 'dashboard', 'index' ), true ) ) {
            $in = true;
            // Read raw option directly to avoid re-firing this same filter (recursion → OOM).
            $cached = get_option( '_site_transient_update_plugins' );
            $in = false;
            if ( $cached ) { return $cached; }
        }
    }
    return $value;
}, 5 );

/* ---------------- 5) Emoji + embed in admin ---------------- */
add_action( 'admin_init', function () {
    if ( ! epbd_admin_perf_enabled() ) { return; }
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'admin_print_styles',  'print_emoji_styles' );
    remove_action( 'wp_head',             'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head',             'wp_oembed_add_host_js' );
} );

/* ---------------- 6) Admin bar slim ---------------- */
add_action( 'admin_bar_menu', function ( $bar ) {
    if ( ! epbd_admin_perf_enabled() ) { return; }
    $bar->remove_node( 'wp-logo' );
    $bar->remove_node( 'comments' );    // count query slow on big sites
    $bar->remove_node( 'wp-logo-external' );
    $bar->remove_node( 'updates' );     // shows after update check; safe — Updates page still available
}, 999 );

/* ---------------- 7) Customizer toggle ---------------- */
add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_setting( 'epbd_admin_speed_boost', array(
        'default'           => true,
        'transport'         => 'refresh',
        'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'epbd_admin_speed_boost', array(
        'type'        => 'checkbox',
        'section'     => 'title_tagline',
        'label'       => 'Admin Speed Boost (Dashboard widgets + Heartbeat off)',
        'description' => 'Bypass করতে: /wp-admin/?epbd_no_perf=1',
    ) );
} );

/* ---------------- 8) Dashboard summary widget — light replacement ---------------- */
add_action( 'wp_dashboard_setup', function () {
    if ( ! epbd_admin_perf_enabled() ) { return; }
    wp_add_dashboard_widget( 'epbd_dash_summary', 'EPBD — Quick Summary', function () {
        $order_count   = (int) wp_count_posts( 'prolex_order' )->publish;
        $product_count = (int) wp_count_posts( 'prolex_product' )->publish;
        $today_orders  = 0;
        $q = new WP_Query( array(
            'post_type'      => 'prolex_order',
            'post_status'    => 'any',
            'date_query'     => array( array( 'after' => '24 hours ago' ) ),
            'fields'         => 'ids',
            'posts_per_page' => -1,
            'no_found_rows'  => true,
        ) );
        $today_orders = $q->post_count;
        wp_reset_postdata();
        printf(
            '<ul style="line-height:1.9;margin:0;"><li>🛒 Orders (24h): <strong>%d</strong></li><li>📦 Total orders: <strong>%d</strong></li><li>🎁 Products: <strong>%d</strong></li><li><a href="%s">All Orders →</a></li></ul>',
            $today_orders, $order_count, $product_count,
            esc_url( admin_url( 'edit.php?post_type=prolex_order' ) )
        );
    } );
}, 1001 );

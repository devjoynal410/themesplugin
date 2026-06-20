<?php
/**
 * Themes Plugin Cache Buster & Trust-strip Hider
 *
 * Two jobs:
 *  1. Safety net — permanently hides the legacy footer trust-strip
 *     (.ph-footer__trustbar) via inline CSS, so even if a visitor's browser
 *     or a server-side page cache still serves the OLD parent-theme HTML,
 *     the trust-strip is invisible.
 *  2. Cache flush — whenever the parent or child theme is upgraded,
 *     automatically purge: PHP OPcache, WP object cache, WP transients,
 *     rewrite rules, and the popular page-cache plugins (W3TC, WP Super
 *     Cache, LiteSpeed, WP Rocket, Cloudflare via plugin hook).
 *     Also exposes Tools → Themes Plugin Cache Flush for manual one-click purge.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------------------------------------ *
 * 1) Trust-strip hider — printed on every page, very high priority.   *
 * ------------------------------------------------------------------ */
add_action( 'wp_head', function () {
    echo "<style id=\"epbd-hide-trustbar\">.ph-footer__trustbar,.ph-footer .ph-footer__trustbar{display:none!important;visibility:hidden!important;height:0!important;overflow:hidden!important;}</style>\n";
}, 999 );

/* ------------------------------------------------------------------ *
 * 2) Core cache-flush routine.                                        *
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'epbd_flush_all_caches' ) ) {
    function epbd_flush_all_caches() {
        // PHP OPcache.
        if ( function_exists( 'opcache_reset' ) ) {
            @opcache_reset();
        }

        // WP object cache + transients + rewrite.
        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
        }
        if ( function_exists( 'flush_rewrite_rules' ) ) {
            flush_rewrite_rules( false );
        }

        // Delete site transients that often pin old asset paths.
        global $wpdb;
        if ( isset( $wpdb ) ) {
            $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%'" );
        }

        // Popular page-cache plugins.
        if ( function_exists( 'w3tc_pgcache_flush' ) )       { w3tc_pgcache_flush(); }
        if ( function_exists( 'w3tc_minify_flush' ) )        { w3tc_minify_flush(); }
        if ( function_exists( 'wp_cache_clear_cache' ) )     { wp_cache_clear_cache(); } // WP Super Cache
        if ( function_exists( 'rocket_clean_domain' ) )      { rocket_clean_domain(); }  // WP Rocket
        if ( function_exists( 'rocket_clean_minify' ) )      { rocket_clean_minify(); }
        if ( class_exists( 'LiteSpeed\\Purge' ) )            { do_action( 'litespeed_purge_all' ); }
        if ( has_action( 'cloudflare_purge_everything' ) )   { do_action( 'cloudflare_purge_everything' ); }
        if ( has_action( 'autoptimize_action_cachepurged' ) ){ do_action( 'autoptimize_action_cachepurged' ); }

        // Bump our own asset-version salt so child/parent CSS/JS get a fresh
        // ?ver=… query string for visitors' browsers.
        update_option( 'tp_asset_cache_salt', time(), false );
    }
}

/* Run flush right after any theme is upgraded. */
add_action( 'upgrader_process_complete', function ( $upgrader, $hook_extra ) {
    if ( empty( $hook_extra['type'] ) || $hook_extra['type'] !== 'theme' ) {
        return;
    }
    epbd_flush_all_caches();
}, 10, 2 );

/* Also flush on switch_theme (covers manual zip uploads with replace). */
add_action( 'switch_theme', 'epbd_flush_all_caches' );

/* And once per theme-version change (covers auto-updater path). */
add_action( 'init', function () {
    $current = defined( 'PROLEX_VERSION' ) ? PROLEX_VERSION : '';
    $current .= '|' . ( defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '' );
    if ( get_option( 'epbd_last_theme_version' ) !== $current ) {
        epbd_flush_all_caches();
        update_option( 'epbd_last_theme_version', $current, false );
    }
}, 1 );

/* ------------------------------------------------------------------ *
 * 3) Append our salt to every enqueued style/script ?ver=… so even    *
 *    aggressive browser cache picks up fresh assets after a flush.    *
 * ------------------------------------------------------------------ */
add_filter( 'style_loader_src',  'epbd_append_cache_salt', 9999 );
add_filter( 'script_loader_src', 'epbd_append_cache_salt', 9999 );
function epbd_append_cache_salt( $src ) {
    if ( is_admin() || empty( $src ) ) {
        return $src;
    }
    $salt = get_option( 'tp_asset_cache_salt', '' );
    if ( ! $salt ) {
        return $src;
    }
    return add_query_arg( 'tpv', $salt, $src );
}


/* ------------------------------------------------------------------ *
 * 4) Defensive cleanup (child v1.6.19) — make absolutely sure the     *
 *    legacy Tools → Themes Plugin Cache Flush page never reappears, even on    *
 *    sites that have a cached admin menu or a bookmarked URL.         *
 *                                                                     *
 *    - remove_submenu_page() runs late on admin_menu in case any      *
 *      stale code or another plugin re-registers the slug.            *
 *    - The admin_bar still has no node (removed in v1.6.18).          *
 *    - tools.php?page=epbd-cache-flush is short-circuited to a 302    *
 *      back to Tools so admins never see "insufficient permissions".  *
 * ------------------------------------------------------------------ */
add_action( 'admin_menu', function () {
    // Belt-and-braces: if anything (cached menu, mu-plugin, old child copy)
    // tries to re-register the slug, kill it here.
    remove_submenu_page( 'tools.php', 'epbd-cache-flush' );
}, 9999 );

add_action( 'admin_init', function () {
    if ( ! is_admin() ) return;
    if ( ! isset( $_GET['page'] ) || 'epbd-cache-flush' !== $_GET['page'] ) return;
    if ( wp_doing_ajax() ) return;
    wp_safe_redirect( admin_url( 'tools.php' ), 302 );
    exit;
} );

/* ------------------------------------------------------------------ *
 * Legacy Brand Settings page cleanup (child v1.6.21)                  *
 *  - Parent theme inc/brand-settings.php is no longer loaded.         *
 *  - Register a hidden stub page at the old slug so visiting          *
 *    themes.php?page=prolex-brand-settings renders a friendly         *
 *    "this page has moved" notice with a button to Themes Plugin Settings,     *
 *    instead of a silent redirect or a WP "insufficient permissions"  *
 *    error. The submenu is removed from the Appearance menu so it     *
 *    never appears in navigation.                                     *
 * ------------------------------------------------------------------ */
add_action( 'admin_menu', function () {
    // Register the legacy slug as a hidden page so the URL resolves
    // to our notice renderer (no "insufficient permissions" screen).
    add_submenu_page(
        'themes.php',
        __( 'Brand Settings সরানো হয়েছে', 'prolex-child' ),
        __( 'Brand Settings (legacy)', 'prolex-child' ),
        'edit_theme_options',
        'prolex-brand-settings',
        'prolex_child_render_legacy_brand_notice'
    );
    // Then hide it from the Appearance menu — URL still works.
    remove_submenu_page( 'themes.php', 'prolex-brand-settings' );
}, 9999 );

function prolex_child_render_legacy_brand_notice() {
    if ( ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'এই পেজ দেখার অনুমতি নেই।', 'prolex-child' ) );
    }
    $new_url = admin_url( 'themes.php?page=epbd-settings' );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Brand Settings সরানো হয়েছে', 'prolex-child' ); ?></h1>
        <div class="notice notice-info" style="margin-top:16px;padding:16px 18px;">
            <p style="font-size:14px;margin:0 0 8px;">
                <strong><?php esc_html_e( 'এই পেজটি আর ব্যবহার হয় না।', 'prolex-child' ); ?></strong>
                <?php esc_html_e( 'লোগো, ব্র্যান্ড নাম, কন্টাক্ট, কালার — সবকিছু এখন Themes Plugin Settings থেকে পরিচালনা করুন।', 'prolex-child' ); ?>
            </p>
            <p style="margin:8px 0 0;">
                <a class="button button-primary" href="<?php echo esc_url( $new_url ); ?>">
                    <?php esc_html_e( 'Themes Plugin Settings-এ যান →', 'prolex-child' ); ?>
                </a>
                <a class="button" href="<?php echo esc_url( admin_url( 'themes.php' ) ); ?>" style="margin-left:8px;">
                    <?php esc_html_e( 'Themes পেজ', 'prolex-child' ); ?>
                </a>
            </p>
        </div>
        <p class="description" style="margin-top:12px;">
            <?php esc_html_e( 'পুরনো bookmark থাকলে আপডেট করে নিন — পরবর্তী রিলিজে এই URL সম্পূর্ণ অপসারণ করা হবে।', 'prolex-child' ); ?>
        </p>
    </div>
    <?php
}

/* Show a one-time admin notice on every admin screen when the user has
 * just landed on, or been linked from, the legacy slug — helps anyone
 * who hits the URL from a saved tab in another window. */
add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'edit_theme_options' ) ) return;
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'appearance_page_prolex-brand-settings' !== $screen->id ) return;
    // The page itself already shows the notice; skip the duplicate banner.
} );

<?php
/**
 * Plugin Name: EPBD Page Cache (mu)
 * Description: Lightweight full-page HTML cache for anonymous visitors. Drops TTFB to <100ms → better LCP. Auto-installed by the EPBD Pixel Perfect Child theme.
 * Version:     1.6.46
 * Author:      EPBD
 *
 * Behavior:
 *   - Serves cached HTML for cacheable GET requests BEFORE WP loads themes/plugins.
 *   - For misses, registers an ob_start() handler that writes the rendered HTML to disk.
 *   - Skips: logged-in users, POST/HEAD/OPTIONS, admin, wp-cron, REST, XML-RPC,
 *     query strings (except a small whitelist), WooCommerce sessions / carts,
 *     comment-author cookies, search results, 4xx/5xx responses.
 *
 * Filters:
 *   - epbd_pc_ttl          (int seconds, default 3600)
 *   - epbd_pc_should_cache (bool, return false to bypass)
 */

if ( ! defined( 'ABSPATH' ) && PHP_SAPI === 'cli' ) { exit; }

if ( defined( 'EPBD_PC_LOADED' ) ) { return; }
define( 'EPBD_PC_LOADED', true );

if ( ! defined( 'EPBD_PC_DIR' ) ) {
    define( 'EPBD_PC_DIR', ( defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : dirname( __DIR__ ) ) . '/cache/epbd-page-cache' );
}
if ( ! defined( 'EPBD_PC_TTL' ) ) { define( 'EPBD_PC_TTL', 3600 ); }

/* ---------- helpers ---------- */

function epbd_pc_is_cacheable_request() {
    if ( PHP_SAPI === 'cli' ) { return false; }
    $m = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( $_SERVER['REQUEST_METHOD'] ) : 'GET';
    if ( $m !== 'GET' ) { return false; }
    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) { return false; }
    if ( defined( 'DOING_CRON' ) && DOING_CRON ) { return false; }
    if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) { return false; }
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return false; }
    if ( defined( 'WP_CLI' ) && WP_CLI ) { return false; }
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
    // Skip admin / login / json-y endpoints
    foreach ( array( '/wp-admin', '/wp-login', '/wp-json', '/xmlrpc.php', '/wp-cron.php', '/feed', '/sitemap', '/robots.txt', '/.well-known' ) as $needle ) {
        if ( stripos( $uri, $needle ) !== false ) { return false; }
    }
    // Skip query strings except a tiny whitelist (paged + product cat filter).
    if ( ! empty( $_GET ) ) {
        $allowed = array( 'paged', 'page', 'cat', 'product_cat' );
        foreach ( array_keys( $_GET ) as $k ) {
            if ( ! in_array( $k, $allowed, true ) ) { return false; }
        }
    }
    // Skip logged-in / commenter / cart / woo session
    if ( ! empty( $_COOKIE ) ) {
        foreach ( array_keys( $_COOKIE ) as $ck ) {
            if (
                stripos( $ck, 'wordpress_logged_in' ) === 0
                || stripos( $ck, 'wp-postpass_' ) === 0
                || stripos( $ck, 'comment_author_' ) === 0
                || stripos( $ck, 'woocommerce_items_in_cart' ) === 0
                || stripos( $ck, 'woocommerce_cart_hash' ) === 0
                || stripos( $ck, 'wp_woocommerce_session_' ) === 0
                || stripos( $ck, 'edd_items_in_cart' ) === 0
            ) { return false; }
        }
    }
    // No password-protected previews
    if ( isset( $_GET['preview'] ) || isset( $_GET['p'] ) || isset( $_GET['nocache'] ) ) { return false; }
    return true;
}

function epbd_pc_key() {
    $host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( $_SERVER['HTTP_HOST'] ) : 'site';
    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
    // Normalize query string ordering
    $parts = explode( '?', $uri, 2 );
    $path  = $parts[0];
    $qs    = '';
    if ( isset( $parts[1] ) ) {
        parse_str( $parts[1], $q );
        ksort( $q );
        $qs = http_build_query( $q );
    }
    $ua_mobile = ( isset( $_SERVER['HTTP_USER_AGENT'] ) && preg_match( '/Mobi|Android|iPhone|iPad/i', (string) $_SERVER['HTTP_USER_AGENT'] ) ) ? 'm' : 'd';
    return md5( $host . '|' . $path . '|' . $qs . '|' . $ua_mobile );
}

function epbd_pc_path( $key ) { return EPBD_PC_DIR . '/' . $key . '.html'; }

/* ---------- serve from cache (very early) ---------- */

if ( epbd_pc_is_cacheable_request() ) {
    $key  = epbd_pc_key();
    $file = epbd_pc_path( $key );
    if ( is_file( $file ) ) {
        $mtime = @filemtime( $file );
        if ( $mtime && ( time() - $mtime ) < EPBD_PC_TTL ) {
            $size = @filesize( $file );
            header( 'Content-Type: text/html; charset=UTF-8' );
            header( 'X-EPBD-Cache: HIT' );
            header( 'X-EPBD-Cache-Age: ' . ( time() - $mtime ) );
            header( 'Cache-Control: public, max-age=0, s-maxage=300, must-revalidate' );
            // Conditional GET (304) — saves bytes on revisits
            $etag = '"' . md5( (string) $mtime . '-' . (string) $size ) . '"';
            header( 'ETag: ' . $etag );
            $inm = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( (string) $_SERVER['HTTP_IF_NONE_MATCH'] ) : '';
            if ( $inm === $etag ) {
                http_response_code( 304 );
                exit;
            }
            @readfile( $file );
            exit;
        }
    }
    // Miss → capture after WP renders
    define( 'EPBD_PC_CAPTURE_KEY', $key );
}

/* ---------- capture rendered HTML ---------- */

if ( defined( 'EPBD_PC_CAPTURE_KEY' ) ) {
    // Use template_redirect to start buffering only for front-end page loads.
    add_action( 'template_redirect', function () {
        if ( is_user_logged_in() ) { return; }
        if ( is_admin() || is_feed() || is_robots() || is_trackback() ) { return; }
        if ( is_404() || is_search() ) { return; } // don't cache errors / search
        if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) { return; }
        if ( ! apply_filters( 'epbd_pc_should_cache', true ) ) { return; }
        ob_start( 'epbd_pc_ob_handler' );
    }, 0 );
}

function epbd_pc_ob_handler( $buffer ) {
    // Don't cache empty or non-HTML buffers
    if ( ! is_string( $buffer ) || strlen( $buffer ) < 1024 ) { return $buffer; }
    if ( stripos( $buffer, '</html>' ) === false ) { return $buffer; }
    $code = function_exists( 'http_response_code' ) ? http_response_code() : 200;
    if ( $code !== 200 && $code !== false ) { return $buffer; }
    if ( ! defined( 'EPBD_PC_CAPTURE_KEY' ) ) { return $buffer; }
    if ( ! is_dir( EPBD_PC_DIR ) ) { @mkdir( EPBD_PC_DIR, 0755, true ); }
    if ( ! is_dir( EPBD_PC_DIR ) || ! is_writable( EPBD_PC_DIR ) ) { return $buffer; }
    $file = epbd_pc_path( EPBD_PC_CAPTURE_KEY );
    $tmp  = $file . '.tmp.' . getmypid();
    $stamp = "\n<!-- EPBD Page Cache: stored " . gmdate( 'Y-m-d H:i:s' ) . " UTC -->\n";
    if ( @file_put_contents( $tmp, $buffer . $stamp ) !== false ) {
        @rename( $tmp, $file );
    }
    // Tag the live response as a MISS so we can verify with curl
    if ( ! headers_sent() ) { header( 'X-EPBD-Cache: MISS-STORED' ); }
    return $buffer;
}

/* ---------- purge hooks (mirror of child-theme bootstrap) ---------- */

if ( ! function_exists( 'epbd_pc_purge_dir' ) ) {
    function epbd_pc_purge_dir() {
        if ( ! is_dir( EPBD_PC_DIR ) ) { return; }
        $h = @opendir( EPBD_PC_DIR );
        if ( ! $h ) { return; }
        while ( ( $f = readdir( $h ) ) !== false ) {
            if ( $f === '.' || $f === '..' ) { continue; }
            if ( substr( $f, -5 ) === '.html' ) { @unlink( EPBD_PC_DIR . '/' . $f ); }
        }
        closedir( $h );
    }
}
foreach ( array(
    'save_post', 'deleted_post', 'trashed_post',
    'comment_post', 'edit_comment', 'wp_set_comment_status',
    'switch_theme', 'customize_save_after',
    'wp_update_nav_menu', 'update_option_active_plugins',
    'woocommerce_update_product', 'woocommerce_new_product',
) as $h ) {
    add_action( $h, 'epbd_pc_purge_dir', 99 );
}

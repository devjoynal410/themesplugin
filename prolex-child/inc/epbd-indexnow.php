<?php
/**
 * EPBD IndexNow — v1.7.19
 *
 * Rank Math SEO already auto-pings IndexNow API when a post is published/updated,
 * but the verification key file (https://themesplugin.net/{KEY}.txt) was being
 * caught by WordPress's catch-all rewrite and served as the homepage HTML —
 * so Bing/Yandex could not verify ownership.
 *
 * This file does three things:
 *   1. Serves the IndexNow key file at /{KEY}.txt as plain text.
 *   2. Adds a Sitemap auto-ping on cron (once a day) to Bing/Yandex/Google via
 *      IndexNow API for the full sitemap — covers homepage, archives, etc.
 *   3. Adds an admin tool: /wp-admin/?epbd_indexnow_ping=1 to manually push
 *      every public URL (front page, /themes/, /plugins/, /shop/, /blog/,
 *      all published products + posts + pages) to IndexNow in one shot.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Read the IndexNow API key from Rank Math settings. */
function epbd_indexnow_get_key() {
    $opt = get_option( 'rank-math-options-instant-indexing', array() );
    if ( is_array( $opt ) && ! empty( $opt['indexnow_api_key'] ) ) {
        return preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $opt['indexnow_api_key'] );
    }
    return '';
}

/**
 * 1. Serve /{KEY}.txt as plain text BEFORE WordPress runs its rewrite engine.
 *    Hooked on 'init' with priority 0 so it fires before redirects/404 handling.
 */
add_action( 'init', function () {
    $req = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    if ( $req === '' ) { return; }
    $path = parse_url( $req, PHP_URL_PATH );
    if ( ! $path ) { return; }
    if ( ! preg_match( '#^/([a-f0-9\-]{16,64})\.txt$#i', $path, $m ) ) { return; }
    $key = epbd_indexnow_get_key();
    if ( $key === '' ) { return; }
    if ( strcasecmp( $m[1], $key ) !== 0 ) { return; }
    nocache_headers();
    header( 'Content-Type: text/plain; charset=UTF-8' );
    header( 'X-Robots-Tag: noindex' );
    echo $key;
    exit;
}, 0 );

/**
 * Low-level submit helper — POSTs a batch of URLs to api.indexnow.org.
 * Returns array( ok => bool, http => int, body => string ).
 */
function epbd_indexnow_submit( $urls ) {
    $key = epbd_indexnow_get_key();
    if ( $key === '' ) {
        return array( 'ok' => false, 'http' => 0, 'body' => 'No IndexNow key set in Rank Math.' );
    }
    $urls = array_values( array_unique( array_filter( array_map( 'esc_url_raw', (array) $urls ) ) ) );
    if ( empty( $urls ) ) {
        return array( 'ok' => false, 'http' => 0, 'body' => 'No URLs to submit.' );
    }
    // IndexNow allows up to 10,000 URLs per request; we'll batch at 1000 to be safe.
    $host         = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
    $key_location = home_url( '/' . $key . '.txt' );
    $results      = array();
    foreach ( array_chunk( $urls, 1000 ) as $chunk ) {
        $resp = wp_remote_post( 'https://api.indexnow.org/IndexNow', array(
            'timeout' => 15,
            'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body'    => wp_json_encode( array(
                'host'        => $host,
                'key'         => $key,
                'keyLocation' => $key_location,
                'urlList'     => $chunk,
            ) ),
        ) );
        if ( is_wp_error( $resp ) ) {
            $results[] = array( 'http' => 0, 'count' => count( $chunk ), 'body' => $resp->get_error_message() );
        } else {
            $results[] = array(
                'http'  => (int) wp_remote_retrieve_response_code( $resp ),
                'count' => count( $chunk ),
                'body'  => wp_remote_retrieve_body( $resp ),
            );
        }
    }
    $ok = true;
    foreach ( $results as $r ) {
        if ( $r['http'] < 200 || $r['http'] >= 300 ) { $ok = false; break; }
    }
    return array( 'ok' => $ok, 'http' => $results[0]['http'] ?? 0, 'results' => $results );
}

/** Collect every public, indexable URL on the site. */
function epbd_indexnow_collect_all_urls() {
    $urls = array();
    // Front page + key landing routes.
    $urls[] = home_url( '/' );
    foreach ( array( 'themes', 'plugins', 'shop', 'blog', 'about', 'contact', 'refund-policy', 'privacy-policy', 'terms-conditions' ) as $slug ) {
        $urls[] = home_url( '/' . $slug . '/' );
    }
    // Every published page, post, product, prolex_product.
    $types = array( 'page', 'post' );
    foreach ( array( 'product', 'prolex_product' ) as $t ) {
        if ( post_type_exists( $t ) ) { $types[] = $t; }
    }
    $q = new WP_Query( array(
        'post_type'      => $types,
        'post_status'    => 'publish',
        'posts_per_page' => 1000,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );
    foreach ( $q->posts as $pid ) {
        $u = get_permalink( $pid );
        if ( $u ) { $urls[] = $u; }
    }
    return array_values( array_unique( $urls ) );
}

/**
 * 2. Daily cron — re-ping the full URL list so search engines stay in sync
 *    even for archive/taxonomy pages Rank Math wouldn't push on post-save.
 */
add_action( 'wp', function () {
    if ( ! wp_next_scheduled( 'epbd_indexnow_daily' ) ) {
        wp_schedule_event( time() + 300, 'daily', 'epbd_indexnow_daily' );
    }
} );
add_action( 'epbd_indexnow_daily', function () {
    $res = epbd_indexnow_submit( epbd_indexnow_collect_all_urls() );
    update_option( 'epbd_indexnow_last_run', array(
        'ts' => time(), 'ok' => ! empty( $res['ok'] ), 'http' => $res['http'] ?? 0,
    ), false );
} );

/**
 * 3. Admin tool — manual full-site push.
 *    /wp-admin/?epbd_indexnow_ping=1
 */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_indexnow_ping'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $urls = epbd_indexnow_collect_all_urls();
    $res  = epbd_indexnow_submit( $urls );
    $key  = epbd_indexnow_get_key();
    nocache_headers();
    header( 'Content-Type: text/html; charset=utf-8' );
    echo '<!doctype html><meta charset=utf-8><title>EPBD IndexNow — Manual Push</title>';
    echo '<style>body{font:14px/1.5 system-ui;max-width:880px;margin:30px auto;padding:0 20px;color:#222}code,pre{background:#f4f4f4;padding:2px 6px;border-radius:3px}pre{padding:12px;overflow:auto}h2{margin-top:24px}</style>';
    echo '<h1>EPBD IndexNow — Manual Push</h1>';
    echo '<p><b>Key:</b> <code>' . esc_html( $key ) . '</code><br>';
    echo '<b>Key file URL:</b> <a href="' . esc_url( home_url( '/' . $key . '.txt' ) ) . '" target="_blank">' . esc_html( home_url( '/' . $key . '.txt' ) ) . '</a> (should return plain-text key)<br>';
    echo '<b>URLs submitted:</b> ' . count( $urls ) . '<br>';
    echo '<b>Overall OK:</b> ' . ( ! empty( $res['ok'] ) ? '<span style="color:#0a0">YES</span>' : '<span style="color:#c00">NO</span>' ) . '</p>';
    echo '<h2>Response from api.indexnow.org</h2><pre>' . esc_html( wp_json_encode( $res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
    echo '<h2>What happens next</h2><ul>';
    echo '<li>HTTP <b>200</b> = URLs accepted &amp; queued for indexing.</li>';
    echo '<li>HTTP <b>202</b> = Accepted; key still being verified by the search engine (normal on first run).</li>';
    echo '<li>HTTP <b>422</b> = Key file not reachable — click the key file URL above; if it returns HTML, the rewrite handler failed.</li>';
    echo '</ul>';
    echo '<h2>Submitted URLs (' . count( $urls ) . ')</h2><pre>' . esc_html( implode( "\n", $urls ) ) . '</pre>';
    exit;
} );
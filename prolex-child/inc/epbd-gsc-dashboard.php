<?php
/**
 * EPBD Google Search Console Dashboard — v1.7.20
 *
 * wp-admin → Settings → EPBD Indexing Status
 *
 * - Reads GSC OAuth access token OR Service Account JSON from
 *   API Connectors (id: 'gsc').
 * - Calls URL Inspection API + Search Analytics API.
 * - Per-URL coverage: Indexed / Discovered-not-indexed / Crawled-not-indexed / Excluded.
 * - Top 20 search queries (last 28 days).
 * - Daily cron refresh + manual "Refresh" button.
 * - "Push to IndexNow" one-click for any problem URL (reuses epbd-indexnow.php).
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Connector helpers ---------- */

function epbd_gsc_get_conf() {
    if ( ! function_exists( 'prolex_api_connectors_get' ) ) { return null; }
    $c = prolex_api_connectors_get( 'gsc' );
    if ( ! $c || empty( $c['enabled'] ) ) { return null; }
    return $c;
}

function epbd_gsc_site_url() {
    $opt = get_option( 'epbd_gsc_settings', array() );
    $url = isset( $opt['site_url'] ) ? trim( (string) $opt['site_url'] ) : '';
    if ( $url === '' ) {
        $url = trailingslashit( home_url( '/' ) );
    }
    return $url;
}

/**
 * Get a valid Bearer token for googleapis.com.
 * Supports two modes:
 *   1. OAuth access token saved directly in connector 'api_key' (refresh manually).
 *   2. Service Account JSON in connector 'extra_json' → JWT exchange (auto-refresh).
 */
function epbd_gsc_access_token() {
    $c = epbd_gsc_get_conf();
    if ( ! $c ) { return new WP_Error( 'no_conf', 'GSC connector not configured.' ); }

    // Mode A: simple bearer token.
    if ( ! empty( $c['api_key'] ) && stripos( (string) $c['api_key'], 'ya29.' ) === 0 ) {
        return (string) $c['api_key'];
    }

    // Mode B: service account JSON.
    $json_raw = '';
    if ( ! empty( $c['extra_json'] ) ) { $json_raw = (string) $c['extra_json']; }
    elseif ( ! empty( $c['service_account_json'] ) ) { $json_raw = (string) $c['service_account_json']; }
    elseif ( ! empty( $c['api_key'] ) && substr( ltrim( $c['api_key'] ), 0, 1 ) === '{' ) {
        $json_raw = (string) $c['api_key'];
    }
    if ( $json_raw === '' ) {
        return new WP_Error( 'no_token', 'Save a Google OAuth access-token (starts with ya29.) OR a Service-Account JSON in API Connectors → gsc.' );
    }
    $sa = json_decode( $json_raw, true );
    if ( ! is_array( $sa ) || empty( $sa['private_key'] ) || empty( $sa['client_email'] ) ) {
        return new WP_Error( 'bad_json', 'Service-Account JSON is invalid.' );
    }

    // Cache token for 50 min.
    $cache_key = 'epbd_gsc_tok_' . md5( $sa['client_email'] );
    $cached    = get_transient( $cache_key );
    if ( $cached ) { return $cached; }

    $now    = time();
    $header = array( 'alg' => 'RS256', 'typ' => 'JWT' );
    $claim  = array(
        'iss'   => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    );
    $b64 = function ( $d ) { return rtrim( strtr( base64_encode( $d ), '+/', '-_' ), '=' ); };
    $head_b64 = $b64( wp_json_encode( $header ) );
    $clm_b64  = $b64( wp_json_encode( $claim ) );
    $sig_in   = $head_b64 . '.' . $clm_b64;
    $sig      = '';
    if ( ! openssl_sign( $sig_in, $sig, $sa['private_key'], 'sha256WithRSAEncryption' ) ) {
        return new WP_Error( 'jwt_sign', 'openssl_sign failed.' );
    }
    $jwt = $sig_in . '.' . $b64( $sig );

    $r = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
        'timeout' => 20,
        'body'    => array(
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $body = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( empty( $body['access_token'] ) ) {
        return new WP_Error( 'token_fail', 'No access_token in response: ' . wp_remote_retrieve_body( $r ) );
    }
    set_transient( $cache_key, $body['access_token'], 50 * MINUTE_IN_SECONDS );
    return $body['access_token'];
}

/* ---------- API calls ---------- */

function epbd_gsc_inspect_url( $url ) {
    $tok = epbd_gsc_access_token();
    if ( is_wp_error( $tok ) ) { return $tok; }
    $site = epbd_gsc_site_url();
    $r = wp_remote_post( 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', array(
        'timeout' => 30,
        'headers' => array(
            'Authorization' => 'Bearer ' . $tok,
            'Content-Type'  => 'application/json',
        ),
        'body'    => wp_json_encode( array(
            'inspectionUrl' => $url,
            'siteUrl'       => $site,
        ) ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $code = wp_remote_retrieve_response_code( $r );
    $body = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( $code !== 200 || ! is_array( $body ) ) {
        return new WP_Error( 'gsc_inspect', 'HTTP ' . $code . ': ' . wp_remote_retrieve_body( $r ) );
    }
    return $body;
}

function epbd_gsc_search_analytics( $days = 28, $limit = 20 ) {
    $tok = epbd_gsc_access_token();
    if ( is_wp_error( $tok ) ) { return $tok; }
    $site = epbd_gsc_site_url();
    $end   = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
    $start = gmdate( 'Y-m-d', strtotime( '-' . (int) $days . ' days' ) );
    $endpoint = 'https://searchconsole.googleapis.com/webmasters/v3/sites/' . rawurlencode( $site ) . '/searchAnalytics/query';
    $r = wp_remote_post( $endpoint, array(
        'timeout' => 30,
        'headers' => array(
            'Authorization' => 'Bearer ' . $tok,
            'Content-Type'  => 'application/json',
        ),
        'body'    => wp_json_encode( array(
            'startDate'  => $start,
            'endDate'    => $end,
            'dimensions' => array( 'query' ),
            'rowLimit'   => (int) $limit,
        ) ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $body = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( ! is_array( $body ) ) {
        return new WP_Error( 'gsc_sa', wp_remote_retrieve_body( $r ) );
    }
    return isset( $body['rows'] ) ? $body['rows'] : array();
}

/* ---------- Coverage refresh (cron + manual) ---------- */

function epbd_gsc_collect_urls( $max = 50 ) {
    $urls = array(
        home_url( '/' ),
        home_url( '/themes/' ),
        home_url( '/plugins/' ),
        home_url( '/shop/' ),
        home_url( '/blog/' ),
    );
    $args = array(
        'post_type'      => array( 'post', 'page', 'prolex_product' ),
        'post_status'    => 'publish',
        'posts_per_page' => $max,
        'fields'         => 'ids',
        'orderby'        => 'modified',
        'order'          => 'DESC',
    );
    foreach ( get_posts( $args ) as $pid ) {
        $urls[] = get_permalink( $pid );
    }
    return array_values( array_unique( array_filter( $urls ) ) );
}

function epbd_gsc_refresh_coverage() {
    $urls   = epbd_gsc_collect_urls( 40 );
    $rows   = array();
    $tally  = array( 'PASS' => 0, 'PARTIAL' => 0, 'FAIL' => 0, 'NEUTRAL' => 0, 'ERROR' => 0 );
    foreach ( $urls as $url ) {
        $res = epbd_gsc_inspect_url( $url );
        if ( is_wp_error( $res ) ) {
            $rows[] = array( 'url' => $url, 'verdict' => 'ERROR', 'coverage' => $res->get_error_message(), 'crawled' => '', 'lastCrawl' => '' );
            $tally['ERROR']++;
            continue;
        }
        $ir = isset( $res['inspectionResult'] ) ? $res['inspectionResult'] : array();
        $ix = isset( $ir['indexStatusResult'] ) ? $ir['indexStatusResult'] : array();
        $verdict   = $ix['verdict']         ?? 'NEUTRAL';
        $coverage  = $ix['coverageState']   ?? '';
        $crawled   = $ix['crawledAs']       ?? '';
        $lastCrawl = $ix['lastCrawlTime']   ?? '';
        $rows[] = compact( 'url', 'verdict', 'coverage', 'crawled', 'lastCrawl' );
        if ( isset( $tally[ $verdict ] ) ) { $tally[ $verdict ]++; }
        usleep( 250000 );
    }
    update_option( 'epbd_gsc_coverage', array(
        'ts'    => time(),
        'rows'  => $rows,
        'tally' => $tally,
    ), false );
    return $rows;
}

add_action( 'epbd_gsc_daily_refresh', 'epbd_gsc_refresh_coverage' );
add_action( 'init', function () {
    if ( ! wp_next_scheduled( 'epbd_gsc_daily_refresh' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'epbd_gsc_daily_refresh' );
    }
} );

/* ---------- Admin menu + page ---------- */

add_action( 'admin_menu', function () {
    add_options_page(
        'EPBD Indexing Status',
        'EPBD Indexing Status',
        'manage_options',
        'epbd-indexing-status',
        'epbd_gsc_render_page'
    );
} );

add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) { return; }

    if ( isset( $_GET['epbd_gsc_refresh'] ) && check_admin_referer( 'epbd_gsc_refresh' ) ) {
        epbd_gsc_refresh_coverage();
        wp_safe_redirect( admin_url( 'options-general.php?page=epbd-indexing-status&epbd_msg=refreshed' ) );
        exit;
    }
    if ( isset( $_GET['epbd_gsc_indexnow'] ) && check_admin_referer( 'epbd_gsc_indexnow' ) ) {
        $u = esc_url_raw( wp_unslash( $_GET['epbd_gsc_indexnow'] ) );
        if ( $u && function_exists( 'epbd_indexnow_push' ) ) {
            epbd_indexnow_push( array( $u ) );
        } elseif ( $u && function_exists( 'epbd_indexnow_submit' ) ) {
            epbd_indexnow_submit( array( $u ) );
        }
        wp_safe_redirect( admin_url( 'options-general.php?page=epbd-indexing-status&epbd_msg=pinged' ) );
        exit;
    }
    if ( isset( $_POST['epbd_gsc_save_settings'] ) && check_admin_referer( 'epbd_gsc_settings' ) ) {
        update_option( 'epbd_gsc_settings', array(
            'site_url' => esc_url_raw( wp_unslash( $_POST['site_url'] ?? '' ) ),
        ), false );
        wp_safe_redirect( admin_url( 'options-general.php?page=epbd-indexing-status&epbd_msg=saved' ) );
        exit;
    }
} );

function epbd_gsc_verdict_badge( $v ) {
    $map = array(
        'PASS'    => array( '#0a7c2f', 'Indexed ✓' ),
        'PARTIAL' => array( '#b26a00', 'Partial ⚠' ),
        'FAIL'    => array( '#b32d2e', 'Not indexed ✗' ),
        'NEUTRAL' => array( '#555',    'Unknown' ),
        'ERROR'   => array( '#b32d2e', 'API error' ),
    );
    $m = $map[ $v ] ?? $map['NEUTRAL'];
    return '<span style="display:inline-block;padding:2px 10px;border-radius:10px;background:' . esc_attr( $m[0] ) . ';color:#fff;font-size:12px;font-weight:600">' . esc_html( $m[1] ) . '</span>';
}

function epbd_gsc_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $conf  = epbd_gsc_get_conf();
    $msg   = isset( $_GET['epbd_msg'] ) ? sanitize_key( $_GET['epbd_msg'] ) : '';
    $cov   = get_option( 'epbd_gsc_coverage', array() );
    $rows  = isset( $cov['rows'] )  ? $cov['rows']  : array();
    $tally = isset( $cov['tally'] ) ? $cov['tally'] : array();
    $ts    = isset( $cov['ts'] )    ? (int) $cov['ts'] : 0;
    $set   = get_option( 'epbd_gsc_settings', array() );
    $site  = epbd_gsc_site_url();

    echo '<div class="wrap"><h1>EPBD Indexing Status (Google Search Console)</h1>';

    if ( $msg === 'refreshed' ) { echo '<div class="notice notice-success"><p>Coverage refreshed from Google Search Console.</p></div>'; }
    if ( $msg === 'pinged' )    { echo '<div class="notice notice-success"><p>URL submitted to IndexNow.</p></div>'; }
    if ( $msg === 'saved' )     { echo '<div class="notice notice-success"><p>Settings saved.</p></div>'; }

    if ( ! $conf ) {
        echo '<div class="notice notice-warning"><p><strong>GSC connector not configured.</strong> Go to <a href="' . esc_url( admin_url( 'options-general.php?page=epbd-api-connectors' ) ) . '">API Connectors</a> and add a connector with <code>id = gsc</code>. Paste either:<br>• OAuth access token (starts with <code>ya29.</code>), OR<br>• Service-Account JSON (full JSON contents).</p></div>';
    }

    // Settings card.
    echo '<form method="post" style="background:#fff;border:1px solid #ccd0d4;padding:14px 16px;border-radius:6px;margin:16px 0;max-width:780px">';
    wp_nonce_field( 'epbd_gsc_settings' );
    echo '<h2 style="margin-top:0">Settings</h2>';
    echo '<p><label><strong>GSC Property URL</strong><br><input type="url" name="site_url" value="' . esc_attr( $site ) . '" class="regular-text" style="width:100%;max-width:540px" placeholder="https://themesplugin.net/"></label><br><span class="description">URL-prefix property (with trailing slash) or <code>sc-domain:themesplugin.net</code></span></p>';
    echo '<p><button class="button button-primary" name="epbd_gsc_save_settings" value="1">Save Settings</button> ';
    echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'options-general.php?page=epbd-indexing-status&epbd_gsc_refresh=1' ), 'epbd_gsc_refresh' ) ) . '" class="button button-secondary">Refresh from GSC now</a></p>';
    echo '</form>';

    // Tally cards.
    if ( $tally ) {
        echo '<div style="display:flex;gap:10px;flex-wrap:wrap;margin:16px 0">';
        $defs = array(
            'PASS'    => array( 'Indexed',        '#0a7c2f' ),
            'PARTIAL' => array( 'Partial',        '#b26a00' ),
            'FAIL'    => array( 'Not indexed',    '#b32d2e' ),
            'NEUTRAL' => array( 'Unknown',        '#555' ),
            'ERROR'   => array( 'API errors',     '#b32d2e' ),
        );
        foreach ( $defs as $k => $d ) {
            $n = (int) ( $tally[ $k ] ?? 0 );
            echo '<div style="flex:1;min-width:130px;background:#fff;border-left:4px solid ' . esc_attr( $d[1] ) . ';padding:10px 14px;border-radius:4px;box-shadow:0 1px 2px rgba(0,0,0,.04)"><div style="font-size:11px;text-transform:uppercase;color:#555">' . esc_html( $d[0] ) . '</div><div style="font-size:22px;font-weight:700;color:' . esc_attr( $d[1] ) . '">' . $n . '</div></div>';
        }
        echo '</div>';
    }

    if ( $ts ) {
        echo '<p class="description">Last refresh: ' . esc_html( human_time_diff( $ts, time() ) ) . ' ago (' . esc_html( wp_date( 'Y-m-d H:i', $ts ) ) . ')</p>';
    }

    // Coverage table.
    if ( $rows ) {
        echo '<h2>Per-URL Coverage</h2>';
        echo '<table class="widefat striped"><thead><tr><th>URL</th><th>Verdict</th><th>Coverage state</th><th>Last crawl</th><th>Actions</th></tr></thead><tbody>';
        foreach ( $rows as $r ) {
            $is_problem = in_array( $r['verdict'], array( 'FAIL', 'PARTIAL' ), true )
                       || stripos( (string) ( $r['coverage'] ?? '' ), 'not indexed' ) !== false;
            $row_bg = $is_problem ? 'background:#fff7d6' : '';
            echo '<tr style="' . esc_attr( $row_bg ) . '">';
            echo '<td><a href="' . esc_url( $r['url'] ) . '" target="_blank" rel="noopener" style="font-family:monospace;font-size:12px">' . esc_html( $r['url'] ) . '</a></td>';
            echo '<td>' . epbd_gsc_verdict_badge( $r['verdict'] ) . '</td>';
            echo '<td>' . esc_html( $r['coverage'] ) . '</td>';
            echo '<td>' . esc_html( $r['lastCrawl'] ? wp_date( 'Y-m-d', strtotime( $r['lastCrawl'] ) ) : '—' ) . '</td>';
            echo '<td>';
            $ping = wp_nonce_url( admin_url( 'options-general.php?page=epbd-indexing-status&epbd_gsc_indexnow=' . rawurlencode( $r['url'] ) ), 'epbd_gsc_indexnow' );
            echo '<a href="' . esc_url( $ping ) . '" class="button button-small">Push to IndexNow</a>';
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    } else {
        echo '<p>No data yet. Click <strong>Refresh from GSC now</strong> above to fetch.</p>';
    }

    // Top queries.
    if ( $conf ) {
        $q = epbd_gsc_search_analytics( 28, 20 );
        echo '<h2 style="margin-top:30px">Top Search Queries (last 28 days)</h2>';
        if ( is_wp_error( $q ) ) {
            echo '<div class="notice notice-error"><p>' . esc_html( $q->get_error_message() ) . '</p></div>';
        } elseif ( empty( $q ) ) {
            echo '<p>No data returned.</p>';
        } else {
            echo '<table class="widefat striped"><thead><tr><th>Query</th><th>Clicks</th><th>Impressions</th><th>CTR</th><th>Avg position</th></tr></thead><tbody>';
            foreach ( $q as $row ) {
                $kw = isset( $row['keys'][0] ) ? $row['keys'][0] : '';
                echo '<tr>';
                echo '<td>' . esc_html( $kw ) . '</td>';
                echo '<td>' . (int) ( $row['clicks'] ?? 0 ) . '</td>';
                echo '<td>' . (int) ( $row['impressions'] ?? 0 ) . '</td>';
                echo '<td>' . esc_html( number_format( ( (float) ( $row['ctr'] ?? 0 ) ) * 100, 1 ) ) . '%</td>';
                echo '<td>' . esc_html( number_format( (float) ( $row['position'] ?? 0 ), 1 ) ) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
    }

    echo '</div>';
}
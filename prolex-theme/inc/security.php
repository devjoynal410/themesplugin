<?php
/**
 * Prolex — Security Hardening
 *
 * Lightweight, no-plugin security defaults. Pairs well with Wordfence
 * or a server-level firewall (Cloudflare, ModSecurity).
 *
 * @package Prolex
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------------
 * 1) Hide WordPress version & remove fingerprinting
 * ------------------------------------------------------------------------- */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'style_loader_src', 'prolex_strip_version_query' );
add_filter( 'script_loader_src', 'prolex_strip_version_query' );
function prolex_strip_version_query( $src ) {
    if ( strpos( $src, 'ver=' . get_bloginfo( 'version' ) ) !== false ) {
        $src = remove_query_arg( 'ver', $src );
    }
    return $src;
}

/* ---------------------------------------------------------------------------
 * 2) Disable XML-RPC (common brute-force / DDoS target)
 * ------------------------------------------------------------------------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'wp_headers', function( $headers ) {
    unset( $headers['X-Pingback'] );
    return $headers;
} );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

/* ---------------------------------------------------------------------------
 * 3) Block author enumeration (?author=1)
 * ------------------------------------------------------------------------- */
add_action( 'template_redirect', function() {
    if ( ! is_admin() && isset( $_GET['author'] ) ) {
        wp_safe_redirect( home_url( '/' ), 301 );
        exit;
    }
} );

/* ---------------------------------------------------------------------------
 * 4) Disable file editing from wp-admin
 * ------------------------------------------------------------------------- */
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
    define( 'DISALLOW_FILE_EDIT', true );
}

/* ---------------------------------------------------------------------------
 * 5) Generic login error (don't leak whether username exists)
 * ------------------------------------------------------------------------- */
add_filter( 'login_errors', function() {
    return __( 'Invalid login credentials.', 'prolex' );
} );

/* ---------------------------------------------------------------------------
 * 6) Lightweight brute-force throttle for wp-login.php
 *    (5 failed attempts per IP / 15 min → 15 min lockout)
 * ------------------------------------------------------------------------- */
function prolex_client_ip() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
        $ip = trim( explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] )[0] );
    }
    return preg_replace( '/[^0-9a-fA-F:\.]/', '', $ip );
}

add_action( 'wp_login_failed', function( $username ) {
    $key  = 'prolex_lf_' . md5( prolex_client_ip() );
    $data = get_transient( $key );
    $count = $data ? (int) $data + 1 : 1;
    set_transient( $key, $count, 15 * MINUTE_IN_SECONDS );

    if ( $count >= 5 ) {
        set_transient( 'prolex_lock_' . md5( prolex_client_ip() ), time(), 15 * MINUTE_IN_SECONDS );
    }
} );

add_filter( 'authenticate', function( $user, $username, $password ) {
    if ( empty( $username ) ) return $user;
    if ( get_transient( 'prolex_lock_' . md5( prolex_client_ip() ) ) ) {
        return new WP_Error( 'prolex_locked', __( 'Too many failed attempts. Please try again later.', 'prolex' ) );
    }
    return $user;
}, 30, 3 );

add_action( 'wp_login', function() {
    delete_transient( 'prolex_lf_'   . md5( prolex_client_ip() ) );
    delete_transient( 'prolex_lock_' . md5( prolex_client_ip() ) );
} );

/* ---------------------------------------------------------------------------
 * 7) Security HTTP headers
 *    Frontend-only. We:
 *      - de-duplicate X-Frame-Options & X-Content-Type-Options (some hosts /
 *        Cloudflare / plugins emit a second copy → security scanners flag it)
 *      - send a nonce-based Content-Security-Policy WITHOUT 'unsafe-inline'
 *        / 'unsafe-eval' in script-src (see prolex_csp_* below).
 *    Admin is skipped — page builders / Gutenberg need a permissive CSP.
 * ------------------------------------------------------------------------- */
add_action( 'send_headers', function() {
    if ( is_admin() ) return;
    // X-Frame-Options & X-Content-Type-Options are owned by the edge
    // (Cloudflare Managed Transforms / host). Emitting them here too creates
    // duplicate headers that security scanners flag. We strip any copy WP
    // core / plugins added and let the edge be the single source of truth.
    @header_remove( 'X-Content-Type-Options' );
    @header_remove( 'X-Frame-Options' );
    // Referrer-Policy is also owned by the edge (Cloudflare emits
    // `same-origin` by default). Strip the WP/plugin copy and let edge
    // be the single source of truth — keeps the response duplicate-free.
    @header_remove( 'Referrer-Policy' );
    header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );

    // Content-Security-Policy — nonce-based, no 'unsafe-inline' / 'unsafe-eval'.
    if ( apply_filters( 'prolex_csp_enabled', true ) ) {
        @header_remove( 'Content-Security-Policy' );
        header( 'Content-Security-Policy: ' . prolex_build_csp(), true );
    }

    if ( prolex_is_https() ) {
        /**
         * Filter: prolex_hsts_header
         * Default: 2 years, includeSubDomains, preload (HSTS preload-list eligible).
         * Drop `preload` if you don't want submission to chromium HSTS preload list.
         */
        $hsts = apply_filters( 'prolex_hsts_header',
            'max-age=63072000; includeSubDomains; preload' );
        header( 'Strict-Transport-Security: ' . $hsts );
    }
}, PHP_INT_MAX );

// Defense in depth — also run at template_redirect (fires after send_headers but
// still before any body output). Catches headers set by other plugins on later
// send_headers priorities or via wp_headers filter we don't see.
add_action( 'template_redirect', function() {
    if ( is_admin() || headers_sent() ) return;
    // Edge owns X-Frame-Options / X-Content-Type-Options — only strip,
    // never re-emit, so the response carries a single copy from the edge.
    @header_remove( 'X-Content-Type-Options' );
    @header_remove( 'X-Frame-Options' );
    if ( apply_filters( 'prolex_csp_enabled', true ) ) {
        @header_remove( 'Content-Security-Policy' );
        header( 'Content-Security-Policy: ' . prolex_build_csp(), true );
    }
}, PHP_INT_MAX );

// Final dedupe — header_register_callback fires immediately before PHP flushes
// the response headers, AFTER every plugin (Wordfence, Themes Plugin Security Hardening,
// page builders, etc.) has had its last chance to append duplicates via
// ob_start callbacks. We re-read headers_list(), and for the headers we own,
// we strip and re-emit a single canonical copy. Frontend only.
add_action( 'send_headers', function() {
    if ( is_admin() ) return;
    if ( ! function_exists( 'header_register_callback' ) ) return;
    @header_register_callback( 'prolex_dedupe_security_headers' );
}, PHP_INT_MAX );

function prolex_dedupe_security_headers() {
    // Headers we want to appear exactly once. Last value wins.
    // Filter prolex_owned_security_headers lets users drop a header here
    // (set value to null) if an upstream layer like Cloudflare Managed
    // Transforms is already emitting it and we want a single source of truth.
    $owned = apply_filters( 'prolex_owned_security_headers', array(
        // X-Frame-Options / X-Content-Type-Options intentionally omitted —
        // edge layer (Cloudflare / host) is the single source of truth.
        'Content-Security-Policy' => ( apply_filters( 'prolex_csp_enabled', true ) && function_exists( 'prolex_build_csp' ) )
            ? prolex_build_csp()
            : null,
    ) );
    foreach ( $owned as $name => $value ) {
        @header_remove( $name );
        if ( $value !== null && $value !== '' ) {
            header( $name . ': ' . $value, true );
        }
    }
}

/* ---------------------------------------------------------------------------
 * 7a) CSP nonce — per-request random token, attached to every <script> tag
 *     (both enqueued and inline) so we can drop 'unsafe-inline'/'unsafe-eval'.
 * ------------------------------------------------------------------------- */
function prolex_csp_nonce() {
    static $nonce = null;
    if ( $nonce === null ) {
        $nonce = base64_encode( random_bytes( 16 ) );
    }
    return $nonce;
}

function prolex_build_csp() {
    $nonce = prolex_csp_nonce();
    // 'strict-dynamic' lets scripts loaded by a nonced script load their own
    // dependencies without each needing a nonce — required for analytics, WA
    // widget, etc. https: keeps a sane fallback for older browsers.
    $directives = array(
        "default-src 'self'",
        "base-uri 'self'",
        "object-src 'none'",
        "frame-ancestors 'self'",
        "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic' https: http:",
        // Styles: WP & many plugins emit inline <style> without a nonce hook,
        // so 'unsafe-inline' on style-src is pragmatic and low-risk (no XSS exec).
        "style-src 'self' 'unsafe-inline' https: data:",
        "img-src 'self' data: blob: https:",
        "font-src 'self' data: https:",
        "connect-src 'self' https: wss:",
        "media-src 'self' https: data: blob:",
        "frame-src 'self' https:",
        "form-action 'self' https:",
    );
    return apply_filters( 'prolex_csp_directives_string',
        implode( '; ', $directives ), $nonce, $directives );
}

// Attach the nonce to every enqueued <script> tag.
add_filter( 'script_loader_tag', function( $tag, $handle, $src ) {
    if ( is_admin() ) return $tag;
    $nonce = prolex_csp_nonce();
    // Avoid double-injection if some other code already added a nonce.
    if ( stripos( $tag, ' nonce=' ) !== false ) return $tag;
    return preg_replace( '/<script(\s|>)/', '<script nonce="' . esc_attr( $nonce ) . '"$1', $tag, 1 );
}, 10, 3 );

// Attach the nonce to inline scripts registered via wp_add_inline_script
// (WordPress 5.7+ exposes wp_inline_script_attributes for this).
add_filter( 'wp_inline_script_attributes', function( $attrs ) {
    if ( is_admin() ) return $attrs;
    if ( ! isset( $attrs['nonce'] ) ) {
        $attrs['nonce'] = prolex_csp_nonce();
    }
    return $attrs;
} );

// Expose the nonce to template code that needs to print its own inline script.
function prolex_script_nonce_attr() {
    return ' nonce="' . esc_attr( prolex_csp_nonce() ) . '"';
}

/* ---------------------------------------------------------------------------
 * 7a-bis) v3.10.56 — CSP nonce output-buffer fallback.
 *
 * The `script_loader_tag` filter occasionally misses the external
 * <script src> tag for jquery-core (only the "-after" inline gets nonce),
 * which causes the strict-dynamic CSP to block jQuery and break every
 * WooCommerce AJAX flow (add-to-cart, fragments, variation swatches,
 * checkout). To guarantee correctness regardless of which scripts reach
 * the response, we start an output buffer at template_redirect and
 * inject `nonce="..."` into every <script> tag that lacks one. JSON-LD
 * blocks are skipped (they don't execute, so CSP allows them anyway).
 * ------------------------------------------------------------------------- */
add_action( 'template_redirect', function() {
    if ( is_admin() || is_feed() || is_embed() ) return;
    if ( ! apply_filters( 'prolex_csp_enabled', true ) ) return;
    // Use a very early priority so our buffer wraps the entire response,
    // even if other plugins also start their own buffers later.
    ob_start( 'prolex_csp_nonce_inject_all' );
}, 0 );

function prolex_csp_nonce_inject_all( $html ) {
    if ( ! is_string( $html ) || $html === '' ) return $html;
    if ( ! function_exists( 'prolex_csp_nonce' ) ) return $html;
    // Cheap fast-path: skip non-HTML responses (JSON, XML, binaries).
    if ( stripos( $html, '<script' ) === false ) return $html;
    $nonce = prolex_csp_nonce();
    return preg_replace_callback(
        '#<script\b([^>]*)>#i',
        function( $m ) use ( $nonce ) {
            $attrs = $m[1];
            // Already nonced — leave it alone.
            if ( stripos( $attrs, ' nonce=' ) !== false ) return $m[0];
            // JSON-LD / other data blocks don't execute; CSP allows them.
            if ( preg_match( '#type\s*=\s*["\'](application/(ld\+json|json)|text/template)["\']#i', $attrs ) ) {
                return $m[0];
            }
            return '<script nonce="' . esc_attr( $nonce ) . '"' . $attrs . '>';
        },
        $html
    );
}

/* ---------------------------------------------------------------------------
 * 7b) HTTPS-only enforcement (defense in depth)
 *     Cloudflare edge already 301s HTTP→HTTPS, but a direct origin hit or a
 *     proxy mis-config could leak. Force the redirect at the app layer too,
 *     and tell WP we're behind an HTTPS proxy so is_ssl()/home_url() honor it.
 * ------------------------------------------------------------------------- */
function prolex_is_https() {
    if ( is_ssl() ) return true;
    // Cloudflare / common reverse-proxy headers
    $xfp = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ) : '';
    if ( $xfp === 'https' ) return true;
    $cfv = isset( $_SERVER['HTTP_CF_VISITOR'] ) ? (string) $_SERVER['HTTP_CF_VISITOR'] : '';
    if ( $cfv && stripos( $cfv, '"scheme":"https"' ) !== false ) return true;
    return false;
}

// Make WP treat the request as HTTPS when behind a proxy that already terminated TLS.
if ( ! defined( 'FORCE_SSL_ADMIN' ) ) define( 'FORCE_SSL_ADMIN', true );
if ( ! is_ssl() && prolex_is_https() ) {
    $_SERVER['HTTPS'] = 'on';
}

add_action( 'init', function () {
    if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) return;
    if ( prolex_is_https() ) return;
    $host = isset( $_SERVER['HTTP_HOST'] ) ? (string) $_SERVER['HTTP_HOST'] : '';
    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
    if ( $host === '' ) return;
    $target = 'https://' . $host . $uri;
    // 301 permanent — legacy HTTP URLs cleanly map to HTTPS canonical.
    @header( 'Strict-Transport-Security: max-age=63072000; includeSubDomains; preload' );
    wp_redirect( $target, 301 );
    exit;
}, 0 );

/* ---------------------------------------------------------------------------
 * 8) Comment form — basic honeypot (anti-spam without external plugin)
 * ------------------------------------------------------------------------- */
add_action( 'comment_form_after_fields', function() {
    echo '<p style="display:none !important" aria-hidden="true"><label>Leave blank<input type="text" name="prolex_hp" value="" autocomplete="off" tabindex="-1"></label></p>';
} );
add_action( 'comment_form_logged_in_after', function() {
    echo '<p style="display:none !important" aria-hidden="true"><label>Leave blank<input type="text" name="prolex_hp" value="" autocomplete="off" tabindex="-1"></label></p>';
} );
add_filter( 'preprocess_comment', function( $commentdata ) {
    if ( ! empty( $_POST['prolex_hp'] ) ) {
        wp_die( esc_html__( 'Spam detected.', 'prolex' ), 'Spam', array( 'response' => 403 ) );
    }
    return $commentdata;
} );

/* ---------------------------------------------------------------------------
 * 9) Sanitize SVG uploads — block (SVG can contain XSS). Re-enable only with
 *     a sanitizer plugin if you really need SVG.
 * ------------------------------------------------------------------------- */
add_filter( 'upload_mimes', function( $mimes ) {
    unset( $mimes['svg'], $mimes['svgz'] );
    return $mimes;
} );

/* ---------------------------------------------------------------------------
 * 10) REST API — require auth for /wp/v2/users endpoint (blocks enumeration)
 * ------------------------------------------------------------------------- */
add_filter( 'rest_endpoints', function( $endpoints ) {
    if ( ! is_user_logged_in() ) {
        if ( isset( $endpoints['/wp/v2/users'] ) )                  unset( $endpoints['/wp/v2/users'] );
        if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) )    unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
    }
    return $endpoints;
} );

/* ===========================================================================
 * v1.3.0 — Extended hardening
 * ========================================================================= */

/* 11) Block "admin" / "administrator" as username on registration */
add_filter( 'registration_errors', function( $errors, $sanitized_user_login, $user_email ) {
    $blocked = array( 'admin', 'administrator', 'root', 'test', 'user', 'wordpress' );
    if ( in_array( strtolower( $sanitized_user_login ), $blocked, true ) ) {
        $errors->add( 'username_blocked', __( 'This username is not allowed. Please choose another.', 'prolex' ) );
    }
    return $errors;
}, 10, 3 );

/* 12) Enforce strong password (min 10 chars, mix of letter+digit) */
add_action( 'user_profile_update_errors', 'prolex_password_strength_check', 0, 3 );
add_action( 'validate_password_reset',    'prolex_password_strength_check', 10, 2 );
add_action( 'resetpass_form',             'prolex_password_strength_hint' );
function prolex_password_strength_check( $errors, $update = null, $user = null ) {
    $pass = isset( $_POST['pass1'] ) ? (string) $_POST['pass1'] : '';
    if ( $pass === '' ) return;
    $ok = ( strlen( $pass ) >= 10 ) && preg_match( '/[A-Za-z]/', $pass ) && preg_match( '/\d/', $pass );
    if ( ! $ok ) {
        $errors->add( 'pass_weak', __( '<strong>ERROR</strong>: Password must be at least 10 characters and contain letters and numbers.', 'prolex' ) );
    }
}
function prolex_password_strength_hint() {
    echo '<p class="description">' . esc_html__( 'Minimum 10 characters, must include letters and numbers.', 'prolex' ) . '</p>';
}

/* 13) Disable Application Passwords (extra brute-force surface) */
add_filter( 'wp_is_application_passwords_available', '__return_false' );

/* 14) Email admin on every successful login (lightweight intrusion alert) */
add_action( 'wp_login', function( $user_login, $user ) {
    if ( ! user_can( $user, 'edit_others_posts' ) ) return; // only admins/editors
    $to      = get_option( 'admin_email' );
    $site    = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
    $ip      = function_exists( 'prolex_client_ip' ) ? prolex_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? '' );
    $agent   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( $_SERVER['HTTP_USER_AGENT'], 0, 200 ) : '';
    $subject = sprintf( '[%s] Admin login: %s', $site, $user_login );
    $body    = "User: {$user_login}\nIP: {$ip}\nUser-Agent: {$agent}\nTime: " . current_time( 'mysql' );
    wp_mail( $to, $subject, $body );
}, 10, 2 );

/* 15) Block known bad user-agents / empty UA scanners (front-end only) */
add_action( 'init', function() {
    if ( is_admin() ) return;
    $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $bad = array( 'sqlmap', 'nikto', 'fimap', 'nessus', 'whatweb', 'Openvas', 'jaascois', 'masscan', 'zgrab' );
    foreach ( $bad as $b ) {
        if ( stripos( $ua, $b ) !== false ) {
            status_header( 403 ); exit;
        }
    }
}, 1 );

/* 16) Force HTTPS for cookies when site is on SSL */
if ( is_ssl() ) {
    @ini_set( 'session.cookie_secure', '1' );
    @ini_set( 'session.cookie_httponly', '1' );
}

/* 17) Disable REST API for unauthenticated users on sensitive namespaces */
add_filter( 'rest_authentication_errors', function( $result ) {
    if ( ! empty( $result ) ) return $result;
    if ( is_user_logged_in() ) return $result;
    $route = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
    // Block /wp-json/wp/v2/users entirely for anonymous
    if ( preg_match( '#/wp-json/wp/v2/users#', $route ) ) {
        return new WP_Error( 'rest_forbidden', __( 'Authentication required.', 'prolex' ), array( 'status' => 401 ) );
    }
    return $result;
} );

/* 18) Remove WP version from RSS feeds */
add_filter( 'get_the_generator_html',  '__return_empty_string' );
add_filter( 'get_the_generator_xhtml', '__return_empty_string' );
add_filter( 'get_the_generator_atom',  '__return_empty_string' );
add_filter( 'get_the_generator_rss2',  '__return_empty_string' );
add_filter( 'get_the_generator_rdf',   '__return_empty_string' );
add_filter( 'get_the_generator_comment', '__return_empty_string' );
add_filter( 'get_the_generator_export',  '__return_empty_string' );

/* 19) Limit login cookie lifetime if "Remember Me" NOT checked (2 hours) */
add_filter( 'auth_cookie_expiration', function( $length, $user_id, $remember ) {
    return $remember ? $length : 2 * HOUR_IN_SECONDS;
}, 10, 3 );

/* 20) Set secure cookie flags on auth cookies */
add_filter( 'secure_auth_cookie',        function( $v ) { return is_ssl(); } );
add_filter( 'secure_logged_in_cookie',   function( $v ) { return is_ssl(); } );

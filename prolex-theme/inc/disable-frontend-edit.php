<?php
/**
 * Hard server-side block for legacy front-end Live Edit / Quick Edit endpoints.
 *
 * The PHP files that registered these have been removed (v3.9.49–3.9.50),
 * but this guard ensures that even if a stale plugin, cached opcode, or a
 * future add-on tries to re-register them, every request is rejected with
 * HTTP 403 BEFORE the route handler runs.
 *
 * Blocked surfaces:
 *   1. REST routes  /prolex/v1/product/{id}      (legacy Quick Edit save)
 *      Anything under /prolex/v1/live-edit/*     (legacy Live Edit)
 *      Anything under /prolex/v1/quick-edit/*    (defensive)
 *   2. admin-ajax actions  prolex_qe_save, prolex_live_edit_*  (defensive)
 *   3. Late unregistration of the same REST routes on rest_api_init priority 9999.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Single source of truth for the blocked-endpoint response shape.
 * Every blocked surface (REST pre-dispatch, late-registered REST handler,
 * admin-ajax) returns the exact same code / message / data payload so
 * callers can rely on `data.code === 'prolex_frontend_edit_disabled'`.
 */
if ( ! defined( 'PROLEX_FE_EDIT_ERROR_CODE' ) ) {
    define( 'PROLEX_FE_EDIT_ERROR_CODE', 'prolex_frontend_edit_disabled' );
}

function prolex_frontend_edit_error_message() {
    return __( 'Front-end editing is disabled. Please use WP Admin (Posts, Products, Themes Plugin Settings) instead.', 'prolex' );
}

/**
 * Build the canonical error payload (used by admin-ajax + the late REST
 * fallback). Mirrors WP_REST_Response JSON shape so any client can switch
 * between transports without changing its error handling.
 */
function prolex_frontend_edit_error_payload( $route = '' ) {
    return array(
        'code'    => PROLEX_FE_EDIT_ERROR_CODE,
        'message' => prolex_frontend_edit_error_message(),
        'data'    => array(
            'status' => 403,
            'route'  => $route ? '/' . ltrim( (string) $route, '/' ) : '',
            'reason' => 'legacy_endpoint_removed',
            'hint'   => __( 'Edit from WP Admin → Posts / Products / Appearance → Themes Plugin Settings.', 'prolex' ),
        ),
    );
}

/**
 * Build the canonical WP_Error for REST responses.
 */
function prolex_frontend_edit_wp_error( $route = '' ) {
    return new WP_Error(
        PROLEX_FE_EDIT_ERROR_CODE,
        prolex_frontend_edit_error_message(),
        array(
            'status' => 403,
            'route'  => $route ? '/' . ltrim( (string) $route, '/' ) : '',
            'reason' => 'legacy_endpoint_removed',
            'hint'   => __( 'Edit from WP Admin → Posts / Products / Appearance → Themes Plugin Settings.', 'prolex' ),
        )
    );
}

/**
 * Canonical blocklist of legacy routes.
 *
 * WP_REST_Request::get_route() returns the path with a single leading
 * slash, NO trailing slash, NO query string, e.g. "/prolex/v1/product/123".
 * We still tolerate an optional trailing slash defensively in case a custom
 * normalizer changes that. Query params (?_locale=, ?context=, ?foo=bar)
 * never appear in get_route(), so no special handling needed for them.
 *
 * Each pattern is fully anchored (^…$) and uses \d+ for the numeric id —
 * non-numeric segments (e.g. /prolex/v1/product/schema) will NOT match,
 * so future read-only endpoints under the same namespace stay reachable
 * unless explicitly added here.
 */
function prolex_frontend_edit_blocked_route( $route ) {
    $route = '/' . ltrim( (string) $route, '/' );
    // Strip any trailing slash before matching (defensive normalization).
    $route = rtrim( $route, '/' );
    if ( '' === $route ) { return false; }
    static $patterns = array(
        '#^/prolex/v1/product/\d+$#',           // legacy Quick Edit save
        '#^/prolex/v1/live-edit(?:/.*)?$#',     // legacy Live Edit (any sub-path)
        '#^/prolex/v1/quick-edit(?:/.*)?$#',    // defensive — never registered, but reserve
    );
    foreach ( $patterns as $pat ) {
        if ( preg_match( $pat, $route ) ) { return true; }
    }
    return false;
}

/* 1) Reject legacy REST calls before dispatch. */
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
    $route = $request->get_route();
    if ( prolex_frontend_edit_blocked_route( $route ) ) {
        return prolex_frontend_edit_wp_error( $route );
    }
    return $result;
}, 5, 3 );

/* 2) Defensive: also nuke the routes if anything still calls register_rest_route(). */
add_action( 'rest_api_init', function () {
    $server = rest_get_server();
    if ( ! $server || ! method_exists( $server, 'get_routes' ) ) { return; }
    foreach ( $server->get_routes() as $route => $_handlers ) {
        if ( prolex_frontend_edit_blocked_route( $route ) ) {
            // Replace with a 403-returning handler.
            register_rest_route( 'prolex/v1', ltrim( str_replace( '/prolex/v1', '', $route ), '/' ), array(
                'methods'             => 'GET, POST, PUT, PATCH, DELETE',
                'permission_callback' => '__return_false',
                'callback'            => function ( $request ) {
                    return prolex_frontend_edit_wp_error( $request->get_route() );
                },
            ), true );
        }
    }
}, 9999 );

/* 3) Block legacy admin-ajax actions (logged-in and anonymous variants). */
$prolex_blocked_ajax = array( 'prolex_qe_save', 'prolex_live_edit_save', 'prolex_live_edit_toggle' );
foreach ( $prolex_blocked_ajax as $prolex_ajax_action ) {
    $action_name = $prolex_ajax_action;
    $cb = function () use ( $action_name ) {
        status_header( 403 );
        // Match REST shape: { success:false, data: { code, message, data:{...} } }
        wp_send_json_error(
            prolex_frontend_edit_error_payload( 'admin-ajax:' . $action_name ),
            403
        );
    };
    add_action( 'wp_ajax_' . $prolex_ajax_action,        $cb, 1 );
    add_action( 'wp_ajax_nopriv_' . $prolex_ajax_action, $cb, 1 );
}
unset( $prolex_blocked_ajax, $prolex_ajax_action, $action_name, $cb );

/**
 * v3.9.54 — Permanent no-op stub for prolex_le_attr().
 *
 * Live Edit was removed in v3.9.49–3.9.50, which deleted the original
 * prolex_le_attr() definition. A handful of template files still call it
 * (front-page.php hero pill/title/subtitle, header.php, footer.php). The
 * latter two were guarded with function_exists(), but front-page.php
 * called it bare — causing a fatal "Call to undefined function" ONLY on
 * the site homepage (other routes don't touch front-page.php).
 *
 * Defining a permanent no-op here fixes the fatal globally, future-proofs
 * any remaining or re-introduced callsite, and keeps the rest of the
 * Live Edit hard-block intact (this function never emits anything, so
 * no editing UI returns).
 */
if ( ! function_exists( 'prolex_le_attr' ) ) {
    /**
     * No-op stub. Outputs nothing.
     *
     * @param string $key Settings key the legacy Live Edit UI used to bind to.
     */
    function prolex_le_attr( $key = '' ) {
        // Intentionally empty. Live Edit is permanently disabled.
        return;
    }
}

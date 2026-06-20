<?php
/**
 * Themes Plugin Checker Config
 *
 * Persists the Live Theme Checker configuration in wp_options so settings
 * survive across devices and deployments.
 *
 * REST endpoints:
 *   GET  /wp-json/epbd/v1/checker-config   (public read)
 *   POST /wp-json/epbd/v1/checker-config   (bearer-token protected write)
 *
 * Token is shared with epbd-release-host (epbd_get_token()).
 *
 * @since prolex-child 1.4.30
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function epbd_checker_config_defaults() {
    return array(
        'enabled' => array(
            'http'   => true,
            'lang'   => true,
            'parent' => true,
            'child'  => true,
        ),
        'expectedHttp'   => 200,
        'expectedLang'   => 'bn-BD',
        'expectedParent' => '',
        'expectedChild'  => '',
        'pollSeconds'    => 60,
    );
}

function epbd_checker_config_get() {
    $cfg = get_option( 'epbd_checker_config', array() );
    if ( ! is_array( $cfg ) ) { $cfg = array(); }
    $defaults = epbd_checker_config_defaults();
    $cfg      = wp_parse_args( $cfg, $defaults );
    $cfg['enabled'] = wp_parse_args(
        is_array( $cfg['enabled'] ) ? $cfg['enabled'] : array(),
        $defaults['enabled']
    );
    return $cfg;
}

function epbd_checker_config_sanitize( $input ) {
    $defaults = epbd_checker_config_defaults();
    if ( ! is_array( $input ) ) { return $defaults; }

    $enabled_in = isset( $input['enabled'] ) && is_array( $input['enabled'] ) ? $input['enabled'] : array();
    $enabled    = array();
    foreach ( $defaults['enabled'] as $k => $v ) {
        $enabled[ $k ] = isset( $enabled_in[ $k ] ) ? (bool) $enabled_in[ $k ] : $v;
    }

    $http = isset( $input['expectedHttp'] ) ? (int) $input['expectedHttp'] : 200;
    if ( $http < 100 || $http > 599 ) { $http = 200; }

    $lang   = isset( $input['expectedLang'] ) ? sanitize_text_field( (string) $input['expectedLang'] ) : 'bn-BD';
    $parent = isset( $input['expectedParent'] ) ? sanitize_text_field( (string) $input['expectedParent'] ) : '';
    $child  = isset( $input['expectedChild'] ) ? sanitize_text_field( (string) $input['expectedChild'] ) : '';

    $poll = isset( $input['pollSeconds'] ) ? (int) $input['pollSeconds'] : 60;
    if ( $poll < 10 )    { $poll = 10; }
    if ( $poll > 3600 )  { $poll = 3600; }

    return array(
        'enabled'        => $enabled,
        'expectedHttp'   => $http,
        'expectedLang'   => substr( $lang, 0, 16 ),
        'expectedParent' => substr( $parent, 0, 32 ),
        'expectedChild'  => substr( $child, 0, 32 ),
        'pollSeconds'    => $poll,
    );
}

add_action( 'rest_api_init', function () {

    register_rest_route( 'epbd/v1', '/checker-config', array(
        array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => function () {
                $r = new WP_REST_Response( epbd_checker_config_get() );
                $r->header( 'Cache-Control', 'no-store, max-age=0' );
                $r->header( 'Access-Control-Allow-Origin', '*' );
                return $r;
            },
        ),
        array(
            'methods'             => 'POST',
            'permission_callback' => function ( $req ) {
                if ( function_exists( 'epbd_release_auth' ) ) {
                    return epbd_release_auth( $req );
                }
                return new WP_Error( 'forbidden', 'Auth helper missing', array( 'status' => 500 ) );
            },
            'callback'            => function ( WP_REST_Request $req ) {
                $body = $req->get_json_params();
                if ( empty( $body ) ) { $body = $req->get_params(); }
                $clean = epbd_checker_config_sanitize( $body );
                update_option( 'epbd_checker_config', $clean, false );
                $r = new WP_REST_Response( array( 'ok' => true, 'config' => $clean ) );
                $r->header( 'Access-Control-Allow-Origin', '*' );
                return $r;
            },
        ),
        array(
            'methods'             => 'OPTIONS',
            'permission_callback' => '__return_true',
            'callback'            => function () {
                $r = new WP_REST_Response( null, 204 );
                $r->header( 'Access-Control-Allow-Origin', '*' );
                $r->header( 'Access-Control-Allow-Methods', 'GET, POST, OPTIONS' );
                $r->header( 'Access-Control-Allow-Headers', 'Content-Type, Authorization' );
                return $r;
            },
        ),
    ) );
} );

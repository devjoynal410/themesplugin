<?php
/**
 * EPBD SEO REST endpoint — admin-only post_meta setter + reader.
 *
 * Endpoints:
 *   POST /wp-json/prolex/v1/postmeta  { "post_id": N, "meta": { key:val, ... } }
 *   GET  /wp-json/prolex/v1/postmeta?post_id=N
 *
 * Auth: manage_options + REST cookie nonce (X-WP-Nonce).
 * Allow-list: only SEO-related meta is read/written.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'rest_api_init', function () {
    register_rest_route( 'prolex/v1', '/postmeta', array(
        array(
            'methods'             => 'POST',
            'permission_callback' => function () { return current_user_can( 'manage_options' ); },
            'callback'            => 'prolex_seo_postmeta_set',
        ),
        array(
            'methods'             => 'GET',
            'permission_callback' => function () { return current_user_can( 'manage_options' ); },
            'callback'            => 'prolex_seo_postmeta_get',
        ),
    ) );
} );

function prolex_seo_postmeta_allowed_keys() {
    return array(
        'rank_math_focus_keyword',
        'rank_math_title',
        'rank_math_description',
        'rank_math_canonical_url',
        'rank_math_robots',
        'rank_math_facebook_title',
        'rank_math_facebook_description',
        'rank_math_facebook_image',
        'rank_math_twitter_title',
        'rank_math_twitter_description',
        'rank_math_twitter_image',
        'rank_math_primary_category',
        'rank_math_news_sitemap_robots',
        '_yoast_wpseo_focuskw',
        '_yoast_wpseo_title',
        '_yoast_wpseo_metadesc',
        '_aioseo_title',
        '_aioseo_description',
        '_aioseo_keywords',
    );
}

function prolex_seo_postmeta_get( WP_REST_Request $req ) {
    $post_id = absint( $req->get_param( 'post_id' ) );
    if ( ! get_post( $post_id ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'error' => 'post not found' ), 404 );
    }
    $out = array();
    foreach ( prolex_seo_postmeta_allowed_keys() as $k ) {
        $v = get_post_meta( $post_id, $k, true );
        if ( $v !== '' && $v !== array() ) { $out[ $k ] = $v; }
    }
    return new WP_REST_Response( array( 'ok' => true, 'post_id' => $post_id, 'meta' => $out ), 200 );
}

function prolex_seo_postmeta_set( WP_REST_Request $req ) {
    $post_id = absint( $req->get_param( 'post_id' ) );
    $meta    = $req->get_param( 'meta' );

    if ( ! get_post( $post_id ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'error' => 'post not found' ), 404 );
    }
    if ( ! is_array( $meta ) || empty( $meta ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'error' => 'meta must be a non-empty object' ), 400 );
    }

    $allowed = prolex_seo_postmeta_allowed_keys();
    $updated = array();
    $skipped = array();

    foreach ( $meta as $key => $value ) {
        $key = (string) $key;
        if ( ! in_array( $key, $allowed, true ) ) {
            $skipped[] = $key;
            continue;
        }
        if ( is_array( $value ) ) {
            $value = wp_json_encode( $value );
        }
        // Use sanitize_text_field for title/description (plain text), not kses (which can mangle).
        if ( is_string( $value ) ) {
            $value = wp_strip_all_tags( $value );
        }
        update_post_meta( $post_id, $key, $value );
        $updated[] = $key;
    }

    if ( in_array( 'rank_math_robots', $updated, true ) ) {
        $robots = get_post_meta( $post_id, 'rank_math_robots', true );
        if ( is_string( $robots ) ) {
            update_post_meta( $post_id, 'rank_math_robots', array_filter( array_map( 'trim', explode( ',', $robots ) ) ) );
        }
    }

    // Bust Rank Math sitemap cache for this post.
    if ( function_exists( 'rank_math' ) ) {
        do_action( 'rank_math/sitemap/invalidate_object_type', 'post' );
    }

    return new WP_REST_Response( array(
        'ok'      => true,
        'post_id' => $post_id,
        'updated' => $updated,
        'skipped' => $skipped,
    ), 200 );
}

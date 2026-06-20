<?php
/**
 * Prolex Share Preview
 * Generate a tokenised public preview URL for a single prolex_product so
 * team members (without WP login) can view the current draft.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'prolex_share_preview_ttl' ) ) {
	function prolex_share_preview_ttl() {
		return (int) apply_filters( 'prolex_share_preview_ttl', 24 * HOUR_IN_SECONDS );
	}
}

/* ---------- AJAX: generate / revoke token ---------- */
add_action( 'wp_ajax_prolex_share_preview', function () {
	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	$action  = isset( $_POST['op'] ) ? sanitize_key( $_POST['op'] ) : 'create';
	$nonce   = isset( $_POST['_wpnonce'] ) ? (string) $_POST['_wpnonce'] : '';

	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( [ 'msg' => 'Forbidden' ], 403 );
	}
	if ( ! wp_verify_nonce( $nonce, 'prolex_share_preview_' . $post_id ) ) {
		wp_send_json_error( [ 'msg' => 'Bad nonce' ], 400 );
	}

	if ( 'revoke' === $action ) {
		delete_post_meta( $post_id, '_prolex_share_token' );
		delete_post_meta( $post_id, '_prolex_share_expires' );
		wp_send_json_success( [ 'revoked' => true ] );
	}

	$token   = wp_generate_password( 32, false, false );
	$expires = time() + prolex_share_preview_ttl();
	update_post_meta( $post_id, '_prolex_share_token',   $token );
	update_post_meta( $post_id, '_prolex_share_expires', $expires );

	$url = add_query_arg(
		[ 'p' => $post_id, 'post_type' => get_post_type( $post_id ), 'prolex_share' => $token ],
		home_url( '/' )
	);

	wp_send_json_success( [
		'url'        => esc_url_raw( $url ),
		'expires_at' => $expires,
		'expires_in' => human_time_diff( time(), $expires ),
	] );
} );

/* ---------- Public preview: validate token & allow draft viewing ---------- */
add_action( 'init', function () {
	if ( empty( $_GET['prolex_share'] ) || empty( $_GET['p'] ) ) return;

	$post_id = (int) $_GET['p'];
	$token   = (string) $_GET['prolex_share'];
	$saved   = (string) get_post_meta( $post_id, '_prolex_share_token', true );
	$exp     = (int)    get_post_meta( $post_id, '_prolex_share_expires', true );

	if ( ! $saved || ! hash_equals( $saved, $token ) ) return;
	if ( $exp && $exp < time() ) return;

	$GLOBALS['prolex_share_ok'] = $post_id;

	// Allow non-published statuses to render for this single-post request.
	add_filter( 'posts_results', function ( $posts ) use ( $post_id ) {
		if ( empty( $GLOBALS['prolex_share_ok'] ) || (int) $GLOBALS['prolex_share_ok'] !== $post_id ) return $posts;
		foreach ( $posts as $p ) {
			if ( (int) $p->ID === $post_id && in_array( $p->post_status, [ 'draft', 'pending', 'future', 'auto-draft' ], true ) ) {
				$p->post_status = 'publish'; // virtual; not saved
			}
		}
		return $posts;
	}, 10, 1 );

	// Surface a small banner so viewers know it’s a shared preview.
	add_action( 'wp_body_open', 'prolex_share_preview_banner' );
	add_action( 'wp_footer',    'prolex_share_preview_banner_fallback' );
} );

function prolex_share_preview_banner() {
	if ( empty( $GLOBALS['prolex_share_ok'] ) ) return;
	$exp = (int) get_post_meta( $GLOBALS['prolex_share_ok'], '_prolex_share_expires', true );
	$in  = $exp ? human_time_diff( time(), $exp ) : '';
	echo '<div style="position:sticky;top:0;z-index:9999;background:#111;color:#fff;padding:8px 14px;font:13px/1.4 system-ui,sans-serif;text-align:center">'
		. '👁️ Shared Preview — ' . esc_html( $in ? 'expires in ' . $in : 'temporary link' )
		. '</div>';
	$GLOBALS['prolex_share_banner_done'] = true;
}
function prolex_share_preview_banner_fallback() {
	if ( ! empty( $GLOBALS['prolex_share_banner_done'] ) ) return;
	prolex_share_preview_banner();
}

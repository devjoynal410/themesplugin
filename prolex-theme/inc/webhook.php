<?php
/**
 * REST webhook: trigger force-update-check remotely.
 *
 * Endpoint: POST /wp-json/prolex/v1/force-update-check
 * Auth:     X-Prolex-Secret: <shared-secret>   (timing-safe compared)
 * Body:     { "install": true|false }          (optional; default false)
 *
 * Use case: after publishing a new theme version, ping this endpoint
 * (curl / GitHub Action / Zapier) so the site re-fetches the manifest
 * and (optionally) auto-installs the upgrade — no wp-admin click needed.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const PROLEX_WEBHOOK_SECRET_OPTION = 'prolex_webhook_secret';

/** Get current secret; auto-generate on first call. */
function prolex_get_webhook_secret() {
	$s = get_option( PROLEX_WEBHOOK_SECRET_OPTION, '' );
	if ( ! is_string( $s ) || strlen( $s ) < 32 ) {
		$s = wp_generate_password( 48, false, false );
		update_option( PROLEX_WEBHOOK_SECRET_OPTION, $s, false );
	}
	return $s;
}

/** Regenerate and return new secret (invalidates the old one). */
function prolex_rotate_webhook_secret() {
	$s = wp_generate_password( 48, false, false );
	update_option( PROLEX_WEBHOOK_SECRET_OPTION, $s, false );
	return $s;
}

add_action( 'rest_api_init', function() {
	register_rest_route( 'prolex/v1', '/force-update-check', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // we auth via shared secret
		'args'                => array(
			'install' => array(
				'type'              => 'boolean',
				'required'          => false,
				'default'           => false,
				'sanitize_callback' => function( $v ) { return (bool) $v; },
			),
		),
		'callback'            => 'prolex_webhook_force_update_check',
	) );

	// Lightweight ping for monitors / "is the endpoint up?" checks.
	register_rest_route( 'prolex/v1', '/ping', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function() {
			return rest_ensure_response( array(
				'ok'              => true,
				'theme'           => get_template(),
				'version'         => defined( 'PROLEX_VERSION' ) ? PROLEX_VERSION : '',
				'webhook_enabled' => true,
				'time'            => time(),
			) );
		},
	) );
} );

/**
 * Webhook handler.
 *
 * Returns 401 if secret missing/invalid (timing-safe), 200 with JSON otherwise.
 */
function prolex_webhook_force_update_check( WP_REST_Request $request ) {
	$provided = (string) $request->get_header( 'x-prolex-secret' );
	$expected = prolex_get_webhook_secret();

	if ( $provided === '' || ! hash_equals( $expected, $provided ) ) {
		return new WP_Error(
			'prolex_webhook_unauthorized',
			__( 'Invalid or missing X-Prolex-Secret header.', 'prolex' ),
			array( 'status' => 401 )
		);
	}

	$slug    = get_template();
	$theme   = wp_get_theme( $slug );
	$old_ver = $theme->get( 'Version' );

	// 1. Clear caches so the manifest is refetched.
	delete_transient( 'prolex_update_remote' );
	delete_site_transient( 'update_themes' );

	// 2. Pull manifest synchronously.
	$remote = null;
	if ( class_exists( 'Prolex_Theme_Updater' ) ) {
		$updater = new Prolex_Theme_Updater();
		if ( method_exists( $updater, 'remote_info' ) ) {
			$remote = $updater->remote_info();
		}
	}
	$latest = is_array( $remote ) && ! empty( $remote['version'] ) ? (string) $remote['version'] : '';

	// 3. Ask WP to recompute its update transient (fires our filter).
	if ( function_exists( 'wp_update_themes' ) ) { wp_update_themes(); }

	$has_update = $latest && version_compare( $old_ver, $latest, '<' );
	$installed  = false;
	$install_msg = '';

	// 4. Optional: install immediately.
	if ( $has_update && $request->get_param( 'install' ) ) {
		$result = prolex_webhook_install_update( $slug );
		if ( is_wp_error( $result ) ) {
			$install_msg = $result->get_error_message();
		} else {
			$installed   = (bool) $result;
			$install_msg = $installed ? 'installed' : 'install_failed';
		}
	}

	$new_theme = wp_get_theme( $slug );
	return rest_ensure_response( array(
		'ok'              => true,
		'slug'            => $slug,
		'installed_before'=> $old_ver,
		'installed_after' => $new_theme->get( 'Version' ),
		'remote_latest'   => $latest,
		'update_available'=> (bool) $has_update,
		'install_attempted'=> (bool) $request->get_param( 'install' ),
		'installed'       => $installed,
		'install_message' => $install_msg,
		'time'            => time(),
	) );
}

/** Run Theme_Upgrader for the given slug. Returns true/false or WP_Error. */
function prolex_webhook_install_update( $slug ) {
	if ( ! function_exists( 'request_filesystem_credentials' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-admin/includes/theme.php';

	// Direct filesystem (most managed hosts) — required because no UI prompt is possible.
	if ( ! WP_Filesystem() ) {
		return new WP_Error( 'fs_unavailable', __( 'WP_Filesystem unavailable; cannot install.', 'prolex' ) );
	}

	$skin     = new Automatic_Upgrader_Skin();
	$upgrader = new Theme_Upgrader( $skin );
	$result   = $upgrader->upgrade( $slug );

	if ( is_wp_error( $result ) ) { return $result; }
	if ( $result === false )      { return new WP_Error( 'upgrader_failed', __( 'Upgrader returned false (likely no update or fs error).', 'prolex' ) ); }
	return (bool) $result;
}

/* ---------- Admin: rotate secret action ---------- */
add_action( 'admin_init', function() {
	if ( empty( $_POST['prolex_rotate_webhook_secret'] ) ) { return; }
	if ( function_exists( 'prolex_require_update_admin' ) ) {
		prolex_require_update_admin( 'prolex_rotate_webhook' );
	}
	prolex_rotate_webhook_secret();
	wp_safe_redirect( add_query_arg( 'webhook_rotated', '1', admin_url( 'themes.php?page=prolex-theme-updates' ) ) . '#prolex-webhook' );
	exit;
} );

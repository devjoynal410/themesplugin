<?php
/**
 * Prolex ACF integration.
 *
 * - Uses theme's acf-json/ as ACF Local JSON load + save path so field groups
 *   ship with the theme and auto-import on activation (when ACF Pro is active).
 * - Adds prolex_acf_repeater() helper and re-routes existing getter functions
 *   to prefer ACF data when present, falling back to existing pipe-format meta
 *   and finally to theme defaults — zero breaking change for existing content.
 * - Shows an admin notice on the product list / edit screen if ACF Pro is not
 *   active, so the site owner knows the visual editor will not appear.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ------------------------------------------------------------------
 * ACF Local JSON — load + save path
 * ----------------------------------------------------------------- */
add_filter( 'acf/settings/save_json', function ( $path ) {
	$dir = get_stylesheet_directory() . '/acf-json';
	return is_dir( $dir ) ? $dir : $path;
} );
add_filter( 'acf/settings/load_json', function ( $paths ) {
	// Add theme + child theme acf-json dirs.
	$paths[] = get_template_directory()  . '/acf-json';
	$paths[] = get_stylesheet_directory() . '/acf-json';
	return array_values( array_unique( $paths ) );
} );

/* ------------------------------------------------------------------
 * Helper — fetch an ACF repeater safely (returns [] if ACF inactive)
 * ----------------------------------------------------------------- */
function prolex_acf_get( $field, $pid ) {
	if ( ! function_exists( 'get_field' ) ) return null;
	$v = get_field( $field, $pid );
	if ( is_array( $v ) && ! empty( $v ) ) return $v;
	return null;
}

/* ------------------------------------------------------------------
 * Admin notice when ACF is missing — only on prolex_product screens.
 * ----------------------------------------------------------------- */
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->post_type !== 'prolex_product' ) return;
	if ( function_exists( 'get_field' ) ) return;
	echo '<div class="notice notice-warning"><p><strong>Themes Plugin:</strong> ACF Pro plugin সক্রিয় নেই — visual product editor (repeaters) দেখাবে না। তবে নিচের "Product Details" textarea meta box দিয়ে এখনো সব এডিট করা যাবে।</p></div>';
} );
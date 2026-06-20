<?php
/**
 * EPBD Cart Count Refresh — v1.7.57
 * The legacy parent header (.epbdg__cart) is rendered from a page-cached HTML,
 * so the cart count badge is stuck at "0" for every visitor regardless of session.
 * This module enqueues a small script that pulls fresh fragments on load AND after
 * every WC add-to-cart event, then updates every known cart-count node.
 *
 * Server-side cart is fine; only the visible badge was stale.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) return;
	if ( ! class_exists( 'WooCommerce' ) ) return;
	$ver = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '1.7.57';
	wp_enqueue_script(
		'epbd-cart-count-refresh',
		get_stylesheet_directory_uri() . '/assets/js/cart-count-refresh.js',
		array( 'jquery' ), // optional dep; works fine without jQuery too
		$ver,
		true
	);
	wp_localize_script( 'epbd-cart-count-refresh', 'EPBD_CC', array(
		'endpoint' => esc_url_raw( home_url( '/?wc-ajax=get_refreshed_fragments' ) ),
	) );
}, 90 );

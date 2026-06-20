<?php
/**
 * EPBD Reserved Slug Cleanup
 *
 * Permanently fixes the bug where /plugins/ (or other reserved page slugs)
 * silently serves a blog post that previously held that slug, because the
 * post still has `_wp_old_slug = plugins` postmeta. WP's wp_old_slug_redirect
 * matches that meta and rewrites the request to the post instead of the page.
 *
 * Admin-only one-shot endpoint: /any-wp-page/?epbd_fix_oldslug=1
 *
 * @package Prolex_Child
 * @since   1.7.18
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'epbd_reserved_slugs_list' ) ) {
	function epbd_reserved_slugs_list() {
		return array(
			'plugins', 'themes', 'shop', 'blog', 'contact', 'about',
			'services', 'service', 'faq', 'referral', 'privacy',
			'privacy-policy', 'terms', 'terms-conditions', 'refund',
			'refund-policy', 'pricing', 'all-theme-plugin', 'cart',
			'checkout', 'my-account', 'order-tracking', 'wishlist',
		);
	}
}

add_action( 'admin_init', function () {
	if ( empty( $_GET['epbd_fix_oldslug'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Forbidden', 'Forbidden', array( 'response' => 403 ) );
	}
	global $wpdb;

	$slugs = epbd_reserved_slugs_list();
	$ph    = implode( ',', array_fill( 0, count( $slugs ), '%s' ) );

	// Detect first
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT pm.post_id, pm.meta_id, pm.meta_value, p.post_title, p.post_type, p.post_status, p.post_name
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_wp_old_slug' AND pm.meta_value IN ($ph)",
		$slugs
	) );

	$deleted = 0;
	if ( $rows ) {
		$ids = wp_list_pluck( $rows, 'meta_id' );
		$ph2 = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$deleted = (int) $wpdb->query( $wpdb->prepare(
			"DELETE FROM {$wpdb->postmeta} WHERE meta_id IN ($ph2)",
			$ids
		) );
	}

	flush_rewrite_rules( false );

	// Clear common page caches
	if ( function_exists( 'wp_cache_flush' ) ) wp_cache_flush();
	if ( class_exists( 'LiteSpeed\Purge' ) ) { do_action( 'litespeed_purge_all' ); }

	$out  = '<h1>EPBD Reserved Slug Cleanup</h1>';
	$out .= '<p><strong>Deleted ' . (int) $deleted . ' _wp_old_slug postmeta row(s).</strong></p>';
	$out .= '<p>Rewrites flushed; page cache purged.</p>';
	if ( $rows ) {
		$out .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:sans-serif;font-size:13px"><tr><th>Post ID</th><th>Type</th><th>Status</th><th>Current slug</th><th>Old slug (deleted)</th><th>Title</th></tr>';
		foreach ( $rows as $r ) {
			$out .= '<tr>'
				. '<td>' . (int) $r->post_id . '</td>'
				. '<td>' . esc_html( $r->post_type ) . '</td>'
				. '<td>' . esc_html( $r->post_status ) . '</td>'
				. '<td><code>' . esc_html( $r->post_name ) . '</code></td>'
				. '<td><code>' . esc_html( $r->meta_value ) . '</code></td>'
				. '<td>' . esc_html( wp_strip_all_tags( $r->post_title ) ) . '</td>'
				. '</tr>';
		}
		$out .= '</table>';
	} else {
		$out .= '<p><em>No conflicting _wp_old_slug rows found.</em></p>';
	}
	$out .= '<p style="margin-top:18px"><a href="' . esc_url( home_url( '/plugins/' ) ) . '">→ Test /plugins/</a> · <a href="' . esc_url( home_url( '/themes/' ) ) . '">/themes/</a> · <a href="' . esc_url( home_url( '/shop/' ) ) . '">/shop/</a></p>';

	wp_die( $out, 'EPBD Slug Cleanup', array( 'response' => 200 ) );
}, 1 );

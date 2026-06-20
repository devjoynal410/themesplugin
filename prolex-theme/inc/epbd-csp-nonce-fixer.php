<?php
/**
 * EPBD CSP Nonce Fixer
 *
 * Universal output-buffer pass that adds the page's existing CSP nonce
 * to any inline <script> tag (and src= scripts) that don't already have
 * one. Solves CSP "Refused to execute inline script" errors caused by
 * third-party / WC / CRO inline scripts that bypass wp_print_inline_script_tag().
 *
 * Front-end only; admin and AJAX are skipped to avoid breaking dashboards.
 *
 * @package Prolex
 * @since   3.13.27
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'prolex_csp_nonce_fixer_init' ) ) {
	function prolex_csp_nonce_fixer_init() {
		if ( is_admin() ) return;
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;
		if ( defined( 'WP_CLI' ) && WP_CLI ) return;
		if ( ! empty( $_SERVER['REQUEST_METHOD'] ) && strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) !== 'GET' ) return;

		ob_start( 'prolex_csp_nonce_fixer_filter' );
	}
}

if ( ! function_exists( 'prolex_csp_nonce_fixer_filter' ) ) {
	function prolex_csp_nonce_fixer_filter( $html ) {
		if ( ! is_string( $html ) || $html === '' ) return $html;
		// Cheap content-type guard: only touch HTML responses
		if ( stripos( $html, '<html' ) === false && stripos( $html, '<!doctype' ) === false ) return $html;
		if ( stripos( $html, '<script' ) === false ) return $html;

		// Try to discover the active nonce. WP enqueue system has already
		// emitted at least one <script nonce="..."> by the time the output
		// buffer flushes, because strict-dynamic CSP plugins (e.g. EPBD
		// Security Hardening) hook script_loader_tag.
		if ( ! preg_match( '#<script\b[^>]*\bnonce=("|\')([^"\']+)\1#i', $html, $m ) ) {
			return $html;
		}
		$nonce = $m[2];

		// Add nonce="..." to any <script> tag missing both nonce= and
		// type="application/ld+json"/"application/json" (which are data, not code).
		$html = preg_replace_callback(
			'#<script\b(?![^>]*\bnonce=)([^>]*)>#i',
			function ( $mm ) use ( $nonce ) {
				$attrs = $mm[1];
				// Skip JSON-LD / JSON data blocks
				if ( preg_match( '#\btype=("|\')(application/(ld\+)?json|importmap)\1#i', $attrs ) ) {
					return $mm[0];
				}
				return '<script nonce="' . esc_attr( $nonce ) . '"' . $attrs . '>';
			},
			$html
		);

		return $html;
	}
}

/* Start buffer as early as possible, but after WP has set up the query. */
add_action( 'template_redirect', 'prolex_csp_nonce_fixer_init', 0 );

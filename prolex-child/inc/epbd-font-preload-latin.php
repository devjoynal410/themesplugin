<?php
/**
 * Latin font preload (v1.7.59) — shortens PSI "critical chain"
 * ────────────────────────────────────────────────────────────────
 * Parent theme already preloads the Bengali subsets (400/600/700) at
 * wp_head priority 1. The Latin subsets (400/600/700) were still being
 * parser-discovered from the inline @font-face block, so PSI Network
 * dependency tree showed them chained at ~555 ms via style.css.
 *
 * Preloading them in <head> lets the browser fetch them in parallel
 * with the HTML download — same trick the BN files already use.
 * Each Latin file is ~15 KiB and serves the brand mark / English UI
 * tokens (themesplugin.net, WooCommerce, prices), so they ARE used
 * above-the-fold and warrant preload (no wasted bytes).
 *
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_head', function () {
	if ( is_admin() || is_feed() || is_embed() ) { return; }
	$uri = ( defined( 'PROLEX_URI' ) ? PROLEX_URI : get_template_directory_uri() ) . '/assets/fonts';
	foreach ( array( '400', '700' ) as $w ) {
		echo "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"{$uri}/hind-siliguri-{$w}-lat.woff2\">\n";
	}
}, 1 );

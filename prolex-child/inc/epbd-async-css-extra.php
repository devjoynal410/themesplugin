<?php
/**
 * Extend the parent theme's async-CSS allowlist (v1.7.61)
 * ───────────────────────────────────────────────────────────────
 * PSI "Render-blocking requests" flagged the child theme's root
 * style.css (`prolex-style` handle, ~5 KiB transfer + 600 ms duration)
 * and the parent polish layer — both are non-critical (above-the-fold
 * paint uses inlined critical.css).
 *
 * Parent theme exposes a `prolex_async_css_handles` filter that swaps
 * matching <link rel="stylesheet"> into the media="print" + load-swap
 * pattern (CSP-safe nonced inline). We append the remaining render-
 * blocking handles to that allowlist so they stop blocking FCP / LCP.
 *
 * Expected savings: ~150 ms on the critical render path.
 *
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * v1.7.62 — CLS fix:
 * `prolex-style` (child root, ~47 KiB) and `prolex-polish` carry hero/section
 * layout rules. Making them async caused the hero to repaint after initial
 * paint (CLS = 0.40 on PSI desktop). They are now BLOCKING again.
 * Only below-the-fold widget CSS stays async — no above-the-fold reflow.
 */
add_filter( 'prolex_async_css_handles', function ( $handles ) {
	$extra = array(
		'epbd-aibot-branding',   // chat-widget brand override (below-the-fold widget)
		'epbd-fab-stack',        // floating action button stack
		'epbd-aibot-faq',        // FAQ chat surface
		'epbd-design-tokens',    // design tokens — only overrides, not initial paint
	);
	// Defensive: if anything earlier added prolex-style/prolex-polish, strip them.
	$handles = array_values( array_diff( (array) $handles, array( 'prolex-style', 'prolex-polish' ) ) );
	foreach ( $extra as $h ) {
		if ( ! in_array( $h, $handles, true ) ) { $handles[] = $h; }
	}
	return $handles;
}, 10 );

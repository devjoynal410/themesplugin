<?php
/**
 * Disable the parent theme's CSS telemetry probe (v1.7.60)
 * ───────────────────────────────────────────────────────────────
 * PSI "Forced reflow" finding (~21 ms top + ~350 ms unattributed)
 * came from inc/css-telemetry.php — a diagnostic <script> that runs
 * 250 ms after window.load and:
 *   • iterates document.styleSheets[] (lines 1355–1363 of the rendered HTML)
 *   • reads getComputedStyle(.ph-grid).display    (line 1366)  — forces layout
 *   • reads window.innerWidth/innerHeight         (line 1376)  — forces layout
 *   • POSTs results via sendBeacon                (lines 1383–1389)
 *
 * The probe was added to verify the async-CSS pattern was working —
 * its diagnostic mission is complete and it now costs every visitor
 * a long-task on the main thread. We disable both the wp_footer
 * inline script and the receiving AJAX endpoints; the option/log
 * data and the admin page remain readable.
 *
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	if ( function_exists( 'prolex_css_telemetry_probe' ) ) {
		remove_action( 'wp_footer', 'prolex_css_telemetry_probe', 99 );
	}
	if ( function_exists( 'prolex_css_telemetry_receive' ) ) {
		remove_action( 'wp_ajax_prolex_css_telemetry',        'prolex_css_telemetry_receive' );
		remove_action( 'wp_ajax_nopriv_prolex_css_telemetry', 'prolex_css_telemetry_receive' );
	}
}, 20 );

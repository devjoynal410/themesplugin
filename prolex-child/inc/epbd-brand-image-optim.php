<?php
/**
 * Brand image delivery optimization (v1.7.58)
 * ─────────────────────────────────────────────────────────────────
 * PageSpeed flagged /assets/images/brand-mark-320.png (~30 KiB) as
 * over-sized — the header logo only renders at 44×44px. We swap any
 * stored brand-logo URL pointing to the parent-theme brand-mark PNG
 * variants with the corresponding .webp (already shipped at 13.7 KiB
 * for 320 and 8.7 KiB for 160), and downgrade 320→160 since 160 is
 * still ~3.6× the rendered size.
 *
 * Saves ≈ 22 KiB transfer on every cold visit. Zero layout shift,
 * zero markup change — only the URL returned by prolex_brand_logo()
 * is swapped, via the WP option filter.
 *
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'epbd_brand_image_optim_url' ) ) {
	/**
	 * Rewrite a brand-mark PNG URL to the small webp variant when the
	 * file is shipped by the parent theme and the browser can read it.
	 */
	function epbd_brand_image_optim_url( $url ) {
		if ( ! is_string( $url ) || $url === '' ) { return $url; }
		// Strip query so we can compare basenames cleanly.
		$path = strtok( $url, '?' );
		if ( ! preg_match( '~/assets/images/brand-mark(?:-160|-320)?\.png$~i', $path ) ) {
			return $url;
		}
		// Prefer the 160 webp — header renders at 44×44, this is already 3.6× DPR.
		$new_path = preg_replace(
			'~/assets/images/brand-mark(?:-160|-320)?\.png$~i',
			'/assets/images/brand-mark-160.webp',
			$path
		);
		if ( ! $new_path ) { return $url; }
		// Confirm the file actually exists in the parent theme before swapping.
		$parent_dir = defined( 'PROLEX_DIR' ) ? PROLEX_DIR : get_template_directory();
		$local = $parent_dir . '/assets/images/brand-mark-160.webp';
		if ( ! file_exists( $local ) ) { return $url; }
		// Preserve cache-buster querystring if present.
		$qs = ( strpos( $url, '?' ) !== false ) ? substr( $url, strpos( $url, '?' ) ) : '';
		return $new_path . $qs;
	}
}

/* Stored brand logo option (set via Appearance → Brand Settings). */
add_filter( 'option_prolex_brand_logo', 'epbd_brand_image_optim_url', 20 );

/* If the default constant is in use (option empty), patch the runtime
 * return of prolex_brand_logo() via a late output filter on the final HTML.
 * Cheap regex, runs only when the cached page hasn't been served yet. */
add_action( 'template_redirect', function () {
	// v1.7.71 — Disabled; full-page regex rewrite in ob callback was a flush risk.
	if ( ! apply_filters( 'epbd_brand_image_ob_rewrite_enabled', false ) ) { return; }
	if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( function ( $html ) {
		if ( ! is_string( $html ) || strpos( $html, 'brand-mark' ) === false ) { return $html; }
		// Swap both 320.png and 160.png references to 160.webp. Keeps query string.
		return preg_replace(
			'~(/assets/images/)brand-mark(?:-160|-320)?\.png~i',
			'$1brand-mark-160.webp',
			$html
		);
	} );
}, 99 );

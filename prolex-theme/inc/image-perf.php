<?php
/**
 * Prolex — Image performance (v3.9.43)
 *  - Adds decoding="async" to every attachment/post-thumbnail image
 *  - Improves default `sizes` attribute for product cards & post grids
 *  - Marks the first post-thumbnail rendered on a listing as
 *    fetchpriority="high" + loading="eager" (LCP), and forces every
 *    subsequent thumbnail in the same request to loading="lazy".
 *  - WordPress core already emits srcset for wp_get_attachment_image()
 *    and the_post_thumbnail(); we only nudge defaults.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Add decoding="async" to all attachment images.
 */
add_filter( 'wp_get_attachment_image_attributes', function( $attr ) {
	if ( empty( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	return $attr;
}, 10, 1 );

/**
 * Smarter `sizes` defaults for known layouts (product cards, post grids).
 * Falls back to core's calculation for everything else.
 */
add_filter( 'wp_calculate_image_sizes', function( $sizes, $size, $image_src, $image_meta, $attachment_id ) {
	// Single-product hero is handled inline in the template — skip.
	if ( is_singular( 'prolex_product' ) && in_the_loop() && is_main_query() ) {
		return $sizes;
	}
	// Centralized layout-width map (inc/layout-widths.php). Single source
	// of truth — update CSS grid + the map together, never duplicate here.
	if ( ! function_exists( 'prolex_layout_sizes' ) ) {
		return $sizes;
	}
	if ( is_post_type_archive( 'prolex_product' ) || is_tax() || is_search() ) {
		return prolex_layout_sizes( 'product_card' );
	}
	if ( is_home() || is_archive() ) {
		return prolex_layout_sizes( 'post_card' );
	}
	return $sizes;
}, 10, 5 );

/**
 * Promote the FIRST post-thumbnail of each request to LCP-friendly
 * (eager + fetchpriority=high) and make sure later thumbnails stay lazy.
 * Skips singular pages — those templates already make explicit choices.
 */
add_filter( 'post_thumbnail_html', function( $html ) {
	static $seen = 0;
	if ( ! $html ) return $html;
	if ( is_singular() ) return $html;
	$seen++;
	if ( $seen === 1 ) {
		// Force first image eager + fetchpriority high.
		$html = preg_replace( '/\sloading=("|\')[^"\']*\1/i', '', $html );
		$html = preg_replace( '/\sfetchpriority=("|\')[^"\']*\1/i', '', $html );
		$html = preg_replace( '/<img\b/i', '<img loading="eager" fetchpriority="high"', $html, 1 );
	} else {
		// Ensure loading=lazy on every subsequent thumbnail.
		if ( stripos( $html, ' loading=' ) === false ) {
			$html = preg_replace( '/<img\b/i', '<img loading="lazy"', $html, 1 );
		}
	}
	// Always add decoding=async if missing.
	if ( stripos( $html, ' decoding=' ) === false ) {
		$html = preg_replace( '/<img\b/i', '<img decoding="async"', $html, 1 );
	}
	return $html;
}, 20, 1 );

/**
 * Helper: emit a responsive <img> for static-URL card thumbnails
 * (used by front-page, plugins/themes listings, and article cards
 *  where the URL comes from the products catalog rather than the
 *  WP attachment API). Adds srcset/sizes when the URL contains a
 *  WP-style `-WxH.ext` size suffix, plus loading/decoding/
 *  fetchpriority hints that promote the first thumbnail on the
 *  page to LCP and lazy-load the rest.
 *
 * @param string $src  Image URL.
 * @param string $alt  Alt text.
 * @param array  $args width, height, sizes, lcp (bool|null = auto).
 */
if ( ! function_exists( 'prolex_card_thumb_img' ) ) {
	function prolex_card_thumb_img( $src, $alt = '', $args = array() ) {
		static $seen = 0;
		if ( empty( $src ) ) return '';
		$seen++;

		$args = wp_parse_args( $args, array(
			'width'  => 300,
			'height' => 300,
			'sizes'  => '(max-width:559px) calc(50vw - 21px), (max-width:959px) 240px, 260px',
			'lcp'    => null, // null = first call gets LCP, others lazy
			'class'  => '',
		) );

		$is_lcp = is_null( $args['lcp'] ) ? ( $seen === 1 ) : (bool) $args['lcp'];

		// Build srcset by detecting WP-style `-WxH.ext` suffix.
		$srcset = '';
		if ( preg_match( '#^(.+)-(\d+)x(\d+)\.(jpe?g|png|webp|gif|avif)$#i', $src, $m ) ) {
			$base = $m[1]; $w = (int) $m[2]; $h = (int) $m[3]; $ext = $m[4];
			$ratio = $h ? ( $w / $h ) : 1;
			// Square-ish images: emit 150 / 300 / 600 variants that WP
			// typically generates. Skip non-square to avoid 404s.
			if ( abs( $ratio - 1 ) < 0.05 ) {
				$candidates = array();
				foreach ( array( 150, 300, 600 ) as $cw ) {
					if ( $cw <= $w ) {
						$candidates[] = $base . '-' . $cw . 'x' . $cw . '.' . $ext . ' ' . $cw . 'w';
					}
				}
				if ( count( $candidates ) >= 2 ) {
					$srcset = implode( ', ', $candidates );
				}
				$args['width']  = $w;
				$args['height'] = $h;
			}
		}

		$attrs = array(
			'src="' . esc_url( $src ) . '"',
			'alt="' . esc_attr( $alt ) . '"',
			'width="' . (int) $args['width'] . '"',
			'height="' . (int) $args['height'] . '"',
			'decoding="async"',
		);
		if ( $srcset ) {
			$attrs[] = 'srcset="' . esc_attr( $srcset ) . '"';
			$attrs[] = 'sizes="' . esc_attr( $args['sizes'] ) . '"';
		}
		if ( $is_lcp ) {
			$attrs[] = 'loading="eager"';
			$attrs[] = 'fetchpriority="high"';
		} else {
			$attrs[] = 'loading="lazy"';
			$attrs[] = 'fetchpriority="low"';
		}
		if ( ! empty( $args['class'] ) ) {
			$attrs[] = 'class="' . esc_attr( $args['class'] ) . '"';
		}

		return '<img ' . implode( ' ', $attrs ) . '>';
	}
}

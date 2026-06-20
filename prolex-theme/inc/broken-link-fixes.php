<?php
/**
 * Themes Plugin Pixel Perfect — Broken Link & Redirect Fixes (v3.5.52)
 *
 * Scans done against the live site found these issues:
 *   - /service/namecheap-topup-service/ → 404 (CPT not registered, but a
 *     dedicated `single-service-namecheap-topup-service.php` template exists).
 *   - /author/cyberarmy/ → 404 (author archives are not supported on this site
 *     and the URL is listed in the WP sitemap).
 *   - /cdn-cgi/l/email-protection (no-JS Cloudflare email obfuscation fallback)
 *     returns 404 — redirect to the contact page.
 *
 * This file fixes those bottlenecks via lightweight rewrite + template_redirect
 * handlers (no DB changes required, fully dynamic via theme mods).
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------------
 * 0. Early case-insensitive legacy slug guard
 *     Runs on `init` (before WP attachment guess / canonical redirect), so
 *     uppercase / mixed-case variants of known legacy product slugs land on
 *     the canonical URL instead of being redirected to an attachment image.
 * ------------------------------------------------------------------------- */
function prolex_blf_early_legacy_redirects() {
    if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) return;
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    if ( $uri === '' ) return;
    $path = (string) parse_url( $uri, PHP_URL_PATH );
    // Normalize: percent-decode (handles %2D, %65, %2F etc.), collapse
    // duplicate slashes, lowercase, strip trailing dots/slashes — so
    // every encoding/casing of a legacy slug routes through the same map.
    $path = rawurldecode( $path );
    $path = preg_replace( '#/{2,}#', '/', $path );
    $path = strtolower( $path );
    $path_norm = rtrim( $path, "/." );
    $legacy = apply_filters( 'prolex_blf_legacy_product_slugs', array(
        '/product/powerpack-elements-for-elementor' => '/product/power-pack-elements/',
        '/product/powerpack-elements'               => '/product/power-pack-elements/',
    ) );
    if ( isset( $legacy[ $path_norm ] ) ) {
        $target = home_url( $legacy[ $path_norm ] );
        // Emit canonical Link header alongside the 301 — Google honors this
        // as a duplicate-content signal for non-HTML responses.
        @header( 'Link: <' . esc_url_raw( $target ) . '>; rel="canonical"', false );
        wp_safe_redirect( $target, 301 );
        exit;
    }
}
add_action( 'init', 'prolex_blf_early_legacy_redirects', 1 );

// Also block WP's attachment "best guess" for these slugs.
add_filter( 'pre_redirect_guess_404_permalink', function ( $pre ) {
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( (string) $_SERVER['REQUEST_URI'] ) : '';
    if ( strpos( $uri, 'powerpack-elements' ) !== false ) return false;
    return $pre;
} );

/* ---------------------------------------------------------------------------
 * 1. Namecheap Top-Up — serve the dedicated template at /service/namecheap-topup-service/
 * ------------------------------------------------------------------------- */
function prolex_blf_rewrites() {
	add_rewrite_tag( '%prolex_blf_namecheap%', '([0-9]+)' );
	add_rewrite_rule(
		'^service/namecheap-topup-service/?$',
		'index.php?prolex_blf_namecheap=1',
		'top'
	);
}
add_action( 'init', 'prolex_blf_rewrites', 5 );

function prolex_blf_query_vars( $vars ) {
	$vars[] = 'prolex_blf_namecheap';
	return $vars;
}
add_filter( 'query_vars', 'prolex_blf_query_vars' );

function prolex_blf_flush() {
	if ( get_option( 'prolex_blf_flushed_v1' ) ) return;
	prolex_blf_rewrites();
	flush_rewrite_rules( false );
	update_option( 'prolex_blf_flushed_v1', 1 );
}
add_action( 'init', 'prolex_blf_flush', 20 );

function prolex_blf_render() {
	if ( ! intval( get_query_var( 'prolex_blf_namecheap' ) ) ) return;
	global $wp_query;
	status_header( 200 );
	if ( isset( $wp_query ) ) {
		$wp_query->is_404      = false;
		$wp_query->is_singular = true;
	}
	$tpl = get_stylesheet_directory() . '/single-service-namecheap-topup-service.php';
	if ( ! file_exists( $tpl ) ) {
		$tpl = get_template_directory() . '/single-service-namecheap-topup-service.php';
	}
	if ( file_exists( $tpl ) ) {
		include $tpl;
		exit;
	}
}
add_action( 'template_redirect', 'prolex_blf_render', 1 );

/* ---------------------------------------------------------------------------
 * 2. Author archives → 301 home (site has no author pages)
 * ------------------------------------------------------------------------- */
function prolex_blf_redirect_author() {
	if ( is_admin() ) return;
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( $uri && preg_match( '#^/author/#i', $uri ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'prolex_blf_redirect_author', 1 );

/* Remove author URLs from anywhere WordPress emits them. */
add_filter( 'author_link', function() { return home_url( '/' ); } );

/* Hide users sub-sitemap so /author/ slugs stop appearing in wp-sitemap.xml. */
add_filter( 'wp_sitemaps_add_provider', function( $provider, $name ) {
	if ( 'users' === $name ) return false;
	return $provider;
}, 10, 2 );

/* ---------------------------------------------------------------------------
 * 3. Cloudflare /cdn-cgi/l/email-protection no-JS fallback → contact page
 * ------------------------------------------------------------------------- */
function prolex_blf_redirect_cf_email() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( $uri && stripos( $uri, '/cdn-cgi/l/email-protection' ) === 0 ) {
		wp_safe_redirect( home_url( '/contact/' ), 302 );
		exit;
	}
}
add_action( 'init', 'prolex_blf_redirect_cf_email', 1 );

/* ---------------------------------------------------------------------------
 * 4. Universal soft-404 → safe redirects for common typos / trailing /index
 * ------------------------------------------------------------------------- */
function prolex_blf_soft_redirects() {
	if ( ! is_404() ) return;
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( (string) $_SERVER['REQUEST_URI'] ) : '';
	if ( ! $uri ) return;
	$map = array(
		'/home/'                   => '/',
		'/home'                    => '/',
		'/index.php'               => '/',
		'/index.html'              => '/',
		'/products/'               => '/shop/',
		'/product/'                => '/shop/',
		'/services'                => '/services/',
		'/service/'                => '/services/',
		'/blogs/'                  => '/blog/',
		'/blogs'                   => '/blog/',
		'/contact-us/'             => '/contact/',
		'/contact-us'              => '/contact/',
		'/about-us/'               => '/about/',
		'/about-us'                => '/about/',
		'/terms/'                  => '/terms-conditions/',
		'/terms'                   => '/terms-conditions/',
		'/privacy/'                => '/privacy-policy/',
		'/refund/'                 => '/refund-policy/',
		// v3.9.78 — Legacy product slug aliases (old links / external backlinks).
		'/product/powerpack-elements-for-elementor/'  => '/product/power-pack-elements/',
		'/product/powerpack-elements-for-elementor'   => '/product/power-pack-elements/',
		'/product/powerpack-elements/'                => '/product/power-pack-elements/',
		'/product/powerpack-elements'                 => '/product/power-pack-elements/',
	);
	/**
	 * Filter: prolex_blf_soft_redirect_map
	 * Site owner / child theme can add more legacy → canonical path pairs.
	 *   add_filter( 'prolex_blf_soft_redirect_map', function( $m ) {
	 *       $m['/old-slug/'] = '/new-slug/'; return $m;
	 *   } );
	 */
	$map = apply_filters( 'prolex_blf_soft_redirect_map', $map );
	$path = (string) parse_url( $uri, PHP_URL_PATH );
	$path = rawurldecode( $path );
	$path = preg_replace( '#/{2,}#', '/', $path );
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'prolex_blf_soft_redirects', 5 );
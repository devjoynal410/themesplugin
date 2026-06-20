<?php
/**
 * Category URL fallback — make /category/<slug>/ serve product_cat archive
 * when the slug doesn't exist as a standard post category but DOES exist
 * as a product_cat term (CPT prolex_product).
 *
 * Why: register_taxonomy('product_cat', …, ['rewrite' => ['slug' => 'category']])
 * shares /category/ with WP core post categories. Core's category rule wins
 * the rewrite match, so requests to product-only terms 404 by default.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Swap the matched query when /category/<slug>/ targets a product_cat-only term.
 * Runs early in the request lifecycle (parse_request) before WP_Query fires.
 */
add_filter( 'request', 'prolex_category_to_product_cat_fallback' );
function prolex_category_to_product_cat_fallback( $vars ) {
    if ( is_admin() ) return $vars;
    if ( empty( $vars['category_name'] ) ) return $vars;
    if ( ! taxonomy_exists( 'product_cat' ) ) return $vars;

    $slug = sanitize_title( $vars['category_name'] );
    if ( ! $slug ) return $vars;

    // Let WP handle the URL normally if a real post category exists with this slug.
    $post_cat = get_term_by( 'slug', $slug, 'category' );
    if ( $post_cat && ! is_wp_error( $post_cat ) ) return $vars;

    // Look up product_cat term.
    $prod_cat = get_term_by( 'slug', $slug, 'product_cat' );
    if ( ! $prod_cat || is_wp_error( $prod_cat ) ) return $vars;

    // Re-target as a product_cat taxonomy archive.
    unset( $vars['category_name'], $vars['name'] );
    $vars['product_cat'] = $slug;
    $vars['taxonomy']    = 'product_cat';
    $vars['term']        = $slug;
    return $vars;
}

/**
 * Help template hierarchy pick archive-prolex_product.php for /category/<slug>/.
 * Also ensures taxonomy template falls back to the CPT archive.
 */
add_filter( 'template_include', 'prolex_category_template_fallback', 20 );
function prolex_category_template_fallback( $template ) {
    if ( is_admin() ) return $template;
    if ( ! is_tax( 'product_cat' ) ) return $template;

    // Prefer a dedicated taxonomy template if present, else the CPT archive.
    $candidates = array(
        'taxonomy-product_cat-' . get_query_var( 'product_cat' ) . '.php',
        'taxonomy-product_cat.php',
        'archive-prolex_product.php',
    );
    foreach ( $candidates as $tpl ) {
        $found = locate_template( $tpl );
        if ( $found ) return $found;
    }
    return $template;
}

/**
 * Add explicit rewrite rules so /category/<product_cat_slug>/ (and paged variant)
 * match cleanly — supplements parse_request fallback for cache/SEO friendliness.
 */
add_action( 'init', 'prolex_register_category_fallback_rules', 20 );
function prolex_register_category_fallback_rules() {
    add_rewrite_rule(
        '^category/([^/]+)/page/?([0-9]{1,})/?$',
        'index.php?category_name=$matches[1]&paged=$matches[2]',
        'top'
    );
    add_rewrite_rule(
        '^category/([^/]+)/?$',
        'index.php?category_name=$matches[1]',
        'top'
    );
}

/**
 * Flush rules once after this file is first deployed.
 */
add_action( 'after_switch_theme', function () {
    if ( function_exists( 'flush_rewrite_rules' ) ) flush_rewrite_rules( false );
} );

/**
 * One-time flush guard — runs once per version bump.
 */
add_action( 'init', function () {
    $key = 'prolex_catfallback_flushed_v2';
    if ( ! get_option( $key ) ) {
        flush_rewrite_rules( false );
        update_option( $key, 1, false );
    }
}, 99 );

/**
 * Force 12 products per page on the prolex_product archive AND on any
 * product_cat taxonomy archive (including the /category/<slug>/ fallback).
 */
add_action( 'pre_get_posts', 'prolex_products_per_page' );
function prolex_products_per_page( $q ) {
    if ( is_admin() || ! $q->is_main_query() ) return;
    $is_product_archive = ( $q->is_post_type_archive( 'prolex_product' ) || $q->is_tax( 'product_cat' ) );
    if ( ! $is_product_archive ) return;
    $q->set( 'posts_per_page', 12 );
}

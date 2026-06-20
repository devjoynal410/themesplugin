<?php
/**
 * Enqueue scripts/styles — boilerplate-compatible entry.
 * @package Prolex
 */
if ( ! defined('ABSPATH') ) exit;

add_action('wp_enqueue_scripts', function () {
    $ver = defined('PROLEX_VERSION') ? PROLEX_VERSION : '1.0';
    $uri = get_template_directory_uri();
    $dir = get_template_directory();
    if ( file_exists( $dir . '/assets/css/responsive.css' ) ) {
        wp_enqueue_style('prolex-responsive', $uri . '/assets/css/responsive.css', array('prolex-main'), $ver);
    }
    if ( file_exists( $dir . '/assets/js/animations.js' ) ) {
        wp_enqueue_script('prolex-animations', $uri . '/assets/js/animations.js', array(), $ver, true);
    }
    if ( is_singular('prolex_product') && file_exists( $dir . '/assets/css/single-product.css' ) ) {
        wp_enqueue_style('prolex-single-product', $uri . '/assets/css/single-product.css', array('prolex-main'), $ver);
    }
}, 20);

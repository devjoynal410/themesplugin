<?php
/**
 * Unify blog author display name across the site.
 * Site owner can change via Customizer → Site Identity → "Blog Author Display Name".
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function prolex_blog_author_name() {
    $name = (string) get_theme_mod( 'prolex_blog_author_name', 'Themes Plugin' );
    return $name !== '' ? $name : 'Themes Plugin';
}

add_filter( 'the_author', function ( $name ) { return prolex_blog_author_name(); }, 99 );
add_filter( 'get_the_author_display_name', function ( $name ) { return prolex_blog_author_name(); }, 99 );
add_filter( 'author_link', function ( $link ) { return home_url( '/about/' ); }, 99 );

add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_setting( 'prolex_blog_author_name', array(
        'default'           => 'Themes Plugin',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_blog_author_name', array(
        'section'     => 'title_tagline',
        'label'       => __( 'Blog Author Display Name', 'prolex' ),
        'description' => __( 'সব ব্লগ পোস্টে এই নামটাই author হিসেবে দেখাবে — actual WP user account যাই হোক।', 'prolex' ),
        'type'        => 'text',
    ) );
} );

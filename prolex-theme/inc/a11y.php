<?php
/**
 * Prolex — Accessibility helpers (WCAG AA)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// 1. Auto-add alt fallback (uses image title; admin notice if missing)
add_filter( 'wp_get_attachment_image_attributes', function( $attr, $attachment ) {
    if ( empty( $attr['alt'] ) ) {
        $title = $attachment->post_title;
        $attr['alt'] = $title ? sanitize_text_field( $title ) : '';
    }
    return $attr;
}, 10, 2 );

// 2. Admin notice for posts with featured image missing alt
add_action( 'admin_notices', function() {
    global $post;
    if ( ! $post || ! is_admin() ) return;
    $screen = get_current_screen();
    if ( ! $screen || $screen->base !== 'post' ) return;
    $thumb_id = get_post_thumbnail_id( $post->ID );
    if ( $thumb_id && ! get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) {
        echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Accessibility:', 'prolex' ) . '</strong> ' .
             esc_html__( 'Featured image is missing alt text. Add it in Media Library for screen readers.', 'prolex' ) . '</p></div>';
    }
} );

// 3. Force lang="bn-BD" — site is primarily Bangla (overrides WP default en-US)
add_filter( 'language_attributes', function( $output ) {
    $output = preg_replace( '/\blang="[^"]*"/', 'lang="bn-BD"', $output );
    if ( strpos( $output, 'lang=' ) === false ) {
        $output .= ' lang="bn-BD"';
    }
    return $output;
}, 99 );

// 4. Add ARIA labels to nav menus
add_filter( 'wp_nav_menu_args', function( $args ) {
    if ( empty( $args['container_aria_label'] ) ) {
        $args['container_aria_label'] = ! empty( $args['theme_location'] )
            ? ucfirst( str_replace( '-', ' ', $args['theme_location'] ) ) . ' navigation'
            : 'Site navigation';
    }
    return $args;
} );

// 5. Skip-link target focusable
add_action( 'wp_footer', function() {
    echo '<script>document.addEventListener("click",function(e){var a=e.target.closest(".skip-link");if(a){var t=document.querySelector(a.getAttribute("href"));if(t){t.setAttribute("tabindex","-1");t.focus();}}});</script>';
}, 99 );

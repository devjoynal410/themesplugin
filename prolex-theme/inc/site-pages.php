<?php
/**
 * Themes Plugin Pixel Perfect — public page/link repair helpers.
 * Creates the core pages that the header/footer/reference-style links expect.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'prolex_upsert_public_page' ) ) {
    function prolex_upsert_public_page( $slug, $title, $template = '', $content = '' ) {
        $page = get_page_by_path( $slug, OBJECT, 'page' );
        $args = array(
            'post_title'   => $title,
            'post_name'    => $slug,
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_content' => $content,
            'post_author'  => get_current_user_id() ?: 1,
        );

        if ( $page ) {
            $args['ID'] = $page->ID;
            if ( trim( wp_strip_all_tags( $page->post_content ) ) !== '' ) {
                unset( $args['post_content'] );
            }
            $page_id = wp_update_post( $args, true );
        } else {
            $page_id = wp_insert_post( $args, true );
        }

        if ( ! is_wp_error( $page_id ) && $page_id && $template ) {
            update_post_meta( $page_id, '_wp_page_template', $template );
        }
    }
}

if ( ! function_exists( 'prolex_repair_public_pages' ) ) {
    function prolex_repair_public_pages() {
        $pages = array(
            'blog'             => array( 'Blog', 'page-blog.php', '' ),
            'about'            => array( 'About Us', 'page-templates/page-about.php', '' ),
            'contact'          => array( 'Contact', 'page-templates/page-contact.php', '' ),
            'themes'           => array( 'Themes', 'page-themes.php', 'আমাদের প্রিমিয়াম WordPress theme কালেকশন।' ),
            'plugins'          => array( 'Plugins', 'page-plugins.php', 'আমাদের প্রিমিয়াম WordPress plugin কালেকশন।' ),
            'cart'             => array( 'Cart', 'page-cart.php', '' ),
            'account'          => array( 'My Account', 'page-account.php',  '' ),
            'checkout'         => array( 'Checkout',   'page-checkout.php', '' ),
            'refund-policy'    => array( 'Refund Policy', 'page-templates/page-refund-policy.php', '' ),
            'privacy-policy'   => array( 'Privacy Policy', 'page-privacy-policy.php', function_exists( 'prolex_default_privacy_policy' ) ? prolex_default_privacy_policy() : '' ),
            'terms-conditions' => array( 'Terms & Conditions', 'page-terms-conditions.php', function_exists( 'prolex_default_terms_conditions' ) ? prolex_default_terms_conditions() : '' ),
            'services'         => array( 'Services', 'page-services.php', '' ),
            'faq'              => array( 'FAQ', 'page-templates/page-faq.php', '' ),
        );

        foreach ( $pages as $slug => $page ) {
            prolex_upsert_public_page( $slug, $page[0], $page[1], $page[2] );
        }

        $blog = get_page_by_path( 'blog', OBJECT, 'page' );
        if ( false && $blog ) { // v3.13.28: seed child guides disabled — archive now shows real posts only
            $posts = array(
                'best-wordpress-themes-2026' => 'Best WordPress Themes 2026',
                'elementor-vs-gutenberg'     => 'Elementor vs Gutenberg',
                'wp-rocket-setup-guide'      => 'WP Rocket Setup Guide',
            );
            foreach ( $posts as $slug => $title ) {
                $seed = function_exists( 'prolex_blog_post_seed' ) ? prolex_blog_post_seed( $slug ) : null;
                $existing = get_page_by_path( 'blog/' . $slug, OBJECT, 'page' );
                $args = array(
                    'post_title'   => $seed && ! empty( $seed['title'] ) ? $seed['title'] : $title,
                    'post_name'    => $slug,
                    'post_parent'  => $blog->ID,
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                    'post_excerpt' => $seed && ! empty( $seed['excerpt'] ) ? $seed['excerpt'] : '',
                    'post_content' => $seed && ! empty( $seed['content'] ) ? $seed['content'] : 'WordPress ওয়েবসাইট দ্রুত, নিরাপদ এবং প্রফেশনাল রাখতে এই গাইডটি তৈরি করা হয়েছে।',
                    'post_author'  => get_current_user_id() ?: 1,
                );
                if ( $existing ) {
                    // Only re-upsert when the seed version bumps — so user edits aren't blown away on every theme update
                    $current_v = (int) get_post_meta( $existing->ID, '_prolex_seed_v', true );
                    $new_v     = $seed ? (int) $seed['seed_v'] : 0;
                    if ( $seed && $new_v > $current_v ) {
                        $args['ID'] = $existing->ID;
                        wp_update_post( $args );
                        update_post_meta( $existing->ID, '_prolex_seed_v', $new_v );
                        update_post_meta( $existing->ID, '_wp_page_template', 'page-templates/blog-post.php' );
                        if ( $seed && ! empty( $seed['faq'] ) ) {
                            update_post_meta( $existing->ID, '_prolex_faq_items', $seed['faq'] );
                        }
                    }
                    continue;
                }
                $new_id = wp_insert_post( $args );
                if ( $new_id && ! is_wp_error( $new_id ) ) {
                    if ( $seed ) {
                        update_post_meta( $new_id, '_prolex_seed_v', (int) $seed['seed_v'] );
                        update_post_meta( $new_id, '_wp_page_template', 'page-templates/blog-post.php' );
                        if ( ! empty( $seed['faq'] ) ) {
                            update_post_meta( $new_id, '_prolex_faq_items', $seed['faq'] );
                        }
                    }
                }
            }
        }

        if ( function_exists( 'flush_rewrite_rules' ) ) {
            flush_rewrite_rules( false );
        }
    }
}

add_action( 'after_switch_theme', 'prolex_repair_public_pages', 20 );

// v3.13.28 — one-shot trash of the three legacy seeded /blog/ child guide pages
// so they no longer pollute the archive. Safe: only runs once, only for the
// three known slugs that were auto-seeded by earlier theme versions.
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( get_option( 'prolex_blog_seed_cleanup_v3_13_28' ) === 'yes' ) return;
    $blog = get_page_by_path( 'blog', OBJECT, 'page' );
    if ( $blog ) {
        foreach ( array( 'best-wordpress-themes-2026', 'elementor-vs-gutenberg', 'wp-rocket-setup-guide' ) as $slug ) {
            $page = get_page_by_path( 'blog/' . $slug, OBJECT, 'page' );
            if ( $page && (int) $page->post_parent === (int) $blog->ID ) {
                wp_trash_post( $page->ID );
            }
        }
    }
    update_option( 'prolex_blog_seed_cleanup_v3_13_28', 'yes', true );
}, 10 );

// Re-run page/blog seeder when theme version bumps (auto-update flow).
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $stored = get_option( 'prolex_pages_seed_v', '' );
    $current = defined( 'PROLEX_VERSION' ) ? PROLEX_VERSION : '0';
    if ( $stored === $current ) return;
    prolex_repair_public_pages();
    update_option( 'prolex_pages_seed_v', $current );
}, 5 );

// Force WP Reading settings to "latest posts" so front-page.php renders on /.
if ( ! function_exists( 'prolex_force_front_page_template' ) ) {
    function prolex_force_front_page_template() {
        if ( get_option( 'show_on_front' ) !== 'posts' ) {
            update_option( 'show_on_front', 'posts' );
            update_option( 'page_on_front', 0 );
            update_option( 'page_for_posts', 0 );
        }
    }
}
add_action( 'after_switch_theme', 'prolex_force_front_page_template', 30 );
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( get_option( 'prolex_front_forced_v301' ) === 'yes' ) return;
    prolex_force_front_page_template();
    update_option( 'prolex_front_forced_v301', 'yes' );
} );

// Hard override: on the site root URL, always load the theme's front-page.php,
// regardless of Reading settings or page builder pages.
add_filter( 'template_include', function ( $template ) {
    // Never override real WP queries that have their own template (search, archive, feed, 404, etc.)
    if ( is_search() || is_archive() || is_singular() || is_404() || is_feed() || is_robots() || is_trackback() ) {
        return $template;
    }
    if ( ! empty( $_GET['s'] ) || ! empty( $_GET['p'] ) || ! empty( $_GET['page_id'] ) ) {
        return $template;
    }
    $path = trim( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ), '/' );
    if ( $path === '' ) {
        $front = locate_template( 'front-page.php' );
        if ( $front ) return $front;
    }
    return $template;
}, 99 );
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( get_option( 'prolex_public_pages_repaired_v308' ) === 'yes' ) return;
    prolex_repair_public_pages();
    update_option( 'prolex_public_pages_repaired_v308', 'yes' );
} );

// Frontend self-heal: if a core page 404s, auto-create it then redirect.
add_action( 'template_redirect', function () {
    if ( ! is_404() ) return;
    $path = trim( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ), '/' );
    $core = array( 'about', 'blog', 'contact', 'themes', 'plugins', 'cart', 'account', 'checkout', 'refund-policy', 'privacy-policy', 'terms-conditions', 'services' );
    if ( ! in_array( $path, $core, true ) ) return;
    prolex_repair_public_pages();
    $page = get_page_by_path( $path, OBJECT, 'page' );
    if ( $page ) {
        wp_safe_redirect( get_permalink( $page->ID ), 302 );
        exit;
    }
}, 1 );

/**
 * Legacy slug → canonical slug 301 map.
 * Single source of truth — used by both the early `init` redirect and the
 * 404 fallback. Add new entries here.
 */
if ( ! function_exists( 'prolex_legacy_slug_map' ) ) {
    function prolex_legacy_slug_map() {
        return array(
            'refound-policy'       => '/refund-policy/',
            'terms-and-conditions' => '/terms-conditions/',
            'terms-of-service'     => '/terms-conditions/',
            'terms-of-services'    => '/terms-conditions/',
            'tos'                  => '/terms-conditions/',
            'my-account-2'         => '/my-account/',
            'cart-2'               => '/cart/',
            'checkout-2'           => '/checkout/',
            'wishlist-2'           => '/wishlist/',
            'thank-you'            => '/account/',
            'my-orders'            => '/account/',
            'plugin-installation-policy' => '/refund-policy/',
        );
    }
}

/**
 * Run BEFORE WordPress canonical/old_slug/404 logic so legacy URLs always
 * 301 to the canonical page — even when the requested slug now belongs to a
 * deleted post (which would otherwise redirect to homepage via canonical).
 */
add_action( 'init', function () {
    if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) return;
    if ( ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return;
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
    if ( $uri === '' ) return;
    $path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
    if ( $path === '' ) return;
    $map = prolex_legacy_slug_map();
    if ( isset( $map[ $path ] ) ) {
        wp_safe_redirect( home_url( $map[ $path ] ), 301 );
        exit;
    }
}, 1 );

/**
 * Late fallback: catches WP rewrite shapes (trailing query args, etc.) that
 * survive the init check; also handles the legacy product_tag query map.
 */
add_action( 'template_redirect', function () {
    if ( isset( $_GET['product_tag'] ) ) {
        $tag = sanitize_key( wp_unslash( $_GET['product_tag'] ) );
        if ( in_array( $tag, array( 'theme', 'themes' ), true ) ) {
            wp_safe_redirect( home_url( '/themes/' ), 301 );
            exit;
        }
        if ( in_array( $tag, array( 'plugin', 'plugins' ), true ) ) {
            wp_safe_redirect( home_url( '/plugins/' ), 301 );
            exit;
        }
    }

    if ( ! is_404() ) return;
    $path = trim( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ), '/' );
    $map  = prolex_legacy_slug_map();
    if ( isset( $map[ $path ] ) ) {
        wp_safe_redirect( home_url( $map[ $path ] ), 301 );
        exit;
    }
}, 1 );
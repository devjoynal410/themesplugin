<?php
/**
 * Prolex Theme functions
 *
 * @package Prolex
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PROLEX_VERSION', '3.13.28');
define( 'PROLEX_DIR', get_template_directory() );
define( 'PROLEX_URI', get_template_directory_uri() );

/**
 * v3.10.4 — Address migration to "নালিতাবাড়ী, শেরপুর, ময়মনসিংহ"
 * and remove public email contact display. Runs once.
 */
add_action( 'admin_init', function () {
    if ( get_option( 'prolex_addr_migrate_v3104' ) !== 'done' ) {
        $new_addr = 'নালিতাবাড়ী, শেরপুর, ময়মনসিংহ';
        $old_addrs = array( 'Dhaka, Bangladesh', 'মিরপুর-১০, ঢাকা ১২১৬, বাংলাদেশ', 'ঢাকা, বাংলাদেশ', '' );
        foreach ( array( 'prolex_contact_address', 'prolex_footer_address' ) as $key ) {
            $cur = (string) get_theme_mod( $key, '' );
            if ( in_array( trim( $cur ), $old_addrs, true ) ) {
                set_theme_mod( $key, $new_addr );
            }
        }
        update_option( 'prolex_addr_migrate_v3104', 'done' );
    }
    if ( get_option( 'prolex_signame_migrate_v3105' ) !== 'done' ) {
        $cur = trim( (string) get_theme_mod( 'prolex_footer_sig_name', '' ) );
        if ( $cur === '' || $cur === 'জয়নাল হোসেন' ) {
            set_theme_mod( 'prolex_footer_sig_name', 'জয়নাল আবদীন' );
        }
        update_option( 'prolex_signame_migrate_v3105', 'done' );
    }
} );

/**
 * v3.8.7 one-shot cleanup — strip the legacy auto-generated caption
 * "… — অফিসিয়াল প্রোডাক্ট প্রিভিউ" / "… — ছবি N / M" that older versions
 * of the gallery bulk editor saved into attachment post_excerpt.
 * Runs once per site (option flag), safe & idempotent.
 */
add_action( 'admin_init', function () {
    if ( get_option( 'prolex_clean_legacy_captions_v1' ) === 'done' ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    global $wpdb;
    $needles = array( 'অফিসিয়াল প্রোডাক্ট প্রিভিউ', ' — ছবি ' );
    foreach ( $needles as $n ) {
        $like = '%' . $wpdb->esc_like( $n ) . '%';
        $ids  = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_excerpt LIKE %s",
            $like
        ) );
        foreach ( (array) $ids as $aid ) {
            wp_update_post( array( 'ID' => (int) $aid, 'post_excerpt' => '' ) );
        }
    }
    update_option( 'prolex_clean_legacy_captions_v1', 'done', false );
} );

if ( ! function_exists( 'prolex_support_hours' ) ) {
    function prolex_support_hours( $format = 'full' ) {
        $defaults = array(
            'short' => 'সকাল ৮ টা – রাত ১০ টা',
            'line'  => 'সকাল ৮ টা রাত ১০ টা',
            'full'  => 'সকাল ৮ টা রাত ১০ টা',
        );
        $format = isset( $defaults[ $format ] ) ? $format : 'full';
        return get_theme_mod( 'prolex_support_hours_' . $format, $defaults[ $format ] );
    }
}

// One-time migration: clear stale support-hours customizer values so new defaults take effect.
add_action( 'after_setup_theme', function () {
    if ( get_option( 'prolex_support_hours_reset_v2' ) === 'done' ) { return; }
    foreach ( array( 'short', 'line', 'full' ) as $k ) {
        remove_theme_mod( 'prolex_support_hours_' . $k );
    }
    update_option( 'prolex_support_hours_reset_v2', 'done', false );
} );

/**
 * Fallback nav menu — used when admin hasn't assigned a Primary menu.
 */
if ( ! function_exists( 'prolex_default_menu' ) ) {
    function prolex_default_menu() {
        $items = prolex_build_dynamic_menu();
        if ( empty( $items ) ) {
            return;
        }
        $current_url = trailingslashit( ( is_ssl() ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . strtok( $_SERVER['REQUEST_URI'], '?' ) );
        echo '<ul id="primary-menu" class="menu nav-menu">';
        foreach ( $items as $item ) {
            $is_current = ! empty( $item['is_home'] )
                ? ( is_front_page() || is_home() )
                : ( trailingslashit( $item['url'] ) === $current_url );
            $current = $is_current ? ' current-menu-item' : '';
            $has_kids = ! empty( $item['children'] ) && is_array( $item['children'] );
            $kid_cls  = $has_kids ? ' menu-item-has-children pp-has-mega' : '';
            printf(
                '<li class="menu-item%s%s"><a href="%s">%s%s</a>',
                esc_attr( $current ),
                esc_attr( $kid_cls ),
                esc_url( $item['url'] ),
                esc_html( $item['label'] ),
                $has_kids ? ' <span class="pp-caret" aria-hidden="true">▾</span>' : ''
            );
            if ( $has_kids ) {
                echo '<ul class="sub-menu pp-mega">';
                foreach ( $item['children'] as $kid ) {
                    printf(
                        '<li class="menu-item"><a href="%s">%s%s</a></li>',
                        esc_url( $kid['url'] ),
                        esc_html( $kid['label'] ),
                        isset( $kid['count'] ) ? ' <small class="pp-mega__count">(' . esc_html( $kid['count'] ) . ')</small>' : ''
                    );
                }
                echo '</ul>';
            }
            echo '</li>';
        }
        echo '</ul>';
    }
}

/**
 * Dynamically build the fallback menu from existing pages/posts.
 *
 * Detection order (Option B — Shop-focused):
 *   Home → Themes → Plugins → Bundle/Offer → Blog → FAQ → Contact
 *
 * Only items whose target page actually exists are included. Labels respect
 * the WP page title (so admins can rename). Filterable via:
 *   - prolex_dynamic_menu_slugs : array of candidate slugs per item
 *   - prolex_dynamic_menu_items : final items array before render
 */
if ( ! function_exists( 'prolex_build_dynamic_menu' ) ) {
    function prolex_build_dynamic_menu() {
        // Cached structure (URL + label only — no per-request flags).
        $cache_key = 'prolex_dyn_menu_v3_' . get_locale();
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) {
            return apply_filters( 'prolex_dynamic_menu_items', $cached );
        }

        // Candidate slugs per logical menu item. First match wins.
        $slug_map = apply_filters( 'prolex_dynamic_menu_slugs', array(
            'themes'   => array( 'themes', 'wp-themes', 'theme' ),
            'plugins'  => array( 'plugins', 'wp-plugins', 'plugin' ),
            'bundle'   => array( 'bundle-offer', 'bundle', 'offer', 'offers', 'deals', 'combo' ),
            'faq'      => array( 'faq', 'faqs', 'questions' ),
            'contact'  => array( 'contact', 'contact-us', 'যোগাযোগ' ),
        ) );

        $items = array();

        // 1) Home — always present
        $items[] = array(
            'label'   => __( 'হোম', 'prolex' ),
            'url'     => home_url( '/' ),
            'is_home' => true,
        );

        // 2) Themes
        if ( $p = prolex_find_page( $slug_map['themes'] ) ) {
            $items[] = prolex_menu_item_from_page( $p );
        }

        // 3) Plugins
        if ( $p = prolex_find_page( $slug_map['plugins'] ) ) {
            $items[] = prolex_menu_item_from_page( $p );
        }

        // 3b) Shop — resolved via helper (real page → WC shop → /#products fallback).
        $items[] = array(
            'label' => __( 'শপ', 'prolex' ),
            'url'   => prolex_shop_url(),
        );

        // 3b-i) Categories submenu (mega menu) — auto from product_cat terms.
        if ( function_exists( 'prolex_get_product_categories' ) ) {
            $cats = prolex_get_product_categories( 12 );
            if ( ! empty( $cats ) ) {
                $children = array();
                foreach ( $cats as $c ) {
                    $children[] = array(
                        'label' => $c['name'],
                        'url'   => $c['url'],
                        'count' => $c['count'],
                    );
                }
                $items[] = array(
                    'label'    => __( 'ক্যাটাগরি', 'prolex' ),
                    'url'      => prolex_shop_url(),
                    'children' => $children,
                );
            }
        }

        // 4) Bundle / Offer (optional)
        if ( $p = prolex_find_page( $slug_map['bundle'] ) ) {
            $items[] = prolex_menu_item_from_page( $p );
        }

        // 5) Blog — only if site has any published posts OR a Posts page is set
        $posts_page_id = (int) get_option( 'page_for_posts' );
        $has_posts     = (int) wp_count_posts( 'post' )->publish > 0;
        if ( $posts_page_id ) {
            $items[] = array(
                'label'   => get_the_title( $posts_page_id ),
                'url'     => get_permalink( $posts_page_id ),
            );
        } elseif ( $has_posts ) {
            $blog_page = prolex_find_page( array( 'blog', 'news', 'articles' ) );
            $items[] = array(
                'label'   => $blog_page ? get_the_title( $blog_page ) : __( 'ব্লগ', 'prolex' ),
                'url'     => $blog_page ? get_permalink( $blog_page ) : home_url( '/blog/' ),
            );
        }

        // 6) FAQ
        if ( $p = prolex_find_page( $slug_map['faq'] ) ) {
            $items[] = prolex_menu_item_from_page( $p );
        }

        // 7) Contact
        if ( $p = prolex_find_page( $slug_map['contact'] ) ) {
            $items[] = prolex_menu_item_from_page( $p );
        }

        // Cache for 12 hours; invalidated automatically on page/post save (see prolex_flush_dynamic_menu).
        set_transient( $cache_key, $items, 12 * HOUR_IN_SECONDS );
        return apply_filters( 'prolex_dynamic_menu_items', $items );
    }
}

/**
 * Find the first existing published page from a list of candidate slugs.
 * Returns WP_Post or null.
 */
if ( ! function_exists( 'prolex_find_page' ) ) {
    function prolex_find_page( $slugs ) {
        foreach ( (array) $slugs as $slug ) {
            $page = get_page_by_path( $slug );
            if ( $page && 'publish' === $page->post_status ) {
                return $page;
            }
        }
        return null;
    }
}

/**
 * Build a menu item array from a WP_Post page object.
 */
if ( ! function_exists( 'prolex_menu_item_from_page' ) ) {
    function prolex_menu_item_from_page( $page ) {
        return array(
            'label'   => get_the_title( $page ),
            'url'     => get_permalink( $page ),
        );
    }
}

/**
 * Resolve a valid Shop URL: published 'shop'/'store' page → WooCommerce shop →
 * home page #products anchor. Guarantees a working link in header & footer.
 */
if ( ! function_exists( 'prolex_shop_url' ) ) {
    function prolex_shop_url() {
        if ( $p = prolex_find_page( array( 'shop', 'store' ) ) ) {
            return get_permalink( $p );
        }
        if ( function_exists( 'wc_get_page_id' ) ) {
            $id = (int) wc_get_page_id( 'shop' );
            if ( $id > 0 ) {
                $url = get_permalink( $id );
                if ( $url ) return $url;
            }
        }
        return home_url( '/#products' );
    }
}

/**
 * Resolve a valid Pricing URL: published 'pricing'/'price'/'plans' page →
 * homepage #pricing anchor → #products fallback.
 */
if ( ! function_exists( 'prolex_pricing_url' ) ) {
    function prolex_pricing_url() {
        if ( $p = prolex_find_page( array( 'pricing', 'price', 'plans' ) ) ) {
            return get_permalink( $p );
        }
        return home_url( '/#pricing' );
    }
}

/**
 * Resolve Themes / Plugins URLs the same way (page if exists, else anchor).
 */
if ( ! function_exists( 'prolex_themes_url' ) ) {
    function prolex_themes_url() {
        if ( $p = prolex_find_page( array( 'themes', 'wp-themes', 'theme' ) ) ) {
            return get_permalink( $p );
        }
        return home_url( '/#products' );
    }
}
if ( ! function_exists( 'prolex_plugins_url' ) ) {
    function prolex_plugins_url() {
        if ( $p = prolex_find_page( array( 'plugins', 'wp-plugins', 'plugin' ) ) ) {
            return get_permalink( $p );
        }
        return home_url( '/#products' );
    }
}

/**
 * Flush the dynamic-menu transient when site content/structure changes.
 * Covers: page create/edit/delete, posts page setting, permalink change,
 * theme switch, language change.
 */
if ( ! function_exists( 'prolex_flush_dynamic_menu' ) ) {
    function prolex_flush_dynamic_menu() {
        // Flush common locales; cheap and forward-compatible with WPML/Polylang.
        $locales = array_unique( array( get_locale(), 'en_US', 'bn_BD' ) );
        foreach ( $locales as $loc ) {
            delete_transient( 'prolex_dyn_menu_v2_' . $loc );
        }
    }
}
add_action( 'save_post_page',       'prolex_flush_dynamic_menu' );
add_action( 'save_post',            'prolex_flush_dynamic_menu' );
add_action( 'deleted_post',         'prolex_flush_dynamic_menu' );
add_action( 'switch_theme',         'prolex_flush_dynamic_menu' );
add_action( 'permalink_structure_changed', 'prolex_flush_dynamic_menu' );
add_action( 'update_option_page_for_posts', 'prolex_flush_dynamic_menu' );
add_action( 'update_option_show_on_front',  'prolex_flush_dynamic_menu' );

/**
 * Theme setup
 */
function prolex_setup() {
    load_theme_textdomain( 'prolex', PROLEX_DIR . '/languages' );

    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    set_post_thumbnail_size( 1200, 675, true ); // 16:9 default featured

    // Large + responsive featured image variants (sharp on retina + all breakpoints)
    add_image_size( 'prolex-featured-xl',     1920, 1080, true ); // hero / OG share
    add_image_size( 'prolex-featured-lg',     1536,  864, true ); // desktop wide
    add_image_size( 'prolex-featured-md',     1024,  576, true ); // tablet
    add_image_size( 'prolex-featured-sm',      768,  432, true ); // small tablet / large phone
    add_image_size( 'prolex-featured-card',    600,  338, true ); // grid card
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );
    add_theme_support( 'custom-logo', array(
        'height'      => 60,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ) );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'customize-selective-refresh-widgets' );

    register_nav_menus( array(
        'primary' => __( 'Primary Menu', 'prolex' ),
        'footer'  => __( 'Footer Menu', 'prolex' ),
        'cta'     => __( 'Header CTA (single link)', 'prolex' ),
    ) );
}
add_action( 'after_setup_theme', 'prolex_setup' );

/**
 * Expose the custom featured sizes in the media library picker.
 */
function prolex_image_size_names( $sizes ) {
    return array_merge( $sizes, array(
        'prolex-featured-xl'   => __( 'Featured XL (1920×1080)', 'prolex' ),
        'prolex-featured-lg'   => __( 'Featured Large (1536×864)', 'prolex' ),
        'prolex-featured-md'   => __( 'Featured Medium (1024×576)', 'prolex' ),
        'prolex-featured-sm'   => __( 'Featured Small (768×432)', 'prolex' ),
        'prolex-featured-card' => __( 'Featured Card (600×338)', 'prolex' ),
    ) );
}
add_filter( 'image_size_names_choose', 'prolex_image_size_names' );

/**
 * Tune the responsive srcset breakpoints emitted by WordPress so the
 * browser can pick a perfectly sized variant on every device.
 */
function prolex_max_srcset_width( $max ) {
    return 1920;
}
add_filter( 'max_srcset_image_width', 'prolex_max_srcset_width' );

/**
 * Default featured image sizes attribute for sharper rendering.
 * Targets the_post_thumbnail() output sitewide.
 */
function prolex_post_thumbnail_sizes_attr( $attr, $attachment, $size ) {
    if ( ! isset( $attr['sizes'] ) || empty( $attr['sizes'] ) ) {
        $attr['sizes'] = '(max-width: 600px) 100vw, (max-width: 1024px) 90vw, (max-width: 1536px) 80vw, 1200px';
    }
    if ( ! isset( $attr['loading'] ) ) {
        $attr['loading'] = 'lazy';
    }
    if ( ! isset( $attr['decoding'] ) ) {
        $attr['decoding'] = 'async';
    }
    return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'prolex_post_thumbnail_sizes_attr', 10, 3 );

/**
 * Preload the LCP featured image on singular posts/pages with srcset + sizes
 * so the browser can start fetching the right variant during HTML parse.
 */
function prolex_preload_singular_featured() {
    if ( ! is_singular() || ! has_post_thumbnail() ) { return; }
    $tid = get_post_thumbnail_id();
    if ( ! $tid ) { return; }
    $src    = wp_get_attachment_image_src( $tid, 'prolex-featured-xl' );
    $srcset = wp_get_attachment_image_srcset( $tid, 'prolex-featured-xl' );
    if ( empty( $src[0] ) ) { return; }
    $sizes = '(max-width: 600px) 100vw, (max-width: 1024px) 95vw, (max-width: 1280px) 80vw, 1200px';
    printf(
        '<link rel="preload" as="image" href="%s"%s imagesizes="%s" fetchpriority="high">' . "\n",
        esc_url( $src[0] ),
        $srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : '',
        esc_attr( $sizes )
    );
}
add_action( 'wp_head', 'prolex_preload_singular_featured', 1 );

/**
 * Mark the first 2 in-loop attachment images on archives as eager (above the
 * fold) and let the rest stay lazy. WP's auto-lazy filter doesn't know about
 * viewport order so we override per render-pass.
 */
function prolex_first_archive_image_eager( $attr, $attachment, $size ) {
    static $count = 0;
    if ( is_admin() || is_singular() ) { return $attr; }
    if ( ! in_the_loop() ) { return $attr; }
    $count++;
    if ( $count <= 2 ) {
        $attr['loading']       = 'eager';
        $attr['fetchpriority'] = 1 === $count ? 'high' : 'auto';
    }
    return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'prolex_first_archive_image_eager', 20, 3 );

/**
 * Tools → Regenerate Featured Sizes
 * Re-creates the new prolex-featured-* variants for all images already in the media library
 * (no extra plugin required). Batched 15 per request via meta-refresh.
 */
function prolex_regen_thumbs_menu() {
    add_management_page(
        __( 'Regenerate Featured Sizes', 'prolex' ),
        __( 'Regenerate Thumbs', 'prolex' ),
        'manage_options',
        'prolex-regen-thumbs',
        'prolex_regen_thumbs_page'
    );
}
add_action( 'admin_menu', 'prolex_regen_thumbs_menu' );

function prolex_regen_thumbs_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $batch  = 15;
    $offset = isset( $_GET['offset'] ) ? max( 0, intval( $_GET['offset'] ) ) : 0;
    $run    = isset( $_GET['run'] ) && '1' === $_GET['run'] && check_admin_referer( 'prolex_regen' );

    $counts = wp_count_attachments();
    $total  = 0;
    foreach ( (array) $counts as $k => $v ) {
        if ( is_string( $k ) && strpos( $k, 'image/' ) === 0 ) { $total += (int) $v; }
    }

    echo '<div class="wrap"><h1>' . esc_html__( 'Regenerate Featured Sizes', 'prolex' ) . '</h1>';

    if ( $run ) {
        if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $q = new WP_Query( array(
            'post_type'      => 'attachment',
            'post_mime_type' => 'image',
            'post_status'    => 'inherit',
            'posts_per_page' => $batch,
            'offset'         => $offset,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ) );
        $done = 0;
        foreach ( $q->posts as $id ) {
            $file = get_attached_file( $id );
            if ( $file && file_exists( $file ) ) {
                $meta = wp_generate_attachment_metadata( $id, $file );
                if ( ! is_wp_error( $meta ) ) { wp_update_attachment_metadata( $id, $meta ); }
                $done++;
            }
        }
        $next = $offset + $batch;
        if ( $q->found_posts > $next ) {
            $url = wp_nonce_url( admin_url( 'tools.php?page=prolex-regen-thumbs&run=1&offset=' . $next ), 'prolex_regen' );
            echo '<p>' . sprintf( esc_html__( 'Processed %1$d of %2$d. Continuing…', 'prolex' ), $next, intval( $q->found_posts ) ) . '</p>';
            echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Continue now', 'prolex' ) . '</a></p>';
            echo '<meta http-equiv="refresh" content="1;url=' . esc_url( $url ) . '">';
        } else {
            echo '<div class="notice notice-success"><p>' . esc_html__( '✅ All featured image sizes regenerated successfully.', 'prolex' ) . '</p></div>';
            echo '<p><a class="button" href="' . esc_url( admin_url( 'tools.php?page=prolex-regen-thumbs' ) ) . '">' . esc_html__( 'Back', 'prolex' ) . '</a></p>';
        }
    } else {
        $url = wp_nonce_url( admin_url( 'tools.php?page=prolex-regen-thumbs&run=1&offset=0' ), 'prolex_regen' );
        echo '<p>' . esc_html__( 'Regenerates the new prolex-featured-xl/lg/md/sm/card variants for every image already in your media library. Safe to run multiple times.', 'prolex' ) . '</p>';
        echo '<p>' . sprintf( esc_html__( 'Approx. %d images to process.', 'prolex' ), intval( $total ) ) . '</p>';
        echo '<p><a class="button button-primary button-hero" href="' . esc_url( $url ) . '">' . esc_html__( '🚀 Start Regeneration', 'prolex' ) . '</a></p>';
    }
    echo '</div>';
}

/**
 * Content width
 */
function prolex_content_width() {
    $GLOBALS['content_width'] = apply_filters( 'prolex_content_width', 1200 );
}
add_action( 'after_setup_theme', 'prolex_content_width', 0 );

/**
 * Enqueue scripts & styles (minimal, performance-first)
 */
function prolex_scripts() {
    // Main stylesheet (theme info)
    wp_enqueue_style( 'prolex-style', get_stylesheet_uri(), array(), PROLEX_VERSION );
    wp_enqueue_style( 'prolex-utilities', PROLEX_URI . '/assets/css/utilities.css', array( 'prolex-style' ), PROLEX_VERSION );
    /*
     * v3.10.9 — Self-hosted Hind Siliguri (Bengali + Latin subsets).
     * Eliminates the Google Fonts request chain (CSS → 8 woff2 from
     * fonts.gstatic.com, ~950 ms LCP penalty). The @font-face declarations
     * are inlined inside prolex_inline_critical_css() so they apply with
     * the very first <style> tag (no extra request), and the LCP-critical
     * weight (400, Bengali subset) is preloaded via prolex_preload_fonts().
     * The 'prolex-fonts' handle is kept REGISTERED (false src) so any
     * downstream code that depends on it for ordering still works.
     */
    wp_register_style( 'prolex-fonts', false, array(), null );
    wp_enqueue_style( 'prolex-fonts' );
    // Real styles
    /* v3.5.81 — Cache-busting via filename: LiteSpeed Cache "Remove Query Strings"
     * strips ?ver= and Cloudflare then serves stale CSS for 10 years (max-age=315360000).
     * We embed filemtime into the filename itself so the URL changes every time the
     * file changes. A physical copy is created on first request and reused after.
     */
    $prolex_enqueue_versioned = function( $handle, $rel, $deps = array() ) {
        $src_path = PROLEX_DIR . $rel;
        if ( ! file_exists( $src_path ) ) {
            wp_enqueue_style( $handle, PROLEX_URI . $rel, $deps, PROLEX_VERSION );
            return;
        }
        $ts = filemtime( $src_path );
        $dot = strrpos( $rel, '.' );
        $versioned_rel = substr( $rel, 0, $dot ) . '.' . $ts . substr( $rel, $dot );
        $versioned_path = PROLEX_DIR . $versioned_rel;
        if ( ! file_exists( $versioned_path ) ) {
            @copy( $src_path, $versioned_path );
        }
        wp_enqueue_style( $handle, PROLEX_URI . $versioned_rel, $deps, null );
    };
    $prolex_enqueue_versioned( 'prolex-main', '/assets/css/main.css' );
    $prolex_enqueue_versioned( 'prolex-responsive', '/assets/css/responsive.css', array( 'prolex-main' ) );
    // v3.10.3 — Readability & image safety guarantee (loaded last to win cascade)
    $prolex_enqueue_versioned( 'prolex-readability', '/assets/css/readability.css', array( 'prolex-main', 'prolex-responsive' ) );
    // v3.11.1 — Polish layer (hero + global refinements). MUST be enqueued
    // last so it wins the cascade over main / responsive / readability.
    $prolex_enqueue_versioned( 'prolex-polish', '/assets/css/polish.css', array( 'prolex-main', 'prolex-responsive', 'prolex-readability' ) );

    // JS — defer for performance
    wp_enqueue_script( 'prolex-main', PROLEX_URI . '/assets/js/main.js', array(), PROLEX_VERSION, true );

    // FAQ accordion deep-links + copy-to-clipboard — only on the FAQ page
    if ( is_page( 'faq' ) ) {
        wp_enqueue_script( 'prolex-faq', PROLEX_URI . '/assets/js/faq.js', array(), PROLEX_VERSION, true );
    }

    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'prolex_scripts' );

/**
 * v3.9.42 — Critical-path CSS:
 *   1. Inline assets/css/critical.css inside <head> (early), so above-the-fold
 *      paints without waiting for the full ~150KB main.css to download.
 *   2. Convert prolex-main + prolex-responsive into async-loaded styles using
 *      the preload + onload="this.rel='stylesheet'" pattern, with a <noscript>
 *      fallback for non-JS clients.
 * Reduces render-blocking CSS bytes from ~160KB → ~3KB.
 */
if ( ! function_exists( 'prolex_inline_critical_css' ) ) {
    function prolex_inline_critical_css() {
        if ( is_admin() || is_feed() || is_embed() ) return;

        // v3.10.9 — Self-hosted Hind Siliguri @font-face (inlined, zero extra
        // HTTP request). Bengali subset is the LCP-critical one; latin subset
        // covers the brand-name + English UI bits. Each face uses the same
        // unicode-range Google Fonts ships, so the browser only downloads the
        // weight/subset it actually paints.
        $fonts_uri = PROLEX_URI . '/assets/fonts';
        $ff = '';
        $faces = array(
            // [weight, subset, file, unicode-range]
            array( 400, 'bengali', 'hind-siliguri-400-bn.woff2', 'U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1' ),
            array( 400, 'latin',   'hind-siliguri-400-lat.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
            array( 600, 'bengali', 'hind-siliguri-600-bn.woff2', 'U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1' ),
            array( 600, 'latin',   'hind-siliguri-600-lat.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
            array( 700, 'bengali', 'hind-siliguri-700-bn.woff2', 'U+0951-0952, U+0964-0965, U+0980-09FE, U+1CD0, U+1CD2, U+1CD5-1CD6, U+1CD8, U+1CE1, U+1CEA, U+1CED, U+1CF2, U+1CF5-1CF7, U+200C-200D, U+20B9, U+25CC, U+A8F1' ),
            array( 700, 'latin',   'hind-siliguri-700-lat.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
        );
        foreach ( $faces as $f ) {
            $ff .= "@font-face{font-family:'Hind Siliguri';font-style:normal;font-weight:{$f[0]};font-display:swap;src:url({$fonts_uri}/{$f[2]}) format('woff2');unicode-range:{$f[3]};}";
        }

        $path = PROLEX_DIR . '/assets/css/critical.css';
        $css  = '';
        if ( file_exists( $path ) ) {
            $css = (string) file_get_contents( $path );
        }
        // Strip comments and collapse whitespace for a smaller inline payload.
        $css = preg_replace( '#/\*[\s\S]*?\*/#', '', $css );
        $css = preg_replace( '/\s+/', ' ', $css );
        $css = str_replace( array( ' {', '{ ', ' }', '} ', ': ', '; ', ' ;' ), array( '{', '{', '}', '}', ':', ';', ';' ), $css );
        echo "<style id=\"prolex-critical\">" . $ff . $css . "</style>\n";
    }
}
add_action( 'wp_head', 'prolex_inline_critical_css', 2 );

/**
 * v3.10.9 — Preload the LCP-critical font file (Bengali 400). Browser starts
 * fetching the woff2 in parallel with the HTML, so the swap from fallback
 * to Hind Siliguri completes before paint on the median connection.
 */
if ( ! function_exists( 'prolex_preload_fonts' ) ) {
    function prolex_preload_fonts() {
        if ( is_admin() || is_feed() || is_embed() ) return;
        $fonts_uri = PROLEX_URI . '/assets/fonts';
        echo "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"{$fonts_uri}/hind-siliguri-400-bn.woff2\">\n";
        echo "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"{$fonts_uri}/hind-siliguri-600-bn.woff2\">\n";
        echo "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" crossorigin href=\"{$fonts_uri}/hind-siliguri-700-bn.woff2\">\n";
    }
}
add_action( 'wp_head', 'prolex_preload_fonts', 1 );

/**
 * v3.10.51 — Preconnect to Cloudflare Insights (beacon.min.js loads after
 * page render but PSI flags the connection setup as a candidate). Tiny
 * <head> footprint, lets the browser warm up the TCP/TLS handshake while
 * critical CSS is parsing.
 */
if ( ! function_exists( 'prolex_preconnect_perf_origins' ) ) {
    function prolex_preconnect_perf_origins() {
        if ( is_admin() || is_feed() ) return;
        echo "<link rel=\"preconnect\" href=\"https://static.cloudflareinsights.com\" crossorigin>\n";
        echo "<link rel=\"dns-prefetch\" href=\"https://static.cloudflareinsights.com\">\n";
    }
}
add_action( 'wp_head', 'prolex_preconnect_perf_origins', 1 );

if ( ! function_exists( 'prolex_async_main_css' ) ) {
    function prolex_async_main_css( $tag, $handle, $href, $media ) {
        if ( is_admin() ) return $tag;
        /*
         * v3.10.7 — CSP-safe async CSS loader. Converts non-critical
         * stylesheets to media="print" + data-prolex-async marker and a
         * <noscript> fallback. A nonced inline <script> (printed by
         * prolex_async_css_swap_script at wp_head 999) flips media back to
         * "all" on the link's load event using addEventListener — so the
         * browser does NOT render-block on these sheets but they still
         * apply once downloaded. Above-the-fold remains correct because
         * critical.css is inlined synchronously in <head>.
         *
         * Saves ~2.5s render-blocking budget in PageSpeed Insights.
         */
        $async_handles = apply_filters( 'prolex_async_css_handles', array(
            'prolex-main',
            'prolex-responsive',
            'prolex-readability',
            'prolex-utilities',
            'prolex-floating-cart',
            'epbd-header-glass',
            'epbd-child-global',
        ) );
        if ( ! in_array( $handle, $async_handles, true ) ) return $tag;

        // Build a <noscript> fallback that preserves the original sync link.
        $noscript = '<noscript>' . $tag . '</noscript>';

        // Flip media to "print" so the browser does not block render on it.
        if ( preg_match( "/\smedia\s*=\s*['\"][^'\"]*['\"]/", $tag ) ) {
            $tag = preg_replace( "/\smedia\s*=\s*['\"][^'\"]*['\"]/", " media='print'", $tag, 1 );
        } else {
            $tag = str_replace( '<link ', "<link media='print' ", $tag );
        }
        // Mark so the swap script can find it (also set onload via JS not attr).
        if ( false === strpos( $tag, 'data-prolex-async' ) ) {
            $tag = str_replace( '<link ', "<link data-prolex-async='1' ", $tag );
        }
        return $tag . $noscript;
    }
}
add_filter( 'style_loader_tag', 'prolex_async_main_css', 10, 4 );

/**
 * v3.10.7 — CSP-safe media-swap script for prolex_async_main_css().
 * Emits a nonced inline <script> at the END of <head> that registers a
 * load listener on every <link data-prolex-async> tag. CSP nonce comes
 * from prolex_csp_nonce() so it is allowed even under strict
 * script-src 'nonce-...' 'strict-dynamic' policy.
 */
if ( ! function_exists( 'prolex_async_css_swap_script' ) ) {
    function prolex_async_css_swap_script() {
        if ( is_admin() || is_feed() || is_embed() ) return;
        $nonce_attr = '';
        if ( function_exists( 'prolex_csp_nonce' ) ) {
            $nonce = prolex_csp_nonce();
            if ( $nonce ) {
                $nonce_attr = " nonce=\"" . esc_attr( $nonce ) . "\"";
            }
        }
        $js = "(function(){function s(l){l.media='all';}var L=document.querySelectorAll('link[data-prolex-async]');for(var i=0;i<L.length;i++){var l=L[i];if(l.sheet){s(l);}else{l.addEventListener('load',function(e){s(e.target);});}}})();";
        echo "<script" . $nonce_attr . ">" . $js . "</script>\n";
    }
}
add_action( 'wp_head', 'prolex_async_css_swap_script', 999 );

/**
 * v3.13.14 — Secure-badge row sizing/spacing inline CSS from Customizer.
 * Guarantees the 5 badges always sit in one row by letting the site owner
 * tune gap, padding, icon/font sizes per breakpoint without code edits.
 */
function prolex_secure_sizing_inline_css() {
    $g_d   = absint( get_theme_mod( 'prolex_secure_gap_desktop',   10 ) );
    $g_m   = absint( get_theme_mod( 'prolex_secure_gap_mobile',     6 ) );
    $py_d  = absint( get_theme_mod( 'prolex_secure_pad_y_desktop', 10 ) );
    $px_d  = absint( get_theme_mod( 'prolex_secure_pad_x_desktop', 10 ) );
    $py_m  = absint( get_theme_mod( 'prolex_secure_pad_y_mobile',   8 ) );
    $px_m  = absint( get_theme_mod( 'prolex_secure_pad_x_mobile',   6 ) );
    $ic_d  = absint( get_theme_mod( 'prolex_secure_icon_desktop',  30 ) );
    $ic_m  = absint( get_theme_mod( 'prolex_secure_icon_mobile',   24 ) );
    $tt_d  = absint( get_theme_mod( 'prolex_secure_title_desktop', 12 ) );
    $tt_m  = absint( get_theme_mod( 'prolex_secure_title_mobile',  10 ) );
    $st_d  = absint( get_theme_mod( 'prolex_secure_sub_desktop',   10 ) );
    $st_m  = absint( get_theme_mod( 'prolex_secure_sub_mobile',     9 ) );
    $rp_y  = absint( get_theme_mod( 'prolex_secure_row_pad_y',     18 ) );
    $rp_x  = absint( get_theme_mod( 'prolex_secure_row_pad_x',     12 ) );
    $hide  = (bool) get_theme_mod( 'prolex_secure_hide_sub_smallmob', true );
    $smallmob = get_theme_mod( 'prolex_secure_smallmob_mode', 'carousel' );
    $card_w   = absint( get_theme_mod( 'prolex_secure_carousel_card_w', 180 ) );
    if ( $card_w < 120 ) { $card_w = 120; }

    $bkash_w_d = (int) round( $ic_d * 1.47 );
    $bkash_h_d = (int) round( $ic_d * 0.93 );
    $bkash_w_m = (int) round( $ic_m * 1.5 );
    $bkash_h_m = (int) round( $ic_m * 0.92 );

    $css  = '.epbd-foot .ph-footer__secure{display:grid!important;grid-template-columns:repeat(5,minmax(0,1fr))!important;gap:' . $g_d . 'px!important;padding:' . $rp_y . 'px ' . $rp_x . 'px!important;align-items:stretch!important}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge{display:flex!important;flex-direction:column!important;align-items:flex-start!important;gap:6px!important;padding:' . $py_d . 'px ' . $px_d . 'px!important;width:100%!important;min-width:0!important;margin:0!important}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__icon{flex:0 0 ' . $ic_d . 'px;width:' . $ic_d . 'px;height:' . $ic_d . 'px}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge--bkash .ph-secure-badge__icon--bkash{flex:0 0 ' . $bkash_w_d . 'px;width:' . $bkash_w_d . 'px;height:' . $bkash_h_d . 'px}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text strong{font-size:' . $tt_d . 'px}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text span{font-size:' . $st_d . 'px}';
    $css .= '@media (max-width:768px){';
    $css .= '.epbd-foot .ph-footer__secure{display:grid!important;grid-template-columns:repeat(5,minmax(0,1fr))!important;gap:' . $g_m . 'px!important;padding:' . max( 8, $rp_y - 6 ) . 'px ' . max( 6, $rp_x - 4 ) . 'px!important}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge{padding:' . $py_m . 'px ' . $px_m . 'px!important;gap:4px!important}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__icon{flex:0 0 ' . $ic_m . 'px;width:' . $ic_m . 'px;height:' . $ic_m . 'px}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge--bkash .ph-secure-badge__icon--bkash{flex:0 0 ' . $bkash_w_m . 'px;width:' . $bkash_w_m . 'px;height:' . $bkash_h_m . 'px}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text strong{font-size:' . $tt_m . 'px}';
    $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text span{font-size:' . $st_m . 'px}';
    $css .= '}';
    if ( $smallmob === 'carousel' ) {
        /* Wrapper + arrow defaults — arrows hidden by default, only visible inside carousel mode on ≤480px. */
        $css .= '.epbd-foot .ph-secure-wrap{position:relative}';
        $css .= '.epbd-foot .ph-secure-nav{display:none}';
        /* ≤480px: switch to horizontal scroll-snap carousel — text কাটবে না, পুরো subtitle দেখাবে। */
        $css .= '@media (max-width:480px){';
        $css .= '.epbd-foot .ph-footer__secure{display:flex!important;grid-template-columns:none!important;flex-wrap:nowrap!important;overflow-x:auto!important;overflow-y:hidden!important;scroll-snap-type:x mandatory!important;-webkit-overflow-scrolling:touch!important;scrollbar-width:thin!important;gap:10px!important;padding:14px 12px!important;scroll-padding-left:12px!important;mask-image:linear-gradient(90deg,transparent 0,#000 12px,#000 calc(100% - 24px),transparent 100%)!important;-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 12px,#000 calc(100% - 24px),transparent 100%)!important}';
        $css .= '.epbd-foot .ph-footer__secure::-webkit-scrollbar{height:4px}';
        $css .= '.epbd-foot .ph-footer__secure::-webkit-scrollbar-thumb{background:rgba(27,20,16,.25);border-radius:4px}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge{flex:0 0 ' . $card_w . 'px!important;width:' . $card_w . 'px!important;min-width:' . $card_w . 'px!important;scroll-snap-align:start!important;flex-direction:row!important;align-items:center!important;gap:10px!important;padding:12px 12px!important;min-height:60px!important}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__icon{flex:0 0 32px!important;width:32px!important;height:32px!important}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge--bkash .ph-secure-badge__icon--bkash{flex:0 0 48px!important;width:48px!important;height:30px!important}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge--bkash .ph-secure-badge__icon--bkash svg{width:42px;height:18px}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text{display:flex;flex-direction:column;min-width:0;flex:1 1 auto}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text strong{font-size:12px!important;line-height:1.2;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;display:block}';
        $css .= '.epbd-foot .ph-footer__secure .ph-secure-badge__text span{display:block!important;font-size:10px!important;line-height:1.25;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;color:#6b5a3a;margin-top:2px}';
        /* Arrow buttons */
        $css .= '.epbd-foot .ph-secure-nav{display:flex!important;align-items:center;justify-content:center;position:absolute;top:50%;transform:translateY(-50%);z-index:5;width:32px;height:32px;border-radius:999px;border:1px solid rgba(27,20,16,.12);background:#fff;color:#1b1410;font-size:14px;line-height:1;cursor:pointer;box-shadow:0 2px 8px rgba(27,20,16,.18);padding:0;-webkit-tap-highlight-color:transparent;transition:opacity .18s ease,transform .18s ease}';
        $css .= '.epbd-foot .ph-secure-nav:active{transform:translateY(-50%) scale(.94)}';
        $css .= '.epbd-foot .ph-secure-nav--prev{left:2px}';
        $css .= '.epbd-foot .ph-secure-nav--next{right:2px}';
        $css .= '.epbd-foot .ph-secure-nav[disabled],.epbd-foot .ph-secure-nav[aria-disabled="true"]{opacity:0;pointer-events:none}';
        $css .= '}';
    } elseif ( $hide ) {
        $css .= '@media (max-width:460px){.epbd-foot .ph-footer__secure{grid-template-columns:repeat(5,minmax(0,1fr))!important}.epbd-foot .ph-footer__secure .ph-secure-badge__text span{display:none!important}}';
    }
    echo "<style id='prolex-secure-sizing'>" . $css . "</style>\n";
}
add_action( 'wp_head', 'prolex_secure_sizing_inline_css', 20 );

/**
 * v3.13.17 — Prev/Next arrow controls for the mobile secure-badge carousel.
 * Scrolls by one card width; toggles aria-disabled at start/end.
 */
function prolex_secure_carousel_nav_js() {
    if ( 'carousel' !== get_theme_mod( 'prolex_secure_smallmob_mode', 'carousel' ) ) return;
    ?>
    <script id="prolex-secure-nav">
    (function(){
        var wrap=document.querySelector('[data-prolex-secure-wrap]');
        if(!wrap) return;
        var track=wrap.querySelector('.ph-footer__secure');
        var prev=wrap.querySelector('[data-prolex-secure-nav="prev"]');
        var next=wrap.querySelector('[data-prolex-secure-nav="next"]');
        if(!track||!prev||!next) return;
        function step(){
            var card=track.querySelector('.ph-secure-badge');
            var gap=parseFloat(getComputedStyle(track).columnGap||getComputedStyle(track).gap||'10')||10;
            return (card?card.getBoundingClientRect().width:180)+gap;
        }
        function sync(){
            var max=track.scrollWidth-track.clientWidth-1;
            prev.setAttribute('aria-disabled',track.scrollLeft<=2?'true':'false');
            next.setAttribute('aria-disabled',track.scrollLeft>=max?'true':'false');
            var active=window.matchMedia('(max-width:480px)').matches && track.scrollWidth>track.clientWidth+4;
            prev.style.display=active?'':'none';
            next.style.display=active?'':'none';
        }
        prev.addEventListener('click',function(){track.scrollBy({left:-step(),behavior:'smooth'});});
        next.addEventListener('click',function(){track.scrollBy({left:step(),behavior:'smooth'});});
        track.addEventListener('scroll',sync,{passive:true});
        window.addEventListener('resize',sync);
        sync();
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'prolex_secure_carousel_nav_js', 99 );

/**
 * v3.13.19 — WooCommerce price + amount string-এ ASCII digit → বাংলা সংখ্যা।
 * Cart / Checkout / Product / Mini-cart সব জায়গায় "1,000.00৳" → "১,০০০.০০৳"।
 * Separator/decimal/currency unchanged; শুধুমাত্র 0-9 → ০-৯।
 */
if ( ! function_exists( 'prolex_bn_digits_filter' ) ) {
    function prolex_bn_digits_filter( $value ) {
        if ( ! is_string( $value ) || $value === '' ) return $value;
        static $en = array('0','1','2','3','4','5','6','7','8','9');
        static $bn = array('০','১','২','৩','৪','৫','৬','৭','৮','৯');
        return str_replace( $en, $bn, $value );
    }
}
add_filter( 'formatted_woocommerce_price',              'prolex_bn_digits_filter', 99 );
add_filter( 'woocommerce_cart_item_subtotal',           'prolex_bn_digits_filter', 99 );
add_filter( 'woocommerce_cart_subtotal',                'prolex_bn_digits_filter', 99 );
add_filter( 'woocommerce_cart_totals_order_total_html', 'prolex_bn_digits_filter', 99 );

/**
 * v3.10.9 — Google Fonts preconnects removed. Fonts are now self-hosted
 * from the theme's own /assets/fonts/ directory, so no external origin
 * connection is needed; the LCP-critical face is preloaded directly.
 */


/**
 * Defer non-essential JS
 */
function prolex_defer_scripts( $tag, $handle ) {
    $defer = array( 'prolex-main' );
    if ( in_array( $handle, $defer, true ) ) {
        return str_replace( ' src', ' defer src', $tag );
    }
    return $tag;
}
add_filter( 'script_loader_tag', 'prolex_defer_scripts', 10, 2 );

/**
 * Remove emoji bloat for speed
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );

/**
 * Clean up wp_head
 */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );

/**
 * Widget areas
 */
function prolex_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Sidebar', 'prolex' ),
        'id'            => 'sidebar-1',
        'description'   => __( 'Main sidebar widgets', 'prolex' ),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ) );

    for ( $i = 1; $i <= 4; $i++ ) {
        register_sidebar( array(
            'name'          => sprintf( __( 'Footer %d', 'prolex' ), $i ),
            'id'            => 'footer-' . $i,
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget'  => '</section>',
            'before_title'  => '<h4 class="widget-title">',
            'after_title'   => '</h4>',
        ) );
    }
}
add_action( 'widgets_init', 'prolex_widgets_init' );

/**
 * Excerpt length & more
 */
function prolex_excerpt_length( $length ) { return 28; }
add_filter( 'excerpt_length', 'prolex_excerpt_length', 999 );

function prolex_excerpt_more( $more ) { return '…'; }
add_filter( 'excerpt_more', 'prolex_excerpt_more' );

/**
 * SAFE-MODE v3.5.20 — module manager + crash auto-disable.
 *
 * - Each inc/ file is loaded inside try/catch.
 * - A shutdown handler catches FATAL/PARSE errors during load and
 *   automatically marks the offending module as "crashed" so the next
 *   request loads without it (site stays up).
 * - Admin UI: Appearance → Themes Plugin Safe Mode — per-module enable/disable
 *   toggle, bulk actions, last-crash log, one-click reset.
 * - Diagnostic: ?epbd_diag=1 (text dump).
 */
add_filter( 'wp_lazy_loading_enabled', '__return_true' );

$GLOBALS['prolex_modules'] = array(
    'inc/customizer.php',
    'inc/nav-walker.php',
    'inc/security.php',
    'inc/a11y.php',
    'inc/css-telemetry.php',
    'inc/core-features.php',
    'inc/seo-perf.php',
    'inc/seo-product.php',
    'inc/layout-widths.php',
    'inc/image-perf.php',
    'inc/blog.php',
    'inc/post-thumb-fallback.php',
    'inc/legal-pages.php',
    'inc/site-pages.php',
    'inc/seed-product-overview-pages.php',
    'inc/store-credit.php',
    'inc/order-admin.php',
    'inc/seed-blog-content.php',
    'inc/shop.php',
    'inc/category-fallback.php',
    'inc/service-detail.php',
    'inc/api-connectors.php',
    'inc/wa-order.php',
    'inc/broken-link-fixes.php',
    'inc/author-display.php',
    'inc/coupons.php',
    'inc/admin-menu-autofix.php',
    'inc/unused-assets-scanner.php',
    'inc/acf.php',
    'inc/acf-page-content.php',
    'inc/products-admin-ui.php',
    'inc/share-preview.php',
    'inc/auto-updater.php',
    'inc/webhook.php',
    'inc/disable-frontend-edit.php',
    'inc/brand.php',
    'inc/products-data.php',
    'inc/products-extras.php',
    'inc/auto-content.php',
    'inc/account-checkout.php',
    'inc/email-verification.php',
    'inc/license-tracker.php',
    'inc/remove-legacy-pages.php',
    'inc/floating-cart.php',
    'inc/support-widgets.php',
    'inc/cro-boosters.php',
    'inc/epbd-csp-nonce-fixer.php',
    'inc/internal-links.php',
    'inc/theme-setup.php',
    'inc/enqueue-scripts.php',
    'inc/custom-post-types.php',
    'inc/gallery-meta-admin.php',
    'inc/problems-admin.php',
    'inc/problems-bulk-editor.php',
    'inc/stock-tracker.php',
);
$GLOBALS['prolex_modules'][] = 'inc/product-blog.php';

if ( ! function_exists( 'prolex_module_state' ) ) {
    function prolex_module_state() {
        $s = get_option( 'prolex_module_state', null );
        if ( ! is_array( $s ) ) { $s = array(); }
        return $s;
    }
    function prolex_module_status( $mod ) {
        $s = prolex_module_state();
        // Default: ENABLED (so once safe-mode is up, only crashed/explicit-off stay off).
        return isset( $s[ $mod ] ) ? $s[ $mod ] : 'on';
    }
    function prolex_module_set( $mod, $status ) {
        $s = prolex_module_state();
        $s[ $mod ] = $status;
        update_option( 'prolex_module_state', $s, false );
    }
}

$GLOBALS['prolex_load_errors']  = array();
$GLOBALS['prolex_loaded']       = array();
$GLOBALS['prolex_skipped']      = array();
$GLOBALS['prolex_loading_now']  = '';

// Shutdown handler — if a fatal happens during a module load, mark it crashed.
register_shutdown_function( function () {
    $err = error_get_last();
    if ( ! $err ) { return; }
    if ( ! in_array( (int) $err['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) ) { return; }
    $loading = (string) get_option( 'prolex_loading_now', '' );
    if ( ! $loading ) { return; }
    $s = get_option( 'prolex_module_state', array() );
    if ( ! is_array( $s ) ) { $s = array(); }
    $s[ $loading ] = 'crashed';
    update_option( 'prolex_module_state', $s, false );
    update_option( 'prolex_last_crash', array(
        'module' => $loading,
        'msg'    => $err['message'],
        'file'   => $err['file'],
        'line'   => (int) $err['line'],
        'time'   => time(),
    ), false );
    delete_option( 'prolex_loading_now' );
} );

if ( ! function_exists( 'prolex_safe_require' ) ) {
    function prolex_safe_require( $rel ) {
        $file = PROLEX_DIR . '/' . ltrim( $rel, '/' );
        if ( ! file_exists( $file ) ) {
            $GLOBALS['prolex_load_errors'][] = "MISSING: $rel";
            return;
        }
        // Mark which module we are about to load so the shutdown handler
        // can identify a crash even if a try/catch can't catch it (PARSE/COMPILE).
        update_option( 'prolex_loading_now', $rel, false );
        $GLOBALS['prolex_loading_now'] = $rel;
        try {
            require_once $file;
            $GLOBALS['prolex_loaded'][] = $rel;
        } catch ( \Throwable $e ) {
            $GLOBALS['prolex_load_errors'][] = sprintf(
                "THROWN in %s: %s in %s:%d",
                $rel, $e->getMessage(), $e->getFile(), $e->getLine()
            );
            prolex_module_set( $rel, 'crashed' );
        }
        // Cleared again at the end of the loop — see below.
    }
}

foreach ( $GLOBALS['prolex_modules'] as $m ) {
    $status = prolex_module_status( $m );
    if ( $status === 'off' || $status === 'crashed' ) {
        $GLOBALS['prolex_skipped'][ $m ] = $status;
        continue;
    }
    prolex_safe_require( $m );
}
// All loads complete — clear the "in-flight" marker so a later runtime
// fatal in some other code doesn't get mis-attributed.
delete_option( 'prolex_loading_now' );
$GLOBALS['prolex_loading_now'] = '';

/* ---------- Diagnostic endpoint ---------- */
add_action( 'init', function () {
    if ( ! isset( $_GET['epbd_diag'] ) ) { return; }
    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    echo "Themes Plugin diag — PROLEX_VERSION " . PROLEX_VERSION . "\n";
    echo "Loaded:  " . count( $GLOBALS['prolex_loaded'] ) . "\n";
    echo "Skipped: " . count( $GLOBALS['prolex_skipped'] ) . "\n";
    echo "Errors:  " . count( $GLOBALS['prolex_load_errors'] ) . "\n\n";
    foreach ( $GLOBALS['prolex_skipped'] as $m => $st ) { echo "[skip:$st] $m\n"; }
    foreach ( $GLOBALS['prolex_load_errors'] as $e ) { echo "[err] $e\n"; }
    $crash = get_option( 'prolex_last_crash', null );
    if ( $crash ) { echo "\nLast crash:\n" . print_r( $crash, true ); }
    $last = error_get_last();
    if ( $last ) { echo "\nLast PHP error:\n" . print_r( $last, true ); }
    exit;
}, 0 );

/* ---------- Admin UI: Appearance → Themes Plugin Safe Mode ---------- */
add_action( 'admin_menu', function () {
    add_theme_page(
        'Themes Plugin Safe Mode',
        'Themes Plugin Safe Mode',
        'switch_themes',
        'epbd-safemode',
        'prolex_safemode_admin_page'
    );
} );

function prolex_safemode_admin_page() {
    if ( ! current_user_can( 'switch_themes' ) ) { return; }
    $modules = $GLOBALS['prolex_modules'];
    $msg = '';

    if ( ! empty( $_POST['epbd_sm_action'] ) && check_admin_referer( 'epbd_safemode' ) ) {
        $action  = sanitize_text_field( wp_unslash( $_POST['epbd_sm_action'] ) );
        $state   = prolex_module_state();
        $touched = 0;
        if ( $action === 'save' ) {
            $on = isset( $_POST['mod'] ) && is_array( $_POST['mod'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['mod'] ) ) : array();
            foreach ( $modules as $m ) {
                $state[ $m ] = in_array( $m, $on, true ) ? 'on' : 'off';
                $touched++;
            }
        } elseif ( $action === 'enable_all' ) {
            foreach ( $modules as $m ) { $state[ $m ] = 'on'; $touched++; }
        } elseif ( $action === 'disable_all' ) {
            foreach ( $modules as $m ) { $state[ $m ] = 'off'; $touched++; }
        } elseif ( $action === 'enable_next' ) {
            $batch = max( 1, (int) ( $_POST['epbd_batch'] ?? 5 ) );
            foreach ( $modules as $m ) {
                $st = isset( $state[ $m ] ) ? $state[ $m ] : 'on';
                if ( $st === 'on' ) { continue; }
                $state[ $m ] = 'on';
                $touched++;
                if ( $touched >= $batch ) { break; }
            }
        } elseif ( $action === 'clear_crashes' ) {
            foreach ( $state as $k => $v ) {
                if ( $v === 'crashed' ) { $state[ $k ] = 'on'; $touched++; }
            }
            delete_option( 'prolex_last_crash' );
        }
        update_option( 'prolex_module_state', $state, false );
        $msg = '<div class="notice notice-success"><p>সেভ হয়েছে ('. (int) $touched .' module আপডেট) — সাইট রিফ্রেশ করে দেখুন।</p></div>';
    }

    $state    = prolex_module_state();
    $loaded   = $GLOBALS['prolex_loaded'];
    $skipped  = $GLOBALS['prolex_skipped'];
    $crash    = get_option( 'prolex_last_crash', null );

    echo '<div class="wrap"><h1>Themes Plugin Safe Mode</h1>';
    echo '<p>প্রতিটি inc/ মডিউল আলাদাভাবে অন/অফ করা যায়। কোনো মডিউল load-এ fatal করলে অটো-disabled হয়ে যাবে — সাইট 500-এ পড়বে না।</p>';
    echo $msg;

    echo '<p><strong>এই request-এ:</strong> '. count( $loaded ) .' loaded · '. count( $skipped ) .' skipped · '. count( $GLOBALS['prolex_load_errors'] ) .' errors</p>';

    if ( $crash ) {
        echo '<div class="notice notice-error"><p><strong>সর্বশেষ crash:</strong> <code>'. esc_html( $crash['module'] ) .'</code><br>'
            . esc_html( $crash['msg'] ) .'<br>'
            . '<small>'. esc_html( $crash['file'] ) .' : line '. (int) $crash['line']
            .' · '. esc_html( date_i18n( 'd M Y, h:i A', (int) ( $crash['time'] ?? 0 ) ) ) .'</small></p></div>';
    }

    // Bulk action bar
    echo '<form method="post" style="margin:14px 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center">';
    wp_nonce_field( 'epbd_safemode' );
    echo '<button class="button" name="epbd_sm_action" value="enable_all">সব এনাবল</button>';
    echo '<button class="button" name="epbd_sm_action" value="disable_all">সব ডিজাবল</button>';
    echo '<button class="button" name="epbd_sm_action" value="clear_crashes">crashed flag ক্লিয়ার</button>';
    echo '<span style="margin-left:14px">পরের <input type="number" name="epbd_batch" value="5" min="1" max="40" style="width:60px"> টা enable</span>';
    echo '<button class="button button-primary" name="epbd_sm_action" value="enable_next">Next ব্যাচ চালু</button>';
    echo '</form>';

    // Per-module table
    echo '<form method="post"><input type="hidden" name="epbd_sm_action" value="save">';
    wp_nonce_field( 'epbd_safemode' );
    echo '<table class="widefat striped" style="max-width:900px"><thead><tr>'
        .'<th style="width:60px">Enable</th><th>Module</th><th style="width:140px">Status</th><th>Notes</th>'
        .'</tr></thead><tbody>';
    foreach ( $modules as $m ) {
        $st     = isset( $state[ $m ] ) ? $state[ $m ] : 'on';
        $is_on  = ( $st === 'on' );
        $is_crash = ( $st === 'crashed' );
        $note   = '';
        if ( in_array( $m, $loaded, true ) )   { $note = '<span style="color:#16a34a">✓ এই request-এ loaded</span>'; }
        elseif ( isset( $skipped[ $m ] ) )      { $note = '<span style="color:#a16207">skipped ('. esc_html( $skipped[ $m ] ) .')</span>'; }
        $st_label = $is_crash ? '<span style="color:#dc2626;font-weight:600">CRASHED</span>'
                    : ( $is_on ? '<span style="color:#16a34a">on</span>' : '<span style="color:#64748b">off</span>' );
        echo '<tr>';
        echo '<td style="text-align:center"><input type="checkbox" name="mod[]" value="'. esc_attr( $m ) .'"'. checked( $is_on, true, false ) .'></td>';
        echo '<td><code>'. esc_html( $m ) .'</code></td>';
        echo '<td>'. $st_label .'</td>';
        echo '<td>'. $note .'</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    echo '<p style="margin-top:12px"><button class="button button-primary">চেকবক্স সেভ</button></p>';
    echo '</form>';

    echo '<h2 style="margin-top:30px">Recovery URL</h2>';
    echo '<p>সাইট আবার 500 হলে — কোনো ব্রাউজার থেকে এটায় হিট করলে সব মডিউল off হয়ে minimal safe-mode-এ চলে যাবে (অ্যাডমিন লগইন দরকার নাই):</p>';
    echo '<p><code>'. esc_url( home_url( '/?epbd_safemode_off=1&key=' . substr( wp_hash( 'epbd-safemode-off' ), 0, 12 ) ) ) .'</code></p>';
    echo '</div>';
}

/* ---------- Emergency: disable all modules via URL (no admin login needed) ---------- */
add_action( 'init', function () {
    if ( empty( $_GET['epbd_safemode_off'] ) ) { return; }
    $expected = substr( wp_hash( 'epbd-safemode-off' ), 0, 12 );
    if ( empty( $_GET['key'] ) || ! hash_equals( $expected, (string) $_GET['key'] ) ) { return; }
    $state = array();
    foreach ( $GLOBALS['prolex_modules'] as $m ) { $state[ $m ] = 'off'; }
    update_option( 'prolex_module_state', $state, false );
    delete_option( 'prolex_loading_now' );
    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    echo "All Themes Plugin modules disabled. Visit /wp-admin/themes.php?page=epbd-safemode to re-enable selectively.\n";
    exit;
}, 0 );

/* v3.1.0 — auto cache clear on theme switch/activation */
add_action('after_switch_theme', function(){
    delete_transient('prolex_update_remote');
    delete_site_transient('update_themes');
    delete_site_transient('theme_roots');
    wp_cache_flush();
});

/* v3.13.9 — On every theme version bump: purge object cache + all known page-cache plugins
 * + cache-bust client HTML via cookie/no-store for that one request, so visitors never see
 * stale markup (e.g. old "RCPT #TP-..." stamp) after an update. */
add_action( 'init', function () {
    $stored = get_option( 'prolex_last_version', '' );
    if ( $stored === PROLEX_VERSION ) {
        return;
    }

    // 1) Core object cache + theme/update transients
    if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }
    delete_transient( 'prolex_update_remote' );
    delete_site_transient( 'update_themes' );
    delete_site_transient( 'theme_roots' );

    // 2) Known page-cache plugins (each call is no-op if plugin absent)
    if ( function_exists( 'w3tc_pgcache_flush' ) )            { w3tc_pgcache_flush(); }
    if ( function_exists( 'w3tc_minify_flush' ) )             { w3tc_minify_flush(); }
    if ( function_exists( 'wp_cache_clear_cache' ) )          { wp_cache_clear_cache(); } // WP Super Cache
    if ( function_exists( 'rocket_clean_domain' ) )           { rocket_clean_domain(); }  // WP Rocket
    if ( function_exists( 'rocket_clean_minify' ) )           { rocket_clean_minify(); }
    if ( class_exists( 'LiteSpeed\\Purge' ) ) {
        do_action( 'litespeed_purge_all' );
    } elseif ( defined( 'LSCWP_V' ) ) {
        do_action( 'litespeed_purge_all' );
    }
    if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
        autoptimizeCache::clearall();
    }
    if ( function_exists( 'sg_cachepress_purge_cache' ) )     { sg_cachepress_purge_cache(); } // SiteGround
    if ( has_action( 'cloudflare_purge_everything' ) )         { do_action( 'cloudflare_purge_everything' ); }
    if ( function_exists( 'breeze_clear_all_cache' ) )         { breeze_clear_all_cache(); } // Cloudways Breeze
    if ( class_exists( 'WpFastestCache' ) ) {
        $wpfc = new WpFastestCache();
        if ( method_exists( $wpfc, 'deleteCache' ) ) { $wpfc->deleteCache( true ); }
    }

    // 3) Persist new version so flush runs only once per bump
    update_option( 'prolex_last_version', PROLEX_VERSION, true );
}, 1 );

/* v3.13.9 — Cache-busting headers on the FIRST visit after a version bump
 * (uses a short-lived cookie so we only no-store once per visitor per release). */
add_action( 'send_headers', function () {
    if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return;
    }
    $cookie = 'prolex_v';
    $seen   = isset( $_COOKIE[ $cookie ] ) ? (string) $_COOKIE[ $cookie ] : '';
    if ( $seen === PROLEX_VERSION ) {
        return;
    }
    // No-store this response so the user sees the fresh HTML, not stale CDN/browser copy.
    if ( ! headers_sent() ) {
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
        header( 'Pragma: no-cache', true );
        header( 'Expires: 0', true );
        // Cloudflare hint: skip edge cache for this response
        header( 'CDN-Cache-Control: no-store', true );
        header( 'Cloudflare-CDN-Cache-Control: no-store', true );
        // Set cookie so next visit caches normally
        $secure = is_ssl();
        setcookie( $cookie, PROLEX_VERSION, time() + 30 * DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, $secure, false );
    }
}, 1 );

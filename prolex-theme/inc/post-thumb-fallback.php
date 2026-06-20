<?php
/**
 * Featured-image fallback — when a post (or product) has no _thumbnail_id,
 * render a deterministic SVG cover with the post title + first category
 * so every card and single page shows a real image.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'prolex_fallback_supported_types' ) ) {
    function prolex_fallback_supported_types() {
        return apply_filters( 'prolex_fallback_thumb_types', array( 'post', 'prolex_product' ) );
    }
}

/**
 * Should this specific post receive a fallback featured image?
 * Covers: normal posts, prolex_products, AND blog pages built via
 * page-templates/blog-post.php (the seed creates "posts" as type=page).
 */
if ( ! function_exists( 'prolex_fallback_should_apply' ) ) {
    function prolex_fallback_should_apply( $post_id ) {
        $p = get_post( $post_id );
        if ( ! $p ) return false;
        if ( in_array( $p->post_type, prolex_fallback_supported_types(), true ) ) return true;
        if ( $p->post_type === 'page' ) {
            $tpl = get_page_template_slug( $p->ID );
            if ( $tpl === 'page-templates/blog-post.php' ) return true;
            // Children of the /blog/ parent page also count as blog posts.
            if ( $p->post_parent ) {
                $parent = get_post( $p->post_parent );
                if ( $parent && $parent->post_name === 'blog' ) return true;
            }
        }
        return false;
    }
}

/**
 * Canonical size table — single source of truth for width × height
 * across SVG generation, <img> intrinsic attrs, srcset, and sizes hint.
 * 16:9 for hero sizes, 4:3 for legacy thumbnail/medium so existing
 * card layouts keep their aspect ratio.
 */
if ( ! function_exists( 'prolex_fallback_size_table' ) ) {
    function prolex_fallback_size_table() {
        return apply_filters( 'prolex_fallback_size_table', array(
            'thumbnail'    => array( 400,  300 ),  // 4:3
            'medium'       => array( 600,  450 ),  // 4:3
            'medium_large' => array( 800,  600 ),  // 4:3
            'large'        => array( 1200, 675 ),  // 16:9
            'full'         => array( 1600, 900 ),  // 16:9
        ) );
    }
}

if ( ! function_exists( 'prolex_fallback_resolve_size' ) ) {
    function prolex_fallback_resolve_size( $size ) {
        $table = prolex_fallback_size_table();
        // Named WP size.
        if ( is_string( $size ) && isset( $table[ $size ] ) ) {
            return array( $size, $table[ $size ][0], $table[ $size ][1] );
        }
        // [width, height] explicit array.
        if ( is_array( $size ) && count( $size ) === 2 ) {
            return array( 'custom', (int) $size[0], (int) $size[1] );
        }
        return array( 'large', $table['large'][0], $table['large'][1] );
    }
}

if ( ! function_exists( 'prolex_fallback_thumb_svg' ) ) {
    function prolex_fallback_thumb_svg( $post_id, $size = 'large' ) {
        $title = get_the_title( $post_id );
        if ( ! $title ) $title = get_bloginfo( 'name' );

        $cat_name = '';
        $cats = get_the_category( $post_id );
        if ( $cats && ! empty( $cats[0]->name ) ) {
            $cat_name = $cats[0]->name;
        } else {
            $terms = get_the_terms( $post_id, 'product_cat' );
            if ( $terms && ! is_wp_error( $terms ) && ! empty( $terms[0]->name ) ) {
                $cat_name = $terms[0]->name;
            }
        }
        if ( ! $cat_name ) $cat_name = __( 'ব্লগ', 'prolex' );

        $palette = array(
            array( '#3b82f6', '#8b5cf6' ),
            array( '#ec4899', '#f97316' ),
            array( '#10b981', '#06b6d4' ),
            array( '#f59e0b', '#ef4444' ),
            array( '#6366f1', '#ec4899' ),
            array( '#0ea5e9', '#22c55e' ),
            array( '#a855f7', '#3b82f6' ),
            array( '#14b8a6', '#84cc16' ),
        );
        $i = abs( (int) $post_id ) % count( $palette );
        list( $c1, $c2 ) = $palette[ $i ];

        list( , $w, $h ) = prolex_fallback_resolve_size( $size );

        // Smaller crops: trim title harder so it fits without overflow.
        $words      = $w < 500 ? 4 : ( $w < 800 ? 6 : 9 );
        $title_disp = wp_trim_words( $title, $words, '…' );
        $title_safe = htmlspecialchars( $title_disp, ENT_QUOTES, 'UTF-8' );
        $cat_safe   = htmlspecialchars( $cat_name, ENT_QUOTES, 'UTF-8' );

        $cx = $w / 2;
        $cy = $h / 2;

        // Scale typography & decoration to crop size so output stays crisp
        // and readable at every srcset breakpoint.
        $scale       = $w / 1200; // baseline = 'large'
        $title_size  = max( 22, round( 54 * $scale ) );
        $cat_size    = max( 12, round( 26 * $scale ) );
        $title_y_off = round( 40 * $scale );
        $cat_y_off   = round( 30 * $scale );
        $circ_a_r    = round( 120 * $scale );
        $circ_b_r    = round( 160 * $scale );
        $circ_a_off  = round( 80 * $scale );
        $circ_b_off  = round( 60 * $scale );

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="xMidYMid slice" role="img" aria-label="' . $title_safe . '">';
        $svg .= '<defs><linearGradient id="g' . (int) $post_id . '" x1="0" y1="0" x2="1" y2="1">';
        $svg .= '<stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/>';
        $svg .= '</linearGradient></defs>';
        $svg .= '<rect width="' . $w . '" height="' . $h . '" fill="url(#g' . (int) $post_id . ')"/>';
        // Decorative circles — scaled to crop.
        $svg .= '<circle cx="' . ( $w - $circ_a_off ) . '" cy="' . $circ_a_off . '" r="' . $circ_a_r . '" fill="rgba(255,255,255,0.08)"/>';
        $svg .= '<circle cx="' . $circ_b_off . '" cy="' . ( $h - $circ_b_off ) . '" r="' . $circ_b_r . '" fill="rgba(0,0,0,0.08)"/>';
        $svg .= '<g fill="#ffffff" font-family="\'Hind Siliguri\',\'Noto Sans Bengali\',system-ui,-apple-system,Segoe UI,Roboto,sans-serif" text-anchor="middle">';
        $svg .= '<text x="' . $cx . '" y="' . ( $cy - $cat_y_off ) . '" font-size="' . $cat_size . '" font-weight="500" opacity="0.85" letter-spacing="2">' . mb_strtoupper( $cat_safe ) . '</text>';
        $svg .= '<text x="' . $cx . '" y="' . ( $cy + $title_y_off ) . '" font-size="' . $title_size . '" font-weight="700">' . $title_safe . '</text>';
        $svg .= '</g></svg>';
        return $svg;
    }
}

if ( ! function_exists( 'prolex_fallback_thumb_data_uri' ) ) {
    function prolex_fallback_thumb_data_uri( $post_id, $size = 'large' ) {
        // URL-encoded SVG is ~25% smaller than base64 for the same payload
        // and decodes faster in the browser — better LCP for fallback images.
        $svg = prolex_fallback_thumb_svg( $post_id, $size );
        return 'data:image/svg+xml;charset=utf-8,' . rawurlencode( $svg );
    }
}

if ( ! function_exists( 'prolex_fallback_default_sizes_attr' ) ) {
    function prolex_fallback_default_sizes_attr( $rendered_width ) {
        // Sensible default — overridable per call via $attr['sizes'].
        $w = (int) $rendered_width;
        return apply_filters(
            'prolex_fallback_sizes_attr',
            '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, ' . $w . 'px',
            $w
        );
    }
}

if ( ! function_exists( 'prolex_fallback_build_srcset' ) ) {
    /**
     * Build a srcset across all named sizes that match the rendered
     * aspect ratio — so the browser can pick the smallest crop that
     * still fills the slot at the user's DPR / viewport.
     */
    function prolex_fallback_build_srcset( $post_id, $rendered_w, $rendered_h ) {
        $aspect_target = $rendered_h > 0 ? round( $rendered_w / $rendered_h, 2 ) : 0;
        $candidates    = array();
        foreach ( prolex_fallback_size_table() as $name => $dim ) {
            $w = (int) $dim[0]; $h = (int) $dim[1];
            if ( $w <= 0 || $h <= 0 ) continue;
            $ar = round( $w / $h, 2 );
            if ( $aspect_target && abs( $ar - $aspect_target ) > 0.05 ) continue;
            $candidates[ $w ] = prolex_fallback_thumb_data_uri( $post_id, $name );
        }
        if ( empty( $candidates ) ) return '';
        ksort( $candidates );
        $parts = array();
        foreach ( $candidates as $w => $uri ) {
            $parts[] = $uri . ' ' . $w . 'w';
        }
        return implode( ', ', $parts );
    }
}

// Make has_post_thumbnail() report true so existing template guards display the image area.
add_filter( 'has_post_thumbnail', function ( $has, $post = null, $thumbnail_id = null ) {
    if ( $has ) return $has;
    $p = get_post( $post );
    if ( ! $p ) return $has;
    return prolex_fallback_should_apply( $p->ID );
}, 10, 3 );

// Inject a fallback <img> when no real thumbnail exists.
// Outputs srcset + sizes + explicit width/height for CLS prevention
// and DPR/viewport-aware delivery.
add_filter( 'post_thumbnail_html', function ( $html, $post_id, $thumbnail_id, $size, $attr ) {
    if ( ! empty( $html ) ) return $html;
    if ( ! prolex_fallback_should_apply( $post_id ) ) return $html;

    list( $size_key, $w, $h ) = prolex_fallback_resolve_size( $size );

    $src    = prolex_fallback_thumb_data_uri( $post_id, $size_key );
    $srcset = prolex_fallback_build_srcset( $post_id, $w, $h );
    $sizes  = isset( $attr['sizes'] ) && $attr['sizes'] !== ''
        ? $attr['sizes']
        : prolex_fallback_default_sizes_attr( $w );

    $title         = get_the_title( $post_id );
    $alt           = isset( $attr['alt'] ) && $attr['alt'] !== '' ? $attr['alt'] : $title;
    $loading       = isset( $attr['loading'] ) ? $attr['loading'] : 'lazy';
    $decoding      = isset( $attr['decoding'] ) ? $attr['decoding'] : 'async';
    $fetchpriority = isset( $attr['fetchpriority'] ) ? $attr['fetchpriority'] : '';
    $extra_class   = isset( $attr['class'] ) ? ' ' . $attr['class'] : '';
    $cls           = 'attachment-' . esc_attr( $size_key ) . ' size-' . esc_attr( $size_key ) . ' wp-post-image prolex-fallback-thumb' . $extra_class;

    $img  = '<img';
    $img .= ' src="'    . esc_attr( $src ) . '"';
    if ( $srcset ) {
        $img .= ' srcset="' . esc_attr( $srcset ) . '"';
        $img .= ' sizes="'  . esc_attr( $sizes ) . '"';
    }
    $img .= ' width="'  . (int) $w . '"';
    $img .= ' height="' . (int) $h . '"';
    $img .= ' alt="'      . esc_attr( $alt ) . '"';
    $img .= ' loading="'  . esc_attr( $loading ) . '"';
    $img .= ' decoding="' . esc_attr( $decoding ) . '"';
    if ( $fetchpriority ) $img .= ' fetchpriority="' . esc_attr( $fetchpriority ) . '"';
    $img .= ' class="'  . $cls . '"';
    $img .= ' />';
    return $img;
}, 10, 5 );

// Same fallback for get_the_post_thumbnail_url() calls (used by SEO / OG previews / dynamic product cards).
add_filter( 'post_thumbnail_url', function ( $url, $post_id, $size ) {
    if ( $url ) return $url;
    if ( ! prolex_fallback_should_apply( $post_id ) ) return $url;
    return prolex_fallback_thumb_data_uri( $post_id, is_string( $size ) ? $size : 'large' );
}, 10, 3 );

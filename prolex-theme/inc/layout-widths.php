<?php
/**
 * Prolex — Layout-width helper (v3.9.45)
 *
 * Single source of truth for the theme's grid breakpoints and container
 * widths, exposed as filterable PHP helpers so that every `sizes` /
 * `srcset` decision matches the actual CSS layout — and only has to be
 * updated in ONE place if the grid changes.
 *
 * Usage:
 *   echo wp_get_attachment_image( $id, 'large', false, array(
 *       'sizes' => prolex_layout_sizes( 'product_card' ),
 *   ) );
 *
 * Override anywhere (child theme, plugin):
 *   add_filter( 'prolex_layout_widths', function( $w ) {
 *       $w['container_max'] = 1280;          // new container width
 *       $w['breakpoints']['xl'] = 1360;       // new XL bp
 *       return $w;
 *   } );
 *   add_filter( 'prolex_layout_sizes_product_card', function( $sizes ) {
 *       return '(max-width: 600px) 100vw, 25vw';
 *   } );
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Canonical layout-width map. Mirrors the CSS in assets/css/main.css
 * (.pp-shop__grid, .post-grid, .ps-hero__grid, .layout sidebar 300px) and
 * assets/css/single-product.css (.ps-hero__thumbs).
 */
if ( ! function_exists( 'prolex_layout_widths' ) ) {
    function prolex_layout_widths() {
        static $cache = null;
        if ( $cache !== null ) return $cache;

        $widths = array(
            // Page container.
            'container_max'   => 1200, // px — .container max-width
            'container_pad'   => 16,   // px — left/right padding (each)

            // Breakpoints (px) — keep in sync with CSS @media queries.
            'breakpoints' => array(
                'sm' => 640,   // .pp-shop__grid → 2 cols, .post-grid → 2 cols
                'md' => 900,   // .ps-hero__grid collapses to 1 col
                'lg' => 960,   // .layout adds 300px sidebar
                'xl' => 1024,  // .pp-shop__grid → 3 cols
                'xxl'=> 1280,  // .pp-shop__grid → 4 cols, container locks
            ),

            // Per-grid metrics.
            'product_grid' => array(
                'gap'      => 20, // px — .pp-shop__grid gap
                'cols_sm'  => 2,  // ≥sm
                'cols_xl'  => 3,  // ≥xl
                'cols_xxl' => 4,  // ≥xxl
            ),
            'post_grid' => array(
                'gap'         => 22, // px — .post-grid gap
                'sidebar'     => 300, // px — .layout sidebar
                'sidebar_gap' => 28,  // px — .layout column gap
            ),
            'product_hero' => array(
                'gap'         => 48,  // px — .ps-hero__grid gap (1fr 1fr)
                'mobile_cap'  => 360, // px — .ps-hero__media max-width ≤md
            ),
            'product_thumb' => array(
                'size_sm' => 64, // px — .ps-hero__thumb ≤md
                'size_lg' => 88, // px — .ps-hero__thumb >md
            ),
        );

        $cache = apply_filters( 'prolex_layout_widths', $widths );
        return $cache;
    }
}

/**
 * Build a responsive `sizes` attribute for a known layout context.
 *
 * Supported contexts: 'product_card', 'post_card', 'hero_main',
 * 'hero_thumb', 'full', 'half'.
 *
 * Always passes through `prolex_layout_sizes_{context}` filter so a child
 * theme can override any single one without touching this file.
 */
if ( ! function_exists( 'prolex_layout_sizes' ) ) {
    function prolex_layout_sizes( $context = 'full' ) {
        $w  = prolex_layout_widths();
        $bp = $w['breakpoints'];
        $cpad2 = $w['container_pad'] * 2; // total horizontal padding

        switch ( $context ) {
            case 'product_card':
                $g  = $w['product_grid']['gap'];
                $c2 = $w['product_grid']['cols_sm'];
                $c3 = $w['product_grid']['cols_xl'];
                $c4 = $w['product_grid']['cols_xxl'];
                // ≥xxl: container locks at container_max, image col fixed.
                $fixed = (int) floor( ( $w['container_max'] - $cpad2 - ( $g * ( $c4 - 1 ) ) ) / $c4 );
                $sizes = sprintf(
                    '(max-width: %dpx) calc(100vw - %dpx),'
                    . ' (max-width: %dpx) calc((100vw - %dpx) / %d),'
                    . ' (max-width: %dpx) calc((100vw - %dpx) / %d),'
                    . ' %dpx',
                    $bp['sm'] - 1,  $cpad2,
                    $bp['xl'] - 1,  $cpad2 + $g * ( $c2 - 1 ), $c2,
                    $bp['xxl'] - 1, $cpad2 + $g * ( $c3 - 1 ), $c3,
                    $fixed
                );
                break;

            case 'post_card':
                $g   = $w['post_grid']['gap'];
                $sb  = $w['post_grid']['sidebar'];
                $sbg = $w['post_grid']['sidebar_gap'];
                // ≥xxl: container_max - cpad - sidebar - sbg, /2 cards.
                $fixed = (int) floor( ( $w['container_max'] - $cpad2 - $sb - $sbg - $g ) / 2 );
                $sizes = sprintf(
                    '(max-width: %dpx) calc(100vw - %dpx),'
                    . ' (max-width: %dpx) calc((100vw - %dpx) / 2),'
                    . ' (max-width: %dpx) calc((100vw - %dpx) / 2),'
                    . ' %dpx',
                    $bp['sm'] - 1,  $cpad2,
                    $bp['lg'] - 1,  $cpad2 + $g,
                    $w['container_max'] + $cpad2, $cpad2 + $sb + $sbg + $g,
                    $fixed
                );
                break;

            case 'hero_main':
                $g    = $w['product_hero']['gap'];
                $cap  = $w['product_hero']['mobile_cap'];
                $fixed = (int) floor( ( $w['container_max'] - $cpad2 - $g ) / 2 );
                $sizes = sprintf(
                    '(max-width: %dpx) min(calc(100vw - %dpx), %dpx),'
                    . ' (max-width: %dpx) calc((100vw - %dpx) / 2),'
                    . ' %dpx',
                    $bp['md'], $cpad2, $cap,
                    $w['container_max'] + $cpad2, $cpad2 + $g,
                    $fixed
                );
                break;

            case 'hero_thumb':
                $sizes = sprintf(
                    '(max-width: %dpx) %dpx, %dpx',
                    $bp['md'],
                    $w['product_thumb']['size_sm'],
                    $w['product_thumb']['size_lg']
                );
                break;

            case 'half':
                $sizes = sprintf( '(max-width: %dpx) 100vw, %dpx',
                    $bp['md'],
                    (int) floor( ( $w['container_max'] - $cpad2 ) / 2 )
                );
                break;

            case 'full':
            default:
                $sizes = sprintf( '(max-width: %dpx) 100vw, %dpx',
                    $w['container_max'] + $cpad2,
                    $w['container_max'] - $cpad2
                );
                break;
        }

        return apply_filters( 'prolex_layout_sizes_' . $context, $sizes, $w );
    }
}

/**
 * Convenience: get just a single breakpoint, in px.
 *   $sm = prolex_layout_bp( 'sm' );   // 640
 */
if ( ! function_exists( 'prolex_layout_bp' ) ) {
    function prolex_layout_bp( $key ) {
        $w = prolex_layout_widths();
        return isset( $w['breakpoints'][ $key ] ) ? (int) $w['breakpoints'][ $key ] : 0;
    }
}

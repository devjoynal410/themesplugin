<?php
/**
 * Prolex — Blog helpers (reading time, breadcrumb, share, related)
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Reading time in minutes (Bangla + English aware) */
function prolex_reading_time( $post_id = null ) {
    $post = get_post( $post_id );
    if ( ! $post ) return 1;
    $text = wp_strip_all_tags( $post->post_content );
    // count words (works for English) + count Bangla chars / 5 as a rough proxy
    $words = str_word_count( $text );
    if ( $words < 50 ) {
        $words = mb_strlen( $text, 'UTF-8' ) / 5;
    }
    return max( 1, (int) ceil( $words / 200 ) );
}

/** Simple breadcrumb */
function prolex_breadcrumb() {
    if ( is_front_page() ) return;
    echo '<nav class="breadcrumb" aria-label="Breadcrumb"><ol>';
    echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'prolex' ) . '</a></li>';
    if ( is_singular( 'post' ) ) {
        $cats = get_the_category();
        if ( $cats ) {
            $c = $cats[0];
            echo '<li><a href="' . esc_url( get_category_link( $c->term_id ) ) . '">' . esc_html( $c->name ) . '</a></li>';
        }
        echo '<li aria-current="page">' . esc_html( get_the_title() ) . '</li>';
    } elseif ( is_page() ) {
        echo '<li aria-current="page">' . esc_html( get_the_title() ) . '</li>';
    } elseif ( is_category() || is_tag() || is_author() || is_date() ) {
        echo '<li aria-current="page">' . wp_kses_post( get_the_archive_title() ) . '</li>';
    } elseif ( is_search() ) {
        echo '<li aria-current="page">' . esc_html__( 'Search', 'prolex' ) . '</li>';
    }
    echo '</ol></nav>';
}

/** Social share links */
function prolex_share_links() {
    $url   = rawurlencode( get_permalink() );
    $title = rawurlencode( get_the_title() );
    $links = array(
        'Facebook'  => "https://www.facebook.com/sharer/sharer.php?u={$url}",
        'X'         => "https://twitter.com/intent/tweet?url={$url}&text={$title}",
        'LinkedIn'  => "https://www.linkedin.com/sharing/share-offsite/?url={$url}",
        'WhatsApp'  => "https://api.whatsapp.com/send?text={$title}%20{$url}",
        'Telegram'  => "https://t.me/share/url?url={$url}&text={$title}",
    );
    echo '<div class="share-box" aria-label="' . esc_attr__( 'Share this post', 'prolex' ) . '">';
    echo '<span class="share-label">' . esc_html__( 'Share:', 'prolex' ) . '</span>';
    foreach ( $links as $name => $href ) {
        printf(
            '<a class="share-btn share-%1$s" href="%2$s" target="_blank" rel="noopener nofollow" aria-label="Share on %3$s">%3$s</a>',
            esc_attr( strtolower( $name ) ),
            esc_url( $href ),
            esc_html( $name )
        );
    }
    echo '</div>';
}

/** Related posts by category, fallback to recent */
function prolex_related_posts( $post_id = null, $limit = 3 ) {
    $post_id = $post_id ?: get_the_ID();
    $cats    = wp_get_post_categories( $post_id );
    $args = array(
        'post_type'           => 'post',
        'posts_per_page'      => $limit,
        'post__not_in'        => array( $post_id ),
        'ignore_sticky_posts' => true,
        'orderby'             => 'rand',
    );
    if ( ! empty( $cats ) ) $args['category__in'] = $cats;
    $q = new WP_Query( $args );
    if ( ! $q->have_posts() ) return;
    echo '<section class="related-posts" aria-label="' . esc_attr__( 'Related posts', 'prolex' ) . '">';
    echo '<h2 class="related-title">' . esc_html__( 'You might also like', 'prolex' ) . '</h2>';
    echo '<div class="post-grid">';
    while ( $q->have_posts() ) { $q->the_post();
        echo '<article class="post-card">';
        if ( has_post_thumbnail() ) {
            echo '<a class="post-thumb" href="' . esc_url( get_permalink() ) . '">' . get_the_post_thumbnail( null, 'prolex-featured-card', array(
                'loading'  => 'lazy',
                'decoding' => 'async',
                'sizes'    => '(max-width: 600px) 100vw, (max-width: 1024px) 33vw, 400px',
            ) ) . '</a>';
        }
        echo '<div class="post-body">';
        echo '<h3 class="post-title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';
        echo '<div class="post-meta">' . esc_html( get_the_date() ) . '</div>';
        echo '</div></article>';
    }
    wp_reset_postdata();
    echo '</div></section>';
}

/** Auto Table of Contents — inject before first H2 if post has 3+ H2/H3 */
function prolex_inject_toc( $content ) {
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) return $content;
    if ( ! preg_match_all( '/<h([23])([^>]*)>(.*?)<\/h\1>/i', $content, $m, PREG_SET_ORDER ) ) return $content;
    if ( count( $m ) < 3 ) return $content;

    $toc = '<nav class="toc" aria-label="Table of Contents"><div class="toc-title">' . esc_html__( 'Table of Contents', 'prolex' ) . '</div><ol>';
    foreach ( $m as $i => $h ) {
        $level = (int) $h[1];
        $text  = wp_strip_all_tags( $h[3] );
        $slug  = 'toc-' . sanitize_title( $text ) . '-' . $i;
        $toc  .= '<li class="toc-l' . $level . '"><a href="#' . esc_attr( $slug ) . '">' . esc_html( $text ) . '</a></li>';
        // add id to that heading occurrence
        $orig  = $h[0];
        $with  = '<h' . $h[1] . ' id="' . esc_attr( $slug ) . '"' . $h[2] . '>' . $h[3] . '</h' . $h[1] . '>';
        $pos   = strpos( $content, $orig );
        if ( $pos !== false ) $content = substr_replace( $content, $with, $pos, strlen( $orig ) );
    }
    $toc .= '</ol></nav>';

    // inject before first H2
    $content = preg_replace( '/<h2/i', $toc . '<h2', $content, 1 );
    return $content;
}
add_filter( 'the_content', 'prolex_inject_toc', 12 );

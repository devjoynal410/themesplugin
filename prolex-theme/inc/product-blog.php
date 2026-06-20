<?php
/**
 * Per-product SEO blog pages at /blog/<product-slug>/
 *
 * v3.10.41 — auto-generates a long-form, SEO-optimized blog article for every
 * prolex_product. All content is derived dynamically from the product post
 * (title, excerpt, features, problems, steps, FAQs, pricing tiers) — no
 * hard-coded copy per product. Emits Article + FAQPage + BreadcrumbList
 * JSON-LD, self-referencing canonical, OG/Twitter cards, and a TOC.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Rewrite rule: /blog/<slug>/ ---------- */
add_action( 'init', function () {
    add_rewrite_rule( '^blog/([^/]+)/?$', 'index.php?prolex_blog=$matches[1]', 'top' );
}, 9 );

add_filter( 'query_vars', function ( $vars ) {
    $vars[] = 'prolex_blog';
    return $vars;
} );

/* ---------- Flush rules once per theme version ---------- */
add_action( 'init', function () {
    $opt = 'prolex_blog_rules_v';
    if ( get_option( $opt ) !== PROLEX_VERSION ) {
        flush_rewrite_rules( false );
        update_option( $opt, PROLEX_VERSION, false );
    }
}, 99 );

/* ---------- Resolve slug → prolex_product post ---------- */
function prolex_blog_resolve_post() {
    $slug = get_query_var( 'prolex_blog' );
    if ( ! $slug ) { return null; }
    $slug = sanitize_title( $slug );
    $posts = get_posts( array(
        'name'           => $slug,
        'post_type'      => 'prolex_product',
        'post_status'    => 'publish',
        'posts_per_page' => 1,
        'no_found_rows'  => true,
    ) );
    return $posts ? $posts[0] : null;
}

/* ---------- Render blog template ---------- */
add_action( 'template_redirect', function () {
    if ( ! get_query_var( 'prolex_blog' ) ) { return; }
    $post_obj = prolex_blog_resolve_post();
    if ( ! $post_obj ) {
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
        include get_query_template( '404' );
        exit;
    }
    // Prime the global $post for template tags (the_title, the_content, etc.)
    global $post;
    $post = $post_obj; // phpcs:ignore
    setup_postdata( $post );
    status_header( 200 );
    $tpl = PROLEX_DIR . '/template-parts/product-blog.php';
    if ( file_exists( $tpl ) ) {
        include $tpl;
    } else {
        wp_die( 'product-blog template missing' );
    }
    exit;
} );

/* ---------- SEO: title + meta + canonical + OG ---------- */
add_filter( 'document_title_parts', function ( $parts ) {
    if ( ! get_query_var( 'prolex_blog' ) ) { return $parts; }
    $p = prolex_blog_resolve_post();
    if ( ! $p ) { return $parts; }
    $parts['title'] = $p->post_title . ' — সম্পূর্ণ গাইড, ফিচার, ইনস্টল, প্রাইজ ও FAQ';
    return $parts;
} );

/* Force short-circuit any other title filter (home/404/seo plugin) for blog pages. */
add_filter( 'pre_get_document_title', function ( $existing ) {
    if ( ! get_query_var( 'prolex_blog' ) ) { return $existing; }
    $p = prolex_blog_resolve_post();
    if ( ! $p ) { return $existing; }
    return $p->post_title . ' — সম্পূর্ণ গাইড, ফিচার, ইনস্টল, প্রাইজ ও FAQ | ' . get_bloginfo( 'name' );
}, 99 );

add_action( 'wp_head', function () {
    if ( ! get_query_var( 'prolex_blog' ) ) { return; }
    $p = prolex_blog_resolve_post();
    if ( ! $p ) { return; }
    $pid       = $p->ID;
    $title     = $p->post_title . ' — সম্পূর্ণ গাইড, ফিচার, ইনস্টল, প্রাইজ ও FAQ';
    $excerpt   = wp_strip_all_tags( get_the_excerpt( $p ) );
    if ( ! $excerpt ) { $excerpt = wp_trim_words( wp_strip_all_tags( $p->post_content ), 32 ); }
    $desc      = mb_substr( $excerpt, 0, 158 );
    $url       = home_url( '/blog/' . $p->post_name . '/' );
    $img       = get_the_post_thumbnail_url( $pid, 'large' );
    $faqs_raw  = function_exists( 'prolex_get_faqs' ) ? prolex_get_faqs( $pid ) : array();
    $faqs      = is_array( $faqs_raw ) ? array_slice( array_filter( $faqs_raw ), 0, 20 ) : array();

    echo "\n<!-- Prolex product blog SEO -->\n";
    printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
    printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
    printf( '<meta property="og:type" content="article">' . "\n" );
    printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
    printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
    printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
    if ( $img ) { printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) ); }
    printf( '<meta name="twitter:card" content="%s">' . "\n", $img ? 'summary_large_image' : 'summary' );
    printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
    printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
    if ( $img ) { printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $img ) ); }

    // Article JSON-LD
    $article = array(
        '@context'      => 'https://schema.org',
        '@type'         => 'Article',
        'headline'      => $title,
        'description'   => $desc,
        'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => $url ),
        'datePublished' => get_the_date( 'c', $p ),
        'dateModified'  => get_the_modified_date( 'c', $p ),
        'author'        => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
        'publisher'     => array(
            '@type' => 'Organization',
            'name'  => get_bloginfo( 'name' ),
            'url'   => home_url( '/' ),
        ),
    );
    if ( $img ) { $article['image'] = array( $img ); }
    echo '<script type="application/ld+json">' . wp_json_encode( $article, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";

    // FAQPage JSON-LD
    if ( ! empty( $faqs ) ) {
        $fq = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array() );
        foreach ( $faqs as $f ) {
            if ( empty( $f['q'] ) || empty( $f['a'] ) ) { continue; }
            $fq['mainEntity'][] = array(
                '@type' => 'Question',
                'name'  => wp_strip_all_tags( $f['q'] ),
                'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f['a'] ) ),
            );
        }
        echo '<script type="application/ld+json">' . wp_json_encode( $fq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
    }

    // BreadcrumbList JSON-LD
    $bc = array(
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => array(
            array( '@type' => 'ListItem', 'position' => 1, 'name' => 'হোম', 'item' => home_url( '/' ) ),
            array( '@type' => 'ListItem', 'position' => 2, 'name' => 'ব্লগ', 'item' => home_url( '/blog/' ) ),
            array( '@type' => 'ListItem', 'position' => 3, 'name' => $p->post_title, 'item' => $url ),
        ),
    );
    echo '<script type="application/ld+json">' . wp_json_encode( $bc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}, 5 );

/* ---------- Convenience helper for templates ---------- */
function prolex_blog_url( $post_id_or_slug ) {
    if ( is_numeric( $post_id_or_slug ) ) {
        $p = get_post( (int) $post_id_or_slug );
        if ( ! $p ) { return ''; }
        $slug = $p->post_name;
    } else {
        $slug = sanitize_title( (string) $post_id_or_slug );
    }
    return home_url( '/blog/' . $slug . '/' );
}

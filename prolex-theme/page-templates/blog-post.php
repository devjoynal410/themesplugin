<?php
/**
 * Template Name: Blog Post
 *
 * Rich blog-post layout for theme-managed editorial pages
 * (child pages of the Blog parent). Adds breadcrumb, author/date/
 * reading-time meta, FAQ accordion and BlogPosting + FAQPage +
 * BreadcrumbList JSON-LD schema.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

while ( have_posts() ) : the_post();
    $post_id   = get_the_ID();
    $title     = get_the_title();
    $excerpt   = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_the_content() ), 28 );
    $faq_items = get_post_meta( $post_id, '_prolex_faq_items', true );
    if ( ! is_array( $faq_items ) ) $faq_items = array();
    $author_id = get_post_field( 'post_author', $post_id );
    $reading   = function_exists( 'prolex_reading_time' ) ? prolex_reading_time( $post_id ) : 8;
    $blog_url  = home_url( '/blog/' );
    $home      = home_url( '/' );
    $perma     = get_permalink( $post_id );
    $brand     = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
?>
<main class="container blog-post-layout">
    <nav class="ph-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url( $home ); ?>">Home</a>
        <span aria-hidden="true">›</span>
        <a href="<?php echo esc_url( $blog_url ); ?>">Blog</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page"><?php echo esc_html( $title ); ?></span>
    </nav>

    <article <?php post_class( 'blog-post-article' ); ?>>
        <header class="blog-post-header">
            <h1 class="entry-title"><?php echo esc_html( $title ); ?></h1>
            <?php if ( $excerpt ) : ?><p class="entry-lead"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
            <div class="blog-post-meta">
                <span class="meta-author"><?php echo get_avatar( $author_id, 32 ); ?> <strong><?php echo esc_html( get_the_author_meta( 'display_name', $author_id ) ?: $brand ); ?></strong></span>
                <span class="meta-dot" aria-hidden="true">·</span>
                <time datetime="<?php echo esc_attr( get_the_date( 'c', $post_id ) ); ?>"><?php echo esc_html( get_the_date( '', $post_id ) ); ?></time>
                <span class="meta-dot" aria-hidden="true">·</span>
                <span class="meta-read"><?php printf( esc_html__( '%d মিনিট পড়া', 'prolex' ), (int) $reading ); ?></span>
            </div>
        </header>

        <?php if ( has_post_thumbnail() ) : ?>
            <div class="blog-post-thumb"><?php the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
        <?php endif; ?>

        <div class="entry-content blog-post-content">
            <?php
            // Render main content, then inject FAQ accordion in the placeholder
            $html = apply_filters( 'the_content', get_the_content() );
            if ( ! empty( $faq_items ) ) {
                $faq_html = '<div class="blog-faq">';
                foreach ( $faq_items as $i => $f ) {
                    if ( empty( $f['q'] ) ) continue;
                    $faq_html .= '<details class="faq-item"' . ( 0 === $i ? ' open' : '' ) . '>';
                    $faq_html .= '<summary><span class="faq-q">' . esc_html( $f['q'] ) . '</span><span class="faq-toggle" aria-hidden="true">+</span></summary>';
                    $faq_html .= '<div class="faq-a">' . wp_kses_post( wpautop( $f['a'] ) ) . '</div>';
                    $faq_html .= '</details>';
                }
                $faq_html .= '</div>';
                $html = preg_replace( '#<div class="blog-faq">.*?</div>#s', $faq_html, $html, 1 );
            }
            echo $html; // already filtered + escaped
            ?>
        </div>

        <footer class="blog-post-footer">
            <?php if ( function_exists( 'prolex_share_links' ) ) prolex_share_links(); ?>
        </footer>
    </article>

    <?php
    // Related posts — other children of Blog parent
    $blog_parent = get_page_by_path( 'blog', OBJECT, 'page' );
    if ( $blog_parent ) {
        $related = get_posts( array(
            'post_type'      => 'page',
            'post_parent'    => $blog_parent->ID,
            'post__not_in'   => array( $post_id ),
            'posts_per_page' => 3,
            'orderby'        => 'rand',
        ) );
        if ( $related ) :
    ?>
    <aside class="blog-related">
        <h3>আরও পড়ুন</h3>
        <div class="blog-related-grid">
            <?php foreach ( $related as $r ) : ?>
                <a class="blog-related-card" href="<?php echo esc_url( get_permalink( $r ) ); ?>">
                    <h4><?php echo esc_html( get_the_title( $r ) ); ?></h4>
                    <span class="read-link">পড়ুন →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </aside>
    <?php endif; } ?>
</main>

<?php
// JSON-LD: BlogPosting + FAQPage + BreadcrumbList
$author_name = get_the_author_meta( 'display_name', $author_id ) ?: $brand;
$schemas = array();
$schemas[] = array(
    '@context'      => 'https://schema.org',
    '@type'         => 'BlogPosting',
    'headline'      => $title,
    'description'   => $excerpt,
    'datePublished' => get_the_date( 'c', $post_id ),
    'dateModified'  => get_the_modified_date( 'c', $post_id ),
    'author'        => array( '@type' => 'Person', 'name' => $author_name ),
    'publisher'     => array(
        '@type' => 'Organization',
        'name'  => $brand,
        'logo'  => array( '@type' => 'ImageObject', 'url' => function_exists( 'prolex_brand_logo' ) ? prolex_brand_logo() : '' ),
    ),
    'mainEntityOfPage' => $perma,
    'inLanguage'    => 'bn-BD',
);
$schemas[] = array(
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => array(
        array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home ),
        array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => $blog_url ),
        array( '@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $perma ),
    ),
);
if ( ! empty( $faq_items ) ) {
    $faq_schema = array();
    foreach ( $faq_items as $f ) {
        if ( empty( $f['q'] ) || empty( $f['a'] ) ) continue;
        $faq_schema[] = array(
            '@type'          => 'Question',
            'name'           => $f['q'],
            'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ),
        );
    }
    if ( $faq_schema ) {
        $schemas[] = array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => $faq_schema,
        );
    }
}
foreach ( $schemas as $s ) {
    echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}

endwhile;
get_footer();
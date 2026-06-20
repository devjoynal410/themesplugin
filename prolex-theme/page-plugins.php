<?php
/* Template Name: Plugins */
get_header();
$items = array_filter( function_exists( 'prolex_products_catalog' ) ? prolex_products_catalog() : array(), function ( $p ) { return isset( $p['cat'] ) && 'Theme' !== $p['cat']; } );
?>
<main class="prolex-home prolex-info-page">
    <?php while ( have_posts() ) : the_post(); $intro = trim( wp_strip_all_tags( get_the_content() ) ); $sub = trim( wp_strip_all_tags( get_the_excerpt() ) ) ?: 'Page builder, SEO, speed, marketing ও utility plugin — সব এক জায়গায়।'; ?>
    <section class="ph-hero ph-hero--compact"><div class="ph-hero__bg"></div><div class="ph-container ph-container--narrow"><span class="ph-eyebrow"><span class="ph-dot"></span>Plugins</span><h1 class="ph-hero__title"><span class="ph-gradient"><?php the_title(); ?></span></h1><p class="ph-hero__sub"><?php echo esc_html( $sub ); ?></p></div></section>
    <?php if ( $intro && 0 !== strcasecmp( $intro, $sub ) ) : ?>
        <section class="ph-section"><div class="ph-container ph-container--narrow"><div class="ph-prose"><?php the_content(); ?></div></div></section>
    <?php endif; endwhile; ?>
    <section class="ph-section"><div class="ph-container"><div class="ph-grid">
        <?php foreach ( $items as $p ) :
            $url = ! empty( $p['url'] )
                ? $p['url']
                : home_url( '/product/' . ( ! empty( $p['slug'] ) ? $p['slug'] : sanitize_title( $p['name'] ) ) . '/' );
        ?>
            <article class="ph-card"><a href="<?php echo esc_url( $url ); ?>" class="ph-card__thumb-img"><?php if ( ! empty( $p['img'] ) ) echo prolex_card_thumb_img( $p['img'], $p['name'] ); ?></a><p class="ph-card__cat"><?php echo esc_html( $p['cat'] ); ?></p><h2 class="ph-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $p['name'] ); ?></a></h2><div class="ph-card__price"><strong><?php echo esc_html( $p['price'] ); ?></strong><s><?php echo esc_html( $p['old'] ); ?></s></div><a class="ph-btn ph-btn--primary ph-btn--block" href="<?php echo esc_url( $url ); ?>">বিস্তারিত দেখুন</a></article>
        <?php endforeach; ?>
    </div></div></section>
</main>
<?php get_footer(); ?>
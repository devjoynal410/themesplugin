<?php
/**
 * Template Name: Service Page
 *
 * Reusable template — Pages → Add New → Template: Service Page.
 * No code edit needed for future service/feature pages.
 */
get_header(); ?>
<main id="primary" class="site-main service-page">
    <div class="container">
        <?php while ( have_posts() ) : the_post(); ?>
            <article <?php post_class( 'service-article' ); ?>>
                <header class="service-header">
                    <p class="eyebrow"><?php esc_html_e( 'Our Service', 'prolex' ); ?></p>
                    <h1 class="service-title"><?php the_title(); ?></h1>
                    <?php if ( has_excerpt() ) : ?>
                        <p class="service-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
                    <?php endif; ?>
                </header>
                <?php if ( has_post_thumbnail() ) : ?>
                    <div class="service-featured"><?php the_post_thumbnail( 'large' ); ?></div>
                <?php endif; ?>
                <div class="service-content entry-content"><?php the_content(); ?></div>
                <footer class="service-footer">
                    <?php
                    $cta_text = get_theme_mod( 'prolex_cta_text', __( 'Contact Us', 'prolex' ) );
                    $cta_url  = get_theme_mod( 'prolex_cta_url', '#' );
                    if ( $cta_url ) : ?>
                        <a class="cta-btn" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_text ); ?></a>
                    <?php endif; ?>
                </footer>
            </article>
        <?php endwhile; ?>
    </div>
</main>
<?php get_footer();

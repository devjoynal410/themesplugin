<?php
/**
 * Template Name: Landing Page (Full-width, no sidebar)
 */
get_header(); ?>
<main id="primary" class="site-main landing-page">
    <?php while ( have_posts() ) : the_post(); ?>
        <article <?php post_class( 'landing-article' ); ?>>
            <div class="entry-content"><?php the_content(); ?></div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer();

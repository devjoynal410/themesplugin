<?php get_header(); ?>
<div class="container">
    <?php while ( have_posts() ) : the_post(); ?>
        <article <?php post_class( 'single-page' ); ?>>
            <header class="entry-header">
                <h1 class="entry-title"><?php the_title(); ?></h1>
            </header>
            <?php if ( has_post_thumbnail() ) : ?>
                <div class="entry-thumb"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?></div>
            <?php endif; ?>
            <div class="entry-content">
                <?php the_content(); ?>
                <?php wp_link_pages(); ?>
            </div>
        </article>
        <?php if ( comments_open() || get_comments_number() ) comments_template(); ?>
    <?php endwhile; ?>
</div>
<?php get_footer(); ?>

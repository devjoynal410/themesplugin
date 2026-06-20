<?php
/* Template Name: Plugin Installation Policy */
get_header(); ?>
<div class="container disclaimer-page">
    <header class="disclaimer-header">
        <p class="eyebrow"><?php esc_html_e( 'Legal · Disclaimer', 'prolex' ); ?></p>
        <h1><?php the_title(); ?></h1>
        <p class="updated"><?php printf( esc_html__( 'Last updated: %s', 'prolex' ), esc_html( get_the_modified_date() ) ); ?></p>
    </header>
    <?php while ( have_posts() ) : the_post(); ?>
        <article class="disclaimer-content"><?php the_content(); ?></article>
    <?php endwhile; ?>
</div>
<?php get_footer(); ?>

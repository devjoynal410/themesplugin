<?php get_header(); ?>
<div class="container layout">
    <section class="content-area">
        <header class="archive-header">
            <h1 class="archive-title"><?php the_archive_title(); ?></h1>
            <div class="archive-desc"><?php the_archive_description(); ?></div>
        </header>
        <?php if ( have_posts() ) : ?>
            <div class="post-grid">
            <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/content', 'card' ); endwhile; ?>
            </div>
            <div class="pagination"><?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?></div>
        <?php else : ?>
            <p><?php esc_html_e( 'Nothing found.', 'prolex' ); ?></p>
        <?php endif; ?>
    </section>
    <aside class="sidebar"><?php if ( is_active_sidebar( 'sidebar-1' ) ) dynamic_sidebar( 'sidebar-1' ); ?></aside>
</div>
<?php get_footer(); ?>

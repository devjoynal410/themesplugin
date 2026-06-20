<?php get_header(); ?>
<div class="container layout">
    <section class="content-area">
        <?php if ( have_posts() ) : ?>
            <div class="post-grid">
            <?php while ( have_posts() ) : the_post(); ?>
                <article <?php post_class( 'post-card' ); ?>>
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a class="post-thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?></a>
                    <?php endif; ?>
                    <div class="post-body">
                        <h2 class="post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <div class="post-meta"><?php echo esc_html( get_the_date() ); ?> · <?php the_author(); ?></div>
                        <div class="post-excerpt"><?php the_excerpt(); ?></div>
                        <a class="read-more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'prolex' ); ?> →</a>
                    </div>
                </article>
            <?php endwhile; ?>
            </div>
            <div class="pagination"><?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?></div>
        <?php else : ?>
            <p><?php esc_html_e( 'No posts found.', 'prolex' ); ?></p>
        <?php endif; ?>
    </section>
    <aside class="sidebar"><?php if ( is_active_sidebar( 'sidebar-1' ) ) dynamic_sidebar( 'sidebar-1' ); ?></aside>
</div>
<?php get_footer(); ?>

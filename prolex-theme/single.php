<?php get_header(); ?>
<div class="container layout">
    <section class="content-area">
        <?php while ( have_posts() ) : the_post(); ?>
            <?php prolex_breadcrumb(); ?>

            <article <?php post_class( 'single-post' ); ?>>
                <header class="entry-header">
                    <?php
                    $cats = get_the_category();
                    if ( $cats ) {
                        echo '<div class="entry-cats">';
                        foreach ( $cats as $c ) {
                            echo '<a class="cat-pill" href="' . esc_url( get_category_link( $c->term_id ) ) . '">' . esc_html( $c->name ) . '</a>';
                        }
                        echo '</div>';
                    }
                    ?>
                    <h1 class="entry-title"><?php the_title(); ?></h1>

                    <div class="post-meta">
                        <span class="author">
                            <?php echo get_avatar( get_the_author_meta( 'ID' ), 28 ); ?>
                            <?php the_author_posts_link(); ?>
                        </span>
                        <span class="dot">·</span>
                        <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
                        <span class="dot">·</span>
                        <span class="reading-time"><?php printf( esc_html__( '%d min read', 'prolex' ), prolex_reading_time() ); ?></span>
                        <span class="dot">·</span>
                        <span class="comments-count"><?php comments_number( __( 'No comments', 'prolex' ), __( '1 comment', 'prolex' ), __( '% comments', 'prolex' ) ); ?></span>
                    </div>
                </header>

                <?php if ( has_post_thumbnail() ) : ?>
                    <div class="entry-thumb"><?php
                        the_post_thumbnail( 'prolex-featured-xl', array(
                            'loading'       => 'eager',
                            'fetchpriority' => 'high',
                            'decoding'      => 'async',
                            'class'         => 'lcp-image',
                            'sizes'         => '(max-width: 600px) 100vw, (max-width: 1024px) 95vw, (max-width: 1280px) 80vw, 1200px',
                        ) );
                    ?></div>
                <?php endif; ?>

                <?php if ( has_excerpt() ) : ?>
                    <div class="entry-lead"><?php echo esc_html( get_the_excerpt() ); ?></div>
                <?php endif; ?>

                <div class="entry-content">
                    <?php the_content(); ?>
                    <?php wp_link_pages( array( 'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'prolex' ), 'after' => '</div>' ) ); ?>
                </div>

                <footer class="entry-footer">
                    <?php
                    $tags = get_the_tags();
                    if ( $tags ) {
                        echo '<div class="entry-tags">';
                        foreach ( $tags as $t ) {
                            echo '<a class="tag-pill" href="' . esc_url( get_tag_link( $t->term_id ) ) . '">#' . esc_html( $t->name ) . '</a>';
                        }
                        echo '</div>';
                    }
                    ?>
                    <?php prolex_share_links(); ?>
                </footer>
            </article>

            <?php
            $desc = get_the_author_meta( 'description' );
            if ( $desc ) : ?>
                <aside class="author-bio">
                    <div class="author-avatar"><?php echo get_avatar( get_the_author_meta( 'ID' ), 72 ); ?></div>
                    <div class="author-info">
                        <div class="author-name"><?php the_author_posts_link(); ?></div>
                        <p class="author-desc"><?php echo esc_html( $desc ); ?></p>
                        <?php $url = get_the_author_meta( 'user_url' ); if ( $url ) : ?>
                            <a class="author-url" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">Website →</a>
                        <?php endif; ?>
                    </div>
                </aside>
            <?php endif; ?>

            <nav class="post-nav" aria-label="<?php esc_attr_e( 'Post navigation', 'prolex' ); ?>">
                <?php
                $prev = get_previous_post();
                $next = get_next_post();
                if ( $prev ) : ?>
                    <a class="post-nav-prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>">
                        <span class="lbl">← <?php esc_html_e( 'Previous', 'prolex' ); ?></span>
                        <span class="ttl"><?php echo esc_html( get_the_title( $prev ) ); ?></span>
                    </a>
                <?php endif;
                if ( $next ) : ?>
                    <a class="post-nav-next" href="<?php echo esc_url( get_permalink( $next ) ); ?>">
                        <span class="lbl"><?php esc_html_e( 'Next', 'prolex' ); ?> →</span>
                        <span class="ttl"><?php echo esc_html( get_the_title( $next ) ); ?></span>
                    </a>
                <?php endif; ?>
            </nav>

            <?php prolex_related_posts( get_the_ID(), 3 ); ?>

            <?php if ( comments_open() || get_comments_number() ) comments_template(); ?>
        <?php endwhile; ?>
    </section>
    <aside class="sidebar"><?php if ( is_active_sidebar( 'sidebar-1' ) ) dynamic_sidebar( 'sidebar-1' ); ?></aside>
</div>
<?php get_footer(); ?>

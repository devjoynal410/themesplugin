<?php get_header(); ?>
<main class="prolex-home prolex-info-page">
    <section class="ph-hero ph-hero--compact">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-container--narrow">
            <span class="ph-eyebrow"><span class="ph-dot"></span>Blog</span>
            <h1 class="ph-hero__title"><span class="ph-gradient"><?php the_title(); ?></span></h1>
            <p class="ph-hero__sub"><?php
                $blog_sub = trim( wp_strip_all_tags( get_the_excerpt() ) );
                echo esc_html( $blog_sub ?: 'WordPress থিম, প্লাগইন, পারফরম্যান্স ও সিকিউরিটি নিয়ে গাইড।' );
            ?></p>
        </div>
    </section>
    <?php if ( trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
        <section class="ph-section"><div class="ph-container ph-container--narrow"><div class="ph-prose"><?php the_content(); ?></div></div></section>
    <?php endif; ?>
    <section class="ph-section">
        <div class="ph-container">
            <?php
            $paged = max( 1, (int) ( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? get_query_var( 'page' ) : ( isset( $_GET['paged'] ) ? $_GET['paged'] : 1 ) ) ) );
            $query = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 12, 'post_status' => 'publish', 'paged' => $paged ) );
            $has_posts    = $query->have_posts();
            if ( $has_posts ) : ?>
                <div class="ph-grid ph-grid--blog">
                    <?php while ( $query->have_posts() ) : $query->the_post(); ?>
                        <article class="ph-card">
                            <?php if ( has_post_thumbnail() ) : ?>
                                <a class="ph-card__thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?></a>
                            <?php endif; ?>
                            <p class="ph-card__cat"><?php $cat = get_the_category(); echo esc_html( $cat ? $cat[0]->name : 'Blog' ); ?></p>
                            <h2 class="ph-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            <p class="ph-card__meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time> · <?php echo esc_html( get_the_author() ); ?></p>
                            <p class="ph-head__sub"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
                            <a class="ph-btn ph-btn--ghost ph-btn--block" href="<?php the_permalink(); ?>">পড়ুন →</a>
                        </article>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
                <?php if ( $has_posts && $query->max_num_pages > 1 ) : ?>
                <nav class="ph-pagination" aria-label="Blog pagination">
                    <?php
                    echo paginate_links( array(
                        'base'      => add_query_arg( 'paged', '%#%', get_permalink() ),
                        'format'    => '?paged=%#%',
                        'current'   => $paged,
                        'total'     => $query->max_num_pages,
                        'prev_text' => '← আগের',
                        'next_text' => 'পরের →',
                        'mid_size'  => 1,
                        'end_size'  => 1,
                    ) );
                    ?>
                </nav>
                <?php endif; ?>
            <?php else : ?>
                <div class="ph-empty">এখনো কোনো ব্লগ পোস্ট যোগ করা হয়নি। শীঘ্রই আসছে…</div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>
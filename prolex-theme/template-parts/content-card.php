<article <?php post_class( 'post-card' ); ?>>
    <?php if ( has_post_thumbnail() ) : ?>
        <a class="post-thumb" href="<?php the_permalink(); ?>"><?php
            the_post_thumbnail( 'prolex-featured-card', array(
                'loading'  => 'lazy',
                'decoding' => 'async',
                'sizes'    => '(max-width: 600px) 100vw, (max-width: 1024px) 50vw, 600px',
            ) );
        ?></a>
    <?php endif; ?>
    <div class="post-body">
        <h2 class="post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        <div class="post-meta"><?php echo esc_html( get_the_date() ); ?></div>
        <div class="post-excerpt"><?php the_excerpt(); ?></div>
        <a class="read-more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'prolex' ); ?> →</a>
    </div>
</article>

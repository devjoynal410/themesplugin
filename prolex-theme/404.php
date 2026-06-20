<?php get_header(); ?>
<div class="container error-404">
    <h1>404</h1>
    <p><?php esc_html_e( 'The page you are looking for does not exist.', 'prolex' ); ?></p>
    <p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'prolex' ); ?></a></p>
    <?php get_search_form(); ?>
</div>
<?php get_footer(); ?>

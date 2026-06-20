<?php
/**
 * Template Name: Cart
 *
 * v1.6.115 — Option A migration: replace the legacy localStorage cart UI
 * with WooCommerce's official [woocommerce_cart] shortcode so add-to-cart
 * from /product/<slug>/ (now WC-native after v1.6.114) actually fills this
 * page. Server-side WC session is the single source of truth; WC cart →
 * WC checkout → real wp_posts shop_order, stock, emails, reports.
 *
 * Theme shell (header/footer + container) is preserved so site chrome
 * stays consistent. No parent edits.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>
<main id="primary" class="site-main pp-cartpage pp-cartpage--wc">
    <div class="ph-container" style="padding-block:clamp(32px,5vw,64px);">
        <header class="pp-cartpage__head" style="text-align:center;margin-bottom:28px;">
            <p class="ph-head__eyebrow">আপনার কার্ট</p>
            <h1><?php the_title(); ?></h1>
            <p class="pp-cartpage__sub">অর্ডার সম্পন্ন করার আগে আপনার আইটেমগুলো রিভিউ করুন।</p>
        </header>
        <div class="pp-cartpage__wc">
            <?php
            // Render WC cart. If the page post_content has the shortcode we
            // honor it; otherwise fall back to direct output.
            if ( have_posts() ) {
                while ( have_posts() ) {
                    the_post();
                    $content = get_the_content();
                    if ( has_shortcode( $content, 'woocommerce_cart' ) ) {
                        the_content();
                    } else {
                        echo do_shortcode( '[woocommerce_cart]' );
                    }
                }
            } else {
                echo do_shortcode( '[woocommerce_cart]' );
            }
            ?>
        </div>
    </div>
</main>
<?php
get_footer();

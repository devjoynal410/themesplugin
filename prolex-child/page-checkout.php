<?php
/**
 * Template Name: Checkout
 *
 * v1.6.115 — Option A migration: replace the custom localStorage-based
 * checkout (template-parts/checkout-body.php) with WooCommerce's
 * [woocommerce_checkout] shortcode. Real WC order created on submit
 * (wp_posts.shop_order), WC payment gateways (bKash via epbd_bkash_pgw)
 * rendered, order-status emails fire automatically.
 *
 * The child's existing inc/epbd-bkash-only.php already filters
 * woocommerce_available_payment_gateways to show only bKash, so this
 * page will show a single-gateway checkout out of the box.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>
<main id="primary" class="site-main pp-checkoutpage pp-checkoutpage--wc">
    <div class="ph-container" style="padding-block:clamp(32px,5vw,64px);">
        <?php
        // Hide the "পেমেন্ট / নিরাপদ bKash পেমেন্টে..." eyebrow header on the order-received (thank-you) screen —
        // the dedicated thank-you template already has its own hero.
        $ptty_is_received = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
        if ( ! $ptty_is_received ) :
        ?>
        <header class="pp-checkoutpage__head" style="text-align:center;margin-bottom:28px;">
            <p class="ph-head__eyebrow">পেমেন্ট</p>
            <h1><?php the_title(); ?></h1>
            <p class="pp-checkoutpage__sub">নিরাপদ bKash পেমেন্টে অর্ডার সম্পন্ন করুন।</p>
        </header>
        <?php endif; ?>
        <div class="pp-checkoutpage__wc">
            <?php
            if ( have_posts() ) {
                while ( have_posts() ) {
                    the_post();
                    $content = get_the_content();
                    if ( has_shortcode( $content, 'woocommerce_checkout' ) ) {
                        the_content();
                    } else {
                        echo do_shortcode( '[woocommerce_checkout]' );
                    }
                }
            } else {
                echo do_shortcode( '[woocommerce_checkout]' );
            }
            ?>
        </div>
    </div>
</main>
<?php
get_footer();

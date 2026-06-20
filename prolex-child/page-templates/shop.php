<?php
/**
 * Template Name: Shop
 *
 * v1.6.117 — rewrote to render real WooCommerce products via [products]
 * shortcode (was querying empty legacy `prolex_product` CPT). Branded hero
 * stays; product grid is driven by WooCommerce so /product/{slug}/ links
 * resolve to the actual WC product pages used by the cart + checkout flow.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$wc_count = 0;
if ( function_exists( 'wc_get_products' ) ) {
    $wc_count = (int) wp_count_posts( 'product' )->publish;
}
?>
<main class="epbd-shop-v2">

    <section class="esv2-hero">
        <div class="esv2-hero__bg" aria-hidden="true"></div>
        <div class="esv2-hero__inner">
            <p class="esv2-hero__eyebrow"><?php esc_html_e( 'Shop', 'prolex' ); ?></p>
            <h1 class="esv2-hero__title">
                <span class="esv2-hero__gradient"><?php esc_html_e( 'সব প্রিমিয়াম প্রোডাক্ট', 'prolex' ); ?></span>
            </h1>
            <p class="esv2-hero__sub">
                <?php
                /* translators: %d: number of products */
                printf( esc_html__( '%d+ অরিজিনাল লাইসেন্স WordPress থিম ও প্লাগইন — ইনস্ট্যান্ট ডেলিভারি, বাংলা সাপোর্ট।', 'prolex' ), (int) $wc_count );
                ?>
            </p>
        </div>
    </section>

    <section class="esv2-shop-grid">
        <div class="esv2-shop-grid__inner">
            <?php
            if ( shortcode_exists( 'products' ) ) {
                // WooCommerce [products] shortcode — paginated, 3-column, ordered by popularity.
                echo do_shortcode( '[products limit="24" columns="3" paginate="true" orderby="popularity"]' );
            } else {
                echo '<p class="esv2-empty">' . esc_html__( 'WooCommerce active নয় — অ্যাডমিন থেকে চালু করুন।', 'prolex' ) . '</p>';
            }
            ?>
        </div>
    </section>

</main>
<?php
get_footer();

<?php
/**
 * Unified Product Carousel — used on home + product pages.
 * Args (passed via set_query_var before get_template_part):
 *   eyebrow, title, sub, exclude_id (optional)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$eyebrow    = get_query_var( 'pc_eyebrow', 'টপ সেলিং' );
$title      = get_query_var( 'pc_title', 'বেস্টসেলার প্রোডাক্ট' );
$sub        = get_query_var( 'pc_sub', 'যেগুলো সবচেয়ে বেশি বিক্রি হচ্ছে — Original License সহ।' );
$exclude_id = (int) get_query_var( 'pc_exclude_id', 0 );
$pc_limit            = (int) get_query_var( 'pc_limit', 0 );
$pc_bestseller_first = (bool) get_query_var( 'pc_bestseller_first', false );

$items = function_exists( 'prolex_products_catalog' ) ? prolex_products_catalog() : array();
if ( $exclude_id ) {
    $excl_title = get_the_title( $exclude_id );
    $items = array_values( array_filter( $items, function( $p ) use ( $excl_title ) {
        return empty( $p['name'] ) || $p['name'] !== $excl_title;
    } ) );
}

// Best-selling ordering: Bestseller → Top Rated → Popular → rest. Stable within tier.
if ( $pc_bestseller_first && ! empty( $items ) ) {
    $rank_map = array( 'bestseller' => 0, 'top rated' => 1, 'popular' => 2, 'new' => 4 );
    $indexed  = array();
    foreach ( $items as $i => $p ) {
        $b = isset( $p['badge'] ) ? strtolower( trim( (string) $p['badge'] ) ) : '';
        $r = isset( $rank_map[ $b ] ) ? $rank_map[ $b ] : 3;
        $indexed[] = array( 'r' => $r, 'i' => $i, 'p' => $p );
    }
    usort( $indexed, function( $a, $b ) {
        if ( $a['r'] === $b['r'] ) return $a['i'] - $b['i'];
        return $a['r'] - $b['r'];
    } );
    $items = array_map( function( $row ) { return $row['p']; }, $indexed );
}

if ( $pc_limit > 0 ) {
    $items = array_slice( $items, 0, $pc_limit );
}

if ( empty( $items ) ) return;

$wa_base = get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
$cid     = 'pcar-' . wp_generate_uuid4();
?>
<section class="pp-carousel-section">
    <div class="ph-container">
        <div class="pp-carousel__head">
            <div>
                <p class="ph-head__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
                <h2 class="ph-head__title"><?php echo esc_html( $title ); ?></h2>
                <?php if ( $sub ) : ?><p class="ph-head__sub"><?php echo esc_html( $sub ); ?></p><?php endif; ?>
            </div>
            <div class="pp-carousel__nav">
                <button type="button" class="pp-carousel__btn" data-pc-prev="<?php echo esc_attr( $cid ); ?>" aria-label="Previous">‹</button>
                <button type="button" class="pp-carousel__btn" data-pc-next="<?php echo esc_attr( $cid ); ?>" aria-label="Next">›</button>
            </div>
        </div>
        <div class="pp-carousel" id="<?php echo esc_attr( $cid ); ?>">
            <?php foreach ( $items as $p ) :
                $slug    = ! empty( $p['slug'] ) ? $p['slug'] : sanitize_title( $p['name'] );
                $url     = home_url( '/product/' . $slug . '/' );
                $wa_link = $wa_base . '?text=' . rawurlencode( 'আমি ' . $p['name'] . ' কিনতে চাই।' );
            ?>
                <article class="pp-carousel__card">
                    <?php if ( ! empty( $p['badge'] ) ) : ?>
                        <span class="ph-badge"><?php echo esc_html( $p['badge'] ); ?></span>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( $url ); ?>" class="pp-carousel__thumb">
                        <?php if ( ! empty( $p['img'] ) ) : ?>
                            <img src="<?php echo esc_url( $p['img'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="lazy" width="400" height="300">
                        <?php else : ?>
                            <span><?php echo esc_html( $p['name'] ); ?></span>
                        <?php endif; ?>
                    </a>
                    <p class="ph-card__cat"><?php echo esc_html( $p['cat'] ); ?></p>
                    <h3 class="ph-card__title">
                        <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $p['name'] ); ?></a>
                    </h3>
                    <div class="ph-card__price">
                        <strong><?php echo esc_html( $p['price'] ); ?></strong>
                        <?php if ( ! empty( $p['old'] ) ) : ?><s><?php echo esc_html( $p['old'] ); ?></s><?php endif; ?>
                    </div>
                    <div class="pp-carousel__actions">
                        <a href="<?php echo esc_url( $url ); ?>" class="ph-btn ph-btn--ghost ph-btn--sm">বিস্তারিত</a>
                        <button type="button" class="ph-btn ph-btn--primary ph-btn--sm pp-add-cart"
                            data-add-cart
                            data-id="<?php echo esc_attr( $slug ); ?>"
                            data-name="<?php echo esc_attr( $p['name'] ); ?>"
                            data-price="<?php echo esc_attr( preg_replace( '/[^\d]/u', '', $p['price'] ) ); ?>"
                            data-price-label="<?php echo esc_attr( $p['price'] ); ?>"
                            data-cat="<?php echo esc_attr( $p['cat'] ); ?>"
                            data-img="<?php echo esc_attr( $p['img'] ?? '' ); ?>"
                            data-url="<?php echo esc_attr( $url ); ?>">🛒 কার্টে</button>
                        <?php if ( function_exists( 'prolex_wa_order_button' ) ) echo prolex_wa_order_button( array(
                            'product' => $p['name'],
                            'price'   => (int) preg_replace( '/[^\d]/u', '', (string) $p['price'] ),
                            'url'     => $url,
                            'size'    => 'sm',
                            'compact' => true,
                        ) ); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
/**
 * Template Name: Cart
 * Themes Plugin Pixel Perfect — client-side cart (localStorage).
 */
get_header(); ?>
<?php
$__pid      = get_queried_object_id();
$__title    = $__pid ? get_the_title( $__pid ) : '';
$__eyebrow  = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_eyebrow', true ) ) : '';
$__subtitle = $__pid ? trim( wp_strip_all_tags( get_the_excerpt( $__pid ) ) ) : '';
if ( $__title === '' )    { $__title    = 'শপিং কার্ট'; }
if ( $__eyebrow === '' )  { $__eyebrow  = 'আপনার কার্ট'; }
if ( $__subtitle === '' ) { $__subtitle = 'অর্ডার সম্পন্ন করার আগে আপনার আইটেমগুলো রিভিউ করুন। চেকআউট WhatsApp-এ সম্পন্ন হবে।'; }
?>

<main id="primary" class="site-main pp-cartpage">
    <div class="ph-container">
        <header class="pp-cartpage__head">
            <p class="ph-head__eyebrow"><?php echo esc_html( $__eyebrow ); ?></p>
            <h1><?php echo esc_html( $__title ); ?></h1>
            <p class="pp-cartpage__sub"><?php echo esc_html( $__subtitle ); ?></p>
        </header>

        <div class="pp-cartpage__wrap" data-cart-root>
            <!-- Empty state -->
            <div class="pp-cart-empty" data-cart-empty hidden>
                <div class="pp-cart-empty__icon">🛒</div>
                <h2>আপনার কার্ট খালি</h2>
                <p>এখনো কোনো প্রোডাক্ট যোগ করা হয়নি। চলুন কিছু সেরা ডিল দেখি।</p>
                <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" class="ph-btn ph-btn--primary">শপে যান →</a>
            </div>

            <!-- Filled state -->
            <div class="pp-cart-grid" data-cart-filled hidden>
                <div class="pp-cart-items">
                    <div class="pp-cart-items__head">
                        <span><?php esc_html_e( 'প্রোডাক্ট', 'prolex' ); ?></span>
                        <span><?php esc_html_e( 'দাম', 'prolex' ); ?></span>
                        <span><?php esc_html_e( 'পরিমাণ', 'prolex' ); ?></span>
                        <span><?php esc_html_e( 'মোট', 'prolex' ); ?></span>
                        <span aria-hidden="true"></span>
                    </div>
                    <div data-cart-list></div>
                    <div class="pp-cart-items__foot">
                        <button type="button" class="pp-cart-clear" data-cart-clear>🗑 কার্ট খালি করুন</button>
                        <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" class="pp-cart-continue">← আরও কেনাকাটা</a>
                    </div>
                </div>

                <aside class="pp-cart-summary">
                    <h3>অর্ডার সারাংশ</h3>
                    <div class="pp-cart-summary__row"><span>সাবটোটাল</span><strong>৳<span data-cart-subtotal>0</span></strong></div>
                    <div class="pp-cart-summary__row" data-cart-tier-row hidden>
                        <span>🎉 টিয়ার ডিসকাউন্ট (<span data-cart-tier-pct>0</span>%)</span>
                        <strong class="pp-text-success">−৳<span data-cart-tier-amt>0</span></strong>
                    </div>
                    <p class="pp-cart-tier" data-cart-tier hidden></p>
                    <div class="pp-cart-summary__row pp-cart-summary__row--savings" data-cart-savings-row hidden>
                        <span>💰 আপনি সাশ্রয় করছেন</span>
                        <strong class="pp-text-success">৳<span data-cart-savings>0</span></strong>
                    </div>
                    <div class="pp-cart-summary__row pp-cart-summary__row--total"><span>মোট পরিশোধ্য</span><strong>৳<span data-cart-total>0</span></strong></div>

                    <ul class="pp-cart-tier-table" aria-label="অটো ডিসকাউন্ট টিয়ার">
                        <li><span>৳৫,০০০+</span><strong>৫% ছাড়</strong></li>
                        <li><span>৳১০,০০০+</span><strong>১০% ছাড়</strong></li>
                        <li><span>৳২০,০০০+</span><strong>১৫% ছাড়</strong></li>
                        <li><span>৳৫০,০০০+</span><strong>২০% ছাড়</strong></li>
                    </ul>

                    <a href="<?php echo esc_url( function_exists( 'prolex_checkout_url' ) ? prolex_checkout_url() : home_url( '/checkout/' ) ); ?>" class="ph-btn ph-btn--primary ph-btn--block">
                        ✅ চেকআউটে এগিয়ে যান
                    </a>
                    <a href="#" class="ph-btn ph-btn--ghost ph-btn--block pp-cart-checkout" data-cart-checkout target="_blank" rel="noopener" style="margin-top:8px">
                        📱 অথবা WhatsApp-এ অর্ডার করুন
                    </a>
                    <p class="pp-cart-summary__note">পেমেন্ট: bKash / Nagad / Rocket / ব্যাংক — অর্ডার কনফার্মের পর instant delivery।</p>

                    <ul class="pp-cart-trust">
                        <li>🛡 ১০০% Original License</li>
                        <li>⚡ ইন্সট্যান্ট ডেলিভারি</li>
                        <li>🔄 ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড</li>
                        <li>🎧 বাংলা সাপোর্ট (<?php echo esc_html( prolex_support_hours( 'line' ) ); ?>)</li>
                    </ul>
                </aside>
            </div>
        </div>
    </div>
</main>

<template id="pp-cart-row-tpl">
    <div class="pp-cart-row" data-row>
        <div class="pp-cart-row__prod">
            <a class="pp-cart-row__thumb" data-link><img data-img alt="" loading="lazy"></a>
            <div>
                <a class="pp-cart-row__name" data-link data-name></a>
                <p class="pp-cart-row__cat" data-cat></p>
            </div>
        </div>
        <div class="pp-cart-row__price"><span data-price-label></span></div>
        <div class="pp-cart-row__qty">
            <button type="button" data-dec aria-label="Decrease">−</button>
            <input type="number" min="1" max="99" data-qty>
            <button type="button" data-inc aria-label="Increase">+</button>
        </div>
        <div class="pp-cart-row__line">৳<span data-line>0</span></div>
        <button type="button" class="pp-cart-row__remove" data-remove aria-label="Remove">✕</button>
    </div>
</template>

<script>
window.PPCart = window.PPCart || {};
window.PPCart.whatsapp = <?php echo wp_json_encode( get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' ) ); ?>;
window.PPCart.shopUrl  = <?php echo wp_json_encode( home_url( '/shop/' ) ); ?>;
</script>

<?php get_footer();

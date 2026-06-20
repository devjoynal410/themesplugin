<?php
/**
 * Prolex — Front Page Template
 * Auto-rendered when site front page is set to "Your latest posts" OR
 * when a static page is assigned that has no custom blocks.
 * Fully self-contained, no plugins needed.
 *
 * Customizer overrides:
 *   prolex_hero_eyebrow, prolex_hero_title_1, prolex_hero_title_2,
 *   prolex_hero_subtitle, prolex_hero_cta_primary, prolex_hero_cta_secondary
 */
get_header(); ?>

<?php
$eyebrow   = get_theme_mod('prolex_hero_eyebrow',   '২৫+ Premium WordPress প্রোডাক্ট এক জায়গায়');
$title1    = get_theme_mod('prolex_hero_title_1',   'WordPress-এর জন্য');
$title2    = get_theme_mod('prolex_hero_title_2',   'প্রিমিয়াম প্লাগইন ও থিম');
$subtitle  = get_theme_mod('prolex_hero_subtitle',  '২৫+ Original License প্রোডাক্ট, ফ্রি আপডেট ও বাংলা সাপোর্ট (' . prolex_support_hours( 'line' ) . ') সহ — এক প্ল্যাটফর্মে আপনার ওয়েবসাইটের সব সলিউশন।');
$cta1_text = get_theme_mod('prolex_hero_cta_primary',   'প্রোডাক্ট দেখুন');
$cta1_url  = get_theme_mod('prolex_hero_cta_primary_url',   '#products');
$cta2_text = get_theme_mod('prolex_hero_cta_secondary', 'যোগাযোগ করুন');
$cta2_url  = get_theme_mod('prolex_hero_cta_secondary_url', '#contact');

if ( ! function_exists( 'prolex_is_elementor_editor_request' ) ) {
    function prolex_is_elementor_editor_request() {
        return isset( $_GET['elementor-preview'] )
            || isset( $_GET['elementor_library'] )
            || ( isset( $_GET['action'] ) && 'elementor' === sanitize_key( wp_unslash( $_GET['action'] ) ) );
    }
}

if ( ! function_exists( 'prolex_is_built_with_elementor' ) ) {
    function prolex_is_built_with_elementor( $post_id ) {
        if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->db ) && method_exists( \Elementor\Plugin::$instance->db, 'is_built_with_elementor' ) ) {
            return \Elementor\Plugin::$instance->db->is_built_with_elementor( $post_id );
        }

        return false;
    }
}

if ( is_page() && have_posts() ) {
    the_post();
    $prolex_page_id         = get_the_ID();
    $prolex_raw_content     = get_the_content( null, false, $prolex_page_id );
    $prolex_has_wp_content  = has_blocks( $prolex_page_id ) || '' !== trim( wp_strip_all_tags( $prolex_raw_content ) );
    $prolex_use_wp_content  = prolex_is_elementor_editor_request() || prolex_is_built_with_elementor( $prolex_page_id ) || $prolex_has_wp_content;
    rewind_posts();

    if ( $prolex_use_wp_content ) : ?>
        <main id="primary" class="site-main prolex-elementor-page">
            <?php while ( have_posts() ) : the_post(); ?>
                <article <?php post_class( 'prolex-page-content' ); ?>>
                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>
                </article>
            <?php endwhile; ?>
        </main>
        <?php get_footer();
        return;
    endif;
}

$features = [
    ['icon' => 'shield',     'title' => '১০০% Original License', 'desc' => 'প্রতিটি প্রোডাক্ট অরিজিনাল ও আপডেটেড লাইসেন্সসহ।'],
    ['icon' => 'refresh',    'title' => 'লাইফটাইম আপডেট',        'desc' => 'নিয়মিত অটো আপডেট।'],
    ['icon' => 'headphones', 'title' => 'বাংলা সাপোর্ট',          'desc' => prolex_support_hours( 'line' ) . ' লাইভ বাংলা সাপোর্ট।'],
    ['icon' => 'zap',        'title' => 'ইন্সট্যান্ট ডেলিভারি',    'desc' => 'পেমেন্টের সাথে সাথে ডাউনলোড লিঙ্ক ও লাইসেন্স কী — লাইসেন্স কী দিয়ে একটিভ করে দেওয়া হবে।'],
];

$products = function_exists('prolex_products_catalog') ? prolex_products_catalog() : [];

$reviews = [
    ['name'=>'রাকিব হাসান',   'role'=>'ফ্রিল্যান্স ডেভেলপার',   'text'=>'প্রোলেক্স থেকে Elementor Pro কিনে দারুণ কাজ পাচ্ছি। সাপোর্ট সবসময় হেল্পফুল ও বাংলায়।'],
    ['name'=>'নাফিসা আক্তার', 'role'=>'ই-কমার্স ওনার',         'text'=>'অরিজিনাল লাইসেন্স, লাইফটাইম আপডেট — দামের তুলনায় সেরা ডিল পেয়েছি।'],
    ['name'=>'মেহেদী হাসান',  'role'=>'এজেন্সি ফাউন্ডার',       'text'=>'৫টা প্লাগইন একসাথে নিয়েছি। ডেলিভারি সাথে সাথে, ইনস্টলেশন ফ্রি!'],
    ['name'=>'তানভীর আহমেদ',  'role'=>'WordPress Developer',   'text'=>'ক্লায়েন্ট সাইটে নিশ্চিন্তে ব্যবহার করছি — আপডেট রেগুলার পাচ্ছি।'],
    ['name'=>'সাদিয়া ইসলাম',  'role'=>'Agency Owner, Dhaka',    'text'=>'সাপোর্ট টিম বাংলায় হেল্প করে — দারুণ এক্সপেরিয়েন্স প্রতিবারই।'],
    ['name'=>'ইমরান খান',     'role'=>'ব্লগার',                 'text'=>'Rank Math Pro নিয়ে এক বছর হলো — কখনো প্রবলেম হয়নি।'],
];

function prolex_icon($name) {
    $icons = [
        'shield'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        'refresh'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/></svg>',
        'headphones' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1v-7h3zM3 19a2 2 0 0 0 2 2h1v-7H3z"/></svg>',
        'zap'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        'star'       => '<svg viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15 9 22 9.5 17 14.5 18.5 22 12 18 5.5 22 7 14.5 2 9.5 9 9"/></svg>',
        'check'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
        'arrow'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>',
    ];
    return $icons[$name] ?? '';
}
?>

<main id="primary" class="site-main prolex-home">

    <!-- HERO -->
    <section class="ph-hero">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-hero__split">
            <div class="ph-hero__left">
                <div class="ph-hero__pills">
                    <span class="ph-pill ph-pill--primary"<?php if ( function_exists( 'prolex_le_attr' ) ) prolex_le_attr('prolex_hero_eyebrow'); ?>><span class="ph-dot"></span> <?php echo esc_html($eyebrow); ?></span>
                    <span class="ph-pill ph-pill--success">✓ Verified License</span>
                </div>
                <h1 class="ph-hero__title"<?php if ( function_exists( 'prolex_le_attr' ) ) prolex_le_attr('prolex_hero_title_2'); ?>>
                    <?php
                    // Dedupe: if title2 equals or contains title1, render only title2 (gradient) once.
                    $t1 = trim( $title1 );
                    $t2 = trim( $title2 );
                    $same = ( $t1 !== '' && $t2 !== '' && ( $t1 === $t2 || mb_stripos( $t2, $t1 ) !== false || mb_stripos( $t1, $t2 ) !== false ) );
                    if ( ! $same && $t1 !== '' ) :
                        echo esc_html( $t1 ); ?><br><?php
                    endif; ?>
                    <span class="ph-gradient"><?php echo esc_html( $t2 !== '' ? $t2 : $t1 ); ?></span>
                </h1>
                <p class="ph-hero__sub"<?php if ( function_exists( 'prolex_le_attr' ) ) prolex_le_attr('prolex_hero_subtitle'); ?>><?php echo esc_html($subtitle); ?></p>
                <div class="ph-hero__rating">
                    <span class="ph-hero__stars">★★★★★</span>
                    <strong>৫/৫</strong>
                    <span class="ph-hero__rating-meta">• ভেরিফায়েড গ্রাহক রিভিউ</span>
                </div>
                <div class="ph-hero__cta">
                    <a href="<?php echo esc_url($cta1_url); ?>" class="ph-btn ph-btn--primary">
                        <?php echo esc_html($cta1_text); ?> <?php echo prolex_icon('arrow'); ?>
                    </a>
                    <a href="<?php echo esc_url($cta2_url); ?>" class="ph-btn ph-btn--ghost"><?php echo esc_html($cta2_text); ?></a>
                </div>
                <div class="ph-hero__trust">
                    <span>🛡 Original License</span>
                    <span>⚡ ইন্সট্যান্ট ডেলিভারি</span>
                    <span>🎧 বাংলা সাপোর্ট</span>
                    <span>🔄 ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড</span>
                </div>
            </div>

            <?php
            // Build a 4-up product mosaic from the catalog
            $mosaic = array_slice($products, 0, 4);
            ?>
            <div class="ph-hero__right">
                <div class="ph-mosaic">
                    <?php
                    $fallback_img  = function_exists('prolex_brand_logo') ? prolex_brand_logo() : get_template_directory_uri() . '/assets/images/brand-logo.png';
                    $shop_fallback = function_exists('prolex_shop_url') ? prolex_shop_url() : home_url('/shop/');
                    foreach ($mosaic as $i => $mp):
                        $tile_url  = ! empty($mp['url']) ? $mp['url'] : $shop_fallback;
                        $tile_img  = ! empty($mp['img']) ? $mp['img'] : $fallback_img;
                        $tile_name = ! empty($mp['name']) ? $mp['name'] : '';
                    ?>
                        <a href="<?php echo esc_url($tile_url); ?>" class="ph-mosaic__tile ph-mosaic__tile--<?php echo (int)$i; ?>" aria-label="<?php echo esc_attr($tile_name); ?>">
                            <?php // v3.10.26 — Promote first mosaic tile to LCP candidate (eager + high priority); rest stay lazy. ?>
                            <img src="<?php echo esc_url($tile_img); ?>" alt="<?php echo esc_attr($tile_name); ?>"
                                <?php if ( $i === 0 ) : ?>fetchpriority="high" loading="eager" decoding="async"<?php else : ?>loading="lazy" decoding="async"<?php endif; ?>
                                width="400" height="400" onerror="this.onerror=null;this.src='<?php echo esc_url($fallback_img); ?>';">
                            <?php if ($tile_name): ?><span class="ph-mosaic__label"><?php echo esc_html($tile_name); ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <span class="ph-hero__chip ph-hero__chip--tr">⚡ Lifetime Updates</span>
                <span class="ph-hero__chip ph-hero__chip--bl">🛡 100% Authentic</span>
            </div>
        </div>

        <div class="ph-container ph-hero__statbar">
            <div><strong>২৫+</strong><span>Premium Products</span></div>
            <div><strong>১০০%</strong><span>Original License</span></div>
            <div><strong>৫★</strong><span>গ্রাহক রেটিং</span></div>
            <div><strong><?php echo esc_html( prolex_support_hours( 'short' ) ); ?></strong><span>বাংলা সাপোর্ট</span></div>
        </div>
    </section>



    <!-- PRODUCTS -->
    <section class="ph-section ph-section--alt" id="products">
        <div class="ph-container">
            <span class="ph-anchor" id="pricing" aria-hidden="true"></span>
            <div class="ph-head">
                <p class="ph-head__eyebrow"><?php echo esc_html( prolex_field( 'hp_features_heading_eyebrow', 'আমাদের প্রোডাক্ট' ) ); ?></p>
                <h2 class="ph-head__title"><?php echo esc_html( prolex_field( 'hp_features_heading', 'প্রিমিয়াম WordPress প্লাগইন ও থিম' ) ); ?></h2>
                <p class="ph-head__sub"><?php echo esc_html( prolex_field( 'hp_features_subheading', 'সব Original License সহ — Bestseller থেকে নতুন রিলিজ পর্যন্ত।' ) ); ?></p>
            </div>
            <?php
            $ph_latest_limit = (int) get_theme_mod( 'prolex_home_latest_limit', 12 );
            $ph_shop_url     = get_theme_mod( 'prolex_home_shop_url', home_url( '/shop/' ) );
            $ph_total        = is_array( $products ) ? count( $products ) : 0;
            // Newest first — catalog appends new items at the end, so reverse then slice.
            $latest_products = $ph_total ? array_slice( array_reverse( $products ), 0, max( 1, $ph_latest_limit ) ) : array();
            ?>
            <div class="ph-grid">
                <?php foreach ( $latest_products as $p ): ?>
                    <?php
                    $p_slug = !empty($p['slug']) ? $p['slug'] : sanitize_title($p['name']);
                    $p_url  = home_url('/product/' . $p_slug . '/');
                    $wa_base = get_theme_mod('prolex_whatsapp', 'https://wa.me/8801919052411');
                    $wa_link = $wa_base . '?text=' . rawurlencode( 'আমি ' . $p['name'] . ' কিনতে চাই।' );
                    ?>
                    <article class="ph-card">
                        <?php if ($p['badge']): ?><span class="ph-badge"><?php echo esc_html($p['badge']); ?></span><?php endif; ?>
                        <a class="ph-card__thumb-img" href="<?php echo esc_url($p_url); ?>" aria-label="<?php echo esc_attr($p['name']); ?> — বিস্তারিত দেখুন">
                            <?php if (!empty($p['img'])): ?>
                                <?php echo prolex_card_thumb_img( $p['img'], $p['name'] ); ?>
                            <?php else: ?>
                                <span class="ph-card__thumb-name"><?php echo esc_html($p['name']); ?></span>
                            <?php endif; ?>
                        </a>
                        <p class="ph-card__cat"><?php echo esc_html($p['cat']); ?></p>
                        <h3 class="ph-card__title"><a href="<?php echo esc_url($p_url); ?>"><?php echo esc_html($p['name']); ?></a></h3>
                        <div class="ph-card__price">
                            <strong><?php echo esc_html($p['price']); ?></strong>
                            <s><?php echo esc_html($p['old']); ?></s>
                        </div>
                        <div class="ph-card__cta-row">
                            <button type="button" class="ph-btn ph-btn--ghost ph-btn--sm pp-add-cart"
                                data-add-cart
                                data-id="<?php echo esc_attr($p_slug); ?>"
                                data-name="<?php echo esc_attr($p['name']); ?>"
                                data-price="<?php echo esc_attr(preg_replace('/[^\d]/u', '', $p['price'])); ?>"
                                data-price-label="<?php echo esc_attr($p['price']); ?>"
                                data-cat="<?php echo esc_attr($p['cat']); ?>"
                                data-img="<?php echo esc_attr($p['img'] ?? ''); ?>"
                                data-url="<?php echo esc_attr($p_url); ?>"><svg class="ph-btn__icon" aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1.5"/><circle cx="18" cy="21" r="1.5"/><path d="M3 4h2l2.4 12.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21 8H6"/></svg><span>কার্টে</span></button>
                            <a href="<?php echo esc_url($wa_link); ?>" target="_blank" rel="noopener" class="ph-btn ph-btn--primary ph-btn--sm" aria-label="<?php echo esc_attr($p['name']); ?> — হোয়াটসঅ্যাপে অর্ডার"><svg class="ph-btn__icon" aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M20.5 3.5A11.9 11.9 0 0 0 12.04 0C5.46 0 .1 5.36.1 11.94c0 2.1.55 4.16 1.6 5.97L0 24l6.27-1.64a11.9 11.9 0 0 0 5.77 1.47h.01c6.58 0 11.94-5.36 11.94-11.94 0-3.19-1.24-6.19-3.49-8.44Zm-8.46 18.36h-.01a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.72.97 1-3.62-.24-.37a9.9 9.9 0 0 1-1.52-5.31c0-5.47 4.45-9.92 9.93-9.92 2.65 0 5.14 1.04 7.02 2.91a9.86 9.86 0 0 1 2.9 7.02c0 5.47-4.45 9.92-9.92 9.92Zm5.44-7.43c-.3-.15-1.76-.87-2.04-.97-.27-.1-.47-.15-.66.15-.2.3-.76.97-.93 1.17-.17.2-.34.22-.64.07-.3-.15-1.25-.46-2.39-1.47-.88-.78-1.48-1.75-1.65-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.34.45-.51.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.66-1.6-.91-2.19-.24-.57-.49-.5-.66-.5l-.56-.01c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.87 1.22 3.07.15.2 2.1 3.21 5.1 4.5.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z"/></svg><span>অর্ডার</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- REVIEWS -->
    <section class="ph-section" id="reviews">
        <!-- WHY US — reusable template-part (also used on single product) -->
        <?php get_template_part( 'template-parts/section-whyus' ); ?>

        <div class="ph-container">
            <div class="ph-head">
                <p class="ph-head__eyebrow">কাস্টমার রিভিউ</p>
                <h2 class="ph-head__title">ব্যবহারকারীরা যা বলছেন</h2>
            </div>
            <div class="ph-reviews">
                <?php $reviews_shown = array_slice( $reviews, 0, 6 ); foreach ($reviews_shown as $r): ?>
                    <article class="ph-review">
                        <div class="ph-stars">
                            <?php for ($i = 0; $i < 5; $i++) echo prolex_icon('star'); ?>
                        </div>
                        <p class="ph-review__text">"<?php echo esc_html($r['text']); ?>"</p>
                        <div class="ph-review__author">
                            <div class="ph-avatar"><?php echo esc_html(mb_substr($r['name'], 0, 1, 'UTF-8')); ?></div>
                            <div>
                                <strong><?php echo esc_html($r['name']); ?></strong>
                                <span><?php echo esc_html($r['role']); ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php
            $reviews_more_url = get_theme_mod( 'prolex_reviews_more_url', 'https://www.facebook.com/Devjoynal/reviews' );
            if ( $reviews_more_url ) : ?>
                <div class="ph-reviews__more">
                    <a class="ph-reviews__more-btn" href="<?php echo esc_url( $reviews_more_url ); ?>" target="_blank" rel="noopener nofollow">
                        <span class="ph-reviews__more-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06C2 17.08 5.66 21.24 10.44 22v-7.03H7.9v-2.91h2.54V9.84c0-2.51 1.49-3.9 3.77-3.9 1.09 0 2.24.2 2.24.2v2.47h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.44 2.91h-2.34V22C18.34 21.24 22 17.08 22 12.06z"/></svg>
                        </span>
                        <span>Facebook-এ আরও রিভিউ পড়ুন</span>
                        <span class="ph-reviews__more-arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- LATEST ARTICLES — auto-populated from published blog posts -->
    <?php
    $pp_articles = function_exists( 'prolex_get_recent_articles' ) ? prolex_get_recent_articles( 3 ) : array();
    if ( ! empty( $pp_articles ) ) :
    ?>
    <section class="ph-section" id="articles" aria-labelledby="ppArticlesTitle">
        <div class="ph-container">
            <div class="ph-head">
                <p class="ph-head__eyebrow">ব্লগ ও গাইড</p>
                <h2 id="ppArticlesTitle" class="ph-head__title">সাম্প্রতিক আর্টিকেল</h2>
                <p class="ph-head__sub">WordPress, প্লাগইন ও থিম নিয়ে আমাদের সর্বশেষ লেখা।</p>
            </div>
            <div class="ph-grid ph-grid--3">
                <?php foreach ( $pp_articles as $a ) : ?>
                    <article class="ph-card ph-card--article">
                        <a href="<?php echo esc_url( $a['url'] ); ?>" class="ph-card__thumb-img" aria-label="<?php echo esc_attr( $a['title'] ); ?>">
                            <?php if ( $a['img'] ) : ?>
                                <?php echo prolex_card_thumb_img( $a['img'], $a['title'], array( 'width' => 800, 'height' => 600, 'sizes' => '(max-width:559px) 100vw, (max-width:959px) 50vw, 33vw' ) ); ?>
                            <?php else : ?>
                                <span class="ph-card__thumb-name"><?php echo esc_html( $a['title'] ); ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if ( $a['cat'] ) : ?><p class="ph-card__cat"><?php echo esc_html( $a['cat'] ); ?></p><?php endif; ?>
                        <h3 class="ph-card__title"><a href="<?php echo esc_url( $a['url'] ); ?>"><?php echo esc_html( $a['title'] ); ?></a></h3>
                        <p class="ph-card__excerpt"><?php echo esc_html( $a['excerpt'] ); ?></p>
                        <p class="ph-card__meta"><small><?php echo esc_html( $a['date'] ); ?> · <?php echo esc_html( $a['author'] ); ?></small></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php $pp_blog_url = function_exists( 'prolex_find_page' ) && ( $pp_bp = prolex_find_page( array( 'blog','news','articles' ) ) ) ? get_permalink( $pp_bp ) : home_url( '/blog/' ); ?>
            <p class="ph-articles__more"><a class="ph-btn ph-btn--outline" href="<?php echo esc_url( $pp_blog_url ); ?>">সব আর্টিকেল দেখুন <?php echo prolex_icon( 'arrow' ); ?></a></p>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA -->
    <section class="ph-section" id="contact">
        <div class="ph-container">
            <div class="ph-cta">
                <h2><?php echo esc_html( prolex_field( 'hp_bottom_cta_title', 'আজই শুরু করুন আপনার WordPress জার্নি' ) ); ?></h2>
                <p><?php echo esc_html( prolex_field( 'hp_bottom_cta_desc', '২৫+ Premium প্রোডাক্ট, ফ্রি আপডেট ও বাংলা সাপোর্ট (' . prolex_support_hours( 'line' ) . ') — সব এক জায়গায়।' ) ); ?></p>
                <div class="ph-cta__btns">
                    <a href="<?php echo esc_url($cta1_url); ?>" class="ph-btn ph-btn--primary">প্রোডাক্ট দেখুন <?php echo prolex_icon('arrow'); ?></a>
                    <a href="<?php echo esc_url($cta2_url); ?>" class="ph-btn ph-btn--outline">যোগাযোগ করুন</a>
                </div>
            </div>
        </div>
    </section>

</main>

<?php get_footer();

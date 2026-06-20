<?php
/**
 * Prolex — Auto-Content Resolver (v3.4.63)
 * --------------------------------------------------------------
 * Pulls existing site content into theme sections automatically:
 *   - prolex_get_dynamic_products()    — WC product OR prolex_product OR fallback catalog
 *   - prolex_get_recent_articles()     — latest published blog posts
 *   - prolex_get_product_categories()  — product_cat terms for mega-menu
 *
 * Zero manual configuration: site owner publishes a product/post/category and
 * it appears on the homepage and header automatically.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Detect best product source: 'woocommerce' | 'prolex' | 'catalog'.
 */
if ( ! function_exists( 'prolex_product_source' ) ) {
    function prolex_product_source() {
        // 1) WooCommerce — published products exist
        if ( post_type_exists( 'product' ) && function_exists( 'wc_get_products' ) ) {
            $count = (int) wp_count_posts( 'product' )->publish;
            if ( $count > 0 ) return 'woocommerce';
        }
        // 2) prolex_product — at least one published item
        if ( post_type_exists( 'prolex_product' ) ) {
            $count = (int) wp_count_posts( 'prolex_product' )->publish;
            if ( $count > 0 ) return 'prolex';
        }
        return 'catalog';
    }
}

/**
 * Normalised product fetcher.
 *
 * @param array $args { limit, filter: 'featured'|'on_sale'|'new'|'', orderby, exclude_id }
 * @return array<int,array{name,cat,price,old,badge,num,img,slug,url,buy_url,id}>
 */
if ( ! function_exists( 'prolex_get_dynamic_products' ) ) {
    function prolex_get_dynamic_products( $args = array() ) {
        $args = wp_parse_args( $args, array(
            'limit'      => 0,           // 0 = all
            'filter'     => '',          // featured | on_sale | new
            'orderby'    => 'menu_order',
            'exclude_id' => 0,
        ) );

        $cache_key = 'prolex_dyn_products_' . md5( wp_json_encode( $args ) );
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) {
            return apply_filters( 'prolex_dynamic_products', $cached, $args );
        }

        $source = prolex_product_source();
        $wa_base = get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
        $items  = array();

        if ( 'woocommerce' === $source ) {
            $q_args = array(
                'status'  => 'publish',
                'limit'   => $args['limit'] > 0 ? (int) $args['limit'] : -1,
                'orderby' => $args['orderby'],
                'order'   => 'ASC',
                'return'  => 'objects',
            );
            if ( 'featured' === $args['filter'] )  $q_args['featured']     = true;
            if ( 'on_sale'  === $args['filter'] )  $q_args['on_sale']      = true;
            if ( 'new'      === $args['filter'] )  { $q_args['orderby'] = 'date'; $q_args['order'] = 'DESC'; }
            if ( $args['exclude_id'] )             $q_args['exclude']      = array( (int) $args['exclude_id'] );

            $products = wc_get_products( $q_args );
            foreach ( $products as $p ) {
                $cat_names = array();
                $terms = get_the_terms( $p->get_id(), 'product_cat' );
                if ( $terms && ! is_wp_error( $terms ) ) {
                    foreach ( $terms as $t ) $cat_names[] = $t->name;
                }
                $thumb_id = $p->get_image_id();
                $img      = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium' ) : '';
                $regular  = $p->get_regular_price();
                $sale     = $p->get_sale_price();
                $price    = $sale !== '' ? $sale : $regular;
                $badge    = '';
                if ( $p->is_featured() )           $badge = 'Bestseller';
                elseif ( $p->is_on_sale() )        $badge = 'Sale';
                elseif ( strtotime( $p->get_date_created() ) > strtotime( '-30 days' ) ) $badge = 'New';

                $items[] = array(
                    'id'      => $p->get_id(),
                    'name'    => $p->get_name(),
                    'cat'     => $cat_names ? $cat_names[0] : '',
                    'price'   => $price !== '' ? '৳' . prolex_bn_number( $price ) : '',
                    'old'     => ( $sale !== '' && $regular !== '' ) ? '৳' . prolex_bn_number( $regular ) : '',
                    'badge'   => $badge,
                    'num'     => (float) $price,
                    'img'     => $img,
                    'slug'    => $p->get_slug(),
                    'url'     => get_permalink( $p->get_id() ),
                    'buy_url' => $wa_base . '?text=' . rawurlencode( 'আমি ' . $p->get_name() . ' কিনতে চাই।' ),
                );
            }
        } elseif ( 'prolex' === $source ) {
            $q_args = array(
                'post_type'      => 'prolex_product',
                'post_status'    => 'publish',
                'posts_per_page' => $args['limit'] > 0 ? (int) $args['limit'] : -1,
                'orderby'        => $args['orderby'],
                'order'          => 'ASC',
                'no_found_rows'  => true,
            );
            if ( 'new' === $args['filter'] ) { $q_args['orderby'] = 'date'; $q_args['order'] = 'DESC'; }
            if ( 'featured' === $args['filter'] ) {
                $q_args['meta_query'] = array(
                    'relation' => 'OR',
                    array( 'key' => '_prolex_badge', 'value' => 'Bestseller', 'compare' => 'LIKE' ),
                    array( 'key' => '_prolex_badge', 'value' => 'Top Rated',  'compare' => 'LIKE' ),
                    array( 'key' => '_prolex_badge', 'value' => 'Popular',    'compare' => 'LIKE' ),
                );
            }
            if ( 'on_sale' === $args['filter'] ) {
                $q_args['meta_query'] = array(
                    array( 'key' => '_prolex_old_price', 'value' => '', 'compare' => '!=' ),
                );
            }
            if ( $args['exclude_id'] ) $q_args['post__not_in'] = array( (int) $args['exclude_id'] );

            $q = new WP_Query( $q_args );
            foreach ( $q->posts as $post ) {
                $cat_names = array();
                $terms = get_the_terms( $post->ID, 'product_cat' );
                if ( $terms && ! is_wp_error( $terms ) ) {
                    foreach ( $terms as $t ) $cat_names[] = $t->name;
                }
                $price   = (string) get_post_meta( $post->ID, '_prolex_price', true );
                $old     = (string) get_post_meta( $post->ID, '_prolex_old_price', true );
                $badge   = (string) get_post_meta( $post->ID, '_prolex_badge', true );
                $buy     = (string) get_post_meta( $post->ID, '_prolex_buy_url', true );
                $img     = get_the_post_thumbnail_url( $post->ID, 'medium' );
                $num     = (float) preg_replace( '/[^\d.]/', '', $price );
                if ( ! $badge && strtotime( $post->post_date ) > strtotime( '-30 days' ) ) $badge = 'New';

                $fmt_price = function ( $v ) {
                    if ( $v === '' ) return '';
                    if ( strpos( $v, '৳' ) !== false ) return $v;
                    $digits = preg_replace( '/[^\d.]/u', '', (string) $v );
                    return $digits === '' ? '' : '৳' . ( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( $digits ) : $digits );
                };
                $items[] = array(
                    'id'      => $post->ID,
                    'name'    => $post->post_title,
                    'cat'     => $cat_names ? $cat_names[0] : '',
                    'price'   => $fmt_price( $price ),
                    'old'     => $fmt_price( $old ),
                    'badge'   => $badge,
                    'num'     => $num,
                    'img'     => $img ?: '',
                    'slug'    => $post->post_name,
                    'url'     => get_permalink( $post->ID ),
                    'buy_url' => $buy ?: ( $wa_base . '?text=' . rawurlencode( 'আমি ' . $post->post_title . ' কিনতে চাই।' ) ),
                );
            }
        } else {
            // 3) Fallback hardcoded catalog
            $catalog = function_exists( '_prolex_products_catalog_hardcoded' )
                ? _prolex_products_catalog_hardcoded()
                : ( function_exists( 'prolex_products_catalog' ) ? prolex_products_catalog() : array() );
            foreach ( $catalog as $p ) {
                $slug = ! empty( $p['slug'] ) ? $p['slug'] : sanitize_title( $p['name'] );
                $items[] = array_merge( array(
                    'id'      => 0,
                    'slug'    => $slug,
                    'url'     => home_url( '/product/' . $slug . '/' ),
                    'buy_url' => $wa_base . '?text=' . rawurlencode( 'আমি ' . $p['name'] . ' কিনতে চাই।' ),
                ), $p );
            }
            if ( $args['limit'] > 0 ) $items = array_slice( $items, 0, (int) $args['limit'] );
        }

        set_transient( $cache_key, $items, 10 * MINUTE_IN_SECONDS );
        return apply_filters( 'prolex_dynamic_products', $items, $args );
    }
}

/**
 * Bengali numeric digits — used for prices coming from WC (English digits).
 */
if ( ! function_exists( 'prolex_bn_number' ) ) {
    function prolex_bn_number( $value ) {
        $en = array( '0','1','2','3','4','5','6','7','8','9' );
        $bn = array( '০','১','২','৩','৪','৫','৬','৭','৮','৯' );
        return str_replace( $en, $bn, (string) $value );
    }
}

/**
 * Bootstrap window.PPCart.whatsapp on every page so main.js never falls back
 * to a hardcoded number. Reads the live site setting (Customizer → prolex_whatsapp
 * or child get('whatsapp')) and emits a tiny early script in the footer.
 */
if ( ! function_exists( 'prolex_bootstrap_ppcart_whatsapp' ) ) {
    function prolex_bootstrap_ppcart_whatsapp() {
        $wa = function_exists( 'prolex_child_get' )
            ? (string) prolex_child_get( 'whatsapp', '' )
            : '';
        if ( $wa === '' ) {
            $wa = (string) get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
        }
        if ( $wa === '' ) { $wa = 'https://wa.me/8801919052411'; }
        // Normalize: accept raw number, wa.me URL, or full URL with text.
        if ( strpos( $wa, 'http' ) !== 0 ) {
            $digits = preg_replace( '/[^0-9]/', '', $wa );
            $wa = $digits ? ( 'https://wa.me/' . $digits ) : 'https://wa.me/8801919052411';
        }
        echo '<script>window.PPCart=window.PPCart||{};window.PPCart.whatsapp=' . wp_json_encode( $wa ) . ';</script>' . "\n";
    }
    add_action( 'wp_footer', 'prolex_bootstrap_ppcart_whatsapp', 1 );
}

/**
 * Recent published blog posts for the homepage "সাম্প্রতিক আর্টিকেল" section.
 */
if ( ! function_exists( 'prolex_get_recent_articles' ) ) {
    /* one-shot — adjust Divi product pricing tiers (5-site = ৳1600 instead of auto 1400) */
}

if ( ! function_exists( 'prolex_one_shot_product_tier_overrides' ) ) {
    function prolex_one_shot_product_tier_overrides() {
        // Bump the version suffix when adding a new override below; ensures
        // each migration line runs exactly once on production.
        $flag = 'prolex_tier_overrides_v5';
        if ( get_option( $flag ) ) return;

        // Map: product slug => tier lines for _prolex_tiers meta (one per line:
        // sites | price | label | popular(y/n)).
        $overrides = array(
            'divi' => "1 | 400 | ১ সাইট | n\n5 | 1600 | ৫ সাইট | y\n10 | 2400 | ১০ সাইট | n\n20 | 4000 | ২০ সাইট | n",
            'blocksy' => "1 | 500 | ১ সাইট | n\n5 | 2000 | ৫ সাইট | y\n10 | 3500 | ১০ সাইট | n\n20 | 6500 | ২০ সাইট | n",
            'kadence-theme' => "1 | 500 | ১ সাইট | n\n5 | 2000 | ৫ সাইট | y\n10 | 3500 | ১০ সাইট | n\n20 | 6500 | ২০ সাইট | n",
            // v3.10.90 — client-confirmed tier prices for 4 plugins
            'wp-compressor-pro' => "1 | 1500 | ১ সাইট | n\n5 | 6000 | ৫ সাইট | y\n10 | 12000 | ১০ সাইট | n\n20 | 18000 | ২০ সাইট | n",
            'wp-rocket'         => "1 | 300 | ১ সাইট | n\n5 | 1400 | ৫ সাইট | y\n10 | 2700 | ১০ সাইট | n\n20 | 5000 | ২০ সাইট | n",
            'omgf-pro'          => "1 | 1000 | ১ সাইট | n\n5 | 4000 | ৫ সাইট | y\n10 | 6000 | ১০ সাইট | n\n20 | 10000 | ২০ সাইট | n",
            'pixelyoursite-pro' => "1 | 1000 | ১ সাইট | n\n5 | 4500 | ৫ সাইট | y\n10 | 8500 | ১০ সাইট | n\n20 | 16000 | ২০ সাইট | n",
        );
        // Single-site _prolex_price (main displayed price) — synced to tier 1.
        $single_price = array(
            'wp-compressor-pro' => '1500',
            'wp-rocket'         => '300',
            'omgf-pro'          => '1000',
            'pixelyoursite-pro' => '1000',
        );
        foreach ( $overrides as $slug => $tiers ) {
            $p = get_page_by_path( $slug, OBJECT, 'prolex_product' );
            if ( $p ) {
                update_post_meta( $p->ID, '_prolex_tiers', $tiers );
                if ( isset( $single_price[ $slug ] ) ) {
                    update_post_meta( $p->ID, '_prolex_price', $single_price[ $slug ] );
                }
            }
        }
        update_option( $flag, time(), false );
    }
    add_action( 'init', 'prolex_one_shot_product_tier_overrides', 99 );
}

if ( ! function_exists( 'prolex_one_shot_product_feature_overrides' ) ) {
    function prolex_one_shot_product_feature_overrides() {
        // Bump the version suffix when adding a new override below.
        $flag = 'prolex_feature_overrides_v4';
        if ( get_option( $flag ) ) return;

        $overrides = array(
            'divi' => array(
                'Divi Visual Builder — front-end real-time drag & drop এডিটিং',
                'Divi Theme Builder — Header, Footer ও Custom Template-এর পূর্ণ কন্ট্রোল',
                '২০০+ Pre-made Layout Packs — এক ক্লিকে সম্পূর্ণ সাইট ইম্পোর্ট',
                '২,০০০+ Pre-designed Page Layouts — ready-to-use ডিজাইন লাইব্রেরি',
                '৪০+ Content Modules — Slider, Portfolio, Pricing Table সহ পূর্ণ সেট',
                'Divi Leads — built-in A/B Split Testing টুল',
                'Role Editor — user role অনুযায়ী permission কন্ট্রোল',
                'Bloom Email Opt-in Plugin — free, সম্পূর্ণ bundled',
                'Monarch Social Sharing Plugin — free, সম্পূর্ণ bundled',
                'WooCommerce Modules — shop পেজের সম্পূর্ণ কাস্টমাইজেশন',
                'Global Colors ও Typography — site-wide consistent ডিজাইন সিস্টেম',
                'Responsive Editing — Desktop, Tablet ও Mobile preview',
                'Custom CSS Control — প্রতিটি element-এ আলাদা CSS সুবিধা',
                'Hover Effects ও Built-in Animations — কোডিং ছাড়া animation',
                'SEO-friendly Clean Code — দ্রুত index ও ভালো ranking',
                'RTL ও Multi-language Support — WPML / Polylang compatible',
                'Right-click Options ও Copy-Paste Styling — ১০× দ্রুত workflow',
                'Inline Text Editing — সরাসরি পেজে লেখার সুবিধা',
                'Find & Replace Tool — Builder থেকেই content ও style রিপ্লেস',
                'Lifetime Free Updates — Original License, lifetime সাপোর্ট',
            ),
            'greenshift-wp' => array(
                '১০০+ Advanced Gutenberg Blocks — Gutenberg-এর সবচেয়ে বড় Pro block toolkit',
                'GSAP Animation Builder — কোডিং ছাড়াই professional-grade entrance/exit animation',
                'ScrollTrigger Timeline — scroll-এর সাথে synced complex animation sequence',
                '3D Tilt, Parallax ও Mouse-track Effects — modern interactive hover',
                'Query Loop Pro — Custom Post Type, ACF, MetaBox, Pods থেকে dynamic listing',
                'Dynamic Data Binding — যেকোনো block-এ post meta / ACF field bind',
                'SVG & Shape Generator — animated SVG divider, blob, wave, pattern',
                'Lottie Animation Block — JSON lottie file সরাসরি Gutenberg-এ',
                'Built-in Icon Library — ১০,০০০+ SVG icon (Font Awesome, Material, Bootstrap, Iconify)',
                'Image Optimization Engine — auto WebP / AVIF conversion + lazy load',
                'Critical CSS Generator — above-the-fold CSS অটো inline, PageSpeed boost',
                'Local Google Fonts — privacy-friendly, GDPR-compliant font hosting',
                'WooCommerce Blocks Pro — single product, mini-cart, filter, query block',
                'Conditional Display Logic — device, role, date, URL, cookie ভিত্তিক show/hide',
                'Custom CSS in Editor — block-level CSS edit directly inside Gutenberg',
                'Headline Typewriter / Split Text Effects — animated text reveal',
                'Infinite Carousel & Logo Slider — Swiper-powered, fully responsive',
                'Mega Menu Builder — Gutenberg-native dropdown nav builder',
                'Tabs, Accordion, Toggle, Counter, Progress Bar Blocks — সব essential UI',
                'Sticky / Fixed Positioning Controls — scroll-এর সাথে element fix',
                'Pre-built Template Library — ৫০০+ ready-to-import section ও page',
                'Lifetime Free Updates — Original License key, যত আপডেট আসুক free',
            ),
        );
        foreach ( $overrides as $slug => $features ) {
            $p = get_page_by_path( $slug, OBJECT, 'prolex_product' );
            if ( $p ) update_post_meta( $p->ID, '_prolex_features', implode( "\n", $features ) );
        }
        update_option( $flag, time(), false );
    }
    add_action( 'init', 'prolex_one_shot_product_feature_overrides', 99 );
}

if ( ! function_exists( 'prolex_get_recent_articles_real' ) ) {
    function prolex_get_recent_articles( $limit = 3 ) {
        $cache_key = 'prolex_recent_articles_' . (int) $limit;
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) return $cached;

        $q = new WP_Query( array(
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => (int) $limit,
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ) );

        $items = array();
        foreach ( $q->posts as $post ) {
            $items[] = array(
                'id'        => $post->ID,
                'title'     => $post->post_title,
                'url'       => get_permalink( $post->ID ),
                'excerpt'   => wp_trim_words( wp_strip_all_tags( $post->post_excerpt ?: $post->post_content ), 22, '…' ),
                'img'       => get_the_post_thumbnail_url( $post->ID, 'medium' ) ?: '',
                'date'      => get_the_date( '', $post->ID ),
                'author'    => get_the_author_meta( 'display_name', $post->post_author ),
                'cat'       => ( $c = get_the_category( $post->ID ) ) ? $c[0]->name : '',
            );
        }
        set_transient( $cache_key, $items, 10 * MINUTE_IN_SECONDS );
        return $items;
    }
}

/**
 * Product categories for mega-menu. Uses 'product_cat' (WC & prolex_product share it).
 */
if ( ! function_exists( 'prolex_get_product_categories' ) ) {
    function prolex_get_product_categories( $limit = 12 ) {
        $cache_key = 'prolex_product_cats_' . (int) $limit;
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) return $cached;

        if ( ! taxonomy_exists( 'product_cat' ) ) return array();

        $terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'number'     => (int) $limit,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ) );
        if ( is_wp_error( $terms ) || empty( $terms ) ) return array();

        $items = array();
        foreach ( $terms as $t ) {
            $items[] = array(
                'name'  => $t->name,
                'slug'  => $t->slug,
                'url'   => get_term_link( $t ),
                'count' => (int) $t->count,
            );
        }
        set_transient( $cache_key, $items, HOUR_IN_SECONDS );
        return $items;
    }
}

/**
 * Invalidate caches when content changes.
 */
add_action( 'save_post',        'prolex_flush_auto_content_cache' );
add_action( 'deleted_post',     'prolex_flush_auto_content_cache' );
add_action( 'edited_term',      'prolex_flush_auto_content_cache' );
add_action( 'created_term',     'prolex_flush_auto_content_cache' );
add_action( 'delete_term',      'prolex_flush_auto_content_cache' );
if ( ! function_exists( 'prolex_flush_auto_content_cache' ) ) {
    function prolex_flush_auto_content_cache() {
        global $wpdb;
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_prolex_dyn_products_%' OR option_name LIKE '_transient_timeout_prolex_dyn_products_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_prolex_recent_articles_%' OR option_name LIKE '_transient_timeout_prolex_recent_articles_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_prolex_product_cats_%' OR option_name LIKE '_transient_timeout_prolex_product_cats_%'" );
    }
}

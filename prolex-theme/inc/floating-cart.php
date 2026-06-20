<?php
/**
 * Themes Plugin Pixel Perfect — Floating Cart Interface
 *
 * Adds a customizable floating cart icon (FAB) + slide-in drawer rendered on
 * every front-end page. Reads/writes the existing localStorage cart
 * (pp_cart_v1) so it is fully compatible with current cart logic.
 *
 * Features (all toggle/configure via Appearance → Customize → "Floating Cart"):
 *   - Floating cart icon position: bottom-right / bottom-left / disabled
 *   - Free shipping progress bar with threshold
 *   - Product recommendations (related from same category)
 *   - Coupon field: minimized / traditional / disabled
 *   - Subtotal + total display
 *   - Text customization (titles, labels, placeholders)
 *   - Styling: accent color, drawer width, animation speed
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* -----------------------------------------------------------
 * Settings helper
 * --------------------------------------------------------- */
function prolex_fc_defaults() {
    return array(
        // master
        'enabled'              => 1,
        'position'             => 'bottom-right', // bottom-right | bottom-left | disabled
        // shipping progress
        'shipping_enabled'     => 1,
        'shipping_threshold'   => 2000, // BDT
        'shipping_label_pre'   => '🎁 ফ্রি বোনাস আনলক করতে আর %s প্রয়োজন',
        'shipping_label_done'  => '🎉 ফ্রি বোনাস আনলক হয়েছে!',
        // mode preset (digital_bonus | free_shipping) — only affects suggested wording, not logic
        'mode'                 => 'digital_bonus',
        // Auto-apply coupon when threshold met
        'auto_coupon_code'     => 'WELCOME5',
        'auto_coupon_remove'   => 0, // WELCOME5 stays once applied; admin can flip back
        'auto_coupon_always'   => 1, // try auto-apply on every cart open (not only on shipping unlock)
        // Unlock toast
        'unlock_toast_enabled' => 1,
        'unlock_toast_text'    => '🎉 অভিনন্দন! আপনি ফ্রি বোনাস আনলক করেছেন।',
        // Show progress widget on cart / checkout pages
        'progress_on_cart'     => 1,
        'progress_on_checkout' => 1,
        // recommendations
        'recos_enabled'        => 1,
        'recos_title'          => 'আপনার জন্য suggestion',
        'recos_limit'          => 4,
        // coupon
        'coupon_style'         => 'minimized', // minimized | traditional | disabled
        'coupon_label'         => 'কুপন কোড আছে?',
        'coupon_placeholder'   => 'কুপন কোড লিখুন',
        'coupon_apply'         => 'অ্যাপ্লাই',
        // totals
        'totals_subtotal_label'=> 'সাবটোটাল',
        'totals_discount_label'=> 'ডিসকাউন্ট',
        'totals_shipping_label'=> 'ডেলিভারি',
        'totals_total_label'   => 'মোট',
        'totals_free_label'    => 'ফ্রি',
        // text
        'drawer_title'         => 'আপনার কার্ট',
        'drawer_empty_title'   => 'আপনার কার্ট খালি',
        'drawer_empty_text'    => 'প্রোডাক্ট ব্রাউজ করে কিছু যোগ করুন।',
        'drawer_empty_cta'     => 'শপে যান',
        'checkout_label'       => 'চেকআউট →',
        'view_cart_label'      => 'কার্ট দেখুন',
        'remove_label'         => 'সরান',
        // styling
        'accent'               => '#16a34a',
        'drawer_width'         => 420,         // px
        'animation_ms'         => 320,
    );
}
function prolex_fc_get( $key, $fallback = null ) {
    $defs = prolex_fc_defaults();
    $val  = get_theme_mod( 'prolex_fc_' . $key, isset( $defs[ $key ] ) ? $defs[ $key ] : $fallback );
    return $val;
}

/**
 * Normalize the "amount left" progress label so it ALWAYS contains the %s
 * placeholder. Self-heals admin mistakes (e.g. someone pastes a URL into the
 * Customizer field and wipes out %s). Without this guard, JS .replace('%s', …)
 * silently no-ops and customers see a raw URL or a meaningless static string.
 */
function prolex_fc_normalize_label_pre( $val ) {
    $val = (string) $val;
    // Strip any URL tokens admins may have pasted into the label (e.g. a
    // theme path), then collapse the resulting whitespace. Customers must
    // only ever see prose + the %s amount placeholder.
    if ( $val !== '' && preg_match( '#https?://\S+#i', $val ) ) {
        $val = preg_replace( '#https?://\S+#i', '', $val );
        $val = preg_replace( '/\s+/u', ' ', (string) $val );
        $val = trim( (string) $val );
    }
    if ( $val === '' || strpos( $val, '%s' ) === false ) {
        $defs = prolex_fc_defaults();
        // If the broken value at least has Bangla text, append %s before "প্রয়োজন";
        // otherwise fall back to the canonical default.
        if ( $val !== '' && strpos( $val, 'প্রয়োজন' ) !== false ) {
            return preg_replace( '/\s*প্রয়োজন\b/u', ' %s প্রয়োজন', $val, 1 );
        }
        return $defs['shipping_label_pre'];
    }
    return $val;
}

/* -----------------------------------------------------------
 * Customizer
 * --------------------------------------------------------- */
add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_panel( 'prolex_fc_panel', array(
        'title'    => __( 'Floating Cart', 'prolex' ),
        'priority' => 95,
    ) );

    $sections = array(
        'core'     => __( 'Floating Cart — General', 'prolex' ),
        'shipping' => __( 'Floating Cart — Free Shipping', 'prolex' ),
        'recos'    => __( 'Floating Cart — Recommendations', 'prolex' ),
        'coupon'   => __( 'Floating Cart — Coupon', 'prolex' ),
        'text'     => __( 'Floating Cart — Text & Labels', 'prolex' ),
        'style'    => __( 'Floating Cart — Styling', 'prolex' ),
    );
    foreach ( $sections as $slug => $title ) {
        $wp_customize->add_section( 'prolex_fc_' . $slug, array(
            'title' => $title, 'panel' => 'prolex_fc_panel',
        ) );
    }

    $defs = prolex_fc_defaults();
    $fields = array(
        // section => array( key => array(label, type, choices?) )
        'core' => array(
            'enabled'  => array( 'Enable Floating Cart',          'checkbox' ),
            'position' => array( 'Icon Position',                 'select', array(
                'bottom-right' => 'Bottom Right',
                'bottom-left'  => 'Bottom Left',
                'disabled'     => 'Hide icon (drawer still opens via cart links)',
            ) ),
        ),
        'shipping' => array(
            'shipping_enabled'    => array( 'Show progress bar', 'checkbox' ),
            'mode'                => array( 'Mode preset', 'select', array(
                'digital_bonus' => 'Digital bonus (recommended for license/theme stores)',
                'free_shipping' => 'Free shipping (physical goods)',
            ) ),
            'shipping_threshold'  => array( 'Threshold amount (BDT)',          'number' ),
            'shipping_label_pre'  => array( 'Progress text (%s = amount left)','text' ),
            'shipping_label_done' => array( 'Unlocked text',                   'text' ),
            'auto_coupon_code'    => array( 'Auto-apply coupon code on unlock (leave blank to disable)', 'text' ),
            'auto_coupon_remove'  => array( 'Remove auto coupon if cart drops below threshold', 'checkbox' ),
            'unlock_toast_enabled'=> array( 'Show toast banner on unlock', 'checkbox' ),
            'unlock_toast_text'   => array( 'Toast banner text', 'text' ),
            'progress_on_cart'    => array( 'Show progress widget on Cart page', 'checkbox' ),
            'progress_on_checkout'=> array( 'Show progress widget on Checkout page', 'checkbox' ),
        ),
        'recos' => array(
            'recos_enabled' => array( 'Show product recommendations', 'checkbox' ),
            'recos_title'   => array( 'Section heading',              'text' ),
            'recos_limit'   => array( 'Number of items (1–8)',        'number' ),
        ),
        'coupon' => array(
            'coupon_style'       => array( 'Coupon field style', 'select', array(
                'minimized'  => 'Minimized (click to expand)',
                'traditional'=> 'Traditional (always visible)',
                'disabled'   => 'Disabled (hide field)',
            ) ),
            'coupon_label'       => array( 'Label / toggle text', 'text' ),
            'coupon_placeholder' => array( 'Input placeholder',   'text' ),
            'coupon_apply'       => array( 'Apply button label',  'text' ),
        ),
        'text' => array(
            'drawer_title'           => array( 'Drawer title',           'text' ),
            'drawer_empty_title'     => array( 'Empty state — title',    'text' ),
            'drawer_empty_text'      => array( 'Empty state — text',     'text' ),
            'drawer_empty_cta'       => array( 'Empty state — CTA',      'text' ),
            'checkout_label'         => array( 'Checkout button',        'text' ),
            'view_cart_label'        => array( 'View cart link',         'text' ),
            'remove_label'           => array( 'Remove (aria-label)',    'text' ),
            'totals_subtotal_label'  => array( 'Subtotal label',         'text' ),
            'totals_discount_label'  => array( 'Discount label',         'text' ),
            'totals_shipping_label'  => array( 'Shipping label',         'text' ),
            'totals_total_label'     => array( 'Total label',            'text' ),
            'totals_free_label'      => array( '“Free” word',            'text' ),
        ),
        'style' => array(
            'accent'         => array( 'Accent color',         'color' ),
            'drawer_width'   => array( 'Drawer width (280–560 px)', 'number' ),
            'animation_ms'   => array( 'Animation speed (ms, 120–800)', 'number' ),
        ),
    );

    foreach ( $fields as $section => $items ) {
        foreach ( $items as $key => $cfg ) {
            $label   = $cfg[0];
            $type    = $cfg[1];
            $choices = isset( $cfg[2] ) ? $cfg[2] : null;
            $default = isset( $defs[ $key ] ) ? $defs[ $key ] : '';
            $sanitize = 'sanitize_text_field';
            if ( $type === 'checkbox' ) $sanitize = 'wp_validate_boolean';
            if ( $type === 'number' )   $sanitize = 'absint';
            if ( $type === 'color' )    $sanitize = 'sanitize_hex_color';
            // Special: progress label must keep %s placeholder.
            if ( $key === 'shipping_label_pre' ) {
                $sanitize = function( $v ) {
                    return prolex_fc_normalize_label_pre( sanitize_text_field( $v ) );
                };
            }

            $wp_customize->add_setting( 'prolex_fc_' . $key, array(
                'default'           => $default,
                'sanitize_callback' => $sanitize,
                'transport'         => 'refresh',
            ) );

            if ( $type === 'color' ) {
                $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'prolex_fc_' . $key, array(
                    'label' => $label, 'section' => 'prolex_fc_' . $section,
                ) ) );
            } else {
                $args = array( 'label' => $label, 'section' => 'prolex_fc_' . $section, 'type' => $type );
                if ( $choices ) { $args['choices'] = $choices; }
                $wp_customize->add_control( 'prolex_fc_' . $key, $args );
            }
        }
    }
} );

/* -----------------------------------------------------------
 * Recommendations REST endpoint — returns related products
 *   /wp-json/prolex/v1/fc-recos?ids=1,2,3&cat=themes&limit=4
 * --------------------------------------------------------- */
add_action( 'rest_api_init', function () {
    register_rest_route( 'prolex/v1', '/fc-recos', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'args'                => array(
            'ids'   => array( 'type' => 'string', 'default' => '' ),
            'cat'   => array( 'type' => 'string', 'default' => '' ),
            'limit' => array( 'type' => 'integer', 'default' => 4 ),
        ),
        'callback' => function ( $req ) {
            $exclude_slugs = array_filter( array_map( 'sanitize_title', explode( ',', (string) $req->get_param( 'ids' ) ) ) );
            $cat   = sanitize_title( (string) $req->get_param( 'cat' ) );
            $limit = max( 1, min( 8, (int) $req->get_param( 'limit' ) ?: 4 ) );

            $args = array(
                'post_type'      => 'prolex_product',
                'posts_per_page' => $limit,
                'orderby'        => 'rand',
                'no_found_rows'  => true,
                'post_status'    => 'publish',
            );
            if ( $exclude_slugs ) {
                $args['post_name__not_in'] = $exclude_slugs;
            }
            if ( $cat ) {
                $args['tax_query'] = array( array(
                    'taxonomy' => 'prolex_cat',
                    'field'    => 'slug',
                    'terms'    => $cat,
                ) );
            }
            $q = new WP_Query( $args );
            $out = array();
            foreach ( $q->posts as $p ) {
                $price = (int) get_post_meta( $p->ID, '_prolex_price', true );
                $out[] = array(
                    'id'    => $p->post_name,
                    'name'  => get_the_title( $p ),
                    'url'   => get_permalink( $p ),
                    'img'   => get_the_post_thumbnail_url( $p, 'medium' ) ?: '',
                    'price' => $price,
                    'price_label' => '৳' . number_format( $price ),
                    'cat'   => $cat,
                );
            }
            // Fallback: ignore exclude if nothing matched (e.g. small catalogue).
            if ( empty( $out ) && $exclude_slugs ) {
                unset( $args['post_name__not_in'] );
                $q2 = new WP_Query( $args );
                foreach ( $q2->posts as $p ) {
                    $price = (int) get_post_meta( $p->ID, '_prolex_price', true );
                    $out[] = array(
                        'id'   => $p->post_name,
                        'name' => get_the_title( $p ),
                        'url'  => get_permalink( $p ),
                        'img'  => get_the_post_thumbnail_url( $p, 'medium' ) ?: '',
                        'price'=> $price,
                        'price_label' => '৳' . number_format( $price ),
                        'cat'  => $cat,
                    );
                }
            }
            return rest_ensure_response( $out );
        },
    ) );
} );

/* -----------------------------------------------------------
 * Enqueue + inline config
 * --------------------------------------------------------- */
add_action( 'wp_enqueue_scripts', function () {
    if ( ! prolex_fc_get( 'enabled' ) ) return;

    wp_enqueue_style(
        'prolex-floating-cart',
        PROLEX_URI . '/assets/css/floating-cart.css',
        array( 'prolex-main' ),
        PROLEX_VERSION
    );
    wp_enqueue_script(
        'prolex-floating-cart',
        PROLEX_URI . '/assets/js/floating-cart.js',
        array( 'prolex-main' ),
        PROLEX_VERSION,
        true
    );

    $config = array(
        'restUrl'      => esc_url_raw( rest_url( 'prolex/v1/fc-recos' ) ),
        'cartUrl'      => esc_url_raw( home_url( '/cart/' ) ),
        'checkoutUrl'  => esc_url_raw( home_url( '/checkout/' ) ),
        'shopUrl'      => esc_url_raw( home_url( '/shop/' ) ),
        'position'     => prolex_fc_get( 'position' ),
        'shipping'     => array(
            'enabled'        => (bool) prolex_fc_get( 'shipping_enabled' ),
            'threshold'      => (int)  prolex_fc_get( 'shipping_threshold' ),
            'labelPre'       => prolex_fc_normalize_label_pre( prolex_fc_get( 'shipping_label_pre' ) ),
            'labelDone'      => (string) prolex_fc_get( 'shipping_label_done' ),
            'mode'           => (string) prolex_fc_get( 'mode' ),
            'autoCoupon'     => strtoupper( trim( (string) prolex_fc_get( 'auto_coupon_code' ) ) ),
            'autoCouponRm'   => (bool) prolex_fc_get( 'auto_coupon_remove' ),
            'autoCouponAlways' => (bool) prolex_fc_get( 'auto_coupon_always' ),
            'toastEnabled'   => (bool) prolex_fc_get( 'unlock_toast_enabled' ),
            'toastText'      => (string) prolex_fc_get( 'unlock_toast_text' ),
        ),
        'ajaxUrl'      => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
        'recos'        => array(
            'enabled' => (bool) prolex_fc_get( 'recos_enabled' ),
            'title'   => (string) prolex_fc_get( 'recos_title' ),
            'limit'   => max( 1, min( 8, (int) prolex_fc_get( 'recos_limit' ) ?: 4 ) ),
        ),
        'coupon'       => array(
            'style'       => prolex_fc_get( 'coupon_style' ),
            'label'       => (string) prolex_fc_get( 'coupon_label' ),
            'placeholder' => (string) prolex_fc_get( 'coupon_placeholder' ),
            'apply'       => (string) prolex_fc_get( 'coupon_apply' ),
        ),
        'text'         => array(
            'drawerTitle'   => (string) prolex_fc_get( 'drawer_title' ),
            'emptyTitle'    => (string) prolex_fc_get( 'drawer_empty_title' ),
            'emptyText'     => (string) prolex_fc_get( 'drawer_empty_text' ),
            'emptyCta'      => (string) prolex_fc_get( 'drawer_empty_cta' ),
            'checkout'      => (string) prolex_fc_get( 'checkout_label' ),
            'viewCart'      => (string) prolex_fc_get( 'view_cart_label' ),
            'remove'        => (string) prolex_fc_get( 'remove_label' ),
            'subtotal'      => (string) prolex_fc_get( 'totals_subtotal_label' ),
            'discount'      => (string) prolex_fc_get( 'totals_discount_label' ),
            'shipping'      => (string) prolex_fc_get( 'totals_shipping_label' ),
            'total'         => (string) prolex_fc_get( 'totals_total_label' ),
            'free'          => (string) prolex_fc_get( 'totals_free_label' ),
        ),
    );
    wp_localize_script( 'prolex-floating-cart', 'PROLEX_FC', $config );

    // Inline style variables — accent color, drawer width, animation speed.
    $accent  = sanitize_hex_color( prolex_fc_get( 'accent' ) ) ?: '#16a34a';
    $width   = max( 280, min( 560, (int) prolex_fc_get( 'drawer_width' ) ?: 420 ) );
    $ms      = max( 120, min( 800, (int) prolex_fc_get( 'animation_ms' ) ?: 320 ) );
    $css = sprintf(
        ':root{--fc-accent:%s;--fc-width:%dpx;--fc-anim:%dms;}',
        esc_attr( $accent ), $width, $ms
    );
    wp_add_inline_style( 'prolex-floating-cart', $css );
}, 20 );

/* -----------------------------------------------------------
 * Defer floating-cart JS
 * --------------------------------------------------------- */
add_filter( 'script_loader_tag', function ( $tag, $handle ) {
    if ( $handle === 'prolex-floating-cart' && strpos( $tag, ' defer' ) === false ) {
        return str_replace( ' src', ' defer src', $tag );
    }
    return $tag;
}, 10, 2 );

/* -----------------------------------------------------------
 * Drawer markup in footer
 * --------------------------------------------------------- */
add_action( 'wp_footer', function () {
    if ( ! prolex_fc_get( 'enabled' ) ) return;
    $pos = prolex_fc_get( 'position' );
    $show_fab = in_array( $pos, array( 'bottom-right', 'bottom-left' ), true );
    ?>
    <?php if ( $show_fab ) : ?>
    <button type="button" class="prolex-fc-fab prolex-fc-fab--<?php echo esc_attr( $pos ); ?>" data-fc-open
        aria-label="<?php esc_attr_e( 'Open cart', 'prolex' ); ?>">
        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
            <path d="M6 6h15l-1.5 9h-12L6 6Zm0 0L5 3H2m6 18a1 1 0 100-2 1 1 0 000 2Zm10 0a1 1 0 100-2 1 1 0 000 2Z"
                fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="prolex-fc-fab__badge" data-cart-count data-fc-count hidden>0</span>
    </button>
    <?php endif; ?>

    <div class="prolex-fc-root" data-fc-root aria-hidden="true">
        <div class="prolex-fc-backdrop" data-fc-close></div>
        <aside class="prolex-fc-drawer" role="dialog" aria-modal="true" aria-labelledby="prolex-fc-title">
            <header class="prolex-fc-drawer__head">
                <h2 id="prolex-fc-title"><?php echo esc_html( prolex_fc_get( 'drawer_title' ) ); ?>
                    <span class="prolex-fc-drawer__count" data-fc-count-text>(0)</span>
                </h2>
                <button type="button" class="prolex-fc-drawer__x" data-fc-close
                    aria-label="<?php esc_attr_e( 'Close cart', 'prolex' ); ?>">×</button>
            </header>

            <?php if ( prolex_fc_get( 'shipping_enabled' ) ) : ?>
            <div class="prolex-fc-ship" data-fc-ship>
                <p class="prolex-fc-ship__msg" data-fc-ship-msg></p>
                <div class="prolex-fc-ship__bar"><span data-fc-ship-fill></span></div>
            </div>
            <?php endif; ?>

            <div class="prolex-fc-drawer__body" data-fc-body>
                <!-- empty state -->
                <div class="prolex-fc-empty" data-fc-empty hidden>
                    <div class="prolex-fc-empty__icon">🛒</div>
                    <h3><?php echo esc_html( prolex_fc_get( 'drawer_empty_title' ) ); ?></h3>
                    <p><?php echo esc_html( prolex_fc_get( 'drawer_empty_text' ) ); ?></p>
                    <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" class="prolex-fc-btn prolex-fc-btn--primary">
                        <?php echo esc_html( prolex_fc_get( 'drawer_empty_cta' ) ); ?> →
                    </a>
                </div>
                <!-- items -->
                <ul class="prolex-fc-items" data-fc-items></ul>

                <?php if ( prolex_fc_get( 'recos_enabled' ) ) : ?>
                <section class="prolex-fc-recos" data-fc-recos hidden>
                    <h4 class="prolex-fc-recos__title"><?php echo esc_html( prolex_fc_get( 'recos_title' ) ); ?></h4>
                    <ul class="prolex-fc-recos__list" data-fc-recos-list></ul>
                </section>
                <?php endif; ?>
            </div>

            <footer class="prolex-fc-foot" data-fc-foot hidden>
                <p class="prolex-fc-tier" data-fc-tier hidden></p>
                <?php
                $coupon_style = prolex_fc_get( 'coupon_style' );
                if ( $coupon_style !== 'disabled' ) : ?>
                <div class="prolex-fc-coupon prolex-fc-coupon--<?php echo esc_attr( $coupon_style ); ?>" data-fc-coupon>
                    <?php if ( $coupon_style === 'minimized' ) : ?>
                        <button type="button" class="prolex-fc-coupon__toggle" data-fc-coupon-toggle aria-expanded="false">
                            🎟 <?php echo esc_html( prolex_fc_get( 'coupon_label' ) ); ?>
                        </button>
                    <?php else : ?>
                        <label class="prolex-fc-coupon__label"><?php echo esc_html( prolex_fc_get( 'coupon_label' ) ); ?></label>
                    <?php endif; ?>
                    <div class="prolex-fc-coupon__row" <?php echo $coupon_style === 'minimized' ? 'hidden' : ''; ?>>
                        <input type="text" class="prolex-fc-coupon__input" data-fc-coupon-input
                            placeholder="<?php echo esc_attr( prolex_fc_get( 'coupon_placeholder' ) ); ?>"
                            autocomplete="off">
                        <button type="button" class="prolex-fc-coupon__apply" data-fc-coupon-apply>
                            <?php echo esc_html( prolex_fc_get( 'coupon_apply' ) ); ?>
                        </button>
                    </div>
                    <p class="prolex-fc-coupon__msg" data-fc-coupon-msg hidden></p>
                </div>
                <?php endif; ?>

                <dl class="prolex-fc-totals">
                    <div><dt><?php echo esc_html( prolex_fc_get( 'totals_subtotal_label' ) ); ?></dt>
                        <dd>৳<span data-fc-subtotal>0</span></dd></div>
                    <div data-fc-discount-row hidden><dt><?php echo esc_html( prolex_fc_get( 'totals_discount_label' ) ); ?></dt>
                        <dd>− ৳<span data-fc-discount>0</span></dd></div>
                    <?php if ( prolex_fc_get( 'shipping_enabled' ) ) : ?>
                    <div><dt><?php echo esc_html( prolex_fc_get( 'totals_shipping_label' ) ); ?></dt>
                        <dd data-fc-shipping><?php echo esc_html( prolex_fc_get( 'totals_free_label' ) ); ?></dd></div>
                    <?php endif; ?>
                    <div class="prolex-fc-totals__grand"><dt><?php echo esc_html( prolex_fc_get( 'totals_total_label' ) ); ?></dt>
                        <dd>৳<span data-fc-total>0</span></dd></div>
                </dl>

                <div class="prolex-fc-cta">
                    <a href="<?php echo esc_url( home_url( '/cart/' ) ); ?>" class="prolex-fc-btn prolex-fc-btn--ghost">
                        <?php echo esc_html( prolex_fc_get( 'view_cart_label' ) ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/checkout/' ) ); ?>" class="prolex-fc-btn prolex-fc-btn--primary">
                        <?php echo esc_html( prolex_fc_get( 'checkout_label' ) ); ?>
                    </a>
                </div>
            </footer>
        </aside>
    </div>
    <?php
}, 50 );

/* -----------------------------------------------------------
 * Inline progress widget for cart / checkout pages
 * --------------------------------------------------------- */
function prolex_fc_render_inline_progress() {
    if ( ! prolex_fc_get( 'enabled' ) || ! prolex_fc_get( 'shipping_enabled' ) ) return '';
    ob_start(); ?>
    <div class="prolex-fc-inline-progress" data-fc-inline style="display:none">
        <div class="prolex-fc-ship" data-fc-ship hidden>
            <p class="prolex-fc-ship__msg" data-fc-ship-msg></p>
            <div class="prolex-fc-ship__bar"><span data-fc-ship-fill></span></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

add_action( 'wp_footer', function () {
    if ( ! prolex_fc_get( 'enabled' ) || ! prolex_fc_get( 'shipping_enabled' ) ) return;
    $on_cart     = is_page_template( 'page-cart.php' )     && prolex_fc_get( 'progress_on_cart' );
    $on_checkout = is_page_template( 'page-checkout.php' ) && prolex_fc_get( 'progress_on_checkout' );
    if ( ! $on_cart && ! $on_checkout ) return;
    // Move inline progress to top of cart/checkout main wrap via tiny JS so it doesn't depend on theme template edits.
    $html = prolex_fc_render_inline_progress();
    if ( ! $html ) return;
    $target = $on_cart ? '[data-cart-root]' : '.pp-checkout, [data-checkout-root], main#primary';
    ?>
    <script>
    (function(){
        var html = <?php echo wp_json_encode( $html ); ?>;
        var sel  = <?php echo wp_json_encode( $target ); ?>;
        document.addEventListener('DOMContentLoaded', function(){
            var host = document.querySelector(sel);
            if (!host || host.querySelector('[data-fc-inline]')) return;
            var wrap = document.createElement('div');
            wrap.innerHTML = html;
            host.insertBefore(wrap.firstElementChild, host.firstChild);
        });
    })();
    </script>
    <?php
}, 60 );


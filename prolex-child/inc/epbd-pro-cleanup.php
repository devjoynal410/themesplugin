<?php
/**
 * EPBD Professional Cleanup
 *
 * Site-owner-driven UX cleanup that removes the noisy marquee ticker,
 * live clock, exit-intent discount popup and top offer strip, hides the
 * single-product WhatsApp button (cart-first workflow), and lets the
 * navbar switch from the dark glass to a light brand look — all
 * controlled from Appearance → Customize → "🧹 EPBD Professional
 * Cleanup". No hardcoded values; every label/colour/toggle is filterable
 * via theme_mod so the site owner can change them without editing code.
 *
 * @package PixelPerfectChild
 * @since   1.7.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------------ */
/* 0. One-shot migration (v1.7.1): force-hide static announcement     */
/*    strip for installs that had it ON by default in v1.7.0.         */
/* ------------------------------------------------------------------ */
add_action( 'init', function () {
    if ( get_option( 'epbd_clean_strip_off_migrated_171' ) ) { return; }
    remove_theme_mod( 'epbd_clean_static_strip' );
    set_theme_mod( 'epbd_clean_static_strip', 0 );
    update_option( 'epbd_clean_strip_off_migrated_171', 1, true );
}, 5 );

/* ------------------------------------------------------------------ */
/* 1. Force clean defaults for parent-theme CRO toggles (no popup spam) */
/* ------------------------------------------------------------------ */

/** Disable parent CRO top offer strip by default (user-overridable). */
add_filter( 'theme_mod_prolex_cro_strip_enable', function ( $v ) {
    if ( $v === false || $v === null || $v === '' ) {
        return (int) get_theme_mod( 'epbd_clean_cro_strip', 0 );
    }
    // Respect customizer-controlled cleanup master switch.
    return (int) get_theme_mod( 'epbd_clean_cro_strip', 0 ) ? 1 : 0;
}, 99 );

/** Disable parent exit-intent discount popup by default. */
add_filter( 'theme_mod_prolex_cro_exit_enable', function () {
    return (int) get_theme_mod( 'epbd_clean_cro_exit', 0 );
}, 99 );

/* ------------------------------------------------------------------ */
/* 2. Static announcement strip (replaces marquee). Off unless enabled */
/* ------------------------------------------------------------------ */

add_action( 'wp_body_open', function () {
    if ( ! get_theme_mod( 'epbd_clean_static_strip', 0 ) ) { return; }
    $text = (string) get_theme_mod(
        'epbd_clean_static_strip_text',
        '✓ Instant Delivery · ✓ Lifetime Updates · ✓ Bangla Support 9am–10pm'
    );
    $bg   = sanitize_hex_color( get_theme_mod( 'epbd_clean_static_strip_bg',   '#f8f9fa' ) ) ?: '#f8f9fa';
    $fg   = sanitize_hex_color( get_theme_mod( 'epbd_clean_static_strip_fg',   '#212529' ) ) ?: '#212529';
    if ( $text === '' ) { return; }
    printf(
        '<div class="epbd-clean-strip" role="note" style="background:%1$s;color:%2$s">%3$s</div>',
        esc_attr( $bg ),
        esc_attr( $fg ),
        esc_html( $text )
    );
}, 1 );

/* ------------------------------------------------------------------ */
/* 3. Inline cleanup CSS — marquee/clock/product-WA hide + light nav  */
/* ------------------------------------------------------------------ */

add_action( 'wp_head', function () {
    $hide_marquee = (int) get_theme_mod( 'epbd_clean_hide_marquee', 1 );
    $hide_clock   = (int) get_theme_mod( 'epbd_clean_hide_liveclock', 1 );
    $hide_prod_wa = (int) get_theme_mod( 'epbd_clean_hide_product_wa', 1 );
    $light_nav    = (int) get_theme_mod( 'epbd_clean_light_navbar', 0 );

    $nav_bg    = sanitize_hex_color( get_theme_mod( 'epbd_clean_nav_bg',    '#ffffff' ) ) ?: '#ffffff';
    $nav_fg    = sanitize_hex_color( get_theme_mod( 'epbd_clean_nav_fg',    '#1f2937' ) ) ?: '#1f2937';
    $nav_hover = sanitize_hex_color( get_theme_mod( 'epbd_clean_nav_hover', '#2563eb' ) ) ?: '#2563eb';

    $css = '';
    // v1.7.4 — base `.epbd-clean-strip` rule itself is now opt-in. Emit it only
    // when the static strip is enabled OR the new "Allow base strip CSS" toggle
    // is on. Default off → zero masthead-family CSS ships on the homepage.
    $emit_strip_css = (int) get_theme_mod( 'epbd_clean_static_strip', 0 )
        || (int) get_theme_mod( 'epbd_clean_allow_strip_css', 0 );
    if ( $emit_strip_css ) {
        $css .= '.epbd-clean-strip{font:600 12px/1.4 "Hind Siliguri","Noto Sans Bengali",ui-sans-serif,system-ui,sans-serif;letter-spacing:.02em;text-align:center;padding:9px 16px;border-bottom:1px solid rgba(0,0,0,.06)}';
    }

    // v1.7.3 — only emit .epbd-mast__* overrides when the vintage masthead is
    // actually rendered (opt-in via "Show vintage masthead strip" toggle).
    // Otherwise these are dead CSS targeting classes that never appear in DOM.
    $show_mast = (int) get_theme_mod( 'epbd_clean_show_masthead', 0 );
    if ( $show_mast ) {
        if ( $hide_marquee ) {
            $css .= '.epbd-mast__ticker{display:none!important}';
        }
        if ( $hide_clock ) {
            $css .= '.epbd-mast__live{display:none!important}';
            $css .= '@media(min-width:761px){.epbd-mast__row{grid-template-columns:auto 1fr auto;justify-items:start}.epbd-mast__row .epbd-mast__presence{justify-self:end}}';
        }
    }
    if ( $hide_prod_wa ) {
        // Single-product "💬 WhatsApp-এ কথা বলুন" ghost button + license activation WA.
        $css .= '.single-product .ps-btn--ghost[href*="wa.me"],.single-product .ps-licact__btn--ghost[href*="wa.me"]{display:none!important}';
    }
    if ( $light_nav ) {
        $css .= '.epbdg-wrap{--epbdg-bg:' . esc_attr( $nav_bg ) . ';--epbdg-fg:' . esc_attr( $nav_fg ) . ';--epbdg-hover:' . esc_attr( $nav_hover ) . '}';
        $css .= '.epbdg{background:' . esc_attr( $nav_bg ) . '!important;border-bottom:1px solid rgba(0,0,0,.06)!important;box-shadow:0 2px 8px rgba(0,0,0,.06)!important;backdrop-filter:none!important}';
        $css .= '.epbdg__bar,.epbdg__menu-list a,.epbdg__brand,.epbdg__brand-name,.epbdg__brand-tag,.epbdg__login{color:' . esc_attr( $nav_fg ) . '!important}';
        $css .= '.epbdg__menu-list a:hover,.epbdg__menu-list a:focus,.epbdg__login:hover{color:' . esc_attr( $nav_hover ) . '!important}';
        $css .= '.epbdg__cart{background:rgba(0,0,0,.04)!important;border-color:rgba(0,0,0,.08)!important;color:' . esc_attr( $nav_fg ) . '!important}';
        $css .= '.epbdg__cart:hover{background:rgba(37,99,235,.08)!important;border-color:' . esc_attr( $nav_hover ) . '!important;color:' . esc_attr( $nav_hover ) . '!important}';
        $css .= '.epbdg__cta--ghost{background:rgba(0,0,0,.04)!important;color:' . esc_attr( $nav_fg ) . '!important;border-color:rgba(0,0,0,.08)!important}';
    }

    if ( $css ) {
        echo "\n<style id=\"epbd-pro-cleanup\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — values already sanitized.
    }
}, 99 );

/* ------------------------------------------------------------------ */
/* 4. Customizer section — every toggle exposed                       */
/* ------------------------------------------------------------------ */

add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_section( 'epbd_pro_cleanup', array(
        'title'       => __( '🧹 EPBD Professional Cleanup', 'prolex-child' ),
        'priority'    => 22,
        'description' => __(
            'প্রতিটি toggle = ON হলে সেই element/CSS সাইটে যাবে, OFF হলে সম্পূর্ণভাবে remove হবে (HTML + CSS উভয়ই — dead code-ও ship হবে না)।<br><br>'
            . '<strong>OFF অবস্থায় যা যা remove হয়:</strong><br>'
            . '• <em>Show vintage masthead strip</em> OFF → বেইজ paper background, round VERIFIED stamp, live clock, presence pill, marquee ticker — পুরো masthead HTML + ~50 lines inline CSS gone।<br>'
            . '• <em>Show clean static announcement strip</em> OFF → "✓ Instant Delivery · ✓ Lifetime Updates…" strip এবং তার background/text colour CSS gone।<br>'
            . '• <em>Show CRO top offer strip</em> OFF → coupon promo bar gone।<br>'
            . '• <em>Show desktop exit-intent popup</em> OFF → exit popup script + markup gone।<br>'
            . '• <em>Allow base .epbd-clean-strip CSS rule</em> OFF → masthead-family-এর শেষ base CSS rule-টিও আর emit হবে না (default — recommended)।<br>'
            . '• <em>Hide top marquee ticker / Hide live clock</em> ON → masthead on থাকলেও ticker/clock hide হবে।<br>'
            . '• <em>Hide WhatsApp button on product page</em> ON → product page-এর ghost WA button gone (floating WA থাকবে)।<br>'
            . '• <em>Light navbar mode</em> ON → navbar white background + custom colours apply হবে।<br><br>'
            . '<strong>Recommended (cleanest homepage):</strong> সব "Show …" toggle OFF, "Hide …" toggle ON, "Allow base CSS" OFF।',
            'prolex-child'
        ),
    ) );

    $controls = array(
        'epbd_clean_hide_marquee'      => array( 'label' => 'Hide top marquee ticker',           'type' => 'checkbox', 'default' => 1 ),
        'epbd_clean_hide_liveclock'    => array( 'label' => 'Hide live clock / time strip',      'type' => 'checkbox', 'default' => 1 ),
        'epbd_clean_cro_strip'         => array( 'label' => 'Show CRO top offer strip (coupon)', 'type' => 'checkbox', 'default' => 0 ),
        'epbd_clean_cro_exit'          => array( 'label' => 'Show desktop exit-intent popup',    'type' => 'checkbox', 'default' => 0 ),
        'epbd_clean_hide_product_wa'   => array( 'label' => 'Hide WhatsApp button on product page (use floating WA only)', 'type' => 'checkbox', 'default' => 1 ),
        'epbd_clean_static_strip'      => array( 'label' => 'Show clean static announcement strip', 'type' => 'checkbox', 'default' => 0 ),
        'epbd_clean_static_strip_text' => array( 'label' => 'Static announcement text',           'type' => 'text',     'default' => '✓ Instant Delivery · ✓ Lifetime Updates · ✓ Bangla Support 9am–10pm' ),
        'epbd_clean_static_strip_bg'   => array( 'label' => 'Static strip background',            'type' => 'text',     'default' => '#f8f9fa' ),
        'epbd_clean_static_strip_fg'   => array( 'label' => 'Static strip text colour',           'type' => 'text',     'default' => '#212529' ),
        'epbd_clean_light_navbar'      => array( 'label' => 'Light navbar mode (white bg, brand-blue hover)', 'type' => 'checkbox', 'default' => 0 ),
        'epbd_clean_nav_bg'            => array( 'label' => 'Navbar background',                  'type' => 'text',     'default' => '#ffffff' ),
        'epbd_clean_nav_fg'            => array( 'label' => 'Navbar text colour',                 'type' => 'text',     'default' => '#1f2937' ),
        'epbd_clean_nav_hover'         => array( 'label' => 'Navbar hover colour (brand)',        'type' => 'text',     'default' => '#2563eb' ),
        'epbd_clean_show_masthead'     => array( 'label' => 'Show vintage masthead strip (beige paper + round stamp + live clock)', 'type' => 'checkbox', 'default' => 0 ),
        'epbd_clean_allow_strip_css'   => array( 'label' => 'Allow base .epbd-clean-strip CSS rule (off = absolutely no masthead-family CSS ships)', 'type' => 'checkbox', 'default' => 0 ),
    );

    foreach ( $controls as $id => $args ) {
        $sanitize = ( $args['type'] === 'checkbox' )
            ? function ( $v ) { return $v ? 1 : 0; }
            : 'sanitize_text_field';
        $wp_customize->add_setting( $id, array(
            'default'           => $args['default'],
            'sanitize_callback' => $sanitize,
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( $id, array(
            'label'   => $args['label'],
            'section' => 'epbd_pro_cleanup',
            'type'    => $args['type'],
        ) );
    }
}, 50 );
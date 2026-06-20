<?php
/**
 * Sitewide "Order via WhatsApp" button.
 *
 * Drop-in helper used by single product, pricing tiers, mobile sticky bar,
 * archive cards, and any custom template:
 *
 *     echo prolex_wa_order_button( array(
 *         'product'  => get_the_title(),
 *         'variant'  => '৫ সাইট',         // optional
 *         'price'    => 2500,             // optional integer ৳
 *         'url'      => get_permalink(),  // optional, defaults to current
 *         'label'    => 'Order via WhatsApp',
 *         'size'     => 'md',             // sm | md | lg
 *         'block'    => true,             // full-width
 *         'compact'  => false,            // icon-only
 *     ) );
 *
 * Number, message template and label are admin-editable so the site owner
 * can change everything from Appearance → Customize without touching code.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------- */
/* 1. Helpers                                                       */
/* ---------------------------------------------------------------- */
function prolex_wa_order_number() {
    // Accept either a plain digits number OR a full wa.me URL stored in either mod.
    $raw = (string) get_theme_mod( 'prolex_wa_order_number', '' );
    if ( $raw === '' ) {
        $raw = (string) get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
    }
    if ( strpos( $raw, 'wa.me/' ) !== false ) {
        $raw = preg_replace( '#^.*wa\.me/#', '', $raw );
    }
    $digits = preg_replace( '/\D+/', '', $raw );
    return $digits ?: '8801919052411';
}

function prolex_wa_order_message( array $a ) {
    $tpl = (string) get_theme_mod(
        'prolex_wa_order_template',
        "আসসালামু আলাইকুম, আমি এই প্রোডাক্টটি অর্ডার করতে চাই:\n\n📦 {product}{variant}\n💰 মূল্য: ৳{price}\n🔗 {url}\n\nপেমেন্ট ইন্সট্রাকশন দিন।"
    );
    $variant = ! empty( $a['variant'] ) ? ' — ' . $a['variant'] : '';
    $price   = ! empty( $a['price'] )   ? number_format( (int) $a['price'] ) : '—';
    $vars = array(
        '{product}' => (string) ( $a['product'] ?? '' ),
        '{variant}' => $variant,
        '{price}'   => $price,
        '{url}'     => (string) ( $a['url'] ?? '' ),
    );
    return strtr( $tpl, $vars );
}

function prolex_wa_order_url( array $a ) {
    return 'https://wa.me/' . prolex_wa_order_number() . '?text=' . rawurlencode( prolex_wa_order_message( $a ) );
}

function prolex_wa_order_button( array $a = array() ) {
    $a = wp_parse_args( $a, array(
        'product' => get_the_title(),
        'variant' => '',
        'price'   => 0,
        'url'     => get_permalink() ?: home_url( '/' ),
        'label'   => '',
        'size'    => 'md',
        'block'   => false,
        'compact' => false,
    ) );
    if ( $a['label'] === '' ) {
        $a['label'] = (string) get_theme_mod( 'prolex_wa_order_label', 'WhatsApp-এ অর্ডার' );
    }
    $href  = prolex_wa_order_url( $a );
    $cls   = 'pp-wa-order pp-wa-order--' . sanitize_html_class( $a['size'] );
    if ( $a['block'] )   $cls .= ' pp-wa-order--block';
    if ( $a['compact'] ) $cls .= ' pp-wa-order--compact';

    $icon = '<svg class="pp-wa-order__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="currentColor"><path d="M19.05 4.91A9.82 9.82 0 0 0 12.04 2C6.58 2 2.14 6.44 2.14 11.9c0 1.74.46 3.43 1.32 4.92L2 22l5.32-1.4a9.94 9.94 0 0 0 4.72 1.2h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.64-1.03-5.13-2.9-7.0zM12.04 20.13h-.01a8.23 8.23 0 0 1-4.2-1.15l-.3-.18-3.16.83.84-3.08-.2-.32a8.2 8.2 0 0 1-1.26-4.34c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.41a8.18 8.18 0 0 1 2.42 5.83c0 4.54-3.7 8.23-8.24 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.79.97-.14.16-.29.18-.54.06-.25-.12-1.05-.39-2-1.24-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.39.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.16.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.49-.41-.42-.56-.43l-.48-.01c-.16 0-.42.06-.64.31-.22.25-.84.83-.84 2.03 0 1.2.86 2.35.98 2.51.12.16 1.69 2.58 4.1 3.62.57.25 1.02.4 1.37.51.58.18 1.1.16 1.52.1.46-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.1-.22-.16-.47-.28z"/></svg>';

    $text = $a['compact'] ? '<span class="screen-reader-text">' . esc_html( $a['label'] ) . '</span>' : '<span>' . esc_html( $a['label'] ) . '</span>';

    return sprintf(
        '<a class="%s" href="%s" target="_blank" rel="noopener" data-wa-order title="%s">%s%s</a>',
        esc_attr( $cls ),
        esc_url( $href ),
        esc_attr( $a['label'] ),
        $icon,
        $text
    );
}

/* ---------------------------------------------------------------- */
/* 2. Inline CSS (loaded site-wide)                                  */
/* ---------------------------------------------------------------- */
add_action( 'wp_enqueue_scripts', function () {
    $css = '
    .pp-wa-order{display:inline-flex;align-items:center;gap:8px;background:#25D366;color:#fff;border:0;border-radius:10px;padding:12px 18px;font-weight:600;text-decoration:none;line-height:1;box-shadow:0 2px 8px rgba(37,211,102,.25);transition:transform .15s ease,background .15s ease,box-shadow .15s ease;cursor:pointer}
    .pp-wa-order:hover{background:#1ebd5b;color:#fff;transform:translateY(-1px);box-shadow:0 4px 14px rgba(37,211,102,.35)}
    .pp-wa-order:active{transform:translateY(0)}
    .pp-wa-order:focus-visible{outline:3px solid #128c7e;outline-offset:2px}
    .pp-wa-order--sm{padding:8px 12px;font-size:13px;border-radius:8px}
    .pp-wa-order--lg{padding:14px 22px;font-size:16px}
    .pp-wa-order--block{display:flex;justify-content:center;width:100%}
    .pp-wa-order--compact{padding:10px;border-radius:50%;width:42px;height:42px;justify-content:center}
    .pp-wa-order--compact .pp-wa-order__icon{width:20px;height:20px}
    .pp-wa-order__icon{flex-shrink:0}
    ';
    wp_register_style( 'prolex-wa-order', false, array(), PROLEX_VERSION );
    wp_enqueue_style( 'prolex-wa-order' );
    wp_add_inline_style( 'prolex-wa-order', $css );
} );

/* ---------------------------------------------------------------- */
/* 3. Customizer fields (admin can change number/label/template)    */
/* ---------------------------------------------------------------- */
add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_section( 'prolex_wa_order', array(
        'title'    => __( 'WhatsApp Order Button', 'prolex' ),
        'priority' => 35,
    ) );

    $wp_customize->add_setting( 'prolex_wa_order_number', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
    $wp_customize->add_control( 'prolex_wa_order_number', array(
        'section' => 'prolex_wa_order',
        'label'   => 'WhatsApp Number (intl, digits or wa.me URL)',
        'description' => 'খালি রাখলে সাইটের default WhatsApp number ব্যবহার হবে।',
        'type'    => 'text',
    ) );

    $wp_customize->add_setting( 'prolex_wa_order_label', array( 'default' => 'WhatsApp-এ অর্ডার', 'sanitize_callback' => 'sanitize_text_field' ) );
    $wp_customize->add_control( 'prolex_wa_order_label', array(
        'section' => 'prolex_wa_order',
        'label'   => 'Button Label',
        'type'    => 'text',
    ) );

    $wp_customize->add_setting( 'prolex_wa_order_template', array(
        'default' => "আসসালামু আলাইকুম, আমি এই প্রোডাক্টটি অর্ডার করতে চাই:\n\n📦 {product}{variant}\n💰 মূল্য: ৳{price}\n🔗 {url}\n\nপেমেন্ট ইন্সট্রাকশন দিন।",
        'sanitize_callback' => 'sanitize_textarea_field',
    ) );
    $wp_customize->add_control( 'prolex_wa_order_template', array(
        'section' => 'prolex_wa_order',
        'label'   => 'Pre-filled Message Template',
        'description' => 'Variables: {product} {variant} {price} {url}',
        'type'    => 'textarea',
    ) );
} );
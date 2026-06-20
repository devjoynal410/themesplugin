<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function prolex_customize_register( $wp_customize ) {
    // Footer text
    $wp_customize->add_section( 'prolex_footer', array(
        'title'    => __( 'Footer Settings', 'prolex' ),
        'priority' => 120,
    ) );
    $wp_customize->add_setting( 'prolex_footer_text', array(
        'default'           => '© ' . date( 'Y' ) . ' ' . get_bloginfo( 'name' ) . '. All rights reserved.',
        'sanitize_callback' => 'wp_kses_post',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_footer_text', array(
        'label'    => __( 'Footer copyright text', 'prolex' ),
        'section'  => 'prolex_footer',
        'type'     => 'textarea',
    ) );

    // Accent color
    $wp_customize->add_setting( 'prolex_accent', array(
        'default'           => '#2563eb',
        'sanitize_callback' => 'sanitize_hex_color',
    ) );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'prolex_accent', array(
        'label'   => __( 'Accent color', 'prolex' ),
        'section' => 'colors',
    ) ) );
}
add_action( 'customize_register', 'prolex_customize_register' );

function prolex_customizer_css() {
    $accent = get_theme_mod( 'prolex_accent', '#2563eb' );
    $fit    = get_theme_mod( 'prolex_hero_fit', 'contain' );
    $fit    = in_array( $fit, array( 'contain', 'cover', 'fill', 'scale-down', 'none' ), true ) ? $fit : 'contain';
    $ratio  = trim( (string) get_theme_mod( 'prolex_hero_ratio', '3/2' ) );
    if ( ! preg_match( '#^\d+\s*/\s*\d+$#', $ratio ) ) { $ratio = '3/2'; }
    $pos    = get_theme_mod( 'prolex_hero_pos', 'center' );
    $pos    = in_array( $pos, array( 'center', 'top', 'bottom', 'left', 'right', 'left top', 'right top', 'left bottom', 'right bottom' ), true ) ? $pos : 'center';

    // FAQ style controls (v3.7.2)
    $faq_badge_bg     = get_theme_mod( 'prolex_faq_badge_bg', '' );      // empty = derived from accent
    $faq_badge_fg     = get_theme_mod( 'prolex_faq_badge_fg', '#ffffff' );
    $faq_grad_from    = get_theme_mod( 'prolex_faq_grad_from', '' );     // empty = accent
    $faq_grad_to      = get_theme_mod( 'prolex_faq_grad_to', '' );       // empty = accent @ 40%
    $faq_speed        = absint( get_theme_mod( 'prolex_faq_speed', 350 ) );
    if ( $faq_speed < 0 || $faq_speed > 2000 ) { $faq_speed = 350; }
    $faq_radius       = absint( get_theme_mod( 'prolex_faq_radius', 14 ) );
    if ( $faq_radius > 40 ) { $faq_radius = 14; }
    $faq_bar_w        = absint( get_theme_mod( 'prolex_faq_bar_w', 3 ) );
    if ( $faq_bar_w > 12 ) { $faq_bar_w = 3; }

    $faq_css = '';
    if ( $faq_badge_bg )  { $faq_css .= '--ps-faq-badge-bg:' . esc_attr( $faq_badge_bg ) . ';'; }
    if ( $faq_badge_fg )  { $faq_css .= '--ps-faq-badge-fg:' . esc_attr( $faq_badge_fg ) . ';'; }
    if ( $faq_grad_from ) { $faq_css .= '--ps-faq-grad-from:' . esc_attr( $faq_grad_from ) . ';'; }
    if ( $faq_grad_to )   { $faq_css .= '--ps-faq-grad-to:' . esc_attr( $faq_grad_to ) . ';'; }
    $faq_css .= '--ps-faq-speed:' . $faq_speed . 'ms;';
    $faq_css .= '--ps-faq-radius:' . $faq_radius . 'px;';
    $faq_css .= '--ps-faq-bar-w:' . $faq_bar_w . 'px;';

    echo '<style id="prolex-customizer">:root{--accent:' . esc_attr( $accent ) . ';--ps-hero-fit:' . esc_attr( $fit ) . ';--ps-hero-ratio:' . esc_attr( $ratio ) . ';--ps-hero-pos:' . esc_attr( $pos ) . ';' . $faq_css . '}</style>';
}
add_action( 'wp_head', 'prolex_customizer_css' );

/* Product hero image fit/aspect controls (v3.7.0) */
add_action( 'customize_register', function( $wp_customize ) {
    $wp_customize->add_section( 'prolex_hero_image', array(
        'title'       => __( 'Product Hero Image', 'prolex' ),
        'priority'    => 65,
        'description' => __( 'Single product page-এ প্রধান ছবির crop/fit আচরণ নিয়ন্ত্রণ করুন।', 'prolex' ),
    ) );

    $wp_customize->add_setting( 'prolex_hero_fit', array(
        'default'           => 'contain',
        'sanitize_callback' => function( $v ) {
            return in_array( $v, array( 'contain', 'cover', 'fill', 'scale-down', 'none' ), true ) ? $v : 'contain';
        },
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_hero_fit', array(
        'label'       => __( 'Image fit mode', 'prolex' ),
        'description' => __( 'contain = পুরো ছবি দেখাবে (letterbox থাকতে পারে), cover = বক্স ভরাবে (edge ক্রপ হবে), fill = stretch।', 'prolex' ),
        'section'     => 'prolex_hero_image',
        'type'        => 'select',
        'choices'     => array(
            'contain'    => __( 'Contain — পুরো ছবি, ক্রপ নয় (default)', 'prolex' ),
            'cover'      => __( 'Cover — বক্স পূরণ, edge ক্রপ', 'prolex' ),
            'fill'       => __( 'Fill — stretch করে ভরাবে', 'prolex' ),
            'scale-down' => __( 'Scale-down — ছোট ছবি না বাড়িয়ে contain', 'prolex' ),
            'none'       => __( 'None — কোনো resize নয়', 'prolex' ),
        ),
    ) );

    $wp_customize->add_setting( 'prolex_hero_ratio', array(
        'default'           => '3/2',
        'sanitize_callback' => function( $v ) {
            $v = trim( (string) $v );
            return preg_match( '#^\d+\s*/\s*\d+$#', $v ) ? $v : '3/2';
        },
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_hero_ratio', array(
        'label'       => __( 'Image box aspect ratio', 'prolex' ),
        'description' => __( 'যেমন: 1/1, 3/2, 4/3, 16/9। ছবির আসল অনুপাতের সাথে মিলিয়ে দিলে letterbox থাকবে না।', 'prolex' ),
        'section'     => 'prolex_hero_image',
        'type'        => 'text',
        'input_attrs' => array( 'placeholder' => '3/2' ),
    ) );

    $wp_customize->add_setting( 'prolex_hero_pos', array(
        'default'           => 'center',
        'sanitize_callback' => function( $v ) {
            $allowed = array( 'center', 'top', 'bottom', 'left', 'right', 'left top', 'right top', 'left bottom', 'right bottom' );
            return in_array( $v, $allowed, true ) ? $v : 'center';
        },
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_hero_pos', array(
        'label'       => __( 'Crop focus (cover mode-এ কার্যকর)', 'prolex' ),
        'section'     => 'prolex_hero_image',
        'type'        => 'select',
        'choices'     => array(
            'center'       => __( 'Center', 'prolex' ),
            'top'          => __( 'Top', 'prolex' ),
            'bottom'       => __( 'Bottom', 'prolex' ),
            'left'         => __( 'Left', 'prolex' ),
            'right'        => __( 'Right', 'prolex' ),
            'left top'     => __( 'Top-left', 'prolex' ),
            'right top'    => __( 'Top-right', 'prolex' ),
            'left bottom'  => __( 'Bottom-left', 'prolex' ),
            'right bottom' => __( 'Bottom-right', 'prolex' ),
        ),
    ) );
} );

/* Header CTA & phone (v1.4.0) */
add_action( 'customize_register', function( $wp_customize ) {
    $wp_customize->add_section( 'prolex_header', array(
        'title'    => __( 'Header / Navigation', 'prolex' ),
        'priority' => 30,
    ) );

    $wp_customize->add_setting( 'prolex_header_phone', array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_header_phone', array(
        'label'   => __( 'Header phone number (top-bar)', 'prolex' ),
        'section' => 'prolex_header',
        'type'    => 'text',
    ) );

    $wp_customize->add_setting( 'prolex_header_email', array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_email',
    ) );
    $wp_customize->add_control( 'prolex_header_email', array(
        'label'   => __( 'Header email (top-bar)', 'prolex' ),
        'section' => 'prolex_header',
        'type'    => 'email',
    ) );

    /* v3.10.6 — Masthead "letterhead strip" fields */
    $mast_fields = array(
        'prolex_header_presence_name'   => array( 'label' => __( 'Masthead presence name', 'prolex' ),   'default' => 'জয়নাল আবদীন', 'type' => 'text' ),
        'prolex_header_presence_role'   => array( 'label' => __( 'Masthead presence role', 'prolex' ),   'default' => 'প্রতিষ্ঠাতা · Themes Plugin', 'type' => 'text' ),
        'prolex_header_presence_status' => array( 'label' => __( 'Masthead presence status', 'prolex' ), 'default' => 'এখন অনলাইন · উত্তর ~১ মিনিট', 'type' => 'text' ),
        'prolex_header_presence_avatar' => array( 'label' => __( 'Masthead avatar image URL (optional)', 'prolex' ), 'default' => '', 'type' => 'url' ),
        'prolex_header_estd'            => array( 'label' => __( 'Masthead established line', 'prolex' ),'default' => 'এস্ট. ২০১৯ · নালিতাবাড়ী → ঢাকা', 'type' => 'text' ),
        'prolex_header_ticker'          => array( 'label' => __( 'Masthead ticker text (separate with ✦)', 'prolex' ), 'default' => 'Original License Activation  ✦  Vendor-Authentic, কোনো Nulled নয়  ✦  বাংলায় সাপোর্ট সকাল ৮টা–রাত ১০টা  ✦  WP-Admin লগইন দিন, আমরা সাইটে ইনস্টল ও অ্যাক্টিভ করে দিচ্ছি  ✦  Nulled প্রমাণ দিতে পারলে ৳৯,৯৯৯.৯৯ পুরস্কার  ✦  ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড', 'type' => 'textarea' ),
    );
    foreach ( $mast_fields as $key => $f ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $f['default'],
            'sanitize_callback' => $f['type'] === 'url' ? 'esc_url_raw' : ( $f['type'] === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
        ) );
        if ( $key === 'prolex_header_presence_avatar' ) {
            // v3.10.93 — upgrade plain URL to Media Library image picker
            $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $key, array(
                'label'       => __( 'Masthead avatar image', 'prolex' ),
                'description' => __( 'আপনার profile photo upload/select করুন। ফাঁকা রাখলে নামের প্রথম অক্ষর (initial) দেখাবে।', 'prolex' ),
                'section'     => 'prolex_header',
                'settings'    => $key,
            ) ) );
        } else {
            $wp_customize->add_control( $key, array(
                'label'   => $f['label'],
                'section' => 'prolex_header',
                'type'    => $f['type'],
            ) );
        }
    }

    $wp_customize->add_setting( 'prolex_cta_text', array(
        'default'           => __( 'Contact Us', 'prolex' ),
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_cta_text', array(
        'label'   => __( 'CTA button text', 'prolex' ),
        'section' => 'prolex_header',
        'type'    => 'text',
    ) );

    $wp_customize->add_setting( 'prolex_cta_url', array(
        'default'           => '/contact/',
        'sanitize_callback' => 'esc_url_raw',
    ) );
    $wp_customize->add_control( 'prolex_cta_url', array(
        'label'       => __( 'CTA button URL', 'prolex' ),
        'description' => __( 'Defaults to /contact/. Override per project.', 'prolex' ),
        'section'     => 'prolex_header',
        'type'        => 'url',
    ) );
}, 20 );

/* Footer Trust Strip & Payment Badges (v3.1.1) */
add_action( 'customize_register', function( $wp_customize ) {
    /* ===== Trust Strip ===== */
    $wp_customize->add_section( 'prolex_footer_trust', array(
        'title'    => __( 'Footer: Trust Strip', 'prolex' ),
        'priority' => 121,
    ) );

    $wp_customize->add_setting( 'prolex_trust_enable', array(
        'default' => true, 'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'prolex_trust_enable', array(
        'label' => __( 'Show trust strip', 'prolex' ),
        'section' => 'prolex_footer_trust', 'type' => 'checkbox',
    ) );

    $trust_defaults = array(
        1 => array( '১০০% Original License', 'Verified & Authentic' ),
        2 => array( 'দ্রুত ডেলিভারি', '৫–১৫ মিনিটে' ),
            3 => array( 'বাংলা সাপোর্ট', prolex_support_hours( 'line' ) ),
        4 => array( '৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড', 'অ্যাক্টিভেশনের আগ পর্যন্ত' ),
    );
    foreach ( $trust_defaults as $i => $pair ) {
        $wp_customize->add_setting( "prolex_trust_{$i}_title", array(
            'default' => $pair[0], 'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( "prolex_trust_{$i}_title", array(
            'label' => sprintf( __( 'Item %d — Title', 'prolex' ), $i ),
            'section' => 'prolex_footer_trust', 'type' => 'text',
        ) );
        $wp_customize->add_setting( "prolex_trust_{$i}_sub", array(
            'default' => $pair[1], 'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( "prolex_trust_{$i}_sub", array(
            'label' => sprintf( __( 'Item %d — Subtitle', 'prolex' ), $i ),
            'section' => 'prolex_footer_trust', 'type' => 'text',
        ) );
    }

    /* ===== Payment Badges ===== */
    $wp_customize->add_section( 'prolex_footer_payments', array(
        'title'    => __( 'Footer: Payment Badges', 'prolex' ),
        'priority' => 122,
    ) );

    $wp_customize->add_setting( 'prolex_pay_enable', array(
        'default' => true, 'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'prolex_pay_enable', array(
        'label' => __( 'Show payment badges', 'prolex' ),
        'section' => 'prolex_footer_payments', 'type' => 'checkbox',
    ) );

    /* v3.13.11 — Permanent hide kill-switch (overrides "Show payment badges" above) */
    $wp_customize->add_setting( 'prolex_pay_permahide', array(
        'default' => true, 'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'prolex_pay_permahide', array(
        'label'       => __( 'Permanently hide Accepted Payments strip', 'prolex' ),
        'description' => __( 'যদি এটা enable থাকে, "Show payment badges" toggle যাই থাকুক — ফুটারে Accepted Payments সারি কখনোই দেখাবে না। (bKash + SSL Secure ইতিমধ্যে উপরের secure-badge সারিতে আছে, তাই default ON।)', 'prolex' ),
        'section'     => 'prolex_footer_payments', 'type' => 'checkbox',
    ) );

    $wp_customize->add_setting( 'prolex_pay_label', array(
        'default' => 'Accepted Payments', 'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_pay_label', array(
        'label' => __( 'Label text', 'prolex' ),
        'section' => 'prolex_footer_payments', 'type' => 'text',
    ) );

    $wp_customize->add_setting( 'prolex_pay_badges', array(
        'default' => 'bKash, Nagad, Rocket, ব্যাংক, VISA, Mastercard',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_pay_badges', array(
        'label'       => __( 'Payment badges (comma-separated)', 'prolex' ),
        'description' => __( 'Known brand-coloured names: bKash, Nagad, Rocket, VISA, Mastercard. Use "ব্যাংক" for generic bank, or write actual name e.g. "DBBL", "EBL".', 'prolex' ),
        'section'     => 'prolex_footer_payments', 'type' => 'text',
    ) );

    /* Per-badge official logo uploaders (1..8) — user-supplied to respect brand IP */
    for ( $i = 1; $i <= 8; $i++ ) {
        $sid = "prolex_pay_logo_{$i}";
        $wp_customize->add_setting( $sid, array(
            'default' => '', 'sanitize_callback' => 'esc_url_raw', 'transport' => 'refresh',
        ) );
        $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $sid, array(
            'label'       => sprintf( __( 'Badge %d — Official logo (optional)', 'prolex' ), $i ),
            'description' => 1 === $i ? __( 'Upload the official brand logo for each badge position (matches the comma list order). Leave empty to show a coloured wordmark fallback.', 'prolex' ) : '',
            'section'     => 'prolex_footer_payments',
        ) ) );
    }

    /* ===== Secure Trust Badges (SSL / Refund / Encryption — generic, IP-safe) ===== */
    $wp_customize->add_section( 'prolex_footer_secure', array(
        'title'    => __( 'Footer: Secure Trust Badges', 'prolex' ),
        'priority' => 123,
    ) );
    $wp_customize->add_setting( 'prolex_secure_enable', array(
        'default' => true, 'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'prolex_secure_enable', array(
        'label'   => __( 'Show secure trust badges row', 'prolex' ),
        'section' => 'prolex_footer_secure', 'type' => 'checkbox',
    ) );
    $secure_defaults = array(
        1 => array( 'ssl',     'SSL Secure',          'HTTPS Encrypted' ),
        2 => array( 'lock',    '256-bit Encryption',  'Bank-grade Security' ),
        3 => array( 'refund',  '৩০ দিন রিফান্ড গ্যারান্টি', 'একটিভেশনের পূর্বে প্রযোজ্য · লাইসেন্স একটিভ হলে রিফান্ড নয়' ),
        4 => array( 'ssl',     'SSL Secured Payment', 'Verified Payment Methods' ),
    );
    foreach ( $secure_defaults as $i => $d ) {
        $wp_customize->add_setting( "prolex_secure_{$i}_title", array(
            'default' => $d[1], 'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( "prolex_secure_{$i}_title", array(
            'label' => sprintf( __( 'Badge %d — Title', 'prolex' ), $i ),
            'section' => 'prolex_footer_secure', 'type' => 'text',
        ) );
        $wp_customize->add_setting( "prolex_secure_{$i}_sub", array(
            'default' => $d[2], 'sanitize_callback' => 'sanitize_text_field',
        ) );
        $wp_customize->add_control( "prolex_secure_{$i}_sub", array(
            'label' => sprintf( __( 'Badge %d — Subtitle', 'prolex' ), $i ),
            'section' => 'prolex_footer_secure', 'type' => 'text',
        ) );
    }

    /* v3.13.14 — Secure badge row size/spacing controls (single-row guarantee on every device) */
    $prolex_secure_sizing = array(
        'prolex_secure_gap_desktop'      => array( 10, 0,  40, __( 'Gap between badges — Desktop (px)', 'prolex' ) ),
        'prolex_secure_gap_mobile'       => array( 6,  0,  24, __( 'Gap between badges — Mobile ≤768px (px)', 'prolex' ) ),
        'prolex_secure_pad_y_desktop'    => array( 10, 4,  40, __( 'Badge vertical padding — Desktop (px)', 'prolex' ) ),
        'prolex_secure_pad_x_desktop'    => array( 10, 4,  40, __( 'Badge horizontal padding — Desktop (px)', 'prolex' ) ),
        'prolex_secure_pad_y_mobile'     => array( 8,  2,  24, __( 'Badge vertical padding — Mobile (px)', 'prolex' ) ),
        'prolex_secure_pad_x_mobile'     => array( 6,  2,  24, __( 'Badge horizontal padding — Mobile (px)', 'prolex' ) ),
        'prolex_secure_icon_desktop'     => array( 30, 16, 56, __( 'Icon size — Desktop (px)', 'prolex' ) ),
        'prolex_secure_icon_mobile'      => array( 24, 14, 44, __( 'Icon size — Mobile (px)', 'prolex' ) ),
        'prolex_secure_title_desktop'    => array( 12, 9,  20, __( 'Title font-size — Desktop (px)', 'prolex' ) ),
        'prolex_secure_title_mobile'     => array( 10, 8,  16, __( 'Title font-size — Mobile (px)', 'prolex' ) ),
        'prolex_secure_sub_desktop'      => array( 10, 8,  16, __( 'Subtitle font-size — Desktop (px)', 'prolex' ) ),
        'prolex_secure_sub_mobile'       => array( 9,  7,  14, __( 'Subtitle font-size — Mobile (px)', 'prolex' ) ),
        'prolex_secure_row_pad_y'        => array( 18, 4,  40, __( 'Row vertical padding (px)', 'prolex' ) ),
        'prolex_secure_row_pad_x'        => array( 12, 0,  40, __( 'Row horizontal padding (px)', 'prolex' ) ),
    );
    foreach ( $prolex_secure_sizing as $key => $meta ) {
        list( $default, $min, $max, $label ) = $meta;
        $wp_customize->add_setting( $key, array(
            'default' => $default,
            'sanitize_callback' => 'absint',
        ) );
        $wp_customize->add_control( $key, array(
            'label'       => $label,
            'section'     => 'prolex_footer_secure',
            'type'        => 'number',
            'input_attrs' => array( 'min' => $min, 'max' => $max, 'step' => 1 ),
        ) );
    }
    $wp_customize->add_setting( 'prolex_secure_hide_sub_smallmob', array(
        'default' => true, 'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'prolex_secure_hide_sub_smallmob', array(
        'label'   => __( 'Hide subtitle on small mobile (≤480px when grid mode)', 'prolex' ),
        'section' => 'prolex_footer_secure', 'type' => 'checkbox',
    ) );
    /* v3.13.16 — Small-mobile layout switch */
    $wp_customize->add_setting( 'prolex_secure_smallmob_mode', array(
        'default' => 'carousel', 'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_secure_smallmob_mode', array(
        'label'   => __( 'Small mobile (≤480px) layout', 'prolex' ),
        'section' => 'prolex_footer_secure',
        'type'    => 'select',
        'choices' => array(
            'carousel' => __( 'Horizontal scroll-snap carousel (recommended)', 'prolex' ),
            'grid'     => __( 'Force 5-in-a-row grid (text may clip)', 'prolex' ),
        ),
    ) );
    $wp_customize->add_setting( 'prolex_secure_carousel_card_w', array(
        'default' => 180, 'sanitize_callback' => 'absint',
    ) );
    $wp_customize->add_control( 'prolex_secure_carousel_card_w', array(
        'label'       => __( 'Carousel card min-width (px)', 'prolex' ),
        'section'     => 'prolex_footer_secure',
        'type'        => 'number',
        'input_attrs' => array( 'min' => 120, 'max' => 320, 'step' => 4 ),
    ) );

    /* ===== Why Trust Us mini-section (v3.4.37) ===== */
    $wp_customize->add_section( 'prolex_footer_trustus', array(
        'title'    => __( 'Footer: Why Trust Us', 'prolex' ),
        'priority' => 124,
    ) );
    $wp_customize->add_setting( 'prolex_trustus_enable', array(
        'default' => true, 'sanitize_callback' => 'wp_validate_boolean',
    ) );
    $wp_customize->add_control( 'prolex_trustus_enable', array(
        'label' => __( 'Show "Why trust us?" stamp', 'prolex' ),
        'section' => 'prolex_footer_trustus', 'type' => 'checkbox',
    ) );
    $wp_customize->add_setting( 'prolex_trustus_title', array(
        'default' => 'Why trust us?', 'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_trustus_title', array(
        'label' => __( 'Title', 'prolex' ), 'section' => 'prolex_footer_trustus', 'type' => 'text',
    ) );
    $wp_customize->add_setting( 'prolex_trustus_text', array(
        'default' => 'প্রতিটি লাইসেন্স ভেন্ডর-অথরাইজড সোর্স থেকে প্রসেস করা — অর্ডারের সাথে অরিজিনাল লাইসেন্স ID, ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড এবং লাইফটাইম বাংলা সাপোর্ট।',
        'sanitize_callback' => 'wp_kses_post',
    ) );
    $wp_customize->add_control( 'prolex_trustus_text', array(
        'label' => __( 'Description', 'prolex' ), 'section' => 'prolex_footer_trustus', 'type' => 'textarea',
    ) );
    $wp_customize->add_setting( 'prolex_trustus_stamp', array(
        'default' => 'Authenticity Guaranteed', 'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_trustus_stamp', array(
        'label' => __( 'Stamp text', 'prolex' ), 'section' => 'prolex_footer_trustus', 'type' => 'text',
    ) );

    /* Open Challenge / Authenticity Pledge seal */
    $wp_customize->add_section( 'prolex_oc_seal', array(
        'title'    => __( 'Single Product: Authenticity Pledge Seal', 'prolex' ),
        'priority' => 128,
        'description' => __( 'প্রতিটি single product পেজের Authenticity Pledge সেকশনের ঘূর্ণায়মান সিলের টেক্সট ও স্পিড কনফিগার করুন।', 'prolex' ),
    ) );
    $wp_customize->add_setting( 'prolex_oc_seal_text', array(
        'default' => 'OPEN CHALLENGE',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_oc_seal_text', array(
        'label' => __( 'বৃত্তাকার টেক্সট (Rotating ring text)', 'prolex' ),
        'description' => __( 'সিলের চারপাশে যে লেখাটি ঘুরবে। ছোট রাখুন (≤ ২০ ক্যারেক্টার) — automatic repeat হবে।', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'text',
    ) );
    $wp_customize->add_setting( 'prolex_oc_seal_top', array(
        'default' => 'OPEN',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_oc_seal_top', array(
        'label' => __( 'কেন্দ্রের উপরের লেখা', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'text',
    ) );
    $wp_customize->add_setting( 'prolex_oc_seal_bottom', array(
        'default' => 'CHALLENGE',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_oc_seal_bottom', array(
        'label' => __( 'কেন্দ্রের নিচের লেখা', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'text',
    ) );
    $wp_customize->add_setting( 'prolex_oc_seal_speed', array(
        'default' => 22,
        'sanitize_callback' => 'absint',
    ) );
    $wp_customize->add_control( 'prolex_oc_seal_speed', array(
        'label' => __( 'ঘূর্ণনের স্পিড (সেকেন্ড / এক চক্কর)', 'prolex' ),
        'description' => __( 'ছোট মান = দ্রুত ঘোরে। 0 = ঘোরা বন্ধ। সাধারণত 15–30 সেকেন্ড।', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'number',
        'input_attrs' => array( 'min' => 0, 'max' => 120, 'step' => 1 ),
    ) );
    $wp_customize->add_setting( 'prolex_oc_seal_direction', array(
        'default' => 'cw',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_oc_seal_direction', array(
        'label' => __( 'ঘূর্ণনের দিক', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'select',
        'choices' => array( 'cw' => __( 'ঘড়ির কাঁটার দিকে (Clockwise)', 'prolex' ), 'ccw' => __( 'ঘড়ির কাঁটার উল্টো (Counter-clockwise)', 'prolex' ) ),
    ) );

    /* Authenticity Pledge — 3 bullet texts (refund + 72h terms) */
    $wp_customize->add_setting( 'prolex_oc_bullet_1', array(
        'default' => '<strong>১০০% অরিজিনাল লাইসেন্স</strong> — সরাসরি ভেন্ডর / অথরাইজড সোর্স থেকে; কোনো nulled / GPL re-distributed / cracked কপি নয়।',
        'sanitize_callback' => 'wp_kses_post',
    ) );
    $wp_customize->add_control( 'prolex_oc_bullet_1', array(
        'label' => __( 'বুলেট ১ — অরিজিনাল লাইসেন্স', 'prolex' ),
        'description' => __( 'HTML allowed: <strong>, <em>, <a>।', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'textarea',
    ) );
    $wp_customize->add_setting( 'prolex_oc_bullet_2', array(
        'default' => '<strong>প্রমাণ দিতে পারলে → সম্পূর্ণ মূল্য ফেরত</strong> + অতিরিক্ত <strong>{amount}</strong> পুরষ্কার।',
        'sanitize_callback' => 'wp_kses_post',
    ) );
    $wp_customize->add_control( 'prolex_oc_bullet_2', array(
        'label' => __( 'বুলেট ২ — রিফান্ড + পুরষ্কার', 'prolex' ),
        'description' => __( '{amount} টোকেন স্বয়ংক্রিয়ভাবে currency + পুরষ্কারের অঙ্ক দিয়ে রিপ্লেস হবে।', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'textarea',
    ) );
    $wp_customize->add_setting( 'prolex_oc_bullet_3', array(
        'default' => 'যাচাই শেষে <strong>৭২ ঘণ্টার মধ্যে</strong> ট্রান্সফার — কোনো শর্ত, কোনো বিলম্ব নেই।',
        'sanitize_callback' => 'wp_kses_post',
    ) );
    $wp_customize->add_control( 'prolex_oc_bullet_3', array(
        'label' => __( 'বুলেট ৩ — ৭২ ঘণ্টা ট্রান্সফার', 'prolex' ),
        'section' => 'prolex_oc_seal', 'type' => 'textarea',
    ) );

    /* Authenticity Pledge — spacing & width fine-tune */
    $oc_spacing = array(
        'prolex_oc_maxwidth'   => array( 1200, __( 'Inner card max-width (px) — কার্ডের সর্বোচ্চ প্রস্থ', 'prolex' ),                 600, 1600 ),
        'prolex_oc_section_py' => array(   64, __( 'Section vertical padding (px) — উপর/নিচ section padding',  'prolex' ),         16,  160 ),
        'prolex_oc_padding_y'  => array(   32, __( 'Card vertical padding (px) — কার্ডের ভেতর উপর/নিচ padding', 'prolex' ),         12,  100 ),
        'prolex_oc_padding_x'  => array(   34, __( 'Card horizontal padding (px) — কার্ডের ভেতর বাম/ডান padding','prolex' ),        12,  100 ),
    );
    foreach ( $oc_spacing as $key => $meta ) {
        $wp_customize->add_setting( $key, array(
            'default'           => (int) $meta[0],
            'sanitize_callback' => 'absint',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( $key, array(
            'label'       => $meta[1],
            'section'     => 'prolex_oc_seal',
            'type'        => 'number',
            'input_attrs' => array( 'min' => (int) $meta[2], 'max' => (int) $meta[3], 'step' => 1 ),
        ) );
    }

    /* Checkout special notice (right-side disclaimer) */
    $wp_customize->add_section( 'prolex_checkout_notice', array(
        'title'    => __( 'Checkout: Special Notice', 'prolex' ),
        'priority' => 125,
    ) );
    $wp_customize->add_setting( 'prolex_checkout_notice_title', array(
        'default' => '⚠️ বিশেষ নোটিশ — অনুগ্রহ করে পড়ুন',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_control( 'prolex_checkout_notice_title', array(
        'label' => __( 'Notice title', 'prolex' ), 'section' => 'prolex_checkout_notice', 'type' => 'text',
    ) );
    $wp_customize->add_setting( 'prolex_checkout_notice_body', array(
        'default' => "জন্ম-মৃত্যুর মালিক একমাত্র আল্লাহ্ তায়ালা। কার কখন দুনিয়া থেকে চলে যেতে হবে আমরা কেউ জানি না — আমার চলে যাওয়ার পর আমার ওয়েবসাইটের কী হবে সেটাও জানি না। একটি ওয়েবসাইট পরিচালনার জন্য ডোমেইন ও হোস্টিং প্রয়োজন, যেগুলো মাসে/বছরে রিনিউ করতে হয়; অন্যথায় সেগুলো কাজ করে না। তাছাড়া আমাদের প্লাগইনগুলোও অরিজিনাল কোম্পানি থেকে কেনা — প্রতি বছর সেখানে লাইসেন্স বিল পরিশোধ করি। আল্লাহ্ না করুক, আমি মারা গেলে সেটি যদি নিয়মিত পরিশোধ না হয়, তাহলে প্লাগইনগুলোর লাইসেন্স আর কাজ করবে না।\n\nসুতরাং, আমার মৃত্যুর পর এই ক্ষেত্রে আমাকে কেউ দায়ী করতে পারবেন না বা আমি দায়ী থাকব না — এই শর্ত মেনে আমাদের কাছ থেকে প্লাগইন/ইনস্টলেশন সার্ভিস নিতে চাইলে নিতে পারেন; অন্যথায় আমাদের সার্ভিস না কেনার জন্য অনুরোধ রইল।",
        'sanitize_callback' => 'wp_kses_post',
    ) );
    $wp_customize->add_control( 'prolex_checkout_notice_body', array(
        'label' => __( 'Notice body (leave empty to hide)', 'prolex' ), 'section' => 'prolex_checkout_notice', 'type' => 'textarea',
    ) );
}, 30 );

/* Authenticity Pledge — emit user-defined spacing CSS on single product pages */
add_action( 'wp_head', function () {
    if ( ! ( function_exists( 'is_singular' ) && is_singular( 'prolex_product' ) ) ) return;
    $mw = (int) get_theme_mod( 'prolex_oc_maxwidth',   1200 );
    $sp = (int) get_theme_mod( 'prolex_oc_section_py',   64 );
    $py = (int) get_theme_mod( 'prolex_oc_padding_y',    32 );
    $px = (int) get_theme_mod( 'prolex_oc_padding_x',    34 );
    if ( $mw < 320 ) $mw = 320; if ( $mw > 1920 ) $mw = 1920;
    if ( $sp < 0   ) $sp = 0;   if ( $sp > 240  ) $sp = 240;
    if ( $py < 0   ) $py = 0;   if ( $py > 160  ) $py = 160;
    if ( $px < 0   ) $px = 0;   if ( $px > 160  ) $px = 160;
    $py_m = max( 20, (int) round( $py * .85 ) );
    $px_m = max( 16, (int) round( $px * .6 ) );
    echo '<style id="ps-oc-spacing">'
        . '.ps-oc-section{padding:' . $sp . 'px 0 !important}'
        . '.ps-oc-section > .ps-container{max-width:' . $mw . 'px !important}'
        . '.ps-oc{padding:' . $py . 'px ' . $px . 'px !important}'
        . '@media(max-width:560px){.ps-oc{padding:' . $py_m . 'px ' . $px_m . 'px !important}}'
        . '</style>';
}, 95 );

/* Checkout: Payment Methods (enable/disable each channel without editing code). */
add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_section( 'prolex_checkout_payment', array(
        'title'       => __( 'Checkout: Payment Methods', 'prolex' ),
        'priority'    => 126,
        'description' => __( 'কোন কোন পেমেন্ট মেথড checkout-এ দেখাবে তা টিক দিন। ডিফল্ট: শুধু bKash + Nagad।', 'prolex' ),
    ) );
    $methods = array(
        'prolex_pay_bkash'  => array( __( 'bKash দেখাও',            'prolex' ), true ),
        'prolex_pay_nagad'  => array( __( 'Nagad দেখাও',            'prolex' ), true ),
        'prolex_pay_rocket' => array( __( 'Rocket দেখাও',           'prolex' ), false ),
        'prolex_pay_bank'   => array( __( 'ব্যাংক ট্রান্সফার দেখাও', 'prolex' ), false ),
    );
    $bool = function ( $v ) { return (bool) $v; };
    foreach ( $methods as $id => $cfg ) {
        $wp_customize->add_setting( $id, array(
            'default'           => $cfg[1],
            'sanitize_callback' => $bool,
        ) );
        $wp_customize->add_control( $id, array(
            'label'   => $cfg[0],
            'section' => 'prolex_checkout_payment',
            'type'    => 'checkbox',
        ) );
    }

    /* Per-method brand logo (PNG/SVG/JPG). Empty = fall back to emoji label. */
    $logos = array(
        'prolex_pay_bkash_logo'  => __( 'bKash logo (PNG/SVG/JPG, ~80×80)',  'prolex' ),
        'prolex_pay_nagad_logo'  => __( 'Nagad logo (PNG/SVG/JPG, ~80×80)',  'prolex' ),
        'prolex_pay_rocket_logo' => __( 'Rocket logo (PNG/SVG/JPG, ~80×80)', 'prolex' ),
        'prolex_pay_bank_logo'   => __( 'ব্যাংক logo (PNG/SVG/JPG, ~80×80)', 'prolex' ),
    );
    foreach ( $logos as $id => $label ) {
        $wp_customize->add_setting( $id, array(
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
        ) );
        $wp_customize->add_control(
            new WP_Customize_Image_Control( $wp_customize, $id, array(
                'label'    => $label,
                'section'  => 'prolex_checkout_payment',
                'settings' => $id,
            ) )
        );
    }
}, 31 );

/* Helper: badge CSS class slug from label */
function prolex_pay_badge_class( $name ) {
    $key = strtolower( trim( $name ) );
    $map = array(
        'bkash' => 'bkash', 'nagad' => 'nagad', 'rocket' => 'rocket',
        'visa' => 'visa', 'mc' => 'mc', 'mastercard' => 'mc', 'master' => 'mc',
        'amex' => 'amex', 'american express' => 'amex',
        'paypal' => 'paypal', 'stripe' => 'stripe',
    );
    if ( isset( $map[ $key ] ) ) return $map[ $key ];
    // Any string containing "bank" → bank style (City Bank, DBBL Bank, EBL Bank, etc.)
    if ( false !== strpos( $key, 'bank' ) || in_array( $key, array( 'dbbl', 'ebl', 'city', 'brac' ), true ) ) {
        return 'bank';
    }
    return 'custom';
}

/* Helper: inline SVG for secure trust badges (generic icons, IP-safe) */
function prolex_secure_badge_icon( $key ) {
    $icons = array(
        'ssl'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
        'lock'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
        'refund' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><polyline points="3 4 3 9 8 9"/></svg>',
        'pci'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
    );
    return isset( $icons[ $key ] ) ? $icons[ $key ] : $icons['ssl'];
}

/* Footer Trust/Payments Style Settings (v3.1.2) */
add_action( 'customize_register', function( $wp_customize ) {
    $num = function( $v ) { $v = absint( $v ); return $v ? $v : null; };

    /* ---- Trust Strip styles ---- */
    $trust_fields = array(
        'prolex_trust_title_size' => array( __( 'Title font size (px)', 'prolex' ), 14, 10, 28 ),
        'prolex_trust_sub_size'   => array( __( 'Subtitle font size (px)', 'prolex' ), 12, 9, 22 ),
        'prolex_trust_icon_size'  => array( __( 'Icon size (px)', 'prolex' ), 28, 16, 56 ),
        'prolex_trust_gap'        => array( __( 'Column gap (px)', 'prolex' ), 24, 8, 80 ),
        'prolex_trust_pad'        => array( __( 'Vertical padding (px)', 'prolex' ), 28, 8, 80 ),
    );
    foreach ( $trust_fields as $id => $f ) {
        $wp_customize->add_setting( $id, array( 'default' => $f[1], 'sanitize_callback' => 'absint' ) );
        $wp_customize->add_control( $id, array(
            'label' => $f[0], 'section' => 'prolex_footer_trust', 'type' => 'number',
            'input_attrs' => array( 'min' => $f[2], 'max' => $f[3], 'step' => 1 ),
        ) );
    }

    /* ---- Payment Badge styles ---- */
    $pay_fields = array(
        'prolex_pay_label_size' => array( __( 'Label font size (px)', 'prolex' ), 12, 9, 22 ),
        'prolex_pay_badge_h'    => array( __( 'Badge height (px)', 'prolex' ), 32, 20, 64 ),
        'prolex_pay_badge_px'   => array( __( 'Badge horizontal padding (px)', 'prolex' ), 12, 4, 40 ),
        'prolex_pay_badge_fs'   => array( __( 'Badge font size (px)', 'prolex' ), 12, 9, 22 ),
        'prolex_pay_gap'        => array( __( 'Gap between badges (px)', 'prolex' ), 10, 2, 40 ),
        'prolex_pay_pad'        => array( __( 'Vertical padding (px)', 'prolex' ), 22, 6, 80 ),
    );
    foreach ( $pay_fields as $id => $f ) {
        $wp_customize->add_setting( $id, array( 'default' => $f[1], 'sanitize_callback' => 'absint' ) );
        $wp_customize->add_control( $id, array(
            'label' => $f[0], 'section' => 'prolex_footer_payments', 'type' => 'number',
            'input_attrs' => array( 'min' => $f[2], 'max' => $f[3], 'step' => 1 ),
        ) );
    }
}, 40 );

add_action( 'wp_head', function() {
    $vars = array(
        '--ph-trust-title' => absint( get_theme_mod( 'prolex_trust_title_size', 14 ) ) . 'px',
        '--ph-trust-sub'   => absint( get_theme_mod( 'prolex_trust_sub_size', 12 ) ) . 'px',
        '--ph-trust-icon'  => absint( get_theme_mod( 'prolex_trust_icon_size', 28 ) ) . 'px',
        '--ph-trust-gap'   => absint( get_theme_mod( 'prolex_trust_gap', 24 ) ) . 'px',
        '--ph-trust-pad'   => absint( get_theme_mod( 'prolex_trust_pad', 28 ) ) . 'px',
        '--ph-pay-label'   => absint( get_theme_mod( 'prolex_pay_label_size', 12 ) ) . 'px',
        '--ph-pay-h'       => absint( get_theme_mod( 'prolex_pay_badge_h', 32 ) ) . 'px',
        '--ph-pay-px'      => absint( get_theme_mod( 'prolex_pay_badge_px', 12 ) ) . 'px',
        '--ph-pay-fs'      => absint( get_theme_mod( 'prolex_pay_badge_fs', 12 ) ) . 'px',
        '--ph-pay-gap'     => absint( get_theme_mod( 'prolex_pay_gap', 10 ) ) . 'px',
        '--ph-pay-pad'     => absint( get_theme_mod( 'prolex_pay_pad', 22 ) ) . 'px',
    );
    $css = ':root{';
    foreach ( $vars as $k => $v ) { $css .= $k . ':' . $v . ';'; }
    $css .= '}';
    echo "\n<style id=\"prolex-footer-style\">" . $css . "</style>\n";
}, 99 );

/* Reset-to-default buttons with confirmation modal (v3.1.4) */
add_action( 'customize_controls_enqueue_scripts', function() {
    /* setting => array( label, default, unit ) */
    $sections = array(
        'prolex_footer_trust' => array(
            'title'  => __( 'Footer: Trust Strip', 'prolex' ),
            'fields' => array(
                'prolex_trust_title_size' => array( __( 'Title font size', 'prolex' ), 14, 'px' ),
                'prolex_trust_sub_size'   => array( __( 'Subtitle font size', 'prolex' ), 12, 'px' ),
                'prolex_trust_icon_size'  => array( __( 'Icon size', 'prolex' ), 28, 'px' ),
                'prolex_trust_gap'        => array( __( 'Column gap', 'prolex' ), 24, 'px' ),
                'prolex_trust_pad'        => array( __( 'Vertical padding', 'prolex' ), 28, 'px' ),
            ),
        ),
        'prolex_footer_payments' => array(
            'title'  => __( 'Footer: Payment Badges', 'prolex' ),
            'fields' => array(
                'prolex_pay_label_size' => array( __( 'Label font size', 'prolex' ), 12, 'px' ),
                'prolex_pay_badge_h'    => array( __( 'Badge height', 'prolex' ), 32, 'px' ),
                'prolex_pay_badge_px'   => array( __( 'Badge horizontal padding', 'prolex' ), 12, 'px' ),
                'prolex_pay_badge_fs'   => array( __( 'Badge font size', 'prolex' ), 12, 'px' ),
                'prolex_pay_gap'        => array( __( 'Gap between badges', 'prolex' ), 10, 'px' ),
                'prolex_pay_pad'        => array( __( 'Vertical padding', 'prolex' ), 22, 'px' ),
            ),
        ),
    );
    $i18n = array(
        'btn'      => __( 'Reset style settings to default', 'prolex' ),
        'title'    => __( 'Reset style settings?', 'prolex' ),
        'intro'    => __( 'The following settings in this section will be reverted to their default values:', 'prolex' ),
        'note'     => __( 'Current → Default. Changes apply to the live preview immediately. Click "Publish" in the Customizer to save them permanently.', 'prolex' ),
        'current'  => __( 'Current', 'prolex' ),
        'default'  => __( 'Default', 'prolex' ),
        'unchanged'=> __( 'unchanged', 'prolex' ),
        'confirm'  => __( 'Reset to defaults', 'prolex' ),
        'cancel'   => __( 'Cancel', 'prolex' ),
        'exportBtn'   => __( 'Export styling as JSON', 'prolex' ),
        'exportTitle' => __( 'Export styling settings', 'prolex' ),
        'exportIntro' => __( 'Copy or download the current values for this section as JSON. You can reuse this file later to restore the same look.', 'prolex' ),
        'copy'        => __( 'Copy to clipboard', 'prolex' ),
        'copied'      => __( 'Copied!', 'prolex' ),
        'download'    => __( 'Download .json', 'prolex' ),
        'close'       => __( 'Close', 'prolex' ),
    );

    /* Modal CSS */
    $css = '
    .prolex-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:500000;display:flex;align-items:center;justify-content:center;padding:20px;animation:prolexFade .15s ease-out;}
    @keyframes prolexFade{from{opacity:0}to{opacity:1}}
    .prolex-modal{background:#fff;border-radius:10px;max-width:520px;width:100%;max-height:85vh;display:flex;flex-direction:column;box-shadow:0 25px 50px -12px rgba(0,0,0,.5);overflow:hidden;}
    .prolex-modal__head{padding:18px 22px;border-bottom:1px solid #e5e7eb;}
    .prolex-modal__head h2{margin:0;font-size:17px;font-weight:600;color:#0f172a;}
    .prolex-modal__head p{margin:6px 0 0;font-size:13px;color:#475569;line-height:1.5;}
    .prolex-modal__body{padding:14px 22px;overflow:auto;flex:1;}
    .prolex-modal__body ul{margin:0;padding:0;list-style:none;}
    .prolex-modal__body li{padding:10px 0;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:13px;}
    .prolex-modal__body li:last-child{border-bottom:0;}
    .prolex-modal__body .lbl{color:#0f172a;font-weight:500;}
    .prolex-modal__body .vals{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:#64748b;white-space:nowrap;}
    .prolex-modal__body .vals .cur{color:#b91c1c;}
    .prolex-modal__body .vals .arrow{margin:0 6px;color:#94a3b8;}
    .prolex-modal__body .vals .def{color:#16a34a;font-weight:600;}
    .prolex-modal__body .vals.eq{color:#94a3b8;}
    .prolex-modal__note{padding:10px 22px;background:#fef3c7;border-top:1px solid #fde68a;font-size:12px;color:#78350f;line-height:1.5;}
    .prolex-modal__foot{padding:14px 22px;border-top:1px solid #e5e7eb;display:flex;justify-content:flex-end;gap:8px;background:#f8fafc;}
    .prolex-modal__foot .button-primary{background:#b91c1c;border-color:#991b1b;box-shadow:none;text-shadow:none;}
    .prolex-modal__foot .button-primary:hover{background:#991b1b;border-color:#7f1d1d;}
    .prolex-reset-btn{width:100%;margin-top:8px!important;}
    .prolex-export-btn{width:100%;margin-top:6px!important;}
    .prolex-modal__body textarea.prolex-json{width:100%;min-height:220px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;line-height:1.5;padding:10px;border:1px solid #cbd5e1;border-radius:6px;background:#f8fafc;color:#0f172a;resize:vertical;}
    .prolex-modal__foot .button.is-copied{background:#16a34a;border-color:#15803d;color:#fff;}
    ';
    wp_add_inline_style( 'customize-controls', $css );

    $script = '(function(wp,$){
        if(!wp||!wp.customize) return;
        var SECTIONS = ' . wp_json_encode( $sections ) . ';
        var I18N = ' . wp_json_encode( $i18n ) . ';
        function openModal(sectionId){
            var conf = SECTIONS[sectionId]; if(!conf) return;
            var rows = "";
            Object.keys(conf.fields).forEach(function(setting){
                var f = conf.fields[setting];
                var label = f[0], def = f[1], unit = f[2]||"";
                var s = wp.customize(setting);
                var cur = s ? s.get() : def;
                var same = String(cur) === String(def);
                rows += "<li><span class=\"lbl\">" + label + "</span>" +
                    (same
                        ? "<span class=\"vals eq\">" + cur + unit + " (" + I18N.unchanged + ")</span>"
                        : "<span class=\"vals\"><span class=\"cur\">" + cur + unit + "</span><span class=\"arrow\">\u2192</span><span class=\"def\">" + def + unit + "</span></span>"
                    ) + "</li>";
            });
            var html =
                "<div class=\"prolex-modal-backdrop\" role=\"dialog\" aria-modal=\"true\">" +
                  "<div class=\"prolex-modal\">" +
                    "<div class=\"prolex-modal__head\">" +
                      "<h2>" + I18N.title + "</h2>" +
                      "<p><strong>" + conf.title + "</strong> \u2014 " + I18N.intro + "</p>" +
                    "</div>" +
                    "<div class=\"prolex-modal__body\"><ul>" + rows + "</ul></div>" +
                    "<div class=\"prolex-modal__note\">" + I18N.note + "</div>" +
                    "<div class=\"prolex-modal__foot\">" +
                      "<button type=\"button\" class=\"button prolex-modal__cancel\">" + I18N.cancel + "</button>" +
                      "<button type=\"button\" class=\"button button-primary prolex-modal__ok\">" + I18N.confirm + "</button>" +
                    "</div>" +
                  "</div>" +
                "</div>";
            var $m = $(html).appendTo(document.body);
            function close(){ $m.remove(); $(document).off("keydown.prolexModal"); }
            $m.on("click", ".prolex-modal__cancel", close);
            $m.on("click", function(e){ if(e.target===$m[0]) close(); });
            $(document).on("keydown.prolexModal", function(e){ if(e.key==="Escape") close(); });
            $m.on("click", ".prolex-modal__ok", function(){
                Object.keys(conf.fields).forEach(function(setting){
                    var s = wp.customize(setting); if(s) s.set(conf.fields[setting][1]);
                });
                close();
            });
            setTimeout(function(){ $m.find(".prolex-modal__cancel").trigger("focus"); }, 30);
        }
        function openExport(sectionId){
            var conf = SECTIONS[sectionId]; if(!conf) return;
            var payload = { theme:"prolex", section:sectionId, exported_at:new Date().toISOString(), settings:{} };
            Object.keys(conf.fields).forEach(function(setting){
                var s = wp.customize(setting);
                payload.settings[setting] = s ? s.get() : conf.fields[setting][1];
            });
            var json = JSON.stringify(payload, null, 2);
            var html =
                "<div class=\"prolex-modal-backdrop\" role=\"dialog\" aria-modal=\"true\">" +
                  "<div class=\"prolex-modal\">" +
                    "<div class=\"prolex-modal__head\">" +
                      "<h2>" + I18N.exportTitle + "</h2>" +
                      "<p><strong>" + conf.title + "</strong> \u2014 " + I18N.exportIntro + "</p>" +
                    "</div>" +
                    "<div class=\"prolex-modal__body\"><textarea class=\"prolex-json\" readonly></textarea></div>" +
                    "<div class=\"prolex-modal__foot\">" +
                      "<button type=\"button\" class=\"button prolex-modal__cancel\">" + I18N.close + "</button>" +
                      "<button type=\"button\" class=\"button prolex-modal__copy\">" + I18N.copy + "</button>" +
                      "<button type=\"button\" class=\"button button-primary prolex-modal__dl\">" + I18N.download + "</button>" +
                    "</div>" +
                  "</div>" +
                "</div>";
            var $m = $(html).appendTo(document.body);
            $m.find("textarea.prolex-json").val(json);
            function close(){ $m.remove(); $(document).off("keydown.prolexExport"); }
            $m.on("click", ".prolex-modal__cancel", close);
            $m.on("click", function(e){ if(e.target===$m[0]) close(); });
            $(document).on("keydown.prolexExport", function(e){ if(e.key==="Escape") close(); });
            $m.on("click", ".prolex-modal__copy", function(){
                var $btn = $(this);
                var ta = $m.find("textarea.prolex-json")[0]; ta.select(); ta.setSelectionRange(0, 999999);
                var done = function(){ $btn.addClass("is-copied").text(I18N.copied); setTimeout(function(){ $btn.removeClass("is-copied").text(I18N.copy); }, 1600); };
                if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(json).then(done, function(){ try{ document.execCommand("copy"); done(); }catch(e){} }); }
                else { try{ document.execCommand("copy"); done(); }catch(e){} }
            });
            $m.on("click", ".prolex-modal__dl", function(){
                var blob = new Blob([json], { type:"application/json" });
                var url = URL.createObjectURL(blob);
                var a = document.createElement("a");
                a.href = url; a.download = "prolex-" + sectionId.replace(/^prolex_/, "").replace(/_/g, "-") + ".json";
                document.body.appendChild(a); a.click(); document.body.removeChild(a);
                setTimeout(function(){ URL.revokeObjectURL(url); }, 1000);
            });
            setTimeout(function(){ $m.find("textarea.prolex-json").trigger("focus"); }, 30);
        }
        wp.customize.bind("ready", function(){
            Object.keys(SECTIONS).forEach(function(sectionId){
                var section = wp.customize.section(sectionId);
                if(!section) return;
                section.expanded.bind(function(isExpanded){
                    if(!isExpanded) return;
                    var $c = section.contentContainer;
                    if($c.find(".prolex-reset-btn").length) return;
                    var $li = $(
                        "<li class=\"customize-control\">" +
                          "<button type=\"button\" class=\"button prolex-reset-btn\">" + I18N.btn + "</button>" +
                          "<button type=\"button\" class=\"button prolex-export-btn\">" + I18N.exportBtn + "</button>" +
                        "</li>"
                    );
                    $c.find("ul.accordion-section-content, .accordion-section-content").first().append($li);
                    $li.on("click", ".prolex-reset-btn", function(){ openModal(sectionId); });
                    $li.on("click", ".prolex-export-btn", function(){ openExport(sectionId); });
                });
            });
        });
    })(window.wp, jQuery);';
    wp_add_inline_script( 'jquery', $script );
}, 50 );

/* =====================================================================
 *  Contact Page Settings (v3.4.18) — fully dynamic, no hardcoded values
 * ===================================================================== */
add_action( 'customize_register', function( $wp_customize ) {
    $wp_customize->add_section( 'prolex_contact', array(
        'title'    => __( 'Contact Page', 'prolex' ),
        'priority' => 125,
    ) );

    $fields = array(
        'prolex_contact_intro' => array(
            'label'   => __( 'Hero intro text', 'prolex' ),
            'type'    => 'textarea',
            'default' => 'অর্ডার, লাইসেন্স, ইনস্টলেশন অথবা সাপোর্ট — দ্রুত যোগাযোগ করুন। আমরা সাধারণত ১ ঘন্টার মধ্যে উত্তর দিই।',
            'sanitize'=> 'sanitize_textarea_field',
        ),
        'prolex_contact_response_time' => array(
            'label'   => __( 'Average response time', 'prolex' ),
            'type'    => 'text',
            'default' => '১ ঘন্টার মধ্যে',
            'sanitize'=> 'sanitize_text_field',
        ),
        'prolex_contact_wa_label' => array(
            'label'   => __( 'WhatsApp display label', 'prolex' ),
            'type'    => 'text',
            'default' => '+880 1919-052411',
            'sanitize'=> 'sanitize_text_field',
        ),
        'prolex_contact_address' => array(
            'label'   => __( 'Office address (multi-line)', 'prolex' ),
            'type'    => 'textarea',
            'default' => "নালিতাবাড়ী, শেরপুর, ময়মনসিংহ",
            'sanitize'=> 'sanitize_textarea_field',
        ),
        'prolex_contact_hours' => array(
            'label'   => __( 'Business hours (multi-line)', 'prolex' ),
            'type'    => 'textarea',
            'default' => "শনি – বৃহঃ : সকাল ১০টা – রাত ১০টা\nশুক্রবার : বন্ধ",
            'sanitize'=> 'sanitize_textarea_field',
        ),
        'prolex_contact_form_title' => array(
            'label'   => __( 'Form heading', 'prolex' ),
            'type'    => 'text',
            'default' => 'একটি মেসেজ পাঠান',
            'sanitize'=> 'sanitize_text_field',
        ),
        'prolex_contact_form_sub' => array(
            'label'   => __( 'Form sub-text', 'prolex' ),
            'type'    => 'textarea',
            'default' => 'নিচের ফর্মটি পূরণ করুন — আমরা যত দ্রুত সম্ভব রিপ্লাই করব।',
            'sanitize'=> 'sanitize_textarea_field',
        ),
        'prolex_contact_map_embed' => array(
            'label'      => __( 'Google Maps embed iframe (optional)', 'prolex' ),
            'description'=> __( 'Paste the full &lt;iframe&gt; tag from Google Maps → Share → Embed a map. Leave empty to hide the map.', 'prolex' ),
            'type'       => 'textarea',
            'default'    => '',
            'sanitize'   => 'wp_kses_post',
        ),
    );

    foreach ( $fields as $id => $f ) {
        $wp_customize->add_setting( $id, array(
            'default'           => $f['default'],
            'sanitize_callback' => $f['sanitize'],
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( $id, array(
            'label'       => $f['label'],
            'description' => isset( $f['description'] ) ? $f['description'] : '',
            'section'     => 'prolex_contact',
            'type'        => $f['type'],
        ) );
    }
}, 25 );

/* ============================================================
 * v3.5.65 — Support Ticket Email Templates (Customizer)
 *
 * Placeholders (use in subject & body):
 *   {site_name}      Site title
 *   {brand_name}     Brand (falls back to site name)
 *   {ticket_id}      Numeric ticket ID (#1234)
 *   {ticket_title}   Ticket subject
 *   {ticket_link}    Front-end link for the customer
 *   {admin_link}     wp-admin edit link (admin emails only)
 *   {user_name}      Customer display name
 *   {user_email}     Customer email
 *   {message}        The relevant message HTML (new ticket body, reply, etc.)
 *   {status_bn}      Status label (Bangla)
 *   {priority_bn}    Priority label (Bangla)
 *   {order_no}       Related order number (if provided)
 * ============================================================ */
add_action( 'customize_register', function ( $wp_customize ) {
    $wp_customize->add_section( 'prolex_ticket_emails', array(
        'title'       => __( 'Themes Plugin — Support Emails', 'prolex' ),
        'priority'    => 165,
        'description' => __( 'Support ticket email subject/body কাস্টমাইজ করুন। Placeholder: {site_name} {brand_name} {ticket_id} {ticket_title} {ticket_link} {admin_link} {user_name} {user_email} {message} {status_bn} {priority_bn} {order_no}', 'prolex' ),
    ) );

    $fields = array(
        // Admin: new ticket
        'prolex_temail_admin_new_subj' => array(
            'label'   => 'Admin → নতুন টিকেট: Subject',
            'type'    => 'text',
            'default' => '[{site_name}] নতুন টিকেট #{ticket_id} — {ticket_title}',
            'sanitize' => 'sanitize_text_field',
        ),
        'prolex_temail_admin_new_body' => array(
            'label'   => 'Admin → নতুন টিকেট: Body (HTML allowed)',
            'type'    => 'textarea',
            'default' => "<p><strong>নতুন সাপোর্ট টিকেট এসেছে।</strong></p>\n<p><strong>টিকেট:</strong> #{ticket_id} — {ticket_title}<br>\n<strong>গ্রাহক:</strong> {user_name} &lt;{user_email}&gt;<br>\n<strong>প্রায়োরিটি:</strong> {priority_bn}{order_no_block}</p>\n<hr>\n<div>{message}</div>\n<hr>\n<p><a href=\"{admin_link}\">Admin-এ ওপেন করুন →</a></p>",
            'sanitize' => 'wp_kses_post',
        ),
        // Admin: user reply
        'prolex_temail_admin_reply_subj' => array(
            'label'   => 'Admin → গ্রাহকের রিপ্লাই: Subject',
            'type'    => 'text',
            'default' => '[{site_name}] টিকেট #{ticket_id} — গ্রাহকের রিপ্লাই',
            'sanitize' => 'sanitize_text_field',
        ),
        'prolex_temail_admin_reply_body' => array(
            'label'   => 'Admin → গ্রাহকের রিপ্লাই: Body (HTML allowed)',
            'type'    => 'textarea',
            'default' => "<p>গ্রাহক টিকেট <strong>#{ticket_id} — {ticket_title}</strong> এ নতুন রিপ্লাই দিয়েছেন।</p>\n<p><strong>গ্রাহক:</strong> {user_name} &lt;{user_email}&gt;</p>\n<hr>\n<div>{message}</div>\n<hr>\n<p><a href=\"{admin_link}\">Admin-এ রিপ্লাই করুন →</a></p>",
            'sanitize' => 'wp_kses_post',
        ),
        // User: staff reply
        'prolex_temail_user_reply_subj' => array(
            'label'   => 'গ্রাহককে → সাপোর্ট রিপ্লাই: Subject',
            'type'    => 'text',
            'default' => '[{brand_name}] টিকেট #{ticket_id} — সাপোর্ট থেকে রিপ্লাই এসেছে',
            'sanitize' => 'sanitize_text_field',
        ),
        'prolex_temail_user_reply_body' => array(
            'label'   => 'গ্রাহককে → সাপোর্ট রিপ্লাই: Body (HTML allowed)',
            'type'    => 'textarea',
            'default' => "<p>প্রিয় {user_name},</p>\n<p>আপনার টিকেট <strong>#{ticket_id} — {ticket_title}</strong>-এ {brand_name} সাপোর্ট টিম থেকে নতুন রিপ্লাই এসেছে:</p>\n<blockquote style=\"border-left:3px solid #2563eb;padding:8px 12px;background:#f8fafc;margin:12px 0\">{message}</blockquote>\n<p><a href=\"{ticket_link}\">টিকেট ওপেন করুন →</a></p>\n<p style=\"color:#64748b;font-size:13px\">— {brand_name} সাপোর্ট টিম</p>",
            'sanitize' => 'wp_kses_post',
        ),
        // User: ticket created confirmation
        'prolex_temail_user_new_subj' => array(
            'label'   => 'গ্রাহককে → টিকেট কনফার্মেশন: Subject',
            'type'    => 'text',
            'default' => '[{brand_name}] আপনার টিকেট #{ticket_id} গ্রহণ করা হয়েছে',
            'sanitize' => 'sanitize_text_field',
        ),
        'prolex_temail_user_new_body' => array(
            'label'   => 'গ্রাহককে → টিকেট কনফার্মেশন: Body (HTML allowed)',
            'type'    => 'textarea',
            'default' => "<p>প্রিয় {user_name},</p>\n<p>আপনার সাপোর্ট টিকেট <strong>#{ticket_id} — {ticket_title}</strong> সফলভাবে গ্রহণ করা হয়েছে। আমাদের সাপোর্ট টিম শীঘ্রই উত্তর দিবে।</p>\n<p><a href=\"{ticket_link}\">টিকেট দেখুন →</a></p>\n<p style=\"color:#64748b;font-size:13px\">— {brand_name} সাপোর্ট টিম</p>",
            'sanitize' => 'wp_kses_post',
        ),
        // User: status change
        'prolex_temail_user_status_subj' => array(
            'label'   => 'গ্রাহককে → স্ট্যাটাস আপডেট: Subject',
            'type'    => 'text',
            'default' => '[{brand_name}] টিকেট #{ticket_id} — স্ট্যাটাস: {status_bn}',
            'sanitize' => 'sanitize_text_field',
        ),
        'prolex_temail_user_status_body' => array(
            'label'   => 'গ্রাহককে → স্ট্যাটাস আপডেট: Body (HTML allowed)',
            'type'    => 'textarea',
            'default' => "<p>প্রিয় {user_name},</p>\n<p>আপনার টিকেট <strong>#{ticket_id} — {ticket_title}</strong>-এর স্ট্যাটাস আপডেট হয়েছে: <strong>{status_bn}</strong>।</p>\n<p><a href=\"{ticket_link}\">টিকেট দেখুন →</a></p>\n<p style=\"color:#64748b;font-size:13px\">— {brand_name} সাপোর্ট টিম</p>",
            'sanitize' => 'wp_kses_post',
        ),
    );

    foreach ( $fields as $key => $f ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $f['default'],
            'sanitize_callback' => $f['sanitize'],
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( $key, array(
            'label'    => __( $f['label'], 'prolex' ),
            'section'  => 'prolex_ticket_emails',
            'type'     => $f['type'],
        ) );
    }

    // Toggle: notify user on staff status change (no reply)
    $wp_customize->add_setting( 'prolex_temail_notify_status', array(
        'default'           => 1,
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_temail_notify_status', array(
        'label'   => __( 'গ্রাহককে status-change ইমেইল পাঠান (reply ছাড়া শুধু status বদলালেও)', 'prolex' ),
        'section' => 'prolex_ticket_emails',
        'type'    => 'checkbox',
    ) );

    // Toggle: notify staff when assigned to a ticket (single + bulk)
    $wp_customize->add_setting( 'prolex_temail_notify_assignee', array(
        'default'           => 1,
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_temail_notify_assignee', array(
        'label'       => __( 'এসাইনি স্টাফকে ইমেইল নোটিফিকেশন পাঠান (Single + Bulk Assignment)', 'prolex' ),
        'description' => __( 'বন্ধ থাকলে কোনো টিকেট কাউকে এসাইন করলে স্টাফকে ইমেইল পাঠানো হবে না — শুধু metadata আপডেট হবে।', 'prolex' ),
        'section'     => 'prolex_ticket_emails',
        'type'        => 'checkbox',
    ) );

    // Per-role overrides for assignee notifications.
    // Each role can be: 1 = always send, 0 = never send (overrides master toggle for that role).
    $role_toggles = array(
        'administrator' => __( 'Administrator role-এর জন্য এসাইনি ইমেইল পাঠান', 'prolex' ),
        'editor'        => __( 'Editor role-এর জন্য এসাইনি ইমেইল পাঠান', 'prolex' ),
        'shop_manager'  => __( 'Shop Manager role-এর জন্য এসাইনি ইমেইল পাঠান', 'prolex' ),
    );
    foreach ( $role_toggles as $role => $label ) {
        $sid = 'prolex_temail_notify_assignee_role_' . $role;
        $wp_customize->add_setting( $sid, array(
            'default'           => 1,
            'sanitize_callback' => 'absint',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( $sid, array(
            'label'       => $label,
            'description' => __( 'Master toggle চালু থাকলে এই role-ভিত্তিক পছন্দ প্রযোজ্য হবে।', 'prolex' ),
            'section'     => 'prolex_ticket_emails',
            'type'        => 'checkbox',
        ) );
    }
}, 30 );

/* FAQ style controls (v3.7.2) */
add_action( 'customize_register', function( $wp_customize ) {
    $wp_customize->add_section( 'prolex_faq_style', array(
        'title'       => __( 'FAQ Style', 'prolex' ),
        'priority'    => 67,
        'description' => __( 'Single product page-এর FAQ সেকশনের ব্যাজ কালার, accent gradient ও animation speed কাস্টমাইজ করুন। ফাঁকা রাখলে accent color থেকে অটো-derived হবে।', 'prolex' ),
    ) );

    $wp_customize->add_setting( 'prolex_faq_preset', array(
        'default'           => 'modern',
        'sanitize_callback' => function( $v ) {
            return in_array( $v, array( 'modern', 'minimal', 'bold', 'glass', 'soft' ), true ) ? $v : 'modern';
        },
        'transport'         => 'refresh',
    ) );
    if ( class_exists( 'Prolex_FAQ_Preset_Control' ) ) {
        $wp_customize->add_control( new Prolex_FAQ_Preset_Control( $wp_customize, 'prolex_faq_preset', array(
            'label'       => __( 'Style preset (এক-ক্লিকে লেআউট)', 'prolex' ),
            'description' => __( 'থাম্বনেইল-এ ক্লিক করুন। নিচের কালার/স্পিড কন্ট্রোলগুলো preset-এর উপর override হিসেবে কাজ করবে।', 'prolex' ),
            'section'     => 'prolex_faq_style',
        ) ) );
    } else {
        $wp_customize->add_control( 'prolex_faq_preset', array(
            'label'   => __( 'Style preset', 'prolex' ),
            'section' => 'prolex_faq_style',
            'type'    => 'select',
            'choices' => array(
                'modern'  => 'Modern', 'minimal' => 'Minimal', 'bold' => 'Bold', 'glass' => 'Glass', 'soft' => 'Soft',
            ),
        ) );
    }

    $colors = array(
        'prolex_faq_badge_bg'   => __( 'Number badge background (খালি = accent থেকে অটো)', 'prolex' ),
        'prolex_faq_badge_fg'   => __( 'Number badge text color (open state)', 'prolex' ),
        'prolex_faq_grad_from'  => __( 'Accent gradient — start color (খালি = accent)', 'prolex' ),
        'prolex_faq_grad_to'    => __( 'Accent gradient — end color (খালি = accent 40%)', 'prolex' ),
    );
    $defaults = array(
        'prolex_faq_badge_bg'  => '',
        'prolex_faq_badge_fg'  => '#ffffff',
        'prolex_faq_grad_from' => '',
        'prolex_faq_grad_to'   => '',
    );
    foreach ( $colors as $id => $label ) {
        $wp_customize->add_setting( $id, array(
            'default'           => $defaults[ $id ],
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array(
            'label'   => $label,
            'section' => 'prolex_faq_style',
        ) ) );
    }

    $wp_customize->add_setting( 'prolex_faq_speed', array(
        'default'           => 350,
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_faq_speed', array(
        'label'       => __( 'Open/close animation speed (ms)', 'prolex' ),
        'description' => __( '0 = instant, 350 = default, 600+ = slow। recommended: 200–500।', 'prolex' ),
        'section'     => 'prolex_faq_style',
        'type'        => 'number',
        'input_attrs' => array( 'min' => 0, 'max' => 2000, 'step' => 25 ),
    ) );

    $wp_customize->add_setting( 'prolex_faq_radius', array(
        'default'           => 14,
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_faq_radius', array(
        'label'       => __( 'Card corner radius (px)', 'prolex' ),
        'section'     => 'prolex_faq_style',
        'type'        => 'number',
        'input_attrs' => array( 'min' => 0, 'max' => 40, 'step' => 1 ),
    ) );

    $wp_customize->add_setting( 'prolex_faq_bar_w', array(
        'default'           => 3,
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'prolex_faq_bar_w', array(
        'label'       => __( 'Accent gradient bar width (px) — open কার্ডের বাম পাশের bar', 'prolex' ),
        'section'     => 'prolex_faq_style',
        'type'        => 'number',
        'input_attrs' => array( 'min' => 0, 'max' => 12, 'step' => 1 ),
    ) );
} );

/* FAQ preset body class (v3.7.3) */
add_filter( 'body_class', function( $classes ) {
    $preset = get_theme_mod( 'prolex_faq_preset', 'modern' );
    if ( ! in_array( $preset, array( 'modern', 'minimal', 'bold', 'glass', 'soft' ), true ) ) {
        $preset = 'modern';
    }
    $classes[] = 'ps-faq-preset-' . $preset;
    return $classes;
} );

/* FAQ preset visual thumbnail control (v3.7.4) */
add_action( 'customize_register', function() {
    if ( ! class_exists( 'WP_Customize_Control' ) || class_exists( 'Prolex_FAQ_Preset_Control' ) ) {
        return;
    }
    class Prolex_FAQ_Preset_Control extends WP_Customize_Control {
        public $type = 'prolex_faq_preset';
        public function render_content() {
            $presets = array(
                'modern'  => array( 'label' => 'Modern',  'desc' => 'Gradient bar + numbered badge' ),
                'minimal' => array( 'label' => 'Minimal', 'desc' => 'Flat hairline border, no bar' ),
                'bold'    => array( 'label' => 'Bold',    'desc' => 'Thick border + hard shadow' ),
                'glass'   => array( 'label' => 'Glass',   'desc' => 'Frosted blur, translucent' ),
                'soft'    => array( 'label' => 'Soft',    'desc' => 'Pillowy, rounded, gentle shadow' ),
            );
            $value = $this->value();
            ?>
            <?php if ( ! empty( $this->label ) ) : ?>
                <span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
            <?php endif; ?>
            <?php if ( ! empty( $this->description ) ) : ?>
                <span class="description customize-control-description"><?php echo wp_kses_post( $this->description ); ?></span>
            <?php endif; ?>
            <div class="prolex-faq-presets">
                <?php foreach ( $presets as $slug => $info ) :
                    $checked = $value === $slug ? ' checked' : '';
                    $id = $this->id . '-' . $slug;
                ?>
                    <label class="prolex-faq-preset prolex-faq-preset--<?php echo esc_attr( $slug ); ?><?php echo $value === $slug ? ' is-active' : ''; ?>" for="<?php echo esc_attr( $id ); ?>">
                        <input type="radio" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $this->id ); ?>" value="<?php echo esc_attr( $slug ); ?>"<?php echo $checked; ?> <?php $this->link(); ?> />
                        <span class="prolex-faq-preset__thumb" aria-hidden="true">
                            <span class="pfp-card pfp-card--open">
                                <span class="pfp-bar"></span>
                                <span class="pfp-badge">01</span>
                                <span class="pfp-line pfp-line--q"></span>
                                <span class="pfp-chev"></span>
                            </span>
                            <span class="pfp-card">
                                <span class="pfp-bar"></span>
                                <span class="pfp-badge pfp-badge--ghost">02</span>
                                <span class="pfp-line pfp-line--q"></span>
                                <span class="pfp-chev"></span>
                            </span>
                            <span class="pfp-card">
                                <span class="pfp-bar"></span>
                                <span class="pfp-badge pfp-badge--ghost">03</span>
                                <span class="pfp-line pfp-line--q pfp-line--short"></span>
                                <span class="pfp-chev"></span>
                            </span>
                        </span>
                        <span class="prolex-faq-preset__meta">
                            <strong><?php echo esc_html( $info['label'] ); ?></strong>
                            <small><?php echo esc_html( $info['desc'] ); ?></small>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php
        }
    }
}, 5 );

/* Customizer-side styles for the thumbnail picker */
add_action( 'customize_controls_print_styles', function() {
    ?>
    <style>
    .prolex-faq-presets{display:grid;grid-template-columns:1fr;gap:8px;margin-top:8px}
    .prolex-faq-preset{display:flex;gap:10px;align-items:center;padding:8px;border:1px solid #dcdcde;border-radius:8px;cursor:pointer;background:#fff;transition:border-color .15s,box-shadow .15s,transform .15s}
    .prolex-faq-preset:hover{border-color:#2271b1;transform:translateY(-1px);box-shadow:0 4px 12px -6px rgba(0,0,0,.2)}
    .prolex-faq-preset.is-active{border-color:#2271b1;box-shadow:0 0 0 2px rgba(34,113,177,.25)}
    .prolex-faq-preset input{position:absolute;opacity:0;pointer-events:none}
    .prolex-faq-preset__thumb{display:flex;flex-direction:column;gap:4px;width:108px;flex-shrink:0;padding:8px;border-radius:6px;background:#0f1421;overflow:hidden}
    .prolex-faq-preset__meta{display:flex;flex-direction:column;gap:2px;line-height:1.3;min-width:0}
    .prolex-faq-preset__meta strong{font-size:13px}
    .prolex-faq-preset__meta small{color:#666;font-size:11px}
    .pfp-card{position:relative;display:flex;align-items:center;gap:5px;padding:5px 6px;background:#1a2236;border:1px solid #2b3550;border-radius:5px;overflow:hidden}
    .pfp-card--open{border-color:#3b82f6}
    .pfp-bar{position:absolute;left:0;top:0;bottom:0;width:2px;background:linear-gradient(180deg,#3b82f6,rgba(59,130,246,.4));opacity:0}
    .pfp-card--open .pfp-bar{opacity:1}
    .pfp-badge{display:inline-flex;align-items:center;justify-content:center;min-width:14px;height:11px;padding:0 3px;font-size:7px;font-weight:700;color:#fff;background:#3b82f6;border-radius:3px;letter-spacing:.3px}
    .pfp-badge--ghost{background:rgba(59,130,246,.22);color:#7aa8ff}
    .pfp-line{flex:1;height:3px;background:rgba(255,255,255,.45);border-radius:2px}
    .pfp-line--short{max-width:55%}
    .pfp-chev{width:7px;height:7px;border-right:1.5px solid rgba(255,255,255,.55);border-bottom:1.5px solid rgba(255,255,255,.55);transform:rotate(45deg) translateY(-2px);flex-shrink:0}
    .pfp-card--open .pfp-chev{transform:rotate(-135deg)}
    /* Minimal */
    .prolex-faq-preset--minimal .pfp-card{background:transparent;border-width:0 0 1px 0;border-color:#2b3550;border-radius:0}
    .prolex-faq-preset--minimal .pfp-bar{display:none}
    .prolex-faq-preset--minimal .pfp-badge{background:transparent;color:#9bb4d4;font-size:7px}
    /* Bold */
    .prolex-faq-preset--bold .pfp-card{border-width:2px;border-radius:3px}
    .prolex-faq-preset--bold .pfp-card--open{box-shadow:2px 2px 0 0 #3b82f6}
    .prolex-faq-preset--bold .pfp-badge{min-width:16px;height:13px;font-size:7px;border-radius:3px}
    .prolex-faq-preset--bold .pfp-bar{width:3px}
    /* Glass */
    .prolex-faq-preset--glass .prolex-faq-preset__thumb{background:linear-gradient(135deg,#1e2a4a,#0d1525)}
    .prolex-faq-preset--glass .pfp-card{background:rgba(255,255,255,.06);backdrop-filter:blur(6px);border-color:rgba(255,255,255,.12)}
    .prolex-faq-preset--glass .pfp-badge{background:rgba(59,130,246,.35)}
    /* Soft */
    .prolex-faq-preset--soft .pfp-card{border-color:transparent;border-radius:10px;background:#1f2942;box-shadow:0 3px 8px -4px rgba(0,0,0,.6)}
    .prolex-faq-preset--soft .pfp-bar{display:none}
    .prolex-faq-preset--soft .pfp-badge{border-radius:5px}
    </style>
    <?php
} );

/* Live-update active class when user clicks a thumbnail */
add_action( 'customize_controls_print_footer_scripts', function() {
    ?>
    <script>
    (function(){
        if (!window.wp || !wp.customize) return;
        wp.customize('prolex_faq_preset', function(setting){
            setting.bind(function(val){
                document.querySelectorAll('.prolex-faq-preset').forEach(function(el){
                    el.classList.toggle('is-active', el.classList.contains('prolex-faq-preset--' + val));
                });
            });
        });
    })();
    </script>
    <?php
} );

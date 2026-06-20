<?php
/**
 * Themes Plugin Pixel Perfect Child — Theme Settings page
 *
 * Adds an "Themes Plugin Settings" admin page (Appearance → Themes Plugin Settings) so the
 * site owner can change logo, colors, header & footer options without code.
 *
 * Stored in a single option array: `prolex_child_settings`.
 * Front-end consumers should call `prolex_child_get( $key, $default )`.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* -----------------------------------------------------------
 * Defaults
 * ----------------------------------------------------------- */
function prolex_child_defaults() {
    return array(
        // Brand
        'logo_id'           => 0,
        'logo_url'          => '',
        'favicon_id'        => 0,
        'site_tagline'      => '',

        // Colors
        'color_primary'     => '#ff6a00',
        'color_secondary'   => '#ff2d6f',
        'color_accent'      => '#3b82f6',
        'color_bg'          => '#0b0b14',
        'color_text'        => '#f5f5f7',

        // Header
        'header_layout'     => 'default', // default | centered | minimal
        'header_sticky'     => 1,
        'header_show_search'=> 1,
        'header_top_bar'    => 1,
        'header_condense'   => 1, // condense on scroll
        'header_blur'       => 1, // backdrop blur when scrolled
        'header_nav_underline' => 1, // animated underline on nav links
        'header_notice'     => 'প্রিমিয়াম WordPress থিম ও প্লাগইন — অরিজিনাল লাইসেন্সসহ।',
        'header_phone'      => '+880 19190 52411',
        'header_email'      => 'admin@themesplugin.net',
        'header_whatsapp'   => '8801919052411',
        'header_cta_text'   => 'কিনুন',
        'header_cta_url'    => '/#pricing',

        // Chat widget (tp-aibot) branding & human handoff
        'chat_brand_logo_id'   => 0,
        'chat_human_handoff'   => 1,
        'chat_handoff_label'   => '👤 মানুষের সাথে কথা বলুন (WhatsApp)',
        'chat_handoff_number'  => '', // empty = use header_whatsapp
        'chat_handoff_prefill' => 'হ্যালো! আমার একটু সাহায্য দরকার।',

        // Footer
        'footer_about'      => 'বাংলাদেশের নাম্বার ১ প্রিমিয়াম WordPress প্লাগইন, থিম ও টুলস মার্কেটপ্লেস।',
        'footer_copyright'  => '© ' . date( 'Y' ) . ' Themes Plugin। সর্বস্বত্ব সংরক্ষিত।',
        'footer_show_newsletter' => 1,
        'footer_show_payments'   => 1,
        'footer_facebook'   => '',
        'footer_instagram'  => '',
        'footer_youtube'    => '',

        // Legal pages
        'legal_privacy_updated'   => '', // YYYY-MM-DD; empty = auto (today)
        'legal_terms_updated'     => '',
        'legal_refund_updated'    => '',

        // Account / License renewal
        // Renew URL template. Available tokens:
        //   {order_no}, {order_id}, {product_ids}, {site}, {email}
        'renew_url'               => '/checkout/?renew={order_no}',
        // Show "Renew" button when remaining days are <= this threshold.
        // Always shown for expired licenses regardless of this value.
        'renew_threshold_days'    => 7,
        'renew_button_label'      => '🔁 এখনই রিনিউ করুন',
        // Newline-separated list of allowed hosts for the renew URL.
        // Empty = only the site's own host. Leading "." = match all subdomains.
        'renew_allowed_domains'   => '',

        // ----- Why Us / Comparison section (v1.6.80) -----
        'whyus_enable_home'    => 1,
        'whyus_enable_single'  => 1,
        'whyus_eyebrow'        => 'তুলনা করুন',
        'whyus_title'          => 'আমরা vs অন্যান্য মার্কেটপ্লেস',
        'whyus_sub'            => 'কেন হাজারো গ্রাহক আমাদের বেছে নেন — এক নজরে পার্থক্য।',
        'whyus_ribbon_text'    => 'RECOMMENDED',
        'whyus_us_heading'     => '', // empty = brand name
        'whyus_them_heading'   => 'অন্যান্য (Nulled/Random Seller)',
        'whyus_us_color'       => '#15803d',
        'whyus_them_color'     => '#b91c1c',
        // Each line: "text" OR "text || small note"
        'whyus_us_items'       => "১০০% Original License (Verified)\nবাংলায় লাইভ সাপোর্ট\nফ্রি ইনস্টলেশন সার্ভিস\nপেমেন্টের পর ৫ মিনিটে ডেলিভারি\nফ্রি আপডেট || (eligible products)\n৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড\nবিকাশ/নগদ/রকেট/কার্ড সব সাপোর্টেড",
        'whyus_them_items'     => "Nulled / Cracked ভার্সন — হ্যাক রিস্ক\nইংলিশে সাপোর্ট বা সাপোর্টই নেই\nইনস্টলেশনে নিজেকেই বুঝতে হবে\nম্যানুয়াল ডেলিভারি, ঘণ্টার অপেক্ষা\nআপডেটে আলাদা টাকা দিতে হয়\nরিফান্ড নেই, কাজ না করলেও\nশুধু কার্ড / PayPal — bKash সাপোর্ট নেই",

        // ----- Single Product page card colors (v1.6.82) -----
        // Applied to every .ps-* card (problem / feature / tier / step / price-box / pill / eyebrow).
        'ps_card_bg'            => '#ffffff',
        'ps_card_text'          => '#0f172a',
        'ps_card_border'        => '#e2e8f0',
        'ps_card_muted'         => '#64748b',
        'ps_problem_accent'     => '#ef4444',
        'ps_feature_accent'     => '#10b981',
        'ps_eyebrow_bg'         => '#fff7ed',
        'ps_eyebrow_text'       => '#c2410c',
        'ps_price_box_bg'       => '#fff7ed',
        'ps_price_box_border'   => '#fdba74',
        'ps_price_main_color'   => '#ea580c',
        'ps_tier_popular_color' => '#ea580c',
    );
}

/* -----------------------------------------------------------
 * Getter
 * ----------------------------------------------------------- */
function prolex_child_get( $key, $default = null ) {
    $opts = wp_parse_args( get_option( 'prolex_child_settings', array() ), prolex_child_defaults() );
    if ( null === $default ) {
        $defaults = prolex_child_defaults();
        $default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
    }
    return isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : $default;
}

/* -----------------------------------------------------------
 * Register option + sanitize
 * ----------------------------------------------------------- */
add_action( 'admin_init', function () {
    register_setting(
        'prolex_child_settings_group',
        'prolex_child_settings',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'prolex_child_sanitize',
            'default'           => prolex_child_defaults(),
        )
    );
} );

function prolex_child_sanitize( $input ) {
    $d   = prolex_child_defaults();
    $out = array();

    $out['logo_id']      = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : 0;
    $out['logo_url']     = $out['logo_id'] ? esc_url_raw( wp_get_attachment_url( $out['logo_id'] ) ) : '';
    $out['favicon_id']   = isset( $input['favicon_id'] ) ? absint( $input['favicon_id'] ) : 0;
    $out['site_tagline'] = isset( $input['site_tagline'] ) ? sanitize_text_field( $input['site_tagline'] ) : '';

    foreach ( array( 'color_primary', 'color_secondary', 'color_accent', 'color_bg', 'color_text' ) as $c ) {
        $val      = isset( $input[ $c ] ) ? sanitize_hex_color( $input[ $c ] ) : '';
        $out[ $c ] = $val ? $val : $d[ $c ];
    }

    $out['header_layout']      = in_array( ( $input['header_layout'] ?? '' ), array( 'default', 'centered', 'minimal' ), true ) ? $input['header_layout'] : 'default';
    $out['header_sticky']      = empty( $input['header_sticky'] ) ? 0 : 1;
    $out['header_show_search'] = empty( $input['header_show_search'] ) ? 0 : 1;
    $out['header_top_bar']     = empty( $input['header_top_bar'] ) ? 0 : 1;
    $out['header_condense']        = empty( $input['header_condense'] ) ? 0 : 1;
    $out['header_blur']            = empty( $input['header_blur'] ) ? 0 : 1;
    $out['header_nav_underline']   = empty( $input['header_nav_underline'] ) ? 0 : 1;
    $out['header_notice']      = sanitize_text_field( $input['header_notice'] ?? '' );
    $out['header_phone']       = sanitize_text_field( $input['header_phone'] ?? '' );
    $out['header_email']       = sanitize_email( $input['header_email'] ?? '' );
    $out['header_whatsapp']    = preg_replace( '/[^0-9]/', '', $input['header_whatsapp'] ?? '' );
    $out['header_cta_text']    = sanitize_text_field( $input['header_cta_text'] ?? '' );
    $out['header_cta_url']     = esc_url_raw( $input['header_cta_url'] ?? '' );

    // Chat branding
    $out['chat_brand_logo_id']   = isset( $input['chat_brand_logo_id'] ) ? absint( $input['chat_brand_logo_id'] ) : 0;
    $out['chat_human_handoff']   = empty( $input['chat_human_handoff'] ) ? 0 : 1;
    $out['chat_handoff_label']   = sanitize_text_field( $input['chat_handoff_label'] ?? '' );
    $out['chat_handoff_number']  = preg_replace( '/[^0-9]/', '', $input['chat_handoff_number'] ?? '' );
    $out['chat_handoff_prefill'] = sanitize_text_field( $input['chat_handoff_prefill'] ?? '' );

    $out['footer_about']            = wp_kses_post( $input['footer_about'] ?? '' );
    $out['footer_copyright']        = wp_kses_post( $input['footer_copyright'] ?? '' );
    $out['footer_show_newsletter']  = empty( $input['footer_show_newsletter'] ) ? 0 : 1;
    $out['footer_show_payments']    = empty( $input['footer_show_payments'] ) ? 0 : 1;
    $out['footer_facebook']         = esc_url_raw( $input['footer_facebook'] ?? '' );
    $out['footer_instagram']        = esc_url_raw( $input['footer_instagram'] ?? '' );
    $out['footer_youtube']          = esc_url_raw( $input['footer_youtube'] ?? '' );

    // Legal: accept YYYY-MM-DD only; empty falls back to "today" at render time.
    foreach ( array( 'legal_privacy_updated', 'legal_terms_updated', 'legal_refund_updated' ) as $lk ) {
        $v = isset( $input[ $lk ] ) ? trim( (string) $input[ $lk ] ) : '';
        if ( $v && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) {
            $out[ $lk ] = $v;
        } else {
            $out[ $lk ] = '';
        }
    }

    // Account / Renewal
    $renew_raw = isset( $input['renew_url'] ) ? trim( (string) $input['renew_url'] ) : '';
    if ( $renew_raw === '' ) {
        $out['renew_url'] = $d['renew_url'];
    } else {
        // Allow tokens like {order_no} in the URL — esc_url_raw would strip
        // braces in some setups, so sanitize tokens-safe by allowing { } first.
        $out['renew_url'] = esc_url_raw( $renew_raw, array( 'http', 'https', 'mailto' ) );
        if ( $out['renew_url'] === '' ) {
            // Relative URL or token-only — keep as-is after basic sanitisation.
            $out['renew_url'] = wp_kses( $renew_raw, array() );
        }
    }
    $out['renew_threshold_days'] = isset( $input['renew_threshold_days'] )
        ? max( 0, min( 365, (int) $input['renew_threshold_days'] ) )
        : $d['renew_threshold_days'];
    $out['renew_button_label']   = isset( $input['renew_button_label'] )
        ? sanitize_text_field( $input['renew_button_label'] )
        : $d['renew_button_label'];
    if ( $out['renew_button_label'] === '' ) {
        $out['renew_button_label'] = $d['renew_button_label'];
    }

    // Allowed-domain allowlist for renew redirects. One host per line; lowercase,
    // scheme/path/port stripped. Leading "." marks a subdomain wildcard.
    $raw_hosts = isset( $input['renew_allowed_domains'] ) ? (string) $input['renew_allowed_domains'] : '';
    $clean     = array();
    foreach ( preg_split( '/[\r\n,]+/', $raw_hosts ) as $line ) {
        $line = trim( (string) $line );
        if ( $line === '' ) { continue; }
        $wild = ( strpos( $line, '.' ) === 0 );
        if ( $wild ) { $line = substr( $line, 1 ); }
        if ( preg_match( '#^[a-z]+://#i', $line ) ) {
            $p    = wp_parse_url( $line );
            $line = isset( $p['host'] ) ? $p['host'] : '';
        } else {
            $line = preg_replace( '#[/:].*$#', '', $line );
        }
        $line = strtolower( trim( (string) $line ) );
        if ( $line !== '' && preg_match( '/^[a-z0-9.\-]+$/', $line ) ) {
            $clean[] = ( $wild ? '.' : '' ) . $line;
        }
    }
    $out['renew_allowed_domains'] = implode( "\n", array_values( array_unique( $clean ) ) );

    // ----- Why Us / Comparison (v1.6.80) -----
    $out['whyus_enable_home']   = empty( $input['whyus_enable_home'] ) ? 0 : 1;
    $out['whyus_enable_single'] = empty( $input['whyus_enable_single'] ) ? 0 : 1;
    $out['whyus_eyebrow']       = sanitize_text_field( $input['whyus_eyebrow']      ?? $d['whyus_eyebrow'] );
    $out['whyus_title']         = sanitize_text_field( $input['whyus_title']        ?? $d['whyus_title'] );
    $out['whyus_sub']           = sanitize_text_field( $input['whyus_sub']          ?? $d['whyus_sub'] );
    $out['whyus_ribbon_text']   = sanitize_text_field( $input['whyus_ribbon_text']  ?? $d['whyus_ribbon_text'] );
    $out['whyus_us_heading']    = sanitize_text_field( $input['whyus_us_heading']   ?? '' );
    $out['whyus_them_heading']  = sanitize_text_field( $input['whyus_them_heading'] ?? $d['whyus_them_heading'] );
    foreach ( array( 'whyus_us_color', 'whyus_them_color' ) as $ck ) {
        $cv = isset( $input[ $ck ] ) ? sanitize_hex_color( $input[ $ck ] ) : '';
        $out[ $ck ] = $cv ? $cv : $d[ $ck ];
    }
    foreach ( array( 'whyus_us_items', 'whyus_them_items' ) as $lk ) {
        $raw = isset( $input[ $lk ] ) ? (string) $input[ $lk ] : '';
        // Normalise line endings + strip control chars; keep || separator.
        $raw = preg_replace( '/\r\n?/', "\n", $raw );
        $lines = array();
        foreach ( explode( "\n", $raw ) as $ln ) {
            $ln = trim( wp_strip_all_tags( $ln ) );
            if ( $ln !== '' ) { $lines[] = $ln; }
        }
        $out[ $lk ] = implode( "\n", $lines );
        if ( $out[ $lk ] === '' ) { $out[ $lk ] = $d[ $lk ]; }
    }

    // ----- Single Product card colors (v1.6.82) -----
    $ps_color_keys = array(
        'ps_card_bg', 'ps_card_text', 'ps_card_border', 'ps_card_muted',
        'ps_problem_accent', 'ps_feature_accent',
        'ps_eyebrow_bg', 'ps_eyebrow_text',
        'ps_price_box_bg', 'ps_price_box_border', 'ps_price_main_color',
        'ps_tier_popular_color',
    );
    foreach ( $ps_color_keys as $ck ) {
        $cv = isset( $input[ $ck ] ) ? sanitize_hex_color( $input[ $ck ] ) : '';
        $out[ $ck ] = $cv ? $cv : $d[ $ck ];
    }

    return $out;
}

/* -----------------------------------------------------------
 * Menu
 * ----------------------------------------------------------- */
add_action( 'admin_menu', function () {
    add_theme_page(
        __( 'Themes Plugin Theme Settings', 'prolex-child' ),
        __( 'Themes Plugin Settings', 'prolex-child' ),
        'manage_options',
        'prolex-child-settings',
        'prolex_child_render_settings_page'
    );
} );

/* -----------------------------------------------------------
 * Enqueue media + color picker on our screen
 * ----------------------------------------------------------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( 'appearance_page_prolex-child-settings' !== $hook ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'wp-color-picker' );
    wp_enqueue_style(
        'prolex-child-settings',
        get_stylesheet_directory_uri() . '/assets/admin-settings.css',
        array(),
        PROLEX_CHILD_VERSION
    );
    wp_enqueue_script(
        'prolex-child-settings',
        get_stylesheet_directory_uri() . '/assets/admin-settings.js',
        array( 'jquery', 'wp-color-picker' ),
        PROLEX_CHILD_VERSION,
        true
    );
} );

/* -----------------------------------------------------------
 * Render
 * ----------------------------------------------------------- */
function prolex_child_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $o = wp_parse_args( get_option( 'prolex_child_settings', array() ), prolex_child_defaults() );
    $tabs = array(
        'brand'  => __( 'Brand & Logo', 'prolex-child' ),
        'colors' => __( 'Colors', 'prolex-child' ),
        'header' => __( 'Header', 'prolex-child' ),
        'footer' => __( 'Footer', 'prolex-child' ),
        'whyus'  => __( 'Why Us / Comparison', 'prolex-child' ),
        'cards'  => __( 'Card Colors', 'prolex-child' ),
        'legal'  => __( 'Legal Pages', 'prolex-child' ),
        'account'=> __( 'Account / Renew', 'prolex-child' ),
    );
    $active = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'brand';
    ?>
    <div class="wrap prolex-child-wrap">
        <h1 class="prolex-child-title">
            <span class="dashicons dashicons-admin-customizer"></span>
            <?php esc_html_e( 'Themes Plugin Theme Settings', 'prolex-child' ); ?>
            <span class="prolex-child-version">v<?php echo esc_html( PROLEX_CHILD_VERSION ); ?></span>
        </h1>
        <p class="description"><?php esc_html_e( 'লোগো, রং, হেডার ও ফুটার এখান থেকে পরিবর্তন করুন। সব পরিবর্তন child theme এ সেভ হবে — parent theme আপডেট করলেও হারাবে না।', 'prolex-child' ); ?></p>

        <h2 class="nav-tab-wrapper prolex-child-tabs">
            <?php foreach ( $tabs as $slug => $label ) : ?>
                <a href="?page=prolex-child-settings&tab=<?php echo esc_attr( $slug ); ?>"
                   class="nav-tab <?php echo $active === $slug ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html( $label ); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <form method="post" action="options.php" class="prolex-child-form">
            <?php settings_fields( 'prolex_child_settings_group' ); ?>

            <?php if ( 'brand' === $active ) : ?>
                <?php
                $logo_url    = $o['logo_id']    ? wp_get_attachment_image_url( $o['logo_id'],    'medium' )    : '';
                $favicon_url = $o['favicon_id'] ? wp_get_attachment_image_url( $o['favicon_id'], 'thumbnail' ) : '';
                $site_name   = get_bloginfo( 'name' );
                $tagline_max = 120;
                ?>
                <div class="prolex-brand-edit">
                    <div class="prolex-brand-edit__intro">
                        <h2><?php esc_html_e( 'Brand & Header Identity', 'prolex-child' ); ?></h2>
                        <p class="description"><?php esc_html_e( 'এখানে আপনার সাইটের হেডার লোগো, ফেভিকন এবং ব্র্যান্ড ট্যাগলাইন সেট/পরিবর্তন করুন। ডানপাশের লাইভ প্রিভিউতে সাথে সাথেই দেখা যাবে সাইটের হেডারে এটি কেমন দেখাবে।', 'prolex-child' ); ?></p>
                    </div>

                    <div class="prolex-brand-edit__grid">
                        <div class="prolex-brand-edit__fields">

                            <div class="prolex-brand-card">
                                <div class="prolex-brand-card__head">
                                    <span class="dashicons dashicons-format-image"></span>
                                    <h3><?php esc_html_e( 'Header Logo', 'prolex-child' ); ?></h3>
                                </div>
                                <div class="prolex-media-field" data-target="logo">
                                    <div class="prolex-media-preview prolex-brand-card__thumb" id="prolex-brand-logo-thumb">
                                        <?php if ( $logo_url ) : ?>
                                            <img src="<?php echo esc_url( $logo_url ); ?>" alt="">
                                        <?php else : ?>
                                            <span class="prolex-brand-card__placeholder"><?php esc_html_e( 'No logo selected', 'prolex-child' ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" name="prolex_child_settings[logo_id]" value="<?php echo esc_attr( $o['logo_id'] ); ?>">
                                    <div class="prolex-brand-card__actions">
                                        <button type="button" class="button button-primary prolex-media-upload"><span class="dashicons dashicons-upload" style="vertical-align:text-bottom"></span> <?php esc_html_e( 'Upload / Choose', 'prolex-child' ); ?></button>
                                        <button type="button" class="button-link prolex-media-remove" <?php echo $o['logo_id'] ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove logo', 'prolex-child' ); ?></button>
                                    </div>
                                    <p class="description"><?php esc_html_e( 'Recommended: 280×80 PNG with transparent background. Max ~150KB for fast loading.', 'prolex-child' ); ?></p>
                                </div>
                            </div>

                            <div class="prolex-brand-card">
                                <div class="prolex-brand-card__head">
                                    <span class="dashicons dashicons-megaphone"></span>
                                    <h3><?php esc_html_e( 'Brand Tagline', 'prolex-child' ); ?></h3>
                                </div>
                                <label for="site_tagline" class="screen-reader-text"><?php esc_html_e( 'Tagline', 'prolex-child' ); ?></label>
                                <input type="text"
                                       id="site_tagline"
                                       name="prolex_child_settings[site_tagline]"
                                       value="<?php echo esc_attr( $o['site_tagline'] ); ?>"
                                       class="large-text"
                                       maxlength="<?php echo (int) $tagline_max; ?>"
                                       placeholder="<?php esc_attr_e( 'উদাহরণ: বাংলাদেশের নাম্বার ১ প্রিমিয়াম WordPress মার্কেটপ্লেস', 'prolex-child' ); ?>"
                                       data-prolex-live="tagline">
                                <div class="prolex-brand-card__meta">
                                    <span class="description"><?php esc_html_e( 'হেডারের লোগোর পাশে ছোট করে দেখানো এক-লাইন স্লোগান।', 'prolex-child' ); ?></span>
                                    <span class="prolex-char-count"><span id="prolex-tagline-count">0</span> / <?php echo (int) $tagline_max; ?></span>
                                </div>
                            </div>

                            <div class="prolex-brand-card">
                                <div class="prolex-brand-card__head">
                                    <span class="dashicons dashicons-admin-site-alt3"></span>
                                    <h3><?php esc_html_e( 'Favicon', 'prolex-child' ); ?></h3>
                                </div>
                                <div class="prolex-media-field" data-target="favicon">
                                    <div class="prolex-media-preview prolex-brand-card__favicon">
                                        <?php if ( $favicon_url ) : ?>
                                            <img src="<?php echo esc_url( $favicon_url ); ?>" alt="">
                                        <?php else : ?>
                                            <span class="prolex-brand-card__placeholder"><?php esc_html_e( 'No favicon', 'prolex-child' ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" name="prolex_child_settings[favicon_id]" value="<?php echo esc_attr( $o['favicon_id'] ); ?>">
                                    <div class="prolex-brand-card__actions">
                                        <button type="button" class="button prolex-media-upload"><?php esc_html_e( 'Choose Favicon', 'prolex-child' ); ?></button>
                                        <button type="button" class="button-link prolex-media-remove" <?php echo $o['favicon_id'] ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove', 'prolex-child' ); ?></button>
                                    </div>
                                    <p class="description"><?php esc_html_e( '512×512 PNG / ICO — ব্রাউজার ট্যাবে দেখাবে।', 'prolex-child' ); ?></p>
                                </div>
                            </div>
                        </div>

                        <aside class="prolex-brand-edit__preview" aria-label="<?php esc_attr_e( 'Live header preview', 'prolex-child' ); ?>">
                            <div class="prolex-brand-preview-label"><?php esc_html_e( 'Live Preview — সাইট হেডার', 'prolex-child' ); ?></div>
                            <div class="prolex-brand-preview-mock">
                                <div class="prolex-brand-preview-mock__bar">
                                    <div class="prolex-brand-preview-mock__logo" id="prolex-brand-preview-logo">
                                        <?php if ( $logo_url ) : ?>
                                            <img src="<?php echo esc_url( $logo_url ); ?>" alt="">
                                        <?php else : ?>
                                            <span class="prolex-brand-preview-mock__name"><?php echo esc_html( $site_name ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="prolex-brand-preview-mock__tagline" id="prolex-brand-preview-tagline">
                                        <?php echo esc_html( $o['site_tagline'] ); ?>
                                    </div>
                                    <div class="prolex-brand-preview-mock__nav" aria-hidden="true">
                                        <span>Home</span><span>Themes</span><span>Plugins</span><span>Contact</span>
                                    </div>
                                </div>
                                <div class="prolex-brand-preview-mock__hint"><?php esc_html_e( 'এটি সাইটের আসল হেডারের একটি সিম্পল মক-আপ। সেভ করার পর সাইটে গিয়ে রিফ্রেশ করলে আসল চেহারা দেখাবে।', 'prolex-child' ); ?></div>
                            </div>

                            <div class="prolex-brand-preview-tips">
                                <h4><?php esc_html_e( '⚡ দ্রুত টিপস', 'prolex-child' ); ?></h4>
                                <ul>
                                    <li><?php esc_html_e( 'লোগো PNG ফরম্যাটে transparent background সহ আপলোড করুন।', 'prolex-child' ); ?></li>
                                    <li><?php esc_html_e( 'ট্যাগলাইন ছোট রাখুন (৬০ অক্ষরের কম হলে মোবাইলে ভালো দেখায়)।', 'prolex-child' ); ?></li>
                                    <li><?php esc_html_e( 'লোগো না দিলে সাইটের নাম টেক্সট হিসেবে দেখাবে।', 'prolex-child' ); ?></li>
                                </ul>
                            </div>
                        </aside>
                    </div>
                </div>

            <?php elseif ( 'colors' === $active ) : ?>
                <table class="form-table" role="presentation">
                    <?php
                    $colors = array(
                        'color_primary'   => __( 'Primary (CTA, gradient start)', 'prolex-child' ),
                        'color_secondary' => __( 'Secondary (gradient end)', 'prolex-child' ),
                        'color_accent'    => __( 'Accent (links)', 'prolex-child' ),
                        'color_bg'        => __( 'Background', 'prolex-child' ),
                        'color_text'      => __( 'Text', 'prolex-child' ),
                    );
                    foreach ( $colors as $key => $label ) : ?>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                        <td><input type="text" id="<?php echo esc_attr( $key ); ?>" class="prolex-color" name="prolex_child_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $o[ $key ] ); ?>"></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <div class="prolex-color-preview">
                    <div class="prolex-color-swatch" style="background:linear-gradient(135deg,<?php echo esc_attr( $o['color_primary'] ); ?>,<?php echo esc_attr( $o['color_secondary'] ); ?>)">Gradient Preview</div>
                </div>

            <?php elseif ( 'header' === $active ) : ?>
                <?php
                /**
                 * Render a single accessible checkbox row.
                 * - explicit id + <label for>
                 * - aria-describedby pointing at the description
                 * - title tooltip for hover/screen-readers
                 * - live ON/OFF status pill
                 */
                $checkbox_row = function ( $key, $th, $label, $desc, $tooltip ) use ( $o ) {
                    $id   = 'prolex-cb-' . $key;
                    $desc_id = $id . '-desc';
                    $on   = ! empty( $o[ $key ] );
                    ?>
                    <tr class="prolex-opt-row">
                        <th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $th ); ?></label></th>
                        <td>
                            <label class="prolex-opt-toggle" for="<?php echo esc_attr( $id ); ?>">
                                <input
                                    type="checkbox"
                                    id="<?php echo esc_attr( $id ); ?>"
                                    name="prolex_child_settings[<?php echo esc_attr( $key ); ?>]"
                                    value="1"
                                    <?php checked( $on, true ); ?>
                                    aria-describedby="<?php echo esc_attr( $desc_id ); ?>"
                                    title="<?php echo esc_attr( $tooltip ); ?>">
                                <span class="prolex-opt-toggle__text"><?php echo esc_html( $label ); ?></span>
                                <span class="prolex-opt-status" aria-hidden="true" data-on-text="<?php esc_attr_e( 'ON', 'prolex-child' ); ?>" data-off-text="<?php esc_attr_e( 'OFF', 'prolex-child' ); ?>"><?php echo $on ? 'ON' : 'OFF'; ?></span>
                            </label>
                            <p class="description prolex-opt-desc" id="<?php echo esc_attr( $desc_id ); ?>"><?php echo esc_html( $desc ); ?></p>
                        </td>
                    </tr>
                    <?php
                };
                ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="prolex-header-layout"><?php esc_html_e( 'Header Layout', 'prolex-child' ); ?></label></th>
                        <td>
                            <select id="prolex-header-layout" name="prolex_child_settings[header_layout]" aria-describedby="prolex-header-layout-desc" title="<?php esc_attr_e( 'হেডারের সামগ্রিক লেআউট ভ্যারিয়েন্ট বাছাই করুন।', 'prolex-child' ); ?>">
                                <option value="default" <?php selected( $o['header_layout'], 'default' ); ?>>Default (Logo + Search + Nav + CTA)</option>
                                <option value="centered" <?php selected( $o['header_layout'], 'centered' ); ?>>Centered Logo</option>
                                <option value="minimal" <?php selected( $o['header_layout'], 'minimal' ); ?>>Minimal (Logo + Nav)</option>
                            </select>
                            <p class="description" id="prolex-header-layout-desc"><?php esc_html_e( 'কোন প্রিসেট লেআউটে হেডার রেন্ডার হবে তা নির্ধারণ করে।', 'prolex-child' ); ?></p>
                        </td>
                    </tr>
                    <?php
                    $checkbox_row(
                        'header_sticky',
                        __( 'Sticky Header', 'prolex-child' ),
                        __( 'Stick header to top on scroll', 'prolex-child' ),
                        __( 'বন্ধ করলে হেডার scroll-এর সাথে উপরে চলে যাবে (position: static)।', 'prolex-child' ),
                        __( 'Sticky Header — স্ক্রল করলেও হেডার উপরে আটকে থাকবে।', 'prolex-child' )
                    );
                    $checkbox_row(
                        'header_show_search',
                        __( 'Show Search', 'prolex-child' ),
                        __( 'Display search box in header', 'prolex-child' ),
                        __( 'হেডারের মাঝে সার্চ ইনপুটটি দেখাবে কিনা।', 'prolex-child' ),
                        __( 'Header Search Box — পন্য/পোস্ট খোঁজার ইনপুট।', 'prolex-child' )
                    );
                    $checkbox_row(
                        'header_top_bar',
                        __( 'Top Utility Bar', 'prolex-child' ),
                        __( 'Show email / WhatsApp / notice strip', 'prolex-child' ),
                        __( 'হেডারের উপরে dark utility strip (ফোন/ইমেইল/badge) দেখাবে কিনা।', 'prolex-child' ),
                        __( 'Top Utility Bar — যোগাযোগ ও notice strip।', 'prolex-child' )
                    );
                    ?>
                    <tr>
                        <th colspan="2" style="padding-top:24px;border-top:1px solid #e2e8f0">
                            <h3 style="margin:0 0 4px;font-size:14px"><?php esc_html_e( '✨ Scroll Behaviour & Visual Effects (v3.4.62)', 'prolex-child' ); ?></h3>
                            <p class="description" style="font-weight:400"><?php esc_html_e( 'হেডার স্ক্রল করলে কীভাবে আচরণ করবে — সবগুলো নিরাপদে টগল করুন।', 'prolex-child' ); ?></p>
                        </th>
                    </tr>
                    <?php
                    $checkbox_row(
                        'header_condense',
                        __( 'Condense on Scroll', 'prolex-child' ),
                        __( 'Shrink header when user scrolls past 30px', 'prolex-child' ),
                        __( 'স্ক্রল করলে logo/search/padding ছোট হয়ে হেডার compact হয়ে যাবে।', 'prolex-child' ),
                        __( 'Condense on Scroll — হেডার ছোট হয়ে compact হবে।', 'prolex-child' )
                    );
                    $checkbox_row(
                        'header_blur',
                        __( 'Backdrop Blur', 'prolex-child' ),
                        __( 'Frosted-glass blur on scrolled state', 'prolex-child' ),
                        __( 'স্ক্রলড অবস্থায় হেডারের পিছনে frosted-glass blur দেখাবে (Safari/Chrome)।', 'prolex-child' ),
                        __( 'Backdrop Blur — frosted-glass effect।', 'prolex-child' )
                    );
                    $checkbox_row(
                        'header_nav_underline',
                        __( 'Nav Underline Animation', 'prolex-child' ),
                        __( 'Animated orange→rose underline on nav links', 'prolex-child' ),
                        __( 'মেনু লিংকে hover/active অবস্থায় gradient underline animate হবে।', 'prolex-child' ),
                        __( 'Nav Underline Animation — মেনু hover animation।', 'prolex-child' )
                    );
                    ?>
                    <tr>
                        <th><label for="header_notice"><?php esc_html_e( 'Notice Text', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="header_notice" name="prolex_child_settings[header_notice]" value="<?php echo esc_attr( $o['header_notice'] ); ?>" class="large-text"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'Phone', 'prolex-child' ); ?></label></th>
                        <td><input type="text" name="prolex_child_settings[header_phone]" value="<?php echo esc_attr( $o['header_phone'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'Email', 'prolex-child' ); ?></label></th>
                        <td><input type="email" name="prolex_child_settings[header_email]" value="<?php echo esc_attr( $o['header_email'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'WhatsApp Number', 'prolex-child' ); ?></label></th>
                        <td><input type="text" name="prolex_child_settings[header_whatsapp]" value="<?php echo esc_attr( $o['header_whatsapp'] ); ?>" class="regular-text" placeholder="8801919052411"><p class="description"><?php esc_html_e( 'Digits only, with country code. No + or spaces.', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'CTA Button', 'prolex-child' ); ?></label></th>
                        <td>
                            <input type="text" name="prolex_child_settings[header_cta_text]" value="<?php echo esc_attr( $o['header_cta_text'] ); ?>" placeholder="Button text" class="regular-text">
                            <input type="url" name="prolex_child_settings[header_cta_url]" value="<?php echo esc_attr( $o['header_cta_url'] ); ?>" placeholder="https://..." class="regular-text">
                        </td>
                    </tr>
                </table>

                <h2 style="margin-top:24px"><?php esc_html_e( '💬 Chat Widget — Brand Logo & Live Human Handoff', 'prolex-child' ); ?></h2>
                <p class="description" style="margin-bottom:10px"><?php esc_html_e( 'Override the floating chat launcher icon with your brand logo, and add a one-tap button so visitors can talk to a real human on WhatsApp.', 'prolex-child' ); ?></p>
                <table class="form-table" role="presentation">
                    <?php
                    $chat_logo_id  = (int) ( $o['chat_brand_logo_id'] ?? 0 );
                    $chat_logo_url = $chat_logo_id ? wp_get_attachment_image_url( $chat_logo_id, 'thumbnail' ) : '';
                    ?>
                    <tr>
                        <th><?php esc_html_e( 'Chat Launcher Logo', 'prolex-child' ); ?></th>
                        <td>
                            <div class="prolex-media-picker" data-target="chat_brand_logo_id">
                                <input type="hidden" name="prolex_child_settings[chat_brand_logo_id]" id="chat_brand_logo_id" value="<?php echo esc_attr( $chat_logo_id ); ?>">
                                <div class="prolex-media-preview" style="width:64px;height:64px;border:1px solid #dcdcde;border-radius:50%;overflow:hidden;background:#fff;display:inline-flex;align-items:center;justify-content:center;vertical-align:middle;margin-right:10px">
                                    <?php if ( $chat_logo_url ) : ?>
                                        <img src="<?php echo esc_url( $chat_logo_url ); ?>" alt="" style="max-width:100%;max-height:100%">
                                    <?php else : ?>
                                        <span style="color:#8c8f94;font-size:11px"><?php esc_html_e( 'No image', 'prolex-child' ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="button prolex-media-upload"><?php esc_html_e( 'Choose Image', 'prolex-child' ); ?></button>
                                <button type="button" class="button prolex-media-remove" <?php echo $chat_logo_id ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove', 'prolex-child' ); ?></button>
                            </div>
                            <p class="description"><?php esc_html_e( 'Recommended: square PNG, transparent background, 160×160 px. If empty, the default brand mark is used.', 'prolex-child' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Live Human Handoff', 'prolex-child' ); ?></th>
                        <td><label><input type="checkbox" name="prolex_child_settings[chat_human_handoff]" value="1" <?php checked( ! empty( $o['chat_human_handoff'] ), 1 ); ?>> <?php esc_html_e( 'Show a "Talk to a human" button inside the chat panel that opens WhatsApp', 'prolex-child' ); ?></label></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'Handoff Button Text', 'prolex-child' ); ?></label></th>
                        <td><input type="text" name="prolex_child_settings[chat_handoff_label]" value="<?php echo esc_attr( $o['chat_handoff_label'] ?? '' ); ?>" class="regular-text" placeholder="👤 মানুষের সাথে কথা বলুন (WhatsApp)"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'Handoff WhatsApp Number', 'prolex-child' ); ?></label></th>
                        <td><input type="text" name="prolex_child_settings[chat_handoff_number]" value="<?php echo esc_attr( $o['chat_handoff_number'] ?? '' ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $o['header_whatsapp'] ); ?>"><p class="description"><?php esc_html_e( 'Digits only with country code. Empty = use the header WhatsApp number.', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e( 'Pre-filled Message', 'prolex-child' ); ?></label></th>
                        <td><input type="text" name="prolex_child_settings[chat_handoff_prefill]" value="<?php echo esc_attr( $o['chat_handoff_prefill'] ?? '' ); ?>" class="regular-text"></td>
                    </tr>
                </table>

            <?php elseif ( 'footer' === $active ) : ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="footer_about"><?php esc_html_e( 'About Text', 'prolex-child' ); ?></label></th>
                        <td><textarea id="footer_about" name="prolex_child_settings[footer_about]" rows="3" class="large-text"><?php echo esc_textarea( $o['footer_about'] ); ?></textarea></td>
                    </tr>
                    <tr>
                        <th><label for="footer_copyright"><?php esc_html_e( 'Copyright', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="footer_copyright" name="prolex_child_settings[footer_copyright]" value="<?php echo esc_attr( $o['footer_copyright'] ); ?>" class="large-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Newsletter', 'prolex-child' ); ?></th>
                        <td><label><input type="checkbox" name="prolex_child_settings[footer_show_newsletter]" value="1" <?php checked( $o['footer_show_newsletter'], 1 ); ?>> <?php esc_html_e( 'Show newsletter signup', 'prolex-child' ); ?></label></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Payment Badges', 'prolex-child' ); ?></th>
                        <td><label><input type="checkbox" name="prolex_child_settings[footer_show_payments]" value="1" <?php checked( $o['footer_show_payments'], 1 ); ?>> <?php esc_html_e( 'Show bKash / Nagad / Visa etc.', 'prolex-child' ); ?></label></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Social Links', 'prolex-child' ); ?></th>
                        <td>
                            <p><label>Facebook: <input type="url" name="prolex_child_settings[footer_facebook]" value="<?php echo esc_attr( $o['footer_facebook'] ); ?>" class="regular-text"></label></p>
                            <p><label>Instagram: <input type="url" name="prolex_child_settings[footer_instagram]" value="<?php echo esc_attr( $o['footer_instagram'] ); ?>" class="regular-text"></label></p>
                            <p><label>YouTube: <input type="url" name="prolex_child_settings[footer_youtube]" value="<?php echo esc_attr( $o['footer_youtube'] ); ?>" class="regular-text"></label></p>
                        </td>
                    </tr>
                </table>

            <?php elseif ( 'whyus' === $active ) : ?>
                <?php
                $us_head_default   = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
                $us_head_value     = $o['whyus_us_heading'] !== '' ? $o['whyus_us_heading'] : $us_head_default;
                ?>
                <h2 style="margin-top:0">🆚 <?php esc_html_e( '"আমরা vs অন্যান্য মার্কেটপ্লেস" সেকশন', 'prolex-child' ); ?></h2>
                <p class="description" style="max-width:820px"><?php esc_html_e( 'হোমপেইজ ও প্রতিটি single product page-এ দেখানো comparison সেকশনের সব text, রিবন, রং ও bullet list এখান থেকে কনফিগার করুন। প্রতিটি বুলেট নতুন লাইনে দিন। চাইলে item-এর পাশে ছোট নোট জুড়তে পারেন এভাবে:', 'prolex-child' ); ?> <code>ফ্রি আপডেট || (eligible products)</code></p>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'কোথায় দেখাবে', 'prolex-child' ); ?></th>
                        <td>
                            <label style="display:inline-flex;align-items:center;gap:8px;margin-right:24px">
                                <input type="checkbox" name="prolex_child_settings[whyus_enable_home]" value="1" <?php checked( ! empty( $o['whyus_enable_home'] ), true ); ?>>
                                <?php esc_html_e( 'হোমপেইজে দেখাও', 'prolex-child' ); ?>
                            </label>
                            <label style="display:inline-flex;align-items:center;gap:8px">
                                <input type="checkbox" name="prolex_child_settings[whyus_enable_single]" value="1" <?php checked( ! empty( $o['whyus_enable_single'] ), true ); ?>>
                                <?php esc_html_e( 'Single product page-এ দেখাও (FAQ-এর উপরে)', 'prolex-child' ); ?>
                            </label>
                            <p class="description"><?php esc_html_e( 'দুটোই ON রাখলে হোম + প্রতিটি প্রোডাক্ট পেজে দেখাবে। OFF করলে সেই পেজে সেকশনটি hide হয়ে যাবে।', 'prolex-child' ); ?></p>
                        </td>
                    </tr>

                    <tr><th colspan="2" style="padding-top:22px;border-top:1px solid #e2e8f0"><h3 style="margin:0"><?php esc_html_e( '📝 হেডিং টেক্সট', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="whyus_eyebrow"><?php esc_html_e( 'Eyebrow (ছোট লেবেল)', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_eyebrow" name="prolex_child_settings[whyus_eyebrow]" value="<?php echo esc_attr( $o['whyus_eyebrow'] ); ?>" class="regular-text" maxlength="40">
                        <p class="description"><?php esc_html_e( 'যেমন: তুলনা করুন', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_title"><?php esc_html_e( 'মূল শিরোনাম', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_title" name="prolex_child_settings[whyus_title]" value="<?php echo esc_attr( $o['whyus_title'] ); ?>" class="large-text" maxlength="120"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_sub"><?php esc_html_e( 'সাব-হেডিং', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_sub" name="prolex_child_settings[whyus_sub]" value="<?php echo esc_attr( $o['whyus_sub'] ); ?>" class="large-text" maxlength="200"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_ribbon_text"><?php esc_html_e( 'রিবন টেক্সট', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_ribbon_text" name="prolex_child_settings[whyus_ribbon_text]" value="<?php echo esc_attr( $o['whyus_ribbon_text'] ); ?>" class="regular-text" maxlength="24">
                        <p class="description"><?php esc_html_e( 'সবুজ কলামের কোণায় দেখানো badge — যেমন RECOMMENDED / BEST CHOICE / সেরা পছন্দ। খালি রাখলে badge hide হবে।', 'prolex-child' ); ?></p></td>
                    </tr>

                    <tr><th colspan="2" style="padding-top:22px;border-top:1px solid #e2e8f0"><h3 style="margin:0">✅ <?php esc_html_e( '"আমরা" কলাম (সবুজ)', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="whyus_us_heading"><?php esc_html_e( 'কলামের শিরোনাম', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_us_heading" name="prolex_child_settings[whyus_us_heading]" value="<?php echo esc_attr( $o['whyus_us_heading'] ); ?>" class="regular-text" maxlength="60" placeholder="<?php echo esc_attr( $us_head_default ); ?>">
                        <p class="description"><?php printf( esc_html__( 'খালি রাখলে ব্র্যান্ড নাম "%s" দেখাবে।', 'prolex-child' ), esc_html( $us_head_default ) ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_us_color"><?php esc_html_e( 'কলামের প্রধান রঙ', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_us_color" class="prolex-color" name="prolex_child_settings[whyus_us_color]" value="<?php echo esc_attr( $o['whyus_us_color'] ); ?>">
                        <p class="description"><?php esc_html_e( 'শিরোনাম, ✓ আইকন পিল, ও বুলেট টেক্সট এই রঙে দেখাবে। default: dark green #15803d', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_us_items"><?php esc_html_e( 'বুলেট লিস্ট', 'prolex-child' ); ?></label></th>
                        <td><textarea id="whyus_us_items" name="prolex_child_settings[whyus_us_items]" rows="9" class="large-text code" placeholder="প্রতি লাইনে একটি bullet&#10;text || optional small note"><?php echo esc_textarea( $o['whyus_us_items'] ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'প্রতি লাইনে একটি bullet। ছোট নোট যোগ করতে চাইলে:', 'prolex-child' ); ?> <code>text || small note</code></p></td>
                    </tr>

                    <tr><th colspan="2" style="padding-top:22px;border-top:1px solid #e2e8f0"><h3 style="margin:0">❌ <?php esc_html_e( '"অন্যান্য" কলাম (লাল)', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="whyus_them_heading"><?php esc_html_e( 'কলামের শিরোনাম', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_them_heading" name="prolex_child_settings[whyus_them_heading]" value="<?php echo esc_attr( $o['whyus_them_heading'] ); ?>" class="regular-text" maxlength="60"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_them_color"><?php esc_html_e( 'কলামের প্রধান রঙ', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="whyus_them_color" class="prolex-color" name="prolex_child_settings[whyus_them_color]" value="<?php echo esc_attr( $o['whyus_them_color'] ); ?>">
                        <p class="description"><?php esc_html_e( 'শিরোনাম, ✗ আইকন পিল, ও বুলেট টেক্সট এই রঙে দেখাবে। default: dark red #b91c1c', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whyus_them_items"><?php esc_html_e( 'বুলেট লিস্ট', 'prolex-child' ); ?></label></th>
                        <td><textarea id="whyus_them_items" name="prolex_child_settings[whyus_them_items]" rows="9" class="large-text code"><?php echo esc_textarea( $o['whyus_them_items'] ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'প্রতি লাইনে একটি bullet। (✗ আইকন automatic যোগ হবে।)', 'prolex-child' ); ?></p></td>
                    </tr>
                </table>

            <?php elseif ( 'cards' === $active ) : ?>
                <h2 style="margin-top:0">🎨 <?php esc_html_e( 'Single Product Page — Card Colors', 'prolex-child' ); ?></h2>
                <p class="description" style="max-width:860px"><?php esc_html_e( 'প্রতিটি single product page-এর সব কার্ডের (সমস্যা, ফিচার, প্রাইস বক্স, প্যাকেজ লিস্ট, প্রাইসিং tier, eyebrow label) background, text ও border রং এখান থেকে কনফিগার করুন। সব পরিবর্তন child theme-এ save হবে — parent update করলেও হারাবে না।', 'prolex-child' ); ?></p>

                <div class="prolex-presets" style="margin:14px 0 22px;padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;display:flex;flex-wrap:wrap;align-items:center;gap:10px;max-width:860px">
                    <strong style="margin-right:6px"><?php esc_html_e( '⚡ One-click প্রিসেট:', 'prolex-child' ); ?></strong>
                    <button type="button" class="button button-secondary prolex-preset-btn" data-preset="light">☀️ <?php esc_html_e( 'Light (default)', 'prolex-child' ); ?></button>
                    <button type="button" class="button button-secondary prolex-preset-btn" data-preset="dark">🌙 <?php esc_html_e( 'Dark', 'prolex-child' ); ?></button>
                    <button type="button" class="button button-secondary prolex-preset-btn" data-preset="brand">🔥 <?php esc_html_e( 'Brand (Orange)', 'prolex-child' ); ?></button>
                    <span style="display:inline-block;width:1px;height:24px;background:#cbd5e1;margin:0 4px"></span>
                    <button type="button" class="button prolex-reset-btn" style="color:#b91c1c;border-color:#fecaca;background:#fff1f2">↺ <?php esc_html_e( 'Reset to default', 'prolex-child' ); ?></button>
                    <span style="flex:1"></span>
                    <span class="description" style="font-size:12px;color:#64748b"><?php esc_html_e( 'এক ক্লিকে সব ১২টি field বদলাবে। তারপর "Save Changes" চাপুন।', 'prolex-child' ); ?></span>
                </div>

                <div id="prolex-contrast-panel" style="margin:0 0 22px;padding:14px 16px;background:#fff;border:1px solid #e2e8f0;border-left:4px solid #3b82f6;border-radius:10px;max-width:860px">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
                        <strong style="font-size:14px">🔍 <?php esc_html_e( 'Live Contrast Checker (WCAG AA)', 'prolex-child' ); ?></strong>
                        <span id="prolex-contrast-summary" style="font-size:12px;padding:2px 10px;border-radius:999px;background:#f1f5f9;color:#64748b">…</span>
                        <button type="button" id="prolex-fixall-btn" class="button button-small" style="display:none;margin-left:auto;background:#16a34a;border-color:#15803d;color:#fff">✨ <?php esc_html_e( 'Auto-fix all failing combos', 'prolex-child' ); ?></button>
                    </div>
                    <div id="prolex-cvd-toggle" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 10px;font-size:12px">
                        <span style="color:#475569;margin-right:4px">👁️ <?php esc_html_e( 'Color-blindness preview:', 'prolex-child' ); ?></span>
                        <button type="button" class="button button-small prolex-cvd-btn is-active" data-cvd="normal"><?php esc_html_e( 'Normal', 'prolex-child' ); ?></button>
                        <button type="button" class="button button-small prolex-cvd-btn" data-cvd="deuteranopia"><?php esc_html_e( 'Deuteranopia (লাল-সবুজ, ~6%)', 'prolex-child' ); ?></button>
                        <button type="button" class="button button-small prolex-cvd-btn" data-cvd="protanopia"><?php esc_html_e( 'Protanopia (লাল-সবুজ, ~2%)', 'prolex-child' ); ?></button>
                        <button type="button" class="button button-small prolex-cvd-btn" data-cvd="tritanopia"><?php esc_html_e( 'Tritanopia (নীল-হলুদ, বিরল)', 'prolex-child' ); ?></button>
                        <button type="button" class="button button-small prolex-cvd-btn" data-cvd="achromatopsia"><?php esc_html_e( 'Grayscale', 'prolex-child' ); ?></button>
                    </div>
                    <ul id="prolex-contrast-list" style="margin:0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:6px;font-size:12px"></ul>
                    <p class="description" style="margin:8px 0 0;font-size:11px;color:#64748b"><?php esc_html_e( 'AA নিয়ম: সাধারণ টেক্সট ≥ 4.5:1, বড়/বোল্ড টেক্সট ≥ 3:1। কোনো combo fail করলে Save করার আগে রঙ ঠিক করুন।', 'prolex-child' ); ?></p>
                    <p class="description" style="margin:4px 0 0;font-size:11px;color:#64748b"><?php esc_html_e( 'CVD বাটনে ক্লিক করলে preview swatch + Aa sample সিমুলেট হবে এবং সেই simulated রঙে contrast ratio recompute হবে — fail হলে সেই combo CVD ইউজারদের কাছে readable নয়।', 'prolex-child' ); ?></p>
                </div>

                <script>
                (function ($) {
                    if ( ! window.jQuery || ! $.fn.wpColorPicker ) { return; }
                    var PRESETS = {
                        light: {
                            ps_card_bg:            '#ffffff',
                            ps_card_text:          '#0f172a',
                            ps_card_border:        '#e2e8f0',
                            ps_card_muted:         '#64748b',
                            ps_problem_accent:     '#ef4444',
                            ps_feature_accent:     '#10b981',
                            ps_eyebrow_bg:         '#fff7ed',
                            ps_eyebrow_text:       '#c2410c',
                            ps_price_box_bg:       '#fff7ed',
                            ps_price_box_border:   '#fdba74',
                            ps_price_main_color:   '#ea580c',
                            ps_tier_popular_color: '#ea580c'
                        },
                        dark: {
                            ps_card_bg:            '#1e293b',
                            ps_card_text:          '#f1f5f9',
                            ps_card_border:        '#334155',
                            ps_card_muted:         '#94a3b8',
                            ps_problem_accent:     '#f87171',
                            ps_feature_accent:     '#34d399',
                            ps_eyebrow_bg:         '#1e293b',
                            ps_eyebrow_text:       '#fb923c',
                            ps_price_box_bg:       '#0f172a',
                            ps_price_box_border:   '#f97316',
                            ps_price_main_color:   '#fb923c',
                            ps_tier_popular_color: '#fb923c'
                        },
                        brand: {
                            ps_card_bg:            '#ffffff',
                            ps_card_text:          '#1c1917',
                            ps_card_border:        '#fed7aa',
                            ps_card_muted:         '#78716c',
                            ps_problem_accent:     '#dc2626',
                            ps_feature_accent:     '#ea580c',
                            ps_eyebrow_bg:         '#fff7ed',
                            ps_eyebrow_text:       '#9a3412',
                            ps_price_box_bg:       '#fff7ed',
                            ps_price_box_border:   '#fb923c',
                            ps_price_main_color:   '#ea580c',
                            ps_tier_popular_color: '#ea580c'
                        }
                    };
                    $(document).on('click', '.prolex-preset-btn', function (e) {
                        e.preventDefault();
                        var key = $(this).data('preset');
                        var preset = PRESETS[ key ];
                        if ( ! preset ) { return; }
                        $.each(preset, function (id, hex) {
                            var $input = $('#' + id);
                            if ( ! $input.length ) { return; }
                            // wpColorPicker exposes .wpColorPicker('color', hex) to update both
                            // the input + the visible swatch + iris UI in one shot.
                            try { $input.wpColorPicker('color', hex); }
                            catch (err) { $input.val(hex).trigger('change'); }
                        });
                        // Visual nudge so the user knows it applied.
                        var $btn = $(this);
                        var label = $btn.html();
                        $btn.html('✓ ' + key.charAt(0).toUpperCase() + key.slice(1) + ' applied').prop('disabled', true);
                        setTimeout(function () { $btn.html(label).prop('disabled', false); }, 1400);
                    });
                    $(document).on('click', '.prolex-reset-btn', function (e) {
                        e.preventDefault();
                        if ( ! window.confirm('সব Card Color field default (Light preset) মানে reset হবে। চালিয়ে যাবেন?') ) { return; }
                        var preset = PRESETS.light;
                        $.each(preset, function (id, hex) {
                            var $input = $('#' + id);
                            if ( ! $input.length ) { return; }
                            try { $input.wpColorPicker('color', hex); }
                            catch (err) { $input.val(hex).trigger('change'); }
                        });
                        var $btn = $(this);
                        var label = $btn.html();
                        $btn.html('✓ Reset done — এখন Save Changes চাপুন').prop('disabled', true);
                        setTimeout(function () { $btn.html(label).prop('disabled', false); }, 1800);
                    });

                    // ---------- Live Contrast Checker ----------
                    var CHECKS = [
                        { bg: 'ps_card_bg',      bgLabel: 'কার্ড Background',     fg: 'ps_card_text',          fgLabel: 'কার্ড টেক্সট',        min: 4.5, label: 'কার্ড টেক্সট on কার্ড BG' },
                        { bg: 'ps_card_bg',      bgLabel: 'কার্ড Background',     fg: 'ps_card_muted',         fgLabel: 'Muted / সাব টেক্সট',  min: 4.5, label: 'Muted টেক্সট on কার্ড BG' },
                        { bg: 'ps_card_bg',      bgLabel: 'কার্ড Background',     fg: 'ps_problem_accent',     fgLabel: 'Problem accent',      min: 3.0, label: 'Problem accent on কার্ড BG (large)' },
                        { bg: 'ps_card_bg',      bgLabel: 'কার্ড Background',     fg: 'ps_feature_accent',     fgLabel: 'Feature accent',      min: 3.0, label: 'Feature accent on কার্ড BG (large)' },
                        { bg: 'ps_eyebrow_bg',   bgLabel: 'Eyebrow Background',  fg: 'ps_eyebrow_text',       fgLabel: 'Eyebrow টেক্সট',      min: 4.5, label: 'Eyebrow টেক্সট on Eyebrow BG' },
                        { bg: 'ps_price_box_bg', bgLabel: 'Price Box Background',fg: 'ps_card_text',          fgLabel: 'কার্ড টেক্সট',        min: 4.5, label: 'কার্ড টেক্সট on Price Box BG' },
                        { bg: 'ps_price_box_bg', bgLabel: 'Price Box Background',fg: 'ps_price_main_color',   fgLabel: 'Price main রঙ',       min: 3.0, label: 'Price main on Price Box BG (large)' },
                        { bg: 'ps_card_bg',      bgLabel: 'কার্ড Background',     fg: 'ps_tier_popular_color', fgLabel: 'Popular tier রঙ',     min: 3.0, label: 'Popular tier on কার্ড BG (large)' }
                    ];
                    function findCheck (bgId, fgId) {
                        for (var i = 0; i < CHECKS.length; i++) {
                            if ( CHECKS[i].bg === bgId && CHECKS[i].fg === fgId ) { return CHECKS[i]; }
                        }
                        return null;
                    }
                    // CVD simulation matrices (Brettel/Machado approximation, sRGB-space simple).
                    var CVD_MATRIX = {
                        normal:        [[1,0,0],[0,1,0],[0,0,1]],
                        protanopia:    [[0.567,0.433,0],[0.558,0.442,0],[0,0.242,0.758]],
                        deuteranopia:  [[0.625,0.375,0],[0.7,0.3,0],[0,0.3,0.7]],
                        tritanopia:    [[0.95,0.05,0],[0,0.433,0.567],[0,0.475,0.525]],
                        achromatopsia: [[0.299,0.587,0.114],[0.299,0.587,0.114],[0.299,0.587,0.114]]
                    };
                    var CVD_MODE = 'normal';
                    var LAST_FAILS = [];
                    function hexToRgb (hex) {
                        if ( ! hex ) { return null; }
                        hex = String(hex).trim().replace('#','');
                        if ( hex.length === 3 ) { hex = hex.split('').map(function(c){return c+c;}).join(''); }
                        if ( ! /^[0-9a-fA-F]{6}$/.test(hex) ) { return null; }
                        return { r: parseInt(hex.substr(0,2),16), g: parseInt(hex.substr(2,2),16), b: parseInt(hex.substr(4,2),16) };
                    }
                    function clamp255 (v) { return Math.max(0, Math.min(255, Math.round(v))); }
                    function rgbToHex (rgb) {
                        return '#' + [rgb.r, rgb.g, rgb.b].map(function (v) {
                            var s = clamp255(v).toString(16);
                            return s.length === 1 ? '0' + s : s;
                        }).join('');
                    }
                    function simulateHex (hex, mode) {
                        var m = CVD_MATRIX[mode] || CVD_MATRIX.normal;
                        var c = hexToRgb(hex);
                        if ( ! c ) { return hex; }
                        return rgbToHex({
                            r: m[0][0]*c.r + m[0][1]*c.g + m[0][2]*c.b,
                            g: m[1][0]*c.r + m[1][1]*c.g + m[1][2]*c.b,
                            b: m[2][0]*c.r + m[2][1]*c.g + m[2][2]*c.b
                        });
                    }
                    function lum (rgb) {
                        var a = [rgb.r, rgb.g, rgb.b].map(function (v) {
                            v = v / 255;
                            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
                        });
                        return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2];
                    }
                    function ratio (hex1, hex2) {
                        var c1 = hexToRgb(hex1), c2 = hexToRgb(hex2);
                        if ( ! c1 || ! c2 ) { return null; }
                        var l1 = lum(c1), l2 = lum(c2);
                        var hi = Math.max(l1, l2), lo = Math.min(l1, l2);
                        return (hi + 0.05) / (lo + 0.05);
                    }
                    // ---------- HSL helpers (for Auto-fix) ----------
                    function rgbToHsl (rgb) {
                        var r = rgb.r/255, g = rgb.g/255, b = rgb.b/255;
                        var max = Math.max(r,g,b), min = Math.min(r,g,b);
                        var h, s, l = (max+min)/2;
                        if ( max === min ) { h = s = 0; }
                        else {
                            var d = max - min;
                            s = l > 0.5 ? d/(2-max-min) : d/(max+min);
                            switch (max) {
                                case r: h = (g-b)/d + (g<b?6:0); break;
                                case g: h = (b-r)/d + 2; break;
                                case b: h = (r-g)/d + 4; break;
                            }
                            h /= 6;
                        }
                        return { h: h, s: s, l: l };
                    }
                    function hue2rgb (p, q, t) {
                        if ( t < 0 ) { t += 1; }
                        if ( t > 1 ) { t -= 1; }
                        if ( t < 1/6 ) { return p + (q-p)*6*t; }
                        if ( t < 1/2 ) { return q; }
                        if ( t < 2/3 ) { return p + (q-p)*(2/3-t)*6; }
                        return p;
                    }
                    function hslToHex (h, s, l) {
                        var r, g, b;
                        if ( s === 0 ) { r = g = b = l; }
                        else {
                            var q = l < 0.5 ? l*(1+s) : l+s-l*s;
                            var p = 2*l - q;
                            r = hue2rgb(p, q, h+1/3);
                            g = hue2rgb(p, q, h);
                            b = hue2rgb(p, q, h-1/3);
                        }
                        return rgbToHex({ r: r*255, g: g*255, b: b*255 });
                    }
                    // Returns best adjustment {hex, deltaL, ratio} for a single channel
                    // by scanning lightness while keeping hue+saturation. Considers CVD sim.
                    function findChannelFix (targetHex, fixedSimHex, min, mode) {
                        var rgb = hexToRgb(targetHex);
                        if ( ! rgb ) { return null; }
                        var hsl = rgbToHsl(rgb);
                        var best = null;
                        for (var i = 0; i <= 50; i++) {
                            var L = i / 50;
                            var cand = hslToHex(hsl.h, hsl.s, L);
                            var simCand = (mode !== 'normal') ? simulateHex(cand, mode) : cand;
                            var r = ratio(fixedSimHex, simCand);
                            if ( r && r >= min ) {
                                var deltaL = Math.abs(L - hsl.l);
                                if ( ! best || deltaL < best.deltaL ) {
                                    best = { hex: cand, deltaL: deltaL, ratio: r, L: L };
                                }
                            }
                        }
                        return best;
                    }
                    // Tries fg-only, bg-only, and picks the smaller perceptual change.
                    function suggestFix (bgHex, fgHex, min, mode) {
                        var simBg = (mode !== 'normal') ? simulateHex(bgHex, mode) : bgHex;
                        var simFg = (mode !== 'normal') ? simulateHex(fgHex, mode) : fgHex;
                        var fixFg = findChannelFix(fgHex, simBg, min, mode);
                        var fixBg = findChannelFix(bgHex, simFg, min, mode);
                        var options = [];
                        if ( fixFg ) { options.push({ which: 'fg', newBg: bgHex, newFg: fixFg.hex, delta: fixFg.deltaL, ratio: fixFg.ratio }); }
                        if ( fixBg ) { options.push({ which: 'bg', newBg: fixBg.hex, newFg: fgHex, delta: fixBg.deltaL, ratio: fixBg.ratio }); }
                        if ( ! options.length ) { return null; }
                        options.sort(function (a, b) { return a.delta - b.delta; });
                        return options[0];
                    }
                    function recompute () {
                        var $list = $('#prolex-contrast-list').empty();
                        var fails = 0, total = CHECKS.length;
                        var sim = CVD_MODE !== 'normal';
                        LAST_FAILS = [];
                        CHECKS.forEach(function (c) {
                            var bg = $('#' + c.bg).val(), fg = $('#' + c.fg).val();
                            var simBg = sim ? simulateHex(bg, CVD_MODE) : bg;
                            var simFg = sim ? simulateHex(fg, CVD_MODE) : fg;
                            var r = ratio(simBg, simFg);
                            var rStr = r ? r.toFixed(2) + ':1' : '—';
                            var pass = r && r >= c.min;
                            if ( ! pass ) {
                                fails++;
                                LAST_FAILS.push({ label: c.label, bg: c.bg, fg: c.fg, ratio: rStr, min: c.min });
                            }
                            var color = pass ? '#15803d' : '#b91c1c';
                            var bgTint = pass ? '#f0fdf4' : '#fef2f2';
                            var icon = pass ? '✓' : '✗';
                            $list.append(
                                '<li class="prolex-check-row' + (pass ? '' : ' is-fail') + '" data-bg="' + c.bg + '" data-fg="' + c.fg + '" style="display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:6px;background:' + bgTint + ';border:1px solid ' + (pass?'#bbf7d0':'#fecaca') + ';cursor:' + (pass?'default':'pointer') + '" ' + (pass ? '' : 'title="ক্লিক করুন detail drawer খুলতে"') + '>' +
                                  '<span title="' + (sim ? CVD_MODE + ' simulated' : 'actual') + '" style="display:inline-flex;align-items:center;justify-content:center;width:46px;height:24px;border-radius:4px;border:1px solid #cbd5e1;overflow:hidden;flex-shrink:0;background:' + (simBg || '#fff') + ';color:' + (simFg || '#000') + ';font-weight:700;font-size:12px;font-family:Georgia,serif">Aa</span>' +
                                  '<span style="flex:1;color:#334155">' + c.label + '</span>' +
                                  '<strong style="color:' + color + ';white-space:nowrap">' + icon + ' ' + rStr + '</strong>' +
                                '</li>'
                            );
                        });
                        // Hide the fail banner whenever the user fixes things and there are no fails.
                        if ( fails === 0 ) { $('#prolex-fail-banner').remove(); }
                        var $sum = $('#prolex-contrast-summary');
                        var $panel = $('#prolex-contrast-panel');
                        var modeLabel = (CVD_MODE === 'normal') ? '' : ' [' + CVD_MODE + ']';
                        if ( fails === 0 ) {
                            $sum.text('✓ All ' + total + ' pairs pass AA' + modeLabel).css({background:'#dcfce7',color:'#15803d'});
                            $panel.css('border-left-color', '#16a34a');
                            $('#prolex-fixall-btn').hide();
                        } else {
                            $sum.text('⚠ ' + fails + ' / ' + total + ' fail' + modeLabel + ' — fix before saving').css({background:'#fee2e2',color:'#b91c1c'});
                            $panel.css('border-left-color', '#dc2626');
                            $('#prolex-fixall-btn').show();
                        }
                    }
                    function focusField (fieldId) {
                        var $row = $('#' + fieldId).closest('tr');
                        if ( ! $row.length ) { return; }
                        var top = $row.offset().top - 80;
                        $('html,body').animate({ scrollTop: top }, 300, function () {
                            $row.css({ outline: '3px solid #f97316', outlineOffset: '2px', transition: 'outline 1.2s' });
                            setTimeout(function () { $row.css({ outline: '', outlineOffset: '' }); }, 1800);
                            try { $('#' + fieldId).focus(); } catch (e) {}
                        });
                    }
                    // ---------- Detail Drawer ----------
                    function ensureDrawer () {
                        if ( $('#prolex-drawer').length ) { return; }
                        $('body').append(
                            '<div id="prolex-drawer-backdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:99998"></div>' +
                            '<aside id="prolex-drawer" role="dialog" aria-modal="true" aria-labelledby="prolex-drawer-title" style="display:none;position:fixed;top:0;right:0;width:min(440px,92vw);height:100vh;background:#fff;box-shadow:-12px 0 32px rgba(15,23,42,.25);z-index:99999;overflow-y:auto;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',sans-serif"></aside>'
                        );
                        $(document).on('click', '#prolex-drawer-backdrop, [data-prolex-drawer-close]', closeDrawer);
                        $(document).on('keydown', function (e) { if ( e.key === 'Escape' ) { closeDrawer(); } });
                    }
                    function closeDrawer () {
                        $('#prolex-drawer, #prolex-drawer-backdrop').fadeOut(120);
                    }
                    function openDrawer (bgId, fgId) {
                        ensureDrawer();
                        var c = findCheck(bgId, fgId);
                        if ( ! c ) { return; }
                        var bg = $('#' + c.bg).val() || '';
                        var fg = $('#' + c.fg).val() || '';
                        var sim = CVD_MODE !== 'normal';
                        var simBg = sim ? simulateHex(bg, CVD_MODE) : bg;
                        var simFg = sim ? simulateHex(fg, CVD_MODE) : fg;
                        var rActual = ratio(bg, fg);
                        var rSim    = ratio(simBg, simFg);
                        var passActual = rActual && rActual >= c.min;
                        var passSim    = rSim    && rSim    >= c.min;
                        var delta = (rSim && c.min) ? (c.min - rSim).toFixed(2) : '—';
                        var statusColor = passSim ? '#15803d' : '#b91c1c';
                        var statusBg    = passSim ? '#dcfce7' : '#fee2e2';
                        var statusText  = passSim ? '✓ AA pass' : '✗ AA fail';
                        var modeLabel   = (CVD_MODE === 'normal') ? 'Normal vision' : CVD_MODE;
                        var minLabel    = (c.min >= 4.5) ? 'AA normal text (≥ 4.5:1)' : 'AA large/bold text (≥ 3:1)';
                        function swatchBlock (title, fieldId, fieldLabel, actualHex, simHex) {
                            var swatch = (sim && simHex !== actualHex)
                                ? '<div style="display:flex;gap:6px;margin-top:6px">' +
                                    '<div style="flex:1;height:64px;border-radius:8px;border:1px solid #cbd5e1;background:' + actualHex + '" title="Actual ' + actualHex + '"><span style="display:block;padding:4px 6px;font-size:10px;color:rgba(0,0,0,.55);background:rgba(255,255,255,.7);border-radius:4px;width:fit-content;margin:4px">Actual</span></div>' +
                                    '<div style="flex:1;height:64px;border-radius:8px;border:1px solid #cbd5e1;background:' + simHex + '" title="Simulated ' + simHex + '"><span style="display:block;padding:4px 6px;font-size:10px;color:rgba(0,0,0,.55);background:rgba(255,255,255,.7);border-radius:4px;width:fit-content;margin:4px">' + CVD_MODE + '</span></div>' +
                                  '</div>'
                                : '<div style="height:64px;border-radius:8px;border:1px solid #cbd5e1;background:' + actualHex + ';margin-top:6px"></div>';
                            return '<div style="margin:14px 0;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px">' +
                                '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px">' +
                                  '<div><div style="font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#64748b">' + title + '</div>' +
                                  '<div style="font-weight:600;color:#0f172a">' + fieldLabel + '</div></div>' +
                                  '<code style="font-size:12px;background:#e2e8f0;color:#0f172a;padding:3px 8px;border-radius:4px">' + actualHex + (sim && simHex !== actualHex ? ' → ' + simHex : '') + '</code>' +
                                '</div>' +
                                swatch +
                                '<button type="button" class="button button-small" data-prolex-jump="' + fieldId + '" style="margin-top:10px">→ Field-এ যান (' + fieldId + ')</button>' +
                                '</div>';
                        }
                        var preview = '<div style="margin:14px 0;padding:18px 16px;border-radius:10px;border:1px solid #cbd5e1;background:' + (simBg || '#fff') + ';color:' + (simFg || '#000') + ';font-family:Georgia,serif">' +
                            '<div style="font-size:18px;font-weight:700;margin-bottom:6px">Aa — Live Preview</div>' +
                            '<div style="font-size:13px;opacity:.92">এই জোড়াটি ' + modeLabel + ' মোডে এভাবে দেখাবে। ছোট normal টেক্সট পড়তে সমস্যা হচ্ছে কি?</div>' +
                            '</div>';
                        var deltaRow = passSim
                            ? '<div style="font-size:12px;color:#15803d">+' + ( (rSim - c.min).toFixed(2) ) + ' margin above AA threshold</div>'
                            : '<div style="font-size:12px;color:#b91c1c">Δ ' + delta + ' below AA threshold — ratio বাড়ান (bg darker বা fg lighter, বা উল্টো)</div>';
                        var actualBadge = (sim && passActual !== passSim)
                            ? '<div style="margin-top:6px;font-size:11px;color:#475569">Actual (Normal vision): <strong style="color:' + (passActual?'#15803d':'#b91c1c') + '">' + (rActual?rActual.toFixed(2)+':1':'—') + ' ' + (passActual?'✓':'✗') + '</strong> — কিন্তু ' + CVD_MODE + ' mode-এ ' + (passSim?'pass':'fail') + '।</div>'
                            : '';
                        var html =
                            '<header style="padding:18px 20px;border-bottom:1px solid #e2e8f0;background:' + statusBg + '">' +
                              '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px">' +
                                '<div>' +
                                  '<div style="font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:' + statusColor + ';font-weight:700">' + statusText + ' · ' + modeLabel + '</div>' +
                                  '<h2 id="prolex-drawer-title" style="margin:4px 0 0;font-size:17px;color:#0f172a">' + c.label + '</h2>' +
                                '</div>' +
                                '<button type="button" data-prolex-drawer-close aria-label="Close" style="background:transparent;border:0;font-size:22px;line-height:1;color:#475569;cursor:pointer">×</button>' +
                              '</div>' +
                            '</header>' +
                            '<div style="padding:18px 20px">' +
                              '<div style="display:flex;gap:12px;flex-wrap:wrap;align-items:baseline;padding:12px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0">' +
                                '<div><div style="font-size:11px;color:#64748b;text-transform:uppercase">Contrast ratio</div><div style="font-size:24px;font-weight:800;color:' + statusColor + '">' + (rSim?rSim.toFixed(2):'—') + ':1</div></div>' +
                                '<div><div style="font-size:11px;color:#64748b;text-transform:uppercase">Minimum (' + (c.min >= 4.5 ? 'normal' : 'large') + ')</div><div style="font-size:18px;font-weight:700;color:#0f172a">' + c.min.toFixed(1) + ':1</div></div>' +
                                '<div style="flex:1;min-width:120px">' + deltaRow + actualBadge + '</div>' +
                              '</div>' +
                              '<p style="margin:8px 0 0;font-size:11px;color:#64748b">' + minLabel + ' · WCAG 2.1 SC 1.4.3</p>' +
                              preview +
                              ( passSim ? '' : '<div id="prolex-autofix-slot" style="margin:14px 0 0"><button type="button" class="button button-primary" id="prolex-autofix-btn" data-bg="' + c.bg + '" data-fg="' + c.fg + '" data-min="' + c.min + '" style="background:#16a34a;border-color:#15803d">✨ Auto-fix this combo</button> ' +
                                ( LAST_FAILS.length > 1 ? '<button type="button" class="button" id="prolex-drawer-fixall" style="margin-left:6px">✨✨ Fix all ' + LAST_FAILS.length + ' failing combos</button>' : '' ) +
                                ' <div style="margin-top:4px;font-size:11px;color:#475569">closest hue-preserving lightness adjust</div></div>' ) +
                              '<h3 style="margin:18px 0 0;font-size:13px;text-transform:uppercase;letter-spacing:.06em;color:#475569">Involved color fields</h3>' +
                              swatchBlock('Background', c.bg, c.bgLabel, bg, simBg) +
                              swatchBlock('Foreground', c.fg, c.fgLabel, fg, simFg) +
                              '<div style="margin-top:18px;padding-top:14px;border-top:1px solid #e2e8f0;display:flex;gap:8px;flex-wrap:wrap">' +
                                '<button type="button" class="button button-primary" data-prolex-jump="' + c.bg + '">→ BG field edit</button>' +
                                '<button type="button" class="button" data-prolex-jump="' + c.fg + '">→ FG field edit</button>' +
                                '<button type="button" class="button" data-prolex-drawer-close>Close</button>' +
                              '</div>' +
                            '</div>';
                        $('#prolex-drawer').html(html).fadeIn(140);
                        $('#prolex-drawer-backdrop').fadeIn(140);
                    }
                    // ---------- Auto-fix handler ----------
                    $(document).on('click', '#prolex-autofix-btn', function (e) {
                        e.preventDefault();
                        var bgId = $(this).data('bg'), fgId = $(this).data('fg'), min = parseFloat($(this).data('min'));
                        var bg = $('#' + bgId).val(), fg = $('#' + fgId).val();
                        var s = suggestFix(bg, fg, min, CVD_MODE);
                        var $slot = $('#prolex-autofix-slot');
                        if ( ! s ) {
                            $slot.html('<div style="padding:10px 12px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#b91c1c;font-size:12px">⚠ এই hue-এ AA reach করা সম্ভব নয় — অন্য hue/saturation বেছে নিন।</div>');
                            return;
                        }
                        var changedField = (s.which === 'fg') ? fgId : bgId;
                        var oldHex = (s.which === 'fg') ? fg : bg;
                        var newHex = (s.which === 'fg') ? s.newFg : s.newBg;
                        var changedLabel = (s.which === 'fg') ? 'Foreground' : 'Background';
                        var html = '<div style="padding:12px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px">' +
                            '<div style="font-size:12px;color:#15803d;font-weight:700;margin-bottom:6px">✨ Suggested fix · ' + changedLabel + ' শুধু পরিবর্তিত</div>' +
                            '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">' +
                              '<div style="display:flex;flex-direction:column;align-items:center;gap:2px"><div style="width:42px;height:42px;border-radius:6px;border:1px solid #cbd5e1;background:' + oldHex + '"></div><code style="font-size:10px">' + oldHex + '</code></div>' +
                              '<div style="font-size:20px;color:#16a34a">→</div>' +
                              '<div style="display:flex;flex-direction:column;align-items:center;gap:2px"><div style="width:42px;height:42px;border-radius:6px;border:2px solid #16a34a;background:' + newHex + '"></div><code style="font-size:10px;font-weight:700">' + newHex + '</code></div>' +
                              '<div style="flex:1;padding-left:10px"><div style="font-size:11px;color:#475569">নতুন ratio</div><div style="font-size:18px;font-weight:800;color:#15803d">' + s.ratio.toFixed(2) + ':1</div></div>' +
                            '</div>' +
                            '<div style="display:flex;gap:6px;flex-wrap:wrap">' +
                              '<button type="button" class="button button-primary" id="prolex-autofix-apply" data-field="' + changedField + '" data-hex="' + newHex + '" style="background:#16a34a;border-color:#15803d">✓ Apply this color</button>' +
                              '<button type="button" class="button" id="prolex-autofix-cancel">Cancel</button>' +
                            '</div>' +
                            '</div>';
                        $slot.html(html);
                    });
                    $(document).on('click', '#prolex-autofix-cancel', function (e) {
                        e.preventDefault();
                        $('#prolex-autofix-slot').html(
                            '<button type="button" class="button button-primary" id="prolex-autofix-btn" data-bg="' + $('#prolex-autofix-btn').data('bg') + '" data-fg="' + $('#prolex-autofix-btn').data('fg') + '" data-min="' + $('#prolex-autofix-btn').data('min') + '" style="background:#16a34a;border-color:#15803d">✨ Auto-fix to pass AA</button>'
                        );
                    });
                    $(document).on('click', '#prolex-autofix-apply', function (e) {
                        e.preventDefault();
                        var field = $(this).data('field'), hex = $(this).data('hex');
                        var $input = $('#' + field);
                        try { $input.wpColorPicker('color', hex); }
                        catch (err) { $input.val(hex).trigger('change'); }
                        closeDrawer();
                        setTimeout(function () {
                            recompute();
                            focusField(field);
                        }, 180);
                    });
                    // ---------- Fix-all-failing-combos ----------
                    function fixAllFailing () {
                        var changedFields = {};
                        var unresolved = [];
                        var MAX_ITER = 6;
                        for (var iter = 0; iter < MAX_ITER; iter++) {
                            recompute(); // refreshes LAST_FAILS
                            if ( ! LAST_FAILS.length ) { break; }
                            var changedThisPass = false;
                            unresolved = [];
                            LAST_FAILS.forEach(function (f) {
                                var bg = $('#' + f.bg).val(), fg = $('#' + f.fg).val();
                                var min = parseFloat(f.min);
                                var s = suggestFix(bg, fg, min, CVD_MODE);
                                if ( ! s ) { unresolved.push(f); return; }
                                var field = (s.which === 'fg') ? f.fg : f.bg;
                                var hex   = (s.which === 'fg') ? s.newFg : s.newBg;
                                var cur = ($('#' + field).val() || '').toLowerCase();
                                if ( cur !== String(hex).toLowerCase() ) {
                                    try { $('#' + field).wpColorPicker('color', hex); }
                                    catch (err) { $('#' + field).val(hex).trigger('change'); }
                                    changedFields[field] = hex;
                                    changedThisPass = true;
                                }
                            });
                            if ( ! changedThisPass ) { break; }
                        }
                        recompute();
                        showFixAllToast(changedFields, unresolved);
                    }
                    function showFixAllToast (changedFields, unresolved) {
                        $('#prolex-fixall-toast').remove();
                        var changedKeys = Object.keys(changedFields);
                        var $panel = $('#prolex-contrast-panel');
                        var failsLeft = LAST_FAILS.length;
                        var allGood = failsLeft === 0;
                        var headerColor = allGood ? '#15803d' : (changedKeys.length ? '#b45309' : '#b91c1c');
                        var headerBg    = allGood ? '#dcfce7' : (changedKeys.length ? '#fef3c7' : '#fee2e2');
                        var headerBd    = allGood ? '#bbf7d0' : (changedKeys.length ? '#fde68a' : '#fecaca');
                        var headerTxt   = allGood
                            ? '✓ সব combo এখন AA pass করছে (' + changedKeys.length + ' field auto-adjusted)'
                            : ( changedKeys.length
                                ? '⚠ ' + changedKeys.length + ' field adjust হয়েছে — কিন্তু ' + failsLeft + ' combo এখনও fail (এই hue-এ AA reach সম্ভব নয়, manual hue/sat পরিবর্তন দরকার)'
                                : '⛔ কোনো combo auto-fix করা সম্ভব হয়নি — manual পরিবর্তন দরকার' );
                        var listHtml = '';
                        if ( changedKeys.length ) {
                            listHtml += '<details style="margin-top:8px"><summary style="cursor:pointer;font-size:12px;color:#475569">Changed fields (' + changedKeys.length + ')</summary><ul style="margin:6px 0 0;padding:0;list-style:none;font-size:12px;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:4px">';
                            changedKeys.forEach(function (k) {
                                listHtml += '<li style="padding:4px 8px;background:#fff;border:1px solid #e2e8f0;border-radius:4px;display:flex;align-items:center;gap:6px">' +
                                    '<span style="display:inline-block;width:18px;height:18px;border-radius:3px;border:1px solid #cbd5e1;background:' + changedFields[k] + '"></span>' +
                                    '<code style="font-size:11px;color:#0f172a">' + k + '</code>' +
                                    '<code style="font-size:11px;color:#475569;margin-left:auto">' + changedFields[k] + '</code>' +
                                    '</li>';
                            });
                            listHtml += '</ul></details>';
                        }
                        var html = '<div id="prolex-fixall-toast" style="margin:10px 0 0;padding:12px 14px;background:' + headerBg + ';border:1px solid ' + headerBd + ';border-radius:8px">' +
                            '<div style="display:flex;align-items:center;gap:8px;color:' + headerColor + ';font-size:13px;font-weight:700">' + headerTxt +
                            '<button type="button" class="button button-small" id="prolex-fixall-dismiss" style="margin-left:auto">Dismiss</button></div>' +
                            listHtml +
                            '</div>';
                        $panel.append(html);
                    }
                    $(document).on('click', '#prolex-fixall-dismiss', function () { $('#prolex-fixall-toast').remove(); });
                    $(document).on('click', '#prolex-fixall-btn', function (e) {
                        e.preventDefault();
                        if ( ! window.confirm('সব failing combo-তে auto-fix apply হবে (' + LAST_FAILS.length + 'টি)। CVD mode: ' + CVD_MODE + '। চালিয়ে যাবেন?') ) { return; }
                        var $btn = $(this); var label = $btn.html();
                        $btn.prop('disabled', true).html('⏳ Fixing…');
                        setTimeout(function () {
                            fixAllFailing();
                            $btn.prop('disabled', false).html(label);
                        }, 50);
                    });
                    $(document).on('click', '#prolex-drawer-fixall', function (e) {
                        e.preventDefault();
                        closeDrawer();
                        setTimeout(function () { $('#prolex-fixall-btn').trigger('click'); }, 200);
                    });
                    $(document).on('click', '[data-prolex-jump]', function (e) {
                        e.preventDefault();
                        var id = $(this).data('prolex-jump');
                        closeDrawer();
                        setTimeout(function () { focusField(id); }, 180);
                    });
                    $(document).on('click', '.prolex-check-row.is-fail', function (e) {
                        if ( $(e.target).closest('a,button').length ) { return; }
                        openDrawer( $(this).data('bg'), $(this).data('fg') );
                    });
                    function renderFailBanner () {
                        $('#prolex-fail-banner').remove();
                        if ( ! LAST_FAILS.length ) { return; }
                        var mode = (CVD_MODE === 'normal') ? 'Normal vision' : CVD_MODE;
                        var html = '<div id="prolex-fail-banner" style="margin:10px 0 0;padding:12px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px">' +
                            '<strong style="color:#b91c1c;font-size:13px">⛔ Save blocked — ' + LAST_FAILS.length + ' combo fail করছে (' + mode + '):</strong>' +
                            '<ul style="margin:6px 0 0;padding:0;list-style:none;display:flex;flex-wrap:wrap;gap:6px">';
                        LAST_FAILS.forEach(function (f) {
                            html += '<li><a href="#" class="prolex-fail-link" data-bg="' + f.bg + '" data-fg="' + f.fg + '" style="display:inline-block;padding:4px 10px;background:#fff;border:1px solid #fecaca;border-radius:999px;color:#b91c1c;text-decoration:none;font-size:12px">' +
                                '→ ' + f.label + ' <span style="opacity:.7">(' + f.ratio + ' &lt; ' + f.min + ':1)</span></a></li>';
                        });
                        html += '</ul>' +
                            '<p style="margin:8px 0 0;font-size:11px;color:#7f1d1d">কোনো এক pill-এ ক্লিক করলে সেই combo-এর detail drawer খুলবে (involved color fields, ratio, threshold, jump links সহ)।</p>' +
                            '<p style="margin:8px 0 0"><button type="button" class="button" id="prolex-fail-override" style="color:#b91c1c">⚠ আমি বুঝেছি, anyway save করুন</button></p>' +
                            '</div>';
                        $('#prolex-contrast-panel').append(html);
                    }
                    $(document).on('click', '.prolex-fail-link', function (e) {
                        e.preventDefault();
                        openDrawer( $(this).data('bg'), $(this).data('fg') );
                    });
                    var OVERRIDE_SAVE = false;
                    $(document).on('click', '#prolex-fail-override', function (e) {
                        e.preventDefault();
                        OVERRIDE_SAVE = true;
                        $('#prolex-fail-banner').remove();
                        // Submit the nearest form (the settings form on this page).
                        var $form = $('input[name="prolex_child_settings[ps_card_bg]"]').closest('form');
                        if ( $form.length ) { $form.trigger('submit'); }
                    });
                    // CVD mode toggle.
                    $(document).on('click', '.prolex-cvd-btn', function (e) {
                        e.preventDefault();
                        CVD_MODE = $(this).data('cvd') || 'normal';
                        $('.prolex-cvd-btn').removeClass('is-active button-primary').addClass('button-secondary');
                        $(this).removeClass('button-secondary').addClass('is-active button-primary');
                        recompute();
                    });
                    // Re-run on any color picker change (wpColorPicker fires 'change' on the input).
                    $(document).on('change input', '.prolex-color', recompute);
                    // Also re-run after preset / reset clicks (wpColorPicker updates settle async).
                    $(document).on('click', '.prolex-preset-btn, .prolex-reset-btn', function () {
                        setTimeout(recompute, 50);
                        setTimeout(recompute, 300);
                    });
                    // Block submit if any AA pair fails — render an actionable banner with links
                    // to each failing field; the user must either fix or explicitly override.
                    $(document).on('submit', 'form', function (e) {
                        if ( ! $('#prolex-contrast-panel').length ) { return; }
                        recompute();
                        if ( LAST_FAILS.length && ! OVERRIDE_SAVE ) {
                            e.preventDefault();
                            renderFailBanner();
                            $('html,body').animate({ scrollTop: $('#prolex-contrast-panel').offset().top - 60 }, 300);
                            return false;
                        }
                        OVERRIDE_SAVE = false;
                    });
                    // Initial pass (after wpColorPicker initializes the inputs).
                    setTimeout(recompute, 250);
                })(jQuery);
                </script>

                <table class="form-table" role="presentation">
                    <tr><th colspan="2" style="padding-top:8px"><h3 style="margin:0">🧱 <?php esc_html_e( 'সাধারণ কার্ড (সমস্যা, ফিচার, tier, step, package list)', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="ps_card_bg"><?php esc_html_e( 'কার্ড Background', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_card_bg" class="prolex-color" name="prolex_child_settings[ps_card_bg]" value="<?php echo esc_attr( $o['ps_card_bg'] ); ?>" data-default-color="#ffffff">
                        <p class="description"><?php esc_html_e( 'default: সাদা #ffffff', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_card_text"><?php esc_html_e( 'কার্ডের টেক্সট রঙ', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_card_text" class="prolex-color" name="prolex_child_settings[ps_card_text]" value="<?php echo esc_attr( $o['ps_card_text'] ); ?>" data-default-color="#0f172a">
                        <p class="description"><?php esc_html_e( 'প্রধান টেক্সট। default: dark slate #0f172a', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_card_border"><?php esc_html_e( 'কার্ডের Border রঙ', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_card_border" class="prolex-color" name="prolex_child_settings[ps_card_border]" value="<?php echo esc_attr( $o['ps_card_border'] ); ?>" data-default-color="#e2e8f0">
                        <p class="description"><?php esc_html_e( 'default: light gray #e2e8f0', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_card_muted"><?php esc_html_e( 'Muted / সাব টেক্সট রঙ', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_card_muted" class="prolex-color" name="prolex_child_settings[ps_card_muted]" value="<?php echo esc_attr( $o['ps_card_muted'] ); ?>" data-default-color="#64748b">
                        <p class="description"><?php esc_html_e( 'সাব-হেডিং, "শুরু মাত্র", rating meta ইত্যাদি। default: slate-500 #64748b', 'prolex-child' ); ?></p></td>
                    </tr>

                    <tr><th colspan="2" style="padding-top:22px;border-top:1px solid #e2e8f0"><h3 style="margin:0">⚠️ <?php esc_html_e( 'সমস্যা ও ✓ ফিচার Accent', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="ps_problem_accent"><?php esc_html_e( 'সমস্যা Accent (left border + ⚠ আইকন)', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_problem_accent" class="prolex-color" name="prolex_child_settings[ps_problem_accent]" value="<?php echo esc_attr( $o['ps_problem_accent'] ); ?>" data-default-color="#ef4444">
                        <p class="description"><?php esc_html_e( 'default: red-500 #ef4444', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_feature_accent"><?php esc_html_e( 'ফিচার / ✓ Accent', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_feature_accent" class="prolex-color" name="prolex_child_settings[ps_feature_accent]" value="<?php echo esc_attr( $o['ps_feature_accent'] ); ?>" data-default-color="#10b981">
                        <p class="description"><?php esc_html_e( '"প্যাকেজে যা থাকছে" এর সবুজ ✓ চিহ্ন ও border। default: emerald-500 #10b981', 'prolex-child' ); ?></p></td>
                    </tr>

                    <tr><th colspan="2" style="padding-top:22px;border-top:1px solid #e2e8f0"><h3 style="margin:0">🏷 <?php esc_html_e( 'Eyebrow লেবেল (সমস্যা / সমাধান / ⚠ সমস্যা)', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="ps_eyebrow_bg"><?php esc_html_e( 'Eyebrow Background', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_eyebrow_bg" class="prolex-color" name="prolex_child_settings[ps_eyebrow_bg]" value="<?php echo esc_attr( $o['ps_eyebrow_bg'] ); ?>" data-default-color="#fff7ed">
                        <p class="description"><?php esc_html_e( 'default: soft orange #fff7ed', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_eyebrow_text"><?php esc_html_e( 'Eyebrow Text', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_eyebrow_text" class="prolex-color" name="prolex_child_settings[ps_eyebrow_text]" value="<?php echo esc_attr( $o['ps_eyebrow_text'] ); ?>" data-default-color="#c2410c">
                        <p class="description"><?php esc_html_e( 'default: orange-700 #c2410c', 'prolex-child' ); ?></p></td>
                    </tr>

                    <tr><th colspan="2" style="padding-top:22px;border-top:1px solid #e2e8f0"><h3 style="margin:0">💰 <?php esc_html_e( 'Price Box ও Pricing Tiers', 'prolex-child' ); ?></h3></th></tr>
                    <tr>
                        <th scope="row"><label for="ps_price_box_bg"><?php esc_html_e( 'Price Box Background', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_price_box_bg" class="prolex-color" name="prolex_child_settings[ps_price_box_bg]" value="<?php echo esc_attr( $o['ps_price_box_bg'] ); ?>" data-default-color="#fff7ed">
                        <p class="description"><?php esc_html_e( 'হিরো প্রাইস বক্স ("শুরু মাত্র ৳…")-এর background। default: #fff7ed', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_price_box_border"><?php esc_html_e( 'Price Box Border', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_price_box_border" class="prolex-color" name="prolex_child_settings[ps_price_box_border]" value="<?php echo esc_attr( $o['ps_price_box_border'] ); ?>" data-default-color="#fdba74">
                        <p class="description"><?php esc_html_e( 'default: #fdba74', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_price_main_color"><?php esc_html_e( 'প্রধান প্রাইস টেক্সট (৳২০০)', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_price_main_color" class="prolex-color" name="prolex_child_settings[ps_price_main_color]" value="<?php echo esc_attr( $o['ps_price_main_color'] ); ?>" data-default-color="#ea580c">
                        <p class="description"><?php esc_html_e( 'বড় প্রাইস নম্বরের রঙ (solid color, gradient override করে)। default: orange-600 #ea580c', 'prolex-child' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ps_tier_popular_color"><?php esc_html_e( 'Popular Tier Highlight', 'prolex-child' ); ?></label></th>
                        <td><input type="text" id="ps_tier_popular_color" class="prolex-color" name="prolex_child_settings[ps_tier_popular_color]" value="<?php echo esc_attr( $o['ps_tier_popular_color'] ); ?>" data-default-color="#ea580c">
                        <p class="description"><?php esc_html_e( '"Most Popular" tier-এর border + ব্যাজ রঙ। default: #ea580c', 'prolex-child' ); ?></p></td>
                    </tr>
                </table>

                <p class="description" style="margin-top:16px;padding:14px;background:#fff7ed;border-left:4px solid #ea580c;border-radius:6px;max-width:860px"><strong><?php esc_html_e( '💡 টিপ:', 'prolex-child' ); ?></strong> <?php esc_html_e( 'সব value default-এ রাখলে আগের পরিচিত light-mode look দেখাবে। পরিবর্তন করে Save Changes দিলেই প্রতিটি product page-এ লাইভ apply হবে — কোনো cache clear লাগবে না।', 'prolex-child' ); ?></p>

            <?php elseif ( 'legal' === $active ) : ?>
                <?php
                $legal_fields = array(
                    'legal_privacy_updated' => array(
                        'label' => __( 'Privacy Policy — Last Updated', 'prolex-child' ),
                        'desc'  => __( 'প্রাইভেসি পলিসি পেইজের "সর্বশেষ আপডেট" তারিখ। খালি রাখলে আজকের তারিখ অটো দেখাবে।', 'prolex-child' ),
                        'page'  => '/privacy-policy/',
                    ),
                    'legal_terms_updated' => array(
                        'label' => __( 'Terms & Conditions — Last Updated', 'prolex-child' ),
                        'desc'  => __( 'টার্মস পেইজের তারিখ। খালি রাখলে আজকের তারিখ।', 'prolex-child' ),
                        'page'  => '/terms-conditions/',
                    ),
                    'legal_refund_updated' => array(
                        'label' => __( 'Refund Policy — Last Updated', 'prolex-child' ),
                        'desc'  => __( 'রিফান্ড পলিসি পেইজের তারিখ। খালি রাখলে আজকের তারিখ।', 'prolex-child' ),
                        'page'  => '/refund-policy/',
                    ),
                );
                ?>
                <h2 style="margin-top:0"><?php esc_html_e( 'Legal Pages — Last Updated Dates', 'prolex-child' ); ?></h2>
                <p class="description" style="max-width:760px"><?php esc_html_e( 'প্রতিটি legal পেইজে "সর্বশেষ আপডেট: তারিখ" দেখানো হয়। এখান থেকে নির্দিষ্ট তারিখ সেট করুন (যেমন: নতুন পলিসি প্রকাশের তারিখ)। খালি রাখলে আজকের তারিখ অটো দেখাবে।', 'prolex-child' ); ?></p>
                <table class="form-table" role="presentation">
                    <?php foreach ( $legal_fields as $key => $cfg ) :
                        $val = isset( $o[ $key ] ) ? (string) $o[ $key ] : '';
                        $preview = $val ? date_i18n( get_option( 'date_format', 'F j, Y' ), strtotime( $val ) ) : date_i18n( get_option( 'date_format', 'F j, Y' ) );
                        ?>
                        <tr>
                            <th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $cfg['label'] ); ?></label></th>
                            <td>
                                <input type="date" id="<?php echo esc_attr( $key ); ?>" name="prolex_child_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $val ); ?>" class="regular-text" placeholder="YYYY-MM-DD">
                                <p class="description"><?php echo esc_html( $cfg['desc'] ); ?></p>
                                <p style="margin:6px 0 0;color:#1e3a8a;font-size:13px;">
                                    <strong><?php esc_html_e( 'বর্তমান প্রদর্শন:', 'prolex-child' ); ?></strong>
                                    <code><?php echo esc_html( $preview ); ?></code>
                                    &middot;
                                    <a href="<?php echo esc_url( home_url( $cfg['page'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'পেইজ দেখুন →', 'prolex-child' ); ?></a>
                                </p>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php elseif ( 'account' === $active ) : ?>
                <h2 style="margin-top:0"><?php esc_html_e( 'My Account — License Renewal', 'prolex-child' ); ?></h2>
                <p class="description" style="max-width:820px"><?php esc_html_e( 'My Account পেজে এক্সপায়ার বা শীঘ্রই এক্সপায়ার হওয়া অর্ডারের পাশে "রিনিউ" বাটন দেখাবে। বাটনে ক্লিক করলে নিচের URL-এ গ্রাহককে পাঠাবে। URL-এ এই টোকেনগুলো ব্যবহার করতে পারবেন:', 'prolex-child' ); ?></p>
                <p class="description" style="max-width:820px">
                    <code>{order_no}</code> &middot;
                    <code>{order_id}</code> &middot;
                    <code>{product_ids}</code> &middot;
                    <code>{site}</code> &middot;
                    <code>{email}</code>
                </p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="renew_url"><?php esc_html_e( 'Renew URL Template', 'prolex-child' ); ?></label></th>
                        <td>
                            <input type="text" id="renew_url" name="prolex_child_settings[renew_url]" value="<?php echo esc_attr( $o['renew_url'] ); ?>" class="large-text code" placeholder="/checkout/?renew={order_no}">
                            <p class="description"><?php esc_html_e( 'উদাহরণ: ', 'prolex-child' ); ?><code>/checkout/?renew={order_no}&amp;items={product_ids}</code> <?php esc_html_e( '— relative অথবা সম্পূর্ণ URL দুটোই সাপোর্ট করে।', 'prolex-child' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="renew_threshold_days"><?php esc_html_e( 'Show Renew Button (days before expiry)', 'prolex-child' ); ?></label></th>
                        <td>
                            <input type="number" id="renew_threshold_days" name="prolex_child_settings[renew_threshold_days]" value="<?php echo esc_attr( (int) $o['renew_threshold_days'] ); ?>" min="0" max="365" class="small-text"> <?php esc_html_e( 'দিন', 'prolex-child' ); ?>
                            <p class="description"><?php esc_html_e( 'এই দিনের মধ্যে মেয়াদ শেষ হলে রিনিউ বাটন দেখাবে। Expired লাইসেন্সের জন্য সবসময় দেখাবে।', 'prolex-child' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="renew_button_label"><?php esc_html_e( 'Renew Button Label', 'prolex-child' ); ?></label></th>
                        <td>
                            <input type="text" id="renew_button_label" name="prolex_child_settings[renew_button_label]" value="<?php echo esc_attr( $o['renew_button_label'] ); ?>" class="regular-text" placeholder="🔁 এখনই রিনিউ করুন">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="renew_allowed_domains"><?php esc_html_e( 'Allowed Redirect Domains', 'prolex-child' ); ?></label></th>
                        <td>
                            <?php
                            $self_host = wp_parse_url( home_url(), PHP_URL_HOST );
                            ?>
                            <textarea id="renew_allowed_domains" name="prolex_child_settings[renew_allowed_domains]" rows="4" class="large-text code" placeholder="checkout.example.com&#10;.themesplugin.net"><?php echo esc_textarea( (string) $o['renew_allowed_domains'] ); ?></textarea>
                            <p class="description">
                                <?php esc_html_e( 'প্রতিটি লাইনে একটি ডোমেইন। শুধু এই ডোমেইনগুলোতেই রিনিউ বাটন রিডাইরেক্ট করবে। শুরুতে dot দিলে (যেমন', 'prolex-child' ); ?>
                                <code>.themesplugin.net</code>) <?php esc_html_e( 'সব সাবডোমেইন allow হবে। নিজের সাইট', 'prolex-child' ); ?>
                                (<code><?php echo esc_html( (string) $self_host ); ?></code>)
                                <?php esc_html_e( 'সবসময় allowed — যোগ করার দরকার নেই। তালিকা বাইরের URL block হবে এবং বাটন hide হবে।', 'prolex-child' ); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                <p class="description" style="max-width:820px;margin-top:8px;color:#1e3a8a">
                    <strong><?php esc_html_e( 'Pro tip:', 'prolex-child' ); ?></strong>
                    <?php esc_html_e( 'নির্দিষ্ট কোনো অর্ডারের জন্য আলাদা URL দরকার হলে অর্ডারে', 'prolex-child' ); ?>
                    <code>_renew_url</code>
                    <?php esc_html_e( 'meta সেট করলে সেটি এখানকার ডিফল্টের চেয়ে অগ্রাধিকার পাবে।', 'prolex-child' ); ?>
                </p>

                <hr style="margin:28px 0 18px">
                <h2 style="margin:0 0 6px"><?php esc_html_e( '🧪 Renew URL Preview Tool', 'prolex-child' ); ?></h2>
                <p class="description" style="max-width:820px;margin-bottom:14px">
                    <?php esc_html_e( 'কোনো URL allowlist পাশ করবে কিনা, বা একটি অর্ডারের জন্য কী রিনিউ লিংক resolve হবে — এখান থেকে test করুন। লাইভ সাইটে কিছুই save হবে না।', 'prolex-child' ); ?>
                </p>
                <div class="prolex-renew-test" style="max-width:820px;background:#f6f7f9;border:1px solid #dcdde2;border-radius:10px;padding:16px;">
                    <p style="margin:0 0 10px">
                        <label style="margin-right:18px"><input type="radio" name="prolex_renew_test_mode" value="url" checked> <strong><?php esc_html_e( 'Test a URL', 'prolex-child' ); ?></strong></label>
                        <label style="margin-right:18px"><input type="radio" name="prolex_renew_test_mode" value="order"> <strong><?php esc_html_e( 'Test an Order ID', 'prolex-child' ); ?></strong></label>
                        <label><input type="radio" name="prolex_renew_test_mode" value="bulk"> <strong><?php esc_html_e( 'Bulk URLs', 'prolex-child' ); ?></strong></label>
                    </p>
                    <p style="margin:0 0 10px">
                        <input type="text" id="prolex_renew_test_value" class="large-text code" placeholder="https://checkout.example.com/renew?order=123">
                        <textarea id="prolex_renew_test_bulk" class="large-text code" rows="6" placeholder="https://checkout.example.com/a&#10;https://other.example.com/b&#10;javascript:alert(1)&#10;/checkout/?renew={order_no}" style="display:none;margin-top:6px"></textarea>
                        <span class="description" id="prolex_renew_test_bulk_hint" style="display:none">প্রতিটি লাইনে একটি URL — সর্বোচ্চ ২০০টি। বড় তালিকা স্বয়ংক্রিয়ভাবে ২৫ করে batch-এ যাচাই হবে।</span>
                    </p>
                    <p style="margin:0">
                        <button type="button" class="button button-primary" id="prolex_renew_test_btn">
                            <span class="dashicons dashicons-shield" style="vertical-align:text-bottom"></span>
                            <?php esc_html_e( 'Run Allowlist Check', 'prolex-child' ); ?>
                        </button>
                        <span class="spinner" id="prolex_renew_test_spinner" style="float:none;margin-left:8px;visibility:hidden"></span>
                    </p>
                    <div id="prolex_renew_test_result" style="margin-top:14px"></div>
                </div>
                <script>
                (function(){
                    var $btn   = document.getElementById('prolex_renew_test_btn');
                    var $val   = document.getElementById('prolex_renew_test_value');
                    var $bulk  = document.getElementById('prolex_renew_test_bulk');
                    var $bhint = document.getElementById('prolex_renew_test_bulk_hint');
                    var $out   = document.getElementById('prolex_renew_test_result');
                    var $spin  = document.getElementById('prolex_renew_test_spinner');
                    var nonce  = <?php echo wp_json_encode( wp_create_nonce( 'prolex_test_renew_url' ) ); ?>;
                    var ajax   = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
                    function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
                    function pill(ok){
                        var bg = ok ? '#dcfce7' : '#fee2e2';
                        var fg = ok ? '#065f46' : '#991b1b';
                        return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:'+bg+';color:'+fg+';font-weight:700;font-size:11px">'+(ok?'✅ ALLOWED':'⛔ BLOCKED')+'</span>';
                    }
                    function renderBulk(d){
                        var items = d.items || [];
                        var ok = 0, bad = 0;
                        items.forEach(function(it){ it.allowed ? ok++ : bad++; });
                        var html = '';
                        if(d.rate_limited){
                            var secs = d.retry_after || 60;
                            var localStr = '';
                            if(d.retry_at){
                                try {
                                    var dt = new Date(d.retry_at * 1000);
                                    localStr = dt.toLocaleTimeString();
                                } catch(e){ localStr = d.retry_at_local || ''; }
                            } else if(d.retry_at_local){
                                localStr = d.retry_at_local;
                            }
                            html += '<div role="alert" id="prolex_rl_notice" data-retry-at="'+esc(d.retry_at||'')+'" style="display:flex;gap:10px;align-items:flex-start;padding:12px 14px;margin-bottom:12px;background:#fffbeb;border:1px solid #fcd34d;border-left:4px solid #f59e0b;border-radius:8px;color:#78350f;font-size:13px;line-height:1.5">'
                                + '<span style="font-size:18px;line-height:1">⏱</span>'
                                + '<span><strong>Rate limit পৌঁছে গেছে।</strong> '
                                + '<span style="display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background:#fde68a;color:#78350f;font-weight:700;font-size:11px">Retry-After: <span class="prolex-rl-secs">'+secs+'</span>s</span>'
                                + '<br>প্রতি অ্যাডমিনের জন্য সর্বোচ্চ <strong>৩০টি check / মিনিট</strong>। '
                                + (localStr ? 'আবার চালান <strong>'+esc(localStr)+'</strong>-এ (<span class="prolex-rl-secs">'+secs+'</span> সেকেন্ড পরে)।' : '<strong>~'+secs+' সেকেন্ড</strong> পরে আবার চেষ্টা করুন।')
                                + (d.retry_at_iso ? '<br><span style="color:#92400e;font-size:11px;font-family:Menlo,monospace">'+esc(d.retry_at_iso)+'</span>' : '')
                                + '</span>'
                                + '</div>';
                        }
                        html += '<div style="margin-bottom:8px;font-size:13px;color:#3f3f46">';
                        html += '<strong>Summary:</strong> '+items.length+' URLs &middot; '+pill(true)+' '+ok+' &middot; '+pill(false)+' '+bad;
                        if(d.total && d.total !== items.length){
                            html += ' &middot; <em style="color:#0f766e">processed '+items.length+' / '+d.total+'</em>';
                        }
                        if(d.truncated) html += ' &middot; <em style="color:#92400e">(input truncated to '+d.limit+' lines)</em>';
                        html += '</div>';
                        html += '<div style="overflow-x:auto;border:1px solid #e5e7eb;border-radius:8px"><table style="width:100%;border-collapse:collapse;font-size:12px;background:#fff">';
                        html += '<thead><tr style="background:#f3f4f6;text-align:left">'
                            + '<th style="padding:8px;border-bottom:1px solid #e5e7eb">#</th>'
                            + '<th style="padding:8px;border-bottom:1px solid #e5e7eb">Status</th>'
                            + '<th style="padding:8px;border-bottom:1px solid #e5e7eb">Code</th>'
                            + '<th style="padding:8px;border-bottom:1px solid #e5e7eb">Host</th>'
                            + '<th style="padding:8px;border-bottom:1px solid #e5e7eb">Input → Resolved</th>'
                            + '<th style="padding:8px;border-bottom:1px solid #e5e7eb">Reason</th>'
                            + '</tr></thead><tbody>';
                        items.forEach(function(it, i){
                            html += '<tr style="border-top:1px solid #f1f5f9;vertical-align:top">'
                                + '<td style="padding:8px;color:#64748b">'+(i+1)+'</td>'
                                + '<td style="padding:8px">'+pill(!!it.allowed)+'</td>'
                                + '<td style="padding:8px;font-family:Menlo,monospace;color:#3f3f46">'+esc(it.code||'-')+'</td>'
                                + '<td style="padding:8px;font-family:Menlo,monospace;color:#0f172a;word-break:break-all">'+esc(it.host||'-')+'</td>'
                                + '<td style="padding:8px;font-family:Menlo,monospace;color:#475569;word-break:break-all">'
                                +    esc(it.input||'')
                                +    (it.url && it.url !== it.input ? '<br><span style="color:#0ea5e9">→</span> '+esc(it.url) : '')
                                + '</td>'
                                + '<td style="padding:8px;color:#475569">'+esc(it.message||'')+'</td>'
                                + '</tr>';
                        });
                        html += '</tbody></table></div>';
                        $out.innerHTML = html;
                        // Live countdown for the rate-limit pill.
                        var rl = document.getElementById('prolex_rl_notice');
                        if(rl && rl.dataset.retryAt){
                            var target = parseInt(rl.dataset.retryAt, 10) * 1000;
                            var tick = function(){
                                var rem = Math.max(0, Math.ceil((target - Date.now())/1000));
                                rl.querySelectorAll('.prolex-rl-secs').forEach(function(n){ n.textContent = rem; });
                                if(rem <= 0){ clearInterval(t); }
                            };
                            var t = setInterval(tick, 1000); tick();
                        }
                    }
                    function render(r){
                        if(!r || !r.success){
                            $out.innerHTML = '<div style="padding:12px;background:#fee;border:1px solid #f99;border-left:3px solid #d63638;border-radius:6px;color:#5b1a1a"><strong>Error:</strong> ' + esc((r && r.data) ? r.data : 'Request failed') + '</div>';
                            return;
                        }
                        var d = r.data;
                        if(d && d.items){ return renderBulk(d); }
                        var ok = !!d.allowed;
                        var bg = ok ? '#ecfdf5' : '#fef2f2';
                        var bd = ok ? '#34d399' : '#ef4444';
                        var fg = ok ? '#065f46' : '#5b1a1a';
                        var icon = ok ? '✅' : '⛔';
                        var html = '<div style="padding:14px;background:'+bg+';border:1px solid '+bd+';border-left:4px solid '+bd+';border-radius:8px;color:'+fg+'">';
                        html += '<div style="font-size:15px;font-weight:700;margin-bottom:8px">'+icon+' '+esc(d.label || (ok ? 'Allowed' : 'Blocked'))+'</div>';
                        html += '<table style="width:100%;border-collapse:collapse;font-size:13px">';
                        function row(k, v, mono){
                            if(v === '' || v == null) return '';
                            return '<tr><td style="padding:3px 8px 3px 0;color:#52525b;width:120px;vertical-align:top">'+esc(k)+'</td><td style="padding:3px 0;'+(mono?'font-family:Menlo,monospace;':'')+'word-break:break-all">'+esc(v)+'</td></tr>';
                        }
                        html += row('Code',    d.code || '(none)');
                        html += row('Source',  d.source);
                        html += row('Resolved URL', d.url, true);
                        html += row('Host',    d.host, true);
                        html += row('Scheme',  d.scheme, true);
                        if(d.message) html += row('Message', d.message);
                        html += '</table>';
                        html += '</div>';
                        $out.innerHTML = html;
                    }
                    function postBatch(mode, val, offset){
                        var fd = new FormData();
                        fd.append('action', 'prolex_test_renew_url');
                        fd.append('_wpnonce', nonce);
                        fd.append('mode', mode);
                        fd.append('value', val);
                        if(offset != null) fd.append('offset', String(offset));
                        return fetch(ajax, { method:'POST', credentials:'same-origin', body: fd })
                            .then(function(r){ return r.json().catch(function(){ return { success:false, data:'Bad response' }; }); });
                    }
                    function runBulk(val){
                        var acc = { items: [], total: 0, truncated: false, limit: 0, rate_limited: false };
                        function step(offset){
                            renderBulk(acc); // progressive update
                            return postBatch('bulk', val, offset).then(function(r){
                                if(!r || !r.success){
                                    render(r);
                                    return null;
                                }
                                var d = r.data || {};
                                acc.items = acc.items.concat(d.items || []);
                                acc.total = d.total || acc.total;
                                acc.truncated = acc.truncated || !!d.truncated;
                                acc.limit = d.limit || acc.limit;
                                if(d.rate_limited){ acc.rate_limited = true; renderBulk(acc); return null; }
                                if(d.next_offset != null){
                                    // small breather between batches so a busy admin
                                    // doesn't hammer admin-ajax back-to-back
                                    return new Promise(function(res){ setTimeout(res, 250); })
                                        .then(function(){ return step(d.next_offset); });
                                }
                                renderBulk(acc);
                                return null;
                            });
                        }
                        return step(0);
                    }
                    $btn.addEventListener('click', function(){
                        var mode = (document.querySelector('input[name=prolex_renew_test_mode]:checked')||{}).value || 'url';
                        var val  = (mode === 'bulk') ? ($bulk.value || '').trim() : ($val.value || '').trim();
                        if(!val){ (mode === 'bulk' ? $bulk : $val).focus(); return; }
                        $spin.style.visibility = 'visible';
                        $btn.disabled = true;
                        $out.innerHTML = '';
                        var done = function(){ $spin.style.visibility='hidden'; $btn.disabled=false; };
                        if(mode === 'bulk'){
                            runBulk(val).catch(function(e){ render({ success:false, data:String(e) }); }).then(done);
                        } else {
                            postBatch(mode, val, null).then(render).catch(function(e){ render({ success:false, data:String(e) }); }).then(done);
                        }
                    });
                    // Swap input type / placeholder by mode
                    document.querySelectorAll('input[name=prolex_renew_test_mode]').forEach(function(el){
                        el.addEventListener('change', function(){
                            var isBulk = (el.value === 'bulk');
                            $val.style.display   = isBulk ? 'none' : '';
                            $bulk.style.display  = isBulk ? 'block' : 'none';
                            $bhint.style.display = isBulk ? 'inline' : 'none';
                            $val.placeholder = (el.value === 'order')
                                ? '123  (an order post ID or order number)'
                                : 'https://checkout.example.com/renew?order=123';
                            $val.value = '';
                            $bulk.value = '';
                            $out.innerHTML = '';
                        });
                    });
                })();
                </script>
            <?php endif; ?>

            <?php submit_button( __( 'Save Changes', 'prolex-child' ) ); ?>
        </form>
    </div>
    <?php
}

/* -----------------------------------------------------------
 * Inject CSS variables on front-end from saved colors
 * ----------------------------------------------------------- */
/**
 * Validate a resolved renew URL against the configured allowlist.
 *
 * Rules:
 * - Empty / invalid URL → not allowed.
 * - Only http, https, and mailto schemes are permitted.
 * - The site's own home host is always allowed.
 * - Hosts in the allowlist match by exact equality. Entries beginning with "."
 *   match the suffix (e.g. ".themesplugin.net" matches "shop.themesplugin.net"
 *   and "themesplugin.net").
 *
 * @param string $url Fully-resolved URL (after token replacement).
 * @return bool
 */
function prolex_renew_url_is_allowed( $url ) {
    $url = trim( (string) $url );
    if ( $url === '' ) { return false; }

    // Mailto is benign — allow.
    if ( stripos( $url, 'mailto:' ) === 0 ) { return true; }

    $p = wp_parse_url( $url );
    if ( ! is_array( $p ) || empty( $p['host'] ) ) { return false; }

    $scheme = isset( $p['scheme'] ) ? strtolower( $p['scheme'] ) : '';
    if ( $scheme !== '' && ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
        return false;
    }
    $host = strtolower( $p['host'] );

    // Always allow the site's own host.
    $self_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
    if ( $self_host !== '' && $host === $self_host ) { return true; }

    $list_raw = (string) prolex_child_get( 'renew_allowed_domains', '' );
    $hosts    = array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', $list_raw ) ) );
    foreach ( $hosts as $entry ) {
        $entry = strtolower( $entry );
        if ( $entry === '' ) { continue; }
        if ( strpos( $entry , '.' ) === 0 ) {
            $suffix = substr( $entry, 1 );
            if ( $suffix !== '' && ( $host === $suffix || ( strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) - 1 ) === '.' . $suffix ) ) ) {
                return true;
            }
        } elseif ( $host === $entry ) {
            return true;
        }
    }

    /**
     * Last-chance filter for unusual setups (e.g. multisite, staging).
     * Return true to allow the URL through.
     *
     * @param bool   $allowed Default false.
     * @param string $url     Resolved URL.
     * @param string $host    Lowercased host.
     */
    return (bool) apply_filters( 'prolex_renew_url_is_allowed', false, $url, $host );
}

/**
 * Resolve the renewal URL for a given order.
 *
/**
 * Resolve the renew URL and return its status so the UI can show a clear
 * error to the user when the URL is missing or blocked by the allowlist.
 *
 * @param int $order_id
 * @return array{url:string,error:string,code:string}
 *   - url:   Resolved + allowlisted URL ('' when not usable).
 *   - error: Human-readable Bangla message ('' when url is usable).
 *   - code:  Machine code: '' | 'no_template' | 'invalid_scheme' | 'blocked_host' | 'invalid_url'.
 */
function prolex_resolve_renew_url( $order_id ) {
    $order_id = (int) $order_id;
    $empty    = array( 'url' => '', 'error' => '', 'code' => '' );
    if ( ! $order_id ) {
        return $empty;
    }

    // 1. Per-order override.
    $tmpl = (string) get_post_meta( $order_id, '_renew_url', true );

    // 2. Per-product override (first item with a renew_url wins).
    if ( $tmpl === '' ) {
        $items = (array) get_post_meta( $order_id, '_po_items', true );
        foreach ( $items as $it ) {
            $pid = is_array( $it ) && ! empty( $it['product_id'] ) ? (int) $it['product_id'] : 0;
            if ( ! $pid && is_array( $it ) && ! empty( $it['id'] ) ) { $pid = (int) $it['id']; }
            if ( $pid ) {
                $purl = (string) get_post_meta( $pid, '_renew_url', true );
                if ( $purl !== '' ) { $tmpl = $purl; break; }
            }
        }
    }

    // 3. Global default.
    if ( $tmpl === '' ) {
        $tmpl = (string) prolex_child_get( 'renew_url', '/checkout/?renew={order_no}' );
    }
    if ( $tmpl === '' ) {
        return array(
            'url'   => '',
            'error' => __( 'রিনিউ লিংক এখনো সেট করা হয়নি — অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।', 'prolex' ),
            'code'  => 'no_template',
        );
    }

    // Build token values.
    $order_no = (string) get_post_meta( $order_id, '_order_no', true );
    if ( $order_no === '' ) { $order_no = (string) get_post_meta( $order_id, 'order_no', true ); }
    if ( $order_no === '' ) { $order_no = (string) $order_id; }

    $product_ids = array();
    $items       = (array) get_post_meta( $order_id, '_po_items', true );
    foreach ( $items as $it ) {
        $pid = is_array( $it ) && ! empty( $it['product_id'] ) ? (int) $it['product_id'] : 0;
        if ( ! $pid && is_array( $it ) && ! empty( $it['id'] ) ) { $pid = (int) $it['id']; }
        if ( $pid ) { $product_ids[] = $pid; }
    }

    $site = (string) get_post_meta( $order_id, '_po_website_url', true );
    if ( $site === '' ) {
        $s = get_post_meta( $order_id, '_po_site', true );
        if ( is_array( $s ) && ! empty( $s['url'] ) ) { $site = (string) $s['url']; }
    }

    $email = (string) get_post_meta( $order_id, '_po_email', true );
    if ( $email === '' ) {
        $author = get_userdata( (int) get_post_field( 'post_author', $order_id ) );
        if ( $author ) { $email = (string) $author->user_email; }
    }

    $replacements = array(
        '{order_no}'    => rawurlencode( $order_no ),
        '{order_id}'    => (string) $order_id,
        '{product_ids}' => implode( ',', array_map( 'intval', $product_ids ) ),
        '{site}'        => rawurlencode( $site ),
        '{email}'       => rawurlencode( $email ),
    );
    $url = strtr( $tmpl, $replacements );

    // Relative URL? Resolve against site home.
    if ( $url !== '' && strpos( $url, '://' ) === false && strpos( $url, 'mailto:' ) !== 0 ) {
        $url = home_url( $url );
    }

    // Structurally invalid?
    if ( $url === '' || ( stripos( $url, 'mailto:' ) !== 0 && ! wp_parse_url( $url, PHP_URL_HOST ) ) ) {
        return array(
            'url'   => '',
            'error' => __( 'রিনিউ লিংকটি অবৈধ — সাপোর্টে যোগাযোগ করুন।', 'prolex' ),
            'code'  => 'invalid_url',
        );
    }

    // Scheme check (mirrors validator so we can show a precise message).
    $scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
    if ( $scheme !== '' && ! in_array( $scheme, array( 'http', 'https', 'mailto' ), true ) ) {
        if ( function_exists( 'error_log' ) ) {
            error_log( sprintf( '[prolex] Renew URL blocked (scheme=%s) for order #%d', $scheme, $order_id ) );
        }
        return array(
            'url'   => '',
            'error' => __( 'রিনিউ লিংকটি অনিরাপদ স্কিম ব্যবহার করছে — ব্লক করা হয়েছে।', 'prolex' ),
            'code'  => 'invalid_scheme',
        );
    }

    // SECURITY: Domain allowlist check.
    if ( ! prolex_renew_url_is_allowed( $url ) ) {
        if ( function_exists( 'error_log' ) ) {
            error_log( sprintf( '[prolex] Renew URL blocked by allowlist for order #%d: %s', $order_id, $url ) );
        }
        return array(
            'url'   => '',
            'error' => __( 'রিনিউ লিংকটি অনুমোদিত ডোমেইনে নেই — নিরাপত্তার কারণে ব্লক করা হয়েছে। সাপোর্টে যোগাযোগ করুন।', 'prolex' ),
            'code'  => 'blocked_host',
        );
    }

    /**
     * Filter the final renew URL for an order.
     *
     * @param string $url
     * @param int    $order_id
     */
    $url = (string) apply_filters( 'prolex_renew_url', $url, $order_id );

    return array( 'url' => $url, 'error' => '', 'code' => '' );
}

add_action( 'wp_head', function () {
    $p = prolex_child_get( 'color_primary' );
    $s = prolex_child_get( 'color_secondary' );
    $a = prolex_child_get( 'color_accent' );
    $b = prolex_child_get( 'color_bg' );
    $t = prolex_child_get( 'color_text' );
    echo "<style id='prolex-child-vars'>:root{--prolex-primary:{$p};--prolex-secondary:{$s};--prolex-accent:{$a};--prolex-bg:{$b};--prolex-text:{$t};--prolex-gradient:linear-gradient(135deg,{$p},{$s});}</style>\n";
}, 99 );

/* -----------------------------------------------------------
 * Override favicon if set
 * ----------------------------------------------------------- */
add_filter( 'get_site_icon_url', function ( $url, $size, $blog_id ) {
    $id = (int) prolex_child_get( 'favicon_id' );
    if ( $id ) {
        $src = wp_get_attachment_image_src( $id, array( $size, $size ) );
        if ( $src ) {
            return $src[0];
        }
    }
    return $url;
}, 10, 3 );

/* -----------------------------------------------------------
 * v3.4.62 — Header behaviour body classes + override CSS
 * Toggles the parent theme's sticky/condense/blur/underline/topbar
 * behaviour entirely from Themes Plugin Settings → Header.
 * ----------------------------------------------------------- */
add_filter( 'body_class', function ( $classes ) {
    if ( ! prolex_child_get( 'header_condense', 1 ) )      { $classes[] = 'prolex-no-condense'; }
    if ( ! prolex_child_get( 'header_blur', 1 ) )          { $classes[] = 'prolex-no-blur'; }
    if ( ! prolex_child_get( 'header_nav_underline', 1 ) ) { $classes[] = 'prolex-no-underline'; }
    /* v1.4.42 — Top utility bar hidden by default site-wide.
       Owner can re-enable from Themes Plugin Settings → Header (header_top_bar=1). */
    if ( ! prolex_child_get( 'header_top_bar', 0 ) )       { $classes[] = 'prolex-no-topbar'; }
    if ( ! prolex_child_get( 'header_sticky', 1 ) )        { $classes[] = 'prolex-no-sticky'; }
    return $classes;
} );

add_action( 'wp_head', function () {
    ?>
<style id="prolex-child-header-opts">
/* Top utility bar visibility */
body.prolex-no-topbar .pp-topbar{display:none !important}
/* Sticky off */
body.prolex-no-sticky .pp-header{position:static !important;box-shadow:none !important;background:#fff !important;backdrop-filter:none !important}
/* Condense off — neutralize is-scrolled overrides */
body.prolex-no-condense .pp-header.is-scrolled .pp-header__inner{padding:14px 0;gap:20px}
body.prolex-no-condense .pp-header.is-scrolled .pp-brand-logo{height:40px;width:40px}
body.prolex-no-condense .pp-header.is-scrolled .pp-header__brand .site-title{font-size:22px}
body.prolex-no-condense .pp-header.is-scrolled .pp-iconbtn{width:40px;height:40px}
body.prolex-no-condense .pp-header.is-scrolled .pp-cta{padding:10px 16px;font-size:13px}
body.prolex-no-condense .pp-header.is-scrolled .pp-header__nav ul{padding:8px 0}
body.prolex-no-condense .pp-header.is-scrolled .pp-header__nav a{padding:8px 14px;font-size:14px}
/* Backdrop blur off */
body.prolex-no-blur .pp-header.is-scrolled{background:#fff !important;backdrop-filter:none !important}
/* Nav underline animation off */
body.prolex-no-underline .pp-header__nav a::after{display:none !important}
/* WP admin bar offset — sticky header sits below toolbar instead of being hidden under it */
body.admin-bar .pp-header{top:32px}
@media screen and (max-width:782px){
  body.admin-bar .pp-header{top:46px}
}
@media screen and (max-width:600px){
  /* WP hides the admin bar below 600px in some setups; keep header pinned to top there */
  body.admin-bar .pp-header{top:0}
}
</style>
    <?php
}, 100 );

/* -----------------------------------------------------------
 * v1.3.1 — Dark-bg contrast fix
 * Parent theme forces #0f172a on section headings/cards which becomes
 * invisible when Themes Plugin Settings → Colors uses a dark background.
 * Detect a dark --prolex-bg and emit a high-specificity override that
 * restores legible light text using the saved --prolex-text color.
 *
 * v1.6.69 — DISABLED. Site sections (.ph-section, .ph-card) actually render
 * on LIGHT (white/cream) surfaces regardless of the page bg color, so forcing
 * light text here made all product names + section headings invisible on the
 * white cards. Parent theme's #0f172a slate already provides correct contrast.
 * Carousel-specific rules (pp-carousel-*) are still emitted below since those
 * sections genuinely use a dark surface.
 * ----------------------------------------------------------- */
add_action( 'wp_head', function () {
    // v1.6.69 — short-circuit: stop forcing light text on light cards.
    return;
    $bg = (string) prolex_child_get( 'color_bg', '#0b0b14' );
    $hex = ltrim( $bg, '#' );
    if ( strlen( $hex ) === 3 ) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if ( strlen( $hex ) !== 6 || ! ctype_xdigit( $hex ) ) return;
    $r = hexdec( substr( $hex, 0, 2 ) );
    $g = hexdec( substr( $hex, 2, 2 ) );
    $b = hexdec( substr( $hex, 4, 2 ) );
    // Perceived luminance (0–255). Treat below 140 as dark.
    $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
    if ( $lum > 140 ) return;
    ?>
<style id="prolex-child-dark-contrast">
/* Section heading + sub text — parent forces dark; restore on dark bg */
body .ph-section .ph-head__title,
body .ph-section--alt .ph-head__title,
body .pp-carousel-section .ph-head__title,
body .ph-whyus .ph-head__title{
  color:var(--prolex-text,#f5f5f7) !important;
  -webkit-text-fill-color:var(--prolex-text,#f5f5f7) !important;
  background:none !important;
  -webkit-background-clip:initial !important;
  background-clip:initial !important;
  text-shadow:0 1px 2px rgba(0,0,0,.35);
}
body .ph-section .ph-head__sub,
body .ph-section--alt .ph-head__sub,
body .pp-carousel-section .ph-head__sub,
body .ph-whyus .ph-head__sub{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 78%,transparent) !important;
  opacity:1 !important;
}
/* Product card text — title, category and price legible on dark cards */
body .ph-card,
body .pp-carousel__card{
  background:color-mix(in oklab,var(--prolex-text,#f5f5f7) 6%,transparent) !important;
  border-color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 14%,transparent) !important;
}
body .ph-card .ph-card__title,
body .pp-carousel__card .ph-card__title,
body .ph-card .ph-card__title a,
body .pp-carousel__card .ph-card__title a{
  color:var(--prolex-text,#f5f5f7) !important;
}
body .ph-card .ph-card__cat,
body .pp-carousel__card .ph-card__cat{
  color:var(--prolex-primary,#60a5fa) !important;
  opacity:1 !important;
}
body .ph-card .ph-card__price strong,
body .pp-carousel__card .ph-card__price strong{
  color:var(--prolex-text,#f5f5f7) !important;
}
body .ph-card .ph-card__price s,
body .pp-carousel__card .ph-card__price s{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 55%,transparent) !important;
}
/* v1.4.41 — Related-products carousel: align with dark site theme.
   Parent forces .pp-carousel-section{background:#fff !important} and
   dark title colors; we win with `html body` specificity. */
html body .pp-carousel-section{
  background:transparent !important;
  background-image:linear-gradient(180deg,
    color-mix(in oklab,var(--prolex-text,#f5f5f7) 4%,transparent),
    transparent) !important;
}
html body .pp-carousel-section .ph-head__title{
  color:var(--prolex-text,#f5f5f7) !important;
  -webkit-text-fill-color:var(--prolex-text,#f5f5f7) !important;
  background:none !important;
  -webkit-background-clip:initial !important;
  background-clip:initial !important;
  opacity:1 !important;
  line-height:1.3 !important;
  padding:4px 0 !important;
}
html body .pp-carousel-section .ph-head__sub{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 75%,transparent) !important;
  opacity:1 !important;
}
html body .pp-carousel__btn{
  background:color-mix(in oklab,var(--prolex-text,#f5f5f7) 8%,transparent) !important;
  border-color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 22%,transparent) !important;
  color:var(--prolex-text,#f5f5f7) !important;
}
html body .pp-carousel__btn:hover{
  border-color:var(--prolex-primary,#3b82f6) !important;
  color:var(--prolex-primary,#3b82f6) !important;
}
html body .pp-carousel__card .ph-btn--ghost{
  background:transparent !important;
  color:var(--prolex-text,#f5f5f7) !important;
  border:1px solid color-mix(in oklab,var(--prolex-text,#f5f5f7) 28%,transparent) !important;
}
html body .pp-carousel__card .ph-btn--ghost:hover{
  border-color:var(--prolex-primary,#3b82f6) !important;
  color:var(--prolex-primary,#3b82f6) !important;
}
html body .pp-carousel__card .ph-btn--primary{
  background:var(--prolex-primary,#3b82f6) !important;
  color:#fff !important;
  border-color:transparent !important;
}
html body .pp-carousel__card .ph-card__title a{
  color:var(--prolex-text,#f5f5f7) !important;
}
html body .pp-carousel__card .ph-card__title a:hover{
  color:var(--prolex-primary,#60a5fa) !important;
}
html body .pp-carousel-section .ph-container{
  padding-left:var(--space-6,24px) !important;
  padding-right:var(--space-6,24px) !important;
}
/* v1.4.42 — Hide always-visible left-side "Open ticket" FAB site-wide.
   Clients open tickets after logging in (Account → Support tab).
   WhatsApp FAB stays visible for pre-sale enquiries. */
html body .ph-fab .ph-fab__btn--ticket{display:none !important;}
/* v1.6.61 — Remove left-side WhatsApp floating button.
   Live chat (tp-aibot) replaces it. The whole .ph-fab stack is hidden
   so the AI chat launcher can take over the bottom-left corner. */
html body .ph-fab,
html body .ph-fab .ph-fab__btn--wa{display:none !important;}
/* v1.6.61 — Move the tp-aibot live chat launcher + panel to bottom-LEFT,
   replacing the old WhatsApp FAB position. */
html body #tp-aibot-fab{left:18px !important; right:auto !important;}
html body #tp-aibot-panel{left:24px !important; right:auto !important;}
@media(max-width:480px){
  html body #tp-aibot-fab{left:12px !important;}
  html body #tp-aibot-panel{left:8px !important; right:8px !important; width:calc(100vw - 16px) !important;}
}
/* Lift FAB above floating cart when present */
body:has(.ph-floating-cart) #tp-aibot-fab{bottom:90px !important;}
body:has(.ph-floating-cart) #tp-aibot-panel{bottom:160px !important;}
/* v1.6.62 — Responsive conflict fix between #tp-aibot-fab (bottom-left
   live-chat launcher) and other fixed-position UI in the same corner.
   Strategy: desktop pushes the social-proof toast (#epbdProof) above the
   FAB; mobile hides it entirely (it naturally sits elsewhere and small
   viewports can't afford the stack). The chat panel is also clamped on
   short viewports so it never spills off-screen. */
@media(min-width:601px){
  html body #epbdProof{
    left:18px !important; right:auto !important;
    bottom:100px !important; z-index:9996 !important;
    max-width:min(360px, calc(100vw - 36px)) !important;
  }
  /* Lift further when the floating cart is also present */
  body:has(.ph-floating-cart) #epbdProof{bottom:170px !important;}
}
@media(max-width:600px){
  /* Avoid stacking three floating widgets on a 390px-wide screen */
  html body #epbdProof{display:none !important;}
}
/* Hide proof toast while the chat panel is open to avoid stacking on the panel */
body:has(#tp-aibot-panel[style*="display: block"]) #epbdProof,
body:has(#tp-aibot-panel.is-open) #epbdProof,
body.tp-aibot-open #epbdProof{display:none !important;}
/* Clamp the chat panel height on short viewports so it never spills off-screen */
@media(max-height:720px){
  html body #tp-aibot-panel{
    max-height:calc(100vh - 110px) !important;
    height:auto !important;
    overflow:auto !important;
  }
}
/* Ensure FAB stays above any sticky shop bars / cookie notices */
html body #tp-aibot-fab{z-index:9998 !important;}
html body #tp-aibot-panel{z-index:9999 !important;}
/* Filter pills (সব/Themes/Plugins) */
body .ph-filter__btn{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 80%,transparent) !important;
  border-color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 18%,transparent) !important;
  background:transparent !important;
}
body .ph-filter__btn.is-active{
  background:var(--prolex-primary,#3b82f6) !important;
  color:#fff !important;
  border-color:var(--prolex-primary,#3b82f6) !important;
}
/* v1.3.2 — Reviews/testimonial cards on dark bg */
body .ph-review{
  background:color-mix(in oklab,var(--prolex-text,#f5f5f7) 6%,transparent) !important;
  border-color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 14%,transparent) !important;
  color:var(--prolex-text,#f5f5f7) !important;
}
body .ph-review .ph-review__text{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 88%,transparent) !important;
}
body .ph-review .ph-review__author strong{
  color:var(--prolex-text,#f5f5f7) !important;
}
body .ph-review .ph-review__author span{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 65%,transparent) !important;
}
/* v1.3.3 — FAQ accordion on dark bg */
body .ph-faq__item{
  background:color-mix(in oklab,var(--prolex-text,#f5f5f7) 6%,transparent) !important;
  border-color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 14%,transparent) !important;
  color:var(--prolex-text,#f5f5f7) !important;
}
body .ph-faq__item summary,
body .ph-faq__item > summary{
  color:var(--prolex-text,#f5f5f7) !important;
}
body .ph-faq__item p,
body .ph-faq__item div{
  color:color-mix(in oklab,var(--prolex-text,#f5f5f7) 85%,transparent) !important;
}
/* v1.6.54 — Plugins/Themes/Shop grid: uniform card thumbnail size.
   Parent readability.css applies .ph-card img{object-fit:contain;aspect-ratio:auto}
   which letterboxes assets and produces uneven card heights. Force the
   thumbnail wrapper to a fixed 16/10 frame with cover-fit images so every
   card in the grid has the same visual weight regardless of source ratio. */
html body .ph-card .ph-card__thumb-img{
  display:block !important;
  width:100% !important;
  aspect-ratio:16/10 !important;
  overflow:hidden !important;
  border-radius:14px !important;
  background:linear-gradient(135deg,
    color-mix(in oklab,var(--prolex-text,#f5f5f7) 6%,transparent),
    color-mix(in oklab,var(--prolex-primary,#3b82f6) 6%,transparent)) !important;
  position:relative !important;
}
html body .ph-card .ph-card__thumb-img img,
html body .ph-card .ph-card__thumb-img > img,
html body .ph-card .ph-card__thumb img,
html body .pp-carousel__card .ph-card__thumb-img img{
  width:100% !important;
  height:100% !important;
  aspect-ratio:16/10 !important;
  object-fit:cover !important;
  object-position:center center !important;
  border-radius:14px !important;
  background:transparent !important;
  display:block !important;
  transition:transform .35s ease;
}
html body .ph-card:hover .ph-card__thumb-img img{
  transform:scale(1.03);
}
/* Card body stretches equally so prices/buttons line up across the row */
html body .ph-card{
  display:flex !important;
  flex-direction:column !important;
}
html body .ph-card .ph-card__title{
  min-height:2.6em;
}
@media (max-width:559px){
  html body .ph-card .ph-card__thumb-img,
  html body .ph-card .ph-card__thumb-img img{
    aspect-ratio:16/9 !important;
  }
}
</style>
    <?php
}, 105 );

/* -----------------------------------------------------------
 * Admin AJAX: Renew URL Preview / Allowlist Tester
 * Endpoint: wp_ajax_prolex_test_renew_url
 * Caps: manage_options + nonce 'prolex_test_renew_url'
 * Read-only — never writes to options or order meta.
 * ----------------------------------------------------------- */
/**
 * Validate a single raw URL against the renew allowlist + scheme rules.
 * Returns a flat associative array suitable for both the single-URL response
 * and one row of the bulk results table.
 *
 * @param string $raw       Raw input (URL or relative path).
 * @param string $self_host Lowercased host of home_url() — passed in to avoid
 *                          re-parsing on every iteration in bulk mode.
 * @return array{input:string,url:string,host:string,scheme:string,allowed:bool,code:string,message:string}
 */
function _prolex_check_one_url( $raw, $self_host = '' ) {
    $raw = (string) $raw;
    $url = $raw;
    if ( $url !== '' && strpos( $url, '://' ) === false && stripos( $url, 'mailto:' ) !== 0 ) {
        $url = home_url( $url );
    }
    $host   = (string) wp_parse_url( $url, PHP_URL_HOST );
    $scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
    if ( $self_host === '' ) {
        $self_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
    }

    if ( $host === '' && stripos( $url, 'mailto:' ) !== 0 ) {
        return array(
            'input' => $raw, 'url' => $url, 'host' => '', 'scheme' => $scheme,
            'allowed' => false, 'code' => 'invalid_url',
            'message' => 'URL parse করা যায়নি — host পাওয়া যায়নি।',
        );
    }
    if ( $scheme !== '' && ! in_array( $scheme, array( 'http', 'https', 'mailto' ), true ) ) {
        return array(
            'input' => $raw, 'url' => $url, 'host' => $host, 'scheme' => $scheme,
            'allowed' => false, 'code' => 'invalid_scheme',
            'message' => sprintf( 'শুধু http/https/mailto allowed। পাওয়া গেছে: %s', $scheme ),
        );
    }
    $allowed = function_exists( 'prolex_renew_url_is_allowed' )
        ? prolex_renew_url_is_allowed( $url ) : false;
    if ( ! $allowed ) {
        return array(
            'input' => $raw, 'url' => $url, 'host' => $host, 'scheme' => $scheme,
            'allowed' => false, 'code' => 'blocked_host',
            'message' => sprintf( 'হোস্ট "%s" allowed list-এ নেই।', $host ),
        );
    }
    return array(
        'input' => $raw, 'url' => $url, 'host' => $host, 'scheme' => $scheme,
        'allowed' => true, 'code' => '',
        'message' => ( $host === $self_host ) ? 'নিজের সাইটের হোস্ট — সবসময় allowed।' : 'হোস্ট allowlist-এ মিলেছে।',
    );
}

add_action( 'wp_ajax_prolex_test_renew_url', function () {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'forbidden', 403 );
    }
    check_ajax_referer( 'prolex_test_renew_url' );

    $mode  = isset( $_POST['mode'] )  ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'url';
    $value = isset( $_POST['value'] ) ? trim( (string) wp_unslash( $_POST['value'] ) ) : '';
    if ( $value === '' ) {
        wp_send_json_error( 'empty value', 400 );
    }
    // Hard cap so an oversized paste can't DoS the validator. Bulk mode gets
    // a larger cap (200 URLs × ~2KB each) since it accepts multi-line input
    // and we now process it in server-side batches.
    $max_len = ( 'bulk' === $mode ) ? 409600 : 2048;
    if ( strlen( $value ) > $max_len ) {
        wp_send_json_error( sprintf( 'value too long (max %d)', $max_len ), 400 );
    }

    // Lightweight per-admin rate limit: max 30 AJAX hits in any rolling 60s
    // window. Uses a transient counter keyed by user ID so a heavy bulk run
    // (≤ 8 batches of 25) still fits comfortably, but runaway scripts get
    // throttled instead of timing out admin-ajax.php.
    $rl_key      = 'prolex_renew_test_rl_' . get_current_user_id();
    $rl_exp_key  = $rl_key . '_until';
    $rl_count    = (int) get_transient( $rl_key );
    $rl_until    = (int) get_transient( $rl_exp_key );
    $now         = time();
    if ( $rl_until <= $now ) {
        // Window expired (or first hit) — start a fresh 60s window.
        $rl_count = 0;
        $rl_until = $now + MINUTE_IN_SECONDS;
        set_transient( $rl_exp_key, $rl_until, MINUTE_IN_SECONDS );
    }
    if ( $rl_count >= 30 ) {
        $retry_after = max( 1, $rl_until - $now );
        // Send standard Retry-After header so any HTTP client (incl. devtools) sees it.
        if ( ! headers_sent() ) {
            header( 'Retry-After: ' . $retry_after );
        }
        wp_send_json_success( array(
            'rate_limited' => true,
            'retry_after'  => $retry_after,
            'retry_at'     => $rl_until,                                    // unix seconds (UTC)
            'retry_at_iso' => gmdate( 'c', $rl_until ),                     // ISO-8601 UTC
            'retry_at_local' => wp_date( 'H:i:s', $rl_until ),              // site timezone, HH:MM:SS
            'server_now'   => $now,
            'items'        => array(),
            'total'        => 0,
            'next_offset'  => null,
            'limit'        => 200,
            'truncated'    => false,
            'message'      => sprintf( 'Rate limit: প্রতি মিনিটে ৩০টির বেশি check করা যাবে না। আবার চেষ্টা করুন %d সেকেন্ড পরে।', $retry_after ),
        ) );
    }
    set_transient( $rl_key, $rl_count + 1, $rl_until - $now );

    $self_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

    // Bulk mode: split lines and validate each URL with the same rules as URL mode.
    // Processed in server-side batches (25 per request) so a 200-URL list never
    // exceeds admin-ajax timeouts; the client loops with `offset` until done.
    if ( 'bulk' === $mode ) {
        $lines = preg_split( '/[\r\n]+/', $value );
        $lines = array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
        $limit = 200;
        $truncated = false;
        if ( count( $lines ) > $limit ) {
            $lines = array_slice( $lines, 0, $limit );
            $truncated = true;
        }
        $total      = count( $lines );
        $batch_size = 25;
        $offset     = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0;
        $slice      = array_slice( $lines, $offset, $batch_size );
        $items      = array();
        foreach ( $slice as $line ) {
            if ( strlen( $line ) > 2048 ) {
                $items[] = array(
                    'input'   => mb_substr( $line, 0, 120 ) . '…',
                    'allowed' => false,
                    'code'    => 'too_long',
                    'host'    => '',
                    'scheme'  => '',
                    'url'     => '',
                    'message' => 'URL দৈর্ঘ্য 2048 ছাড়িয়ে গেছে।',
                );
                continue;
            }
            $items[] = _prolex_check_one_url( $line, $self_host );
        }
        $next = ( $offset + $batch_size < $total ) ? ( $offset + $batch_size ) : null;
        wp_send_json_success( array(
            'items'     => $items,
            'total'     => $total,
            'offset'    => $offset,
            'batch'     => count( $items ),
            'next_offset' => $next,
            'truncated' => $truncated,
            'limit'     => $limit,
        ) );
    }

    if ( 'order' === $mode ) {
        // Order mode: resolve as if rendering the My Account page.
        $order_id = (int) $value;
        if ( $order_id <= 0 ) {
            // Allow lookup by order number (admin-assigned).
            $q = new WP_Query( array(
                'post_type'      => 'prolex_order',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_query'     => array( array( 'key' => '_order_no', 'value' => sanitize_text_field( $value ) ) ),
            ) );
            if ( ! empty( $q->posts ) ) { $order_id = (int) $q->posts[0]; }
        }
        if ( $order_id <= 0 || get_post_type( $order_id ) !== 'prolex_order' ) {
            wp_send_json_success( array(
                'allowed' => false,
                'code'    => 'no_order',
                'label'   => 'Order not found',
                'source'  => 'lookup',
                'url'     => '',
                'host'    => '',
                'scheme'  => '',
                'message' => sprintf( 'কোনো prolex_order পাওয়া যায়নি যার ID/order_no = %s', $value ),
            ) );
        }
        $r = function_exists( 'prolex_resolve_renew_url' )
            ? prolex_resolve_renew_url( $order_id )
            : array( 'url' => '', 'error' => 'resolver unavailable', 'code' => 'no_helper' );

        $url    = (string) ( $r['url']   ?? '' );
        $code   = (string) ( $r['code']  ?? ( $url ? '' : 'unknown' ) );
        $err    = (string) ( $r['error'] ?? '' );
        $host   = $url ? (string) wp_parse_url( $url, PHP_URL_HOST ) : '';
        $scheme = $url ? strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) : '';

        // Determine which template source actually fed the resolver.
        $source = 'global default';
        if ( get_post_meta( $order_id, '_renew_url', true ) !== '' ) {
            $source = 'per-order _renew_url meta';
        } else {
            $items = (array) get_post_meta( $order_id, '_po_items', true );
            foreach ( $items as $it ) {
                $pid = is_array( $it ) && ! empty( $it['product_id'] ) ? (int) $it['product_id'] : 0;
                if ( ! $pid && is_array( $it ) && ! empty( $it['id'] ) ) { $pid = (int) $it['id']; }
                if ( $pid && get_post_meta( $pid, '_renew_url', true ) !== '' ) {
                    $source = sprintf( 'per-product _renew_url (product #%d)', $pid );
                    break;
                }
            }
        }

        wp_send_json_success( array(
            'allowed' => ( $url !== '' ),
            'code'    => $code,
            'label'   => $url ? sprintf( 'Allowed (order #%d)', $order_id ) : sprintf( 'Blocked (order #%d)', $order_id ),
            'source'  => $source,
            'url'     => $url,
            'host'    => $host,
            'scheme'  => $scheme,
            'message' => $err,
        ) );
    }

    // URL mode: validate the raw URL directly (no token replacement).
    $url = $value;
    if ( $url !== '' && strpos( $url, '://' ) === false && stripos( $url, 'mailto:' ) !== 0 ) {
        // Treat tokens like {order_no} as a literal so admin can preview templates too.
        $url = home_url( $url );
    }
    $host   = (string) wp_parse_url( $url, PHP_URL_HOST );
    $scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );

    if ( $host === '' && stripos( $url, 'mailto:' ) !== 0 ) {
        wp_send_json_success( array(
            'allowed' => false,
            'code'    => 'invalid_url',
            'label'   => 'Blocked',
            'source'  => 'direct URL test',
            'url'     => $url,
            'host'    => '',
            'scheme'  => $scheme,
            'message' => 'URL parse করা যায়নি — host পাওয়া যায়নি।',
        ) );
    }
    if ( $scheme !== '' && ! in_array( $scheme, array( 'http', 'https', 'mailto' ), true ) ) {
        wp_send_json_success( array(
            'allowed' => false,
            'code'    => 'invalid_scheme',
            'label'   => 'Blocked — unsafe scheme',
            'source'  => 'direct URL test',
            'url'     => $url,
            'host'    => $host,
            'scheme'  => $scheme,
            'message' => sprintf( 'শুধু http/https/mailto allowed। পাওয়া গেছে: %s', $scheme ),
        ) );
    }
    $allowed = function_exists( 'prolex_renew_url_is_allowed' )
        ? prolex_renew_url_is_allowed( $url )
        : false;

    if ( ! $allowed ) {
        wp_send_json_success( array(
            'allowed' => false,
            'code'    => 'blocked_host',
            'label'   => 'Blocked by allowlist',
            'source'  => 'direct URL test',
            'url'     => $url,
            'host'    => $host,
            'scheme'  => $scheme,
            'message' => sprintf( 'হোস্ট "%s" allowed list-এ নেই। নিজের সাইট (%s) সবসময় allowed।', $host, $self_host ),
        ) );
    }

    wp_send_json_success( array(
        'allowed' => true,
        'code'    => '',
        'label'   => 'Allowed',
        'source'  => 'direct URL test',
        'url'     => $url,
        'host'    => $host,
        'scheme'  => $scheme,
        'message' => ( $host === $self_host )
            ? 'নিজের সাইটের হোস্ট — সবসময় allowed।'
            : 'হোস্ট allowlist-এ মিলেছে।',
    ) );
} );

/* -----------------------------------------------------------
 * v1.6.82 — Inline <style> emitter for single-product card colors.
 * Runs on every page (cheap), but only emits non-empty overrides.
 * Loaded after design-tokens.css so these win the cascade.
 * ----------------------------------------------------------- */
add_action( 'wp_head', function () {
    // Only emit on pages that actually render .ps-* cards: single product + any page
    // a child template-part might use. Cheapest scope = always emit (tiny payload).
    $keys = array(
        'ps_card_bg', 'ps_card_text', 'ps_card_border', 'ps_card_muted',
        'ps_problem_accent', 'ps_feature_accent',
        'ps_eyebrow_bg', 'ps_eyebrow_text',
        'ps_price_box_bg', 'ps_price_box_border', 'ps_price_main_color',
        'ps_tier_popular_color',
    );
    $c = array();
    foreach ( $keys as $k ) {
        $v = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( $k, '' ) : '';
        $c[ $k ] = sanitize_hex_color( $v );
        if ( ! $c[ $k ] ) { return; } // bail if any missing (shouldn't happen — defaults filled)
    }

    // Build CSS — high specificity + !important so it beats parent's single-product.css and design-tokens.css.
    $css = '';
    // Generic card surfaces.
    $css .= '.ps-page .ps-problem,.ps-page .ps-feature,.ps-page .ps-tier,.ps-page .ps-step,'
          . '.ps-page .ps-pill,.ps-page .ps-cd,.ps-page .ps-float,.ps-page .ps-hero__caption,'
          . '.ps-page .ps-benefit__icon{'
          . 'background:' . $c['ps_card_bg'] . '!important;'
          . 'color:' . $c['ps_card_text'] . '!important;'
          . 'border-color:' . $c['ps_card_border'] . '!important;}';
    $css .= '.ps-page,.ps-page p,.ps-page li,.ps-page span,.ps-page h1,.ps-page h2,.ps-page h3,.ps-page h4{color:' . $c['ps_card_text'] . ';}';
    $css .= '.ps-page .ps-muted,.ps-page .ps-cd span,.ps-page .ps-hero__desc,.ps-page .ps-head p,'
          . '.ps-page .ps-tier__price s{color:' . $c['ps_card_muted'] . '!important;}';

    // Problem accent (left border + ⚠ icon).
    $css .= '.ps-page .ps-problem{border-left:3px solid ' . $c['ps_problem_accent'] . '!important;}';
    $css .= '.ps-page .ps-problem span{color:' . $c['ps_problem_accent'] . '!important;}';
    $css .= '.ps-page .ps-eyebrow--danger{background:' . self_hex_alpha( $c['ps_problem_accent'], 0.12 ) . '!important;color:' . $c['ps_problem_accent'] . '!important;}';

    // Feature accent (✓ check).
    $css .= '.ps-page .ps-feature{border-left:3px solid ' . $c['ps_feature_accent'] . '!important;}';
    $css .= '.ps-page .ps-check{background:' . self_hex_alpha( $c['ps_feature_accent'], 0.18 ) . '!important;color:' . $c['ps_feature_accent'] . '!important;}';
    $css .= '.ps-page .ps-pill--success{background:' . self_hex_alpha( $c['ps_feature_accent'], 0.14 ) . '!important;color:' . $c['ps_feature_accent'] . '!important;border-color:' . self_hex_alpha( $c['ps_feature_accent'], 0.45 ) . '!important;}';
    $css .= '.ps-page .ps-discount{background:' . self_hex_alpha( $c['ps_feature_accent'], 0.14 ) . '!important;color:' . $c['ps_feature_accent'] . '!important;border-color:' . self_hex_alpha( $c['ps_feature_accent'], 0.40 ) . '!important;}';

    // Eyebrow.
    $css .= '.ps-page .ps-eyebrow{background:' . $c['ps_eyebrow_bg'] . '!important;color:' . $c['ps_eyebrow_text'] . '!important;}';

    // Price box + main price.
    $css .= '.ps-page .ps-price-box{background:' . $c['ps_price_box_bg'] . '!important;border:1px solid ' . $c['ps_price_box_border'] . '!important;color:' . $c['ps_card_text'] . '!important;}';
    $css .= '.ps-page .ps-price-main{background:none!important;color:' . $c['ps_price_main_color'] . '!important;-webkit-text-fill-color:' . $c['ps_price_main_color'] . '!important;-webkit-background-clip:initial!important;background-clip:initial!important;}';

    // Popular pricing tier highlight.
    $css .= '.ps-page .ps-tier--popular{border-color:' . $c['ps_tier_popular_color'] . '!important;background:linear-gradient(180deg,' . self_hex_alpha( $c['ps_tier_popular_color'], 0.08 ) . ',' . $c['ps_card_bg'] . ')!important;}';
    $css .= '.ps-page .ps-tier__badge{background:' . $c['ps_tier_popular_color'] . '!important;color:#fff!important;}';
    $css .= '.ps-page .ps-tier:hover{border-color:' . $c['ps_tier_popular_color'] . '!important;}';

    echo "\n<style id=\"prolex-card-overrides\">" . $css . "</style>\n";
}, 999 );

/**
 * Helper — return rgba() string from a #RRGGBB hex + alpha (0..1).
 * Named with self_ prefix to avoid collision; falls back to the hex if parsing fails.
 */
if ( ! function_exists( 'self_hex_alpha' ) ) {
    function self_hex_alpha( $hex, $alpha = 1.0 ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( strlen( $hex ) !== 6 || ! ctype_xdigit( $hex ) ) {
            return '#' . $hex;
        }
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        $a = max( 0, min( 1, (float) $alpha ) );
        return sprintf( 'rgba(%d,%d,%d,%.3f)', $r, $g, $b, $a );
    }
}

/**
 * v1.6.139 — Hide the left-side "Open ticket" FAB site-wide.
 * (The older rule at line ~2164 lives inside a wp_head callback that
 *  short-circuits with `return;` and never emits, so the parent theme's
 *  ticket button kept rendering on top of WhatsApp. This is a fresh,
 *  dedicated emitter that actually runs.)
 */
add_action( 'wp_head', function () {
    echo "\n<style id=\"prolex-child-hide-ticket-fab\">html body .ph-fab .ph-fab__btn--ticket{display:none !important;}</style>\n";
}, 99 );

/**
 * v1.6.140 — Card layout cleanup:
 *   1. Kill the reserved 2-line `min-height:2.6em` on .ph-card__title that
 *      leaves a visible empty rectangle below short titles (Divi, AffiliateWP,
 *      WPForms Pro, etc.). -webkit-line-clamp:2 still caps long titles at 2
 *      lines — we just stop reserving space when there's nothing to show.
 *   2. Slightly zoom thumbnail images (scale 1.08) so the cream letterbox
 *      bars baked into vendor "box-mockup" source images (PixelYourSite Pro,
 *      AffiliateWP, WPForms Pro) are cropped off. Full-bleed images (Divi /
 *      OceanWP) are still center-anchored, only a couple of pixels trim from
 *      every edge — content stays intact.
 */
add_action( 'wp_head', function () {
    echo "\n<style id=\"prolex-child-card-cleanup\">"
       . "html body .ph-card__title{min-height:0 !important;}"
       . "html body .ph-card__thumb-img{background:#ffffff !important;}"
       . "html body .ph-card__thumb-img img{transform:scale(1.08);transform-origin:center center;transition:transform .25s ease;}"
       . "html body .ph-card:hover .ph-card__thumb-img img{transform:scale(1.12);}"
       . "</style>\n";
}, 99 );

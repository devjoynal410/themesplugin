<?php
/**
 * EPBD AI Bot — Support FAQ Quick Chips
 * Adds quick-reply buttons (Support Hours, Response Times, Weekend/Holiday Rules,
 * Delivery Time, Contact) to the tp-aibot chat widget. Items are fully dynamic
 * via the `epbd_aibot_faq_items` filter or `epbd_aibot_faq_items` option.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function epbd_aibot_faq_defaults() {
    return array(
        array( 'icon' => '🕐', 'label' => 'সাপোর্ট আওয়ার', 'q' => 'তোমাদের সাপোর্ট কখন available? কয়টা থেকে কয়টা?' ),
        array( 'icon' => '⚡', 'label' => 'রেসপন্স টাইম', 'q' => 'মেসেজ দিলে কত সময়ে রিপ্লাই পাবো? WhatsApp আর ইমেইলে কত সময় লাগে?' ),
        array( 'icon' => '🌙', 'label' => 'শুক্রবার / ছুটি', 'q' => 'শুক্রবার বা ঈদের ছুটিতে সাপোর্ট পাওয়া যাবে? holiday rule কী?' ),
        array( 'icon' => '🚚', 'label' => 'ডেলিভারি টাইম', 'q' => 'পেমেন্টের পর কখন ডাউনলোড পাবো? ডেলিভারি কত সময় লাগে?' ),
        array( 'icon' => '📞', 'label' => 'যোগাযোগ', 'q' => 'তোমাদের সাথে কীভাবে যোগাযোগ করব? WhatsApp আর ইমেইল কী?' ),
    );
}

function epbd_aibot_faq_items() {
    $items = get_option( 'epbd_aibot_faq_items', null );
    if ( ! is_array( $items ) || empty( $items ) ) {
        $items = epbd_aibot_faq_defaults();
    }
    return apply_filters( 'epbd_aibot_faq_items', $items );
}

add_action( 'wp_enqueue_scripts', function () {
    if ( ! wp_script_is( 'tp-aibot', 'registered' ) && ! wp_script_is( 'tp-aibot', 'enqueued' ) ) {
        return;
    }
    $base = get_stylesheet_directory_uri();
    wp_enqueue_style(
        'epbd-aibot-faq',
        $base . '/assets/css/aibot-faq.css',
        array( 'tp-aibot' ),
        PROLEX_CHILD_VERSION
    );
    wp_enqueue_script(
        'epbd-aibot-faq',
        $base . '/assets/js/aibot-faq.js',
        array( 'tp-aibot' ),
        PROLEX_CHILD_VERSION,
        true
    );
    // Reply sanitizer (Email line strip) — toggle from Customizer.
    // Default ON; site owner can disable from Appearance → Customize → EPBD Settings.
    $strip_on = (bool) get_theme_mod( 'epbd_aibot_strip_email', true );
    /** Allow programmatic override via filter. */
    $strip_on = (bool) apply_filters( 'epbd_aibot_strip_email_enabled', $strip_on );
    if ( $strip_on ) {
        wp_enqueue_script(
            'epbd-aibot-strip',
            $base . '/assets/js/aibot-strip.js',
            array( 'tp-aibot' ),
            PROLEX_CHILD_VERSION,
            true
        );
        wp_localize_script( 'epbd-aibot-strip', 'EPBD_AIBOT_STRIP', array(
            'enabled'  => true,
            'patterns' => epbd_aibot_strip_patterns(),
        ) );
    }
    wp_localize_script( 'epbd-aibot-faq', 'EPBD_AIBOT_FAQ', array(
        'title' => __( 'দ্রুত প্রশ্ন', 'prolex' ),
        'items' => array_values( epbd_aibot_faq_items() ),
    ) );

    // ─── Fallback style map (v1.7.49) ────────────────────────────────
    // Defensive color contract that survives parent-theme / plugin
    // overrides. CSS is loaded LAST in the chatbot chain (depends on
    // everything else) so it wins the cascade; the JS guard re-applies
    // critical colors via inline !important when a third party mutates
    // our chatbox style attributes at runtime. Both opt-out via filter.
    if ( apply_filters( 'epbd_aibot_fallback_styles_enabled', true ) ) {
        wp_enqueue_style(
            'epbd-aibot-fallback',
            $base . '/assets/css/aibot-fallback.css',
            array( 'epbd-aibot-faq' ),
            PROLEX_CHILD_VERSION
        );
        wp_enqueue_script(
            'epbd-aibot-fallback-guard',
            $base . '/assets/js/aibot-fallback-guard.js',
            array( 'epbd-aibot-faq' ),
            PROLEX_CHILD_VERSION,
            true
        );
    }
}, 30 );

/**
 * Default strip patterns shipped with the theme.
 * Each entry is either:
 *   - a plain substring match (case-insensitive), e.g. "admin@themesplugin.net"
 *   - a JS-style regex literal, e.g. "/^\s*\**\s*(Email|ইমেইল)\b.*@.*$/i"
 * Lines starting with "#" in the Customizer textarea are treated as comments.
 */
function epbd_aibot_strip_default_patterns() {
    return array(
        '/^\s*\**\s*(Email|ইমেইল)\b[\s\S]*admin@themesplugin\.net[\s\S]*$/i',
    );
}

/**
 * Resolve current strip patterns: Customizer textarea -> array of pattern strings.
 * Filterable via `epbd_aibot_strip_patterns`.
 */
function epbd_aibot_strip_patterns() {
    $raw = (string) get_theme_mod( 'epbd_aibot_strip_patterns_text', '' );
    $out = array();
    if ( $raw !== '' ) {
        $lines = preg_split( '/\r\n|\r|\n/', $raw );
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( $line === '' || $line[0] === '#' ) continue;
            // Drop lines that fail validation so a bad regex can never reach JS.
            if ( epbd_aibot_validate_pattern( $line ) === true ) {
                $out[] = $line;
            }
        }
    }
    if ( empty( $out ) ) {
        $out = epbd_aibot_strip_default_patterns();
    }
    /** Filter: array of pattern strings (plain or /regex/flags). */
    $out = apply_filters( 'epbd_aibot_strip_patterns', $out );
    return array_values( array_filter( array_map( 'strval', (array) $out ), 'strlen' ) );
}

/**
 * Validate a single strip pattern.
 * Returns true if valid, or a translated error string if invalid.
 *
 * Rules:
 *   - Max 500 chars per line.
 *   - Plain text → always valid (after length check).
 *   - /body/flags → flags must be subset of "gimsuy" (JS-compatible).
 *   - /body/flags → body must compile as PCRE (delimited with ~, escaped).
 */
function epbd_aibot_validate_pattern( $line ) {
    $line = (string) $line;
    if ( strlen( $line ) > 500 ) {
        return __( '৫০০ ক্যারেক্টারের বেশি — ছোট করুন।', 'prolex' );
    }
    if ( ! preg_match( '#^/(.+)/([a-z]*)$#i', $line, $m ) ) {
        // Plain substring → always OK at this length.
        return true;
    }
    $body  = $m[1];
    $flags = $m[2];
    if ( $flags !== '' && preg_match( '/[^gimsuy]/', $flags ) ) {
        return sprintf(
            /* translators: %s = invalid flags */
            __( 'অননুমোদিত regex flag: "%s" — শুধু g i m s u y allowed।', 'prolex' ),
            esc_html( $flags )
        );
    }
    // Strip JS-only "g" for PCRE compile test (PCRE has no global flag).
    $pcre_flags = str_replace( 'g', '', $flags );
    // Escape ~ inside body since we delimit with ~.
    $pcre = '~' . str_replace( '~', '\~', $body ) . '~' . $pcre_flags;
    // Suppress warnings; preg_match returns false on compile error.
    $prev = error_reporting( 0 );
    $ok   = @preg_match( $pcre, '' );
    error_reporting( $prev );
    if ( $ok === false ) {
        return __( 'অবৈধ regex — syntax ভুল আছে।', 'prolex' );
    }
    return true;
}

/**
 * Sanitize the textarea: keep ALL lines as-typed so the user can fix them,
 * but enforce hard caps (line count, total length).
 */
function epbd_aibot_sanitize_patterns_text( $value ) {
    $value = (string) $value;
    if ( strlen( $value ) > 20000 ) {
        $value = substr( $value, 0, 20000 );
    }
    $lines = preg_split( '/\r\n|\r|\n/', $value );
    if ( count( $lines ) > 200 ) {
        $lines = array_slice( $lines, 0, 200 );
    }
    // Trim each line; collapse to LF.
    $lines = array_map( function ( $l ) { return rtrim( $l, "\r\n\t " ); }, $lines );
    return implode( "\n", $lines );
}

/**
 * Customizer live validation: surface inline errors for bad regex lines.
 * Empty lines / comments / valid lines are silently accepted.
 */
function epbd_aibot_validate_patterns_text( $validity, $value ) {
    $value = (string) $value;
    if ( $value === '' ) return $validity;
    $lines = preg_split( '/\r\n|\r|\n/', $value );
    if ( count( $lines ) > 200 ) {
        $validity->add( 'too_many_lines', __( '২০০ লাইনের বেশি দেওয়া যাবে না।', 'prolex' ) );
    }
    $errors = array();
    foreach ( $lines as $i => $line ) {
        $line = trim( $line );
        if ( $line === '' || $line[0] === '#' ) continue;
        $check = epbd_aibot_validate_pattern( $line );
        if ( $check !== true ) {
            $errors[] = sprintf( __( 'লাইন %1$d: %2$s', 'prolex' ), $i + 1, $check );
            if ( count( $errors ) >= 5 ) break; // cap so the panel stays readable
        }
    }
    if ( $errors ) {
        $validity->add( 'invalid_pattern', implode( ' · ', $errors ) );
    }
    return $validity;
}

/**
 * Customizer control: enable/disable AI chatbot reply email-line stripping.
 * Default ON (matches v1.7.43 behavior).
 */
add_action( 'customize_register', function ( $wp_customize ) {
    $section = 'epbd_aibot_settings';
    if ( ! $wp_customize->get_section( $section ) ) {
        $wp_customize->add_section( $section, array(
            'title'    => __( '🤖 EPBD AI Chatbot', 'prolex' ),
            'priority' => 165,
        ) );
    }
    $wp_customize->add_setting( 'epbd_aibot_strip_email', array(
        'default'           => true,
        'type'              => 'theme_mod',
        'sanitize_callback' => 'rest_sanitize_boolean',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'epbd_aibot_strip_email', array(
        'label'       => __( 'রিপ্লাই থেকে "Email (admin@…)" লাইন স্ট্রিপ', 'prolex' ),
        'description' => __( 'On থাকলে চ্যাটবট রিপ্লাই থেকে সাপোর্ট ইমেইল লাইনটি ক্লায়েন্ট-সাইডে রিমুভ হবে। Off করলে আবার দেখাবে।', 'prolex' ),
        'section'     => $section,
        'type'        => 'checkbox',
    ) );

    // Custom strip patterns (one per line).
    $default_text = implode( "\n", epbd_aibot_strip_default_patterns() );
    $wp_customize->add_setting( 'epbd_aibot_strip_patterns_text', array(
        'default'           => '',
        'type'              => 'theme_mod',
        'sanitize_callback' => 'epbd_aibot_sanitize_patterns_text',
        'validate_callback' => 'epbd_aibot_validate_patterns_text',
        'transport'         => 'refresh',
    ) );
    $wp_customize->add_control( 'epbd_aibot_strip_patterns_text', array(
        'label'       => __( 'স্ট্রিপ প্যাটার্ন (প্রতি লাইনে একটি)', 'prolex' ),
        'description' => __(
            'প্রতিটি লাইনে একটি প্যাটার্ন দিন। দুটি ফরম্যাট সাপোর্ট করে: '
            . '(1) সাধারণ টেক্সট — case-insensitive substring match (যেমন: admin@themesplugin.net)। '
            . '(2) JS regex লিটারেল — /pattern/flags (যেমন: /^\\s*\\**\\s*(Email|ইমেইল)\\b.*@.*$/i)। '
            . '"#" দিয়ে শুরু হলে comment হিসেবে গণ্য। '
            . 'কোনো লাইন (li / p / টেক্সট) প্যাটার্নে ম্যাচ করলে সেটি chatbot reply থেকে সরে যাবে। '
            . 'অবৈধ regex লাইন save-এর সময় inline error দেখাবে এবং save হবে না (chatbot rendering safe থাকবে)। '
            . 'Save হয়ে গেলেও runtime-এ invalid pattern auto-skip হয়। '
            . 'অনুমোদিত flags: g i m s u y। সর্বোচ্চ ২০০ লাইন, প্রতি লাইনে ৫০০ ক্যারেক্টার। '
            . 'খালি রাখলে নিচের ডিফল্ট প্যাটার্ন ব্যবহার হবে:',
            'prolex'
        ) . '<br><code>' . esc_html( $default_text ) . '</code>',
        'section'     => $section,
        'type'        => 'textarea',
        'input_attrs' => array(
            'rows'        => 8,
            'placeholder' => $default_text,
            'style'       => 'font-family:monospace;font-size:12px;line-height:1.5;',
        ),
    ) );
} );

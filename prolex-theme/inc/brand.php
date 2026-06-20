<?php
/**
 * Brand assets — admin-configurable logo, name, URL.
 *
 * Settings live in WP options (managed from Appearance → Brand Settings):
 *   prolex_brand_logo  (string URL)
 *   prolex_brand_name  (string)
 *   prolex_brand_url   (string URL)
 *
 * Defaults fall back to the bundled themesplugin.net brand.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Defaults (used when option is empty) ---------- */
if ( ! defined( 'PROLEX_BRAND_LOGO_DEFAULT' ) ) {
    // v3.10.8 — Default to the 160px variant. The 512px master is still
    // shipped and served via srcset 2x for retina screens. Saves ~35 KiB
    // of LCP-blocking transfer on mobile (image is displayed at 77×77).
    define( 'PROLEX_BRAND_LOGO_DEFAULT', PROLEX_URI . '/assets/images/brand-mark-160.png' );
}
if ( ! defined( 'PROLEX_BRAND_LOGO_DEFAULT_2X' ) ) {
    define( 'PROLEX_BRAND_LOGO_DEFAULT_2X', PROLEX_URI . '/assets/images/brand-mark-320.png' );
}
if ( ! defined( 'PROLEX_BRAND_NAME_DEFAULT' ) ) {
    define( 'PROLEX_BRAND_NAME_DEFAULT', 'Themes Plugin' );
}
if ( ! defined( 'PROLEX_BRAND_URL_DEFAULT' ) ) {
    define( 'PROLEX_BRAND_URL_DEFAULT', 'https://themesplugin.net/' );
}

/* ---------- Getters (read option, fall back to default) ---------- */
function prolex_brand_logo() {
    $v = trim( (string) get_option( 'prolex_brand_logo', '' ) );
    $url = $v !== '' ? $v : PROLEX_BRAND_LOGO_DEFAULT;
    return prolex_brand_cachebust( $url );
}

/**
 * Append ?v=<timestamp> so the browser refetches the logo/favicon as soon
 * as the brand is updated. Skips data: URIs and URLs that already carry a v=.
 */
function prolex_brand_cachebust( $url ) {
    if ( ! $url || strpos( $url, 'data:' ) === 0 ) { return $url; }
    $ver = (int) get_option( 'prolex_brand_updated_at', 0 );
    if ( ! $ver ) { return $url; }
    return add_query_arg( 'v', $ver, $url );
}
function prolex_brand_name() {
    $v = trim( (string) get_option( 'prolex_brand_name', '' ) );
    if ( preg_match( '/^theme\s*plugin$/i', $v ) || preg_match( '/^themesplugin$/i', $v ) ) {
        return PROLEX_BRAND_NAME_DEFAULT;
    }
    return $v !== '' ? $v : PROLEX_BRAND_NAME_DEFAULT;
}
function prolex_brand_url() {
    $v = trim( (string) get_option( 'prolex_brand_url', '' ) );
    return $v !== '' ? $v : PROLEX_BRAND_URL_DEFAULT;
}

/* Back-compat constants — defined late so other code keeps working. */
add_action( 'after_setup_theme', function() {
    if ( ! defined( 'PROLEX_BRAND_LOGO' ) ) { define( 'PROLEX_BRAND_LOGO', prolex_brand_logo() ); }
    if ( ! defined( 'PROLEX_BRAND_NAME' ) ) { define( 'PROLEX_BRAND_NAME', prolex_brand_name() ); }
    if ( ! defined( 'PROLEX_BRAND_URL' ) )  { define( 'PROLEX_BRAND_URL',  prolex_brand_url()  ); }
}, 1 );

/* Auto-bump brand cache-buster when theme version changes (so a new
 * bundled brand-mark.png replaces the old cached one in every browser). */
add_action( 'init', function () {
    $seen = (string) get_option( 'prolex_brand_seen_version', '' );
    if ( $seen !== PROLEX_VERSION ) {
        update_option( 'prolex_brand_updated_at', time(), false );
        update_option( 'prolex_brand_seen_version', PROLEX_VERSION, false );
    }
}, 5 );

/* ---------- 1) Login screen logo ---------- */
add_action( 'login_enqueue_scripts', 'prolex_brand_login_logo' );
function prolex_brand_login_logo() {
    $logo = esc_url( prolex_brand_logo() );
    echo "<style>
        #login h1 a, .login h1 a {
            background-image: url('{$logo}') !important;
            background-size: contain !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
            width: 96px !important;
            height: 96px !important;
            background-color: transparent !important;
            border-radius: 16px;
        }
        body.login { background:#fafafa; }
        .login form { border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,.06); }
        .login #login_error, .login .message { border-left-color:#0f172a; }
        .wp-core-ui .button-primary { background:#0f172a; border-color:#0f172a; }
        .wp-core-ui .button-primary:hover { background:#1e293b; border-color:#1e293b; }
    </style>";
}
add_filter( 'login_headerurl',  function() { return prolex_brand_url(); } );
add_filter( 'login_headertext', function() { return prolex_brand_name(); } );

/* ---------- 2) Admin bar brand mark ---------- */
add_action( 'admin_bar_menu', 'prolex_brand_admin_bar', 35 );
function prolex_brand_admin_bar( $wp_admin_bar ) {
    if ( ! is_admin_bar_showing() ) { return; }
    // Clean up older duplicate node if it exists from previous versions.
    $wp_admin_bar->remove_node( 'prolex-brand' );
    // Override the default WP "site-name" node instead of adding a second one,
    // so the admin bar shows only ONE branded entry.
    $existing = $wp_admin_bar->get_node( 'site-name' );
    $wp_admin_bar->add_node( array(
        'id'     => 'site-name',
        'parent' => $existing ? $existing->parent : false,
        'title'  => '<img src="' . esc_url( prolex_brand_logo() ) . '" alt="" style="height:20px;width:20px;border-radius:4px;vertical-align:middle;margin-right:6px"> ' . esc_html( prolex_brand_name() ),
        'href'   => admin_url( 'themes.php?page=prolex-theme-updates' ),
        'meta'   => array( 'title' => __( 'Theme Updates dashboard', 'prolex' ) ),
    ) );
}

/* ---------- 3) Favicon fallback (only if no Customizer Site Icon set) ---------- */
add_action( 'wp_head', 'prolex_brand_favicon_fallback', 5 );
function prolex_brand_favicon_fallback() {
    if ( has_site_icon() ) { return; }
    $logo = esc_url( prolex_brand_logo() );
    echo "\n<link rel='icon' type='image/png' href='{$logo}'>\n";
    echo "<link rel='apple-touch-icon' href='{$logo}'>\n";
}

/* Also push a cache-busted favicon into the WP admin so it refreshes there. */
add_action( 'admin_head', 'prolex_brand_admin_favicon', 5 );
function prolex_brand_admin_favicon() {
    if ( has_site_icon() ) { return; }
    $logo = esc_url( prolex_brand_logo() );
    echo "\n<link rel='icon' type='image/png' href='{$logo}'>\n";
}

/* ---------- 4) Admin dashboard heading helper ---------- */
function prolex_brand_header_html( $subtitle = '' ) {
    $html = '<div style="display:flex;align-items:center;gap:14px;padding:14px 18px;background:#0f172a;border-radius:10px;margin:14px 0 22px">';
    $html .= '<img src="' . esc_url( prolex_brand_logo() ) . '" alt="' . esc_attr( prolex_brand_name() ) . '" style="height:42px;width:42px;border-radius:8px;background:#fff;padding:3px">';
    $html .= '<div><div style="color:#fff;font-size:16px;font-weight:600;line-height:1.2">' . esc_html( prolex_brand_name() ) . '</div>';
    if ( $subtitle ) {
        $html .= '<div style="color:#94a3b8;font-size:12px;margin-top:2px">' . esc_html( $subtitle ) . '</div>';
    }
    $html .= '</div></div>';
    return $html;
}

/* ---------- 5) HTML emails with brand header ---------- */
add_filter( 'wp_mail_content_type', 'prolex_brand_mail_content_type', 10 );
function prolex_brand_mail_content_type( $type ) {
    if ( defined( 'PROLEX_SENDING_HTML_MAIL' ) && PROLEX_SENDING_HTML_MAIL ) {
        return 'text/html';
    }
    return $type;
}

function prolex_brand_email_html( $title, $plain_body ) {
    $logo  = esc_url( prolex_brand_logo() );
    $brand = esc_html( prolex_brand_name() );
    $url   = esc_url( prolex_brand_url() );
    $body  = nl2br( esc_html( $plain_body ) );
    return '<!doctype html><html><body style="margin:0;background:#f1f5f9;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#0f172a">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="600" style="max-width:600px;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.04)">'
        . '<tr><td style="background:#0f172a;padding:18px 24px">'
        .   '<a href="' . $url . '" style="display:inline-flex;align-items:center;gap:10px;text-decoration:none">'
        .     '<img src="' . $logo . '" alt="' . $brand . '" width="36" height="36" style="border-radius:8px;background:#fff;padding:3px;display:block">'
        .     '<span style="color:#fff;font-size:16px;font-weight:600">' . $brand . '</span>'
        .   '</a>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 26px">'
        .   '<h2 style="margin:0 0 14px;font-size:18px;color:#0f172a">' . esc_html( $title ) . '</h2>'
        .   '<div style="font-size:14px;line-height:1.6;color:#334155">' . $body . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:14px 26px;background:#f8fafc;color:#64748b;font-size:12px;border-top:1px solid #e2e8f0">'
        .   $brand . ' &middot; <a href="' . $url . '" style="color:#0f172a">' . esc_html( wp_parse_url( prolex_brand_url(), PHP_URL_HOST ) ) . '</a>'
        . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

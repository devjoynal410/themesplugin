<?php
/**
 * EPBD AI Bot — Brand Logo + Live Human (WhatsApp) Handoff
 *
 * - Overrides the tp-aibot floating launcher icon with the brand logo
 *   chosen in Appearance → EPBD Settings → Header → "Chat Launcher Logo".
 * - Injects a "Talk to a human" button inside the chat panel that opens
 *   WhatsApp with a pre-filled message. All copy, number and toggle are
 *   admin-controlled — no hardcoded values.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_enqueue_scripts', function () {
    if ( ! wp_script_is( 'tp-aibot', 'registered' ) && ! wp_script_is( 'tp-aibot', 'enqueued' ) ) {
        return;
    }
    if ( ! function_exists( 'prolex_child_get' ) ) return;

    // Brand logo override (option → site logo → none)
    $logo_id  = (int) prolex_child_get( 'chat_brand_logo_id', 0 );
    $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
    if ( ! $logo_url ) {
        $site_logo_id = (int) prolex_child_get( 'logo_id', 0 );
        if ( $site_logo_id ) {
            $logo_url = wp_get_attachment_image_url( $site_logo_id, 'medium' );
        }
    }

    // Handoff
    $handoff_on = (int) prolex_child_get( 'chat_human_handoff', 1 );
    $wa_number  = preg_replace( '/[^0-9]/', '', (string) prolex_child_get( 'chat_handoff_number', '' ) );
    if ( $wa_number === '' ) {
        $wa_number = preg_replace( '/[^0-9]/', '', (string) prolex_child_get( 'header_whatsapp', '' ) );
    }
    $label   = (string) prolex_child_get( 'chat_handoff_label', '👤 মানুষের সাথে কথা বলুন (WhatsApp)' );
    $prefill = (string) prolex_child_get( 'chat_handoff_prefill', '' );

    $data = array(
        'brand_logo'   => $logo_url ? esc_url_raw( $logo_url ) : '',
        'handoff_on'   => 0, // disabled site-wide per owner
        'wa_number'    => $wa_number,
        'label'        => $label,
        'prefill'      => $prefill,
    );

    $base = get_stylesheet_directory_uri();
    wp_enqueue_style(
        'epbd-aibot-branding',
        $base . '/assets/css/aibot-branding.css',
        array( 'tp-aibot' ),
        PROLEX_CHILD_VERSION
    );
    // FAB stack: ensure AI bot, floating cart, scroll-top, WhatsApp don't overlap
    wp_enqueue_style(
        'epbd-fab-stack',
        $base . '/assets/css/fab-stack.css',
        array( 'epbd-aibot-branding' ),
        PROLEX_CHILD_VERSION
    );
    wp_enqueue_script(
        'epbd-aibot-branding',
        $base . '/assets/js/aibot-branding.js',
        array( 'tp-aibot' ),
        PROLEX_CHILD_VERSION,
        true
    );
    wp_localize_script( 'epbd-aibot-branding', 'EPBD_AIBOT_BRAND', $data );
    // v1.7.52 — Mobile CTA collision yield: on small screens slides
    // the FAB out of the way when an in-content WhatsApp / Add-to-Cart
    // button overlaps it, so the content CTA stays tappable.
    if ( apply_filters( 'epbd_aibot_cta_collision_enabled', true ) ) {
        wp_enqueue_script(
            'epbd-aibot-cta-collision',
            $base . '/assets/js/aibot-cta-collision.js',
            array( 'epbd-aibot-branding' ),
            PROLEX_CHILD_VERSION,
            true
        );
    }
}, 25 );

/**
 * Override TP_AIBOT.brand_logo before the widget script boots so the launcher
 * paints with the right image on first render (no flicker).
 */
add_action( 'wp_print_footer_scripts', function () {
    if ( ! function_exists( 'prolex_child_get' ) ) return;
    $logo_id  = (int) prolex_child_get( 'chat_brand_logo_id', 0 );
    $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
    if ( ! $logo_url ) {
        $site_logo_id = (int) prolex_child_get( 'logo_id', 0 );
        if ( $site_logo_id ) {
            $logo_url = wp_get_attachment_image_url( $site_logo_id, 'medium' );
        }
    }
    if ( ! $logo_url ) return;
    ?>
    <script id="epbd-aibot-brand-preboot">
    (function(){
      try { if (window.TP_AIBOT) { window.TP_AIBOT.brand_logo = <?php echo wp_json_encode( esc_url_raw( $logo_url ) ); ?>; } } catch(e){}
    })();
    </script>
    <?php
}, 9 );

<?php
/**
 * Themes Plugin Quick Add via URL parameter.
 *
 * Usage: link to any page with ?quick_add=PRODUCT_ID (optionally
 * &quick_add_qty=2 and &quick_add_variation=ID for variable products).
 *
 * Flow:
 *   1) template_redirect intercepts the param early (before output)
 *   2) Adds product to WooCommerce cart server-side
 *   3) Stashes a one-shot flash payload in session for the toast
 *   4) Redirects to current URL minus the quick_add params (so refresh
 *      doesn't re-add)
 *   5) On next page load, prints a tiny inline script that renders a
 *      toast and triggers wc_fragment_refresh so the header mini-cart
 *      counter updates without a hard reload
 *
 * Safe by design:
 *   - Only acts on published, purchasable products
 *   - Respects WC stock & validation
 *   - Skips when WooCommerce is inactive
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle ?quick_add=<id> on every front-end request.
 */
add_action( 'template_redirect', function () {
    if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
        return;
    }
    if ( empty( $_GET['quick_add'] ) ) {
        return;
    }
    if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
        return;
    }

    $product_id   = absint( wp_unslash( $_GET['quick_add'] ) );
    $quantity     = isset( $_GET['quick_add_qty'] ) ? max( 1, absint( wp_unslash( $_GET['quick_add_qty'] ) ) ) : 1;
    $variation_id = isset( $_GET['quick_add_variation'] ) ? absint( wp_unslash( $_GET['quick_add_variation'] ) ) : 0;

    $clean_url = remove_query_arg( array( 'quick_add', 'quick_add_qty', 'quick_add_variation' ) );

    if ( ! $product_id ) {
        wp_safe_redirect( $clean_url );
        exit;
    }

    $product = wc_get_product( $product_id );
    if ( ! $product || 'publish' !== get_post_status( $product_id ) || ! $product->is_purchasable() ) {
        prolex_quick_add_flash( array(
            'type'    => 'error',
            'message' => __( 'এই প্রোডাক্টটি এই মুহূর্তে কার্টে যোগ করা যাচ্ছে না।', 'prolex' ),
        ) );
        wp_safe_redirect( $clean_url );
        exit;
    }

    $added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id );

    if ( $added ) {
        prolex_quick_add_flash( array(
            'type'     => 'success',
            'message'  => sprintf(
                /* translators: 1: quantity, 2: product name */
                __( '%1$d × %2$s কার্টে যোগ হয়েছে।', 'prolex' ),
                $quantity,
                wp_strip_all_tags( $product->get_name() )
            ),
            'product'  => wp_strip_all_tags( $product->get_name() ),
            'quantity' => $quantity,
        ) );
    } else {
        // Pull the most recent WC notice (e.g. out-of-stock).
        $notice_msg = '';
        if ( function_exists( 'wc_get_notices' ) ) {
            $notices = wc_get_notices( 'error' );
            if ( ! empty( $notices ) ) {
                $first      = reset( $notices );
                $notice_msg = is_array( $first ) && isset( $first['notice'] ) ? wp_strip_all_tags( $first['notice'] ) : '';
                wc_clear_notices();
            }
        }
        prolex_quick_add_flash( array(
            'type'    => 'error',
            'message' => $notice_msg ? $notice_msg : __( 'প্রোডাক্টটি কার্টে যোগ করা যায়নি।', 'prolex' ),
        ) );
    }

    wp_safe_redirect( $clean_url );
    exit;
}, 5 );

/**
 * Store a one-shot flash payload for the next page load.
 *
 * Uses WC session when available (survives the redirect), falls back to
 * a short-lived transient keyed to the visitor's session cookie.
 */
function prolex_quick_add_flash( array $payload ) {
    if ( function_exists( 'WC' ) && WC()->session ) {
        WC()->session->set( 'prolex_quick_add_flash', $payload );
        return;
    }
    $key = 'prolex_qa_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
    set_transient( $key, $payload, 60 );
}

/**
 * Read & clear the flash payload.
 */
function prolex_quick_add_consume_flash() {
    if ( function_exists( 'WC' ) && WC()->session ) {
        $payload = WC()->session->get( 'prolex_quick_add_flash' );
        if ( $payload ) {
            WC()->session->set( 'prolex_quick_add_flash', null );
            return $payload;
        }
        return null;
    }
    $key     = 'prolex_qa_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
    $payload = get_transient( $key );
    if ( $payload ) {
        delete_transient( $key );
        return $payload;
    }
    return null;
}

/**
 * On the page following a Quick Add, emit a self-contained toast +
 * trigger wc_fragment_refresh so the header cart counter updates.
 */
add_action( 'wp_footer', function () {
    $flash = prolex_quick_add_consume_flash();
    if ( ! $flash || empty( $flash['message'] ) ) {
        return;
    }
    $type    = isset( $flash['type'] ) && 'error' === $flash['type'] ? 'error' : 'success';
    $message = wp_strip_all_tags( (string) $flash['message'] );
    ?>
    <style id="prolex-quick-add-toast-css">
        #prolex-qa-toast{position:fixed;z-index:99999;left:50%;bottom:32px;transform:translateX(-50%) translateY(20px);
            min-width:280px;max-width:92vw;padding:14px 20px;border-radius:14px;
            font:600 14.5px/1.4 "Hind Siliguri","Inter",system-ui,sans-serif;color:#fff;
            background:linear-gradient(135deg,#16a34a 0%,#15803d 100%);
            box-shadow:0 18px 40px -10px rgba(22,163,74,.45),0 4px 12px rgba(0,0,0,.12);
            display:flex;align-items:center;gap:12px;opacity:0;transition:opacity .25s ease,transform .35s cubic-bezier(.2,.9,.3,1.2);}
        #prolex-qa-toast.is-error{background:linear-gradient(135deg,#dc2626 0%,#991b1b 100%);
            box-shadow:0 18px 40px -10px rgba(220,38,38,.45),0 4px 12px rgba(0,0,0,.12);}
        #prolex-qa-toast.is-show{opacity:1;transform:translateX(-50%) translateY(0);}
        #prolex-qa-toast .qa-ico{flex:0 0 auto;width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;
            background:rgba(255,255,255,.18);border-radius:50%;font-size:13px;}
        @media (max-width:480px){#prolex-qa-toast{left:12px;right:12px;transform:translateY(20px);min-width:0;}
            #prolex-qa-toast.is-show{transform:translateY(0);}}
    </style>
    <div id="prolex-qa-toast" role="status" aria-live="polite" class="<?php echo 'error' === $type ? 'is-error' : ''; ?>">
        <span class="qa-ico" aria-hidden="true"><?php echo 'error' === $type ? '!' : '✓'; ?></span>
        <span class="qa-msg"><?php echo esc_html( $message ); ?></span>
    </div>
    <script>
    (function(){
        var el = document.getElementById('prolex-qa-toast');
        if (!el) return;
        requestAnimationFrame(function(){ el.classList.add('is-show'); });
        setTimeout(function(){
            el.classList.remove('is-show');
            setTimeout(function(){ if (el && el.parentNode) el.parentNode.removeChild(el); }, 350);
        }, 3800);
        // Refresh header cart fragments so the counter updates instantly.
        try {
            if (window.jQuery) {
                jQuery(document.body).trigger('wc_fragment_refresh');
                jQuery(document.body).trigger('added_to_cart');
                jQuery(document.body).trigger('updated_cart_totals');
            }
        } catch(e){}
    })();
    </script>
    <?php
}, 99 );

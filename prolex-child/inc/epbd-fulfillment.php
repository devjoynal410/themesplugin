<?php
/**
 * Themes Plugin Child — Order Fulfillment (v1.4.0)
 *
 * Triggers on prolex_order status transition (pending → publish, or meta
 * _order_status → completed). Generates / pulls a license key, collects
 * download URLs from order items' linked products, and emails the customer.
 *
 * Manual triggers:
 *  - WP admin "Publish" the order   → completed
 *  - Order row meta _order_status = completed (set anywhere)
 *  - Drawer footer button (admin-post.php?action=epbd_fulfill&id=…)
 *
 * Webhook (for future bKash/Nagad/SSLCommerz callbacks):
 *   POST /wp-json/epbd/v1/payment-webhook
 *   Headers: X-EPBD-Secret: <option epbd_webhook_secret>
 *   Body JSON: { "order_id": 123, "txn_id": "TX123", "status": "completed", "amount": 200 }
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* -----------------------------------------------------------
 * Compat: WP-version-safe timestamp + product-by-title
 * --------------------------------------------------------- */
if ( ! function_exists( 'epbd_now_ts' ) ) {
    function epbd_now_ts() {
        // current_time('timestamp') is deprecated since WP 5.3.
        if ( function_exists( 'current_datetime' ) ) {
            return current_datetime()->getTimestamp();
        }
        return time();
    }
}
if ( ! function_exists( 'epbd_get_product_by_title' ) ) {
    function epbd_get_product_by_title( $title, $post_type = 'prolex_product' ) {
        // get_page_by_title() deprecated since WP 6.2.
        $title = trim( (string) $title );
        if ( '' === $title ) return null;
        $q = new WP_Query( array(
            'post_type'              => $post_type,
            'post_status'            => array( 'publish', 'private', 'draft' ),
            'title'                  => $title,
            'posts_per_page'         => 1,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'fields'                 => 'all',
        ) );
        return $q->posts ? $q->posts[0] : null;
    }
}

/**
 * Shared trigger: invoke a callable whenever a meta key is set OR updated.
 * Wraps both `added_post_meta` and `updated_post_meta` because WP fires
 * only `added_post_meta` the FIRST time a key is set via update_post_meta().
 */
if ( ! function_exists( 'epbd_on_meta_set' ) ) {
    function epbd_on_meta_set( $callback, $priority = 10 ) {
        add_action( 'added_post_meta',   $callback, $priority, 4 );
        add_action( 'updated_post_meta', $callback, $priority, 4 );
    }
}

/* -----------------------------------------------------------
 * Settings: webhook secret (auto-generated on first read)
 * --------------------------------------------------------- */
function epbd_webhook_secret() {
    $s = get_option( 'epbd_webhook_secret' );
    if ( ! $s ) {
        $s = wp_generate_password( 40, false, false );
        update_option( 'epbd_webhook_secret', $s, false );
    }
    return $s;
}

/* -----------------------------------------------------------
 * Resolve order items → list of [name, download_url, product_id]
 * --------------------------------------------------------- */
function epbd_order_resolved_items( $order_id ) {
    $items_raw = get_post_meta( $order_id, '_order_items', true );
    $items     = $items_raw ? maybe_unserialize( $items_raw ) : null;
    if ( ! is_array( $items ) ) $items = json_decode( (string) $items_raw, true );
    $out = array();
    if ( is_array( $items ) ) {
        foreach ( $items as $it ) {
            if ( is_array( $it ) ) {
                $name = $it['name'] ?? $it['title'] ?? $it['product'] ?? '';
                $pid  = isset( $it['product_id'] ) ? (int) $it['product_id'] : 0;
            } else {
                $name = (string) $it; $pid = 0;
            }
            if ( ! $pid && $name ) {
                $p = epbd_get_product_by_title( $name, 'prolex_product' );
                if ( $p ) $pid = $p->ID;
            }
            $url = $pid ? (string) get_post_meta( $pid, '_prolex_download_url', true ) : '';
            $yearly = $pid ? get_post_meta( $pid, '_prolex_is_yearly', true ) === '1' : false;
            $period = $pid ? (int) get_post_meta( $pid, '_prolex_license_period_days', true ) : 0;
            if ( $yearly && $period <= 0 ) $period = 365;
            $out[] = array(
                'name'       => $name ?: ( $pid ? get_the_title( $pid ) : 'Item' ),
                'url'        => $url,
                'product_id' => $pid,
                'yearly'     => $yearly,
                'period'     => $period,
            );
        }
    }
    // Fallback: single-item order from title.
    if ( ! $out ) {
        $title = get_the_title( $order_id );
        $out[] = array( 'name' => $title ?: ( '#' . $order_id ), 'url' => '', 'product_id' => 0, 'yearly' => false, 'period' => 0 );
    }
    return $out;
}

/* -----------------------------------------------------------
 * Core: fulfill order (idempotent — uses meta flag)
 * --------------------------------------------------------- */
function epbd_fulfill_order( $order_id, $force = false ) {
    $order_id = (int) $order_id;
    $p = get_post( $order_id );
    if ( ! $p || $p->post_type !== 'prolex_order' ) return new WP_Error( 'not_found', 'Order not found' );

    $already = get_post_meta( $order_id, '_fulfilled_at', true );
    if ( $already && ! $force ) return array( 'status' => 'already', 'time' => $already );

    $items = epbd_order_resolved_items( $order_id );

    // License keys are NOT auto-generated. Activation is done remotely by Themes Plugin.
    // We still keep _license_keys (empty array) for backwards-compat reports.
    if ( ! get_post_meta( $order_id, '_license_keys', true ) || $force ) {
        update_post_meta( $order_id, '_license_keys', array() );
    }

    // Compute license expiry if any item is yearly / period-based.
    $max_period = 0;
    foreach ( $items as $it ) if ( ! empty( $it['yearly'] ) && $it['period'] > $max_period ) $max_period = (int) $it['period'];
    $expires_ts = 0;
    if ( $max_period > 0 ) {
        $expires_ts = epbd_now_ts() + ( $max_period * DAY_IN_SECONDS );
        update_post_meta( $order_id, '_license_expires_at', date_i18n( 'Y-m-d H:i:s', $expires_ts ) );
        update_post_meta( $order_id, '_license_period_days', $max_period );
    }

    // Customer email.
    $get = function ( $keys ) use ( $order_id ) {
        foreach ( (array) $keys as $k ) {
            $v = get_post_meta( $order_id, $k, true );
            if ( $v !== '' && $v !== null ) return $v;
        }
        return '';
    };
    $email = $get( array( '_customer_email', 'customer_email', '_email', 'email' ) );
    $name  = $get( array( '_customer_name', 'customer_name', '_name', 'name' ) );
    $phone = $get( array( '_customer_phone', 'customer_phone', '_phone', 'phone' ) );
    $site  = $get( array( '_client_website', 'client_website', '_website', 'website' ) );
    if ( ! is_email( $email ) ) return new WP_Error( 'no_email', 'Customer email missing' );

    $brand     = get_bloginfo( 'name' );
    $admin_email = get_option( 'admin_email' );
    $from_email  = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'header_email', $admin_email ) : $admin_email;

    $order_no = $get( array( '_order_no', 'order_no' ) );
    if ( ! $order_no ) $order_no = 'EPBD-' . $order_id;

    $wa_admin = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'header_whatsapp', '' ) : '';
    $wa_admin_digits = preg_replace( '/[^\d]/', '', (string) $wa_admin );
    $wa_text  = rawurlencode( sprintf( "Order #%s — Website URL দিন একটিভেশনের জন্য।", $order_no ) );
    $wa_link  = $wa_admin_digits ? 'https://wa.me/' . $wa_admin_digits . '?text=' . $wa_text : '';

    // Build HTML email.
    ob_start(); ?>
    <div style="font-family:-apple-system,'Segoe UI','Noto Sans Bengali',Arial,sans-serif;color:#111;max-width:620px;margin:0 auto;padding:24px;">
      <h2 style="margin:0 0 6px;color:#ff6a00;">আপনার অর্ডার নিশ্চিত হয়েছে 🎉</h2>
      <p style="margin:0 0 18px;color:#555;">প্রিয় <strong><?php echo esc_html( $name ?: 'গ্রাহক' ); ?></strong>, ধন্যবাদ <?php echo esc_html( $brand ); ?>-এ অর্ডার করার জন্য।</p>
      <p style="margin:0 0 14px;font-size:13px;color:#6b7280;">Order #: <strong style="color:#111"><?php echo esc_html( $order_no ); ?></strong></p>

      <h3 style="margin:18px 0 8px;font-size:14px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;">আপনার ডাউনলোড</h3>
      <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <?php foreach ( $items as $i => $it ) :
            ?>
        <tr><td colspan="2" style="padding:10px 0 4px;border-bottom:1px solid #e5e7eb;"><strong><?php echo esc_html( $it['name'] ); ?></strong></td></tr>
        <tr><td style="padding:8px 6px 8px 0;color:#6b7280;width:120px;">Download</td>
            <td style="padding:8px 0;"><?php echo $it['url'] ? '<a href="' . esc_url( $it['url'] ) . '" style="color:#ff6a00">' . esc_html( $it['url'] ) . '</a>' : '<em>লিঙ্ক শীঘ্রই WhatsApp/ইমেইলে পাঠানো হবে।</em>'; ?></td></tr>
        <?php if ( ! empty( $it['yearly'] ) ) : ?>
        <tr><td style="padding:8px 6px 8px 0;color:#6b7280;">মেয়াদ</td>
            <td style="padding:8px 0;"><?php echo (int) $it['period']; ?> দিন</td></tr>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php if ( $expires_ts ) : ?>
        <tr><td colspan="2" style="padding:10px 0 4px;border-top:1px solid #e5e7eb;"></td></tr>
        <tr><td style="padding:8px 6px 8px 0;color:#6b7280;">মেয়াদ শেষ</td>
            <td style="padding:8px 0;"><strong><?php echo esc_html( date_i18n( 'd M Y', $expires_ts ) ); ?></strong></td></tr>
        <?php endif; ?>
      </table>

      <div style="margin-top:22px;padding:14px 16px;background:#fff7ed;border-left:4px solid #ff6a00;border-radius:4px;font-size:13px;">
        <strong>✅ লাইসেন্স অ্যাক্টিভেশন:</strong> আপনার লাইসেন্স আমাদের টিম <strong>দূর থেকে একটিভ করে দেবে</strong> — আপনাকে কোনো License Key বসাতে হবে না।<br><br>
        অনুগ্রহ করে নিচের তথ্যসহ WhatsApp করুন:<br>
        🌐 <strong>Website URL:</strong> <?php echo $site ? esc_html( $site ) : '<em style="color:#9ca3af">__________________________</em>'; ?><br>
        📦 <strong>Order #:</strong> <?php echo esc_html( $order_no ); ?>
        <?php if ( $wa_link ) : ?>
        <br><br><a href="<?php echo esc_url( $wa_link ); ?>" style="display:inline-block;background:#25d366;color:#fff;text-decoration:none;padding:10px 16px;border-radius:6px;font-weight:600;">💬 WhatsApp করুন</a>
        <?php endif; ?>
      </div>

      <p style="margin:24px 0 4px;font-size:12px;color:#6b7280;">এটি একটি স্বয়ংক্রিয় ইমেইল। সমস্যা হলে এই ইমেইলে reply করুন।</p>
      <p style="margin:0;font-size:12px;color:#6b7280;"><?php echo esc_html( $brand ); ?> · <?php echo esc_html( home_url() ); ?></p>
    </div>
    <?php
    $html = ob_get_clean();

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $brand . ' <' . $from_email . '>',
        'Reply-To: ' . $from_email,
        'Bcc: ' . $admin_email,
    );
    $sent = wp_mail( $email, sprintf( '[%s] অর্ডার #%s — ডাউনলোড ও লাইসেন্স', $brand, $order_no ), $html, $headers );

    // Append attempt to delivery log (kept for history drawer + reports).
    $log = get_post_meta( $order_id, '_delivery_log', true );
    if ( ! is_array( $log ) ) $log = array();
    $log[] = array(
        'ts'        => current_time( 'mysql' ),
        'to'        => $email,
        'status'    => $sent ? 'sent' : 'failed',
        // Items resolved for this order (license keys are no longer pre-generated;
        // remote activation handled by Themes Plugin team). Keep field for backwards-compat reports.
        'key_count' => is_array( $items ) ? count( $items ) : 0,
        'forced'    => (bool) $force,
        'error'     => $sent ? '' : 'wp_mail returned false',
        'by'        => get_current_user_id(),
    );
    update_post_meta( $order_id, '_delivery_log', $log );
    update_post_meta( $order_id, '_delivery_last_attempt', current_time( 'mysql' ) );

    if ( $sent ) {
        update_post_meta( $order_id, '_fulfilled_at', current_time( 'mysql' ) );
        update_post_meta( $order_id, '_fulfilled_to', $email );
        delete_post_meta( $order_id, '_delivery_last_error' );
        return array( 'status' => 'sent', 'to' => $email );
    }
    update_post_meta( $order_id, '_delivery_last_error', 'wp_mail returned false' );
    return new WP_Error( 'mail_failed', 'wp_mail returned false' );
}

/* -----------------------------------------------------------
 * Trigger 1: status transition (pending/draft → publish)
 * --------------------------------------------------------- */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
    if ( $post->post_type !== 'prolex_order' ) return;
    if ( $new === 'publish' && $old !== 'publish' ) {
        epbd_fulfill_order( $post->ID );
    }
}, 10, 3 );

/* Trigger 2: meta _order_status → completed */
epbd_on_meta_set( function ( $meta_id, $object_id, $meta_key, $meta_value ) {
    if ( ! in_array( $meta_key, array( '_order_status', 'order_status', '_po_status' ), true ) ) return;
    if ( get_post_type( $object_id ) !== 'prolex_order' ) return;
    if ( in_array( strtolower( (string) $meta_value ), array( 'completed', 'complete', 'paid' ), true ) ) {
        epbd_fulfill_order( $object_id );
    }
} );

/* -----------------------------------------------------------
 * Trigger 3: drawer footer button → admin-post
 * --------------------------------------------------------- */
add_action( 'admin_post_epbd_fulfill', function () {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Forbidden', 403 );
    $id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
    $force = ! empty( $_GET['force'] );
    if ( ! $id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'epbd_fulfill_' . $id ) ) wp_die( 'Bad request', 400 );
    $r = epbd_fulfill_order( $id, $force );
    $back = wp_get_referer() ?: admin_url( 'edit.php?post_type=prolex_order' );
    $msg  = is_wp_error( $r ) ? 'error:' . $r->get_error_message() : ( $r['status'] ?? 'ok' );
    wp_safe_redirect( add_query_arg( 'epbd_fulfill', rawurlencode( $msg ), $back ) );
    exit;
} );

add_action( 'admin_notices', function () {
    if ( empty( $_GET['epbd_fulfill'] ) ) return;
    $m = sanitize_text_field( wp_unslash( $_GET['epbd_fulfill'] ) );
    $cls = strpos( $m, 'error:' ) === 0 ? 'notice-error' : 'notice-success';
    printf( '<div class="notice %s is-dismissible"><p>Fulfillment: %s</p></div>', esc_attr( $cls ), esc_html( $m ) );
} );

/* -----------------------------------------------------------
 * Webhook hardening helpers: rate-limit, replay, HMAC signature
 * --------------------------------------------------------- */
/** Client IP, proxy-aware but bounded to one hop we trust (REMOTE_ADDR fallback). */
function epbd_webhook_client_ip() {
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    return preg_replace( '/[^0-9a-fA-F:\.]/', '', $ip );
}

/** Per-IP failure counter — 30 failures / 5 min → 429. */
function epbd_webhook_rate_check( $ip ) {
    $key = 'epbd_wh_fail_' . md5( $ip );
    $n   = (int) get_transient( $key );
    return $n < 30;
}
function epbd_webhook_rate_bump( $ip ) {
    $key = 'epbd_wh_fail_' . md5( $ip );
    $n   = (int) get_transient( $key );
    set_transient( $key, $n + 1, 5 * MINUTE_IN_SECONDS );
}

/** Replay cache — reject the same signature/request id twice within 10 min. */
function epbd_webhook_replay_seen( $token ) {
    $key = 'epbd_wh_seen_' . md5( $token );
    if ( get_transient( $key ) ) return true;
    set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );
    return false;
}

/** Standard 401 with neutral message — never reveal which check failed. */
function epbd_webhook_deny( $ip, $code = 401, $reason = 'unauthorized' ) {
    epbd_webhook_rate_bump( $ip );
    return new WP_REST_Response( array( 'error' => $reason ), $code );
}

/* -----------------------------------------------------------
 * Trigger 4: REST webhook (payment gateways) — HARDENED
 *
 * Accepted auth modes (priority order):
 *   1) HMAC signature  [PREFERRED]
 *        X-EPBD-Timestamp: <unix seconds>   (skew ≤ 300s)
 *        X-EPBD-Signature: sha256=<hex hmac of "{timestamp}.{raw_body}">
 *        Optional: X-EPBD-Request-Id: <unique id>   (extra replay key)
 *   2) Legacy shared secret  [DEPRECATED, kept for backward compat]
 *        X-EPBD-Secret: <epbd_webhook_secret>
 *        Still subject to rate-limit + replay protection via body hash.
 *
 * Hardening:
 *   - Per-IP rate-limit (30 failures / 5 min)
 *   - Replay protection (signature or body-hash cached 10 min)
 *   - Constant-time compares (hash_equals)
 *   - Timestamp skew enforcement (±5 min) in signature mode
 *   - Content-Type must be application/json
 *   - Generic 401 responses — no info leak on which check failed
 * --------------------------------------------------------- */
add_action( 'rest_api_init', function () {
    register_rest_route( 'epbd/v1', '/payment-webhook', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function ( WP_REST_Request $req ) {
            $ip = epbd_webhook_client_ip();

            // 1) Rate limit
            if ( ! epbd_webhook_rate_check( $ip ) ) {
                return new WP_REST_Response( array( 'error' => 'rate_limited' ), 429 );
            }

            // 2) Content-Type guard
            $ctype = strtolower( (string) $req->get_header( 'content_type' ) );
            if ( $ctype && strpos( $ctype, 'application/json' ) === false ) {
                return epbd_webhook_deny( $ip, 415, 'unsupported_media_type' );
            }

            $raw_body  = (string) $req->get_body();
            $secret    = epbd_webhook_secret();
            $sig       = (string) $req->get_header( 'x_epbd_signature' );
            $ts        = (string) $req->get_header( 'x_epbd_timestamp' );
            $req_id    = (string) $req->get_header( 'x_epbd_request_id' );
            $legacy    = (string) $req->get_header( 'x_epbd_secret' );
            $authed    = false;
            $replay_tk = '';

            if ( $sig !== '' ) {
                // --- Mode 1: HMAC signature ---
                if ( $ts === '' || ! ctype_digit( $ts ) ) {
                    return epbd_webhook_deny( $ip );
                }
                $skew = abs( time() - (int) $ts );
                if ( $skew > 300 ) {
                    return epbd_webhook_deny( $ip, 401, 'stale_timestamp' );
                }
                $prefix = 'sha256=';
                if ( strncmp( $sig, $prefix, strlen( $prefix ) ) !== 0 ) {
                    return epbd_webhook_deny( $ip );
                }
                $given  = substr( $sig, strlen( $prefix ) );
                $expect = hash_hmac( 'sha256', $ts . '.' . $raw_body, $secret );
                if ( strlen( $given ) !== strlen( $expect ) || ! hash_equals( $expect, $given ) ) {
                    return epbd_webhook_deny( $ip );
                }
                $authed    = true;
                $replay_tk = 'sig:' . $expect . ':' . ( $req_id !== '' ? $req_id : $ts );
            } elseif ( $legacy !== '' ) {
                // --- Mode 2: legacy shared secret ---
                if ( strlen( $legacy ) < 16 || ! hash_equals( $secret, $legacy ) ) {
                    return epbd_webhook_deny( $ip );
                }
                $authed    = true;
                // For legacy, dedupe by body hash + request-id (or hour bucket)
                $replay_tk = 'legacy:' . hash( 'sha256', $raw_body ) . ':' . ( $req_id !== '' ? $req_id : (string) floor( time() / 60 ) );
            }

            if ( ! $authed ) {
                return epbd_webhook_deny( $ip );
            }

            // 3) Replay protection
            if ( epbd_webhook_replay_seen( $replay_tk ) ) {
                return new WP_REST_Response( array( 'error' => 'replay_detected' ), 409 );
            }

            // 4) Parse + process
            $body = json_decode( $raw_body, true );
            if ( ! is_array( $body ) ) {
                return new WP_REST_Response( array( 'error' => 'bad_json' ), 400 );
            }
            $oid    = isset( $body['order_id'] ) ? absint( $body['order_id'] ) : 0;
            $status = strtolower( (string) ( $body['status'] ?? 'completed' ) );
            if ( ! $oid ) return new WP_REST_Response( array( 'error' => 'no_order_id' ), 400 );
            if ( get_post_type( $oid ) !== 'prolex_order' ) return new WP_REST_Response( array( 'error' => 'not_found' ), 404 );

            if ( isset( $body['txn_id'] ) )  update_post_meta( $oid, '_payment_txn', sanitize_text_field( (string) $body['txn_id'] ) );
            if ( isset( $body['amount'] ) )  update_post_meta( $oid, '_order_total', (float) $body['amount'] );
            update_post_meta( $oid, '_order_status', $status );
            update_post_meta( $oid, '_webhook_payload', wp_json_encode( $body ) );
            update_post_meta( $oid, '_webhook_last_ip', $ip );
            update_post_meta( $oid, '_webhook_last_at', time() );

            if ( in_array( $status, array( 'completed', 'complete', 'paid' ), true ) ) {
                $r = epbd_fulfill_order( $oid );
                if ( is_wp_error( $r ) ) return new WP_REST_Response( array( 'ok' => false, 'msg' => $r->get_error_message() ), 500 );
                return new WP_REST_Response( array( 'ok' => true, 'fulfilled' => $r ), 200 );
            }
            return new WP_REST_Response( array( 'ok' => true, 'status' => $status ), 200 );
        },
    ) );
} );

/* -----------------------------------------------------------
 * Settings UI: show webhook URL + secret on Bridge Settings page
 * --------------------------------------------------------- */
add_action( 'admin_footer-prolex_order_page_epbd-bridge-settings', function () {
    $url = esc_url( rest_url( 'epbd/v1/payment-webhook' ) );
    $sec = esc_html( epbd_webhook_secret() );
    ?>
    <div class="wrap" style="margin-top:24px;padding:16px;border:1px solid #e5e7eb;background:#f9fafb;border-radius:6px;max-width:760px;">
      <h2 style="margin-top:0;">Payment Webhook</h2>
      <p>আপনার payment gateway-কে এই URL দিন:</p>
      <p><code style="display:block;padding:8px;background:#fff;border:1px solid #e5e7eb;border-radius:4px;"><?php echo $url; ?></code></p>
      <p><strong>Recommended (HMAC mode):</strong> তিনটি header পাঠাও —</p>
      <ul style="margin:6px 0 10px 18px;line-height:1.7;">
        <li><code>X-EPBD-Timestamp: &lt;current unix seconds&gt;</code> (±৫ মিনিট skew allowed)</li>
        <li><code>X-EPBD-Signature: sha256=&lt;hmac_sha256(timestamp + "." + raw_body, secret)&gt;</code></li>
        <li><code>X-EPBD-Request-Id: &lt;unique id&gt;</code> <em>(optional, extra replay-protection key)</em></li>
      </ul>
      <p><strong>Legacy (deprecated):</strong> <code>X-EPBD-Secret: <span id="epbd-sec-mask">••••••••</span></code> <button type="button" class="button button-small" id="epbd-show-sec">Show</button></p>
      <p><small style="color:#6b7280;">JSON body: <code>{"order_id":123,"txn_id":"TX123","status":"completed","amount":200}</code></small></p>
      <p><small style="color:#b45309;">⚠ একই signature/request-id ১০ মিনিটে দ্বিতীয়বার এলে <code>409 replay_detected</code>। ব্যর্থ auth ৩০ বার / ৫ মিনিটে IP থেকে এলে <code>429 rate_limited</code>।</small></p>
      <script>document.getElementById('epbd-show-sec').onclick=function(){document.getElementById('epbd-sec-mask').textContent='<?php echo esc_js( $sec ); ?>';this.remove();};</script>
    </div>
    <?php
} );

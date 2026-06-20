<?php
/**
 * EPBD WhatsApp Notification — v1.7.22
 *
 * - Reads connector 'whatsapp' from API Connectors:
 *     api_key      → Permanent Access Token (Meta)
 *     base_url     → https://graph.facebook.com/v20.0
 *     model        → Phone Number ID (used as the sending number)
 *     extra_json   → optional JSON with admin_numbers (E.164, comma-list), template_name, lang
 * - WooCommerce + custom prolex_order trigger on status change.
 * - Customer notify on: processing, completed, refunded, shipped.
 * - Admin notify on every new order.
 * - Log option 'epbd_wa_log' (last 100 entries).
 * - Admin page Settings → EPBD WhatsApp.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function epbd_wa_conf() {
    if ( ! function_exists( 'prolex_api_connectors_get' ) ) { return null; }
    $c = prolex_api_connectors_get( 'whatsapp' );
    if ( ! $c || empty( $c['enabled'] ) || empty( $c['api_key'] ) ) { return null; }
    $extra = array();
    if ( ! empty( $c['extra_json'] ) ) {
        $tmp = json_decode( (string) $c['extra_json'], true );
        if ( is_array( $tmp ) ) { $extra = $tmp; }
    }
    $set = get_option( 'epbd_wa_settings', array() );
    return array(
        'token'    => (string) $c['api_key'],
        'base'     => rtrim( (string) ( $c['base_url'] ?: 'https://graph.facebook.com/v20.0' ), '/' ),
        'phone_id' => (string) ( $c['model'] ?: ( $extra['phone_id'] ?? '' ) ),
        'admins'   => array_filter( array_map( 'trim', explode( ',', (string) ( $extra['admin_numbers'] ?? ( $set['admin_numbers'] ?? '' ) ) ) ) ),
        'enabled'  => ! empty( $set['enabled'] ) ? (bool) $set['enabled'] : true,
    );
}

function epbd_wa_log_add( $entry ) {
    $log   = get_option( 'epbd_wa_log', array() );
    $entry['ts'] = time();
    array_unshift( $log, $entry );
    if ( count( $log ) > 100 ) { $log = array_slice( $log, 0, 100 ); }
    update_option( 'epbd_wa_log', $log, false );
}

/**
 * Normalise to E.164 digits only (no +). BD default if 11 digits starting with 0.
 */
function epbd_wa_normalise( $num ) {
    $d = preg_replace( '/\D+/', '', (string) $num );
    if ( strlen( $d ) === 11 && $d[0] === '0' ) { $d = '880' . substr( $d, 1 ); }
    if ( strlen( $d ) === 10 && $d[0] === '1' ) { $d = '880' . $d; }
    return $d;
}

function epbd_wa_send_text( $to, $message ) {
    $c = epbd_wa_conf();
    if ( ! $c )            { return new WP_Error( 'no_conf', 'WhatsApp connector not configured.' ); }
    if ( ! $c['enabled'] ) { return new WP_Error( 'disabled', 'WhatsApp notifications disabled.' ); }
    if ( ! $c['phone_id'] ){ return new WP_Error( 'no_phone', 'Set Phone Number ID in connector "model" field.' ); }
    $to = epbd_wa_normalise( $to );
    if ( strlen( $to ) < 8 ) { return new WP_Error( 'bad_to', 'Bad recipient: ' . $to ); }

    $endpoint = $c['base'] . '/' . rawurlencode( $c['phone_id'] ) . '/messages';
    $body = array(
        'messaging_product' => 'whatsapp',
        'to'                => $to,
        'type'              => 'text',
        'text'              => array( 'preview_url' => true, 'body' => $message ),
    );
    $r = wp_remote_post( $endpoint, array(
        'timeout' => 25,
        'headers' => array(
            'Authorization' => 'Bearer ' . $c['token'],
            'Content-Type'  => 'application/json',
        ),
        'body'    => wp_json_encode( $body ),
    ) );
    if ( is_wp_error( $r ) ) {
        epbd_wa_log_add( array( 'to' => $to, 'status' => 'fail', 'error' => $r->get_error_message(), 'msg' => mb_substr( $message, 0, 80 ) ) );
        return $r;
    }
    $code = wp_remote_retrieve_response_code( $r );
    $resp = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( $code === 200 && ! empty( $resp['messages'][0]['id'] ) ) {
        epbd_wa_log_add( array( 'to' => $to, 'status' => 'sent', 'wamid' => $resp['messages'][0]['id'], 'msg' => mb_substr( $message, 0, 80 ) ) );
        return $resp['messages'][0]['id'];
    }
    $err = $resp['error']['message'] ?? wp_remote_retrieve_body( $r );
    epbd_wa_log_add( array( 'to' => $to, 'status' => 'fail', 'error' => 'HTTP ' . $code . ': ' . $err, 'msg' => mb_substr( $message, 0, 80 ) ) );
    return new WP_Error( 'wa_http', $err );
}

/* ---------- WooCommerce hooks ---------- */

add_action( 'woocommerce_order_status_changed', 'epbd_wa_on_wc_status', 20, 4 );
function epbd_wa_on_wc_status( $order_id, $from, $to_status, $order ) {
    if ( ! $order ) { $order = wc_get_order( $order_id ); }
    if ( ! $order ) { return; }
    $name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
    $phone  = $order->get_billing_phone();
    $total  = wp_strip_all_tags( wc_price( $order->get_total() ) );
    $items  = array();
    foreach ( $order->get_items() as $it ) { $items[] = '• ' . $it->get_name() . ' x' . $it->get_quantity(); }
    $list   = implode( "\n", $items );
    $site   = get_bloginfo( 'name' );

    $maps = array(
        'processing' => "Hi $name,\n\nYour order #{$order_id} is confirmed and being processed.\n\n$list\n\nTotal: $total\n\nThanks for shopping with $site.",
        'completed'  => "Hi $name,\n\nYour order #{$order_id} is complete. Your purchase is now available in My Account.\n\nThanks!\n— $site",
        'shipped'    => "Hi $name,\n\nYour order #{$order_id} has been shipped.\n\n— $site",
        'refunded'   => "Hi $name,\n\nYour order #{$order_id} has been refunded. Please allow 3-5 business days for the funds to reflect.\n\n— $site",
    );
    if ( $phone && isset( $maps[ $to_status ] ) ) {
        epbd_wa_send_text( $phone, $maps[ $to_status ] );
    }
}

add_action( 'woocommerce_new_order', 'epbd_wa_on_new_order', 20 );
function epbd_wa_on_new_order( $order_id ) {
    $c = epbd_wa_conf();
    if ( ! $c || empty( $c['admins'] ) ) { return; }
    $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
    if ( ! $order ) { return; }
    $total = wp_strip_all_tags( wc_price( $order->get_total() ) );
    $name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
    $msg   = "🛒 New Order #{$order_id}\nCustomer: $name\nPhone: " . $order->get_billing_phone() . "\nTotal: $total\nStatus: " . $order->get_status();
    foreach ( $c['admins'] as $admin ) {
        epbd_wa_send_text( $admin, $msg );
    }
}

/* ---------- Admin page ---------- */

add_action( 'admin_menu', function () {
    add_options_page( 'EPBD WhatsApp', 'EPBD WhatsApp', 'manage_options', 'epbd-whatsapp', 'epbd_wa_render_page' );
} );

add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( isset( $_POST['epbd_wa_save'] ) && check_admin_referer( 'epbd_wa' ) ) {
        update_option( 'epbd_wa_settings', array(
            'enabled'       => ! empty( $_POST['enabled'] ),
            'admin_numbers' => sanitize_text_field( wp_unslash( $_POST['admin_numbers'] ?? '' ) ),
        ), false );
        wp_safe_redirect( admin_url( 'options-general.php?page=epbd-whatsapp&epbd_msg=saved' ) );
        exit;
    }
    if ( isset( $_POST['epbd_wa_test'] ) && check_admin_referer( 'epbd_wa' ) ) {
        $to  = sanitize_text_field( wp_unslash( $_POST['test_to'] ?? '' ) );
        $res = epbd_wa_send_text( $to, 'EPBD WhatsApp test message at ' . wp_date( 'Y-m-d H:i' ) );
        $key = is_wp_error( $res ) ? 'failed' : 'sent';
        wp_safe_redirect( admin_url( 'options-general.php?page=epbd-whatsapp&epbd_msg=test_' . $key ) );
        exit;
    }
} );

function epbd_wa_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $c    = epbd_wa_conf();
    $set  = get_option( 'epbd_wa_settings', array() );
    $log  = get_option( 'epbd_wa_log', array() );
    $msg  = isset( $_GET['epbd_msg'] ) ? sanitize_key( $_GET['epbd_msg'] ) : '';

    echo '<div class="wrap"><h1>EPBD WhatsApp Notifications</h1>';
    if ( $msg === 'saved' )       { echo '<div class="notice notice-success"><p>Settings saved.</p></div>'; }
    if ( $msg === 'test_sent' )   { echo '<div class="notice notice-success"><p>Test message sent.</p></div>'; }
    if ( $msg === 'test_failed' ) { echo '<div class="notice notice-error"><p>Test message failed — see log below.</p></div>'; }

    if ( ! $c ) {
        echo '<div class="notice notice-warning"><p><strong>WhatsApp connector not configured.</strong> Go to <a href="' . esc_url( admin_url( 'options-general.php?page=epbd-api-connectors' ) ) . '">API Connectors</a> and add connector with <code>id = whatsapp</code>:<br>• <code>api_key</code> = Meta Permanent Access Token<br>• <code>base_url</code> = <code>https://graph.facebook.com/v20.0</code><br>• <code>model</code> = Phone Number ID</p></div>';
    } else {
        echo '<p><strong>Status:</strong> Connected (phone ID ' . esc_html( $c['phone_id'] ) . ')</p>';
    }

    echo '<form method="post" style="background:#fff;border:1px solid #ccd0d4;padding:14px 16px;border-radius:6px;max-width:780px">';
    wp_nonce_field( 'epbd_wa' );
    echo '<p><label><input type="checkbox" name="enabled" value="1" ' . checked( ! empty( $set['enabled'] ) || ! isset( $set['enabled'] ), true, false ) . '> Enable WhatsApp notifications</label></p>';
    echo '<p><label><strong>Admin numbers</strong> (comma-separated, E.164 like 8801XXXXXXXXX)<br><input type="text" name="admin_numbers" value="' . esc_attr( $set['admin_numbers'] ?? '' ) . '" class="regular-text" style="width:100%;max-width:540px"></label></p>';
    echo '<p><button class="button button-primary" name="epbd_wa_save" value="1">Save Settings</button></p>';
    echo '<hr><h3>Send test message</h3>';
    echo '<p><input type="text" name="test_to" placeholder="8801XXXXXXXXX" class="regular-text"> <button class="button" name="epbd_wa_test" value="1">Send Test</button></p>';
    echo '</form>';

    echo '<h2 style="margin-top:24px">Recent message log</h2>';
    if ( ! $log ) { echo '<p>No messages sent yet.</p>'; }
    else {
        echo '<table class="widefat striped"><thead><tr><th>Time</th><th>To</th><th>Status</th><th>Detail</th></tr></thead><tbody>';
        foreach ( $log as $row ) {
            $color = $row['status'] === 'sent' ? '#0a7c2f' : '#b32d2e';
            echo '<tr>';
            echo '<td>' . esc_html( wp_date( 'Y-m-d H:i', $row['ts'] ) ) . '</td>';
            echo '<td>' . esc_html( $row['to'] ) . '</td>';
            echo '<td><span style="color:' . esc_attr( $color ) . ';font-weight:600">' . esc_html( $row['status'] ) . '</span></td>';
            echo '<td style="font-size:11px;font-family:monospace">' . esc_html( $row['wamid'] ?? ( $row['error'] ?? '' ) ) . '<br>' . esc_html( $row['msg'] ?? '' ) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }
    echo '</div>';
}
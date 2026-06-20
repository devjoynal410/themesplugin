<?php
/**
 * EPBD Payment Gateways — v1.7.23
 *
 * Adds two WooCommerce payment gateways powered by API Connectors:
 *   - bKash Tokenized Checkout   (connector id: 'bkash')
 *   - Nagad Payment Gateway      (connector id: 'nagad')
 *
 * Connector fields:
 *   bkash:
 *     api_key    → App Key (Username for tokenized API)
 *     extra_json → { "app_secret":"...", "username":"...", "password":"...", "sandbox":true|false }
 *   nagad:
 *     api_key    → Merchant ID
 *     extra_json → { "merchant_number":"01...","public_key":"-----BEGIN PUBLIC KEY-----...","private_key":"-----BEGIN RSA PRIVATE KEY-----...","sandbox":true|false }
 *
 * Callback URL (give to bKash/Nagad portal):
 *   bKash: https://themesplugin.net/?epbd_pay_cb=bkash
 *   Nagad: https://themesplugin.net/?epbd_pay_cb=nagad
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function epbd_pay_conf( $id ) {
    if ( ! function_exists( 'prolex_api_connectors_get' ) ) { return null; }
    $c = prolex_api_connectors_get( $id );
    if ( ! $c || empty( $c['enabled'] ) || empty( $c['api_key'] ) ) { return null; }
    $extra = array();
    if ( ! empty( $c['extra_json'] ) ) {
        $tmp = json_decode( (string) $c['extra_json'], true );
        if ( is_array( $tmp ) ) { $extra = $tmp; }
    }
    return array( 'main' => $c, 'extra' => $extra );
}

/* ------------------------------------------------------------------ */
/* WooCommerce hook                                                    */
/* ------------------------------------------------------------------ */
add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) { return; }
    require_once __DIR__ . '/epbd-payment-gateways-classes.php';
    add_filter( 'woocommerce_payment_gateways', function ( $gw ) {
        $gw[] = 'EPBD_Gateway_Bkash';
        $gw[] = 'EPBD_Gateway_Nagad';
        return $gw;
    } );
}, 20 );

/* ------------------------------------------------------------------ */
/* Callback router                                                     */
/* ------------------------------------------------------------------ */
add_action( 'init', function () {
    if ( empty( $_GET['epbd_pay_cb'] ) ) { return; }
    $which = sanitize_key( $_GET['epbd_pay_cb'] );
    if ( $which === 'bkash' && function_exists( 'epbd_bkash_handle_callback' ) ) {
        epbd_bkash_handle_callback();
        exit;
    }
    if ( $which === 'nagad' && function_exists( 'epbd_nagad_handle_callback' ) ) {
        epbd_nagad_handle_callback();
        exit;
    }
}, 1 );

/* ------------------------------------------------------------------ */
/* bKash helpers                                                       */
/* ------------------------------------------------------------------ */
function epbd_bkash_endpoints( $sandbox ) {
    return $sandbox
        ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
        : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
}

function epbd_bkash_token() {
    $c = epbd_pay_conf( 'bkash' );
    if ( ! $c ) { return new WP_Error( 'no_conf', 'bKash connector missing.' ); }
    $sandbox = ! empty( $c['extra']['sandbox'] );
    $cache_key = 'epbd_bkash_token_' . ( $sandbox ? 's' : 'l' );
    $cached    = get_transient( $cache_key );
    if ( $cached ) { return $cached; }

    $r = wp_remote_post( epbd_bkash_endpoints( $sandbox ) . '/tokenized/checkout/token/grant', array(
        'timeout' => 25,
        'headers' => array(
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
            'username'     => (string) ( $c['extra']['username'] ?? '' ),
            'password'     => (string) ( $c['extra']['password'] ?? '' ),
        ),
        'body'    => wp_json_encode( array(
            'app_key'    => (string) $c['main']['api_key'],
            'app_secret' => (string) ( $c['extra']['app_secret'] ?? '' ),
        ) ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $j = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( empty( $j['id_token'] ) ) {
        return new WP_Error( 'bkash_token', 'bKash token error: ' . wp_remote_retrieve_body( $r ) );
    }
    $ttl = max( 60, (int) ( $j['expires_in'] ?? 3600 ) - 60 );
    set_transient( $cache_key, $j['id_token'], $ttl );
    return $j['id_token'];
}

function epbd_bkash_create_payment( $order ) {
    $c = epbd_pay_conf( 'bkash' );
    if ( ! $c ) { return new WP_Error( 'no_conf', 'bKash not configured' ); }
    $tok = epbd_bkash_token();
    if ( is_wp_error( $tok ) ) { return $tok; }
    $sandbox = ! empty( $c['extra']['sandbox'] );
    $callback = add_query_arg( array( 'epbd_pay_cb' => 'bkash', 'order_id' => $order->get_id() ), home_url( '/' ) );
    $r = wp_remote_post( epbd_bkash_endpoints( $sandbox ) . '/tokenized/checkout/create', array(
        'timeout' => 30,
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'Authorization' => $tok,
            'X-APP-Key'     => (string) $c['main']['api_key'],
        ),
        'body'    => wp_json_encode( array(
            'mode'                  => '0011',
            'payerReference'        => (string) ( $order->get_billing_phone() ?: $order->get_id() ),
            'callbackURL'           => $callback,
            'amount'                => (string) number_format( (float) $order->get_total(), 2, '.', '' ),
            'currency'              => 'BDT',
            'intent'                => 'sale',
            'merchantInvoiceNumber' => 'INV-' . $order->get_id(),
        ) ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $j = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( empty( $j['bkashURL'] ) || empty( $j['paymentID'] ) ) {
        return new WP_Error( 'bkash_create', 'bKash create error: ' . wp_remote_retrieve_body( $r ) );
    }
    $order->update_meta_data( '_epbd_bkash_payment_id', $j['paymentID'] );
    $order->save();
    return $j;
}

function epbd_bkash_execute( $payment_id ) {
    $c = epbd_pay_conf( 'bkash' );
    $tok = epbd_bkash_token();
    if ( is_wp_error( $tok ) ) { return $tok; }
    $sandbox = ! empty( $c['extra']['sandbox'] );
    $r = wp_remote_post( epbd_bkash_endpoints( $sandbox ) . '/tokenized/checkout/execute', array(
        'timeout' => 30,
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'Authorization' => $tok,
            'X-APP-Key'     => (string) $c['main']['api_key'],
        ),
        'body'    => wp_json_encode( array( 'paymentID' => $payment_id ) ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    return json_decode( wp_remote_retrieve_body( $r ), true );
}

function epbd_bkash_handle_callback() {
    $order_id   = isset( $_GET['order_id'] ) ? (int) $_GET['order_id'] : 0;
    $status     = sanitize_text_field( $_GET['status'] ?? '' );
    $payment_id = sanitize_text_field( $_GET['paymentID'] ?? '' );
    $order      = $order_id ? wc_get_order( $order_id ) : null;
    if ( ! $order ) { wp_die( 'Order not found.' ); }
    if ( $status !== 'success' || ! $payment_id ) {
        $order->update_status( 'failed', 'bKash returned status=' . $status );
        wp_safe_redirect( $order->get_checkout_payment_url() );
        exit;
    }
    $exec = epbd_bkash_execute( $payment_id );
    if ( is_array( $exec ) && ! empty( $exec['transactionStatus'] ) && $exec['transactionStatus'] === 'Completed' ) {
        $order->payment_complete( $exec['trxID'] ?? $payment_id );
        $order->add_order_note( 'bKash TrxID: ' . ( $exec['trxID'] ?? '' ) );
        WC()->cart && WC()->cart->empty_cart();
        wp_safe_redirect( $order->get_checkout_order_received_url() );
        exit;
    }
    $order->update_status( 'failed', 'bKash execute failed: ' . wp_json_encode( $exec ) );
    wp_safe_redirect( $order->get_checkout_payment_url() );
    exit;
}

/* ------------------------------------------------------------------ */
/* Nagad helpers                                                       */
/* ------------------------------------------------------------------ */
function epbd_nagad_endpoint( $sandbox ) {
    return $sandbox
        ? 'https://sandbox.mynagad.com:10060/remote-payment-gateway-1.0'
        : 'https://api.mynagad.com/api/dfs';
}

function epbd_nagad_encrypt( $plain, $public_key ) {
    $pk = openssl_pkey_get_public( $public_key );
    if ( ! $pk ) { return ''; }
    openssl_public_encrypt( $plain, $crypted, $pk, OPENSSL_PKCS1_PADDING );
    return base64_encode( $crypted );
}

function epbd_nagad_sign( $data, $private_key ) {
    $pk = openssl_pkey_get_private( $private_key );
    if ( ! $pk ) { return ''; }
    openssl_sign( $data, $sig, $pk, OPENSSL_ALGO_SHA256 );
    return base64_encode( $sig );
}

function epbd_nagad_initialize( $order ) {
    $c = epbd_pay_conf( 'nagad' );
    if ( ! $c ) { return new WP_Error( 'no_conf', 'Nagad not configured' ); }
    $merchant   = (string) $c['main']['api_key'];
    $public_key = (string) ( $c['extra']['public_key']  ?? '' );
    $priv_key   = (string) ( $c['extra']['private_key'] ?? '' );
    $sandbox    = ! empty( $c['extra']['sandbox'] );
    if ( ! $public_key || ! $priv_key ) { return new WP_Error( 'no_keys', 'Nagad keys missing in extra_json' ); }

    $invoice = 'INV' . $order->get_id() . wp_rand( 1000, 9999 );
    $ts      = wp_date( 'YmdHis' );
    $sensitive = wp_json_encode( array(
        'merchantId'   => $merchant,
        'datetime'     => $ts,
        'orderId'      => $invoice,
        'challenge'    => wp_generate_password( 20, false ),
    ) );
    $body = array(
        'accountNumber'        => (string) ( $c['extra']['merchant_number'] ?? '' ),
        'dateTime'             => $ts,
        'sensitiveData'        => epbd_nagad_encrypt( $sensitive, $public_key ),
        'signature'            => epbd_nagad_sign( $sensitive, $priv_key ),
    );
    $url = epbd_nagad_endpoint( $sandbox ) . '/check-out/initialize/' . rawurlencode( $merchant ) . '/' . rawurlencode( $invoice );
    $r = wp_remote_post( $url, array(
        'timeout' => 30,
        'headers' => array( 'Content-Type' => 'application/json', 'X-KM-IP-V4' => (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), 'X-KM-Client-Type' => 'PC_WEB' ),
        'body'    => wp_json_encode( $body ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $j = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( empty( $j['sensitiveData'] ) || empty( $j['signature'] ) ) {
        return new WP_Error( 'nagad_init', 'Nagad init error: ' . wp_remote_retrieve_body( $r ) );
    }
    // Step 2: complete
    $resp_decrypted = openssl_private_decrypt( base64_decode( $j['sensitiveData'] ), $plain, openssl_pkey_get_private( $priv_key ), OPENSSL_PKCS1_PADDING )
        ? json_decode( $plain, true ) : array();
    if ( empty( $resp_decrypted['paymentReferenceId'] ) || empty( $resp_decrypted['challenge'] ) ) {
        return new WP_Error( 'nagad_decrypt', 'Cannot decrypt Nagad response.' );
    }
    $sensitive2 = wp_json_encode( array(
        'merchantId'   => $merchant,
        'orderId'      => $invoice,
        'currencyCode' => '050',
        'amount'       => (string) number_format( (float) $order->get_total(), 0, '', '' ),
        'challenge'    => $resp_decrypted['challenge'],
    ) );
    $body2 = array(
        'sensitiveData'      => epbd_nagad_encrypt( $sensitive2, $public_key ),
        'signature'          => epbd_nagad_sign( $sensitive2, $priv_key ),
        'merchantCallbackURL'=> add_query_arg( array( 'epbd_pay_cb' => 'nagad', 'order_id' => $order->get_id() ), home_url( '/' ) ),
    );
    $url2 = epbd_nagad_endpoint( $sandbox ) . '/check-out/complete/' . rawurlencode( $resp_decrypted['paymentReferenceId'] );
    $r2 = wp_remote_post( $url2, array(
        'timeout' => 30,
        'headers' => array( 'Content-Type' => 'application/json' ),
        'body'    => wp_json_encode( $body2 ),
    ) );
    if ( is_wp_error( $r2 ) ) { return $r2; }
    $j2 = json_decode( wp_remote_retrieve_body( $r2 ), true );
    if ( empty( $j2['callBackUrl'] ) ) {
        return new WP_Error( 'nagad_complete', 'Nagad complete error: ' . wp_remote_retrieve_body( $r2 ) );
    }
    $order->update_meta_data( '_epbd_nagad_invoice', $invoice );
    $order->save();
    return $j2;
}

function epbd_nagad_handle_callback() {
    $order_id  = isset( $_GET['order_id'] ) ? (int) $_GET['order_id'] : 0;
    $status    = sanitize_text_field( $_GET['status']    ?? '' );
    $payment_ref = sanitize_text_field( $_GET['payment_ref_id'] ?? ( $_GET['paymentRefId'] ?? '' ) );
    $order     = $order_id ? wc_get_order( $order_id ) : null;
    if ( ! $order ) { wp_die( 'Order not found.' ); }
    if ( strcasecmp( $status, 'Success' ) === 0 ) {
        $order->payment_complete( $payment_ref ?: $order->get_meta( '_epbd_nagad_invoice' ) );
        $order->add_order_note( 'Nagad PaymentRefId: ' . $payment_ref );
        WC()->cart && WC()->cart->empty_cart();
        wp_safe_redirect( $order->get_checkout_order_received_url() );
        exit;
    }
    $order->update_status( 'failed', 'Nagad returned status=' . $status );
    wp_safe_redirect( $order->get_checkout_payment_url() );
    exit;
}
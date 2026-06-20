<?php
/**
 * EPBD Payment Gateway classes (loaded after WC is ready).
 *
 * @package PixelPerfectChild
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( 'WC_Payment_Gateway' ) ) { return; }

class EPBD_Gateway_Bkash extends WC_Payment_Gateway {
    public function __construct() {
        $this->id                 = 'epbd_bkash';
        $this->method_title       = 'bKash (EPBD)';
        $this->method_description = 'Accept bKash payments via Tokenized Checkout. Configure key/secret at Settings → API Connectors (id: bkash).';
        $this->has_fields         = false;
        $this->supports           = array( 'products', 'refunds' );

        $this->init_form_fields();
        $this->init_settings();
        $this->title       = $this->get_option( 'title', 'bKash' );
        $this->description = $this->get_option( 'description', 'Pay with bKash (mobile wallet).' );
        $this->enabled     = $this->get_option( 'enabled', 'yes' );

        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
    }
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled'     => array( 'title' => 'Enable', 'type' => 'checkbox', 'label' => 'Enable bKash', 'default' => 'yes' ),
            'title'       => array( 'title' => 'Title', 'type' => 'text', 'default' => 'bKash' ),
            'description' => array( 'title' => 'Description', 'type' => 'textarea', 'default' => 'Pay securely via bKash mobile wallet.' ),
        );
    }
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );
        $res = epbd_bkash_create_payment( $order );
        if ( is_wp_error( $res ) ) {
            wc_add_notice( $res->get_error_message(), 'error' );
            return array( 'result' => 'failure' );
        }
        $order->update_status( 'pending', 'Redirecting to bKash.' );
        return array( 'result' => 'success', 'redirect' => $res['bkashURL'] );
    }
}

class EPBD_Gateway_Nagad extends WC_Payment_Gateway {
    public function __construct() {
        $this->id                 = 'epbd_nagad';
        $this->method_title       = 'Nagad (EPBD)';
        $this->method_description = 'Accept Nagad payments. Configure merchant ID / RSA keys at Settings → API Connectors (id: nagad).';
        $this->has_fields         = false;
        $this->supports           = array( 'products' );

        $this->init_form_fields();
        $this->init_settings();
        $this->title       = $this->get_option( 'title', 'Nagad' );
        $this->description = $this->get_option( 'description', 'Pay with Nagad (mobile wallet).' );
        $this->enabled     = $this->get_option( 'enabled', 'yes' );

        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
    }
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled'     => array( 'title' => 'Enable', 'type' => 'checkbox', 'label' => 'Enable Nagad', 'default' => 'yes' ),
            'title'       => array( 'title' => 'Title', 'type' => 'text', 'default' => 'Nagad' ),
            'description' => array( 'title' => 'Description', 'type' => 'textarea', 'default' => 'Pay securely via Nagad mobile wallet.' ),
        );
    }
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );
        $res = epbd_nagad_initialize( $order );
        if ( is_wp_error( $res ) ) {
            wc_add_notice( $res->get_error_message(), 'error' );
            return array( 'result' => 'failure' );
        }
        $order->update_status( 'pending', 'Redirecting to Nagad.' );
        return array( 'result' => 'success', 'redirect' => $res['callBackUrl'] );
    }
}
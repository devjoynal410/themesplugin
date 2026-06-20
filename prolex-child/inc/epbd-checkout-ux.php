<?php
/**
 * EPBD Checkout UX hardening (v1.6.60)
 * Enqueues a small JS+CSS layer on /checkout/ and /account/ to:
 *  - prevent double-submit on the tp-checkout form (#pp-checkout-form)
 *  - show a loading state on the submit button
 *  - clear the floating-cart (localStorage `epbd_cart`) the moment a submit fires
 *    (we set a sessionStorage flag so the /account/ page can confirm + show a banner)
 *  - validate TXN ID and Bangladeshi phone format before submit
 *  - render a prominent "Send Money instructions" panel under the payment radios
 *  - on /account/ landing right after submit, show a success banner and force the
 *    floating-cart badge to 0
 *
 * All copy/contact dynamic via prolex_child_get() with safe defaults.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_enqueue_scripts', function () {
    if ( is_admin() ) { return; }

    // Only on checkout & account pages to keep payload tiny.
    $path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';
    $is_checkout = ( strpos( $path, '/checkout' ) !== false );
    $is_account  = ( strpos( $path, '/account' )  !== false );
    if ( ! $is_checkout && ! $is_account ) { return; }

    $ver = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '1.6.60';
    $base = get_stylesheet_directory_uri();

    wp_enqueue_style(
        'epbd-checkout-ux',
        $base . '/assets/css/checkout-ux.css',
        array(),
        $ver
    );
    wp_enqueue_script(
        'epbd-checkout-ux',
        $base . '/assets/js/checkout-ux.js',
        array(),
        $ver,
        true
    );

    $get = function ( $k, $d ) {
        return function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( $k, $d ) : $d;
    };
    wp_localize_script( 'epbd-checkout-ux', 'EPBD_CHECKOUT_UX', array(
        'is_checkout' => $is_checkout ? 1 : 0,
        'is_account'  => $is_account  ? 1 : 0,
        'bkash'       => $get( 'bkash_number',  '+880 1919-052411' ),
        'nagad'       => $get( 'nagad_number',  '+880 1919-052411' ),
        'whatsapp'    => $get( 'whatsapp_number','+880 1919-052411' ),
        'email'       => $get( 'support_email', 'admin@themesplugin.net' ),
        'i18n'        => array(
            'submitting'   => 'অর্ডার সাবমিট হচ্ছে…',
            'invalid_phone'=> '১১ ডিজিটের বাংলাদেশি মোবাইল নম্বর দিন (যেমনঃ 01XXXXXXXXX)।',
            'invalid_trx'  => 'সঠিক ট্রানজেকশন ID দিন (bKash/Nagad TXN ৬–১২ অক্ষর, অক্ষর+সংখ্যা)।',
            'dup_block'    => 'একটু আগে এই TXN ID-তে একটি অর্ডার সাবমিট হয়েছে। আবার পাঠালে duplicate হয়ে যাবে।',
            'banner_title' => '✅ আপনার অর্ডার গৃহীত হয়েছে',
            'banner_body'  => 'আমরা ১৫–৬০ মিনিটের মধ্যে TXN যাচাই করে activation শুরু করব। অর্ডার তালিকা নিচে — না দেখালে এই পেজ একবার রিফ্রেশ করুন।',
            'sm_title'     => '📲 পেমেন্ট পাঠানোর নিয়ম',
            'sm_step1'     => '১) উপরের নাম্বারে **Send Money** করুন (Cash Out নয়)।',
            'sm_step2'     => '২) পেমেন্ট হলে SMS থেকে **TrxID** কপি করুন।',
            'sm_step3'     => '৩) নিচের ঘরে TrxID দিয়ে "অর্ডার কনফার্ম করুন" চাপুন।',
            'sm_step4'     => '৪) সমস্যা হলে WhatsApp করুন: ',
        ),
    ) );
}, 25 );

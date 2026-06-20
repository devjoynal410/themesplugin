<?php
/**
 * Prolex — Login / Registration / Customer Account / Checkout (v3.4.65)
 * Self-contained: works WITHOUT WooCommerce. Uses native WP users +
 * a private 'prolex_order' CPT to store orders.
 *
 * Pages auto-created by prolex_repair_public_pages():
 *   /account/  → page-account.php
 *   /checkout/ → page-checkout.php
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------- */
/* 1) Order CPT                                                     */
/* ---------------------------------------------------------------- */
add_action( 'init', function () {
    register_post_type( 'prolex_order', array(
        'label'        => __( 'Orders', 'prolex' ),
        'labels'       => array(
            'name'          => __( 'Orders', 'prolex' ),
            'singular_name' => __( 'Order',  'prolex' ),
            'menu_name'     => __( 'Themes Plugin Orders', 'prolex' ),
        ),
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-cart',
        'menu_position'=> 26,
        'supports'     => array( 'title', 'custom-fields' ),
        'capability_type' => 'post',
    ) );
}, 5 );

/* ---------------------------------------------------------------- */
/* 2) Helpers                                                       */
/* ---------------------------------------------------------------- */
if ( ! function_exists( 'prolex_account_url' ) ) {
    function prolex_account_url() {
        $p = get_page_by_path( 'account' );
        return $p ? get_permalink( $p ) : home_url( '/account/' );
    }
}
if ( ! function_exists( 'prolex_checkout_url' ) ) {
    function prolex_checkout_url() {
        $p = get_page_by_path( 'checkout' );
        return $p ? get_permalink( $p ) : home_url( '/checkout/' );
    }
}

/* ---------------------------------------------------------------- */
/* 3) Auto-create /account/ and /checkout/ pages                    */
/* ---------------------------------------------------------------- */
add_filter( 'prolex_public_pages_extra', function ( $pages ) {
    return $pages;
} );
add_action( 'init', function () {
    if ( ! is_admin() ) return;
    if ( get_option( 'prolex_account_pages_v1' ) === 'yes' ) return;
    if ( ! function_exists( 'prolex_upsert_public_page' ) ) return;
    prolex_upsert_public_page( 'account',  'My Account', 'page-account.php',  '' );
    prolex_upsert_public_page( 'checkout', 'Checkout',   'page-checkout.php', '' );
    update_option( 'prolex_account_pages_v1', 'yes' );
}, 30 );

/* ---------------------------------------------------------------- */
/* 4) Registration handler                                          */
/* ---------------------------------------------------------------- */
add_action( 'init', function () {
    if ( empty( $_POST['prolex_action'] ) ) return;
    $action = sanitize_key( $_POST['prolex_action'] );

    if ( 'register' === $action ) {
        check_admin_referer( 'prolex_register' );
        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $name  = isset( $_POST['name'] )  ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $pass  = isset( $_POST['password'] ) ? (string) $_POST['password'] : '';
        $errs  = array();

        if ( ! is_email( $email ) )     $errs[] = 'সঠিক ইমেইল দিন।';
        if ( strlen( $name ) < 2 )      $errs[] = 'নাম দিন (কমপক্ষে ২ অক্ষর)।';
        if ( strlen( $pass ) < 6 )      $errs[] = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষর।';
        if ( email_exists( $email ) )   $errs[] = 'এই ইমেইলে ইতিমধ্যে অ্যাকাউন্ট আছে — লগইন করুন।';

        if ( $errs ) {
            set_transient( 'prolex_form_errs_' . wp_get_session_token() . session_id(), $errs, 60 );
            wp_safe_redirect( add_query_arg( array( 'err' => 'reg' ), prolex_account_url() ) );
            exit;
        }
        $uid = wp_create_user( $email, $pass, $email );
        if ( is_wp_error( $uid ) ) {
            wp_safe_redirect( add_query_arg( array( 'err' => 'reg' ), prolex_account_url() ) );
            exit;
        }
        wp_update_user( array( 'ID' => $uid, 'display_name' => $name, 'first_name' => $name, 'role' => 'subscriber' ) );
        // Email verification required — do NOT auto-login.
        update_user_meta( $uid, 'prolex_email_verified', '0' );
        if ( function_exists( 'prolex_send_verify_email' ) ) {
            prolex_send_verify_email( $uid );
        }
        wp_safe_redirect( add_query_arg(
            array( 'tab' => 'login', 'notice' => 'verify_sent', 'email' => rawurlencode( $email ) ),
            prolex_account_url()
        ) );
        exit;
    }

    if ( 'login' === $action ) {
        check_admin_referer( 'prolex_login' );
        $creds = array(
            'user_login'    => isset( $_POST['email'] )    ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '',
            'user_password' => isset( $_POST['password'] ) ? (string) $_POST['password'] : '',
            'remember'      => true,
        );
        $u = wp_signon( $creds, is_ssl() );
        if ( is_wp_error( $u ) ) {
            wp_safe_redirect( add_query_arg( array( 'err' => 'login' ), prolex_account_url() ) );
            exit;
        }
        $redirect = ! empty( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : prolex_account_url();
        wp_safe_redirect( $redirect );
        exit;
    }

    if ( 'logout' === $action ) {
        check_admin_referer( 'prolex_logout' );
        wp_logout();
        wp_safe_redirect( prolex_account_url() );
        exit;
    }

    /* -------- Profile: update display name + phone + address -------- */
    if ( 'update_profile' === $action ) {
        check_admin_referer( 'prolex_update_profile' );
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( prolex_account_url() ); exit;
        }
        $uid     = get_current_user_id();
        $name    = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
        $phone   = sanitize_text_field( wp_unslash( $_POST['phone']        ?? '' ) );
        $address = sanitize_textarea_field( wp_unslash( $_POST['address']  ?? '' ) );
        if ( strlen( $name ) < 2 ) {
            wp_safe_redirect( add_query_arg( array( 'pmsg' => 'name_bad' ), prolex_account_url() ) . '#profile' );
            exit;
        }
        // Phone: keep digits, +, -, space — max 24 chars.
        $phone = preg_replace( '/[^0-9\+\-\s]/', '', $phone );
        if ( $phone !== '' && strlen( $phone ) > 24 ) $phone = substr( $phone, 0, 24 );
        wp_update_user( array( 'ID' => $uid, 'display_name' => $name, 'first_name' => $name ) );
        update_user_meta( $uid, 'prolex_phone',   $phone );
        update_user_meta( $uid, 'prolex_address', $address );
        wp_safe_redirect( add_query_arg( array( 'pmsg' => 'saved' ), prolex_account_url() ) . '#profile' );
        exit;
    }

    /* -------- Profile: change password (requires current pw) -------- */
    if ( 'change_password' === $action ) {
        check_admin_referer( 'prolex_change_password' );
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( prolex_account_url() ); exit;
        }
        $user    = wp_get_current_user();
        $current = (string) ( $_POST['current_password'] ?? '' );
        $new     = (string) ( $_POST['new_password']     ?? '' );
        $confirm = (string) ( $_POST['confirm_password'] ?? '' );

        if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
            wp_safe_redirect( add_query_arg( array( 'pmsg' => 'pw_wrong' ), prolex_account_url() ) . '#profile' );
            exit;
        }
        if ( strlen( $new ) < 8 ) {
            wp_safe_redirect( add_query_arg( array( 'pmsg' => 'pw_short' ), prolex_account_url() ) . '#profile' );
            exit;
        }
        if ( $new !== $confirm ) {
            wp_safe_redirect( add_query_arg( array( 'pmsg' => 'pw_mismatch' ), prolex_account_url() ) . '#profile' );
            exit;
        }
        wp_set_password( $new, $user->ID );
        // wp_set_password kills the session — sign back in so user stays on page.
        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );
        wp_safe_redirect( add_query_arg( array( 'pmsg' => 'pw_changed' ), prolex_account_url() ) . '#profile' );
        exit;
    }

    if ( 'place_order' === $action ) {
        check_admin_referer( 'prolex_place_order' );
        $name    = sanitize_text_field( wp_unslash( $_POST['name']    ?? '' ) );
        $email   = sanitize_email(      wp_unslash( $_POST['email']   ?? '' ) );
        $phone   = sanitize_text_field( wp_unslash( $_POST['phone']   ?? '' ) );
        $address = sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) );
        $method  = sanitize_key(        wp_unslash( $_POST['method']  ?? 'bkash' ) );
        $txn     = sanitize_text_field( wp_unslash( $_POST['txn']     ?? '' ) );
        $note    = sanitize_textarea_field( wp_unslash( $_POST['note']    ?? '' ) );
        $cart_raw = isset( $_POST['cart_json'] ) ? wp_unslash( $_POST['cart_json'] ) : '[]';
        $cart     = json_decode( $cart_raw, true );

        // Optional service credentials
        $site_url    = esc_url_raw( wp_unslash( $_POST['site_url']    ?? '' ) );
        $wp_user     = sanitize_text_field( wp_unslash( $_POST['wp_user']     ?? '' ) );
        $wp_pass     = (string) wp_unslash( $_POST['wp_pass'] ?? '' );
        $cp_user     = sanitize_text_field( wp_unslash( $_POST['cp_user']     ?? '' ) );
        $cp_pass     = (string) wp_unslash( $_POST['cp_pass'] ?? '' );
        $host_url    = esc_url_raw( wp_unslash( $_POST['host_url']    ?? '' ) );
        $access_note = sanitize_textarea_field( wp_unslash( $_POST['access_note'] ?? '' ) );

        // Coupon (re-validate server-side)
        $coupon_code = strtoupper( sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) ) );

        $errs = array();
        if ( strlen( $name )  < 2 )  $errs[] = 'নাম দিন।';
        if ( ! is_email( $email ) )  $errs[] = 'সঠিক ইমেইল দিন।';
        if ( strlen( $phone ) < 6 )  $errs[] = 'ফোন নম্বর দিন।';
        if ( ! is_array( $cart ) || empty( $cart ) ) $errs[] = 'আপনার কার্ট খালি।';

        if ( $errs ) {
            set_transient( 'prolex_co_errs_' . md5( $email . microtime() ), $errs, 60 );
            wp_safe_redirect( add_query_arg( array( 'err' => implode( '|', $errs ) ), prolex_checkout_url() ) );
            exit;
        }

        // Normalise cart + compute total
        $total = 0; $clean = array();
        foreach ( $cart as $row ) {
            $price = (float) ( $row['price'] ?? 0 );
            $qty   = max( 1, (int) ( $row['qty'] ?? 1 ) );
            $total += $price * $qty;
            $clean[] = array(
                'id'    => sanitize_text_field( (string) ( $row['id']    ?? '' ) ),
                'name'  => sanitize_text_field( (string) ( $row['name']  ?? '' ) ),
                'cat'   => sanitize_text_field( (string) ( $row['cat']   ?? '' ) ),
                'price' => $price,
                'qty'   => $qty,
                'url'   => esc_url_raw( (string) ( $row['url'] ?? '' ) ),
                'product_id' => max( 0, (int) ( $row['productId'] ?? ( $row['product_id'] ?? 0 ) ) ),
                'sites'      => max( 0, (int) ( $row['sites'] ?? 0 ) ),
            );
        }

        // Apply coupon
        $subtotal_cart = $total;
        $coupon_amount = 0;
        if ( $coupon_code && function_exists( 'prolex_validate_coupon' ) ) {
            // Build visitor ctx from the actual buyer (email from form + current IP + user_id).
            $buyer_ctx = array(
                'email'   => strtolower( $email ),
                'user_id' => (int) get_current_user_id(),
                'ip'      => isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.:]/i', '', (string) $_SERVER['REMOTE_ADDR'] ) : '',
            );
            $cv = prolex_validate_coupon( $coupon_code, $subtotal_cart, $buyer_ctx );
            if ( ! empty( $cv['ok'] ) ) {
                $coupon_amount = (float) $cv['amount'];
            } else {
                $coupon_code = '';
            }
        }

        // Tiered AUTO discount (no coupon needed). Mirrors JS Math.max(tier, coupon).
        // Whichever is bigger wins — customer can't stack both.
        $tier_pct = 0; $tier_amount = 0; $tier_label = '';
        if ( function_exists( 'prolex_tier_discount' ) ) {
            $t = prolex_tier_discount( $subtotal_cart );
            if ( $t['amount'] > $coupon_amount ) {
                $tier_pct    = (int) $t['pct'];
                $tier_amount = (float) $t['amount'];
                $tier_label  = (string) $t['label'];
                // Tier wins → drop the manual coupon so the order reflects only the better discount.
                $coupon_code   = '';
                $coupon_amount = 0;
            }
        }
        $discount_total = max( $coupon_amount, $tier_amount );
        $total = max( 0, $subtotal_cart - $discount_total );

        // Store-credit hook: external code (inc/store-credit.php) may reduce $total.
        $subtotal    = $total;
        $credit_used = (float) apply_filters( 'prolex_apply_store_credit', 0, $subtotal, $email, get_current_user_id() );
        if ( $credit_used > 0 ) {
            $credit_used = min( $credit_used, $subtotal );
            $total       = max( 0, $subtotal - $credit_used );
        }

        $order_id = wp_insert_post( array(
            'post_type'   => 'prolex_order',
            'post_status' => 'publish',
            'post_title'  => sprintf( 'Order #%s — %s', date_i18n( 'YmdHis' ), $name ),
            'post_author' => get_current_user_id() ?: 0,
        ) );
        if ( ! $order_id || is_wp_error( $order_id ) ) {
            wp_safe_redirect( add_query_arg( array( 'err' => 'অর্ডার সেভ করা যায়নি' ), prolex_checkout_url() ) );
            exit;
        }
        update_post_meta( $order_id, '_po_name',    $name );
        update_post_meta( $order_id, '_po_email',   $email );
        update_post_meta( $order_id, '_po_phone',   $phone );
        update_post_meta( $order_id, '_po_address', $address );
        update_post_meta( $order_id, '_po_method',  $method );
        update_post_meta( $order_id, '_po_txn',     $txn );
        update_post_meta( $order_id, '_po_note',    $note );
        update_post_meta( $order_id, '_po_total',   $total );
        // Pre-credit subtotal (cart - coupon). Used by referral/commission
        // calc so paying with store credit doesn't zero out the referrer bonus.
        update_post_meta( $order_id, '_po_subtotal', $subtotal );
        if ( $credit_used > 0 ) {
            update_post_meta( $order_id, '_po_credit_used', $credit_used );
        }
        update_post_meta( $order_id, '_po_status',  'pending' );
        update_post_meta( $order_id, '_po_items',   $clean );
        if ( $coupon_code && $coupon_amount > 0 ) {
            update_post_meta( $order_id, '_po_coupon_code',   $coupon_code );
            update_post_meta( $order_id, '_po_coupon_amount', $coupon_amount );
            // Lifetime one-time-per-customer tracking (used by validator on later attempts).
            if ( function_exists( 'prolex_coupon_mark_used' ) && ! empty( $buyer_ctx ) ) {
                prolex_coupon_mark_used( $coupon_code, $buyer_ctx );
            }
        }
        if ( $tier_amount > 0 ) {
            update_post_meta( $order_id, '_po_tier_pct',    $tier_pct );
            update_post_meta( $order_id, '_po_tier_amount', $tier_amount );
            update_post_meta( $order_id, '_po_tier_label',  $tier_label );
        }
        // Save service credentials (only if anything provided)
        if ( $site_url || $wp_user || $wp_pass || $cp_user || $cp_pass || $host_url || $access_note ) {
            update_post_meta( $order_id, '_po_site', array(
                'url'         => $site_url,
                'wp_user'     => $wp_user,
                'wp_pass'     => $wp_pass,
                'cp_user'     => $cp_user,
                'cp_pass'     => $cp_pass,
                'host_url'    => $host_url,
                'access_note' => $access_note,
            ) );
        }
        if ( $credit_used > 0 ) {
            update_post_meta( $order_id, '_po_subtotal',    $subtotal );
            update_post_meta( $order_id, '_po_credit_used', $credit_used );
            do_action( 'prolex_store_credit_used', $credit_used, $order_id, get_current_user_id(), $email );
        }

        // Notify admin + customer
        $admin_email = get_option( 'admin_email' );
        $support_em  = get_theme_mod( 'prolex_email', 'admin@themesplugin.net' );
        $lines = array(
            'নতুন অর্ডার #' . $order_id,
            'নাম: ' . $name,
            'ইমেইল: ' . $email,
            'ফোন: ' . $phone,
            'ঠিকানা: ' . $address,
            'পেমেন্ট: ' . strtoupper( $method ) . ' (Txn: ' . $txn . ')',
            ( $coupon_code ? 'কুপন: ' . $coupon_code . ' (-৳' . number_format( $coupon_amount, 0 ) . ')' : '' ),
            ( $tier_amount > 0 ? 'অটো ডিসকাউন্ট: ' . $tier_pct . '% (' . $tier_label . ') −৳' . number_format( $tier_amount, 0 ) : '' ),
            'মোট: ৳' . prolex_bn_number( number_format( $total, 0 ) ),
            '',
            'আইটেম:',
        );
        foreach ( $clean as $it ) {
            $lines[] = sprintf( '- %s × %d  (৳%s)', $it['name'], $it['qty'], number_format( $it['price'], 0 ) );
        }
        if ( $site_url || $wp_user || $cp_user ) {
            $lines[] = '';
            $lines[] = '— সাইট অ্যাক্সেস —';
            if ( $site_url )    $lines[] = 'URL: ' . $site_url;
            if ( $wp_user )     $lines[] = 'WP-Admin: ' . $wp_user . ( $wp_pass ? ' / ' . $wp_pass : '' );
            if ( $cp_user )     $lines[] = 'cPanel/FTP: ' . $cp_user . ( $cp_pass ? ' / ' . $cp_pass : '' );
            if ( $host_url )    $lines[] = 'Panel URL: ' . $host_url;
            if ( $access_note ) $lines[] = 'নোট: ' . $access_note;
        }
        $body = implode( "\n", $lines );
        wp_mail( array( $admin_email, $support_em ), '[Themes Plugin] নতুন অর্ডার #' . $order_id, $body );
        wp_mail( $email, 'আপনার অর্ডার পাওয়া গেছে — #' . $order_id, "ধন্যবাদ {$name}!\n\nআপনার অর্ডার আমাদের কাছে পৌঁছেছে। আমরা শীঘ্রই যোগাযোগ করব।\n\n" . $body );

        wp_safe_redirect( add_query_arg( array( 'order' => $order_id ), prolex_account_url() ) );
        exit;
    }
}, 1 );

/* ---------------------------------------------------------------- */
/* 5) Get orders for current user                                   */
/* ---------------------------------------------------------------- */
if ( ! function_exists( 'prolex_get_user_orders' ) ) {
    function prolex_get_user_orders( $user_id ) {
        if ( ! $user_id ) return array();
        $user  = get_userdata( $user_id );
        $email = $user ? $user->user_email : '';
        $q = new WP_Query( array(
            'post_type'      => 'prolex_order',
            'posts_per_page' => 30,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array(
                'relation' => 'OR',
                array( 'key' => '_po_email', 'value' => $email ),
            ),
            'author'         => $user_id,
        ) );
        return $q->posts;
    }
}

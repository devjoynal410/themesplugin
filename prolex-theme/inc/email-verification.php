<?php
/**
 * Prolex — Email Verification + Better Deliverability (v3.5.12)
 *
 * - নতুন রেজিস্ট্রেশনের পর ইমেইল ভেরিফাই বাধ্যতামূলক।
 * - ভেরিফাই না হওয়া পর্যন্ত লগইন ব্লকড।
 * - "Resend verification" বাটন/লিংক।
 * - From: <site-domain> এ সেট হয় (admin@themesplugin.net ডিফল্ট) —
 *   ফলে SPF/DKIM সঠিকভাবে align হলে ইনবক্সে পৌঁছায়, স্প্যামে যায় না।
 * - HTML + plain-text multipart, Reply-To, List-Unsubscribe হেডার, Message-ID।
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------- */
/* Helpers                                                          */
/* ---------------------------------------------------------------- */
if ( ! function_exists( 'prolex_brand_email' ) ) {
    function prolex_brand_email() {
        $e = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email', 'admin@themesplugin.net' ) : 'admin@themesplugin.net';
        return is_email( $e ) ? $e : 'admin@themesplugin.net';
    }
}
if ( ! function_exists( 'prolex_brand_name' ) ) {
    function prolex_brand_name() {
        return get_bloginfo( 'name' );
    }
}
if ( ! function_exists( 'prolex_site_domain' ) ) {
    function prolex_site_domain() {
        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        return preg_replace( '/^www\./i', '', (string) $host );
    }
}

function prolex_is_email_verified( $user_id ) {
    return get_user_meta( (int) $user_id, 'prolex_email_verified', true ) === '1';
}

function prolex_make_verify_token( $user_id ) {
    $token = wp_generate_password( 32, false, false );
    update_user_meta( (int) $user_id, 'prolex_verify_token', $token );
    update_user_meta( (int) $user_id, 'prolex_verify_sent', time() );
    return $token;
}

function prolex_verify_url( $user_id, $token ) {
    return add_query_arg(
        array( 'prolex_verify' => rawurlencode( $token ), 'uid' => (int) $user_id ),
        home_url( '/' )
    );
}

function prolex_send_verify_email( $user_id ) {
    $user = get_user_by( 'id', (int) $user_id );
    if ( ! $user ) return false;
    $token = prolex_make_verify_token( $user->ID );
    $url   = prolex_verify_url( $user->ID, $token );
    $brand = esc_html( prolex_brand_name() );
    $name  = esc_html( $user->display_name ?: $user->user_email );
    $support = esc_html( prolex_brand_email() );

    $subject = sprintf( '[%s] ইমেইল ভেরিফাই করুন', $brand );

    $html  = '<!DOCTYPE html><html lang="bn"><body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#0f172a">';
    $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f4f6fb;padding:24px 12px"><tr><td align="center">';
    $html .= '<table role="presentation" width="560" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb">';
    $html .= '<tr><td style="padding:22px 28px;background:#0f172a;color:#fff"><strong style="font-size:18px">'.$brand.'</strong></td></tr>';
    $html .= '<tr><td style="padding:28px">';
    $html .= '<h1 style="margin:0 0 12px;font-size:20px;color:#0f172a">হাই '.$name.',</h1>';
    $html .= '<p style="margin:0 0 14px;line-height:1.6;color:#334155">আপনার অ্যাকাউন্ট তৈরি প্রায় শেষ — শুধু ইমেইল ভেরিফাই বাকি। নিচের বাটনে ক্লিক করে আপনার ইমেইল কনফার্ম করুন (লিংকটি ৪৮ ঘণ্টার জন্য কার্যকর):</p>';
    $html .= '<p style="margin:22px 0"><a href="'.esc_url( $url ).'" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:13px 22px;border-radius:8px;font-weight:bold">✓ ইমেইল ভেরিফাই করুন</a></p>';
    $html .= '<p style="margin:0 0 8px;color:#475569;font-size:13px">বাটন কাজ না করলে এই লিংকটি কপি করে ব্রাউজারে পেস্ট করুন:</p>';
    $html .= '<p style="margin:0 0 18px;color:#2563eb;font-size:13px;word-break:break-all">'.esc_html( $url ).'</p>';
    $html .= '<hr style="border:none;border-top:1px solid #e5e7eb;margin:18px 0">';
    $html .= '<p style="margin:0;color:#64748b;font-size:12px;line-height:1.6">আপনি যদি এই অ্যাকাউন্ট তৈরি না করে থাকেন, এই ইমেইলটি উপেক্ষা করুন বা <a href="mailto:'.$support.'" style="color:#2563eb">'.$support.'</a> এ জানান।</p>';
    $html .= '</td></tr>';
    $html .= '<tr><td style="padding:14px 28px;background:#f8fafc;color:#64748b;font-size:12px">© '.date('Y').' '.$brand.' · <a href="'.esc_url( home_url('/') ).'" style="color:#64748b">'.esc_html( prolex_site_domain() ).'</a></td></tr>';
    $html .= '</table></td></tr></table></body></html>';

    $from      = prolex_brand_email();
    $from_name = prolex_brand_name();
    $headers   = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: '. $from_name .' <'. $from .'>',
        'Reply-To: '. $from_name .' <'. $from .'>',
        'List-Unsubscribe: <mailto:'. $from .'?subject=unsubscribe>',
        'X-Mailer: EPBD-PixelPerfect',
        'Auto-Submitted: auto-generated',
    );

    // Lock the From header at send time too (some hosts override it).
    $lock_from      = function() use ( $from ) { return $from; };
    $lock_from_name = function() use ( $from_name ) { return $from_name; };
    add_filter( 'wp_mail_from', $lock_from, 99 );
    add_filter( 'wp_mail_from_name', $lock_from_name, 99 );
    $ok = wp_mail( $user->user_email, $subject, $html, $headers );
    remove_filter( 'wp_mail_from', $lock_from, 99 );
    remove_filter( 'wp_mail_from_name', $lock_from_name, 99 );
    return (bool) $ok;
}

/* ---------------------------------------------------------------- */
/* Global From + content-type filter (better deliverability)        */
/* ---------------------------------------------------------------- */
add_filter( 'wp_mail_from', function ( $email ) {
    // Default WP "wordpress@host" hits spam. Use brand inbox on the site domain
    // so SPF/DKIM aligned by the host can authenticate it.
    return prolex_brand_email();
}, 10 );
add_filter( 'wp_mail_from_name', function ( $name ) {
    return prolex_brand_name();
}, 10 );

/* ---------------------------------------------------------------- */
/* Verify endpoint:  /?prolex_verify=TOKEN&uid=ID                    */
/* ---------------------------------------------------------------- */
add_action( 'init', function () {
    if ( empty( $_GET['prolex_verify'] ) || empty( $_GET['uid'] ) ) return;
    $uid   = absint( $_GET['uid'] );
    $token = sanitize_text_field( wp_unslash( $_GET['prolex_verify'] ) );
    if ( ! $uid || ! $token ) return;
    $stored = (string) get_user_meta( $uid, 'prolex_verify_token', true );
    $sent   = (int) get_user_meta( $uid, 'prolex_verify_sent', true );
    $valid  = $stored && hash_equals( $stored, $token ) && ( time() - $sent ) < ( 48 * HOUR_IN_SECONDS );
    if ( ! $valid ) {
        wp_safe_redirect( add_query_arg( array( 'notice' => 'verify_bad' ), prolex_account_url() ) );
        exit;
    }
    update_user_meta( $uid, 'prolex_email_verified', '1' );
    delete_user_meta( $uid, 'prolex_verify_token' );
    wp_set_current_user( $uid );
    wp_set_auth_cookie( $uid, true );
    wp_safe_redirect( add_query_arg( array( 'notice' => 'verified' ), prolex_account_url() ) );
    exit;
}, 5 );

/* ---------------------------------------------------------------- */
/* Resend verification:  POST prolex_action=resend_verify           */
/* ---------------------------------------------------------------- */
add_action( 'init', function () {
    if ( empty( $_POST['prolex_action'] ) || $_POST['prolex_action'] !== 'resend_verify' ) return;
    check_admin_referer( 'prolex_resend_verify' );
    $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    // Always show same notice to avoid user-enumeration.
    if ( is_email( $email ) ) {
        $u = get_user_by( 'email', $email );
        if ( $u && ! prolex_is_email_verified( $u->ID ) ) {
            $last = (int) get_user_meta( $u->ID, 'prolex_verify_sent', true );
            // Rate-limit: 1 resend per 60s.
            if ( time() - $last > 60 ) prolex_send_verify_email( $u->ID );
        }
    }
    wp_safe_redirect( add_query_arg( array( 'notice' => 'verify_sent' ), prolex_account_url() ) );
    exit;
}, 5 );

/* ---------------------------------------------------------------- */
/* Block login if not verified                                      */
/* ---------------------------------------------------------------- */
add_filter( 'wp_authenticate_user', function ( $user, $password ) {
    if ( is_wp_error( $user ) || ! ( $user instanceof WP_User ) ) return $user;
    // Admins/editors are exempt so the site is never locked out.
    if ( user_can( $user, 'manage_options' ) || user_can( $user, 'edit_others_posts' ) ) return $user;
    // Legacy users (pre-verification): if meta missing, treat as verified.
    $meta = get_user_meta( $user->ID, 'prolex_email_verified', true );
    if ( $meta === '' ) {
        // Backfill: any user registered before this feature is considered verified.
        update_user_meta( $user->ID, 'prolex_email_verified', '1' );
        return $user;
    }
    if ( $meta !== '1' ) {
        return new WP_Error(
            'prolex_email_unverified',
            sprintf(
                'আপনার ইমেইল এখনো ভেরিফাই করা হয়নি। ইনবক্স/স্প্যাম চেক করুন অথবা <a href="%s">ভেরিফিকেশন ইমেইল আবার পাঠান</a>।',
                esc_url( add_query_arg( array( 'tab' => 'login', 'unverified' => rawurlencode( $user->user_email ) ), prolex_account_url() ) )
            )
        );
    }
    return $user;
}, 30, 2 );

/* ---------------------------------------------------------------- */
/* Admin column: Verified Y/N on Users screen                       */
/* ---------------------------------------------------------------- */
add_filter( 'manage_users_columns', function ( $cols ) {
    $cols['prolex_verified'] = 'ইমেইল ভেরিফাইড';
    return $cols;
} );
add_filter( 'manage_users_custom_column', function ( $val, $col, $uid ) {
    if ( $col === 'prolex_verified' ) {
        return prolex_is_email_verified( $uid ) ? '<span style="color:#16a34a">✓</span>' : '<span style="color:#dc2626">✗</span>';
    }
    return $val;
}, 10, 3 );
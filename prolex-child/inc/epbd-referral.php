<?php
/**
 * Themes Plugin Referral Bonus (v1.4.35)
 *
 * Each logged-in user gets a personal referral link. When a friend visits
 * the site through that link and completes a purchase, the referrer earns
 * a configurable percentage (default 5%) of the friend's order total as
 * store credit — using the existing epbd_credit_adjust() wallet.
 *
 * Flow:
 *   1. Visitor lands on any page with ?ref=CODE → cookie epbd_ref stored 90d.
 *   2. On order create (prolex_order saved), if cookie present and the
 *      referrer != customer, _po_referrer_id is saved on the order.
 *   3. When _po_status flips to completed/paid, 5% of _po_total is
 *      credited to the referrer's wallet (idempotent — _epbd_ref_credited).
 *   4. Refund flow: if order is later refunded, the referral credit is
 *      reversed (idempotent — _epbd_ref_reversed).
 *
 * Admin: Tools → 🤝 Referral Program (bonus %, min order, enable toggle,
 * leaderboard).
 * Customer: shortcode [epbd_referral] (link + copy + stats + history).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * 1. Settings helpers
 * =======================================================*/

function epbd_ref_opts() {
    $defaults = array(
        'enabled'      => 1,
        'percent'      => 5.0,
        'min_order'    => 0.0,
        'cookie_days'  => 90,
        'page_slug'    => 'referral',
        'block_same_ip' => 1, // self-referral guard: same IP+UA as referrer → no credit
        'bypass_users' => '', // comma list of user IDs or logins exempt from the guard
        'bypass_codes' => '', // comma list of ref codes exempt from the guard
    );
    $saved = get_option( 'epbd_referral_opts', array() );
    return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Reason string if guard should be skipped (admin allowlist), else ''.
 * Returns one of: 'admin-role', 'code-allow', 'user-allow', ''.
 */
if ( ! function_exists( 'epbd_ref_guard_bypass_reason' ) ) {
    function epbd_ref_guard_bypass_reason( $ref_uid, $code = '' ) {
        $opts = epbd_ref_opts();

        // Always exempt site admins (they may legitimately self-test from any IP).
        if ( $ref_uid && user_can( (int) $ref_uid, 'manage_options' ) ) {
            return 'admin-role';
        }

        // Code allowlist.
        $codes = array_filter( array_map( 'trim', explode( ',', (string) ( $opts['bypass_codes'] ?? '' ) ) ) );
        if ( $code !== '' && in_array( (string) $code, $codes, true ) ) {
            return 'code-allow';
        }

        // User allowlist (ID or login).
        $users = array_filter( array_map( 'trim', explode( ',', (string) ( $opts['bypass_users'] ?? '' ) ) ) );
        if ( $ref_uid && $users ) {
            $u = get_user_by( 'ID', (int) $ref_uid );
            $login = $u ? strtolower( $u->user_login ) : '';
            foreach ( $users as $entry ) {
                if ( $entry === '' ) { continue; }
                if ( ctype_digit( $entry ) && (int) $entry === (int) $ref_uid ) { return 'user-allow'; }
                if ( strtolower( $entry ) === $login )                          { return 'user-allow'; }
            }
        }
        return '';
    }
}
// Back-compat boolean wrapper.
if ( ! function_exists( 'epbd_ref_guard_bypassed' ) ) {
    function epbd_ref_guard_bypassed( $ref_uid, $code = '' ) {
        return epbd_ref_guard_bypass_reason( $ref_uid, $code ) !== '';
    }
}

/**
 * Append a guard-decision entry to the audit log (capped at 100 newest).
 * $event = 'bypass' | 'block' | 'allow-no-fp' | 'guard-off'
 */
if ( ! function_exists( 'epbd_ref_guard_log' ) ) {
    function epbd_ref_guard_log( $event, $ref_uid, $code, $reason, $context = 'order', $fp = '' ) {
        $log = get_option( 'epbd_ref_guard_audit', array() );
        if ( ! is_array( $log ) ) { $log = array(); }
        $log[] = array(
            't'       => time(),
            'event'   => substr( (string) $event, 0, 20 ),
            'reason'  => substr( (string) $reason, 0, 40 ),
            'context' => substr( (string) $context, 0, 20 ),
            'ref_uid' => (int) $ref_uid,
            'code'    => substr( (string) $code, 0, 60 ),
            'fp'      => $fp ? substr( (string) $fp, 0, 12 ) : substr( (string) epbd_ref_fingerprint(), 0, 12 ),
            'ip'      => isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.:]/i', '', (string) $_SERVER['REMOTE_ADDR'] ) : '',
        );
        if ( count( $log ) > 100 ) {
            $log = array_slice( $log, -100 );
        }
        update_option( 'epbd_ref_guard_audit', $log, false );
    }
}

/**
 * Per-order debug trail. Records every decision the referral pipeline
 * makes for one order so admins can see EXACTLY why credit was paid,
 * skipped, or reversed. Cap 50 entries per order.
 *
 * $event examples:
 *   tagged | no-cookie | unknown-code | self-buyer | self-fp-blocked
 *   self-fp-bypassed | credit-applied | credit-skip-already
 *   credit-skip-min-order | credit-skip-zero | credit-skip-no-fn
 *   credit-error | reverse-applied | reverse-skip-already
 *   reverse-skip-no-paid
 */
if ( ! function_exists( 'epbd_ref_trail' ) ) {
    function epbd_ref_trail( $post_id, $event, $msg = '', $data = array() ) {
        $post_id = (int) $post_id;
        if ( ! $post_id ) { return; }
        $trail = get_post_meta( $post_id, '_epbd_ref_trail', true );
        if ( ! is_array( $trail ) ) { $trail = array(); }
        $trail[] = array(
            't'     => time(),
            'event' => substr( (string) $event, 0, 32 ),
            'msg'   => substr( (string) $msg, 0, 200 ),
            'data'  => is_array( $data ) ? array_map( static function ( $v ) {
                return is_scalar( $v ) ? substr( (string) $v, 0, 120 ) : '';
            }, $data ) : array(),
            'ip'    => isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.:]/i', '', (string) $_SERVER['REMOTE_ADDR'] ) : '',
            'fp'    => substr( (string) epbd_ref_fingerprint(), 0, 12 ),
        );
        if ( count( $trail ) > 50 ) {
            $trail = array_slice( $trail, -50 );
        }
        update_post_meta( $post_id, '_epbd_ref_trail', $trail );
    }
}

/* =========================================================
 * Self-referral fingerprint guard
 *
 * Stops a user from self-referring with a second account from the
 * same device/IP. We hash (IP + truncated UA) and keep the last 10
 * fingerprints per referrer in user-meta `_epbd_ref_owner_fps`.
 * Buyer's fingerprint at order time is checked against this list.
 * =======================================================*/
if ( ! function_exists( 'epbd_ref_fingerprint' ) ) {
    function epbd_ref_fingerprint() {
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.:]/i', '', (string) $_SERVER['REMOTE_ADDR'] ) : '';
        $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( (string) $_SERVER['HTTP_USER_AGENT'], 0, 120 ) : '';
        if ( $ip === '' && $ua === '' ) { return ''; }
        return md5( $ip . '|' . $ua );
    }
}
if ( ! function_exists( 'epbd_ref_remember_owner_fp' ) ) {
    function epbd_ref_remember_owner_fp( $uid ) {
        $uid = (int) $uid;
        if ( ! $uid ) { return; }
        $fp = epbd_ref_fingerprint();
        if ( $fp === '' ) { return; }
        $list = get_user_meta( $uid, '_epbd_ref_owner_fps', true );
        if ( ! is_array( $list ) ) { $list = array(); }
        $now = time();
        $list[ $fp ] = $now;
        // Keep newest 10 only.
        if ( count( $list ) > 10 ) {
            arsort( $list );
            $list = array_slice( $list, 0, 10, true );
        }
        update_user_meta( $uid, '_epbd_ref_owner_fps', $list );
    }
}
if ( ! function_exists( 'epbd_ref_is_self_referral_fp' ) ) {
    /**
     * True if current request's fingerprint matches a known fingerprint
     * of the referrer (i.e. same device/IP as the referrer at some point).
     */
    function epbd_ref_is_self_referral_fp( $ref_uid ) {
        $ref_uid = (int) $ref_uid;
        if ( ! $ref_uid ) { return false; }
        $fp = epbd_ref_fingerprint();
        if ( $fp === '' ) { return false; }
        $list = get_user_meta( $ref_uid, '_epbd_ref_owner_fps', true );
        if ( ! is_array( $list ) || empty( $list ) ) { return false; }
        return isset( $list[ $fp ] );
    }
}

// Record the referrer's own fingerprint on login and on every authenticated page-load.
add_action( 'wp_login', function ( $login, $user ) {
    if ( $user && isset( $user->ID ) ) { epbd_ref_remember_owner_fp( $user->ID ); }
}, 10, 2 );
add_action( 'init', function () {
    if ( is_user_logged_in() ) {
        $uid = get_current_user_id();
        // Throttle: 1 write per visitor per 6 hours to avoid hammering user_meta.
        $tkey = 'epbd_ref_fp_t_' . $uid . '_' . md5( epbd_ref_fingerprint() );
        if ( ! get_transient( $tkey ) ) {
            epbd_ref_remember_owner_fp( $uid );
            set_transient( $tkey, 1, 6 * HOUR_IN_SECONDS );
        }
    }
}, 1 );

/**
 * Stable, human-friendly referral code for a user. Uses user_login fallback
 * to a short hash so admins can edit user_login freely without breaking
 * existing links (we resolve via user_meta lookup).
 */
function epbd_ref_code_for( $user_id ) {
    $user_id = (int) $user_id;
    if ( ! $user_id ) return '';
    $code = get_user_meta( $user_id, 'epbd_ref_code', true );
    // ✅ Privacy upgrade: যদি স্টোর্ড কোড নতুন hashed 8-char ফরম্যাটে না হয়
    // (পুরাতন email/username-based slug), সেটাকে legacy হিসেবে রেখে নতুন
    // hashed code জেনারেট করি — যাতে ইউজারের ইমেইল URL এ leak না হয়।
    if ( $code && epbd_ref_is_hashed_code( $code ) ) {
        return $code;
    }
    if ( $code && ! epbd_ref_is_hashed_code( $code ) ) {
        // পুরাতন কোডটা legacy meta তে রেখে দেই — পুরাতন শেয়ার করা লিংক
        // 301 redirect করার সময় কাজে লাগবে।
        $legacy = get_user_meta( $user_id, 'epbd_ref_code_legacy', true );
        if ( ! $legacy ) {
            update_user_meta( $user_id, 'epbd_ref_code_legacy', $code );
        }
    }
    $new = epbd_ref_generate_hashed_code();
    update_user_meta( $user_id, 'epbd_ref_code', $new );
    return $new;
}

/**
 * নতুন privacy-safe 8-char ref code জেনারেটর।
 * Charset: A-Z + 2-9 (০, O, ১, I, L বাদ — দেখতে confusing চিহ্ন)।
 * Cryptographically secure (random_bytes ব্যবহার করে), DB collision check সহ।
 */
function epbd_ref_generate_hashed_code() {
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // 31 chars
    $len      = strlen( $alphabet );
    for ( $attempt = 0; $attempt < 12; $attempt++ ) {
        $code = '';
        try {
            $bytes = random_bytes( 8 );
        } catch ( \Exception $e ) {
            $bytes = wp_generate_password( 16, false, false );
        }
        for ( $i = 0; $i < 8; $i++ ) {
            $code .= $alphabet[ ord( $bytes[ $i ] ) % $len ];
        }
        // Collision চেক — যদি অন্য কোনো ইউজারের সাথে মিলে যায়, আবার try করি।
        if ( ! epbd_ref_user_by_code( $code ) ) {
            return $code;
        }
    }
    // চরম unlikely fallback — timestamp suffix যোগ করি।
    return $code . strtoupper( substr( base_convert( (string) time(), 10, 32 ), -2 ) );
}

/** নতুন hashed ফরম্যাট কিনা চেক — ৮ ক্যারেক্টার, শুধু allowed alphabet। */
function epbd_ref_is_hashed_code( $code ) {
    return (bool) preg_match( '/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{8}$/', strtoupper( (string) $code ) );
}

/**
 * 🔒 ref_code ↔ email mapping দেখার একমাত্র অনুমতি — শুধু সাইট অ্যাডমিন।
 * সব জায়গায় email রেন্ডারের আগে এই গেট চেক করতে হবে; ফলে অ্যাডমিন
 * টেমপ্লেট ভুলে কোনো non-admin scope-এ reuse হলেও mapping leak হবে না।
 */
function epbd_ref_can_view_mapping() {
    return is_user_logged_in() && current_user_can( 'manage_options' );
}

function epbd_ref_user_by_code( $code ) {
    $code = sanitize_title( (string) $code );
    if ( ! $code ) return 0;
    // hashed code uppercase এ স্টোর হয়, কিন্তু URL এ যেকোনো case আসতে পারে।
    $candidates = array_unique( array( $code, strtoupper( $code ), strtolower( $code ) ) );
    foreach ( $candidates as $c ) {
        $users = get_users( array(
            'meta_key'   => 'epbd_ref_code',
            'meta_value' => $c,
            'number'     => 1,
            'fields'     => 'ID',
        ) );
        if ( $users ) return (int) $users[0];
    }
    return 0;
}

/**
 * পুরাতন email/username-based ref code থেকে user_id লুকআপ —
 * backward compat 301 redirect এর জন্য।
 */
function epbd_ref_user_by_legacy_code( $code ) {
    $code = sanitize_title( (string) $code );
    if ( ! $code ) return 0;
    $users = get_users( array(
        'meta_key'   => 'epbd_ref_code_legacy',
        'meta_value' => $code,
        'number'     => 1,
        'fields'     => 'ID',
    ) );
    return $users ? (int) $users[0] : 0;
}

/**
 * Brute-force ঠেকাতে IP-based rate limit — প্রতি মিনিটে ১০ ref lookup এর বেশি না।
 * Transient counter ব্যবহার করছি (object cache থাকলে fast)।
 */
function epbd_ref_rate_limited() {
    $ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-fA-F:.]/', '', $_SERVER['REMOTE_ADDR'] ) : '0';
    $key = 'epbd_ref_rl_' . md5( $ip );
    $hit = (int) get_transient( $key );
    if ( $hit >= 10 ) return true;
    set_transient( $key, $hit + 1, MINUTE_IN_SECONDS );
    return false;
}

function epbd_ref_link( $user_id ) {
    $code = epbd_ref_code_for( $user_id );
    if ( ! $code ) return '';
    $base = home_url( '/' );
    // Defensive: db / WP_HOME constant sometimes carries a stray space
    // (e.g. "https://Themes Plugin.net") — normalise host before use.
    $base = str_replace( ' ', '', $base );
    $parts = wp_parse_url( $base );
    if ( ! empty( $parts['host'] ) ) {
        $base = str_replace( $parts['host'], strtolower( $parts['host'] ), $base );
    }
    return add_query_arg( 'ref', $code, $base );
}

/* =========================================================
 * 2. Cookie capture (?ref=CODE)
 * =======================================================*/

add_action( 'init', function () {
    if ( empty( $_GET['ref'] ) || is_admin() ) return;
    $opts = epbd_ref_opts();
    if ( empty( $opts['enabled'] ) ) return;
    // Rate limit: ১ IP থেকে প্রতি মিনিটে ১০ এর বেশি ref হ্যান্ডেল করব না।
    if ( epbd_ref_rate_limited() ) return;
    $code = sanitize_title( wp_unslash( $_GET['ref'] ) );
    if ( ! $code ) return;
    $uid  = epbd_ref_user_by_code( $code );

    // 🔁 Backward compatibility — পুরাতন email-style code এলে user খুঁজে
    // নতুন hashed code এ 301 redirect করি যাতে আগের শেয়ার করা লিংক না ভাঙে
    // এবং URL এ ইমেইল আর leak না হয়।
    if ( ! $uid && ! epbd_ref_is_hashed_code( $code ) ) {
        $legacy_uid = epbd_ref_user_by_legacy_code( $code );
        if ( $legacy_uid ) {
            $new_code = epbd_ref_code_for( $legacy_uid );
            if ( $new_code ) {
                $target = add_query_arg( 'ref', $new_code, home_url( add_query_arg( array( 'ref' => false ), $_SERVER['REQUEST_URI'] ?? '/' ) ) );
                wp_safe_redirect( $target, 301 );
                exit;
            }
        }
        return; // অজানা/invalid code — চুপচাপ ignore (404 না)।
    }
    if ( ! $uid ) return;
    // Don't tag the user with their own code.
    if ( is_user_logged_in() && get_current_user_id() === $uid ) return;

    // Self-referral guard: visitor's IP+UA matches a known fingerprint of
    // the referrer (same device/IP at some point) → don't even drop the cookie.
    if ( ! empty( $opts['block_same_ip'] ) ) {
        $bypass = epbd_ref_guard_bypass_reason( $uid, $code );
        if ( $bypass === '' && epbd_ref_is_self_referral_fp( $uid ) ) {
            epbd_ref_guard_log( 'block', $uid, $code, 'fp-match', 'cookie' );
            return;
        }
        if ( $bypass !== '' && epbd_ref_is_self_referral_fp( $uid ) ) {
            epbd_ref_guard_log( 'bypass', $uid, $code, $bypass, 'cookie' );
        }
    }

    $days = max( 1, (int) $opts['cookie_days'] );
    setcookie( 'epbd_ref', $code, time() + DAY_IN_SECONDS * $days, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
    $_COOKIE['epbd_ref'] = $code; // make it visible same-request
} );

/* =========================================================
 * 3. Tag order with referrer at creation time
 * =======================================================*/

add_action( 'save_post_prolex_order', function ( $post_id, $post, $update ) {
    if ( $update )                              return;
    if ( wp_is_post_revision( $post_id ) )      return;
    if ( get_post_meta( $post_id, '_po_referrer_id', true ) ) return;
    $opts = epbd_ref_opts();
    if ( empty( $opts['enabled'] ) ) return;

    $code = isset( $_COOKIE['epbd_ref'] ) ? sanitize_title( wp_unslash( $_COOKIE['epbd_ref'] ) ) : '';
    if ( ! $code ) {
        epbd_ref_trail( $post_id, 'no-cookie', 'No epbd_ref cookie present at order creation — no referrer to credit.' );
        return;
    }
    $ref_uid = epbd_ref_user_by_code( $code );
    if ( ! $ref_uid ) {
        epbd_ref_trail( $post_id, 'unknown-code', 'Cookie code did not resolve to a user.', array( 'code' => $code ) );
        return;
    }

    // Don't credit self-referrals.
    $buyer = (int) $post->post_author;
    if ( ! $buyer ) {
        $email = get_post_meta( $post_id, '_po_email', true );
        $buyer = function_exists( 'epbd_credit_user_by_email' ) ? epbd_credit_user_by_email( $email ) : 0;
    }
    if ( $buyer && $buyer === $ref_uid ) {
        epbd_ref_trail( $post_id, 'self-buyer', 'Buyer account is the referrer — self-referral, no credit.', array( 'buyer' => $buyer, 'ref_uid' => $ref_uid ) );
        return;
    }

    // Second line of defence: same fingerprint as referrer → block & log.
    if ( ! empty( $opts['block_same_ip'] ) ) {
        $bypass = epbd_ref_guard_bypass_reason( $ref_uid, $code );
        if ( $bypass === '' && epbd_ref_is_self_referral_fp( $ref_uid ) ) {
            update_post_meta( $post_id, '_po_referrer_blocked', 'self-ip-ua' );
            epbd_ref_guard_log( 'block', $ref_uid, $code, 'fp-match', 'order#' . $post_id );
            epbd_ref_trail( $post_id, 'self-fp-blocked', 'Buyer fingerprint (IP+UA) matches a known referrer fingerprint — credit blocked.', array( 'ref_uid' => $ref_uid, 'code' => $code ) );
            return;
        }
        if ( $bypass !== '' && epbd_ref_is_self_referral_fp( $ref_uid ) ) {
            update_post_meta( $post_id, '_po_referrer_bypass', $bypass );
            epbd_ref_guard_log( 'bypass', $ref_uid, $code, $bypass, 'order#' . $post_id );
            epbd_ref_trail( $post_id, 'self-fp-bypassed', 'FP matched but allow-list bypass active — credit will be paid.', array( 'reason' => $bypass, 'ref_uid' => $ref_uid, 'code' => $code ) );
        }
    }

    update_post_meta( $post_id, '_po_referrer_id',   $ref_uid );
    update_post_meta( $post_id, '_po_referrer_code', $code );
    epbd_ref_trail( $post_id, 'tagged', 'Order tagged with referrer — awaiting completion to pay credit.', array( 'ref_uid' => $ref_uid, 'code' => $code ) );
}, 10, 3 );

/* =========================================================
 * 4. Pay referral on order completion / reverse on refund
 * =======================================================*/

add_action( 'updated_post_meta', function ( $meta_id, $post_id, $meta_key, $meta_value ) {
    if ( '_po_status' !== $meta_key ) return;
    if ( 'prolex_order' !== get_post_type( $post_id ) ) return;
    if ( (int) get_post_meta( $post_id, '_po_is_topup', true ) === 1 ) return;

    $ref_uid = (int) get_post_meta( $post_id, '_po_referrer_id', true );
    if ( ! $ref_uid ) return;

    $opts    = epbd_ref_opts();
    if ( empty( $opts['enabled'] ) ) return;

    $status  = strtolower( (string) $meta_value );
    $total   = (float) get_post_meta( $post_id, '_po_subtotal', true ); if ( $total <= 0 ) $total = (float) get_post_meta( $post_id, '_po_total', true );
    $pct     = max( 0, (float) $opts['percent'] );
    $bonus   = round( $total * $pct / 100, 2 );

    // ----- Pay -----
    if ( in_array( $status, array( 'completed', 'complete', 'paid', 'delivered' ), true ) ) {
        if ( get_post_meta( $post_id, '_epbd_ref_credited', true ) ) {
            epbd_ref_trail( $post_id, 'credit-skip-already', 'Credit was already paid earlier — idempotent skip.' );
            return;
        }
        if ( $total < (float) $opts['min_order'] ) {
            epbd_ref_trail( $post_id, 'credit-skip-min-order', 'Order total below minimum — no credit.', array( 'total' => $total, 'min' => $opts['min_order'] ) );
            return;
        }
        if ( $bonus <= 0 ) {
            epbd_ref_trail( $post_id, 'credit-skip-zero', 'Computed bonus is zero or negative.', array( 'pct' => $pct, 'total' => $total ) );
            return;
        }
        if ( ! function_exists( 'epbd_credit_adjust' ) ) {
            epbd_ref_trail( $post_id, 'credit-skip-no-fn', 'Wallet function epbd_credit_adjust() unavailable — cannot credit.' );
            return;
        }
        $r = epbd_credit_adjust(
            $ref_uid, $bonus, 'referral', '#' . $post_id,
            sprintf( 'Referral bonus %s%% of ৳%s (order #%d)', rtrim( rtrim( number_format( $pct, 2 ), '0' ), '.' ), number_format( $total, 2 ), $post_id ),
            $ref_uid
        );
        if ( ! is_wp_error( $r ) ) {
            update_post_meta( $post_id, '_epbd_ref_credited', $bonus );
            epbd_ref_trail( $post_id, 'credit-applied', sprintf( 'Credited ৳%s to user #%d (%s%% of ৳%s).', number_format( $bonus, 2 ), $ref_uid, rtrim( rtrim( number_format( $pct, 2 ), '0' ), '.' ), number_format( $total, 2 ) ), array( 'bonus' => $bonus, 'ref_uid' => $ref_uid, 'status' => $status ) );
        } else {
            epbd_ref_trail( $post_id, 'credit-error', 'Wallet rejected the credit.', array( 'err' => $r->get_error_message() ) );
        }
        return;
    }

    // ----- Reverse on refund -----
    if ( in_array( $status, array( 'refunded', 'refund', 'cancelled', 'canceled' ), true ) ) {
        $paid = (float) get_post_meta( $post_id, '_epbd_ref_credited', true );
        if ( $paid <= 0 ) {
            epbd_ref_trail( $post_id, 'reverse-skip-no-paid', 'No prior credit to reverse.', array( 'status' => $status ) );
            return;
        }
        if ( get_post_meta( $post_id, '_epbd_ref_reversed', true ) ) {
            epbd_ref_trail( $post_id, 'reverse-skip-already', 'Credit already reversed earlier.' );
            return;
        }
        if ( ! function_exists( 'epbd_credit_adjust' ) ) {
            epbd_ref_trail( $post_id, 'credit-skip-no-fn', 'Wallet function unavailable — cannot reverse.' );
            return;
        }
        $r = epbd_credit_adjust(
            $ref_uid, -1 * $paid, 'referral', '#' . $post_id,
            sprintf( 'Referral bonus reversed (order #%d %s)', $post_id, $status ),
            $ref_uid
        );
        if ( ! is_wp_error( $r ) ) {
            update_post_meta( $post_id, '_epbd_ref_reversed', $paid );
            epbd_ref_trail( $post_id, 'reverse-applied', sprintf( 'Reversed ৳%s from user #%d.', number_format( $paid, 2 ), $ref_uid ), array( 'amount' => $paid, 'status' => $status ) );
        } else {
            epbd_ref_trail( $post_id, 'credit-error', 'Wallet rejected the reversal.', array( 'err' => $r->get_error_message() ) );
        }
    }
}, 10, 4 );
/* Also fire on first-time set (added_post_meta) — fixes silent skip of
 * referral payout when the order is stamped with _po_status the FIRST time
 * (WP fires added_post_meta, not updated_post_meta, in that case). */
add_action( 'added_post_meta', function ( $meta_id, $post_id, $meta_key, $meta_value ) {
    if ( '_po_status' !== $meta_key ) return;
    if ( 'prolex_order' !== get_post_type( $post_id ) ) return;
    if ( (int) get_post_meta( $post_id, '_po_is_topup', true ) === 1 ) return;
    $ref_uid = (int) get_post_meta( $post_id, '_po_referrer_id', true );
    if ( ! $ref_uid ) return;
    $opts   = epbd_ref_opts();
    if ( empty( $opts['enabled'] ) ) return;
    $status = strtolower( (string) $meta_value );
    $total  = (float) get_post_meta( $post_id, '_po_subtotal', true ); if ( $total <= 0 ) $total = (float) get_post_meta( $post_id, '_po_total', true );
    $pct    = max( 0, (float) $opts['percent'] );
    $bonus  = round( $total * $pct / 100, 2 );
    if ( ! in_array( $status, array( 'completed', 'complete', 'paid', 'delivered' ), true ) ) return;
    if ( get_post_meta( $post_id, '_epbd_ref_credited', true ) ) {
        epbd_ref_trail( $post_id, 'credit-skip-already', 'Already credited (first-time status set).' );
        return;
    }
    if ( $total < (float) $opts['min_order'] || $bonus <= 0 ) {
        epbd_ref_trail( $post_id, 'credit-skip-zero', 'Total below min or bonus zero (first-time status set).', array( 'total' => $total, 'bonus' => $bonus, 'min' => $opts['min_order'] ) );
        return;
    }
    if ( ! function_exists( 'epbd_credit_adjust' ) ) {
        epbd_ref_trail( $post_id, 'credit-skip-no-fn', 'Wallet function unavailable (first-time status set).' );
        return;
    }
    $r = epbd_credit_adjust(
        $ref_uid, $bonus, 'referral', '#' . $post_id,
        sprintf( 'Referral bonus %s%% of ৳%s (order #%d)', rtrim( rtrim( number_format( $pct, 2 ), '0' ), '.' ), number_format( $total, 2 ), $post_id ),
        $ref_uid
    );
    if ( ! is_wp_error( $r ) ) {
        update_post_meta( $post_id, '_epbd_ref_credited', $bonus );
        epbd_ref_trail( $post_id, 'credit-applied', sprintf( 'Credited ৳%s to user #%d (first-time status=%s).', number_format( $bonus, 2 ), $ref_uid, $status ), array( 'bonus' => $bonus, 'ref_uid' => $ref_uid ) );
    } else {
        epbd_ref_trail( $post_id, 'credit-error', 'Wallet rejected the credit (first-time).', array( 'err' => $r->get_error_message() ) );
    }
}, 10, 4 );

/* =========================================================
 * 4b. Email notification to referrer on status change
 *     (Completed / Paid / Refunded) — idempotent per status.
 * =======================================================*/

/**
 * Per-user email notification preferences.
 *
 * Stored in user_meta keys:
 *   epbd_ref_email_completed  (1/0, default 1)
 *   epbd_ref_email_paid       (1/0, default 1)
 *   epbd_ref_email_refunded   (1/0, default 1)
 *   epbd_ref_email_freq       ('instant' | 'daily' | 'off', default 'instant')
 */
function epbd_ref_user_pref( $uid ) {
    $uid = (int) $uid;
    $defaults = array(
        'completed' => 1,
        'paid'      => 1,
        'refunded'  => 1,
        'freq'      => 'instant',
    );
    if ( ! $uid ) return $defaults;
    $c = get_user_meta( $uid, 'epbd_ref_email_completed', true );
    $p = get_user_meta( $uid, 'epbd_ref_email_paid', true );
    $r = get_user_meta( $uid, 'epbd_ref_email_refunded', true );
    $f = (string) get_user_meta( $uid, 'epbd_ref_email_freq', true );
    return array(
        'completed' => ( $c === '' ) ? 1 : (int) $c,
        'paid'      => ( $p === '' ) ? 1 : (int) $p,
        'refunded'  => ( $r === '' ) ? 1 : (int) $r,
        'freq'      => in_array( $f, array( 'instant', 'daily', 'off' ), true ) ? $f : 'instant',
    );
}

function epbd_ref_status_email( $post_id, $raw_status ) {
    if ( 'prolex_order' !== get_post_type( $post_id ) ) return;
    if ( (int) get_post_meta( $post_id, '_po_is_topup', true ) === 1 ) return;

    $ref_uid = (int) get_post_meta( $post_id, '_po_referrer_id', true );
    if ( ! $ref_uid ) return;

    $opts = epbd_ref_opts();
    if ( empty( $opts['enabled'] ) ) return;

    $status = strtolower( (string) $raw_status );
    $bucket = '';
    if ( in_array( $status, array( 'completed', 'complete', 'delivered' ), true ) ) $bucket = 'completed';
    elseif ( in_array( $status, array( 'paid' ), true ) )                            $bucket = 'paid';
    elseif ( in_array( $status, array( 'refunded', 'refund', 'cancelled', 'canceled' ), true ) ) $bucket = 'refunded';
    if ( ! $bucket ) return;

    // Per-user preferences gate.
    $pref = epbd_ref_user_pref( $ref_uid );
    if ( 'off' === $pref['freq'] ) return;
    if ( empty( $pref[ $bucket ] ) ) return;

    // Idempotent per status bucket.
    $flag = '_epbd_ref_emailed_' . $bucket;
    if ( get_post_meta( $post_id, $flag, true ) ) return;

    $user = get_user_by( 'id', $ref_uid );
    if ( ! $user || empty( $user->user_email ) ) return;

    $total = (float) get_post_meta( $post_id, '_po_subtotal', true );
    if ( $total <= 0 ) $total = (float) get_post_meta( $post_id, '_po_total', true );
    $pct    = max( 0, (float) $opts['percent'] );
    $bonus  = round( $total * $pct / 100, 2 );
    $client = (string) get_post_meta( $post_id, '_po_client_name', true );
    if ( ! $client ) {
        $cust_id = (int) get_post_meta( $post_id, '_po_user_id', true );
        if ( $cust_id ) {
            $cu = get_user_by( 'id', $cust_id );
            if ( $cu ) $client = $cu->display_name ?: $cu->user_login;
        }
    }
    if ( ! $client ) $client = __( 'একজন ক্লায়েন্ট', 'prolex' );

    $site       = get_bloginfo( 'name' );
    $dash_url   = home_url( '/referral/' );
    $name       = $user->display_name ?: $user->user_login;
    $order_no   = '#' . $post_id;
    $amount_str = '৳' . number_format( $total, 2 );
    $bonus_str  = '৳' . number_format( $bonus, 2 );

    if ( 'completed' === $bucket ) {
        $subject = sprintf( '[%s] 🎉 রেফারেল কমিশন ক্রেডিট হয়েছে — %s (Order %s)', $site, $bonus_str, $order_no );
        $intro   = sprintf( 'আপনার রেফার করা অর্ডার %s সম্পন্ন হয়েছে। কমিশন %s আপনার ওয়ালেটে যোগ হয়েছে।', $order_no, $bonus_str );
    } elseif ( 'paid' === $bucket ) {
        $subject = sprintf( '[%s] 💵 রেফারেল অর্ডার পরিশোধিত হয়েছে — %s (Order %s)', $site, $bonus_str, $order_no );
        $intro   = sprintf( 'আপনার রেফার করা অর্ডার %s পরিশোধিত হয়েছে। প্রত্যাশিত কমিশন: %s।', $order_no, $bonus_str );
    } else { // refunded
        $subject = sprintf( '[%s] ↩️ রেফারেল কমিশন ফেরত নেওয়া হয়েছে (Order %s)', $site, $order_no );
        $intro   = sprintf( 'অর্ডার %s রিফান্ড/ক্যানসেল হওয়ায় পূর্বে প্রদত্ত রেফারেল কমিশন ফেরত নেওয়া হয়েছে।', $order_no );
    }

    $html  = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#ffffff;color:#0f172a">';
    $html .= '<h2 style="margin:0 0 12px;font-size:20px">' . esc_html( $subject ) . '</h2>';
    $html .= '<p style="margin:0 0 14px;font-size:15px">' . sprintf( esc_html__( 'হ্যালো %s,', 'prolex' ), esc_html( $name ) ) . '</p>';
    $html .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.55">' . esc_html( $intro ) . '</p>';
    $html .= '<table style="width:100%;border-collapse:collapse;margin:14px 0;font-size:14px">';
    $html .= '<tr><td style="padding:8px;border:1px solid #e2e8f0;background:#f8fafc">Order</td><td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( $order_no ) . '</td></tr>';
    $html .= '<tr><td style="padding:8px;border:1px solid #e2e8f0;background:#f8fafc">Client</td><td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( $client ) . '</td></tr>';
    $html .= '<tr><td style="padding:8px;border:1px solid #e2e8f0;background:#f8fafc">Order Amount</td><td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( $amount_str ) . '</td></tr>';
    $html .= '<tr><td style="padding:8px;border:1px solid #e2e8f0;background:#f8fafc">Status</td><td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( ucfirst( $bucket ) ) . '</td></tr>';
    $html .= '<tr><td style="padding:8px;border:1px solid #e2e8f0;background:#f8fafc">Commission</td><td style="padding:8px;border:1px solid #e2e8f0"><strong>' . esc_html( $bonus_str ) . '</strong></td></tr>';
    $html .= '</table>';
    $html .= '<p style="margin:18px 0"><a href="' . esc_url( $dash_url ) . '" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600">রেফারেল ড্যাশবোর্ড দেখুন</a></p>';
    $html .= '<p style="margin:18px 0 0;font-size:12px;color:#64748b">' . esc_html( $site ) . ' — Referral Program</p>';
    $html .= '</div>';

    $headers = array( 'Content-Type: text/html; charset=UTF-8' );

    if ( 'daily' === $pref['freq'] ) {
        // Queue for the next daily digest instead of sending now.
        $queue = get_user_meta( $ref_uid, '_epbd_ref_email_queue', true );
        if ( ! is_array( $queue ) ) $queue = array();
        $queue[] = array(
            'post_id'   => (int) $post_id,
            'bucket'    => $bucket,
            'order_no'  => $order_no,
            'client'    => $client,
            'amount'    => $amount_str,
            'bonus'     => $bonus_str,
            'intro'     => $intro,
            'ts'        => current_time( 'mysql' ),
        );
        update_user_meta( $ref_uid, '_epbd_ref_email_queue', $queue );
        update_post_meta( $post_id, $flag, 'queued@' . current_time( 'mysql' ) );
        return;
    }

    $sent = wp_mail( $user->user_email, $subject, $html, $headers );
    if ( $sent ) {
        update_post_meta( $post_id, $flag, current_time( 'mysql' ) );
    }
}

add_action( 'updated_post_meta', function ( $meta_id, $post_id, $meta_key, $meta_value ) {
    if ( '_po_status' !== $meta_key ) return;
    epbd_ref_status_email( $post_id, $meta_value );
}, 20, 4 );
add_action( 'added_post_meta', function ( $meta_id, $post_id, $meta_key, $meta_value ) {
    if ( '_po_status' !== $meta_key ) return;
    epbd_ref_status_email( $post_id, $meta_value );
}, 20, 4 );

/* =========================================================
 * 4c. Daily digest cron — flushes queued notifications.
 * =======================================================*/

add_filter( 'cron_schedules', function ( $s ) {
    if ( empty( $s['daily'] ) ) {
        $s['daily'] = array( 'interval' => DAY_IN_SECONDS, 'display' => __( 'Once Daily' ) );
    }
    return $s;
} );

add_action( 'init', function () {
    if ( ! wp_next_scheduled( 'epbd_ref_daily_digest' ) ) {
        wp_schedule_event( time() + 300, 'daily', 'epbd_ref_daily_digest' );
    }
} );

add_action( 'epbd_ref_daily_digest', 'epbd_ref_flush_digest_queues' );

function epbd_ref_flush_digest_queues() {
    $users = get_users( array(
        'meta_key'    => '_epbd_ref_email_queue',
        'fields'      => array( 'ID', 'user_email', 'display_name', 'user_login' ),
        'number'      => 500,
    ) );
    if ( ! $users ) return;
    $site     = get_bloginfo( 'name' );
    $dash_url = home_url( '/referral/' );
    foreach ( $users as $u ) {
        $queue = get_user_meta( $u->ID, '_epbd_ref_email_queue', true );
        if ( ! is_array( $queue ) || ! $queue ) {
            delete_user_meta( $u->ID, '_epbd_ref_email_queue' );
            continue;
        }
        $pref = epbd_ref_user_pref( $u->ID );
        if ( 'daily' !== $pref['freq'] || empty( $u->user_email ) ) {
            // User switched to instant/off — drop queue silently.
            delete_user_meta( $u->ID, '_epbd_ref_email_queue' );
            continue;
        }
        $name    = $u->display_name ?: $u->user_login;
        $count   = count( $queue );
        $subject = sprintf( '[%s] 📬 রেফারেল ডেইলি ডাইজেস্ট — %d আপডেট', $site, $count );
        $html  = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:0 auto;padding:24px;background:#ffffff;color:#0f172a">';
        $html .= '<h2 style="margin:0 0 12px;font-size:20px">📬 রেফারেল ডেইলি ডাইজেস্ট</h2>';
        $html .= '<p style="margin:0 0 14px;font-size:15px">' . sprintf( esc_html__( 'হ্যালো %s, গত ২৪ ঘণ্টায় আপনার রেফার করা অর্ডারের আপডেট:', 'prolex' ), esc_html( $name ) ) . '</p>';
        $html .= '<table style="width:100%;border-collapse:collapse;font-size:13px;margin:8px 0 16px">';
        $html .= '<thead><tr style="background:#f1f5f9"><th style="padding:8px;border:1px solid #e2e8f0;text-align:left">Order</th><th style="padding:8px;border:1px solid #e2e8f0;text-align:left">Client</th><th style="padding:8px;border:1px solid #e2e8f0;text-align:left">Status</th><th style="padding:8px;border:1px solid #e2e8f0;text-align:right">Amount</th><th style="padding:8px;border:1px solid #e2e8f0;text-align:right">Commission</th></tr></thead><tbody>';
        foreach ( $queue as $row ) {
            $html .= '<tr>';
            $html .= '<td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( $row['order_no'] ?? '' ) . '</td>';
            $html .= '<td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( $row['client'] ?? '' ) . '</td>';
            $html .= '<td style="padding:8px;border:1px solid #e2e8f0">' . esc_html( ucfirst( (string) ( $row['bucket'] ?? '' ) ) ) . '</td>';
            $html .= '<td style="padding:8px;border:1px solid #e2e8f0;text-align:right">' . esc_html( $row['amount'] ?? '' ) . '</td>';
            $html .= '<td style="padding:8px;border:1px solid #e2e8f0;text-align:right"><strong>' . esc_html( $row['bonus'] ?? '' ) . '</strong></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        $html .= '<p style="margin:18px 0"><a href="' . esc_url( $dash_url ) . '" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600">রেফারেল ড্যাশবোর্ড দেখুন</a></p>';
        $html .= '<p style="margin:18px 0 0;font-size:12px;color:#64748b">' . esc_html( $site ) . ' — Referral Program · daily digest</p>';
        $html .= '</div>';
        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $sent = wp_mail( $u->user_email, $subject, $html, $headers );
        if ( $sent ) {
            delete_user_meta( $u->ID, '_epbd_ref_email_queue' );
        }
    }
}

/* =========================================================
 * 4d. Settings POST handler (from /referral/ panel).
 * =======================================================*/

add_action( 'init', function () {
    if ( empty( $_POST['epbd_ref_pref_save'] ) ) return;
    if ( ! is_user_logged_in() ) return;
    if ( ! isset( $_POST['_epbd_ref_pref_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_epbd_ref_pref_nonce'] ) ), 'epbd_ref_pref_save' ) ) return;
    $uid = get_current_user_id();
    $freq = isset( $_POST['epbd_ref_email_freq'] ) ? sanitize_key( wp_unslash( $_POST['epbd_ref_email_freq'] ) ) : 'instant';
    if ( ! in_array( $freq, array( 'instant', 'daily', 'off' ), true ) ) $freq = 'instant';
    update_user_meta( $uid, 'epbd_ref_email_freq', $freq );
    update_user_meta( $uid, 'epbd_ref_email_completed', isset( $_POST['epbd_ref_email_completed'] ) ? 1 : 0 );
    update_user_meta( $uid, 'epbd_ref_email_paid',      isset( $_POST['epbd_ref_email_paid'] )      ? 1 : 0 );
    update_user_meta( $uid, 'epbd_ref_email_refunded',  isset( $_POST['epbd_ref_email_refunded'] )  ? 1 : 0 );
    $redirect = add_query_arg( 'epbd_ref_pref', 'saved', wp_get_referer() ?: home_url( '/referral/' ) );
    wp_safe_redirect( $redirect );
    exit;
} );

/* =========================================================
 * 5. Customer shortcode [epbd_referral]
 * =======================================================*/

add_shortcode( 'epbd_referral', function () {
    if ( ! is_user_logged_in() ) {
        return '<div class="pp-alert pp-alert--info" style="padding:14px;border:1px solid #bfdbfe;background:#eff6ff;border-radius:10px">' .
            esc_html__( 'রেফারেল লিংক দেখতে লগইন করুন।', 'prolex' ) . '</div>';
    }
    $opts = epbd_ref_opts();
    if ( empty( $opts['enabled'] ) ) {
        return '<p>' . esc_html__( 'Referral program is currently disabled.', 'prolex' ) . '</p>';
    }
    $uid  = get_current_user_id();
    $link = epbd_ref_link( $uid );
    $code = epbd_ref_code_for( $uid );

    // Stats: count orders + sum bonus.
    $q = new WP_Query( array(
        'post_type'      => 'prolex_order',
        'post_status'    => 'any',
        'posts_per_page' => 50,
        'meta_query'     => array(
            array( 'key' => '_po_referrer_id', 'value' => $uid, 'compare' => '=' ),
        ),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ) );
    $orders   = $q->posts;
    $earned   = 0.0;
    $pending  = 0.0;
    $reversed_total = 0.0;
    $gross_sales = 0.0;
    $unique_clients = array();
    $status_counts  = array(
        'completed'  => 0,
        'paid'       => 0,
        'processing' => 0,
        'pending'    => 0,
        'cancelled'  => 0,
        'refunded'   => 0,
        'other'      => 0,
    );
    $this_month_earned = 0.0;
    $month_key  = gmdate( 'Y-m' );
    foreach ( $orders as $p ) {
        $paid     = (float) get_post_meta( $p->ID, '_epbd_ref_credited', true );
        $reversed = (float) get_post_meta( $p->ID, '_epbd_ref_reversed', true );
        $earned  += max( 0, $paid - $reversed );
        $reversed_total += $reversed;
        $gross_sales    += (float) get_post_meta( $p->ID, '_po_total', true );

        $em = strtolower( trim( (string) get_post_meta( $p->ID, '_po_email', true ) ) );
        if ( $em ) { $unique_clients[ $em ] = true; }

        $st = strtolower( (string) get_post_meta( $p->ID, '_po_status', true ) );
        if ( isset( $status_counts[ $st ] ) ) { $status_counts[ $st ]++; }
        else { $status_counts['other']++; }

        if ( ! $paid && in_array( $st, array( 'pending', 'processing', 'paid' ), true ) ) {
            $pending += round( (float) get_post_meta( $p->ID, '_po_total', true ) * (float) $opts['percent'] / 100, 2 );
        }

        if ( $paid && strpos( (string) $p->post_date_gmt, $month_key ) === 0 ) {
            $this_month_earned += max( 0, $paid - $reversed );
        }
    }
    $total_refs    = count( $orders );
    $unique_count  = count( $unique_clients );
    $conversion    = ( $total_refs > 0 ) ? round( ( $status_counts['completed'] / $total_refs ) * 100, 1 ) : 0;
    $avg_order     = ( $total_refs > 0 ) ? ( $gross_sales / $total_refs ) : 0;

    $pct = rtrim( rtrim( number_format( (float) $opts['percent'], 2 ), '0' ), '.' );

    ob_start(); ?>
    <div class="epbd-ref-card" style="border:1px solid #e5e7eb;background:#fff;border-radius:14px;padding:18px 20px;margin:12px 0">
        <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start">
            <div style="flex:1 1 280px">
                <div style="font-size:13px;color:#6b7280">আপনার referral link</div>
                <div style="display:flex;gap:8px;margin-top:6px">
                    <input type="text" readonly value="<?php echo esc_attr( $link ); ?>" id="epbd-ref-link"
                           style="flex:1;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-family:monospace;font-size:13px;background:#f9fafb">
                    <button type="button" onclick="(function(){var i=document.getElementById('epbd-ref-link');i.select();document.execCommand('copy');this.textContent='Copied!';setTimeout(function(){this.textContent='Copy';}.bind(this),1500);}).call(this)"
                            style="padding:10px 16px;border:none;background:#2563eb;color:#fff;border-radius:8px;font-weight:600;cursor:pointer">Copy</button>
                </div>
                <p style="margin:8px 0 0;color:#475569;font-size:13px">
                    এই লিংক বন্ধুর সাথে শেয়ার করুন। সে এই লিংক ব্যবহার করে কেনাকাটা করলে অর্ডার <strong>completed</strong> হওয়ার সাথে সাথে আপনি অটোমেটিক <strong><?php echo esc_html( $pct ); ?>%</strong> credit পাবেন।
                </p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;flex:1 1 360px">
                <div style="background:#dcfce7;border-radius:10px;padding:12px;text-align:center" title="সর্বমোট কমিশন পেয়েছেন (reversal বাদ)">
                    <div style="font-size:11px;color:#166534;text-transform:uppercase;letter-spacing:.3px">💰 মোট আয়</div>
                    <div style="font-size:22px;font-weight:700;color:#166534">৳<?php echo esc_html( number_format( $earned, 2 ) ); ?></div>
                </div>
                <div style="background:#fef3c7;border-radius:10px;padding:12px;text-align:center" title="অর্ডার complete হলে যা পাবেন">
                    <div style="font-size:11px;color:#92400e;text-transform:uppercase;letter-spacing:.3px">⏳ পেন্ডিং</div>
                    <div style="font-size:22px;font-weight:700;color:#92400e">৳<?php echo esc_html( number_format( $pending, 2 ) ); ?></div>
                </div>
                <div style="background:#dbeafe;border-radius:10px;padding:12px;text-align:center" title="চলতি মাসে কমিশন">
                    <div style="font-size:11px;color:#1e3a8a;text-transform:uppercase;letter-spacing:.3px">📅 এই মাসে</div>
                    <div style="font-size:22px;font-weight:700;color:#1e3a8a">৳<?php echo esc_html( number_format( $this_month_earned, 2 ) ); ?></div>
                </div>
            </div>
        </div>

        <!-- Referral Dashboard Stats Row -->
        <div style="margin-top:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px">
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;text-align:center">
                <div style="font-size:11px;color:#64748b;text-transform:uppercase">🔗 মোট রেফার</div>
                <div style="font-size:20px;font-weight:700;color:#0f172a"><?php echo (int) $total_refs; ?></div>
            </div>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;text-align:center">
                <div style="font-size:11px;color:#64748b;text-transform:uppercase">👥 ইউনিক ক্লায়েন্ট</div>
                <div style="font-size:20px;font-weight:700;color:#0f172a"><?php echo (int) $unique_count; ?></div>
            </div>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px;text-align:center" title="Completed / Total Referrals">
                <div style="font-size:11px;color:#166534;text-transform:uppercase">✅ কনভার্শন</div>
                <div style="font-size:20px;font-weight:700;color:#166534"><?php echo esc_html( $conversion ); ?>%</div>
            </div>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;text-align:center">
                <div style="font-size:11px;color:#64748b;text-transform:uppercase">📊 মোট বিক্রি</div>
                <div style="font-size:20px;font-weight:700;color:#0f172a">৳<?php echo esc_html( number_format( $gross_sales, 0 ) ); ?></div>
            </div>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;text-align:center">
                <div style="font-size:11px;color:#64748b;text-transform:uppercase">🧾 গড় অর্ডার</div>
                <div style="font-size:20px;font-weight:700;color:#0f172a">৳<?php echo esc_html( number_format( $avg_order, 0 ) ); ?></div>
            </div>
            <?php if ( $reversed_total > 0 ) : ?>
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px;text-align:center" title="Refund/cancel-এ কাটা কমিশন">
                <div style="font-size:11px;color:#991b1b;text-transform:uppercase">↩️ Reversed</div>
                <div style="font-size:20px;font-weight:700;color:#991b1b">৳<?php echo esc_html( number_format( $reversed_total, 2 ) ); ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Status Breakdown -->
        <?php if ( $total_refs > 0 ) : ?>
        <div style="margin-top:14px">
            <div style="font-size:12px;color:#475569;margin-bottom:6px;font-weight:600">📋 অর্ডার স্ট্যাটাস</div>
            <div style="display:flex;flex-wrap:wrap;gap:8px">
                <?php
                $status_pills = array(
                    'completed'  => array( 'label' => '✅ Completed',  'bg' => '#dcfce7', 'fg' => '#166534' ),
                    'paid'       => array( 'label' => '💵 Paid',       'bg' => '#dbeafe', 'fg' => '#1e3a8a' ),
                    'processing' => array( 'label' => '⚙️ Processing', 'bg' => '#fef3c7', 'fg' => '#92400e' ),
                    'pending'    => array( 'label' => '⏳ Pending',    'bg' => '#fef3c7', 'fg' => '#92400e' ),
                    'cancelled'  => array( 'label' => '❌ Cancelled',  'bg' => '#fee2e2', 'fg' => '#991b1b' ),
                    'refunded'   => array( 'label' => '↩️ Refunded',   'bg' => '#fee2e2', 'fg' => '#991b1b' ),
                    'other'      => array( 'label' => '• Other',       'bg' => '#f1f5f9', 'fg' => '#475569' ),
                );
                foreach ( $status_pills as $key => $cfg ) {
                    if ( empty( $status_counts[ $key ] ) ) continue;
                    printf(
                        '<span style="background:%1$s;color:%2$s;padding:6px 12px;border-radius:999px;font-size:12px;font-weight:600">%3$s <strong>%4$d</strong></span>',
                        esc_attr( $cfg['bg'] ), esc_attr( $cfg['fg'] ),
                        esc_html( $cfg['label'] ), (int) $status_counts[ $key ]
                    );
                }
                ?>
            </div>
        </div>
        <?php endif; ?>

        <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
            <?php
            $share_text = rawurlencode( sprintf( '🎁 %s — দারুণ সব Premium WordPress Themes! আমার লিংক দিয়ে কিনুন: %s', wp_get_current_user()->display_name, $link ) );
            $links = array(
                'WhatsApp' => 'https://wa.me/?text=' . $share_text,
                'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $link ),
                'Telegram' => 'https://t.me/share/url?url=' . rawurlencode( $link ) . '&text=' . $share_text,
            );
            foreach ( $links as $n => $u ) : ?>
                <a href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"
                   style="padding:8px 14px;border:1px solid #d1d5db;border-radius:8px;text-decoration:none;color:#1f2937;font-size:13px;font-weight:600;background:#fff">Share via <?php echo esc_html( $n ); ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    $pref      = epbd_ref_user_pref( $uid );
    $freq      = $pref['freq'];
    $saved_msg = ( isset( $_GET['epbd_ref_pref'] ) && 'saved' === $_GET['epbd_ref_pref'] );
    $queue     = get_user_meta( $uid, '_epbd_ref_email_queue', true );
    $queued_n  = is_array( $queue ) ? count( $queue ) : 0;
    ?>
    <div class="epbd-ref-card" style="border:1px solid #e5e7eb;background:#fff;border-radius:14px;padding:18px 20px;margin:12px 0">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
            <h3 style="margin:0;font-size:16px;color:#0f172a">⚙️ ইমেইল নোটিফিকেশন সেটিংস</h3>
            <span style="font-size:12px;color:#64748b">— কোন স্ট্যাটাসে ইমেইল আসবে ও কত ঘন ঘন</span>
        </div>
        <?php if ( $saved_msg ) : ?>
            <div style="background:#dcfce7;border:1px solid #bbf7d0;color:#166534;padding:8px 12px;border-radius:8px;margin-bottom:10px;font-size:13px">✅ সেটিংস সংরক্ষিত হয়েছে।</div>
        <?php endif; ?>
        <form method="post" action="">
            <?php wp_nonce_field( 'epbd_ref_pref_save', '_epbd_ref_pref_nonce' ); ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;align-items:flex-start">
                <fieldset style="border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin:0">
                    <legend style="font-size:12px;color:#475569;padding:0 6px;font-weight:600">কোন স্ট্যাটাসে ইমেইল?</legend>
                    <label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:14px;color:#0f172a">
                        <input type="checkbox" name="epbd_ref_email_completed" value="1" <?php checked( $pref['completed'] ); ?>> ✅ Completed (কমিশন ক্রেডিট)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:14px;color:#0f172a">
                        <input type="checkbox" name="epbd_ref_email_paid" value="1" <?php checked( $pref['paid'] ); ?>> 💵 Paid (পরিশোধিত)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:14px;color:#0f172a">
                        <input type="checkbox" name="epbd_ref_email_refunded" value="1" <?php checked( $pref['refunded'] ); ?>> ↩️ Refunded / Cancelled
                    </label>
                </fieldset>
                <fieldset style="border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin:0">
                    <legend style="font-size:12px;color:#475569;padding:0 6px;font-weight:600">নোটিফিকেশন ফ্রিকোয়েন্সি</legend>
                    <label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:14px;color:#0f172a">
                        <input type="radio" name="epbd_ref_email_freq" value="instant" <?php checked( $freq, 'instant' ); ?>> ⚡ ইনস্ট্যান্ট — সাথে সাথে প্রতিটি আপডেটে আলাদা ইমেইল
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:14px;color:#0f172a">
                        <input type="radio" name="epbd_ref_email_freq" value="daily" <?php checked( $freq, 'daily' ); ?>> 📬 ডেইলি ডাইজেস্ট — দিনে একবার সব আপডেট একসাথে
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin:6px 0;font-size:14px;color:#0f172a">
                        <input type="radio" name="epbd_ref_email_freq" value="off" <?php checked( $freq, 'off' ); ?>> 🔕 বন্ধ — কোনো ইমেইল পাঠাবে না
                    </label>
                    <?php if ( 'daily' === $freq && $queued_n > 0 ) : ?>
                        <p style="margin:8px 0 0;font-size:12px;color:#64748b">⏳ পরবর্তী ডাইজেস্টে অপেক্ষমান: <strong><?php echo (int) $queued_n; ?></strong>টি আপডেট</p>
                    <?php endif; ?>
                </fieldset>
            </div>
            <div style="margin-top:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <button type="submit" name="epbd_ref_pref_save" value="1"
                        style="padding:10px 18px;border:none;background:#16a34a;color:#fff;border-radius:8px;font-weight:600;cursor:pointer">💾 সেটিংস সংরক্ষণ করুন</button>
                <span style="font-size:12px;color:#64748b">সেটিংস শুধু আপনার অ্যাকাউন্টের জন্য প্রযোজ্য।</span>
            </div>
        </form>
    </div>

    <h3 style="margin:16px 0 8px;font-size:15px;color:#334155">রেফার করা অর্ডার (last 50)</h3>
    <?php if ( ! $orders ) : ?>
        <p style="color:#64748b"><em>এখনো কেউ আপনার লিংক দিয়ে অর্ডার করেননি।</em></p>
    <?php else : ?>
    <p style="margin:0 0 8px;color:#64748b;font-size:12px">🔒 এই তালিকা শুধু আপনি দেখছেন — আপনার referral link থেকে আসা অর্ডারগুলোর details। অন্য কেউ access করতে পারবে না।</p>
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px">
        <thead><tr style="background:#f8fafc;color:#475569">
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">তারিখ</th>
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">Order</th>
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">ক্লায়েন্ট</th>
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">পণ্য</th>
            <th style="text-align:right;padding:8px 10px;border-bottom:1px solid #e5e7eb">Total</th>
            <th style="text-align:right;padding:8px 10px;border-bottom:1px solid #e5e7eb">আপনার Bonus</th>
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">Status</th>
        </tr></thead>
        <tbody>
        <?php foreach ( $orders as $p ) :
            $total    = (float) get_post_meta( $p->ID, '_po_total', true );
            $paid     = (float) get_post_meta( $p->ID, '_epbd_ref_credited', true );
            $reversed = (float) get_post_meta( $p->ID, '_epbd_ref_reversed', true );
            $st       = (string) get_post_meta( $p->ID, '_po_status', true );
            $bonus    = $paid ? max( 0, $paid - $reversed ) : round( $total * (float) $opts['percent'] / 100, 2 );
            $badge_bg = $paid && ! $reversed ? '#dcfce7' : ( $reversed ? '#fee2e2' : '#fef3c7' );
            $badge_fg = $paid && ! $reversed ? '#166534' : ( $reversed ? '#991b1b' : '#92400e' );
            $badge_tx = $paid && ! $reversed ? 'PAID' : ( $reversed ? 'REVERSED' : 'PENDING' );

            // 🔒 Privacy: referred buyer-এর email কখনো frontend-এ পাঠানো হবে না —
            // masked ফর্মেও না (domain leak করে)। শুধু display name দেখাব; সেটাও
            // না থাকলে "Guest" + order ID। ইমেইল mapping দেখার অনুমতি একমাত্র
            // সাইট অ্যাডমিনের — epbd_ref_can_view_mapping()।
            $buyer_name = trim( (string) get_post_meta( $p->ID, '_po_name', true ) );
            if ( $buyer_name === '' ) { $buyer_name = 'Guest #' . (int) $p->ID; }

            // Items: build a compact "Name ×qty" list, plus a tooltip with all details.
            $items = (array) get_post_meta( $p->ID, '_po_items', true );
            if ( ! is_array( $items ) ) { $items = array(); }
            $item_lines  = array();
            $item_titles = array();
            $count = 0;
            foreach ( $items as $it ) {
                if ( ! is_array( $it ) ) continue;
                $nm  = trim( (string) ( $it['name']  ?? '' ) );
                $qty = (int)  ( $it['qty']   ?? 1 );
                $pr  = (float)( $it['price'] ?? 0 );
                if ( $nm === '' ) continue;
                $count++;
                $tag = $qty > 1 ? ( $nm . ' ×' . $qty ) : $nm;
                if ( $count <= 2 ) {
                    $item_lines[] = $tag;
                }
                $item_titles[] = $tag . ' — ৳' . number_format( $pr, 2 );
            }
            $extra = $count - count( $item_lines );
            $items_html = $count === 0
                ? '<span style="color:#94a3b8">—</span>'
                : esc_html( implode( ', ', $item_lines ) ) . ( $extra > 0
                        ? ' <span style="color:#64748b;font-size:12px">+' . (int) $extra . ' more</span>'
                        : '' );
            ?>
            <tr>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9"><?php echo esc_html( mysql2date( 'd M, H:i', $p->post_date ) ); ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9">#<?php echo (int) $p->ID; ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9">
                    <div style="font-weight:600;color:#0f172a;font-size:13px"><?php echo esc_html( $buyer_name ); ?></div>
                    <div style="color:#94a3b8;font-size:11px;font-family:monospace" title="<?php echo esc_attr__( 'Privacy: ইমেইল কেবল সাইট অ্যাডমিন দেখতে পারেন।', 'prolex' ); ?>">
                        ✉️ (hidden)
                    </div>
                </td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;max-width:240px" title="<?php echo esc_attr( implode( "\n", $item_titles ) ); ?>">
                    <?php echo $items_html; ?>
                </td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:right;font-variant-numeric:tabular-nums">৳<?php echo esc_html( number_format( $total, 2 ) ); ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:600;color:#15803d;font-variant-numeric:tabular-nums">৳<?php echo esc_html( number_format( $bonus, 2 ) ); ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9">
                    <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:<?php echo esc_attr( $badge_bg ); ?>;color:<?php echo esc_attr( $badge_fg ); ?>;font-size:11px;font-weight:700"><?php echo esc_html( $badge_tx ); ?></span>
                    <span style="color:#94a3b8;font-size:12px;margin-left:6px"><?php echo esc_html( $st ); ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif;
    return ob_get_clean();
} );

/* =========================================================
 * 6. Auto-create /referral/ page on activation
 * =======================================================*/

add_action( 'after_switch_theme', function () {
    $opts = epbd_ref_opts();
    $slug = sanitize_title( $opts['page_slug'] ?: 'referral' );
    if ( get_page_by_path( $slug ) ) return;
    wp_insert_post( array(
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => 'Refer & Earn',
        'post_name'    => $slug,
        'post_content' => "<h2>Refer a Friend, Earn Store Credit 🎁</h2>\n[epbd_referral]",
    ) );
} );

/* =========================================================
 * 6b. Self-heal — if /referral/ exists but lost its content
 *      (shortcode stripped), restore the default body once.
 * =======================================================*/
add_action( 'admin_init', function () {
    $flag = 'epbd_ref_page_healed_v3';
    if ( get_option( $flag ) ) return;

    $opts = function_exists( 'epbd_ref_opts' ) ? epbd_ref_opts() : array();
    $slug = sanitize_title( ! empty( $opts['page_slug'] ) ? $opts['page_slug'] : 'referral' );
    $page = get_page_by_path( $slug );
    if ( ! $page ) { update_option( $flag, 1 ); return; }

    $body = (string) $page->post_content;
    if ( has_shortcode( $body, 'epbd_referral' ) ) {
        update_option( $flag, 1 );
        return;
    }

    $injected = trim( $body );
    if ( $injected === '' ) {
        $injected = "<h2>Refer a Friend, Earn Store Credit 🎁</h2>\n[epbd_referral]";
    } else {
        $injected .= "\n\n[epbd_referral]";
    }
    wp_update_post( array(
        'ID'           => $page->ID,
        'post_title'   => $page->post_title ?: 'Refer & Earn',
        'post_content' => $injected,
    ) );
    update_option( $flag, 1 );
} );

/* =========================================================
 * 6c. Runtime safety net — if /referral/ page is rendered
 *      without the shortcode (manual edit / empty body),
 *      auto-append it at output time so the UI is NEVER blank.
 * =======================================================*/
add_filter( 'the_content', function ( $content ) {
    // EPBD-REF-FILTER-MARKER-V1
    if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }
    $opts = function_exists( 'epbd_ref_opts' ) ? epbd_ref_opts() : array();
    $slug = sanitize_title( ! empty( $opts['page_slug'] ) ? $opts['page_slug'] : 'referral' );
    $post = get_post();
    if ( ! $post || $post->post_name !== $slug ) {
        return $content . "\n<!-- epbd-ref-filter: skipped (slug={$slug}, post=" . ( $post ? $post->post_name : 'none' ) . ") -->";
    }
    if ( has_shortcode( (string) $content, 'epbd_referral' ) ) return $content;
    $inject = "\n<!-- epbd-ref-filter: injecting -->\n<h2>Refer a Friend, Earn Store Credit 🎁</h2>\n" . do_shortcode( '[epbd_referral]' );
    return $content . $inject;
}, 20 );

/* Also force a non-empty title on the referral page if it was cleared. */
add_filter( 'the_title', function ( $title, $post_id = 0 ) {
    if ( $title !== '' || ! $post_id ) return $title;
    $post = get_post( $post_id );
    if ( ! $post || $post->post_type !== 'page' ) return $title;
    $opts = function_exists( 'epbd_ref_opts' ) ? epbd_ref_opts() : array();
    $slug = sanitize_title( ! empty( $opts['page_slug'] ) ? $opts['page_slug'] : 'referral' );
    if ( $post->post_name === $slug ) return 'Refer & Earn';
    return $title;
}, 10, 2 );

/* =========================================================
 * 7. Admin: Tools → Referral Program
 * =======================================================*/

add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=prolex_order',
        'Themes Plugin Referral Program',
        '🤝 Referrals',
        'manage_options',
        'epbd-referral',
        'epbd_referral_admin_page'
    );
} );

function epbd_referral_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'denied' );

    $msg = '';
    $bypass_errors = array();
    $test_result   = null;

    if ( isset( $_POST['epbd_ref_save'] ) && check_admin_referer( 'epbd_ref_save' ) ) {
        // ---- Validate bypass lists; reject invalid entries (do not save them). ----
        $raw_users = sanitize_text_field( wp_unslash( $_POST['bypass_users'] ?? '' ) );
        $raw_codes = sanitize_text_field( wp_unslash( $_POST['bypass_codes'] ?? '' ) );

        $valid_users = array();
        foreach ( array_filter( array_map( 'trim', explode( ',', $raw_users ) ) ) as $entry ) {
            $u = ctype_digit( $entry ) ? get_user_by( 'ID', (int) $entry ) : get_user_by( 'login', $entry );
            if ( $u ) {
                $valid_users[] = ctype_digit( $entry ) ? (string) (int) $entry : $u->user_login;
            } else {
                $bypass_errors[] = sprintf( __( 'Unknown user — "%s" (কোনো user ID/login মেলেনি)', 'prolex' ), $entry );
            }
        }

        $valid_codes = array();
        foreach ( array_filter( array_map( 'trim', explode( ',', $raw_codes ) ) ) as $entry ) {
            $clean = sanitize_title( $entry );
            if ( $clean === '' ) {
                $bypass_errors[] = sprintf( __( 'Invalid code format — "%s"', 'prolex' ), $entry );
                continue;
            }
            // Code must resolve to a real referrer to be useful.
            if ( function_exists( 'epbd_ref_user_by_code' ) && epbd_ref_user_by_code( $clean ) ) {
                $valid_codes[] = $clean;
            } else {
                $bypass_errors[] = sprintf( __( 'Unknown ref code — "%s" (কোনো user-এর referral code-এর সাথে মেলেনি)', 'prolex' ), $clean );
            }
        }

        $new = array(
            'enabled'       => isset( $_POST['enabled'] ) ? 1 : 0,
            'percent'       => max( 0, (float) ( $_POST['percent'] ?? 5 ) ),
            'min_order'     => max( 0, (float) ( $_POST['min_order'] ?? 0 ) ),
            'cookie_days'   => max( 1, (int) ( $_POST['cookie_days'] ?? 90 ) ),
            'page_slug'     => sanitize_title( $_POST['page_slug'] ?? 'referral' ),
            'block_same_ip' => isset( $_POST['block_same_ip'] ) ? 1 : 0,
            'bypass_users'  => implode( ', ', array_unique( $valid_users ) ),
            'bypass_codes'  => implode( ', ', array_unique( $valid_codes ) ),
        );
        update_option( 'epbd_referral_opts', $new );

        if ( $bypass_errors ) {
            $msg = '<div class="notice notice-warning"><p><strong>' . esc_html__( 'কিছু এন্ট্রি বাদ পড়েছে — শুধু বৈধগুলো সংরক্ষিত:', 'prolex' ) . '</strong></p><ul style="list-style:disc;margin-left:22px">';
            foreach ( $bypass_errors as $err ) {
                $msg .= '<li>' . esc_html( $err ) . '</li>';
            }
            $msg .= '</ul></div>';
        } else {
            $msg = '<div class="notice notice-success"><p>Saved.</p></div>';
        }
    }

    // ---- Test panel: simulate guard for an IP+UA+code combo. ----
    if ( isset( $_POST['epbd_ref_test'] ) && check_admin_referer( 'epbd_ref_test' ) ) {
        $t_code = sanitize_title( wp_unslash( $_POST['t_code'] ?? '' ) );
        $t_ip   = preg_replace( '/[^0-9a-f\.:]/i', '', wp_unslash( $_POST['t_ip'] ?? '' ) );
        $t_ua   = substr( sanitize_text_field( wp_unslash( $_POST['t_ua'] ?? '' ) ), 0, 120 );
        $ref_uid = $t_code ? (int) epbd_ref_user_by_code( $t_code ) : 0;
        $fp      = ( $t_ip !== '' || $t_ua !== '' ) ? md5( $t_ip . '|' . $t_ua ) : '';

        $bypass = $ref_uid ? epbd_ref_guard_bypass_reason( $ref_uid, $t_code ) : '';
        $fp_match = false;
        if ( $ref_uid && $fp !== '' ) {
            $list = get_user_meta( $ref_uid, '_epbd_ref_owner_fps', true );
            $fp_match = is_array( $list ) && isset( $list[ $fp ] );
        }
        $opts_now = epbd_ref_opts();
        $guard_on = ! empty( $opts_now['block_same_ip'] );

        if ( ! $ref_uid ) {
            $decision = array( 'icon' => '❌', 'label' => __( 'Code-এর কোনো referrer পাওয়া যায়নি — credit এমনিতেই যাবে না।', 'prolex' ), 'tone' => 'error' );
        } elseif ( ! $guard_on ) {
            $decision = array( 'icon' => '⚠️', 'label' => __( 'Guard বন্ধ আছে — fingerprint match হলেও credit হবে।', 'prolex' ), 'tone' => 'warning' );
        } elseif ( $bypass !== '' ) {
            $decision = array( 'icon' => '✅', 'label' => sprintf( __( 'Bypass active — reason: %s. FP মিললেও credit হবে।', 'prolex' ), $bypass ), 'tone' => 'success' );
        } elseif ( $fp_match ) {
            $decision = array( 'icon' => '🛡️', 'label' => __( 'FP match — credit BLOCK হবে (self-ip-ua)।', 'prolex' ), 'tone' => 'error' );
        } else {
            $decision = array( 'icon' => '✅', 'label' => __( 'FP মেলেনি — credit normally পাস হবে।', 'prolex' ), 'tone' => 'success' );
        }

        $test_result = array(
            'code'    => $t_code,
            'ref_uid' => $ref_uid,
            'fp'      => $fp,
            'bypass'  => $bypass,
            'fp_match'=> $fp_match,
            'guard_on'=> $guard_on,
            'decision'=> $decision,
        );
    }

    // ---- Clear audit log. ----
    if ( isset( $_POST['epbd_ref_audit_clear'] ) && check_admin_referer( 'epbd_ref_audit_clear' ) ) {
        delete_option( 'epbd_ref_guard_audit' );
        $msg .= '<div class="notice notice-success"><p>' . esc_html__( 'অডিট লগ ক্লিয়ার করা হয়েছে।', 'prolex' ) . '</p></div>';
    }

    $opts = epbd_ref_opts();

    // Leaderboard: top 20 referrers by paid bonus across all orders.
    global $wpdb;
    $rows = $wpdb->get_results( "
        SELECT pm.meta_value AS ref_uid,
               COUNT(*)                              AS orders_n,
               COALESCE(SUM(CAST(pm2.meta_value AS DECIMAL(12,2))), 0) AS earned
        FROM   {$wpdb->postmeta} pm
        LEFT JOIN {$wpdb->postmeta} pm2
               ON pm2.post_id = pm.post_id AND pm2.meta_key = '_epbd_ref_credited'
        WHERE  pm.meta_key = '_po_referrer_id'
        GROUP BY pm.meta_value
        ORDER BY earned DESC, orders_n DESC
        LIMIT 20
    " );

    ?>
    <div class="wrap">
        <h1>🤝 Themes Plugin Referral Program</h1>
        <?php echo $msg; ?>
        <p class="description" style="max-width:780px">প্রতিটি logged-in user-এর জন্য personal link <code>?ref=&lt;code&gt;</code>। বন্ধু সেই লিংক দিয়ে এসে অর্ডার করলে — অর্ডার <strong>completed</strong> হওয়ার সাথে সাথে নিচের শতাংশ অনুযায়ী referrer-এর store credit wallet-এ auto credit যোগ হবে। Refund হলে credit reverse হয়ে যাবে।</p>

        <form method="post" style="background:#fff;border:1px solid #c3c4c7;padding:14px 18px;border-radius:8px;max-width:680px;margin:16px 0">
            <?php wp_nonce_field( 'epbd_ref_save' ); ?>
            <table class="form-table">
                <tr><th>Enabled</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( $opts['enabled'] ); ?>> Active</label></td></tr>
                <tr><th>Bonus %</th><td><input type="number" step="0.1" min="0" max="100" name="percent" value="<?php echo esc_attr( $opts['percent'] ); ?>" style="width:120px"> <span class="description">order total-এর %</span></td></tr>
                <tr><th>Minimum order (৳)</th><td><input type="number" step="0.01" min="0" name="min_order" value="<?php echo esc_attr( $opts['min_order'] ); ?>" style="width:160px"> <span class="description">এর নিচের অর্ডার-এ bonus নেই</span></td></tr>
                <tr><th>Cookie days</th><td><input type="number" min="1" max="365" name="cookie_days" value="<?php echo esc_attr( $opts['cookie_days'] ); ?>" style="width:100px"> <span class="description">কত দিন ?ref= attribution মনে থাকবে</span></td></tr>
                <tr><th>Page slug</th><td><input type="text" name="page_slug" value="<?php echo esc_attr( $opts['page_slug'] ); ?>" style="width:200px"> <span class="description">customer-facing page (auto-created)</span></td></tr>
                <tr><th colspan="2" style="padding-top:18px;border-top:1px solid #eee">🛡️ <strong>Self-referral guard</strong></th></tr>
                <tr><th>Block same IP+UA</th><td><label><input type="checkbox" name="block_same_ip" value="1" <?php checked( ! empty( $opts['block_same_ip'] ) ); ?>> রেফারারের (IP+UA) fingerprint থেকেই আসা ক্লিকে credit দিও না</label></td></tr>
                <tr><th><label for="bypass_users">Bypass user IDs/logins</label></th><td>
                    <input type="text" id="bypass_users" name="bypass_users" value="<?php echo esc_attr( $opts['bypass_users'] ?? '' ); ?>" style="width:100%;max-width:520px" placeholder="12, 47, sales_team, qa_user" title="<?php esc_attr_e( 'কমা দিয়ে আলাদা করে user ID (12) বা login (sales_team) লিখুন। ID/login সঠিক না হলে সেভ-এ স্কিপ হবে।', 'prolex' ); ?>">
                    <p class="description" style="max-width:520px">
                        <strong>ফরম্যাট:</strong> <code>12, 47, sales_team, qa_user</code><br>
                        কমা-সেপারেটেড <strong>user ID</strong> (যেমন <code>12</code>) অথবা <strong>user login</strong> (যেমন <code>sales_team</code>) — case-insensitive। ID/login WordPress-এ অস্তিত্ব থাকতে হবে; না থাকলে সেভ-এ বাদ পড়বে।<br>
                        <em><?php esc_html_e( 'Admin role-এর user-রা এমনিতেই auto-exempt — তাদের যোগ করার দরকার নেই।', 'prolex' ); ?></em>
                    </p>
                </td></tr>
                <tr><th><label for="bypass_codes">Bypass ref codes</label></th><td>
                    <input type="text" id="bypass_codes" name="bypass_codes" value="<?php echo esc_attr( $opts['bypass_codes'] ?? '' ); ?>" style="width:100%;max-width:520px" placeholder="partner-promo, affiliate-x" title="<?php esc_attr_e( 'কমা দিয়ে আলাদা করে ref code (slug) লিখুন। প্রতিটি code কোনো user-এর referral code-এর সাথে মিলতে হবে।', 'prolex' ); ?>">
                    <p class="description" style="max-width:520px">
                        <strong>ফরম্যাট:</strong> <code>partner-promo, affiliate-x</code><br>
                        কমা-সেপারেটেড <strong>ref code</strong> — হুবহু সেই code যেটা <code>?ref=&lt;code&gt;</code>-এ ব্যবহৃত হয়। ছোট হাতের অক্ষর, ড্যাশ/সংখ্যা allowed। ⤴ <em>Top Referrers</em> টেবিল থেকে কোড কপি করতে পারেন। যে কোড কোনো user-এর সাথে মেলে না — সেভ-এ বাদ পড়বে।
                    </p>
                </td></tr>
            </table>
            <button type="submit" name="epbd_ref_save" class="button button-primary">Save settings</button>
        </form>

        <!-- ============ Test guard ============ -->
        <h2 style="margin-top:32px">🧪 <?php esc_html_e( 'Guard টেস্ট', 'prolex' ); ?></h2>
        <p class="description" style="max-width:780px"><?php esc_html_e( 'একটা ref-code + dummy IP + UA দিয়ে দেখুন গার্ড match/skip/block কোনটা হবে — আসল ক্লিক/অর্ডার ছাড়াই।', 'prolex' ); ?></p>
        <form method="post" style="background:#fff;border:1px solid #c3c4c7;padding:14px 18px;border-radius:8px;max-width:680px;margin:10px 0">
            <?php wp_nonce_field( 'epbd_ref_test' ); ?>
            <table class="form-table">
                <tr><th>Ref code</th><td><input type="text" name="t_code" value="<?php echo esc_attr( $_POST['t_code'] ?? '' ); ?>" style="width:240px" placeholder="যেমন user-এর code"></td></tr>
                <tr><th>Test IP</th><td><input type="text" name="t_ip" value="<?php echo esc_attr( $_POST['t_ip'] ?? '' ); ?>" style="width:240px" placeholder="203.0.113.42"></td></tr>
                <tr><th>Test User-Agent</th><td><input type="text" name="t_ua" value="<?php echo esc_attr( $_POST['t_ua'] ?? '' ); ?>" style="width:100%;max-width:520px" placeholder="Mozilla/5.0 ..."></td></tr>
            </table>
            <button type="submit" name="epbd_ref_test" class="button"><?php esc_html_e( 'Test বাটন চাপুন', 'prolex' ); ?></button>
        </form>
        <?php if ( $test_result ) :
            $tone = $test_result['decision']['tone'];
            $bg = $tone === 'success' ? '#ecfdf5' : ( $tone === 'warning' ? '#fffbeb' : '#fef2f2' );
            $bd = $tone === 'success' ? '#10b981' : ( $tone === 'warning' ? '#f59e0b' : '#ef4444' );
        ?>
        <div style="background:<?php echo esc_attr( $bg ); ?>;border:1px solid <?php echo esc_attr( $bd ); ?>;border-left-width:5px;border-radius:6px;padding:12px 16px;max-width:680px;margin:10px 0">
            <p style="margin:0;font-size:15px"><strong><?php echo esc_html( $test_result['decision']['icon'] ); ?> <?php echo esc_html( $test_result['decision']['label'] ); ?></strong></p>
            <ul style="margin:8px 0 0;font-size:12px;color:#475569">
                <li>Code → user: <code><?php echo esc_html( $test_result['code'] ?: '—' ); ?></code> → <?php echo $test_result['ref_uid'] ? 'user #' . (int) $test_result['ref_uid'] : '<em>none</em>'; ?></li>
                <li>Fingerprint: <code><?php echo esc_html( $test_result['fp'] ?: '—' ); ?></code></li>
                <li>Guard ON: <?php echo $test_result['guard_on'] ? 'yes' : 'no'; ?> · Bypass: <code><?php echo esc_html( $test_result['bypass'] ?: '—' ); ?></code> · FP match: <?php echo $test_result['fp_match'] ? '✅ yes' : '❌ no'; ?></li>
            </ul>
        </div>
        <?php endif; ?>

        <!-- ============ Audit log ============ -->
        <?php
        $audit = get_option( 'epbd_ref_guard_audit', array() );
        if ( ! is_array( $audit ) ) { $audit = array(); }
        $audit = array_reverse( $audit ); // newest first
        ?>
        <h2 style="margin-top:32px">📜 <?php esc_html_e( 'Guard অডিট লগ', 'prolex' ); ?> <span style="font-size:12px;color:#64748b">(<?php echo (int) count( $audit ); ?>)</span></h2>
        <p class="description" style="max-width:780px"><?php esc_html_e( 'শেষ ১০০টি গার্ড সিদ্ধান্ত — কে বাইপাস হলো, কোন কারণে, এবং কোন কনটেক্সটে।', 'prolex' ); ?></p>
        <?php if ( ! $audit ) : ?>
            <p><em><?php esc_html_e( 'কোনো লগ এন্ট্রি নেই।', 'prolex' ); ?></em></p>
        <?php else : ?>
        <table class="widefat striped" style="max-width:980px">
            <thead><tr>
                <th style="width:130px"><?php esc_html_e( 'সময়', 'prolex' ); ?></th>
                <th style="width:70px"><?php esc_html_e( 'ইভেন্ট', 'prolex' ); ?></th>
                <th style="width:120px"><?php esc_html_e( 'কারণ', 'prolex' ); ?></th>
                <th><?php esc_html_e( 'Referrer', 'prolex' ); ?></th>
                <th><?php esc_html_e( 'Code', 'prolex' ); ?></th>
                <th><?php esc_html_e( 'Context', 'prolex' ); ?></th>
                <th>IP</th>
                <th>FP</th>
            </tr></thead>
            <tbody>
            <?php foreach ( array_slice( $audit, 0, 100 ) as $row ) :
                $u = get_user_by( 'ID', (int) ( $row['ref_uid'] ?? 0 ) );
                $evt = $row['event'] ?? '';
                $color = $evt === 'bypass' ? '#92400e' : ( $evt === 'block' ? '#991b1b' : '#1e293b' );
                $bg    = $evt === 'bypass' ? '#fef3c7' : ( $evt === 'block' ? '#fee2e2' : '#e2e8f0' );
            ?>
                <tr>
                    <td><?php echo esc_html( date_i18n( 'Y-m-d H:i:s', (int) ( $row['t'] ?? 0 ) ) ); ?></td>
                    <td><span style="background:<?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $color ); ?>;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600"><?php echo esc_html( $evt ); ?></span></td>
                    <td><code><?php echo esc_html( $row['reason'] ?? '' ); ?></code></td>
                    <td><?php echo $u ? esc_html( $u->user_login ) . ' <span style="color:#94a3b8">#' . (int) $u->ID . '</span>' : '—'; ?></td>
                    <td><code><?php echo esc_html( $row['code'] ?? '' ); ?></code></td>
                    <td><?php echo esc_html( $row['context'] ?? '' ); ?></td>
                    <td style="font-family:monospace;font-size:11px"><?php echo esc_html( $row['ip'] ?? '' ); ?></td>
                    <td style="font-family:monospace;font-size:11px;color:#64748b"><?php echo esc_html( $row['fp'] ?? '' ); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <form method="post" style="margin-top:10px">
            <?php wp_nonce_field( 'epbd_ref_audit_clear' ); ?>
            <button type="submit" name="epbd_ref_audit_clear" value="1" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'অডিট লগ ক্লিয়ার করবেন?', 'prolex' ) ); ?>')"><?php esc_html_e( 'লগ ক্লিয়ার', 'prolex' ); ?></button>
        </form>
        <?php endif; ?>

        <h2 style="margin-top:24px">🏆 Top Referrers</h2>
        <?php if ( ! $rows ) : ?>
            <p><em>No referrals yet.</em></p>
        <?php else : ?>
        <table class="widefat striped" style="max-width:880px">
            <thead><tr><th>#</th><th>User</th><th>Code</th><th style="text-align:right">Referred orders</th><th style="text-align:right">Earned (paid)</th><th></th></tr></thead>
            <tbody>
            <?php $i = 1; foreach ( $rows as $r ) :
                $u = get_user_by( 'ID', (int) $r->ref_uid );
                if ( ! $u ) continue;
                $code = epbd_ref_code_for( $u->ID ); ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td>
                        <?php echo esc_html( $u->display_name ); ?>
                        <?php if ( epbd_ref_can_view_mapping() ) : ?>
                            <span style="color:#888">(<?php echo esc_html( $u->user_email ); ?>)</span>
                        <?php else : ?>
                            <span style="color:#cbd5e1">(hidden)</span>
                        <?php endif; ?>
                    </td>
                    <td><code><?php echo esc_html( $code ); ?></code></td>
                    <td style="text-align:right;font-variant-numeric:tabular-nums"><?php echo (int) $r->orders_n; ?></td>
                    <td style="text-align:right;font-weight:600;color:#15803d;font-variant-numeric:tabular-nums">৳<?php echo number_format( (float) $r->earned, 2 ); ?></td>
                    <td><a class="button button-small" target="_blank" href="<?php echo esc_url( epbd_ref_link( $u->ID ) ); ?>">Open link</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php
        /**
         * Extension point — other modules (e.g. review tracking) may render
         * additional reports inside the Referral admin page.
         */
        do_action( 'epbd_referral_admin_after' );
        ?>
    </div>
    <?php
}

/* =========================================================
 * 7b. Admin: Live Tracking Inspector — renders inside the
 *     Referral admin screen (hooked into epbd_referral_admin_after).
 *     Shows:
 *       (a) Your current visitor state (cookie, IP, UA, fp,
 *           would-block status).
 *       (b) Per-order tracking trail — paste an Order ID, see
 *           the full decision timeline (cookies, guard, credit,
 *           reverse) with timestamps and reasons.
 * =======================================================*/
add_action( 'epbd_referral_admin_after', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;

    /* ----- (a) Visitor state card ----- */
    $cookie     = isset( $_COOKIE['epbd_ref'] ) ? sanitize_title( wp_unslash( $_COOKIE['epbd_ref'] ) ) : '';
    $cookie_uid = $cookie ? (int) epbd_ref_user_by_code( $cookie ) : 0;
    $cookie_user = $cookie_uid ? get_user_by( 'ID', $cookie_uid ) : null;
    $my_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.:]/i', '', (string) $_SERVER['REMOTE_ADDR'] ) : '';
    $my_ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( (string) $_SERVER['HTTP_USER_AGENT'], 0, 200 ) : '';
    $my_fp = epbd_ref_fingerprint();
    $opts_v = epbd_ref_opts();
    $guard_on = ! empty( $opts_v['block_same_ip'] );
    $would_block = false;
    $would_bypass = '';
    if ( $cookie_uid && $guard_on ) {
        $would_bypass = epbd_ref_guard_bypass_reason( $cookie_uid, $cookie );
        if ( $would_bypass === '' && epbd_ref_is_self_referral_fp( $cookie_uid ) ) {
            $would_block = true;
        }
    }
    ?>
    <h2 style="margin-top:36px">🔬 <?php esc_html_e( 'Live Tracking Inspector', 'prolex' ); ?></h2>
    <p class="description" style="max-width:780px"><?php esc_html_e( 'কোন কুকি/ফিঙ্গারপ্রিন্ট/গার্ড decision-এর কারণে credit হয়েছে বা হয়নি — সব এক জায়গায়। নিচের visitor card দেখায় আপনার এই মুহূর্তের state; Order Inspector-এ অর্ডার ID দিয়ে full timeline পাবেন।', 'prolex' ); ?></p>

    <div style="background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:14px 18px;max-width:900px;margin:12px 0">
        <h3 style="margin:0 0 10px"><?php esc_html_e( '👁️ Your visitor state (এই মুহূর্তে)', 'prolex' ); ?></h3>
        <table class="widefat striped" style="border:0">
            <tbody>
                <tr><th style="width:200px"><?php esc_html_e( 'epbd_ref cookie', 'prolex' ); ?></th>
                    <td><?php if ( $cookie ) : ?>
                        <code><?php echo esc_html( $cookie ); ?></code>
                        → <?php if ( $cookie_user ) : ?>
                            <strong><?php echo esc_html( $cookie_user->display_name ); ?></strong>
                            <span style="color:#94a3b8">#<?php echo (int) $cookie_uid; ?></span>
                        <?php else : ?>
                            <span style="color:#b91c1c"><?php esc_html_e( 'কোনো user-এ resolve করেনি (invalid code)', 'prolex' ); ?></span>
                        <?php endif; ?>
                    <?php else : ?>
                        <em style="color:#64748b"><?php esc_html_e( 'কোনো epbd_ref cookie নেই — এই request-এ আপনি referrer-attributed না।', 'prolex' ); ?></em>
                    <?php endif; ?></td></tr>
                <tr><th><?php esc_html_e( 'Your IP', 'prolex' ); ?></th>
                    <td><code><?php echo esc_html( $my_ip ?: '—' ); ?></code></td></tr>
                <tr><th><?php esc_html_e( 'Your User-Agent', 'prolex' ); ?></th>
                    <td><code style="font-size:11px;word-break:break-all"><?php echo esc_html( $my_ua ?: '—' ); ?></code></td></tr>
                <tr><th><?php esc_html_e( 'Your fingerprint', 'prolex' ); ?></th>
                    <td><code><?php echo esc_html( $my_fp ?: '—' ); ?></code> <span class="description"><?php esc_html_e( '= md5(IP + UA)', 'prolex' ); ?></span></td></tr>
                <tr><th><?php esc_html_e( 'Guard verdict', 'prolex' ); ?></th>
                    <td>
                        <?php if ( ! $cookie ) : ?>
                            <span style="color:#64748b"><?php esc_html_e( 'N/A — কুকি নেই, judge করার কিছু নেই।', 'prolex' ); ?></span>
                        <?php elseif ( ! $cookie_uid ) : ?>
                            <span style="color:#b91c1c">❌ <?php esc_html_e( 'Invalid code — credit এমনিতেই হবে না।', 'prolex' ); ?></span>
                        <?php elseif ( ! $guard_on ) : ?>
                            <span style="color:#92400e">⚠️ <?php esc_html_e( 'Guard বন্ধ আছে — FP মিললেও credit হবে।', 'prolex' ); ?></span>
                        <?php elseif ( $would_bypass !== '' ) : ?>
                            <span style="color:#15803d">✅ <?php printf( esc_html__( 'Bypass active (reason: %s) — credit হবে।', 'prolex' ), '<code>' . esc_html( $would_bypass ) . '</code>' ); // phpcs:ignore ?></span>
                        <?php elseif ( $would_block ) : ?>
                            <span style="color:#b91c1c">🛡️ <?php esc_html_e( 'FP match — যদি এখন আপনি অর্ডার দেন, credit BLOCK হবে (self-ip-ua)।', 'prolex' ); ?></span>
                        <?php else : ?>
                            <span style="color:#15803d">✅ <?php esc_html_e( 'FP মেলেনি — credit normally পাস হবে।', 'prolex' ); ?></span>
                        <?php endif; ?>
                    </td></tr>
            </tbody>
        </table>
    </div>

    <?php
    /* ----- (b) Order tracking trail inspector ----- */
    $oid = isset( $_GET['epbd_ref_inspect'] ) ? (int) $_GET['epbd_ref_inspect'] : 0;
    $base_url = admin_url( 'edit.php?post_type=prolex_order&page=epbd-referral' );
    ?>
    <div style="background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:14px 18px;max-width:900px;margin:12px 0">
        <h3 style="margin:0 0 6px"><?php esc_html_e( '🧾 Order tracking trail', 'prolex' ); ?></h3>
        <p class="description" style="margin:0 0 10px"><?php esc_html_e( 'প্রতিটি referral-tagged অর্ডারে সব decision (cookie capture → guard → credit → reverse) timeline-এ দেখুন।', 'prolex' ); ?></p>
        <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <input type="hidden" name="post_type" value="prolex_order">
            <input type="hidden" name="page" value="epbd-referral">
            <label for="epbd_ref_inspect"><?php esc_html_e( 'Order ID:', 'prolex' ); ?></label>
            <input type="number" id="epbd_ref_inspect" name="epbd_ref_inspect" value="<?php echo $oid ?: ''; ?>" style="width:140px" placeholder="যেমন 1234" min="1">
            <button type="submit" class="button button-primary"><?php esc_html_e( 'Inspect', 'prolex' ); ?></button>
            <?php if ( $oid ) : ?>
                <a class="button" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Clear', 'prolex' ); ?></a>
                <a class="button" target="_blank" href="<?php echo esc_url( get_edit_post_link( $oid ) ); ?>"><?php esc_html_e( 'Open order →', 'prolex' ); ?></a>
            <?php endif; ?>
        </form>

        <?php
        if ( $oid ) {
            $post = get_post( $oid );
            if ( ! $post || 'prolex_order' !== $post->post_type ) {
                echo '<p style="margin-top:14px;color:#b91c1c"><strong>' . esc_html__( 'অর্ডার পাওয়া যায়নি বা type prolex_order না।', 'prolex' ) . '</strong></p>';
            } else {
                $r_uid     = (int) get_post_meta( $oid, '_po_referrer_id', true );
                $r_code    = (string) get_post_meta( $oid, '_po_referrer_code', true );
                $r_blocked = (string) get_post_meta( $oid, '_po_referrer_blocked', true );
                $r_bypass  = (string) get_post_meta( $oid, '_po_referrer_bypass', true );
                $credited  = (float) get_post_meta( $oid, '_epbd_ref_credited', true );
                $reversed  = (float) get_post_meta( $oid, '_epbd_ref_reversed', true );
                $o_total   = (float) get_post_meta( $oid, '_po_total', true );
                $o_sub     = (float) get_post_meta( $oid, '_po_subtotal', true );
                $o_status  = (string) get_post_meta( $oid, '_po_status', true );
                $r_user    = $r_uid ? get_user_by( 'ID', $r_uid ) : null;
                $pct_now   = (float) ( $opts_v['percent'] ?? 0 );
                $expected  = round( ( $o_sub > 0 ? $o_sub : $o_total ) * $pct_now / 100, 2 );
                $trail     = get_post_meta( $oid, '_epbd_ref_trail', true );
                if ( ! is_array( $trail ) ) { $trail = array(); }

                /* Compact summary */
                if ( $r_uid ) {
                    $sum_bg = $credited > 0 && $reversed <= 0 ? '#ecfdf5' : ( $reversed > 0 ? '#fef2f2' : '#fffbeb' );
                    $sum_bd = $credited > 0 && $reversed <= 0 ? '#10b981' : ( $reversed > 0 ? '#ef4444' : '#f59e0b' );
                    $sum_ic = $credited > 0 && $reversed <= 0 ? '✅' : ( $reversed > 0 ? '↩️' : '⏳' );
                    $sum_lb = $credited > 0 && $reversed <= 0
                        ? sprintf( __( 'Credited ৳%s', 'prolex' ), number_format( $credited, 2 ) )
                        : ( $reversed > 0
                            ? sprintf( __( 'Reversed ৳%s', 'prolex' ), number_format( $reversed, 2 ) )
                            : __( 'Tagged but not yet credited', 'prolex' ) );
                } else {
                    $sum_bg = '#f1f5f9'; $sum_bd = '#94a3b8'; $sum_ic = '—';
                    $sum_lb = __( 'No referrer attached to this order', 'prolex' );
                }
                ?>
                <div style="margin-top:14px;background:<?php echo esc_attr( $sum_bg ); ?>;border:1px solid <?php echo esc_attr( $sum_bd ); ?>;border-left-width:5px;border-radius:6px;padding:10px 14px">
                    <p style="margin:0;font-size:15px"><strong><?php echo esc_html( $sum_ic ); ?> <?php echo esc_html( $sum_lb ); ?></strong>
                        <?php if ( $r_user ) : ?>
                            · <?php esc_html_e( 'Referrer:', 'prolex' ); ?> <strong><?php echo esc_html( $r_user->display_name ); ?></strong> <span style="color:#64748b">#<?php echo (int) $r_uid; ?></span>
                            · <code><?php echo esc_html( $r_code ); ?></code>
                        <?php endif; ?>
                    </p>
                </div>

                <table class="widefat striped" style="margin-top:10px;border:0">
                    <tbody>
                        <tr><th style="width:220px"><?php esc_html_e( 'Order status', 'prolex' ); ?></th>
                            <td><code><?php echo esc_html( $o_status ?: '—' ); ?></code></td></tr>
                        <tr><th><?php esc_html_e( 'Order total / subtotal', 'prolex' ); ?></th>
                            <td>৳<?php echo esc_html( number_format( $o_total, 2 ) ); ?> / ৳<?php echo esc_html( number_format( $o_sub, 2 ) ); ?></td></tr>
                        <tr><th><?php esc_html_e( 'Expected bonus (current %)', 'prolex' ); ?></th>
                            <td>৳<?php echo esc_html( number_format( $expected, 2 ) ); ?>
                                <span class="description"><?php echo esc_html( rtrim( rtrim( number_format( $pct_now, 2 ), '0' ), '.' ) ); ?>%</span></td></tr>
                        <tr><th>_po_referrer_id / _po_referrer_code</th>
                            <td><code><?php echo $r_uid ?: '—'; ?></code> / <code><?php echo esc_html( $r_code ?: '—' ); ?></code></td></tr>
                        <tr><th>_po_referrer_blocked / _po_referrer_bypass</th>
                            <td><code><?php echo esc_html( $r_blocked ?: '—' ); ?></code> / <code><?php echo esc_html( $r_bypass ?: '—' ); ?></code></td></tr>
                        <tr><th>_epbd_ref_credited / _epbd_ref_reversed</th>
                            <td>৳<?php echo esc_html( number_format( $credited, 2 ) ); ?> / ৳<?php echo esc_html( number_format( $reversed, 2 ) ); ?></td></tr>
                    </tbody>
                </table>

                <h4 style="margin:18px 0 6px"><?php esc_html_e( '📜 Decision timeline', 'prolex' ); ?> <span style="font-weight:400;color:#64748b">(<?php echo (int) count( $trail ); ?>)</span></h4>
                <?php if ( ! $trail ) : ?>
                    <p><em><?php esc_html_e( 'এই অর্ডারের জন্য কোনো trail এন্ট্রি নেই। সম্ভাব্য কারণ: অর্ডারটি এই debug-feature deploy হওয়ার আগে তৈরি, অথবা referral pipeline একবারও trigger হয়নি (কোনো ?ref= cookie ছিল না).', 'prolex' ); ?></em></p>
                <?php else : ?>
                    <table class="widefat striped" style="margin-top:4px">
                        <thead><tr>
                            <th style="width:150px"><?php esc_html_e( 'Time', 'prolex' ); ?></th>
                            <th style="width:170px"><?php esc_html_e( 'Event', 'prolex' ); ?></th>
                            <th><?php esc_html_e( 'Message', 'prolex' ); ?></th>
                            <th style="width:200px"><?php esc_html_e( 'Visitor', 'prolex' ); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ( array_reverse( $trail ) as $e ) :
                            $evt = (string) ( $e['event'] ?? '' );
                            // colour by family
                            if ( strpos( $evt, 'credit-applied' ) === 0 || strpos( $evt, 'tagged' ) === 0 || strpos( $evt, 'self-fp-bypassed' ) === 0 ) {
                                $bg = '#dcfce7'; $fg = '#166534';
                            } elseif ( strpos( $evt, 'reverse-applied' ) === 0 ) {
                                $bg = '#fee2e2'; $fg = '#991b1b';
                            } elseif ( strpos( $evt, 'skip' ) !== false || strpos( $evt, 'no-cookie' ) === 0 || strpos( $evt, 'unknown' ) === 0 ) {
                                $bg = '#fef3c7'; $fg = '#92400e';
                            } elseif ( strpos( $evt, 'block' ) !== false || strpos( $evt, 'error' ) !== false || strpos( $evt, 'self-buyer' ) === 0 ) {
                                $bg = '#fee2e2'; $fg = '#991b1b';
                            } else {
                                $bg = '#e2e8f0'; $fg = '#1e293b';
                            }
                            $data = is_array( $e['data'] ?? null ) ? $e['data'] : array();
                            $data_str = '';
                            foreach ( $data as $k => $v ) {
                                $data_str .= esc_html( $k ) . '=' . '<code>' . esc_html( (string) $v ) . '</code> ';
                            }
                        ?>
                            <tr>
                                <td style="font-family:monospace;font-size:12px"><?php echo esc_html( date_i18n( 'Y-m-d H:i:s', (int) ( $e['t'] ?? 0 ) ) ); ?></td>
                                <td><span style="background:<?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $fg ); ?>;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700"><?php echo esc_html( $evt ); ?></span></td>
                                <td style="font-size:13px;color:#0f172a">
                                    <?php echo esc_html( (string) ( $e['msg'] ?? '' ) ); ?>
                                    <?php if ( $data_str ) : ?>
                                        <div style="margin-top:4px;color:#64748b;font-size:11px"><?php echo $data_str; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family:monospace;font-size:11px;color:#64748b">
                                    ip:<?php echo esc_html( (string) ( $e['ip'] ?? '' ) ); ?><br>
                                    fp:<?php echo esc_html( (string) ( $e['fp'] ?? '' ) ); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                <?php
            }
        } else {
            /* Quick-pick: recent referral-tagged orders */
            $recent = get_posts( array(
                'post_type'      => 'prolex_order',
                'post_status'    => 'any',
                'posts_per_page' => 10,
                'meta_query'     => array(
                    'relation' => 'OR',
                    array( 'key' => '_po_referrer_id',       'compare' => 'EXISTS' ),
                    array( 'key' => '_po_referrer_blocked',  'compare' => 'EXISTS' ),
                    array( 'key' => '_epbd_ref_trail',       'compare' => 'EXISTS' ),
                ),
                'orderby' => 'date', 'order' => 'DESC',
                'no_found_rows' => true,
            ) );
            if ( $recent ) {
                echo '<p style="margin-top:14px"><strong>' . esc_html__( 'সাম্প্রতিক referral-tagged অর্ডার:', 'prolex' ) . '</strong></p>';
                echo '<ul style="margin:0;padding-left:0;list-style:none;display:flex;flex-wrap:wrap;gap:6px">';
                foreach ( $recent as $rp ) {
                    $link = add_query_arg( 'epbd_ref_inspect', $rp->ID, $base_url );
                    $credited = (float) get_post_meta( $rp->ID, '_epbd_ref_credited', true );
                    $tag = $credited > 0 ? ' ✅' : ' ⏳';
                    echo '<li><a class="button button-small" href="' . esc_url( $link ) . '">#' . (int) $rp->ID . $tag . '</a></li>';
                }
                echo '</ul>';
            }
        }
        ?>
    </div>
    <?php
}, 5 );

/* =========================================================
 * 8. Admin column on Orders list — show referrer
 * =======================================================*/

add_filter( 'manage_prolex_order_posts_columns', function ( $cols ) {
    $cols['epbd_referrer'] = '🤝 Referrer';
    return $cols;
} );

add_action( 'manage_prolex_order_posts_custom_column', function ( $col, $post_id ) {
    if ( 'epbd_referrer' !== $col ) return;
    $ref_uid = (int) get_post_meta( $post_id, '_po_referrer_id', true );
    if ( ! $ref_uid ) { echo '<span style="color:#cbd5e1">—</span>'; return; }
    $u    = get_user_by( 'ID', $ref_uid );
    $paid = (float) get_post_meta( $post_id, '_epbd_ref_credited', true );
    $rev  = (float) get_post_meta( $post_id, '_epbd_ref_reversed', true );
    $label = $u ? esc_html( $u->display_name ) : 'user #' . $ref_uid;
    if ( $paid && ! $rev )      $tag = '<span style="color:#15803d;font-weight:600"> +৳' . number_format( $paid, 2 ) . '</span>';
    elseif ( $paid && $rev )    $tag = '<span style="color:#b91c1c"> reversed</span>';
    else                        $tag = '<span style="color:#92400e"> pending</span>';
    echo $label . $tag;
}, 10, 2 );

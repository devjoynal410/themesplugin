<?php
/**
 * Themes Plugin Store Credit (v1.4.32)
 *
 * Per-user store-credit wallet integrated with the parent theme's
 * checkout hooks (`prolex_apply_store_credit`, `prolex_store_credit_used`)
 * and order CPT (`prolex_order`). Features:
 *
 *  - Admin: Tools → Themes Plugin Store Credit (search user, +/- adjust, view ledger)
 *  - Customer: shortcode [epbd_store_credit] (balance + history + top-up link)
 *              shortcode [epbd_topup] (buy credit via gateway like bKash/Nagad)
 *  - Refund-to-credit: when an order's _po_status transitions to refunded,
 *    the order total is auto-credited to that customer.
 *  - Top-up completion: when a top-up order is marked completed, credit is
 *    added to the buyer's wallet.
 *  - Use credit at checkout: customer ticks "Use my store credit" and the
 *    parent's filter deducts up to the available balance from the order total.
 *
 * Storage:
 *   user_meta epbd_credit_balance  (float, cached current balance)
 *   user_meta epbd_credit_ledger   (JSON array, append-only, capped 500 rows)
 *
 * Ledger row shape:
 *   { ts, delta, type, ref, note, balance_after, by }
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ============================================================
 * 1. Core API
 * ========================================================== */

function epbd_credit_get_balance( $user_id ) {
    $user_id = (int) $user_id;
    if ( ! $user_id ) return 0.0;
    return (float) get_user_meta( $user_id, 'epbd_credit_balance', true );
}

function epbd_credit_get_ledger( $user_id, $limit = 50 ) {
    $user_id = (int) $user_id;
    if ( ! $user_id ) return array();
    $raw = get_user_meta( $user_id, 'epbd_credit_ledger', true );
    if ( ! is_array( $raw ) ) return array();
    if ( $limit > 0 ) $raw = array_slice( $raw, 0, $limit );
    return $raw;
}

/**
 * Adjust balance and append a ledger row. Returns the new balance, or
 * WP_Error if it would go negative (debits below 0 are blocked).
 */
function epbd_credit_adjust( $user_id, $delta, $type = 'manual', $ref = '', $note = '', $by = 0 ) {
    $user_id = (int) $user_id;
    if ( ! $user_id ) return new WP_Error( 'epbd_credit_no_user', 'Invalid user.' );

    $delta   = round( (float) $delta, 2 );
    if ( 0.0 === $delta ) return epbd_credit_get_balance( $user_id );

    $balance = epbd_credit_get_balance( $user_id );
    $new     = round( $balance + $delta, 2 );
    if ( $new < 0 ) {
        return new WP_Error( 'epbd_credit_insufficient',
            sprintf( 'Insufficient credit: ৳%s available, need ৳%s.', number_format( $balance, 2 ), number_format( abs( $delta ), 2 ) ) );
    }

    update_user_meta( $user_id, 'epbd_credit_balance', $new );

    $ledger = get_user_meta( $user_id, 'epbd_credit_ledger', true );
    if ( ! is_array( $ledger ) ) $ledger = array();
    array_unshift( $ledger, array(
        'ts'            => current_time( 'mysql' ),
        'delta'         => $delta,
        'type'          => sanitize_key( $type ),
        'ref'           => sanitize_text_field( (string) $ref ),
        'note'          => wp_strip_all_tags( (string) $note ),
        'balance_after' => $new,
        'by'            => $by ? (int) $by : get_current_user_id(),
    ) );
    if ( count( $ledger ) > 500 ) $ledger = array_slice( $ledger, 0, 500 );
    update_user_meta( $user_id, 'epbd_credit_ledger', $ledger );

    /**
     * Allow other code to react to a balance change.
     */
    do_action( 'epbd_credit_adjusted', $user_id, $delta, $new, $type, $ref );

    return $new;
}

/**
 * Find a user by email; useful when an order only carries _po_email.
 */
function epbd_credit_user_by_email( $email ) {
    $email = sanitize_email( (string) $email );
    if ( ! $email ) return 0;
    $u = get_user_by( 'email', $email );
    return $u ? (int) $u->ID : 0;
}

/**
 * Resolve the wallet owner for a given prolex_order — author preferred,
 * fall back to lookup-by-email (covers guest checkouts that auto-register).
 */
function epbd_credit_order_user( $order_id ) {
    $author = (int) get_post_field( 'post_author', $order_id );
    if ( $author ) return $author;
    $email = get_post_meta( $order_id, '_po_email', true );
    return epbd_credit_user_by_email( $email );
}

/* ============================================================
 * 2. Parent-theme integration: apply credit at checkout
 * ========================================================== */

/**
 * Returns the amount of credit to deduct from a checkout subtotal,
 * based on user balance and the customer's opt-in ($_POST['epbd_use_credit']).
 */
add_filter( 'prolex_apply_store_credit', function ( $default, $subtotal, $email, $user_id ) {
    if ( empty( $_POST['epbd_use_credit'] ) ) return (float) $default;

    $user_id = (int) $user_id;
    if ( ! $user_id && $email ) $user_id = epbd_credit_user_by_email( $email );
    if ( ! $user_id ) return (float) $default;

    $bal = epbd_credit_get_balance( $user_id );
    if ( $bal <= 0 ) return (float) $default;

    // Optional explicit amount, otherwise cap at subtotal.
    $want = isset( $_POST['epbd_credit_amount'] )
        ? (float) $_POST['epbd_credit_amount']
        : (float) $subtotal;
    $apply = min( $bal, $want, (float) $subtotal );
    return max( 0, round( $apply, 2 ) );
}, 10, 4 );

/**
 * After the order is saved with credit applied, deduct it from the wallet
 * and ledger it.
 */
add_action( 'prolex_store_credit_used', function ( $credit_used, $order_id, $user_id, $email ) {
    if ( $credit_used <= 0 ) return;
    if ( ! $user_id && $email ) $user_id = epbd_credit_user_by_email( $email );
    if ( ! $user_id ) return;
    // Idempotency: don't double-deduct.
    if ( get_post_meta( $order_id, '_epbd_credit_deducted', true ) ) return;

    $r = epbd_credit_adjust( $user_id, -1 * (float) $credit_used, 'order', '#' . $order_id, 'Used at checkout', $user_id );
    if ( ! is_wp_error( $r ) ) {
        update_post_meta( $order_id, '_epbd_credit_deducted', 1 );
    } else {
        update_post_meta( $order_id, '_epbd_credit_deduct_error', $r->get_error_message() );
    }
}, 10, 4 );

/* ============================================================
 * 3. Order status hooks: refund → credit, topup → credit
 * ========================================================== */

/**
 * Watch _po_status meta updates. When an order flips to refunded, credit
 * the customer (once). When a top-up order flips to completed, add the
 * top-up amount to the customer's wallet (once).
 *
 * IMPORTANT: also fires on `added_post_meta` because WP only triggers
 * `updated_post_meta` AFTER the meta key already exists. Missing this used
 * to silently skip refund/top-up credit when the order was first stamped.
 */
$epbd_credit_status_handler = function ( $meta_id, $post_id, $meta_key, $meta_value ) {
    if ( '_po_status' !== $meta_key && '_order_status' !== $meta_key ) return;
    if ( 'prolex_order' !== get_post_type( $post_id ) ) return;

    $status = strtolower( (string) $meta_value );
    $is_topup = (int) get_post_meta( $post_id, '_po_is_topup', true ) === 1;

    // Top-up completion → add credit.
    if ( $is_topup && in_array( $status, array( 'completed', 'complete', 'paid' ), true ) ) {
        if ( get_post_meta( $post_id, '_epbd_topup_credited', true ) ) return;
        $amount = (float) get_post_meta( $post_id, '_po_total', true );
        $uid    = epbd_credit_order_user( $post_id );
        if ( $uid && $amount > 0 ) {
            $r = epbd_credit_adjust( $uid, $amount, 'topup', '#' . $post_id, 'Top-up via ' . get_post_meta( $post_id, '_po_method', true ), $uid );
            if ( ! is_wp_error( $r ) ) update_post_meta( $post_id, '_epbd_topup_credited', 1 );
        }
        return;
    }

    // Refund → credit the customer with the (non-credit) portion they actually paid.
    if ( in_array( $status, array( 'refunded', 'refund' ), true ) ) {
        if ( get_post_meta( $post_id, '_epbd_refunded_to_credit', true ) ) return;
        $total       = (float) get_post_meta( $post_id, '_po_total', true );
        $credit_used = (float) get_post_meta( $post_id, '_po_credit_used', true );
        // Return the cash paid (subtotal − credit already used) — credit-used portion is
        // already in the wallet's negative side from the original purchase deduction;
        // restoring credit-portion would double-credit. So refund the cash portion only.
        $refund = max( 0, $total );
        // Also restore credit that was used on this order (re-add it).
        $restore_credit = max( 0, $credit_used );
        $uid = epbd_credit_order_user( $post_id );
        if ( ! $uid ) return;
        $delta = $refund + $restore_credit;
        if ( $delta <= 0 ) return;
        $note = 'Refund of order #' . $post_id;
        if ( $restore_credit > 0 ) $note .= sprintf( ' (cash ৳%s + credit ৳%s)', number_format( $refund, 2 ), number_format( $restore_credit, 2 ) );
        $r = epbd_credit_adjust( $uid, $delta, 'refund', '#' . $post_id, $note, $uid );
        if ( ! is_wp_error( $r ) ) update_post_meta( $post_id, '_epbd_refunded_to_credit', 1 );
    }
};
add_action( 'added_post_meta',   $epbd_credit_status_handler, 10, 4 );
add_action( 'updated_post_meta', $epbd_credit_status_handler, 10, 4 );
unset( $epbd_credit_status_handler );

/* ============================================================
 * 4. Customer shortcodes
 * ========================================================== */

add_shortcode( 'epbd_store_credit', function () {
    if ( ! is_user_logged_in() ) {
        return '<div class="pp-alert pp-alert--info">' . esc_html__( 'Store credit দেখতে লগইন করুন।', 'prolex' ) . '</div>';
    }
    $uid    = get_current_user_id();
    $bal    = epbd_credit_get_balance( $uid );
    $ledger = epbd_credit_get_ledger( $uid, 25 );

    $topup_page = get_page_by_path( 'topup' );
    $topup_url  = $topup_page ? get_permalink( $topup_page ) : home_url( '/topup/' );

    ob_start(); ?>
    <div class="epbd-sc-card" style="border:1px solid #e5e7eb;background:#fff;border-radius:14px;padding:18px 20px;margin:12px 0">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <div>
                <div style="font-size:13px;color:#6b7280">বর্তমান ব্যালেন্স</div>
                <div style="font-size:30px;font-weight:700;color:#0f172a">৳<?php echo esc_html( number_format( $bal, 2 ) ); ?></div>
            </div>
            <a class="pp-btn pp-btn--primary" href="<?php echo esc_url( $topup_url ); ?>" style="padding:10px 18px;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none;font-weight:600">+ Top Up</a>
        </div>
        <p style="margin:8px 0 0;color:#475569;font-size:13px">রিফান্ড স্বয়ংক্রিয়ভাবে এখানে জমা হয়। চেকআউটে "Use my store credit" টিক দিয়ে যেকোনো অর্ডারে ব্যবহার করুন।</p>
    </div>

    <h3 style="margin:16px 0 8px;font-size:15px;color:#334155">সর্বশেষ লেনদেন</h3>
    <?php if ( empty( $ledger ) ) : ?>
        <p style="color:#64748b"><em><?php esc_html_e( 'কোনো লেনদেন নেই।', 'prolex' ); ?></em></p>
    <?php else : ?>
    <div style="overflow-x:auto"><table class="epbd-sc-table" style="width:100%;border-collapse:collapse;font-size:14px">
        <thead><tr style="background:#f8fafc;color:#475569">
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">তারিখ</th>
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">ধরন</th>
            <th style="text-align:right;padding:8px 10px;border-bottom:1px solid #e5e7eb">পরিমাণ</th>
            <th style="text-align:right;padding:8px 10px;border-bottom:1px solid #e5e7eb">ব্যালেন্স</th>
            <th style="text-align:left;padding:8px 10px;border-bottom:1px solid #e5e7eb">নোট</th>
        </tr></thead>
        <tbody>
        <?php foreach ( $ledger as $row ) :
            $delta = (float) ( $row['delta'] ?? 0 );
            $sign  = $delta >= 0 ? '+' : '−';
            $color = $delta >= 0 ? '#15803d' : '#b91c1c';
            $type  = (string) ( $row['type'] ?? '' );
            $label = array(
                'topup'  => 'Top-up',
                'refund' => 'Refund',
                'order'  => 'Order',
                'manual' => 'Adjustment',
                'admin'  => 'Admin',
            );
            $type_label = $label[ $type ] ?? ucfirst( $type ); ?>
            <tr>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9"><?php echo esc_html( mysql2date( 'd M, H:i', $row['ts'] ?? '' ) ); ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9"><?php echo esc_html( $type_label ); ?><?php if ( ! empty( $row['ref'] ) ) echo ' <span style="color:#94a3b8">' . esc_html( $row['ref'] ) . '</span>'; ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:right;color:<?php echo esc_attr( $color ); ?>;font-weight:600;font-variant-numeric:tabular-nums">
                    <?php echo esc_html( $sign ); ?>৳<?php echo esc_html( number_format( abs( $delta ), 2 ) ); ?>
                </td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:right;color:#475569;font-variant-numeric:tabular-nums">৳<?php echo esc_html( number_format( (float) ( $row['balance_after'] ?? 0 ), 2 ) ); ?></td>
                <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;color:#475569"><?php echo esc_html( $row['note'] ?? '' ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif;
    return ob_get_clean();
} );

/* ---------- Top-up form shortcode ---------- */
add_shortcode( 'epbd_topup', function () {
    if ( ! is_user_logged_in() ) {
        return '<div class="pp-alert pp-alert--info">' . esc_html__( 'Top-up করতে লগইন করুন।', 'prolex' ) . '</div>';
    }
    $methods = array(
        'bkash' => '📱 bKash',
        'nagad' => '📱 Nagad',
    );
    $nonce = wp_create_nonce( 'epbd_topup' );
    $action = esc_url( admin_url( 'admin-post.php' ) );
    ob_start(); ?>
    <form method="post" action="<?php echo $action; ?>" class="epbd-topup-form" style="max-width:520px;margin:12px 0;padding:18px 20px;border:1px solid #e5e7eb;border-radius:14px;background:#fff;display:grid;gap:12px">
        <input type="hidden" name="action" value="epbd_topup_submit">
        <input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $nonce ); ?>">
        <h3 style="margin:0;font-size:18px;color:#0f172a">💳 Store Credit Top-up</h3>
        <label style="display:grid;gap:4px">
            <span style="font-size:13px;color:#475569">পরিমাণ (৳)</span>
            <input type="number" name="amount" required min="50" step="1" placeholder="500"
                   style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:15px">
        </label>
        <label style="display:grid;gap:4px">
            <span style="font-size:13px;color:#475569">পেমেন্ট মাধ্যম</span>
            <select name="method" required style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:15px">
                <?php foreach ( $methods as $k => $v ) : ?>
                    <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label style="display:grid;gap:4px">
            <span style="font-size:13px;color:#475569">Transaction ID (TrxID)</span>
            <input type="text" name="trx" required placeholder="9ABC123XYZ"
                   style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:15px;font-family:monospace">
        </label>
        <label style="display:grid;gap:4px">
            <span style="font-size:13px;color:#475569">Sender Number</span>
            <input type="tel" name="sender" required placeholder="01XXXXXXXXX"
                   style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:15px">
        </label>
        <button type="submit" class="pp-btn pp-btn--primary"
                style="padding:12px 18px;border-radius:10px;background:#2563eb;color:#fff;border:none;font-weight:600;font-size:15px;cursor:pointer">
            Submit Top-up Request
        </button>
        <p style="margin:0;font-size:12px;color:#64748b">পেমেন্ট ভেরিফাই হলে admin order Completed করবে — তখন আপনার wallet-এ স্বয়ংক্রিয়ভাবে credit যোগ হবে।</p>
    </form>
    <?php
    return ob_get_clean();
} );

/* ---------- Top-up submit handler ---------- */
add_action( 'admin_post_epbd_topup_submit', function () {
    if ( ! is_user_logged_in() ) wp_die( 'Login required.' );
    check_admin_referer( 'epbd_topup' );

    $amount = (float) ( $_POST['amount'] ?? 0 );
    $method = sanitize_key( $_POST['method'] ?? 'bkash' );
    $trx    = sanitize_text_field( $_POST['trx'] ?? '' );
    $sender = sanitize_text_field( $_POST['sender'] ?? '' );

    $back = wp_get_referer() ?: home_url( '/account/#store-credit' );
    if ( $amount < 50 || ! $trx || ! $sender ) {
        wp_safe_redirect( add_query_arg( 'topup_err', 'invalid', $back ) ); exit;
    }

    // Duplicate TrxID guard — same TrxID + method must not create two orders.
    $dup = get_posts( array(
        'post_type'      => 'prolex_order',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => array(
            'relation' => 'AND',
            array( 'key' => '_po_txn',      'value' => $trx,    'compare' => '=' ),
            array( 'key' => '_po_method',   'value' => $method, 'compare' => '=' ),
            array( 'key' => '_po_is_topup', 'value' => 1,       'compare' => '=' ),
        ),
    ) );
    if ( ! empty( $dup ) ) {
        wp_safe_redirect( add_query_arg( 'topup_err', 'duplicate', $back ) ); exit;
    }

    $user = wp_get_current_user();
    $oid  = wp_insert_post( array(
        'post_type'   => 'prolex_order',
        'post_status' => 'publish',
        'post_title'  => sprintf( 'Top-up #%s — %s (৳%s)', date_i18n( 'YmdHis' ), $user->display_name, number_format( $amount, 0 ) ),
        'post_author' => $user->ID,
    ) );
    if ( ! $oid || is_wp_error( $oid ) ) {
        wp_safe_redirect( add_query_arg( 'topup_err', 'save', $back ) ); exit;
    }
    update_post_meta( $oid, '_po_is_topup',  1 );
    update_post_meta( $oid, '_po_name',      $user->display_name );
    update_post_meta( $oid, '_po_email',     $user->user_email );
    update_post_meta( $oid, '_po_method',    $method );
    update_post_meta( $oid, '_po_txn',       $trx );
    update_post_meta( $oid, '_po_note',      'Sender: ' . $sender );
    update_post_meta( $oid, '_po_total',     $amount );
    update_post_meta( $oid, '_po_status',    'pending' );
    update_post_meta( $oid, '_po_items',     array( array(
        'id'    => 'topup',
        'name'  => 'Store Credit Top-up',
        'cat'   => 'wallet',
        'price' => $amount,
        'qty'   => 1,
    ) ) );

    wp_safe_redirect( add_query_arg( 'topup', 'submitted', home_url( '/account/#store-credit' ) ) ); exit;
} );

/* ============================================================
 * 5. Checkout UI: inject "Use my store credit" toggle
 * ========================================================== */

add_action( 'wp_footer', function () {
    if ( ! is_user_logged_in() ) return;
    // Only on checkout page.
    $is_checkout = false;
    if ( is_page() ) {
        $slug = get_post_field( 'post_name', get_queried_object_id() );
        if ( 'checkout' === $slug ) $is_checkout = true;
    }
    if ( ! apply_filters( 'epbd_is_checkout_page', $is_checkout ) ) return;

    $bal = epbd_credit_get_balance( get_current_user_id() );
    if ( $bal <= 0 ) return;

    $label = sprintf( 'আমার Store Credit ব্যবহার করুন (৳%s available)', number_format( $bal, 2 ) );
    ?>
    <script>
    (function(){
      function injectCredit(){
        var form = document.querySelector('#pp-checkout-form, form.pp-checkout__form, form.pp-form');
        if (!form || form.querySelector('.epbd-credit-toggle')) return;
        var box = document.createElement('div');
        box.className = 'epbd-credit-toggle';
        box.style.cssText = 'margin:10px 0;padding:12px 14px;border:1px dashed #2563eb;border-radius:10px;background:#eff6ff;display:flex;gap:10px;align-items:flex-start';
        box.innerHTML = '<input type="checkbox" id="epbd-use-credit" name="epbd_use_credit" value="1" style="margin-top:3px">' +
          '<label for="epbd-use-credit" style="cursor:pointer;font-size:14px;color:#1e3a8a;line-height:1.4">' +
          '<strong>💳 <?php echo esc_js( $label ); ?></strong><br>' +
          '<span style="color:#475569;font-size:12px">টিক দিলে total থেকে credit বাদ যাবে। বাকিটা gateway-তে পেমেন্ট করতে হবে। Credit ≥ total হলে অর্ডার সরাসরি pending হিসেবে যাবে এবং admin verify করলে completed হবে।</span>' +
          '</label>';
        // Insert before payment methods if present, otherwise before submit.
        var anchor = form.querySelector('.pp-payment-methods, .pp-pay, [data-payment-methods]');
        if (anchor) anchor.parentNode.insertBefore(box, anchor);
        else (form.querySelector('[type="submit"]') || form).insertAdjacentElement('beforebegin', box);
      }
      if (document.readyState !== 'loading') injectCredit();
      else document.addEventListener('DOMContentLoaded', injectCredit);
    })();
    </script>
    <?php
}, 99 );

/* ============================================================
 * 6. Admin: Tools → Themes Plugin Store Credit
 * ========================================================== */

add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=prolex_order',
        'Themes Plugin Store Credit',
        '💳 Store Credit',
        'manage_options',
        'epbd-store-credit',
        'epbd_credit_admin_page'
    );
} );

function epbd_credit_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'denied' );

    $msg = '';
    if ( isset( $_POST['epbd_credit_adjust'] ) && check_admin_referer( 'epbd_credit_adjust' ) ) {
        $uid    = (int) ( $_POST['user_id'] ?? 0 );
        $delta  = (float) ( $_POST['delta'] ?? 0 );
        $note   = sanitize_text_field( $_POST['note'] ?? '' );
        $r = epbd_credit_adjust( $uid, $delta, 'admin', '', $note, get_current_user_id() );
        $msg = is_wp_error( $r )
            ? '<div class="notice notice-error"><p>' . esc_html( $r->get_error_message() ) . '</p></div>'
            : '<div class="notice notice-success"><p>Adjusted. New balance: ৳' . number_format( $r, 2 ) . '</p></div>';
    }

    $q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
    $sel = isset( $_GET['user_id'] ) ? (int) $_GET['user_id'] : 0;
    $found = array();
    if ( $q ) {
        $u = get_user_by( 'email', $q );
        if ( $u ) $found[] = $u;
        if ( ! $found ) {
            $users = get_users( array( 'search' => '*' . $q . '*', 'search_columns' => array( 'user_login', 'user_email', 'display_name' ), 'number' => 20 ) );
            $found = $users;
        }
    }
    if ( ! $sel && count( $found ) === 1 ) $sel = (int) $found[0]->ID;

    ?>
    <div class="wrap">
        <h1>💳 Themes Plugin Store Credit</h1>
        <?php echo $msg; ?>
        <form method="get" style="margin:14px 0">
            <input type="hidden" name="post_type" value="prolex_order">
            <input type="hidden" name="page" value="epbd-store-credit">
            <input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="Search by email / name / username" style="width:340px">
            <button class="button">Search</button>
        </form>

        <?php if ( $q && ! $found ) : ?>
            <div class="notice notice-warning"><p>No user matched “<?php echo esc_html( $q ); ?>”.</p></div>
        <?php elseif ( $found && ! $sel ) : ?>
            <table class="widefat striped"><thead><tr><th>User</th><th>Email</th><th>Balance</th><th></th></tr></thead><tbody>
                <?php foreach ( $found as $u ) : $b = epbd_credit_get_balance( $u->ID ); ?>
                    <tr>
                        <td><?php echo esc_html( $u->display_name ); ?> <span style="color:#888">#<?php echo (int) $u->ID; ?></span></td>
                        <td><?php echo esc_html( $u->user_email ); ?></td>
                        <td>৳<?php echo number_format( $b, 2 ); ?></td>
                        <td><a class="button" href="<?php echo esc_url( add_query_arg( array( 'post_type'=>'prolex_order','page'=>'epbd-store-credit','q'=>$q,'user_id'=>$u->ID ), admin_url( 'edit.php' ) ) ); ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody></table>
        <?php endif; ?>

        <?php if ( $sel ) :
            $user   = get_user_by( 'ID', $sel );
            if ( $user ) :
            $bal    = epbd_credit_get_balance( $sel );
            $ledger = epbd_credit_get_ledger( $sel, 100 );
        ?>
            <h2 style="margin-top:24px"><?php echo esc_html( $user->display_name ); ?> <span style="color:#666;font-weight:normal">(<?php echo esc_html( $user->user_email ); ?>)</span></h2>
            <p style="font-size:28px;margin:6px 0"><strong>৳<?php echo number_format( $bal, 2 ); ?></strong> <span style="color:#666;font-size:14px">current balance</span></p>

            <form method="post" style="background:#fff;border:1px solid #c3c4c7;padding:14px;border-radius:6px;max-width:620px">
                <?php wp_nonce_field( 'epbd_credit_adjust' ); ?>
                <input type="hidden" name="user_id" value="<?php echo (int) $sel; ?>">
                <table class="form-table">
                    <tr><th>Amount (৳)</th><td><input type="number" step="0.01" name="delta" required placeholder="500 to add, -500 to deduct" style="width:240px"></td></tr>
                    <tr><th>Note</th><td><input type="text" name="note" maxlength="160" placeholder="Reason / reference" style="width:100%;max-width:520px"></td></tr>
                </table>
                <button type="submit" name="epbd_credit_adjust" class="button button-primary">Apply adjustment</button>
                <p class="description">Positive = add credit, Negative = deduct. Ledger row will be appended automatically.</p>
            </form>

            <h3 style="margin-top:24px">Ledger (last 100)</h3>
            <?php if ( ! $ledger ) : ?>
                <p><em>No transactions.</em></p>
            <?php else : ?>
            <table class="widefat striped">
                <thead><tr><th>When</th><th>Type</th><th>Ref</th><th style="text-align:right">Δ</th><th style="text-align:right">Balance</th><th>Note</th><th>By</th></tr></thead>
                <tbody>
                <?php foreach ( $ledger as $r ) :
                    $by = get_user_by( 'ID', (int) ( $r['by'] ?? 0 ) ); ?>
                    <tr>
                        <td><?php echo esc_html( $r['ts'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $r['type'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $r['ref'] ?? '' ); ?></td>
                        <td style="text-align:right;color:<?php echo ( (float) $r['delta'] >= 0 ) ? '#15803d' : '#b91c1c'; ?>;font-weight:600"><?php echo esc_html( ( $r['delta'] >= 0 ? '+' : '' ) . number_format( $r['delta'], 2 ) ); ?></td>
                        <td style="text-align:right"><?php echo esc_html( number_format( (float) ( $r['balance_after'] ?? 0 ), 2 ) ); ?></td>
                        <td><?php echo esc_html( $r['note'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $by ? $by->user_login : '—' ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        <?php endif; endif; ?>
    </div>
    <?php
}
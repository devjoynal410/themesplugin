<?php
/**
 * Themes Plugin Refund Reconciliation (v1.4.34)
 *
 * Admin screen that audits every refunded prolex_order and compares the
 * expected store-credit refund (cash paid + credit restored) against the
 * actual credits posted to the customer's wallet ledger. Mismatches and
 * missing entries are highlighted; admin can re-apply the missing credit
 * in one click (idempotent — marks _epbd_refunded_to_credit when done).
 *
 * v1.4.34 — date range + user / order # / email search filters.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=prolex_order',
        'Themes Plugin Refund Reconciliation',
        '🔍 Reconciliation',
        'manage_options',
        'epbd-credit-reconcile',
        'epbd_credit_reconcile_page'
    );
} );

/**
 * Sum ledger entries on a user that reference a given order ref string and
 * are of type 'refund'. Returns float (>= 0).
 */
function epbd_credit_reconcile_actual( $user_id, $order_id ) {
    $user_id = (int) $user_id;
    if ( ! $user_id ) return 0.0;
    $ref     = '#' . (int) $order_id;
    $ledger  = get_user_meta( $user_id, 'epbd_credit_ledger', true );
    if ( ! is_array( $ledger ) ) return 0.0;
    $sum = 0.0;
    foreach ( $ledger as $row ) {
        if ( ( $row['type'] ?? '' ) !== 'refund' ) continue;
        if ( ( $row['ref']  ?? '' ) !== $ref )    continue;
        $sum += (float) ( $row['delta'] ?? 0 );
    }
    return round( $sum, 2 );
}

/**
 * Build a reconciliation report (unfiltered = latest 500 refunded).
 */
function epbd_credit_reconcile_build() {
    return epbd_credit_reconcile_build_filtered( array() );
}

/**
 * Build a reconciliation report with optional filters.
 *   $filters = [
 *     'from'     => 'YYYY-MM-DD',   // inclusive
 *     'to'       => 'YYYY-MM-DD',   // inclusive
 *     'user_id'  => int,            // exact user (post_author)
 *     'email'    => string,         // exact match on _po_email
 *     'order_id' => int,            // single order
 *     'q'        => string,         // substring: email / username / display name
 *   ]
 */
function epbd_credit_reconcile_build_filtered( $filters ) {
    $args = array(
        'post_type'      => 'prolex_order',
        'post_status'    => 'any',
        'posts_per_page' => 500,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );

    $date_q = array();
    if ( ! empty( $filters['from'] ) ) $date_q['after']  = $filters['from'] . ' 00:00:00';
    if ( ! empty( $filters['to'] ) )   $date_q['before'] = $filters['to']   . ' 23:59:59';
    if ( $date_q ) {
        $date_q['inclusive'] = true;
        $args['date_query']  = array( $date_q );
    }

    $meta = array(
        'relation' => 'AND',
        array(
            'relation' => 'OR',
            array( 'key' => '_po_status', 'value' => 'refunded', 'compare' => '=' ),
            array( 'key' => '_po_status', 'value' => 'refund',   'compare' => '=' ),
        ),
    );
    if ( ! empty( $filters['email'] ) ) {
        $meta[] = array( 'key' => '_po_email', 'value' => sanitize_email( $filters['email'] ), 'compare' => '=' );
    }
    $args['meta_query'] = $meta;

    if ( ! empty( $filters['order_id'] ) ) {
        $args['p']              = (int) $filters['order_id'];
        $args['posts_per_page'] = 1;
        unset( $args['date_query'] );
    }

    if ( ! empty( $filters['user_id'] ) ) {
        $args['author'] = (int) $filters['user_id'];
    }

    $q = new WP_Query( $args );

    $rows         = array();
    $tot_expected = 0.0;
    $tot_actual   = 0.0;
    $tot_missing  = 0.0;
    $cnt_ok = $cnt_miss = $cnt_partial = $cnt_orphan = 0;

    $qstr      = isset( $filters['q'] ) ? strtolower( trim( (string) $filters['q'] ) ) : '';
    $force_uid = ! empty( $filters['user_id'] ) ? (int) $filters['user_id'] : 0;

    foreach ( $q->posts as $p ) {
        $oid         = (int) $p->ID;
        $total       = (float) get_post_meta( $oid, '_po_total', true );
        $credit_used = (float) get_post_meta( $oid, '_po_credit_used', true );
        $expected    = round( $total + $credit_used, 2 );
        $uid         = function_exists( 'epbd_credit_order_user' )
            ? epbd_credit_order_user( $oid )
            : (int) get_post_field( 'post_author', $oid );
        $actual      = $uid ? epbd_credit_reconcile_actual( $uid, $oid ) : 0.0;
        $flagged     = (int) get_post_meta( $oid, '_epbd_refunded_to_credit', true );
        $diff        = round( $expected - $actual, 2 );
        $email       = (string) get_post_meta( $oid, '_po_email', true );

        if ( $force_uid && $uid !== $force_uid ) continue;

        if ( $qstr ) {
            $u   = $uid ? get_user_by( 'ID', $uid ) : null;
            $hay = strtolower( $email );
            if ( $u ) $hay .= ' ' . strtolower( $u->user_login . ' ' . $u->user_email . ' ' . $u->display_name );
            if ( strpos( $hay, $qstr ) === false ) continue;
        }

        if ( ! $uid ) {
            $status = 'orphan'; $cnt_orphan++;
        } elseif ( $expected <= 0 && $actual <= 0 ) {
            $status = 'zero';
        } elseif ( abs( $diff ) < 0.01 ) {
            $status = 'ok'; $cnt_ok++;
        } elseif ( $actual <= 0 ) {
            $status = 'missing'; $cnt_miss++;
        } else {
            $status = 'mismatch'; $cnt_partial++;
        }

        $rows[] = array(
            'order_id'    => $oid,
            'title'       => get_the_title( $oid ),
            'date'        => get_post_field( 'post_date', $oid ),
            'user_id'     => $uid,
            'email'       => $email,
            'total'       => $total,
            'credit_used' => $credit_used,
            'expected'    => $expected,
            'actual'      => $actual,
            'diff'        => $diff,
            'flagged'     => $flagged,
            'status'      => $status,
        );

        $tot_expected += $expected;
        $tot_actual   += $actual;
        if ( $diff > 0 ) $tot_missing += $diff;
    }

    return array(
        'rows'   => $rows,
        'totals' => array(
            'orders'     => count( $rows ),
            'expected'   => round( $tot_expected, 2 ),
            'actual'     => round( $tot_actual, 2 ),
            'missing'    => round( $tot_missing, 2 ),
            'ok'         => $cnt_ok,
            'missing_n'  => $cnt_miss,
            'mismatch_n' => $cnt_partial,
            'orphan_n'   => $cnt_orphan,
        ),
    );
}

function epbd_credit_reconcile_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'denied' );

    $notice = '';

    // ---- Parse filters from GET ----
    $f = array(
        'from'     => isset( $_GET['from'] )     ? sanitize_text_field( wp_unslash( $_GET['from'] ) )     : '',
        'to'       => isset( $_GET['to'] )       ? sanitize_text_field( wp_unslash( $_GET['to'] ) )       : '',
        'user_id'  => isset( $_GET['user_id'] )  ? (int) $_GET['user_id']                                 : 0,
        'email'    => isset( $_GET['email'] )    ? sanitize_email( wp_unslash( $_GET['email'] ) )         : '',
        'order_id' => isset( $_GET['order_id'] ) ? (int) $_GET['order_id']                                : 0,
        'q'        => isset( $_GET['q'] )        ? sanitize_text_field( wp_unslash( $_GET['q'] ) )        : '',
    );
    foreach ( array( 'from', 'to' ) as $k ) {
        if ( $f[ $k ] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f[ $k ] ) ) $f[ $k ] = '';
    }
    $has_filter = ( $f['from'] || $f['to'] || $f['user_id'] || $f['email'] || $f['order_id'] || $f['q'] );

    if ( isset( $_POST['epbd_reconcile_fix_all'] ) && check_admin_referer( 'epbd_reconcile' ) ) {
        $report = epbd_credit_reconcile_build_filtered( $f );
        $fixed = 0; $skipped = 0;
        foreach ( $report['rows'] as $r ) {
            if ( $r['diff'] <= 0.0 || ! $r['user_id'] ) { $skipped++; continue; }
            $res = epbd_credit_adjust(
                $r['user_id'], $r['diff'], 'refund', '#' . $r['order_id'],
                sprintf( 'Reconciliation fix (was ৳%s, expected ৳%s)', number_format( $r['actual'], 2 ), number_format( $r['expected'], 2 ) ),
                get_current_user_id()
            );
            if ( ! is_wp_error( $res ) ) {
                update_post_meta( $r['order_id'], '_epbd_refunded_to_credit', 1 );
                $fixed++;
            }
        }
        $notice = sprintf( '<div class="notice notice-success"><p>Fixed %d order(s), skipped %d (within current filter).</p></div>', $fixed, $skipped );
    }

    if ( isset( $_POST['epbd_reconcile_fix_one'] ) && check_admin_referer( 'epbd_reconcile' ) ) {
        $oid = (int) ( $_POST['order_id'] ?? 0 );
        $uid = (int) ( $_POST['user_id'] ?? 0 );
        $diff = (float) ( $_POST['diff'] ?? 0 );
        if ( $oid && $uid && $diff > 0 ) {
            $res = epbd_credit_adjust( $uid, $diff, 'refund', '#' . $oid, 'Reconciliation fix (single)', get_current_user_id() );
            if ( is_wp_error( $res ) ) {
                $notice = '<div class="notice notice-error"><p>' . esc_html( $res->get_error_message() ) . '</p></div>';
            } else {
                update_post_meta( $oid, '_epbd_refunded_to_credit', 1 );
                $notice = '<div class="notice notice-success"><p>Applied ৳' . number_format( $diff, 2 ) . ' to user #' . $uid . '.</p></div>';
            }
        }
    }

    $report = epbd_credit_reconcile_build_filtered( $f );
    $t      = $report['totals'];
    $rows   = $report['rows'];

    $badge = function ( $status ) {
        $map = array(
            'ok'       => array( '#dcfce7', '#166534', 'OK' ),
            'missing'  => array( '#fee2e2', '#991b1b', 'MISSING' ),
            'mismatch' => array( '#fef3c7', '#92400e', 'MISMATCH' ),
            'orphan'   => array( '#e5e7eb', '#374151', 'NO USER' ),
            'zero'     => array( '#f1f5f9', '#475569', 'ZERO' ),
        );
        $m = $map[ $status ] ?? array( '#f1f5f9', '#475569', strtoupper( $status ) );
        return sprintf(
            '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:%s;color:%s;font-size:11px;font-weight:700;letter-spacing:.3px">%s</span>',
            esc_attr( $m[0] ), esc_attr( $m[1] ), esc_html( $m[2] )
        );
    };

    $base_url = admin_url( 'edit.php?post_type=prolex_order&page=epbd-credit-reconcile' );
    ?>
    <div class="wrap">
        <h1>🔍 Refund Reconciliation</h1>
        <p class="description" style="max-width:780px">Compares every refunded order against the store-credit ledger. Expected = order total + credit-used (both restored on refund). Actual = sum of <code>refund</code> ledger rows referencing the order. Use the filters to scope by date range, single order, user, or email.</p>
        <?php echo $notice; ?>

        <form method="get" style="background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:14px 16px;margin:14px 0;display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px 14px;align-items:end">
            <input type="hidden" name="post_type" value="prolex_order">
            <input type="hidden" name="page" value="epbd-credit-reconcile">
            <label style="display:grid;gap:4px;font-size:12px;color:#475569"><span>From</span>
                <input type="date" name="from" value="<?php echo esc_attr( $f['from'] ); ?>"></label>
            <label style="display:grid;gap:4px;font-size:12px;color:#475569"><span>To</span>
                <input type="date" name="to" value="<?php echo esc_attr( $f['to'] ); ?>"></label>
            <label style="display:grid;gap:4px;font-size:12px;color:#475569"><span>Order #</span>
                <input type="number" name="order_id" min="1" value="<?php echo $f['order_id'] ? (int) $f['order_id'] : ''; ?>" placeholder="e.g. 1234"></label>
            <label style="display:grid;gap:4px;font-size:12px;color:#475569"><span>User ID</span>
                <input type="number" name="user_id" min="1" value="<?php echo $f['user_id'] ? (int) $f['user_id'] : ''; ?>" placeholder="e.g. 42"></label>
            <label style="display:grid;gap:4px;font-size:12px;color:#475569"><span>Email (exact)</span>
                <input type="email" name="email" value="<?php echo esc_attr( $f['email'] ); ?>" placeholder="user@example.com"></label>
            <label style="display:grid;gap:4px;font-size:12px;color:#475569;grid-column:span 2"><span>Search (email / username / name substring)</span>
                <input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="rahim or @gmail.com"></label>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <button type="submit" class="button button-primary">Apply filters</button>
                <?php
                // Quick range presets.
                $today = current_time( 'Y-m-d' );
                $presets = array(
                    '7d'  => array( gmdate( 'Y-m-d', strtotime( '-7 days' ) ),  $today, 'Last 7d' ),
                    '30d' => array( gmdate( 'Y-m-d', strtotime( '-30 days' ) ), $today, 'Last 30d' ),
                    '90d' => array( gmdate( 'Y-m-d', strtotime( '-90 days' ) ), $today, 'Last 90d' ),
                );
                foreach ( $presets as $k => $p ) {
                    $u = add_query_arg( array( 'from' => $p[0], 'to' => $p[1] ), $base_url );
                    echo '<a class="button button-small" href="' . esc_url( $u ) . '">' . esc_html( $p[2] ) . '</a> ';
                }
                ?>
                <?php if ( $has_filter ) : ?>
                    <a class="button" href="<?php echo esc_url( $base_url ); ?>">Clear</a>
                <?php endif; ?>
            </div>
            <div style="grid-column:1/-1;font-size:12px;color:#64748b">
                <?php if ( $has_filter ) : ?>
                    Active filter: <strong><?php
                        $bits = array();
                        if ( $f['from'] || $f['to'] ) $bits[] = esc_html( ( $f['from'] ?: '…' ) . ' → ' . ( $f['to'] ?: '…' ) );
                        if ( $f['order_id'] )         $bits[] = '#' . (int) $f['order_id'];
                        if ( $f['user_id'] )          $bits[] = 'user #' . (int) $f['user_id'];
                        if ( $f['email'] )            $bits[] = esc_html( $f['email'] );
                        if ( $f['q'] )                $bits[] = '“' . esc_html( $f['q'] ) . '”';
                        echo implode( ' · ', $bits );
                    ?></strong> — <?php echo (int) $t['orders']; ?> result(s).
                <?php else : ?>
                    No filters — showing latest 500 refunded orders.
                <?php endif; ?>
            </div>
        </form>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:18px 0">
            <?php
            $card = function ( $label, $val, $color = '#0f172a' ) {
                printf(
                    '<div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px"><div style="font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.4px">%s</div><div style="font-size:22px;font-weight:700;color:%s;margin-top:4px">%s</div></div>',
                    esc_html( $label ), esc_attr( $color ), $val
                );
            };
            $card( 'Refunded orders', (int) $t['orders'] );
            $card( 'Expected credit', '৳' . number_format( $t['expected'], 2 ) );
            $card( 'Actual credit',   '৳' . number_format( $t['actual'],   2 ), '#15803d' );
            $card( 'Missing credit',  '৳' . number_format( $t['missing'],  2 ), $t['missing'] > 0 ? '#b91c1c' : '#15803d' );
            $card( 'OK',              (int) $t['ok'],         '#15803d' );
            $card( 'Mismatched',      (int) $t['mismatch_n'], $t['mismatch_n'] ? '#b45309' : '#475569' );
            $card( 'Missing entries', (int) $t['missing_n'],  $t['missing_n'] ? '#b91c1c' : '#475569' );
            $card( 'Orphan (no user)',(int) $t['orphan_n'],   $t['orphan_n']  ? '#374151' : '#475569' );
            ?>
        </div>

        <?php if ( $t['missing'] > 0 ) : ?>
        <form method="post" style="margin:10px 0 20px">
            <?php wp_nonce_field( 'epbd_reconcile' ); ?>
            <?php foreach ( $f as $k => $v ) : if ( $v === '' || $v === 0 ) continue; ?>
                <input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>">
            <?php endforeach; ?>
            <button type="submit" name="epbd_reconcile_fix_all" class="button button-primary"
                    onclick="return confirm('Apply ৳<?php echo esc_js( number_format( $t['missing'], 2 ) ); ?> in missing credit to all mismatched users in current filter?');">
                ⚡ Fix all in filter (apply ৳<?php echo esc_html( number_format( $t['missing'], 2 ) ); ?>)
            </button>
            <span class="description" style="margin-left:8px">Only acts on rows currently visible.</span>
        </form>
        <?php endif; ?>

        <?php if ( ! $rows ) : ?>
            <p><em>No refunded orders match this filter.</em></p>
        <?php else : ?>
        <table class="widefat striped">
            <thead><tr>
                <th>Order</th><th>Date</th><th>Customer</th>
                <th style="text-align:right">Total</th>
                <th style="text-align:right">Credit used</th>
                <th style="text-align:right">Expected</th>
                <th style="text-align:right">Actual</th>
                <th style="text-align:right">Diff</th>
                <th>Status</th><th>Action</th>
            </tr></thead>
            <tbody>
            <?php foreach ( $rows as $r ) :
                $row_bg = '';
                if ( $r['status'] === 'missing' )  $row_bg = 'background:#fef2f2';
                if ( $r['status'] === 'mismatch' ) $row_bg = 'background:#fffbeb';
                if ( $r['status'] === 'orphan' )   $row_bg = 'background:#f3f4f6';
                $user = $r['user_id'] ? get_user_by( 'ID', $r['user_id'] ) : null;
            ?>
                <tr style="<?php echo esc_attr( $row_bg ); ?>">
                    <td><a href="<?php echo esc_url( get_edit_post_link( $r['order_id'] ) ); ?>">#<?php echo (int) $r['order_id']; ?></a></td>
                    <td><?php echo esc_html( mysql2date( 'd M Y H:i', $r['date'] ) ); ?></td>
                    <td>
                        <?php if ( $user ) : ?>
                            <a href="<?php echo esc_url( add_query_arg( 'user_id', $user->ID, $base_url ) ); ?>" title="Filter to this user"><?php echo esc_html( $user->display_name ); ?></a><br>
                            <small style="color:#64748b"><?php echo esc_html( $user->user_email ); ?></small>
                        <?php else : ?>
                            <small style="color:#9ca3af"><?php echo esc_html( $r['email'] ?: '— no user —' ); ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;font-variant-numeric:tabular-nums">৳<?php echo number_format( $r['total'], 2 ); ?></td>
                    <td style="text-align:right;font-variant-numeric:tabular-nums;color:<?php echo $r['credit_used'] > 0 ? '#1d4ed8' : '#94a3b8'; ?>">৳<?php echo number_format( $r['credit_used'], 2 ); ?></td>
                    <td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:600">৳<?php echo number_format( $r['expected'], 2 ); ?></td>
                    <td style="text-align:right;font-variant-numeric:tabular-nums;color:<?php echo $r['actual'] > 0 ? '#15803d' : '#94a3b8'; ?>">৳<?php echo number_format( $r['actual'], 2 ); ?></td>
                    <td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:<?php echo abs( $r['diff'] ) < 0.01 ? '#15803d' : ( $r['diff'] > 0 ? '#b91c1c' : '#b45309' ); ?>">
                        <?php echo ( $r['diff'] >= 0 ? '+' : '' ) . number_format( $r['diff'], 2 ); ?>
                    </td>
                    <td><?php echo $badge( $r['status'] ); ?></td>
                    <td>
                        <?php if ( $r['user_id'] && $r['diff'] > 0 ) : ?>
                            <form method="post" style="margin:0">
                                <?php wp_nonce_field( 'epbd_reconcile' ); ?>
                                <input type="hidden" name="order_id" value="<?php echo (int) $r['order_id']; ?>">
                                <input type="hidden" name="user_id"  value="<?php echo (int) $r['user_id']; ?>">
                                <input type="hidden" name="diff"     value="<?php echo esc_attr( $r['diff'] ); ?>">
                                <?php foreach ( $f as $k => $v ) : if ( $v === '' || $v === 0 ) continue; ?>
                                    <input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>">
                                <?php endforeach; ?>
                                <button type="submit" name="epbd_reconcile_fix_one" class="button button-small"
                                        onclick="return confirm('Apply ৳<?php echo esc_js( number_format( $r['diff'], 2 ) ); ?> to <?php echo esc_js( $user ? $user->user_email : ('#' . $r['user_id']) ); ?>?');">
                                    Apply ৳<?php echo number_format( $r['diff'], 2 ); ?>
                                </button>
                            </form>
                        <?php else : ?>
                            <span style="color:#94a3b8">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
}

<?php
/**
 * Prolex — Stock auto-tracker
 *
 * When an order's status moves to "completed", increment `_prolex_stock_sold`
 * on each product in the order by (sites * qty). Reverting away from
 * "completed" decrements it back. Idempotent via `_po_stock_credited` flag
 * on the order so multiple status flips never double-count.
 *
 * Drives the scarcity notice on single product pages — "বাকি X সাইট"
 * decreases automatically as real orders complete.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Compute total sites sold per product_id from an order's items.
 *
 * @param int $order_id
 * @return array<int,int>  [ product_id => sites_total ]
 */
function prolex_stock_units_for_order( $order_id ) {
    $items = get_post_meta( $order_id, '_po_items', true );
    $out   = array();
    if ( ! is_array( $items ) ) return $out;
    foreach ( $items as $row ) {
        $pid   = (int) ( $row['product_id'] ?? 0 );
        $sites = (int) ( $row['sites'] ?? 0 );
        $qty   = max( 1, (int) ( $row['qty'] ?? 1 ) );
        if ( $pid <= 0 ) continue;
        // Fallback: if `sites` was not captured (legacy item), try to parse
        // trailing number from the cart id (e.g. "pixelyoursite-pro-5").
        if ( $sites <= 0 ) {
            $cart_id = (string) ( $row['id'] ?? '' );
            if ( preg_match( '/-(\d+)$/', $cart_id, $m ) ) {
                $sites = (int) $m[1];
            }
        }
        if ( $sites <= 0 ) $sites = 1;
        $units = $sites * $qty;
        $out[ $pid ] = ( $out[ $pid ] ?? 0 ) + $units;
    }
    return $out;
}

/**
 * Apply a stock delta (positive = sold more, negative = release back).
 * Never lets sold go below 0; never blocks above total (notice handles that).
 */
function prolex_stock_apply_delta( $product_id, $delta ) {
    $product_id = (int) $product_id;
    $delta      = (int) $delta;
    if ( $product_id <= 0 || $delta === 0 ) return;
    $current = (int) get_post_meta( $product_id, '_prolex_stock_sold', true );
    $next    = max( 0, $current + $delta );
    update_post_meta( $product_id, '_prolex_stock_sold', (string) $next );
}

/**
 * Credit / uncredit an order against product stock. Idempotent.
 *
 * @param int    $order_id
 * @param string $direction 'credit' to add, 'uncredit' to subtract
 */
function prolex_stock_sync_order( $order_id, $direction ) {
    $order_id = (int) $order_id;
    if ( $order_id <= 0 ) return;
    $flag = (int) get_post_meta( $order_id, '_po_stock_credited', true );

    if ( $direction === 'credit' ) {
        if ( $flag === 1 ) return; // already counted
        $units = prolex_stock_units_for_order( $order_id );
        if ( empty( $units ) ) return;
        foreach ( $units as $pid => $u ) {
            prolex_stock_apply_delta( $pid, +$u );
        }
        update_post_meta( $order_id, '_po_stock_credited', '1' );
        update_post_meta( $order_id, '_po_stock_credited_at', current_time( 'mysql' ) );
    } elseif ( $direction === 'uncredit' ) {
        if ( $flag !== 1 ) return; // nothing to release
        $units = prolex_stock_units_for_order( $order_id );
        foreach ( $units as $pid => $u ) {
            prolex_stock_apply_delta( $pid, -$u );
        }
        update_post_meta( $order_id, '_po_stock_credited', '0' );
    }
}

/**
 * Hook order-status changes.
 *
 * The status meta is saved via update_post_meta() in inc/order-admin.php,
 * so we listen on `updated_post_meta` and `added_post_meta` for `_po_status`.
 */
function prolex_stock_on_status_change( $meta_id, $post_id, $meta_key, $meta_value ) {
    if ( $meta_key !== '_po_status' ) return;
    if ( get_post_type( $post_id ) !== 'prolex_order' ) return;
    $new = sanitize_key( (string) $meta_value );
    if ( $new === 'completed' ) {
        prolex_stock_sync_order( $post_id, 'credit' );
    } else {
        prolex_stock_sync_order( $post_id, 'uncredit' );
    }
}
add_action( 'updated_post_meta', 'prolex_stock_on_status_change', 10, 4 );
add_action( 'added_post_meta',   'prolex_stock_on_status_change', 10, 4 );

/**
 * Also handle direct order deletion / trashing — release the units back.
 */
add_action( 'before_delete_post', function ( $post_id ) {
    if ( get_post_type( $post_id ) !== 'prolex_order' ) return;
    prolex_stock_sync_order( $post_id, 'uncredit' );
} );
add_action( 'wp_trash_post', function ( $post_id ) {
    if ( get_post_type( $post_id ) !== 'prolex_order' ) return;
    prolex_stock_sync_order( $post_id, 'uncredit' );
} );

/* ------------------------------------------------------------------ */
/* Admin tool: recompute stock_sold from completed orders             */
/* Tools → Themes Plugin Stock Recalc                                          */
/* Admin page removed per request — auto-tracking still runs on order */
/* status changes; recalc helper kept for programmatic use only.      */
/* ------------------------------------------------------------------ */

function prolex_stock_recalc_all() {
    // 1. Reset _po_stock_credited flags so re-credit doesn't skip.
    $orders = get_posts( array(
        'post_type'      => 'prolex_order',
        'posts_per_page' => -1,
        'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
        'fields'         => 'ids',
    ) );
    // 2. Reset stock_sold on every product that has a stock_total.
    $products = get_posts( array(
        'post_type'      => 'prolex_product',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ) );
    foreach ( $products as $pid ) {
        update_post_meta( $pid, '_prolex_stock_sold', '0' );
    }
    foreach ( $orders as $oid ) {
        update_post_meta( $oid, '_po_stock_credited', '0' );
    }
    // 3. Re-credit every completed order.
    $completed = 0; $total_units = 0;
    foreach ( $orders as $oid ) {
        $status = (string) get_post_meta( $oid, '_po_status', true );
        if ( $status !== 'completed' ) continue;
        $units = prolex_stock_units_for_order( $oid );
        foreach ( $units as $u ) $total_units += $u;
        prolex_stock_sync_order( $oid, 'credit' );
        $completed++;
    }
    return sprintf(
        '✅ রিক্যালকুলেট সম্পন্ন — <strong>%d</strong> completed অর্ডার, মোট <strong>%d</strong> সাইট বিক্রি হিসেবে গণ্য।',
        $completed, $total_units
    );
}
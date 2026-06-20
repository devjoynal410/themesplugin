<?php
/**
 * Themes Plugin Order Admin Cleanup (v1.4.36)
 *
 * 1) Hides the WP-auto-generated "Add New" entry for prolex_order — both
 *    in the left admin menu and in the top admin bar (+ New → Order).
 *    Orders are created by checkout, not by typing into post-new.php.
 * 2) Redirects /wp-admin/post-new.php?post_type=prolex_order to the
 *    Orders list with an explanatory notice so admins aren't confused
 *    when they hit the URL directly.
 * 3) Provides a proper "✍️ Add Manual Order" submenu under Themes Plugin Orders
 *    that collects the required _po_* meta (name, email, phone, item,
 *    total, status, note) and saves a complete order in one form.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* 1a) Remove the "Add New" submenu under Themes Plugin Orders. */
add_action( 'admin_menu', function () {
    remove_submenu_page( 'edit.php?post_type=prolex_order', 'post-new.php?post_type=prolex_order' );
}, 999 );

/* 1b) Remove from top admin bar (+ New → Order). */
add_action( 'admin_bar_menu', function ( $bar ) {
    $bar->remove_node( 'new-prolex_order' );
}, 999 );

/* 2) Redirect direct visits to the orders list with a notice. */
add_action( 'load-post-new.php', function () {
    if ( ! isset( $_GET['post_type'] ) || 'prolex_order' !== $_GET['post_type'] ) return;
    if ( ! current_user_can( 'edit_posts' ) ) return;
    if ( isset( $_GET['epbd_manual'] ) ) return; // allow manual-order form to keep using post-new.php-style URL if needed
    wp_safe_redirect( admin_url( 'edit.php?post_type=prolex_order&epbd_no_new=1' ) );
    exit;
} );

add_action( 'admin_notices', function () {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'edit-prolex_order' !== $screen->id ) return;
    if ( empty( $_GET['epbd_no_new'] ) ) return;
    $manual_url = admin_url( 'edit.php?post_type=prolex_order&page=epbd-add-manual-order' );
    printf(
        '<div class="notice notice-info is-dismissible"><p><strong>Orders manual ভাবে post editor থেকে create করা হয় না।</strong> Customer checkout সম্পন্ন করলে এখানে অর্ডার auto-আসবে। হাতে অর্ডার বসাতে চাইলে <a href="%s"><strong>✍️ Add Manual Order</strong></a> ব্যবহার করুন।</p></div>',
        esc_url( $manual_url )
    );
} );

/* 3) Manual Order submenu + handler. */
add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=prolex_order',
        'Add Manual Order',
        '✍️ Add Manual Order',
        'edit_posts',
        'epbd-add-manual-order',
        'epbd_manual_order_page'
    );
} );

function epbd_manual_order_page() {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'denied' );

    $notice = '';

    if ( isset( $_POST['epbd_manual_save'] ) && check_admin_referer( 'epbd_manual_order' ) ) {
        $name   = sanitize_text_field( wp_unslash( $_POST['name']   ?? '' ) );
        $email  = sanitize_email( wp_unslash( $_POST['email']      ?? '' ) );
        $phone  = sanitize_text_field( wp_unslash( $_POST['phone']  ?? '' ) );
        $item   = sanitize_text_field( wp_unslash( $_POST['item']   ?? '' ) );
        $cat    = sanitize_text_field( wp_unslash( $_POST['cat']    ?? '' ) );
        $price  = (float) ( $_POST['price'] ?? 0 );
        $qty    = max( 1, (int) ( $_POST['qty'] ?? 1 ) );
        $method = sanitize_key( $_POST['method']   ?? 'manual' );
        $txn    = sanitize_text_field( wp_unslash( $_POST['txn']    ?? '' ) );
        $status = sanitize_key( $_POST['status']   ?? 'pending' );
        $note   = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );

        if ( ! $name || ! $email || ! $item || $price <= 0 ) {
            $notice = '<div class="notice notice-error"><p>Name, email, item, এবং price (>0) আবশ্যক।</p></div>';
        } else {
            $total = round( $price * $qty, 2 );
            $author = email_exists( $email ) ?: get_current_user_id();
            $oid = wp_insert_post( array(
                'post_type'   => 'prolex_order',
                'post_status' => 'publish',
                'post_title'  => sprintf( 'Manual #%s — %s (৳%s)', date_i18n( 'YmdHis' ), $name, number_format( $total, 0 ) ),
                'post_author' => (int) $author,
            ), true );
            if ( is_wp_error( $oid ) ) {
                $notice = '<div class="notice notice-error"><p>' . esc_html( $oid->get_error_message() ) . '</p></div>';
            } else {
                update_post_meta( $oid, '_po_name',   $name );
                update_post_meta( $oid, '_po_email',  $email );
                update_post_meta( $oid, '_po_phone',  $phone );
                update_post_meta( $oid, '_po_method', $method );
                update_post_meta( $oid, '_po_txn',    $txn );
                update_post_meta( $oid, '_po_note',   $note );
                update_post_meta( $oid, '_po_total',  $total );
                update_post_meta( $oid, '_po_status', $status );
                update_post_meta( $oid, '_po_items',  array( array(
                    'id'    => sanitize_title( $item ),
                    'name'  => $item,
                    'cat'   => $cat,
                    'price' => $price,
                    'qty'   => $qty,
                ) ) );
                update_post_meta( $oid, '_po_manual', 1 );

                $edit = get_edit_post_link( $oid, 'raw' );
                $notice = '<div class="notice notice-success"><p>✅ অর্ডার #' . (int) $oid . ' তৈরি হয়েছে। <a href="' . esc_url( $edit ) . '">Open order →</a></p></div>';
            }
        }
    }

    $statuses = array( 'pending', 'paid', 'processing', 'completed', 'delivered', 'cancelled', 'refunded' );
    $methods  = array( 'manual' => 'Manual / Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank Transfer' );
    ?>
    <div class="wrap">
        <h1>✍️ Add Manual Order</h1>
        <p class="description" style="max-width:780px">যখন customer অফলাইনে / WhatsApp / phone-এ অর্ডার দিয়েছে, তখন এই form দিয়ে অর্ডার register করুন। সব meta (<code>_po_*</code>) সঠিক ভাবে save হবে এবং Refund, Reconciliation, Referral সব auto-trigger কাজ করবে।</p>
        <?php echo $notice; ?>

        <form method="post" style="background:#fff;border:1px solid #c3c4c7;padding:20px 22px;border-radius:8px;max-width:820px;margin:18px 0">
            <?php wp_nonce_field( 'epbd_manual_order' ); ?>
            <h2 style="margin-top:0;font-size:16px;color:#334155">👤 Customer</h2>
            <table class="form-table">
                <tr><th><label>Name *</label></th><td><input type="text" name="name" required class="regular-text"></td></tr>
                <tr><th><label>Email *</label></th><td><input type="email" name="email" required class="regular-text"> <span class="description">এই email-এ user account থাকলে order তার নামে যাবে।</span></td></tr>
                <tr><th><label>Phone</label></th><td><input type="text" name="phone" class="regular-text" placeholder="01XXXXXXXXX"></td></tr>
            </table>

            <h2 style="margin-top:20px;font-size:16px;color:#334155">🛒 Item</h2>
            <table class="form-table">
                <tr><th><label>Product / Item *</label></th><td><input type="text" name="item" required class="regular-text" placeholder="Theme name / Service"></td></tr>
                <tr><th><label>Category</label></th><td><input type="text" name="cat" class="regular-text" placeholder="theme / plugin / service"></td></tr>
                <tr><th><label>Unit Price (৳) *</label></th><td><input type="number" step="0.01" min="0" name="price" required style="width:160px"></td></tr>
                <tr><th><label>Quantity</label></th><td><input type="number" min="1" name="qty" value="1" style="width:100px"></td></tr>
            </table>

            <h2 style="margin-top:20px;font-size:16px;color:#334155">💳 Payment & Status</h2>
            <table class="form-table">
                <tr><th><label>Method</label></th><td>
                    <select name="method">
                        <?php foreach ( $methods as $k => $v ) printf( '<option value="%s">%s</option>', esc_attr( $k ), esc_html( $v ) ); ?>
                    </select>
                </td></tr>
                <tr><th><label>Transaction ID</label></th><td><input type="text" name="txn" class="regular-text" placeholder="TrxID / receipt #"></td></tr>
                <tr><th><label>Status</label></th><td>
                    <select name="status">
                        <?php foreach ( $statuses as $s ) printf( '<option value="%s"%s>%s</option>', esc_attr( $s ), selected( $s, 'pending', false ), esc_html( ucfirst( $s ) ) ); ?>
                    </select>
                    <p class="description"><code>completed</code> select করলে referral bonus এবং fulfillment hooks auto-trigger হবে।</p>
                </td></tr>
                <tr><th><label>Note</label></th><td><textarea name="note" rows="3" class="large-text" placeholder="Internal note / source"></textarea></td></tr>
            </table>

            <p>
                <button type="submit" name="epbd_manual_save" class="button button-primary button-large">Create Order</button>
                <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=prolex_order' ) ); ?>" style="margin-left:8px">Cancel</a>
            </p>
        </form>
    </div>
    <?php
}

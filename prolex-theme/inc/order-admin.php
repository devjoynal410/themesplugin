<?php
/**
 * Prolex — Order admin UI (meta boxes + list columns + status control)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'add_meta_boxes', function () {
    add_meta_box( 'prolex_order_customer', '👤 Customer Info', 'prolex_mb_order_customer', 'prolex_order', 'normal', 'high' );
    add_meta_box( 'prolex_order_items',    '🛒 Order Items',   'prolex_mb_order_items',    'prolex_order', 'normal', 'high' );
    add_meta_box( 'prolex_order_payment',  '💳 Payment Info',  'prolex_mb_order_payment',  'prolex_order', 'normal', 'default' );
    add_meta_box( 'prolex_order_status',   '📦 Order Status',  'prolex_mb_order_status',   'prolex_order', 'side',   'high' );
    add_meta_box( 'prolex_order_actions',  '⚡ Quick Actions', 'prolex_mb_order_actions',  'prolex_order', 'side',   'default' );
} );

function prolex_oa_row( $label, $value, $is_html = false ) {
    echo '<tr><th style="width:160px;text-align:left;padding:8px;background:#f6f7f7;border:1px solid #dcdcde;">' . esc_html( $label ) . '</th>';
    echo '<td style="padding:8px;border:1px solid #dcdcde;">' . ( $is_html ? $value : esc_html( (string) $value ) ) . '</td></tr>';
}

function prolex_mb_order_customer( $post ) {
    $name    = get_post_meta( $post->ID, '_po_name', true );
    $email   = get_post_meta( $post->ID, '_po_email', true );
    $phone   = get_post_meta( $post->ID, '_po_phone', true );
    $address = get_post_meta( $post->ID, '_po_address', true );
    $note    = get_post_meta( $post->ID, '_po_note', true );
    $author  = (int) $post->post_author;
    echo '<table style="width:100%;border-collapse:collapse;">';
    prolex_oa_row( 'নাম / Name',     $name ?: '—' );
    prolex_oa_row( 'ইমেইল / Email',  $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '—', true );
    $wa_digits = $phone ? preg_replace( '/\D/', '', $phone ) : '';
    prolex_oa_row( 'ফোন / Phone',    $phone ? '<a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a> &middot; <a href="https://wa.me/' . esc_attr( $wa_digits ) . '" target="_blank">WhatsApp</a>' : '—', true );
    prolex_oa_row( 'ঠিকানা / Address', nl2br( esc_html( $address ?: '—' ) ), true );
    prolex_oa_row( 'নোট / Note',     nl2br( esc_html( $note ?: '—' ) ), true );
    if ( $author ) {
        $u = get_user_by( 'id', $author );
        if ( $u ) prolex_oa_row( 'User Account', '<a href="' . esc_url( get_edit_user_link( $author ) ) . '">' . esc_html( $u->user_email ) . '</a> (ID: ' . $author . ')', true );
    } else {
        prolex_oa_row( 'User Account', 'Guest checkout' );
    }
    echo '</table>';
}

function prolex_mb_order_items( $post ) {
    $items       = get_post_meta( $post->ID, '_po_items', true );
    $total       = (float) get_post_meta( $post->ID, '_po_total', true );
    $subtotal    = get_post_meta( $post->ID, '_po_subtotal', true );
    $credit_used = (float) get_post_meta( $post->ID, '_po_credit_used', true );
    $tier_pct    = (int)   get_post_meta( $post->ID, '_po_tier_pct',    true );
    $tier_amount = (float) get_post_meta( $post->ID, '_po_tier_amount', true );
    $tier_label  = (string) get_post_meta( $post->ID, '_po_tier_label', true );
    $cpn_code    = (string) get_post_meta( $post->ID, '_po_coupon_code',   true );
    $cpn_amount  = (float)  get_post_meta( $post->ID, '_po_coupon_amount', true );

    if ( ! is_array( $items ) || empty( $items ) ) {
        echo '<p><em>কোনো আইটেম পাওয়া যায়নি।</em></p>';
        return;
    }
    echo '<table class="widefat striped">';
    echo '<thead><tr><th>#</th><th>প্রোডাক্ট</th><th>ক্যাটাগরি</th><th style="text-align:right;">দাম</th><th style="text-align:center;">কোয়ান্টিটি</th><th style="text-align:right;">সাব-টোটাল</th></tr></thead><tbody>';
    $i = 0;
    foreach ( $items as $row ) {
        $i++;
        $price = (float) ( $row['price'] ?? 0 );
        $qty   = (int)   ( $row['qty'] ?? 1 );
        $line  = $price * $qty;
        $name  = (string) ( $row['name'] ?? '—' );
        $url   = (string) ( $row['url']  ?? '' );
        $cat   = (string) ( $row['cat']  ?? '' );
        echo '<tr>';
        echo '<td>' . $i . '</td>';
        echo '<td>' . ( $url ? '<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . '</td>';
        echo '<td>' . esc_html( $cat ) . '</td>';
        echo '<td style="text-align:right;">৳' . number_format( $price, 0 ) . '</td>';
        echo '<td style="text-align:center;">' . $qty . '</td>';
        echo '<td style="text-align:right;">৳' . number_format( $line, 0 ) . '</td>';
        echo '</tr>';
    }
    echo '</tbody><tfoot>';
    $has_breakdown = ( $tier_amount > 0 || $cpn_amount > 0 || $credit_used > 0 );
    if ( $has_breakdown && $subtotal !== '' ) {
        echo '<tr><th colspan="5" style="text-align:right;">সাব-টোটাল</th><th style="text-align:right;">৳' . number_format( (float) $subtotal + (float) $credit_used + (float) $tier_amount + (float) $cpn_amount, 0 ) . '</th></tr>';
    }
    if ( $tier_amount > 0 ) {
        $tlbl = $tier_label ? ' (' . esc_html( $tier_label ) . ')' : '';
        echo '<tr><th colspan="5" style="text-align:right;color:#1a7f37;">🎉 অটো ডিসকাউন্ট ' . $tier_pct . '%' . $tlbl . '</th><th style="text-align:right;color:#1a7f37;">− ৳' . number_format( $tier_amount, 0 ) . '</th></tr>';
    }
    if ( $cpn_amount > 0 ) {
        echo '<tr><th colspan="5" style="text-align:right;color:#1a7f37;">কুপন' . ( $cpn_code ? ' (' . esc_html( $cpn_code ) . ')' : '' ) . '</th><th style="text-align:right;color:#1a7f37;">− ৳' . number_format( $cpn_amount, 0 ) . '</th></tr>';
    }
    if ( $credit_used > 0 ) {
        echo '<tr><th colspan="5" style="text-align:right;color:#1a7f37;">Store Credit ব্যবহার</th><th style="text-align:right;color:#1a7f37;">− ৳' . number_format( $credit_used, 0 ) . '</th></tr>';
    }
    echo '<tr><th colspan="5" style="text-align:right;font-size:15px;">মোট পরিশোধযোগ্য</th><th style="text-align:right;font-size:15px;color:#b32d2e;">৳' . number_format( $total, 0 ) . '</th></tr>';
    echo '</tfoot></table>';
}

function prolex_mb_order_payment( $post ) {
    $method = get_post_meta( $post->ID, '_po_method', true );
    $txn    = get_post_meta( $post->ID, '_po_txn', true );
    $total  = (float) get_post_meta( $post->ID, '_po_total', true );
    echo '<table style="width:100%;border-collapse:collapse;">';
    prolex_oa_row( 'মেথড / Method',         $method ? strtoupper( $method ) : '—' );
    prolex_oa_row( 'ট্রানজেকশন ID / TxID', $txn ?: '—' );
    prolex_oa_row( 'মোট / Total',           '৳' . number_format( $total, 0 ) );
    prolex_oa_row( 'অর্ডারের তারিখ',         get_the_date( 'd M Y, h:i A', $post ) );
    echo '</table>';
}

function prolex_mb_order_status( $post ) {
    wp_nonce_field( 'prolex_order_status_save', 'prolex_order_status_nonce' );
    $current = get_post_meta( $post->ID, '_po_status', true ) ?: 'pending';
    $opts = array(
        'pending'    => '⏳ Pending (নতুন)',
        'processing' => '🔄 Processing (প্রসেসিং)',
        'completed'  => '✅ Completed (সম্পন্ন)',
        'cancelled'  => '❌ Cancelled (বাতিল)',
        'refunded'   => '💸 Refunded (ফেরত)',
    );
    echo '<p><label style="font-weight:600;display:block;margin-bottom:6px;">বর্তমান স্ট্যাটাস</label>';
    echo '<select name="_po_status" style="width:100%;">';
    foreach ( $opts as $k => $label ) {
        printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $current, $k, false ), esc_html( $label ) );
    }
    echo '</select></p>';
    echo '<p style="color:#646970;font-size:12px;margin:8px 0 0;">স্ট্যাটাস বদলে Update বোতাম চাপুন।</p>';
}

function prolex_mb_order_actions( $post ) {
    $email = get_post_meta( $post->ID, '_po_email', true );
    $phone = get_post_meta( $post->ID, '_po_phone', true );
    $wa    = $phone ? 'https://wa.me/' . preg_replace( '/\D/', '', $phone ) : '';
    if ( $email ) echo '<p style="margin:0 0 6px;"><a class="button button-primary" style="width:100%;text-align:center;" href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( 'অর্ডার #' . $post->ID ) . '">📧 ইমেইল করুন</a></p>';
    if ( $wa )    echo '<p style="margin:0 0 6px;"><a class="button" style="width:100%;text-align:center;" target="_blank" href="' . esc_url( $wa ) . '">💬 WhatsApp</a></p>';
    if ( $phone ) echo '<p style="margin:0;"><a class="button" style="width:100%;text-align:center;" href="tel:' . esc_attr( $phone ) . '">📞 কল করুন</a></p>';
}

add_action( 'save_post_prolex_order', function ( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( empty( $_POST['prolex_order_status_nonce'] ) || ! wp_verify_nonce( $_POST['prolex_order_status_nonce'], 'prolex_order_status_save' ) ) return;
    if ( isset( $_POST['_po_status'] ) ) {
        $allowed = array( 'pending', 'processing', 'completed', 'cancelled', 'refunded' );
        $new = sanitize_key( $_POST['_po_status'] );
        if ( in_array( $new, $allowed, true ) ) {
            update_post_meta( $post_id, '_po_status', $new );
        }
    }
} );

add_filter( 'manage_prolex_order_posts_columns', function ( $cols ) {
    $new = array();
    $new['cb']        = $cols['cb'] ?? '';
    $new['title']     = 'Order';
    $new['customer']  = 'Customer';
    $new['contact']   = 'Contact';
    $new['total']     = 'Total';
    $new['method']    = 'Payment';
    $new['po_status'] = 'Status';
    $new['date']      = $cols['date'] ?? 'Date';
    return $new;
} );
add_action( 'manage_prolex_order_posts_custom_column', function ( $col, $post_id ) {
    switch ( $col ) {
        case 'customer':
            echo esc_html( get_post_meta( $post_id, '_po_name', true ) ?: '—' );
            break;
        case 'contact':
            $em = get_post_meta( $post_id, '_po_email', true );
            $ph = get_post_meta( $post_id, '_po_phone', true );
            if ( $em ) echo '<div>' . esc_html( $em ) . '</div>';
            if ( $ph ) echo '<div style="color:#646970;">' . esc_html( $ph ) . '</div>';
            if ( ! $em && ! $ph ) echo '—';
            break;
        case 'total':
            echo '৳' . number_format( (float) get_post_meta( $post_id, '_po_total', true ), 0 );
            break;
        case 'method':
            echo esc_html( strtoupper( (string) get_post_meta( $post_id, '_po_method', true ) ) ?: '—' );
            break;
        case 'po_status':
            $s = get_post_meta( $post_id, '_po_status', true ) ?: 'pending';
            $map = array(
                'pending'    => array( '⏳ Pending', '#996800', '#fcf9e8' ),
                'processing' => array( '🔄 Processing', '#0a4b78', '#e5f5fa' ),
                'completed'  => array( '✅ Completed', '#1a7f37', '#dafbe1' ),
                'cancelled'  => array( '❌ Cancelled', '#b32d2e', '#ffebe9' ),
                'refunded'   => array( '💸 Refunded', '#6e40c9', '#f5edff' ),
            );
            $m = $map[ $s ] ?? array( ucfirst( $s ), '#333', '#eee' );
            printf( '<span style="display:inline-block;padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;color:%s;background:%s;">%s</span>', esc_attr( $m[1] ), esc_attr( $m[2] ), esc_html( $m[0] ) );
            break;
    }
}, 10, 2 );

add_action( 'restrict_manage_posts', function ( $post_type ) {
    if ( 'prolex_order' !== $post_type ) return;
    $current = isset( $_GET['po_status'] ) ? sanitize_key( $_GET['po_status'] ) : '';
    $opts = array(
        ''           => 'All statuses',
        'pending'    => '⏳ Pending',
        'processing' => '🔄 Processing',
        'completed'  => '✅ Completed',
        'cancelled'  => '❌ Cancelled',
        'refunded'   => '💸 Refunded',
    );
    echo '<select name="po_status">';
    foreach ( $opts as $k => $label ) {
        printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $current, $k, false ), esc_html( $label ) );
    }
    echo '</select>';
} );
add_action( 'pre_get_posts', function ( $q ) {
    if ( ! is_admin() || ! $q->is_main_query() ) return;
    if ( ( $q->get( 'post_type' ) ) !== 'prolex_order' ) return;
    if ( ! empty( $_GET['po_status'] ) ) {
        $q->set( 'meta_query', array( array(
            'key'   => '_po_status',
            'value' => sanitize_key( $_GET['po_status'] ),
        ) ) );
    }
} );

add_action( 'add_meta_boxes', function () {
    remove_meta_box( 'postcustom', 'prolex_order', 'normal' );
    // Default WP boxes that have no purpose on an order
    remove_meta_box( 'slugdiv',           'prolex_order', 'normal' );
    remove_meta_box( 'authordiv',         'prolex_order', 'normal' );
    remove_meta_box( 'postexcerpt',       'prolex_order', 'normal' );
    remove_meta_box( 'trackbacksdiv',     'prolex_order', 'normal' );
    remove_meta_box( 'commentstatusdiv',  'prolex_order', 'normal' );
    remove_meta_box( 'commentsdiv',       'prolex_order', 'normal' );
    remove_meta_box( 'revisionsdiv',      'prolex_order', 'normal' );
    remove_meta_box( 'formatdiv',         'prolex_order', 'side'   );
}, 99 );

/* Hide unused rows inside the default Publish box on prolex_order edit screen.
   Order workflow uses the custom "📦 Order Status" box, so Status / Visibility /
   Revisions rows in Publish only add clutter. We keep Update/Move-to-Trash. */
add_action( 'admin_head-post.php', 'prolex_order_admin_css_cleanup' );
add_action( 'admin_head-post-new.php', 'prolex_order_admin_css_cleanup' );
function prolex_order_admin_css_cleanup() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'prolex_order' !== $screen->post_type ) return;
    echo '<style>
        #submitdiv #misc-publishing-actions .misc-pub-post-status,
        #submitdiv #misc-publishing-actions .misc-pub-visibility,
        #submitdiv #misc-publishing-actions .misc-pub-revisions,
        #submitdiv #misc-publishing-actions .misc-pub-curtime { display:none; }
    </style>';
}

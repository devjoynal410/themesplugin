<?php
/**
 * Themes Plugin Child — Yearly Clients tracker (v1.4.3)
 *
 * Lists every order that contains at least one product flagged
 * _prolex_is_yearly. Surfaces website URL, expiry, days-left, and a
 * one-click WhatsApp contact button. Site owner can edit the customer's
 * Website URL inline from the drawer (saved to order meta _client_website).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Helpers ---------- */
function epbd_yc_phone_digits( $raw ) { return preg_replace( '/[^\d]/', '', (string) $raw ); }

function epbd_yc_wa_link( $phone, $msg = '' ) {
    $d = epbd_yc_phone_digits( $phone );
    if ( ! $d ) return '';
    if ( strlen( $d ) <= 11 && strpos( $d, '880' ) !== 0 ) $d = '880' . ltrim( $d, '0' );
    $url = 'https://wa.me/' . $d;
    if ( $msg ) $url .= '?text=' . rawurlencode( $msg );
    return $url;
}

/** Returns true if any item in the order is from a yearly product. */
function epbd_order_is_yearly( $order_id ) {
    $cached = get_post_meta( $order_id, '_is_yearly_order', true );
    if ( $cached === '1' ) return true;
    $items = function_exists( 'epbd_order_resolved_items' ) ? epbd_order_resolved_items( $order_id ) : array();
    foreach ( $items as $it ) {
        if ( ! empty( $it['yearly'] ) ) {
            update_post_meta( $order_id, '_is_yearly_order', '1' );
            return true;
        }
    }
    return false;
}

/* Auto-tag yearly orders on save so the listing query stays fast. */
add_action( 'save_post_prolex_order', function ( $post_id ) {
    if ( wp_is_post_revision( $post_id ) ) return;
    delete_post_meta( $post_id, '_is_yearly_order' );
    epbd_order_is_yearly( $post_id );
} );

/* ---------- Submenu page ---------- */
add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=prolex_order',
        __( 'Yearly Clients', 'prolex-child' ),
        __( '📅 Yearly Clients', 'prolex-child' ),
        'edit_posts',
        'epbd-yearly-clients',
        'epbd_render_yearly_clients_page'
    );
} );

/**
 * Returns normalized rows after applying all filters (status, search, product).
 * @param array $filters [status, s, yearly_product]
 * @param int   $limit   max rows (-1 = all)
 */
function epbd_yc_filtered_rows( $filters = array(), $limit = -1 ) {
    $filter   = $filters['status']         ?? 'all';
    $search   = $filters['s']              ?? '';
    $pid      = (int) ( $filters['yearly_product'] ?? 0 );
    $now      = current_time( 'timestamp' );

    $args = array(
        'post_type'      => 'prolex_order',
        'post_status'    => 'any',
        'posts_per_page' => $limit > 0 ? $limit : -1,
        'meta_query'     => array( array( 'key' => '_is_yearly_order', 'value' => '1' ) ),
        'orderby'        => 'meta_value',
        'meta_key'       => '_license_expires_at',
        'order'          => 'ASC',
    );
    if ( $search ) $args['s'] = $search;

    $rows = array();
    foreach ( get_posts( $args ) as $p ) {
        $id = $p->ID;
        if ( $pid ) {
            $items = function_exists( 'epbd_order_resolved_items' ) ? epbd_order_resolved_items( $id ) : array();
            $match = false;
            foreach ( $items as $it ) if ( (int) ( $it['product_id'] ?? 0 ) === $pid ) { $match = true; break; }
            if ( ! $match ) continue;
        }
        $exp    = get_post_meta( $id, '_license_expires_at', true );
        $exp_ts = $exp ? strtotime( $exp ) : 0;
        $days   = $exp_ts ? (int) floor( ( $exp_ts - $now ) / DAY_IN_SECONDS ) : null;
        if ( $filter === 'active'   && ( $days === null || $days < 30 ) ) continue;
        if ( $filter === 'expiring' && ( $days === null || $days < 0 || $days > 30 ) ) continue;
        if ( $filter === 'expired'  && ( $days === null || $days >= 0 ) ) continue;

        $no   = get_post_meta( $id, '_order_no', true ) ?: ( '#' . $id );
        $nm   = get_post_meta( $id, '_customer_name', true );
        $log  = get_post_meta( $id, '_wa_log', true );
        $last = is_array( $log ) && $log ? end( $log ) : null;

        $rows[] = array(
            'id'        => $id,
            'order_no'  => $no,
            'name'      => $nm,
            'email'     => get_post_meta( $id, '_customer_email', true ),
            'phone'     => get_post_meta( $id, '_customer_phone', true ),
            'website'   => get_post_meta( $id, '_client_website', true ),
            'activated' => get_post_meta( $id, '_fulfilled_at', true ),
            'expires'   => $exp,
            'days'      => $days,
            'last_wa'   => $last,
            'msg'       => sprintf( "প্রিয় %s, আপনার Order #%s (মেয়াদ: %s) — আমাদের সাথে যোগাযোগের জন্য ধন্যবাদ।", $nm ?: 'গ্রাহক', $no, $exp ?: 'N/A' ),
        );
    }
    return $rows;
}

function epbd_render_yearly_clients_page() {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Forbidden', 403 );

    $filters = array(
        'status'         => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all',
        's'              => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
        'yearly_product' => isset( $_GET['yearly_product'] ) ? (int) $_GET['yearly_product'] : 0,
    );
    $paged    = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 );
    $per_page = 30;

    $rows    = epbd_yc_filtered_rows( $filters, -1 );
    $total   = count( $rows );
    $page_rows = array_slice( $rows, ( $paged - 1 ) * $per_page, $per_page );

    // Expiring-soon alert (≤30 days, not expired). Computed across full filtered set.
    $expiring = array_values( array_filter( $rows, function ( $r ) { return $r['days'] !== null && $r['days'] >= 0 && $r['days'] <= 30; } ) );

    $wa_admin = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'header_whatsapp', '' ) : '';

    // Build CSV URL with same filters preserved.
    $csv_url = wp_nonce_url( add_query_arg(
        array_merge( array( 'action' => 'epbd_yc_csv' ), array_filter( $filters, function ( $v ) { return $v !== '' && $v !== 0 && $v !== 'all'; } ) ),
        admin_url( 'admin-post.php' )
    ), 'epbd_yc_csv' );

    echo '<div class="wrap"><h1 class="wp-heading-inline">📅 Yearly Clients</h1>';
    printf( '<a class="page-title-action" href="%s">📄 Download CSV (filtered)</a>', esc_url( $csv_url ) );
    echo '<p style="color:#6b7280;margin:4px 0 14px;">' . esc_html( sprintf( __( 'Total: %d yearly orders. মেয়াদ-শেষের নিকটতম অর্ডার আগে দেখানো হচ্ছে।', 'prolex-child' ), $total ) ) . '</p>';

    // ===== Expiring-soon alert section =====
    if ( $filters['status'] !== 'expiring' && $expiring ) {
        echo '<div class="notice notice-warning" style="padding:12px 14px;margin:10px 0 16px;">';
        echo '<h3 style="margin:0 0 6px;">⚠️ ' . esc_html( sprintf( _n( '%d yearly client expiring in next 30 days', '%d yearly clients expiring in next 30 days', count( $expiring ), 'prolex-child' ), count( $expiring ) ) ) . '</h3>';
        echo '<ul style="margin:0;padding-left:18px;list-style:disc;">';
        foreach ( array_slice( $expiring, 0, 8 ) as $r ) {
            printf(
                '<li><a href="%s"><strong>%s</strong></a> — %s · <span style="color:#b45309;">%dd left</span> · %s</li>',
                esc_url( get_edit_post_link( $r['id'] ) ),
                esc_html( $r['order_no'] ),
                esc_html( $r['name'] ?: '—' ),
                (int) $r['days'],
                esc_html( $r['expires'] )
            );
        }
        if ( count( $expiring ) > 8 ) {
            printf( '<li><em>+ %d more…</em></li>', count( $expiring ) - 8 );
        }
        echo '</ul>';
        printf( '<p style="margin:8px 0 0;"><a class="button button-secondary" href="%s">View all expiring →</a></p>',
            esc_url( add_query_arg( array_merge( $filters, array( 'status' => 'expiring' ) ), admin_url( 'edit.php?post_type=prolex_order&page=epbd-yearly-clients' ) ) )
        );
        echo '</div>';
    }

    // ===== Filter bar =====
    echo '<form method="get" style="margin:0 0 14px;">';
    echo '<input type="hidden" name="post_type" value="prolex_order">';
    echo '<input type="hidden" name="page" value="epbd-yearly-clients">';
    echo '<select name="status">';
    $opts = array(
        'all'      => __( 'All', 'prolex-child' ),
        'active'   => __( '✅ Active', 'prolex-child' ),
        'expiring' => __( '⚠️ Expiring ≤30 days', 'prolex-child' ),
        'expired'  => __( '⛔ Expired', 'prolex-child' ),
    );
    foreach ( $opts as $v => $l ) printf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( $filters['status'], $v, false ), esc_html( $l ) );
    echo '</select> ';

    $yearly_products = get_posts( array(
        'post_type'      => 'prolex_product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array( array( 'key' => '_prolex_is_yearly', 'value' => '1' ) ),
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );
    echo '<select name="yearly_product">';
    printf( '<option value="0"%s>%s</option>', selected( $filters['yearly_product'], 0, false ), esc_html__( 'All yearly products', 'prolex-child' ) );
    foreach ( $yearly_products as $yp ) {
        printf( '<option value="%d"%s>%s</option>', (int) $yp->ID, selected( $filters['yearly_product'], (int) $yp->ID, false ), esc_html( $yp->post_title ) );
    }
    echo '</select> ';

    echo '<input type="search" name="s" value="' . esc_attr( $filters['s'] ) . '" placeholder="' . esc_attr__( 'Search name/email/order…', 'prolex-child' ) . '" style="min-width:240px;"> ';
    submit_button( __( 'Filter', 'prolex-child' ), 'secondary', '', false );
    if ( $filters['yearly_product'] || $filters['status'] !== 'all' || $filters['s'] ) {
        printf( ' <a class="button" href="%s">%s</a>',
            esc_url( admin_url( 'edit.php?post_type=prolex_order&page=epbd-yearly-clients' ) ),
            esc_html__( 'Reset', 'prolex-child' )
        );
    }
    echo '</form>';

    // ===== Bulk action bar =====
    echo '<div class="tablenav top" style="background:#f9fafb;padding:8px 10px;border:1px solid #e5e7eb;border-radius:4px;margin:0 0 8px;">';
    echo '<button type="button" class="button button-primary" id="epbd-yc-bulk-wa" style="background:#25d366;border-color:#1ea952;">💬 Send WhatsApp to selected</button> ';
    echo '<span id="epbd-yc-bulk-status" style="margin-left:10px;color:#6b7280;font-size:12px;"></span>';
    echo '</div>';

    echo '<table class="wp-list-table widefat fixed striped"><thead><tr>'
       . '<td class="manage-column column-cb check-column" style="width:30px;"><input type="checkbox" id="epbd-yc-cb-all"></td>'
       . '<th>Order #</th><th>Customer</th><th>Phone</th><th>Website</th><th>Activated</th><th>Expires</th><th>Days left</th><th>Last contacted</th><th style="width:200px;">Action</th>'
       . '</tr></thead><tbody>';

    if ( ! $page_rows ) {
        echo '<tr><td colspan="10" style="padding:24px;text-align:center;color:#6b7280;">No yearly orders found.</td></tr>';
    }
    foreach ( $page_rows as $r ) {
        $badge = '—';
        if ( $r['days'] !== null ) {
            if ( $r['days'] < 0 )       $badge = '<span style="color:#fff;background:#ef4444;padding:2px 8px;border-radius:10px;font-size:11px;">⛔ Expired ' . abs( $r['days'] ) . 'd</span>';
            elseif ( $r['days'] <= 30 ) $badge = '<span style="color:#fff;background:#f59e0b;padding:2px 8px;border-radius:10px;font-size:11px;">⚠️ ' . (int) $r['days'] . 'd</span>';
            else                        $badge = '<span style="color:#fff;background:#10b981;padding:2px 8px;border-radius:10px;font-size:11px;">✅ ' . (int) $r['days'] . 'd</span>';
        }
        $wa = epbd_yc_wa_link( $r['phone'], $r['msg'] );

        $last_html = '<em style="color:#9ca3af;">never</em>';
        if ( $r['last_wa'] ) {
            $ts = isset( $r['last_wa']['ts'] ) ? strtotime( $r['last_wa']['ts'] ) : 0;
            $by = isset( $r['last_wa']['by'] ) ? (int) $r['last_wa']['by'] : 0;
            $user = $by ? get_userdata( $by ) : null;
            $when = $ts ? human_time_diff( $ts, current_time( 'timestamp' ) ) . ' ' . __( 'ago', 'prolex-child' ) : esc_html( $r['last_wa']['ts'] ?? '' );
            $kind = ! empty( $r['last_wa']['bulk'] ) ? ' · bulk' : '';
            $last_html = sprintf( '<span title="%s">%s</span><br><small style="color:#6b7280;">by %s%s</small>',
                esc_attr( $r['last_wa']['ts'] ?? '' ),
                esc_html( $when ),
                esc_html( $user ? $user->display_name : '—' ),
                esc_html( $kind )
            );
        }

        echo '<tr>';
        printf( '<th scope="row" class="check-column"><input type="checkbox" class="epbd-yc-cb" value="%d" data-wa="%s"%s></th>',
            (int) $r['id'],
            esc_attr( $wa ),
            $wa ? '' : ' disabled title="No phone number"'
        );
        echo '<td><a href="' . esc_url( get_edit_post_link( $r['id'] ) ) . '"><strong>' . esc_html( $r['order_no'] ) . '</strong></a></td>';
        echo '<td>' . esc_html( $r['name'] ?: '—' ) . '<br><small style="color:#6b7280;">' . esc_html( $r['email'] ) . '</small></td>';
        echo '<td>' . ( $r['phone'] ? '<a href="tel:' . esc_attr( epbd_yc_phone_digits( $r['phone'] ) ) . '">' . esc_html( $r['phone'] ) . '</a>' : '—' ) . '</td>';
        echo '<td>' . ( $r['website'] ? '<a href="' . esc_url( $r['website'] ) . '" target="_blank">' . esc_html( $r['website'] ) . '</a>' : '<em style="color:#9ca3af;">—</em>' ) . '</td>';
        echo '<td>' . esc_html( $r['activated'] ?: '—' ) . '</td>';
        echo '<td>' . esc_html( $r['expires'] ?: '—' ) . '</td>';
        echo '<td>' . $badge . '</td>';
        echo '<td>' . $last_html . '</td>';
        echo '<td>';
        if ( $wa ) printf( '<a class="button button-primary epbd-yc-single-wa" target="_blank" style="background:#25d366;border-color:#1ea952;" data-id="%d" href="%s">💬 WhatsApp</a> ',
            (int) $r['id'], esc_url( $wa )
        );
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    $pages = (int) ceil( $total / $per_page );
    if ( $pages > 1 ) {
        echo '<div class="tablenav"><div class="tablenav-pages">';
        echo paginate_links( array(
            'base'    => add_query_arg( 'paged', '%#%' ),
            'format'  => '',
            'current' => $paged,
            'total'   => $pages,
        ) );
        echo '</div></div>';
    }

    if ( ! $wa_admin ) {
        echo '<p style="margin-top:14px;color:#92400e;background:#fef3c7;padding:10px 12px;border-left:3px solid #f59e0b;border-radius:4px;">Tip: Appearance → Themes Plugin Settings → WhatsApp number সেট করলে ইমেইল-এ অ্যাডমিন WhatsApp বাটন যোগ হবে।</p>';
    }

    // ===== Bulk + audit JS =====
    $ajax = admin_url( 'admin-ajax.php' );
    $nonce = wp_create_nonce( 'epbd_yc_log_wa' );
    ?>
    <script>
    (function(){
      var all=document.getElementById('epbd-yc-cb-all');
      var rows=document.querySelectorAll('.epbd-yc-cb');
      if(all) all.addEventListener('change',function(){rows.forEach(function(c){if(!c.disabled)c.checked=all.checked;});});
      function logWA(ids,bulk){
        var fd=new FormData();fd.append('action','epbd_yc_log_wa');fd.append('_nonce','<?php echo esc_js( $nonce ); ?>');fd.append('bulk',bulk?'1':'0');
        ids.forEach(function(i){fd.append('ids[]',i);});
        fetch('<?php echo esc_js( $ajax ); ?>',{method:'POST',credentials:'same-origin',body:fd});
      }
      document.querySelectorAll('.epbd-yc-single-wa').forEach(function(a){
        a.addEventListener('click',function(){logWA([a.getAttribute('data-id')],false);});
      });
      var btn=document.getElementById('epbd-yc-bulk-wa');
      var status=document.getElementById('epbd-yc-bulk-status');
      if(btn) btn.addEventListener('click',function(){
        var sel=[].filter.call(rows,function(c){return c.checked && !c.disabled;});
        if(!sel.length){alert('কোনো ক্লায়েন্ট সিলেক্ট করা হয়নি।');return;}
        if(!confirm(sel.length+' টি WhatsApp ট্যাব খোলা হবে। অনুমতি দিন?'))return;
        var ids=sel.map(function(c){return c.value;});
        logWA(ids,true);
        var i=0;
        (function next(){
          if(i>=sel.length){status.textContent='✅ '+sel.length+' টি ট্যাব খোলা হয়েছে। লগে রেকর্ড হয়েছে।';return;}
          window.open(sel[i].getAttribute('data-wa'),'_blank');
          status.textContent='Opening '+(i+1)+'/'+sel.length+'…';
          i++;setTimeout(next,1200);
        })();
      });
    })();
    </script>
    <?php
    echo '</div>';
}

/* ---------- CSV download (respects filters) ---------- */
add_action( 'admin_post_epbd_yc_csv', function () {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Forbidden', 403 );
    check_admin_referer( 'epbd_yc_csv' );
    $filters = array(
        'status'         => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all',
        's'              => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
        'yearly_product' => isset( $_GET['yearly_product'] ) ? (int) $_GET['yearly_product'] : 0,
    );
    $rows  = epbd_yc_filtered_rows( $filters, -1 );
    $stamp = date_i18n( 'Ymd-His' );
    nocache_headers();
    header( 'Content-Type: text/csv; charset=UTF-8' );
    header( 'Content-Disposition: attachment; filename="epbd-yearly-clients-' . $stamp . '.csv"' );
    $out = fopen( 'php://output', 'w' );
    fwrite( $out, "\xEF\xBB\xBF" );
    fputcsv( $out, array( 'Order #', 'Customer', 'Email', 'Phone', 'Website', 'Activated', 'Expires', 'Days left', 'Last contacted (ts)', 'Last contacted (by)' ) );
    foreach ( $rows as $r ) {
        $by = '';
        if ( $r['last_wa'] && ! empty( $r['last_wa']['by'] ) ) {
            $u = get_userdata( (int) $r['last_wa']['by'] );
            if ( $u ) $by = $u->display_name;
        }
        fputcsv( $out, array(
            $r['order_no'], $r['name'], $r['email'], $r['phone'], $r['website'],
            $r['activated'], $r['expires'],
            $r['days'] === null ? '' : (int) $r['days'],
            $r['last_wa']['ts'] ?? '',
            $by,
        ) );
    }
    fclose( $out );
    exit;
} );

/* ---------- AJAX: log WhatsApp send (single or bulk) ---------- */
add_action( 'wp_ajax_epbd_yc_log_wa', function () {
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( array( 'msg' => 'forbidden' ), 403 );
    if ( ! wp_verify_nonce( $_POST['_nonce'] ?? '', 'epbd_yc_log_wa' ) ) wp_send_json_error( array( 'msg' => 'bad nonce' ), 400 );
    $ids  = array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) );
    $bulk = ! empty( $_POST['bulk'] );
    $uid  = get_current_user_id();
    $ts   = current_time( 'mysql' );
    $n    = 0;
    foreach ( $ids as $id ) {
        if ( get_post_type( $id ) !== 'prolex_order' ) continue;
        $log = get_post_meta( $id, '_wa_log', true );
        if ( ! is_array( $log ) ) $log = array();
        $log[] = array( 'ts' => $ts, 'by' => $uid, 'bulk' => $bulk );
        if ( count( $log ) > 50 ) $log = array_slice( $log, -50 );
        update_post_meta( $id, '_wa_log', $log );
        $n++;
    }
    wp_send_json_success( array( 'logged' => $n ) );
} );

/* ---------- Global admin notice for expiring-soon yearly clients ---------- */
add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'edit_posts' ) ) return;
    $screen = get_current_screen();
    if ( $screen && $screen->id === 'prolex_order_page_epbd-yearly-clients' ) return; // page already shows the alert
    $cache = get_transient( 'epbd_yc_expiring_count' );
    if ( false === $cache ) {
        $rows  = epbd_yc_filtered_rows( array(), -1 );
        $cache = count( array_filter( $rows, function ( $r ) { return $r['days'] !== null && $r['days'] >= 0 && $r['days'] <= 30; } ) );
        set_transient( 'epbd_yc_expiring_count', (int) $cache, HOUR_IN_SECONDS );
    }
    if ( $cache < 1 ) return;
    $url = admin_url( 'edit.php?post_type=prolex_order&page=epbd-yearly-clients&status=expiring' );
    printf(
        '<div class="notice notice-warning is-dismissible"><p>⚠️ <strong>%s</strong> Yearly client(s) expire in next 30 days — <a href="%s">View list →</a></p></div>',
        (int) $cache,
        esc_url( $url )
    );
} );

/* Invalidate the expiring-count cache when an order's expiry changes. */
add_action( 'updated_post_meta', function ( $mid, $oid, $key ) {
    if ( in_array( $key, array( '_license_expires_at', '_is_yearly_order', '_fulfilled_at' ), true ) ) {
        delete_transient( 'epbd_yc_expiring_count' );
    }
}, 10, 3 );

/* ---------- Drawer additions: Website URL field + WhatsApp button + Expiry ---------- */
add_filter( 'epbd_drawer_extra_sections', function ( $extra, $order_id ) {
    $site = get_post_meta( $order_id, '_client_website', true );
    $exp  = get_post_meta( $order_id, '_license_expires_at', true );
    $ph   = get_post_meta( $order_id, '_customer_phone', true );
    $nm   = get_post_meta( $order_id, '_customer_name', true );
    $no   = get_post_meta( $order_id, '_order_no', true ) ?: ( '#' . $order_id );
    $is_y = epbd_order_is_yearly( $order_id );
    $wa   = epbd_yc_wa_link( $ph, sprintf( "প্রিয় %s, আপনার Order #%s (মেয়াদ: %s) — Website URL দিন একটিভেশনের জন্য।", $nm ?: 'গ্রাহক', $no, $exp ?: 'N/A' ) );

    $save_url = wp_nonce_url( admin_url( 'admin-post.php?action=epbd_save_client_website&id=' . $order_id ), 'epbd_save_client_website_' . $order_id );

    ob_start(); ?>
    <div class="epd-section">
      <h3>লাইসেন্স অ্যাক্টিভেশন</h3>
      <table class="epd-kv">
        <tr><td>Yearly?</td><td><?php echo $is_y ? '✅ হ্যাঁ' : '— না'; ?></td></tr>
        <?php if ( $exp ) : ?>
          <tr><td>মেয়াদ শেষ</td><td><strong><?php echo esc_html( $exp ); ?></strong></td></tr>
        <?php endif; ?>
        <tr><td>Website URL</td><td>
          <form method="post" action="<?php echo esc_url( $save_url ); ?>" style="display:flex;gap:6px;">
            <input type="url" name="client_website" value="<?php echo esc_attr( $site ); ?>" placeholder="https://client-site.com" style="flex:1;">
            <button class="button button-primary" type="submit">Save</button>
          </form>
        </td></tr>
        <tr><td>WhatsApp</td><td>
          <?php if ( $wa ) : ?>
            <a class="button button-primary" target="_blank" style="background:#25d366;border-color:#1ea952;" href="<?php echo esc_url( $wa ); ?>">💬 Chat now</a>
          <?php else : ?>
            <em style="color:#9ca3af;">কাস্টমারের ফোন নম্বর নেই।</em>
          <?php endif; ?>
        </td></tr>
      </table>
    </div>
    <?php
    return $extra . ob_get_clean();
}, 20, 2 );

/* Save Website URL from drawer form. */
add_action( 'admin_post_epbd_save_client_website', function () {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Forbidden', 403 );
    $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
    if ( ! $id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'epbd_save_client_website_' . $id ) ) wp_die( 'Bad request', 400 );
    $url = isset( $_POST['client_website'] ) ? esc_url_raw( wp_unslash( $_POST['client_website'] ) ) : '';
    update_post_meta( $id, '_client_website', $url );
    wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=prolex_order' ) );
    exit;
} );

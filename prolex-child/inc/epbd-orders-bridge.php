<?php
/**
 * Themes Plugin Child — Orders bridge + admin tools (v1.3.6)
 *
 * - "Themes Plugin" top-level plugin pages (?page=epbd, ?page=epbd-*) show a prominent
 *   notice + button pointing to the native "Themes Plugin Orders" list (prolex_order CPT).
 * - Site-wide auto-redirect toggle (option: epbd_bridge_auto). When ON, ANY
 *   ?page=epbd* sub-page is redirected to the real orders list.
 * - Per-user toggle preserved (user meta: epbd_orders_autoredirect).
 * - "Themes Plugin Orders" menu label shows total count badge.
 * - Orders list page: status-based counts (Completed / Pending / Refunded /
 *   Trash) + date range filter + order number search.
 * - Settings page under "Themes Plugin Orders → Bridge Settings".
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* -----------------------------------------------------------
 * Helpers
 * --------------------------------------------------------- */
function epbd_bridge_is_auto() {
    if ( get_option( 'epbd_bridge_auto', '0' ) === '1' ) return true;
    if ( is_user_logged_in() && get_user_meta( get_current_user_id(), 'epbd_orders_autoredirect', true ) === '1' ) return true;
    return false;
}

function epbd_bridge_counts() {
    $out = array( 'total' => 0, 'publish' => 0, 'pending' => 0, 'refunded' => 0, 'trash' => 0, 'draft' => 0 );
    if ( ! post_type_exists( 'prolex_order' ) ) return $out;
    $c = wp_count_posts( 'prolex_order' );
    if ( ! $c ) return $out;
    $out['publish'] = (int) ( $c->publish ?? 0 );
    $out['pending'] = (int) ( $c->pending ?? 0 );
    $out['draft']   = (int) ( $c->draft   ?? 0 );
    $out['trash']   = (int) ( $c->trash   ?? 0 );
    // "refunded" may be a custom status or a meta value — try both.
    if ( isset( $c->refunded ) ) $out['refunded'] = (int) $c->refunded;
    if ( ! $out['refunded'] ) {
        $q = new WP_Query( array(
            'post_type'      => 'prolex_order',
            'post_status'    => 'any',
            'meta_key'       => '_order_status',
            'meta_value'     => 'refunded',
            'fields'         => 'ids',
            'posts_per_page' => 1,
            'no_found_rows'  => false,
        ) );
        $out['refunded'] = (int) $q->found_posts;
    }
    $out['total'] = $out['publish'] + $out['pending'] + $out['draft'];
    return $out;
}

/* -----------------------------------------------------------
 * Admin notice on every ?page=epbd* screen
 * --------------------------------------------------------- */
add_action( 'admin_notices', 'epbd_child_orders_bridge_notice' );
function epbd_child_orders_bridge_notice() {
    if ( ! current_user_can( 'edit_posts' ) ) return;
    $page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
    if ( strpos( $page, 'epbd' ) !== 0 ) return;
    if ( ! post_type_exists( 'prolex_order' ) ) return;

    $c   = epbd_bridge_counts();
    $url = admin_url( 'edit.php?post_type=prolex_order' );
    $set = admin_url( 'edit.php?post_type=prolex_order&page=epbd-bridge-settings' );
    ?>
    <div class="notice notice-info" style="border-left-color:#3b82f6;padding:14px 16px;">
        <p style="margin:0 0 8px;font-size:14px;">
            <strong>ℹ️ এই পেজে আপনার checkout-এর অর্ডার নেই।</strong>
            সব অর্ডার (<strong><?php echo esc_html( $c['total'] ); ?> টি</strong> — Completed
            <strong><?php echo esc_html( $c['publish'] ); ?></strong>,
            Pending <strong><?php echo esc_html( $c['pending'] ); ?></strong>,
            Refunded <strong><?php echo esc_html( $c['refunded'] ); ?></strong>)
            <strong>Themes Plugin Orders</strong> মেনুতে আছে।
        </p>
        <p style="margin:0;">
            <a href="<?php echo esc_url( $url ); ?>" class="button button-primary">📦 Themes Plugin Orders দেখুন</a>
            <a href="<?php echo esc_url( $set ); ?>" class="button" style="margin-left:6px;">⚙️ Bridge Settings</a>
        </p>
    </div>
    <?php
}

/* -----------------------------------------------------------
 * Redirect: any ?page=epbd* → real orders list when auto is on
 * --------------------------------------------------------- */
add_action( 'admin_init', function () {
    if ( ! is_admin() ) return;

    // One-click enable for current user (legacy URL preserved).
    if ( isset( $_GET['epbd_bridge'] ) && current_user_can( 'edit_posts' ) ) {
        update_user_meta( get_current_user_id(), 'epbd_orders_autoredirect', '1' );
        wp_safe_redirect( admin_url( 'edit.php?post_type=prolex_order' ) );
        exit;
    }

    $page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
    // Only redirect *legacy order-list aliases* — never blanket-redirect every
    // ?page=epbd* (that was hiding real admin pages like epbd-coupons,
    // epbd-css-debug, epbd-cta-analytics etc. behind a 302 to the orders list).
    $legacy_order_aliases = apply_filters( 'epbd_bridge_legacy_order_aliases', array(
        'epbd-orders',
        'epbd-order',
        'epbd-all-orders',
        'epbd-orders-list',
        'epbd_orders',
    ) );
    if ( ! in_array( $page, $legacy_order_aliases, true ) ) return;

    if ( epbd_bridge_is_auto() ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=prolex_order&epbd_redirected=1' ) );
        exit;
    }
} );

/* -----------------------------------------------------------
 * Settings page (submenu under Themes Plugin Orders)
 * --------------------------------------------------------- */
add_action( 'admin_menu', function () {
    if ( ! post_type_exists( 'prolex_order' ) ) return;
    add_submenu_page(
        'edit.php?post_type=prolex_order',
        __( 'Themes Plugin Bridge Settings', 'prolex-child' ),
        __( 'Bridge Settings', 'prolex-child' ),
        'manage_options',
        'epbd-bridge-settings',
        'epbd_bridge_settings_render'
    );
}, 20 );

add_action( 'admin_init', function () {
    register_setting( 'epbd_bridge_settings_group', 'epbd_bridge_auto', array(
        'type'              => 'string',
        'sanitize_callback' => function ( $v ) { return $v === '1' ? '1' : '0'; },
        'default'           => '0',
    ) );
} );

function epbd_bridge_settings_render() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $auto = get_option( 'epbd_bridge_auto', '0' ) === '1';
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Themes Plugin Bridge Settings', 'prolex-child' ); ?></h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'epbd_bridge_settings_group' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Auto-redirect Themes Plugin pages', 'prolex-child' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="epbd_bridge_auto" value="1" <?php checked( $auto ); ?> />
                            <?php esc_html_e( 'যেকোনো ?page=epbd* সাব-পেজ থেকে সরাসরি বাস্তব Themes Plugin Orders লিস্টে নিয়ে যান।', 'prolex-child' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'বন্ধ থাকলে শুধু উপরে একটি নোটিস দেখাবে।', 'prolex-child' ); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/* -----------------------------------------------------------
 * Menu label: append total count badge to "Themes Plugin Orders"
 * --------------------------------------------------------- */
add_action( 'admin_menu', function () {
    global $menu;
    if ( ! is_array( $menu ) ) return;
    if ( ! post_type_exists( 'prolex_order' ) ) return;
    $c     = epbd_bridge_counts();
    $count = $c['total'];
    foreach ( $menu as $k => $item ) {
        if ( ! isset( $item[2] ) ) continue;
        if ( $item[2] === 'edit.php?post_type=prolex_order' ) {
            $badge = sprintf(
                ' <span class="awaiting-mod count-%d"><span class="pending-count">%d</span></span>',
                $count, $count
            );
            $menu[ $k ][0] .= $badge;
            break;
        }
    }
}, 99 );

/* -----------------------------------------------------------
 * Orders list: status counts banner + date filter + order-no search
 * --------------------------------------------------------- */
add_action( 'all_admin_notices', function () {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || $screen->id !== 'edit-prolex_order' ) return;
    $c = epbd_bridge_counts();
    $base = admin_url( 'edit.php?post_type=prolex_order' );
    ?>
    <div class="notice" style="border-left:4px solid #3b82f6;background:#fff;padding:10px 14px;margin:10px 0;">
        <strong><?php esc_html_e( 'অর্ডার স্ট্যাটাস:', 'prolex-child' ); ?></strong>
        <a href="<?php echo esc_url( $base ); ?>" style="margin-left:8px;">All <strong><?php echo esc_html( $c['total'] ); ?></strong></a> ·
        <a href="<?php echo esc_url( $base . '&post_status=publish' ); ?>">Completed <strong><?php echo esc_html( $c['publish'] ); ?></strong></a> ·
        <a href="<?php echo esc_url( $base . '&post_status=pending' ); ?>">Pending <strong><?php echo esc_html( $c['pending'] ); ?></strong></a> ·
        <a href="<?php echo esc_url( $base . '&epbd_order_status=refunded' ); ?>">Refunded <strong><?php echo esc_html( $c['refunded'] ); ?></strong></a> ·
        <a href="<?php echo esc_url( $base . '&post_status=trash' ); ?>">Trash <strong><?php echo esc_html( $c['trash'] ); ?></strong></a>
    </div>
    <?php
} );

// Date range + status filter UI above the list table.
add_action( 'restrict_manage_posts', function ( $post_type ) {
    if ( 'prolex_order' !== $post_type ) return;
    $from = isset( $_GET['epbd_from'] ) ? sanitize_text_field( wp_unslash( $_GET['epbd_from'] ) ) : '';
    $to   = isset( $_GET['epbd_to'] ) ? sanitize_text_field( wp_unslash( $_GET['epbd_to'] ) ) : '';
    $st   = isset( $_GET['epbd_order_status'] ) ? sanitize_key( $_GET['epbd_order_status'] ) : '';
    ?>
    <label style="margin-right:4px;">From <input type="date" name="epbd_from" value="<?php echo esc_attr( $from ); ?>" /></label>
    <label style="margin-right:4px;">To <input type="date" name="epbd_to" value="<?php echo esc_attr( $to ); ?>" /></label>
    <select name="epbd_order_status" style="margin-right:4px;">
        <option value=""><?php esc_html_e( 'সব স্ট্যাটাস', 'prolex-child' ); ?></option>
        <?php foreach ( array( 'completed' => 'Completed', 'pending' => 'Pending', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled' ) as $k => $label ) : ?>
            <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $st, $k ); ?>><?php echo esc_html( $label ); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
} );

// Apply filters in admin query.
add_action( 'pre_get_posts', function ( $q ) {
    if ( ! is_admin() || ! $q->is_main_query() ) return;
    if ( $q->get( 'post_type' ) !== 'prolex_order' ) return;

    // Date range on post_date.
    $from = isset( $_GET['epbd_from'] ) ? sanitize_text_field( wp_unslash( $_GET['epbd_from'] ) ) : '';
    $to   = isset( $_GET['epbd_to'] ) ? sanitize_text_field( wp_unslash( $_GET['epbd_to'] ) ) : '';
    if ( $from || $to ) {
        $dq = array();
        if ( $from ) $dq['after']  = $from . ' 00:00:00';
        if ( $to )   $dq['before'] = $to   . ' 23:59:59';
        $dq['inclusive'] = true;
        $q->set( 'date_query', array( $dq ) );
    }

    // Custom meta status (refunded etc.).
    $st = isset( $_GET['epbd_order_status'] ) ? sanitize_key( $_GET['epbd_order_status'] ) : '';
    if ( $st ) {
        $existing = (array) $q->get( 'meta_query' );
        $existing[] = array(
            'relation' => 'OR',
            array( 'key' => '_order_status', 'value' => $st, 'compare' => '=' ),
            array( 'key' => '_epbd_status',  'value' => $st, 'compare' => '=' ),
            array( 'key' => 'order_status',  'value' => $st, 'compare' => '=' ),
        );
        $q->set( 'meta_query', $existing );
    }

    // Order-number search: numeric `s` → search by post ID OR meta order_no.
    $s = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
    if ( $s && preg_match( '/^[A-Z0-9\-]+$/i', $s ) ) {
        // If purely numeric → also try by ID.
        if ( ctype_digit( $s ) ) {
            $q->set( 'p', (int) $s );
        } else {
            $existing = (array) $q->get( 'meta_query' );
            $existing[] = array(
                'relation' => 'OR',
                array( 'key' => '_order_no',   'value' => $s, 'compare' => 'LIKE' ),
                array( 'key' => 'order_no',    'value' => $s, 'compare' => 'LIKE' ),
                array( 'key' => '_order_code', 'value' => $s, 'compare' => 'LIKE' ),
            );
            $q->set( 'meta_query', $existing );
            $q->set( 's', '' );
        }
    }
} );

/* -----------------------------------------------------------
 * v1.3.7 — Sortable columns + per-page control
 * --------------------------------------------------------- */

// Per-page default (Screen Options still overrides per user).
add_filter( 'edit_posts_per_page', function ( $per_page, $post_type ) {
    if ( 'prolex_order' === $post_type ) {
        $user = (int) get_user_option( 'edit_prolex_order_per_page' );
        if ( $user > 0 ) return $user;
        return 25;
    }
    return $per_page;
}, 10, 2 );

// Add Order # + Status + Amount columns (non-destructive: keep existing).
add_filter( 'manage_prolex_order_posts_columns', function ( $cols ) {
    $new = array();
    foreach ( $cols as $k => $v ) {
        $new[ $k ] = $v;
        if ( 'title' === $k ) {
            $new['epbd_order_no'] = __( 'Order #', 'prolex-child' );
            $new['epbd_status']   = __( 'Status', 'prolex-child' );
            $new['epbd_amount']   = __( 'Amount', 'prolex-child' );
            $new['epbd_delivery'] = __( 'Delivery', 'prolex-child' );
        }
    }
    return $new;
} );

add_action( 'manage_prolex_order_posts_custom_column', function ( $col, $post_id ) {
    if ( 'epbd_order_no' === $col ) {
        $no = get_post_meta( $post_id, '_order_no', true );
        if ( ! $no ) $no = get_post_meta( $post_id, 'order_no', true );
        echo esc_html( $no ? $no : '#' . $post_id );
    } elseif ( 'epbd_status' === $col ) {
        $s = get_post_meta( $post_id, '_order_status', true );
        if ( ! $s ) $s = get_post_meta( $post_id, 'order_status', true );
        if ( ! $s ) {
            $ps = get_post_status( $post_id );
            $s  = $ps === 'publish' ? 'completed' : $ps;
        }
        $color = array(
            'completed' => '#10b981', 'publish' => '#10b981',
            'pending'   => '#f59e0b', 'refunded' => '#ef4444',
            'cancelled' => '#6b7280', 'trash'    => '#6b7280',
        );
        $bg = isset( $color[ $s ] ) ? $color[ $s ] : '#3b82f6';
        printf(
            '<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;color:#fff;background:%s;text-transform:capitalize;">%s</span>',
            esc_attr( $bg ), esc_html( $s )
        );
    } elseif ( 'epbd_amount' === $col ) {
        $amt = get_post_meta( $post_id, '_order_total', true );
        if ( ! $amt ) $amt = get_post_meta( $post_id, 'order_total', true );
        if ( ! $amt ) $amt = get_post_meta( $post_id, '_total', true );
        echo $amt !== '' ? '৳' . esc_html( number_format_i18n( (float) $amt ) ) : '—';
    } elseif ( 'epbd_delivery' === $col ) {
        $fulfilled = get_post_meta( $post_id, '_fulfilled_at', true );
        $keys      = get_post_meta( $post_id, '_license_keys', true );
        $key_count = is_array( $keys ) ? count( $keys ) : 0;
        if ( $fulfilled ) {
            $ts    = is_numeric( $fulfilled ) ? (int) $fulfilled : strtotime( (string) $fulfilled );
            $now   = function_exists( 'current_datetime' ) ? current_datetime()->getTimestamp() : time();
            $when  = $ts ? human_time_diff( $ts, $now ) . ' ' . __( 'ago', 'prolex-child' ) : esc_html( (string) $fulfilled );
            $title = $ts ? date_i18n( 'Y-m-d H:i', $ts ) : (string) $fulfilled;
            printf(
                '<span title="%1$s" style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;color:#fff;background:#10b981;">✉️ %2$s</span><br><small style="color:#6b7280;">%3$s · %4$s</small>',
                esc_attr( $title ),
                esc_html__( 'Sent', 'prolex-child' ),
                esc_html( $when ),
                esc_html( sprintf( _n( '%d key', '%d keys', $key_count, 'prolex-child' ), $key_count ) )
            );
        } else {
            printf(
                '<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;color:#fff;background:#9ca3af;">⏳ %s</span>',
                esc_html__( 'Not sent', 'prolex-child' )
            );
        }
    }
}, 10, 2 );

// Make Date, Order #, Status, Amount sortable.
add_filter( 'manage_edit-prolex_order_sortable_columns', function ( $cols ) {
    $cols['date']          = 'date';
    $cols['title']         = 'title';
    $cols['epbd_order_no'] = 'epbd_order_no';
    $cols['epbd_status']   = 'epbd_status';
    $cols['epbd_amount']   = 'epbd_amount';
    $cols['epbd_delivery'] = 'epbd_delivery';
    return $cols;
} );

add_action( 'pre_get_posts', function ( $q ) {
    if ( ! is_admin() || ! $q->is_main_query() ) return;
    if ( $q->get( 'post_type' ) !== 'prolex_order' ) return;
    $orderby = $q->get( 'orderby' );
    if ( ! $orderby ) return;

    if ( 'epbd_order_no' === $orderby ) {
        $q->set( 'meta_key', '_order_no' );
        $q->set( 'orderby', 'meta_value' );
    } elseif ( 'epbd_status' === $orderby ) {
        $q->set( 'meta_key', '_order_status' );
        $q->set( 'orderby', 'meta_value' );
    } elseif ( 'epbd_amount' === $orderby ) {
        $q->set( 'meta_key', '_order_total' );
        $q->set( 'orderby', 'meta_value_num' );
    } elseif ( 'epbd_delivery' === $orderby ) {
        $q->set( 'meta_key', '_fulfilled_at' );
        $q->set( 'orderby', 'meta_value' );
    }
} );

/* -----------------------------------------------------------
 * v1.3.8 — Order details drawer (click a row → side panel)
 * --------------------------------------------------------- */

add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( 'edit.php' !== $hook ) return;
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'edit-prolex_order' ) return;

    wp_register_script( 'epbd-order-drawer', '', array( 'jquery' ), PROLEX_CHILD_VERSION, true );
    wp_enqueue_script( 'epbd-order-drawer' );
    wp_localize_script( 'epbd-order-drawer', 'EPBD_DRAWER', array(
        'ajax'  => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'epbd_order_drawer' ),
        'edit'  => admin_url( 'post.php?action=edit&post=' ),
    ) );

    $css = '
    #epbd-drawer-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:99998;display:none;}
    #epbd-drawer{position:fixed;top:0;right:0;height:100vh;width:min(560px,92vw);background:#fff;box-shadow:-4px 0 24px rgba(0,0,0,.18);z-index:99999;transform:translateX(100%);transition:transform .25s ease;overflow-y:auto;}
    #epbd-drawer.open{transform:translateX(0);}
    #epbd-drawer-backdrop.open{display:block;}
    #epbd-drawer .epd-h{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:2;}
    #epbd-drawer .epd-h h2{margin:0;font-size:16px;}
    #epbd-drawer .epd-close{background:none;border:0;font-size:22px;cursor:pointer;color:#6b7280;}
    #epbd-drawer .epd-body{padding:16px 18px;font-size:13px;line-height:1.55;}
    #epbd-drawer .epd-section{margin:0 0 18px;}
    #epbd-drawer .epd-section h3{margin:0 0 8px;font-size:13px;text-transform:uppercase;color:#6b7280;letter-spacing:.04em;}
    #epbd-drawer table.epd-kv{width:100%;border-collapse:collapse;}
    #epbd-drawer table.epd-kv td{padding:6px 8px;border-bottom:1px solid #f1f5f9;vertical-align:top;}
    #epbd-drawer table.epd-kv td:first-child{width:38%;color:#6b7280;font-weight:500;}
    #epbd-drawer table.epd-kv td:last-child{word-break:break-word;}
    #epbd-drawer .epd-badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;color:#fff;text-transform:capitalize;}
    #epbd-drawer .epd-foot{padding:12px 18px;border-top:1px solid #e5e7eb;display:flex;gap:8px;position:sticky;bottom:0;background:#fff;}
    .wp-list-table tr.type-prolex_order td.column-title a.row-title{cursor:pointer;}
    .wp-list-table tr.type-prolex_order{cursor:pointer;}
    ';
    wp_add_inline_style( 'common', $css );

    $js = <<<'JS'
(function($){
  $(function(){
    if (!$(".wp-list-table tr.type-prolex_order").length) return;
    $("body").append('<div id="epbd-drawer-backdrop"></div><aside id="epbd-drawer" role="dialog" aria-modal="true"><div class="epd-h"><h2>অর্ডার বিবরণ</h2><button type="button" class="epd-close" aria-label="Close">×</button></div><div class="epd-body"><p>লোড হচ্ছে…</p></div></aside>');

    function open(id){
      var $b=$("#epbd-drawer-backdrop"),$d=$("#epbd-drawer");
      $b.addClass("open");$d.addClass("open");
      $d.find(".epd-body").html("<p>লোড হচ্ছে…</p>");
      $.post(EPBD_DRAWER.ajax,{action:"epbd_order_details",nonce:EPBD_DRAWER.nonce,id:id})
        .done(function(r){$d.find(".epd-body").html(r&&r.success?r.data.html:"<p>লোড করা যায়নি।</p>");})
        .fail(function(){$d.find(".epd-body").html("<p>সার্ভার এরর।</p>");});
    }
    function close(){$("#epbd-drawer,#epbd-drawer-backdrop").removeClass("open");}

    $(document).on("click",".wp-list-table tr.type-prolex_order",function(e){
      if($(e.target).closest("a,button,input,label,.row-actions,.check-column").length) return;
      var id=parseInt(($(this).attr("id")||"").replace("post-",""),10);
      if(id>0) open(id);
    });
    $(document).on("click","#epbd-drawer-backdrop, .epd-close",close);
    $(document).on("keydown",function(e){if(e.key==="Escape") close();});
  });
})(jQuery);
JS;
    wp_add_inline_script( 'epbd-order-drawer', $js );
} );

// AJAX: return HTML for one order.
add_action( 'wp_ajax_epbd_order_details', function () {
    check_ajax_referer( 'epbd_order_drawer', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( array( 'msg' => 'forbidden' ), 403 );
    $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
    $p  = $id ? get_post( $id ) : null;
    if ( ! $p || $p->post_type !== 'prolex_order' ) wp_send_json_error( array( 'msg' => 'not found' ), 404 );

    $meta = get_post_meta( $id );
    $get  = function ( $keys ) use ( $meta ) {
        foreach ( (array) $keys as $k ) {
            if ( isset( $meta[ $k ][0] ) && '' !== $meta[ $k ][0] ) return $meta[ $k ][0];
        }
        return '';
    };

    $order_no = $get( array( '_order_no', 'order_no', '_order_code' ) );
    $status   = $get( array( '_order_status', 'order_status' ) );
    if ( ! $status ) $status = $p->post_status === 'publish' ? 'completed' : $p->post_status;
    $amount   = $get( array( '_order_total', 'order_total', '_total', 'amount' ) );

    $cust_name  = $get( array( '_customer_name', 'customer_name', '_name', 'name' ) );
    $cust_email = $get( array( '_customer_email', 'customer_email', '_email', 'email' ) );
    $cust_phone = $get( array( '_customer_phone', 'customer_phone', '_phone', 'phone' ) );

    $pay_method = $get( array( '_payment_method', 'payment_method' ) );
    $pay_txn    = $get( array( '_payment_txn', 'payment_txn', '_trx_id', 'trx_id', '_transaction_id' ) );
    $pay_sender = $get( array( '_payer_number', 'payer_number', '_sender_number', 'sender_number' ) );

    $items_raw  = $get( array( '_order_items', 'order_items', '_items' ) );
    $items      = $items_raw ? maybe_unserialize( $items_raw ) : null;
    if ( ! is_array( $items ) ) $items = json_decode( (string) $items_raw, true );

    $color = array(
        'completed' => '#10b981', 'publish' => '#10b981',
        'pending'   => '#f59e0b', 'refunded' => '#ef4444',
        'cancelled' => '#6b7280',
    );
    $bg = isset( $color[ $status ] ) ? $color[ $status ] : '#3b82f6';

    ob_start(); ?>
    <div class="epd-section">
      <h3>অর্ডার</h3>
      <table class="epd-kv">
        <tr><td>Order #</td><td><strong><?php echo esc_html( $order_no ? $order_no : '#' . $id ); ?></strong></td></tr>
        <tr><td>Status</td><td><span class="epd-badge" style="background:<?php echo esc_attr( $bg ); ?>"><?php echo esc_html( $status ); ?></span></td></tr>
        <tr><td>Date</td><td><?php echo esc_html( get_the_date( 'd M Y, h:i A', $p ) ); ?></td></tr>
        <tr><td>Amount</td><td><strong><?php echo $amount !== '' ? '৳' . esc_html( number_format_i18n( (float) $amount ) ) : '—'; ?></strong></td></tr>
        <?php if ( $p->post_title ) : ?><tr><td>Title</td><td><?php echo esc_html( $p->post_title ); ?></td></tr><?php endif; ?>
      </table>
    </div>

    <div class="epd-section">
      <h3>কাস্টমার</h3>
      <table class="epd-kv">
        <tr><td>Name</td><td><?php echo esc_html( $cust_name ?: '—' ); ?></td></tr>
        <tr><td>Email</td><td><?php echo $cust_email ? '<a href="mailto:' . esc_attr( $cust_email ) . '">' . esc_html( $cust_email ) . '</a>' : '—'; ?></td></tr>
        <tr><td>Phone</td><td><?php echo $cust_phone ? '<a href="tel:' . esc_attr( preg_replace( '/[^+\d]/', '', $cust_phone ) ) . '">' . esc_html( $cust_phone ) . '</a>' : '—'; ?></td></tr>
      </table>
    </div>

    <div class="epd-section">
      <h3>পেমেন্ট</h3>
      <table class="epd-kv">
        <tr><td>Method</td><td><?php echo esc_html( $pay_method ?: '—' ); ?></td></tr>
        <tr><td>Sender #</td><td><?php echo esc_html( $pay_sender ?: '—' ); ?></td></tr>
        <tr><td>Txn ID</td><td><?php echo esc_html( $pay_txn ?: '—' ); ?></td></tr>
      </table>
    </div>

    <?php if ( is_array( $items ) && $items ) : ?>
    <div class="epd-section">
      <h3>Items</h3>
      <table class="epd-kv">
        <?php foreach ( $items as $i => $it ) :
            if ( is_array( $it ) ) {
                $n = $it['name'] ?? $it['title'] ?? $it['product'] ?? '';
                $q = $it['qty']  ?? $it['quantity'] ?? '';
                $pr= $it['price']?? $it['amount']   ?? '';
                $line = trim( ( $n ? $n : '' ) . ( $q ? " × $q" : '' ) . ( $pr !== '' ? " — ৳" . number_format_i18n( (float) $pr ) : '' ) );
            } else {
                $line = (string) $it;
            }
        ?>
            <tr><td>#<?php echo (int) $i + 1; ?></td><td><?php echo esc_html( $line ); ?></td></tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>

    <?php if ( $p->post_content ) : ?>
    <div class="epd-section">
      <h3>নোট</h3>
      <div><?php echo wp_kses_post( wpautop( $p->post_content ) ); ?></div>
    </div>
    <?php endif; ?>

    <div class="epd-section">
      <h3>সব মেটা</h3>
      <table class="epd-kv">
        <?php foreach ( $meta as $k => $v ) :
            if ( '' === $k || $k[0] === '_' && in_array( $k, array( '_edit_lock', '_edit_last' ), true ) ) continue;
            $val = isset( $v[0] ) ? $v[0] : '';
            $disp = maybe_unserialize( $val );
            if ( is_array( $disp ) || is_object( $disp ) ) $val = wp_json_encode( $disp, JSON_UNESCAPED_UNICODE );
            if ( strlen( $val ) > 400 ) $val = substr( $val, 0, 400 ) . '…';
        ?>
            <tr><td><code><?php echo esc_html( $k ); ?></code></td><td><?php echo esc_html( $val ); ?></td></tr>
        <?php endforeach; ?>
      </table>
    </div>

    <?php echo apply_filters( 'epbd_drawer_extra_sections', '', $id ); ?>

    <div class="epd-foot">
      <a class="button button-primary" href="<?php echo esc_url( admin_url( 'post.php?action=edit&post=' . $id ) ); ?>">Edit</a>
      <a class="button" target="_blank" href="<?php echo esc_url( epbd_invoice_url( $id ) ); ?>">🧾 Invoice PDF</a>
      <?php
      $fulfilled = get_post_meta( $id, '_fulfilled_at', true );
      $f_url = wp_nonce_url( admin_url( 'admin-post.php?action=epbd_fulfill&id=' . $id ), 'epbd_fulfill_' . $id );
      $r_url = wp_nonce_url( admin_url( 'admin-post.php?action=epbd_fulfill&force=1&id=' . $id ), 'epbd_fulfill_' . $id );
      if ( $fulfilled ) : ?>
        <a class="button" href="<?php echo esc_url( $r_url ); ?>" title="<?php echo esc_attr( 'Sent at ' . $fulfilled ); ?>">✉️ Resend</a>
      <?php else : ?>
        <a class="button button-primary" style="background:#10b981;border-color:#10b981;" href="<?php echo esc_url( $f_url ); ?>">✉️ Send Delivery Email</a>
      <?php endif; ?>
      <a class="button" target="_blank" href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Open in new tab</a>
    </div>
    <?php
    wp_send_json_success( array( 'html' => ob_get_clean() ) );
} );

/* -----------------------------------------------------------
 * v1.3.9 — Invoice / Receipt (print-to-PDF)
 *
 * No external PDF lib required: render a clean print-optimized HTML page
 * with auto window.print() — the browser's native "Save as PDF" produces
 * a pixel-perfect, file-sized PDF identical across OSes.
 * Endpoint: /wp-admin/admin-post.php?action=epbd_invoice&id=<ID>&_wpnonce=...
 * --------------------------------------------------------- */

function epbd_invoice_url( $id ) {
    $url = admin_url( 'admin-post.php?action=epbd_invoice&id=' . (int) $id );
    return wp_nonce_url( $url, 'epbd_invoice_' . (int) $id );
}

add_action( 'admin_post_epbd_invoice', function () {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Forbidden', 403 );
    $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
    if ( ! $id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'epbd_invoice_' . $id ) ) wp_die( 'Bad request', 400 );
    $p = get_post( $id );
    if ( ! $p || $p->post_type !== 'prolex_order' ) wp_die( 'Not found', 404 );

    $meta = get_post_meta( $id );
    $g    = function ( $keys ) use ( $meta ) {
        foreach ( (array) $keys as $k ) {
            if ( isset( $meta[ $k ][0] ) && '' !== $meta[ $k ][0] ) return $meta[ $k ][0];
        }
        return '';
    };

    $order_no = $g( array( '_order_no', 'order_no', '_order_code' ) );
    if ( ! $order_no ) $order_no = 'EPBD-' . $id;
    $status   = $g( array( '_order_status', 'order_status' ) );
    if ( ! $status ) $status = $p->post_status === 'publish' ? 'completed' : $p->post_status;
    $amount   = $g( array( '_order_total', 'order_total', '_total', 'amount' ) );

    $cust_name  = $g( array( '_customer_name', 'customer_name', '_name', 'name' ) );
    $cust_email = $g( array( '_customer_email', 'customer_email', '_email', 'email' ) );
    $cust_phone = $g( array( '_customer_phone', 'customer_phone', '_phone', 'phone' ) );

    $pay_method = $g( array( '_payment_method', 'payment_method' ) );
    $pay_txn    = $g( array( '_payment_txn', 'payment_txn', '_trx_id', 'trx_id', '_transaction_id' ) );
    $pay_sender = $g( array( '_payer_number', 'payer_number', '_sender_number', 'sender_number' ) );

    $items_raw = $g( array( '_order_items', 'order_items', '_items' ) );
    $items     = $items_raw ? maybe_unserialize( $items_raw ) : null;
    if ( ! is_array( $items ) ) $items = json_decode( (string) $items_raw, true );

    // Brand from child theme settings (dynamic, no hardcoding).
    $brand_logo  = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'logo_url' ) : '';
    $brand_name  = get_bloginfo( 'name' );
    $brand_email = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'header_email', get_option( 'admin_email' ) ) : get_option( 'admin_email' );
    $brand_phone = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'header_phone', '' ) : '';
    $brand_wa    = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'header_whatsapp', '' ) : '';
    $primary     = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'color_primary', '#ff6a00' ) : '#ff6a00';

    $items_total = 0;
    $rows = '';
    if ( is_array( $items ) && $items ) {
        foreach ( $items as $it ) {
            if ( is_array( $it ) ) {
                $n  = $it['name']  ?? $it['title']    ?? $it['product'] ?? '';
                $q  = (float) ( $it['qty'] ?? $it['quantity'] ?? 1 );
                $pr = (float) ( $it['price'] ?? $it['amount'] ?? 0 );
            } else {
                $n = (string) $it; $q = 1; $pr = 0;
            }
            $line = $q * $pr;
            $items_total += $line;
            $rows .= '<tr><td>' . esc_html( $n ) . '</td><td class="num">' . esc_html( $q ) . '</td><td class="num">৳' . esc_html( number_format_i18n( $pr ) ) . '</td><td class="num">৳' . esc_html( number_format_i18n( $line ) ) . '</td></tr>';
        }
    } else {
        $rows = '<tr><td>' . esc_html( $p->post_title ?: 'Order #' . $id ) . '</td><td class="num">1</td><td class="num">৳' . esc_html( number_format_i18n( (float) $amount ) ) . '</td><td class="num">৳' . esc_html( number_format_i18n( (float) $amount ) ) . '</td></tr>';
        $items_total = (float) $amount;
    }
    $total = $amount !== '' ? (float) $amount : $items_total;

    $auto = isset( $_GET['print'] ) ? (int) $_GET['print'] : 1;

    nocache_headers();
    header( 'Content-Type: text/html; charset=utf-8' );
    ?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<title>Invoice <?php echo esc_html( $order_no ); ?> — <?php echo esc_html( $brand_name ); ?></title>
<meta name="robots" content="noindex,nofollow">
<style>
  *{box-sizing:border-box}
  body{font-family:-apple-system,'Segoe UI','SolaimanLipi','Noto Sans Bengali',Arial,sans-serif;color:#111;margin:0;padding:24px;background:#f3f4f6}
  .sheet{max-width:780px;margin:0 auto;background:#fff;padding:32px 36px;box-shadow:0 4px 24px rgba(0,0,0,.08);border-radius:8px}
  .head{display:flex;justify-content:space-between;align-items:flex-start;gap:24px;border-bottom:2px solid <?php echo esc_attr( $primary ); ?>;padding-bottom:18px;margin-bottom:24px}
  .brand h1{margin:0;font-size:22px}
  .brand p{margin:2px 0;font-size:12px;color:#555}
  .brand img{max-height:46px;margin-bottom:6px}
  .meta{text-align:right;font-size:12px;color:#444}
  .meta .no{font-size:20px;font-weight:700;color:<?php echo esc_attr( $primary ); ?>;letter-spacing:.5px}
  .meta .badge{display:inline-block;margin-top:4px;padding:2px 10px;border-radius:10px;background:<?php echo esc_attr( $primary ); ?>;color:#fff;font-size:11px;text-transform:capitalize}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin:0 0 22px}
  .grid h3{margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#6b7280}
  .grid p{margin:2px 0;font-size:13px}
  table.items{width:100%;border-collapse:collapse;font-size:13px;margin-top:6px}
  table.items th{background:#f3f4f6;text-align:left;padding:8px 10px;border-bottom:2px solid #e5e7eb;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#374151}
  table.items td{padding:10px;border-bottom:1px solid #f1f5f9}
  table.items td.num,table.items th.num{text-align:right;font-variant-numeric:tabular-nums}
  .totals{margin-top:14px;margin-left:auto;width:280px;font-size:13px}
  .totals .row{display:flex;justify-content:space-between;padding:6px 0}
  .totals .grand{border-top:2px solid #111;margin-top:6px;padding-top:10px;font-size:16px;font-weight:700;color:<?php echo esc_attr( $primary ); ?>}
  .pay{margin-top:22px;padding:14px 16px;background:#f9fafb;border-radius:6px;font-size:12px}
  .pay h3{margin:0 0 6px;font-size:11px;text-transform:uppercase;color:#6b7280}
  .foot{margin-top:28px;border-top:1px dashed #d1d5db;padding-top:14px;font-size:11px;color:#6b7280;text-align:center}
  .toolbar{max-width:780px;margin:0 auto 14px;display:flex;gap:8px;justify-content:flex-end}
  .toolbar button,.toolbar a{appearance:none;border:1px solid #d1d5db;background:#fff;color:#111;padding:8px 14px;border-radius:6px;font-size:13px;cursor:pointer;text-decoration:none}
  .toolbar .primary{background:<?php echo esc_attr( $primary ); ?>;border-color:<?php echo esc_attr( $primary ); ?>;color:#fff}
  @media print{
    body{background:#fff;padding:0}
    .sheet{box-shadow:none;border-radius:0;max-width:none;padding:18mm}
    .toolbar{display:none !important}
  }
</style>
</head>
<body>
<div class="toolbar">
  <button class="primary" onclick="window.print()">🖨️ Save as PDF</button>
  <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prolex_order' ) ); ?>">← Back</a>
</div>
<div class="sheet">
  <div class="head">
    <div class="brand">
      <?php if ( $brand_logo ) : ?><img src="<?php echo esc_url( $brand_logo ); ?>" alt=""><?php endif; ?>
      <h1><?php echo esc_html( $brand_name ); ?></h1>
      <?php if ( $brand_email ) : ?><p><?php echo esc_html( $brand_email ); ?></p><?php endif; ?>
      <?php if ( $brand_phone ) : ?><p><?php echo esc_html( $brand_phone ); ?></p><?php endif; ?>
      <?php if ( $brand_wa ) : ?><p>WhatsApp: <?php echo esc_html( $brand_wa ); ?></p><?php endif; ?>
    </div>
    <div class="meta">
      <div>INVOICE</div>
      <div class="no"><?php echo esc_html( $order_no ); ?></div>
      <div>তারিখ: <?php echo esc_html( get_the_date( 'd M Y', $p ) ); ?></div>
      <div class="badge"><?php echo esc_html( $status ); ?></div>
    </div>
  </div>

  <div class="grid">
    <div>
      <h3>Bill To</h3>
      <p><strong><?php echo esc_html( $cust_name ?: '—' ); ?></strong></p>
      <?php if ( $cust_email ) : ?><p><?php echo esc_html( $cust_email ); ?></p><?php endif; ?>
      <?php if ( $cust_phone ) : ?><p><?php echo esc_html( $cust_phone ); ?></p><?php endif; ?>
    </div>
    <div>
      <h3>Payment</h3>
      <p>Method: <strong><?php echo esc_html( $pay_method ?: '—' ); ?></strong></p>
      <?php if ( $pay_sender ) : ?><p>Sender #: <?php echo esc_html( $pay_sender ); ?></p><?php endif; ?>
      <?php if ( $pay_txn ) : ?><p>Txn ID: <code><?php echo esc_html( $pay_txn ); ?></code></p><?php endif; ?>
    </div>
  </div>

  <table class="items">
    <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
    <tbody><?php echo $rows; ?></tbody>
  </table>

  <div class="totals">
    <div class="row"><span>Subtotal</span><span>৳<?php echo esc_html( number_format_i18n( $items_total ) ); ?></span></div>
    <div class="row"><span>VAT / Tax</span><span>৳0</span></div>
    <div class="row grand"><span>Grand Total</span><span>৳<?php echo esc_html( number_format_i18n( $total ) ); ?></span></div>
  </div>

  <?php if ( $p->post_content ) : ?>
  <div class="pay"><h3>Note</h3><?php echo wp_kses_post( wpautop( $p->post_content ) ); ?></div>
  <?php endif; ?>

  <div class="foot">
    এটি একটি কম্পিউটার-জেনারেটেড ইনভয়েস — সাইন প্রয়োজন নেই। ধন্যবাদ আপনার অর্ডারের জন্য।<br>
    <?php echo esc_html( $brand_name ); ?> · <?php echo esc_html( home_url() ); ?>
  </div>
</div>
<?php if ( $auto ) : ?>
<script>window.addEventListener('load',function(){setTimeout(function(){window.print();},350);});</script>
<?php endif; ?>
</body>
</html>
    <?php
    exit;
} );

// Inject "Invoice PDF" button into the drawer footer (replaces the foot block).
add_filter( 'epbd_drawer_invoice_url', 'epbd_invoice_url', 10, 1 );

/* -----------------------------------------------------------
 * v1.4.2 — Delivery filters + CSV/PDF report + history drawer
 * --------------------------------------------------------- */

// (1) Filter dropdown on Themes Plugin Orders list: Sent / Not sent / Failed.
add_action( 'restrict_manage_posts', function ( $post_type ) {
    if ( 'prolex_order' !== $post_type ) return;
    $cur = isset( $_GET['epbd_delivery'] ) ? sanitize_key( $_GET['epbd_delivery'] ) : '';
    $opts = array(
        ''         => __( 'All delivery statuses', 'prolex-child' ),
        'sent'     => __( '✉️ Sent', 'prolex-child' ),
        'not_sent' => __( '⏳ Not sent', 'prolex-child' ),
        'failed'   => __( '⚠️ Failed', 'prolex-child' ),
    );
    echo '<select name="epbd_delivery">';
    foreach ( $opts as $v => $l ) {
        printf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( $cur, $v, false ), esc_html( $l ) );
    }
    echo '</select>';
} );

add_action( 'pre_get_posts', function ( $q ) {
    if ( ! is_admin() || ! $q->is_main_query() ) return;
    if ( $q->get( 'post_type' ) !== 'prolex_order' ) return;
    $f = isset( $_GET['epbd_delivery'] ) ? sanitize_key( $_GET['epbd_delivery'] ) : '';
    if ( ! $f ) return;
    $mq = (array) $q->get( 'meta_query' );
    if ( 'sent' === $f ) {
        $mq[] = array( 'key' => '_fulfilled_at', 'compare' => 'EXISTS' );
    } elseif ( 'not_sent' === $f ) {
        $mq[] = array( 'key' => '_fulfilled_at', 'compare' => 'NOT EXISTS' );
        $mq[] = array( 'key' => '_delivery_last_error', 'compare' => 'NOT EXISTS' );
    } elseif ( 'failed' === $f ) {
        $mq[] = array( 'key' => '_delivery_last_error', 'compare' => 'EXISTS' );
        $mq[] = array( 'key' => '_fulfilled_at', 'compare' => 'NOT EXISTS' );
    }
    if ( count( $mq ) > 1 ) $mq['relation'] = 'AND';
    $q->set( 'meta_query', $mq );
} );

// (2) Export buttons (CSV + PDF) above the orders table.
add_action( 'manage_posts_extra_tablenav', function ( $which ) {
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'edit-prolex_order' || 'top' !== $which ) return;
    $qs = $_GET;
    unset( $qs['_wpnonce'], $qs['action'] );
    $base = add_query_arg( $qs, admin_url( 'admin-post.php' ) );
    $csv  = wp_nonce_url( add_query_arg( array( 'action' => 'epbd_delivery_report', 'format' => 'csv' ), $base ), 'epbd_delivery_report' );
    $pdf  = wp_nonce_url( add_query_arg( array( 'action' => 'epbd_delivery_report', 'format' => 'pdf' ), $base ), 'epbd_delivery_report' );
    echo '<div class="alignleft actions" style="margin-left:6px;">';
    printf( '<a class="button" href="%s">📄 CSV Report</a> ', esc_url( $csv ) );
    printf( '<a class="button" target="_blank" href="%s">🧾 PDF Report</a>', esc_url( $pdf ) );
    echo '</div>';
}, 20, 1 );

// (3) Build a unified report row set respecting current admin filters.
function epbd_delivery_report_rows() {
    $args = array(
        'post_type'      => 'prolex_order',
        'post_status'    => 'any',
        'posts_per_page' => 1000,
        'orderby'        => 'date',
        'order'          => 'DESC',
    );
    // Carry over filters from current admin list (post_status, m, s, epbd_delivery, date range).
    if ( ! empty( $_GET['post_status'] ) && 'all' !== $_GET['post_status'] ) {
        $args['post_status'] = sanitize_key( $_GET['post_status'] );
    }
    if ( ! empty( $_GET['s'] ) ) $args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
    if ( ! empty( $_GET['m'] ) ) {
        $m = (int) $_GET['m'];
        if ( $m >= 100000 ) {
            $args['date_query'] = array( array( 'year' => (int) substr( $m, 0, 4 ), 'month' => (int) substr( $m, 4, 2 ) ) );
        }
    }
    if ( ! empty( $_GET['epbd_delivery'] ) ) {
        $f  = sanitize_key( $_GET['epbd_delivery'] );
        $mq = array();
        if ( 'sent' === $f )     $mq[] = array( 'key' => '_fulfilled_at', 'compare' => 'EXISTS' );
        if ( 'not_sent' === $f ) { $mq[] = array( 'key' => '_fulfilled_at', 'compare' => 'NOT EXISTS' ); $mq[] = array( 'key' => '_delivery_last_error', 'compare' => 'NOT EXISTS' ); }
        if ( 'failed' === $f )   { $mq[] = array( 'key' => '_delivery_last_error', 'compare' => 'EXISTS' ); $mq[] = array( 'key' => '_fulfilled_at', 'compare' => 'NOT EXISTS' ); }
        if ( $mq ) { if ( count( $mq ) > 1 ) $mq['relation'] = 'AND'; $args['meta_query'] = $mq; }
    }
    $rows = array();
    foreach ( get_posts( $args ) as $p ) {
        $id   = $p->ID;
        $no   = get_post_meta( $id, '_order_no', true ) ?: ( '#' . $id );
        $st   = get_post_meta( $id, '_order_status', true ) ?: ( $p->post_status === 'publish' ? 'completed' : $p->post_status );
        $amt  = (float) get_post_meta( $id, '_order_total', true );
        $em   = get_post_meta( $id, '_customer_email', true );
        $nm   = get_post_meta( $id, '_customer_name', true );
        $sent = get_post_meta( $id, '_fulfilled_at', true );
        $err  = get_post_meta( $id, '_delivery_last_error', true );
        $keys = get_post_meta( $id, '_license_keys', true );
        $log  = get_post_meta( $id, '_delivery_log', true );
        $delivery = $sent ? 'sent' : ( $err ? 'failed' : 'not_sent' );
        $rows[] = array(
            'id'          => $id,
            'order_no'    => $no,
            'date'        => get_the_date( 'Y-m-d H:i', $p ),
            'status'      => $st,
            'amount'      => $amt,
            'customer'    => $nm,
            'email'       => $em,
            'delivery'    => $delivery,
            'sent_at'     => $sent,
            'key_count'   => is_array( $keys ) ? count( $keys ) : 0,
            'attempts'    => is_array( $log ) ? count( $log ) : 0,
            'last_error'  => $err,
        );
    }
    return $rows;
}

add_action( 'admin_post_epbd_delivery_report', function () {
    if ( ! current_user_can( 'edit_posts' ) ) wp_die( 'Forbidden', 403 );
    check_admin_referer( 'epbd_delivery_report' );
    $format = isset( $_GET['format'] ) ? sanitize_key( $_GET['format'] ) : 'csv';
    $rows   = epbd_delivery_report_rows();
    $stamp  = date_i18n( 'Ymd-His' );

    if ( 'pdf' === $format ) {
        // Print-optimized HTML — user uses browser "Save as PDF".
        nocache_headers();
        header( 'Content-Type: text/html; charset=UTF-8' );
        $brand = function_exists( 'prolex_child_get' ) ? prolex_child_get( 'brand_name', get_bloginfo( 'name' ) ) : get_bloginfo( 'name' );
        ?><!doctype html><html><head><meta charset="utf-8"><title>Themes Plugin Delivery Report <?php echo esc_html( $stamp ); ?></title>
        <style>
          @page{size:A4 landscape;margin:14mm}
          body{font:12px/1.4 -apple-system,'Segoe UI','Noto Sans Bengali',Arial,sans-serif;color:#111}
          h1{margin:0 0 4px;font-size:18px;color:#ff6a00}
          .meta{color:#6b7280;margin:0 0 14px;font-size:11px}
          table{width:100%;border-collapse:collapse}
          th,td{padding:6px 8px;border-bottom:1px solid #e5e7eb;text-align:left;vertical-align:top}
          th{background:#f9fafb;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#374151}
          .b-sent{color:#fff;background:#10b981;padding:2px 6px;border-radius:8px;font-size:10px}
          .b-failed{color:#fff;background:#ef4444;padding:2px 6px;border-radius:8px;font-size:10px}
          .b-not{color:#fff;background:#9ca3af;padding:2px 6px;border-radius:8px;font-size:10px}
          .foot{margin-top:14px;color:#6b7280;font-size:10px}
          @media print{.noprint{display:none}}
        </style></head><body>
          <h1><?php echo esc_html( $brand ); ?> — Delivery Report</h1>
          <p class="meta">Generated: <?php echo esc_html( date_i18n( 'd M Y, h:i A' ) ); ?> · Total orders: <?php echo (int) count( $rows ); ?></p>
          <p class="noprint"><button onclick="window.print()">🖨️ Print / Save as PDF</button></p>
          <table>
            <thead><tr>
              <th>Order #</th><th>Date</th><th>Status</th><th>Amount</th>
              <th>Customer</th><th>Email</th>
              <th>Delivery</th><th>Sent at</th><th>Keys</th><th>Attempts</th><th>Last error</th>
            </tr></thead><tbody>
            <?php foreach ( $rows as $r ) :
              $cls = $r['delivery'] === 'sent' ? 'b-sent' : ( $r['delivery'] === 'failed' ? 'b-failed' : 'b-not' );
              $lbl = $r['delivery'] === 'sent' ? 'Sent' : ( $r['delivery'] === 'failed' ? 'Failed' : 'Not sent' ); ?>
              <tr>
                <td><?php echo esc_html( $r['order_no'] ); ?></td>
                <td><?php echo esc_html( $r['date'] ); ?></td>
                <td><?php echo esc_html( $r['status'] ); ?></td>
                <td>৳<?php echo esc_html( number_format_i18n( $r['amount'] ) ); ?></td>
                <td><?php echo esc_html( $r['customer'] ); ?></td>
                <td><?php echo esc_html( $r['email'] ); ?></td>
                <td><span class="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $lbl ); ?></span></td>
                <td><?php echo esc_html( $r['sent_at'] ?: '—' ); ?></td>
                <td><?php echo (int) $r['key_count']; ?></td>
                <td><?php echo (int) $r['attempts']; ?></td>
                <td><?php echo esc_html( $r['last_error'] ?: '—' ); ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <p class="foot">Themes Plugin Orders Delivery Report · <?php echo esc_html( home_url() ); ?></p>
          <script>setTimeout(function(){window.print();},400);</script>
        </body></html><?php
        exit;
    }

    // CSV.
    nocache_headers();
    header( 'Content-Type: text/csv; charset=UTF-8' );
    header( 'Content-Disposition: attachment; filename="epbd-delivery-' . $stamp . '.csv"' );
    $out = fopen( 'php://output', 'w' );
    fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
    fputcsv( $out, array( 'Order #', 'Date', 'Status', 'Amount', 'Customer', 'Email', 'Delivery', 'Sent at', 'Key count', 'Attempts', 'Last error' ) );
    foreach ( $rows as $r ) {
        fputcsv( $out, array(
            $r['order_no'], $r['date'], $r['status'], $r['amount'],
            $r['customer'], $r['email'],
            $r['delivery'], $r['sent_at'], $r['key_count'], $r['attempts'], $r['last_error'],
        ) );
    }
    fclose( $out );
    exit;
} );

// (4) Delivery history HTML — injected into the existing details drawer.
function epbd_render_delivery_history( $order_id ) {
    $log  = get_post_meta( $order_id, '_delivery_log', true );
    $sent = get_post_meta( $order_id, '_fulfilled_at', true );
    $err  = get_post_meta( $order_id, '_delivery_last_error', true );
    ob_start(); ?>
    <div class="epd-section">
      <h3>Delivery History</h3>
      <?php if ( ! is_array( $log ) || ! $log ) : ?>
        <p style="color:#6b7280;margin:0;">
          <?php echo $sent ? esc_html__( 'Marked as sent (no per-attempt log).', 'prolex-child' ) : esc_html__( 'No delivery attempts yet.', 'prolex-child' ); ?>
        </p>
      <?php else : ?>
        <table class="epd-kv" style="width:100%;">
          <thead><tr style="background:#f9fafb;">
            <th style="text-align:left;padding:6px 8px;font-size:11px;color:#374151;">#</th>
            <th style="text-align:left;padding:6px 8px;font-size:11px;color:#374151;">Time</th>
            <th style="text-align:left;padding:6px 8px;font-size:11px;color:#374151;">To</th>
            <th style="text-align:left;padding:6px 8px;font-size:11px;color:#374151;">Status</th>
            <th style="text-align:left;padding:6px 8px;font-size:11px;color:#374151;">Keys</th>
            <th style="text-align:left;padding:6px 8px;font-size:11px;color:#374151;">Note</th>
          </tr></thead>
          <tbody>
          <?php foreach ( array_reverse( $log ) as $idx => $row ) :
              $i      = count( $log ) - $idx;
              $s      = $row['status'] ?? '';
              $bg     = $s === 'sent' ? '#10b981' : '#ef4444';
              $forced = ! empty( $row['forced'] ) ? ' (Resend)' : '';
              $note   = ( $row['error'] ?? '' ) ? $row['error'] : ( ! empty( $row['forced'] ) ? 'Manual resend' : 'Auto' );
          ?>
            <tr>
              <td style="padding:6px 8px;">#<?php echo (int) $i; ?></td>
              <td style="padding:6px 8px;"><?php echo esc_html( $row['ts'] ?? '—' ); ?></td>
              <td style="padding:6px 8px;"><?php echo esc_html( $row['to'] ?? '—' ); ?></td>
              <td style="padding:6px 8px;">
                <span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;color:#fff;background:<?php echo esc_attr( $bg ); ?>;text-transform:capitalize;">
                  <?php echo esc_html( $s ); ?><?php echo esc_html( $forced ); ?>
                </span>
              </td>
              <td style="padding:6px 8px;"><?php echo (int) ( $row['key_count'] ?? 0 ); ?></td>
              <td style="padding:6px 8px;color:#6b7280;font-size:12px;"><?php echo esc_html( $note ); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
      <?php if ( $err ) : ?>
        <p style="margin:10px 0 0;padding:8px 10px;background:#fef2f2;border-left:3px solid #ef4444;color:#991b1b;font-size:12px;">
          <strong>Last error:</strong> <?php echo esc_html( $err ); ?>
        </p>
      <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// Inject delivery-history section right before the drawer footer.
add_filter( 'epbd_drawer_extra_sections', function ( $extra, $order_id ) {
    return $extra . epbd_render_delivery_history( $order_id );
}, 10, 2 );

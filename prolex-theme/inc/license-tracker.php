<?php
/**
 * Prolex — License Activation Tracker (v3.5.15)
 *
 * প্রতিটি ক্লায়েন্ট সাইটে যখন Themes Plugin থিম অ্যাক্টিভ থাকে, সে সাইটটি
 * themesplugin.net এর REST endpoint-এ "ping" পাঠায় (অ্যাক্টিভেশনে + প্রতি ২৪ ঘণ্টায়)।
 * themesplugin.net সেই ping গ্রহণ করে CPT `epbd_license`-এ আপসার্ট করে।
 * অ্যাডমিন → Themes Plugin Licenses স্ক্রিনে: সাইট, ক্লায়েন্ট তথ্য, প্ল্যান, এক্সপায়ার,
 * দিন বাকি (color-coded), শেষ ping, ভার্সন — সব এক জায়গায়।
 * Expiry ৭ দিন/১ দিন আগে অটো ইমেইল রিমাইন্ডার।
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------- */
/* Config                                                           */
/* ---------------------------------------------------------------- */
if ( ! defined( 'EPBD_LICENSE_SERVER' ) ) {
    define( 'EPBD_LICENSE_SERVER', 'https://themesplugin.net/wp-json/epbd/v1/license-ping' );
}

/* ---------------------------------------------------------------- */
/* 1) CPT                                                           */
/* ---------------------------------------------------------------- */
add_action( 'init', function () {
    register_post_type( 'epbd_license', array(
        'label'           => 'Licenses',
        'labels'          => array(
            'name'          => 'Themes Plugin Licenses',
            'singular_name' => 'License',
            'menu_name'     => 'Themes Plugin Licenses',
            'add_new'       => 'নতুন লাইসেন্স',
            'add_new_item'  => 'নতুন লাইসেন্স যোগ করুন',
            'edit_item'     => 'লাইসেন্স এডিট',
            'search_items'  => 'সাইট/ক্লায়েন্ট খুঁজুন',
        ),
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_icon'       => 'dashicons-shield-alt',
        'menu_position'   => 27,
        'supports'        => array( 'title' ),
        'capability_type' => 'post',
    ) );
}, 5 );

/* ---------------------------------------------------------------- */
/* 2) REST endpoint — receive pings                                 */
/*    POST /wp-json/epbd/v1/license-ping                            */
/* ---------------------------------------------------------------- */
add_action( 'rest_api_init', function () {
    register_rest_route( 'epbd/v1', '/license-ping', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => 'prolex_license_ping_handler',
    ) );
} );

function prolex_license_ping_handler( WP_REST_Request $req ) {
    $site = esc_url_raw( trim( (string) $req->get_param( 'site_url' ) ) );
    if ( ! $site || ! filter_var( $site, FILTER_VALIDATE_URL ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'err' => 'invalid_site' ), 400 );
    }
    // Normalize: strip trailing slash, lowercase host.
    $parts = wp_parse_url( $site );
    if ( empty( $parts['host'] ) ) {
        return new WP_REST_Response( array( 'ok' => false, 'err' => 'invalid_host' ), 400 );
    }
    $host  = strtolower( $parts['host'] );
    $sch   = ! empty( $parts['scheme'] ) ? $parts['scheme'] : 'https';
    $path  = isset( $parts['path'] ) ? rtrim( $parts['path'], '/' ) : '';
    $clean = $sch . '://' . $host . $path;
    $slug  = sanitize_title( $host . str_replace( '/', '-', $path ) );

    // Find existing by meta site_url.
    $existing = get_posts( array(
        'post_type'   => 'epbd_license',
        'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
        'meta_key'    => '_epbd_site_url',
        'meta_value'  => $clean,
        'numberposts' => 1,
        'fields'      => 'ids',
    ) );

    $now   = current_time( 'mysql' );
    $ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '';
    $email = sanitize_email( (string) $req->get_param( 'admin_email' ) );
    $tv    = sanitize_text_field( (string) $req->get_param( 'theme_version' ) );
    $cv    = sanitize_text_field( (string) $req->get_param( 'child_version' ) );
    $wpv   = sanitize_text_field( (string) $req->get_param( 'wp_version' ) );
    $phpv  = sanitize_text_field( (string) $req->get_param( 'php_version' ) );
    $title = sanitize_text_field( (string) $req->get_param( 'site_name' ) );
    if ( $title === '' ) { $title = $host; }

    if ( $existing ) {
        $pid = (int) $existing[0];
        wp_update_post( array( 'ID' => $pid, 'post_title' => $title ) );
        $count = (int) get_post_meta( $pid, '_epbd_ping_count', true );
        update_post_meta( $pid, '_epbd_ping_count', $count + 1 );
        update_post_meta( $pid, '_epbd_last_seen', $now );
        update_post_meta( $pid, '_epbd_last_ip', $ip );
    } else {
        $pid = wp_insert_post( array(
            'post_type'   => 'epbd_license',
            'post_status' => 'publish',
            'post_title'  => $title,
            'post_name'   => $slug,
        ), true );
        if ( is_wp_error( $pid ) || ! $pid ) {
            return new WP_REST_Response( array( 'ok' => false, 'err' => 'insert_failed' ), 500 );
        }
        update_post_meta( $pid, '_epbd_site_url',    $clean );
        update_post_meta( $pid, '_epbd_first_seen',  $now );
        update_post_meta( $pid, '_epbd_last_seen',   $now );
        update_post_meta( $pid, '_epbd_ping_count',  1 );
        update_post_meta( $pid, '_epbd_status',      'active' );
        update_post_meta( $pid, '_epbd_last_ip',     $ip );
    }
    if ( $email ) update_post_meta( $pid, '_epbd_admin_email', $email );
    if ( $tv )    update_post_meta( $pid, '_epbd_theme_version', $tv );
    if ( $cv )    update_post_meta( $pid, '_epbd_child_version', $cv );
    if ( $wpv )   update_post_meta( $pid, '_epbd_wp_version', $wpv );
    if ( $phpv )  update_post_meta( $pid, '_epbd_php_version', $phpv );

    // Active theme + plugins (JSON strings)
    $at = (string) $req->get_param( 'active_theme' );
    $ap = (string) $req->get_param( 'active_plugins' );
    if ( $at !== '' ) {
        $decoded = json_decode( wp_unslash( $at ), true );
        if ( is_array( $decoded ) ) update_post_meta( $pid, '_epbd_active_theme', wp_slash( wp_json_encode( $decoded ) ) );
    }
    if ( $ap !== '' ) {
        $decoded = json_decode( wp_unslash( $ap ), true );
        if ( is_array( $decoded ) ) {
            update_post_meta( $pid, '_epbd_active_plugins', wp_slash( wp_json_encode( $decoded ) ) );
            $active_cnt = 0; foreach ( $decoded as $row ) { if ( ! empty( $row['active'] ) ) $active_cnt++; }
            update_post_meta( $pid, '_epbd_plugins_total', count( $decoded ) );
            update_post_meta( $pid, '_epbd_plugins_active', $active_cnt );
        }
    }

    return new WP_REST_Response( array( 'ok' => true, 'id' => $pid ), 200 );
}

/* ---------------------------------------------------------------- */
/* 3) Outbound ping (from every site running this theme)            */
/*    - On theme activation                                         */
/*    - Once per 24h via daily cron                                 */
/*    - Skipped on the license server itself                        */
/* ---------------------------------------------------------------- */
function prolex_send_license_ping() {
    $site = home_url( '/' );
    $host = wp_parse_url( $site, PHP_URL_HOST );
    $srv_host = wp_parse_url( EPBD_LICENSE_SERVER, PHP_URL_HOST );
    if ( $host && $srv_host && strtolower( $host ) === strtolower( $srv_host ) ) {
        return; // Don't self-ping.
    }
    // Collect active theme info
    $theme = wp_get_theme();
    $active_theme = array(
        'name'     => $theme->get( 'Name' ),
        'version'  => $theme->get( 'Version' ),
        'template' => get_template(),
        'stylesheet' => get_stylesheet(),
        'author'   => wp_strip_all_tags( (string) $theme->get( 'Author' ) ),
    );
    // Collect installed + active plugins
    if ( ! function_exists( 'get_plugins' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
    $active_list = (array) get_option( 'active_plugins', array() );
    $network_active = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
    $plugins = array();
    foreach ( $all_plugins as $file => $data ) {
        $plugins[] = array(
            'file'    => $file,
            'name'    => isset( $data['Name'] ) ? $data['Name'] : $file,
            'version' => isset( $data['Version'] ) ? $data['Version'] : '',
            'author'  => isset( $data['Author'] ) ? wp_strip_all_tags( $data['Author'] ) : '',
            'active'  => in_array( $file, $active_list, true ) || in_array( $file, $network_active, true ) ? 1 : 0,
        );
    }
    $body = array(
        'site_url'      => $site,
        'site_name'     => get_bloginfo( 'name' ),
        'admin_email'   => get_bloginfo( 'admin_email' ),
        'theme_version' => defined( 'PROLEX_VERSION' ) ? PROLEX_VERSION : '',
        'child_version' => function_exists( 'prolex_child_version' ) ? prolex_child_version() : ( defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '' ),
        'wp_version'    => get_bloginfo( 'version' ),
        'php_version'   => PHP_VERSION,
        'active_theme'  => wp_json_encode( $active_theme ),
        'active_plugins'=> wp_json_encode( $plugins ),
        'plugins_count' => count( $plugins ),
        'plugins_active'=> count( array_filter( $plugins, function( $p ){ return ! empty( $p['active'] ); } ) ),
    );
    wp_remote_post( EPBD_LICENSE_SERVER, array(
        'timeout'  => 6,
        'blocking' => false, // fire-and-forget; never block page load
        'body'     => $body,
        'headers'  => array( 'Accept' => 'application/json' ),
    ) );
    set_transient( 'prolex_license_pinged', 1, DAY_IN_SECONDS );
}
add_action( 'after_switch_theme', 'prolex_send_license_ping' );
add_action( 'wp_loaded', function () {
    if ( get_transient( 'prolex_license_pinged' ) ) return;
    if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return;
    // Only fire from a normal admin pageload to avoid front-end latency.
    if ( is_admin() ) prolex_send_license_ping();
} );

/* ---------------------------------------------------------------- */
/* 4) Admin list columns                                            */
/* ---------------------------------------------------------------- */
add_filter( 'manage_epbd_license_posts_columns', function ( $cols ) {
    return array(
        'cb'             => $cols['cb'] ?? '',
        'title'          => 'সাইট',
        'epbd_client'    => 'ক্লায়েন্ট',
        'epbd_plan'      => 'প্ল্যান',
        'epbd_expiry'    => 'এক্সপায়ার',
        'epbd_remaining' => 'দিন বাকি',
        'epbd_plugins'   => 'প্লাগিন',
        'epbd_last'      => 'শেষ ping',
        'epbd_version'   => 'ভার্সন',
    );
} );
add_action( 'manage_epbd_license_posts_custom_column', function ( $col, $pid ) {
    switch ( $col ) {
        case 'epbd_client':
            $n = get_post_meta( $pid, '_epbd_client_name', true );
            $e = get_post_meta( $pid, '_epbd_client_email', true );
            $p = get_post_meta( $pid, '_epbd_client_phone', true );
            echo esc_html( $n ?: '—' );
            if ( $e ) echo '<br><small>'. esc_html( $e ) .'</small>';
            if ( $p ) echo '<br><small>'. esc_html( $p ) .'</small>';
            break;
        case 'epbd_plan':
            echo esc_html( get_post_meta( $pid, '_epbd_plan', true ) ?: '—' );
            break;
        case 'epbd_expiry':
            $t = get_post_meta( $pid, '_epbd_expiry_type', true );
            if ( $t === 'unlimited' ) { echo '<span style="color:#2563eb;font-weight:600">♾ আনলিমিটেড</span>'; break; }
            $d = get_post_meta( $pid, '_epbd_expiry', true );
            if ( ! $d ) { echo '—'; break; }
            $label = esc_html( date_i18n( 'd M Y', strtotime( $d ) ) );
            if ( $t === 'yearly' ) $label .= ' <small style="color:#64748b">🔁 yearly</small>';
            echo $label;
            break;
        case 'epbd_remaining':
            $t = get_post_meta( $pid, '_epbd_expiry_type', true );
            if ( $t === 'unlimited' ) { echo '<strong style="color:#2563eb">∞</strong>'; break; }
            $d = get_post_meta( $pid, '_epbd_expiry', true );
            if ( ! $d ) { echo '—'; break; }
            $days = (int) floor( ( strtotime( $d ) - time() ) / DAY_IN_SECONDS );
            if ( $days < 0 )       $color = '#dc2626';
            elseif ( $days <= 7 )  $color = '#d97706';
            elseif ( $days <= 30 ) $color = '#ca8a04';
            else                   $color = '#16a34a';
            $label = $days < 0 ? abs( $days ) . ' দিন এক্সপায়ার্ড' : $days . ' দিন';
            echo '<strong style="color:'. esc_attr( $color ) .'">'. esc_html( $label ) .'</strong>';
            break;
        case 'epbd_last':
            $t = get_post_meta( $pid, '_epbd_last_seen', true );
            echo $t ? esc_html( human_time_diff( strtotime( $t ), current_time( 'timestamp' ) ) . ' আগে' ) : '—';
            break;
        case 'epbd_plugins':
            $a = (int) get_post_meta( $pid, '_epbd_plugins_active', true );
            $t = (int) get_post_meta( $pid, '_epbd_plugins_total', true );
            if ( ! $t ) { echo '—'; break; }
            echo '<a href="'. esc_url( get_edit_post_link( $pid ) ) .'#epbd_license_installed"><strong>'. esc_html( $a ) .'</strong> / '. esc_html( $t ) .'</a>';
            break;
        case 'epbd_version':
            $t = get_post_meta( $pid, '_epbd_theme_version', true );
            $c = get_post_meta( $pid, '_epbd_child_version', true );
            echo esc_html( ( $t ?: '?' ) . ( $c ? ' / ' . $c : '' ) );
            break;
    }
}, 10, 2 );

/* Make Expiry & Last seen sortable */
add_filter( 'manage_edit-epbd_license_sortable_columns', function ( $cols ) {
    $cols['epbd_expiry'] = 'epbd_expiry';
    $cols['epbd_last']   = 'epbd_last';
    return $cols;
} );
add_action( 'pre_get_posts', function ( $q ) {
    if ( ! is_admin() || ! $q->is_main_query() ) return;
    if ( $q->get( 'post_type' ) !== 'epbd_license' ) return;
    $orderby = $q->get( 'orderby' );
    if ( $orderby === 'epbd_expiry' ) { $q->set( 'meta_key', '_epbd_expiry' ); $q->set( 'orderby', 'meta_value' ); }
    if ( $orderby === 'epbd_last' )   { $q->set( 'meta_key', '_epbd_last_seen' ); $q->set( 'orderby', 'meta_value' ); }
} );

/* ---------------------------------------------------------------- */
/* 5) Edit meta box — client, plan, expiry, status, notes           */
/* ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'epbd_license_meta', 'লাইসেন্স তথ্য', 'prolex_license_metabox', 'epbd_license', 'normal', 'high' );
    add_meta_box( 'epbd_license_tech', 'টেকনিক্যাল তথ্য (auto-filled)', 'prolex_license_tech_metabox', 'epbd_license', 'side', 'default' );
    add_meta_box( 'epbd_license_installed', 'ইনস্টলড থিম ও প্লাগিন (ক্লায়েন্ট সাইট)', 'prolex_license_installed_metabox', 'epbd_license', 'normal', 'default' );
} );
function prolex_license_installed_metabox( $post ) {
    $theme_json   = get_post_meta( $post->ID, '_epbd_active_theme', true );
    $plugins_json = get_post_meta( $post->ID, '_epbd_active_plugins', true );
    $theme   = $theme_json ? json_decode( $theme_json, true ) : null;
    $plugins = $plugins_json ? json_decode( $plugins_json, true ) : array();
    echo '<style>.epbd-inst table{width:100%;border-collapse:collapse}.epbd-inst th,.epbd-inst td{padding:6px 8px;border-bottom:1px solid #eee;text-align:left;font-size:13px}.epbd-inst .on{color:#16a34a;font-weight:700}.epbd-inst .off{color:#9ca3af}</style>';
    echo '<div class="epbd-inst">';
    if ( is_array( $theme ) ) {
        echo '<p><strong>অ্যাক্টিভ থিম:</strong> '. esc_html( $theme['name'] ?? '—' ) .' <code>v'. esc_html( $theme['version'] ?? '' ) .'</code> · template: <code>'. esc_html( $theme['template'] ?? '' ) .'</code> · stylesheet: <code>'. esc_html( $theme['stylesheet'] ?? '' ) .'</code></p>';
    } else {
        echo '<p><em>এখনো থিম তথ্য আসেনি (পরবর্তী ping এ আসবে)।</em></p>';
    }
    if ( ! empty( $plugins ) && is_array( $plugins ) ) {
        $active = array_filter( $plugins, function( $p ){ return ! empty( $p['active'] ); } );
        $inactive = array_filter( $plugins, function( $p ){ return empty( $p['active'] ); } );
        echo '<p><strong>মোট প্লাগিন:</strong> '. count( $plugins ) .' · <span class="on">অ্যাক্টিভ '. count( $active ) .'</span> · <span class="off">ইনঅ্যাক্টিভ '. count( $inactive ) .'</span></p>';
        echo '<table><thead><tr><th>#</th><th>প্লাগিনের নাম</th><th>ভার্সন</th><th>অথর</th><th>স্ট্যাটাস</th><th>ফাইল</th></tr></thead><tbody>';
        $i = 0;
        // Active first
        foreach ( array_merge( array_values( $active ), array_values( $inactive ) ) as $p ) {
            $i++;
            $is_on = ! empty( $p['active'] );
            echo '<tr>';
            echo '<td>'. $i .'</td>';
            echo '<td><strong>'. esc_html( $p['name'] ?? '' ) .'</strong></td>';
            echo '<td>'. esc_html( $p['version'] ?? '' ) .'</td>';
            echo '<td>'. esc_html( $p['author'] ?? '' ) .'</td>';
            echo '<td>'. ( $is_on ? '<span class="on">● Active</span>' : '<span class="off">○ Inactive</span>' ) .'</td>';
            echo '<td><code>'. esc_html( $p['file'] ?? '' ) .'</code></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    } else {
        echo '<p><em>এখনো প্লাগিন লিস্ট আসেনি। ক্লায়েন্ট সাইটে থিম v3.5.16+ আপডেট হলে পরবর্তী ping এ চলে আসবে।</em></p>';
    }
    echo '</div>';
}
function prolex_license_metabox( $post ) {
    wp_nonce_field( 'epbd_license_meta', 'epbd_license_meta_nonce' );
    $f = function( $k, $d = '' ) use ( $post ) { return esc_attr( get_post_meta( $post->ID, '_epbd_' . $k, true ) ?: $d ); };
    $notes = esc_textarea( get_post_meta( $post->ID, '_epbd_notes', true ) );
    $status = get_post_meta( $post->ID, '_epbd_status', true ) ?: 'active';
    $expiry_raw  = get_post_meta( $post->ID, '_epbd_expiry', true );
    $expiry_type = get_post_meta( $post->ID, '_epbd_expiry_type', true );
    if ( ! $expiry_type ) $expiry_type = $expiry_raw ? 'fixed' : 'fixed';
    $days_left   = ( $expiry_type !== 'unlimited' && $expiry_raw ) ? (int) floor( ( strtotime( $expiry_raw ) - time() ) / DAY_IN_SECONDS ) : null;
    $site_url    = get_post_meta( $post->ID, '_epbd_site_url', true );
    $pay_methods = prolex_license_pay_methods();
    $cur_method  = get_post_meta( $post->ID, '_epbd_pay_method', true );
    if ( $cur_method && ! in_array( $cur_method, $pay_methods, true ) ) $pay_methods[] = $cur_method;
    $badge_map = array(
        'active'    => array( '#16a34a', '#dcfce7', '● Active' ),
        'trial'     => array( '#2563eb', '#dbeafe', '◐ Trial' ),
        'suspended' => array( '#d97706', '#fef3c7', '⏸ Suspended' ),
        'cancelled' => array( '#dc2626', '#fee2e2', '✕ Cancelled' ),
    );
    $bd = $badge_map[ $status ] ?? $badge_map['active'];
    if ( $expiry_type === 'unlimited' ) { $cd_color = '#2563eb'; $cd_bg = '#dbeafe'; $cd_text = '♾ আনলিমিটেড'; }
    elseif ( $days_left === null ) { $cd_color = '#64748b'; $cd_bg = '#f1f5f9'; $cd_text = 'এক্সপায়ার সেট নেই'; }
    elseif ( $days_left < 0 )       { $cd_color = '#dc2626'; $cd_bg = '#fee2e2'; $cd_text = abs( $days_left ) . ' দিন আগে এক্সপায়ার্ড'; }
    elseif ( $days_left <= 14 )     { $cd_color = '#d97706'; $cd_bg = '#fef3c7'; $cd_text = $days_left . ' দিন বাকি'; }
    else                            { $cd_color = '#16a34a'; $cd_bg = '#dcfce7'; $cd_text = $days_left . ' দিন বাকি'; }
    ?>
    <style>
      .epbd-cards{display:flex;flex-direction:column;gap:14px;margin:-6px -12px -12px}
      .epbd-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.04)}
      .epbd-card__head{display:flex;align-items:center;gap:8px;padding:10px 14px;background:#f8fafc;border-bottom:1px solid #e5e7eb;font-weight:600;font-size:13px;color:#0f172a;text-transform:uppercase;letter-spacing:.04em}
      .epbd-card__head .ico{font-size:15px}
      .epbd-card__body{padding:14px}
      .epbd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 18px}
      .epbd-grid .full{grid-column:1/-1}
      .epbd-field label{display:block;font-weight:600;font-size:12px;color:#475569;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
      .epbd-field input,.epbd-field select,.epbd-field textarea{width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:14px;background:#fff;transition:border-color .15s,box-shadow .15s}
      .epbd-field input:focus,.epbd-field select:focus,.epbd-field textarea:focus{border-color:#2271b1;box-shadow:0 0 0 3px rgba(34,113,177,.18);outline:none}
      .epbd-field input[readonly]{background:#f8fafc;color:#64748b}
      .epbd-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;line-height:1}
      .epbd-summary{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:center;padding:14px;background:linear-gradient(135deg,#f8fafc,#eef2ff);border:1px solid #e0e7ff;border-radius:10px;margin-bottom:14px}
      .epbd-summary .site{font-size:14px;color:#0f172a;word-break:break-all}
      .epbd-summary .site a{text-decoration:none;font-weight:600}
      .epbd-summary .meta{font-size:12px;color:#64748b;margin-top:4px}
      .epbd-hint{font-size:12px;color:#64748b;margin-top:4px;display:block}
    </style>
    <div class="epbd-cards">

      <div class="epbd-summary">
        <div>
          <div class="site">
            <?php if ( $site_url ): ?>
              <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" rel="noopener">🔗 <?php echo esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $site_url ) ) ); ?></a>
            <?php else: ?>
              <em style="color:#94a3b8">সাইট URL সেট নেই</em>
            <?php endif; ?>
          </div>
          <div class="meta">License ID: <code>#<?php echo (int) $post->ID; ?></code></div>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
          <span class="epbd-badge" style="color:<?php echo esc_attr( $bd[0] ); ?>;background:<?php echo esc_attr( $bd[1] ); ?>"><?php echo esc_html( $bd[2] ); ?></span>
          <span class="epbd-badge" style="color:<?php echo esc_attr( $cd_color ); ?>;background:<?php echo esc_attr( $cd_bg ); ?>">⏳ <?php echo esc_html( $cd_text ); ?></span>
        </div>
      </div>

      <div class="epbd-card">
        <div class="epbd-card__head"><span class="ico">🛡️</span> লাইসেন্স ও স্ট্যাটাস</div>
        <div class="epbd-card__body">
          <div class="epbd-grid">
            <div class="epbd-field full"><label>সাইট URL</label><input type="url" name="epbd_site_url" value="<?php echo $f('site_url'); ?>" readonly><span class="epbd-hint">ক্লায়েন্ট সাইট থেকে অটো-সিঙ্ক, এডিট করা যায় না।</span></div>
            <div class="epbd-field"><label>স্ট্যাটাস</label>
              <select name="epbd_status">
                <option value="active"   <?php selected( $status, 'active' ); ?>>● Active</option>
                <option value="trial"    <?php selected( $status, 'trial' ); ?>>◐ Trial</option>
                <option value="suspended"<?php selected( $status, 'suspended' ); ?>>⏸ Suspended</option>
                <option value="cancelled"<?php selected( $status, 'cancelled' ); ?>>✕ Cancelled</option>
              </select>
            </div>
            <div class="epbd-field"><label>প্ল্যান</label><input type="text" name="epbd_plan" value="<?php echo $f('plan'); ?>" placeholder="Basic / Standard / Premium"></div>
          </div>
        </div>
      </div>

      <div class="epbd-card">
        <div class="epbd-card__head"><span class="ico">👤</span> ক্লায়েন্ট তথ্য</div>
        <div class="epbd-card__body">
          <div class="epbd-grid">
            <div class="epbd-field"><label>ক্লায়েন্ট নাম</label><input type="text" name="epbd_client_name" value="<?php echo $f('client_name'); ?>" placeholder="পূর্ণ নাম"></div>
            <div class="epbd-field"><label>ইমেইল</label><input type="email" name="epbd_client_email" value="<?php echo $f('client_email'); ?>" placeholder="name@example.com"></div>
            <div class="epbd-field full"><label>ফোন / WhatsApp</label><input type="text" name="epbd_client_phone" value="<?php echo $f('client_phone'); ?>" placeholder="+880 1XXX-XXXXXX"></div>
          </div>
        </div>
      </div>

      <div class="epbd-card">
        <div class="epbd-card__head"><span class="ico">💳</span> বিলিং ও মেয়াদ</div>
        <div class="epbd-card__body">
          <div class="epbd-grid">
            <div class="epbd-field"><label>স্টার্ট তারিখ</label><input type="date" name="epbd_start_date" value="<?php echo $f('start_date'); ?>"></div>
            <div class="epbd-field">
              <label>এক্সপায়ার তারিখ</label>
              <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px">
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:500;font-size:13px;cursor:pointer"><input type="radio" name="epbd_expiry_type" value="yearly"    <?php checked( $expiry_type, 'yearly' ); ?> data-epbd-extype> 🔁 ইয়ারলি</label>
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:500;font-size:13px;cursor:pointer"><input type="radio" name="epbd_expiry_type" value="fixed"     <?php checked( $expiry_type, 'fixed' ); ?> data-epbd-extype> 📅 নির্দিষ্ট তারিখ</label>
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:500;font-size:13px;cursor:pointer"><input type="radio" name="epbd_expiry_type" value="unlimited" <?php checked( $expiry_type, 'unlimited' ); ?> data-epbd-extype> ♾ আনলিমিটেড</label>
              </div>
              <input type="date" name="epbd_expiry" value="<?php echo $f('expiry'); ?>" data-epbd-exdate>
              <span class="epbd-hint" data-epbd-exhint-yearly style="display:none">ইয়ারলি — স্টার্ট তারিখ থেকে ৩৬৫ দিন পর অটো-সেট হবে সেভ করার সময়।</span>
              <span class="epbd-hint" data-epbd-exhint-unlimited style="display:none">আনলিমিটেড — এই লাইসেন্স কখনো এক্সপায়ার হবে না।</span>
            </div>
            <div class="epbd-field">
              <label>পেমেন্ট মেথড</label>
              <select name="epbd_pay_method" data-epbd-paysel>
                <option value="">— সিলেক্ট করুন —</option>
                <?php foreach ( $pay_methods as $m ) : ?>
                  <option value="<?php echo esc_attr( $m ); ?>" <?php selected( $cur_method, $m ); ?>><?php echo esc_html( $m ); ?></option>
                <?php endforeach; ?>
                <option value="__new__">➕ নতুন মেথড যোগ করুন…</option>
              </select>
              <input type="text" name="epbd_pay_method_new" placeholder="নতুন মেথডের নাম (যেমন Rocket, PayPal)" data-epbd-paynew style="margin-top:8px;display:none">
              <span class="epbd-hint">এখানে নতুন মেথড লিখলে সেটি ভবিষ্যতের সব লাইসেন্সে অটো দেখাবে।</span>
            </div>
            <div class="epbd-field"><label>পেইড অ্যামাউন্ট (৳)</label><input type="number" step="0.01" name="epbd_amount" value="<?php echo $f('amount'); ?>" placeholder="0.00"></div>
          </div>
        </div>
      </div>

      <div class="epbd-card">
        <div class="epbd-card__head"><span class="ico">📝</span> ইন্টারনাল নোট</div>
        <div class="epbd-card__body">
          <div class="epbd-field"><textarea name="epbd_notes" rows="5" placeholder="রিনিউয়াল রিমাইন্ডার, কাস্টম শর্ত, কিংবা ইন্টারনাল হিস্ট্রি..."><?php echo $notes; ?></textarea></div>
        </div>
      </div>

    </div>
    <script>
    (function(){
      var radios = document.querySelectorAll('[data-epbd-extype]');
      var dateEl = document.querySelector('[data-epbd-exdate]');
      var hY = document.querySelector('[data-epbd-exhint-yearly]');
      var hU = document.querySelector('[data-epbd-exhint-unlimited]');
      function syncExp(){
        var v = (document.querySelector('[data-epbd-extype]:checked') || {}).value || 'fixed';
        if (!dateEl) return;
        if (v === 'fixed')       { dateEl.style.display=''; dateEl.disabled=false; hY.style.display='none'; hU.style.display='none'; }
        else if (v === 'yearly') { dateEl.style.display='none'; dateEl.disabled=true;  hY.style.display=''; hU.style.display='none'; }
        else                     { dateEl.style.display='none'; dateEl.disabled=true;  hY.style.display='none'; hU.style.display=''; }
      }
      radios.forEach(function(r){ r.addEventListener('change', syncExp); });
      syncExp();

      var paySel = document.querySelector('[data-epbd-paysel]');
      var payNew = document.querySelector('[data-epbd-paynew]');
      function syncPay(){
        if (!paySel || !payNew) return;
        if (paySel.value === '__new__') { payNew.style.display=''; payNew.required = true; payNew.focus(); }
        else { payNew.style.display='none'; payNew.required = false; }
      }
      if (paySel) paySel.addEventListener('change', syncPay);
      syncPay();
    })();
    </script>
    <?php
}
function prolex_license_tech_metabox( $post ) {
    $g = function( $k ) use ( $post ) { return esc_html( get_post_meta( $post->ID, '_epbd_' . $k, true ) ?: '—' ); };
    echo '<p><strong>Admin email:</strong> '. $g('admin_email') .'</p>';
    echo '<p><strong>Theme:</strong> '. $g('theme_version') .'</p>';
    echo '<p><strong>Child:</strong> '. $g('child_version') .'</p>';
    echo '<p><strong>WP:</strong> '. $g('wp_version') .' · <strong>PHP:</strong> '. $g('php_version') .'</p>';
    echo '<p><strong>First seen:</strong> '. $g('first_seen') .'</p>';
    echo '<p><strong>Last seen:</strong> '. $g('last_seen') .'</p>';
    echo '<p><strong>Total pings:</strong> '. $g('ping_count') .'</p>';
    echo '<p><strong>Last IP:</strong> '. $g('last_ip') .'</p>';
}
/* Payment methods list — defaults + admin-extensible via option. */
function prolex_license_pay_methods() {
    $defaults = array( 'bKash', 'Nagad', 'Rocket', 'Bank Transfer', 'Card', 'Cash' );
    $saved    = get_option( 'epbd_license_pay_methods', array() );
    if ( ! is_array( $saved ) ) $saved = array();
    $merged = array_values( array_unique( array_filter( array_merge( $defaults, $saved ), 'strlen' ) ) );
    return apply_filters( 'epbd_license_pay_methods', $merged );
}

add_action( 'save_post_epbd_license', function ( $post_id ) {
    if ( ! isset( $_POST['epbd_license_meta_nonce'] ) || ! wp_verify_nonce( $_POST['epbd_license_meta_nonce'], 'epbd_license_meta' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    /* --- payment method: handle "+ new" inline addition --- */
    $pm     = isset( $_POST['epbd_pay_method'] )     ? sanitize_text_field( wp_unslash( $_POST['epbd_pay_method'] ) )     : '';
    $pm_new = isset( $_POST['epbd_pay_method_new'] ) ? sanitize_text_field( wp_unslash( $_POST['epbd_pay_method_new'] ) ) : '';
    if ( $pm === '__new__' && $pm_new !== '' ) {
        $pm    = $pm_new;
        $saved = get_option( 'epbd_license_pay_methods', array() );
        if ( ! is_array( $saved ) ) $saved = array();
        $defaults = array( 'bKash', 'Nagad', 'Rocket', 'Bank Transfer', 'Card', 'Cash' );
        if ( ! in_array( $pm, $saved, true ) && ! in_array( $pm, $defaults, true ) ) {
            $saved[] = $pm;
            update_option( 'epbd_license_pay_methods', array_values( array_unique( array_filter( $saved, 'strlen' ) ) ) );
        }
    } elseif ( $pm === '__new__' ) {
        $pm = ''; // user picked "new" but didn't type — clear
    }
    update_post_meta( $post_id, '_epbd_pay_method', $pm );

    /* --- expiry type: yearly | fixed | unlimited --- */
    $etype = isset( $_POST['epbd_expiry_type'] ) ? sanitize_key( $_POST['epbd_expiry_type'] ) : 'fixed';
    if ( ! in_array( $etype, array( 'yearly', 'fixed', 'unlimited' ), true ) ) $etype = 'fixed';
    update_post_meta( $post_id, '_epbd_expiry_type', $etype );

    $start_raw = isset( $_POST['epbd_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['epbd_start_date'] ) ) : '';
    if ( $etype === 'unlimited' ) {
        update_post_meta( $post_id, '_epbd_expiry', '' );
    } elseif ( $etype === 'yearly' ) {
        $base = $start_raw ? strtotime( $start_raw ) : current_time( 'timestamp' );
        update_post_meta( $post_id, '_epbd_expiry', date( 'Y-m-d', strtotime( '+1 year', $base ) ) );
    } elseif ( isset( $_POST['epbd_expiry'] ) ) {
        update_post_meta( $post_id, '_epbd_expiry', sanitize_text_field( wp_unslash( $_POST['epbd_expiry'] ) ) );
    }

    /* --- remaining simple fields --- */
    $fields = array( 'client_name','client_email','client_phone','plan','start_date','amount','status','notes','site_url' );
    foreach ( $fields as $f ) {
        if ( ! isset( $_POST[ 'epbd_' . $f ] ) ) continue;
        $v = wp_unslash( $_POST[ 'epbd_' . $f ] );
        if ( $f === 'client_email' )      $v = sanitize_email( $v );
        elseif ( $f === 'site_url' )      $v = esc_url_raw( $v );
        elseif ( $f === 'notes' )         $v = sanitize_textarea_field( $v );
        elseif ( $f === 'amount' )        $v = (float) $v;
        else                              $v = sanitize_text_field( $v );
        update_post_meta( $post_id, '_epbd_' . $f, $v );
    }
} );

/* ---------------------------------------------------------------- */
/* 6) Dashboard widget — quick expiry summary                       */
/* ---------------------------------------------------------------- */
add_action( 'wp_dashboard_setup', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    wp_add_dashboard_widget( 'epbd_license_widget', '🛡 Themes Plugin License Status', 'prolex_license_dashboard_widget' );
} );
function prolex_license_dashboard_widget() {
    $total = (int) wp_count_posts( 'epbd_license' )->publish;
    $now = time();
    $q = new WP_Query( array(
        'post_type'      => 'epbd_license',
        'posts_per_page' => -1,
        'meta_query'     => array( array( 'key' => '_epbd_expiry', 'compare' => 'EXISTS' ) ),
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );
    $exp = 0; $soon = 0; $upcoming = array();
    foreach ( $q->posts as $pid ) {
        if ( get_post_meta( $pid, '_epbd_expiry_type', true ) === 'unlimited' ) continue;
        $d = get_post_meta( $pid, '_epbd_expiry', true );
        if ( ! $d ) continue;
        $days = (int) floor( ( strtotime( $d ) - $now ) / DAY_IN_SECONDS );
        if ( $days < 0 )       $exp++;
        elseif ( $days <= 14 ) { $soon++; $upcoming[] = array( 'id'=>$pid, 'd'=>$days ); }
    }
    usort( $upcoming, function( $a, $b ) { return $a['d'] - $b['d']; } );
    echo '<p style="font-size:14px"><strong>মোট সাইট:</strong> '. $total .' · <span style="color:#dc2626"><strong>এক্সপায়ার্ড:</strong> '. $exp .'</span> · <span style="color:#d97706"><strong>১৪ দিনের মধ্যে:</strong> '. $soon .'</span></p>';
    if ( $upcoming ) {
        echo '<table class="widefat striped"><thead><tr><th>সাইট</th><th>ক্লায়েন্ট</th><th>দিন বাকি</th></tr></thead><tbody>';
        foreach ( array_slice( $upcoming, 0, 8 ) as $row ) {
            $name = get_post_meta( $row['id'], '_epbd_client_name', true ) ?: '—';
            echo '<tr><td><a href="'. esc_url( get_edit_post_link( $row['id'] ) ) .'">'. esc_html( get_the_title( $row['id'] ) ) .'</a></td><td>'. esc_html( $name ) .'</td><td><strong>'. (int) $row['d'] .'</strong></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<p style="margin-top:10px"><a class="button button-primary" href="'. esc_url( admin_url( 'edit.php?post_type=epbd_license' ) ) .'">সব লাইসেন্স দেখুন</a> · <a class="button" href="'. esc_url( admin_url( 'edit.php?post_type=epbd_license&epbd_export=csv' ) ) .'">CSV এক্সপোর্ট</a></p>';
}

/* ---------------------------------------------------------------- */
/* 7) CSV export                                                    */
/* ---------------------------------------------------------------- */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_export'] ) || $_GET['epbd_export'] !== 'csv' ) return;
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Forbidden' );
    $q = new WP_Query( array( 'post_type' => 'epbd_license', 'posts_per_page' => -1, 'no_found_rows' => true ) );
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="epbd-licenses-' . date('Y-m-d') . '.csv"' );
    $out = fopen( 'php://output', 'w' );
    fputs( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM (Excel-safe Bangla)
    fputcsv( $out, array( 'Site','Site URL','Client','Email','Phone','Plan','Status','Start','Expiry','Days Left','Amount','Theme','Child','WP','PHP','First Seen','Last Seen','Pings','Notes' ) );
    foreach ( $q->posts as $p ) {
        $exp = get_post_meta( $p->ID, '_epbd_expiry', true );
        $days = $exp ? (int) floor( ( strtotime( $exp ) - time() ) / DAY_IN_SECONDS ) : '';
        fputcsv( $out, array(
            $p->post_title,
            get_post_meta( $p->ID, '_epbd_site_url', true ),
            get_post_meta( $p->ID, '_epbd_client_name', true ),
            get_post_meta( $p->ID, '_epbd_client_email', true ),
            get_post_meta( $p->ID, '_epbd_client_phone', true ),
            get_post_meta( $p->ID, '_epbd_plan', true ),
            get_post_meta( $p->ID, '_epbd_status', true ),
            get_post_meta( $p->ID, '_epbd_start_date', true ),
            $exp,
            $days,
            get_post_meta( $p->ID, '_epbd_amount', true ),
            get_post_meta( $p->ID, '_epbd_theme_version', true ),
            get_post_meta( $p->ID, '_epbd_child_version', true ),
            get_post_meta( $p->ID, '_epbd_wp_version', true ),
            get_post_meta( $p->ID, '_epbd_php_version', true ),
            get_post_meta( $p->ID, '_epbd_first_seen', true ),
            get_post_meta( $p->ID, '_epbd_last_seen', true ),
            get_post_meta( $p->ID, '_epbd_ping_count', true ),
            get_post_meta( $p->ID, '_epbd_notes', true ),
        ) );
    }
    fclose( $out );
    exit;
} );

/* ---------------------------------------------------------------- */
/* 8) Daily expiry reminder email                                   */
/* ---------------------------------------------------------------- */
add_action( 'init', function () {
    if ( ! wp_next_scheduled( 'prolex_license_expiry_check' ) ) {
        wp_schedule_event( time() + 3600, 'daily', 'prolex_license_expiry_check' );
    }
} );
add_action( 'prolex_license_expiry_check', function () {
    $q = new WP_Query( array(
        'post_type'      => 'epbd_license',
        'posts_per_page' => -1,
        'meta_query'     => array( array( 'key' => '_epbd_expiry', 'compare' => 'EXISTS' ) ),
        'no_found_rows'  => true,
    ) );
    $now = time();
    $rows_admin = array();
    foreach ( $q->posts as $p ) {
        if ( get_post_meta( $p->ID, '_epbd_expiry_type', true ) === 'unlimited' ) continue;
        $exp = get_post_meta( $p->ID, '_epbd_expiry', true );
        if ( ! $exp ) continue;
        $days = (int) floor( ( strtotime( $exp ) - $now ) / DAY_IN_SECONDS );
        if ( ! in_array( $days, array( 14, 7, 3, 1, 0, -1 ), true ) ) continue;
        $rows_admin[] = sprintf( '%s — %s — এক্সপায়ার: %s (%s দিন)',
            $p->post_title,
            get_post_meta( $p->ID, '_epbd_client_name', true ) ?: '—',
            $exp,
            $days
        );
        // Client reminder
        $cemail = get_post_meta( $p->ID, '_epbd_client_email', true );
        if ( $cemail && in_array( $days, array( 7, 1 ), true ) ) {
            $subject = '[' . get_bloginfo( 'name' ) . '] লাইসেন্স রিনিউ রিমাইন্ডার — ' . $days . ' দিন বাকি';
            $body = sprintf( "প্রিয় %s,\n\nআপনার সাইট (%s) এর লাইসেন্স %s তারিখে এক্সপায়ার হবে (মাত্র %d দিন বাকি)।\nরিনিউ করতে যোগাযোগ করুন: %s / WhatsApp +880 19190 52411\n\n— Themes Plugin",
                get_post_meta( $p->ID, '_epbd_client_name', true ) ?: 'গ্রাহক',
                get_post_meta( $p->ID, '_epbd_site_url', true ),
                $exp, $days,
                function_exists( 'prolex_brand_email' ) ? prolex_brand_email() : 'admin@themesplugin.net'
            );
            wp_mail( $cemail, $subject, $body );
        }
    }
    if ( $rows_admin ) {
        $to = function_exists( 'prolex_brand_email' ) ? prolex_brand_email() : get_bloginfo( 'admin_email' );
        wp_mail(
            $to,
            '[Themes Plugin] লাইসেন্স এক্সপায়ার ডাইজেস্ট (' . count( $rows_admin ) . ')',
            "আজকের রিমাইন্ডার:\n\n" . implode( "\n", $rows_admin ) . "\n\nঅ্যাডমিন প্যানেল: " . admin_url( 'edit.php?post_type=epbd_license' )
        );
    }
} );
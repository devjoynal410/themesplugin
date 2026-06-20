<?php
/**
 * EPBD — AI Chatbot Conversation Explorer.
 *
 * tp-aibot plugin-এর কথোপকথন logs থেকে প্রতিটি client/session-এর জন্য
 * IP, User Agent, Browser/OS, Country (best-effort), logged-in user,
 * page-url, এবং পুরো conversation thread একসাথে দেখায়।
 *
 * Table auto-detect (যেকোনো wp prefix + "aibot" বা "ai_chatbot" নাম)।
 * No hardcoded table name।
 *
 * @package ProlexChild
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'epbd_aibot_detect_table' ) ) {
    function epbd_aibot_detect_table() {
        global $wpdb;
        $cached = wp_cache_get( 'epbd_aibot_table' );
        if ( $cached ) return $cached;
        $like = '%' . $wpdb->esc_like( 'aibot' ) . '%';
        $tables = $wpdb->get_col( $wpdb->prepare(
            "SHOW TABLES LIKE %s", $like
        ) );
        if ( empty( $tables ) ) {
            $tables = $wpdb->get_col( $wpdb->prepare(
                "SHOW TABLES LIKE %s", '%' . $wpdb->esc_like( 'ai_chat' ) . '%'
            ) );
        }
        // Prefer ones with "log" or "conversation" in name.
        usort( $tables, function( $a, $b ) {
            $score = function( $n ) {
                $s = 0;
                if ( stripos( $n, 'log' ) !== false ) $s += 3;
                if ( stripos( $n, 'conv' ) !== false ) $s += 3;
                if ( stripos( $n, 'message' ) !== false ) $s += 2;
                if ( stripos( $n, 'chat' ) !== false ) $s += 1;
                return $s;
            };
            return $score( $b ) - $score( $a );
        } );
        $table = $tables[0] ?? '';
        if ( $table ) wp_cache_set( 'epbd_aibot_table', $table, '', 300 );
        return $table;
    }
}

if ( ! function_exists( 'epbd_aibot_get_columns' ) ) {
    function epbd_aibot_get_columns( $table ) {
        global $wpdb;
        if ( ! $table ) return array();
        $rows = $wpdb->get_results( "SHOW COLUMNS FROM `{$table}`" );
        $cols = array();
        foreach ( (array) $rows as $r ) $cols[] = $r->Field;
        return $cols;
    }
}

if ( ! function_exists( 'epbd_aibot_pick_col' ) ) {
    function epbd_aibot_pick_col( $cols, $candidates ) {
        foreach ( $candidates as $c ) {
            foreach ( $cols as $col ) {
                if ( strcasecmp( $col, $c ) === 0 ) return $col;
            }
        }
        // partial match
        foreach ( $candidates as $c ) {
            foreach ( $cols as $col ) {
                if ( stripos( $col, $c ) !== false ) return $col;
            }
        }
        return '';
    }
}

if ( ! function_exists( 'epbd_aibot_menu' ) ) {
    function epbd_aibot_menu() {
        add_submenu_page(
            'tools.php',
            __( 'AI Chat Explorer', 'prolex-child' ),
            __( 'AI Chat Explorer', 'prolex-child' ),
            'manage_options',
            'epbd-aibot-explorer',
            'epbd_aibot_render'
        );
    }
    add_action( 'admin_menu', 'epbd_aibot_menu', 30 );
}

if ( ! function_exists( 'epbd_aibot_ua_summary' ) ) {
    function epbd_aibot_ua_summary( $ua ) {
        if ( ! $ua ) return '';
        $browser = 'Unknown'; $os = 'Unknown';
        if ( preg_match( '/Edg\/[\d.]+/', $ua ) )            $browser = 'Edge';
        elseif ( preg_match( '/Chrome\/[\d.]+/', $ua ) )     $browser = 'Chrome';
        elseif ( preg_match( '/Firefox\/[\d.]+/', $ua ) )    $browser = 'Firefox';
        elseif ( preg_match( '/Safari\/[\d.]+/', $ua ) )     $browser = 'Safari';
        if ( stripos( $ua, 'Windows' )  !== false ) $os = 'Windows';
        elseif ( stripos( $ua, 'Android' ) !== false ) $os = 'Android';
        elseif ( stripos( $ua, 'iPhone' )  !== false ) $os = 'iPhone';
        elseif ( stripos( $ua, 'iPad' )    !== false ) $os = 'iPad';
        elseif ( stripos( $ua, 'Mac OS' )  !== false ) $os = 'macOS';
        elseif ( stripos( $ua, 'Linux' )   !== false ) $os = 'Linux';
        $device = ( stripos( $ua, 'Mobile' ) !== false || $os === 'Android' || $os === 'iPhone' ) ? '📱' : '🖥️';
        return $device . ' ' . $browser . ' · ' . $os;
    }
}

if ( ! function_exists( 'epbd_aibot_render' ) ) {
    function epbd_aibot_render() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Permission denied' );

        global $wpdb;
        $table = epbd_aibot_detect_table();

        echo '<div class="wrap"><h1>🤖 ' . esc_html__( 'AI Chatbot — Client Conversation Explorer', 'prolex-child' ) . '</h1>';

        if ( ! $table ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'কোনো aibot table পাওয়া যায়নি।', 'prolex-child' ) . '</p></div></div>';
            return;
        }

        $cols = epbd_aibot_get_columns( $table );
        $c_id      = epbd_aibot_pick_col( $cols, array( 'id' ) );
        $c_session = epbd_aibot_pick_col( $cols, array( 'session_id', 'session', 'sid', 'conversation_id', 'thread_id' ) );
        $c_user    = epbd_aibot_pick_col( $cols, array( 'user_message', 'question', 'prompt', 'user', 'message' ) );
        $c_reply   = epbd_aibot_pick_col( $cols, array( 'ai_reply', 'answer', 'response', 'reply' ) );
        $c_time    = epbd_aibot_pick_col( $cols, array( 'created_at', 'created', 'date', 'timestamp', 'time' ) );
        $c_ip      = epbd_aibot_pick_col( $cols, array( 'ip', 'ip_address', 'client_ip', 'remote_addr' ) );
        $c_ua      = epbd_aibot_pick_col( $cols, array( 'user_agent', 'ua', 'agent' ) );
        $c_uid     = epbd_aibot_pick_col( $cols, array( 'user_id', 'wp_user_id', 'uid' ) );
        $c_url     = epbd_aibot_pick_col( $cols, array( 'page_url', 'url', 'referrer', 'page' ) );

        $q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
        $session_filter = isset( $_GET['session'] ) ? sanitize_text_field( wp_unslash( $_GET['session'] ) ) : '';
        $per_page = 200;

        echo '<p style="color:#555;">Table: <code>' . esc_html( $table ) . '</code> · '
           . esc_html( count( $cols ) ) . ' columns detected. '
           . 'Mapped → session:<code>' . esc_html( $c_session ?: '—' ) . '</code> '
           . 'user:<code>' . esc_html( $c_user ?: '—' ) . '</code> '
           . 'reply:<code>' . esc_html( $c_reply ?: '—' ) . '</code> '
           . 'time:<code>' . esc_html( $c_time ?: '—' ) . '</code> '
           . 'ip:<code>' . esc_html( $c_ip ?: '—' ) . '</code> '
           . 'ua:<code>' . esc_html( $c_ua ?: '—' ) . '</code> '
           . 'uid:<code>' . esc_html( $c_uid ?: '—' ) . '</code> '
           . 'url:<code>' . esc_html( $c_url ?: '—' ) . '</code></p>';

        if ( ! $c_session || ! $c_time ) {
            echo '<div class="notice notice-warning"><p>Session বা time column auto-detect হয়নি। Schema দেখুন: <code>' . esc_html( implode( ', ', $cols ) ) . '</code></p></div></div>';
            return;
        }

        // Filter form
        $base = admin_url( 'tools.php?page=epbd-aibot-explorer' );
        echo '<form method="get" style="background:#fff;padding:12px;border:1px solid #ccd0d4;border-radius:4px;margin:10px 0;">';
        echo '<input type="hidden" name="page" value="epbd-aibot-explorer">';
        echo '<label><strong>Search message:</strong> <input type="search" name="q" value="' . esc_attr( $q ) . '" class="regular-text" placeholder="keyword…"></label> &nbsp; ';
        echo '<label><strong>Session:</strong> <input type="text" name="session" value="' . esc_attr( $session_filter ) . '" placeholder="session id"></label> &nbsp; ';
        echo '<button class="button button-primary">Filter</button> ';
        if ( $q || $session_filter ) echo '<a href="' . esc_url( $base ) . '" class="button">Reset</a>';
        echo '</form>';

        // Build SELECT
        $select = array(
            "`{$c_session}` AS session_id",
            "`{$c_user}` AS user_msg",
            "`{$c_reply}` AS ai_msg",
            "`{$c_time}` AS t",
        );
        if ( $c_ip )  $select[] = "`{$c_ip}` AS ip";
        if ( $c_ua )  $select[] = "`{$c_ua}` AS ua";
        if ( $c_uid ) $select[] = "`{$c_uid}` AS uid";
        if ( $c_url ) $select[] = "`{$c_url}` AS url";

        $where = '1=1';
        $params = array();
        if ( $q ) {
            $where .= " AND ( `{$c_user}` LIKE %s OR `{$c_reply}` LIKE %s )";
            $like = '%' . $wpdb->esc_like( $q ) . '%';
            $params[] = $like; $params[] = $like;
        }
        if ( $session_filter ) {
            $where .= " AND `{$c_session}` = %s";
            $params[] = $session_filter;
        }

        $sql = "SELECT " . implode( ',', $select ) . " FROM `{$table}` WHERE {$where} ORDER BY `{$c_time}` DESC LIMIT %d";
        $params[] = $per_page;
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

        if ( ! $rows ) {
            echo '<p>No conversations found.</p></div>';
            return;
        }

        // Group by session
        $sessions = array();
        foreach ( $rows as $r ) {
            $sid = $r->session_id ?: '(empty)';
            if ( ! isset( $sessions[ $sid ] ) ) {
                $sessions[ $sid ] = array(
                    'sid'    => $sid,
                    'last'   => $r->t,
                    'first'  => $r->t,
                    'ip'     => $r->ip ?? '',
                    'ua'     => $r->ua ?? '',
                    'uid'    => $r->uid ?? 0,
                    'url'    => $r->url ?? '',
                    'msgs'   => array(),
                );
            }
            $sessions[ $sid ]['msgs'][] = $r;
            if ( strcmp( $r->t, $sessions[ $sid ]['first'] ) < 0 ) $sessions[ $sid ]['first'] = $r->t;
            // keep earliest non-empty meta
            foreach ( array( 'ip', 'ua', 'uid', 'url' ) as $k ) {
                if ( empty( $sessions[ $sid ][ $k ] ) && ! empty( $r->{$k} ?? '' ) ) $sessions[ $sid ][ $k ] = $r->{$k};
            }
        }

        echo '<p><strong>' . count( $sessions ) . '</strong> unique client sessions · <strong>' . count( $rows ) . '</strong> messages (latest ' . $per_page . ').</p>';

        foreach ( $sessions as $s ) {
            $user_name = '';
            if ( ! empty( $s['uid'] ) ) {
                $u = get_userdata( (int) $s['uid'] );
                if ( $u ) $user_name = $u->display_name . ' (' . $u->user_email . ')';
            }
            $ip   = $s['ip'] ?: '—';
            $ua   = $s['ua'] ? epbd_aibot_ua_summary( $s['ua'] ) : '—';
            $url  = $s['url'] ?: '';
            $sid_link = esc_url( add_query_arg( array( 'page' => 'epbd-aibot-explorer', 'session' => $s['sid'] ), admin_url( 'tools.php' ) ) );

            echo '<div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;margin:14px 0;padding:14px 16px;">';
            echo '<div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;border-bottom:1px solid #eee;padding-bottom:8px;margin-bottom:10px;">';
            echo '<div><strong>👤 Client:</strong> ' . esc_html( $user_name ?: 'Guest visitor' ) . '</div>';
            echo '<div><strong>🆔 Session:</strong> <a href="' . $sid_link . '"><code>' . esc_html( $s['sid'] ) . '</code></a></div>';
            echo '<div><strong>🌐 IP:</strong> ' . esc_html( $ip );
            if ( $ip && $ip !== '—' ) echo ' <a href="https://ipinfo.io/' . urlencode( $ip ) . '" target="_blank" rel="noopener" style="text-decoration:none;">🔎</a>';
            echo '</div>';
            echo '<div><strong>💻 Device:</strong> ' . esc_html( $ua ) . '</div>';
            if ( $url ) echo '<div><strong>📄 Page:</strong> <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $url, PHP_URL_PATH ) ?: $url ) . '</a></div>';
            echo '<div style="margin-left:auto;color:#666;">' . esc_html( $s['first'] ) . ' → ' . esc_html( $s['last'] ) . ' · ' . count( $s['msgs'] ) . ' msgs</div>';
            echo '</div>';

            // Conversation thread (chronological)
            $msgs = array_reverse( $s['msgs'] );
            foreach ( $msgs as $m ) {
                echo '<div style="margin:8px 0;">';
                echo '<div style="background:#f0f6fc;border-left:4px solid #2271b1;padding:8px 12px;border-radius:4px;">';
                echo '<div style="font-size:11px;color:#666;margin-bottom:4px;">🙋 User · ' . esc_html( $m->t ) . '</div>';
                echo '<div style="white-space:pre-wrap;">' . esc_html( (string) $m->user_msg ) . '</div>';
                echo '</div>';
                if ( ! empty( $m->ai_msg ) ) {
                    echo '<div style="background:#f6f7f7;border-left:4px solid #00a32a;padding:8px 12px;border-radius:4px;margin-top:4px;">';
                    echo '<div style="font-size:11px;color:#666;margin-bottom:4px;">🤖 AI Reply</div>';
                    echo '<div style="white-space:pre-wrap;">' . esc_html( (string) $m->ai_msg ) . '</div>';
                    echo '</div>';
                }
                echo '</div>';
            }
            echo '</div>';
        }
        echo '</div>';
    }
}

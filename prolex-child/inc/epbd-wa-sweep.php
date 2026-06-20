<?php
/**
 * EPBD WhatsApp Number Sweep — apply, snapshot, rollback.
 *
 * Length-preserving string replacement for WhatsApp number migration.
 * Admin-only (manage_options) UI under Tools → WA Number Sweep.
 *
 * @package Prolex_Child
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Forward sweep pairs: old → new.
 * IMPORTANT: each from/to MUST be the same byte length so serialized data
 * (wp_options) survives a raw REPLACE().
 */
function prolex_wa_pairs() {
    return array(
        '01619-052413'     => '01919-052411',
        '01619052413'      => '01919052411',
        '+880 1619-052413' => '+880 1919-052411',
        '+8801619052413'   => '+8801919052411',
        '8801619052413'    => '8801919052411',
        '16190 52413'      => '19190 52411',
        '16190-52413'      => '19190-52411',
        '1619052413'       => '1919052411',
    );
}

/** Capture original row values for any row that currently matches one of $pairs (the keys). */
function prolex_wa_capture_snapshot( $pairs ) {
    global $wpdb;
    $rows = array( 'posts' => array(), 'postmeta' => array(), 'options' => array(), 'comments' => array() );
    foreach ( array_keys( $pairs ) as $from ) {
        $like = '%' . $wpdb->esc_like( $from ) . '%';
        $res = $wpdb->get_results( $wpdb->prepare(
            "SELECT ID, post_content, post_excerpt, post_title FROM {$wpdb->posts} WHERE post_content LIKE %s OR post_excerpt LIKE %s OR post_title LIKE %s",
            $like, $like, $like
        ), ARRAY_A );
        foreach ( $res as $r ) { $rows['posts'][ (int) $r['ID'] ] = $r; }

        $res = $wpdb->get_results( $wpdb->prepare(
            "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_value LIKE %s",
            $like
        ), ARRAY_A );
        foreach ( $res as $r ) { $rows['postmeta'][ (int) $r['meta_id'] ] = $r; }

        $res = $wpdb->get_results( $wpdb->prepare(
            "SELECT option_id, option_name, option_value FROM {$wpdb->options} WHERE option_value LIKE %s",
            $like
        ), ARRAY_A );
        foreach ( $res as $r ) { $rows['options'][ (int) $r['option_id'] ] = $r; }

        $res = $wpdb->get_results( $wpdb->prepare(
            "SELECT comment_ID, comment_content FROM {$wpdb->comments} WHERE comment_content LIKE %s",
            $like
        ), ARRAY_A );
        foreach ( $res as $r ) { $rows['comments'][ (int) $r['comment_ID'] ] = $r; }
    }
    return $rows;
}

/** Run REPLACE in given direction. 'forward' = old→new, 'reverse' = new→old. */
function prolex_wa_apply_replace( $direction = 'forward' ) {
    global $wpdb;
    $pairs = ( 'reverse' === $direction ) ? array_flip( prolex_wa_pairs() ) : prolex_wa_pairs();
    $report = array();
    foreach ( $pairs as $from => $to ) {
        if ( strlen( $from ) !== strlen( $to ) ) { continue; }
        $like = '%' . $wpdb->esc_like( $from ) . '%';
        $report[ $from . ' → ' . $to ] = array(
            'posts_content' => (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE %s", $from, $to, $like ) ),
            'posts_excerpt' => (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_excerpt = REPLACE(post_excerpt, %s, %s) WHERE post_excerpt LIKE %s", $from, $to, $like ) ),
            'posts_title'   => (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_title   = REPLACE(post_title,   %s, %s) WHERE post_title   LIKE %s", $from, $to, $like ) ),
            'postmeta'      => (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE %s", $from, $to, $like ) ),
            'options'       => (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = REPLACE(option_value, %s, %s) WHERE option_value LIKE %s", $from, $to, $like ) ),
            'comments'      => (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->comments} SET comment_content = REPLACE(comment_content, %s, %s) WHERE comment_content LIKE %s", $from, $to, $like ) ),
        );
    }
    if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }
    prolex_wa_log( $direction, $report );
    return $report;
}

/** Restore each captured row to its pre-sweep state. */
function prolex_wa_restore_snapshot() {
    global $wpdb;
    $snap = get_option( 'epbd_wa_sweep_snapshot' );
    if ( ! $snap || empty( $snap['rows'] ) ) { return null; }
    $rows = $snap['rows'];
    $restored = array( 'posts' => 0, 'postmeta' => 0, 'options' => 0, 'comments' => 0 );
    $failures = array();
    $last_query = '';
    $last_error = '';
    $prev_suppress = $wpdb->suppress_errors( true );

    $steps = array(
        array( 'table' => $wpdb->posts,    'key' => 'ID',        'fields' => array( 'post_content', 'post_excerpt', 'post_title' ), 'bucket' => 'posts',    'rows' => (array) $rows['posts'] ),
        array( 'table' => $wpdb->postmeta, 'key' => 'meta_id',   'fields' => array( 'meta_value' ),                                  'bucket' => 'postmeta', 'rows' => (array) $rows['postmeta'] ),
        array( 'table' => $wpdb->options,  'key' => 'option_id', 'fields' => array( 'option_value' ),                                'bucket' => 'options',  'rows' => (array) $rows['options'] ),
        array( 'table' => $wpdb->comments, 'key' => 'comment_ID','fields' => array( 'comment_content' ),                             'bucket' => 'comments', 'rows' => (array) $rows['comments'] ),
    );
    foreach ( $steps as $step ) {
        foreach ( $step['rows'] as $r ) {
            $data = array();
            foreach ( $step['fields'] as $f ) { $data[ $f ] = isset( $r[ $f ] ) ? $r[ $f ] : ''; }
            $key_val = (int) $r[ $step['key'] ];
            $res = $wpdb->update( $step['table'], $data, array( $step['key'] => $key_val ) );
            $last_query = (string) $wpdb->last_query;
            if ( false === $res ) {
                $err = (string) $wpdb->last_error;
                $last_error = $err;
                $failures[] = array(
                    'table'      => $step['table'],
                    'bucket'     => $step['bucket'],
                    'key_field'  => $step['key'],
                    'key_value'  => $key_val,
                    'query'      => $last_query,
                    'error'      => $err,
                    'suggestion' => prolex_wa_suggest_fix( $err, $step['table'] ),
                );
            } else {
                $restored[ $step['bucket'] ] += (int) $res;
            }
        }
    }
    $wpdb->suppress_errors( $prev_suppress );
    if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }
    prolex_wa_log( 'snapshot_restore', array_merge( $restored, array( 'failed_rows' => count( $failures ) ) ) );
    return array(
        'counts'     => $restored,
        'failures'   => $failures,
        'last_query' => $last_query,
        'last_error' => $last_error,
    );
}

/** Map common MySQL/WP errors to a human-friendly next-fix suggestion. */
function prolex_wa_suggest_fix( $error, $context = '' ) {
    $e = strtolower( (string) $error );
    if ( '' === $e ) {
        return 'কোনো MySQL error message পাওয়া যায়নি — কারণ হতে পারে row meanwhile delete হয়ে গেছে, অথবা data unchanged। Snapshot fresh নেই হলে আবার forward sweep চালিয়ে নতুন snapshot নিন।';
    }
    if ( false !== strpos( $e, 'deadlock' ) || false !== strpos( $e, 'lock wait' ) ) {
        return 'MySQL lock conflict — কয়েক সেকেন্ড অপেক্ষা করে "Restore previous WhatsApp" আবার চাপুন। বারবার হলে object cache flush (Tools → Site Health) করুন।';
    }
    if ( false !== strpos( $e, 'duplicate' ) ) {
        return 'Duplicate key — সংশ্লিষ্ট row হয়তো পরে edit হয়েছে। Snapshot পুরোনো হলে Reverse REPLACE (new → old) ব্যবহার করুন।';
    }
    if ( false !== strpos( $e, "doesn't exist" ) || false !== strpos( $e, 'unknown table' ) || false !== strpos( $e, 'no such table' ) ) {
        return 'Table missing — DB prefix mismatch হতে পারে। wp-config.php-এ $table_prefix যাচাই করুন; multisite হলে correct blog-এ switch করুন।';
    }
    if ( false !== strpos( $e, 'unknown column' ) ) {
        return 'Column missing — WordPress core upgrade incomplete। Tools → Site Health → Repair DB চালান, তারপর আবার restore করুন।';
    }
    if ( false !== strpos( $e, 'data too long' ) || false !== strpos( $e, 'incorrect string value' ) ) {
        return 'Charset/length mismatch — snapshot data current column charset-এ fit করছে না। DB collation utf8mb4 করুন অথবা Reverse REPLACE ব্যবহার করুন।';
    }
    if ( false !== strpos( $e, 'access denied' ) || false !== strpos( $e, 'command denied' ) ) {
        return 'DB user-এর UPDATE permission নেই — hosting panel-এ DB user-কে full privileges দিন।';
    }
    if ( false !== strpos( $e, 'gone away' ) || false !== strpos( $e, 'lost connection' ) ) {
        return 'MySQL connection drop — server load বেশি হতে পারে। ১-২ মিনিট পরে আবার চেষ্টা করুন; ব্যর্থ হলে hosting-কে max_allowed_packet বাড়াতে বলুন।';
    }
    return 'নিচের raw error message hosting/DBA-কে দেখান। তাত্ক্ষণিক বিকল্প: Reverse REPLACE (new → old) চালিয়ে দেখুন।';
}

function prolex_wa_log( $action, $report ) {
    $log = (array) get_option( 'epbd_wa_sweep_log', array() );
    $log[] = array(
        'ts'     => current_time( 'mysql' ),
        'action' => $action,
        'user'   => get_current_user_id(),
        'report' => $report,
    );
    update_option( 'epbd_wa_sweep_log', array_slice( $log, -50 ), false );
}

/**
 * Preflight check before restore. Validates:
 *   1. snapshot option exists & is structurally sound
 *   2. all required tables exist
 *   3. all required columns exist
 *   4. DB user has UPDATE privilege (no-op probe)
 *   5. captured row keys still exist (sample)
 * Returns array of checks: [{ id, label, ok, severity, detail, suggestion }, ...].
 * severity: 'blocker' (must fix or acknowledge) | 'warning' | 'info'.
 */
function prolex_wa_restore_preflight() {
    global $wpdb;
    $checks = array();
    $prev = $wpdb->suppress_errors( true );

    // 1. Snapshot option.
    $snap = get_option( 'epbd_wa_sweep_snapshot' );
    if ( ! $snap || empty( $snap['rows'] ) ) {
        $checks[] = array(
            'id' => 'snapshot', 'label' => 'Snapshot option (epbd_wa_sweep_snapshot)',
            'ok' => false, 'severity' => 'blocker',
            'detail' => $snap ? 'Option আছে কিন্তু "rows" সম্পূর্ণ empty।' : 'wp_options-এ epbd_wa_sweep_snapshot row নেই।',
            'suggestion' => 'প্রথমে Forward sweep চালান — এটি snapshot তৈরি করবে। অথবা Reverse REPLACE (new → old) ব্যবহার করুন।',
        );
        $wpdb->suppress_errors( $prev );
        return $checks;
    }
    $checks[] = array(
        'id' => 'snapshot', 'label' => 'Snapshot option (epbd_wa_sweep_snapshot)',
        'ok' => true, 'severity' => 'info',
        'detail' => sprintf( 'Captured at %s — posts:%d postmeta:%d options:%d comments:%d',
            $snap['taken_at'],
            count( (array) $snap['rows']['posts'] ),
            count( (array) $snap['rows']['postmeta'] ),
            count( (array) $snap['rows']['options'] ),
            count( (array) $snap['rows']['comments'] )
        ),
        'suggestion' => '',
    );

    // 1b. Snapshot freshness.
    $age_h = ( time() - strtotime( $snap['taken_at'] ) ) / 3600;
    if ( $age_h > 24 ) {
        $checks[] = array(
            'id' => 'snapshot_age', 'label' => 'Snapshot freshness',
            'ok' => false, 'severity' => 'warning',
            'detail' => sprintf( '%.1f ঘণ্টা পুরোনো snapshot। এর পরে কেউ content edit করে থাকলে সেই পরিবর্তন overwrite হবে।', $age_h ),
            'suggestion' => 'নিশ্চিত হলে continue করুন; না হলে আগে নতুন forward sweep চালিয়ে fresh snapshot নিন।',
        );
    }

    // 2 + 3. Tables and columns.
    $required = array(
        $wpdb->posts    => array( 'ID', 'post_content', 'post_excerpt', 'post_title' ),
        $wpdb->postmeta => array( 'meta_id', 'meta_value' ),
        $wpdb->options  => array( 'option_id', 'option_value' ),
        $wpdb->comments => array( 'comment_ID', 'comment_content' ),
    );
    foreach ( $required as $table => $cols ) {
        $exists = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
        if ( $exists !== $table ) {
            $checks[] = array(
                'id' => 'table_' . $table, 'label' => 'Table ' . $table,
                'ok' => false, 'severity' => 'blocker',
                'detail' => 'Table পাওয়া যায়নি (SHOW TABLES LIKE returned empty)।',
                'suggestion' => 'wp-config.php-এ $table_prefix সঠিক কি না দেখুন; multisite হলে correct blog-এ switch করুন।',
            );
            continue;
        }
        $col_rows = $wpdb->get_results( "SHOW COLUMNS FROM `$table`", ARRAY_A );
        $have = array();
        foreach ( (array) $col_rows as $cr ) { $have[ $cr['Field'] ] = true; }
        $missing = array();
        foreach ( $cols as $c ) { if ( empty( $have[ $c ] ) ) { $missing[] = $c; } }
        if ( $missing ) {
            $checks[] = array(
                'id' => 'cols_' . $table, 'label' => 'Columns on ' . $table,
                'ok' => false, 'severity' => 'blocker',
                'detail' => 'Missing columns: ' . implode( ', ', $missing ),
                'suggestion' => 'WordPress core upgrade incomplete। Tools → Site Health → Repair DB চালান।',
            );
        } else {
            $checks[] = array(
                'id' => 'tbl_' . $table, 'label' => $table,
                'ok' => true, 'severity' => 'info',
                'detail' => 'OK (' . count( $cols ) . ' required columns present)',
                'suggestion' => '',
            );
        }
    }

    // 4. UPDATE privilege probe — touch an option row with same value.
    $probe_key = 'epbd_wa_preflight_probe';
    update_option( $probe_key, '1', false );
    $probe_res = $wpdb->update( $wpdb->options, array( 'option_value' => '1' ), array( 'option_name' => $probe_key ) );
    if ( false === $probe_res ) {
        $checks[] = array(
            'id' => 'privilege', 'label' => 'UPDATE privilege probe',
            'ok' => false, 'severity' => 'blocker',
            'detail' => 'wp_options-এ test UPDATE fail: ' . ( $wpdb->last_error ?: 'unknown error' ),
            'suggestion' => prolex_wa_suggest_fix( (string) $wpdb->last_error ),
        );
    } else {
        $checks[] = array(
            'id' => 'privilege', 'label' => 'UPDATE privilege probe',
            'ok' => true, 'severity' => 'info',
            'detail' => 'DB user UPDATE করতে পারছে।',
            'suggestion' => '',
        );
    }
    delete_option( $probe_key );

    // 5. Sample row existence — first 25 of each bucket.
    $bucket_map = array(
        'posts'    => array( 'table' => $wpdb->posts,    'key' => 'ID' ),
        'postmeta' => array( 'table' => $wpdb->postmeta, 'key' => 'meta_id' ),
        'options'  => array( 'table' => $wpdb->options,  'key' => 'option_id' ),
        'comments' => array( 'table' => $wpdb->comments, 'key' => 'comment_ID' ),
    );
    $total_missing = 0;
    $missing_samples = array();
    foreach ( $bucket_map as $bucket => $info ) {
        $rows = array_slice( (array) $snap['rows'][ $bucket ], 0, 25, true );
        if ( empty( $rows ) ) { continue; }
        $ids = array_map( 'intval', array_column( $rows, $info['key'] ) );
        if ( empty( $ids ) ) { continue; }
        $in = implode( ',', $ids );
        $found = $wpdb->get_col( "SELECT {$info['key']} FROM {$info['table']} WHERE {$info['key']} IN ($in)" );
        $missing = count( $ids ) - count( (array) $found );
        if ( $missing > 0 ) {
            $total_missing += $missing;
            $missing_samples[] = "$bucket: $missing/" . count( $ids ) . ' sample rows missing';
        }
    }
    if ( $total_missing > 0 ) {
        $checks[] = array(
            'id' => 'row_existence', 'label' => 'Snapshot rows still exist (sampled)',
            'ok' => false, 'severity' => 'warning',
            'detail' => implode( '; ', $missing_samples ) . ' — সেই row-গুলো snapshot-এর পর delete হয়ে গেছে, সেগুলো skip হবে।',
            'suggestion' => 'বেশিরভাগ row missing হলে snapshot পুরোনো — Reverse REPLACE বেশি কার্যকর হতে পারে।',
        );
    } else {
        $checks[] = array(
            'id' => 'row_existence', 'label' => 'Snapshot rows still exist (sampled)',
            'ok' => true, 'severity' => 'info',
            'detail' => 'Sample row-গুলো এখনো DB-তে আছে।',
            'suggestion' => '',
        );
    }

    $wpdb->suppress_errors( $prev );
    return $checks;
}

/** Convenience: does preflight have any blocker? */
function prolex_wa_preflight_has_blocker( $checks ) {
    foreach ( (array) $checks as $c ) {
        if ( empty( $c['ok'] ) && 'blocker' === $c['severity'] ) { return true; }
    }
    return false;
}

/**
 * Count occurrences of a given string across posts/postmeta/options/comments.
 * Returns ['posts' => N, 'postmeta' => N, 'options' => N, 'comments' => N, 'total' => N].
 */
function prolex_wa_count_string( $needle ) {
    global $wpdb;
    $prev = $wpdb->suppress_errors( true );
    $errors = array();
    $like = '%' . $wpdb->esc_like( $needle ) . '%';
    $posts = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE %s OR post_excerpt LIKE %s OR post_title LIKE %s",
        $like, $like, $like
    ) );
    if ( $wpdb->last_error ) { $errors[] = 'posts: ' . $wpdb->last_query . ' → ' . $wpdb->last_error; }
    $postmeta = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value LIKE %s", $like ) );
    if ( $wpdb->last_error ) { $errors[] = 'postmeta: ' . $wpdb->last_query . ' → ' . $wpdb->last_error; }
    $options  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s", $like ) );
    if ( $wpdb->last_error ) { $errors[] = 'options: ' . $wpdb->last_query . ' → ' . $wpdb->last_error; }
    $comments = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_content LIKE %s", $like ) );
    if ( $wpdb->last_error ) { $errors[] = 'comments: ' . $wpdb->last_query . ' → ' . $wpdb->last_error; }
    $wpdb->suppress_errors( $prev );
    return array(
        'posts'    => $posts,
        'postmeta' => $postmeta,
        'options'  => $options,
        'comments' => $comments,
        'total'    => $posts + $postmeta + $options + $comments,
        'errors'   => $errors,
    );
}

/**
 * Verification scan — for the canonical old (target after restore) and new numbers,
 * count occurrences across the DB. After a restore, OLD should be > 0 and NEW should be 0.
 */
function prolex_wa_verify_numbers() {
    $pairs = prolex_wa_pairs();
    $checks = array();
    foreach ( $pairs as $old => $new ) {
        $checks[] = array(
            'old'        => $old,
            'new'        => $new,
            'old_counts' => prolex_wa_count_string( $old ),
            'new_counts' => prolex_wa_count_string( $new ),
        );
    }
    return $checks;
}

/** Admin handler — process form submissions. */
add_action( 'admin_init', function () {
    if ( ! is_admin() || empty( $_POST['epbd_wa_action'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Forbidden', 403 ); }
    check_admin_referer( 'epbd_wa_sweep' );
    $action = sanitize_key( $_POST['epbd_wa_action'] );
    $url    = admin_url( 'tools.php?page=epbd-wa-sweep' );

    if ( 'apply' === $action ) {
        // Capture snapshot of CURRENT old-number occurrences before forward replace.
        $snap = prolex_wa_capture_snapshot( prolex_wa_pairs() );
        update_option( 'epbd_wa_sweep_snapshot', array(
            'taken_at' => current_time( 'mysql' ),
            'direction' => 'forward',
            'pairs'    => prolex_wa_pairs(),
            'rows'     => $snap,
            'counts'   => array(
                'posts'    => count( $snap['posts'] ),
                'postmeta' => count( $snap['postmeta'] ),
                'options'  => count( $snap['options'] ),
                'comments' => count( $snap['comments'] ),
            ),
        ), false );
        prolex_wa_apply_replace( 'forward' );
        wp_safe_redirect( add_query_arg( 'done', 'apply', $url ) ); exit;
    }
    if ( 'rollback_snapshot' === $action ) {
        prolex_wa_restore_snapshot();
        wp_safe_redirect( add_query_arg( 'done', 'rollback_snapshot', $url ) ); exit;
    }
    if ( 'restore_latest' === $action ) {
        // Server-side preflight gate.
        $pf = prolex_wa_restore_preflight();
        $ack = ! empty( $_POST['epbd_wa_ack_preflight'] );
        if ( prolex_wa_preflight_has_blocker( $pf ) && ! $ack ) {
            set_transient( 'epbd_wa_last_restore', array(
                'ok'      => false,
                'message' => 'Preflight check ব্যর্থ — restore বন্ধ রাখা হলো। নিচের checklist দেখুন এবং blocker গুলো ঠিক করুন, অথবা "Acknowledge & continue anyway" দিয়ে force run করুন।',
                'report'  => array(),
                'failures' => array(),
                'verify' => array(), 'verify_ok' => false,
                'last_query' => '', 'last_error' => '',
                'suggestion' => 'Preflight checklist-এর প্রথম blocker-এর suggestion follow করুন।',
                'preflight' => $pf,
                'preflight_aborted' => true,
                'ts'      => current_time( 'mysql' ),
            ), 300 );
            prolex_wa_log( 'restore_aborted_preflight', array( 'blockers' => count( array_filter( $pf, function ( $c ) { return empty( $c['ok'] ) && 'blocker' === $c['severity']; } ) ) ) );
            wp_safe_redirect( add_query_arg( 'done', 'restore_latest', $url ) ); exit;
        }
        $result = prolex_wa_restore_snapshot();
        if ( null === $result ) {
            set_transient( 'epbd_wa_last_restore', array(
                'ok'      => false,
                'message' => 'কোনো snapshot পাওয়া যায়নি। আগে একবার forward sweep চালালে snapshot তৈরি হবে; অথবা নিচের Reverse REPLACE ব্যবহার করুন।',
                'report'  => array(),
                'failures' => array(),
                'last_query' => '',
                'last_error' => '',
                'suggestion' => 'Tools → WA Number Sweep → "Apply forward sweep" চাপুন (এটি snapshot তৈরি করবে), তারপর এখানে এসে Restore চাপুন। অথবা সরাসরি Reverse REPLACE চালান।',
                'ts'      => current_time( 'mysql' ),
            ), 300 );
        } else {
            $report   = $result['counts'];
            $failures = $result['failures'];
            $total    = array_sum( array_map( 'intval', $report ) );
            // Run verification scan immediately after restore.
            $verify = prolex_wa_verify_numbers();
            $verify_ok = true;
            $verify_errors = array();
            $failed_pair = null;
            foreach ( $verify as $row ) {
                if ( ! empty( $row['old_counts']['errors'] ) ) { $verify_errors = array_merge( $verify_errors, $row['old_counts']['errors'] ); }
                if ( ! empty( $row['new_counts']['errors'] ) ) { $verify_errors = array_merge( $verify_errors, $row['new_counts']['errors'] ); }
                // After restore, NEW (current) numbers should be 0 across the DB.
                if ( $row['new_counts']['total'] > 0 ) {
                    if ( $verify_ok ) { $failed_pair = $row; }
                    $verify_ok = false;
                }
            }
            $ok = empty( $failures ) && $verify_ok && empty( $verify_errors );
            if ( ! empty( $failures ) ) {
                $f0 = $failures[0];
                $msg = sprintf( '%d row restore হয়েছে, কিন্তু %d row UPDATE fail করেছে (প্রথমটি: %s #%d)।', $total, count( $failures ), $f0['bucket'], $f0['key_value'] );
                $suggestion = $f0['suggestion'];
                $last_query = $f0['query'];
                $last_error = $f0['error'];
            } elseif ( ! $verify_ok && $failed_pair ) {
                $msg = sprintf( 'Restore শেষ — কিন্তু verification scan-এ এখনো "%s" পাওয়া যাচ্ছে (%d row)। কিছু row replace হলেও snapshot-এ ছিল না, তাই restore-এর পরও থেকে গেছে।',
                    $failed_pair['new'], $failed_pair['new_counts']['total'] );
                $suggestion = 'Reverse REPLACE (new → old) চালান — তাহলে snapshot-এর বাইরে থাকা leftover row-গুলোও পরিবর্তিত হবে।';
                $last_query = $result['last_query'];
                $last_error = '(no MySQL error — leftover rows outside snapshot)';
            } elseif ( ! empty( $verify_errors ) ) {
                $msg = 'Restore শেষ, কিন্তু verification scan-এ DB error এসেছে।';
                $suggestion = prolex_wa_suggest_fix( $verify_errors[0] );
                $last_query = '(verification SELECT)';
                $last_error = $verify_errors[0];
            } else {
                $msg = sprintf( 'মোট %d row পুরোনো WhatsApp নম্বরে restore করা হয়েছে।', $total );
                $suggestion = '';
                $last_query = $result['last_query'];
                $last_error = '';
            }
            set_transient( 'epbd_wa_last_restore', array(
                'ok'      => $ok,
                'message' => $msg,
                'report'  => $report,
                'total'   => $total,
                'verify'  => $verify,
                'verify_ok' => $verify_ok,
                'failures'   => $failures,
                'verify_errors' => $verify_errors,
                'last_query' => $last_query,
                'last_error' => $last_error,
                'suggestion' => $suggestion,
                'preflight' => $pf,
                'ts'      => current_time( 'mysql' ),
            ), 300 );
            prolex_wa_log( 'restore_verify', array( 'ok' => $ok ? 1 : 0, 'verify_ok' => $verify_ok ? 1 : 0, 'failed_rows' => count( $failures ), 'pairs_checked' => count( $verify ) ) );
        }
        wp_safe_redirect( add_query_arg( 'done', 'restore_latest', $url ) ); exit;
    }
    if ( 'rollback_replace' === $action ) {
        prolex_wa_apply_replace( 'reverse' );
        wp_safe_redirect( add_query_arg( 'done', 'rollback_replace', $url ) ); exit;
    }
    if ( 'clear_snapshot' === $action ) {
        delete_option( 'epbd_wa_sweep_snapshot' );
        wp_safe_redirect( add_query_arg( 'done', 'clear_snapshot', $url ) ); exit;
    }
    if ( 'clear_log' === $action ) {
        delete_option( 'epbd_wa_sweep_log' );
        wp_safe_redirect( add_query_arg( 'done', 'clear_log', $url ) ); exit;
    }
} );

add_action( 'admin_menu', function () {
    add_management_page(
        'WA Number Sweep',
        'WA Number Sweep',
        'manage_options',
        'epbd-wa-sweep',
        'prolex_wa_sweep_render_page'
    );
} );

function prolex_wa_sweep_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $snap = get_option( 'epbd_wa_sweep_snapshot' );
    $log  = (array) get_option( 'epbd_wa_sweep_log', array() );
    $done = isset( $_GET['done'] ) ? sanitize_key( $_GET['done'] ) : '';
    $pairs = prolex_wa_pairs();
    ?>
    <div class="wrap">
        <h1>📞 WhatsApp Number Sweep</h1>
        <?php
        $restore_result = get_transient( 'epbd_wa_last_restore' );
        if ( 'restore_latest' === $done && is_array( $restore_result ) ) :
            delete_transient( 'epbd_wa_last_restore' );
            $cls = $restore_result['ok'] ? 'notice-success' : 'notice-error';
            $icon = $restore_result['ok'] ? '✅' : '❌';
            ?>
            <div class="notice <?php echo esc_attr( $cls ); ?>" style="padding:14px 16px">
                <h3 style="margin:0 0 6px"><?php echo $icon; ?> Restore previous WhatsApp — <?php echo $restore_result['ok'] ? 'Success' : 'Failed'; ?></h3>
                <p style="margin:0 0 8px"><?php echo esc_html( $restore_result['message'] ); ?>
                <small style="color:#555">(<?php echo esc_html( $restore_result['ts'] ); ?>)</small></p>
                <?php if ( ! empty( $restore_result['suggestion'] ) ) : ?>
                    <div style="margin:6px 0 10px;padding:10px 12px;background:#fef3c7;border-left:4px solid #d97706;border-radius:4px">
                        <strong>💡 Suggested next fix:</strong> <?php echo esc_html( $restore_result['suggestion'] ); ?>
                    </div>
                <?php endif; ?>
                <?php if ( ! empty( $restore_result['preflight'] ) ) : ?>
                    <details <?php echo ! empty( $restore_result['preflight_aborted'] ) ? 'open' : ''; ?> style="margin:6px 0 12px;padding:10px 12px;background:#f8fafc;border-left:4px solid #64748b;border-radius:4px">
                        <summary style="cursor:pointer;font-weight:600">🧪 Preflight result <?php echo ! empty( $restore_result['preflight_aborted'] ) ? '— Aborted before any UPDATE' : ''; ?></summary>
                        <table class="widefat striped" style="margin-top:8px">
                            <thead><tr><th style="width:40px"></th><th>Check</th><th>Detail</th><th>Fix</th></tr></thead>
                            <tbody>
                            <?php foreach ( $restore_result['preflight'] as $c ) :
                                $icon = $c['ok'] ? '✅' : ( 'blocker' === $c['severity'] ? '❌' : '⚠' );
                                $color = $c['ok'] ? '#16a34a' : ( 'blocker' === $c['severity'] ? '#b91c1c' : '#b45309' );
                                ?>
                                <tr>
                                    <td style="color:<?php echo $color; ?>;text-align:center"><?php echo $icon; ?></td>
                                    <td><strong><?php echo esc_html( $c['label'] ); ?></strong></td>
                                    <td style="font-size:12px"><?php echo esc_html( $c['detail'] ); ?></td>
                                    <td style="font-size:12px;color:#555"><?php echo esc_html( $c['suggestion'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </details>
                <?php endif; ?>
                <?php if ( ! empty( $restore_result['last_error'] ) || ! empty( $restore_result['failures'] ) || ! empty( $restore_result['verify_errors'] ) ) : ?>
                    <details open style="margin:6px 0 12px;padding:10px 12px;background:#fff1f2;border-left:4px solid #b91c1c;border-radius:4px">
                        <summary style="cursor:pointer;font-weight:600">🛠 Last failed step (debug)</summary>
                        <?php if ( ! empty( $restore_result['last_error'] ) ) : ?>
                            <p style="margin:8px 0 4px"><strong>MySQL error:</strong></p>
                            <pre style="background:#fff;padding:8px;border-radius:4px;font-size:12px;white-space:pre-wrap;color:#b91c1c"><?php echo esc_html( $restore_result['last_error'] ); ?></pre>
                        <?php endif; ?>
                        <?php if ( ! empty( $restore_result['last_query'] ) ) : ?>
                            <p style="margin:8px 0 4px"><strong>Last query:</strong></p>
                            <pre style="background:#fff;padding:8px;border-radius:4px;font-size:12px;white-space:pre-wrap;max-height:160px;overflow:auto"><?php echo esc_html( $restore_result['last_query'] ); ?></pre>
                        <?php endif; ?>
                        <?php if ( ! empty( $restore_result['failures'] ) ) : ?>
                            <p style="margin:8px 0 4px"><strong>Failed rows (<?php echo count( $restore_result['failures'] ); ?>):</strong></p>
                            <table class="widefat striped" style="max-width:900px">
                                <thead><tr><th>Table</th><th>Key</th><th>Error</th><th>Suggestion</th></tr></thead>
                                <tbody>
                                <?php foreach ( array_slice( $restore_result['failures'], 0, 10 ) as $f ) : ?>
                                    <tr>
                                        <td><code><?php echo esc_html( $f['table'] ); ?></code></td>
                                        <td><code><?php echo esc_html( $f['key_field'] ); ?>=<?php echo (int) $f['key_value']; ?></code></td>
                                        <td style="color:#b91c1c;font-size:12px"><?php echo esc_html( $f['error'] ); ?></td>
                                        <td style="font-size:12px"><?php echo esc_html( $f['suggestion'] ); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if ( count( $restore_result['failures'] ) > 10 ) : ?>
                                <p style="font-size:12px;color:#555">… এবং আরও <?php echo count( $restore_result['failures'] ) - 10; ?> row।</p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ( ! empty( $restore_result['verify_errors'] ) ) : ?>
                            <p style="margin:8px 0 4px"><strong>Verification SELECT errors:</strong></p>
                            <pre style="background:#fff;padding:8px;border-radius:4px;font-size:12px;white-space:pre-wrap;max-height:140px;overflow:auto"><?php echo esc_html( implode( "\n", $restore_result['verify_errors'] ) ); ?></pre>
                        <?php endif; ?>
                    </details>
                <?php endif; ?>
                <?php if ( ! empty( $restore_result['report'] ) ) : ?>
                    <table class="widefat striped" style="max-width:520px">
                        <thead><tr><th>Table</th><th style="text-align:right">Rows restored</th></tr></thead>
                        <tbody>
                        <?php foreach ( $restore_result['report'] as $tbl => $n ) : ?>
                            <tr>
                                <td><code>wp_<?php echo esc_html( $tbl ); ?></code></td>
                                <td style="text-align:right"><strong><?php echo (int) $n; ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                <?php if ( ! empty( $restore_result['verify'] ) ) : ?>
                    <h4 style="margin:14px 0 6px">🔍 Verification scan
                        <?php if ( ! empty( $restore_result['verify_ok'] ) ) : ?>
                            <span style="color:#16a34a">— ✅ সাইটে কোনো নতুন নম্বরের অবশিষ্টাংশ পাওয়া যায়নি</span>
                        <?php else : ?>
                            <span style="color:#b91c1c">— ⚠ এখনো কিছু row-এ নতুন নম্বর রয়ে গেছে</span>
                        <?php endif; ?>
                    </h4>
                    <p style="margin:0 0 6px;color:#555;font-size:12px">Expected after restore: <strong>OLD &gt; 0</strong> (পুরোনো নম্বর সাইটে আছে) এবং <strong>NEW = 0</strong> (নতুন নম্বরের কোনো trace নেই)।</p>
                    <table class="widefat striped" style="max-width:900px">
                        <thead>
                            <tr>
                                <th>Pair (OLD → NEW)</th>
                                <th style="text-align:right">OLD: posts</th>
                                <th style="text-align:right">OLD: postmeta</th>
                                <th style="text-align:right">OLD: options</th>
                                <th style="text-align:right">OLD: comments</th>
                                <th style="text-align:right;background:#fff7ed">NEW: total</th>
                                <th style="text-align:center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ( $restore_result['verify'] as $row ) :
                            $row_ok = ( $row['new_counts']['total'] === 0 );
                            ?>
                            <tr>
                                <td><code><?php echo esc_html( $row['old'] ); ?></code> → <code><?php echo esc_html( $row['new'] ); ?></code></td>
                                <td style="text-align:right"><?php echo (int) $row['old_counts']['posts']; ?></td>
                                <td style="text-align:right"><?php echo (int) $row['old_counts']['postmeta']; ?></td>
                                <td style="text-align:right"><?php echo (int) $row['old_counts']['options']; ?></td>
                                <td style="text-align:right"><?php echo (int) $row['old_counts']['comments']; ?></td>
                                <td style="text-align:right;background:#fff7ed"><strong style="color:<?php echo $row_ok ? '#16a34a' : '#b91c1c'; ?>"><?php echo (int) $row['new_counts']['total']; ?></strong></td>
                                <td style="text-align:center"><?php echo $row_ok ? '✅' : '⚠'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php elseif ( $done ) : ?>
            <div class="notice notice-success is-dismissible"><p>
                ✓ Action completed: <code><?php echo esc_html( $done ); ?></code>. কয়েকটি page-এ object cache থাকলে rotate হতে এক মিনিট লাগতে পারে।
            </p></div>
        <?php endif; ?>

        <div class="card" style="max-width:900px;padding:18px;border-left:4px solid #2563eb;background:#eff6ff">
            <h2 style="margin-top:0">⚡ One-click restore</h2>
            <?php if ( $snap ) : ?>
                <p>সর্বশেষ snapshot: <code><?php echo esc_html( $snap['taken_at'] ); ?></code> —
                posts <strong><?php echo (int) $snap['counts']['posts']; ?></strong>,
                postmeta <strong><?php echo (int) $snap['counts']['postmeta']; ?></strong>,
                options <strong><?php echo (int) $snap['counts']['options']; ?></strong>,
                comments <strong><?php echo (int) $snap['counts']['comments']; ?></strong> capture করা আছে।</p>
                <?php
                $pf_live = prolex_wa_restore_preflight();
                $pf_blocker = prolex_wa_preflight_has_blocker( $pf_live );
                $pf_warn = false;
                foreach ( $pf_live as $c ) { if ( empty( $c['ok'] ) && 'warning' === $c['severity'] ) { $pf_warn = true; break; } }
                ?>
                <details <?php echo $pf_blocker || $pf_warn ? 'open' : ''; ?> style="margin:10px 0 14px;padding:10px 12px;background:#fff;border-radius:6px;border:1px solid <?php echo $pf_blocker ? '#b91c1c' : ( $pf_warn ? '#d97706' : '#cbd5e1' ); ?>">
                    <summary style="cursor:pointer;font-weight:600">
                        🧪 Preflight check —
                        <?php if ( $pf_blocker ) : ?><span style="color:#b91c1c">❌ Blocker পাওয়া গেছে — restore বন্ধ</span>
                        <?php elseif ( $pf_warn ) : ?><span style="color:#b45309">⚠ Warning আছে — দেখে continue করুন</span>
                        <?php else : ?><span style="color:#16a34a">✅ সব check pass</span>
                        <?php endif; ?>
                    </summary>
                    <table class="widefat striped" style="margin-top:10px">
                        <thead><tr><th style="width:40px"></th><th>Check</th><th>Detail</th><th>Fix</th></tr></thead>
                        <tbody>
                        <?php foreach ( $pf_live as $c ) :
                            $icon = $c['ok'] ? '✅' : ( 'blocker' === $c['severity'] ? '❌' : '⚠' );
                            $color = $c['ok'] ? '#16a34a' : ( 'blocker' === $c['severity'] ? '#b91c1c' : '#b45309' );
                            ?>
                            <tr>
                                <td style="color:<?php echo $color; ?>;font-size:16px;text-align:center"><?php echo $icon; ?></td>
                                <td><strong><?php echo esc_html( $c['label'] ); ?></strong><br><small style="color:#777">[<?php echo esc_html( $c['severity'] ); ?>]</small></td>
                                <td style="font-size:12px"><?php echo esc_html( $c['detail'] ); ?></td>
                                <td style="font-size:12px;color:#555"><?php echo esc_html( $c['suggestion'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
                <form method="post" onsubmit="return confirm('<?php echo $pf_blocker ? 'Preflight-এ blocker আছে — তাও জোর করে restore চালাবেন?' : ( $pf_warn ? 'Preflight-এ warning আছে — continue করবেন?' : 'Restore চালাবেন?' ); ?>');">
                    <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                    <input type="hidden" name="epbd_wa_action" value="restore_latest">
                    <?php if ( $pf_blocker ) : ?>
                        <label style="display:inline-block;margin-right:10px;color:#b91c1c">
                            <input type="checkbox" name="epbd_wa_ack_preflight" value="1"> Acknowledge & force run anyway
                        </label>
                        <button class="button" style="background:#fee2e2;border-color:#b91c1c;color:#b91c1c">
                            ⚠ Force restore (preflight blocker present)
                        </button>
                    <?php else : ?>
                        <button class="button button-primary button-hero" style="background:#2563eb;border-color:#1d4ed8">
                            ↩ Restore previous WhatsApp
                        </button>
                        <span style="margin-left:10px;color:#555">latest snapshot ব্যবহার করে এক ক্লিকে আগের নম্বরে ফিরবে।</span>
                    <?php endif; ?>
                </form>
            <?php else : ?>
                <p style="color:#b45309;margin:0">⚠ এখনো কোনো snapshot নেই। প্রথমে নিচের <em>forward sweep</em> চালান — তখন snapshot তৈরি হবে এবং এই button দিয়ে এক ক্লিকে restore করা যাবে।</p>
                <form method="post" style="margin-top:8px">
                    <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                    <input type="hidden" name="epbd_wa_action" value="restore_latest">
                    <button class="button" disabled>↩ Restore previous WhatsApp</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card" style="max-width:900px;padding:18px">
            <h2 style="margin-top:0">🔁 Forward sweep (old → new)</h2>
            <p>সাইটের সমস্ত post/page/meta/option/comment-এ পুরনো WhatsApp নম্বরের প্রতিটি ফরম্যাট নতুন নম্বরে replace করে। চালানোর আগে snapshot save হয়, যাতে পরে hubub করলে rollback করা যায়।</p>
            <details><summary>Pair list দেখুন (<?php echo count( $pairs ); ?>টি)</summary>
                <pre style="background:#f8fafc;padding:10px;border-radius:6px;font-size:12px"><?php
                foreach ( $pairs as $from => $to ) { echo esc_html( $from . '   →   ' . $to ) . "\n"; }
                ?></pre>
            </details>
            <form method="post" onsubmit="return confirm('এটি forward sweep চালাবে এবং পুরোনো sapshot overwrite হবে। চালিয়ে যাবেন?');">
                <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                <input type="hidden" name="epbd_wa_action" value="apply">
                <p><button class="button button-primary">▶ Apply forward sweep (snapshot first)</button></p>
            </form>
        </div>

        <div class="card" style="max-width:900px;padding:18px;border-left:4px solid #16a34a">
            <h2 style="margin-top:0">↩ Rollback options</h2>
            <?php if ( $snap ) : ?>
                <p>📸 <strong>Snapshot exists.</strong> Taken at <code><?php echo esc_html( $snap['taken_at'] ); ?></code>.
                Captured rows:
                posts <strong><?php echo (int) $snap['counts']['posts']; ?></strong> ·
                postmeta <strong><?php echo (int) $snap['counts']['postmeta']; ?></strong> ·
                options <strong><?php echo (int) $snap['counts']['options']; ?></strong> ·
                comments <strong><?php echo (int) $snap['counts']['comments']; ?></strong>.</p>
                <form method="post" onsubmit="return confirm('Snapshot থেকে সব row একদম pre-sweep অবস্থায় restore হবে। চালিয়ে যাবেন?');" style="display:inline-block">
                    <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                    <input type="hidden" name="epbd_wa_action" value="rollback_snapshot">
                    <button class="button button-primary" style="background:#16a34a;border-color:#15803d">↩ Restore from snapshot (recommended)</button>
                </form>
                <form method="post" onsubmit="return confirm('Snapshot delete হবে — তারপর আর exact restore সম্ভব হবে না। নিশ্চিত?');" style="display:inline-block;margin-left:8px">
                    <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                    <input type="hidden" name="epbd_wa_action" value="clear_snapshot">
                    <button class="button">🗑 Clear snapshot</button>
                </form>
            <?php else : ?>
                <p style="color:#b45309">⚠ কোনো snapshot save নেই (যদি sweep snapshot-system যোগের আগে চলে থাকে)। সেক্ষেত্রে নিচের <em>Reverse REPLACE</em> ব্যবহার করুন — এটা new→old direction-এ একই pattern চালায়।</p>
            <?php endif; ?>

            <hr style="margin:14px 0">

            <h3>🔄 Reverse REPLACE (fallback, no snapshot needed)</h3>
            <p>সাইটের সব নতুন নম্বর আবার পুরনো নম্বরে replace করে। যদি snapshot না থাকে বা new→old সরাসরি লাগে — এটা ব্যবহার করুন। সতর্কতা: কোনো ৩য়-পক্ষ যদি নতুন নম্বরটাই অরিজিনাল হিসেবে ব্যবহার করে, সেগুলোও পরিবর্তিত হবে।</p>
            <form method="post" onsubmit="return confirm('সব নতুন নম্বর আবার পুরনো নম্বরে যাবে। চালিয়ে যাবেন?');">
                <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                <input type="hidden" name="epbd_wa_action" value="rollback_replace">
                <button class="button">↺ Run reverse REPLACE (new → old)</button>
            </form>
        </div>

        <div class="card" style="max-width:900px;padding:18px">
            <h2 style="margin-top:0">📜 Action log (last <?php echo count( $log ); ?>)</h2>
            <?php if ( ! $log ) : ?><p>কোনো action এখনো record হয়নি।</p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead><tr><th>Time</th><th>Action</th><th>User</th><th>Summary</th></tr></thead>
                    <tbody>
                    <?php foreach ( array_reverse( $log ) as $entry ) :
                        $sum = 0;
                        if ( is_array( $entry['report'] ) ) {
                            array_walk_recursive( $entry['report'], function ( $v ) use ( &$sum ) { if ( is_int( $v ) ) { $sum += $v; } } );
                        }
                        ?>
                        <tr>
                            <td><code><?php echo esc_html( $entry['ts'] ); ?></code></td>
                            <td><strong><?php echo esc_html( $entry['action'] ); ?></strong></td>
                            <td><?php echo (int) $entry['user']; ?></td>
                            <td><?php echo (int) $sum; ?> rows touched</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="margin-top:10px">
                    <form method="post" onsubmit="return confirm('Log clear করবেন?');" style="display:inline">
                        <?php wp_nonce_field( 'epbd_wa_sweep' ); ?>
                        <input type="hidden" name="epbd_wa_action" value="clear_log">
                        <button class="button button-small">Clear log</button>
                    </form>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

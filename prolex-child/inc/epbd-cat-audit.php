<?php
/**
 * EPBD Category Audit — auto-detect WooCommerce product mis-categorizations,
 * with an in-admin editor for the keyword + negative-keyword dictionary and
 * instant recalculation of suggestions (AJAX preview, no page reload).
 *
 * Admin UI:  Products → "🔍 Category Audit"
 *   Tab 1 — Report:     conflicts, per-row Move, Apply-all bulk action.
 *   Tab 2 — Dictionary: per-slug keywords + negative keywords editor with
 *                       "🔄 Preview impact" (live AJAX rescore, no save) and
 *                       "💾 Save & rescore" (persists to option + rescores).
 *
 * Dictionary persists in option `epbd_cat_audit_dict` and overrides built-in
 * defaults. "Reset to defaults" wipes the override.
 *
 * Scoring:
 *   +2 per keyword found in title, +1 per occurrence in short_desc/body.
 *   -3 per negative keyword found in title, -1 per occurrence elsewhere.
 *   Negative scores are floored to 0 per slug.
 *
 * @since prolex-child 1.6.145
 * @version 1.6.147 — CSV/JSON import + export for keyword dictionary.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const EPBD_CAT_AUDIT_OPTION = 'epbd_cat_audit_dict';

/* ----- Export: CSV / JSON download (admin_init, before any output) ----- */
add_action( 'admin_init', function () {
    if ( empty( $_GET['epbd_audit_export'] ) ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'epbd_audit_export' ) ) { return; }

    $fmt  = sanitize_key( $_GET['epbd_audit_export'] );
    $dict = epbd_cat_audit_dict();
    $stamp = gmdate( 'Ymd-His' );

    if ( $fmt === 'json' ) {
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="epbd-cat-dict-' . $stamp . '.json"' );
        echo wp_json_encode( $dict, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        exit;
    }

    if ( $fmt === 'csv' ) {
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="epbd-cat-dict-' . $stamp . '.csv"' );
        $out = fopen( 'php://output', 'w' );
        // UTF-8 BOM so Excel renders Bangla.
        fwrite( $out, "\xEF\xBB\xBF" );
        fputcsv( $out, array( 'slug', 'kind', 'term' ) );
        foreach ( $dict as $slug => $row ) {
            foreach ( (array) ( $row['keywords']  ?? array() ) as $t ) { fputcsv( $out, array( $slug, 'keyword',  $t ) ); }
            foreach ( (array) ( $row['negatives'] ?? array() ) as $t ) { fputcsv( $out, array( $slug, 'negative', $t ) ); }
        }
        fclose( $out );
        exit;
    }
} );

/**
 * Parse uploaded CSV or JSON into a dictionary structure.
 * Returns array( 'dict' => array|null, 'error' => string, 'count' => int ).
 * CSV columns: slug, kind (keyword|negative|neg|negatives|keywords), term.
 * JSON shape:  { slug: { keywords: [...], negatives: [...] }, ... }
 */
function epbd_cat_audit_parse_import( $tmp_path, $orig_name ) {
    $ext = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );
    $raw = @file_get_contents( $tmp_path );
    if ( $raw === false || $raw === '' ) { return array( 'dict' => null, 'error' => 'empty file', 'count' => 0 ); }
    // strip BOM
    if ( substr( $raw, 0, 3 ) === "\xEF\xBB\xBF" ) { $raw = substr( $raw, 3 ); }

    $dict  = array();
    $count = 0;

    if ( $ext === 'json' || ( $raw[0] === '{' || $raw[0] === '[' ) ) {
        $data = json_decode( $raw, true );
        if ( ! is_array( $data ) ) { return array( 'dict' => null, 'error' => 'invalid JSON: ' . json_last_error_msg(), 'count' => 0 ); }
        foreach ( $data as $slug => $row ) {
            $slug = sanitize_key( $slug );
            if ( ! $slug || ! is_array( $row ) ) { continue; }
            $kw  = array_values( array_filter( array_map( 'epbd_cat_audit_norm_term', (array) ( $row['keywords']  ?? array() ) ) ) );
            $neg = array_values( array_filter( array_map( 'epbd_cat_audit_norm_term', (array) ( $row['negatives'] ?? array() ) ) ) );
            $dict[ $slug ] = array( 'keywords' => $kw, 'negatives' => $neg );
            $count += count( $kw ) + count( $neg );
        }
        return array( 'dict' => $dict, 'error' => '', 'count' => $count );
    }

    // CSV
    $fh = fopen( $tmp_path, 'r' );
    if ( ! $fh ) { return array( 'dict' => null, 'error' => 'cannot read file', 'count' => 0 ); }
    $header = fgetcsv( $fh );
    if ( ! $header ) { fclose( $fh ); return array( 'dict' => null, 'error' => 'empty CSV', 'count' => 0 ); }
    // strip BOM on first cell
    $header[0] = ltrim( $header[0], "\xEF\xBB\xBF" );
    $header = array_map( function ( $h ) { return strtolower( trim( (string) $h ) ); }, $header );
    $i_slug = array_search( 'slug', $header, true );
    $i_kind = array_search( 'kind', $header, true );
    $i_term = array_search( 'term', $header, true );
    if ( $i_slug === false || $i_kind === false || $i_term === false ) {
        fclose( $fh );
        return array( 'dict' => null, 'error' => 'CSV header must be: slug,kind,term', 'count' => 0 );
    }
    while ( ( $row = fgetcsv( $fh ) ) !== false ) {
        if ( count( $row ) < 3 ) { continue; }
        $slug = sanitize_key( $row[ $i_slug ] );
        $kind = strtolower( trim( (string) $row[ $i_kind ] ) );
        $term = epbd_cat_audit_norm_term( $row[ $i_term ] );
        if ( ! $slug || ! $term ) { continue; }
        $bucket = in_array( $kind, array( 'negative', 'negatives', 'neg', '-' ), true ) ? 'negatives' : 'keywords';
        if ( ! isset( $dict[ $slug ] ) ) { $dict[ $slug ] = array( 'keywords' => array(), 'negatives' => array() ); }
        if ( ! in_array( $term, $dict[ $slug ][ $bucket ], true ) ) {
            $dict[ $slug ][ $bucket ][] = $term;
            $count++;
        }
    }
    fclose( $fh );
    return array( 'dict' => $dict, 'error' => '', 'count' => $count );
}

function epbd_cat_audit_norm_term( $s ) {
    $s = is_string( $s ) ? $s : (string) $s;
    $s = trim( $s );
    // lowercase ASCII (Bangla is unaffected by strtolower so safe)
    return strtolower( $s );
}

/**
 * Built-in default dictionary. slug => array(
 *   'keywords'  => array(...),
 *   'negatives' => array(...),
 * )
 */
function epbd_cat_audit_defaults() {
    return array(
        'theme' => array(
            'keywords' => array(
                'wordpress থিম', 'wordpress theme', 'premium theme', 'প্রিমিয়াম থিম',
                'multipurpose theme', 'block-based theme', 'block-based wordpress',
                'multipurpose wordpress', 'portfolio theme', 'magazine theme',
                'agency theme', 'business theme',
            ),
            'negatives' => array(),
        ),
        'page-builder' => array(
            'keywords' => array(
                'page builder', 'elementor', 'gutenberg block', 'block toolkit',
                'widgets', 'widget', 'addon', 'addons', 'slider builder', 'hero builder',
                'jet প্লাগইন', 'jetplugin', 'theme builder',
            ),
            'negatives' => array(
                'wordpress theme', 'wordpress থিম', 'multipurpose theme',
            ),
        ),
        'seo' => array(
            'keywords' => array(
                'seo plugin', 'seo প্লাগইন', 'rank math', 'aioseo', 'all in one seo',
                'seopress', 'schema', 'sitemap', 'local seo', 'woocommerce seo',
            ),
            'negatives' => array(),
        ),
        'performance' => array(
            'keywords' => array(
                'cache plugin', 'cache প্লাগইন', 'pagespeed', 'page speed',
                'google fonts', 'local host', 'লোকাল হোস্ট', 'speed optimization',
                'wp rocket', 'lazy load',
            ),
            'negatives' => array( 'image compression', 'webp', 'avif' ),
        ),
        'image-optimization' => array(
            'keywords' => array(
                'image optimization', 'image compression', 'কম্প্রেশন', 'webp',
                'avif', 'png/jpg', 'shortpixel', 'imagify',
            ),
            'negatives' => array(),
        ),
        'marketing' => array(
            'keywords' => array(
                'facebook pixel', 'google analytics', 'tiktok pixel', 'affiliate',
                'referral system', 'marketing প্লাগইন', 'pixel tracking',
                'conversion tracking',
            ),
            'negatives' => array(),
        ),
        'forms' => array(
            'keywords' => array(
                'form builder', 'drag-and-drop form', 'contact form', 'ফর্ম বিল্ডার',
                'wpforms', 'gravity forms', 'survey form',
            ),
            'negatives' => array(),
        ),
        'security' => array(
            'keywords' => array(
                'security plugin', 'security প্লাগইন', 'firewall', 'malware',
                'wordfence', 'two-factor', '2fa', 'login protection',
            ),
            'negatives' => array(),
        ),
        'backup-2' => array(
            'keywords' => array(
                'backup plugin', 'backup', 'migration', 'restore', 'duplicator',
                'all in one migration', 'updraft',
            ),
            'negatives' => array(),
        ),
    );
}

/**
 * Get effective dictionary (option override → defaults). Always returns
 * a slug => array('keywords'=>[], 'negatives'=>[]) map.
 */
function epbd_cat_audit_dict() {
    $saved    = get_option( EPBD_CAT_AUDIT_OPTION, array() );
    $defaults = epbd_cat_audit_defaults();
    if ( ! is_array( $saved ) || empty( $saved ) ) { return $defaults; }
    $out = array();
    // Allow saved dict to fully replace defaults, but keep defaults for any
    // slug the user hasn't touched.
    foreach ( $defaults as $slug => $def ) {
        if ( isset( $saved[ $slug ] ) && is_array( $saved[ $slug ] ) ) {
            $out[ $slug ] = array(
                'keywords'  => array_values( array_filter( (array) ( $saved[ $slug ]['keywords']  ?? array() ) ) ),
                'negatives' => array_values( array_filter( (array) ( $saved[ $slug ]['negatives'] ?? array() ) ) ),
            );
        } else {
            $out[ $slug ] = $def;
        }
    }
    return $out;
}

/**
 * Back-compat: legacy callers expect slug => keywords[].
 */
/**
 * Score a single product against every slug, using a given dictionary
 * (defaults to the saved one). Returns slug => score (sorted desc).
 */
function epbd_cat_audit_score_product( $post_id, $dict = null ) {
    if ( $dict === null ) { $dict = epbd_cat_audit_dict(); }
    $title = strtolower( wp_strip_all_tags( get_the_title( $post_id ) ) );
    $desc  = strtolower( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $post_id ) ) );
    $body  = strtolower( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
    $hay_title = $title;
    $hay_rest  = $desc . ' ' . $body;

    $scores = array();
    foreach ( $dict as $slug => $row ) {
        $s = 0;
        foreach ( (array) ( $row['keywords'] ?? array() ) as $w ) {
            $w = strtolower( trim( $w ) );
            if ( $w === '' ) { continue; }
            if ( strpos( $hay_title, $w ) !== false ) { $s += 2; }
            $s += substr_count( $hay_rest, $w );
        }
        foreach ( (array) ( $row['negatives'] ?? array() ) as $w ) {
            $w = strtolower( trim( $w ) );
            if ( $w === '' ) { continue; }
            if ( strpos( $hay_title, $w ) !== false ) { $s -= 3; }
            $s -= substr_count( $hay_rest, $w );
        }
        if ( $s < 0 ) { $s = 0; }
        $scores[ $slug ] = $s;
    }
    arsort( $scores );
    return $scores;
}

function epbd_cat_audit_build_report( $dict = null ) {
    $q = new WP_Query( array(
        'post_type'      => 'product',
        'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );
    $rows = array();
    foreach ( $q->posts as $pid ) {
        $terms   = wp_get_object_terms( $pid, 'product_cat', array( 'fields' => 'all' ) );
        $current = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->slug : '';
        $scores  = epbd_cat_audit_score_product( $pid, $dict );
        $top     = key( $scores );
        $top_s   = (int) current( $scores );
        $conflict = ( $top && $top_s > 0 && $current && $current !== $top );
        $rows[] = array(
            'id'        => $pid,
            'title'     => get_the_title( $pid ),
            'current'   => $current,
            'suggested' => $top,
            'score'     => $top_s,
            'scores'    => array_slice( $scores, 0, 3, true ),
            'conflict'  => $conflict,
            'unscored'  => ( $top_s === 0 ),
        );
    }
    usort( $rows, function( $a, $b ) {
        if ( $a['conflict'] !== $b['conflict'] ) { return $a['conflict'] ? -1 : 1; }
        return strcmp( $a['title'], $b['title'] );
    } );
    return $rows;
}

function epbd_cat_audit_apply_move( $post_id, $slug ) {
    $term = get_term_by( 'slug', $slug, 'product_cat' );
    if ( ! $term || is_wp_error( $term ) ) { return false; }
    $res = wp_set_object_terms( $post_id, array( (int) $term->term_id ), 'product_cat', false );
    if ( is_wp_error( $res ) ) { return false; }
    if ( function_exists( 'wc_delete_product_transients' ) ) {
        wc_delete_product_transients( $post_id );
    }
    return true;
}

/**
 * Parse a textarea (one keyword per line, comma-separated also OK) into
 * a clean lowercase, de-duplicated list.
 */
function epbd_cat_audit_parse_textarea( $raw ) {
    $raw = (string) wp_unslash( $raw );
    $raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
    $parts = preg_split( '/[\n,]+/', $raw );
    $out = array();
    foreach ( $parts as $p ) {
        $p = strtolower( trim( $p ) );
        if ( $p !== '' ) { $out[ $p ] = true; }
    }
    return array_keys( $out );
}

/* ----- Admin menu + page ----------------------------------------------- */
add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=product',
        'Category Audit',
        '🔍 Category Audit',
        'manage_options',
        'epbd-cat-audit',
        'epbd_cat_audit_render_page'
    );
} );

/* ----- AJAX: live preview rescore (no save) ---------------------------- */
add_action( 'wp_ajax_epbd_cat_audit_preview', function () {
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'denied', 403 ); }
    check_ajax_referer( 'epbd_cat_audit_ajax', '_ajax_nonce' );

    $dict_in = isset( $_POST['dict'] ) ? wp_unslash( $_POST['dict'] ) : '';
    $decoded = json_decode( $dict_in, true );
    if ( ! is_array( $decoded ) ) { wp_send_json_error( 'bad dict', 400 ); }

    // Sanitize incoming dict into the canonical structure.
    $defaults = epbd_cat_audit_defaults();
    $dict = array();
    foreach ( $defaults as $slug => $def ) {
        $dict[ $slug ] = array(
            'keywords'  => array_values( array_filter( array_map( 'strval', (array) ( $decoded[ $slug ]['keywords']  ?? $def['keywords']  ) ) ) ),
            'negatives' => array_values( array_filter( array_map( 'strval', (array) ( $decoded[ $slug ]['negatives'] ?? $def['negatives'] ) ) ) ),
        );
    }

    $rows      = epbd_cat_audit_build_report( $dict );
    $conflicts = array_values( array_filter( $rows, function ( $r ) { return $r['conflict']; } ) );
    $unscored  = array_values( array_filter( $rows, function ( $r ) { return $r['unscored']; } ) );

    wp_send_json_success( array(
        'total'        => count( $rows ),
        'conflict'     => count( $conflicts ),
        'unscored'     => count( $unscored ),
        'rows'         => $rows,
    ) );
} );

function epbd_cat_audit_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'denied' ); }

    $applied = 0;
    $notice  = '';
    $tab     = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'report';

    /* --- Handle: save dictionary --- */
    if ( isset( $_POST['epbd_audit_save_dict'] ) && check_admin_referer( 'epbd_audit' ) ) {
        $defaults = epbd_cat_audit_defaults();
        $kw_in  = (array) ( $_POST['epbd_audit_kw']  ?? array() );
        $neg_in = (array) ( $_POST['epbd_audit_neg'] ?? array() );
        $new = array();
        foreach ( $defaults as $slug => $def ) {
            $new[ $slug ] = array(
                'keywords'  => epbd_cat_audit_parse_textarea( $kw_in[ $slug ]  ?? '' ),
                'negatives' => epbd_cat_audit_parse_textarea( $neg_in[ $slug ] ?? '' ),
            );
        }
        update_option( EPBD_CAT_AUDIT_OPTION, $new, false );
        $notice = '✅ Dictionary সেভ হয়েছে — নিচে নতুন suggestion রিক্যালকুলেট করা হলো।';
        $tab = 'dict';
    }

    /* --- Handle: reset dictionary to defaults --- */
    if ( isset( $_POST['epbd_audit_reset_dict'] ) && check_admin_referer( 'epbd_audit' ) ) {
        delete_option( EPBD_CAT_AUDIT_OPTION );
        $notice = '✅ Dictionary ডিফল্টে রিসেট করা হয়েছে।';
        $tab = 'dict';
    }

    /* --- Handle: import CSV/JSON --- */
    if ( isset( $_POST['epbd_audit_import'] ) && check_admin_referer( 'epbd_audit' ) ) {
        $tab = 'dict';
        $file = $_FILES['epbd_audit_import_file'] ?? null;
        if ( ! $file || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
            $notice = '❌ Import: কোনো ফাইল আপলোড হয়নি।';
        } else {
            $parsed = epbd_cat_audit_parse_import( $file['tmp_name'], $file['name'] ?? '' );
            if ( ! $parsed['dict'] ) {
                $notice = '❌ Import failed: ' . esc_html( $parsed['error'] );
            } else {
                $mode    = ( $_POST['epbd_audit_import_mode'] ?? 'merge' ) === 'replace' ? 'replace' : 'merge';
                $current = epbd_cat_audit_dict();
                if ( $mode === 'replace' ) {
                    $merged = $parsed['dict'];
                } else {
                    $merged = $current;
                    foreach ( $parsed['dict'] as $slug => $row ) {
                        if ( ! isset( $merged[ $slug ] ) ) { $merged[ $slug ] = array( 'keywords' => array(), 'negatives' => array() ); }
                        foreach ( array( 'keywords', 'negatives' ) as $k ) {
                            $merged[ $slug ][ $k ] = array_values( array_unique( array_merge(
                                (array) ( $merged[ $slug ][ $k ] ?? array() ),
                                (array) ( $row[ $k ] ?? array() )
                            ) ) );
                        }
                    }
                }
                update_option( EPBD_CAT_AUDIT_OPTION, $merged, false );
                $notice = sprintf(
                    '✅ Import সফল — %d term (%s mode) লোড হলো। নিচে রিক্যালকুলেট রেজাল্ট।',
                    (int) $parsed['count'],
                    esc_html( $mode )
                );
            }
        }
    }

    /* --- Handle: single move --- */
    if ( isset( $_POST['epbd_audit_move'], $_POST['epbd_audit_post'], $_POST['epbd_audit_to'] )
         && check_admin_referer( 'epbd_audit' ) ) {
        $pid = (int) $_POST['epbd_audit_post'];
        $to  = sanitize_key( $_POST['epbd_audit_to'] );
        if ( epbd_cat_audit_apply_move( $pid, $to ) ) {
            $notice = sprintf( '✅ #%d → <code>%s</code>', $pid, esc_html( $to ) );
        } else {
            $notice = '❌ Move failed (term not found?)';
        }
    }

    /* --- Handle: apply all suggested moves --- */
    if ( isset( $_POST['epbd_audit_apply_all'] ) && check_admin_referer( 'epbd_audit' ) ) {
        foreach ( epbd_cat_audit_build_report() as $row ) {
            if ( $row['conflict'] && epbd_cat_audit_apply_move( $row['id'], $row['suggested'] ) ) {
                $applied++;
            }
        }
        $notice = sprintf( '✅ %d product(s) moved.', $applied );
        $tids = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ) );
        if ( ! is_wp_error( $tids ) && $tids ) {
            wp_update_term_count_now( $tids, 'product_cat' );
        }
        delete_transient( 'wc_term_counts' );
    }

    $dict      = epbd_cat_audit_dict();
    $rows      = epbd_cat_audit_build_report( $dict );
    $conflicts = array_filter( $rows, function ( $r ) { return $r['conflict']; } );
    $unscored  = array_filter( $rows, function ( $r ) { return $r['unscored']; } );

    $base_url   = admin_url( 'edit.php?post_type=product&page=epbd-cat-audit' );
    $ajax_nonce = wp_create_nonce( 'epbd_cat_audit_ajax' );
    ?>
    <div class="wrap">
        <h1>🔍 Category Audit</h1>

        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url( $base_url ); ?>" class="nav-tab <?php echo $tab === 'report' ? 'nav-tab-active' : ''; ?>">📋 Report</a>
            <a href="<?php echo esc_url( add_query_arg( 'tab', 'dict', $base_url ) ); ?>" class="nav-tab <?php echo $tab === 'dict' ? 'nav-tab-active' : ''; ?>">📝 Dictionary editor</a>
        </h2>

        <?php if ( $notice ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo $notice; ?></p></div>
        <?php endif; ?>

        <p id="epbd-summary">
            <strong>মোট:</strong> <?php echo count( $rows ); ?> ·
            <strong style="color:#b32d2e">⚠️ Conflict:</strong> <span id="epbd-conflict-count"><?php echo count( $conflicts ); ?></span> ·
            <strong style="color:#996600">❓ Unscored:</strong> <span id="epbd-unscored-count"><?php echo count( $unscored ); ?></span>
        </p>

        <?php if ( $tab === 'dict' ) : ?>

            <form method="post" id="epbd-dict-form">
                <?php wp_nonce_field( 'epbd_audit' ); ?>
                <p>প্রতিটি ক্যাটাগরির জন্য <strong>Keywords</strong> (+score বাড়ায়) আর <strong>Negative keywords</strong> (-score কমায়) এক লাইনে একটা করে লিখুন। <em>💾 Save</em> ক্লিক করলে সেভ হয়ে রিক্যালকুলেট হবে। <em>🔄 Preview impact</em> দিলে সেভ না করেই নিচে instant রেজাল্ট আসবে।</p>

                <table class="wp-list-table widefat striped" style="margin-top:8px">
                    <thead><tr>
                        <th style="width:140px">Slug</th>
                        <th>Keywords (+score)</th>
                        <th>Negative keywords (-score)</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $dict as $slug => $row ) : ?>
                        <tr>
                            <td><code><?php echo esc_html( $slug ); ?></code></td>
                            <td>
                                <textarea name="epbd_audit_kw[<?php echo esc_attr( $slug ); ?>]"
                                          data-slug="<?php echo esc_attr( $slug ); ?>" data-kind="keywords"
                                          rows="6" style="width:100%;font-family:monospace;font-size:12px"
                                          class="epbd-dict-ta"><?php echo esc_textarea( implode( "\n", $row['keywords'] ) ); ?></textarea>
                            </td>
                            <td>
                                <textarea name="epbd_audit_neg[<?php echo esc_attr( $slug ); ?>]"
                                          data-slug="<?php echo esc_attr( $slug ); ?>" data-kind="negatives"
                                          rows="6" style="width:100%;font-family:monospace;font-size:12px;background:#fff5f5"
                                          class="epbd-dict-ta"><?php echo esc_textarea( implode( "\n", $row['negatives'] ) ); ?></textarea>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <p style="margin-top:14px">
                    <button type="submit" name="epbd_audit_save_dict" class="button button-primary">💾 Save & rescore</button>
                    <button type="button" id="epbd-preview-btn" class="button">🔄 Preview impact (no save)</button>
                    <button type="submit" name="epbd_audit_reset_dict" class="button button-link-delete"
                            onclick="return confirm('Dictionary ডিফল্টে রিসেট করব?');">↺ Reset to defaults</button>
                    <span id="epbd-preview-status" style="margin-left:10px;color:#646970"></span>
                </p>
            </form>

            <h2 style="margin-top:24px">📦 Import / Export dictionary</h2>
            <div style="display:flex;flex-wrap:wrap;gap:24px;background:#fff;border:1px solid #c3c4c7;padding:14px 16px;border-radius:4px">
                <div style="flex:1;min-width:260px">
                    <h3 style="margin-top:0">⬇️ Export (saved dict)</h3>
                    <p style="color:#646970">CSV format: <code>slug,kind,term</code> (kind = keyword | negative). JSON format: full nested structure.</p>
                    <p>
                        <a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'epbd_audit_export', 'csv',  $base_url ), 'epbd_audit_export' ) ); ?>">⬇️ Download CSV</a>
                        <a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'epbd_audit_export', 'json', $base_url ), 'epbd_audit_export' ) ); ?>">⬇️ Download JSON</a>
                    </p>
                </div>
                <div style="flex:1;min-width:260px">
                    <h3 style="margin-top:0">⬆️ Import (.csv / .json)</h3>
                    <form method="post" enctype="multipart/form-data">
                        <?php wp_nonce_field( 'epbd_audit' ); ?>
                        <p><input type="file" name="epbd_audit_import_file" accept=".csv,.json,text/csv,application/json" required></p>
                        <p>
                            <label style="margin-right:14px"><input type="radio" name="epbd_audit_import_mode" value="merge" checked> Merge (add to existing)</label>
                            <label><input type="radio" name="epbd_audit_import_mode" value="replace"> Replace (overwrite per slug)</label>
                        </p>
                        <p>
                            <button type="submit" name="epbd_audit_import" class="button button-primary"
                                    onclick="return confirm('Import করে dictionary আপডেট করব?');">⬆️ Import & rescore</button>
                            <span style="color:#646970;margin-left:8px">CSV header must be: <code>slug,kind,term</code></span>
                        </p>
                    </form>
                </div>
            </div>

            <h2 style="margin-top:24px">📊 Live preview <small style="font-weight:normal;color:#646970">(saved dict)</small></h2>

        <?php else : ?>

            <p>প্রতিটা product-এর title (×2 weight) + short_description + body স্ক্যান করে keyword scoring + negative keyword penalty দিয়ে suggest করা ক্যাটাগরি বের করা হয়। Dictionary edit করতে উপরের <em>📝 Dictionary editor</em> ট্যাবে যান।</p>

            <?php if ( $conflicts ) : ?>
                <form method="post" style="margin:12px 0">
                    <?php wp_nonce_field( 'epbd_audit' ); ?>
                    <button type="submit" name="epbd_audit_apply_all" class="button button-primary"
                        onclick="return confirm('<?php echo (int) count( $conflicts ); ?>টা প্রোডাক্ট suggested ক্যাটাগরিতে move করব?');">
                        🚀 Apply all <?php echo (int) count( $conflicts ); ?> suggested moves
                    </button>
                </form>
            <?php endif; ?>

        <?php endif; ?>

        <table class="wp-list-table widefat striped" id="epbd-audit-table">
            <thead><tr>
                <th>Status</th>
                <th>Product</th>
                <th>Current</th>
                <th>Suggested (top 3 by score)</th>
                <th>Action</th>
            </tr></thead>
            <tbody id="epbd-audit-tbody">
            <?php foreach ( $rows as $r ) : ?>
                <tr>
                    <td>
                        <?php if ( $r['conflict'] ) : ?>
                            <span style="color:#b32d2e;font-weight:600">⚠️ Conflict</span>
                        <?php elseif ( $r['unscored'] ) : ?>
                            <span style="color:#996600">❓ No keywords</span>
                        <?php else : ?>
                            <span style="color:#1e7d34">✅ OK</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><a href="<?php echo esc_url( get_edit_post_link( $r['id'] ) ); ?>" target="_blank"><?php echo esc_html( $r['title'] ); ?></a></strong>
                        <div style="color:#646970;font-size:12px">#<?php echo (int) $r['id']; ?></div>
                    </td>
                    <td><code><?php echo esc_html( $r['current'] ?: '(none)' ); ?></code></td>
                    <td>
                        <?php foreach ( $r['scores'] as $s => $sc ) :
                            $is_top = ( $s === $r['suggested'] );
                            $is_cur = ( $s === $r['current'] ); ?>
                            <code style="display:inline-block;margin:0 6px 2px 0;padding:2px 6px;border-radius:3px;<?php
                                if ( $is_top && $r['conflict'] ) echo 'background:#d63638;color:#fff;font-weight:600';
                                elseif ( $is_cur ) echo 'background:#dcdcde';
                                else echo 'background:#f0f0f1';
                            ?>"><?php echo esc_html( $s ); ?>:<?php echo (int) $sc; ?></code>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <?php if ( $r['conflict'] && $tab === 'report' ) : ?>
                            <form method="post" style="display:inline">
                                <?php wp_nonce_field( 'epbd_audit' ); ?>
                                <input type="hidden" name="epbd_audit_post" value="<?php echo (int) $r['id']; ?>">
                                <input type="hidden" name="epbd_audit_to"   value="<?php echo esc_attr( $r['suggested'] ); ?>">
                                <button type="submit" name="epbd_audit_move" class="button button-small button-primary">
                                    Move → <?php echo esc_html( $r['suggested'] ); ?>
                                </button>
                            </form>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ( $tab === 'dict' ) : ?>
    <script>
    (function(){
        var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
        var nonce   = <?php echo wp_json_encode( $ajax_nonce ); ?>;
        var btn     = document.getElementById('epbd-preview-btn');
        var status  = document.getElementById('epbd-preview-status');
        var tbody   = document.getElementById('epbd-audit-tbody');
        var cConf   = document.getElementById('epbd-conflict-count');
        var cUns    = document.getElementById('epbd-unscored-count');

        function gather(){
            var dict = {};
            document.querySelectorAll('.epbd-dict-ta').forEach(function(ta){
                var slug = ta.dataset.slug, kind = ta.dataset.kind;
                if (!dict[slug]) dict[slug] = {keywords: [], negatives: []};
                dict[slug][kind] = ta.value.split(/[\n,]+/).map(function(s){return s.trim().toLowerCase();}).filter(Boolean);
            });
            return dict;
        }

        function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});}

        function render(rows){
            var html = '';
            rows.forEach(function(r){
                var status = r.conflict
                    ? '<span style="color:#b32d2e;font-weight:600">⚠️ Conflict</span>'
                    : r.unscored
                        ? '<span style="color:#996600">❓ No keywords</span>'
                        : '<span style="color:#1e7d34">✅ OK</span>';
                var scores = '';
                Object.keys(r.scores).forEach(function(s){
                    var isTop = s === r.suggested;
                    var isCur = s === r.current;
                    var bg = isTop && r.conflict ? 'background:#d63638;color:#fff;font-weight:600'
                          : isCur ? 'background:#dcdcde' : 'background:#f0f0f1';
                    scores += '<code style="display:inline-block;margin:0 6px 2px 0;padding:2px 6px;border-radius:3px;'+bg+'">'+esc(s)+':'+r.scores[s]+'</code>';
                });
                html += '<tr><td>'+status+'</td>'
                    + '<td><strong>'+esc(r.title)+'</strong><div style="color:#646970;font-size:12px">#'+r.id+'</div></td>'
                    + '<td><code>'+esc(r.current||'(none)')+'</code></td>'
                    + '<td>'+scores+'</td>'
                    + '<td>—</td></tr>';
            });
            tbody.innerHTML = html;
        }

        btn.addEventListener('click', function(){
            status.textContent = '⏳ scoring…';
            var fd = new FormData();
            fd.append('action', 'epbd_cat_audit_preview');
            fd.append('_ajax_nonce', nonce);
            fd.append('dict', JSON.stringify(gather()));
            fetch(ajaxUrl, {method:'POST', credentials:'same-origin', body: fd})
                .then(function(r){return r.json();})
                .then(function(j){
                    if (!j || !j.success) { status.textContent = '❌ ' + (j && j.data ? j.data : 'error'); return; }
                    cConf.textContent = j.data.conflict;
                    cUns.textContent  = j.data.unscored;
                    render(j.data.rows);
                    status.textContent = '✅ preview updated (not saved)';
                })
                .catch(function(e){ status.textContent = '❌ ' + e.message; });
        });
    })();
    </script>
    <?php endif; ?>
    <?php
}

<?php
/**
 * EPBD — Product Short-Description Audit admin page.
 *
 * Products → "Short Desc Audit" submenu. যেসব WooCommerce product-এর
 * post_excerpt (short description) খালি, সেগুলোর list দেখায় এবং
 * admin চাইলে CSV হিসেবে download করতে পারেন। Search/filter সহ:
 * product name, SKU, modified date range।
 *
 * No hardcoded data — সব live DB থেকে আসে।
 *
 * @package ProlexChild
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'epbd_product_audit_parse_filters' ) ) {
    /**
     * Read & sanitize filter inputs from $_GET.
     * Returns ['name'=>str,'sku'=>str,'from'=>str,'to'=>str] — empty string when unset/invalid.
     */
    function epbd_product_audit_parse_filters() {
        $name = isset( $_GET['epbd_q'] )    ? sanitize_text_field( wp_unslash( $_GET['epbd_q'] ) )    : '';
        $sku  = isset( $_GET['epbd_sku'] )  ? sanitize_text_field( wp_unslash( $_GET['epbd_sku'] ) )  : '';
        $from = isset( $_GET['epbd_from'] ) ? sanitize_text_field( wp_unslash( $_GET['epbd_from'] ) ) : '';
        $to   = isset( $_GET['epbd_to'] )   ? sanitize_text_field( wp_unslash( $_GET['epbd_to'] ) )   : '';
        // Validate YYYY-MM-DD.
        $valid = function( $d ) {
            if ( $d === '' ) return '';
            $t = DateTime::createFromFormat( 'Y-m-d', $d );
            return ( $t && $t->format( 'Y-m-d' ) === $d ) ? $d : '';
        };
        return array(
            'name' => $name,
            'sku'  => $sku,
            'from' => $valid( $from ),
            'to'   => $valid( $to ),
        );
    }
}

if ( ! function_exists( 'epbd_product_audit_get_empty' ) ) {
    /**
     * Returns matching product rows (empty short description) with optional
     * filters + pagination.
     *
     * @param array $filters ['name','sku','from','to']
     * @param array $page    ['per_page'=>int,'paged'=>int]  0 / -1 = no limit
     * @return array ['rows'=>array, 'total'=>int]
     */
    function epbd_product_audit_get_empty( $filters = array(), $page = array() ) {
        if ( ! post_type_exists( 'product' ) ) {
            return array( 'rows' => array(), 'total' => 0 );
        }
        global $wpdb;

        $filters = wp_parse_args( $filters, array( 'name' => '', 'sku' => '', 'from' => '', 'to' => '' ) );
        $page    = wp_parse_args( $page, array( 'per_page' => 0, 'paged' => 1 ) );

        $where  = "p.post_type = 'product'
                   AND p.post_status IN ('publish','draft','pending','private')
                   AND ( p.post_excerpt IS NULL OR TRIM(p.post_excerpt) = '' )";
        $params = array();

        if ( $filters['name'] !== '' ) {
            $like     = '%' . $wpdb->esc_like( $filters['name'] ) . '%';
            $where   .= ' AND p.post_title LIKE %s';
            $params[] = $like;
        }
        if ( $filters['from'] !== '' ) {
            $where   .= ' AND p.post_modified >= %s';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if ( $filters['to'] !== '' ) {
            $where   .= ' AND p.post_modified <= %s';
            $params[] = $filters['to'] . ' 23:59:59';
        }

        $sku_join = '';
        if ( $filters['sku'] !== '' ) {
            $sku_join = " INNER JOIN {$wpdb->postmeta} sku
                          ON sku.post_id = p.ID AND sku.meta_key = '_sku' ";
            $where   .= ' AND sku.meta_value LIKE %s';
            $params[] = '%' . $wpdb->esc_like( $filters['sku'] ) . '%';
        }

        $base_from = " FROM {$wpdb->posts} p {$sku_join} WHERE {$where} ";

        // Count total first (for pager).
        $count_sql = "SELECT COUNT(*) " . $base_from;
        if ( ! empty( $params ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $count_sql = $wpdb->prepare( $count_sql, $params );
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $total = (int) $wpdb->get_var( $count_sql );

        $sql = "SELECT p.ID, p.post_title, p.post_modified"
             . $base_from
             . " ORDER BY p.post_title ASC";

        $per_page = (int) $page['per_page'];
        $paged    = max( 1, (int) $page['paged'] );
        $sql_params = $params;
        if ( $per_page > 0 ) {
            $offset = ( $paged - 1 ) * $per_page;
            $sql   .= ' LIMIT %d OFFSET %d';
            $sql_params[] = $per_page;
            $sql_params[] = $offset;
        }
        if ( ! empty( $sql_params ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $sql = $wpdb->prepare( $sql, $sql_params );
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results( $sql );

        $out = array();
        if ( is_array( $rows ) ) {
            foreach ( $rows as $r ) {
                $sku = get_post_meta( $r->ID, '_sku', true );
                $out[] = array(
                    'id'       => (int) $r->ID,
                    'title'    => (string) $r->post_title,
                    'sku'      => (string) $sku,
                    'url'      => (string) get_permalink( $r->ID ),
                    'edit'     => (string) get_edit_post_link( $r->ID, 'raw' ),
                    'modified' => (string) $r->post_modified,
                );
            }
        }
        return array( 'rows' => $out, 'total' => $total );
    }
}

if ( ! function_exists( 'epbd_product_audit_menu' ) ) {
    function epbd_product_audit_menu() {
        if ( ! post_type_exists( 'product' ) ) return;
        add_submenu_page(
            'edit.php?post_type=product',
            __( 'Short Desc Audit', 'prolex-child' ),
            __( 'Short Desc Audit', 'prolex-child' ),
            'manage_woocommerce',
            'epbd-product-audit',
            'epbd_product_audit_render'
        );
    }
    add_action( 'admin_menu', 'epbd_product_audit_menu', 30 );
}

if ( ! function_exists( 'epbd_product_audit_render' ) ) {
    function epbd_product_audit_render() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'prolex-child' ) );
        }
        $filters    = epbd_product_audit_parse_filters();
        $has_filter = ( $filters['name'] !== '' || $filters['sku'] !== '' || $filters['from'] !== '' || $filters['to'] !== '' );

        $allowed_pp = array( 25, 50, 100, 200 );
        $per_page   = isset( $_GET['epbd_pp'] ) ? (int) $_GET['epbd_pp'] : 25;
        if ( ! in_array( $per_page, $allowed_pp, true ) ) $per_page = 25;
        $paged      = isset( $_GET['epbd_paged'] ) ? max( 1, (int) $_GET['epbd_paged'] ) : 1;

        $result      = epbd_product_audit_get_empty( $filters, array( 'per_page' => $per_page, 'paged' => $paged ) );
        $rows        = $result['rows'];
        $total       = (int) $result['total'];
        $count       = count( $rows );
        $total_pages = max( 1, (int) ceil( $total / $per_page ) );
        if ( $paged > $total_pages ) $paged = $total_pages;
        $first_idx   = $total === 0 ? 0 : ( ( $paged - 1 ) * $per_page + 1 );
        $last_idx    = $first_idx + $count - ( $count > 0 ? 1 : 0 );

        $csv_args = array(
            'post_type'          => 'product',
            'page'               => 'epbd-product-audit',
            'epbd_audit_export'  => 'csv',
            'epbd_q'             => $filters['name'],
            'epbd_sku'           => $filters['sku'],
            'epbd_from'          => $filters['from'],
            'epbd_to'            => $filters['to'],
        );
        $csv_url = wp_nonce_url(
            add_query_arg( $csv_args, admin_url( 'edit.php' ) ),
            'epbd_audit_export'
        );
        $reset_url = admin_url( 'edit.php?post_type=product&page=epbd-product-audit' );

        $base_args = array(
            'post_type' => 'product',
            'page'      => 'epbd-product-audit',
            'epbd_q'    => $filters['name'],
            'epbd_sku'  => $filters['sku'],
            'epbd_from' => $filters['from'],
            'epbd_to'   => $filters['to'],
            'epbd_pp'   => $per_page,
        );
        $page_link = function( $n ) use ( $base_args ) {
            return esc_url( add_query_arg( array_merge( $base_args, array( 'epbd_paged' => (int) $n ) ), admin_url( 'edit.php' ) ) );
        };
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Product Short Description Audit', 'prolex-child' ); ?></h1>

            <form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" style="background:#fff;padding:12px 16px;border:1px solid #c3c4c7;border-radius:4px;margin:12px 0;">
                <input type="hidden" name="post_type" value="product">
                <input type="hidden" name="page" value="epbd-product-audit">
                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
                    <div>
                        <label for="epbd_q" style="display:block;font-weight:600;margin-bottom:4px;">
                            <?php esc_html_e( 'Product name', 'prolex-child' ); ?>
                        </label>
                        <input type="search" id="epbd_q" name="epbd_q" value="<?php echo esc_attr( $filters['name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Hurst', 'prolex-child' ); ?>" class="regular-text">
                    </div>
                    <div>
                        <label for="epbd_sku" style="display:block;font-weight:600;margin-bottom:4px;">
                            <?php esc_html_e( 'SKU', 'prolex-child' ); ?>
                        </label>
                        <input type="search" id="epbd_sku" name="epbd_sku" value="<?php echo esc_attr( $filters['sku'] ); ?>" placeholder="SKU" class="regular-text">
                    </div>
                    <div>
                        <label for="epbd_from" style="display:block;font-weight:600;margin-bottom:4px;">
                            <?php esc_html_e( 'Modified from', 'prolex-child' ); ?>
                        </label>
                        <input type="date" id="epbd_from" name="epbd_from" value="<?php echo esc_attr( $filters['from'] ); ?>">
                    </div>
                    <div>
                        <label for="epbd_to" style="display:block;font-weight:600;margin-bottom:4px;">
                            <?php esc_html_e( 'Modified to', 'prolex-child' ); ?>
                        </label>
                        <input type="date" id="epbd_to" name="epbd_to" value="<?php echo esc_attr( $filters['to'] ); ?>">
                    </div>
                    <div>
                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'prolex-child' ); ?></button>
                        <?php if ( $has_filter ) : ?>
                            <a href="<?php echo esc_url( $reset_url ); ?>" class="button"><?php esc_html_e( 'Reset', 'prolex-child' ); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>

            <p>
                <?php
                if ( $total > 0 ) {
                    printf(
                        /* translators: 1: first, 2: last, 3: total */
                        esc_html__( 'Showing %1$d–%2$d of %3$d products with empty short description.', 'prolex-child' ),
                        (int) $first_idx, (int) $last_idx, (int) $total
                    );
                } else {
                    esc_html_e( '0 products match.', 'prolex-child' );
                }
                ?>
                &nbsp;
                <a href="<?php echo esc_url( $csv_url ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Download CSV', 'prolex-child' ); ?>
                </a>
                &nbsp;
                <label style="margin-left:8px;">
                    <?php esc_html_e( 'Per page:', 'prolex-child' ); ?>
                    <select onchange="window.location.href=this.value;">
                        <?php foreach ( $allowed_pp as $pp ) :
                            $url = add_query_arg( array_merge( $base_args, array( 'epbd_pp' => $pp, 'epbd_paged' => 1 ) ), admin_url( 'edit.php' ) ); ?>
                            <option value="<?php echo esc_url( $url ); ?>" <?php selected( $per_page, $pp ); ?>><?php echo (int) $pp; ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </p>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php esc_html_e( 'ID', 'prolex-child' ); ?></th>
                        <th><?php esc_html_e( 'Product', 'prolex-child' ); ?></th>
                        <th><?php esc_html_e( 'SKU', 'prolex-child' ); ?></th>
                        <th><?php esc_html_e( 'Modified', 'prolex-child' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'prolex-child' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( $count === 0 ) : ?>
                    <tr><td colspan="6">
                        <?php echo $has_filter
                            ? esc_html__( 'No products match the current filter.', 'prolex-child' )
                            : esc_html__( '🎉 All products have a short description.', 'prolex-child' ); ?>
                    </td></tr>
                <?php else : $i = 1; foreach ( $rows as $r ) : ?>
                    <tr>
                        <td><?php echo (int) $i++; ?></td>
                        <td><?php echo (int) $r['id']; ?></td>
                        <td>
                            <strong><?php echo esc_html( $r['title'] ); ?></strong><br>
                            <a href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r['url'] ); ?></a>
                        </td>
                        <td><?php echo esc_html( $r['sku'] ); ?></td>
                        <td><?php echo esc_html( $r['modified'] ); ?></td>
                        <td>
                            <?php if ( $r['edit'] ) : ?>
                                <a href="<?php echo esc_url( $r['edit'] ); ?>" class="button button-small">
                                    <?php esc_html_e( 'Edit', 'prolex-child' ); ?>
                                </a>
                            <?php endif; ?>
                            <button type="button" class="button button-small button-primary epbd-audit-preview"
                                    data-id="<?php echo (int) $r['id']; ?>"
                                    data-title="<?php echo esc_attr( $r['title'] ); ?>">
                                <?php esc_html_e( 'Preview', 'prolex-child' ); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

            <?php if ( $total_pages > 1 ) : ?>
                <div class="tablenav" style="margin-top:12px;">
                    <div class="tablenav-pages">
                        <span class="displaying-num">
                            <?php printf( esc_html__( '%d items', 'prolex-child' ), (int) $total ); ?>
                        </span>
                        <span class="pagination-links">
                            <?php if ( $paged > 1 ) : ?>
                                <a class="first-page button" href="<?php echo $page_link( 1 ); ?>">&laquo;</a>
                                <a class="prev-page button" href="<?php echo $page_link( $paged - 1 ); ?>">&lsaquo;</a>
                            <?php else : ?>
                                <span class="button disabled">&laquo;</span>
                                <span class="button disabled">&lsaquo;</span>
                            <?php endif; ?>
                            <span class="paging-input" style="margin:0 6px;">
                                <?php printf( esc_html__( 'Page %1$d of %2$d', 'prolex-child' ), (int) $paged, (int) $total_pages ); ?>
                            </span>
                            <?php if ( $paged < $total_pages ) : ?>
                                <a class="next-page button" href="<?php echo $page_link( $paged + 1 ); ?>">&rsaquo;</a>
                                <a class="last-page button" href="<?php echo $page_link( $total_pages ); ?>">&raquo;</a>
                            <?php else : ?>
                                <span class="button disabled">&rsaquo;</span>
                                <span class="button disabled">&raquo;</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Preview / Save modal -->
        <div id="epbd-audit-modal" style="display:none;position:fixed;inset:0;z-index:100050;background:rgba(0,0,0,0.55);align-items:center;justify-content:center;">
            <div style="background:#fff;max-width:680px;width:92%;border-radius:6px;box-shadow:0 10px 40px rgba(0,0,0,.25);">
                <div style="padding:14px 18px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
                    <h2 id="epbd-audit-modal-title" style="margin:0;font-size:16px;"><?php esc_html_e( 'Preview short description', 'prolex-child' ); ?></h2>
                    <button type="button" class="button-link epbd-audit-close" aria-label="Close" style="font-size:20px;line-height:1;">&times;</button>
                </div>
                <div style="padding:16px 18px;">
                    <p id="epbd-audit-modal-product" style="margin:0 0 8px;color:#555;"></p>
                    <p style="margin:0 0 6px;font-weight:600;"><?php esc_html_e( 'Generated short description (editable):', 'prolex-child' ); ?></p>
                    <textarea id="epbd-audit-modal-text" rows="6" style="width:100%;font-family:inherit;" placeholder="<?php esc_attr_e( 'Loading…', 'prolex-child' ); ?>"></textarea>
                    <p id="epbd-audit-modal-msg" style="margin:8px 0 0;min-height:1.4em;color:#b32d2e;"></p>
                </div>
                <div style="padding:12px 18px;border-top:1px solid #e5e7eb;text-align:right;">
                    <button type="button" class="button epbd-audit-close"><?php esc_html_e( 'Cancel', 'prolex-child' ); ?></button>
                    <button type="button" class="button button-primary" id="epbd-audit-modal-save"><?php esc_html_e( 'Save to product', 'prolex-child' ); ?></button>
                </div>
            </div>
        </div>

        <?php
        $audit_js_data = array(
            'ajax'   => admin_url( 'admin-ajax.php' ),
            'nonce'  => wp_create_nonce( 'epbd_audit_modal' ),
            'i18n'   => array(
                'loading'   => __( 'Loading…', 'prolex-child' ),
                'saving'    => __( 'Saving…', 'prolex-child' ),
                'saved'     => __( 'Saved ✓ — refreshing list…', 'prolex-child' ),
                'empty'     => __( 'Please enter some text before saving.', 'prolex-child' ),
                'gen_fail'  => __( 'Could not generate a preview.', 'prolex-child' ),
                'save_fail' => __( 'Save failed.', 'prolex-child' ),
            ),
        );
        ?>
        <script>
        (function(){
            var D = <?php echo wp_json_encode( $audit_js_data ); ?>;
            var modal = document.getElementById('epbd-audit-modal');
            var msg   = document.getElementById('epbd-audit-modal-msg');
            var ta    = document.getElementById('epbd-audit-modal-text');
            var titleEl = document.getElementById('epbd-audit-modal-product');
            var saveBtn = document.getElementById('epbd-audit-modal-save');
            var currentId = 0;

            function show(){ modal.style.display='flex'; }
            function hide(){ modal.style.display='none'; msg.textContent=''; ta.value=''; currentId=0; }

            function post(action, payload){
                var body = new FormData();
                body.append('action', action);
                body.append('_ajax_nonce', D.nonce);
                Object.keys(payload).forEach(function(k){ body.append(k, payload[k]); });
                return fetch(D.ajax, { method:'POST', credentials:'same-origin', body: body })
                    .then(function(r){ return r.json(); });
            }

            document.querySelectorAll('.epbd-audit-preview').forEach(function(btn){
                btn.addEventListener('click', function(){
                    currentId = parseInt(btn.getAttribute('data-id'), 10) || 0;
                    titleEl.textContent = btn.getAttribute('data-title') || ('#' + currentId);
                    ta.value = ''; msg.style.color='#b32d2e'; msg.textContent = D.i18n.loading;
                    show();
                    post('epbd_audit_generate', { product_id: currentId }).then(function(res){
                        if (res && res.success) {
                            ta.value = res.data.text || '';
                            msg.textContent = '';
                        } else {
                            msg.textContent = (res && res.data && res.data.message) || D.i18n.gen_fail;
                        }
                    }).catch(function(){ msg.textContent = D.i18n.gen_fail; });
                });
            });

            document.querySelectorAll('.epbd-audit-close').forEach(function(b){
                b.addEventListener('click', hide);
            });
            modal.addEventListener('click', function(e){ if (e.target === modal) hide(); });
            document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && modal.style.display==='flex') hide(); });

            saveBtn.addEventListener('click', function(){
                var text = ta.value.trim();
                if (!text) { msg.style.color='#b32d2e'; msg.textContent = D.i18n.empty; return; }
                if (!currentId) return;
                saveBtn.disabled = true; msg.style.color='#555'; msg.textContent = D.i18n.saving;
                post('epbd_audit_save', { product_id: currentId, text: text }).then(function(res){
                    saveBtn.disabled = false;
                    if (res && res.success) {
                        msg.style.color='#1a7f37'; msg.textContent = D.i18n.saved;
                        setTimeout(function(){ window.location.reload(); }, 700);
                    } else {
                        msg.style.color='#b32d2e';
                        msg.textContent = (res && res.data && res.data.message) || D.i18n.save_fail;
                    }
                }).catch(function(){
                    saveBtn.disabled = false;
                    msg.style.color='#b32d2e'; msg.textContent = D.i18n.save_fail;
                });
            });
        })();
        </script>
        <?php
    }
}

if ( ! function_exists( 'epbd_product_audit_export' ) ) {
    function epbd_product_audit_export() {
        if ( ! isset( $_GET['page'], $_GET['epbd_audit_export'] ) ) return;
        if ( $_GET['page'] !== 'epbd-product-audit' ) return;
        if ( $_GET['epbd_audit_export'] !== 'csv' ) return;
        if ( ! current_user_can( 'manage_woocommerce' ) ) return;
        check_admin_referer( 'epbd_audit_export' );

        $filters = epbd_product_audit_parse_filters();
        // CSV exports the full filtered set, not just the current page.
        $result  = epbd_product_audit_get_empty( $filters, array( 'per_page' => 0 ) );
        $rows    = $result['rows'];

        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="product-short-desc-audit-' . gmdate( 'Ymd-His' ) . '.csv"' );

        $out = fopen( 'php://output', 'w' );
        // BOM for Excel UTF-8.
        fwrite( $out, "\xEF\xBB\xBF" );
        fputcsv( $out, array( 'ID', 'Title', 'SKU', 'URL', 'Edit URL', 'Modified' ) );
        foreach ( $rows as $r ) {
            fputcsv( $out, array(
                $r['id'],
                $r['title'],
                $r['sku'],
                $r['url'],
                $r['edit'],
                $r['modified'],
            ) );
        }
        fclose( $out );
        exit;
    }
    add_action( 'admin_init', 'epbd_product_audit_export' );
}

if ( ! function_exists( 'epbd_product_audit_generate_text' ) ) {
    /**
     * Build a plain-text preview of the auto-generated short description.
     * Uses the same source as the live fallback filter.
     */
    function epbd_product_audit_generate_text( $product_id ) {
        $product_id = (int) $product_id;
        if ( $product_id <= 0 ) return '';
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
        if ( ! $product ) return '';
        if ( function_exists( 'epbd_short_desc_autofallback' ) ) {
            $html = epbd_short_desc_autofallback( '', $product );
        } else {
            $html = (string) $product->get_description();
        }
        // Strip wpautop / tags → editable plain text.
        $text = wp_strip_all_tags( (string) $html, true );
        $text = preg_replace( '/\s+/u', ' ', $text );
        return trim( (string) $text );
    }
}

if ( ! function_exists( 'epbd_product_audit_ajax_generate' ) ) {
    function epbd_product_audit_ajax_generate() {
        check_ajax_referer( 'epbd_audit_modal' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prolex-child' ) ), 403 );
        }
        $id = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;
        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'product' ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'prolex-child' ) ), 404 );
        }
        $text = epbd_product_audit_generate_text( $id );
        if ( $text === '' ) {
            wp_send_json_error( array( 'message' => __( 'No source content to generate from. Please edit the product manually.', 'prolex-child' ) ) );
        }
        wp_send_json_success( array( 'text' => $text ) );
    }
    add_action( 'wp_ajax_epbd_audit_generate', 'epbd_product_audit_ajax_generate' );
}

if ( ! function_exists( 'epbd_product_audit_ajax_save' ) ) {
    function epbd_product_audit_ajax_save() {
        check_ajax_referer( 'epbd_audit_modal' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prolex-child' ) ), 403 );
        }
        $id = isset( $_POST['product_id'] ) ? (int) $_POST['product_id'] : 0;
        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'product' ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'prolex-child' ) ), 404 );
        }
        if ( ! current_user_can( 'edit_post', $id ) ) {
            wp_send_json_error( array( 'message' => __( 'You cannot edit this product.', 'prolex-child' ) ), 403 );
        }
        $raw = isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : '';
        $text = wp_kses_post( $raw );
        if ( trim( wp_strip_all_tags( $text ) ) === '' ) {
            wp_send_json_error( array( 'message' => __( 'Text is empty.', 'prolex-child' ) ) );
        }
        $res = wp_update_post( array(
            'ID'           => $id,
            'post_excerpt' => $text,
        ), true );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }
        // Bust WC product cache if available.
        if ( function_exists( 'wc_delete_product_transients' ) ) {
            wc_delete_product_transients( $id );
        }
        clean_post_cache( $id );
        wp_send_json_success( array( 'id' => $id ) );
    }
    add_action( 'wp_ajax_epbd_audit_save', 'epbd_product_audit_ajax_save' );
}

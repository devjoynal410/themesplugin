<?php
/**
 * Bulk Pain-Points Editor
 *
 * Admin page (Products → 🛑 Bulk Pain-Points) that lists every prolex_product
 * with its full Pain-Points repeater inline — add / edit / reorder (⬆⬇ + drag) /
 * delete rows across many products and save in one click. Mirrors the per-post
 * "🛑 প্রোডাক্ট Pain-Points" meta box behavior and stays in sync with both
 * `_prolex_problems` meta and the ACF Pro repeater (when ACF is active).
 *
 * @package Prolex
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=prolex_product',
        __( 'Bulk Pain-Points Editor', 'prolex' ),
        '🛑 ' . __( 'Bulk Pain-Points', 'prolex' ),
        'edit_posts',
        'prolex-problems-bulk',
        'prolex_problems_bulk_render'
    );
} );

function prolex_problems_bulk_render() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( esc_html__( 'অনুমতি নেই।', 'prolex' ) );
    }

    $notice = '';

    /* ---------- Save ---------- */
    if ( isset( $_POST['prolex_bulk_problems_nonce'] )
        && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['prolex_bulk_problems_nonce'] ) ), 'prolex_bulk_problems_save' ) ) {

        $products_updated = 0;
        $rows_total       = 0;
        $data = isset( $_POST['prolex_bulk_problems'] ) && is_array( $_POST['prolex_bulk_problems'] ) ? $_POST['prolex_bulk_problems'] : array();

        foreach ( $data as $pid => $lines ) {
            $pid = (int) $pid;
            if ( ! $pid || get_post_type( $pid ) !== 'prolex_product' ) { continue; }
            if ( ! current_user_can( 'edit_post', $pid ) ) { continue; }
            if ( ! is_array( $lines ) ) { continue; }

            $rows = array();
            foreach ( $lines as $line ) {
                $t = trim( sanitize_text_field( wp_unslash( $line ) ) );
                if ( $t !== '' ) { $rows[] = $t; }
            }

            update_post_meta( $pid, '_prolex_problems', implode( "\n", $rows ) );

            if ( function_exists( 'update_field' ) ) {
                $acf = array();
                foreach ( $rows as $t ) { $acf[] = array( 'text' => $t ); }
                update_field( 'prolex_acf_problems', $acf, $pid );
            }

            clean_post_cache( $pid );
            $products_updated++;
            $rows_total += count( $rows );
        }

        $notice = sprintf(
            /* translators: 1: products updated, 2: total rows */
            __( 'সেভ হয়েছে — %1$d টি প্রোডাক্ট, মোট %2$d টি pain-point।', 'prolex' ),
            $products_updated, $rows_total
        );
    }

    /* ---------- Filters ---------- */
    $search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
    $per_page = 15;
    $paged    = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 );

    $q = new WP_Query( array(
        'post_type'      => 'prolex_product',
        'posts_per_page' => $per_page,
        'paged'          => $paged,
        'orderby'        => 'title',
        'order'          => 'ASC',
        's'              => $search,
    ) );

    ?>
    <div class="wrap prolex-pb-wrap">
        <h1 class="wp-heading-inline">🛑 <?php esc_html_e( 'Bulk Pain-Points Editor', 'prolex' ); ?></h1>
        <p class="description" style="max-width:820px">
            <?php esc_html_e( 'একাধিক প্রোডাক্টের “এই সমস্যাগুলোতে কি আপনিও আটকে আছেন?” সেকশনের সব pain-point একই স্ক্রিনে inline editable — সারি add, ⬆⬇ / drag দিয়ে reorder, ✖ দিয়ে delete। এক ক্লিকে সব প্রোডাক্ট save হবে এবং ACF visual editor + frontend দুই জায়গায়ই sync হবে।', 'prolex' ); ?>
        </p>

        <?php if ( $notice ): ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
        <?php endif; ?>

        <form method="get" class="prolex-pb-filters">
            <input type="hidden" name="post_type" value="prolex_product" />
            <input type="hidden" name="page" value="prolex-problems-bulk" />
            <p class="search-box">
                <label class="screen-reader-text" for="prolex-pb-search"><?php esc_html_e( 'প্রোডাক্ট খুঁজুন', 'prolex' ); ?></label>
                <input type="search" id="prolex-pb-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'প্রোডাক্ট নাম...', 'prolex' ); ?>" />
                <button class="button"><?php esc_html_e( 'খুঁজুন', 'prolex' ); ?></button>
            </p>
        </form>

        <form method="post" action="">
            <?php wp_nonce_field( 'prolex_bulk_problems_save', 'prolex_bulk_problems_nonce' ); ?>

            <div class="prolex-pb-toolbar">
                <span><?php esc_html_e( 'মোট প্রোডাক্ট:', 'prolex' ); ?> <strong><?php echo (int) $q->found_posts; ?></strong></span>
                <button type="submit" class="button button-primary button-large">💾 <?php esc_html_e( 'সব পরিবর্তন সেভ করুন', 'prolex' ); ?></button>
            </div>

            <?php if ( ! $q->have_posts() ): ?>
                <p style="padding:20px;background:#fff;border:1px solid #e1e3e6;border-radius:6px;"><?php esc_html_e( 'কোনো প্রোডাক্ট পাওয়া যায়নি।', 'prolex' ); ?></p>
            <?php else: ?>
                <?php while ( $q->have_posts() ): $q->the_post();
                    $pid   = get_the_ID();
                    $items = function_exists( 'prolex_get_problems' ) ? prolex_get_problems( $pid ) : array();
                    if ( empty( $items ) ) { $items = array( '' ); }
                    $list_id = 'prolex-pb-list-' . $pid;
                    ?>
                    <div class="prolex-pb-product">
                        <h2 class="prolex-pb-title">
                            <a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>" target="_blank"><?php the_title(); ?></a>
                            <span class="prolex-pb-count" data-pid="<?php echo (int) $pid; ?>"><?php echo (int) count( $items ); ?> <?php esc_html_e( 'pain-point', 'prolex' ); ?></span>
                            <a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" target="_blank" class="prolex-pb-view">↗ View</a>
                            <button type="button" class="button button-small prolex-pb-add" data-list="<?php echo esc_attr( $list_id ); ?>" data-pid="<?php echo (int) $pid; ?>">＋ <?php esc_html_e( 'নতুন সারি', 'prolex' ); ?></button>
                        </h2>
                        <div class="prolex-pb-list" id="<?php echo esc_attr( $list_id ); ?>" data-pid="<?php echo (int) $pid; ?>">
                            <?php foreach ( $items as $i => $txt ): ?>
                                <div class="prolex-pb-row">
                                    <span class="prolex-pb-handle" title="<?php esc_attr_e( 'টেনে সরান', 'prolex' ); ?>">≡</span>
                                    <span class="prolex-pb-num"><?php echo (int) ( $i + 1 ); ?>.</span>
                                    <input type="text"
                                           name="prolex_bulk_problems[<?php echo (int) $pid; ?>][]"
                                           value="<?php echo esc_attr( $txt ); ?>"
                                           class="widefat prolex-pb-input"
                                           placeholder="<?php esc_attr_e( 'pain-point লিখুন...', 'prolex' ); ?>" />
                                    <button type="button" class="button-link prolex-pb-up" title="⬆">⬆</button>
                                    <button type="button" class="button-link prolex-pb-down" title="⬇">⬇</button>
                                    <button type="button" class="button-link prolex-pb-del" title="✖">✖</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endwhile; wp_reset_postdata(); ?>

                <div class="prolex-pb-toolbar prolex-pb-toolbar--bottom">
                    <button type="submit" class="button button-primary button-large">💾 <?php esc_html_e( 'সব পরিবর্তন সেভ করুন', 'prolex' ); ?></button>
                </div>

                <?php
                $total_pages = (int) $q->max_num_pages;
                if ( $total_pages > 1 ) {
                    $base = add_query_arg( array( 'post_type' => 'prolex_product', 'page' => 'prolex-problems-bulk', 's' => $search, 'paged' => '%#%' ), admin_url( 'edit.php' ) );
                    echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array(
                        'base' => $base, 'format' => '', 'current' => $paged, 'total' => $total_pages,
                        'prev_text' => '‹', 'next_text' => '›',
                    ) ) . '</div></div>';
                }
                ?>
            <?php endif; ?>
        </form>
    </div>

    <style>
        .prolex-pb-wrap{max-width:1400px}
        .prolex-pb-toolbar{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;margin:14px 0;gap:14px}
        .prolex-pb-toolbar--bottom{justify-content:flex-end}
        .prolex-pb-product{margin:14px 0;background:#fff;border:1px solid #c3c4c7;border-radius:6px;overflow:hidden}
        .prolex-pb-title{margin:0;padding:10px 14px;background:#f6f7f7;border-bottom:1px solid #e1e3e6;font-size:14px;display:flex;align-items:center;gap:12px}
        .prolex-pb-title a:first-child{text-decoration:none}
        .prolex-pb-count{background:#2271b1;color:#fff;padding:2px 9px;border-radius:10px;font-size:11px;font-weight:600}
        .prolex-pb-view{margin-left:auto;font-size:12px;color:#50575e;text-decoration:none}
        .prolex-pb-add{font-size:12px!important;padding:0 10px!important;height:26px!important;line-height:24px!important}
        .prolex-pb-list{display:flex;flex-direction:column;gap:5px;padding:12px 14px}
        .prolex-pb-row{display:flex;align-items:center;gap:7px;padding:5px 8px;background:#fafbfc;border:1px solid #e1e3e6;border-radius:5px}
        .prolex-pb-handle{cursor:grab;color:#a7aaad;font-size:15px;padding:0 2px;user-select:none}
        .prolex-pb-num{min-width:26px;color:#50575e;font-weight:600;font-size:12px;text-align:right}
        .prolex-pb-input{flex:1;font-size:13px}
        .prolex-pb-row .button-link{color:#646970;font-size:13px;text-decoration:none;padding:2px 6px;border-radius:3px}
        .prolex-pb-row .button-link:hover{background:#fff;color:#2271b1}
        .prolex-pb-del:hover{color:#b32d2e!important;background:#fcf0f1!important}
        .prolex-pb-row.dragging{opacity:.5;background:#f0f6fc;border-color:#2271b1}
    </style>

    <script>
    (function(){
        function renumber(list){
            var rows = list.querySelectorAll('.prolex-pb-row');
            rows.forEach(function(r,i){
                var n = r.querySelector('.prolex-pb-num');
                if(n) n.textContent = (i+1)+'.';
            });
            var pid = list.getAttribute('data-pid');
            var c = document.querySelector('.prolex-pb-count[data-pid="'+pid+'"]');
            if(c) c.firstChild.textContent = rows.length + ' ';
        }
        function attach(row, list){
            row.querySelector('.prolex-pb-del').addEventListener('click', function(){
                var rows = list.querySelectorAll('.prolex-pb-row');
                if(rows.length <= 1){ row.querySelector('input').value = ''; }
                else { row.remove(); }
                renumber(list);
            });
            row.querySelector('.prolex-pb-up').addEventListener('click', function(){
                var prev = row.previousElementSibling;
                if(prev) list.insertBefore(row, prev);
                renumber(list);
            });
            row.querySelector('.prolex-pb-down').addEventListener('click', function(){
                var next = row.nextElementSibling;
                if(next) list.insertBefore(next, row);
                renumber(list);
            });
            row.setAttribute('draggable','true');
            row.addEventListener('dragstart', function(e){
                row.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move';
            });
            row.addEventListener('dragend', function(){ row.classList.remove('dragging'); renumber(list); });
            row.addEventListener('dragover', function(e){
                e.preventDefault();
                var dragging = list.querySelector('.dragging');
                if(!dragging || dragging === row) return;
                var rect = row.getBoundingClientRect();
                var after = (e.clientY - rect.top) > rect.height/2;
                list.insertBefore(dragging, after ? row.nextSibling : row);
            });
        }
        document.querySelectorAll('.prolex-pb-list').forEach(function(list){
            list.querySelectorAll('.prolex-pb-row').forEach(function(r){ attach(r, list); });
        });
        document.querySelectorAll('.prolex-pb-add').forEach(function(btn){
            btn.addEventListener('click', function(){
                var list = document.getElementById(btn.getAttribute('data-list'));
                var pid = btn.getAttribute('data-pid');
                var row = document.createElement('div');
                row.className = 'prolex-pb-row';
                row.innerHTML =
                    '<span class="prolex-pb-handle" title="টেনে সরান">≡</span>'+
                    '<span class="prolex-pb-num"></span>'+
                    '<input type="text" name="prolex_bulk_problems['+pid+'][]" class="widefat prolex-pb-input" placeholder="pain-point লিখুন..." />'+
                    '<button type="button" class="button-link prolex-pb-up" title="⬆">⬆</button>'+
                    '<button type="button" class="button-link prolex-pb-down" title="⬇">⬇</button>'+
                    '<button type="button" class="button-link prolex-pb-del" title="✖">✖</button>';
                list.appendChild(row);
                attach(row, list);
                renumber(list);
                row.querySelector('input').focus();
            });
        });
    })();
    </script>
    <?php
}

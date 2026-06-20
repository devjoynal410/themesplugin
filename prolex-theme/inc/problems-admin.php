<?php
/**
 * Pain-Points (Problems) Admin Editor
 *
 * Adds a dedicated meta box "🛑 প্রোডাক্ট Pain-Points" to the prolex_product
 * edit screen — a simple add/remove/reorder repeater UI for the items that
 * render under "এই সমস্যাগুলোতে কি আপনিও আটকে আছেন?" on the single product
 * page. Saves to BOTH `_prolex_problems` (newline meta) AND the ACF
 * repeater `prolex_acf_problems` (when ACF Pro is active) so visual editor,
 * frontend, and REST stay perfectly in sync.
 *
 * @package Prolex
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'prolex_problems_admin',
        '🛑 ' . __( 'প্রোডাক্ট Pain-Points (এই সমস্যাগুলোতে আটকে আছেন?)', 'prolex' ),
        'prolex_problems_meta_box_render',
        'prolex_product',
        'normal',
        'high'
    );
} );

function prolex_problems_meta_box_render( $post ) {
    wp_nonce_field( 'prolex_problems_save', 'prolex_problems_nonce' );

    $items = function_exists( 'prolex_get_problems' )
        ? prolex_get_problems( $post->ID )
        : array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $post->ID, '_prolex_problems', true ) ) ) ) );

    if ( empty( $items ) ) { $items = array( '' ); }
    ?>
    <p style="margin:0 0 12px;color:#50575e">
        <?php esc_html_e( 'প্রতিটি সমস্যা আলাদা সারিতে লিখুন। ⬆⬇ দিয়ে reorder, ✖ দিয়ে delete, “+ নতুন Pain-Point যোগ করুন” দিয়ে নতুন সারি যোগ করুন। Save করলে frontend, ACF visual editor ও REST endpoint একসাথে আপডেট হবে।', 'prolex' ); ?>
    </p>

    <div id="prolex-problems-list" class="prolex-problems-list">
        <?php foreach ( $items as $i => $txt ): ?>
            <div class="prolex-problem-row">
                <span class="prolex-problem-handle" title="<?php esc_attr_e( 'টেনে সরান', 'prolex' ); ?>">≡</span>
                <span class="prolex-problem-num"><?php echo (int) ( $i + 1 ); ?>.</span>
                <input type="text"
                       name="prolex_problems[]"
                       value="<?php echo esc_attr( $txt ); ?>"
                       class="widefat prolex-problem-input"
                       placeholder="<?php esc_attr_e( 'যেমন: সাইটে ম্যালওয়্যার বা সন্দেহজনক রিডাইরেক্ট দেখা যাচ্ছে?', 'prolex' ); ?>" />
                <button type="button" class="button-link prolex-problem-up" title="<?php esc_attr_e( 'উপরে', 'prolex' ); ?>">⬆</button>
                <button type="button" class="button-link prolex-problem-down" title="<?php esc_attr_e( 'নিচে', 'prolex' ); ?>">⬇</button>
                <button type="button" class="button-link prolex-problem-del" title="<?php esc_attr_e( 'মুছুন', 'prolex' ); ?>">✖</button>
            </div>
        <?php endforeach; ?>
    </div>

    <p style="margin-top:12px">
        <button type="button" class="button button-secondary" id="prolex-problems-add">＋ <?php esc_html_e( 'নতুন Pain-Point যোগ করুন', 'prolex' ); ?></button>
        <span class="prolex-problems-count" style="margin-left:10px;color:#50575e;font-size:12px">
            <?php echo esc_html( sprintf( __( 'বর্তমানে %d টি pain-point', 'prolex' ), count( $items ) ) ); ?>
        </span>
    </p>

    <style>
        .prolex-problems-list{display:flex;flex-direction:column;gap:6px}
        .prolex-problem-row{display:flex;align-items:center;gap:8px;padding:6px 8px;background:#fafbfc;border:1px solid #e1e3e6;border-radius:6px}
        .prolex-problem-handle{cursor:grab;color:#a7aaad;font-size:16px;padding:0 2px;user-select:none}
        .prolex-problem-num{min-width:28px;color:#50575e;font-weight:600;font-size:13px;text-align:right}
        .prolex-problem-input{flex:1;font-size:13px}
        .prolex-problem-row .button-link{color:#646970;font-size:14px;text-decoration:none;padding:2px 6px;border-radius:4px}
        .prolex-problem-row .button-link:hover{background:#fff;color:#2271b1}
        .prolex-problem-del:hover{color:#b32d2e!important;background:#fcf0f1!important}
        .prolex-problem-row.dragging{opacity:.5;background:#f0f6fc;border-color:#2271b1}
    </style>

    <script>
    (function(){
        var list = document.getElementById('prolex-problems-list');
        if(!list) return;
        var addBtn = document.getElementById('prolex-problems-add');
        var counter = document.querySelector('.prolex-problems-count');

        function renumber(){
            var rows = list.querySelectorAll('.prolex-problem-row');
            rows.forEach(function(r,i){
                var n = r.querySelector('.prolex-problem-num');
                if(n) n.textContent = (i+1)+'.';
            });
            if(counter) counter.textContent = '<?php echo esc_js( __( 'বর্তমানে', 'prolex' ) ); ?> '+rows.length+' <?php echo esc_js( __( 'টি pain-point', 'prolex' ) ); ?>';
        }

        function makeRow(val){
            var row = document.createElement('div');
            row.className = 'prolex-problem-row';
            row.innerHTML =
                '<span class="prolex-problem-handle" title="টেনে সরান">≡</span>'+
                '<span class="prolex-problem-num"></span>'+
                '<input type="text" name="prolex_problems[]" class="widefat prolex-problem-input" placeholder="<?php echo esc_js( __( 'যেমন: সাইটে ম্যালওয়্যার বা সন্দেহজনক রিডাইরেক্ট দেখা যাচ্ছে?', 'prolex' ) ); ?>" />'+
                '<button type="button" class="button-link prolex-problem-up" title="উপরে">⬆</button>'+
                '<button type="button" class="button-link prolex-problem-down" title="নিচে">⬇</button>'+
                '<button type="button" class="button-link prolex-problem-del" title="মুছুন">✖</button>';
            row.querySelector('input').value = val || '';
            attachHandlers(row);
            return row;
        }

        function attachHandlers(row){
            row.querySelector('.prolex-problem-del').addEventListener('click', function(){
                if(list.querySelectorAll('.prolex-problem-row').length <= 1){
                    row.querySelector('input').value = '';
                } else {
                    row.remove();
                }
                renumber();
            });
            row.querySelector('.prolex-problem-up').addEventListener('click', function(){
                var prev = row.previousElementSibling;
                if(prev) list.insertBefore(row, prev);
                renumber();
            });
            row.querySelector('.prolex-problem-down').addEventListener('click', function(){
                var next = row.nextElementSibling;
                if(next) list.insertBefore(next, row);
                renumber();
            });
            // HTML5 drag
            row.setAttribute('draggable','true');
            row.addEventListener('dragstart', function(e){
                row.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            row.addEventListener('dragend', function(){
                row.classList.remove('dragging');
                renumber();
            });
            row.addEventListener('dragover', function(e){
                e.preventDefault();
                var dragging = list.querySelector('.dragging');
                if(!dragging || dragging === row) return;
                var rect = row.getBoundingClientRect();
                var after = (e.clientY - rect.top) > rect.height/2;
                list.insertBefore(dragging, after ? row.nextSibling : row);
            });
        }

        list.querySelectorAll('.prolex-problem-row').forEach(attachHandlers);
        addBtn.addEventListener('click', function(){
            var row = makeRow('');
            list.appendChild(row);
            renumber();
            row.querySelector('input').focus();
        });
        renumber();
    })();
    </script>
    <?php
}

/* ---------- Save handler ---------- */
add_action( 'save_post_prolex_product', function ( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
    if ( ! isset( $_POST['prolex_problems_nonce'] ) ) { return; }
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['prolex_problems_nonce'] ) ), 'prolex_problems_save' ) ) { return; }
    if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
    if ( ! isset( $_POST['prolex_problems'] ) || ! is_array( $_POST['prolex_problems'] ) ) { return; }

    $rows = array();
    foreach ( $_POST['prolex_problems'] as $line ) {
        $t = trim( sanitize_text_field( wp_unslash( $line ) ) );
        if ( $t !== '' ) { $rows[] = $t; }
    }

    /* Plain newline meta (used by prolex_get_problems fallback + REST). */
    update_post_meta( $post_id, '_prolex_problems', implode( "\n", $rows ) );

    /* ACF repeater sync (if ACF Pro is active) so visual editor stays in sync. */
    if ( function_exists( 'update_field' ) ) {
        $acf_rows = array();
        foreach ( $rows as $t ) { $acf_rows[] = array( 'text' => $t ); }
        update_field( 'prolex_acf_problems', $acf_rows, $post_id );
    }
}, 10, 1 );

<?php
/**
 * Themes Plugin Front-end Inline Editor
 *
 * Logged-in editors/admins দেখেন bottom-right এ একটি ✏️ pen icon।
 * Pen-এ click → "Edit Mode" on → পেজে যেকোনো post title / post content
 * area-তে double-click করলে সেটা inline editable হয়ে যায় (contentEditable),
 * পাশে Save / Cancel button আসে। Save করলে admin-ajax এ যায় এবং
 * wp_update_post() দিয়ে DB-তে সংরক্ষিত হয়।
 *
 * শুধু `edit_posts` capability থাকা user-ই pen icon দেখেন এবং save করতে পারেন।
 * Server side আবার per-post `edit_post` cap check হয়, তাই বিনা permission-এ
 * কেউ অন্য কারো পোস্ট edit করতে পারে না।
 *
 * @package PixelPerfectChild
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* -------- Enqueue (front-end only, logged-in editor+) -------- */
add_action( 'wp_enqueue_scripts', 'epbd_fee_enqueue', 50 );
function epbd_fee_enqueue() {
    if ( is_admin() ) { return; }
    if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) { return; }

    wp_register_style( 'epbd-fee', false, array(), PROLEX_CHILD_VERSION );
    wp_enqueue_style( 'epbd-fee' );
    wp_add_inline_style( 'epbd-fee', epbd_fee_css() );

    wp_register_script( 'epbd-fee', '', array( 'jquery' ), PROLEX_CHILD_VERSION, true );
    wp_enqueue_script( 'epbd-fee' );
    wp_localize_script( 'epbd-fee', 'EPBD_FEE', array(
        'ajax'    => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'epbd_fee' ),
        'post_id' => is_singular() ? (int) get_queried_object_id() : 0,
        'can'     => current_user_can( 'edit_posts' ) ? 1 : 0,
        'i18n'    => array(
            'mode_on'   => 'Edit Mode চালু — কোনো লেখায় double-click করুন',
            'mode_off'  => 'Edit Mode বন্ধ',
            'saving'    => 'সংরক্ষণ হচ্ছে…',
            'saved'     => '✅ সংরক্ষিত',
            'failed'    => '❌ সংরক্ষণ ব্যর্থ',
            'no_post'   => 'এই পেজে inline edit সম্ভব নয় (post context নেই)।',
            'confirm_cancel' => 'পরিবর্তন বাতিল করবেন?',
        ),
    ) );
    wp_add_inline_script( 'epbd-fee', epbd_fee_js() );
}

function epbd_fee_css() {
    return <<<CSS
        #epbd-fee-pen{position:fixed;right:18px;bottom:18px;z-index:99998;width:52px;height:52px;border-radius:50%;background:#2271b1;color:#fff;border:none;cursor:pointer;box-shadow:0 6px 22px rgba(0,0,0,.25);font-size:22px;display:flex;align-items:center;justify-content:center;transition:transform .15s ease,background .15s ease}
        #epbd-fee-pen:hover{transform:scale(1.06);background:#135e96}
        #epbd-fee-pen.on{background:#16a34a}
        #epbd-fee-toast{position:fixed;right:18px;bottom:82px;z-index:99998;background:#111;color:#fff;padding:8px 14px;border-radius:6px;font-size:13px;opacity:0;transform:translateY(6px);transition:opacity .2s ease,transform .2s ease;pointer-events:none}
        #epbd-fee-toast.show{opacity:1;transform:translateY(0)}
        body.epbd-fee-on [data-epbd-fee]:not(.epbd-fee-active){outline:1px dashed #2271b1;outline-offset:3px;cursor:text;position:relative}
        body.epbd-fee-on [data-epbd-fee]:not(.epbd-fee-active)::before{content:"✏️ double-click";position:absolute;top:-22px;left:0;background:#2271b1;color:#fff;font-size:11px;padding:1px 6px;border-radius:3px;opacity:.85;pointer-events:none}
        .epbd-fee-active{outline:2px solid #16a34a !important;outline-offset:3px;background:rgba(22,163,74,.05);border-radius:3px}
        .epbd-fee-bar{position:sticky;top:8px;z-index:99997;display:inline-flex;gap:6px;margin:6px 0;background:#fff;border:1px solid #ddd;border-radius:6px;padding:4px;box-shadow:0 3px 10px rgba(0,0,0,.1)}
        .epbd-fee-bar button{font-size:12px;padding:4px 10px;border-radius:4px;border:1px solid #ccd;background:#f6f7f7;cursor:pointer}
        .epbd-fee-bar button.save{background:#16a34a;border-color:#16a34a;color:#fff}
        .epbd-fee-bar button.cancel{background:#fff}
CSS;
}

function epbd_fee_js() {
    return <<<'JS'
        (function($){
            if (typeof EPBD_FEE === 'undefined') return;

            // Mark editable areas at runtime — title + entry content + page content.
            function markEditables(){
                var sels = [
                    {sel: '.entry-title, h1.entry-title, .post-title, .page-title', field: 'post_title'},
                    {sel: '.entry-content, .post-content, article .content-area, main .content', field: 'post_content'}
                ];
                sels.forEach(function(s){
                    document.querySelectorAll(s.sel).forEach(function(el){
                        if (!el.hasAttribute('data-epbd-fee')) {
                            el.setAttribute('data-epbd-fee', s.field);
                        }
                    });
                });
            }

            function toast(msg, ms){
                var t = document.getElementById('epbd-fee-toast');
                if (!t){ t = document.createElement('div'); t.id='epbd-fee-toast'; document.body.appendChild(t); }
                t.textContent = msg; t.classList.add('show');
                clearTimeout(t._h); t._h = setTimeout(function(){ t.classList.remove('show'); }, ms||1800);
            }

            function enable(el){
                if (el.classList.contains('epbd-fee-active')) return;
                if (!EPBD_FEE.post_id){ toast(EPBD_FEE.i18n.no_post, 2500); return; }
                el.dataset.epbdOriginal = el.innerHTML;
                el.classList.add('epbd-fee-active');
                el.setAttribute('contenteditable','true');
                el.focus();

                var bar = document.createElement('div');
                bar.className = 'epbd-fee-bar';
                bar.contentEditable = 'false';
                bar.innerHTML = '<button type="button" class="save">💾 Save</button>'
                              + '<button type="button" class="cancel">✖ Cancel</button>';
                el.parentNode.insertBefore(bar, el);

                bar.querySelector('.save').addEventListener('click', function(){ save(el, bar); });
                bar.querySelector('.cancel').addEventListener('click', function(){
                    if (!confirm(EPBD_FEE.i18n.confirm_cancel)) return;
                    el.innerHTML = el.dataset.epbdOriginal || '';
                    disable(el, bar);
                });
            }

            function disable(el, bar){
                el.classList.remove('epbd-fee-active');
                el.removeAttribute('contenteditable');
                delete el.dataset.epbdOriginal;
                if (bar && bar.parentNode) bar.parentNode.removeChild(bar);
            }

            function save(el, bar){
                var field = el.getAttribute('data-epbd-fee') || 'post_content';
                var html  = (field === 'post_title') ? el.innerText : el.innerHTML;
                bar.querySelectorAll('button').forEach(function(b){ b.disabled = true; });
                toast(EPBD_FEE.i18n.saving, 1500);
                $.post(EPBD_FEE.ajax, {
                    action:  'epbd_fee_save',
                    nonce:   EPBD_FEE.nonce,
                    post_id: EPBD_FEE.post_id,
                    field:   field,
                    content: html
                }).done(function(res){
                    if (res && res.success){
                        toast(EPBD_FEE.i18n.saved, 1500);
                        if (res.data && res.data.content && field !== 'post_title') {
                            el.innerHTML = res.data.content;
                        }
                        disable(el, bar);
                    } else {
                        toast((res && res.data && res.data.msg) ? res.data.msg : EPBD_FEE.i18n.failed, 2800);
                        bar.querySelectorAll('button').forEach(function(b){ b.disabled = false; });
                    }
                }).fail(function(xhr){
                    toast(EPBD_FEE.i18n.failed + ' (' + xhr.status + ')', 2800);
                    bar.querySelectorAll('button').forEach(function(b){ b.disabled = false; });
                });
            }

            // Floating pen button
            var pen = document.createElement('button');
            pen.id = 'epbd-fee-pen';
            pen.type = 'button';
            pen.title = 'Inline edit mode toggle';
            pen.innerHTML = '✏️';
            document.body.appendChild(pen);

            pen.addEventListener('click', function(){
                document.body.classList.toggle('epbd-fee-on');
                var on = document.body.classList.contains('epbd-fee-on');
                pen.classList.toggle('on', on);
                if (on) { markEditables(); toast(EPBD_FEE.i18n.mode_on, 2200); }
                else    { toast(EPBD_FEE.i18n.mode_off, 1400); }
            });

            // Double-click handler (only when edit mode is on)
            document.addEventListener('dblclick', function(e){
                if (!document.body.classList.contains('epbd-fee-on')) return;
                var el = e.target.closest('[data-epbd-fee]');
                if (!el) return;
                e.preventDefault();
                enable(el);
            });

            // Prevent navigation away with unsaved edits
            window.addEventListener('beforeunload', function(e){
                if (document.querySelector('.epbd-fee-active')){
                    e.preventDefault(); e.returnValue = '';
                }
            });
        })(jQuery);
JS;
}

/* -------- AJAX save handler -------- */
add_action( 'wp_ajax_epbd_fee_save', 'epbd_fee_save' );
function epbd_fee_save() {
    check_ajax_referer( 'epbd_fee', 'nonce' );

    $post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
    $field   = isset( $_POST['field'] ) ? sanitize_key( $_POST['field'] ) : '';
    $content = isset( $_POST['content'] ) ? wp_unslash( $_POST['content'] ) : '';

    if ( ! $post_id || ! get_post( $post_id ) ) {
        wp_send_json_error( array( 'msg' => 'Invalid post' ), 400 );
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        wp_send_json_error( array( 'msg' => 'Permission denied' ), 403 );
    }

    $allowed_fields = array( 'post_title', 'post_content', 'post_excerpt' );
    if ( ! in_array( $field, $allowed_fields, true ) ) {
        wp_send_json_error( array( 'msg' => 'Invalid field' ), 400 );
    }

    if ( $field === 'post_title' ) {
        $value = sanitize_text_field( wp_strip_all_tags( $content ) );
    } else {
        $value = current_user_can( 'unfiltered_html' ) ? $content : wp_kses_post( $content );
    }

    $update = array( 'ID' => $post_id, $field => $value );
    $result = wp_update_post( $update, true );
    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'msg' => $result->get_error_message() ), 500 );
    }

    $post = get_post( $post_id );
    $out  = $field === 'post_content' ? apply_filters( 'the_content', $post->post_content ) : $value;
    wp_send_json_success( array( 'content' => $out, 'field' => $field ) );
}
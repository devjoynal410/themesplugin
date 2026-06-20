<?php
/**
 * Themes Plugin One-Click Theme Update — admin-bar button ONLY.
 *
 * Adds a single "Update Themes Plugin Theme" node in the WP admin bar that:
 *   1) Forces a fresh check against the Themes Plugin update endpoint.
 *   2) Installs the latest parent + child theme via Theme_Upgrader.
 *   3) Reports back via a small fixed toast (no page reload).
 *
 * No dashboard widget, no Themes screen notice, no admin pages — by design.
 *
 * @package EPBD_Pixel_Perfect_Child
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'EPBD_One_Click_Update' ) ) :

class EPBD_One_Click_Update {

    const NONCE_ACTION = 'epbd_one_click_update';
    const AJAX_ACTION  = 'epbd_one_click_update';
    const CAP          = 'update_themes';

    public static function init() {
        add_action( 'admin_bar_menu',        array( __CLASS__, 'admin_bar' ), 100 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
        add_action( 'wp_enqueue_scripts',    array( __CLASS__, 'enqueue' ) );
        add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'handle' ) );
    }

    /** Admin-bar node. */
    public static function admin_bar( $bar ) {
        if ( ! current_user_can( self::CAP ) ) { return; }
        $bar->add_node( array(
            'id'    => 'epbd-update',
            'title' => '<span class="ab-icon dashicons dashicons-update" style="top:3px"></span> '
                     . esc_html__( 'Update Themes Plugin Theme', 'prolex-child' ),
            'href'  => '#',
            'meta'  => array(
                'class' => 'epbd-one-click-update',
                'title' => __( 'Check & install the latest Themes Plugin theme update in one click', 'prolex-child' ),
            ),
        ) );
    }

    /** Enqueue minimal JS/CSS only when admin bar is visible. */
    public static function enqueue() {
        if ( ! current_user_can( self::CAP ) ) { return; }
        if ( ! is_admin_bar_showing() && ! is_admin() ) { return; }
        $handle = 'epbd-one-click-update';
        wp_register_script( $handle, '', array( 'jquery' ), PROLEX_CHILD_VERSION, true );
        wp_enqueue_script( $handle );
        wp_localize_script( $handle, 'EPBD_OCU', array(
            'ajax'  => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( self::NONCE_ACTION ),
            'i18n'  => array(
                'working' => __( 'আপডেট চেক ও ইনস্টল হচ্ছে…', 'prolex-child' ),
                'done'    => __( '✓ আপডেট সম্পন্ন। পেজ রিলোড করুন।', 'prolex-child' ),
                'noup'    => __( '✓ আপনার থিম ইতিমধ্যে সর্বশেষ ভার্সনে আছে।', 'prolex-child' ),
                'error'   => __( '✗ আপডেট ব্যর্থ:', 'prolex-child' ),
                'confirm' => __( 'Themes Plugin থিমের সর্বশেষ আপডেট এখনই ইনস্টল করব?', 'prolex-child' ),
            ),
        ) );
        wp_add_inline_script( $handle, self::js() );
        wp_add_inline_style( 'admin-bar', '
            #wpadminbar .epbd-one-click-update.is-busy{opacity:.6;pointer-events:none}
            #epbd-occ-toast{position:fixed;right:18px;bottom:18px;z-index:100001;
                background:#1d2327;color:#fff;padding:12px 16px;border-radius:6px;
                box-shadow:0 6px 24px rgba(0,0,0,.25);font:13px/1.45 -apple-system,sans-serif;
                max-width:360px;display:none}
            #epbd-occ-toast.is-ok{background:#00734c}
            #epbd-occ-toast.is-err{background:#b32d2e}
            #epbd-occ-toast .epbd-occ-close{float:right;color:#fff;text-decoration:none;
                margin-left:10px;opacity:.7;cursor:pointer}
        ' );
    }

    private static function js() {
        return <<<'JS'
jQuery(function($){
  function toast(msg, cls){
    var $t = $('#epbd-occ-toast');
    if(!$t.length){
      $t = $('<div id="epbd-occ-toast"><span class="epbd-occ-close">×</span><span class="epbd-occ-msg"></span></div>').appendTo('body');
      $t.on('click', '.epbd-occ-close', function(){ $t.fadeOut(150); });
    }
    $t.removeClass('is-ok is-err').addClass(cls || '');
    $t.find('.epbd-occ-msg').text(msg);
    $t.fadeIn(120);
  }
  $(document).on('click', '#wp-admin-bar-epbd-update > a, .epbd-one-click-update', function(e){
    e.preventDefault();
    if(!confirm(EPBD_OCU.i18n.confirm)) return;
    var $trigger = $(this);
    $trigger.addClass('is-busy');
    toast(EPBD_OCU.i18n.working);
    $.post(EPBD_OCU.ajax, {
      action: 'epbd_one_click_update',
      _wpnonce: EPBD_OCU.nonce
    }).done(function(res){
      if(!res || !res.success){
        var m = (res && res.data && res.data.message) ? res.data.message : 'unknown';
        toast(EPBD_OCU.i18n.error + ' ' + m, 'is-err');
      } else if (res.data.updated) {
        toast(EPBD_OCU.i18n.done, 'is-ok');
        setTimeout(function(){ location.reload(); }, 1500);
      } else {
        toast(EPBD_OCU.i18n.noup, 'is-ok');
      }
    }).fail(function(xhr){
      toast(EPBD_OCU.i18n.error + ' HTTP ' + xhr.status, 'is-err');
    }).always(function(){
      $trigger.removeClass('is-busy');
    });
  });
});
JS;
    }

    /** AJAX: force fresh check, then upgrade parent + child if newer. */
    public static function handle() {
        if ( ! current_user_can( self::CAP ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'prolex-child' ) ), 403 );
        }
        check_ajax_referer( self::NONCE_ACTION );

        $log     = array();
        $updated = false;

        delete_site_transient( 'update_themes' );
        if ( function_exists( 'wp_clean_themes_cache' ) ) { wp_clean_themes_cache( true ); }
        wp_update_themes();

        $info    = get_site_transient( 'update_themes' );
        $targets = array_unique( array( get_template(), get_stylesheet() ) );

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/class-theme-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';

        foreach ( $targets as $slug ) {
            if ( empty( $info->response[ $slug ] ) ) {
                $log[] = sprintf( '• %s — up to date', $slug );
                continue;
            }
            $skin     = new WP_Ajax_Upgrader_Skin();
            $upgrader = new Theme_Upgrader( $skin );
            $result   = $upgrader->upgrade( $slug );
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message(), 'log' => $log ) );
            } elseif ( false === $result ) {
                $errs = $skin->get_errors();
                $msg  = is_wp_error( $errs ) ? $errs->get_error_message() : 'Upgrade returned false.';
                wp_send_json_error( array( 'message' => $msg, 'log' => $log ) );
            } else {
                $updated = true;
                $log[]   = '✓ ' . $slug . ' updated';
            }
        }

        wp_send_json_success( array( 'updated' => $updated, 'log' => $log ) );
    }
}

EPBD_One_Click_Update::init();

endif;

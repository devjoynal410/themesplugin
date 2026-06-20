<?php
/**
 * API Connectors — central place to manage 3rd-party API keys
 * (Grok / xAI by default; OpenAI, Gemini, Claude, anything else
 * can be added dynamically from the admin UI without touching code).
 *
 * Admin URL: Settings → API Connectors
 *          (wp-admin/options-general.php?page=epbd-api-connectors)
 *
 * Storage : option 'epbd_api_connectors' (array of connectors)
 * Helpers : prolex_api_connectors_all(), prolex_api_connectors_get( $id )
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------- */
/* 1. Defaults (seeded once; admin can edit / disable / delete)     */
/* ---------------------------------------------------------------- */
function prolex_api_connectors_defaults() {
    return array(
        'grok' => array(
            'id'        => 'grok',
            'name'      => 'Grok (xAI)',
            'base_url'  => 'https://api.x.ai/v1',
            'model'     => 'grok-beta',
            'api_key'   => '',
            'enabled'   => true,
            'docs_url'  => 'https://docs.x.ai/api',
            'console_url' => 'https://console.x.ai/',
            'builtin'   => true,
        ),
    );
}

function prolex_api_connectors_all() {
    $stored = get_option( 'epbd_api_connectors', null );
    if ( ! is_array( $stored ) ) {
        $stored = prolex_api_connectors_defaults();
        update_option( 'epbd_api_connectors', $stored );
    }
    return $stored;
}

function prolex_api_connectors_get( $id ) {
    $all = prolex_api_connectors_all();
    return isset( $all[ $id ] ) ? $all[ $id ] : null;
}

function prolex_api_connectors_save( array $all ) {
    update_option( 'epbd_api_connectors', $all );
}

/* ---------------------------------------------------------------- */
/* 2. Admin menu (Settings → API Connectors)                         */
/* ---------------------------------------------------------------- */
add_action( 'admin_menu', function () {
    add_options_page(
        'API Connectors',
        'API Connectors',
        'manage_options',
        'epbd-api-connectors',
        'prolex_api_connectors_render'
    );
} );

/* Legacy/short URL bounce: /wp-admin/options-connectors.php → real page */
add_action( 'admin_init', function () {
    if ( ! is_admin() ) return;
    $req = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    if ( strpos( $req, 'options-connectors.php' ) !== false ) {
        wp_safe_redirect( admin_url( 'options-general.php?page=epbd-api-connectors' ) );
        exit;
    }
} );

/* ---------------------------------------------------------------- */
/* 3. Form handlers (add / update / delete / toggle / test)          */
/* ---------------------------------------------------------------- */
add_action( 'admin_post_epbd_api_connector_save', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Forbidden' );
    check_admin_referer( 'epbd_api_connectors' );

    $all  = prolex_api_connectors_all();
    $mode = isset( $_POST['mode'] ) ? sanitize_key( $_POST['mode'] ) : 'add';

    $name     = sanitize_text_field( wp_unslash( $_POST['name']     ?? '' ) );
    $base_url = esc_url_raw( wp_unslash( $_POST['base_url'] ?? '' ) );
    $model    = sanitize_text_field( wp_unslash( $_POST['model']    ?? '' ) );
    $api_key  = trim( (string) wp_unslash( $_POST['api_key']  ?? '' ) );
    $enabled  = ! empty( $_POST['enabled'] );
    $id       = sanitize_key( $_POST['id'] ?? '' );

    if ( $mode === 'add' ) {
        if ( $name === '' || $base_url === '' ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'epbd-api-connectors', 'epbd_msg' => 'missing' ), admin_url( 'options-general.php' ) ) );
            exit;
        }
        $id = sanitize_key( $name );
        if ( $id === '' ) $id = 'c_' . substr( md5( $name . microtime() ), 0, 6 );
        // avoid id collision
        $base = $id; $i = 2;
        while ( isset( $all[ $id ] ) ) { $id = $base . '_' . $i; $i++; }
        $all[ $id ] = array(
            'id'       => $id,
            'name'     => $name,
            'base_url' => untrailingslashit( $base_url ),
            'model'    => $model,
            'api_key'  => $api_key,
            'enabled'  => $enabled,
            'builtin'  => false,
        );
    } elseif ( $mode === 'update' && isset( $all[ $id ] ) ) {
        $all[ $id ]['name']     = $name !== '' ? $name : $all[ $id ]['name'];
        $all[ $id ]['base_url'] = $base_url !== '' ? untrailingslashit( $base_url ) : $all[ $id ]['base_url'];
        $all[ $id ]['model']    = $model;
        // Keep existing key if field left blank (allows toggling without re-entering secret)
        if ( $api_key !== '' ) $all[ $id ]['api_key'] = $api_key;
        $all[ $id ]['enabled']  = $enabled;
    }

    prolex_api_connectors_save( $all );
    wp_safe_redirect( add_query_arg( array( 'page' => 'epbd-api-connectors', 'epbd_msg' => 'saved' ), admin_url( 'options-general.php' ) ) );
    exit;
} );

add_action( 'admin_post_epbd_api_connector_delete', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Forbidden' );
    check_admin_referer( 'epbd_api_connectors' );
    $id  = sanitize_key( $_POST['id'] ?? '' );
    $all = prolex_api_connectors_all();
    if ( isset( $all[ $id ] ) && empty( $all[ $id ]['builtin'] ) ) {
        unset( $all[ $id ] );
        prolex_api_connectors_save( $all );
    }
    wp_safe_redirect( add_query_arg( array( 'page' => 'epbd-api-connectors', 'epbd_msg' => 'deleted' ), admin_url( 'options-general.php' ) ) );
    exit;
} );

add_action( 'admin_post_epbd_api_connector_test', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Forbidden' );
    check_admin_referer( 'epbd_api_connectors' );
    $id = sanitize_key( $_POST['id'] ?? '' );
    $c  = prolex_api_connectors_get( $id );
    $msg = 'fail';
    if ( $c && ! empty( $c['api_key'] ) && ! empty( $c['base_url'] ) ) {
        $resp = wp_remote_get( trailingslashit( $c['base_url'] ) . 'models', array(
            'timeout' => 12,
            'headers' => array( 'Authorization' => 'Bearer ' . $c['api_key'] ),
        ) );
        if ( ! is_wp_error( $resp ) && wp_remote_retrieve_response_code( $resp ) === 200 ) $msg = 'test_ok';
        else $msg = 'test_fail';
    }
    wp_safe_redirect( add_query_arg( array( 'page' => 'epbd-api-connectors', 'epbd_msg' => $msg ), admin_url( 'options-general.php' ) ) );
    exit;
} );

/* ---------------------------------------------------------------- */
/* 4. Admin page renderer                                            */
/* ---------------------------------------------------------------- */
function prolex_api_connectors_render() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $all  = prolex_api_connectors_all();
    $post = admin_url( 'admin-post.php' );
    $msg  = isset( $_GET['epbd_msg'] ) ? sanitize_key( $_GET['epbd_msg'] ) : '';

    $notices = array(
        'saved'     => array( 'updated', 'কানেক্টর সংরক্ষণ করা হয়েছে।' ),
        'deleted'   => array( 'updated', 'কানেক্টর মুছে ফেলা হয়েছে।' ),
        'missing'   => array( 'error',   'Name এবং Base URL দুটোই দিতে হবে।' ),
        'test_ok'   => array( 'updated', '✅ API key valid — সফলভাবে কানেক্ট হয়েছে।' ),
        'test_fail' => array( 'error',   '❌ API key invalid বা endpoint reachable নয়। key/base URL আবার চেক করো।' ),
    );
    ?>
    <div class="wrap">
        <h1>API Connectors</h1>
        <p class="description">এখানে যেকোনো 3rd-party AI / API service-এর key যোগ করো। যেমন <strong>Grok (xAI)</strong>, OpenAI, Gemini, Claude — যেকোনো OpenAI-compatible endpoint। থিমের অন্য কোডে ব্যবহার করা যাবে <code>prolex_api_connectors_get('grok')</code> দিয়ে।</p>

        <?php if ( isset( $notices[ $msg ] ) ) : ?>
            <div class="notice notice-<?php echo esc_attr( $notices[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notices[ $msg ][1] ); ?></p></div>
        <?php endif; ?>

        <h2 style="margin-top:24px;">কনফিগার করা কানেক্টর</h2>
        <table class="widefat striped" style="margin-top:8px;">
            <thead><tr>
                <th style="width:24px;">#</th>
                <th>Name</th>
                <th>Base URL</th>
                <th>Model</th>
                <th>API Key</th>
                <th style="width:80px;">Status</th>
                <th style="width:240px;">Actions</th>
            </tr></thead>
            <tbody>
            <?php $i = 1; foreach ( $all as $c ) : $key = (string) ( $c['api_key'] ?? '' ); $mask = $key === '' ? '<em style="color:#a00">— set করা নেই —</em>' : esc_html( substr( $key, 0, 4 ) . str_repeat( '•', max( 4, strlen( $key ) - 8 ) ) . substr( $key, -4 ) ); ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><strong><?php echo esc_html( $c['name'] ); ?></strong><?php if ( ! empty( $c['builtin'] ) ) echo ' <span class="dashicons dashicons-lock" title="Built-in"></span>'; ?><br><code style="font-size:11px;color:#666"><?php echo esc_html( $c['id'] ); ?></code></td>
                    <td><code><?php echo esc_html( $c['base_url'] ); ?></code></td>
                    <td><code><?php echo esc_html( $c['model'] ); ?></code></td>
                    <td><?php echo $mask; ?></td>
                    <td><?php echo ! empty( $c['enabled'] ) ? '<span style="color:#0a7d2c;font-weight:600">● ON</span>' : '<span style="color:#999">○ OFF</span>'; ?></td>
                    <td>
                        <details>
                            <summary style="cursor:pointer;color:#2271b1;">Edit</summary>
                            <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:8px;padding:10px;background:#f6f7f7;border-radius:4px;">
                                <?php wp_nonce_field( 'epbd_api_connectors' ); ?>
                                <input type="hidden" name="action" value="epbd_api_connector_save">
                                <input type="hidden" name="mode" value="update">
                                <input type="hidden" name="id" value="<?php echo esc_attr( $c['id'] ); ?>">
                                <p><label>Name<br><input type="text" name="name" value="<?php echo esc_attr( $c['name'] ); ?>" class="regular-text"></label></p>
                                <p><label>Base URL<br><input type="url" name="base_url" value="<?php echo esc_attr( $c['base_url'] ); ?>" class="regular-text" placeholder="https://api.x.ai/v1"></label></p>
                                <p><label>Model<br><input type="text" name="model" value="<?php echo esc_attr( $c['model'] ); ?>" class="regular-text" placeholder="grok-beta"></label></p>
                                <p><label>API Key (পরিবর্তন না করলে ফাঁকা রাখো)<br><input type="password" name="api_key" value="" class="regular-text" autocomplete="new-password" placeholder="xai-..."></label></p>
                                <p><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $c['enabled'] ) ); ?>> Enabled</label></p>
                                <p>
                                    <button type="submit" class="button button-primary">Save</button>
                                </p>
                            </form>
                            <form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline">
                                <?php wp_nonce_field( 'epbd_api_connectors' ); ?>
                                <input type="hidden" name="action" value="epbd_api_connector_test">
                                <input type="hidden" name="id" value="<?php echo esc_attr( $c['id'] ); ?>">
                                <button type="submit" class="button">Test connection</button>
                            </form>
                            <?php if ( empty( $c['builtin'] ) ) : ?>
                                <form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline" onsubmit="return confirm('Delete this connector?');">
                                    <?php wp_nonce_field( 'epbd_api_connectors' ); ?>
                                    <input type="hidden" name="action" value="epbd_api_connector_delete">
                                    <input type="hidden" name="id" value="<?php echo esc_attr( $c['id'] ); ?>">
                                    <button type="submit" class="button button-link-delete">Delete</button>
                                </form>
                            <?php endif; ?>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h2 style="margin-top:32px;">নতুন কানেক্টর যোগ করো</h2>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="max-width:680px;padding:14px;background:#fff;border:1px solid #ccd0d4;border-radius:4px;">
            <?php wp_nonce_field( 'epbd_api_connectors' ); ?>
            <input type="hidden" name="action" value="epbd_api_connector_save">
            <input type="hidden" name="mode" value="add">
            <table class="form-table">
                <tr><th><label>Name *</label></th><td><input type="text" name="name" class="regular-text" placeholder="OpenAI / Gemini / Claude / Custom" required></td></tr>
                <tr><th><label>Base URL *</label></th><td><input type="url" name="base_url" class="regular-text" placeholder="https://api.openai.com/v1" required></td></tr>
                <tr><th><label>Model</label></th><td><input type="text" name="model" class="regular-text" placeholder="gpt-4o-mini"></td></tr>
                <tr><th><label>API Key</label></th><td><input type="password" name="api_key" class="regular-text" autocomplete="new-password" placeholder="sk-..."></td></tr>
                <tr><th></th><td><label><input type="checkbox" name="enabled" value="1" checked> Enabled</label></td></tr>
            </table>
            <p><button type="submit" class="button button-primary">+ Add Connector</button></p>
            <p class="description">Grok API key পেতে: <a href="https://console.x.ai/" target="_blank">console.x.ai</a> → API Keys → Create new key। Base URL = <code>https://api.x.ai/v1</code></p>
        </form>
    </div>
    <?php
}
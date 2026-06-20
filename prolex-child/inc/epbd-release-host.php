<?php
/**
 * Themes Plugin Release Host
 *
 * Hosts theme/child-theme release JSON + ZIP files on this WordPress site,
 * so the parent theme's auto-updater can pull updates from
 *   https://themesplugin.net/wp-json/epbd/v1/manifest
 * without any external dependency.
 *
 * REST endpoints:
 *   GET  /wp-json/epbd/v1/manifest         (public, no auth — what auto-updater reads)
 *   POST /wp-json/epbd/v1/release          (Bearer-token protected — upload new zip)
 *   GET  /wp-json/epbd/v1/release/<slug>   (public, redirects to latest zip)
 *
 * Admin UI:  Settings → Themes Plugin Release Host  (token + last releases + folder)
 *
 * @since prolex-child 1.4.6
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ----------------------------------------------------------------------------
 * Storage helpers
 * --------------------------------------------------------------------------*/
function epbd_release_dir() {
    $up = wp_upload_dir();
    $d  = trailingslashit( $up['basedir'] ) . 'epbd-updates';
    if ( ! file_exists( $d ) ) {
        wp_mkdir_p( $d );
        // hardening: no directory listing, but allow direct zip + json reads
        @file_put_contents( $d . '/index.html', '' );
    }
    return $d;
}
function epbd_release_url() {
    $up = wp_upload_dir();
    return trailingslashit( $up['baseurl'] ) . 'epbd-updates';
}

function epbd_get_token() {
    $t = get_option( 'epbd_release_token', '' );
    if ( ! $t ) {
        $t = wp_generate_password( 48, false, false );
        update_option( 'epbd_release_token', $t, false );
    }
    return $t;
}

function epbd_get_manifest() {
    $m = get_option( 'epbd_release_manifest', array() );
    if ( ! is_array( $m ) ) { $m = array(); }
    // Sane defaults for the parent slot.
    $m = wp_parse_args( $m, array(
        'version'      => '0.0.0',
        'download_url' => '',
        'details_url'  => home_url( '/' ),
        'requires'     => '6.0',
        'tested'       => '6.6',
        'changelog'    => '',
        'sha256'       => '',
        'child_theme'  => array(),
    ) );
    return $m;
}

/* ----------------------------------------------------------------------------
 * REST routes
 * --------------------------------------------------------------------------*/
add_action( 'rest_api_init', function () {

    register_rest_route( 'epbd/v1', '/manifest', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function () {
            $m = epbd_get_manifest();
            $r = new WP_REST_Response( $m );
            $r->header( 'Cache-Control', 'public, max-age=300' );
            return $r;
        },
    ) );

    register_rest_route( 'epbd/v1', '/release', array(
        'methods'             => 'POST',
        'permission_callback' => 'epbd_release_auth',
        'callback'            => 'epbd_release_upload',
        'args'                => array(
            'slug'      => array( 'required' => true ),
            'version'   => array( 'required' => true ),
            'changelog' => array( 'required' => false ),
        ),
    ) );

    register_rest_route( 'epbd/v1', '/release/(?P<slug>[a-z0-9\-]+)', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function ( $req ) {
            $slug = sanitize_key( $req['slug'] );
            $m    = epbd_get_manifest();
            $url  = '';
            if ( 'prolex-theme' === $slug ) {
                $url = $m['download_url'];
            } elseif ( 'prolex-child' === $slug ) {
                $url = isset( $m['child_theme']['download_url'] ) ? $m['child_theme']['download_url'] : '';
            }
            if ( $url ) { return new WP_REST_Response( null, 302, array( 'Location' => $url ) ); }
            return new WP_Error( 'not_found', 'Unknown slug', array( 'status' => 404 ) );
        },
    ) );
} );

function epbd_release_auth( WP_REST_Request $req ) {
    $hdr = $req->get_header( 'authorization' );
    if ( ! $hdr && function_exists( 'getallheaders' ) ) {
        $all = getallheaders();
        foreach ( $all as $k => $v ) { if ( strtolower( $k ) === 'authorization' ) { $hdr = $v; break; } }
    }
    if ( ! $hdr || stripos( $hdr, 'bearer ' ) !== 0 ) {
        return new WP_Error( 'forbidden', 'Missing bearer token', array( 'status' => 401 ) );
    }
    $token = trim( substr( $hdr, 7 ) );
    if ( ! hash_equals( epbd_get_token(), $token ) ) {
        return new WP_Error( 'forbidden', 'Invalid token', array( 'status' => 401 ) );
    }
    return true;
}

function epbd_release_upload( WP_REST_Request $req ) {
    $slug      = sanitize_key( $req->get_param( 'slug' ) );
    $version   = sanitize_text_field( $req->get_param( 'version' ) );
    $changelog = wp_kses_post( (string) $req->get_param( 'changelog' ) );

    if ( ! in_array( $slug, array( 'prolex-theme', 'prolex-child' ), true ) ) {
        return new WP_Error( 'bad_slug', 'slug must be prolex-theme or prolex-child', array( 'status' => 400 ) );
    }
    if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
        return new WP_Error( 'bad_version', 'version must be x.y.z', array( 'status' => 400 ) );
    }

    $files = $req->get_file_params();
    if ( empty( $files['file']['tmp_name'] ) ) {
        return new WP_Error( 'no_file', 'Missing file', array( 'status' => 400 ) );
    }
    $tmp = $files['file']['tmp_name'];
    if ( ! is_uploaded_file( $tmp ) ) {
        return new WP_Error( 'bad_upload', 'Not an uploaded file', array( 'status' => 400 ) );
    }

    $dir         = epbd_release_dir();
    $versioned   = $dir . '/' . $slug . '-' . $version . '.zip';
    $latest      = $dir . '/' . $slug . '.zip';
    $versioned_u = epbd_release_url() . '/' . $slug . '-' . $version . '.zip';

    if ( ! @move_uploaded_file( $tmp, $versioned ) ) {
        if ( ! @copy( $tmp, $versioned ) ) {
            return new WP_Error( 'write_failed', 'Could not write zip', array( 'status' => 500 ) );
        }
    }
    @copy( $versioned, $latest );
    $sha = hash_file( 'sha256', $versioned );

    $m = epbd_get_manifest();
    if ( 'prolex-theme' === $slug ) {
        $m['version']      = $version;
        $m['download_url'] = $versioned_u;
        $m['sha256']       = $sha;
        if ( $changelog ) {
            $m['changelog'] = $changelog . ( $m['changelog'] ? "\n" . $m['changelog'] : '' );
        }
    } else {
        if ( empty( $m['child_theme'] ) || ! is_array( $m['child_theme'] ) ) { $m['child_theme'] = array(); }
        $m['child_theme'] = array_merge( array(
            'slug'     => 'prolex-child',
            'name'     => 'Themes Plugin Pixel Perfect Child',
            'template' => 'prolex-theme',
            'required' => true,
            'note'     => 'Always install + activate this child theme.',
        ), $m['child_theme'], array(
            'version'      => $version,
            'download_url' => $versioned_u,
            'sha256'       => $sha,
        ) );
        if ( $changelog ) {
            $prev = isset( $m['child_theme']['changelog'] ) ? $m['child_theme']['changelog'] : '';
            $m['child_theme']['changelog'] = $changelog . ( $prev ? "\n" . $prev : '' );
        }
    }
    update_option( 'epbd_release_manifest', $m, false );

    return rest_ensure_response( array(
        'ok'           => true,
        'slug'         => $slug,
        'version'      => $version,
        'sha256'       => $sha,
        'download_url' => $versioned_u,
        'manifest_url' => rest_url( 'epbd/v1/manifest' ),
    ) );
}

/* ----------------------------------------------------------------------------
 * Admin settings page  (Settings → Themes Plugin Release Host)
 * --------------------------------------------------------------------------*/
add_action( 'admin_menu', function () {
    add_options_page(
        'Themes Plugin Release Host',
        'Themes Plugin Release Host',
        'manage_options',
        'epbd-release-host',
        'epbd_release_host_page'
    );
} );

function epbd_release_host_page() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'denied' ); }

    if ( isset( $_POST['epbd_rotate_token'] ) && check_admin_referer( 'epbd_rh' ) ) {
        update_option( 'epbd_release_token', wp_generate_password( 48, false, false ), false );
        echo '<div class="notice notice-success is-dismissible"><p>Token rotated.</p></div>';
    }

    $token       = epbd_get_token();
    $manifest    = epbd_get_manifest();
    $manifest_u  = rest_url( 'epbd/v1/manifest' );
    $release_u   = rest_url( 'epbd/v1/release' );
    $dir         = epbd_release_dir();
    $files       = glob( $dir . '/*.zip' ) ?: array();
    rsort( $files );
    ?>
    <div class="wrap">
        <h1>Themes Plugin Release Host</h1>
        <p>WordPress এই সাইট থেকেই theme + child update serve করে — auto-update যায়।</p>

        <h2>Endpoints</h2>
        <table class="form-table">
            <tr><th>Manifest (public)</th><td><code><?php echo esc_html( $manifest_u ); ?></code></td></tr>
            <tr><th>Upload (POST + Bearer)</th><td><code><?php echo esc_html( $release_u ); ?></code></td></tr>
            <tr><th>Storage folder</th><td><code><?php echo esc_html( $dir ); ?></code></td></tr>
        </table>

        <h2>Bearer Token</h2>
        <p>এই টোকেনটি CI/CD pipeline-কে দিন। গোপন রাখুন।</p>
        <p><input type="text" readonly value="<?php echo esc_attr( $token ); ?>" style="width:100%;max-width:680px;font-family:monospace" onclick="this.select()"></p>
        <form method="post" style="margin-top:8px">
            <?php wp_nonce_field( 'epbd_rh' ); ?>
            <button type="submit" name="epbd_rotate_token" class="button button-secondary" onclick="return confirm('Rotate token? পুরাতন টোকেন আর কাজ করবে না।')">Rotate token</button>
        </form>

        <h2>Current Manifest</h2>
        <pre style="background:#f6f7f7;padding:14px;border:1px solid #dcdcde;max-width:900px;overflow:auto"><?php echo esc_html( wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></pre>

        <h2>Stored release files</h2>
        <?php if ( ! $files ) : ?>
            <p><em>কোনো release upload হয়নি এখনো।</em></p>
        <?php else : ?>
            <ul>
            <?php foreach ( $files as $f ) :
                $base = basename( $f );
                $u    = epbd_release_url() . '/' . $base;
                $size = size_format( filesize( $f ) );
                $when = mysql2date( 'Y-m-d H:i', date( 'Y-m-d H:i:s', filemtime( $f ) ) ); ?>
                <li><a href="<?php echo esc_url( $u ); ?>"><code><?php echo esc_html( $base ); ?></code></a> — <?php echo esc_html( $size ); ?> · <?php echo esc_html( $when ); ?></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2>Upload example (curl)</h2>
        <pre style="background:#0f172a;color:#e2e8f0;padding:14px;border-radius:6px;max-width:900px;overflow:auto;font-size:12px">curl -X POST "<?php echo esc_html( $release_u ); ?>" \
  -H "Authorization: Bearer <?php echo esc_html( $token ); ?>" \
  -F "slug=prolex-theme" \
  -F "version=3.5.34" \
  -F "changelog=fix: button hover" \
  -F "file=@prolex-theme.zip"</pre>
    </div>
    <?php
}

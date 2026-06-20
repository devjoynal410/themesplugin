<?php
/**
 * Themes Plugin Pixel Perfect — Unused Assets Scanner (v2)
 *
 * Triggers:
 *   1) Theme activation
 *   2) PROLEX_VERSION change (deploy)
 *   3) Asset folder fingerprint change (any add/update/delete in assets/**)
 *
 * Report (option `prolex_unused_report`):
 *   - version, scanned_at, candidates, unused[]
 *   - reference_map: { "<asset rel>": [ {file,line,snippet}, ... ] }
 *   - data_uri_refs: [ {file,line,kind,snippet} ]  (inline base64 image/font)
 *
 * JSON endpoint:  /wp-admin/index.php?epbd_unused_scan=1
 * Force re-scan:  /wp-admin/index.php?epbd_unused_scan=1&rescan=1
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------------
 * Triggers
 * ------------------------------------------------------------------------- */

function prolex_unused_assets_fingerprint() {
    if ( ! defined( 'PROLEX_DIR' ) ) return '';
    $root = trailingslashit( PROLEX_DIR );
    $dirs = array( 'assets/css', 'assets/js', 'assets/img', 'assets/images',
        'assets/icons', 'assets/products', 'assets/fonts', 'assets/admin' );
    $entries = array();
    foreach ( $dirs as $d ) {
        $abs = $root . $d;
        if ( ! is_dir( $abs ) ) continue;
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $abs, RecursiveDirectoryIterator::SKIP_DOTS ) );
        foreach ( $it as $f ) {
            if ( ! $f->isFile() ) continue;
            $p = $f->getPathname();
            // skip cache-bust variants so they don't fight themselves
            if ( preg_match( '/\.\d{6,}\.[a-z0-9]+$/i', $p ) ) continue;
            $entries[] = str_replace( $root, '', $p ) . '|' . $f->getSize() . '|' . $f->getMTime();
        }
    }
    sort( $entries );
    return md5( implode( "\n", $entries ) );
}

function prolex_unused_maybe_scan() {
    $last_ver = get_option( 'prolex_unused_scan_version' );
    $last_fp  = get_option( 'prolex_unused_scan_fingerprint' );
    $fp       = prolex_unused_assets_fingerprint();
    if ( $last_ver === PROLEX_VERSION && $last_fp === $fp ) return;
    add_action( 'shutdown', 'prolex_unused_run_scan', 99 );
}
add_action( 'admin_init', 'prolex_unused_maybe_scan' );
add_action( 'after_switch_theme', function () {
    delete_option( 'prolex_unused_scan_version' );
    delete_option( 'prolex_unused_scan_fingerprint' );
} );

/* ---------------------------------------------------------------------------
 * Config
 * ------------------------------------------------------------------------- */

function prolex_unused_scan_targets() {
    return apply_filters( 'prolex_unused_scan_targets', array(
        'inc/*.php',
        'assets/css/*.css',
        'assets/js/*.js',
        'template-parts/*.php',
        'template-parts/**/*.php',
        'parts/*.php',
        'assets/img/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/img/**/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/images/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/images/**/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/icons/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/icons/**/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/products/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/products/**/*.{png,jpg,jpeg,gif,svg,webp,avif,ico}',
        'assets/fonts/*.{woff,woff2,ttf,otf,eot}',
        'assets/fonts/**/*.{woff,woff2,ttf,otf,eot}',
        'assets/admin/*.{css,js}',
    ) );
}

function prolex_unused_allowlist() {
    return apply_filters( 'prolex_unused_allowlist', array(
        'inc/index.php',
        'template-parts/index.php',
        'parts/index.php',
        'assets/images/index.php',
        'assets/products/index.php',
        'assets/fonts/index.php',
        'assets/admin/index.php',
    ) );
}

/* ---------------------------------------------------------------------------
 * Scan
 * ------------------------------------------------------------------------- */

function prolex_unused_run_scan() {
    if ( ! defined( 'PROLEX_DIR' ) ) return;
    $root = trailingslashit( PROLEX_DIR );
    if ( ! is_dir( $root ) ) return;

    /* 1. Candidates */
    $candidates = array();
    foreach ( prolex_unused_scan_targets() as $glob ) {
        $globs = array( $glob );
        if ( strpos( $glob, '/**/' ) !== false ) {
            $globs[] = str_replace( '/**/', '/*/', $glob );
            $globs[] = str_replace( '/**/', '/', $glob );
        }
        foreach ( $globs as $g ) {
            foreach ( (array) glob( $root . $g, GLOB_BRACE ) as $abs ) {
                if ( is_file( $abs ) ) {
                    $rel = ltrim( str_replace( $root, '', $abs ), '/' );
                    $candidates[ $rel ] = true;
                }
            }
        }
    }
    $candidates = array_keys( $candidates );
    $allowlist  = array_flip( prolex_unused_allowlist() );
    $cache_bust = '/\.\d{6,}\.[a-z0-9]+$/i';

    /* 2. Source files to grep against */
    $src_files = array();
    $rii = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, RecursiveDirectoryIterator::SKIP_DOTS ) );
    foreach ( $rii as $f ) {
        $p = $f->getPathname();
        if ( strpos( $p, '/node_modules/' ) !== false ) continue;
        if ( strpos( $p, '/vendor/' ) !== false ) continue;
        $ext = strtolower( pathinfo( $p, PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, array( 'php', 'css', 'js', 'json', 'html', 'svg' ), true ) ) continue;
        $src_files[] = $p;
    }

    /* 3. Build token → candidate index */
    $tokens_for = function ( $rel ) {
        $base = basename( $rel );
        $stem = pathinfo( $rel, PATHINFO_FILENAME );
        $rel_no_ext = preg_replace( '/\.(php|css|js|png|jpe?g|gif|svg|webp|avif|ico|woff2?|ttf|otf|eot)$/i', '', $rel );
        $toks = array( $base, $rel_no_ext );
        if ( strpos( $stem, '-' ) !== false ) {
            $toks[] = dirname( $rel ) . '/' . strstr( $stem, '-', true );
        }
        return array_values( array_unique( $toks ) );
    };

    $token_index  = array(); // token => [ rel, ... ]
    $cand_tokens  = array(); // rel => [ tokens ]
    foreach ( $candidates as $rel ) {
        $toks = $tokens_for( $rel );
        $cand_tokens[ $rel ] = $toks;
        foreach ( $toks as $t ) {
            if ( $t === '' ) continue;
            $token_index[ $t ][] = $rel;
        }
    }

    /* 4. Walk source files: build reference map + collect data: URIs */
    $ref_map       = array_fill_keys( $candidates, array() );
    $data_uri_refs = array();
    $data_uri_seen = array();
    $data_uri_re   = '#data:(image/[a-z.+-]+|font/[a-z.+-]+|application/(?:x-)?font[a-z.+-]*);base64,[A-Za-z0-9+/=]{16,}#i';

    foreach ( $src_files as $p ) {
        $rel_p   = ltrim( str_replace( $root, '', $p ), '/' );
        $content = @file_get_contents( $p );
        if ( $content === false || $content === '' ) continue;

        // 4a. Asset references (only split lines once if any token hits)
        $lines = null;
        foreach ( $token_index as $tok => $rels ) {
            if ( strpos( $content, $tok ) === false ) continue;
            if ( $lines === null ) $lines = explode( "\n", $content );
            foreach ( $lines as $i => $line ) {
                if ( strpos( $line, $tok ) === false ) continue;
                foreach ( $rels as $cand ) {
                    if ( $cand === $rel_p ) continue; // self
                    $ref_map[ $cand ][] = array(
                        'file'    => $rel_p,
                        'line'    => $i + 1,
                        'snippet' => trim( mb_substr( $line, 0, 160 ) ),
                    );
                }
            }
        }

        // 4b. Inline base64 data: URIs
        if ( preg_match_all( $data_uri_re, $content, $m, PREG_OFFSET_CAPTURE ) ) {
            if ( $lines === null ) $lines = explode( "\n", $content );
            foreach ( $m[0] as $idx => $hit ) {
                $offset = $hit[1];
                $line_no = substr_count( substr( $content, 0, $offset ), "\n" ) + 1;
                $kind   = $m[1][ $idx ][0];
                $key    = $rel_p . ':' . $line_no . ':' . substr( $hit[0], 0, 40 );
                if ( isset( $data_uri_seen[ $key ] ) ) continue;
                $data_uri_seen[ $key ] = true;
                $data_uri_refs[] = array(
                    'file'    => $rel_p,
                    'line'    => $line_no,
                    'kind'    => $kind,
                    'bytes'   => strlen( $hit[0] ),
                    'snippet' => substr( $hit[0], 0, 80 ) . '…',
                );
            }
        }
    }

    /* 5. Determine unused (no external references) + cap ref_map entries */
    $unused = array();
    foreach ( $candidates as $rel ) {
        // cap to 25 refs per asset to keep option size sane
        if ( count( $ref_map[ $rel ] ) > 25 ) {
            $ref_map[ $rel ] = array_slice( $ref_map[ $rel ], 0, 25 );
        }
        if ( isset( $allowlist[ $rel ] ) ) continue;
            if ( apply_filters( 'prolex_unused_is_ignored', false, $rel ) ) continue;
        if ( preg_match( $cache_bust, $rel ) ) continue;
        if ( count( $ref_map[ $rel ] ) === 0 ) {
            $unused[] = array(
                'file'       => $rel,
                'size_bytes' => (int) @filesize( $root . $rel ),
                'stem'       => pathinfo( $rel, PATHINFO_FILENAME ),
            );
        }
    }

    $report = array(
        'version'        => PROLEX_VERSION,
        'scanned_at'     => current_time( 'mysql' ),
        'candidates'     => count( $candidates ),
        'unused'         => $unused,
        'data_uri_count' => count( $data_uri_refs ),
        'data_uri_refs'  => $data_uri_refs,
        'reference_map'  => $ref_map,
    );
    update_option( 'prolex_unused_report', $report, false );
    update_option( 'prolex_unused_scan_version', PROLEX_VERSION, false );
    update_option( 'prolex_unused_scan_fingerprint', prolex_unused_assets_fingerprint(), false );
}

/* ---------------------------------------------------------------------------
 * Endpoint + admin notice
 * ------------------------------------------------------------------------- */

function prolex_unused_endpoint() {
    if ( empty( $_GET['epbd_unused_scan'] ) ) return;
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( ! empty( $_GET['rescan'] ) ) {
        delete_option( 'prolex_unused_scan_version' );
        delete_option( 'prolex_unused_scan_fingerprint' );
        prolex_unused_run_scan();
    }
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    echo wp_json_encode( get_option( 'prolex_unused_report', array() ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
    exit;
}
add_action( 'admin_init', 'prolex_unused_endpoint' );

function prolex_unused_admin_notice() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $r = get_option( 'prolex_unused_report', array() );
    if ( empty( $r['unused'] ) ) return;
    $url = admin_url( 'index.php?epbd_unused_scan=1' );
    $cnt = count( $r['unused'] );
    $ver = isset( $r['version'] ) ? esc_html( $r['version'] ) : '';
    echo '<div class="notice notice-warning is-dismissible"><p><strong>Themes Plugin Theme:</strong> '
        . esc_html( sprintf( 'v%s স্ক্যানে %d টি unused ফাইল ধরা পড়েছে।', $ver, $cnt ) )
        . ' <a href="' . esc_url( $url ) . '" target="_blank">রিপোর্ট দেখুন (JSON)</a>'
        . ' | <a href="' . esc_url( add_query_arg( 'rescan', 1, $url ) ) . '">Re-scan</a></p></div>';
}
add_action( 'admin_notices', 'prolex_unused_admin_notice' );

/* ---------------------------------------------------------------------------
 * Configurable ignore patterns (admin UI)
 *
 * Site owner can add intentionally-unused files without touching code via:
 *   Tools → Themes Plugin Unused Scan
 *
 * Pattern formats (one per line, # for comments, blank lines ignored):
 *   inc/foo.php                       exact relative path
 *   assets/products/*.png             glob (* ? [..])
 *   assets/img/**\/*.svg              ** = any number of dirs
 *   /^assets\/legacy\//i              wrap in / … / for regex (flags optional)
 *
 * Both the scan loop AND the existing `prolex_unused_allowlist` filter use the
 * resulting patterns — so plug-and-play with code-based allowlists.
 * ------------------------------------------------------------------------- */

function prolex_unused_get_patterns() {
    $raw = (string) get_option( 'prolex_unused_ignore_patterns', '' );
    $out = array();
    foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
        $line = trim( $line );
        if ( $line === '' || $line[0] === '#' ) continue;
        $out[] = $line;
    }
    return $out;
}

function prolex_unused_glob_to_regex( $glob ) {
    // Detect explicit regex form: /pattern/flags
    if ( strlen( $glob ) > 1 && $glob[0] === '/' ) {
        $end = strrpos( $glob, '/' );
        if ( $end > 0 ) return $glob; // already a regex
    }
    // Translate glob → regex. Order matters: ** first.
    $g = str_replace( array( '\\', '.', '+', '(', ')', '|', '^', '$' ),
                      array( '\\\\','\\.','\\+','\\(','\\)','\\|','\\^','\\$' ), $glob );
    $g = str_replace( array( '**/', '**' ), array( '__DSTAR_S__', '__DSTAR__' ), $g );
    $g = str_replace( array( '*', '?' ), array( '[^/]*', '[^/]' ), $g );
    $g = str_replace( array( '__DSTAR_S__', '__DSTAR__' ), array( '(?:.*/)?', '.*' ), $g );
    return '#^' . $g . '$#i';
}

function prolex_unused_matches_any( $rel, $patterns ) {
    foreach ( $patterns as $p ) {
        $re = prolex_unused_glob_to_regex( $p );
        if ( @preg_match( $re, $rel ) === 1 ) return true;
    }
    return false;
}

/** Merge admin patterns into the existing code-based allowlist filter. */
add_filter( 'prolex_unused_allowlist', function ( $list ) {
    // Existing exact paths stay; pattern matches handled in run_scan via filter below.
    return $list;
} );

/** Inject pattern-based skips into the unused-detection loop. */
add_filter( 'prolex_unused_is_ignored', function ( $ignored, $rel ) {
    if ( $ignored ) return true;
    $patterns = prolex_unused_get_patterns();
    if ( ! $patterns ) return false;
    return prolex_unused_matches_any( $rel, $patterns );
}, 10, 2 );

/* ---------------------------------------------------------------------------
 * Settings page  (Tools → Themes Plugin Unused Scan)
 * ------------------------------------------------------------------------- */

function prolex_unused_settings_register() {
    register_setting( 'prolex_unused_group', 'prolex_unused_ignore_patterns', array(
        'type'              => 'string',
        'sanitize_callback' => 'wp_kses_post',
        'default'           => '',
    ) );
}
add_action( 'admin_init', 'prolex_unused_settings_register' );

function prolex_unused_settings_menu() {
    add_management_page(
        __( 'Themes Plugin Unused Scan', 'prolex' ),
        __( 'Themes Plugin Unused Scan', 'prolex' ),
        'manage_options',
        'epbd-unused-scan',
        'prolex_unused_settings_page'
    );
}
add_action( 'admin_menu', 'prolex_unused_settings_menu' );

function prolex_unused_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $r        = get_option( 'prolex_unused_report', array() );
    $patterns = (string) get_option( 'prolex_unused_ignore_patterns', '' );
    $json_url = admin_url( 'index.php?epbd_unused_scan=1' );
    $rescan   = add_query_arg( 'rescan', 1, $json_url );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Themes Plugin Unused Assets Scan', 'prolex' ); ?></h1>
        <p>
            <strong><?php esc_html_e( 'Last scan:', 'prolex' ); ?></strong>
            <?php echo esc_html( $r['scanned_at'] ?? '—' ); ?>
            &nbsp;|&nbsp;
            <strong><?php esc_html_e( 'Candidates:', 'prolex' ); ?></strong> <?php echo (int) ( $r['candidates'] ?? 0 ); ?>
            &nbsp;|&nbsp;
            <strong><?php esc_html_e( 'Unused:', 'prolex' ); ?></strong> <?php echo (int) ( isset( $r['unused'] ) ? count( $r['unused'] ) : 0 ); ?>
            &nbsp;|&nbsp;
            <strong><?php esc_html_e( 'Inline base64:', 'prolex' ); ?></strong> <?php echo (int) ( $r['data_uri_count'] ?? 0 ); ?>
            &nbsp;|&nbsp;
            <a href="<?php echo esc_url( $json_url ); ?>" target="_blank">JSON</a>
            &nbsp;|&nbsp;
            <a class="button button-secondary" href="<?php echo esc_url( $rescan ); ?>"><?php esc_html_e( 'Force Re-scan', 'prolex' ); ?></a>
        </p>

        <form method="post" action="options.php">
            <?php settings_fields( 'prolex_unused_group' ); ?>
            <h2><?php esc_html_e( 'Ignore patterns', 'prolex' ); ?></h2>
            <p class="description">
                <?php esc_html_e( 'এক লাইনে একটি pattern। গ্লোব (*, ?, **) সাপোর্টেড। `/…/i` দিয়ে wrap করলে regex হিসেবে treat হবে। # দিয়ে শুরু করলে কমেন্ট।', 'prolex' ); ?>
            </p>
            <p>
                <textarea name="prolex_unused_ignore_patterns" rows="10" cols="80" class="large-text code"
                    placeholder="# Examples&#10;assets/products/*.png&#10;assets/legacy/**&#10;/^inc\/experimental-/i"><?php echo esc_textarea( $patterns ); ?></textarea>
            </p>
            <?php submit_button( __( 'Save patterns', 'prolex' ) ); ?>
        </form>

        <?php if ( ! empty( $r['unused'] ) ) : ?>
            <h2><?php esc_html_e( 'Currently flagged unused', 'prolex' ); ?></h2>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e( 'File', 'prolex' ); ?></th><th><?php esc_html_e( 'Size', 'prolex' ); ?></th></tr></thead>
                <tbody>
                <?php foreach ( $r['unused'] as $u ) : ?>
                    <tr>
                        <td><code><?php echo esc_html( $u['file'] ); ?></code></td>
                        <td><?php echo esc_html( size_format( (int) $u['size_bytes'] ) ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

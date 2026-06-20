<?php
/**
 * CSS Telemetry — v3.9.97
 *
 * Reports at runtime whether the theme's main.css is actually present in
 * document.styleSheets on archive pages (Home, Blog, Themes, Plugins,
 * Shop, generic archives). The strict CSP introduced in v3.9.91 silently
 * dropped main.css for a while when the old preload+onload pattern was
 * still in use; this module exists so we catch any future regression
 * before users notice the broken grid layout.
 *
 * On a matching archive page the footer emits a nonced inline script that:
 *   1. Walks document.styleSheets and looks for /\/main\.[0-9.]*\.css/.
 *   2. Sends a small JSON payload to admin-ajax with action
 *      `prolex_css_telemetry` via navigator.sendBeacon (no blocking).
 *   3. Also console.warn()s when main.css is missing so devs see it
 *      immediately in DevTools.
 *
 * The PHP handler keeps the last 50 reports in option
 * `prolex_css_telemetry_log`, and a small admin page (Tools → CSS
 * Telemetry) shows them with a "Clear" button. A read-only JSON endpoint
 * is also exposed for monitoring at /wp-admin/admin-ajax.php?action=prolex_css_telemetry_dump
 * (requires manage_options).
 *
 * @package Prolex
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------
 * 1. Page predicate — is the current request an "archive" we care about?
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_css_telemetry_is_archive' ) ) {
    function prolex_css_telemetry_is_archive() {
        if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() ) return false;
        if ( is_front_page() || is_home() ) return true;
        if ( is_archive() || is_post_type_archive() || is_category() || is_tag() || is_tax() ) return true;
        // Custom WordPress page slugs used as listings.
        $slugs = array( 'blog', 'themes', 'plugins', 'shop', 'services' );
        if ( is_page() && in_array( get_post_field( 'post_name', get_queried_object_id() ), $slugs, true ) ) return true;
        return false;
    }
}

/* ---------------------------------------------------------------------
 * 2. Footer probe — nonced inline JS that checks main.css and beacons
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_css_telemetry_probe' ) ) {
    function prolex_css_telemetry_probe() {
        if ( ! prolex_css_telemetry_is_archive() ) return;

        $nonce_attr = '';
        if ( function_exists( 'prolex_csp_nonce' ) ) {
            $nonce_attr = ' nonce="' . esc_attr( prolex_csp_nonce() ) . '"';
        }
        $endpoint = esc_url_raw( admin_url( 'admin-ajax.php' ) );
        $action   = 'prolex_css_telemetry';
        $page     = esc_js( ltrim( wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ), '/' ) ?: 'home' );
        $tver     = defined( 'PROLEX_VERSION' ) ? PROLEX_VERSION : '0';

        // Inline script: probe + beacon. Wrapped in try/catch to never
        // break the page when telemetry itself fails.
        ?>
<script<?php echo $nonce_attr; ?>>
(function(){
  try{
    var endpoint = <?php echo wp_json_encode( $endpoint ); ?>;
    var page     = <?php echo wp_json_encode( $page ); ?>;
    var tver     = <?php echo wp_json_encode( $tver ); ?>;
    function probe(){
      var sheets = [], mainHref = null, respHref = null, total = 0;
      try {
        for (var i = 0; i < document.styleSheets.length; i++) {
          var s = document.styleSheets[i];
          var h = s && s.href ? s.href : null;
          total++;
          if (h) {
            sheets.push(h);
            if (!mainHref && /\/main\.[0-9.]*\.css(\?|$)/.test(h)) mainHref = h;
            if (!respHref && /\/responsive\.[0-9.]*\.css(\?|$)/.test(h)) respHref = h;
          }
        }
      } catch(e){}
      var grid = document.querySelector('.ph-grid');
      var gridDisplay = grid ? (getComputedStyle(grid).display || '') : '';
      var payload = {
        action: <?php echo wp_json_encode( $action ); ?>,
        page: page,
        tver: tver,
        main_present: mainHref ? 1 : 0,
        responsive_present: respHref ? 1 : 0,
        sheet_count: total,
        main_href: mainHref || '',
        grid_display: gridDisplay,
        viewport: (window.innerWidth || 0) + 'x' + (window.innerHeight || 0),
        ua: (navigator.userAgent || '').slice(0, 200)
      };
      if (!mainHref) {
        try { console.warn('[prolex-css-telemetry] main.css NOT in document.styleSheets', payload); } catch(e){}
      }
      try {
        var fd = new FormData();
        for (var k in payload) fd.append(k, String(payload[k]));
        if (navigator.sendBeacon) {
          navigator.sendBeacon(endpoint, fd);
        } else {
          fetch(endpoint, { method:'POST', body: fd, keepalive: true, credentials: 'same-origin' });
        }
      } catch(e){}
    }
    if (document.readyState === 'complete') { setTimeout(probe, 250); }
    else { window.addEventListener('load', function(){ setTimeout(probe, 250); }, { once: true }); }
  } catch(e){}
})();
</script>
        <?php
    }
}
add_action( 'wp_footer', 'prolex_css_telemetry_probe', 99 );

/* ---------------------------------------------------------------------
 * 3. AJAX receiver — stores last 50 reports
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_css_telemetry_receive' ) ) {
    function prolex_css_telemetry_receive() {
        $entry = array(
            't'                  => time(),
            'page'               => isset( $_POST['page'] ) ? sanitize_text_field( wp_unslash( $_POST['page'] ) ) : '',
            'tver'               => isset( $_POST['tver'] ) ? sanitize_text_field( wp_unslash( $_POST['tver'] ) ) : '',
            'main_present'       => isset( $_POST['main_present'] ) ? (int) $_POST['main_present'] : 0,
            'responsive_present' => isset( $_POST['responsive_present'] ) ? (int) $_POST['responsive_present'] : 0,
            'sheet_count'        => isset( $_POST['sheet_count'] ) ? (int) $_POST['sheet_count'] : 0,
            'main_href'          => isset( $_POST['main_href'] ) ? esc_url_raw( wp_unslash( $_POST['main_href'] ) ) : '',
            'grid_display'       => isset( $_POST['grid_display'] ) ? sanitize_text_field( wp_unslash( $_POST['grid_display'] ) ) : '',
            'viewport'           => isset( $_POST['viewport'] ) ? sanitize_text_field( wp_unslash( $_POST['viewport'] ) ) : '',
            'ua'                 => isset( $_POST['ua'] ) ? sanitize_text_field( wp_unslash( $_POST['ua'] ) ) : '',
            'ip'                 => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
        );
        $log = get_option( 'prolex_css_telemetry_log', array() );
        if ( ! is_array( $log ) ) $log = array();
        array_unshift( $log, $entry );
        $log = array_slice( $log, 0, 50 );
        update_option( 'prolex_css_telemetry_log', $log, false );

        // Aggregate fail counter for quick "is it broken?" check.
        if ( $entry['main_present'] === 0 ) {
            $fails = (int) get_option( 'prolex_css_telemetry_fail_count', 0 );
            update_option( 'prolex_css_telemetry_fail_count', $fails + 1, false );
        }
        wp_send_json_success( array( 'stored' => 1 ) );
    }
}
add_action( 'wp_ajax_prolex_css_telemetry',        'prolex_css_telemetry_receive' );
add_action( 'wp_ajax_nopriv_prolex_css_telemetry', 'prolex_css_telemetry_receive' );

/* ---------------------------------------------------------------------
 * 4. JSON dump endpoint (admins only)
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_css_telemetry_dump' ) ) {
    function prolex_css_telemetry_dump() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'forbidden', 403 );
        wp_send_json_success( array(
            'fail_count' => (int) get_option( 'prolex_css_telemetry_fail_count', 0 ),
            'log'        => get_option( 'prolex_css_telemetry_log', array() ),
        ) );
    }
}
add_action( 'wp_ajax_prolex_css_telemetry_dump', 'prolex_css_telemetry_dump' );

/* ---------------------------------------------------------------------
 * 5. Admin UI — Tools → CSS Telemetry
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_css_telemetry_admin_menu' ) ) {
    function prolex_css_telemetry_admin_menu() {
        add_management_page(
            'CSS Telemetry',
            'CSS Telemetry',
            'manage_options',
            'prolex-css-telemetry',
            'prolex_css_telemetry_admin_page'
        );
    }
}
add_action( 'admin_menu', 'prolex_css_telemetry_admin_menu' );

if ( ! function_exists( 'prolex_css_telemetry_admin_page' ) ) {
    function prolex_css_telemetry_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        if ( isset( $_POST['prolex_css_telemetry_clear'] ) && check_admin_referer( 'prolex_css_telemetry_clear' ) ) {
            delete_option( 'prolex_css_telemetry_log' );
            delete_option( 'prolex_css_telemetry_fail_count' );
            echo '<div class="notice notice-success"><p>Telemetry log cleared.</p></div>';
        }
        $log    = get_option( 'prolex_css_telemetry_log', array() );
        $fails  = (int) get_option( 'prolex_css_telemetry_fail_count', 0 );
        $total  = is_array( $log ) ? count( $log ) : 0;
        $missing = 0;
        if ( is_array( $log ) ) {
            foreach ( $log as $e ) { if ( empty( $e['main_present'] ) ) $missing++; }
        }
        ?>
        <div class="wrap">
            <h1>CSS Telemetry</h1>
            <p>Reports whether <code>main.css</code> is loaded in <code>document.styleSheets</code> on each archive page view. Used to catch CSP / loader regressions before they break the grid.</p>
            <p>
                <strong>Stored samples:</strong> <?php echo (int) $total; ?> (max 50) ·
                <strong>Missing in last 50:</strong> <?php echo (int) $missing; ?> ·
                <strong>Lifetime fail count:</strong> <?php echo (int) $fails; ?>
            </p>
            <form method="post" style="margin:12px 0;">
                <?php wp_nonce_field( 'prolex_css_telemetry_clear' ); ?>
                <button type="submit" name="prolex_css_telemetry_clear" class="button">Clear log</button>
                <a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=prolex_css_telemetry_dump' ) ); ?>" class="button" target="_blank">JSON dump</a>
            </form>
            <table class="widefat striped">
                <thead><tr>
                    <th>Time</th><th>Page</th><th>Theme</th><th>main.css</th><th>responsive.css</th>
                    <th>.ph-grid display</th><th>Sheets</th><th>Viewport</th>
                </tr></thead>
                <tbody>
                <?php if ( empty( $log ) ) : ?>
                    <tr><td colspan="8"><em>No reports yet. Visit an archive page to generate one.</em></td></tr>
                <?php else : foreach ( $log as $e ) :
                    $ok    = ! empty( $e['main_present'] );
                    $ok2   = ! empty( $e['responsive_present'] );
                    $disp  = isset( $e['grid_display'] ) ? $e['grid_display'] : '';
                    $disp_bad = ( $disp && strpos( $disp, 'grid' ) === false );
                ?>
                    <tr>
                        <td><?php echo esc_html( gmdate( 'Y-m-d H:i:s', (int) $e['t'] ) ); ?></td>
                        <td><code><?php echo esc_html( $e['page'] ?: '/' ); ?></code></td>
                        <td><?php echo esc_html( $e['tver'] ); ?></td>
                        <td style="color:<?php echo $ok ? '#1a7f37' : '#cf222e'; ?>;font-weight:600;"><?php echo $ok ? '✓ present' : '✗ MISSING'; ?></td>
                        <td style="color:<?php echo $ok2 ? '#1a7f37' : '#cf222e'; ?>;"><?php echo $ok2 ? '✓' : '✗'; ?></td>
                        <td style="color:<?php echo $disp_bad ? '#cf222e' : '#1a7f37'; ?>;"><?php echo esc_html( $disp ?: '—' ); ?></td>
                        <td><?php echo (int) $e['sheet_count']; ?></td>
                        <td><?php echo esc_html( $e['viewport'] ); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}

<?php
/**
 * EPBD Breadcrumb Schema Monitor
 *
 * Periodically fetches a list of key URLs, extracts any JSON-LD
 * BreadcrumbList structured data, validates it against the Google
 * Rich Results "Breadcrumb" requirements, and logs schema errors /
 * warnings to a WordPress option visible under Products → Breadcrumb Schema.
 *
 * Google does not expose a public Rich Results Test API, so we apply the
 * same structural checks Google documents at
 * https://developers.google.com/search/docs/appearance/structured-data/breadcrumb
 *
 * @package Prolex_Child
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'EPBD_BC_MON_OPT' ) )      { define( 'EPBD_BC_MON_OPT', 'epbd_bc_monitor_report' ); }
if ( ! defined( 'EPBD_BC_MON_URLS_OPT' ) ) { define( 'EPBD_BC_MON_URLS_OPT', 'epbd_bc_monitor_urls' ); }
if ( ! defined( 'EPBD_BC_MON_CRON' ) )     { define( 'EPBD_BC_MON_CRON', 'epbd_bc_monitor_cron' ); }

/* Dynamic default URL list — no hardcoded paths. */
function epbd_bc_monitor_default_urls() {
    $urls = array( home_url( '/' ) );

    $shop_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
    if ( $shop_id > 0 ) {
        $shop_url = get_permalink( $shop_id );
        if ( $shop_url ) { $urls[] = $shop_url; }
    }

    $products = get_posts( array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 5,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );
    foreach ( (array) $products as $pid ) {
        $link = get_permalink( $pid );
        if ( $link ) { $urls[] = $link; }
    }

    if ( taxonomy_exists( 'product_cat' ) ) {
        $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 3 ) );
        if ( ! is_wp_error( $terms ) ) {
            foreach ( $terms as $t ) {
                $link = get_term_link( $t );
                if ( ! is_wp_error( $link ) ) { $urls[] = $link; }
            }
        }
    }

    $cats = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true, 'number' => 2 ) );
    if ( ! is_wp_error( $cats ) ) {
        foreach ( $cats as $t ) {
            $link = get_term_link( $t );
            if ( ! is_wp_error( $link ) ) { $urls[] = $link; }
        }
    }

    return array_values( array_unique( array_filter( array_map( 'esc_url_raw', $urls ) ) ) );
}

function epbd_bc_monitor_get_urls() {
    $stored = get_option( EPBD_BC_MON_URLS_OPT, '' );
    if ( is_string( $stored ) && trim( $stored ) !== '' ) {
        $list = preg_split( '/\r\n|\r|\n/', $stored );
        $list = array_filter( array_map( 'trim', $list ) );
        if ( ! empty( $list ) ) { return array_values( $list ); }
    }
    return epbd_bc_monitor_default_urls();
}

/* Daily cron */
add_action( 'after_switch_theme', 'epbd_bc_monitor_schedule' );
add_action( 'init',               'epbd_bc_monitor_schedule' );
function epbd_bc_monitor_schedule() {
    if ( ! wp_next_scheduled( EPBD_BC_MON_CRON ) ) {
        wp_schedule_event( time() + 600, 'daily', EPBD_BC_MON_CRON );
    }
}
add_action( EPBD_BC_MON_CRON, 'epbd_bc_monitor_run' );

function epbd_bc_monitor_extract_jsonld( $html ) {
    $out = array();
    if ( ! is_string( $html ) || $html === '' ) { return $out; }
    if ( ! preg_match_all(
        '#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is',
        $html, $m
    ) ) {
        return $out;
    }
    foreach ( $m[1] as $raw ) {
        $raw = trim( $raw );
        if ( $raw === '' ) { continue; }
        $decoded = json_decode( $raw, true );
        if ( null === $decoded && json_last_error() !== JSON_ERROR_NONE ) {
            $out[] = array( '_parse_error' => json_last_error_msg(), '_raw' => mb_substr( $raw, 0, 240 ) );
            continue;
        }
        $out[] = $decoded;
    }
    return $out;
}

function epbd_bc_monitor_validate_breadcrumb( $node ) {
    $errors = array(); $warnings = array();

    if ( ! is_array( $node ) ) {
        return array( 'errors' => array( 'BreadcrumbList is not an object.' ), 'warnings' => array() );
    }

    $ctx = isset( $node['@context'] ) ? $node['@context'] : '';
    if ( is_array( $ctx ) ) { $ctx = isset( $ctx[0] ) ? $ctx[0] : ''; }
    if ( stripos( (string) $ctx, 'schema.org' ) === false ) {
        $warnings[] = '@context should reference schema.org (got: ' . wp_json_encode( $ctx ) . ').';
    }

    if ( empty( $node['itemListElement'] ) || ! is_array( $node['itemListElement'] ) ) {
        $errors[] = 'Missing required field "itemListElement".';
        return array( 'errors' => $errors, 'warnings' => $warnings );
    }

    $items = $node['itemListElement'];
    if ( count( $items ) < 1 ) { $errors[] = 'itemListElement is empty.'; }

    $seen = array(); $expected = 1; $n = count( $items );
    foreach ( $items as $idx => $li ) {
        $label = 'itemListElement[' . $idx . ']';
        if ( ! is_array( $li ) ) { $errors[] = $label . ' is not an object.'; $expected++; continue; }

        $type = isset( $li['@type'] ) ? (string) $li['@type'] : '';
        if ( $type !== 'ListItem' ) {
            $errors[] = $label . ' @type must be "ListItem" (got "' . $type . '").';
        }

        if ( ! isset( $li['position'] ) ) {
            $errors[] = $label . ' missing required "position".';
        } else {
            $pos = (int) $li['position'];
            if ( $pos < 1 ) { $errors[] = $label . ' position must be >= 1.'; }
            if ( isset( $seen[ $pos ] ) ) { $errors[] = $label . ' duplicate position "' . $pos . '".'; }
            $seen[ $pos ] = true;
            if ( $pos !== $expected ) {
                $warnings[] = $label . ' position ' . $pos . ' is not sequential (expected ' . $expected . ').';
            }
        }
        $expected++;

        $is_last = ( $idx === $n - 1 );

        $name = '';
        if ( ! empty( $li['name'] ) ) {
            $name = (string) $li['name'];
        } elseif ( isset( $li['item'] ) && is_array( $li['item'] ) && ! empty( $li['item']['name'] ) ) {
            $name = (string) $li['item']['name'];
        }
        if ( $name === '' ) { $errors[] = $label . ' missing required "name".'; }

        if ( ! $is_last ) {
            $item_url = '';
            if ( isset( $li['item'] ) ) {
                if ( is_string( $li['item'] ) ) {
                    $item_url = $li['item'];
                } elseif ( is_array( $li['item'] ) ) {
                    if ( ! empty( $li['item']['@id'] ) )     { $item_url = (string) $li['item']['@id']; }
                    elseif ( ! empty( $li['item']['url'] ) ) { $item_url = (string) $li['item']['url']; }
                }
            }
            if ( $item_url === '' ) {
                $errors[] = $label . ' non-final ListItem must provide "item" URL.';
            } elseif ( ! preg_match( '#^https?://#i', $item_url ) ) {
                $errors[] = $label . ' "item" URL must be absolute (got "' . $item_url . '").';
            }
        }
    }

    return array( 'errors' => $errors, 'warnings' => $warnings );
}

function epbd_bc_monitor_check_url( $url ) {
    $entry = array(
        'url' => $url, 'status' => 0, 'breadcrumbs' => 0,
        'errors' => array(), 'warnings' => array(),
        'checked_at' => current_time( 'mysql' ),
    );

    $res = wp_remote_get( $url, array(
        'timeout'    => 20,
        'redirection'=> 3,
        'user-agent' => 'EPBD-BreadcrumbMonitor/1.0 (+' . home_url( '/' ) . ')',
        'headers'    => array( 'Accept' => 'text/html' ),
        'sslverify'  => false,
    ) );

    if ( is_wp_error( $res ) ) {
        $entry['errors'][] = 'HTTP fetch failed: ' . $res->get_error_message();
        return $entry;
    }

    $code = (int) wp_remote_retrieve_response_code( $res );
    $entry['status'] = $code;
    if ( $code < 200 || $code >= 400 ) {
        $entry['errors'][] = 'Non-OK HTTP status ' . $code . '.';
        return $entry;
    }

    $body  = (string) wp_remote_retrieve_body( $res );
    $nodes = epbd_bc_monitor_extract_jsonld( $body );

    $bc_nodes = array();
    foreach ( $nodes as $nd ) {
        if ( isset( $nd['_parse_error'] ) ) {
            $entry['errors'][] = 'JSON-LD parse error: ' . $nd['_parse_error'];
            continue;
        }
        if ( isset( $nd['@type'] ) && $nd['@type'] === 'BreadcrumbList' ) { $bc_nodes[] = $nd; }
        if ( isset( $nd['@graph'] ) && is_array( $nd['@graph'] ) ) {
            foreach ( $nd['@graph'] as $g ) {
                if ( is_array( $g ) && isset( $g['@type'] ) && $g['@type'] === 'BreadcrumbList' ) {
                    $bc_nodes[] = $g;
                }
            }
        }
    }

    $entry['breadcrumbs'] = count( $bc_nodes );

    if ( $entry['breadcrumbs'] === 0 ) {
        $entry['warnings'][] = 'No BreadcrumbList JSON-LD found on this URL.';
        return $entry;
    }
    if ( $entry['breadcrumbs'] > 1 ) {
        $entry['warnings'][] = 'More than one BreadcrumbList block found (' . $entry['breadcrumbs'] . ').';
    }

    foreach ( $bc_nodes as $bc ) {
        $v = epbd_bc_monitor_validate_breadcrumb( $bc );
        $entry['errors']   = array_merge( $entry['errors'],   $v['errors'] );
        $entry['warnings'] = array_merge( $entry['warnings'], $v['warnings'] );
    }

    return $entry;
}

function epbd_bc_monitor_run() {
    $urls = epbd_bc_monitor_get_urls();
    $results = array(); $te = 0; $tw = 0;

    foreach ( $urls as $u ) {
        $r = epbd_bc_monitor_check_url( $u );
        $te += count( $r['errors'] );
        $tw += count( $r['warnings'] );
        $results[] = $r;
        if ( ! empty( $r['errors'] ) ) {
            error_log( '[EPBD-BC-Monitor] ERRORS on ' . $u . ' :: ' . implode( ' | ', $r['errors'] ) );
        }
    }

    $report = array(
        'ran_at'   => current_time( 'mysql' ),
        'count'    => count( $urls ),
        'errors'   => $te,
        'warnings' => $tw,
        'results'  => $results,
    );
    update_option( EPBD_BC_MON_OPT, $report, false );
    return $report;
}

/* Admin page under Products menu */
add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=product',
        'Breadcrumb Schema',
        '🍞 Breadcrumb Schema',
        'manage_options',
        'epbd-bc-monitor',
        'epbd_bc_monitor_render_page'
    );
} );

function epbd_bc_monitor_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }

    if ( isset( $_POST['epbd_bc_action'] ) && check_admin_referer( 'epbd_bc_monitor' ) ) {
        $action = sanitize_text_field( wp_unslash( $_POST['epbd_bc_action'] ) );
        if ( $action === 'save_urls' ) {
            $raw = isset( $_POST['epbd_bc_urls'] ) ? wp_unslash( $_POST['epbd_bc_urls'] ) : '';
            update_option( EPBD_BC_MON_URLS_OPT, $raw, false );
            echo '<div class="notice notice-success"><p>URL list saved.</p></div>';
        } elseif ( $action === 'run_now' ) {
            epbd_bc_monitor_run();
            echo '<div class="notice notice-success"><p>Validation run completed.</p></div>';
        } elseif ( $action === 'reset_urls' ) {
            delete_option( EPBD_BC_MON_URLS_OPT );
            echo '<div class="notice notice-success"><p>Reset to dynamic defaults.</p></div>';
        }
    }

    $report = get_option( EPBD_BC_MON_OPT, array() );
    $urls   = get_option( EPBD_BC_MON_URLS_OPT, '' );
    $next   = wp_next_scheduled( EPBD_BC_MON_CRON );
    ?>
    <div class="wrap">
        <h1>🍞 Breadcrumb Schema Monitor</h1>
        <p style="max-width:780px;color:#555">
            Periodically fetches the URLs below, extracts JSON-LD
            <code>BreadcrumbList</code> blocks, and validates them against the
            same structural rules Google checks in the Rich Results Test.
            Errors and warnings are logged here and to <code>error_log</code>.
        </p>

        <h2>Schedule</h2>
        <p>Next automatic run:
            <strong><?php echo $next ? esc_html( date_i18n( 'Y-m-d H:i:s', $next ) ) : 'not scheduled'; ?></strong>
            (daily)
        </p>

        <form method="post" style="margin:0 0 20px">
            <?php wp_nonce_field( 'epbd_bc_monitor' ); ?>
            <input type="hidden" name="epbd_bc_action" value="run_now">
            <?php submit_button( 'Run validation now', 'primary', 'submit', false ); ?>
        </form>

        <h2>URL list</h2>
        <p style="color:#666">One absolute URL per line. Leave blank to auto-use home / shop / recent products / categories.</p>
        <form method="post">
            <?php wp_nonce_field( 'epbd_bc_monitor' ); ?>
            <input type="hidden" name="epbd_bc_action" value="save_urls">
            <textarea name="epbd_bc_urls" rows="8" style="width:100%;max-width:780px;font-family:monospace"><?php
                echo esc_textarea( is_string( $urls ) ? $urls : '' );
            ?></textarea>
            <p>
                <?php submit_button( 'Save URLs', 'primary', 'submit', false ); ?>
                <button type="submit" name="epbd_bc_action" value="reset_urls" class="button" onclick="return confirm('Reset to dynamic defaults?')">Reset to defaults</button>
            </p>
        </form>

        <h2 style="margin-top:30px">Latest report</h2>
        <?php if ( empty( $report ) || empty( $report['results'] ) ) : ?>
            <p><em>No report yet. Click "Run validation now" to generate one.</em></p>
        <?php else : ?>
            <p>
                Ran at <strong><?php echo esc_html( $report['ran_at'] ); ?></strong>
                — <?php echo (int) $report['count']; ?> URLs,
                <span style="color:<?php echo $report['errors']   ? '#b32d2e' : '#1a7f37'; ?>"><?php echo (int) $report['errors']; ?> errors</span>,
                <span style="color:<?php echo $report['warnings'] ? '#9a6700' : '#1a7f37'; ?>"><?php echo (int) $report['warnings']; ?> warnings</span>.
            </p>
            <table class="widefat striped">
                <thead><tr>
                    <th>URL</th><th style="width:60px">HTTP</th><th style="width:60px">BC</th>
                    <th>Errors</th><th>Warnings</th>
                </tr></thead>
                <tbody>
                <?php foreach ( $report['results'] as $r ) : ?>
                    <tr>
                        <td><a href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r['url'] ); ?></a></td>
                        <td><?php echo (int) $r['status']; ?></td>
                        <td><?php echo (int) $r['breadcrumbs']; ?></td>
                        <td><?php if ( empty( $r['errors'] ) ) { echo '<span style="color:#1a7f37">✓</span>'; }
                            else { echo '<ul style="margin:0;padding-left:18px;color:#b32d2e">';
                            foreach ( $r['errors'] as $e ) { echo '<li>' . esc_html( $e ) . '</li>'; }
                            echo '</ul>'; } ?></td>
                        <td><?php if ( empty( $r['warnings'] ) ) { echo '<span style="color:#1a7f37">✓</span>'; }
                            else { echo '<ul style="margin:0;padding-left:18px;color:#9a6700">';
                            foreach ( $r['warnings'] as $w ) { echo '<li>' . esc_html( $w ) . '</li>'; }
                            echo '</ul>'; } ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin-top:18px;color:#666">
                Tip: paste any failing URL into
                <a href="https://search.google.com/test/rich-results" target="_blank" rel="noopener">Google Rich Results Test</a>
                for Google's own diagnosis.
            </p>
        <?php endif; ?>
    </div>
    <?php
}

add_action( 'switch_theme', function () {
    $ts = wp_next_scheduled( EPBD_BC_MON_CRON );
    if ( $ts ) { wp_unschedule_event( $ts, EPBD_BC_MON_CRON ); }
} );

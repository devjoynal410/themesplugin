<?php
/**
 * Themes Plugin Pixel Perfect — Auto Updater
 * Checks the self-hosted manifest endpoint for new versions.
 * Once installed, WP Admin → Themes will show "Update available" automatically.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Central manifest URL — GitHub Actions pushes new ZIPs here (themesplugin.net).
 * All sites (wherever this theme is active) check this URL for updates.
 * Admins can still override via Appearance → Theme Updates → Custom URL.
 */
define( 'PROLEX_UPDATE_URL_DEFAULT', 'https://themesplugin.net/wp-json/epbd/v1/manifest' );
// Back-compat: keep the constant defined for code that still references it.
if ( ! defined( 'PROLEX_UPDATE_URL' ) ) {
    define( 'PROLEX_UPDATE_URL', PROLEX_UPDATE_URL_DEFAULT );
}

/**
 * Resolve the active update manifest URL. Admin can override via
 * Appearance → Theme Updates → "Custom update URL". Empty / invalid
 * values fall back to the bundled default.
 */
function prolex_get_update_url() {
    $custom = trim( (string) get_option( 'prolex_custom_update_url', '' ) );
    if ( $custom !== '' && filter_var( $custom, FILTER_VALIDATE_URL ) ) {
        return esc_url_raw( $custom );
    }
    return PROLEX_UPDATE_URL_DEFAULT;
}

class Prolex_Theme_Updater {
    private $theme_slug;
    private $current_version;
    private $remote;

    public function __construct() {
        $this->theme_slug      = get_template(); // folder name
        $this->current_version = wp_get_theme( $this->theme_slug )->get( 'Version' );
        add_filter( 'pre_set_site_transient_update_themes', array( $this, 'check_for_update' ) );
        add_filter( 'themes_api', array( $this, 'themes_api_filter' ), 10, 3 );
        add_action( 'admin_init', array( $this, 'enable_auto_updates' ) );
        // Hard-force: WP-cron auto-update decision always says YES for this theme.
        add_filter( 'auto_update_theme', array( $this, 'force_auto_update' ), 10, 2 );
        // Track when WP actually installs an auto-update of this theme.
        add_action( 'upgrader_process_complete', array( $this, 'record_install_time' ), 10, 2 );
        // Email admin when a new version is detected (once per version).
        add_action( 'set_site_transient_update_themes', array( $this, 'maybe_notify_update_available' ) );
        // Email admin when an install completes (success or failure).
        add_action( 'upgrader_process_complete', array( $this, 'notify_install_result' ), 20, 2 );
        // Email admin with WP-cron auto-update results (includes failures).
        add_action( 'automatic_updates_complete', array( $this, 'notify_auto_update_results' ) );
    }

    private function get_remote() {
        if ( $this->remote !== null ) { return $this->remote; }
        $cache = get_transient( 'prolex_update_remote' );
        if ( $cache !== false ) { $this->remote = $cache; return $cache; }
        $res = wp_remote_get( prolex_get_update_url(), array( 'timeout' => 10, 'sslverify' => true ) );
        if ( is_wp_error( $res ) || wp_remote_retrieve_response_code( $res ) !== 200 ) {
            $this->remote = false; return false;
        }
        $data = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( ! is_array( $data ) || empty( $data['version'] ) ) { $this->remote = false; return false; }
        set_transient( 'prolex_update_remote', $data, 6 * HOUR_IN_SECONDS );
        update_option( 'prolex_last_remote_check', time(), false );
        $this->remote = $data;
        return $data;
    }

    public function remote_info() { return $this->get_remote(); }

    public function record_install_time( $upgrader, $hook_extra ) {
        if ( empty( $hook_extra['type'] ) || $hook_extra['type'] !== 'theme' ) { return; }
        if ( empty( $hook_extra['themes'] ) || ! is_array( $hook_extra['themes'] ) ) { return; }
        if ( ! in_array( $this->theme_slug, $hook_extra['themes'], true ) ) { return; }
        update_option( 'prolex_last_install_time', time(), false );
        update_option( 'prolex_last_install_version', wp_get_theme( $this->theme_slug )->get( 'Version' ), false );
    }

    /* ---------------- Notifications ---------------- */

    private function admin_recipients() {
        $emails = array( get_option( 'admin_email' ) );
        $emails = apply_filters( 'prolex_update_notify_recipients', $emails );
        return array_filter( array_unique( array_map( 'sanitize_email', $emails ) ) );
    }

    private function send_mail( $subject, $lines ) {
        $to = $this->admin_recipients();
        if ( empty( $to ) ) { return; }
        $site = wp_parse_url( home_url(), PHP_URL_HOST );
        $plain = "Site: " . home_url() . "\n"
               . "Theme: Themes Plugin Pixel Perfect (" . $this->theme_slug . ")\n"
               . "Time: " . date_i18n( 'Y-m-d H:i:s' ) . "\n\n"
               . implode( "\n", (array) $lines ) . "\n\n"
               . "Dashboard: " . admin_url( 'themes.php?page=prolex-theme-updates' );
        $full_subject = '[' . $site . '] ' . $subject;
        if ( function_exists( 'prolex_brand_email_html' ) ) {
            if ( ! defined( 'PROLEX_SENDING_HTML_MAIL' ) ) { define( 'PROLEX_SENDING_HTML_MAIL', true ); }
            wp_mail( $to, $full_subject, prolex_brand_email_html( $subject, $plain ) );
        } else {
            wp_mail( $to, $full_subject, $plain );
        }
    }

    /**
     * Public: send a sample notification to current recipients so admins can
     * verify deliverability before enabling auto-updates. Bypasses the
     * "notifications enabled" toggle so it can be used as a pre-flight check.
     * Returns array with status + recipients (or error message).
     */
    public function send_test_email() {
        // Bypass the disable toggle for the test only.
        $custom = (array) get_option( 'prolex_notify_emails', array() );
        $to     = ! empty( $custom )
            ? array_filter( array_map( 'sanitize_email', $custom ) )
            : array_filter( array( sanitize_email( get_option( 'admin_email' ) ) ) );

        if ( empty( $to ) ) {
            return array( 'ok' => false, 'error' => 'no_recipients' );
        }

        $site   = wp_parse_url( home_url(), PHP_URL_HOST );
        $remote = $this->get_remote();
        $latest = $remote && ! empty( $remote['version'] ) ? $remote['version'] : '(unavailable)';

        $subject = '[' . $site . '] [TEST] Theme update notification — preview';
        $body    = "This is a TEST notification from Themes Plugin Pixel Perfect.\n"
                 . "If you received this, real update notifications will reach you too.\n\n"
                 . "Site: " . home_url() . "\n"
                 . "Theme: Themes Plugin Pixel Perfect (" . $this->theme_slug . ")\n"
                 . "Installed version: v" . $this->current_version . "\n"
                 . "Latest remote version: v" . $latest . "\n"
                 . "Sent by: " . wp_get_current_user()->user_login . " at " . date_i18n( 'Y-m-d H:i:s' ) . "\n\n"
                 . "------- Sample notification preview -------\n"
                 . "Subject: [" . $site . "] Theme update available: v" . $latest . "\n"
                 . "Body: A new version of the theme is available. WP-Cron will auto-install within ~12 hours.\n"
                 . "-------------------------------------------\n\n"
                 . "Dashboard: " . admin_url( 'themes.php?page=prolex-theme-updates' );

        if ( function_exists( 'prolex_brand_email_html' ) ) {
            if ( ! defined( 'PROLEX_SENDING_HTML_MAIL' ) ) { define( 'PROLEX_SENDING_HTML_MAIL', true ); }
            $sent = wp_mail( $to, $subject, prolex_brand_email_html( 'Test notification', $body ) );
        } else {
            $sent = wp_mail( $to, $subject, $body );
        }
        return array(
            'ok'         => (bool) $sent,
            'recipients' => $to,
            'error'      => $sent ? null : 'wp_mail_failed',
        );
    }

    /**
     * Fires after the update_themes transient is set. If our theme has a
     * pending update we haven't emailed about yet, send the notification.
     */
    public function maybe_notify_update_available( $transient ) {
        if ( empty( $transient->response[ $this->theme_slug ] ) ) { return; }
        $new_version = $transient->response[ $this->theme_slug ]['new_version'];
        $notified    = get_option( 'prolex_notified_version', '' );
        if ( $notified === $new_version ) { return; } // already emailed for this version

        $remote    = $this->get_remote();
        $changelog = $remote && ! empty( $remote['changelog'] ) ? $remote['changelog'] : '(none)';
        $this->send_mail(
            'Theme update available: v' . $new_version,
            array(
                "A new version of the theme is available.",
                "Installed: v" . $this->current_version,
                "Available: v" . $new_version,
                "",
                "Changelog: " . $changelog,
                "",
                "Auto-update is enabled — WP-Cron will install it within ~12 hours.",
            )
        );
        update_option( 'prolex_notified_version', $new_version, false );
    }

    /**
     * Fires on any upgrader run. We email manual installs here; auto-update
     * results are also covered by notify_auto_update_results (with failure detail).
     */
    public function notify_install_result( $upgrader, $hook_extra ) {
        if ( empty( $hook_extra['type'] ) || $hook_extra['type'] !== 'theme' ) { return; }
        if ( empty( $hook_extra['themes'] ) || ! is_array( $hook_extra['themes'] ) ) { return; }
        if ( ! in_array( $this->theme_slug, $hook_extra['themes'], true ) ) { return; }

        $skin   = isset( $upgrader->skin ) ? $upgrader->skin : null;
        $result = isset( $upgrader->result ) ? $upgrader->result : null;
        $failed = is_wp_error( $result ) || ( $skin && ! empty( $skin->result ) && is_wp_error( $skin->result ) );
        $new_v  = wp_get_theme( $this->theme_slug )->get( 'Version' );

        if ( $failed ) {
            $err = is_wp_error( $result ) ? $result->get_error_message()
                 : ( $skin && is_wp_error( $skin->result ) ? $skin->result->get_error_message() : 'Unknown error' );
            $this->send_mail(
                'Theme update FAILED',
                array( "The theme update did not complete.", "Error: " . $err, "Installed version remains: v" . $new_v )
            );
        } else {
            $this->send_mail(
                'Theme updated to v' . $new_v,
                array( "The theme was updated successfully.", "New version: v" . $new_v )
            );
        }
    }

    /**
     * Auto-update result hook — fires after WP-cron runs. Reports per-theme
     * pass/fail for OUR theme, including the WP_Error if it failed.
     */
    public function notify_auto_update_results( $results ) {
        if ( empty( $results['theme'] ) || ! is_array( $results['theme'] ) ) { return; }
        foreach ( $results['theme'] as $update ) {
            $slug = is_object( $update->item ?? null ) && isset( $update->item->theme )
                  ? $update->item->theme : '';
            if ( $slug !== $this->theme_slug ) { continue; }

            if ( ! empty( $update->result ) && is_wp_error( $update->result ) ) {
                $this->send_mail(
                    'Auto-update FAILED',
                    array( "WP-Cron tried to auto-install the theme update but failed.",
                           "Error: " . $update->result->get_error_message(),
                           "WP will retry on the next cron run." )
                );
            } else {
                $v = wp_get_theme( $this->theme_slug )->get( 'Version' );
                $this->send_mail(
                    'Auto-update SUCCESS: v' . $v,
                    array( "WP-Cron silently auto-installed the theme update.", "New version: v" . $v )
                );
            }
        }
    }

    public function check_for_update( $transient ) {
        if ( empty( $transient->checked ) ) { return $transient; }
        // Admin opted out of update notices entirely.
        if ( get_option( 'prolex_disable_update_notice', 0 ) ) { return $transient; }
        $remote = $this->get_remote();
        if ( ! $remote ) { return $transient; }
        if ( version_compare( $this->current_version, $remote['version'], '<' ) ) {
            $transient->response[ $this->theme_slug ] = array(
                'theme'       => $this->theme_slug,
                'new_version' => $remote['version'],
                'url'         => isset( $remote['details_url'] ) ? $remote['details_url'] : '',
                'package'     => $remote['download_url'],
                'requires'    => isset( $remote['requires'] ) ? $remote['requires'] : '',
                'requires_php'=> isset( $remote['requires_php'] ) ? $remote['requires_php'] : '',
            );
        }

        // ---- Child theme support ----
        // If the manifest carries a `child_theme` block, also register a
        // pending update for the active stylesheet when its installed
        // version is older than the remote one. This lets WP's standard
        // update flow (and our one-click handler) upgrade the child too.
        if ( ! empty( $remote['child_theme'] ) && is_array( $remote['child_theme'] ) ) {
            $child       = $remote['child_theme'];
            $child_slug  = ! empty( $child['slug'] ) ? sanitize_key( $child['slug'] ) : '';
            $child_pkg   = ! empty( $child['download_url'] ) ? esc_url_raw( $child['download_url'] ) : '';
            $child_ver   = ! empty( $child['version'] ) ? (string) $child['version'] : '';
            $stylesheet  = get_stylesheet();
            // Only inject when the child is actually installed AND active as
            // the current stylesheet (avoid polluting other sites' transients).
            if ( $child_slug && $child_pkg && $child_ver && $child_slug === $stylesheet ) {
                $installed = wp_get_theme( $child_slug )->get( 'Version' );
                if ( $installed && version_compare( $installed, $child_ver, '<' ) ) {
                    $transient->response[ $child_slug ] = array(
                        'theme'        => $child_slug,
                        'new_version'  => $child_ver,
                        'url'          => isset( $remote['details_url'] ) ? $remote['details_url'] : '',
                        'package'      => $child_pkg,
                        'requires'     => isset( $child['requires'] ) ? $child['requires'] : ( isset( $remote['requires'] ) ? $remote['requires'] : '' ),
                        'requires_php' => isset( $child['requires_php'] ) ? $child['requires_php'] : ( isset( $remote['requires_php'] ) ? $remote['requires_php'] : '' ),
                    );
                }
            }
        }

        return $transient;
    }

    public function themes_api_filter( $result, $action, $args ) {
        if ( $action !== 'theme_information' ) { return $result; }
        if ( empty( $args->slug ) ) { return $result; }
        $remote = $this->get_remote();
        if ( ! $remote ) { return $result; }
        // Parent theme info
        if ( $args->slug === $this->theme_slug ) {
            return (object) array(
                'name'         => 'Themes Plugin Pixel Perfect',
                'slug'         => $this->theme_slug,
                'version'      => $remote['version'],
                'download_link'=> $remote['download_url'],
                'sections'     => array( 'changelog' => isset( $remote['changelog'] ) ? esc_html( $remote['changelog'] ) : '' ),
            );
        }
        // Child theme info (when manifest provides a child_theme block)
        if ( ! empty( $remote['child_theme'] ) && is_array( $remote['child_theme'] )
             && ! empty( $remote['child_theme']['slug'] )
             && $args->slug === $remote['child_theme']['slug'] ) {
            $child = $remote['child_theme'];
            return (object) array(
                'name'         => isset( $child['name'] ) ? $child['name'] : 'Themes Plugin Pixel Perfect Child',
                'slug'         => $child['slug'],
                'version'      => isset( $child['version'] ) ? $child['version'] : '',
                'download_link'=> isset( $child['download_url'] ) ? $child['download_url'] : '',
                'sections'     => array( 'changelog' => isset( $child['changelog'] ) && is_string( $child['changelog'] )
                                                          ? esc_html( $child['changelog'] )
                                                          : ( isset( $remote['changelog'] ) ? esc_html( $remote['changelog'] ) : '' ) ),
            );
        }
        return $result;
    }

    public function enable_auto_updates() {
        $auto     = (array) get_site_option( 'auto_update_themes', array() );
        $disabled = (bool) get_option( 'prolex_disable_update_notice', 0 );
        if ( $disabled ) {
            // Admin opted out: also remove our slug from the WP auto-update list
            // so the Themes screen accurately reflects "will NOT auto-update".
            if ( in_array( $this->theme_slug, $auto, true ) ) {
                $auto = array_values( array_diff( $auto, array( $this->theme_slug ) ) );
                update_site_option( 'auto_update_themes', $auto );
            }
            return;
        }
        if ( ! in_array( $this->theme_slug, $auto, true ) ) {
            $auto[] = $this->theme_slug;
            update_site_option( 'auto_update_themes', array_values( array_unique( $auto ) ) );
        }
    }

    /**
     * Force WP to auto-install updates for this theme, even if admin toggled it off.
     * Other themes keep their normal behavior.
     */
    public function force_auto_update( $update, $item ) {
        $slug = is_object( $item ) && isset( $item->theme ) ? $item->theme
              : ( is_array( $item ) && isset( $item['theme'] ) ? $item['theme'] : '' );
        if ( $slug === $this->theme_slug ) {
            // If admin disabled the update notice, also stop WP-Cron from
            // silently auto-installing — "disable" should fully disable.
            if ( get_option( 'prolex_disable_update_notice', 0 ) ) {
                return false;
            }
            return true;
        }
        return $update;
    }
}

new Prolex_Theme_Updater();

// Manual "check now" link: ?prolex_force_update_check=1
// Synchronously re-fetches the manifest, forces WP to recompute its theme
// update transient, then sends the admin to update-core.php where the
// "Update available" entry is immediately actionable.
add_action( 'admin_init', function() {
    if ( ! isset( $_GET['prolex_force_update_check'] ) ) { return; }
    if ( ! is_admin() || ! current_user_can( 'update_themes' ) ) { return; }

    // Hard-clear our cache and WP's themes-update transient.
    delete_transient( 'prolex_update_remote' );
    delete_site_transient( 'update_themes' );

    // Pull the manifest right now so get_remote() repopulates the cache.
    if ( class_exists( 'Prolex_Theme_Updater' ) ) {
        $u = new Prolex_Theme_Updater();
        $u->remote_info();
    }
    // Ask WP to re-run its theme update check (fires our check_for_update filter).
    if ( function_exists( 'wp_update_themes' ) ) { wp_update_themes(); }

    // update-core.php shows the actionable "Update" button for every theme
    // with a pending update — much more useful than themes.php after a check.
    wp_safe_redirect( add_query_arg( 'prolex_checked', '1', admin_url( 'update-core.php' ) ) );
    exit;
} );

// Friendly notice on update-core.php after a forced check.
add_action( 'admin_notices', function() {
    if ( empty( $_GET['prolex_checked'] ) ) { return; }
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || $screen->id !== 'update-core' ) { return; }
    $slug    = get_template();
    $latest  = '';
    $trans   = get_site_transient( 'update_themes' );
    if ( $trans && ! empty( $trans->response[ $slug ]['new_version'] ) ) {
        $latest = $trans->response[ $slug ]['new_version'];
    }
    if ( $latest ) {
        echo '<div class="notice notice-warning"><p><strong>Themes Plugin Pixel Perfect:</strong> '
           . sprintf( esc_html__( 'Update available — v%s. Click "Update Themes" below to install.', 'prolex' ), esc_html( $latest ) )
           . '</p></div>';
    } else {
        echo '<div class="notice notice-success"><p><strong>Themes Plugin Pixel Perfect:</strong> '
           . esc_html__( 'You are running the latest version. No update available.', 'prolex' )
           . '</p></div>';
    }
} );

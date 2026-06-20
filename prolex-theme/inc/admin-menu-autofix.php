<?php
/**
 * Themes Plugin Pixel Perfect — Admin Menu Self-Healing Auto-Fix
 *
 * Runs every admin_menu load (priority 9999, after every plugin) and:
 *   1. Hides known-stale / blocklisted submenu pages outright.
 *   2. Detects duplicate `page=<slug>` entries that appear under more than
 *      one parent and keeps only the canonical parent (preferred location).
 *      The duplicates are removed via remove_submenu_page(), so the original
 *      plugin code is never touched — purely defensive cleanup.
 *   3. Logs every removal to option `prolex_menu_autofix_log` (rolling last
 *      100 entries) so site owners can audit what got hidden and why.
 *
 * Audit log is viewable at:  /wp-admin/index.php?epbd_menu_log=1
 * (manage_options only; returns JSON).
 *
 * Both the blocklist and canonical-parent map are filterable so the child
 * theme / future code can extend without editing this file.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Canonical parent for known-duplicated page slugs.
 *  key = submenu page slug, value = parent file/slug to KEEP.
 *  Any other parent that registers the same slug will be removed. */
function prolex_menu_canonical_parents() {
    return apply_filters( 'prolex_menu_canonical_parents', array(
        'epbd-coupons'      => 'tools.php',
        'epbd-store-credit' => 'tools.php',
    ) );
}

/** Submenu pages to ALWAYS hide regardless of parent.
 *  Format: array of [ parent_slug, page_slug ] pairs. Use '*' for parent to
 *  strip the slug from every parent it appears under. */
function prolex_menu_blocklist() {
    return apply_filters( 'prolex_menu_blocklist', array(
        // Themes Plugin ACR plugin's redundant Coupons screen.
        array( 'epbd-acr', 'epbd-acr-coupons' ),
        // Themes Plugin Checkout plugin's duplicate Coupons / unused Plans.
        array( 'epbd',     'epbd-coupons' ),
        array( 'epbd',     'epbd-plans'   ),
        // Wildcard: kill epbd-plans wherever it lives (top-level fallback handled below).
        array( '*',        'epbd-plans'   ),
    ) );
}

/** Top-level menu slugs to remove entirely (rare — use sparingly). */
function prolex_menu_toplevel_blocklist() {
    return apply_filters( 'prolex_menu_toplevel_blocklist', array(
        // 'epbd-plans',  // uncomment if Plans ever shows up as top-level
    ) );
}

function prolex_menu_autofix_log( $entry ) {
    $log = get_option( 'prolex_menu_autofix_log', array() );
    if ( ! is_array( $log ) ) $log = array();
    $entry['time'] = current_time( 'mysql' );
    $log[] = $entry;
    // Rolling window — keep last 100 entries.
    if ( count( $log ) > 100 ) $log = array_slice( $log, -100 );
    update_option( 'prolex_menu_autofix_log', $log, false );
}

function prolex_menu_autofix() {
    global $submenu, $menu;
    if ( ! is_array( $submenu ) ) return;

    $removed_this_run = array();

    // ── 1. Blocklist ────────────────────────────────────────────────
    foreach ( prolex_menu_blocklist() as $pair ) {
        list( $parent, $page ) = $pair;
        if ( $parent === '*' ) {
            // Strip from every parent that has this page slug.
            foreach ( array_keys( $submenu ) as $p ) {
                if ( prolex_menu_has_page( $p, $page ) ) {
                    remove_submenu_page( $p, $page );
                    $removed_this_run[] = array( 'reason' => 'blocklist', 'parent' => $p, 'page' => $page );
                }
            }
        } else {
            if ( prolex_menu_has_page( $parent, $page ) ) {
                remove_submenu_page( $parent, $page );
                $removed_this_run[] = array( 'reason' => 'blocklist', 'parent' => $parent, 'page' => $page );
            }
        }
    }

    // ── 2. Top-level blocklist ──────────────────────────────────────
    foreach ( prolex_menu_toplevel_blocklist() as $slug ) {
        if ( prolex_menu_has_toplevel( $slug ) ) {
            remove_menu_page( $slug );
            $removed_this_run[] = array( 'reason' => 'toplevel-blocklist', 'parent' => '(root)', 'page' => $slug );
        }
    }

    // ── 3. Duplicate detector with canonical-parent map ─────────────
    // Build map: page_slug => [ parents... ]
    $page_parents = array();
    foreach ( $submenu as $parent => $items ) {
        if ( ! is_array( $items ) ) continue;
        foreach ( $items as $item ) {
            // $item[2] is the menu_slug / page slug.
            if ( ! isset( $item[2] ) ) continue;
            $slug = (string) $item[2];
            // Skip raw file links (contain .php) — those are real WP screens, not page= duplicates.
            if ( strpos( $slug, '.php' ) !== false ) continue;
            $page_parents[ $slug ][] = (string) $parent;
        }
    }

    $canonical = prolex_menu_canonical_parents();
    foreach ( $page_parents as $slug => $parents ) {
        $parents = array_unique( $parents );
        if ( count( $parents ) < 2 ) continue;
        $keep = isset( $canonical[ $slug ] ) ? $canonical[ $slug ] : $parents[0];
        foreach ( $parents as $p ) {
            if ( $p === $keep ) continue;
            remove_submenu_page( $p, $slug );
            $removed_this_run[] = array(
                'reason' => 'duplicate',
                'parent' => $p,
                'page'   => $slug,
                'kept'   => $keep,
            );
        }
    }

    // ── 4. Log (only if something was actually removed) ─────────────
    if ( ! empty( $removed_this_run ) ) {
        // Dedupe within this run.
        $sig = array();
        foreach ( $removed_this_run as $r ) {
            $k = $r['parent'] . '|' . $r['page'] . '|' . $r['reason'];
            if ( isset( $sig[ $k ] ) ) continue;
            $sig[ $k ] = true;
            prolex_menu_autofix_log( $r );
        }
    }
}
add_action( 'admin_menu', 'prolex_menu_autofix', 9999 );

function prolex_menu_has_page( $parent, $page ) {
    global $submenu;
    if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) return false;
    foreach ( $submenu[ $parent ] as $item ) {
        if ( isset( $item[2] ) && $item[2] === $page ) return true;
    }
    return false;
}

function prolex_menu_has_toplevel( $slug ) {
    global $menu;
    if ( ! is_array( $menu ) ) return false;
    foreach ( $menu as $m ) {
        if ( isset( $m[2] ) && $m[2] === $slug ) return true;
    }
    return false;
}

/** Audit-log viewer: /wp-admin/index.php?epbd_menu_log=1 (admin only, JSON). */
function prolex_menu_autofix_log_endpoint() {
    if ( empty( $_GET['epbd_menu_log'] ) ) return;
    if ( ! current_user_can( 'manage_options' ) ) return;
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    $log = get_option( 'prolex_menu_autofix_log', array() );
    echo wp_json_encode( array(
        'count'   => is_array( $log ) ? count( $log ) : 0,
        'entries' => is_array( $log ) ? array_reverse( $log ) : array(),
    ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
    exit;
}
add_action( 'admin_init', 'prolex_menu_autofix_log_endpoint' );

/** Direct-URL killswitch: even if someone types
 *  /wp-admin/admin.php?page=epbd-coupons in the address bar, deny render.
 *  Blocklisted pages → wp_die(403). Duplicate pages (with a canonical parent)
 *  accessed from the WRONG parent → 302 redirect to the canonical URL.
 *  This makes hidden pages effectively "removed" — no callback fires from
 *  the menu nor from manual URL access. */
function prolex_menu_autofix_killswitch() {
    if ( empty( $_GET['page'] ) ) return;
    $page = sanitize_key( wp_unslash( $_GET['page'] ) );

    // 1) Hard block: blocklisted (page-only check; parent '*' or matching).
    global $pagenow;
    foreach ( prolex_menu_blocklist() as $pair ) {
        list( $parent, $slug ) = $pair;
        if ( $slug !== $page ) continue;
        if ( $parent === '*' ) {
            wp_die( esc_html__( 'এই পেজটি Themes Plugin থিম থেকে রিমুভ করা হয়েছে।', 'prolex' ), 403 );
        }
        // Parent-scoped block: only deny when the URL actually targets that parent.
        // admin.php?page=<slug> means parent menu is the one whose slug equals <slug>
        // OR a top-level slug — we approximate via $pagenow + post_type query var.
        $post_type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
        $url_parent = ( $pagenow === 'admin.php' ) ? '' /* unknown top-level */
                    : ( $post_type ? 'edit.php?post_type=' . $post_type : $pagenow );
        // admin.php callers — assume parent is the plugin's top-level (blocklist parent).
        if ( $pagenow === 'admin.php' || $url_parent === $parent ) {
            wp_die( esc_html__( 'এই পেজটি Themes Plugin থিম থেকে রিমুভ করা হয়েছে।', 'prolex' ), 403 );
        }
    }

    // 2) Redirect duplicates to their canonical parent.
    $canonical = prolex_menu_canonical_parents();
    if ( ! isset( $canonical[ $page ] ) ) return;
    $canonical_parent = $canonical[ $page ];
    $here = $pagenow . '?page=' . $page; // best-effort current location signature
    $post_type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
    $effective_parent = $post_type ? 'edit.php?post_type=' . $post_type : $pagenow;
    if ( $effective_parent === $canonical_parent ) return; // already canonical, render normally
    // Wrong parent → redirect.
    $target = admin_url( $canonical_parent . ( strpos( $canonical_parent, '?' ) !== false ? '&' : '?' ) . 'page=' . $page );
    wp_safe_redirect( $target );
    exit;
}
add_action( 'admin_init', 'prolex_menu_autofix_killswitch', 1 );

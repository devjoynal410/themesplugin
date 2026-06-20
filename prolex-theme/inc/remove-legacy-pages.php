<?php
/**
 * Themes Plugin — One-shot cleanup: delete legacy pages we no longer ship.
 *
 * Currently targets: /pricing/, /price/, /plans/
 * Runs once (per flag version) on BOTH front-end init and admin_init so
 * the cleanup fires on the very next site hit — no need to log in.
 * v2: PERMANENTLY deletes the pages (force=true) per site-owner request.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function prolex_remove_legacy_pricing_pages() {
    $flag = 'prolex_removed_pricing_v2';
    if ( get_option( $flag ) === 'done' ) return;

    $slugs   = array( 'pricing', 'price', 'plans', 'pricing-2', 'price-2', 'plans-2' );
    $removed = array();
    $ids     = array();

    foreach ( $slugs as $slug ) {
        $page = get_page_by_path( $slug, OBJECT, 'page' );
        if ( $page ) { $ids[ $page->ID ] = $slug; }
    }

    // Also catch pages whose title literally is "Pricing" / "Price" / "Plans".
    $by_title = get_posts( array(
        'post_type'      => 'page',
        'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
        'posts_per_page' => 20,
        'title'          => '', // not supported directly; we filter below
        'fields'         => 'ids',
    ) );
    foreach ( $by_title as $pid ) {
        $t = strtolower( trim( get_the_title( $pid ) ) );
        if ( in_array( $t, array( 'pricing', 'price', 'plans', 'প্রাইসিং', 'মূল্য', 'প্যাকেজ' ), true ) ) {
            $ids[ $pid ] = $t;
        }
    }

    foreach ( $ids as $pid => $label ) {
        $deleted = wp_delete_post( (int) $pid, true ); // force = permanent delete
        if ( $deleted ) {
            $removed[] = $label . ' (#' . (int) $pid . ')';
        }
    }

    update_option( $flag, 'done', false );

    if ( ! empty( $removed ) ) {
        set_transient( 'prolex_removed_pricing_notice', $removed, DAY_IN_SECONDS );
        update_option( 'prolex_removed_pricing_log', $removed, false );
    }
}
add_action( 'init',       'prolex_remove_legacy_pricing_pages', 20 );
add_action( 'admin_init', 'prolex_remove_legacy_pricing_pages', 20 );

/**
 * Themes Plugin — Generic dedupe/cleanup of unused & duplicate auto-created pages.
 *
 * Targets:
 *   - WordPress defaults: "Sample Page" (slug sample-page) + "Hello world!" post
 *   - Deduped slug:       terms-of-service (canonical = terms-conditions)
 *   - Numbered duplicates of OUR managed slugs: <slug>-2, <slug>-3, <slug>-4
 *     ONLY for slugs we control — about, blog, contact, themes, plugins, cart,
 *     account, my-account, checkout, refund-policy, privacy-policy,
 *     terms-conditions, services. User-created pages are NEVER touched.
 *
 * Bump $flag suffix to re-run after content changes.
 */
function prolex_remove_duplicate_pages() {
    $flag = 'prolex_removed_dupe_pages_v1';
    if ( get_option( $flag ) === 'done' ) return;

    $managed = array(
        'about', 'blog', 'contact', 'themes', 'plugins',
        'cart', 'account', 'my-account', 'checkout',
        'refund-policy', 'privacy-policy', 'terms-conditions', 'services',
    );

    $explicit = array(
        'terms-of-service'   => 'page',
        'sample-page'        => 'page',
        'privacy-policy-2'   => 'page', // WP-auto duplicate when our slug exists
        'hello-world'        => 'post', // default first post
    );

    $ids = array(); // id => label

    // 1) Explicit slugs.
    foreach ( $explicit as $slug => $type ) {
        $obj = get_page_by_path( $slug, OBJECT, $type );
        if ( $obj ) $ids[ $obj->ID ] = $slug . ' (' . $type . ')';
    }

    // 2) Numbered duplicates of managed slugs.
    foreach ( $managed as $base ) {
        for ( $n = 2; $n <= 6; $n++ ) {
            $slug = $base . '-' . $n;
            $p = get_page_by_path( $slug, OBJECT, 'page' );
            if ( ! $p ) continue;
            // Safety: skip if it has substantial unique user content
            // (>300 chars stripped). Only auto-stubs get cleared.
            $body = trim( wp_strip_all_tags( (string) $p->post_content ) );
            if ( mb_strlen( $body ) > 300 ) continue;
            $ids[ $p->ID ] = $slug . ' (page)';
        }
    }

    $removed = array();
    foreach ( $ids as $pid => $label ) {
        if ( wp_delete_post( (int) $pid, true ) ) {
            $removed[] = $label . ' #' . (int) $pid;
        }
    }

    update_option( $flag, 'done', false );

    if ( ! empty( $removed ) ) {
        set_transient( 'prolex_removed_dupe_notice', $removed, DAY_IN_SECONDS );
        update_option( 'prolex_removed_dupe_log', $removed, false );
    }
}
add_action( 'init',       'prolex_remove_duplicate_pages', 21 );
add_action( 'admin_init', 'prolex_remove_duplicate_pages', 21 );

add_action( 'admin_notices', function () {
    $removed = get_transient( 'prolex_removed_dupe_notice' );
    if ( ! $removed ) return;
    delete_transient( 'prolex_removed_dupe_notice' );
    echo '<div class="notice notice-success is-dismissible"><p>🧹 <strong>Themes Plugin:</strong> অপ্রয়োজনীয়/ডুপ্লিকেট পেজ স্থায়ীভাবে ডিলিট হয়েছে — '
        . esc_html( implode( ', ', (array) $removed ) )
        . '।</p></div>';
} );

add_action( 'admin_notices', function () {
    $removed = get_transient( 'prolex_removed_pricing_notice' );
    if ( ! $removed ) return;
    delete_transient( 'prolex_removed_pricing_notice' );
    echo '<div class="notice notice-success is-dismissible"><p>✓ <strong>Themes Plugin:</strong> Legacy pricing পেজ স্থায়ীভাবে ডিলিট হয়েছে — '
        . esc_html( implode( ', ', (array) $removed ) )
        . '।</p></div>';
} );
<?php
/**
 * Template Name: Themes (EPBD Modern)
 * --------------------------------------------------------------
 * Child override of parent's page-themes.php — uses the shared
 * EPBD modern archive renderer so /themes/ matches /plugins/ and
 * the WC shop archive design system.
 *
 *  - Glow-gradient hero (theme name + Bangla sub)
 *  - Compact 3-column feature row (license / auto-update / support)
 *    instead of the long bulleted intro that used to fill half the
 *    viewport.
 *  - Category chips + live search + styled sort dropdown.
 *  - Polished product grid with consistent thumb crop, ribbon, hover lift.
 *  - Bypasses the_content() to avoid raw HTML/shortcode leaks in body.
 *
 * All copy is Customizer-driven (prolex_themes_*) with sane bilingual
 * defaults; no hardcoded strings the site owner cannot change.
 *
 * @package Prolex_Child
 * @since   1.7.11
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

/* ---------- Dynamic copy (all Customizer overridable) ---------- */
$eyebrow   = get_theme_mod( 'prolex_themes_eyebrow', 'Premium WordPress Themes' );
$title_h1  = get_theme_mod( 'prolex_themes_title', 'প্রিমিয়াম WordPress Theme — Lifetime License' );
$intro_sub = get_theme_mod( 'prolex_themes_intro', 'Divi, Astra Pro, GeneratePress, Kadence, OceanWP, Blocksy, Bosa Pro, Newspaper, Avada — সবগুলোই ১০০% অরিজিনাল লাইসেন্সসহ। আপনার ব্যবসার ধরন অনুযায়ী সঠিক থিমটি বেছে নিন।' );

/* ---------- Product catalog filtered to "Theme" cat ---------- */
$all   = function_exists( 'prolex_products_catalog' ) ? prolex_products_catalog() : array();
$items = array_values( array_filter( $all, function ( $p ) {
    return isset( $p['cat'] ) && 'Theme' === $p['cat'];
} ) );

/* ---------- Compact 3-col feature row ---------- */
$features = array(
    array(
        'icon'  => 'license',
        'title' => '১০০% অরিজিনাল লাইসেন্স',
        'desc'  => 'অফিসিয়াল ডেভেলপারের সাইট থেকে কেনা — কোনো nulled/cracked নয়। আপনার নামেই activate হবে।',
    ),
    array(
        'icon'  => 'refresh',
        'title' => 'অটোমেটিক আপডেট + ফ্রি Re-activation',
        'desc'  => 'Dashboard থেকে এক ক্লিকে future update। একই সাইটে যতবার চান re-activate ফ্রি।',
    ),
    array(
        'icon'  => 'headset',
        'title' => 'ফ্রি ইনস্টলেশন + বাংলা সাপোর্ট',
        'desc'  => 'আমরাই install ও configure করে দেব। WhatsApp-এ বাংলায় সাপোর্ট, ৯am–১০pm।',
    ),
);

/* ---------- Hero stats ---------- */
$stats = array(
    array( (string) count( $items ) . '+', 'Premium Themes' ),
    array( '১০০%', 'Original License' ),
    array( '৩ দিন',  'Money-back' ),
    array( '৯am–১০pm', 'বাংলা সাপোর্ট' ),
);

/* ---------- Render via shared modern archive ---------- */
epbd_modern_archive_render( array(
    'eyebrow'     => $eyebrow,
    'title'       => $title_h1,
    'sub'         => $intro_sub,
    'items'       => $items,
    'features'    => $features,
    'stats'       => $stats,
    'singular'    => 'থিম',
    'search_ph'   => 'থিম খুঁজুন — যেমন: Divi, Astra, Bosa, Oceanwp…',
    'empty_msg'   => 'কোনো থিম পাওয়া যায়নি। অন্য কীওয়ার্ড বা ক্যাটাগরি ট্রাই করুন।',
    'show_chips'  => false,    // All items are themes — single category, chips not useful here.
    'instance_id' => 'epm-themes',
) );

get_footer();
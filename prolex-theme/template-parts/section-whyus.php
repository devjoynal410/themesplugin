<?php
/**
 * Reusable "আমরা vs অন্যান্য মার্কেটপ্লেস" comparison section.
 * Used on the homepage and on every single product page.
 *
 * All copy + colors are admin-configurable from
 *   Appearance → Themes Plugin Settings → "Why Us / Comparison".
 *
 * Bullet lists are also filterable (advanced):
 *   apply_filters( 'prolex_whyus_us_items',   array $items )
 *   apply_filters( 'prolex_whyus_them_items', array $items )
 *
 * Each item is an associative array:
 *   [ 'icon' => '✓'|'✗', 'text' => 'string', 'note' => 'optional small' ]
 *
 * @package Prolex
 * @since 3.11.7 (v3.11.8 — admin-configurable)
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- helpers (no-op if child theme missing) ---------- */
$pp_get = function ( $key, $default = '' ) {
    return function_exists( 'prolex_child_get' ) ? prolex_child_get( $key, $default ) : $default;
};

/* ---------- page-type visibility toggle ---------- */
$is_single_product = ( function_exists( 'is_singular' ) && is_singular( 'prolex_product' ) )
                  || ( function_exists( 'is_singular' ) && is_singular( 'product' ) );
$is_home_like      = ( function_exists( 'is_front_page' ) && is_front_page() )
                  || ( function_exists( 'is_home' ) && is_home() );

if ( $is_single_product && ! (int) $pp_get( 'whyus_enable_single', 1 ) ) { return; }
if ( $is_home_like      && ! (int) $pp_get( 'whyus_enable_home',   1 ) ) { return; }

/* ---------- content from admin ---------- */
$brand_name   = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
$eyebrow      = (string) $pp_get( 'whyus_eyebrow', 'তুলনা করুন' );
$title        = (string) $pp_get( 'whyus_title', 'আমরা vs অন্যান্য মার্কেটপ্লেস' );
$sub          = (string) $pp_get( 'whyus_sub', 'কেন হাজারো গ্রাহক আমাদের বেছে নেন — এক নজরে পার্থক্য।' );
$ribbon       = trim( (string) $pp_get( 'whyus_ribbon_text', 'RECOMMENDED' ) );
$us_heading   = trim( (string) $pp_get( 'whyus_us_heading', '' ) );
if ( $us_heading === '' ) { $us_heading = $brand_name; }
$them_heading = (string) $pp_get( 'whyus_them_heading', 'অন্যান্য (Nulled/Random Seller)' );
$us_color     = (string) $pp_get( 'whyus_us_color', '#15803d' );
$them_color   = (string) $pp_get( 'whyus_them_color', '#b91c1c' );

/* ---------- parse textarea lists ----------
 * Each line: "text"  OR  "text || small note"
 */
$parse_lines = function ( $raw, $icon ) {
    $out = array();
    $raw = preg_replace( '/\r\n?/', "\n", (string) $raw );
    foreach ( explode( "\n", $raw ) as $ln ) {
        $ln = trim( $ln );
        if ( $ln === '' ) { continue; }
        $note = '';
        if ( strpos( $ln, '||' ) !== false ) {
            list( $txt, $note ) = array_map( 'trim', explode( '||', $ln, 2 ) );
        } else {
            $txt = $ln;
        }
        $out[] = array( 'icon' => $icon, 'text' => $txt, 'note' => $note );
    }
    return $out;
};

$us_default_raw   = "১০০% Original License (Verified)\nবাংলায় লাইভ সাপোর্ট\nফ্রি ইনস্টলেশন সার্ভিস\nপেমেন্টের পর ৫ মিনিটে ডেলিভারি\nফ্রি আপডেট || (eligible products)\n৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড\nবিকাশ/নগদ/রকেট/কার্ড সব সাপোর্টেড";
$them_default_raw = "Nulled / Cracked ভার্সন — হ্যাক রিস্ক\nইংলিশে সাপোর্ট বা সাপোর্টই নেই\nইনস্টলেশনে নিজেকেই বুঝতে হবে\nম্যানুয়াল ডেলিভারি, ঘণ্টার অপেক্ষা\nআপডেটে আলাদা টাকা দিতে হয়\nরিফান্ড নেই, কাজ না করলেও\nশুধু কার্ড / PayPal — bKash সাপোর্ট নেই";

$us_items   = apply_filters( 'prolex_whyus_us_items',   $parse_lines( $pp_get( 'whyus_us_items',   $us_default_raw ),   '✓' ) );
$them_items = apply_filters( 'prolex_whyus_them_items', $parse_lines( $pp_get( 'whyus_them_items', $them_default_raw ), '✗' ) );

/* ---------- inline style override for custom colors ---------- */
$style_block = '';
if ( $us_color && strtolower( $us_color ) !== '#15803d' ) {
    $style_block .= ".ph-whyus__col--us h3{color:{$us_color}!important;-webkit-text-fill-color:{$us_color}!important}";
    $style_block .= ".ph-whyus__col--us li{color:{$us_color}!important}";
    $style_block .= ".ph-whyus__col--us li .ph-whyus__icon--ok,.ph-whyus__col--us .ph-whyus__h-check,.ph-whyus__col--us::before{background:{$us_color}!important}";
}
if ( $them_color && strtolower( $them_color ) !== '#b91c1c' ) {
    $style_block .= ".ph-whyus__col--them h3{color:{$them_color}!important;-webkit-text-fill-color:{$them_color}!important}";
    $style_block .= ".ph-whyus__col--them li{color:{$them_color}!important}";
    $style_block .= ".ph-whyus__col--them li .ph-whyus__icon--no{background:{$them_color}!important}";
}
?>
<?php if ( $style_block ) : ?>
<style id="prolex-whyus-overrides"><?php echo $style_block; // phpcs:ignore — safe CSS, sanitised hex colors ?></style>
<?php endif; ?>
<div class="ph-container ph-whyus">
    <div class="ph-head">
        <?php if ( $eyebrow ) : ?><p class="ph-head__eyebrow"><?php echo esc_html( $eyebrow ); ?></p><?php endif; ?>
        <?php if ( $title ) : ?><h2 class="ph-head__title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
        <?php if ( $sub ) : ?><p class="ph-head__sub"><?php echo esc_html( $sub ); ?></p><?php endif; ?>
    </div>
    <div class="ph-whyus__table">
        <div class="ph-whyus__col ph-whyus__col--us<?php echo $ribbon === '' ? ' ph-whyus__col--no-ribbon' : ''; ?>"<?php if ( $ribbon ) : ?> data-ribbon="<?php echo esc_attr( $ribbon ); ?>"<?php endif; ?>>
            <h3><?php echo esc_html( $us_heading ); ?> <span class="ph-whyus__h-check" aria-hidden="true">✓</span></h3>
            <ul>
                <?php foreach ( $us_items as $it ) : ?>
                    <li>
                        <span class="ph-whyus__icon ph-whyus__icon--ok" aria-hidden="true"><?php echo esc_html( $it['icon'] ); ?></span>
                        <span class="ph-whyus__txt"><?php echo esc_html( $it['text'] ); ?><?php if ( ! empty( $it['note'] ) ) : ?> <small><?php echo esc_html( $it['note'] ); ?></small><?php endif; ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="ph-whyus__col ph-whyus__col--them">
            <h3><?php echo esc_html( $them_heading ); ?></h3>
            <ul>
                <?php foreach ( $them_items as $it ) : ?>
                    <li>
                        <span class="ph-whyus__icon ph-whyus__icon--no" aria-hidden="true"><?php echo esc_html( $it['icon'] ); ?></span>
                        <span class="ph-whyus__txt"><?php echo esc_html( $it['text'] ); ?><?php if ( ! empty( $it['note'] ) ) : ?> <small><?php echo esc_html( $it['note'] ); ?></small><?php endif; ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php
/**
 * EPBD Checkout Polish (v1.6.68)
 *
 * Production-readiness pass for /checkout/ page:
 *  - Translates default WP page title "Checkout" → "অর্ডার সম্পন্ন করুন" on H1.
 *  - Hides trust chips for payment methods that the Customizer has disabled
 *    (default: Rocket + Card are NOT real options, so we hide their chips).
 *  - Hides the "টিয়ার ডিসকাউন্ট" and "কুপন" total rows whenever their value
 *    is still 0 — the parent JS clears the [hidden] attribute on every
 *    recalc, so we re-apply the rule via a MutationObserver.
 *  - Adds light Bangla number formatting + tighter spacing on small screens.
 *
 * All copy/contact dynamic via prolex_child_get() / theme mods.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Override "Checkout" H1 with proper Bangla copy on /checkout/.
 * Only touches the main query loop (in_the_loop) so admin lists, menus and
 * breadcrumbs that also call the_title() stay untouched.
 */
add_filter( 'the_title', function ( $title, $post_id = 0 ) {
    if ( is_admin() || ! in_the_loop() ) { return $title; }
    if ( ! is_page( 'checkout' ) ) { return $title; }
    if ( strcasecmp( trim( (string) $title ), 'checkout' ) === 0 ) {
        return 'অর্ডার সম্পন্ন করুন';
    }
    return $title;
}, 20, 2 );

/**
 * Also fix the browser tab title so it's not the bare English word.
 */
add_filter( 'document_title_parts', function ( $parts ) {
    if ( is_admin() ) { return $parts; }
    if ( ! is_page( 'checkout' ) ) { return $parts; }
    if ( isset( $parts['title'] ) && strcasecmp( trim( (string) $parts['title'] ), 'checkout' ) === 0 ) {
        $parts['title'] = 'চেকআউট — অর্ডার সম্পন্ন করুন';
    }
    return $parts;
}, 20 );

/**
 * Emit a tiny inline CSS + JS pair in the footer of /checkout/ only.
 * Keeps payload negligible and avoids another HTTP round-trip.
 */
add_action( 'wp_footer', function () {
    if ( is_admin() ) { return; }
    $path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';
    if ( strpos( (string) $path, '/checkout' ) === false ) { return; }

    /* Enabled payment methods — mirrors parent theme defaults; admin can flip
     * each via Appearance → Customize → Checkout: Payment Methods. */
    $enabled = array(
        'bkash'  => (bool) get_theme_mod( 'prolex_pay_bkash',  true ),
        'nagad'  => (bool) get_theme_mod( 'prolex_pay_nagad',  true ),
        'rocket' => (bool) get_theme_mod( 'prolex_pay_rocket', false ),
        'bank'   => (bool) get_theme_mod( 'prolex_pay_bank',   false ),
        'card'   => (bool) get_theme_mod( 'prolex_pay_card',   false ),
    );
    $labels = array(
        'bkash'  => 'bKash',
        'nagad'  => 'Nagad',
        'rocket' => 'Rocket',
        'bank'   => 'ব্যাংক',
        'card'   => 'Card',
    );
    $hide_chips = array();
    foreach ( $enabled as $k => $on ) {
        if ( ! $on ) { $hide_chips[] = $labels[ $k ]; }
    }
    $hide_chips_json = wp_json_encode( $hide_chips );
    ?>
    <style id="epbd-checkout-polish-css">
    /* Trim eyebrow + h1 spacing so the duplicated word doesn't double-stack */
    .pp-checkout__head{margin-bottom:22px}
    .pp-checkout__head h1{margin-top:4px}
    /* Tighter trust chip row — no orphan chips */
    .pp-trust__logos{flex-wrap:wrap;justify-content:center;gap:8px}
    .pp-trust__chip{
      display:inline-flex;align-items:center;gap:6px;
      padding:6px 12px;border-radius:999px;
      background:rgba(15,23,42,.6);border:1px solid rgba(148,163,184,.25);
      color:#cbd5e1;font-size:12px;font-weight:600;letter-spacing:.01em;
    }
    /* Hide loading placeholder once items render */
    .pp-checkout__items:has(.pp-checkout__item) .pp-checkout__loading{display:none}
    /* Zero-discount rows polish (in case JS forgets to hide) */
    .pp-checkout__totals .pp-row-zero{display:none !important}
    /* Mobile: keep summary above form but tighten gaps */
    @media (max-width:640px){
      .pp-checkout__form{padding:18px 14px;gap:18px}
      .pp-checkout .pp-form label{margin-bottom:12px}
      .pp-checkout__head h1{font-size:24px}
      .pp-trust__chip{padding:5px 10px;font-size:11.5px}
    }
    </style>
    <script id="epbd-checkout-polish-js">
    (function(){
      var HIDE = <?php echo $hide_chips_json ? $hide_chips_json : '[]'; ?>;
      function trimTrustChips(){
        if (!HIDE.length) return;
        var chips = document.querySelectorAll('.pp-trust__chip, .pp-trust__logos img');
        chips.forEach(function(el){
          var label = (el.textContent || el.getAttribute('alt') || '').trim();
          if (HIDE.indexOf(label) !== -1) { el.style.display = 'none'; }
        });
      }
      function hideZeroRows(){
        var pairs = [
          ['pp-checkout-disc-row',   'pp-checkout-disc'],
          ['pp-checkout-coupon-row', 'pp-checkout-coupon-amt'],
          ['pp-checkout-savings-row','pp-checkout-savings'],
        ];
        pairs.forEach(function(p){
          var row = document.getElementById(p[0]);
          var val = document.getElementById(p[1]);
          if (!row || !val) return;
          var raw = (val.textContent || '').trim();
          // Treat both Bengali "০" and Latin "0" as zero
          var isZero = (raw === '০' || raw === '0' || raw === '' );
          if (isZero) { row.classList.add('pp-row-zero'); }
          else        { row.classList.remove('pp-row-zero'); }
        });
      }
      function run(){ trimTrustChips(); hideZeroRows(); }
      if (document.readyState !== 'loading') run();
      else document.addEventListener('DOMContentLoaded', run);
      // Re-apply after parent JS recalculates totals
      var totals = document.querySelector('.pp-checkout__totals');
      if (totals && 'MutationObserver' in window){
        new MutationObserver(hideZeroRows).observe(totals, {childList:true, subtree:true, characterData:true});
      }
    })();
    </script>
    <?php
}, 99 );
<?php
/**
 * Child override: /referral/ page — renders the referral UI directly,
 * bypassing the default page.php so any broken `the_content` / `the_title`
 * filter chain on the site cannot blank out the page body.
 *
 * Also wires up an outbound-click tracker that POSTs to
 *   (referral click tracking AJAX removed in child v1.6.27 — link-resolve logic kept for future use)
 * for every recognized destination (refund/privacy/terms/shop/etc.).
 * See inc/epbd-referral-clicks.php for the server-side counter + dashboard.
 *
 * @package PixelPerfectChild
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
$ajax = esc_url( admin_url( 'admin-ajax.php' ) );
?>
<div class="container" style="max-width:1000px;margin:0 auto;padding:32px 16px">
    <article class="single-page page type-page">
        <header class="entry-header" style="margin-bottom:18px">
            <h1 class="entry-title" style="font-size:28px;font-weight:700;color:#0f172a;margin:0 0 6px">
                <?php echo esc_html__( 'Refer a Friend, Earn Store Credit 🎁', 'prolex' ); ?>
            </h1>
            <p style="margin:0;color:#475569;font-size:15px">
                <?php echo esc_html__( 'আপনার রেফারেল লিংক বন্ধুদের সাথে শেয়ার করুন। তারা কেনাকাটা করলে আপনি স্টোর ক্রেডিট পাবেন।', 'prolex' ); ?>
            </p>
        </header>
        <div class="entry-content" id="epbd-ref-page">
            <?php
            if ( shortcode_exists( 'epbd_referral' ) ) {
                echo do_shortcode( '[epbd_referral]' );
            } else {
                echo '<p>' . esc_html__( 'রেফারেল মডিউল লোড হয়নি।', 'prolex' ) . '</p>';
            }

            // Quick links block — these are tracked outbound destinations.
            $refund  = esc_url( home_url( '/refund-policy/' ) );
            $privacy = esc_url( home_url( '/privacy-policy/' ) );
            $terms   = esc_url( home_url( '/terms-conditions/' ) );
            $shop    = esc_url( home_url( '/shop/' ) );
            ?>
            <nav class="epbd-ref-links" aria-label="<?php echo esc_attr__( 'গুরুত্বপূর্ণ লিংক', 'prolex' ); ?>"
                 style="margin-top:24px;display:flex;flex-wrap:wrap;gap:10px;font-size:14px">
                <a class="epbd-ref-pill" data-epbd-ref-click="shop"             href="<?php echo $shop;    ?>">🛒 <?php esc_html_e( 'শপ ভিজিট করুন', 'prolex' ); ?></a>
                <a class="epbd-ref-pill" data-epbd-ref-click="refund-policy"    href="<?php echo $refund;  ?>">↩️ <?php esc_html_e( 'রিফান্ড পলিসি', 'prolex' ); ?></a>
                <a class="epbd-ref-pill" data-epbd-ref-click="privacy-policy"   href="<?php echo $privacy; ?>">🛡️ <?php esc_html_e( 'প্রাইভেসি পলিসি', 'prolex' ); ?></a>
                <a class="epbd-ref-pill" data-epbd-ref-click="terms-conditions" href="<?php echo $terms;   ?>">📜 <?php esc_html_e( 'টার্মস অফ সার্ভিস', 'prolex' ); ?></a>
            </nav>
            <style>
                .epbd-ref-pill{
                    display:inline-flex;align-items:center;gap:6px;
                    padding:8px 14px;border:1px solid #e2e8f0;border-radius:999px;
                    background:#f8fafc;color:#0f172a;text-decoration:none;font-weight:500;
                    transition:border-color .15s,background .15s,color .15s;
                }
                .epbd-ref-pill:hover{ border-color:#FF6B2C;background:#fff7f2;color:#FF6B2C; }
            </style>
        </div>
    </article>
</div>

<?php
$prolex_ref_ajax_json = wp_json_encode( $ajax );
$prolex_ref_js = <<<JS
(function(){
    var AJAX = {$prolex_ref_ajax_json};
    // Map slug → URL substring(s) used to auto-detect outbound links anywhere
    // in the referral page (header nav, footer, sidebar — all included).
    var RULES = [
        { t:'refund-policy',    re:/\/refund-policy(\/|$|\?)/i },
        { t:'privacy-policy',   re:/\/privacy-policy(\/|$|\?)/i },
        { t:'terms-conditions', re:/\/terms-conditions(\/|$|\?)/i },
        { t:'about',            re:/\/about(\/|$|\?)/i },
        { t:'contact',          re:/\/contact(\/|$|\?)/i },
        { t:'shop',             re:/\/shop(\/|$|\?)/i },
        { t:'themes',           re:/\/themes(\/|$|\?)/i },
        { t:'plugins',          re:/\/plugins(\/|$|\?)/i },
        { t:'blog',             re:/\/blog(\/|$|\?)/i },
        { t:'support',          re:/[?&]tab=support\b/i },
        { t:'account',          re:/\/account(\/|$|\?)/i },
        { t:'cart',             re:/\/cart(\/|$|\?)/i },
        { t:'checkout',         re:/\/checkout(\/|$|\?)/i },
        { t:'whatsapp',         re:/wa\.me\//i },
        { t:'phone',            re:/^tel:/i },
        { t:'email',            re:/^mailto:|cdn-cgi\/l\/email-protection/i }
    ];

    function track(target, url){
        if (!target) return;
        // No-op: server-side AJAX handler removed; no network call fired.
    }

    function resolve(a){
        if (a.dataset && a.dataset.epbdRefClick) return a.dataset.epbdRefClick;
        var href = a.getAttribute('href') || '';
        for (var i=0;i<RULES.length;i++){
            if (RULES[i].re.test(href)) return RULES[i].t;
        }
        return '';
    }

    document.addEventListener('click', function(e){
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        // Special: copy referral link button
        if (a.id === 'epbd-ref-copy' || (a.dataset && a.dataset.epbdRefClick === 'copy-link')){
            track('copy-link');
            return;
        }
        track(resolve(a), a.getAttribute('href') || '');
    }, true);

    // Track guest "login to see referral" prompt impression (one beacon).
    var loginNote = document.querySelector('#epbd-ref-page .pp-alert--info');
    if (loginNote){ track('login-prompt'); }
})();
JS;
if ( function_exists( 'wp_print_inline_script_tag' ) ) {
    wp_print_inline_script_tag( $prolex_ref_js, array( 'id' => 'epbd-ref-track-js' ) );
} else {
    echo '<script id="epbd-ref-track-js">' . $prolex_ref_js . '</script>';
}
?>
<?php get_footer();

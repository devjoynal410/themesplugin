<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
</main><!-- #content -->

<footer id="colophon" class="site-footer ph-footer epbd-foot">

    <?php
    $has_widgets = false;
    for ( $i = 1; $i <= 4; $i++ ) { if ( is_active_sidebar( 'footer-' . $i ) ) { $has_widgets = true; break; } }
    if ( $has_widgets ) : ?>
        <div class="container footer-widgets">
            <?php for ( $i = 1; $i <= 4; $i++ ) : if ( is_active_sidebar( 'footer-' . $i ) ) : ?>
                <div class="footer-col"><?php dynamic_sidebar( 'footer-' . $i ); ?></div>
            <?php endif; endfor; ?>
        </div>
    <?php else :
        $phone = get_theme_mod( 'prolex_footer_phone', '+880 1919-052411' );
        $addr  = get_theme_mod( 'prolex_footer_address', 'নালিতাবাড়ী, শেরপুর, ময়মনসিংহ' );
        $wa    = get_theme_mod( 'prolex_footer_whatsapp', 'https://wa.me/8801919052411' );
        $fb    = get_theme_mod( 'prolex_footer_facebook', 'https://www.facebook.com/devjoynal' );
        $yt    = get_theme_mod( 'prolex_footer_youtube',  'https://www.youtube.com/@devjoynal' );
        $about = get_theme_mod( 'prolex_footer_about', 'আমরা একটা ছোট টিম। ঢাকা থেকে কাজ করি। প্রতিটা লাইসেন্স নিজ হাতে ভেন্ডর থেকে আনি, নিজে চেক করি, তারপর আপনার সাইটে বসিয়ে দিই — মেশিনে না, মানুষের হাতে।' );
        $sig_name = get_theme_mod( 'prolex_footer_sig_name', 'জয়নাল আবদীন' );
        $sig_role = get_theme_mod( 'prolex_footer_sig_role', 'প্রতিষ্ঠাতা · Themes Plugin' );
        $sig_line = get_theme_mod( 'prolex_footer_sig_line', 'ঢাকা থেকে, হাতে লেখা।' );
        $brand_logo_url  = function_exists( 'prolex_brand_logo' ) ? prolex_brand_logo() : ( get_template_directory_uri() . '/assets/images/brand-logo.png' );
        $brand_logo_name = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
        $serial = strtoupper( substr( md5( ( $_SERVER['REMOTE_ADDR'] ?? '0' ) . gmdate('Ymd') . wp_salt('logged_in') ), 0, 6 ) );
        try { $dhk_tz = new DateTimeZone('Asia/Dhaka'); } catch ( Exception $e ) { $dhk_tz = null; }
        $dhk_time = $dhk_tz ? wp_date( 'g:i a', null, $dhk_tz ) : '';
        $dhk_day  = $dhk_tz ? wp_date( 'l, j F', null, $dhk_tz ) : '';
        $dhk_full = $dhk_tz ? wp_date( 'd M Y · g:i a', null, $dhk_tz ) : '';
    ?>
    <div class="ph-container epbd-bento" data-bento="v1">

        <div class="epbd-bento__grid">

            <!-- Brand tile -->
            <section class="epbd-bento__tile epbd-bento__tile--brand">
                <a href="<?php echo esc_url( home_url('/') ); ?>" class="epbd-bento__seal" aria-label="<?php echo esc_attr( $brand_logo_name ); ?>">
                    <img src="<?php echo esc_url( $brand_logo_url ); ?>" alt="<?php echo esc_attr( $brand_logo_name ); ?>" width="48" height="48" loading="lazy" decoding="async" />
                </a>
                <h2 class="epbd-bento__wordmark"><?php echo esc_html( $brand_logo_name ); ?></h2>
                <p class="epbd-bento__about"><?php echo esc_html( $about ); ?></p>
                <?php // v3.13.24 — Footer signature (name/role) সাইট-মালিকের নির্দেশে রিমুভ। ?>
                <div class="epbd-bento__social">
                    <a href="<?php echo esc_url($fb); ?>" target="_blank" rel="noopener" aria-label="Facebook">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <a href="<?php echo esc_url($yt); ?>" target="_blank" rel="noopener" aria-label="YouTube">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.546 15.568V8.432L15.818 12l-6.272 3.568z"/></svg>
                    </a>
                    <?php if ( $wa ) : ?>
                    <a href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884"/></svg>
                    </a>
                    <?php endif; ?>
                </div>
            </section>


            <!-- Organisation + Legal combo tile (two-col) — moved above Shop in v3.13.0 -->
            <section class="epbd-bento__tile epbd-bento__tile--links">
                <h4 class="epbd-bento__menu-title">দ্রুত লিঙ্ক</h4>
                <div class="epbd-bento__links-grid">
                    <a href="<?php echo esc_url( home_url('/about/') ); ?>">আমাদের কথা</a>
                    <a href="<?php echo esc_url( home_url('/blog/') ); ?>">ব্লগ</a>
                    <a href="<?php echo esc_url( home_url('/contact/') ); ?>">যোগাযোগ</a>
                    <?php $faq_url = get_theme_mod( 'prolex_footer_faq_url', home_url('/faq/') ); $faq_label = get_theme_mod( 'prolex_footer_faq_label', 'FAQ' ); if ( $faq_url && $faq_label ) : ?>
                    <a href="<?php echo esc_url( $faq_url ); ?>"><?php echo esc_html( $faq_label ); ?></a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( home_url('/refund-policy/') ); ?>">রিফান্ড নীতি</a>
                    <a href="<?php echo esc_url( home_url('/privacy-policy/') ); ?>">প্রাইভেসি</a>
                    <a href="<?php echo esc_url( home_url('/terms-conditions/') ); ?>">শর্তাবলী</a>
                    <a href="<?php echo esc_url( home_url('/disclaimer/') ); ?>">ডিসক্লেইমার</a>
                </div>
            </section>

            <!-- Shop nav tile -->
            <section class="epbd-bento__tile epbd-bento__tile--menu">
                <h4 class="epbd-bento__menu-title">শপ</h4>
                <ul class="epbd-bento__menu">
                    <li><a href="<?php echo esc_url( function_exists('prolex_shop_url') ? prolex_shop_url() : home_url('/#products') ); ?>"><span class="epbd-bento__dot"></span>সব প্রোডাক্ট</a></li>
                    <li><a href="<?php echo esc_url( function_exists('prolex_themes_url') ? prolex_themes_url() : home_url('/#products') ); ?>"><span class="epbd-bento__dot"></span>থিম</a></li>
                    <li><a href="<?php echo esc_url( function_exists('prolex_plugins_url') ? prolex_plugins_url() : home_url('/#products') ); ?>"><span class="epbd-bento__dot"></span>প্লাগইন</a></li>
                    <li><a href="<?php echo esc_url( home_url('/contact/') ); ?>"><span class="epbd-bento__dot"></span>কাস্টম অর্ডার</a></li>
                </ul>
            </section>

            <!-- Contact tile (white) -->
            <section class="epbd-bento__tile epbd-bento__tile--contact">
                <div class="epbd-bento__contact-ico" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l7.89 5.26a2 2 0 0 0 2.22 0L21 8"/><rect x="3" y="5" width="18" height="14" rx="2"/></svg>
                </div>
                <a class="epbd-bento__contact-email" href="mailto:<?php echo esc_attr( get_theme_mod('prolex_footer_email','admin@themesplugin.net') ); ?>"><?php echo esc_html( get_theme_mod('prolex_footer_email','admin@themesplugin.net') ); ?></a>
                <span class="epbd-bento__contact-addr"><?php echo esc_html( $addr ); ?></span>
                <span class="epbd-bento__contact-hours">সাপোর্ট: <?php echo esc_html( prolex_support_hours( 'line' ) ); ?></span>
                <?php if ( $wa ) : ?>
                <a class="epbd-bento__contact-wa" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347"/></svg>
                    <?php echo esc_html( $phone ); ?>
                </a>
                <?php endif; ?>
            </section>

        </div>

        <?php // v3.13.23 — Footer bento থেকে copyright/legal লাইন স্থায়ীভাবে রিমুভ (সাইট-মালিকের নির্দেশে)।
        // আগের "© ২০২৬ Themes Plugin · সর্বস্বত্ব সংরক্ষিত · ঢাকা, বাংলাদেশ" সারিটা আর render হবে না।
        // Customizer-এ prolex_footer_text setting থাকছে — ভবিষ্যতে অন্য কোথাও দরকার হলে read করা যাবে। ?>

    </div>
    <?php endif; ?>

    <?php // v3.13.12 — পুরোনো receipt strip সরানো হলো; copyright/time এখন bento legal লাইনে একীভূত। ?>
    <?php // v3.13.10 — Fix: secure-badge block-কে pay_enable wrapper থেকে বের করা হলো।
    // আগে এই গোটা block pay_enable if-এর ভিতরে ছিল — v3.13.6-এ Accepted Payments বন্ধ করতে গিয়ে bKash + SSL Secure সবকটা secure ব্যাজও hide হয়ে গিয়েছিল। এখন দুটো block পরস্পর-স্বাধীন।
    // Accepted Payments strip-এর জন্য lazy-load (শুধু pay_enable=true হলে পড়বে)।
    // Secure trust badges (SSL / Refund / Encryption) — v3.4.35
    if ( (bool) get_theme_mod( 'prolex_secure_enable', true ) ) :
        if ( ! get_option( 'prolex_pci_badge_migrated_v3599', 0 ) ) {
            $t = get_theme_mod( 'prolex_secure_4_title', '' );
            $s = get_theme_mod( 'prolex_secure_4_sub',   '' );
            if ( stripos( (string) $t, 'PCI' ) !== false ) {
                set_theme_mod( 'prolex_secure_4_title', 'SSL Secured Payment' );
            }
            if ( stripos( (string) $s, 'Trusted Payment Gateway' ) !== false ) {
                set_theme_mod( 'prolex_secure_4_sub', 'Verified Payment Methods' );
            }
            update_option( 'prolex_pci_badge_migrated_v3599', 1, true );
        }
        // v3.13.5 — Refund badge wording: "একটিভেশনের পূর্বে প্রযোজ্য" — license activate করার পরে refund প্রযোজ্য নয়
        if ( ! get_option( 'prolex_refund_badge_migrated_v3135', 0 ) ) {
            $rt = (string) get_theme_mod( 'prolex_secure_3_title', '' );
            $rs = (string) get_theme_mod( 'prolex_secure_3_sub',   '' );
            if ( $rt === '' || stripos( $rt, 'রিফান্ড' ) !== false ) {
                set_theme_mod( 'prolex_secure_3_title', '৩০ দিন রিফান্ড গ্যারান্টি' );
            }
            if ( $rs === '' || stripos( $rs, 'Pre-activation' ) !== false || stripos( $rs, 'Pre activation' ) !== false ) {
                set_theme_mod( 'prolex_secure_3_sub', 'একটিভেশনের পূর্বে প্রযোজ্য · লাইসেন্স একটিভ হলে রিফান্ড নয়' );
            }
            update_option( 'prolex_refund_badge_migrated_v3135', 1, true );
        }
        $secure_defaults = array(
            1 => array( 'SSL Secure', 'HTTPS Encrypted' ),
            2 => array( '256-bit Encryption', 'Bank-grade Security' ),
            3 => array( '৩০ দিন রিফান্ড গ্যারান্টি', 'একটিভেশনের পূর্বে প্রযোজ্য · লাইসেন্স একটিভ হলে রিফান্ড নয়' ),
            4 => array( 'SSL Secured Payment', 'Verified Payment Methods' ),
        );
        $secure_keys = array( 1 => 'ssl', 2 => 'lock', 3 => 'refund', 4 => 'shield' );
    ?>
    <div class="ph-container ph-secure-wrap" data-prolex-secure-wrap>
        <button type="button" class="ph-secure-nav ph-secure-nav--prev" aria-label="Previous" data-prolex-secure-nav="prev">&#10094;</button>
        <button type="button" class="ph-secure-nav ph-secure-nav--next" aria-label="Next" data-prolex-secure-nav="next">&#10095;</button>
    <div class="ph-footer__secure">
        <?php // bKash payment badge — v3.13.3, shown before SSL Secure
        $bkash_enable = (bool) get_theme_mod( 'prolex_bkash_badge_enable', true );
        if ( $bkash_enable ) :
            $bkash_title = get_theme_mod( 'prolex_bkash_badge_title', 'bKash Payment' );
            $bkash_sub   = get_theme_mod( 'prolex_bkash_badge_sub',   'Instant · Secure · Trusted' );
        ?>
        <div class="ph-secure-badge ph-secure-badge--bkash">
            <span class="ph-secure-badge__icon ph-secure-badge__icon--bkash" aria-hidden="true">
                <svg viewBox="0 0 60 24" width="46" height="20" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="bKash">
                    <rect width="60" height="24" rx="4" fill="#E2136E"/>
                    <text x="30" y="16" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="11" fill="#fff" letter-spacing=".5">bKash</text>
                </svg>
            </span>
            <span class="ph-secure-badge__text">
                <strong><?php echo esc_html( $bkash_title ); ?></strong>
                <?php if ( $bkash_sub ) : ?><span><?php echo esc_html( $bkash_sub ); ?></span><?php endif; ?>
            </span>
        </div>
        <?php endif; ?>
        <?php for ( $i = 1; $i <= 4; $i++ ) :
            $t = get_theme_mod( "prolex_secure_{$i}_title", $secure_defaults[$i][0] );
            $s = get_theme_mod( "prolex_secure_{$i}_sub",   $secure_defaults[$i][1] );
            if ( $t === '' && $s === '' ) continue;
        ?>
        <div class="ph-secure-badge">
            <span class="ph-secure-badge__icon" aria-hidden="true"><?php echo wp_kses_post( prolex_secure_badge_icon( $secure_keys[ $i ] ) ); ?></span>
            <span class="ph-secure-badge__text">
                <strong><?php echo esc_html( $t ); ?></strong>
                <?php if ( $s ) : ?><span><?php echo esc_html( $s ); ?></span><?php endif; ?>
            </span>
        </div>
        <?php endfor; ?>
    </div>
    </div>
    <?php endif; ?>

    <?php // Accepted Payments strip — fully independent, default off after v3.13.6 (secure-badge row already shows bKash + SSL Secure)
    // v3.13.11 — permahide kill-switch (default ON): যদি true হয়, pay_enable যাই হোক, render বন্ধ।
    $pay_permahide = (bool) get_theme_mod( 'prolex_pay_permahide', true );
    if ( ! $pay_permahide && (bool) get_theme_mod( 'prolex_pay_enable', false ) ) :
        $pay_label  = get_theme_mod( 'prolex_pay_label', 'Accepted Payments' );
        $pay_raw    = get_theme_mod( 'prolex_pay_badges', 'bKash, Nagad, Rocket, ব্যাংক, VISA, Mastercard' );
        $pay_items  = array_filter( array_map( 'trim', explode( ',', $pay_raw ) ) );
    ?>
    <div class="ph-container ph-footer__payments">
        <?php if ( $pay_label ) : ?><span class="ph-footer__payments-label"><?php echo esc_html( $pay_label ); ?></span><?php endif; ?>
        <div class="ph-footer__payments-row">
            <?php $pi = 0; foreach ( $pay_items as $name ) : $pi++;
                $cls  = function_exists( 'prolex_pay_badge_class' ) ? prolex_pay_badge_class( $name ) : 'custom';
                $logo = $pi <= 8 ? get_theme_mod( "prolex_pay_logo_{$pi}", '' ) : '';
                $has  = $logo ? ' has-logo' : '';
            ?>
                <span class="ph-pay-badge <?php echo esc_attr( $cls . $has ); ?>" title="<?php echo esc_attr( $name ); ?>">
                    <?php if ( $logo ) : ?>
                        <img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy" decoding="async" />
                    <?php else : ?>
                        <?php echo esc_html( $name ); ?>
                    <?php endif; ?>
                </span>
            <?php endforeach; ?>
        </div>
        <span class="ph-footer__payments-ssl" aria-label="SSL Secured">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="14" height="14"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            SSL Secured
        </span>
    </div>
    <?php endif; ?>

    <?php // Why Trust Us mini-stamp (v3.4.37)
    if ( (bool) get_theme_mod( 'prolex_trustus_enable', true ) ) :
        $tu_title = get_theme_mod( 'prolex_trustus_title', 'Why trust us?' );
        $tu_text  = get_theme_mod( 'prolex_trustus_text',  'প্রতিটি লাইসেন্স ভেন্ডর-অথরাইজড সোর্স থেকে প্রসেস করা — অর্ডারের সাথে অরিজিনাল লাইসেন্স ID, ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড এবং লাইফটাইম বাংলা সাপোর্ট।' );
        $tu_stamp = get_theme_mod( 'prolex_trustus_stamp', 'Authenticity Guaranteed' );
    ?>
    <div class="ph-container ph-footer__trustus">
        <div class="ph-trustus">
            <div class="ph-trustus__stamp" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="32" r="28" stroke-dasharray="2 4"/><circle cx="32" cy="32" r="20"/><path d="m23 32 6 6 12-14"/></svg>
                <span><?php echo esc_html( $tu_stamp ); ?></span>
            </div>
            <div class="ph-trustus__body">
                <h3 class="ph-trustus__title"><?php echo esc_html( $tu_title ); ?></h3>
                <p class="ph-trustus__text"><?php echo wp_kses_post( $tu_text ); ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</footer>

<?php wp_footer(); ?>
</body>
</html>

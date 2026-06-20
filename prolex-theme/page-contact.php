<?php
/**
 * Contact page — fully dynamic, all values via Customizer
 * Section: Appearance → Customize → Contact Page
 */
add_action( 'wp_head', function () {
    $brand  = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
    $phone  = trim( (string) get_theme_mod( 'prolex_footer_phone', '+880 1919-052411' ) );
    $schema = array(
        '@context' => 'https://schema.org',
        '@type'    => array( 'LocalBusiness', 'ContactPage' ),
        'name'     => $brand,
        'url'      => home_url( '/contact/' ),
        'telephone'=> preg_replace( '/[^\d+]/', '', $phone ),
        'address'  => array(
            '@type'           => 'PostalAddress',
            'addressLocality' => 'Nalitabari',
            'addressRegion'   => 'Sherpur, Mymensingh',
            'addressCountry'  => 'BD',
        ),
        'openingHoursSpecification' => array(
            array(
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => array( 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ),
                'opens'     => '10:00',
                'closes'    => '22:00',
            ),
        ),
        'contactPoint' => array(
            '@type'       => 'ContactPoint',
            'telephone'   => preg_replace( '/[^\d+]/', '', $phone ),
            'contactType' => 'customer support',
            'areaServed'  => 'BD',
            'availableLanguage' => array( 'bn' ),
        ),
    );
    echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $schema ) . "</script>\n";
}, 4 );

get_header();

$phone        = trim( (string) get_theme_mod( 'prolex_footer_phone', '+880 1919-052411' ) );
$wa_url       = trim( (string) get_theme_mod( 'prolex_footer_whatsapp', 'https://wa.me/8801919052411' ) );
$wa_label     = trim( (string) get_theme_mod( 'prolex_contact_wa_label', __( '+880 1919-052411', 'prolex' ) ) );

$address      = trim( (string) get_theme_mod( 'prolex_contact_address', "নালিতাবাড়ী, শেরপুর, ময়মনসিংহ" ) );
$hours        = trim( (string) get_theme_mod( 'prolex_contact_hours', prolex_support_hours( 'full' ) ) );
$resp_time    = trim( (string) get_theme_mod( 'prolex_contact_response_time', __( '১ ঘন্টার মধ্যে', 'prolex' ) ) );
$hero_intro   = trim( (string) get_theme_mod( 'prolex_contact_intro',
    __( 'অর্ডার, লাইসেন্স, ইনস্টলেশন অথবা সাপোর্ট — দ্রুত যোগাযোগ করুন। আমরা সাধারণত ১ ঘন্টার মধ্যে উত্তর দিই।', 'prolex' ) ) );
$map_embed    = trim( (string) get_theme_mod( 'prolex_contact_map_embed', '' ) ); // raw <iframe ...> from Google Maps
$form_title   = trim( (string) get_theme_mod( 'prolex_contact_form_title', __( 'একটি মেসেজ পাঠান', 'prolex' ) ) );
$form_sub     = trim( (string) get_theme_mod( 'prolex_contact_form_sub',   __( 'নিচের ফর্মটি পূরণ করুন — আমরা যত দ্রুত সম্ভব রিপ্লাই করব।', 'prolex' ) ) );

$fb           = trim( (string) get_theme_mod( 'prolex_footer_facebook', 'https://www.facebook.com/devjoynal' ) );
$yt           = trim( (string) get_theme_mod( 'prolex_footer_youtube',  'https://www.youtube.com/@devjoynal' ) );

$phone_tel    = preg_replace( '/[^\d+]/', '', $phone );
?>
<main class="prolex-home prolex-contact-page">

    <section class="ph-hero ph-hero--compact">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-container--narrow ph-hero__inner">
            <span class="ph-eyebrow"><span class="ph-dot"></span><?php esc_html_e( 'Contact', 'prolex' ); ?></span>
            <h1 class="ph-hero__title"><span class="ph-gradient"><?php the_title(); ?></span></h1>
            <p class="ph-hero__sub"><?php echo esc_html( $hero_intro ); ?></p>
            <div class="ph-hero__stats">
                <div><strong><?php echo esc_html( $resp_time ); ?></strong><span><?php esc_html_e( 'গড় রেসপন্স', 'prolex' ); ?></span></div>
                <div><strong>৭ দিন/সপ্তাহ</strong><span><?php esc_html_e( 'মেসেজ নেওয়া হয়', 'prolex' ); ?></span></div>
                <div><strong>বাংলা</strong><span><?php esc_html_e( 'সাপোর্ট ভাষা', 'prolex' ); ?></span></div>
                <div><strong>দ্রুত</strong><span><?php esc_html_e( 'রিপ্লাই', 'prolex' ); ?></span></div>
            </div>
        </div>
    </section>

    <section class="ph-section">
        <div class="ph-container">
            <div class="ph-contact-pro">

                <aside class="ph-contact-pro__info">
                    <h2 class="ph-contact-pro__h"><?php esc_html_e( 'যোগাযোগের মাধ্যম', 'prolex' ); ?></h2>
                    <p class="ph-contact-pro__lead"><?php esc_html_e( 'যেভাবে আপনার সুবিধা — যেকোনো চ্যানেলে নক করুন।', 'prolex' ); ?></p>

                    <ul class="ph-contact-list" role="list">
                        <?php if ( $wa_url ) : ?>
                        <li class="ph-contact-item">
                            <span class="ph-contact-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A11.9 11.9 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.6 4.1 1.6 5.9L0 24l6.4-1.7a11.9 11.9 0 0 0 5.6 1.4c6.6 0 11.9-5.3 11.9-11.9 0-3.2-1.2-6.1-3.4-8.3zM12 21.5c-1.8 0-3.6-.5-5.1-1.4l-.4-.2-3.8 1 1-3.7-.2-.4a9.5 9.5 0 0 1-1.5-5C2 6.5 6.5 2 12 2s10 4.5 10 9.9c0 5.5-4.5 9.6-10 9.6zm5.5-7.2c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2s-.8 1-.9 1.2c-.2.2-.3.2-.6.1-.3-.2-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.5-.6c.2-.2.2-.3.3-.5.1-.2.1-.4 0-.6l-.7-1.7c-.2-.4-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.2.2-.9.9-.9 2.2s1 2.6 1.1 2.8c.2.2 2 3 4.9 4.2.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.5-.1 1.7-.7 1.9-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.2-.5-.4z"/></svg>
                            </span>
                            <div class="ph-contact-item__body">
                                <span class="ph-contact-item__label"><?php esc_html_e( 'WhatsApp (Live)', 'prolex' ); ?></span>
                                <a class="ph-contact-item__val" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $wa_label ?: $phone ); ?></a>
                                <span class="ph-contact-item__meta"><?php esc_html_e( 'অর্ডার, লাইসেন্স, ইন্সটল হেল্প', 'prolex' ); ?></span>
                            </div>
                        </li>
                        <?php endif; ?>

                        <?php if ( $phone ) : ?>
                        <li class="ph-contact-item">
                            <span class="ph-contact-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.37 1.9.72 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.35 1.85.59 2.81.72A2 2 0 0 1 22 16.92z"/></svg>
                            </span>
                            <div class="ph-contact-item__body">
                                <span class="ph-contact-item__label"><?php esc_html_e( 'ফোন কল', 'prolex' ); ?></span>
                                <a class="ph-contact-item__val" href="tel:<?php echo esc_attr( $phone_tel ); ?>"><?php echo esc_html( $phone ); ?></a>
                                <span class="ph-contact-item__meta"><?php echo esc_html( $hours ? wp_strip_all_tags( explode( "\n", $hours )[0] ) : __( 'শনি – বৃহঃ', 'prolex' ) ); ?></span>
                            </div>
                        </li>
                        <?php endif; ?>

                        <?php if ( $address ) : ?>
                        <li class="ph-contact-item">
                            <span class="ph-contact-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <div class="ph-contact-item__body">
                                <span class="ph-contact-item__label"><?php esc_html_e( 'ঠিকানা', 'prolex' ); ?></span>
                                <span class="ph-contact-item__val ph-contact-item__val--static"><?php echo nl2br( esc_html( $address ) ); ?></span>
                            </div>
                        </li>
                        <?php endif; ?>

                        <?php if ( $hours ) : ?>
                        <li class="ph-contact-item">
                            <span class="ph-contact-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
                            </span>
                            <div class="ph-contact-item__body">
                                <span class="ph-contact-item__label"><?php esc_html_e( 'সাপোর্ট সময়', 'prolex' ); ?></span>
                                <span class="ph-contact-item__val ph-contact-item__val--static"><?php echo nl2br( esc_html( $hours ) ); ?></span>
                            </div>
                        </li>
                        <?php endif; ?>

                        <?php if ( function_exists( 'prolex_ticket_url' ) ) : ?>
                        <li class="ph-contact-item">
                            <span class="ph-contact-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v5a2 2 0 0 1 0 4v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3a2 2 0 0 1 0-4z"/><line x1="12" y1="6" x2="12" y2="18" stroke-dasharray="2 3"/></svg>
                            </span>
                            <div class="ph-contact-item__body">
                                <span class="ph-contact-item__label"><?php esc_html_e( 'সাপোর্ট টিকিট', 'prolex' ); ?></span>
                                <a class="ph-contact-item__val" href="<?php echo esc_url( prolex_ticket_url() ); ?>"><?php esc_html_e( 'টিকিট খুলুন / স্ট্যাটাস দেখুন →', 'prolex' ); ?></a>
                                <span class="ph-contact-item__meta"><?php esc_html_e( 'লগইন প্রয়োজন — ড্যাশবোর্ডে রিডাইরেক্ট হবে', 'prolex' ); ?></span>
                            </div>
                        </li>
                        <?php endif; ?>
                    </ul>

                    <?php if ( $fb || $yt ) : ?>
                    <div class="ph-contact-social">
                        <span class="ph-contact-social__label"><?php esc_html_e( 'ফলো করুন', 'prolex' ); ?></span>
                        <?php if ( $fb ) : ?>
                            <a href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener" aria-label="Facebook">
                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.7-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.5 2.9h-2.4v7A10 10 0 0 0 22 12z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if ( $yt ) : ?>
                            <a href="<?php echo esc_url( $yt ); ?>" target="_blank" rel="noopener" aria-label="YouTube">
                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2C0 8.1 0 12 0 12s0 3.9.5 5.8a3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1c.5-1.9.5-5.8.5-5.8s0-3.9-.5-5.8zM9.6 15.6V8.4l6.2 3.6-6.2 3.6z"/></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </aside>

                <div class="ph-contact-pro__form">
                    <header class="ph-contact-pro__formhead">
                        <h2><?php echo esc_html( $form_title ); ?></h2>
                        <p><?php echo esc_html( $form_sub ); ?></p>
                    </header>
                    <?php echo prolex_contact_form(); // already escaped + nonce + honeypot ?>
                </div>

            </div>

            <?php if ( $map_embed ) : ?>
            <div class="ph-contact-map">
                <?php echo wp_kses( $map_embed, array(
                    'iframe' => array(
                        'src' => true, 'width' => true, 'height' => true, 'style' => true,
                        'allowfullscreen' => true, 'loading' => true, 'referrerpolicy' => true,
                        'frameborder' => true, 'title' => true,
                    ),
                ) ); ?>
            </div>
            <?php endif; ?>

            <?php
            $page_content = '';
            while ( have_posts() ) : the_post();
                $page_content = trim( (string) get_the_content() );
            endwhile;
            if ( $page_content ) :
            ?>
            <div class="ph-container ph-container--narrow ps-prose ph-contact-extra">
                <?php echo apply_filters( 'the_content', $page_content ); ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

</main>
<?php get_footer(); ?>

<?php
/**
 * Prolex — Core Features (native, no plugin needed)
 *
 * Self-contained implementations of the most-common "add a plugin" needs:
 *   - SEO meta (title, description, OG, Twitter, canonical, JSON-LD)
 *   - Breadcrumbs ([prolex_breadcrumbs] / function)
 *   - Related posts ([prolex_related])
 *   - Contact form ([prolex_contact_form]) with honeypot + nonce
 *   - Reading time, social share, table-of-contents shortcodes
 *
 * সবগুলোই optional — যদি Yoast/RankMath/Fluent Forms থাকে, theme সেগুলোকে priority দেবে।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ===== 1. SEO META (skip if known SEO plugin active) ===== */
function prolex_seo_active() {
    return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}
add_action( 'wp_head', function() {
    if ( prolex_seo_active() ) return;
    // Suppress WP core's rel=canonical so our enriched tag below is the only one.
    remove_action( 'wp_head', 'rel_canonical' );
    $desc = ''; $title = wp_get_document_title(); $url = home_url( add_query_arg( null, null ) );
    if ( is_singular() ) {
        $raw  = has_excerpt() ? get_the_excerpt() : get_the_content();
        $raw  = strip_shortcodes( (string) $raw );
        $desc = has_excerpt() ? $raw : wp_trim_words( wp_strip_all_tags( $raw ), 30 );
        $desc = trim( wp_strip_all_tags( $desc ) );
        /* Fallback when content was only a shortcode (e.g. /checkout/ with
         * just [epbd_checkout]) — never leave description empty. */
        if ( $desc === '' ) {
            $slug = get_post_field( 'post_name', get_queried_object_id() );
            if ( $slug === 'checkout' ) {
                $desc = 'নিরাপদ চেকআউট — আপনার অর্ডার সম্পন্ন করুন bKash, Nagad, Rocket বা ব্যাংক ট্রান্সফারে। ৫–১৫ মিনিটে ডেলিভারি ইমেইল।';
            } elseif ( $slug === 'cart' ) {
                $desc = 'আপনার শপিং কার্ট দেখুন ও চেকআউটে এগিয়ে যান।';
            } else {
                $desc = (string) get_bloginfo( 'description' );
            }
        }
    } else {
        $desc = get_bloginfo( 'description' );
    }
    // Front-page fallback: rich Bangla description if site tagline is empty/default
    if ( is_front_page() && ( $desc === '' || $desc === 'Just another WordPress site' ) ) {
        $brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
        $desc  = sprintf( 'বাংলাদেশের নাম্বার ১ প্রিমিয়াম WordPress প্লাগইন, থিম ও টুলস মার্কেটপ্লেস — %s। অরিজিনাল লাইসেন্স, লাইফটাইম আপডেট ও বাংলা সাপোর্ট সহ ২০+ প্রিমিয়াম প্রোডাক্ট।', $brand );
    }
    $img = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : '';
    // Front-page / archive fallback: prefer the 1200x630 social card (proper OG dimensions
    // for Facebook/LinkedIn/Twitter `summary_large_image`); fall back to brand logo only if
    // the card file is missing. Using the small 160px brand-mark caused low on-page SEO scores.
    $img_w = 0; $img_h = 0;
    if ( ! $img ) {
        $card_path = get_template_directory() . '/assets/images/og-card-1200x630.jpg';
        if ( file_exists( $card_path ) ) {
            $img   = get_template_directory_uri() . '/assets/images/og-card-1200x630.jpg';
            $img_w = 1200; $img_h = 630;
        } elseif ( function_exists( 'prolex_brand_logo' ) ) {
            $img = prolex_brand_logo();
        }
    }
    echo "\n<!-- Prolex SEO -->\n";
    printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
    printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
    printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
    printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
    printf( '<meta property="og:type" content="%s">' . "\n", is_singular( 'post' ) ? 'article' : 'website' );
    printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
    printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
    // v3.10.52 — Site is Bangla (html lang="bn-BD" forced in inc/a11y.php), but
    // WP core locale is en_US. Hardcode bn_BD so social previews match.
    printf( '<meta property="og:locale" content="%s">' . "\n", 'bn_BD' );
    if ( $img ) printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) );
    if ( $img ) printf( '<meta property="og:image:secure_url" content="%s">' . "\n", esc_url( $img ) );
    if ( $img && $img_w && $img_h ) {
        printf( '<meta property="og:image:width" content="%d">' . "\n", (int) $img_w );
        printf( '<meta property="og:image:height" content="%d">' . "\n", (int) $img_h );
        printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( $title ) );
        printf( '<meta property="og:image:type" content="image/jpeg">' . "\n" );
    }
    echo '<meta name="twitter:card" content="' . ( $img ? 'summary_large_image' : 'summary' ) . '">' . "\n";
    printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
    printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
    if ( $img ) printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $img ) );
    if ( $img && $img_w && $img_h ) {
        printf( '<meta name="twitter:image:alt" content="%s">' . "\n", esc_attr( $title ) );
    }
    // JSON-LD
    if ( is_singular( 'post' ) ) {
        $schema = array(
            '@context' => 'https://schema.org', '@type' => 'Article',
            'headline' => get_the_title(), 'datePublished' => get_the_date( 'c' ),
            'dateModified' => get_the_modified_date( 'c' ),
            'author' => array( '@type' => 'Person', 'name' => get_the_author() ),
            'image' => $img ?: null, 'mainEntityOfPage' => $url,
        );
        echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $schema ) ) . '</script>' . "\n";
    } elseif ( is_front_page() ) {
        $org = array(
            '@context' => 'https://schema.org', '@type' => 'Organization',
            'name'     => get_bloginfo( 'name' ),
            'url'      => home_url(),
            'logo'     => function_exists( 'prolex_brand_logo' ) ? prolex_brand_logo() : '',
        );
        echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $org ) ) . '</script>' . "\n";
        // WebSite + SearchAction so Google can show a sitelinks search box.
        $site = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            'name'            => get_bloginfo( 'name' ),
            'url'             => home_url( '/' ),
            'inLanguage'      => get_locale(),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => home_url( '/?s={search_term_string}' ),
                ),
                'query-input' => 'required name=search_term_string',
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode( $site ) . '</script>' . "\n";
    }
}, 5 );

/* ===== 2. BREADCRUMBS ===== */
if ( ! function_exists( 'prolex_breadcrumbs' ) ) {
function prolex_breadcrumbs() {
    if ( is_front_page() ) return '';
    $sep = '<span aria-hidden="true"> / </span>';
    $out = '<nav class="prolex-breadcrumbs" aria-label="Breadcrumb"><a href="' . esc_url( home_url() ) . '">' . esc_html__( 'Home', 'prolex' ) . '</a>';
    if ( is_category() || is_single() ) {
        $cat = get_the_category(); if ( ! empty( $cat ) ) $out .= $sep . '<a href="' . esc_url( get_category_link( $cat[0]->term_id ) ) . '">' . esc_html( $cat[0]->name ) . '</a>';
        if ( is_single() ) $out .= $sep . '<span>' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_page() ) {
        $out .= $sep . '<span>' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_search() ) {
        $out .= $sep . '<span>' . sprintf( esc_html__( 'Search: %s', 'prolex' ), esc_html( get_search_query() ) ) . '</span>';
    } elseif ( is_404() ) {
        $out .= $sep . '<span>404</span>';
    }
    $out .= '</nav>';
    return $out;
}
}
add_shortcode( 'prolex_breadcrumbs', 'prolex_breadcrumbs' );

/* ===== 3. RELATED POSTS (shortcode wraps blog.php helper) ===== */
function prolex_related_shortcode( $atts = array() ) {
    $atts = shortcode_atts( array( 'count' => 3 ), $atts );
    if ( ! is_singular( 'post' ) ) return '';
    ob_start();
    if ( function_exists( 'prolex_related_posts' ) ) {
        prolex_related_posts( get_the_ID(), (int) $atts['count'] );
    }
    return ob_get_clean();
}
add_shortcode( 'prolex_related', 'prolex_related_shortcode' );

/* ===== 4. CONTACT FORM (with honeypot + nonce + rate limit) ===== */
function prolex_contact_form() {
    $msg = '';
    $msg_class = '';
    if ( ! empty( $_POST['prolex_contact_nonce'] ) && wp_verify_nonce( $_POST['prolex_contact_nonce'], 'prolex_contact' ) ) {
        // Honeypot
        if ( ! empty( $_POST['website'] ) ) { return '<div class="ph-form__msg ph-form__msg--error">Spam detected.</div>'; }
        // Rate limit per IP
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '0';
        $key = 'prolex_contact_' . md5( $ip );
        if ( get_transient( $key ) ) { return '<div class="ph-form__msg ph-form__msg--error">' . esc_html__( 'Too many requests. Try again in a few minutes.', 'prolex' ) . '</div>'; }
        $name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
        $email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
        $phone   = preg_replace( '/[^0-9+\-\s()]/', '', $phone );
        $subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
        $body    = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
        if ( $name && is_email( $email ) && strlen( $phone ) >= 7 && strlen( $phone ) <= 30 && strlen( $body ) > 5 && strlen( $body ) < 5000 ) {
            $subj_line = '[Contact] ' . ( $subject ? $subject . ' — ' : '' ) . $name;
            wp_mail( get_option( 'admin_email' ), $subj_line,
                "From: {$name} <{$email}>\nPhone: {$phone}\nSubject: " . ( $subject ?: '(none)' ) . "\n\n{$body}",
                array( 'Reply-To: ' . $email ) );
            set_transient( $key, 1, MINUTE_IN_SECONDS * 2 );
            $msg = '<div class="ph-form__msg ph-form__msg--success">✓ ' . esc_html__( 'ধন্যবাদ! আপনার মেসেজ পেয়েছি — শীঘ্রই উত্তর দেব।', 'prolex' ) . '</div>';
        } else {
            $msg = '<div class="ph-form__msg ph-form__msg--error">' . esc_html__( 'অনুগ্রহ করে সব ফিল্ড সঠিকভাবে পূরণ করুন।', 'prolex' ) . '</div>';
        }
    }
    ob_start(); ?>
    <form method="post" class="prolex-contact ph-form" novalidate>
        <?php wp_nonce_field( 'prolex_contact', 'prolex_contact_nonce' ); ?>
        <p class="ph-form__hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
        <div class="ph-form__row">
            <div class="ph-form__field">
                <label for="pc-name"><?php esc_html_e( 'পূর্ণ নাম', 'prolex' ); ?> <span aria-hidden="true">*</span></label>
                <input id="pc-name" type="text" name="name" required maxlength="100" autocomplete="name" placeholder="<?php esc_attr_e( 'আপনার নাম', 'prolex' ); ?>">
            </div>
            <div class="ph-form__field">
                <label for="pc-email"><?php esc_html_e( 'ইমেইল', 'prolex' ); ?> <span aria-hidden="true">*</span></label>
                <input id="pc-email" type="email" name="email" required maxlength="255" autocomplete="email" placeholder="you@example.com">
            </div>
        </div>
        <div class="ph-form__field">
            <label for="pc-phone"><?php esc_html_e( 'ফোন নম্বর', 'prolex' ); ?> <span aria-hidden="true">*</span></label>
            <input id="pc-phone" type="tel" name="phone" required minlength="7" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="<?php esc_attr_e( '+880 1XXXXXXXXX', 'prolex' ); ?>">
        </div>
        <div class="ph-form__field">
            <label for="pc-subj"><?php esc_html_e( 'বিষয়', 'prolex' ); ?></label>
            <input id="pc-subj" type="text" name="subject" maxlength="200" placeholder="<?php esc_attr_e( 'যেমন: লাইসেন্স প্রশ্ন, কাস্টম থিম...', 'prolex' ); ?>">
        </div>
        <div class="ph-form__field">
            <label for="pc-msg"><?php esc_html_e( 'মেসেজ', 'prolex' ); ?> <span aria-hidden="true">*</span></label>
            <textarea id="pc-msg" name="message" rows="6" required minlength="6" maxlength="5000" placeholder="<?php esc_attr_e( 'বিস্তারিত লিখুন...', 'prolex' ); ?>"></textarea>
        </div>
        <div class="ph-form__actions">
            <button type="submit" class="ph-btn ph-btn--primary ph-btn--block">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                <?php esc_html_e( 'মেসেজ পাঠান', 'prolex' ); ?>
            </button>
            <small class="ph-form__hint"><?php esc_html_e( 'আপনার তথ্য সুরক্ষিত।', 'prolex' ); ?> <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'prolex' ); ?></a></small>
        </div>
        <?php echo $msg; ?>
    </form>
    <?php return ob_get_clean();
}
add_shortcode( 'prolex_contact_form', 'prolex_contact_form' );

/* ===== 5. READING TIME (shortcode wraps blog.php helper) ===== */
function prolex_reading_time_shortcode() {
    if ( ! function_exists( 'prolex_reading_time' ) ) return '';
    return sprintf( esc_html__( '%d min read', 'prolex' ), (int) prolex_reading_time() );
}
add_shortcode( 'prolex_reading_time', 'prolex_reading_time_shortcode' );

/* ===== 6. SOCIAL SHARE (no external script) ===== */
function prolex_social_share() {
    if ( ! is_singular() ) return '';
    $u = rawurlencode( get_permalink() ); $t = rawurlencode( get_the_title() );
    return '<div class="prolex-share">' .
        '<a href="https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t . '" rel="nofollow noopener" target="_blank" aria-label="Share on Twitter">Twitter</a> ' .
        '<a href="https://www.facebook.com/sharer/sharer.php?u=' . $u . '" rel="nofollow noopener" target="_blank" aria-label="Share on Facebook">Facebook</a> ' .
        '<a href="https://wa.me/?text=' . $t . '%20' . $u . '" rel="nofollow noopener" target="_blank" aria-label="Share on WhatsApp">WhatsApp</a> ' .
        '<a href="https://www.linkedin.com/sharing/share-offsite/?url=' . $u . '" rel="nofollow noopener" target="_blank" aria-label="Share on LinkedIn">LinkedIn</a>' .
        '</div>';
}
add_shortcode( 'prolex_share', 'prolex_social_share' );

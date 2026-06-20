<?php
/**
 * Prolex — Legal page helpers
 *
 * Default copy + one-time page auto-creation on theme activation.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Default Privacy Policy body (Bangla + English mixed, GDPR-aware) */
function prolex_default_privacy_policy() {
    $site = esc_html( get_bloginfo( 'name' ) );
    $email = esc_html( get_option( 'admin_email' ) );
    ob_start(); ?>
    <h2>১. ভূমিকা / Introduction</h2>
    <p><?php echo $site; ?> ("we", "our", "us") আপনার গোপনীয়তাকে সম্মান করে। এই Privacy Policy ব্যাখ্যা করে আমরা কী তথ্য সংগ্রহ করি, কেন করি এবং কীভাবে ব্যবহার করি।</p>

    <h2>২. আমরা যে তথ্য সংগ্রহ করি / Information We Collect</h2>
    <ul>
        <li><strong>Personal info:</strong> নাম, ইমেইল, ফোন (contact form বা order এর সময়)।</li>
        <li><strong>Usage data:</strong> IP address, browser, pages visited, time on site (analytics).</li>
        <li><strong>Cookies:</strong> session, preferences, analytics — details below.</li>
    </ul>

    <h2>৩. কীভাবে ব্যবহার করি / How We Use</h2>
    <ul>
        <li>Service deliver, support এবং order communication.</li>
        <li>Site performance ও UX improve করা।</li>
        <li>Marketing (শুধুমাত্র consent থাকলে)।</li>
    </ul>

    <h2>৪. Cookies</h2>
    <p>আমরা essential, analytics এবং (consent থাকলে) marketing cookies ব্যবহার করি। Browser থেকে cookies disable করা যাবে।</p>

    <h2>৫. Third-Party Services</h2>
    <p>Google Analytics, payment gateway, hosting provider — এদের নিজস্ব Privacy Policy আছে।</p>

    <h2>৬. Data Retention</h2>
    <p>প্রয়োজনের অতিরিক্ত সময়ে data রাখা হয় না। Account delete এর request করলে ৩০ দিনের মধ্যে মুছে ফেলা হবে।</p>

    <h2>৭. আপনার অধিকার / Your Rights</h2>
    <p>Access, correction, deletion, portability ও marketing থেকে opt-out এর অধিকার আছে।</p>

    <h2>৮. Children's Privacy</h2>
    <p>আমরা ১৩ বছরের কম বয়সীদের থেকে জেনে-শুনে তথ্য সংগ্রহ করি না।</p>

    <h2>৯. Updates</h2>
    <p>এই policy সময়ে সময়ে update হতে পারে। বড় পরিবর্তন হলে homepage এ notice দেখানো হবে।</p>

    <h2>১০. যোগাযোগ / Contact</h2>
    <p>প্রশ্ন বা request এর জন্য: <a href="mailto:<?php echo $email; ?>"><?php echo $email; ?></a></p>
    <?php
    return ob_get_clean();
}

/** Default Terms & Conditions body */
function prolex_default_terms_conditions() {
    $site = esc_html( get_bloginfo( 'name' ) );
    $url  = esc_url( home_url( '/' ) );
    $email = esc_html( get_option( 'admin_email' ) );
    ob_start(); ?>
    <h2>১. সম্মতি / Acceptance</h2>
    <p><?php echo $site; ?> (<?php echo $url; ?>) ব্যবহার করে আপনি এই Terms & Conditions এ সম্মত হচ্ছেন। সম্মত না হলে site ব্যবহার করবেন না।</p>

    <h2>২. সেবা ব্যবহার / Use of Service</h2>
    <ul>
        <li>আইনসম্মত উদ্দেশ্যে site ব্যবহার করবেন।</li>
        <li>Site কে hack, abuse, scrape বা reverse-engineer করা নিষিদ্ধ।</li>
        <li>Account credentials সুরক্ষিত রাখা আপনার দায়িত্ব।</li>
    </ul>

    <h2>৩. Intellectual Property</h2>
    <p>সমস্ত content, logo, code আমাদের অথবা licensed third-party এর সম্পত্তি। অনুমতি ছাড়া reproduce/redistribute করা যাবে না।</p>

    <h2>৪. Orders & Payment</h2>
    <ul>
        <li>সব price BDT তে, পরিবর্তন সাপেক্ষে।</li>
        <li>Payment confirm হওয়ার পর product/service deliver করা হয়।</li>
        <li>Refund Policy আলাদা পেজে বিস্তারিত আছে।</li>
    </ul>

    <h2>৫. Disclaimer</h2>
    <p>Site "as-is" provided. আমরা warranty দিই না যে service uninterrupted, error-free বা সকল device এ compatible হবে।</p>

    <h2>৬. Limitation of Liability</h2>
    <p>Indirect, incidental বা consequential ক্ষতির জন্য আমরা দায়ী নই। সর্বোচ্চ liability আপনার শেষ ৩০ দিনের payment এর সমান।</p>

    <h2>৭. Termination</h2>
    <p>Terms violation হলে যেকোনো সময় account/access বন্ধ করার অধিকার আমাদের রয়েছে।</p>

    <h2>৮. Governing Law</h2>
    <p>Bangladesh এর আইন অনুযায়ী এই terms পরিচালিত হবে। বিরোধ Dhaka jurisdiction এ মীমাংসিত হবে।</p>

    <h2>৯. Changes</h2>
    <p>আমরা যেকোনো সময় terms update করতে পারি। Continued use মানে updated terms এ সম্মতি।</p>

    <h2>১০. যোগাযোগ / Contact</h2>
    <p><a href="mailto:<?php echo $email; ?>"><?php echo $email; ?></a></p>
    <?php
    return ob_get_clean();
}

/**
 * Auto-create legal pages on theme activation (if missing).
 * Pages are created as drafts so admin can review before publishing.
 */
function prolex_create_legal_pages() {
    $pages = array(
        'privacy-policy'                => array(
            'title'    => __( 'Privacy Policy', 'prolex' ),
            'template' => 'page-privacy-policy.php',
            'content'  => prolex_default_privacy_policy(),
        ),
        'terms-and-conditions'          => array(
            'title'    => __( 'Terms & Conditions', 'prolex' ),
            'template' => 'page-terms-conditions.php',
            'content'  => prolex_default_terms_conditions(),
        ),
        'plugin-installation-policy'    => array(
            'title'    => __( 'Plugin Installation Policy', 'prolex' ),
            'template' => 'page-plugin-installation-policy.php',
            'content'  => '<p>' . esc_html__( 'Add your plugin installation policy here.', 'prolex' ) . '</p>',
        ),
    );

    foreach ( $pages as $slug => $p ) {
        if ( get_page_by_path( $slug ) ) continue;
        $id = wp_insert_post( array(
            'post_title'   => $p['title'],
            'post_name'    => $slug,
            'post_status'  => 'draft',
            'post_type'    => 'page',
            'post_content' => $p['content'],
            'post_author'  => get_current_user_id() ?: 1,
        ) );
        if ( $id && ! is_wp_error( $id ) ) {
            update_post_meta( $id, '_wp_page_template', $p['template'] );
        }
    }
}
add_action( 'after_switch_theme', 'prolex_create_legal_pages' );

/**
 * prolex_legal_updated_date( $slug )
 *
 * Returns the human-readable "Last updated" date for a legal page.
 * Source priority:
 *   1. Child-theme setting (Themes Plugin Settings → Legal Pages): legal_{slug}_updated (YYYY-MM-DD)
 *   2. Today's date (date_i18n)
 *
 * Output is localized via WP's date_format option.
 *
 * @param string $slug One of: privacy, terms, refund
 * @return string Formatted date string ready for echo (already escaped-safe text).
 */
if ( ! function_exists( 'prolex_legal_updated_date' ) ) {
    function prolex_legal_updated_date( $slug = 'privacy' ) {
        $slug = sanitize_key( $slug );
        $allowed = array( 'privacy', 'terms', 'refund' );
        if ( ! in_array( $slug, $allowed, true ) ) {
            $slug = 'privacy';
        }
        $key = 'legal_' . $slug . '_updated';
        $raw = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( $key, '' ) : '';
        $fmt = get_option( 'date_format', 'F j, Y' );
        if ( $raw && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
            $ts = strtotime( $raw );
            if ( $ts ) return date_i18n( $fmt, $ts );
        }
        return date_i18n( $fmt );
    }
}

/**
 * prolex_legal_updated_iso( $slug )
 *
 * Returns ISO 8601 (YYYY-MM-DD) suitable for <time datetime="..."> attributes
 * and JSON-LD schema. Falls back to today if no setting.
 */
if ( ! function_exists( 'prolex_legal_updated_iso' ) ) {
    function prolex_legal_updated_iso( $slug = 'privacy' ) {
        $slug = sanitize_key( $slug );
        $key = 'legal_' . $slug . '_updated';
        $raw = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( $key, '' ) : '';
        if ( $raw && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
            return $raw;
        }
        return date_i18n( 'Y-m-d' );
    }
}

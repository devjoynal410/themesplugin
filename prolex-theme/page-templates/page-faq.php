<?php
/**
 * Template Name: FAQ (Themes Plugin)
 *
 * Dedicated FAQ page — common important questions every customer asks before
 * buying a license. Same answers as the per-product FAQ section, kept in one
 * canonical place + emitted as FAQPage JSON-LD for rich results.
 *
 * All contact values are pulled via prolex_child_get() so the site owner
 * can change them from Appearance → EPBD Settings without editing code.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$wa_raw = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' ) : '8801919052411';
$wa_url = 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $wa_raw );
$email  = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email', 'admin@themesplugin.net' ) : 'admin@themesplugin.net';

/**
 * Canonical list of common important FAQs.
 * Keep in sync with $default_faqs in single-prolex_product.php so customers
 * see the same answers across the site.
 */
$faqs = array(
    array( 'q' => 'এটা কি ১০০% অরিজিনাল লাইসেন্স?', 'a' => 'হ্যাঁ — সরাসরি ডেভেলপার থেকে কেনা অফিসিয়াল অরিজিনাল লাইসেন্স কী। আমরা GPL / Cracked / Nulled কপি কখনো বিক্রি করি না। অর্ডারের পর WP অ্যাডমিন অ্যাক্সেস দিলে আমাদের নিজস্ব অরিজিনাল লাইসেন্স কী দিয়ে আমরা আপনার সাইটে একটিভ করে দেবো ও ইনভয়েস পাঠাবো। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।' ),
    array( 'q' => 'কতদিনের মধ্যে ডেলিভারি পাবো?', 'a' => 'পেমেন্ট কনফার্ম হওয়ার সাথে সাথেই ডেলিভারি শুরু — সাধারণত ৫–১৫ মিনিটের ভেতরেই, আপনি WordPress অ্যাডমিন অ্যাক্সেস দিলে আমাদের টিম আপনার সাইটে আমাদের অরিজিনাল লাইসেন্স কী দিয়ে একটিভ করে দেয় ও ইনভয়েস পাঠায়। লাইসেন্স কী গ্রাহককে দেওয়া হয় না — এতে আপনার লাইসেন্স ও আপডেট অ্যাক্সেস নিরাপদ থাকে।' ),
    array( 'q' => 'ফ্রি ইনস্টলেশন সাপোর্ট কীভাবে পাবো?', 'a' => 'WordPress অ্যাডমিন অ্যাক্সেস (ইউজারনেম + পাসওয়ার্ড বা টেম্পোরারি লগইন) দিলে আমাদের টিম ফ্রি-তে আপনার সাইটে ইনস্টল, একটিভেট ও বেসিক কনফিগারেশন করে দেবে। চাইলে নিজেও স্টেপ-বাই-স্টেপ গাইড পাবেন।' ),
    array( 'q' => 'একটি লাইসেন্স দিয়ে কয়টি সাইটে ব্যবহার করা যাবে?', 'a' => 'আমাদের প্যাকেজ অনুযায়ী — ১ / ৫ / ১০ / ২০ সাইটে ব্যবহার করতে পারবেন। আপনি যে কয়টি সাইট সিলেক্ট করবেন, ঠিক সেই কয়টি সাইটেই আমরা আমাদের অরিজিনাল লাইসেন্স কী দিয়ে একটিভ করে দেবো। বড় প্যাকেজ (Agency / Bulk) লাগলে WhatsApp-এ জানান।' ),
    array( 'q' => 'লাইসেন্স কতদিন সক্রিয় থাকবে? আপডেট পাবো তো?', 'a' => 'আমাদের প্রতিটি প্যাকেজ লাইফটাইম — একবার কিনলেই চিরদিনের জন্য আপডেট, কোনো yearly renewal লাগে না। WordPress Dashboard → Updates থেকে এক ক্লিকেই latest version পাবেন।' ),
    array( 'q' => 'কোন কোন পেমেন্ট মেথড গ্রহণ করেন?', 'a' => 'bKash, Nagad, Rocket, Upay, ব্যাংক ট্রান্সফার, Visa/Mastercard ও PayPal — সব মেথড সাপোর্টেড। অর্ডার পেজ থেকে আপনার পছন্দেরটি বেছে নিন।' ),
    array( 'q' => 'রিফান্ড পলিসি কী?', 'a' => 'লাইসেন্স অ্যাক্টিভেট করার আগে ৩০ দিনের মধ্যে অর্ডার ক্যান্সেল করলে ১০০% রিফান্ড পাবেন। লাইসেন্স অ্যাক্টিভেট হয়ে গেলে যেহেতু সেটি ডিজিটাল ও non-revocable, তাই রিফান্ড পাওয়া যায় না।' ),
    array( 'q' => 'ইনভয়েস বা purchase proof দেওয়া হবে?', 'a' => 'হ্যাঁ — প্রতিটি অর্ডারের জন্য আপনার নাম/কোম্পানি নামে অফিসিয়াল ইনভয়েস ইমেইলে পাঠানো হয়। GST/Tax invoice দরকার হলে অর্ডারের সময় বা সাপোর্টে জানান।' ),
    array( 'q' => 'সাপোর্ট কতক্ষণে রেসপন্স পাবো? বাংলায় সাপোর্ট আছে কি?', 'a' => 'হ্যাঁ — পুরো সাপোর্ট বাংলা ও ইংরেজি দু\'টোতেই। অফিস আওয়ারে গড়ে ৫–৩০ মিনিটে WhatsApp রেসপন্স, ইমেইলে ১–৪ ঘণ্টায় উত্তর। জরুরি issue-তে priority handling।' ),
    array( 'q' => 'ইনস্টল করার পর কোনো সমস্যা হলে কী করব?', 'a' => 'প্রথম ৩০ দিন ফ্রি troubleshooting দেওয়া হয় — conflict, error, broken layout, license activation যেকোনো ইস্যু আমরা সমাধান করে দেব। শুধু WhatsApp-এ স্ক্রিনশট সহ মেসেজ দিন।' ),
    array( 'q' => 'একই লাইসেন্স পরে অন্য ডোমেইনে ট্রান্সফার করা যাবে?', 'a' => 'না — এই লাইসেন্স non-transferable. অর্ডারের সময় আপনি যে ডোমেইনটি দেবেন, লাইসেন্স শুধুমাত্র সেই একটি ডোমেইনেই activate করা হবে এবং পরবর্তীতে অন্য কোনো ডোমেইনে স্থানান্তর করার সুযোগ নেই। তাই অর্ডার করার আগে সঠিক final ডোমেইন (যেমন example.com — www বা subdomain নয়) নিশ্চিত করে দিন। একই ডোমেইন অন্য হোস্টিং-এ মাইগ্রেট করলে লাইসেন্স কাজ করতে থাকবে — কোনো সমস্যা নেই।' ),
    array( 'q' => 'অর্ডার করার পর আমাকে কী কী তথ্য দিতে হবে এবং অ্যাডমিন অ্যাক্সেস দেওয়া কতটা নিরাপদ?', 'a' => 'অর্ডারের পর আপনাকে শুধু (১) যে সাইট(গুলো)তে অ্যাক্টিভ করতে চান তার URL, (২) সেই সাইটের WordPress অ্যাডমিন ইউজারনেম + পাসওয়ার্ড অথবা Temporary Login (Plugin) এর লিংক দিতে হবে। আমরা Temporary Login-কে recommend করি — এতে আপনি সময়সীমা ও permission সেট করতে পারবেন এবং কাজ শেষ হলে এক ক্লিকে অ্যাক্সেস revoke করে দিতে পারবেন। আমাদের টিম শুধুমাত্র লাইসেন্স অ্যাক্টিভেশন ও বেসিক কনফিগারেশনের কাজটুকু করে — কোনো ডেটা, ইউজার ইনফো বা ফাইল কপি করা হয় না। কাজ শেষে আপনি পাসওয়ার্ড পরিবর্তন করে নিতে পারেন।' ),
    array( 'q' => 'লাইসেন্স কী আপনারা গ্রাহককে দেন না কেন? এটা কি স্বচ্ছ পদ্ধতি?', 'a' => 'আমাদের প্রতিটি অরিজিনাল লাইসেন্স কী একটি multi-site / agency tier লাইসেন্স — যেটি আমরা একাধিক গ্রাহকের নির্দিষ্ট সংখ্যক সাইটে অ্যাক্টিভ করে সার্ভিস হিসেবে দিই। এই কারণেই আপনি অরিজিনাল প্যাকেজের তুলনায় ৭০-৯০% কম দামে অরিজিনাল লাইসেন্সের সুবিধা পাচ্ছেন। যদি লাইসেন্স কী সরাসরি গ্রাহককে দেওয়া হতো, তাহলে সেটি দ্রুত শেয়ার হয়ে blacklist হয়ে যেত এবং সব গ্রাহকেরই আপডেট বন্ধ হয়ে যেত। তাই আমরা কী আমাদের কাছে রেখে আপনার সাইট অ্যাক্টিভ করে দিই — এতে আপনি অরিজিনাল আপডেট, ফিচার ও সিকিউরিটি সবকিছুই পান, কী হাতে না থাকলেও।' ),
    array( 'q' => 'যদি ভবিষ্যতে আমার সাইট পুনরায় ইনস্টল করতে হয় বা সার্ভার পরিবর্তন করি, তখন কীভাবে রি-অ্যাক্টিভেট হবে?', 'a' => 'যেকোনো সময়, যেকোনো কারণে (hosting migration, fresh install, restore from backup, domain change) আপনার সাইটে পুনরায় অ্যাক্টিভেশন দরকার হলে শুধু WhatsApp-এ মেসেজ দিন — আমরা ফ্রি-তে আবার অ্যাক্টিভ করে দেবো। আপনি যতদিন আমাদের গ্রাহক, ততদিন এই রি-অ্যাক্টিভেশন সাপোর্ট আনলিমিটেড, অতিরিক্ত কোনো চার্জ নেই।' ),
    array( 'q' => 'Localhost / staging সাইটে অ্যাক্টিভেট করা যাবে?', 'a' => 'লোকাল হোস্টে (127.0.0.1, .test, .local, XAMPP/Local by Flywheel ইত্যাদি) আমরা লাইসেন্স অ্যাক্টিভ করে দেই না — শুধুমাত্র public live ডোমেইনে সার্ভিস activate করা হয়। তাই অর্ডারের সময় অবশ্যই আপনার live ডোমেইন (যেমন example.com) দিন। Staging subdomain (staging.example.com) ও WordPress Multisite সাধারণত activate করে দেওয়া যায়, তবে প্রতিটি subdomain আলাদা activation হিসেবে গণ্য হবে।' ),
    array( 'q' => 'একসাথে একাধিক প্লাগইন / থিম নিলে কোনো ছাড় পাওয়া যাবে?', 'a' => 'হ্যাঁ — Agency / Freelancer / Developer-দের জন্য আমাদের কাস্টম বান্ডেল ডিসকাউন্ট আছে। ৩+ প্রোডাক্ট একসাথে নিলে সাধারণত ১০-২৫% অতিরিক্ত ডিসকাউন্ট, এবং বড় বান্ডেলে (১০+ প্রোডাক্ট) আরও বেশি। আপনার পছন্দের প্রোডাক্ট লিস্ট WhatsApp-এ পাঠান, আমরা কাস্টম কোট দেবো।' ),
);
?>

<main id="primary" class="site-main prolex-info-page">

    <section class="ph-hero ph-hero--compact">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-container--narrow">
            <span class="ph-eyebrow"><span class="ph-dot"></span>FAQ</span>
            <h1 class="ph-hero__title"><span class="ph-gradient"><?php echo esc_html( get_the_title() ?: 'প্রায়শই জিজ্ঞাসিত প্রশ্ন' ); ?></span></h1>
            <p class="ph-hero__sub">অর্ডার, লাইসেন্স, ডেলিভারি, ইনস্টলেশন, রিফান্ড — সব গুরুত্বপূর্ণ প্রশ্নের উত্তর এক জায়গায়।</p>
        </div>
    </section>

    <section class="ps-section ps-faq-section">
        <div class="ps-container ps-narrow-sm">
            <div class="ps-head">
                <p class="ps-eyebrow">Common Questions</p>
                <h2>সবচেয়ে বেশি জিজ্ঞাসিত প্রশ্ন</h2>
                <p class="ps-muted">খুঁজে না পেলে নিচে WhatsApp বা ইমেইলে মেসেজ দিন — আমরা দ্রুত সাহায্য করবো।</p>
            </div>
            <div class="ps-faqs" id="ps-faqs-list">
                <?php foreach ( $faqs as $i => $f ) : ?>
                    <details class="ps-faq" data-q="<?php echo esc_attr( mb_strtolower( $f['q'] . ' ' . $f['a'] ) ); ?>"<?php echo $i === 0 ? ' open' : ''; ?>>
                        <summary>
                            <span class="ps-faq__num"><?php echo esc_html( str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) ); ?></span>
                            <span class="ps-faq__q"><?php echo esc_html( $f['q'] ); ?></span>
                            <span class="ps-faq__chevron" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
                        </summary>
                        <div class="ps-faq__a"><p><?php echo esc_html( $f['a'] ); ?></p></div>
                    </details>
                <?php endforeach; ?>
            </div>

            <div class="ph-cta-card" style="margin-top:2.5rem;padding:1.75rem;border:1px solid var(--ph-border,#e5e7eb);border-radius:14px;background:var(--ph-surface,#fafafa);text-align:center">
                <h3 style="margin:0 0 .5rem">উত্তর পাননি? আমাদের জিজ্ঞেস করুন</h3>
                <p style="margin:0 0 1rem;color:var(--ph-muted,#6b7280)">বাংলা / ইংরেজি — যেকোনো ভাষায় WhatsApp বা ইমেইলে দ্রুত উত্তর পাবেন।</p>
                <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap">
                    <a class="ph-btn ph-btn--whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">WhatsApp-এ মেসেজ দিন</a>
                    <a class="ph-btn ph-btn--secondary" href="mailto:<?php echo esc_attr( $email ); ?>">ইমেইল: <?php echo esc_html( $email ); ?></a>
                </div>
            </div>

            <?php
            // FAQPage JSON-LD — emitted from the same $faqs array shown above
            // so Google rich results exactly match what users read on the page.
            $__faq_schema = array(
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => array(),
            );
            foreach ( $faqs as $__f ) {
                if ( empty( $__f['q'] ) || empty( $__f['a'] ) ) continue;
                $__faq_schema['mainEntity'][] = array(
                    '@type'          => 'Question',
                    'name'           => wp_strip_all_tags( (string) $__f['q'] ),
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => wp_strip_all_tags( (string) $__f['a'] ),
                    ),
                );
            }
            if ( ! empty( $__faq_schema['mainEntity'] ) ) {
                echo '<script type="application/ld+json">' . wp_json_encode(
                    $__faq_schema,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ) . '</script>';
            }
            ?>
        </div>
    </section>

</main>

<?php get_footer();
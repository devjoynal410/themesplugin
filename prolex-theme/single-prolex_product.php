<?php
/** Single product — Landing page (rani4 style) */
get_header();
while ( have_posts() ) : the_post();
    $pid      = get_the_ID();
    $price    = (int) prolex_get_price( $pid );
    $old      = (int) prolex_get_old_price( $pid );
    $badge    = prolex_get_badge( $pid );
    $features = prolex_get_features( $pid );
    $buy      = prolex_get_buy_url( $pid );
    $wa       = get_theme_mod( 'prolex_footer_whatsapp', 'https://wa.me/8801919052411' );
    $cats     = get_the_terms( $pid, 'product_cat' );
    $tag      = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : __( 'Premium Plugin', 'prolex' );
    $tagline  = (string) get_post_meta( $pid, '_prolex_tagline', true );
    $desc     = $tagline ?: ( get_the_excerpt() ? get_the_excerpt() : wp_trim_words( strip_tags( get_the_content() ), 30 ) );
    $body     = trim( wp_strip_all_tags( get_the_content() ) );

    // Pricing tiers (1 / 5 / 10 / 20 sites) — custom override via meta, else auto-compute.
    $custom_tiers = function_exists( 'prolex_get_tiers' ) ? prolex_get_tiers( $pid ) : [];
    $tiers = ! empty( $custom_tiers ) ? $custom_tiers : ( $price ? [
        [ 'sites' => 1,   'price' => $price,                      'label' => '১ সাইট',     'popular' => false, 'old' => 0 ],
        [ 'sites' => 5,   'price' => (int) round( $price * 3.5 ), 'label' => '৫ সাইট',     'popular' => true,  'old' => $price * 5 ],
        [ 'sites' => 10,  'price' => (int) round( $price * 6 ),   'label' => '১০ সাইট',    'popular' => false, 'old' => $price * 10 ],
        [ 'sites' => 20,  'price' => (int) round( $price * 10 ),  'label' => '২০ সাইট',    'popular' => false, 'old' => $price * 20 ],
    ] : [] );

    $default_problems = [
        'Nulled / Cracked প্লাগইন ব্যবহার করে সাইট হ্যাক হওয়ার ভয়?',
        'অফিসিয়াল দাম অনেক বেশি — ডলারে পে করার ঝামেলা?',
        'লাইসেন্স কী না থাকায় আপডেট ও সাপোর্ট মিস করছেন?',
        'ইন্সটল / সেটআপ নিয়ে আটকে গেছেন, কেউ হেল্প করছে না?',
        'ডুয়াল কারেন্সি কার্ড নেই — বিদেশি পেমেন্ট গেটওয়েতে পে করতে পারছেন না?',
        'প্রিমিয়াম প্লাগইনের দাম ৳১০,০০০+ — বাজেটে কুলাচ্ছে না?',
        'GPL সাইট থেকে ডাউনলোড করা ফাইলে ম্যালওয়্যার / ব্যাকডোর ভয় পাচ্ছেন?',
        'পুরোনো ভার্সন ব্যবহার করায় সাইট স্লো ও সিকিউরিটি রিস্কে আছে?',
        'অফিসিয়াল সাপোর্ট ইংরেজিতে — সমস্যা ঠিকমতো বোঝাতে পারছেন না?',
        'ক্লায়েন্টের সাইটে দ্রুত একটিভ করতে হবে কিন্তু লাইসেন্স হাতে নেই?',
        'একটাই লাইসেন্স দিয়ে একাধিক সাইটে ব্যবহার করতে চান — অফিসিয়ালে দাম দ্বিগুণ?',
        'প্রিমিয়াম ফিচার ছাড়া ক্লায়েন্টকে প্রফেশনাল সাইট ডেলিভার দেওয়া কঠিন হয়ে যাচ্ছে?',
        'অ্যাডঅন বা Pro এক্সটেনশন আনলক না থাকায় ডিজাইনে লিমিটেশন আসছে?',
        'এক্সপায়ার্ড লাইসেন্স — রিনিউ চার্জ অরিজিনাল দামের সমান চাচ্ছে?',
        'বাংলাদেশ থেকে bKash / Nagad / কার্ডে সহজে কেনার অপশন খুঁজে পাচ্ছেন না?',
        'অর্ডার দেওয়ার পর কখন ডেলিভারি পাবেন তা নিয়ে নিশ্চয়তা নেই?',
        'রিফান্ড পলিসি অস্পষ্ট — কাজ না করলে টাকা ফেরত পাবেন কিনা সংশয়?',
        'একসাথে একাধিক প্লাগইন / থিম দরকার — বান্ডেল ডিসকাউন্ট পাচ্ছেন না?',
        'লাইসেন্স কী হারিয়ে গেলে রিকভারি বা রি-অ্যাসাইন করার সাপোর্ট নেই?',
        'ইনভয়েস / VAT রিসিট দরকার এজেন্সির হিসাবের জন্য — কেউ দিচ্ছে না?',
    ];
    $custom_problems = function_exists( 'prolex_get_problems' ) ? prolex_get_problems( $pid ) : [];
    $problems = ! empty( $custom_problems ) ? $custom_problems : $default_problems;
    $default_features = [
        '১০০% অরিজিনাল লাইসেন্স কী',
        'আমাদের অরিজিনাল লাইসেন্স কী দিয়ে আপনার সাইটে একটিভ করে দেব',
        'GPL / Cracked / Nulled কপি আমরা বিক্রি করি না',
        'লাইফটাইম আপডেট ও সাপোর্ট',
        '১–২০ Site Use',
        'Lifetime Free Updates',
        '৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড',
        'ফ্রি ইনস্টলেশন সাপোর্ট',
    ];
    // Merge custom product features with universal defaults so every product
    // shows a complete benefits list (custom first, then defaults — de-duped).
    $universal_features = [
        '১০০% অরিজিনাল লাইসেন্স কী (অফিসিয়াল সোর্স)',
        'আমাদের অরিজিনাল লাইসেন্স কী দিয়ে আপনার সাইটে একটিভ করে দেব',
        'GPL / Cracked / Nulled কপি আমরা বিক্রি করি না',
        'অফিসিয়াল সার্ভার থেকে সরাসরি লাইফটাইম আপডেট',
        '১ / ৫ / ১০ / ২০ সাইট প্যাকেজ — যেকোনোটি বেছে নিন',
        'ফ্রি ইনস্টলেশন ও বেসিক কনফিগারেশন সাপোর্ট',
        '৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি',
        'বাংলা সাপোর্ট (সকাল ৮টা – রাত ১০টা)',
        'WhatsApp / Email-এ দ্রুত রেসপন্স',
        'অফিসিয়াল ইনভয়েস ও purchase proof প্রদান',
        'bKash / Nagad / Rocket / Card / PayPal — সব পেমেন্ট মেথড',
        'ম্যালওয়্যার / ব্যাকডোর-মুক্ত ১০০% ক্লিন ফাইল',
        'লাইসেন্স blacklist হওয়ার কোনো ঝুঁকি নেই',
        'ক্লায়েন্ট সাইটে ব্যবহার করার পূর্ণ অধিকার',
        '৩০ দিন ফ্রি troubleshooting সাপোর্ট',
    ];
    $custom_feats = ! empty( $features ) ? array_values( array_filter( array_map( 'trim', (array) $features ) ) ) : [];
    if ( ! empty( $custom_feats ) ) {
        $merged = $custom_feats;
        // Append universal defaults (case-insensitive de-dup)
        $lower_existing = array_map( 'mb_strtolower', $merged );
        foreach ( $universal_features as $uf ) {
            if ( ! in_array( mb_strtolower( $uf ), $lower_existing, true ) ) {
                $merged[] = $uf;
                $lower_existing[] = mb_strtolower( $uf );
            }
        }
        $feature_list = $merged;
    } else {
        $feature_list = array_merge( $default_features, $universal_features );
        // De-dup
        $seen = []; $tmp = [];
        foreach ( $feature_list as $f ) {
            $k = mb_strtolower( trim( $f ) );
            if ( $k === '' || isset( $seen[ $k ] ) ) continue;
            $seen[ $k ] = 1; $tmp[] = $f;
        }
        $feature_list = $tmp;
    }
    $default_steps = [
        [ 'i' => '1', 'icon' => '⬇',  'title' => 'অর্ডার করুন',         'desc' => 'WhatsApp বা সাইট থেকে ১ মিনিটে অর্ডার সম্পন্ন করুন।' ],
        [ 'i' => '2', 'icon' => '🔑', 'title' => 'WP অ্যাডমিন অ্যাক্সেস দিন', 'desc' => 'অর্ডারের পর আপনার সাইটের WordPress অ্যাডমিন অ্যাক্সেস দিন — আমাদের টিম আমাদের অরিজিনাল লাইসেন্স কী দিয়ে দ্রুত একটিভ করে দেবো। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।' ],
        [ 'i' => '3', 'icon' => '🚀', 'title' => 'ইন্সটল ও লঞ্চ',          'desc' => 'ফ্রি ইন্সটলেশন সাপোর্ট নিয়ে সাইট লঞ্চ করুন আজই।' ],
    ];
    $custom_steps = function_exists( 'prolex_get_steps' ) ? prolex_get_steps( $pid ) : [];
    $steps = ! empty( $custom_steps ) ? $custom_steps : $default_steps;
    $default_faqs = [
        [ 'topic' => 'originality', 'q' => 'এটা কি ১০০% অরিজিনাল লাইসেন্স?', 'a' => 'হ্যাঁ — সরাসরি ডেভেলপার থেকে কেনা অফিসিয়াল অরিজিনাল লাইসেন্স কী। আমরা GPL / Cracked / Nulled কপি কখনো বিক্রি করি না। অর্ডারের পর WP অ্যাডমিন অ্যাক্সেস দিলে আমাদের নিজস্ব অরিজিনাল লাইসেন্স কী দিয়ে আমরা আপনার সাইটে একটিভ করে দেবো ও ইনভয়েস পাঠাবো। লাইসেন্স কী গ্রাহককে দেওয়া হয় না।' ],
        [ 'topic' => 'delivery-time', 'q' => 'কতদিনের মধ্যে ডেলিভারি পাবো?', 'a' => 'পেমেন্ট কনফার্ম হওয়ার সাথে সাথেই ডেলিভারি শুরু — সাধারণত ৫–১৫ মিনিটের ভেতরেই, আপনি WordPress অ্যাডমিন অ্যাক্সেস দিলে আমাদের টিম আপনার সাইটে আমাদের অরিজিনাল লাইসেন্স কী দিয়ে একটিভ করে দেয় ও ইনভয়েস পাঠায়। লাইসেন্স কী গ্রাহককে দেওয়া হয় না — এতে আপনার লাইসেন্স ও আপডেট অ্যাক্সেস নিরাপদ থাকে।' ],
        [ 'topic' => 'free-install', 'q' => 'ফ্রি ইনস্টলেশন সাপোর্ট কীভাবে পাবো?', 'a' => 'WordPress অ্যাডমিন অ্যাক্সেস (ইউজারনেম + পাসওয়ার্ড বা টেম্পোরারি লগইন) দিলে আমাদের টিম ফ্রি-তে আপনার সাইটে ইনস্টল, একটিভেট ও বেসিক কনফিগারেশন করে দেবে। চাইলে নিজেও স্টেপ-বাই-স্টেপ গাইড পাবেন।' ],
        [ 'topic' => 'site-count', 'q' => 'একটি লাইসেন্স দিয়ে কয়টি সাইটে ব্যবহার করা যাবে?', 'a' => 'আমাদের প্যাকেজ অনুযায়ী — ১ / ৫ / ১০ / ২০ সাইটে ব্যবহার করতে পারবেন। আপনি যে কয়টি সাইট সিলেক্ট করবেন, ঠিক সেই কয়টি সাইটেই আমরা আমাদের অরিজিনাল লাইসেন্স কী দিয়ে একটিভ করে দেবো। বড় প্যাকেজ (Agency / Bulk) লাগলে WhatsApp-এ জানান।' ],
        [ 'topic' => 'lifetime-updates', 'q' => 'লাইসেন্স কতদিন সক্রিয় থাকবে? আপডেট পাবো তো?', 'a' => 'আমাদের প্রতিটি প্যাকেজ লাইফটাইম — একবার কিনলেই চিরদিনের জন্য আপডেট, কোনো yearly renewal লাগে না। WordPress Dashboard → Updates থেকে এক ক্লিকেই latest version পাবেন।' ],
        [ 'topic' => 'payment-methods', 'q' => 'কোন কোন পেমেন্ট মেথড গ্রহণ করেন?', 'a' => 'bKash, Nagad, Rocket, Upay, ব্যাংক ট্রান্সফার, Visa/Mastercard ও PayPal — সব মেথড সাপোর্টেড। অর্ডার পেজ থেকে আপনার পছন্দেরটি বেছে নিন।' ],
        [ 'topic' => 'refund', 'q' => 'রিফান্ড পলিসি কী?', 'a' => 'লাইসেন্স অ্যাক্টিভেট করার আগে ৩০ দিনের মধ্যে অর্ডার ক্যান্সেল করলে ১০০% রিফান্ড পাবেন। লাইসেন্স অ্যাক্টিভেট হয়ে গেলে যেহেতু সেটি ডিজিটাল ও non-revocable, তাই রিফান্ড পাওয়া যায় না।' ],
        [ 'topic' => 'invoice', 'q' => 'ইনভয়েস বা purchase proof দেওয়া হবে?', 'a' => 'হ্যাঁ — প্রতিটি অর্ডারের জন্য আপনার নাম/কোম্পানি নামে অফিসিয়াল ইনভয়েস ইমেইলে পাঠানো হয়। GST/Tax invoice দরকার হলে অর্ডারের সময় বা সাপোর্টে জানান।' ],
        [ 'topic' => 'support', 'q' => 'সাপোর্ট কতক্ষণে রেসপন্স পাবো? বাংলায় সাপোর্ট আছে কি?', 'a' => 'হ্যাঁ — পুরো সাপোর্ট বাংলা ও ইংরেজি দু\'টোতেই। অফিস আওয়ারে গড়ে ৫–৩০ মিনিটে WhatsApp রেসপন্স, ইমেইলে ১–৪ ঘণ্টায় উত্তর। জরুরি issue-তে priority handling।' ],
        [ 'topic' => 'troubleshoot', 'q' => 'ইনস্টল করার পর কোনো সমস্যা হলে কী করব?', 'a' => 'প্রথম ৩০ দিন ফ্রি troubleshooting দেওয়া হয় — conflict, error, broken layout, license activation যেকোনো ইস্যু আমরা সমাধান করে দেব। শুধু WhatsApp-এ স্ক্রিনশট সহ মেসেজ দিন।' ],
        [ 'topic' => 'transfer', 'q' => 'একই লাইসেন্স পরে অন্য ডোমেইনে ট্রান্সফার করা যাবে?', 'a' => 'না — এই লাইসেন্স non-transferable. অর্ডারের সময় আপনি যে ডোমেইনটি দেবেন, লাইসেন্স শুধুমাত্র সেই একটি ডোমেইনেই activate করা হবে এবং পরবর্তীতে অন্য কোনো ডোমেইনে স্থানান্তর করার সুযোগ নেই। তাই অর্ডার করার আগে সঠিক final ডোমেইন (যেমন example.com — www বা subdomain নয়) নিশ্চিত করে দিন। একই ডোমেইন অন্য হোস্টিং-এ মাইগ্রেট করলে লাইসেন্স কাজ করতে থাকবে — কোনো সমস্যা নেই।' ],
        [ 'topic' => 'order-info-security', 'q' => 'অর্ডার করার পর আমাকে কী কী তথ্য দিতে হবে এবং অ্যাডমিন অ্যাক্সেস দেওয়া কতটা নিরাপদ?', 'a' => 'অর্ডারের পর আপনাকে শুধু (১) যে সাইট(গুলো)তে অ্যাক্টিভ করতে চান তার URL, (২) সেই সাইটের WordPress অ্যাডমিন ইউজারনেম + পাসওয়ার্ড অথবা Temporary Login (Plugin) এর লিংক দিতে হবে। আমরা Temporary Login-কে recommend করি — এতে আপনি সময়সীমা ও permission সেট করতে পারবেন এবং কাজ শেষ হলে এক ক্লিকে অ্যাক্সেস revoke করে দিতে পারবেন। আমাদের টিম শুধুমাত্র লাইসেন্স অ্যাক্টিভেশন ও বেসিক কনফিগারেশনের কাজটুকু করে — কোনো ডেটা, ইউজার ইনফো বা ফাইল কপি করা হয় না। কাজ শেষে আপনি পাসওয়ার্ড পরিবর্তন করে নিতে পারেন।' ],
        [ 'topic' => 'key-not-given', 'q' => 'লাইসেন্স কী আপনারা গ্রাহককে দেন না কেন? এটা কি স্বচ্ছ পদ্ধতি?', 'a' => 'আমাদের প্রতিটি অরিজিনাল লাইসেন্স কী একটি multi-site / agency tier লাইসেন্স — যেটি আমরা একাধিক গ্রাহকের নির্দিষ্ট সংখ্যক সাইটে অ্যাক্টিভ করে সার্ভিস হিসেবে দিই। এই কারণেই আপনি অরিজিনাল প্যাকেজের তুলনায় ৭০-৯০% কম দামে অরিজিনাল লাইসেন্সের সুবিধা পাচ্ছেন। যদি লাইসেন্স কী সরাসরি গ্রাহককে দেওয়া হতো, তাহলে সেটি দ্রুত শেয়ার হয়ে blacklist হয়ে যেত এবং সব গ্রাহকেরই আপডেট বন্ধ হয়ে যেত। তাই আমরা কী আমাদের কাছে রেখে আপনার সাইট অ্যাক্টিভ করে দিই — এতে আপনি অরিজিনাল আপডেট, ফিচার ও সিকিউরিটি সবকিছুই পান, কী হাতে না থাকলেও।' ],
        [ 'topic' => 'reactivation', 'q' => 'যদি ভবিষ্যতে আমার সাইট পুনরায় ইনস্টল করতে হয় বা সার্ভার পরিবর্তন করি, তখন কীভাবে রি-অ্যাক্টিভেট হবে?', 'a' => 'যেকোনো সময়, যেকোনো কারণে (hosting migration, fresh install, restore from backup, domain change) আপনার সাইটে পুনরায় অ্যাক্টিভেশন দরকার হলে শুধু WhatsApp-এ মেসেজ দিন — আমরা ফ্রি-তে আবার অ্যাক্টিভ করে দেবো। আপনি যতদিন আমাদের গ্রাহক, ততদিন এই রি-অ্যাক্টিভেশন সাপোর্ট আনলিমিটেড, অতিরিক্ত কোনো চার্জ নেই।' ],
        [ 'topic' => 'compatibility', 'q' => 'WordPress / WooCommerce / অন্য থিম-প্লাগইনের সাথে কম্প্যাটিবিলিটি কেমন? কনফ্লিক্ট হলে কী হবে?', 'a' => 'আমরা সব প্রোডাক্ট অফিসিয়াল ভেন্ডর থেকেই দেই — তাই latest WordPress, WooCommerce, PHP 8.x ও জনপ্রিয় সব থিম/প্লাগইনের সাথে এগুলো ১০০% কম্প্যাটিবল। ইনস্টলেশনের পর কোনো প্লাগইন/থিম conflict, JS error, layout break বা WooCommerce-এর সাথে অসামঞ্জস্যতা দেখা দিলে প্রথম ৩০ দিন আমাদের টিম free troubleshoot করে দেবে — স্ক্রিনশট/স্ক্রিন রেকর্ডিং সহ WhatsApp-এ পাঠান, আমরা সাইটে গিয়ে সমস্যা শনাক্ত করে সমাধান করে দেবো।' ],
        [ 'topic' => 'localhost-staging', 'q' => 'Localhost / staging সাইটে অ্যাক্টিভেট করা যাবে? Subdomain ও Multisite-এ কাজ করবে?', 'a' => 'লোকাল হোস্টে (127.0.0.1, .test, .local, XAMPP/Local by Flywheel ইত্যাদি) আমরা লাইসেন্স অ্যাক্টিভ করে দেই না — শুধুমাত্র public live ডোমেইনে সার্ভিস activate করা হয়। তাই অর্ডারের সময় অবশ্যই আপনার live ডোমেইন (যেমন example.com) দিন। Staging subdomain (যেমন staging.example.com, dev.example.com) ও WordPress Multisite (network-wide) সাধারণত activate করে দেওয়া যায়, তবে প্রতিটি subdomain বা network site আলাদা activation হিসেবে গণ্য হবে — অর্ডারের আগে WhatsApp-এ কনফার্ম করে নিন। ডেভেলপমেন্টের জন্য আপনি লোকালে কাজ চালিয়ে যান, তারপর live ডোমেইনে deploy করার পর আমরা সেখানে অ্যাক্টিভ করে দেব।' ],
        [ 'topic' => 'demo-trial', 'q' => 'অর্ডার দেওয়ার আগে আমি কি প্রোডাক্ট ডেমো দেখতে পারি বা Free trial আছে?', 'a' => 'প্রতিটি প্রোডাক্ট পেইজে আমরা ভিডিও ডেমো, লাইভ ডেমো লিংক, স্ক্রিনশট গ্যালারি ও বিস্তারিত ফিচার লিস্ট দিয়ে রেখেছি — সিদ্ধান্ত নেওয়ার আগে সব দেখে নিন। অফিসিয়াল ভেন্ডররা সাধারণত free trial দেয় না (premium product বলে), তবে অধিকাংশ প্রোডাক্টের একটি free / lite version WordPress.org-এ আছে — সেটি দিয়ে আপনি UI ও basic feature পরখ করতে পারেন, তারপর pro feature-এর জন্য আমাদের থেকে অরিজিনাল লাইসেন্স নিন। নির্দিষ্ট প্রোডাক্টের ব্যাপারে confusion থাকলে WhatsApp-এ জানান, আমরা guidance দেব।' ],
        [ 'topic' => 'bundle-discount', 'q' => 'একসাথে একাধিক প্লাগইন / থিম নিলে কোনো ছাড় বা বান্ডেল অফার পাওয়া যাবে?', 'a' => 'হ্যাঁ — Agency / Freelancer / Developer-দের জন্য আমাদের কাস্টম বান্ডেল ডিসকাউন্ট আছে। ৩+ প্রোডাক্ট একসাথে নিলে সাধারণত ১০-২৫% অতিরিক্ত ডিসকাউন্ট, এবং বড় বান্ডেলে (১০+ product / agency pack) আরও বেশি, সাথে priority support ও free quarterly re-activation। শুধু WhatsApp-এ আপনার প্রয়োজনীয় প্রোডাক্ট লিস্ট পাঠান, আমরা কাস্টম কোটেশন ও invoice দিয়ে দেব।' ],
    ];
    $custom_faqs = function_exists( 'prolex_get_faqs' ) ? prolex_get_faqs( $pid ) : [];
    // Product-specific FAQs — auto-generated from product title so every page
    // shows questions that mention this exact product by name.
    $__pname = get_the_title( $pid );
    $__cat   = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : 'প্রোডাক্ট';
    $product_faqs = [
        [
            'topic' => 'activation-process',
            'q' => $__pname . ' কেনার পর কীভাবে আমার সাইটে অ্যাক্টিভ হবে?',
            'a' => 'অর্ডার কনফার্ম হওয়ার পর আপনি শুধু WordPress অ্যাডমিন অ্যাক্সেস (ইউজারনেম + পাসওয়ার্ড অথবা Temporary Login লিংক) দেবেন। আমাদের টিম আমাদের নিজস্ব অরিজিনাল লাইসেন্স কী দিয়ে ' . $__pname . ' আপনার সাইটে ইনস্টল ও অ্যাক্টিভ করে দেবে — সাধারণত ৫-১৫ মিনিটে। লাইসেন্স কী গ্রাহককে দেওয়া হয় না, কিন্তু সব অরিজিনাল ফিচার ও আপডেট আপনি পাবেন।',
        ],
        [
            'topic' => 'originality',
            'q' => $__pname . ' কি ১০০% অরিজিনাল নাকি GPL / Nulled কপি?',
            'a' => 'আমরা ' . $__pname . ' শুধুমাত্র অফিসিয়াল ডেভেলপার / ভেন্ডর-অথরাইজড সোর্স থেকে কেনা ১০০% অরিজিনাল লাইসেন্স কী দিয়ে অ্যাক্টিভ করি। GPL / Cracked / Nulled কপি আমরা কখনোই বিক্রি করি না। ফলে অফিসিয়াল সার্ভার থেকে সরাসরি আপডেট, সব premium feature unlocked এবং কোনো malware / backdoor-এর ঝুঁকি নেই।',
        ],
        [
            'topic' => 'premium-unlocked',
            'q' => $__pname . ' এর সব premium ফিচার / Pro add-on কি আনলক থাকবে?',
            'a' => 'হ্যাঁ — অরিজিনাল লাইসেন্স দিয়ে অ্যাক্টিভ হওয়ার পর ' . $__pname . '-এর সব Pro / Premium ফিচার, modules, templates, add-ons, settings পুরোপুরি আনলকড থাকবে। কোনো ফিচার lock বা "upgrade required" notice আসবে না — যেমনটা অফিসিয়াল ভেন্ডর থেকে কিনলে পেতেন, ঠিক তেমনই।',
        ],
        [
            'topic' => 'compatibility',
            'q' => $__pname . ' কি latest WordPress, PHP 8.x ও WooCommerce-এর সাথে কম্প্যাটিবল?',
            'a' => $__pname . ' অফিসিয়াল ভেন্ডর থেকে আসা ফাইল — তাই latest WordPress, PHP 8.0/8.1/8.2/8.3 এবং WooCommerce-এর সাথে ১০০% কম্প্যাটিবল। অন্য কোনো জনপ্রিয় থিম বা প্লাগইনের সাথে conflict দেখা দিলে প্রথম ৩০ দিন আমাদের টিম free troubleshoot করে দেবে।',
        ],
        [
            'topic' => 'lifetime-updates',
            'q' => $__pname . ' কি লাইফটাইম আপডেট পাবে?',
            'a' => 'হ্যাঁ — আপনার প্যাকেজে লাইফটাইম আপডেট অন্তর্ভুক্ত। ' . $__pname . '-এর নতুন version রিলিজ হলেই WordPress Dashboard → Updates-এ অটোমেটিক notification আসবে এবং এক ক্লিকেই সিকিউরভাবে আপডেট নেওয়া যাবে। কোনো yearly renewal বা বাড়তি চার্জ নেই।',
        ],
        [
            'topic' => 'site-count',
            'q' => $__pname . ' কয়টি সাইটে ব্যবহার করতে পারবো?',
            'a' => 'আমাদের প্যাকেজ অনুযায়ী — ১ / ৫ / ১০ / ২০ সাইটে ' . $__pname . ' ব্যবহার করতে পারবেন। আপনি যে কয়টি সাইট সিলেক্ট করবেন, ঠিক সেই কয়টি সাইটেই আমরা অ্যাক্টিভ করে দেবো। পরবর্তীতে আরও সাইট যোগ করতে চাইলে শুধু upgrade ফি দিয়ে অতিরিক্ত site slot নিতে পারবেন। বড় agency / bulk প্যাকেজ লাগলে WhatsApp-এ জানান।',
        ],
        [
            'topic' => 'reactivation',
            'q' => $__pname . ' রিইনস্টল বা সার্ভার পরিবর্তনে কি আবার অ্যাক্টিভ করতে হবে?',
            'a' => 'হ্যাঁ, এবং সেটি সম্পূর্ণ ফ্রি। যেকোনো কারণে (hosting migration, fresh install, backup restore) ' . $__pname . ' পুনরায় অ্যাক্টিভেট করার দরকার হলে শুধু WhatsApp-এ মেসেজ দিন — আমরা একই দিনেই ফ্রি-তে রি-অ্যাক্টিভ করে দেবো। যতদিন আপনি আমাদের গ্রাহক, এই সাপোর্ট আনলিমিটেড।',
        ],
    ];
    // Merge order: product_faqs (product-name-specific) → custom_faqs (admin) → default_faqs (generic).
    // De-dup by BOTH 'topic' key and lowercased question — so a default FAQ
    // covering the same topic as a product_faq (e.g. originality / site-count /
    // lifetime-updates / reactivation / compatibility) is automatically skipped.
    $source = ! empty( $custom_faqs )
        ? array_merge( $product_faqs, $custom_faqs, $default_faqs )
        : array_merge( $product_faqs, $default_faqs );
    $seen_q = []; $seen_t = []; $merged = [];
    foreach ( $source as $f ) {
        $q = mb_strtolower( trim( $f['q'] ?? '' ) );
        $t = mb_strtolower( trim( $f['topic'] ?? '' ) );
        if ( $q === '' ) continue;
        if ( isset( $seen_q[ $q ] ) ) continue;
        if ( $t !== '' && isset( $seen_t[ $t ] ) ) continue;
        $seen_q[ $q ] = 1;
        if ( $t !== '' ) { $seen_t[ $t ] = 1; }
        $merged[] = $f;
    }
    $faqs = $merged;
    $default_benefits = [
        [ 'icon' => '🛡', 'title' => '১০০% Original License' ],
        [ 'icon' => '🔄', 'title' => 'লাইফটাইম আপডেট' ],
        [ 'icon' => '🎧', 'title' => 'বাংলা সাপোর্ট (' . prolex_support_hours( 'line' ) . ')' ],
        [ 'icon' => '⚡', 'title' => 'ইন্সট্যান্ট ডেলিভারি' ],
    ];
    $custom_benefits = function_exists( 'prolex_get_benefits' ) ? prolex_get_benefits( $pid ) : [];
    $benefits = ! empty( $custom_benefits ) ? $custom_benefits : $default_benefits;

    // Related products (same category)
    $related = [];
    if ( $cats && ! is_wp_error( $cats ) ) {
        $q = new WP_Query([
            'post_type'      => 'prolex_product',
            'posts_per_page' => 3,
            'post__not_in'   => [ $pid ],
            'tax_query'      => [[
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => wp_list_pluck( $cats, 'term_id' ),
            ]],
        ]);
        $related = $q->posts;
        wp_reset_postdata();
    }
?>
<main class="ps-page">
    <!-- Hero -->
    <section class="ps-hero">
        <div class="ps-hero__bg"></div>
        <div class="ps-container ps-hero__grid">
            <div class="ps-hero__col">
                <div class="ps-hero__topline">
                    <span class="ps-pill ps-pill--primary">⏱ Limited Time Offer</span>
                    <div class="ps-countdown" data-ps-countdown data-hours="24">
                        <div class="ps-cd"><strong data-h>24</strong><span>Hours</span></div>
                        <div class="ps-cd"><strong data-m>00</strong><span>Mins</span></div>
                        <div class="ps-cd"><strong data-s>00</strong><span>Secs</span></div>
                    </div>
                </div>
                <div class="ps-badges">
                    <span class="ps-pill"><span class="ps-dot"></span><?php echo esc_html( $tag ); ?></span>
                    <?php if ( $badge ): ?><span class="ps-pill ps-pill--primary">✨ <?php echo esc_html( $badge ); ?></span><?php endif; ?>
                    <span class="ps-pill ps-pill--success">✓ Verified License</span>
                </div>
                <h1 class="ps-hero__title"><?php the_title(); ?></h1>
                <?php if ( $desc ): ?><p class="ps-hero__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>

                <div class="ps-rating">
                    <span class="ps-stars">★★★★★</span>
                    <span class="ps-muted">৫/৫ • ১,২০০+ রিভিউ</span>
                    <span class="ps-muted ps-hide-sm">• 👥 ৫,০০০+ গ্রাহক</span>
                </div>

                <?php if ( $price ): ?>
                <div class="ps-price-box">
                    <div>
                        <p class="ps-muted ps-xs">শুরু মাত্র</p>
                        <p class="ps-price-main">৳<?php echo esc_html( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $price ) ) : number_format( $price ) ); ?></p>
                        <p class="ps-muted ps-xs">/ সাইট লাইফটাইম</p>
                    </div>
                    <div class="ps-price-box__old">
                        <?php $strike = $old ?: (int) round( $price * 1.6 ); ?>
                        <p class="ps-muted ps-xs ps-strike">৳<?php echo esc_html( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $strike ) ) : number_format( $strike ) ); ?></p>
                        <p class="ps-discount">~<?php echo (int) round( ( $strike - $price ) / max( 1, $strike ) * 100 ); ?>% ছাড়</p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="ps-trust">
                    <?php echo prolex_license_term_pill( $pid ); ?>
                    <span class="ps-pill ps-pill--sm">🔄 ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড</span>
                    <span class="ps-pill ps-pill--sm">🎁 ফ্রি ইন্সটলেশন</span>
                    <span class="ps-pill ps-pill--sm">✓ Official License</span>
                </div>

                <div class="ps-cta">
                    <a href="#pricing" class="ps-btn ps-btn--primary">প্ল্যান দেখুন<?php if ( $price ): ?> — ৳<?php echo esc_html( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $price ) ) : number_format( $price ) ); ?> থেকে<?php endif; ?> →</a>
                    <a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" class="ps-btn ps-btn--ghost">💬 WhatsApp-এ কথা বলুন</a>
                    <a href="<?php echo esc_url( function_exists( 'prolex_blog_url' ) ? prolex_blog_url( $pid ) : home_url( '/blog/' . $post->post_name . '/' ) ); ?>" class="ps-btn ps-btn--ghost">📖 ব্লগ পড়ুন</a>
                </div>
                <p class="ps-muted ps-xs" style="margin-top:14px">⏱ অর্ডারের পরে ৫ মিনিটে ডেলিভারি</p>
            </div>

            <div class="ps-hero__media">
                <?php
                /**
                 * Smart fallback for gallery image alt/caption when Media Library
                 * fields are empty. Filters out auto-generated filename-style
                 * titles (e.g. "wordfence-premium-1") and falls back to a
                 * professional label built from the product title + position.
                 */
                if ( ! function_exists( 'prolex_gallery_fallback_label' ) ) {
                    function prolex_gallery_fallback_label( $product_id, $attach_id, $index, $total, $type = 'alt' ) {
                        $product_title = trim( (string) get_the_title( $product_id ) );
                        $attach_title  = trim( (string) get_the_title( $attach_id ) );
                        // Treat filename-style titles (only ASCII letters/digits/dashes/underscores, no spaces) as junk.
                        $is_filename_title = ( $attach_title !== '' )
                            && ! preg_match( '/\s/u', $attach_title )
                            && preg_match( '/^[A-Za-z0-9._-]+$/', $attach_title );
                        $clean_attach = $is_filename_title ? '' : $attach_title;
                        $position = sprintf(
                            /* translators: 1: image index, 2: total images */
                            __( 'ছবি %1$d / %2$d', 'prolex' ),
                            $index + 1,
                            max( 1, $total )
                        );
                        if ( $type === 'caption' ) {
                            // Caption fallback: only echo a real attachment title; otherwise stay empty so
                            // <figcaption> hides via :empty (no auto-generated "অফিসিয়াল প্রোডাক্ট প্রিভিউ").
                            if ( $clean_attach ) {
                                return $clean_attach;
                            }
                            return '';
                        }
                        // alt
                        if ( $clean_attach ) {
                            return $clean_attach;
                        }
                        if ( $total > 1 ) {
                            return $product_title . ' — ' . $position;
                        }
                        return $product_title;
                    }
                }

                // Dynamic gallery: featured image + all images attached to this product
                $__gallery = array();
                $__feat_id = get_post_thumbnail_id( $pid );
                if ( $__feat_id ) { $__gallery[] = (int) $__feat_id; }
                $__attached = get_children( array(
                    'post_parent'    => $pid,
                    'post_type'      => 'attachment',
                    'post_mime_type' => 'image',
                    'orderby'        => 'menu_order ID',
                    'order'          => 'ASC',
                    'numberposts'    => 20,
                ) );
                if ( $__attached ) {
                    foreach ( $__attached as $__a ) {
                        if ( ! in_array( (int) $__a->ID, $__gallery, true ) ) {
                            $__gallery[] = (int) $__a->ID;
                        }
                    }
                }
                $__gallery_total = count( $__gallery );
                $__main_id  = $__gallery ? $__gallery[0] : 0;
                $__main_url = $__main_id ? wp_get_attachment_image_url( $__main_id, 'large' ) : '';
                $__main_full= $__main_id ? wp_get_attachment_image_url( $__main_id, 'full' )  : '';
                $__main_alt = $__main_id ? trim( (string) get_post_meta( $__main_id, '_wp_attachment_image_alt', true ) ) : '';
                if ( ! $__main_alt && $__main_id ) {
                    $__main_alt = prolex_gallery_fallback_label( $pid, $__main_id, 0, $__gallery_total, 'alt' );
                }
                if ( ! $__main_alt ) { $__main_alt = get_the_title( $pid ); }
                $__main_cap = $__main_id ? trim( (string) wp_get_attachment_caption( $__main_id ) ) : '';
                if ( ! $__main_cap && $__main_id ) {
                    $__main_cap = prolex_gallery_fallback_label( $pid, $__main_id, 0, $__gallery_total, 'caption' );
                }
                ?>
                <figure class="ps-hero__img" data-ps-gallery itemscope itemtype="https://schema.org/ImageGallery">
                    <?php if ( $__main_url ): ?>
                        <img src="<?php echo esc_url( $__main_url ); ?>" alt="" aria-hidden="true" class="ps-hero__bgimg" data-ps-main-bg loading="eager" width="1200" height="800" />
                        <span itemprop="associatedMedia" itemscope itemtype="https://schema.org/ImageObject">
                            <a href="<?php echo esc_url( $__main_full ); ?>" class="ps-hero__main-link" data-ps-lightbox aria-label="<?php echo esc_attr( $__main_alt ); ?>">
                                <?php
                                // v3.9.43 — Use wp_get_attachment_image() so WordPress emits
                                // srcset + sizes automatically. Hero image is LCP candidate,
                                // so force eager + fetchpriority=high.
                                echo wp_get_attachment_image( $__main_id, 'large', false, array(
                                    'alt'           => $__main_alt,
                                    'title'         => $__main_alt,
                                    'loading'       => 'eager',
                                    'fetchpriority' => 'high',
                                    'decoding'      => 'async',
                                    // Centralized — see inc/layout-widths.php (.ps-hero__grid metrics).
                                    'sizes'         => function_exists( 'prolex_layout_sizes' )
                                                       ? prolex_layout_sizes( 'hero_main' )
                                                       : '(max-width: 900px) 100vw, 560px',
                                    'itemprop'      => 'contentUrl',
                                    'data-ps-main-img' => '',
                                    'data-default-caption' => wp_strip_all_tags( $__main_cap ),
                                ) );
                                ?>
                            </a>
                            <meta itemprop="name" content="<?php echo esc_attr( $__main_alt ); ?>" />
                            <?php if ( $__main_cap ): ?>
                                <figcaption class="ps-hero__figcaption" data-ps-figcaption itemprop="caption"><?php echo esc_html( wp_strip_all_tags( $__main_cap ) ); ?></figcaption>
                            <?php else: ?>
                                <figcaption class="ps-hero__figcaption" data-ps-figcaption itemprop="caption"></figcaption>
                            <?php endif; ?>
                        </span>
                    <?php else: ?>
                        <div class="ps-hero__placeholder"><?php echo esc_html( mb_substr( get_the_title(), 0, 2, 'UTF-8' ) ); ?></div>
                        <figcaption class="ps-hero__figcaption" data-ps-figcaption></figcaption>
                    <?php endif; ?>
                </figure>
                <?php if ( count( $__gallery ) > 1 ): ?>
                <div class="ps-hero__thumbs" role="tablist" aria-label="<?php esc_attr_e( 'Product gallery', 'prolex' ); ?>">
                    <?php foreach ( $__gallery as $__i => $__gid ):
                        $__thumb = wp_get_attachment_image_url( $__gid, 'thumbnail' );
                        $__large = wp_get_attachment_image_url( $__gid, 'large' );
                        $__full  = wp_get_attachment_image_url( $__gid, 'full' );
                        if ( ! $__thumb ) continue;
                        $__talt = trim( (string) get_post_meta( $__gid, '_wp_attachment_image_alt', true ) );
                        if ( ! $__talt ) {
                            $__talt = prolex_gallery_fallback_label( $pid, $__gid, $__i, $__gallery_total, 'alt' );
                        }
                        $__tcap = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $__gid ) ) );
                        if ( ! $__tcap ) {
                            $__tcap = prolex_gallery_fallback_label( $pid, $__gid, $__i, $__gallery_total, 'caption' );
                        }
                        ?>
                        <button type="button"
                                class="ps-hero__thumb<?php echo $__i === 0 ? ' is-active' : ''; ?>"
                                role="tab"
                                aria-selected="<?php echo $__i === 0 ? 'true' : 'false'; ?>"
                                aria-label="<?php echo esc_attr( $__talt ); ?>"
                                data-ps-thumb
                                data-large="<?php echo esc_url( $__large ); ?>"
                                data-full="<?php echo esc_url( $__full ); ?>"
                                data-alt="<?php echo esc_attr( $__talt ); ?>"
                                data-caption="<?php echo esc_attr( $__tcap ); ?>"
                                title="<?php echo esc_attr( $__talt ); ?>">
                            <?php
                            // v3.9.43 — srcset-aware thumbnail (small viewport-correct images).
                            echo wp_get_attachment_image( $__gid, 'thumbnail', false, array(
                                'alt'      => $__talt,
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                                // Centralized — see inc/layout-widths.php (.ps-hero__thumb metrics).
                                'sizes'    => function_exists( 'prolex_layout_sizes' )
                                              ? prolex_layout_sizes( 'hero_thumb' )
                                              : '88px',
                            ) );
                            ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php
                // Schema.org ImageObject JSON-LD for all gallery images (SEO)
                if ( $__gallery ) :
                    $__schema_imgs = array();
                    foreach ( $__gallery as $__si => $__gid ) {
                        $__u = wp_get_attachment_image_url( $__gid, 'full' );
                        if ( ! $__u ) continue;
                        $__a = trim( (string) get_post_meta( $__gid, '_wp_attachment_image_alt', true ) );
                        if ( ! $__a ) {
                            $__a = prolex_gallery_fallback_label( $pid, $__gid, $__si, $__gallery_total, 'alt' );
                        }
                        $__c = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $__gid ) ) );
                        if ( ! $__c ) {
                            $__c = prolex_gallery_fallback_label( $pid, $__gid, $__si, $__gallery_total, 'caption' );
                        }
                        $__meta = wp_get_attachment_metadata( $__gid );
                        $__schema_imgs[] = array_filter( array(
                            '@type'       => 'ImageObject',
                            'contentUrl'  => $__u,
                            'url'         => $__u,
                            'name'        => $__a,
                            'description' => $__c,
                            'caption'     => $__c,
                            'width'       => isset( $__meta['width'] )  ? (int) $__meta['width']  : null,
                            'height'      => isset( $__meta['height'] ) ? (int) $__meta['height'] : null,
                        ) );
                    }
                    if ( $__schema_imgs ) {
                        echo '<script type="application/ld+json">' . wp_json_encode( array(
                            '@context'        => 'https://schema.org',
                            '@type'           => 'ImageGallery',
                            'name'            => get_the_title( $pid ) . ' — Product Gallery',
                            'associatedMedia' => $__schema_imgs,
                        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
                    }
                endif;
                ?>
                <?php $__lic = prolex_get_license_term( $pid ); ?>
                <div class="ps-float ps-float--tr"><span class="ps-float__dot" aria-hidden="true"></span><span class="ps-float__label"><?php echo esc_html( $__lic['label'] ); ?></span></div>
                <div class="ps-float ps-float--bl"><span class="ps-float__check" aria-hidden="true">✓</span><span class="ps-float__label">Original License</span></div>
            </div>
        </div>
    </section>

    <!-- Benefits strip -->
    <section class="ps-benefits">
        <div class="ps-container ps-benefits__grid">
            <?php foreach ( $benefits as $b ): ?>
                <div class="ps-benefit">
                    <div class="ps-benefit__icon"><?php echo esc_html( $b['icon'] ); ?></div>
                    <p><?php echo esc_html( $b['title'] ); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Problem -->
    <section id="problem" class="ps-section">
        <div class="ps-container ps-narrow">
            <div class="ps-head">
                <p class="ps-eyebrow ps-eyebrow--danger">⚠ সমস্যা</p>
                <h2><?php echo esc_html( prolex_field( 'pp_problems_heading', 'এই সমস্যাগুলোতে কি আপনিও আটকে আছেন?' ) ); ?></h2>
            </div>
            <div class="ps-grid-2">
                <?php foreach ( $problems as $t ): ?>
                    <div class="ps-problem"><span>⚠</span><p><?php echo esc_html( $t ); ?></p></div>
                <?php endforeach; ?>
            </div>
            <?php
            /* schema.org Product + Review + AggregateRating JSON-LD for SEO rich snippets.
             * Renders inside #reviews so the structured data sits next to the visible reviews. */
            if ( ! empty( $reviews ) ) :
                $__schema_reviews = array();
                foreach ( $reviews as $__rv ) {
                    $__schema_reviews[] = array(
                        '@type'         => 'Review',
                        'author'        => array(
                            '@type' => 'Person',
                            'name'  => (string) $__rv['n'],
                        ),
                        'reviewRating'  => array(
                            '@type'       => 'Rating',
                            'ratingValue' => '5',
                            'bestRating'  => '5',
                            'worstRating' => '1',
                        ),
                        'reviewBody'    => (string) $__rv['t'],
                        'publisher'     => array(
                            '@type' => 'Organization',
                            'name'  => get_bloginfo( 'name' ),
                        ),
                    );
                }
                $__rev_count = count( $__schema_reviews );
                $__prod_img  = get_the_post_thumbnail_url( $pid, 'full' );
                $__prod_desc = wp_strip_all_tags( (string) get_the_excerpt( $pid ) );
                if ( $__prod_desc === '' ) {
                    $__prod_desc = wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $pid ) ), 40, '…' );
                }
                $__prod_schema = array(
                    '@context'        => 'https://schema.org',
                    '@type'           => 'Product',
                    'name'            => get_the_title( $pid ),
                    'description'     => $__prod_desc,
                    'url'             => get_permalink( $pid ),
                    'sku'             => 'PROLEX-' . $pid,
                    'brand'           => array(
                        '@type' => 'Brand',
                        'name'  => get_bloginfo( 'name' ),
                    ),
                    'aggregateRating' => array(
                        '@type'       => 'AggregateRating',
                        'ratingValue' => '5',
                        'bestRating'  => '5',
                        'worstRating' => '1',
                        'reviewCount' => $__rev_count,
                        'ratingCount' => $__rev_count,
                    ),
                    'review'          => $__schema_reviews,
                );
                if ( $__prod_img ) { $__prod_schema['image'] = $__prod_img; }
                echo '<script type="application/ld+json">' . wp_json_encode(
                    $__prod_schema,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ) . '</script>';
            endif;
            ?>
        </div>
    </section>

    <!-- Features -->
    <section id="features" class="ps-section">
        <div class="ps-container ps-narrow">
            <div class="ps-head">
                <p class="ps-eyebrow">সমাধান — কী কী পাবেন</p>
                <h2><?php the_title(); ?> প্যাকেজে যা থাকছে</h2>
            </div>
            <div class="ps-grid-2">
                <?php foreach ( $feature_list as $f ): ?>
                    <div class="ps-feature"><span class="ps-check">✓</span><p><?php echo esc_html( $f ); ?></p></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <!-- /Features -->

    <!-- Pricing -->
    <?php if ( $tiers ): ?>
    <?php
        // ------------- Scarcity notice (limited stock) -------------
        $stock_total = (int) get_post_meta( $pid, '_prolex_stock_total', true );
        $stock_sold  = (int) get_post_meta( $pid, '_prolex_stock_sold',  true );
        $stock_label = (string) get_post_meta( $pid, '_prolex_stock_label', true );
        if ( $stock_total > 0 ) {
            $remaining = max( 0, $stock_total - max( 0, $stock_sold ) );
            $pct_sold  = $stock_total > 0 ? min( 100, max( 0, (int) round( $stock_sold / $stock_total * 100 ) ) ) : 0;
            // Bangla numerals helper
            $__bn_digits = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
            $bn = function( $n ) use ( $__bn_digits ) { return strtr( (string) $n, $__bn_digits ); };
            $low = ( $remaining <= max( 5, (int) round( $stock_total * 0.15 ) ) );
            $notice = $stock_label !== '' ? $stock_label : 'স্টক সীমিত — শেষ হওয়ার আগে অর্ডার করুন';
        ?>
        <section class="ps-section ps-scarcity-wrap" aria-label="Limited stock notice">
            <div class="ps-container">
                <div class="ps-scarcity <?php echo $low ? 'ps-scarcity--low' : ''; ?>" role="status" aria-live="polite">
                    <div class="ps-scarcity__icon" aria-hidden="true">⚠️</div>
                    <div class="ps-scarcity__body">
                        <p class="ps-scarcity__title"><?php echo esc_html( $notice ); ?></p>
                        <p class="ps-scarcity__meta">
                            মোট স্টক <strong><?php echo esc_html( $bn( $stock_total ) ); ?></strong> সাইট ·
                            বিক্রি হয়েছে <strong><?php echo esc_html( $bn( $stock_sold ) ); ?></strong> ·
                            বাকি আছে <strong class="ps-scarcity__left"><?php echo esc_html( $bn( $remaining ) ); ?></strong> সাইট
                        </p>
                        <div class="ps-scarcity__bar" aria-hidden="true">
                            <span class="ps-scarcity__fill" style="width:<?php echo (int) $pct_sold; ?>%"></span>
                        </div>
                        <p class="ps-scarcity__pct"><?php echo esc_html( $bn( $pct_sold ) ); ?>% বিক্রি হয়ে গেছে</p>
                    </div>
                    <a href="#pricing" class="ps-btn ps-btn--primary ps-btn--sm ps-scarcity__cta">এখনই অর্ডার করুন →</a>
                </div>
            </div>
        </section>
        <?php } ?>
    <section id="pricing" class="ps-section">
        <div class="ps-container">
            <div class="ps-head">
                <p class="ps-eyebrow">প্ল্যান ও প্রাইজ</p>
                <h2>আপনার জন্য সঠিক প্ল্যান বেছে নিন</h2>
                <p class="ps-muted">সব প্ল্যানেই লাইফটাইম আপডেট, অরিজিনাল লাইসেন্স কী দিয়ে একটিভ ও বাংলা সাপোর্ট</p>
            </div>
            <style>
                .ps-licact{position:relative;margin:24px 0 28px;padding:28px 28px 24px;border-radius:18px;background:linear-gradient(180deg,#0b1220 0%,#0f1b30 100%);color:#e6edf7;border:1px solid rgba(96,165,250,.18);box-shadow:0 14px 40px -18px rgba(2,8,23,.55);overflow:hidden}
                .ps-licact::before{content:"";position:absolute;left:0;right:0;top:0;height:3px;background:linear-gradient(90deg,#22d3ee,#3b82f6,#10b981)}
                .ps-licact__eyebrow{display:inline-flex;gap:8px;align-items:center;font-size:12px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#7dd3fc;margin-bottom:14px}
                .ps-licact__eyebrow svg{width:14px;height:14px;flex:0 0 14px}
                .ps-licact__grid{display:grid;grid-template-columns:200px 1fr;gap:28px;align-items:center}
                @media (max-width:760px){.ps-licact__grid{grid-template-columns:1fr;justify-items:center;text-align:center;gap:20px}}
                .ps-licact__seal{position:relative;width:200px;height:200px;flex-shrink:0}
                .ps-licact__ring{position:absolute;inset:0;animation:ps-licact-spin 18s linear infinite}
                @keyframes ps-licact-spin{to{transform:rotate(360deg)}}
                .ps-licact__ring text{fill:#cfe3ff;font-size:11.5px;font-weight:800;letter-spacing:4px;text-transform:uppercase;font-family:Inter,system-ui,-apple-system,Segoe UI,Arial,sans-serif}
                .ps-licact__core{position:absolute;inset:28px;border-radius:50%;background:radial-gradient(circle at 30% 30%,#1e3a8a 0%,#0b1220 75%);display:flex;flex-direction:column;align-items:center;justify-content:center;border:1px solid rgba(125,211,252,.35);box-shadow:inset 0 0 0 1px rgba(255,255,255,.04),0 8px 24px -8px rgba(34,211,238,.4)}
                .ps-licact__core span{display:block;font-weight:900;color:#fff;line-height:1.1;font-size:13px;letter-spacing:1.5px;text-transform:uppercase}
                .ps-licact__core span.big{font-size:22px;background:linear-gradient(135deg,#22d3ee,#3b82f6);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;letter-spacing:.5px;margin-top:2px}
                .ps-licact__core .shield{font-size:26px;margin-bottom:4px}
                .ps-licact__body h3{font-size:22px;font-weight:800;color:#fff;margin:0 0 10px;line-height:1.3}
                .ps-licact__body p{color:#cbd5e1;line-height:1.85;font-size:15px;margin:0}
                .ps-licact__body strong{color:#fff;font-weight:700}
                .ps-licact__cta{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:22px;padding-top:20px;border-top:1px dashed rgba(125,211,252,.22)}
                .ps-licact__btn{display:inline-flex;align-items:center;gap:8px;padding:13px 26px;border-radius:12px;font-weight:800;font-size:15px;text-decoration:none;border:0;cursor:pointer;transition:transform .15s ease,box-shadow .15s ease}
                .ps-licact__btn--primary{background:linear-gradient(135deg,#22d3ee,#3b82f6);color:#0b1220;box-shadow:0 10px 24px -10px rgba(59,130,246,.7)}
                .ps-licact__btn--primary:hover{transform:translateY(-2px);box-shadow:0 14px 28px -10px rgba(59,130,246,.85)}
                .ps-licact__btn--ghost{background:rgba(125,211,252,.08);color:#e6edf7;border:1px solid rgba(125,211,252,.35)}
                .ps-licact__btn--ghost:hover{background:rgba(125,211,252,.15)}
            </style>
            <div class="ps-licact" aria-labelledby="ps-licact-title">
                <div class="ps-licact__eyebrow">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 6v6c0 5 3.5 9 8 10 4.5-1 8-5 8-10V6l-8-4z"/></svg>
                    Secure Activation Process
                </div>
                <div class="ps-licact__grid">
                    <div class="ps-licact__seal" aria-hidden="true">
                        <svg class="ps-licact__ring" viewBox="0 0 200 200">
                            <defs><path id="ps-licact-circ" d="M 100,100 m -82,0 a 82,82 0 1,1 164,0 a 82,82 0 1,1 -164,0"/></defs>
                            <text><textPath href="#ps-licact-circ" startOffset="0">OPEN CHALLENGE • OPEN CHALLENGE • OPEN CHALLENGE • </textPath></text>
                        </svg>
                        <div class="ps-licact__core">
                            <span class="shield">🛡️</span>
                            <span>OPEN</span>
                            <span class="big">CHALLENGE</span>
                        </div>
                    </div>
                    <div class="ps-licact__body">
                        <h3 id="ps-licact-title">লাইসেন্স একটিভেশন কীভাবে হবে?</h3>
                        <p>আপনি যে কয়টি সাইট সিলেক্ট করবেন — শুধু সেই সাইটগুলোর <strong>WordPress অ্যাডমিন অ্যাক্সেস</strong> (ইউজারনেম + পাসওয়ার্ড বা টেম্পোরারি লগইন) আমাদের দিন। আমাদের টিম <strong>আমাদের নিজস্ব অরিজিনাল লাইসেন্স কী</strong> দিয়ে ঠিক সেই কয়টি সাইটেই দ্রুত একটিভ করে দেবে। <strong>লাইসেন্স কী গ্রাহককে দেওয়া হয় না</strong> — এতে আপনার লাইসেন্স ও আপডেট অ্যাক্সেস নিরাপদ থাকে। আমরা <strong>GPL / Cracked / Nulled</strong> কপি বিক্রি করি না — সবসময় ১০০% অরিজিনাল লাইসেন্স। প্রতিটি প্যাকেজে <strong>লাইফটাইম আপডেট + ফ্রি ইন্সটলেশন + বাংলা সাপোর্ট</strong> অন্তর্ভুক্ত।</p>
                    </div>
                </div>
                <div class="ps-licact__cta">
                    <a href="#pricing" class="ps-licact__btn ps-licact__btn--primary">🚀 এখনই অর্ডার সাবমিট করুন</a>
                    <?php
                        $__wa = '8801919052411';
                        if ( function_exists( 'prolex_child_get' ) ) {
                            $__wa = preg_replace( '/[^0-9]/', '', (string) prolex_child_get( 'whatsapp', $__wa ) );
                        }
                        $__wa_msg = rawurlencode( 'আমি ' . get_the_title() . ' এর লাইসেন্স একটিভেশন করতে চাই।' );
                    ?>
                    <a href="https://wa.me/<?php echo esc_attr( $__wa ); ?>?text=<?php echo $__wa_msg; ?>" target="_blank" rel="noopener" class="ps-licact__btn ps-licact__btn--ghost">💬 WhatsApp-এ সাবমিট করুন</a>
                </div>
            </div>
            <div class="ps-tiers">
                <?php foreach ( $tiers as $t ): ?>
                    <div class="ps-tier <?php echo $t['popular'] ? 'ps-tier--popular' : ''; ?>">
                        <?php if ( $t['popular'] ): ?><span class="ps-tier__badge">👑 Most Popular</span><?php endif; ?>
                        <p class="ps-muted ps-sm"><?php echo esc_html( $t['label'] ); ?></p>
                        <div class="ps-tier__price">
                            <strong>৳<?php echo esc_html( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $t['price'] ) ) : number_format( $t['price'] ) ); ?></strong>
                            <?php if ( ! empty( $t['old'] ) ): ?><s>৳<?php echo esc_html( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $t['old'] ) ) : number_format( $t['old'] ) ); ?></s><?php endif; ?>
                        </div>
                        <?php
                            // Derive term (years / months) from tier label, e.g. "২ বছর প্ল্যান", "1 Year", "৬ মাস", "Lifetime / লাইফটাইম"
                            $__label_raw = (string) ( $t['label'] ?? '' );
                            $__bn2en = ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'];
                            $__en2bn = array_flip( $__bn2en );
                            $__label_norm = strtr( $__label_raw, $__bn2en );
                            $__is_lifetime = ( stripos( $__label_raw, 'lifetime' ) !== false ) || ( mb_strpos( $__label_raw, 'লাইফটাইম' ) !== false );
                            $__years = 0; $__months = 0;
                            if ( ! $__is_lifetime ) {
                                if ( preg_match( '/(\d+)\s*(?:year|yr|বছর|বর্ষ)/iu', $__label_norm, $__m ) ) {
                                    $__years = max( 1, (int) $__m[1] );
                                } elseif ( preg_match( '/(\d+)\s*(?:month|mo|মাস)/iu', $__label_norm, $__m ) ) {
                                    $__months = max( 1, (int) $__m[1] );
                                } else {
                                    // Default: lifetime — every theme on this site is a lifetime package
                                    // unless the tier label explicitly says X year / X month.
                                    $__is_lifetime = true;
                                }
                            }
                            if ( $__is_lifetime ) {
                                $__per_label    = '/ লাইফটাইম';
                                $__update_label = 'লাইফটাইম আপডেট';
                            } elseif ( $__months > 0 ) {
                                $__n            = strtr( (string) $__months, $__en2bn );
                                $__per_label    = '/ ' . ( $__months === 1 ? 'মাস' : $__n . ' মাস' );
                                $__update_label = $__n . ' মাসের আপডেট';
                            } else {
                                $__n            = strtr( (string) $__years, $__en2bn );
                                $__per_label    = '/ ' . ( $__years === 1 ? 'বছর' : $__n . ' বছর' );
                                $__update_label = $__n . ' বছরের আপডেট';
                            }
                        ?>
                        <p class="ps-muted ps-xs"><?php echo esc_html( $__per_label ); ?></p>
                        <ul class="ps-tier__list">
                            <li>✓ <?php echo esc_html( $t['sites'] ) . 'টি সাইটে ব্যবহার'; ?></li>
                            <li>✓ <?php echo esc_html( $__update_label ); ?></li>
                            <li>✓ ফ্রি ইন্সটলেশন</li>
                            <li>✓ বাংলা সাপোর্ট</li>
                        </ul>
                        <button type="button" class="ps-btn <?php echo $t['popular'] ? 'ps-btn--primary' : 'ps-btn--ghost'; ?> ps-btn--block pp-add-cart"
                            data-add-cart
                            data-id="<?php echo esc_attr( $post->post_name . '-' . $t['sites'] ); ?>"
                            data-product-id="<?php echo esc_attr( $pid ); ?>"
                            data-sites="<?php echo esc_attr( (int) $t['sites'] ); ?>"
                            data-name="<?php echo esc_attr( get_the_title() . ' (' . $t['label'] . ')' ); ?>"
                            data-price="<?php echo esc_attr( $t['price'] ); ?>"
                            data-price-label="<?php echo esc_attr( '৳' . ( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $t['price'] ) ) : number_format( $t['price'] ) ) ); ?>"
                            data-cat="<?php echo esc_attr( $tag ); ?>"
                            data-img="<?php echo esc_attr( get_the_post_thumbnail_url( $pid, 'medium' ) ?: '' ); ?>"
                            data-url="<?php echo esc_attr( get_permalink() ); ?>">🛒 কার্টে যোগ করুন</button>
                        <?php if ( function_exists( 'prolex_wa_order_button' ) ) echo prolex_wa_order_button( array(
                            'product' => get_the_title(),
                            'variant' => $t['label'],
                            'price'   => (int) $t['price'],
                            'url'     => get_permalink(),
                            'size'    => 'md',
                            'block'   => true,
                        ) ); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Steps -->
    <section class="ps-section">
        <div class="ps-container">
            <div class="ps-head">
                <p class="ps-eyebrow">খুব সহজ প্রসেস</p>
                <h2><?php echo esc_html( prolex_field( 'pp_steps_heading', '৩ ধাপে শুরু করুন' ) ); ?></h2>
            </div>
            <div class="ps-steps">
                <?php foreach ( $steps as $s ): ?>
                    <div class="ps-step">
                        <span class="ps-step__num"><?php echo esc_html( $s['i'] ); ?></span>
                        <div class="ps-step__icon"><?php echo esc_html( $s['icon'] ); ?></div>
                        <h3><?php echo esc_html( $s['title'] ); ?></h3>
                        <p class="ps-muted ps-sm"><?php echo esc_html( $s['desc'] ); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Reviews -->
    <section id="reviews" class="ps-section ps-section--alt">
        <div class="ps-container">
            <div class="ps-head">
                <p class="ps-eyebrow">গ্রাহকদের কথা</p>
                <h2><?php echo esc_html( prolex_field( 'pp_reviews_heading', 'কেন তারা আমাদের বেছে নিলেন' ) ); ?></h2>
            </div>
            <div class="ps-reviews">
                <?php
                $default_reviews = [
                    [ 'n' => 'রাফসান আহমেদ', 'r' => 'WordPress Developer',   't' => 'অর্ডার দেওয়ার ২০ মিনিটেই টিম আমার সাইটে এসে অ্যাক্টিভ করে দিয়েছে — নিজে কিছু করতে হয়নি, ঝামেলামুক্ত।' ],
                    [ 'n' => 'সাদিয়া ইসলাম', 'r' => 'Agency Owner, Dhaka',   't' => 'ক্লায়েন্ট সাইটে নিশ্চিন্তে ব্যবহার করছি। বাংলায় WhatsApp সাপোর্ট পাই — এজেন্সির জন্য পারফেক্ট সমাধান।' ],
                    [ 'n' => 'তানভীর হাসান', 'r' => 'Freelancer',            't' => 'দাম হাতের নাগালে, সাপোর্ট দ্রুত। প্রতিটি আপডেট নিজে নিজেই ইনস্টল হয়ে যায় — নতুনদের জন্য সবচেয়ে সহজ।' ],
                ];
                $custom_reviews = function_exists( 'prolex_get_reviews' ) ? prolex_get_reviews( $pid ) : [];
                $reviews = ! empty( $custom_reviews ) ? $custom_reviews : $default_reviews;
                foreach ( $reviews as $rv ):
                    /* Derive customer-type tag from the role string. Each entry
                     * lists keyword needles in lower-case (Bangla + English) and
                     * the pill label + modifier class to render. First match wins. */
                    $__role_lc = mb_strtolower( $rv['r'] . ' ' . $rv['n'] );
                    $__type_map = [
                        [ 'needles' => [ 'agency', 'এজেন্সি', 'এজেন্সী' ],                'label' => 'Agency',     'mod' => 'agency'   ],
                        [ 'needles' => [ 'ecommerce', 'e-commerce', 'woocommerce', 'shop', 'store', 'ইকমার্স', 'স্টোর', 'দোকান' ], 'label' => 'eCommerce',  'mod' => 'ecom'     ],
                        [ 'needles' => [ 'freelance', 'ফ্রিল্যান্স' ],                    'label' => 'Freelancer', 'mod' => 'freelance'],
                        [ 'needles' => [ 'developer', 'dev', 'ডেভেলপার' ],                'label' => 'Developer',  'mod' => 'dev'      ],
                        [ 'needles' => [ 'designer', 'ui', 'ux', 'ডিজাইনার' ],            'label' => 'Designer',   'mod' => 'design'   ],
                        [ 'needles' => [ 'blogger', 'content', 'creator', 'ব্লগার', 'কনটেন্ট' ], 'label' => 'Blogger',    'mod' => 'blog'     ],
                        [ 'needles' => [ 'startup', 'edtech', 'স্টার্টআপ' ],              'label' => 'Startup',    'mod' => 'startup'  ],
                        [ 'needles' => [ 'hosting', 'reseller', 'হোস্টিং', 'রিসেলার' ],   'label' => 'Hosting',    'mod' => 'hosting'  ],
                        [ 'needles' => [ 'business', 'owner', 'ব্যবসায়ী', 'মালিক' ],     'label' => 'Business',   'mod' => 'biz'      ],
                        [ 'needles' => [ 'marketing', 'মার্কেটিং' ],                      'label' => 'Marketing',  'mod' => 'mkt'      ],
                    ];
                    $__type_label = ''; $__type_mod = '';
                    foreach ( $__type_map as $__t ) {
                        foreach ( $__t['needles'] as $__needle ) {
                            if ( $__needle !== '' && mb_stripos( $__role_lc, mb_strtolower( $__needle ) ) !== false ) {
                                $__type_label = $__t['label']; $__type_mod = $__t['mod']; break 2;
                            }
                        }
                    }
                    if ( $__type_label === '' ) { $__type_label = 'Customer'; $__type_mod = 'cust'; }
                ?>
                    <div class="ps-review">
                        <div class="ps-review__badges">
                            <span class="ps-review__verified" title="পেমেন্ট ও ডেলিভারি verified গ্রাহক">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Verified
                            </span>
                            <span class="ps-review__type ps-review__type--<?php echo esc_attr( $__type_mod ); ?>"><?php echo esc_html( $__type_label ); ?></span>
                        </div>
                        <p class="ps-stars">★★★★★</p>
                        <p class="ps-review__text">"<?php echo esc_html( $rv['t'] ); ?>"</p>
                        <p class="ps-review__name"><?php echo esc_html( $rv['n'] ); ?></p>
                        <p class="ps-muted ps-xs"><?php echo esc_html( $rv['r'] ); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="ps-section ps-faq-section">
        <!-- v3.11.7 — "আমরা vs অন্যান্য মার্কেটপ্লেস" comparison, shared with homepage -->
        <div class="ps-container ps-whyus-wrap">
            <?php get_template_part( 'template-parts/section-whyus' ); ?>
        </div>
        <div class="ps-container ps-narrow-sm">
            <div class="ps-head">
                <p class="ps-eyebrow">FAQ</p>
                <h2><?php echo esc_html( prolex_field( 'pp_faq_heading', 'প্রায়শই জিজ্ঞাসিত প্রশ্ন' ) ); ?></h2>
                <p class="ps-muted">আপনার মনে যা প্রশ্ন আসতে পারে — সব এক জায়গায়। খুঁজে না পেলে নিচে WhatsApp-এ মেসেজ দিন।</p>
            </div>
            <div class="ps-faqs" id="ps-faqs-list">
                <?php foreach ( $faqs as $i => $f ): ?>
                    <details class="ps-faq" data-q="<?php echo esc_attr( mb_strtolower( $f['q'] . ' ' . $f['a'] ) ); ?>">
                        <summary>
                            <span class="ps-faq__num"><?php echo esc_html( str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) ); ?></span>
                            <span class="ps-faq__q"><?php echo esc_html( $f['q'] ); ?></span>
                            <span class="ps-faq__chevron" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
                        </summary>
                        <div class="ps-faq__a"><p><?php echo esc_html( $f['a'] ); ?></p></div>
                    </details>
                <?php endforeach; ?>
            </div>
            <?php
            // FAQPage JSON-LD — emitted from the actual rendered $faqs array so
            // Google rich results match what users see. The cleanup script at
            // the bottom of this template keeps only the first FAQPage block,
            // de-duping any other source (seo-product.php auto-extractor).
            if ( ! empty( $faqs ) && is_array( $faqs ) ) :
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
            endif;
            ?>
        </div>
    </section>

    <!-- Long description section removed — content moved to dedicated /blog/<slug>/ guide -->

    <!-- ============================================================
         OPEN CHALLENGE — Null/GPL/Crack প্রমাণ করতে পারলে পুরষ্কার
         কাস্টমাইজার থেকে পরিবর্তন: Appearance → Customize → Themes Plugin Settings
         ============================================================ -->
    <?php
    $oc_amount   = (float) get_theme_mod( 'prolex_challenge_amount', 9999.99 );
    $oc_currency = get_theme_mod( 'prolex_challenge_currency', '৳' );
    $oc_email    = get_theme_mod( 'prolex_challenge_email', get_theme_mod( 'prolex_contact_email', 'admin@themesplugin.net' ) );
    $oc_wa_num   = preg_replace( '/[^0-9]/', '', get_theme_mod( 'prolex_whatsapp_number', '8801919052411' ) );
    $oc_product  = get_the_title();
    $oc_wa_msg   = rawurlencode( "Open Challenge — আমি \"{$oc_product}\" এর null/GPL/crack প্রমাণ পাঠাতে চাই।\nURL: " . get_permalink() );
    $oc_wa_url   = $oc_wa_num ? "https://wa.me/{$oc_wa_num}?text={$oc_wa_msg}" : '';
    $oc_amount_b = function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $oc_amount, 2 ) ) : number_format( $oc_amount, 2 );
    // Authenticity Pledge seal — Customizer-driven
    $oc_seal_text   = trim( (string) get_theme_mod( 'prolex_oc_seal_text', 'OPEN CHALLENGE' ) );
    if ( $oc_seal_text === '' ) { $oc_seal_text = 'OPEN CHALLENGE'; }
    $oc_seal_top    = get_theme_mod( 'prolex_oc_seal_top', 'OPEN' );
    $oc_seal_bottom = get_theme_mod( 'prolex_oc_seal_bottom', 'CHALLENGE' );
    $oc_seal_speed  = (int) get_theme_mod( 'prolex_oc_seal_speed', 22 );
    $oc_seal_dir    = get_theme_mod( 'prolex_oc_seal_direction', 'cw' ) === 'ccw' ? 'reverse' : 'normal';
    // Repeat ring text to fill the circle (~60 chars works well)
    $oc_seal_unit   = $oc_seal_text . ' · ';
    $oc_seal_ring   = str_repeat( $oc_seal_unit, max( 1, (int) ceil( 60 / max( 1, mb_strlen( $oc_seal_unit ) ) ) ) );
    // Authenticity Pledge — editable bullet texts (Customizer)
    $oc_amount_token = $oc_currency . $oc_amount_b;
    $oc_bullets_raw  = array(
        get_theme_mod( 'prolex_oc_bullet_1', '<strong>১০০% অরিজিনাল লাইসেন্স</strong> — সরাসরি ভেন্ডর / অথরাইজড সোর্স থেকে; কোনো nulled / GPL re-distributed / cracked কপি নয়।' ),
        get_theme_mod( 'prolex_oc_bullet_2', '<strong>প্রমাণ দিতে পারলে → সম্পূর্ণ মূল্য ফেরত</strong> + অতিরিক্ত <strong>{amount}</strong> পুরষ্কার।' ),
        get_theme_mod( 'prolex_oc_bullet_3', 'যাচাই শেষে <strong>৭২ ঘণ্টার মধ্যে</strong> ট্রান্সফার — কোনো শর্ত, কোনো বিলম্ব নেই।' ),
    );
    $oc_bullets = array();
    foreach ( $oc_bullets_raw as $__b ) {
        $__b = trim( (string) $__b );
        if ( $__b === '' ) { continue; }
        $oc_bullets[] = wp_kses_post( str_replace( '{amount}', $oc_amount_token, $__b ) );
    }
    ?>
    <section class="ps-section ps-oc-section" id="open-challenge" aria-labelledby="oc-title">
        <div class="ps-container">
            <div class="ps-oc">

                <!-- Top chip -->
                <div class="ps-oc__chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 4 5v7c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V5l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>
                    Authenticity Pledge
                </div>

                <div class="ps-oc__grid">

                    <!-- Left: rotating circular seal -->
                    <div class="ps-oc__seal-wrap" aria-hidden="true">
                        <div class="ps-oc__seal">
                            <svg class="ps-oc__seal-ring" viewBox="0 0 200 200" width="100%" height="100%">
                                <defs>
                                    <path id="ps-oc-circle" d="M100,100 m-86,0 a86,86 0 1,1 172,0 a86,86 0 1,1 -172,0"/>
                                </defs>
                                <circle cx="100" cy="100" r="86" fill="none" stroke="rgba(148,163,184,.18)" stroke-width="1"/>
                                <circle cx="100" cy="100" r="78" fill="none" stroke="rgba(59,130,246,.25)" stroke-width="1" stroke-dasharray="2 6"/>
                                <text fill="#cbd5e1" font-size="13.5" font-weight="700" letter-spacing="6">
                                    <textPath href="#ps-oc-circle" startOffset="0%"><?php echo esc_html( $oc_seal_ring ); ?></textPath>
                                </text>
                            </svg>
                            <div class="ps-oc__seal-core">
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 4 5v7c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V5l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>
                                <?php if ( $oc_seal_top ) : ?><span class="ps-oc__seal-top"><?php echo esc_html( $oc_seal_top ); ?></span><?php endif; ?>
                                <?php if ( $oc_seal_bottom ) : ?><span class="ps-oc__seal-bottom"><?php echo esc_html( $oc_seal_bottom ); ?></span><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right: copy -->
                    <div class="ps-oc__copy">
                        <h2 id="oc-title" class="ps-oc__title">
                            প্রমাণ করতে পারলেই <span class="ps-oc__amount"><?php echo esc_html( $oc_currency . $oc_amount_b ); ?></span> পুরষ্কার
                        </h2>
                        <?php if ( ! empty( $oc_bullets ) ) : ?>
                        <ul class="ps-oc__bullets" role="list">
                            <?php foreach ( $oc_bullets as $__i => $__html ) : ?>
                                <li><span class="ps-oc__dot" aria-hidden="true">✔</span> <?php echo $__html; // already wp_kses_post sanitized ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <hr class="ps-oc__divider"/>

                <div class="ps-oc__cta">
                    <?php if ( $oc_wa_url ) : ?>
                        <a href="<?php echo esc_url( $oc_wa_url ); ?>" target="_blank" rel="noopener" class="ps-oc__btn ps-oc__btn--primary">
                            <span aria-hidden="true">🎁</span> এখনই অর্ডার সাবমিট করুন
                        </a>
                    <?php endif; ?>
                    <a href="mailto:<?php echo esc_attr( $oc_email ); ?>?subject=<?php echo rawurlencode( 'Open Challenge — ' . $oc_product ); ?>" class="ps-oc__btn ps-oc__btn--ghost">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.78 11.78 0 0 0 12.07 0C5.47 0 .1 5.37.1 11.97c0 2.11.55 4.17 1.6 5.98L0 24l6.22-1.63a11.93 11.93 0 0 0 5.85 1.49h.01c6.6 0 11.97-5.37 11.97-11.97 0-3.2-1.25-6.21-3.53-8.41ZM12.07 21.8h-.01a9.86 9.86 0 0 1-5.02-1.37l-.36-.21-3.69.97.99-3.59-.23-.37a9.84 9.84 0 0 1-1.5-5.26C2.25 6.5 6.66 2.1 12.08 2.1c2.62 0 5.09 1.02 6.94 2.88a9.74 9.74 0 0 1 2.87 6.93c0 5.43-4.41 9.84-9.83 9.84Z"/></svg>
                        WhatsApp-এ সাবমিট করুন
                    </a>
                </div>
            </div>
        </div>
        <style>
        .ps-oc-section{position:relative;padding:64px 0;
            background:linear-gradient(180deg,#f8fafc 0%,#eff6ff 100%);
            color:#0f172a;overflow:hidden;}
        .ps-oc-section::before{content:"";position:absolute;top:0;left:0;right:0;height:3px;
            background:linear-gradient(90deg,transparent,#3b82f6 30%,#22d3ee 60%,#10b981 90%,transparent);
            opacity:.85;}
        .ps-oc{position:relative;border:1px solid #e2e8f0;border-radius:20px;
            background:#ffffff;
            box-shadow:0 18px 50px -24px rgba(15,23,42,.15),inset 0 1px 0 rgba(255,255,255,.6);
            padding:32px 34px;}
        .ps-oc__chip{display:inline-flex;align-items:center;gap:8px;
            font-size:11px;letter-spacing:2.8px;text-transform:uppercase;font-weight:700;
            color:#0369a1;padding:6px 14px;border:1px solid rgba(14,165,233,.3);
            border-radius:999px;background:#e0f2fe;margin-bottom:18px;}
        .ps-oc__grid{display:grid;grid-template-columns:220px 1fr;gap:32px;align-items:center;}
        @media(max-width:720px){.ps-oc__grid{grid-template-columns:1fr;gap:24px;text-align:center;justify-items:center;}}

        /* Seal */
        .ps-oc__seal-wrap{display:flex;justify-content:center;align-items:center;}
        .ps-oc__seal{position:relative;width:200px;height:200px;}
        .ps-oc__seal-ring{position:absolute;inset:0;<?php if ( $oc_seal_speed > 0 ) : ?>animation:ps-oc-spin <?php echo (int) $oc_seal_speed; ?>s linear infinite <?php echo esc_attr( $oc_seal_dir ); ?>;<?php endif; ?>}
        @keyframes ps-oc-spin{to{transform:rotate(360deg);}}
        @media(prefers-reduced-motion:reduce){.ps-oc__seal-ring{animation:none;}}
        .ps-oc__seal-core{position:absolute;inset:30px;border-radius:50%;
            background:radial-gradient(circle at 30% 25%,#1d4ed8 0%,#0b2762 55%,#050d24 100%);
            display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;
            color:#7dd3fc;
            box-shadow:0 0 0 1px rgba(125,211,252,.35),
                inset 0 0 30px rgba(59,130,246,.35),
                0 20px 40px -16px rgba(59,130,246,.55);}
        .ps-oc__seal-core::after{content:"";position:absolute;inset:-6px;border-radius:50%;
            background:radial-gradient(circle,rgba(59,130,246,.25),transparent 65%);
            filter:blur(8px);z-index:-1;}
        .ps-oc__seal-top{font-size:10.5px;letter-spacing:2.5px;font-weight:700;color:#cbd5e1;margin-top:4px;}
        .ps-oc__seal-bottom{font-size:14px;letter-spacing:1.5px;font-weight:800;color:#7dd3fc;}

        /* Copy */
        .ps-oc__title{font-size:clamp(22px,2.6vw,28px);line-height:1.4;margin:0 0 14px;
            color:#0f172a;font-weight:800;letter-spacing:-.01em;}
        .ps-oc__amount{display:inline-block;font-weight:800;font-variant-numeric:tabular-nums;
            background:linear-gradient(135deg,#0ea5e9,#2563eb 60%,#7c3aed);
            -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent;}
        .ps-oc__lead{color:#334155;font-size:15.5px;line-height:1.8;margin:0 0 12px;}
        .ps-oc__lead:last-child{margin-bottom:0;}
        .ps-oc__lead--proof{padding:16px 18px;border-radius:14px;
            background:linear-gradient(135deg,#ecfdf5,#eff6ff);
            border:1px solid #bbf7d0;color:#0f172a;}
        .ps-oc-section .ps-oc__lead strong,
        .ps-oc-section .ps-oc__lead--proof strong{color:#0f172a !important;font-weight:700 !important;
            -webkit-text-fill-color:#0f172a !important;background:none !important;opacity:1 !important;}

        /* Compact bullet list — refund & 72h terms */
        .ps-oc__bullets{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:10px;}
        .ps-oc__bullets li{position:relative;display:flex;gap:12px;align-items:flex-start;
            padding:12px 14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;
            color:#0f172a;font-size:15px;line-height:1.65;}
        .ps-oc__bullets li:nth-child(2){background:linear-gradient(135deg,#ecfdf5,#eff6ff);border-color:#bbf7d0;}
        .ps-oc__bullets .ps-oc__dot{flex:0 0 22px;height:22px;border-radius:50%;
            display:inline-flex;align-items:center;justify-content:center;
            background:#10b981;color:#fff;font-size:12px;font-weight:800;margin-top:2px;}
        .ps-oc-section .ps-oc__bullets strong{color:#0f172a !important;font-weight:700 !important;
            -webkit-text-fill-color:#0f172a !important;background:none !important;opacity:1 !important;}

        /* Divider + CTA */
        .ps-oc__divider{margin:28px 0 24px;border:0;height:1px;
            background:linear-gradient(90deg,transparent,rgba(148,163,184,.25),transparent);}
        .ps-oc__cta{display:flex;flex-wrap:wrap;gap:14px;justify-content:center;}
        .ps-oc__btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;
            padding:14px 26px;border-radius:14px;font-weight:700;font-size:15px;
            text-decoration:none;transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;
            line-height:1;min-width:240px;text-align:center;}
        .ps-oc__btn--primary{
            background:linear-gradient(135deg,#1d4ed8 0%,#38bdf8 100%);
            color:#fff !important;border:1px solid rgba(125,211,252,.5);
            box-shadow:0 14px 30px -12px rgba(59,130,246,.6),inset 0 1px 0 rgba(255,255,255,.25);}
        .ps-oc__btn--primary:hover{transform:translateY(-2px);
            box-shadow:0 20px 40px -14px rgba(59,130,246,.7),inset 0 1px 0 rgba(255,255,255,.3);}
        .ps-oc__btn--ghost{background:rgba(15,23,42,.55);color:#e2e8f0 !important;
            border:1px solid rgba(148,163,184,.3);}
        .ps-oc__btn--ghost:hover{border-color:#22d3ee;color:#7dd3fc !important;
            background:rgba(34,211,238,.06);transform:translateY(-2px);}
        .ps-oc__btn svg{flex-shrink:0;}
        @media(max-width:560px){.ps-oc{padding:28px 20px;}.ps-oc__btn{min-width:100%;flex:1 1 100%;}}
        </style>
    </section>

    <!-- Final CTA -->
    <section class="ps-section">
        <div class="ps-container ps-narrow-sm">
            <div class="ps-final">
                <div class="ps-final__icon">🏆</div>
                <h2><?php the_title(); ?> কিনে শুরু করুন আজই</h2>
                <p class="ps-muted">🔄 ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড। একটিভ করার পর কোন রিফান্ড হয়না।</p>
                <div class="ps-cta ps-cta--center">
                    <?php
                    if ( function_exists( 'prolex_wa_order_button' ) ) {
                        echo prolex_wa_order_button( array(
                            'product' => get_the_title(),
                            'price'   => (int) $price,
                            'url'     => get_permalink(),
                            'size'    => 'lg',
                        ) );
                    } else {
                        printf( '<a href="%s" target="_blank" rel="noopener" class="ps-btn ps-btn--ghost">💬 WhatsApp</a>', esc_url( $wa ) );
                    }
                    ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Unified Related Products Carousel -->
    <?php
    set_query_var( 'pc_eyebrow', 'আরও দেখুন' );
    set_query_var( 'pc_title', 'সম্পর্কিত প্রোডাক্ট' );
    set_query_var( 'pc_sub', 'এই ক্যাটাগরির অন্যান্য বেস্টসেলার প্রোডাক্ট।' );
    set_query_var( 'pc_exclude_id', $pid );
    get_template_part( 'template-parts/product-carousel' );
    ?>

    <!-- Sticky mobile buy bar -->
    <?php if ( $price ): ?>
    <div class="ps-mobile-bar">
        <div>
            <p class="ps-xs ps-muted"><?php the_title(); ?></p>
            <p class="ps-mobile-bar__price">৳<?php echo esc_html( function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $price ) ) : number_format( $price ) ); ?></p>
        </div>
        <a href="<?php echo esc_url( $buy ); ?>" class="ps-btn ps-btn--primary ps-btn--sm">কিনুন →</a>
        <?php if ( function_exists( 'prolex_wa_order_button' ) ) echo prolex_wa_order_button( array(
            'product' => get_the_title(),
            'price'   => (int) $price,
            'url'     => get_permalink(),
            'size'    => 'sm',
            'compact' => true,
            'label'   => 'WhatsApp-এ অর্ডার',
        ) ); ?>
    </div>
    <?php endif; ?>
</main>

<script>
(function(){
    var root = document.querySelector('[data-ps-countdown]');
    if(!root) return;
    var end = Date.now() + (parseInt(root.dataset.hours||'24',10) * 3600 * 1000);
    var h = root.querySelector('[data-h]'), m = root.querySelector('[data-m]'), s = root.querySelector('[data-s]');
    function pad(n){return (n<10?'0':'')+n;}
    function tick(){
        var d = Math.max(0, end - Date.now());
        h.textContent = pad(Math.floor(d/3600000));
        m.textContent = pad(Math.floor((d%3600000)/60000));
        s.textContent = pad(Math.floor((d%60000)/1000));
    }
    tick(); setInterval(tick, 1000);
})();
</script>

<script>
/* Product gallery: thumbnail swap + hover-zoom + lightbox (v3.7.5) */
(function(){
    var gallery = document.querySelector('[data-ps-gallery]');
    if(!gallery) return;
    var mainImg  = gallery.querySelector('[data-ps-main-img]');
    var mainLink = gallery.querySelector('[data-ps-lightbox]');
    var figCap   = gallery.querySelector('[data-ps-figcaption]');
    var bgImg    = gallery.querySelector('[data-ps-main-bg]');
    var thumbs   = document.querySelectorAll('[data-ps-thumb]');
    /* Auto-fit container ratio to the loaded image so it never crops
       and the blurred-background layer doesn't visually merge with
       the main image (which previously made the box look "cut off"). */
    function fitRatio(img){
        if(!img || !gallery) return;
        var w = img.naturalWidth || img.width;
        var h = img.naturalHeight || img.height;
        if(!w || !h) return;
        var r = w / h;
        /* Clamp so very tall/wide screenshots still look balanced. */
        r = Math.max(0.75, Math.min(2.2, r));
        gallery.style.setProperty('--ps-hero-ratio', w + '/' + h);
        gallery.style.aspectRatio = r;
        /* Square-ish images don't need the blurred backdrop —
           it caused a visual "cut" overlap with the main image. */
        if(bgImg){
            var nearSquare = Math.abs(r - 1) < 0.12;
            bgImg.style.opacity = nearSquare ? '0' : '';
        }
    }
    if(mainImg){
        if(mainImg.complete) fitRatio(mainImg);
        else mainImg.addEventListener('load', function(){ fitRatio(mainImg); }, { once:false });
    }
    var slides   = [];
    if(mainLink){ slides.push({full: mainLink.getAttribute('href'), alt: mainImg ? mainImg.alt : ''}); }
    thumbs.forEach(function(btn){
        slides.push({full: btn.getAttribute('data-full') || btn.getAttribute('data-large'), alt: btn.getAttribute('data-alt') || ''});
    });
    var currentIdx = 0;
    thumbs.forEach(function(btn, i){
        btn.addEventListener('click', function(){
            var large = btn.getAttribute('data-large');
            var full  = btn.getAttribute('data-full');
            var alt   = btn.getAttribute('data-alt') || '';
            var cap   = btn.getAttribute('data-caption') || '';
            if(mainImg && large){
                mainImg.style.opacity = '0';
                var im = new Image();
                im.onload = function(){
                    mainImg.src = large;
                    if(alt){ mainImg.alt = alt; mainImg.title = alt; }
                    mainImg.style.opacity = '1';
                    if(bgImg){ bgImg.src = large; }
                    fitRatio(im);
                };
                im.src = large;
            }
            if(mainLink && full) mainLink.setAttribute('href', full);
            if(mainLink && alt)  mainLink.setAttribute('aria-label', alt);
            if(figCap){ figCap.textContent = cap; }
            currentIdx = i + 1;
            thumbs.forEach(function(b){
                b.classList.remove('is-active');
                b.setAttribute('aria-selected','false');
            });
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected','true');
        });
    });

    if(!mainLink || !mainImg) return;

    /* Hover-zoom: scale image with transform-origin tracking cursor */
    var canHover = window.matchMedia('(hover:hover) and (pointer:fine)').matches;
    if(canHover){
        mainLink.addEventListener('mouseenter', function(){ mainLink.classList.add('is-zooming'); });
        mainLink.addEventListener('mouseleave', function(){
            mainLink.classList.remove('is-zooming');
            mainImg.style.transformOrigin = 'center center';
        });
        mainLink.addEventListener('mousemove', function(e){
            var r = mainLink.getBoundingClientRect();
            var x = ((e.clientX - r.left) / r.width) * 100;
            var y = ((e.clientY - r.top) / r.height) * 100;
            mainImg.style.transformOrigin = x + '% ' + y + '%';
        });
    }

    /* Fullscreen lightbox with zoom, pan, prev/next */
    mainLink.addEventListener('click', function(e){
        e.preventDefault();
        openLightbox(currentIdx);
    });

    function openLightbox(startIdx){
        var idx = startIdx;
        var zoom = 1, panX = 0, panY = 0, dragging = false, sx = 0, sy = 0;
        var ov = document.createElement('div');
        ov.className = 'ps-lightbox';
        ov.innerHTML =
            '<button class="ps-lightbox__btn ps-lightbox__close" aria-label="Close">×</button>' +
            '<button class="ps-lightbox__btn ps-lightbox__zoom" aria-label="Toggle zoom">⤢</button>' +
            (slides.length > 1 ? '<button class="ps-lightbox__btn ps-lightbox__prev" aria-label="Previous">‹</button><button class="ps-lightbox__btn ps-lightbox__next" aria-label="Next">›</button><div class="ps-lightbox__counter"></div>' : '') +
            '<div class="ps-lightbox__stage"><img src="" alt=""></div>';
        document.body.appendChild(ov);
        document.body.style.overflow = 'hidden';
        var stage = ov.querySelector('.ps-lightbox__stage');
        var img   = ov.querySelector('img');
        var counter = ov.querySelector('.ps-lightbox__counter');

        function render(){
            var s = slides[idx]; if(!s) return;
            img.src = s.full; img.alt = s.alt || '';
            if(counter) counter.textContent = (idx+1) + ' / ' + slides.length;
            resetZoom();
        }
        function resetZoom(){
            zoom = 1; panX = 0; panY = 0;
            img.style.transform = 'translate(0,0) scale(1)';
            ov.classList.remove('is-zoomed');
        }
        function applyTransform(){
            img.style.transform = 'translate('+panX+'px,'+panY+'px) scale('+zoom+')';
        }
        function toggleZoom(ev){
            if(zoom > 1){ resetZoom(); return; }
            zoom = 2.2;
            if(ev && ev.clientX != null){
                var r = img.getBoundingClientRect();
                var ox = ev.clientX - (r.left + r.width/2);
                var oy = ev.clientY - (r.top + r.height/2);
                panX = -ox * (zoom - 1) / zoom;
                panY = -oy * (zoom - 1) / zoom;
            }
            ov.classList.add('is-zoomed');
            applyTransform();
        }
        function close(){
            ov.remove();
            document.body.style.overflow = '';
            document.removeEventListener('keydown', onKey);
        }
        function next(){ idx = (idx + 1) % slides.length; render(); }
        function prev(){ idx = (idx - 1 + slides.length) % slides.length; render(); }

        ov.querySelector('.ps-lightbox__close').addEventListener('click', close);
        ov.querySelector('.ps-lightbox__zoom').addEventListener('click', function(){ toggleZoom(); });
        var pBtn = ov.querySelector('.ps-lightbox__prev');
        var nBtn = ov.querySelector('.ps-lightbox__next');
        if(pBtn) pBtn.addEventListener('click', prev);
        if(nBtn) nBtn.addEventListener('click', next);

        stage.addEventListener('click', function(ev){
            if(ev.target === stage){ close(); }
        });
        img.addEventListener('click', function(ev){ ev.stopPropagation(); toggleZoom(ev); });
        img.addEventListener('dblclick', function(ev){ ev.preventDefault(); toggleZoom(ev); });

        /* Drag-to-pan when zoomed */
        function startDrag(x,y){ if(zoom<=1) return; dragging=true; sx=x-panX; sy=y-panY; }
        function moveDrag(x,y){ if(!dragging) return; panX=x-sx; panY=y-sy; applyTransform(); }
        function endDrag(){ dragging=false; }
        stage.addEventListener('mousedown', function(e){ startDrag(e.clientX,e.clientY); });
        window.addEventListener('mousemove', function(e){ moveDrag(e.clientX,e.clientY); });
        window.addEventListener('mouseup', endDrag);
        stage.addEventListener('touchstart', function(e){ var t=e.touches[0]; if(t) startDrag(t.clientX,t.clientY); }, {passive:true});
        stage.addEventListener('touchmove', function(e){ var t=e.touches[0]; if(t){ moveDrag(t.clientX,t.clientY); if(zoom>1) e.preventDefault(); } }, {passive:false});
        stage.addEventListener('touchend', endDrag);

        /* Wheel zoom */
        stage.addEventListener('wheel', function(e){
            e.preventDefault();
            var delta = e.deltaY < 0 ? 0.2 : -0.2;
            var nz = Math.min(4, Math.max(1, zoom + delta));
            if(nz === 1){ resetZoom(); return; }
            zoom = nz; ov.classList.add('is-zoomed'); applyTransform();
        }, {passive:false});

        function onKey(ev){
            if(ev.key === 'Escape') close();
            else if(ev.key === 'ArrowRight') next();
            else if(ev.key === 'ArrowLeft') prev();
            else if(ev.key === '+' || ev.key === '=') { zoom = Math.min(4, zoom+0.3); ov.classList.add('is-zoomed'); applyTransform(); }
            else if(ev.key === '-') { zoom = Math.max(1, zoom-0.3); if(zoom===1) resetZoom(); else applyTransform(); }
        }
        document.addEventListener('keydown', onKey);

        render();
    }
})();
</script>

<script>
/* v3.10.55 — Defensive cleanup guard.
 * Ensures no duplicate FAQ section / no sub-nav appears on the single product
 * page, even if a future plugin, cache layer, or JS bundle injects them.
 * Runs at DOMContentLoaded and once more after window 'load' to catch
 * late-hydrated injections. */
(function(){
    function cleanup(){
        try {
            // 1. Remove any sub-nav (সমস্যা / সমাধান / প্ল্যান / রিভিউ / FAQ pills).
            document.querySelectorAll('.ps-page .ps-subnav, .ps-page nav.ps-subnav')
                .forEach(function(el){ el.remove(); });

            // 2. Keep first FAQ section, drop any duplicates.
            var seen = {};
            var sels = ['#faq', '.ps-faq-section', '.ps-faqs'];
            sels.forEach(function(sel){
                var nodes = document.querySelectorAll('.ps-page ' + sel);
                if (nodes.length > 1) {
                    for (var i = 1; i < nodes.length; i++) { nodes[i].remove(); }
                }
            });

            // 3. Drop duplicate FAQPage JSON-LD blocks (keep first only).
            var ld = document.querySelectorAll('script[type="application/ld+json"]');
            var faqSeen = false;
            ld.forEach(function(s){
                var t = s.textContent || '';
                if (t.indexOf('"FAQPage"') !== -1) {
                    if (faqSeen) { s.remove(); } else { faqSeen = true; }
                }
            });
        } catch(_) {}
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', cleanup, { once: true });
    } else {
        cleanup();
    }
    window.addEventListener('load', cleanup, { once: true });
})();
</script>

<?php endwhile; get_footer();

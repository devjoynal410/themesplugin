<?php
/**
 * Page template: /privacy-policy/ — Themes Plugin Pixel Perfect
 *
 * Auto-resolved by WordPress template hierarchy (page-{slug}.php) for the
 * "privacy-policy" page. Rich, dynamic, fully translatable.
 *
 * Brand / contact values come from prolex_child_get() so admins can change
 * them from Appearance → Themes Plugin Settings without touching code.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$brand   = get_bloginfo( 'name' );
$site    = home_url( '/' );
$email   = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email',    'admin@themesplugin.net' ) : 'admin@themesplugin.net';
$phone   = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_phone',    '+880 19190 52411' )       : '+880 19190 52411';
$wa_raw  = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' )           : '8801919052411';
$wa      = preg_replace( '/[^0-9]/', '', $wa_raw );
$wa_url  = 'https://wa.me/' . $wa;
$updated     = function_exists( 'prolex_legal_updated_date' ) ? prolex_legal_updated_date( 'privacy' ) : date_i18n( get_option( 'date_format', 'F j, Y' ) );
$updated_iso = function_exists( 'prolex_legal_updated_iso' )  ? prolex_legal_updated_iso( 'privacy' )  : date_i18n( 'Y-m-d' );
$ajax_url = esc_url_raw( admin_url( 'admin-ajax.php' ) );
?>

<main id="primary" class="site-main epbd-privacy">

	<section class="epbd-privacy__hero">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'গোপনীয়তা ও নিরাপত্তা', 'prolex' ); ?></p>
			<h1><?php esc_html_e( 'প্রাইভেসি পলিসি', 'prolex' ); ?></h1>
			<p class="lead"><?php
			/* translators: %s: brand name */
			printf( esc_html__( '%s-এ আপনার ব্যক্তিগত তথ্যের গোপনীয়তা আমাদের কাছে সর্বোচ্চ গুরুত্বপূর্ণ। কোন তথ্য আমরা সংগ্রহ করি, কেন করি, কিভাবে সুরক্ষিত রাখি এবং আপনার অধিকার কী — সবকিছু এই পলিসিতে স্বচ্ছভাবে বর্ণনা করা হয়েছে।', 'prolex' ), esc_html( $brand ) ); ?></p>
			<p class="meta">
				<?php esc_html_e( 'সর্বশেষ আপডেট:', 'prolex' ); ?>
				<time datetime="<?php echo esc_attr( $updated_iso ); ?>"><?php echo esc_html( $updated ); ?></time>
			</p>
		</div>
	</section>

	<section class="epbd-privacy__highlights">
		<div class="container epbd-privacy__hlgrid">
			<div class="epbd-hl"><span class="ic">🔒</span><strong><?php esc_html_e( 'SSL এনক্রিপশন', 'prolex' ); ?></strong><span><?php esc_html_e( 'সম্পূর্ণ সাইট HTTPS-এ সুরক্ষিত', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🚫</span><strong><?php esc_html_e( 'বিক্রি/শেয়ার করি না', 'prolex' ); ?></strong><span><?php esc_html_e( 'আপনার তথ্য তৃতীয় পক্ষকে বিক্রি নয়', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🇧🇩</span><strong><?php esc_html_e( 'বাংলাদেশি কম্পানি', 'prolex' ); ?></strong><span><?php esc_html_e( 'ডেটা স্থানীয় আইন অনুযায়ী সুরক্ষিত', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🗑️</span><strong><?php esc_html_e( 'ডেটা মুছে ফেলার অধিকার', 'prolex' ); ?></strong><span><?php esc_html_e( 'যেকোনো সময় অনুরোধ করতে পারবেন', 'prolex' ); ?></span></div>
		</div>
	</section>

	<section class="epbd-privacy__body">
		<div class="container epbd-privacy__wrap">

			<nav class="epbd-toc" aria-label="<?php esc_attr_e( 'সূচিপত্র', 'prolex' ); ?>">
				<strong><?php esc_html_e( 'এক নজরে', 'prolex' ); ?></strong>
				<ul>
					<li><a href="#overview"><?php esc_html_e( '১. সংক্ষিপ্ত বিবরণ', 'prolex' ); ?></a></li>
					<li><a href="#collect"><?php esc_html_e( '২. কোন তথ্য সংগ্রহ করি', 'prolex' ); ?></a></li>
					<li><a href="#why"><?php esc_html_e( '৩. কেন সংগ্রহ করি', 'prolex' ); ?></a></li>
					<li><a href="#cookies"><?php esc_html_e( '৪. কুকিজ ও ট্র্যাকিং', 'prolex' ); ?></a></li>
					<li><a href="#share"><?php esc_html_e( '৫. তথ্য কাদের সাথে শেয়ার হয়', 'prolex' ); ?></a></li>
					<li><a href="#security"><?php esc_html_e( '৬. ডেটা নিরাপত্তা', 'prolex' ); ?></a></li>
					<li><a href="#retention"><?php esc_html_e( '৭. ডেটা কতদিন সংরক্ষিত হয়', 'prolex' ); ?></a></li>
					<li><a href="#rights"><?php esc_html_e( '৮. আপনার অধিকার', 'prolex' ); ?></a></li>
					<li><a href="#children"><?php esc_html_e( '৯. শিশুদের গোপনীয়তা', 'prolex' ); ?></a></li>
					<li><a href="#changes"><?php esc_html_e( '১০. পলিসি পরিবর্তন', 'prolex' ); ?></a></li>
					<li><a href="#contact"><?php esc_html_e( '১১. যোগাযোগ', 'prolex' ); ?></a></li>
				</ul>
			</nav>

			<h2 id="overview"><?php esc_html_e( '১. সংক্ষিপ্ত বিবরণ', 'prolex' ); ?></h2>
			<p><?php
			/* translators: 1: brand, 2: site URL */
			printf( esc_html__( '%1$s (%2$s) একটি বাংলাদেশভিত্তিক ডিজিটাল প্রোডাক্ট মার্কেটপ্লেস যা WordPress থিম, প্লাগইন এবং সংশ্লিষ্ট ডিজিটাল সেবা প্রদান করে। এই প্রাইভেসি পলিসি ব্যাখ্যা করে — আমাদের ওয়েবসাইট ব্যবহার, অ্যাকাউন্ট তৈরি, প্রোডাক্ট কেনাকাটা ও সাপোর্ট সেবা গ্রহণের সময় আমরা আপনার যে তথ্যগুলো সংগ্রহ করি, সেগুলো কিভাবে ব্যবহার ও সুরক্ষিত করি।', 'prolex' ), esc_html( $brand ), esc_url( $site ) ); ?></p>
			<p><?php esc_html_e( 'আমাদের সেবা ব্যবহার করার মাধ্যমে আপনি এই পলিসির শর্তাবলীর সাথে সম্মত হচ্ছেন। যদি আপনি কোনো অংশের সাথে একমত না হন, অনুগ্রহ করে আমাদের সেবা ব্যবহার করবেন না।', 'prolex' ); ?></p>

			<h2 id="collect"><?php esc_html_e( '২. কোন তথ্য সংগ্রহ করি', 'prolex' ); ?></h2>
			<h3><?php esc_html_e( '২.১ আপনি সরাসরি যা প্রদান করেন', 'prolex' ); ?></h3>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'নাম, ইমেইল ঠিকানা ও মোবাইল নম্বর (অ্যাকাউন্ট রেজিস্ট্রেশন ও অর্ডারের সময়)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'বিলিং ঠিকানা ও পেমেন্ট তথ্য — bKash/Nagad ট্রানজেকশন ID (সরাসরি কার্ড নম্বর সংগ্রহ করি না)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'লাইসেন্স অ্যাক্টিভেশনের জন্য আপনার ওয়েবসাইটের URL/ডোমেইন।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'সাপোর্ট টিকেট, ইমেইল বা WhatsApp-এ পাঠানো বার্তা, ছবি ও স্ক্রিনশট।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'রিভিউ, কমেন্ট বা পাবলিক পেইজে স্বেচ্ছায় পোস্ট করা কনটেন্ট।', 'prolex' ); ?></li>
			</ul>
			<h3><?php esc_html_e( '২.২ স্বয়ংক্রিয়ভাবে সংগৃহীত তথ্য', 'prolex' ); ?></h3>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'IP অ্যাড্রেস, ব্রাউজার টাইপ, অপারেটিং সিস্টেম ও ডিভাইস তথ্য।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কোন পেইজ ভিজিট করেছেন, কতক্ষণ থেকেছেন, কোন রেফারার থেকে এসেছেন।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কুকিজের মাধ্যমে সেশন তথ্য, ভাষা পছন্দ, কার্ট কনটেন্ট।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অ্যানালিটিক্স টুলস (Google Analytics/Meta Pixel) থেকে নন-পার্সোনাল আচরণগত ডেটা।', 'prolex' ); ?></li>
			</ul>

			<h2 id="why"><?php esc_html_e( '৩. কেন সংগ্রহ করি', 'prolex' ); ?></h2>
			<div class="epbd-table">
				<div class="row head"><span><?php esc_html_e( 'উদ্দেশ্য', 'prolex' ); ?></span><span><?php esc_html_e( 'ব্যবহারের ধরন', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'অ্যাকাউন্ট ব্যবস্থাপনা', 'prolex' ); ?></span><span><?php esc_html_e( 'লগইন, অর্ডার হিস্ট্রি, ড্যাশবোর্ড অ্যাক্সেস।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'অর্ডার প্রসেসিং', 'prolex' ); ?></span><span><?php esc_html_e( 'পেমেন্ট যাচাই, ইনভয়েস, লাইসেন্স কী ডেলিভারি।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'গ্রাহক সাপোর্ট', 'prolex' ); ?></span><span><?php esc_html_e( 'টেকনিক্যাল ইস্যু সমাধান, রিফান্ড প্রক্রিয়া।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'সেবা উন্নয়ন', 'prolex' ); ?></span><span><?php esc_html_e( 'বাগ ফিক্স, পারফরম্যান্স অপ্টিমাইজেশন, নতুন ফিচার।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'মার্কেটিং (ঐচ্ছিক)', 'prolex' ); ?></span><span><?php esc_html_e( 'নিউজলেটার, প্রোডাক্ট আপডেট, অফার — শুধু আপনার সম্মতিতে।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'নিরাপত্তা', 'prolex' ); ?></span><span><?php esc_html_e( 'প্রতারণা প্রতিরোধ, অ্যাকাউন্ট সুরক্ষা, লগ মনিটরিং।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'আইনি বাধ্যবাধকতা', 'prolex' ); ?></span><span><?php esc_html_e( 'কর/VAT রেকর্ড, সরকারি সংস্থার আইনসম্মত অনুরোধ।', 'prolex' ); ?></span></div>
			</div>

			<h2 id="cookies"><?php esc_html_e( '৪. কুকিজ ও ট্র্যাকিং', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'আমাদের ওয়েবসাইট কুকিজ (cookies) ব্যবহার করে আপনার অভিজ্ঞতা উন্নত করতে এবং সাইট কিভাবে ব্যবহার হচ্ছে তা বুঝতে।', 'prolex' ); ?></p>
			<ul class="epbd-list epbd-list--check">
				<li><strong><?php esc_html_e( 'অপরিহার্য কুকিজ:', 'prolex' ); ?></strong> <?php esc_html_e( 'লগইন সেশন, কার্ট, সিকিউরিটি — এগুলো বন্ধ করলে সাইট ঠিকমতো কাজ করবে না।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'অ্যানালিটিক্স কুকিজ:', 'prolex' ); ?></strong> <?php esc_html_e( 'Google Analytics, Meta Pixel — পরিসংখ্যানের জন্য, পরিচয় প্রকাশ করে না।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'পছন্দ কুকিজ:', 'prolex' ); ?></strong> <?php esc_html_e( 'ভাষা, থিম, প্রদর্শনী পছন্দ মনে রাখার জন্য।', 'prolex' ); ?></li>
			</ul>
			<p class="epbd-privacy__note"><?php esc_html_e( 'আপনি ব্রাউজার সেটিংস থেকে কুকিজ ব্লক করতে পারবেন। তবে এতে কিছু ফিচার সীমিত হতে পারে।', 'prolex' ); ?></p>

			<h2 id="share"><?php esc_html_e( '৫. তথ্য কাদের সাথে শেয়ার হয়', 'prolex' ); ?></h2>
			<p><strong><?php esc_html_e( 'আমরা আপনার ব্যক্তিগত তথ্য বিক্রি করি না।', 'prolex' ); ?></strong> <?php esc_html_e( 'নিচের সীমিত ক্ষেত্রে নির্ভরযোগ্য পার্টনারদের সাথে শেয়ার হতে পারে:', 'prolex' ); ?></p>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'পেমেন্ট গেটওয়ে (bKash, Nagad, ব্যাংক) — শুধু লেনদেন যাচাইয়ের জন্য।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'হোস্টিং ও ক্লাউড সেবা প্রদানকারী — সার্ভার পরিচালনার জন্য।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'ইমেইল সেবা (SMTP) — লেনদেন/সাপোর্ট ইমেইল পাঠানোর জন্য।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অ্যানালিটিক্স প্রদানকারী — ছদ্মনামে ব্যবহার পরিসংখ্যান।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'আইনি প্রয়োজনে — আদালত বা সরকারি সংস্থার আইনসম্মত আদেশে।', 'prolex' ); ?></li>
			</ul>

			<h2 id="security"><?php esc_html_e( '৬. ডেটা নিরাপত্তা', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'সম্পূর্ণ ওয়েবসাইট HTTPS/SSL এনক্রিপশনে সুরক্ষিত।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'পাসওয়ার্ড একমুখী হ্যাশিং (bcrypt) দিয়ে সংরক্ষিত — পাঠযোগ্য নয়।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'নিয়মিত নিরাপত্তা প্যাচ, ফায়ারওয়াল ও ম্যালওয়্যার স্ক্যান।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অ্যাডমিন অ্যাক্সেস টু-ফ্যাক্টর অথেন্টিকেশন (2FA) সুরক্ষিত।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কর্মীদের ডেটা অ্যাক্সেস NDA-চুক্তি ও role-based সীমিত।', 'prolex' ); ?></li>
			</ul>
			<p class="epbd-privacy__note"><?php esc_html_e( 'তবে ইন্টারনেট-ভিত্তিক কোনো ব্যবস্থাই ১০০% সুরক্ষিত নয়। যেকোনো ডেটা ব্রিচের ক্ষেত্রে আমরা ৭২ ঘণ্টার মধ্যে আপনাকে অবহিত করব।', 'prolex' ); ?></p>

			<h2 id="retention"><?php esc_html_e( '৭. ডেটা কতদিন সংরক্ষিত হয়', 'prolex' ); ?></h2>
			<div class="epbd-table">
				<div class="row head"><span><?php esc_html_e( 'ডেটার ধরন', 'prolex' ); ?></span><span><?php esc_html_e( 'সংরক্ষণের মেয়াদ', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'অ্যাকাউন্ট তথ্য', 'prolex' ); ?></span><span><?php esc_html_e( 'অ্যাকাউন্ট সক্রিয় থাকা পর্যন্ত + ১ বছর।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'অর্ডার ও ইনভয়েস', 'prolex' ); ?></span><span><?php esc_html_e( '৫ বছর (কর/হিসাব আইন অনুযায়ী)।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'সাপোর্ট টিকেট', 'prolex' ); ?></span><span><?php esc_html_e( 'সমাধানের পর ২ বছর।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'সার্ভার লগ', 'prolex' ); ?></span><span><?php esc_html_e( '৯০ দিন (নিরাপত্তা প্রয়োজনে)।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'মার্কেটিং কনসেন্ট', 'prolex' ); ?></span><span><?php esc_html_e( 'আনসাবস্ক্রাইব না করা পর্যন্ত।', 'prolex' ); ?></span></div>
			</div>

			<h2 id="rights"><?php esc_html_e( '৮. আপনার অধিকার', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><strong><?php esc_html_e( 'অ্যাক্সেস:', 'prolex' ); ?></strong> <?php esc_html_e( 'আপনার সম্পর্কে কী তথ্য আছে তা জানার অধিকার।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'সংশোধন:', 'prolex' ); ?></strong> <?php esc_html_e( 'ভুল বা পুরানো তথ্য সংশোধনের অনুরোধ।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'মুছে ফেলা:', 'prolex' ); ?></strong> <?php esc_html_e( 'অ্যাকাউন্ট ও ব্যক্তিগত ডেটা পুরোপুরি মুছে ফেলার অনুরোধ।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'এক্সপোর্ট:', 'prolex' ); ?></strong> <?php esc_html_e( 'আপনার ডেটার কপি পোর্টেবল ফরম্যাটে পাওয়ার অধিকার।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'কনসেন্ট প্রত্যাহার:', 'prolex' ); ?></strong> <?php esc_html_e( 'মার্কেটিং ইমেইল বা প্রমোশনাল মেসেজ যেকোনো সময় বন্ধ করার অধিকার।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'অভিযোগ:', 'prolex' ); ?></strong> <?php esc_html_e( 'কোনো অসন্তুষ্টি থাকলে আমাদের ও যথাযথ কর্তৃপক্ষের কাছে অভিযোগের অধিকার।', 'prolex' ); ?></li>
			</ul>
			<p><?php
			/* translators: %s: email */
			printf( esc_html__( 'যেকোনো অধিকার প্রয়োগ করতে চাইলে %s ঠিকানায় ইমেইল পাঠান — আমরা ৭ কর্মদিবসের মধ্যে সাড়া দেব।', 'prolex' ), '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' ); ?></p>

			<h2 id="children"><?php esc_html_e( '৯. শিশুদের গোপনীয়তা', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'আমাদের সেবা ১৮ বছরের কম বয়সী শিশুদের জন্য নয়। আমরা জ্ঞাতসারে শিশুদের কাছ থেকে ব্যক্তিগত তথ্য সংগ্রহ করি না। যদি অভিভাবক হিসেবে কোনো শিশুর ডেটা সংগৃহীত হয়েছে বলে সন্দেহ হয়, অনুগ্রহ করে আমাদের জানান — আমরা দ্রুত মুছে ফেলব।', 'prolex' ); ?></p>

			<h2 id="changes"><?php esc_html_e( '১০. পলিসি পরিবর্তন', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'এই প্রাইভেসি পলিসি সময়ে সময়ে আপডেট হতে পারে। উল্লেখযোগ্য পরিবর্তন হলে আমরা ইমেইল বা সাইটে নোটিশের মাধ্যমে জানাব।', 'prolex' ); ?></p>
			<p class="epbd-privacy__note">
				<strong><?php esc_html_e( 'এই সংস্করণের কার্যকর তারিখ:', 'prolex' ); ?></strong>
				<time datetime="<?php echo esc_attr( $updated_iso ); ?>"><?php echo esc_html( $updated ); ?></time>
				<br>
				<span style="font-size:.9em;color:#64748b;"><?php esc_html_e( 'প্রতিটি আপডেটের সাথে এই তারিখ পরিবর্তন হবে — উপরের "সর্বশেষ আপডেট" অংশে একই তারিখ দেখানো হয়।', 'prolex' ); ?></span>
			</p>

			<h2 id="contact"><?php esc_html_e( '১১. যোগাযোগ', 'prolex' ); ?></h2>
			<p><?php
			/* translators: %s: brand */
			printf( esc_html__( 'গোপনীয়তা সংক্রান্ত যেকোনো প্রশ্ন, অনুরোধ বা অভিযোগের জন্য %s টিমের সাথে নিচের যেকোনো মাধ্যমে যোগাযোগ করুন:', 'prolex' ), esc_html( $brand ) ); ?></p>

			<div class="epbd-privacy__contact">
				<a href="mailto:<?php echo esc_attr( $email ); ?>" data-epbd-cta="email" data-epbd-location="contact-block">
					<span class="ic">📧</span>
					<span><strong><?php esc_html_e( 'ইমেইল', 'prolex' ); ?></strong><br><?php echo esc_html( $email ); ?></span>
				</a>
				<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="contact-block">
					<span class="ic">💬</span>
					<span><strong><?php esc_html_e( 'WhatsApp', 'prolex' ); ?></strong><br><?php echo esc_html( $phone ); ?></span>
				</a>
				<a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>" data-epbd-cta="phone" data-epbd-location="contact-block">
					<span class="ic">📞</span>
					<span><strong><?php esc_html_e( 'কল করুন', 'prolex' ); ?></strong><br><?php echo esc_html( $phone ); ?></span>
				</a>
			</div>

			<p class="epbd-privacy__note"><?php
			/* translators: 1: brand, 2: site URL */
			printf( esc_html__( '%1$s — বাংলাদেশের একটি ডিজিটাল প্রোডাক্ট প্ল্যাটফর্ম। ওয়েবসাইট: %2$s', 'prolex' ), esc_html( $brand ), esc_url( $site ) ); ?></p>

		</div>
	</section>

</main>

<style>
.epbd-privacy{background:var(--prolex-bg,#fff);color:var(--prolex-text,#0f172a)}
.epbd-privacy .container{max-width:1100px;margin:0 auto;padding:0 20px}
.epbd-privacy__hero{padding:56px 0 32px;text-align:center;background:linear-gradient(135deg,color-mix(in oklab,var(--prolex-primary,#2563eb) 6%, #fff),color-mix(in oklab,var(--prolex-secondary,#1e3a8a) 4%, #fff))}
.epbd-privacy__hero .eyebrow{text-transform:uppercase;letter-spacing:.12em;font-size:.85rem;color:var(--prolex-primary,#2563eb);font-weight:600;margin:0 0 8px}
.epbd-privacy__hero h1{font-size:clamp(1.7rem,3vw,2.4rem);margin:0 0 12px;font-weight:700;color:#0f172a}
.epbd-privacy__hero .lead{max-width:760px;margin:0 auto;color:#334155;line-height:1.75}
.epbd-privacy__hero .meta{margin-top:14px;font-size:.85rem;color:#64748b}
.epbd-privacy__highlights{padding:32px 0;background:#f8fafc;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0}
.epbd-privacy__hlgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.epbd-hl{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;text-align:center;display:flex;flex-direction:column;gap:6px}
.epbd-hl .ic{font-size:1.7rem}
.epbd-hl strong{font-size:1rem;color:var(--prolex-secondary,#1e3a8a)}
.epbd-hl span:last-child{color:#475569;font-size:.88rem;line-height:1.5}
.epbd-privacy__body{padding:48px 0}
.epbd-privacy__wrap h2{font-size:1.3rem;margin:30px 0 12px;color:var(--prolex-secondary,#1e3a8a);scroll-margin-top:80px}
.epbd-privacy__wrap h2:first-of-type{margin-top:0}
.epbd-privacy__wrap h3{font-size:1.05rem;margin:18px 0 8px;color:#0f172a}
.epbd-privacy__wrap p{line-height:1.85;color:#334155;margin:0 0 12px}
.epbd-toc{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:18px 22px;margin:0 0 30px}
.epbd-toc strong{display:block;color:var(--prolex-secondary,#1e3a8a);margin-bottom:8px;font-size:.95rem;text-transform:uppercase;letter-spacing:.06em}
.epbd-toc ul{margin:0;padding-left:1.2rem;columns:2;column-gap:24px;line-height:1.9}
.epbd-toc a{color:#334155;text-decoration:none}
.epbd-toc a:hover{color:var(--prolex-primary,#2563eb);text-decoration:underline}
.epbd-list{margin:0 0 16px;padding-left:1.2rem;line-height:1.9;color:#334155}
.epbd-list li{margin-bottom:8px}
.epbd-list--check{list-style:none;padding-left:0}
.epbd-list--check li{padding-left:28px;position:relative}
.epbd-list--check li::before{content:'✓';position:absolute;left:0;top:0;color:#16a34a;font-weight:800}
.epbd-table{border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;margin:8px 0 16px;background:#fff}
.epbd-table .row{display:grid;grid-template-columns:1fr 1fr;gap:0}
.epbd-table .row+.row{border-top:1px solid #e2e8f0}
.epbd-table .row span{padding:12px 16px;color:#334155}
.epbd-table .row.head{background:#f1f5f9}
.epbd-table .row.head span{font-weight:700;color:#0f172a}
.epbd-privacy__contact{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:6px 0 18px}
.epbd-privacy__contact a{display:flex;gap:10px;align-items:center;padding:14px;border:1px solid #e2e8f0;border-radius:12px;text-decoration:none;color:#0f172a;background:#fff;transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease}
.epbd-privacy__contact a:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(15,23,42,.06);border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 35%, #e2e8f0)}
.epbd-privacy__contact .ic{font-size:1.2rem}
.epbd-privacy__note{margin-top:16px;padding:16px 18px;background:color-mix(in oklab,var(--prolex-primary,#2563eb) 6%, #fff);border-left:4px solid var(--prolex-primary,#2563eb);border-radius:8px;color:#334155;line-height:1.8}
@media (max-width:780px){
	.epbd-privacy__hlgrid{grid-template-columns:repeat(2,1fr)}
	.epbd-privacy__contact{grid-template-columns:1fr}
	.epbd-toc ul{columns:1}
}
</style>

<script>
(function(){
	var AJAX = <?php echo wp_json_encode( $ajax_url ); ?>;
	var PAGE = 'privacy-policy';
	function track(cta, location){
		try {
			var payload = { event:'epbd_cta_click', cta_type:cta, cta_location:location, page:PAGE, ts:Date.now() };
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(payload);
			if (typeof window.gtag === 'function') {
				window.gtag('event', 'epbd_cta_click', { cta_type: cta, cta_location: location, page_path: '/' + PAGE + '/' });
			}
			if (typeof window.fbq === 'function') {
				window.fbq('trackCustom', 'EPBD_CTA_Click', { cta_type:cta, location:location, page:PAGE });
			}
		} catch(e){}
	}
	document.addEventListener('click', function(e){
		var a = e.target.closest('[data-epbd-cta]');
		if (!a) return;
		track(a.getAttribute('data-epbd-cta'), a.getAttribute('data-epbd-location') || 'unknown');
	}, true);
})();
</script>

<?php
get_footer();

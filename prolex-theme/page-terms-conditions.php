<?php
/**
 * Page template: /terms-conditions/ — Themes Plugin Pixel Perfect
 *
 * Template Name: Terms & Conditions
 *
 * Rich, dynamic, fully translatable Terms & Conditions page.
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
$updated     = function_exists( 'prolex_legal_updated_date' ) ? prolex_legal_updated_date( 'terms' ) : date_i18n( get_option( 'date_format', 'F j, Y' ) );
$updated_iso = function_exists( 'prolex_legal_updated_iso' )  ? prolex_legal_updated_iso( 'terms' )  : date_i18n( 'Y-m-d' );
$refund_url  = home_url( '/refund-policy/' );
$privacy_url = home_url( '/privacy-policy/' );
$ajax_url    = esc_url_raw( admin_url( 'admin-ajax.php' ) );
?>

<main id="primary" class="site-main epbd-privacy epbd-terms">

	<section class="epbd-privacy__hero">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'লিগ্যাল · শর্তাবলী', 'prolex' ); ?></p>
			<h1><?php esc_html_e( 'টার্মস অ্যান্ড কন্ডিশনস', 'prolex' ); ?></h1>
			<p class="lead"><?php
			/* translators: 1: brand, 2: site URL */
			printf( esc_html__( '%1$s (%2$s) ব্যবহার করার আগে এই শর্তাবলী মনোযোগ দিয়ে পড়ুন। সাইট ভিজিট, অ্যাকাউন্ট তৈরি বা যেকোনো পণ্য/সেবা ক্রয়ের মাধ্যমে আপনি নিচের সব শর্ত মেনে নিচ্ছেন।', 'prolex' ), esc_html( $brand ), esc_url( $site ) ); ?></p>
			<p class="meta">
				<?php esc_html_e( 'সর্বশেষ আপডেট:', 'prolex' ); ?>
				<time datetime="<?php echo esc_attr( $updated_iso ); ?>"><?php echo esc_html( $updated ); ?></time>
			</p>
		</div>
	</section>

	<section class="epbd-privacy__highlights">
		<div class="container epbd-privacy__hlgrid">
			<div class="epbd-hl"><span class="ic">📜</span><strong><?php esc_html_e( 'স্বচ্ছ শর্ত', 'prolex' ); ?></strong><span><?php esc_html_e( 'কোনো লুকানো ফি বা গোপন ক্লজ নেই', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">⚖️</span><strong><?php esc_html_e( 'বাংলাদেশ আইন', 'prolex' ); ?></strong><span><?php esc_html_e( 'ঢাকা জুরিসডিকশনে বিরোধ মীমাংসা', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🔑</span><strong><?php esc_html_e( 'লাইসেন্স ক্রয়', 'prolex' ); ?></strong><span><?php esc_html_e( 'প্রতি অর্ডারে নির্দিষ্ট সংখ্যক সাইট', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🤝</span><strong><?php esc_html_e( 'ন্যায্য ব্যবহার', 'prolex' ); ?></strong><span><?php esc_html_e( 'একই অ্যাকাউন্টে সারাজীবন সাপোর্ট', 'prolex' ); ?></span></div>
		</div>
	</section>

	<section class="epbd-privacy__body">
		<div class="container epbd-privacy__wrap">

			<nav class="epbd-toc" aria-label="<?php esc_attr_e( 'সূচিপত্র', 'prolex' ); ?>">
				<strong><?php esc_html_e( 'এক নজরে', 'prolex' ); ?></strong>
				<ul>
					<li><a href="#acceptance"><?php esc_html_e( '১. শর্ত গ্রহণ', 'prolex' ); ?></a></li>
					<li><a href="#definitions"><?php esc_html_e( '২. সংজ্ঞা', 'prolex' ); ?></a></li>
					<li><a href="#account"><?php esc_html_e( '৩. অ্যাকাউন্ট ও দায়িত্ব', 'prolex' ); ?></a></li>
					<li><a href="#orders"><?php esc_html_e( '৪. অর্ডার ও পেমেন্ট', 'prolex' ); ?></a></li>
					<li><a href="#license"><?php esc_html_e( '৫. লাইসেন্স ও ব্যবহার', 'prolex' ); ?></a></li>
					<li><a href="#delivery"><?php esc_html_e( '৬. ডেলিভারি ও অ্যাক্টিভেশন', 'prolex' ); ?></a></li>
					<li><a href="#support"><?php esc_html_e( '৭. সাপোর্ট ও আপডেট', 'prolex' ); ?></a></li>
					<li><a href="#refund"><?php esc_html_e( '৮. রিফান্ড ও বাতিল', 'prolex' ); ?></a></li>
					<li><a href="#ip"><?php esc_html_e( '৯. মেধাস্বত্ব', 'prolex' ); ?></a></li>
					<li><a href="#prohibited"><?php esc_html_e( '১০. নিষিদ্ধ কার্যকলাপ', 'prolex' ); ?></a></li>
					<li><a href="#disclaimer"><?php esc_html_e( '১১. দাবিত্যাগ', 'prolex' ); ?></a></li>
					<li><a href="#liability"><?php esc_html_e( '১২. দায়সীমা', 'prolex' ); ?></a></li>
					<li><a href="#termination"><?php esc_html_e( '১৩. অ্যাকাউন্ট বাতিল', 'prolex' ); ?></a></li>
					<li><a href="#law"><?php esc_html_e( '১৪. প্রযোজ্য আইন', 'prolex' ); ?></a></li>
					<li><a href="#changes"><?php esc_html_e( '১৫. শর্ত পরিবর্তন', 'prolex' ); ?></a></li>
					<li><a href="#contact"><?php esc_html_e( '১৬. যোগাযোগ', 'prolex' ); ?></a></li>
				</ul>
			</nav>

			<h2 id="acceptance"><?php esc_html_e( '১. শর্ত গ্রহণ', 'prolex' ); ?></h2>
			<p><?php
			/* translators: 1: brand, 2: site */
			printf( esc_html__( '%1$s (পরবর্তীতে "আমরা", "আমাদের" বা "কম্পানি") কর্তৃক পরিচালিত %2$s ওয়েবসাইটে স্বাগতম। এই সাইটে প্রবেশ, ব্রাউজ বা কোনো সেবা ব্যবহার করার মাধ্যমে আপনি ("ব্যবহারকারী", "গ্রাহক" বা "আপনি") এই Terms & Conditions, আমাদের Privacy Policy এবং Refund Policy-এর সঙ্গে আইনগতভাবে সম্মত হচ্ছেন।', 'prolex' ), esc_html( $brand ), esc_url( $site ) ); ?></p>
			<p><?php esc_html_e( 'যদি এই শর্তাবলীর কোনো অংশের সাথে আপনি একমত না হন, অনুগ্রহ করে সাইট ব্যবহার থেকে বিরত থাকুন এবং কোনো পণ্য ক্রয় করবেন না।', 'prolex' ); ?></p>

			<h2 id="definitions"><?php esc_html_e( '২. সংজ্ঞা', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><strong><?php esc_html_e( '"প্ল্যাটফর্ম":', 'prolex' ); ?></strong> <?php echo esc_url( $site ); ?> <?php esc_html_e( 'ওয়েবসাইট, এর সাবডোমেইন ও সংশ্লিষ্ট সেবা।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( '"পণ্য":', 'prolex' ); ?></strong> <?php esc_html_e( 'WordPress থিম, প্লাগইন, স্ক্রিপ্ট, ডিজিটাল ফাইল বা সংশ্লিষ্ট ডিজিটাল সেবা।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( '"লাইসেন্স":', 'prolex' ); ?></strong> <?php esc_html_e( 'একটি অর্ডারের আওতায় নির্দিষ্ট সংখ্যক সাইটে পণ্য ব্যবহারের অনুমতি।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( '"অ্যাক্টিভেশন":', 'prolex' ); ?></strong> <?php esc_html_e( 'আপনার ডোমেইনে আমাদের পণ্য ইনস্টল ও কনফিগার করার প্রক্রিয়া।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( '"অ্যাকাউন্ট":', 'prolex' ); ?></strong> <?php esc_html_e( 'প্ল্যাটফর্মে আপনার রেজিস্টার্ড প্রোফাইল।', 'prolex' ); ?></li>
			</ul>

			<h2 id="account"><?php esc_html_e( '৩. অ্যাকাউন্ট ও দায়িত্ব', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'অ্যাকাউন্ট তৈরির সময় সঠিক, হালনাগাদ ও সম্পূর্ণ তথ্য দিতে হবে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'আপনার লগইন পাসওয়ার্ড গোপন রাখার সম্পূর্ণ দায়িত্ব আপনার।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অ্যাকাউন্ট থেকে সংঘটিত প্রতিটি কার্যক্রমের জন্য আপনি দায়ী থাকবেন।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অননুমোদিত অ্যাক্সেসের সন্দেহ হলে অবিলম্বে আমাদের জানাতে হবে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'ব্যবহারকারীর বয়স ন্যূনতম ১৮ বছর হতে হবে অথবা অভিভাবকের সম্মতি থাকতে হবে।', 'prolex' ); ?></li>
			</ul>

			<h2 id="orders"><?php esc_html_e( '৪. অর্ডার ও পেমেন্ট', 'prolex' ); ?></h2>
			<div class="epbd-table">
				<div class="row head"><span><?php esc_html_e( 'বিষয়', 'prolex' ); ?></span><span><?php esc_html_e( 'নিয়ম', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'মূল্য', 'prolex' ); ?></span><span><?php esc_html_e( 'সকল মূল্য বাংলাদেশি টাকা (BDT) — পূর্ব ঘোষণা ছাড়া পরিবর্তনযোগ্য।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'পেমেন্ট মাধ্যম', 'prolex' ); ?></span><span><?php esc_html_e( 'bKash, Nagad, ব্যাংক ট্রান্সফার ও অনুমোদিত গেটওয়ে।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'অর্ডার গ্রহণ', 'prolex' ); ?></span><span><?php esc_html_e( 'পেমেন্ট নিশ্চিত হওয়ার পর অর্ডার আনুষ্ঠানিকভাবে গৃহীত বলে গণ্য।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'ইনভয়েস', 'prolex' ); ?></span><span><?php esc_html_e( 'প্রতিটি অর্ডারের ইনভয়েস অ্যাকাউন্ট ড্যাশবোর্ডে সংরক্ষিত থাকবে।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'কর/VAT', 'prolex' ); ?></span><span><?php esc_html_e( 'প্রযোজ্য ক্ষেত্রে সরকারি কর/VAT মূল্যে যোগ হতে পারে।', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'প্রতারণা', 'prolex' ); ?></span><span><?php esc_html_e( 'জাল পেমেন্ট স্ক্রিনশট বা চার্জব্যাক চেষ্টার ক্ষেত্রে অ্যাকাউন্ট স্থগিত হবে।', 'prolex' ); ?></span></div>
			</div>

			<h2 id="license"><?php esc_html_e( '৫. লাইসেন্স ও ব্যবহার', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'প্রতিটি পণ্য আপনাকে একটি সীমিত, অ-একচেটিয়া (non-exclusive), অহস্তান্তরযোগ্য লাইসেন্স প্রদান করে। লাইসেন্সের অধীনে আপনি:', 'prolex' ); ?></p>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'অর্ডারে উল্লেখিত সাইট-সংখ্যা অনুযায়ী পণ্য ব্যবহার করতে পারবেন (যেমন: ১ সাইট / ৫ সাইট / আনলিমিটেড)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'নিজস্ব ক্লায়েন্ট প্রজেক্টে পণ্য ইনস্টল করতে পারবেন (যদি প্যাকেজ অনুমতি দেয়)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'প্রয়োজনে কাস্টমাইজ ও মডিফাই করতে পারবেন — তবে কপিরাইট নোটিশ অপসারণ নিষিদ্ধ।', 'prolex' ); ?></li>
			</ul>
			<p><strong><?php esc_html_e( 'যা করতে পারবেন না:', 'prolex' ); ?></strong></p>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'পণ্য পুনর্বিক্রয়, পুনঃবিতরণ বা মার্কেটপ্লেসে আপলোড করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'লাইসেন্স কী বা ডাউনলোড লিংক অন্য কারো সাথে শেয়ার করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অনুমোদিত সাইট সংখ্যার বেশি সাইটে ব্যবহার করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'একই লাইসেন্স একাধিক ক্রেতার মধ্যে ভাগাভাগি করা।', 'prolex' ); ?></li>
			</ul>

			<h2 id="delivery"><?php esc_html_e( '৬. ডেলিভারি ও অ্যাক্টিভেশন', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'পেমেন্ট কনফার্ম হওয়ার সর্বোচ্চ ৬ ঘণ্টার মধ্যে ডিজিটাল ডেলিভারি সম্পন্ন হয়।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অ্যাক্টিভেশন সাপোর্ট অন্তর্ভুক্ত — আমাদের টিম রিমোট অ্যাসিস্ট্যান্সে আপনার সাইটে পণ্য সেটআপ করে দেবে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'একাধিক সাইটের অর্ডার থাকলে প্রতিটি অ্যাক্টিভেশন অর্ডার-এডিট পেইজে লগ আকারে রেকর্ড থাকবে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'পরবর্তীতে অন্য সাইটে অ্যাক্টিভ করতে চাইলে অ্যাকাউন্ট ড্যাশবোর্ড থেকে অনুরোধ করুন।', 'prolex' ); ?></li>
			</ul>

			<h2 id="support"><?php esc_html_e( '৭. সাপোর্ট ও আপডেট', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'প্রতিটি লাইসেন্সের সাথে আজীবন আপডেট ও সাপোর্ট অন্তর্ভুক্ত (যদি প্যাকেজে অন্যথা উল্লেখ না থাকে)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'সাপোর্ট সকাল ৯টা থেকে রাত ১১টা পর্যন্ত WhatsApp, ইমেইল ও ফোনে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কাস্টমাইজেশন বা থার্ড-পার্টি প্লাগইন কম্প্যাটিবিলিটি ইস্যু সাপোর্টের আওতায় নয় — আলাদা চার্জ প্রযোজ্য।', 'prolex' ); ?></li>
			</ul>

			<h2 id="refund"><?php esc_html_e( '৮. রিফান্ড ও বাতিল', 'prolex' ); ?></h2>
			<p><?php
			/* translators: %s: refund policy URL */
			printf( esc_html__( 'রিফান্ডের শর্তাবলী আলাদা পেইজে বিস্তারিত আছে। অনুগ্রহ করে %s পড়ুন।', 'prolex' ), '<a href="' . esc_url( $refund_url ) . '">' . esc_html__( 'রিফান্ড পলিসি', 'prolex' ) . '</a>' ); ?></p>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'ডিজিটাল পণ্যের প্রকৃতির কারণে ডাউনলোড/অ্যাক্টিভেশনের পর সাধারণত রিফান্ড সম্ভব নয়।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'পণ্য ত্রুটিপূর্ণ বা বিজ্ঞাপিত বৈশিষ্ট্যের বিপরীত হলে সম্পূর্ণ রিফান্ডের আবেদন করা যাবে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'একাধিক সাইট প্যাকেজে আংশিক ব্যবহৃত হলে অব্যবহৃত স্লটের জন্য স্টোর ক্রেডিট প্রযোজ্য।', 'prolex' ); ?></li>
			</ul>

			<h2 id="ip"><?php esc_html_e( '৯. মেধাস্বত্ব (Intellectual Property)', 'prolex' ); ?></h2>
			<p><?php
			/* translators: %s: brand */
			printf( esc_html__( '%s-এ প্রদর্শিত সমস্ত কনটেন্ট — লোগো, ট্রেডমার্ক, ডিজাইন, কোড, টেক্সট, ছবি, ভিডিও — কোম্পানির অথবা যথাযথভাবে লাইসেন্সপ্রাপ্ত তৃতীয় পক্ষের সম্পত্তি। আগে লিখিত অনুমতি ছাড়া এগুলো কপি, পুনঃপ্রকাশ, পরিবর্তন বা বাণিজ্যিক উদ্দেশ্যে ব্যবহার করা যাবে না।', 'prolex' ), esc_html( $brand ) ); ?></p>

			<h2 id="prohibited"><?php esc_html_e( '১০. নিষিদ্ধ কার্যকলাপ', 'prolex' ); ?></h2>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'সাইট হ্যাক করা, DDoS আক্রমণ চালানো বা নিরাপত্তা দুর্বলতা শোষণ করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'অটোমেটেড স্ক্র্যাপার, বট বা স্ক্রিপ্ট ব্যবহার করে ডেটা সংগ্রহ করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'ভুয়া অ্যাকাউন্ট তৈরি বা অন্যের পরিচয়ে অ্যাকাউন্ট খোলা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'ম্যালওয়্যার, স্প্যাম বা ক্ষতিকর কোড আপলোড করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'সাপোর্ট চ্যানেলে অশ্লীল, হুমকিমূলক বা হয়রানিমূলক ভাষা ব্যবহার করা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'পণ্য রিভার্স ইঞ্জিনিয়ার করে আলাদা প্রোডাক্ট হিসেবে রিলিজ করা।', 'prolex' ); ?></li>
			</ul>

			<h2 id="disclaimer"><?php esc_html_e( '১১. দাবিত্যাগ (Disclaimer)', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'আমাদের সমস্ত পণ্য ও সেবা "যেমন আছে" (as-is) এবং "যেমন উপলব্ধ" (as-available) ভিত্তিতে প্রদান করা হয়। আমরা নিশ্চয়তা দিই না যে — সেবা সম্পূর্ণ নির্বিঘ্ন থাকবে, প্রতিটি থার্ড-পার্টি প্লাগইনের সাথে কম্প্যাটিবল হবে, অথবা প্রতিটি হোস্টিং পরিবেশে একইভাবে চলবে।', 'prolex' ); ?></p>
			<p class="epbd-privacy__note"><?php esc_html_e( 'পণ্য কেনার আগে আপনার সাইটে কম্প্যাটিবিলিটি যাচাই করার দায়িত্ব আপনার। প্রয়োজনে কেনার আগে আমাদের প্রি-সেলস সাপোর্টে যোগাযোগ করুন।', 'prolex' ); ?></p>

			<h2 id="liability"><?php esc_html_e( '১২. দায়সীমা (Limitation of Liability)', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'আইন দ্বারা সর্বাধিক অনুমোদিত পরিধিতে আমরা নিম্নলিখিত বিষয়ে দায়ী থাকব না:', 'prolex' ); ?></p>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'পরোক্ষ, আনুষঙ্গিক, বিশেষ বা পরিণতিগত (consequential) ক্ষতি।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'ব্যবসায়িক ক্ষতি, ডেটা ক্ষতি, রাজস্ব ক্ষতি বা সুনামহানি।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'থার্ড-পার্টি সেবা (হোস্টিং, পেমেন্ট গেটওয়ে, CDN) থেকে উদ্ভূত সমস্যা।', 'prolex' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'যেকোনো দাবিতে আমাদের সম্মিলিত দায় সর্বোচ্চ ওই অর্ডারে গ্রাহকের পরিশোধিত অর্থের সমান হবে।', 'prolex' ); ?></p>

			<h2 id="termination"><?php esc_html_e( '১৩. অ্যাকাউন্ট বাতিল', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'এই শর্তাবলীর কোনো লঙ্ঘন, প্রতারণামূলক কার্যকলাপ বা অপব্যবহারের প্রমাণ পাওয়া গেলে আমরা পূর্ব নোটিশ ছাড়াই আপনার অ্যাকাউন্ট স্থগিত বা স্থায়ীভাবে বাতিল করার অধিকার রাখি। এ ধরনের ক্ষেত্রে কোনো রিফান্ড প্রযোজ্য হবে না।', 'prolex' ); ?></p>

			<h2 id="law"><?php esc_html_e( '১৪. প্রযোজ্য আইন', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'এই শর্তাবলী গণপ্রজাতন্ত্রী বাংলাদেশের প্রচলিত আইন অনুযায়ী পরিচালিত ও ব্যাখ্যাত হবে। যেকোনো বিরোধ ঢাকা জেলার যথাযথ আদালতের একচেটিয়া এখতিয়ারভুক্ত থাকবে। যেখানে সম্ভব, আদালতে যাওয়ার আগে উভয় পক্ষ সদিচ্ছাপূর্ণ আলোচনার মাধ্যমে বিরোধ মীমাংসার চেষ্টা করবে।', 'prolex' ); ?></p>

			<h2 id="changes"><?php esc_html_e( '১৫. শর্ত পরিবর্তন', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'আমরা যেকোনো সময় এই Terms & Conditions সংশোধন বা আপডেট করার অধিকার সংরক্ষণ করি। গুরুত্বপূর্ণ পরিবর্তনের ক্ষেত্রে রেজিস্টার্ড ইমেইলে এবং সাইট নোটিশের মাধ্যমে জানানো হবে। পরিবর্তনের পর সাইট ব্যবহার অব্যাহত রাখা মানে আপনি হালনাগাদকৃত শর্তাবলী মেনে নিচ্ছেন।', 'prolex' ); ?></p>
			<p class="epbd-privacy__note">
				<strong><?php esc_html_e( 'এই সংস্করণের কার্যকর তারিখ:', 'prolex' ); ?></strong>
				<time datetime="<?php echo esc_attr( $updated_iso ); ?>"><?php echo esc_html( $updated ); ?></time>
				<br>
				<span style="font-size:.9em;color:#64748b;"><?php esc_html_e( 'প্রতিটি আপডেটের সাথে এই তারিখ পরিবর্তন হবে — উপরের "সর্বশেষ আপডেট" অংশে একই তারিখ দেখানো হয়।', 'prolex' ); ?></span>
			</p>

			<h2 id="contact"><?php esc_html_e( '১৬. যোগাযোগ', 'prolex' ); ?></h2>
			<p><?php
			/* translators: %s: brand */
			printf( esc_html__( 'এই শর্তাবলী সংক্রান্ত যেকোনো প্রশ্ন, অনুরোধ বা স্পষ্টীকরণের জন্য %s টিমের সাথে নিচের যেকোনো মাধ্যমে যোগাযোগ করুন:', 'prolex' ), esc_html( $brand ) ); ?></p>

			<div class="epbd-privacy__contact">
				<a href="mailto:<?php echo esc_attr( $email ); ?>" data-epbd-cta="email" data-epbd-location="terms-contact">
					<span class="ic">📧</span>
					<span><strong><?php esc_html_e( 'ইমেইল', 'prolex' ); ?></strong><br><?php echo esc_html( $email ); ?></span>
				</a>
				<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="terms-contact">
					<span class="ic">💬</span>
					<span><strong><?php esc_html_e( 'WhatsApp', 'prolex' ); ?></strong><br><?php echo esc_html( $phone ); ?></span>
				</a>
				<a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>" data-epbd-cta="phone" data-epbd-location="terms-contact">
					<span class="ic">📞</span>
					<span><strong><?php esc_html_e( 'কল করুন', 'prolex' ); ?></strong><br><?php echo esc_html( $phone ); ?></span>
				</a>
			</div>

			<p class="epbd-privacy__note"><?php
			/* translators: 1: privacy url, 2: refund url */
			printf( esc_html__( 'সংশ্লিষ্ট নথি: %1$s · %2$s', 'prolex' ),
				'<a href="' . esc_url( $privacy_url ) . '">' . esc_html__( 'প্রাইভেসি পলিসি', 'prolex' ) . '</a>',
				'<a href="' . esc_url( $refund_url ) . '">' . esc_html__( 'রিফান্ড পলিসি', 'prolex' ) . '</a>'
			); ?></p>

		</div>
	</section>

</main>

<script>
(function(){
	var AJAX = <?php echo wp_json_encode( $ajax_url ); ?>;
	var PAGE = 'terms-conditions';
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

<?php
/**
 * Template Name: Services Landing
 * Page template: /services/ — Themes Plugin Pixel Perfect
 *
 * Comprehensive services landing page with categorized service grid,
 * 4-step process, pricing packages, and CTA block. Fully dynamic — all
 * brand/contact values come from prolex_child_get() / theme_mod.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$brand   = get_bloginfo( 'name' );
$email   = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email',    'admin@themesplugin.net' ) : 'admin@themesplugin.net';
$phone   = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_phone',    '+880 19190 52411' )       : '+880 19190 52411';
$wa_raw  = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' )           : '8801919052411';
$wa      = preg_replace( '/[^0-9]/', '', $wa_raw );
$wa_msg  = rawurlencode( 'সার্ভিস সম্পর্কে জানতে চাই।' );
$wa_url  = 'https://wa.me/' . $wa . '?text=' . $wa_msg;
$contact = home_url( '/contact/' );
$ajax    = esc_url_raw( admin_url( 'admin-ajax.php' ) );

/**
 * Service catalog — single source of truth. Editable via filter:
 *   add_filter( 'prolex_services_catalog', function($cats) { ... return $cats; } );
 */
$cats = apply_filters( 'prolex_services_catalog', array(
	array(
		'title' => 'ডিজাইন ও ডেভেলপমেন্ট',
		'icon'  => '🎨',
		'items' => array(
			array( 'icon'=>'🌐', 'time'=>'১-৩ দিন', 'title'=>'ওয়েবসাইট ডিজাইন', 'desc'=>'আকর্ষণীয়, মডার্ন ও সম্পূর্ণ রেসপনসিভ ওয়েবসাইট ডিজাইন — আপনার ব্যবসার প্রথম ডিজিটাল ছাপ যেন হয় অবিস্মরণীয়।',
				'features'=>array('মোবাইল-ফার্স্ট রেসপনসিভ ডিজাইন','মডার্ন UI/UX — ব্যবহারকারী-বান্ধব','কাস্টম ব্র্যান্ড কালার ও টাইপোগ্রাফি'),
				'price'=>'৳ ৩,০০০ – ১৫,০০০' ),
			array( 'icon'=>'💻', 'time'=>'৩-৭ দিন', 'title'=>'ওয়েবসাইট ডেভেলপমেন্ট', 'desc'=>'WordPress, WooCommerce ও কাস্টম ওয়েবসাইট ডেভেলপমেন্ট — ব্যবসার পূর্ণ ডিজিটাল সমাধান।',
				'features'=>array('WordPress CMS — নিজেই কনটেন্ট আপডেট','WooCommerce ই-কমার্স পূর্ণাঙ্গ সেটআপ','কাস্টম প্লাগইন ডেভেলপমেন্ট'),
				'price'=>'৳ ৫,০০০ – ৫০,০০০' ),
			array( 'icon'=>'📄', 'time'=>'১-২ দিন', 'title'=>'ল্যান্ডিং পেইজ ডিজাইন', 'desc'=>'কনভার্সন-অপ্টিমাইজড ল্যান্ডিং পেইজ যা ভিজিটরকে ক্রেতায় রূপান্তরিত করে। Facebook/Google Ads-এর জন্য আদর্শ।',
				'features'=>array('হাই-কনভার্টিং Hero ও CTA','A/B টেস্ট-রেডি স্ট্রাকচার','Lead ক্যাপচার ফর্ম + নোটিফিকেশন'),
				'price'=>'৳ ২,০০০ – ৮,০০০' ),
			array( 'icon'=>'✍️', 'time'=>'১-২ দিন', 'title'=>'ব্লগস্পট ওয়েবসাইট ডিজাইন', 'desc'=>'ফ্রি Google Blogger হোস্টিংয়ে প্রফেশনাল লুক — AdSense আয় ও SEO র‍্যাংকিংয়ের জন্য আদর্শ।',
				'features'=>array('কাস্টম XML থিম — ১০০% ইউনিক','মোবাইল রেসপনসিভ + Google AMP','AdSense পলিসি অনুযায়ী তৈরি'),
				'price'=>'৳ ১,৫০০ – ৫,০০০' ),
		),
	),
	array(
		'title' => 'সিকিউরিটি ও অপটিমাইজেশন',
		'icon'  => '🛡️',
		'items' => array(
			array( 'icon'=>'🛡️', 'time'=>'২৪-৪৮ ঘণ্টা', 'title'=>'WordPress Malware Removal', 'desc'=>'হ্যাক হওয়া WordPress সাইট ২৪-৪৮ ঘণ্টায় পুনরুদ্ধার ও দীর্ঘমেয়াদী সুরক্ষা।',
				'features'=>array('সম্পূর্ণ ম্যালওয়্যার স্ক্যান + রিপোর্ট','সংক্রমিত ফাইল ও দূষিত কোড পরিষ্কার','ব্যাকডোর শেল সম্পূর্ণ অপসারণ'),
				'price'=>'৳ ৩,০০০ – ১৫,০০০' ),
			array( 'icon'=>'🔍', 'time'=>'২৪-৭২ ঘণ্টা', 'title'=>'SEO Spam Malware Removal', 'desc'=>'Google ব্ল্যাকলিস্ট, "This site may harm" বা Japanese Keyword Hack — যেকোনো SEO স্প্যাম থেকে সাইট রক্ষা।',
				'features'=>array('Google Safe Browsing ক্লিয়ারেন্স','Japanese/Chinese Hack অপসারণ','স্প্যামি ব্যাকলিংক ডিসঅ্যাভো'),
				'price'=>'৳ ৪,০০০ – ২০,০০০' ),
			array( 'icon'=>'📊', 'time'=>'২৪-৪৮ ঘণ্টা', 'title'=>'Google Ads Malware Removal', 'desc'=>'Google Ads সাসপেন্ড বা ম্যালওয়্যার ফ্ল্যাগ? সাইট পরিষ্কার করে পলিসি কমপ্লায়েন্ট করি।',
				'features'=>array('সাসপেনশনের মূল কারণ বিশ্লেষণ','ল্যান্ডিং পেইজ ম্যালওয়্যার ক্লিনআপ','পলিসি কমপ্লায়েন্স রিভিউ'),
				'price'=>'৳ ৫,০০০ – ২৫,০০০' ),
			array( 'icon'=>'🔒', 'time'=>'২-৬ ঘণ্টা', 'title'=>'SSL Install & Issue Solve', 'desc'=>'"Not Secure" সতর্কতা মানে আস্থা হারানো। মাত্র কয়েক ঘণ্টায় SSL ইনস্টল ও Mixed Content ফিক্স।',
				'features'=>array('Let\'s Encrypt ফ্রি SSL ইনস্টল','Paid SSL (Comodo, DigiCert) কনফিগ','HTTP → HTTPS সম্পূর্ণ রিডাইরেক্ট'),
				'price'=>'৳ ৮০০ – ৩,০০০' ),
			array( 'icon'=>'⚡', 'time'=>'১-৩ দিন', 'title'=>'স্পিড অপটিমাইজেশন', 'desc'=>'Google PageSpeed ৯০+ স্কোর = বেশি SEO র‍্যাংক, কম বাউন্স রেট ও বেশি বিক্রি।',
				'features'=>array('PageSpeed ৮৫+ স্কোর গ্যারান্টি','Core Web Vitals অপটিমাইজেশন','WebP ইমেজ + Lazy Loading'),
				'price'=>'৳ ২,০০০ – ১০,০০০' ),
		),
	),
	array(
		'title' => 'মাইগ্রেশন ও ব্যাকআপ',
		'icon'  => '🔄',
		'items' => array(
			array( 'icon'=>'🔄', 'time'=>'২-৫ দিন', 'title'=>'Blogspot → WordPress মাইগ্রেশন', 'desc'=>'ব্লগস্পটের সীমাবদ্ধতা ছেড়ে WordPress-এর পূর্ণ স্বাধীনতায় — সব পোস্ট, ছবি, কমেন্ট ও SEO অক্ষুণ্ণ।',
				'features'=>array('সব পোস্ট, পেইজ, ছবি ও কমেন্ট মাইগ্রেট','SEO র‍্যাংকিং সংরক্ষণ — 301 রিডাইরেক্ট','Blogspot → WP URL অটো রিডাইরেক্ট'),
				'price'=>'৳ ৩,০০০ – ১৫,০০০' ),
			array( 'icon'=>'🌍', 'time'=>'১-৩ দিন', 'title'=>'WordPress মাইগ্রেশন', 'desc'=>'এক হোস্টিং থেকে আরেকটিতে Zero Downtime মাইগ্রেশন — ডেটা, ডিজাইন, সেটিং সব অক্ষুণ্ণ।',
				'features'=>array('Zero Downtime মাইগ্রেশন','সম্পূর্ণ Database + Files মাইগ্রেট','Domain/Subdomain/নতুন URL কনফিগ'),
				'price'=>'৳ ২,০০০ – ১০,০০০' ),
			array( 'icon'=>'💾', 'time'=>'২-৬ ঘণ্টা', 'title'=>'ব্যাকআপ ও রিস্টোর', 'desc'=>'হ্যাক, সার্ভার ক্র্যাশ বা ভুল আপডেটে সব হারানোর আগে অটো ব্যাকআপ — দ্রুত রিস্টোর।',
				'features'=>array('Auto সিডিউল (দৈনিক/সাপ্তাহিক/মাসিক)','Google Drive / Dropbox ক্লাউড স্টোরেজ','Files + Database সম্পূর্ণ ব্যাকআপ'),
				'price'=>'৳ ১,০০০ – ৫,০০০' ),
		),
	),
	array(
		'title' => 'অন্যান্য সার্ভিস',
		'icon'  => '🧰',
		'items' => array(
			array( 'icon'=>'🐛', 'time'=>'২-২৪ ঘণ্টা', 'title'=>'বাগ ফিক্সিং', 'desc'=>'WordPress White Screen, 500 Error, DB সংযোগ সমস্যা বা যেকোনো বাগ — দ্রুত ও স্থায়ী সমাধান।',
				'features'=>array('White Screen of Death সমাধান','500 Internal Server Error ডিবাগ','PHP Fatal Error ও Warning ফিক্স'),
				'price'=>'৳ ১,০০০ – ৮,০০০' ),
			array( 'icon'=>'📡', 'time'=>'১-২ দিন', 'title'=>'পিক্সেল সেটআপ সার্ভিস', 'desc'=>'Facebook Pixel, GA4, TikTok Pixel ও সব ট্র্যাকিং কোড সঠিকভাবে — Ads ROI সর্বোচ্চ।',
				'features'=>array('Meta Pixel + ইভেন্ট ট্র্যাকিং','Google Analytics 4 সম্পূর্ণ সেটআপ','Google Tag Manager কনফিগারেশন'),
				'price'=>'৳ ১,৫০০ – ৫,০০০' ),
			array( 'icon'=>'💳', 'time'=>'২-৬ ঘণ্টা', 'title'=>'Namecheap ও Hostinger পেমেন্ট', 'desc'=>'BD থেকে Namecheap/Hostinger ডোমেইন-হোস্টিং পেমেন্ট bKash/Nagad/ব্যাংকে।',
				'features'=>array('Namecheap ডোমেইন ক্রয় ও রিনিউ','Hostinger হোস্টিং পেমেন্ট','SSL সার্টিফিকেট ক্রয় সহায়তা'),
				'price'=>'মূল্য + ৳ ৫০০ ফি' ),
			array( 'icon'=>'💼', 'time'=>'২-৬ ঘণ্টা', 'title'=>'Upwork ও Fiverr পেমেন্ট', 'desc'=>'Upwork/Fiverr-এ পেমেন্ট সমস্যা? BD থেকে নিরাপদে ফ্রিল্যান্স প্ল্যাটফর্ম পেমেন্ট।',
				'features'=>array('Upwork সার্ভিস ফি + Connects','Fiverr ক্রয় ও অ্যাকাউন্ট আপগ্রেড','Upwork/Fiverr উইথড্রয়াল সহায়তা'),
				'price'=>'মূল্য + ৳ ৫০০ ফি' ),
		),
	),
) );

$packages = apply_filters( 'prolex_services_packages', array(
	array( 'name'=>'Basic',    'tag'=>'সহজ ব্যবসায়িক ওয়েবসাইট',  'price'=>'৳ ৫,০০০',  'popular'=>false,
		'features'=>array('৫ পেইজ ওয়েবসাইট','WordPress CMS','মোবাইল রেসপনসিভ','Basic SEO সেটআপ','১৪ দিনে ডেলিভারি','১ মাস সাপোর্ট') ),
	array( 'name'=>'Standard', 'tag'=>'মাঝারি ব্যবসার জন্য আদর্শ', 'price'=>'৳ ১৫,০০০', 'popular'=>true,
		'features'=>array('১০ পেইজ ওয়েবসাইট','WooCommerce শপ','কাস্টম ডিজাইন','Advanced SEO','১০ দিনে ডেলিভারি','৩ মাস সাপোর্ট','Speed অপটিমাইজেশন') ),
	array( 'name'=>'Premium',  'tag'=>'বড় ই-কমার্স ও কর্পোরেট',  'price'=>'৳ ৩৫,০০০', 'popular'=>false,
		'features'=>array('সীমাহীন পেইজ','Multi-vendor সাপোর্ট','কাস্টম ফিচার','Pro SEO + Schema','৭ দিনে ডেলিভারি','৬ মাস সাপোর্ট','Payment Gateway','ট্রেনিং ভিডিও') ),
) );
?>

<main id="primary" class="site-main epbd-services">

	<section class="epbd-svc__hero">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'সব সার্ভিস', 'prolex' ); ?></p>
			<h1><?php esc_html_e( 'আমাদের সার্ভিস সমূহ', 'prolex' ); ?></h1>
			<p class="lead"><?php
			/* translators: %s: brand */
			printf( esc_html__( '%s — ওয়েব ডিজাইন থেকে সিকিউরিটি, মাইগ্রেশন থেকে পেমেন্ট সহায়তা — সব সমস্যার সমাধান এক জায়গায়।', 'prolex' ), esc_html( $brand ) ); ?></p>
			<div class="epbd-svc__hero-cta">
				<a class="btn btn--primary" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="services-hero">💬 <?php esc_html_e( 'WhatsApp', 'prolex' ); ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( $contact ); ?>" data-epbd-cta="contact" data-epbd-location="services-hero">📞 <?php esc_html_e( 'ফ্রি কনসালটেশন', 'prolex' ); ?></a>
			</div>
			<div class="epbd-svc__stats">
				<div><strong>৫০০+</strong><span><?php esc_html_e( 'প্রজেক্ট সম্পন্ন', 'prolex' ); ?></span></div>
				<div><strong>৪.৯ ★</strong><span><?php esc_html_e( 'গড় রেটিং', 'prolex' ); ?></span></div>
				<div><strong>৯৮%</strong><span><?php esc_html_e( 'সন্তুষ্টি হার', 'prolex' ); ?></span></div>
				<div><strong>২৪/৭</strong><span><?php esc_html_e( 'সাপোর্ট', 'prolex' ); ?></span></div>
			</div>
		</div>
	</section>

	<section class="epbd-svc__process">
		<div class="container">
			<header class="epbd-svc__sec-head">
				<p class="eyebrow"><?php esc_html_e( 'কিভাবে কাজ করি', 'prolex' ); ?></p>
				<h2><?php esc_html_e( 'মাত্র ৪টি সহজ ধাপ', 'prolex' ); ?></h2>
				<p class="sub"><?php esc_html_e( 'অর্ডার দেওয়া থেকে ডেলিভারি পর্যন্ত — সম্পূর্ণ স্বচ্ছ প্রক্রিয়া', 'prolex' ); ?></p>
			</header>
			<ol class="epbd-svc__steps">
				<?php
				$steps = array(
					array('💬','যোগাযোগ করুন','WhatsApp, Contact Form বা Email-এ প্রজেক্টের বিবরণ দিন।'),
					array('💰','কোটেশন নিন','বিনামূল্যে মূল্য নির্ধারণ ও সময়সীমা — কোনো চাপ নেই।'),
					array('⚙️','কাজ শুরু হয়','অগ্রিম পেমেন্টের পর কাজ শুরু। প্রতিটি ধাপে আপডেট।'),
					array('✅','ডেলিভারি ও সাপোর্ট','সম্পন্ন কাজ হস্তান্তর, ফ্রি রিভিশন ও ৩০ দিন সাপোর্ট।'),
				);
				$n = 1;
				foreach ( $steps as $s ) : ?>
					<li class="epbd-svc__step">
						<span class="num"><?php echo esc_html( number_format_i18n( $n++ ) ); ?></span>
						<span class="ic"><?php echo esc_html( $s[0] ); ?></span>
						<h3><?php echo esc_html( $s[1] ); ?></h3>
						<p><?php echo esc_html( $s[2] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<?php foreach ( $cats as $cat ) : ?>
	<section class="epbd-svc__cat">
		<div class="container">
			<header class="epbd-svc__sec-head">
				<h2><span class="ic" aria-hidden="true"><?php echo esc_html( $cat['icon'] ); ?></span> <?php echo esc_html( $cat['title'] ); ?></h2>
			</header>
			<div class="epbd-svc__grid">
				<?php foreach ( $cat['items'] as $s ) : ?>
				<article class="epbd-svc__card">
					<div class="epbd-svc__card-top">
						<span class="ic" aria-hidden="true"><?php echo esc_html( $s['icon'] ); ?></span>
						<span class="time">⏱ <?php echo esc_html( $s['time'] ); ?></span>
					</div>
					<h3 class="epbd-svc__card-title"><?php echo esc_html( $s['title'] ); ?></h3>
					<p class="epbd-svc__card-desc"><?php echo esc_html( $s['desc'] ); ?></p>
					<ul class="epbd-svc__card-feat">
						<?php foreach ( $s['features'] as $f ) : ?>
							<li><?php echo esc_html( $f ); ?></li>
						<?php endforeach; ?>
					</ul>
					<div class="epbd-svc__card-foot">
						<strong class="price"><?php echo esc_html( $s['price'] ); ?></strong>
						<?php
						$svc_msg = rawurlencode( $s['title'] . ' সার্ভিস সম্পর্কে জানতে চাই।' );
						$svc_wa  = 'https://wa.me/' . $wa . '?text=' . $svc_msg;
						?>
						<a class="cta" href="<?php echo esc_url( $svc_wa ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="service-card:<?php echo esc_attr( sanitize_title( $s['title'] ) ); ?>"><?php esc_html_e( 'অর্ডার করুন', 'prolex' ); ?> →</a>
					</div>
				</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endforeach; ?>

	<section class="epbd-svc__pricing">
		<div class="container">
			<header class="epbd-svc__sec-head">
				<p class="eyebrow"><?php esc_html_e( 'মূল্য তালিকা', 'prolex' ); ?></p>
				<h2><?php esc_html_e( 'ওয়েবসাইট ডেভেলপমেন্ট প্যাকেজ', 'prolex' ); ?></h2>
				<p class="sub"><?php esc_html_e( 'আপনার বাজেট ও চাহিদা অনুযায়ী সঠিক প্যাকেজটি বেছে নিন', 'prolex' ); ?></p>
			</header>
			<div class="epbd-svc__plans">
				<?php foreach ( $packages as $p ) : ?>
				<div class="epbd-svc__plan<?php echo ! empty( $p['popular'] ) ? ' is-popular' : ''; ?>">
					<?php if ( ! empty( $p['popular'] ) ) : ?>
						<span class="badge"><?php esc_html_e( 'জনপ্রিয়', 'prolex' ); ?></span>
					<?php endif; ?>
					<h3><?php echo esc_html( $p['name'] ); ?></h3>
					<p class="tag"><?php echo esc_html( $p['tag'] ); ?></p>
					<p class="price"><?php echo esc_html( $p['price'] ); ?></p>
					<ul>
						<?php foreach ( $p['features'] as $f ) : ?>
							<li><?php echo esc_html( $f ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php
					$pkg_msg = rawurlencode( $p['name'] . ' প্যাকেজ অর্ডার করতে চাই।' );
					$pkg_wa  = 'https://wa.me/' . $wa . '?text=' . $pkg_msg;
					?>
					<a class="btn btn--primary btn--block" href="<?php echo esc_url( $pkg_wa ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="pricing:<?php echo esc_attr( strtolower( $p['name'] ) ); ?>"><?php esc_html_e( 'অর্ডার করুন', 'prolex' ); ?></a>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="epbd-svc__final">
		<div class="container">
			<span class="ic">🚀</span>
			<h2><?php esc_html_e( 'আজই আপনার প্রজেক্ট শুরু করুন', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'ফ্রি কনসালটেশনের জন্য এখনই যোগাযোগ করুন।', 'prolex' ); ?></p>
			<div class="epbd-svc__final-cta">
				<a class="btn btn--primary" href="<?php echo esc_url( $contact ); ?>" data-epbd-cta="contact" data-epbd-location="services-final">📞 <?php esc_html_e( 'ফ্রি কনসালটেশন', 'prolex' ); ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="services-final">💬 <?php esc_html_e( 'WhatsApp', 'prolex' ); ?></a>
				<a class="btn btn--ghost" href="mailto:<?php echo esc_attr( $email ); ?>" data-epbd-cta="email" data-epbd-location="services-final">📧 <?php echo esc_html( $email ); ?></a>
			</div>
			<p class="epbd-svc__final-perks">✅ ফ্রি কনসালটেশন &nbsp; ✅ ২৪/৭ সাপোর্ট &nbsp; ✅ ৩০ দিন ফ্রি রিভিশন</p>
		</div>
	</section>

</main>

<style>
.epbd-services{background:#fff;color:#0f172a}
.epbd-services .container{max-width:1180px;margin:0 auto;padding:0 20px}
.epbd-services h2{font-size:clamp(1.4rem,2.4vw,2rem);margin:0 0 10px;color:#0b1f4f}
.epbd-services .eyebrow{text-transform:uppercase;letter-spacing:.12em;font-size:.8rem;color:var(--prolex-primary,#2563eb);font-weight:700;margin:0 0 6px}
.epbd-svc__sec-head{text-align:center;margin:0 auto 28px;max-width:720px}
.epbd-svc__sec-head .sub{color:#475569;margin-top:6px}
.epbd-services .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 22px;border-radius:10px;font-weight:600;text-decoration:none;border:1px solid transparent;transition:all .15s ease}
.btn--primary{background:linear-gradient(135deg,var(--prolex-primary,#2563eb),var(--prolex-secondary,#1e3a8a));color:#fff}
.btn--primary:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(37,99,235,.3)}
.btn--ghost{background:#fff;color:#0f172a;border-color:#e2e8f0}
.btn--ghost:hover{border-color:var(--prolex-primary,#2563eb);color:var(--prolex-primary,#2563eb)}
.btn--block{display:flex;width:100%}

/* Hero */
.epbd-svc__hero{padding:60px 0 40px;text-align:center;background:linear-gradient(135deg,color-mix(in oklab,var(--prolex-primary,#2563eb) 6%, #fff),color-mix(in oklab,var(--prolex-secondary,#1e3a8a) 4%, #fff))}
.epbd-svc__hero h1{font-size:clamp(1.9rem,3.2vw,2.6rem);margin:0 0 12px;color:#0b1f4f}
.epbd-svc__hero .lead{max-width:760px;margin:0 auto 22px;color:#334155;line-height:1.8}
.epbd-svc__hero-cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:30px}
.epbd-svc__stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;max-width:780px;margin:0 auto}
.epbd-svc__stats>div{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:2px;box-shadow:0 4px 14px rgba(15,23,42,.04)}
.epbd-svc__stats strong{font-size:1.4rem;color:var(--prolex-primary,#2563eb)}
.epbd-svc__stats span{font-size:.85rem;color:#64748b}

/* Process */
.epbd-svc__process{padding:54px 0;background:#f8fafc;border-top:1px solid #eef2f7;border-bottom:1px solid #eef2f7}
.epbd-svc__steps{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(4,1fr);gap:18px;counter-reset:none}
.epbd-svc__step{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px 18px;text-align:center;position:relative}
.epbd-svc__step .num{position:absolute;top:-14px;left:50%;transform:translateX(-50%);background:var(--prolex-primary,#2563eb);color:#fff;width:30px;height:30px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700}
.epbd-svc__step .ic{font-size:1.8rem;display:block;margin:6px 0 10px}
.epbd-svc__step h3{margin:0 0 6px;font-size:1rem;color:#0b1f4f}
.epbd-svc__step p{margin:0;color:#475569;font-size:.92rem;line-height:1.6}

/* Category */
.epbd-svc__cat{padding:54px 0}
.epbd-svc__cat:nth-of-type(even){background:#f8fafc}
.epbd-svc__cat h2{text-align:left}
.epbd-svc__cat h2 .ic{margin-right:6px}
.epbd-svc__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}
.epbd-svc__card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;display:flex;flex-direction:column;gap:10px;transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease}
.epbd-svc__card:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgba(15,23,42,.08);border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 35%, #e2e8f0)}
.epbd-svc__card-top{display:flex;justify-content:space-between;align-items:center}
.epbd-svc__card-top .ic{font-size:1.9rem}
.epbd-svc__card-top .time{font-size:.78rem;background:#f1f5f9;color:#334155;padding:4px 10px;border-radius:999px;font-weight:600}
.epbd-svc__card-title{margin:0;font-size:1.08rem;color:#0b1f4f;line-height:1.4}
.epbd-svc__card-desc{margin:0;color:#475569;font-size:.92rem;line-height:1.65}
.epbd-svc__card-feat{list-style:none;padding:0;margin:4px 0 0;display:flex;flex-direction:column;gap:6px}
.epbd-svc__card-feat li{position:relative;padding-left:22px;color:#334155;font-size:.88rem;line-height:1.5}
.epbd-svc__card-feat li::before{content:'✓';position:absolute;left:0;top:0;color:#16a34a;font-weight:800}
.epbd-svc__card-foot{margin-top:auto;display:flex;justify-content:space-between;align-items:center;gap:10px;padding-top:14px;border-top:1px dashed #e2e8f0}
.epbd-svc__card-foot .price{color:#0b1f4f;font-size:1rem}
.epbd-svc__card-foot .cta{color:var(--prolex-primary,#2563eb);font-weight:700;text-decoration:none;font-size:.92rem;white-space:nowrap}
.epbd-svc__card-foot .cta:hover{text-decoration:underline}

/* Pricing */
.epbd-svc__pricing{padding:60px 0;background:#0b1f4f;color:#e2e8f0}
.epbd-svc__pricing h2,.epbd-svc__pricing .eyebrow{color:#fff}
.epbd-svc__pricing .sub{color:#cbd5e1}
.epbd-svc__plans{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;max-width:1000px;margin:0 auto}
.epbd-svc__plan{background:#fff;color:#0f172a;border-radius:16px;padding:26px 22px;position:relative;display:flex;flex-direction:column;gap:10px;border:2px solid transparent}
.epbd-svc__plan.is-popular{border-color:var(--prolex-primary,#2563eb);transform:translateY(-6px);box-shadow:0 20px 40px rgba(0,0,0,.25)}
.epbd-svc__plan .badge{position:absolute;top:-12px;right:18px;background:var(--prolex-primary,#2563eb);color:#fff;padding:4px 12px;border-radius:999px;font-size:.78rem;font-weight:700}
.epbd-svc__plan h3{margin:0;font-size:1.4rem;color:#0b1f4f}
.epbd-svc__plan .tag{color:#64748b;margin:0;font-size:.9rem}
.epbd-svc__plan .price{font-size:2rem;font-weight:800;margin:6px 0;color:var(--prolex-primary,#2563eb)}
.epbd-svc__plan ul{list-style:none;padding:0;margin:6px 0 14px;display:flex;flex-direction:column;gap:8px}
.epbd-svc__plan ul li{position:relative;padding-left:24px;color:#334155;font-size:.92rem;line-height:1.5}
.epbd-svc__plan ul li::before{content:'✓';position:absolute;left:0;top:0;color:#16a34a;font-weight:800}

/* Final CTA */
.epbd-svc__final{padding:60px 0;text-align:center;background:linear-gradient(135deg,color-mix(in oklab,var(--prolex-primary,#2563eb) 8%, #fff),#fff)}
.epbd-svc__final .ic{font-size:2.4rem;display:block;margin-bottom:10px}
.epbd-svc__final h2{margin:0 0 8px}
.epbd-svc__final p{color:#475569;margin:0 0 20px}
.epbd-svc__final-cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:16px}
.epbd-svc__final-perks{color:#475569;font-size:.92rem}

@media (max-width:900px){
	.epbd-svc__stats{grid-template-columns:repeat(2,1fr)}
	.epbd-svc__steps{grid-template-columns:repeat(2,1fr)}
	.epbd-svc__plans{grid-template-columns:1fr;max-width:480px}
	.epbd-svc__plan.is-popular{transform:none}
}
@media (max-width:520px){
	.epbd-svc__stats{grid-template-columns:1fr 1fr}
	.epbd-svc__steps{grid-template-columns:1fr}
}
</style>

<script>
(function(){
	var AJAX = <?php echo wp_json_encode( $ajax ); ?>;
	function track(cta, location){
		try {
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({ event:'epbd_cta_click', cta_type:cta, cta_location:location, page:'services', ts:Date.now() });
			if (typeof window.gtag === 'function') window.gtag('event','epbd_cta_click',{ cta_type:cta, cta_location:location, page_path:'/services/' });
			if (typeof window.fbq === 'function')  window.fbq('trackCustom','EPBD_CTA_Click',{ cta_type:cta, location:location, page:'services' });
		} catch(e){}
	}
	document.addEventListener('click', function(e){
		var a = e.target.closest('[data-epbd-cta]'); if (!a) return;
		track(a.getAttribute('data-epbd-cta'), a.getAttribute('data-epbd-location') || 'unknown');
	}, true);
})();
</script>

<?php get_footer();

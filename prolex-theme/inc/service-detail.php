<?php
/**
 * Themes Plugin Pixel Perfect — Service Detail pages
 *
 * Registers /service/<slug>/ URLs and renders a professional, fully dynamic
 * single-service landing page. Service definitions live in an array and are
 * extensible via the `prolex_service_detail_catalog` filter so the child
 * theme can add/edit services without touching the parent.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------------
 * 1. Catalog
 * ------------------------------------------------------------------------- */
function prolex_service_detail_catalog() {
	$catalog = array(
		'malware' => array(
			'icon'      => '🛡️',
			'eyebrow'   => 'সিকিউরিটি সার্ভিস',
			'title'     => 'WordPress Malware Removal & Security',
			'tagline'   => 'হ্যাক হওয়া WordPress সাইট ২৪-৪৮ ঘণ্টায় পুনরুদ্ধার ও দীর্ঘমেয়াদী সুরক্ষা — ৫+ বছরের অভিজ্ঞতায় হাজারো সাইট রক্ষা।',
			'time'      => '২৪-৪৮ ঘণ্টা',
			'price'     => '৳ ৩,০০০ – ১৫,০০০',
			'rating'    => '৪.৯ ★ / ৫',
			'guarantee' => '৩০ দিন বিনামূল্যে মনিটরিং',
			'badges'    => array( 'Wordfence Verified', 'Sucuri Cleared', 'Google Safe Browsing' ),
			'pain'      => array(
				array( '🚨', 'সাইট হ্যাক হয়েছে', 'ভিজিটর অন্য সাইটে রিডাইরেক্ট হচ্ছে, অজানা পেজ তৈরি হচ্ছে।' ),
				array( '⚠️', 'Google Blacklist', '"This site may harm your computer" — সব ট্রাফিক বন্ধ।' ),
				array( '🔒', 'Admin Lockout', 'WP Admin-এ ঢুকতে পারছেন না, পাসওয়ার্ড পরিবর্তন হয়ে গেছে।' ),
				array( '🐌', 'অস্বাভাবিক লোড', 'সাইট ভয়ানক ধীর, সার্ভার রিসোর্স ১০০% — হোস্টিং সাসপেনশনের ঝুঁকি।' ),
			),
			'deliverables' => array(
				'সম্পূর্ণ ম্যালওয়্যার স্ক্যান ও বিস্তারিত PDF রিপোর্ট',
				'সংক্রমিত ফাইল ও দূষিত কোড চিহ্নিতকরণ ও ক্লিনআপ',
				'Backdoor Shell ও Hidden Admin User সম্পূর্ণ অপসারণ',
				'Database Injection ও Spam Link পরিষ্কার',
				'Wordfence / MalCare Firewall কনফিগারেশন',
				'WordPress Core, Theme, Plugin আপডেট ও হার্ডেনিং',
				'File Permissions ও wp-config.php সিকিউরিটি লকডাউন',
				'Two-Factor Authentication (2FA) সেটআপ',
				'reCAPTCHA + Brute-force প্রোটেকশন',
				'কাজ শুরুর আগে সম্পূর্ণ Full-site Backup',
				'Google Search Console Reconsideration Request',
				'৩০ দিন ফ্রি Security Monitoring ও সাপোর্ট',
			),
			'process' => array(
				array( '💬', 'যোগাযোগ', 'WhatsApp বা ফর্মে cPanel / FTP / WP-Admin অ্যাক্সেস শেয়ার করুন।' ),
				array( '🔍', 'অডিট ও কোটেশন', 'বিনামূল্যে সাইট স্ক্যান ও সংক্রমণের মাত্রা অনুযায়ী মূল্য জানানো হবে।' ),
				array( '💾', 'Backup ও Cleanup', 'Full backup নিয়ে ম্যালওয়্যার অপসারণ — Core, Theme, Plugin, DB ক্লিন।' ),
				array( '🛡️', 'হার্ডেনিং', 'Firewall, 2FA, File Permissions, Login Lock — দীর্ঘমেয়াদী সুরক্ষা।' ),
				array( '✅', 'ডেলিভারি ও মনিটরিং', 'রিপোর্ট হস্তান্তর + ৩০ দিন ফ্রি মনিটরিং ও সাপোর্ট।' ),
			),
			'tools' => array( 'Wordfence', 'MalCare', 'Sucuri SiteCheck', 'WP-CLI', 'cPanel / Plesk', 'Cloudflare WAF', 'PhpMyAdmin', 'Git' ),
			'stats' => array(
				array( '৩,২৬৪+', 'সাইট পুনরুদ্ধার' ),
				array( '৯৮%', 'সন্তুষ্টি হার' ),
				array( '২৪ঘ', 'গড় ডেলিভারি' ),
				array( '৩০ দিন', 'ফ্রি মনিটরিং' ),
			),
			'testimonials' => array(
				array( 'ন', 'নাজমা বেগম', 'রেস্টুরেন্ট মালিক, চট্টগ্রাম', '"রাত ১১টায় সাইট হ্যাক হয়েছিল, সকাল ৮টার মধ্যে সব ঠিক করে দিলেন। অবিশ্বাস্য দ্রুততা! ৩০ দিন মনিটরিং করেছেন — সমস্যা ফেরেনি।"' ),
				array( 'শ', 'শাহেদ হাসান', 'অনলাইন শপ, ঢাকা',         '"WooCommerce সাইটে ম্যালওয়্যার ঢুকে গ্রাহকদের ডেটা চুরি হচ্ছিল। ৪ ঘণ্টায় সমাধান করলেন — ব্যবসা বাঁচিয়ে দিয়েছেন।"' ),
				array( 'র', 'রোমানা পারভীন', 'নিউজ পোর্টাল, সিলেট',   '"সাইটে Japanese SEO স্প্যাম ঢুকেছিল, Google ব্লক করেছিল। সব পরিষ্কার করে পুনরায় ইনডেক্স করিয়ে দিয়েছেন।"' ),
			),
			'faqs' => array(
				array( 'সাইট হ্যাক হয়েছে বুঝব কীভাবে?', 'লক্ষণগুলো: Google-এ "This site may be hacked" দেখাচ্ছে, অজানা পেজ তৈরি হচ্ছে, Admin পাসওয়ার্ড কাজ করছে না, ভিজিটর অন্য সাইটে রিডাইরেক্ট হচ্ছে, সার্ভার রিসোর্স স্বাভাবিকের চেয়ে অনেক বেশি — এই লক্ষণগুলো দেখলে সাথে সাথে আমাদের সাথে যোগাযোগ করুন।' ),
				array( 'কত দ্রুত সমাধান পাব?',                'সাধারণ ক্ষেত্রে ২৪ ঘণ্টা, জটিল ক্ষেত্রে ৪৮ ঘণ্টার মধ্যে সম্পূর্ণ ক্লিনআপ। জরুরি ক্ষেত্রে (সাইট ডাউন / Google Blacklist) ৬ ঘণ্টার মধ্যে কাজ শুরু হয়।' ),
				array( 'ডেটা কি নষ্ট হয়ে যাবে?',              'একদমই না। কাজ শুরুর আগে সম্পূর্ণ Full-site Backup নেওয়া হয় (Files + Database)। ডেটা ১০০% নিরাপদ থাকে — চাইলে আপনাকে কপি দেওয়া হয়।' ),
				array( 'ভবিষ্যতে আর হ্যাক হবে না?',          'সিকিউরিটি হার্ডেনিং, Firewall, 2FA ও নিয়মিত আপডেটের পর ঝুঁকি ৯৫%+ কমে যায়। অতিরিক্ত নিশ্চয়তার জন্য ৩০ দিন ফ্রি মনিটরিং দেওয়া হয় — কোনো সমস্যা ফিরে এলে বিনামূল্যে সমাধান।' ),
				array( 'Shared Hosting-এ কি কাজ করা যাবে?',  'হ্যাঁ — cPanel, Plesk, DirectAdmin বা যেকোনো হোস্টিংয়ে কাজ করা যায়। শুধু cPanel / FTP / WP-Admin অ্যাক্সেস দিতে হবে। কাজ শেষে সব ক্রেডেনশিয়াল পরিবর্তন করার পরামর্শ দেওয়া হয়।' ),
				array( 'পেমেন্ট কীভাবে?',                     'bKash, Nagad, Rocket, Bank Transfer — যেকোনো পদ্ধতি। সাধারণত ৫০% অগ্রিম, কাজ শেষে বাকি ৫০%। কর্পোরেট ক্লায়েন্টদের জন্য Invoice ব্যবস্থা আছে।' ),
			),
			'related' => array(
				array( '🔍', 'SEO Spam Malware Removal',   'Japanese / Chinese hack ও SEO injection ক্লিনআপ', '৪,০০০-২০,০০০ ৳' ),
				array( '🔒', 'SSL Install & Issue Solve', '"Not Secure" warning ও Mixed Content ফিক্স',     '৮০০-৩,০০০ ৳'   ),
				array( '⚡', 'Speed Optimization',        'PageSpeed ৯০+ স্কোর গ্যারান্টি সহ',              '২,০০০-১০,০০০ ৳' ),
			),
		),
		'backup-and-restore-service' => array(
			'icon'      => '💾',
			'eyebrow'   => 'ব্যাকআপ ও মাইগ্রেশন সার্ভিস',
			'title'     => 'WordPress Backup, Restore & Migration',
			'tagline'   => 'WPvivid Pro দিয়ে আপনার সাইট ১০০% সুরক্ষিত করুন — হ্যাক, ডাটা লস বা হোস্ট পরিবর্তনে ২৪ ঘণ্টায় ফিরিয়ে দেই সবকিছু।',
			'time'      => '২৪ ঘণ্টা',
			'price'     => '৳ ১,৫০০ – ৮,০০০',
			'rating'    => '৪.৯ ★ / ৫',
			'guarantee' => '৭ দিন মানি-ব্যাক',
			'badges'    => array( 'AES-256 Encrypted', 'WPvivid Pro Partner', 'NDA Protected', 'Zero Downtime' ),
			'pain'      => array(
				array( '💥', 'কোনো ব্যাকআপ নেই', 'সাইট হঠাৎ ডাউন হলে বা হ্যাক হলে ফেরানোর কোনো উপায় নেই — পুরো ব্যবসা ঝুঁকিতে।' ),
				array( '🏗️', 'হোস্ট পরিবর্তন দরকার', 'নতুন হোস্টিং-এ যেতে চান, কিন্তু ডাউনটাইম ও ডেটা লসের ভয়ে সাহস হচ্ছে না।' ),
				array( '⚠️', 'ম্যানুয়াল ব্যাকআপ ব্যর্থ', 'cPanel/phpMyAdmin দিয়ে চেষ্টা করছেন কিন্তু ফাইল সাইজ বেশি বা টাইমআউট হচ্ছে।' ),
				array( '🔄', 'Restore কাজ করছে না', 'ব্যাকআপ ফাইল আছে কিন্তু restore করতে গেলে error — সাইট ফাঁকা পেজ দেখাচ্ছে।' ),
			),
			'deliverables' => array(
				'Full-site Backup — Files + Database (AES-256 Encrypted)',
				'Google Drive / Dropbox / OneDrive / Amazon S3 / FTP — পছন্দের যেকোনো জায়গায় সংরক্ষণ',
				'Incremental Backup — শুধু পরিবর্তিত ফাইল, সার্ভার রিসোর্স ৮০% সাশ্রয়',
				'One-Click Restore — সম্পূর্ণ সাইট ফিরিয়ে আনা মাত্র ক্লিকে',
				'Zero-Downtime Migration — এক হোস্ট থেকে আরেক হোস্টে সাইট ডাউন না হয়েই',
				'Auto-Schedule — Daily / Weekly / Monthly স্বয়ংক্রিয় ব্যাকআপ সেটআপ',
				'Multisite Support — একাধিক সাইট একসাথে ম্যানেজ',
				'ব্যাকআপ Integrity Verification — প্রতিটি ব্যাকআপ test-restore সহ যাচাই',
				'Domain / URL পরিবর্তন সহ Migration (Search-Replace সহ)',
				'PHP Version, MySQL, SSL — পুরো compatibility check',
				'৩০ দিন ফ্রি সাপোর্ট — কোনো সমস্যা হলে বিনামূল্যে সমাধান',
				'ভিডিও প্রুফ — কাজ শেষে স্ক্রিন-রেকর্ডিং সহ ডেলিভারি',
			),
			'process' => array(
				array( '💬', 'WhatsApp এ যোগাযোগ', 'সাইটের ডিটেইলস জানান — সাইজ, হোস্টিং, বর্তমান সমস্যা। আমরা ফ্রি পরামর্শ দিব।' ),
				array( '📦', 'প্যাকেজ ও পেমেন্ট', 'প্যাকেজ পছন্দ করুন — ৫০% অগ্রিম bKash / Nagad / Rocket এ পাঠান।' ),
				array( '🔑', 'Access প্রদান', 'WordPress Admin / cPanel access দিন (NDA সুরক্ষিত — আপনার ডেটা সম্পূর্ণ গোপনীয়)।' ),
				array( '⚙️', 'কাজ সম্পন্ন', 'WPvivid Pro সেটআপ, Backup নেওয়া, Cloud Storage কনফিগার, Restore Test — সব সম্পন্ন।' ),
				array( '✅', 'ডেলিভারি ও সাপোর্ট', 'ভিডিও প্রুফ সহ হস্তান্তর + ৩০ দিন ফ্রি সাপোর্ট। বাকি ৫০% পেমেন্ট কাজ শেষে।' ),
			),
			'tools' => array( 'WPvivid Pro', 'UpdraftPlus Premium', 'Duplicator Pro', 'WP-CLI', 'Google Drive', 'Dropbox', 'Amazon S3', 'cPanel / Plesk', 'phpMyAdmin', 'rsync' ),
			'stats' => array(
				array( '৫০০+', 'সাইট ব্যাকআপ' ),
				array( '৬২০+', 'সফল মাইগ্রেশন' ),
				array( '৯৯.৯%', 'Restore সফলতা' ),
				array( '২৪/৭', 'বাংলায় সাপোর্ট' ),
			),
			'testimonials' => array(
				array( 'আ', 'আরিফ রহমান', 'eCommerce মালিক, ঢাকা', '"৮ GB এর WooCommerce সাইট নতুন হোস্টিং-এ মাইগ্রেট করলেন — ১ মিনিটও ডাউনটাইম হয়নি। অর্ডার ও কাস্টমার ডেটা ১০০% intact।"' ),
				array( 'স', 'সাবরিনা ইসলাম', 'ব্লগার, রাজশাহী', '"আমার সাইট হ্যাক হয়েছিল, ৩ মাসের পুরনো ব্যাকআপ ছিল। উনারা এক ক্লিকে restore করে দিলেন — সব পোস্ট, ছবি ফিরে এসেছে।"' ),
				array( 'ম', 'মাহফুজ আহমেদ', 'এজেন্সি, চট্টগ্রাম', '"১২টা ক্লায়েন্ট সাইটের Auto-backup সেটআপ করিয়েছি। প্রতিদিন Google Drive-এ automatic backup যাচ্ছে — মাথা ব্যথা শেষ।"' ),
			),
			'faqs' => array(
				array( 'ব্যাকআপ কোথায় সংরক্ষিত হবে?', 'আপনার পছন্দ অনুযায়ী — Google Drive, Dropbox, OneDrive, Amazon S3, FTP server, অথবা সরাসরি আপনার নিজের ক্লাউড অ্যাকাউন্টে। সবগুলো AES-256 এনক্রিপশনে সুরক্ষিত। আমরা কোনো ডেটা নিজেদের সার্ভারে রাখি না।' ),
				array( 'মাইগ্রেশনে কতক্ষণ ডাউনটাইম হবে?', '১ GB পর্যন্ত সাইট সাধারণত zero-downtime — স্ট্যাজিং-এ পুরো setup করে DNS switch করি। বড় সাইটে (১০ GB+) সর্বোচ্চ ১৫ মিনিট ডাউনটাইম হতে পারে। সব সময় আপনাকে আগে জানানো হবে।' ),
				array( 'কত বড় সাইট ব্যাকআপ করা যাবে?', 'কোনো সাইজ লিমিট নেই। ১০০ MB থেকে ৫০ GB+ পর্যন্ত যেকোনো সাইট। WPvivid Pro-এর incremental backup ব্যবহার করায় বড় সাইটেও সার্ভার রিসোর্স কম লাগে।' ),
				array( 'Restore টা কত সহজ?', 'এক ক্লিকে — WPvivid Pro Dashboard থেকে restore button চাপলেই হবে। আপনাকে আমরা ভিডিও টিউটোরিয়াল দেই। জরুরি সময়ে WhatsApp এ বললে আমরাই করে দিই।' ),
				array( 'Auto-schedule কীভাবে কাজ করে?', 'Daily / Weekly / Monthly যেভাবে চান সেট করে দিই। নির্দিষ্ট সময়ে Auto backup নিয়ে আপনার নির্ধারিত cloud-এ পাঠিয়ে দেয় — ই-মেইলে notification আসবে success/fail।' ),
				array( 'পেমেন্ট কীভাবে?', 'bKash, Nagad, Rocket, Bank Transfer — যেকোনো পদ্ধতি। ৫০% অগ্রিম, কাজ শেষে বাকি ৫০%। সন্তুষ্ট না হলে ৭ দিনের মধ্যে সম্পূর্ণ ফেরত (মানি-ব্যাক গ্যারান্টি)।' ),
				array( 'NDA মানে কী?', 'Non-Disclosure Agreement — আপনার সাইটের কোনো তথ্য, ডেটা, ফাইল, ইউজার ইনফরমেশন কখনো তৃতীয় পক্ষের সাথে শেয়ার করা হবে না। কাজ শেষে সব access credential change করার পরামর্শ দেওয়া হয়।' ),
			),
			'related' => array(
				array( '🛡️', 'Malware Removal & Security', 'হ্যাক হওয়া সাইট ২৪-৪৮ ঘণ্টায় পুনরুদ্ধার', '৩,০০০-১৫,০০০ ৳' ),
				array( '⚡', 'Speed Optimization', 'PageSpeed ৯০+ স্কোর গ্যারান্টি সহ', '২,০০০-১০,০০০ ৳' ),
				array( '🔒', 'SSL Install & Fix', '"Not Secure" warning ও Mixed Content সমাধান', '৮০০-৩,০০০ ৳' ),
			),
		),
	);
	return apply_filters( 'prolex_service_detail_catalog', $catalog );
}

function prolex_get_service_detail( $slug ) {
	$cat = prolex_service_detail_catalog();
	$slug = sanitize_key( $slug );
	return isset( $cat[ $slug ] ) ? $cat[ $slug ] : null;
}

/* ---------------------------------------------------------------------------
 * 2. Rewrite rules
 * ------------------------------------------------------------------------- */
function prolex_service_detail_rewrite() {
	add_rewrite_tag( '%prolex_service%', '([^/]+)' );
	add_rewrite_rule( '^service/([^/]+)/?$', 'index.php?prolex_service=$matches[1]', 'top' );
}
add_action( 'init', 'prolex_service_detail_rewrite' );

function prolex_service_detail_query_vars( $vars ) {
	$vars[] = 'prolex_service';
	return $vars;
}
add_filter( 'query_vars', 'prolex_service_detail_query_vars' );

/* One-time flush on activation / version change */
function prolex_service_detail_flush() {
	if ( get_option( 'prolex_service_detail_flushed_v1' ) ) return;
	prolex_service_detail_rewrite();
	flush_rewrite_rules( false );
	update_option( 'prolex_service_detail_flushed_v1', 1 );
}
add_action( 'init', 'prolex_service_detail_flush', 20 );

/* ---------------------------------------------------------------------------
 * 3. Render
 * ------------------------------------------------------------------------- */
function prolex_service_detail_render() {
	$slug = get_query_var( 'prolex_service' );
	if ( ! $slug ) return;

	$svc = prolex_get_service_detail( $slug );
	if ( ! $svc ) {
		// Fall back to a real WP Page at /service/<slug>/ if one exists
		// (e.g. /service/backup-and-restore-service/ created by service-backup-restore.php).
		$page = get_page_by_path( 'service/' . sanitize_title( $slug ) );
		if ( $page && $page->post_status === 'publish' ) {
			global $wp_query, $wp;
			$wp_query = new WP_Query( array( 'page_id' => $page->ID ) );
			$wp_query->is_404      = false;
			$wp_query->is_singular = true;
			$wp_query->is_page     = true;
			status_header( 200 );
			// Let WP continue with its normal page template loading.
			return;
		}
		status_header( 404 );
		nocache_headers();
		include get_query_template( '404' );
		exit;
	}

	// Force 200 + tell WP this is a virtual page (so header.php has correct context)
	status_header( 200 );
	global $wp_query;
	$wp_query->is_404 = false;
	$wp_query->is_singular = true;

	// SEO head
	add_filter( 'pre_get_document_title', function() use ( $svc ) {
		return $svc['title'] . ' — ' . get_bloginfo( 'name' );
	} );
	add_action( 'wp_head', function() use ( $svc, $slug ) {
		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $svc['tagline'] ) ) . '" />' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $svc['title'] ) . '" />' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( wp_strip_all_tags( $svc['tagline'] ) ) . '" />' . "\n";
		echo '<meta property="og:type" content="website" />' . "\n";
		echo '<link rel="canonical" href="' . esc_url( home_url( '/service/' . $slug . '/' ) ) . '" />' . "\n";
	}, 1 );

	get_header();
	prolex_render_service_detail_html( $svc, $slug );
	get_footer();
	exit;
}
add_action( 'template_redirect', 'prolex_service_detail_render' );

/* ---------------------------------------------------------------------------
 * 4. HTML
 * ------------------------------------------------------------------------- */
function prolex_render_service_detail_html( $svc, $slug ) {
	$brand   = get_bloginfo( 'name' );
	$email   = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email',    'admin@themesplugin.net' ) : 'admin@themesplugin.net';
	$phone   = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_phone',    '+880 19190 52411' )       : '+880 19190 52411';
	$wa_raw  = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' )           : '8801919052411';
	$wa      = preg_replace( '/[^0-9]/', '', $wa_raw );
	$wa_msg  = rawurlencode( $svc['title'] . ' সার্ভিসের জন্য যোগাযোগ করছি।' );
	$wa_url  = 'https://wa.me/' . $wa . '?text=' . $wa_msg;
	$contact = home_url( '/contact/' );
	$ajax    = esc_url_raw( admin_url( 'admin-ajax.php' ) );
	$loc     = 'service-detail:' . $slug;
	?>
	<main class="epbd-svd" role="main">

		<!-- HERO -->
		<section class="epbd-svd__hero">
			<div class="epbd-svd__hero-bg" aria-hidden="true"></div>
			<div class="container epbd-svd__hero-inner">
				<nav class="epbd-svd__crumb" aria-label="Breadcrumb">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'হোম', 'prolex' ); ?></a>
					<span>›</span>
					<a href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'সার্ভিস', 'prolex' ); ?></a>
					<span>›</span>
					<strong><?php echo esc_html( $svc['title'] ); ?></strong>
				</nav>

				<div class="epbd-svd__hero-grid">
					<div class="epbd-svd__hero-text">
						<span class="epbd-svd__eyebrow"><span class="dot"></span> <?php echo esc_html( $svc['eyebrow'] ); ?></span>
						<h1><span class="emoji" aria-hidden="true"><?php echo esc_html( $svc['icon'] ); ?></span> <?php echo esc_html( $svc['title'] ); ?></h1>
						<p class="lead"><?php echo esc_html( $svc['tagline'] ); ?></p>

						<ul class="epbd-svd__meta">
							<li><span>⏱</span> <strong><?php echo esc_html( $svc['time'] ); ?></strong> <em><?php esc_html_e( 'ডেলিভারি', 'prolex' ); ?></em></li>
							<li><span>💰</span> <strong><?php echo esc_html( $svc['price'] ); ?></strong> <em><?php esc_html_e( 'মূল্য পরিসর', 'prolex' ); ?></em></li>
							<li><span>⭐</span> <strong><?php echo esc_html( $svc['rating'] ); ?></strong> <em><?php esc_html_e( 'রেটিং', 'prolex' ); ?></em></li>
							<li><span>🛡</span> <strong><?php echo esc_html( $svc['guarantee'] ); ?></strong> <em><?php esc_html_e( 'গ্যারান্টি', 'prolex' ); ?></em></li>
						</ul>

						<div class="epbd-svd__cta">
							<a class="btn btn--primary" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="<?php echo esc_attr( $loc . ':hero' ); ?>">💬 <?php esc_html_e( 'WhatsApp এ এখনই যোগাযোগ', 'prolex' ); ?></a>
							<a class="btn btn--ghost" href="#epbd-svd-quote" data-epbd-cta="quote" data-epbd-location="<?php echo esc_attr( $loc . ':hero' ); ?>">📝 <?php esc_html_e( 'ফ্রি কোটেশন নিন', 'prolex' ); ?></a>
						</div>

						<div class="epbd-svd__badges">
							<?php foreach ( $svc['badges'] as $b ) : ?>
								<span>✓ <?php echo esc_html( $b ); ?></span>
							<?php endforeach; ?>
						</div>
					</div>

					<aside class="epbd-svd__hero-card" aria-label="Quick order">
						<div class="epbd-svd__card-head">
							<span class="ic"><?php echo esc_html( $svc['icon'] ); ?></span>
							<div>
								<strong><?php esc_html_e( 'দ্রুত অর্ডার করুন', 'prolex' ); ?></strong>
								<small><?php esc_html_e( '২ মিনিটে যোগাযোগ — ২৪ ঘণ্টায় সমাধান', 'prolex' ); ?></small>
							</div>
						</div>
						<ul>
							<li>✅ <?php esc_html_e( 'ফ্রি সাইট অডিট', 'prolex' ); ?></li>
							<li>✅ <?php esc_html_e( 'কাজের আগে Full Backup', 'prolex' ); ?></li>
							<li>✅ <?php esc_html_e( '৩০ দিন ফ্রি মনিটরিং', 'prolex' ); ?></li>
							<li>✅ <?php esc_html_e( 'সন্তুষ্ট না হলে ফেরত', 'prolex' ); ?></li>
						</ul>
						<a class="btn btn--primary btn--block" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="<?php echo esc_attr( $loc . ':hero-card' ); ?>">🚀 <?php esc_html_e( 'অর্ডার শুরু করুন', 'prolex' ); ?></a>
						<p class="epbd-svd__card-foot"><a href="tel:<?php echo esc_attr( preg_replace('/[^0-9+]/','',$phone) ); ?>">📞 <?php echo esc_html( $phone ); ?></a></p>
					</aside>
				</div>
			</div>
		</section>

		<!-- PAIN POINTS -->
		<section class="epbd-svd__section epbd-svd__pain">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'কোন সমস্যায় ভুগছেন?', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'এই লক্ষণগুলো দেখলে দেরি করবেন না', 'prolex' ); ?></h2>
				</header>
				<div class="epbd-svd__pain-grid">
					<?php foreach ( $svc['pain'] as $p ) : ?>
						<div class="epbd-svd__pain-item">
							<span class="ic" aria-hidden="true"><?php echo esc_html( $p[0] ); ?></span>
							<h3><?php echo esc_html( $p[1] ); ?></h3>
							<p><?php echo esc_html( $p[2] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- DELIVERABLES -->
		<section class="epbd-svd__section epbd-svd__deliv">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'যা পাবেন', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'সম্পূর্ণ সার্ভিস প্যাকেজে অন্তর্ভুক্ত', 'prolex' ); ?></h2>
					<p class="sub"><?php esc_html_e( 'প্রতিটি প্যাকেজে নিচের সবগুলো অন্তর্ভুক্ত — কোনো লুকানো চার্জ নেই।', 'prolex' ); ?></p>
				</header>
				<ul class="epbd-svd__deliv-list">
					<?php foreach ( $svc['deliverables'] as $d ) : ?>
						<li><span class="check">✓</span> <?php echo esc_html( $d ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>

		<!-- STATS -->
		<section class="epbd-svd__section epbd-svd__stats">
			<div class="container">
				<div class="epbd-svd__stats-grid">
					<?php foreach ( $svc['stats'] as $s ) : ?>
						<div>
							<strong><?php echo esc_html( $s[0] ); ?></strong>
							<span><?php echo esc_html( $s[1] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- PROCESS -->
		<section class="epbd-svd__section epbd-svd__process">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'কাজের প্রক্রিয়া', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'অর্ডার থেকে ডেলিভারি — ৫টি পরিচ্ছন্ন ধাপ', 'prolex' ); ?></h2>
				</header>
				<ol class="epbd-svd__timeline">
					<?php $n=1; foreach ( $svc['process'] as $p ) : ?>
						<li>
							<span class="num"><?php echo esc_html( number_format_i18n( $n++ ) ); ?></span>
							<div>
								<span class="ic" aria-hidden="true"><?php echo esc_html( $p[0] ); ?></span>
								<h3><?php echo esc_html( $p[1] ); ?></h3>
								<p><?php echo esc_html( $p[2] ); ?></p>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>

		<!-- TOOLS -->
		<section class="epbd-svd__section epbd-svd__tools">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'ব্যবহৃত টুলস', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'ইন্ডাস্ট্রি-গ্রেড টুলস ও প্রযুক্তি', 'prolex' ); ?></h2>
				</header>
				<div class="epbd-svd__chips">
					<?php foreach ( $svc['tools'] as $t ) : ?>
						<span><?php echo esc_html( $t ); ?></span>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- TESTIMONIALS -->
		<section class="epbd-svd__section epbd-svd__reviews">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'ক্লায়েন্ট রিভিউ', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'বাস্তব ক্লায়েন্টদের অভিজ্ঞতা', 'prolex' ); ?></h2>
				</header>
				<div class="epbd-svd__rv-grid">
					<?php foreach ( $svc['testimonials'] as $t ) : ?>
						<figure class="epbd-svd__rv">
							<div class="stars" aria-label="5 star rating">★★★★★</div>
							<blockquote><?php echo esc_html( $t[3] ); ?></blockquote>
							<figcaption>
								<span class="avatar"><?php echo esc_html( $t[0] ); ?></span>
								<div>
									<strong><?php echo esc_html( $t[1] ); ?></strong>
									<small><?php echo esc_html( $t[2] ); ?></small>
								</div>
							</figcaption>
						</figure>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- FAQ -->
		<section class="epbd-svd__section epbd-svd__faq">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'প্রশ্নোত্তর', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'সচরাচর জিজ্ঞাসা', 'prolex' ); ?></h2>
				</header>
				<div class="epbd-svd__faq-list">
					<?php foreach ( $svc['faqs'] as $i => $f ) : ?>
						<details<?php echo $i === 0 ? ' open' : ''; ?>>
							<summary><?php echo esc_html( $f[0] ); ?><span class="i" aria-hidden="true">+</span></summary>
							<div class="ans"><?php echo esc_html( $f[1] ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- RELATED -->
		<section class="epbd-svd__section epbd-svd__related">
			<div class="container">
				<header class="epbd-svd__sec-head">
					<p class="eyebrow"><?php esc_html_e( 'সম্পর্কিত সার্ভিস', 'prolex' ); ?></p>
					<h2><?php esc_html_e( 'এই সার্ভিসের সাথে মানানসই', 'prolex' ); ?></h2>
				</header>
				<div class="epbd-svd__rel-grid">
					<?php foreach ( $svc['related'] as $r ) : ?>
						<a class="epbd-svd__rel" href="<?php echo esc_url( home_url( '/services/' ) ); ?>">
							<span class="ic"><?php echo esc_html( $r[0] ); ?></span>
							<h3><?php echo esc_html( $r[1] ); ?></h3>
							<p><?php echo esc_html( $r[2] ); ?></p>
							<span class="price"><?php echo esc_html( $r[3] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- QUOTE / CONTACT -->
		<section class="epbd-svd__section epbd-svd__quote" id="epbd-svd-quote">
			<div class="container epbd-svd__quote-grid">
				<div class="epbd-svd__quote-info">
					<p class="eyebrow"><?php esc_html_e( 'যোগাযোগ করুন', 'prolex' ); ?></p>
					<h2><?php echo esc_html( $svc['title'] ); ?> — <?php esc_html_e( 'ফ্রি কোটেশন', 'prolex' ); ?></h2>
					<p><?php esc_html_e( 'ফর্ম পূরণ করুন — ২৪ ঘণ্টার মধ্যে রিপ্লাই পাবেন। সম্পূর্ণ বিনামূল্যে, কোনো বাধ্যবাধকতা নেই।', 'prolex' ); ?></p>
					<ul class="epbd-svd__contact-list">
						<li>
							<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.37 1.9.72 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.35 1.85.59 2.81.72A2 2 0 0 1 22 16.92z"/></svg></span>
							<a href="tel:<?php echo esc_attr( preg_replace('/[^0-9+]/','',$phone) ); ?>"><?php echo esc_html( $phone ); ?></a>
						</li>
						<li>
							<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
							<a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
						</li>
						<li>
							<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></span>
							<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp চ্যাট', 'prolex' ); ?></a>
						</li>
						<li>
							<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
							<?php echo esc_html( $svc['time'] ); ?> <?php esc_html_e( 'ডেলিভারি', 'prolex' ); ?>
						</li>
					</ul>
					<div class="epbd-svd__guarantees">
						<strong>
							<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 5v6c0 5 3.5 9.4 8 11 4.5-1.6 8-6 8-11V5l-8-3z"/><path d="m9 12 2 2 4-4"/></svg></span>
							<?php esc_html_e( 'আমাদের গ্যারান্টি', 'prolex' ); ?>
						</strong>
						<ul>
							<li>✓ <?php esc_html_e( '৩০ দিন ফ্রি সাপোর্ট ও মনিটরিং', 'prolex' ); ?></li>
							<li>✓ <?php esc_html_e( 'সন্তুষ্ট না হলে ফ্রি রিভিশন', 'prolex' ); ?></li>
							<li>✓ <?php esc_html_e( 'সময়মতো ডেলিভারি — গ্যারান্টিড', 'prolex' ); ?></li>
							<li>✓ <?php esc_html_e( '১০০% সিকিউর পেমেন্ট', 'prolex' ); ?></li>
						</ul>
					</div>
				</div>

				<form class="epbd-svd__form" novalidate data-svc="<?php echo esc_attr( $svc['title'] ); ?>" data-wa="<?php echo esc_attr( $wa ); ?>">
					<div class="epbd-svd__form-head">
						<h3>
							<span class="epbd-svd__form-ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/></svg></span>
							<?php esc_html_e( 'ফ্রি কোটেশন ফর্ম', 'prolex' ); ?>
						</h3>
						<p class="epbd-svd__form-sub"><?php esc_html_e( 'নিচের তথ্য দিন — ২৪ ঘণ্টায় কাস্টম কোটেশন পাবেন।', 'prolex' ); ?></p>
						<ul class="epbd-svd__form-badges" aria-label="<?php esc_attr_e( 'ট্রাস্ট ব্যাজ', 'prolex' ); ?>">
							<li><span aria-hidden="true"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></span><?php esc_html_e( '১০০% ফ্রি', 'prolex' ); ?></li>
							<li><span aria-hidden="true"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><?php esc_html_e( 'গোপনীয়', 'prolex' ); ?></li>
							<li><span aria-hidden="true"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><?php esc_html_e( '২৪ ঘণ্টায় রিপ্লাই', 'prolex' ); ?></li>
						</ul>
					</div>

					<div class="epbd-svd__field">
						<label for="epbd-q-name"><?php esc_html_e( 'আপনার নাম', 'prolex' ); ?> <span class="req">*</span></label>
						<input id="epbd-q-name" type="text" name="name" required minlength="2" maxlength="60" autocomplete="name" aria-describedby="epbd-q-name-err">
						<small class="err" id="epbd-q-name-err" role="alert" hidden></small>
					</div>

					<div class="epbd-svd__field">
						<label for="epbd-q-phone"><?php esc_html_e( 'ফোন / WhatsApp', 'prolex' ); ?> <span class="req">*</span></label>
						<input id="epbd-q-phone" type="tel" name="phone" required minlength="10" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX বা +8801XXXXXXXXX" aria-describedby="epbd-q-phone-hint epbd-q-phone-err">
						<small class="hint-sm" id="epbd-q-phone-hint"><?php esc_html_e( 'বাংলাদেশি ১১ ডিজিটের মোবাইল নম্বর দিন।', 'prolex' ); ?></small>
						<small class="err" id="epbd-q-phone-err" role="alert" hidden></small>
					</div>

					<div class="epbd-svd__field">
						<label for="epbd-q-email"><?php esc_html_e( 'ইমেইল', 'prolex' ); ?> <em><?php esc_html_e( '(ঐচ্ছিক)', 'prolex' ); ?></em></label>
						<input id="epbd-q-email" type="email" name="email" maxlength="120" autocomplete="email" aria-describedby="epbd-q-email-err">
						<small class="err" id="epbd-q-email-err" role="alert" hidden></small>
					</div>

					<div class="epbd-svd__field">
						<label for="epbd-q-url"><?php esc_html_e( 'ওয়েবসাইট URL', 'prolex' ); ?> <em><?php esc_html_e( '(ঐচ্ছিক)', 'prolex' ); ?></em></label>
						<input id="epbd-q-url" type="url" name="url" maxlength="200" placeholder="https://example.com" aria-describedby="epbd-q-url-err">
						<small class="err" id="epbd-q-url-err" role="alert" hidden></small>
					</div>

					<div class="epbd-svd__field">
						<label for="epbd-q-msg"><?php esc_html_e( 'আপনার প্রয়োজন বলুন', 'prolex' ); ?> <span class="req">*</span></label>
						<textarea id="epbd-q-msg" name="message" rows="4" required minlength="10" maxlength="800" placeholder="<?php esc_attr_e( 'সমস্যাটি সংক্ষেপে লিখুন... (অন্তত ১০ অক্ষর)', 'prolex' ); ?>" aria-describedby="epbd-q-msg-count epbd-q-msg-err"></textarea>
						<div class="epbd-svd__field-foot">
							<small class="err" id="epbd-q-msg-err" role="alert" hidden></small>
							<small class="count" id="epbd-q-msg-count"><span data-count>0</span>/800</small>
						</div>
					</div>

					<button type="submit" class="btn btn--primary btn--block epbd-svd__submit" data-epbd-cta="quote-submit" data-epbd-location="<?php echo esc_attr( $loc . ':form' ); ?>">
						<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4 20-7z"/><path d="M22 2 11 13"/></svg></span>
						<?php esc_html_e( 'কোটেশন পাঠান — বিনামূল্যে', 'prolex' ); ?>
					</button>
					<p class="epbd-svd__form-status" role="status" aria-live="polite" hidden></p>
					<p class="hint">
						<span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 5v6c0 5 3.5 9.4 8 11 4.5-1.6 8-6 8-11V5l-8-3z"/></svg></span>
						<?php esc_html_e( 'কোনো স্প্যাম নেই · ২৪ ঘণ্টায় রিপ্লাই · ১০০% গোপনীয়', 'prolex' ); ?>
					</p>
				</form>
			</div>
		</section>

	</main>

	<?php prolex_render_service_detail_css(); ?>
	<?php prolex_render_service_detail_js( $ajax, $slug ); ?>
	<?php
}

/* ---------------------------------------------------------------------------
 * 5. CSS
 * ------------------------------------------------------------------------- */
function prolex_render_service_detail_css() { ?>
<style id="epbd-svd-css">
.epbd-svd{background:#fff;color:#0f172a;font-feature-settings:"liga","kern"}
.epbd-svd .container{max-width:1180px;margin:0 auto;padding:0 20px}
.epbd-svd h2{font-size:clamp(1.5rem,2.6vw,2.1rem);margin:0 0 10px;color:#0b1f4f;line-height:1.25;letter-spacing:-.01em}
.epbd-svd .eyebrow{text-transform:uppercase;letter-spacing:.14em;font-size:.78rem;color:var(--prolex-primary,#2563eb);font-weight:700;margin:0 0 8px}
.epbd-svd__sec-head{text-align:center;margin:0 auto 36px;max-width:760px}
.epbd-svd__sec-head .sub{color:#475569;margin-top:8px}
.epbd-svd__section{padding:64px 0}
.epbd-svd .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 24px;border-radius:10px;font-weight:600;text-decoration:none;border:1px solid transparent;transition:all .18s ease;font-size:.95rem}
.epbd-svd .btn--primary{background:linear-gradient(135deg,var(--prolex-primary,#2563eb),var(--prolex-secondary,#1e3a8a));color:#fff;box-shadow:0 6px 18px rgba(37,99,235,.25)}
.epbd-svd .btn--primary:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(37,99,235,.35);color:#fff}
.epbd-svd .btn--ghost{background:#fff;color:#0f172a;border-color:#e2e8f0}
.epbd-svd .btn--ghost:hover{border-color:var(--prolex-primary,#2563eb);color:var(--prolex-primary,#2563eb)}
.epbd-svd .btn--block{display:flex;width:100%}

/* HERO */
.epbd-svd__hero{position:relative;padding:48px 0 72px;overflow:hidden;background:linear-gradient(180deg,#f8fbff,#fff)}
.epbd-svd__hero-bg{position:absolute;inset:0;background:
  radial-gradient(900px 420px at 90% -10%,color-mix(in oklab,var(--prolex-primary,#2563eb) 18%,transparent),transparent 60%),
  radial-gradient(700px 380px at -10% 10%,color-mix(in oklab,var(--prolex-secondary,#1e3a8a) 14%,transparent),transparent 60%);
  pointer-events:none}
.epbd-svd__hero-inner{position:relative;z-index:1}
.epbd-svd__crumb{font-size:.86rem;color:#64748b;margin:0 0 22px;display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.epbd-svd__crumb a{color:#64748b;text-decoration:none}
.epbd-svd__crumb a:hover{color:var(--prolex-primary,#2563eb)}
.epbd-svd__crumb strong{color:#0b1f4f}
.epbd-svd__hero-grid{display:grid;grid-template-columns:1.4fr .9fr;gap:36px;align-items:center}
.epbd-svd__eyebrow{display:inline-flex;align-items:center;gap:8px;background:#eff6ff;color:var(--prolex-primary,#2563eb);font-size:.78rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:6px 12px;border-radius:999px;margin-bottom:14px}
.epbd-svd__eyebrow .dot{width:8px;height:8px;border-radius:50%;background:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.18)}
.epbd-svd__hero-text h1{font-size:clamp(1.9rem,3.4vw,2.8rem);margin:0 0 14px;color:#0b1f4f;line-height:1.2;letter-spacing:-.015em}
.epbd-svd__hero-text h1 .emoji{margin-right:4px}
.epbd-svd__hero-text .lead{color:#334155;font-size:1.05rem;line-height:1.75;max-width:620px;margin:0 0 22px}
.epbd-svd__meta{list-style:none;padding:0;margin:0 0 24px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.epbd-svd__meta li{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;box-shadow:0 1px 0 rgba(15,23,42,.02)}
.epbd-svd__meta li span{font-size:1.1rem}
.epbd-svd__meta li strong{color:#0b1f4f;font-size:.96rem;flex:1}
.epbd-svd__meta li em{color:#64748b;font-size:.78rem;font-style:normal}
.epbd-svd__cta{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.epbd-svd__badges{display:flex;flex-wrap:wrap;gap:10px}
.epbd-svd__badges span{font-size:.8rem;color:#0b1f4f;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:999px;padding:5px 12px;font-weight:600}

.epbd-svd__hero-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:22px;box-shadow:0 24px 60px -20px rgba(15,23,42,.18);position:relative}
.epbd-svd__card-head{display:flex;align-items:center;gap:12px;padding-bottom:14px;border-bottom:1px dashed #e2e8f0;margin-bottom:14px}
.epbd-svd__card-head .ic{font-size:2rem;background:linear-gradient(135deg,#eff6ff,#dbeafe);width:48px;height:48px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center}
.epbd-svd__card-head strong{display:block;color:#0b1f4f;font-size:1.02rem}
.epbd-svd__card-head small{color:#64748b;font-size:.82rem}
.epbd-svd__hero-card ul{list-style:none;padding:0;margin:0 0 16px;display:flex;flex-direction:column;gap:8px}
.epbd-svd__hero-card ul li{color:#334155;font-size:.92rem}
.epbd-svd__card-foot{margin:12px 0 0;text-align:center;font-size:.92rem;color:#64748b}
.epbd-svd__card-foot a{color:#0b1f4f;text-decoration:none;font-weight:600}

/* PAIN */
.epbd-svd__pain{background:#fff;border-top:1px solid #eef2f7}
.epbd-svd__pain-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.epbd-svd__pain-item{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;text-align:center;transition:.18s ease}
.epbd-svd__pain-item:hover{border-color:#fecaca;box-shadow:0 10px 24px rgba(239,68,68,.08);transform:translateY(-3px)}
.epbd-svd__pain-item .ic{font-size:2rem;display:block;margin-bottom:8px}
.epbd-svd__pain-item h3{margin:0 0 6px;font-size:1rem;color:#0b1f4f}
.epbd-svd__pain-item p{margin:0;color:#475569;font-size:.9rem;line-height:1.6}

/* DELIVERABLES */
.epbd-svd__deliv{background:#f8fafc;border-top:1px solid #eef2f7;border-bottom:1px solid #eef2f7}
.epbd-svd__deliv-list{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(2,1fr);gap:12px;max-width:1000px;margin-left:auto;margin-right:auto}
.epbd-svd__deliv-list li{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;color:#0f172a;display:flex;align-items:flex-start;gap:10px;font-size:.94rem;line-height:1.55;transition:.15s ease}
.epbd-svd__deliv-list li:hover{border-color:#bbf7d0;box-shadow:0 6px 16px rgba(22,163,74,.08)}
.epbd-svd__deliv-list .check{flex-shrink:0;width:22px;height:22px;border-radius:50%;background:#dcfce7;color:#15803d;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:.82rem;margin-top:2px}

/* STATS */
.epbd-svd__stats{padding:40px 0;background:linear-gradient(135deg,#0b1f4f,#1e3a8a);color:#fff}
.epbd-svd__stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;text-align:center}
.epbd-svd__stats-grid>div{padding:8px 4px}
.epbd-svd__stats-grid strong{display:block;font-size:clamp(1.6rem,3vw,2.2rem);font-weight:800;color:#fff;letter-spacing:-.02em}
.epbd-svd__stats-grid span{display:block;color:#cbd5e1;font-size:.88rem;margin-top:4px;letter-spacing:.04em}

/* PROCESS */
.epbd-svd__process{background:#fff}
.epbd-svd__timeline{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(5,1fr);gap:18px;position:relative}
.epbd-svd__timeline::before{content:'';position:absolute;left:5%;right:5%;top:32px;height:2px;background:linear-gradient(90deg,#e2e8f0,#bfdbfe,#e2e8f0);z-index:0}
.epbd-svd__timeline li{position:relative;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:38px 18px 18px;text-align:center;z-index:1;transition:.18s ease}
.epbd-svd__timeline li:hover{border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 40%,#e2e8f0);box-shadow:0 12px 26px rgba(15,23,42,.08);transform:translateY(-3px)}
.epbd-svd__timeline .num{position:absolute;top:-1px;left:50%;transform:translate(-50%,-50%);background:var(--prolex-primary,#2563eb);color:#fff;width:36px;height:36px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700;box-shadow:0 6px 14px rgba(37,99,235,.35);border:3px solid #fff}
.epbd-svd__timeline .ic{font-size:1.8rem;display:block;margin:0 0 8px}
.epbd-svd__timeline h3{margin:0 0 6px;font-size:.98rem;color:#0b1f4f}
.epbd-svd__timeline p{margin:0;color:#475569;font-size:.86rem;line-height:1.55}

/* TOOLS */
.epbd-svd__tools{background:#f8fafc;border-top:1px solid #eef2f7;border-bottom:1px solid #eef2f7}
.epbd-svd__chips{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;max-width:900px;margin:0 auto}
.epbd-svd__chips span{background:#fff;border:1px solid #e2e8f0;border-radius:999px;padding:9px 18px;font-weight:600;color:#0b1f4f;font-size:.9rem;transition:.15s ease}
.epbd-svd__chips span:hover{border-color:var(--prolex-primary,#2563eb);color:var(--prolex-primary,#2563eb);transform:translateY(-2px)}

/* REVIEWS */
.epbd-svd__reviews{background:#fff}
.epbd-svd__rv-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.epbd-svd__rv{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;margin:0;display:flex;flex-direction:column;gap:14px;transition:.18s ease}
.epbd-svd__rv:hover{border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 40%,#e2e8f0);box-shadow:0 12px 26px rgba(15,23,42,.08);transform:translateY(-3px)}
.epbd-svd__rv .stars{color:#f59e0b;letter-spacing:2px;font-size:1rem}
.epbd-svd__rv blockquote{margin:0;color:#0f172a;font-size:.96rem;line-height:1.7;font-style:normal;position:relative;padding-left:14px;border-left:3px solid #eff6ff}
.epbd-svd__rv figcaption{display:flex;align-items:center;gap:12px;padding-top:8px;border-top:1px dashed #e2e8f0}
.epbd-svd__rv .avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--prolex-primary,#2563eb),var(--prolex-secondary,#1e3a8a));color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700}
.epbd-svd__rv figcaption strong{display:block;color:#0b1f4f;font-size:.94rem}
.epbd-svd__rv figcaption small{color:#64748b;font-size:.82rem}

/* FAQ */
.epbd-svd__faq{background:#f8fafc;border-top:1px solid #eef2f7;border-bottom:1px solid #eef2f7}
.epbd-svd__faq-list{max-width:820px;margin:0 auto;display:flex;flex-direction:column;gap:10px}
.epbd-svd__faq-list details{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:0;overflow:hidden;transition:.15s ease}
.epbd-svd__faq-list details[open]{border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 40%,#e2e8f0);box-shadow:0 8px 20px rgba(15,23,42,.06)}
.epbd-svd__faq-list summary{cursor:pointer;list-style:none;padding:18px 22px;font-weight:600;color:#0b1f4f;font-size:.98rem;display:flex;justify-content:space-between;align-items:center;gap:12px}
.epbd-svd__faq-list summary::-webkit-details-marker{display:none}
.epbd-svd__faq-list summary .i{width:28px;height:28px;border-radius:50%;background:#eff6ff;color:var(--prolex-primary,#2563eb);display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;font-weight:700;transition:.2s ease;flex-shrink:0}
.epbd-svd__faq-list details[open] summary .i{transform:rotate(45deg);background:var(--prolex-primary,#2563eb);color:#fff}
.epbd-svd__faq-list .ans{padding:0 22px 20px;color:#475569;font-size:.94rem;line-height:1.75}

/* RELATED */
.epbd-svd__related{background:#fff}
.epbd-svd__rel-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.epbd-svd__rel{display:flex;flex-direction:column;gap:8px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;text-decoration:none;color:inherit;transition:.18s ease}
.epbd-svd__rel:hover{border-color:var(--prolex-primary,#2563eb);box-shadow:0 12px 26px rgba(37,99,235,.12);transform:translateY(-3px)}
.epbd-svd__rel .ic{font-size:1.8rem}
.epbd-svd__rel h3{margin:0;color:#0b1f4f;font-size:1.02rem}
.epbd-svd__rel p{margin:0;color:#475569;font-size:.9rem;flex:1}
.epbd-svd__rel .price{font-size:.86rem;color:var(--prolex-primary,#2563eb);font-weight:700}

/* QUOTE */
.epbd-svd__quote{background:linear-gradient(180deg,#f8fbff,#fff)}
.epbd-svd__quote-grid{display:grid;grid-template-columns:1fr 1.1fr;gap:36px;align-items:start}
.epbd-svd__quote-info h2{color:#0b1f4f}
.epbd-svd__quote-info>p{color:#475569;line-height:1.75;margin:8px 0 20px}
.epbd-svd__contact-list{list-style:none;padding:0;margin:0 0 22px;display:flex;flex-direction:column;gap:10px}
.epbd-svd__contact-list li{display:flex;align-items:center;gap:10px;color:#0f172a;font-size:.95rem}
.epbd-svd__contact-list a{color:#0b1f4f;text-decoration:none;font-weight:600}
.epbd-svd__contact-list a:hover{color:var(--prolex-primary,#2563eb)}
.epbd-svd__guarantees{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px 20px}
.epbd-svd__guarantees strong{display:block;color:#0b1f4f;margin-bottom:10px}
.epbd-svd__guarantees ul{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:6px;color:#334155;font-size:.92rem}

.epbd-svd__form{position:relative;background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:30px;box-shadow:0 24px 60px -22px rgba(15,23,42,.18);display:flex;flex-direction:column;gap:14px;overflow:hidden}
.epbd-svd__form::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,var(--prolex-primary,#2563eb),#7c3aed 55%,#ec4899);border-radius:20px 20px 0 0}
.epbd-svd__form-head{margin:0 0 4px;padding-bottom:14px;border-bottom:1px dashed #e2e8f0}
.epbd-svd__form-head h3{margin:0;color:#0b1f4f;font-size:1.18rem;display:flex;align-items:center;gap:10px;line-height:1.3}
.epbd-svd__form-ic{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#eff6ff,#e0e7ff);color:var(--prolex-primary,#2563eb);flex:0 0 auto}
.epbd-svd__form-sub{margin:6px 0 10px;color:#64748b;font-size:.86rem;line-height:1.55}
.epbd-svd__form-badges{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:6px}
.epbd-svd__form-badges li{display:inline-flex;align-items:center;gap:5px;background:#f1f5f9;color:#0b1f4f;border:1px solid #e2e8f0;border-radius:999px;padding:4px 10px;font-size:.74rem;font-weight:600;line-height:1}
.epbd-svd__form-badges li span{display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;border-radius:50%;background:#dcfce7;color:#15803d}
.epbd-svd__form label{display:flex;flex-direction:column;gap:6px;color:#334155;font-size:.86rem;font-weight:600}
.epbd-svd__form input,.epbd-svd__form textarea{font:inherit;font-weight:400;padding:11px 14px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;color:#0f172a;transition:.15s ease;font-size:.95rem}
.epbd-svd__form input:focus,.epbd-svd__form textarea:focus{outline:none;border-color:var(--prolex-primary,#2563eb);background:#fff;box-shadow:0 0 0 4px rgba(37,99,235,.12)}
.epbd-svd__form .hint{margin:0;text-align:center;color:#64748b;font-size:.82rem}
.epbd-svd__field{display:flex;flex-direction:column;gap:6px}
.epbd-svd__field label{color:#334155;font-size:.86rem;font-weight:600}
.epbd-svd__field label .req{color:#dc2626;margin-left:2px}
.epbd-svd__field label em{color:#94a3b8;font-style:normal;font-weight:500;font-size:.78rem;margin-left:4px}
.epbd-svd__field .hint-sm{color:#64748b;font-size:.78rem}
.epbd-svd__field .err{color:#dc2626;font-size:.8rem;display:flex;align-items:center;gap:4px;font-weight:600}
.epbd-svd__field .err[hidden],.epbd-svd__field .err:empty{display:none !important}
.epbd-svd__field .err::before{content:"⚠";font-size:.9rem}
.epbd-svd__field.has-error input,.epbd-svd__field.has-error textarea{border-color:#dc2626;background:#fef2f2;box-shadow:0 0 0 4px rgba(220,38,38,.08)}
.epbd-svd__field.has-error input:focus,.epbd-svd__field.has-error textarea:focus{box-shadow:0 0 0 4px rgba(220,38,38,.15)}
.epbd-svd__field.is-valid input,.epbd-svd__field.is-valid textarea{border-color:#16a34a;background:#f0fdf4}
.epbd-svd__submit{display:inline-flex;align-items:center;justify-content:center;gap:8px;letter-spacing:.2px;margin-top:4px}
.epbd-svd__submit .ic{display:inline-flex}
.epbd-svd__form .hint{display:inline-flex;align-items:center;justify-content:center;gap:6px;margin:0;text-align:center;color:#64748b;font-size:.82rem}
.epbd-svd__form .hint .ic{display:inline-flex;color:#16a34a}
.epbd-svd__contact-list li{display:flex;align-items:center;gap:8px}
.epbd-svd__contact-list li .ic{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#eff6ff;color:var(--prolex-primary,#2563eb);flex:0 0 auto}
.epbd-svd__guarantees>strong{display:inline-flex;align-items:center;gap:8px}
.epbd-svd__guarantees>strong .ic{display:inline-flex;color:#15803d}
.epbd-svd__field-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.epbd-svd__field-foot .count{color:#94a3b8;font-size:.75rem;margin-left:auto}
.epbd-svd__form-status{margin:4px 0 0;padding:10px 14px;border-radius:10px;font-size:.88rem;font-weight:600;text-align:center}
.epbd-svd__form-status.is-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.epbd-svd__form-status.is-success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}

@media (max-width:1024px){
  .epbd-svd__hero-grid{grid-template-columns:1fr}
  .epbd-svd__pain-grid{grid-template-columns:repeat(2,1fr)}
  .epbd-svd__timeline{grid-template-columns:repeat(3,1fr)}
  .epbd-svd__timeline::before{display:none}
  .epbd-svd__rv-grid,.epbd-svd__rel-grid{grid-template-columns:repeat(2,1fr)}
  .epbd-svd__quote-grid{grid-template-columns:1fr}
  .epbd-svd__stats-grid{grid-template-columns:repeat(2,1fr)}
}
@media (max-width:640px){
  .epbd-svd__section{padding:48px 0}
  .epbd-svd__pain-grid,.epbd-svd__deliv-list,.epbd-svd__rv-grid,.epbd-svd__rel-grid,.epbd-svd__timeline{grid-template-columns:1fr}
  .epbd-svd__meta{grid-template-columns:1fr}
  .epbd-svd__cta .btn{width:100%}
}
</style>
<?php }

/* ---------------------------------------------------------------------------
 * 6. JS — analytics + WhatsApp form handoff
 * ------------------------------------------------------------------------- */
function prolex_render_service_detail_js( $ajax, $slug ) { ?>
<script>
(function(){
	var AJAX = <?php echo wp_json_encode( $ajax ); ?>;
	var PAGE = 'service-detail:<?php echo esc_js( $slug ); ?>';
	function track(cta, location){
		try{
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({ event:'epbd_cta_click', cta_type:cta, cta_location:location, page:PAGE, ts:Date.now() });
			if (typeof window.gtag === 'function') window.gtag('event','epbd_cta_click',{ cta_type:cta, cta_location:location, page_path:location.pathname });
			if (typeof window.fbq === 'function')  window.fbq('trackCustom','EPBD_CTA_Click',{ cta_type:cta, location:location, page:PAGE });
		}catch(e){}
	}
	document.addEventListener('click', function(e){
		var a = e.target.closest('[data-epbd-cta]'); if (!a) return;
		track(a.getAttribute('data-epbd-cta'), a.getAttribute('data-epbd-location') || 'unknown');
	}, true);

	// Quote form → validate → WhatsApp deep-link
	var form = document.querySelector('.epbd-svd__form');
	if (form){
		var nameI  = form.querySelector('[name="name"]');
		var phoneI = form.querySelector('[name="phone"]');
		var emailI = form.querySelector('[name="email"]');
		var urlI   = form.querySelector('[name="url"]');
		var msgI   = form.querySelector('[name="message"]');
		var status = form.querySelector('.epbd-svd__form-status');
		var countEl= form.querySelector('[data-count]');

		var NAME_RE  = /^[\p{L}\p{M}.\-' ]{2,60}$/u;
		var PHONE_RE = /^[\d\s().+\-]{10,20}$/;
		var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
		var URL_RE   = /^https?:\/\/[^\s]{4,}$/i;

		function fieldEl(input){ return input.closest('.epbd-svd__field'); }
		function showError(input, msg){
			var f = fieldEl(input); if(!f) return;
			f.classList.add('has-error'); f.classList.remove('is-valid');
			var err = f.querySelector('.err'); if(err){ err.textContent = msg; err.hidden = false; }
			input.setAttribute('aria-invalid','true');
		}
		function clearError(input){
			var f = fieldEl(input); if(!f) return;
			f.classList.remove('has-error'); f.classList.add('is-valid');
			var err = f.querySelector('.err'); if(err){ err.textContent = ''; err.hidden = true; }
			input.removeAttribute('aria-invalid');
		}
		function validateField(input){
			var v = (input.value || '').trim();
			if (input === nameI){
				if (!v) return 'নাম দিন।';
				if (v.length < 2) return 'নাম অন্তত ২ অক্ষর হতে হবে।';
				if (v.length > 60) return 'নাম সর্বোচ্চ ৬০ অক্ষর।';
				if (!NAME_RE.test(v)) return 'নামে সংখ্যা বা বিশেষ চিহ্ন ব্যবহার করবেন না।';
			} else if (input === phoneI){
				if (!v) return 'ফোন/WhatsApp নম্বর দিন।';
				if (!PHONE_RE.test(v)) return 'বৈধ ফোন নম্বর দিন (১০–২০ ডিজিট)।';
				var digits = v.replace(/\D/g,'');
				if (digits.length < 10) return 'কমপক্ষে ১০ ডিজিট দিন।';
				if (digits.length > 15) return 'সর্বোচ্চ ১৫ ডিজিট।';
			} else if (input === emailI){
				if (v && !EMAIL_RE.test(v)) return 'বৈধ ইমেইল ঠিকানা দিন।';
				if (v.length > 120) return 'ইমেইল সর্বোচ্চ ১২০ অক্ষর।';
			} else if (input === urlI){
				if (v && !URL_RE.test(v)) return 'URL অবশ্যই http:// বা https:// দিয়ে শুরু হতে হবে।';
				if (v.length > 200) return 'URL সর্বোচ্চ ২০০ অক্ষর।';
			} else if (input === msgI){
				if (!v) return 'আপনার প্রয়োজনের বিবরণ লিখুন।';
				if (v.length < 10) return 'কমপক্ষে ১০ অক্ষর লিখুন (এখন ' + v.length + ')।';
				if (v.length > 800) return 'সর্বোচ্চ ৮০০ অক্ষর।';
			}
			return '';
		}
		function runField(input){
			var msg = validateField(input);
			if (msg) showError(input, msg); else clearError(input);
			return !msg;
		}

		[nameI, phoneI, emailI, urlI, msgI].forEach(function(i){
			if (!i) return;
			i.addEventListener('blur', function(){ runField(i); });
			i.addEventListener('input', function(){
				if (fieldEl(i) && fieldEl(i).classList.contains('has-error')) runField(i);
			});
		});
		if (msgI && countEl){
			var updateCount = function(){ countEl.textContent = String((msgI.value || '').length); };
			msgI.addEventListener('input', updateCount); updateCount();
		}

		form.addEventListener('submit', function(e){
			e.preventDefault();
			status.hidden = true; status.classList.remove('is-error','is-success'); status.textContent = '';

			var fields = [nameI, phoneI, emailI, urlI, msgI].filter(Boolean);
			var firstBad = null;
			fields.forEach(function(i){ if (!runField(i) && !firstBad) firstBad = i; });

			if (firstBad){
				status.hidden = false;
				status.classList.add('is-error');
				status.textContent = '⚠ দয়া করে চিহ্নিত ফিল্ডগুলো ঠিক করে আবার চেষ্টা করুন।';
				try { firstBad.focus({ preventScroll:false }); } catch(_){ firstBad.focus(); }
				return;
			}

			function clip(s, n){ s = String(s||'').trim(); return s.length > n ? s.slice(0,n) + '…' : s; }
			var svc = form.getAttribute('data-svc') || '';
			var wa  = (form.getAttribute('data-wa') || '').replace(/\D/g,'');
			if (!wa){ status.hidden=false; status.classList.add('is-error'); status.textContent='⚠ WhatsApp নম্বর কনফিগার করা নেই।'; return; }

			var lines = [
				'🆕 নতুন কোটেশন রিকোয়েস্ট — ' + clip(svc, 80),
				'নাম: ' + clip(nameI.value, 60),
				'ফোন: ' + clip(phoneI.value, 20),
			];
			if (emailI && emailI.value.trim()) lines.push('ইমেইল: ' + clip(emailI.value, 120));
			if (urlI   && urlI.value.trim())   lines.push('ওয়েবসাইট: ' + clip(urlI.value, 200));
			lines.push('বিবরণ: ' + clip(msgI.value, 800));

			var url = 'https://wa.me/' + wa + '?text=' + encodeURIComponent(lines.join('\n'));
			status.hidden = false;
			status.classList.add('is-success');
			status.textContent = '✅ WhatsApp খুলছে... রিপ্লাই না পেলে সরাসরি কল করুন।';
			try { track('quote-submit-valid', PAGE); } catch(_){}
			window.open(url, '_blank', 'noopener');
		});
	}
})();
</script>
<?php }